<?php
/**
 * Dynamic blocks: service cards, project tiles, contact rows, the enquiry
 * form, social links and footer contact details. They render on the server
 * so they always show current content; the editor shows a live preview.
 *
 * The website shows no prices (decided 2026-11-30).
 *
 * @package NimboCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action(
	'init',
	function () {
		wp_register_script(
			'nimbo-core-editor',
			NIMBO_CORE_URL . 'assets/editor.js',
			array( 'wp-blocks', 'wp-element', 'wp-server-side-render', 'wp-block-editor', 'wp-i18n' ),
			NIMBO_CORE_VERSION,
			true
		);

		$blocks = array(
			'services-list'   => array(
				'title'    => __( 'Nimbo service cards', 'nimbo-core' ),
				'supports' => array( 'align' => array( 'wide', 'full' ) ),
			),
			'projects-grid'   => array( 'title' => __( 'Nimbo project tiles', 'nimbo-core' ) ),
			'contact-rows'    => array( 'title' => __( 'Nimbo WhatsApp, call and email buttons', 'nimbo-core' ) ),
			'contact-form'    => array( 'title' => __( 'Nimbo enquiry form', 'nimbo-core' ) ),
			'social-links'    => array( 'title' => __( 'Nimbo social links', 'nimbo-core' ) ),
			'contact-details' => array( 'title' => __( 'Nimbo contact details', 'nimbo-core' ) ),
			// Kept so older saved templates don't break; prints nothing.
			'service-price'   => array( 'title' => __( 'Service price (not shown)', 'nimbo-core' ) ),
		);
		foreach ( $blocks as $slug => $args ) {
			register_block_type(
				'nimbo/' . $slug,
				array(
					'api_version'     => 3,
					'title'           => $args['title'],
					'category'        => 'widgets',
					'editor_script'   => 'nimbo-core-editor',
					'supports'        => array_merge( array( 'html' => false, 'className' => true ), $args['supports'] ?? array() ),
					'attributes'      => array(
						'className' => array( 'type' => 'string' ),
						'align'     => array( 'type' => 'string' ),
					),
					'uses_context'    => array( 'postId', 'postType' ),
					'render_callback' => 'nimbo_render_' . str_replace( '-', '_', $slug ),
				)
			);
		}
	}
);

/**
 * Wrapper attributes helper that works outside the block editor context too.
 *
 * @param string $class Extra class.
 * @return string
 */
function nimbo_wrapper( $class ) {
	$attrs = WP_Block_Supports::$block_to_render ? get_block_wrapper_attributes( array( 'class' => $class ) ) : '';
	return $attrs ? $attrs : 'class="' . esc_attr( $class ) . '"';
}

/**
 * Inline line icon (24px grid, stroke style).
 *
 * @param string $key   Icon key.
 * @param string $color Stroke colour.
 * @param int    $size  Pixel size.
 * @return string
 */
function nimbo_svg_icon( $key, $color = '#00203f', $size = 24 ) {
	$paths = array(
		'globe'     => '<circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
		'ecommerce' => '<path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4zM3 6h18M16 10a4 4 0 0 1-8 0"/>',
		'custom'    => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/>',
		'security'  => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
		'growth'    => '<path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 6-6"/><path d="M16 8h4v4"/>',
		'chat'      => '<path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-4-1L3 20l1.2-4.5A8.4 8.4 0 0 1 3 11.5 8.5 8.5 0 0 1 12 3a8.5 8.5 0 0 1 9 8.5z"/>',
		'phone'     => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>',
		'mail'      => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
	);
	if ( ! isset( $paths[ $key ] ) ) {
		$key = 'globe';
	}
	return sprintf(
		'<svg width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="%2$s" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">%3$s</svg>',
		(int) $size,
		esc_attr( $color ),
		$paths[ $key ]
	);
}

/**
 * Published services in menu order.
 *
 * @return WP_Post[]
 */
function nimbo_get_services() {
	return get_posts(
		array(
			'post_type'      => 'nimbo_service',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'orderby'        => array( 'menu_order' => 'ASC', 'title' => 'ASC' ),
		)
	);
}

/**
 * Service cards: price-list style row, one big highlighted card.
 *
 * @return string
 */
