<?php
/**
 * Finite external workspace assets and private per-render configuration.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the eight supported resource kinds and their formats.
 *
 * @since 1.0.0
 * @return array Supported kinds mapped to their exact formats.
 */
function clientharbor_asset_kinds() {
	return array(
		'branding'      => array( 'css' ),
		'login'         => array( 'css' ),
		'dashboard'     => array( 'css' ),
		'record-layout' => array( 'css' ),
		'block'         => array( 'css' ),
		'code'          => array( 'css', 'js' ),
		'widget-script' => array( 'js' ),
		'code-preview'  => array( 'css', 'js' ),
	);
}

/**
 * Creates a non-disclosing error with an HTTP disposition.
 *
 * @since 1.0.0
 * @param int $status Optional. HTTP failure status. Default 400.
 * @return WP_Error Generic error without private policy or source details.
 */
function clientharbor_asset_error( $status = 400 ) {
	return new WP_Error( 'clientharbor_asset_unavailable', __( 'This workspace enhancement is unavailable. Reload the page and try again.', 'clientharbor' ), array( 'status' => $status ) );
}

/**
 * Records one request-local manager failure notice.
 *
 * @since 1.0.0
 * @param WP_Error $error Failed preparation result.
 * @return WP_Error The original result for the feature's base-style fallback.
 */
function clientharbor_asset_note_failure( $error ) {
	$GLOBALS['clientharbor_asset_failed'] = true;
	return $error;
}

/**
 * Prints a single generic preparation failure for a managing viewer.
 *
 * @since 1.0.0
 */
function clientharbor_asset_notice() {
	if ( ! empty( $GLOBALS['clientharbor_asset_failed'] ) && empty( $GLOBALS['clientharbor_asset_notice_printed'] ) && clientharbor_can_manage() ) {
		echo '<div class="notice notice-error" role="status"><p>' . esc_html__( 'A workspace enhancement could not be loaded. Reload this page and try again. Your saved content is unchanged.', 'clientharbor' ) . '</p></div>';
		$GLOBALS['clientharbor_asset_failed']         = false;
		$GLOBALS['clientharbor_asset_notice_printed'] = true;
	}
}
add_action( 'admin_notices', 'clientharbor_asset_notice' );
add_action( 'admin_footer', 'clientharbor_asset_notice', 4 );

/**
 * Registers one module-owned read-only resource provider.
 *
 * @since 1.0.0
 * @param string   $kind One of the eight fixed kinds.
 * @param callable $callback Current-policy callback accepting format and identity.
 * @return true|WP_Error Whether a unique usable provider was registered.
 */
function clientharbor_register_asset_provider( $kind, $callback ) {
	$kinds = clientharbor_asset_kinds();
	if ( ! is_string( $kind ) || ! isset( $kinds[ $kind ] ) || ! is_callable( $callback ) || isset( $GLOBALS['clientharbor_asset_providers'][ $kind ] ) ) {
		return clientharbor_asset_error( 503 );
	}
	$GLOBALS['clientharbor_asset_providers'][ $kind ] = $callback;
	return true;
}

/**
 * Validates identity and returns fields in canonical contract order.
 *
 * @since 1.0.0
 * @param string $kind Fixed resource kind.
 * @param string $format Exact supported css or js format.
 * @param array  $identity Applicable identity fields only.
 * @param bool   $query Optional. Accept canonical HTTP numeric strings. Default false.
 * @return array|WP_Error Strict typed identity or an input error.
 */
