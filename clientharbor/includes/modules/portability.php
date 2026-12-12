<?php
/**
 * Selective versioned workspace portability with preflight and scoped rollback.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Lists settings eligible for customer-controlled configuration transfer.
 *
 * @since 1.0.0
 * @return array Registered module keys and readable labels.
 */
function clientharbor_portability_modules() {
	$labels = array(
		'dashboard'     => __( 'Dashboard', 'clientharbor' ),
		'pages'         => __( 'Admin pages', 'clientharbor' ),
		'navigation'    => __( 'Navigation', 'clientharbor' ),
		'toolbar'       => __( 'Toolbar', 'clientharbor' ),
		'search'        => __( 'Search', 'clientharbor' ),
		'branding'      => __( 'Admin branding', 'clientharbor' ),
		'login'         => __( 'Login branding', 'clientharbor' ),
		'routes'        => __( 'Login and routes', 'clientharbor' ),
		'productivity'  => __( 'Editing controls', 'clientharbor' ),
		'text'          => __( 'Text substitutions', 'clientharbor' ),
		'help'          => __( 'Help and onboarding', 'clientharbor' ),
		'support'       => __( 'Support form and sender', 'clientharbor' ),
		'email_wrapper' => __( 'Email appearance', 'clientharbor' ),
		'smtp'          => __( 'SMTP configuration without credential', 'clientharbor' ),
		'mail_log'      => __( 'Mail history preferences without history', 'clientharbor' ),
		'code'          => __( 'Trusted custom code', 'clientharbor' ),
	);
	return array_intersect_key( $labels, $GLOBALS['clientharbor_settings_modules'] ?? array() );
}

/**
 * Produces a consistent useful validation failure.
 *
 * @since 1.0.0
 * @return WP_Error Invalid transfer error.
 */
function clientharbor_portability_invalid() {
	return new WP_Error( 'clientharbor_portability_invalid', __( 'Use a complete supported ClientHarbor workspace JSON file with valid selected scopes and mappings.', 'clientharbor' ) );
}

/**
 * Validates bounded selection keys without accepting arbitrary registry entries.
 *
 * @since 1.0.0
 * @param array $selection Explicit selected module and record keys.
 * @return array|WP_Error Normalized selection or error.
 */
function clientharbor_portability_selection( $selection ) {
	if ( ! is_array( $selection ) || array_diff( array_keys( $selection ), array( 'settings', 'records' ) ) || ! isset( $selection['settings'], $selection['records'] ) || ! is_array( $selection['settings'] ) || ! is_array( $selection['records'] ) || 100 < count( $selection['records'] ) ) {
		return clientharbor_portability_invalid();
	}
	foreach ( array_merge( $selection['settings'], $selection['records'] ) as $key ) {
		if ( ! is_string( $key ) || ! preg_match( '/^[a-zA-Z0-9_-]{1,200}$/D', $key ) ) {
			return clientharbor_portability_invalid();
		}
	}
	if ( array_diff( $selection['settings'], array_keys( clientharbor_portability_modules() ) ) ) {
		return clientharbor_portability_invalid();
	}
	return array(
		'settings' => array_values( array_unique( $selection['settings'] ) ),
		'records'  => array_values( array_unique( $selection['records'] ) ),
	);
}

/**
 * Adds one existing account as an opaque source reference, never authority.
 *
 * @since 1.0.0
 * @param int   $id Source account.
 * @param array $references Export reference accumulator.
 * @return string Opaque mapping key.
 */
function clientharbor_portability_user_reference( $id, &$references ) {
	foreach ( $references['users'] as $key => $reference ) {
		if ( $id === $reference['source'] ) {
			return $key;
		}
	}
	$user                        = get_userdata( $id );
	$key                         = 'user-' . ( count( $references['users'] ) + 1 );
	$references['users'][ $key ] = array(
		'source' => $id,
		'label'  => $user ? $user->display_name : __( 'Unavailable source account', 'clientharbor' ),
	);
	return $key;
}

/**
 * Adds a local media reference without copying or fetching a file.
 *
 * @since 1.0.0
 * @param int   $id Source attachment.
 * @param array $references Export references.
 * @return string Opaque reference key.
 */
function clientharbor_portability_media_reference( $id, &$references ) {
	$key = 'media-' . $id;
	if ( ! isset( $references['media'][ $key ] ) ) {
		$references['media'][ $key ] = array(
			'source'   => $id,
			'url'      => (string) wp_get_attachment_url( $id ),
			'label'    => get_the_title( $id ),
			'type'     => wp_attachment_is_image( $id ) ? 'image' : 'video',
			'variants' => array(),
		);
	}
	return $key;
}

/**
 * Identifies selected known image setting names.
 *
 * @since 1.0.0
 * @return string[] Image field names.
 */
function clientharbor_portability_image_fields() {
	return array( 'logo_admin', 'logo_compact', 'logo_editor', 'logo_toolbar', 'logo_dark', 'favicon', 'logo', 'background_image' );
}

/**
 * Converts stored references into explicit portable references.
 *
 * @since 1.0.0
 * @param mixed  $value Source value.
 * @param array  $references Export accumulator.
 * @param string $key Optional. Current field. Default empty.
 * @return mixed Portable value.
 */
function clientharbor_portability_pack( $value, &$references, $key = '' ) {
	if ( is_array( $value ) ) {
		if ( isset( $value['all'], $value['roles'], $value['users'] ) && is_bool( $value['all'] ) && is_array( $value['users'] ) ) {
			$value['users'] = array_map(
				static function ( $id ) use ( &$references ) {
					return clientharbor_portability_user_reference( (int) $id, $references );
				},
				$value['users']
			);
			return $value;
		}
		if ( 'except_users' === $key ) {
			return array_map(
				static function ( $id ) use ( &$references ) {
					return clientharbor_portability_user_reference( (int) $id, $references );
				},
				$value
			);
		}
		foreach ( $value as $child_key => $child ) {
			if ( 'author' === $child_key ) {
				unset( $value[ $child_key ] );
				continue;
			}
			$value[ $child_key ] = clientharbor_portability_pack( $child, $references, (string) $child_key );
		}
		return $value;
	}
	if ( in_array( $key, array( 'start_record', 'help_record', 'record_id' ), true ) && is_int( $value ) && 0 < $value ) {
		$record = clientharbor_get_record( $value );
		return array( 'record' => is_wp_error( $record ) ? '' : $record['slug'] );
	}
	if ( in_array( $key, clientharbor_portability_image_fields(), true ) && is_int( $value ) && 0 < $value ) {
		return array( 'media' => clientharbor_portability_media_reference( $value, $references ) );
	}
	if ( is_string( $value ) ) {
		preg_match_all( '~https?://[^\s"\'<>\\\\]+~', html_entity_decode( $value, ENT_QUOTES, 'UTF-8' ), $matches );
		foreach ( $matches[0] as $url ) {
			$id = attachment_url_to_postid( $url );
			if ( ! $id ) {
				$original = preg_replace( '/-\d+x\d+(?=\.[^.]+$)/', '', $url );
				$id       = attachment_url_to_postid( $original );
			}
			if ( $id ) {
				$reference_key = clientharbor_portability_media_reference( $id, $references );
				if ( $url !== $references['media'][ $reference_key ]['url'] ) {
					$references['media'][ $reference_key ]['variants'][] = $url;
					$references['media'][ $reference_key ]['variants']   = array_values( array_unique( $references['media'][ $reference_key ]['variants'] ) );
				}
			}
		}
	}
	return $value;
}

/**
 * Builds selected settings and owned entities without private runtime state.
 *
 * @since 1.0.0
 * @param array $selection Settings keys and stable record slugs.
 * @return array|WP_Error Versioned payload or authorization/source error.
 */
