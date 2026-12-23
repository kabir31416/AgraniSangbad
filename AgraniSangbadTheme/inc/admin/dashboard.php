<?php
/**
 * Setup Theme Panel for admin
 */
class Bunyad_Theme_Admin_Dashboard
{
	const ACTIVATE_TOKEN   = 'activate_license';
	const DEACTIVATE_TOKEN = 'deactivate_license';
	const REFRESH_TOKEN    = 'refresh_data';

	public function __construct()
	{
		add_action('admin_menu', array($this, 'menu'), 10);
		add_action('admin_menu', array($this, 'menu_legacy'), 11);
		
		// Welcome screen on activate
		add_action('admin_init', array($this, 'redirect_welcome'));
		add_action('admin_init', array($this, 'redirect_actions'));

		add_action('admin_init', [$this, 'register_notices'], 1);
	}
	
	/**
	 * Setup the menu
	 */
	public function menu()
	{	
		// Main section
		add_menu_page('SmartMag', 'SmartMag', 'manage_options', 'sphere-dash', array($this, 'dash_welcome'), 'dashicons-admin-customizer', 2);	
		add_submenu_page('sphere-dash', 'Welcome', 'Welcome', 'manage_options', 'sphere-dash');
		
		// NOTE: All redirects must also go in redirect_actions.
		add_submenu_page('sphere-dash', 'Customize', 'Customize', 'manage_options', 'sphere-dash-customize', array($this, 'dash_customize'));
		add_submenu_page('sphere-dash', 'Import Demos', 'Import Demos', 'manage_options', 'sphere-dash-demos', array($this, 'dash_demos'));
		add_submenu_page('sphere-dash', 'Help & Support', 'Help & Support', 'manage_options', 'sphere-dash-support', array($this, 'dash_support'));
		
		// Activation and de-activation callbacks.
		add_submenu_page('sphere-dash', 'Activate', 'Activate', 'manage_options', 'sphere-dash-activate', [$this, 'dash_activate']);
		add_submenu_page('sphere-dash', 'Deactivate', 'Deactivate', 'manage_options', 'sphere-dash-deactivate', [$this, 'dash_deactivate']);
		add_submenu_page('sphere-dash', 'Refresh', 'Refresh', 'manage_options', 'sphere-dash-refresh-data', [$this, 'dash_refresh_data']);

		// Hide the pages.
		add_action('admin_head', function() {
			remove_submenu_page('sphere-dash', 'sphere-dash-activate');
			remove_submenu_page('sphere-dash', 'sphere-dash-deactivate');
			remove_submenu_page('sphere-dash', 'sphere-dash-refresh-data');
		});

		// Note: TGMPA links like Install Plugins are added by using the parent_slug option at tgmpa() init.
	}
	
	/**
	 * Legacy/Compat menu links
	 */
	public function menu_legacy() 
	{
		if (!class_exists('TGM_Plugin_Activation')) {
			return;
		}
		
		// Legacy: Show Install plugins in Appearance too
		$tgmpa = TGM_Plugin_Activation::get_instance();
		if (!empty($tgmpa->page_hook)) {
			add_theme_page($tgmpa->strings['page_title'], 'Install Plugins', 'manage_options', 'sphere-plugins-redirect', array($this, 'dash_plugins'));
		}
	}
	
	/**
	 * Redirect to welcome screen on activate
	 */
	public function redirect_welcome()
	{
		global $pagenow;
		
		if (isset($_GET['activated']) && $pagenow == 'themes.php') {
			
			wp_safe_redirect(
				add_query_arg('page', 'sphere-dash', admin_url('admin.php'))
			);
			
			exit;
		}
	}
	
