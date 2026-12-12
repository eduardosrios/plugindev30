<?php
/**
 * Dashboard authoring, layout selection and authorized workspace output.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates all selected dashboard widget definitions.
 *
 * @since 1.0.0
 * @param array $widgets Typed widget list.
 * @return array|WP_Error Valid widgets or a useful error.
 */
function clientharbor_validate_core_widgets( $widgets ) {
	return clientharbor_widgets_validate( $widgets );
}

/**
 * Applies widget validation before native storage.
 *
 * @since 1.0.0
 * @param string|WP_Error $content Original source.
 * @param string          $mode Content mode.
 * @param array           $record Typed record.
 * @return string|WP_Error Original source or a widget error.
 */
function clientharbor_validate_core_content( $content, $mode, $record ) {
	if ( 'widgets' !== $mode || is_wp_error( $content ) ) {
		return $content;
	}
	$widgets = clientharbor_validate_core_widgets( $record['widgets'] );
	return is_wp_error( $widgets ) ? $widgets : $content;
}
add_filter( 'clientharbor_validate_content', 'clientharbor_validate_core_content', 10, 3 );

/**
 * Prints the current dashboard collection and a useful content form.
 *
 * @since 1.0.0
 */
function clientharbor_dashboard_screen() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	$requested = filter_input( INPUT_GET, 'item', FILTER_VALIDATE_INT );
	$record    = $requested ? clientharbor_get_record( $requested ) : clientharbor_record_defaults();
	if ( is_wp_error( $record ) ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $record->get_error_message() ) . '</p></div>';
		$record = clientharbor_record_defaults();
	}
	echo '<h2>' . esc_html__( 'Dashboards', 'clientharbor' ) . '</h2><p>' . esc_html__( 'Create a focused start screen, choose its audience, then activate it.', 'clientharbor' ) . '</p>';
	echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Dashboard', 'clientharbor' ) . '</th><th>' . esc_html__( 'State', 'clientharbor' ) . '</th><th>' . esc_html__( 'Actions', 'clientharbor' ) . '</th></tr></thead><tbody>';
	$records = clientharbor_get_records();
	foreach ( $records as $item ) {
		echo '<tr><td>' . esc_html( $item['title'] ) . '</td><td>' . esc_html( $item['active'] ? __( 'Active', 'clientharbor' ) : __( 'Inactive', 'clientharbor' ) ) . '</td><td><a href="' . esc_url( add_query_arg( 'item', $item['id'], clientharbor_admin_url() ) ) . '">' . esc_html__( 'Edit', 'clientharbor' ) . '</a></td></tr>';
	}
	if ( array() === $records ) {
		echo '<tr><td colspan="3">' . esc_html__( 'No dashboards yet. Create your first dashboard below.', 'clientharbor' ) . '</td></tr>';
	}
	echo '</tbody></table>';
	echo '<h2>' . esc_html( $record['id'] ? __( 'Edit Dashboard', 'clientharbor' ) : __( 'Add Dashboard', 'clientharbor' ) ) . '</h2>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" class="clientharbor-dashboard-editor">';
	echo '<input type="hidden" name="action" value="clientharbor_save_dashboard"><input type="hidden" name="id" value="' . esc_attr( $record['id'] ) . '">';
	wp_nonce_field( 'clientharbor_save_dashboard' );
	echo '<p><label for="clientharbor-dashboard-title">' . esc_html__( 'Title', 'clientharbor' ) . '</label><br><input class="regular-text" required id="clientharbor-dashboard-title" name="title" value="' . esc_attr( $record['title'] ) . '"></p>';
	echo '<fieldset><legend><strong>' . esc_html__( 'Audience', 'clientharbor' ) . '</strong></legend>';
	echo '<p><label><input type="checkbox" name="all" value="1" ' . checked( $record['audience']['all'], true, false ) . '> ' . esc_html__( 'All authenticated users', 'clientharbor' ) . '</label></p>';
	foreach ( wp_roles()->roles as $slug => $role ) {
		echo '<label class="clientharbor-dashboard-role"><input type="checkbox" name="roles[]" value="' . esc_attr( $slug ) . '" ' . checked( in_array( $slug, $record['audience']['roles'], true ), true, false ) . '> ' . esc_html( translate_user_role( $role['name'] ) ) . '</label>';
	}
	echo '<p><label for="clientharbor-dashboard-users">' . esc_html__( 'Individual users', 'clientharbor' ) . '</label><br><select multiple id="clientharbor-dashboard-users" name="users[]" size="4">';
	foreach ( get_users( array( 'orderby' => 'display_name' ) ) as $user ) {
		echo '<option value="' . esc_attr( $user->ID ) . '" ' . selected( in_array( (int) $user->ID, $record['audience']['users'], true ), true, false ) . '>' . esc_html( $user->display_name . ' (' . $user->user_login . ')' ) . '</option>';
	}
	echo '</select></p><p class="description">' . esc_html__( 'Selected roles and users must both match when both groups are selected. Leave a new dashboard inactive until its audience is ready.', 'clientharbor' ) . '</p></fieldset>';
	echo '<p><label><input type="checkbox" name="active" value="1" ' . checked( $record['active'], true, false ) . '> ' . esc_html__( 'Activate dashboard replacement', 'clientharbor' ) . '</label></p>';
	echo '<p><label for="clientharbor-dashboard-priority">' . esc_html__( 'Assignment priority', 'clientharbor' ) . '</label> <input type="number" id="clientharbor-dashboard-priority" name="priority" value="' . esc_attr( $record['priority'] ) . '"><span class="description"> ' . esc_html__( 'Lower numbers match first.', 'clientharbor' ) . '</span></p>';
	clientharbor_dashboard_layout_fields( $record );
	echo '<h3>' . esc_html__( 'Widgets', 'clientharbor' ) . '</h3><div id="clientharbor-widgets">';
	$widgets = array() === $record['widgets'] ? array(
		array(
			'type'    => 'text',
			'title'   => '',
			'content' => '',
			'url'     => '',
		),
	) : $record['widgets'];
	foreach ( $widgets as $index => $widget ) {
		clientharbor_widget_fields( $index, $widget );
	}
	echo '</div><button type="button" class="button" id="clientharbor-add-widget">' . esc_html__( 'Add Widget', 'clientharbor' ) . '</button>';
	echo '<input type="hidden" name="clientharbor_form_complete" value="1">';
	submit_button( __( 'Save Dashboard', 'clientharbor' ) );
	echo '</form><template id="clientharbor-widget-template">';
	clientharbor_widget_fields(
		'__INDEX__',
		array(
			'type'    => 'text',
			'title'   => '',
			'content' => '',
			'url'     => '',
		)
	);
	echo '</template><datalist id="clientharbor-icon-choices">';
	foreach ( clientharbor_widget_icons() as $icon ) {
		echo '<option value="' . esc_attr( $icon ) . '">'; }
	echo '</datalist>';
	clientharbor_dashboard_policy_fields();
}
add_action( 'clientharbor_render_dashboards', 'clientharbor_dashboard_screen' );

