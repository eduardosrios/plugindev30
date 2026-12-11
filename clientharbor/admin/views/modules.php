<?php
/**
 * Existing independent feature switches with protected native form fallback.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! clientharbor_can_manage() ) {
	exit;
}
?>
<p><?php esc_html_e( 'Switch existing features on or off. Saved content, audience rules and configuration are retained. With JavaScript, each switch saves immediately; otherwise use its Save button.', 'clientharbor' ); ?></p>
<div class="clientharbor-modules-grid">
<?php foreach ( clientharbor_module_choices() as $clientharbor_module => $clientharbor_details ) : ?>
	<?php
	$clientharbor_values     = clientharbor_get_settings( $clientharbor_module );
	$clientharbor_available  = isset( $GLOBALS['clientharbor_settings_modules'][ $clientharbor_module ], $clientharbor_values['enabled'] ) && is_bool( $clientharbor_values['enabled'] );
	$clientharbor_can_change = $clientharbor_available && ( 'code' !== $clientharbor_module || clientharbor_can_author_code() );
	$clientharbor_url        = clientharbor_admin_url( $clientharbor_details[1] );
	if ( '' !== $clientharbor_details[2] ) {
		$clientharbor_url = add_query_arg( 'category', $clientharbor_details[2], $clientharbor_url );
	}
	?>
	<section class="clientharbor-panel" data-clientharbor-module-card>
		<h3><?php echo esc_html( $clientharbor_details[0] ); ?></h3>
		<p id="clientharbor-module-help-<?php echo esc_attr( $clientharbor_module ); ?>"><?php echo esc_html( $clientharbor_details[3] ); ?></p>
		<?php if ( $clientharbor_available ) : ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-clientharbor-module-form data-ajax-url="<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>" data-saving="<?php esc_attr_e( 'Saving...', 'clientharbor' ); ?>" data-failure="<?php esc_attr_e( 'The result could not be confirmed. Reload before trying again.', 'clientharbor' ); ?>">
			<input type="hidden" name="action" value="clientharbor_module_toggle">
			<input type="hidden" name="module" value="<?php echo esc_attr( $clientharbor_module ); ?>">
			<input type="hidden" name="expected_enabled" value="<?php echo $clientharbor_values['enabled'] ? '1' : '0'; ?>">
			<?php wp_nonce_field( 'clientharbor_module_' . $clientharbor_module ); ?>
			<input type="hidden" name="enabled" value="0">
			<label class="clientharbor-module-switch" for="clientharbor-module-<?php echo esc_attr( $clientharbor_module ); ?>">
				<input id="clientharbor-module-<?php echo esc_attr( $clientharbor_module ); ?>" class="clientharbor-module-switch-input" type="checkbox" role="switch" name="enabled" value="1" aria-describedby="clientharbor-module-help-<?php echo esc_attr( $clientharbor_module ); ?>" <?php checked( $clientharbor_values['enabled'] ); ?> <?php disabled( ! $clientharbor_can_change ); ?>>
				<span class="clientharbor-module-switch-track" aria-hidden="true"></span>
				<span class="clientharbor-module-switch-state" aria-hidden="true"><span class="clientharbor-module-switch-on"><?php esc_html_e( 'On', 'clientharbor' ); ?></span><span class="clientharbor-module-switch-off"><?php esc_html_e( 'Off', 'clientharbor' ); ?></span></span>
				<span class="clientharbor-module-switch-label"><?php echo esc_html( sprintf( /* translators: %s: Feature or asset name. */ __( 'Enable %s', 'clientharbor' ), $clientharbor_details[0] ) ); ?></span>
			</label>
			<?php if ( ! $clientharbor_can_change ) : ?>
				<p><?php esc_html_e( 'Changing Custom Code also requires permission to author unfiltered HTML.', 'clientharbor' ); ?></p>
			<?php endif; ?>
			<p data-clientharbor-module-status role="status" aria-live="polite"><?php echo $clientharbor_values['enabled'] ? esc_html__( 'Enabled', 'clientharbor' ) : esc_html__( 'Disabled', 'clientharbor' ); ?></p>
			<?php submit_button( __( 'Save Feature', 'clientharbor' ), 'secondary', 'submit', false, $clientharbor_can_change ? array() : array( 'disabled' => 'disabled' ) ); ?>
			<input type="hidden" name="clientharbor_form_complete" value="1">
		</form>
		<?php else : ?>
			<p><?php esc_html_e( 'This feature is currently unavailable. Its saved configuration was retained.', 'clientharbor' ); ?></p>
		<?php endif; ?>
		<p><a href="<?php echo esc_url( $clientharbor_url ); ?>"><?php echo esc_html( sprintf( /* translators: %s: Feature name. */ __( 'Configure %s', 'clientharbor' ), $clientharbor_details[0] ) ); ?></a></p>
	</section>
<?php endforeach; ?>
</div>
<?php
if ( function_exists( 'clientharbor_token_help' ) ) {
	clientharbor_token_help();
}