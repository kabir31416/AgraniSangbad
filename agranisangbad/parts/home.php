<?php
/** The theme's own homepage: newest stories, then a block for each category. */
defined( 'ABSPATH' ) || exit;
$agrani_top  = agrani_theme_query( array( 'posts_per_page' => max( 3, min( 9, (int) agrani_theme_option( 'home_latest' ) ) ) ) )->posts;
$agrani_seen = wp_list_pluck( $agrani_top, 'ID' );
?>
<main id="content" class="wrap home">
	<h1 class="screen-reader-text"><?php bloginfo( 'name' ); ?></h1>
	<?php if ( ! $agrani_top ) : ?>
		<p class="empty"><?php esc_html_e( 'No news found.', 'agranisangbad' ); ?></p>
	<?php else : ?>
		<section class="front" aria-label="<?php esc_attr_e( 'Latest', 'agranisangbad' ); ?>">
			<?php agrani_theme_each( array_slice( $agrani_top, 0, 1 ), 'parts/card', array( 'lead' => true ) ); ?>
			<div class="headlines"><?php agrani_theme_each( array_slice( $agrani_top, 1 ), 'parts/headline' ); ?></div>
		</section>
	<?php endif; ?>
	<?php
	foreach ( agrani_theme_home_categories() as $agrani_cat ) :
		$agrani_posts = agrani_theme_query( array( 'cat' => $agrani_cat->term_id, 'posts_per_page' => 5, 'post__not_in' => $agrani_seen ) )->posts;
		if ( ! $agrani_posts ) {
			continue;
		}
		$agrani_seen = array_merge( $agrani_seen, wp_list_pluck( $agrani_posts, 'ID' ) );
		?>
		<section class="block">
			<div class="section-title section-title--more">
				<h2><a href="<?php echo esc_url( get_category_link( $agrani_cat ) ); ?>"><?php echo esc_html( $agrani_cat->name ); ?></a></h2>
				<a href="<?php echo esc_url( get_category_link( $agrani_cat ) ); ?>" aria-label="<?php echo esc_attr( $agrani_cat->name . ': ' . __( 'See all', 'agranisangbad' ) ); ?>"><?php esc_html_e( 'See all', 'agranisangbad' ); ?></a>
			</div>
			<div class="block__body">
				<?php agrani_theme_each( array_slice( $agrani_posts, 0, 1 ), 'parts/card', array( 'excerpt' => true, 'heading' => 'h3', 'category' => false ) ); ?>
				<div class="headlines headlines--two"><?php agrani_theme_each( array_slice( $agrani_posts, 1 ), 'parts/headline' ); ?></div>
			</div>
		</section>
	<?php endforeach; ?>
</main>
