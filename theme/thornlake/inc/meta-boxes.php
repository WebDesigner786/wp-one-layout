<?php
/**
 * The "one form" for a town or a project. Field definitions drive both display and saving.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

/**
 * The illustrations shipped with the theme. A featured image, when set, replaces them.
 *
 * @return array<string,string> File name (without .svg) => label.
 */
function thornlake_art_choices() {
	return array(
		'deck'  => __( 'Deck', 'thornlake' ),
		'fence' => __( 'Fence', 'thornlake' ),
		'patio' => __( 'Patio', 'thornlake' ),
		'town'  => __( 'Town', 'thornlake' ),
		'yard'  => __( 'Back yard', 'thornlake' ),
	);
}

/**
 * Town names for the project form, keyed by post ID.
 *
 * @return array<int,string>
 */
function thornlake_town_choices() {
	$towns = get_posts(
		array(
			'post_type'      => 'thornlake_location',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => 200,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);
	return wp_list_pluck( $towns, 'post_title', 'ID' );
}

/**
 * The name of a project's town. Empty when no published town is linked.
 *
 * @param int|null $project_id Project ID, current post by default.
 * @return string Display name (may contain HTML entities: print it with esc_html()).
 */
function thornlake_project_town( $project_id = null ) {
	$town_id = (int) thornlake_field( 'town_id', $project_id );
	return $town_id && 'publish' === get_post_status( $town_id ) ? wp_strip_all_tags( get_the_title( $town_id ) ) : '';
}

/**
 * Services offered, used by forms and town pages.
 *
 * @return array<string,string> Page slug => label.
 */
function thornlake_services() {
	return array(
		'decks'  => __( 'Decks', 'thornlake' ),
		'fences' => __( 'Fences', 'thornlake' ),
		'patios' => __( 'Patios and walkways', 'thornlake' ),
	);
}

/**
 * Extra fields per post type.
 *
 * @param string $post_type Post type name.
 * @return array<string,array{label:string,type:string}>
 */
function thornlake_fields( $post_type ) {
	$art = array(
		'label' => __( 'Picture (used when there is no featured image)', 'thornlake' ),
		'type'  => 'art',
	);
	$seo = array(
		'label' => __( 'Search description (optional, up to 160 characters)', 'thornlake' ),
		'type'  => 'text',
	);

	$fields = array(
		'thornlake_location' => array(
			'neighbourhoods' => array(
				'label' => __( 'Neighbourhoods, separated by commas', 'thornlake' ),
				'type'  => 'text',
			),
			'ground'         => array(
				'label' => __( 'What the ground is like there', 'thornlake' ),
				'type'  => 'textarea',
			),
			'visits'         => array(
				'label' => __( 'When we visit', 'thornlake' ),
				'type'  => 'text',
			),
			'services'       => array(
				'label' => __( 'Services offered in this town', 'thornlake' ),
				'type'  => 'services',
			),
			'art'            => $art,
			'description'    => $seo,
		),
		'thornlake_project'  => array(
			'town_id'     => array(
				'label' => __( 'Town', 'thornlake' ),
				'type'  => 'town',
			),
			'service'     => array(
				'label' => __( 'Service', 'thornlake' ),
				'type'  => 'service',
			),
			'brief'       => array(
				'label' => __( 'The problem', 'thornlake' ),
				'type'  => 'textarea',
			),
			'built'       => array(
				'label' => __( 'What we built', 'thornlake' ),
				'type'  => 'textarea',
			),
			'materials'   => array(
				'label' => __( 'Materials', 'thornlake' ),
				'type'  => 'text',
			),
			'art'         => $art,
			'description' => $seo,
		),
		'page'               => array(
			'art'         => $art,
			'description' => $seo,
		),
		'post'               => array(
			'art'         => $art,
			'description' => $seo,
		),
	);

	return isset( $fields[ $post_type ] ) ? $fields[ $post_type ] : array();
}

/**
 * Read one theme field.
 *
 * @param string   $key     Field key.
 * @param int|null $post_id Post ID, current post by default.
 * @return mixed
 */
function thornlake_field( $key, $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	return get_post_meta( $post_id, '_thornlake_' . $key, true );
}

/**
 * Sanitise a submitted value according to its field type.
 *
 * @param mixed  $value Raw, unslashed value.
 * @param string $type  Field type.
 * @return mixed
 */
function thornlake_sanitize_field( $value, $type ) {
	if ( 'services' === $type ) {
		return array_values( array_intersect( array_keys( thornlake_services() ), array_map( 'sanitize_key', (array) $value ) ) );
	}

	$value = is_scalar( $value ) ? (string) $value : '';

	if ( 'town' === $type ) {
		return 'thornlake_location' === get_post_type( absint( $value ) ) ? absint( $value ) : 0;
	}
	if ( 'textarea' === $type ) {
		return sanitize_textarea_field( $value );
	}
	if ( 'art' === $type ) {
		return array_key_exists( $value, thornlake_art_choices() ) ? $value : '';
	}
	if ( 'service' === $type ) {
		return array_key_exists( $value, thornlake_services() ) ? $value : '';
	}

	return sanitize_text_field( $value );
}

// Towns and projects open as one plain form, with every field visible. The block editor would
// tuck these fields into a collapsed drawer at the bottom of the screen.
add_filter(
	'use_block_editor_for_post_type',
	function ( $use, $post_type ) {
		return in_array( $post_type, array( 'thornlake_location', 'thornlake_project' ), true ) ? false : $use;
	},
	10,
	2
);

// The excerpt is the line under the page title, so do not hide its box.
add_filter(
	'default_hidden_meta_boxes',
	function ( $hidden ) {
		return array_diff( $hidden, array( 'postexcerpt' ) );
	}
);

add_action(
	'add_meta_boxes',
	function ( $post_type ) {
		if ( thornlake_fields( $post_type ) ) {
			add_meta_box( 'thornlake-fields', __( 'Page details', 'thornlake' ), 'thornlake_render_meta_box', $post_type, 'normal', 'high' );
		}
	}
);

/**
 * Print the meta box.
 *
 * @param WP_Post $post Post being edited.
 */
function thornlake_render_meta_box( $post ) {
	wp_nonce_field( 'thornlake_fields', 'thornlake_fields_nonce' );

	foreach ( thornlake_fields( $post->post_type ) as $key => $field ) {
		$id    = 'thornlake-field-' . $key;
		$name  = 'thornlake_fields[' . $key . ']';
		$value = thornlake_field( $key, $post->ID );

		echo '<p><label for="' . esc_attr( $id ) . '"><strong>' . esc_html( $field['label'] ) . '</strong></label><br>';

		if ( 'textarea' === $field['type'] ) {
			echo '<textarea class="widefat" rows="3" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '">' . esc_textarea( $value ) . '</textarea>';
		} elseif ( in_array( $field['type'], array( 'art', 'service', 'town' ), true ) ) {
			$sources = array(
				'art'     => 'thornlake_art_choices',
				'service' => 'thornlake_services',
				'town'    => 'thornlake_town_choices',
			);
			$choices = call_user_func( $sources[ $field['type'] ] );
			echo '<select id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"><option value="">' . esc_html__( 'Choose', 'thornlake' ) . '</option>';
			foreach ( $choices as $slug => $label ) {
				echo '<option value="' . esc_attr( $slug ) . '"' . selected( (string) $value, (string) $slug, false ) . '>' . esc_html( $label ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'services' === $field['type'] ) {
			echo '<span id="' . esc_attr( $id ) . '">';
			foreach ( thornlake_services() as $slug => $label ) {
				echo '<label><input type="checkbox" name="' . esc_attr( $name ) . '[]" value="' . esc_attr( $slug ) . '"' . checked( in_array( $slug, (array) $value, true ), true, false ) . '> ' . esc_html( $label ) . '</label><br>';
			}
			echo '</span>';
		} else {
			echo '<input type="text" class="widefat" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '">';
		}

		echo '</p>';
	}
}

add_action(
	'save_post',
	function ( $post_id, $post ) {
		$nonce = isset( $_POST['thornlake_fields_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['thornlake_fields_nonce'] ) ) : '';

		if ( ! wp_verify_nonce( $nonce, 'thornlake_fields' ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitised per type below.
		$submitted = isset( $_POST['thornlake_fields'] ) ? (array) wp_unslash( $_POST['thornlake_fields'] ) : array();

		foreach ( thornlake_fields( $post->post_type ) as $key => $field ) {
			$raw = isset( $submitted[ $key ] ) ? $submitted[ $key ] : '';
			update_post_meta( $post_id, '_thornlake_' . $key, wp_slash( thornlake_sanitize_field( $raw, $field['type'] ) ) );
		}
	},
	10,
	2
);
