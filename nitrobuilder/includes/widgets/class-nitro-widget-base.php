<?php
/**
 * Base class every widget extends.
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

use Nitro\Compat;
use Nitro\Controls;
use Nitro\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * Widget base.
 */
abstract class Widget_Base {

	/** @var array|null */
	private $cache = null;

	/**
	 * Unique slug.
	 *
	 * @return string
	 */
	abstract public function name();

	/**
	 * Title.
	 *
	 * @return string
	 */
	abstract public function title();

	/**
	 * Output HTML for the widget.
	 *
	 * @param array $s   Settings (defaults merged).
	 * @param array $ctx id, editing.
	 * @return string
	 */
	abstract public function render( array $s, array $ctx );

	/**
	 * Icon name (see Icons).
	 *
	 * @return string
	 */
	public function icon() {
		return 'layers';
	}

	/**
	 * Category slug.
	 *
	 * @return string
	 */
	public function category() {
		return 'basic';
	}

	/**
	 * Search keywords.
	 *
	 * @return string
	 */
	public function keywords() {
		return '';
	}

	/**
	 * Required integrations (Compat slugs).
	 *
	 * @return array
	 */
	public function requires() {
		return array();
	}

	/**
	 * Frontend JS "bundle:module" (e.g. "ui:tabs") or ''.
	 *
	 * @return string
	 */
	public function js() {
		return '';
	}

	/**
	 * JS config exposed to the module.
	 *
	 * @param array $s Settings.
	 * @return array
	 */
	public function js_config( array $s ) {
		return array();
	}

	/**
	 * Extra libs ('gsap').
	 *
	 * @return array
	 */
	public function libs() {
		return array();
	}

	/**
	 * Extra CSS per device.
	 *
	 * @param array  $s Settings.
	 * @param string $w Wrapper.
	 * @return array
	 */
	public function extra_css( array $s, $w ) {
		return array();
	}

	/**
	 * Content controls (shorthand).
	 *
	 * @return array
	 */
	protected function controls() {
		return array();
	}

	/**
	 * Widget style controls (shorthand with 'sel').
	 *
	 * @return array
	 */
	protected function style_controls() {
		return array();
	}

	/**
	 * Is container.
	 *
	 * @return bool
	 */
	public function is_container() {
		return false;
	}

	/**
	 * Are required integrations active?
	 *
	 * @return bool
	 */
	public function available() {
		foreach ( $this->requires() as $r ) {
			if ( ! Compat::is_active( $r ) ) {
				return false;
			}
		}
		return true;
	}

	/**
	 * Normalised content + style + common controls.
	 *
	 * @return array
	 */
	public function all_controls() {
		if ( null === $this->cache ) {
			$c           = Controls::norm( $this->controls() );
			$st          = Controls::norm( $this->style_controls(), 'style', 'Style' );
			$this->cache = apply_filters( 'nitro/widget/controls', array_merge( $c, $st, Controls::common() ), $this->name() );
		}
		return $this->cache;
	}

	/**
	 * Default settings.
	 *
	 * @return array
	 */
	public function defaults() {
		$empty = array(
			'url'      => array( 'url' => '', 'blank' => false, 'nofollow' => false ),
			'media'    => array( 'id' => 0, 'url' => '', 'alt' => '' ),
			'switch'   => false,
			'repeater' => array(),
			'gallery'  => array(),
		);
		$d     = array();
		foreach ( $this->all_controls() as $f ) {
			if ( 0 === strpos( $f['key'], '_' ) || ( ! empty( $f['selectors'] ) && 'content' !== $f['tab'] ) ) {
				continue;
			}
			if ( isset( $f['default'] ) ) {
				$d[ $f['key'] ] = $f['default'];
			} elseif ( ! in_array( $f['type'], array( 'typo', 'background', 'dims', 'color' ), true ) ) {
				$d[ $f['key'] ] = $empty[ $f['type'] ] ?? '';
			}
		}
		return $d;
	}

	/**
	 * Definition sent to the editor.
	 *
	 * @return array
	 */
	public function definition() {
		$controls = $this->all_controls();
		foreach ( $controls as &$f ) {
			if ( ! empty( $f['dyn'] ) ) {
				$f['options'] = Compat::dynamic_options( $f['dyn'] );
			}
		}
		unset( $f );
		$req = array_map( array( Compat::class, 'label' ), $this->requires() );
		return array(
			'name'      => $this->name(),
			'title'     => $this->title(),
			'icon'      => $this->icon(),
			'category'  => $this->category(),
			'keywords'  => $this->keywords(),
			'available' => $this->available(),
			'requires'  => implode( ', ', $req ),
			'controls'  => $controls,
			'defaults'  => $this->defaults(),
		);
	}

	/**
	 * Inline-edit attribute (editor only).
	 *
	 * @param string $key Settings path.
	 * @return string
	 */
	protected function edit( $key ) {
		return Renderer::$editing ? ' data-nitro-edit="' . esc_attr( $key ) . '"' : '';
	}

	/**
	 * Link attributes from a url object.
	 *
	 * @param mixed $u URL object/string.
	 * @return string
	 */
	protected function href( $u ) {
		return \Nitro\Tpl::value( $u, 'href' );
	}
}
