<?php
/** One news card. Expects $args from agrani_news_card(). */
defined( 'ABSPATH' ) || exit;
$agrani_cats = get_the_category();
$agrani_tag  = in_array( $args['tag'], array( 'h2', 'h3', 'h4' ), true ) ? $args['tag'] : 'h3';
?>
<article class="agrani-card<?php echo has_post_thumbnail() && $args['image'] ? '' : ' agrani-card--text'; ?>">
	<?php if ( $args['image'] && has_post_thumbnail() ) : ?>
		<a class="agrani-card__image" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( $args['size'], array( 'alt' => '' ) ); ?></a>
	<?php endif; ?>
	<div class="agrani-card__body">
		<?php if ( $agrani_cats ) : ?>
			<a class="agrani-card__category" href="<?php echo esc_url( get_category_link( $agrani_cats[0] ) ); ?>"><?php echo esc_html( $agrani_cats[0]->name ); ?></a>
		<?php endif; ?>
		<<?php echo $agrani_tag; // phpcs:ignore ?> class="agrani-card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></<?php echo $agrani_tag; // phpcs:ignore ?>>
		<?php if ( $args['excerpt'] ) : ?>
			<p class="agrani-card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 24, '…' ) ); ?></p>
		<?php endif; ?>
		<time class="agrani-card__date" datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( agrani_bn_date( get_post_timestamp() ) ); ?></time>
	</div>
</article>
