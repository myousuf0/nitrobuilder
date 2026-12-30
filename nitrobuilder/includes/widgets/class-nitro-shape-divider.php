<?php
/**
 * SVG shape divider (waves, clouds, triangles...).
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Shape divider.
 */
class Shape_Divider extends Widget_Base {
	const SHAPES = array(
		'wave'     => 'M0,64 C240,128 480,0 720,48 C960,96 1200,128 1440,40 L1440,120 L0,120 Z',
		'waves'    => 'M0,70 C120,20 240,20 360,70 C480,120 600,120 720,70 C840,20 960,20 1080,70 C1200,120 1320,120 1440,70 L1440,120 L0,120 Z',
		'curve'    => 'M0,120 C480,0 960,0 1440,120 Z',
		'triangle' => 'M0,120 L720,10 L1440,120 Z',
		'tilt'     => 'M0,120 L1440,20 L1440,120 Z',
		'clouds'   => 'M0,120 L0,80 C60,40 120,40 180,80 C220,30 300,30 340,80 C400,50 460,50 520,80 C580,30 680,30 740,80 C800,50 880,50 940,80 C1000,30 1100,30 1160,80 C1220,50 1340,50 1440,80 L1440,120 Z',
		'zigzag'   => 'M0,120 L0,60 L60,100 L120,60 L180,100 L240,60 L300,100 L360,60 L420,100 L480,60 L540,100 L600,60 L660,100 L720,60 L780,100 L840,60 L900,100 L960,60 L1020,100 L1080,60 L1140,100 L1200,60 L1260,100 L1320,60 L1380,100 L1440,60 L1440,120 Z',
	);
	public function name() {
		return 'shape-divider';
	}
	public function title() {
		return __( 'Shape Divider', 'nitrobuilder' );
	}
	public function icon() {
		return 'layers';
	}
	public function category() {
		return 'creative';
	}
	protected function controls() {
		$S = '{{WRAPPER}} .nitro-shape';
		return array(
			array( 'shape', 'select', 'Shape', 'wave', array( 'o' => array_combine( array_keys( self::SHAPES ), array_map( 'ucfirst', array_keys( self::SHAPES ) ) ) ) ),
			array( 'flip', 'switch', 'Flip Vertically', false ),
			array( 'height', 'slider', 'Height', 100, array( 'min' => 20, 'max' => 400, 'unit' => 'px', 'r' => true, 'sel' => array( $S => 'height:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'color', 'color', 'Color', '#f8fafc', array( 'sel' => array( $S . ' path' => 'fill:{{VALUE}}' ) ) ),
		);
	}
	public function render( array $s, array $ctx ) {
		$d = self::SHAPES[ $s['shape'] ] ?? self::SHAPES['wave'];
		return '<svg class="nitro-shape' . ( $s['flip'] ? ' nitro-flip' : '' ) . '" viewBox="0 0 1440 120" preserveAspectRatio="none" aria-hidden="true" focusable="false"><path d="' . esc_attr( $d ) . '"/></svg>';
	}
}
