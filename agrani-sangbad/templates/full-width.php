<?php
/**
 * Template Name: Full width
 * Template Post Type: page, post
 */
get_header();
echo '<main id="content" class="builder-page">';
while ( have_posts() ) {
	the_post();
	the_content();
}
echo '</main>';
get_footer();
