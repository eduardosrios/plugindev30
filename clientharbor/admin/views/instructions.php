<?php
/**
 * Concise customer quick reference for the actual ClientHarbor workflows.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! clientharbor_can_manage() ) {
	exit;
}
?>
<div class="clientharbor-page-heading">
	<h1><?php esc_html_e( 'Instructions', 'clientharbor' ); ?></h1>
	<p><?php esc_html_e( 'Create a useful client workspace, choose who can see it, and keep a safe route back to your agency settings.', 'clientharbor' ); ?></p>
	<?php if ( is_readable( CLIENTHARBOR_PATH . 'documentation/index.html' ) ) : ?>
		<p><a href="<?php echo esc_url( CLIENTHARBOR_URL . 'documentation/index.html' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Read the full guide', 'clientharbor' ); ?><span class="screen-reader-text"><?php esc_html_e( ' (opens in a new tab)', 'clientharbor' ); ?></span></a></p>
	<?php endif; ?>
</div>
<section class="clientharbor-panel clientharbor-instructions-section">
	<h2><?php esc_html_e( 'Create a client dashboard', 'clientharbor' ); ?></h2>
	<ol>
		<li><?php esc_html_e( 'Open Dashboards and add a dashboard. Give it a clear title and choose its content type.', 'clientharbor' ); ?></li>
		<li><?php esc_html_e( 'Add useful content such as a welcome message, links, video or the support form. Preview the content before activating it.', 'clientharbor' ); ?></li>
		<li><?php esc_html_e( 'Set Audience to the existing roles or users who should receive it, then save and activate the dashboard when ready.', 'clientharbor' ); ?></li>
	</ol>
</section>
<section class="clientharbor-panel clientharbor-instructions-section">
	<h2><?php esc_html_e( 'Add an admin page', 'clientharbor' ); ?></h2>
	<ol>
		<li><?php esc_html_e( 'Open Admin Pages and add a page. Enter its title, a unique page slug and content.', 'clientharbor' ); ?></li>
		<li><?php esc_html_e( 'Choose its menu location and Audience. Save the page, preview it and activate it when it is ready for clients.', 'clientharbor' ); ?></li>
		<li><?php esc_html_e( 'Use Menus & Toolbar to arrange the selected destinations. Hiding a native menu does not grant or remove its underlying WordPress capabilities.', 'clientharbor' ); ?></li>
	</ol>
</section>
<section class="clientharbor-panel clientharbor-instructions-section">
	<h2><?php esc_html_e( 'Understand the important choices', 'clientharbor' ); ?></h2>
	<dl>
		<dt><?php esc_html_e( 'Audience', 'clientharbor' ); ?></dt><dd><?php esc_html_e( 'Any selected role may match. If individual users are also selected, an account must match both a selected role and a selected user. All authenticated users is an explicit choice. An empty restricted audience grants no client access.', 'clientharbor' ); ?></dd>
		<dt><?php esc_html_e( 'Preview', 'clientharbor' ); ?></dt><dd><?php esc_html_e( 'Preview lets you review content. It does not activate a dashboard, publish a page or prove what another account can access.', 'clientharbor' ); ?></dd>
		<dt><?php esc_html_e( 'Advanced', 'clientharbor' ); ?></dt><dd><?php esc_html_e( 'Change category without losing entered values. Use the form’s Save Changes action to save its settings; changing category does not save.', 'clientharbor' ); ?></dd>
		<dt><?php esc_html_e( 'Support form', 'clientharbor' ); ?></dt><dd><?php esc_html_e( 'Configure the recipient in Client Experience. A successful send result means the mail transport accepted the request; it does not guarantee inbox receipt.', 'clientharbor' ); ?></dd>
		<dt><?php esc_html_e( 'Export/Import', 'clientharbor' ); ?></dt><dd><?php esc_html_e( 'Review selected scopes and the validation result before applying an import. Secrets and private mail history are not configuration exports.', 'clientharbor' ); ?></dd>
	</dl>
</section>
<section class="clientharbor-panel clientharbor-instructions-section">
	<h2><?php esc_html_e( 'Recover your workspace', 'clientharbor' ); ?></h2>
	<p><?php esc_html_e( 'As a site administrator, open ClientHarbor → Tools to inspect an account’s effective rules or use the available presentation recovery operation. Review the confirmation before restoring settings. Recovery does not grant new WordPress capabilities or delete unrelated data.', 'clientharbor' ); ?></p>
	<p><a href="<?php echo esc_url( clientharbor_admin_url( 'tools' ) ); ?>"><?php esc_html_e( 'Open Tools', 'clientharbor' ); ?></a></p>
</section>