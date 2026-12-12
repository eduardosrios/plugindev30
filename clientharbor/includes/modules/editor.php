<?php
/**
 * Private native layout validation, editor choices and rendering.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists the complete supported native block set.
 *
 * @since 1.0.0
 * @return string[] Supported registered block names.
 */
function clientharbor_editor_blocks() {
	return array( 'core/paragraph', 'core/heading', 'core/list', 'core/list-item', 'core/image', 'core/buttons', 'core/button', 'core/columns', 'core/column', 'core/group', 'core/video', 'core/shortcode' );
}

/**
 * Keeps the block inserter limited to the owned editor.
 *
 * @since 1.0.0
 * @param bool|string[]           $allowed Existing inserter policy.
 * @param WP_Block_Editor_Context $context Current editor context.
 * @return bool|string[] Owned block names or the unchanged policy.
 */
function clientharbor_editor_allowed_blocks( $allowed, $context ) {
	if ( isset( $context->post ) && 'clientharbor_layout' === $context->post->post_type ) {
		return clientharbor_editor_blocks();
	}
	return $allowed;
}
add_filter( 'allowed_block_types_all', 'clientharbor_editor_allowed_blocks', 10, 2 );

/**
 * Removes unsupported pattern and custom-code entry controls from owned editors.
 *
 * @since 1.0.0
 * @param array                   $settings Existing editor settings.
 * @param WP_Block_Editor_Context $context Current editor context.
 * @return array Context-specific editor settings.
 */
function clientharbor_editor_settings( $settings, $context ) {
	if ( isset( $context->post ) && 'clientharbor_layout' === $context->post->post_type ) {
		$settings['enableCustomFields']                   = false;
		$settings['codeEditingEnabled']                   = false;
		$settings['enableOpenverseMediaCategory']         = false;
		$settings['__experimentalBlockPatterns']          = array();
		$settings['__experimentalBlockPatternCategories'] = array();
		$settings['defaultBlock']                         = 'core/paragraph';
		$settings['__experimentalFeatures']['blocks']['core/image']['lightbox'] = array(
			'enabled'      => false,
			'allowEditing' => false,
		);
	}
	return $settings;
}
add_filter( 'block_editor_settings_all', 'clientharbor_editor_settings', 10, 2 );

/**
 * Checks nested support data for executable or external source references.
 *
 * @since 1.0.0
 * @param mixed $value A native attribute value.
 * @param int   $depth Optional. Current nesting depth. Default 0.
 * @return bool Whether the value stays within supported plain data.
 */
function clientharbor_editor_plain_data( $value, $depth = 0 ) {
	if ( 12 < $depth || is_object( $value ) ) {
		return false;
	}
	if ( is_array( $value ) ) {
		foreach ( $value as $key => $child ) {
			if ( is_string( $key ) && ( in_array( strtolower( $key ), array( 'css', 'bindings', '__dynamic__', 'javascript', 'script', 'onload', 'onclick' ), true ) || str_starts_with( $key, 'data-wp-' ) ) ) {
				return false;
			}
			if ( ! clientharbor_editor_plain_data( $child, $depth + 1 ) ) {
				return false;
			}
		}
		return true;
	}
	return is_null( $value ) || is_bool( $value ) || is_int( $value ) || is_float( $value ) || ( is_string( $value ) && 10000 >= strlen( $value ) && ! preg_match( '/[<>]|(?:javascript|data)\s*:/i', $value ) );
}

/**
 * Validates a navigation URL without granting authority over its destination.
 *
 * @since 1.0.0
 * @param string $url Proposed link.
 * @param bool   $local_media Optional. Require an existing local attachment URL. Default false.
 * @return bool Whether the link is safe for its declared purpose.
 */
function clientharbor_editor_url_allowed( $url, $local_media = false ) {
	if ( '' === $url || '#' === $url[0] ) {
		return ! $local_media;
	}
	if ( $local_media ) {
		$uploads = wp_get_upload_dir();
		$base    = trailingslashit( $uploads['baseurl'] );
		if ( ! str_starts_with( $url, $base ) || str_contains( rawurldecode( $url ), '..' ) ) {
			return false;
		}
		$original = strtok( $url, '?' );
		if ( 0 < attachment_url_to_postid( $original ) ) {
			return true;
		}
		$resized_original = preg_replace( '/-\d+x\d+(?=\.[a-zA-Z0-9]+$)/', '', $original );
		return $resized_original !== $original && 0 < attachment_url_to_postid( $resized_original );
	}
	$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
	if ( 'mailto' === $scheme ) {
		return false !== filter_var( substr( $url, 7 ), FILTER_VALIDATE_EMAIL );
	}
	if ( 'tel' === $scheme ) {
		return 1 === preg_match( '/^tel:\+?[0-9(). -]{3,30}$/D', $url );
	}
	if ( null === wp_parse_url( $url, PHP_URL_SCHEME ) && ! str_starts_with( $url, '//' ) && ! preg_match( '/[\\\\<>\x00-\x20]/', $url ) ) {
		return true;
	}
	return (bool) filter_var( $url, FILTER_VALIDATE_URL ) && in_array( strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) ), array( 'http', 'https' ), true ) && esc_url_raw( $url ) === $url;
}

