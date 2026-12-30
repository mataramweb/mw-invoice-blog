<?php
/**
 * Single Post Template — Clean Editorial Reading Experience + SEO Structure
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
		$cat       = mwib_primary_category();
		$dates     = mwib_post_date_label();
		$read_mins = mwib_reading_time();
		$share_url = rawurlencode( get_permalink() );
		$share_txt = rawurlencode( get_the_title() );
		?>
		<div class="mwib-single-header-wrap">
			<div class="mwib-wrap">
				<?php mwib_breadcrumbs(); ?>

				<header class="mwib-single-header">
					<?php if ( $cat ) : ?>
						<a class="mwib-pill" href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
							<?php echo esc_html( $cat->name ); ?>
						</a>
					<?php endif; ?>

					<h1 class="mwib-single-title"><?php the_title(); ?></h1>

					<div class="mwib-single-meta">
						<div class="mwib-author-mini">
							<?php echo get_avatar( get_the_author_meta( 'ID' ), 36, '', get_the_author(), array( 'class' => 'mwib-avatar' ) ); ?>
							<div>
								<span class="mwib-author-name"><?php the_author(); ?></span>
								<div class="mwib-meta-dates">
									<time datetime="<?php echo esc_attr( $dates['published_iso'] ); ?>"><?php echo esc_html( $dates['published'] ); ?></time>
									<?php if ( $dates['is_updated'] ) : ?>
										<span class="mwib-dot" aria-hidden="true">&middot;</span>
										<span><?php echo esc_html( sprintf( __( 'Diperbarui %s', 'mw-invoice-blog' ), $dates['modified'] ) ); ?></span>
									<?php endif; ?>
									<span class="mwib-dot" aria-hidden="true">&middot;</span>
									<span class="mwib-mono-meta"><?php echo esc_html( $read_mins . ' ' . __( 'menit baca', 'mw-invoice-blog' ) ); ?></span>
								</div>
							</div>
						</div>
					</div>
				</header>
			</div>
		</div>

		<div class="mwib-wrap mwib-single-layout">
			<article id="post-<?php the_ID(); ?>" <?php post_class( 'mwib-article' ); ?>>
				<?php if ( has_post_thumbnail() ) : ?>
					<figure class="mwib-featured-figure">
						<?php
						the_post_thumbnail(
							'mwib-featured',
							array(
								'loading'       => 'eager',
								'fetchpriority' => 'high',
								'decoding'      => 'async',
							)
						);
						$caption = get_the_post_thumbnail_caption();
						if ( $caption ) :
							echo '<figcaption>' . esc_html( $caption ) . '</figcaption>';
						endif;
						?>
					</figure>
				<?php endif; ?>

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

				<footer class="mwib-article-foot">
					<?php
					$tags = get_the_tags();
					if ( ! empty( $tags ) && ! is_wp_error( $tags ) ) :
						?>
						<div class="mwib-tags" aria-label="<?php esc_attr_e( 'Tag Artikel', 'mw-invoice-blog' ); ?>">
							<?php foreach ( $tags as $tag ) : ?>
								<a href="<?php echo esc_url( get_tag_link( $tag->term_id ) ); ?>">#<?php echo esc_html( $tag->name ); ?></a>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>

					<div class="mwib-share">
						<span class="mwib-share-label"><?php esc_html_e( 'Bagikan artikel:', 'mw-invoice-blog' ); ?></span>
						<div class="mwib-share-btns">
							<a class="mwib-share-btn" href="https://wa.me/?text=<?php echo esc_attr( $share_txt . '%20' . $share_url ); ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
							<a class="mwib-share-btn" href="https://www.linkedin.com/sharing/share-offsite/?url=<?php echo esc_attr( $share_url ); ?>" target="_blank" rel="noopener noreferrer">LinkedIn</a>
							<a class="mwib-share-btn" href="https://twitter.com/intent/tweet?text=<?php echo esc_attr( $share_txt ); ?>&amp;url=<?php echo esc_attr( $share_url ); ?>" target="_blank" rel="noopener noreferrer">X</a>
							<button type="button" class="mwib-share-btn" data-copy-url="<?php echo esc_url( get_permalink() ); ?>"><?php esc_html_e( 'Salin Tautan', 'mw-invoice-blog' ); ?></button>
						</div>
					</div>
				</footer>

				<section class="mwib-author-box" aria-label="<?php esc_attr_e( 'Tentang Penulis', 'mw-invoice-blog' ); ?>">
					<?php echo get_avatar( get_the_author_meta( 'ID' ), 56, '', get_the_author(), array( 'class' => 'mwib-avatar-lg' ) ); ?>
					<div>
						<span class="mwib-author-role"><?php esc_html_e( 'Ditulis oleh', 'mw-invoice-blog' ); ?></span>
						<h2 class="mwib-author-box-name">
							<a href="<?php echo esc_url( get_author_posts_url( (int) get_the_author_meta( 'ID' ) ) ); ?>"><?php the_author(); ?></a>
						</h2>
						<p>
							<?php
							$bio = get_the_author_meta( 'description' );
							echo esc_html( $bio ?: __( 'Tim editorial MW Invoice yang berbagi panduan praktis seputar invoice, pajak, dan pengelolaan arus kas bisnis di Indonesia.', 'mw-invoice-blog' ) );
							?>
						</p>
					</div>
				</section>

				<?php
				if ( comments_open() || get_comments_number() ) :
					comments_template();
				endif;
				?>
			</article>

			<?php get_sidebar(); ?>
		</div>

		<?php
		$related = mwib_get_related_posts( get_the_ID(), 3 );
		if ( $related->have_posts() ) :
			?>
			<section class="mwib-related-section" aria-label="<?php esc_attr_e( 'Artikel Terkait', 'mw-invoice-blog' ); ?>">
				<div class="mwib-wrap">
					<div class="mwib-sec-head">
						<h2><?php esc_html_e( 'Artikel Terkait Lainnya', 'mw-invoice-blog' ); ?></h2>
						<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Lihat semua artikel', 'mw-invoice-blog' ); ?> &rarr;</a>
					</div>
					<div class="mwib-grid">
						<?php
						while ( $related->have_posts() ) :
							$related->the_post();
							get_template_part( 'template-parts/post-card', null, array( 'featured' => false, 'heading' => 'h3' ) );
						endwhile;
						wp_reset_postdata();
						?>
					</div>
				</div>
			</section>
		<?php endif; ?>
	<?php endwhile; ?>
</main>

<?php
get_footer();
