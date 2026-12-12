<?php
/**
 * Native WordPress login presentation without replacing authentication.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Describes the separate login appearance fields.
 *
 * @since 1.0.0
 * @return array Field definitions and safe defaults.
 */
function clientharbor_login_fields() {
	return array(
		'enabled'          => array( 'bool', false ),
		'logo'             => array( 'image', 0 ),
		'logo_url'         => array( 'url', '' ),
		'logo_title'       => array( 'text', '' ),
		'logo_width'       => array( 'int', 160, 24, 320 ),
		'logo_height'      => array( 'int', 64, 24, 160 ),
		'background_image' => array( 'image', 0 ),
		'background'       => array( 'color', '#f3f5f8' ),
		'overlay'          => array( 'color', '#172033' ),
		'overlay_opacity'  => array( 'int', 0, 0, 90 ),
		'primary'          => array( 'color', '#1047dc' ),
		'surface'          => array( 'color', '#ffffff' ),
		'text'             => array( 'color', '#172033' ),
		'border_color'     => array( 'color', '#8290a5' ),
		'form_width'       => array( 'int', 400, 320, 480 ),
		'form_padding'     => array( 'int', 32, 16, 40 ),
		'field_spacing'    => array( 'int', 20, 12, 32 ),
		'radius'           => array( 'int', 4, 0, 4 ),
		'border_width'     => array( 'int', 1, 0, 3 ),
		'shadow'           => array( 'bool', true ),
		'font'             => array( 'enum', 'system', array( 'system', 'serif', 'monospace' ) ),
		'font_size'        => array( 'int', 16, 14, 20 ),
		'button_height'    => array( 'int', 44, 44, 60 ),
		'heading'          => array( 'text', '' ),
		'introduction'     => array( 'text', '' ),
		'footer'           => array( 'text', '' ),
		'show_back'        => array( 'bool', true ),
		'show_privacy'     => array( 'bool', true ),
		'show_language'    => array( 'bool', true ),
		'layout'           => array( 'enum', 'centered', array( 'centered', 'split' ) ),
		'split_title'      => array( 'text', '' ),
		'split_text'       => array( 'text', '' ),
	);
}

/**
 * Validates login presentation without changing authentication data.
 *
 * @since 1.0.0
 * @param array $incoming Unslashed fields.
 * @param array $existing Previous complete settings.
 * @return array|WP_Error Validated settings or a readable error.
 */
function clientharbor_login_validate( $incoming, $existing ) {
	$result = clientharbor_branding_validate_fields( $incoming, $existing, clientharbor_login_fields() );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	if ( clientharbor_branding_contrast( $result['text'], $result['surface'] ) < 4.5 || clientharbor_branding_contrast( $result['border_color'], $result['surface'] ) < 3 ) {
		return new WP_Error( 'clientharbor_login_contrast', __( 'Choose readable form text and an input border with enough contrast against the form background.', 'clientharbor' ) );
	}
	return $result;
}

/**
 * Tests the whole login presentation switch and recovery policy.
 *
 * @since 1.0.0
 * @return bool Whether login presentation may run.
 */
function clientharbor_login_applies() {
	$settings = clientharbor_get_settings( 'login' );
	return $settings['enabled'] && ! clientharbor_branding_recovery();
}

/**
 * Returns enabled native-login CSS under the current recovery policy.
 *
 * @since 1.0.0
 * @param string $format Requested CSS format.
 * @param array  $identity Empty validated asset identity.
 * @return array|WP_Error Exact public login CSS or an unavailable policy error.
 */
