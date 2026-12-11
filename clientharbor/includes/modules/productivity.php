<?php
/**
 * Bounded client editing controls and useful native list presentation.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Defines opt-in editing and list controls.
 *
 * @since 1.0.0
 * @return array Inactive productivity defaults.
 */
function clientharbor_productivity_defaults() {
	return array(
		'enabled'                    => false,
		'audience'                   => array(
			'all'   => false,
			'roles' => array(),
			'users' => array(),
		),
		'except_managers'            => true,
		'hide_help'                  => false,
		'hide_screen_options'        => false,
		'hide_color_picker'          => false,
		'hide_profile_extras'        => false,
		'hide_informational_notices' => false,
		'disable_code_editor'        => false,
		'disable_custom_colors'      => false,
		'hide_metaboxes'             => array(),
		'allowed_blocks'             => array(),
		'hide_row_actions'           => array(),
		'hide_bulk_actions'          => array(),
		'thumbnail'                  => false,
		'content_id'                 => false,
		'url_path'                   => false,
		'taxonomy_id'                => false,
		'comment_parent'             => false,
		'status_colors'              => false,
		'last_login'                 => false,
		'hide_plugin_rows'           => array(),
		'hide_plugin_version'        => false,
		'hide_plugin_description'    => false,
	);
}

/**
 * Validates targeted editing options without changing native capabilities.
 *
 * @since 1.0.0
 * @param array $incoming Submitted settings.
 * @param array $existing Saved complete settings.
 * @return array|WP_Error Complete validated settings or an error.
 */
function clientharbor_productivity_validate( $incoming, $existing ) {
	$defaults = clientharbor_productivity_defaults();
	if ( array_diff( array_keys( $incoming ), array_keys( $defaults ) ) ) {
		return new WP_Error( 'clientharbor_productivity_field', __( 'An unsupported client editing setting was submitted.', 'clientharbor' ) );
	}
	$result = array_replace( $defaults, $existing, $incoming );
	foreach ( $defaults as $key => $default ) {
		if ( is_bool( $default ) ) {
			$result[ $key ] = clientharbor_navigation_boolean( $result[ $key ] );
			if ( is_wp_error( $result[ $key ] ) ) {
				return $result[ $key ];
			}
		}
	}
	$result['audience'] = clientharbor_navigation_audience( $result['audience'] );
	if ( is_wp_error( $result['audience'] ) ) {
		return $result['audience'];
	}
	foreach ( array( 'hide_metaboxes', 'hide_row_actions', 'hide_bulk_actions', 'allowed_blocks', 'hide_plugin_rows' ) as $key ) {
		if ( is_array( $result[ $key ] ) ) {
			$result[ $key ] = array_values(
				array_filter(
					$result[ $key ],
					static function ( $value ) {
						return '' !== $value;
					}
				)
			); }
	}
	$choices = array(
		'hide_metaboxes'    => array( 'postexcerpt', 'trackbacksdiv', 'postcustom', 'commentstatusdiv', 'slugdiv', 'authordiv' ),
		'hide_row_actions'  => array( 'edit', 'inline hide-if-no-js', 'trash', 'view', 'untrash', 'delete' ),
		'hide_bulk_actions' => array( 'edit', 'trash', 'untrash', 'delete' ),
	);
	foreach ( $choices as $key => $allowed ) {
		if ( ! is_array( $result[ $key ] ) || array_diff( $result[ $key ], $allowed ) ) {
			return new WP_Error( 'clientharbor_productivity_choice', __( 'Choose supported editing controls.', 'clientharbor' ) );
		}
		$result[ $key ] = array_values( array_unique( $result[ $key ] ) );
	}
	if ( ! is_array( $result['allowed_blocks'] ) || 200 < count( $result['allowed_blocks'] ) || ! is_array( $result['hide_plugin_rows'] ) || 100 < count( $result['hide_plugin_rows'] ) ) {
		return new WP_Error( 'clientharbor_productivity_list', __( 'Choose valid block and installed-plugin selections.', 'clientharbor' ) );
	}
	foreach ( $result['allowed_blocks'] as $block ) {
		if ( ! is_string( $block ) || ! WP_Block_Type_Registry::get_instance()->is_registered( $block ) ) {
			return new WP_Error( 'clientharbor_productivity_block', __( 'A selected block is no longer registered.', 'clientharbor' ) );
		}
	}
	$plugins = function_exists( 'get_plugins' ) ? get_plugins() : array();
	foreach ( $result['hide_plugin_rows'] as $plugin ) {
		if ( ! is_string( $plugin ) || ! isset( $plugins[ $plugin ] ) ) {
			return new WP_Error( 'clientharbor_productivity_plugin', __( 'A selected installed plugin is unavailable.', 'clientharbor' ) );
		}
	}
	return $result;
}

