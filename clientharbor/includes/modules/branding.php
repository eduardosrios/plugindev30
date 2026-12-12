<?php
/**
 * Client identity, coherent admin appearance and shared appearance controls.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Describes the allowlisted appearance fields and their safe defaults.
 *
 * @since 1.0.0
 * @return array Field definitions: type, default and optional accepted bounds.
 */
function clientharbor_branding_fields() {
	return array(
		'enabled'            => array( 'bool', false ),
		'primary'            => array( 'color', '#1047dc' ),
		'secondary'          => array( 'color', '#173e89' ),
		'gradient'           => array( 'bool', false ),
		'background'         => array( 'color', '#f5f6f8' ),
		'surface'            => array( 'color', '#ffffff' ),
		'text'               => array( 'color', '#1d2327' ),
		'menu_background'    => array( 'color', '#1d2327' ),
		'menu_text'          => array( 'color', '#ffffff' ),
		'preset'             => array( 'enum', 'workspace', array( 'workspace', 'slate', 'contrast', 'custom' ) ),
		'font'               => array( 'enum', 'system', array( 'system', 'serif', 'monospace' ) ),
		'font_size'          => array( 'int', 14, 12, 20 ),
		'menu_width'         => array( 'int', 160, 160, 260 ),
		'separators'         => array( 'bool', true ),
		'shadow'             => array( 'bool', false ),
		'logo_admin'         => array( 'image', 0 ),
		'logo_compact'       => array( 'image', 0 ),
		'logo_editor'        => array( 'image', 0 ),
		'logo_toolbar'       => array( 'image', 0 ),
		'logo_dark'          => array( 'image', 0 ),
		'favicon'            => array( 'image', 0 ),
		'logo_width'         => array( 'int', 120, 24, 240 ),
		'agency_name'        => array( 'text', '' ),
		'agency_url'         => array( 'url', '' ),
		'plugin_label'       => array( 'text', '' ),
		'plugin_description' => array( 'text', '' ),
		'greeting'           => array( 'text', '' ),
		'footer'             => array( 'text', '' ),
		'footer_version'     => array( 'text', '' ),
		'mode'               => array( 'enum', 'light', array( 'light', 'dark', 'system', 'schedule', 'user' ) ),
		'dark_start'         => array( 'time', '19:00' ),
		'dark_end'           => array( 'time', '07:00' ),
		'audience'           => array(
			'audience',
			array(
				'all'   => true,
				'roles' => array(),
				'users' => array(),
			),
		),
	);
}

/**
 * Extracts defaults from a known field schema.
 *
 * @since 1.0.0
 * @param array $fields Field definitions.
 * @return array Default settings.
 */
function clientharbor_branding_defaults( $fields ) {
	$defaults = array();
	foreach ( $fields as $key => $definition ) {
		$defaults[ $key ] = $definition[1];
	}
	return $defaults;
}

/**
 * Validates unslashed field values while retaining unrelated existing values.
 *
 * @since 1.0.0
 * @param array $incoming Submitted known fields.
 * @param array $existing Complete previous settings.
 * @param array $fields   Allowlisted field definitions.
 * @return array|WP_Error Complete validated values, or a field error.
 */
