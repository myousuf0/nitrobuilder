<?php
/**
 * Native form widget (Contact Form, Email Opt-in, Client Feedback) with conditional logic.
 * Submissions go to REST nitro/v1/submit which re-reads the saved widget settings server-side.
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

defined( 'ABSPATH' ) || exit;

/**
 * Contact form.
 */
class Contact_Form extends Widget_Base {

	/** @var string */
	private $id;

	/** @var array */
	private $v;

	/**
	 * @param string $id Id.
	 * @param array  $v  Variant.
	 */
	public function __construct( $id = 'contact-form', array $v = array() ) {
		$this->id = $id;
		$this->v  = $v ? $v : self::variants()['contact-form'];
	}

	/**
	 * Variants.
	 *
	 * @return array
	 */
	public static function variants() {
		$f = function ( $label, $name, $type = 'text', $req = true, $w = '100' ) {
			return array( 'label' => $label, 'name' => $name, 'type' => $type, 'required' => $req, 'placeholder' => '', 'width' => $w, 'options' => '', 'show_if' => '', 'show_val' => '' );
		};
		return array(
			'contact-form'    => array( 'Contact Form', 'wordpress', array( $f( 'Name', 'name', 'text', true, '50' ), $f( 'Email', 'email', 'email', true, '50' ), $f( 'Message', 'message', 'textarea' ) ), 'Send Message' ),
			'email-optin'     => array( 'Email Opt-in', 'forms', array( $f( 'Email address', 'email', 'email' ) ), 'Subscribe' ),
			'client-feedback' => array( 'Client Feedback Form', 'forms', array( $f( 'Your name', 'name', 'text', true, '50' ), $f( 'Rating', 'rating', 'select', true, '50' ), $f( 'Your feedback', 'feedback', 'textarea' ) ), 'Submit Feedback' ),
		);
	}

	public function name() {
		return $this->id;
	}
	public function title() {
		return $this->v[0];
	}
	public function category() {
		return $this->v[1];
	}
	public function icon() {
		return 'mail';
	}
	public function keywords() {
		return 'form conditional logic newsletter subscribe';
	}
	public function js() {
		return 'forms:form';
	}

	protected function controls() {
		$S = '{{WRAPPER}} .nitro-form';
		return array(
			array(
				'fields',
				'repeater',
				'Fields',
				$this->v[2],
				array(
					'title'  => 'label',
					'fields' => array(
						array( 'label', 'text', 'Label', 'Field' ),
						array( 'name', 'text', 'Name (a-z, 0-9, _)', 'field' ),
						array( 'type', 'select', 'Type', 'text', array( 'o' => array( 'text' => 'Text', 'email' => 'Email', 'tel' => 'Phone', 'number' => 'Number', 'textarea' => 'Textarea', 'select' => 'Select', 'checkbox' => 'Checkbox' ) ) ),
						array( 'options', 'text', 'Options (comma separated, for Select)', '' ),
						array( 'placeholder', 'text', 'Placeholder', '' ),
						array( 'required', 'switch', 'Required', false ),
						array( 'width', 'select', 'Width', '100', array( 'o' => array( '100' => '100%', '50' => '50%', '33' => '33%' ) ) ),
						array( 'show_if', 'text', 'Conditional: show only if field (name) …', '' ),
						array( 'show_val', 'text', '… equals value (or "*" = not empty)', '' ),
					),
				),
			),
			array( 'button', 'text', 'Button Text', $this->v[3], array( 'sec' => 'Submit' ) ),
			array( 'to', 'text', 'Send To (email, default: admin)', '', array( 'sec' => 'Submit' ) ),
			array( 'subject', 'text', 'Email Subject', 'New message from ' . get_bloginfo( 'name' ), array( 'sec' => 'Submit' ) ),
			array( 'webhook', 'text', 'Webhook URL (optional JSON POST)', '', array( 'sec' => 'Submit' ) ),
			array( 'success', 'text', 'Success Message', 'Thank you! We will be in touch.', array( 'sec' => 'Submit' ) ),
			array( 'inline', 'switch', 'Inline layout (opt-in)', 'email-optin' === $this->id, array( 'sec' => 'Submit' ) ),
			array( 'input_bg', 'color', 'Input Background', null, array( 'sel' => array( $S . ' input,' . $S . ' textarea,' . $S . ' select' => 'background:{{VALUE}}' ) ) ),
			array( 'input_border', 'color', 'Input Border', null, array( 'sel' => array( $S . ' input,' . $S . ' textarea,' . $S . ' select' => 'border-color:{{VALUE}}' ) ) ),
			array( 'input_radius', 'dims', 'Input Radius', null, array( 'sel' => array( $S . ' input,' . $S . ' textarea,' . $S . ' select' => 'border-radius:{{VALUE}}' ) ) ),
			array( 'btn_bg', 'color', 'Button Background', null, array( 'sel' => array( $S . ' button' => 'background:{{VALUE}}' ) ) ),
			array( 'btn_color', 'color', 'Button Text Color', null, array( 'sel' => array( $S . ' button' => 'color:{{VALUE}}' ) ) ),
		);
	}

