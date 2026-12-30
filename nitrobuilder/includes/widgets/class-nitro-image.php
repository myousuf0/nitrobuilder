<?php
/**
 * Image widget.
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

use Nitro\Tpl;

defined( 'ABSPATH' ) || exit;

/**
 * Image.
 */
class Image extends Widget_Base {
	public function name() {
		return 'image';
	}
	public function title() {
		return __( 'Image', 'nitrobuilder' );
	}
	public function icon() {
		return 'image';
	}
	public function keywords() {
		return 'picture photo';
	}
	protected function controls() {
		$S = '{{WRAPPER}} .nitro-image';
		return array(
			array( 'image', 'media', 'Image', null ),
			array( 'link', 'url', 'Link', null ),
			array( 'lightbox', 'switch', 'Open in Lightbox', false ),
			array( 'caption', 'text', 'Caption', '' ),
			array( 'hover', 'select', 'Hover Effect', '', array( 'o' => array( '' => 'None', 'zoom' => 'Zoom', 'grayscale' => 'Grayscale → Color', 'blur' => 'Blur', 'lift' => 'Lift', 'rotate' => 'Rotate' ) ) ),
			array( 'align', 'choose', 'Alignment', null, array( 'o' => array( 'left' => 'Left', 'center' => 'Center', 'right' => 'Right' ), 'r' => true, 'sel' => array( '{{WRAPPER}} .nitro-image' => 'text-align:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'width', 'slider', 'Width', null, array( 'min' => 5, 'max' => 100, 'unit' => '%', 'r' => true, 'sel' => array( $S . ' img' => 'width:{{VALUE}}' ) ) ),
			array( 'ratio', 'select', 'Aspect Ratio', '', array( 'o' => array( '' => 'Original', '1/1' => '1:1', '4/3' => '4:3', '16/9' => '16:9', '3/4' => '3:4' ), 'sel' => array( $S . ' img' => 'aspect-ratio:{{VALUE}};object-fit:cover' ), 'tab' => 'style' ) ),
			array( 'radius', 'dims', 'Radius', null, array( 'sel' => array( $S . ' img' => 'border-radius:{{VALUE}}' ) ) ),
		);
	}
	public function js() {
		return 'media:lightbox';
	}
	public function render( array $s, array $ctx ) {
		if ( empty( $s['image']['url'] ) ) {
			return '<div class="nitro-image nitro-placeholder">' . \Nitro\Icons::svg( 'image', 48 ) . '</div>';
		}
		$img  = Tpl::img( $s['image'], 'large', 'nitro-img' );
		$href = ! empty( $s['lightbox'] ) ? ' href="' . esc_url( $s['image']['url'] ) . '" data-nitro-lightbox="1"' : $this->href( $s['link'] );
		if ( \Nitro\Renderer::$editing ) {
			$href = '';
		}
		$img = $href ? '<a' . $href . '>' . $img . '</a>' : $img;
		$cap = $s['caption'] ? '<figcaption class="nitro-caption"' . $this->edit( 'caption' ) . '>' . esc_html( $s['caption'] ) . '</figcaption>' : '';
		return '<figure class="nitro-image' . ( $s['hover'] ? ' nitro-imgfx-' . esc_attr( $s['hover'] ) : '' ) . '">' . $img . $cap . '</figure>';
	}
}
