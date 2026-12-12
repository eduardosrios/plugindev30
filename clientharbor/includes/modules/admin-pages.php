<?php
/**
 * Private custom admin page management, placement and direct authorization.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates the independent page-presentation module switch.
 *
 * @since 1.0.0
 * @param array $incoming Submitted module values.
 * @param array $existing Existing complete module settings.
 * @return array|WP_Error Complete settings or invalid switch error.
 */
function clientharbor_pages_validate_settings( $incoming, $existing ) {
	if ( array_diff( array_keys( $incoming ), array( 'enabled' ) ) ) {
		return new WP_Error( 'clientharbor_pages_setting', __( 'The Admin Pages setting is unsupported.', 'clientharbor' ) );
	}
	if ( isset( $incoming['enabled'] ) ) {
		if ( ! in_array( $incoming['enabled'], array( true, false, '0', '1', 0, 1 ), true ) ) {
			return new WP_Error( 'clientharbor_pages_switch', __( 'Choose whether Admin Pages is enabled.', 'clientharbor' ) );
		}
		$existing['enabled'] = in_array( $incoming['enabled'], array( true, '1', 1 ), true );
	}
	return $existing;
}
clientharbor_register_settings_module( 'pages', array( 'enabled' => true ), 'clientharbor_pages_validate_settings' );

/**
 * Gets the stable owned destination slug for one typed page.
 *
 * @since 1.0.0
 * @param array $record Typed owned page.
 * @return string WordPress admin menu slug.
 */
function clientharbor_page_menu_slug( $record ) {
	return 'clientharbor-page-' . $record['slug'];
}

/**
 * Checks the native registered menu capability for the actual current account.
 *
 * WordPress current_user_can delegates through user_can to this same public
 * WP_User method. This preserves native meta-capability mapping and filters.
 *
 * @since 1.0.0
 * @param mixed $capability Native menu registration capability.
 * @return bool Whether this account may use the actual parent menu.
 */
function clientharbor_page_parent_allowed( $capability ) {
	return is_string( $capability ) && '' !== $capability && wp_get_current_user()->has_cap( $capability );
}

/**
 * Lists actual existing parent menus for the manager's placement control.
 *
 * @since 1.0.0
 * @return array Parent slug to readable native title.
 */
function clientharbor_page_parent_choices() {
	$choices = array( 'top' => __( 'Top-level menu', 'clientharbor' ) );
	$menus   = isset( $GLOBALS['menu'] ) ? $GLOBALS['menu'] : array();
	foreach ( $menus as $menu ) {
		// The WordPress menu API owns this capability, including third-party registrations.
		$can_view = isset( $menu[1] ) && clientharbor_page_parent_allowed( $menu[1] );
		if ( isset( $menu[0], $menu[2] ) && $can_view && '' !== trim( wp_strip_all_tags( $menu[0] ) ) && ! str_starts_with( $menu[2], 'separator' ) && ! str_starts_with( $menu[2], 'clientharbor-page-' ) ) {
			$choices[ $menu[2] ] = wp_strip_all_tags( $menu[0] );
		}
	}
	return $choices;
}

/**
 * Registers only pages authorized for this actual viewing account.
 *
 * @since 1.0.0
 */
function clientharbor_pages_register_menus() {
	$settings = clientharbor_get_settings( 'pages' );
	if ( ! $settings['enabled'] || clientharbor_is_recovery() ) {
		return;
	}
	$parents = clientharbor_page_parent_choices();
	foreach ( clientharbor_get_viewable_records( 'page' ) as $record ) {
		$slug     = clientharbor_page_menu_slug( $record );
		$callback = static function () use ( $record ) {
			clientharbor_page_render_destination( $record['id'] );
		};
		$parent   = $record['menu_parent'];
		if ( 'top' === $parent || ! isset( $parents[ $parent ] ) ) {
			$hook = add_menu_page( $record['title'], $record['title'], 'read', $slug, $callback, $record['icon'], $record['menu_position'] );
		} else {
			$hook = add_submenu_page( $parent, $record['title'], $record['title'], 'read', $slug, $callback, $record['menu_position'] );
		}
		$GLOBALS['clientharbor_page_hooks'][ $hook ] = $record['id'];
	}
}
add_action( 'admin_menu', 'clientharbor_pages_register_menus', 60 );