function clientharbor_login_asset_payload( $format, $identity ) {
	if ( 'css' !== $format || array() !== $identity || ! clientharbor_login_applies() ) {
		return new WP_Error( 'clientharbor_login_asset', __( 'This login appearance asset is unavailable.', 'clientharbor' ) );
	}
	$settings = clientharbor_get_settings( 'login' );
	$fonts    = array(
		'system'    => '-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif',
		'serif'     => 'Georgia,serif',
		'monospace' => 'Consolas,monospace',
	);
	$css      = 'body.login.clientharbor-login{--clientharbor-login-bg:' . $settings['background'] . ';--clientharbor-login-surface:' . $settings['surface'] . ';--clientharbor-login-text:' . $settings['text'] . ';--clientharbor-login-primary:' . $settings['primary'] . ';--clientharbor-login-button-text:' . clientharbor_branding_foreground( $settings['primary'] ) . ';--clientharbor-login-border:' . $settings['border_color'] . ';--clientharbor-login-width:' . $settings['form_width'] . 'px;--clientharbor-login-padding:' . $settings['form_padding'] . 'px;--clientharbor-login-space:' . $settings['field_spacing'] . 'px;--clientharbor-login-radius:' . $settings['radius'] . 'px;--clientharbor-login-border-width:' . $settings['border_width'] . 'px;--clientharbor-login-font:' . $fonts[ $settings['font'] ] . ';--clientharbor-login-size:' . $settings['font_size'] . 'px;--clientharbor-login-button-height:' . $settings['button_height'] . 'px;}';
	$image    = $settings['background_image'] ? wp_get_attachment_image_url( $settings['background_image'], 'full' ) : false;
	if ( is_string( $image ) ) {
		$css .= 'body.login.clientharbor-login{background-image:linear-gradient(' . $settings['overlay'] . str_pad( dechex( (int) round( $settings['overlay_opacity'] * 2.55 ) ), 2, '0', STR_PAD_LEFT ) . ',' . $settings['overlay'] . str_pad( dechex( (int) round( $settings['overlay_opacity'] * 2.55 ) ), 2, '0', STR_PAD_LEFT ) . '),url(' . wp_json_encode( $image, JSON_HEX_TAG | JSON_HEX_AMP ) . ');}';
	}
	$logo = $settings['logo'] ? wp_get_attachment_image_url( $settings['logo'], 'full' ) : false;
	if ( is_string( $logo ) ) {
		$css .= 'body.login.clientharbor-login #login h1 a{background-image:url(' . wp_json_encode( $logo, JSON_HEX_TAG | JSON_HEX_AMP ) . ');background-size:contain;width:min(100%,' . $settings['logo_width'] . 'px);height:' . $settings['logo_height'] . 'px;}';
	}
	if ( ! $settings['shadow'] ) {
		$css .= 'body.login.clientharbor-login #login form{box-shadow:none;}';
	}
	if ( ! $settings['show_back'] ) {
		$css .= 'body.login.clientharbor-login #backtoblog{display:none;}';
	}
	if ( ! $settings['show_privacy'] ) {
		$css .= 'body.login.clientharbor-login .privacy-policy-page-link{display:none;}';
	}
	return array( 'body' => $css );
}
/**
 * Enqueues only assets for enabled native login and recovery pages.
 *
 * @since 1.0.0
 */
function clientharbor_login_assets() {
	if ( ! clientharbor_login_applies() ) {
		return;
	}
	wp_enqueue_style( 'clientharbor-login', CLIENTHARBOR_URL . 'assets/login/login.css', array(), CLIENTHARBOR_VERSION );
	clientharbor_enqueue_asset( 'clientharbor-login-values', 'login', 'css', array(), array( 'clientharbor-login' ) );
	clientharbor_asset_data( 'appearance-policy', clientharbor_branding_mode_config() );
	clientharbor_asset_data( 'appearance', array( 'mode' => clientharbor_branding_mode() ) );
	wp_enqueue_script( 'clientharbor-login-mode', CLIENTHARBOR_URL . 'assets/branding/mode.js', array( 'clientharbor-config' ), CLIENTHARBOR_VERSION, true );
}

/**
 * Adds presentation markers while preserving core login classes.
 *
 * @since 1.0.0
 * @param array $classes Native login body classes.
 * @return array Existing classes plus owned presentation markers.
 */
