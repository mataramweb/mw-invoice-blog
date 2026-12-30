<?php
/**
 * WordPress Customizer Settings for MW Invoice Blog
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

function mwib_customize_register( WP_Customize_Manager $wp_customize ): void {
	$wp_customize->add_panel(
		'mwib_panel',
		array(
			'title'    => __( 'Pengaturan Blog MW Invoice', 'mw-invoice-blog' ),
			'priority' => 25,
		)
	);

	// Section 1: Hero & Website Induk.
	$wp_customize->add_section(
		'mwib_section_hero',
		array(
			'title' => __( 'Hero Blog & Website Induk', 'mw-invoice-blog' ),
			'panel' => 'mwib_panel',
		)
	);

	$fields = array(
		'mwib_parent_url'   => array(
			'label'   => __( 'URL Website Induk', 'mw-invoice-blog' ),
			'default' => 'https://mwinvoice.id',
			'type'    => 'url',
		),
		'mwib_hero_eyebrow' => array(
			'label'   => __( 'Label Badge Hero', 'mw-invoice-blog' ),
			'default' => 'Blog & Panduan Bisnis',
			'type'    => 'text',
		),
		'mwib_hero_title'   => array(
			'label'   => __( 'Judul Hero Blog (H1)', 'mw-invoice-blog' ),
			'default' => 'Wawasan Invoice, Pajak & Keuangan Bisnis Indonesia',
			'type'    => 'text',
		),
		'mwib_hero_desc'    => array(
			'label'   => __( 'Deskripsi Hero Blog', 'mw-invoice-blog' ),
			'default' => 'Panduan praktis seputar pembuatan invoice, kwitansi resmi, perhitungan PPN/PPh, dan strategi arus kas untuk UMKM hingga perusahaan.',
			'type'    => 'textarea',
		),
		'mwib_cta_title'    => array(
			'label'   => __( 'Judul Banner CTA Bawah', 'mw-invoice-blog' ),
			'default' => 'Kirim invoice rapi & tagih klien lebih cepat',
			'type'    => 'text',
		),
		'mwib_cta_desc'     => array(
			'label'   => __( 'Deskripsi Banner CTA Bawah', 'mw-invoice-blog' ),
			'default' => 'Gunakan MW Invoice gratis selamanya — lengkap dengan PPN 11%, Terbilang otomatis, PDF A4, dan pengingat WhatsApp.',
			'type'    => 'textarea',
		),
	);

	foreach ( $fields as $key => $cfg ) {
		$sanitize = 'url' === $cfg['type'] ? 'esc_url_raw' : ( 'textarea' === $cfg['type'] ? 'sanitize_textarea_field' : 'sanitize_text_field' );
		$wp_customize->add_setting(
			$key,
			array(
				'default'           => $cfg['default'],
				'sanitize_callback' => $sanitize,
			)
		);
		$wp_customize->add_control(
			$key,
			array(
				'label'   => $cfg['label'],
				'section' => 'mwib_section_hero',
				'type'    => $cfg['type'],
			)
		);
	}

	// Section 2: GitHub Auto-Update.
	$wp_customize->add_section(
		'mwib_section_github',
		array(
			'title'       => __( 'Auto-Update GitHub', 'mw-invoice-blog' ),
			'description' => __( 'Hubungkan repositori GitHub agar tema dapat diperbarui otomatis dari menu Appearance → Themes.', 'mw-invoice-blog' ),
			'panel'       => 'mwib_panel',
		)
	);

	$wp_customize->add_setting(
		'mwib_github_repo',
		array(
			'default'           => 'mataramweb/mw-invoice-blog',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'mwib_github_repo',
		array(
			'label'       => __( 'Repositori GitHub (owner/repo)', 'mw-invoice-blog' ),
			'description' => __( 'Contoh: mataramweb/mw-invoice-blog. Bisa juga di-override via konstanta MWIB_GITHUB_REPO di wp-config.php.', 'mw-invoice-blog' ),
			'section'     => 'mwib_section_github',
			'type'        => 'text',
		)
	);

	$wp_customize->add_setting(
		'mwib_github_token',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$wp_customize->add_control(
		'mwib_github_token',
		array(
			'label'       => __( 'GitHub Token (Opsional, untuk repo Private)', 'mw-invoice-blog' ),
			'description' => __( 'Kosongkan jika repositori publik. Untuk keamanan ekstra, disarankan mendefinisikan MWIB_GITHUB_TOKEN di wp-config.php.', 'mw-invoice-blog' ),
			'section'     => 'mwib_section_github',
			'type'        => 'password',
		)
	);
}
add_action( 'customize_register', 'mwib_customize_register' );