function clientharbor_export_workspace( $selection ) {
	if ( ! clientharbor_can_manage() ) {
		return new WP_Error( 'clientharbor_forbidden', __( 'You cannot export this workspace.', 'clientharbor' ) );
	}
	$selection = clientharbor_portability_selection( $selection );
	if ( is_wp_error( $selection ) ) {
		return $selection;
	}
	$references = array(
		'users' => array(),
		'media' => array(),
	);
	$payload    = array(
		'format'     => 'clientharbor-workspace',
		'version'    => 1,
		'origin'     => array(
			'home'  => home_url( '/' ),
			'admin' => admin_url( '/' ),
		),
		'settings'   => array(),
		'records'    => array(),
		'references' => array(),
	);
	foreach ( $selection['settings'] as $module ) {
		$payload['settings'][ $module ] = clientharbor_portability_pack( clientharbor_get_settings( $module ), $references );
	}
	$available = array_merge( clientharbor_get_records( 'dashboard' ), clientharbor_get_records( 'page' ) );
	$found     = array();
	foreach ( $available as $record ) {
		if ( ! in_array( $record['slug'], $selection['records'], true ) ) {
			continue;
		}
		$found[] = $record['slug'];
		$builder = null;
		if ( 'elementor' === $record['content_mode'] ) {
			$builder = clientharbor_elementor_export_source( $record['id'] );
			if ( is_wp_error( $builder ) ) {
				return $builder;
			}
			$builder = clientharbor_portability_pack( $builder, $references );
		}
		unset( $record['id'] );
		$payload['records'][] = array(
			'record'  => clientharbor_portability_pack( $record, $references ),
			'builder' => $builder,
		);
	}
	if ( array_diff( $selection['records'], $found ) ) {
		return clientharbor_portability_invalid();
	}
	foreach ( $references['users'] as &$reference ) {
		unset( $reference['source'] );
	}
	unset( $reference );
	$payload['references'] = $references;
	$valid                 = clientharbor_portability_envelope( $payload );
	return is_wp_error( $valid ) ? $valid : $payload;
}

/**
 * Checks the complete envelope before any selected scope can be applied.
 *
 * @since 1.0.0
 * @param mixed $payload Decoded JSON object.
 * @return true|WP_Error Whether bounded versioned input is accepted.
 */