function nimbo_render_services_list() {
	$cards = array_values(
		array_filter(
			nimbo_get_services(),
			function ( $s ) {
				return 'extra' !== get_post_meta( $s->ID, '_nimbo_display', true );
			}
		)
	);
	if ( ! $cards ) {
		return current_user_can( 'edit_posts' ) ? '<p>' . esc_html__( 'Add services under Services in the dashboard and they will appear here.', 'nimbo-core' ) . '</p>' : '';
	}
	$last = count( $cards ) - 1;
	$html = '<div ' . nimbo_wrapper( 'n-cards n-cards-' . count( $cards ) ) . '>';
	foreach ( $cards as $k => $s ) {
		$hot    = 'featured' === get_post_meta( $s->ID, '_nimbo_display', true );
		$size   = $hot ? ' hot' : ( ( 0 === $k || $last === $k ) ? ' sm' : '' );
		$icon   = get_post_meta( $s->ID, '_nimbo_icon', true );
		$for    = get_post_meta( $s->ID, '_nimbo_card_for', true );
		$points = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $s->ID, '_nimbo_points', true ) ) ) );
		$title  = get_the_title( $s );

		$html .= '<article class="n-card n-rv' . $size . '" style="transition-delay:' . ( $k * 80 ) . 'ms">';
		$html .= $hot ? '<span class="n-badge">' . esc_html__( 'Start here', 'nimbo-core' ) . '</span>' : '';
		$html .= '<div class="n-ic">' . nimbo_svg_icon( $icon, $hot ? '#00e8e8' : '#00203f', $hot ? 30 : 26 ) . '</div>';
		$html .= $for ? '<span class="n-for">' . esc_html( $for ) . '</span>' : '';
		$html .= '<h3><a href="' . esc_url( get_permalink( $s ) ) . '">' . esc_html( $title ) . '</a></h3>';
		$html .= '<p>' . esc_html( wp_strip_all_tags( get_the_excerpt( $s ) ) ) . '</p>';
		if ( $points ) {
			$html .= '<ul>';
			foreach ( $points as $pt ) {
				$html .= '<li>' . esc_html( $pt ) . '</li>';
			}
			$html .= '</ul>';
		}
		$html .= '<a class="n-btn2" href="' . esc_url( get_permalink( $s ) ) . '">';
		/* translators: %s: service name */
		$html .= $hot ? esc_html__( 'Get a website', 'nimbo-core' ) : esc_html__( 'Find out more', 'nimbo-core' );
		$html .= '<span class="screen-reader-text"> ' . esc_html( sprintf( __( 'about %s', 'nimbo-core' ), $title ) ) . '</span></a>';
		$html .= '</article>';
	}
	return $html . '</div>';
}

/**
 * Old price block: prices are no longer shown anywhere.
 *
 * @return string
 */
function nimbo_render_service_price() {
	return '';
}

/**
 * Project tiles: phone screenshot on a coloured tile, title and label.
 *
 * @return string
 */
function nimbo_render_projects_grid() {
	$projects = get_posts(
		array(
			'post_type'      => 'nimbo_project',
			'post_status'    => 'publish',
			'posts_per_page' => 6,
			'orderby'        => array( 'menu_order' => 'ASC', 'date' => 'DESC' ),
		)
	);
	if ( ! $projects ) {
		return current_user_can( 'edit_posts' ) ? '<p>' . esc_html__( 'Add projects under Projects in the dashboard and they will appear here.', 'nimbo-core' ) . '</p>' : '';
	}
	$html = '<div ' . nimbo_wrapper( 'n-projects' ) . '>';
	foreach ( $projects as $k => $p ) {
		$bg  = sanitize_hex_color( get_post_meta( $p->ID, '_nimbo_bg', true ) );
		$tag = get_post_meta( $p->ID, '_nimbo_tag', true );
		$img = get_the_post_thumbnail( $p, 'large', array( 'alt' => get_the_title( $p ), 'loading' => 'lazy' ) );

		$html .= '<article class="n-proj n-rv" style="transition-delay:' . ( $k * 100 ) . 'ms">';
		$html .= '<div class="n-box" style="background:' . esc_attr( $bg ? $bg : '#00203f' ) . '"><div class="n-phone">' . $img . '</div></div>';
		$html .= '<div class="n-meta"><h3>' . esc_html( get_the_title( $p ) ) . '</h3>';
		$html .= $tag ? '<span class="n-tag">' . esc_html( $tag ) . '</span>' : '';
		$html .= '</div></article>';
	}
	return $html . '</div>';
}

/**
 * WhatsApp / call / email rows for the contact panel.
 *
 * @return string
 */
