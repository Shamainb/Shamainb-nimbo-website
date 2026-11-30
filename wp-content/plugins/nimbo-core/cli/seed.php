<?php
/**
 * One-time setup for a fresh Nimbo WordPress install.
 *
 * Run from the WordPress root:  wp eval-file wp-content/plugins/nimbo-core/cli/seed.php
 * Safe to re-run: it only creates what is missing and never overwrites edits.
 *
 * Prices come from the Nimbo Agency and Cybersecurity price guides.
 *
 * @package Nimbo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$log = function ( $msg ) {
	if ( class_exists( 'WP_CLI' ) ) {
		WP_CLI::log( $msg );
	}
};

// Theme, plugin, permalinks, tagline.
switch_theme( 'nimbo' );
if ( ! function_exists( 'activate_plugin' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
activate_plugin( 'nimbo-core/nimbo-core.php' );
nimbo_register_post_types();
update_option( 'permalink_structure', '/%postname%/' );
update_option( 'blogdescription', 'Your Digital Growth Partner' );
update_option( 'timezone_string', 'Africa/Johannesburg' );
update_option( 'date_format', 'j F Y' );
update_option( 'default_comment_status', 'closed' );
update_option( 'default_ping_status', 'closed' );

// Logo into the media library.
if ( ! get_theme_mod( 'custom_logo' ) ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$src = get_theme_file_path( 'assets/images/logo-nimbo.png' );
	$tmp = wp_tempnam( 'logo-nimbo.png' );
	copy( $src, $tmp );
	$id = media_handle_sideload( array( 'name' => 'nimbo-agency-logo.png', 'tmp_name' => $tmp ), 0, 'Nimbo Agency logo' );
	if ( ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_wp_attachment_image_alt', 'Nimbo Agency' );
		set_theme_mod( 'custom_logo', $id );
		update_option( 'site_logo', $id );
		$log( 'Logo uploaded.' );
	}
}

/**
 * Create a post if no post with that slug exists.
 */
$ensure = function ( $type, $slug, $args ) use ( $log ) {
	$existing = get_page_by_path( $slug, OBJECT, $type );
	if ( $existing ) {
		return $existing->ID;
	}
	$meta = $args['meta'] ?? array();
	unset( $args['meta'] );
	$id = wp_insert_post(
		array_merge(
			array(
				'post_type'   => $type,
				'post_name'   => $slug,
				'post_status' => 'publish',
			),
			$args
		)
	);
	foreach ( $meta as $k => $v ) {
		update_post_meta( $id, $k, $v );
	}
	$log( "Created {$type}: {$slug}" );
	return $id;
};

$list = function ( $items ) {
	$li = '';
	foreach ( $items as $i ) {
		$li .= "<!-- wp:list-item -->\n<li>{$i}</li>\n<!-- /wp:list-item -->\n";
	}
	return "<!-- wp:list -->\n<ul class=\"wp-block-list\">{$li}</ul>\n<!-- /wp:list -->";
};
$h2 = function ( $t ) {
	return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$t}</h2>\n<!-- /wp:heading -->";
};
$p = function ( $t ) {
	return "<!-- wp:paragraph -->\n<p>{$t}</p>\n<!-- /wp:paragraph -->";
};

// Remove WordPress's sample content on a fresh install.
$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
if ( $hello && 'Hello world!' === $hello->post_title ) {
	wp_delete_post( $hello->ID, true );
}
$sample = get_page_by_path( 'sample-page', OBJECT, 'page' );
if ( $sample ) {
	wp_delete_post( $sample->ID, true );
}

