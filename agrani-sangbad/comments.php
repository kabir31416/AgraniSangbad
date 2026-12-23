<?php
defined( 'ABSPATH' ) || exit;
if ( post_password_required() ) {
	return;
}
?>
<section id="comments" class="comments">
	<?php if ( have_comments() ) : ?>
		<h2 class="section-title"><?php echo esc_html( agrani_bn_digits( get_comments_number() ) ); ?>টি মন্তব্য</h2>
		<ol class="comment-list"><?php wp_list_comments( array( 'style' => 'ol', 'short_ping' => true, 'avatar_size' => 44 ) ); ?></ol>
		<?php the_comments_pagination(); ?>
	<?php endif; ?>
	<?php comment_form( array( 'title_reply' => 'মন্তব্য করুন', 'label_submit' => 'মন্তব্য পাঠান' ) ); ?>
</section>
