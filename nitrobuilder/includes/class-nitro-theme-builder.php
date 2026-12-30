<?php
/**
 * Theme Builder: header / footer templates with display conditions that work on any theme.
 *
 * Strategies (setting "theme.mode"):
 *  - hooks:  classic themes → replace get_header()/get_footer() output; block themes → replace header/footer template parts.
 *  - inject: leave the theme's markup alone, hide its header/footer with CSS and print ours (best for very structured themes).
 *  - auto:   "inject" for known heavy themes (WoodMart, Flatsome, Avada, Divi…), "hooks" otherwise.
 * Pages can also use the "canvas" layout, which bypasses the theme template entirely.
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Theme Builder.
 */
class Theme_Builder {

	const COND = '_nitro_conditions';
	const TYPE = '_nitro_template_type';

	/**
	 * Template types that are displayed automatically by conditions.
	 *
	 * @var string[]
	 */
	const AUTO_TYPES = array( 'header', 'footer' );

	/**
	 * Themes with deep wrapper/JS structure where replacing header.php is risky.
	 *
	 * @var string[]
	 */
	const HEAVY = array( 'woodmart', 'flatsome', 'avada', 'divi', 'enfold', 'bridge', 'the7', 'the7-dt', 'jupiterx', 'salient', 'x', 'porto', 'kallyas', 'betheme', 'impreza', 'rehub-theme', 'newspaper', 'xstore', 'shoptimizer', 'martfury', 'electro', 'bricks', 'oxygen' );

