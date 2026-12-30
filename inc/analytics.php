<?php
/**
 * Lightweight Privacy-First Tool & CTA Conversion Tracker + Smart Upgrade CTA Box
 * Zero cookies, zero PII; tracks aggregate counts in WP option + fires GA4/Plausible if present.
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Allowed event keys for conversion tracking.
 *
 * @return array<string, string>
 */
function mwib_trackable_events(): array {
	return array(
		'invoice_print' => __( 'Generator Invoice — Cetak / Unduh PDF', 'mw-invoice-blog' ),
		'invoice_wa'    => __( 'Generator Invoice — Kirim WhatsApp', 'mw-invoice-blog' ),
		'cta_invoice'   => __( 'CTA Daftar — dari Generator Invoice', 'mw-invoice-blog' ),
		'receipt_print' => __( 'Generator Kwitansi — Cetak / Unduh PDF', 'mw-invoice-blog' ),
		'receipt_wa'    => __( 'Generator Kwitansi — Kirim WhatsApp', 'mw-invoice-blog' ),
		'cta_receipt'   => __( 'CTA Daftar — dari Generator Kwitansi', 'mw-invoice-blog' ),
		'tax_copy'      => __( 'Kalkulator Pajak — Salin Ringkasan', 'mw-invoice-blog' ),
		'tax_wa'        => __( 'Kalkulator Pajak — Kirim WhatsApp', 'mw-invoice-blog' ),
		'cta_tax'       => __( 'CTA Daftar — dari Kalkulator Pajak', 'mw-invoice-blog' ),
		'cta_header'    => __( 'CTA Daftar — Header Blog', 'mw-invoice-blog' ),
		'cta_footer'    => __( 'CTA Daftar — Banner Footer Blog', 'mw-invoice-blog' ),
	);
}

/**
 * Register public REST endpoint POST /wp-json/mwib/v1/track (aggregate counter only).
 */
function mwib_register_track_route(): void {
	register_rest_route(
		'mwib/v1',
		'/track',
		array(
			'methods'             => 'POST',
			'permission_callback' => '__return_true',
			'callback'            => static function ( WP_REST_Request $req ): WP_REST_Response {
				$event  = sanitize_key( (string) $req->get_param( 'event' ) );
				$events = mwib_trackable_events();
				if ( '' === $event || ! isset( $events[ $event ] ) ) {
					return new WP_REST_Response( array( 'ok' => false ), 400 );
				}

				$stats = get_option( 'mwib_conversion_stats', array() );
				if ( ! is_array( $stats ) ) {
					$stats = array();
				}
				$stats[ $event ] = (int) ( $stats[ $event ] ?? 0 ) + 1;
				update_option( 'mwib_conversion_stats', $stats, false );

				return new WP_REST_Response( array( 'ok' => true ), 200 );
			},
		)
	);
}
add_action( 'rest_api_init', 'mwib_register_track_route' );

/**
 * Expose tracking endpoint to frontend JS.
 */
function mwib_print_track_config(): void {
	echo '<script>window.MWIB_TRACK_URL=' . wp_json_encode( esc_url_raw( rest_url( 'mwib/v1/track' ) ) ) . ';</script>' . "\n";
}
add_action( 'wp_head', 'mwib_print_track_config', 30 );

/**
 * Build register URL with clean UTM attribution.
 */
function mwib_register_utm_url( string $campaign ): string {
	return add_query_arg(
		array(
			'utm_source'   => 'blog',
			'utm_medium'   => 'free_tool',
			'utm_campaign' => sanitize_key( $campaign ),
		),
		mwib_parent_url( 'register' )
	);
}

/**
 * Render pain-to-solution Smart Upgrade CTA box below each free tool.
 */
