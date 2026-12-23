<?php
/**
 * Advertisement slots. Kept in the plugin so they survive a theme change.
 */

defined( 'ABSPATH' ) || exit;

class Agrani_Ads {

	const OPTION = 'agrani_ads';
	const PAGE   = 'agrani-ads';

	public static function init() {
		add_filter( 'the_content', array( __CLASS__, 'inside_article' ), 60 );
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 11 );
		add_action( 'admin_post_agrani_ads', array( __CLASS__, 'save' ) );
	}

	public static function slots() {
		return array(
			'header'         => __( 'Below the main menu', 'agrani-core' ),
			'article_top'    => __( 'Before the article text', 'agrani-core' ),
			'article_middle' => __( 'Inside the article text', 'agrani-core' ),
			'article_bottom' => __( 'After the article text', 'agrani-core' ),
			'sidebar'        => __( 'Top of the sidebar', 'agrani-core' ),
			'footer'         => __( 'Above the footer', 'agrani-core' ),
		);
	}

	private static function saved() {
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) ? $saved : array();
	}

	public static function html( $slot ) {
		$code = (string) ( self::saved()[ $slot ] ?? '' );
		if ( '' === trim( $code ) || is_feed() ) {
			return '';
		}
		return '<aside class="agrani-slot agrani-slot--' . esc_attr( $slot ) . '" aria-label="' . esc_attr__( 'Advertisement', 'agrani-core' ) . '"><span class="agrani-slot__label">' . esc_html__( 'Advertisement', 'agrani-core' ) . '</span>' . $code . '</aside>';
	}

	/** After the chosen paragraph, never inside a quote, list, table or caption. */
	public static function inside_article( $content ) {
		if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() || post_password_required() ) {
			return $content;
		}
		$ad = self::html( 'article_middle' );
		if ( '' === $ad ) {
			return $content;
		}
		$after  = max( 1, (int) ( self::saved()['paragraph'] ?? 3 ) );
		$parts  = explode( '</p>', $content );
		$last   = count( $parts ) - 1;
		$before = '';
		$seen   = 0;
		foreach ( $parts as $i => $part ) {
			if ( $i === $last ) {
				break; // Text ends before the chosen paragraph: no advertisement.
			}
			$before .= $part . '</p>';
			$open    = preg_match_all( '/<(blockquote|ul|ol|table|figure|div|section)\b/i', $before );
			$closed  = preg_match_all( '/<\/(blockquote|ul|ol|table|figure|div|section)>/i', $before );
			if ( $open === $closed && ++$seen >= $after && $i + 1 < $last ) {
				return $before . $ad . implode( '</p>', array_slice( $parts, $i + 1 ) );
			}
		}
		return $content;
	}

	private static function can_edit() {
		return current_user_can( 'manage_options' ) && current_user_can( 'unfiltered_html' );
	}

	public static function menu() {
		add_submenu_page( Agrani_Admin::PAGE, __( 'Advertisements', 'agrani-core' ), __( 'Advertisements', 'agrani-core' ), 'manage_options', self::PAGE, array( __CLASS__, 'page' ) );
	}

	public static function page() {
		$saved = self::saved();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Advertisements', 'agrani-core' ); ?></h1>
			<?php Agrani_Admin::show_notice(); ?>
			<p><?php esc_html_e( 'Paste the code from your advertising network, or an image link. An empty box shows nothing. Used by the AgraniSangbad theme.', 'agrani-core' ); ?></p>
			<?php if ( ! self::can_edit() ) : ?>
				<p><strong><?php esc_html_e( 'Your account may not save HTML code, so these boxes are read-only.', 'agrani-core' ); ?></strong></p>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="agrani_ads">
				<?php wp_nonce_field( 'agrani_ads' ); ?>
				<table class="form-table" role="presentation">
					<?php foreach ( self::slots() as $key => $label ) : ?>
						<tr><th scope="row"><label for="agrani-ad-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
						<td><textarea class="large-text code" rows="4" id="agrani-ad-<?php echo esc_attr( $key ); ?>" name="ads[<?php echo esc_attr( $key ); ?>]"<?php disabled( ! self::can_edit() ); ?>><?php echo esc_textarea( $saved[ $key ] ?? '' ); ?></textarea>
						<?php if ( 'article_middle' === $key ) : ?>
							<p><label><?php esc_html_e( 'Show after paragraph', 'agrani-core' ); ?> <input type="number" min="1" max="20" class="small-text" name="paragraph" value="<?php echo (int) ( $saved['paragraph'] ?? 3 ); ?>"></label></p>
						<?php endif; ?>
						</td></tr>
					<?php endforeach; ?>
				</table>
				<?php
				if ( self::can_edit() ) {
					submit_button( __( 'Save', 'agrani-core' ) );
				}
				?>
			</form>
		</div>
		<?php
	}

	public static function save() {
		check_admin_referer( 'agrani_ads' );
		if ( ! self::can_edit() ) {
			Agrani_Admin::deny();
		}
		$input = isset( $_POST['ads'] ) && is_array( $_POST['ads'] ) ? wp_unslash( $_POST['ads'] ) : array(); // phpcs:ignore -- ad code needs scripts; only people with unfiltered_html get here.
		$ads   = array( 'paragraph' => isset( $_POST['paragraph'] ) ? max( 1, min( 20, absint( $_POST['paragraph'] ) ) ) : 3 );
		foreach ( array_keys( self::slots() ) as $slot ) {
			$ads[ $slot ] = isset( $input[ $slot ] ) && is_string( $input[ $slot ] ) ? trim( $input[ $slot ] ) : '';
		}
		update_option( self::OPTION, $ads );
		Agrani_Admin::notice( __( 'Advertisements saved.', 'agrani-core' ), 'success' );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::PAGE ) );
		exit;
	}
}
