<?php
/**
 * Demo content for the blueprint. Not loaded by the theme; the blueprint requires it once.
 * Every business, town and project below is invented.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

/**
 * Create one post unless it already exists.
 *
 * @param array $post   wp_insert_post() data.
 * @param array $fields Theme fields, without the _thornlake_ prefix.
 * @return int Post ID.
 */
function thornlake_seed_post( array $post, array $fields = array() ) {
	$post     = array_merge(
		array(
			'post_type'   => 'page',
			'post_status' => 'publish',
		),
		$post
	);
	$existing = get_page_by_path( $post['post_name'], OBJECT, $post['post_type'] );

	if ( $existing ) {
		return $existing->ID;
	}

	$id = wp_insert_post( wp_slash( $post ), true );
	if ( is_wp_error( $id ) ) {
		wp_die( esc_html( $id->get_error_message() ) );
	}
	foreach ( $fields as $key => $value ) {
		update_post_meta( $id, '_thornlake_' . $key, wp_slash( $value ) );
	}

	return $id;
}

/**
 * Turn plain paragraphs and "## " headings into block markup.
 *
 * @param string[] $lines Lines.
 * @return string
 */
function thornlake_seed_blocks( array $lines ) {
	$html = '';
	foreach ( $lines as $line ) {
		if ( 0 === strpos( $line, '## ' ) ) {
			$html .= "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . esc_html( substr( $line, 3 ) ) . "</h2>\n<!-- /wp:heading -->\n";
		} else {
			$html .= "<!-- wp:paragraph -->\n<p>" . esc_html( $line ) . "</p>\n<!-- /wp:paragraph -->\n";
		}
	}
	return $html;
}

/**
 * Seed the whole demo site.
 */
