<?php
get_header();
$agrani_title = is_author() ? agrani_theme_byline( get_queried_object_id() )['name'] : ( is_category() || is_tag() || is_tax() ? single_term_title( '', false ) : wp_strip_all_tags( get_the_archive_title() ) );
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