function clientharbor_branding_validate_fields( $incoming, $existing, $fields ) {
	$result = array_merge( clientharbor_branding_defaults( $fields ), $existing );
	foreach ( $incoming as $key => $value ) {
		if ( ! isset( $fields[ $key ] ) ) {
			return new WP_Error( 'clientharbor_unknown_field', __( 'An unknown appearance setting was submitted.', 'clientharbor' ) );
		}
		$definition = $fields[ $key ];
		$valid      = true;
		switch ( $definition[0] ) {
			case 'bool':
				$valid = in_array( $value, array( true, false, 0, 1, '0', '1' ), true );
				$value = in_array( $value, array( true, 1, '1' ), true );
				break;
			case 'int':
			case 'image':
				$valid = is_int( $value ) || ( is_string( $value ) && 1 === preg_match( '/^\d+$/D', $value ) );
				if ( $valid ) {
					$value = (int) $value;
					if ( 'image' === $definition[0] ) {
						$valid = 0 === $value || ( wp_attachment_is_image( $value ) && 0 === strpos( (string) wp_get_attachment_url( $value ), home_url( '/' ) ) );
					} else {
						$valid = $value >= $definition[2] && $value <= $definition[3];
					}
				}
				break;
			case 'color':
				$valid = is_string( $value ) && 1 === preg_match( '/^#[a-fA-F0-9]{6}$/D', $value );
				if ( $valid ) {
					$value = strtolower( $value );
				}
				break;
			case 'enum':
				$valid = is_string( $value ) && in_array( $value, $definition[2], true );
				break;
			case 'time':
				$valid = is_string( $value ) && 1 === preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $value );
				break;
			case 'url':
				$valid = is_string( $value ) && ( '' === $value || ( ( false !== wp_http_validate_url( $value ) || '' !== wp_validate_redirect( $value, '' ) ) && in_array( wp_parse_url( $value, PHP_URL_SCHEME ), array( 'http', 'https' ), true ) ) );
				if ( $valid ) {
					$value = esc_url_raw( $value );
				}
				break;
			case 'audience':
				if ( is_array( $value ) ) {
					$value = clientharbor_branding_prepare_audience( $value );
					if ( is_wp_error( $value ) ) {
						return $value;
					}
				} else {
					$valid = false;
				}
				break;
			default:
				$valid = is_string( $value ) && strlen( $value ) <= 1000;
				if ( $valid ) {
					$value = sanitize_text_field( $value );
				}
		}
		if ( ! $valid ) {
			return new WP_Error( 'clientharbor_invalid_appearance', __( 'Check the appearance field value, format and allowed range.', 'clientharbor' ), array( 'field' => $key ) );
		}
		$result[ $key ] = $value;
	}
	return $result;
}

/**
 * Validates the complete shared admin appearance.
 *
 * @since 1.0.0
 * @param array $incoming Unslashed fields.
 * @param array $existing Previous settings.
 * @return array|WP_Error Validated settings or a readable validation error.
 */
function clientharbor_branding_validate( $incoming, $existing ) {
	if ( isset( $incoming['primary'] ) && '' === $incoming['primary'] ) {
		$incoming['primary'] = clientharbor_branding_fields()['primary'][1];
	}
	$presets = array(
		'workspace' => array(
			'primary'         => '#1047dc',
			'secondary'       => '#173e89',
			'background'      => '#f5f6f8',
			'surface'         => '#ffffff',
			'text'            => '#1d2327',
			'menu_background' => '#1d2327',
			'menu_text'       => '#ffffff',
		),
		'slate'     => array(
			'primary'         => '#245c62',
			'secondary'       => '#193e43',
			'background'      => '#f1f5f4',
			'surface'         => '#ffffff',
			'text'            => '#172c30',
			'menu_background' => '#193e43',
			'menu_text'       => '#ffffff',
		),
		'contrast'  => array(
			'primary'         => '#172033',
			'secondary'       => '#1047dc',
			'background'      => '#ffffff',
			'surface'         => '#ffffff',
			'text'            => '#111111',
			'menu_background' => '#111111',
			'menu_text'       => '#ffffff',
		),
	);
	if ( isset( $incoming['preset'] ) && is_string( $incoming['preset'] ) && $incoming['preset'] !== $existing['preset'] && isset( $presets[ $incoming['preset'] ] ) ) {
		$incoming = array_replace( $incoming, $presets[ $incoming['preset'] ] );
	}
	$result = clientharbor_branding_validate_fields( $incoming, $existing, clientharbor_branding_fields() );
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	if ( clientharbor_branding_contrast( $result['text'], $result['surface'] ) < 4.5 || clientharbor_branding_contrast( $result['menu_text'], $result['menu_background'] ) < 4.5 ) {
		return new WP_Error( 'clientharbor_color_contrast', __( 'Text and background colors need a contrast ratio of at least 4.5:1. Adjust the palette before saving.', 'clientharbor' ) );
	}
	if ( 'schedule' === $result['mode'] && $result['dark_start'] === $result['dark_end'] ) {
		return new WP_Error( 'clientharbor_dark_schedule', __( 'Choose different dark appearance start and end times.', 'clientharbor' ) );
	}
	return $result;
}

