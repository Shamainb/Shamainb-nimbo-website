<?php
/**
 * Content types: Services (one page each, listed on the homepage) and
 * Projects (portfolio tiles). Leads are registered in leads.php.
 *
 * @package NimboCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Icons a service can use. Files live in the theme's assets/images folder.
 *
 * @return array
 */
function nimbo_service_icons() {
	return array(
		'globe'     => __( 'Globe (websites, domains)', 'nimbo-core' ),
		'ecommerce' => __( 'Shop (e-commerce)', 'nimbo-core' ),
		'custom'    => __( 'Dashboard (custom systems)', 'nimbo-core' ),
		'growth'    => __( 'Chart (growth plans)', 'nimbo-core' ),
		'security'  => __( 'Shield (cybersecurity)', 'nimbo-core' ),
	);
}

/**
 * Register post types and meta.
 */
function nimbo_register_post_types() {
	register_post_type(
		'nimbo_service',
		array(
			'labels'        => array(
				'name'          => __( 'Services', 'nimbo-core' ),
				'singular_name' => __( 'Service', 'nimbo-core' ),
				'add_new_item'  => __( 'Add service', 'nimbo-core' ),
				'edit_item'     => __( 'Edit service', 'nimbo-core' ),
				'all_items'     => __( 'All services', 'nimbo-core' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'menu_icon'     => 'dashicons-portfolio',
			'menu_position' => 20,
			'has_archive'   => 'services',
			'rewrite'       => array( 'slug' => 'services', 'with_front' => false ),
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes', 'custom-fields', 'revisions' ),
			'template'      => array(
				array( 'core/heading', array( 'content' => __( 'What you get', 'nimbo-core' ) ) ),
				array( 'core/list' ),
				array( 'core/heading', array( 'content' => __( 'Who it’s for', 'nimbo-core' ) ) ),
				array( 'core/paragraph' ),
			),
		)
	);

	register_post_type(
		'nimbo_project',
		array(
			'labels'        => array(
				'name'          => __( 'Projects', 'nimbo-core' ),
				'singular_name' => __( 'Project', 'nimbo-core' ),
				'add_new_item'  => __( 'Add project', 'nimbo-core' ),
				'edit_item'     => __( 'Edit project', 'nimbo-core' ),
			),
			'public'        => true,
			'show_in_rest'  => true,
			'menu_icon'     => 'dashicons-format-gallery',
			'menu_position' => 21,
			'has_archive'   => 'work',
			'rewrite'       => array( 'slug' => 'work', 'with_front' => false ),
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
		)
	);

	$meta = array(
		'_nimbo_price_from' => __( 'Starting price shown as “From …”, e.g. R5 500', 'nimbo-core' ),
		'_nimbo_price_unit' => __( 'Optional unit, e.g. /month or /year', 'nimbo-core' ),
		'_nimbo_icon'       => __( 'Icon key', 'nimbo-core' ),
	);
	foreach ( $meta as $key => $desc ) {
		register_post_meta(
			'nimbo_service',
			$key,
			array(
				'type'              => 'string',
				'single'            => true,
				'description'       => $desc,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_text_field',
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
}
add_action( 'init', 'nimbo_register_post_types' );

/*
 * "Price and icon" box on the service edit screen.
 */
add_action(
	'add_meta_boxes_nimbo_service',
	function () {
		add_meta_box( 'nimbo-service-details', __( 'Price and icon', 'nimbo-core' ), 'nimbo_service_meta_box', 'nimbo_service', 'side', 'high' );
	}
);

/**
 * Render the service details box.
 *
 * @param WP_Post $post Post.
 */
function nimbo_service_meta_box( $post ) {
	wp_nonce_field( 'nimbo_service_meta', 'nimbo_service_meta_nonce' );
	$from = get_post_meta( $post->ID, '_nimbo_price_from', true );
	$unit = get_post_meta( $post->ID, '_nimbo_price_unit', true );
	$icon = get_post_meta( $post->ID, '_nimbo_icon', true );
	?>
	<p>
		<label for="nimbo-price-from"><strong><?php esc_html_e( 'From price', 'nimbo-core' ); ?></strong></label><br>
		<input type="text" id="nimbo-price-from" name="nimbo_price_from" value="<?php echo esc_attr( $from ); ?>" placeholder="R5 500" style="width:100%">
	</p>
	<p>
		<label for="nimbo-price-unit"><?php esc_html_e( 'Per (optional)', 'nimbo-core' ); ?></label><br>
		<input type="text" id="nimbo-price-unit" name="nimbo_price_unit" value="<?php echo esc_attr( $unit ); ?>" placeholder="/month" style="width:100%">
	</p>
	<p>
		<label for="nimbo-icon"><?php esc_html_e( 'Icon', 'nimbo-core' ); ?></label><br>
		<select id="nimbo-icon" name="nimbo_icon" style="width:100%">
			<?php foreach ( nimbo_service_icons() as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $icon, $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p class="description"><?php esc_html_e( 'The short description on the homepage list comes from the Excerpt. Drag services into order with the Order field.', 'nimbo-core' ); ?></p>
	<?php
}

add_action(
	'save_post_nimbo_service',
	function ( $post_id ) {
		if ( ! isset( $_POST['nimbo_service_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nimbo_service_meta_nonce'] ), 'nimbo_service_meta' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_nimbo_price_from', sanitize_text_field( wp_unslash( $_POST['nimbo_price_from'] ?? '' ) ) );
		update_post_meta( $post_id, '_nimbo_price_unit', sanitize_text_field( wp_unslash( $_POST['nimbo_price_unit'] ?? '' ) ) );
		$icon = sanitize_key( wp_unslash( $_POST['nimbo_icon'] ?? '' ) );
		update_post_meta( $post_id, '_nimbo_icon', array_key_exists( $icon, nimbo_service_icons() ) ? $icon : 'globe' );
	}
);

// Show services in menu order on their archive.
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( ! is_admin() && $q->is_main_query() && $q->is_post_type_archive( 'nimbo_service' ) ) {
			$q->set( 'orderby', array( 'menu_order' => 'ASC', 'title' => 'ASC' ) );
			$q->set( 'posts_per_page', 50 );
		}
	}
);

/**
 * Human price label, e.g. "From R5 500/month".
 *
 * @param int $post_id Service ID.
 * @return string
 */
function nimbo_service_price_label( $post_id ) {
	$from = trim( (string) get_post_meta( $post_id, '_nimbo_price_from', true ) );
	if ( '' === $from ) {
		return '';
	}
	$unit = trim( (string) get_post_meta( $post_id, '_nimbo_price_unit', true ) );
	/* translators: %s: price, e.g. R5 500 */
	return sprintf( __( 'From %s', 'nimbo-core' ), $from . $unit );
}

/**
 * Numeric price for structured data, e.g. "R5 500" → 5500.
 *
 * @param int $post_id Service ID.
 * @return float|null
 */
function nimbo_service_price_number( $post_id ) {
	$digits = preg_replace( '/[^\d.]/', '', (string) get_post_meta( $post_id, '_nimbo_price_from', true ) );
	return '' === $digits ? null : (float) $digits;
}
