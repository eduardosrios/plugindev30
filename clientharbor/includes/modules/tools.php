<?php
/**
 * Manager-only access inspection, scoped resets and personal recovery tools.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads only the current manager's own presentation recovery preference.
 *
 * @since 1.0.0
 * @return bool Whether this manager has explicitly enabled personal recovery.
 */
function clientharbor_tools_recovery() {
	return clientharbor_can_manage() && '1' === get_user_meta( get_current_user_id(), 'clientharbor_tools_recovery', true );
}

/**
 * Lists the registered presentation modules eligible for an explicit reset.
 *
 * @since 1.0.0
 * @return array Registered module keys and readable labels; no settings values.
 */
function clientharbor_tools_reset_choices() {
	$labels = array(
		'navigation'   => __( 'Menus', 'clientharbor' ),
		'toolbar'      => __( 'Toolbar', 'clientharbor' ),
		'branding'     => __( 'Admin appearance', 'clientharbor' ),
		'login'        => __( 'Login appearance', 'clientharbor' ),
		'routes'       => __( 'Login and client routing', 'clientharbor' ),
		'code'         => __( 'Custom Code', 'clientharbor' ),
		'productivity' => __( 'Display & Editing', 'clientharbor' ),
		'text'         => __( 'Text substitutions', 'clientharbor' ),
	);
	$result = array();
	foreach ( $labels as $module => $label ) {
		if ( isset( $GLOBALS['clientharbor_settings_modules'][ $module ] ) ) {
			$result[ $module ] = $label;
		}
	}
	return $result;
}

/**
 * Resets explicitly selected presentation modules using their real validators.
 *
 * All candidate defaults are validated before the first settings write. A
 * persistence failure reports completed modules rather than claiming atomicity.
 *
 * @since 1.0.0
 * @param array $modules Exact selected registered presentation module keys.
 * @return array|WP_Error Completed module keys or a preflight/persistence error.
 */
function clientharbor_tools_reset_modules( $modules ) {
	if ( ! clientharbor_can_manage() ) {
		return new WP_Error( 'clientharbor_tools_forbidden', __( 'You cannot reset these settings.', 'clientharbor' ) );
	}
	if ( ! is_array( $modules ) || array() === $modules || 8 < count( $modules ) ) {
		return new WP_Error( 'clientharbor_tools_selection', __( 'Select the presentation settings you want to reset.', 'clientharbor' ) );
	}
	$choices    = clientharbor_tools_reset_choices();
	$candidates = array();
	foreach ( $modules as $module ) {
		if ( ! is_string( $module ) || ! isset( $choices[ $module ] ) || isset( $candidates[ $module ] ) ) {
			return new WP_Error( 'clientharbor_tools_module', __( 'Choose each available presentation module at most once.', 'clientharbor' ) );
		}
		$schema = $GLOBALS['clientharbor_settings_modules'][ $module ];
		$next   = call_user_func( $schema['validator'], $schema['defaults'], clientharbor_get_settings( $module ) );
		if ( is_wp_error( $next ) ) {
			return $next;
		}
		if ( ! is_array( $next ) ) {
			return new WP_Error( 'clientharbor_tools_defaults', __( 'The selected settings defaults could not be validated. Nothing was reset.', 'clientharbor' ) );
		}
		$candidates[ $module ] = $schema['defaults'];
	}
	$completed = array();
	foreach ( $candidates as $module => $defaults ) {
		$result = clientharbor_save_settings( $module, $defaults );
		if ( is_wp_error( $result ) ) {
			return new WP_Error(
				'clientharbor_tools_reset_failed',
				sprintf(
					/* translators: 1: number of modules already reset, 2: safe validation or persistence error. */
					__( 'Reset stopped after %1$d modules. %2$s', 'clientharbor' ),
					count( $completed ),
					$result->get_error_message()
				),
				array( 'completed' => $completed )
			);
		}
		$completed[] = $module;
	}
	return $completed;
}

/**
 * Stores safe per-manager action feedback and returns to the real Tools page.
 *
 * @since 1.0.0
 * @param string $message Safe customer-facing result.
 * @param bool   $error Optional. Whether the action failed. Default false.
 */