/**
 * Checks an owned route for routing consumers without exposing private source.
 *
 * @since 1.0.0
 * @param bool   $allowed Earlier destination decision.
 * @param string $url Proposed destination.
 * @param int    $user_id Actual existing account ID.
 * @return bool Earlier decision or shared audience authorization for an owned page.
 */
function clientharbor_pages_route_allowed( $allowed, $url, $user_id ) {
	$query = wp_parse_url( $url, PHP_URL_QUERY );
	$args  = array();
	if ( is_string( $query ) ) {
		parse_str( $query, $args );
	}
	if ( ! isset( $args['page'] ) || ! is_string( $args['page'] ) || ! str_starts_with( $args['page'], 'clientharbor-page-' ) ) {
		return $allowed;
	}
	$target = wp_parse_url( $url );
	$admin  = wp_parse_url( admin_url( 'admin.php' ) );
	if ( ! is_array( $target ) || ! isset( $target['scheme'], $target['host'], $target['path'] ) || ! in_array( strtolower( $target['scheme'] ), array( 'http', 'https' ), true ) || strtolower( $target['host'] ) !== strtolower( $admin['host'] ) || ( $target['port'] ?? null ) !== ( $admin['port'] ?? null ) || isset( $target['user'] ) || isset( $target['pass'] ) ) {
		return false;
	}
	$settings = clientharbor_get_settings( 'pages' );
	if ( ! $settings['enabled'] || ( defined( 'CLIENTHARBOR_DISABLE_PRESENTATION' ) && CLIENTHARBOR_DISABLE_PRESENTATION ) || ( ( 0 === $user_id || get_current_user_id() === $user_id ) && clientharbor_is_recovery() ) ) {
		return false;
	}
	foreach ( clientharbor_get_viewable_records( 'page', $user_id ) as $record ) {
		if ( clientharbor_page_menu_slug( $record ) === $args['page'] ) {
			if ( $admin['path'] === $target['path'] ) {
				return true;
			}
			$parent = wp_parse_url( $record['menu_parent'], PHP_URL_PATH );
			return is_string( $parent ) && 1 === preg_match( '/^[a-z0-9_-]+\.php$/iD', $parent ) && wp_parse_url( admin_url( $parent ), PHP_URL_PATH ) === $target['path'];
		}
	}
	return false;
}
add_filter( 'clientharbor_route_allowed', 'clientharbor_pages_route_allowed', 10, 3 );

/**
 * Loads private editor controls and prepares native assets before the admin head.
 *
 * @since 1.0.0
 * @param string $hook Actual WordPress admin page hook.
 */
function clientharbor_pages_assets( $hook ) {
	if ( str_contains( $hook, 'clientharbor-admin-pages' ) || isset( $GLOBALS['clientharbor_page_hooks'][ $hook ] ) ) {
		wp_enqueue_style( 'clientharbor-editor', CLIENTHARBOR_URL . 'assets/admin/editor.css', array(), CLIENTHARBOR_VERSION );
		wp_enqueue_script( 'clientharbor-editor', CLIENTHARBOR_URL . 'assets/admin/editor.js', array(), CLIENTHARBOR_VERSION, true );
	}
	if ( ! isset( $GLOBALS['clientharbor_page_hooks'][ $hook ] ) ) {
		return;
	}
	$id     = $GLOBALS['clientharbor_page_hooks'][ $hook ];
	$record = clientharbor_get_record( $id, 'render' );
	if ( is_wp_error( $record ) ) {
		return;
	}
	if ( function_exists( 'clientharbor_code_assets' ) ) {
		clientharbor_code_assets( 'page', $id );
	}
	clientharbor_pages_layout_styles( $record );
	$GLOBALS['clientharbor_page_outputs'][ get_current_user_id() . ':' . $id ] = clientharbor_render_record( $id, 'page' );
	if ( 'blocks' === $record['content_mode'] ) {
		clientharbor_editor_enqueue_styles();
	}
}
add_action( 'admin_enqueue_scripts', 'clientharbor_pages_assets' );

