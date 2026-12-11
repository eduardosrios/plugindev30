<?php
/**
 * Optional approved SMTP transport with explicit setup and test operations.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Supplies disabled SendGrid SMTP configuration without credentials.
 *
 * @since 1.0.0
 * @return array Complete nonsecret transport defaults.
 */
function clientharbor_smtp_defaults() {
	return array(
		'enabled'        => false,
		'host'           => 'smtp.sendgrid.net',
		'port'           => 587,
		'encryption'     => 'tls',
		'authentication' => true,
		'username'       => 'apikey',
	);
}

/**
 * Validates only the selected provider's secure SMTP contract.
 *
 * @since 1.0.0
 * @param array $incoming Unslashed nonsecret configuration.
 * @param array $existing Complete current configuration.
 * @return array|WP_Error Validated transport or an error.
 */
function clientharbor_smtp_validate( $incoming, $existing ) {
	$result = clientharbor_mail_validate_fields(
		$incoming,
		$existing,
		array(
			'enabled'        => 'bool',
			'host'           => array( 'smtp.sendgrid.net' ),
			'port'           => array(
				'min' => 1,
				'max' => 65535,
			),
			'encryption'     => array( 'tls', 'ssl' ),
			'authentication' => 'bool',
			'username'       => array( 'apikey' ),
		)
	);
	if ( is_wp_error( $result ) ) {
		return $result;
	}
	if ( ! $result['authentication'] || ! in_array( $result['port'], array( 587, 465, 2525 ), true ) || ( 465 === $result['port'] ) !== ( 'ssl' === $result['encryption'] ) ) {
		return new WP_Error( 'clientharbor_smtp_security', __( 'Use authentication and STARTTLS on port 587 or 2525, or implicit TLS on port 465.', 'clientharbor' ) );
	}
	return $result;
}

/**
 * Indicates usable local setup, without claiming external verification.
 *
 * @since 1.0.0
 * @return bool Whether the selected SMTP credential is present.
 */
function clientharbor_smtp_configured() {
	$secret = get_option( 'clientharbor_smtp_secret', '' );
	return is_string( $secret ) && '' !== $secret;
}

/**
 * Guards only affected sends when SMTP has been enabled without setup.
 *
 * @since 1.0.0
 * @param null|bool $pre_result Existing short-circuit result.
 * @param array     $mail Current wp_mail arguments.
 * @return null|bool Original result or a truthful failed handoff.
 */
function clientharbor_smtp_guard( $pre_result, $mail ) {
	if ( null !== $pre_result ) {
		return $pre_result;
	}
	$settings = clientharbor_get_settings( 'smtp' );
	if ( $settings['enabled'] && ! clientharbor_smtp_configured() ) {
		clientharbor_mail_log_store( $mail, 'failed', 'clientharbor_smtp_setup_required' );
		return false;
	}
	return $pre_result;
}

/**
 * Configures WordPress's existing mailer for the selected secure transport.
 *
 * @since 1.0.0
 * @param PHPMailer\PHPMailer\PHPMailer $mailer Current WordPress mailer.
 */
function clientharbor_smtp_configure( $mailer ) {
	$settings = clientharbor_get_settings( 'smtp' );
	if ( ! $settings['enabled'] || ! clientharbor_smtp_configured() ) {
		return;
	}
	$previous = get_object_vars( $mailer );
	$mailer->isSMTP();
	$properties = array(
		'Host'          => $settings['host'],
		'Port'          => $settings['port'],
		'SMTPSecure'    => $settings['encryption'],
		'SMTPAuth'      => true,
		'Username'      => $settings['username'],
		'Password'      => get_option( 'clientharbor_smtp_secret', '' ),
		'SMTPAutoTLS'   => true,
		'SMTPKeepAlive' => false,
		'SMTPDebug'     => 0,
		'Timeout'       => 15,
		'SMTPOptions'   => array(
			'ssl' => array(
				'verify_peer'       => true,
				'verify_peer_name'  => true,
				'allow_self_signed' => false,
			),
		),
	);
	$restore    = array( 'Mailer' => $previous['Mailer'] );
	foreach ( $properties as $property => $value ) {
		if ( array_key_exists( $property, $previous ) ) {
			$restore[ $property ] = $previous[ $property ];
		}
		$mailer->set( $property, $value );
	}
	$frame       = array(
		'mailer'     => $mailer,
		'properties' => $restore,
	);
	$frame_index = isset( $GLOBALS['clientharbor_smtp_frames'] ) ? count( $GLOBALS['clientharbor_smtp_frames'] ) - 1 : -1;
	if ( 0 > $frame_index ) {
		$GLOBALS['clientharbor_smtp_frames'] = array( $frame );
	} else {
		$GLOBALS['clientharbor_smtp_frames'][ $frame_index ] = $frame;
	}
}

