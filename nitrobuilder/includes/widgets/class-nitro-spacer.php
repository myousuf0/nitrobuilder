<?php
/**
 * Spacer widget.
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Spacer.
 */
class Spacer extends Widget_Base {
	public function name() {
		return 'spacer';
	}
	public function title() {
		return __( 'Spacer', 'nitrobuilder' );
	}
	public function icon() {
		return 'arrow-down';
	}
	protected function controls() {
		return array(
			array( 'height', 'slider', 'Height', 50, array( 'min' => 0, 'max' => 600, 'unit' => 'px', 'r' => true, 'sel' => array( '{{WRAPPER}} .nitro-spacer' => 'height:{{VALUE}}' ), 'tab' => 'content' ) ),
		);
	}
	public function render( array $s, array $ctx ) {
		return '<div class="nitro-spacer" aria-hidden="true"></div>';
	}
}
