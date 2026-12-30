<?php
/**
 * Editor shell. All UI is built by assets/js/editor-*.js.
 *
 * @package Nitro
 */

defined( 'ABSPATH' ) || exit;
?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title><?php echo esc_html( sprintf( /* translators: %s: post title */ __( 'NitroBuilder — %s', 'nitrobuilder' ), get_the_title( absint( $_GET['nitro-editor'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification ?></title>
<?php wp_print_styles(); wp_print_head_scripts(); ?>
</head>
<body class="nitro-editor">
<div id="nitro-app"><div class="nitro-boot"><span></span></div></div>
<noscript><?php esc_html_e( 'NitroBuilder requires JavaScript.', 'nitrobuilder' ); ?></noscript>
<?php
wp_print_media_templates();
wp_print_footer_scripts();
?>
</body>
</html>