/**
 * Prints one labeled widget editing row.
 *
 * @since 1.0.0
 * @param int|string $index Stable form row index.
 * @param array      $widget Existing widget values.
 */
function clientharbor_widget_fields( $index, $widget ) {
	clientharbor_widgets_fields( $index, $widget );
}

/**
 * Saves a manager's dashboard through shared storage validation.
 *
 * @since 1.0.0
 */
function clientharbor_save_dashboard() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot change dashboards.', 'clientharbor' ), 403 );
	}
	check_admin_referer( 'clientharbor_save_dashboard' );
	$request = filter_input_array( INPUT_POST, FILTER_UNSAFE_RAW );
	if ( ! is_array( $request ) ) {
		wp_die( esc_html__( 'Invalid dashboard submission.', 'clientharbor' ), 400 );
	}
	$id       = isset( $request['id'] ) && is_string( $request['id'] ) && ctype_digit( $request['id'] ) ? (int) $request['id'] : 0;
	$existing = 0 < $id ? clientharbor_get_record( $id ) : clientharbor_record_defaults();
	if ( is_wp_error( $existing ) ) {
		wp_die( esc_html( $existing->get_error_message() ), 403 );
	}
	if ( ! isset( $request['clientharbor_form_complete'] ) || '1' !== $request['clientharbor_form_complete'] ) {
		wp_die( esc_html__( 'The dashboard form was incomplete. Reload and submit it again.', 'clientharbor' ), 400 ); }
	$mode = isset( $request['content_mode'] ) && is_string( $request['content_mode'] ) ? $request['content_mode'] : 'widgets';
	if ( ! in_array( $mode, array( 'widgets', 'blocks', 'elementor' ), true ) || ( $id && 'dashboard' !== $existing['kind'] ) ) {
		wp_die( esc_html__( 'Choose a valid dashboard content mode.', 'clientharbor' ), 400 ); }
	$widgets = 'widgets' === $mode ? clientharbor_validate_core_widgets( $request['widgets'] ?? array() ) : $existing['widgets'];
	if ( is_wp_error( $widgets ) ) {
		wp_die( esc_html( $widgets->get_error_message() ), 400 );
	}
	$roles = isset( $request['roles'] ) && is_array( $request['roles'] ) ? $request['roles'] : array();
	$users = array();
	if ( isset( $request['users'] ) && is_array( $request['users'] ) ) {
		foreach ( $request['users'] as $user_id ) {
			if ( ! is_string( $user_id ) || ! ctype_digit( $user_id ) ) {
				wp_die( esc_html__( 'Choose valid audience accounts.', 'clientharbor' ), 400 );
			}
			$users[] = (int) $user_id;
		}
	}
	$record = array_replace(
		$existing,
		array(
			'id'           => $id,
			'kind'         => 'dashboard',
			'title'        => isset( $request['title'] ) ? $request['title'] : '',
			'content_mode' => $mode,
			'columns'      => isset( $request['columns'] ) && is_string( $request['columns'] ) && ctype_digit( $request['columns'] ) ? (int) $request['columns'] : 2,
			'force_order'  => isset( $request['force_order'] ) && '1' === $request['force_order'],
			'full_width'   => isset( $request['full_width'] ) && '1' === $request['full_width'],
			'hide_title'   => isset( $request['hide_title'] ) && '1' === $request['hide_title'],
			'hide_notices' => isset( $request['hide_notices'] ) && '1' === $request['hide_notices'],
			'margin'       => isset( $request['margin'] ) && is_string( $request['margin'] ) && ctype_digit( $request['margin'] ) ? (int) $request['margin'] : 24,
			'widgets'      => $widgets,
			'active'       => isset( $request['active'] ) && '1' === $request['active'],
			'audience'     => array(
				'all'   => isset( $request['all'] ) && '1' === $request['all'],
				'roles' => $roles,
				'users' => $users,
			),
			'priority'     => isset( $request['priority'] ) && is_string( $request['priority'] ) && preg_match( '/^-?\d+$/D', $request['priority'] ) ? (int) $request['priority'] : 10,
		)
	);
	$copy   = isset( $request['copy_source'] ) && is_string( $request['copy_source'] ) && ctype_digit( $request['copy_source'] ) ? (int) $request['copy_source'] : 0;
	$result = $copy ? clientharbor_editor_copy_layout( $copy, $record ) : clientharbor_save_record( $record );
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ), 400 );
	}
	wp_safe_redirect(
		add_query_arg(
			array(
				'item'  => $result,
				'saved' => '1',
			),
			clientharbor_admin_url()
		)
	);
	exit;
}
add_action( 'admin_post_clientharbor_save_dashboard', 'clientharbor_save_dashboard' );

