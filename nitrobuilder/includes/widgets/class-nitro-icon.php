<?php
/**
 * Icon widget.
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

use Nitro\Icons;

defined( 'ABSPATH' ) || exit;

/**
 * Icon.
 */
class Icon extends Widget_Base {
	public function name() {
		return 'icon';
	}
	public function title() {
		return __( 'Icon', 'nitrobuilder' );
	}
	public function icon() {
		return 'star';
	}
	protected function controls() {
		$S = '{{WRAPPER}} .nitro-iconw';
		return array(
			array( 'icon', 'icon', 'Icon', 'star' ),
			array( 'link', 'url', 'Link', null ),
			array( 'view', 'select', 'View', 'default', array( 'o' => array( 'default' => 'Default', 'stacked' => 'Stacked', 'framed' => 'Framed' ) ) ),
			array( 'align', 'choose', 'Alignment', null, array( 'o' => array( 'left' => 'Left', 'center' => 'Center', 'right' => 'Right' ), 'r' => true, 'sel' => array( '{{WRAPPER}}' => 'text-align:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'size', 'slider', 'Size', 48, array( 'min' => 12, 'max' => 240, 'unit' => 'px', 'r' => true, 'sel' => array( $S . ' svg,' . $S . ' i' => 'width:{{VALUE}};height:{{VALUE}};font-size:{{VALUE}}' ) ) ),
			array( 'color', 'color', 'Color', null, array( 'sel' => array( $S => 'color:{{VALUE}}' ) ) ),
			array( 'bg', 'color', 'Background (stacked)', null, array( 'sel' => array( $S . '.nitro-view-stacked' => 'background:{{VALUE}}' ) ) ),
		);
	}
	public function render( array $s, array $ctx ) {
		$in   = '<span class="nitro-iconw nitro-view-' . esc_attr( $s['view'] ) . '">' . Icons::svg( $s['icon'] ) . '</span>';
		$href = \Nitro\Renderer::$editing ? '' : $this->href( $s['link'] );
		return $href ? '<a' . $href . '>' . $in . '</a>' : $in;
	}
}
