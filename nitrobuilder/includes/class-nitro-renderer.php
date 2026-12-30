<?php
/**
 * Renders a document tree to HTML + CSS, and filters the_content on the frontend.
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Renderer.
 */
class Renderer {

	/** @var bool True while rendering for the editor canvas. */
	public static $editing = false;

	/** @var array Post ids whose CSS was already emitted. */
	public static $css_done = array();

	/** @var array */
	private $css = array();

	/** @var array */
	private $assets = array();

	/**
	 * Hook the frontend.
	 */
	public function hooks() {
		add_filter( 'the_content', array( $this, 'filter_content' ), 9 );
		add_filter( 'the_content', array( $this, 'restore_autop' ), 99 );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_filter( 'the_title', array( $this, 'maybe_hide_title' ), 10, 2 );
		add_shortcode( 'nitro_template', array( $this, 'shortcode_template' ) );
	}

	/**
	 * Is the current request a valid builder preview?
	 *
	 * @param int $post_id Post.
	 * @return bool
	 */
	public static function is_preview( $post_id ) {
		return isset( $_GET['nitro_preview'], $_GET['_wpnonce'] ) // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'nitro_preview_' . $post_id )
			&& current_user_can( 'edit_post', $post_id );
	}

	/**
	 * Load a stored document.
	 *
	 * @param int  $post_id Post id.
	 * @param bool $draft   Prefer draft.
	 * @return array|null
	 */
	public static function doc( $post_id, $draft = false ) {
		$raw = '';
		if ( $draft ) {
			$raw = get_post_meta( $post_id, '_nitro_data_draft', true );
		}
		if ( ! $raw ) {
			$raw = get_post_meta( $post_id, '_nitro_data', true );
		}
		if ( ! $raw ) {
			return null;
		}
		$d = json_decode( $raw, true );
		if ( ! is_array( $d ) || ! isset( $d['elements'] ) ) {
			return null;
		}
		$d['page'] = array_merge( Settings::page_defaults(), is_array( $d['page'] ?? null ) ? $d['page'] : array() );
		return $d;
	}

	/**
	 * Page settings for frontend decisions.
	 *
	 * @param int $post_id Post.
	 * @return array
	 */
	public static function page_settings( $post_id ) {
		$d = self::doc( $post_id, self::is_preview( $post_id ) );
		return $d ? $d['page'] : Settings::page_defaults();
	}

	/**
	 * Does the post render with the builder on the frontend?
	 *
	 * @param int $post_id Post.
	 * @return array|null Document.
	 */
	public static function frontend_doc( $post_id ) {
		if ( 'builder' === get_post_meta( $post_id, '_elementor_edit_mode', true ) ) {
			return null;
		}
		$d = self::doc( $post_id, self::is_preview( $post_id ) );
		return ( $d && ! empty( $d['elements'] ) ) ? $d : null;
	}

	/**
	 * Render a whole document.
	 *
	 * @param array $elements Sanitised tree.
	 * @return array html, css (by id), assets.
	 */
	public function render_document( array $elements ) {
		$this->css    = array();
		$this->assets = array( 'modules' => array(), 'libs' => array() );
		Style::$fonts = array();
		$html         = $this->elements( $elements );
		return array(
			'html'   => $html,
			'css'    => $this->css,
			'assets' => array(
				'modules' => array_keys( $this->assets['modules'] ),
				'libs'    => array_keys( $this->assets['libs'] ),
				'fonts'   => Style::$fonts,
			),
		);
	}

	/**
	 * Render a sibling list.
	 *
	 * @param array $els Elements.
	 * @return string
	 */
	public function elements( array $els ) {
		$h = '';
		foreach ( $els as $el ) {
			$h .= $this->element( $el );
		}
		return $h;
	}

