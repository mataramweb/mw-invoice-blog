<?php
/**
 * Custom Local Avatar (Zero External Gravatar) & Global Comments Disable
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

/* ==========================================================================
   1. CUSTOM LOCAL AVATAR (Replaces Gravatar with Custom / Local MW Avatar)
   ========================================================================== */

/**
 * Override WordPress avatar URL globally with user's custom avatar or local MW symbol.
 *
 * @param array<string, mixed> $args        Avatar arguments.
 * @param mixed                $id_or_email User ID, email, or object.
 * @return array<string, mixed>
 */
function mwib_custom_avatar_data( array $args, $id_or_email ): array {
	$user_id = 0;
	if ( is_numeric( $id_or_email ) ) {
		$user_id = (int) $id_or_email;
	} elseif ( $id_or_email instanceof WP_User ) {
		$user_id = (int) $id_or_email->ID;
	} elseif ( $id_or_email instanceof WP_Post ) {
		$user_id = (int) $id_or_email->post_author;
	} elseif ( is_string( $id_or_email ) && is_email( $id_or_email ) ) {
		$u = get_user_by( 'email', $id_or_email );
		if ( $u instanceof WP_User ) {
			$user_id = (int) $u->ID;
		}
	}

	$custom_url = '';
	if ( $user_id > 0 ) {
		$att_id = (int) get_user_meta( $user_id, 'mwib_custom_avatar_id', true );
		if ( $att_id > 0 ) {
			$img = wp_get_attachment_image_url( $att_id, 'thumbnail' );
			if ( is_string( $img ) && '' !== $img ) {
				$custom_url = $img;
			}
		}
	}

	if ( '' === $custom_url ) {
		$custom_url = MWIB_URI . '/assets/img/mwsymbol.png';
	}

	$args['url']          = $custom_url;
	$args['found_avatar'] = true;
	return $args;
}
add_filter( 'pre_get_avatar_data', 'mwib_custom_avatar_data', 20, 2 );

/**
 * Add Custom Avatar uploader field in WP Admin User Profile (Users -> Profile).
 */
function mwib_user_avatar_profile_field( WP_User $user ): void {
	if ( ! current_user_can( 'upload_files' ) ) {
		return;
	}
	wp_enqueue_media();
	$att_id  = (int) get_user_meta( $user->ID, 'mwib_custom_avatar_id', true );
	$preview = $att_id > 0 ? (string) wp_get_attachment_image_url( $att_id, 'thumbnail' ) : MWIB_URI . '/assets/img/mwsymbol.png';
	?>
	<h2><?php esc_html_e( 'Avatar Kustom MW Invoice', 'mw-invoice-blog' ); ?></h2>
	<table class="form-table" role="presentation">
		<tr>
			<th><label for="mwib_custom_avatar_id"><?php esc_html_e( 'Foto Profil Lokal', 'mw-invoice-blog' ); ?></label></th>
			<td>
				<div style="display:flex;align-items:center;gap:14px;">
					<img id="mwib-avatar-preview" src="<?php echo esc_url( $preview ); ?>" alt="Avatar" style="width:64px;height:64px;border-radius:50%;object-fit:cover;border:1px solid #cbd5e1;background:#fff;padding:4px;">
					<div>
						<input type="hidden" id="mwib_custom_avatar_id" name="mwib_custom_avatar_id" value="<?php echo esc_attr( (string) $att_id ); ?>">
						<button type="button" class="button" id="mwib-avatar-pick"><?php esc_html_e( 'Pilih dari Media Library', 'mw-invoice-blog' ); ?></button>
						<button type="button" class="button" id="mwib-avatar-reset"><?php esc_html_e( 'Gunakan Default MW', 'mw-invoice-blog' ); ?></button>
						<p class="description"><?php esc_html_e( 'Menggantikan Gravatar eksternal dengan gambar lokal agar halaman lebih cepat.', 'mw-invoice-blog' ); ?></p>
					</div>
				</div>
				<?php wp_nonce_field( 'mwib_save_custom_avatar', 'mwib_custom_avatar_nonce' ); ?>
				<script>
				(function(){
					var pick = document.getElementById('mwib-avatar-pick');
					var reset = document.getElementById('mwib-avatar-reset');
					var input = document.getElementById('mwib_custom_avatar_id');
					var img = document.getElementById('mwib-avatar-preview');
					var defUrl = <?php echo wp_json_encode( MWIB_URI . '/assets/img/mwsymbol.png' ); ?>;
					if (pick && window.wp && wp.media) {
						pick.addEventListener('click', function(e){
							e.preventDefault();
							var frame = wp.media({ title: 'Pilih Foto Avatar', button: { text: 'Gunakan Avatar' }, multiple: false, library: { type: 'image' } });
							frame.on('select', function(){
								var att = frame.state().get('selection').first().toJSON();
								input.value = att.id || 0;
								img.src = (att.sizes && att.sizes.thumbnail ? att.sizes.thumbnail.url : att.url) || defUrl;
							});
							frame.open();
						});
					}
					if (reset) {
						reset.addEventListener('click', function(e){
							e.preventDefault();
							input.value = '0';
							img.src = defUrl;
						});
					}
				})();
				</script>
			</td>
		</tr>
	</table>
	<?php
}
add_action( 'show_user_profile', 'mwib_user_avatar_profile_field' );
add_action( 'edit_user_profile', 'mwib_user_avatar_profile_field' );

/**
 * Save custom avatar attachment ID securely.
 */
function mwib_save_user_avatar_profile_field( int $user_id ): void {
	if ( ! current_user_can( 'edit_user', $user_id ) ) {
		return;
	}
	if ( empty( $_POST['mwib_custom_avatar_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['mwib_custom_avatar_nonce'] ) ), 'mwib_save_custom_avatar' ) ) {
		return;
	}
	$att_id = isset( $_POST['mwib_custom_avatar_id'] ) ? absint( $_POST['mwib_custom_avatar_id'] ) : 0;
	if ( $att_id > 0 && wp_attachment_is_image( $att_id ) ) {
		update_user_meta( $user_id, 'mwib_custom_avatar_id', $att_id );
	} else {
		delete_user_meta( $user_id, 'mwib_custom_avatar_id' );
	}
}
add_action( 'personal_options_update', 'mwib_save_user_avatar_profile_field' );
add_action( 'edit_user_profile_update', 'mwib_save_user_avatar_profile_field' );

/* ==========================================================================
   2. DISABLE COMMENTS GLOBALLY (Frontend, Admin Menu, Admin Bar, Pingbacks)
   ========================================================================== */

add_filter( 'comments_open', '__return_false', 20, 2 );
add_filter( 'pings_open', '__return_false', 20, 2 );
add_filter( 'comments_array', '__return_empty_array', 10, 2 );

function mwib_disable_comments_post_types(): void {
	foreach ( get_post_types() as $post_type ) {
		if ( post_type_supports( $post_type, 'comments' ) ) {
			remove_post_type_support( $post_type, 'comments' );
			remove_post_type_support( $post_type, 'trackbacks' );
		}
	}
}
add_action( 'admin_init', 'mwib_disable_comments_post_types' );

function mwib_disable_comments_admin_menu(): void {
	remove_menu_page( 'edit-comments.php' );
}
add_action( 'admin_menu', 'mwib_disable_comments_admin_menu' );

function mwib_disable_comments_admin_bar( WP_Admin_Bar $wp_admin_bar ): void {
	$wp_admin_bar->remove_node( 'comments' );
}
add_action( 'admin_bar_menu', 'mwib_disable_comments_admin_bar', 999 );
