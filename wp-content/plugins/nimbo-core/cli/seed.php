<?php
/**
 * One-time setup for a fresh Nimbo WordPress install.
 *
 * Run from the WordPress root:  wp eval-file wp-content/plugins/nimbo-core/cli/seed.php
 * Safe to re-run: it only creates what is missing and never overwrites edits.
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
if ( 'nimbo' !== get_stylesheet() ) {
	switch_theme( 'nimbo' );
}
if ( ! function_exists( 'activate_plugin' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}
if ( ! is_plugin_active( 'nimbo-core/nimbo-core.php' ) ) {
	activate_plugin( 'nimbo-core/nimbo-core.php' );
}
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

// Section markup includes inline SVG icons; don't let the HTML filter strip
// them when this runs without a logged-in admin (automatic upgrade).
kses_remove_filters();

// Content version 2 (2026-11-30): redesign, no prices anywhere on the site.
// Older content is replaced once; after that edits made in the dashboard are kept.
$nimbo_upgrade = (int) get_option( 'nimbo_content_version', 0 ) < 16;

/**
 * Create a post, or overwrite it once when upgrading the content version.
 */
$put = function ( $type, $slug, $args ) use ( $ensure, $nimbo_upgrade, $log ) {
	$existing = get_page_by_path( $slug, OBJECT, $type );
	if ( ! $existing ) {
		return $ensure( $type, $slug, $args );
	}
	if ( $nimbo_upgrade ) {
		$meta = $args['meta'] ?? array();
		unset( $args['meta'] );
		wp_update_post( array_merge( array( 'ID' => $existing->ID, 'post_status' => 'publish' ), $args ) );
		foreach ( $meta as $k => $v ) {
			update_post_meta( $existing->ID, $k, $v );
		}
		$log( "Updated {$type}: {$slug}" );
	}
	return $existing->ID;
};

