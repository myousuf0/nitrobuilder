<?php
/**
 * Global + per-page settings.
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Settings store.
 */
class Settings {

	const OPT = 'nitro_settings';

	/**
	 * Defaults.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'lenis'         => array(
				'enabled'          => true,
				'scope'            => 'all', // all|builder.
				'source'           => 'auto', // auto|local|cdn.
				'mode'             => 'duration', // duration|lerp.
				'duration'         => 1.2,
				'lerp'             => 0.1,
				'wheel_multiplier' => 1,
				'touch_multiplier' => 1,
				'smooth_touch'     => false,
				'anchors'          => true,
				'anchor_offset'    => 0,
				'gsap_sync'        => true,
			),
			'performance'   => array(
				'google_fonts' => true,
				'lazy_images'  => true,
				'load_fa'      => false,
			),
			'colors'        => array(
				array( 'id' => 'primary', 'name' => 'Primary', 'color' => '#6c5ce7' ),
				array( 'id' => 'secondary', 'name' => 'Secondary', 'color' => '#0f172a' ),
				array( 'id' => 'accent', 'name' => 'Accent', 'color' => '#00c2ff' ),
				array( 'id' => 'text', 'name' => 'Text', 'color' => '#334155' ),
				array( 'id' => 'light', 'name' => 'Light', 'color' => '#f8fafc' ),
			),
			'fonts'         => array(
				'heading' => 'Inter',
				'body'    => 'Inter',
			),
			'post_types'    => array( 'page', 'post' ),
			'content_width' => 1200,
			'theme'         => array(
				'mode'      => 'auto',  // auto | hooks (replace via get_header/get_footer + block parts) | inject (CSS-hide theme header/footer and print ours).
				'selectors' => '',      // Extra CSS selectors of theme header/footer elements to hide (one per line).
			),
		);
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		$saved = get_option( self::OPT, array() );
		$saved = is_array( $saved ) ? $saved : array();
		$out   = self::defaults();
		foreach ( $saved as $k => $v ) {
			if ( isset( $out[ $k ] ) && is_array( $out[ $k ] ) && is_array( $v ) && ! in_array( $k, array( 'colors', 'post_types' ), true ) ) {
				$out[ $k ] = array_merge( $out[ $k ], $v );
			} else {
				$out[ $k ] = $v;
			}
		}
		return apply_filters( 'nitro/settings', $out );
	}

	/**
	 * Dotted getter.
	 *
	 * @param string $path    e.g. lenis.enabled.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	public static function get( $path, $default = null ) {
		$cur = self::all();
		foreach ( explode( '.', $path ) as $p ) {
			if ( ! is_array( $cur ) || ! array_key_exists( $p, $cur ) ) {
				return $default;
			}
			$cur = $cur[ $p ];
		}
		return $cur;
	}

	/**
	 * Sanitize global settings from any source.
	 *
	 * @param array $in Raw.
	 * @return array
	 */
	public static function sanitize( $in ) {
		$d   = self::defaults();
		$in  = is_array( $in ) ? $in : array();
		$l   = isset( $in['lenis'] ) && is_array( $in['lenis'] ) ? $in['lenis'] : array();
		$p   = isset( $in['performance'] ) && is_array( $in['performance'] ) ? $in['performance'] : array();
		$out = $d;

		$out['lenis'] = array(
			'enabled'          => ! empty( $l['enabled'] ),
			'scope'            => isset( $l['scope'] ) && 'builder' === $l['scope'] ? 'builder' : 'all',
			'source'           => isset( $l['source'] ) && in_array( $l['source'], array( 'auto', 'local', 'cdn' ), true ) ? $l['source'] : 'auto',
			'mode'             => isset( $l['mode'] ) && 'lerp' === $l['mode'] ? 'lerp' : 'duration',
			'duration'         => max( 0.1, min( 5, (float) ( $l['duration'] ?? 1.2 ) ) ),
			'lerp'             => max( 0.01, min( 1, (float) ( $l['lerp'] ?? 0.1 ) ) ),
			'wheel_multiplier' => max( 0.1, min( 5, (float) ( $l['wheel_multiplier'] ?? 1 ) ) ),
			'touch_multiplier' => max( 0.1, min( 5, (float) ( $l['touch_multiplier'] ?? 1 ) ) ),
			'smooth_touch'     => ! empty( $l['smooth_touch'] ),
			'anchors'          => ! empty( $l['anchors'] ),
			'anchor_offset'    => (int) ( $l['anchor_offset'] ?? 0 ),
			'gsap_sync'        => ! empty( $l['gsap_sync'] ),
		);
		$out['performance'] = array(
			'google_fonts' => ! empty( $p['google_fonts'] ),
			'lazy_images'  => ! empty( $p['lazy_images'] ),
			'load_fa'      => ! empty( $p['load_fa'] ),
		);

		$colors = array();
		if ( ! empty( $in['colors'] ) && is_array( $in['colors'] ) ) {
			foreach ( array_slice( $in['colors'], 0, 24 ) as $c ) {
				$id    = isset( $c['id'] ) ? sanitize_key( $c['id'] ) : '';
				$color = isset( $c['color'] ) ? Data::color( $c['color'] ) : '';
				if ( $id && $color ) {
					$colors[] = array(
						'id'    => $id,
						'name'  => sanitize_text_field( $c['name'] ?? $id ),
						'color' => $color,
					);
				}
			}
		}
		$out['colors'] = $colors ? $colors : $d['colors'];

		$out['fonts'] = array(
			'heading' => sanitize_text_field( $in['fonts']['heading'] ?? $d['fonts']['heading'] ),
			'body'    => sanitize_text_field( $in['fonts']['body'] ?? $d['fonts']['body'] ),
		);

		$pts = array();
		foreach ( (array) ( $in['post_types'] ?? $d['post_types'] ) as $pt ) {
			$pt = sanitize_key( $pt );
			if ( post_type_exists( $pt ) ) {
				$pts[] = $pt;
			}
		}
		$out['post_types']    = $pts ? $pts : $d['post_types'];
		$out['content_width'] = max( 600, min( 2400, (int) ( $in['content_width'] ?? 1200 ) ) );
		$cur_theme            = self::all()['theme'];
		$t                    = isset( $in['theme'] ) && is_array( $in['theme'] ) ? $in['theme'] : $cur_theme;
		$out['theme']         = array(
			'mode'      => isset( $t['mode'] ) && in_array( $t['mode'], array( 'auto', 'hooks', 'inject' ), true ) ? $t['mode'] : 'auto',
			'selectors' => self::selectors( $t['selectors'] ?? '' ),
		);
		return $out;
	}

