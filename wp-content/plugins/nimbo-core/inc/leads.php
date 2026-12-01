<?php
/**
 * Leads: the contact form saves every enquiry here and emails Nimbo.
 *
 * Spam protection without a third-party service: hidden honeypot
 * field, signed timestamp (too fast = bot) and a per-visitor hourly limit.
 *
 * @package NimboCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lead pipeline statuses.
 *
 * @return array
 */
function nimbo_lead_statuses() {
	return array(
		'new'       => __( 'New', 'nimbo-core' ),
		'contacted' => __( 'Contacted', 'nimbo-core' ),
		'proposal'  => __( 'Proposal sent', 'nimbo-core' ),
		'won'       => __( 'Won', 'nimbo-core' ),
		'lost'      => __( 'Lost', 'nimbo-core' ),
	);
}

add_action(
	'init',
	function () {
		register_post_type(
			'nimbo_lead',
			array(
				'labels'              => array(
					'name'          => __( 'Leads', 'nimbo-core' ),
					'singular_name' => __( 'Lead', 'nimbo-core' ),
					'edit_item'     => __( 'Lead', 'nimbo-core' ),
					'all_items'     => __( 'All leads', 'nimbo-core' ),
					'not_found'     => __( 'No enquiries yet. They appear here when someone fills in the contact form.', 'nimbo-core' ),
				),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => true,
				'show_in_rest'        => false,
				'menu_icon'           => 'dashicons-email-alt',
				'menu_position'       => 3,
				'supports'            => array( 'title' ),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
				'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
			)
		);
	}
);

/*
 * ---------- Form submission ----------
 */

/**
 * Signed timestamp for the time trap.
 *
 * @return string
 */
function nimbo_form_token() {
	$t = time();
	return $t . '.' . substr( wp_hash( 'nimbo_form|' . $t ), 0, 16 );
}

/**
 * Seconds since the form was rendered, or -1 if the token is invalid.
 *
 * @param string $token Token from the form.
 * @return int
 */
function nimbo_form_age( $token ) {
	$parts = explode( '.', (string) $token );
	if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
		return -1;
	}
	if ( ! hash_equals( substr( wp_hash( 'nimbo_form|' . $parts[0] ), 0, 16 ), $parts[1] ) ) {
		return -1;
	}
	return time() - (int) $parts[0];
}

/**
 * Redirect back to the form with a result code.
 *
 * @param string $code ok or an error code.
 */
function nimbo_form_redirect( $code ) {
	$back = wp_get_referer();
	if ( ! $back ) {
		$back = home_url( '/' );
	}
	$back = remove_query_arg( 'nimbo_form', $back );
	$back = preg_replace( '/#.*$/', '', $back );
	wp_safe_redirect( add_query_arg( 'nimbo_form', $code, $back ) . '#contact' );
	exit;
}

/**
 * Handle a contact form post.
 */
