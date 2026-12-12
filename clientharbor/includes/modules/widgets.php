<?php
/**
 * Typed dashboard widgets and content rendering.
 *
 * @package ClientHarbor
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Defines one inactive-code widget.
 *
 * @since 1.0.0
 * @return array Complete defaults.
 */
function clientharbor_widget_defaults() {
	return array(
		'id'             => '',
		'type'           => 'text',
		'title'          => '',
		'content'        => '',
		'url'            => '',
		'tooltip'        => '',
		'new_tab'        => false,
		'context'        => 'normal',
		'priority'       => 'default',
		'height'         => 0,
		'overflow'       => 'visible',
		'icon'           => 'dashicons-admin-links',
		'icon_type'      => 'core',
		'image_id'       => 0,
		'svg'            => '',
		'video_source'   => 'local',
		'media_id'       => 0,
		'preview_id'     => 0,
		'description'    => '',
		'lightbox'       => false,
		'feed_count'     => 5,
		'feed_excerpt'   => false,
		'feed_date'      => false,
		'feed_author'    => false,
		'script_enabled' => false,
		'author'         => 0,
	);
}

/**
 * Gets searchable familiar core icons.
 *
 * @since 1.0.0
 * @return string[] Supported icon classes.
 */
function clientharbor_widget_icons() {
	return array( 'dashicons-admin-links', 'dashicons-admin-home', 'dashicons-admin-page', 'dashicons-admin-post', 'dashicons-admin-media', 'dashicons-admin-comments', 'dashicons-admin-users', 'dashicons-admin-settings', 'dashicons-admin-tools', 'dashicons-chart-area', 'dashicons-chart-bar', 'dashicons-analytics', 'dashicons-calendar-alt', 'dashicons-clock', 'dashicons-email', 'dashicons-format-video', 'dashicons-format-image', 'dashicons-format-gallery', 'dashicons-welcome-learn-more', 'dashicons-welcome-write-blog', 'dashicons-welcome-view-site', 'dashicons-portfolio', 'dashicons-cart', 'dashicons-products', 'dashicons-money-alt', 'dashicons-forms', 'dashicons-search', 'dashicons-download', 'dashicons-upload', 'dashicons-external', 'dashicons-book', 'dashicons-editor-help', 'dashicons-info', 'dashicons-yes-alt', 'dashicons-star-filled', 'dashicons-heart' );
}

/**
 * Resolves an ordinary local or absolute URL with known URL tokens.
 *
 * @since 1.0.0
 * @param string $source Authored destination.
 * @return string|WP_Error HTTP URL or error.
 */
function clientharbor_widget_url( $source ) {
	if ( str_starts_with( $source, '/' ) && ! str_starts_with( $source, '//' ) ) {
		$base   = wp_parse_url( home_url() );
		$source = $base['scheme'] . '://' . $base['host'] . ( isset( $base['port'] ) ? ':' . $base['port'] : '' ) . $source;
	} elseif ( preg_match( '/^[a-z0-9_-]+\.php(?:\?|$)/i', $source ) ) {
		$source = admin_url( $source ); }
	return clientharbor_tokens( $source, 'url' );
}

/**
 * Recognizes this site's origin and installation path.
 *
 * @since 1.0.0
 * @param string $url Candidate source.
 * @return bool Whether this site owns the source.
 */
function clientharbor_widget_same_site( $url ) {
	$parts = wp_parse_url( $url );
	$base  = wp_parse_url( home_url( '/' ) );
	return is_array( $parts ) && isset( $parts['scheme'], $parts['host'], $parts['path'] ) && in_array( $parts['scheme'], array( 'http', 'https' ), true ) && $parts['scheme'] === $base['scheme'] && strtolower( $parts['host'] ) === strtolower( $base['host'] ) && ( $parts['port'] ?? null ) === ( $base['port'] ?? null ) && str_starts_with( $parts['path'], $base['path'] ) && ! isset( $parts['user'] ) && ! isset( $parts['pass'] );
}

/**
 * Extracts an ordinary approved YouTube video identity.
 *
 * @since 1.0.0
 * @param string $url Authored video URL.
 * @return string Video identity or empty string.
 */
function clientharbor_widget_youtube( $url ) {
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || ! isset( $parts['host'], $parts['scheme'] ) || ! in_array( $parts['scheme'], array( 'http', 'https' ), true ) || isset( $parts['user'] ) || isset( $parts['pass'] ) || ( isset( $parts['port'] ) && ( 'https' === $parts['scheme'] ? 443 : 80 ) !== $parts['port'] ) ) {
		return ''; }
	$host  = strtolower( $parts['host'] );
	$path  = trim( $parts['path'] ?? '', '/' );
	$query = array();
	wp_parse_str( $parts['query'] ?? '', $query );
	$id = '';
	if ( 'youtu.be' === $host ) {
		$id = $path; }
	if ( in_array( $host, array( 'youtube.com', 'www.youtube.com', 'm.youtube.com', 'www.youtube-nocookie.com' ), true ) ) {
		$id = 'watch' === $path && isset( $query['v'] ) && is_string( $query['v'] ) ? $query['v'] : ( preg_match( '#^(?:embed|shorts)/[a-zA-Z0-9_-]{11}$#D', $path ) ? substr( $path, strpos( $path, '/' ) + 1 ) : '' ); }
	return is_string( $id ) && preg_match( '/^[a-zA-Z0-9_-]{11}$/D', $id ) ? $id : '';
}

