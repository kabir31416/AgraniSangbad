<?php defined( 'ABSPATH' ) || exit; ?>
<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#content">মূল অংশে যান</a>
<?php if ( ! agrani_theme_elementor_location( 'header' ) ) : ?>
<header class="site-header">
	<div class="wrap masthead">
		<div class="masthead__logo"><?php echo agrani_theme_logo(); // phpcs:ignore -- escaped at source. ?></div>
		<p class="masthead__date"><?php echo esc_html( agrani_theme_today() ); ?></p>
		<button type="button" class="menu-toggle" aria-expanded="false" aria-controls="site-nav">মেনু</button>
	</div>
	<nav id="site-nav" class="site-nav" aria-label="প্রধান মেনু">
		<div class="wrap">
			<?php
			wp_nav_menu(
				array(
					'theme_location' => 'primary',
					'container'      => false,
					'menu_class'     => 'menu',
					'depth'          => 3,
					'fallback_cb'    => function () {
						echo '<ul class="menu">';
						wp_list_categories( array( 'title_li' => '', 'depth' => 1, 'number' => 9, 'orderby' => 'count', 'order' => 'DESC' ) );
						echo '</ul>';
					},
				)
			);
			get_search_form();
			?>
		</div>
	</nav>
</header>
<?php endif; ?>
