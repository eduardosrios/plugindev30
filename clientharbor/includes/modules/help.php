<?php
/**
 * Audience-aware contextual help, admin guidance and expiring tips.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Supplies inactive contextual-help defaults.
 *
 * @since 1.0.0
 * @return array Complete help configuration.
 */
function clientharbor_help_defaults() {
	return array(
		'enabled'              => false,
		'audience'             => array(
			'all'   => false,
			'roles' => array(),
			'users' => array(),
		),
		'preserve_default'     => true,
		'start_record'         => 0,
		'start_on_first_login' => false,
		'help_record'          => 0,
		'tabs'                 => array(),
		'sidebar'              => '',
		'message'              => '',
		'tips'                 => array(),
	);
}

/**
 * Returns the supported customer-facing help destinations.
 *
 * @since 1.0.0
 * @return array Target keys and translated labels.
 */
function clientharbor_help_targets() {
	return array(
		'dashboard'    => __( 'Dashboard', 'clientharbor' ),
		'posts'        => __( 'Posts', 'clientharbor' ),
		'pages'        => __( 'Pages', 'clientharbor' ),
		'profile'      => __( 'Profile', 'clientharbor' ),
		'plugins'      => __( 'Plugins', 'clientharbor' ),
		'clientharbor' => __( 'ClientHarbor pages', 'clientharbor' ),
	);
}

/**
 * Validates ordered help tabs or tips without keeping deleted entries.
 *
 * @since 1.0.0
 * @param array $items Submitted ordered entries.
 * @param bool  $tips Optional. Whether expiry/dismissal is supported. Default false.
 * @return array|WP_Error Validated entries or an error.
 */
function clientharbor_help_validate_items( $items, $tips = false ) {
	unset( $items['__empty'] );
	if ( 20 < count( $items ) ) {
		return new WP_Error( 'clientharbor_help_limit', __( 'Use no more than twenty entries in each help group.', 'clientharbor' ) );
	}
	$result = array();
	foreach ( $items as $item ) {
		if ( ! is_array( $item ) ) {
			return new WP_Error( 'clientharbor_help_shape', __( 'A help entry is invalid.', 'clientharbor' ) );
		}
		$defaults = array(
			'id'          => '',
			'title'       => '',
			'content'     => '',
			'targets'     => array(),
			'expires'     => '',
			'dismissible' => false,
		);
		$entry    = $defaults;
		foreach ( array( 'id', 'title', 'content' ) as $field ) {
			if ( isset( $item[ $field ] ) && ! is_string( $item[ $field ] ) ) {
				return new WP_Error( 'clientharbor_help_text', __( 'Help titles and content must be text.', 'clientharbor' ) );
			}
			$entry[ $field ] = isset( $item[ $field ] ) ? $item[ $field ] : '';
		}
		if ( '' === trim( $entry['title'] ) && '' === trim( $entry['content'] ) ) {
			continue;
		}
		if ( '' === trim( $entry['title'] ) || 160 < strlen( $entry['title'] ) || 30000 < strlen( $entry['content'] ) ) {
			return new WP_Error( 'clientharbor_help_content', __( 'Give each help entry a short title and content within the supported size.', 'clientharbor' ) );
		}
		$entry['id']      = '' !== $entry['id'] ? sanitize_key( $entry['id'] ) : wp_generate_uuid4();
		$entry['title']   = sanitize_text_field( $entry['title'] );
		$entry['content'] = wp_kses_post( $entry['content'] );
		$targets          = isset( $item['targets'] ) ? $item['targets'] : array();
		if ( ! is_array( $targets ) || ! $targets || count( array_filter( $targets, 'is_string' ) ) !== count( $targets ) || array_diff( $targets, array_keys( clientharbor_help_targets() ) ) ) {
			return new WP_Error( 'clientharbor_help_target', __( 'Choose supported admin destinations for each help entry.', 'clientharbor' ) );
		}
		$entry['targets'] = array_values( array_unique( $targets ) );
		if ( $tips ) {
			$expires = isset( $item['expires'] ) ? $item['expires'] : '';
			if ( ! is_string( $expires ) && ! is_int( $expires ) ) {
				return new WP_Error( 'clientharbor_help_date', __( 'Enter a valid expiry date in site time.', 'clientharbor' ) );
			}
			$entry['expires'] = 0;
			if ( is_int( $expires ) && 0 <= $expires ) {
				$entry['expires'] = $expires;
			} elseif ( '' !== $expires ) {
				$date = DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $expires, wp_timezone() );
				if ( false === $date || $date->format( 'Y-m-d\TH:i' ) !== $expires ) {
					return new WP_Error( 'clientharbor_help_expiry', __( 'Enter a valid expiry date in site time.', 'clientharbor' ) );
				}
				$entry['expires'] = $date->getTimestamp();
			}
			$dismiss = isset( $item['dismissible'] ) ? $item['dismissible'] : false;
			if ( ! in_array( $dismiss, array( true, false, 0, 1, '0', '1' ), true ) ) {
				return new WP_Error( 'clientharbor_help_dismiss', __( 'Choose a valid dismissal setting.', 'clientharbor' ) );
			}
			$entry['dismissible'] = in_array( $dismiss, array( true, 1, '1' ), true );
		}
		if ( in_array( $entry['id'], array_column( $result, 'id' ), true ) ) {
			return new WP_Error( 'clientharbor_help_duplicate', __( 'Help entries must have distinct identities.', 'clientharbor' ) );
		}
		$result[] = $entry;
	}
	return $result;
}

