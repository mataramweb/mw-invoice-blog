<?php
/**
 * Footer Template — Matches mwinvoice.id CTA Banner & Clean Footer
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

$cta_title = (string) get_theme_mod( 'mwib_cta_title', 'Kirim invoice rapi & tagih klien lebih cepat' );
$cta_desc  = (string) get_theme_mod( 'mwib_cta_desc', 'Gunakan MW Invoice gratis selamanya — lengkap dengan PPN 11%, Terbilang otomatis, PDF A4, dan pengingat WhatsApp.' );
?>

<section class="mwib-cta-section" aria-label="<?php esc_attr_e( 'Ajakan mencoba MW Invoice', 'mw-invoice-blog' ); ?>">
	<div class="mwib-wrap">
		<div class="mwib-cta-box">
			<div class="mwib-cta-copy">
				<h2><?php echo esc_html( $cta_title ); ?></h2>
				<p><?php echo esc_html( $cta_desc ); ?></p>
			</div>
			<div class="mwib-cta-actions">
				<a class="mwib-btn mwib-btn-white mwib-btn-lg" href="<?php echo esc_url( mwib_register_utm_url( 'blog_footer' ) ); ?>" data-mwib-track="cta_footer">
					<?php esc_html_e( 'Daftar gratis sekarang', 'mw-invoice-blog' ); ?>
					<?php echo mwib_icon( 'arrow-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</a>
				<a class="mwib-btn mwib-btn-ghost mwib-btn-lg" href="<?php echo esc_url( home_url( '/generator-invoice-gratis/' ) ); ?>">
					<?php esc_html_e( 'Coba Generator Gratis', 'mw-invoice-blog' ); ?>
				</a>
			</div>
		</div>
	</div>
</section>

<footer class="mwib-footer" role="contentinfo">
	<div class="mwib-wrap mwib-footer-in">
		<div class="mwib-foot-brand">
			<span class="mwib-foot-logo">
				<img src="<?php echo esc_url( MWIB_URI . '/assets/img/mwsymbol.png' ); ?>" alt="MW Invoice" width="28" height="28" loading="lazy" decoding="async">
			</span>
			<div class="mwib-foot-brand-text">
				<b>MW Invoice</b>
				<span>&copy; <?php echo esc_html( wp_date( 'Y' ) ); ?> &middot; <?php esc_html_e( 'Sistem penagihan bisnis Indonesia.', 'mw-invoice-blog' ); ?></span>
			</div>
		</div>

		<div class="mwib-foot-right">
			<nav class="mwib-foot-links" aria-label="<?php esc_attr_e( 'Navigasi Footer', 'mw-invoice-blog' ); ?>">
				<?php
				if ( has_nav_menu( 'footer' ) ) {
					wp_nav_menu(
						array(
							'theme_location' => 'footer',
							'container'      => false,
							'menu_class'     => 'mwib-foot-menu',
							'depth'          => 1,
						)
					);
				} else {
					?>
					<a href="<?php echo esc_url( home_url( '/kalkulator-ppn-pph/' ) ); ?>"><?php esc_html_e( 'Kalkulator PPN/PPh', 'mw-invoice-blog' ); ?></a>
					<a href="<?php echo esc_url( home_url( '/generator-invoice-gratis/' ) ); ?>"><?php esc_html_e( 'Generator Invoice', 'mw-invoice-blog' ); ?></a>
					<a href="<?php echo esc_url( home_url( '/contoh-kwitansi/' ) ); ?>"><?php esc_html_e( 'Contoh Kwitansi', 'mw-invoice-blog' ); ?></a>
					<a href="<?php echo esc_url( mwib_parent_url( 'syarat-ketentuan' ) ); ?>"><?php esc_html_e( 'Syarat & ketentuan', 'mw-invoice-blog' ); ?></a>
					<a href="<?php echo esc_url( mwib_parent_url( 'kebijakan-privasi' ) ); ?>"><?php esc_html_e( 'Kebijakan privasi', 'mw-invoice-blog' ); ?></a>
					<a href="<?php echo esc_url( mwib_parent_url( 'login' ) ); ?>"><?php esc_html_e( 'Masuk', 'mw-invoice-blog' ); ?></a>
					<?php
				}
				?>
			</nav>
			<span class="mwib-foot-sep" aria-hidden="true"></span>
			<div class="mwib-credit">
				<span>Design By</span>
				<a href="https://mataramweb.com" target="_blank" rel="noopener noreferrer">
					<img src="<?php echo esc_url( MWIB_URI . '/assets/svg/mwlogo-color.svg' ); ?>" alt="Mataram Web" height="15" loading="lazy" decoding="async">
					<span>mataramweb.com</span>
				</a>
			</div>
		</div>
	</div>
</footer>

<?php wp_footer(); ?>
</body>
</html>
