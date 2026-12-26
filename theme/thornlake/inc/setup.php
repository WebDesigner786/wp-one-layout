<?php
/**
 * Theme supports, business details, assets and front-end weight.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

/**
 * The business details used by the header, footer, call-to-action bar and JSON-LD.
 * This is an invented demo business: the phone number is in the fictional 555-01xx range.
 *
 * @param string $key One of name, phone, email, area.
 * @return string
 */
function thornlake_business( $key ) {
	$details = apply_filters(
		'thornlake_business_details',
		array(
			'name'  => 'Thornlake Outdoor Works',
			'phone' => '(555) 555-0142',
			'email' => 'hello@example.com',
			'area'  => __( 'Alder Bay, Pine Hollow and Cedar Ridge', 'thornlake' ),
		)
	);

	return isset( $details[ $key ] ) ? $details[ $key ] : '';
}

/**
 * The phone number as a tel: link target.
 *
 * @return string
 */
function thornlake_tel_url() {
	return 'tel:' . preg_replace( '/[^0-9+]/', '', thornlake_business( 'phone' ) );
}

add_action(
	'after_setup_theme',
	function () {
		load_theme_textdomain( 'thornlake', get_template_directory() . '/languages' );

		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_post_type_support( 'page', 'excerpt' ); // The excerpt is the lede under each page title.
		add_theme_support( 'automatic-feed-links' );
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'html5', array( 'search-form', 'gallery', 'caption', 'style', 'script' ) );
		add_theme_support( 'disable-custom-colors' );
		add_theme_support(
			'editor-color-palette',
			array(
				array(
					'name'  => __( 'Pine', 'thornlake' ),
					'slug'  => 'pine',
					'color' => '#1d3b30',
				),
				array(
					'name'  => __( 'Clay', 'thornlake' ),
					'slug'  => 'clay',
					'color' => '#a4461a',
				),
				array(
					'name'  => __( 'Sand', 'thornlake' ),
					'slug'  => 'sand',
					'color' => '#f5efe3',
				),
			)
		);
	}
);

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'thornlake', get_stylesheet_uri(), array(), THORNLAKE_VERSION );

		// One small stylesheet: the basic blocks an owner uses are styled in style.css.
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'classic-theme-styles' );
		wp_dequeue_style( 'global-styles' );
	},
	20
);

// Nothing on the front end needs a script, so drop the ones WordPress adds by default.
add_action(
	'init',
	function () {
		remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_emoji_styles' );
		remove_action( 'wp_head', 'wp_oembed_add_host_js' );
		remove_action( 'wp_head', 'wp_generator' );
	}
);

// WordPress 6.8+ prints a speculation-rules script; returning null turns it off.
add_filter( 'wp_speculation_rules_configuration', '__return_null' );
