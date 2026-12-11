<?php
/**
 * Protected entry point for the selected maintenance and inspection tools.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! clientharbor_can_manage() ) {
	exit;
}
?>
<div class="clientharbor-page-heading"><h1><?php esc_html_e( 'Tools', 'clientharbor' ); ?></h1><p><?php esc_html_e( 'Inspect an account, recover your own view, or explicitly reset selected settings and examples. Review each operation before applying it.', 'clientharbor' ); ?></p></div>
<?php
if ( has_action( 'clientharbor_render_tools' ) ) {
	/**
	 * Renders effective-rule inspection, recovery, examples and owned log tools.
	 *
	 * Each mutating operation must supply its own capability and nonce checks.
	 *
	 * @since 1.0.0
	 */
	do_action( 'clientharbor_render_tools' );
} else {
	?>
	<div class="clientharbor-panel">
		<h2><?php esc_html_e( 'ClientHarbor tools are unavailable', 'clientharbor' ); ?></h2>
		<p><?php esc_html_e( 'Access inspection, presentation recovery, examples and support-log tools cannot run until their services are available. No changes have been made.', 'clientharbor' ); ?></p>
	</div>
	<?php
}