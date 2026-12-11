<?php
/**
 * Advanced settings category panels with a complete no-script fallback.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

if ( ! clientharbor_can_manage() ) {
	exit;
}

$clientharbor_categories = array(
	'modules'           => __( 'Modules', 'clientharbor' ),
	'audience-recovery' => __( 'Audience & Recovery', 'clientharbor' ),
	'custom-code'       => __( 'Custom Code', 'clientharbor' ),
	'display-editing'   => __( 'Display & Editing', 'clientharbor' ),
	'email-privacy'     => __( 'Email & Privacy', 'clientharbor' ),
);
?>
<div class="clientharbor-page-heading"><h1><?php esc_html_e( 'Advanced', 'clientharbor' ); ?></h1><p><?php esc_html_e( 'Manage secondary settings by category. Changing category does not save your changes.', 'clientharbor' ); ?></p></div>
<div class="clientharbor-advanced" data-clientharbor-tabs>
	<div class="clientharbor-category-tabs" role="tablist" aria-label="<?php esc_attr_e( 'Advanced categories', 'clientharbor' ); ?>" hidden>
		<?php foreach ( $clientharbor_categories as $clientharbor_category => $clientharbor_label ) : ?>
			<button type="button" role="tab" id="clientharbor-tab-<?php echo esc_attr( $clientharbor_category ); ?>" aria-controls="clientharbor-panel-<?php echo esc_attr( $clientharbor_category ); ?>" aria-selected="false" tabindex="-1"><?php echo esc_html( $clientharbor_label ); ?></button>
		<?php endforeach; ?>
	</div>
	<?php foreach ( $clientharbor_categories as $clientharbor_category => $clientharbor_label ) : ?>
		<section class="clientharbor-panel clientharbor-category-panel" id="clientharbor-panel-<?php echo esc_attr( $clientharbor_category ); ?>" data-clientharbor-category="<?php echo esc_attr( $clientharbor_category ); ?>">
			<h2><?php echo esc_html( $clientharbor_label ); ?></h2>
			<?php
			$clientharbor_category_hook = 'clientharbor_render_advanced_' . $clientharbor_category;
			if ( has_action( $clientharbor_category_hook ) ) {
				/**
				 * Renders module-owned forms in an allowlisted Advanced category.
				 *
				 * Each callback owns a coherent protected form and its save scope.
				 *
				 * @since 1.0.0
				 */
				do_action( "clientharbor_render_advanced_{$clientharbor_category}" );
			} else {
				?>
				<p><?php esc_html_e( 'Settings in this category are currently unavailable. Your saved values have not been changed.', 'clientharbor' ); ?></p>
				<?php
			}
			?>
		</section>
	<?php endforeach; ?>
</div>