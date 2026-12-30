<?php
/**
 * Uninstall: remove options only. Page content (post_content) is kept as static HTML,
 * so your pages survive plugin removal.
 *
 * @package Nitro
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'nitro_settings' );
delete_option( 'nitro_version' );
