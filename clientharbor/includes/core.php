<?php
/**
 * Shared permissions, native storage, settings and lifecycle.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks current agency management authority.
 *
 * @since 1.0.0
 * @return bool Whether the current account can configure the workspace.
 */
function clientharbor_can_manage() {
	return current_user_can( 'manage_options' );
}

/**
 * Checks current trusted-code authoring authority.
 *
 * @since 1.0.0
 * @return bool Whether the current author has both required capabilities.
 */
function clientharbor_can_author_code() {
	return clientharbor_can_manage() && current_user_can( 'unfiltered_html' );
}

/**
 * Registers a module's defaults and complete-value validator.
 *
 * @since 1.0.0
 * @param string   $module Module key.
 * @param array    $defaults Safe initial values.
 * @param callable $validator Incoming/existing settings validator.
 * @return bool Whether a unique valid registration was accepted.
 */
function clientharbor_register_settings_module( $module, $defaults, $validator ) {
	if ( ! is_string( $module ) || ! preg_match( '/^[a-z][a-z0-9_]*$/D', $module ) || ! is_array( $defaults ) || ! is_callable( $validator ) ) {
		return false;
	}
	if ( ! isset( $GLOBALS['clientharbor_settings_modules'] ) ) {
		$GLOBALS['clientharbor_settings_modules'] = array();
	}
	if ( isset( $GLOBALS['clientharbor_settings_modules'][ $module ] ) ) {
		return false;
	}
	$GLOBALS['clientharbor_settings_modules'][ $module ] = array(
		'defaults'  => $defaults,
		'validator' => $validator,
	);
	return true;
}

/**
 * Gets a registered module's settings with safe defaults.
 *
 * @since 1.0.0
 * @param string $module Registered module key.
 * @return array Complete settings, or an empty array for an unknown module.
 */
function clientharbor_get_settings( $module ) {
	if ( ! is_string( $module ) || ! isset( $GLOBALS['clientharbor_settings_modules'][ $module ] ) ) {
		return array();
	}
	$defaults = $GLOBALS['clientharbor_settings_modules'][ $module ]['defaults'];
	$saved    = get_option( 'clientharbor_' . $module, array() );
	return array_replace( $defaults, is_array( $saved ) ? $saved : array() );
}

/**
 * Saves one complete validated module without changing other modules.
 *
 * @since 1.0.0
 * @param string $module Registered module key.
 * @param array  $incoming Unslashed incoming fields.
 * @return true|WP_Error True on accepted persistence, or a validation error.
 */
function clientharbor_save_settings( $module, $incoming ) {
	if ( ! clientharbor_can_manage() ) {
		return new WP_Error( 'clientharbor_forbidden', __( 'You cannot change these settings.', 'clientharbor' ) );
	}
	if ( ! is_string( $module ) || ! isset( $GLOBALS['clientharbor_settings_modules'][ $module ] ) || ! is_array( $incoming ) ) {
		return new WP_Error( 'clientharbor_invalid_module', __( 'Choose valid settings to save.', 'clientharbor' ) );
	}
	$existing = clientharbor_get_settings( $module );
	$next     = call_user_func( $GLOBALS['clientharbor_settings_modules'][ $module ]['validator'], $incoming, $existing );
	if ( is_wp_error( $next ) ) {
		return $next;
	}
	if ( ! is_array( $next ) ) {
		return new WP_Error( 'clientharbor_invalid_settings', __( 'The settings could not be validated.', 'clientharbor' ) );
	}
	if ( $next === $existing ) {
		return true;
	}
	update_option( 'clientharbor_' . $module, $next, false );
	if ( get_option( 'clientharbor_' . $module ) !== $next ) {
		return new WP_Error( 'clientharbor_save_failed', __( 'The settings could not be saved. Try again.', 'clientharbor' ) );
	}
	return true;
}

/**
 * Resolves an owned management URL.
 *
 * @since 1.0.0
 * @param string $section Optional. Management section. Default dashboards.
 * @return string An owned administrative URL.
 */
function clientharbor_admin_url( $section = 'dashboards' ) {
	$allowed = array( 'dashboards', 'admin-pages', 'navigation', 'branding', 'experience', 'advanced', 'tools', 'portability', 'instructions' );
	if ( ! in_array( $section, $allowed, true ) ) {
		$section = 'dashboards';
	}
	return add_query_arg( 'page', 'clientharbor-' . $section, admin_url( 'admin.php' ) );
}

