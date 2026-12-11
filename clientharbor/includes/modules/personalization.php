<?php
/**
 * Dashboard module policy, personal ordering and native-widget cleanup.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Defines dashboard availability and inactive native cleanup.
 *
 * @since 1.0.0
 * @return array Complete defaults.
 */
function clientharbor_dashboard_defaults() {
	return array(
		'enabled'             => true,
		'breakpoint'          => 782,
		'hide_widgets'        => array(),
		'welcome_mode'        => 'retain',
		'welcome_placement'   => 'above',
		'welcome_content'     => '',
		'welcome_source'      => 'start',
		'welcome_dismissible' => false,
		'welcome_audience'    => array(
			'all'   => true,
			'roles' => array(),
			'users' => array(),
		),
	);
}

/**
 * Reads only the saved module switch, independently of viewer recovery.
 *
 * @since 1.0.0
 * @return bool Whether dashboard replacement is globally enabled.
 */
function clientharbor_dashboard_enabled() {
	return true === clientharbor_get_settings( 'dashboard' )['enabled']; }

/**
 * Validates bounded organization and welcome policy.
 *
 * @since 1.0.0
 * @param array $incoming Submitted fields.
 * @param array $existing Existing complete settings.
 * @return array|WP_Error Complete policy or an error.
 */
function clientharbor_dashboard_validate( $incoming, $existing ) {
	$defaults = clientharbor_dashboard_defaults();
	if ( array_diff( array_keys( $incoming ), array_keys( $defaults ) ) ) {
		return new WP_Error( 'clientharbor_dashboard_field', __( 'An unsupported dashboard setting was submitted.', 'clientharbor' ) ); }
	$result = array_replace( $defaults, $existing, $incoming );
	foreach ( array( 'enabled', 'welcome_dismissible' ) as $field ) {
		$result[ $field ] = clientharbor_navigation_boolean( $result[ $field ] );
		if ( is_wp_error( $result[ $field ] ) ) {
			return $result[ $field ]; }
	}
	if ( ( ! is_int( $result['breakpoint'] ) && ( ! is_string( $result['breakpoint'] ) || ! ctype_digit( $result['breakpoint'] ) ) ) || 480 > (int) $result['breakpoint'] || 1200 < (int) $result['breakpoint'] ) {
		return new WP_Error( 'clientharbor_dashboard_breakpoint', __( 'Choose a responsive breakpoint from 480 to 1200 pixels.', 'clientharbor' ) ); }
	$result['breakpoint'] = (int) $result['breakpoint'];
	if ( ! is_array( $result['hide_widgets'] ) || 200 < count( $result['hide_widgets'] ) ) {
		return new WP_Error( 'clientharbor_dashboard_native', __( 'Choose a bounded list of registered widgets.', 'clientharbor' ) ); }
	$hidden = array();
	foreach ( $result['hide_widgets'] as $id ) {
		if ( '' === $id ) {
			continue;
		} if ( ! is_string( $id ) || ! preg_match( '/^[a-zA-Z0-9_-]{1,128}$/D', $id ) || str_starts_with( $id, 'clientharbor-' ) ) {
			return new WP_Error( 'clientharbor_dashboard_native_id', __( 'Choose valid native widget identities.', 'clientharbor' ) );
		} $hidden[] = $id; }
	$result['hide_widgets'] = array_values( array_unique( $hidden ) );
	if ( ! in_array( $result['welcome_mode'], array( 'retain', 'hide', 'replace' ), true ) || ! in_array( $result['welcome_placement'], array( 'above', 'within' ), true ) || ! in_array( $result['welcome_source'], array( 'start', 'text' ), true ) || ! is_string( $result['welcome_content'] ) || 30000 < strlen( $result['welcome_content'] ) ) {
		return new WP_Error( 'clientharbor_dashboard_welcome', __( 'Choose valid welcome content and placement.', 'clientharbor' ) ); }
	$result['welcome_content']  = wp_kses_post( $result['welcome_content'] );
	$result['welcome_audience'] = clientharbor_navigation_audience( $result['welcome_audience'] );
	return is_wp_error( $result['welcome_audience'] ) ? $result['welcome_audience'] : $result;
}
clientharbor_register_settings_module( 'dashboard', clientharbor_dashboard_defaults(), 'clientharbor_dashboard_validate' );

/**
 * Gets the current authorized dashboard or an honest fallback state.
 *
 * @since 1.0.0
 * @return array Empty when unavailable, otherwise the authorized record.
 */
