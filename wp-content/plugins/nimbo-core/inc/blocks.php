<?php
/**
 * Dynamic blocks: services list, contact form, social links, contact
 * details and the price tag on a service page. They render on the server
 * so they always show current content; the editor shows a live preview.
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
				'title'    => __( 'Nimbo services list', 'nimbo-core' ),
				'supports' => array( 'align' => array( 'wide', 'full' ) ),
			),
			'contact-form'    => array( 'title' => __( 'Nimbo enquiry form', 'nimbo-core' ) ),
			'social-links'    => array( 'title' => __( 'Nimbo social icons', 'nimbo-core' ) ),
			'contact-details' => array( 'title' => __( 'Nimbo contact details', 'nimbo-core' ) ),
			'service-price'   => array( 'title' => __( 'Service “From” price', 'nimbo-core' ) ),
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
	$attrs = get_block_wrapper_attributes( array( 'class' => $class ) );
	return $attrs ? $attrs : 'class="' . esc_attr( $class ) . '"';
}

/**
 * Icon URL from the active theme, if it ships that icon.
 *
 * @param string $key Icon key.
 * @return string
 */
function nimbo_icon_url( $key ) {
	$file = 'assets/images/icon-' . sanitize_key( $key ) . '.png';
	return file_exists( get_theme_file_path( $file ) ) ? get_theme_file_uri( $file ) : '';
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
 * Services list (homepage and /services/).
 *
 * @return string
 */
function nimbo_render_services_list() {
	$services = nimbo_get_services();
	if ( ! $services ) {
		return current_user_can( 'edit_posts' ) ? '<p>' . esc_html__( 'Add services under Services in the dashboard and they will appear here.', 'nimbo-core' ) . '</p>' : '';
	}
	$html = '<ul ' . nimbo_wrapper( 'nimbo-services-list' ) . '>';
	foreach ( $services as $s ) {
		$icon  = nimbo_icon_url( get_post_meta( $s->ID, '_nimbo_icon', true ) ?: 'globe' );
		$price = nimbo_service_price_label( $s->ID );
		$html .= '<li class="nimbo-service-row"><a class="nimbo-service-link" href="' . esc_url( get_permalink( $s ) ) . '">';
		$html .= $icon ? '<img class="nimbo-service-icon" src="' . esc_url( $icon ) . '" alt="" width="30" height="30" loading="lazy">' : '<span class="nimbo-service-icon"></span>';
		$html .= '<span class="nimbo-service-name">' . esc_html( get_the_title( $s ) ) . '</span>';
		$html .= '<span class="nimbo-service-desc">' . esc_html( wp_strip_all_tags( get_the_excerpt( $s ) ) ) . '</span>';
		$html .= '<span class="nimbo-service-price">' . esc_html( $price ) . '</span>';
		$html .= '<span class="nimbo-service-go" aria-hidden="true"></span>';
		$html .= '</a></li>';
	}
	return $html . '</ul>';
}

/**
 * Price tag on a single service page.
 *
 * @param array    $attrs   Attributes.
 * @param string   $content Content.
 * @param WP_Block $block   Block.
 * @return string
 */
function nimbo_render_service_price( $attrs, $content = '', $block = null ) {
	$id = $block && isset( $block->context['postId'] ) ? (int) $block->context['postId'] : get_the_ID();
	if ( ! $id ) {
		return '';
	}
	$label = nimbo_service_price_label( $id );
	return $label ? '<p ' . nimbo_wrapper( 'nimbo-price' ) . '><span class="nimbo-price-tag">' . esc_html( $label ) . '</span></p>' : '';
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

	$services = nimbo_get_services();
	ob_start();
	?>
	<div <?php echo nimbo_wrapper( 'nimbo-form-wrap' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>>
		<?php if ( isset( $messages[ $code ] ) ) : ?>
			<p class="nimbo-form-msg <?php echo esc_attr( $messages[ $code ][0] ); ?>" role="status"><?php echo esc_html( $messages[ $code ][1] ); ?></p>
		<?php endif; ?>
		<form class="nimbo-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="nimbo_lead">
			<input type="hidden" name="nimbo_t" value="<?php echo esc_attr( nimbo_form_token() ); ?>">
			<?php wp_nonce_field( 'nimbo_lead', 'nimbo_nonce', false ); ?>
			<p class="nimbo-field" style="position:absolute;left:-9999px" aria-hidden="true">
				<label for="nimbo-website">Leave this empty</label>
				<input type="text" id="nimbo-website" name="nimbo_website" tabindex="-1" autocomplete="off">
			</p>
			<p class="nimbo-field">
				<label class="screen-reader-text" for="nimbo-name"><?php esc_html_e( 'Name', 'nimbo-core' ); ?></label>
				<input type="text" id="nimbo-name" name="nimbo_name" placeholder="<?php esc_attr_e( 'Name', 'nimbo-core' ); ?>" autocomplete="name" required maxlength="120">
			</p>
			<div class="nimbo-row">
				<p class="nimbo-field">
					<label class="screen-reader-text" for="nimbo-email"><?php esc_html_e( 'Email', 'nimbo-core' ); ?></label>
					<input type="email" id="nimbo-email" name="nimbo_email" placeholder="<?php esc_attr_e( 'Email', 'nimbo-core' ); ?>" autocomplete="email" required>
				</p>
				<p class="nimbo-field">
					<label class="screen-reader-text" for="nimbo-phone"><?php esc_html_e( 'Phone or WhatsApp (optional)', 'nimbo-core' ); ?></label>
					<input type="tel" id="nimbo-phone" name="nimbo_phone" placeholder="<?php esc_attr_e( 'WhatsApp (optional)', 'nimbo-core' ); ?>" autocomplete="tel" maxlength="40">
				</p>
			</div>
			<?php if ( $services ) : ?>
				<p class="nimbo-field">
					<label class="screen-reader-text" for="nimbo-service"><?php esc_html_e( 'What do you need?', 'nimbo-core' ); ?></label>
					<select id="nimbo-service" name="nimbo_service">
						<option value=""><?php esc_html_e( 'What do you need?', 'nimbo-core' ); ?></option>
						<?php foreach ( $services as $s ) : ?>
							<option <?php selected( is_singular( 'nimbo_service' ) && get_queried_object_id() === $s->ID ); ?>><?php echo esc_html( get_the_title( $s ) ); ?></option>
						<?php endforeach; ?>
						<option><?php esc_html_e( 'Not sure yet', 'nimbo-core' ); ?></option>
					</select>
				</p>
			<?php endif; ?>
			<p class="nimbo-field">
				<label class="screen-reader-text" for="nimbo-message"><?php esc_html_e( 'Message', 'nimbo-core' ); ?></label>
				<textarea id="nimbo-message" name="nimbo_message" placeholder="<?php esc_attr_e( 'Message', 'nimbo-core' ); ?>" rows="4" required maxlength="5000"></textarea>
			</p>
			<button type="submit" class="nimbo-submit"><?php esc_html_e( 'Send message', 'nimbo-core' ); ?></button>
		</form>
	</div>
	<?php
	return (string) ob_get_clean();
}

/**
 * Social icons from Settings → Nimbo.
 *
 * @param array $attrs Attributes.
 * @return string
 */
function nimbo_render_social_links( $attrs = array() ) {
	$links = array();
	$wa    = nimbo_setting( 'whatsapp' );
	if ( $wa ) {
		$links[] = array( 'https://wa.me/' . $wa, 'whatsapp', __( 'WhatsApp Nimbo', 'nimbo-core' ) );
	}
	if ( nimbo_setting( 'instagram' ) ) {
		$links[] = array( nimbo_setting( 'instagram' ), 'instagram', __( 'Nimbo on Instagram', 'nimbo-core' ) );
	}
	if ( nimbo_setting( 'facebook' ) ) {
		$links[] = array( nimbo_setting( 'facebook' ), 'facebook', __( 'Nimbo on Facebook', 'nimbo-core' ) );
	}
	if ( ! $links ) {
		return '';
	}
	$html = '<ul ' . nimbo_wrapper( 'nimbo-socials' ) . '>';
	foreach ( $links as $l ) {
		$icon  = nimbo_icon_url( $l[1] );
		$html .= '<li><a href="' . esc_url( $l[0] ) . '" target="_blank" rel="noopener" aria-label="' . esc_attr( $l[2] ) . '">';
		$html .= $icon ? '<img src="' . esc_url( $icon ) . '" alt="" width="40" height="40" loading="lazy">' : esc_html( $l[2] );
		$html .= '</a></li>';
	}
	return $html . '</ul>';
}

/**
 * Email, phone and Google profile link for the footer.
 *
 * @return string
 */
function nimbo_render_contact_details() {
	$items = array();
	$email = nimbo_setting( 'business_email' );
	$phone = nimbo_setting( 'phone' );
	if ( $email ) {
		$items[] = '<a href="mailto:' . esc_attr( $email ) . '">' . esc_html( $email ) . '</a>';
	}
	if ( $phone ) {
		$items[] = '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a>';
	}
	foreach ( array( 'google_profile' => __( 'Google reviews', 'nimbo-core' ), 'linkedin' => __( 'LinkedIn', 'nimbo-core' ) ) as $key => $label ) {
		if ( nimbo_setting( $key ) ) {
			$items[] = '<a href="' . esc_url( nimbo_setting( $key ) ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
		}
	}
	return $items ? '<p ' . nimbo_wrapper( 'nimbo-contact-details' ) . '>' . implode( '', $items ) . '</p>' : '';
}
