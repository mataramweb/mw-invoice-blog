<?php
/**
 * Template Part: Clean Blog Article Card
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

$featured  = ! empty( $args['featured'] );
$heading   = ! empty( $args['heading'] ) ? (string) $args['heading'] : 'h2';
$cat       = mwib_primary_category();
$read_mins = mwib_reading_time();
$dates     = mwib_post_date_label();
?>
<article id="post-<?php the_ID(); ?>" <?php post_class( $featured ? 'mwib-card mwib-card--featured' : 'mwib-card' ); ?>>
	<a class="mwib-card-media" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true">
		<?php if ( has_post_thumbnail() ) : ?>
			<?php
			the_post_thumbnail(
				$featured ? 'mwib-featured' : 'mwib-card',
				array(
					'loading'       => $featured ? 'eager' : 'lazy',
					'fetchpriority' => $featured ? 'high' : 'auto',
					'decoding'      => 'async',
					'alt'           => get_the_title(),
				)
			);
			?>
		<?php else : ?>
			<div class="mwib-card-placeholder">
				<img src="<?php echo esc_url( MWIB_URI . '/assets/img/mwsymbol.png' ); ?>" alt="" width="36" height="36" loading="lazy" decoding="async">
				<span><?php echo esc_html( $cat ? $cat->name : 'MW Invoice' ); ?></span>
			</div>
		<?php endif; ?>
	</a>

	<div class="mwib-card-body">
		<div class="mwib-card-meta">
			<?php if ( $cat ) : ?>
				<a class="mwib-pill" href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
					<?php echo esc_html( $cat->name ); ?>
				</a>
			<?php endif; ?>
			<time datetime="<?php echo esc_attr( $dates['published_iso'] ); ?>"><?php echo esc_html( $dates['published'] ); ?></time>
			<span class="mwib-dot" aria-hidden="true">&middot;</span>
			<span class="mwib-mono-meta"><?php echo esc_html( $read_mins . ' ' . __( 'mnt baca', 'mw-invoice-blog' ) ); ?></span>
		</div>

		<<?php echo tag_escape( $heading ); ?> class="mwib-card-title">
			<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
		</<?php echo tag_escape( $heading ); ?>>

		<p class="mwib-card-excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), $featured ? 32 : 20, '…' ) ); ?></p>

		<div class="mwib-card-foot">
			<a class="mwib-read-more" href="<?php the_permalink(); ?>">
				<?php esc_html_e( 'Baca selengkapnya', 'mw-invoice-blog' ); ?>
				<?php echo mwib_icon( 'arrow-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</div>
	</div>
</article>
