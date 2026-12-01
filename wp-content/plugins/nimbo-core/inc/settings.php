<?php
/**
 * Settings → Nimbo: contact details and social profiles used in the footer,
 * the contact form notifications and the structured data.
 *
 * @package NimboCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Setting fields: key => [label, type, help].
 *
 * @return array
 */
function nimbo_setting_fields() {
	return array(
		'business_email'  => array( __( 'Business email', 'nimbo-core' ), 'email', __( 'Shown in the footer and Google/AI structured data.', 'nimbo-core' ) ),
		'phone'           => array( __( 'Phone (international format)', 'nimbo-core' ), 'text', __( 'For example +27 64 046 1653.', 'nimbo-core' ) ),
		'whatsapp'        => array( __( 'WhatsApp number', 'nimbo-core' ), 'text', __( 'Digits only with country code, for example 27640461653. Leave empty to hide the WhatsApp icon.', 'nimbo-core' ) ),
		'notify_email'    => array( __( 'Send new enquiries to', 'nimbo-core' ), 'email', __( 'Defaults to the site admin email if empty.', 'nimbo-core' ) ),
		'area_served'     => array( __( 'Area served', 'nimbo-core' ), 'text', __( 'Used in structured data.', 'nimbo-core' ) ),
		'facebook'        => array( __( 'Facebook page URL', 'nimbo-core' ), 'url', '' ),
		'instagram'       => array( __( 'Instagram profile URL', 'nimbo-core' ), 'url', '' ),
		'linkedin'        => array( __( 'LinkedIn page URL', 'nimbo-core' ), 'url', '' ),
		'google_profile'  => array( __( 'Google Business Profile URL', 'nimbo-core' ), 'url', __( 'The share link of your Google profile, once it exists.', 'nimbo-core' ) ),
		'google_verify'   => array( __( 'Google Search Console code', 'nimbo-core' ), 'text', __( 'From Search Console → Add property → HTML tag. Paste the whole tag or just the code.', 'nimbo-core' ) ),
		'bing_verify'     => array( __( 'Bing Webmaster code', 'nimbo-core' ), 'text', __( 'From Bing Webmaster Tools → HTML Meta Tag. Paste the whole tag or just the code.', 'nimbo-core' ) ),
	);
}

/**
 * Get one setting.
 *
 * @param string $key Setting key.
 * @return string
 */
function nimbo_setting( $key ) {
	$defaults = array(
		'business_email' => 'hello@nimboagency.com',
		'phone'       => '+27 64 046 1653',
		'whatsapp'    => '27640461653',
		'area_served' => 'Cape Town, South Africa and international',
		'google_profile' => 'https://share.google/epVtOxQNR2FFdLr92',
	);
	$opts = get_option( 'nimbo_settings', array() );
	$val  = isset( $opts[ $key ] ) && '' !== $opts[ $key ] ? $opts[ $key ] : ( $defaults[ $key ] ?? '' );
	return (string) $val;
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'nimbo_settings',
			'nimbo_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => function ( $input ) {
					$out = array();
					foreach ( nimbo_setting_fields() as $key => $field ) {
						$raw = isset( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '';
						// A pasted verification <meta> tag: keep only its code.
						if ( '_verify' === substr( $key, -7 ) && preg_match( '/content=["\']([^"\']+)/', $raw, $vm ) ) {
							$raw = $vm[1];
						}
						switch ( $field[1] ) {
							case 'email':
								$out[ $key ] = sanitize_email( $raw );
								break;
							case 'url':
								$out[ $key ] = esc_url_raw( $raw, array( 'https', 'http' ) );
								break;
							default:
								$out[ $key ] = sanitize_text_field( $raw );
						}
					}
					$out['whatsapp'] = preg_replace( '/\D+/', '', $out['whatsapp'] );
					return $out;
				},
			)
		);
	}
);

add_action(
	'admin_menu',
	function () {
		add_options_page(
			__( 'Nimbo settings', 'nimbo-core' ),
			__( 'Nimbo', 'nimbo-core' ),
			'manage_options',
			'nimbo-settings',
			'nimbo_render_settings_page'
		);
	}
);

/**
 * Settings page.
 */
function nimbo_render_settings_page() {
	$opts = get_option( 'nimbo_settings', array() );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Nimbo settings', 'nimbo-core' ); ?></h1>
		<p><?php esc_html_e( 'These details appear in the footer, in enquiry emails, and in the information Google and AI assistants read about Nimbo.', 'nimbo-core' ); ?></p>
		<form method="post" action="options.php">
			<?php settings_fields( 'nimbo_settings' ); ?>
			<table class="form-table" role="presentation">
				<?php foreach ( nimbo_setting_fields() as $key => $field ) : ?>
					<tr>
						<th scope="row"><label for="nimbo-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $field[0] ); ?></label></th>
						<td>
							<input class="regular-text" type="<?php echo esc_attr( 'url' === $field[1] ? 'url' : ( 'email' === $field[1] ? 'email' : 'text' ) ); ?>" id="nimbo-<?php echo esc_attr( $key ); ?>" name="nimbo_settings[<?php echo esc_attr( $key ); ?>]" value="<?php echo esc_attr( $opts[ $key ] ?? '' ); ?>" placeholder="<?php echo esc_attr( nimbo_setting( $key ) ); ?>">
							<?php if ( $field[2] ) : ?>
								<p class="description"><?php echo esc_html( $field[2] ); ?></p>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<?php submit_button(); ?>
		</form>

		<hr>
		<h2><?php esc_html_e( 'Starting content', 'nimbo-core' ); ?></h2>
		<?php if ( isset( $_GET['nimbo_seeded'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
			<div class="notice notice-success inline"><p><?php esc_html_e( 'Done. The Nimbo theme is active and the services, Home, About and FAQ pages are in place.', 'nimbo-core' ); ?></p></div>
		<?php endif; ?>
		<p><?php esc_html_e( 'Activates the Nimbo theme, uploads the logo, and creates the six services and the Home, About and FAQ pages. It only adds what is missing, so pages you have edited are left alone.', 'nimbo-core' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="nimbo_seed">
			<?php wp_nonce_field( 'nimbo_seed' ); ?>
			<?php submit_button( __( 'Set up starting content', 'nimbo-core' ), 'secondary' ); ?>
		</form>
	</div>
	<?php
}

add_action(
	'admin_post_nimbo_seed',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do that.', 'nimbo-core' ) );
		}
		check_admin_referer( 'nimbo_seed' );
		include NIMBO_CORE_DIR . 'cli/seed.php';
		wp_safe_redirect( admin_url( 'options-general.php?page=nimbo-settings&nimbo_seeded=1' ) );
		exit;
	}
);
