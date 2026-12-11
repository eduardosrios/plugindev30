<?php
/**
 * Safe reusable email wrapper, preview and plain-text alternative.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Returns the original bounded email layout.
 *
 * @since 1.0.0
 * @return string Email-safe markup containing the message token once.
 */
function clientharbor_email_default_template() {
	return '<table role="presentation" style="width:100%;background-color:#f5f6f8"><tr><td style="padding:24px"><table role="presentation" style="width:100%;max-width:640px;margin:auto;background-color:#ffffff"><tr><td style="padding:24px;background-color:#1047dc;color:#ffffff"><h1 style="margin:0;font-size:22px">{{site_name}}</h1></td></tr><tr><td style="padding:24px;color:#1d2327;font-family:Arial,sans-serif;line-height:1.6">{{message}}</td></tr><tr><td style="padding:16px 24px;color:#50575e;font-size:13px">{{site_url}}<br>{{date}}</td></tr></table></td></tr></table>';
}

/**
 * Supplies disabled-by-default email appearance.
 *
 * @since 1.0.0
 * @return array Complete wrapper defaults.
 */
function clientharbor_email_defaults() {
	return array(
		'enabled'  => false,
		'template' => clientharbor_email_default_template(),
	);
}

/**
 * Sanitizes the specific table-based email HTML vocabulary.
 *
 * @since 1.0.0
 * @param string $html Authored email markup.
 * @return string Email markup without executable elements or attributes.
 */
function clientharbor_email_sanitize_html( $html ) {
	$allowed = wp_kses_allowed_html( 'post' );
	foreach ( array( 'table', 'thead', 'tbody', 'tfoot', 'tr', 'td', 'th' ) as $tag ) {
		$allowed[ $tag ] = array(
			'style'       => true,
			'class'       => true,
			'width'       => true,
			'height'      => true,
			'align'       => true,
			'valign'      => true,
			'role'        => true,
			'colspan'     => true,
			'rowspan'     => true,
			'cellpadding' => true,
			'cellspacing' => true,
			'border'      => true,
		);
	}
	unset( $allowed['form'], $allowed['input'], $allowed['iframe'], $allowed['script'], $allowed['style'] );
	return wp_kses( $html, $allowed );
}

/**
 * Validates complete wrapper settings and its required token.
 *
 * @since 1.0.0
 * @param array $incoming Unslashed submitted fields.
 * @param array $existing Complete current settings.
 * @return array|WP_Error Validated wrapper settings or an error.
 */
function clientharbor_email_validate( $incoming, $existing ) {
	$template = null;
	if ( array_key_exists( 'template', $incoming ) ) {
		if ( ! is_string( $incoming['template'] ) || 65536 < strlen( $incoming['template'] ) ) {
			return new WP_Error( 'clientharbor_email_markup_size', __( 'The email markup must be text within 64 KB.', 'clientharbor' ) );
		}
		$template = clientharbor_email_sanitize_html( $incoming['template'] );
		if ( 1 !== substr_count( $template, '{{message}}' ) || 1 !== substr_count( wp_strip_all_tags( $template ), '{{message}}' ) || preg_match( '/<[^>]*\{\{message\}\}/s', $template ) ) {
			return new WP_Error( 'clientharbor_email_message_token', __( 'Include the {{message}} token exactly once in the email body.', 'clientharbor' ) );
		}
		unset( $incoming['template'] );
	}
	$result = clientharbor_mail_validate_fields( $incoming, $existing, array( 'enabled' => 'bool' ) );
	if ( ! is_wp_error( $result ) && null !== $template ) {
		$result['template'] = $template;
	}
	return $result;
}

/**
 * Builds a wrapper with escaped site/date tokens and a prepared message body.
 *
 * @since 1.0.0
 * @param string $template Validated email template.
 * @param string $message Prepared HTML message, not template instructions.
 * @return string Complete wrapped body.
 */
function clientharbor_email_build( $template, $message ) {
	return '<!-- clientharbor-email -->' . strtr(
		$template,
		array(
			'{{message}}'   => $message,
			'{{site_name}}' => esc_html( get_bloginfo( 'name' ) ),
			'{{site_url}}'  => esc_html( home_url( '/' ) ),
			'{{date}}'      => esc_html( wp_date( get_option( 'date_format' ) ) ),
		)
	);
}

/**
 * Wraps selected mail without changing intentional plain/multipart messages.
 *
 * @since 1.0.0
 * @param array $mail Original wp_mail arguments.
 * @return array Mail arguments preserving recipients and attachments.
 */
