<?php
/**
 * Text editor widget.
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Text Editor.
 */
class Text_Editor extends Widget_Base {
	public function name() {
		return 'text-editor';
	}
	public function title() {
		return __( 'Text Editor', 'nitrobuilder' );
	}
	public function icon() {
		return 'quote';
	}
	public function keywords() {
		return 'paragraph wysiwyg content';
	}
	protected function controls() {
		return array(
			array( 'content', 'wysiwyg', 'Content', '<p>Lorem ipsum dolor sit amet, consectetur adipiscing elit. Click here to edit this text.</p>' ),
			array( 'drop_cap', 'switch', 'Drop Cap', false ),
			array( 'columns', 'select', 'Columns', '1', array( 'o' => array( '1' => '1', '2' => '2', '3' => '3' ), 'r' => false, 'sel' => array( '{{WRAPPER}} .nitro-text' => 'column-count:{{VALUE}};column-gap:2rem' ), 'tab' => 'content' ) ),
		);
	}
	public function render( array $s, array $ctx ) {
		return '<div class="nitro-text' . ( ! empty( $s['drop_cap'] ) ? ' nitro-dropcap' : '' ) . '"' . $this->edit( 'content' ) . ' data-nitro-rich="1">' . wp_kses_post( $s['content'] ) . '</div>';
	}
}