/**
 * Accepts only the attribute-free owned support form shortcode.
 *
 * @since 1.0.0
 * @param string $source Complete shortcode block source.
 * @return bool Whether the complete source is supported.
 */
function clientharbor_editor_support_shortcode( $source ) {
	return 1 === preg_match( '/^\s*\[clientharbor_support_form\s*\/?\]\s*$/D', $source );
}

/**
 * Describes HTML semantics while ignoring attribute order and void-tag slashes.
 *
 * WordPress 7.2 KSES normalizes native image serialization. Compare every token,
 * attribute value and text fragment without changing the saved block source.
 *
 * @since 1.0.0
 * @param string $html Original or sanitized HTML fragment.
 * @return array|false Ordered token descriptions, or false for incomplete HTML.
 */
function clientharbor_editor_html_tokens( $html ) {
	$processor = new WP_HTML_Tag_Processor( $html );
	$tokens    = array();
	$void_tags = array( 'AREA', 'BASE', 'BR', 'COL', 'EMBED', 'HR', 'IMG', 'INPUT', 'LINK', 'META', 'PARAM', 'SOURCE', 'TRACK', 'WBR' );
	while ( $processor->next_token() ) {
		$type = $processor->get_token_type();
		if ( '#tag' === $type ) {
			$tag        = $processor->get_tag();
			$attributes = array();
			foreach ( ( $processor->get_attribute_names_with_prefix( '' ) ?? array() ) as $attribute ) {
				$attributes[ $attribute ] = $processor->get_attribute( $attribute );
			}
			ksort( $attributes );
			$tokens[] = array( $type, $tag, $processor->is_tag_closer(), in_array( $tag, $void_tags, true ) ? false : $processor->has_self_closing_flag(), $attributes );
		} else {
			$tokens[] = array( $type, $processor->get_token_name(), $processor->get_modifiable_text() );
		}
	}
	return $processor->paused_at_incomplete_token() ? false : $tokens;
}

/**
 * Validates saved native markup without silently rewriting its serialization.
 *
 * @since 1.0.0
 * @param string $html Saved block HTML fragment.
 * @param string $name Native block name.
 * @return true|WP_Error True or a useful content policy error.
 */
function clientharbor_editor_validate_html( $html, $name ) {
	$tokens = clientharbor_editor_html_tokens( $html );
	if ( false === $tokens || clientharbor_editor_html_tokens( wp_kses_post( $html ) ) !== $tokens ) {
		return new WP_Error( 'clientharbor_block_markup', __( 'This layout contains unsupported HTML. Use the supported editor controls and save again.', 'clientharbor' ) );
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag() ) {
		$tag = $tags->get_tag();
		if ( in_array( $tag, array( 'SCRIPT', 'STYLE', 'IFRAME', 'FORM', 'INPUT', 'OBJECT', 'EMBED', 'H1' ), true ) ) {
			return new WP_Error( 'clientharbor_block_element', __( 'Use supported content blocks. Forms must use the ClientHarbor support form block.', 'clientharbor' ) );
		}
		foreach ( ( $tags->get_attribute_names_with_prefix( '' ) ?? array() ) as $attribute ) {
			if ( str_starts_with( $attribute, 'on' ) || str_starts_with( $attribute, 'data-wp-' ) ) {
				return new WP_Error( 'clientharbor_block_attribute', __( 'Interactive directives and executable HTML attributes are not supported in native layouts.', 'clientharbor' ) );
			}
		}
		foreach ( array( 'href', 'src', 'poster' ) as $attribute ) {
			$url = $tags->get_attribute( $attribute );
			if ( is_string( $url ) && ! clientharbor_editor_url_allowed( html_entity_decode( $url, ENT_QUOTES, 'UTF-8' ), in_array( $attribute, array( 'src', 'poster' ), true ) ) ) {
				return new WP_Error( 'clientharbor_block_url', __( 'Choose images and video from this site’s Media Library and use a valid link destination.', 'clientharbor' ) );
			}
		}
		$srcset = $tags->get_attribute( 'srcset' );
		if ( is_string( $srcset ) ) {
			foreach ( explode( ',', $srcset ) as $candidate ) {
				$parts = preg_split( '/\s+/', trim( $candidate ) );
				if ( 2 !== count( $parts ) || ! preg_match( '/^\d+(?:\.\d+)?[wx]$/D', $parts[1] ) || ! clientharbor_editor_url_allowed( html_entity_decode( $parts[0], ENT_QUOTES, 'UTF-8' ), true ) ) {
					return new WP_Error( 'clientharbor_block_srcset', __( 'Choose responsive images from this site\'s Media Library.', 'clientharbor' ) );
				}
			}
		}
		if ( 'BUTTON' === $tag || ( 'IMG' === $tag && null !== $tags->get_attribute( 'data-wp-interactive' ) ) ) {
			return new WP_Error( 'clientharbor_block_action', __( 'Use a linked Button block. Image lightboxes are not enabled for these layouts.', 'clientharbor' ) );
		}
		if ( 'VIDEO' === $tag && ( null !== $tags->get_attribute( 'autoplay' ) || null !== $tags->get_attribute( 'loop' ) || null === $tags->get_attribute( 'controls' ) || ! in_array( $tags->get_attribute( 'preload' ), array( null, 'metadata' ), true ) ) ) {
			return new WP_Error( 'clientharbor_block_video', __( 'Use local video with controls, metadata preload, and autoplay and loop turned off.', 'clientharbor' ) );
		}
		if ( 'core/heading' === $name && preg_match( '/^H[1-6]$/', $tag ) && ! in_array( $tag, array( 'H2', 'H3', 'H4', 'H5', 'H6' ), true ) ) {
			return new WP_Error( 'clientharbor_heading_level', __( 'Layout headings must use levels 2 through 6.', 'clientharbor' ) );
		}
	}
	return true;
}