function clientharbor_dashboard_current() {
	if ( ! clientharbor_dashboard_enabled() || clientharbor_is_recovery() ) {
		return array(); }
	$id = clientharbor_resolve_dashboard( get_current_user_id() );
	if ( ! $id ) {
		return array(); }
	$record = clientharbor_get_record( $id, 'render' );
	return is_wp_error( $record ) ? array() : $record;
}

/**
 * Applies agency priorities or an existing user's permitted personal order.
 *
 * @since 1.0.0
 * @param array $widgets Complete widget definitions.
 * @param array $record Authorized dashboard.
 * @return array Sorted copy; source and personal state remain unchanged.
 */
function clientharbor_personalization_widgets( $widgets, $record ) {
	$saved      = get_user_meta( get_current_user_id(), 'clientharbor_widget_order', true );
	$personal   = ! $record['force_order'] && is_array( $saved ) && isset( $saved[ $record['id'] ] ) && is_array( $saved[ $record['id'] ] ) ? $saved[ $record['id'] ] : array();
	$ranks      = array_flip( $personal );
	$priorities = array(
		'high'    => 0,
		'default' => 1,
		'low'     => 2,
	);
	foreach ( $widgets as $index => &$widget ) {
		$widget['clientharbor_rank'] = isset( $ranks[ $widget['id'] ] ) ? $ranks[ $widget['id'] ] : 1000 + $priorities[ $widget['priority'] ] * 100 + $index; }
	unset( $widget );
	usort(
		$widgets,
		static function ( $left, $right ) {
			return $left['clientharbor_rank'] <=> $right['clientharbor_rank'];
		}
	);
	foreach ( $widgets as &$widget ) {
		unset( $widget['clientharbor_rank'] ); }
	unset( $widget );
	return $widgets;
}

/**
 * Saves only this account's order for its currently assigned dashboard.
 *
 * @since 1.0.0
 */
function clientharbor_personalization_save_order() {
	check_ajax_referer( 'clientharbor_widget_order', 'nonce' );
	$request = filter_input_array( INPUT_POST, FILTER_UNSAFE_RAW );
	$record  = clientharbor_dashboard_current();
	if ( array() === $record || $record['force_order'] || ! is_array( $request ) || ! isset( $request['record'], $request['order'] ) || ! is_string( $request['record'] ) || (string) $record['id'] !== $request['record'] || ! is_array( $request['order'] ) || 50 < count( $request['order'] ) ) {
		wp_send_json_error( array( 'message' => __( 'Personal ordering is unavailable for this dashboard.', 'clientharbor' ) ), 403 ); }
	$widgets = clientharbor_widgets_validate( $record['widgets'], false );
	if ( is_wp_error( $widgets ) ) {
		wp_send_json_error( array( 'message' => __( 'This dashboard needs a manager to review its widgets.', 'clientharbor' ) ), 409 ); }
	$allowed = wp_list_pluck( $widgets, 'id' );
	$order   = array();
	foreach ( $request['order'] as $id ) {
		if ( ! is_string( $id ) || ! in_array( $id, $allowed, true ) || in_array( $id, $order, true ) ) {
			wp_send_json_error( array( 'message' => __( 'The widget order is invalid.', 'clientharbor' ) ), 400 );
		} $order[] = $id; }
	if ( count( $allowed ) !== count( $order ) ) {
		wp_send_json_error( array( 'message' => __( 'Reload the dashboard before changing its order.', 'clientharbor' ) ), 409 ); }
	$saved                  = get_user_meta( get_current_user_id(), 'clientharbor_widget_order', true );
	$saved                  = is_array( $saved ) ? $saved : array();
	$saved[ $record['id'] ] = $order;
	$intended               = array_slice( $saved, -50, null, true );
	update_user_meta( get_current_user_id(), 'clientharbor_widget_order', $intended );
	if ( get_user_meta( get_current_user_id(), 'clientharbor_widget_order', true ) !== $intended ) {
		wp_send_json_error( array( 'message' => __( 'Your widget order could not be saved. Reload and try again.', 'clientharbor' ) ), 500 );
	}
	wp_send_json_success();
}
add_action( 'wp_ajax_clientharbor_widget_order', 'clientharbor_personalization_save_order' );

/**
 * Discovers late real native widgets and removes only saved selections.
 *
 * @since 1.0.0
 */