// ---------- Services ----------
$services = array(
	array(
		'slug' => 'websites', 'title' => 'Websites', 'icon' => 'globe', 'from' => 'R5 500', 'unit' => '',
		'excerpt' => 'Custom responsive websites tailored to your brand.',
		'body' => array(
			$p( 'Four website packages, from a credible first website to a complete lead system. Every site is mobile-friendly and set up so Google can find it.' ),
			$h2( 'Packages' ),
			$list( array( '<strong>Starter Site, R5 500:</strong> one page with up to 5 sections, contact form and WhatsApp button. Delivered in 7 to 10 working days.', '<strong>Launch, R8 500:</strong> up to 5 pages, on-page SEO, Google Analytics and Search Console. 15 working days.', '<strong>Growth, R22 500:</strong> up to 10 pages, booking or lead form, blog, structured data and speed optimisation. 25 to 30 working days.', '<strong>Premium, R38 000:</strong> up to 15 pages, custom UI/UX, a lead funnel and CRM connection. 40 to 50 working days.' ) ),
			$h2( 'Who it’s for' ),
			$p( 'Sole traders, service businesses and established companies in South Africa that want a website that looks credible and brings in enquiries.' ),
		),
	),
	array(
		'slug' => 'e-commerce', 'title' => 'E-commerce', 'icon' => 'ecommerce', 'from' => 'R15 000', 'unit' => '',
		'excerpt' => 'Online stores with secure payments and inventory management.',
		'body' => array(
			$p( 'Shopify or WooCommerce stores for brands that want to sell online professionally.' ),
			$h2( 'Packages' ),
			$list( array( '<strong>Starter Store, R15 000:</strong> up to 20 products, 1 payment gateway such as PayFast or Yoco, up to 2 shipping methods. 20 working days.', '<strong>Growth Store, R25 000:</strong> custom home and product pages, up to 60 products, product filters, abandoned-cart email. 30 to 35 working days.' ) ),
		),
	),
	array(
		'slug' => 'custom-business-systems', 'title' => 'Custom business systems', 'icon' => 'custom', 'from' => 'R3 000', 'unit' => '',
		'excerpt' => 'Tailored tools and automations for your operations.',
		'body' => array(
			$p( 'Booking systems, CRMs and management tools for event organisers, clinics, agencies and property businesses running on spreadsheets and WhatsApp.' ),
			$h2( 'How it starts' ),
			$p( 'Every build starts with a paid discovery and scoping session for R3 000: a 90-minute workshop, a map of your current process and a written scope with a fixed quote. The R3 000 is credited in full if you go ahead with the build within 60 days.' ),
		),
	),
	array(
		'slug' => 'monthly-growth-plans', 'title' => 'Monthly growth plans', 'icon' => 'growth', 'from' => 'R1 200', 'unit' => '/month',
		'excerpt' => 'Updates, backups, SEO and analytics to grow your site every month.',
		'body' => array(
			$p( 'Keep your website safe, up to date and working harder for you. Billed monthly in advance, with a 3-month minimum term.' ),
			$h2( 'Plans' ),
			$list( array( '<strong>Website Care, R1 200/month:</strong> updates, weekly off-site backups, uptime monitoring and 1 hour of edits.', '<strong>Growth Care, R2 500/month:</strong> everything in Website Care plus 3 hours of edits, a monthly SEO report and keyword tracking.', '<strong>Growth Partner, R4 500/month:</strong> 6 hours of work, a monthly conversion review and a strategy call.' ) ),
		),
	),
	array(
		'slug' => 'domains-email-hosting', 'title' => 'Domains, email & hosting', 'icon' => 'globe', 'from' => 'R250', 'unit' => '',
		'excerpt' => 'Your domain, business email and hosting, registered in your name.',
		'body' => array(
			$list( array( '<strong>Domain registration:</strong> .co.za domains R250 a year, registered in your business name.', '<strong>Business email setup, R950:</strong> Google Workspace or Microsoft 365 on your domain, up to 5 mailboxes, SPF, DKIM and DMARC.', '<strong>Managed hosting, from R250/month:</strong> hosting for 1 website with SSL and daily backups.' ) ),
		),
	),
	array(
		'slug' => 'cybersecurity', 'title' => 'Cybersecurity', 'icon' => 'security', 'from' => 'R4 500', 'unit' => '',
		'excerpt' => 'Security checks, fixes and ongoing protection for small businesses.',
		'body' => array(
			$p( 'Find your security gaps and get a clear, practical plan to fix them.' ),
			$list( array( '<strong>Essential Security Check, R4 500:</strong> for businesses with up to 10 staff. Email security, breach-data check and a risk-ranked report.', '<strong>Business Security Review, R12 000:</strong> for 10 to 50 staff on Microsoft 365 or Google Workspace, with a 90-day fix roadmap.', '<strong>Security Care Plan, R3 500/month:</strong> monthly re-checks of your key risks and up to 2 hours of advice.' ) ),
		),
	),
);
foreach ( $services as $order => $s ) {
	$ensure(
		'nimbo_service',
		$s['slug'],
		array(
			'post_title'   => $s['title'],
			'post_excerpt' => $s['excerpt'],
			'post_content' => implode( "\n\n", $s['body'] ),
			'menu_order'   => $order,
			'meta'         => array(
				'_nimbo_price_from' => $s['from'],
				'_nimbo_price_unit' => $s['unit'],
				'_nimbo_icon'       => $s['icon'],
			),
		)
	);
}