function clientharbor_asset_identity( $kind, $format, $identity, $query = false ) {
	$kinds = clientharbor_asset_kinds();
	if ( ! is_string( $kind ) || ! is_string( $format ) || ! isset( $kinds[ $kind ] ) || ! in_array( $format, $kinds[ $kind ], true ) || ! is_array( $identity ) ) {
		return clientharbor_asset_error();
	}
	$fields = array();
	if ( 'code' === $kind ) {
		if ( ! isset( $identity['scope'] ) || ! is_string( $identity['scope'] ) || ! in_array( $identity['scope'], array( 'admin', 'login', 'page', 'widget' ), true ) ) {
			return clientharbor_asset_error();
		}
		$fields = array( 'scope', 'entry' );
		if ( in_array( $identity['scope'], array( 'page', 'widget' ), true ) ) {
			$fields[] = 'record'; }
		if ( 'widget' === $identity['scope'] ) {
			$fields[] = 'widget'; }
	} elseif ( 'record-layout' === $kind ) {
		$fields = array( 'record' );
	} elseif ( 'widget-script' === $kind ) {
		$fields = array( 'record', 'widget' );
	} elseif ( 'block' === $kind ) {
		$fields = array( 'ticket' );
	} elseif ( 'code-preview' === $kind ) {
		$fields = array( 'ticket', 'entry' ); }
	if ( array_diff( array_keys( $identity ), $fields ) || count( $identity ) !== count( $fields ) ) {
		return clientharbor_asset_error(); }
	$normalized = array();
	foreach ( $fields as $field ) {
		if ( ! array_key_exists( $field, $identity ) ) {
			return clientharbor_asset_error(); }
		$value = $identity[ $field ];
		if ( in_array( $field, array( 'record', 'entry' ), true ) ) {
			if ( $query ) {
				if ( ! is_string( $value ) || ! ctype_digit( $value ) || (string) (int) $value !== $value ) {
					return clientharbor_asset_error(); }
				$value = (int) $value;
			}
			if ( ! is_int( $value ) || ( 'record' === $field && 1 > $value ) || ( 'entry' === $field && ( 0 > $value || 49 < $value ) ) ) {
				return clientharbor_asset_error(); }
		} elseif ( ! is_string( $value ) || ( 'ticket' === $field && 1 !== preg_match( '/^[a-f0-9]{32}$/D', $value ) ) || ( 'widget' === $field && 1 !== preg_match( '/^[a-zA-Z0-9_-]{1,64}$/D', $value ) ) ) {
			return clientharbor_asset_error(); }
		$normalized[ $field ] = $value;
	}
	return $normalized;
}

/**
 * Identifies the only deliberately anonymous policies.
 *
 * @since 1.0.0
 * @param string $kind Validated resource kind.
 * @param array  $identity Canonical kind-specific identity.
 * @return bool Whether a provider may evaluate anonymous login delivery.
 */
function clientharbor_asset_public( $kind, $identity ) {
	return 'login' === $kind || ( 'code' === $kind && 'login' === $identity['scope'] );
}

/**
 * Derives the private nonce action from canonical identity and exact bytes.
 *
 * @since 1.0.0
 * @param string $kind Validated kind.
 * @param string $format Validated format.
 * @param array  $identity Canonical identity in table order.
 * @param string $revision Exact response SHA256.
 * @return string Fixed prefixed nonce action.
 */
function clientharbor_asset_nonce_action( $kind, $format, $identity, $revision ) {
	return 'clientharbor_asset_' . hash( 'sha256', $kind . "\n" . $format . "\n" . wp_json_encode( $identity ) . "\n" . $revision );
}

/**
 * Obtains authorized bytes from the registered pure feature provider.
 *
 * @since 1.0.0
 * @param string $kind Validated fixed kind.
 * @param string $format Validated format.
 * @param array  $identity Canonical identity.
 * @return array|WP_Error Exactly a body string or a policy/infrastructure error.
 */
function clientharbor_asset_body( $kind, $format, $identity ) {
	if ( ! isset( $GLOBALS['clientharbor_asset_providers'][ $kind ] ) ) {
		return clientharbor_asset_error( 503 ); }
	$result = call_user_func( $GLOBALS['clientharbor_asset_providers'][ $kind ], $format, $identity );
	if ( is_wp_error( $result ) ) {
		return $result; }
	if ( ! is_array( $result ) || array( 'body' ) !== array_keys( $result ) || ! is_string( $result['body'] ) ) {
		return clientharbor_asset_error( 503 ); }
	return $result;
}

/**
 * Derives a trusted origin and preserves the actual HTTP document pathname.
 *
 * @since 1.0.0
 * @return string|WP_Error Query-free document URL or an unavailable/error result.
 */
