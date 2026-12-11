<?php
/**
 * Plugin Name: ClientHarbor
 * Plugin URI: https://codecanyon.net/user/webdesigntrade
 * Description: Build focused client dashboards, admin pages and branded WordPress workspaces.
 * Version: 1.0.0
 * Requires at least: 7.2
 * Requires PHP: 8.3
 * Author: Eduardo Silveira Rios
 * Author URI: https://codecanyon.net/user/webdesigntrade
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: clientharbor
 * Domain Path: /languages
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CLIENTHARBOR_VERSION', '1.0.0' );
define( 'CLIENTHARBOR_FILE', __FILE__ );
define( 'CLIENTHARBOR_PATH', plugin_dir_path( __FILE__ ) );
define( 'CLIENTHARBOR_URL', plugin_dir_url( __FILE__ ) );

require_once CLIENTHARBOR_PATH . 'includes/core.php';

$clientharbor_files = array(
	'includes/modules/tokens.php',
	'includes/modules/branding.php',
	'includes/modules/login.php',
	'includes/modules/routes.php',
	'includes/modules/code.php',
	'includes/modules/support.php',
	'includes/modules/help.php',
	'includes/modules/email-wrapper.php',
	'includes/modules/smtp.php',
	'includes/modules/mail-log.php',
	'includes/modules/editor.php',
	'includes/modules/admin-pages.php',
	'includes/builders/elementor.php',
	'includes/modules/data.php',
	'includes/modules/tools.php',
	'includes/modules/demos.php',
	'includes/modules/navigation.php',
	'includes/modules/toolbar.php',
	'includes/modules/productivity.php',
	'includes/modules/search.php',
	'includes/modules/text.php',
	'includes/modules/widgets.php',
	'includes/modules/personalization.php',
	'includes/modules/dashboard.php',
	'includes/modules/portability.php',
	'admin/shell.php',
);

foreach ( $clientharbor_files as $clientharbor_relative_file ) {
	if ( is_readable( CLIENTHARBOR_PATH . $clientharbor_relative_file ) ) {
		require_once CLIENTHARBOR_PATH . $clientharbor_relative_file;
	}
}
unset( $clientharbor_files, $clientharbor_relative_file );

register_activation_hook( __FILE__, 'clientharbor_activate' );
register_deactivation_hook( __FILE__, 'clientharbor_deactivate' );
