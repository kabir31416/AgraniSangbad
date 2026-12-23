<?php
defined( 'ABSPATH' ) || exit;
$agrani_author = agrani_theme_byline( (int) get_post_field( 'post_author', get_the_ID() ) );
if ( '' === $agrani_author['name'] ) {
	return;
}
$agrani_photo = '<img src="' . esc_url( $agrani_author['photo'] ) . '" alt="' . esc_attr( $agrani_author['name'] ) . '" width="88" height="88" loading="lazy">';
?>
<section class="author-box" aria-label="<?php esc_attr_e( 'About the author', 'agranisangbad' ); ?>">
	<?php echo agrani_theme_maybe_link( $agrani_photo, $agrani_author['url'], 'author-box__photo' ); // phpcs:ignore -- escaped above. ?>
	<div>
		<h2><?php echo agrani_theme_maybe_link( esc_html( $agrani_author['name'] ), $agrani_author['url'] ); // phpcs:ignore ?></h2>
		<?php if ( $agrani_author['designation'] ) : ?>
			<p class="author-box__job"><?php echo esc_html( $agrani_author['designation'] ); ?></p>
		<?php endif; ?>
		<?php if ( $agrani_author['bio'] ) : ?>
			<p><?php echo nl2br( esc_html( $agrani_author['bio'] ) ); ?></p>
		<?php endif; ?>
	</div>
</section>
