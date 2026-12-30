<?php
/**
 * Agentic Browsing Readiness:
 * - Dynamic Markdown /blog/llms.txt endpoint (auto-lists free tools & published articles)
 * - Discovery <link rel="alternate" type="text/markdown"> in <head>
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

/**
 * Intercept /llms.txt requests on the WordPress blog and serve valid Markdown.
 */
function mwib_serve_llms_txt(): void {
	$req_uri  = isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	$req_path = trim( (string) wp_parse_url( $req_uri, PHP_URL_PATH ), '/' );
	$home_rel = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	$expected = '' !== $home_rel ? $home_rel . '/llms.txt' : 'llms.txt';

	if ( $req_path !== $expected && 'llms.txt' !== $req_path ) {
		return;
	}

	status_header( 200 );
	header( 'Content-Type: text/markdown; charset=utf-8' );
	header( 'X-Robots-Tag: noindex' );
	header( 'Cache-Control: public, max-age=3600' );

	$site_name = get_bloginfo( 'name' ) ?: 'MW Invoice Blog';
	$site_desc = get_bloginfo( 'description' ) ?: 'Panduan invoice, pajak PPN/PPh, kwitansi resmi, dan manajemen arus kas bisnis Indonesia.';
	$parent    = mwib_parent_url();

	$lines = array(
		'# ' . $site_name,
		'',
		'> ' . $site_desc . ' Dikelola oleh MW Invoice (' . $parent . '), platform invoice, kwitansi, pajak Indonesia, dan penagihan WhatsApp otomatis untuk bisnis di Indonesia.',
		'',
		'## Aplikasi Utama',
		'- [MW Invoice — Aplikasi Penagihan Bisnis Indonesia](' . $parent . '): Buat invoice dalam 30 detik, PPN 11% / DPP Nilai Lain 11/12, PPh 23, Portal Klien, dan pengingat WhatsApp otomatis.',
		'- [Daftar Gratis Selamanya](' . mwib_parent_url( 'register' ) . '): Mulai menggunakan MW Invoice secara gratis tanpa kartu kredit.',
		'',
		'## Alat Bisnis Gratis',
		'- [Generator Invoice Gratis](' . home_url( '/generator-invoice-gratis/' ) . '): Buat invoice multi-item dengan 4 template PDF A4, PPN/PPh, Terbilang otomatis, dan kirim WhatsApp.',
		'- [Kalkulator PPN 11%, DPP Nilai Lain & PPh 23](' . home_url( '/kalkulator-ppn-pph/' ) . '): Hitung PPN 11%, DPP Nilai Lain 11/12 (PMK 131/2024), PPh 23/Final/21, dan Bea Meterai Rp10.000.',
		'- [Contoh & Generator Kwitansi Resmi](' . home_url( '/contoh-kwitansi/' ) . '): Buat kwitansi pembayaran resmi ber-cap LUNAS, Terbilang otomatis, dan cetak PDF.',
		'',
		'## Artikel Panduan Terbaru',
	);

	$posts = get_posts(
		array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'orderby'        => 'date',
			'order'          => 'DESC',
		)
	);

	foreach ( $posts as $p ) {
		$excerpt = has_excerpt( $p ) ? $p->post_excerpt : wp_strip_all_tags( strip_shortcodes( $p->post_content ) );
		$summary = wp_trim_words( preg_replace( '/\s+/', ' ', trim( $excerpt ) ), 22, '...' );
		$lines[] = '- [' . get_the_title( $p ) . '](' . get_permalink( $p ) . '): ' . $summary;
	}

	$lines[] = '';
	$lines[] = '## Peta Situs';
	$lines[] = '- [XML Sitemap Blog](' . home_url( '/wp-sitemap.xml' ) . ')';

	echo implode( "\n", $lines ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	exit;
}
add_action( 'init', 'mwib_serve_llms_txt', 1 );

/**
 * Output Markdown / llms.txt discovery links in <head> for AI agents.
 */
function mwib_agentic_head_links(): void {
	echo '<link rel="alternate" type="text/markdown" title="MW Invoice LLMs.txt" href="' . esc_url( mwib_parent_url( 'llms.txt' ) ) . '">' . "\n";
	echo '<link rel="alternate" type="text/markdown" title="MW Invoice Blog LLMs.txt" href="' . esc_url( home_url( '/llms.txt' ) ) . '">' . "\n";
	echo '<link rel="ard" type="application/json" href="' . esc_url( mwib_parent_url( '.well-known/ard.json' ) ) . '">' . "\n";
}
add_action( 'wp_head', 'mwib_agentic_head_links', 6 );
