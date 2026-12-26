<?php
/**
 * Master layout, top half: every template starts here. Header, navigation and breadcrumb.
 *
 * @package Thornlake
 */

defined( 'ABSPATH' ) || exit;

$thornlake_current = thornlake_request_path();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="<?php echo esc_url( get_template_directory_uri() . '/assets/logo.svg' ); ?>" type="image/svg+xml">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'thornlake' ); ?></a>

<header class="site-header">
	<div class="wrap site-header__bar">
		<a class="brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
			<img src="<?php echo esc_url( get_template_directory_uri() . '/assets/logo.svg' ); ?>" width="40" height="40" alt="">
			<span><strong>Thornlake</strong> <?php esc_html_e( 'Outdoor Works', 'thornlake' ); ?></span>
		</a>
		<a class="button button--small site-header__call" href="<?php echo esc_url( home_url( '/contact/#quote-form' ) ); ?>"><?php esc_html_e( 'Get a quote', 'thornlake' ); ?></a>
		<nav class="site-nav" aria-label="<?php esc_attr_e( 'Main', 'thornlake' ); ?>">
			<ul>
				<?php foreach ( thornlake_nav_items() as $thornlake_item ) : ?>
					<?php
					$thornlake_slug    = trim( $thornlake_item['path'], '/' );
					$thornlake_section = 0 === strpos( $thornlake_current . '/', $thornlake_slug . '/' );
					?>
					<li><a href="<?php echo esc_url( home_url( $thornlake_item['path'] ) ); ?>"<?php echo $thornlake_section ? ' aria-current="page"' : ''; ?>><?php echo esc_html( $thornlake_item['label'] ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	</div>
</header>

<?php get_template_part( 'parts/breadcrumb' ); ?>

<main id="main">
