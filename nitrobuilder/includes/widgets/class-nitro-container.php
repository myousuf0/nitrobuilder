<?php
/**
 * Flex container (section/column/row in one).
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Container pseudo-widget.
 */
class Container extends Widget_Base {

	public function name() {
		return 'container';
	}

	public function title() {
		return __( 'Container', 'nitrobuilder' );
	}

	public function is_container() {
		return true;
	}

	public function render( array $s, array $ctx ) {
		return '';
	}

	protected function controls() {
		$W = '{{WRAPPER}}';
		return array(
			array( 'direction', 'choose', 'Direction', 'column', array( 'o' => array( 'row' => 'Row →', 'column' => 'Column ↓' ), 'sec' => 'Layout' ) ),
			array( 'content_width', 'choose', 'Content Width', 'full', array( 'o' => array( 'full' => 'Full', 'boxed' => 'Boxed' ), 'sec' => 'Layout' ) ),
			array( 'boxed_width', 'slider', 'Boxed Width', null, array( 'min' => 400, 'max' => 1920, 'unit' => 'px', 'sel' => array( $W => '--nitro-bw:{{VALUE}}' ), 'tab' => 'content', 'sec' => 'Layout', 'cond' => array( 'content_width' => 'boxed' ) ) ),
			array( 'width', 'slider', 'Width (% of parent row)', null, array( 'min' => 5, 'max' => 100, 'unit' => '%', 'r' => true, 'sec' => 'Layout' ) ),
			array( 'gap', 'slider', 'Gap', 20, array( 'min' => 0, 'max' => 160, 'unit' => 'px', 'r' => true, 'sel' => array( $W => 'gap:{{VALUE}}' ), 'tab' => 'content', 'sec' => 'Layout' ) ),
			array( 'wrap', 'switch', 'Wrap', false, array( 'sec' => 'Layout', 'cond' => array( 'direction' => 'row' ) ) ),
			array( 'stack', 'select', 'Stack Columns On', 'mobile', array( 'o' => array( 'none' => 'Never', 'tablet' => 'Tablet & Mobile', 'mobile' => 'Mobile only' ), 'sec' => 'Layout', 'cond' => array( 'direction' => 'row' ) ) ),
			array( 'justify', 'select', 'Justify (main axis)', '', array( 'o' => array( '' => 'Default', 'flex-start' => 'Start', 'center' => 'Center', 'flex-end' => 'End', 'space-between' => 'Space Between', 'space-around' => 'Space Around' ), 'sel' => array( $W => 'justify-content:{{VALUE}}' ), 'tab' => 'content', 'sec' => 'Layout' ) ),
			array( 'align', 'select', 'Align (cross axis)', '', array( 'o' => array( '' => 'Default', 'flex-start' => 'Start', 'center' => 'Center', 'flex-end' => 'End', 'stretch' => 'Stretch' ), 'sel' => array( $W => 'align-items:{{VALUE}}' ), 'tab' => 'content', 'sec' => 'Layout' ) ),
			array( 'min_height', 'slider', 'Min Height', null, array( 'min' => 0, 'max' => 1200, 'unit' => 'px', 'r' => true, 'sel' => array( $W => 'min-height:{{VALUE}}' ), 'tab' => 'content', 'sec' => 'Layout' ) ),
			array( 'tag', 'select', 'HTML Tag', 'div', array( 'o' => array( 'div' => 'div', 'section' => 'section', 'header' => 'header', 'footer' => 'footer', 'main' => 'main', 'article' => 'article', 'aside' => 'aside', 'nav' => 'nav' ), 'sec' => 'Layout' ) ),
			array( 'overflow', 'select', 'Overflow', '', array( 'o' => array( '' => 'Default', 'hidden' => 'Hidden', 'clip' => 'Clip' ), 'sel' => array( $W => 'overflow:{{VALUE}}' ), 'tab' => 'content', 'sec' => 'Layout' ) ),
			array( 'carousel', 'switch', 'Children as swipe carousel', false, array( 'sec' => 'Layout' ) ),
			array( 'bg_video', 'media', 'Background Video (MP4)', null, array( 'mt' => 'video', 'sec' => 'Background Video' ) ),
		);
	}

	public function js() {
		return '';
	}

	/**
	 * Width variables per device.
	 */
	public function extra_css( array $s, $w ) {
		$o = array( 'desktop' => '', 'tablet' => '', 'mobile' => '' );
		if ( isset( $s['width'] ) && is_array( $s['width'] ) ) {
			foreach ( $o as $d => $_ ) {
				if ( isset( $s['width'][ $d ] ) && is_numeric( $s['width'][ $d ] ) ) {
					$v = (float) $s['width'][ $d ] . '%';
					if ( 'desktop' === $d ) {
						$o[ $d ] .= $w . '{--nitro-w:' . $v . ';--nitro-fg:0}';
					} elseif ( 'tablet' === $d ) {
						$o[ $d ] .= $w . '{--nitro-w:' . $v . ';--nitro-wt:' . $v . '}';
					} else {
						$o[ $d ] .= $w . '{--nitro-w:' . $v . ';--nitro-wt:' . $v . ';--nitro-wm:' . $v . '}';
					}
				}
			}
		}
		return $o;
	}

	/**
	 * Wrapper classes derived from settings.
	 *
	 * @param array $s Settings.
	 * @return string
	 */
	public function classes( array $s ) {
		$dir = ( $s['direction'] ?? 'column' ) === 'row' ? 'row' : 'column';
		$c   = 'nitro-dir-' . $dir;
		if ( 'row' === $dir ) {
			$stack = $s['stack'] ?? 'mobile';
			if ( 'tablet' === $stack ) {
				$c .= ' nitro-stack-t nitro-stack-m';
			} elseif ( 'mobile' === $stack ) {
				$c .= ' nitro-stack-m';
			}
			if ( ! empty( $s['wrap'] ) ) {
				$c .= ' nitro-wrap';
			}
		}
		if ( ( $s['content_width'] ?? '' ) === 'boxed' ) {
			$c .= ' nitro-boxed';
		}
		if ( ! empty( $s['carousel'] ) ) {
			$c .= ' nitro-carousel-track';
		}
		return $c;
	}
}
