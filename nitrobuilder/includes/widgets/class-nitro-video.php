<?php
/**
 * Video widget (YouTube, Vimeo, self-hosted).
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

use Nitro\Icons;

defined( 'ABSPATH' ) || exit;

/**
 * Video.
 */
class Video extends Widget_Base {
	public function name() {
		return 'video';
	}
	public function title() {
		return __( 'Video', 'nitrobuilder' );
	}
	public function icon() {
		return 'video';
	}
	public function category() {
		return 'basic';
	}
	public function js() {
		return 'media:video';
	}
	protected function controls() {
		return array(
			array( 'source', 'select', 'Source', 'youtube', array( 'o' => array( 'youtube' => 'YouTube', 'vimeo' => 'Vimeo', 'self' => 'Self-hosted' ) ) ),
			array( 'url', 'text', 'Video URL / ID', 'https://www.youtube.com/watch?v=dQw4w9WgXcQ', array( 'cond' => array( '!source' => 'self' ) ) ),
			array( 'file', 'media', 'Video File', null, array( 'mt' => 'video', 'cond' => array( 'source' => 'self' ) ) ),
			array( 'poster', 'media', 'Poster / Thumbnail', null ),
			array( 'lightbox', 'switch', 'Open in Lightbox', false ),
			array( 'autoplay', 'switch', 'Autoplay (muted)', false ),
			array( 'loop', 'switch', 'Loop', false ),
			array( 'controls', 'switch', 'Controls', true ),
			array( 'ratio', 'select', 'Aspect Ratio', '16/9', array( 'o' => array( '16/9' => '16:9', '4/3' => '4:3', '1/1' => '1:1', '21/9' => '21:9' ), 'sel' => array( '{{WRAPPER}} .nitro-video' => 'aspect-ratio:{{VALUE}}' ), 'tab' => 'content' ) ),
		);
	}

	/**
	 * Resolve provider embed URL.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	private function embed_url( $s ) {
		$u  = trim( $s['url'] );
		$ap = ! empty( $s['autoplay'] ) ? '1' : '0';
		if ( 'youtube' === $s['source'] ) {
			if ( preg_match( '~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_-]{11})~', $u, $m ) ) {
				$id = $m[1];
			} elseif ( preg_match( '/^[A-Za-z0-9_-]{11}$/', $u ) ) {
				$id = $u;
			} else {
				return '';
			}
			return 'https://www.youtube-nocookie.com/embed/' . $id . '?rel=0&autoplay=' . $ap . ( $ap ? '&mute=1' : '' ) . ( ! empty( $s['loop'] ) ? '&loop=1&playlist=' . $id : '' ) . ( empty( $s['controls'] ) ? '&controls=0' : '' );
		}
		if ( preg_match( '~(\d{6,})~', $u, $m ) ) {
			return 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=' . $ap . ( $ap ? '&muted=1' : '' ) . ( ! empty( $s['loop'] ) ? '&loop=1' : '' ) . ( empty( $s['controls'] ) ? '&controls=0' : '' ) . '&dnt=1';
		}
		return '';
	}

	public function render( array $s, array $ctx ) {
		$poster = ! empty( $s['poster']['url'] ) ? $s['poster']['url'] : '';
		if ( 'self' === $s['source'] ) {
			if ( empty( $s['file']['url'] ) ) {
				return '<div class="nitro-video nitro-placeholder">' . Icons::svg( 'video', 48 ) . '</div>';
			}
			$a = ( ! empty( $s['controls'] ) ? ' controls' : '' ) . ( ! empty( $s['autoplay'] ) ? ' autoplay muted playsinline' : '' ) . ( ! empty( $s['loop'] ) ? ' loop' : '' ) . ( $poster ? ' poster="' . esc_url( $poster ) . '"' : '' );
			return '<div class="nitro-video"><video preload="metadata"' . $a . ' src="' . esc_url( $s['file']['url'] ) . '"></video></div>';
		}
		$src = $this->embed_url( $s );
		if ( ! $src ) {
			return '<div class="nitro-video nitro-placeholder">' . Icons::svg( 'video', 48 ) . '</div>';
		}
		$title = esc_attr__( 'Video player', 'nitrobuilder' );
		if ( ! empty( $s['lightbox'] ) || $poster ) {
			$bg = $poster ? ' style="background-image:url(' . esc_url( $poster ) . ')"' : '';
			return '<div class="nitro-video nitro-video-lazy" data-src="' . esc_url( $src ) . '" data-lightbox="' . ( ! empty( $s['lightbox'] ) ? '1' : '0' ) . '"' . $bg . '><button type="button" class="nitro-play" aria-label="' . esc_attr__( 'Play video', 'nitrobuilder' ) . '">' . Icons::svg( 'play', 28 ) . '</button></div>';
		}
		return '<div class="nitro-video"><iframe src="' . esc_url( $src ) . '" title="' . $title . '" loading="lazy" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen></iframe></div>';
	}
}