/**
 * Defines extra trusted markup separately from executable scripts.
 *
 * @since 1.0.0
 * @return array Native rich HTML plus bounded forms and frames.
 */
function clientharbor_widget_allowed_html() {
	$allowed             = wp_kses_allowed_html( 'post' );
	$allowed['form']     = array(
		'action' => true,
		'method' => true,
		'class'  => true,
		'id'     => true,
	);
	$allowed['input']    = array_fill_keys( array( 'type', 'name', 'value', 'id', 'class', 'required', 'placeholder', 'checked', 'min', 'max', 'maxlength', 'aria-label', 'aria-describedby' ), true );
	$allowed['label']    = array(
		'for'   => true,
		'class' => true,
	);
	$allowed['select']   = array(
		'name'     => true,
		'id'       => true,
		'required' => true,
	);
	$allowed['option']   = array(
		'value'    => true,
		'selected' => true,
	);
	$allowed['textarea'] = array_fill_keys( array( 'name', 'id', 'rows', 'cols', 'required', 'placeholder', 'maxlength' ), true );
	$allowed['button']   = array_fill_keys( array( 'type', 'name', 'value', 'class', 'aria-label' ), true );
	$allowed['iframe']   = array_fill_keys( array( 'src', 'title', 'width', 'height', 'loading', 'referrerpolicy', 'allowfullscreen' ), true );
	return $allowed;
}

/**
 * Sanitizes and balances a trusted fragment within its owned container.
 *
 * @since 1.0.0
 * @param string $content Authored fragment.
 * @return string|WP_Error Balanced approved HTML or error.
 */
function clientharbor_widget_html( $content ) {
	$balanced = WP_HTML_Processor::normalize( wp_kses( $content, clientharbor_widget_allowed_html() ) );
	return is_string( $balanced ) ? $balanced : new WP_Error( 'clientharbor_widget_markup', __( 'Use supported HTML that can remain inside its widget.', 'clientharbor' ) );
}

/**
 * Normalizes one widget's strings, choices, flags and numeric fields.
 *
 * @since 1.0.0
 * @param mixed $widget Submitted widget.
 * @return array|WP_Error Typed widget or an error.
 */
function clientharbor_widget_shape( $widget ) {
	$defaults = clientharbor_widget_defaults();
	if ( ! is_array( $widget ) || array_diff( array_keys( $widget ), array_keys( $defaults ) ) ) {
		return new WP_Error( 'clientharbor_widget_fields', __( 'A widget contains unsupported fields.', 'clientharbor' ) ); }
	$item = array_replace( $defaults, $widget );
	foreach ( $defaults as $field => $default ) {
		if ( is_string( $default ) && ( ! is_string( $item[ $field ] ) || 100000 < strlen( $item[ $field ] ) ) ) {
			return new WP_Error( 'clientharbor_widget_text', __( 'Use valid bounded widget text.', 'clientharbor' ) ); }
		if ( is_bool( $default ) ) {
			$item[ $field ] = clientharbor_navigation_boolean( $item[ $field ] );
			if ( is_wp_error( $item[ $field ] ) ) {
					return $item[ $field ]; }
		}
		if ( is_int( $default ) ) {
			if ( ! is_int( $item[ $field ] ) && ( ! is_string( $item[ $field ] ) || ! ctype_digit( $item[ $field ] ) ) ) {
				return new WP_Error( 'clientharbor_widget_number', __( 'Use valid whole-number widget values.', 'clientharbor' ) ); }
			$item[ $field ] = (int) $item[ $field ];
		}
	}
	$choices = array(
		'type'         => array( 'link', 'text', 'html', 'video', 'shortcode', 'rss', 'script' ),
		'context'      => array( 'normal', 'side' ),
		'priority'     => array( 'high', 'default', 'low' ),
		'overflow'     => array( 'visible', 'auto' ),
		'icon_type'    => array( 'core', 'image', 'svg' ),
		'video_source' => array( 'local', 'youtube' ),
	);
	foreach ( $choices as $field => $allowed ) {
		if ( ! in_array( $item[ $field ], $allowed, true ) ) {
			return new WP_Error( 'clientharbor_widget_choice', __( 'Choose supported widget content and placement.', 'clientharbor' ) ); }
	}
	if ( 0 > $item['height'] || 1000 < $item['height'] || 1 > $item['feed_count'] || 10 < $item['feed_count'] ) {
		return new WP_Error( 'clientharbor_widget_size', __( 'Use a height from 0 to 1000 and one to ten feed items.', 'clientharbor' ) ); }
	foreach ( array( 'title', 'tooltip', 'description' ) as $field ) {
		$item[ $field ] = sanitize_text_field( $item[ $field ] ); }
	return $item;
}

/**
 * Validates all selected widget definitions before save or typed rendering.
 *
 * @since 1.0.0
 * @param mixed $widgets Submitted or retained widgets.
 * @param bool  $saving Optional. Enforce current author permission. Default true.
 * @return array|WP_Error Complete definitions or an error.
 */
