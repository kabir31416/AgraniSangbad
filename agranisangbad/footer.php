<?php
defined( 'ABSPATH' ) || exit;
agrani_theme_ad( 'footer' );

// Agrani Core supplies the footer already designed in Elementor, if the site has one.
$agrani_footer = apply_filters( 'agrani_theme_footer', '' );
if ( $agrani_footer ) :
	echo '<footer>' . $agrani_footer . '</footer>'; // phpcs:ignore -- rendered by Elementor.
elseif ( ! agrani_theme_elementor_location( 'footer' ) ) :
	?>
<footer class="site-footer">
	<div class="wrap">
		<?php if ( is_active_sidebar( 'footer-1' ) ) : ?>
			<div class="site-footer__widgets"><?php dynamic_sidebar( 'footer-1' ); ?></div>
		<?php endif; ?>
		<div class="site-footer__base">
			<div>
				<strong class="site-footer__name"><?php bloginfo( 'name' ); ?></strong>
				<?php if ( agrani_theme_option( 'footer_text' ) ) : ?>
					<div><?php echo wp_kses_post( wpautop( agrani_theme_option( 'footer_text' ) ) ); ?></div>
				<?php endif; ?>
			</div>
			<div>
				<?php
				wp_nav_menu( array( 'theme_location' => 'footer', 'container' => 'nav', 'container_aria_label' => __( 'Footer links', 'agranisangbad' ), 'depth' => 1, 'fallback_cb' => false ) );
				agrani_theme_social();
				?>
			</div>
		</div>
		<p class="site-footer__legal">
			<?php
			/* translators: %s: year */
			echo esc_html( sprintf( __( '© %s All rights reserved', 'agranisangbad' ), agrani_theme_number( wp_date( 'Y' ) ) ) );
			?>
		</p>
	</div>
</footer>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