function clientharbor_asset_document_url() {
	$method  = filter_input( INPUT_SERVER, 'REQUEST_METHOD', FILTER_UNSAFE_RAW );
	$request = filter_input( INPUT_SERVER, 'REQUEST_URI', FILTER_UNSAFE_RAW );
	if ( 'cli' === PHP_SAPI || ! is_string( $method ) || '' === $method || ! is_string( $request ) || '' === $request ) {
		return clientharbor_asset_error( 503 );
	}
	$path = explode( '?', $request, 2 )[0];
	// Reject ambiguous transport paths without normalizing another document into place.
	if ( '/' !== substr( $path, 0, 1 ) || 0 === strpos( $path, '//' ) || preg_match( '/[\\\\\x00-\x20\x7f#]/', $path ) || preg_match( '/%(?![a-fA-F0-9]{2})/', $path ) || preg_match( '/%(?:0[0-9a-f]|1[0-9a-f]|7f|2e|2f|5c|25)/i', $path ) || preg_match( '~(?:^|/)\.\.?(?:/|$)~', $path ) || false !== strpos( $path, '//' ) ) {
		return clientharbor_asset_error( 400 );
	}
	$origin = '';
	foreach ( array( home_url( '/' ), site_url( '/' ) ) as $configured ) {
		$parts = wp_parse_url( $configured );
		if ( ! is_array( $parts ) || ! isset( $parts['scheme'], $parts['host'] ) || ! in_array( $parts['scheme'], array( 'http', 'https' ), true ) || ( isset( $parts['user'] ) || isset( $parts['pass'] ) ) ) {
			return clientharbor_asset_error( 503 );
		}
		$base = rtrim( $parts['path'] ?? '', '/' );
		if ( '' !== $base && $path !== $base && 0 !== strpos( $path, $base . '/' ) ) {
			continue;
		}
		$port     = $parts['port'] ?? ( 'https' === $parts['scheme'] ? 443 : 80 );
		$selected = strtolower( $parts['scheme'] . '://' . $parts['host'] ) . ( ( 'https' === $parts['scheme'] && 443 === $port ) || ( 'http' === $parts['scheme'] && 80 === $port ) ? '' : ':' . $port );
		if ( '' !== $origin && $selected !== $origin ) {
			return clientharbor_asset_error( 503 );
		}
		$origin = $selected;
	}
	return '' === $origin ? clientharbor_asset_error( 403 ) : $origin . $path;
}

/**
 * Builds a same-site URL without payload or authority claims in it.
 *
 * @since 1.0.0
 * @param string $kind Fixed supported kind.
 * @param string $format Exact supported format.
 * @param array  $identity Kind-specific identifiers.
 * @return string|WP_Error Versioned URL or a scoped preparation failure.
 */
function clientharbor_asset_url( $kind, $format, $identity ) {
	$identity = clientharbor_asset_identity( $kind, $format, $identity );
	if ( is_wp_error( $identity ) ) {
		return clientharbor_asset_note_failure( $identity ); }
	$public = clientharbor_asset_public( $kind, $identity );
	if ( ! $public && ! is_user_logged_in() ) {
		return clientharbor_asset_note_failure( clientharbor_asset_error( 403 ) ); }
	$resource = clientharbor_asset_body( $kind, $format, $identity );
	if ( is_wp_error( $resource ) ) {
		return clientharbor_asset_note_failure( $resource ); }
	$revision = hash( 'sha256', $resource['body'] );
	$query    = array_merge(
		array(
			'action' => 'clientharbor_asset',
			'kind'   => $kind,
			'format' => $format,
			'rev'    => $revision,
		),
		$identity
	);
	if ( ! $public ) {
		$query['_wpnonce'] = wp_create_nonce( clientharbor_asset_nonce_action( $kind, $format, $identity, $revision ) ); }
	$base = admin_url( 'admin-post.php' );
	if ( 'css' === $format ) {
		$base = clientharbor_asset_document_url();
		if ( is_wp_error( $base ) ) {
			if ( 'cli' !== PHP_SAPI || ! in_array( $kind, array( 'branding', 'login', 'dashboard', 'record-layout' ), true ) ) {
				return clientharbor_asset_note_failure( $base );
			}
			$base = admin_url( 'admin-post.php' );
		}
	}
	return add_query_arg( $query, $base );
}

/**
 * Enqueues only an external resource after current-policy preparation.
 *
 * @since 1.0.0
 * @param string $handle Plugin-owned script/style handle.
 * @param string $kind Fixed resource kind.
 * @param string $format Exact css or js format.
 * @param array  $identity Kind-specific identifiers.
 * @param array  $deps Optional. Dependency handles. Default empty.
 * @param bool   $footer Optional. Print scripts in footer. Default true.
 * @return true|WP_Error Whether the source was enqueued.
 */