function clientharbor_widgets_validate( $widgets, $saving = true ) {
	if ( ! is_array( $widgets ) || 50 < count( $widgets ) ) {
		return new WP_Error( 'clientharbor_widget_limit', __( 'Use up to 50 dashboard widgets.', 'clientharbor' ) ); }
	$result = array();
	foreach ( $widgets as $widget ) {
		if ( '' === $widget ) {
			continue; }
		$item = clientharbor_widget_shape( $widget );
		if ( is_wp_error( $item ) ) {
			return $item; }
		if ( '' === trim( $item['title'] . $item['content'] . $item['url'] ) && 0 === $item['media_id'] ) {
			continue; }
		$item['id'] = '' !== $item['id'] ? $item['id'] : ( $saving ? 'widget-' . wp_generate_uuid4() : 'widget-' . substr( hash( 'sha256', wp_json_encode( $item ) . ':' . count( $result ) ), 0, 32 ) );
		if ( ! preg_match( '/^[a-zA-Z0-9_-]{1,64}$/D', $item['id'] ) || isset( $result[ $item['id'] ] ) ) {
			return new WP_Error( 'clientharbor_widget_identity', __( 'Each widget needs its own saved identity.', 'clientharbor' ) ); }
		if ( $saving ) {
			$item = clientharbor_widget_validate_content( $item, true );
			if ( is_wp_error( $item ) ) {
				return $item; }
		}
		$result[ $item['id'] ] = $item;
	}
	return array_values( $result );
}

/**
 * Validates media, destinations and saved-author trust for one typed widget.
 *
 * @since 1.0.0
 * @param array $item Complete typed widget.
 * @param bool  $saving Whether current author permission is required.
 * @return array|WP_Error Valid definition or error.
 */
function clientharbor_widget_validate_content( $item, $saving ) {
	if ( 'core' === $item['icon_type'] && ! in_array( $item['icon'], clientharbor_widget_icons(), true ) ) {
		return new WP_Error( 'clientharbor_widget_icon', __( 'Choose a supported core icon.', 'clientharbor' ) ); }
	foreach ( array( 'image_id', 'preview_id' ) as $field ) {
		if ( $item[ $field ] && ( ! wp_attachment_is_image( $item[ $field ] ) || ! clientharbor_widget_same_site( wp_get_attachment_url( $item[ $field ] ) ) ) ) {
			return new WP_Error( 'clientharbor_widget_image', __( 'Choose an existing local image.', 'clientharbor' ) ); }
	}
	if ( 'image' === $item['icon_type'] && ! $item['image_id'] ) {
		return new WP_Error( 'clientharbor_widget_image', __( 'Choose a local shortcut image.', 'clientharbor' ) ); }
	$trusted = in_array( $item['type'], array( 'html', 'script' ), true ) || 'svg' === $item['icon_type'];
	if ( $saving && $trusted ) {
		if ( ! clientharbor_can_author_code() || ! function_exists( 'clientharbor_code_author_allowed' ) || ! clientharbor_code_author_allowed( get_current_user_id() ) ) {
			return new WP_Error( 'clientharbor_widget_author', __( 'Trusted HTML, scripts and SVG require settings management and unfiltered HTML permission.', 'clientharbor' ) ); }
		$item['author'] = get_current_user_id();
	}
	if ( 'svg' === $item['icon_type'] && $saving ) {
		$svg = clientharbor_code_sanitize_icon( $item['svg'] );
		if ( is_wp_error( $svg ) ) {
			return $svg;
		} $item['svg'] = $svg;
	} elseif ( 'svg' !== $item['icon_type'] ) {
		$item['svg'] = ''; }
	if ( 'text' === $item['type'] ) {
		$item['content'] = wp_kses_post( $item['content'] ); }
	if ( 'html' === $item['type'] ) {
		$item['content'] = clientharbor_widget_html( $item['content'] );
		if ( is_wp_error( $item['content'] ) ) {
			return $item['content']; }
	}
	if ( 'shortcode' === $item['type'] && ! clientharbor_editor_support_shortcode( $item['content'] ) ) {
		return new WP_Error( 'clientharbor_widget_shortcode', __( 'Use the supported [clientharbor_support_form] shortcode without attributes.', 'clientharbor' ) ); }
	if ( 'script' === $item['type'] && preg_match( '~</?script\b|<\?~i', $item['content'] ) ) {
		return new WP_Error( 'clientharbor_widget_script', __( 'Enter JavaScript without script or PHP tags.', 'clientharbor' ) ); }
	if ( in_array( $item['type'], array( 'link', 'rss' ), true ) || ( 'video' === $item['type'] && 'youtube' === $item['video_source'] ) ) {
		$url = clientharbor_widget_url( $item['url'] );
		if ( is_wp_error( $url ) ) {
			return $url; }
		if ( 'rss' === $item['type'] && ! clientharbor_widget_same_site( $url ) ) {
			return new WP_Error( 'clientharbor_widget_feed', __( 'Choose an RSS URL from this WordPress site.', 'clientharbor' ) ); }
		if ( 'video' === $item['type'] && '' === clientharbor_widget_youtube( $url ) ) {
			return new WP_Error( 'clientharbor_widget_video', __( 'Choose a valid YouTube video or a local uploaded video.', 'clientharbor' ) ); }
	}
	if ( 'video' === $item['type'] && 'local' === $item['video_source'] && ( ! wp_attachment_is( 'video', $item['media_id'] ) || ! clientharbor_widget_same_site( wp_get_attachment_url( $item['media_id'] ) ) ) ) {
		return new WP_Error( 'clientharbor_widget_local_video', __( 'Choose an existing local uploaded video.', 'clientharbor' ) ); }
	return $item;
}

