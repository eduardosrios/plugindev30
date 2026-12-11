<?php
/**
 * Literal, domain-specific client label substitutions on selected admin screens.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Defines inactive text substitution settings.
 *
 * @since 1.0.0
 * @return array Safe text defaults.
 */
function clientharbor_text_defaults() {
	return array(
		'enabled'         => false,
		'audience'        => array(
			'all'   => false,
			'roles' => array(),
			'users' => array(),
		),
		'except_managers' => true,
		'rules'           => array(),
	);
}

/**
 * Identifies a bounded native or owned admin surface.
 *
 * @since 1.0.0
 * @return string Surface key, or an empty string for other/public/login screens.
 */
function clientharbor_text_surface() {
	if ( ! is_admin() || ! function_exists( 'get_current_screen' ) ) {
		return '';
	}
	$screen = get_current_screen();
	if ( ! $screen ) {
		return '';
	}
	if ( str_contains( $screen->id, 'clientharbor' ) ) {
		return 'clientharbor';
	}
	if ( in_array( $screen->id, array( 'profile', 'user-edit', 'plugins' ), true ) ) {
		return 'plugins' === $screen->id ? 'plugins' : 'profile';
	}
	return in_array( $screen->post_type, array( 'post', 'page' ), true ) && in_array( $screen->base, array( 'post', 'edit' ), true ) ? ( 'post' === $screen->post_type ? 'posts' : 'pages' ) : '';
}

/**
 * Validates literal source strings without collapsing quotes or spaces.
 *
 * @since 1.0.0
 * @param array $incoming Submitted settings.
 * @param array $existing Saved settings.
 * @return array|WP_Error Complete validated substitutions or an error.
 */
function clientharbor_text_validate( $incoming, $existing ) {
	$defaults = clientharbor_text_defaults();
	if ( array_diff( array_keys( $incoming ), array_keys( $defaults ) ) ) {
		return new WP_Error( 'clientharbor_text_field', __( 'An unsupported text setting was submitted.', 'clientharbor' ) );
	}
	$result = array_replace( $defaults, $existing, $incoming );
	foreach ( array( 'enabled', 'except_managers' ) as $key ) {
		$result[ $key ] = clientharbor_navigation_boolean( $result[ $key ] );
		if ( is_wp_error( $result[ $key ] ) ) {
			return $result[ $key ];
		}
	}
	$result['audience'] = clientharbor_navigation_audience( $result['audience'] );
	if ( is_wp_error( $result['audience'] ) || ! is_array( $result['rules'] ) || 40 < count( $result['rules'] ) ) {
		return new WP_Error( 'clientharbor_text_rules', __( 'Choose an audience and no more than forty text replacements.', 'clientharbor' ) );
	}
	$rules = array();
	foreach ( $result['rules'] as $rule ) {
		if ( '' === $rule ) {
			continue; }
		$base = array(
			'source'      => '',
			'replacement' => '',
			'domain'      => 'default',
			'surface'     => 'posts',
			'context'     => '',
		);
		if ( ! is_array( $rule ) || array_diff( array_keys( $rule ), array_keys( $base ) ) ) {
			return new WP_Error( 'clientharbor_text_rule', __( 'A text replacement is invalid.', 'clientharbor' ) );
		}
		$rule = array_replace( $base, $rule );
		foreach ( $rule as $value ) {
			if ( ! is_string( $value ) || 1000 < strlen( $value ) || preg_match( '/[\x00-\x08\x0b\x0c\x0e-\x1f]/', $value ) || wp_strip_all_tags( $value ) !== trim( $value ) ) {
				return new WP_Error( 'clientharbor_text_value', __( 'Use short plain-text labels without markup or control characters.', 'clientharbor' ) );
			}
		}
		if ( '' === $rule['source'] && '' === $rule['replacement'] ) {
			continue;
		}
		if ( '' === $rule['source'] || ! preg_match( '/^[a-zA-Z0-9_-]+$/D', $rule['domain'] ) || ! in_array( $rule['surface'], array( 'posts', 'pages', 'profile', 'plugins', 'clientharbor' ), true ) || preg_match( '/copyright|licen[cs]e|\bGPL\b|trademark|terms of|privacy policy/i', $rule['source'] ) ) {
			return new WP_Error( 'clientharbor_text_scope', __( 'Choose a specific admin label, domain and surface. Legal and license text cannot be replaced.', 'clientharbor' ) );
		}
		preg_match_all( '/%(?:\d+\$)?[+-]?(?:\d+)?(?:\.\d+)?[bcdeEfFgGosuxX]/', $rule['source'], $source_tokens );
		preg_match_all( '/%(?:\d+\$)?[+-]?(?:\d+)?(?:\.\d+)?[bcdeEfFgGosuxX]/', $rule['replacement'], $replacement_tokens );
		if ( $source_tokens[0] !== $replacement_tokens[0] ) {
			return new WP_Error( 'clientharbor_text_tokens', __( 'Keep the original format placeholders unchanged in the replacement.', 'clientharbor' ) );
		}
		$rules[] = $rule;
	}
	$result['rules'] = $rules;
	return $result;
}