/**
 * Checks the supported nested native layout and style controls.
 *
 * @since 1.0.0
 * @param string $key Native support attribute name.
 * @param mixed  $value Original native value.
 * @return bool Whether every nested field belongs to the supported schema.
 */
function clientharbor_editor_support_data( $key, $value ) {
	if ( 'metadata' === $key ) {
		return is_array( $value ) && ! array_diff( array_keys( $value ), array( 'name' ) ) && ( ! isset( $value['name'] ) || ( is_string( $value['name'] ) && 100 >= strlen( $value['name'] ) ) );
	}
	if ( 'lock' === $key ) {
		return is_array( $value ) && ! array_diff( array_keys( $value ), array( 'move', 'remove' ) ) && ! array_filter(
			$value,
			static function ( $item ) {
				return ! is_bool( $item );
			}
		);
	}
	if ( 'layout' === $key ) {
		$fields = array( 'type', 'orientation', 'justifyContent', 'verticalAlignment', 'flexWrap', 'contentSize', 'wideSize', 'selfStretch', 'flexSize' );
		if ( ! is_array( $value ) || array_diff( array_keys( $value ), $fields ) ) {
			return false;
		}
		$choices = array(
			'type'              => array( 'default', 'constrained', 'flex' ),
			'orientation'       => array( 'horizontal', 'vertical' ),
			'justifyContent'    => array( 'left', 'center', 'right', 'space-between', 'stretch' ),
			'verticalAlignment' => array( 'top', 'center', 'bottom', 'stretch' ),
			'flexWrap'          => array( 'wrap', 'nowrap' ),
			'selfStretch'       => array( 'fit', 'fill', 'fixed' ),
		);
		foreach ( $value as $field => $item ) {
			if ( ! is_string( $item ) || ( isset( $choices[ $field ] ) ? ! in_array( $item, $choices[ $field ], true ) : ! clientharbor_editor_style_value( $item ) ) ) {
				return false;
			}
		}
		return true;
	}
	if ( 'style' !== $key ) {
		return true;
	}
	$tree             = array(
		'color'      => array(
			'text'       => true,
			'background' => true,
			'gradient'   => true,
		),
		'spacing'    => array(
			'margin'   => array(
				'top'    => true,
				'right'  => true,
				'bottom' => true,
				'left'   => true,
			),
			'padding'  => array(
				'top'    => true,
				'right'  => true,
				'bottom' => true,
				'left'   => true,
			),
			'blockGap' => array(
				'top'  => true,
				'left' => true,
			),
		),
		'typography' => array_fill_keys( array( 'fontSize', 'fontFamily', 'fontStyle', 'fontWeight', 'lineHeight', 'textTransform', 'textDecoration', 'letterSpacing', 'textColumns' ), true ),
		'border'     => array_fill_keys( array( 'color', 'style', 'width', 'radius', 'top', 'right', 'bottom', 'left' ), true ),
		'dimensions' => array(
			'minHeight'   => true,
			'minWidth'    => true,
			'aspectRatio' => true,
		),
		'position'   => array(
			'type' => true,
			'top'  => true,
		),
		'shadow'     => true,
	);
	$tree['elements'] = array_fill_keys(
		array( 'link', 'heading', 'button', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ),
		array(
			'color'      => $tree['color'],
			'typography' => $tree['typography'],
			'border'     => $tree['border'],
		)
	);
	return clientharbor_editor_style_tree( $value, $tree );
}

/**
 * Validates a bounded native support tree with explicit allowed field names.
 *
 * @since 1.0.0
 * @param mixed      $value Original support value.
 * @param array|bool $schema Allowed child fields, or a scalar leaf.
 * @return bool Whether the complete tree is supported.
 */
