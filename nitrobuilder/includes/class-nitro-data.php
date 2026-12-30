<?php
/**
 * Document tree sanitiser. Every saved setting is validated against its control definition;
 * unknown keys are dropped.
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Data sanitiser.
 */
class Data {

	const MAX_ELEMENTS = 3000;
	const MAX_DEPTH    = 14;

	/** @var int */
	private static $count = 0;

	/**
	 * Sanitise a CSS colour.
	 *
	 * @param mixed $c Colour.
	 * @return string
	 */
	public static function color( $c ) {
		$c = is_string( $c ) ? trim( $c ) : '';
		if ( preg_match( '/^(#[0-9a-f]{3,8}|transparent|currentcolor|[a-z]{3,20}|(rgb|hsl)a?\([0-9\s.,%\/deg-]+\)|var\(--[a-z0-9-]+\))$/i', $c ) ) {
			return $c;
		}
		return '';
	}

	/**
	 * Sanitise a CSS blob (author-supplied custom CSS).
	 *
	 * @param mixed $css CSS.
	 * @return string
	 */
	public static function css( $css ) {
		$css = is_string( $css ) ? wp_strip_all_tags( $css ) : '';
		$css = preg_replace( '/@import[^;]*;?/i', '', $css );
		$css = preg_replace( '/(expression\s*\(|javascript:|behavior\s*:|-moz-binding)/i', '', $css );
		return trim( $css );
	}

	/**
	 * Sanitise a tree of elements.
	 *
	 * @param mixed $els   Raw elements.
	 * @param int   $depth Depth.
	 * @return array
	 */
	public static function tree( $els, $depth = 0 ) {
		if ( 0 === $depth ) {
			self::$count = 0;
		}
		$out = array();
		if ( ! is_array( $els ) || $depth > self::MAX_DEPTH ) {
			return $out;
		}
		foreach ( $els as $el ) {
			if ( self::$count++ > self::MAX_ELEMENTS ) {
				break;
			}
			$clean = self::element( $el, $depth );
			if ( $clean ) {
				$out[] = $clean;
			}
		}
		return $out;
	}

	/**
	 * Sanitise one element.
	 *
	 * @param mixed $el    Element.
	 * @param int   $depth Depth.
	 * @return array|null
	 */
	public static function element( $el, $depth = 0 ) {
		if ( ! is_array( $el ) || empty( $el['type'] ) ) {
			return null;
		}
		$mgr = Plugin::instance()->widgets;
		$id  = isset( $el['id'] ) ? substr( preg_replace( '/[^a-z0-9]/i', '', (string) $el['id'] ), 0, 12 ) : '';
		$id  = $id ? $id : substr( md5( uniqid( '', true ) ), 0, 8 );
		if ( 'container' === $el['type'] ) {
			$w = $mgr->get( 'container' );
			return array(
				'id'       => $id,
				'type'     => 'container',
				'settings' => self::settings( $el['settings'] ?? array(), $w->all_controls() ),
				'children' => self::tree( $el['children'] ?? array(), $depth + 1 ),
			);
		}
		if ( 'widget' === $el['type'] ) {
			$name = sanitize_key( $el['widget'] ?? '' );
			$w    = $mgr->get( $name );
			if ( ! $w ) {
				return null;
			}
			return array(
				'id'       => $id,
				'type'     => 'widget',
				'widget'   => $name,
				'settings' => self::settings( $el['settings'] ?? array(), $w->all_controls() ),
			);
		}
		return null;
	}

	/**
	 * Sanitise a settings map by control definitions.
	 *
	 * @param mixed $settings Raw.
	 * @param array $controls Controls.
	 * @return array
	 */
	public static function settings( $settings, array $controls ) {
		$out = array();
		if ( ! is_array( $settings ) ) {
			return $out;
		}
		foreach ( $controls as $f ) {
			$k = $f['key'];
			if ( 'hidden' === $f['type'] ) {
				continue;
			}
			if ( ! array_key_exists( $k, $settings ) ) {
				continue;
			}
			$v = $settings[ $k ];
			if ( ! empty( $f['responsive'] ) ) {
				if ( ! is_array( $v ) ) {
					continue;
				}
				$map = array();
				foreach ( array( 'desktop', 'tablet', 'mobile' ) as $d ) {
					if ( isset( $v[ $d ] ) && '' !== $v[ $d ] ) {
						$map[ $d ] = self::value( $f, $v[ $d ] );
					}
				}
				if ( $map ) {
					$out[ $k ] = $map;
				}
				continue;
			}
			$out[ $k ] = self::value( $f, $v );
		}
		return $out;
	}

	/**
	 * Sanitise a media object.
	 *
	 * @param mixed $m Media.
	 * @return array
	 */
	public static function media( $m ) {
		$m = is_array( $m ) ? $m : array();
		return array(
			'id'  => (int) ( $m['id'] ?? 0 ),
			'url' => esc_url_raw( $m['url'] ?? '' ),
			'alt' => sanitize_text_field( $m['alt'] ?? '' ),
		);
	}

