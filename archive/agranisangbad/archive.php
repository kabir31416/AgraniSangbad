<?php
get_header();
if ( is_author() ) {
	$agrani_title = agrani_theme_byline( get_queried_object_id() )['name'];
} elseif ( is_category() || is_tag() || is_tax() ) {
	$agrani_title = single_term_title( '', false );
} elseif ( is_date() ) {
	$agrani_title = agrani_theme_archive_date();
} else {
	$agrani_title = wp_strip_all_tags( get_the_archive_title() );
}
?>
<main id="content" class="wrap layout">
	<div class="layout__main">
		<header class="page-header">
			<h1 class="page-title"><?php echo esc_html( $agrani_title ); ?></h1>
			<?php
			if ( ! is_author() ) {
				the_archive_description( '<div class="page-intro">', '</div>' );
			}
			$agrani_children = is_category() ? get_categories( array( 'parent' => get_queried_object_id() ) ) : array();
			if ( $agrani_children ) :
				?>
				<ul class="subcategories">
					<?php foreach ( $agrani_children as $agrani_child ) : ?>
						<li><a href="<?php echo esc_url( get_category_link( $agrani_child ) ); ?>"><?php echo esc_html( $agrani_child->name ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</header>
		<?php get_template_part( 'parts/list', null, array( 'lead' => is_category() ) ); ?>
	</div>
	<?php get_sidebar(); ?>
</main>
<?php
get_footer();