function clientharbor_editor_style_tree( $value, $schema ) {
	if ( true === $schema ) {
		if ( is_array( $value ) ) {
			return clientharbor_editor_style_tree( $value, array_fill_keys( array( 'top', 'right', 'bottom', 'left', 'topLeft', 'topRight', 'bottomLeft', 'bottomRight', 'color', 'style', 'width' ), true ) );
		}
		return ( is_string( $value ) || is_int( $value ) || is_float( $value ) ) && clientharbor_editor_style_value( (string) $value );
	}
	if ( ! is_array( $value ) ) {
		return clientharbor_editor_style_tree( $value, true );
	}
	foreach ( $value as $key => $child ) {
		if ( ! isset( $schema[ $key ] ) || ! clientharbor_editor_style_tree( $child, $schema[ $key ] ) ) {
			return false;
		}
	}
	return true;
}

/**
 * Keeps native style values within plain CSS values and WordPress presets.
 *
 * @since 1.0.0
 * @param string $value Native style value.
 * @return bool Whether the value contains no extra declaration or source.
 */
function clientharbor_editor_style_value( $value ) {
	return 500 >= strlen( $value ) && ! preg_match( '/[;{}<>\\\\]|url\s*\(|@|expression\s*\(/i', $value ) && clientharbor_editor_plain_data( $value );
}

/**
 * Validates one registered native block and its complete child tree.
 *
 * @since 1.0.0
 * @param array  $block Native parsed block.
 * @param string $parent_name Optional. Parent block name. Default empty.
 * @param int    $depth Optional. Current block depth. Default 0.
 * @param int    $count Optional. Shared block count. Default 0.
 * @return true|WP_Error True or an unsupported block error.
 */
function clientharbor_editor_validate_block( $block, $parent_name = '', $depth = 0, &$count = 0 ) {
	++$count;
	if ( 20 < $depth || 500 < $count ) {
		return new WP_Error( 'clientharbor_block_limit', __( 'Keep this layout within 500 blocks and 20 nested levels.', 'clientharbor' ) );
	}
	$name = $block['blockName'];
	if ( null === $name ) {
		return '' === trim( $block['innerHTML'] ) ? true : new WP_Error( 'clientharbor_block_free_text', __( 'Add text inside a supported block rather than outside the block structure.', 'clientharbor' ) );
	}
	$type = WP_Block_Type_Registry::get_instance()->get_registered( $name );
	if ( ! in_array( $name, clientharbor_editor_blocks(), true ) || null === $type ) {
		return new WP_Error( 'clientharbor_block_unsupported', __( 'This layout contains a block that is not available in ClientHarbor. Replace it with a supported block.', 'clientharbor' ) );
	}
	$parents  = array(
		'core/button'    => 'core/buttons',
		'core/column'    => 'core/columns',
		'core/list-item' => 'core/list',
	);
	$children = array(
		'core/buttons'   => 'core/button',
		'core/columns'   => 'core/column',
		'core/list'      => 'core/list-item',
		'core/list-item' => 'core/list',
	);
	if ( ( isset( $parents[ $name ] ) && $parents[ $name ] !== $parent_name ) || ( isset( $children[ $parent_name ] ) && $children[ $parent_name ] !== $name ) ) {
		return new WP_Error( 'clientharbor_block_structure', __( 'Keep buttons, columns and list items inside their matching parent blocks.', 'clientharbor' ) );
	}
	$schemas = $type->get_attributes();
	foreach ( $block['attrs'] as $key => $value ) {
		if ( ! isset( $schemas[ $key ] ) || ! clientharbor_editor_plain_data( $value ) || ! clientharbor_editor_support_data( $key, $value ) ) {
			return new WP_Error( 'clientharbor_block_data', __( 'This block contains an unsupported attribute or source reference.', 'clientharbor' ) );
		}
		$schema = $schemas[ $key ];
		if ( isset( $schema['type'] ) && 'rich-text' !== $schema['type'] && is_wp_error( rest_validate_value_from_schema( $value, $schema, $key ) ) ) {
			return new WP_Error( 'clientharbor_block_type', __( 'A block setting has an invalid value. Reopen its controls and correct it before saving.', 'clientharbor' ) );
		}
	}
	$attrs = $block['attrs'];
	if ( ( 'core/heading' === $name && isset( $attrs['level'] ) && ! in_array( $attrs['level'], array( 2, 3, 4, 5, 6 ), true ) ) || ( 'core/group' === $name && isset( $attrs['tagName'] ) && ! in_array( $attrs['tagName'], array( 'div', 'section' ), true ) ) || ( 'core/button' === $name && isset( $attrs['tagName'] ) && 'a' !== $attrs['tagName'] ) || ( 'core/columns' === $name && isset( $attrs['isStackedOnMobile'] ) && true !== $attrs['isStackedOnMobile'] ) || ( 'core/image' === $name && isset( $attrs['lightbox'] ) && ( ! is_array( $attrs['lightbox'] ) || array( 'enabled' => false ) !== $attrs['lightbox'] ) ) ) {
		return new WP_Error( 'clientharbor_block_behavior', __( 'This block uses a setting outside the supported layout behavior.', 'clientharbor' ) );
	}
	if ( 'core/shortcode' === $name ) {
		return clientharbor_editor_support_shortcode( $block['innerHTML'] ) ? true : new WP_Error( 'clientharbor_block_shortcode', __( 'Only [clientharbor_support_form] without attributes is supported here.', 'clientharbor' ) );
	}
	$valid = clientharbor_editor_validate_html( $block['innerHTML'], $name );
	if ( is_wp_error( $valid ) ) {
		return $valid;
	}
	foreach ( $block['innerBlocks'] as $child ) {
		$valid = clientharbor_editor_validate_block( $child, $name, $depth + 1, $count );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
	}
	return true;
}

