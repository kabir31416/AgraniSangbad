<?php get_header(); ?>
<main id="content" class="wrap layout">
	<div class="layout__main">
		<?php if ( is_home() && ! is_front_page() ) : ?>
			<h1 class="page-title"><?php single_post_title(); ?></h1>
		<?php else : ?>
			<h1 class="screen-reader-text"><?php bloginfo( 'name' ); ?></h1>
		<?php endif; ?>
		<?php get_template_part( 'parts/list', null, array( 'lead' => true ) ); ?>
	</div>
	<?php get_sidebar(); ?>
</main>
<?php
get_footer();