/**
 * Detects an authorized presentation recovery request.
 *
 * @since 1.0.0
 * @return bool Whether owned presentation must be suppressed.
 */
function clientharbor_is_recovery() {
	if ( defined( 'CLIENTHARBOR_DISABLE_PRESENTATION' ) && CLIENTHARBOR_DISABLE_PRESENTATION ) {
		return true;
	}
	$requested_page = filter_input( INPUT_GET, 'page', FILTER_UNSAFE_RAW );
	$page           = is_string( $requested_page ) ? sanitize_key( $requested_page ) : '';
	return clientharbor_can_manage() && ( 'clientharbor-tools' === $page || ( function_exists( 'clientharbor_tools_recovery' ) && clientharbor_tools_recovery() ) );
}

/**
 * Gets preserved failed-save values for the current manager.
 *
 * @since 1.0.0
 * @param string $module Registered settings key.
 * @return array Draft values or saved settings.
 */
function clientharbor_get_form_values( $module ) {
	if ( clientharbor_can_manage() ) {
		$feedback = get_transient( 'clientharbor_feedback_' . get_current_user_id() );
		if ( is_array( $feedback ) && isset( $feedback['module'], $feedback['draft'] ) && $module === $feedback['module'] && is_array( $feedback['draft'] ) ) {
			return array_replace( clientharbor_get_settings( $module ), $feedback['draft'] );
		}
	}
	return clientharbor_get_settings( $module );
}

/**
 * Prints a protected module settings form.
 *
 * @since 1.0.0
 * @param string $module Registered settings key.
 * @param string $page Return section.
 */
function clientharbor_settings_form_start( $module, $page ) {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="clientharbor-settings-form">';
	echo '<input type="hidden" name="action" value="clientharbor_save_settings">';
	echo '<input type="hidden" name="module" value="' . esc_attr( $module ) . '">';
	echo '<input type="hidden" name="return_page" value="' . esc_attr( $page ) . '">';
	wp_nonce_field( 'clientharbor_save_' . $module );
}

/**
 * Ends a module settings form with its explicit save action.
 *
 * @since 1.0.0
 * @param string $label Optional. Submit label. Default Save Changes.
 */
function clientharbor_settings_form_end( $label = '' ) {
	submit_button( '' === $label ? __( 'Save Changes', 'clientharbor' ) : $label );
	echo '<input type="hidden" name="clientharbor_form_complete" value="1">';
	echo '</form>';
}

/**
 * Displays current manager feedback without exposing private fields.
 *
 * @since 1.0.0
 */
function clientharbor_notice() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	$feedback = get_transient( 'clientharbor_feedback_' . get_current_user_id() );
	if ( ! is_array( $feedback ) || ! isset( $feedback['message'], $feedback['error'] ) ) {
		return;
	}
	echo '<div class="notice ' . ( $feedback['error'] ? 'notice-error' : 'notice-success' ) . '"><p>' . esc_html( $feedback['message'] ) . '</p></div>';
	if ( ! $feedback['error'] ) {
		delete_transient( 'clientharbor_feedback_' . get_current_user_id() );
	}
}

/**
 * Handles an explicitly authorized browser settings save.
 *
 * @since 1.0.0
 */
