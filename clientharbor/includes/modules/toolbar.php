<?php
/**
 * Audience-scoped native toolbar edits and nested custom links.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Defines inactive toolbar settings.
 *
 * @since 1.0.0
 * @return array Toolbar defaults.
 */
function clientharbor_toolbar_defaults() {
	return array(
		'enabled'         => false,
		'audience'        => array(
			'all'   => false,
			'roles' => array(),
			'users' => array(),
		),
		'except_managers' => true,
		'public'          => false,
		'hide_toolbar'    => false,
		'agency_logo'     => false,
		'items'           => array(),
	);
}

/**
 * Validates toolbar settings and a bounded hierarchy of links.
 *
 * @since 1.0.0
 * @param array $incoming Submitted fields.
 * @param array $existing Complete saved settings.
 * @return array|WP_Error Valid settings or an error.
 */
function clientharbor_toolbar_validate( $incoming, $existing ) {
	$result = array_replace( clientharbor_toolbar_defaults(), $existing );
	foreach ( $incoming as $key => $value ) {
		if ( ! array_key_exists( $key, $result ) ) {
			return new WP_Error( 'clientharbor_toolbar_field', __( 'An unsupported toolbar setting was submitted.', 'clientharbor' ) );
		}
		$result[ $key ] = $value;
	}
	foreach ( array( 'enabled', 'except_managers', 'public', 'hide_toolbar', 'agency_logo' ) as $key ) {
		$result[ $key ] = clientharbor_navigation_boolean( $result[ $key ] );
		if ( is_wp_error( $result[ $key ] ) ) {
			return $result[ $key ];
		}
	}
	$result['audience'] = clientharbor_navigation_audience( $result['audience'] );
	if ( is_wp_error( $result['audience'] ) || ! is_array( $result['items'] ) || 80 < count( $result['items'] ) ) {
		return new WP_Error( 'clientharbor_toolbar_items', __( 'Choose an audience and no more than eighty toolbar entries.', 'clientharbor' ) );
	}
	$items = array();
	foreach ( $result['items'] as $item ) {
		if ( '' === $item ) {
			continue; }
		$defaults = array(
			'id'      => '',
			'source'  => '',
			'label'   => '',
			'parent'  => '',
			'url'     => '',
			'hidden'  => false,
			'new_tab' => false,
			'order'   => 0,
		);
		if ( ! is_array( $item ) || array_diff( array_keys( $item ), array_keys( $defaults ) ) ) {
			return new WP_Error( 'clientharbor_toolbar_item', __( 'A toolbar entry is invalid.', 'clientharbor' ) );
		}
		$item = array_replace( $defaults, $item );
		foreach ( array( 'id', 'source', 'label', 'parent', 'url' ) as $key ) {
			if ( ! is_string( $item[ $key ] ) ) {
				return new WP_Error( 'clientharbor_toolbar_text', __( 'Toolbar labels and targets must be text.', 'clientharbor' ) );
			}
		}
		if ( '' === $item['source'] && '' === trim( $item['label'] ) ) {
			continue;
		}
		$item['id'] = '' !== $item['source'] ? $item['source'] : ( '' !== $item['id'] ? sanitize_key( $item['id'] ) : 'clientharbor-link-' . wp_generate_uuid4() );
		if ( isset( $items[ $item['id'] ] ) || ! preg_match( '/^[a-zA-Z0-9_-]{1,100}$/D', $item['id'] ) ) {
			return new WP_Error( 'clientharbor_toolbar_identity', __( 'Toolbar entries must have distinct valid identities.', 'clientharbor' ) );
		}
		foreach ( array( 'hidden', 'new_tab' ) as $key ) {
			$item[ $key ] = clientharbor_navigation_boolean( $item[ $key ] );
			if ( is_wp_error( $item[ $key ] ) ) {
				return $item[ $key ];
			}
		}
		if ( ! is_int( $item['order'] ) && ( ! is_string( $item['order'] ) || ! preg_match( '/^-?\d{1,4}$/D', $item['order'] ) ) ) {
			return new WP_Error( 'clientharbor_toolbar_order', __( 'Enter a whole-number toolbar order.', 'clientharbor' ) );
		}
		$item['order']  = (int) $item['order'];
		$item['label']  = sanitize_text_field( $item['label'] );
		$item['parent'] = sanitize_text_field( $item['parent'] );
		$item['url']    = esc_url_raw( $item['url'], array( 'http', 'https' ) );
		if ( '' === $item['source'] && '' === $item['url'] ) {
			return new WP_Error( 'clientharbor_toolbar_url', __( 'Give each custom toolbar link a complete destination.', 'clientharbor' ) );
		}
		$items[ $item['id'] ] = $item;
	}
	foreach ( $items as $id => $item ) {
		$visited = array( $id );
		$parent  = $item['parent'];
		while ( '' !== $parent && isset( $items[ $parent ] ) ) {
			if ( in_array( $parent, $visited, true ) || 5 < count( $visited ) ) {
				return new WP_Error( 'clientharbor_toolbar_cycle', __( 'Choose a noncircular toolbar hierarchy of at most five levels.', 'clientharbor' ) );
			}
			$visited[] = $parent;
			$parent    = $items[ $parent ]['parent'];
		}
	}
	$result['items'] = array_values( $items );
	return $result;
}

/**
 * Resolves toolbar audience without affecting theme menu assignments.
 *
 * @since 1.0.0
 * @return bool Whether the current toolbar surface is selected.
 */
