<?php
/**
 * Context-specific client placeholders and their discoverable reference.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Gets the finite placeholder values for an existing authenticated account.
 *
 * @since 1.0.0
 * @param int $user_id Optional. Account ID; zero selects the current account.
 * @return array|WP_Error Plain values keyed by complete token, or an account error.
 */
function clientharbor_token_values( $user_id = 0 ) {
	if ( ! is_int( $user_id ) || 0 > $user_id ) {
		return new WP_Error( 'clientharbor_invalid_token_user', __( 'Choose a valid account for placeholders.', 'clientharbor' ) );
	}
	$user = get_userdata( 0 === $user_id ? get_current_user_id() : $user_id );
	if ( ! $user || ! user_can( $user, 'read' ) ) {
		return new WP_Error( 'clientharbor_token_user_unavailable', __( 'Account placeholders require an available signed-in account.', 'clientharbor' ) );
	}
	return array(
		'{{first_name}}'   => (string) $user->first_name,
		'{{last_name}}'    => (string) $user->last_name,
		'{{display_name}}' => (string) $user->display_name,
		'{{user_email}}'   => (string) $user->user_email,
		'{{user_id}}'      => (string) $user->ID,
		'{{site_name}}'    => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
		'{{site_url}}'     => home_url(),
	);
}

/**
 * Resolves known placeholders for a precisely declared output context.
 *
 * Text results remain plain values and must be escaped by their final caller.
 * HTML substitutes escaped values into ordinary rich HTML, then applies KSES.
 * URL substitutes encoded components, except the validated site URL base, and
 * rejects unknown placeholders or non-HTTP destinations. Routing callers must
 * additionally apply their local-target and native-permission policies.
 *
 * @since 1.0.0
 * @param string $text Authored text containing finite placeholders.
 * @param string $context Optional. text, html or url. Default text.
 * @param int    $user_id Optional. Account ID; zero selects current. Default 0.
 * @return string|WP_Error Resolved output or an invalid-context/account/URL error.
 */
function clientharbor_tokens( $text, $context = 'text', $user_id = 0 ) {
	if ( ! is_string( $text ) || ! in_array( $context, array( 'text', 'html', 'url' ), true ) ) {
		return new WP_Error( 'clientharbor_invalid_token_context', __( 'Choose a supported placeholder context.', 'clientharbor' ) );
	}
	$values = clientharbor_token_values( $user_id );
	if ( is_wp_error( $values ) ) {
		return $values;
	}
	foreach ( $values as $key => $value ) {
		if ( 'html' === $context ) {
			$values[ $key ] = esc_html( $value );
		} elseif ( 'url' === $context ) {
			$values[ $key ] = '{{site_url}}' === $key ? esc_url_raw( $value, array( 'http', 'https' ) ) : rawurlencode( $value );
		}
	}
	$output = strtr( $text, $values );
	if ( 'html' === $context ) {
		return wp_kses_post( $output );
	}
	if ( 'url' === $context ) {
		if ( str_contains( $output, '{{' ) || str_contains( $output, '}}' ) || '' === $output || preg_match( '/[\r\n\x00]/', $output ) ) {
			return new WP_Error( 'clientharbor_unresolved_token_url', __( 'Complete all URL placeholders before using this destination.', 'clientharbor' ) );
		}
		if ( '/' === substr( $output, 0, 1 ) && '//' !== substr( $output, 0, 2 ) ) {
			$output = home_url( $output );
		}
		$scheme = wp_parse_url( $output, PHP_URL_SCHEME );
		$host   = wp_parse_url( $output, PHP_URL_HOST );
		if ( ! is_string( $scheme ) || ! in_array( strtolower( $scheme ), array( 'http', 'https' ), true ) || ! is_string( $host ) || '' === $host ) {
			return new WP_Error( 'clientharbor_invalid_token_url', __( 'Use a complete HTTP or HTTPS destination.', 'clientharbor' ) );
		}
		return esc_url_raw( $output, array( 'http', 'https' ) );
	}
	return $output;
}

/**
 * Gets optional display classes without granting any access or capability.
 *
 * @since 1.0.0
 * @param int $user_id Optional. Existing account; zero selects current. Default 0.
 * @return string[] Prefixed CSS classes, or no classes for an invalid account.
 */
function clientharbor_user_classes( $user_id = 0 ) {
	if ( ! is_int( $user_id ) || 0 > $user_id ) {
		return array();
	}
	$user = get_userdata( 0 === $user_id ? get_current_user_id() : $user_id );
	if ( ! $user ) {
		return array();
	}
	$classes = array( 'clientharbor-user-' . $user->ID );
	foreach ( $user->roles as $role ) {
		$classes[] = sanitize_html_class( 'clientharbor-role-' . $role );
	}
	return $classes;
}

/**
 * Prints the finite placeholder reference with usable copy controls.
 *
 * @since 1.0.0
 */
function clientharbor_token_help() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	$labels = array(
		'{{first_name}}'   => __( 'First name', 'clientharbor' ),
		'{{last_name}}'    => __( 'Last name', 'clientharbor' ),
		'{{display_name}}' => __( 'Display name', 'clientharbor' ),
		'{{user_email}}'   => __( 'Account email', 'clientharbor' ),
		'{{user_id}}'      => __( 'Account ID', 'clientharbor' ),
		'{{site_name}}'    => __( 'Site name', 'clientharbor' ),
		'{{site_url}}'     => __( 'Site URL', 'clientharbor' ),
	);
	echo '<details class="clientharbor-token-help"><summary>' . esc_html__( 'Available placeholders', 'clientharbor' ) . '</summary><p>' . esc_html__( 'Use these in supported text, rich content and redirect fields. Unknown text placeholders stay visible. URL placeholders must resolve. CSS classes describe accounts; they do not control access.', 'clientharbor' ) . '</p><ul>';
	foreach ( $labels as $token => $label ) {
		echo '<li><code>' . esc_html( $token ) . '</code> — ' . esc_html( $label ) . ' <button type="button" class="button button-small" data-clientharbor-copy-token="' . esc_attr( $token ) . '">' . esc_html__( 'Copy', 'clientharbor' ) . '</button></li>';
	}
	echo '</ul><p role="status" aria-live="polite" class="clientharbor-token-status"></p></details>';
}

/**
 * Loads copy enhancement only on owned management pages.
 *
 * @since 1.0.0
 * @param string $hook Current admin page hook.
 */
function clientharbor_token_assets( $hook ) {
	if ( ! clientharbor_can_manage() || false === strpos( $hook, '_page_clientharbor-' ) ) {
		return;
	}
	wp_enqueue_script( 'clientharbor-tokens', CLIENTHARBOR_URL . 'assets/admin/tokens.js', array( 'wp-i18n' ), CLIENTHARBOR_VERSION, true );
	wp_set_script_translations( 'clientharbor-tokens', 'clientharbor' );
}
add_action( 'admin_enqueue_scripts', 'clientharbor_token_assets' );