function clientharbor_handle_settings_save() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot change these settings.', 'clientharbor' ), 403 );
	}
	$module = isset( $_POST['module'] ) && is_string( $_POST['module'] ) ? sanitize_key( wp_unslash( $_POST['module'] ) ) : '';
	check_admin_referer( 'clientharbor_save_' . $module );
	if ( ! isset( $_POST['clientharbor_form_complete'] ) || '1' !== $_POST['clientharbor_form_complete'] ) {
		wp_die( esc_html__( 'The settings form was incomplete. No settings were changed. Reduce the number of entries or increase the server input limit, then try again.', 'clientharbor' ), '', array( 'response' => 400 ) );
	}
	$page           = isset( $_POST['return_page'] ) && is_string( $_POST['return_page'] ) ? sanitize_key( wp_unslash( $_POST['return_page'] ) ) : 'dashboards';
	$request_fields = filter_input( INPUT_POST, 'clientharbor_settings', FILTER_UNSAFE_RAW, FILTER_REQUIRE_ARRAY );
	$incoming       = is_array( $request_fields ) ? $request_fields : array();
	$result         = clientharbor_save_settings( $module, $incoming );
	$draft          = $incoming;
	foreach ( array_keys( $draft ) as $key ) {
		if ( preg_match( '/secret|password|token|api_key/i', (string) $key ) ) {
			unset( $draft[ $key ] );
		}
	}
	set_transient(
		'clientharbor_feedback_' . get_current_user_id(),
		array(
			'module'  => $module,
			'error'   => is_wp_error( $result ),
			'message' => is_wp_error( $result ) ? $result->get_error_message() : __( 'Settings saved.', 'clientharbor' ),
			'draft'   => is_wp_error( $result ) ? $draft : array(),
		),
		10 * MINUTE_IN_SECONDS
	);
	$destination = clientharbor_admin_url( $page );
	if ( 'advanced' === $page ) {
		$categories = array(
			'code'         => 'custom-code',
			'data'         => 'email-privacy',
			'mail_log'     => 'email-privacy',
			'productivity' => 'display-editing',
			'search'       => 'display-editing',
			'support'      => 'email-privacy',
			'text'         => 'display-editing',
		);
		if ( isset( $categories[ $module ] ) ) {
			$destination = add_query_arg( 'category', $categories[ $module ], $destination );
		}
	}
	wp_safe_redirect( $destination );
	exit;
}
add_action( 'admin_post_clientharbor_save_settings', 'clientharbor_handle_settings_save' );

/**
 * Validates an explicit existing-role/user audience.
 *
 * @since 1.0.0
 * @param array $audience Typed all/roles/users values.
 * @return array|WP_Error Normalized audience or an error.
 */
function clientharbor_validate_audience( $audience ) {
	if ( ! is_array( $audience ) || ! isset( $audience['all'], $audience['roles'], $audience['users'] ) || ! is_bool( $audience['all'] ) || ! is_array( $audience['roles'] ) || ! is_array( $audience['users'] ) ) {
		return new WP_Error( 'clientharbor_invalid_audience', __( 'Choose a valid audience.', 'clientharbor' ) );
	}
	$roles = array();
	$users = array();
	foreach ( $audience['roles'] as $role ) {
		if ( ! is_string( $role ) || ! wp_roles()->is_role( $role ) ) {
			return new WP_Error( 'clientharbor_missing_role', __( 'An audience role no longer exists.', 'clientharbor' ) );
		}
		$roles[] = $role;
	}
	foreach ( $audience['users'] as $user_id ) {
		if ( ! is_int( $user_id ) || 1 > $user_id || ! get_userdata( $user_id ) ) {
			return new WP_Error( 'clientharbor_missing_user', __( 'An audience account no longer exists.', 'clientharbor' ) );
		}
		$users[] = $user_id;
	}
	return array(
		'all'   => $audience['all'],
		'roles' => array_values( array_unique( $roles ) ),
		'users' => array_values( array_unique( $users ) ),
	);
}

/**
 * Applies the shared active-record audience predicate.
 *
 * @since 1.0.0
 * @param int   $user_id Existing viewer ID.
 * @param array $record Typed record.
 * @return bool Whether this account may view rendered content.
 */
function clientharbor_can_view( $user_id, $record ) {
	if ( ! is_int( $user_id ) || 1 > $user_id || ! is_array( $record ) || ! isset( $record['active'], $record['audience'] ) || true !== $record['active'] || ! user_can( $user_id, 'read' ) ) {
		return false;
	}
	$audience = clientharbor_validate_audience( $record['audience'] );
	if ( is_wp_error( $audience ) ) {
		return false;
	}
	if ( $audience['all'] ) {
		return true;
	}
	if ( array() === $audience['roles'] && array() === $audience['users'] ) {
		return false;
	}
	$user       = get_userdata( $user_id );
	$role_match = array() === $audience['roles'] || array() !== array_intersect( $user->roles, $audience['roles'] );
	$user_match = array() === $audience['users'] || in_array( $user_id, $audience['users'], true );
	return $role_match && $user_match;
}

/**
 * Defines typed content-record defaults.
 *
 * @since 1.0.0
 * @return array Safe inactive record defaults.
 */