/**
 * Retrieves bounded same-site RSS without redirect or HTML discovery.
 *
 * @since 1.0.0
 * @param array $widget Validated RSS widget.
 * @return string Escaped feed list or feedback.
 */
function clientharbor_widget_feed( $widget ) {
	$url = clientharbor_widget_url( $widget['url'] );
	if ( is_wp_error( $url ) || ! clientharbor_widget_same_site( $url ) ) {
		return '<p>' . esc_html__( 'This site feed is unavailable.', 'clientharbor' ) . '</p>'; }
	require_once ABSPATH . WPINC . '/feed.php';
	$guard   = static function ( $preempt, $args, $requested ) use ( $url ) {
		unset( $args );
		return $requested === $url ? $preempt : new WP_Error( 'clientharbor_feed_redirect', __( 'The feed must remain on its selected local URL.', 'clientharbor' ) );
	};
	$request = static function ( $args ) {
		$args['redirection']         = 0;
		$args['timeout']             = 5;
		$args['limit_response_size'] = 200000;
		return $args;
	};
	$options = static function ( $feed ) {
		$feed->set_autodiscovery_level( 0 );
		$feed->set_timeout( 5 );
	};
	add_filter( 'pre_http_request', $guard, 10, 3 );
	add_filter( 'http_request_args', $request );
	add_action( 'wp_feed_options', $options );
	try {
		$feed = fetch_feed( $url );
	} finally {
		remove_filter( 'pre_http_request', $guard, 10 );
		remove_filter( 'http_request_args', $request );
		remove_action( 'wp_feed_options', $options ); }
	if ( is_wp_error( $feed ) ) {
		return '<p>' . esc_html__( 'This site feed is unavailable. Check its saved RSS address.', 'clientharbor' ) . '</p>'; }
	$items = $feed->get_items( 0, $widget['feed_count'] );
	if ( ! $items ) {
		return '<p>' . esc_html__( 'No feed items are available yet.', 'clientharbor' ) . '</p>'; }
	$html = '<ul class="clientharbor-feed">';
	foreach ( $items as $item ) {
		$html .= '<li><a href="' . esc_url( $item->get_permalink() ) . '">' . esc_html( wp_strip_all_tags( $item->get_title() ) ) . '</a>';
		if ( $widget['feed_date'] ) {
			$html .= '<p class="description">' . esc_html( $item->get_date( get_option( 'date_format' ) ) ) . '</p>'; }
		if ( $widget['feed_author'] && $item->get_author() ) {
			$html .= '<p class="description">' . esc_html( $item->get_author()->get_name() ) . '</p>'; }
		if ( $widget['feed_excerpt'] ) {
			$html .= '<p>' . esc_html( wp_trim_words( wp_strip_all_tags( $item->get_description() ), 30 ) ) . '</p>'; }
		$html .= '</li>';
	}
	return $html . '</ul>';
}

/**
 * Resolves a plain label through shared token policy.
 *
 * @since 1.0.0
 * @param string $text Original label.
 * @return string Resolved text, empty when invalid.
 */
function clientharbor_widget_text( $text ) {
	$resolved = clientharbor_tokens( $text, 'text' );
	return is_wp_error( $resolved ) ? '' : $resolved;
}

/**
 * Returns inline or lightbox video and an ordinary link fallback.
 *
 * @since 1.0.0
 * @param array $widget Validated video.
 * @return string Safe video markup.
 */
function clientharbor_widget_video( $widget ) {
	$url = 'local' === $widget['video_source'] ? wp_get_attachment_url( $widget['media_id'] ) : clientharbor_widget_url( $widget['url'] );
	if ( ! is_string( $url ) || '' === $url ) {
		return '<p>' . esc_html__( 'This video is unavailable.', 'clientharbor' ) . '</p>'; }
	if ( 'local' === $widget['video_source'] ) {
		$video = '<video controls preload="metadata" src="' . esc_url( $url ) . '"' . ( $widget['preview_id'] ? ' poster="' . esc_url( wp_get_attachment_image_url( $widget['preview_id'], 'large' ) ) . '"' : '' ) . '></video>';
	} else {
		$id = clientharbor_widget_youtube( $url );
		if ( '' === $id ) {
			return '<p>' . esc_html__( 'This video is unavailable.', 'clientharbor' ) . '</p>'; }
		$video = '<iframe src="' . esc_url( 'https://www.youtube-nocookie.com/embed/' . $id ) . '" title="' . esc_attr( $widget['title'] ) . '" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>';
	}
	$html = '<p>' . esc_html( clientharbor_widget_text( $widget['description'] ) ) . '</p>';
	if ( $widget['lightbox'] ) {
		$preview = $widget['preview_id'] ? wp_get_attachment_image( $widget['preview_id'], 'medium', false, array( 'alt' => '' ) ) : '<span class="dashicons dashicons-controls-play" aria-hidden="true"></span>';
		$html   .= '<button type="button" class="clientharbor-open-video" aria-haspopup="dialog">' . $preview . '<span>' . esc_html__( 'Play video', 'clientharbor' ) . '</span></button><template class="clientharbor-video-template">' . $video . '</template>';
	} else {
		$html .= '<div class="clientharbor-video">' . $video . '</div>'; }
	return $html . '<p><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open video in a new tab', 'clientharbor' ) . '</a></p>';
}