	/**
	 * Default per-page settings.
	 *
	 * @return array
	 */
	public static function page_defaults() {
		return array(
			'lenis'       => 'default', // default|on|off.
			'hide_title'  => true,
			'layout'      => 'default', // default (theme template) | full (theme header/footer, edge-to-edge) | canvas (blank page; only Nitro header/footer).
			'bg_color'    => '',
			'custom_css'  => '',
			'hdr_sticky'  => false, // Header templates only.
			'hdr_overlay' => false,
			'hdr_hide'    => false,
		);
	}

	/**
	 * Clean a list of CSS selectors (one per line) used to hide theme parts.
	 *
	 * @param string $raw Raw text.
	 * @return string
	 */
	public static function selectors( $raw ) {
		$out = array();
		foreach ( preg_split( '/[\r\n]+/', (string) $raw ) as $l ) {
			$l = trim( $l );
			if ( '' !== $l && strlen( $l ) < 120 && preg_match( '/^[#.\w\s>\[\]=\-"\':*,~+^$|()]+$/', $l ) && false === strpos( $l, '{' ) ) {
				$out[] = $l;
			}
		}
		return implode( "\n", array_slice( $out, 0, 30 ) );
	}

	/**
	 * Sanitize per-page settings.
	 *
	 * @param mixed $in Raw.
	 * @return array
	 */
	public static function sanitize_page( $in ) {
		$in = is_array( $in ) ? $in : array();
		$d  = self::page_defaults();
		return array(
			'lenis'       => isset( $in['lenis'] ) && in_array( $in['lenis'], array( 'default', 'on', 'off' ), true ) ? $in['lenis'] : $d['lenis'],
			'hide_title'  => ! empty( $in['hide_title'] ),
			'layout'      => isset( $in['layout'] ) && in_array( $in['layout'], array( 'default', 'full', 'canvas' ), true ) ? $in['layout'] : 'default',
			'bg_color'    => Data::color( $in['bg_color'] ?? '' ),
			'custom_css'  => Data::css( $in['custom_css'] ?? '' ),
			'hdr_sticky'  => ! empty( $in['hdr_sticky'] ),
			'hdr_overlay' => ! empty( $in['hdr_overlay'] ),
			'hdr_hide'    => ! empty( $in['hdr_hide'] ),
		);
	}

	/**
	 * Is Lenis wanted for this request/post?
	 *
	 * @param int  $post_id    Post id (0 = none).
	 * @param bool $is_builder Whether the page is built with Nitro.
	 * @return bool
	 */
	public static function lenis_on( $post_id, $is_builder ) {
		$g    = self::get( 'lenis' );
		$page = $post_id ? Renderer::page_settings( $post_id ) : self::page_defaults();
		if ( 'off' === $page['lenis'] ) {
			return (bool) apply_filters( 'nitro/lenis/enabled', false, $post_id );
		}
		if ( 'on' === $page['lenis'] ) {
			return (bool) apply_filters( 'nitro/lenis/enabled', true, $post_id );
		}
		$on = ! empty( $g['enabled'] ) && ( 'all' === $g['scope'] || $is_builder );
		return (bool) apply_filters( 'nitro/lenis/enabled', $on, $post_id );
	}
}
