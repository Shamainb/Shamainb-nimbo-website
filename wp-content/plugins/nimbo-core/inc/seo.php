<?php
/**
 * Google and AI visibility: structured data (JSON-LD), robots.txt rules
 * for AI crawlers, and meta descriptions. The XML sitemap is WordPress
 * core's own at /wp-sitemap.xml (submit it to Google Search Console and
 * Bing Webmaster Tools).
 *
 * @package NimboCore
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The organisation node, shared by every page.
 *
 * @return array
 */
function nimbo_org_schema() {
	$logo_id = (int) get_theme_mod( 'custom_logo' );
	if ( ! $logo_id ) {
		$logo_id = (int) get_option( 'site_logo' );
	}
	$logo    = $logo_id ? wp_get_attachment_image_url( $logo_id, 'full' ) : '';

	$same_as = array_values(
		array_filter(
			array(
				nimbo_setting( 'linkedin' ),
				nimbo_setting( 'facebook' ),
				nimbo_setting( 'instagram' ),
				nimbo_setting( 'google_profile' ),
			)
		)
	);

	$org = array(
		'@type'       => array( 'Organization', 'ProfessionalService' ),
		'@id'         => home_url( '/#organization' ),
		'name'        => 'Nimbo Agency',
		'alternateName' => 'Nimbo',
		'slogan'      => 'Your Digital Growth Partner',
		'description' => get_bloginfo( 'description' ) ? get_bloginfo( 'description' ) : 'Nimbo Agency builds websites, online stores, custom business systems and cybersecurity for small and growing businesses in South Africa.',
		'url'         => home_url( '/' ),
		'areaServed'  => nimbo_area_served(),
			);
	if ( $logo ) {
		$org['logo']  = $logo;
		$org['image'] = $logo;
	}
	if ( nimbo_setting( 'business_email' ) ) {
		$org['email'] = nimbo_setting( 'business_email' );
	}
	if ( nimbo_setting( 'phone' ) ) {
		$org['telephone'] = preg_replace( '/[^\d+]/', '', nimbo_setting( 'phone' ) );
	}
	if ( $same_as ) {
		$org['sameAs'] = $same_as;
	}
	return $org;
}

/**
 * A Service node.
 *
 * @param WP_Post $s Service post.
 * @return array
 */
function nimbo_service_schema( $s ) {
	$title = html_entity_decode( get_the_title( $s ), ENT_QUOTES, 'UTF-8' );
	$node  = array(
		'@type'       => 'Service',
		'@id'         => get_permalink( $s ) . '#service',
		'name'        => $title,
		'serviceType' => $title,
		'description' => wp_strip_all_tags( get_the_excerpt( $s ) ),
		'url'         => get_permalink( $s ),
		'provider'    => array( '@id' => home_url( '/#organization' ) ),
		'areaServed'  => nimbo_area_served(),
	);
	return $node;
}

/**
 * FAQ entries from Details blocks (summary = question, body = answer).
 *
 * @param string $content Post content.
 * @return array
 */
function nimbo_faq_entries( $content ) {
	$out = array();
	$walk = function ( $blocks ) use ( &$walk, &$out ) {
		foreach ( $blocks as $b ) {
			if ( 'core/details' === $b['blockName'] ) {
				$html = render_block( $b );
				if ( preg_match( '#<summary[^>]*>(.*?)</summary>#s', $html, $m ) ) {
					$q   = trim( wp_strip_all_tags( $m[1] ) );
					$a   = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( str_replace( $m[0], '', $html ) ) ) );
					if ( $q && $a ) {
						$out[] = array(
							'@type'          => 'Question',
							'name'           => $q,
							'acceptedAnswer' => array( '@type' => 'Answer', 'text' => $a ),
						);
					}
				}
			}
			if ( ! empty( $b['innerBlocks'] ) ) {
				$walk( $b['innerBlocks'] );
			}
		}
	};
	$walk( parse_blocks( $content ) );
	return $out;
}