/**
 * Loads the shared record layout before head or at a legitimate late render.
 *
 * @since 1.0.0
 * @param array $record Authorized owned record.
 * @return true|WP_Error External stylesheet result.
 */
function clientharbor_pages_layout_styles( $record ) {
	$handle = 'clientharbor-record-layout-' . $record['id'];
	$result = clientharbor_enqueue_asset( $handle, 'record-layout', 'css', array( 'record' => $record['id'] ) );
	if ( ! is_wp_error( $result ) && ( did_action( 'admin_head' ) || did_action( 'wp_head' ) || did_action( 'wp_print_styles' ) ) ) {
		wp_print_styles( array( $handle ) );
	}
	return $result;
}

/**
 * Renders a direct owned destination after repeating viewer authorization.
 *
 * @since 1.0.0
 * @param int $id Owned page identity.
 */
function clientharbor_page_render_destination( $id ) {
	$settings = clientharbor_get_settings( 'pages' );
	$record   = clientharbor_get_record( $id, 'render' );
	if ( ! $settings['enabled'] || clientharbor_is_recovery() || is_wp_error( $record ) || 'page' !== $record['kind'] ) {
		wp_die( esc_html__( 'This admin page is unavailable for your account.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	clientharbor_pages_layout_styles( $record );
	$classes = 'clientharbor-owned-page' . ( $record['full_width'] ? ' clientharbor-page-fullwidth' : '' ) . ( $record['hide_notices'] ? ' clientharbor-page-hide-notices' : '' );
	?>
	<div id="clientharbor-record-<?php echo esc_attr( $id ); ?>" class="<?php echo esc_attr( $classes ); ?>">
		<?php if ( ! $record['hide_title'] ) : ?>
			<h1><?php echo esc_html( $record['title'] ); ?></h1>
		<?php endif; ?>
		<?php echo wp_kses( clientharbor_page_html( $id ), clientharbor_workspace_allowed_html() ); ?>
	</div>
	<?php
}

/**
 * Gets cached, authorized owned-page HTML under each renderer's escaping contract.
 *
 * This accepts a record ID only, never arbitrary markup. The shared renderer
 * repeats active/audience checks and each selected content adapter validates its
 * original source and escapes generated attributes. Generated forms remain intact.
 *
 * @since 1.0.0
 * @param int $id Existing owned page identity.
 * @return string Authorized rendered page or an escaped unavailable notice.
 */
function clientharbor_page_html( $id ) {
	$settings = clientharbor_get_settings( 'pages' );
	$record   = clientharbor_get_record( $id, 'render' );
	if ( ! $settings['enabled'] || clientharbor_is_recovery() || is_wp_error( $record ) || 'page' !== $record['kind'] ) {
		return '<p>' . esc_html__( 'This admin page is unavailable for your account.', 'clientharbor' ) . '</p>';
	}
	$key = get_current_user_id() . ':' . $id;
	if ( ! isset( $GLOBALS['clientharbor_page_outputs'][ $key ] ) ) {
		$GLOBALS['clientharbor_page_outputs'][ $key ] = clientharbor_render_record( $id, 'page' );
	}
	$output = $GLOBALS['clientharbor_page_outputs'][ $key ];
	return is_wp_error( $output ) ? '<div class="notice notice-warning"><p>' . esc_html( $output->get_error_message() ) . '</p></div>' : (string) $output;
}

/**
 * Renders ordinary and framed destinations without bypassing their permissions.
 *
 * @since 1.0.0
 * @param string|WP_Error $output Earlier content result.
 * @param array           $record Authorized typed record.
 * @param string          $context Current render context.
 * @return string|WP_Error Destination HTML or unchanged result.
 */
function clientharbor_pages_render_links( $output, $record, $context ) {
	if ( is_wp_error( $output ) || ! in_array( $context, array( 'page', 'dashboard', 'preview' ), true ) || ! in_array( $record['content_mode'], array( 'link', 'frame' ), true ) ) {
		return $output;
	}
	$url = $record['destination'];
	if ( ! clientharbor_editor_url_allowed( $url ) || '' === $url ) {
		return new WP_Error( 'clientharbor_page_destination', __( 'This page’s destination is unavailable.', 'clientharbor' ) );
	}
	$link = '<a class="button button-primary" href="' . esc_url( $url ) . '">' . esc_html__( 'Open destination', 'clientharbor' ) . '</a>';
	if ( 'link' === $record['content_mode'] ) {
		return '<p>' . $link . '</p>';
	}
	return '<p class="clientharbor-frame-help">' . esc_html__( 'If the destination does not allow embedding, open it directly.', 'clientharbor' ) . ' ' . $link . '</p><iframe class="clientharbor-external-frame" src="' . esc_url( $url ) . '" title="' . esc_attr( $record['title'] ) . '" referrerpolicy="same-origin"></iframe>';
}
add_filter( 'clientharbor_render_content', 'clientharbor_pages_render_links', 30, 3 );

/**
 * Returns the private manager collection/editor screen.
 *
 * @since 1.0.0
 */
function clientharbor_pages_management() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot manage admin pages.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	$records  = clientharbor_get_records( 'page' );
	$feedback = get_transient( 'clientharbor_page_feedback_' . get_current_user_id() );
	if ( is_array( $feedback ) ) {
		delete_transient( 'clientharbor_page_feedback_' . get_current_user_id() );
	}
	$edit_id = filter_input( INPUT_GET, 'edit', FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
	$record  = is_int( $edit_id ) ? clientharbor_get_record( $edit_id ) : null;
	if ( is_wp_error( $record ) || ( is_array( $record ) && 'page' !== $record['kind'] ) ) {
		$record = null;
	}
	if ( is_array( $feedback ) && isset( $feedback['draft'] ) && is_array( $feedback['draft'] ) ) {
		$record = $feedback['draft'];
	}
	require CLIENTHARBOR_PATH . 'admin/views/admin-pages.php';
}
add_action( 'clientharbor_render_admin-pages', 'clientharbor_pages_management' );

/**
 * Validates request fields before passing a page to shared storage.
 *
 * @since 1.0.0
 * @param array $input Unslashed submitted page fields.
 * @return array|WP_Error Typed page values or a validation error.
 */
function clientharbor_pages_parse_form( $input ) {
	$strings = array( 'title', 'slug', 'content_mode', 'menu_parent', 'icon', 'destination' );
	foreach ( $strings as $key ) {
		if ( ! isset( $input[ $key ] ) || ! is_string( $input[ $key ] ) ) {
			return new WP_Error( 'clientharbor_page_fields', __( 'Complete the page title, editor and placement fields.', 'clientharbor' ) );
		}
	}
	foreach ( array( 'id', 'menu_position', 'margin' ) as $key ) {
		if ( ! isset( $input[ $key ] ) || ! is_string( $input[ $key ] ) || ! ctype_digit( $input[ $key ] ) ) {
			return new WP_Error( 'clientharbor_page_number', __( 'Use a valid page, menu position and margin.', 'clientharbor' ) );
		}
	}
	if ( ! preg_match( '/^dashicons-[a-z0-9-]+$/D', $input['icon'] ) || ! in_array( $input['content_mode'], array( 'blocks', 'elementor', 'html', 'link', 'frame' ), true ) || 1 > (int) $input['menu_position'] || 999 < (int) $input['menu_position'] || 96 < (int) $input['margin'] || ! preg_match( '#^[a-zA-Z0-9_.?=&/-]+$#D', $input['menu_parent'] ) ) {
		return new WP_Error( 'clientharbor_page_choice', __( 'Choose a supported editor, menu placement, position from 1–999 and margin from 0–96 pixels.', 'clientharbor' ) );
	}
	foreach ( array( 'active', 'all', 'full_width', 'hide_title', 'hide_notices' ) as $key ) {
		if ( isset( $input[ $key ] ) && ( ! is_string( $input[ $key ] ) || '1' !== $input[ $key ] ) ) {
			return new WP_Error( 'clientharbor_page_flag', __( 'Use the page form\'s state and display checkboxes.', 'clientharbor' ) );
		}
	}
	$roles = isset( $input['roles'] ) ? $input['roles'] : array();
	$users = isset( $input['users'] ) ? $input['users'] : array();
	if ( ! is_array( $roles ) || ! is_array( $users ) ) {
		return new WP_Error( 'clientharbor_page_audience', __( 'Select existing roles and users for the audience.', 'clientharbor' ) );
	}
	foreach ( $roles as $role ) {
		if ( ! is_string( $role ) ) {
			return new WP_Error( 'clientharbor_page_roles', __( 'Choose an existing role.', 'clientharbor' ) );
		}
	}
	foreach ( $users as $user ) {
		if ( ! is_string( $user ) || ! ctype_digit( $user ) || 1 > (int) $user ) {
			return new WP_Error( 'clientharbor_page_users', __( 'Choose an existing user.', 'clientharbor' ) );
		}
	}
	$result = array(
		'id'   => (int) $input['id'],
		'kind' => 'page',
	);
	foreach ( $strings as $key ) {
		$result[ $key ] = sanitize_text_field( $input[ $key ] );
	}
	$result['menu_position'] = (int) $input['menu_position'];
	$result['margin']        = (int) $input['margin'];
	$result['audience']      = array(
		'all'   => isset( $input['all'] ) && '1' === $input['all'],
		'roles' => $roles,
		'users' => array_map( 'intval', $users ),
	);
	foreach ( array( 'active', 'full_width', 'hide_title', 'hide_notices' ) as $key ) {
		$result[ $key ] = isset( $input[ $key ] ) && '1' === $input[ $key ];
	}
	if ( isset( $input['content'] ) ) {
		if ( ! is_string( $input['content'] ) ) {
			return new WP_Error( 'clientharbor_page_content', __( 'Enter valid page content.', 'clientharbor' ) );
		}
		$result['content'] = $input['content'];
	}
	return $result;
}

/**
 * Saves only an authorized owned page and preserves failed form input privately.
 *
 * @since 1.0.0
 */
function clientharbor_pages_save_form() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot save admin pages.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'clientharbor_save_page' );
	$complete = filter_input( INPUT_POST, 'clientharbor_form_complete', FILTER_UNSAFE_RAW );
	if ( '1' !== $complete ) {
		wp_die( esc_html__( 'The page form was incomplete. No page was changed. Reduce the selected entries or increase the server input limit, then try again.', 'clientharbor' ), '', array( 'response' => 400 ) );
	}
	// filter_input reads PHP's original unslashed request, before WordPress adds slashes.
	$request = filter_input( INPUT_POST, 'clientharbor_page', FILTER_UNSAFE_RAW, FILTER_REQUIRE_ARRAY );
	$input   = is_array( $request ) ? $request : array();
	$values  = clientharbor_pages_parse_form( $input );
	$result  = $values;
	if ( ! is_wp_error( $values ) ) {
		if ( 0 < $values['id'] ) {
			$existing = clientharbor_get_record( $values['id'] );
			if ( is_wp_error( $existing ) || 'page' !== $existing['kind'] ) {
				$result = new WP_Error( 'clientharbor_page_identity', __( 'The requested admin page is unavailable.', 'clientharbor' ) );
			} elseif ( $existing['content_mode'] !== $values['content_mode'] && ( '' !== trim( $existing['content'] ) || '' !== get_post_meta( $existing['id'], '_elementor_data', true ) ) ) {
				$result = new WP_Error( 'clientharbor_page_editor_change', __( 'Create a new page to use a different content editor. The original source has been preserved.', 'clientharbor' ) );
			}
		}
		if ( ! is_wp_error( $result ) ) {
			$copy = isset( $input['source_id'] ) ? $input['source_id'] : '0';
			if ( ! is_string( $copy ) || ! ctype_digit( $copy ) || ( '0' !== $copy && 0 !== $values['id'] ) ) {
				$result = new WP_Error( 'clientharbor_layout_copy_choice', __( 'Choose an existing layout only when creating a new page.', 'clientharbor' ) );
			} elseif ( 0 < (int) $copy ) {
				$result = clientharbor_editor_copy_layout( (int) $copy, $values );
			} else {
				$result = clientharbor_save_record( $values );
			}
		}
	}
	$feedback = array(
		'error'   => is_wp_error( $result ),
		'message' => is_wp_error( $result ) ? $result->get_error_message() : __( 'Admin page saved. Edit its content, preview it, or open the active page.', 'clientharbor' ),
	);
	if ( is_wp_error( $result ) ) {
		$feedback['draft'] = $input;
	}
	set_transient( 'clientharbor_page_feedback_' . get_current_user_id(), $feedback, 120 );
	$url = clientharbor_admin_url( 'admin-pages' );
	if ( is_int( $result ) ) {
		$url = add_query_arg( 'edit', $result, $url );
	}
	wp_safe_redirect( $url );
	exit;
}
add_action( 'admin_post_clientharbor_save_page', 'clientharbor_pages_save_form' );

/**
 * Deletes only a confirmed manager-owned page through shared storage.
 *
 * @since 1.0.0
 */
function clientharbor_pages_delete_form() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot delete admin pages.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'clientharbor_delete_page' );
	$id        = isset( $_POST['record_id'] ) && is_string( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : '';
	$confirmed = isset( $_POST['clientharbor_confirm'] ) && '1' === $_POST['clientharbor_confirm'];
	$record    = ctype_digit( $id ) ? clientharbor_get_record( (int) $id ) : new WP_Error( 'clientharbor_page_identity', __( 'Choose an existing admin page.', 'clientharbor' ) );
	$result    = $confirmed && ! is_wp_error( $record ) && 'page' === $record['kind'] ? clientharbor_delete_record( (int) $id ) : new WP_Error( 'clientharbor_page_delete', __( 'Confirm the owned page before deleting it.', 'clientharbor' ) );
	set_transient(
		'clientharbor_page_feedback_' . get_current_user_id(),
		array(
			'error'   => is_wp_error( $result ),
			'message' => is_wp_error( $result ) ? $result->get_error_message() : __( 'Admin page moved to Trash.', 'clientharbor' ),
		),
		120
	);
	wp_safe_redirect( clientharbor_admin_url( 'admin-pages' ) );
	exit;
}
add_action( 'admin_post_clientharbor_delete_page', 'clientharbor_pages_delete_form' );
/**
 * Applies nonessential notice hiding only on an explicitly configured owned page.
 *
 * @since 1.0.0
 * @param string $classes Existing admin body classes.
 * @return string Existing classes plus the scoped owned notice policy.
 */
