<?php
/**
 * Permitted destination search, menu filtering and bounded personal recents.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Defines inactive navigation-finding controls.
 *
 * @since 1.0.0
 * @return array Search defaults.
 */
function clientharbor_search_defaults() {
	return array(
		'enabled'     => false,
		'audience'    => array(
			'all'   => true,
			'roles' => array(),
			'users' => array(),
		),
		'menu_filter' => false,
		'recent'      => true,
		'limit'       => 8,
	);
}

/**
 * Validates destination-finding settings.
 *
 * @since 1.0.0
 * @param array $incoming Submitted fields.
 * @param array $existing Complete saved settings.
 * @return array|WP_Error Valid settings or an error.
 */
function clientharbor_search_validate( $incoming, $existing ) {
	$defaults = clientharbor_search_defaults();
	if ( array_diff( array_keys( $incoming ), array_keys( $defaults ) ) ) {
		return new WP_Error( 'clientharbor_search_field', __( 'An unsupported search setting was submitted.', 'clientharbor' ) );
	}
	$result = array_replace( $defaults, $existing, $incoming );
	foreach ( array( 'enabled', 'menu_filter', 'recent' ) as $key ) {
		$result[ $key ] = clientharbor_navigation_boolean( $result[ $key ] );
		if ( is_wp_error( $result[ $key ] ) ) {
			return $result[ $key ];
		}
	}
	$result['audience'] = clientharbor_navigation_audience( $result['audience'] );
	if ( is_wp_error( $result['audience'] ) || ( ! is_int( $result['limit'] ) && ( ! is_string( $result['limit'] ) || ! ctype_digit( $result['limit'] ) ) ) || 1 > (int) $result['limit'] || 20 < (int) $result['limit'] ) {
		return new WP_Error( 'clientharbor_search_limit', __( 'Choose an audience and one to twenty recent destinations.', 'clientharbor' ) );
	}
	$result['limit'] = (int) $result['limit'];
	return $result;
}

/**
 * Resolves the authenticated audience for destination finding.
 *
 * @since 1.0.0
 * @return bool Whether destination search is enabled for this account.
 */
function clientharbor_search_applies() {
	$settings = clientharbor_get_settings( 'search' );
	return ! clientharbor_is_recovery() && $settings['enabled'] && clientharbor_can_view(
		get_current_user_id(),
		array(
			'active'   => true,
			'audience' => $settings['audience'],
		)
	);
}

/**
 * Records one currently visible destination in minimal own-account history.
 *
 * @since 1.0.0
 * @param string $id Existing normalized destination identity.
 * @return bool Whether this destination was permitted and recorded.
 */
function clientharbor_search_record_recent( $id ) {
	if ( ! clientharbor_search_applies() || ! clientharbor_get_settings( 'search' )['recent'] ) {
		return false;
	}
	$entries = clientharbor_get_navigation();
	if ( ! isset( $entries[ $id ] ) || in_array( $entries[ $id ]['type'], array( 'separator', 'section' ), true ) ) {
		return false;
	}
	$saved  = get_user_meta( get_current_user_id(), 'clientharbor_recent_destinations', true );
	$saved  = is_array( $saved ) ? $saved : array();
	$recent = array_values( array_intersect( $saved, array_keys( $entries ) ) );
	$recent = array_values( array_diff( $recent, array( $id ) ) );
	array_unshift( $recent, $id );
	$recent = array_slice( $recent, 0, clientharbor_get_settings( 'search' )['limit'] );
	if ( $recent !== $saved ) {
		update_user_meta( get_current_user_id(), 'clientharbor_recent_destinations', $recent );
	}
	return true;
}

/**
 * Tracks the actual permitted destination opened inside administration.
 *
 * @since 1.0.0
 */
function clientharbor_search_track_page() {
	if ( wp_doing_ajax() || ! clientharbor_search_applies() ) {
		return;
	}
	$url = clientharbor_navigation_request_url();
	foreach ( clientharbor_get_navigation() as $entry ) {
		if ( clientharbor_navigation_matches( $url, $entry['url'] ) ) {
			clientharbor_search_record_recent( $entry['id'] );
			break;
		}
	}
}
add_action( 'admin_init', 'clientharbor_search_track_page', 30 );

/**
 * Accepts only a nonce-protected own-account permitted-link recent event.
 *
 * @since 1.0.0
 */
