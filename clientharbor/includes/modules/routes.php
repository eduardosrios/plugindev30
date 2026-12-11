<?php
/**
 * Safe local client destinations and a reversible native login alias.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns local targets only, rejecting login loops and unsafe URL forms.
 *
 * @since 1.0.0
 * @param string $target Unslashed configured/requested destination.
 * @return string|WP_Error Valid absolute local URL, or an invalid-target error.
 */
function clientharbor_routes_validate_target( $target ) {
	if ( ! is_string( $target ) || '' === $target || strlen( $target ) > 2000 || preg_match( '/[\x00-\x20\\\\]/', $target ) ) {
		return new WP_Error( 'clientharbor_route_target', __( 'Choose a valid local destination without spaces or control characters.', 'clientharbor' ) );
	}
	if ( '/' === substr( $target, 0, 1 ) && '//' !== substr( $target, 0, 2 ) ) {
		$home   = wp_parse_url( home_url( '/' ) );
		$target = $home['scheme'] . '://' . $home['host'] . ( isset( $home['port'] ) ? ':' . $home['port'] : '' ) . $target;
	}
	$parts = wp_parse_url( $target );
	$home  = wp_parse_url( home_url( '/' ) );
	if ( ! is_array( $parts ) || ! isset( $parts['scheme'], $parts['host'] ) || ! in_array( $parts['scheme'], array( 'http', 'https' ), true ) || strtolower( $parts['host'] ) !== strtolower( $home['host'] ) || ( $parts['port'] ?? null ) !== ( $home['port'] ?? null ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return new WP_Error( 'clientharbor_route_local', __( 'Authentication destinations must stay on this site.', 'clientharbor' ) );
	}
	$path      = isset( $parts['path'] ) ? rawurldecode( $parts['path'] ) : '/';
	$decoded   = rawurldecode( $path );
	$home_path = trailingslashit( $home['path'] ?? '/' );
	if ( preg_match( '~(?:^|/)\.\.?(?:/|$)|[\\\\\x00-\x20]~', $decoded ) || ( '/' !== $home_path && 0 !== strpos( trailingslashit( $decoded ), $home_path ) ) ) {
		return new WP_Error( 'clientharbor_route_site_path', __( 'Choose a destination inside this WordPress site without traversal segments.', 'clientharbor' ) );
	}
	$settings   = clientharbor_get_settings( 'routes' );
	$login_path = wp_parse_url( clientharbor_routes_alias_url(), PHP_URL_PATH );
	if ( preg_match( '~(?:^|/)wp-login\.php(?:/|$)~i', $path ) || ( '' !== $settings['login_slug'] && untrailingslashit( $path ) === untrailingslashit( $login_path ) ) ) {
		return new WP_Error( 'clientharbor_route_loop', __( 'A login destination cannot point back to the login page.', 'clientharbor' ) );
	}
	if ( isset( $parts['query'] ) ) {
		parse_str( $parts['query'], $query );
		if ( isset( $query['action'] ) && in_array( $query['action'], array( 'logout', 'lostpassword', 'retrievepassword', 'resetpass', 'rp' ), true ) ) {
			return new WP_Error( 'clientharbor_route_action', __( 'Choose a landing page rather than an authentication action.', 'clientharbor' ) );
		}
	}
	return esc_url_raw( $target );
}

/**
 * Tests an alias against reserved names, content and registered endpoints.
 *
 * @since 1.0.0
 * @param string $slug A single lowercase path segment.
 * @return true|WP_Error True when available, or a collision error.
 */
function clientharbor_routes_validate_slug( $slug ) {
	global $wp_rewrite;
	if ( ! is_string( $slug ) || strlen( $slug ) > 64 || ( '' !== $slug && 1 !== preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $slug ) ) ) {
		return new WP_Error( 'clientharbor_login_slug', __( 'Use one lowercase login path segment with letters, numbers and single hyphens.', 'clientharbor' ) );
	}
	if ( '' === $slug ) {
		return true;
	}
	$reserved = array( 'wp-admin', 'wp-json', 'wp-content', 'wp-includes', 'wp-login', 'wp-cron', 'index', 'feed', 'author', 'category', 'tag', 'search', 'robots', 'sitemap', 'xmlrpc', 'wp-sitemap' );
	foreach ( array_merge( get_post_types( array( 'public' => true ), 'objects' ), get_taxonomies( array( 'public' => true ), 'objects' ) ) as $object ) {
		if ( is_array( $object->rewrite ) && isset( $object->rewrite['slug'] ) ) {
			$reserved[] = trim( $object->rewrite['slug'], '/' );
		}
		if ( isset( $object->has_archive ) && is_string( $object->has_archive ) ) {
			$reserved[] = trim( $object->has_archive, '/' );
		}
	}
	foreach ( array( get_option( 'category_base' ), get_option( 'tag_base' ) ) as $base ) {
		if ( is_string( $base ) && '' !== $base ) {
			$reserved[] = trim( $base, '/' );
		}
	}
	if ( is_object( $wp_rewrite ) && isset( $wp_rewrite->author_base ) ) {
		$reserved[] = trim( $wp_rewrite->author_base, '/' );
	}
	if ( in_array( $slug, $reserved, true ) || file_exists( ABSPATH . $slug ) || get_page_by_path( $slug, OBJECT, get_post_types( array( 'public' => true ) ) ) ) {
		return new WP_Error( 'clientharbor_login_collision', __( 'That login path is reserved or already used. Choose another path.', 'clientharbor' ) );
	}
	if ( is_object( $wp_rewrite ) ) {
		foreach ( $wp_rewrite->endpoints as $endpoint ) {
			if ( isset( $endpoint[1] ) && $endpoint[1] === $slug ) {
				return new WP_Error( 'clientharbor_login_endpoint', __( 'That login path is a registered endpoint. Choose another path.', 'clientharbor' ) );
			}
		}
	}
	return true;
}