function nimbo_handle_lead() {
	// phpcs:disable WordPress.Security.NonceVerification.Missing -- verified below.
	// No nonce check: pages are cached for days by LiteSpeed Cache, so a nonce
	// printed into the page would expire and block real visitors. Spam is kept
	// out by the honeypot, the signed time trap and the rate limit below.

	// Honeypot: real people never see this field. Pretend success to bots.
	if ( ! empty( $_POST['nimbo_website'] ) ) {
		nimbo_form_redirect( 'ok' );
	}

	$age = nimbo_form_age( sanitize_text_field( wp_unslash( $_POST['nimbo_t'] ?? '' ) ) );
	if ( $age < 3 || $age > 30 * DAY_IN_SECONDS ) {
		nimbo_form_redirect( $age < 0 || $age > 30 * DAY_IN_SECONDS ? 'expired' : 'ok' );
	}

	$ip_key = 'nimbo_rl_' . substr( wp_hash( $_SERVER['REMOTE_ADDR'] ?? '' ), 0, 20 ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$count  = (int) get_transient( $ip_key );
	if ( $count >= 5 ) {
		nimbo_form_redirect( 'limit' );
	}

	$name    = sanitize_text_field( wp_unslash( $_POST['nimbo_name'] ?? '' ) );
	$email   = sanitize_email( wp_unslash( $_POST['nimbo_email'] ?? '' ) );
	$phone   = sanitize_text_field( wp_unslash( $_POST['nimbo_phone'] ?? '' ) );
	$business = sanitize_text_field( wp_unslash( $_POST['nimbo_business'] ?? '' ) );
	$topics   = array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['nimbo_topics'] ?? array() ) );
	$topics   = array_values( array_intersect( $topics, nimbo_form_topics() ) );
	$service  = $topics ? implode( ', ', $topics ) : sanitize_text_field( wp_unslash( $_POST['nimbo_service'] ?? '' ) );
	$message = sanitize_textarea_field( wp_unslash( $_POST['nimbo_message'] ?? '' ) );
	$page    = esc_url_raw( wp_get_referer() ? wp_get_referer() : '' );
	// phpcs:enable

	if ( '' === $name || ! is_email( $email ) || '' === $message ) {
		nimbo_form_redirect( 'missing' );
	}
	$name    = mb_substr( $name, 0, 120 );
	$phone   = mb_substr( $phone, 0, 40 );
	$business = mb_substr( $business, 0, 120 );
	$service = mb_substr( $service, 0, 120 );
	$message = mb_substr( $message, 0, 5000 );

	$lead_id = wp_insert_post(
		array(
			'post_type'    => 'nimbo_lead',
			'post_status'  => 'private',
			'post_title'   => ( $business ? $name . ' (' . $business . ')' : $name ) . ( $service ? ' · ' . $service : '' ),
			'post_content' => $message,
			'meta_input'   => array(
				'_nimbo_name'    => $name,
				'_nimbo_email'   => $email,
				'_nimbo_phone'   => $phone,
				'_nimbo_business' => $business,
				'_nimbo_service' => $service,
				'_nimbo_page'    => $page,
				'_nimbo_status'  => 'new',
			),
		),
		true
	);
	if ( is_wp_error( $lead_id ) ) {
		nimbo_form_redirect( 'error' );
	}

	set_transient( $ip_key, $count + 1, HOUR_IN_SECONDS );

	$to = nimbo_setting( 'notify_email' );
	if ( ! $to ) {
		$to = get_option( 'admin_email' );
	}
	$body = implode(
		"\n",
		array(
			__( 'New enquiry from the Nimbo website', 'nimbo-core' ),
			'',
			__( 'Name:', 'nimbo-core' ) . ' ' . $name,
			__( 'Business:', 'nimbo-core' ) . ' ' . ( $business ? $business : '-' ),
			__( 'Email:', 'nimbo-core' ) . ' ' . $email,
			__( 'Phone/WhatsApp:', 'nimbo-core' ) . ' ' . ( $phone ? $phone : '-' ),
			__( 'Interested in:', 'nimbo-core' ) . ' ' . ( $service ? $service : '-' ),
			__( 'Sent from:', 'nimbo-core' ) . ' ' . $page,
			'',
			$message,
			'',
			__( 'Open in the dashboard:', 'nimbo-core' ) . ' ' . admin_url( 'post.php?post=' . $lead_id . '&action=edit' ),
		)
	);
	wp_mail(
		$to,
		/* translators: %s: name */
		sprintf( __( 'New website enquiry: %s', 'nimbo-core' ), $name ),
		$body,
		array( 'Reply-To: ' . $name . ' <' . $email . '>' )
	);

	nimbo_form_redirect( 'ok' );
}
add_action( 'admin_post_nopriv_nimbo_lead', 'nimbo_handle_lead' );
add_action( 'admin_post_nimbo_lead', 'nimbo_handle_lead' );

/*
 * ---------- Leads inbox in the dashboard ----------
 */

add_filter(
	'manage_nimbo_lead_posts_columns',
	function () {
		return array(
			'cb'            => '<input type="checkbox" />',
			'title'         => __( 'Lead', 'nimbo-core' ),
			'nimbo_email'   => __( 'Email', 'nimbo-core' ),
			'nimbo_phone'   => __( 'Phone / WhatsApp', 'nimbo-core' ),
			'nimbo_service' => __( 'Interested in', 'nimbo-core' ),
			'nimbo_status'  => __( 'Status', 'nimbo-core' ),
			'date'          => __( 'Received', 'nimbo-core' ),
		);
	}
);

add_action(
	'manage_nimbo_lead_posts_custom_column',
	function ( $col, $post_id ) {
		switch ( $col ) {
			case 'nimbo_email':
				$e = get_post_meta( $post_id, '_nimbo_email', true );
				printf( '<a href="mailto:%1$s">%1$s</a>', esc_attr( $e ) );
				break;
			case 'nimbo_phone':
				echo esc_html( get_post_meta( $post_id, '_nimbo_phone', true ) );
				break;
			case 'nimbo_service':
				echo esc_html( get_post_meta( $post_id, '_nimbo_service', true ) );
				break;
			case 'nimbo_status':
				$s = get_post_meta( $post_id, '_nimbo_status', true );
				$l = nimbo_lead_statuses();
				echo esc_html( $l[ $s ] ?? $l['new'] );
				break;
		}
	},
	10,
	2
);

// Private leads should show in "All".
add_action(
	'pre_get_posts',
	function ( $q ) {
		if ( is_admin() && $q->is_main_query() && 'nimbo_lead' === $q->get( 'post_type' ) && ! $q->get( 'post_status' ) ) {
			$q->set( 'post_status', array( 'private', 'publish' ) );
		}
	}
);