/**
 * Calculates relative luminance for a validated six-digit color.
 *
 * @since 1.0.0
 * @param string $color Hexadecimal color.
 * @return float Relative luminance from zero to one.
 */
function clientharbor_branding_luminance( $color ) {
	$parts = array();
	foreach ( array( 1, 3, 5 ) as $offset ) {
		$part    = hexdec( substr( $color, $offset, 2 ) ) / 255;
		$parts[] = $part <= 0.04045 ? $part / 12.92 : pow( ( $part + 0.055 ) / 1.055, 2.4 );
	}
	return 0.2126 * $parts[0] + 0.7152 * $parts[1] + 0.0722 * $parts[2];
}

/**
 * Calculates the WCAG contrast ratio for two validated colors.
 *
 * @since 1.0.0
 * @param string $first  First color.
 * @param string $second Second color.
 * @return float Contrast ratio.
 */
function clientharbor_branding_contrast( $first, $second ) {
	$a = clientharbor_branding_luminance( $first );
	$b = clientharbor_branding_luminance( $second );
	return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
}

/**
 * Returns readable black or white text for a validated background.
 *
 * @since 1.0.0
 * @param string $background Background hex color.
 * @return string Readable foreground hex color.
 */
function clientharbor_branding_foreground( $background ) {
	return clientharbor_branding_contrast( '#ffffff', $background ) >= clientharbor_branding_contrast( '#172033', $background ) ? '#ffffff' : '#172033';
}

/**
 * Tests whether owned presentation must be suppressed.
 *
 * @since 1.0.0
 * @return bool Whether host or authorized manager recovery is active.
 */
function clientharbor_branding_recovery() {
	return ( defined( 'CLIENTHARBOR_DISABLE_PRESENTATION' ) && CLIENTHARBOR_DISABLE_PRESENTATION ) || clientharbor_is_recovery();
}

/**
 * Tests the saved brand audience without granting native target capabilities.
 *
 * @since 1.0.0
 * @return bool Whether the current viewer receives custom admin presentation.
 */
function clientharbor_branding_applies() {
	$settings = clientharbor_get_settings( 'branding' );
	return ! clientharbor_branding_recovery() && $settings['enabled'] && clientharbor_can_view(
		get_current_user_id(),
		array(
			'active'   => true,
			'audience' => $settings['audience'],
		)
	);
}

/**
 * Resolves the shared saved appearance policy.
 *
 * @since 1.0.0
 * @return string Light, dark or system presentation mode.
 */
function clientharbor_branding_mode() {
	$settings = clientharbor_get_settings( 'branding' );
	$mode     = $settings['mode'];
	if ( 'schedule' === $mode ) {
		$now   = current_datetime()->format( 'H:i' );
		$start = $settings['dark_start'];
		$end   = $settings['dark_end'];
		return ( $start < $end ? ( $now >= $start && $now < $end ) : ( $now >= $start || $now < $end ) ) ? 'dark' : 'light';
	}
	if ( 'user' === $mode ) {
		$preference = get_user_meta( get_current_user_id(), 'clientharbor_appearance_mode', true );
		return in_array( $preference, array( 'light', 'dark', 'system' ), true ) ? $preference : 'light';
	}
	return $mode;
}

/**
 * Returns a local identity image URL for an intended surface.
 *
 * @since 1.0.0
 * @param string $surface Optional. Admin, compact, editor, toolbar or dark. Default admin.
 * @return string Local image URL, or empty when unset/inapplicable.
 */
function clientharbor_branding_logo( $surface = 'admin' ) {
	if ( ! in_array( $surface, array( 'admin', 'compact', 'editor', 'toolbar', 'dark' ), true ) || ! clientharbor_branding_applies() ) {
		return '';
	}
	$settings = clientharbor_get_settings( 'branding' );
	$id       = $settings[ 'logo_' . $surface ];
	if ( ! $id && 'admin' !== $surface ) {
		$id = $settings['logo_admin'];
	}
	$url = $id ? wp_get_attachment_image_url( $id, 'full' ) : false;
	return is_string( $url ) ? $url : '';
}

/**
 * Adds the scoped presentation root without changing unrelated public pages.
 *
 * @since 1.0.0
 * @param string $classes Existing admin classes.
 * @return string Admin classes with optional owned appearance markers.
 */
