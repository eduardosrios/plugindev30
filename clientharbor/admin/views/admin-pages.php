<?php
/**
 * Manager collection and configuration view for private admin pages.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$clientharbor_values  = clientharbor_pages_form_values( $record );
$clientharbor_parents = clientharbor_page_parent_choices();
$clientharbor_roles   = wp_roles()->get_names();
$clientharbor_users   = get_users(
	array(
		'orderby' => 'display_name',
		'fields'  => array( 'ID', 'display_name' ),
	)
);
$clientharbor_modes   = array(
	'blocks'    => __( 'WordPress block editor', 'clientharbor' ),
	'elementor' => __( 'Elementor', 'clientharbor' ),
	'html'      => __( 'HTML content', 'clientharbor' ),
	'link'      => __( 'Link destination', 'clientharbor' ),
	'frame'     => __( 'Embedded destination', 'clientharbor' ),
);
?>
<div class="clientharbor-pages">
	<div class="clientharbor-page-heading">
		<div><h2><?php esc_html_e( 'Admin Pages', 'clientharbor' ); ?></h2><p><?php esc_html_e( 'Create private guides and useful destinations for the clients who need them.', 'clientharbor' ); ?></p></div>
		<a class="button" href="<?php echo esc_url( clientharbor_admin_url( 'admin-pages' ) . '#clientharbor-page-editor' ); ?>"><?php esc_html_e( 'Add Admin Page', 'clientharbor' ); ?></a>
	</div>
	<?php if ( is_array( $feedback ) && isset( $feedback['message'], $feedback['error'] ) ) : ?>
		<div class="notice <?php echo $feedback['error'] ? 'notice-error' : 'notice-success'; ?>" role="status"><p><?php echo esc_html( $feedback['message'] ); ?></p></div>
	<?php endif; ?>
	<?php if ( array() === $records ) : ?>
		<div class="clientharbor-editor-panel"><h3><?php esc_html_e( 'No admin pages yet', 'clientharbor' ); ?></h3><p><?php esc_html_e( 'Add a page below, save it, then open its original content editor. Pages start inactive and unassigned.', 'clientharbor' ); ?></p></div>
	<?php else : ?>
		<div class="clientharbor-page-list" role="region" aria-label="<?php esc_attr_e( 'Saved admin pages', 'clientharbor' ); ?>">
		<table class="widefat striped"><thead><tr><th><?php esc_html_e( 'Title', 'clientharbor' ); ?></th><th><?php esc_html_e( 'State', 'clientharbor' ); ?></th><th><?php esc_html_e( 'Audience', 'clientharbor' ); ?></th><th><?php esc_html_e( 'Placement', 'clientharbor' ); ?></th><th><?php esc_html_e( 'Actions', 'clientharbor' ); ?></th></tr></thead><tbody>
		<?php foreach ( $records as $clientharbor_page ) : ?>
			<tr><td><strong><?php echo esc_html( $clientharbor_page['title'] ); ?></strong></td><td><?php echo esc_html( $clientharbor_page['active'] ? __( 'Active', 'clientharbor' ) : __( 'Inactive', 'clientharbor' ) ); ?></td><td>
			<?php
			if ( $clientharbor_page['audience']['all'] ) {
				esc_html_e( 'All authenticated users', 'clientharbor' );
			} else {
				$clientharbor_labels = array();
				foreach ( $clientharbor_page['audience']['roles'] as $clientharbor_role ) {
					if ( isset( $clientharbor_roles[ $clientharbor_role ] ) ) {
						$clientharbor_labels[] = translate_user_role( $clientharbor_roles[ $clientharbor_role ] );
					}
				}
				foreach ( $clientharbor_page['audience']['users'] as $clientharbor_user_id ) {
					$clientharbor_user = get_userdata( $clientharbor_user_id );
					if ( $clientharbor_user ) {
						$clientharbor_labels[] = $clientharbor_user->display_name;
					}
				}
				echo esc_html( array() === $clientharbor_labels ? __( 'Unassigned', 'clientharbor' ) : implode( ', ', $clientharbor_labels ) );
			}
			?>
			</td><td><?php echo esc_html( isset( $clientharbor_parents[ $clientharbor_page['menu_parent'] ] ) ? $clientharbor_parents[ $clientharbor_page['menu_parent'] ] : __( 'Top-level menu (selected parent unavailable)', 'clientharbor' ) ); ?></td><td class="clientharbor-row-actions"><a href="<?php echo esc_url( add_query_arg( 'edit', $clientharbor_page['id'], clientharbor_admin_url( 'admin-pages' ) ) ); ?>"><?php esc_html_e( 'Edit page', 'clientharbor' ); ?></a> <a href="<?php echo esc_url( clientharbor_editor_preview_url( $clientharbor_page['id'] ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Preview', 'clientharbor' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'clientharbor' ); ?></span></a></td></tr>
		<?php endforeach; ?>
		</tbody></table></div>
	<?php endif; ?>
	<form id="clientharbor-page-editor" class="clientharbor-page-editor" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="clientharbor_save_page">
		<input type="hidden" name="clientharbor_page[id]" value="<?php echo esc_attr( $clientharbor_values['id'] ); ?>">
		<?php wp_nonce_field( 'clientharbor_save_page' ); ?>
		<div class="clientharbor-editor-main clientharbor-editor-panel">
			<h3><?php echo esc_html( 0 < $clientharbor_values['id'] ? __( 'Edit Admin Page', 'clientharbor' ) : __( 'Add Admin Page', 'clientharbor' ) ); ?></h3>
			<p class="clientharbor-field"><label for="clientharbor-page-title"><?php esc_html_e( 'Title', 'clientharbor' ); ?></label><input id="clientharbor-page-title" name="clientharbor_page[title]" type="text" value="<?php echo esc_attr( $clientharbor_values['title'] ); ?>" required maxlength="160"></p>
			<p class="clientharbor-field"><label for="clientharbor-page-slug"><?php esc_html_e( 'Page slug', 'clientharbor' ); ?></label><input id="clientharbor-page-slug" name="clientharbor_page[slug]" type="text" value="<?php echo esc_attr( $clientharbor_values['slug'] ); ?>" required pattern="[a-z0-9]+(?:-[a-z0-9]+)*" maxlength="80" aria-describedby="clientharbor-page-slug-help"><span id="clientharbor-page-slug-help" class="description"><?php esc_html_e( 'Use a unique name with lowercase letters, numbers and hyphens. This keeps the page’s admin destination recognizable.', 'clientharbor' ); ?></span></p>
			<?php if ( 0 === $clientharbor_values['id'] ) : ?>
				<p class="clientharbor-field"><label for="clientharbor-page-copy"><?php esc_html_e( 'Copy content from an existing layout', 'clientharbor' ); ?></label><select id="clientharbor-page-copy" name="clientharbor_page[source_id]"><option value="0"><?php esc_html_e( 'Start with empty content', 'clientharbor' ); ?></option>
				<?php foreach ( array_merge( clientharbor_get_records( 'dashboard' ), clientharbor_get_records( 'page' ) ) as $clientharbor_source ) : ?>
					<?php if ( in_array( $clientharbor_source['content_mode'], array( 'blocks', 'elementor' ), true ) ) : ?>
						<option value="<?php echo esc_attr( $clientharbor_source['id'] ); ?>"><?php echo esc_html( $clientharbor_source['title'] . ' (' . $clientharbor_modes[ $clientharbor_source['content_mode'] ] . ')' ); ?></option>
					<?php endif; ?>
				<?php endforeach; ?>
				</select><span class="description"><?php esc_html_e( 'Copies the original content into a new inactive page. The source, its audience and its assignments are unchanged. The copied editor takes precedence over the editor choice below.', 'clientharbor' ); ?></span></p>
			<?php endif; ?>
			<p class="clientharbor-field"><label for="clientharbor-page-mode"><?php esc_html_e( 'Content editor', 'clientharbor' ); ?></label><select id="clientharbor-page-mode" name="clientharbor_page[content_mode]" data-clientharbor-mode-control>
			<?php foreach ( $clientharbor_modes as $clientharbor_mode => $clientharbor_label ) : ?>
				<option value="<?php echo esc_attr( $clientharbor_mode ); ?>" <?php selected( $clientharbor_values['content_mode'], $clientharbor_mode ); ?>><?php echo esc_html( $clientharbor_label ); ?></option>
			<?php endforeach; ?>
			</select><span class="description"><?php esc_html_e( 'Save the page before opening its original editor. Create a new page when changing editors would replace existing source.', 'clientharbor' ); ?></span></p>
			<div data-clientharbor-mode="blocks elementor" class="clientharbor-content-actions">
				<?php if ( 0 < $clientharbor_values['id'] ) : ?>
					<?php if ( 'blocks' === $clientharbor_values['content_mode'] ) : ?>
						<a class="button button-secondary" href="<?php echo esc_url( get_edit_post_link( $clientharbor_values['id'], 'raw' ) ); ?>"><?php esc_html_e( 'Edit in WordPress', 'clientharbor' ); ?></a>
					<?php elseif ( 'elementor' === $clientharbor_values['content_mode'] && clientharbor_elementor_available() ) : ?>
						<a class="button button-secondary" href="<?php echo esc_url( clientharbor_elementor_edit_url( $clientharbor_values['id'] ) ); ?>"><?php esc_html_e( 'Edit with Elementor', 'clientharbor' ); ?></a>
					<?php endif; ?>
					<a class="button" href="<?php echo esc_url( clientharbor_editor_preview_url( $clientharbor_values['id'] ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Preview saved content', 'clientharbor' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'clientharbor' ); ?></span></a>
				<?php else : ?>
					<p><?php esc_html_e( 'Save this page to create its private content record and enable the editor.', 'clientharbor' ); ?></p>
				<?php endif; ?>
				<p data-clientharbor-mode="blocks" class="description"><?php esc_html_e( 'Use paragraphs, headings, lists, images, linked buttons, columns, groups, local video and [clientharbor_support_form].', 'clientharbor' ); ?></p>
				<?php if ( ! clientharbor_elementor_available() ) : ?>
					<p data-clientharbor-mode="elementor" class="notice notice-warning"><?php esc_html_e( 'Enable Elementor to edit or display this layout. Original source and page settings are retained.', 'clientharbor' ); ?> <a href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>"><?php esc_html_e( 'Manage plugins', 'clientharbor' ); ?></a></p>
				<?php endif; ?>
			</div>
			<p data-clientharbor-mode="html" class="clientharbor-field"><label for="clientharbor-page-html"><?php esc_html_e( 'HTML content', 'clientharbor' ); ?></label><textarea id="clientharbor-page-html" name="clientharbor_page[content]" rows="12" <?php disabled( 'html' !== $clientharbor_values['content_mode'] ); ?>><?php echo esc_textarea( $clientharbor_values['content'] ); ?></textarea><span class="description"><?php esc_html_e( 'Use safe page content. Executable custom code belongs to the separate privileged controls.', 'clientharbor' ); ?></span></p>
			<p data-clientharbor-mode="link frame" class="clientharbor-field"><label for="clientharbor-page-destination"><?php esc_html_e( 'Destination URL', 'clientharbor' ); ?></label><input id="clientharbor-page-destination" name="clientharbor_page[destination]" type="text" value="<?php echo esc_attr( $clientharbor_values['destination'] ); ?>" aria-describedby="clientharbor-destination-help"><span id="clientharbor-destination-help" class="description"><?php esc_html_e( 'A link keeps the destination’s own permissions. Embedded pages always offer a direct link when the destination refuses a frame.', 'clientharbor' ); ?></span></p>
		</div>
		<div class="clientharbor-editor-sidebar">
			<fieldset class="clientharbor-editor-panel"><legend><?php esc_html_e( 'Audience and state', 'clientharbor' ); ?></legend>
				<label class="clientharbor-check"><input type="checkbox" name="clientharbor_page[active]" value="1" <?php checked( $clientharbor_values['active'] ); ?>> <?php esc_html_e( 'Active page', 'clientharbor' ); ?></label>
				<p class="description"><?php esc_html_e( 'An inactive page remains private and does not appear in client navigation.', 'clientharbor' ); ?></p>
				<label class="clientharbor-check"><input type="checkbox" name="clientharbor_page[all]" value="1" <?php checked( $clientharbor_values['audience']['all'] ); ?>> <?php esc_html_e( 'All authenticated users', 'clientharbor' ); ?></label>
				<p class="description"><?php esc_html_e( 'Otherwise select roles, users, or both. When both are selected, the user must match both groups. An empty audience grants no access.', 'clientharbor' ); ?></p>
				<div class="clientharbor-role-choices">
				<?php foreach ( $clientharbor_roles as $clientharbor_role => $clientharbor_label ) : ?>
					<label class="clientharbor-check"><input type="checkbox" name="clientharbor_page[roles][]" value="<?php echo esc_attr( $clientharbor_role ); ?>" <?php checked( in_array( $clientharbor_role, $clientharbor_values['audience']['roles'], true ) ); ?>> <?php echo esc_html( translate_user_role( $clientharbor_label ) ); ?></label>
				<?php endforeach; ?>
				</div>
				<p class="clientharbor-field"><label for="clientharbor-page-users"><?php esc_html_e( 'Individual users', 'clientharbor' ); ?></label><select id="clientharbor-page-users" name="clientharbor_page[users][]" multiple size="5">
				<?php foreach ( $clientharbor_users as $clientharbor_user ) : ?>
					<option value="<?php echo esc_attr( $clientharbor_user->ID ); ?>" <?php selected( in_array( (int) $clientharbor_user->ID, $clientharbor_values['audience']['users'], true ) ); ?>><?php echo esc_html( $clientharbor_user->display_name ); ?></option>
				<?php endforeach; ?>
				</select></p>
			</fieldset>
			<fieldset class="clientharbor-editor-panel"><legend><?php esc_html_e( 'Menu placement', 'clientharbor' ); ?></legend>
				<p class="clientharbor-field"><label for="clientharbor-page-parent"><?php esc_html_e( 'Location', 'clientharbor' ); ?></label><select id="clientharbor-page-parent" name="clientharbor_page[menu_parent]">
				<?php if ( ! isset( $clientharbor_parents[ $clientharbor_values['menu_parent'] ] ) ) : ?>
					<option value="<?php echo esc_attr( $clientharbor_values['menu_parent'] ); ?>" selected><?php esc_html_e( 'Selected parent unavailable — use top-level fallback', 'clientharbor' ); ?></option>
				<?php endif; ?>
				<?php foreach ( $clientharbor_parents as $clientharbor_parent => $clientharbor_label ) : ?>
					<option value="<?php echo esc_attr( $clientharbor_parent ); ?>" <?php selected( $clientharbor_values['menu_parent'], $clientharbor_parent ); ?>><?php echo esc_html( $clientharbor_label ); ?></option>
				<?php endforeach; ?>
				</select><span class="description"><?php esc_html_e( 'If the selected parent is unavailable to a viewer, the page uses its own top-level menu.', 'clientharbor' ); ?></span></p>
				<p class="clientharbor-field"><label for="clientharbor-page-position"><?php esc_html_e( 'Menu position', 'clientharbor' ); ?></label><input id="clientharbor-page-position" name="clientharbor_page[menu_position]" type="number" min="1" max="999" value="<?php echo esc_attr( $clientharbor_values['menu_position'] ); ?>"></p>
				<p class="clientharbor-field"><label for="clientharbor-page-icon"><?php esc_html_e( 'Dashicon class', 'clientharbor' ); ?></label><input id="clientharbor-page-icon" name="clientharbor_page[icon]" type="text" pattern="dashicons-[a-z0-9\-]+" value="<?php echo esc_attr( $clientharbor_values['icon'] ); ?>"><span class="description"><?php esc_html_e( 'For example, dashicons-admin-page or dashicons-welcome-learn-more.', 'clientharbor' ); ?></span></p>
			</fieldset>
			<fieldset class="clientharbor-editor-panel"><legend><?php esc_html_e( 'Page display', 'clientharbor' ); ?></legend>
				<label class="clientharbor-check"><input type="checkbox" name="clientharbor_page[full_width]" value="1" <?php checked( $clientharbor_values['full_width'] ); ?>> <?php esc_html_e( 'Use full available width', 'clientharbor' ); ?></label>
				<label class="clientharbor-check"><input type="checkbox" name="clientharbor_page[hide_title]" value="1" <?php checked( $clientharbor_values['hide_title'] ); ?>> <?php esc_html_e( 'Hide the page title', 'clientharbor' ); ?></label>
				<label class="clientharbor-check"><input type="checkbox" name="clientharbor_page[hide_notices]" value="1" <?php checked( $clientharbor_values['hide_notices'] ); ?>> <?php esc_html_e( 'Hide informational and success notices', 'clientharbor' ); ?></label>
				<p class="description"><?php esc_html_e( 'Errors and important warnings remain visible.', 'clientharbor' ); ?></p>
				<p class="clientharbor-field"><label for="clientharbor-page-margin"><?php esc_html_e( 'Content padding (pixels)', 'clientharbor' ); ?></label><input id="clientharbor-page-margin" name="clientharbor_page[margin]" type="number" min="0" max="96" value="<?php echo esc_attr( $clientharbor_values['margin'] ); ?>"></p>
			</fieldset>
			<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save Changes', 'clientharbor' ); ?></button><span class="clientharbor-dirty" role="status" hidden><?php esc_html_e( 'Unsaved changes', 'clientharbor' ); ?></span></p>
		</div>
		<input type="hidden" name="clientharbor_form_complete" value="1">
	</form>
	<?php if ( 0 < $clientharbor_values['id'] ) : ?>
		<form class="clientharbor-page-delete" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"><input type="hidden" name="action" value="clientharbor_delete_page"><input type="hidden" name="record_id" value="<?php echo esc_attr( $clientharbor_values['id'] ); ?>"><?php wp_nonce_field( 'clientharbor_delete_page' ); ?><label><input type="checkbox" name="clientharbor_confirm" value="1" required> <?php esc_html_e( 'Move this admin page to Trash and remove its client destination.', 'clientharbor' ); ?></label> <button class="button" type="submit"><?php esc_html_e( 'Delete Admin Page', 'clientharbor' ); ?></button></form>
	<?php endif; ?>
</div>