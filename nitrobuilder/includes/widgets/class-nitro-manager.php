<?php
/**
 * Widget registry.
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Manager.
 */
class Manager {

	/** @var Widget_Base[] */
	private $widgets = array();

	/** @var bool */
	private $loaded = false;

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function categories() {
		return apply_filters(
			'nitro/widgets/categories',
			array(
				'basic'       => __( 'Basic', 'nitrobuilder' ),
				'media'       => __( 'Media & Gallery', 'nitrobuilder' ),
				'layout'      => __( 'Layout & Interactive', 'nitrobuilder' ),
				'wordpress'   => __( 'WordPress', 'nitrobuilder' ),
				'woocommerce' => __( 'WooCommerce', 'nitrobuilder' ),
				'creative'    => __( 'Creative & Effects', 'nitrobuilder' ),
				'forms'       => __( 'Forms & Marketing', 'nitrobuilder' ),
				'thirdparty'  => __( 'Third-party Plugins', 'nitrobuilder' ),
			)
		);
	}

	/**
	 * Register a widget instance.
	 *
	 * @param Widget_Base $w Widget.
	 */
	public function register( Widget_Base $w ) {
		$this->widgets[ $w->name() ] = $w;
	}

	/**
	 * Unregister.
	 *
	 * @param string $name Name.
	 */
	public function unregister( $name ) {
		unset( $this->widgets[ $name ] );
	}

	/**
	 * Lazy load everything.
	 */
	private function load() {
		if ( $this->loaded ) {
			return;
		}
		$this->loaded = true;
		$this->register( new Container() );

		foreach ( array( 'Heading', 'Text_Editor', 'Button', 'Image', 'Icon', 'Video', 'Divider', 'Spacer', 'Shape_Divider', 'Contact_Form' ) as $c ) {
			$cls = __NAMESPACE__ . '\\' . $c;
			$this->register( new $cls() );
		}
		foreach ( Posts::presets() as $id => $p ) {
			$this->register( new Posts( $id, $p ) );
		}
		foreach ( Contact_Form::variants() as $id => $v ) {
			$this->register( new Contact_Form( $id, $v ) );
		}
		foreach ( glob( NITRO_PATH . 'includes/widgets/defs/defs-*.php' ) as $file ) {
			$defs = include $file;
			foreach ( (array) $defs as $def ) {
				$this->register( new Generic( $def ) );
				foreach ( (array) ( $def['alias'] ?? array() ) as $aid => $atitle ) {
					$copy          = $def;
					$copy['id']    = $aid;
					$copy['title'] = $atitle;
					unset( $copy['alias'] );
					$this->register( new Generic( $copy ) );
				}
			}
		}
		/**
		 * Register custom widgets.
		 *
		 * @param Manager $manager Manager.
		 */
		do_action( 'nitro/widgets/register', $this );
		$off = (array) \Nitro\Settings::get( 'disabled_widgets', array() );
		foreach ( $off as $n ) {
			unset( $this->widgets[ $n ] );
		}
	}

	/**
	 * Get widget.
	 *
	 * @param string $name Name.
	 * @return Widget_Base|null
	 */
	public function get( $name ) {
		$this->load();
		return $this->widgets[ $name ] ?? null;
	}

	/**
	 * All widgets (excluding container).
	 *
	 * @return Widget_Base[]
	 */
	public function all() {
		$this->load();
		$w = $this->widgets;
		unset( $w['container'] );
		return $w;
	}

	/**
	 * Definitions for the editor.
	 *
	 * @return array
	 */
	public function definitions() {
		$this->load();
		$out = array();
		foreach ( $this->widgets as $n => $w ) {
			$out[ $n ] = $w->definition();
		}
		return $out;
	}
}
