<?php
/**
 * nitro_template custom post type: saved sections, pages and global widgets.
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Templates CPT.
 */
class Templates {

	const CPT = 'nitro_template';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'register_cpt' ) );
	}

	/**
	 * Register CPT (not public; managed from NitroBuilder menu).
	 */
	public static function register_cpt() {
		register_post_type(
			self::CPT,
			array(
				'labels'              => array(
					'name'          => __( 'Saved Templates', 'nitrobuilder' ),
					'singular_name' => __( 'Template', 'nitrobuilder' ),
				),
				'public'              => false,
				'show_ui'             => true,
				'show_in_menu'        => 'nitrobuilder',
				'show_in_rest'        => false,
				'exclude_from_search' => true,
				'supports'            => array( 'title' ),
				'capability_type'     => 'post',
				'capabilities'        => array( 'create_posts' => 'do_not_allow' ), // Created from the Theme Builder dashboard.
				'map_meta_cap'        => true,
			)
		);
	}

	/**
	 * List user templates for the editor.
	 *
	 * @return array
	 */
	public static function all() {
		$out = array();
		foreach ( get_posts( array( 'post_type' => self::CPT, 'numberposts' => 200, 'post_status' => 'publish', 'meta_query' => array( 'relation' => 'OR', array( 'key' => '_nitro_template_type', 'value' => array( 'header', 'footer' ), 'compare' => 'NOT IN' ), array( 'key' => '_nitro_template_type', 'compare' => 'NOT EXISTS' ) ) ) ) as $p ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			$d     = Renderer::doc( $p->ID );
			$out[] = array(
				'id'    => $p->ID,
				'title' => $p->post_title,
				'type'  => get_post_meta( $p->ID, '_nitro_template_type', true ) ?: 'section',
				'data'  => $d ? $d['elements'] : array(),
			);
		}
		return $out;
	}
}