/**
 * Resolves the selected existing-account editing audience.
 *
 * @since 1.0.0
 * @return bool Whether client editing presentation applies.
 */
function clientharbor_productivity_applies() {
	$settings = clientharbor_get_settings( 'productivity' );
	return ! clientharbor_is_recovery() && $settings['enabled'] && ! ( $settings['except_managers'] && clientharbor_can_manage() ) && clientharbor_can_view(
		get_current_user_id(),
		array(
			'active'   => true,
			'audience' => $settings['audience'],
		)
	);
}

/**
 * Identifies only the bounded native client editing surfaces.
 *
 * @since 1.0.0
 * @return bool Whether this screen is a supported editing or list surface.
 */
function clientharbor_productivity_screen() {
	$screen = get_current_screen();
	return $screen && ( in_array( $screen->id, array( 'profile', 'user-edit', 'plugins', 'edit-category', 'edit-post_tag', 'edit-comments' ), true ) || ( in_array( $screen->post_type, array( 'post', 'page' ), true ) && in_array( $screen->base, array( 'post', 'edit' ), true ) ) );
}

/**
 * Suppresses only deliberately selected nonessential screen help.
 *
 * @since 1.0.0
 */
function clientharbor_productivity_help() {
	$screen = get_current_screen();
	if ( clientharbor_productivity_applies() && clientharbor_productivity_screen() && clientharbor_get_settings( 'productivity' )['hide_help'] ) {
		$core = array( 'overview', 'moderating-comments', 'adding-terms', 'screen-content', 'action-links', 'bulk-actions', 'managing-pages', 'compatibility-problems', 'plugins-themes-auto-updates', 'plugins-dependencies', 'customize-display', 'title-post-editor', 'about-pages', 'inserting-media', 'publish-box', 'discussion-settings', 'page-attributes' );
		foreach ( $screen->get_help_tabs() as $tab ) {
			if ( in_array( $tab['id'], $core, true ) ) {
				$screen->remove_help_tab( $tab['id'] );
			}
		}
		if ( array() === $screen->get_help_tabs() ) {
			$screen->set_help_sidebar( '' );
		}
	}
}
add_action( 'admin_head', 'clientharbor_productivity_help', 99 );

/**
 * Preserves ordinary Screen Options unless deliberately hidden for this screen.
 *
 * @since 1.0.0
 * @param bool $show Native display decision.
 * @return bool Native or explicitly hidden state.
 */
function clientharbor_productivity_screen_options( $show ) {
	return clientharbor_productivity_applies() && clientharbor_productivity_screen() && clientharbor_get_settings( 'productivity' )['hide_screen_options'] ? false : $show;
}
add_filter( 'screen_options_show_screen', 'clientharbor_productivity_screen_options' );

/**
 * Removes only selected nonessential post/page metaboxes.
 *
 * @since 1.0.0
 * @param string $post_type Current post type.
 */
function clientharbor_productivity_metaboxes( $post_type ) {
	if ( ! clientharbor_productivity_applies() || ! in_array( $post_type, array( 'post', 'page' ), true ) ) {
		return;
	}
	foreach ( clientharbor_get_settings( 'productivity' )['hide_metaboxes'] as $id ) {
		foreach ( array( 'normal', 'advanced', 'side' ) as $context ) {
			remove_meta_box( $id, $post_type, $context );
		}
	}
}
add_action( 'add_meta_boxes', 'clientharbor_productivity_metaboxes', PHP_INT_MAX - 20 );