function clientharbor_pages_body_classes( $classes ) {
	$screen = get_current_screen();
	if ( $screen && isset( $GLOBALS['clientharbor_page_hooks'][ $screen->id ] ) ) {
		$record = clientharbor_get_record( $GLOBALS['clientharbor_page_hooks'][ $screen->id ], 'render' );
		if ( ! is_wp_error( $record ) && $record['hide_notices'] ) {
			$classes .= ' clientharbor-hide-page-notices';
		}
	}
	return $classes;
}
add_filter( 'admin_body_class', 'clientharbor_pages_body_classes' );

/**
 * Provides form display defaults without registering a second storage schema.
 *
 * @since 1.0.0
 * @param array|null $record Stored typed page or privately retained failed input.
 * @return array Safe field values for the management view.
 */
function clientharbor_pages_form_values( $record ) {
	$values = array(
		'id'            => 0,
		'title'         => '',
		'slug'          => '',
		'content_mode'  => 'blocks',
		'menu_parent'   => 'top',
		'menu_position' => 60,
		'icon'          => 'dashicons-admin-page',
		'destination'   => '',
		'margin'        => 24,
		'content'       => '',
		'active'        => false,
		'full_width'    => false,
		'hide_title'    => false,
		'hide_notices'  => false,
		'audience'      => array(
			'all'   => false,
			'roles' => array(),
			'users' => array(),
		),
	);
	if ( ! is_array( $record ) ) {
		return $values;
	}
	foreach ( array( 'title', 'slug', 'content_mode', 'menu_parent', 'icon', 'destination', 'content' ) as $key ) {
		if ( isset( $record[ $key ] ) && is_string( $record[ $key ] ) ) {
			$values[ $key ] = $record[ $key ];
		}
	}
	foreach ( array( 'id', 'menu_position', 'margin' ) as $key ) {
		if ( isset( $record[ $key ] ) && ( is_int( $record[ $key ] ) || ( is_string( $record[ $key ] ) && ctype_digit( $record[ $key ] ) ) ) ) {
			$values[ $key ] = (int) $record[ $key ];
		}
	}
	foreach ( array( 'active', 'full_width', 'hide_title', 'hide_notices' ) as $key ) {
		$values[ $key ] = isset( $record[ $key ] ) && in_array( $record[ $key ], array( true, 1, '1' ), true );
	}
	if ( isset( $record['audience'] ) && is_array( $record['audience'] ) ) {
		$values['audience'] = $record['audience'];
	} else {
		$values['audience'] = array(
			'all'   => isset( $record['all'] ) && '1' === $record['all'],
			'roles' => isset( $record['roles'] ) && is_array( $record['roles'] ) ? array_filter( $record['roles'], 'is_string' ) : array(),
			'users' => isset( $record['users'] ) && is_array( $record['users'] ) ? array_map( 'intval', array_filter( $record['users'], 'is_scalar' ) ) : array(),
		);
	}
	return $values;
}

