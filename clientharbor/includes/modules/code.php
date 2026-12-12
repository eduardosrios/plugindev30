<?php
/**
 * Saved-author policy and explicit surface-scoped trusted code.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks a saved code author's capabilities under current site policy.
 *
 * The viewing client's authoring rights do not affect this decision.
 *
 * @since 1.0.0
 * @param int $author_id Saved existing author ID.
 * @return bool Whether this author may currently supply executable content.
 */
function clientharbor_code_author_allowed( $author_id ) {
	return $author_id > 0 && ( ! defined( 'DISALLOW_UNFILTERED_HTML' ) || ! DISALLOW_UNFILTERED_HTML ) && user_can( $author_id, 'manage_options' ) && user_can( $author_id, 'unfiltered_html' );
}

/**
 * Splits a selector list without breaking function/attribute commas.
 *
 * @since 1.0.0
 * @param string $selectors CSS selector list.
 * @return array Separate selector strings.
 */
function clientharbor_code_selectors( $selectors ) {
	$parts  = array();
	$start  = 0;
	$depth  = 0;
	$quote  = '';
	$length = strlen( $selectors );
	for ( $index = 0; $index < $length; ++$index ) {
		$char = $selectors[ $index ];
		if ( '\\' === $char ) {
			++$index;
			continue;
		}
		if ( '' !== $quote ) {
			if ( $char === $quote ) {
				$quote = '';
			}
		} elseif ( '"' === $char || "'" === $char ) {
			$quote = $char;
		} elseif ( '(' === $char || '[' === $char ) {
			++$depth;
		} elseif ( ')' === $char || ']' === $char ) {
			--$depth;
		} elseif ( ',' === $char && 0 === $depth ) {
			$parts[] = trim( substr( $selectors, $start, $index - $start ) );
			$start   = $index + 1;
		}
	}
	$parts[] = trim( substr( $selectors, $start ) );
	return $parts;
}

/**
 * Prefixes CSS rule selectors and recursively scopes supported media queries.
 *
 * Import, font, page, keyframe and nested-selector rules are deliberately absent;
 * they use document-global names or cannot be safely scoped by this parser.
 *
 * @since 1.0.0
 * @param string $css   Raw trusted CSS without HTML tags.
 * @param string $scope Validated owned root selector.
 * @return string|WP_Error Scoped CSS, or unsupported/malformed syntax error.
 */
function clientharbor_code_scope_css( $css, $scope ) {
	if ( ! is_string( $css ) || strlen( $css ) > 100000 || preg_match( '~</?style|</?script|@import|expression\s*\(|-moz-binding|behavior\s*:~i', $css ) ) {
		return new WP_Error( 'clientharbor_code_css', __( 'Use CSS rules without HTML tags, imports or executable legacy declarations.', 'clientharbor' ) );
	}
	$css    = preg_replace( '~/\*.*?\*/~s', '', $css );
	$output = '';
	$length = strlen( $css );
	$start  = 0;
	$open   = -1;
	$depth  = 0;
	$quote  = '';
	for ( $index = 0; $index < $length; ++$index ) {
		$char = $css[ $index ];
		if ( '\\' === $char ) {
			++$index;
			continue;
		}
		if ( '' !== $quote ) {
			if ( $quote === $char ) {
				$quote = '';
			}
			continue;
		}
		if ( '"' === $char || "'" === $char ) {
			$quote = $char;
		} elseif ( '{' === $char ) {
			if ( 0 === $depth ) {
				$open = $index;
			}
			++$depth;
		} elseif ( '}' === $char ) {
			--$depth;
			if ( $depth < 0 ) {
				return new WP_Error( 'clientharbor_css_braces', __( 'Check the CSS opening and closing braces.', 'clientharbor' ) );
			}
			if ( 0 === $depth ) {
				$selector = trim( substr( $css, $start, $open - $start ) );
				$body     = substr( $css, $open + 1, $index - $open - 1 );
				if ( preg_match( '/^@(media|supports)(?:\s|\()/i', $selector ) ) {
					$body = clientharbor_code_scope_css( $body, $scope );
					if ( is_wp_error( $body ) ) {
						return $body;
					}
					$output .= $selector . '{' . $body . '}';
				} elseif ( '' === $selector || '@' === substr( $selector, 0, 1 ) || false !== strpos( $body, '{' ) || false !== strpos( $body, '}' ) ) {
					return new WP_Error( 'clientharbor_css_rule', __( 'Use ordinary selectors and optional @media/@supports groups. Global rules and CSS nesting are not supported.', 'clientharbor' ) );
				} else {
					$selectors = array();
					foreach ( clientharbor_code_selectors( $selector ) as $item ) {
						if ( '' === $item || false !== strpos( $item, '@' ) || false !== strpos( $item, ';' ) ) {
							return new WP_Error( 'clientharbor_css_selector', __( 'Check the CSS selector list.', 'clientharbor' ) );
						}
						$selectors[] = 0 === strpos( $item, ':scope' ) ? str_replace( ':scope', $scope, $item ) : $scope . ' ' . $item;
					}
					$output .= implode( ',', $selectors ) . '{' . $body . '}';
				}
				$start = $index + 1;
			}
		}
	}
	if ( 0 !== $depth || '' !== $quote || '' !== trim( substr( $css, $start ) ) ) {
		return new WP_Error( 'clientharbor_css_incomplete', __( 'Complete each CSS rule and close its quotes and braces.', 'clientharbor' ) );
	}
	return $output;
}

