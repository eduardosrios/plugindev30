<?php
/**
 * Shared management navigation, shell and scoped admin assets.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Returns the canonical ordered management destinations.
 *
 * @since 1.0.0
 *
 * @return array[] Section-keyed navigation entries with label, URL and external state.
 */
function clientharbor_navigation() {
	$sections   = array(
		'dashboards'   => __( 'Dashboards', 'clientharbor' ),
		'admin-pages'  => __( 'Admin Pages', 'clientharbor' ),
		'navigation'   => __( 'Menus & Toolbar', 'clientharbor' ),
		'branding'     => __( 'Branding', 'clientharbor' ),
		'experience'   => __( 'Client Experience', 'clientharbor' ),
		'advanced'     => __( 'Advanced', 'clientharbor' ),
		'tools'        => __( 'Tools', 'clientharbor' ),
		'portability'  => __( 'Export/Import', 'clientharbor' ),
		'instructions' => __( 'Instructions', 'clientharbor' ),
	);
	$navigation = array();
	foreach ( $sections as $section => $label ) {
		$navigation[ $section ] = array(
			'section'  => $section,
			'label'    => $label,
			'url'      => clientharbor_admin_url( $section ),
			'external' => false,
		);
	}
	$navigation['support'] = array(
		'section'  => 'support',
		'label'    => __( 'Support', 'clientharbor' ),
		'url'      => 'https://codecanyon.net/user/webdesigntrade',
		'external' => true,
	);
	return $navigation;
}

/**
 * Registers the product-owned parent and matching child destinations.
 *
 * @since 1.0.0
 */
function clientharbor_register_admin_menu() {
	add_menu_page(
		__( 'ClientHarbor', 'clientharbor' ),
		__( 'ClientHarbor', 'clientharbor' ),
		'manage_options',
		'clientharbor-dashboards',
		'clientharbor_render_admin_shell',
		'dashicons-layout',
		58
	);
	foreach ( clientharbor_navigation() as $entry ) {
		add_submenu_page(
			'clientharbor-dashboards',
			$entry['label'],
			$entry['label'],
			'manage_options',
			$entry['external'] ? $entry['url'] : 'clientharbor-' . $entry['section'],
			$entry['external'] ? '' : 'clientharbor_render_admin_shell'
		);
	}
}
add_action( 'admin_menu', 'clientharbor_register_admin_menu' );

/**
 * Gets an allowlisted management section from the current screen identity.
 *
 * @since 1.0.0
 *
 * @return string Section key, or an empty string on another screen.
 */
function clientharbor_current_admin_section() {
	$screen = get_current_screen();
	if ( ! $screen || ! is_string( $screen->id ) ) {
		return '';
	}
	foreach ( clientharbor_navigation() as $section => $entry ) {
		if ( $entry['external'] ) {
			continue;
		}
		$suffix = '_page_clientharbor-' . $section;
		if ( str_ends_with( $screen->id, $suffix ) ) {
			return $section;
		}
	}
	return '';
}

/**
 * Loads shell assets only on the owned management screens.
 *
 * @since 1.0.0
 */
