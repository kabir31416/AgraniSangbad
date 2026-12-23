<?php
/** News card. $args: lead (bool), excerpt (bool). */
defined( 'ABSPATH' ) || exit;
$agrani_args = wp_parse_args( $args, array( 'lead' => false, 'excerpt' => false ) );
$agrani_cat  = agrani_theme_primary_category( get_the_ID() );
?>
<article <?php post_class( 'card' . ( $agrani_args['lead'] ? ' card--lead' : '' ) ); ?>>
	<?php if ( has_post_thumbnail() ) : ?>
		<a class="card__image" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php the_post_thumbnail( $agrani_args['lead'] ? 'large' : 'medium_large', array( 'alt' => '' ) ); ?></a>
	<?php endif; ?>
	<div>
		<?php if ( $agrani_cat ) : ?>
			<a class="card__category" href="<?php echo esc_url( get_category_link( $agrani_cat ) ); ?>"><?php echo esc_html( $agrani_cat->name ); ?></a>
		<?php endif; ?>
		<h2 class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
		<?php if ( $agrani_args['excerpt'] || $agrani_args['lead'] ) : ?>
			<p class="card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 26, '…' ) ); ?></p>
		<?php endif; ?>
		<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( agrani_bn_date( get_post_timestamp() ) ); ?></time>
	</div>
</article>
