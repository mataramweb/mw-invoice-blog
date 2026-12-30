<?php
/**
 * Archive Template (Category, Tag, Author, Date)
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

get_header();

$categories = get_categories(
	array(
		'orderby'    => 'count',
		'order'      => 'DESC',
		'number'     => 8,
		'hide_empty' => true,
	)
);
$current_cat_id = is_category() ? (int) get_queried_object_id() : 0;
?>

<main id="main-content" class="mwib-main">
	<section class="mwib-archive-hero">
		<div class="mwib-wrap">
			<?php mwib_breadcrumbs(); ?>
			<div class="mwib-archive-head">
				<h1><?php the_archive_title(); ?></h1>
				<?php
				$desc = get_the_archive_description();
				if ( $desc ) :
					echo '<div class="mwib-archive-desc">' . wp_kses_post( $desc ) . '</div>';
				endif;
				?>
			</div>
		</div>
	</section>

	<?php if ( ! empty( $categories ) ) : ?>
		<div class="mwib-cat-strip">
			<div class="mwib-wrap">
				<nav class="mwib-cat-pills" aria-label="<?php esc_attr_e( 'Kategori Artikel', 'mw-invoice-blog' ); ?>">
					<a class="mwib-cat-pill<?php echo 0 === $current_cat_id ? ' is-active' : ''; ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Semua', 'mw-invoice-blog' ); ?></a>
					<?php foreach ( $categories as $cat ) : ?>
						<a class="mwib-cat-pill<?php echo $current_cat_id === (int) $cat->term_id ? ' is-active' : ''; ?>" href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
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
						'mid_size'           => 2,
						'prev_text'          => '&larr; ' . __( 'Sebelumnya', 'mw-invoice-blog' ),
						'next_text'          => __( 'Berikutnya', 'mw-invoice-blog' ) . ' &rarr;',
						'screen_reader_text' => __( 'Navigasi halaman arsip', 'mw-invoice-blog' ),
					)
				);
				?>
			<?php else : ?>
				<div class="mwib-empty">
					<h2><?php esc_html_e( 'Belum ada artikel di arsip ini', 'mw-invoice-blog' ); ?></h2>
					<p><?php esc_html_e( 'Coba lihat kategori lain atau kembali ke halaman utama blog.', 'mw-invoice-blog' ); ?></p>
					<a class="mwib-btn mwib-btn-primary" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Kembali ke Blog', 'mw-invoice-blog' ); ?></a>
				</div>
			<?php endif; ?>
		</div>
	</section>
</main>

<?php
get_footer();