// Unread count bubble on the Leads menu.
add_action(
	'admin_menu',
	function () {
		global $menu;
		$new = new WP_Query(
			array(
				'post_type'      => 'nimbo_lead',
				'post_status'    => 'private',
				'meta_key'       => '_nimbo_status', // phpcs:ignore WordPress.DB.SlowDBQuery
				'meta_value'     => 'new', // phpcs:ignore WordPress.DB.SlowDBQuery
				'fields'         => 'ids',
				'posts_per_page' => 99,
				'no_found_rows'  => true,
			)
		);
		$n = count( $new->posts );
		if ( ! $n ) {
			return;
		}
		foreach ( (array) $menu as $i => $item ) {
			if ( isset( $item[2] ) && 'edit.php?post_type=nimbo_lead' === $item[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $n . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
	},
	99
);

add_action(
	'add_meta_boxes_nimbo_lead',
	function () {
		add_meta_box( 'nimbo-lead', __( 'Enquiry', 'nimbo-core' ), 'nimbo_lead_box', 'nimbo_lead', 'normal', 'high' );
		add_meta_box( 'nimbo-lead-status', __( 'Status', 'nimbo-core' ), 'nimbo_lead_status_box', 'nimbo_lead', 'side', 'high' );
	}
);

/**
 * Read-only enquiry details.
 *
 * @param WP_Post $post Lead.
 */
function nimbo_lead_box( $post ) {
	$rows = array(
		__( 'Name', 'nimbo-core' )           => get_post_meta( $post->ID, '_nimbo_name', true ),
		__( 'Business', 'nimbo-core' )       => get_post_meta( $post->ID, '_nimbo_business', true ),
		__( 'Email', 'nimbo-core' )          => get_post_meta( $post->ID, '_nimbo_email', true ),
		__( 'Phone / WhatsApp', 'nimbo-core' ) => get_post_meta( $post->ID, '_nimbo_phone', true ),
		__( 'Interested in', 'nimbo-core' )  => get_post_meta( $post->ID, '_nimbo_service', true ),
		__( 'Sent from', 'nimbo-core' )      => get_post_meta( $post->ID, '_nimbo_page', true ),
		__( 'Received', 'nimbo-core' )       => get_the_date( 'j F Y, H:i', $post ),
	);
	echo '<table class="widefat striped"><tbody>';
	foreach ( $rows as $label => $value ) {
		printf( '<tr><th style="width:160px">%s</th><td>%s</td></tr>', esc_html( $label ), esc_html( $value ? $value : '-' ) );
	}
	echo '</tbody></table>';
	printf( '<h3>%s</h3><div style="white-space:pre-wrap;background:#fff;border:1px solid #dcdcde;padding:12px">%s</div>', esc_html__( 'Message', 'nimbo-core' ), esc_html( $post->post_content ) );
	$email = get_post_meta( $post->ID, '_nimbo_email', true );
	$phone = preg_replace( '/\D+/', '', (string) get_post_meta( $post->ID, '_nimbo_phone', true ) );
	echo '<p style="margin-top:12px">';
	if ( $email ) {
		printf( '<a class="button button-primary" href="mailto:%s">%s</a> ', esc_attr( $email ), esc_html__( 'Reply by email', 'nimbo-core' ) );
	}
	if ( $phone ) {
		if ( str_starts_with( $phone, '0' ) ) {
			$phone = '27' . substr( $phone, 1 );
		}
		printf( '<a class="button" href="https://wa.me/%s" target="_blank" rel="noopener">%s</a>', esc_attr( $phone ), esc_html__( 'Open WhatsApp chat', 'nimbo-core' ) );
	}
	echo '</p>';
}

/**
 * Status selector.
 *
 * @param WP_Post $post Lead.
 */
function nimbo_lead_status_box( $post ) {
	wp_nonce_field( 'nimbo_lead_status', 'nimbo_lead_status_nonce' );
	$current = get_post_meta( $post->ID, '_nimbo_status', true );
	echo '<select name="nimbo_status" style="width:100%">';
	foreach ( nimbo_lead_statuses() as $key => $label ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $current, $key, false ), esc_html( $label ) );
	}
	echo '</select><p class="description">' . esc_html__( 'Click Update to save.', 'nimbo-core' ) . '</p>';
}

add_action(
	'save_post_nimbo_lead',
	function ( $post_id ) {
		if ( ! isset( $_POST['nimbo_lead_status_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['nimbo_lead_status_nonce'] ), 'nimbo_lead_status' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$s = sanitize_key( wp_unslash( $_POST['nimbo_status'] ?? 'new' ) );
		if ( array_key_exists( $s, nimbo_lead_statuses() ) ) {
			update_post_meta( $post_id, '_nimbo_status', $s );
		}
	}
);

// Keep saved leads private.
add_filter(
	'wp_insert_post_data',
	function ( $data ) {
		if ( 'nimbo_lead' === $data['post_type'] && in_array( $data['post_status'], array( 'publish', 'future', 'pending', 'draft' ), true ) ) {
			$data['post_status'] = 'private';
		}
		return $data;
	}
);