/**
 * Validates the complete original native source at each persistence boundary.
 *
 * @since 1.0.0
 * @param string|WP_Error $source Original source or a prior validation error.
 * @param string          $mode Declared content mode.
 * @param array           $record Typed content record.
 * @return string|WP_Error Unchanged valid source or a policy error.
 */
function clientharbor_editor_validate_content( $source, $mode, $record ) {
	if ( is_wp_error( $source ) || 'blocks' !== $mode ) {
		return $source;
	}
	if ( isset( $record['kind'] ) && ! in_array( $record['kind'], array( 'dashboard', 'page' ), true ) ) {
		return new WP_Error( 'clientharbor_block_record', __( 'Choose an owned dashboard or admin page.', 'clientharbor' ) );
	}
	if ( ! is_string( $source ) || 500000 < strlen( $source ) ) {
		return new WP_Error( 'clientharbor_block_size', __( 'Keep this layout source below 500 KB.', 'clientharbor' ) );
	}
	$count = 0;
	foreach ( parse_blocks( $source ) as $block ) {
		$valid = clientharbor_editor_validate_block( $block, '', 0, $count );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
	}
	return $source;
}
add_filter( 'clientharbor_validate_content', 'clientharbor_editor_validate_content', 10, 3 );

/**
 * Rejects invalid native REST saves before WordPress writes a post or autosave.
 *
 * @since 1.0.0
 * @param stdClass|WP_Error $prepared Prepared post or an earlier error.
 * @param WP_REST_Request   $request Current authenticated REST request.
 * @return stdClass|WP_Error Prepared post or a useful validation error.
 */
function clientharbor_editor_rest_content( $prepared, $request ) {
	if ( is_wp_error( $prepared ) || ! isset( $prepared->post_content ) ) {
		return $prepared;
	}
	if ( ! clientharbor_can_manage() ) {
		return new WP_Error( 'clientharbor_editor_forbidden', __( 'You cannot edit these private layouts.', 'clientharbor' ), array( 'status' => 403 ) );
	}
	$id     = isset( $request['parent'] ) ? (int) $request['parent'] : ( isset( $request['id'] ) ? (int) $request['id'] : 0 );
	$record = 0 < $id ? clientharbor_get_record( $id ) : array( 'content_mode' => 'blocks' );
	if ( is_wp_error( $record ) ) {
		return $record;
	}
	if ( 0 < $id && ! metadata_exists( 'post', $id, '_clientharbor_record' ) ) {
		$record['content_mode'] = 'blocks';
	}
	$valid = apply_filters( 'clientharbor_validate_content', $prepared->post_content, $record['content_mode'], $record );
	return is_wp_error( $valid ) ? $valid : $prepared;
}
add_filter( 'rest_pre_insert_clientharbor_layout', 'clientharbor_editor_rest_content', 10, 2 );
/**
 * Validates original autosave source before the core autosave callback.
 *
 * The WordPress 7.2 callback does not propagate a parent-controller preparation
 * error before constructing its revision. Reject invalid source before entry.
 *
 * @since 1.0.0
 * @param mixed           $response Earlier REST short-circuit result.
 * @param array           $handler Matched REST handler metadata.
 * @param WP_REST_Request $request Validated current REST request.
 * @return mixed Earlier result or an original-content validation error.
 */
function clientharbor_editor_rest_autosave( $response, $handler, $request ) {
	if ( null !== $response || 'POST' !== $request->get_method() || ! preg_match( '#^/wp/v2/clientharbor_layout/\d+/autosaves/?$#D', $request->get_route() ) ) {
		return $response;
	}
	$content = $request->get_param( 'content' );
	if ( null === $content ) {
		return $response;
	}
	if ( is_array( $content ) && isset( $content['raw'] ) ) {
		$content = $content['raw'];
	}
	if ( ! is_string( $content ) ) {
		return new WP_Error( 'clientharbor_autosave_source', __( 'Save the original supported layout source.', 'clientharbor' ), array( 'status' => 400 ) );
	}
	$prepared = (object) array( 'post_content' => $content );
	$valid    = clientharbor_editor_rest_content( $prepared, $request );
	if ( is_wp_error( $valid ) ) {
		$valid->add_data( array( 'status' => clientharbor_can_manage() ? 400 : 403 ) );
		return $valid;
	}
	return $response;
}
add_filter( 'rest_request_before_callbacks', 'clientharbor_editor_rest_autosave', 10, 3 );

/**
 * Sets or reads the authoritative typed context for one shared source write.
 *
 * @since 1.0.0
 * @param array|null $record Optional. Validated proposed record; null reads. Default null.
 * @return array Previous authoritative write context, or an empty array.
 */
