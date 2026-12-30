<?php
/**
 * Per-element CSS generator. Desktop-first values with tablet/mobile overrides.
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Style engine.
 */
class Style {

	const TABLET = 1024;
	const MOBILE = 767;

	/** @var array Google font families used. */
	public static $fonts = array();

	/**
	 * Build CSS for one element.
	 *
	 * @param array  $s        Settings.
	 * @param array  $controls Controls (all).
	 * @param string $wrap     Wrapper selector.
	 * @param array  $extra    Extra css per device.
	 * @return string
	 */
	public static function build( array $s, array $controls, $wrap, array $extra = array() ) {
		$b = array( 'desktop' => '', 'tablet' => '', 'mobile' => '' );
		foreach ( $controls as $f ) {
			if ( empty( $f['selectors'] ) || ! isset( $s[ $f['key'] ] ) || '' === $s[ $f['key'] ] || array() === $s[ $f['key'] ] ) {
				continue;
			}
			$raw = $s[ $f['key'] ];
			if ( 'typo' === $f['type'] ) {
				self::typo( $raw, $f, $wrap, $b );
				continue;
			}
			if ( 'background' === $f['type'] ) {
				self::background( $raw, $f, $wrap, $b );
				continue;
			}
			$vals = ! empty( $f['responsive'] ) && is_array( $raw ) ? $raw : array( 'desktop' => $raw );
			foreach ( $vals as $dev => $v ) {
				if ( ! isset( $b[ $dev ] ) ) {
					continue;
				}
				$val = self::fmt( $f, $v );
				if ( null === $val ) {
					continue;
				}
				foreach ( $f['selectors'] as $sel => $tpl ) {
					$b[ $dev ] .= self::sel( $sel, $wrap ) . '{' . str_replace( '{{VALUE}}', $val, $tpl ) . '}';
				}
			}
		}
		foreach ( $extra as $dev => $css ) {
			if ( isset( $b[ $dev ] ) ) {
				$b[ $dev ] .= $css;
			}
		}
		if ( ! empty( $s['_custom_css'] ) ) {
			$b['desktop'] .= str_replace( 'selector', $wrap, Data::css( $s['_custom_css'] ) );
		}
		$out = $b['desktop'];
		if ( $b['tablet'] ) {
			$out .= '@media(max-width:' . self::TABLET . 'px){' . $b['tablet'] . '}';
		}
		if ( $b['mobile'] ) {
			$out .= '@media(max-width:' . self::MOBILE . 'px){' . $b['mobile'] . '}';
		}
		return $out;
	}

	/**
	 * Expand selector list.
	 *
	 * @param string $sel  Selector(s) containing {{WRAPPER}}.
	 * @param string $wrap Wrapper.
	 * @return string
	 */
	private static function sel( $sel, $wrap ) {
		return str_replace( '{{WRAPPER}}', $wrap, $sel );
	}

	/**
	 * Format a control value for CSS. Returns null to skip.
	 *
	 * @param array $f Field.
	 * @param mixed $v Value.
	 * @return string|null
	 */
	private static function fmt( array $f, $v ) {
		$unit = isset( $f['unit'] ) ? $f['unit'] : 'px';
		switch ( $f['type'] ) {
			case 'dims':
				if ( ! is_array( $v ) ) {
					return null;
				}
				$p = array();
				foreach ( array( 'top', 'right', 'bottom', 'left' ) as $k ) {
					$p[] = ( isset( $v[ $k ] ) && is_numeric( $v[ $k ] ) ? 0 + $v[ $k ] : 0 ) . $unit;
				}
				if ( ! array_filter( array( $v['top'] ?? '', $v['right'] ?? '', $v['bottom'] ?? '', $v['left'] ?? '' ), 'is_numeric' ) ) {
					return null;
				}
				return implode( ' ', $p );
			case 'slider':
			case 'number':
				return is_numeric( $v ) ? ( 0 + $v ) . $unit : null;
			case 'media':
				return ! empty( $v['url'] ) ? 'url("' . esc_url_raw( $v['url'] ) . '")' : null;
			case 'color':
				$c = Data::color( $v );
				return $c ? $c : null;
			default:
				if ( ! is_scalar( $v ) || '' === $v ) {
					return null;
				}
				if ( ! empty( $f['map'] ) ) {
					return isset( $f['map'][ $v ] ) ? $f['map'][ $v ] : null;
				}
				return preg_replace( '/[^a-zA-Z0-9#%.,\-_ \/()]/', '', (string) $v );
		}
	}

