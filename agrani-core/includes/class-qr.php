<?php
/**
 * QR codes, generated on this server from the canonical profile URL and nothing else.
 *
 * They are never stored, so a code always matches the current URL.
 */

defined( 'ABSPATH' ) || exit;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class Agrani_QR {

	/** SVG markup, or an empty string for anyone without a public profile. */
	public static function svg( $user_id ) {
		if ( ! Agrani_Staff::is_public( $user_id ) || ! extension_loaded( 'mbstring' ) ) {
			return '';
		}
		require_once AGRANI_CORE_DIR . 'vendor/autoload.php';

		try {
			$options = new QROptions(
				array(
					'outputType'          => QROutputInterface::MARKUP_SVG,
					'outputBase64'        => false,
					'eccLevel'            => EccLevel::M,
					'connectPaths'        => true,
					'svgAddXmlHeader'     => false,
					'svgUseFillAttributes' => true,
					'drawLightModules'    => false,
				)
			);
			return (string) ( new QRCode( $options ) )->render( get_author_posts_url( $user_id ) );
		} catch ( Throwable $e ) {
			error_log( 'Agrani Core: QR code failed: ' . $e->getMessage() ); // phpcs:ignore
			return '';
		}
	}

	private static function logo_url() {
		$ids = array( (int) Agrani_Staff::settings()['card_logo_id'], (int) get_theme_mod( 'custom_logo' ) );
		foreach ( array_filter( $ids ) as $id ) {
			$url = wp_get_attachment_image_url( $id, 'full' );
			if ( $url ) {
				return $url;
			}
		}
		return '';
	}

	/** QR code with download, print and copy buttons. Empty for non-public profiles. */
	public static function panel( $user_id ) {
		$svg = self::svg( $user_id );
		if ( '' === $svg ) {
			return '';
		}
		$url  = get_author_posts_url( $user_id );
		$data = array(
			'name'        => Agrani_Staff::name( $user_id ),
			'designation' => Agrani_Staff::get( $user_id, 'designation' ),
			'site'        => get_bloginfo( 'name' ),
			'host'        => (string) wp_parse_url( home_url(), PHP_URL_HOST ),
			'logo'        => self::logo_url(),
			'url'         => $url,
			'file'        => 'qr-' . ( preg_match( '/^[a-z0-9-]+$/', Agrani_Staff::slug( $user_id ) ) ? Agrani_Staff::slug( $user_id ) : (int) $user_id ),
		);
		ob_start();
		?>
		<div class="agrani-qr" data-agrani-qr="<?php echo esc_attr( wp_json_encode( $data ) ); ?>">
			<div class="agrani-qr__code" role="img" aria-label="<?php echo esc_attr( $data['name'] . ' – প্রোফাইলের কিউআর কোড' ); ?>"><?php echo $svg; // phpcs:ignore -- generated above, contains no user markup. ?></div>
			<div class="agrani-qr__actions">
				<button type="button" data-qr="download">কিউআর কার্ড ডাউনলোড</button>
				<button type="button" data-qr="print">প্রিন্ট</button>
				<button type="button" data-qr="copy">লিংক কপি</button>
			</div>
			<p class="agrani-qr__status" role="status" aria-live="polite"></p>
		</div>
		<?php
		return (string) ob_get_clean();
	}
}