function clientharbor_editor_write_context( $record = null ) {
	static $context = array();
	$previous       = $context;
	if ( is_array( $record ) ) {
		$context = $record;
	}
	return $previous;
}

/**
 * Rejects invalid direct, autosave and revision-restoration writes before storage.
 *
 * @since 1.0.0
 * @param bool  $maybe_empty Existing WordPress short-circuit decision.
 * @param array $postarr Proposed slashed WordPress post fields.
 * @return bool Existing decision, or true to prevent an invalid source write.
 */
function clientharbor_editor_prewrite( $maybe_empty, $postarr ) {
	$type = isset( $postarr['post_type'] ) ? $postarr['post_type'] : '';
	$id   = isset( $postarr['ID'] ) ? (int) $postarr['ID'] : 0;
	if ( 'revision' === $type ) {
		$id   = isset( $postarr['post_parent'] ) ? (int) $postarr['post_parent'] : 0;
		$type = get_post_type( $id );
	}
	if ( 'clientharbor_layout' !== $type ) {
		return $maybe_empty;
	}
	if ( ! clientharbor_can_manage() ) {
		return true;
	}
	$source   = isset( $postarr['post_content'] ) ? wp_unslash( $postarr['post_content'] ) : '';
	$proposed = clientharbor_editor_write_context();
	if ( isset( $proposed['id'], $proposed['content'], $proposed['content_mode'] ) && $id === $proposed['id'] && $source === $proposed['content'] ) {
		$record = $proposed;
	} elseif ( 0 < $id ) {
		$record = clientharbor_get_record( $id );
		if ( is_wp_error( $record ) ) {
			return true;
		}
		if ( ! metadata_exists( 'post', $id, '_clientharbor_record' ) ) {
			$record['content_mode'] = 'blocks';
		}
	} else {
		$record = array( 'content_mode' => 'blocks' );
	}
	$valid = apply_filters( 'clientharbor_validate_content', $source, $record['content_mode'], $record );
	return is_wp_error( $valid ) ? true : $maybe_empty;
}
add_filter( 'wp_insert_post_empty_content', 'clientharbor_editor_prewrite', 10, 2 );

/**
 * Prepares native dashboard content assets after its authorized early render.
 *
 * @since 1.0.0
 * @param array $record Already authorized source record.
 */
function clientharbor_editor_prepare_assets( $record ) {
	if ( 'blocks' === $record['content_mode'] ) {
		clientharbor_editor_enqueue_styles();
	} elseif ( 'elementor' === $record['content_mode'] ) {
		wp_enqueue_style( 'clientharbor-editor', CLIENTHARBOR_URL . 'assets/admin/editor.css', array(), CLIENTHARBOR_VERSION );
		wp_enqueue_script( 'clientharbor-editor', CLIENTHARBOR_URL . 'assets/admin/editor.js', array(), CLIENTHARBOR_VERSION, true );
	}
}

/**
 * Renders a validated native tree with narrowly dispatched support forms.
 *
 * @since 1.0.0
 * @param array $blocks Parsed supported blocks.
 * @param int   $record_id Authorized containing record ID.
 * @return string Rendered native content.
 */
function clientharbor_editor_render_blocks( $blocks, $record_id ) {
	$output = '';
	foreach ( $blocks as $block ) {
		$block = clientharbor_editor_token_fragments( $block );
		if ( is_wp_error( $block ) ) {
			return '<p>' . esc_html( $block->get_error_message() ) . '</p>';
		}
		if ( 'core/shortcode' === $block['blockName'] ) {
			$output .= clientharbor_support_form( $record_id );
			continue;
		}
		// Core recursively renders children; intercept only owned form blocks for this call.
		$form = static function ( $rendered, $parsed ) use ( $record_id ) {
			if ( 'core/shortcode' === $parsed['blockName'] ) {
				return clientharbor_support_form( $record_id );
			}
			return $rendered;
		};
		add_filter( 'pre_render_block', $form, 10, 2 );
		try {
			$instance = new WP_Block(
				$block,
				array(
					'postId'   => $record_id,
					'postType' => 'clientharbor_layout',
				)
			);
			$output  .= $instance->render();
		} finally {
			remove_filter( 'pre_render_block', $form, 10 );
		}
	}
	return $output;
}

/**
 * Supplies native output without changing the actual viewing account.
 *
 * @since 1.0.0
 * @param string|WP_Error $output Earlier renderer result.
 * @param array           $record Authorized typed record.
 * @param string          $context Dashboard or page context.
 * @return string|WP_Error Native output or unchanged result for another mode.
 */
function clientharbor_editor_render_content( $output, $record, $context ) {
	if ( 'blocks' !== $record['content_mode'] || is_wp_error( $output ) ) {
		return $output;
	}
	$valid = clientharbor_editor_validate_content( $record['content'], 'blocks', $record );
	if ( is_wp_error( $valid ) ) {
		return $valid;
	}
	$previous_context = clientharbor_support_context( $record['id'] );
	$previous_preview = clientharbor_support_preview( 'preview' === $context );
	try {
		$output = '<div class="clientharbor-content">' . clientharbor_editor_render_blocks( parse_blocks( $record['content'] ), $record['id'] ) . '</div>';
		$assets = clientharbor_editor_enqueue_styles( $record, 'preview' === $context );
		return is_wp_error( $assets ) ? $assets : $output;
	} finally {
		clientharbor_support_preview( $previous_preview );
		clientharbor_support_context( $previous_context );
	}
}
add_filter( 'clientharbor_render_content', 'clientharbor_editor_render_content', 10, 3 );

