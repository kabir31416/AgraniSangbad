<?php
get_header();
if ( is_front_page() && is_home() && ! is_paged() ) :
	get_template_part( 'parts/home' );
else :
	?>
<main id="content" class="wrap layout">
	<div class="layout__main">
		<?php if ( is_home() && ! is_front_page() ) : ?>
			<header class="page-header"><h1 class="page-title"><?php single_post_title(); ?></h1></header>
		<?php else : ?>
			<header class="page-header"><h1 class="page-title"><?php esc_html_e( 'Latest', 'agranisangbad' ); ?></h1></header>
		<?php endif; ?>
		<?php get_template_part( 'parts/list', null, array( 'lead' => true ) ); ?>
	</div>
	<?php get_sidebar(); ?>
</main>
	<?php
endif;
get_footer();