function clientharbor_tools_finish( $message, $error = false ) {
	set_transient(
		'clientharbor_feedback_' . get_current_user_id(),
		array(
			'module'  => 'tools',
			'message' => $message,
			'error'   => $error,
		),
		10 * MINUTE_IN_SECONDS
	);
	wp_safe_redirect( clientharbor_admin_url( 'tools' ) );
	exit;
}

/**
 * Applies a confirmed personal recovery preference or selected-module reset.
 *
 * @since 1.0.0
 */
function clientharbor_tools_handle_action() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot run ClientHarbor tools.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'clientharbor_tools_action' );
	$raw_operation = filter_input( INPUT_POST, 'operation', FILTER_UNSAFE_RAW );
	$operation     = is_string( $raw_operation ) ? $raw_operation : '';
	if ( 'recovery' === $operation ) {
		$enabled = filter_input( INPUT_POST, 'recovery', FILTER_UNSAFE_RAW );
		if ( ! in_array( $enabled, array( '0', '1' ), true ) ) {
			clientharbor_tools_finish( __( 'Choose an explicit recovery On or Off value.', 'clientharbor' ), true );
		}
		update_user_meta( get_current_user_id(), 'clientharbor_tools_recovery', $enabled );
		if ( get_user_meta( get_current_user_id(), 'clientharbor_tools_recovery', true ) !== $enabled ) {
			clientharbor_tools_finish( __( 'Your recovery preference could not be saved. Try again.', 'clientharbor' ), true );
		}
		clientharbor_tools_finish( '1' === $enabled ? __( 'Personal recovery is on. Owned presentation is suppressed for your account; client permissions are unchanged.', 'clientharbor' ) : __( 'Personal recovery is off. Your saved presentation can apply again.', 'clientharbor' ) );
	}
	if ( 'reset' !== $operation ) {
		clientharbor_tools_finish( __( 'Choose a supported Tools action.', 'clientharbor' ), true );
	}
	if ( '1' !== filter_input( INPUT_POST, 'confirm_reset', FILTER_UNSAFE_RAW ) ) {
		clientharbor_tools_finish( __( 'Confirm the selected settings reset before continuing.', 'clientharbor' ), true );
	}
	$raw_modules = filter_input( INPUT_POST, 'modules', FILTER_UNSAFE_RAW, FILTER_REQUIRE_ARRAY );
	$modules     = is_array( $raw_modules ) ? $raw_modules : array();
	$result      = clientharbor_tools_reset_modules( $modules );
	if ( is_wp_error( $result ) ) {
		clientharbor_tools_finish( $result->get_error_message(), true );
	}
	clientharbor_tools_finish(
		sprintf(
			/* translators: %d: number of selected modules reset. */
			_n( '%d selected module was reset. Content, mail settings and protected credentials were retained.', '%d selected modules were reset. Content, mail settings and protected credentials were retained.', count( $result ), 'clientharbor' ),
			count( $result )
		)
	);
}
add_action( 'admin_post_clientharbor_tools_action', 'clientharbor_tools_handle_action' );

/**
 * Renders the actual current manager's recovery preference form.
 *
 * @since 1.0.0
 */
function clientharbor_tools_render_recovery() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	?>
	<section class="clientharbor-panel">
		<h2><?php esc_html_e( 'Personal recovery', 'clientharbor' ); ?></h2>
		<p><?php esc_html_e( 'Temporarily suppress ClientHarbor presentation, custom code and redirects while you are signed in with this account. Stored settings and other accounts are unchanged. Recovery never grants permissions.', 'clientharbor' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="clientharbor_tools_action"><input type="hidden" name="operation" value="recovery">
			<?php wp_nonce_field( 'clientharbor_tools_action' ); ?>
			<input type="hidden" name="recovery" value="0">
			<p><label><input type="checkbox" name="recovery" value="1" <?php checked( clientharbor_tools_recovery() ); ?>> <?php esc_html_e( 'Keep personal recovery on for my account', 'clientharbor' ); ?></label></p>
			<?php submit_button( __( 'Save Recovery Preference', 'clientharbor' ), 'secondary' ); ?>
		</form>
	</section>
	<?php
}
add_action( 'clientharbor_render_advanced_audience-recovery', 'clientharbor_tools_render_recovery' );

