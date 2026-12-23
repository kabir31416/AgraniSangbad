<?php
/**
 * Bunyad framework factory extension.
 * 
 * This aids in better code completion for most IDEs.
 * Most methods here are simply a wrapper for Bunyad_Base::get() method.
 * 
 * @see Bunyad_Base
 * @see Bunyad_Base::get()
 * 
 * @method static Bunyad_Theme_Archives     archives(bool $fresh = false, mixed ...$args)
 * @method static Bunyad_Theme_Authenticate authenticate(bool $fresh = false, mixed ...$args)
 * @method static Bunyad_Theme_Media        media(bool $fresh = false, mixed ...$args) Media Helpers.
 * @method static \Bunyad\Blocks\Helpers    blocks(bool $fresh = false, mixed ...$args)
 * @method static Bunyad_Theme_Amp          amp(bool $fresh = false, mixed ...$args) AMP class.
 * @method static Bunyad_Theme_Lazyload     lazyload(bool $fresh = false, mixed ...$args) Lazyload class.
 * @method static \SmartMag\Reviews\Module  reviews(bool $fresh = false, mixed ...$args) Reviews Module.
 * @method static \Bunyad_ThemeData         theme_data(bool $fresh = false, mixed ...$args) Theme data API.
 */
class Bunyad extends Bunyad_Base {

	/**
	 * Main Theme Object
	 *
	 * @return Bunyad_Theme_SmartMag
	 */
	public static function theme() {
		return self::get('theme');
	}
}