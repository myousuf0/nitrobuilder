<?php
/**
 * Plugin Name:       NitroBuilder
 * Description:       A lightweight, premium drag & drop page builder with Lenis smooth scroll, 40+ widgets and a developer-friendly widget API.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            NitroBuilder
 * License:           GPL-2.0-or-later
 * Text Domain:       nitrobuilder
 *
 * @package Nitro
 */

defined( 'ABSPATH' ) || exit;

define( 'NITRO_VERSION', '1.0.0' );
define( 'NITRO_FILE', __FILE__ );
define( 'NITRO_PATH', plugin_dir_path( __FILE__ ) );
define( 'NITRO_URL', plugin_dir_url( __FILE__ ) );

require_once NITRO_PATH . 'includes/class-nitro-plugin.php';

register_activation_hook( NITRO_FILE, array( 'Nitro\Plugin', 'activate' ) );
register_deactivation_hook( NITRO_FILE, array( 'Nitro\Plugin', 'deactivate' ) );

add_action( 'plugins_loaded', array( 'Nitro\Plugin', 'instance' ) );