/**
 * Summarizes only effective assignment and navigation for one existing account.
 *
 * @since 1.0.0
 * @param int $user_id Exact existing account ID.
 * @return array|WP_Error Safe summaries with no content bodies or private mail.
 */
function clientharbor_tools_inspect( $user_id ) {
	if ( ! clientharbor_can_manage() || ! is_int( $user_id ) || 1 > $user_id ) {
		return new WP_Error( 'clientharbor_tools_account', __( 'Choose an existing account to inspect.', 'clientharbor' ) );
	}
	$user = get_userdata( $user_id );
	if ( ! $user ) {
		return new WP_Error( 'clientharbor_tools_account', __( 'The selected account no longer exists.', 'clientharbor' ) );
	}
	$recovery          = ( defined( 'CLIENTHARBOR_DISABLE_PRESENTATION' ) && CLIENTHARBOR_DISABLE_PRESENTATION ) || ( get_current_user_id() === $user_id && clientharbor_is_recovery() ) || ( user_can( $user_id, 'manage_options' ) && '1' === get_user_meta( $user_id, 'clientharbor_tools_recovery', true ) );
	$dashboard_ready   = function_exists( 'clientharbor_dashboard_enabled' );
	$dashboard_enabled = $dashboard_ready && clientharbor_dashboard_enabled();
	$page_settings     = clientharbor_get_settings( 'pages' );
	$pages_ready       = array_key_exists( 'enabled', $page_settings );
	$pages_enabled     = $pages_ready && ! empty( $page_settings['enabled'] );
	$assigned          = $dashboard_enabled && ! $recovery ? clientharbor_resolve_dashboard( $user_id ) : 0;
	$result            = array(
		'name'       => $user->display_name,
		'roles'      => $user->roles,
		'dashboard'  => user_can( $user_id, 'read' ) ? __( 'Ordinary WordPress dashboard', 'clientharbor' ) : __( 'No dashboard access: the WordPress read permission is missing.', 'clientharbor' ),
		'items'      => array(),
		'navigation' => null,
	);
	if ( $recovery ) {
		$result['dashboard'] = __( 'Custom dashboard suppressed by recovery. WordPress permissions are unchanged.', 'clientharbor' );
	} elseif ( ! $dashboard_ready ) {
		$result['dashboard'] = __( 'Dashboard inspection is unavailable until the dashboard service is loaded.', 'clientharbor' );
	} elseif ( ! $dashboard_enabled ) {
		$result['dashboard'] = user_can( $user_id, 'read' ) ? __( 'Ordinary WordPress dashboard: Custom Dashboards is disabled.', 'clientharbor' ) : __( 'Custom Dashboards is disabled. The WordPress read permission is also missing.', 'clientharbor' );
	}
	foreach ( array( 'dashboard', 'page' ) as $kind ) {
		foreach ( clientharbor_get_records( $kind ) as $record ) {
			$allowed = clientharbor_can_view( $user_id, $record );
			$state   = ! $record['active'] ? __( 'Inactive', 'clientharbor' ) : ( $allowed ? __( 'Audience matches', 'clientharbor' ) : __( 'Audience does not match', 'clientharbor' ) );
			if ( $recovery ) {
				$state = __( 'Suppressed by recovery', 'clientharbor' );
			} elseif ( 'dashboard' === $kind && ! $dashboard_ready ) {
				$state = __( 'Dashboard service unavailable', 'clientharbor' );
			} elseif ( 'dashboard' === $kind && ! $dashboard_enabled ) {
				$state = __( 'Custom Dashboards is disabled', 'clientharbor' );
			} elseif ( 'page' === $kind && ! $pages_ready ) {
				$state = __( 'Admin Pages service unavailable', 'clientharbor' );
			} elseif ( 'page' === $kind && ! $pages_enabled ) {
				$state = __( 'Admin Pages is disabled', 'clientharbor' );
			}
			if ( $assigned === $record['id'] ) {
				$result['dashboard'] = $record['title'];
				$state               = __( 'Assigned dashboard', 'clientharbor' );
			}
			$result['items'][] = array(
				'title' => $record['title'],
				'kind'  => $kind,
				'state' => $state,
			);
		}
	}
	if ( function_exists( 'clientharbor_get_navigation' ) ) {
		$result['navigation'] = array();
		foreach ( clientharbor_get_navigation( $user_id ) as $entry ) {
			if ( isset( $entry['label'], $entry['url'] ) && is_string( $entry['label'] ) && is_string( $entry['url'] ) ) {
				$result['navigation'][] = array(
					'label' => $entry['label'],
					'url'   => $entry['url'],
				);
			}
		}
	}
	return $result;
}

