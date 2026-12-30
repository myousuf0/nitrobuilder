<?php
/**
 * Button widget.
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

use Nitro\Icons;

defined( 'ABSPATH' ) || exit;

/**
 * Button.
 */
class Button extends Widget_Base {
	public function name() {
		return 'button';
	}
	public function title() {
		return __( 'Button', 'nitrobuilder' );
	}
	public function icon() {
		return 'zap';
	}
	public function keywords() {
		return 'cta link call to action';
	}
	protected function controls() {
		$S = '{{WRAPPER}} .nitro-btn';
		return array(
			array( 'text', 'text', 'Text', 'Click Here' ),
			array( 'link', 'url', 'Link', null ),
			array( 'variant', 'select', 'Style', 'solid', array( 'o' => array( 'solid' => 'Solid', 'outline' => 'Outline', 'gradient' => 'Gradient', 'soft' => 'Soft', 'ghost' => 'Ghost' ) ) ),
			array( 'size', 'select', 'Size', 'md', array( 'o' => array( 'sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large' ) ) ),
			array( 'icon', 'icon', 'Icon', '' ),
			array( 'icon_pos', 'choose', 'Icon Position', 'right', array( 'o' => array( 'left' => 'Left', 'right' => 'Right' ) ) ),
			array( 'full', 'switch', 'Full Width', false ),
			array( 'align', 'choose', 'Alignment', null, array( 'o' => array( 'flex-start' => 'Left', 'center' => 'Center', 'flex-end' => 'Right' ), 'r' => true, 'sel' => array( '{{WRAPPER}} .nitro-btn-wrap' => 'justify-content:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'bg', 'color', 'Background', null, array( 'sel' => array( $S => 'background:{{VALUE}};border-color:{{VALUE}}' ) ) ),
			array( 'color', 'color', 'Text Color', null, array( 'sel' => array( $S => 'color:{{VALUE}}' ) ) ),
			array( 'hover_bg', 'color', 'Hover Background', null, array( 'sel' => array( $S . ':hover' => 'background:{{VALUE}};border-color:{{VALUE}}' ) ) ),
			array( 'hover_color', 'color', 'Hover Text Color', null, array( 'sel' => array( $S . ':hover' => 'color:{{VALUE}}' ) ) ),
			array( 'radius', 'dims', 'Border Radius', null, array( 'sel' => array( $S => 'border-radius:{{VALUE}}' ) ) ),
			array( 'typo', 'typo', 'Typography', null, array( 'sel' => array( $S => '' ) ) ),
		);
	}
	public function render( array $s, array $ctx ) {
		$ic   = $s['icon'] ? '<span class="nitro-btn-icon">' . Icons::svg( $s['icon'] ) . '</span>' : '';
		$txt  = '<span class="nitro-btn-text"' . $this->edit( 'text' ) . '>' . esc_html( $s['text'] ) . '</span>';
		$in   = 'left' === $s['icon_pos'] ? $ic . $txt : $txt . $ic;
		$cls  = 'nitro-btn nitro-btn-' . esc_attr( $s['variant'] ) . ' nitro-btn-' . esc_attr( $s['size'] ) . ( $s['full'] ? ' nitro-btn-full' : '' );
		$href = $this->href( $s['link'] );
		$tag  = $href ? 'a' : 'span';
		return '<div class="nitro-btn-wrap"><' . $tag . ' class="' . $cls . '"' . ( $href && ! \Nitro\Renderer::$editing ? $href : '' ) . ( ! $href ? ' role="button" tabindex="0"' : '' ) . '>' . $in . '</' . $tag . '></div>';
	}
}
