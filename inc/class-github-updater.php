<?php
/**
 * Lightweight Native GitHub Releases Auto-Updater for WordPress Theme
 * Zero external library dependencies, antivirus-safe (uses wp_safe_remote_get).
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

final class MWIB_GitHub_Updater {

	private const TRANSIENT_KEY = 'mwib_github_release_cache';
	private const CACHE_TTL     = 6 * HOUR_IN_SECONDS;

	public static function init(): void {
		if ( ! is_admin() ) {
			return;
		}
		add_filter( 'pre_set_site_transient_update_themes', array( __CLASS__, 'check_update' ) );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_source_folder' ), 10, 4 );
		add_filter( 'http_request_args', array( __CLASS__, 'maybe_add_auth_header' ), 10, 2 );
		add_action( 'admin_menu', array( __CLASS__, 'register_admin_page' ) );
		add_action( 'admin_post_mwib_force_check_update', array( __CLASS__, 'handle_force_check' ) );
	}

	/**
	 * Resolve configured GitHub repo (owner/repo).
	 */
	public static function get_repo(): string {
		if ( defined( 'MWIB_GITHUB_REPO' ) && is_string( MWIB_GITHUB_REPO ) && '' !== trim( MWIB_GITHUB_REPO ) ) {
			return trim( MWIB_GITHUB_REPO, " \t\n\r\0\x0B/" );
		}
		$repo = (string) get_theme_mod( 'mwib_github_repo', 'mataramweb/mw-invoice-blog' );
		return trim( $repo, " \t\n\r\0\x0B/" );
	}

	/**
	 * Resolve optional GitHub token (for private repos or higher rate limits).
	 */
	private static function get_token(): string {
		if ( defined( 'MWIB_GITHUB_TOKEN' ) && is_string( MWIB_GITHUB_TOKEN ) ) {
			return trim( MWIB_GITHUB_TOKEN );
		}
		return trim( (string) get_theme_mod( 'mwib_github_token', '' ) );
	}

	/**
	 * Fetch latest release metadata from GitHub Releases API.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function get_latest_release( bool $force = false ): ?array {
		$repo = self::get_repo();
		if ( ! preg_match( '/^[A-Za-z0-9_.-]+\/[A-Za-z0-9_.-]+$/', $repo ) ) {
			return null;
		}

		if ( ! $force ) {
			$cached = get_transient( self::TRANSIENT_KEY );
			if ( is_array( $cached ) ) {
				return ! empty( $cached['empty'] ) ? null : $cached;
			}
		}

		$url     = 'https://api.github.com/repos/' . $repo . '/releases/latest';
		$headers = array(
			'Accept'     => 'application/vnd.github+json',
			'User-Agent' => 'MW-Invoice-Blog-Theme/' . MWIB_VERSION,
		);
		$token = self::get_token();
		if ( '' !== $token ) {
			$headers['Authorization'] = 'Bearer ' . $token;
		}

		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout' => 3,
				'headers' => $headers,
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			set_transient( self::TRANSIENT_KEY, array( 'empty' => true ), 12 * HOUR_IN_SECONDS );
			return null;
		}

		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $body ) || empty( $body['tag_name'] ) ) {
			set_transient( self::TRANSIENT_KEY, array( 'empty' => true ), 15 * MINUTE_IN_SECONDS );
			return null;
		}

		$version = ltrim( (string) $body['tag_name'], 'vV' );
		$package = '';

		// Prefer attached ZIP release asset (e.g. mw-invoice-blog.zip).
		if ( ! empty( $body['assets'] ) && is_array( $body['assets'] ) ) {
			foreach ( $body['assets'] as $asset ) {
				if ( ! empty( $asset['name'] ) && str_ends_with( strtolower( (string) $asset['name'] ), '.zip' ) ) {
					$package = ! empty( $asset['browser_download_url'] ) ? (string) $asset['browser_download_url'] : '';
					break;
				}
			}
		}

		// Fallback to GitHub zipball URL.
		if ( '' === $package && ! empty( $body['zipball_url'] ) ) {
			$package = (string) $body['zipball_url'];
		}

		$release = array(
			'version'      => $version,
			'tag'          => (string) $body['tag_name'],
			'package'      => $package,
			'url'          => ! empty( $body['html_url'] ) ? (string) $body['html_url'] : 'https://github.com/' . $repo,
			'published_at' => ! empty( $body['published_at'] ) ? (string) $body['published_at'] : '',
			'notes'        => ! empty( $body['body'] ) ? (string) $body['body'] : '',
		);

		set_transient( self::TRANSIENT_KEY, $release, self::CACHE_TTL );
		return $release;
	}

	/**
	 * Inject update info into WordPress theme update transient.
	 *
	 * @param mixed $transient Update transient object.
	 * @return mixed
	 */
	public static function check_update( $transient ) {
		if ( ! is_object( $transient ) || empty( $transient->checked ) ) {
			return $transient;
		}

		$release = self::get_latest_release();
		if ( ! is_array( $release ) || empty( $release['version'] ) || empty( $release['package'] ) ) {
			return $transient;
		}

		$stylesheet = get_stylesheet();
		if ( version_compare( $release['version'], MWIB_VERSION, '>' ) ) {
			$transient->response[ $stylesheet ] = array(
				'theme'       => $stylesheet,
				'new_version' => $release['version'],
				'url'         => $release['url'],
				'package'     => $release['package'],
			);
		} else {
			unset( $transient->response[ $stylesheet ] );
		}

		return $transient;
	}

	/**
	 * Ensure extracted GitHub zipball folder is always renamed to mw-invoice-blog
	 * so WordPress updates cleanly without creating duplicate theme folders.
	 *
	 * @param string|WP_Error $source        Extracted source directory.
	 * @param string          $remote_source Remote source parent directory.
	 * @param WP_Upgrader     $upgrader      Upgrader instance.
	 * @param array           $hook_extra    Extra args.
	 * @return string|WP_Error
	 */
	public static function fix_source_folder( $source, $remote_source, $upgrader, $hook_extra ) {
		if ( is_wp_error( $source ) || empty( $hook_extra['theme'] ) || MWIB_SLUG !== $hook_extra['theme'] ) {
			return $source;
		}

		global $wp_filesystem;
		if ( ! $wp_filesystem ) {
			return $source;
		}

		$expected = trailingslashit( $remote_source ) . MWIB_SLUG . '/';
		if ( trailingslashit( $source ) === $expected ) {
			return $source;
		}

		// Handle monorepo or zipball where style.css is directly inside $source.
		if ( $wp_filesystem->exists( trailingslashit( $source ) . 'style.css' ) ) {
			if ( $wp_filesystem->move( $source, $expected, true ) ) {
				return $expected;
			}
		}

		return $source;
	}

	/**
	 * Attach GitHub token header when downloading from GitHub API for private repos.
	 *
	 * @param array<string, mixed> $args Request args.
	 * @param string               $url  Request URL.
	 * @return array<string, mixed>
	 */
	public static function maybe_add_auth_header( array $args, string $url ): array {
		$token = self::get_token();
		if ( '' !== $token && ( str_contains( $url, 'api.github.com' ) || str_contains( $url, 'github.com/' . self::get_repo() ) ) ) {
			$args['headers']['Authorization'] = 'Bearer ' . $token;
		}
		return $args;
	}

	/**
	 * Register simple admin page under Appearance → Update GitHub.
	 */
	public static function register_admin_page(): void {
		add_theme_page(
			__( 'Update Tema via GitHub', 'mw-invoice-blog' ),
			__( 'Update GitHub', 'mw-invoice-blog' ),
			'update_themes',
			'mwib-github-update',
			array( __CLASS__, 'render_admin_page' )
		);
	}

	/**
	 * Handle manual update check button.
	 */
	public static function handle_force_check(): void {
		if ( ! current_user_can( 'update_themes' ) ) {
			wp_die( esc_html__( 'Akses ditolak.', 'mw-invoice-blog' ) );
		}
		check_admin_referer( 'mwib_force_check_update' );

		delete_transient( self::TRANSIENT_KEY );
		self::get_latest_release( true );
		delete_site_transient( 'update_themes' );
		wp_update_themes();

		wp_safe_redirect( add_query_arg( 'checked', '1', admin_url( 'themes.php?page=mwib-github-update' ) ) );
		exit;
	}

	/**
	 * Render GitHub update status page.
	 */
	public static function render_admin_page(): void {
		if ( ! current_user_can( 'update_themes' ) ) {
			return;
		}
		$repo    = self::get_repo();
		$release = self::get_latest_release();
		$has_new = is_array( $release ) && ! empty( $release['version'] ) && version_compare( $release['version'], MWIB_VERSION, '>' );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'MW Invoice Blog — Auto-Update GitHub', 'mw-invoice-blog' ); ?></h1>
			<?php if ( isset( $_GET['checked'] ) ) : ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Pengecekan versi terbaru dari GitHub selesai.', 'mw-invoice-blog' ); ?></p></div>
			<?php endif; ?>

			<div class="card" style="max-width:720px;padding:20px 24px;">
				<table class="form-table" role="presentation">
					<tr>
						<th><?php esc_html_e( 'Versi Terpasang', 'mw-invoice-blog' ); ?></th>
						<td><strong>v<?php echo esc_html( MWIB_VERSION ); ?></strong></td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Repositori GitHub', 'mw-invoice-blog' ); ?></th>
						<td>
							<code><?php echo esc_html( $repo ); ?></code>
							&nbsp;<a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=mwib_section_github' ) ); ?>"><?php esc_html_e( 'Ubah di Customizer', 'mw-invoice-blog' ); ?></a>
						</td>
					</tr>
					<tr>
						<th><?php esc_html_e( 'Rilis Terbaru di GitHub', 'mw-invoice-blog' ); ?></th>
						<td>
							<?php if ( is_array( $release ) && ! empty( $release['version'] ) ) : ?>
								<strong>v<?php echo esc_html( $release['version'] ); ?></strong>
								<?php if ( $has_new ) : ?>
									<span style="color:#0D47A1;font-weight:600;margin-left:8px;"><?php esc_html_e( 'Update tersedia!', 'mw-invoice-blog' ); ?></span>
								<?php else : ?>
									<span style="color:#047857;font-weight:600;margin-left:8px;"><?php esc_html_e( 'Sudah versi terbaru', 'mw-invoice-blog' ); ?></span>
								<?php endif; ?>
							<?php else : ?>
								<em><?php esc_html_e( 'Belum ada GitHub Release yang terdeteksi (buat tag rilis v1.0.x di GitHub).', 'mw-invoice-blog' ); ?></em>
							<?php endif; ?>
						</td>
					</tr>
				</table>

				<p style="display:flex;gap:10px;align-items:center;margin-top:16px;">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline;">
						<input type="hidden" name="action" value="mwib_force_check_update">
						<?php wp_nonce_field( 'mwib_force_check_update' ); ?>
						<button type="submit" class="button button-primary"><?php esc_html_e( 'Cek Update dari GitHub Sekarang', 'mw-invoice-blog' ); ?></button>
					</form>
					<?php if ( $has_new ) : ?>
						<a href="<?php echo esc_url( admin_url( 'update-core.php' ) ); ?>" class="button button-secondary"><?php esc_html_e( 'Buka Halaman Update WordPress', 'mw-invoice-blog' ); ?></a>
					<?php endif; ?>
				</p>
			</div>
		</div>
		<?php
	}
}
