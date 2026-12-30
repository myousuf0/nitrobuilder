<?php
/**
 * Full-screen standalone editor: index.php?nitro-editor=ID&_wpnonce=...
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Editor bootstrap.
 */
class Editor {

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'maybe_boot' ), 1 );
		add_action( 'admin_bar_menu', array( __CLASS__, 'admin_bar' ), 90 );
		add_filter( 'page_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		add_filter( 'post_row_actions', array( __CLASS__, 'row_action' ), 10, 2 );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'gutenberg_button' ) );
	}

	/**
	 * Is the post type editable with the builder?
	 *
	 * @param string $type Post type.
	 * @return bool
	 */
	public static function supports( $type ) {
		return Templates::CPT === $type || in_array( $type, (array) Settings::get( 'post_types' ), true );
	}

	/**
	 * Editor URL.
	 *
	 * @param int $id Post id.
	 * @return string
	 */
	public static function url( $id ) {
		return wp_nonce_url( admin_url( 'index.php?nitro-editor=' . (int) $id ), 'nitro_edit_' . (int) $id );
	}

	/**
	 * Row action.
	 *
	 * @param array    $actions Actions.
	 * @param \WP_Post $post    Post.
	 * @return array
	 */
	public static function row_action( $actions, $post ) {
		if ( self::supports( $post->post_type ) && current_user_can( 'edit_post', $post->ID ) ) {
			$actions['nitro'] = '<a href="' . esc_url( self::url( $post->ID ) ) . '">' . esc_html__( 'Edit with NitroBuilder', 'nitrobuilder' ) . '</a>';
		}
		return $actions;
	}

	/**
	 * Admin bar shortcut on the frontend.
	 *
	 * @param \WP_Admin_Bar $bar Bar.
	 */
	public static function admin_bar( $bar ) {
		if ( is_admin() || ! is_singular() ) {
			return;
		}
		$id = get_queried_object_id();
		if ( $id && self::supports( get_post_type( $id ) ) && current_user_can( 'edit_post', $id ) ) {
			$bar->add_node( array( 'id' => 'nitro-edit', 'title' => esc_html__( 'Edit with NitroBuilder', 'nitrobuilder' ), 'href' => self::url( $id ) ) );
		}
	}

	/**
	 * "Edit with NitroBuilder" button inside Gutenberg.
	 */
	public static function gutenberg_button() {
		$id = (int) get_the_ID();
		if ( ! $id || ! self::supports( get_post_type( $id ) ) ) {
			return;
		}
		wp_enqueue_script( 'nitro-gutenberg', NITRO_URL . 'assets/js/gutenberg.js', array( 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components' ), NITRO_VERSION, true );
		wp_localize_script( 'nitro-gutenberg', 'NitroGB', array( 'url' => self::url( $id ), 'label' => __( 'Edit with NitroBuilder', 'nitrobuilder' ) ) );
	}

	/**
	 * Render the editor shell and exit.
	 */
	public static function maybe_boot() {
		if ( ! isset( $_GET['nitro-editor'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$id = absint( $_GET['nitro-editor'] ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $id || ! current_user_can( 'edit_post', $id ) || ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'nitro_edit_' . $id ) ) {
			wp_die( esc_html__( 'You are not allowed to edit this item.', 'nitrobuilder' ), 403 );
		}
		$post = get_post( $id );
		if ( ! $post || ! self::supports( $post->post_type ) ) {
			wp_die( esc_html__( 'This post type is not enabled for NitroBuilder.', 'nitrobuilder' ) );
		}
		do_action( 'nitro/editor/boot', $post );

		wp_enqueue_media( array( 'post' => $id ) );
		$js = array( 'core', 'controls', 'ui' );
		wp_register_style( 'nitro-editor', NITRO_URL . 'assets/css/editor.css', array(), NITRO_VERSION );
		wp_enqueue_style( 'nitro-editor' );
		$prev = array( 'jquery', 'media-editor' );
		foreach ( $js as $n ) {
			wp_enqueue_script( 'nitro-editor-' . $n, NITRO_URL . 'assets/js/editor-' . $n . '.js', $prev, NITRO_VERSION, true );
			$prev = array( 'nitro-editor-' . $n );
		}
		$mods = array();
		foreach ( glob( NITRO_PATH . 'assets/js/modules/*.js' ) as $f ) {
			$mods[] = NITRO_URL . 'assets/js/modules/' . basename( $f );
		}
		$cfg = array(
			'postId'       => $id,
			'title'        => $post->post_title,
			'isTemplate'   => Templates::CPT === $post->post_type,
			'tplType'      => Templates::CPT === $post->post_type ? ( get_post_meta( $id, '_nitro_template_type', true ) ?: 'section' ) : '',
			'conditions'   => Templates::CPT === $post->post_type ? array_values( (array) get_post_meta( $id, '_nitro_conditions', true ) ) : array(),
			'rules'        => class_exists( '\\Nitro\\Theme_Builder' ) ? \Nitro\Theme_Builder::rules() : array(),
			'rest'         => esc_url_raw( rest_url( Rest::NS . '/' ) ),
			'nonce'        => wp_create_nonce( 'wp_rest' ),
			'exitUrl'      => Templates::CPT === $post->post_type ? admin_url( 'admin.php?page=nitrobuilder' ) : get_edit_post_link( $id, 'raw' ),
			'viewUrl'      => get_permalink( $id ),
			'frontendCss'  => Assets::url( 'css/frontend.css' ) . '?v=' . NITRO_VERSION,
			'canvasCss'    => NITRO_URL . 'assets/css/canvas.css?v=' . NITRO_VERSION,
			'frontendJs'   => Assets::url( 'js/frontend.js' ) . '?v=' . NITRO_VERSION,
			'moduleJs'     => $mods,
			'icons'        => Icons::all(),
			'settings'     => Settings::all(),
			'canManage'    => current_user_can( 'manage_options' ),
			'breakpoints'  => array( 'tablet' => Style::TABLET, 'mobile' => Style::MOBILE ),
			'siteName'     => get_bloginfo( 'name' ),
			'i18n'         => array( 'saved' => __( 'Saved', 'nitrobuilder' ), 'published' => __( 'Published', 'nitrobuilder' ) ),
		);
		wp_add_inline_script( 'nitro-editor-core', 'window.NitroConfig=' . wp_json_encode( $cfg ) . ';', 'before' );

		nocache_headers();
		header( 'Content-Type: text/html; charset=' . get_option( 'blog_charset' ) );
		include NITRO_PATH . 'views/editor.php';
		exit;
	}
}
