<?php
/**
 * Four explicit inactive examples in the existing owned content records.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Defines exactly two dashboard and two native admin-page examples.
 *
 * @since 1.0.0
 * @return array Stable example keys mapped to ordinary typed content records.
 */
function clientharbor_demo_definitions() {
	$profile = admin_url( 'profile.php' );
	$posts   = admin_url( 'edit.php' );
	$first   = '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Welcome to your workspace', 'clientharbor' ) . '</h2><!-- /wp:heading -->' . "\n";
	$first  .= '<!-- wp:paragraph --><p>' . esc_html__( 'Start by reviewing your profile. Your agency can add the dashboard, shortcuts and guidance that fit your responsibilities.', 'clientharbor' ) . '</p><!-- /wp:paragraph -->' . "\n";
	$first  .= '<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . esc_url( $profile ) . '">' . esc_html__( 'Review your profile', 'clientharbor' ) . '</a></div><!-- /wp:button --></div><!-- /wp:buttons -->';
	$second  = '<!-- wp:heading --><h2 class="wp-block-heading">' . esc_html__( 'Contact your agency', 'clientharbor' ) . '</h2><!-- /wp:heading -->' . "\n";
	$second .= '<!-- wp:paragraph --><p>' . esc_html__( 'Describe the task you need help with and include the page or setting involved. Your agency must configure the support recipient before this example is activated.', 'clientharbor' ) . '</p><!-- /wp:paragraph -->' . "\n";
	$second .= '<!-- wp:shortcode -->[clientharbor_support_form]<!-- /wp:shortcode -->';
	return array(
		'welcome-dashboard'    => array(
			'kind'         => 'dashboard',
			'slug'         => 'demo-client-welcome',
			'title'        => __( 'Demo – Client Welcome', 'clientharbor' ),
			'content_mode' => 'widgets',
			'widgets'      => array(
				array(
					'id'      => 'demo-welcome-message',
					'type'    => 'text',
					'title'   => __( 'Start here', 'clientharbor' ),
					'content' => __( 'Welcome to your client workspace. Review your profile and use the guidance your agency provides.', 'clientharbor' ),
					'url'     => '',
				),
				array(
					'id'      => 'demo-welcome-profile',
					'type'    => 'link',
					'title'   => __( 'Your profile', 'clientharbor' ),
					'content' => '',
					'url'     => $profile,
				),
			),
		),
		'publishing-dashboard' => array(
			'kind'         => 'dashboard',
			'slug'         => 'demo-publishing-shortcuts',
			'title'        => __( 'Demo – Publishing Shortcuts', 'clientharbor' ),
			'content_mode' => 'widgets',
			'widgets'      => array(
				array(
					'id'      => 'demo-publishing-guidance',
					'type'    => 'text',
					'title'   => __( 'Prepare your next update', 'clientharbor' ),
					'content' => __( 'Review existing posts before publishing an update. Choose an audience with the WordPress publishing permissions required by the shortcut.', 'clientharbor' ),
					'url'     => '',
				),
				array(
					'id'      => 'demo-publishing-posts',
					'type'    => 'link',
					'title'   => __( 'Review posts', 'clientharbor' ),
					'content' => '',
					'url'     => $posts,
				),
			),
		),
		'getting-started-page' => array(
			'kind'         => 'page',
			'slug'         => 'demo-getting-started',
			'title'        => __( 'Demo – Getting Started', 'clientharbor' ),
			'content_mode' => 'blocks',
			'content'      => $first,
			'menu_parent'  => 'index.php',
		),
		'agency-help-page'     => array(
			'kind'         => 'page',
			'slug'         => 'demo-contact-agency',
			'title'        => __( 'Demo – Contact Your Agency', 'clientharbor' ),
			'content_mode' => 'blocks',
			'content'      => $second,
			'menu_parent'  => 'index.php',
		),
	);
}

/**
 * Finds a single exact marker-owned example without claiming another record.
 *
 * @since 1.0.0
 * @param string $key Stable defined example key.
 * @param array  $definition Typed built-in example values.
 * @return WP_Post|null|WP_Error Exact owned post, no existing post or a collision.
 */