function clientharbor_enqueue_asset( $handle, $kind, $format, $identity, $deps = array(), $footer = true ) {
	if ( ! is_string( $handle ) || 1 !== preg_match( '/^clientharbor-[a-z0-9_-]+$/D', $handle ) || ! is_array( $deps ) || ! is_bool( $footer ) ) {
		return clientharbor_asset_note_failure( clientharbor_asset_error() ); }
	foreach ( $deps as $dependency ) {
		if ( ! is_string( $dependency ) || 1 !== preg_match( '/^[a-zA-Z0-9_-]+$/D', $dependency ) ) {
			return clientharbor_asset_note_failure( clientharbor_asset_error() ); }
	}
	$url = clientharbor_asset_url( $kind, $format, $identity );
	if ( is_wp_error( $url ) ) {
		return $url; }
	// The exact body digest versions the source; keep WordPress from appending ver.
	$registry = 'css' === $format ? wp_styles() : wp_scripts();
	if ( isset( $registry->registered[ $handle ] ) ) {
		$registered = $registry->registered[ $handle ];
		if ( $registered->src !== $url || $registered->deps !== $deps || null !== $registered->ver ) {
			return clientharbor_asset_note_failure( clientharbor_asset_error( 503 ) );
		}
	} elseif ( ! $registry->add( $handle, $url, $deps, null ) ) {
		return clientharbor_asset_note_failure( clientharbor_asset_error( 503 ) );
	}
	if ( 'css' === $format ) {
		wp_enqueue_style( $handle );
	} else {
		$registry->add_data( $handle, 'group', $footer ? 1 : 0 );
		wp_enqueue_script( $handle );
	}
	return true;
}

/**
 * Checks that inert values contain only scalar/array data at bounded depth.
 *
 * @since 1.0.0
 * @param mixed $value Candidate value.
 * @param int   $depth Optional. Current depth. Default 0.
 * @return bool Whether no object, resource or unrepresentable number is present.
 */
function clientharbor_asset_plain( $value, $depth = 0 ) {
	if ( 32 < $depth ) {
		return false; }
	if ( is_array( $value ) ) {
		foreach ( $value as $item ) {
			if ( ! clientharbor_asset_plain( $item, $depth + 1 ) ) {
				return false; }
		}
		return true;
	}
	return is_null( $value ) || is_string( $value ) || is_int( $value ) || is_bool( $value ) || ( is_float( $value ) && is_finite( $value ) );
}

/**
 * Returns the current authenticated session's private comparison digest.
 *
 * @since 1.0.0
 * @return string Empty when no usable authenticated session exists.
 */
function clientharbor_asset_session() {
	$token = wp_get_session_token();
	return is_user_logged_in() && is_string( $token ) && '' !== $token ? hash_hmac( 'sha256', $token, wp_salt( 'auth' ) ) : '';
}

/**
 * Checks one minimal private ticket registry row without accepting extra data.
 *
 * @since 1.0.0
 * @param mixed $row Candidate ticket and expiry metadata.
 * @return bool Whether the row has the exact generated ticket shape.
 */
function clientharbor_asset_ticket_valid( $row ) {
	return is_array( $row ) && 2 === count( $row ) && isset( $row['ticket'], $row['expires_at'] ) && is_string( $row['ticket'] ) && 1 === preg_match( '/^[a-f0-9]{32}$/D', $row['ticket'] ) && is_int( $row['expires_at'] ) && 0 < $row['expires_at'];
}

/**
 * Removes registered tickets before native user deletion or when expired.
 *
 * Malformed rows are not used as transient names. Independent active rows are
 * preserved when this routine prunes expired tickets during snapshot creation.
 *
 * @since 1.0.0
 * @param int  $user_id Existing account whose ticket rows are inspected.
 * @param bool $expired_only Optional. Prune only expired rows. Default false.
 */