function clientharbor_branding_body_class( $classes ) {
	if ( clientharbor_branding_applies() ) {
		$classes .= ' clientharbor-branded clientharbor-mode-' . clientharbor_branding_mode();
	}
	return $classes;
}

/**
 * Returns current authorized brand CSS without rendering or persisting content.
 *
 * @since 1.0.0
 * @param string $format Requested CSS format.
 * @param array  $identity Empty validated asset identity.
 * @return array|WP_Error Exact CSS body or an unavailable policy error.
 */
function clientharbor_branding_asset_payload( $format, $identity ) {
	if ( 'css' !== $format || array() !== $identity || ! is_user_logged_in() || ! clientharbor_branding_applies() ) {
		return new WP_Error( 'clientharbor_branding_asset', __( 'This appearance asset is unavailable.', 'clientharbor' ) );
	}
	$settings = clientharbor_get_settings( 'branding' );
	$fonts    = array(
		'system'    => '-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif',
		'serif'     => 'Georgia,serif',
		'monospace' => 'Consolas,monospace',
	);
	$css      = 'body.clientharbor-branded{--clientharbor-primary:' . $settings['primary'] . ';--clientharbor-secondary:' . $settings['secondary'] . ';--clientharbor-on-primary:' . clientharbor_branding_foreground( $settings['primary'] ) . ';--clientharbor-canvas:' . $settings['background'] . ';--clientharbor-surface:' . $settings['surface'] . ';--clientharbor-text:' . $settings['text'] . ';--clientharbor-menu:' . $settings['menu_background'] . ';--clientharbor-menu-text:' . $settings['menu_text'] . ';--clientharbor-font:' . $fonts[ $settings['font'] ] . ';--clientharbor-font-size:' . $settings['font_size'] . 'px;--clientharbor-menu-width:' . $settings['menu_width'] . 'px;}';
	if ( $settings['gradient'] ) {
		$css .= 'body.clientharbor-branded{--clientharbor-accent:linear-gradient(120deg,' . $settings['primary'] . ',' . $settings['secondary'] . ');}';
	}
	if ( $settings['separators'] ) {
		$css .= 'body.clientharbor-branded #adminmenu li.wp-menu-separator{height:1px;background:currentColor;opacity:.25;margin:8px;}';
	}
	if ( $settings['shadow'] ) {
		$css .= 'body.clientharbor-branded #adminmenuback{box-shadow:2px 0 8px #0002;}';
	}
	$css        .= 'body.clientharbor-branded .clientharbor-identity-logo{width:' . $settings['logo_width'] . 'px;}';
	$editor_logo = clientharbor_branding_logo( 'editor' );
	if ( '' !== $editor_logo ) {
		$css .= 'body.clientharbor-branded .clientharbor-editor-identity{background-image:url(' . wp_json_encode( $editor_logo, JSON_HEX_TAG | JSON_HEX_AMP ) . ');background-size:contain;background-repeat:no-repeat;}';
	}
	return array( 'body' => $css );
}
/**
 * Enqueues scoped chrome assets and the authorized unsaved appearance editor.
 *
 * @since 1.0.0
 */
function clientharbor_branding_assets() {
	if ( clientharbor_branding_applies() ) {
		wp_enqueue_style( 'clientharbor-branding', CLIENTHARBOR_URL . 'assets/branding/branding.css', array(), CLIENTHARBOR_VERSION );
		clientharbor_enqueue_asset( 'clientharbor-branding-values', 'branding', 'css', array(), array( 'clientharbor-branding' ) );
		clientharbor_asset_data( 'appearance-policy', clientharbor_branding_mode_config() );
		clientharbor_asset_data(
			'appearance',
			array(
				'mode'        => clientharbor_branding_mode(),
				'logo'        => clientharbor_branding_logo(),
				'darkLogo'    => clientharbor_branding_logo( 'dark' ),
				'compactLogo' => clientharbor_branding_logo( 'compact' ),
				'editorLogo'  => clientharbor_branding_logo( 'editor' ),
			)
		);
		wp_enqueue_script( 'clientharbor-branding-mode', CLIENTHARBOR_URL . 'assets/branding/mode.js', array( 'clientharbor-config' ), CLIENTHARBOR_VERSION, true );
	}
	$screen = get_current_screen();
	if ( clientharbor_can_manage() && $screen && ( false !== strpos( $screen->id, '_page_clientharbor-branding' ) || false !== strpos( $screen->id, '_page_clientharbor-advanced' ) ) ) {
		wp_enqueue_media();
		wp_enqueue_style( 'clientharbor-branding-editor', CLIENTHARBOR_URL . 'assets/branding/editor.css', array(), CLIENTHARBOR_VERSION );
		wp_enqueue_script( 'clientharbor-branding-editor', CLIENTHARBOR_URL . 'assets/branding/editor.js', array( 'media-views', 'wp-i18n' ), CLIENTHARBOR_VERSION, true );
		wp_set_script_translations( 'clientharbor-branding-editor', 'clientharbor' );
	}
}

