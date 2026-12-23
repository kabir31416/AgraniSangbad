<?php
/** News card. $args: lead (bool), excerpt (bool), heading (h2|h3), category (bool). */
defined( 'ABSPATH' ) || exit;
$agrani_args  = wp_parse_args( $args, array( 'lead' => false, 'excerpt' => false, 'heading' => 'h2', 'category' => true ) );
$agrani_tag   = 'h3' === $agrani_args['heading'] ? 'h3' : 'h2';
$agrani_cat   = $agrani_args['category'] ? agrani_theme_primary_category( get_the_ID() ) : null;
if ( $agrani_cat && is_category( $agrani_cat->term_id ) ) {
	$agrani_cat = null; // The page heading already says it.
}
$agrani_image = agrani_theme_card_image( $agrani_args['lead'] ? 'large' : 'medium_large', $agrani_args['lead'] ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array() );
?>
<article <?php post_class( 'card' . ( $agrani_args['lead'] ? ' card--lead' : '' ) . ( $agrani_image ? '' : ' card--text' ) ); ?>>
	<?php if ( $agrani_image ) : ?>
		<a class="card__image" href="<?php the_permalink(); ?>" tabindex="-1" aria-hidden="true"><?php echo $agrani_image; // phpcs:ignore ?></a>
	<?php endif; ?>
	<div>
		<?php if ( $agrani_cat ) : ?>
			<a class="card__category" href="<?php echo esc_url( get_category_link( $agrani_cat ) ); ?>"><?php echo esc_html( $agrani_cat->name ); ?></a>
		<?php endif; ?>
		<<?php echo $agrani_tag; // phpcs:ignore ?> class="card__title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></<?php echo $agrani_tag; // phpcs:ignore ?>>
		<?php if ( $agrani_args['excerpt'] || $agrani_args['lead'] ) : ?>
			<p class="card__excerpt"><?php echo esc_html( wp_trim_words( get_the_excerpt(), 26, '…' ) ); ?></p>
		<?php endif; ?>
		<time datetime="<?php echo esc_attr( get_the_date( DATE_W3C ) ); ?>"><?php echo esc_html( agrani_theme_date( get_post_timestamp() ) ); ?></time>
	</div>
</article>