/**
 * Opens a nonce-protected manager preview without publishing or assigning content.
 *
 * @since 1.0.0
 */
function clientharbor_pages_preview() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot preview this private layout.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	$id = isset( $_GET['record_id'] ) && is_string( $_GET['record_id'] ) ? sanitize_text_field( wp_unslash( $_GET['record_id'] ) ) : '';
	if ( ! ctype_digit( $id ) || 1 > (int) $id ) {
		wp_die( esc_html__( 'Choose an existing layout.', 'clientharbor' ), '', array( 'response' => 404 ) );
	}
	$id = (int) $id;
	check_admin_referer( 'clientharbor_preview_' . $id );
	$record = clientharbor_get_record( $id );
	if ( is_wp_error( $record ) ) {
		wp_die( esc_html( $record->get_error_message() ), '', array( 'response' => 403 ) );
	}
	if ( 'elementor' === $record['content_mode'] ) {
		wp_safe_redirect( clientharbor_elementor_document_url( $id, true ) );
		exit;
	}
	$output = clientharbor_editor_preview_result( $id );

	if ( null === $output || is_wp_error( $output ) ) {
		wp_die( esc_html( is_wp_error( $output ) ? $output->get_error_message() : __( 'This layout cannot be previewed yet.', 'clientharbor' ) ), '', array( 'response' => 422 ) );
	}
	nocache_headers();
	header( 'X-Frame-Options: SAMEORIGIN' );
	header( 'X-Robots-Tag: noindex, nofollow, noarchive' );
	clientharbor_editor_enqueue_styles();
	clientharbor_pages_layout_styles( $record );
	wp_enqueue_script( 'clientharbor-editor', CLIENTHARBOR_URL . 'assets/admin/editor.js', array(), CLIENTHARBOR_VERSION, true );
	?>
	<!doctype html>
	<html <?php language_attributes(); ?>>
	<head><meta charset="<?php bloginfo( 'charset' ); ?>"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?php echo esc_html( $record['title'] ); ?></title><?php wp_print_styles(); ?><?php wp_print_head_scripts(); ?></head>
	<body class="clientharbor-document"><p class="clientharbor-preview-label"><?php esc_html_e( 'Manager preview. This does not publish the layout or change its audience.', 'clientharbor' ); ?></p><div id="clientharbor-record-<?php echo esc_attr( $id ); ?>" class="clientharbor-owned-page"><?php echo wp_kses( clientharbor_editor_preview_html( $id ), clientharbor_workspace_allowed_html() ); ?></div><?php wp_print_footer_scripts(); ?></body></html>
	<?php
	exit;
}
add_action( 'admin_post_clientharbor_preview_layout', 'clientharbor_pages_preview' );

