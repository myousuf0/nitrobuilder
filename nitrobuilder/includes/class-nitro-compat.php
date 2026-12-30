<?php
/**
 * Third-party plugin detection and compatibility shims.
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Compatibility layer.
 */
class Compat {

	/**
	 * Hook shims.
	 */
	public static function init() {
		// Multilingual: copy the builder document when a translation is created.
		add_filter( 'pll_copy_post_metas', array( __CLASS__, 'meta_keys' ) );
		add_filter( 'wpml_copy_custom_fields', array( __CLASS__, 'meta_keys' ) ); // Fallback; wpml-config.xml is authoritative.

		// Caching / optimisation plugins: never delay or combine the smooth-scroll + builder runtime.
		$handles = array( 'nitro-lenis', 'nitro-lenis-init', 'nitro-frontend' );
		add_filter(
			'rocket_exclude_defer_js',
			function ( $e ) {
				return array_merge( (array) $e, array( 'nitrobuilder/assets/js' ) );
			}
		);
		add_filter(
			'rocket_delay_js_exclusions',
			function ( $e ) {
				return array_merge( (array) $e, array( 'nitrobuilder/assets/js', 'NitroLenis', 'NitroCfg' ) );
			}
		);
		add_filter(
			'litespeed_optimize_js_excludes',
			function ( $e ) {
				return array_merge( (array) $e, array( 'nitrobuilder/assets/js' ) );
			}
		);
		add_filter(
			'autoptimize_filter_js_exclude',
			function ( $e ) {
				return is_string( $e ) ? $e . ',nitrobuilder/assets/js,NitroLenis' : $e;
			}
		);
		add_filter(
			'script_loader_tag',
			function ( $tag, $handle ) use ( $handles ) {
				if ( in_array( $handle, $handles, true ) || 0 === strpos( $handle, 'nitro-mod-' ) ) {
					$tag = str_replace( '<script ', '<script data-no-optimize="1" data-no-minify="1" data-cfasync="false" ', $tag );
				}
				return $tag;
			},
			10,
			2
		);

		// Do not cache the editor.
		add_action(
			'nitro/editor/boot',
			function () {
				if ( ! defined( 'DONOTCACHEPAGE' ) ) {
					define( 'DONOTCACHEPAGE', true );
				}
				nocache_headers();
			}
		);
	}

	/**
	 * Meta keys to copy on translation.
	 *
	 * @param array $keys Keys.
	 * @return array
	 */
	public static function meta_keys( $keys ) {
		return array_merge( (array) $keys, array( '_nitro_data', '_nitro_css', '_nitro_assets', '_nitro_data_draft' ) );
	}

	/**
	 * Known integrations: slug => [label, detector].
	 *
	 * @return array
	 */
	public static function map() {
		return array(
			'woocommerce'   => array( 'WooCommerce', function () { return class_exists( 'WooCommerce' ); } ),
			'cf7'           => array( 'Contact Form 7', function () { return defined( 'WPCF7_VERSION' ); } ),
			'gravity'       => array( 'Gravity Forms', function () { return class_exists( 'GFForms' ); } ),
			'wpforms'       => array( 'WPForms', function () { return function_exists( 'wpforms' ); } ),
			'ninja'         => array( 'Ninja Forms', function () { return class_exists( 'Ninja_Forms' ); } ),
			'fluent'        => array( 'Fluent Forms', function () { return defined( 'FLUENTFORM' ); } ),
			'formidable'    => array( 'Formidable Forms', function () { return class_exists( 'FrmAppHelper' ); } ),
			'mailchimp'     => array( 'Mailchimp for WP', function () { return defined( 'MC4WP_VERSION' ); } ),
			'revslider'     => array( 'Slider Revolution', function () { return class_exists( 'RevSliderFront' ) || defined( 'RS_REVISION' ); } ),
			'layerslider'   => array( 'LayerSlider', function () { return defined( 'LS_PLUGIN_VERSION' ); } ),
			'smartslider'   => array( 'Smart Slider 3', function () { return class_exists( 'N2Loader' ) || shortcode_exists( 'smartslider3' ); } ),
			'essgrid'       => array( 'Essential Grid', function () { return class_exists( 'Essential_Grid' ) || shortcode_exists( 'ess_grid' ); } ),
			'envira'        => array( 'Envira Gallery', function () { return shortcode_exists( 'envira-gallery' ); } ),
			'modula'        => array( 'Modula', function () { return shortcode_exists( 'modula' ); } ),
			'nextgen'       => array( 'NextGEN (Imagely)', function () { return class_exists( 'C_NextGEN_Bootstrap' ) || shortcode_exists( 'ngg' ); } ),
			'instagram'     => array( 'Smash Balloon Instagram Feed', function () { return shortcode_exists( 'instagram-feed' ); } ),
			'socialfeed'    => array( 'Smash Balloon Social Feeds', function () { return shortcode_exists( 'custom-facebook-feed' ) || shortcode_exists( 'instagram-feed' ) || shortcode_exists( 'custom-twitter-feeds' ); } ),
			'acf'           => array( 'Advanced Custom Fields', function () { return class_exists( 'ACF' ) || function_exists( 'get_field' ); } ),
			'elementor'     => array( 'Elementor', function () { return defined( 'ELEMENTOR_VERSION' ); } ),
			'wpml'          => array( 'WPML', function () { return defined( 'ICL_SITEPRESS_VERSION' ); } ),
			'polylang'      => array( 'Polylang', function () { return defined( 'POLYLANG_VERSION' ); } ),
			'yoast'         => array( 'Yoast SEO', function () { return defined( 'WPSEO_VERSION' ); } ),
			'rankmath'      => array( 'Rank Math', function () { return class_exists( 'RankMath' ); } ),
			'aioseo'        => array( 'All in One SEO', function () { return function_exists( 'aioseo' ); } ),
		);
	}