/**
 * Validates current-author code saves, activation and retained disabled data.
 *
 * @since 1.0.0
 * @param array $incoming       Unslashed submitted module values.
 * @param array $existing       Previous complete settings.
 * @param array $planned_records Optional. Validated import records keyed by stable slug. Default empty.
 * @return array|WP_Error Complete settings with server-owned author IDs, or error.
 */
function clientharbor_code_validate( $incoming, $existing, $planned_records = array() ) {
	if ( ! clientharbor_can_author_code() || ! clientharbor_code_author_allowed( get_current_user_id() ) ) {
		return new WP_Error( 'clientharbor_code_author', __( 'Saving or activating custom code requires both settings management and unfiltered HTML permission.', 'clientharbor' ) );
	}
	$result = $existing;
	if ( isset( $incoming['enabled'] ) && in_array( $incoming['enabled'], array( true, 1, '1' ), true ) && ! array_key_exists( 'entries', $incoming ) ) {
		$incoming['entries'] = $existing['entries'];
	}
	foreach ( $incoming as $key => $value ) {
		if ( 'enabled' === $key ) {
			if ( ! in_array( $value, array( true, false, 0, 1, '0', '1' ), true ) ) {
				return new WP_Error( 'clientharbor_code_enable', __( 'Choose an explicit custom-code On or Off value.', 'clientharbor' ) );
			}
			$result['enabled'] = in_array( $value, array( true, 1, '1' ), true );
		} elseif ( 'entries' === $key ) {
			if ( '' === $value ) {
				$value = array();
			}
			if ( ! is_array( $value ) || count( $value ) > 50 ) {
				return new WP_Error( 'clientharbor_code_entries', __( 'Use at most 50 explicitly scoped code entries.', 'clientharbor' ) );
			}
			$entries = array();
			foreach ( $value as $entry ) {
				if ( ! is_array( $entry ) || ! isset( $entry['scope'], $entry['css'], $entry['js'] ) || ! in_array( $entry['scope'], array( 'admin', 'login', 'page', 'widget' ), true ) || ! is_string( $entry['css'] ) || ! is_string( $entry['js'] ) || strlen( $entry['js'] ) > 100000 || preg_match( '~</?script\\b~i', $entry['js'] ) ) {
					return new WP_Error( 'clientharbor_code_entry', __( 'Choose an explicit scope and supply raw CSS/JavaScript without HTML script tags.', 'clientharbor' ) );
				}
				$record_id = $entry['record_id'] ?? 0;
				$widget_id = $entry['widget_id'] ?? '';
				$planned   = is_string( $record_id ) && isset( $planned_records[ $record_id ] ) && is_array( $planned_records[ $record_id ] );
				if ( ! ( $planned || is_int( $record_id ) || ( is_string( $record_id ) && ctype_digit( $record_id ) ) ) || ! is_string( $widget_id ) || ( '' !== $widget_id && 1 !== preg_match( '/^[a-zA-Z0-9_-]{1,64}$/D', $widget_id ) ) ) {
					return new WP_Error( 'clientharbor_code_identity', __( 'Choose an existing owned record and a valid saved widget identity.', 'clientharbor' ) );
				}
				$record_id = $planned ? $record_id : (int) $record_id;
				if ( in_array( $entry['scope'], array( 'page', 'widget' ), true ) ) {
					$record       = $planned ? $planned_records[ $record_id ] : clientharbor_get_record( $record_id );
					$valid_record = ! is_wp_error( $record ) && isset( $record['kind'] ) && in_array( $record['kind'], array( 'page', 'dashboard' ), true );
					$valid_widget = false;
					if ( $valid_record && 'widget' === $entry['scope'] && isset( $record['widgets'] ) && is_array( $record['widgets'] ) ) {
						foreach ( $record['widgets'] as $widget ) {
							if ( isset( $widget['id'] ) && $widget['id'] === $widget_id ) {
								$valid_widget = true;
							}
						}
					}
					$disabled = in_array( $incoming['enabled'] ?? $existing['enabled'], array( false, 0, '0' ), true ) && in_array( $entry['css_enabled'] ?? false, array( false, 0, '0' ), true ) && in_array( $entry['js_enabled'] ?? false, array( false, 0, '0' ), true );
					$dormant  = 0 === $record_id && $disabled;
					if ( ! $dormant && ( ! $valid_record || ( 'page' === $entry['scope'] && 'page' !== $record['kind'] ) || ( 'widget' === $entry['scope'] && ! $valid_widget ) ) ) {
						return new WP_Error( 'clientharbor_code_record', __( 'The selected owned record or widget is unavailable.', 'clientharbor' ) );
					}
				}
				$css = clientharbor_code_scope_css( $entry['css'], '#clientharbor-validation' );
				if ( is_wp_error( $css ) ) {
					return $css;
				}
				$css_enabled = $entry['css_enabled'] ?? false;
				$js_enabled  = $entry['js_enabled'] ?? false;
				foreach ( array( $css_enabled, $js_enabled ) as $switch ) {
					if ( ! in_array( $switch, array( true, false, 0, 1, '0', '1' ), true ) ) {
						return new WP_Error( 'clientharbor_code_switch', __( 'Choose explicit CSS and JavaScript enablement.', 'clientharbor' ) );
					}
				}
				$entries[] = array(
					'scope'       => $entry['scope'],
					'record_id'   => $record_id,
					'widget_id'   => $widget_id,
					'css'         => $entry['css'],
					'js'          => $entry['js'],
					'css_enabled' => in_array( $css_enabled, array( true, 1, '1' ), true ),
					'js_enabled'  => in_array( $js_enabled, array( true, 1, '1' ), true ),
					'author'      => get_current_user_id(),
				);
			}
			$result['entries'] = $entries;
		} else {
			return new WP_Error( 'clientharbor_code_unknown', __( 'An unknown custom-code field was submitted.', 'clientharbor' ) );
		}
	}
	return $result;
}

