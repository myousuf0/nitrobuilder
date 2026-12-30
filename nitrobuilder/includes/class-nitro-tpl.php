<?php
/**
 * Tiny escaping template engine for declarative widgets.
 *
 * {key} esc_html | {key:raw} kses | {key:attr} | {key:url} | {key:img} | {key:imgurl} | {key:icon}
 * {key:href} link attrs | {key:int} | {key:br} | {key:html} trusted (sanitised at save)
 * {#items}..{/items} loop ({@i} index, {@n} count) | {?key}..{/?key} conditional.
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Template engine.
 */
class Tpl {

	/**
	 * Render.
	 *
	 * @param string $tpl Template.
	 * @param array  $ctx Values.
	 * @return string
	 */
	public static function render( $tpl, array $ctx ) {
		$tpl = preg_replace_callback(
			'/\{#(\w+)\}(.*?)\{\/\1\}/s',
			function ( $m ) use ( $ctx ) {
				$items = isset( $ctx[ $m[1] ] ) && is_array( $ctx[ $m[1] ] ) ? array_values( $ctx[ $m[1] ] ) : array();
				$out   = '';
				foreach ( $items as $i => $it ) {
					$c          = is_array( $it ) ? $it + $ctx : $ctx;
					$c['@i']    = $i + 1;
					$c['@n']    = count( $items );
					$c['@first'] = 0 === $i;
					$c['@item'] = $it;
					$out       .= self::render( $m[2], $c );
				}
				return $out;
			},
			$tpl
		);
		$tpl = preg_replace_callback(
			'/\{\?(!?)(@?\w+)\}(.*?)\{\/\?\1\2\}/s',
			function ( $m ) use ( $ctx ) {
				$has = self::truthy( $ctx[ $m[2] ] ?? null );
				return ( '!' === $m[1] ? ! $has : $has ) ? self::render( $m[3], $ctx ) : '';
			},
			$tpl
		);
		return preg_replace_callback(
			'/\{(@?\w+)(?::(\w+))?\}/',
			function ( $m ) use ( $ctx ) {
				if ( '@ico' === $m[1] ) {
					return Icons::svg( $m[2] ?? '' );
				}
				return self::value( $ctx[ $m[1] ] ?? null, $m[2] ?? '' );
			},
			$tpl
		);
	}

	/**
	 * Truthiness incl. media/url objects.
	 *
	 * @param mixed $v Value.
	 * @return bool
	 */
	public static function truthy( $v ) {
		if ( is_array( $v ) ) {
			return isset( $v['url'] ) ? '' !== $v['url'] : ! empty( $v );
		}
		return '' !== (string) $v && false !== $v && null !== $v && '0' !== (string) $v;
	}

	/**
	 * Format a value.
	 *
	 * @param mixed  $v   Value.
	 * @param string $mod Modifier.
	 * @return string
	 */
	public static function value( $v, $mod ) {
		$url = is_array( $v ) ? ( $v['url'] ?? '' ) : (string) $v;
		switch ( $mod ) {
			case 'raw':
				return wp_kses_post( (string) $v );
			case 'html':
				return is_scalar( $v ) ? (string) $v : '';
			case 'attr':
				return esc_attr( is_scalar( $v ) ? (string) $v : '' );
			case 'url':
				return esc_url( $url );
			case 'imgurl':
				return esc_url( $url );
			case 'int':
				return (string) (int) ( is_scalar( $v ) ? $v : 0 );
			case 'br':
				return nl2br( esc_html( is_scalar( $v ) ? (string) $v : '' ) );
			case 'icon':
				return Icons::svg( is_scalar( $v ) ? (string) $v : '' );
			case 'href':
				if ( ! $url ) {
					return '';
				}
				$a = ' href="' . esc_url( $url ) . '"';
				if ( is_array( $v ) && ! empty( $v['blank'] ) ) {
					$a .= ' target="_blank"';
				}
				$rel = array();
				if ( is_array( $v ) && ! empty( $v['blank'] ) ) {
					$rel[] = 'noopener';
				}
				if ( is_array( $v ) && ! empty( $v['nofollow'] ) ) {
					$rel[] = 'nofollow';
				}
				return $a . ( $rel ? ' rel="' . esc_attr( implode( ' ', $rel ) ) . '"' : '' );
			case 'img':
				if ( ! $url ) {
					return '';
				}
				return self::img( is_array( $v ) ? $v : array( 'url' => $url ) );
			default:
				return esc_html( is_scalar( $v ) ? (string) $v : '' );
		}
	}

	/**
	 * Lazy <img> from a media object.
	 *
	 * @param array  $m    Media.
	 * @param string $size WP size.
	 * @param string $cls  Class.
	 * @return string
	 */
	public static function img( array $m, $size = 'large', $cls = '' ) {
		if ( empty( $m['url'] ) ) {
			return '';
		}
		$lazy = Settings::get( 'performance.lazy_images', true ) && ! Renderer::$editing;
		if ( ! empty( $m['id'] ) && function_exists( 'wp_get_attachment_image' ) && get_post( $m['id'] ) ) {
			$attr = array( 'class' => $cls );
			if ( ! $lazy ) {
				$attr['loading'] = 'eager';
			}
			if ( ! empty( $m['alt'] ) ) {
				$attr['alt'] = $m['alt'];
			}
			$h = wp_get_attachment_image( (int) $m['id'], $size, false, $attr );
			if ( $h ) {
				return $h;
			}
		}
		return '<img class="' . esc_attr( $cls ) . '" src="' . esc_url( $m['url'] ) . '" alt="' . esc_attr( $m['alt'] ?? '' ) . '"' . ( $lazy ? ' loading="lazy" decoding="async"' : '' ) . '>';
	}
}
