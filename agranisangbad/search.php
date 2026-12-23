<?php get_header(); ?>
<main id="content" class="wrap layout">
	<div class="layout__main">
		<header class="page-header">
			<h1 class="page-title"><?php esc_html_e( 'Search', 'agranisangbad' ); ?>: <?php echo esc_html( get_search_query( false ) ); ?></h1>
		</header>
		<?php get_template_part( 'parts/list', null, array( 'excerpt' => true ) ); ?>
	</div>
	<?php get_sidebar(); ?>
</main>
<?php
get_footer();