/**
 * Renders the manager's selected-account read-only effective rules summary.
 *
 * @since 1.0.0
 */
function clientharbor_tools_render_inspector() {
	$raw_user = filter_input( INPUT_GET, 'inspect_user', FILTER_UNSAFE_RAW );
	$selected = is_string( $raw_user ) && preg_match( '/^[1-9]\d*$/D', $raw_user ) ? (int) $raw_user : 0;
	?>
	<section class="clientharbor-panel">
		<h2><?php esc_html_e( 'Inspect an account', 'clientharbor' ); ?></h2>
		<p><?php esc_html_e( 'Review dashboard assignment, content audience matches and permitted navigation without signing in as that account. Inspecting your own account reflects recovery on this Tools page. Content and private messages are not displayed.', 'clientharbor' ); ?></p>
		<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
			<input type="hidden" name="page" value="clientharbor-tools">
			<p><label for="clientharbor-inspect-user"><?php esc_html_e( 'Existing account', 'clientharbor' ); ?></label></p>
			<?php
			wp_dropdown_users(
				array(
					'name'              => 'inspect_user',
					'id'                => 'clientharbor-inspect-user',
					'selected'          => $selected,
					'show_option_none'  => __( 'Choose an account', 'clientharbor' ),
					'option_none_value' => '0',
				)
			);
			?>
			<?php submit_button( __( 'Inspect Account', 'clientharbor' ), 'secondary', 'submit', false ); ?>
		</form>
		<?php
		if ( 0 < $selected ) {
			$summary = clientharbor_tools_inspect( $selected );
			if ( is_wp_error( $summary ) ) {
				echo '<p role="status">' . esc_html( $summary->get_error_message() ) . '</p>';
			} else {
				?>
				<h3><?php echo esc_html( $summary['name'] ); ?></h3>
				<p><strong><?php esc_html_e( 'Roles:', 'clientharbor' ); ?></strong> <?php echo esc_html( implode( ', ', $summary['roles'] ) ); ?></p>
				<p><strong><?php esc_html_e( 'Dashboard:', 'clientharbor' ); ?></strong> <?php echo esc_html( $summary['dashboard'] ); ?></p>
				<table class="widefat striped"><thead><tr><th scope="col"><?php esc_html_e( 'Workspace item', 'clientharbor' ); ?></th><th scope="col"><?php esc_html_e( 'Type', 'clientharbor' ); ?></th><th scope="col"><?php esc_html_e( 'Effective audience', 'clientharbor' ); ?></th></tr></thead><tbody>
				<?php foreach ( $summary['items'] as $item ) : ?>
					<tr><td><?php echo esc_html( $item['title'] ); ?></td><td><?php echo esc_html( 'page' === $item['kind'] ? __( 'Admin Page', 'clientharbor' ) : __( 'Dashboard', 'clientharbor' ) ); ?></td><td><?php echo esc_html( $item['state'] ); ?></td></tr>
				<?php endforeach; ?>
				</tbody></table>
				<h3><?php esc_html_e( 'Permitted navigation', 'clientharbor' ); ?></h3>
				<?php if ( null === $summary['navigation'] ) : ?>
					<p><?php esc_html_e( 'Navigation inspection is unavailable until the navigation service is loaded.', 'clientharbor' ); ?></p>
				<?php elseif ( array() === $summary['navigation'] ) : ?>
					<p><?php esc_html_e( 'No destinations were returned by the current navigation policy.', 'clientharbor' ); ?></p>
				<?php else : ?>
					<ul>
						<?php foreach ( $summary['navigation'] as $entry ) : ?>
							<li><?php echo esc_html( $entry['label'] ); ?> <code><?php echo esc_html( $entry['url'] ); ?></code></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<?php
			}
		}
		?>
	</section>
	<?php
}