/**
 * Gets a manager preview URL for the existing original layout.
 *
 * @since 1.0.0
 * @param int $id Existing owned layout ID.
 * @return string Nonce-protected preview URL.
 */
function clientharbor_editor_preview_url( $id ) {
	return wp_nonce_url(
		add_query_arg(
			array(
				'action'    => 'clientharbor_preview_layout',
				'record_id' => $id,
			),
			admin_url( 'admin-post.php' )
		),
		'clientharbor_preview_' . $id
	);
}
/**
 * Gets cached private preview HTML for an existing manager-authorized record.
 *
 * The original source passes its selected renderer, not an arbitrary HTML
 * argument. Native and builder support forms use their inert preview context.
 *
 * @since 1.0.0
 * @param int $id Existing dashboard or admin-page source identity.
 * @return string|WP_Error Escaped renderer output, or a preview/access error.
 */
function clientharbor_editor_preview_result( $id ) {
	static $cache = array();
	if ( ! clientharbor_can_manage() ) {
		return new WP_Error( 'clientharbor_preview_forbidden', __( 'You cannot preview this private layout.', 'clientharbor' ) );
	}
	$record = clientharbor_get_record( $id );
	if ( is_wp_error( $record ) ) {
		return $record;
	}
	$key = get_current_user_id() . ':' . $id;
	if ( ! array_key_exists( $key, $cache ) ) {
		$output        = 'html' === $record['content_mode'] ? clientharbor_tokens( $record['content'], 'html' ) : null;
		$output        = apply_filters( 'clientharbor_render_content', $output, $record, 'preview' );
		$cache[ $key ] = is_string( $output ) || is_wp_error( $output ) ? $output : new WP_Error( 'clientharbor_preview_unavailable', __( 'This layout cannot be previewed yet.', 'clientharbor' ) );
	}
	return $cache[ $key ];
}
/**
 * Gets authorized manager-preview HTML with escaped errors for a safe echo.
 *
 * @since 1.0.0
 * @param int $id Existing private source identity, never an HTML argument.
 * @return string Cached selected-renderer HTML or an escaped preview error.
 */
function clientharbor_editor_preview_html( $id ) {
	$result = clientharbor_editor_preview_result( $id );
	return is_wp_error( $result ) ? '<p>' . esc_html( $result->get_error_message() ) . '</p>' : $result;
}