<?php
/**
 * Explicit retention choices and the Advanced module overview.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validates the sole uninstall deletion preference.
 *
 * @since 1.0.0
 * @param array $incoming Submitted retention values.
 * @param array $existing Saved retention values.
 * @return array|WP_Error Complete retention values or a validation error.
 */
function clientharbor_data_validate( $incoming, $existing ) {
	if ( ! is_array( $incoming ) || array_diff( array_keys( $incoming ), array( 'delete_on_uninstall' ) ) ) {
		return new WP_Error( 'clientharbor_data_field', __( 'Choose a supported data retention setting.', 'clientharbor' ) );
	}
	$value = $existing['delete_on_uninstall'] ?? false;
	if ( array_key_exists( 'delete_on_uninstall', $incoming ) ) {
		$value = $incoming['delete_on_uninstall'];
	}
	if ( ! in_array( $value, array( true, false, '0', '1' ), true ) ) {
		return new WP_Error( 'clientharbor_data_value', __( 'Choose whether to delete ClientHarbor data when uninstalling.', 'clientharbor' ) );
	}
	return array( 'delete_on_uninstall' => in_array( $value, array( true, '1' ), true ) );
}

/**
 * Prints the manager's explicit uninstall choice with retained failed input.
 *
 * @since 1.0.0
 */
function clientharbor_data_render() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	$values   = clientharbor_get_form_values( 'data' );
	$feedback = get_transient( 'clientharbor_feedback_' . get_current_user_id() );
	$failed   = is_array( $feedback ) && ! empty( $feedback['error'] ) && isset( $feedback['module'] ) && 'data' === $feedback['module'];
	?>
	<div class="clientharbor-retention" <?php echo $failed ? 'data-clientharbor-error="true"' : ''; ?>>
		<h3><?php esc_html_e( 'Data Retention', 'clientharbor' ); ?></h3>
		<p id="clientharbor-retention-help"><?php esc_html_e( 'Deactivating ClientHarbor always keeps your settings and content. By default, deleting the plugin also keeps its data so you can reinstall it.', 'clientharbor' ); ?></p>
		<?php clientharbor_settings_form_start( 'data', 'advanced' ); ?>
		<input type="hidden" name="clientharbor_settings[delete_on_uninstall]" value="0">
		<label for="clientharbor-delete-on-uninstall"><input id="clientharbor-delete-on-uninstall" type="checkbox" name="clientharbor_settings[delete_on_uninstall]" value="1" aria-describedby="clientharbor-retention-help clientharbor-retention-warning" <?php checked( in_array( $values['delete_on_uninstall'] ?? false, array( true, '1' ), true ) ); ?> <?php echo $failed ? 'aria-invalid="true"' : ''; ?>> <?php esc_html_e( 'Delete ClientHarbor data when uninstalling', 'clientharbor' ); ?></label>
		<p class="description" id="clientharbor-retention-warning"><?php esc_html_e( 'Enable this only if you want deleting the plugin to permanently remove its owned settings, dashboards, admin pages and other saved ClientHarbor data. This choice does not delete WordPress accounts or media.', 'clientharbor' ); ?></p>
		<?php clientharbor_settings_form_end( __( 'Save Data Retention', 'clientharbor' ) ); ?>
	</div>
	<?php
}

/**
 * Loads the bounded module overview within its existing Advanced category.
 *
 * @since 1.0.0
 */
function clientharbor_modules_render() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	require CLIENTHARBOR_PATH . 'admin/views/modules.php';
}

clientharbor_register_settings_module( 'data', array( 'delete_on_uninstall' => false ), 'clientharbor_data_validate' );
add_action( 'clientharbor_render_advanced_modules', 'clientharbor_modules_render' );
add_action( 'clientharbor_render_advanced_email-privacy', 'clientharbor_data_render', 40 );

/**
 * Defines existing independent feature switches and their settings destinations.
 *
 * @since 1.0.0
 * @return array Label, destination, category and effect for each existing module.
 */
