<?php
/**
 * Optional original-source Elementor adapter and private render document.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Detects an initialized supported Elementor installation.
 *
 * @since 1.0.0
 * @return bool Whether the public frontend and document APIs are available.
 */
function clientharbor_elementor_available() {
	return defined( 'ELEMENTOR_VERSION' ) && version_compare( ELEMENTOR_VERSION, '4.4.3', '>=' ) && did_action( 'elementor/init' ) && class_exists( '\Elementor\Plugin' );
}

/**
 * Adds support to the owned type without replacing other Elementor selections.
 *
 * @since 1.0.0
 */
function clientharbor_elementor_post_type() {
	add_post_type_support( 'clientharbor_layout', 'elementor' );
}
add_action( 'init', 'clientharbor_elementor_post_type', 30 );

/**
 * Validates the complete selected free Elementor element tree.
 *
 * @since 1.0.0
 * @param array  $elements Structured original Elementor elements.
 * @param int    $depth Optional. Current element depth. Default 0.
 * @param int    $count Optional. Shared element count. Default 0.
 * @param string $parent_type Optional. Actual parent element type. Default empty.
 * @param array  $seen Optional. Shared visited element IDs. Default empty.
 * @return true|WP_Error True or a supported-content error.
 */
function clientharbor_elementor_validate_elements( $elements, $depth = 0, &$count = 0, $parent_type = '', &$seen = array() ) {
	if ( 20 < $depth || ! is_array( $elements ) ) {
		return new WP_Error( 'clientharbor_elementor_structure', __( 'Use a supported Elementor layout within 20 nested levels.', 'clientharbor' ) );
	}
	$widgets = array( 'heading', 'text-editor', 'image', 'button', 'shortcode' );
	foreach ( $elements as $element ) {
		++$count;
		if ( 500 < $count || ! is_array( $element ) || ! isset( $element['id'], $element['elType'], $element['settings'], $element['elements'] ) || ! is_string( $element['id'] ) || ! preg_match( '/^[a-zA-Z0-9_-]{1,64}$/D', $element['id'] ) || ! is_array( $element['settings'] ) || ! is_array( $element['elements'] ) || ! in_array( $element['elType'], array( 'container', 'section', 'column', 'widget' ), true ) ) {
			return new WP_Error( 'clientharbor_elementor_element', __( 'This Elementor layout contains an invalid element or exceeds 500 elements.', 'clientharbor' ) );
		}
		if ( array_diff( array_keys( $element ), array( 'id', 'elType', 'settings', 'elements', 'widgetType', 'isInner', 'isLocked', 'interactions' ) ) || isset( $seen[ $element['id'] ] ) || ( isset( $element['isInner'] ) && ! is_bool( $element['isInner'] ) ) || ( isset( $element['isLocked'] ) && ! is_bool( $element['isLocked'] ) ) || ( isset( $element['interactions'] ) && array() !== $element['interactions'] ) || ( 'column' === $element['elType'] && 'section' !== $parent_type ) || ( 'section' === $parent_type && 'column' !== $element['elType'] ) ) {
			return new WP_Error( 'clientharbor_elementor_tree', __( 'Keep unique element IDs and the original container, section and column structure.', 'clientharbor' ) );
		}
		$seen[ $element['id'] ] = true;
		if ( 'widget' === $element['elType'] ) {
			if ( ! isset( $element['widgetType'] ) || ! in_array( $element['widgetType'], $widgets, true ) ) {
				return new WP_Error( 'clientharbor_elementor_widget', __( 'Use Heading, Text Editor, Image, Button or the ClientHarbor support Shortcode in this private layout.', 'clientharbor' ) );
			}
			$types = \Elementor\Plugin::instance()->widgets_manager->get_widget_types();
			$type  = isset( $types[ $element['widgetType'] ] ) ? $types[ $element['widgetType'] ] : null;
		} else {
			$type = \Elementor\Plugin::instance()->elements_manager->get_element_types( $element['elType'] );
		}
		if ( ! $type ) {
			return new WP_Error( 'clientharbor_elementor_missing_element', __( 'A saved Elementor element is unavailable. Restore Elementor before editing this source.', 'clientharbor' ) );
		}
		foreach ( $element['settings'] as $key => $value ) {
			$control = $type->get_controls( $key );
			if ( ! is_array( $control ) && '__globals__' !== $key ) {
				return new WP_Error( 'clientharbor_elementor_setting', __( 'This Elementor element contains an unsupported setting.', 'clientharbor' ) );
			}
			$valid = '__globals__' === $key ? true : clientharbor_elementor_control_value( $control, $value );
			if ( is_wp_error( $valid ) ) {
				return $valid;
			}
			$valid = clientharbor_elementor_validate_setting( $key, $value );
			if ( is_wp_error( $valid ) ) {
				return $valid;
			}
		}
		if ( 'widget' === $element['elType'] && array() !== $element['elements'] ) {
			return new WP_Error( 'clientharbor_elementor_children', __( 'Place child elements inside an Elementor container or column.', 'clientharbor' ) );
		}
		if ( isset( $element['settings']['header_size'] ) && ! in_array( $element['settings']['header_size'], array( 'h2', 'h3', 'h4', 'h5', 'h6' ), true ) ) {
			return new WP_Error( 'clientharbor_elementor_heading', __( 'Use section heading levels 2 through 6 in this layout.', 'clientharbor' ) );
		}
		if ( isset( $element['settings']['image']['url'] ) && ( ! is_string( $element['settings']['image']['url'] ) || ! clientharbor_editor_url_allowed( $element['settings']['image']['url'], true ) ) ) {
			return new WP_Error( 'clientharbor_elementor_image', __( 'Choose this layout\'s image from the local Media Library.', 'clientharbor' ) );
		}
		if ( isset( $element['widgetType'] ) && 'shortcode' === $element['widgetType'] && ( ! isset( $element['settings']['shortcode'] ) || ! is_string( $element['settings']['shortcode'] ) || ! clientharbor_editor_support_shortcode( $element['settings']['shortcode'] ) ) ) {
			return new WP_Error( 'clientharbor_elementor_shortcode', __( 'Use only [clientharbor_support_form] without attributes in this layout.', 'clientharbor' ) );
		}
		$valid = clientharbor_elementor_validate_elements( $element['elements'], $depth + 1, $count, $element['elType'], $seen );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
	}
	return true;
}