function clientharbor_toolbar_applies() {
	$settings = clientharbor_get_settings( 'toolbar' );
	return ! clientharbor_is_recovery() && $settings['enabled'] && ( is_admin() || $settings['public'] ) && ! ( $settings['except_managers'] && clientharbor_can_manage() ) && clientharbor_can_view(
		get_current_user_id(),
		array(
			'active'   => true,
			'audience' => $settings['audience'],
		)
	);
}

/**
 * Captures late toolbar nodes and applies saved labels, order and nested links.
 *
 * @since 1.0.0
 * @param WP_Admin_Bar $bar Existing toolbar.
 */
function clientharbor_toolbar_apply( $bar ) {
	$nodes                                   = $bar->get_nodes();
	$GLOBALS['clientharbor_toolbar_catalog'] = is_array( $nodes ) ? $nodes : array();
	if ( ! clientharbor_toolbar_applies() ) {
		return;
	}
	$settings = clientharbor_get_settings( 'toolbar' );
	$ordered  = $settings['items'];
	usort( $ordered, 'clientharbor_navigation_compare' );
	$pending = array();
	foreach ( $ordered as $item ) {
		$id = $item['id'];
		if ( $item['hidden'] ) {
			$bar->remove_node( $id );
			continue;
		}
		$node = '' !== $item['source'] ? $bar->get_node( $item['source'] ) : null;
		if ( '' !== $item['source'] && ! $node ) {
			continue;
		}
		$url = '' !== $item['url'] ? $item['url'] : ( $node ? $node->href : '' );
		if ( array() !== clientharbor_navigation_target( $url ) && ! clientharbor_navigation_target_allowed( $url ) ) {
			$bar->remove_node( $id );
			continue;
		}
		$parent = '' !== $item['parent'] ? $item['parent'] : false;
		$meta   = $node ? (array) $node->meta : array();
		if ( ! is_admin() && ! $node ) {
			$meta['class'] = isset( $meta['class'] ) ? trim( $meta['class'] . ' clientharbor-toolbar-public-link' ) : 'clientharbor-toolbar-public-link';
		}
		if ( $item['new_tab'] ) {
			$meta['target'] = '_blank';
			$meta['rel']    = 'noopener noreferrer';
		}
		$pending[ $id ] = array_replace(
			$node ? get_object_vars( $node ) : array(),
			array(
				'id'     => $id,
				'parent' => $parent,
				'title'  => '' !== $item['label'] ? esc_html( $item['label'] ) : $node->title,
				'href'   => $url,
				'meta'   => $meta,
			)
		);
		$bar->remove_node( $id );
	}
	for ( $depth = 0; $depth < 6 && array() !== $pending; ++$depth ) {
		foreach ( $pending as $id => $node ) {
			if ( ! $node['parent'] || $bar->get_node( $node['parent'] ) ) {
				$bar->add_node( $node );
				unset( $pending[ $id ] );
			}
		}
	}
	if ( $settings['agency_logo'] && function_exists( 'clientharbor_branding_logo' ) ) {
		$logo = clientharbor_branding_logo( 'toolbar' );
		if ( '' !== $logo ) {
			$bar->add_node(
				array(
					'id'    => 'clientharbor-agency',
					'title' => '<img class="clientharbor-toolbar-logo" src="' . esc_url( $logo ) . '" alt="' . esc_attr__( 'Agency', 'clientharbor' ) . '">',
					'href'  => admin_url(),
				)
			);
		}
	}
}
add_action( 'admin_bar_menu', 'clientharbor_toolbar_apply', PHP_INT_MAX - 10 );

/**
 * Hides only the selected authenticated toolbar surface.
 *
 * @since 1.0.0
 * @param bool $show Native toolbar preference.
 * @return bool Retained preference or selected hidden state.
 */
function clientharbor_toolbar_visibility( $show ) {
	return clientharbor_toolbar_applies() && clientharbor_get_settings( 'toolbar' )['hide_toolbar'] ? false : $show;
}
add_filter( 'show_admin_bar', 'clientharbor_toolbar_visibility', 100 );
clientharbor_register_settings_module( 'toolbar', clientharbor_toolbar_defaults(), 'clientharbor_toolbar_validate' );

/**
 * Loads scoped public-link visibility and the selected toolbar logo sizing.
 *
 * @since 1.0.0
 */
function clientharbor_toolbar_assets() {
	if ( is_admin() && clientharbor_toolbar_applies() && clientharbor_get_settings( 'toolbar' )['hide_toolbar'] ) {
		$config = clientharbor_asset_data( 'toolbar-hidden', array( 'menuLabel' => __( 'Menu', 'clientharbor' ) ) );
		if ( ! is_wp_error( $config ) ) {
			wp_enqueue_style( 'clientharbor-toolbar-hidden', CLIENTHARBOR_URL . 'assets/navigation/toolbar-hidden.css', array(), CLIENTHARBOR_VERSION );
			wp_enqueue_script( 'clientharbor-toolbar-hidden', CLIENTHARBOR_URL . 'assets/navigation/toolbar-hidden.js', array( 'common', 'clientharbor-config' ), CLIENTHARBOR_VERSION, true );
		}
	}
	$settings = clientharbor_get_settings( 'toolbar' );
	if ( clientharbor_toolbar_applies() && ( $settings['agency_logo'] || ( ! is_admin() && ! $settings['hide_toolbar'] && is_admin_bar_showing() ) ) ) {
		wp_enqueue_style( 'clientharbor-toolbar', CLIENTHARBOR_URL . 'assets/navigation/toolbar.css', array( 'admin-bar' ), CLIENTHARBOR_VERSION );
	}
}
add_action( 'admin_enqueue_scripts', 'clientharbor_toolbar_assets' );
add_action( 'wp_enqueue_scripts', 'clientharbor_toolbar_assets' );