function clientharbor_login_body_class( $classes ) {
	if ( clientharbor_login_applies() ) {
		$settings  = clientharbor_get_settings( 'login' );
		$classes[] = 'clientharbor-login';
		$classes[] = 'clientharbor-login-' . $settings['layout'];
		$classes[] = 'clientharbor-mode-' . clientharbor_branding_mode();
	}
	return $classes;
}

/**
 * Applies the optional logo destination without altering authentication URLs.
 *
 * @since 1.0.0
 * @param string $url Native logo link.
 * @return string Saved safe identity link or native destination.
 */
function clientharbor_login_logo_url( $url ) {
	$settings = clientharbor_get_settings( 'login' );
	return clientharbor_login_applies() && '' !== $settings['logo_url'] ? $settings['logo_url'] : $url;
}

/**
 * Applies the separate accessible login identity title.
 *
 * @since 1.0.0
 * @param string $text Existing logo title.
 * @return string Saved plain text or native title.
 */
function clientharbor_login_logo_title( $text ) {
	$settings = clientharbor_get_settings( 'login' );
	return clientharbor_login_applies() && '' !== $settings['logo_title'] ? $settings['logo_title'] : $text;
}

/**
 * Prepends saved guidance while preserving every native error and message.
 *
 * @since 1.0.0
 * @param string $message Existing core/extension login message.
 * @return string Escaped owned guidance followed by the unchanged message.
 */
function clientharbor_login_message( $message ) {
	if ( ! clientharbor_login_applies() ) {
		return $message;
	}
	$settings = clientharbor_get_settings( 'login' );
	$intro    = '';
	if ( '' !== $settings['heading'] ) {
		$intro .= '<h2 class="clientharbor-login-heading">' . esc_html( $settings['heading'] ) . '</h2>';
	}
	if ( '' !== $settings['introduction'] ) {
		$intro .= '<p class="clientharbor-login-introduction">' . esc_html( $settings['introduction'] ) . '</p>';
	}
	return $intro . $message;
}

/**
 * Applies only the saved optional language-selector presentation choice.
 *
 * @since 1.0.0
 * @param bool $display Existing core language-selector decision.
 * @return bool Existing decision or explicitly hidden selector.
 */
function clientharbor_login_language( $display ) {
	$settings = clientharbor_get_settings( 'login' );
	return clientharbor_login_applies() && ! $settings['show_language'] ? false : $display;
}

/**
 * Adds plain footer and split-panel content after native login output.
 *
 * @since 1.0.0
 */
function clientharbor_login_footer() {
	if ( ! clientharbor_login_applies() ) {
		return;
	}
	$settings = clientharbor_get_settings( 'login' );
	if ( '' !== $settings['footer'] ) {
		echo '<p class="clientharbor-login-footer">' . esc_html( $settings['footer'] ) . '</p>';
	}
	if ( 'split' === $settings['layout'] ) {
		echo '<aside class="clientharbor-login-aside">';
		if ( '' !== $settings['split_title'] ) {
			echo '<h2>' . esc_html( $settings['split_title'] ) . '</h2>';
		}
		if ( '' !== $settings['split_text'] ) {
			echo '<p>' . esc_html( $settings['split_text'] ) . '</p>';
		}
		echo '</aside>';
	}
}

clientharbor_register_settings_module( 'login', clientharbor_branding_defaults( clientharbor_login_fields() ), 'clientharbor_login_validate' );
add_action( 'login_enqueue_scripts', 'clientharbor_login_assets' );
add_filter( 'login_body_class', 'clientharbor_login_body_class' );
add_filter( 'login_headerurl', 'clientharbor_login_logo_url' );
add_filter( 'login_headertext', 'clientharbor_login_logo_title' );
add_filter( 'login_message', 'clientharbor_login_message' );
add_filter( 'login_display_language_dropdown', 'clientharbor_login_language' );
add_action( 'login_footer', 'clientharbor_login_footer' );

clientharbor_register_asset_provider( 'login', 'clientharbor_login_asset_payload' );
