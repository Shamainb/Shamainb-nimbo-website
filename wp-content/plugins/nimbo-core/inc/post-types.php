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
		'mail'      => __( 'Envelope (email)', 'nimbo-core' ),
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
			// Private for now: the sample projects are concepts, not client work,
			// so they get no public pages, archive or sitemap entry.
			'public'        => false,
			'show_ui'       => true,
			'show_in_menu'  => true,
			'show_in_rest'  => true,
			'menu_icon'     => 'dashicons-format-gallery',
			'menu_position' => 21,
			'has_archive'   => false,
			'rewrite'       => false,
			'supports'      => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
		)
	);

	$meta = array(
		'_nimbo_icon'     => __( 'Icon key', 'nimbo-core' ),
		'_nimbo_card_for' => __( 'Small label above the title, e.g. For shops & brands', 'nimbo-core' ),
		'_nimbo_points'   => __( 'What is included, one per line', 'nimbo-core' ),
		'_nimbo_display'  => __( 'card, featured or extra', 'nimbo-core' ),
		'_nimbo_tag'      => __( 'Project label, e.g. Website', 'nimbo-core' ),
		'_nimbo_bg'       => __( 'Project tile colour', 'nimbo-core' ),
	);
	foreach ( $meta as $key => $desc ) {
		register_post_meta(
			in_array( $key, array( '_nimbo_tag', '_nimbo_bg' ), true ) ? 'nimbo_project' : 'nimbo_service',
			$key,
			array(
				'type'              => 'string',
				'single'            => true,
				'description'       => $desc,
				'show_in_rest'      => true,
				'sanitize_callback' => 'sanitize_textarea_field',
				'auth_callback'     => function () {
					return current_user_can( 'edit_posts' );
				},
			)
		);
	}
}
add_action( 'init', 'nimbo_register_post_types' );

/**
 * How a service shows on the homepage.
 *
 * @return array
 */
function nimbo_service_displays() {
	return array(
		'card'     => __( 'Card', 'nimbo-core' ),
		'featured' => __( 'Big highlighted card ("Start here")', 'nimbo-core' ),
		'extra'    => __( 'Not a card (listed under "Also available")', 'nimbo-core' ),
	);
}

/*
 * "Homepage card" box on the service edit screen. No prices: the website
 * does not show prices (Shamain, 2026-11-30). Quotes are given in person.
 */
add_action(
	'add_meta_boxes_nimbo_service',
	function () {
		add_meta_box( 'nimbo-service-details', __( 'Homepage card', 'nimbo-core' ), 'nimbo_service_meta_box', 'nimbo_service', 'side', 'high' );
	}
);

/**
 * Render the service details box.
 *
 * @param WP_Post $post Post.
 */