	/**
	 * Redirection for some aliases.
	 *
	 * Any admin redirect (wp_redirect / wp_safe_redirect) MUST happen here
	 * on admin_init, before any output. Redirecting later from a submenu page
	 * callback runs after admin-header + scripts have printed - that only appears
	 * to work locally where output_buffering masks it.
	 */
	public function redirect_actions()
	{
		global $pagenow;
		
		if (empty($_GET['page']) || !in_array($pagenow, array('themes.php', 'admin.php'))) {
			return;
		}
		
		switch ($_GET['page']) {
		
			case 'sphere-dash-demos': 
				return $this->dash_demos(true);
				
			case 'sphere-plugins-redirect':
				return $this->dash_plugins();
				
			case 'sphere-dash-customize':
				return $this->dash_customize();

			case 'sphere-dash-deactivate':
				// First hop only (?returning absent): redirect before headers.
				// Second hop falls through to the page callback below.
				if (!isset($_REQUEST['returning'])) {
					return $this->dash_deactivate();
				}
				break;

			case 'sphere-dash-refresh-data':
				return $this->dash_refresh_data();
		}
	}

	/**
	 * Shared guard for dash action requests: bails on AJAX, dies on bad
	 * capability or token.
	 *
	 * @param string $token_action One of the *_TOKEN constants.
	 * @return bool True on success, false when caller should return early (AJAX).
	 */
	public function verify_dash_request($token_action)
	{
		// This should never be an AJAX call.
		if (wp_doing_ajax()) {
			return false;
		}

		// Confirm a valid request.
		if (
			!current_user_can('manage_options')
			|| !$this->verify_action_token($token_action, $_REQUEST['verify'] ?? '')
		) {
			wp_die('Permission denied.');
		}

		return true;
	}

	/**
	 * Shared redirect for dash actions. Sends the Location header when
	 * headers are still available (the admin_init path); otherwise falls
	 * back to a client-side redirect instead of a PHP warning.
	 *
	 * @param string $url      Target URL.
	 * @param bool   $external True for external URLs (wp_redirect).
	 * @return void
	 */
	public function dash_redirect($url, $external = false)
	{
		if (!headers_sent()) {
			if ($external) {
				wp_redirect($url);
			}
			else {
				wp_safe_redirect($url);
			}
			exit;
		}

		// Page callback runs after admin output: redirect client-side.
		printf(
			'<p>%s</p><p><a href="%s" class="button button-primary">%s</a></p><meta http-equiv="refresh" content="0;url=%s" /><script>window.location.replace(%s);</script>',
			esc_html__('Redirecting…', 'bunyad-admin'),
			esc_url($url),
			esc_html__('Continue', 'bunyad-admin'),
			esc_attr($url),
			wp_json_encode($url)
		);
		exit;
	}
	
	public function register_notices() 
	{
		// Already have a license.
		if (Bunyad::core()->get_license()) {
			return false;
		}

		// Display only on non-sphere pages.
		if (!empty($_GET['page']) && strstr($_GET['page'], 'sphere-')) {
			return false;
		}

		Bunyad::admin_notices()->add(
			'activation',
			sprintf(
				'<p>
				<strong>Theme Activation:</strong> Please <a href="%1$s">activate the theme</a> to create your 
				support account, validate your site, and to be notified of security updates.
				</p>',
				esc_url(admin_url('admin.php?page=sphere-dash'))
			), 
			[
				'classes' => ['error'],
				'dismiss_expiry' => MONTH_IN_SECONDS
			]
		);
	}

	/**
	 * Dash View: Welcome
	 */
	public function dash_welcome()
	{
		$refresh_status = $_GET['refreshed'] ?? '';
		if (!in_array($refresh_status, ['done', 'failed'], true)) {
			$refresh_status = '';
		}

		$support_active = false;
		if (Bunyad::theme_data() && Bunyad::theme_data()->is_supported()) {
			$support_active = [
				'active' => true, 
				'expiry' => Bunyad::theme_data()->get_data('supported')
			];
		}

		$subscription = false;
		if (Bunyad::theme_data()) {
			$lifetime = Bunyad::theme_data()->get_data('lifetime');
			if ($lifetime) {
				$subscription = 'lifetime';
			}
			else {
				$expiry = (int) Bunyad::theme_data()->get_data('subscription');
				$subscription = [
					'active' => $expiry > time(),
					'expiry' => $expiry
				];
			}
		}

		$this->get_tab_view('welcome', [
			'auto_updates'   => Bunyad::options()->theme_updates,
			'source'         => $this->get_license_source(),
			'refresh_status' => $refresh_status,
			'support_active' => $support_active,
			'subscription'   => $subscription
		]);
	}
	