/**
 * Replaces only an explicitly matched user's default dashboard widgets.
 *
 * @since 1.0.0
 */
function clientharbor_replace_dashboard() {
	$record = clientharbor_dashboard_current();
	if ( array() === $record ) {
		return; }
	wp_add_dashboard_widget( 'clientharbor-client-workspace', $record['hide_title'] ? __( 'Your Workspace', 'clientharbor' ) : $record['title'], 'clientharbor_display_dashboard' );
}
add_action( 'wp_dashboard_setup', 'clientharbor_replace_dashboard', 9999 );

/**
 * Prints the current authorized workspace through its finite markup boundary.
 *
 * @since 1.0.0
 */
function clientharbor_display_dashboard() {
	$record = clientharbor_dashboard_current();
	if ( array() !== $record ) {
		echo wp_kses( clientharbor_dashboard_html( $record['id'] ), clientharbor_workspace_allowed_html() ); }
}

/**
 * Enqueues only actual dashboard/editor assets.
 *
 * @since 1.0.0
 * @param string $hook Current admin screen hook.
 */
function clientharbor_dashboard_assets( $hook ) {
	$page = filter_input( INPUT_GET, 'page', FILTER_UNSAFE_RAW );
	if ( 'clientharbor-dashboards' === $page && clientharbor_can_manage() ) {
		clientharbor_dashboard_enqueue(); } elseif ( 'index.php' === $hook ) {
		$record = clientharbor_dashboard_current();
		if ( array() !== $record ) {
			clientharbor_dashboard_enqueue( $record ); }
		}
}
add_action( 'admin_enqueue_scripts', 'clientharbor_dashboard_assets' );

