<?php
/**
 * NitroBuilder canvas template: no theme header/footer, only NitroBuilder header/footer (if any) and the page content.
 *
 * @package Nitro
 */

defined( 'ABSPATH' ) || exit;
?><!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php
// Render parts first so their assets are enqueued before wp_head().
Nitro\Theme_Builder::part( 'header' );
Nitro\Theme_Builder::part( 'footer' );
wp_head();
?>
</head>
<body <?php body_class( 'nitro-canvas' ); ?>>
<?php
if ( function_exists( 'wp_body_open' ) ) {
	wp_body_open();
}
Nitro\Theme_Builder::print_part( 'header' );
?>
<main id="nitro-main" class="nitro-main">
<?php
while ( have_posts() ) {
	the_post();
	the_content();
}
?>
</main>
<?php
Nitro\Theme_Builder::print_part( 'footer' );
wp_footer();
?>
</body>
</html>