/**
 * Validates a native builder setting without executing authored code.
 *
 * @since 1.0.0
 * @param string $key Native control or nested field name.
 * @param mixed  $value Saved control value.
 * @param int    $depth Optional. Current nesting depth. Default 0.
 * @return true|WP_Error True or a policy error.
 */
function clientharbor_elementor_validate_setting( $key, $value, $depth = 0 ) {
	$empty_code = in_array( $key, array( '__dynamic__', 'custom_css', 'custom_attributes', '_attributes' ), true ) && in_array( $value, array( '', array(), null ), true );
	if ( $empty_code ) {
		return true;
	}
	if ( 12 < $depth || in_array( $key, array( '__dynamic__', 'custom_css', 'custom_attributes', '_attributes', 'html', 'javascript', 'template_id' ), true ) || is_object( $value ) ) {
		return new WP_Error( 'clientharbor_elementor_code', __( 'Dynamic templates and executable custom content are not supported in this layout.', 'clientharbor' ) );
	}
	if ( ( str_contains( $key, 'background_video' ) || str_contains( $key, 'background_slideshow' ) ) && ! in_array( $value, array( '', array(), null, false ), true ) ) {
		return new WP_Error( 'clientharbor_elementor_background_provider', __( 'Use local images, colors and gradients for this layout\'s background.', 'clientharbor' ) );
	}
	if ( str_ends_with( $key, '_background' ) && in_array( $value, array( 'video', 'slideshow' ), true ) ) {
		return new WP_Error( 'clientharbor_elementor_background_type', __( 'Choose a classic or gradient background for this private layout.', 'clientharbor' ) );
	}
	if ( 'unit' === $key && ( ! is_string( $value ) || ! in_array( $value, array( '', 'px', '%', 'em', 'rem', 'vw', 'vh', 'vmin', 'vmax', 'deg', 's', 'ms', 'custom' ), true ) ) ) {
		return new WP_Error( 'clientharbor_elementor_unit', __( 'Choose a supported size unit.', 'clientharbor' ) );
	}
	if ( in_array( $key, array( 'size', 'top', 'right', 'bottom', 'left' ), true ) && is_string( $value ) && ! clientharbor_editor_style_value( $value ) ) {
		return new WP_Error( 'clientharbor_elementor_style_value', __( 'Use a size value without extra CSS declarations.', 'clientharbor' ) );
	}
	if ( is_array( $value ) && ( 'image' === $key || str_ends_with( $key, '_image' ) ) && isset( $value['url'] ) && '' !== $value['url'] && ( ! is_string( $value['url'] ) || ! clientharbor_editor_url_allowed( $value['url'], true ) ) ) {
		return new WP_Error( 'clientharbor_elementor_local_media', __( 'Choose background and content images from this site\'s Media Library.', 'clientharbor' ) );
	}
	if ( is_array( $value ) ) {
		foreach ( $value as $child_key => $child ) {
			$valid = clientharbor_elementor_validate_setting( (string) $child_key, $child, $depth + 1 );
			if ( is_wp_error( $valid ) ) {
				return $valid;
			}
		}
		return true;
	}
	if ( is_string( $value ) && in_array( $key, array( 'editor', 'title' ), true ) && preg_match( '/\[[a-zA-Z_][^\]]*\]/', $value ) ) {
		return new WP_Error( 'clientharbor_elementor_text_shortcode', __( 'Use the dedicated Shortcode widget for the ClientHarbor support form. Other shortcodes are not supported.', 'clientharbor' ) );
	}
	if ( is_string( $value ) ) {
		if ( 100000 < strlen( $value ) || wp_kses_post( $value ) !== $value || preg_match( '/<(?:script|style|iframe|form|input|object|embed)\b|(?:javascript|data)\s*:/i', $value ) ) {
			return new WP_Error( 'clientharbor_elementor_markup', __( 'Use safe rich text and supported Elementor controls for this layout.', 'clientharbor' ) );
		}
		if ( in_array( $key, array( 'url', 'href', 'src' ), true ) && ! clientharbor_editor_url_allowed( $value ) ) {
			return new WP_Error( 'clientharbor_elementor_url', __( 'Use a valid local or explicit web link destination.', 'clientharbor' ) );
		}
		return true;
	}
	return is_null( $value ) || is_bool( $value ) || is_int( $value ) || is_float( $value ) ? true : new WP_Error( 'clientharbor_elementor_value', __( 'A builder control has an invalid value.', 'clientharbor' ) );
}

/**
 * Rejects unsupported builder source before any vendor document write.
 *
 * @since 1.0.0
 * @param array                         $data Original builder elements/settings.
 * @param \Elementor\Core\Base\Document $document Current builder document.
 * @return array Unchanged supported document data with private status.
 * @throws Exception When the manager or selected source policy is invalid.
 */