/**
 * Checks current authority for non-executable native style snapshots.
 *
 * @since 1.0.0
 * @param int  $id Owned native record ID.
 * @param bool $preview Whether this is an inert manager context.
 * @return array|WP_Error Current source record or an access/source error.
 */
function clientharbor_editor_asset_record( $id, $preview ) {
	$record = clientharbor_get_record( $id, $preview ? 'manage' : 'render' );
	if ( is_wp_error( $record ) ) {
		return $record;
	}
	if ( $preview && ! metadata_exists( 'post', $id, '_clientharbor_record' ) ) {
		$record['content_mode'] = 'blocks';
	}
	if ( 'blocks' !== $record['content_mode'] || ! in_array( $record['kind'], array( 'page', 'dashboard' ), true ) ) {
		return new WP_Error( 'clientharbor_block_source', __( 'This native layout is unavailable.', 'clientharbor' ) );
	}
	if ( ! $preview && ( clientharbor_is_recovery() || ! clientharbor_get_settings( 'page' === $record['kind'] ? 'pages' : 'dashboard' )['enabled'] ) ) {
		return new WP_Error( 'clientharbor_block_policy', __( 'This workspace layout is unavailable for your account.', 'clientharbor' ) );
	}
	$valid = clientharbor_editor_validate_content( $record['content'], 'blocks', $record );
	return is_wp_error( $valid ) ? $valid : $record;
}

/**
 * Returns captured native CSS without rendering blocks or reading form feedback.
 *
 * @since 1.0.0
 * @param string $format Fixed asset format.
 * @param array  $identity Validated opaque ticket identity.
 * @return array|WP_Error Exact authorized CSS body or an access error.
 */
function clientharbor_editor_block_asset( $format, $identity ) {
	if ( 'css' !== $format || ! isset( $identity['ticket'] ) || ! is_string( $identity['ticket'] ) ) {
		return new WP_Error( 'clientharbor_block_identity', __( 'This native stylesheet is unavailable.', 'clientharbor' ) );
	}
	$snapshot = clientharbor_asset_get_snapshot( 'block', $identity['ticket'] );
	if ( is_wp_error( $snapshot ) ) {
		return $snapshot;
	}
	$context = $snapshot['context'];
	$record  = clientharbor_editor_asset_record( $context['record_id'], $context['preview'] );
	if ( is_wp_error( $record ) ) {
		return $record;
	}
	if ( ! is_string( $snapshot['payload'] ) || ! hash_equals( $context['source_revision'], hash( 'sha256', $record['content'] ) ) ) {
		return new WP_Error( 'clientharbor_block_changed', __( 'Reload this workspace after its native source changes.', 'clientharbor' ) );
	}
	return array( 'body' => $snapshot['payload'] );
}
clientharbor_register_asset_provider( 'block', 'clientharbor_editor_block_asset' );

/**
 * Enqueues native base styles and externally serves the already collected CSS.
 *
 * @since 1.0.0
 * @param array|null $record Optional. Authorized source record. Default null.
 * @param bool       $preview Optional. Inert manager context. Default false.
 * @return true|WP_Error Prepared styles or a snapshot/access failure.
 */
function clientharbor_editor_enqueue_styles( $record = null, $preview = false ) {
	wp_enqueue_style( 'clientharbor-editor', CLIENTHARBOR_URL . 'assets/admin/editor.css', array( 'wp-block-library' ), CLIENTHARBOR_VERSION );
	$handles = array( 'clientharbor-editor' );
	foreach ( clientharbor_editor_blocks() as $name ) {
		$handle = 'wp-block-' . substr( $name, 5 );
		if ( wp_style_is( $handle, 'registered' ) ) {
			wp_enqueue_style( $handle );
			$handles[] = $handle;
		}
	}
	if ( null === $record ) {
		return true;
	}
	$current = clientharbor_editor_asset_record( $record['id'], $preview );
	if ( is_wp_error( $current ) || $record['content'] !== $current['content'] ) {
		return is_wp_error( $current ) ? $current : new WP_Error( 'clientharbor_block_changed', __( 'Reload this workspace after its native source changes.', 'clientharbor' ) );
	}
	$presets = wp_get_global_stylesheet( array( 'variables', 'presets' ) );
	$css     = is_string( $presets ) ? str_replace( ':root', '.clientharbor-content', $presets ) : '';
	$css    .= wp_style_engine_get_stylesheet_from_context( 'block-supports' );
	if ( '' === $css ) {
		if ( did_action( 'admin_head' ) || did_action( 'wp_head' ) || did_action( 'wp_print_styles' ) ) {
			wp_print_styles( $handles );
		}
		return true;
	}
	$ticket = clientharbor_asset_snapshot(
		'block',
		$css,
		array(
			'record_id'       => $record['id'],
			'source_revision' => hash( 'sha256', $record['content'] ),
			'preview'         => $preview,
		)
	);
	if ( is_wp_error( $ticket ) ) {
		return $ticket;
	}
	$handle = 'clientharbor-block-' . $record['id'] . '-' . substr( hash( 'sha256', $css ), 0, 16 );
	$result = clientharbor_enqueue_asset( $handle, 'block', 'css', array( 'ticket' => $ticket ), array( 'clientharbor-editor' ) );
	if ( ! is_wp_error( $result ) && ( did_action( 'admin_head' ) || did_action( 'wp_head' ) || did_action( 'wp_print_styles' ) ) ) {
		$handles[] = $handle;
		wp_print_styles( $handles );
	}
	return $result;
}