/**
 * Saves or clears a secret outside ordinary settings and exportable values.
 *
 * @since 1.0.0
 */
function clientharbor_smtp_secret_save() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot change SMTP credentials.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'clientharbor_smtp_secret' );
	if ( ( isset( $_POST['smtp_secret'] ) && ! is_string( $_POST['smtp_secret'] ) ) || ( isset( $_POST['clear_secret'] ) && ( ! is_string( $_POST['clear_secret'] ) || ! in_array( wp_unslash( $_POST['clear_secret'] ), array( '0', '1' ), true ) ) ) ) {
		wp_die( esc_html__( 'The SMTP credential request has invalid fields.', 'clientharbor' ), '', array( 'response' => 400 ) );
	}
	$clear  = isset( $_POST['clear_secret'] ) && '1' === $_POST['clear_secret'];
	$secret = isset( $_POST['smtp_secret'] ) && is_string( $_POST['smtp_secret'] ) ? sanitize_text_field( wp_unslash( $_POST['smtp_secret'] ) ) : '';
	if ( isset( $_POST['smtp_secret'] ) && is_string( $_POST['smtp_secret'] ) && ! hash_equals( $secret, wp_unslash( $_POST['smtp_secret'] ) ) ) {
		wp_die( esc_html__( 'The SMTP credential must not contain whitespace or markup.', 'clientharbor' ), '', array( 'response' => 400 ) );
	}
	if ( $clear ) {
		delete_option( 'clientharbor_smtp_secret' );
	} elseif ( '' !== $secret ) {
		if ( 4096 < strlen( $secret ) || preg_match( '/[\x00-\x20\x7f]/', $secret ) ) {
			wp_die( esc_html__( 'The SMTP credential contains unsupported whitespace or characters.', 'clientharbor' ), '', array( 'response' => 400 ) );
		}
		update_option( 'clientharbor_smtp_secret', $secret, false );
	}
	update_option( 'clientharbor_smtp_status', 'unverified', false );
	wp_safe_redirect( clientharbor_admin_url( 'experience' ) . '#clientharbor-smtp' );
	exit;
}

/**
 * Sends an explicit manager-requested test without implying inbox receipt.
 *
 * @since 1.0.0
 */
function clientharbor_smtp_test() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot send SMTP tests.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'clientharbor_smtp_test' );
	if ( ! isset( $_POST['test_recipient'] ) || ! is_string( $_POST['test_recipient'] ) || false === filter_var( wp_unslash( $_POST['test_recipient'] ), FILTER_VALIDATE_EMAIL ) ) {
		wp_die( esc_html__( 'Enter an email address without line breaks.', 'clientharbor' ), '', array( 'response' => 400 ) );
	}
	$recipient = isset( $_POST['test_recipient'] ) && is_string( $_POST['test_recipient'] ) ? sanitize_text_field( wp_unslash( $_POST['test_recipient'] ) ) : '';
	$settings  = clientharbor_get_settings( 'smtp' );
	if ( ! is_email( $recipient ) || preg_match( '/[\r\n]/', $recipient ) || ! $settings['enabled'] || ! clientharbor_smtp_configured() ) {
		wp_die( esc_html__( 'Enable SMTP, configure its credential and enter a valid test recipient.', 'clientharbor' ), '', array( 'response' => 400 ) );
	}
	$accepted = wp_mail( sanitize_email( $recipient ), __( 'ClientHarbor SMTP test', 'clientharbor' ), __( 'This test was requested in ClientHarbor settings. A successful handoff does not confirm delivery to the recipient inbox.', 'clientharbor' ) );
	update_option( 'clientharbor_smtp_status', $accepted ? 'accepted' : 'failed', false );
	wp_safe_redirect( clientharbor_admin_url( 'experience' ) . '#clientharbor-smtp' );
	exit;
}

/**
 * Warns authorized dashboard managers when selected SMTP needs setup.
 *
 * @since 1.0.0
 */