/**
 * Validates event rules and login alias options as one complete module save.
 *
 * @since 1.0.0
 * @param array $incoming Unslashed submitted values.
 * @param array $existing Complete existing values.
 * @return array|WP_Error Validated settings or the first actionable error.
 */
function clientharbor_routes_validate( $incoming, $existing ) {
	$result = $existing;
	foreach ( $incoming as $key => $value ) {
		if ( ! in_array( $key, array( 'enabled', 'login_slug', 'admin_fallback', 'preserve_requested', 'rules' ), true ) ) {
			return new WP_Error( 'clientharbor_route_field', __( 'An unknown routing setting was submitted.', 'clientharbor' ) );
		}
		if ( in_array( $key, array( 'enabled', 'preserve_requested' ), true ) ) {
			if ( ! in_array( $value, array( true, false, 0, 1, '0', '1' ), true ) ) {
				return new WP_Error( 'clientharbor_route_boolean', __( 'Choose an explicit routing On or Off value.', 'clientharbor' ) );
			}
			$result[ $key ] = in_array( $value, array( true, 1, '1' ), true );
		} elseif ( 'login_slug' === $key ) {
			$valid = clientharbor_routes_validate_slug( $value );
			if ( is_wp_error( $valid ) ) {
				return $valid;
			}
			$result[ $key ] = $value;
		} elseif ( 'admin_fallback' === $key ) {
			if ( ! in_array( $value, array( 'login', 'home' ), true ) ) {
				return new WP_Error( 'clientharbor_admin_fallback', __( 'Choose the login page or site home for logged-out admin requests.', 'clientharbor' ) );
			}
			$result[ $key ] = $value;
		} else {
			if ( '' === $value ) {
				$value = array();
			}
			if ( ! is_array( $value ) || count( $value ) > 50 ) {
				return new WP_Error( 'clientharbor_route_rules', __( 'Use at most 50 routing rules.', 'clientharbor' ) );
			}
			$rules = array();
			foreach ( $value as $rule ) {
				if ( ! is_array( $rule ) || ! isset( $rule['event'], $rule['target'], $rule['audience'] ) || ! in_array( $rule['event'], array( 'login', 'first-login', 'logout', 'registration', 'admin' ), true ) ) {
					return new WP_Error( 'clientharbor_route_rule', __( 'Each rule needs a valid event, audience and destination.', 'clientharbor' ) );
				}
				$candidate = is_string( $rule['target'] ) && function_exists( 'clientharbor_tokens' ) ? clientharbor_tokens( $rule['target'], 'url' ) : $rule['target'];
				$target    = clientharbor_routes_validate_target( $candidate );
				$audience  = is_array( $rule['audience'] ) ? clientharbor_branding_prepare_audience( $rule['audience'] ) : new WP_Error( 'clientharbor_route_audience', __( 'Choose the rule audience.', 'clientharbor' ) );
				if ( is_wp_error( $target ) || is_wp_error( $audience ) ) {
					return is_wp_error( $target ) ? $target : $audience;
				}
				$priority   = $rule['priority'] ?? 10;
				$capability = $rule['capability'] ?? '';
				if ( ! ( is_int( $priority ) || ( is_string( $priority ) && ctype_digit( $priority ) ) ) || (int) $priority > 999 || ! is_string( $capability ) || ( '' !== $capability && 1 !== preg_match( '/^[a-z][a-z0-9_]{0,63}$/D', $capability ) ) ) {
					return new WP_Error( 'clientharbor_route_condition', __( 'Use a priority from 0 to 999 and a valid existing capability name.', 'clientharbor' ) );
				}
				if ( '' !== $capability ) {
					$known = false;
					foreach ( wp_roles()->roles as $role ) {
						if ( isset( $role['capabilities'][ $capability ] ) ) {
							$known = true;
						}
					}
					if ( ! $known ) {
						return new WP_Error( 'clientharbor_route_capability', __( 'Choose a capability registered for an existing role.', 'clientharbor' ) );
					}
				}
				$rules[] = array(
					'event'      => $rule['event'],
					'target'     => $rule['target'],
					'audience'   => $audience,
					'priority'   => (int) $priority,
					'capability' => $capability,
				);
			}
			$result['rules'] = $rules;
		}
	}
	return $result;
}