function clientharbor_module_choices() {
	return array(
		'dashboard'     => array( __( 'Custom Dashboards', 'clientharbor' ), 'dashboards', '', __( 'Show assigned dashboards. Turning this off restores the ordinary WordPress dashboard.', 'clientharbor' ) ),
		'pages'         => array( __( 'Admin Pages', 'clientharbor' ), 'admin-pages', '', __( 'Show active admin pages to their assigned audiences.', 'clientharbor' ) ),
		'navigation'    => array( __( 'Admin Menus', 'clientharbor' ), 'navigation', '', __( 'Apply saved menu presentation and destination restrictions.', 'clientharbor' ) ),
		'toolbar'       => array( __( 'Toolbar', 'clientharbor' ), 'navigation', '', __( 'Apply saved toolbar links and visibility choices.', 'clientharbor' ) ),
		'branding'      => array( __( 'Admin Branding', 'clientharbor' ), 'branding', '', __( 'Apply saved admin appearance to its selected audience.', 'clientharbor' ) ),
		'login'         => array( __( 'Login Page', 'clientharbor' ), 'branding', '', __( 'Apply saved appearance to native login and password recovery.', 'clientharbor' ) ),
		'routes'        => array( __( 'Redirects & Login Address', 'clientharbor' ), 'branding', '', __( 'Use saved login destinations and the optional custom login address.', 'clientharbor' ) ),
		'help'          => array( __( 'Help & Getting Started', 'clientharbor' ), 'experience', '', __( 'Show saved guidance and eligible Getting Started links.', 'clientharbor' ) ),
		'support'       => array( __( 'Support Form', 'clientharbor' ), 'experience', '', __( 'Allow support requests from eligible dashboard and admin-page forms.', 'clientharbor' ) ),
		'email_wrapper' => array( __( 'Email Appearance', 'clientharbor' ), 'experience', '', __( 'Wrap eligible site messages in the saved email layout.', 'clientharbor' ) ),
		'smtp'          => array( __( 'SMTP Delivery', 'clientharbor' ), 'experience', '', __( 'Send site mail through the configured SendGrid account.', 'clientharbor' ) ),
		'mail_log'      => array( __( 'Mail History', 'clientharbor' ), 'advanced', 'email-privacy', __( 'Record private outbound mail history under the saved retention policy.', 'clientharbor' ) ),
		'productivity'  => array( __( 'Display & Editing', 'clientharbor' ), 'advanced', 'display-editing', __( 'Apply selected editing and list-view changes.', 'clientharbor' ) ),
		'text'          => array( __( 'Text Replacement', 'clientharbor' ), 'advanced', 'display-editing', __( 'Apply saved exact label replacements on selected admin screens.', 'clientharbor' ) ),
		'search'        => array( __( 'Admin Search', 'clientharbor' ), 'advanced', 'display-editing', __( 'Find currently permitted destinations and optional personal recents.', 'clientharbor' ) ),
		'code'          => array( __( 'Custom Code', 'clientharbor' ), 'advanced', 'custom-code', __( 'Run selected saved code only while its author remains authorized.', 'clientharbor' ) ),
	);
}

/**
 * Changes one existing enabled flag while preserving all other settings.
 *
 * @since 1.0.0
 * @param string $module Allowlisted registered module.
 * @param bool   $enabled Requested enabled state.
 * @param bool   $expected State shown by the submitting page.
 * @return array|WP_Error Saved state and meaningful setup feedback, or an error.
 */
function clientharbor_module_toggle( $module, $enabled, $expected ) {
	if ( ! clientharbor_can_manage() ) {
		return new WP_Error( 'clientharbor_module_forbidden', __( 'You cannot change these features.', 'clientharbor' ) );
	}
	$choices = clientharbor_module_choices();
	if ( ! is_string( $module ) || ! isset( $choices[ $module ], $GLOBALS['clientharbor_settings_modules'][ $module ] ) || ! is_bool( $enabled ) || ! is_bool( $expected ) ) {
		return new WP_Error( 'clientharbor_module_invalid', __( 'Choose an available feature and explicit on or off state.', 'clientharbor' ) );
	}
	$current = clientharbor_get_settings( $module );
	if ( ! isset( $current['enabled'] ) || ! is_bool( $current['enabled'] ) ) {
		return new WP_Error( 'clientharbor_module_unavailable', __( 'This feature is unavailable. Its saved settings were retained.', 'clientharbor' ) );
	}
	if ( $current['enabled'] !== $expected ) {
		return new WP_Error( 'clientharbor_module_changed', __( 'This feature changed in another request. Reload before changing it again.', 'clientharbor' ), array( 'enabled' => $current['enabled'] ) );
	}
	$saved = clientharbor_save_settings( $module, array( 'enabled' => $enabled ) );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	$message = $enabled ? __( 'Enabled. Saved audience rules and individual options still apply.', 'clientharbor' ) : __( 'Disabled. Saved content and configuration were retained.', 'clientharbor' );
	if ( $enabled && 'smtp' === $module && function_exists( 'clientharbor_smtp_configured' ) && ! clientharbor_smtp_configured() ) {
		$message = __( 'Enabled, but sending requires a SendGrid API key and sender setup. Configure SMTP before sending mail.', 'clientharbor' );
	}
	if ( $enabled && 'support' === $module && empty( clientharbor_get_settings( 'pages' )['enabled'] ) && empty( clientharbor_get_settings( 'dashboard' )['enabled'] ) ) {
		$message = __( 'Enabled. Enable an assigned dashboard or admin page to make its support form available.', 'clientharbor' );
	}
	return array(
		'enabled' => $enabled,
		'message' => $message,
	);
}

