<?php
/**
 * Helper Functions — Reading Time, Breadcrumbs, TOC, SVG Icons, Related Posts
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get parent site URL (defaults to https://mwinvoice.id).
 */
function mwib_parent_url( string $path = '' ): string {
	$base = rtrim( (string) get_theme_mod( 'mwib_parent_url', 'https://mwinvoice.id' ), '/' );
	if ( '' === $path ) {
		return $base . '/';
	}
	return $base . '/' . ltrim( $path, '/' );
}

/**
 * Estimate reading time in minutes (200 wpm).
 */
function mwib_reading_time( ?int $post_id = null ): int {
	$post_id = $post_id ?: get_the_ID();
	if ( ! $post_id ) {
		return 1;
	}
	$content = (string) get_post_field( 'post_content', $post_id );
	$words   = str_word_count( wp_strip_all_tags( strip_shortcodes( $content ) ) );
	return max( 1, (int) ceil( $words / 200 ) );
}

/**
 * Format post date cleanly in Indonesian / site locale.
 */
function mwib_post_date_label( ?int $post_id = null ): array {
	$post_id   = $post_id ?: get_the_ID();
	$published = get_the_date( 'j M Y', $post_id );
	$pub_iso   = get_the_date( DATE_W3C, $post_id );
	$mod_time  = (int) get_the_modified_time( 'U', $post_id );
	$pub_time  = (int) get_the_time( 'U', $post_id );
	$is_updated = ( $mod_time - $pub_time ) > DAY_IN_SECONDS;

	return array(
		'published'     => $published,
		'published_iso' => $pub_iso,
		'modified'      => get_the_modified_date( 'j M Y', $post_id ),
		'modified_iso'  => get_the_modified_date( DATE_W3C, $post_id ),
		'is_updated'    => $is_updated,
	);
}

/**
 * Get primary category of a post.
 */
function mwib_primary_category( ?int $post_id = null ): ?WP_Term {
	$post_id = $post_id ?: get_the_ID();
	$cats    = get_the_category( $post_id );
	if ( empty( $cats ) || is_wp_error( $cats ) ) {
		return null;
	}
	// Prefer non-"Uncategorized" if multiple exist.
	foreach ( $cats as $cat ) {
		if ( 'uncategorized' !== $cat->slug ) {
			return $cat;
		}
	}
	return $cats[0];
}

/**
 * Build breadcrumb items array (used by both visual breadcrumbs and JSON-LD).
 *
 * @return array<int, array{name:string, url:string}>
 */
function mwib_get_breadcrumb_items(): array {
	$items = array(
		array(
			'name' => 'MW Invoice',
			'url'  => mwib_parent_url(),
		),
		array(
			'name' => __( 'Blog', 'mw-invoice-blog' ),
			'url'  => home_url( '/' ),
		),
	);

	if ( is_singular( 'post' ) ) {
		$cat = mwib_primary_category();
		if ( $cat ) {
			$items[] = array(
				'name' => $cat->name,
				'url'  => get_category_link( $cat->term_id ),
			);
		}
		$items[] = array(
			'name' => get_the_title(),
			'url'  => get_permalink(),
		);
	} elseif ( is_category() ) {
		$cat = get_queried_object();
		if ( $cat instanceof WP_Term ) {
			$items[] = array(
				'name' => $cat->name,
				'url'  => get_category_link( $cat->term_id ),
			);
		}
	} elseif ( is_tag() ) {
		$tag = get_queried_object();
		if ( $tag instanceof WP_Term ) {
			$items[] = array(
				'name' => '#' . $tag->name,
				'url'  => get_tag_link( $tag->term_id ),
			);
		}
	} elseif ( is_page() ) {
		$items[] = array(
			'name' => get_the_title(),
			'url'  => get_permalink(),
		);
	} elseif ( is_search() ) {
		$items[] = array(
			'name' => sprintf( __( 'Pencarian: %s', 'mw-invoice-blog' ), get_search_query() ),
			'url'  => get_search_link(),
		);
	} elseif ( is_author() ) {
		$author = get_queried_object();
		if ( $author instanceof WP_User ) {
			$items[] = array(
				'name' => $author->display_name,
				'url'  => get_author_posts_url( $author->ID ),
			);
		}
	}

	return $items;
}

/**
 * Render accessible breadcrumbs.
 */
