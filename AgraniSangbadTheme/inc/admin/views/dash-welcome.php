<?php
defined('ABSPATH') || exit;

/** @var Bunyad_Theme_Admin_Dashboard $dash */
$dash = $this;
?>
<h1>
	Welcome to SmartMag! 
	<span class="ts-version">v<?php echo esc_html(Bunyad::options()->get_config('theme_version')); ?></span>
</h1>

<div class="about-text">
	<p>
		Thank You for installing SmartMag. You're ready to create an amazing site. We hope you will 
		enjoy using the theme. Please read instructions below to get going.
	</p>
</div>

<?php if (!Bunyad::core()->get_license()): // Not activated ?>
	<div class="ts-dash-box activate-box">
		
		<?php if (!empty($activated)): ?>
			<h3>Theme Activated</h3> 
			<p>
				Your theme has been activated successfully. 
				
				<?php if (!empty($data['email'])): ?>
				
					If this was a new account, your support login info would have been sent to <?php echo esc_html($data['email']); ?>. 
					If you don't receive the email within 5 minutes, please check your Spam folder.
				
				<?php endif; ?>
			</p>
			
		<?php elseif (!empty($deactivated)): ?>
			<h3>License Deactivated</h3>
			<p>
				Your theme license has been deactivated for this site and is now free to use elsewhere.
			</p>

		<?php elseif (!empty($error)): ?>
			<h3>Activation Failed</h3>
			<p>
				You can try it again by refreshing this page in a few minutes. Further, please make sure your 
				webhost allows external HTTPS connections. If the problem persists, please contact Support.
			</p> 
		
		<?php else: ?>
			<span class="bg dashicons dashicons-lock"></span>
			<div class="content">
				<h3>Step 1: Activate Theme License</h3> 
				
				<p>
					Register your theme to create your support account, validate your site, and to be notified 
					about security updates immediately.
				</p>
				<p>
					Note: Click the button below and you will be forwarded to Envato. Login to the account you 
					<em>purchased the theme with</em>, and authorize API.<br />
				</p>
				
				<form method="post" action="https://theme-sphere.com/activate-theme/">
					
					<input type="hidden" name="api" value="1.3" />
					<input type="hidden" name="return" value="<?php echo esc_url(add_query_arg('verify', $dash->create_action_token($dash::ACTIVATE_TOKEN), admin_url('admin.php?page=sphere-dash-activate'))); ?>" />
					<input type="hidden" name="theme" value="<?php echo esc_attr(Bunyad::options()->get_config('theme_name')); ?>" />
					<input type="hidden" name="site" value="<?php echo esc_url(site_url('/')); ?>" />
					
					<button class="button button-primary button-hero">Register &amp; Activate</button>
				</form>
			</div>
		
		<?php endif; ?>
	</div>
	
