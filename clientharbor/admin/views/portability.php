<?php
/**
 * Selective workspace export and explicit import preview.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

$clientharbor_portability_modules      = clientharbor_portability_modules();
$clientharbor_portability_records      = array_merge( clientharbor_get_records( 'dashboard' ), clientharbor_get_records( 'page' ) );
$clientharbor_portability_feedback_key = 'clientharbor_portability_feedback_' . get_current_user_id();
$clientharbor_portability_feedback     = get_transient( $clientharbor_portability_feedback_key );
if ( is_array( $clientharbor_portability_feedback ) ) {
	echo '<div class="notice ' . ( $clientharbor_portability_feedback['error'] ? 'notice-error' : 'notice-success' ) . '"><p>' . esc_html( $clientharbor_portability_feedback['message'] ) . '</p></div>';
	delete_transient( $clientharbor_portability_feedback_key );
}
$clientharbor_portability_ticket = filter_input( INPUT_GET, 'preview', FILTER_UNSAFE_RAW );
$clientharbor_portability_state  = is_string( $clientharbor_portability_ticket ) && preg_match( '/^[a-zA-Z0-9]{24}$/D', $clientharbor_portability_ticket ) ? get_transient( 'clientharbor_import_' . get_current_user_id() . '_' . $clientharbor_portability_ticket ) : false;
?>
<div class="clientharbor-portability">
	<section class="clientharbor-panel">
		<h2><?php esc_html_e( 'Export selected workspace', 'clientharbor' ); ?></h2>
		<p><?php esc_html_e( 'Choose configuration groups and owned content. JSON includes selected original layouts and references. It excludes SMTP credentials, mail history, account passwords, sessions and generated builder files. Media files are not copied.', 'clientharbor' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="clientharbor_portability">
			<input type="hidden" name="operation" value="export">
			<?php wp_nonce_field( 'clientharbor_portability' ); ?>
			<fieldset><legend><strong><?php esc_html_e( 'Settings groups', 'clientharbor' ); ?></strong></legend>
				<?php foreach ( $clientharbor_portability_modules as $clientharbor_portability_module => $clientharbor_portability_label ) : ?>
					<p><label><input type="checkbox" name="settings[]" value="<?php echo esc_attr( $clientharbor_portability_module ); ?>" <?php checked( 'code' !== $clientharbor_portability_module ); ?>> <?php echo esc_html( $clientharbor_portability_label ); ?></label></p>
				<?php endforeach; ?>
			</fieldset>
			<fieldset><legend><strong><?php esc_html_e( 'Dashboards and admin pages', 'clientharbor' ); ?></strong></legend>
				<?php if ( ! $clientharbor_portability_records ) : ?>
					<p><?php esc_html_e( 'Create a dashboard or admin page to include original content.', 'clientharbor' ); ?></p>
				<?php endif; ?>
				<?php foreach ( $clientharbor_portability_records as $clientharbor_portability_record ) : ?>
					<p><label><input type="checkbox" name="records[]" value="<?php echo esc_attr( $clientharbor_portability_record['slug'] ); ?>"> <?php echo esc_html( $clientharbor_portability_record['title'] . ' — ' . $clientharbor_portability_record['slug'] ); ?></label></p>
				<?php endforeach; ?>
			</fieldset>
			<?php submit_button( __( 'Download JSON', 'clientharbor' ) ); ?>
			<input type="hidden" name="clientharbor_form_complete" value="1">
		</form>
	</section>
	<section class="clientharbor-panel">
		<h2><?php esc_html_e( 'Import and preview', 'clientharbor' ); ?></h2>
		<p><?php esc_html_e( 'Load a JSON file or paste its contents. Preview validates selected content before any workspace change. Existing slugs can be updated or skipped; importing never deletes other workspace items or creates users, roles or media.', 'clientharbor' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="clientharbor_portability">
			<input type="hidden" name="operation" value="preview">
			<?php wp_nonce_field( 'clientharbor_portability' ); ?>
			<p><label for="clientharbor-portability-file"><?php esc_html_e( 'JSON file', 'clientharbor' ); ?></label><br><input id="clientharbor-portability-file" type="file" accept=".json,application/json"></p>
			<p><label for="clientharbor-portability-json"><?php esc_html_e( 'Workspace JSON', 'clientharbor' ); ?></label><br><textarea id="clientharbor-portability-json" name="workspace" rows="10" class="large-text code" required><?php echo is_array( $clientharbor_portability_state ) ? esc_textarea( wp_json_encode( $clientharbor_portability_state['payload'], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ) ) : ''; ?></textarea></p>
			<p id="clientharbor-portability-file-status" role="status"></p>
			<p><label for="clientharbor-portability-mode"><?php esc_html_e( 'Existing owned slugs', 'clientharbor' ); ?></label> <select id="clientharbor-portability-mode" name="mode"><option value="update" <?php selected( is_array( $clientharbor_portability_state ) ? $clientharbor_portability_state['mode'] : 'update', 'update' ); ?>><?php esc_html_e( 'Update selected existing items', 'clientharbor' ); ?></option><option value="skip" <?php selected( is_array( $clientharbor_portability_state ) ? $clientharbor_portability_state['mode'] : 'update', 'skip' ); ?>><?php esc_html_e( 'Skip existing items', 'clientharbor' ); ?></option></select></p>
			<?php if ( is_array( $clientharbor_portability_state ) ) : ?>
				<input type="hidden" name="choose_scopes" value="1">
				<fieldset><legend><strong><?php esc_html_e( 'Selected import scopes', 'clientharbor' ); ?></strong></legend>
					<?php foreach ( $clientharbor_portability_state['payload']['settings'] as $clientharbor_portability_module => $clientharbor_portability_values ) : ?>
						<p><label><input type="checkbox" name="settings[]" value="<?php echo esc_attr( $clientharbor_portability_module ); ?>" <?php checked( in_array( $clientharbor_portability_module, $clientharbor_portability_state['selection']['settings'], true ) ); ?>> <?php echo esc_html( $clientharbor_portability_modules[ $clientharbor_portability_module ] ); ?></label></p>
					<?php endforeach; ?>
					<?php foreach ( $clientharbor_portability_state['payload']['records'] as $clientharbor_portability_entry ) : ?>
						<p><label><input type="checkbox" name="records[]" value="<?php echo esc_attr( $clientharbor_portability_entry['record']['slug'] ); ?>" <?php checked( in_array( $clientharbor_portability_entry['record']['slug'], $clientharbor_portability_state['selection']['records'], true ) ); ?>> <?php echo esc_html( $clientharbor_portability_entry['record']['title'] . ' — ' . $clientharbor_portability_entry['record']['slug'] ); ?></label></p>
					<?php endforeach; ?>
				</fieldset>
				<?php
				$clientharbor_portability_users = get_users(
					array(
						'fields'  => array( 'ID', 'display_name', 'user_login' ),
						'orderby' => 'display_name',
					)
				);
				$clientharbor_portability_media = get_posts(
					array(
						'post_type'      => 'attachment',
						'post_mime_type' => array( 'image', 'video' ),
						'post_status'    => 'inherit',
						'numberposts'    => -1,
						'orderby'        => 'title',
						'order'          => 'ASC',
					)
				);
				?>
				<fieldset><legend><strong><?php esc_html_e( 'Explicit existing account mappings', 'clientharbor' ); ?></strong></legend>
					<p><?php esc_html_e( 'No source account ID is reused. Select an existing local account for every referenced person. Missing roles or accounts clear the affected audience and keep the affected content inactive.', 'clientharbor' ); ?></p>
					<?php foreach ( $clientharbor_portability_state['payload']['references']['users'] as $clientharbor_portability_reference_key => $clientharbor_portability_reference ) : ?>
						<p><label for="<?php echo esc_attr( 'clientharbor-map-' . $clientharbor_portability_reference_key ); ?>"><?php echo esc_html( $clientharbor_portability_reference['label'] ); ?></label> <select id="<?php echo esc_attr( 'clientharbor-map-' . $clientharbor_portability_reference_key ); ?>" name="<?php echo esc_attr( 'map_users[' . $clientharbor_portability_reference_key . ']' ); ?>"><option value="0"><?php esc_html_e( 'Unresolved — keep inactive', 'clientharbor' ); ?></option>
						<?php foreach ( $clientharbor_portability_users as $clientharbor_portability_user ) : ?>
							<option value="<?php echo esc_attr( $clientharbor_portability_user->ID ); ?>" <?php selected( $clientharbor_portability_state['mapping']['users'][ $clientharbor_portability_reference_key ] ?? 0, (int) $clientharbor_portability_user->ID ); ?>><?php echo esc_html( $clientharbor_portability_user->display_name . ' (' . $clientharbor_portability_user->user_login . ')' ); ?></option>
						<?php endforeach; ?></select></p>
					<?php endforeach; ?>
				</fieldset>
				<fieldset><legend><strong><?php esc_html_e( 'Existing local media mappings', 'clientharbor' ); ?></strong></legend>
					<p><?php esc_html_e( 'Media must already exist in this site’s Media Library. Missing files are cleared and affected content stays inactive. No remote file is fetched or copied.', 'clientharbor' ); ?></p>
					<?php foreach ( $clientharbor_portability_state['payload']['references']['media'] as $clientharbor_portability_reference_key => $clientharbor_portability_reference ) : ?>
						<p><label for="<?php echo esc_attr( 'clientharbor-map-' . $clientharbor_portability_reference_key ); ?>"><?php echo esc_html( $clientharbor_portability_reference['label'] ); ?></label> <select id="<?php echo esc_attr( 'clientharbor-map-' . $clientharbor_portability_reference_key ); ?>" name="<?php echo esc_attr( 'map_media[' . $clientharbor_portability_reference_key . ']' ); ?>"><option value="0"><?php esc_html_e( 'Unresolved — keep inactive', 'clientharbor' ); ?></option>
						<?php foreach ( $clientharbor_portability_media as $clientharbor_portability_image ) : ?>
							<option value="<?php echo esc_attr( $clientharbor_portability_image->ID ); ?>" <?php selected( $clientharbor_portability_state['mapping']['media'][ $clientharbor_portability_reference_key ] ?? 0, (int) $clientharbor_portability_image->ID ); ?>><?php echo esc_html( $clientharbor_portability_image->post_title . ' (#' . $clientharbor_portability_image->ID . ')' ); ?></option>
						<?php endforeach; ?></select></p>
					<?php endforeach; ?>
				</fieldset>
			<?php endif; ?>
			<?php submit_button( __( 'Validate and preview', 'clientharbor' ) ); ?>
			<input type="hidden" name="clientharbor_form_complete" value="1">
		</form>
	</section>
	<?php if ( is_array( $clientharbor_portability_state ) && is_array( $clientharbor_portability_state['plan'] ) ) : ?>
		<section class="clientharbor-panel">
			<h2><?php esc_html_e( 'Validated import preview', 'clientharbor' ); ?></h2>
			<p><?php esc_html_e( 'This result applies to the saved preview below. Editing the JSON, scope choices or mappings requires Validate and preview again. Preview expires after ten minutes. Changed target content requires a new preview.', 'clientharbor' ); ?></p>
			<table class="widefat striped"><caption class="screen-reader-text"><?php esc_html_e( 'Planned import outcomes', 'clientharbor' ); ?></caption><tbody>
				<?php
				foreach ( array(
					'create'     => __( 'Create owned items', 'clientharbor' ),
					'update'     => __( 'Update owned items', 'clientharbor' ),
					'settings'   => __( 'Replace selected settings groups', 'clientharbor' ),
					'skipped'    => __( 'Skipped scopes/items', 'clientharbor' ),
					'unresolved' => __( 'Affected items kept inactive for review', 'clientharbor' ),
				) as $clientharbor_portability_count_key => $clientharbor_portability_count_label ) :
					?>
					<tr><th scope="row"><?php echo esc_html( $clientharbor_portability_count_label ); ?></th><td><?php echo esc_html( $clientharbor_portability_state['plan']['counts'][ $clientharbor_portability_count_key ] ); ?></td></tr>
				<?php endforeach; ?>
			</tbody></table>
			<?php foreach ( $clientharbor_portability_state['plan']['warnings'] as $clientharbor_portability_warning ) : ?>
				<p class="notice notice-warning"><?php echo esc_html( $clientharbor_portability_warning ); ?></p>
			<?php endforeach; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="clientharbor_portability">
				<input type="hidden" name="operation" value="apply">
				<input type="hidden" name="ticket" value="<?php echo esc_attr( $clientharbor_portability_ticket ); ?>">
				<?php wp_nonce_field( 'clientharbor_portability' ); ?>
				<?php submit_button( __( 'Apply this validated preview', 'clientharbor' ) ); ?>
				<input type="hidden" name="clientharbor_form_complete" value="1">
			</form>
		</section>
	<?php endif; ?>
</div>
