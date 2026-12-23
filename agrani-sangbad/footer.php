<?php defined( 'ABSPATH' ) || exit; ?>
<?php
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
				<strong><?php bloginfo( 'name' ); ?></strong>
				<?php if ( get_theme_mod( 'agrani_footer_text' ) ) : ?>
					<div><?php echo wp_kses_post( wpautop( get_theme_mod( 'agrani_footer_text' ) ) ); ?></div>
				<?php endif; ?>
				<p>© <?php echo esc_html( agrani_bn_digits( wp_date( 'Y' ) ) ); ?> সর্বস্বত্ব সংরক্ষিত</p>
			</div>
			<?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => 'nav', 'container_aria_label' => 'ফুটার মেনু', 'depth' => 1, 'fallback_cb' => false ) ); ?>
		</div>
	</div>
</footer>
<?php endif; ?>
<?php wp_footer(); ?>
</body>
</html>