/**
 * Checks whether routing is enabled without changing authorization.
 *
 * @since 1.0.0
 * @return bool Whether owned routes may apply.
 */
function clientharbor_routes_applies() {
	$settings = clientharbor_get_settings( 'routes' );
	return function_exists( 'wp_get_current_user' ) && $settings['enabled'] && ! clientharbor_branding_recovery();
}

/**
 * Resolves a saved local rule using priority and stable saved order.
 *
 * @since 1.0.0
 * @param string $event   Login, first-login, logout, registration or admin.
 * @param int    $user_id Existing account ID.
 * @return string Safe destination or empty when no applicable rule exists.
 */
function clientharbor_routes_resolve( $event, $user_id ) {
	if ( ! clientharbor_routes_applies() || $user_id < 1 ) {
		return '';
	}
	$settings = clientharbor_get_settings( 'routes' );
	$winner   = '';
	$priority = PHP_INT_MAX;
	$user     = get_userdata( $user_id );
	if ( ! $user ) {
		return '';
	}
	foreach ( $settings['rules'] as $rule ) {
		if ( $event !== $rule['event'] || $rule['priority'] >= $priority || ! clientharbor_can_view(
			$user_id,
			array(
				'active'   => true,
				'audience' => $rule['audience'],
			)
		) || ( '' !== $rule['capability'] && ! $user->has_cap( $rule['capability'] ) ) ) {
			continue;
		}
		/**
		 * Resolves allowed contextual tokens before final local URL validation.
		 *
		 * @since 1.0.0
		 * @param string $target  Saved local target.
		 * @param int    $user_id Existing intended account.
		 */
		$target = apply_filters( 'clientharbor_route_target', $rule['target'], $user_id );
		$valid  = clientharbor_routes_validate_target( $target );
		if ( ! is_wp_error( $valid ) && clientharbor_routes_target_allowed( $valid, $user_id ) ) {
			$winner   = $valid;
			$priority = $rule['priority'];
		}
	}
	return $winner;
}

/**
 * Preserves valid requested destinations before applying saved login rules.
 *
 * @since 1.0.0
 * @param string           $redirect  Native computed destination.
 * @param string           $requested Explicit requested destination.
 * @param WP_User|WP_Error $user      Authentication outcome.
 * @return string Existing or validated local landing destination.
 */