function clientharbor_portability_envelope( $payload ) {
	$keys = array( 'format', 'version', 'origin', 'settings', 'records', 'references' );
	if ( ! is_array( $payload ) || array_diff( array_keys( $payload ), $keys ) || array_diff( $keys, array_keys( $payload ) ) || 'clientharbor-workspace' !== $payload['format'] || 1 !== $payload['version'] || ! is_array( $payload['origin'] ) || ! is_array( $payload['settings'] ) || ! is_array( $payload['records'] ) || ! array_is_list( $payload['records'] ) || ! is_array( $payload['references'] ) || 100 < count( $payload['records'] ) || 2000000 < strlen( (string) wp_json_encode( $payload ) ) ) {
		return clientharbor_portability_invalid();
	}
	if ( array_diff( array_keys( $payload['origin'] ), array( 'home', 'admin' ) ) || ! isset( $payload['origin']['home'], $payload['origin']['admin'] ) ) {
		return clientharbor_portability_invalid();
	}
	foreach ( $payload['origin'] as $url ) {
		if ( ! is_string( $url ) || ! wp_http_validate_url( $url ) ) {
			// Parse the supplied origin without fetching it.
			$parts = is_string( $url ) ? wp_parse_url( $url ) : false;
			if ( ! is_array( $parts ) || ! isset( $parts['scheme'], $parts['host'] ) || ! in_array( $parts['scheme'], array( 'http', 'https' ), true ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
				return clientharbor_portability_invalid();
			}
		}
	}
	if ( array_diff( array_keys( $payload['settings'] ), array_keys( clientharbor_portability_modules() ) ) || array_diff( array_keys( $payload['references'] ), array( 'users', 'media' ) ) || ! isset( $payload['references']['users'], $payload['references']['media'] ) || ! is_array( $payload['references']['users'] ) || ! is_array( $payload['references']['media'] ) || 500 < count( $payload['references']['users'] ) || 500 < count( $payload['references']['media'] ) ) {
		return clientharbor_portability_invalid();
	}
	$slugs = array();
	foreach ( $payload['records'] as $entry ) {
		if ( ! is_array( $entry ) || array_diff( array_keys( $entry ), array( 'record', 'builder' ) ) || ! isset( $entry['record'] ) || ! array_key_exists( 'builder', $entry ) || ! is_array( $entry['record'] ) ) {
			return clientharbor_portability_invalid();
		}
		$record      = $entry['record'];
		$record_keys = array_diff( array_keys( clientharbor_record_defaults() ), array( 'id' ) );
		if ( array_diff( array_keys( $record ), $record_keys ) || array_diff( $record_keys, array_keys( $record ) ) || ! is_string( $record['slug'] ) || '' === $record['slug'] || sanitize_title( $record['slug'] ) !== $record['slug'] || isset( $slugs[ $record['slug'] ] ) || ! is_string( $record['title'] ) || ! is_string( $record['content'] ) || ! in_array( $record['kind'], array( 'dashboard', 'page' ), true ) || ! in_array( $record['content_mode'], array( 'widgets', 'blocks', 'elementor', 'html', 'link', 'frame' ), true ) ) {
			return clientharbor_portability_invalid();
		}
		$slugs[ $record['slug'] ] = true;
		if ( 'elementor' === $record['content_mode'] ) {
			$builder = $entry['builder'];
			if ( ! is_array( $builder ) || array_diff( array_keys( $builder ), array( 'version', 'builder', 'elements', 'settings' ) ) || ! isset( $builder['version'], $builder['builder'], $builder['elements'], $builder['settings'] ) || 1 !== $builder['version'] || 'elementor' !== $builder['builder'] || ! is_array( $builder['elements'] ) || ! is_array( $builder['settings'] ) ) {
				return clientharbor_portability_invalid();
			}
		} elseif ( null !== $entry['builder'] ) {
			return clientharbor_portability_invalid();
		}
	}
	foreach ( $payload['settings'] as $module => $values ) {
		if ( ! is_array( $values ) || array_diff( array_keys( $values ), array_keys( $GLOBALS['clientharbor_settings_modules'][ $module ]['defaults'] ) ) || array_diff( array_keys( $GLOBALS['clientharbor_settings_modules'][ $module ]['defaults'] ), array_keys( $values ) ) ) {
			return clientharbor_portability_invalid();
		}
	}
	foreach ( $payload['references'] as $type => $references ) {
		foreach ( $references as $key => $reference ) {
			$allowed = 'users' === $type ? array( 'label' ) : array( 'source', 'url', 'label', 'type', 'variants' );
			if ( ! is_string( $key ) || ! preg_match( '/^' . ( 'users' === $type ? 'user' : 'media' ) . '-[a-zA-Z0-9_-]{1,80}$/D', $key ) || ! is_array( $reference ) || array_diff( array_keys( $reference ), $allowed ) || ! isset( $reference['label'] ) || ! is_string( $reference['label'] ) || 5000 < strlen( $reference['label'] ) ) {
				return clientharbor_portability_invalid();
			}
			if ( 'media' === $type && ( ! isset( $reference['source'], $reference['url'], $reference['type'] ) || ! in_array( $reference['type'], array( 'image', 'video' ), true ) || ! is_int( $reference['source'] ) || 1 > $reference['source'] || ! is_string( $reference['url'] ) || 2000 < strlen( $reference['url'] ) || ! esc_url_raw( $reference['url'], array( 'http', 'https' ) ) ) ) {
				return clientharbor_portability_invalid();
			}
			if ( 'media' === $type ) {
				if ( ! isset( $reference['variants'] ) || ! is_array( $reference['variants'] ) || 100 < count( $reference['variants'] ) ) {
					return clientharbor_portability_invalid();
				}
				foreach ( $reference['variants'] as $variant ) {
					if ( ! is_string( $variant ) || 2000 < strlen( $variant ) || ! esc_url_raw( $variant, array( 'http', 'https' ) ) ) {
						return clientharbor_portability_invalid();
					}
				}
			}
		}
	}
	return true;
}

/**
 * Validates explicit existing mappings without using source numeric authority.
 *
 * @since 1.0.0
 * @param array $mapping Existing local target account and image choices.
 * @param array $references Source references.
 * @return array|WP_Error Typed mappings or error.
 */
function clientharbor_portability_mapping( $mapping, $references ) {
	if ( ! is_array( $mapping ) || array_diff( array_keys( $mapping ), array( 'users', 'media' ) ) ) {
		return clientharbor_portability_invalid();
	}
	$result = array(
		'users' => array(),
		'media' => array(),
	);
	foreach ( $result as $type => $unused ) {
		$submitted = $mapping[ $type ] ?? array();
		if ( ! is_array( $submitted ) || array_diff( array_keys( $submitted ), array_keys( $references[ $type ] ) ) ) {
			return clientharbor_portability_invalid();
		}
		foreach ( $submitted as $key => $id ) {
			if ( ! is_int( $id ) || 0 > $id ) {
				return clientharbor_portability_invalid();
			}
			if ( 0 < $id && ( 'users' === $type ? ! get_userdata( $id ) : ( ( 'image' === $references['media'][ $key ]['type'] ? ! wp_attachment_is_image( $id ) : ! str_starts_with( (string) get_post_mime_type( $id ), 'video/' ) ) || ! clientharbor_editor_url_allowed( (string) wp_get_attachment_url( $id ), true ) ) ) ) {
				return clientharbor_portability_invalid();
			}
			$result[ $type ][ $key ] = $id;
		}
	}
	return $result;
}

/**
 * Resolves explicit portable audiences; one missing constraint denies the whole audience.
 *
 * @since 1.0.0
 * @param array $audience Portable audience.
 * @param array $context Validated import context.
 * @param array $warnings Warning accumulator.
 * @return array|WP_Error Existing local audience or a shape error.
 */
function clientharbor_portability_audience( $audience, $context, &$warnings ) {
	if ( array_diff( array_keys( $audience ), array( 'all', 'roles', 'users' ) ) || ! isset( $audience['all'], $audience['roles'], $audience['users'] ) || ! is_bool( $audience['all'] ) || ! is_array( $audience['roles'] ) || ! is_array( $audience['users'] ) ) {
		return clientharbor_portability_invalid();
	}
	$unresolved = false;
	$users      = array();
	foreach ( $audience['roles'] as $role ) {
		if ( ! is_string( $role ) ) {
			return clientharbor_portability_invalid();
		}
		if ( ! wp_roles()->is_role( $role ) ) {
			$unresolved = true;
		}
	}
	foreach ( $audience['users'] as $key ) {
		if ( ! is_string( $key ) || ! isset( $context['references']['users'][ $key ] ) ) {
			return clientharbor_portability_invalid();
		}
		if ( empty( $context['mapping']['users'][ $key ] ) ) {
			$unresolved = true;
		} else {
			$users[] = $context['mapping']['users'][ $key ];
		}
	}
	if ( $unresolved ) {
		$warnings[] = __( 'An audience role or explicit account mapping is unavailable. Its content stays inactive with an empty audience.', 'clientharbor' );
		return array(
			'all'   => false,
			'roles' => array(),
			'users' => array(),
		);
	}
	return clientharbor_validate_audience(
		array(
			'all'   => $audience['all'],
			'roles' => $audience['roles'],
			'users' => $users,
		)
	);
}

/**
 * Clears or remaps original local media markup without remote file retrieval.
 *
 * @since 1.0.0
 * @param string $html Original markup.
 * @param array  $context Validated source references and local mappings.
 * @param array  $warnings Warning accumulator.
 * @return string Markup with explicit mapped local media only.
 */
function clientharbor_portability_media_html( $html, $context, &$warnings ) {
	if ( ! str_contains( $html, '<' ) ) {
		return $html;
	}
	$tags = new WP_HTML_Tag_Processor( $html );
	while ( $tags->next_tag() ) {
		foreach ( array( 'src', 'poster' ) as $attribute ) {
			$url = $tags->get_attribute( $attribute );
			if ( ! is_string( $url ) ) {
				continue;
			}
			$found = false;
			foreach ( $context['references']['media'] as $reference_key => $reference ) {
				if ( ! in_array( html_entity_decode( $url, ENT_QUOTES, 'UTF-8' ), array_merge( array( $reference['url'] ), $reference['variants'] ), true ) ) {
					continue;
				}
				$found = true;
				$id    = $context['mapping']['media'][ $reference_key ] ?? 0;
				if ( $id ) {
					$tags->set_attribute( $attribute, (string) wp_get_attachment_url( $id ) );
				} else {
					$tags->remove_attribute( $attribute );
					$warnings[] = __( 'A media reference is unresolved. Its file reference was cleared and affected content stays inactive.', 'clientharbor' );
				}
				break;
			}
			if ( ! $found ) {
				$tags->remove_attribute( $attribute );
				$warnings[] = __( 'An undeclared media reference was cleared. Review the inactive content and choose a local Media Library file.', 'clientharbor' );
			}
		}
		// Responsive variants are derived from the selected target attachment.
		$tags->remove_attribute( 'srcset' );
		$tags->remove_attribute( 'sizes' );
	}
	return $tags->get_updated_html();
}

/**
 * Rewrites known media URLs and local site bases without making remote requests.
 *
 * @since 1.0.0
 * @param string $text Original string.
 * @param array  $context Validated mapping context.
 * @param array  $warnings Warning accumulator.
 * @return string Rebased source.
 */
function clientharbor_portability_rebase( $text, $context, &$warnings ) {
	$text    = clientharbor_portability_media_html( $text, $context, $warnings );
	$replace = array();
	foreach ( $context['references']['media'] as $key => $reference ) {
		$id = $context['mapping']['media'][ $key ] ?? 0;
		if ( false !== strpos( $text, $reference['url'] ) ) {
			if ( ! $id ) {
				$warnings[] = __( 'A Media Library reference is unresolved. The affected content stays inactive; no file was downloaded.', 'clientharbor' );
			}
			$replace[ $reference['url'] ] = $id ? (string) wp_get_attachment_url( $id ) : '';
		}
		foreach ( $reference['variants'] as $variant ) {
			if ( false !== strpos( $text, $variant ) ) {
				if ( ! $id ) {
					$warnings[] = __( 'A responsive media reference is unresolved. The affected content stays inactive.', 'clientharbor' );
				}
				$replace[ $variant ] = $id ? (string) wp_get_attachment_url( $id ) : '';
			}
		}
		if ( preg_match( '/\bwp-image-' . $reference['source'] . '\b/', $text ) ) {
			$text = preg_replace( '/\bwp-image-' . $reference['source'] . '\b/', 'wp-image-' . $id, $text );
		}
	}
	$replace[ $context['origin']['admin'] ] = admin_url( '/' );
	$replace[ $context['origin']['home'] ]  = home_url( '/' );
	uksort(
		$replace,
		static function ( $left, $right ) {
			return strlen( $right ) <=> strlen( $left );
		}
	);
	return strtr( $text, $replace );
}

/**
 * Resolves typed portable references while retaining future owned slug references.
 *
 * @since 1.0.0
 * @param mixed  $value Portable source.
 * @param array  $context Validated import context.
 * @param array  $warnings Warning accumulator.
 * @param string $key Optional. Field name. Default empty.
 * @return mixed|WP_Error Resolved source or shape error.
 */
function clientharbor_portability_unpack( $value, $context, &$warnings, $key = '' ) {
	if ( '__globals__' === $key && is_array( $value ) && array() !== $value ) {
		$warnings[] = __( 'An external builder global-style reference was cleared. The affected layout stays inactive until its local styles are reviewed.', 'clientharbor' );
		return array();
	}
	$original_media = is_array( $value ) && isset( $value['id'], $value['url'] ) && is_int( $value['id'] ) && is_string( $value['url'] ) ? $value : null;
	if ( in_array( $key, array_merge( array( 'start_record', 'help_record', 'record_id' ), clientharbor_portability_image_fields() ), true ) && is_int( $value ) && 0 < $value ) {
		return clientharbor_portability_invalid();
	}
	if ( is_array( $value ) ) {
		if ( array( 'record' ) === array_keys( $value ) ) {
			if ( ! is_string( $value['record'] ) || ! isset( $context['records'][ $value['record'] ] ) ) {
				$warnings[] = __( 'An owned page or code target is unavailable. Its reference was cleared.', 'clientharbor' );
				return 0;
			}
			return array( 'record' => $value['record'] );
		}
		if ( array( 'media' ) === array_keys( $value ) ) {
			if ( ! is_string( $value['media'] ) || ! isset( $context['references']['media'][ $value['media'] ] ) ) {
				return clientharbor_portability_invalid();
			}
			$id = $context['mapping']['media'][ $value['media'] ] ?? 0;
			if ( ! $id ) {
				$warnings[] = __( 'An image mapping is unavailable. Its image was cleared and affected content stays inactive.', 'clientharbor' );
			}
			return $id;
		}
		if ( isset( $value['all'], $value['roles'], $value['users'] ) ) {
			return clientharbor_portability_audience( $value, $context, $warnings );
		}
		if ( 'except_users' === $key ) {
			$ids = array();
			foreach ( $value as $reference ) {
				if ( ! is_string( $reference ) || ! isset( $context['references']['users'][ $reference ] ) ) {
					return clientharbor_portability_invalid();
				}
				$id = $context['mapping']['users'][ $reference ] ?? 0;
				if ( ! $id ) {
					$warnings[] = __( 'A navigation exception account is unresolved. Navigation stays disabled until reviewed.', 'clientharbor' );
				} else {
					$ids[] = $id;
				}
			}
			return $ids;
		}
		foreach ( $value as $child_key => $child ) {
			if ( 'author' === $child_key ) {
				return clientharbor_portability_invalid();
			}
			$value[ $child_key ] = clientharbor_portability_unpack( $child, $context, $warnings, (string) $child_key );
			if ( is_wp_error( $value[ $child_key ] ) ) {
				return $value[ $child_key ];
			}
		}
		if ( null !== $original_media ) {
			$found = false;
			foreach ( $context['references']['media'] as $reference_key => $reference ) {
				if ( $original_media['id'] === $reference['source'] || in_array( $original_media['url'], array_merge( array( $reference['url'] ), $reference['variants'] ), true ) ) {
					$value['id'] = $context['mapping']['media'][ $reference_key ] ?? 0;
					$found       = true;
					break;
				}
			}
			if ( ! $found ) {
				$value['id'] = 0;
				$warnings[]  = __( 'An undeclared builder image was cleared. Review the inactive content.', 'clientharbor' );
			}
			if ( 0 === $value['id'] ) {
				unset( $value['url'] );
			}
		}

		return $value;
	}
	return is_string( $value ) ? clientharbor_portability_rebase( $value, $context, $warnings ) : $value;
}

/**
 * Resolves already validated owned slug placeholders to current target identities.
 *
 * @since 1.0.0
 * @param mixed $value Validated source.
 * @param array $ids Stable slug to existing target identity.
 * @return mixed Resolved values.
 */
function clientharbor_portability_record_ids( $value, $ids ) {
	if ( is_array( $value ) ) {
		if ( array( 'record' ) === array_keys( $value ) ) {
			return $ids[ $value['record'] ] ?? 0;
		}
		foreach ( $value as $key => $child ) {
			$value[ $key ] = clientharbor_portability_record_ids( $child, $ids );
		}
	}
	return $value;
}

/**
 * Maps original native Image block IDs while preserving parsed block structure.
 *
 * @since 1.0.0
 * @param array $blocks Parsed original blocks.
 * @param array $context Validated mapping context.
 * @return array Remapped blocks.
 */
function clientharbor_portability_blocks( $blocks, $context ) {
	foreach ( $blocks as &$block ) {
		if ( in_array( $block['blockName'], array( 'core/image', 'core/video' ), true ) && isset( $block['attrs']['id'] ) ) {
			$found = false;
			foreach ( $context['references']['media'] as $key => $reference ) {
				if ( $reference['source'] === $block['attrs']['id'] ) {
					$block['attrs']['id'] = $context['mapping']['media'][ $key ] ?? 0;
					$found                = true;
					break;
				}
			}
			if ( ! $found ) {
				$block['attrs']['id'] = 0;
			}
		}
		$block['innerBlocks'] = clientharbor_portability_blocks( $block['innerBlocks'], $context );
	}
	unset( $block );
	return $blocks;
}

/**
 * Fingerprints only owned state touched by a previewed import.
 *
 * @since 1.0.0
 * @param array $modules Selected module keys.
 * @param array $records Existing target records.
 * @return string Current state fingerprint.
 */
function clientharbor_portability_fingerprint( $modules, $records ) {
	$state = array(
		'settings' => array(),
		'records'  => array(),
	);
	foreach ( $modules as $module ) {
		$state['settings'][ $module ] = get_option( 'clientharbor_' . $module, null );
	}
	foreach ( $records as $slug => $id ) {
		$post       = get_page_by_path( $slug, OBJECT, 'clientharbor_layout' );
		$current_id = $post && 'trash' !== $post->post_status ? (int) $post->ID : 0;
		if ( $current_id !== $id ) {
			$state['records'][ $slug ] = array( 'changed_identity' => $current_id );
			continue;
		}
		$state['records'][ $slug ] = $id ? clientharbor_get_record( $id ) : null;
		if ( is_wp_error( $state['records'][ $slug ] ) ) {
			$state['records'][ $slug ] = array( 'unavailable' => $id );
			continue;
		}
		if ( $id && 'elementor' === $state['records'][ $slug ]['content_mode'] ) {
			$state['records'][ $slug ]['builder'] = clientharbor_elementor_export_source( $id );
		}
	}
	return hash( 'sha256', (string) wp_json_encode( $state ) );
}

/**
 * Validates a module against its owner, including future owned code references.
 *
 * @since 1.0.0
 * @param string $module Registered selected module.
 * @param array  $data Resolved settings with explicit slug placeholders.
 * @param array  $context Complete planned records and existing identities.
 * @return array|WP_Error Complete validation result.
 */
function clientharbor_portability_validate_module( $module, $data, $context ) {
	$prepared = clientharbor_portability_record_ids( $data, $context['ids'] );
	if ( 'code' === $module ) {
		if ( ! clientharbor_can_author_code() || ( defined( 'DISALLOW_UNFILTERED_HTML' ) && DISALLOW_UNFILTERED_HTML ) ) {
			return new WP_Error( 'clientharbor_import_code_forbidden', __( 'Importing custom code requires settings management, unfiltered HTML permission and a site policy that permits it.', 'clientharbor' ) );
		}
		foreach ( $data['entries'] ?? array() as $index => $entry ) {
			if ( isset( $entry['record_id']['record'] ) ) {
				$prepared['entries'][ $index ]['record_id'] = $entry['record_id']['record'];
			}
		}
		return clientharbor_code_validate( $prepared, clientharbor_get_settings( $module ), $context['records'] );
	}
	foreach ( array( 'start_record', 'help_record' ) as $field ) {
		if ( isset( $data[ $field ]['record'] ) && 'page' !== $context['records'][ $data[ $field ]['record'] ]['kind'] ) {
			return clientharbor_portability_invalid();
		}
	}
	return call_user_func( $GLOBALS['clientharbor_settings_modules'][ $module ]['validator'], $prepared, clientharbor_get_settings( $module ) );
}

/**
 * Finds only explicit owned record references needed by selected settings.
 *
 * @since 1.0.0
 * @param mixed $value Validated settings tree.
 * @return string[] Required stable slugs.
 */
function clientharbor_portability_reference_slugs( $value ) {
	if ( ! is_array( $value ) ) {
		return array();
	}
	if ( array( 'record' ) === array_keys( $value ) ) {
		return array( $value['record'] );
	}
	$slugs = array();
	foreach ( $value as $child ) {
		$slugs = array_merge( $slugs, clientharbor_portability_reference_slugs( $child ) );
	}
	return array_values( array_unique( $slugs ) );
}

/**
 * Fully preflights selected configuration and original source without writes.
 *
 * @since 1.0.0
 * @param array  $payload Complete decoded versioned workspace.
 * @param array  $selection Selected modules and stable record slugs.
 * @param array  $mapping Explicit existing-user and media mappings.
 * @param string $mode Optional. Update or skip existing owned slugs. Default update.
 * @return array|WP_Error Validated preview plan or error.
 */
function clientharbor_preview_import( $payload, $selection, $mapping = array(), $mode = 'update' ) {
	if ( ! clientharbor_can_manage() ) {
		return new WP_Error( 'clientharbor_forbidden', __( 'You cannot import this workspace.', 'clientharbor' ) );
	}
	$valid     = clientharbor_portability_envelope( $payload );
	$selection = clientharbor_portability_selection( $selection );
	if ( is_wp_error( $valid ) || is_wp_error( $selection ) || ! in_array( $mode, array( 'update', 'skip' ), true ) ) {
		return is_wp_error( $valid ) ? $valid : clientharbor_portability_invalid();
	}
	$mapping = clientharbor_portability_mapping( $mapping, $payload['references'] );
	if ( is_wp_error( $mapping ) || array_diff( $selection['settings'], array_keys( $payload['settings'] ) ) ) {
		return clientharbor_portability_invalid();
	}
	$context = array(
		'origin'     => $payload['origin'],
		'references' => $payload['references'],
		'mapping'    => $mapping,
		'records'    => array(),
		'ids'        => array(),
	);
	$entries = array();
	foreach ( $payload['records'] as $entry ) {
		$slug             = $entry['record']['slug'];
		$entries[ $slug ] = $entry;
		$target           = get_page_by_path( $slug, OBJECT, 'clientharbor_layout' );
		if ( $target && 'trash' === $target->post_status ) {
			if ( in_array( $slug, $selection['records'], true ) ) {
				return new WP_Error( 'clientharbor_import_trashed_slug', __( 'A selected slug belongs to a trashed workspace item. Restore or rename it before importing.', 'clientharbor' ) );
			}
			$target = null;
		}
		$context['ids'][ $slug ]     = $target ? (int) $target->ID : 0;
		$context['records'][ $slug ] = $entry['record'];
		if ( $target && ! in_array( $slug, $selection['records'], true ) ) {
			$context['records'][ $slug ] = clientharbor_get_record( (int) $target->ID );
		}
	}
	if ( array_diff( $selection['records'], array_keys( $entries ) ) ) {
		return clientharbor_portability_invalid();
	}
	foreach ( $context['records'] as $slug => $record ) {
		if ( ! in_array( $slug, $selection['records'], true ) && 0 === $context['ids'][ $slug ] ) {
			unset( $context['records'][ $slug ], $context['ids'][ $slug ] );
		}
	}
	// References may legitimately target an existing owned item omitted from the file.
	foreach ( array_merge( clientharbor_get_records( 'dashboard' ), clientharbor_get_records( 'page' ) ) as $record ) {
		if ( ! isset( $context['records'][ $record['slug'] ] ) ) {
			$context['records'][ $record['slug'] ] = $record;
			$context['ids'][ $record['slug'] ]     = $record['id'];
		}
	}
	$plan = array(
		'settings'    => array(),
		'records'     => array(),
		'counts'      => array(
			'create'     => 0,
			'update'     => 0,
			'settings'   => 0,
			'skipped'    => count( $entries ) - count( $selection['records'] ) + count( $payload['settings'] ) - count( $selection['settings'] ),
			'unresolved' => 0,
		),
		'warnings'    => array(),
		'ids'         => $context['ids'],
		'fingerprint' => '',
	);
	foreach ( $selection['records'] as $slug ) {
		$entry = $entries[ $slug ];
		$id    = $context['ids'][ $slug ];
		if ( $id && 'skip' === $mode ) {
			$context['records'][ $slug ] = clientharbor_get_record( $id );
			++$plan['counts']['skipped'];
			continue;
		}
		$warnings = array();
		$record   = clientharbor_portability_unpack( $entry['record'], $context, $warnings );
		if ( is_wp_error( $record ) ) {
			return $record;
		}
		$record['id'] = $id;
		if ( $id ) {
			$existing = clientharbor_get_record( $id );
			if ( is_wp_error( $existing ) || $existing['kind'] !== $record['kind'] ) {
				return new WP_Error( 'clientharbor_import_kind', __( 'An existing slug belongs to a different kind of workspace item.', 'clientharbor' ) );
			}
		}
		if ( 'blocks' === ( $record['content_mode'] ?? '' ) ) {
			$record['content'] = serialize_blocks( clientharbor_portability_blocks( parse_blocks( $record['content'] ), $context ) );
		}
		$builder = null;
		if ( 'elementor' === ( $record['content_mode'] ?? '' ) ) {
			$builder = clientharbor_portability_unpack( $entry['builder'], $context, $warnings );
			if ( ! is_array( $builder ) ) {
				return clientharbor_portability_invalid();
			}
			$builder = clientharbor_elementor_validate_source_payload( $builder, $id );
			if ( is_wp_error( $builder ) ) {
				return $builder;
			}
		} elseif ( null !== $entry['builder'] ) {
			return clientharbor_portability_invalid();
		}
		if ( $warnings ) {
			$record['active'] = false;
			++$plan['counts']['unresolved'];
		}
		$record = clientharbor_validate_record( $record );
		if ( is_wp_error( $record ) ) {
			return $record;
		}
		$plan['records'][ $slug ]    = array(
			'record'  => $record,
			'builder' => $builder,
		);
		$context['records'][ $slug ] = $record;
		++$plan['counts'][ $id ? 'update' : 'create' ];
		$plan['warnings'] = array_merge( $plan['warnings'], $warnings );
	}
	foreach ( $selection['settings'] as $module ) {
		if ( ! is_array( $payload['settings'][ $module ] ) || array_diff( array_keys( $payload['settings'][ $module ] ), array_keys( $GLOBALS['clientharbor_settings_modules'][ $module ]['defaults'] ) ) ) {
			return clientharbor_portability_invalid();
		}
		$warnings = array();
		$data     = clientharbor_portability_unpack( $payload['settings'][ $module ], $context, $warnings );
		if ( is_wp_error( $data ) ) {
			return $data;
		}
		if ( $warnings ) {
			if ( isset( $data['enabled'] ) ) {
				$data['enabled'] = false;
			}
			++$plan['counts']['unresolved'];
		}
		if ( 'code' === $module && $warnings ) {
			foreach ( $data['entries'] ?? array() as $index => $entry ) {
				if ( in_array( $entry['scope'] ?? '', array( 'page', 'widget' ), true ) && 0 === ( $entry['record_id'] ?? 0 ) ) {
					$data['entries'][ $index ]['css_enabled'] = false;
					$data['entries'][ $index ]['js_enabled']  = false;
				}
			}
		}
		$validated = clientharbor_portability_validate_module( $module, $data, $context );
		if ( is_wp_error( $validated ) ) {
			return $validated;
		}
		$plan['settings'][ $module ] = $data;
		++$plan['counts']['settings'];
		$plan['warnings'] = array_merge( $plan['warnings'], $warnings );
	}
	$plan['warnings']    = array_values( array_unique( $plan['warnings'] ) );
	$needed              = array_fill_keys( array_merge( $selection['records'], clientharbor_portability_reference_slugs( $plan['settings'] ) ), true );
	$plan['ids']         = array_intersect_key( $plan['ids'], $needed );
	$plan['fingerprint'] = clientharbor_portability_fingerprint( array_keys( $plan['settings'] ), $plan['ids'] );
	return $plan;
}

/**
 * Captures an exact raw option and its current autoload policy.
 *
 * @since 1.0.0
 * @param string $name Owned option name.
 * @return array Raw snapshot.
 */
function clientharbor_portability_option_snapshot( $name ) {
	$missing = new stdClass();
	$value   = get_option( $name, $missing );
	return array(
		'exists'   => $missing !== $value,
		'value'    => $missing !== $value ? $value : null,
		'autoload' => array_key_exists( $name, wp_load_alloptions() ),
	);
}

/**
 * Captures typed owned content and optional finite original builder state.
 *
 * @since 1.0.0
 * @param int  $id Existing owned record.
 * @param bool $builder Whether source metadata may be touched.
 * @return array|WP_Error Snapshot or ownership/source error.
 */
function clientharbor_portability_record_snapshot( $id, $builder ) {
	$record = clientharbor_get_record( $id );
	if ( is_wp_error( $record ) ) {
		return $record;
	}
	$source    = $builder ? clientharbor_elementor_snapshot_source( $id ) : null;
	$revisions = array_map( 'intval', array_keys( wp_get_post_revisions( $id, array( 'check_enabled' => false ) ) ) );
	sort( $revisions );
	return is_wp_error( $source ) ? $source : array(
		'record'    => $record,
		'builder'   => $source,
		'revisions' => $revisions,
	);
}

/**
 * Restores touched values only if they still match this operation's after-image.
 *
 * @since 1.0.0
 * @param array $journal Successful or partially affected writes.
 * @return bool Whether touched state was restored without newer-data conflicts.
 */
function clientharbor_portability_rollback( $journal ) {
	$restored = true;
	foreach ( array_reverse( $journal ) as $change ) {
		if ( 'option' === $change['type'] ) {
			$current = clientharbor_portability_option_snapshot( $change['name'] );
			if ( $current !== $change['after'] ) {
				$restored = false;
				continue;
			}
			$before       = $change['before'];
			$invalidation = 'clientharbor_smtp' === $change['name'] ? has_action( 'update_option_clientharbor_smtp', 'clientharbor_smtp_settings_changed' ) : false;
			if ( false !== $invalidation ) {
				remove_action( 'update_option_clientharbor_smtp', 'clientharbor_smtp_settings_changed', $invalidation );
			}
			try {
				if ( $before['exists'] ) {
					update_option( $change['name'], $before['value'], $before['autoload'] );
				} else {
					delete_option( $change['name'] );
				}
			} finally {
				if ( false !== $invalidation ) {
					add_action( 'update_option_clientharbor_smtp', 'clientharbor_smtp_settings_changed', $invalidation, 2 );
				}
			}
			if ( clientharbor_portability_option_snapshot( $change['name'] ) !== $before ) {
				$restored = false;
			}
			continue;
		}
		$current = clientharbor_portability_record_snapshot( $change['id'], $change['builder'] );
		if ( is_wp_error( $current ) || is_wp_error( $change['after'] ) || $current['record'] !== $change['after']['record'] || $current['revisions'] !== $change['after']['revisions'] || ( $change['builder'] && $current['builder']['fingerprint'] !== $change['after']['builder']['fingerprint'] ) ) {
			$restored = false;
			continue;
		}
		if ( null === $change['before'] ) {
			if ( ! wp_delete_post( $change['id'], true ) ) {
				$restored = false;
			}
			continue;
		}
		if ( $change['builder'] ) {
			$result = clientharbor_elementor_restore_source( $change['id'], $change['before']['builder'], $current['builder']['fingerprint'] );
			if ( is_wp_error( $result ) ) {
				$restored = false;
				continue;
			}
		}
		$record_id      = $change['id'];
		$revision_guard = static function ( $count, $post ) use ( $record_id ) {
			return (int) $post->ID === $record_id ? 0 : $count;
		};
		add_filter( 'wp_revisions_to_keep', $revision_guard, PHP_INT_MAX, 2 );
		try {
			$result = clientharbor_save_record( $change['before']['record'] );
		} finally {
			remove_filter( 'wp_revisions_to_keep', $revision_guard, PHP_INT_MAX );
		}
		if ( is_wp_error( $result ) || clientharbor_get_record( $record_id ) !== $change['before']['record'] ) {
			$restored = false;
			continue;
		}
		// Remove only revisions recorded as this operation's own after-image.
		foreach ( array_diff( $change['after']['revisions'], $change['before']['revisions'] ) as $revision_id ) {
			$revision = get_post( $revision_id );
			if ( ! $revision ) {
				continue;
			}
			if ( 'revision' !== $revision->post_type || (int) $revision->post_parent !== $record_id || ! wp_delete_post_revision( $revision_id ) ) {
				$restored = false;
			}
		}
		$final = clientharbor_portability_record_snapshot( $record_id, $change['builder'] );
		if ( is_wp_error( $final ) || $final['revisions'] !== $change['before']['revisions'] ) {
			$restored = false;
		}
	}
	return $restored;
}

/**
 * Applies a fully revalidated plan with snapshots and conditional scoped rollback.
 *
 * @since 1.0.0
 * @param array  $payload Complete decoded payload.
 * @param array  $selection Explicit selected scopes.
 * @param array  $mapping Explicit existing-target mappings.
 * @param string $mode Optional. Update or skip existing records. Default update.
 * @param string $expected Optional. Previewed owned-state fingerprint. Default empty.
 * @return array|WP_Error Applied counts or truthful failed/rollback result.
 */
function clientharbor_apply_import( $payload, $selection, $mapping = array(), $mode = 'update', $expected = '' ) {
	$plan = clientharbor_preview_import( $payload, $selection, $mapping, $mode );
	if ( is_wp_error( $plan ) ) {
		return $plan;
	}
	if ( '' !== $expected && ( ! is_string( $expected ) || ! hash_equals( $expected, $plan['fingerprint'] ) ) ) {
		return new WP_Error( 'clientharbor_import_stale', __( 'The selected workspace changed after preview. Preview again before importing.', 'clientharbor' ) );
	}
	$journal   = array();
	$ids       = $plan['ids'];
	$failure   = null;
	$uncertain = false;
	try {
		foreach ( $plan['records'] as $slug => $entry ) {
			$id      = $entry['record']['id'];
			$old     = $id ? clientharbor_get_record( $id ) : null;
			$builder = null !== $entry['builder'] || ( $old && 'elementor' === $old['content_mode'] );
			$before  = $id ? clientharbor_portability_record_snapshot( $id, $builder ) : null;
			if ( is_wp_error( $before ) ) {
				$failure = $before;
				break;
			}
			try {
				$result = clientharbor_save_record( $entry['record'] );
			} catch ( Throwable $error ) {
				if ( $id ) {
					$journal[] = array(
						'type'    => 'record',
						'id'      => $id,
						'builder' => $builder,
						'before'  => $before,
						'after'   => clientharbor_portability_record_snapshot( $id, $builder ),
					);
				} else {
					$uncertain = true;
				}
				$failure = new WP_Error( 'clientharbor_import_write_exception', __( 'A workspace writer could not finish the import.', 'clientharbor' ) );
				break;
			}
			if ( is_wp_error( $result ) ) {
				$data = $result->get_error_data();
				if ( is_array( $data ) && isset( $data['affected_id'] ) && is_int( $data['affected_id'] ) && 0 < $data['affected_id'] ) {
					$affected_id = $data['affected_id'];
					$journal[]   = array(
						'type'    => 'record',
						'id'      => $affected_id,
						'builder' => $builder,
						'before'  => $before,
						'after'   => clientharbor_portability_record_snapshot( $affected_id, $builder ),
					);
				}
				$failure = $result;
				break;
			}
			$ids[ $slug ] = $result;
			$journal[]    = array(
				'type'    => 'record',
				'id'      => $result,
				'builder' => $builder,
				'before'  => $before,
				'after'   => clientharbor_portability_record_snapshot( $result, $builder ),
			);
			if ( null !== $entry['builder'] ) {
				try {
					$result = clientharbor_elementor_import_source( $ids[ $slug ], $entry['builder'] );
				} finally {
					$journal[ count( $journal ) - 1 ]['after'] = clientharbor_portability_record_snapshot( $ids[ $slug ], true );
				}
				if ( is_wp_error( $result ) ) {
					$failure = $result;
					break;
				}
			}
		}
		if ( ! $failure ) {
			foreach ( $plan['settings'] as $module => $data ) {
				$name          = 'clientharbor_' . $module;
				$before        = clientharbor_portability_option_snapshot( $name );
				$status_before = clientharbor_portability_option_snapshot( 'clientharbor_smtp_status' );
				try {
					$result = clientharbor_save_settings( $module, clientharbor_portability_record_ids( $data, $ids ) );
				} finally {
					$after = clientharbor_portability_option_snapshot( $name );
					if ( $before !== $after ) {
						$journal[] = array(
							'type'   => 'option',
							'name'   => $name,
							'before' => $before,
							'after'  => $after,
						);
					}
					$status_after = clientharbor_portability_option_snapshot( 'clientharbor_smtp_status' );
					if ( $status_before !== $status_after ) {
						$journal[] = array(
							'type'   => 'option',
							'name'   => 'clientharbor_smtp_status',
							'before' => $status_before,
							'after'  => $status_after,
						);
					}
				}
				if ( is_wp_error( $result ) ) {
					$failure = $result;
					break;
				}
			}
		}
	} catch ( Throwable $error ) {
		$failure = new WP_Error( 'clientharbor_import_write_exception', __( 'A workspace writer could not finish the import.', 'clientharbor' ) );
	}
	if ( $failure ) {
		try {
			$restored = clientharbor_portability_rollback( $journal ) && ! $uncertain;
		} catch ( Throwable $error ) {
			$restored = false;
		}
		return new WP_Error(
			$restored ? 'clientharbor_import_rolled_back' : 'clientharbor_import_rollback_conflict',
			$restored ? __( 'Import failed. Every touched workspace value was restored; no selected changes were kept.', 'clientharbor' ) : __( 'Import failed. Newer or unavailable values prevented a complete rollback. Newer changes were preserved; review the selected workspace before retrying.', 'clientharbor' )
		);
	}
	return array(
		'counts'   => $plan['counts'],
		'warnings' => $plan['warnings'],
	);
}

/**
 * Reads bounded selected lists from one browser request.
 *
 * @since 1.0.0
 * @return array Browser selection, validated by the shared service.
 */
function clientharbor_portability_browser_selection() {
	$settings = filter_input( INPUT_POST, 'settings', FILTER_UNSAFE_RAW, FILTER_REQUIRE_ARRAY );
	$records  = filter_input( INPUT_POST, 'records', FILTER_UNSAFE_RAW, FILTER_REQUIRE_ARRAY );
	return array(
		'settings' => is_array( $settings ) ? $settings : array(),
		'records'  => is_array( $records ) ? $records : array(),
	);
}

/**
 * Reads explicit mapping IDs without granting or creating accounts or media.
 *
 * @since 1.0.0
 * @return array|WP_Error Typed existing-target map.
 */
function clientharbor_portability_browser_mapping() {
	$result = array();
	foreach ( array( 'users', 'media' ) as $type ) {
		$submitted       = filter_input( INPUT_POST, 'map_' . $type, FILTER_UNSAFE_RAW, FILTER_REQUIRE_ARRAY );
		$result[ $type ] = array();
		foreach ( is_array( $submitted ) ? $submitted : array() as $key => $id ) {
			if ( ! is_string( $key ) || ! is_string( $id ) || ! ctype_digit( $id ) ) {
				return clientharbor_portability_invalid();
			}
			$result[ $type ][ $key ] = (int) $id;
		}
	}
	return $result;
}

/**
 * Reads a manager's immutable private preview and optionally consumes it.
 *
 * Exact-value deletion must succeed before apply, preventing a second consumer.
 * Expired or malformed state is never returned to a view or an import writer.
 *
 * @since 1.0.0
 * @param string $ticket Random twenty-four-character preview ticket.
 * @param bool   $consume Optional. Delete the exact state before use. Default false.
 * @return array|false Frozen preview state, or false when unavailable.
 */
function clientharbor_portability_read_preview( $ticket, $consume = false ) {
	if ( ! clientharbor_can_manage() || ! is_string( $ticket ) || ! preg_match( '/^[a-zA-Z0-9]{24}$/D', $ticket ) ) {
		return false;
	}
	$user_id = get_current_user_id();
	$key     = 'clientharbor_import_' . $ticket;
	$state   = get_user_meta( $user_id, $key, true );
	if ( ! is_array( $state ) || ! isset( $state['expires'], $state['payload'], $state['selection'], $state['mapping'], $state['mode'] ) || ! is_int( $state['expires'] ) || time() >= $state['expires'] || ! is_array( $state['payload'] ) || ! is_array( $state['selection'] ) || ! is_array( $state['mapping'] ) || ! in_array( $state['mode'], array( 'update', 'skip' ), true ) || ! array_key_exists( 'plan', $state ) || ( null !== $state['plan'] && ! is_array( $state['plan'] ) ) ) {
		delete_user_meta( $user_id, $key, wp_slash( $state ) );
		return false;
	}
	if ( $consume && ! delete_user_meta( $user_id, $key, wp_slash( $state ) ) ) {
		return false;
	}
	return $state;
}

/**
 * Saves an expiring private preview in uninstall-owned manager metadata.
 *
 * Pruning inspects at most one hundred existing owned tickets per preview.
 * WordPress metadata APIs preserve exact source bytes and verify persistence.
 *
 * @since 1.0.0
 * @param string $ticket Random twenty-four-character preview ticket.
 * @param array  $state Validated server-side payload, choices, mapping and plan.
 * @return bool Whether the exact private state was saved.
 */
function clientharbor_portability_store_preview( $ticket, $state ) {
	if ( ! clientharbor_can_manage() || ! is_string( $ticket ) || ! preg_match( '/^[a-zA-Z0-9]{24}$/D', $ticket ) || ! is_array( $state ) ) {
		return false;
	}
	$user_id   = get_current_user_id();
	$inspected = 0;
	foreach ( array_keys( get_user_meta( $user_id ) ) as $existing_key ) {
		if ( preg_match( '/^clientharbor_import_([a-zA-Z0-9]{24})$/D', $existing_key, $matches ) ) {
			clientharbor_portability_read_preview( $matches[1] );
			++$inspected;
			if ( 100 <= $inspected ) {
				break;
			}
		}
	}
	$key              = 'clientharbor_import_' . $ticket;
	$state['expires'] = time() + 10 * MINUTE_IN_SECONDS;
	$stored           = add_user_meta( $user_id, $key, wp_slash( $state ), true );
	if ( false !== $stored && get_user_meta( $user_id, $key, true ) === $state ) {
		return true;
	}
	if ( false !== $stored ) {
		delete_user_meta( $user_id, $key, wp_slash( $state ) );
	}
	return false;
}

/**
 * Stores private manager feedback without exposing the imported source.
 *
 * @since 1.0.0
 * @param string $message Safe outcome text.
 * @param bool   $error Whether the operation failed.
 * @param string $ticket Optional. Private preview ticket. Default empty.
 */
function clientharbor_portability_redirect( $message, $error, $ticket = '' ) {
	set_transient(
		'clientharbor_portability_feedback_' . get_current_user_id(),
		array(
			'message' => $message,
			'error'   => $error,
		),
		120
	);
	$url = clientharbor_admin_url( 'portability' );
	if ( '' !== $ticket ) {
		$url = add_query_arg( 'preview', $ticket, $url );
	}
	wp_safe_redirect( $url );
	exit;
}

/**
 * Handles authenticated complete export, preview and explicit apply forms.
 *
 * @since 1.0.0
 */
function clientharbor_portability_handle() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot transfer this workspace.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'clientharbor_portability' );
	$complete  = filter_input( INPUT_POST, 'clientharbor_form_complete', FILTER_UNSAFE_RAW );
	$operation = filter_input( INPUT_POST, 'operation', FILTER_UNSAFE_RAW );
	if ( '1' !== $complete || ! in_array( $operation, array( 'export', 'preview', 'apply' ), true ) ) {
		wp_die( esc_html__( 'The transfer form was incomplete. No workspace values were changed.', 'clientharbor' ), '', array( 'response' => 400 ) );
	}
	if ( 'export' === $operation ) {
		$result = clientharbor_export_workspace( clientharbor_portability_browser_selection() );
		if ( is_wp_error( $result ) ) {
			clientharbor_portability_redirect( $result->get_error_message(), true );
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="clientharbor-workspace.json"' );
		header( 'X-Content-Type-Options: nosniff' );
		echo wp_json_encode( $result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP );
		exit;
	}
	if ( 'apply' === $operation ) {
		$ticket = filter_input( INPUT_POST, 'ticket', FILTER_UNSAFE_RAW );
		if ( ! is_string( $ticket ) || ! preg_match( '/^[a-zA-Z0-9]{24}$/D', $ticket ) ) {
			wp_die( esc_html__( 'Preview this import again before applying it.', 'clientharbor' ), '', array( 'response' => 400 ) );
		}
		$state = clientharbor_portability_read_preview( $ticket, true );
		if ( ! is_array( $state ) || ! isset( $state['plan'] ) || ! is_array( $state['plan'] ) ) {
			clientharbor_portability_redirect( __( 'This import preview expired. Preview the JSON again.', 'clientharbor' ), true );
		}
		$result = clientharbor_apply_import( $state['payload'], $state['selection'], $state['mapping'], $state['mode'], $state['plan']['fingerprint'] );
		if ( is_wp_error( $result ) ) {
			clientharbor_portability_redirect( $result->get_error_message(), true );
		}
		clientharbor_portability_redirect(
			sprintf(
				/* translators: 1: created items, 2: updated items, 3: selected settings, 4: skipped items, 5: unresolved items. */
				__( 'Import complete: %1$d created, %2$d updated, %3$d settings groups applied, %4$d skipped, %5$d kept inactive for review.', 'clientharbor' ),
				$result['counts']['create'],
				$result['counts']['update'],
				$result['counts']['settings'],
				$result['counts']['skipped'],
				$result['counts']['unresolved']
			),
			false
		);
	}
	$raw = filter_input( INPUT_POST, 'workspace', FILTER_UNSAFE_RAW );
	if ( ! is_string( $raw ) || 2000000 < strlen( $raw ) ) {
		clientharbor_portability_redirect( __( 'Choose or paste a complete JSON file no larger than 2 MB.', 'clientharbor' ), true );
	}
	$payload = json_decode( $raw, true, 64 );
	if ( JSON_ERROR_NONE !== json_last_error() || ! is_array( $payload ) ) {
		clientharbor_portability_redirect( __( 'The JSON could not be read. No workspace values were changed.', 'clientharbor' ), true );
	}
	$valid = clientharbor_portability_envelope( $payload );
	if ( is_wp_error( $valid ) ) {
		clientharbor_portability_redirect( $valid->get_error_message(), true );
	}
	$selection = clientharbor_portability_browser_selection();
	$choose    = filter_input( INPUT_POST, 'choose_scopes', FILTER_UNSAFE_RAW );
	if ( '1' !== $choose ) {
		$settings = array_keys( $payload['settings'] );
		if ( ! clientharbor_can_author_code() || ( defined( 'DISALLOW_UNFILTERED_HTML' ) && DISALLOW_UNFILTERED_HTML ) ) {
			$settings = array_values( array_diff( $settings, array( 'code' ) ) );
		}
		$selection = array(
			'settings' => $settings,
			'records'  => array_map(
				static function ( $entry ) {
					return is_array( $entry ) && isset( $entry['record']['slug'] ) ? $entry['record']['slug'] : '';
				},
				$payload['records']
			),
		);
	}
	$mapping = clientharbor_portability_browser_mapping();
	$mode    = filter_input( INPUT_POST, 'mode', FILTER_UNSAFE_RAW );
	$mode    = null === $mode ? 'update' : $mode;
	$plan    = is_wp_error( $mapping ) ? $mapping : clientharbor_preview_import( $payload, $selection, $mapping, $mode );
	if ( is_wp_error( $mapping ) ) {
		clientharbor_portability_redirect( $mapping->get_error_message(), true );
	}
	$plan_error = is_wp_error( $plan ) ? $plan->get_error_message() : '';
	$plan       = is_wp_error( $plan ) ? null : $plan;
	$ticket     = wp_generate_password( 24, false, false );
	$stored     = clientharbor_portability_store_preview(
		$ticket,
		array(
			'payload'   => $payload,
			'selection' => $selection,
			'mapping'   => $mapping,
			'mode'      => $mode,
			'plan'      => $plan,
		)
	);
	if ( ! $stored ) {
		clientharbor_portability_redirect( __( 'The private preview could not be saved. Preview the JSON again before importing.', 'clientharbor' ), true );
	}
	if ( '' !== $plan_error ) {
		clientharbor_portability_redirect( $plan_error, true, $ticket );
	}
	clientharbor_portability_redirect( __( 'Preview is ready. Review selected scopes, mappings and inactive items before applying.', 'clientharbor' ), false, $ticket );
}

