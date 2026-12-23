<?php
/**
 * Plugin Name: Agrani Core
 * Description: Staff profiles, QR codes, sharing images, advertisements, Bengali interface and dashboard branding for Agrani Sangbad. Works with any theme.
 * Version: 2.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Agrani Sangbad
 * License: GPL-2.0-or-later
 * Text Domain: agrani-core
 * Domain Path: /languages
 *
 * Activation, deactivation and removal of this plugin never write to or delete
 * posts, users, terms, attachments, roles or options. Profile data is written
 * only when someone saves a staff form.
 */

defined( 'ABSPATH' ) || exit;

define( 'AGRANI_CORE_VERSION', '2.0.0' );
define( 'AGRANI_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'AGRANI_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once AGRANI_CORE_DIR . 'includes/helpers.php';
require_once AGRANI_CORE_DIR . 'includes/class-staff.php';
require_once AGRANI_CORE_DIR . 'includes/class-language.php';
require_once AGRANI_CORE_DIR . 'includes/class-access.php';
require_once AGRANI_CORE_DIR . 'includes/class-profile.php';
require_once AGRANI_CORE_DIR . 'includes/class-qr.php';
require_once AGRANI_CORE_DIR . 'includes/class-share-image.php';
require_once AGRANI_CORE_DIR . 'includes/class-meta.php';
require_once AGRANI_CORE_DIR . 'includes/class-ads.php';
require_once AGRANI_CORE_DIR . 'includes/class-brand.php';
require_once AGRANI_CORE_DIR . 'includes/class-snapshot.php';
require_once AGRANI_CORE_DIR . 'includes/class-legacy.php';

Agrani_Language::init();
Agrani_Access::init();
Agrani_Profile::init();
Agrani_Share_Image::init();
Agrani_Meta::init();
Agrani_Ads::init();
Agrani_Brand::init();
Agrani_Legacy::init();

if ( is_admin() ) {
	require_once AGRANI_CORE_DIR . 'includes/class-admin.php';
	Agrani_Admin::init();
	require_once AGRANI_CORE_DIR . 'includes/class-dashboard.php';
	Agrani_Dashboard::init();
}

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	WP_CLI::add_command( 'agrani snapshot', array( 'Agrani_Snapshot', 'cli' ) );
}