/**
 * Validates contextual help while preserving fields absent from partial saves.
 *
 * @since 1.0.0
 * @param array $incoming Unslashed submitted settings.
 * @param array $existing Complete stored settings.
 * @return array|WP_Error Validated help configuration.
 */
function clientharbor_help_validate( $incoming, $existing ) {
	$collections = array();
	foreach ( array( 'tabs', 'tips' ) as $group ) {
		if ( array_key_exists( $group, $incoming ) ) {
			if ( ! is_array( $incoming[ $group ] ) ) {
				return new WP_Error( 'clientharbor_help_items', __( 'The help entries are invalid.', 'clientharbor' ) );
			}
			$collections[ $group ] = clientharbor_help_validate_items( $incoming[ $group ], 'tips' === $group );
			if ( is_wp_error( $collections[ $group ] ) ) {
				return $collections[ $group ];
			}
			unset( $incoming[ $group ] );
		}
	}
	$result = clientharbor_mail_validate_fields(
		$incoming,
		$existing,
		array(
			'enabled'              => 'bool',
			'audience'             => 'audience',
			'preserve_default'     => 'bool',
			'start_on_first_login' => 'bool',
			'start_record'         => array(
				'min' => 0,
				'max' => PHP_INT_MAX,
			),
			'help_record'          => array(
				'min' => 0,
				'max' => PHP_INT_MAX,
			),
			'sidebar'              => 'html',
			'message'              => 'html',
		)
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	foreach ( array( 'start_record', 'help_record' ) as $setting ) {
		if ( 0 < $result[ $setting ] ) {
			$page = clientharbor_get_record( $result[ $setting ], 'manage' );
			if ( is_wp_error( $page ) || 'page' !== $page['kind'] ) {
				return new WP_Error( 'clientharbor_help_assignment', __( 'Choose an existing ClientHarbor admin page for client guidance.', 'clientharbor' ) );
			}
		}
	}
	return array_merge( $result, $collections );
}

/**
 * Resolves the current admin screen to a supported help target.
 *
 * @since 1.0.0
 * @param WP_Screen $screen Actual WordPress admin screen.
 * @return string Target key or an empty unmatched key.
 */
function clientharbor_help_screen_target( $screen ) {
	if ( str_contains( $screen->id, 'clientharbor' ) ) {
		return 'clientharbor';
	}
	if ( 'dashboard' === $screen->base ) {
		return 'dashboard';
	}
	if ( in_array( $screen->base, array( 'post', 'edit' ), true ) ) {
		return 'page' === $screen->post_type ? 'pages' : ( 'post' === $screen->post_type ? 'posts' : '' );
	}
	return in_array( $screen->base, array( 'profile', 'plugins' ), true ) ? $screen->base : '';
}

/**
 * Adds ordered contextual help without altering other users' default help.
 *
 * @since 1.0.0
 * @param WP_Screen|null $screen Optional. Current screen; null resolves it. Default null.
 */
function clientharbor_help_screen( $screen = null ) {
	$screen = $screen ? $screen : get_current_screen();
	if ( ! $screen ) {
		return;
	}
	$settings = clientharbor_get_settings( 'help' );
	if ( ! clientharbor_mail_can_view( $settings ) || clientharbor_is_recovery() ) {
		return;
	}
	$target   = clientharbor_help_screen_target( $screen );
	$matching = array();
	foreach ( $settings['tabs'] as $tab ) {
		if ( in_array( $target, $tab['targets'], true ) ) {
			$matching[] = $tab;
		}
	}
	if ( ! $matching ) {
		return;
	}
	if ( ! $settings['preserve_default'] ) {
		$screen->remove_help_tabs();
	}
	foreach ( $matching as $index => $tab ) {
		$screen->add_help_tab(
			array(
				'id'       => 'clientharbor-' . $tab['id'],
				'title'    => $tab['title'],
				'content'  => clientharbor_help_rich_text( $tab['content'] ),
				'priority' => 20 + $index,
			)
		);
	}
	if ( '' !== $settings['sidebar'] ) {
		$screen->set_help_sidebar( clientharbor_help_rich_text( $settings['sidebar'] ) );
	}
}

/**
 * Displays audience-targeted persistent guidance and unexpired tips.
 *
 * @since 1.0.0
 */
function clientharbor_help_notices() {
	$settings = clientharbor_get_settings( 'help' );
	$screen   = get_current_screen();
	if ( ! $screen || ! clientharbor_mail_can_view( $settings ) || clientharbor_is_recovery() ) {
		return;
	}
	if ( '' !== $settings['message'] ) {
		echo '<div class="notice notice-info clientharbor-guidance">' . wp_kses_post( clientharbor_help_rich_text( $settings['message'] ) ) . '</div>';
	}
	$target    = clientharbor_help_screen_target( $screen );
	$dismissed = get_user_meta( get_current_user_id(), 'clientharbor_help_dismissed', true );
	$dismissed = is_array( $dismissed ) ? $dismissed : array();
	foreach ( $settings['tips'] as $tip ) {
		if ( ! in_array( $target, $tip['targets'], true ) || ( 0 < $tip['expires'] && time() >= $tip['expires'] ) || in_array( $tip['id'], $dismissed, true ) ) {
			continue;
		}
		echo '<div class="notice notice-info clientharbor-guidance"><p><strong>' . esc_html( $tip['title'] ) . '</strong></p>' . wp_kses_post( clientharbor_help_rich_text( $tip['content'] ) );
		if ( $tip['dismissible'] ) {
			$url = wp_nonce_url(
				add_query_arg(
					array(
						'action' => 'clientharbor_help_dismiss',
						'tip'    => $tip['id'],
					),
					admin_url( 'admin-post.php' )
				),
				'clientharbor_help_dismiss_' . $tip['id']
			);
			echo '<p><a href="' . esc_url( $url ) . '">' . esc_html__( 'Dismiss this tip', 'clientharbor' ) . '</a></p>';
		}
		echo '</div>';
	}
}

/**
 * Persists only an authorized existing tip's per-account dismissal.
 *
 * @since 1.0.0
 */
function clientharbor_help_dismiss() {
	$tip = isset( $_GET['tip'] ) && is_string( $_GET['tip'] ) ? sanitize_key( wp_unslash( $_GET['tip'] ) ) : '';
	check_admin_referer( 'clientharbor_help_dismiss_' . $tip );
	$settings = clientharbor_get_settings( 'help' );
	$found    = false;
	foreach ( $settings['tips'] as $entry ) {
		$found = $found || ( $entry['id'] === $tip && $entry['dismissible'] );
	}
	if ( ! $found || ! clientharbor_mail_can_view( $settings ) ) {
		wp_die( esc_html__( 'You cannot dismiss this tip.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	$dismissed   = get_user_meta( get_current_user_id(), 'clientharbor_help_dismissed', true );
	$dismissed   = is_array( $dismissed ) ? $dismissed : array();
	$dismissed[] = $tip;
	update_user_meta( get_current_user_id(), 'clientharbor_help_dismissed', array_slice( array_values( array_unique( $dismissed ) ), -100 ) );
	wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
	exit;
}


/**
 * Resets only owned help-dismissal state for a selected existing account.
 *
 * @since 1.0.0
 */
function clientharbor_help_reset_account() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot reset client guidance.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'clientharbor_help_reset_account' );
	$raw_id = isset( $_POST['user_id'] ) && is_string( $_POST['user_id'] ) ? sanitize_text_field( wp_unslash( $_POST['user_id'] ) ) : '';
	if ( ! preg_match( '/^[1-9]\d*$/D', $raw_id ) || ! get_userdata( (int) $raw_id ) || ! isset( $_POST['confirm_reset'] ) || '1' !== $_POST['confirm_reset'] ) {
		wp_die( esc_html__( 'Choose an existing account and confirm resetting only its dismissed help tips.', 'clientharbor' ), '', array( 'response' => 400 ) );
	}
	delete_user_meta( (int) $raw_id, 'clientharbor_help_dismissed' );
	wp_safe_redirect( clientharbor_admin_url( 'experience' ) . '#clientharbor-help' );
	exit;
}

add_action( 'admin_post_clientharbor_help_reset_account', 'clientharbor_help_reset_account' );

/**
 * Renders authored guidance through shared escaped-token and rich-text policy.
 *
 * @since 1.0.0
 * @param string $content Saved safe authored guidance.
 * @return string Safe guidance or a useful unavailable message.
 */
function clientharbor_help_rich_text( $content ) {
	$result = clientharbor_tokens( $content, 'html' );
	return is_wp_error( $result ) ? esc_html__( 'This guidance is unavailable.', 'clientharbor' ) : wp_kses_post( wpautop( $result ) );
}

/**
 * Resolves an assigned page only through the current viewer's render gate.
 *
 * @since 1.0.0
 * @param string $setting Start_record or help_record setting key.
 * @param int    $user_id Optional. Verified viewing account; 0 uses current. Default 0.
 * @return array|WP_Error Authorized owned page or an unavailable error.
 */
function clientharbor_help_assigned_page( $setting, $user_id = 0 ) {
	$settings = clientharbor_get_settings( 'help' );
	$pages    = clientharbor_get_settings( 'pages' );
	if ( ! isset( $pages['enabled'] ) || true !== $pages['enabled'] ) {
		return new WP_Error( 'clientharbor_help_pages_disabled', __( 'Admin pages are disabled.', 'clientharbor' ) );
	}
	$user_id = 0 === $user_id ? get_current_user_id() : $user_id;
	$allowed = clientharbor_can_view(
		$user_id,
		array(
			'active'   => $settings['enabled'],
			'audience' => $settings['audience'],
		)
	);
	if ( ! in_array( $setting, array( 'start_record', 'help_record' ), true ) || ! $allowed || ! isset( $settings[ $setting ] ) || 0 === $settings[ $setting ] ) {
		return new WP_Error( 'clientharbor_help_unassigned', __( 'No guidance page is available.', 'clientharbor' ) );
	}
	foreach ( clientharbor_get_viewable_records( 'page', $user_id ) as $record ) {
		if ( $record['id'] === $settings[ $setting ] ) {
			return $record;
		}
	}
	return new WP_Error( 'clientharbor_help_page_unavailable', __( 'The guidance page is unavailable to this account.', 'clientharbor' ) );
}

/**
 * Returns the selected current viewer's authorized starting admin destination.
 *
 * @since 1.0.0
 * @param int $user_id Optional. Server-verified login/viewing account; 0 uses current. Default 0.
 * @return string Authorized local start-page URL, or empty when unavailable.
 */
function clientharbor_help_start_url( $user_id = 0 ) {
	$record = clientharbor_help_assigned_page( 'start_record', $user_id );
	return is_wp_error( $record ) ? '' : add_query_arg( 'page', 'clientharbor-page-' . $record['slug'], admin_url( 'admin.php' ) );
}

/**
 * Supplies authorized getting-started content for the shared welcome placement.
 *
 * @since 1.0.0
 * @return string Authorized content and help links, or empty if unassigned.
 */
function clientharbor_help_start_content() {
	if ( clientharbor_is_recovery() ) {
		return '';
	}
	$start = clientharbor_help_assigned_page( 'start_record' );
	$help  = clientharbor_help_assigned_page( 'help_record' );
	if ( is_wp_error( $start ) && is_wp_error( $help ) ) {
		return '';
	}
	$html = '<section class="clientharbor-onboarding"><h2>' . esc_html__( 'Getting started', 'clientharbor' ) . '</h2>';
	if ( ! is_wp_error( $start ) ) {
		$content = clientharbor_render_record( $start['id'], 'page' );
		if ( ! is_wp_error( $content ) ) {
			$html .= $content;
		}
		$html .= '<p><a href="' . esc_url( clientharbor_help_start_url() ) . '">' . esc_html( $start['title'] ) . '</a></p>';
	}
	if ( ! is_wp_error( $help ) ) {
		$url   = add_query_arg( 'page', 'clientharbor-page-' . $help['slug'], admin_url( 'admin.php' ) );
		$html .= '<p><a href="' . esc_url( $url ) . '">' . esc_html__( 'Open your help page', 'clientharbor' ) . '</a></p>';
	}
	return $html . '</section>';
}


/**
 * Uses opted-in onboarding only after explicit first-login rules.
 *
 * @since 1.0.0
 * @param string $target Explicit first-login destination, or empty.
 * @param int    $user_id Verified successful-login account supplied by routing.
 * @return string Existing destination or an authorized assigned start URL.
 */
function clientharbor_help_first_login( $target, $user_id ) {
	$settings = clientharbor_get_settings( 'help' );
	if ( '' !== $target || ! $settings['start_on_first_login'] ) {
		return $target;
	}
	return clientharbor_help_start_url( $user_id );
}

add_filter( 'clientharbor_first_login_destination', 'clientharbor_help_first_login', 10, 2 );
clientharbor_register_settings_module( 'help', clientharbor_help_defaults(), 'clientharbor_help_validate' );
add_action( 'admin_head', 'clientharbor_help_screen', 99 );
add_action( 'admin_notices', 'clientharbor_help_notices' );
add_action( 'admin_post_clientharbor_help_dismiss', 'clientharbor_help_dismiss' );