/**
 * Applies one exact original/domain/context/surface label substitution.
 *
 * @since 1.0.0
 * @param string $translation Existing translated output.
 * @param string $text Original source string.
 * @param string $domain Actual translation domain.
 * @param string $context Optional. Actual translation context. Default empty.
 * @return string Unchanged output or a plain-text configured label.
 */
function clientharbor_text_replace( $translation, $text, $domain, $context = '' ) {
	static $running = false;
	if ( $running || ! is_admin() ) {
		return $translation;
	}
	$running = true;
	try {
		$settings = clientharbor_get_settings( 'text' );
		$surface  = clientharbor_text_surface();
		if ( ! $settings['enabled'] || '' === $surface || clientharbor_is_recovery() || ( $settings['except_managers'] && clientharbor_can_manage() ) || ! clientharbor_can_view(
			get_current_user_id(),
			array(
				'active'   => true,
				'audience' => $settings['audience'],
			)
		) ) {
			return $translation;
		}
		foreach ( $settings['rules'] as $rule ) {
			if ( $text === $rule['source'] && $domain === $rule['domain'] && $surface === $rule['surface'] && $context === $rule['context'] ) {
				return $rule['replacement'];
			}
		}
		return $translation;
	} finally {
		$running = false;
	}
}
add_filter( 'gettext', 'clientharbor_text_replace', 30, 3 );

/**
 * Adapts context-bearing translations to the same exact replacement policy.
 *
 * @since 1.0.0
 * @param string $translation Existing translated output.
 * @param string $text Original source string.
 * @param string $context Actual translation context.
 * @param string $domain Actual translation domain.
 * @return string Unchanged or configured output.
 */
function clientharbor_text_replace_context( $translation, $text, $context, $domain ) {
	return clientharbor_text_replace( $translation, $text, $domain, $context );
}
add_filter( 'gettext_with_context', 'clientharbor_text_replace_context', 30, 4 );

/**
 * Shows explicit admin-label replacement controls in Advanced.
 *
 * @since 1.0.0
 */
function clientharbor_text_render() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	$values = clientharbor_get_form_values( 'text' );
	echo '<section class="clientharbor-panel"><h2>' . esc_html__( 'Admin Text', 'clientharbor' ) . '</h2><p>' . esc_html__( 'Replace exact plain-text labels on a chosen admin screen and translation domain. Quotes and spaces are preserved. Public, login and legal text is unchanged.', 'clientharbor' ) . '</p>';
	clientharbor_settings_form_start( 'text', 'advanced' );
	clientharbor_navigation_checkbox( 'enabled', $values['enabled'], __( 'Enable scoped admin text replacements', 'clientharbor' ) );
	clientharbor_navigation_checkbox( 'except_managers', $values['except_managers'], __( 'Keep original labels for agency managers', 'clientharbor' ) );
	clientharbor_navigation_audience_fields( 'audience', $values['audience'] );
	echo '<input type="hidden" name="clientharbor_settings[rules][]" value=""><div class="clientharbor-repeat" data-clientharbor-kind="text">';
	foreach ( $values['rules'] as $index => $rule ) {
		clientharbor_navigation_text_row( $index, $rule );
	}
	echo '</div><button type="button" class="button" data-clientharbor-add="text">' . esc_html__( 'Add Text Replacement', 'clientharbor' ) . '</button><template id="clientharbor-template-text">';
	clientharbor_navigation_text_row(
		'__index__',
		array(
			'source'      => '',
			'replacement' => '',
			'domain'      => 'default',
			'surface'     => 'posts',
			'context'     => '',
		)
	);
	echo '</template>';
	clientharbor_settings_form_end();
	echo '</section>';
}
add_action( 'clientharbor_render_advanced_display-editing', 'clientharbor_text_render', 30 );
clientharbor_register_settings_module( 'text', clientharbor_text_defaults(), 'clientharbor_text_validate' );
