<?php
/**
 * Header Template — Matches mwinvoice.id Royal Navy Navigation (#0D47A1)
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<link rel="icon" type="image/png" href="<?php echo esc_url( MWIB_URI . '/assets/img/mwsymbol.png' ); ?>">
<link rel="apple-touch-icon" sizes="180x180" href="<?php echo esc_url( MWIB_URI . '/assets/img/apple-touch-icon.png' ); ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<a class="mwib-skip-link" href="#main-content"><?php esc_html_e( 'Langsung ke konten utama', 'mw-invoice-blog' ); ?></a>

<?php if ( is_singular( 'post' ) ) : ?>
	<div class="mwib-progress" aria-hidden="true"><div class="mwib-progress-bar" id="mwib-progress-bar"></div></div>
<?php endif; ?>

<header class="mwib-nav" role="banner">
	<div class="mwib-wrap mwib-nav-in">
		<div class="mwib-brand-group">
			<a class="mwib-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'MW Invoice Blog Beranda', 'mw-invoice-blog' ); ?>">
				<?php if ( has_custom_logo() ) : ?>
					<?php the_custom_logo(); ?>
				<?php else : ?>
					<span class="mwib-brand-mark">
						<img src="<?php echo esc_url( MWIB_URI . '/assets/img/mwsymbol.png' ); ?>" alt="" width="24" height="24" decoding="async">
					</span>
					<span class="mwib-brand-text">MW Invoice</span>
				<?php endif; ?>
				<span class="mwib-brand-pill">Blog</span>
			</a>
		</div>

		<nav class="mwib-nav-links" aria-label="<?php esc_attr_e( 'Navigasi Utama', 'mw-invoice-blog' ); ?>">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'mwib-menu-list',
						'depth'          => 1,
					)
				);
			} else {
				?>
				<ul class="mwib-menu-list">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo is_home() ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Semua Artikel', 'mw-invoice-blog' ); ?></a></li>
					<li><a class="mwib-nav-app-btn" href="<?php echo esc_url( mwib_parent_url() ); ?>"><?php esc_html_e( 'Aplikasi', 'mw-invoice-blog' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/kalkulator-ppn-pph/' ) ); ?>"><?php esc_html_e( 'Kalkulator Pajak', 'mw-invoice-blog' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/generator-invoice-gratis/' ) ); ?>"><?php esc_html_e( 'Generator Invoice', 'mw-invoice-blog' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/contoh-kwitansi/' ) ); ?>"><?php esc_html_e( 'Contoh Kwitansi', 'mw-invoice-blog' ); ?></a></li>
				</ul>
				<?php
			}
			?>
		</nav>

		<div class="mwib-nav-actions">
			<button type="button" class="mwib-icon-btn" id="mwib-search-toggle" aria-expanded="false" aria-controls="mwib-search-bar" aria-label="<?php esc_attr_e( 'Cari artikel', 'mw-invoice-blog' ); ?>">
				<?php echo mwib_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
			<a class="mwib-btn mwib-btn-ghost mwib-hide-sm" href="<?php echo esc_url( mwib_parent_url( 'login' ) ); ?>"><?php esc_html_e( 'Masuk', 'mw-invoice-blog' ); ?></a>
			<a class="mwib-btn mwib-btn-white mwib-hide-sm" href="<?php echo esc_url( mwib_register_utm_url( 'blog_header' ) ); ?>" data-mwib-track="cta_header"><?php esc_html_e( 'Daftar gratis', 'mw-invoice-blog' ); ?></a>
			<button type="button" class="mwib-icon-btn mwib-mobile-toggle" id="mwib-menu-toggle" aria-expanded="false" aria-controls="mwib-mobile-drawer" aria-label="<?php esc_attr_e( 'Buka menu', 'mw-invoice-blog' ); ?>">
				<?php echo mwib_icon( 'menu' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</button>
		</div>
	</div>

	<div class="mwib-search-drop" id="mwib-search-bar" hidden>
		<div class="mwib-wrap">
			<?php get_search_form(); ?>
		</div>
	</div>

	<div class="mwib-mobile-drawer" id="mwib-mobile-drawer" hidden>
		<div class="mwib-wrap mwib-mobile-drawer-in">
			<?php
			if ( has_nav_menu( 'primary' ) ) {
				wp_nav_menu(
					array(
						'theme_location' => 'primary',
						'container'      => false,
						'menu_class'     => 'mwib-mobile-list',
						'depth'          => 1,
					)
				);
			} else {
				?>
				<ul class="mwib-mobile-list">
					<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Semua Artikel', 'mw-invoice-blog' ); ?></a></li>
					<li><a class="mwib-nav-app-btn mwib-nav-app-btn--mobile" href="<?php echo esc_url( mwib_parent_url() ); ?>"><?php esc_html_e( 'Aplikasi MW Invoice', 'mw-invoice-blog' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/kalkulator-ppn-pph/' ) ); ?>"><?php esc_html_e( 'Kalkulator PPN/PPh', 'mw-invoice-blog' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/generator-invoice-gratis/' ) ); ?>"><?php esc_html_e( 'Generator Invoice Gratis', 'mw-invoice-blog' ); ?></a></li>
					<li><a href="<?php echo esc_url( home_url( '/contoh-kwitansi/' ) ); ?>"><?php esc_html_e( 'Contoh Kwitansi', 'mw-invoice-blog' ); ?></a></li>
				</ul>
				<?php
			}
			?>
			<div class="mwib-mobile-cta">
				<a class="mwib-btn mwib-btn-ghost" href="<?php echo esc_url( mwib_parent_url( 'login' ) ); ?>"><?php esc_html_e( 'Masuk', 'mw-invoice-blog' ); ?></a>
				<a class="mwib-btn mwib-btn-white" href="<?php echo esc_url( mwib_parent_url( 'register' ) ); ?>"><?php esc_html_e( 'Daftar gratis', 'mw-invoice-blog' ); ?></a>
			</div>
		</div>
	</div>
</header>