/**
 * Renders an authorized widget through its exact content boundary.
 *
 * @since 1.0.0
 * @param array  $widget Complete widget.
 * @param array  $record Authorized containing record.
 * @param string $context Dashboard or inert preview.
 * @return string|WP_Error Content markup or error.
 */
function clientharbor_widget_content( $widget, $record, $context ) {
	$widget = clientharbor_widget_validate_content( $widget, false );
	if ( is_wp_error( $widget ) ) {
		return $widget; }
	$preview = 'preview' === $context;
	$trusted = function_exists( 'clientharbor_code_author_allowed' ) && clientharbor_code_author_allowed( $widget['author'] );
	if ( 'text' === $widget['type'] ) {
		return clientharbor_tokens( wpautop( $widget['content'] ), 'html' ); }
	if ( 'html' === $widget['type'] ) {
		return $trusted ? ( $preview ? wp_kses_post( $widget['content'] ) : clientharbor_widget_html( $widget['content'] ) ) : '<p>' . esc_html__( 'This widget is currently unavailable.', 'clientharbor' ) . '</p>'; }
	if ( 'link' === $widget['type'] ) {
		return clientharbor_widget_shortcut( $widget, $trusted ); }
	if ( 'video' === $widget['type'] ) {
		return clientharbor_widget_video( $widget ); }
	if ( 'rss' === $widget['type'] ) {
		return clientharbor_widget_feed( $widget ); }
	if ( 'shortcode' === $widget['type'] ) {
		return $preview ? '<p>' . esc_html__( 'The support form is inactive in preview.', 'clientharbor' ) . '</p>' : clientharbor_support_form( $record['id'] ); }
	if ( 'script' === $widget['type'] ) {
		return clientharbor_widget_script( $widget, $record, $preview, $trusted ); }
	return '';
}

/**
 * Renders a shortcut without overriding the underlying native permission.
 *
 * @since 1.0.0
 * @param array $widget Validated shortcut.
 * @param bool  $trusted Whether its saved SVG author remains trusted.
 * @return string Escaped shortcut or feedback.
 */
function clientharbor_widget_shortcut( $widget, $trusted ) {
	$url = clientharbor_widget_url( $widget['url'] );
	if ( is_wp_error( $url ) || ( array() !== clientharbor_navigation_target( $url ) && ! clientharbor_navigation_target_allowed( $url ) ) ) {
		return '<p>' . esc_html__( 'This shortcut is unavailable for your account.', 'clientharbor' ) . '</p>'; }
	$icon = '<span class="dashicons ' . esc_attr( $widget['icon'] ) . '" aria-hidden="true"></span>';
	if ( 'image' === $widget['icon_type'] ) {
		$icon = wp_get_attachment_image(
			$widget['image_id'],
			'thumbnail',
			false,
			array(
				'alt'   => '',
				'class' => 'clientharbor-shortcut-image',
			)
		); }
	if ( 'svg' === $widget['icon_type'] ) {
		$icon = $trusted ? $widget['svg'] : ''; }
	return '<a class="clientharbor-shortcut" href="' . esc_url( $url ) . '"' . ( $widget['new_tab'] ? ' target="_blank" rel="noopener noreferrer"' : '' ) . ' title="' . esc_attr( clientharbor_widget_text( $widget['tooltip'] ) ) . '">' . $icon . '<span>' . esc_html( clientharbor_widget_text( $widget['title'] ) ) . '</span></a>';
}

/**
 * Enqueues an explicitly enabled trusted script under the shared code policy.
 *
 * JavaScript has full document authority; its root is a selector convenience.
 *
 * @since 1.0.0
 * @param array $widget Validated script widget.
 * @param array $record Authorized containing record.
 * @param bool  $preview Whether execution is forbidden in preview.
 * @param bool  $trusted Whether its saved author remains trusted.
 * @return string Plain feedback markup.
 */
function clientharbor_widget_script( $widget, $record, $preview, $trusted ) {
	if ( $preview || ! $trusted || ! $widget['script_enabled'] || empty( clientharbor_get_settings( 'code' )['enabled'] ) ) {
		return '<p>' . esc_html__( 'This script widget is inactive.', 'clientharbor' ) . '</p>'; }
	$handle = 'clientharbor-widget-script-' . $record['id'] . '-' . $widget['id'];
	$result = clientharbor_enqueue_asset(
		$handle,
		'widget-script',
		'js',
		array(
			'record' => $record['id'],
			'widget' => $widget['id'],
		)
	);
	if ( is_wp_error( $result ) ) {
		return '<p>' . esc_html__( 'Workspace customization is unavailable. Reload and try again.', 'clientharbor' ) . '</p>';
	}
	return '<p>' . esc_html__( 'Workspace customization is active.', 'clientharbor' ) . '</p>';
}