// ---------- Services (no prices) ----------
$services = array(
	array(
		'slug' => 'e-commerce', 'title' => 'Online stores', 'icon' => 'ecommerce', 'display' => 'extra', 'order' => 5,
		'for' => 'For shops & brands', 'points' => "Product catalogue\nSecure payments\nStock you can manage",
		'excerpt' => 'Sell online with local card payments, delivery options and stock you control.',
		'body' => array(
			$p( 'We build online stores on WooCommerce or Shopify for Cape Town, South African and international brands that want to sell online properly, not just post products on social media.' ),
			$h2( 'What you get' ),
			$list( array( 'A store designed around your brand, that works on every phone', 'Your product catalogue set up with photos, prices and options', 'Secure card payments through PayFast, Yoco, Paystack or Stripe', 'Shipping and collection options that match how you deliver', 'Stock you can manage yourself from a simple dashboard', 'Order emails for you and your customers' ) ),
			$h2( 'Who it’s for' ),
			$p( 'Shops, makers and brands selling physical or digital products, from a first collection of 10 products to a catalogue of hundreds.' ),
		),
	),
	array(
		'slug' => 'websites', 'title' => 'Websites & online stores', 'icon' => 'globe', 'display' => 'featured',
		'for' => 'For every business', 'points' => "Business websites that bring in enquiries\nOnline stores with card payments\nMobile-friendly and set up for Google\nContact and WhatsApp built in",
		'excerpt' => 'A business website that brings in enquiries, or an online store that takes payments. Fast, mobile-friendly and set up for Google.',
		'body' => array(
			$p( 'A website is often the first thing a customer checks before they contact you or buy from you. We build two kinds: business websites that bring in enquiries, and online stores that take orders and payments, for businesses in Cape Town, across South Africa and internationally.' ),
			$h2( 'Business website' ),
			$p( 'For service businesses, professional practices, event organisers and anyone who wants people to call, WhatsApp or book.' ),
			$list( array( 'A custom design that matches your brand', 'Pages for your services, about, FAQ and contact', 'Contact form, WhatsApp button and click-to-call', 'A website you can update yourself, or we do it for you' ) ),
			"<!-- wp:heading {\"anchor\":\"online-store\"} -->\n<h2 class=\"wp-block-heading\" id=\"online-store\">Online store (e-commerce)</h2>\n<!-- /wp:heading -->",
			$p( 'For shops, makers and brands selling physical or digital products, from a first collection of 10 products to a catalogue of hundreds. Built on WooCommerce or Shopify.' ),
			$list( array( 'Your product catalogue set up with photos, prices and options', 'Secure card payments through PayFast, Yoco, Paystack or Stripe', 'Shipping and collection options that match how you deliver', 'Stock you can manage yourself from a simple dashboard', 'Order emails for you and your customers' ) ),
			$h2( 'Every site includes' ),
			$list( array( 'Mobile-friendly pages that load fast', 'Set up for Google: page titles, descriptions, sitemap and Search Console', 'Help with wording, structure and photos', 'Support after launch' ) ),
			$h2( 'How it works' ),
			$p( 'We start with a short chat about your business, then design and build your site while you give feedback along the way. Most small business websites go live in two to four weeks; online stores depend on how many products you have.' ),
		),
	),
	array(
		'slug' => 'custom-business-systems', 'title' => 'Business systems', 'icon' => 'custom', 'display' => 'card', 'order' => 0,
		'for' => 'For growing teams', 'points' => "Bookings & scheduling\nCustomer records (CRM)\nEvent management",
		'excerpt' => 'Swap spreadsheets and WhatsApp groups for one simple system for bookings, clients or events.',
		'body' => array(
			$p( 'If your business runs on spreadsheets, notebooks and WhatsApp groups, a simple system can save hours every week. We build booking systems, customer records (CRM) and event management tools around the way your team already works.' ),
			$h2( 'What we build' ),
			$list( array( 'Online booking and scheduling', 'Customer records and follow-ups (CRM)', 'Event registration, ticketing and guest lists', 'Dashboards and reports for your team', 'Connections to the tools you already use' ) ),
			$h2( 'How it starts' ),
			$p( 'Every system starts with a discovery session where we map how you work today. You then get a written scope and a fixed quote before anything is built.' ),
		),
	),
	array(
		'slug' => 'cybersecurity', 'title' => 'Cybersecurity', 'icon' => 'security', 'display' => 'card',
		'for' => 'For your data & accounts', 'points' => "Security check\nFixes & hardening\nOngoing monitoring",
		'excerpt' => 'A clear check of your email, accounts and devices, with the fixes done for you.',
		'body' => array(
			$p( 'Small businesses are targeted because they are easier to break into. We find your biggest security gaps and give you a clear, practical plan to close them.' ),
			$h2( 'What we do' ),
			$list( array( 'Security check of your email, website and accounts', 'A plain-language report of your risks, ranked by priority', 'Fixes and hardening, done with you or for you', 'Ongoing monitoring and advice' ) ),
			$h2( 'Who it’s for' ),
			$p( 'Businesses with up to 50 staff, especially those using Microsoft 365 or Google Workspace.' ),
		),
	),
	array(
		'slug' => 'domains-email-hosting', 'title' => 'Domains, email & hosting', 'icon' => 'mail', 'display' => 'extra',
		'for' => '', 'points' => '',
		'excerpt' => 'Your domain, business email and hosting, registered in your name.',
		'body' => array(
			$p( 'Look professional with your own domain and an email address that matches it, all registered in your business name.' ),
			$list( array( '<strong>Domains:</strong> .co.za, .com and more, registered in your name', '<strong>Business email:</strong> Google Workspace or Microsoft 365 on your domain, set up so your emails don’t land in spam', '<strong>Hosting:</strong> fast, secure hosting with SSL and daily backups' ) ),
		),
	),
	array(
		'slug' => 'monthly-growth-plans', 'title' => 'Monthly care plans', 'icon' => 'growth', 'display' => 'extra',
		'for' => '', 'points' => '',
		'excerpt' => 'Updates, backups, security checks and small changes to keep your site healthy.',
		'body' => array(
			$p( 'Keep your website safe, up to date and working harder for you, without having to think about it.' ),
			$list( array( 'Updates and weekly off-site backups', 'Uptime and security monitoring', 'Monthly hours for small changes', 'SEO reports and keyword tracking on larger plans' ) ),
		),
	),
);
foreach ( $services as $order => $s ) {
	$id = $put(
		'nimbo_service',
		$s['slug'],
		array(
			'post_title'   => $s['title'],
			'post_excerpt' => $s['excerpt'],
			'post_content' => implode( "\n\n", $s['body'] ),
			'menu_order'   => isset( $s['order'] ) ? $s['order'] : $order,
			'meta'         => array(
				'_nimbo_icon'     => $s['icon'],
				'_nimbo_display'  => $s['display'],
				'_nimbo_card_for' => $s['for'],
				'_nimbo_points'   => $s['points'],
			),
		)
	);
	delete_post_meta( $id, '_nimbo_price_from' );
	delete_post_meta( $id, '_nimbo_price_unit' );
}