	/**
	 * Typography group.
	 */
	private static function typo( $v, $f, $wrap, array &$b ) {
		foreach ( array( 'desktop', 'tablet', 'mobile' ) as $d ) {
			$c = '';
			if ( 'desktop' === $d ) {
				if ( ! empty( $v['family'] ) ) {
					$fam = preg_replace( '/[^a-zA-Z0-9 \-]/', '', $v['family'] );
					$c  .= 'font-family:"' . $fam . '",system-ui,sans-serif;';
					self::$fonts[ $fam ] = ( self::$fonts[ $fam ] ?? array() );
					if ( ! empty( $v['weight'] ) ) {
						self::$fonts[ $fam ][] = $v['weight'];
					}
				}
				foreach ( array( 'weight' => 'font-weight', 'transform' => 'text-transform', 'style' => 'font-style' ) as $k => $p ) {
					if ( ! empty( $v[ $k ] ) ) {
						$c .= $p . ':' . $v[ $k ] . ';';
					}
				}
			}
			if ( isset( $v['size'][ $d ] ) ) {
				$c .= 'font-size:' . (float) $v['size'][ $d ] . 'px;';
			}
			if ( isset( $v['lh'][ $d ] ) ) {
				$c .= 'line-height:' . (float) $v['lh'][ $d ] . ';';
			}
			if ( isset( $v['ls'][ $d ] ) ) {
				$c .= 'letter-spacing:' . (float) $v['ls'][ $d ] . 'px;';
			}
			if ( $c ) {
				foreach ( array_keys( $f['selectors'] ) as $sel ) {
					$b[ $d ] .= self::sel( $sel, $wrap ) . '{' . $c . '}';
				}
			}
		}
	}

	/**
	 * Background group.
	 */
	private static function background( $v, $f, $wrap, array &$b ) {
		$c = '';
		switch ( $v['type'] ?? '' ) {
			case 'color':
				$c = $v['color'] ? 'background-color:' . $v['color'] . ';' : '';
				break;
			case 'gradient':
				$c = ( $v['color'] && $v['color2'] ) ? 'background-image:linear-gradient(' . (int) $v['angle'] . 'deg,' . $v['color'] . ',' . $v['color2'] . ');' : '';
				break;
			case 'animated':
				$c3 = $v['color3'] ? $v['color3'] : $v['color'];
				$c  = ( $v['color'] && $v['color2'] ) ? 'background-image:linear-gradient(' . (int) $v['angle'] . 'deg,' . $v['color'] . ',' . $v['color2'] . ',' . $c3 . ',' . $v['color'] . ');background-size:300% 300%;animation:nitro-grad 14s ease infinite;' : '';
				break;
			case 'image':
				if ( ! empty( $v['image']['url'] ) ) {
					$c = 'background-image:url("' . esc_url_raw( $v['image']['url'] ) . '");background-size:' . $v['size'] . ';background-position:' . $v['position'] . ';background-repeat:no-repeat;' . ( $v['fixed'] ? 'background-attachment:fixed;' : '' );
				}
				break;
		}
		foreach ( array_keys( $f['selectors'] ) as $sel ) {
			$s = self::sel( $sel, $wrap );
			if ( $c ) {
				$b['desktop'] .= $s . '{' . $c . '}';
			}
			if ( ! empty( $v['overlay'] ) ) {
				$b['desktop'] .= $s . '::before{content:"";position:absolute;inset:0;background:' . $v['overlay'] . ';opacity:' . (float) $v['overlay_opacity'] . ';pointer-events:none;z-index:0;border-radius:inherit}' . $s . '>*{position:relative;z-index:1}';
			}
		}
	}

	/**
	 * Google Fonts URL for collected families.
	 *
	 * @param array $families name => weights[].
	 * @return string
	 */
	public static function fonts_url( array $families ) {
		$system = array( 'system-ui', 'Arial', 'Helvetica', 'Georgia', 'Times New Roman', 'Courier New', 'Verdana', 'Tahoma' );
		$parts  = array();
		foreach ( $families as $name => $weights ) {
			if ( ! $name || in_array( $name, $system, true ) ) {
				continue;
			}
			$w       = array_unique( array_merge( array( '400', '600', '700' ), array_filter( array_map( 'intval', (array) $weights ) ) ) );
			$w       = array_filter( $w );
			sort( $w );
			$parts[] = 'family=' . str_replace( ' ', '+', $name ) . ':wght@' . implode( ';', $w );
		}
		return $parts ? 'https://fonts.googleapis.com/css2?' . implode( '&', $parts ) . '&display=swap' : '';
	}
}