function clientharbor_asset_delete_user_tickets( $user_id, $expired_only = false ) {
	if ( ! is_int( $user_id ) || 1 > $user_id || ! is_bool( $expired_only ) ) {
		return;
	}
	$now = time();
	foreach ( get_user_meta( $user_id, 'clientharbor_asset_tickets', false ) as $row ) {
		if ( ! clientharbor_asset_ticket_valid( $row ) || ( $expired_only && $row['expires_at'] > $now ) ) {
			continue;
		}
		delete_transient( 'clientharbor_asset_' . $row['ticket'] );
		delete_option( '_transient_timeout_clientharbor_asset_' . $row['ticket'] );
		delete_user_meta( $user_id, 'clientharbor_asset_tickets', $row );
	}
}
add_action( 'delete_user', 'clientharbor_asset_delete_user_tickets' );

/**
 * Reads only an owned native source revision without rendering content.
 *
 * @since 1.0.0
 * @param int $record_id Existing owned source ID.
 * @return string|WP_Error Exact raw native source SHA256 or an unavailable error.
 */
function clientharbor_asset_source_revision( $record_id ) {
	$record = clientharbor_get_record( $record_id, 'internal' );
	return is_wp_error( $record ) ? clientharbor_asset_error( 404 ) : hash( 'sha256', $record['content'] );
}

/**
 * Stores an independent five-minute private render or validated-preview snapshot.
 *
 * @since 1.0.0
 * @param string       $kind Only block or code-preview.
 * @param string|array $payload Collected CSS or validated preview entry data.
 * @param array        $context Only record_id, source_revision and preview inputs.
 * @return string|WP_Error Opaque session-owned ticket or a preparation failure.
 */
function clientharbor_asset_snapshot( $kind, $payload, $context ) {
	$session = clientharbor_asset_session();
	$fields  = array( 'record_id', 'source_revision', 'preview' );
	if ( ! in_array( $kind, array( 'block', 'code-preview' ), true ) || '' === $session || ! is_array( $context ) || count( $context ) !== count( $fields ) || array_diff( array_keys( $context ), $fields ) || ! isset( $context['record_id'], $context['source_revision'], $context['preview'] ) || ! is_int( $context['record_id'] ) || ! is_string( $context['source_revision'] ) || ! is_bool( $context['preview'] ) || ! clientharbor_asset_plain( $payload ) ) {
		return clientharbor_asset_note_failure( clientharbor_asset_error() ); }
	$revision = '';
	if ( 'block' === $kind ) {
		$revision = clientharbor_asset_source_revision( $context['record_id'] );
		if ( ! is_string( $payload ) || is_wp_error( $revision ) || ! hash_equals( $revision, $context['source_revision'] ) || ( $context['preview'] && ! clientharbor_can_manage() ) ) {
			return clientharbor_asset_note_failure( clientharbor_asset_error( 403 ) ); }
	} elseif ( ! is_array( $payload ) || 0 !== $context['record_id'] || '' !== $context['source_revision'] || true !== $context['preview'] || ! clientharbor_can_author_code() || ( defined( 'DISALLOW_UNFILTERED_HTML' ) && DISALLOW_UNFILTERED_HTML ) ) {
		return clientharbor_asset_note_failure( clientharbor_asset_error( 403 ) ); }
	$issued  = time();
	$stored  = array(
		'kind'    => $kind,
		'payload' => $payload,
		'context' => array(
			'user_id'         => get_current_user_id(),
			'session_hash'    => $session,
			'issued_at'       => $issued,
			'expires_at'      => $issued + 300,
			'record_id'       => $context['record_id'],
			'source_revision' => $revision,
			'preview'         => $context['preview'],
		),
	);
	$ceiling = 'block' === $kind ? 4 * MB_IN_BYTES : 12 * MB_IN_BYTES;
	if ( strlen( maybe_serialize( $stored ) ) > $ceiling ) {
		return clientharbor_asset_note_failure( clientharbor_asset_error( 503 ) ); }
	clientharbor_asset_delete_user_tickets( get_current_user_id(), true );
	try {
		$ticket = bin2hex( random_bytes( 16 ) );
	} catch ( Exception $error ) {
		return clientharbor_asset_note_failure( clientharbor_asset_error( 503 ) ); }
	$key         = 'clientharbor_asset_' . $ticket;
	$row         = array(
		'ticket'     => $ticket,
		'expires_at' => $stored['context']['expires_at'],
	);
	$metadata_id = add_user_meta( get_current_user_id(), 'clientharbor_asset_tickets', $row, false );
	if ( ! is_int( $metadata_id ) || 1 > $metadata_id ) {
		return clientharbor_asset_note_failure( clientharbor_asset_error( 503 ) );
	}
	if ( ! set_transient( $key, $stored, 300 ) || get_transient( $key ) !== $stored ) {
		delete_transient( $key );
		delete_option( '_transient_timeout_clientharbor_asset_' . $ticket );
		delete_user_meta( get_current_user_id(), 'clientharbor_asset_tickets', $row );
		return clientharbor_asset_note_failure( clientharbor_asset_error( 503 ) ); }
	return $ticket;
}

