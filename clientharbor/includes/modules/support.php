<?php
/**
 * Authorized client support and shared mail-settings helpers.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Validates known settings and preserves fields absent from a partial save.
 *
 * @since 1.0.0
 * @param array $incoming Unslashed submitted fields.
 * @param array $existing Existing complete settings.
 * @param array $rules Field rules keyed by field name.
 * @return array|WP_Error Complete validated settings or an input error.
 */
function clientharbor_mail_validate_fields( $incoming, $existing, $rules ) {
	foreach ( $incoming as $key => $value ) {
		if ( ! isset( $rules[ $key ] ) ) {
			return new WP_Error( 'clientharbor_unknown_mail_field', __( 'An unsupported setting was submitted.', 'clientharbor' ) );
		}
		$rule = $rules[ $key ];
		if ( 'bool' === $rule ) {
			if ( ! in_array( $value, array( true, false, 0, 1, '0', '1' ), true ) ) {
				return new WP_Error( 'clientharbor_invalid_mail_boolean', __( 'Choose an enabled or disabled state.', 'clientharbor' ) );
			}
			$value = in_array( $value, array( true, 1, '1' ), true );
		} elseif ( 'audience' === $rule ) {
			if ( ! is_array( $value ) ) {
				return new WP_Error( 'clientharbor_invalid_mail_audience', __( 'Choose a valid audience.', 'clientharbor' ) );
			}
			$value = clientharbor_mail_parse_audience( $value );
		} elseif ( is_array( $rule ) && isset( $rule['min'], $rule['max'] ) ) {
			if ( ! is_int( $value ) && ( ! is_string( $value ) || ! preg_match( '/^\d+$/D', $value ) ) ) {
				return new WP_Error( 'clientharbor_invalid_mail_number', __( 'Enter a whole number within the displayed range.', 'clientharbor' ) );
			}
			$value = (int) $value;
			if ( $value < $rule['min'] || $value > $rule['max'] ) {
				return new WP_Error( 'clientharbor_mail_number_range', __( 'A number is outside the allowed range.', 'clientharbor' ) );
			}
		} elseif ( is_array( $rule ) ) {
			if ( ! is_string( $value ) || ! in_array( $value, $rule, true ) ) {
				return new WP_Error( 'clientharbor_invalid_mail_choice', __( 'Choose one of the available values.', 'clientharbor' ) );
			}
		} else {
			if ( ! is_string( $value ) || 65536 < strlen( $value ) ) {
				return new WP_Error( 'clientharbor_invalid_mail_text', __( 'Enter text within the supported size.', 'clientharbor' ) );
			}
			if ( 'email' === $rule ) {
				if ( '' !== $value && ( preg_match( '/[\r\n]/', $value ) || ! is_email( $value ) ) ) {
					return new WP_Error( 'clientharbor_invalid_mail_address', __( 'Enter a valid email address.', 'clientharbor' ) );
				}
				$value = sanitize_email( $value );
			} elseif ( 'html' === $rule ) {
				$value = wp_kses_post( $value );
			} elseif ( 'textarea' === $rule ) {
				$value = sanitize_textarea_field( $value );
			} else {
				$value = sanitize_text_field( $value );
			}
		}
		if ( is_wp_error( $value ) ) {
			return $value;
		}
		$existing[ $key ] = $value;
	}
	return $existing;
}

/**
 * Converts browser audience fields to the kernel's strict typed contract.
 *
 * @since 1.0.0
 * @param array $audience Browser or already typed audience.
 * @return array|WP_Error Validated existing role/user audience.
 */