/**
 * Renders the authorized widget grid without changing its source record.
 *
 * @since 1.0.0
 * @param string|WP_Error|null $output Earlier renderer result.
 * @param array                $record Authorized owned record.
 * @param string               $context Dashboard or inert preview.
 * @return string|WP_Error|null Rendered widgets or another renderer's result.
 */
function clientharbor_widgets_render( $output, $record, $context ) {
	if ( null !== $output || 'widgets' !== $record['content_mode'] ) {
		return $output; }
	$widgets = clientharbor_widgets_validate( $record['widgets'], false );
	if ( is_wp_error( $widgets ) ) {
		return $widgets; }
	clientharbor_dashboard_enqueue( $record, 'preview' === $context );
	$widgets  = 'dashboard' === $record['kind'] ? clientharbor_personalization_widgets( $widgets, $record ) : $widgets;
	$has_side = in_array( 'side', wp_list_pluck( $widgets, 'context' ), true ) && 1 < $record['columns'];
	$html     = '<div class="clientharbor-client-dashboard ' . ( $has_side ? 'clientharbor-has-side ' : '' ) . 'clientharbor-columns-' . esc_attr( $record['columns'] ) . '" id="clientharbor-record-' . esc_attr( $record['id'] ) . '" data-clientharbor-record="' . esc_attr( $record['id'] ) . '" data-clientharbor-force="' . esc_attr( ( $record['force_order'] || 'dashboard' !== $record['kind'] ) ? '1' : '0' ) . '">';
	foreach ( array( 'normal', 'side' ) as $placement ) {
		$html .= '<div class="clientharbor-dashboard-' . esc_attr( $placement ) . '" data-clientharbor-widget-context="' . esc_attr( $placement ) . '">';
		foreach ( $widgets as $widget ) {
			if ( $placement !== $widget['context'] ) {
				continue; }
			$content = clientharbor_widget_content( $widget, $record, $context );
			if ( is_wp_error( $content ) ) {
				$content = '<p>' . esc_html( $content->get_error_message() ) . '</p>'; }
			$html .= '<section class="clientharbor-client-widget" id="clientharbor-widget-' . esc_attr( $widget['id'] ) . '" data-clientharbor-widget-id="' . esc_attr( $widget['id'] ) . '"><h2 title="' . esc_attr( clientharbor_widget_text( $widget['tooltip'] ) ) . '">' . esc_html( clientharbor_widget_text( $widget['title'] ) ) . '</h2><div class="clientharbor-widget-body"' . ( 0 < $widget['height'] && 'auto' === $widget['overflow'] ? ' data-clientharbor-scroll' : '' ) . '>' . $content . '</div>';
			if ( 'preview' !== $context && 'dashboard' === $record['kind'] && ! $record['force_order'] ) {
				$html .= '<div class="clientharbor-personal-order"><button type="button" class="button" data-clientharbor-widget-move="up">' . esc_html__( 'Move up', 'clientharbor' ) . '</button> <button type="button" class="button" data-clientharbor-widget-move="down">' . esc_html__( 'Move down', 'clientharbor' ) . '</button></div>'; }
			$html .= '</section>';
			if ( 'preview' !== $context && function_exists( 'clientharbor_code_assets' ) ) {
				clientharbor_code_assets( 'widget', $record['id'], $widget['id'] ); }
		}
		$html .= '</div>';
	}
	return $html . '</div>';
}
add_filter( 'clientharbor_render_content', 'clientharbor_widgets_render', 10, 3 );

/**
 * Prints one exact record-relative widget field.
 *
 * @since 1.0.0
 * @param int|string $index Stable row.
 * @param string     $field Field key.
 * @param mixed      $value Current scalar.
 * @param string     $label Visible label.
 * @param string     $kind Optional. Control kind. Default text.
 * @param array      $choices Optional. Select choices. Default empty.
 */