function thornlake_seed() {
	global $wp_rewrite;

	update_option( 'blogname', 'Thornlake Outdoor Works' );
	update_option( 'blogdescription', 'Demo website of an invented deck, fence and patio contractor.' );
	update_option( 'default_comment_status', 'closed' );
	update_option( 'default_ping_status', 'closed' );

	// Remove the WordPress sample content.
	foreach ( array( array( 'hello-world', 'post' ), array( 'sample-page', 'page' ) ) as $sample ) {
		$found = get_page_by_path( $sample[0], OBJECT, $sample[1] );
		if ( $found ) {
			wp_delete_post( $found->ID, true );
		}
	}

	$home = thornlake_seed_post(
		array(
			'post_name'    => 'home',
			'post_title'   => 'Outdoor spaces that stay level, dry and square',
			'post_excerpt' => 'Decks, fences and patios for Alder Bay, Pine Hollow and Cedar Ridge, with the groundwork written into every quote.',
			'post_content' => thornlake_seed_blocks(
				array(
					'## How a job runs',
					'First we visit and measure. Then you get a written quote that says what goes under the surface as well as on top: footings, base depth, drainage and fixings.',
					'When you accept it, we agree a start week, keep the site tidy while we work, and walk through the finished job with you before we call it done.',
				)
			),
		),
		array( 'art' => 'yard' )
	);

	$blog = thornlake_seed_post(
		array(
			'post_name'  => 'advice',
			'post_title' => 'Advice',
		)
	);

	$services = array(
		'decks'  => array(
			'Decks',
			'deck',
			'Raised and ground-level decks framed to shed water and to be repairable years later.',
			array(
				'## What is included',
				'Footings sized for the soil, a frame with taped joist tops, hidden or face fixing, stairs and railings.',
				'## Choosing the boards',
				'Pressure-treated softwood costs least and needs regular sealing. Cedar looks warmer and is softer underfoot. Composite asks for the least upkeep and needs closer joist spacing.',
			),
		),
		'fences' => array(
			'Fences',
			'fence',
			'Privacy, picket and slat fences with posts set deep enough to stay upright through frost.',
			array(
				'## Before the first post',
				'We check the property line with you, arrange for buried services to be located and confirm the height your town allows.',
				'## Gates',
				'A gate is the part that moves, so it gets its own braced frame and heavier posts.',
			),
		),
		'patios' => array(
			'Patios and walkways',
			'patio',
			'Paver patios and paths built on a compacted base, sloped so water leaves the house.',
			array(
				'## The base matters most',
				'Most sunken patios fail underneath. We dig to firm soil, compact the base in layers and set a steady fall away from your foundation.',
				'## Edges',
				'A buried edge restraint stops the outer pavers creeping into the lawn.',
			),
		),
	);
	foreach ( $services as $slug => $service ) {
		$id = thornlake_seed_post(
			array(
				'post_name'    => $slug,
				'post_title'   => $service[0],
				'post_excerpt' => $service[2],
				'post_content' => thornlake_seed_blocks( $service[3] ),
			),
			array( 'art' => $service[1] )
		);
		update_post_meta( $id, '_wp_page_template', 'templates/service.php' );
	}

	$contact = thornlake_seed_post(
		array(
			'post_name'    => 'contact',
			'post_title'   => 'Ask for a quote',
			'post_excerpt' => 'A few details are enough to start. No account, no obligation.',
			'post_content' => thornlake_seed_blocks(
				array(
					'Useful things to mention: rough size, how the ground slopes, and anything that is failing now.',
					'This is a demo site. Please do not enter real personal details.',
				)
			),
		)
	);
	update_post_meta( $contact, '_wp_page_template', 'templates/contact.php' );

	$towns = array(
		'alder-bay'   => array( 'Alder Bay', 'Lakeside lots, sandy soil and wind off the water.', 'Harbour End, The Flats, Birch Point', 'Sandy ground near the water moves, so deck footings go deeper and patio edges get extra restraint.', 'Tuesdays and Thursdays', array( 'decks', 'fences', 'patios' ), 'Wind matters as much as soil here. Open lots by the lake suit fences with gaps between the boards, and railings that are fixed into the frame and not only onto the deck surface.' ),
		'pine-hollow' => array( 'Pine Hollow', 'Sloping, shaded yards with heavy clay.', 'Mill Lane, Upper Hollow, Fern Court', 'Clay holds water and heaves in winter. We plan drainage first, and often a stepped deck instead of one level.', 'Mondays and Wednesdays', array( 'decks', 'patios' ), 'Shade keeps boards damp for longer, so we leave wider gaps for air under a deck and choose surfaces with grip for north-facing steps.' ),
		'cedar-ridge' => array( 'Cedar Ridge', 'Newer streets, open yards and shallow rock in places.', 'North Ridge, Quarry View, Orchard Park', 'Rock can sit close to the surface. We probe before quoting, so a post hole does not become a surprise.', 'Fridays', array( 'fences', 'patios' ), 'Open yards make long, straight runs, where a post that is slightly out is easy to see. We set string lines and check levels before anything is fixed.' ),
	);
	$town_ids = array();
	foreach ( $towns as $slug => $town ) {
		$town_ids[ $town[0] ] = thornlake_seed_post(
			array(
				'post_type'    => 'thornlake_location',
				'post_name'    => $slug,
				'post_title'   => $town[0],
				'post_excerpt' => $town[1],
				'post_content' => thornlake_seed_blocks( array( $town[6] ) ),
			),
			array(
				'ground'         => $town[3],
				'neighbourhoods' => $town[2],
				'visits'         => $town[4],
				'services'       => $town[5],
				'art'            => 'town',
			)
		);
	}

	$projects = array(
		'stepped-deck-pine-hollow' => array( 'A two-level deck on a slope', 'Pine Hollow', 'decks', 'deck', 'Turning a steep, muddy back yard into two usable levels.', 'The back door sat well above a lawn that stayed wet into summer. A single high deck would have overlooked the neighbours.', 'A dining level at the door and a lower sitting level, joined by wide steps, with a gravel drain under the frame.', 'Pressure-treated frame, cedar boards, steel connectors' ),
		'slat-fence-cedar-ridge'   => array( 'A slat fence for an open corner lot', 'Cedar Ridge', 'fences', 'fence', 'Privacy from the pavement without building a solid wall.', 'A corner yard was open to two streets, and wind had already flattened a panel fence.', 'A spaced horizontal slat fence that lets wind through, with posts set around the rock found on site and one braced gate.', 'Cedar slats, treated posts, black hardware' ),
		'paver-patio-alder-bay'    => array( 'A patio that no longer floods', 'Alder Bay', 'patios', 'patio', 'Replacing a sunken slab that sent rain toward the house.', 'The old slab had tipped toward the back wall and water collected by the basement window.', 'A paver patio on a compacted base, sloped away from the house, with a planted strip to take the run-off.', 'Concrete pavers, compacted gravel, buried edging' ),
	);
	foreach ( $projects as $slug => $project ) {
		thornlake_seed_post(
			array(
				'post_type'    => 'thornlake_project',
				'post_name'    => $slug,
				'post_title'   => $project[0],
				'post_excerpt' => $project[4],
			),
			array(
				'town_id'   => $town_ids[ $project[1] ],
				'service'   => $project[2],
				'art'       => $project[3],
				'brief'     => $project[5],
				'built'     => $project[6],
				'materials' => $project[7],
			)
		);
	}

	thornlake_seed_post(
		array(
			'post_type'    => 'post',
			'post_name'    => 'before-you-ask-for-a-deck-quote',
			'post_title'   => 'Five things to check before you ask for a deck quote',
			'post_excerpt' => 'Ten minutes in the yard makes the first visit far more useful.',
			'post_content' => thornlake_seed_blocks(
				array(
					'You do not need drawings. A few notes and photos are enough.',
					'## Look at the water',
					'Note where puddles sit after rain. A deck hides the ground below it, so drainage has to be solved first.',
					'## Measure the door',
					'The height from the ground to the door sill decides whether you need stairs, a railing or a permit.',
					'## Think about shade, storage and upkeep',
					'Where is the sun at dinner time? Do you want storage underneath? Would you rather seal boards every couple of years or pay more now?',
				)
			),
		),
		array( 'art' => 'deck' )
	);

	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $home );
	update_option( 'page_for_posts', $blog );

	// Posts live under /advice/; towns and projects set their own front.
	$wp_rewrite->set_permalink_structure( '/advice/%postname%/' );
	thornlake_register_post_types();
	flush_rewrite_rules();
}

thornlake_seed();
