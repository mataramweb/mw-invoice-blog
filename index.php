<?php
/**
 * Main Index & Blog Home Template
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

get_header();

$eyebrow    = (string) get_theme_mod( 'mwib_hero_eyebrow', 'Blog & Panduan Bisnis' );
$hero_title = (string) get_theme_mod( 'mwib_hero_title', 'Wawasan Invoice, Pajak & Keuangan Bisnis Indonesia' );
$hero_desc  = (string) get_theme_mod( 'mwib_hero_desc', 'Panduan praktis seputar pembuatan invoice, kwitansi resmi, perhitungan PPN/PPh, dan strategi arus kas untuk UMKM hingga perusahaan.' );
$categories = get_categories(
	array(
		'orderby'    => 'count',
		'order'      => 'DESC',
		'number'     => 8,
		'hide_empty' => true,
	)
);
$paged = max( 1, (int) get_query_var( 'paged' ) );
?>

<main id="main-content" class="mwib-main">
	<section class="mwib-hero">
		<div class="mwib-wrap">
			<div class="mwib-hero-in">
				<span class="mwib-eyebrow"><span class="mwib-eyebrow-dot" aria-hidden="true"></span><?php echo esc_html( $eyebrow ); ?></span>
				<h1><?php echo esc_html( $hero_title ); ?></h1>
				<p class="mwib-hero-lead"><?php echo esc_html( $hero_desc ); ?></p>
				<div class="mwib-hero-search">
					<?php get_search_form(); ?>
				</div>
			</div>
		</div>
	</section>

	<?php if ( ! empty( $categories ) ) : ?>
		<div class="mwib-cat-strip">
			<div class="mwib-wrap">
				<nav class="mwib-cat-pills" aria-label="<?php esc_attr_e( 'Kategori Artikel', 'mw-invoice-blog' ); ?>">
					<a class="mwib-cat-pill is-active" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Semua', 'mw-invoice-blog' ); ?></a>
					<?php foreach ( $categories as $cat ) : ?>
						<a class="mwib-cat-pill" href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
							<?php echo esc_html( $cat->name ); ?>
							<span><?php echo (int) $cat->count; ?></span>
						</a>
					<?php endforeach; ?>
				</nav>
			</div>
		</div>
	<?php endif; ?>

	<section class="mwib-feed-section">
		<div class="mwib-wrap">
			<?php if ( have_posts() ) : ?>
				<?php
				$post_index = 0;
				$has_grid   = false;
				while ( have_posts() ) :
					the_post();
					if ( 0 === $post_index && 1 === $paged ) :
						?>
						<div class="mwib-featured-wrap">
							<?php get_template_part( 'template-parts/post-card', null, array( 'featured' => true, 'heading' => 'h2' ) ); ?>
						</div>
						<?php
					else :
						if ( ! $has_grid ) :
							$has_grid = true;
							echo '<div class="mwib-grid">';
						endif;
						get_template_part( 'template-parts/post-card', null, array( 'featured' => false, 'heading' => 'h2' ) );
					endif;
					$post_index++;
				endwhile;

				if ( $has_grid ) :
					echo '</div>';
				endif;

				the_posts_pagination(
					array(
						'mid_size'           => 2,
						'prev_text'          => '&larr; ' . __( 'Sebelumnya', 'mw-invoice-blog' ),
						'next_text'          => __( 'Berikutnya', 'mw-invoice-blog' ) . ' &rarr;',
						'screen_reader_text' => __( 'Navigasi halaman artikel', 'mw-invoice-blog' ),
					)
				);
				?>
			<?php else : ?>
				<div class="mwib-empty">
					<h2><?php esc_html_e( 'Belum ada artikel dipublikasikan', 'mw-invoice-blog' ); ?></h2>
					<p><?php esc_html_e( 'Mulai tulis panduan invoice, pajak, atau tips bisnis pertama Anda dari dashboard WordPress.', 'mw-invoice-blog' ); ?></p>
				</div>
			<?php endif; ?>
		</div>
	</section>
</main>

<?php
get_footer();
