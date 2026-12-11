<?php
/**
 * Client Experience settings and private mail-history view.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads a retained submitted draft when the shared handler provides one.
 *
 * @since 1.0.0
 * @param string $module Registered settings module.
 * @return array Complete saved or retained draft values.
 */
function clientharbor_experience_values( $module ) {
	return function_exists( 'clientharbor_get_form_values' ) ? clientharbor_get_form_values( $module ) : clientharbor_get_settings( $module );
}

/**
 * Prints a labeled bounded settings control.
 *
 * @since 1.0.0
 * @param string $module Registered settings module.
 * @param string $key Known field key.
 * @param string $label Translated visible label.
 * @param string $type Optional. Text, email, checkbox, textarea, number or select. Default text.
 * @param string $description Optional. Translated help. Default empty.
 * @param array  $options Optional. Select choices or numeric min/max. Default empty.
 */
function clientharbor_experience_field( $module, $key, $label, $type = 'text', $description = '', $options = array() ) {
	$values = clientharbor_experience_values( $module );
	$value  = isset( $values[ $key ] ) ? $values[ $key ] : '';
	if ( ! is_scalar( $value ) ) {
		$value = '';
	}
	$id   = 'clientharbor-' . $module . '-' . $key;
	$name = 'clientharbor_settings[' . $key . ']';
	?>
	<div class="clientharbor-mail-field">
		<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label>
		<?php if ( 'checkbox' === $type ) : ?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="0">
			<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( true, in_array( $value, array( true, 1, '1' ), true ) ); ?>>
		<?php elseif ( 'textarea' === $type ) : ?>
			<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="5"><?php echo esc_textarea( is_string( $value ) ? $value : '' ); ?></textarea>
		<?php elseif ( 'select' === $type ) : ?>
			<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
				<?php foreach ( $options as $option => $text ) : ?>
					<option value="<?php echo esc_attr( $option ); ?>" <?php selected( (string) $value, (string) $option ); ?>><?php echo esc_html( $text ); ?></option>
				<?php endforeach; ?>
			</select>
		<?php else : ?>
			<input type="<?php echo esc_attr( $type ); ?>" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>"
			<?php
			if ( 'number' === $type ) :
				?>
				min="<?php echo esc_attr( $options['min'] ); ?>" max="<?php echo esc_attr( $options['max'] ); ?>"<?php endif; ?>>
		<?php endif; ?>
		<?php if ( '' !== $description ) : ?>
			<p class="description"><?php echo esc_html( $description ); ?></p>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Prints existing-role/user audience choices using the shared intersection rule.
 *
 * @since 1.0.0
 * @param array $audience Current typed audience.
 */
function clientharbor_experience_audience( $audience ) {
	$audience          = is_array( $audience ) ? $audience : array();
	$audience          = array_merge(
		array(
			'all'   => false,
			'roles' => array(),
			'users' => array(),
		),
		$audience
	);
	$audience['roles'] = is_array( $audience['roles'] ) ? array_filter( $audience['roles'], 'is_string' ) : array();
	$audience['users'] = is_array( $audience['users'] ) ? array_filter( $audience['users'], 'is_scalar' ) : array();
	?>
	<fieldset class="clientharbor-mail-group">
		<legend><?php esc_html_e( 'Audience', 'clientharbor' ); ?></legend>
		<input type="hidden" name="clientharbor_settings[audience][all]" value="0">
		<label><input type="checkbox" name="clientharbor_settings[audience][all]" value="1" <?php checked( true, in_array( $audience['all'], array( true, 1, '1' ), true ) ); ?>> <?php esc_html_e( 'All authenticated users', 'clientharbor' ); ?></label>
		<p><label><?php esc_html_e( 'Selected roles', 'clientharbor' ); ?><br>
			<select name="clientharbor_settings[audience][roles][]" multiple size="5">
				<?php foreach ( wp_roles()->roles as $key => $role ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( in_array( $key, $audience['roles'], true ) ); ?>><?php echo esc_html( translate_user_role( $role['name'] ) ); ?></option>
				<?php endforeach; ?>
			</select>
		</label></p>
		<p><label><?php esc_html_e( 'Selected users', 'clientharbor' ); ?><br>
			<select name="clientharbor_settings[audience][users][]" multiple size="5">
				<?php foreach ( get_users( array( 'fields' => array( 'ID', 'display_name' ) ) ) as $user ) : ?>
					<option value="<?php echo esc_attr( $user->ID ); ?>" <?php selected( in_array( (int) $user->ID, array_map( 'intval', $audience['users'] ), true ) ); ?>><?php echo esc_html( $user->display_name ); ?></option>
				<?php endforeach; ?>
			</select>
		</label></p>
		<p class="description"><?php esc_html_e( 'When both lists are selected, a user must match a selected role and an exact selected user. No selection denies access unless All authenticated users is selected.', 'clientharbor' ); ?></p>
	</fieldset>
	<?php
}

/**
 * Prints an ordered help collection with real add/remove/move controls.
 *
 * @since 1.0.0
 * @param string $group Tabs or tips collection key.
 * @param array  $items Existing entries.
 */
function clientharbor_experience_help_items( $group, $items ) {
	if ( ! is_array( $items ) || ! $items ) {
		$items = array(
			array(
				'id'          => '',
				'title'       => '',
				'content'     => '',
				'targets'     => array( 'dashboard' ),
				'expires'     => 0,
				'dismissible' => false,
			),
		);
	}
	?>
	<div class="clientharbor-help-collection" data-group="<?php echo esc_attr( $group ); ?>">
		<input type="hidden" name="clientharbor_settings[<?php echo esc_attr( $group ); ?>][__empty][title]" value="">
		<div class="clientharbor-help-items">
		<?php foreach ( $items as $index => $item ) : ?>
			<?php
			if ( ! is_array( $item ) || '__empty' === $index ) {
				continue;
			}
			$item = array_merge(
				array(
					'id'          => '',
					'title'       => '',
					'content'     => '',
					'targets'     => array(),
					'expires'     => 0,
					'dismissible' => false,
				),
				$item
			);
			foreach ( array( 'id', 'title', 'content' ) as $text_key ) {
				$item[ $text_key ] = is_string( $item[ $text_key ] ) ? $item[ $text_key ] : '';
			}
			$item['targets'] = is_array( $item['targets'] ) ? array_filter( $item['targets'], 'is_string' ) : array();
			$item['expires'] = is_int( $item['expires'] ) ? $item['expires'] : 0;
			?>
			<fieldset class="clientharbor-help-item">
				<legend><?php echo 'tips' === $group ? esc_html__( 'Admin tip', 'clientharbor' ) : esc_html__( 'Help tab', 'clientharbor' ); ?></legend>
				<input type="hidden" name="clientharbor_settings[<?php echo esc_attr( $group ); ?>][<?php echo esc_attr( $index ); ?>][id]" value="<?php echo esc_attr( $item['id'] ); ?>">
				<p><label><?php esc_html_e( 'Title', 'clientharbor' ); ?><br><input name="clientharbor_settings[<?php echo esc_attr( $group ); ?>][<?php echo esc_attr( $index ); ?>][title]" value="<?php echo esc_attr( $item['title'] ); ?>" maxlength="160"></label></p>
				<p><label><?php esc_html_e( 'Content (safe links, images and lists allowed)', 'clientharbor' ); ?><br><textarea name="clientharbor_settings[<?php echo esc_attr( $group ); ?>][<?php echo esc_attr( $index ); ?>][content]" rows="4"><?php echo esc_textarea( $item['content'] ); ?></textarea></label></p>
				<p><label><?php esc_html_e( 'Show on', 'clientharbor' ); ?><br><select multiple name="clientharbor_settings[<?php echo esc_attr( $group ); ?>][<?php echo esc_attr( $index ); ?>][targets][]" size="4">
					<?php foreach ( clientharbor_help_targets() as $key => $text ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( in_array( $key, $item['targets'], true ) ); ?>><?php echo esc_html( $text ); ?></option>
					<?php endforeach; ?>
				</select></label></p>
				<?php if ( 'tips' === $group ) : ?>
					<p><label><?php esc_html_e( 'Expires (site time; leave blank for no expiry)', 'clientharbor' ); ?><br><input type="datetime-local" name="clientharbor_settings[tips][<?php echo esc_attr( $index ); ?>][expires]" value="<?php echo esc_attr( $item['expires'] ? wp_date( 'Y-m-d\TH:i', (int) $item['expires'] ) : '' ); ?>"></label></p>
					<input type="hidden" name="clientharbor_settings[tips][<?php echo esc_attr( $index ); ?>][dismissible]" value="0">
					<label><input type="checkbox" name="clientharbor_settings[tips][<?php echo esc_attr( $index ); ?>][dismissible]" value="1" <?php checked( (bool) $item['dismissible'] ); ?>> <?php esc_html_e( 'Allow each user to dismiss this tip', 'clientharbor' ); ?></label>
				<?php endif; ?>
				<p class="clientharbor-help-actions">
					<button type="button" class="button" data-help-action="up"><?php esc_html_e( 'Move up', 'clientharbor' ); ?></button>
					<button type="button" class="button" data-help-action="down"><?php esc_html_e( 'Move down', 'clientharbor' ); ?></button>
					<button type="button" class="button" data-help-action="remove"><?php esc_html_e( 'Remove', 'clientharbor' ); ?></button>
				</p>
			</fieldset>
		<?php endforeach; ?>
		</div>
		<button type="button" class="button" data-help-action="add"><?php echo 'tips' === $group ? esc_html__( 'Add tip', 'clientharbor' ) : esc_html__( 'Add help tab', 'clientharbor' ); ?></button>
		<p class="clientharbor-help-status" role="status"></p>
	</div>
	<?php
}

/**
 * Renders complete contextual help and native support settings.
 *
 * @since 1.0.0
 */
function clientharbor_experience_help_support() {
	$help         = clientharbor_experience_values( 'help' );
	$page_options = array( 0 => __( 'No assigned page', 'clientharbor' ) );
	foreach ( clientharbor_get_records( 'page' ) as $page ) {
		$page_options[ $page['id'] ] = $page['title'] . ( $page['active'] ? '' : ' — ' . __( 'Inactive', 'clientharbor' ) );
	}
	?>
	<section class="clientharbor-panel" id="clientharbor-help">
		<h2><?php esc_html_e( 'Client guidance', 'clientharbor' ); ?></h2>
		<p><?php esc_html_e( 'Add contextual Help tabs, a sidebar and targeted tips to the existing WordPress workspace.', 'clientharbor' ); ?></p>
		<?php
		clientharbor_settings_form_start( 'help', 'experience' );
		clientharbor_experience_field( 'help', 'enabled', __( 'Enable client guidance', 'clientharbor' ), 'checkbox' );
		clientharbor_experience_audience( $help['audience'] );
		clientharbor_experience_field( 'help', 'start_record', __( 'Getting started page', 'clientharbor' ), 'select', __( 'Write numbered onboarding steps and useful links in an existing admin page. Its authorized content appears in the selected welcome placement; use the same permitted page for a first-login destination when needed.', 'clientharbor' ), $page_options );
		clientharbor_experience_field( 'help', 'start_on_first_login', __( 'Use the assigned start page after first login', 'clientharbor' ), 'checkbox', __( 'Off by default. An explicit first-login redirect rule takes priority; every destination still requires page audience and native access.', 'clientharbor' ) );
		clientharbor_experience_field( 'help', 'help_record', __( 'Client help page', 'clientharbor' ), 'select', __( 'Clients receive a link only when this page is active and its audience allows them.', 'clientharbor' ), $page_options );
		clientharbor_experience_field( 'help', 'preserve_default', __( 'Preserve WordPress and plugin help tabs', 'clientharbor' ), 'checkbox' );
		clientharbor_experience_help_items( 'tabs', $help['tabs'] );
		clientharbor_experience_field( 'help', 'sidebar', __( 'Help sidebar', 'clientharbor' ), 'textarea' );
		clientharbor_experience_field( 'help', 'message', __( 'Persistent admin message', 'clientharbor' ), 'textarea', __( 'Shown to this audience across admin pages until removed. Tips below can target specific destinations and expire.', 'clientharbor' ) );
		clientharbor_experience_help_items( 'tips', $help['tips'] );
		clientharbor_settings_form_end();
		clientharbor_experience_help_reset();
		?>
	</section>
	<section class="clientharbor-panel" id="clientharbor-support">
		<h2><?php esc_html_e( 'Client support form', 'clientharbor' ); ?></h2>
		<p><?php esc_html_e( 'Place [clientharbor_support_form] inside an authorized dashboard or admin-page layout. Recipients always come from these settings.', 'clientharbor' ); ?></p>
		<?php
		clientharbor_settings_form_start( 'support', 'experience' );
		clientharbor_experience_field( 'support', 'enabled', __( 'Enable the support form', 'clientharbor' ), 'checkbox' );
		clientharbor_experience_field( 'support', 'recipient', __( 'Recipient', 'clientharbor' ), 'email', __( 'Leave blank to use the site administrator email address.', 'clientharbor' ) );
		clientharbor_experience_field( 'support', 'intro', __( 'Introduction', 'clientharbor' ), 'textarea' );
		clientharbor_experience_field( 'support', 'show_name', __( 'Show Name field', 'clientharbor' ), 'checkbox' );
		clientharbor_experience_field( 'support', 'show_email', __( 'Show Email field', 'clientharbor' ), 'checkbox' );
		clientharbor_experience_field( 'support', 'show_subject', __( 'Show Subject field', 'clientharbor' ), 'checkbox' );
		clientharbor_experience_field( 'support', 'name_placeholder', __( 'Name placeholder', 'clientharbor' ) );
		clientharbor_experience_field( 'support', 'email_placeholder', __( 'Email placeholder', 'clientharbor' ) );
		clientharbor_experience_field( 'support', 'subject_placeholder', __( 'Subject placeholder', 'clientharbor' ) );
		clientharbor_experience_field( 'support', 'message_placeholder', __( 'Message placeholder', 'clientharbor' ) );
		clientharbor_experience_field( 'support', 'autoreply', __( 'Send an automatic receipt to the signed-in account email', 'clientharbor' ), 'checkbox', __( 'A different email typed into the form does not receive an automatic reply.', 'clientharbor' ) );
		clientharbor_experience_field( 'support', 'autoreply_subject', __( 'Automatic receipt subject', 'clientharbor' ) );
		clientharbor_experience_field( 'support', 'autoreply_body', __( 'Automatic receipt message', 'clientharbor' ), 'textarea' );
		clientharbor_settings_form_end();
		?>
	</section>
	<?php
}

/**
 * Renders sender/privacy settings in the shared Advanced category.
 *
 * @since 1.0.0
 */
function clientharbor_experience_privacy() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	?>
	<section class="clientharbor-panel">
		<h2><?php esc_html_e( 'Email sender identity', 'clientharbor' ); ?></h2>
		<?php
		clientharbor_settings_form_start( 'support', 'advanced' );
		clientharbor_experience_field(
			'support',
			'sender_mode',
			__( 'Sender identity', 'clientharbor' ),
			'select',
			'',
			array(
				'off'    => __( 'Disabled', 'clientharbor' ),
				'site'   => __( 'Site defaults', 'clientharbor' ),
				'custom' => __( 'Custom', 'clientharbor' ),
			)
		);
		clientharbor_experience_field( 'support', 'from_name', __( 'From name', 'clientharbor' ) );
		clientharbor_experience_field( 'support', 'from_email', __( 'From address', 'clientharbor' ), 'email' );
		clientharbor_experience_field( 'support', 'reply_to', __( 'Reply-to address', 'clientharbor' ), 'email' );
		clientharbor_experience_field( 'support', 'force_sender', __( 'Replace explicit per-message sender identity', 'clientharbor' ), 'checkbox', __( 'Leave off to preserve a sender deliberately supplied by another message.', 'clientharbor' ) );
		clientharbor_settings_form_end();
		?>
	</section>
	<section class="clientharbor-panel">
		<h2><?php esc_html_e( 'Mail history privacy', 'clientharbor' ); ?></h2>
		<?php
		clientharbor_settings_form_start( 'mail_log', 'advanced' );
		clientharbor_experience_field( 'mail_log', 'enabled', __( 'Record outbound mail history', 'clientharbor' ), 'checkbox' );
		clientharbor_experience_field(
			'mail_log',
			'record_limit',
			__( 'Maximum retained records', 'clientharbor' ),
			'number',
			__( 'Between 10 and 1,000 records. Older records are removed when history is written or viewed.', 'clientharbor' ),
			array(
				'min' => 10,
				'max' => 1000,
			)
		);
		clientharbor_experience_field(
			'mail_log',
			'retention_days',
			__( 'Retention in days', 'clientharbor' ),
			'number',
			'',
			array(
				'min' => 1,
				'max' => 365,
			)
		);
		clientharbor_experience_field( 'mail_log', 'include_body', __( 'Retain message detail', 'clientharbor' ), 'checkbox', __( 'Off records only recipients, subject, time and transport status. Message detail can contain private information; enable only when needed.', 'clientharbor' ) );
		clientharbor_settings_form_end();
		?>
	</section>
	<?php
}

/**
 * Renders wrapper preview/reset and the actual SMTP configuration/test.
 *
 * @since 1.0.0
 */
function clientharbor_experience_transport() {
	$wrapper  = clientharbor_experience_values( 'email_wrapper' );
	$status   = get_option( 'clientharbor_smtp_status', 'unverified' );
	$messages = array(
		'unverified' => __( 'Live connectivity has not been verified.', 'clientharbor' ),
		'accepted'   => __( 'The test was accepted by the mail transport. Inbox receipt has not been confirmed.', 'clientharbor' ),
		'failed'     => __( 'The test was not accepted. Review the provider configuration before trying again.', 'clientharbor' ),
	);
	$tokens   = array(
		'{{message}}'   => __( 'Insert message', 'clientharbor' ),
		'{{site_name}}' => __( 'Insert site name', 'clientharbor' ),
		'{{site_url}}'  => __( 'Insert site URL', 'clientharbor' ),
		'{{date}}'      => __( 'Insert date', 'clientharbor' ),
	);
	?>
	<section class="clientharbor-panel" id="clientharbor-email-wrapper">
		<h2><?php esc_html_e( 'Branded email wrapper', 'clientharbor' ); ?></h2>
		<p><?php esc_html_e( 'Wrap ordinary site mail in a reusable safe HTML layout. Explicit plain or multipart messages retain their original presentation. Wrapped mail includes a plain alternative.', 'clientharbor' ); ?></p>
		<?php
		clientharbor_settings_form_start( 'email_wrapper', 'experience' );
		clientharbor_experience_field( 'email_wrapper', 'enabled', __( 'Enable the email wrapper', 'clientharbor' ), 'checkbox' );
		clientharbor_experience_field( 'email_wrapper', 'template', __( 'Email HTML', 'clientharbor' ), 'textarea', __( 'Use {{message}} exactly once in the body. Available tokens: {{site_name}}, {{site_url}} and {{date}}. Scripts and executable markup are removed.', 'clientharbor' ) );
		?>
		<p id="clientharbor-email-token-instructions" class="description"><?php esc_html_e( 'Insert a token at the cursor or replace the selected text.', 'clientharbor' ); ?></p>
		<p class="clientharbor-email-tokens" role="group" aria-label="<?php esc_attr_e( 'Insert email token', 'clientharbor' ); ?>" aria-describedby="clientharbor-email-token-instructions">
			<?php foreach ( $tokens as $token => $label ) : ?>
				<button type="button" class="button" data-clientharbor-email-token="<?php echo esc_attr( $token ); ?>" aria-controls="clientharbor-email_wrapper-template"><?php echo esc_html( $label ); ?></button>
			<?php endforeach; ?>
		</p>
		<?php
		clientharbor_settings_form_end();
		?>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" target="_blank" rel="noopener noreferrer" class="clientharbor-mail-preview-form">
			<input type="hidden" name="action" value="clientharbor_email_preview">
			<textarea hidden name="template"><?php echo esc_textarea( $wrapper['template'] ); ?></textarea>
			<?php wp_nonce_field( 'clientharbor_email_preview' ); ?>
			<button type="submit" class="button"><?php esc_html_e( 'Preview unsaved email (new tab)', 'clientharbor' ); ?></button>
		</form>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="clientharbor-mail-destructive">
			<input type="hidden" name="action" value="clientharbor_email_reset">
			<?php wp_nonce_field( 'clientharbor_email_reset' ); ?>
			<label><input type="checkbox" name="confirm_reset" value="1" required> <?php esc_html_e( 'Restore only the original email layout and disable wrapping.', 'clientharbor' ); ?></label>
			<button type="submit" class="button"><?php esc_html_e( 'Restore email layout', 'clientharbor' ); ?></button>
		</form>
	</section>
	<section class="clientharbor-panel" id="clientharbor-smtp">
		<h2><?php esc_html_e( 'SendGrid SMTP', 'clientharbor' ); ?></h2>
		<p><?php esc_html_e( 'Optional transport for site mail. An API key with mail-sending permission and provider-side sender setup are required. Disabling this leaves the existing WordPress mail transport available.', 'clientharbor' ); ?></p>
		<?php
		clientharbor_settings_form_start( 'smtp', 'experience' );
		clientharbor_experience_field( 'smtp', 'enabled', __( 'Enable SendGrid SMTP', 'clientharbor' ), 'checkbox' );
		clientharbor_experience_field( 'smtp', 'host', __( 'SMTP server', 'clientharbor' ), 'select', '', array( 'smtp.sendgrid.net' => 'smtp.sendgrid.net' ) );
		clientharbor_experience_field(
			'smtp',
			'port',
			__( 'SMTP port', 'clientharbor' ),
			'number',
			__( '587 or 2525 uses STARTTLS; 465 uses implicit TLS.', 'clientharbor' ),
			array(
				'min' => 1,
				'max' => 65535,
			)
		);
		clientharbor_experience_field(
			'smtp',
			'encryption',
			__( 'Encryption', 'clientharbor' ),
			'select',
			'',
			array(
				'tls' => __( 'STARTTLS', 'clientharbor' ),
				'ssl' => __( 'Implicit TLS', 'clientharbor' ),
			)
		);
		clientharbor_experience_field( 'smtp', 'authentication', __( 'Use SMTP authentication (required)', 'clientharbor' ), 'checkbox' );
		clientharbor_experience_field( 'smtp', 'username', __( 'SMTP username', 'clientharbor' ), 'select', '', array( 'apikey' => 'apikey' ) );
		clientharbor_settings_form_end();
		?>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="clientharbor_smtp_secret">
			<?php wp_nonce_field( 'clientharbor_smtp_secret' ); ?>
			<p><label><?php esc_html_e( 'Replace API key', 'clientharbor' ); ?><br><input type="password" name="smtp_secret" autocomplete="new-password" value=""></label></p>
			<p><?php echo clientharbor_smtp_configured() ? esc_html__( 'An API key is configured. Its value is never shown or exported.', 'clientharbor' ) : esc_html__( 'No API key is configured. Selected SMTP sending requires setup; other plugin features remain available.', 'clientharbor' ); ?></p>
			<label><input type="checkbox" name="clear_secret" value="1"> <?php esc_html_e( 'Clear the stored API key', 'clientharbor' ); ?></label>
			<p><button type="submit" class="button"><?php esc_html_e( 'Save SMTP credential', 'clientharbor' ); ?></button></p>
		</form>
		<p role="status"><?php echo esc_html( isset( $messages[ $status ] ) ? $messages[ $status ] : $messages['unverified'] ); ?></p>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="clientharbor_smtp_test">
			<?php wp_nonce_field( 'clientharbor_smtp_test' ); ?>
			<p><label><?php esc_html_e( 'Test recipient', 'clientharbor' ); ?><br><input type="email" name="test_recipient" required autocomplete="off"></label></p>
			<button type="submit" class="button"><?php esc_html_e( 'Send test email', 'clientharbor' ); ?></button>
		</form>
	</section>
	<?php
}

/**
 * Renders private filtered history with explicit selected-record operations.
 *
 * @since 1.0.0
 */
function clientharbor_experience_history() {
	$status = '';
	$search = '';
	if ( isset( $_GET['_wpnonce'] ) && is_string( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'clientharbor_mail_filter' ) ) {
		$status = isset( $_GET['mail_status'] ) && is_string( $_GET['mail_status'] ) ? sanitize_key( wp_unslash( $_GET['mail_status'] ) ) : '';
		$search = isset( $_GET['mail_search'] ) && is_string( $_GET['mail_search'] ) ? sanitize_text_field( wp_unslash( $_GET['mail_search'] ) ) : '';
	}
	$entries = clientharbor_mail_log_entries( $status, $search );
	?>
	<section class="clientharbor-panel" id="clientharbor-mail-history">
		<h2><?php esc_html_e( 'Private mail history', 'clientharbor' ); ?></h2>
		<p><?php esc_html_e( 'Accepted means the site mail service accepted the message. It does not confirm delivery or inbox placement. History is available only to site managers and is excluded from settings exports.', 'clientharbor' ); ?></p>
		<p><a href="<?php echo esc_url( clientharbor_admin_url( 'advanced' ) ); ?>"><?php esc_html_e( 'Configure history and privacy in Advanced → Email & Privacy', 'clientharbor' ); ?></a></p>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="clientharbor-experience">
			<?php wp_nonce_field( 'clientharbor_mail_filter', '_wpnonce', false ); ?>
			<label><?php esc_html_e( 'Transport status', 'clientharbor' ); ?> <select name="mail_status">
				<option value=""><?php esc_html_e( 'All statuses', 'clientharbor' ); ?></option>
				<option value="accepted" <?php selected( $status, 'accepted' ); ?>><?php esc_html_e( 'Accepted by transport', 'clientharbor' ); ?></option>
				<option value="failed" <?php selected( $status, 'failed' ); ?>><?php esc_html_e( 'Failed handoff', 'clientharbor' ); ?></option>
			</select></label>
			<label><?php esc_html_e( 'Search subject or retained message', 'clientharbor' ); ?> <input name="mail_search" value="<?php echo esc_attr( $search ); ?>"></label>
			<button class="button" type="submit"><?php esc_html_e( 'Filter history', 'clientharbor' ); ?></button>
		</form>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
			<input type="hidden" name="action" value="clientharbor_mail_log_action">
			<?php wp_nonce_field( 'clientharbor_mail_log_action' ); ?>
			<?php if ( ! $entries ) : ?>
				<p><?php esc_html_e( 'No matching mail history. Recording is off by default.', 'clientharbor' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $entries as $entry ) : ?>
				<?php $recipients = get_post_meta( $entry->ID, '_clientharbor_mail_recipients', true ); ?>
				<details class="clientharbor-mail-entry">
					<summary><?php echo esc_html( $entry->post_title ); ?> — <?php echo esc_html( $entry->post_date ); ?></summary>
					<label><input type="checkbox" name="log_ids[]" value="<?php echo esc_attr( $entry->ID ); ?>"> <?php esc_html_e( 'Select this record', 'clientharbor' ); ?></label>
					<p><?php esc_html_e( 'Recipients:', 'clientharbor' ); ?> <?php echo esc_html( is_array( $recipients ) ? implode( ', ', $recipients ) : '' ); ?></p>
					<p><?php esc_html_e( 'Transport status:', 'clientharbor' ); ?> <?php echo 'accepted' === get_post_meta( $entry->ID, '_clientharbor_mail_status', true ) ? esc_html__( 'Accepted; receipt unconfirmed', 'clientharbor' ) : esc_html__( 'Failed handoff', 'clientharbor' ); ?></p>
					<?php
					if ( '' !== $entry->post_content ) :
						?>
						<pre><?php echo esc_html( $entry->post_content ); ?></pre><?php endif; ?>
				</details>
			<?php endforeach; ?>
			<p><button type="submit" name="operation" value="export" class="button"><?php esc_html_e( 'Export selected CSV', 'clientharbor' ); ?></button> <button type="submit" name="operation" value="delete" class="button"><?php esc_html_e( 'Delete selected records', 'clientharbor' ); ?></button></p>
			<p><label><input type="checkbox" name="confirm_clear" value="1"> <?php esc_html_e( 'I confirm clearing all ClientHarbor mail history.', 'clientharbor' ); ?></label> <button type="submit" name="operation" value="clear" class="button"><?php esc_html_e( 'Clear history', 'clientharbor' ); ?></button></p>
		</form>
	</section>
	<?php
}

/**
 * Renders this complete module's primary destination.
 *
 * @since 1.0.0
 */
function clientharbor_experience_render() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	echo '<div class="clientharbor-mail-settings">';
	clientharbor_experience_help_support();
	clientharbor_experience_transport();
	clientharbor_experience_history();
	echo '</div>';
}

add_action( 'clientharbor_render_advanced_email-privacy', 'clientharbor_experience_privacy' );

/**
 * Renders the bounded per-account help reset operation.
 *
 * @since 1.0.0
 */
function clientharbor_experience_help_reset() {
	?>
	<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" class="clientharbor-mail-destructive">
		<input type="hidden" name="action" value="clientharbor_help_reset_account">
		<?php wp_nonce_field( 'clientharbor_help_reset_account' ); ?>
		<p><label><?php esc_html_e( 'Reset dismissed tips for', 'clientharbor' ); ?> <select name="user_id">
			<?php foreach ( get_users( array( 'fields' => array( 'ID', 'display_name' ) ) ) as $user ) : ?>
				<option value="<?php echo esc_attr( $user->ID ); ?>"><?php echo esc_html( $user->display_name ); ?></option>
			<?php endforeach; ?>
		</select></label></p>
		<p><label><input type="checkbox" name="confirm_reset" value="1" required> <?php esc_html_e( 'Restore only this account’s dismissed ClientHarbor tips. No account or other settings will be changed.', 'clientharbor' ); ?></label></p>
		<button type="submit" class="button"><?php esc_html_e( 'Reset dismissed tips', 'clientharbor' ); ?></button>
	</form>
	<?php
}
