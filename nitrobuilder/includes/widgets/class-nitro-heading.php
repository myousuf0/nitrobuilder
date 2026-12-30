<?php
/**
 * Heading widget.
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Heading.
 */
class Heading extends Widget_Base {
	public function name() {
		return 'heading';
	}
	public function title() {
		return __( 'Heading', 'nitrobuilder' );
	}
	public function icon() {
		return 'menu';
	}
	public function keywords() {
		return 'title h1 h2 headline';
	}
	protected function controls() {
		$S = '{{WRAPPER}} .nitro-heading';
		return array(
			array( 'text', 'text', 'Title', 'Add Your Heading Text Here' ),
			array( 'tag', 'select', 'HTML Tag', 'h2', array( 'o' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'h5' => 'H5', 'h6' => 'H6', 'div' => 'div', 'p' => 'p', 'span' => 'span' ) ) ),
			array( 'link', 'url', 'Link', null ),
			array( 'gradient', 'switch', 'Gradient Text', false ),
			array( 'color', 'color', 'Color', null, array( 'sel' => array( $S => 'color:{{VALUE}}' ) ) ),
			array( 'color2', 'color', 'Gradient End', '#00c2ff', array( 'sel' => array( $S . '.nitro-grad-text' => 'background-image:linear-gradient(120deg,var(--nitro-c-primary,#6c5ce7),{{VALUE}})' ), 'cond' => array( 'gradient' => true ) ) ),
			array( 'typo', 'typo', 'Typography', null, array( 'sel' => array( $S => '' ) ) ),
		);
	}
	public function render( array $s, array $ctx ) {
		$tag = in_array( $s['tag'], array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p', 'span' ), true ) ? $s['tag'] : 'h2';
		$txt = esc_html( $s['text'] );
		if ( ! empty( $s['link']['url'] ) && ! \Nitro\Renderer::$editing ) {
			$txt = '<a' . $this->href( $s['link'] ) . '>' . $txt . '</a>';
		}
		$cls = 'nitro-heading' . ( ! empty( $s['gradient'] ) ? ' nitro-grad-text' : '' );
		return '<' . $tag . ' class="' . $cls . '"' . $this->edit( 'text' ) . '>' . $txt . '</' . $tag . '>';
	}
}