function clientharbor_routes_login( $redirect, $requested, $user ) {
	global $interim_login;
	if ( ! $user instanceof WP_User || ! clientharbor_routes_applies() || ( isset( $interim_login ) && $interim_login ) ) {
		return $redirect;
	}
	$settings = clientharbor_get_settings( 'routes' );
	$first    = ! get_user_meta( $user->ID, 'clientharbor_login_completed', true );
	update_user_meta( $user->ID, 'clientharbor_login_completed', true );
	if ( $settings['preserve_requested'] && '' !== $requested && ! is_wp_error( clientharbor_routes_validate_target( $requested ) ) && clientharbor_routes_target_allowed( $requested, $user->ID ) && untrailingslashit( $requested ) !== untrailingslashit( admin_url() ) && admin_url( 'index.php' ) !== $requested ) {
		return $requested;
	}
	$target = $first ? clientharbor_routes_resolve( 'first-login', $user->ID ) : '';
	if ( $first ) {
		/**
		 * Supplies an explicitly opted-in onboarding destination after first-login rules.
		 *
		 * @since 1.0.0
		 * @param string $target  Explicit first-login target, or empty.
		 * @param int    $user_id Account authenticated by the native login outcome.
		 */
		$candidate = apply_filters( 'clientharbor_first_login_destination', $target, $user->ID );
		$valid     = clientharbor_routes_validate_target( $candidate );
		if ( ! is_wp_error( $valid ) && clientharbor_routes_target_allowed( $valid, $user->ID ) ) {
			$target = $valid;
		}
	}
	if ( '' === $target ) {
		$target = clientharbor_routes_resolve( 'login', $user->ID );
	}
	$fallback = ! is_wp_error( clientharbor_routes_validate_target( $redirect ) ) && clientharbor_routes_target_allowed( $redirect, $user->ID ) ? $redirect : admin_url();
	return '' !== $target ? $target : $fallback;
}

/**
 * Resolves logout while the supplied authenticated account is still known.
 *
 * @since 1.0.0
 * @param string  $redirect  Native logout destination.
 * @param string  $requested Explicit requested destination.
 * @param WP_User $user      Account being logged out.
 * @return string Safe local destination or the native value.
 */
function clientharbor_routes_logout( $redirect, $requested, $user ) {
	if ( ! $user instanceof WP_User || ! clientharbor_routes_applies() ) {
		return $redirect;
	}
	$settings = clientharbor_get_settings( 'routes' );
	if ( $settings['preserve_requested'] && '' !== $requested && ! is_wp_error( clientharbor_routes_validate_target( $requested ) ) && clientharbor_routes_target_allowed( $requested, $user->ID ) ) {
		return $requested;
	}
	$target = clientharbor_routes_resolve( 'logout', $user->ID );
	return '' !== $target ? $target : $redirect;
}

/**
 * Arms one native registration-success redirect after an account is created.
 *
 * @since 1.0.0
 * @global string $action Current native login action.
 * @param int $user_id Newly registered account ID.
 */
function clientharbor_routes_registered( $user_id ) {
	global $action;
	if ( ! is_int( $user_id ) || $user_id < 1 || 'register' !== $action || ! did_action( 'login_form_register' ) || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) || ! clientharbor_routes_applies() ) {
		return;
	}
	$GLOBALS['clientharbor_registered_account'] = $user_id;
	add_filter( 'wp_redirect', 'clientharbor_routes_registration', 20, 2 );
}

/**
 * Consumes only the native successful-registration redirect for this request.
 *
 * @since 1.0.0
 * @global string       $action      Current native login action.
 * @global int|WP_Error $errors      Native registration outcome.
 * @global string       $redirect_to Core-selected registration destination.
 * @param string $redirect Sanitized native redirect location.
 * @param int    $status Native redirect HTTP status.
 * @return string Existing native location or a permitted local destination.
 */