/**
 * Restricts selected post/page editor block choices without widening earlier policy.
 *
 * @since 1.0.0
 * @param bool|array              $allowed Existing allowed block types.
 * @param WP_Block_Editor_Context $context Actual editor context.
 * @return bool|array Preserved or narrowed block choices.
 */
function clientharbor_productivity_blocks( $allowed, $context ) {
	if ( ! clientharbor_productivity_applies() || ! isset( $context->post ) || ! in_array( $context->post->post_type, array( 'post', 'page' ), true ) ) {
		return $allowed;
	}
	$selected = clientharbor_get_settings( 'productivity' )['allowed_blocks'];
	return array() === $selected || false === $allowed ? $allowed : ( is_array( $allowed ) ? array_values( array_intersect( $allowed, $selected ) ) : $selected );
}
add_filter( 'allowed_block_types_all', 'clientharbor_productivity_blocks', 50, 2 );

/**
 * Applies selected nonessential editor controls only to ordinary posts and pages.
 *
 * @since 1.0.0
 * @param array                   $settings Existing editor settings.
 * @param WP_Block_Editor_Context $context Actual editor context.
 * @return array Narrowed editor controls.
 */
function clientharbor_productivity_editor( $settings, $context ) {
	if ( clientharbor_productivity_applies() && isset( $context->post ) && in_array( $context->post->post_type, array( 'post', 'page' ), true ) ) {
		$options = clientharbor_get_settings( 'productivity' );
		if ( $options['disable_code_editor'] ) {
			$settings['codeEditingEnabled'] = false;
		}
		if ( $options['disable_custom_colors'] ) {
			$settings['disableCustomColors']    = true;
			$settings['disableCustomGradients'] = true;
		}
	}
	return $settings;
}
add_filter( 'block_editor_settings_all', 'clientharbor_productivity_editor', 50, 2 );

/**
 * Adds selected agency-support columns to native post/page lists.
 *
 * @since 1.0.0
 * @param array $columns Existing native columns.
 * @return array Selected columns alongside unchanged native authorization.
 */
function clientharbor_productivity_columns( $columns ) {
	if ( ! clientharbor_productivity_applies() ) {
		return $columns;
	}
	$settings = clientharbor_get_settings( 'productivity' );
	foreach ( array(
		'thumbnail'  => __( 'Thumbnail', 'clientharbor' ),
		'content_id' => __( 'Content ID', 'clientharbor' ),
		'url_path'   => __( 'URL Path', 'clientharbor' ),
	) as $key => $label ) {
		if ( $settings[ $key ] ) {
			$columns[ 'clientharbor_' . $key ] = $label;
		}
	}
	return $columns;
}
add_filter( 'manage_post_posts_columns', 'clientharbor_productivity_columns' );
add_filter( 'manage_page_posts_columns', 'clientharbor_productivity_columns' );

/**
 * Prints safe values for the selected post/page support columns.
 *
 * @since 1.0.0
 * @param string $column Current column identifier.
 * @param int    $post_id Listed post ID.
 */
