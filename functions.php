<?php
/**
 * MW Invoice Blog — Theme Functions & Setup
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

define( 'MWIB_VERSION', wp_get_theme()->get( 'Version' ) ?: '1.0.0' );
define( 'MWIB_DIR', get_template_directory() );
define( 'MWIB_URI', get_template_directory_uri() );
define( 'MWIB_SLUG', 'mw-invoice-blog' );

/**
 * Theme setup.
 */
function mwib_setup(): void {
	load_theme_textdomain( 'mw-invoice-blog', MWIB_DIR . '/languages' );

	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'align-wide' );
	add_theme_support( 'wp-block-styles' );
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
			'navigation-widgets',
		)
	);
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 64,
			'width'       => 220,
			'flex-height' => true,
			'flex-width'  => true,
		)
	);

	// Optimized blog thumbnail sizes.
	add_image_size( 'mwib-card', 720, 420, true );
	add_image_size( 'mwib-featured', 1200, 630, true );

	register_nav_menus(
		array(
			'primary' => __( 'Menu Header Utama', 'mw-invoice-blog' ),
			'footer'  => __( 'Menu Footer', 'mw-invoice-blog' ),
		)
	);
}
add_action( 'after_setup_theme', 'mwib_setup' );

/**
 * Set content width for Gutenberg embeds.
 */
function mwib_content_width(): void {
	$GLOBALS['content_width'] = 760;
}
add_action( 'after_setup_theme', 'mwib_content_width', 0 );

/**
 * Register sidebar widget area (optional, clean fallback built in).
 */
function mwib_widgets_init(): void {
	register_sidebar(
		array(
			'name'          => __( 'Sidebar Artikel', 'mw-invoice-blog' ),
			'id'            => 'sidebar-blog',
			'description'   => __( 'Widget opsional di sidebar artikel dan arsip blog.', 'mw-invoice-blog' ),
			'before_widget' => '<section id="%1$s" class="mwib-widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="mwib-widget-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'mwib_widgets_init' );

/**
 * Enqueue styles and scripts (Zero jQuery, Zero CDN).
 */
function mwib_enqueue_assets(): void {
	$css_ver = file_exists( MWIB_DIR . '/assets/css/theme.css' ) ? (string) filemtime( MWIB_DIR . '/assets/css/theme.css' ) : MWIB_VERSION;
	$js_ver  = file_exists( MWIB_DIR . '/assets/js/main.js' ) ? (string) filemtime( MWIB_DIR . '/assets/js/main.js' ) : MWIB_VERSION;

	wp_enqueue_style( 'mwib-theme', MWIB_URI . '/assets/css/theme.css', array(), $css_ver );

	wp_enqueue_script(
		'mwib-main',
		MWIB_URI . '/assets/js/main.js',
		array(),
		$js_ver,
		array(
			'in_footer' => true,
			'strategy'  => 'defer',
		)
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}

	// Dequeue unused block styles on dedicated tool templates for faster FCP/LCP.
	if ( is_page_template( array( 'template-invoice-generator.php', 'template-tax-calculator.php', 'template-receipt-generator.php' ) ) ) {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
		wp_dequeue_style( 'classic-theme-styles' );
		wp_dequeue_style( 'global-styles' );
	}
}
add_action( 'wp_enqueue_scripts', 'mwib_enqueue_assets' );

/**
 * Preload primary local font & add theme-color meta.
 */
function mwib_head_perf(): void {
	echo '<meta name="theme-color" content="#0D47A1">' . "\n";
	echo '<link rel="preload" href="' . esc_url( MWIB_URI . '/assets/fonts/plus-jakarta-sans-latin-wght-normal.woff2' ) . '" as="font" type="font/woff2" crossorigin>' . "\n";
}
add_action( 'wp_head', 'mwib_head_perf', 1 );

/**
 * Remove unnecessary WordPress head bloat for Core Web Vitals.
 */
function mwib_cleanup_head(): void {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
}
add_action( 'init', 'mwib_cleanup_head' );

/**
 * Clean excerpt length & ellipsis.
 */
add_filter( 'excerpt_length', static fn(): int => 24, 999 );
add_filter( 'excerpt_more', static fn(): string => '&hellip;' );

/**
 * Hardening WordPress media uploads: block null-bytes, dangerous double extensions,
 * and PHP/script polyglot payloads.
 *
 * @param array<string, mixed> $file Uploaded file array.
 * @return array<string, mixed>
 */
function mwib_harden_wp_upload( array $file ): array {
	$name = isset( $file['name'] ) ? (string) $file['name'] : '';
	if ( false !== strpos( $name, "\0" ) || preg_match( '/\.(?:php[0-9]?|phtml|phar|htaccess|ini|exe|dll|bat|cmd|sh|js|mjs|html?|shtml|svg)\./i', $name ) ) {
		$file['error'] = __( 'Ditolak demi keamanan: nama berkas mengandung ekstensi ganda berbahaya.', 'mw-invoice-blog' );
		return $file;
	}
	if ( ! empty( $file['tmp_name'] ) && is_readable( (string) $file['tmp_name'] ) ) {
		$head = (string) file_get_contents( (string) $file['tmp_name'], false, null, 0, 4096 );
		if ( preg_match( '/<\?(?:php|=)|<\s*script\b/i', $head ) ) {
			$file['error'] = __( 'Ditolak demi keamanan: terdeteksi kode skrip berbahaya di dalam berkas.', 'mw-invoice-blog' );
			return $file;
		}
	}
	return $file;
}
add_filter( 'wp_handle_upload_prefilter', 'mwib_harden_wp_upload' );

/**
 * Load theme modules.
 */
require_once MWIB_DIR . '/inc/helpers.php';
require_once MWIB_DIR . '/inc/seo.php';
require_once MWIB_DIR . '/inc/customizer.php';
require_once MWIB_DIR . '/inc/analytics.php';
require_once MWIB_DIR . '/inc/invoice-generator.php';
require_once MWIB_DIR . '/inc/tools-tax-receipt.php';
require_once MWIB_DIR . '/inc/class-github-updater.php';

MWIB_GitHub_Updater::init();