/**
 * Reads only an existing current-session snapshot and rechecks source freshness.
 *
 * @since 1.0.0
 * @param string $kind Only block or code-preview.
 * @param string $ticket Independent opaque ticket.
 * @return array|WP_Error Payload/context pair or an unavailable/unauthorized error.
 */
function clientharbor_asset_get_snapshot( $kind, $ticket ) {
	$session = clientharbor_asset_session();
	if ( ! in_array( $kind, array( 'block', 'code-preview' ), true ) || ! is_string( $ticket ) || 1 !== preg_match( '/^[a-f0-9]{32}$/D', $ticket ) || '' === $session ) {
		return clientharbor_asset_error( 403 ); }
	$key = 'clientharbor_asset_' . $ticket;
	// Avoid get_transient's lazy expiry deletion; context expiry is checked below.
	if ( wp_using_ext_object_cache() || wp_installing() ) {
		$stored = wp_cache_get( $key, 'transient' );
	} else {
		$stored = get_option( '_transient_' . $key );
	}
	if ( ! is_array( $stored ) || ! isset( $stored['kind'], $stored['context'] ) || ! array_key_exists( 'payload', $stored ) || $kind !== $stored['kind'] || ! is_array( $stored['context'] ) ) {
		return clientharbor_asset_error( 404 ); }
	$context = $stored['context'];
	if ( ! isset( $context['user_id'], $context['session_hash'], $context['issued_at'], $context['expires_at'], $context['record_id'], $context['source_revision'], $context['preview'] ) || ! is_int( $context['user_id'] ) || get_current_user_id() !== $context['user_id'] || ! is_string( $context['session_hash'] ) || ! hash_equals( $session, $context['session_hash'] ) || ! is_int( $context['issued_at'] ) || ! is_int( $context['expires_at'] ) || time() < $context['issued_at'] || ( $context['issued_at'] + 300 ) !== $context['expires_at'] || time() >= $context['expires_at'] || ! is_int( $context['record_id'] ) || ! is_string( $context['source_revision'] ) || ! is_bool( $context['preview'] ) ) {
		return clientharbor_asset_error( 403 ); }
	if ( 'block' === $kind ) {
		$revision = clientharbor_asset_source_revision( $context['record_id'] );
		if ( ! is_string( $stored['payload'] ) || is_wp_error( $revision ) || ! hash_equals( $revision, $context['source_revision'] ) || ( $context['preview'] && ! clientharbor_can_manage() ) ) {
			return clientharbor_asset_error( 404 ); }
	} elseif ( ! is_array( $stored['payload'] ) || 0 !== $context['record_id'] || '' !== $context['source_revision'] || true !== $context['preview'] || ! clientharbor_can_author_code() || ( defined( 'DISALLOW_UNFILTERED_HTML' ) && DISALLOW_UNFILTERED_HTML ) ) {
		return clientharbor_asset_error( 403 ); }
	return array(
		'payload' => $stored['payload'],
		'context' => $context,
	);
}

/**
 * Returns the actual script consumers for the allowed inert configuration keys.
 *
 * @since 1.0.0
 * @return array Configuration keys mapped to actual selected script handles.
 */
function clientharbor_asset_data_consumers() {
	return array(
		'appearance'        => array( 'clientharbor-branding-mode', 'clientharbor-branding-editor', 'clientharbor-login-mode' ),
		'appearance-policy' => array( 'clientharbor-branding-mode', 'clientharbor-branding-editor', 'clientharbor-login-mode' ),
		'dashboard'         => array( 'clientharbor-dashboard' ),
		'sidebar'           => array( 'clientharbor-sidebar' ),
		'navigation'        => array( 'clientharbor-navigation' ),
		'portability'       => array( 'clientharbor-portability' ),
		'mail'              => array( 'clientharbor-mail' ),
		'toolbar-hidden'    => array( 'clientharbor-toolbar-hidden' ),
	);
}