/**
 * Sanitizes a bounded SVG icon only at the privileged author boundary.
 *
 * @since 1.0.0
 * @param string $markup Inline SVG icon source.
 * @return string|WP_Error Safe geometric SVG markup or an author/content error.
 */
function clientharbor_code_sanitize_icon( $markup ) {
	if ( ! clientharbor_can_author_code() || ! clientharbor_code_author_allowed( get_current_user_id() ) || ! is_string( $markup ) || strlen( $markup ) > 20000 || preg_match( '/<!|\bon[a-z]+\s*=|href\s*=|url\s*\(|<\s*(?:script|style|foreignObject|image|use)\b/i', $markup ) ) {
		return new WP_Error( 'clientharbor_svg_author', __( 'SVG icons require trusted author permission and plain geometric markup without scripts or external references.', 'clientharbor' ) );
	}
	$attributes = array_fill_keys( array( 'd', 'fill', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin', 'fill-rule', 'clip-rule', 'points', 'x', 'y', 'x1', 'x2', 'y1', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'width', 'height', 'transform', 'opacity', 'viewbox', 'xmlns', 'role', 'aria-label', 'aria-hidden' ), true );
	$allowed    = array();
	foreach ( array( 'svg', 'g', 'path', 'rect', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'title', 'desc' ) as $tag ) {
		$allowed[ $tag ] = $attributes;
	}
	$clean = wp_kses( $markup, $allowed );
	return false !== stripos( $clean, '<svg' ) ? $clean : new WP_Error( 'clientharbor_svg_root', __( 'Supply a complete SVG icon.', 'clientharbor' ) );
}

/**
 * Shows an actionable manager warning when saved authors lose code permission.
 *
 * @since 1.0.0
 */
function clientharbor_code_policy_notice() {
	$screen = get_current_screen();
	if ( ! clientharbor_can_manage() || ! $screen || false === strpos( $screen->id, '_page_clientharbor-' ) ) {
		return;
	}
	$settings = clientharbor_get_settings( 'code' );
	foreach ( $settings['entries'] as $entry ) {
		if ( $settings['enabled'] && ( $entry['css_enabled'] || $entry['js_enabled'] ) && ! clientharbor_code_author_allowed( $entry['author'] ) ) {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'ClientHarbor retained custom code but stopped executing it because its saved author or the current site policy no longer permits it. Review Custom Code in Advanced.', 'clientharbor' ) . '</p></div>';
			return;
		}
	}
}

/**
 * Tests current viewing gates without granting code-authoring permission.
 *
 * @since 1.0.0
 * @param string $scope     Existing admin, login, page or widget scope.
 * @param int    $record_id Owned record ID, or zero for global surfaces.
 * @param string $widget_id Stable widget ID, or empty for other surfaces.
 * @return bool Whether the current viewer may receive this owned source.
 */
function clientharbor_code_surface_allowed( $scope, $record_id, $widget_id ) {
	if ( clientharbor_branding_recovery() ) {
		return false;
	}
	if ( 'login' === $scope ) {
		return clientharbor_login_applies();
	}
	if ( ! is_user_logged_in() ) {
		return false;
	}
	if ( 'admin' === $scope ) {
		return true;
	}
	if ( ! in_array( $scope, array( 'page', 'widget' ), true ) ) {
		return false;
	}
	$record = clientharbor_get_record( $record_id, 'render' );
	if ( is_wp_error( $record ) || ! in_array( $record['kind'], array( 'page', 'dashboard' ), true ) ) {
		return false;
	}
	$module = 'page' === $record['kind'] ? 'pages' : 'dashboard';
	if ( ! clientharbor_get_settings( $module )['enabled'] || ( 'page' === $scope && 'page' !== $record['kind'] ) ) {
		return false;
	}
	if ( 'dashboard' === $record['kind'] ) {
		$current = clientharbor_dashboard_current();
		if ( empty( $current['id'] ) || $record_id !== $current['id'] ) {
			return false;
		}
	}
	if ( 'widget' === $scope ) {
		if ( 'widgets' !== $record['content_mode'] ) {
			return false;
		}
		foreach ( $record['widgets'] as $widget ) {
			if ( $widget_id === $widget['id'] ) {
				return true;
			}
		}
		return false;
	}
	return true;
}

/**
 * Wraps trusted JavaScript with its existing non-authoritative root parameter.
 *
 * @since 1.0.0
 * @param string $source   Validated trusted JavaScript source.
 * @param string $selector Intended sample or live root selector.
 * @return string External JavaScript body with the original execution order.
 */
function clientharbor_code_javascript( $source, $selector ) {
	return '(function(root){"use strict";if(!root){return;}' . "\n" . $source . "\n" . '})(document.querySelector(' . wp_json_encode( $selector, JSON_HEX_TAG | JSON_HEX_AMP ) . '));';
}

/**
 * Returns one currently enabled saved-author code entry for its exact surface.
 *
 * @since 1.0.0
 * @param string $format   Requested css or js format.
 * @param array  $identity Validated scope, entry and optional record/widget IDs.
 * @return array|WP_Error Authorized external source or an unavailable error.
 */
function clientharbor_code_asset_payload( $format, $identity ) {
	$scope     = $identity['scope'] ?? '';
	$index     = $identity['entry'] ?? -1;
	$record_id = $identity['record'] ?? 0;
	$widget_id = $identity['widget'] ?? '';
	$settings  = clientharbor_get_settings( 'code' );
	if ( ! in_array( $format, array( 'css', 'js' ), true ) || ! is_int( $index ) || ! is_int( $record_id ) || ! is_string( $widget_id ) || ! $settings['enabled'] || ! isset( $settings['entries'][ $index ] ) || ! clientharbor_code_surface_allowed( $scope, $record_id, $widget_id ) ) {
		return new WP_Error( 'clientharbor_code_asset', __( 'This custom-code asset is unavailable.', 'clientharbor' ) );
	}
	$entry = $settings['entries'][ $index ];
	if ( $entry['scope'] !== $scope || ( in_array( $scope, array( 'page', 'widget' ), true ) && $entry['record_id'] !== $record_id ) || ( 'widget' === $scope && $entry['widget_id'] !== $widget_id ) || ! clientharbor_code_author_allowed( $entry['author'] ) || ! $entry[ $format . '_enabled' ] || '' === $entry[ $format ] ) {
		return new WP_Error( 'clientharbor_code_asset_policy', __( 'This custom-code asset is unavailable.', 'clientharbor' ) );
	}
	$roots = array(
		'admin'  => 'body.wp-admin #wpwrap',
		'login'  => 'body.login #login',
		'page'   => '#clientharbor-record-' . $record_id,
		'widget' => '#clientharbor-widget-' . $widget_id,
	);
	$body  = 'css' === $format ? clientharbor_code_scope_css( $entry['css'], $roots[ $scope ] ) : clientharbor_code_javascript( $entry['js'], $roots[ $scope ] );
	return is_wp_error( $body ) ? $body : array( 'body' => $body );
}

/**
 * Reads only this manager's validated unsaved preview snapshot.
 *
 * @since 1.0.0
 * @param string $format   Requested css or js format.
 * @param array  $identity Validated private ticket and original entry index.
 * @return array|WP_Error Exact sample body or an expired/unavailable error.
 */
function clientharbor_code_preview_asset_payload( $format, $identity ) {
	if ( ! in_array( $format, array( 'css', 'js' ), true ) || ! clientharbor_can_author_code() || ! clientharbor_code_author_allowed( get_current_user_id() ) || clientharbor_branding_recovery() ) {
		return new WP_Error( 'clientharbor_code_preview_policy', __( 'This code preview is unavailable. Open a new preview.', 'clientharbor' ) );
	}
	$snapshot = clientharbor_asset_get_snapshot( 'code-preview', $identity['ticket'] ?? '' );
	if ( is_wp_error( $snapshot ) ) {
		return $snapshot;
	}
	$payload = $snapshot['payload'];
	$context = $snapshot['context'];
	$index   = $identity['entry'] ?? -1;
	if ( ! is_int( $index ) || 0 !== $context['record_id'] || true !== $context['preview'] || '' !== $context['source_revision'] || get_current_user_id() !== $payload['author'] || ! clientharbor_code_author_allowed( $payload['author'] ) || ! isset( $payload['entries'][ $index ] ) ) {
		return new WP_Error( 'clientharbor_code_preview_identity', __( 'This code preview is unavailable. Open a new preview.', 'clientharbor' ) );
	}
	$entry = $payload['entries'][ $index ];
	if ( ! $entry[ $format . '_enabled' ] || ! is_string( $entry[ $format ] ) ) {
		return new WP_Error( 'clientharbor_code_preview_disabled', __( 'This preview customization is inactive.', 'clientharbor' ) );
	}
	return array( 'body' => $entry[ $format ] );
}

/**
 * Enqueues author-approved code only for the explicitly requested owned surface.
 *
 * @since 1.0.0
 * @param string $scope     Admin, login, page or widget.
 * @param int    $record_id Optional. Owned record ID. Default 0.
 * @param string $widget_id Optional. Stable saved widget ID. Default empty.
 */
function clientharbor_code_assets( $scope, $record_id = 0, $widget_id = '' ) {
	$settings = clientharbor_get_settings( 'code' );
	if ( ! $settings['enabled'] || ! clientharbor_code_surface_allowed( $scope, $record_id, $widget_id ) || ( 'admin' === $scope && ! is_admin() ) ) {
		return;
	}
	foreach ( $settings['entries'] as $index => $entry ) {
		if ( $entry['scope'] !== $scope || ( in_array( $scope, array( 'page', 'widget' ), true ) && $entry['record_id'] !== $record_id ) || ( 'widget' === $scope && $entry['widget_id'] !== $widget_id ) || ! clientharbor_code_author_allowed( $entry['author'] ) ) {
			continue;
		}
		$identity = array(
			'scope' => $scope,
			'entry' => $index,
		);
		if ( in_array( $scope, array( 'page', 'widget' ), true ) ) {
			$identity['record'] = $record_id;
		}
		if ( 'widget' === $scope ) {
			$identity['widget'] = $widget_id;
		}
		$handle = 'clientharbor-code-' . $scope . '-' . $index;
		if ( $entry['css_enabled'] && '' !== $entry['css'] ) {
			$result = clientharbor_enqueue_asset( $handle, 'code', 'css', $identity );
			if ( ! is_wp_error( $result ) && ( did_action( 'admin_head' ) || did_action( 'wp_head' ) ) ) {
				wp_print_styles( $handle );
			}
		}
		if ( $entry['js_enabled'] && '' !== $entry['js'] ) {
			clientharbor_enqueue_asset( $handle, 'code', 'js', $identity );
		}
	}
}

/**
 * Enqueues explicit global-admin code on an actual admin surface only.
 *
 * @since 1.0.0
 */
function clientharbor_code_admin_assets() {
	clientharbor_code_assets( 'admin' );
}

/**
 * Enqueues login-scoped code only while login customization remains enabled.
 *
 * @since 1.0.0
 */
function clientharbor_code_login_assets() {
	clientharbor_code_assets( 'login' );
}

/**
 * Renders the privileged code groups within the existing Advanced category.
 *
 * @since 1.0.0
 */
function clientharbor_code_render() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	$settings = clientharbor_get_form_values( 'code' );
	if ( ! is_array( $settings['entries'] ) ) {
		$settings['entries'] = array();
	}
	echo '<section class="clientharbor-code-settings"><h2>' . esc_html__( 'Custom Code', 'clientharbor' ) . '</h2><p>' . esc_html__( 'Trusted code is disabled by default. Each entry has an explicit surface; saved-author permission and current site policy are checked again before execution.', 'clientharbor' ) . '</p>';
	if ( ! clientharbor_can_author_code() ) {
		echo '<p>' . esc_html__( 'Your current account cannot save or activate executable code. Existing code is retained.', 'clientharbor' ) . '</p></section>';
		return;
	}
	clientharbor_settings_form_start( 'code', 'advanced' );
	clientharbor_branding_control( 'enabled', array( 'bool', false ), $settings['enabled'], __( 'Enable custom code', 'clientharbor' ) );
	echo '<input type="hidden" name="clientharbor_settings[entries]" value=""><div data-clientharbor-code-list>';
	foreach ( $settings['entries'] as $index => $entry ) {
		clientharbor_code_row( $index, $entry );
	}
	echo '</div><button type="button" class="button" data-clientharbor-add-code>' . esc_html__( 'Add Code Entry', 'clientharbor' ) . '</button>';
	wp_nonce_field( 'clientharbor_code_preview', 'clientharbor_code_preview_nonce' );
	echo ' <button type="submit" class="button" name="action" value="clientharbor_code_preview" formtarget="_blank">' . esc_html__( 'Preview Code in New Tab', 'clientharbor' ) . '</button>';
	clientharbor_settings_form_end();
	echo '<template id="clientharbor-code-template">';
	clientharbor_code_row(
		'__INDEX__',
		array(
			'scope'       => 'admin',
			'record_id'   => 0,
			'widget_id'   => '',
			'css'         => '',
			'js'          => '',
			'css_enabled' => false,
			'js_enabled'  => false,
		)
	);
	echo '</template></section>';
}

