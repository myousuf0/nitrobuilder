<?php
/**
 * Declarative widget: one instance per definition array in widgets/defs/.
 *
 * Definition keys: id,title,icon,cat,kw,req[],fields[],style[],js,jscfg[],libs[]
 * plus ONE renderer: tpl (template string) | sc (shortcode template) | wp [class,args] | cb (Renderers method).
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

use Nitro\Renderers;
use Nitro\Tpl;

defined( 'ABSPATH' ) || exit;

/**
 * Generic widget.
 */
class Generic extends Widget_Base {

	/** @var array */
	private $def;

	/**
	 * @param array $def Definition.
	 */
	public function __construct( array $def ) {
		$this->def = $def;
	}

	public function name() {
		return $this->def['id'];
	}

	public function title() {
		return $this->def['title'];
	}

	public function icon() {
		return $this->def['icon'] ?? 'layers';
	}

	public function category() {
		return $this->def['cat'] ?? 'basic';
	}

	public function keywords() {
		return $this->def['kw'] ?? '';
	}

	public function requires() {
		return (array) ( $this->def['req'] ?? array() );
	}

	public function js() {
		return $this->def['js'] ?? '';
	}

	public function libs() {
		return (array) ( $this->def['libs'] ?? array() );
	}

	protected function controls() {
		return $this->def['fields'] ?? array();
	}

	protected function style_controls() {
		return $this->def['style'] ?? array();
	}

	public function js_config( array $s ) {
		$cfg = array();
		foreach ( (array) ( $this->def['jscfg'] ?? array() ) as $k ) {
			if ( isset( $s[ $k ] ) ) {
				$cfg[ $k ] = $s[ $k ];
			}
		}
		return $cfg;
	}

	public function render( array $s, array $ctx ) {
		$d = $this->def;
		$s['@id'] = $ctx['id'];
		if ( isset( $d['cb'] ) ) {
			return call_user_func( array( Renderers::class, $d['cb'] ), $s, $ctx, $this );
		}
		if ( isset( $d['sc'] ) ) {
			$sc = Tpl::render( $d['sc'], $s );
			return do_shortcode( $sc );
		}
		if ( isset( $d['wp'] ) ) {
			ob_start();
			$args = array();
			foreach ( (array) ( $d['wp'][1] ?? array() ) as $k => $v ) {
				$args[ $k ] = Tpl::render( $v, $s );
			}
			$cls = ( 'WP_Widget_Class' === $d['wp'][0] ) ? ( $s['widget_class'] ?? '' ) : $d['wp'][0];
			if ( $cls && class_exists( $cls ) ) {
				the_widget( $cls, $args, array( 'before_widget' => '<div class="nitro-wpw">', 'after_widget' => '</div>', 'before_title' => '<h3 class="nitro-wpw-title">', 'after_title' => '</h3>' ) );
			}
			return ob_get_clean();
		}
		return Tpl::render( $d['tpl'] ?? '', $s );
	}
}
