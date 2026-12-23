<?php get_header(); ?>
<main id="content" class="wrap not-found">
	<h1 class="page-title"><?php esc_html_e( 'Page not found', 'agranisangbad' ); ?></h1>
	<p><?php esc_html_e( 'The address may be wrong, or the page may have been removed. Try searching for the story.', 'agranisangbad' ); ?></p>
	<?php get_search_form(); ?>
	<p><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Go to the homepage', 'agranisangbad' ); ?></a></p>
</main>
<?php
get_footer();