function clientharbor_record_defaults() {
	return array(
		'id'            => 0,
		'kind'          => 'dashboard',
		'slug'          => '',
		'title'         => '',
		'content'       => '',
		'content_mode'  => 'widgets',
		'active'        => false,
		'audience'      => array(
			'all'   => false,
			'roles' => array(),
			'users' => array(),
		),
		'priority'      => 10,
		'widgets'       => array(),
		'columns'       => 2,
		'force_order'   => false,
		'full_width'    => false,
		'menu_parent'   => 'clientharbor-dashboards',
		'menu_position' => 60,
		'icon'          => 'dashicons-admin-page',
		'destination'   => '',
		'hide_title'    => false,
		'hide_notices'  => false,
		'margin'        => 24,
	);
}

/**
 * Reads an owned record after the requested authority check.
 *
 * @since 1.0.0
 * @param int    $id Owned record ID.
 * @param string $operation Optional. Manage, render or internal PHP policy read. Default manage.
 * @return array|WP_Error Typed authorized source or an error.
 */
function clientharbor_get_record( $id, $operation = 'manage' ) {
	if ( ! is_int( $id ) || 1 > $id || ! in_array( $operation, array( 'manage', 'render', 'internal' ), true ) ) {
		return new WP_Error( 'clientharbor_invalid_record', __( 'Choose a valid workspace item.', 'clientharbor' ) );
	}
	$post = get_post( $id );
	if ( ! $post || 'clientharbor_layout' !== $post->post_type || 'trash' === $post->post_status ) {
		return new WP_Error( 'clientharbor_missing_record', __( 'This workspace item is unavailable.', 'clientharbor' ) );
	}
	$meta              = get_post_meta( $id, '_clientharbor_record', true );
	$record            = array_replace( clientharbor_record_defaults(), is_array( $meta ) ? $meta : array() );
	$record['id']      = $id;
	$record['title']   = $post->post_title;
	$record['content'] = $post->post_content;
	$record['slug']    = $post->post_name;
	if ( 'manage' === $operation && ! clientharbor_can_manage() ) {
		return new WP_Error( 'clientharbor_forbidden', __( 'You cannot edit this workspace item.', 'clientharbor' ) );
	}
	if ( 'render' === $operation && ! clientharbor_can_view( get_current_user_id(), $record ) ) {
		return new WP_Error( 'clientharbor_forbidden', __( 'You cannot view this workspace item.', 'clientharbor' ) );
	}
	return $record;
}

/**
 * Queries owned records for internal policy consumers.
 *
 * @since 1.0.0
 * @param string $kind Dashboard or page.
 * @param bool   $active_only Optional. Active records only. Default false.
 * @return array Typed records, sorted by saved priority and ID.
 */
function clientharbor_query_records( $kind, $active_only = false ) {
	if ( ! in_array( $kind, array( 'dashboard', 'page' ), true ) ) {
		return array();
	}
	$ids     = get_posts(
		array(
			'post_type'   => 'clientharbor_layout',
			'post_status' => array( 'private', 'draft' ),
			'numberposts' => -1,
			'fields'      => 'ids',
			'orderby'     => 'ID',
			'order'       => 'ASC',
		)
	);
	$records = array();
	foreach ( $ids as $id ) {
		$record = clientharbor_get_record( (int) $id, 'internal' );
		if ( ! is_wp_error( $record ) && $kind === $record['kind'] && ( ! $active_only || true === $record['active'] ) ) {
			$records[] = $record;
		}
	}
	usort( $records, 'clientharbor_compare_records' );
	return $records;
}

/**
 * Compares deterministic dashboard assignment priority.
 *
 * @since 1.0.0
 * @param array $left First record.
 * @param array $right Second record.
 * @return int Comparison result.
 */
function clientharbor_compare_records( $left, $right ) {
	$priority = $left['priority'] <=> $right['priority'];
	return 0 === $priority ? $left['id'] <=> $right['id'] : $priority;
}

/**
 * Lists source records for managers.
 *
 * @since 1.0.0
 * @param string $kind Optional. Dashboard or page. Default dashboard.
 * @param bool   $active_only Optional. Only active. Default false.
 * @return array Managed records, or no source for a nonmanager.
 */
function clientharbor_get_records( $kind = 'dashboard', $active_only = false ) {
	return clientharbor_can_manage() ? clientharbor_query_records( $kind, $active_only ) : array();
}

