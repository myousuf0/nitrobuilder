<?php
/**
 * Conditional asset loading + Lenis smooth scroll integration.
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Assets.
 */
class Assets {


	/** @var bool */
	private static $base_done = false;

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'frontend' ), 20 );
		add_filter( 'wp_resource_hints', array( __CLASS__, 'hints' ), 10, 2 );
	}

	/**
	 * Asset URL (prefers .min when present and SCRIPT_DEBUG is off).
	 *
	 * @param string $rel e.g. js/frontend.js.
	 * @return string
	 */
	public static function url( $rel ) {
		$min = preg_replace( '/\.(js|css)$/', '.min.$1', $rel );
		if ( ! ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) && file_exists( NITRO_PATH . 'assets/' . $min ) ) {
			return NITRO_URL . 'assets/' . $min;
		}
		return NITRO_URL . 'assets/' . $rel;
	}

	/**
	 * Resource hints for fonts.
	 *
	 * @param array  $urls Urls.
	 * @param string $rel  Relation.
	 * @return array
	 */
	public static function hints( $urls, $rel ) {
		if ( 'preconnect' === $rel && wp_style_is( 'nitro-fonts', 'enqueued' ) ) {
		}
		return $urls;
	}

	/**
	 * Design tokens from global settings.
	 *
	 * @return string
	 */
	public static function vars_css() {
		$css = ':root{';
		foreach ( Settings::get( 'colors', array() ) as $c ) {
			$css .= '--nitro-c-' . sanitize_key( $c['id'] ) . ':' . $c['color'] . ';';
		}
		$f    = Settings::get( 'fonts' );
		$css .= '--nitro-f-heading:"' . esc_attr( $f['heading'] ) . '",system-ui,sans-serif;--nitro-f-body:"' . esc_attr( $f['body'] ) . '",system-ui,sans-serif;--nitro-cw:' . (int) Settings::get( 'content_width' ) . 'px}';
		return $css;
	}

	/**
	 * Frontend enqueue decision.
	 */
	public static function frontend() {
		if ( is_admin() ) {
			return;
		}
		$pid = is_singular() ? get_queried_object_id() : 0;
		$doc = $pid ? Renderer::frontend_doc( $pid ) : null;
		if ( $doc ) {
			self::base();
		}
		if ( Settings::lenis_on( $pid, (bool) $doc ) ) {
			self::lenis();
		}
	}

	/**
	 * Base CSS + core JS.
	 */
	public static function base() {
		if ( self::$base_done ) {
			return;
		}
		self::$base_done = true;
		wp_enqueue_style( 'nitro-frontend', self::url( 'css/frontend.css' ), array(), NITRO_VERSION );
		wp_add_inline_style( 'nitro-frontend', self::vars_css() );
		$g = Settings::get( 'fonts' );
		self::fonts( array( $g['heading'] => array(), $g['body'] => array() ) );
		if ( Settings::get( 'performance.load_fa' ) ) {
			wp_enqueue_style( 'nitro-fa', NITRO_URL . 'assets/vendor/fontawesome/css/all.min.css', array(), '6.5.2' );
		}
		$deps = wp_script_is( 'nitro-lenis-init', 'registered' ) || wp_script_is( 'nitro-lenis-init', 'enqueued' ) ? array( 'nitro-lenis-init' ) : array();
		wp_enqueue_script( 'nitro-frontend', self::url( 'js/frontend.js' ), $deps, NITRO_VERSION, true );
		wp_add_inline_script(
			'nitro-frontend',
			'window.NitroCfg=' . wp_json_encode(
				array(
					'assets' => NITRO_URL . 'assets/',
					'gsap'   => apply_filters( 'nitro/gsap/src', self::vendor( 'gsap.min.js' ) ),
					'st'     => apply_filters( 'nitro/scrolltrigger/src', self::vendor( 'ScrollTrigger.min.js' ) ),
					'lottie' => apply_filters( 'nitro/lottie/src', self::vendor( 'lottie.min.js' ) ),
					'rest'   => esc_url_raw( rest_url( 'nitro/v1/' ) ),
				)
			) . ';',
			'before'
		);
	}

	/**
	 * Called by the renderer for the assets a document needs.
	 *
	 * @param array $a modules, libs, fonts.
	 */
	public static function require_assets( array $a ) {
		self::base();
		foreach ( (array) ( $a['modules'] ?? array() ) as $m ) {
			$m = sanitize_key( $m );
			if ( file_exists( NITRO_PATH . 'assets/js/modules/' . $m . '.js' ) ) {
				wp_enqueue_script( 'nitro-mod-' . $m, self::url( 'js/modules/' . $m . '.js' ), array( 'nitro-frontend' ), NITRO_VERSION, true );
			}
		}
		if ( in_array( 'gsap', (array) ( $a['libs'] ?? array() ), true ) ) {
			self::gsap();
		}
		self::fonts( (array) ( $a['fonts'] ?? array() ) );
	}

	/**
	 * Google fonts (can be disabled for GDPR in settings).
	 *
	 * @param array $fam Families.
	 */
	public static function fonts( array $fam ) {
		unset( $fam ); // Remote font stylesheets are intentionally not loaded; fonts come from the theme or the system.
	}

	/**
	 * URL of a bundled third-party file, or '' when it is not shipped.
	 *
	 * @param string $file File name inside assets/vendor.
	 * @return string
	 */
	public static function vendor( $file ) {
		return file_exists( NITRO_PATH . 'assets/vendor/' . $file ) ? NITRO_URL . 'assets/vendor/' . $file : '';
	}

	/**
	 * GSAP + ScrollTrigger (loaded only when a widget needs them).
	 */
	public static function gsap() {
		$g = apply_filters( 'nitro/gsap/src', self::vendor( 'gsap.min.js' ) );
		$s = apply_filters( 'nitro/scrolltrigger/src', self::vendor( 'ScrollTrigger.min.js' ) );
		if ( $g && $s ) {
			wp_enqueue_script( 'nitro-gsap', $g, array(), '3.12.5', true );
			wp_enqueue_script( 'nitro-scrolltrigger', $s, array( 'nitro-gsap' ), '3.12.5', true );
		}
	}

	/**
	 * Lenis: library + init. Uses a site-provided 'lenis' handle if one exists.
	 */
	public static function lenis() {
		if ( wp_script_is( 'nitro-lenis-init', 'enqueued' ) ) {
			return;
		}
		$g   = Settings::get( 'lenis' );
		$src = $g['source'];
		if ( 'auto' === $src && ( wp_script_is( 'lenis', 'registered' ) || wp_script_is( 'lenis', 'enqueued' ) ) ) {
			$lib = 'lenis';
		} else {
			$url = apply_filters( 'nitro/lenis/src', self::vendor( 'lenis.min.js' ) );
			if ( $url ) {
				wp_register_script( 'nitro-lenis', $url, array(), '1.1.20', true );
				$lib = 'nitro-lenis';
			} else {
				$lib = '';
			}
		}
		wp_enqueue_script( 'nitro-lenis-init', self::url( 'js/lenis-init.js' ), $lib ? array( $lib ) : array(), NITRO_VERSION, true );
		$cfg = array(
			'enabled'         => true,
			'duration'        => (float) $g['duration'],
			'lerp'            => 'lerp' === $g['mode'] ? (float) $g['lerp'] : null,
			'wheelMultiplier' => (float) $g['wheel_multiplier'],
			'touchMultiplier' => (float) $g['touch_multiplier'],
			'syncTouch'       => (bool) $g['smooth_touch'],
			'anchors'         => (bool) $g['anchors'],
			'offset'          => (int) $g['anchor_offset'],
			'gsap'            => (bool) $g['gsap_sync'],
		);
		wp_add_inline_script( 'nitro-lenis-init', 'window.NitroLenis=' . wp_json_encode( apply_filters( 'nitro/lenis/config', $cfg ) ) . ';', 'before' );
		wp_register_style( 'nitro-lenis-css', false, array(), NITRO_VERSION );
		wp_enqueue_style( 'nitro-lenis-css' );
		wp_add_inline_style( 'nitro-lenis-css', 'html.lenis,html.lenis body{height:auto}.lenis.lenis-smooth{scroll-behavior:auto!important}.lenis.lenis-smooth [data-lenis-prevent]{overscroll-behavior:contain}.lenis.lenis-stopped{overflow:hidden}.lenis.lenis-smooth iframe{pointer-events:none}html.nitro-native-scroll{scroll-behavior:smooth}@media(prefers-reduced-motion:reduce){html.nitro-native-scroll{scroll-behavior:auto}}' );
	}
}
