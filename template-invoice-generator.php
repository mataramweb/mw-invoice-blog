<?php
/**
 * Template Name: Generator Invoice Gratis (MW Invoice API)
 * Description: Halaman alat Generator Invoice Gratis yang terhubung ke API MW Invoice.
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
				<span class="mwib-eyebrow"><span class="mwib-eyebrow-dot" aria-hidden="true"></span><?php esc_html_e( 'Alat Bisnis Gratis · Powered by MW Invoice API', 'mw-invoice-blog' ); ?></span>
				<h1><?php the_title(); ?></h1>
				<p class="mwib-hero-lead">
					<?php esc_html_e( 'Buat invoice bisnis Indonesia lengkap dengan PPN 11%, DPP Nilai Lain 11/12 (PMK 131/2024), potongan PPh 23/Final, Bea Meterai Rp10.000, Terbilang otomatis, cetak PDF A4, dan kirim tagihan lewat WhatsApp secara gratis.', 'mw-invoice-blog' ); ?>
				</p>
			</div>
		</div>
	</section>

	<section class="mwib-feed-section">
		<div class="mwib-wrap">
			<?php echo mwib_render_tools_nav( 'invoice' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo mwib_render_invoice_generator(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo mwib_render_smart_upgrade_cta( 'invoice' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

			<?php
			while ( have_posts() ) :
				the_post();
				$raw_content = trim( (string) get_the_content() );
				if ( '' !== $raw_content && ! has_shortcode( $raw_content, 'mw_invoice_generator' ) ) :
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
