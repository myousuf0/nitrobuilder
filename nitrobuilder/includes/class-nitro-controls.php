<?php
/**
 * Control (field) normalisation + common (Style / Advanced) controls.
 *
 * Shorthand: [ key, type, label, default, extra ]. `extra` aliases:
 * o=options sel=selectors r=responsive sec=section fields=repeater sub-fields
 * title=repeater title key cond=condition dyn=dynamic option source mt=media type
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Controls.
 */
class Controls {

	/**
	 * Normalise a list of shorthand/full fields.
	 *
	 * @param array  $list    Fields.
	 * @param string $tab     Default tab.
	 * @param string $section Default section.
	 * @return array
	 */
	public static function norm( array $list, $tab = 'content', $section = 'Content' ) {
		$out = array();
		foreach ( $list as $f ) {
			if ( isset( $f[0] ) ) {
				$e = isset( $f[4] ) && is_array( $f[4] ) ? $f[4] : array();
				$f = array_merge(
					array(
						'key'     => $f[0],
						'type'    => $f[1],
						'label'   => $f[2] ?? '',
						'default' => $f[3] ?? null,
					),
					$e
				);
			}
			foreach ( array( 'o' => 'options', 'sel' => 'selectors', 'r' => 'responsive', 'sec' => 'section', 'title' => 'title_key' ) as $a => $full ) {
				if ( isset( $f[ $a ] ) ) {
					$f[ $full ] = $f[ $a ];
					unset( $f[ $a ] );
				}
			}
			if ( null === $f['default'] ) {
				unset( $f['default'] );
			}
			if ( ! empty( $f['fields'] ) ) {
				$f['fields'] = self::norm( $f['fields'], $tab, $section );
			}
			if ( empty( $f['tab'] ) ) {
				$f['tab'] = ! empty( $f['selectors'] ) ? 'style' : $tab;
			}
			if ( empty( $f['section'] ) ) {
				$f['section'] = 'style' === $f['tab'] ? 'Style' : $section;
			}
			$out[] = $f;
		}
		return $out;
	}

	/**
	 * Default values for content controls (style defaults are UI-only).
	 *
	 * @param array $controls Normalised controls.
	 * @return array
	 */
	public static function defaults( array $controls ) {
		$d = array();
		foreach ( $controls as $f ) {
			if ( ! isset( $f['default'] ) || ( ! empty( $f['selectors'] ) && 'content' !== ( $f['tab'] ?? '' ) ) ) {
				continue;
			}
			$d[ $f['key'] ] = $f['default'];
		}
		return $d;
	}

