<?php
/**
 * Nimbo theme setup.
 *
 * Everything visual lives in theme.json, assets/css/theme.css and the block
 * patterns in /patterns. Content types, the contact form, leads and
 * structured data live in the Nimbo Core plugin so they survive a theme change.
 *
 * @package Nimbo
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'NIMBO_THEME_VERSION', wp_get_theme()->get( 'Version' ) );

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'editor-styles' );
		add_editor_style( 'assets/css/theme.css' );
		add_theme_support( 'post-thumbnails' );
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'nimbo-theme', get_theme_file_uri( 'assets/css/theme.css' ), array(), NIMBO_THEME_VERSION );
	}
);

// Preload the heading font so the hero doesn't flash a fallback face.
add_action(
	'wp_head',
	function () {
		printf(
			'<link rel="preload" href="%s" as="font" type="font/woff2" crossorigin>' . "\n",
			esc_url( get_theme_file_uri( 'assets/fonts/IBMPlexSansJP-700.woff2' ) )
		);
	},
	1
);

add_action(
	'init',
	function () {
		register_block_pattern_category( 'nimbo', array( 'label' => __( 'Nimbo sections', 'nimbo' ) ) );

		register_block_style(
			'core/button',
			array(
				'name'  => 'nimbo-arrow',
				'label' => __( 'Pill with arrow', 'nimbo' ),
			)
		);
		register_block_style(
			'core/group',
			array(
				'name'  => 'nimbo-cloud',
				'label' => __( 'Navy with cloud edge', 'nimbo' ),
			)
		);
		register_block_style(
			'core/group',
			array(
				'name'  => 'nimbo-dome',
				'label' => __( 'Navy dome', 'nimbo' ),
			)
		);
	}
);

/**
 * Theme image URL helper for patterns.
 *
 * @param string $file File name inside assets/images.
 * @return string
 */
function nimbo_img( $file ) {
	return esc_url( get_theme_file_uri( 'assets/images/' . $file ) );
}
