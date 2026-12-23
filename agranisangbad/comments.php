<?php
defined( 'ABSPATH' ) || exit;
if ( post_password_required() ) {
	return;
}
$agrani_required = (bool) get_option( 'require_name_email' );
$agrani_field    = function ( $name, $label, $type, $autocomplete, $value, $required ) {
	return '<p class="comment-form-' . $name . '"><label for="' . $name . '">' . esc_html( $label ) . ( $required ? ' *' : '' ) . '</label><input id="' . $name . '" name="' . $name . '" type="' . $type . '" autocomplete="' . $autocomplete . '" value="' . esc_attr( $value ) . '"' . ( $required ? ' required' : '' ) . '></p>';
};
$agrani_visitor = wp_get_current_commenter();
?>
<section id="comments" class="comments">
	<?php if ( have_comments() ) : ?>
		<?php /* translators: %s: number of comments */ ?>
		<h2 class="section-title"><?php echo esc_html( sprintf( __( 'Comments (%s)', 'agranisangbad' ), agrani_theme_number( get_comments_number() ) ) ); ?></h2>
		<ol class="comment-list"><?php wp_list_comments( array( 'style' => 'ol', 'type' => 'comment', 'callback' => 'agrani_theme_comment' ) ); ?></ol>
		<?php the_comments_pagination( array( 'prev_text' => __( 'Previous', 'agranisangbad' ), 'next_text' => __( 'Next', 'agranisangbad' ), 'screen_reader_text' => __( 'Page navigation', 'agranisangbad' ) ) ); ?>
	<?php endif; ?>
	<?php
	comment_form(
		array(
			'title_reply_before'   => '<h2 id="reply-title" class="section-title">',
			'title_reply_after'    => '</h2>',
			'title_reply'          => __( 'Leave a comment', 'agranisangbad' ),
			/* translators: %s: name of the person being replied to */
			'title_reply_to'       => __( 'Reply to %s', 'agranisangbad' ),
			'cancel_reply_link'    => __( 'Cancel', 'agranisangbad' ),
			'label_submit'         => __( 'Post comment', 'agranisangbad' ),
			'comment_notes_before' => '<p class="comment-notes">' . esc_html__( 'Your email will not be published. Fields marked * are required.', 'agranisangbad' ) . '</p>',
			'comment_field'        => '<p class="comment-form-comment"><label for="comment">' . esc_html__( 'Comment', 'agranisangbad' ) . ' *</label><textarea id="comment" name="comment" rows="6" maxlength="65525" required></textarea></p>',
			'fields'               => array(
				'author' => $agrani_field( 'author', __( 'Name', 'agranisangbad' ), 'text', 'name', $agrani_visitor['comment_author'], $agrani_required ),
				'email'  => $agrani_field( 'email', __( 'Email', 'agranisangbad' ), 'email', 'email', $agrani_visitor['comment_author_email'], $agrani_required ),
			),
		)
	);
	?>
</section>