function clientharbor_enqueue_shell_assets() {
	if ( ! clientharbor_can_manage() || '' === clientharbor_current_admin_section() ) {
		return;
	}
	wp_enqueue_style( 'clientharbor-shell', CLIENTHARBOR_URL . 'assets/admin/shell.css', array(), CLIENTHARBOR_VERSION );
	wp_enqueue_script( 'clientharbor-shell', CLIENTHARBOR_URL . 'assets/admin/shell.js', array(), CLIENTHARBOR_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'clientharbor_enqueue_shell_assets' );

/**
 * Gives the owned Support sidebar destination a safe new-tab behavior.
 *
 * This tiny script touches only the exact product-owned Support anchor.
 *
 * @since 1.0.0
 */
function clientharbor_enqueue_sidebar_support() {
	if ( clientharbor_can_manage() ) {
		$config = clientharbor_asset_data(
			'sidebar',
			array( 'label' => __( 'Support (opens in a new tab)', 'clientharbor' ) )
		);
		if ( is_wp_error( $config ) ) {
			return;
		}
		wp_enqueue_script( 'clientharbor-sidebar', CLIENTHARBOR_URL . 'assets/admin/sidebar.js', array( 'clientharbor-config' ), CLIENTHARBOR_VERSION, true );
	}
}
add_action( 'admin_enqueue_scripts', 'clientharbor_enqueue_sidebar_support' );

/**
 * Renders the authorized shared shell and dispatches the selected page.
 *
 * @since 1.0.0
 */
function clientharbor_render_admin_shell() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You do not have permission to manage ClientHarbor.', 'clientharbor' ), esc_html__( 'Access denied', 'clientharbor' ), array( 'response' => 403 ) );
	}
	$section           = clientharbor_current_admin_section();
	$navigation        = clientharbor_navigation();
	$documentation_url = is_readable( CLIENTHARBOR_PATH . 'documentation/index.html' ) ? CLIENTHARBOR_URL . 'documentation/index.html' : $navigation['instructions']['url'];
	if ( ! isset( $navigation[ $section ] ) || $navigation[ $section ]['external'] ) {
		wp_die( esc_html__( 'This ClientHarbor page is unavailable.', 'clientharbor' ), esc_html__( 'Page unavailable', 'clientharbor' ), array( 'response' => 404 ) );
	}
	?>
	<div class="wrap clientharbor-admin" data-clientharbor-unsaved="<?php esc_attr_e( 'Unsaved changes', 'clientharbor' ); ?>" data-clientharbor-saving="<?php esc_attr_e( 'Saving...', 'clientharbor' ); ?>">
		<header class="clientharbor-header">
			<div class="clientharbor-header-identity">
				<img class="clientharbor-header-logo" src="<?php echo esc_url( CLIENTHARBOR_URL . 'assets/images/logo.png' ); ?>" width="44" height="44" alt="">
				<div><p class="clientharbor-product-title">ClientHarbor</p><p class="clientharbor-product-subtitle"><?php esc_html_e( 'Custom dashboards and admin pages for your clients.', 'clientharbor' ); ?></p></div>
			</div>
			<div class="clientharbor-header-actions">
				<a href="<?php echo esc_url( $documentation_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Docs', 'clientharbor' ); ?><span class="screen-reader-text"><?php esc_html_e( ' (opens in a new tab)', 'clientharbor' ); ?></span></a>
				<a href="<?php echo esc_url( $navigation['support']['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support', 'clientharbor' ); ?><span class="screen-reader-text"><?php esc_html_e( ' (opens in a new tab)', 'clientharbor' ); ?></span></a>
			</div>
		</header>
		<nav class="clientharbor-navigation" aria-label="<?php esc_attr_e( 'ClientHarbor', 'clientharbor' ); ?>">
			<?php foreach ( $navigation as $entry ) : ?>
				<a href="<?php echo esc_url( $entry['url'] ); ?>"
					<?php if ( $section === $entry['section'] ) : ?>
						aria-current="page"
					<?php endif; ?>
					<?php if ( $entry['external'] ) : ?>
						target="_blank" rel="noopener noreferrer"
					<?php endif; ?>
				>
					<?php echo esc_html( $entry['label'] ); ?>
					<?php if ( $entry['external'] ) : ?>
						<span class="screen-reader-text"><?php esc_html_e( ' (opens in a new tab)', 'clientharbor' ); ?></span>
					<?php endif; ?>
				</a>
			<?php endforeach; ?>
		</nav>
		<main class="clientharbor-main" id="clientharbor-main">
			<?php
			clientharbor_notice();
			if ( in_array( $section, array( 'advanced', 'tools', 'instructions' ), true ) ) {
				require CLIENTHARBOR_PATH . 'admin/views/' . $section . '.php';
			} elseif ( 'portability' === $section ) {
				?>
				<div class="clientharbor-page-heading"><h1><?php esc_html_e( 'Export/Import', 'clientharbor' ); ?></h1><p><?php esc_html_e( 'Transfer selected ClientHarbor settings and content with a review before changes are applied.', 'clientharbor' ); ?></p></div>
				<?php
				if ( has_action( 'clientharbor_render_portability' ) ) {
					/**
					 * Renders the protected configuration portability workflow.
					 *
					 * @since 1.0.0
					 */
					do_action( 'clientharbor_render_portability' );
				} else {
					clientharbor_unavailable_panel();
				}
			} else {
				$hook = 'clientharbor_render_' . $section;
				if ( has_action( $hook ) ) {
					/**
					 * Renders a selected primary management workflow.
					 *
					 * The section is one of the canonical management navigation keys.
					 *
					 * @since 1.0.0
					 */
					do_action( "clientharbor_render_{$section}" );
				} else {
					?>
					<div class="clientharbor-page-heading"><h1><?php echo esc_html( $navigation[ $section ]['label'] ); ?></h1></div>
					<?php
					clientharbor_unavailable_panel();
				}
			}
			?>
		</main>
		<footer class="clientharbor-credits">
			<p class="description">
				<?php
				printf(
					/* translators: 1: linked icon author, 2: linked icon library. */
					esc_html__( 'Dashboard icon designed by %1$s from %2$s.', 'clientharbor' ),
					'<a href="' . esc_url( 'https://www.flaticon.com/authors/reion' ) . '" target="_blank" rel="noopener noreferrer">Reion<span class="screen-reader-text">' . esc_html__( ' (opens in a new tab)', 'clientharbor' ) . '</span></a>',
					'<a href="' . esc_url( 'https://www.flaticon.com/free-icon/dashboard_12379890' ) . '" target="_blank" rel="noopener noreferrer">Flaticon<span class="screen-reader-text">' . esc_html__( ' (opens in a new tab)', 'clientharbor' ) . '</span></a>'
				);
				?>
				<a href="<?php echo esc_url( CLIENTHARBOR_URL . 'assets/credits.txt' ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Asset credits', 'clientharbor' ); ?><span class="screen-reader-text"><?php esc_html_e( ' (opens in a new tab)', 'clientharbor' ); ?></span></a>
			</p>
		</footer>
	</div>
	<?php
}

/**
 * Explains a missing workflow without exposing an inert success action.
 *
 * @since 1.0.0
 */
function clientharbor_unavailable_panel() {
	?>
	<div class="clientharbor-panel"><p><?php esc_html_e( 'This workflow is currently unavailable. Your saved configuration has not been changed.', 'clientharbor' ); ?></p></div>
	<?php
}