/**
 * Renders one explicitly scoped code editor row.
 *
 * @since 1.0.0
 * @param int|string $index Stable submitted row index or inert template marker.
 * @param array      $entry Existing validated values.
 */
function clientharbor_code_row( $index, $entry ) {
	$prefix = 'clientharbor_settings[entries][' . $index . ']';
	echo '<fieldset class="clientharbor-code-entry"><legend>' . esc_html__( 'Scoped code entry', 'clientharbor' ) . '</legend>';
	foreach ( array(
		'scope'     => __( 'Surface', 'clientharbor' ),
		'record_id' => __( 'Owned record ID', 'clientharbor' ),
		'widget_id' => __( 'Saved widget ID', 'clientharbor' ),
	) as $key => $label ) {
		$id = 'clientharbor-code-' . $index . '-' . $key;
		echo '<p><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label> ';
		if ( 'scope' === $key ) {
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $prefix . '[scope]' ) . '">';
			foreach ( array(
				'admin'  => __( 'Admin', 'clientharbor' ),
				'login'  => __( 'Login', 'clientharbor' ),
				'page'   => __( 'Owned Page', 'clientharbor' ),
				'widget' => __( 'Widget', 'clientharbor' ),
			) as $value => $text ) {
				echo '<option value="' . esc_attr( $value ) . '" ' . selected( $entry['scope'], $value, false ) . '>' . esc_html( $text ) . '</option>';
			}
			echo '</select>';
		} else {
			echo '<input id="' . esc_attr( $id ) . '" name="' . esc_attr( $prefix . '[' . $key . ']' ) . '" value="' . esc_attr( $entry[ $key ] ) . '">';
		}
		echo '</p>';
	}
	foreach ( array(
		'css' => __( 'CSS', 'clientharbor' ),
		'js'  => __( 'JavaScript', 'clientharbor' ),
	) as $key => $label ) {
		$id = 'clientharbor-code-' . $index . '-' . $key;
		echo '<p><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label><textarea class="large-text code" rows="7" id="' . esc_attr( $id ) . '" name="' . esc_attr( $prefix . '[' . $key . ']' ) . '">' . esc_textarea( $entry[ $key ] ) . '</textarea></p><label><input type="hidden" name="' . esc_attr( $prefix . '[' . $key . '_enabled]' ) . '" value="0"><input type="checkbox" name="' . esc_attr( $prefix . '[' . $key . '_enabled]' ) . '" value="1" ' . checked( $entry[ $key . '_enabled' ], true, false ) . '> ';
		/* translators: %s: Feature or asset name. */
		echo esc_html( sprintf( __( 'Enable %s', 'clientharbor' ), $label ) ) . '</label>';
	}
	echo '<p><button type="button" class="button" data-clientharbor-remove-row>' . esc_html__( 'Remove Entry', 'clientharbor' ) . '</button></p></fieldset>';
}