function clientharbor_routes_registration( $redirect, $status ) {
	global $action, $errors, $redirect_to;
	$id = $GLOBALS['clientharbor_registered_account'] ?? 0;
	if ( ! is_int( $id ) || $id < 1 || $errors !== $id || 'register' !== $action || ! did_action( 'login_form_register' ) || 302 !== $status || 'POST' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) || ! is_string( $redirect_to ) || wp_validate_redirect( wp_sanitize_redirect( $redirect_to ), admin_url() ) !== $redirect ) {
		return $redirect;
	}
	unset( $GLOBALS['clientharbor_registered_account'] );
	remove_filter( 'wp_redirect', 'clientharbor_routes_registration', 20 );
	if ( ! clientharbor_routes_applies() ) {
		return $redirect;
	}
	$settings = clientharbor_get_settings( 'routes' );
	$valid    = clientharbor_routes_validate_target( $redirect_to );
	if ( $settings['preserve_requested'] && ! is_wp_error( $valid ) && clientharbor_routes_target_allowed( $valid, $id ) ) {
		return $valid;
	}
	$target = clientharbor_routes_resolve( 'registration', $id );
	return '' !== $target ? $target : $redirect;
}

/**
 * Resolves a first admin landing without redirecting form/Ajax or recovery flows.
 *
 * @since 1.0.0
 */
function clientharbor_routes_admin() {
	global $pagenow;
	if ( ! clientharbor_routes_applies() || wp_doing_ajax() || 'GET' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) || 'index.php' !== $pagenow || ! is_user_logged_in() ) {
		return;
	}
	$target = clientharbor_routes_resolve( 'admin', get_current_user_id() );
	if ( '' !== $target && untrailingslashit( strtok( $target, '?' ) ) !== untrailingslashit( admin_url( 'index.php' ) ) && untrailingslashit( strtok( $target, '?' ) ) !== untrailingslashit( admin_url() ) ) {
		wp_safe_redirect( $target );
		exit;
	}
}

/**
 * Returns the saved alias URL without changing authentication semantics.
 *
 * @since 1.0.0
 * @return string Absolute native or configured login URL.
 */
function clientharbor_routes_login_url() {
	$settings = clientharbor_get_settings( 'routes' );
	return clientharbor_routes_applies() && '' !== $settings['login_slug'] ? clientharbor_routes_alias_url() : site_url( 'wp-login.php', 'login' );
}

/**
 * Rewrites native generated login URLs to the alias, preserving their queries.
 *
 * @since 1.0.0
 * @param string $url    Generated URL.
 * @param string $path   Core site-relative path.
 * @param string $scheme Requested scheme.
 * @return string Original or alias URL with untouched native action query.
 */
function clientharbor_routes_site_url( $url, $path, $scheme ) {
	if ( ! clientharbor_routes_applies() || 0 !== strpos( $path, 'wp-login.php' ) ) {
		return $url;
	}
	$settings = clientharbor_get_settings( 'routes' );
	if ( '' === $settings['login_slug'] ) {
		return $url;
	}
	$alias = clientharbor_routes_alias_url( in_array( $scheme, array( 'http', 'https' ), true ) ? $scheme : null );
	$query = wp_parse_url( $url, PHP_URL_QUERY );
	return is_string( $query ) && '' !== $query ? $alias . '?' . $query : $alias;
}

/**
 * Returns an alias usable with the current site's permalink mode.
 *
 * @since 1.0.0
 * @param string|null $scheme Optional HTTP URL scheme.
 * @return string Configured exact login path.
 */
function clientharbor_routes_alias_url( $scheme = null ) {
	$settings  = clientharbor_get_settings( 'routes' );
	$structure = get_option( 'permalink_structure' );
	$prefix    = ! $structure || 0 === strpos( $structure, '/index.php/' ) ? '/index.php/' : '/';
	return home_url( $prefix . $settings['login_slug'] . '/', $scheme );
}

/**
 * Selects the native entry file for WordPress's top-level template include.
 *
 * The native login file must run in global scope, as it does at its own URL.
 *
 * @since 1.0.0
 * @param string $template Previously selected theme template.
 * @return string Native login entry or the original template.
 */
function clientharbor_routes_login_template( $template ) {
	if ( empty( $GLOBALS['clientharbor_login_alias'] ) ) {
		return $template;
	}
	status_header( 200 );
	nocache_headers();
	return ABSPATH . 'wp-login.php';
}

/**
 * Serves native wp-login.php at the exact configured alias without rewrite flush.
 *
 * @since 1.0.0
 */