/**
 * Lists internally authorized render candidates.
 *
 * @since 1.0.0
 * @param string $kind Optional. Record kind. Default page.
 * @param int    $user_id Optional. Existing account; zero uses current.
 * @return array Audience-authorized records for an internal consumer.
 */
function clientharbor_get_viewable_records( $kind = 'page', $user_id = 0 ) {
	$viewer = 0 === $user_id ? get_current_user_id() : $user_id;
	$result = array();
	foreach ( clientharbor_query_records( $kind, true ) as $record ) {
		if ( clientharbor_can_view( $viewer, $record ) ) {
			$result[] = $record;
		}
	}
	return $result;
}

/**
 * Resolves the current account's first matching dashboard.
 *
 * @since 1.0.0
 * @param int $user_id Existing account.
 * @return int Matching owned ID, or zero for normal WordPress.
 */
function clientharbor_resolve_dashboard( $user_id ) {
	$records = clientharbor_get_viewable_records( 'dashboard', $user_id );
	return array() === $records ? 0 : $records[0]['id'];
}

/**
 * Validates an authorized typed native content record without writing.
 *
 * @since 1.0.0
 * @param array $incoming Typed complete or partial managed record.
 * @return array|WP_Error Normalized record or a useful validation error.
 */
function clientharbor_validate_record( $incoming ) {
	if ( ! clientharbor_can_manage() || ! is_array( $incoming ) ) {
		return new WP_Error( 'clientharbor_forbidden', __( 'You cannot save this workspace item.', 'clientharbor' ) );
	}
	$existing = clientharbor_record_defaults();
	if ( isset( $incoming['id'] ) && 0 !== $incoming['id'] ) {
		$existing = clientharbor_get_record( $incoming['id'] );
		if ( is_wp_error( $existing ) ) {
			return $existing;
		}
	}
	if ( array_diff( array_keys( $incoming ), array_keys( $existing ) ) ) {
		return new WP_Error( 'clientharbor_unknown_field', __( 'The workspace contains an unsupported field.', 'clientharbor' ) );
	}
	$record = array_replace( $existing, $incoming );
	if ( ! is_int( $record['id'] ) || ! in_array( $record['kind'], array( 'dashboard', 'page' ), true ) || ! is_string( $record['title'] ) || '' === trim( $record['title'] ) || ! is_string( $record['content'] ) || ! in_array( $record['content_mode'], array( 'widgets', 'blocks', 'elementor', 'html', 'link', 'frame' ), true ) ) {
		return new WP_Error( 'clientharbor_invalid_record', __( 'Enter a title and valid content type.', 'clientharbor' ) );
	}
	foreach ( array( 'active', 'force_order', 'full_width', 'hide_title', 'hide_notices' ) as $field ) {
		if ( ! is_bool( $record[ $field ] ) ) {
			return new WP_Error( 'clientharbor_invalid_flag', __( 'Choose a valid on or off value.', 'clientharbor' ) );
		}
	}
	foreach ( array( 'priority', 'columns', 'menu_position', 'margin' ) as $field ) {
		if ( ! is_int( $record[ $field ] ) ) {
			return new WP_Error( 'clientharbor_invalid_number', __( 'Enter valid whole-number layout values.', 'clientharbor' ) );
		}
	}
	if ( 1 > $record['columns'] || 4 < $record['columns'] || 0 > $record['margin'] || 100 < $record['margin'] || ! is_array( $record['widgets'] ) ) {
		return new WP_Error( 'clientharbor_invalid_layout', __( 'Choose one to four columns and valid spacing.', 'clientharbor' ) );
	}
	$audience = clientharbor_validate_audience( $record['audience'] );
	if ( is_wp_error( $audience ) ) {
		return $audience;
	}
	if ( $record['active'] && ! $audience['all'] && array() === $audience['roles'] && array() === $audience['users'] ) {
		return new WP_Error( 'clientharbor_empty_audience', __( 'Choose an audience before activating this item.', 'clientharbor' ) );
	}
	$record['audience'] = $audience;
	foreach ( array( 'slug', 'icon', 'menu_parent', 'destination' ) as $field ) {
		if ( ! is_string( $record[ $field ] ) ) {
			return new WP_Error( 'clientharbor_invalid_text', __( 'Enter valid navigation values.', 'clientharbor' ) );
		}
	}
	$record['slug'] = sanitize_title( '' === $record['slug'] ? $record['title'] : $record['slug'] );
	if ( '' === $record['slug'] || in_array( $record['slug'], array( 'wp-admin', 'wp-login', 'admin', 'login', 'feed', 'rest' ), true ) ) {
		return new WP_Error( 'clientharbor_invalid_slug', __( 'Choose a different item slug.', 'clientharbor' ) );
	}
	$collision = get_page_by_path( $record['slug'], OBJECT, 'clientharbor_layout' );
	if ( $collision && (int) $collision->ID !== $record['id'] ) {
		return new WP_Error( 'clientharbor_duplicate_slug', __( 'That item slug is already in use.', 'clientharbor' ) );
	}
	$record['title']       = sanitize_text_field( $record['title'] );
	$record['destination'] = esc_url_raw( $record['destination'], array( 'http', 'https' ) );
	$record['icon']        = sanitize_text_field( $record['icon'] );
	$record['menu_parent'] = sanitize_text_field( $record['menu_parent'] );
	if ( 'html' === $record['content_mode'] ) {
		$record['content'] = wp_kses_post( $record['content'] );
	}
	/**
	 * Validates original content before any owned record write.
	 *
	 * @since 1.0.0
	 * @param string|WP_Error $content Original content or error.
	 * @param string         $mode Declared content mode.
	 * @param array          $record Complete typed record.
	 */
	if ( 'widgets' === $record['content_mode'] ) {
		if ( ! function_exists( 'clientharbor_validate_core_widgets' ) ) {
			return new WP_Error( 'clientharbor_widget_validator_unavailable', __( 'The widget editor is unavailable.', 'clientharbor' ) );
		}
		$widgets = clientharbor_validate_core_widgets( $record['widgets'] );
		if ( is_wp_error( $widgets ) ) {
			return $widgets;
		}
		$record['widgets'] = $widgets;
	}
	$content = apply_filters( 'clientharbor_validate_content', $record['content'], $record['content_mode'], $record );
	if ( is_wp_error( $content ) ) {
		return $content;
	}
	if ( ! is_string( $content ) ) {
		return new WP_Error( 'clientharbor_invalid_content', __( 'The content could not be validated.', 'clientharbor' ) );
	}
	$record['content'] = $content;
	return $record;
}

