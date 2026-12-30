<?php
/**
 * Core bootstrap: autoloader + module wiring.
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin singleton.
 */
final class Plugin {

	/** @var Plugin|null */
	private static $instance = null;

	/** @var Widgets\Manager */
	public $widgets;

	/** @var Renderer */
	public $renderer;

	/**
	 * Singleton accessor (also the plugins_loaded callback).
	 *
	 * @return Plugin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
			self::$instance->boot();
		}
		return self::$instance;
	}

	/**
	 * PSR-ish autoloader: Nitro\Foo_Bar => includes/class-nitro-foo-bar.php,
	 * Nitro\Widgets\Heading => includes/widgets/class-nitro-heading.php.
	 *
	 * @param string $class Fully qualified class.
	 */
	public static function autoload( $class ) {
		if ( 0 !== strpos( $class, 'Nitro\\' ) ) {
			return;
		}
		$parts = explode( '\\', substr( $class, 6 ) );
		$name  = array_pop( $parts );
		$dir   = $parts ? strtolower( implode( '/', $parts ) ) . '/' : '';
		$file  = NITRO_PATH . 'includes/' . $dir . 'class-nitro-' . strtolower( str_replace( '_', '-', $name ) ) . '.php';
		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}

	/**
	 * Wire modules.
	 */
	private function boot() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );

		load_plugin_textdomain( 'nitrobuilder', false, dirname( plugin_basename( NITRO_FILE ) ) . '/languages' );

		Compat::init();
		Templates::init();
		$this->widgets  = new Widgets\Manager();
		$this->renderer = new Renderer();
		$this->renderer->hooks();
		Assets::init();
		Rest::init();
		Forms::init();
		Editor::init();
		Theme_Builder::init();
		Admin::init();

		/**
		 * Fires when NitroBuilder is fully loaded. Register widgets on `nitro/widgets/register`.
		 *
		 * @param Plugin $plugin Plugin instance.
		 */
		do_action( 'nitro/loaded', $this );
	}

	/**
	 * Activation.
	 */
	public static function activate() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );
		Templates::register_cpt();
		flush_rewrite_rules();
		if ( false === get_option( Settings::OPT ) ) {
			add_option( Settings::OPT, Settings::defaults() );
		}
		update_option( 'nitro_version', NITRO_VERSION );
	}

	/**
	 * Deactivation.
	 */
	public static function deactivate() {
		flush_rewrite_rules();
	}
}