function clientharbor_email_wrap_mail( $mail ) {
	$GLOBALS['clientharbor_mail_plain_body'] = '';
	$settings                                = clientharbor_get_settings( 'email_wrapper' );
	if ( ! $settings['enabled'] || ! isset( $mail['message'] ) || ! is_string( $mail['message'] ) || str_contains( $mail['message'], '<!-- clientharbor-email -->' ) ) {
		return $mail;
	}
	$headers = isset( $mail['headers'] ) ? $mail['headers'] : array();
	if ( is_string( $headers ) ) {
		$headers = preg_split( '/\r?\n/', $headers );
	}
	if ( ! is_array( $headers ) ) {
		return $mail;
	}
	$html = false;
	foreach ( $headers as $header ) {
		if ( is_string( $header ) && preg_match( '/^Content-Type\s*:\s*([^;]+)/i', $header, $anchor_match ) ) {
			if ( 'text/html' !== strtolower( trim( $anchor_match[1] ) ) ) {
				return $mail;
			}
			$html = true;
		}
	}
	$original        = $mail['message'];
	$body            = $html ? $original : nl2br( esc_html( $original ) );
	$mail['message'] = clientharbor_email_build( $settings['template'], $body );
	if ( ! $html ) {
		$headers[] = 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' );
	}
	$mail['headers']                         = $headers;
	$plain_source                            = preg_replace_callback( '/<a\b[^>]*>.*?<\/a>/is', 'clientharbor_email_plain_link', $original );
	$plain_source                            = is_string( $plain_source ) ? $plain_source : $original;
	$GLOBALS['clientharbor_mail_plain_body'] = $html ? html_entity_decode( wp_strip_all_tags( str_replace( array( '<br>', '<br/>', '<br />', '</p>', '</div>' ), "\n", $plain_source ) ), ENT_QUOTES, get_bloginfo( 'charset' ) ) : $original;
	return $mail;
}

/**
 * Adds a plain alternative only for this wrapper and preserves existing data.
 *
 * @since 1.0.0
 * @param PHPMailer\PHPMailer\PHPMailer $mailer WordPress's current mailer.
 */
function clientharbor_email_plain_alternative( $mailer ) {
	$plain      = isset( $GLOBALS['clientharbor_mail_plain_body'] ) ? $GLOBALS['clientharbor_mail_plain_body'] : '';
	$properties = get_object_vars( $mailer );
	if ( '' !== $plain && isset( $properties['AltBody'], $properties['Body'] ) && '' === $properties['AltBody'] && str_contains( $properties['Body'], '<!-- clientharbor-email -->' ) ) {
		$mailer->set( 'AltBody', $plain );
	}
	$GLOBALS['clientharbor_mail_plain_body'] = '';
}

/**
 * Displays an inert authorized preview of unsaved email markup.
 *
 * @since 1.0.0
 */
function clientharbor_email_preview() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot preview email templates.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'clientharbor_email_preview' );
	$template = isset( $_POST['template'] ) && is_string( $_POST['template'] ) ? wp_kses_post( wp_unslash( $_POST['template'] ) ) : '';
	$result   = clientharbor_email_validate( array( 'template' => $template ), clientharbor_get_settings( 'email_wrapper' ) );
	if ( is_wp_error( $result ) ) {
		wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400 ) );
	}
	nocache_headers();
	header( "Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src 'self' data:; base-uri 'none'; form-action 'none'; frame-ancestors 'self'; sandbox" );
	header( 'Content-Type: text/html; charset=UTF-8' );
	$html = clientharbor_email_build( $result['template'], '<h2>' . esc_html__( 'Sample client message', 'clientharbor' ) . '</h2><p>' . esc_html__( 'This is a preview of unsaved changes. It does not send an email. Your real message content will appear here.', 'clientharbor' ) . '</p>' );
	echo wp_kses( $html, wp_kses_allowed_html( 'post' ) );
	exit;
}

/**
 * Restores only the owned wrapper default after explicit authorization.
 *
 * @since 1.0.0
 */
function clientharbor_email_reset() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot reset email appearance.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'clientharbor_email_reset' );
	if ( ! isset( $_POST['confirm_reset'] ) || '1' !== $_POST['confirm_reset'] ) {
		wp_die( esc_html__( 'Confirm restoring only the original email layout.', 'clientharbor' ), '', array( 'response' => 400 ) );
	}
	clientharbor_save_settings(
		'email_wrapper',
		array(
			'template' => clientharbor_email_default_template(),
			'enabled'  => false,
		)
	);
	wp_safe_redirect( clientharbor_admin_url( 'experience' ) );
	exit;
}


/**
 * Preserves a message link's destination in the plain-text alternative.
 *
 * @since 1.0.0
 * @param array $anchor_match Matched complete anchor markup.
 * @return string Plain label and its safe destination.
 */
function clientharbor_email_plain_link( $anchor_match ) {
	$processor = new WP_HTML_Tag_Processor( $anchor_match[0] );
	$label     = wp_strip_all_tags( $anchor_match[0] );
	if ( ! $processor->next_tag( 'a' ) ) {
		return $label;
	}
	$url = $processor->get_attribute( 'href' );
	$url = is_string( $url ) ? esc_url_raw( $url ) : '';
	return '' !== $url && $label !== $url ? $label . ' (' . $url . ')' : $label;
}

clientharbor_register_settings_module( 'email_wrapper', clientharbor_email_defaults(), 'clientharbor_email_validate' );
add_filter( 'wp_mail', 'clientharbor_email_wrap_mail', 20 );
add_action( 'phpmailer_init', 'clientharbor_email_plain_alternative', 30 );
add_action( 'admin_post_clientharbor_email_preview', 'clientharbor_email_preview' );
add_action( 'admin_post_clientharbor_email_reset', 'clientharbor_email_reset' );
