<?php
/**
 * Clean Comments Template
 *
 * @package MW_Invoice_Blog
 */

defined( 'ABSPATH' ) || exit;

if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="mwib-comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="mwib-comments-title">
			<?php
			printf(
				/* translators: %d: number of comments */
				esc_html( _n( '%d Komentar', '%d Komentar', get_comments_number(), 'mw-invoice-blog' ) ),
				(int) get_comments_number()
			);
			?>
		</h2>

		<ol class="mwib-comment-list">
			<?php
			wp_list_comments(
				array(
					'style'       => 'ol',
					'short_ping'  => true,
					'avatar_size' => 40,
				)
			);
			?>
		</ol>

		<?php the_comments_navigation(); ?>
	<?php endif; ?>

	<?php
	comment_form(
		array(
			'title_reply'          => __( 'Tulis Komentar', 'mw-invoice-blog' ),
			'label_submit'         => __( 'Kirim Komentar', 'mw-invoice-blog' ),
			'class_submit'         => 'mwib-btn mwib-btn-primary',
			'comment_notes_before' => '<p class="mwib-comment-note">' . esc_html__( 'Alamat email Anda tidak akan dipublikasikan.', 'mw-invoice-blog' ) . '</p>',
		)
	);
	?>
</section>
