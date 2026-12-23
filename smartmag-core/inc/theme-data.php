<?php
/**
 * Theme data API.
 */
class Bunyad_ThemeData
{
	const API_DATA = 'https://system.theme-sphere.com/wp-json/api/v1/theme-data';

	protected $theme;
	public $option;
	public $frequency;

	public function __construct()
	{
		if (!did_action('bunyad_core_post_init')) {
			add_action('bunyad_core_post_init', [$this, 'init']);
		} else {
			$this->init();
		}

		add_action('admin_init', [$this, 'update_latest_data']);
	}

	public function init()
	{
		$this->theme  = Bunyad::options()->get_config('theme_name');
		$this->option = $this->theme . '_theme_data';
	}

	/**
	 * Update and get latest data.
	 *
	 * @param boolean $refresh Whether to force refresh the data.
	 * @return array|boolean
	 */
	public function update_latest_data($refresh = false)
	{
		$frequency = $this->frequency ?: DAY_IN_SECONDS;

		// Check for frequency limit, unless forcing a refresh.
		if (!$refresh) {
			$updated = get_transient($this->theme . '_data_updated');
			if ($updated) {
				return false;
			}
		}

		$latest = $this->fetch_latest_data($refresh);
		if (!$latest) {
			// Back off briefly on failure so a down API doesn't cost a remote request 
			// on every admin page load. Skipped when the license is gone so a fresh 
			// activation can fetch immediately.
			if (Bunyad::core()->get_license()) {
				set_transient($this->theme . '_data_updated', 1, HOUR_IN_SECONDS);
			}
			
			return false;
		}

		// Preserve locally stored keys too.
		$latest = array_merge(
			(array) get_option($this->option, []),
			$latest
		);

		update_option($this->option, $latest);

		// Maximum one update in a day.
		set_transient($this->theme . '_data_updated', 1, $frequency);

		return $latest;
	}

	/**
	 * Get latest theme data from the API.
	 *
	 * @param boolean $refresh
	 * @return array|boolean
	 */
	protected function fetch_latest_data($refresh = false)
	{
		$api_key = Bunyad::core()->get_license();
		if (empty($api_key)) {
			return false;
		}

		$args = [
			'body' => [
				'theme'   => $this->theme,
				'refresh' => intval($refresh)
			],
			'headers' => ['X-API-KEY' => $api_key]
		];

		$remote_data = wp_remote_post(self::API_DATA, $args);

		if (is_wp_error($remote_data)) {
			return false;
		}

		// Revoked or is invalid.
		if (wp_remote_retrieve_header($remote_data, 'X-API-KEY-INVALID')) {
			delete_option($this->theme . '_license');
			delete_option($this->option);
			delete_transient($this->theme . '_data_updated');
		}

		if (200 !== wp_remote_retrieve_response_code($remote_data)) {
			return false;
		}

		return (array) json_decode($remote_data['body'], true);
	}

	/**
	 * Get all the theme data.
	 *
	 * @return array
	 */
	public function get_data($key = '')
	{
		$data = get_option($this->option, []) ?: [];
		if (!$data && Bunyad::core()->get_license()) {
			$data = $this->update_latest_data() ?: $data;
		}

		$data = $data ?: [];

		if ($key) {
			return $data[$key] ?? null;
		}

		return $data;
	}

	public function subscription_info()
	{
		// Nothing yet.
	}

	public function is_supported()
	{
		$supported = (int) $this->get_data('supported');		
		return $supported > time();
	}
}

// init and make available in Bunyad::get('theme_data')
Bunyad::register('theme_data', [
	'class' => 'Bunyad_ThemeData',
	'init' => true
]);