function clientharbor_routes_alias() {
	if ( ! clientharbor_routes_applies() ) {
		return;
	}
	$settings = clientharbor_get_settings( 'routes' );
	if ( '' === $settings['login_slug'] || ! isset( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$request_path = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
	$alias_path   = wp_parse_url( clientharbor_routes_alias_url(), PHP_URL_PATH );
	if ( is_string( $request_path ) && untrailingslashit( $request_path ) === untrailingslashit( $alias_path ) ) {
		$GLOBALS['clientharbor_login_alias'] = true;
		remove_action( 'template_redirect', 'redirect_canonical' );
		add_filter( 'template_include', 'clientharbor_routes_login_template', PHP_INT_MAX );
	}
}

/**
 * Redirects a direct native GET login to its alias while preserving actions.
 *
 * @since 1.0.0
 */
function clientharbor_routes_native_login() {
	if ( ! clientharbor_routes_applies() || 'GET' !== sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ?? '' ) ) || ! isset( $_SERVER['REQUEST_URI'] ) || ! is_string( $_SERVER['REQUEST_URI'] ) ) {
		return;
	}
	$settings = clientharbor_get_settings( 'routes' );
	$path     = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_PATH );
	if ( '' === $settings['login_slug'] || ! is_string( $path ) || 'wp-login.php' !== basename( $path ) ) {
		return;
	}
	$url   = clientharbor_routes_alias_url();
	$query = wp_parse_url( esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ), PHP_URL_QUERY );
	if ( is_string( $query ) && '' !== $query ) {
		$url .= '?' . $query;
	}
	wp_safe_redirect( $url );
	exit;
}

/**
 * Chooses the logged-out wp-admin destination without hiding reset/logout actions.
 *
 * @since 1.0.0
 * @param string $url      Native login URL including its requested destination.
 * @param string $redirect Requested destination.
 * @return string Original login URL, configured alias or selected site-home fallback.
 */
function clientharbor_routes_logged_out( $url, $redirect ) {
	if ( ! clientharbor_routes_applies() || is_user_logged_in() ) {
		return $url;
	}
	$settings = clientharbor_get_settings( 'routes' );
	if ( 'home' === $settings['admin_fallback'] && '' !== $redirect && 0 === strpos( $redirect, admin_url() ) ) {
		return home_url( '/' );
	}
	return $url;
}

clientharbor_register_settings_module(
	'routes',
	array(
		'enabled'            => false,
		'login_slug'         => '',
		'admin_fallback'     => 'login',
		'preserve_requested' => true,
		'rules'              => array(),
	),
	'clientharbor_routes_validate'
);
add_filter( 'login_redirect', 'clientharbor_routes_login', 20, 3 );
add_filter( 'logout_redirect', 'clientharbor_routes_logout', 20, 3 );
add_action( 'register_new_user', 'clientharbor_routes_registered' );
add_action( 'admin_init', 'clientharbor_routes_admin' );
add_filter( 'site_url', 'clientharbor_routes_site_url', 20, 3 );
add_filter( 'login_url', 'clientharbor_routes_logged_out', 20, 2 );
add_action( 'parse_request', 'clientharbor_routes_alias', 0 );
add_action( 'login_init', 'clientharbor_routes_native_login', 0 );
/**
 * Renders one local routing rule with explicit audience and priority.
 *
 * @since 1.0.0
 * @param int|string $index Stable form index or inert template marker.
 * @param array      $rule  Saved typed rule.
 */
