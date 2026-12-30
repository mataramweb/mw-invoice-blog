<?php
/**
 * Template Name: Contoh & Generator Kwitansi (MW Invoice)
 * Description: Halaman khusus Contoh & Generator Kwitansi Pembayaran Resmi di Blog.
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main id="main-content" class="mwib-main">
	<section class="mwib-hero mwib-hero--compact">
		<div class="mwib-wrap">
			<div class="mwib-hero-in">
				<span class="mwib-eyebrow"><span class="mwib-eyebrow-dot" aria-hidden="true"></span><?php esc_html_e( 'Alat Bisnis Gratis · Kwitansi Resmi Indonesia', 'mw-invoice-blog' ); ?></span>
				<h1><?php the_title(); ?></h1>
				<p class="mwib-hero-lead">
					<?php esc_html_e( 'Buat kwitansi pembayaran bisnis lengkap dengan kalimat Terbilang Rupiah otomatis, cap LUNAS, logo, tanda tangan & stempel digital, lalu cetak PDF atau kirim lewat WhatsApp gratis.', 'mw-invoice-blog' ); ?>
				</p>
			</div>
		</div>
	</section>

	<section class="mwib-feed-section">
		<div class="mwib-wrap">
			<?php echo mwib_render_tools_nav( 'receipt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo mwib_render_receipt_generator(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo mwib_render_smart_upgrade_cta( 'receipt' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

			<?php
			while ( have_posts() ) :
				the_post();
				$raw_content = trim( (string) get_the_content() );
				if ( '' !== $raw_content && ! has_shortcode( $raw_content, 'mw_receipt_generator' ) ) :
					?>
					<div class="mwib-gen-seo-content mwib-entry-content">
						<?php the_content(); ?>
					</div>
					<?php
				endif;
			endwhile;
			?>
		</div>
	</section>
</main>

<?php
get_footer();
