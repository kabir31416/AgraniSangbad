<?php
defined( 'ABSPATH' ) || exit;
$agrani_lists = array_filter(
	array(
		'latest'  => array( __( 'Latest', 'agranisangbad' ), agrani_theme_query( array( 'posts_per_page' => 6, 'post__not_in' => is_single() ? array( get_queried_object_id() ) : array() ) )->posts ),
		'popular' => array( __( 'Popular', 'agranisangbad' ), agrani_theme_popular( 6 ) ),
	),
	function ( $list ) {
		return (bool) $list[1];
	}
);
?>
<aside class="sidebar" aria-label="<?php esc_attr_e( 'More news', 'agranisangbad' ); ?>">
	<?php agrani_theme_ad( 'sidebar' ); ?>
	<?php if ( $agrani_lists ) : ?>
		<div class="switcher" data-switcher>
			<?php foreach ( $agrani_lists as $agrani_key => $agrani_list ) : ?>
				<section id="news-<?php echo esc_attr( $agrani_key ); ?>">
					<h2 class="section-title"><?php echo esc_html( $agrani_list[0] ); ?></h2>
					<div class="headlines"><?php agrani_theme_each( $agrani_list[1], 'parts/headline' ); ?></div>
				</section>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
	<?php dynamic_sidebar( 'sidebar-1' ); ?>
</aside>
