<?php
/**
 * Search Results Template
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

get_header();

global $wp_query;
$found = (int) $wp_query->found_posts;
?>

<main id="main-content" class="mwib-main">
	<section class="mwib-archive-hero">
		<div class="mwib-wrap">
			<?php mwib_breadcrumbs(); ?>
			<div class="mwib-archive-head">
				<h1>
					<?php
					printf(
						/* translators: %s: search query */
						esc_html__( 'Hasil pencarian: “%s”', 'mw-invoice-blog' ),
						esc_html( get_search_query() )
					);
					?>
				</h1>
				<p class="mwib-archive-desc">
					<?php
					printf(
						/* translators: %d: total results */
						esc_html__( 'Ditemukan %d artikel yang relevan.', 'mw-invoice-blog' ),
						$found
					);
					?>
				</p>
				<div class="mwib-hero-search mwib-hero-search--light">
					<?php get_search_form(); ?>
				</div>
			</div>
		</div>
	</section>

	<section class="mwib-feed-section">
		<div class="mwib-wrap">
			<?php if ( have_posts() ) : ?>
				<div class="mwib-grid">
					<?php
					while ( have_posts() ) :
						the_post();
						get_template_part( 'template-parts/post-card', null, array( 'featured' => false, 'heading' => 'h2' ) );
					endwhile;
					?>
				</div>
				<?php
				the_posts_pagination(
					array(
						'mid_size'  => 2,
						'prev_text' => '&larr; ' . __( 'Sebelumnya', 'mw-invoice-blog' ),
						'next_text' => __( 'Berikutnya', 'mw-invoice-blog' ) . ' &rarr;',
					)
				);
				?>
			<?php else : ?>
				<div class="mwib-empty">
					<h2><?php esc_html_e( 'Tidak ada artikel yang cocok', 'mw-invoice-blog' ); ?></h2>
					<p><?php esc_html_e( 'Coba gunakan kata kunci lain seperti “invoice”, “PPN”, “PPh 23”, atau “kwitansi”.', 'mw-invoice-blog' ); ?></p>
					<a class="mwib-btn mwib-btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Lihat Semua Artikel', 'mw-invoice-blog' ); ?></a>
				</div>
			<?php endif; ?>
		</div>
	</section>
</main>

<?php
get_footer();
