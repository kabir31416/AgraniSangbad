<?php
/** Small picture and headline, for lists beside the main story. */
defined( 'ABSPATH' ) || exit;
$agrani_image = agrani_theme_card_image( 'thumbnail' );
?>
<article class="headline<?php echo $agrani_image ? '' : ' headline--text'; ?>">
	<?php if ( $agrani_image ) : ?>
		<a class="headline__image" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php echo $agrani_image; // phpcs:ignore ?></a>
	<?php endif; ?>
	<div>
		<h3><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h3>
		<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( agrani_theme_date( get_post_timestamp() ) ); ?></time>
	</div>
</article>