/**
 * Saves an authorized typed native content record.
 *
 * @since 1.0.0
 * @param array $incoming Typed complete or partial managed record.
 * @return int|WP_Error Saved ID or a useful validation or persistence error.
 */
function clientharbor_save_record( $incoming ) {
	$record = clientharbor_validate_record( $incoming );
	if ( is_wp_error( $record ) ) {
		return $record;
	}
	$before           = 0 === $record['id'] ? null : clientharbor_get_record( $record['id'] );
	$content          = $record['content'];
	$previous_context = array();
	if ( function_exists( 'clientharbor_editor_write_context' ) ) {
		$previous_context = clientharbor_editor_write_context( $record );
	}
	try {
		$post_id = wp_insert_post(
			wp_slash(
				array(
					'ID'           => $record['id'],
					'post_type'    => 'clientharbor_layout',
					'post_status'  => 'private',
					'post_title'   => $record['title'],
					'post_name'    => $record['slug'],
					'post_content' => $content,
				)
			),
			true
		);
	} finally {
		if ( function_exists( 'clientharbor_editor_write_context' ) ) {
			clientharbor_editor_write_context( $previous_context );
		}
	}
	if ( is_wp_error( $post_id ) ) {
		return $post_id;
	}
	unset( $record['id'], $record['title'], $record['content'], $record['slug'] );
	if ( get_post_meta( $post_id, '_clientharbor_record', true ) !== $record ) {
		update_post_meta( $post_id, '_clientharbor_record', wp_slash( $record ) );
	}
	if ( get_post_meta( $post_id, '_clientharbor_record', true ) !== $record ) {
		return new WP_Error(
			'clientharbor_record_metadata_failed',
			__( 'The workspace details could not be saved. Review the item before retrying.', 'clientharbor' ),
			array(
				'affected_id'   => (int) $post_id,
				'created'       => null === $before,
				'before_record' => $before,
			)
		);
	}
	return (int) $post_id;
}

