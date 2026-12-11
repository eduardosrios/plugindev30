<?php
/**
 * Private, optional and bounded outbound mail history.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Supplies privacy-preserving mail history defaults.
 *
 * @since 1.0.0
 * @return array Complete mail history settings.
 */
function clientharbor_mail_log_defaults() {
	return array(
		'enabled'        => false,
		'record_limit'   => 200,
		'retention_days' => 30,
		'include_body'   => false,
	);
}

/**
 * Validates bounded history/privacy choices.
 *
 * @since 1.0.0
 * @param array $incoming Unslashed submitted fields.
 * @param array $existing Complete stored fields.
 * @return array|WP_Error Complete validated settings.
 */
function clientharbor_mail_log_validate( $incoming, $existing ) {
	return clientharbor_mail_validate_fields(
		$incoming,
		$existing,
		array(
			'enabled'        => 'bool',
			'record_limit'   => array(
				'min' => 10,
				'max' => 1000,
			),
			'retention_days' => array(
				'min' => 1,
				'max' => 365,
			),
			'include_body'   => 'bool',
		)
	);
}

/**
 * Registers a nonpublic history type with manager-only capabilities.
 *
 * @since 1.0.0
 */
function clientharbor_mail_log_register() {
	register_post_type(
		'clientharbor_mail',
		array(
			'label'               => __( 'ClientHarbor mail history', 'clientharbor' ),
			'public'              => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => false,
			'show_in_rest'        => false,
			'rewrite'             => false,
			'query_var'           => false,
			'supports'            => array(),
			'map_meta_cap'        => false,
			'capabilities'        => array(
				'edit_post'              => 'manage_options',
				'read_post'              => 'manage_options',
				'delete_post'            => 'manage_options',
				'edit_posts'             => 'manage_options',
				'edit_others_posts'      => 'manage_options',
				'publish_posts'          => 'manage_options',
				'read_private_posts'     => 'manage_options',
				'delete_posts'           => 'manage_options',
				'delete_private_posts'   => 'manage_options',
				'delete_published_posts' => 'manage_options',
				'delete_others_posts'    => 'manage_options',
				'edit_private_posts'     => 'manage_options',
				'edit_published_posts'   => 'manage_options',
				'create_posts'           => 'manage_options',
			),
		)
	);
}

/**
 * Removes the protected SMTP value from optional message data.
 *
 * @since 1.0.0
 * @param string $text Candidate stored/displayed message value.
 * @return string Bounded text without the protected SMTP credential.
 */
function clientharbor_mail_log_redact( $text ) {
	$secret = get_option( 'clientharbor_smtp_secret', '' );
	if ( is_string( $secret ) && '' !== $secret ) {
		$text = str_replace( $secret, '[redacted]', $text );
	}
	return mb_substr( sanitize_textarea_field( $text ), 0, 10000 );
}

/**
 * Stores a real mail outcome without SMTP headers or provider errors.
 *
 * @since 1.0.0
 * @param array  $mail WordPress mail arguments.
 * @param string $status Accepted or failed transport state.
 * @param string $code Optional. Safe machine error code. Default empty.
 */
function clientharbor_mail_log_store( $mail, $status, $code = '' ) {
	$settings = clientharbor_get_settings( 'mail_log' );
	if ( ! $settings['enabled'] || ! is_array( $mail ) ) {
		return;
	}
	$to         = isset( $mail['to'] ) ? $mail['to'] : array();
	$to         = is_array( $to ) ? $to : explode( ',', is_string( $to ) ? $to : '' );
	$recipients = array();
	foreach ( array_slice( $to, 0, 50 ) as $recipient ) {
		if ( is_string( $recipient ) ) {
			$recipients[] = mb_substr( clientharbor_mail_log_redact( $recipient ), 0, 512 );
		}
	}
	$subject = isset( $mail['subject'] ) && is_string( $mail['subject'] ) ? clientharbor_mail_log_redact( $mail['subject'] ) : '';
	$body    = '';
	if ( $settings['include_body'] && isset( $mail['message'] ) && is_string( $mail['message'] ) ) {
		$body = clientharbor_mail_log_redact( wp_strip_all_tags( $mail['message'] ) );
	}
	$id = wp_insert_post(
		array(
			'post_type'    => 'clientharbor_mail',
			'post_status'  => 'private',
			'post_title'   => wp_slash( mb_substr( $subject, 0, 200 ) ),
			'post_content' => wp_slash( $body ),
		),
		true
	);
	if ( is_wp_error( $id ) ) {
		return;
	}
	update_post_meta( $id, '_clientharbor_mail_status', $status );
	update_post_meta( $id, '_clientharbor_mail_recipients', $recipients );
	update_post_meta( $id, '_clientharbor_mail_code', mb_substr( sanitize_key( $code ), 0, 80 ) );
	clientharbor_mail_log_prune();
}