function mwib_breadcrumbs(): void {
	$items = mwib_get_breadcrumb_items();
	if ( count( $items ) <= 2 ) {
		return;
	}

	echo '<nav class="mwib-breadcrumbs" aria-label="' . esc_attr__( 'Breadcrumb', 'mw-invoice-blog' ) . '"><ol>';
	$last = count( $items ) - 1;
	foreach ( $items as $idx => $item ) {
		echo '<li>';
		if ( $idx < $last ) {
			echo '<a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['name'] ) . '</a>';
			echo '<span class="mwib-bc-sep" aria-hidden="true">/</span>';
		} else {
			echo '<span aria-current="page">' . esc_html( $item['name'] ) . '</span>';
		}
		echo '</li>';
	}
	echo '</ol></nav>';
}

/**
 * Inject unique IDs into H2/H3 headings on single posts and collect TOC items.
 */
function mwib_process_content_toc( string $content ): string {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$GLOBALS['mwib_toc_items'] = array();
	$used_ids                  = array();

	$content = (string) preg_replace_callback(
		'/<h([23])([^>]*)>(.*?)<\/h\1>/is',
		static function ( array $matches ) use ( &$used_ids ): string {
			$level = (int) $matches[1];
			$attrs = $matches[2];
			$inner = $matches[3];
			$text  = trim( wp_strip_all_tags( $inner ) );

			if ( '' === $text ) {
				return $matches[0];
			}

			if ( preg_match( '/\bid=["\']([^"\']+)["\']/i', $attrs, $id_match ) ) {
				$id = sanitize_title( $id_match[1] );
			} else {
				$base_id = sanitize_title( $text );
				if ( '' === $base_id ) {
					$base_id = 'bagian-' . ( count( $GLOBALS['mwib_toc_items'] ) + 1 );
				}
				$id    = $base_id;
				$count = 2;
				while ( isset( $used_ids[ $id ] ) ) {
					$id = $base_id . '-' . $count;
					$count++;
				}
				$attrs .= ' id="' . esc_attr( $id ) . '"';
			}

			$used_ids[ $id ]             = true;
			$GLOBALS['mwib_toc_items'][] = array(
				'level' => $level,
				'id'    => $id,
				'text'  => $text,
			);

			return sprintf( '<h%d%s>%s</h%d>', $level, $attrs, $inner, $level );
		},
		$content
	);

	// Prepend collapsible inline TOC if at least 2 headings exist.
	if ( count( $GLOBALS['mwib_toc_items'] ) >= 2 ) {
		$toc_html  = '<details class="mwib-toc" open>';
		$toc_html .= '<summary class="mwib-toc-head">';
		$toc_html .= '<span>' . esc_html__( 'Daftar Isi Artikel', 'mw-invoice-blog' ) . '</span>';
		$toc_html .= '<span class="mwib-toc-count">' . count( $GLOBALS['mwib_toc_items'] ) . ' ' . esc_html__( 'bagian', 'mw-invoice-blog' ) . '</span>';
		$toc_html .= '</summary>';
		$toc_html .= '<nav aria-label="' . esc_attr__( 'Daftar Isi', 'mw-invoice-blog' ) . '"><ol class="mwib-toc-list">';
		foreach ( $GLOBALS['mwib_toc_items'] as $item ) {
			$cls       = 3 === $item['level'] ? ' class="mwib-toc-sub"' : '';
			$toc_html .= '<li' . $cls . '><a href="#' . esc_attr( $item['id'] ) . '">' . esc_html( $item['text'] ) . '</a></li>';
		}
		$toc_html .= '</ol></nav></details>';

		$content = $toc_html . $content;
	}

	return $content;
}
add_filter( 'the_content', 'mwib_process_content_toc', 20 );

/**
 * Query related posts by category (with recent fallback).
 */
function mwib_get_related_posts( int $post_id, int $limit = 3 ): WP_Query {
	$cat_ids = wp_get_post_categories( $post_id );
	$args    = array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'posts_per_page'      => $limit,
		'post__not_in'        => array( $post_id ),
		'ignore_sticky_posts' => true,
		'no_found_rows'       => true,
	);

	if ( ! empty( $cat_ids ) ) {
		$args['category__in'] = $cat_ids;
	}

	$query = new WP_Query( $args );

	if ( ! $query->have_posts() && ! empty( $cat_ids ) ) {
		unset( $args['category__in'] );
		$query = new WP_Query( $args );
	}

	return $query;
}

/**
 * Minimal crisp inline SVG icons (zero icon font bloat).
 */
function mwib_icon( string $name ): string {
	$icons = array(
		'search'   => '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>',
		'menu'     => '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>',
		'close'    => '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>',
		'clock'    => '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>',
		'calendar' => '<svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>',
		'arrow-r'  => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>',
		'link'     => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/></svg>',
		'share'    => '<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.59 13.51 6.83 3.98M15.41 6.51l-6.82 3.98"/></svg>',
	);

	return $icons[ $name ] ?? '';
}
