<?php
/**
 * Native destination discovery, presentation policy and direct-page restrictions.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Defines inactive navigation and safe interaction defaults.
 *
 * @since 1.0.0
 * @return array Complete navigation defaults.
 */
function clientharbor_navigation_defaults() {
	return array(
		'enabled'            => false,
		'audience'           => array(
			'all'   => false,
			'roles' => array(),
			'users' => array(),
		),
		'except_managers'    => true,
		'except_users'       => array(),
		'allow_optout'       => true,
		'rules'              => array(),
		'layout'             => 'vertical',
		'folded'             => false,
		'submenu_mode'       => 'default',
		'horizontal_display' => 'both',
		'parent_click'       => 'default',
		'account'            => 'none',
	);
}

/**
 * Normalizes a submitted checkbox without accepting arbitrary truthy values.
 *
 * @since 1.0.0
 * @param mixed $value Submitted value.
 * @return bool|WP_Error Valid boolean or a validation error.
 */
function clientharbor_navigation_boolean( $value ) {
	if ( ! in_array( $value, array( true, false, 0, 1, '0', '1' ), true ) ) {
		return new WP_Error( 'clientharbor_invalid_flag', __( 'Choose a valid on or off value.', 'clientharbor' ) );
	}
	return in_array( $value, array( true, 1, '1' ), true );
}

/**
 * Validates browser or typed audience values through the shared policy.
 *
 * @since 1.0.0
 * @param mixed $value Submitted audience.
 * @return array|WP_Error Valid existing audience or an error.
 */
function clientharbor_navigation_audience( $value ) {
	if ( ! is_array( $value ) || array_diff( array_keys( $value ), array( 'all', 'roles', 'users' ) ) ) {
		return new WP_Error( 'clientharbor_invalid_audience', __( 'Choose an existing audience.', 'clientharbor' ) );
	}
	$all   = clientharbor_navigation_boolean( isset( $value['all'] ) ? $value['all'] : false );
	$roles = isset( $value['roles'] ) ? $value['roles'] : array();
	$users = isset( $value['users'] ) ? $value['users'] : array();
	if ( is_wp_error( $all ) || ! is_array( $roles ) || ! is_array( $users ) ) {
		return new WP_Error( 'clientharbor_invalid_audience', __( 'Choose valid audience values.', 'clientharbor' ) );
	}
	$roles = array_values(
		array_filter(
			$roles,
			static function ( $role ) {
				return '' !== $role;
			}
		)
	);
	$ids   = array();
	foreach ( $users as $id ) {
		if ( '' === $id ) {
			continue; }
		if ( ! is_int( $id ) && ( ! is_string( $id ) || ! ctype_digit( $id ) ) ) {
			return new WP_Error( 'clientharbor_invalid_account', __( 'Choose an existing account.', 'clientharbor' ) );
		}
		$ids[] = (int) $id;
	}
	return clientharbor_validate_audience(
		array(
			'all'   => $all,
			'roles' => $roles,
			'users' => $ids,
		)
	);
}

/**
 * Resolves a native menu slug into its ordinary administrative URL.
 *
 * @since 1.0.0
 * @param string $target Registered slug or URL.
 * @return string Normalized URL.
 */
function clientharbor_navigation_url( $target ) {
	if ( preg_match( '#^https?://#i', $target ) ) {
		return esc_url_raw( $target );
	}
	if ( preg_match( '/^[a-z0-9_-]+\.php(?:\?|$)/i', $target ) ) {
		return admin_url( $target );
	}
	return add_query_arg( 'page', $target, admin_url( 'admin.php' ) );
}

/**
 * Gets comparable same-site admin path and query values.
 *
 * @since 1.0.0
 * @param string $url Candidate URL.
 * @return array Empty for external/unsafe URLs, otherwise path and query.
 */