function clientharbor_smtp_dashboard_notice() {
	$screen   = get_current_screen();
	$settings = clientharbor_get_settings( 'smtp' );
	if ( ! clientharbor_can_manage() || ! $screen || 'dashboard' !== $screen->base || ! $settings['enabled'] ) {
		return;
	}
	$status = get_option( 'clientharbor_smtp_status', 'unverified' );
	if ( clientharbor_smtp_configured() && 'accepted' === $status ) {
		return;
	}
	echo '<div class="notice notice-warning is-dismissible"><p>';
	esc_html_e( 'ClientHarbor needs verified SendGrid SMTP setup for its selected mail transport. Live sending and inbox delivery require configuration and manual review.', 'clientharbor' );
	echo ' <a href="' . esc_url( clientharbor_admin_url( 'experience' ) . '#clientharbor-smtp' ) . '">' . esc_html__( 'Review email settings', 'clientharbor' ) . '</a></p></div>';
}

/**
 * Invalidates only verification state after nonsecret transport settings change.
 *
 * @since 1.0.0
 * @param array $old Previous complete transport settings.
 * @param array $new_settings New complete transport settings.
 */
function clientharbor_smtp_settings_changed( $old, $new_settings ) {
	if ( $old !== $new_settings ) {
		update_option( 'clientharbor_smtp_status', 'unverified', false );
	}
}

add_action( 'update_option_clientharbor_smtp', 'clientharbor_smtp_settings_changed', 10, 2 );

/**
 * Opens a small per-send transport frame, including sends that do not use SMTP.
 *
 * @since 1.0.0
 * @param array $mail Current wp_mail arguments.
 * @return array Unchanged mail arguments.
 */
function clientharbor_smtp_begin_send( $mail ) {
	if ( ! isset( $GLOBALS['clientharbor_smtp_frames'] ) || ! is_array( $GLOBALS['clientharbor_smtp_frames'] ) ) {
		$GLOBALS['clientharbor_smtp_frames'] = array();
	}
	$GLOBALS['clientharbor_smtp_frames'][] = array(
		'mailer'     => null,
		'properties' => array(),
	);
	return $mail;
}

/**
 * Closes an unused frame when another mail filter short-circuits sending.
 *
 * @since 1.0.0
 * @param null|bool $pre_result Current short-circuit result.
 * @return null|bool Unchanged result.
 */
function clientharbor_smtp_end_short_circuit( $pre_result ) {
	if ( null !== $pre_result ) {
		clientharbor_smtp_restore();
	}
	return $pre_result;
}

/**
 * Restores exactly this send's changed transport fields, including nested sends.
 *
 * @since 1.0.0
 */
function clientharbor_smtp_restore() {
	if ( ! isset( $GLOBALS['clientharbor_smtp_frames'] ) || ! is_array( $GLOBALS['clientharbor_smtp_frames'] ) || ! $GLOBALS['clientharbor_smtp_frames'] ) {
		return;
	}
	$snapshot = array_pop( $GLOBALS['clientharbor_smtp_frames'] );
	if ( ! $GLOBALS['clientharbor_smtp_frames'] ) {
		unset( $GLOBALS['clientharbor_smtp_frames'] );
	}
	if ( ! is_object( $snapshot['mailer'] ) || ! $snapshot['properties'] ) {
		return;
	}
	$mailer = $snapshot['mailer'];
	$mailer->smtpClose();
	foreach ( $snapshot['properties'] as $property => $value ) {
		$mailer->set( $property, $value );
	}
}

add_action( 'wp_mail_succeeded', 'clientharbor_smtp_restore', 99 );
add_action( 'wp_mail_failed', 'clientharbor_smtp_restore', 99 );
clientharbor_register_settings_module( 'smtp', clientharbor_smtp_defaults(), 'clientharbor_smtp_validate' );
add_filter( 'wp_mail', 'clientharbor_smtp_begin_send', PHP_INT_MAX );
add_filter( 'pre_wp_mail', 'clientharbor_smtp_guard', 10, 2 );
add_filter( 'pre_wp_mail', 'clientharbor_smtp_end_short_circuit', PHP_INT_MAX );
add_action( 'phpmailer_init', 'clientharbor_smtp_configure', 10 );
add_action( 'admin_post_clientharbor_smtp_secret', 'clientharbor_smtp_secret_save' );
add_action( 'admin_post_clientharbor_smtp_test', 'clientharbor_smtp_test' );
add_action( 'admin_notices', 'clientharbor_smtp_dashboard_notice' );