function clientharbor_productivity_column( $column, $post_id ) {
	if ( ! clientharbor_productivity_applies() || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( 'clientharbor_thumbnail' === $column ) {
		if ( has_post_thumbnail( $post_id ) ) {
			echo wp_kses_post( get_the_post_thumbnail( $post_id, array( 48, 48 ), array( 'alt' => '' ) ) );
		} else {
			esc_html_e( 'No thumbnail', 'clientharbor' );
		}
	} elseif ( 'clientharbor_content_id' === $column ) {
		echo esc_html( (string) $post_id );
	} elseif ( 'clientharbor_url_path' === $column ) {
		echo esc_html( (string) wp_parse_url( get_permalink( $post_id ), PHP_URL_PATH ) );
	}
}
add_action( 'manage_post_posts_custom_column', 'clientharbor_productivity_column', 10, 2 );
add_action( 'manage_page_posts_custom_column', 'clientharbor_productivity_column', 10, 2 );

/**
 * Removes only selected existing row actions on ordinary post/page lists.
 *
 * @since 1.0.0
 * @param array   $actions Existing native actions.
 * @param WP_Post $post Current listed object.
 * @return array Narrowed native action list.
 */
function clientharbor_productivity_row_actions( $actions, $post ) {
	if ( clientharbor_productivity_applies() && in_array( $post->post_type, array( 'post', 'page' ), true ) ) {
		foreach ( clientharbor_get_settings( 'productivity' )['hide_row_actions'] as $key ) {
			unset( $actions[ $key ] );
		}
	}
	return $actions;
}
add_filter( 'post_row_actions', 'clientharbor_productivity_row_actions', 50, 2 );
add_filter( 'page_row_actions', 'clientharbor_productivity_row_actions', 50, 2 );

/**
 * Removes selected existing bulk actions without altering action handlers.
 *
 * @since 1.0.0
 * @param array $actions Existing native actions.
 * @return array Narrowed native action list.
 */
function clientharbor_productivity_bulk_actions( $actions ) {
	if ( clientharbor_productivity_applies() ) {
		foreach ( clientharbor_get_settings( 'productivity' )['hide_bulk_actions'] as $key ) {
			unset( $actions[ $key ] );
		}
	}
	return $actions;
}
add_filter( 'bulk_actions-edit-post', 'clientharbor_productivity_bulk_actions' );
add_filter( 'bulk_actions-edit-page', 'clientharbor_productivity_bulk_actions' );

/**
 * Adds a precise term identifier only to the two selected native taxonomy lists.
 *
 * @since 1.0.0
 * @param array $columns Existing taxonomy columns.
 * @return array Native columns plus the selected identifier.
 */
function clientharbor_productivity_term_columns( $columns ) {
	if ( clientharbor_productivity_applies() && clientharbor_get_settings( 'productivity' )['taxonomy_id'] ) {
		$columns['clientharbor_term_id'] = __( 'Term ID', 'clientharbor' );
	}
	return $columns;
}
add_filter( 'manage_edit-category_columns', 'clientharbor_productivity_term_columns' );
add_filter( 'manage_edit-post_tag_columns', 'clientharbor_productivity_term_columns' );

/**
 * Returns a native taxonomy identifier for the selected custom column.
 *
 * @since 1.0.0
 * @param string $content Existing column output.
 * @param string $column Current column identifier.
 * @param int    $term_id Existing term ID.
 * @return string Existing content or escaped term ID.
 */
function clientharbor_productivity_term_value( $content, $column, $term_id ) {
	return 'clientharbor_term_id' === $column && clientharbor_productivity_applies() ? esc_html( (string) $term_id ) : $content;
}
add_filter( 'manage_category_custom_column', 'clientharbor_productivity_term_value', 10, 3 );
add_filter( 'manage_post_tag_custom_column', 'clientharbor_productivity_term_value', 10, 3 );

/**
 * Adds optional parent context to the existing comments list.
 *
 * @since 1.0.0
 * @param array $columns Existing comment columns.
 * @return array Selected comment columns.
 */
function clientharbor_productivity_comment_columns( $columns ) {
	if ( clientharbor_productivity_applies() && clientharbor_get_settings( 'productivity' )['comment_parent'] ) {
		$columns['clientharbor_comment_parent'] = __( 'Parent Comment', 'clientharbor' );
	}
	return $columns;
}
add_filter( 'manage_edit-comments_columns', 'clientharbor_productivity_comment_columns' );

/**
 * Prints the selected comment's bounded parent context.
 *
 * @since 1.0.0
 * @param string $column Current column identifier.
 * @param int    $comment_id Existing comment ID.
 */
function clientharbor_productivity_comment_value( $column, $comment_id ) {
	if ( 'clientharbor_comment_parent' !== $column || ! clientharbor_productivity_applies() ) {
		return;
	}
	$comment = get_comment( $comment_id );
	$parent  = $comment && $comment->comment_parent ? get_comment( $comment->comment_parent ) : null;
	echo $parent ? esc_html( wp_trim_words( wp_strip_all_tags( $parent->comment_content ), 12 ) ) : esc_html__( 'Top-level comment', 'clientharbor' );
}
add_action( 'manage_comments_custom_column', 'clientharbor_productivity_comment_value', 10, 2 );

/**
 * Records only an opted-in account's last successful login timestamp.
 *
 * @since 1.0.0
 * @param string  $login Authenticated login name.
 * @param WP_User $user Authenticated existing account.
 */
function clientharbor_productivity_login( $login, $user ) {
	unset( $login );
	$settings = clientharbor_get_settings( 'productivity' );
	if ( $settings['enabled'] && $settings['last_login'] && clientharbor_can_view(
		(int) $user->ID,
		array(
			'active'   => true,
			'audience' => $settings['audience'],
		)
	) ) {
		update_user_meta( $user->ID, 'clientharbor_last_login', time() );
	}
}
add_action( 'wp_login', 'clientharbor_productivity_login', 10, 2 );

/**
 * Exposes the optional login timestamp column only to account managers.
 *
 * @since 1.0.0
 * @param array $columns Native users-list columns.
 * @return array Native columns plus the authorized selected timestamp.
 */
function clientharbor_productivity_user_columns( $columns ) {
	$settings = clientharbor_get_settings( 'productivity' );
	if ( ! clientharbor_is_recovery() && $settings['enabled'] && $settings['last_login'] && clientharbor_can_manage() && current_user_can( 'list_users' ) ) {
		$columns['clientharbor_last_login'] = __( 'Last Login', 'clientharbor' );
	}
	return $columns;
}
add_filter( 'manage_users_columns', 'clientharbor_productivity_user_columns' );

/**
 * Displays only the bounded recorded last-login value to an authorized manager.
 *
 * @since 1.0.0
 * @param string $output Existing column content.
 * @param string $column Current column.
 * @param int    $user_id Listed account.
 * @return string Existing output or escaped site-time timestamp.
 */
function clientharbor_productivity_user_value( $output, $column, $user_id ) {
	if ( 'clientharbor_last_login' === $column && clientharbor_can_manage() && current_user_can( 'list_users' ) ) {
		$value = get_user_meta( $user_id, 'clientharbor_last_login', true );
		return is_numeric( $value ) ? esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $value ) ) : esc_html__( 'Not recorded', 'clientharbor' );
	}
	return $output;
}
add_filter( 'manage_users_custom_column', 'clientharbor_productivity_user_value', 10, 3 );