/**
 * Shows the feature-owned branding and login settings within the shared shell.
 *
 * @since 1.0.0
 */
function clientharbor_branding_render() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	require CLIENTHARBOR_PATH . 'admin/views/branding.php';
}

/**
 * Replaces the greeting only for intended clients and a saved nonempty label.
 *
 * @since 1.0.0
 * @param WP_Admin_Bar $bar The core toolbar.
 */
function clientharbor_branding_greeting( $bar ) {
	if ( ! clientharbor_branding_applies() ) {
		return;
	}
	$settings = clientharbor_get_settings( 'branding' );
	$node     = $bar->get_node( 'my-account' );
	if ( $node && '' !== $settings['greeting'] ) {
		$node->title = esc_html( $settings['greeting'] ) . ' ' . get_avatar( get_current_user_id(), 26 );
		$bar->add_node( (array) $node );
	}
}

/**
 * Applies a saved plain-text admin footer without removing mandatory notices.
 *
 * @since 1.0.0
 * @param string $text Existing footer.
 * @return string Existing or escaped agency footer.
 */
function clientharbor_branding_footer( $text ) {
	$settings = clientharbor_get_settings( 'branding' );
	return clientharbor_branding_applies() && '' !== $settings['footer'] ? esc_html( $settings['footer'] ) : $text;
}

/**
 * Applies the separate displayed footer metadata label.
 *
 * @since 1.0.0
 * @param string $text Existing displayed version metadata.
 * @return string Existing or escaped replacement text.
 */
function clientharbor_branding_version( $text ) {
	$settings = clientharbor_get_settings( 'branding' );
	return clientharbor_branding_applies() && '' !== $settings['footer_version'] ? esc_html( $settings['footer_version'] ) : $text;
}

/**
 * Supplies a selected local favicon only on the changed admin surface.
 *
 * @since 1.0.0
 */
function clientharbor_branding_favicon() {
	if ( ! clientharbor_branding_applies() ) {
		return;
	}
	$settings = clientharbor_get_settings( 'branding' );
	$url      = $settings['favicon'] ? wp_get_attachment_image_url( $settings['favicon'], 'full' ) : false;
	if ( is_string( $url ) ) {
		echo '<link rel="icon" href="' . esc_url( $url ) . '">';
	}
}

/**
 * Changes only this product's displayed plugin metadata, never source files.
 *
 * @since 1.0.0
 * @param array $plugins Existing plugin metadata.
 * @return array Display metadata with optional agency values.
 */
function clientharbor_branding_plugin_metadata( $plugins ) {
	if ( ! clientharbor_branding_applies() ) {
		return $plugins;
	}
	$key      = plugin_basename( CLIENTHARBOR_FILE );
	$settings = clientharbor_get_settings( 'branding' );
	if ( isset( $plugins[ $key ] ) ) {
		foreach ( array(
			'Name'        => 'plugin_label',
			'Description' => 'plugin_description',
			'Author'      => 'agency_name',
			'AuthorURI'   => 'agency_url',
		) as $property => $field ) {
			if ( '' !== $settings[ $field ] ) {
				$plugins[ $key ][ $property ] = esc_html( $settings[ $field ] );
			}
		}
	}
	return $plugins;
}

/**
 * Registers the signed own-account appearance preference action.
 *
 * @since 1.0.0
 * @param WP_Admin_Bar $bar Existing toolbar instance.
 */
