<?php
/**
 * Technical SEO, Open Graph, Twitter Card & Connected JSON-LD @graph Schema
 * Auto-disables duplicate meta/schema when Yoast SEO, Rank Math, or AIOSEO is active.
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Detect if a major SEO plugin is active to prevent duplicate meta/schema output.
 */
function mwib_has_seo_plugin(): bool {
	return defined( 'WPSEO_VERSION' )
		|| defined( 'RANK_MATH_VERSION' )
		|| defined( 'AIOSEO_VERSION' )
		|| class_exists( 'The_SEO_Framework\\Load' );
}

/**
 * Trim text cleanly to a maximum character length on word boundary.
 */
function mwib_trim_chars( string $text, int $max = 155 ): string {
	$clean = trim( (string) preg_replace( '/\s+/', ' ', $text ) );
	if ( mb_strlen( $clean, 'UTF-8' ) <= $max ) {
		return $clean;
	}
	$cut = mb_substr( $clean, 0, $max - 1, 'UTF-8' );
	$sp  = mb_strrpos( $cut, ' ', 0, 'UTF-8' );
	if ( false !== $sp && $sp > (int) ( $max * 0.6 ) ) {
		$cut = mb_substr( $cut, 0, $sp, 'UTF-8' );
	}
	return rtrim( $cut, ".,;:!?-–— \t" ) . '…';
}

/**
 * Keep <title> concise (<= 68 chars) for Google & Bing SERP best practices
 * while keeping full descriptive H1 intact inside the page.
 */
function mwib_concise_document_title( string $title ): string {
	if ( mwib_has_seo_plugin() ) {
		return $title;
	}
	$clean = html_entity_decode( $title, ENT_QUOTES, 'UTF-8' );
	if ( mb_strlen( $clean, 'UTF-8' ) <= 68 ) {
		return $title;
	}
	if ( is_singular() ) {
		$short = mwib_trim_chars( wp_strip_all_tags( get_the_title() ), 53 );
		return $short . ' — MW Invoice';
	}
	return mwib_trim_chars( $clean, 68 );
}
add_filter( 'document_title', 'mwib_concise_document_title', 20 );

/**
 * Get clean meta description strictly within 25–155 chars for Google & Bing SEO.
 */
function mwib_get_meta_description(): string {
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$raw = has_excerpt( $post ) ? $post->post_excerpt : wp_strip_all_tags( strip_shortcodes( $post->post_content ) );
			return mwib_trim_chars( $raw, 155 );
		}
	} elseif ( is_category() || is_tag() ) {
		$desc = wp_strip_all_tags( term_description() );
		if ( '' !== $desc ) {
			return mwib_trim_chars( $desc, 155 );
		}
	}

	$default = get_bloginfo( 'description' );
	return mwib_trim_chars(
		$default ?: __( 'Artikel, panduan invoice, pajak PPN/PPh, dan tips keuangan bisnis Indonesia dari MW Invoice.', 'mw-invoice-blog' ),
		155
	);
}

/**
 * Output Open Graph, Twitter Card, and meta description tags.
 */
function mwib_output_meta_tags(): void {
	if ( mwib_has_seo_plugin() ) {
		return;
	}

	$desc      = mwib_get_meta_description();
	$title     = wp_get_document_title();
	$site_name = get_bloginfo( 'name' ) ?: 'MW Invoice Blog';
	$url       = is_singular() ? get_permalink() : home_url( add_query_arg( array(), $GLOBALS['wp']->request ?? '' ) );
	$type      = is_singular( 'post' ) ? 'article' : 'website';
	$image     = MWIB_URI . '/assets/img/apple-touch-icon.png';

	if ( is_singular() && has_post_thumbnail() ) {
		$thumb = wp_get_attachment_image_url( get_post_thumbnail_id(), 'mwib-featured' );
		if ( $thumb ) {
			$image = $thumb;
		}
	}

	echo '<meta name="description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:locale" content="id_ID">' . "\n";
	echo '<meta property="og:type" content="' . esc_attr( $type ) . '">' . "\n";
	echo '<meta property="og:site_name" content="' . esc_attr( $site_name ) . '">' . "\n";
	echo '<meta property="og:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta property="og:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta property="og:url" content="' . esc_url( $url ) . '">' . "\n";
	echo '<meta property="og:image" content="' . esc_url( $image ) . '">' . "\n";
	echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	echo '<meta name="twitter:title" content="' . esc_attr( $title ) . '">' . "\n";
	echo '<meta name="twitter:description" content="' . esc_attr( $desc ) . '">' . "\n";
	echo '<meta name="twitter:image" content="' . esc_url( $image ) . '">' . "\n";

	if ( is_singular( 'post' ) ) {
		echo '<meta property="article:published_time" content="' . esc_attr( get_the_date( DATE_W3C ) ) . '">' . "\n";
		echo '<meta property="article:modified_time" content="' . esc_attr( get_the_modified_date( DATE_W3C ) ) . '">' . "\n";
	}

	// Prevent thin archive indexing on search results or deep pagination if desired.
	if ( is_search() ) {
		echo '<meta name="robots" content="noindex, follow">' . "\n";
	}
}
add_action( 'wp_head', 'mwib_output_meta_tags', 5 );