function clientharbor_elementor_before_save( $data, $document ) {
	$post = $document->get_main_post();
	if ( 'clientharbor_layout' !== $post->post_type ) {
		return $data;
	}
	if ( ! clientharbor_can_manage() || ! current_user_can( 'edit_post', $post->ID ) ) {
		throw new Exception( esc_html__( 'You cannot edit this private layout.', 'clientharbor' ) );
	}
	$record = clientharbor_get_record( $post->ID );
	if ( is_wp_error( $record ) || 'elementor' !== $record['content_mode'] ) {
		throw new Exception( esc_html__( 'Choose Elementor as this layout’s content editor before editing its source.', 'clientharbor' ) );
	}
	if ( isset( $data['elements'] ) ) {
		$valid = clientharbor_elementor_validate_elements( $data['elements'] );
		if ( is_wp_error( $valid ) ) {
			throw new Exception( esc_html( $valid->get_error_message() ) );
		}
	}
	if ( isset( $data['settings'] ) ) {
		if ( ! is_array( $data['settings'] ) ) {
			throw new Exception( esc_html__( 'The layout settings are invalid.', 'clientharbor' ) );
		}
		$valid = clientharbor_elementor_document_settings( $post->ID, $data['settings'] );
		if ( is_wp_error( $valid ) ) {
			throw new Exception( esc_html( $valid->get_error_message() ) );
		}
		$data['settings']['post_status'] = 'private';
	}
	return $data;
}
add_filter( 'elementor/document/save/data', 'clientharbor_elementor_before_save', 10, 2 );

/**
 * Validates original builder source when an owned record is saved or rendered.
 *
 * @since 1.0.0
 * @param int $record_id Authorized record identity.
 * @return array|WP_Error Original structured elements or a source error.
 */
function clientharbor_elementor_source( $record_id ) {
	if ( ! clientharbor_elementor_available() ) {
		return new WP_Error( 'clientharbor_elementor_unavailable', __( 'This layout uses Elementor. Ask your site administrator to enable Elementor to display it again.', 'clientharbor' ) );
	}
	$source = get_post_meta( $record_id, '_elementor_data', true );
	if ( '' === $source ) {
		$settings = clientharbor_elementor_document_settings( $record_id );
		return is_wp_error( $settings ) ? $settings : array();
	}
	if ( ! is_string( $source ) || 1000000 < strlen( $source ) ) {
		return new WP_Error( 'clientharbor_elementor_size', __( 'This Elementor source is invalid or larger than 1 MB.', 'clientharbor' ) );
	}
	$data = json_decode( $source, true );
	if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $data ) ) {
		return new WP_Error( 'clientharbor_elementor_json', __( 'The saved Elementor source could not be read. Reopen the original editor to repair it.', 'clientharbor' ) );
	}
	$valid = clientharbor_elementor_validate_elements( $data );
	if ( is_wp_error( $valid ) ) {
		return $valid;
	}
	$settings = clientharbor_elementor_document_settings( $record_id );
	return is_wp_error( $settings ) ? $settings : $data;
}

/**
 * Builds a protected original-source render or manager preview URL.
 *
 * @since 1.0.0
 * @param int  $record_id Source record ID.
 * @param bool $preview Optional. Request manager preview. Default false.
 * @return string Private render document URL.
 */
function clientharbor_elementor_document_url( $record_id, $preview = false ) {
	$args = array( 'clientharbor_document' => $record_id );
	if ( $preview ) {
		$args['clientharbor_preview']       = 1;
		$args['clientharbor_preview_nonce'] = wp_create_nonce( 'clientharbor_preview_' . $record_id );
	}
	return add_query_arg( $args, home_url( '/' ) );
}

/**
 * Routes the real Elementor editor preview into the private owned document.
 *
 * @since 1.0.0
 * @param string                        $url Original preview URL.
 * @param \Elementor\Core\Base\Document $document Original source document.
 * @return string Authorized private preview URL or original URL.
 */
function clientharbor_elementor_preview_url( $url, $document ) {
	$post = $document->get_main_post();
	if ( 'clientharbor_layout' !== $post->post_type || ! clientharbor_can_manage() ) {
		return $url;
	}
	return add_query_arg( 'elementor-preview', $post->ID, clientharbor_elementor_document_url( $post->ID, true ) );
}
add_filter( 'elementor/document/urls/preview', 'clientharbor_elementor_preview_url', 10, 2 );

/**
 * Registers only the owned document route parameters.
 *
 * @since 1.0.0
 * @param string[] $vars Existing public query variable names.
 * @return string[] Query variable names including the private route.
 */
function clientharbor_elementor_query_vars( $vars ) {
	return array_merge( $vars, array( 'clientharbor_document', 'clientharbor_preview', 'clientharbor_preview_nonce', 'elementor-preview' ) );
}
add_filter( 'query_vars', 'clientharbor_elementor_query_vars' );

/**
 * Repeats the containing module switch before a direct builder presentation.
 *
 * Manager nonce previews remain a private source-inspection workflow.
 *
 * @since 1.0.0
 * @param array $record Authorized typed page or dashboard record.
 * @return bool Whether the containing presentation module is enabled.
 */
function clientharbor_elementor_presentation_enabled( $record ) {
	if ( 'page' === $record['kind'] ) {
		return true === clientharbor_get_settings( 'pages' )['enabled'];
	}
	return 'dashboard' === $record['kind'] && clientharbor_dashboard_enabled();
}

/**
 * Authorizes the private render document before any source reaches HTML.
 *
 * @since 1.0.0
 */
