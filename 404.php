<?php
/**
 * 404 Not Found Template
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main id="main-content" class="mwib-main">
	<section class="mwib-feed-section">
		<div class="mwib-wrap">
			<div class="mwib-empty mwib-404">
				<span class="mwib-pill">404</span>
				<h1><?php esc_html_e( 'Halaman tidak ditemukan', 'mw-invoice-blog' ); ?></h1>
				<p><?php esc_html_e( 'Tautan artikel mungkin sudah dipindahkan atau dihapus. Coba cari topik yang Anda butuhkan di bawah ini.', 'mw-invoice-blog' ); ?></p>
				<div class="mwib-hero-search mwib-hero-search--light">
					<?php get_search_form(); ?>
				</div>
				<div class="mwib-404-actions">
					<a class="mwib-btn mwib-btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Kembali ke Blog', 'mw-invoice-blog' ); ?></a>
					<a class="mwib-btn mwib-btn-outline" href="<?php echo esc_url( mwib_parent_url() ); ?>"><?php esc_html_e( 'Buka mwinvoice.id', 'mw-invoice-blog' ); ?></a>
				</div>
			</div>
		</div>
	</section>
</main>

<?php
get_footer();