function clientharbor_mail_parse_audience( $audience ) {
	$all = isset( $audience['all'] ) ? $audience['all'] : false;
	if ( ! in_array( $all, array( true, false, 0, 1, '0', '1' ), true ) ) {
		return new WP_Error( 'clientharbor_invalid_help_audience', __( 'Choose a valid audience mode.', 'clientharbor' ) );
	}
	$roles = isset( $audience['roles'] ) ? $audience['roles'] : array();
	$users = isset( $audience['users'] ) ? $audience['users'] : array();
	if ( ! is_array( $roles ) || ! is_array( $users ) ) {
		return new WP_Error( 'clientharbor_invalid_help_people', __( 'Choose existing roles and users.', 'clientharbor' ) );
	}
	$ids = array();
	foreach ( $users as $user ) {
		if ( ! is_int( $user ) && ( ! is_string( $user ) || ! preg_match( '/^[1-9]\d*$/D', $user ) ) ) {
			return new WP_Error( 'clientharbor_invalid_help_user', __( 'Choose an existing user.', 'clientharbor' ) );
		}
		$ids[] = (int) $user;
	}
	return clientharbor_validate_audience(
		array(
			'all'   => in_array( $all, array( true, 1, '1' ), true ),
			'roles' => array_values( $roles ),
			'users' => $ids,
		)
	);
}

/**
 * Authorizes a settings-backed presentation using the shared audience gate.
 *
 * @since 1.0.0
 * @param array $settings Settings containing enabled and audience.
 * @return bool Whether the current account may see the enabled surface.
 */
function clientharbor_mail_can_view( $settings ) {
	return clientharbor_can_view(
		get_current_user_id(),
		array(
			'active'   => isset( $settings['enabled'] ) && true === $settings['enabled'],
			'audience' => isset( $settings['audience'] ) ? $settings['audience'] : array(),
		)
	);
}

/**
 * Supplies support settings without enabling mail on activation.
 *
 * @since 1.0.0
 * @return array Safe complete support defaults.
 */
function clientharbor_support_defaults() {
	return array(
		'enabled'             => false,
		'recipient'           => '',
		'intro'               => '',
		'show_name'           => true,
		'show_email'          => true,
		'show_subject'        => true,
		'name_placeholder'    => '',
		'email_placeholder'   => '',
		'subject_placeholder' => '',
		'message_placeholder' => '',
		'autoreply'           => false,
		'autoreply_subject'   => __( 'We received your message', 'clientharbor' ),
		'autoreply_body'      => __( 'Thank you for contacting us. Your message has been handed to the site mail service. The team will reply separately.', 'clientharbor' ),
		'sender_mode'         => 'off',
		'from_name'           => '',
		'from_email'          => '',
		'reply_to'            => '',
		'force_sender'        => false,
	);
}

/**
 * Validates support fields while preserving unrelated settings.
 *
 * @since 1.0.0
 * @param array $incoming Unslashed fields.
 * @param array $existing Current complete settings.
 * @return array|WP_Error Validated configuration or an error.
 */
function clientharbor_support_validate( $incoming, $existing ) {
	$result = clientharbor_mail_validate_fields(
		$incoming,
		$existing,
		array(
			'enabled'             => 'bool',
			'recipient'           => 'email',
			'intro'               => 'html',
			'show_name'           => 'bool',
			'show_email'          => 'bool',
			'show_subject'        => 'bool',
			'name_placeholder'    => 'text',
			'email_placeholder'   => 'text',
			'subject_placeholder' => 'text',
			'message_placeholder' => 'text',
			'autoreply'           => 'bool',
			'autoreply_subject'   => 'text',
			'autoreply_body'      => 'textarea',
			'sender_mode'         => array( 'off', 'site', 'custom' ),
			'from_name'           => 'text',
			'from_email'          => 'email',
			'reply_to'            => 'email',
			'force_sender'        => 'bool',
		)
	);
	if ( ! is_wp_error( $result ) && 'custom' === $result['sender_mode'] && '' === $result['from_email'] ) {
		return new WP_Error( 'clientharbor_sender_missing', __( 'Custom sender identity needs a valid From address.', 'clientharbor' ) );
	}
	return $result;
}

/**
 * Sets or reads the authorized containing-document identity for a shortcode.
 *
 * @since 1.0.0
 * @param int|null $record_id Optional. New context or null to read. Default null.
 * @return int Previous context when setting, or current context when reading.
 */
function clientharbor_support_context( $record_id = null ) {
	static $context = 0;
	$previous       = $context;
	if ( null !== $record_id && is_int( $record_id ) && 0 <= $record_id ) {
		$context = $record_id;
	}
	return $previous;
}