<?php else: // License activated ?>

	<div class="ts-dash-box activate-box is-activated">
		<span class="bg dashicons dashicons-unlock"></span>
		<div class="content">
			<?php if (!empty($refresh_status)): ?>
				<div class="notice notice-<?php echo ('done' === $refresh_status ? 'success' : 'error'); ?> inline">
					<p><?php
						echo ('done' === $refresh_status
							? 'Theme data refreshed.'
							: 'Could not refresh theme data. Make sure SmartMag Core plugin is active and nothing is blocking external calls.'
						);
					?></p>
				</div>
			<?php endif; ?>

			<h3>Theme License Is Activate</h3> 
			
			<p>
				Great Job. With an active theme license, you now have access to our <a href="https://theme-sphere.com" target="_blank">Support Site</a>, 
				Demo Importer, Smart Studio, and One-click Theme and Plugin Updates.
			</p>

			<div class="ts-status-table">
				<div class="row">
					<span class="ts-status-label">License Type:</span>
					<span class="ts-status-value"><?php
						if (!isset($source)) {
							$source = '';
						}

						if ($source === 'theme-sphere') {
							echo 'SmartMag Plus';
						} else {
							// Envato or empty (legacy activations pre-dating source tracking).
							echo 'SmartMag Classic'
								. ' <a class="ts-upgrade-link" href="' . esc_url('https://theme-sphere.com/themes/smartmag/classic-update/') . '" target="_blank">Upgrade to Plus</a>';
						}
					?>
					</span>
				</div>

				<div class="row">
					<span class="ts-status-label">One-Click Updates:</span>
					<span class="ts-status-value"><?php
						echo ($auto_updates ? 'Enabled' : 'Disabled');
					?></span>
				</div>

				<div class="row">
					<span class="ts-status-label">Theme Version:</span>
					<span class="ts-status-value">v<?php 
						echo esc_html(Bunyad::options()->get_config('theme_version'));
					?>
					</span>
				</div>

				<?php if ($source === 'envato'): ?>

					<div class="row">
						<span class="ts-status-label">Support Status:</span>
						<span class="ts-status-value"><?php 
							if (!empty($support_active)) {
								echo '<span class="ts-support-badge active">Active</span>'
									. '<span class="expiry">Expires on ' . esc_html(wp_date('F j, Y', $support_active['expiry'])) . '</span>';
							} else {
								echo '<span class="ts-support-badge inactive">Inactive</span>';
							}
						?>
						</span>
					</div>

				<?php else: ?>

					<div class="row">
						<span class="ts-status-label">Subscription:</span>
						<span class="ts-status-value"><?php 
							if ($subscription === 'lifetime') {
								echo '<span class="ts-support-badge active">Lifetime</span>';
							}
							else if (!empty($subscription['active'])) {
								echo '<span class="ts-support-badge active">Active</span>'
									. '<span class="expiry">Expires on ' . esc_html(wp_date('F j, Y', $subscription['expiry'])) . '</span>';
							} else {
								echo '<span class="ts-support-badge inactive">Inactive</span>';
							}
						?>
						</span>
					</div>

				<?php endif; ?>
			</div>

			<?php 
				if (($theme_data = Bunyad::theme_data()) && is_callable([$theme_data, 'subscription_info'])) {
					$theme_data->subscription_info();
				} 
			?>

			<div class="ts-dash-active-actions">
				<form method="post" action="<?php echo esc_url(admin_url('admin.php?page=sphere-dash-refresh-data')); ?>" class="ts-dash-refresh-data">
					<input type="hidden" name="verify" value="<?php echo esc_attr($dash->create_action_token($dash::REFRESH_TOKEN)); ?>" />
					<button type="submit" class="button button-primary button-large">Refresh Data</button>
				</form>

				<form method="post" action="<?php echo esc_url(admin_url('admin.php?page=sphere-dash-deactivate')); ?>" class="ts-deactivate-license">
					<input type="hidden" name="verify" value="<?php echo esc_attr($dash->create_action_token($dash::DEACTIVATE_TOKEN)); ?>" />
					<button type="submit" class="button button-secondary button-large" onclick="return confirm('<?php esc_attr_e('Are you sure? Deactivating will disable one-click updates and demo imports on this site, and free the license for use elsewhere.', 'bunyad-admin'); ?>')">Deactivate License</button>
				</form>
			</div>

		</div>
	</div>


<?php endif; ?>

<!--  support, documentation, feedback form -->

<div class="ts-dash-box">
	<h3>Setting up your site</h3>
	
	<p>
		Once your theme is activated, our <a href="https://theme-sphere.com/docs/smartmag/" target="_blank">documentation</a> 
		has all the information you need on getting setup.
	</p>
	
	<ol>
		<?php if (!TGM_Plugin_Activation::get_instance()->is_tgmpa_complete()): ?>
			<li>
				Make sure you have activated the 
				<a href="<?php echo esc_url(admin_url('admin.php?page=tgmpa-install-plugins')); ?>" target="_blank">required plugins</a>.
			</li>
		<?php endif; ?>
		<li>
			You can <a href="<?php echo esc_url(admin_url('admin.php?page=sphere-dash-demos')); ?>" target="_blank">import a demo</a>. 
			If it's a fresh install or a test site, you can import full demo content. If it's a site with existing content, only import settings.
		</li>
		<li>
			Add a logo, configure your menus, setup your home-page. Learn all these in 
			<a href="https://theme-sphere.com/docs/smartmag/#post-install" target="_blank">this guide</a>.
		</li>
	</ol>
</div>

<?php get_template_part('inc/admin/views/dash-support'); ?>