/**
 * Prints real record layout choices and selected-editor destinations.
 *
 * @since 1.0.0
 * @param array $record Current manager-owned dashboard.
 */
function clientharbor_dashboard_layout_fields( $record ) {
	foreach ( $record['widgets'] as $widget ) {
		$trusted = in_array( $widget['type'], array( 'html', 'script' ), true ) || ( isset( $widget['icon_type'] ) && 'svg' === $widget['icon_type'] );
		if ( $trusted && ( ! isset( $widget['author'] ) || ! function_exists( 'clientharbor_code_author_allowed' ) || ! clientharbor_code_author_allowed( $widget['author'] ) ) ) {
			echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'Some trusted widget content is inactive because its saved author no longer has the required permissions. Its source is retained. Review and save it with an authorized account before re-enabling it.', 'clientharbor' ) . '</p></div>';
			break;
		}
	}
	echo '<h3>' . esc_html__( 'Layout and Editor', 'clientharbor' ) . '</h3><p><label for="clientharbor-dashboard-mode">' . esc_html__( 'Content mode', 'clientharbor' ) . '</label> <select id="clientharbor-dashboard-mode" name="content_mode">';
	foreach ( array(
		'widgets'   => __( 'Dashboard widgets', 'clientharbor' ),
		'blocks'    => __( 'WordPress block editor', 'clientharbor' ),
		'elementor' => __( 'Elementor', 'clientharbor' ),
	) as $mode => $label ) {
		echo '<option value="' . esc_attr( $mode ) . '" ' . selected( $record['content_mode'], $mode, false ) . '>' . esc_html( $label ) . '</option>'; }
	echo '</select></p><p><label for="clientharbor-dashboard-columns">' . esc_html__( 'Desktop columns', 'clientharbor' ) . '</label> <select id="clientharbor-dashboard-columns" name="columns">';
	foreach ( array( 1, 2, 3, 4 ) as $columns ) {
		echo '<option value="' . esc_attr( $columns ) . '" ' . selected( $record['columns'], $columns, false ) . '>' . esc_html( $columns ) . '</option>'; }
	echo '</select></p>';
	foreach ( array(
		'force_order'  => __( 'Force the agency widget order (otherwise preserve each account’s personal order)', 'clientharbor' ),
		'full_width'   => __( 'Use the available dashboard width', 'clientharbor' ),
		'hide_title'   => __( 'Hide the workspace heading', 'clientharbor' ),
		'hide_notices' => __( 'Hide dismissible informational notices on this dashboard', 'clientharbor' ),
	) as $field => $label ) {
		echo '<p><label><input type="checkbox" name="' . esc_attr( $field ) . '" value="1" ' . checked( $record[ $field ], true, false ) . '> ' . esc_html( $label ) . '</label></p>'; }
	echo '<p><label for="clientharbor-dashboard-margin">' . esc_html__( 'Workspace spacing (0–100 pixels)', 'clientharbor' ) . '</label> <input type="number" min="0" max="100" id="clientharbor-dashboard-margin" name="margin" value="' . esc_attr( $record['margin'] ) . '"></p>';
	if ( $record['id'] ) {
		echo '<p><a class="button" href="' . esc_url( clientharbor_editor_preview_url( $record['id'] ) ) . '">' . esc_html__( 'Preview Dashboard', 'clientharbor' ) . '</a> ';
		if ( 'blocks' === $record['content_mode'] ) {
			echo '<a class="button" href="' . esc_url( get_edit_post_link( $record['id'], 'raw' ) ) . '">' . esc_html__( 'Edit in WordPress', 'clientharbor' ) . '</a>'; }
		if ( 'elementor' === $record['content_mode'] ) {
			$url = clientharbor_elementor_edit_url( $record['id'] );
			if ( $url ) {
					echo '<a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Edit with Elementor', 'clientharbor' ) . '</a>';
			} else {
					echo esc_html__( 'Elementor is unavailable. Source and settings are retained.', 'clientharbor' ); }
		}
		echo '</p>';
	} else {
		echo '<p>' . esc_html__( 'Save the dashboard before opening its selected editor or preview.', 'clientharbor' ) . '</p><p><label for="clientharbor-copy-layout">' . esc_html__( 'Start from an existing editor layout', 'clientharbor' ) . '</label> <select id="clientharbor-copy-layout" name="copy_source"><option value="0">' . esc_html__( 'Start without copying', 'clientharbor' ) . '</option>';
		foreach ( array_merge( clientharbor_get_records( 'dashboard' ), clientharbor_get_records( 'page' ) ) as $source ) {
			if ( in_array( $source['content_mode'], array( 'blocks', 'elementor' ), true ) ) {
					echo '<option value="' . esc_attr( $source['id'] ) . '">' . esc_html( $source['title'] ) . '</option>'; }
		}
		echo '</select></p><p class="description">' . esc_html__( 'A copied layout creates a new inactive dashboard and preserves its selected editor source.', 'clientharbor' ) . '</p>';
	}
	if ( function_exists( 'clientharbor_token_help' ) ) {
		clientharbor_token_help(); }
}