clientharbor_register_settings_module(
	'code',
	array(
		'enabled' => false,
		'entries' => array(),
	),
	'clientharbor_code_validate'
);
add_action( 'admin_enqueue_scripts', 'clientharbor_code_admin_assets', 30 );
add_action( 'login_enqueue_scripts', 'clientharbor_code_login_assets', 30 );
add_action( 'admin_notices', 'clientharbor_code_policy_notice' );
add_action( 'clientharbor_render_advanced_custom-code', 'clientharbor_code_render' );
/**
 * Renders an explicitly requested unsaved trusted-code study without persistence.
 *
 * This is a separate author document, not an authorization sandbox. Deliberately
 * trusted JavaScript can act within its current viewer document.
 *
 * @since 1.0.0
 */
function clientharbor_code_preview() {
	if ( ! clientharbor_can_author_code() || ! clientharbor_code_author_allowed( get_current_user_id() ) || clientharbor_branding_recovery() ) {
		wp_die( esc_html__( 'You cannot preview executable code.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'clientharbor_code_preview', 'clientharbor_code_preview_nonce' );
	$request_fields = filter_input( INPUT_POST, 'clientharbor_settings', FILTER_UNSAFE_RAW, FILTER_REQUIRE_ARRAY );
	$incoming       = is_array( $request_fields ) ? $request_fields : array();
	$validated      = clientharbor_code_validate( $incoming, clientharbor_get_settings( 'code' ) );
	if ( is_wp_error( $validated ) ) {
		wp_die( esc_html( $validated->get_error_message() ), '', array( 'response' => 400 ) );
	}
	$payload = array(
		'author'  => get_current_user_id(),
		'entries' => array(),
	);
	foreach ( $validated['entries'] as $index => $entry ) {
		$selector = '#clientharbor-code-preview-' . $index;
		$css      = clientharbor_code_scope_css( $entry['css'], $selector );
		if ( is_wp_error( $css ) ) {
			wp_die( esc_html( $css->get_error_message() ), '', array( 'response' => 400 ) );
		}
		$payload['entries'][ $index ] = array(
			'css'         => $css,
			'js'          => clientharbor_code_javascript( $entry['js'], $selector ),
			'css_enabled' => $entry['css_enabled'],
			'js_enabled'  => $entry['js_enabled'],
		);
	}
	$ticket = clientharbor_asset_snapshot(
		'code-preview',
		$payload,
		array(
			'record_id'       => 0,
			'source_revision' => '',
			'preview'         => true,
		)
	);
	if ( is_wp_error( $ticket ) ) {
		wp_die( esc_html__( 'The code preview could not be prepared. Open a new preview and try again.', 'clientharbor' ), '', array( 'response' => 503 ) );
	}
	nocache_headers();
	header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
	echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html__( 'Unsaved Custom Code Preview', 'clientharbor' ) . '</title></head><body><h1>' . esc_html__( 'Unsaved Custom Code Preview', 'clientharbor' ) . '</h1><p>' . esc_html__( 'Illustrative author preview. No settings were saved. The root parameter helps select this sample; trusted JavaScript has access to this entire document.', 'clientharbor' ) . '</p>';
	foreach ( $payload['entries'] as $index => $entry ) {
		echo '<section id="clientharbor-code-preview-' . esc_attr( $index ) . '"><h2>' . esc_html__( 'Sample content', 'clientharbor' ) . '</h2><p>' . esc_html__( 'Use :scope for the root CSS selector or root for the JavaScript container parameter.', 'clientharbor' ) . '</p><button type="button">' . esc_html__( 'Sample Action', 'clientharbor' ) . '</button></section>';
		$identity = array(
			'ticket' => $ticket,
			'entry'  => $index,
		);
		$handle   = 'clientharbor-code-preview-' . $index;
		foreach ( array( 'css', 'js' ) as $format ) {
			if ( ! $entry[ $format . '_enabled' ] || '' === $entry[ $format ] ) {
				continue;
			}
			$result = clientharbor_enqueue_asset( $handle, 'code-preview', $format, $identity, array(), false );
			if ( is_wp_error( $result ) ) {
				echo '<p role="status">' . esc_html__( 'This preview asset is unavailable. Open a new preview and try again.', 'clientharbor' ) . '</p>';
			} elseif ( 'css' === $format ) {
				wp_print_styles( $handle );
			} else {
				wp_print_scripts( $handle );
			}
		}
	}
	echo '</body></html>';
	exit;
}

add_action( 'admin_post_clientharbor_code_preview', 'clientharbor_code_preview' );

clientharbor_register_asset_provider( 'code', 'clientharbor_code_asset_payload' );
clientharbor_register_asset_provider( 'code-preview', 'clientharbor_code_preview_asset_payload' );
