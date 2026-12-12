<?php
/**
 * Optional removal of ClientHarbor-owned data after explicit retention choice.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

/**
 * Removes only owned records, settings, transients and account preferences.
 *
 * The uninstall option is deliberately checked before this routine is called.
 * Original accounts, media and other plugins' or WordPress settings are retained.
 * Native record deletion also removes each owned record's revisions and metadata.
 *
 * @since 1.0.0
 */
function clientharbor_uninstall_owned_data() {
	$record_ids = array();
	$failed     = false;
	do {
		$ids         = get_posts(
			array(
				'post_type'      => array( 'clientharbor_layout', 'clientharbor_mail' ),
				'post_status'    => array( 'publish', 'future', 'draft', 'pending', 'private', 'trash', 'auto-draft', 'inherit' ),
				'posts_per_page' => 50,
				'fields'         => 'ids',
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		);
		$batch_count = count( $ids );
		foreach ( $ids as $id ) {
			$record_ids[] = $id;
			if ( ! wp_delete_post( $id, true ) ) {
				$failed = true;
				break;
			}
		}
	} while ( ! $failed && 50 === $batch_count );

	if ( $failed ) {
		// Retain settings and preferences when an owned record could not be removed.
		return;
	}

	// These are the complete shipped module/storage keys, not a prefix SQL sweep.
	$option_names = array(
		'clientharbor_version',
		'clientharbor_delete_on_uninstall',
		'clientharbor_data',
		'clientharbor_dashboard',
		'clientharbor_dashboard_catalog',
		'clientharbor_pages',
		'clientharbor_branding',
		'clientharbor_login',
		'clientharbor_code',
		'clientharbor_routes',
		'clientharbor_navigation',
		'clientharbor_navigation_catalog',
		'clientharbor_toolbar',
		'clientharbor_productivity',
		'clientharbor_search',
		'clientharbor_text',
		'clientharbor_help',
		'clientharbor_support',
		'clientharbor_email_wrapper',
		'clientharbor_smtp',
		'clientharbor_smtp_secret',
		'clientharbor_smtp_status',
		'clientharbor_mail_log',
	);
	foreach ( $option_names as $option_name ) {
		delete_option( $option_name );
	}

	$offset = 0;
	do {
		$users       = get_users(
			array(
				'number'  => 100,
				'offset'  => $offset,
				'fields'  => 'ID',
				'orderby' => 'ID',
				'order'   => 'ASC',
			)
		);
		$batch_count = count( $users );
		foreach ( $users as $user_id ) {
			foreach ( get_user_meta( $user_id, 'clientharbor_asset_tickets', false ) as $ticket ) {
				if ( is_array( $ticket ) && 2 === count( $ticket ) && isset( $ticket['ticket'], $ticket['expires_at'] ) && is_string( $ticket['ticket'] ) && 1 === preg_match( '/^[a-f0-9]{32}$/D', $ticket['ticket'] ) && is_int( $ticket['expires_at'] ) && 0 < $ticket['expires_at'] ) {
					delete_transient( 'clientharbor_asset_' . $ticket['ticket'] );
					delete_option( '_transient_timeout_clientharbor_asset_' . $ticket['ticket'] );
				}
			}
			foreach ( array( 'clientharbor_feedback_', 'clientharbor_page_feedback_', 'clientharbor_support_result_', 'clientharbor_portability_feedback_' ) as $prefix ) {
				delete_transient( $prefix . $user_id );
			}
			foreach ( $record_ids as $record_id ) {
				delete_transient( 'clientharbor_support_throttle_' . $user_id . '_' . $record_id );
			}
			foreach ( array_keys( get_user_meta( $user_id ) ) as $key ) {
				if ( str_starts_with( $key, 'clientharbor_' ) ) {
					delete_user_meta( $user_id, $key );
				}
			}
		}
		$offset += 100;
	} while ( 100 === $batch_count );
}

$clientharbor_data = get_option( 'clientharbor_data', array() );
if ( is_array( $clientharbor_data ) && isset( $clientharbor_data['delete_on_uninstall'] ) && true === $clientharbor_data['delete_on_uninstall'] ) {
	clientharbor_uninstall_owned_data();
}