/**
 * Areas served, for structured data: Cape Town first, then the wider market.
 *
 * @return array
 */
function nimbo_area_served() {
	$areas = array(
		array( '@type' => 'City', 'name' => 'Cape Town', 'containedInPlace' => array( '@type' => 'Country', 'name' => 'South Africa' ) ),
		array( '@type' => 'Country', 'name' => 'South Africa' ),
	);
	$extra = nimbo_setting( 'area_served' );
	if ( $extra && false === stripos( $extra, 'South Africa' ) ) {
		$areas[] = $extra;
	}
	return $areas;
}

// Homepage title for Google: who we are and where.
add_filter(
	'pre_get_document_title',
	function ( $title ) {
		return is_front_page() ? 'Nimbo Agency | Web Design & Digital Agency in Cape Town' : $title;
	}
);

add_action(
	'wp_head',
	function () {
		$graph   = array();
		$graph[] = nimbo_org_schema();
		$graph[] = array(
			'@type'     => 'WebSite',
			'@id'       => home_url( '/#website' ),
			'url'       => home_url( '/' ),
			'name'      => 'Nimbo Agency',
			'publisher' => array( '@id' => home_url( '/#organization' ) ),
			'inLanguage' => 'en-ZA',
		);

		if ( is_front_page() || is_post_type_archive( 'nimbo_service' ) ) {
			$services = nimbo_get_services();
			if ( $services ) {
				$graph[0]['hasOfferCatalog'] = array(
					'@type'           => 'OfferCatalog',
					'name'            => 'Nimbo Agency services',
					'itemListElement' => array_map(
						function ( $s ) {
							return array( '@type' => 'Offer', 'itemOffered' => array( '@id' => get_permalink( $s ) . '#service', 'name' => html_entity_decode( get_the_title( $s ), ENT_QUOTES, 'UTF-8' ) ) );
						},
						$services
					),
				);
				foreach ( $services as $s ) {
					$graph[] = nimbo_service_schema( $s );
				}
			}
		}

		if ( is_singular( 'nimbo_service' ) ) {
			$graph[] = nimbo_service_schema( get_queried_object() );
		}

		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof WP_Post && has_block( 'core/details', $post ) ) {
				$faq = nimbo_faq_entries( $post->post_content );
				if ( $faq ) {
					$graph[] = array(
						'@type'      => 'FAQPage',
						'@id'        => get_permalink( $post ) . '#faq',
						'url'        => get_permalink( $post ),
						'mainEntity' => $faq,
					);
				}
			}
			if ( $post instanceof WP_Post && 'about' === $post->post_name ) {
				$graph[] = array(
					'@type'      => 'AboutPage',
					'url'        => get_permalink( $post ),
					'name'       => html_entity_decode( get_the_title( $post ), ENT_QUOTES, 'UTF-8' ),
					'about'      => array( '@id' => home_url( '/#organization' ) ),
				);
			}
		}

		echo "\n" . '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";

		// Meta description: excerpt for services/pages, tagline elsewhere.
		$desc = '';
		if ( is_singular() && has_excerpt() ) {
			$desc = get_the_excerpt();
		} elseif ( is_front_page() ) {
			$desc = 'Nimbo Agency is a Cape Town web design and digital agency: websites, online stores, business systems and cybersecurity for small businesses in Cape Town, South Africa and beyond.';
		}
		if ( $desc ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( wp_trim_words( wp_strip_all_tags( $desc ), 30, '…' ) ) );
		}

		// Link previews (WhatsApp, LinkedIn, Facebook, X).
		$og_title = is_front_page() ? 'Nimbo Agency | Web Design & Digital Agency in Cape Town' : wp_get_document_title();
		$og_desc  = $desc ? wp_trim_words( wp_strip_all_tags( $desc ), 30, '…' ) : 'Websites, online stores, business systems and cybersecurity for small and growing businesses.';
		$og_url   = is_singular() ? get_permalink() : home_url( add_query_arg( array() ) );
		$og_img   = get_theme_file_uri( 'assets/images/og-share.jpg' );
		$og_w     = '1200';
		$og_h     = '630';
		$og_alt   = 'Nimbo Agency – Your digital growth partner';
		if ( is_singular( 'post' ) && has_post_thumbnail() ) {
			$thumb = wp_get_attachment_image_src( get_post_thumbnail_id(), 'full' );
			if ( $thumb ) {
				list( $og_img, $og_w, $og_h ) = $thumb;
				$og_alt = (string) get_post_meta( get_post_thumbnail_id(), '_wp_attachment_image_alt', true );
			}
		}
		$tags     = array(
			'og:type'        => is_front_page() ? 'website' : 'article',
			'og:site_name'   => 'Nimbo Agency',
			'og:locale'      => 'en_ZA',
			'og:title'       => $og_title,
			'og:description' => $og_desc,
			'og:url'         => $og_url,
			'og:image'       => $og_img,
			'og:image:width' => (string) $og_w,
			'og:image:height' => (string) $og_h,
			'og:image:alt'   => $og_alt,
		);
		foreach ( $tags as $k => $v ) {
			printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $k ), esc_attr( $v ) );
		}
		printf( '<meta name="twitter:card" content="summary_large_image">' . "\n" );
		printf( '<meta name="twitter:image" content="%s">' . "\n", esc_url( $og_img ) );

		// Search engine ownership checks (Search Console, Bing Webmaster Tools).
		foreach ( array( 'google_verify' => 'google-site-verification', 'bing_verify' => 'msvalidate.01' ) as $key => $name ) {
			$code = nimbo_setting( $key );
			if ( preg_match( '/content=["\']([^"\']+)/', $code, $m ) ) {
				$code = $m[1];
			}
			$code = preg_replace( '/[^A-Za-z0-9_\-]/', '', $code );
			if ( $code ) {
				printf( '<meta name="%s" content="%s">' . "\n", esc_attr( $name ), esc_attr( $code ) );
			}
		}

		// Browser tab and home-screen icons, unless a Site Icon is set in the dashboard.
		if ( ! has_site_icon() ) {
			printf( '<link rel="icon" href="%s" sizes="32x32">' . "\n", esc_url( get_theme_file_uri( 'assets/images/icon-32.png' ) ) );
			printf( '<link rel="icon" href="%s" sizes="192x192">' . "\n", esc_url( get_theme_file_uri( 'assets/images/icon-512.png' ) ) );
			printf( '<link rel="apple-touch-icon" href="%s">' . "\n", esc_url( get_theme_file_uri( 'assets/images/icon-180.png' ) ) );
			echo '<meta name="theme-color" content="#00203f">' . "\n";
		}
	},
	5
);

/*
 * robots.txt: explicitly welcome search and AI crawlers. WordPress serves
 * this virtual file only if there's no physical robots.txt on the server,
 * so don't upload one.
 */
add_filter(
	'robots_txt',
	function ( $output, $public ) {
		if ( ! $public ) {
			return $output; // Staging sites stay hidden.
		}
		$bots = array( 'GPTBot', 'OAI-SearchBot', 'ChatGPT-User', 'PerplexityBot', 'Google-Extended', 'ClaudeBot', 'Claude-SearchBot', 'Bingbot', 'Googlebot' );
		$add  = "\n# Search engines and AI assistants are welcome to read this site.\n";
		foreach ( $bots as $bot ) {
			$add .= "User-agent: {$bot}\nAllow: /\nDisallow: /wp-admin/\n\n";
		}
		return $output . $add;
	},
	10,
	2
);

// Keep lead and admin-only content out of the sitemap.
add_filter(
	'wp_sitemaps_post_types',
	function ( $types ) {
		unset( $types['nimbo_lead'], $types['nimbo_project'] );
		return $types;
	}
);
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);