function clientharbor_navigation_target( $url ) {
	$parts = wp_parse_url( html_entity_decode( $url, ENT_QUOTES, 'UTF-8' ) );
	$base  = wp_parse_url( admin_url() );
	if ( ! is_array( $parts ) || ! isset( $parts['scheme'], $parts['host'], $parts['path'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) || strtolower( $parts['host'] ) !== strtolower( $base['host'] ) || ( isset( $parts['port'] ) ? $parts['port'] : null ) !== ( isset( $base['port'] ) ? $base['port'] : null ) || ! str_starts_with( $parts['path'], $base['path'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return array();
	}
	$query = array();
	wp_parse_str( isset( $parts['query'] ) ? $parts['query'] : '', $query );
	foreach ( $query as $value ) {
		if ( ! is_scalar( $value ) ) {
			return array();
		}
	}
	$path = substr( $parts['path'], strlen( $base['path'] ) );
	if ( in_array( $path, array( 'edit.php', 'post-new.php' ), true ) && ! isset( $query['post_type'] ) && ! isset( $query['page'] ) ) {
		$query['post_type'] = 'post';
	}
	if ( isset( $query['page'] ) ) {
		$known = array_merge( array_values( clientharbor_navigation_catalog() ), clientharbor_get_settings( 'navigation' )['rules'] );
		foreach ( $known as $entry ) {
			if ( ! isset( $entry['type'], $entry['target'], $entry['original_parent'] ) || 'native' !== $entry['type'] || $query['page'] !== $entry['target'] || ! preg_match( '/^[a-z0-9_-]+\.php(?:\?|$)/i', $entry['original_parent'] ) ) {
				continue;
			}
			$parent_path = wp_parse_url( $entry['original_parent'], PHP_URL_PATH );
			if ( $path === $parent_path ) {
				$path = 'admin.php';
				break;
			}
		}
	}
	ksort( $query );
	return array(
		'path'  => $path,
		'query' => $query,
	);
}

/**
 * Compares a requested destination with one specific registered menu target.
 *
 * @since 1.0.0
 * @param string $requested Actual URL.
 * @param string $target Registered target URL.
 * @return bool Whether the target's path and required query values match.
 */
function clientharbor_navigation_matches( $requested, $target ) {
	$current = clientharbor_navigation_target( $requested );
	$saved   = clientharbor_navigation_target( $target );
	if ( array() === $current || array() === $saved || $current['path'] !== $saved['path'] ) {
		return false;
	}
	foreach ( $saved['query'] as $key => $value ) {
		if ( ! isset( $current['query'][ $key ] ) || (string) $current['query'][ $key ] !== (string) $value ) {
			return false;
		}
	}
	return true;
}

/**
 * Generates a stable identity for one registered location and target.
 *
 * @since 1.0.0
 * @param string $original_parent Original parent slug.
 * @param string $target Native target slug.
 * @return string Stable native item identity.
 */
function clientharbor_navigation_identity( $original_parent, $target ) {
	return 'native-' . substr( hash( 'sha256', $original_parent . '|' . $target ), 0, 20 );
}

/**
 * Gets the registration fingerprint for the retained pre-menu catalog.
 *
 * @since 1.0.0
 * @return string Active plugin and theme fingerprint.
 */
function clientharbor_navigation_fingerprint() {
	return hash( 'sha256', wp_json_encode( array( get_option( 'active_plugins', array() ), get_stylesheet() ) ) );
}

/**
 * Reads current registered destinations or the last manager-discovered catalog.
 *
 * @since 1.0.0
 * @return array Normalized native entries without source content.
 */
function clientharbor_navigation_catalog() {
	if ( isset( $GLOBALS['clientharbor_native_navigation'] ) ) {
		return $GLOBALS['clientharbor_native_navigation'];
	}
	$stored = get_option( 'clientharbor_navigation_catalog', array() );
	return isset( $stored['fingerprint'], $stored['items'] ) && clientharbor_navigation_fingerprint() === $stored['fingerprint'] && is_array( $stored['items'] ) ? $stored['items'] : array();
}

/**
 * Determines whether account-targeted menu policy applies.
 *
 * @since 1.0.0
 * @param int  $user_id Existing account.
 * @param bool $security Optional. Ignore personal presentation opt-out. Default false.
 * @return bool Whether the selected policy applies to this account.
 */
function clientharbor_navigation_applies( $user_id, $security = false ) {
	$settings = clientharbor_get_settings( 'navigation' );
	if ( clientharbor_navigation_recovery( $user_id ) || ! $settings['enabled'] || ( $settings['except_managers'] && user_can( $user_id, 'manage_options' ) ) || in_array( $user_id, $settings['except_users'], true ) || ! clientharbor_can_view(
		$user_id,
		array(
			'active'   => true,
			'audience' => $settings['audience'],
		)
	) ) {
		return false;
	}
	return $security || ! $settings['allow_optout'] || ! get_user_meta( $user_id, 'clientharbor_navigation_optout', true );
}

/**
 * Checks recovery for the selected account without inheriting another viewer.
 *
 * @since 1.0.0
 * @param int $user_id Existing intended account.
 * @return bool Whether owned presentation is suppressed for this account.
 */
function clientharbor_navigation_recovery( $user_id ) {
	return ( defined( 'CLIENTHARBOR_DISABLE_PRESENTATION' ) && CLIENTHARBOR_DISABLE_PRESENTATION ) || ( get_current_user_id() === $user_id && clientharbor_is_recovery() ) || ( user_can( $user_id, 'manage_options' ) && '1' === get_user_meta( $user_id, 'clientharbor_tools_recovery', true ) );
}

/**
 * Adds explicit-account owned-page candidates without registering their menus.
 *
 * Native third-party registrations remain limited to the discovered catalog.
 * Owned pages use their existing typed audience service without impersonation.
 *
 * @since 1.0.0
 * @param int $user_id Existing intended account.
 * @return array Native and currently permitted owned-page candidates.
 */
function clientharbor_navigation_candidates( $user_id ) {
	$catalog = clientharbor_navigation_catalog();
	if ( get_current_user_id() === $user_id ) {
		return $catalog;
	}
	foreach ( $catalog as $id => $entry ) {
		$query = wp_parse_url( $entry['url'], PHP_URL_QUERY );
		$args  = array();
		wp_parse_str( is_string( $query ) ? $query : '', $args );
		if ( isset( $args['page'] ) && is_string( $args['page'] ) && str_starts_with( $args['page'], 'clientharbor-page-' ) ) {
			unset( $catalog[ $id ] );
		}
	}
	$pages = clientharbor_get_settings( 'pages' );
	if ( empty( $pages['enabled'] ) || clientharbor_navigation_recovery( $user_id ) || ! function_exists( 'clientharbor_get_viewable_records' ) ) {
		return $catalog;
	}
	foreach ( clientharbor_get_viewable_records( 'page', $user_id ) as $record ) {
		$parent = '';
		$source = '';
		foreach ( $catalog as $candidate ) {
			if ( '' === $candidate['parent'] && $record['menu_parent'] === $candidate['target'] && clientharbor_navigation_native_capability( $user_id, $candidate['capability'] ) ) {
				$parent = $candidate['id'];
				$source = $candidate['target'];
				break;
			}
		}
		$slug           = 'clientharbor-page-' . $record['slug'];
		$id             = clientharbor_navigation_identity( $source, $slug );
		$catalog[ $id ] = array(
			'id'              => $id,
			'label'           => $record['title'],
			'url'             => clientharbor_navigation_url( $slug ),
			'target'          => $slug,
			'original_parent' => $source,
			'parent'          => $parent,
			'capability'      => 'read',
			'order'           => (int) ( (float) $record['menu_position'] * 10 ),
			'icon'            => $record['icon'],
			'new_tab'         => false,
			'type'            => 'native',
			'rule'            => array(),
		);
	}
	return $catalog;
}

/**
 * Validates complete or partial navigation policy updates.
 *
 * @since 1.0.0
 * @param array $incoming Submitted module fields.
 * @param array $existing Existing settings.
 * @return array|WP_Error Complete valid settings or an actionable error.
 */
function clientharbor_navigation_validate( $incoming, $existing ) {
	$defaults = clientharbor_navigation_defaults();
	if ( array_diff( array_keys( $incoming ), array_keys( $defaults ) ) ) {
		return new WP_Error( 'clientharbor_navigation_field', __( 'An unsupported navigation setting was submitted.', 'clientharbor' ) );
	}
	$result = array_replace( $defaults, $existing, $incoming );
	foreach ( array( 'enabled', 'except_managers', 'allow_optout', 'folded' ) as $key ) {
		$result[ $key ] = clientharbor_navigation_boolean( $result[ $key ] );
		if ( is_wp_error( $result[ $key ] ) ) {
			return $result[ $key ];
		}
	}
	$result['audience'] = clientharbor_navigation_audience( $result['audience'] );
	$exceptions         = clientharbor_navigation_audience(
		array(
			'all'   => false,
			'roles' => array(),
			'users' => $result['except_users'],
		)
	);
	if ( is_wp_error( $result['audience'] ) || is_wp_error( $exceptions ) ) {
		return new WP_Error( 'clientharbor_navigation_audience', __( 'Choose valid existing roles and exception accounts.', 'clientharbor' ) );
	}
	$result['except_users'] = $exceptions['users'];
	$choices                = array(
		'layout'             => array( 'vertical', 'horizontal' ),
		'submenu_mode'       => array( 'default', 'two-step', 'accordion', 'toggle' ),
		'horizontal_display' => array( 'both', 'icons', 'text' ),
		'parent_click'       => array( 'default', 'first-child', 'toggle' ),
		'account'            => array( 'none', 'avatar', 'name', 'email', 'logout' ),
	);
	foreach ( $choices as $key => $allowed ) {
		if ( ! is_string( $result[ $key ] ) || ! in_array( $result[ $key ], $allowed, true ) ) {
			return new WP_Error( 'clientharbor_navigation_choice', __( 'Choose a supported menu display option.', 'clientharbor' ) );
		}
	}
	if ( ! is_array( $result['rules'] ) || 200 < count( $result['rules'] ) ) {
		return new WP_Error( 'clientharbor_navigation_limit', __( 'Use no more than two hundred menu entries.', 'clientharbor' ) );
	}
	$rules = array();
	foreach ( $result['rules'] as $rule ) {
		if ( '' === $rule ) {
			continue; }
		if ( ! is_array( $rule ) ) {
			return new WP_Error( 'clientharbor_navigation_rule', __( 'A menu entry is invalid.', 'clientharbor' ) );
		}
		$base = clientharbor_navigation_rule_defaults();
		if ( array_diff( array_keys( $rule ), array_keys( $base ) ) ) {
			return new WP_Error( 'clientharbor_navigation_rule', __( 'A menu entry contains an unsupported field.', 'clientharbor' ) );
		}
		$item = array_replace( $base, $rule );
		foreach ( array( 'id', 'source', 'original_parent', 'target', 'label', 'url', 'parent', 'icon', 'heading', 'window_title', 'class', 'color', 'content' ) as $field ) {
			if ( ! is_string( $item[ $field ] ) ) {
				return new WP_Error( 'clientharbor_navigation_text', __( 'Menu labels, destinations and content must be text.', 'clientharbor' ) );
			}
		}
		if ( '' === $item['source'] && '' === trim( $item['label'] ) ) {
			continue;
		}
		$item['id'] = '' !== $item['source'] ? $item['source'] : ( '' !== $item['id'] ? sanitize_key( $item['id'] ) : 'link-' . wp_generate_uuid4() );
		if ( isset( $rules[ $item['id'] ] ) || ! preg_match( '/^[a-z0-9-]{1,80}$/D', $item['id'] ) || ! in_array( $item['type'], array( 'native', 'link', 'section', 'separator', 'frame', 'embed' ), true ) || ! in_array( $item['mode'], array( 'show', 'hide', 'deny' ), true ) ) {
			return new WP_Error( 'clientharbor_navigation_identity', __( 'Each menu entry needs a distinct identity and valid behavior.', 'clientharbor' ) );
		}
		if ( 'native' === $item['type'] && ! preg_match( '/^' . preg_quote( clientharbor_navigation_identity( $item['original_parent'], $item['target'] ), '/' ) . '(?:-[2-9][0-9]{0,2})?$/D', $item['source'] ) ) {
			return new WP_Error( 'clientharbor_navigation_native', __( 'The original registered menu identity is invalid.', 'clientharbor' ) );
		}
		if ( ( ! is_int( $item['order'] ) && ( ! is_string( $item['order'] ) || ! preg_match( '/^-?\d{1,5}$/D', $item['order'] ) ) ) || 10000 < abs( (int) $item['order'] ) ) {
			return new WP_Error( 'clientharbor_navigation_order', __( 'Use a menu order between -10000 and 10000.', 'clientharbor' ) );
		}
		$item['order']    = (int) $item['order'];
		$item['new_tab']  = clientharbor_navigation_boolean( $item['new_tab'] );
		$item['audience'] = clientharbor_navigation_audience( $item['audience'] );
		if ( is_wp_error( $item['new_tab'] ) || is_wp_error( $item['audience'] ) || ( '' !== $item['color'] && ! sanitize_hex_color( $item['color'] ) ) || ( '' !== $item['icon'] && ! preg_match( '/^dashicons-[a-z0-9-]+$/D', $item['icon'] ) ) ) {
			return new WP_Error( 'clientharbor_navigation_appearance', __( 'Choose a valid audience, icon and menu color.', 'clientharbor' ) );
		}
		foreach ( array( 'label', 'heading', 'window_title', 'original_parent', 'target', 'parent' ) as $field ) {
			$item[ $field ] = sanitize_text_field( $item[ $field ] );
		}
		$item['class']   = sanitize_html_class( $item['class'] );
		$item['color']   = '' !== $item['color'] ? sanitize_hex_color( $item['color'] ) : '';
		$item['content'] = wp_kses_post( $item['content'] );
		$item['url']     = esc_url_raw( $item['url'], array( 'http', 'https' ) );
		if ( in_array( $item['type'], array( 'link', 'frame' ), true ) && ( '' === $item['url'] || ( ! wp_http_validate_url( $item['url'] ) && array() === clientharbor_navigation_target( $item['url'] ) ) ) ) {
			return new WP_Error( 'clientharbor_navigation_url', __( 'Enter a complete HTTP or HTTPS destination.', 'clientharbor' ) );
		}
		$rules[ $item['id'] ] = $item;
	}
	foreach ( $rules as $id => $rule ) {
		$seen   = array( $id );
		$parent = $rule['parent'];
		while ( '' !== $parent && isset( $rules[ $parent ] ) ) {
			if ( in_array( $parent, $seen, true ) || 1 < count( $seen ) ) {
				return new WP_Error( 'clientharbor_navigation_cycle', __( 'Choose a top-level parent. Admin menus support one level of children.', 'clientharbor' ) );
			}
			$seen[] = $parent;
			$parent = $rules[ $parent ]['parent'];
		}
	}
	$result['rules'] = array_values( $rules );
	return $result;
}

/**
 * Provides the supported fields for one saved menu rule.
 *
 * @since 1.0.0
 * @return array Safe menu-rule defaults.
 */
function clientharbor_navigation_rule_defaults() {
	return array(
		'id'              => '',
		'source'          => '',
		'type'            => 'link',
		'target'          => '',
		'original_parent' => '',
		'label'           => '',
		'url'             => '',
		'parent'          => '',
		'order'           => 0,
		'mode'            => 'show',
		'audience'        => array(
			'all'   => true,
			'roles' => array(),
			'users' => array(),
		),
		'icon'            => 'dashicons-admin-links',
		'new_tab'         => false,
		'heading'         => '',
		'window_title'    => '',
		'class'           => '',
		'color'           => '',
		'content'         => '',
	);
}

/**
 * Finds one selected rule for a native destination.
 *
 * @since 1.0.0
 * @param string $id Stable destination ID.
 * @param int    $user_id Existing viewer ID.
 * @return array Matching rule, or an empty array.
 */
function clientharbor_navigation_rule( $id, $user_id ) {
	foreach ( clientharbor_get_settings( 'navigation' )['rules'] as $rule ) {
		if ( $id === $rule['id'] && clientharbor_can_view(
			$user_id,
			array(
				'active'   => true,
				'audience' => $rule['audience'],
			)
		) ) {
			return $rule;
		}
	}
	return array();
}

/**
 * Returns permitted normalized navigation destinations for an existing account.
 *
 * @since 1.0.0
 * @param int        $user_id Optional. Existing account; zero uses current. Default 0.
 * @param array|null $policy Optional. Exact saved policy or null; arbitrary overrides are rejected. Default null.
 * @return array Destinations containing ID, label, URL, parent, capability and state.
 */
function clientharbor_get_navigation( $user_id = 0, $policy = null ) {
	if ( null !== $policy && clientharbor_get_settings( 'navigation' ) !== $policy ) {
		return array();
	}
	$viewer = 0 === $user_id ? get_current_user_id() : $user_id;
	if ( ! is_int( $viewer ) || ! user_can( $viewer, 'read' ) ) {
		return array();
	}
	$presentation = clientharbor_navigation_applies( $viewer );

	$entries = array();
	foreach ( clientharbor_navigation_candidates( $viewer ) as $entry ) {
		if ( ! isset( $entry['capability'] ) || ! clientharbor_navigation_native_capability( $viewer, $entry['capability'] ) || ! clientharbor_navigation_owned_page_allowed( $entry['url'], $viewer ) ) {
			continue;
		}
		$rule = clientharbor_navigation_rule( $entry['id'], $viewer );
		if ( clientharbor_navigation_denied( $entry['url'], $viewer ) || ( array() !== $rule && $presentation && 'hide' === $rule['mode'] ) ) {
			continue;
		}
		if ( $presentation && array() !== $rule ) {
			$entry['label']   = '' !== $rule['label'] ? $rule['label'] : $entry['label'];
			$entry['parent']  = $rule['parent'];
			$entry['order']   = $rule['order'];
			$entry['new_tab'] = $rule['new_tab'];
			$entry['icon']    = $rule['icon'];
			$entry['rule']    = $rule;
		}
		$entries[ $entry['id'] ] = $entry;
	}
	if ( $presentation ) {
		foreach ( clientharbor_get_settings( 'navigation' )['rules'] as $rule ) {
			if ( 'native' === $rule['type'] || 'show' !== $rule['mode'] || ! clientharbor_can_view(
				$viewer,
				array(
					'active'   => true,
					'audience' => $rule['audience'],
				)
			) ) {
				continue;
			}
			if ( in_array( $rule['type'], array( 'link', 'frame' ), true ) && array() !== clientharbor_navigation_target( $rule['url'] ) && ! clientharbor_navigation_target_allowed( $rule['url'], $viewer ) ) {
				continue;
			}
			$entries[ $rule['id'] ] = array(
				'id'         => $rule['id'],
				'label'      => $rule['label'],
				'url'        => in_array( $rule['type'], array( 'link' ), true ) ? $rule['url'] : add_query_arg( 'page', 'clientharbor-link-' . $rule['id'], admin_url( 'admin.php' ) ),
				'parent'     => $rule['parent'],
				'capability' => 'read',
				'order'      => $rule['order'],
				'icon'       => $rule['icon'],
				'new_tab'    => $rule['new_tab'],
				'type'       => $rule['type'],
				'rule'       => $rule,
			);
		}
	}
	foreach ( $entries as &$entry ) {
		$seen = array( $entry['id'] );
		while ( '' !== $entry['parent'] ) {
			if ( ! isset( $entries[ $entry['parent'] ] ) || in_array( $entry['parent'], $seen, true ) ) {
				$entry['parent'] = '';
				break; }
			$seen[] = $entry['parent'];
			if ( '' === $entries[ $entry['parent'] ]['parent'] ) {
				break; }
			$entry['parent'] = $entries[ $entry['parent'] ]['parent'];
		}
	}
	unset( $entry );
	uasort( $entries, 'clientharbor_navigation_compare' );
	return $entries;
}

/**
 * Compares normalized menu ordering without unstable ties.
 *
 * @since 1.0.0
 * @param array $left First destination.
 * @param array $right Second destination.
 * @return int Deterministic comparison.
 */
function clientharbor_navigation_compare( $left, $right ) {
	return $left['order'] === $right['order'] ? strcmp( $left['id'], $right['id'] ) : $left['order'] <=> $right['order'];
}

/**
 * Repeats the owned admin-page module and record audience at every target use.
 *
 * @since 1.0.0
 * @param string $url Candidate admin destination.
 * @param int    $user_id Existing viewer.
 * @return bool Whether an owned page is active and viewable, or this is another route.
 */
function clientharbor_navigation_owned_page_allowed( $url, $user_id ) {
	$query = wp_parse_url( $url, PHP_URL_QUERY );
	$args  = array();
	if ( is_string( $query ) ) {
		wp_parse_str( $query, $args );
	}
	if ( ! isset( $args['page'] ) || ! is_string( $args['page'] ) || ! str_starts_with( $args['page'], 'clientharbor-page-' ) ) {
		return true;
	}
	return function_exists( 'clientharbor_pages_route_allowed' ) && clientharbor_pages_route_allowed( false, $url, $user_id );
}

/**
 * Checks a known native target without granting capabilities.
 *
 * @since 1.0.0
 * @param string $url Candidate same-site admin URL.
 * @param int    $user_id Existing account.
 * @return bool Whether an actual registered target and native capability permit it.
 */
function clientharbor_navigation_native_target_allowed( $url, $user_id ) {
	foreach ( clientharbor_navigation_candidates( $user_id ) as $entry ) {
		if ( clientharbor_navigation_matches( $url, $entry['url'] ) && clientharbor_navigation_native_capability( $user_id, $entry['capability'] ) && clientharbor_navigation_owned_page_allowed( $url, $user_id ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Checks destination authority independently of presentation-only hiding.
 *
 * @since 1.0.0
 * @param string $url Candidate admin URL.
 * @param int    $user_id Optional. Existing account; zero uses current. Default 0.
 * @return bool Whether the known target remains authorized.
 */
function clientharbor_navigation_target_allowed( $url, $user_id = 0 ) {
	$viewer = 0 === $user_id ? get_current_user_id() : $user_id;
	if ( ! is_int( $viewer ) || ! user_can( $viewer, 'read' ) || ! clientharbor_navigation_owned_page_allowed( $url, $viewer ) ) {
		return false;
	}
	$target = clientharbor_navigation_target( $url );
	if ( isset( $target['query']['page'] ) && str_starts_with( $target['query']['page'], 'clientharbor-page-' ) ) {
		$canonical = add_query_arg( 'page', $target['query']['page'], admin_url( 'admin.php' ) );
		return ! clientharbor_navigation_denied( $url, $viewer ) && ! clientharbor_navigation_denied( $canonical, $viewer );
	}
	if ( ! ( clientharbor_navigation_native_target_allowed( $url, $viewer ) || clientharbor_navigation_custom_target_allowed( $url, $viewer ) ) ) {
		return false;
	}
	return ! clientharbor_navigation_denied( $url, $viewer );
}

/**
 * Applies one target-wide deny decision to every alias of a destination.
 *
 * @since 1.0.0
 * @param string $url Candidate admin URL.
 * @param int    $user_id Existing intended account.
 * @return bool Whether an applicable explicit rule denies this destination.
 */
function clientharbor_navigation_denied( $url, $user_id ) {
	if ( ! clientharbor_navigation_applies( $user_id, true ) ) {
		return false;
	}
	foreach ( clientharbor_get_settings( 'navigation' )['rules'] as $rule ) {
		$destination = '';
		if ( 'native' === $rule['type'] ) {
			$destination = clientharbor_navigation_url( $rule['target'] );
		} elseif ( 'link' === $rule['type'] ) {
			$destination = $rule['url'];
		} elseif ( in_array( $rule['type'], array( 'frame', 'embed' ), true ) ) {
			$destination = add_query_arg( 'page', 'clientharbor-link-' . $rule['id'], admin_url( 'admin.php' ) );
		}
		if ( 'deny' === $rule['mode'] && clientharbor_can_view(
			$user_id,
			array(
				'active'   => true,
				'audience' => $rule['audience'],
			)
		) && '' !== $destination && clientharbor_navigation_matches( $url, $destination ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Applies the navigation authority predicate to authentication destinations.
 *
 * @since 1.0.0
 * @param bool   $allowed Earlier destination result.
 * @param string $url Validated same-site destination.
 * @param int    $user_id Existing account.
 * @return bool Current destination authority.
 */
function clientharbor_navigation_route_allowed( $allowed, $url, $user_id ) {
	unset( $allowed );
	return clientharbor_navigation_target_allowed( $url, $user_id );
}
add_filter( 'clientharbor_route_allowed', 'clientharbor_navigation_route_allowed', 20, 3 );

/**
 * Captures late native registrations and then applies selected changes.
 *
 * @since 1.0.0
 */
function clientharbor_navigation_capture() {
	global $menu, $submenu;
	$GLOBALS['clientharbor_native_separators'] = array();
	$items                                     = array();
	$parents                                   = array();
	foreach ( (array) $menu as $position => $raw ) {
		if ( ! isset( $raw[0], $raw[1], $raw[2] ) ) {
			continue; }
		if ( str_starts_with( $raw[2], 'separator' ) ) {
			$GLOBALS['clientharbor_native_separators'][] = array(
				'id'    => $raw[2],
				'order' => (int) ( (float) $position * 10 ),
				'raw'   => $raw,
			);
			continue;
		}
		$id        = clientharbor_navigation_identity( '', $raw[2] );
		$duplicate = 2;
		$identity  = $id;
		while ( isset( $items[ $id ] ) ) {
			$id = $identity . '-' . $duplicate;
			++$duplicate; }
		$parents[ $raw[2] ] = $id;
		$items[ $id ]       = array(
			'id'              => $id,
			'label'           => trim( wp_strip_all_tags( $raw[0] ) ),
			'url'             => clientharbor_navigation_url( $raw[2] ),
			'target'          => $raw[2],
			'original_parent' => '',
			'parent'          => '',
			'capability'      => $raw[1],
			'order'           => (int) ( (float) $position * 10 ),
			'icon'            => isset( $raw[6] ) && str_starts_with( $raw[6], 'dashicons-' ) ? $raw[6] : '',
			'new_tab'         => false,
			'type'            => 'native',
			'raw'             => $raw,
			'rule'            => array(),
		);
	}
	foreach ( (array) $submenu as $parent => $children ) {
		foreach ( $children as $position => $raw ) {
			if ( ! isset( $raw[0], $raw[1], $raw[2] ) ) {
				continue;
			}
			$id        = clientharbor_navigation_identity( $parent, $raw[2] );
			$duplicate = 2;
			$identity  = $id;
			while ( isset( $items[ $id ] ) ) {
				$id = $identity . '-' . $duplicate;
				++$duplicate; }
			$items[ $id ] = array(
				'id'              => $id,
				'label'           => trim( wp_strip_all_tags( $raw[0] ) ),
				'url'             => clientharbor_navigation_url( $raw[2] ),
				'target'          => $raw[2],
				'original_parent' => $parent,
				'parent'          => isset( $parents[ $parent ] ) ? $parents[ $parent ] : '',
				'capability'      => $raw[1],
				'order'           => (int) $position * 10,
				'icon'            => 'dashicons-arrow-right-alt2',
				'new_tab'         => false,
				'type'            => 'native',
				'raw'             => $raw,
				'rule'            => array(),
			);
		}
	}
	$GLOBALS['clientharbor_native_navigation'] = $items;
	if ( clientharbor_can_manage() ) {
		$retained = $items;
		foreach ( $retained as &$entry ) {
			unset( $entry['raw'] );
		}
		unset( $entry );
		$stored = array(
			'fingerprint' => clientharbor_navigation_fingerprint(),
			'items'       => $retained,
		);
		if ( get_option( 'clientharbor_navigation_catalog', array() ) !== $stored ) {
			update_option( 'clientharbor_navigation_catalog', $stored, false );
		}
	}
	if ( clientharbor_navigation_applies( get_current_user_id() ) || clientharbor_navigation_applies( get_current_user_id(), true ) ) {
		clientharbor_navigation_apply();
	}
}
add_action( 'admin_menu', 'clientharbor_navigation_capture', PHP_INT_MAX - 20 );

/**
 * Preserves existing counter spans when a manager renames a native label.
 *
 * @since 1.0.0
 * @param string $label New plain label.
 * @param string $original Original registered markup.
 * @return string Safe label and existing badge markup.
 */
function clientharbor_navigation_label( $label, $original ) {
	preg_match_all( '#<span\b[^>]*>.*?</span>#is', $original, $badges );
	return esc_html( $label ) . ( isset( $badges[0] ) ? ' ' . wp_kses_post( implode( '', $badges[0] ) ) : '' );
}

/**
 * Registers custom destinations without altering native menu or callback globals.
 *
 * Native presentation is applied to existing markup by the scoped menu asset.
 * Original WordPress registration remains authoritative for direct access.
 *
 * @since 1.0.0
 */
function clientharbor_navigation_apply() {
	$entries = clientharbor_get_navigation();
	foreach ( $entries as $entry ) {
		if ( 'native' === $entry['type'] ) {
			continue; }
		$slug        = 'clientharbor-link-' . $entry['id'];
		$parent      = isset( $entries[ $entry['parent'] ] ) ? $entries[ $entry['parent'] ] : array();
		$parent_slug = array() === $parent ? '' : ( 'native' === $parent['type'] ? $parent['target'] : 'clientharbor-link-' . $parent['id'] );
		$hook        = '' === $parent_slug ? add_menu_page( $entry['label'], $entry['label'], 'read', $slug, 'clientharbor_navigation_render_destination', $entry['icon'] ) : add_submenu_page( $parent_slug, $entry['label'], $entry['label'], 'read', $slug, 'clientharbor_navigation_render_destination' );
		if ( $hook ) {
			$GLOBALS['clientharbor_navigation_destinations'][ $hook ] = $entry['id']; }
	}
}

/**
 * Denies only explicitly blocked direct admin destinations.
 *
 * @since 1.0.0
 */
function clientharbor_navigation_guard() {
	if ( wp_doing_ajax() || clientharbor_is_recovery() ) {
		return; }
	$url     = clientharbor_navigation_request_url();
	$known   = false;
	$allowed = false;
	foreach ( clientharbor_navigation_catalog() as $entry ) {
		if ( clientharbor_navigation_matches( $url, $entry['url'] ) ) {
			$known   = true;
			$allowed = $allowed || ( clientharbor_navigation_native_capability( get_current_user_id(), $entry['capability'] ) && clientharbor_navigation_owned_page_allowed( $url, get_current_user_id() ) );
		}
	}
	if ( $known && ! $allowed ) {
		wp_die( esc_html__( 'You cannot access this admin destination.', 'clientharbor' ), 403 ); }
	if ( clientharbor_navigation_denied( $url, get_current_user_id() ) ) {
		wp_die( esc_html__( 'This admin destination is unavailable for your account.', 'clientharbor' ), 403 );
	}
}
add_action( 'admin_init', 'clientharbor_navigation_guard', 1 );

/**
 * Renders an authorized custom embedded or framed destination.
 *
 * @since 1.0.0
 */
function clientharbor_navigation_render_destination() {
	global $hook_suffix;
	$id      = isset( $GLOBALS['clientharbor_navigation_destinations'][ $hook_suffix ] ) ? $GLOBALS['clientharbor_navigation_destinations'][ $hook_suffix ] : '';
	$entries = clientharbor_get_navigation();
	if ( ! isset( $entries[ $id ] ) || ! in_array( $entries[ $id ]['type'], array( 'embed', 'frame', 'link', 'section', 'separator' ), true ) ) {
		wp_die( esc_html__( 'This destination is unavailable.', 'clientharbor' ), 403 );
	}
	$entry = $entries[ $id ];
	$rule  = $entry['rule'];
	echo '<div class="wrap clientharbor-destination"><h1>' . esc_html( '' !== $rule['heading'] ? $rule['heading'] : $entry['label'] ) . '</h1>';
	if ( 'embed' === $entry['type'] ) {
		echo wp_kses_post( $rule['content'] );
	} elseif ( in_array( $entry['type'], array( 'frame', 'link' ), true ) ) {
		echo '<p><a href="' . esc_url( $rule['url'] ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open destination in a new tab', 'clientharbor' ) . '</a></p>';
		if ( 'frame' === $entry['type'] ) {
			echo '<p>' . esc_html__( 'If the destination refuses embedding, use the link above.', 'clientharbor' ) . '</p><iframe class="clientharbor-destination-frame" src="' . esc_url( $rule['url'] ) . '" title="' . esc_attr( $entry['label'] ) . '" referrerpolicy="no-referrer"></iframe>';
		}
	}
	echo '</div>';
}

/**
 * Applies the selected current page's browser title.
 *
 * @since 1.0.0
 * @param string $title Existing browser title.
 * @return string Selected title or the original.
 */
function clientharbor_navigation_admin_title( $title ) {
	if ( clientharbor_navigation_applies( get_current_user_id() ) ) {
		$request = clientharbor_navigation_request_url();
		foreach ( clientharbor_get_navigation() as $entry ) {
			if ( array() !== $entry['rule'] && '' !== $entry['rule']['window_title'] && clientharbor_navigation_matches( $request, $entry['url'] ) ) {
				return $entry['rule']['window_title'];
			}
		}
	}
	return $title;
}
add_filter( 'admin_title', 'clientharbor_navigation_admin_title' );

/**
 * Renders manager navigation workflows inside the existing product shell.
 *
 * @since 1.0.0
 */
function clientharbor_navigation_render() {
	if ( clientharbor_can_manage() ) {
		require CLIENTHARBOR_PATH . 'admin/views/navigation.php';
	}
}
add_action( 'clientharbor_render_navigation', 'clientharbor_navigation_render' );
clientharbor_register_settings_module( 'navigation', clientharbor_navigation_defaults(), 'clientharbor_navigation_validate' );

/**
 * Gets the actual request URL without duplicating the site's subdirectory.
 *
 * @since 1.0.0
 * @return string Same-origin current request URL.
 */
function clientharbor_navigation_request_url() {
	$base = wp_parse_url( admin_url() );
	$path = isset( $_SERVER['REQUEST_URI'] ) && is_string( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
	return $base['scheme'] . '://' . $base['host'] . ( isset( $base['port'] ) ? ':' . $base['port'] : '' ) . $path;
}

/**
 * Prints a connected plain input for an owned settings field.
 *
 * @since 1.0.0
 * @param string $name Module-relative field name.
 * @param mixed  $value Current scalar field value.
 * @param string $label Visible translated label.
 * @param string $type Optional. Allowlisted HTML input type. Default text.
 */
function clientharbor_navigation_input( $name, $value, $label, $type = 'text' ) {
	$id   = 'clientharbor-field-' . sanitize_html_class( $name ) . '-' . wp_unique_id();
	$type = in_array( $type, array( 'text', 'url', 'number', 'color' ), true ) ? $type : 'text';
	echo '<p class="clientharbor-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><input class="regular-text" type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="clientharbor_settings[' . esc_attr( $name ) . ']" value="' . esc_attr( is_scalar( $value ) ? (string) $value : '' ) . '"></p>';
}

/**
 * Prints one explicit hidden-plus-checkbox boolean control.
 *
 * @since 1.0.0
 * @param string $name Module-relative field name.
 * @param mixed  $value Current checkbox value.
 * @param string $label Visible translated label.
 */
function clientharbor_navigation_checkbox( $name, $value, $label ) {
	$id = 'clientharbor-field-' . sanitize_html_class( $name ) . '-' . wp_unique_id();
	echo '<p><input type="hidden" name="clientharbor_settings[' . esc_attr( $name ) . ']" value="0"><label for="' . esc_attr( $id ) . '"><input type="checkbox" id="' . esc_attr( $id ) . '" name="clientharbor_settings[' . esc_attr( $name ) . ']" value="1" ' . checked( in_array( $value, array( true, 1, '1' ), true ), true, false ) . '> ' . esc_html( $label ) . '</label></p>';
}

/**
 * Prints a connected allowlisted single-choice control.
 *
 * @since 1.0.0
 * @param string $name Module-relative field name.
 * @param mixed  $value Current selection.
 * @param array  $choices Existing value-to-label choices.
 * @param string $label Visible translated label.
 */
function clientharbor_navigation_select( $name, $value, $choices, $label ) {
	$id = 'clientharbor-field-' . sanitize_html_class( $name ) . '-' . wp_unique_id();
	echo '<p class="clientharbor-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><select id="' . esc_attr( $id ) . '" name="clientharbor_settings[' . esc_attr( $name ) . ']">';
	foreach ( $choices as $key => $text ) {
		echo '<option value="' . esc_attr( (string) $key ) . '" ' . selected( is_scalar( $value ) ? (string) $value : '', (string) $key, false ) . '>' . esc_html( $text ) . '</option>';
	}
	echo '</select></p>';
}

/**
 * Prints a multiple choice list with an explicit empty-selection marker.
 *
 * @since 1.0.0
 * @param string $name Module-relative list name.
 * @param mixed  $values Current selected values.
 * @param array  $choices Existing value-to-label choices.
 * @param string $label Visible translated label.
 */
function clientharbor_navigation_multiselect( $name, $values, $choices, $label ) {
	$id     = 'clientharbor-field-' . sanitize_html_class( $name ) . '-' . wp_unique_id();
	$values = is_array( $values ) ? array_map( 'strval', $values ) : array();
	echo '<p class="clientharbor-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><input type="hidden" name="clientharbor_settings[' . esc_attr( $name ) . '][]" value=""><select id="' . esc_attr( $id ) . '" name="clientharbor_settings[' . esc_attr( $name ) . '][]" multiple size="5">';
	foreach ( $choices as $key => $text ) {
		echo '<option value="' . esc_attr( (string) $key ) . '" ' . selected( in_array( (string) $key, $values, true ), true, false ) . '>' . esc_html( $text ) . '</option>';
	}
	echo '</select></p>';
}

/**
 * Prints the shared existing-role/user audience fields without creating roles.
 *
 * @since 1.0.0
 * @param string $name Module-relative audience field name.
 * @param mixed  $audience Current audience.
 */
function clientharbor_navigation_audience_fields( $name, $audience ) {
	$audience = is_array( $audience ) ? array_replace(
		array(
			'all'   => false,
			'roles' => array(),
			'users' => array(),
		),
		$audience
	) : array(
		'all'   => false,
		'roles' => array(),
		'users' => array(),
	);
	echo '<fieldset class="clientharbor-audience"><legend>' . esc_html__( 'Audience', 'clientharbor' ) . '</legend><p>' . esc_html__( 'Choose All authenticated accounts, or existing roles and accounts. When both lists are selected, an account must match both.', 'clientharbor' ) . '</p>';
	clientharbor_navigation_checkbox( $name . '][all', $audience['all'], __( 'All authenticated accounts', 'clientharbor' ) );
	$roles = array();
	foreach ( wp_roles()->roles as $key => $role ) {
		$roles[ $key ] = translate_user_role( $role['name'] );
	}
	$users = array();
	foreach ( get_users( array( 'fields' => array( 'ID', 'display_name', 'user_login' ) ) ) as $user ) {
		$users[ $user->ID ] = $user->display_name . ' (' . $user->user_login . ')';
	}
	clientharbor_navigation_multiselect( $name . '][roles', $audience['roles'], $roles, __( 'Existing roles', 'clientharbor' ) );
	clientharbor_navigation_multiselect( $name . '][users', $audience['users'], $users, __( 'Existing accounts', 'clientharbor' ) );
	echo '</fieldset>';
}

/**
 * Prints one editable native/custom destination with keyboard ordering actions.
 *
 * @since 1.0.0
 * @param int|string $index Stable form row index or template marker.
 * @param array      $rule Current complete rule.
 * @param array      $parents Available top-level parent choices.
 * @param string     $original Optional. Original registered label. Default empty.
 */
function clientharbor_navigation_rule_fields( $index, $rule, $parents, $original = '' ) {
	$prefix = 'rules][' . $index . '][';
	echo '<details class="clientharbor-rule"><summary>' . esc_html( '' !== $rule['label'] ? $rule['label'] : ( '' !== $original ? $original : __( 'New Menu Entry', 'clientharbor' ) ) ) . '</summary>';
	foreach ( array( 'id', 'source', 'target', 'original_parent' ) as $key ) {
		echo '<input type="hidden" name="clientharbor_settings[' . esc_attr( $prefix . $key ) . ']" value="' . esc_attr( $rule[ $key ] ) . '">';
	}
	if ( '' !== $original ) {
		echo '<p class="description">' . esc_html( $original ) . ' — ' . esc_html( $rule['target'] ) . '</p><input type="hidden" name="clientharbor_settings[' . esc_attr( $prefix . 'type' ) . ']" value="native">';
	} else {
		clientharbor_navigation_select(
			$prefix . 'type',
			$rule['type'],
			array(
				'link'      => __( 'Link', 'clientharbor' ),
				'frame'     => __( 'Framed Destination', 'clientharbor' ),
				'embed'     => __( 'Embedded Content', 'clientharbor' ),
				'section'   => __( 'Section Label', 'clientharbor' ),
				'separator' => __( 'Separator', 'clientharbor' ),
			),
			__( 'Entry type', 'clientharbor' )
		);
	}
	clientharbor_navigation_input( $prefix . 'label', $rule['label'], __( 'Menu label (blank keeps the native label)', 'clientharbor' ) );
	clientharbor_navigation_select(
		$prefix . 'mode',
		$rule['mode'],
		array(
			'show' => __( 'Show', 'clientharbor' ),
			'hide' => __( 'Hide only — direct access stays available', 'clientharbor' ),
			'deny' => __( 'Deny this admin destination', 'clientharbor' ),
		),
		__( 'Visibility and access', 'clientharbor' )
	);
	clientharbor_navigation_select( $prefix . 'parent', $rule['parent'], $parents, __( 'Placement (choose top level to promote a child)', 'clientharbor' ) );
	clientharbor_navigation_input( $prefix . 'order', $rule['order'], __( 'Menu order', 'clientharbor' ), 'number' );
	clientharbor_navigation_input( $prefix . 'url', $rule['url'], __( 'Destination URL for a custom link or frame', 'clientharbor' ), 'url' );
	clientharbor_navigation_input( $prefix . 'icon', $rule['icon'], __( 'Dashicon name', 'clientharbor' ) );
	clientharbor_navigation_checkbox( $prefix . 'new_tab', $rule['new_tab'], __( 'Open in a new tab', 'clientharbor' ) );
	clientharbor_navigation_input( $prefix . 'heading', $rule['heading'], __( 'Page heading', 'clientharbor' ) );
	clientharbor_navigation_input( $prefix . 'window_title', $rule['window_title'], __( 'Browser window title', 'clientharbor' ) );
	clientharbor_navigation_input( $prefix . 'class', $rule['class'], __( 'Optional menu style class', 'clientharbor' ) );
	clientharbor_navigation_input( $prefix . 'color', $rule['color'], __( 'Optional label color (hex)', 'clientharbor' ) );
	echo '<p class="clientharbor-field"><label>' . esc_html__( 'Embedded rich content', 'clientharbor' ) . '<textarea name="clientharbor_settings[' . esc_attr( $prefix . 'content' ) . ']" rows="5">' . esc_textarea( $rule['content'] ) . '</textarea></label></p>';
	clientharbor_navigation_audience_fields( $prefix . 'audience', $rule['audience'] );
	clientharbor_navigation_row_actions();
	echo '</details>';
}

/**
 * Prints named row actions without requiring drag-and-drop.
 *
 * @since 1.0.0
 */
function clientharbor_navigation_row_actions() {
	echo '<div class="clientharbor-row-actions"><button type="button" class="button" data-clientharbor-move="up">' . esc_html__( 'Move up', 'clientharbor' ) . '</button> <button type="button" class="button" data-clientharbor-move="down">' . esc_html__( 'Move down', 'clientharbor' ) . '</button> <button type="button" class="button-link-delete" data-clientharbor-remove>' . esc_html__( 'Remove customization', 'clientharbor' ) . '</button></div>';
}

/**
 * Prints one saved toolbar customization or new nested link.
 *
 * @since 1.0.0
 * @param int|string $index Stable form row index or template marker.
 * @param array      $item Complete toolbar row.
 */
function clientharbor_navigation_toolbar_row( $index, $item ) {
	$prefix = 'items][' . $index . '][';
	echo '<details class="clientharbor-rule"><summary>' . esc_html( '' !== $item['label'] ? $item['label'] : ( '' !== $item['source'] ? $item['source'] : __( 'New Toolbar Link', 'clientharbor' ) ) ) . '</summary>';
	foreach ( array( 'id', 'source' ) as $key ) {
		echo '<input type="hidden" name="clientharbor_settings[' . esc_attr( $prefix . $key ) . ']" value="' . esc_attr( $item[ $key ] ) . '">';
	}
	clientharbor_navigation_input( $prefix . 'label', $item['label'], __( 'Toolbar label', 'clientharbor' ) );
	clientharbor_navigation_input( $prefix . 'parent', $item['parent'], __( 'Parent toolbar item ID (blank for top level)', 'clientharbor' ) );
	clientharbor_navigation_input( $prefix . 'url', $item['url'], __( 'Destination URL', 'clientharbor' ), 'url' );
	clientharbor_navigation_input( $prefix . 'order', $item['order'], __( 'Toolbar order', 'clientharbor' ), 'number' );
	clientharbor_navigation_checkbox( $prefix . 'hidden', $item['hidden'], __( 'Hide this toolbar item', 'clientharbor' ) );
	clientharbor_navigation_checkbox( $prefix . 'new_tab', $item['new_tab'], __( 'Open in a new tab', 'clientharbor' ) );
	clientharbor_navigation_row_actions();
	echo '</details>';
}

/**
 * Prints one exact admin text rule with its actual scope fields.
 *
 * @since 1.0.0
 * @param int|string $index Stable form row index or template marker.
 * @param array      $rule Complete text rule.
 */
function clientharbor_navigation_text_row( $index, $rule ) {
	$prefix = 'rules][' . $index . '][';
	echo '<details class="clientharbor-rule"><summary>' . esc_html( '' !== $rule['source'] ? $rule['source'] : __( 'New Text Replacement', 'clientharbor' ) ) . '</summary>';
	foreach ( array(
		'source'      => __( 'Exact original text', 'clientharbor' ),
		'replacement' => __( 'Replacement text', 'clientharbor' ),
		'domain'      => __( 'Translation domain (default is WordPress core)', 'clientharbor' ),
		'context'     => __( 'Exact translation context (usually blank)', 'clientharbor' ),
	) as $key => $label ) {
		clientharbor_navigation_input( $prefix . $key, $rule[ $key ], $label );
	}
	clientharbor_navigation_select(
		$prefix . 'surface',
		$rule['surface'],
		array(
			'posts'        => __( 'Posts', 'clientharbor' ),
			'pages'        => __( 'Pages', 'clientharbor' ),
			'profile'      => __( 'Profile', 'clientharbor' ),
			'plugins'      => __( 'Plugins', 'clientharbor' ),
			'clientharbor' => __( 'ClientHarbor settings', 'clientharbor' ),
		),
		__( 'Admin surface', 'clientharbor' )
	);
	clientharbor_navigation_row_actions();
	echo '</details>';
}

/**
 * Adds scoped layout and interaction flags to selected admin surfaces.
 *
 * @since 1.0.0
 * @param string $classes Existing admin body classes.
 * @return string Existing classes with bounded selected flags.
 */
function clientharbor_navigation_body( $classes ) {
	if ( clientharbor_navigation_applies( get_current_user_id() ) ) {
		$settings = clientharbor_get_settings( 'navigation' );
		$classes .= ' clientharbor-menu-layout-' . $settings['layout'] . ' clientharbor-menu-display-' . $settings['horizontal_display'] . ' clientharbor-submenu-' . $settings['submenu_mode'];
	}
	if ( function_exists( 'clientharbor_productivity_applies' ) && clientharbor_productivity_applies() && clientharbor_productivity_screen() ) {
		$settings = clientharbor_get_settings( 'productivity' );
		foreach ( array( 'hide_color_picker', 'hide_profile_extras', 'hide_informational_notices', 'status_colors' ) as $key ) {
			if ( $settings[ $key ] ) {
				$classes .= ' clientharbor-' . str_replace( '_', '-', $key );
			}
		}
	}
	return $classes;
}
add_filter( 'admin_body_class', 'clientharbor_navigation_body' );

/**
 * Enqueues only the actual navigation, search or editing surface assets.
 *
 * @since 1.0.0
 */
function clientharbor_navigation_assets() {
	$requested  = filter_input( INPUT_GET, 'page', FILTER_UNSAFE_RAW );
	$manager    = clientharbor_can_manage() && is_string( $requested ) && in_array( sanitize_key( $requested ), array( 'clientharbor-navigation', 'clientharbor-advanced' ), true );
	$navigation = clientharbor_navigation_applies( get_current_user_id() );
	$editing    = function_exists( 'clientharbor_productivity_applies' ) && clientharbor_productivity_applies() && clientharbor_productivity_screen();
	$search     = function_exists( 'clientharbor_search_applies' ) && clientharbor_search_applies();
	if ( ! $manager && ! $navigation && ! $editing && ! $search ) {
		return;
	}
	wp_enqueue_style( 'clientharbor-navigation', CLIENTHARBOR_URL . 'assets/navigation/navigation.css', array(), CLIENTHARBOR_VERSION );
	$settings = clientharbor_get_settings( 'navigation' );
	$entries  = array();
	foreach ( clientharbor_get_navigation() as $entry ) {
		$entries[] = array(
			'id'        => $entry['id'],
			'parent'    => $entry['parent'],
			'order'     => $entry['order'],
			'label'     => $entry['label'],
			'rename'    => array() !== $entry['rule'] && '' !== $entry['rule']['label'],
			'icon'      => $entry['icon'],
			'url'       => $entry['url'],
			'type'      => $entry['type'],
			'target'    => isset( $entry['target'] ) ? clientharbor_navigation_url( $entry['target'] ) : clientharbor_navigation_url( 'clientharbor-link-' . $entry['id'] ),
			'newTab'    => $entry['new_tab'],
			'heading'   => array() !== $entry['rule'] ? $entry['rule']['heading'] : '',
			'className' => array() !== $entry['rule'] ? $entry['rule']['class'] : '',
			'color'     => array() !== $entry['rule'] ? $entry['rule']['color'] : '',
		);
	}
	$native = array();
	foreach ( clientharbor_navigation_catalog() as $source ) {
		$native[] = array(
			'id'         => $source['id'],
			'url'        => $source['url'],
			'parent'     => $source['parent'],
			'parentPath' => isset( $source['original_parent'] ) && preg_match( '/^[a-z0-9_-]+\.php(?:\?|$)/i', $source['original_parent'] ) ? wp_parse_url( admin_url( $source['original_parent'] ), PHP_URL_PATH ) : '',
			'domId'      => isset( $source['raw'][5] ) ? preg_replace( '/[^a-zA-Z0-9_:.]/', '-', $source['raw'][5] ) : '',
		);
	}
	$separators = array();
	foreach ( isset( $GLOBALS['clientharbor_native_separators'] ) ? $GLOBALS['clientharbor_native_separators'] : array() as $separator ) {
		$separators[] = array(
			'id'    => $separator['id'],
			'order' => $separator['order'],
			'domId' => isset( $separator['raw'][5] ) ? preg_replace( '/[^a-zA-Z0-9_:.]/', '-', $separator['raw'][5] ) : '',
		);
	}
	$config = clientharbor_asset_data(
		'navigation',
		array(
			'applies'       => $navigation,
			'folded'        => $settings['folded'],
			'parentClick'   => $settings['parent_click'],
			'submenu'       => $settings['submenu_mode'],
			'account'       => $settings['account'],
			'layout'        => $settings['layout'],
			'displayName'   => wp_get_current_user()->display_name,
			'email'         => wp_get_current_user()->user_email,
			'profileUrl'    => get_edit_profile_url(),
			'logoutUrl'     => wp_logout_url(),
			'logoutLabel'   => __( 'Log out', 'clientharbor' ),
			'entries'       => $entries,
			'nativeEntries' => $native,
			'separators'    => $separators,
		)
	);
	if ( is_wp_error( $config ) ) {
		return;
	}
	wp_enqueue_script( 'clientharbor-navigation', CLIENTHARBOR_URL . 'assets/navigation/navigation.js', array( 'clientharbor-config' ), CLIENTHARBOR_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'clientharbor_navigation_assets', 50 );

/**
 * Shows personal presentation opt-out without changing destination authority.
 *
 * @since 1.0.0
 * @param WP_User $user Existing profile owner.
 */
function clientharbor_navigation_profile( $user ) {
	$settings = clientharbor_get_settings( 'navigation' );
	if ( ! $settings['enabled'] || ! $settings['allow_optout'] || get_current_user_id() !== (int) $user->ID ) {
		return;
	}
	echo '<h2>' . esc_html__( 'Admin Menu Preference', 'clientharbor' ) . '</h2><p><label><input type="checkbox" name="clientharbor_navigation_optout" value="1" ' . checked( (bool) get_user_meta( $user->ID, 'clientharbor_navigation_optout', true ), true, false ) . '> ' . esc_html__( 'Use the normal menu presentation for my account', 'clientharbor' ) . '</label></p><p>' . esc_html__( 'This preference does not override explicitly denied destinations or WordPress permissions.', 'clientharbor' ) . '</p>';
	wp_nonce_field( 'clientharbor_navigation_optout', 'clientharbor_navigation_nonce' );
}
add_action( 'show_user_profile', 'clientharbor_navigation_profile' );

/**
 * Saves only the current existing account's signed presentation preference.
 *
 * @since 1.0.0
 * @param int $user_id Profile being updated.
 */
function clientharbor_navigation_profile_save( $user_id ) {
	if ( get_current_user_id() !== (int) $user_id || ! current_user_can( 'edit_user', $user_id ) || ! isset( $_POST['clientharbor_navigation_nonce'] ) || ! is_string( $_POST['clientharbor_navigation_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['clientharbor_navigation_nonce'] ) ), 'clientharbor_navigation_optout' ) ) {
		return;
	}
	$settings = clientharbor_get_settings( 'navigation' );
	if ( $settings['enabled'] && $settings['allow_optout'] ) {
		$optout = isset( $_POST['clientharbor_navigation_optout'] ) && is_string( $_POST['clientharbor_navigation_optout'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['clientharbor_navigation_optout'] ) );
		update_user_meta( $user_id, 'clientharbor_navigation_optout', $optout );
	}
}
add_action( 'personal_options_update', 'clientharbor_navigation_profile_save' );

/**
 * Checks the actual capability supplied by a registered native menu.
 *
 * @since 1.0.0
 * @param int    $user_id Existing account.
 * @param string $capability WordPress or third-party registered capability.
 * @return bool Native mapped capability decision, without granting capabilities.
 */
function clientharbor_navigation_native_capability( $user_id, $capability ) {
	if ( ! is_int( $user_id ) || ! is_string( $capability ) || '' === $capability ) {
		return false; }
	$user = get_userdata( $user_id );
	return $user instanceof WP_User && $user->has_cap( $capability );
}

/**
 * Resolves only an active, audience-permitted custom destination wrapper.
 *
 * @since 1.0.0
 * @param string $url Candidate same-site admin URL.
 * @param int    $user_id Existing account.
 * @return bool Whether the selected custom entry permits the wrapper route.
 */
function clientharbor_navigation_custom_target_allowed( $url, $user_id ) {
	$target = clientharbor_navigation_target( $url );
	if ( ! clientharbor_navigation_applies( $user_id ) || array() === $target || 'admin.php' !== $target['path'] || ! isset( $target['query']['page'] ) ) {
		return false; }
	foreach ( clientharbor_get_settings( 'navigation' )['rules'] as $rule ) {
		if ( 'clientharbor-link-' . $rule['id'] === $target['query']['page'] && in_array( $rule['type'], array( 'link', 'embed', 'frame' ), true ) && 'show' === $rule['mode'] && clientharbor_can_view(
			$user_id,
			array(
				'active'   => true,
				'audience' => $rule['audience'],
			)
		) ) {
			return true; }
	}
	return false;
}