/**
 * Renders the owned shortcode without accepting authority-changing attributes.
 *
 * @since 1.0.0
 * @param array|string $attributes Shortcode attributes, which must be empty.
 * @return string Authorized support form or a safe unavailable message.
 */
function clientharbor_support_shortcode( $attributes = array() ) {
	if ( ! in_array( $attributes, array( array(), '' ), true ) ) {
		return '';
	}
	$record_id = clientharbor_support_context();
	if ( 0 === $record_id ) {
		$record_id = get_the_ID();
	}
	return clientharbor_support_form( (int) $record_id );
}

/**
 * Repeats record and page-exposure checks before rendering or sending support.
 *
 * @since 1.0.0
 * @param int $record_id Containing owned record ID.
 * @return array|WP_Error Authorized record or a safe availability error.
 */
function clientharbor_support_record( $record_id ) {
	$operation = clientharbor_support_preview() && clientharbor_can_manage() ? 'manage' : 'render';
	$record    = clientharbor_get_record( $record_id, $operation );
	if ( is_wp_error( $record ) ) {
		return $record;
	}
	if ( 'dashboard' === $record['kind'] && function_exists( 'clientharbor_dashboard_enabled' ) && ! clientharbor_dashboard_enabled() ) {
		return new WP_Error( 'clientharbor_support_dashboard_disabled', __( 'Custom dashboards are disabled.', 'clientharbor' ) );
	}
	if ( 'page' === $record['kind'] ) {
		$pages = clientharbor_get_settings( 'pages' );
		if ( ! isset( $pages['enabled'] ) || true !== $pages['enabled'] ) {
			return new WP_Error( 'clientharbor_support_pages_disabled', __( 'Admin pages are disabled.', 'clientharbor' ) );
		}
	}
	return $record;
}

/**
 * Renders a local form only inside an authorized active owned document.
 *
 * @since 1.0.0
 * @param int $record_id Containing owned record ID.
 * @return string Escaped form or safe availability message.
 */
function clientharbor_support_form( $record_id ) {
	$record   = clientharbor_support_record( $record_id );
	$settings = clientharbor_get_settings( 'support' );
	if ( is_wp_error( $record ) || ! $settings['enabled'] ) {
		return '<p>' . esc_html__( 'The support form is unavailable.', 'clientharbor' ) . '</p>';
	}
	if ( clientharbor_support_preview() ) {
		return clientharbor_support_inert_preview( $settings );
	}
	$user     = wp_get_current_user();
	$feedback = get_transient( 'clientharbor_support_result_' . get_current_user_id() );
	if ( false !== $feedback ) {
		delete_transient( 'clientharbor_support_result_' . get_current_user_id() );
	}
	$draft = is_array( $feedback ) && isset( $feedback['fields'] ) && is_array( $feedback['fields'] ) ? $feedback['fields'] : array();
	$draft = array_merge(
		array(
			'name'    => $user->display_name,
			'email'   => $user->user_email,
			'subject' => '',
			'message' => '',
		),
		$draft
	);
	ob_start();
	?>
	<form class="clientharbor-support-form" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
		<?php if ( is_array( $feedback ) && isset( $feedback['message'] ) ) : ?>
			<p role="status"><?php echo esc_html( $feedback['message'] ); ?></p>
		<?php endif; ?>
		<div><?php echo wp_kses_post( clientharbor_help_rich_text( $settings['intro'] ) ); ?></div>
		<input type="hidden" name="action" value="clientharbor_support_send">
		<input type="hidden" name="record_id" value="<?php echo esc_attr( $record_id ); ?>">
		<?php wp_nonce_field( 'clientharbor_support_' . $record_id ); ?>
		<?php if ( $settings['show_name'] ) : ?>
			<p><label><?php esc_html_e( 'Name', 'clientharbor' ); ?><br><input name="clientharbor_name" autocomplete="name" value="<?php echo esc_attr( $draft['name'] ); ?>" placeholder="<?php echo esc_attr( $settings['name_placeholder'] ); ?>" maxlength="160"></label></p>
		<?php endif; ?>
		<?php if ( $settings['show_email'] ) : ?>
			<p><label><?php esc_html_e( 'Email', 'clientharbor' ); ?><br><input type="email" name="clientharbor_email" autocomplete="email" value="<?php echo esc_attr( $draft['email'] ); ?>" placeholder="<?php echo esc_attr( $settings['email_placeholder'] ); ?>" maxlength="254"></label></p>
		<?php endif; ?>
		<?php if ( $settings['show_subject'] ) : ?>
			<p><label><?php esc_html_e( 'Subject', 'clientharbor' ); ?><br><input name="clientharbor_subject" value="<?php echo esc_attr( $draft['subject'] ); ?>" placeholder="<?php echo esc_attr( $settings['subject_placeholder'] ); ?>" maxlength="200"></label></p>
		<?php endif; ?>
		<p><label><?php esc_html_e( 'Message (required)', 'clientharbor' ); ?><br><textarea name="clientharbor_message" required rows="6" maxlength="10000" placeholder="<?php echo esc_attr( $settings['message_placeholder'] ); ?>"><?php echo esc_textarea( $draft['message'] ); ?></textarea></label></p>
		<button type="submit" class="button button-primary"><?php esc_html_e( 'Send message', 'clientharbor' ); ?></button>
	</form>
	<?php
	return (string) ob_get_clean();
}