/**
 * Records transport acceptance, not recipient inbox delivery.
 *
 * @since 1.0.0
 * @param array $mail Successful WordPress mail arguments.
 */
function clientharbor_mail_log_success( $mail ) {
	clientharbor_mail_log_store( $mail, 'accepted' );
}

/**
 * Records a failed transport without storing its potentially secret error text.
 *
 * @since 1.0.0
 * @param WP_Error $error WordPress mail failure.
 */
function clientharbor_mail_log_failure( $error ) {
	$mail = $error->get_error_data();
	clientharbor_mail_log_store( is_array( $mail ) ? $mail : array(), 'failed', $error->get_error_code() );
}

/**
 * Lazily enforces configured age and count without a background scheduler.
 *
 * @since 1.0.0
 */
function clientharbor_mail_log_prune() {
	$settings = clientharbor_get_settings( 'mail_log' );
	foreach ( array( 'age', 'count' ) as $mode ) {
		for ( $batch = 0; $batch < 21; ++$batch ) {
			$args = array(
				'post_type'   => 'clientharbor_mail',
				'post_status' => 'private',
				'numberposts' => 50,
				'fields'      => 'ids',
				'orderby'     => array(
					'date' => 'DESC',
					'ID'   => 'DESC',
				),
			);
			if ( 'age' === $mode ) {
				$args['date_query'] = array(
					array(
						'before' => gmdate( 'Y-m-d H:i:s', time() - $settings['retention_days'] * DAY_IN_SECONDS ),
						'column' => 'post_date_gmt',
					),
				);
			} else {
				$args['offset'] = $settings['record_limit'];
			}
			$ids = get_posts( $args );
			foreach ( $ids as $id ) {
				wp_delete_post( $id, true );
			}
			if ( count( $ids ) < 50 ) {
				break;
			}
		}
	}
}

/**
 * Returns authorized history matching the selected status and subject filter.
 *
 * @since 1.0.0
 * @param string $status Optional. Accepted, failed or empty. Default empty.
 * @param string $search Optional. Subject/body search. Default empty.
 * @return array Private WP_Post records, or an empty array without management.
 */
function clientharbor_mail_log_entries( $status = '', $search = '' ) {
	if ( ! clientharbor_can_manage() ) {
		return array();
	}
	clientharbor_mail_log_prune();
	$result = array();
	for ( $offset = 0; $offset < 1000; $offset += 50 ) {
		$entries = get_posts(
			array(
				'post_type'   => 'clientharbor_mail',
				'post_status' => 'private',
				'numberposts' => 50,
				'offset'      => $offset,
				'orderby'     => array(
					'date' => 'DESC',
					'ID'   => 'DESC',
				),
				's'           => $search,
			)
		);
		foreach ( $entries as $entry ) {
			if ( ! in_array( $status, array( 'accepted', 'failed' ), true ) || get_post_meta( $entry->ID, '_clientharbor_mail_status', true ) === $status ) {
				$result[] = $entry;
			}
		}
		if ( count( $entries ) < 50 ) {
			break;
		}
	}
	return $result;
}

/**
 * Validates selected owned log identities for destructive/export operations.
 *
 * @since 1.0.0
 * @param array $raw Unslashed candidate record IDs.
 * @return array|WP_Error Verified private IDs or a useful selection error.
 */