function nimbo_render_contact_rows() {
	$rows  = array();
	$wa    = nimbo_setting( 'whatsapp' );
	$phone = nimbo_setting( 'phone' );
	$email = nimbo_setting( 'business_email' );
	if ( $wa ) {
		$rows[] = array( 'chat', __( 'WhatsApp', 'nimbo-core' ), $phone ? $phone : '+' . $wa, 'https://wa.me/' . $wa );
	}
	if ( $phone ) {
		$rows[] = array( 'phone', __( 'Call us', 'nimbo-core' ), $phone, 'tel:' . preg_replace( '/[^\d+]/', '', $phone ) );
	}
	if ( $email ) {
		$rows[] = array( 'mail', __( 'Email', 'nimbo-core' ), $email, 'mailto:' . $email );
	}
	if ( ! $rows ) {
		return '';
	}
	$html = '<div ' . nimbo_wrapper( 'n-rows' ) . '>';
	foreach ( $rows as $r ) {
		$ext   = str_starts_with( $r[3], 'https' ) ? ' target="_blank" rel="noopener"' : '';
		$html .= '<a class="n-row" href="' . esc_url( $r[3], array( 'https', 'tel', 'mailto' ) ) . '"' . $ext . '>';
		$html .= '<span class="n-ic">' . nimbo_svg_icon( $r[0], '#00203f', 20 ) . '</span>';
		$html .= '<span><small>' . esc_html( $r[1] ) . '</small><strong>' . esc_html( $r[2] ) . '</strong></span>';
		$html .= '<span class="n-go" aria-hidden="true">↗</span></a>';
	}
	return $html . '</div>';
}

/**
 * Choices for "What can we help with?".
 *
 * @return string[]
 */
function nimbo_form_topics() {
	return array(
		__( 'Website', 'nimbo-core' ),
		__( 'Online store', 'nimbo-core' ),
		__( 'Business system', 'nimbo-core' ),
		__( 'Cybersecurity', 'nimbo-core' ),
		__( 'SEO', 'nimbo-core' ),
		__( 'Domain & email', 'nimbo-core' ),
		__( 'See our work', 'nimbo-core' ),
		__( 'Not sure yet', 'nimbo-core' ),
	);
}

/**
 * Enquiry form.
 *
 * @return string
 */
