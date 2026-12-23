<?php
/**
 * Template Name: Blank canvas (no header or footer)
 * Template Post Type: page, post
 */
?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class( 'canvas' ); ?>>
<?php
wp_body_open();
echo '<main id="content">';
while ( have_posts() ) {
	the_post();
	the_content();
}
echo '</main>';
wp_footer();
?>
</body>
</html>