/**
 * Gets completed safe dashboard output by authorized owned ID only.
 *
 * The exact renderer validates each selected content mode; generated forms and
 * selected-builder markup are preserved rather than filtered as ordinary posts.
 *
 * @since 1.0.0
 * @param int $record_id Requested assigned dashboard.
 * @return string Completed authorized markup, or escaped fallback feedback.
 */
function clientharbor_dashboard_html( $record_id ) {
	static $cache = array();
	$record       = clientharbor_dashboard_current();
	if ( ! is_int( $record_id ) || array() === $record || $record_id !== $record['id'] ) {
		return ''; }
	$key = get_current_user_id() . ':' . $record_id;
	if ( isset( $cache[ $key ] ) ) {
		return $cache[ $key ]; }
	$output = clientharbor_render_record( $record_id, 'dashboard' );
	if ( is_wp_error( $output ) ) {
		return '<p>' . esc_html( $output->get_error_message() ) . '</p>'; }
	if ( ! is_string( $output ) ) {
		return ''; }
	$welcome  = clientharbor_dashboard_welcome_html( $record );
	$settings = clientharbor_get_settings( 'dashboard' );
	if ( 'widgets' !== $record['content_mode'] ) {
		$output = '<div id="clientharbor-record-' . esc_attr( $record_id ) . '" class="clientharbor-layout-record">' . $output . '</div>'; }
	if ( 'within' === $settings['welcome_placement'] && '' !== $welcome ) {
		$position = strpos( $output, '>' );
		$output   = substr_replace( $output, $welcome, false === $position ? 0 : $position + 1, 0 );
	} else {
		$output = $welcome . $output; }
	if ( function_exists( 'clientharbor_code_assets' ) ) {
		clientharbor_code_assets( 'page', $record_id ); }
	$cache[ $key ] = '<div class="clientharbor-workspace clientharbor-workspace-record-' . esc_attr( $record_id ) . ' ' . esc_attr( implode( ' ', clientharbor_user_classes() ) ) . ( $record['full_width'] ? ' clientharbor-workspace-full' : '' ) . '">' . $output . '<p class="clientharbor-order-feedback" role="status" aria-live="polite"></p></div>';
	return $cache[ $key ];
}