function clientharbor_routes_row( $index, $rule ) {
	$prefix = 'clientharbor_settings[rules][' . $index . ']';
	$id     = 'clientharbor-route-' . $index;
	echo '<fieldset class="clientharbor-route-entry"><legend>' . esc_html__( 'Routing rule', 'clientharbor' ) . '</legend><p><label for="' . esc_attr( $id . '-event' ) . '">' . esc_html__( 'Event', 'clientharbor' ) . '</label> <select id="' . esc_attr( $id . '-event' ) . '" name="' . esc_attr( $prefix . '[event]' ) . '">';
	foreach ( array(
		'login'        => __( 'After login', 'clientharbor' ),
		'first-login'  => __( 'After first login', 'clientharbor' ),
		'logout'       => __( 'After logout', 'clientharbor' ),
		'registration' => __( 'After registration', 'clientharbor' ),
		'admin'        => __( 'Admin landing page', 'clientharbor' ),
	) as $event => $label ) {
		echo '<option value="' . esc_attr( $event ) . '" ' . selected( $rule['event'], $event, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></p>';
	foreach ( array(
		'target'     => __( 'Local destination URL', 'clientharbor' ),
		'priority'   => __( 'Priority (lower runs first)', 'clientharbor' ),
		'capability' => __( 'Required existing capability (optional)', 'clientharbor' ),
	) as $key => $label ) {
		echo '<p><label for="' . esc_attr( $id . '-' . $key ) . '">' . esc_html( $label ) . '</label> <input class="regular-text" id="' . esc_attr( $id . '-' . $key ) . '" name="' . esc_attr( $prefix . '[' . $key . ']' ) . '" value="' . esc_attr( $rule[ $key ] ) . '"></p>';
	}
	clientharbor_branding_audience_control( $prefix . '[audience]', $id . '-audience', $rule['audience'] );
	echo '<p><button type="button" class="button" data-clientharbor-remove-row>' . esc_html__( 'Remove Rule', 'clientharbor' ) . '</button></p></fieldset>';
}

/**
 * Checks local native capability and coordinated owned/navigation target gates.
 *
 * @since 1.0.0
 * @param string $url     Valid local URL.
 * @param int    $user_id Intended existing account ID.
 * @return bool Whether this destination is currently available to that account.
 */
function clientharbor_routes_target_allowed( $url, $user_id ) {
	$parts      = wp_parse_url( $url );
	$admin_path = wp_parse_url( admin_url(), PHP_URL_PATH );
	$path       = $parts['path'] ?? '/';
	$allowed    = false;
	if ( 0 !== strpos( $path, $admin_path ) ) {
		$allowed = true;
	} else {
		$file         = basename( $path );
		$capabilities = array(
			'index.php'           => 'read',
			'profile.php'         => 'read',
			'edit.php'            => 'edit_posts',
			'post-new.php'        => 'edit_posts',
			'upload.php'          => 'upload_files',
			'users.php'           => 'list_users',
			'plugins.php'         => 'activate_plugins',
			'themes.php'          => 'switch_themes',
			'options-general.php' => 'manage_options',
			'options.php'         => 'manage_options',
		);
		if ( untrailingslashit( $path ) === untrailingslashit( $admin_path ) ) {
			$allowed = user_can( $user_id, 'read' );
		} elseif ( isset( $capabilities[ $file ] ) ) {
			$user    = get_userdata( $user_id );
			$allowed = $user && $user->has_cap( $capabilities[ $file ] );
		}
		if ( isset( $parts['query'] ) ) {
			parse_str( $parts['query'], $query );
			if ( isset( $query['page'] ) ) {
				$allowed = false;
			}
			if ( isset( $query['post_type'] ) && is_string( $query['post_type'] ) ) {
				$type    = get_post_type_object( $query['post_type'] );
				$user    = get_userdata( $user_id );
				$allowed = $type && $user && $user->has_cap( $type->cap->edit_posts );
			}
		}
	}
	/**
	 * Coordinates currently permitted native and owned navigation destinations.
	 *
	 * @since 1.0.0
	 * @param bool   $allowed Default native/local destination result.
	 * @param string $url     Valid local URL.
	 * @param int    $user_id Existing intended account.
	 */
	return (bool) apply_filters( 'clientharbor_route_allowed', $allowed, $url, $user_id );
}

/**
 * Expands the shared finite URL placeholders before local validation.
 *
 * @since 1.0.0
 * @param string $target  Saved destination with optional placeholders.
 * @param int    $user_id Existing account ID.
 * @return string|WP_Error Expanded URL or unresolved-token error.
 */
function clientharbor_routes_tokens( $target, $user_id ) {
	return function_exists( 'clientharbor_tokens' ) ? clientharbor_tokens( $target, 'url', $user_id ) : $target;
}

add_filter( 'clientharbor_route_target', 'clientharbor_routes_tokens', 10, 2 );
