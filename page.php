<?php
/**
 * Single Page Template
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>

<main id="main-content" class="mwib-main">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<div class="mwib-single-header-wrap">
			<div class="mwib-wrap">
				<?php mwib_breadcrumbs(); ?>
				<header class="mwib-single-header">
					<h1 class="mwib-single-title"><?php the_title(); ?></h1>
				</header>
			</div>
		</div>

		<div class="mwib-wrap mwib-page-wrap">
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'mwib-page-article' ); ?>>
				<div class="mwib-entry-content">
					<?php
					the_content();
					wp_link_pages(
						array(
							'before' => '<div class="mwib-page-links">' . esc_html__( 'Halaman:', 'mw-invoice-blog' ),
							'after'  => '</div>',
						)
					);
					?>
				</div>
			</article>
		</div>
	<?php endwhile; ?>
</main>

<?php
get_footer();