	/**
	 * Per-request caches.
	 *
	 * @var array
	 */
	private static $active = array();
	private static $html   = array();
	private static $took   = array( 'header' => false, 'footer' => false );
	private static $mode   = 'hooks';

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'routes' ) );
		add_filter( 'theme_page_templates', array( __CLASS__, 'page_templates' ) );
		add_filter( 'template_include', array( __CLASS__, 'template_include' ), 99 );
		add_action( 'wp', array( __CLASS__, 'setup' ), 5 );
		add_filter( 'body_class', array( __CLASS__, 'body_class' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 21 );
	}

	/* ------------------------------------------------------------------ conditions */

	/**
	 * Available condition rules => label.
	 *
	 * @return array
	 */
	public static function rules() {
		$r = array(
			'all'        => __( 'Entire site', 'nitrobuilder' ),
			'front'      => __( 'Front page', 'nitrobuilder' ),
			'blog'       => __( 'Blog (posts page)', 'nitrobuilder' ),
			'singular'   => __( 'All singular (pages, posts, products…)', 'nitrobuilder' ),
			'archive'    => __( 'All archives', 'nitrobuilder' ),
			'search'     => __( 'Search results', 'nitrobuilder' ),
			'404'        => __( '404 page', 'nitrobuilder' ),
			'author'     => __( 'Author archives', 'nitrobuilder' ),
			'logged_in'  => __( 'Logged-in users', 'nitrobuilder' ),
			'logged_out' => __( 'Logged-out visitors', 'nitrobuilder' ),
		);
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $pt ) {
			if ( 'attachment' === $pt->name ) {
				continue;
			}
			/* translators: %s post type label */
			$r[ 'singular:' . $pt->name ] = sprintf( __( 'Single: %s', 'nitrobuilder' ), $pt->labels->singular_name );
			if ( $pt->has_archive || 'post' === $pt->name ) {
				/* translators: %s post type label */
				$r[ 'archive:' . $pt->name ] = sprintf( __( 'Archive: %s', 'nitrobuilder' ), $pt->labels->name );
			}
		}
		foreach ( get_taxonomies( array( 'public' => true ), 'objects' ) as $tx ) {
			/* translators: %s taxonomy label */
			$r[ 'tax:' . $tx->name ] = sprintf( __( 'Taxonomy: %s', 'nitrobuilder' ), $tx->labels->name );
		}
		if ( class_exists( 'WooCommerce' ) ) {
			$r['woo_shop']     = __( 'WooCommerce: Shop page', 'nitrobuilder' );
			$r['woo_cart']     = __( 'WooCommerce: Cart', 'nitrobuilder' );
			$r['woo_checkout'] = __( 'WooCommerce: Checkout', 'nitrobuilder' );
			$r['woo_account']  = __( 'WooCommerce: My account', 'nitrobuilder' );
		}
		$r['post'] = __( 'Specific post/page IDs (comma separated)', 'nitrobuilder' );
		if ( Compat::is_active( 'wpml' ) || Compat::is_active( 'polylang' ) ) {
			$r['lang'] = __( 'Language code (e.g. en, fr)', 'nitrobuilder' );
		}
		return apply_filters( 'nitro/theme_builder/rules', $r );
	}

	/**
	 * Current language code (WPML / Polylang / locale).
	 *
	 * @return string
	 */
	private static function lang() {
		if ( function_exists( 'pll_current_language' ) ) {
			return (string) pll_current_language();
		}
		if ( defined( 'ICL_SITEPRESS_VERSION' ) ) {
			return (string) apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		}
		return substr( get_locale(), 0, 2 );
	}

	/**
	 * Does one rule match the current request?
	 *
	 * @param string $rule  Rule key.
	 * @param string $value Optional value.
	 * @return bool
	 */
	private static function match( $rule, $value = '' ) {
		switch ( $rule ) {
			case 'all':
				return true;
			case 'front':
				return is_front_page();
			case 'blog':
				return is_home();
			case 'singular':
				return is_singular();
			case 'archive':
				return is_archive() || is_home() || is_search();
			case 'search':
				return is_search();
			case '404':
				return is_404();
			case 'author':
				return is_author();
			case 'logged_in':
				return is_user_logged_in();
			case 'logged_out':
				return ! is_user_logged_in();
			case 'woo_shop':
				return function_exists( 'is_shop' ) && is_shop();
			case 'woo_cart':
				return function_exists( 'is_cart' ) && is_cart();
			case 'woo_checkout':
				return function_exists( 'is_checkout' ) && is_checkout();
			case 'woo_account':
				return function_exists( 'is_account_page' ) && is_account_page();
			case 'post':
				$ids = array_filter( array_map( 'absint', explode( ',', (string) $value ) ) );
				return is_singular() && in_array( (int) get_queried_object_id(), $ids, true );
			case 'lang':
				return '' !== $value && strtolower( self::lang() ) === strtolower( $value );
		}
		if ( 0 === strpos( $rule, 'singular:' ) ) {
			return is_singular( substr( $rule, 9 ) );
		}
		if ( 0 === strpos( $rule, 'archive:' ) ) {
			$pt = substr( $rule, 8 );
			return 'post' === $pt ? is_home() || is_category() || is_tag() || is_date() : is_post_type_archive( $pt );
		}
		if ( 0 === strpos( $rule, 'tax:' ) ) {
			$tx = substr( $rule, 4 );
			if ( 'category' === $tx ) {
				return is_category();
			}
			if ( 'post_tag' === $tx ) {
				return is_tag();
			}
			return is_tax( $tx );
		}
		return false;
	}

	/**
	 * Specificity (higher wins when several templates match).
	 *
	 * @param string $rule Rule.
	 * @return int
	 */
	private static function score( $rule ) {
		if ( 'post' === $rule ) {
			return 10;
		}
		if ( in_array( $rule, array( 'front', 'blog', 'woo_shop', 'woo_cart', 'woo_checkout', 'woo_account' ), true ) ) {
			return 8;
		}
		if ( false !== strpos( $rule, ':' ) ) {
			return 6;
		}
		if ( in_array( $rule, array( 'lang', 'logged_in', 'logged_out' ), true ) ) {
			return 2;
		}
		return 'all' === $rule ? 1 : 4;
	}

	/**
	 * Evaluate a template's conditions. Returns 0 when it does not apply, otherwise a specificity score.
	 *
	 * @param array $conds Conditions.
	 * @return int
	 */
	public static function evaluate( $conds ) {
		if ( ! $conds || ! is_array( $conds ) ) {
			return 0;
		}
		$best = 0;
		foreach ( $conds as $c ) {
			if ( ( $c['type'] ?? 'include' ) === 'exclude' && self::match( $c['rule'] ?? '', $c['value'] ?? '' ) ) {
				return 0;
			}
		}
		foreach ( $conds as $c ) {
			if ( ( $c['type'] ?? 'include' ) === 'include' && self::match( $c['rule'] ?? '', $c['value'] ?? '' ) ) {
				$best = max( $best, self::score( $c['rule'] ) );
			}
		}
		return $best;
	}

	/**
	 * Sanitize conditions from user input.
	 *
	 * @param mixed $in Raw.
	 * @return array
	 */
	public static function sanitize_conditions( $in ) {
		$out   = array();
		$rules = self::rules();
		foreach ( array_slice( is_array( $in ) ? $in : array(), 0, 30 ) as $c ) {
			$rule = isset( $c['rule'] ) ? (string) $c['rule'] : '';
			if ( ! isset( $rules[ $rule ] ) ) {
				continue;
			}
			$out[] = array(
				'type'  => isset( $c['type'] ) && 'exclude' === $c['type'] ? 'exclude' : 'include',
				'rule'  => $rule,
				'value' => in_array( $rule, array( 'post', 'lang' ), true ) ? sanitize_text_field( (string) ( $c['value'] ?? '' ) ) : '',
			);
		}
		return $out;
	}

	/**
	 * Human summary of conditions.
	 *
	 * @param array $conds Conditions.
	 * @return string
	 */
	public static function summary( $conds ) {
		if ( ! $conds ) {
			return __( 'Not displayed anywhere', 'nitrobuilder' );
		}
		$rules = self::rules();
		$out   = array();
		foreach ( $conds as $c ) {
			$l = $rules[ $c['rule'] ] ?? $c['rule'];
			if ( ! empty( $c['value'] ) ) {
				$l .= ': ' . $c['value'];
			}
			$out[] = ( 'exclude' === $c['type'] ? '− ' : '+ ' ) . $l;
		}
		return implode( ', ', $out );
	}

	/* ------------------------------------------------------------------ template lookup */

	/**
	 * Is this request an authorised template preview (draft shown in the front end)?
	 *
	 * @param int $id Template id.
	 * @return bool
	 */
	public static function previewing( $id ) {
		return isset( $_GET['nitro_tpl_preview'], $_GET['_wpnonce'] ) // phpcs:ignore WordPress.Security.NonceVerification
			&& (int) $_GET['nitro_tpl_preview'] === (int) $id // phpcs:ignore WordPress.Security.NonceVerification
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'nitro_tpl_preview_' . (int) $id )
			&& current_user_can( 'edit_post', (int) $id );
	}

	/**
	 * Active template id for a type (0 when none).
	 *
	 * @param string $type header|footer.
	 * @return int
	 */
	public static function active( $type ) {
		if ( isset( self::$active[ $type ] ) ) {
			return self::$active[ $type ];
		}
		$found = 0;
		if ( isset( $_GET['nitro_tpl_preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$pid = (int) $_GET['nitro_tpl_preview']; // phpcs:ignore WordPress.Security.NonceVerification
			if ( Templates::CPT === get_post_type( $pid ) && get_post_meta( $pid, self::TYPE, true ) === $type && self::previewing( $pid ) ) {
				return ( self::$active[ $type ] = $pid );
			}
		}
		$best = 0;
		foreach ( self::all( $type, array( 'publish' ) ) as $p ) {
			$s = self::evaluate( (array) get_post_meta( $p->ID, self::COND, true ) );
			if ( $s && ( $s > $best || ( $s === $best && $p->ID > $found ) ) ) {
				$best  = $s;
				$found = $p->ID;
			}
		}
		return ( self::$active[ $type ] = (int) apply_filters( 'nitro/theme_builder/active', $found, $type ) );
	}

	/**
	 * Templates of one type.
	 *
	 * @param string $type     Type (empty = all types).
	 * @param array  $statuses Post statuses.
	 * @return \WP_Post[]
	 */
	public static function all( $type = '', $statuses = array( 'publish', 'draft', 'pending', 'private' ) ) {
		$args = array(
			'post_type'        => Templates::CPT,
			'post_status'      => $statuses,
			'numberposts'      => 200,
			'suppress_filters' => true,
			'orderby'          => 'modified',
			'order'            => 'DESC',
		);
		if ( $type ) {
			$args['meta_key']   = self::TYPE; // phpcs:ignore WordPress.DB.SlowDBQuery
			$args['meta_value'] = $type; // phpcs:ignore WordPress.DB.SlowDBQuery
		}
		return get_posts( $args );
	}

	/**
	 * Does the current request use any header/footer template (for asset loading)?
	 *
	 * @return bool
	 */
	public static function has_parts() {
		return ! is_admin() && ( self::active( 'header' ) || self::active( 'footer' ) );
	}

	/* ------------------------------------------------------------------ rendering */

	/**
	 * Rendered header/footer markup (cached per request).
	 *
	 * @param string $type header|footer.
	 * @return string
	 */
	public static function part( $type ) {
		if ( isset( self::$html[ $type ] ) ) {
			return self::$html[ $type ];
		}
		self::$html[ $type ] = '';
		$id                  = self::active( $type );
		if ( ! $id ) {
			return '';
		}
		$doc = Renderer::doc( $id, self::previewing( $id ) );
		if ( ! $doc || empty( $doc['elements'] ) ) {
			return '';
		}
		$page = array_merge( Settings::page_defaults(), (array) $doc['page'] );
		$r    = Plugin::instance()->renderer->render_document( Data::tree( $doc['elements'] ) );
		Assets::require_assets( $r['assets'] );
		$css = implode( '', $r['css'] ) . ( $page['custom_css'] ? Data::css( $page['custom_css'] ) : '' );
		$cls = 'nitro-tpl nitro-tpl-' . $type;
		$cfg = array();
		if ( 'header' === $type ) {
			$cls .= $page['hdr_sticky'] ? ' nitro-hdr-sticky' : '';
			$cls .= $page['hdr_overlay'] ? ' nitro-hdr-overlay' : '';
			$cls .= $page['hdr_hide'] ? ' nitro-hdr-hide' : '';
			$cfg  = array(
				'sticky'  => (bool) $page['hdr_sticky'],
				'overlay' => (bool) $page['hdr_overlay'],
				'hide'    => (bool) $page['hdr_hide'],
			);
		}
		if ( 'hooks' === self::$mode && ! ( self::$took['header'] && self::$took['footer'] ) ) {
			$cls .= ' nitro-bleed';
		}
		if ( 'inject' === self::$mode ) {
			$cls .= ' nitro-bleed';
		}
		$tag  = 'header' === $type ? 'header' : 'footer';
		$html = '<style id="nitro-css-tpl-' . (int) $id . '">' . $css . '</style><' . $tag . ' class="' . esc_attr( $cls ) . '" data-nitro-tpl="' . (int) $id . '" data-nitro-js="header" data-nitro-cfg="' . esc_attr( wp_json_encode( $cfg ) ) . '">' . preg_replace( '/>\s+</', '><', $r['html'] ) . '</' . $tag . '>';
		/**
		 * Filter the final header/footer markup.
		 *
		 * @param string $html Markup.
		 * @param string $type header|footer.
		 * @param int    $id   Template id.
		 */
		self::$html[ $type ] = (string) apply_filters( 'nitro/theme_builder/part_html', $html, $type, $id );
		return self::$html[ $type ];
	}

	/**
	 * Echo a part (used by canvas.php).
	 *
	 * @param string $type header|footer.
	 */
	public static function print_part( $type ) {
		self::$took[ $type ] = true;
		echo self::part( $type ); // phpcs:ignore WordPress.Security.EscapeOutput -- built from sanitised, escaped widget output.
	}

	/* ------------------------------------------------------------------ front-end wiring */

	/**
	 * Effective mode.
	 *
	 * @return string hooks|inject
	 */
	public static function mode() {
		$m = Settings::get( 'theme.mode', 'auto' );
		if ( 'hooks' === $m || 'inject' === $m ) {
			return $m;
		}
		$slug = get_template();
		return in_array( $slug, self::HEAVY, true ) ? 'inject' : 'hooks';
	}

	/**
	 * Decide how to place header/footer for this request.
	 */
	public static function setup() {
		if ( is_admin() || wp_doing_ajax() || is_feed() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || is_robots() ) {
			return;
		}
		if ( 'canvas' === self::layout() ) {
			return; // canvas.php prints parts itself.
		}
		if ( ! self::active( 'header' ) && ! self::active( 'footer' ) ) {
			return;
		}
		self::$mode = self::mode();
		if ( 'inject' === self::$mode ) {
			add_action( 'wp_head', array( __CLASS__, 'hide_css' ), 99 );
			add_action( 'wp_body_open', array( __CLASS__, 'inject_header' ), 1 );
			add_action( 'wp_footer', array( __CLASS__, 'late_header' ), 0 );
			add_action( 'wp_footer', array( __CLASS__, 'inject_footer' ), 1 );
			return;
		}
		add_action( 'get_header', array( __CLASS__, 'take_header' ), 0 );
		add_action( 'get_footer', array( __CLASS__, 'take_footer' ), 0 );
		add_filter( 'render_block', array( __CLASS__, 'block_part' ), 10, 2 );
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			add_action( 'wp_head', array( __CLASS__, 'hide_css' ), 99 );
		}
	}

	/**
	 * Classic theme: header.
	 *
	 * @param string|null $name Header name.
	 */
	public static function take_header( $name = null ) {
		$html = self::part( 'header' );
		if ( '' === $html || self::$took['header'] ) {
			return;
		}
		self::$took['header'] = true;
		self::part( 'footer' ); // Render now so its assets are enqueued before wp_head().
		self::doc_open();
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput
		self::discard( 'header', $name );
	}

	/**
	 * Classic theme: footer.
	 *
	 * @param string|null $name Footer name.
	 */
	public static function take_footer( $name = null ) {
		$html = self::part( 'footer' );
		if ( '' === $html || self::$took['footer'] ) {
			return;
		}
		self::$took['footer'] = true;
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput
		wp_footer();
		echo '</body></html>';
		self::discard( 'footer', $name );
	}

	/**
	 * Run the theme's own header/footer file and throw its output away.
	 *
	 * @param string      $which header|footer.
	 * @param string|null $name  Part name.
	 */
	private static function discard( $which, $name ) {
		$t = array();
		if ( '' !== (string) $name ) {
			$t[] = $which . '-' . $name . '.php';
		}
		$t[] = $which . '.php';
		ob_start();
		locate_template( $t, true, false );
		ob_end_clean();
	}

	/**
	 * Everything up to and including <body>.
	 */
	private static function doc_open() {
		echo '<!DOCTYPE html><html ';
		language_attributes();
		echo '><head><meta charset="';
		bloginfo( 'charset' );
		echo '"><meta name="viewport" content="width=device-width, initial-scale=1">';
		wp_head();
		echo '</head><body ';
		body_class();
		echo '>';
		if ( function_exists( 'wp_body_open' ) ) {
			wp_body_open();
		}
	}

	/**
	 * Block themes: swap header / footer template parts.
	 *
	 * @param string $html  Block html.
	 * @param array  $block Block.
	 * @return string
	 */
	public static function block_part( $html, $block ) {
		if ( 'core/template-part' !== ( $block['blockName'] ?? '' ) ) {
			return $html;
		}
		$area = $block['attrs']['area'] ?? '';
		$slug = $block['attrs']['slug'] ?? '';
		foreach ( self::AUTO_TYPES as $t ) {
			if ( $t === $area || $t === $slug || 0 === strpos( (string) $slug, $t . '-' ) ) {
				$p = self::part( $t );
				if ( '' !== $p ) {
					self::$took[ $t ] = true;
					return $p;
				}
			}
		}
		return $html;
	}

	/**
	 * Inject mode: header right after <body>.
	 */
	public static function inject_header() {
		if ( self::$took['header'] ) {
			return;
		}
		$h = self::part( 'header' );
		if ( '' !== $h ) {
			self::$took['header'] = true;
			echo $h; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	/**
	 * Inject mode: themes that never call wp_body_open() – print late and move to the top.
	 */
	public static function late_header() {
		if ( self::$took['header'] ) {
			return;
		}
		$h = self::part( 'header' );
		if ( '' === $h ) {
			return;
		}
		self::$took['header'] = true;
		echo '<div id="nitro-late-header">' . $h . '</div><script>(function(){var w=document.getElementById("nitro-late-header");if(w&&document.body){while(w.firstChild){document.body.insertBefore(w.firstChild,document.body.firstChild);}w.remove();}})();</script>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	/**
	 * Inject mode: footer at the end of the page.
	 */
	public static function inject_footer() {
		if ( self::$took['footer'] ) {
			return;
		}
		$f = self::part( 'footer' );
		if ( '' !== $f ) {
			self::$took['footer'] = true;
			echo $f; // phpcs:ignore WordPress.Security.EscapeOutput
		}
	}

	/**
	 * Known selectors of theme header/footer elements.
	 *
	 * @param string $which header|footer.
	 * @return array
	 */
	public static function theme_selectors( $which ) {
		$map = array(
			'header' => array( '#masthead', 'header.site-header', '.site-header', '#site-header', '#header', 'header#header', '.main-header', '#main-header', '.whb-header', '.wd-header-wrapper', '.fusion-header-wrapper', '#top-header-wrapper', '.header-wrapper', 'header.header', '.nv-header', '.ast-desktop-header', '.ct-header', 'header.wp-block-template-part', '.et-l--header', '#masthead-wrap', '.td-header-wrap', '.tdb-header', '.header-main', '.site-header-wrapper' ),
			'footer' => array( '#colophon', 'footer.site-footer', '.site-footer', '#site-footer', '#footer', 'footer#footer', '.footer-container', '.wd-footer', '.copyrights-wrapper', '#main-footer', '.fusion-footer', 'footer.footer', 'footer.wp-block-template-part', '.et-l--footer', '.td-footer-wrap', '.tdb-footer', '.footer-wrapper', '.site-footer-wrapper', '#footer-widgets' ),
		);
		$sel = $map[ $which ];
		return apply_filters( 'nitro/theme_builder/selectors', $sel, $which );
	}

	/**
	 * CSS that hides the theme's header / footer when a Nitro one replaces it.
	 */
	public static function hide_css() {
		$css = '';
		foreach ( array( 'header', 'footer' ) as $w ) {
			if ( ! self::part( $w ) ) {
				continue;
			}
			$sel = array_map(
				function ( $s ) {
					return $s . ':not(.nitro-tpl):not([data-nitro-tpl])';
				},
				self::theme_selectors( $w )
			);
			$css .= implode( ',', $sel ) . '{display:none!important}';
		}
		$custom = (string) Settings::get( 'theme.selectors', '' );
		if ( $custom && $css ) {
			$css .= implode( ',', array_map( function ( $s ) { return $s . ':not(.nitro-tpl)'; }, array_filter( array_map( 'trim', explode( "\n", $custom ) ) ) ) ) . '{display:none!important}';
		}
		if ( $css ) {
			echo '<style id="nitro-hide-theme">' . $css . '</style>'; // phpcs:ignore WordPress.Security.EscapeOutput -- selectors validated in Settings::selectors().
		}
	}

	/**
	 * Load base assets when a header/footer is used on a non-Nitro page.
	 */
	public static function enqueue() {
		if ( self::has_parts() || 'canvas' === self::layout() ) {
			Assets::base();
		}
	}

	/**
	 * Body classes.
	 *
	 * @param array $c Classes.
	 * @return array
	 */
	public static function body_class( $c ) {
		if ( is_admin() ) {
			return $c;
		}
		if ( self::active( 'header' ) ) {
			$c[] = 'nitro-has-header';
		}
		if ( self::active( 'footer' ) ) {
			$c[] = 'nitro-has-footer';
		}
		$l = self::layout();
		if ( 'default' !== $l ) {
			$c[] = 'nitro-layout-' . $l;
		}
		$c[] = 'nitro-theme-' . sanitize_html_class( get_template() );
		return $c;
	}

	/* ------------------------------------------------------------------ page layouts */

	/**
	 * Layout of the current singular request.
	 *
	 * @return string default|full|canvas
	 */
	public static function layout() {
		static $cache = null;
		if ( null !== $cache && ! is_customize_preview() ) {
			return $cache;
		}
		$cache = 'default';
		if ( ! is_singular() ) {
			return $cache;
		}
		$id  = (int) get_queried_object_id();
		$tpl = get_page_template_slug( $id );
		if ( 'nitro-canvas.php' === $tpl ) {
			return ( $cache = 'canvas' );
		}
		if ( 'nitro-full.php' === $tpl ) {
			return ( $cache = 'full' );
		}
		$doc = Renderer::frontend_doc( $id );
		if ( $doc && ! empty( $doc['page']['layout'] ) && in_array( $doc['page']['layout'], array( 'full', 'canvas' ), true ) ) {
			$cache = $doc['page']['layout'];
		}
		return $cache;
	}

	/**
	 * Add our layouts to the Page Attributes dropdown.
	 *
	 * @param array $t Templates.
	 * @return array
	 */
	public static function page_templates( $t ) {
		$t['nitro-full.php']   = __( 'NitroBuilder – Full width (theme header & footer)', 'nitrobuilder' );
		$t['nitro-canvas.php'] = __( 'NitroBuilder – Canvas (no theme header/footer)', 'nitrobuilder' );
		return $t;
	}

	/**
	 * Use the blank canvas template.
	 *
	 * @param string $template Template path.
	 * @return string
	 */
	public static function template_include( $template ) {
		if ( is_singular() && 'canvas' === self::layout() ) {
			$file = NITRO_PATH . 'views/canvas.php';
			if ( file_exists( $file ) ) {
				return $file;
			}
		}
		return $template;
	}

	/* ------------------------------------------------------------------ REST (dashboard) */

	/**
	 * Routes.
	 */
	public static function routes() {
		$adm = function () {
			return current_user_can( 'manage_options' );
		};
		register_rest_route( Rest::NS, '/theme/templates', array(
			array( 'methods' => 'GET', 'callback' => array( __CLASS__, 'r_list' ), 'permission_callback' => $adm ),
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'r_create' ), 'permission_callback' => $adm ),
		) );
		register_rest_route( Rest::NS, '/theme/templates/(?P<id>\d+)', array(
			array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'r_update' ), 'permission_callback' => $adm ),
			array( 'methods' => 'DELETE', 'callback' => array( __CLASS__, 'r_delete' ), 'permission_callback' => $adm ),
		) );
		register_rest_route( Rest::NS, '/theme/settings', array( 'methods' => 'POST', 'callback' => array( __CLASS__, 'r_settings' ), 'permission_callback' => $adm ) );
	}

	/**
	 * Row for the dashboard / editor.
	 *
	 * @param \WP_Post $p Post.
	 * @return array
	 */
	public static function row( $p ) {
		$type  = get_post_meta( $p->ID, self::TYPE, true ) ?: 'section';
		$conds = (array) get_post_meta( $p->ID, self::COND, true );
		return array(
			'id'         => $p->ID,
			'title'      => $p->post_title ?: __( '(no title)', 'nitrobuilder' ),
			'type'       => $type,
			'status'     => $p->post_status,
			'conditions' => array_values( $conds ),
			'summary'    => in_array( $type, self::AUTO_TYPES, true ) ? self::summary( $conds ) : '',
			'edit'       => Editor::url( $p->ID ),
			'modified'   => mysql2date( get_option( 'date_format' ), $p->post_modified ),
		);
	}

	/**
	 * Starter presets.
	 *
	 * @return array
	 */
	public static function presets() {
		$f = NITRO_PATH . 'templates/presets.json';
		$l = file_exists( $f ) ? json_decode( file_get_contents( $f ), true ) : array(); // phpcs:ignore WordPress.WP.AlternativeFunctions
		return apply_filters( 'nitro/theme_builder/presets', is_array( $l ) ? $l : array() );
	}

	/**
	 * GET list.
	 *
	 * @return array
	 */
	public static function r_list() {
		$rows = array();
		foreach ( self::all() as $p ) {
			$rows[] = self::row( $p );
		}
		$pres = array();
		foreach ( self::presets() as $p ) {
			$pres[] = array( 'id' => $p['id'], 'type' => $p['type'], 'title' => $p['title'], 'desc' => $p['desc'] ?? '', 'requires' => $p['requires'] ?? '' );
		}
		$theme = wp_get_theme();
		return array(
			'templates' => $rows,
			'presets'   => $pres,
			'rules'     => self::rules(),
			'settings'  => array_merge( Settings::get( 'theme' ), array( 'effective' => self::mode() ) ),
			'theme'     => array( 'name' => $theme->get( 'Name' ), 'slug' => get_template(), 'block' => function_exists( 'wp_is_block_theme' ) && wp_is_block_theme(), 'heavy' => in_array( get_template(), self::HEAVY, true ) ),
		);
	}

	/**
	 * Create a template (optionally from a preset).
	 *
	 * @param \WP_REST_Request $req Request.
	 * @return array|\WP_Error
	 */
	public static function r_create( $req ) {
		$type = (string) $req->get_param( 'type' );
		if ( ! in_array( $type, array( 'header', 'footer', 'section', 'page' ), true ) ) {
			return new \WP_Error( 'nitro_type', 'Invalid type', array( 'status' => 400 ) );
		}
		$title = sanitize_text_field( (string) $req->get_param( 'title' ) );
		$id    = wp_insert_post( array( 'post_type' => Templates::CPT, 'post_title' => $title ?: ucfirst( $type ), 'post_status' => 'draft' ), true );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		update_post_meta( $id, self::TYPE, $type );
		$doc = array( 'v' => 1, 'elements' => array(), 'page' => Settings::page_defaults() );
		$pid = sanitize_key( (string) $req->get_param( 'preset' ) );
		if ( $pid ) {
			foreach ( self::presets() as $p ) {
				if ( $p['id'] === $pid && $p['type'] === $type ) {
					$doc['elements'] = Data::tree( $p['elements'] );
					$doc['page']     = Settings::sanitize_page( $p['page'] ?? array() );
				}
			}
		}
		update_post_meta( $id, '_nitro_data', wp_slash( wp_json_encode( $doc ) ) );
		if ( in_array( $type, self::AUTO_TYPES, true ) ) {
			update_post_meta( $id, self::COND, array( array( 'type' => 'include', 'rule' => 'all', 'value' => '' ) ) );
		}
		return array( 'id' => $id, 'edit' => Editor::url( $id ) );
	}

	/**
	 * Update title / status / conditions.
	 *
	 * @param \WP_REST_Request $req Request.
	 * @return array|\WP_Error
	 */
	public static function r_update( $req ) {
		$id = (int) $req['id'];
		if ( Templates::CPT !== get_post_type( $id ) ) {
			return new \WP_Error( 'nitro_404', 'Not found', array( 'status' => 404 ) );
		}
		$u = array( 'ID' => $id );
		if ( null !== $req->get_param( 'title' ) ) {
			$u['post_title'] = sanitize_text_field( (string) $req->get_param( 'title' ) );
		}
		if ( in_array( $req->get_param( 'status' ), array( 'publish', 'draft' ), true ) ) {
			$u['post_status'] = $req->get_param( 'status' );
		}
		if ( count( $u ) > 1 ) {
			wp_update_post( $u );
		}
		if ( null !== $req->get_param( 'conditions' ) ) {
			update_post_meta( $id, self::COND, self::sanitize_conditions( $req->get_param( 'conditions' ) ) );
		}
		return array( 'row' => self::row( get_post( $id ) ) );
	}

	/**
	 * Delete.
	 *
	 * @param \WP_REST_Request $req Request.
	 * @return array
	 */
	public static function r_delete( $req ) {
		if ( Templates::CPT === get_post_type( (int) $req['id'] ) ) {
			wp_delete_post( (int) $req['id'], true );
		}
		return array( 'ok' => true );
	}

	/**
	 * Save compatibility settings.
	 *
	 * @param \WP_REST_Request $req Request.
	 * @return array
	 */
	public static function r_settings( $req ) {
		$s          = Settings::all();
		$mode       = (string) $req->get_param( 'mode' );
		$s['theme'] = array(
			'mode'      => in_array( $mode, array( 'auto', 'hooks', 'inject' ), true ) ? $mode : 'auto',
			'selectors' => Settings::selectors( $req->get_param( 'selectors' ) ),
		);
		update_option( Settings::OPT, $s );
		return array( 'settings' => array_merge( $s['theme'], array( 'effective' => self::mode() ) ) );
	}
}