function clientharbor_mail_log_selected( $raw ) {
	$error = new WP_Error( 'clientharbor_mail_log_selection', __( 'Select valid ClientHarbor mail records before exporting or deleting.', 'clientharbor' ) );
	if ( ! is_array( $raw ) || ! $raw || 1000 < count( $raw ) ) {
		return $error;
	}
	$ids = array();
	foreach ( $raw as $value ) {
		if ( ! is_string( $value ) || ! preg_match( '/^[1-9]\d*$/D', $value ) ) {
			return $error;
		}
		$post = get_post( (int) $value );
		if ( ! $post || 'clientharbor_mail' !== $post->post_type || 'private' !== $post->post_status ) {
			return $error;
		}
		$ids[] = $post->ID;
	}
	return array_values( array_unique( $ids ) );
}

/**
 * Protects a CSV text cell from spreadsheet formulas.
 *
 * @since 1.0.0
 * @param string $value Raw textual CSV cell.
 * @return string Safe textual CSV value.
 */
function clientharbor_mail_csv_cell( $value ) {
	return preg_match( '/^[\s\x{FEFF}]*[=+@\-\t\r]/u', $value ) ? "'" . $value : $value;
}

/**
 * Exports or deletes explicitly selected private history with authorization.
 *
 * @since 1.0.0
 */
function clientharbor_mail_log_action() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot manage mail history.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'clientharbor_mail_log_action' );
	$operation = isset( $_POST['operation'] ) && is_string( $_POST['operation'] ) ? sanitize_key( wp_unslash( $_POST['operation'] ) ) : '';
	$raw_ids   = isset( $_POST['log_ids'] ) && is_array( $_POST['log_ids'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['log_ids'] ) ) : array();
	if ( ! in_array( $operation, array( 'export', 'delete', 'clear' ), true ) ) {
		wp_die( esc_html__( 'Choose a supported mail history operation.', 'clientharbor' ), '', array( 'response' => 400 ) );
	}
	$ids = 'clear' === $operation ? array() : clientharbor_mail_log_selected( $raw_ids );
	if ( is_wp_error( $ids ) ) {
		wp_die( esc_html( $ids->get_error_message() ), '', array( 'response' => 400 ) );
	}
	if ( 'clear' === $operation ) {
		if ( ! isset( $_POST['confirm_clear'] ) || '1' !== $_POST['confirm_clear'] ) {
			wp_die( esc_html__( 'Confirm that you want to clear only ClientHarbor mail history.', 'clientharbor' ), '', array( 'response' => 400 ) );
		}
		$ids = wp_list_pluck( clientharbor_mail_log_entries(), 'ID' );
	}
	if ( 'export' === $operation ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=UTF-8' );
		header( 'Content-Disposition: attachment; filename="clientharbor-mail-history.csv"' );
		$output = new SplFileObject( 'php://output', 'w' );
		$output->fputcsv( array( __( 'Date UTC', 'clientharbor' ), __( 'Recipient', 'clientharbor' ), __( 'Subject', 'clientharbor' ), __( 'Transport status', 'clientharbor' ), __( 'Error code', 'clientharbor' ), __( 'Message detail', 'clientharbor' ) ), ',', '"', '\\' );
		foreach ( $ids as $id ) {
			$post = get_post( $id );
			if ( ! $post ) {
				continue;
			}
			$recipients = get_post_meta( $id, '_clientharbor_mail_recipients', true );
			$cells      = array( $post->post_date_gmt, is_array( $recipients ) ? implode( ', ', $recipients ) : '', $post->post_title, get_post_meta( $id, '_clientharbor_mail_status', true ), get_post_meta( $id, '_clientharbor_mail_code', true ), $post->post_content );
			$output->fputcsv( array_map( 'clientharbor_mail_csv_cell', $cells ), ',', '"', '\\' );
		}
		exit;
	}
	if ( in_array( $operation, array( 'delete', 'clear' ), true ) ) {
		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}
	}
	wp_safe_redirect( clientharbor_admin_url( 'experience' ) . '#clientharbor-mail-history' );
	exit;
}

clientharbor_register_settings_module( 'mail_log', clientharbor_mail_log_defaults(), 'clientharbor_mail_log_validate' );
add_action( 'init', 'clientharbor_mail_log_register' );
add_action( 'wp_mail_succeeded', 'clientharbor_mail_log_success' );
add_action( 'wp_mail_failed', 'clientharbor_mail_log_failure' );
add_action( 'admin_post_clientharbor_mail_log_action', 'clientharbor_mail_log_action' );
