<?php
/**
 * Clean Blog Sidebar — MW Invoice Quick Tools + Categories + Optional Widgets
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

$categories = get_categories(
	array(
		'orderby'    => 'count',
		'order'      => 'DESC',
		'number'     => 8,
		'hide_empty' => true,
	)
);
?>
<aside class="mwib-sidebar" aria-label="<?php esc_attr_e( 'Sidebar Blog', 'mw-invoice-blog' ); ?>">
	<div class="mwib-sidebar-sticky">
		<section class="mwib-side-card mwib-side-cta">
			<span class="mwib-side-badge"><?php esc_html_e( 'Gratis Selamanya', 'mw-invoice-blog' ); ?></span>
			<h2><?php esc_html_e( 'Buat Invoice & Kwitansi dalam 30 Detik', 'mw-invoice-blog' ); ?></h2>
			<p><?php esc_html_e( 'Hitung PPN/PPh otomatis, cetak PDF A4 rapi, dan kirim pengingat tagihan langsung ke WhatsApp klien.', 'mw-invoice-blog' ); ?></p>
			<a class="mwib-btn mwib-btn-white mwib-btn-block" href="<?php echo esc_url( mwib_parent_url( 'register' ) ); ?>">
				<?php esc_html_e( 'Coba MW Invoice Gratis', 'mw-invoice-blog' ); ?>
				<?php echo mwib_icon( 'arrow-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>
		</section>

		<section class="mwib-side-card">
			<h2 class="mwib-widget-title"><?php esc_html_e( 'Alat Bisnis Gratis', 'mw-invoice-blog' ); ?></h2>
			<ul class="mwib-tools-list">
				<li><a href="<?php echo esc_url( home_url( '/kalkulator-ppn-pph/' ) ); ?>"><span><?php esc_html_e( 'Kalkulator PPN 11% & PPh 23', 'mw-invoice-blog' ); ?></span><?php echo mwib_icon( 'arrow-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/generator-invoice-gratis/' ) ); ?>"><span><?php esc_html_e( 'Generator Invoice Gratis', 'mw-invoice-blog' ); ?></span><?php echo mwib_icon( 'arrow-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></li>
				<li><a href="<?php echo esc_url( home_url( '/contoh-kwitansi/' ) ); ?>"><span><?php esc_html_e( 'Generator Kwitansi Resmi', 'mw-invoice-blog' ); ?></span><?php echo mwib_icon( 'arrow-r' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></a></li>
			</ul>
		</section>

		<?php if ( ! empty( $categories ) ) : ?>
			<section class="mwib-side-card">
				<h2 class="mwib-widget-title"><?php esc_html_e( 'Topik Pilihan', 'mw-invoice-blog' ); ?></h2>
				<div class="mwib-side-cats">
					<?php foreach ( $categories as $cat ) : ?>
						<a href="<?php echo esc_url( get_category_link( $cat->term_id ) ); ?>">
							<span><?php echo esc_html( $cat->name ); ?></span>
							<span class="mwib-mono-meta"><?php echo (int) $cat->count; ?></span>
						</a>
					<?php endforeach; ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( is_active_sidebar( 'sidebar-blog' ) ) : ?>
			<?php dynamic_sidebar( 'sidebar-blog' ); ?>
		<?php endif; ?>
	</div>
</aside>