/**
 * Prepares native or selected-builder assets before the admin head.
 *
 * @since 1.0.0
 */
function clientharbor_dashboard_prepare() {
	$record = clientharbor_dashboard_current();
	if ( array() !== $record ) {
		clientharbor_editor_prepare_assets( $record );
		clientharbor_dashboard_html( $record['id'] ); }
}
add_action( 'load-index.php', 'clientharbor_dashboard_prepare', 20 );

/**
 * Keeps the outer WordPress workspace full width without changing saved settings.
 *
 * @since 1.0.0
 * @param mixed $layout Existing personal native layout.
 * @return mixed One outer column for owned layout, otherwise original preference.
 */
function clientharbor_dashboard_outer_columns( $layout ) {
	return array() === clientharbor_dashboard_current() ? $layout : 1; }
add_filter( 'get_user_option_screen_layout_dashboard', 'clientharbor_dashboard_outer_columns' );

/**
 * Applies only selected owned-dashboard heading and notice presentation.
 *
 * @since 1.0.0
 * @param string $classes Existing admin classes.
 * @return string Classes with selected dashboard policy.
 */
function clientharbor_dashboard_body( $classes ) {
	$screen = get_current_screen();
	if ( ! $screen || 'dashboard' !== $screen->id ) {
		return $classes; }
	$record = clientharbor_dashboard_current();
	if ( array() !== $record ) {
		$classes .= ' clientharbor-has-dashboard';
		if ( $record['hide_title'] ) {
			$classes .= ' clientharbor-dashboard-hide-title'; }
		if ( $record['hide_notices'] ) {
			$classes .= ' clientharbor-dashboard-hide-notices'; }
	}
	return $classes;
}
add_filter( 'admin_body_class', 'clientharbor_dashboard_body' );

/**
 * Enqueues actual dashboard authoring or rendered-widget assets.
 *
 * @since 1.0.0
 * @param array $record Optional. Authorized rendered dashboard. Default empty.
 * @param bool  $preview Optional. Inert manager preview. Default false.
 */