function clientharbor_elementor_prepare_document() {
	$id = get_query_var( 'clientharbor_document', '' );
	if ( '' === $id ) {
		return;
	}
	if ( ! is_scalar( $id ) || ! ctype_digit( (string) $id ) || 1 > (int) $id ) {
		wp_die( esc_html__( 'The requested layout is unavailable.', 'clientharbor' ), '', array( 'response' => 404 ) );
	}
	$id      = (int) $id;
	$preview = '1' === (string) get_query_var( 'clientharbor_preview', '' );
	$nonce   = get_query_var( 'clientharbor_preview_nonce', '' );
	if ( $preview && ( ! clientharbor_can_manage() || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'clientharbor_preview_' . $id ) ) ) {
		wp_die( esc_html__( 'You cannot preview this layout.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	$record = clientharbor_get_record( $id, $preview ? 'manage' : 'render' );
	if ( is_wp_error( $record ) || 'elementor' !== $record['content_mode'] || ! clientharbor_elementor_available() || clientharbor_is_recovery() || ( ! $preview && ! clientharbor_elementor_presentation_enabled( $record ) ) ) {
		wp_die( esc_html__( 'This layout is unavailable for your account.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	$source = clientharbor_elementor_source( $id );
	if ( is_wp_error( $source ) ) {
		wp_die( esc_html( $source->get_error_message() ), '', array( 'response' => 422 ) );
	}
	$editor                                     = $preview && (string) get_query_var( 'elementor-preview', '' ) === (string) $id;
	$GLOBALS['clientharbor_elementor_document'] = array(
		'record'  => $record,
		'editor'  => $editor,
		'preview' => $preview,
	);
	remove_action( 'template_redirect', 'redirect_canonical' );
}
add_action( 'template_redirect', 'clientharbor_elementor_prepare_document', -20 );

/**
 * Provides the actual builder content in the already authorized document.
 *
 * @since 1.0.0
 * @param array $record Authorized original source record.
 * @param bool  $editor Whether this is the real builder editor iframe.
 * @return string|WP_Error Builder-rendered safe HTML or an integration error.
 */
function clientharbor_elementor_document_result( $record, $editor ) {
	static $cache = array();
	$preview      = $editor || ( isset( $GLOBALS['clientharbor_elementor_document'] ) && $GLOBALS['clientharbor_elementor_document']['record']['id'] === $record['id'] && $GLOBALS['clientharbor_elementor_document']['preview'] );
	if ( $preview && ! clientharbor_can_manage() ) {
		return new WP_Error( 'clientharbor_elementor_preview_access', __( 'You cannot preview this private layout.', 'clientharbor' ) );
	}
	$record = clientharbor_get_record( $record['id'], $preview ? 'manage' : 'render' );
	if ( is_wp_error( $record ) || 'elementor' !== $record['content_mode'] || ! clientharbor_elementor_available() || clientharbor_is_recovery() || ( ! $preview && ! clientharbor_elementor_presentation_enabled( $record ) ) ) {
		return new WP_Error( 'clientharbor_elementor_content_access', __( 'This layout is unavailable for your account.', 'clientharbor' ) );
	}
	$source = clientharbor_elementor_source( $record['id'] );
	if ( is_wp_error( $source ) ) {
		return $source;
	}
	$key = get_current_user_id() . ':' . $record['id'] . ':' . (int) $editor . ':' . (int) $preview;
	if ( array_key_exists( $key, $cache ) ) {
		return $cache[ $key ];
	}
	$previous_context = clientharbor_support_context( $record['id'] );
	$previous_preview = clientharbor_support_preview( $editor || ( isset( $GLOBALS['clientharbor_elementor_document'] ) && $GLOBALS['clientharbor_elementor_document']['preview'] ) );
	try {
		if ( $editor ) {
			$cache[ $key ] = \Elementor\Plugin::instance()->preview->builder_wrapper( '' );
			return $cache[ $key ];
		}
		// The public display API must keep a different host ID to avoid its recursion guard.
		$content = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display( $record['id'], true );
		if ( '' === trim( $content ) ) {
			return new WP_Error( 'clientharbor_elementor_empty', __( 'The Elementor layout is empty. Reopen its original editor, add content and save it.', 'clientharbor' ) );
		}
		$cache[ $key ] = $content;
		return $cache[ $key ];
	} finally {
		clientharbor_support_preview( $previous_preview );
		clientharbor_support_context( $previous_context );
	}
}

/**
 * Emits a complete authenticated frontend-style builder document.
 *
 * @since 1.0.0
 */
function clientharbor_elementor_render_document() {
	if ( ! isset( $GLOBALS['clientharbor_elementor_document'] ) ) {
		return;
	}
	$state   = $GLOBALS['clientharbor_elementor_document'];
	$content = clientharbor_elementor_document_result( $state['record'], $state['editor'] );
	if ( is_wp_error( $content ) ) {
		wp_die( esc_html( $content->get_error_message() ), '', array( 'response' => 422 ) );
	}
	status_header( 200 );
	nocache_headers();
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'Referrer-Policy: same-origin' );
	header( 'X-Robots-Tag: noindex, nofollow, noarchive' );
	show_admin_bar( false );
	wp_enqueue_style( 'clientharbor-editor', CLIENTHARBOR_URL . 'assets/admin/editor.css', array(), CLIENTHARBOR_VERSION );
	wp_enqueue_script( 'clientharbor-editor', CLIENTHARBOR_URL . 'assets/admin/editor.js', array(), CLIENTHARBOR_VERSION, true );
	?><!doctype html>
	<html <?php language_attributes(); ?>>
	<head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?php echo esc_html( $state['record']['title'] ); ?></title><?php wp_head(); ?></head>
	<body <?php body_class( 'clientharbor-document' ); ?> data-clientharbor-document="<?php echo esc_attr( $state['record']['id'] ); ?>">
	<?php echo wp_kses( clientharbor_elementor_document_content( $state['record'], $state['editor'] ), clientharbor_workspace_allowed_html() ); ?>
	<?php wp_footer(); ?>
	</body></html>
	<?php
	exit;
}
add_action( 'template_redirect', 'clientharbor_elementor_render_document', 100 );

/**
 * Avoids loading an active theme stylesheet inside the owned document.
 *
 * @since 1.0.0
 */
function clientharbor_elementor_document_styles() {
	if ( ! isset( $GLOBALS['clientharbor_elementor_document'] ) ) {
		return;
	}
	$theme_root = get_theme_root_uri();
	foreach ( wp_styles()->queue as $handle ) {
		$style = wp_styles()->registered[ $handle ];
		if ( is_string( $style->src ) && str_starts_with( $style->src, $theme_root . '/' ) ) {
			wp_dequeue_style( $handle );
		}
	}
}
add_action( 'wp_enqueue_scripts', 'clientharbor_elementor_document_styles', PHP_INT_MAX );

/**
 * Keeps unselected remote font requests out of the owned document and editor.
 *
 * @since 1.0.0
 * @param bool $should_print Existing font policy.
 * @return bool Existing policy or disabled remote fonts on owned surfaces.
 */
function clientharbor_elementor_google_fonts( $should_print ) {
	$screen = is_admin() ? get_current_screen() : null;
	return isset( $GLOBALS['clientharbor_elementor_document'] ) || ( $screen && 'clientharbor_layout' === $screen->post_type ) ? false : $should_print;
}
add_filter( 'elementor/frontend/print_google_fonts', 'clientharbor_elementor_google_fonts' );

/**
 * Embeds the separately audience-protected builder document in its admin host.
 *
 * @since 1.0.0
 * @param string|WP_Error $output Previous renderer result.
 * @param array           $record Authorized typed record.
 * @param string          $context Render context, or preview for managers.
 * @return string|WP_Error Scoped iframe HTML or safe unavailable state.
 */
function clientharbor_elementor_render_content( $output, $record, $context ) {
	if ( 'elementor' !== $record['content_mode'] || is_wp_error( $output ) ) {
		return $output;
	}
	$source = clientharbor_elementor_source( $record['id'] );
	if ( is_wp_error( $source ) ) {
		return $source;
	}
	return '<iframe class="clientharbor-builder-frame" data-clientharbor-frame="' . esc_attr( $record['id'] ) . '" src="' . esc_url( clientharbor_elementor_document_url( $record['id'], 'preview' === $context ) ) . '" title="' . esc_attr( $record['title'] ) . '"></iframe>';
}
add_filter( 'clientharbor_render_content', 'clientharbor_elementor_render_content', 20, 3 );
/**
 * Gives only an authorized real builder preview its native private post query.
 *
 * @since 1.0.0
 * @param WP_Query $query Current WordPress query.
 */
function clientharbor_elementor_preview_query( $query ) {
	if ( ! $query->is_main_query() || ! clientharbor_can_manage() ) {
		return;
	}
	$id    = $query->get( 'clientharbor_document' );
	$nonce = $query->get( 'clientharbor_preview_nonce' );
	if ( ! is_scalar( $id ) || ! ctype_digit( (string) $id ) || '1' !== (string) $query->get( 'clientharbor_preview' ) || (string) $id !== (string) $query->get( 'elementor-preview' ) || ! is_string( $nonce ) || ! wp_verify_nonce( $nonce, 'clientharbor_preview_' . $id ) ) {
		return;
	}
	$record = clientharbor_get_record( (int) $id );
	if ( is_wp_error( $record ) || 'elementor' !== $record['content_mode'] ) {
		return;
	}
	$query->set( 'post_type', 'clientharbor_layout' );
	$query->set( 'p', (int) $id );
	$query->set( 'post_status', 'private' );
	$query->set( 'page_id', 0 );
	$query->set( 'name', '' );
}
add_action( 'pre_get_posts', 'clientharbor_elementor_preview_query', 20 );
/**
 * Gets only supported original per-document settings, never arbitrary vendor meta.
 *
 * @since 1.0.0
 * @param int        $record_id Authorized existing source record.
 * @param array|null $proposed Optional. Proposed settings; null reads saved settings. Default null.
 * @return array|WP_Error Supported original settings, or a policy error.
 */
function clientharbor_elementor_document_settings( $record_id, $proposed = null ) {
	if ( ! clientharbor_elementor_available() ) {
		return new WP_Error( 'clientharbor_elementor_unavailable', __( 'Enable Elementor before validating original document settings.', 'clientharbor' ) );
	}
	$document = 0 < $record_id ? \Elementor\Plugin::instance()->documents->get( $record_id ) : null;
	if ( 0 < $record_id && ! $document ) {
		return new WP_Error( 'clientharbor_elementor_document', __( 'The original Elementor document is unavailable.', 'clientharbor' ) );
	}
	$settings = null === $proposed ? get_post_meta( $record_id, '_elementor_page_settings', true ) : $proposed;
	if ( '' === $settings ) {
		$settings = array();
	}
	if ( ! is_array( $settings ) ) {
		return new WP_Error( 'clientharbor_elementor_document_settings', __( 'The original Elementor page settings are invalid.', 'clientharbor' ) );
	}
	$controls = $document ? $document->get_controls() : clientharbor_elementor_portable_controls();
	foreach ( $settings as $key => $value ) {
		$control = $document ? $document->get_controls( $key ) : ( $controls[ $key ] ?? null );
		if ( ! is_array( $control ) || in_array( $key, array( 'page_template', 'custom_css' ), true ) ) {
			return new WP_Error( 'clientharbor_elementor_document_control', __( 'This document contains an unsupported page setting.', 'clientharbor' ) );
		}
		if ( 'template' === $key && 'default' !== $value ) {
			return new WP_Error( 'clientharbor_elementor_template', __( 'Use the default document template for a private admin layout.', 'clientharbor' ) );
		}
		$valid = clientharbor_elementor_control_value( $control, $value );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
		$valid = clientharbor_elementor_validate_setting( $key, $value );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
	}
	return $settings;
}

/**
 * Gets the original builder edit link without assuming a document exists.
 *
 * @since 1.0.0
 * @param int $record_id Manager-authorized existing source record.
 * @return string Actual builder edit URL or an empty unavailable result.
 */
function clientharbor_elementor_edit_url( $record_id ) {
	if ( ! clientharbor_can_manage() || ! clientharbor_elementor_available() ) {
		return '';
	}
	$record = clientharbor_get_record( $record_id );
	if ( is_wp_error( $record ) || 'elementor' !== $record['content_mode'] ) {
		return '';
	}
	$document = \Elementor\Plugin::instance()->documents->get( $record_id );
	return $document ? $document->get_edit_url() : '';
}

/**
 * Exports a finite versioned original-source builder payload for managers.
 *
 * @since 1.0.0
 * @param int $record_id Existing owned Elementor source.
 * @return array|WP_Error Validated source and settings, or a source/access error.
 */
function clientharbor_elementor_export_source( $record_id ) {
	$record = clientharbor_get_record( $record_id );
	if ( is_wp_error( $record ) || 'elementor' !== $record['content_mode'] ) {
		return new WP_Error( 'clientharbor_elementor_export', __( 'Choose an owned Elementor layout to export.', 'clientharbor' ) );
	}
	$elements = clientharbor_elementor_source( $record_id );
	if ( is_wp_error( $elements ) ) {
		return $elements;
	}
	$settings = clientharbor_elementor_document_settings( $record_id );
	return is_wp_error( $settings ) ? $settings : array(
		'version'  => 1,
		'builder'  => 'elementor',
		'elements' => $elements,
		'settings' => $settings,
	);
}

/**
 * Validates a versioned source payload before any import or reuse writes.
 *
 * @since 1.0.0
 * @param array $payload Original builder payload.
 * @param int   $record_id Optional. Existing target document; zero preflights new source. Default 0.
 * @return array|WP_Error Unchanged supported payload, or a validation error.
 */
function clientharbor_elementor_validate_source_payload( $payload, $record_id = 0 ) {
	if ( ! clientharbor_elementor_available() || ! is_array( $payload ) || array_diff( array_keys( $payload ), array( 'version', 'builder', 'elements', 'settings' ) ) || ! isset( $payload['version'], $payload['builder'], $payload['elements'], $payload['settings'] ) || 1 !== $payload['version'] || 'elementor' !== $payload['builder'] || ! is_array( $payload['elements'] ) || ! is_array( $payload['settings'] ) || 1000000 < strlen( (string) wp_json_encode( $payload ) ) ) {
		return new WP_Error( 'clientharbor_elementor_payload', __( 'Use a supported version 1 Elementor source payload with Elementor enabled.', 'clientharbor' ) );
	}
	$valid = clientharbor_elementor_validate_elements( $payload['elements'] );
	if ( is_wp_error( $valid ) ) {
		return $valid;
	}
	$valid = clientharbor_elementor_document_settings( $record_id, $payload['settings'] );
	return is_wp_error( $valid ) ? $valid : $payload;
}

/**
 * Applies validated original source through the builder's public save lifecycle.
 *
 * @since 1.0.0
 * @param int   $record_id Existing owned target record with Elementor mode.
 * @param array $payload Versioned original source and page settings.
 * @return true|WP_Error True after saving/regenerating CSS, or a useful error.
 */
function clientharbor_elementor_import_source( $record_id, $payload ) {
	$record = clientharbor_get_record( $record_id );
	if ( is_wp_error( $record ) || 'elementor' !== $record['content_mode'] || ! current_user_can( 'edit_post', $record_id ) ) {
		return new WP_Error( 'clientharbor_elementor_import', __( 'Choose an owned editable Elementor layout as the target.', 'clientharbor' ) );
	}
	$payload = clientharbor_elementor_validate_source_payload( $payload, $record_id );
	if ( is_wp_error( $payload ) ) {
		return $payload;
	}
	$original = clientharbor_elementor_export_source( $record_id );
	if ( is_wp_error( $original ) ) {
		return $original;
	}
	$snapshot = clientharbor_elementor_snapshot_source( $record_id );
	if ( is_wp_error( $snapshot ) ) {
		return $snapshot;
	}
	$document                           = \Elementor\Plugin::instance()->documents->get( $record_id );
	$payload['settings']['post_status'] = 'private';
	$payload['settings']['post_title']  = $record['title'];
	$failure                            = null;
	try {
		$document->set_is_built_with_elementor( true );
		if ( $document->save(
			array(
				'elements' => $payload['elements'],
				'settings' => $payload['settings'],
			)
		) ) {
			\Elementor\Core\Files\CSS\Post::create( $record_id )->update();
		} else {
			$failure = __( 'Elementor could not save this document.', 'clientharbor' );
		}
	} catch ( Throwable $error ) {
		$failure = $error->getMessage();
	}
	if ( null !== $failure ) {
		$document->set_is_saving( false );
		$after    = clientharbor_elementor_snapshot_source( $record_id );
		$restored = is_wp_error( $after ) ? $after : clientharbor_elementor_restore_source( $record_id, $snapshot, $after['fingerprint'] );
		if ( is_wp_error( $restored ) ) {
			return new WP_Error(
				'clientharbor_elementor_rollback',
				__( 'The builder save failed and its original source could not be fully restored. Review this layout before continuing.', 'clientharbor' ),
				array(
					'cause'    => $failure,
					'rollback' => $restored->get_error_code(),
				)
			);
		}
		return new WP_Error( 'clientharbor_elementor_save', __( 'The builder save failed. Its original source and settings were restored.', 'clientharbor' ), array( 'cause' => $failure ) );
	}
	return true;
}
/**
 * Lists pinned free document controls for targetless no-write import preflight.
 *
 * This uses the selected PageBase body controls and the registered Background
 * group fields; it creates no document, metadata, generated CSS or preview post.
 * A real target repeats validation against its actual registered controls.
 *
 * @since 1.0.0
 * @return array Allowed control names mapped to true.
 */
function clientharbor_elementor_portable_controls() {
	$controls   = array(
		'post_title'  => array( 'type' => 'text' ),
		'post_status' => array( 'type' => 'select' ),
		'hide_title'  => array( 'type' => 'switcher' ),
		'template'    => array( 'type' => 'select' ),
		'margin'      => array( 'type' => 'dimensions' ),
		'padding'     => array( 'type' => 'dimensions' ),
	);
	$background = \Elementor\Plugin::instance()->controls_manager->get_control_groups( 'background' );
	foreach ( $background->get_fields() as $field => $control ) {
		$controls[ 'background_' . $field ] = $control;
	}
	$base = $controls;
	foreach ( array_keys( \Elementor\Plugin::instance()->breakpoints->get_active_breakpoints() ) as $breakpoint ) {
		foreach ( $base as $name => $control ) {
			$controls[ $name . '_' . $breakpoint ] = $control;
		}
	}
	return $controls;
}
/**
 * Gets actual authorized builder HTML with escaped errors for a safe echo.
 *
 * @since 1.0.0
 * @param array $record Source identity; access and original source are rechecked.
 * @param bool  $editor Whether this is the authenticated original editor preview.
 * @return string Cached builder output or an escaped unavailable message.
 */
function clientharbor_elementor_document_content( $record, $editor ) {
	$result = clientharbor_elementor_document_result( $record, $editor );
	return is_wp_error( $result ) ? '<p>' . esc_html( $result->get_error_message() ) . '</p>' : $result;
}
/**
 * Lists the finite primary builder metadata used only for private rollback.
 *
 * @since 1.0.0
 * @return string[] Original-source metadata keys, excluding derived/account data.
 */
function clientharbor_elementor_source_meta_keys() {
	return array( '_elementor_data', '_elementor_page_settings', '_elementor_edit_mode', '_elementor_version' );
}

/**
 * Captures finite original-source bytes without rendering or requiring valid JSON.
 *
 * This private internal snapshot is not an export payload. It can fingerprint a
 * failed partial write; restoration separately validates the original snapshot.
 *
 * @since 1.0.0
 * @param int $record_id Existing manager-authorized owned layout.
 * @return array|WP_Error Finite source snapshot, or an identity/access error.
 */
function clientharbor_elementor_snapshot_source( $record_id ) {
	$record = clientharbor_get_record( $record_id );
	if ( is_wp_error( $record ) ) {
		return new WP_Error( 'clientharbor_elementor_snapshot', __( 'Choose an owned layout for source recovery.', 'clientharbor' ) );
	}
	$meta = array();
	foreach ( clientharbor_elementor_source_meta_keys() as $key ) {
		$meta[ $key ] = array(
			'exists' => metadata_exists( 'post', $record_id, $key ),
			'values' => get_post_meta( $record_id, $key, false ),
		);
	}
	return array(
		'id'           => $record_id,
		'content_mode' => $record['content_mode'],
		'content'      => $record['content'],
		'title'        => $record['title'],
		'meta'         => $meta,
		'revision_ids' => array_map( 'intval', array_keys( wp_get_post_revisions( $record_id, array( 'check_enabled' => false ) ) ) ),
		'fingerprint'  => hash( 'sha256', (string) wp_json_encode( array( $meta, $record['content'], $record['title'], $record['content_mode'] ) ) ),
	);
}

/**
 * Restores validated primary source only if the expected after-image still exists.
 *
 * Derived CSS/assets/caches are invalidated through the vendor's public lifecycle
 * and regenerate from restored source. No account, license or arbitrary metadata
 * is copied. Only revisions created after this snapshot are removed on failure.
 *
 * @since 1.0.0
 * @param int    $record_id Existing manager-authorized target record.
 * @param array  $snapshot Prior finite source snapshot from this adapter.
 * @param string $expected Expected current source fingerprint.
 * @return true|WP_Error True after source restoration, or a useful recovery error.
 */
function clientharbor_elementor_restore_source( $record_id, $snapshot, $expected ) {
	$current = clientharbor_elementor_snapshot_source( $record_id );
	if ( is_wp_error( $current ) || ! is_array( $snapshot ) || ! isset( $snapshot['id'], $snapshot['content_mode'], $snapshot['content'], $snapshot['title'], $snapshot['meta'], $snapshot['revision_ids'], $snapshot['fingerprint'] ) || $record_id !== $snapshot['id'] || ! is_string( $snapshot['content_mode'] ) || ! is_string( $snapshot['fingerprint'] ) || ! is_string( $snapshot['content'] ) || ! is_string( $snapshot['title'] ) || ! is_array( $snapshot['meta'] ) || ! is_array( $snapshot['revision_ids'] ) || ! is_string( $expected ) || ! hash_equals( $current['fingerprint'], $expected ) || array_keys( $snapshot['meta'] ) !== clientharbor_elementor_source_meta_keys() ) {
		return new WP_Error( 'clientharbor_elementor_recovery_conflict', __( 'The layout changed after this operation. Its newer source was preserved.', 'clientharbor' ) );
	}
	foreach ( $snapshot['meta'] as $entry ) {
		if ( ! is_array( $entry ) || ! isset( $entry['exists'], $entry['values'] ) || ! is_bool( $entry['exists'] ) || ! is_array( $entry['values'] ) || 1 < count( $entry['values'] ) || ( ! $entry['exists'] && array() !== $entry['values'] ) ) {
			return new WP_Error( 'clientharbor_elementor_recovery_shape', __( 'The original source snapshot is invalid.', 'clientharbor' ) );
		}
	}
	$data     = $snapshot['meta']['_elementor_data']['values'];
	$data     = array() === $data || '' === $data[0] ? array() : ( is_string( $data[0] ) ? json_decode( $data[0], true ) : null );
	$settings = $snapshot['meta']['_elementor_page_settings']['values'];
	$settings = array() === $settings || '' === $settings[0] ? array() : $settings[0];
	if ( array() !== $data || array() !== $settings ) {
		$valid = clientharbor_elementor_validate_source_payload(
			array(
				'version'  => 1,
				'builder'  => 'elementor',
				'elements' => $data,
				'settings' => $settings,
			),
			$record_id
		);
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
	}
	$mode    = $snapshot['meta']['_elementor_edit_mode']['values'];
	$version = $snapshot['meta']['_elementor_version']['values'];
	if ( ( array() !== $mode && ! in_array( $mode[0], array( '', 'builder' ), true ) ) || ( array() !== $version && ( ! is_string( $version[0] ) || ( '' !== $version[0] && ! preg_match( '/^\d+\.\d+(?:\.\d+)?(?:[-a-zA-Z0-9.]*)?$/D', $version[0] ) ) ) ) ) {
		return new WP_Error( 'clientharbor_elementor_recovery_metadata', __( 'The original source metadata is invalid.', 'clientharbor' ) );
	}
	try {
		$saved = clientharbor_save_record(
			array(
				'id'           => $record_id,
				'content_mode' => $snapshot['content_mode'],
				'content'      => $snapshot['content'],
				'title'        => $snapshot['title'],
			)
		);
		if ( is_wp_error( $saved ) ) {
			return $saved;
		}
		foreach ( $snapshot['meta'] as $key => $entry ) {
			delete_post_meta( $record_id, $key );
			foreach ( $entry['values'] as $value ) {
				add_post_meta( $record_id, $key, wp_slash( $value ) );
			}
		}
		foreach ( array( '_elementor_page_assets', '_elementor_element_cache', '_elementor_controls_usage' ) as $key ) {
			delete_post_meta( $record_id, $key );
		}
		if ( clientharbor_elementor_available() ) {
			\Elementor\Core\Files\CSS\Post::create( $record_id )->delete();
			\Elementor\Plugin::instance()->documents->get( $record_id, false );
		} else {
			delete_post_meta( $record_id, '_elementor_css' );
		}
		clean_post_cache( $record_id );
		foreach ( array_keys( wp_get_post_revisions( $record_id, array( 'check_enabled' => false ) ) ) as $revision_id ) {
			if ( ! in_array( (int) $revision_id, $snapshot['revision_ids'], true ) && (int) wp_get_post_parent_id( $revision_id ) === $record_id ) {
				wp_delete_post_revision( $revision_id );
			}
		}
		$restored = clientharbor_elementor_snapshot_source( $record_id );
		return ! is_wp_error( $restored ) && hash_equals( $snapshot['fingerprint'], $restored['fingerprint'] ) ? true : new WP_Error( 'clientharbor_elementor_recovery_verify', __( 'The original source restoration could not be verified.', 'clientharbor' ) );
	} catch ( Throwable $error ) {
		return new WP_Error( 'clientharbor_elementor_recovery_failed', __( 'The original source could not be fully restored.', 'clientharbor' ), array( 'cause' => $error->getMessage() ) );
	}
}
/**
 * Checks original setting types against the selected registered vendor control.
 *
 * @since 1.0.0
 * @param array $control Actual registered free control metadata.
 * @param mixed $value Original persisted setting value.
 * @return true|WP_Error True or a typed-control error before vendor rendering.
 */
function clientharbor_elementor_control_value( $control, $value ) {
	$type  = isset( $control['type'] ) ? $control['type'] : '';
	$valid = true;
	if ( in_array( $type, array( 'text', 'textarea', 'wysiwyg', 'select', 'choose', 'color', 'font', 'hidden', 'switcher', 'animation', 'hover_animation' ), true ) ) {
		$valid = is_string( $value );
	} elseif ( 'number' === $type ) {
		$valid = is_int( $value ) || is_float( $value ) || ( is_string( $value ) && ( '' === $value || is_numeric( $value ) ) );
	} elseif ( in_array( $type, array( 'url', 'media', 'slider', 'dimensions', 'box_shadow', 'icons', 'repeater', 'gallery' ), true ) ) {
		$valid = is_array( $value );
	}
	if ( ! $valid ) {
		return new WP_Error( 'clientharbor_elementor_control_type', __( 'A builder control has the wrong value type. Correct it in the original editor before saving.', 'clientharbor' ) );
	}
	if ( in_array( $type, array( 'select', 'choose' ), true ) && '' !== $value && ! empty( $control['options'] ) && ! array_key_exists( $value, $control['options'] ) ) {
		return new WP_Error( 'clientharbor_elementor_control_choice', __( 'Choose one of the original control\'s supported options.', 'clientharbor' ) );
	}
	if ( 'url' === $type && ( array_diff( array_keys( $value ), array( 'url', 'is_external', 'nofollow', 'custom_attributes' ) ) || ( isset( $value['url'] ) && ! is_string( $value['url'] ) ) ) ) {
		return new WP_Error( 'clientharbor_elementor_link_type', __( 'Use the original link control to set this destination.', 'clientharbor' ) );
	}
	if ( 'slider' === $type && array_diff( array_keys( $value ), array( 'unit', 'size', 'sizes' ) ) ) {
		return new WP_Error( 'clientharbor_elementor_slider_type', __( 'Use the original size control to set this value.', 'clientharbor' ) );
	}
	if ( 'dimensions' === $type && ( array_diff( array_keys( $value ), array( 'unit', 'top', 'right', 'bottom', 'left', 'isLinked' ) ) || ( isset( $value['isLinked'] ) && ! is_bool( $value['isLinked'] ) ) ) ) {
		return new WP_Error( 'clientharbor_elementor_dimensions_type', __( 'Use the original spacing control to set this value.', 'clientharbor' ) );
	}
	if ( isset( $control['selectors'] ) && ! in_array( $type, array( 'url', 'media', 'wysiwyg' ), true ) && ! clientharbor_elementor_css_data( $value ) ) {
		return new WP_Error( 'clientharbor_elementor_css_value', __( 'A style control contains an unsupported CSS value.', 'clientharbor' ) );
	}
	return true;
}

/**
 * Checks bounded CSS control leaves without accepting extra declarations.
 *
 * @since 1.0.0
 * @param mixed $value Original style-control data.
 * @param int   $depth Optional. Nesting depth. Default 0.
 * @return bool Whether all style values are supported plain CSS values.
 */
function clientharbor_elementor_css_data( $value, $depth = 0 ) {
	if ( 12 < $depth || is_object( $value ) ) {
		return false;
	}
	if ( is_array( $value ) ) {
		foreach ( $value as $child ) {
			if ( ! clientharbor_elementor_css_data( $child, $depth + 1 ) ) {
				return false;
			}
		}
		return true;
	}
	return ! is_string( $value ) || clientharbor_editor_style_value( $value );
}