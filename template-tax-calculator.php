<?php
/**
 * Template Name: Kalkulator PPN & PPh (MW Invoice)
 * Description: Halaman khusus Kalkulator PPN 11%, DPP Nilai Lain 11/12 & PPh 23 di Blog.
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
				<span class="mwib-eyebrow"><span class="mwib-eyebrow-dot" aria-hidden="true"></span><?php esc_html_e( 'Alat Bisnis Gratis · Pajak Indonesia', 'mw-invoice-blog' ); ?></span>
				<h1><?php the_title(); ?></h1>
				<p class="mwib-hero-lead">
					<?php esc_html_e( 'Hitung cepat PPN 11%, skema DPP Nilai Lain 11/12 (PMK 131/2024), potongan PPh 23 / PPh Final 4(2) / PPh 21, Bea Meterai Rp10.000, serta kalimat Terbilang Rupiah otomatis.', 'mw-invoice-blog' ); ?>
				</p>
			</div>
		</div>
	</section>

	<section class="mwib-feed-section">
		<div class="mwib-wrap">
			<?php echo mwib_render_tools_nav( 'tax' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo mwib_render_tax_calculator(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			<?php echo mwib_render_smart_upgrade_cta( 'tax' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>

			<?php
			while ( have_posts() ) :
				the_post();
				$raw_content = trim( (string) get_the_content() );
				if ( '' !== $raw_content && ! has_shortcode( $raw_content, 'mw_tax_calculator' ) ) :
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