function clientharbor_search_recent_request() {
	check_ajax_referer( 'clientharbor_recent', 'nonce' );
	$id = isset( $_POST['id'] ) && is_string( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : '';
	if ( ! current_user_can( 'read' ) || ! clientharbor_search_record_recent( $id ) ) {
		wp_send_json_error( array( 'message' => __( 'This destination is unavailable.', 'clientharbor' ) ), 403 );
	}
	wp_send_json_success();
}
add_action( 'wp_ajax_clientharbor_recent', 'clientharbor_search_recent_request' );

/**
 * Prints the current account's permitted destinations without indexing content.
 *
 * @since 1.0.0
 */
function clientharbor_search_render() {
	if ( ! clientharbor_search_applies() ) {
		return;
	}
	$entries  = clientharbor_get_navigation();
	$settings = clientharbor_get_settings( 'search' );
	$recent   = get_user_meta( get_current_user_id(), 'clientharbor_recent_destinations', true );
	$recent   = is_array( $recent ) ? array_slice( array_values( array_intersect( $recent, array_keys( $entries ) ) ), 0, $settings['limit'] ) : array();
	echo '<section class="clientharbor-quick-search" aria-label="' . esc_attr__( 'Find an admin destination', 'clientharbor' ) . '" data-clientharbor-recent-enabled="' . ( $settings['recent'] ? '1' : '0' ) . '" data-clientharbor-recent-url="' . esc_url( admin_url( 'admin-ajax.php' ) ) . '" data-clientharbor-recent-nonce="' . esc_attr( wp_create_nonce( 'clientharbor_recent' ) ) . '"><label for="clientharbor-destination-search">' . esc_html__( 'Find a page or setting', 'clientharbor' ) . '</label><input type="search" id="clientharbor-destination-search" autocomplete="off" aria-controls="clientharbor-search-results"><ul id="clientharbor-search-results" hidden>';
	foreach ( $entries as $entry ) {
		if ( in_array( $entry['type'], array( 'section', 'separator' ), true ) || '' === trim( $entry['label'] ) ) {
			continue;
		}
		$parent = isset( $entries[ $entry['parent'] ] ) ? $entries[ $entry['parent'] ]['label'] : '';
		echo '<li data-clientharbor-search-label="' . esc_attr( strtolower( $entry['label'] . ' ' . $parent ) ) . '"><a href="' . esc_url( $entry['url'] ) . '" data-clientharbor-recent-id="' . esc_attr( $entry['id'] ) . '"' . ( $entry['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>' . esc_html( $entry['label'] ) . ( '' !== $parent ? ' <small>' . esc_html( $parent ) . '</small>' : '' ) . '</a></li>';
	}
	echo '</ul><p class="clientharbor-search-empty" hidden>' . esc_html__( 'No permitted destinations match.', 'clientharbor' ) . '</p>';
	if ( $settings['recent'] && array() !== $recent ) {
		echo '<details><summary>' . esc_html__( 'Recent destinations', 'clientharbor' ) . '</summary><ul>';
		foreach ( $recent as $id ) {
			echo '<li><a href="' . esc_url( $entries[ $id ]['url'] ) . '" data-clientharbor-recent-id="' . esc_attr( $id ) . '"' . ( $entries[ $id ]['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '' ) . '>' . esc_html( $entries[ $id ]['label'] ) . '</a></li>';
		}
		echo '</ul></details>';
	}
	if ( $settings['menu_filter'] ) {
		echo '<label for="clientharbor-menu-filter">' . esc_html__( 'Filter the admin menu', 'clientharbor' ) . '</label><input type="search" id="clientharbor-menu-filter" autocomplete="off">';
	}
	echo '</section>';
}
add_action( 'in_admin_header', 'clientharbor_search_render', 40 );

/**
 * Renders the bounded destination-finding controls.
 *
 * @since 1.0.0
 */
function clientharbor_search_settings_render() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	$values = clientharbor_get_form_values( 'search' );
	echo '<section class="clientharbor-panel"><h2>' . esc_html__( 'Find Destinations', 'clientharbor' ) . '</h2><p>' . esc_html__( 'Search current permitted menu labels and settings pages. Recent destinations belong only to the current account.', 'clientharbor' ) . '</p>';
	clientharbor_settings_form_start( 'search', 'advanced' );
	clientharbor_navigation_checkbox( 'enabled', $values['enabled'], __( 'Enable destination search', 'clientharbor' ) );
	clientharbor_navigation_audience_fields( 'audience', $values['audience'] );
	clientharbor_navigation_checkbox( 'menu_filter', $values['menu_filter'], __( 'Show the visible menu filter', 'clientharbor' ) );
	clientharbor_navigation_checkbox( 'recent', $values['recent'], __( 'Remember recent destinations for each account', 'clientharbor' ) );
	clientharbor_navigation_input( 'limit', (string) $values['limit'], __( 'Maximum recent destinations', 'clientharbor' ), 'number' );
	clientharbor_settings_form_end();
	echo '</section>';
}
add_action( 'clientharbor_render_advanced_display-editing', 'clientharbor_search_settings_render', 40 );
clientharbor_register_settings_module( 'search', clientharbor_search_defaults(), 'clientharbor_search_validate' );
