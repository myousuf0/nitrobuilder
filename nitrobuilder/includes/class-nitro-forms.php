<?php
/**
 * Public form submission endpoint. Field definitions, recipient and webhook are re-read from the
 * saved document on the server, so a visitor can never choose where mail goes.
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Forms.
 */
class Forms {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action(
			'rest_api_init',
			function () {
				register_rest_route(
					Rest::NS,
					'/submit',
					array(
						'methods'             => 'POST',
						'callback'            => array( __CLASS__, 'submit' ),
						'permission_callback' => '__return_true', // Public by design; protected by honeypot, time trap and rate limit (cache-safe, no nonce).
					)
				);
			}
		);
	}

	/**
	 * Find element in a tree.
	 *
	 * @param array  $els Elements.
	 * @param string $id  Id.
	 * @return array|null
	 */
	private static function find( array $els, $id ) {
		foreach ( $els as $e ) {
			if ( $e['id'] === $id ) {
				return $e;
			}
			if ( ! empty( $e['children'] ) && ( $f = self::find( $e['children'], $id ) ) ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition
				return $f;
			}
		}
		return null;
	}

	/**
	 * Handle submission.
	 *
	 * @param \WP_REST_Request $req Request.
	 * @return \WP_REST_Response
	 */
	public static function submit( $req ) {
		$fail = function ( $m, $c = 400 ) {
			return new \WP_REST_Response( array( 'ok' => false, 'msg' => $m ), $c );
		};
		$pid  = (int) $req->get_param( 'post' );
		$eid  = preg_replace( '/[^a-z0-9]/i', '', (string) $req->get_param( 'el' ) );
		$vals = (array) $req->get_param( 'fields' );
		if ( $req->get_param( 'hp' ) ) {
			return new \WP_REST_Response( array( 'ok' => true, 'msg' => '' ) ); // Bot: pretend success.
		}
		if ( time() - (int) $req->get_param( 'ts' ) < 2 ) {
			return $fail( __( 'Please try again.', 'nitrobuilder' ) );
		}
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'nitro_rl_' . md5( $ip );
		$n   = (int) get_transient( $key );
		if ( $n >= 5 ) {
			return $fail( __( 'Too many submissions. Try later.', 'nitrobuilder' ), 429 );
		}
		set_transient( $key, $n + 1, 10 * MINUTE_IN_SECONDS );

		$post = get_post( $pid );
		if ( ! $post || ( 'publish' !== $post->post_status && Templates::CPT !== $post->post_type ) ) {
			return $fail( __( 'Form not found.', 'nitrobuilder' ), 404 );
		}
		$doc = Renderer::doc( $pid );
		$el  = $doc ? self::find( $doc['elements'], $eid ) : null;
		if ( ! $el || ! in_array( $el['widget'] ?? '', array( 'contact-form', 'email-optin', 'client-feedback' ), true ) ) {
			return $fail( __( 'Form not found.', 'nitrobuilder' ), 404 );
		}
		$s    = $el['settings'];
		$rows = array();
		$repl = '';
		foreach ( (array) ( $s['fields'] ?? array() ) as $f ) {
			$name = preg_replace( '/[^a-z0-9_]/', '', strtolower( $f['name'] ?? '' ) );
			if ( ! $name ) {
				continue;
			}
			$v = isset( $vals[ $name ] ) && is_scalar( $vals[ $name ] ) ? (string) $vals[ $name ] : '';
			$v = 'textarea' === $f['type'] ? sanitize_textarea_field( $v ) : sanitize_text_field( $v );
			// Conditional logic: hidden fields are neither required nor sent.
			if ( ! empty( $f['show_if'] ) ) {
				$dep = isset( $vals[ $f['show_if'] ] ) && is_scalar( $vals[ $f['show_if'] ] ) ? (string) $vals[ $f['show_if'] ] : '';
				$ok  = '*' === $f['show_val'] ? '' !== $dep : $dep === (string) $f['show_val'];
				if ( ! $ok ) {
					continue;
				}
			}
			if ( ! empty( $f['required'] ) && '' === $v ) {
				return $fail( sprintf( /* translators: %s field */ __( '%s is required.', 'nitrobuilder' ), $f['label'] ) );
			}
			if ( 'email' === $f['type'] && '' !== $v ) {
				if ( ! is_email( $v ) ) {
					return $fail( __( 'Please enter a valid email.', 'nitrobuilder' ) );
				}
				$repl = $repl ? $repl : $v;
			}
			$rows[ $f['label'] ] = $v;
		}
		$to = is_email( $s['to'] ?? '' ) ? $s['to'] : get_option( 'admin_email' );
		$bd = '';
		foreach ( $rows as $l => $v ) {
			$bd .= $l . ": " . $v . "\n";
		}
		$bd     .= "\n---\n" . get_permalink( $pid );
		$headers = array();
		if ( $repl ) {
			$headers[] = 'Reply-To: ' . $repl;
		}
		$sent = wp_mail( $to, wp_specialchars_decode( $s['subject'] ?? 'New message', ENT_QUOTES ), $bd, $headers );
		if ( ! empty( $s['webhook'] ) && wp_http_validate_url( $s['webhook'] ) ) {
			wp_safe_remote_post( $s['webhook'], array( 'timeout' => 8, 'headers' => array( 'Content-Type' => 'application/json' ), 'body' => wp_json_encode( $rows ) ) );
		}
		/**
		 * Fires after a Nitro form was submitted.
		 *
		 * @param array $rows Label => value.
		 * @param array $s    Widget settings.
		 * @param int   $pid  Post id.
		 */
		do_action( 'nitro/form/submitted', $rows, $s, $pid );
		return $sent || ! empty( $s['webhook'] )
			? new \WP_REST_Response( array( 'ok' => true, 'msg' => $s['success'] ?? 'Thank you!' ) )
			: $fail( __( 'The message could not be sent.', 'nitrobuilder' ), 500 );
	}
}