/**
 * Trashes only an explicitly managed owned record.
 *
 * @since 1.0.0
 * @param int $id Owned ID.
 * @return true|WP_Error Accepted deletion or error.
 */
function clientharbor_delete_record( $id ) {
	$record = clientharbor_get_record( $id );
	if ( is_wp_error( $record ) ) {
		return $record;
	}
	return wp_trash_post( $id ) ? true : new WP_Error( 'clientharbor_delete_failed', __( 'This item could not be removed.', 'clientharbor' ) );
}

/**
 * Defines finite workspace markup for native content and generated controls.
 *
 * Post-content HTML is extended only for the actual protected support form,
 * owned document frames and simple geometric icons. Executable elements and
 * event attributes are absent. Trusted scripts use the WordPress asset API.
 *
 * @since 1.0.0
 * @return array Allowed tags and attributes for wp_kses at the output boundary.
 */
function clientharbor_workspace_allowed_html() {
	$allowed = wp_kses_allowed_html( 'post' );
	$extra   = array(
		'form'     => array( 'action', 'method', 'accept-charset', 'novalidate' ),
		'input'    => array( 'type', 'name', 'value', 'placeholder', 'autocomplete', 'inputmode', 'required', 'disabled', 'readonly', 'checked', 'multiple', 'min', 'max', 'minlength', 'maxlength', 'step', 'pattern' ),
		'textarea' => array( 'name', 'rows', 'cols', 'placeholder', 'autocomplete', 'required', 'disabled', 'readonly', 'minlength', 'maxlength', 'wrap' ),
		'select'   => array( 'name', 'size', 'multiple', 'required', 'disabled', 'autocomplete' ),
		'option'   => array( 'value', 'label', 'selected', 'disabled' ),
		'optgroup' => array( 'label', 'disabled' ),
		'button'   => array( 'type', 'name', 'value', 'disabled' ),
		'label'    => array( 'for' ),
		'fieldset' => array( 'name', 'disabled' ),
		'legend'   => array(),
		'template' => array(),
		'iframe'   => array( 'src', 'title', 'width', 'height', 'loading', 'allow', 'allowfullscreen', 'referrerpolicy', 'sandbox' ),
		'svg'      => array( 'xmlns', 'viewbox', 'width', 'height', 'focusable', 'fill', 'stroke' ),
		'g'        => array( 'transform', 'fill', 'stroke', 'opacity' ),
		'path'     => array( 'd', 'fill', 'stroke', 'stroke-width', 'fill-rule', 'clip-rule', 'stroke-linecap', 'stroke-linejoin', 'transform' ),
		'circle'   => array( 'cx', 'cy', 'r', 'fill', 'stroke', 'stroke-width' ),
		'ellipse'  => array( 'cx', 'cy', 'rx', 'ry', 'fill', 'stroke', 'stroke-width' ),
		'rect'     => array( 'x', 'y', 'width', 'height', 'rx', 'ry', 'fill', 'stroke', 'stroke-width' ),
		'line'     => array( 'x1', 'y1', 'x2', 'y2', 'stroke', 'stroke-width' ),
		'polyline' => array( 'points', 'fill', 'stroke', 'stroke-width' ),
		'polygon'  => array( 'points', 'fill', 'stroke', 'stroke-width' ),
		'desc'     => array(),
		'title'    => array(),
	);
	foreach ( $extra as $tag => $attributes ) {
		$allowed[ $tag ] = array_merge( $allowed[ $tag ] ?? array(), array_fill_keys( $attributes, true ) );
	}
	$global = array_fill_keys( array( 'id', 'class', 'style', 'title', 'role', 'tabindex', 'hidden', 'data-*', 'aria-label', 'aria-labelledby', 'aria-describedby', 'aria-controls', 'aria-expanded', 'aria-hidden', 'aria-live', 'aria-atomic', 'aria-modal', 'aria-disabled', 'aria-invalid', 'aria-required', 'aria-selected', 'aria-current', 'aria-haspopup' ), true );
	foreach ( $allowed as $tag => $attributes ) {
		$allowed[ $tag ] = array_merge( $attributes, $global );
	}
	foreach ( array( 'script', 'style', 'object', 'embed', 'link', 'meta' ) as $tag ) {
		unset( $allowed[ $tag ] );
	}
	return $allowed;
}
/**
 * Renders authorized content through mode-specific adapters.
 *
 * @since 1.0.0
 * @param int    $id Owned ID.
 * @param string $context Optional. Render context. Default page.
 * @return string|WP_Error Rendered HTML or an authorization/adapter error.
 */
