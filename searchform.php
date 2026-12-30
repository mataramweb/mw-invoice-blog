<?php
/**
 * Accessible Search Form Template
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

$uid = wp_unique_id( 'mwib-s-' );
?>
<form role="search" method="get" class="mwib-search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>" toolname="search_mw_invoice_blog" tooldescription="Cari artikel panduan invoice, pajak PPN/PPh, kwitansi resmi, dan manajemen arus kas di Blog MW Invoice">
	<label class="mwib-sr-only" for="<?php echo esc_attr( $uid ); ?>"><?php esc_html_e( 'Cari artikel', 'mw-invoice-blog' ); ?></label>
	<input
		id="<?php echo esc_attr( $uid ); ?>"
		type="search"
		class="mwib-search-input"
		placeholder="<?php esc_attr_e( 'Cari panduan invoice, PPN 11%, PPh 23, kwitansi…', 'mw-invoice-blog' ); ?>"
		value="<?php echo esc_attr( get_search_query() ); ?>"
		name="s"
		toolparamdescription="Kata kunci pencarian artikel blog dalam Bahasa Indonesia"
		required
	>
	<button type="submit" class="mwib-search-submit">
		<?php echo mwib_icon( 'search' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
		<span><?php esc_html_e( 'Cari', 'mw-invoice-blog' ); ?></span>
	</button>
</form>