// Online stores now live inside the Websites page; the old page is unpublished
// and /services/e-commerce/ redirects there (see inc/post-types.php).
$nimbo_ecom = get_page_by_path( 'e-commerce', OBJECT, 'nimbo_service' );
if ( $nimbo_ecom && 'draft' !== $nimbo_ecom->post_status ) {
	wp_update_post( array( 'ID' => $nimbo_ecom->ID, 'post_status' => 'draft' ) );
	$log( 'Unpublished service: e-commerce (merged into websites)' );
}

// ---------- Projects ----------
if ( ! get_posts( array( 'post_type' => 'nimbo_project', 'post_status' => 'any', 'numberposts' => 1, 'fields' => 'ids' ) ) ) {
	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	$projects = array(
		array( 'cafe-ordering-app', 'Café ordering app', 'App concept', '#447833', 'cafe.webp' ),
		array( 'learning-platform', 'Learning platform', 'App concept', '#f99e33', 'learning.webp' ),
		array( 'plumbing-company-website', 'Plumbing company website', 'Website', '#00203f', 'plumbing.webp' ),
	);
	foreach ( $projects as $order => $pr ) {
		$pid = $ensure( 'nimbo_project', $pr[0], array( 'post_title' => $pr[1], 'menu_order' => $order, 'meta' => array( '_nimbo_tag' => $pr[2], '_nimbo_bg' => $pr[3] ) ) );
		$src = get_theme_root() . '/nimbo/assets/images/' . $pr[4];
		if ( is_readable( $src ) ) {
			$tmp = wp_tempnam( $pr[4] );
			copy( $src, $tmp );
			$att = media_handle_sideload( array( 'name' => $pr[0] . '.webp', 'tmp_name' => $tmp ), $pid, $pr[1] );
			if ( ! is_wp_error( $att ) ) {
				set_post_thumbnail( $pid, $att );
			}
		}
	}
}

// ---------- Pages ----------
// The homepage is a normal page built from the theme's section patterns,
// so every section can be edited (or reordered) in the page editor.
$home_blocks = array();
foreach ( array( 'nimbo/hero', 'nimbo/services', 'nimbo/marquee', 'nimbo/steps', 'nimbo/work', 'nimbo/why', 'nimbo/contact' ) as $slug ) {
	// Read the files directly: right after switching theme the patterns
	// aren't registered yet in this request.
	$file = get_theme_root() . '/nimbo/patterns/' . substr( $slug, 6 ) . '.php';
	if ( is_readable( $file ) ) {
		ob_start();
		include $file;
		$home_blocks[] = trim( (string) ob_get_clean() );
	}
}
$home = $put( 'page', 'home', array( 'post_title' => 'Home', 'post_content' => implode( "\n\n", $home_blocks ) ) );
if ( '' === trim( get_post_field( 'post_content', $home ) ) ) {
	wp_update_post( array( 'ID' => $home, 'post_content' => implode( "\n\n", $home_blocks ) ) );
	$log( 'Homepage sections added.' );
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $home );

