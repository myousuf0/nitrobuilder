<?php
/**
 * REST API (namespace nitro/v1). Cookie auth => WordPress verifies the X-WP-Nonce (wp_rest) header;
 * every route also checks capabilities and sanitises through Data / Settings.
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * REST routes.
 */
class Rest {

	const NS = 'nitro/v1';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
	}

	/**
	 * Register routes.
	 */
	public static function routes() {
		$edit = function ( $req ) {
			$id = (int) $req->get_param( 'id' );
			return $id ? current_user_can( 'edit_post', $id ) : current_user_can( 'edit_posts' );
		};
		$any  = function () {
			return current_user_can( 'edit_posts' );
		};
		$adm  = function () {
			return current_user_can( 'manage_options' );
		};
		register_rest_route( self::NS, '/widgets', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'widgets' ), 'permission_callback' => $any ) );
		register_rest_route( self::NS, '/document/(?P<id>\d+)', array(
			array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'get_doc' ), 'permission_callback' => $edit ),
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'save_doc' ), 'permission_callback' => $edit ),
		) );
		register_rest_route( self::NS, '/render', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'render' ), 'permission_callback' => $any ) );
		register_rest_route( self::NS, '/settings', array(
			array( 'methods' => 'GET', 'callback' => function () { return Settings::all(); }, 'permission_callback' => $any ),
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'save_settings' ), 'permission_callback' => $adm ),
		) );
		register_rest_route( self::NS, '/library', array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'library' ), 'permission_callback' => $any ) );
		register_rest_route( self::NS, '/templates', array(
			array( 'methods' => 'GET', 'callback' => function () { return array( 'templates' => Templates::all() ); }, 'permission_callback' => $any ),
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'save_template' ), 'permission_callback' => function () { return current_user_can( 'publish_posts' ); } ),
		) );
		register_rest_route( self::NS, '/templates/(?P<id>\d+)', array( 'methods' => 'DELETE', 'callback' => array( __CLASS__, 'delete_template' ), 'permission_callback' => function ( $r ) { return current_user_can( 'delete_post', (int) $r['id'] ); } ) );
	}

	/**
	 * Widgets + categories.
	 *
	 * @return array
	 */
	public static function widgets() {
		$m = Plugin::instance()->widgets;
		return array( 'widgets' => $m->definitions(), 'categories' => $m->categories() );
	}

	/**
	 * Set the global post for render context.
	 *
	 * @param int $id Post id.
	 */
	private static function context( $id ) {
		$p = $id ? get_post( $id ) : null;
		if ( $p ) {
			$GLOBALS['post'] = $p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			setup_postdata( $p );
		}
	}

	/**
	 * Load a document for the editor (draft first).
	 *
	 * @param \WP_REST_Request $req Request.
	 * @return array|\WP_Error
	 */
	public static function get_doc( $req ) {
		$id   = (int) $req['id'];
		$post = get_post( $id );
		if ( ! $post ) {
			return new \WP_Error( 'nitro_404', 'Not found', array( 'status' => 404 ) );
		}
		$doc = Renderer::doc( $id, true ) ?: array( 'elements' => array(), 'page' => Settings::page_defaults() );
		return array(
			'id'       => $id,
			'title'    => $post->post_title,
			'status'   => $post->post_status,
			'elements' => $doc['elements'],
			'page'     => $doc['page'],
			'link'     => get_permalink( $id ),
		);
	}

	/**
	 * Save as draft or publish.
	 *
	 * @param \WP_REST_Request $req Request.
	 * @return array|\WP_Error
	 */
	public static function save_doc( $req ) {
		$id   = (int) $req['id'];
		$post = get_post( $id );
		if ( ! $post ) {
			return new \WP_Error( 'nitro_404', 'Not found', array( 'status' => 404 ) );
		}
		$is_tpl  = Templates::CPT === $post->post_type;
		$publish = 'publish' === $req->get_param( 'mode' );
		$els     = Data::tree( $req->get_param( 'elements' ) );
		$page    = Settings::sanitize_page( $req->get_param( 'page' ) );
		$json    = wp_json_encode( array( 'v' => 1, 'elements' => $els, 'page' => $page ) );
		$live    = $publish || $is_tpl || 'publish' !== $post->post_status;

		if ( $live ) {
			self::context( $id );
			$r = ( new Renderer() )->render_document( $els );
			update_post_meta( $id, '_nitro_data', wp_slash( $json ) );
			update_post_meta( $id, '_nitro_assets', wp_slash( wp_json_encode( $r['assets'] ) ) );
			delete_post_meta( $id, '_nitro_data_draft' );
			$update = array( 'ID' => $id, 'post_content' => $is_tpl ? '' : wp_slash( preg_replace( '/>\s+</', '><', $r['html'] ) ) );
			$title  = $req->get_param( 'title' );
			if ( is_string( $title ) && '' !== trim( $title ) ) {
				$update['post_title'] = sanitize_text_field( $title );
			}
			if ( $publish && 'publish' !== $post->post_status ) {
				$update['post_status'] = current_user_can( 'publish_post', $id ) || $is_tpl ? 'publish' : 'pending';
			}
			wp_update_post( $update );
		} else {
			update_post_meta( $id, '_nitro_data_draft', wp_slash( $json ) );
		}

		$post = get_post( $id );
		return array(
			'ok'      => true,
			'status'  => $post->post_status,
			'saved'   => $live ? 'live' : 'draft',
			'preview' => self::preview_url( $post ),
			'link'    => get_permalink( $id ),
		);
	}

	/**
	 * Preview URL for the draft document.
	 *
	 * @param \WP_Post $post Post.
	 * @return string
	 */
	public static function preview_url( $post ) {
		if ( Templates::CPT === $post->post_type ) {
			return add_query_arg( array( 'nitro_tpl_preview' => $post->ID, '_wpnonce' => wp_create_nonce( 'nitro_tpl_preview_' . $post->ID ) ), home_url( '/' ) );
		}
		$args = array( 'nitro_preview' => 1, '_wpnonce' => wp_create_nonce( 'nitro_preview_' . $post->ID ) );
		if ( 'publish' === $post->post_status ) {
			return add_query_arg( $args, get_permalink( $post ) );
		}
		return get_preview_post_link( $post, $args );
	}

	/**
	 * Render elements for the editor canvas.
	 *
	 * @param \WP_REST_Request $req Request.
	 * @return array
	 */
	public static function render( $req ) {
		self::context( (int) $req->get_param( 'post' ) );
		Renderer::$editing = true;
		$els               = Data::tree( $req->get_param( 'elements' ) );
		$r                 = ( new Renderer() )->render_document( $els );
		$fam               = $r['assets']['fonts'];
		$g                 = Settings::get( 'fonts' );
		$fam[ $g['heading'] ] = array();
		$fam[ $g['body'] ]    = array();
		return array(
			'html'  => $r['html'],
			'css'   => $r['css'],
			'fonts' => '',
			'vars'  => Assets::vars_css(),
			'clean' => $els,
		);
	}

	/**
	 * Save global settings.
	 *
	 * @param \WP_REST_Request $req Request.
	 * @return array
	 */
	public static function save_settings( $req ) {
		$clean = Settings::sanitize( $req->get_json_params() );
		update_option( Settings::OPT, $clean );
		return Settings::all();
	}

	/**
	 * Library of ready-made sections.
	 *
	 * @return array
	 */
	public static function library() {
		$file = NITRO_PATH . 'templates/library.json';
		$list = file_exists( $file ) ? json_decode( file_get_contents( $file ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return apply_filters( 'nitro/library', is_array( $list ) ? $list : array() );
	}

	/**
	 * Save a section/page as template.
	 *
	 * @param \WP_REST_Request $req Request.
	 * @return array|\WP_Error
	 */
	public static function save_template( $req ) {
		$title = sanitize_text_field( (string) $req->get_param( 'title' ) );
		$type  = in_array( $req->get_param( 'type' ), array( 'section', 'page', 'global' ), true ) ? $req->get_param( 'type' ) : 'section';
		$els   = Data::tree( $req->get_param( 'elements' ) );
		if ( ! $els ) {
			return new \WP_Error( 'nitro_empty', 'Nothing to save', array( 'status' => 400 ) );
		}
		$id = wp_insert_post( array( 'post_type' => Templates::CPT, 'post_title' => $title ?: __( 'Untitled template', 'nitrobuilder' ), 'post_status' => 'publish' ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, '_nitro_data', wp_slash( wp_json_encode( array( 'v' => 1, 'elements' => $els, 'page' => Settings::page_defaults() ) ) ) );
		update_post_meta( $id, '_nitro_template_type', $type );
		return array( 'id' => $id, 'templates' => Templates::all() );
	}

	/**
	 * Delete template.
	 *
	 * @param \WP_REST_Request $req Request.
	 * @return array
	 */
	public static function delete_template( $req ) {
		if ( Templates::CPT === get_post_type( (int) $req['id'] ) ) {
			wp_delete_post( (int) $req['id'], true );
		}
		return array( 'templates' => Templates::all() );
	}
}