	/**
	 * Sanitise one value.
	 *
	 * @param array $f Field.
	 * @param mixed $v Value.
	 * @return mixed
	 */
	public static function value( array $f, $v ) {
		$unf = current_user_can( 'unfiltered_html' );
		switch ( $f['type'] ) {
			case 'text':
			case 'icon':
				return is_scalar( $v ) ? sanitize_text_field( (string) $v ) : '';
			case 'textarea':
				return is_scalar( $v ) ? sanitize_textarea_field( (string) $v ) : '';
			case 'wysiwyg':
				return is_scalar( $v ) ? wp_kses_post( (string) $v ) : '';
			case 'code':
				$v = is_scalar( $v ) ? (string) $v : '';
				return ! empty( $f['trusted'] ) ? ( $unf ? $v : wp_kses_post( $v ) ) : $v; // Plain code used only as text/CSS; escaped on output.
			case 'svg':
				return self::svg( $v, $unf );
			case 'url':
				if ( is_string( $v ) ) {
					$v = array( 'url' => $v );
				}
				$v = is_array( $v ) ? $v : array();
				return array(
					'url'      => esc_url_raw( $v['url'] ?? '' ),
					'blank'    => ! empty( $v['blank'] ),
					'nofollow' => ! empty( $v['nofollow'] ),
				);
			case 'media':
				return self::media( $v );
			case 'gallery':
				$r = array();
				foreach ( array_slice( (array) $v, 0, 200 ) as $m ) {
					$r[] = self::media( $m );
				}
				return $r;
			case 'switch':
				return ! empty( $v ) && 'false' !== $v;
			case 'number':
			case 'slider':
				return '' === $v || ! is_numeric( $v ) ? '' : 0 + $v;
			case 'color':
				return self::color( $v );
			case 'select':
			case 'choose':
				if ( ! empty( $f['dyn'] ) || ! isset( $f['options'] ) ) {
					return sanitize_text_field( (string) $v );
				}
				return array_key_exists( (string) $v, $f['options'] ) ? (string) $v : ( $f['default'] ?? '' );
			case 'dims':
				$r = array();
				foreach ( array( 'top', 'right', 'bottom', 'left' ) as $s ) {
					$r[ $s ] = isset( $v[ $s ] ) && is_numeric( $v[ $s ] ) ? 0 + $v[ $s ] : '';
				}
				$r['linked'] = ! empty( $v['linked'] );
				return $r;
			case 'typo':
				$v = is_array( $v ) ? $v : array();
				$r = array(
					'family'    => sanitize_text_field( $v['family'] ?? '' ),
					'weight'    => preg_replace( '/[^0-9a-z]/', '', strtolower( (string) ( $v['weight'] ?? '' ) ) ),
					'transform' => in_array( $v['transform'] ?? '', array( 'uppercase', 'lowercase', 'capitalize', 'none' ), true ) ? $v['transform'] : '',
					'style'     => in_array( $v['style'] ?? '', array( 'italic', 'normal' ), true ) ? $v['style'] : '',
				);
				foreach ( array( 'size', 'lh', 'ls' ) as $k ) {
					$m = array();
					foreach ( array( 'desktop', 'tablet', 'mobile' ) as $d ) {
						if ( isset( $v[ $k ][ $d ] ) && is_numeric( $v[ $k ][ $d ] ) ) {
							$m[ $d ] = 0 + $v[ $k ][ $d ];
						}
					}
					$r[ $k ] = $m;
				}
				return $r;
			case 'background':
				$v = is_array( $v ) ? $v : array();
				return array(
					'type'            => in_array( $v['type'] ?? '', array( '', 'color', 'gradient', 'image', 'animated' ), true ) ? $v['type'] : '',
					'color'           => self::color( $v['color'] ?? '' ),
					'color2'          => self::color( $v['color2'] ?? '' ),
					'color3'          => self::color( $v['color3'] ?? '' ),
					'angle'           => (int) ( $v['angle'] ?? 135 ),
					'image'           => self::media( $v['image'] ?? array() ),
					'size'            => in_array( $v['size'] ?? '', array( 'cover', 'contain', 'auto' ), true ) ? $v['size'] : 'cover',
					'position'        => preg_replace( '/[^a-z% 0-9-]/', '', strtolower( (string) ( $v['position'] ?? 'center center' ) ) ),
					'fixed'           => ! empty( $v['fixed'] ),
					'overlay'         => self::color( $v['overlay'] ?? '' ),
					'overlay_opacity' => max( 0, min( 1, (float) ( $v['overlay_opacity'] ?? 0.5 ) ) ),
				);
			case 'repeater':
				$r = array();
				foreach ( array_slice( is_array( $v ) ? $v : array(), 0, 200 ) as $item ) {
					$r[] = self::settings( $item, $f['fields'] ?? array() );
				}
				return $r;
		}
		return '';
	}

	/**
	 * Allow-listed SVG markup.
	 *
	 * @param mixed $v   Raw svg.
	 * @param bool  $unf Whether the user has unfiltered_html.
	 * @return string
	 */
	public static function svg( $v, $unf = false ) {
		$v = is_string( $v ) ? $v : '';
		if ( $unf ) {
			return preg_replace( '/<script.*?<\/script>/is', '', $v );
		}
		$a   = array( 'class' => true, 'id' => true, 'fill' => true, 'stroke' => true, 'stroke-width' => true, 'd' => true, 'transform' => true, 'viewbox' => true, 'xmlns' => true, 'width' => true, 'height' => true, 'points' => true, 'cx' => true, 'cy' => true, 'r' => true, 'x' => true, 'y' => true, 'rx' => true, 'ry' => true, 'x1' => true, 'x2' => true, 'y1' => true, 'y2' => true, 'opacity' => true, 'stroke-linecap' => true, 'stroke-linejoin' => true, 'offset' => true, 'stop-color' => true, 'gradientunits' => true );
		$tag = array();
		foreach ( array( 'svg', 'g', 'path', 'circle', 'rect', 'line', 'polyline', 'polygon', 'ellipse', 'defs', 'lineargradient', 'stop', 'title' ) as $t ) {
			$tag[ $t ] = $a;
		}
		return wp_kses( $v, $tag );
	}
}