/**
 * Output connected JSON-LD @graph structured data.
 */
function mwib_output_json_ld(): void {
	if ( mwib_has_seo_plugin() ) {
		return;
	}

	$parent_url = mwib_parent_url();
	$blog_url   = home_url( '/' );
	$org_id     = $parent_url . '#organization';
	$site_id    = $blog_url . '#website';
	$logo_url   = MWIB_URI . '/assets/img/mwsymbol.png';

	$graph = array(
		array(
			'@type' => 'Organization',
			'@id'   => $org_id,
			'name'  => 'MW Invoice',
			'url'   => $parent_url,
			'logo'  => array(
				'@type' => 'ImageObject',
				'url'   => $logo_url,
			),
		),
		array(
			'@type'           => 'WebSite',
			'@id'             => $site_id,
			'url'             => $blog_url,
			'name'            => get_bloginfo( 'name' ) ?: 'MW Invoice Blog',
			'description'     => get_bloginfo( 'description' ),
			'inLanguage'      => 'id-ID',
			'publisher'       => array( '@id' => $org_id ),
			'potentialAction' => array(
				'@type'       => 'SearchAction',
				'target'      => home_url( '/?s={search_term_string}' ),
				'query-input' => 'required name=search_term_string',
			),
		),
	);

	// BreadcrumbList.
	$bc_items = mwib_get_breadcrumb_items();
	if ( count( $bc_items ) >= 2 ) {
		$bc_list = array();
		foreach ( $bc_items as $i => $item ) {
			$bc_list[] = array(
				'@type'    => 'ListItem',
				'position' => $i + 1,
				'name'     => $item['name'],
				'item'     => $item['url'],
			);
		}
		$graph[] = array(
			'@type'           => 'BreadcrumbList',
			'@id'             => ( is_singular() ? get_permalink() : $blog_url ) . '#breadcrumb',
			'itemListElement' => $bc_list,
		);
	}

	// BlogPosting on single posts.
	if ( is_singular( 'post' ) ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$cat        = mwib_primary_category( $post->ID );
			$word_count = str_word_count( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ) );
			$post_img   = has_post_thumbnail( $post->ID )
				? wp_get_attachment_image_url( get_post_thumbnail_id( $post->ID ), 'mwib-featured' )
				: $logo_url;

			$article = array(
				'@type'            => 'BlogPosting',
				'@id'              => get_permalink( $post->ID ) . '#article',
				'isPartOf'         => array( '@id' => $site_id ),
				'mainEntityOfPage' => array(
					'@type' => 'WebPage',
					'@id'   => get_permalink( $post->ID ),
				),
				'headline'         => get_the_title( $post->ID ),
				'description'      => mwib_get_meta_description(),
				'image'            => $post_img,
				'datePublished'    => get_the_date( DATE_W3C, $post->ID ),
				'dateModified'     => get_the_modified_date( DATE_W3C, $post->ID ),
				'wordCount'        => $word_count,
				'inLanguage'       => 'id-ID',
				'author'           => array(
					'@type' => 'Person',
					'name'  => get_the_author_meta( 'display_name', $post->post_author ),
					'url'   => get_author_posts_url( (int) $post->post_author ),
				),
				'publisher'        => array( '@id' => $org_id ),
			);

			if ( $cat ) {
				$article['articleSection'] = $cat->name;
			}

			$graph[] = $article;
		}
	}

	$payload = array(
		'@context' => 'https://schema.org',
		'@graph'   => $graph,
	);

	echo '<script type="application/ld+json">' . wp_json_encode( $payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}
add_action( 'wp_head', 'mwib_output_json_ld', 20 );