function clientharbor_branding_mode_menu( $bar ) {
	$settings = clientharbor_get_settings( 'branding' );
	if ( ! clientharbor_branding_applies() || 'user' !== $settings['mode'] ) {
		return;
	}
	$bar->add_node(
		array(
			'id'    => 'clientharbor-appearance',
			'title' => esc_html__( 'Appearance', 'clientharbor' ),
			'href'  => false,
		)
	);
	foreach ( array(
		'light'  => __( 'Light', 'clientharbor' ),
		'dark'   => __( 'Dark', 'clientharbor' ),
		'system' => __( 'System', 'clientharbor' ),
	) as $mode => $label ) {
		$url = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'clientharbor_appearance',
					'mode'   => $mode,
				),
				admin_url( 'admin-post.php' )
			),
			'clientharbor_appearance'
		);
		$bar->add_node(
			array(
				'id'     => 'clientharbor-appearance-' . $mode,
				'parent' => 'clientharbor-appearance',
				'title'  => esc_html( $label ),
				'href'   => $url,
			)
		);
	}
}

/**
 * Saves only the authenticated account's own manual appearance preference.
 *
 * @since 1.0.0
 */
function clientharbor_branding_save_mode() {
	if ( ! current_user_can( 'read' ) ) {
		wp_die( esc_html__( 'You cannot change this appearance preference.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'clientharbor_appearance' );
	$mode = isset( $_GET['mode'] ) && is_string( $_GET['mode'] ) ? sanitize_key( wp_unslash( $_GET['mode'] ) ) : '';
	if ( ! in_array( $mode, array( 'light', 'dark', 'system' ), true ) ) {
		wp_die( esc_html__( 'Choose Light, Dark or System.', 'clientharbor' ) );
	}
	update_user_meta( get_current_user_id(), 'clientharbor_appearance_mode', $mode );
	wp_safe_redirect( admin_url() );
	exit;
}

clientharbor_register_settings_module( 'branding', clientharbor_branding_defaults( clientharbor_branding_fields() ), 'clientharbor_branding_validate' );
add_filter( 'admin_body_class', 'clientharbor_branding_body_class' );
add_action( 'admin_enqueue_scripts', 'clientharbor_branding_assets' );
add_action( 'clientharbor_render_branding', 'clientharbor_branding_render' );
add_action( 'admin_bar_menu', 'clientharbor_branding_greeting', 80 );
add_action( 'admin_bar_menu', 'clientharbor_branding_mode_menu', 100 );
add_action( 'admin_post_clientharbor_appearance', 'clientharbor_branding_save_mode' );
add_filter( 'admin_footer_text', 'clientharbor_branding_footer' );
add_filter( 'update_footer', 'clientharbor_branding_version', 20 );
add_filter( 'all_plugins', 'clientharbor_branding_plugin_metadata' );
add_action( 'admin_head', 'clientharbor_branding_favicon' );
/**
 * Normalizes only the documented browser audience representation before validation.
 *
 * @since 1.0.0
 * @param array $audience Unslashed role/user controls.
 * @return array|WP_Error Typed shared audience or an invalid representation error.
 */
function clientharbor_branding_prepare_audience( $audience ) {
	if ( ! isset( $audience['all'] ) || ! in_array( $audience['all'], array( true, false, 0, 1, '0', '1' ), true ) ) {
		return new WP_Error( 'clientharbor_appearance_audience', __( 'Choose an explicit audience.', 'clientharbor' ) );
	}
	$roles = $audience['roles'] ?? array();
	$users = $audience['users'] ?? array();
	if ( ! is_array( $roles ) || ! is_array( $users ) ) {
		return new WP_Error( 'clientharbor_appearance_audience_shape', __( 'Choose roles and users from the audience controls.', 'clientharbor' ) );
	}
	$typed_users = array();
	foreach ( $users as $id ) {
		if ( '' === $id ) {
			continue;
		}
		if ( ! ( is_int( $id ) || ( is_string( $id ) && ctype_digit( $id ) ) ) ) {
			return new WP_Error( 'clientharbor_appearance_user', __( 'Choose an existing user account.', 'clientharbor' ) );
		}
		$typed_users[] = (int) $id;
	}
	foreach ( $roles as $role ) {
		if ( ! is_string( $role ) ) {
			return new WP_Error( 'clientharbor_role_shape', __( 'Choose valid existing roles.', 'clientharbor' ) );
		}
	}
	$roles = array_values( array_filter( $roles, 'strlen' ) );
	return clientharbor_validate_audience(
		array(
			'all'   => in_array( $audience['all'], array( true, 1, '1' ), true ),
			'roles' => $roles,
			'users' => $typed_users,
		)
	);
}

/**
 * Renders an explicit All/roles/users audience with shared matching semantics.
 *
 * @since 1.0.0
 * @param string $name  Input name prefix.
 * @param string $id    Unique control prefix.
 * @param array  $value Typed saved audience.
 */
function clientharbor_branding_audience_control( $name, $id, $value ) {
	echo '<fieldset><legend class="screen-reader-text">' . esc_html__( 'Audience', 'clientharbor' ) . '</legend><label><input type="hidden" name="' . esc_attr( $name . '[all]' ) . '" value="0"><input type="checkbox" name="' . esc_attr( $name . '[all]' ) . '" value="1" ' . checked( $value['all'], true, false ) . '> ' . esc_html__( 'All authenticated users', 'clientharbor' ) . '</label><p><label for="' . esc_attr( $id . '-roles' ) . '">' . esc_html__( 'Selected roles', 'clientharbor' ) . '</label><input type="hidden" name="' . esc_attr( $name . '[roles][]' ) . '" value=""><select multiple size="5" id="' . esc_attr( $id . '-roles' ) . '" name="' . esc_attr( $name . '[roles][]' ) . '">';
	foreach ( wp_roles()->roles as $role => $details ) {
		echo '<option value="' . esc_attr( $role ) . '" ' . selected( in_array( $role, $value['roles'], true ), true, false ) . '>' . esc_html( translate_user_role( $details['name'] ) ) . '</option>';
	}
	echo '</select></p><p><label for="' . esc_attr( $id . '-users' ) . '">' . esc_html__( 'Selected users', 'clientharbor' ) . '</label><input type="hidden" name="' . esc_attr( $name . '[users][]' ) . '" value=""><select multiple size="5" id="' . esc_attr( $id . '-users' ) . '" name="' . esc_attr( $name . '[users][]' ) . '">';
	foreach ( get_users(
		array(
			'fields'  => array( 'ID', 'display_name', 'user_login' ),
			'orderby' => 'display_name',
		)
	) as $user ) {
		echo '<option value="' . esc_attr( $user->ID ) . '" ' . selected( in_array( (int) $user->ID, $value['users'], true ), true, false ) . '>' . esc_html( $user->display_name . ' (' . $user->user_login . ')' ) . '</option>';
	}
	echo '</select></p><p class="description">' . esc_html__( 'When All authenticated users is off, any selected role matches. If roles and users are both selected, both lists must match. An empty constrained audience matches nobody.', 'clientharbor' ) . '</p></fieldset>';
}

/**
 * Renders a connected, typed appearance control in its actual module form.
 *
 * @since 1.0.0
 * @param string $key        Allowlisted field key.
 * @param array  $definition Field definition.
 * @param mixed  $value      Typed saved value.
 * @param string $label      Already localized customer label.
 * @param string $module     Optional. Settings module. Default branding.
 */
function clientharbor_branding_control( $key, $definition, $value, $label, $module = 'branding' ) {
	$id   = 'clientharbor-' . $module . '-' . $key;
	$name = 'clientharbor_settings[' . $key . ']';
	echo '<div class="clientharbor-brand-field">';
	if ( in_array( $definition[0], array( 'image', 'audience' ), true ) ) {
		echo '<span id="' . esc_attr( $id . '-label' ) . '">' . esc_html( $label ) . '</span>';
	} else {
		echo '<label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
	}
	echo '<div>';
	if ( 'bool' === $definition[0] ) {
		echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( $value, true, false ) . '>';
	} elseif ( 'audience' === $definition[0] ) {
		clientharbor_branding_audience_control( $name, $id, $value );
	} elseif ( 'image' === $definition[0] ) {
		$url = $value ? wp_get_attachment_image_url( $value, 'thumbnail' ) : false;
		echo '<input type="hidden" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" data-clientharbor-image><img class="clientharbor-media-thumbnail" alt="" ' . ( is_string( $url ) ? 'src="' . esc_url( $url ) . '"' : 'hidden' ) . '><button type="button" class="button" aria-describedby="' . esc_attr( $id . '-label' ) . '" data-clientharbor-media="' . esc_attr( $id ) . '">' . esc_html__( 'Choose Image', 'clientharbor' ) . '</button> <button type="button" class="button" data-clientharbor-remove-media="' . esc_attr( $id ) . '">' . esc_html__( 'Remove Image', 'clientharbor' ) . '</button>';
	} elseif ( 'enum' === $definition[0] ) {
		$labels = array(
			'workspace' => __( 'Workspace', 'clientharbor' ),
			'slate'     => __( 'Slate', 'clientharbor' ),
			'contrast'  => __( 'High Contrast', 'clientharbor' ),
			'custom'    => __( 'Custom', 'clientharbor' ),
			'system'    => __( 'System', 'clientharbor' ),
			'serif'     => __( 'Serif', 'clientharbor' ),
			'monospace' => __( 'Monospace', 'clientharbor' ),
			'light'     => __( 'Light', 'clientharbor' ),
			'dark'      => __( 'Dark', 'clientharbor' ),
			'schedule'  => __( 'Scheduled', 'clientharbor' ),
			'user'      => __( 'User choice', 'clientharbor' ),
			'centered'  => __( 'Centered', 'clientharbor' ),
			'split'     => __( 'Split', 'clientharbor' ),
			'login'     => __( 'Login page', 'clientharbor' ),
			'home'      => __( 'Site home', 'clientharbor' ),
		);
		echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
		foreach ( $definition[2] as $choice ) {
			echo '<option value="' . esc_attr( $choice ) . '" ' . selected( $value, $choice, false ) . '>' . esc_html( $labels[ $choice ] ?? $choice ) . '</option>';
		}
		echo '</select>';
	} else {
		$types = array(
			'int'   => 'number',
			'color' => 'color',
			'time'  => 'time',
			'url'   => 'url',
			'text'  => 'text',
		);
		$type  = $types[ $definition[0] ] ?? 'text';
		echo '<input id="' . esc_attr( $id ) . '" type="' . esc_attr( $type ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"';
		if ( 'int' === $definition[0] ) {
			echo ' min="' . esc_attr( $definition[2] ) . '" max="' . esc_attr( $definition[3] ) . '" step="1"';
		}
		echo '>';
	}
	echo '</div></div>';
}

/**
 * Renders one customer-focused appearance group.
 *
 * @since 1.0.0
 * @param string $title    Localized group heading.
 * @param array  $labels   Allowlisted key to localized label map.
 * @param string $module   Branding or login module.
 * @param array  $settings Complete typed settings.
 */
function clientharbor_branding_group( $title, $labels, $module, $settings ) {
	$fields = 'login' === $module ? clientharbor_login_fields() : clientharbor_branding_fields();
	echo '<fieldset class="clientharbor-brand-group"><legend>' . esc_html( $title ) . '</legend>';
	foreach ( $labels as $key => $label ) {
		clientharbor_branding_control( $key, $fields[ $key ], $settings[ $key ], $label, $module );
	}
	echo '</fieldset>';
}

/**
 * Provides a small site-clock baseline for exact scheduled appearance boundaries.
 *
 * @since 1.0.0
 * @return array Shared policy and site-time schedule baseline.
 */
function clientharbor_branding_mode_config() {
	$settings = clientharbor_get_settings( 'branding' );
	$now      = current_datetime();
	return array(
		'policy'      => $settings['mode'],
		'start'       => $settings['dark_start'],
		'end'         => $settings['dark_end'],
		'siteSeconds' => (int) $now->format( 'H' ) * HOUR_IN_SECONDS + (int) $now->format( 'i' ) * MINUTE_IN_SECONDS + (int) $now->format( 's' ),
		'epoch'       => time(),
	);
}

clientharbor_register_asset_provider( 'branding', 'clientharbor_branding_asset_payload' );