function clientharbor_dashboard_enqueue( $record = array(), $preview = false ) {
	$page         = filter_input( INPUT_GET, 'page', FILTER_UNSAFE_RAW );
	$editor       = clientharbor_can_manage() && 'clientharbor-dashboards' === $page;
	$dependencies = array( 'clientharbor-config' );
	wp_enqueue_style( 'clientharbor-dashboard', CLIENTHARBOR_URL . 'assets/admin/dashboard.css', array(), CLIENTHARBOR_VERSION );
	if ( $editor ) {
		wp_enqueue_media();
		wp_enqueue_editor();
		$dependencies = array( 'clientharbor-config', 'editor', 'media-views' ); }
	foreach ( $record['widgets'] ?? array() as $widget ) {
		if ( ! empty( $widget['height'] ) && isset( $widget['overflow'] ) && 'auto' === $widget['overflow'] ) {
			wp_enqueue_style( 'clientharbor-simplebar', CLIENTHARBOR_URL . 'assets/vendor/simplebar/simplebar.min.css', array(), '6.3.3-clientharbor.1' );
			wp_enqueue_script( 'clientharbor-simplebar', CLIENTHARBOR_URL . 'assets/vendor/simplebar/simplebar.js', array(), '6.3.3-clientharbor.1', true );
			$dependencies[] = 'clientharbor-simplebar';
			break;
		}
	}
	wp_enqueue_script( 'clientharbor-dashboard', CLIENTHARBOR_URL . 'assets/admin/dashboard.js', $dependencies, CLIENTHARBOR_VERSION, true );
	clientharbor_asset_data(
		'dashboard',
		array(
			'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			'orderNonce'   => wp_create_nonce( 'clientharbor_widget_order' ),
			'welcomeNonce' => wp_create_nonce( 'clientharbor_welcome' ),
			'editor'       => $editor,
			'preview'      => $preview,
			'saved'        => __( 'Your widget order was saved.', 'clientharbor' ),
			'failed'       => __( 'The change could not be saved. Reload and try again.', 'clientharbor' ),
			'close'        => __( 'Close video', 'clientharbor' ),
			'mediaTitle'   => __( 'Choose local media', 'clientharbor' ),
			'mediaButton'  => __( 'Use this media', 'clientharbor' ),
			'drag'         => __( 'Drag widget', 'clientharbor' ),
		)
	);
	$responsive = clientharbor_enqueue_asset( 'clientharbor-dashboard-responsive', 'dashboard', 'css', array(), array( 'clientharbor-dashboard' ) );
	if ( ! is_wp_error( $responsive ) && ( did_action( 'admin_head' ) || did_action( 'wp_head' ) ) ) {
		wp_print_styles( 'clientharbor-dashboard-responsive' );
	}
	if ( isset( $record['id'] ) && is_int( $record['id'] ) && 0 < $record['id'] ) {
		$handle = 'clientharbor-record-layout-' . $record['id'];
		$layout = clientharbor_enqueue_asset( $handle, 'record-layout', 'css', array( 'record' => $record['id'] ), array() );
		if ( ! is_wp_error( $layout ) && ( did_action( 'admin_head' ) || did_action( 'wp_head' ) ) ) {
			wp_print_styles( $handle );
		}
	}
}

/**
 * Reads layout metadata under management or current live-view authorization.
 *
 * @since 1.0.0
 * @param int  $record_id Existing owned record identity.
 * @param bool $manage_layout Optional. Permit manager-only static layout reads. Default false.
 * @return array|WP_Error Authorized record or an unavailable resource error.
 */
function clientharbor_record_asset_record( $record_id, $manage_layout = false ) {
	if ( ! is_int( $record_id ) || 1 > $record_id || ! is_bool( $manage_layout ) ) {
		return new WP_Error( 'clientharbor_asset_identity', __( 'Choose an available workspace layout.', 'clientharbor' ), array( 'status' => 400 ) );
	}
	$managing = $manage_layout && clientharbor_can_manage();
	$record   = clientharbor_get_record( $record_id, $managing ? 'manage' : 'render' );
	if ( is_wp_error( $record ) ) {
		return $record;
	}
	if ( ! in_array( $record['kind'], array( 'dashboard', 'page' ), true ) ) {
		return new WP_Error( 'clientharbor_asset_record', __( 'This workspace layout is unavailable.', 'clientharbor' ), array( 'status' => 404 ) );
	}
	if ( ! $managing ) {
		$module = 'dashboard' === $record['kind'] ? 'dashboard' : 'pages';
		if ( clientharbor_is_recovery() || true !== clientharbor_get_settings( $module )['enabled'] ) {
			return new WP_Error( 'clientharbor_asset_forbidden', __( 'This workspace layout is unavailable for your account.', 'clientharbor' ), array( 'status' => 403 ) );
		}
	}
	return $record;
}

/**
 * Supplies responsive widget rules without source rendering or state changes.
 *
 * @since 1.0.0
 * @param string $format Requested CSS resource format.
 * @param array  $identity Empty canonical identity.
 * @return array|WP_Error Exact CSS body or a current policy error.
 */