function clientharbor_dashboard_native_widgets() {
	$catalog = array();
	foreach ( $GLOBALS['wp_meta_boxes']['dashboard'] ?? array() as $context => $priorities ) {
		foreach ( $priorities as $priority => $boxes ) {
			foreach ( $boxes as $id => $box ) {
				if ( is_array( $box ) && isset( $box['title'] ) && ! str_starts_with( $id, 'clientharbor-' ) ) {
							$catalog[ $id ] = array(
								'id'       => $id,
								'title'    => wp_strip_all_tags( $box['title'] ),
								'context'  => $context,
								'priority' => $priority,
							); }
			}
		}
	}
	$GLOBALS['clientharbor_dashboard_catalog'] = $catalog;
	if ( clientharbor_can_manage() && get_option( 'clientharbor_dashboard_catalog', array() ) !== $catalog ) {
		update_option( 'clientharbor_dashboard_catalog', $catalog, false ); }
	if ( array() === clientharbor_dashboard_current() ) {
		return; }
	$settings = clientharbor_get_settings( 'dashboard' );
	foreach ( $catalog as $id => $box ) {
		if ( in_array( $id, $settings['hide_widgets'], true ) ) {
			remove_meta_box( $id, 'dashboard', $box['context'] ); }
	}
	if ( 'retain' !== $settings['welcome_mode'] && clientharbor_can_view(
		get_current_user_id(),
		array(
			'active'   => true,
			'audience' => $settings['welcome_audience'],
		)
	) ) {
		remove_action( 'welcome_panel', 'wp_welcome_panel' ); }
}
add_action( 'wp_dashboard_setup', 'clientharbor_dashboard_native_widgets', PHP_INT_MAX );

/**
 * Identifies the current welcome content for per-user dismissal.
 *
 * @since 1.0.0
 * @return string Current policy fingerprint.
 */
function clientharbor_dashboard_welcome_version() {
	return hash( 'sha256', wp_json_encode( clientharbor_get_settings( 'dashboard' ) ) ); }

/**
 * Returns authorized replacement welcome content without duplicating help panels.
 *
 * @since 1.0.0
 * @param array $record Authorized assigned dashboard.
 * @return string Escaped welcome or empty when retained, hidden or dismissed.
 */
function clientharbor_dashboard_welcome_html( $record ) {
	$settings = clientharbor_get_settings( 'dashboard' );
	if ( 'replace' !== $settings['welcome_mode'] || ! clientharbor_can_view(
		get_current_user_id(),
		array(
			'active'   => true,
			'audience' => $settings['welcome_audience'],
		)
	) ) {
		return ''; }
	$dismissed = get_user_meta( get_current_user_id(), 'clientharbor_welcome_dismissed', true );
	if ( $settings['welcome_dismissible'] && is_array( $dismissed ) && isset( $dismissed[ $record['id'] ] ) && clientharbor_dashboard_welcome_version() === $dismissed[ $record['id'] ] ) {
		return ''; }
	$content = 'start' === $settings['welcome_source'] ? ( function_exists( 'clientharbor_help_start_content' ) ? clientharbor_help_start_content() : '' ) : clientharbor_tokens( $settings['welcome_content'], 'html' );
	if ( is_wp_error( $content ) || '' === $content ) {
		return ''; }
	$html = '<section class="clientharbor-welcome" aria-label="' . esc_attr__( 'Welcome', 'clientharbor' ) . '">' . $content;
	if ( $settings['welcome_dismissible'] ) {
		$html .= '<button type="button" class="button" data-clientharbor-dismiss-welcome="' . esc_attr( $record['id'] ) . '">' . esc_html__( 'Dismiss welcome', 'clientharbor' ) . '</button>'; }
	return $html . '</section>';
}

/**
 * Persists a dismissal only for the authorized current account and dashboard.
 *
 * @since 1.0.0
 */
