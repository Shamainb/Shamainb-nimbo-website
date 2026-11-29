<?php
/**
 * Plugin Name: Nimbo Core
 * Description: Services, projects, the enquiry form and Leads inbox, site settings, and Google/AI structured data for the Nimbo Agency website. Kept separate from the theme so content survives a redesign.
 * Version: 0.1.0
 * Requires at least: 6.6
 * Requires PHP: 8.1
 * Author: Nimbo Agency
 * License: GPL-2.0-or-later
 * Text Domain: nimbo-core
 *
 * @package NimboCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NIMBO_CORE_VERSION', '0.1.0' );
define( 'NIMBO_CORE_DIR', plugin_dir_path( __FILE__ ) );
define( 'NIMBO_CORE_URL', plugin_dir_url( __FILE__ ) );

require_once NIMBO_CORE_DIR . 'inc/settings.php';
require_once NIMBO_CORE_DIR . 'inc/post-types.php';
require_once NIMBO_CORE_DIR . 'inc/leads.php';
require_once NIMBO_CORE_DIR . 'inc/blocks.php';
require_once NIMBO_CORE_DIR . 'inc/seo.php';

register_activation_hook(
	__FILE__,
	function () {
		nimbo_register_post_types();
		flush_rewrite_rules();
	}
);
register_deactivation_hook( __FILE__, 'flush_rewrite_rules' );
