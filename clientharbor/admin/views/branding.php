<?php
/**
 * Branding/login controls and inert unsaved previews inside the shared shell.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$clientharbor_brand_settings = clientharbor_get_form_values( 'branding' );
$clientharbor_login_settings = clientharbor_get_form_values( 'login' );
$clientharbor_route_settings = clientharbor_get_form_values( 'routes' );
if ( ! is_array( $clientharbor_route_settings['rules'] ) ) {
	$clientharbor_route_settings['rules'] = array();
}
?>
<div class="clientharbor-brand-editor" data-clientharbor-brand-editor data-site-time="<?php echo esc_attr( current_datetime()->format( 'H:i' ) ); ?>">
	<h2><?php esc_html_e( 'Branding', 'clientharbor' ); ?></h2>
	<p><?php esc_html_e( 'Apply your client identity to the admin workspace and native login. Preview unsaved changes before publishing them.', 'clientharbor' ); ?></p>
	<div class="clientharbor-brand-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Branding settings', 'clientharbor' ); ?>">
		<button type="button" role="tab" id="clientharbor-brand-tab-admin" aria-controls="clientharbor-brand-panel-admin" aria-selected="true" data-clientharbor-brand-tab="admin"><?php esc_html_e( 'Admin Appearance', 'clientharbor' ); ?></button>
		<button type="button" role="tab" id="clientharbor-brand-tab-login" aria-controls="clientharbor-brand-panel-login" aria-selected="false" tabindex="-1" data-clientharbor-brand-tab="login"><?php esc_html_e( 'Login Appearance', 'clientharbor' ); ?></button>
		<button type="button" role="tab" id="clientharbor-brand-tab-routes" aria-controls="clientharbor-brand-panel-routes" aria-selected="false" tabindex="-1" data-clientharbor-brand-tab="routes"><?php esc_html_e( 'Login & Routing', 'clientharbor' ); ?></button>
	</div>
	<div class="clientharbor-brand-workspace">
		<div>
			<section id="clientharbor-brand-panel-admin" role="tabpanel" aria-labelledby="clientharbor-brand-tab-admin" data-clientharbor-brand-panel="admin">
				<?php clientharbor_settings_form_start( 'branding', 'branding' ); ?>
				<?php
				clientharbor_branding_control( 'enabled', clientharbor_branding_fields()['enabled'], $clientharbor_brand_settings['enabled'], __( 'Enable admin appearance', 'clientharbor' ) );
				clientharbor_branding_group(
					__( 'Identity', 'clientharbor' ),
					array(
						'logo_admin'         => __( 'Admin logo', 'clientharbor' ),
						'logo_compact'       => __( 'Compact logo', 'clientharbor' ),
						'logo_toolbar'       => __( 'Toolbar logo', 'clientharbor' ),
						'logo_editor'        => __( 'Editor logo', 'clientharbor' ),
						'logo_dark'          => __( 'Dark appearance logo', 'clientharbor' ),
						'favicon'            => __( 'Admin favicon', 'clientharbor' ),
						'logo_width'         => __( 'Logo width (px)', 'clientharbor' ),
						'agency_name'        => __( 'Agency name', 'clientharbor' ),
						'agency_url'         => __( 'Agency website', 'clientharbor' ),
						'plugin_label'       => __( 'Displayed product name', 'clientharbor' ),
						'plugin_description' => __( 'Displayed product description', 'clientharbor' ),
						'greeting'           => __( 'Toolbar greeting', 'clientharbor' ),
						'footer'             => __( 'Admin footer', 'clientharbor' ),
						'footer_version'     => __( 'Displayed footer metadata', 'clientharbor' ),
					),
					'branding',
					$clientharbor_brand_settings
				);
				clientharbor_branding_group(
					__( 'Palette & Typography', 'clientharbor' ),
					array(
						'preset'          => __( 'Original palette preset', 'clientharbor' ),
						'primary'         => __( 'Primary color', 'clientharbor' ),
						'secondary'       => __( 'Secondary color', 'clientharbor' ),
						'gradient'        => __( 'Use gradient for client accents', 'clientharbor' ),
						'background'      => __( 'Page background', 'clientharbor' ),
						'surface'         => __( 'Panel background', 'clientharbor' ),
						'text'            => __( 'Text color', 'clientharbor' ),
						'menu_background' => __( 'Menu background', 'clientharbor' ),
						'menu_text'       => __( 'Menu text', 'clientharbor' ),
						'font'            => __( 'Local font', 'clientharbor' ),
						'font_size'       => __( 'Font size (px)', 'clientharbor' ),
						'menu_width'      => __( 'Menu width (px)', 'clientharbor' ),
						'separators'      => __( 'Show menu separators', 'clientharbor' ),
						'shadow'          => __( 'Show menu shadow', 'clientharbor' ),
					),
					'branding',
					$clientharbor_brand_settings
				);
				clientharbor_branding_group(
					__( 'Light & Dark Appearance', 'clientharbor' ),
					array(
						'mode'       => __( 'Appearance policy', 'clientharbor' ),
						'dark_start' => __( 'Dark starts at site time', 'clientharbor' ),
						'dark_end'   => __( 'Dark ends at site time', 'clientharbor' ),
						'audience'   => __( 'Admin appearance audience', 'clientharbor' ),
					),
					'branding',
					$clientharbor_brand_settings
				);
				?>
				<p class="description"><?php esc_html_e( 'System follows browser preference. Scheduled uses the site timezone, including schedules crossing midnight. User choice adds Light, Dark and System to the signed-in toolbar. The ClientHarbor settings header always stays blue.', 'clientharbor' ); ?></p>
				<?php clientharbor_settings_form_end(); ?>
			</section>
			<section id="clientharbor-brand-panel-login" role="tabpanel" aria-labelledby="clientharbor-brand-tab-login" data-clientharbor-brand-panel="login" hidden>
				<?php clientharbor_settings_form_start( 'login', 'branding' ); ?>
				<?php
				clientharbor_branding_group(
					__( 'Native Login Identity', 'clientharbor' ),
					array(
						'enabled'      => __( 'Enable custom login appearance', 'clientharbor' ),
						'logo'         => __( 'Login logo', 'clientharbor' ),
						'logo_url'     => __( 'Logo link', 'clientharbor' ),
						'logo_title'   => __( 'Logo title', 'clientharbor' ),
						'logo_width'   => __( 'Logo width (px)', 'clientharbor' ),
						'logo_height'  => __( 'Logo height (px)', 'clientharbor' ),
						'heading'      => __( 'Login heading', 'clientharbor' ),
						'introduction' => __( 'Login introduction', 'clientharbor' ),
					),
					'login',
					$clientharbor_login_settings
				);
				clientharbor_branding_group(
					__( 'Background & Layout', 'clientharbor' ),
					array(
						'background_image' => __( 'Local background image', 'clientharbor' ),
						'background'       => __( 'Background color', 'clientharbor' ),
						'overlay'          => __( 'Image overlay color', 'clientharbor' ),
						'overlay_opacity'  => __( 'Image overlay opacity (%)', 'clientharbor' ),
						'layout'           => __( 'Login layout', 'clientharbor' ),
						'split_title'      => __( 'Split panel heading', 'clientharbor' ),
						'split_text'       => __( 'Split panel introduction', 'clientharbor' ),
					),
					'login',
					$clientharbor_login_settings
				);
				clientharbor_branding_group(
					__( 'Form & Buttons', 'clientharbor' ),
					array(
						'primary'       => __( 'Button color', 'clientharbor' ),
						'surface'       => __( 'Form background', 'clientharbor' ),
						'text'          => __( 'Form text', 'clientharbor' ),
						'border_color'  => __( 'Input border color', 'clientharbor' ),
						'form_width'    => __( 'Form width (px)', 'clientharbor' ),
						'form_padding'  => __( 'Form padding (px)', 'clientharbor' ),
						'field_spacing' => __( 'Field spacing (px)', 'clientharbor' ),
						'radius'        => __( 'Corner radius (px)', 'clientharbor' ),
						'border_width'  => __( 'Form border width (px)', 'clientharbor' ),
						'shadow'        => __( 'Show form shadow', 'clientharbor' ),
						'font'          => __( 'Local font', 'clientharbor' ),
						'font_size'     => __( 'Font size (px)', 'clientharbor' ),
						'button_height' => __( 'Button height (px)', 'clientharbor' ),
						'show_back'     => __( 'Show Back to site', 'clientharbor' ),
						'show_privacy'  => __( 'Show native privacy link', 'clientharbor' ),
						'show_language' => __( 'Show native language selector', 'clientharbor' ),
						'footer'        => __( 'Login footer', 'clientharbor' ),
					),
					'login',
					$clientharbor_login_settings
				);
				?>
				<p class="description"><?php esc_html_e( 'The shared appearance policy also controls login. WordPress errors, password recovery, Remember Me and authentication controls retain their native behavior. Disabling login appearance stops its custom styles and scripts.', 'clientharbor' ); ?></p>
				<?php clientharbor_settings_form_end(); ?>
			</section>
			<section id="clientharbor-brand-panel-routes" role="tabpanel" aria-labelledby="clientharbor-brand-tab-routes" data-clientharbor-brand-panel="routes" hidden>
				<?php clientharbor_settings_form_start( 'routes', 'branding' ); ?>
				<?php
				clientharbor_branding_control( 'enabled', array( 'bool', false ), $clientharbor_route_settings['enabled'], __( 'Enable client routing', 'clientharbor' ), 'routes' );
				clientharbor_branding_control( 'preserve_requested', array( 'bool', true ), $clientharbor_route_settings['preserve_requested'], __( 'Preserve requested local deep links', 'clientharbor' ), 'routes' );
				clientharbor_branding_control( 'login_slug', array( 'text', '' ), $clientharbor_route_settings['login_slug'], __( 'Custom login path segment', 'clientharbor' ), 'routes' );
				clientharbor_branding_control( 'admin_fallback', array( 'enum', 'login', array( 'login', 'home' ) ), $clientharbor_route_settings['admin_fallback'], __( 'Logged-out admin requests', 'clientharbor' ), 'routes' );
				?>
				<p><?php esc_html_e( 'Leave the custom path empty to keep the ordinary WordPress path. Only local destinations are accepted. Lower rule priority numbers run first; saved order breaks ties. Roles and selected users intersect when both are populated. Permission to open the destination is still required.', 'clientharbor' ); ?></p>
				<p><strong><?php esc_html_e( 'Saved login address:', 'clientharbor' ); ?></strong> <a href="<?php echo esc_url( clientharbor_routes_login_url() ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( clientharbor_routes_login_url() ); ?></a></p>
				<?php
				if ( function_exists( 'clientharbor_token_help' ) ) {
					clientharbor_token_help(); }
				?>
				<input type="hidden" name="clientharbor_settings[rules]" value="">
				<div data-clientharbor-route-list>
				<?php
				foreach ( $clientharbor_route_settings['rules'] as $clientharbor_index => $clientharbor_rule ) {
					clientharbor_routes_row( $clientharbor_index, $clientharbor_rule ); }
				?>
				</div>
				<button type="button" class="button" data-clientharbor-add-route><?php esc_html_e( 'Add Routing Rule', 'clientharbor' ); ?></button>
				<?php clientharbor_settings_form_end(); ?>
				<template id="clientharbor-route-template">
				<?php
				clientharbor_routes_row(
					'__INDEX__',
					array(
						'event'      => 'login',
						'target'     => admin_url(),
						'priority'   => 10,
						'capability' => '',
						'audience'   => array(
							'all'   => true,
							'roles' => array(),
							'users' => array(),
						),
					)
				);
				?>
				</template>
			</section>
		</div>
		<aside class="clientharbor-brand-preview" aria-label="<?php esc_attr_e( 'Appearance preview', 'clientharbor' ); ?>">
			<h3><?php esc_html_e( 'Preview of unsaved changes', 'clientharbor' ); ?></h3>
			<p><?php esc_html_e( 'Illustrative preview. No credentials, email or changes are submitted.', 'clientharbor' ); ?></p>
			<label for="clientharbor-preview-width"><?php esc_html_e( 'Width', 'clientharbor' ); ?></label> <select id="clientharbor-preview-width"><option value="desktop"><?php esc_html_e( 'Desktop', 'clientharbor' ); ?></option><option value="mobile"><?php esc_html_e( 'Mobile', 'clientharbor' ); ?></option></select>
			<label for="clientharbor-preview-mode"><?php esc_html_e( 'Appearance', 'clientharbor' ); ?></label> <select id="clientharbor-preview-mode"><option value="saved"><?php esc_html_e( 'Current policy', 'clientharbor' ); ?></option><option value="light"><?php esc_html_e( 'Light', 'clientharbor' ); ?></option><option value="dark"><?php esc_html_e( 'Dark', 'clientharbor' ); ?></option></select>
			<label for="clientharbor-preview-state"><?php esc_html_e( 'Sample state', 'clientharbor' ); ?></label> <select id="clientharbor-preview-state"><option value="login"><?php esc_html_e( 'Log In', 'clientharbor' ); ?></option><option value="error"><?php esc_html_e( 'Login error', 'clientharbor' ); ?></option><option value="lost"><?php esc_html_e( 'Lost password', 'clientharbor' ); ?></option><option value="reset"><?php esc_html_e( 'Reset password', 'clientharbor' ); ?></option><option value="email"><?php esc_html_e( 'Check your email', 'clientharbor' ); ?></option></select>
			<iframe id="clientharbor-appearance-preview" data-clientharbor-preview-css="<?php echo esc_url( CLIENTHARBOR_URL . 'assets/branding/preview.css' ); ?>" title="<?php esc_attr_e( 'Inert preview of unsaved appearance', 'clientharbor' ); ?>" sandbox="allow-same-origin"></iframe>
			<p data-clientharbor-preview-status aria-live="polite"><?php esc_html_e( 'Preview only. Save Changes publishes the selected settings group.', 'clientharbor' ); ?></p>
		</aside>
	</div>
</div>