/**
 * Registers private inert data during the selected feature preparation path.
 *
 * @since 1.0.0
 * @param string $key One of the eight actual consumer keys.
 * @param array  $values Existing labels, booleans and request values.
 * @return true|WP_Error Whether the exact data can be published once.
 */
function clientharbor_asset_data( $key, $values ) {
	$consumers = clientharbor_asset_data_consumers();
	if ( ! is_string( $key ) || ! isset( $consumers[ $key ] ) || ! is_array( $values ) || ! clientharbor_asset_plain( $values ) || ! empty( $GLOBALS['clientharbor_asset_data_printed'] ) ) {
		return clientharbor_asset_note_failure( clientharbor_asset_error() ); }
	// Preserve native localization of top-level strings without coercing typed data.
	foreach ( $values as $field => $value ) {
		if ( is_string( $value ) ) {
			$values[ $field ] = html_entity_decode( $value, ENT_QUOTES, 'UTF-8' );
		}
	}
	$encoded = wp_json_encode( (object) $values, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	if ( ! is_string( $encoded ) || ( isset( $GLOBALS['clientharbor_asset_data'][ $key ] ) && $GLOBALS['clientharbor_asset_data'][ $key ] !== $encoded ) ) {
		return clientharbor_asset_note_failure( clientharbor_asset_error( 503 ) ); }
	$GLOBALS['clientharbor_asset_data'][ $key ] = $encoded;
	wp_register_script( 'clientharbor-config', CLIENTHARBOR_URL . 'assets/shared/config.js', array(), CLIENTHARBOR_VERSION, true );
	return true;
}

/**
 * Prints each registered inert node once before actual footer consumers.
 *
 * @since 1.0.0
 */
function clientharbor_asset_print_data() {
	if ( ! empty( $GLOBALS['clientharbor_asset_data_printed'] ) ) {
		return; }
	$GLOBALS['clientharbor_asset_data_printed'] = true;
	$consumers                                  = clientharbor_asset_data_consumers();
	foreach ( $GLOBALS['clientharbor_asset_data'] ?? array() as $key => $encoded ) {
		$selected = false;
		foreach ( $consumers[ $key ] as $handle ) {
			$selected = $selected || wp_script_is( $handle, 'enqueued' ); }
		if ( $selected ) {
			printf( '<span id="%1$s" data-clientharbor-config="%2$s" hidden></span>', esc_attr( 'clientharbor-data-' . $key ), esc_attr( $encoded ) ); }
	}
}
add_action( 'admin_footer', 'clientharbor_asset_print_data', 5 );
add_action( 'wp_footer', 'clientharbor_asset_print_data', 5 );
add_action( 'login_footer', 'clientharbor_asset_print_data', 5 );

/**
 * Sends only fixed resource metadata, including for empty errors.
 *
 * @since 1.0.0
 * @param string $format Validated css/js or safe css error default.
 * @param int    $status HTTP disposition.
 */
function clientharbor_asset_headers( $format, $status ) {
	status_header( $status );
	nocache_headers();
	header( 'Content-Type: ' . ( 'js' === $format ? 'application/javascript; charset=UTF-8' : 'text/css; charset=UTF-8' ) );
	header( 'X-Content-Type-Options: nosniff' );
	header( 'Cross-Origin-Resource-Policy: same-origin' );
	header( 'Cache-Control: no-store, private, max-age=0' );
}

/**
 * Finishes with an empty typed error, without HTML or private details.
 *
 * @since 1.0.0
 * @param int    $status HTTP failure status.
 * @param string $format Optional. Safe response format. Default css.
 */
function clientharbor_asset_empty_response( $status, $format = 'css' ) {
	clientharbor_asset_headers( $format, $status );
	exit;
}

/**
 * Serves currently authorized digest-matched bytes without content rendering.
 *
 * @since 1.0.0
 */
function clientharbor_asset_serve() {
	// Native filter input is unslashed HTTP data, independent of WordPress magic quotes.
	$method = filter_input( INPUT_SERVER, 'REQUEST_METHOD', FILTER_UNSAFE_RAW );
	if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
		header( 'Allow: GET, HEAD' );
		clientharbor_asset_empty_response( 405 );
	}
	$query = filter_input_array( INPUT_GET, FILTER_UNSAFE_RAW );
	if ( ! is_array( $query ) ) {
		clientharbor_asset_empty_response( 400 );
	}
	// Every URL field is an exact ASCII identifier, not free-form customer content.
	foreach ( $query as $field => $value ) {
		if ( ! is_string( $field ) || ! is_string( $value ) || 1 !== preg_match( '/^[a-zA-Z0-9_-]+$/D', $field ) || 1 !== preg_match( '/^[a-zA-Z0-9_-]+$/D', $value ) ) {
			clientharbor_asset_empty_response( 400 );
		}
	}
	if ( ! isset( $query['action'], $query['kind'], $query['format'], $query['rev'] ) || 'clientharbor_asset' !== $query['action'] || 1 !== preg_match( '/^[a-f0-9]{64}$/D', $query['rev'] ) ) {
		clientharbor_asset_empty_response( 400 ); }
	$format   = $query['format'];
	$identity = array_diff_key( $query, array_flip( array( 'action', 'kind', 'format', 'rev', '_wpnonce' ) ) );
	$identity = clientharbor_asset_identity( $query['kind'], $format, $identity, true );
	if ( is_wp_error( $identity ) ) {
		clientharbor_asset_empty_response( 400, $format ); }
	$document = clientharbor_asset_document_url();
	if ( is_wp_error( $document ) ) {
		clientharbor_asset_empty_response( 400, $format );
	}
	if ( 'js' === $format && wp_parse_url( $document, PHP_URL_PATH ) !== wp_parse_url( admin_url( 'admin-post.php' ), PHP_URL_PATH ) ) {
		clientharbor_asset_empty_response( 400, $format );
	}
	$public = clientharbor_asset_public( $query['kind'], $identity );
	if ( $public && isset( $query['_wpnonce'] ) ) {
		clientharbor_asset_empty_response( 400, $format ); }
	if ( ! $public && ( ! is_user_logged_in() || ! isset( $query['_wpnonce'] ) || ! wp_verify_nonce( $query['_wpnonce'], clientharbor_asset_nonce_action( $query['kind'], $format, $identity, $query['rev'] ) ) ) ) {
		clientharbor_asset_empty_response( 403, $format ); }
	$resource = clientharbor_asset_body( $query['kind'], $format, $identity );
	if ( is_wp_error( $resource ) ) {
		$data   = $resource->get_error_data();
		$status = is_array( $data ) && isset( $data['status'] ) && in_array( $data['status'], array( 400, 403, 404, 503 ), true ) ? $data['status'] : 403;
		clientharbor_asset_empty_response( $status, $format );
	}
	if ( ! hash_equals( hash( 'sha256', $resource['body'] ), $query['rev'] ) ) {
		clientharbor_asset_empty_response( 404, $format ); }
	if ( 'HEAD' === $method ) {
		clientharbor_asset_headers( $format, 200 );
		exit; }
	// A private PHP stream preserves CSS/JS bytes; HTML escaping would corrupt them.
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Constant private response stream; WP_Filesystem cannot stream exact authorized CSS/JS bytes.
	$stream = fopen( 'php://temp', 'w+b' );
	if ( false === $stream ) {
		clientharbor_asset_empty_response( 503, $format ); }
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Buffer the exact provider bytes and verify the full write before sending response headers.
	$ready = strlen( $resource['body'] ) === fwrite( $stream, $resource['body'] ) && rewind( $stream );
	clientharbor_asset_headers( $format, $ready ? 200 : 503 );
	if ( $ready ) {
		fpassthru( $stream ); }
	// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- Close the same private response stream on both buffered success and failure paths.
	fclose( $stream );
	exit;
}
add_action( 'admin_post_clientharbor_asset', 'clientharbor_asset_serve' );
add_action( 'admin_post_nopriv_clientharbor_asset', 'clientharbor_asset_serve' );

/**
 * Dispatches the exact marker after normal initialization and before redirects.
 *
 * @since 1.0.0
 */
function clientharbor_asset_dispatch() {
	$action = filter_input( INPUT_GET, 'action', FILTER_UNSAFE_RAW );
	if ( 'clientharbor_asset' === $action ) {
		clientharbor_asset_serve();
	}
}
add_action( 'init', 'clientharbor_asset_dispatch', PHP_INT_MAX );