$put(
	'page',
	'about',
	array(
		'post_title'   => 'About',
		'post_excerpt' => 'Nimbo Agency is a founder-led digital agency that builds websites, online stores, business systems and cybersecurity for small and growing businesses in Cape Town, South Africa and internationally.',
		'post_content' => implode(
			"\n\n",
			array(
				$p( '<strong>Hi, we’re Nimbo.</strong> We’re a new digital agency with one goal: help businesses look as good online as they do in real life.' ),
				$p( 'We know starting and growing a business is hard. That is why we make the digital side easy. We design, build and look after it for you, so you can focus on your customers.' ),
				$h2( 'Nimbo at a glance' ),
				$list( array( 'Name: Nimbo Agency', 'Tagline: Your digital growth partner', 'Serves: small and growing businesses in Cape Town, South Africa and internationally', 'Services: websites, online stores, business systems (booking, CRM, events), cybersecurity, domains, business email, hosting and monthly care plans', 'Founded by Shamain (development) and Sarah Mwepu Mulangala (design)', 'Contact: hello@nimboagency.com, or WhatsApp and call +27 64 046 1653' ) ),
			)
		),
	)
);

$faq = array(
	'How much does a website cost?'                      => 'Every business needs something different, so we quote after a short chat about what you need. Send us a message and we will give you a clear quote.',
	'How long does it take to build a website?'          => 'Most small business websites go live in two to four weeks, depending on the size of the site and how quickly we get your content.',
	'Do I need to have my content ready?'                => 'No. Send what you have and we help with the rest: wording, structure and photos.',
	'Can I update the website myself?'                   => 'Yes. We build on WordPress, so you can change text and images yourself. If you’d rather we did it, our monthly care plans include time for changes.',
	'Can you look after my site after launch?'           => 'Yes. Our monthly care plans cover updates, backups, security checks and small changes.',
	'Can you help with my domain and business email?'    => 'Yes. We register your domain, set up business email on it and host your site, all in your name.',
	'Do you work with businesses outside South Africa?'  => 'Yes. We work with businesses in Cape Town, across South Africa and internationally. Most of the work happens online, so distance is never a problem.',
	'Do you offer cybersecurity for small businesses?'   => 'Yes. We check your email, website and accounts, explain the risks in plain language and help you fix them.',
);
$faq_blocks = array();
foreach ( $faq as $q => $a ) {
	$faq_blocks[] = "<!-- wp:details -->\n<details class=\"wp-block-details\"><summary>{$q}</summary><!-- wp:paragraph -->\n<p>{$a}</p>\n<!-- /wp:paragraph --></details>\n<!-- /wp:details -->";
}
$put(
	'page',
	'faq',
	array(
		'post_title'   => 'FAQ',
		'post_excerpt' => 'Answers to common questions about working with Nimbo Agency: timelines, content, updates, domains, email and support.',
		'post_content' => "<!-- wp:paragraph {\"className\":\"nimbo-service-lede\"} -->\n<p class=\"nimbo-service-lede\">Straight answers to what people ask us most. Something else on your mind? <a href=\"https://wa.me/27640461653\">Ask us on WhatsApp</a>.</p>\n<!-- /wp:paragraph -->\n\n" . implode( "\n\n", $faq_blocks ),
	)
);

