<?php
/**
 * Custom post types: towns, project case studies and private quote requests.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

/**
 * Register the theme's post types. Also called by the demo seeder before flushing rewrites.
 */
function thornlake_register_post_types() {
	register_post_type(
		'thornlake_location',
		array(
			'labels'       => array(
				'name'          => __( 'Areas we serve', 'thornlake' ),
				'singular_name' => __( 'Town', 'thornlake' ),
				'add_new_item'  => __( 'Add a town', 'thornlake' ),
				'edit_item'     => __( 'Edit town', 'thornlake' ),
				'menu_name'     => __( 'Towns', 'thornlake' ),
			),
			'public'       => true,
			'has_archive'  => true,
			'menu_icon'    => 'dashicons-location',
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'rewrite'      => array(
				'slug'       => 'areas',
				'with_front' => false,
			),
			'show_in_rest' => true,
		)
	);

	register_post_type(
		'thornlake_project',
		array(
			'labels'       => array(
				'name'          => __( 'Projects', 'thornlake' ),
				'singular_name' => __( 'Project', 'thornlake' ),
				'add_new_item'  => __( 'Add a project', 'thornlake' ),
				'edit_item'     => __( 'Edit project', 'thornlake' ),
			),
			'public'       => true,
			'has_archive'  => true,
			'menu_icon'    => 'dashicons-hammer',
			'supports'     => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions' ),
			'rewrite'      => array(
				'slug'       => 'projects',
				'with_front' => false,
			),
			'show_in_rest' => true,
		)
	);

	// Quote requests hold personal data: administrators only, never public, never in REST or search.
	register_post_type(
		'thornlake_request',
		array(
			'labels'              => array(
				'name'          => __( 'Quote requests', 'thornlake' ),
				'singular_name' => __( 'Quote request', 'thornlake' ),
				'edit_item'     => __( 'Quote request', 'thornlake' ),
			),
			'public'              => false,
			'rewrite'             => false,
			'query_var'           => false,
			'publicly_queryable'  => false,
			'exclude_from_search' => true,
			'show_ui'             => true,
			'show_in_rest'        => false,
			'menu_icon'           => 'dashicons-email-alt',
			'supports'            => array( 'title', 'editor', 'custom-fields' ),
			'map_meta_cap'        => true,
			'capabilities'        => array(
				'create_posts'           => 'do_not_allow',
				'edit_posts'             => 'manage_options',
				'edit_others_posts'      => 'manage_options',
				'edit_private_posts'     => 'manage_options',
				'edit_published_posts'   => 'manage_options',
				'read_private_posts'     => 'manage_options',
				'publish_posts'          => 'manage_options',
				'delete_posts'           => 'manage_options',
				'delete_others_posts'    => 'manage_options',
				'delete_private_posts'   => 'manage_options',
				'delete_published_posts' => 'manage_options',
			),
		)
	);
}
add_action( 'init', 'thornlake_register_post_types' );

// Archives of towns and projects show everything, in the order the owner sets.
add_action(
	'pre_get_posts',
	function ( $query ) {
		if ( is_admin() || ! $query->is_main_query() ) {
			return;
		}
		if ( $query->is_post_type_archive( array( 'thornlake_location', 'thornlake_project' ) ) ) {
			$query->set( 'posts_per_page', 48 );
			$query->set( 'orderby', 'title' );
			$query->set( 'order', 'ASC' );
		}
	}
);