	/**
	 * Common Style + Advanced controls for every element.
	 *
	 * @return array
	 */
	public static function common() {
		static $c = null;
		if ( null !== $c ) {
			return $c;
		}
		$W    = '{{WRAPPER}}';
		$anim = array(
			''           => 'None',
			'fade-in'    => 'Fade In',
			'fade-up'    => 'Fade Up',
			'fade-down'  => 'Fade Down',
			'fade-left'  => 'Fade Left',
			'fade-right' => 'Fade Right',
			'zoom-in'    => 'Zoom In',
			'flip-up'    => 'Flip Up',
			'blur-in'    => 'Blur In',
		);
		$c    = self::norm(
			array(
				array( '_bg', 'background', 'Background', null, array( 'sel' => array( $W => '' ), 'tab' => 'style', 'sec' => 'Background' ) ),
				array( '_text_color', 'color', 'Text Color', null, array( 'sel' => array( $W => 'color:{{VALUE}}' ), 'tab' => 'style', 'sec' => 'Text' ) ),
				array( '_align', 'choose', 'Text Align', null, array( 'o' => array( 'left' => 'Left', 'center' => 'Center', 'right' => 'Right' ), 'r' => true, 'sel' => array( $W => 'text-align:{{VALUE}}' ), 'tab' => 'style', 'sec' => 'Text' ) ),
				array( '_typo', 'typo', 'Typography', null, array( 'sel' => array( $W => '' ), 'tab' => 'style', 'sec' => 'Text' ) ),
				array( '_border_style', 'select', 'Border Style', null, array( 'o' => array( '' => 'None', 'solid' => 'Solid', 'dashed' => 'Dashed', 'dotted' => 'Dotted' ), 'sel' => array( $W => 'border-style:{{VALUE}}' ), 'sec' => 'Border & Shadow', 'tab' => 'style' ) ),
				array( '_border_width', 'dims', 'Border Width', null, array( 'r' => true, 'sel' => array( $W => 'border-width:{{VALUE}}' ), 'sec' => 'Border & Shadow', 'tab' => 'style' ) ),
				array( '_border_color', 'color', 'Border Color', null, array( 'sel' => array( $W => 'border-color:{{VALUE}}' ), 'sec' => 'Border & Shadow', 'tab' => 'style' ) ),
				array( '_radius', 'dims', 'Border Radius', null, array( 'r' => true, 'sel' => array( $W => 'border-radius:{{VALUE}}' ), 'sec' => 'Border & Shadow', 'tab' => 'style' ) ),
				array(
					'_shadow',
					'select',
					'Box Shadow',
					null,
					array(
						'o'   => array( '' => 'None', 'sm' => 'Small', 'md' => 'Medium', 'lg' => 'Large', 'xl' => 'Extra Large', 'glow' => 'Glow' ),
						'map' => array(
							'sm'   => '0 1px 3px rgba(15,23,42,.12)',
							'md'   => '0 8px 24px rgba(15,23,42,.10)',
							'lg'   => '0 18px 48px rgba(15,23,42,.16)',
							'xl'   => '0 30px 80px rgba(15,23,42,.24)',
							'glow' => '0 0 40px rgba(108,92,231,.45)',
						),
						'sel' => array( $W => 'box-shadow:{{VALUE}}' ),
						'sec' => 'Border & Shadow',
						'tab' => 'style',
					),
				),
				array( '_margin', 'dims', 'Margin', null, array( 'r' => true, 'sel' => array( $W => 'margin:{{VALUE}}' ), 'tab' => 'advanced', 'sec' => 'Spacing' ) ),
				array( '_padding', 'dims', 'Padding', null, array( 'r' => true, 'sel' => array( $W => 'padding:{{VALUE}}' ), 'tab' => 'advanced', 'sec' => 'Spacing' ) ),
				array( '_maxw', 'slider', 'Max Width', null, array( 'min' => 0, 'max' => 1600, 'unit' => 'px', 'r' => true, 'sel' => array( $W => 'max-width:{{VALUE}}' ), 'tab' => 'advanced', 'sec' => 'Spacing' ) ),
				array( '_z', 'number', 'Z-Index', null, array( 'sel' => array( $W => 'z-index:{{VALUE}}' ), 'tab' => 'advanced', 'sec' => 'Position' ) ),
				array( '_sticky', 'switch', 'Sticky (works with Lenis)', false, array( 'tab' => 'advanced', 'sec' => 'Position' ) ),
				array( '_sticky_top', 'slider', 'Sticky Offset', null, array( 'min' => 0, 'max' => 300, 'unit' => 'px', 'sel' => array( $W . '.nitro-sticky' => 'top:{{VALUE}}' ), 'tab' => 'advanced', 'sec' => 'Position', 'cond' => array( '_sticky' => true ) ) ),
				array( '_anim', 'select', 'Entrance Animation', '', array( 'o' => $anim, 'tab' => 'advanced', 'sec' => 'Motion' ) ),
				array( '_anim_delay', 'number', 'Animation Delay (ms)', 0, array( 'tab' => 'advanced', 'sec' => 'Motion', 'cond' => array( '!_anim' => '' ) ) ),
				array( '_anim_dur', 'number', 'Animation Duration (ms)', 800, array( 'tab' => 'advanced', 'sec' => 'Motion', 'cond' => array( '!_anim' => '' ) ) ),
				array( '_hover', 'select', 'Hover Animation', '', array( 'o' => array( '' => 'None', 'grow' => 'Grow', 'shrink' => 'Shrink', 'float' => 'Float', 'lift' => 'Lift + Shadow', 'pulse' => 'Pulse', 'tilt' => 'Tilt', 'glow' => 'Glow' ), 'tab' => 'advanced', 'sec' => 'Motion' ) ),
				array( '_parallax', 'slider', 'Parallax Speed', 0, array( 'min' => -100, 'max' => 100, 'unit' => '', 'tab' => 'advanced', 'sec' => 'Motion' ) ),
				array( '_hide_d', 'switch', 'Hide on Desktop', false, array( 'tab' => 'advanced', 'sec' => 'Responsive' ) ),
				array( '_hide_t', 'switch', 'Hide on Tablet', false, array( 'tab' => 'advanced', 'sec' => 'Responsive' ) ),
				array( '_hide_m', 'switch', 'Hide on Mobile', false, array( 'tab' => 'advanced', 'sec' => 'Responsive' ) ),
				array( '_lenis_prevent', 'switch', 'Exclude from smooth scroll (data-lenis-prevent)', false, array( 'tab' => 'advanced', 'sec' => 'Attributes' ) ),
				array( '_css_id', 'text', 'CSS ID', '', array( 'tab' => 'advanced', 'sec' => 'Attributes' ) ),
				array( '_css_class', 'text', 'CSS Classes', '', array( 'tab' => 'advanced', 'sec' => 'Attributes' ) ),
				array( '_custom_css', 'code', 'Custom CSS (use "selector")', '', array( 'tab' => 'advanced', 'sec' => 'Custom CSS' ) ),
			),
			'advanced'
		);
		return $c;
	}
}