// ---------- Guides (blog posts) ----------
$h3  = function ( $t ) {
	return "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">{$t}</h3>\n<!-- /wp:heading -->";
};
$ol  = function ( $items ) {
	$li = '';
	foreach ( $items as $i ) {
		$li .= "<!-- wp:list-item -->\n<li>{$i}</li>\n<!-- /wp:list-item -->\n";
	}
	return "<!-- wp:list {\"ordered\":true} -->\n<ol class=\"wp-block-list\">{$li}</ol>\n<!-- /wp:list -->";
};
$guides_cat = term_exists( 'Guides', 'category' );
if ( ! $guides_cat ) {
	$guides_cat = wp_insert_term( 'Guides', 'category', array( 'slug' => 'guides' ) );
}
$guides_cat_id = is_array( $guides_cat ) ? (int) $guides_cat['term_id'] : (int) $guides_cat;
$articles = array(
	array(
		'slug'    => 'business-website-or-online-store',
		'alt'     => 'A business website on a laptop next to an online store on a phone',
		'title'   => 'Business website or online store: which one does your business need?',
		'excerpt' => 'If people contact you before they buy, you need a business website. If they buy straight away, you need an online store. Here is how to tell.',
		'body'    => array(
			$p( 'If people contact you before they buy, you need a business website. If they buy straight away, you need an online store. That one question settles it for most small businesses in Cape Town and beyond.' ),
			$h2( 'When a business website is the right fit' ),
			$p( 'A business website is built to bring in enquiries. It suits service businesses such as plumbers, physios, accountants, estate agents and event organisers, where the sale happens after a conversation.' ),
			$p( 'A good business website:' ),
			$list( array( 'explains what you do and who you help, in plain words', 'makes it easy to call, WhatsApp or fill in a form from any phone', 'shows up on Google when people search for your service in your area', 'builds trust with photos, reviews and clear answers to common questions' ) ),
			$h2( 'When an online store is the right fit' ),
			$p( 'An online store is built to take orders and payments without you being there. It suits shops, makers and brands selling products, from a first collection of 10 items to hundreds.' ),
			$p( 'A good online store:' ),
			$list( array( 'lists your products with photos, options and stock levels', 'takes card payments through South African gateways such as PayFast, Yoco or Paystack', 'handles delivery and collection the way you already work', 'sends order emails to you and your customer automatically' ) ),
			$h2( 'Can you have both?' ),
			$p( 'Yes. Many businesses start with a business website and add a store later, or sell a few products alongside their services. Built properly, a website can grow into a store without starting again.' ),
			$h2( 'Not sure which one you need?' ),
			$p( 'Send Nimbo Agency a message on <a href="https://wa.me/27640461653">WhatsApp</a>. In a short chat we will ask how your customers buy from you today and recommend the simplest option that fits. See <a href="/services/websites/">websites and online stores</a>.' ),
		),
	),
	array(
		'slug'    => 'what-every-small-business-website-needs',
		'alt'     => 'A small business website checklist next to a phone showing a business website',
		'title'   => '7 things every small business website in South Africa needs',
		'excerpt' => 'Most customers check your website on their phone before they contact you. These seven things decide whether they get in touch or go back to Google.',
		'body'    => array(
			$p( 'Most customers check your website on their phone before they contact you. These seven things decide whether they stay and get in touch, or go back to Google.' ),
			$ol( array(
				'<strong>It works properly on a phone.</strong> Text you can read without zooming, buttons big enough to tap, and pages that load quickly on mobile data.',
				'<strong>A clear first line.</strong> Within a few seconds, a visitor should know what you do, who you help and where you work.',
				'<strong>WhatsApp and click-to-call.</strong> Many South African customers would rather send a WhatsApp than fill in a form. Give them both.',
				'<strong>Your area, in words.</strong> Name the city or suburbs you serve on the page. Google uses this to show you in local searches like “plumber in Claremont”.',
				'<strong>A Google Business Profile linked to the site.</strong> It puts you on Google Maps, collects reviews and sends people straight to your website.',
				'<strong>Answers to common questions.</strong> A short FAQ saves you time and helps Google and AI assistants like ChatGPT understand your business.',
				'<strong>Someone looking after it.</strong> Updates, backups and security checks keep the site fast and safe long after launch.',
			) ),
			$h2( 'Where to start' ),
			$p( 'You do not need everything on day one. A fast, mobile-friendly site with a clear message, WhatsApp and a Google profile already puts you ahead of many competitors.' ),
			$p( 'If you would like a second opinion on your current site, <a href="/#contact">send Nimbo Agency a message</a> and we will tell you honestly what to fix first.' ),
		),
	),
	array(
		'slug'    => 'keep-small-business-email-safe',
		'alt'     => 'An email envelope with a security shield, a login code and a strong password',
		'title'   => 'Keeping your small business email safe: 6 simple steps',
		'excerpt' => 'For most small businesses, email is the key to banking, suppliers, social media and the website. Six simple steps keep it in your hands.',
		'body'    => array(
			$p( 'For most small businesses, email is the key to everything else: banking, suppliers, social media and the website. These six steps keep it in your hands.' ),
			$ol( array(
				'<strong>Use email on your own domain.</strong> An address like hello@yourbusiness.co.za looks professional, and you control it, not a free provider.',
				'<strong>Turn on two-step sign-in.</strong> Google Workspace and Microsoft 365 both offer it. Even if a password leaks, nobody gets in without your phone.',
				'<strong>Give everyone their own login.</strong> Shared passwords make it impossible to tell who did what, or to remove someone who leaves.',
				'<strong>Set up SPF, DKIM and DMARC.</strong> These settings on your domain prove your emails really come from you, so they land in inboxes and others cannot easily pretend to be you.',
				'<strong>Check payment changes by phone.</strong> If a supplier emails new banking details, call them on a number you already have before paying.',
				'<strong>Keep a short list of who has access.</strong> Know which staff, freelancers and apps can reach your email, and remove anyone who no longer needs it.',
			) ),
			$h2( 'Want someone to check for you?' ),
			$p( 'Nimbo Agency can review your email, accounts and devices, explain what we find in plain language, and help you fix it. See <a href="/services/cybersecurity/">cybersecurity</a> or send us a message on <a href="https://wa.me/27640461653">WhatsApp</a>.' ),
		),
	),
);
foreach ( $articles as $i => $a ) {
	$aid = $ensure(
		'post',
		$a['slug'],
		array(
			'post_title'    => $a['title'],
			'post_excerpt'  => $a['excerpt'],
			'post_content'  => implode( "\n\n", $a['body'] ),
			'post_date'     => gmdate( 'Y-m-d H:i:s', time() - ( 3 - $i ) * 60 ),
			'post_category' => array( $guides_cat_id ),
		)
	);
	// Picture at the top of the article and on its Guides card.
	$img = get_theme_root() . '/nimbo/assets/images/guides/' . $a['slug'] . '.jpg';
	if ( $aid && ! has_post_thumbnail( $aid ) && is_readable( $img ) ) {
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$tmp = wp_tempnam( $a['slug'] . '.jpg' );
		copy( $img, $tmp );
		$att = media_handle_sideload( array( 'name' => $a['slug'] . '.jpg', 'tmp_name' => $tmp ), $aid, $a['title'] );
		if ( ! is_wp_error( $att ) ) {
			update_post_meta( $att, '_wp_attachment_image_alt', $a['alt'] );
			set_post_thumbnail( $aid, $att );
		}
	}
}
$guides = $ensure(
	'page',
	'guides',
	array(
		'post_title'   => 'Guides',
		'post_excerpt' => 'Plain-language guides from Nimbo Agency on websites, online stores and keeping small businesses safe online.',
		'post_content' => '',
	)
);
update_option( 'page_for_posts', $guides );
// Hide the default "Hello world!" post if it is still there.
$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
if ( $hello && 'publish' === $hello->post_status ) {
	wp_update_post( array( 'ID' => $hello->ID, 'post_status' => 'draft' ) );
}

update_option( 'nimbo_content_version', 16 );
flush_rewrite_rules();
$log( 'Done. Next: Settings → Nimbo for your email and social links, and Settings → Reading to allow search engines once live.' );