	/**
	 * Replace {{post:title}} style dynamic tags in strings.
	 *
	 * @param mixed $v Value.
	 * @return mixed
	 */
	private function dyn( $v ) {
		if ( is_array( $v ) ) {
			foreach ( $v as $k => $x ) {
				$v[ $k ] = $this->dyn( $x );
			}
			return $v;
		}
		if ( ! is_string( $v ) || false === strpos( $v, '{{' ) ) {
			return $v;
		}
		return preg_replace_callback(
			'/\{\{(post|meta|acf|site|date):?([\w\-]*)\}\}/',
			function ( $m ) {
				$pid = get_the_ID();
				switch ( $m[1] ) {
					case 'post':
						$map = array( 'title' => get_the_title( $pid ), 'author' => get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $pid ) ), 'date' => get_the_date( '', $pid ), 'excerpt' => get_the_excerpt( $pid ), 'url' => get_permalink( $pid ) );
						return esc_html( (string) ( $map[ $m[2] ] ?? '' ) );
					case 'meta':
						return esc_html( (string) get_post_meta( $pid, $m[2], true ) );
					case 'acf':
						return function_exists( 'get_field' ) ? esc_html( (string) get_field( $m[2], $pid ) ) : '';
					case 'site':
						return esc_html( get_bloginfo( 'name' === $m[2] ? 'name' : 'description' ) );
					case 'date':
						return esc_html( wp_date( get_option( 'date_format' ) ) );
				}
				return '';
			},
			$v
		);
	}

	/**
	 * Render one element.
	 *
	 * @param array $el Element.
	 * @return string
	 */
	public function element( array $el ) {
		$mgr = Plugin::instance()->widgets;
		$id  = $el['id'];
		$s   = isset( $el['settings'] ) && is_array( $el['settings'] ) ? $el['settings'] : array();
		$sel = '.nitro-el-' . $id;

		if ( 'container' === $el['type'] ) {
			$w    = $mgr->get( 'container' );
			$s    = array_merge( $w->defaults(), $s );
			$tag  = in_array( $s['tag'], array( 'div', 'section', 'header', 'footer', 'main', 'article', 'aside', 'nav' ), true ) ? $s['tag'] : 'div';
			$attr = $this->wrapper( $id, $s, 'nitro-container ' . $w->classes( $s ), '' );
			if ( ! empty( $s['carousel'] ) ) {
				$this->assets['modules']['media'] = true;
				$attr                            .= ' data-nitro-js="carousel"';
			}
			$vid = '';
			if ( ! empty( $s['bg_video']['url'] ) ) {
				$vid = '<video class="nitro-bgvideo" src="' . esc_url( $s['bg_video']['url'] ) . '" autoplay muted loop playsinline aria-hidden="true"></video>';
			}
			$this->css[ $id ] = Style::build( $s, $w->all_controls(), $sel, $w->extra_css( $s, $sel ) );
			return '<' . $tag . $attr . '>' . $vid . $this->elements( $el['children'] ?? array() ) . '</' . $tag . '>';
		}

		$w = $mgr->get( $el['widget'] ?? '' );
		if ( ! $w ) {
			return '';
		}
		if ( ! $w->available() ) {
			return self::$editing ? '<div class="nitro-el nitro-widget nitro-el-' . esc_attr( $id ) . '" data-id="' . esc_attr( $id ) . '"><div class="nitro-notice">' . esc_html( sprintf( /* translators: %s plugin */ __( '%s is not active.', 'nitrobuilder' ), implode( ', ', array_map( array( Compat::class, 'label' ), $w->requires() ) ) ) ) . '</div></div>' : '';
		}
		$s = array_merge( $w->defaults(), $s );
		if ( ! self::$editing ) {
			$s = $this->dyn( $s );
		}
		$js = $w->js();
		foreach ( array_filter( explode( ',', $js ) ) as $j ) {
			$parts = explode( ':', $j );
			$this->assets['modules'][ $parts[0] ] = true;
		}
		foreach ( $w->libs() as $lib ) {
			$this->assets['libs'][ $lib ] = true;
		}
		$mods = $js ? implode( ' ', array_map( function ( $j ) {
			$p = explode( ':', $j );
			return end( $p );
		}, explode( ',', $js ) ) ) : '';
		$extra = $mods ? ' data-nitro-js="' . esc_attr( $mods ) . '" data-nitro-cfg="' . esc_attr( wp_json_encode( $w->js_config( $s ) ) ) . '"' : '';
		$attr  = $this->wrapper( $id, $s, 'nitro-widget nitro-widget-' . $w->name(), $extra );
		try {
			$inner = $w->render( $s, array( 'id' => $id, 'editing' => self::$editing ) );
		} catch ( \Throwable $e ) {
			$inner = self::$editing ? '<div class="nitro-notice">' . esc_html( $e->getMessage() ) . '</div>' : '';
		}
		$inner            = apply_filters( 'nitro/render/widget_output', $inner, $w, $s );
		$this->css[ $id ] = Style::build( $s, $w->all_controls(), $sel, $w->extra_css( $s, $sel ) );
		return '<div' . $attr . '><div class="nitro-widget-inner">' . $inner . '</div></div>';
	}

	/**
	 * Wrapper attributes shared by every element.
	 *
	 * @param string $id    Element id.
	 * @param array  $s     Settings.
	 * @param string $class Base classes.
	 * @param string $extra Extra raw attributes.
	 * @return string
	 */
	private function wrapper( $id, array $s, $class, $extra ) {
		$c = 'nitro-el nitro-el-' . $id . ' ' . $class;
		foreach ( array( '_hide_d' => 'nitro-hide-d', '_hide_t' => 'nitro-hide-t', '_hide_m' => 'nitro-hide-m', '_sticky' => 'nitro-sticky' ) as $k => $cl ) {
			if ( ! empty( $s[ $k ] ) ) {
				$c .= ' ' . $cl;
			}
		}
		if ( ! empty( $s['_hover'] ) ) {
			$c .= ' nitro-hover-' . sanitize_html_class( $s['_hover'] );
		}
		if ( ! empty( $s['_css_class'] ) ) {
			$c .= ' ' . implode( ' ', array_map( 'sanitize_html_class', explode( ' ', $s['_css_class'] ) ) );
		}
		$a = ' class="' . esc_attr( $c ) . '"';
		if ( ! empty( $s['_css_id'] ) ) {
			$a .= ' id="' . esc_attr( sanitize_html_class( $s['_css_id'] ) ) . '"';
		}
		if ( ! empty( $s['_anim'] ) ) {
			$a .= ' data-nitro-anim="' . esc_attr( $s['_anim'] ) . '" data-nitro-delay="' . (int) ( $s['_anim_delay'] ?? 0 ) . '" data-nitro-dur="' . (int) ( $s['_anim_dur'] ?? 800 ) . '"';
		}
		if ( ! empty( $s['_parallax'] ) ) {
			$a .= ' data-nitro-parallax="' . (float) $s['_parallax'] . '"';
		}
		if ( ! empty( $s['_lenis_prevent'] ) ) {
			$a .= ' data-lenis-prevent';
		}
		if ( self::$editing ) {
			$a .= ' data-id="' . esc_attr( $id ) . '"';
		}
		return $a . $extra;
	}

	/**
	 * the_content filter (priority 9: before shortcodes/wpautop/security plugins).
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public function filter_content( $content ) {
		static $busy = false;
		if ( $busy || is_feed() || doing_filter( 'get_the_excerpt' ) || self::$editing ) {
			return $content;
		}
		$post = get_post();
		if ( ! $post || ! in_array( $post->post_type, (array) Settings::get( 'post_types' ), true ) ) {
			return $content;
		}
		$doc = self::frontend_doc( $post->ID );
		if ( ! $doc ) {
			return $content;
		}
		$busy = true;
		$r    = $this->render_document( Data::tree( $doc['elements'] ) );
		$busy = false;
		Assets::require_assets( $r['assets'] );
		$style = '';
		if ( empty( self::$css_done[ $post->ID ] ) ) {
			self::$css_done[ $post->ID ] = true;
			$style                       = '<style id="nitro-css-' . (int) $post->ID . '">' . self::css_string( $r['css'], $doc['page'] ) . '</style>';
		}
		remove_filter( 'the_content', 'wpautop' );
		$html = '<div class="nitro-page" data-nitro="' . (int) $post->ID . '">' . $r['html'] . '</div>';
		return $style . preg_replace( '/>\s+</', '><', $html );
	}

	/**
	 * Restore wpautop after our filter removed it.
	 *
	 * @param string $c Content.
	 * @return string
	 */
	public function restore_autop( $c ) {
		if ( ! has_filter( 'the_content', 'wpautop' ) ) {
			add_filter( 'the_content', 'wpautop' );
		}
		return $c;
	}

	/**
	 * Combine css by id + page css.
	 *
	 * @param array $css  By id.
	 * @param array $page Page settings.
	 * @return string
	 */
	public static function css_string( array $css, array $page = array() ) {
		$out = implode( '', $css );
		if ( ! empty( $page['bg_color'] ) ) {
			$out .= 'body{background-color:' . $page['bg_color'] . '}';
		}
		if ( ! empty( $page['custom_css'] ) ) {
			$out .= Data::css( $page['custom_css'] );
		}
		return $out;
	}

	/**
	 * Body class.
	 *
	 * @param array $c Classes.
	 * @return array
	 */
	public function body_class( $c ) {
		if ( is_singular() && self::frontend_doc( get_queried_object_id() ) ) {
			$c[] = 'nitro-active';
		}
		return $c;
	}

	/**
	 * Hide the theme's page title on builder pages.
	 *
	 * @param string $title Title.
	 * @param int    $id    Post id.
	 * @return string
	 */
	public function maybe_hide_title( $title, $id = 0 ) {
		if ( is_admin() || ! is_singular() || ! in_the_loop() || ! is_main_query() || (int) $id !== (int) get_queried_object_id() ) {
			return $title;
		}
		$d = self::frontend_doc( $id );
		return ( $d && ! empty( $d['page']['hide_title'] ) && ! doing_filter( 'wp_head' ) ) ? '' : $title;
	}

	/**
	 * Render a saved template/global widget by id.
	 *
	 * @param int $id Template post id.
	 * @return string
	 */
	public function render_template( $id ) {
		$id = (int) $id;
		if ( ! $id || Templates::CPT !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
			return '';
		}
		$doc = self::doc( $id );
		if ( ! $doc ) {
			return '';
		}
		$saved = array( $this->css, $this->assets );
		$r     = $this->render_document( Data::tree( $doc['elements'] ) );
		$this->css    = $saved[0];
		$this->assets = $saved[1];
		Assets::require_assets( $r['assets'] );
		return '<style>' . self::css_string( $r['css'] ) . '</style><div class="nitro-tpl">' . $r['html'] . '</div>';
	}

	/**
	 * [nitro_template id=""].
	 *
	 * @param array $a Atts.
	 * @return string
	 */
	public function shortcode_template( $a ) {
		$a = shortcode_atts( array( 'id' => 0 ), $a );
		return $this->render_template( (int) $a['id'] );
	}
}