function nimbo_service_meta_box( $post ) {
	wp_nonce_field( 'nimbo_service_meta', 'nimbo_service_meta_nonce' );
	$icon    = get_post_meta( $post->ID, '_nimbo_icon', true );
	$for     = get_post_meta( $post->ID, '_nimbo_card_for', true );
	$points  = get_post_meta( $post->ID, '_nimbo_points', true );
	$display = get_post_meta( $post->ID, '_nimbo_display', true );
	?>
	<p>
		<label for="nimbo-display"><strong><?php esc_html_e( 'Show as', 'nimbo-core' ); ?></strong></label><br>
		<select id="nimbo-display" name="nimbo_display" style="width:100%">
			<?php foreach ( nimbo_service_displays() as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $display ? $display : 'card', $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p>
		<label for="nimbo-card-for"><?php esc_html_e( 'Small label', 'nimbo-core' ); ?></label><br>
		<input type="text" id="nimbo-card-for" name="nimbo_card_for" value="<?php echo esc_attr( $for ); ?>" placeholder="For shops &amp; brands" style="width:100%">
	</p>
	<p>
		<label for="nimbo-points"><?php esc_html_e( 'What’s included (one per line)', 'nimbo-core' ); ?></label><br>
		<textarea id="nimbo-points" name="nimbo_points" rows="4" style="width:100%"><?php echo esc_textarea( $points ); ?></textarea>
	</p>
	<p>
		<label for="nimbo-icon"><?php esc_html_e( 'Icon', 'nimbo-core' ); ?></label><br>
		<select id="nimbo-icon" name="nimbo_icon" style="width:100%">
			<?php foreach ( nimbo_service_icons() as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $icon, $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
	</p>
	<p class="description"><?php esc_html_e( 'The sentence on the card comes from the Excerpt. Set the order with the Order field.', 'nimbo-core' ); ?></p>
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
		$icon    = sanitize_key( wp_unslash( $_POST['nimbo_icon'] ?? '' ) );
		$display = sanitize_key( wp_unslash( $_POST['nimbo_display'] ?? '' ) );
		update_post_meta( $post_id, '_nimbo_icon', array_key_exists( $icon, nimbo_service_icons() ) ? $icon : 'globe' );
		update_post_meta( $post_id, '_nimbo_display', array_key_exists( $display, nimbo_service_displays() ) ? $display : 'card' );
		update_post_meta( $post_id, '_nimbo_card_for', sanitize_text_field( wp_unslash( $_POST['nimbo_card_for'] ?? '' ) ) );
		update_post_meta( $post_id, '_nimbo_points', sanitize_textarea_field( wp_unslash( $_POST['nimbo_points'] ?? '' ) ) );
	}
);

/*
 * "Project tile" box on the project edit screen.
 */
add_action(
	'add_meta_boxes_nimbo_project',
	function () {
		add_meta_box( 'nimbo-project-details', __( 'Project tile', 'nimbo-core' ), 'nimbo_project_meta_box', 'nimbo_project', 'side', 'high' );
	}
);

/**
 * Render the project details box.
 *
 * @param WP_Post $post Post.
 */
function nimbo_project_meta_box( $post ) {
	wp_nonce_field( 'nimbo_project_meta', 'nimbo_project_meta_nonce' );
	$tag = get_post_meta( $post->ID, '_nimbo_tag', true );
	$bg  = get_post_meta( $post->ID, '_nimbo_bg', true );
	?>
	<p>
		<label for="nimbo-tag"><strong><?php esc_html_e( 'Label', 'nimbo-core' ); ?></strong></label><br>
		<input type="text" id="nimbo-tag" name="nimbo_tag" value="<?php echo esc_attr( $tag ); ?>" placeholder="Website" style="width:100%">
	</p>
	<p>
		<label for="nimbo-bg"><?php esc_html_e( 'Tile colour', 'nimbo-core' ); ?></label><br>
		<input type="color" id="nimbo-bg" name="nimbo_bg" value="<?php echo esc_attr( $bg ? $bg : '#00203f' ); ?>">
	</p>
	<p class="description"><?php esc_html_e( 'The Featured image is the phone screenshot shown on the tile (portrait, about 440 × 900).', 'nimbo-core' ); ?></p>
	<?php
}

add_action(
	'save_post_nimbo_project',
	function ( $post_id ) {
		if ( ! isset( $_POST['nimbo_project_meta_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nimbo_project_meta_nonce'] ), 'nimbo_project_meta' ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		update_post_meta( $post_id, '_nimbo_tag', sanitize_text_field( wp_unslash( $_POST['nimbo_tag'] ?? '' ) ) );
		$bg = sanitize_hex_color( wp_unslash( $_POST['nimbo_bg'] ?? '' ) );
		update_post_meta( $post_id, '_nimbo_bg', $bg ? $bg : '#00203f' );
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

/*
 * Online stores were merged into the Websites page (Dec 2026). Send the old
 * address there so links and Google results keep working.
 */
add_action(
	'template_redirect',
	function () {
		if ( is_404() && preg_match( '#^/services/e-commerce/?$#', (string) wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH ) ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			wp_safe_redirect( home_url( '/services/websites/#online-store' ), 301 );
			exit;
		}
	}
);