/**
 * Adds owned styles inside the native editor content iframe.
 *
 * @since 1.0.0
 */
function clientharbor_editor_content_assets() {
	if ( ! is_admin() || ! function_exists( 'get_current_screen' ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( $screen && 'clientharbor_layout' === $screen->post_type ) {
		$post = get_post();
		if ( $post && clientharbor_can_manage() ) {
			$record = clientharbor_editor_asset_record( (int) $post->ID, true );
			if ( ! is_wp_error( $record ) ) {
				clientharbor_editor_enqueue_styles( $record, true );
			}
		}
	}
}
add_action( 'enqueue_block_assets', 'clientharbor_editor_content_assets' );

/**
 * Resolves ordinary native HTML fragments without filtering generated form output.
 *
 * @since 1.0.0
 * @param array $block Validated parsed native block.
 * @return array|WP_Error Runtime-only fragment copy, or a token error.
 */
function clientharbor_editor_token_fragments( $block ) {
	if ( 'core/image' === $block['blockName'] ) {
		$block['attrs']['lightbox'] = array( 'enabled' => false );
	}
	if ( 'core/shortcode' === $block['blockName'] ) {
		return $block;
	}
	foreach ( $block['innerContent'] as $key => $fragment ) {
		if ( is_string( $fragment ) && function_exists( 'clientharbor_tokens' ) ) {
			$fragment = clientharbor_tokens( $fragment, 'html' );
			if ( is_wp_error( $fragment ) ) {
				return $fragment;
			}
			$block['innerContent'][ $key ] = $fragment;
		}
	}
	$block['innerHTML'] = implode( '', array_filter( $block['innerContent'], 'is_string' ) );
	foreach ( $block['innerBlocks'] as $key => $child ) {
		$child = clientharbor_editor_token_fragments( $child );
		if ( is_wp_error( $child ) ) {
			return $child;
		}
		$block['innerBlocks'][ $key ] = $child;
	}
	return $block;
}

/**
 * Creates an inactive owned copy of an existing native or Elementor layout.
 *
 * The source is never changed. Existing target records are not accepted, so a
 * failed builder save can remove only the exact newly created record.
 *
 * @since 1.0.0
 * @param int   $source_id Existing manager-authorized editor-backed record.
 * @param array $target Proposed new record fields, including title and kind.
 * @return int|WP_Error Newly created inactive record ID, or a useful error.
 */
function clientharbor_editor_copy_layout( $source_id, $target ) {
	if ( ! clientharbor_can_manage() || ! is_int( $source_id ) || 1 > $source_id || ! is_array( $target ) || ( isset( $target['id'] ) && 0 !== $target['id'] ) ) {
		return new WP_Error( 'clientharbor_layout_copy_target', __( 'Copy a saved layout into a new inactive dashboard or admin page.', 'clientharbor' ) );
	}
	$source = clientharbor_get_record( $source_id );
	if ( is_wp_error( $source ) || ! in_array( $source['content_mode'], array( 'blocks', 'elementor' ), true ) ) {
		return new WP_Error( 'clientharbor_layout_copy_source', __( 'Choose a saved WordPress or Elementor layout to reuse.', 'clientharbor' ) );
	}
	$payload = null;
	if ( 'elementor' === $source['content_mode'] ) {
		$payload = clientharbor_elementor_export_source( $source_id );
		if ( is_wp_error( $payload ) ) {
			return $payload;
		}
	}
	$target['id']           = 0;
	$target['active']       = false;
	$target['content_mode'] = $source['content_mode'];
	$target['content']      = $source['content'];
	$target['widgets']      = array();
	$created                = clientharbor_save_record( $target );
	if ( is_wp_error( $created ) || null === $payload ) {
		return $created;
	}
	$saved = clientharbor_elementor_import_source( $created, $payload );
	if ( is_wp_error( $saved ) ) {
		// This ID was returned by this call's creation; no pre-existing target is touched.
		if ( 'clientharbor_layout' === get_post_type( $created ) ) {
			\Elementor\Core\Files\CSS\Post::create( $created )->delete();
			wp_delete_post( $created, true );
		}
		return $saved;
	}
	return $created;
}