function mwib_render_smart_upgrade_cta( string $tool_key ): string {
	$copy = array(
		'invoice' => array(
			'badge' => __( 'Hemat 90% Waktu Penagihan', 'mw-invoice-blog' ),
			'title' => __( 'Capek mengetik ulang data klien & lupa siapa yang belum bayar?', 'mw-invoice-blog' ),
			'desc'  => __( 'Alat ini cocok untuk 1–2 invoice cepat. Dengan akun gratis MW Invoice, seluruh data klien, katalog jasa, nomor seri urut, dan pengingat jatuh tempo WhatsApp berjalan otomatis.', 'mw-invoice-blog' ),
			'event' => 'cta_invoice',
			'utm'   => 'generator_invoice',
		),
		'receipt' => array(
			'badge' => __( 'Terbit Otomatis Saat Lunas', 'mw-invoice-blog' ),
			'title' => __( 'Ingin setiap invoice lunas otomatis jadi kwitansi berstempel resmi?', 'mw-invoice-blog' ),
			'desc'  => __( 'Di MW Invoice, Anda tidak perlu mengetik ulang kwitansi dari nol. Catat pembayaran masuk dan cetak kwitansi resmi bertanda tangan digital + rekap arus kas dalam 1 klik.', 'mw-invoice-blog' ),
			'event' => 'cta_receipt',
			'utm'   => 'generator_kwitansi',
		),
		'tax'     => array(
			'badge' => __( 'Pajak Indonesia Otomatis', 'mw-invoice-blog' ),
			'title' => __( 'Langsung terapkan PPN 11%, DPP 11/12 & PPh 23 ke Invoice PDF Anda', 'mw-invoice-blog' ),
			'desc'  => __( 'Berhenti menyalin angka kalkulator secara manual. Daftar gratis di MW Invoice untuk membuat invoice ber-pajak otomatis, cetak PDF A4, dan ekspor laporan pajak bulanan.', 'mw-invoice-blog' ),
			'event' => 'cta_tax',
			'utm'   => 'kalkulator_pajak',
		),
	);
	$c   = $copy[ $tool_key ] ?? $copy['invoice'];
	$url = mwib_register_utm_url( $c['utm'] );

	ob_start();
	?>
	<aside class="mwib-upgrade-card" aria-label="<?php esc_attr_e( 'Ajakan daftar MW Invoice gratis', 'mw-invoice-blog' ); ?>">
		<div class="mwib-upgrade-copy">
			<span class="mwib-pill"><?php echo esc_html( $c['badge'] ); ?></span>
			<h2><?php echo esc_html( $c['title'] ); ?></h2>
			<p><?php echo esc_html( $c['desc'] ); ?></p>
			<ul class="mwib-upgrade-list">
				<li><?php esc_html_e( 'Simpan data klien & katalog produk/jasa tanpa ketik ulang', 'mw-invoice-blog' ); ?></li>
				<li><?php esc_html_e( 'Nomor seri invoice urut otomatis & Portal Klien publik', 'mw-invoice-blog' ); ?></li>
				<li><?php esc_html_e( 'Pengingat jatuh tempo WhatsApp & laporan piutang real-time', 'mw-invoice-blog' ); ?></li>
				<li><?php esc_html_e( 'Gratis selamanya — tanpa kartu kredit, aktif dalam 30 detik', 'mw-invoice-blog' ); ?></li>
			</ul>
		</div>
		<div class="mwib-upgrade-action">
			<a class="mwib-btn mwib-btn-primary mwib-btn-lg mwib-btn-block"
				href="<?php echo esc_url( $url ); ?>"
				data-mwib-track="<?php echo esc_attr( $c['event'] ); ?>">
				<?php esc_html_e( 'Daftar Gratis Selamanya', 'mw-invoice-blog' ); ?> &rarr;
			</a>
			<small><?php esc_html_e( '100% gratis untuk mulai · Bisa diakses dari HP & Laptop', 'mw-invoice-blog' ); ?></small>
		</div>
	</aside>
	<?php
	return (string) ob_get_clean();
}

/**
 * Register simple admin stats page under Appearance → Statistik Konversi.
 */
function mwib_register_stats_page(): void {
	add_theme_page(
		__( 'Statistik Konversi Alat & CTA', 'mw-invoice-blog' ),
		__( 'Statistik Konversi', 'mw-invoice-blog' ),
		'manage_options',
		'mwib-conversion-stats',
		'mwib_render_stats_page'
	);
}
add_action( 'admin_menu', 'mwib_register_stats_page' );

function mwib_render_stats_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( isset( $_POST['mwib_reset_stats'] ) && check_admin_referer( 'mwib_reset_stats_nonce' ) ) {
		delete_option( 'mwib_conversion_stats' );
		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Statistik konversi berhasil di-reset.', 'mw-invoice-blog' ) . '</p></div>';
	}
	$stats  = get_option( 'mwib_conversion_stats', array() );
	$events = mwib_trackable_events();
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'MW Invoice Blog — Statistik Pemakaian Alat & Klik CTA', 'mw-invoice-blog' ); ?></h1>
		<p><?php esc_html_e( 'Pelacakan agregat ringan tanpa cookie/PII. Otomatis mengirim event ke Google Analytics 4 (gtag) & Plausible jika terpasang.', 'mw-invoice-blog' ); ?></p>
		<table class="widefat striped" style="max-width:760px;margin-top:14px;">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Event / Sumber Konversi', 'mw-invoice-blog' ); ?></th>
					<th><?php esc_html_e( 'Key Event', 'mw-invoice-blog' ); ?></th>
					<th style="text-align:right;"><?php esc_html_e( 'Total Klik', 'mw-invoice-blog' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $events as $key => $label ) : ?>
					<tr>
						<td><strong><?php echo esc_html( $label ); ?></strong></td>
						<td><code><?php echo esc_html( $key ); ?></code></td>
						<td style="text-align:right;font-weight:700;"><?php echo (int) ( $stats[ $key ] ?? 0 ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<form method="post" style="margin-top:16px;">
			<?php wp_nonce_field( 'mwib_reset_stats_nonce' ); ?>
			<button type="submit" name="mwib_reset_stats" value="1" class="button"><?php esc_html_e( 'Reset Statistik', 'mw-invoice-blog' ); ?></button>
		</form>
	</div>
	<?php
}
