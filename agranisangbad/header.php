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
<a class="skip-link" href="#content"><?php esc_html_e( 'Skip to content', 'agranisangbad' ); ?></a>
<?php if ( ! agrani_theme_elementor_location( 'header' ) ) : ?>
<header class="masthead">
	<div class="wrap masthead__row">
		<div class="masthead__logo"><?php echo agrani_theme_logo(); // phpcs:ignore -- escaped at source. ?></div>
		<?php if ( agrani_theme_option( 'show_date' ) ) : ?>
			<p class="masthead__date"><?php echo esc_html( agrani_theme_today() ); ?></p>
		<?php endif; ?>
		<?php
		if ( agrani_theme_option( 'header_social' ) ) {
			agrani_theme_social();
		}
		?>
		<button type="button" class="menu-toggle" aria-expanded="false" aria-controls="site-nav"><?php esc_html_e( 'Menu', 'agranisangbad' ); ?></button>
	</div>
</header>
<nav id="site-nav" class="site-nav<?php echo agrani_theme_option( 'sticky_menu' ) ? ' site-nav--sticky' : ''; ?>" aria-label="<?php esc_attr_e( 'Main navigation', 'agranisangbad' ); ?>">
	<div class="wrap site-nav__row">
		<?php
		wp_nav_menu(
			array(
				'theme_location' => 'primary',
				'container'      => false,
				'menu_class'     => 'menu',
				'depth'          => 3,
				'fallback_cb'    => function () {
					echo '<ul class="menu"><li><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'agranisangbad' ) . '</a></li>';
					wp_list_categories( array( 'title_li' => '', 'depth' => 1, 'number' => 9, 'orderby' => 'count', 'order' => 'DESC' ) );
					echo '</ul>';
				},
			)
		);
		get_search_form();
		?>
	</div>
</nav>
	<?php
endif;
agrani_theme_ad( 'header' );