	public function render( array $s, array $ctx ) {
		$post = get_the_ID();
		$out  = '<form class="nitro-form' . ( $s['inline'] ? ' nitro-form-inline' : '' ) . '" method="post" novalidate data-post="' . (int) $post . '" data-el="' . esc_attr( $ctx['id'] ) . '" data-ts="' . esc_attr( time() ) . '">';
		foreach ( (array) $s['fields'] as $f ) {
			$name = preg_replace( '/[^a-z0-9_]/', '', strtolower( $f['name'] ) );
			if ( ! $name ) {
				continue;
			}
			$id  = 'nf-' . $ctx['id'] . '-' . $name;
			$req = ! empty( $f['required'] );
			$ph  = $f['placeholder'] ? ' placeholder="' . esc_attr( $f['placeholder'] ) . '"' : '';
			$at  = ( $req ? ' required aria-required="true"' : '' ) . $ph . ' id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '"';
			$w   = in_array( $f['width'], array( '50', '33' ), true ) ? $f['width'] : '100';
			switch ( $f['type'] ) {
				case 'textarea':
					$in = '<textarea rows="5"' . $at . '></textarea>';
					break;
				case 'select':
					$in = '<select' . $at . '><option value="">—</option>';
					foreach ( array_filter( array_map( 'trim', explode( ',', $f['options'] ?: '1,2,3,4,5' ) ) ) as $o ) {
						$in .= '<option>' . esc_html( $o ) . '</option>';
					}
					$in .= '</select>';
					break;
				case 'checkbox':
					$in = '<input type="checkbox" value="1"' . $at . '>';
					break;
				default:
					$t  = in_array( $f['type'], array( 'email', 'tel', 'number' ), true ) ? $f['type'] : 'text';
					$in = '<input type="' . $t . '"' . $at . '>';
			}
			$cond = $f['show_if'] ? ' data-show-if="' . esc_attr( preg_replace( '/[^a-z0-9_]/', '', strtolower( $f['show_if'] ) ) ) . '" data-show-val="' . esc_attr( $f['show_val'] ) . '" hidden' : '';
			$out .= '<div class="nitro-field nitro-w-' . $w . ( 'checkbox' === $f['type'] ? ' nitro-check' : '' ) . '"' . $cond . '><label for="' . esc_attr( $id ) . '">' . esc_html( $f['label'] ) . ( $req ? ' <span aria-hidden="true">*</span>' : '' ) . '</label>' . $in . '</div>';
		}
		$out .= '<div class="nitro-hp" aria-hidden="true"><input type="text" name="nitro_hp" tabindex="-1" autocomplete="off"></div>';
		$out .= '<div class="nitro-field nitro-w-100 nitro-submit"><button type="submit" class="nitro-btn nitro-btn-solid">' . esc_html( $s['button'] ) . '</button></div>';
		$out .= '<div class="nitro-form-msg" role="status" aria-live="polite" data-ok="' . esc_attr( $s['success'] ) . '"></div></form>';
		return $out;
	}
}
