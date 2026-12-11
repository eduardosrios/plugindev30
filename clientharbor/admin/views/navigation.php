<?php
/**
 * Menu and toolbar editor inside the shared management shell.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;
if ( ! clientharbor_can_manage() ) {
	return;
}
$clientharbor_values  = clientharbor_get_form_values( 'navigation' );
$clientharbor_catalog = clientharbor_navigation_catalog();
$clientharbor_rules   = array();
foreach ( is_array( $clientharbor_values['rules'] ) ? $clientharbor_values['rules'] : array() as $clientharbor_rule ) {
	if ( is_array( $clientharbor_rule ) && isset( $clientharbor_rule['id'] ) ) {
		$clientharbor_rules[ $clientharbor_rule['id'] ] = array_replace( clientharbor_navigation_rule_defaults(), $clientharbor_rule );
	}
}
$clientharbor_parents = array( '' => __( 'Top level', 'clientharbor' ) );
foreach ( $clientharbor_catalog as $clientharbor_entry ) {
	if ( '' === $clientharbor_entry['parent'] ) {
		$clientharbor_parents[ $clientharbor_entry['id'] ] = $clientharbor_entry['label'];
	}
}
foreach ( $clientharbor_rules as $clientharbor_rule ) {
	if ( '' === $clientharbor_rule['parent'] && 'separator' !== $clientharbor_rule['type'] ) {
		$clientharbor_parents[ $clientharbor_rule['id'] ] = '' !== $clientharbor_rule['label'] ? $clientharbor_rule['label'] : $clientharbor_rule['id'];
	}
}
?>
<div class="clientharbor-page-heading"><h1><?php esc_html_e( 'Menus & Toolbar', 'clientharbor' ); ?></h1><p><?php esc_html_e( 'Organize the real destinations your clients can use. Visibility never grants WordPress permissions.', 'clientharbor' ); ?></p></div>
<section class="clientharbor-panel">
<h2><?php esc_html_e( 'Admin Menus', 'clientharbor' ); ?></h2>
<p><?php esc_html_e( 'Hide only changes navigation. Deny blocks direct requests to that admin destination; it does not change publishing capabilities or APIs. A hidden parent’s permitted children stay reachable. Tools always preserves manager recovery.', 'clientharbor' ); ?></p>
<?php
	clientharbor_settings_form_start( 'navigation', 'navigation' );
	clientharbor_navigation_checkbox( 'enabled', $clientharbor_values['enabled'], __( 'Enable menu changes', 'clientharbor' ) );
	clientharbor_navigation_audience_fields( 'audience', $clientharbor_values['audience'] );
	clientharbor_navigation_checkbox( 'except_managers', $clientharbor_values['except_managers'], __( 'Keep the normal menu for agency managers', 'clientharbor' ) );
	$clientharbor_accounts = array();
foreach ( get_users( array( 'fields' => array( 'ID', 'display_name', 'user_login' ) ) ) as $clientharbor_account ) {
	$clientharbor_accounts[ $clientharbor_account->ID ] = $clientharbor_account->display_name . ' (' . $clientharbor_account->user_login . ')';
}
	clientharbor_navigation_multiselect( 'except_users', $clientharbor_values['except_users'], $clientharbor_accounts, __( 'Exception accounts', 'clientharbor' ) );
	clientharbor_navigation_checkbox( 'allow_optout', $clientharbor_values['allow_optout'], __( 'Allow each account to opt out of presentation changes in Profile', 'clientharbor' ) );
	clientharbor_navigation_select(
		'layout',
		$clientharbor_values['layout'],
		array(
			'vertical'   => __( 'Vertical', 'clientharbor' ),
			'horizontal' => __( 'Horizontal', 'clientharbor' ),
		),
		__( 'Client admin menu layout', 'clientharbor' )
	);
	clientharbor_navigation_checkbox( 'folded', $clientharbor_values['folded'], __( 'Start the vertical menu folded', 'clientharbor' ) );
	clientharbor_navigation_select(
		'submenu_mode',
		$clientharbor_values['submenu_mode'],
		array(
			'default'   => __( 'Native behavior', 'clientharbor' ),
			'two-step'  => __( 'Two-step: first open, then follow the parent', 'clientharbor' ),
			'accordion' => __( 'Accordion: one submenu open at a time', 'clientharbor' ),
			'toggle'    => __( 'Toggle: keep other open submenus', 'clientharbor' ),
		),
		__( 'Submenu behavior', 'clientharbor' )
	);
	clientharbor_navigation_select(
		'parent_click',
		$clientharbor_values['parent_click'],
		array(
			'default'     => __( 'Keep the parent destination', 'clientharbor' ),
			'first-child' => __( 'Open the first permitted child', 'clientharbor' ),
			'toggle'      => __( 'Toggle the submenu', 'clientharbor' ),
		),
		__( 'Parent click action', 'clientharbor' )
	);
	clientharbor_navigation_select(
		'horizontal_display',
		$clientharbor_values['horizontal_display'],
		array(
			'both'  => __( 'Icons and text', 'clientharbor' ),
			'icons' => __( 'Icons with accessible names', 'clientharbor' ),
			'text'  => __( 'Text', 'clientharbor' ),
		),
		__( 'Horizontal menu labels', 'clientharbor' )
	);
	clientharbor_navigation_select(
		'account',
		$clientharbor_values['account'],
		array(
			'none'   => __( 'No extra account row', 'clientharbor' ),
			'avatar' => __( 'My avatar', 'clientharbor' ),
			'name'   => __( 'My display name', 'clientharbor' ),
			'email'  => __( 'My email address', 'clientharbor' ),
			'logout' => __( 'Log out link', 'clientharbor' ),
		),
		__( 'Account display in client menu', 'clientharbor' )
	);
	?>
<h3><?php esc_html_e( 'Registered Menus and Custom Entries', 'clientharbor' ); ?></h3>
<p><?php esc_html_e( 'Expand an entry to rename, hide, move or style it. Choose another top-level parent to demote a menu, or Top level to promote a child. Missing registered entries retain saved customizations until the destination returns.', 'clientharbor' ); ?></p>
<input type="hidden" name="clientharbor_settings[rules][]" value="">
<p><button type="button" class="button" data-clientharbor-sort="navigation"><?php esc_html_e( 'Sort alphabetically', 'clientharbor' ); ?></button></p>
<div class="clientharbor-repeat" data-clientharbor-kind="navigation">
<?php
	$clientharbor_rows  = array_values( $clientharbor_rules );
	$clientharbor_index = 0;
	usort( $clientharbor_rows, 'clientharbor_navigation_compare' );
foreach ( $clientharbor_rows as $clientharbor_rule ) {
	$clientharbor_original = isset( $clientharbor_catalog[ $clientharbor_rule['id'] ] ) ? $clientharbor_catalog[ $clientharbor_rule['id'] ]['label'] : ( 'native' === $clientharbor_rule['type'] ? __( 'Currently unavailable registered menu', 'clientharbor' ) : '' );
	clientharbor_navigation_rule_fields( $clientharbor_index++, $clientharbor_rule, $clientharbor_parents, $clientharbor_original );
}
?>
</div>
<details class="clientharbor-native-catalog"><summary><?php esc_html_e( 'Choose a Registered Menu to Customize', 'clientharbor' ); ?></summary><ul>
<?php foreach ( $clientharbor_catalog as $clientharbor_entry ) : ?>
<li><span><?php echo esc_html( $clientharbor_entry['label'] . ' — ' . $clientharbor_entry['target'] ); ?></span> <button type="button" class="button" data-clientharbor-native="<?php echo esc_attr( $clientharbor_entry['id'] ); ?>"><?php esc_html_e( 'Customize', 'clientharbor' ); ?></button><template id="clientharbor-template-<?php echo esc_attr( $clientharbor_entry['id'] ); ?>">
	<?php
	clientharbor_navigation_rule_fields(
		'__index__',
		array_replace(
			clientharbor_navigation_rule_defaults(),
			array(
				'id'              => $clientharbor_entry['id'],
				'source'          => $clientharbor_entry['id'],
				'type'            => 'native',
				'target'          => $clientharbor_entry['target'],
				'original_parent' => $clientharbor_entry['original_parent'],
				'parent'          => $clientharbor_entry['parent'],
				'order'           => $clientharbor_entry['order'],
				'icon'            => $clientharbor_entry['icon'],
			)
		),
		$clientharbor_parents,
		$clientharbor_entry['label']
	);
	?>
			</template></li>
<?php endforeach; ?>
</ul></details>
<button type="button" class="button" data-clientharbor-add="navigation"><?php esc_html_e( 'Add Menu Entry', 'clientharbor' ); ?></button>
<template id="clientharbor-template-navigation"><?php clientharbor_navigation_rule_fields( '__index__', clientharbor_navigation_rule_defaults(), $clientharbor_parents ); ?></template>
<?php clientharbor_settings_form_end( __( 'Save Menu Changes', 'clientharbor' ) ); ?>
</section>
<section class="clientharbor-panel">
<h2><?php esc_html_e( 'Toolbar', 'clientharbor' ); ?></h2>
<p><?php esc_html_e( 'Edit supported registered toolbar items or add nested links. Parent IDs are shown with registered entries. These changes never alter theme menu locations.', 'clientharbor' ); ?></p>
<?php
	$clientharbor_toolbar = clientharbor_get_form_values( 'toolbar' );
	clientharbor_settings_form_start( 'toolbar', 'navigation' );
	clientharbor_navigation_checkbox( 'enabled', $clientharbor_toolbar['enabled'], __( 'Enable toolbar changes', 'clientharbor' ) );
	clientharbor_navigation_audience_fields( 'audience', $clientharbor_toolbar['audience'] );
	clientharbor_navigation_checkbox( 'except_managers', $clientharbor_toolbar['except_managers'], __( 'Keep the normal toolbar for agency managers', 'clientharbor' ) );
	clientharbor_navigation_checkbox( 'public', $clientharbor_toolbar['public'], __( 'Also apply to the authenticated public-site toolbar', 'clientharbor' ) );
	clientharbor_navigation_checkbox( 'hide_toolbar', $clientharbor_toolbar['hide_toolbar'], __( 'Hide the toolbar for the selected audience', 'clientharbor' ) );
	clientharbor_navigation_checkbox( 'agency_logo', $clientharbor_toolbar['agency_logo'], __( 'Show the configured agency toolbar logo', 'clientharbor' ) );
	$clientharbor_toolbar_rows = array();
foreach ( is_array( $clientharbor_toolbar['items'] ) ? $clientharbor_toolbar['items'] : array() as $clientharbor_item ) {
	if ( is_array( $clientharbor_item ) && isset( $clientharbor_item['id'] ) ) {
		$clientharbor_toolbar_rows[ $clientharbor_item['id'] ] = $clientharbor_item;
	}
}
foreach ( isset( $GLOBALS['clientharbor_toolbar_catalog'] ) ? $GLOBALS['clientharbor_toolbar_catalog'] : array() as $clientharbor_node ) {
	if ( ! isset( $clientharbor_toolbar_rows[ $clientharbor_node->id ] ) ) {
		$clientharbor_toolbar_rows[ $clientharbor_node->id ] = array(
			'id'      => $clientharbor_node->id,
			'source'  => $clientharbor_node->id,
			'label'   => '',
			'parent'  => $clientharbor_node->parent ? $clientharbor_node->parent : '',
			'url'     => '',
			'hidden'  => false,
			'new_tab' => false,
			'order'   => count( $clientharbor_toolbar_rows ) * 10,
		);
	}
}
?>
<input type="hidden" name="clientharbor_settings[items][]" value="">
<div class="clientharbor-repeat" data-clientharbor-kind="toolbar">
<?php
	$clientharbor_index = 0;
	usort( $clientharbor_toolbar_rows, 'clientharbor_navigation_compare' );
foreach ( $clientharbor_toolbar_rows as $clientharbor_item ) {
	clientharbor_navigation_toolbar_row( $clientharbor_index++, $clientharbor_item );
}
?>
</div>
<button type="button" class="button" data-clientharbor-add="toolbar"><?php esc_html_e( 'Add Toolbar Link', 'clientharbor' ); ?></button>
<template id="clientharbor-template-toolbar">
<?php
clientharbor_navigation_toolbar_row(
	'__index__',
	array(
		'id'      => '',
		'source'  => '',
		'label'   => '',
		'parent'  => '',
		'url'     => '',
		'hidden'  => false,
		'new_tab' => false,
		'order'   => 0,
	)
);
?>
</template>
<?php clientharbor_settings_form_end( __( 'Save Toolbar Changes', 'clientharbor' ) ); ?>
</section>