	/**
	 * Dash View: Support
	 */
	public function dash_support()
	{
		$this->get_tab_view('support');
	}
	
	
	public function get_tab_view($tab, $data = array())
	{
		$data += ['dash' => $this];
		extract($data);
		include locate_template('inc/admin/views/dash-layout.php');
	}
	
	
	/**
	 * Redirect to customize
	 */
	public function dash_customize()
	{
		if (ob_get_level()) {
			ob_clean();
		}

		wp_safe_redirect(admin_url('customize.php'));
		exit;
	}
	
	/**
	 * Redirect to customize
	 */
	public function dash_plugins()
	{
		if (ob_get_level()) {
			ob_clean();
		}

		wp_safe_redirect(admin_url('admin.php?page=tgmpa-install-plugins'));
		exit;
	}
	
	/**
	 * Redirect to import
	 */
	public function dash_demos($early = false)
	{
		// If importer plugin not installed, ask to activate
		if (!class_exists('Bunyad_Demo_Import')) {
			if ($early != true) {
				printf(
					esc_html__('The Bunyad Demo Import plugin is not installed. Please activate it from %1$sSmartMag > Install Plugins.%2$s', 'bunyad-admin'),
					'<a href="' . esc_url(admin_url('admin.php?page=tgmpa-install-plugins')) . '">',
					'</a>'
				);
			}
			
			return;
		}
		
		if (ob_get_level()) {
			ob_clean();
		}

		wp_safe_redirect(admin_url('themes.php?page=bunyad-demo-import'));
		exit;		
	}
	
	/**
	 * Activate theme 
	 */
	public function dash_activate()
	{
		// This should never be an AJAX call.
		if (wp_doing_ajax()) {
			return;
		}

		// Confirm a valid request.
		if (
			!current_user_can('manage_options')
			|| !$this->verify_action_token(self::ACTIVATE_TOKEN, $_GET['verify'] ?? '')
		) {
			return wp_die('Permission denied.');
		}

		$activated = false;
		$data      = [];
		$error     = false;
		
		// Returning from activation
		if (!empty($_GET['code'])) {
			$data = json_decode(
				rawurldecode(stripslashes($_GET['code'])), 
				true
			);

			if (!empty($data['key'])) {
				$activated = $this->_check_activate($data['key']);
				
				if (!$activated) {
					$error = true;
				}
			}
		}

		$this->get_tab_view('welcome', array_merge(
			compact('activated', 'data', 'error'),
			// Fresh source from the activation return call; falls back to stored data.
			[
				'source'       => $_GET['source'] ?? $this->get_license_source(),
				'auto_updates' => Bunyad::options()->theme_updates,
			]
		));

		$this->delete_action_token(self::ACTIVATE_TOKEN);
		
		// IMPORTANT: Update AFTER rendering view as license gets set immediately.
		if ($activated) {
			update_option(
				Bunyad::options()->get_config('theme_name') . '_license', $data['key']
			);

			update_option(
				Bunyad::options()->get_config('theme_name') . '_theme_data', 
				[
					'source' => $_GET['source'] ?? '',
					'type'   => $_GET['type'] ?? ''
				]
			);

			// Fetch fresh theme data now that a license exists.
			$theme_data = Bunyad::get('theme_data');
			if ($theme_data && is_callable([$theme_data, 'update_latest_data'])) {
				$theme_data->update_latest_data(true);
			}
		}
	}