function clientharbor_widget_control( $index, $field, $value, $label, $kind = 'text', $choices = array() ) {
	$id   = 'clientharbor-widget-' . $index . '-' . $field;
	$name = 'widgets[' . $index . '][' . $field . ']';
	echo '<p class="clientharbor-widget-field"><label for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>';
	if ( 'select' === $kind ) {
		echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">';
		foreach ( $choices as $key => $text ) {
			echo '<option value="' . esc_attr( $key ) . '" ' . selected( $value, $key, false ) . '>' . esc_html( $text ) . '</option>'; }
		echo '</select>';
	} elseif ( 'textarea' === $kind ) {
		echo '<textarea class="large-text" rows="5" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
	} elseif ( 'checkbox' === $kind ) {
		echo '<input type="hidden" name="' . esc_attr( $name ) . '" value="0"><input type="checkbox" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="1" ' . checked( in_array( $value, array( true, 1, '1' ), true ), true, false ) . '>';
	} else {
		$type = in_array( $kind, array( 'text', 'number', 'search' ), true ) ? $kind : 'text';
		echo '<input class="regular-text" type="' . esc_attr( $type ) . '" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '"' . ( 'icon' === $field ? ' list="clientharbor-icon-choices"' : '' ) . '>'; }
	echo '</p>';
}

/**
 * Prints the complete widget editor and keyboard ordering controls.
 *
 * @since 1.0.0
 * @param int|string $index Stable form row or template index.
 * @param array      $widget Current definition.
 */
function clientharbor_widgets_fields( $index, $widget ) {
	$widget = array_replace( clientharbor_widget_defaults(), $widget );
	echo '<fieldset class="clientharbor-widget-fields"><legend>' . esc_html__( 'Dashboard Widget', 'clientharbor' ) . '</legend><button type="button" class="button clientharbor-widget-drag" draggable="true">' . esc_html__( 'Drag widget', 'clientharbor' ) . '</button><input type="hidden" name="widgets[' . esc_attr( $index ) . '][id]" value="' . esc_attr( $widget['id'] ) . '">';
	clientharbor_widget_control(
		$index,
		'type',
		$widget['type'],
		__( 'Type', 'clientharbor' ),
		'select',
		array(
			'text'      => __( 'Rich Text', 'clientharbor' ),
			'link'      => __( 'Icon Shortcut', 'clientharbor' ),
			'html'      => __( 'Trusted HTML', 'clientharbor' ),
			'video'     => __( 'Video', 'clientharbor' ),
			'shortcode' => __( 'Supported Shortcode', 'clientharbor' ),
			'rss'       => __( 'Same-site RSS', 'clientharbor' ),
			'script'    => __( 'Trusted Script', 'clientharbor' ),
		)
	);
	clientharbor_widget_control( $index, 'title', $widget['title'], __( 'Title', 'clientharbor' ) );
	clientharbor_widget_control( $index, 'tooltip', $widget['tooltip'], __( 'Optional tooltip', 'clientharbor' ) );
	echo '<div data-clientharbor-types="text html shortcode script">';
	clientharbor_widget_control( $index, 'content', $widget['content'], __( 'Content', 'clientharbor' ), 'textarea' );
	echo '<p class="description" data-clientharbor-types="shortcode">' . esc_html__( 'Supported shortcode: [clientharbor_support_form], without attributes. Recipients remain agency-configured.', 'clientharbor' ) . '</p><p class="description" data-clientharbor-types="html script">' . esc_html__( 'Trusted content requires settings management and unfiltered HTML. JavaScript has full document authority. Custom Code must also be enabled; preview never executes scripts.', 'clientharbor' ) . '</p></div><div data-clientharbor-types="link rss video">';
	clientharbor_widget_control( $index, 'url', $widget['url'], __( 'Destination, same-site RSS or YouTube URL', 'clientharbor' ) );
	echo '</div><div data-clientharbor-types="link">';
	clientharbor_widget_control( $index, 'new_tab', $widget['new_tab'], __( 'Open shortcut in a new tab', 'clientharbor' ), 'checkbox' );
	clientharbor_widget_control(
		$index,
		'icon_type',
		$widget['icon_type'],
		__( 'Icon source', 'clientharbor' ),
		'select',
		array(
			'core'  => __( 'Core icon', 'clientharbor' ),
			'image' => __( 'Local image', 'clientharbor' ),
			'svg'   => __( 'Safe SVG', 'clientharbor' ),
		)
	);
	clientharbor_widget_control( $index, 'icon', $widget['icon'], __( 'Search or choose a core icon', 'clientharbor' ), 'search' );
	clientharbor_widget_control( $index, 'svg', $widget['svg'], __( 'Geometric SVG markup (trusted authors only)', 'clientharbor' ), 'textarea' );
	echo '</div><div data-clientharbor-types="video">';
	clientharbor_widget_control(
		$index,
		'video_source',
		$widget['video_source'],
		__( 'Video source', 'clientharbor' ),
		'select',
		array(
			'local'   => __( 'Local uploaded video', 'clientharbor' ),
			'youtube' => __( 'YouTube', 'clientharbor' ),
		)
	);
	clientharbor_widget_control( $index, 'description', $widget['description'], __( 'Video description', 'clientharbor' ) );
	clientharbor_widget_control( $index, 'lightbox', $widget['lightbox'], __( 'Open video in a lightbox', 'clientharbor' ), 'checkbox' );
	echo '</div>';
	foreach ( array(
		'image_id'   => array( __( 'Shortcut image attachment', 'clientharbor' ), 'link', 'image' ),
		'media_id'   => array( __( 'Local video attachment', 'clientharbor' ), 'video', 'video' ),
		'preview_id' => array( __( 'Optional video preview image', 'clientharbor' ), 'video', 'image' ),
	) as $field => $media ) {
		echo '<div data-clientharbor-types="' . esc_attr( $media[1] ) . '">';
		clientharbor_widget_control( $index, $field, $widget[ $field ], $media[0], 'number' );
		echo '<button type="button" class="button" data-clientharbor-media="' . esc_attr( $media[2] ) . '" data-clientharbor-media-field="' . esc_attr( $field ) . '">' . esc_html__( 'Choose from Media Library', 'clientharbor' ) . '</button></div>';
	}
	echo '<div data-clientharbor-types="rss">';
	clientharbor_widget_control( $index, 'feed_count', $widget['feed_count'], __( 'Feed items (1–10)', 'clientharbor' ), 'number' );
	foreach ( array(
		'feed_excerpt' => __( 'Show excerpt', 'clientharbor' ),
		'feed_date'    => __( 'Show date', 'clientharbor' ),
		'feed_author'  => __( 'Show author', 'clientharbor' ),
	) as $field => $label ) {
		clientharbor_widget_control( $index, $field, $widget[ $field ], $label, 'checkbox' ); }
	echo '</div><div data-clientharbor-types="script">';
	clientharbor_widget_control( $index, 'script_enabled', $widget['script_enabled'], __( 'Enable this trusted script', 'clientharbor' ), 'checkbox' );
	echo '</div>';
	clientharbor_widget_control(
		$index,
		'context',
		$widget['context'],
		__( 'Position', 'clientharbor' ),
		'select',
		array(
			'normal' => __( 'Main content', 'clientharbor' ),
			'side'   => __( 'Side column', 'clientharbor' ),
		)
	);
	clientharbor_widget_control(
		$index,
		'priority',
		$widget['priority'],
		__( 'Priority', 'clientharbor' ),
		'select',
		array(
			'high'    => __( 'High', 'clientharbor' ),
			'default' => __( 'Default', 'clientharbor' ),
			'low'     => __( 'Low', 'clientharbor' ),
		)
	);
	clientharbor_widget_control( $index, 'height', $widget['height'], __( 'Optional panel height in pixels (0 = natural)', 'clientharbor' ), 'number' );
	clientharbor_widget_control(
		$index,
		'overflow',
		$widget['overflow'],
		__( 'Long content', 'clientharbor' ),
		'select',
		array(
			'visible' => __( 'Keep all content visible', 'clientharbor' ),
			'auto'    => __( 'Scroll within the selected height', 'clientharbor' ),
		)
	);
	echo '<p><button type="button" class="button clientharbor-widget-up">' . esc_html__( 'Move up', 'clientharbor' ) . '</button> <button type="button" class="button clientharbor-widget-down">' . esc_html__( 'Move down', 'clientharbor' ) . '</button> <button type="button" class="button clientharbor-widget-remove">' . esc_html__( 'Remove', 'clientharbor' ) . '</button></p></fieldset>';
}

/**
 * Supplies one currently permitted saved script widget without rendering it.
 *
 * The viewer's source-authoring capability is not required. The saved author's
 * current permission and the record's live audience are checked independently.
 *
 * @since 1.0.0
 * @param string $format Requested JavaScript resource format.
 * @param array  $identity Canonical record and saved widget identities.
 * @return array|WP_Error Wrapped JavaScript body or a current policy error.
 */
function clientharbor_widget_script_asset( $format, $identity ) {
	if ( 'js' !== $format || ! is_array( $identity ) || array( 'record', 'widget' ) !== array_keys( $identity ) || ! is_string( $identity['widget'] ) || ! preg_match( '/^[a-zA-Z0-9_-]{1,64}$/D', $identity['widget'] ) ) {
		return new WP_Error( 'clientharbor_asset_identity', __( 'Choose an available script widget.', 'clientharbor' ), array( 'status' => 400 ) );
	}
	$record = clientharbor_record_asset_record( $identity['record'] );
	if ( is_wp_error( $record ) ) {
		return $record;
	}
	if ( 'widgets' !== $record['content_mode'] || true !== clientharbor_get_settings( 'code' )['enabled'] || clientharbor_branding_recovery() ) {
		return new WP_Error( 'clientharbor_asset_forbidden', __( 'This script widget is unavailable for your account.', 'clientharbor' ), array( 'status' => 403 ) );
	}
	$widgets = clientharbor_widgets_validate( $record['widgets'], false );
	if ( is_wp_error( $widgets ) ) {
		return $widgets;
	}
	foreach ( $widgets as $widget ) {
		if ( $identity['widget'] !== $widget['id'] ) {
			continue;
		}
		if ( 'script' !== $widget['type'] || true !== $widget['script_enabled'] || ! clientharbor_code_author_allowed( $widget['author'] ) ) {
			return new WP_Error( 'clientharbor_asset_forbidden', __( 'This script widget is inactive.', 'clientharbor' ), array( 'status' => 403 ) );
		}
		$widget = clientharbor_widget_validate_content( $widget, false );
		if ( is_wp_error( $widget ) ) {
			return $widget;
		}
		return array( 'body' => '(function(root){"use strict";if(!root){return;}' . "\n" . $widget['content'] . "\n" . '})(document.getElementById(' . wp_json_encode( 'clientharbor-widget-' . $widget['id'], JSON_HEX_TAG | JSON_HEX_AMP ) . '));' );
	}
	return new WP_Error( 'clientharbor_asset_widget', __( 'This script widget is unavailable.', 'clientharbor' ), array( 'status' => 404 ) );
}

clientharbor_register_asset_provider( 'widget-script', 'clientharbor_widget_script_asset' );