/**
 * Renders selected-module reset with explicit consequences and confirmation.
 *
 * @since 1.0.0
 */
function clientharbor_tools_render_reset() {
	$choices = clientharbor_tools_reset_choices();
	?>
	<section class="clientharbor-panel">
		<h2><?php esc_html_e( 'Reset selected presentation settings', 'clientharbor' ); ?></h2>
		<p><?php esc_html_e( 'Restore only the modules you select to their default settings. This clears their custom settings, including saved custom-code entries when selected. Dashboard/page content, mail settings, private history, protected credentials and unrelated WordPress/plugin settings are retained.', 'clientharbor' ); ?></p>
		<?php if ( array() === $choices ) : ?>
			<p><?php esc_html_e( 'No presentation settings are currently available to reset.', 'clientharbor' ); ?></p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="clientharbor_tools_action"><input type="hidden" name="operation" value="reset">
				<?php wp_nonce_field( 'clientharbor_tools_action' ); ?>
				<fieldset><legend><?php esc_html_e( 'Settings to reset', 'clientharbor' ); ?></legend>
				<?php foreach ( $choices as $module => $label ) : ?>
					<p><label><input type="checkbox" name="modules[]" value="<?php echo esc_attr( $module ); ?>" <?php disabled( 'code' === $module && ! clientharbor_can_author_code() ); ?>> <?php echo esc_html( $label ); ?></label></p>
				<?php endforeach; ?>
				</fieldset>
				<?php if ( isset( $choices['code'] ) && ! clientharbor_can_author_code() ) : ?>
					<p class="description"><?php esc_html_e( 'Resetting Custom Code also requires unfiltered HTML permission. It is unavailable for your current account.', 'clientharbor' ); ?></p>
				<?php endif; ?>
				<p><label><input type="checkbox" name="confirm_reset" value="1" required> <?php esc_html_e( 'I understand that the selected custom settings will be replaced with their defaults.', 'clientharbor' ); ?></label></p>
				<?php submit_button( __( 'Reset Selected Settings', 'clientharbor' ), 'secondary' ); ?>
			</form>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * Delegates optional history purge to its existing authorized mail service.
 *
 * @since 1.0.0
 */
function clientharbor_tools_render_log_purge() {
	?>
	<section class="clientharbor-panel">
		<h2><?php esc_html_e( 'Clear private mail history', 'clientharbor' ); ?></h2>
		<p><?php esc_html_e( 'Permanently delete only ClientHarbor mail-history records. This does not change mail settings or delete other plugins’ logs.', 'clientharbor' ); ?></p>
		<?php if ( function_exists( 'clientharbor_mail_log_action' ) ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="clientharbor_mail_log_action"><input type="hidden" name="operation" value="clear">
				<?php wp_nonce_field( 'clientharbor_mail_log_action' ); ?>
				<p><label><input type="checkbox" name="confirm_clear" value="1" required> <?php esc_html_e( 'I confirm permanent deletion of ClientHarbor mail history.', 'clientharbor' ); ?></label></p>
				<?php submit_button( __( 'Clear ClientHarbor Mail History', 'clientharbor' ), 'secondary' ); ?>
			</form>
		<?php else : ?>
			<p><?php esc_html_e( 'The mail-history service is unavailable. No history can be cleared here.', 'clientharbor' ); ?></p>
		<?php endif; ?>
	</section>
	<?php
}

/**
 * Renders only the selected useful agency tools and real service actions.
 *
 * @since 1.0.0
 */
function clientharbor_tools_render() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	clientharbor_tools_render_inspector();
	clientharbor_tools_render_recovery();
	clientharbor_tools_render_reset();
	/**
	 * Renders the four owned example install/reset/remove controls.
	 *
	 * @since 1.0.0
	 */
	do_action( 'clientharbor_render_tools_demos' );
	clientharbor_tools_render_log_purge();
}
add_action( 'clientharbor_render_tools', 'clientharbor_tools_render' );