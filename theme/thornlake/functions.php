<?php
/**
 * Theme bootstrap. Each concern lives in one file under inc/.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

define( 'THORNLAKE_VERSION', '1.0.0' );

$thornlake_includes = array( 'setup', 'post-types', 'meta-boxes', 'layout', 'seo', 'redirects', 'quote-form' );

foreach ( $thornlake_includes as $thornlake_include ) {
	require get_template_directory() . '/inc/' . $thornlake_include . '.php';
}