function clientharbor_dashboard_dismiss_welcome() {
	check_ajax_referer( 'clientharbor_welcome', 'nonce' );
	$id       = filter_input( INPUT_POST, 'record', FILTER_VALIDATE_INT );
	$record   = clientharbor_dashboard_current();
	$settings = clientharbor_get_settings( 'dashboard' );
	if ( array() === $record || $id !== $record['id'] || ! $settings['welcome_dismissible'] || '' === clientharbor_dashboard_welcome_html( $record ) ) {
		wp_send_json_error( array( 'message' => __( 'This welcome cannot be dismissed.', 'clientharbor' ) ), 403 ); }
	$saved        = get_user_meta( get_current_user_id(), 'clientharbor_welcome_dismissed', true );
	$saved        = is_array( $saved ) ? $saved : array();
	$saved[ $id ] = clientharbor_dashboard_welcome_version();
	$intended     = array_slice( $saved, -50, null, true );
	update_user_meta( get_current_user_id(), 'clientharbor_welcome_dismissed', $intended );
	if ( get_user_meta( get_current_user_id(), 'clientharbor_welcome_dismissed', true ) !== $intended ) {
		wp_send_json_error( array( 'message' => __( 'Your welcome dismissal could not be saved. Reload and try again.', 'clientharbor' ) ), 500 );
	}
	wp_send_json_success();
}
add_action( 'wp_ajax_clientharbor_dismiss_welcome', 'clientharbor_dashboard_dismiss_welcome' );

/**
 * Renders saved cleanup and welcome controls on the dashboard management page.
 *
 * @since 1.0.0
 */
function clientharbor_dashboard_policy_fields() {
	if ( ! clientharbor_can_manage() ) {
		return; }
	$values = clientharbor_get_form_values( 'dashboard' );
	echo '<section class="clientharbor-panel"><h2>' . esc_html__( 'Dashboard Organization', 'clientharbor' ) . '</h2><p>' . esc_html__( 'These controls apply only to accounts with an active assigned dashboard. Unselected native widgets remain available.', 'clientharbor' ) . '</p>';
	clientharbor_settings_form_start( 'dashboard', 'dashboards' );
	clientharbor_navigation_input( 'breakpoint', $values['breakpoint'], __( 'Stack dashboard columns below this width (pixels)', 'clientharbor' ), 'number' );
	$choices = array();
	foreach ( get_option( 'clientharbor_dashboard_catalog', array() ) as $id => $box ) {
		$choices[ $id ] = $box['title'] . ' (' . $id . ')'; }
	foreach ( $values['hide_widgets'] as $id ) {
		if ( ! isset( $choices[ $id ] ) ) {
			$choices[ $id ] = $id . ' — ' . __( 'currently unavailable', 'clientharbor' ); }
	}
	clientharbor_navigation_multiselect( 'hide_widgets', $values['hide_widgets'], $choices, __( 'Hide selected registered widgets', 'clientharbor' ) );
	echo '<p><a href="' . esc_url( admin_url() ) . '">' . esc_html__( 'Visit the WordPress Dashboard to discover current widget registrations', 'clientharbor' ) . '</a></p>';
	clientharbor_navigation_select(
		'welcome_mode',
		$values['welcome_mode'],
		array(
			'retain'  => __( 'Retain the native welcome', 'clientharbor' ),
			'hide'    => __( 'Hide welcome content', 'clientharbor' ),
			'replace' => __( 'Replace with selected welcome content', 'clientharbor' ),
		),
		__( 'Welcome behavior', 'clientharbor' )
	);
	clientharbor_navigation_select(
		'welcome_source',
		$values['welcome_source'],
		array(
			'start' => __( 'Configured Getting Started content', 'clientharbor' ),
			'text'  => __( 'Welcome rich text', 'clientharbor' ),
		),
		__( 'Welcome source', 'clientharbor' )
	);
	clientharbor_navigation_select(
		'welcome_placement',
		$values['welcome_placement'],
		array(
			'above'  => __( 'Above the dashboard layout', 'clientharbor' ),
			'within' => __( 'Within the dashboard layout', 'clientharbor' ),
		),
		__( 'Welcome placement', 'clientharbor' )
	);
	echo '<p><label for="clientharbor-welcome-content">' . esc_html__( 'Welcome rich text', 'clientharbor' ) . '</label><textarea class="large-text" rows="5" id="clientharbor-welcome-content" name="clientharbor_settings[welcome_content]">' . esc_textarea( $values['welcome_content'] ) . '</textarea></p>';
	clientharbor_navigation_checkbox( 'welcome_dismissible', $values['welcome_dismissible'], __( 'Allow each account to dismiss this welcome', 'clientharbor' ) );
	clientharbor_navigation_audience_fields( 'welcome_audience', $values['welcome_audience'] );
	clientharbor_settings_form_end( __( 'Save Dashboard Organization', 'clientharbor' ) );
	echo '</section>';
}