/**
 * Changes selected displayed plugin rows and metadata without modifying source.
 *
 * @since 1.0.0
 * @param array $plugins Actual installed-plugin metadata.
 * @return array Presentation-only filtered plugin rows.
 */
function clientharbor_productivity_plugins( $plugins ) {
	if ( ! clientharbor_productivity_applies() ) {
		return $plugins;
	}
	$settings = clientharbor_get_settings( 'productivity' );
	foreach ( $settings['hide_plugin_rows'] as $key ) {
		unset( $plugins[ $key ] );
	}
	foreach ( $plugins as &$plugin ) {
		if ( $settings['hide_plugin_version'] ) {
			$plugin['Version'] = '';
		}
		if ( $settings['hide_plugin_description'] ) {
			$plugin['Description'] = '';
		}
	}
	unset( $plugin );
	return $plugins;
}
add_filter( 'all_plugins', 'clientharbor_productivity_plugins', 30 );

/**
 * Prints scoped productivity settings in the shared Advanced editing category.
 *
 * @since 1.0.0
 */
function clientharbor_productivity_render() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	$values = clientharbor_get_form_values( 'productivity' );
	echo '<section class="clientharbor-panel"><h2>' . esc_html__( 'Client Editing', 'clientharbor' ) . '</h2><p>' . esc_html__( 'Simplify selected native editing screens. These choices do not change capabilities or hide errors and security warnings.', 'clientharbor' ) . '</p>';
	clientharbor_settings_form_start( 'productivity', 'advanced' );
	clientharbor_navigation_checkbox( 'enabled', $values['enabled'], __( 'Enable client editing changes', 'clientharbor' ) );
	clientharbor_navigation_audience_fields( 'audience', $values['audience'] );
	$labels = array(
		'except_managers'            => __( 'Keep the normal view for agency managers', 'clientharbor' ),
		'hide_help'                  => __( 'Hide screen Help on selected editing screens', 'clientharbor' ),
		'hide_screen_options'        => __( 'Hide Screen Options', 'clientharbor' ),
		'hide_color_picker'          => __( 'Hide the profile color-scheme picker', 'clientharbor' ),
		'hide_profile_extras'        => __( 'Hide optional profile biography, website and editor preferences', 'clientharbor' ),
		'hide_informational_notices' => __( 'Hide dismissible information and success notices', 'clientharbor' ),
		'disable_code_editor'        => __( 'Remove the post/page code-editor choice', 'clientharbor' ),
		'disable_custom_colors'      => __( 'Use preset post/page editor colors', 'clientharbor' ),
		'thumbnail'                  => __( 'Show post/page thumbnails', 'clientharbor' ),
		'content_id'                 => __( 'Show post/page Content ID', 'clientharbor' ),
		'url_path'                   => __( 'Show post/page URL Path', 'clientharbor' ),
		'taxonomy_id'                => __( 'Show category/tag Term ID', 'clientharbor' ),
		'comment_parent'             => __( 'Show comment parent context', 'clientharbor' ),
		'status_colors'              => __( 'Use editorial status colors on post/page lists', 'clientharbor' ),
		'last_login'                 => __( 'Record selected accounts’ last successful login; show it only to managers', 'clientharbor' ),
		'hide_plugin_version'        => __( 'Hide displayed installed-plugin versions', 'clientharbor' ),
		'hide_plugin_description'    => __( 'Hide displayed installed-plugin descriptions', 'clientharbor' ),
	);
	foreach ( $labels as $key => $label ) {
		clientharbor_navigation_checkbox( $key, $values[ $key ], $label );
	}
	clientharbor_navigation_multiselect(
		'hide_metaboxes',
		$values['hide_metaboxes'],
		array(
			'postexcerpt'      => __( 'Excerpt', 'clientharbor' ),
			'trackbacksdiv'    => __( 'Trackbacks', 'clientharbor' ),
			'postcustom'       => __( 'Custom Fields', 'clientharbor' ),
			'commentstatusdiv' => __( 'Discussion', 'clientharbor' ),
			'slugdiv'          => __( 'Slug', 'clientharbor' ),
			'authordiv'        => __( 'Author', 'clientharbor' ),
		),
		__( 'Hide nonessential metaboxes', 'clientharbor' )
	);
	clientharbor_navigation_multiselect(
		'hide_row_actions',
		$values['hide_row_actions'],
		array(
			'edit'                 => __( 'Edit', 'clientharbor' ),
			'inline hide-if-no-js' => __( 'Quick Edit', 'clientharbor' ),
			'trash'                => __( 'Trash', 'clientharbor' ),
			'view'                 => __( 'View', 'clientharbor' ),
			'untrash'              => __( 'Restore', 'clientharbor' ),
			'delete'               => __( 'Delete', 'clientharbor' ),
		),
		__( 'Hide post/page row actions', 'clientharbor' )
	);
	clientharbor_navigation_multiselect(
		'hide_bulk_actions',
		$values['hide_bulk_actions'],
		array(
			'edit'    => __( 'Edit', 'clientharbor' ),
			'trash'   => __( 'Trash', 'clientharbor' ),
			'untrash' => __( 'Restore', 'clientharbor' ),
			'delete'  => __( 'Delete', 'clientharbor' ),
		),
		__( 'Hide post/page bulk actions', 'clientharbor' )
	);
	$blocks = array();
	foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $block ) {
		$blocks[ $name ] = $block->title ? $block->title : $name;
	}
	clientharbor_navigation_multiselect( 'allowed_blocks', $values['allowed_blocks'], $blocks, __( 'Available post/page blocks (none selected preserves the current choices)', 'clientharbor' ) );
	$plugins = array();
	foreach ( get_plugins() as $key => $plugin ) {
		$plugins[ $key ] = $plugin['Name'];
	}
	clientharbor_navigation_multiselect( 'hide_plugin_rows', $values['hide_plugin_rows'], $plugins, __( 'Hide selected installed-plugin rows', 'clientharbor' ) );
	clientharbor_settings_form_end();
	echo '</section>';
}
add_action( 'clientharbor_render_advanced_display-editing', 'clientharbor_productivity_render' );
clientharbor_register_settings_module( 'productivity', clientharbor_productivity_defaults(), 'clientharbor_productivity_validate' );