function clientharbor_demo_find( $key, $definition ) {
	$ids    = get_posts(
		array(
			'post_type'   => 'clientharbor_layout',
			'post_status' => array( 'private', 'draft', 'trash' ),
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	);
	$marked = array();
	foreach ( $ids as $id ) {
		if ( get_post_meta( $id, '_clientharbor_demo', true ) === $key ) {
			$post = get_post( $id );
			if ( $post ) {
				$marked[] = $post;
			}
			if ( 1 < count( $marked ) ) {
				break;
			}
		}
	}
	if ( 1 < count( $marked ) ) {
		return new WP_Error( 'clientharbor_demo_duplicate', __( 'More than one workspace item claims this example. No item will be overwritten.', 'clientharbor' ) );
	}
	$collision = get_page_by_path( $definition['slug'], OBJECT, 'clientharbor_layout' );
	if ( array() === $marked ) {
		return $collision ? new WP_Error( 'clientharbor_demo_collision', __( 'This example slug belongs to another workspace item. That item will be preserved.', 'clientharbor' ) ) : null;
	}
	$post = $marked[0];
	if ( $collision && $post->ID !== $collision->ID ) {
		return new WP_Error( 'clientharbor_demo_collision', __( 'An unrelated record uses this example slug. It will be preserved.', 'clientharbor' ) );
	}
	$expected_slug = $definition['slug'];
	$trashed_name  = $expected_slug . '__trashed';
	$trashed_slug  = 'trash' === $post->post_status && $post->post_name === $trashed_name && get_post_meta( $post->ID, '_wp_desired_post_slug', true ) === $expected_slug;
	if ( $expected_slug !== $post->post_name && ! $trashed_slug ) {
		return new WP_Error( 'clientharbor_demo_identity_changed', __( 'This example has a changed slug. It will be preserved rather than reset or removed.', 'clientharbor' ) );
	}
	if ( get_post_meta( $post->ID, '_clientharbor_demo', true ) !== $key ) {
		return new WP_Error( 'clientharbor_demo_marker', __( 'Example ownership could not be verified.', 'clientharbor' ) );
	}
	return $post;
}

/**
 * Plans the four explicit example operations without changing any records.
 *
 * @since 1.0.0
 * @param string $operation Install missing, reset owned or remove owned examples.
 * @return array|WP_Error Planned example rows or an invalid operation error.
 */
function clientharbor_demo_plan( $operation ) {
	if ( ! clientharbor_can_manage() || ! in_array( $operation, array( 'install', 'reset', 'remove' ), true ) ) {
		return new WP_Error( 'clientharbor_demo_forbidden', __( 'Choose an authorized example operation.', 'clientharbor' ) );
	}
	$plan = array();
	foreach ( clientharbor_demo_definitions() as $key => $definition ) {
		$post   = clientharbor_demo_find( $key, $definition );
		$action = 'skip';
		$reason = '';
		$id     = 0;
		if ( is_wp_error( $post ) ) {
			$reason = $post->get_error_message();
		} elseif ( null === $post ) {
			$action = 'remove' === $operation ? 'skip' : 'create';
			$reason = 'remove' === $operation ? __( 'Not installed.', 'clientharbor' ) : __( 'Create as an inactive example.', 'clientharbor' );
		} else {
			$id = (int) $post->ID;
			if ( 'trash' === $post->post_status ) {
				$stored = get_post_meta( $id, '_clientharbor_record', true );
				if ( 'remove' === $operation ) {
					$reason = __( 'Already removed.', 'clientharbor' );
				} elseif ( ! is_array( $stored ) || ! isset( $stored['active'] ) || false !== $stored['active'] ) {
					$reason = __( 'The removed example has unexpected active state. It will not be restored automatically.', 'clientharbor' );
				} else {
					$action = 'restore';
					$reason = __( 'Restore the owned example with inactive defaults.', 'clientharbor' );
				}
			} elseif ( 'install' === $operation ) {
				$reason = __( 'Already installed; existing edits are preserved.', 'clientharbor' );
			} else {
				$action = $operation;
				$reason = 'reset' === $operation ? __( 'Replace only this owned example with inactive defaults.', 'clientharbor' ) : __( 'Deactivate and move only this owned example to Trash.', 'clientharbor' );
			}
		}
		$plan[ $key ] = array(
			'id'         => $id,
			'definition' => $definition,
			'action'     => $action,
			'reason'     => $reason,
		);
	}
	return $plan;
}

/**
 * Applies only confirmed example operations through shared record services.
 *
 * @since 1.0.0
 * @param string $operation Install, reset or remove.
 * @return array|WP_Error Real action counts and failures, or a preflight error.
 */
function clientharbor_manage_demos( $operation ) {
	$plan = clientharbor_demo_plan( $operation );
	if ( is_wp_error( $plan ) ) {
		return $plan;
	}
	if ( 'remove' !== $operation && ( ! function_exists( 'clientharbor_editor_validate_content' ) || ! function_exists( 'clientharbor_editor_write_context' ) || ! function_exists( 'clientharbor_validate_core_widgets' ) ) ) {
		return new WP_Error( 'clientharbor_demo_dependency', __( 'Example setup requires the native editor and widget validators. No examples were changed.', 'clientharbor' ) );
	}
	foreach ( $plan as $row ) {
		if ( 'skip' === $row['action'] || 'remove' === $row['action'] ) {
			continue;
		}
		$record = array_replace( clientharbor_record_defaults(), $row['definition'] );
		$valid  = 'blocks' === $record['content_mode'] ? clientharbor_editor_validate_content( $record['content'], 'blocks', $record ) : clientharbor_validate_core_widgets( $record['widgets'] );
		if ( is_wp_error( $valid ) ) {
			return $valid;
		}
	}
	$counts = array(
		'created'  => 0,
		'restored' => 0,
		'reset'    => 0,
		'removed'  => 0,
		'skipped'  => 0,
		'failures' => array(),
	);
	foreach ( $plan as $key => $row ) {
		if ( 'skip' === $row['action'] ) {
			++$counts['skipped'];
			continue;
		}
		$current = clientharbor_demo_find( $key, $row['definition'] );
		if ( is_wp_error( $current ) || ( 0 < $row['id'] && ( null === $current || $row['id'] !== (int) $current->ID ) ) || ( 0 === $row['id'] && null !== $current ) ) {
			$counts['failures'][] = __( 'An example changed after validation. Its operation was skipped.', 'clientharbor' );
			continue;
		}
		if ( 'remove' === $row['action'] ) {
			$saved  = clientharbor_save_record(
				array(
					'id'     => $row['id'],
					'active' => false,
				)
			);
			$result = is_wp_error( $saved ) ? $saved : clientharbor_delete_record( $row['id'] );
			if ( is_wp_error( $result ) ) {
				$counts['failures'][] = $result->get_error_message();
			} else {
				++$counts['removed'];
			}
			continue;
		}
		if ( 'restore' === $row['action'] ) {
			$stored = get_post_meta( $row['id'], '_clientharbor_record', true );
			if ( ! $current || 'trash' !== $current->post_status || ! is_array( $stored ) || ! isset( $stored['active'] ) || false !== $stored['active'] ) {
				$counts['failures'][] = __( 'The removed example changed state. It was not restored.', 'clientharbor' );
				continue;
			}
			$restore_record            = array_replace( clientharbor_record_defaults(), $stored );
			$restore_record['id']      = $row['id'];
			$restore_record['title']   = $current->post_title;
			$restore_record['slug']    = $current->post_name;
			$restore_record['content'] = $current->post_content;
			$valid_source              = apply_filters( 'clientharbor_validate_content', $restore_record['content'], $restore_record['content_mode'], $restore_record );
			if ( is_wp_error( $valid_source ) || $valid_source !== $restore_record['content'] ) {
				$counts['failures'][] = __( 'The removed example content could not be validated for restoration.', 'clientharbor' );
				continue;
			}
			// Native untrash validates a write while the stored post still has Trash status.
			$previous_context = clientharbor_editor_write_context( $restore_record );
			try {
				$untrashed = wp_untrash_post( $row['id'] );
			} finally {
				clientharbor_editor_write_context( $previous_context );
			}
			if ( ! $untrashed ) {
				$counts['failures'][] = __( 'The owned example could not be restored from Trash.', 'clientharbor' );
				continue;
			}
		}
		$record       = array_replace( clientharbor_record_defaults(), $row['definition'] );
		$record['id'] = $row['id'];
		$saved        = clientharbor_save_record( $record );
		if ( is_wp_error( $saved ) ) {
			$counts['failures'][] = $saved->get_error_message();
			continue;
		}
		update_post_meta( $saved, '_clientharbor_demo', $key );
		if ( get_post_meta( $saved, '_clientharbor_demo', true ) !== $key ) {
			$counts['failures'][] = __( 'The example could not be identified safely after saving. The saved item remains inactive.', 'clientharbor' );
			continue;
		}
		$count_key = 'create' === $row['action'] ? 'created' : ( 'restore' === $row['action'] ? 'restored' : 'reset' );
		++$counts[ $count_key ];
	}
	return $counts;
}

/**
 * Handles one explicit nonce-protected example install, reset or removal.
 *
 * @since 1.0.0
 */
function clientharbor_demo_handle_action() {
	if ( ! clientharbor_can_manage() ) {
		wp_die( esc_html__( 'You cannot change ClientHarbor examples.', 'clientharbor' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'clientharbor_demo_action' );
	$raw_operation = filter_input( INPUT_POST, 'operation', FILTER_UNSAFE_RAW );
	$operation     = is_string( $raw_operation ) ? $raw_operation : '';
	if ( '1' !== filter_input( INPUT_POST, 'confirm_demo', FILTER_UNSAFE_RAW ) ) {
		clientharbor_tools_finish( __( 'Confirm the example operation before continuing.', 'clientharbor' ), true );
	}
	$result = clientharbor_manage_demos( $operation );
	if ( is_wp_error( $result ) ) {
		clientharbor_tools_finish( $result->get_error_message(), true );
	}
	$message = sprintf(
		/* translators: 1: created count, 2: restored count, 3: reset count, 4: removed count, 5: skipped count, 6: failure count. */
		__( 'Examples: %1$d created, %2$d restored, %3$d reset, %4$d removed, %5$d skipped, %6$d failed. Installed and reset examples are inactive.', 'clientharbor' ),
		$result['created'],
		$result['restored'],
		$result['reset'],
		$result['removed'],
		$result['skipped'],
		count( $result['failures'] )
	);
	if ( array() !== $result['failures'] ) {
		$message .= ' ' . implode( ' ', array_unique( $result['failures'] ) );
	}
	clientharbor_tools_finish( $message, array() !== $result['failures'] );
}
add_action( 'admin_post_clientharbor_demo_action', 'clientharbor_demo_handle_action' );

/**
 * Renders preview/status and explicit example setup operations in Tools.
 *
 * @since 1.0.0
 */
function clientharbor_demos_render_tools() {
	if ( ! clientharbor_can_manage() ) {
		return;
	}
	$plan = clientharbor_demo_plan( 'install' );
	if ( is_wp_error( $plan ) ) {
		return;
	}
	$preview_counts = array_count_values( wp_list_pluck( $plan, 'action' ) );
	$operations     = array(
		'install' => __( 'Install Missing Examples', 'clientharbor' ),
		'reset'   => __( 'Reset Owned Examples', 'clientharbor' ),
		'remove'  => __( 'Remove Owned Examples', 'clientharbor' ),
	);
	?>
	<section class="clientharbor-panel">
		<h2><?php esc_html_e( 'Four inactive examples', 'clientharbor' ); ?></h2>
		<p><?php esc_html_e( 'Explore two dashboards and two admin pages in the existing editors. Newly installed, restored or reset examples are inactive with no assigned audience. Setup never replaces a client workspace or sends email. Choose the audience and activate an example yourself when it is ready.', 'clientharbor' ); ?></p>
		<p>
		<?php
			echo esc_html(
				sprintf(
					/* translators: 1: examples to create, 2: examples to restore, 3: examples to skip. */
					__( 'Install preview: %1$d to create, %2$d to restore, %3$d to skip.', 'clientharbor' ),
					isset( $preview_counts['create'] ) ? $preview_counts['create'] : 0,
					isset( $preview_counts['restore'] ) ? $preview_counts['restore'] : 0,
					isset( $preview_counts['skip'] ) ? $preview_counts['skip'] : 0
				)
			);
		?>
		</p>
		<table class="widefat striped"><thead><tr><th scope="col"><?php esc_html_e( 'Example', 'clientharbor' ); ?></th><th scope="col"><?php esc_html_e( 'Type', 'clientharbor' ); ?></th><th scope="col"><?php esc_html_e( 'Install preview', 'clientharbor' ); ?></th></tr></thead><tbody>
		<?php foreach ( $plan as $row ) : ?>
			<tr><td><?php echo esc_html( $row['definition']['title'] ); ?></td><td><?php echo esc_html( 'page' === $row['definition']['kind'] ? __( 'Admin Page', 'clientharbor' ) : __( 'Dashboard', 'clientharbor' ) ); ?></td><td><?php echo esc_html( $row['reason'] ); ?></td></tr>
		<?php endforeach; ?>
		</tbody></table>
		<p><?php esc_html_e( 'Install preserves existing edits. Reset replaces only owned examples with their starting content. Remove deactivates those examples and moves them to Trash. Renamed examples and unrelated workspace items are preserved.', 'clientharbor' ); ?></p>
		<?php foreach ( $operations as $operation => $label ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="clientharbor_demo_action"><input type="hidden" name="operation" value="<?php echo esc_attr( $operation ); ?>">
				<?php wp_nonce_field( 'clientharbor_demo_action' ); ?>
				<p><label><input type="checkbox" name="confirm_demo" value="1" required> <?php echo esc_html( 'reset' === $operation ? __( 'Replace only the owned examples with inactive defaults.', 'clientharbor' ) : ( 'remove' === $operation ? __( 'Remove only the exact owned examples.', 'clientharbor' ) : __( 'Install or restore missing owned examples as inactive.', 'clientharbor' ) ) ); ?></label></p>
				<?php submit_button( $label, 'secondary' ); ?>
			</form>
		<?php endforeach; ?>
	</section>
	<?php
}
add_action( 'clientharbor_render_tools_demos', 'clientharbor_demos_render_tools' );