function clientharbor_dashboard_asset( $format, $identity ) {
	if ( 'css' !== $format || ! is_array( $identity ) || array() !== $identity ) {
		return new WP_Error( 'clientharbor_asset_identity', __( 'Choose a supported workspace stylesheet.', 'clientharbor' ), array( 'status' => 400 ) );
	}
	$allowed = clientharbor_can_manage();
	if ( ! $allowed && ! clientharbor_is_recovery() ) {
		foreach ( array( 'dashboard', 'page' ) as $kind ) {
			$module = 'dashboard' === $kind ? 'dashboard' : 'pages';
			if ( true !== clientharbor_get_settings( $module )['enabled'] ) {
				continue;
			}
			foreach ( clientharbor_get_viewable_records( $kind ) as $record ) {
				if ( 'widgets' === $record['content_mode'] ) {
					$allowed = true;
					break 2;
				}
			}
		}
	}
	if ( ! $allowed ) {
		return new WP_Error( 'clientharbor_asset_forbidden', __( 'This workspace stylesheet is unavailable for your account.', 'clientharbor' ), array( 'status' => 403 ) );
	}
	$breakpoint = clientharbor_get_settings( 'dashboard' )['breakpoint'];
	if ( ! is_int( $breakpoint ) || 480 > $breakpoint || 1200 < $breakpoint ) {
		return new WP_Error( 'clientharbor_asset_layout', __( 'The saved workspace layout is unavailable. Review its responsive breakpoint.', 'clientharbor' ), array( 'status' => 503 ) );
	}
	return array( 'body' => '@media screen and (max-width:' . $breakpoint . 'px){.clientharbor-client-dashboard[id^="clientharbor-record-"],.clientharbor-client-dashboard[id^="clientharbor-record-"] .clientharbor-dashboard-normal{grid-template-columns:minmax(0,1fr)}.clientharbor-client-dashboard .clientharbor-dashboard-side{grid-column:auto}}' );
}

/**
 * Supplies typed record spacing and widget dimensions for an authorized root.
 *
 * @since 1.0.0
 * @param string $format Requested CSS resource format.
 * @param array  $identity Canonical positive integer record identity.
 * @return array|WP_Error Scoped CSS body or an identity, policy or shape error.
 */
function clientharbor_record_layout_asset( $format, $identity ) {
	if ( 'css' !== $format || ! is_array( $identity ) || array( 'record' ) !== array_keys( $identity ) ) {
		return new WP_Error( 'clientharbor_asset_identity', __( 'Choose an available workspace layout.', 'clientharbor' ), array( 'status' => 400 ) );
	}
	$record = clientharbor_record_asset_record( $identity['record'], true );
	if ( is_wp_error( $record ) ) {
		return $record;
	}
	if ( ! is_int( $record['margin'] ) || 0 > $record['margin'] || 100 < $record['margin'] ) {
		return new WP_Error( 'clientharbor_asset_layout', __( 'The saved workspace spacing is unavailable.', 'clientharbor' ), array( 'status' => 503 ) );
	}
	$root = '#clientharbor-record-' . $record['id'];
	$css  = $root . '.clientharbor-owned-page,.clientharbor-workspace-record-' . $record['id'] . '{padding:' . $record['margin'] . 'px}';
	if ( 'widgets' === $record['content_mode'] ) {
		$widgets = clientharbor_widgets_validate( $record['widgets'], false );
		if ( is_wp_error( $widgets ) ) {
			return $widgets;
		}
		foreach ( $widgets as $widget ) {
			if ( 0 < $widget['height'] ) {
				$rule = 'auto' === $widget['overflow'] ? 'max-height:' . $widget['height'] . 'px;overflow:auto' : 'min-height:' . $widget['height'] . 'px';
				$css .= $root . ' #clientharbor-widget-' . $widget['id'] . '>.clientharbor-widget-body{' . $rule . '}';
			}
		}
	}
	return array( 'body' => $css );
}

clientharbor_register_asset_provider( 'dashboard', 'clientharbor_dashboard_asset' );
clientharbor_register_asset_provider( 'record-layout', 'clientharbor_record_layout_asset' );