	/**
	 * Deactivate theme license.
	 *
	 * First hop (external redirect) runs early via redirect_actions() on
	 * admin_init, before any output. Second hop (?returning=1) renders in
	 * the page callback. The redirect below doubles as fallback for direct
	 * page loads that somehow bypass admin_init.
	 *
	 * @return void
	 */
	public function dash_deactivate()
	{
		if (!$this->verify_dash_request(self::DEACTIVATE_TOKEN)) {
			return;
		}

		if (!isset($_REQUEST['returning'])) {
			$this->dash_redirect(add_query_arg(
				[
					'deactivate_license' => 1,
					'verify'             => $this->create_action_token(self::DEACTIVATE_TOKEN),
					'return'             => admin_url('admin.php?page=sphere-dash-deactivate'),
					'theme'              => Bunyad::options()->get_config('theme_name'),
					'site'               => site_url('/'),
					'code'               => Bunyad::core()->get_license(),
				],
				'https://theme-sphere.com/member-area/'
			), true);
		}

		$this->delete_action_token(self::DEACTIVATE_TOKEN);

		delete_option(Bunyad::options()->get_config('theme_name') . '_license');
		delete_option(Bunyad::options()->get_config('theme_name') . '_theme_data');

		$this->get_tab_view('welcome', [
			'deactivated'  => true,
			'auto_updates' => Bunyad::options()->theme_updates,
			'source'       => '',
		]);
	}

	/**
	 * Refresh theme data from the API.
	 *
	 * Runs early via redirect_actions() on admin_init, before any output.
	 */
	public function dash_refresh_data()
	{
		if (!$this->verify_dash_request(self::REFRESH_TOKEN)) {
			return;
		}

		$this->delete_action_token(self::REFRESH_TOKEN);

		$refreshed = false;
		$theme_data = Bunyad::get('theme_data');
		if ($theme_data && is_callable([$theme_data, 'update_latest_data'])) {
			$refreshed = $theme_data->update_latest_data(true);
		}

		$this->dash_redirect(
			add_query_arg(
				'refreshed', 
				$refreshed ? 'done' : 'failed', 
				admin_url('admin.php?page=sphere-dash')
			)
		);
	}

	/**
	 * Create a short lived nonce token for an action. Enhanced over WP for single use
	 * with real expiry.
	 *
	 * @param string  $action   Action ID.
	 * @param integer $timeout  Default 4 hours. Max value 48 hours due to wp_verify_nonce.
	 * @return string
	 */
	public function create_action_token($action, $timeout = 0)
	{
		$timeout = $timeout ?: HOUR_IN_SECONDS * 4;
		$token   = wp_create_nonce($action);

		set_transient('_sphere_token_' . $action, $token, $timeout);
		return $token;
	}

	public function verify_action_token($action, $token)
	{
		$saved = get_transient('_sphere_token_' . $action);
		if (!$saved || !wp_verify_nonce($token, $action)) {
			return false;
		}

		return (string) $token === (string) $saved;
	}

	public function delete_action_token($action)
	{
		delete_transient('_sphere_token_' . $action);
	}

	/**
	 * Get license source: theme-sphere, envato, or empty.
	 *
	 * @return string
	 */
	public function get_license_source()
	{
		$theme_data = (array) get_option(
			Bunyad::options()->get_config('theme_name') . '_theme_data', []
		);

		return isset($theme_data['source']) ? $theme_data['source'] : '';
	}

	/**
	 * Check if API key is valid
	 *  
	 * @param array $key
	 */
	public function _check_activate($key)
	{				
		// Verify from system
		$resp = wp_remote_post(
			'https://system.theme-sphere.com/wp-json/api/v1/verify-key', 
			array(
				'headers' => array('X-API-KEY' => $key)
			)
		);
		
		if (is_wp_error($resp)) {
			return 0;
		}
		
		$resp = json_decode($resp['body'], true);
		if (!empty($resp['valid'])) {
			return true;
		}
		
		return false;
	}
}


// init and make available in Bunyad::get('admin_dashboard')
Bunyad::register('admin_dashboard', array(
	'class' => 'Bunyad_Theme_Admin_Dashboard',
	'init'  => true
));