function clientharbor_render_record( $id, $context = 'page' ) {
	$record = clientharbor_get_record( $id, 'render' );
	if ( is_wp_error( $record ) ) {
		return $record;
	}
	$output = null;
	if ( 'html' === $record['content_mode'] ) {
		$output = function_exists( 'clientharbor_tokens' ) ? clientharbor_tokens( $record['content'], 'html' ) : wp_kses_post( $record['content'] );
	}
	/**
	 * Renders a validated authorized record using its selected mode.
	 *
	 * @since 1.0.0
	 * @param string|WP_Error|null $output Rendered HTML or unhandled state.
	 * @param array                $record Authorized typed record.
	 * @param string               $context Actual rendering surface.
	 */
	$output = apply_filters( 'clientharbor_render_content', $output, $record, $context );
	if ( null === $output ) {
		return new WP_Error( 'clientharbor_renderer_unavailable', __( 'This content is currently unavailable.', 'clientharbor' ) );
	}
	return $output;
}

/**
 * Registers the private manager-authored content type.
 *
 * @since 1.0.0
 */
function clientharbor_register_content() {
	$capabilities = array();
	foreach ( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ) as $capability ) {
		$capabilities[ $capability ] = 'manage_options';
	}
	register_post_type(
		'clientharbor_layout',
		array(
			'labels'              => array(
				'name'          => __( 'Workspace Content', 'clientharbor' ),
				'singular_name' => __( 'Workspace Item', 'clientharbor' ),
			),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_menu'        => false,
			'show_in_nav_menus'   => false,
			'show_in_rest'        => true,
			'has_archive'         => false,
			'rewrite'             => false,
			'query_var'           => false,
			'supports'            => array( 'title', 'editor', 'revisions', 'custom-fields' ),
			'capabilities'        => $capabilities,
			'map_meta_cap'        => false,
		)
	);
}
add_action( 'init', 'clientharbor_register_content', 5 );

/**
 * Gates every owned source REST route before callbacks.
 *
 * @since 1.0.0
 * @param mixed           $result Existing pre-dispatch result.
 * @param WP_REST_Server  $server REST server.
 * @param WP_REST_Request $request Current request.
 * @return mixed Existing result or an explicit manager-only error.
 */
function clientharbor_guard_source_rest( $result, $server, $request ) {
	unset( $server );
	if ( preg_match( '#^/wp/v2/clientharbor_layout(?:/|$)#', $request->get_route() ) && ! clientharbor_can_manage() ) {
		return new WP_Error( 'clientharbor_source_forbidden', __( 'You cannot access workspace source.', 'clientharbor' ), array( 'status' => rest_authorization_required_code() ) );
	}
	return $result;
}
add_filter( 'rest_pre_dispatch', 'clientharbor_guard_source_rest', 5, 3 );

/**
 * Keeps native REST saves nonpublic.
 *
 * @since 1.0.0
 * @param stdClass|WP_Error $post Prepared private content.
 * @param WP_REST_Request   $request Current authorized request.
 * @return stdClass|WP_Error Private source or authorization error.
 */
function clientharbor_private_rest_save( $post, $request ) {
	unset( $request );
	if ( ! clientharbor_can_manage() ) {
		return new WP_Error( 'clientharbor_forbidden', __( 'You cannot change workspace source.', 'clientharbor' ), array( 'status' => 403 ) );
	}
	if ( ! is_wp_error( $post ) ) {
		$post->post_status = 'private';
	}
	return $post;
}
add_filter( 'rest_pre_insert_clientharbor_layout', 'clientharbor_private_rest_save', 5, 2 );

/**
 * Initializes only owned non-destructive defaults.
 *
 * @since 1.0.0
 */
function clientharbor_activate() {
	add_option( 'clientharbor_version', CLIENTHARBOR_VERSION, '', false );

	clientharbor_register_content();
}

/**
 * Releases presentation hooks without deleting customer content.
 *
 * @since 1.0.0
 */
function clientharbor_deactivate() {
	/**
	 * Releases selected owned runtime resources.
	 *
	 * @since 1.0.0
	 */
	do_action( 'clientharbor_deactivate' );
}