// ---------- Pages ----------
// The homepage is a normal page built from the theme's section patterns,
// so every section can be edited (or reordered) in the page editor.
$home_blocks = array();
foreach ( array( 'nimbo/hero', 'nimbo/projects', 'nimbo/about-home', 'nimbo/services-home', 'nimbo/contact' ) as $slug ) {
	$pattern = WP_Block_Patterns_Registry::get_instance()->get_registered( $slug );
	if ( $pattern ) {
		$home_blocks[] = $pattern['content'];
		continue;
	}
	// When run from the dashboard the theme was only just switched on, so its
	// patterns aren't registered in this request yet: read the files directly.
	$file = get_theme_root() . '/nimbo/patterns/' . substr( $slug, 6 ) . '.php';
	if ( is_readable( $file ) ) {
		ob_start();
		include $file;
		$home_blocks[] = trim( (string) ob_get_clean() );
	}
}
$home = $ensure( 'page', 'home', array( 'post_title' => 'Home', 'post_content' => implode( "\n\n", $home_blocks ) ) );
if ( '' === trim( get_post_field( 'post_content', $home ) ) ) {
	wp_update_post( array( 'ID' => $home, 'post_content' => implode( "\n\n", $home_blocks ) ) );
	$log( 'Homepage sections added.' );
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home );

$ensure(
	'page',
	'about',
	array(
		'post_title'   => 'About',
		'post_excerpt' => 'Nimbo Agency is a South African digital agency that builds websites, online stores, custom business systems and cybersecurity for small and growing businesses.',
		'post_content' => implode(
			"\n\n",
			array(
				$p( '<strong>Hi, we’re Nimbo.</strong> We’re a new digital agency with one goal: help local businesses look as good online as they do in real life.' ),
				$p( 'We know starting a business is hard. That is why we make the digital side easy. We design, build and manage it for you, so you can focus on running your business.' ),
				$h2( 'Nimbo at a glance' ),
				$list( array( 'Name: Nimbo Agency', 'Tagline: Your Digital Growth Partner', 'Based in: South Africa', 'Serves: small and growing businesses in South Africa and internationally', 'Services: websites, e-commerce, custom business systems, monthly growth plans, domains, email and hosting, and cybersecurity', 'Websites from R5 500; monthly care plans from R1 200 a month', 'Founded by Shamain (development) and Sarah Mwepu Mulangala (design)', 'Contact: WhatsApp or call +27 64 046 1653' ) ),
			)
		),
	)
);

$faq = array(
	'How much does a website cost?'                => 'Our websites start at R5 500 for a one-page Starter Site. A 5-page Launch website is R8 500, a 10-page Growth website is R22 500 and a 15-page Premium website is R38 000.',
	'How long does it take to build a website?'    => 'A Starter Site takes 7 to 10 working days and a Launch website about 15 working days. Larger sites take 25 to 50 working days. The clock starts once your deposit has cleared and we have your content.',
	'How do payments work?'                        => 'Projects under R10 000 are paid 50% upfront and 50% before launch. Projects of R10 000 or more are paid 40% upfront, 40% when you approve the design and 20% before launch.',
	'Is hosting included?'                         => 'Hosting and domains are not included in website packages. We can register your domain from R250 a year and host your site from R250 a month, all in your name.',
	'Can I update the website myself?'             => 'Yes. We build on WordPress, so you can change text, images and prices yourself. If you’d rather we did it, our care plans include monthly hours for edits.',
	'Do you work with businesses outside South Africa?' => 'Yes. We work with businesses in South Africa and internationally.',
	'What do I need to provide?'                   => 'Your text, logo, images and contact details, plus access to any accounts we need to connect, such as your payment gateway or booking tool.',
	'Do you offer cybersecurity for small businesses?' => 'Yes. Our Essential Security Check costs R4 500 and gives you a plain-language report of your biggest risks and how to fix them.',
);
$faq_blocks = array();
foreach ( $faq as $q => $a ) {
	$faq_blocks[] = "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>{$q}</summary><!-- wp:paragraph -->\n<p>{$a}</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->";
}
$ensure(
	'page',
	'faq',
	array(
		'post_title'   => 'FAQ',
		'post_excerpt' => 'Answers to common questions about Nimbo Agency’s website prices, timelines, payments, hosting and support.',
		'post_content' => implode( "\n\n", $faq_blocks ),
	)
);

flush_rewrite_rules();
$log( 'Done. Next: Settings → Nimbo for your email and social links, and Settings → Reading to allow search engines once live.' );
