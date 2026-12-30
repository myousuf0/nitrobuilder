<?php
/**
 * Divider widget.
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Divider.
 */
class Divider extends Widget_Base {
	public function name() {
		return 'divider';
	}
	public function title() {
		return __( 'Divider', 'nitrobuilder' );
	}
	public function icon() {
		return 'minus';
	}
	protected function controls() {
		$S = '{{WRAPPER}} .nitro-divider-line';
		return array(
			array( 'style', 'select', 'Style', 'solid', array( 'o' => array( 'solid' => 'Solid', 'dashed' => 'Dashed', 'dotted' => 'Dotted', 'double' => 'Double' ), 'sel' => array( $S => 'border-top-style:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'weight', 'slider', 'Weight', 1, array( 'min' => 1, 'max' => 20, 'unit' => 'px', 'sel' => array( $S => 'border-top-width:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'width', 'slider', 'Width', 100, array( 'min' => 5, 'max' => 100, 'unit' => '%', 'r' => true, 'sel' => array( $S => 'width:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'color', 'color', 'Color', null, array( 'sel' => array( $S => 'border-top-color:{{VALUE}}' ) ) ),
			array( 'align', 'choose', 'Alignment', 'center', array( 'o' => array( 'left' => 'Left', 'center' => 'Center', 'right' => 'Right' ), 'sel' => array( $S => 'margin-left:{{VALUE}}' ), 'map' => array( 'left' => '0;margin-right:auto', 'center' => 'auto;margin-right:auto', 'right' => 'auto;margin-right:0' ), 'tab' => 'content' ) ),
		);
	}
	public function render( array $s, array $ctx ) {
		return '<hr class="nitro-divider-line" role="separator">';
	}
}