	/**
	 * Is an integration active?
	 *
	 * @param string $slug Slug from map().
	 * @return bool
	 */
	public static function is_active( $slug ) {
		$map = self::map();
		if ( ! isset( $map[ $slug ] ) ) {
			return (bool) apply_filters( 'nitro/compat/is_active', false, $slug );
		}
		return (bool) apply_filters( 'nitro/compat/is_active', (bool) call_user_func( $map[ $slug ][1] ), $slug );
	}

	/**
	 * Label of an integration.
	 *
	 * @param string $slug Slug.
	 * @return string
	 */
	public static function label( $slug ) {
		$map = self::map();
		return isset( $map[ $slug ] ) ? $map[ $slug ][0] : $slug;
	}

	/**
	 * Live option lists for select controls with 'dyn'. Editor-only (never on the frontend).
	 *
	 * @param string $source Source key.
	 * @return array value => label.
	 */
	public static function dynamic_options( $source ) {
		$out = array( '' => __( '— Select —', 'nitrobuilder' ) );
		$cpt = function ( $type ) {
			$r = array();
			foreach ( get_posts( array( 'post_type' => $type, 'numberposts' => 100, 'post_status' => 'publish,private,draft' ) ) as $p ) {
				$r[ (string) $p->ID ] = $p->post_title . ' (#' . $p->ID . ')';
			}
			return $r;
		};
		switch ( $source ) {
			case 'cf7':
				$out += $cpt( 'wpcf7_contact_form' );
				break;
			case 'wpforms':
				$out += $cpt( 'wpforms' );
				break;
			case 'mc4wp':
				$out += $cpt( 'mc4wp-form' );
				break;
			case 'gravity':
				if ( class_exists( 'GFAPI' ) ) {
					foreach ( (array) \GFAPI::get_forms() as $f ) {
						$out[ (string) $f['id'] ] = $f['title'];
					}
				}
				break;
			case 'templates':
				$out += $cpt( Templates::CPT );
				break;
			case 'menus':
				foreach ( wp_get_nav_menus() as $m ) {
					$out[ (string) $m->term_id ] = $m->name;
				}
				break;
			case 'sidebars':
				global $wp_registered_sidebars;
				foreach ( (array) $wp_registered_sidebars as $id => $sb ) {
					$out[ $id ] = $sb['name'];
				}
				break;
			case 'post_types':
				$out = array();
				foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $k => $o ) {
					$out[ $k ] = $o->labels->singular_name;
				}
				break;
			case 'wp_widgets':
				global $wp_widget_factory;
				$out = array();
				foreach ( (array) ( $wp_widget_factory->widgets ?? array() ) as $class => $w ) {
					$out[ $class ] = $w->name;
				}
				break;
		}
		return apply_filters( 'nitro/dynamic_options', $out, $source );
	}
}