function nimbo_render_contact_form() {
	$messages = array(
		'ok'      => array( 'is-ok', __( 'Thanks, your message is in. We’ll reply within one working day.', 'nimbo-core' ) ),
		'missing' => array( 'is-error', __( 'Please add your name, a valid email address and a message, then send again.', 'nimbo-core' ) ),
		'expired' => array( 'is-error', __( 'The form had expired. Please send your message again.', 'nimbo-core' ) ),
		'limit'   => array( 'is-error', __( 'You’ve sent several messages in the last hour. Please WhatsApp us instead, or try again later.', 'nimbo-core' ) ),
		'error'   => array( 'is-error', __( 'Something went wrong saving your message. Please WhatsApp us instead.', 'nimbo-core' ) ),
	);
	$code     = isset( $_GET['nimbo_form'] ) ? sanitize_key( $_GET['nimbo_form'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

	// Pre-tick the matching topic on a service page.
	$preset = '';
	if ( is_singular( 'nimbo_service' ) ) {
		$map    = array( 'websites' => 0, 'e-commerce' => 1, 'custom-business-systems' => 2, 'cybersecurity' => 3, 'domains-email-hosting' => 5 );
		$slug   = get_post_field( 'post_name', get_queried_object_id() );
		$preset = isset( $map[ $slug ] ) ? nimbo_form_topics()[ $map[ $slug ] ] : '';
	} elseif ( isset( $_GET['topic'] ) && 'work' === $_GET['topic'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$preset = __( 'See our work', 'nimbo-core' );
	}

	ob_start();
	?>
	<div <?php echo nimbo_wrapper( 'n-form n-rv' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<div class="n-form-head">
			<h2><?php esc_html_e( 'Start your project', 'nimbo-core' ); ?></h2>
			<p><?php esc_html_e( 'Tell us a little about your business and we’ll get back to you within one working day.', 'nimbo-core' ); ?></p>
		</div>
		<?php if ( isset( $messages[ $code ] ) ) : ?>
			<p class="n-form-msg <?php echo esc_attr( $messages[ $code ][0] ); ?>" role="status"><?php echo esc_html( $messages[ $code ][1] ); ?></p>
		<?php endif; ?>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="nimbo_lead">
			<input type="hidden" name="nimbo_t" value="<?php echo esc_attr( nimbo_form_token() ); ?>">
			<?php wp_nonce_field( 'nimbo_lead', 'nimbo_nonce', false ); ?>
			<p class="n-hp" aria-hidden="true">
				<label for="nimbo-website">Leave this empty</label>
				<input type="text" id="nimbo-website" name="nimbo_website" tabindex="-1" autocomplete="off">
			</p>
			<div class="n-two">
				<label><?php esc_html_e( 'Full name', 'nimbo-core' ); ?><input type="text" name="nimbo_name" placeholder="Jane Mokoena" autocomplete="name" required maxlength="120"></label>
				<label><?php esc_html_e( 'Business name', 'nimbo-core' ); ?><input type="text" name="nimbo_business" placeholder="<?php esc_attr_e( 'Your business', 'nimbo-core' ); ?>" autocomplete="organization" maxlength="120"></label>
			</div>
			<div class="n-two">
				<label><?php esc_html_e( 'Email', 'nimbo-core' ); ?><input type="email" name="nimbo_email" placeholder="you@business.co.za" autocomplete="email" required></label>
				<label><?php esc_html_e( 'WhatsApp number', 'nimbo-core' ); ?><input type="tel" name="nimbo_phone" placeholder="+27 …" autocomplete="tel" maxlength="40"></label>
			</div>
			<fieldset class="n-opts">
				<legend><?php esc_html_e( 'What can we help with?', 'nimbo-core' ); ?></legend>
				<?php foreach ( nimbo_form_topics() as $t ) : ?>
					<label class="n-opt"><input type="checkbox" name="nimbo_topics[]" value="<?php echo esc_attr( $t ); ?>" <?php checked( $preset, $t ); ?>><span><?php echo esc_html( $t ); ?></span></label>
				<?php endforeach; ?>
			</fieldset>
			<label><?php esc_html_e( 'Message', 'nimbo-core' ); ?><textarea name="nimbo_message" rows="4" required maxlength="5000" placeholder="<?php esc_attr_e( 'A few lines about your business and what you have in mind', 'nimbo-core' ); ?>"></textarea></label>
			<div class="n-fend">
				<span><?php esc_html_e( 'We only use your details to reply to you.', 'nimbo-core' ); ?></span>
				<button type="submit" class="n-btn n-btn-navy"><?php esc_html_e( 'Send enquiry', 'nimbo-core' ); ?><span class="n-ar" aria-hidden="true">→</span></button>
			</div>
		</form>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Social profile links from Settings → Nimbo (hidden until they exist).
 *
 * @return string
 */
function nimbo_render_social_links() {
	$links = array();
	foreach ( array( 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'google_profile' => __( 'Google reviews', 'nimbo-core' ) ) as $key => $label ) {
		if ( nimbo_setting( $key ) ) {
			$links[] = '<a href="' . esc_url( nimbo_setting( $key ) ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
		}
	}
	if ( ! $links ) {
		return '';
	}
	return '<div ' . nimbo_wrapper( 'n-fcol' ) . '><b>' . esc_html__( 'Follow', 'nimbo-core' ) . '</b>' . implode( '', $links ) . '</div>';
}

/**
 * Footer contact column: email, phone, WhatsApp.
 *
 * @return string
 */
function nimbo_render_contact_details() {
	$items = array();
	$email = nimbo_setting( 'business_email' );
	$phone = nimbo_setting( 'phone' );
	$wa    = nimbo_setting( 'whatsapp' );
	if ( $email ) {
		$items[] = '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
	}
	if ( $phone ) {
		$items[] = '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>';
	}
	if ( $wa ) {
		$items[] = '<a href="https://wa.me/' . esc_attr( $wa ) . '" target="_blank" rel="noopener">' . esc_html__( 'WhatsApp us', 'nimbo-core' ) . '</a>';
	}
	return $items ? '<div ' . nimbo_wrapper( 'n-fcol' ) . '><b>' . esc_html__( 'Contact', 'nimbo-core' ) . '</b>' . implode( '', $items ) . '</div>' : '';
}

/*
 * Floating WhatsApp button on every front-end page (hidden while the contact
 * section is on screen; see nimbo.js). Off when no WhatsApp number is set.
 */
add_action(
	'wp_footer',
	function () {
		$wa = nimbo_setting( 'whatsapp' );
		if ( ! $wa || is_admin() ) {
			return;
		}
		printf(
			'<a class="n-wa-float" href="%s" target="_blank" rel="noopener" aria-label="%s"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/><path d="M9.5 9.2c.3 1.7 1.6 3.2 3.4 3.9l.9-.9 1.6.7-.3 1.4c-2.9.1-5.7-2.6-5.8-5.6l1.4-.3.7 1.6z" fill="currentColor" stroke="none"/></svg></a>' . "\n",
			esc_url( 'https://wa.me/' . $wa ),
			esc_attr__( 'Chat with Nimbo Agency on WhatsApp', 'nimbo-core' )
		);
	}
);