/**
 * Processes an authenticated, nonce-protected support submission.
 *
 * @since 1.0.0
 */
function clientharbor_support_send() {
	$record_raw = isset( $_POST['record_id'] ) && is_string( $_POST['record_id'] ) ? sanitize_text_field( wp_unslash( $_POST['record_id'] ) ) : '';
	if ( ! preg_match( '/^[1-9]\d*$/D', $record_raw ) ) {
		wp_die( esc_html__( 'The support destination is invalid.', 'clientharbor' ), '', array( 'response' => 400 ) );
	}
	$record_id = (int) $record_raw;
	check_admin_referer( 'clientharbor_support_' . $record_id );
	$record   = clientharbor_support_record( $record_id );
	$settings = clientharbor_get_settings( 'support' );
	if ( is_wp_error( $record ) || ! $settings['enabled'] ) {
		wp_die( esc_html__( 'This support form is not available to your account.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	$fields = array();
	foreach ( array( 'name', 'email', 'subject', 'message' ) as $field ) {
		$key = 'clientharbor_' . $field;
		if ( isset( $_POST[ $key ] ) && ! is_string( $_POST[ $key ] ) ) {
			wp_die( esc_html__( 'The message contains invalid fields.', 'clientharbor' ), '', array( 'response' => 400 ) );
		}
		$fields[ $field ] = isset( $_POST[ $key ] ) ? sanitize_textarea_field( wp_unslash( $_POST[ $key ] ) ) : '';
	}
	$message   = sanitize_textarea_field( $fields['message'] );
	$email     = '' !== $fields['email'] ? sanitize_email( $fields['email'] ) : wp_get_current_user()->user_email;
	$recipient = '' !== $settings['recipient'] ? $settings['recipient'] : get_option( 'admin_email' );
	$throttle  = 'clientharbor_support_throttle_' . get_current_user_id() . '_' . $record_id;
	$valid     = '' !== trim( $message ) && 10000 >= strlen( $message ) && is_email( $recipient );
	$valid     = $valid && ( '' === $fields['email'] || ( is_email( $fields['email'] ) && ! preg_match( '/[\r\n]/', $fields['email'] ) ) );
	$valid     = $valid && 200 >= strlen( $fields['subject'] ) && 160 >= strlen( $fields['name'] );
	$accepted  = false;
	$notice    = __( 'Check the message fields and try again.', 'clientharbor' );
	if ( false !== get_transient( $throttle ) ) {
		$notice = __( 'Please wait a moment before sending another message.', 'clientharbor' );
	} elseif ( $valid ) {
		set_transient( $throttle, true, 30 );
		$subject  = '' !== trim( $fields['subject'] ) ? sanitize_text_field( $fields['subject'] ) : __( 'Client support request', 'clientharbor' );
		$body     = sanitize_text_field( $fields['name'] ) . "\n" . $email . "\n\n" . $message;
		$accepted = wp_mail( $recipient, $subject, $body, array( 'Reply-To: ' . $email ) );
		$notice   = $accepted ? __( 'Your message was accepted by the site mail service. Inbox delivery has not been confirmed.', 'clientharbor' ) : __( 'The mail service could not accept your message. Please try again later.', 'clientharbor' );
		if ( $accepted && $settings['autoreply'] && strtolower( $email ) === strtolower( wp_get_current_user()->user_email ) ) {
			$reply_subject = clientharbor_tokens( $settings['autoreply_subject'], 'text' );
			$reply_body    = clientharbor_tokens( $settings['autoreply_body'], 'text' );
			if ( ! is_wp_error( $reply_subject ) && ! is_wp_error( $reply_body ) ) {
				wp_mail( $email, $reply_subject, $reply_body );
			}
		}
	}
	set_transient(
		'clientharbor_support_result_' . get_current_user_id(),
		array(
			'message' => $notice,
			'fields'  => $accepted ? array() : $fields,
		),
		120
	);
	$return = wp_get_referer();
	wp_safe_redirect( $return ? $return : admin_url() );
	exit;
}

/**
 * Applies selected sender headers without losing explicit per-message identity.
 *
 * @since 1.0.0
 * @param array $mail Original wp_mail arguments.
 * @return array Arguments with only opted-in sender headers changed.
 */
function clientharbor_mail_sender( $mail ) {
	$settings = clientharbor_get_settings( 'support' );
	if ( 'off' === $settings['sender_mode'] ) {
		return $mail;
	}
	$headers = isset( $mail['headers'] ) ? $mail['headers'] : array();
	if ( is_string( $headers ) ) {
		$headers = preg_split( '/\r?\n/', $headers );
	}
	if ( ! is_array( $headers ) ) {
		return $mail;
	}
	$found_from  = false;
	$found_reply = false;
	foreach ( $headers as $index => $header ) {
		if ( ! is_string( $header ) ) {
			continue;
		}
		if ( preg_match( '/^From\s*:/i', $header ) ) {
			$found_from = true;
			if ( $settings['force_sender'] ) {
				unset( $headers[ $index ] );
				$found_from = false;
			}
		}
		$found_reply = $found_reply || (bool) preg_match( '/^Reply-To\s*:/i', $header );
	}
	$address = 'custom' === $settings['sender_mode'] ? $settings['from_email'] : get_option( 'admin_email' );
	$name    = 'custom' === $settings['sender_mode'] && '' !== $settings['from_name'] ? $settings['from_name'] : get_bloginfo( 'name' );
	if ( ! $found_from && is_email( $address ) ) {
		$headers[] = 'From: "' . str_replace( array( '"', "\r", "\n" ), '', $name ) . '" <' . $address . '>';
	}
	if ( ! $found_reply && '' !== $settings['reply_to'] && is_email( $settings['reply_to'] ) ) {
		$headers[] = 'Reply-To: ' . $settings['reply_to'];
	}
	$mail['headers'] = array_values( $headers );
	return $mail;
}

/**
 * Builds a non-form preview without a nonce, action or live submission controls.
 *
 * @since 1.0.0
 * @param array $settings Complete support settings.
 * @return string Inert labeled support preview.
 */
function clientharbor_support_inert_preview( $settings ) {
	ob_start();
	?>
<div class="clientharbor-support-form clientharbor-support-preview" role="group" aria-label="<?php esc_attr_e( 'Support form preview', 'clientharbor' ); ?>">
	<p><strong><?php esc_html_e( 'Preview only — no message will be sent.', 'clientharbor' ); ?></strong></p>
	<div><?php echo wp_kses_post( clientharbor_help_rich_text( $settings['intro'] ) ); ?></div>
	<fieldset disabled>
		<legend><?php esc_html_e( 'Sample support fields', 'clientharbor' ); ?></legend>
		<?php
		if ( $settings['show_name'] ) :
			?>
			<p><label><?php esc_html_e( 'Name', 'clientharbor' ); ?><br><input disabled placeholder="<?php echo esc_attr( $settings['name_placeholder'] ); ?>"></label></p><?php endif; ?>
		<?php
		if ( $settings['show_email'] ) :
			?>
			<p><label><?php esc_html_e( 'Email', 'clientharbor' ); ?><br><input type="email" disabled placeholder="<?php echo esc_attr( $settings['email_placeholder'] ); ?>"></label></p><?php endif; ?>
		<?php
		if ( $settings['show_subject'] ) :
			?>
			<p><label><?php esc_html_e( 'Subject', 'clientharbor' ); ?><br><input disabled placeholder="<?php echo esc_attr( $settings['subject_placeholder'] ); ?>"></label></p><?php endif; ?>
		<p><label><?php esc_html_e( 'Message (required)', 'clientharbor' ); ?><br><textarea disabled rows="6" placeholder="<?php echo esc_attr( $settings['message_placeholder'] ); ?>"></textarea></label></p>
	</fieldset>
</div>
	<?php
	return (string) ob_get_clean();
}


/**
 * Loads and renders this module's Client Experience view.
 *
 * @since 1.0.0
 */
function clientharbor_experience_mail_view() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}

	require_once CLIENTHARBOR_PATH . 'admin/views/experience.php';
	clientharbor_experience_render();
}

/**
 * Sets or reads inert support-form preview state.
 *
 * @since 1.0.0
 * @param bool|null $enabled Optional. New preview state or null to read. Default null.
 * @return bool Previous state when setting, or current state when reading.
 */
function clientharbor_support_preview( $enabled = null ) {
	static $preview = false;
	$previous       = $preview;
	if ( is_bool( $enabled ) ) {
		$preview = $enabled;
	}
	return $previous;
}

/**
 * Loads scoped settings and support-form assets on relevant admin surfaces.
 *
 * @since 1.0.0
 */
function clientharbor_mail_admin_assets() {
	$screen = get_current_screen();
	if ( ! $screen ) {
		return;
	}
	$own     = str_contains( $screen->id, 'clientharbor-experience' ) || str_contains( $screen->id, 'clientharbor-advanced' );
	$support = clientharbor_get_settings( 'support' );
	if ( ! $own && ( ! $support['enabled'] || ( 'dashboard' !== $screen->base && ! str_contains( $screen->id, 'clientharbor' ) ) ) ) {
		return;
	}
	wp_enqueue_style( 'clientharbor-mail', CLIENTHARBOR_URL . 'assets/mail/experience.css', array(), CLIENTHARBOR_VERSION );
	if ( $own && clientharbor_can_manage() ) {
		$config = clientharbor_asset_data(
			'mail',
			array(
				'limit'   => __( 'Use no more than twenty entries in a group.', 'clientharbor' ),
				'added'   => __( 'Entry added. Save Changes to keep it.', 'clientharbor' ),
				'removed' => __( 'Entry removed. Save Changes to keep it.', 'clientharbor' ),
				'moved'   => __( 'Entry moved. Save Changes to keep the order.', 'clientharbor' ),
			)
		);
		if ( is_wp_error( $config ) ) {
			return;
		}
		wp_enqueue_script( 'clientharbor-mail', CLIENTHARBOR_URL . 'assets/mail/experience.js', array( 'clientharbor-config' ), CLIENTHARBOR_VERSION, true );
	}
}

require_once CLIENTHARBOR_PATH . 'admin/views/experience.php';
add_action( 'admin_enqueue_scripts', 'clientharbor_mail_admin_assets' );

/**
 * Registers translated support defaults after WordPress initialization.
 *
 * @since 1.0.0
 * @return void
 */
function clientharbor_support_register_settings() {
	clientharbor_register_settings_module( 'support', clientharbor_support_defaults(), 'clientharbor_support_validate' );
}

if ( did_action( 'init' ) ) {
	clientharbor_support_register_settings();
} else {
	add_action( 'init', 'clientharbor_support_register_settings', 0 );
}
add_shortcode( 'clientharbor_support_form', 'clientharbor_support_shortcode' );
add_action( 'admin_post_clientharbor_support_send', 'clientharbor_support_send' );
add_filter( 'wp_mail', 'clientharbor_mail_sender', 10 );
add_action( 'clientharbor_render_experience', 'clientharbor_experience_mail_view' );