/**
 * Loads only this transfer screen's small file-reader script.
 *
 * @since 1.0.0
 */
function clientharbor_portability_assets() {
	$screen = get_current_screen();
	if ( ! $screen || ! str_contains( $screen->id, 'clientharbor-portability' ) ) {
		return;
	}
	$config = clientharbor_asset_data(
		'portability',
		array(
			'large'  => __( 'Choose a JSON file no larger than 2 MB.', 'clientharbor' ),
			'failed' => __( 'This file could not be read. Paste its JSON instead.', 'clientharbor' ),
			'loaded' => __( 'JSON loaded locally. Preview it before applying any changes.', 'clientharbor' ),
		)
	);
	if ( is_wp_error( $config ) ) {
		return;
	}
	wp_enqueue_script( 'clientharbor-portability', CLIENTHARBOR_URL . 'assets/admin/portability.js', array( 'clientharbor-config' ), CLIENTHARBOR_VERSION, true );
}

/**
 * Renders the owner-provided transfer view in the shared settings shell.
 *
 * @since 1.0.0
 */
function clientharbor_portability_render() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	require CLIENTHARBOR_PATH . 'admin/views/portability.php';
}

add_action( 'clientharbor_render_portability', 'clientharbor_portability_render' );
add_action( 'admin_post_clientharbor_portability', 'clientharbor_portability_handle' );
add_action( 'admin_enqueue_scripts', 'clientharbor_portability_assets' );