/**
 * Handles a protected module change for Ajax and ordinary form submissions.
 *
 * @since 1.0.0
 */
function clientharbor_module_handle_toggle() {
	$ajax = wp_doing_ajax();
	if ( ! clientharbor_can_manage() ) {
		if ( $ajax ) {
			wp_send_json_error( array( 'message' => __( 'You cannot change these features.', 'clientharbor' ) ), 403 );
		}
		wp_die( esc_html__( 'You cannot change these features.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	$module = filter_input( INPUT_POST, 'module', FILTER_UNSAFE_RAW );
	$nonce  = filter_input( INPUT_POST, '_wpnonce', FILTER_UNSAFE_RAW );
	if ( ! is_string( $module ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'clientharbor_module_' . $module ) ) {
		if ( $ajax ) {
			wp_send_json_error( array( 'message' => __( 'This request expired. Reload and try again.', 'clientharbor' ) ), 403 );
		}
		wp_die( esc_html__( 'This request expired. Reload and try again.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	$enabled  = filter_input( INPUT_POST, 'enabled', FILTER_UNSAFE_RAW );
	$expected = filter_input( INPUT_POST, 'expected_enabled', FILTER_UNSAFE_RAW );
	$complete = filter_input( INPUT_POST, 'clientharbor_form_complete', FILTER_UNSAFE_RAW );
	$result   = '1' === $complete && in_array( $enabled, array( '0', '1' ), true ) && in_array( $expected, array( '0', '1' ), true ) ? clientharbor_module_toggle( $module, '1' === $enabled, '1' === $expected ) : new WP_Error( 'clientharbor_module_incomplete', __( 'The request was incomplete. Reload and try again.', 'clientharbor' ) );
	if ( $ajax ) {
		if ( is_wp_error( $result ) ) {
			$data = $result->get_error_data();
			wp_send_json_error(
				array(
					'message' => $result->get_error_message(),
					'enabled' => is_array( $data ) && isset( $data['enabled'] ) ? $data['enabled'] : null,
				),
				'clientharbor_module_changed' === $result->get_error_code() ? 409 : 400
			);
		}
		wp_send_json_success( $result );
	}
	set_transient(
		'clientharbor_feedback_' . get_current_user_id(),
		array(
			'module'  => 'modules',
			'message' => is_wp_error( $result ) ? $result->get_error_message() : $result['message'],
			'error'   => is_wp_error( $result ),
		),
		10 * MINUTE_IN_SECONDS
	);
	wp_safe_redirect( add_query_arg( 'category', 'modules', clientharbor_admin_url( 'advanced' ) ) );
	exit;
}
add_action( 'wp_ajax_clientharbor_module_toggle', 'clientharbor_module_handle_toggle' );
add_action( 'admin_post_clientharbor_module_toggle', 'clientharbor_module_handle_toggle' );

/**
 * Loads module-switch behavior only on its owned management destination.
 *
 * @since 1.0.0
 */
function clientharbor_module_assets() {
	if ( clientharbor_can_manage() && function_exists( 'clientharbor_current_admin_section' ) && 'advanced' === clientharbor_current_admin_section() ) {
		wp_enqueue_style( 'clientharbor-modules', CLIENTHARBOR_URL . 'assets/admin/modules.css', array(), CLIENTHARBOR_VERSION );
		wp_enqueue_script( 'clientharbor-modules', CLIENTHARBOR_URL . 'assets/admin/modules.js', array(), CLIENTHARBOR_VERSION, true );
	}
}
add_action( 'admin_enqueue_scripts', 'clientharbor_module_assets' );