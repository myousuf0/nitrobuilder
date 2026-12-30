<?php
/**
 * Callback renderers used by declarative widgets (`cb` key in widgets/defs/*.php).
 * Each returns an HTML string and escapes its own output.
 *
 * @package Nitro
 */

namespace Nitro;

defined( 'ABSPATH' ) || exit;

/**
 * Renderers.
 */
class Renderers {

	/**
	 * Output buffer helper.
	 *
	 * @param callable $fn Callback.
	 * @return string
	 */
	private static function buf( $fn ) {
		ob_start();
		$fn();
		return ob_get_clean();
	}

	/**
	 * Placeholder shown in the editor when something is dynamic.
	 *
	 * @param string $msg Message.
	 * @return string
	 */
	private static function note( $msg ) {
		return Renderer::$editing ? '<div class="nitro-notice">' . esc_html( $msg ) . '</div>' : '';
	}

	/* ---------------------------------------------------------------- basic */

	public static function shortcode( $s ) {
		$code = trim( (string) $s['code'] );
		return $code ? do_shortcode( $code ) : self::note( __( 'Enter a shortcode.', 'nitrobuilder' ) );
	}

	public static function raw_html( $s ) {
		return (string) $s['html']; // Sanitised at save time unless the author has unfiltered_html.
	}

	public static function code( $s ) {
		$o = '';
		if ( $s['css'] ) {
			$o .= '<style>' . Data::css( $s['css'] ) . '</style>';
		}
		$o .= (string) $s['html'];
		if ( $s['js'] && current_user_can( 'unfiltered_html' ) || ( $s['js'] && ! Renderer::$editing && self::author_can_js() ) ) {
			$o .= '<script>' . str_replace( '</script', '<\/script', $s['js'] ) . '</script>';
		}
		return $o;
	}

	/**
	 * JS in Code widget is only honoured when the current post was authored by an unfiltered_html user.
	 *
	 * @return bool
	 */
	private static function author_can_js() {
		$p = get_post();
		return $p && user_can( (int) $p->post_author, 'unfiltered_html' );
	}

	public static function table( $s ) {
		$rows = array_filter( array_map( 'trim', explode( "\n", (string) $s['csv'] ) ) );
		if ( ! $rows ) {
			return '';
		}
		$h = '<div class="nitro-table-wrap"><table class="nitro-table' . ( $s['sortable'] ? ' is-sortable' : '' ) . '">';
		foreach ( array_values( $rows ) as $i => $r ) {
			$cells = array_map( 'trim', explode( '|', $r ) );
			$tag   = 0 === $i ? 'th' : 'td';
			$h    .= ( 0 === $i ? '<thead>' : ( 1 === $i ? '<tbody>' : '' ) ) . '<tr>';
			foreach ( $cells as $c ) {
				$h .= '<' . $tag . '>' . esc_html( $c ) . '</' . $tag . '>';
			}
			$h .= '</tr>' . ( 0 === $i ? '</thead>' : '' );
		}
		return $h . '</tbody></table></div>';
	}

	public static function compare( $s ) {
		return self::table( array( 'csv' => $s['csv'], 'sortable' => false ) );
	}

	public static function sitemap( $s ) {
		$o = '<div class="nitro-sitemap"><h4>' . esc_html__( 'Pages', 'nitrobuilder' ) . '</h4><ul>' . wp_list_pages( array( 'title_li' => '', 'echo' => 0 ) ) . '</ul>';
		if ( $s['posts'] ) {
			$o .= '<h4>' . esc_html__( 'Posts', 'nitrobuilder' ) . '</h4><ul>';
			foreach ( get_posts( array( 'numberposts' => 50 ) ) as $p ) {
				$o .= '<li><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></li>';
			}
			$o .= '</ul>';
		}
		return $o . '</div>';
	}

	/* ------------------------------------------------------------ wordpress */

	public static function sidebar( $s ) {
		return $s['sidebar'] && is_active_sidebar( $s['sidebar'] ) ? self::buf( function () use ( $s ) { dynamic_sidebar( $s['sidebar'] ); } ) : self::note( __( 'Pick an active sidebar.', 'nitrobuilder' ) );
	}

	public static function nav_menu( $s ) {
		if ( ! $s['menu'] ) {
			return self::note( __( 'Select a menu.', 'nitrobuilder' ) );
		}
		return '<nav class="nitro-nav nitro-nav-' . esc_attr( $s['layout'] ) . '" aria-label="' . esc_attr__( 'Menu', 'nitrobuilder' ) . '">' . wp_nav_menu( array( 'menu' => (int) $s['menu'], 'container' => false, 'echo' => false, 'fallback_cb' => '__return_empty_string' ) ) . '</nav>';
	}

	public static function mega_menu( $s, $ctx ) {
		$nav = self::nav_menu( $s );
		return '<button type="button" class="nitro-burger" data-nitro-open aria-label="' . esc_attr__( 'Open menu', 'nitrobuilder' ) . '">' . Icons::svg( 'menu', 24 ) . '</button><div class="nitro-offcanvas nitro-offcanvas-left" data-lenis-prevent hidden><button type="button" class="nitro-oc-close" data-nitro-close aria-label="' . esc_attr__( 'Close', 'nitrobuilder' ) . '">' . Icons::svg( 'x', 22 ) . '</button>' . $nav . '</div><div class="nitro-backdrop" hidden></div>';
	}

	public static function search( $s ) {
		return '<form role="search" method="get" class="nitro-search" action="' . esc_url( home_url( '/' ) ) . '"><label class="screen-reader-text" for="ns-' . esc_attr( $s['@id'] ) . '">' . esc_html__( 'Search', 'nitrobuilder' ) . '</label><input id="ns-' . esc_attr( $s['@id'] ) . '" type="search" name="s" placeholder="' . esc_attr( $s['placeholder'] ) . '"><button type="submit" aria-label="' . esc_attr__( 'Search', 'nitrobuilder' ) . '">' . Icons::svg( 'search', 18 ) . '</button></form>';
	}

	public static function login( $s ) {
		if ( is_user_logged_in() && ! Renderer::$editing ) {
			return '<p>' . esc_html( sprintf( /* translators: %s name */ __( 'Logged in as %s.', 'nitrobuilder' ), wp_get_current_user()->display_name ) ) . ' <a href="' . esc_url( wp_logout_url( home_url( '/' ) ) ) . '">' . esc_html__( 'Log out', 'nitrobuilder' ) . '</a></p>';
		}
		return '<div class="nitro-login">' . wp_login_form( array( 'echo' => false, 'redirect' => $s['redirect'] ? esc_url_raw( $s['redirect'] ) : home_url( '/' ) ) ) . '</div>';
	}

	public static function register( $s ) {
		if ( ! get_option( 'users_can_register' ) ) {
			return self::note( __( 'User registration is disabled in Settings → General.', 'nitrobuilder' ) );
		}
		return '<form class="nitro-register nitro-form" method="post" action="' . esc_url( site_url( 'wp-login.php?action=register', 'login_post' ) ) . '"><div class="nitro-field nitro-w-100"><label>' . esc_html__( 'Username', 'nitrobuilder' ) . '<input type="text" name="user_login" required autocomplete="username"></label></div><div class="nitro-field nitro-w-100"><label>' . esc_html__( 'Email', 'nitrobuilder' ) . '<input type="email" name="user_email" required autocomplete="email"></label></div><div class="nitro-field nitro-w-100"><button class="nitro-btn nitro-btn-solid" type="submit">' . esc_html( $s['button'] ) . '</button></div></form>';
	}

	public static function social_share( $s ) {
		$url   = rawurlencode( (string) get_permalink() );
		$title = rawurlencode( (string) get_the_title() );
		$nets  = array(
			'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $url,
			'twitter'  => 'https://twitter.com/intent/tweet?url=' . $url . '&text=' . $title,
			'linkedin' => 'https://www.linkedin.com/sharing/share-offsite/?url=' . $url,
			'pinterest' => 'https://pinterest.com/pin/create/button/?url=' . $url . '&description=' . $title,
			'whatsapp' => 'https://wa.me/?text=' . $title . '%20' . $url,
			'mail'     => 'mailto:?subject=' . $title . '&body=' . $url,
		);
		$o = '<ul class="nitro-social nitro-share">';
		foreach ( array_filter( array_map( 'trim', explode( ',', $s['networks'] ) ) ) as $n ) {
			if ( isset( $nets[ $n ] ) ) {
				$o .= '<li><a href="' . esc_url( $nets[ $n ] ) . '" target="_blank" rel="noopener nofollow" aria-label="' . esc_attr( ucfirst( $n ) ) . '">' . Icons::svg( $n ) . '</a></li>';
			}
		}
		return $o . '</ul>';
	}

	public static function breadcrumb( $s ) {
		if ( function_exists( 'yoast_breadcrumb' ) && Compat::is_active( 'yoast' ) ) {
			return '<div class="nitro-breadcrumb">' . yoast_breadcrumb( '', '', false ) . '</div>';
		}
		if ( function_exists( 'rank_math_the_breadcrumbs' ) ) {
			return '<div class="nitro-breadcrumb">' . self::buf( 'rank_math_the_breadcrumbs' ) . '</div>';
		}
		$sep = ' <span aria-hidden="true">' . esc_html( $s['separator'] ) . '</span> ';
		$o   = '<nav class="nitro-breadcrumb" aria-label="' . esc_attr__( 'Breadcrumb', 'nitrobuilder' ) . '"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Home', 'nitrobuilder' ) . '</a>';
		if ( is_singular() ) {
			foreach ( array_reverse( get_post_ancestors( get_the_ID() ) ) as $a ) {
				$o .= $sep . '<a href="' . esc_url( get_permalink( $a ) ) . '">' . esc_html( get_the_title( $a ) ) . '</a>';
			}
			$o .= $sep . '<span>' . esc_html( get_the_title() ) . '</span>';
		} elseif ( is_archive() ) {
			$o .= $sep . '<span>' . esc_html( wp_strip_all_tags( get_the_archive_title() ) ) . '</span>';
		} elseif ( is_search() ) {
			$o .= $sep . '<span>' . esc_html__( 'Search', 'nitrobuilder' ) . '</span>';
		} elseif ( Renderer::$editing ) {
			$o .= $sep . '<span>' . esc_html__( 'Current page', 'nitrobuilder' ) . '</span>';
		}
		return $o . '</nav>';
	}

	public static function rss( $s ) {
		if ( ! $s['url'] ) {
			return self::note( __( 'Enter a feed URL.', 'nitrobuilder' ) );
		}
		include_once ABSPATH . WPINC . '/feed.php';
		$feed = fetch_feed( esc_url_raw( $s['url'] ) );
		if ( is_wp_error( $feed ) ) {
			return self::note( $feed->get_error_message() );
		}
		$o = '<ul class="nitro-rss">';
		foreach ( $feed->get_items( 0, max( 1, (int) $s['count'] ) ) as $it ) {
			$o .= '<li><a href="' . esc_url( $it->get_permalink() ) . '" rel="noopener">' . esc_html( $it->get_title() ) . '</a> <time>' . esc_html( $it->get_date( get_option( 'date_format' ) ) ) . '</time></li>';
		}
		return $o . '</ul>';
	}

	public static function tag_cloud( $s ) {
		return '<div class="nitro-tagcloud">' . wp_tag_cloud( array( 'echo' => false, 'number' => (int) $s['count'] ) ) . '</div>';
	}

	public static function categories( $s ) {
		return '<div class="nitro-cats">' . ( $s['dropdown'] ? wp_dropdown_categories( array( 'echo' => false, 'show_count' => 1 ) ) : '<ul>' . wp_list_categories( array( 'echo' => false, 'title_li' => '', 'show_count' => ! empty( $s['count'] ) ) ) . '</ul>' ) . '</div>';
	}

	public static function archives( $s ) {
		return '<ul class="nitro-archives">' . wp_get_archives( array( 'echo' => false, 'type' => 'monthly', 'limit' => (int) $s['limit'] ) ) . '</ul>';
	}

	public static function pages( $s ) {
		return '<ul class="nitro-pages">' . wp_list_pages( array( 'echo' => false, 'title_li' => '', 'depth' => (int) $s['depth'] ) ) . '</ul>';
	}

	public static function calendar() {
		return '<div class="nitro-calendar">' . get_calendar( true, false ) . '</div>';
	}

	public static function author_box( $s ) {
		$id = (int) get_post_field( 'post_author', get_the_ID() );
		if ( ! $id ) {
			$id = (int) get_current_user_id();
		}
		if ( ! $id ) {
			return self::note( __( 'Author box (shows on posts/pages).', 'nitrobuilder' ) );
		}
		return '<div class="nitro-author">' . get_avatar( $id, 96, '', '', array( 'class' => 'nitro-avatar' ) ) . '<div><h4>' . esc_html( get_the_author_meta( 'display_name', $id ) ) . '</h4><p>' . esc_html( get_the_author_meta( 'description', $id ) ) . '</p>' . ( $s['link'] ? '<a href="' . esc_url( get_author_posts_url( $id ) ) . '">' . esc_html__( 'All posts', 'nitrobuilder' ) . '</a>' : '' ) . '</div></div>';
	}

	public static function post_info( $s ) {
		$parts = array();
		foreach ( array_map( 'trim', explode( ',', $s['items'] ) ) as $i ) {
			if ( 'date' === $i ) {
				$parts[] = Icons::svg( 'calendar', 14 ) . ' ' . esc_html( get_the_date() );
			} elseif ( 'author' === $i ) {
				$parts[] = Icons::svg( 'user', 14 ) . ' ' . esc_html( get_the_author() );
			} elseif ( 'comments' === $i ) {
				$parts[] = Icons::svg( 'message', 14 ) . ' ' . (int) get_comments_number();
			} elseif ( 'category' === $i ) {
				$parts[] = wp_kses_post( get_the_category_list( ', ' ) );
			}
		}
		return '<div class="nitro-postinfo"><span>' . implode( '</span><span>', $parts ) . '</span></div>';
	}

	public static function post_excerpt( $s ) {
		return '<div class="nitro-excerpt">' . esc_html( wp_trim_words( get_the_excerpt(), (int) $s['words'] ) ) . '</div>';
	}

	public static function post_nav() {
		$p = get_previous_post();
		$n = get_next_post();
		if ( ! $p && ! $n ) {
			return self::note( __( 'Previous / next post links.', 'nitrobuilder' ) );
		}
		return '<nav class="nitro-postnav">' . ( $p ? '<a rel="prev" href="' . esc_url( get_permalink( $p ) ) . '">← ' . esc_html( get_the_title( $p ) ) . '</a>' : '<span></span>' ) . ( $n ? '<a rel="next" href="' . esc_url( get_permalink( $n ) ) . '">' . esc_html( get_the_title( $n ) ) . ' →</a>' : '' ) . '</nav>';
	}

	public static function archive_title( $s ) {
		$t = is_archive() || is_search() ? wp_strip_all_tags( get_the_archive_title() ) : ( Renderer::$editing ? __( 'Archive Title', 'nitrobuilder' ) : get_the_title() );
		$tag = in_array( $s['tag'], array( 'h1', 'h2', 'h3', 'div' ), true ) ? $s['tag'] : 'h1';
		return '<' . $tag . ' class="nitro-heading">' . esc_html( $t ) . '</' . $tag . '>';
	}

	public static function recent_activity() {
		$o = '<ul class="nitro-activity">';
		foreach ( get_posts( array( 'numberposts' => 4 ) ) as $p ) {
			$o .= '<li>' . Icons::svg( 'zap', 16 ) . ' <a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a> <time>' . esc_html( human_time_diff( get_the_time( 'U', $p ) ) ) . ' ' . esc_html__( 'ago', 'nitrobuilder' ) . '</time></li>';
		}
		foreach ( get_comments( array( 'number' => 4, 'status' => 'approve' ) ) as $c ) {
			$o .= '<li>' . Icons::svg( 'message', 16 ) . ' ' . esc_html( $c->comment_author ) . ' → <a href="' . esc_url( get_comment_link( $c ) ) . '">' . esc_html( get_the_title( $c->comment_post_ID ) ) . '</a></li>';
		}
		return $o . '</ul>';
	}

	public static function embed( $s ) {
		$u = esc_url_raw( $s['url'] );
		if ( ! $u || 0 !== strpos( $u, 'https://' ) ) {
			return self::note( __( 'Enter an https:// URL.', 'nitrobuilder' ) );
		}
		return '<div class="nitro-embed" style="aspect-ratio:' . esc_attr( preg_replace( '/[^0-9\/. ]/', '', $s['ratio'] ) ) . '"><iframe src="' . esc_url( $u ) . '" loading="lazy" title="' . esc_attr__( 'Embedded content', 'nitrobuilder' ) . '" allowfullscreen></iframe></div>';
	}

	public static function oembed( $s ) {
		$h = $s['url'] ? wp_oembed_get( esc_url_raw( $s['url'] ) ) : '';
		return $h ? '<div class="nitro-embed">' . $h . '</div>' : self::note( __( 'Enter a URL that supports oEmbed.', 'nitrobuilder' ) );
	}

	public static function maps( $s ) {
		$q = rawurlencode( $s['address'] );
		return '<div class="nitro-embed nitro-map" style="height:' . (int) $s['height'] . 'px"><iframe src="https://www.google.com/maps?q=' . $q . '&z=' . (int) $s['zoom'] . '&output=embed" loading="lazy" title="' . esc_attr__( 'Map', 'nitrobuilder' ) . '" referrerpolicy="no-referrer-when-downgrade"></iframe></div>';
	}

	/**
	 * Template / Global widget.
	 */
	public static function template( $s ) {
		$id = (int) $s['template'];
		if ( ! $id ) {
			return self::note( __( 'Choose a saved template.', 'nitrobuilder' ) );
		}
		return Plugin::instance()->renderer->render_template( $id );
	}

	public static function pageable( $s, $ctx ) {
		$nav = '<div class="nitro-tab-nav" role="tablist">';
		$pan = '';
		foreach ( (array) $s['tabs'] as $i => $t ) {
			$nav .= '<button type="button" role="tab" class="nitro-tab-btn' . ( 0 === $i ? ' is-active' : '' ) . '">' . esc_html( $t['title'] ) . '</button>';
			$pan .= '<div class="nitro-tab-panel' . ( 0 === $i ? ' is-active' : '' ) . '" role="tabpanel">' . ( $t['template'] ? Plugin::instance()->renderer->render_template( (int) $t['template'] ) : '' ) . '</div>';
		}
		return '<div class="nitro-tabs">' . $nav . '</div>' . '<div class="nitro-tab-panels">' . $pan . '</div>';
	}

	public static function drop_cap( $s ) {
		return '<div class="nitro-text nitro-dropcap"' . ( Renderer::$editing ? ' data-nitro-edit="content" data-nitro-rich="1"' : '' ) . '>' . wp_kses_post( $s['content'] ) . '</div>';
	}

	public static function podcast( $s ) {
		$items = array();
		if ( $s['feed'] ) {
			include_once ABSPATH . WPINC . '/feed.php';
			$f = fetch_feed( esc_url_raw( $s['feed'] ) );
			if ( ! is_wp_error( $f ) ) {
				foreach ( $f->get_items( 0, 6 ) as $it ) {
					$enc     = $it->get_enclosure();
					$items[] = array( 'title' => $it->get_title(), 'audio' => $enc ? $enc->get_link() : '', 'desc' => wp_trim_words( wp_strip_all_tags( $it->get_description() ), 24 ) );
				}
			}
		}
		foreach ( (array) $s['episodes'] as $e ) {
			$items[] = array( 'title' => $e['title'], 'audio' => $e['audio']['url'] ?? '', 'desc' => $e['desc'] );
		}
		$o = '<ul class="nitro-podcast">';
		foreach ( $items as $e ) {
			$o .= '<li><h4>' . esc_html( $e['title'] ) . '</h4><p>' . esc_html( $e['desc'] ) . '</p>' . ( $e['audio'] ? '<audio controls preload="none" src="' . esc_url( $e['audio'] ) . '"></audio>' : '' ) . '</li>';
		}
		return $o . '</ul>';
	}

	public static function svg( $s ) {
		return '<div class="nitro-svg">' . Data::svg( $s['svg'], false ) . '</div>';
	}

	public static function random_image( $s ) {
		$urls = array_values( array_filter( array_map( function ( $m ) { return $m['url'] ?? ''; }, (array) $s['images'] ) ) );
		return $urls ? '<div class="nitro-random"><img src="' . esc_url( $urls[0] ) . '" alt="" data-all="' . esc_attr( wp_json_encode( $urls ) ) . '"></div>' : '';
	}

	/* ---------------------------------------------------------- woocommerce */

	/**
	 * Run a WooCommerce template function inside a product context.
	 *
	 * @param array    $s  Settings (product_id optional).
	 * @param callable $fn Callback.
	 * @return string
	 */
	private static function with_product( $s, $fn ) {
		global $product, $post;
		if ( ! function_exists( 'wc_get_product' ) ) {
			return '';
		}
		$pid = ! empty( $s['product_id'] ) ? (int) $s['product_id'] : ( function_exists( 'is_product' ) && is_product() ? get_the_ID() : 0 );
		$p   = $pid ? wc_get_product( $pid ) : null;
		if ( ! $p ) {
			return self::note( __( 'Product data shows on product pages (or pick a product ID).', 'nitrobuilder' ) );
		}
		$old_p    = $product;
		$old_post = $post;
		$product  = $p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$post     = get_post( $p->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $post );
		$html     = self::buf( $fn );
		$product  = $old_p; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		$post     = $old_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		if ( $post ) {
			setup_postdata( $post );
		}
		return '<div class="nitro-woo">' . $html . '</div>';
	}

	/**
	 * Generic single-product function widget; function name comes from the widget's `fn` setting key.
	 */
	public static function woo_fn( $s, $ctx, $w ) {
		$map = array(
			'price'      => 'woocommerce_template_single_price',
			'title'      => 'woocommerce_template_single_title',
			'images'     => 'woocommerce_show_product_images',
			'rating'     => 'woocommerce_template_single_rating',
			'meta'       => 'woocommerce_template_single_meta',
			'short_desc' => 'woocommerce_template_single_excerpt',
			'upsells'    => 'woocommerce_upsell_display',
			'related'    => 'woocommerce_output_related_products',
			'tabs'       => 'woocommerce_output_product_data_tabs',
			'cart_btn'   => 'woocommerce_template_single_add_to_cart',
		);
		$fn  = $map[ $s['fn'] ] ?? '';
		if ( 'stock' === $s['fn'] ) {
			return self::with_product( $s, function () {
				global $product;
				echo wp_kses_post( wc_get_stock_html( $product ) );
			} );
		}
		if ( 'reviews' === $s['fn'] ) {
			return self::with_product( $s, function () {
				comments_template();
			} );
		}
		return $fn && function_exists( $fn ) ? self::with_product( $s, $fn ) : '';
	}

	public static function woo_cart_fn( $s ) {
		$map = array(
			'cross_sells' => 'woocommerce_cross_sell_display',
			'totals'      => 'woocommerce_cart_totals',
			'notices'     => 'wc_print_notices',
			'breadcrumb'  => 'woocommerce_breadcrumb',
			'billing'     => null,
			'shipping'    => null,
			'payment'     => 'woocommerce_checkout_payment',
		);
		if ( ! function_exists( 'WC' ) ) {
			return '';
		}
		$k = $s['fn'];
		if ( 'billing' === $k && WC()->checkout() ) {
			return '<div class="nitro-woo">' . self::buf( array( WC()->checkout(), 'checkout_form_billing' ) ) . '</div>';
		}
		if ( 'shipping' === $k && WC()->checkout() ) {
			return '<div class="nitro-woo">' . self::buf( array( WC()->checkout(), 'checkout_form_shipping' ) ) . '</div>';
		}
		if ( ! empty( $map[ $k ] ) && function_exists( $map[ $k ] ) ) {
			if ( in_array( $k, array( 'cross_sells', 'totals', 'payment' ), true ) && ! WC()->cart ) {
				return self::note( __( 'Cart not available here.', 'nitrobuilder' ) );
			}
			return '<div class="nitro-woo">' . self::buf( $map[ $k ] ) . '</div>';
		}
		return '';
	}

	public static function woo_mini_cart( $s ) {
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
			return self::note( __( 'Mini cart renders on the frontend.', 'nitrobuilder' ) );
		}
		$count = WC()->cart->get_cart_contents_count();
		$body  = $s['dropdown'] ? '<div class="nitro-minicart-drop"><div class="widget_shopping_cart_content">' . self::buf( 'woocommerce_mini_cart' ) . '</div></div>' : '';
		return '<div class="nitro-minicart"><a class="nitro-minicart-link" href="' . esc_url( wc_get_cart_url() ) . '">' . Icons::svg( 'cart', 22 ) . '<span class="nitro-minicart-count">' . (int) $count . '</span></a>' . $body . '</div>';
	}

	/* ------------------------------------------------------- extra renderers */

	/**
	 * Parse a YouTube/Vimeo URL to an embed src ('' if unknown).
	 *
	 * @param string $u URL.
	 * @return string
	 */
	private static function video_src( $u ) {
		if ( preg_match( '~(?:youtu\.be/|v=|embed/|shorts/)([A-Za-z0-9_-]{11})~', $u, $m ) ) {
			return 'https://www.youtube-nocookie.com/embed/' . $m[1] . '?rel=0&autoplay=1';
		}
		if ( preg_match( '~vimeo\.com/(?:video/)?(\d{6,})~', $u, $m ) ) {
			return 'https://player.vimeo.com/video/' . $m[1] . '?autoplay=1&dnt=1';
		}
		return '';
	}

	public static function video_gallery( $s ) {
		$o = '<div class="nitro-gal nitro-vgal">';
		foreach ( (array) $s['items'] as $v ) {
			$src = self::video_src( $v['url'] );
			if ( ! $src ) {
				continue;
			}
			$thumb = ! empty( $v['thumb']['url'] ) ? $v['thumb']['url'] : '';
			if ( ! $thumb && preg_match( '~/embed/([A-Za-z0-9_-]{11})~', $src, $m ) ) {
				$thumb = 'https://i.ytimg.com/vi/' . $m[1] . '/hqdefault.jpg';
			}
			$o .= '<figure><div class="nitro-video nitro-video-lazy" data-src="' . esc_url( $src ) . '" data-lightbox="1" style="' . ( $thumb ? 'background-image:url(' . esc_url( $thumb ) . ')' : '' ) . '"><button type="button" class="nitro-play" aria-label="' . esc_attr__( 'Play video', 'nitrobuilder' ) . '">' . Icons::svg( 'play', 28 ) . '</button></div><figcaption>' . esc_html( $v['title'] ) . '</figcaption></figure>';
		}
		return $o . '</div>';
	}

	public static function playlist( $s ) {
		$first = '';
		$list  = '';
		foreach ( array_values( (array) $s['items'] ) as $i => $v ) {
			$src = self::video_src( $v['url'] );
			if ( ! $src ) {
				continue;
			}
			$first = $first ? $first : $src;
			$list .= '<li><button type="button" class="' . ( ! $i ? 'is-active' : '' ) . '" data-src="' . esc_url( $src ) . '">' . esc_html( $v['title'] ) . '</button></li>';
		}
		$ph = str_replace( 'autoplay=1', 'autoplay=0', $first );
		return '<div class="nitro-playlist"><div class="nitro-video"><iframe src="' . esc_url( $ph ) . '" title="' . esc_attr__( 'Video player', 'nitrobuilder' ) . '" loading="lazy" allow="autoplay; encrypted-media; fullscreen" allowfullscreen></iframe></div><ul>' . $list . '</ul></div>';
	}

	public static function modal( $s, $ctx ) {
		$body = $s['template'] ? Plugin::instance()->renderer->render_template( (int) $s['template'] ) : wp_kses_post( $s['content'] );
		$btn  = 'click' === $s['trigger'] ? '<button type="button" class="nitro-btn nitro-btn-solid" data-nitro-open>' . esc_html( $s['button'] ) . '</button>' : '';
		return $btn . '<div class="nitro-modal" role="dialog" aria-modal="true" aria-label="' . esc_attr( $s['title'] ) . '" hidden><div class="nitro-modal-box" data-lenis-prevent><button type="button" class="nitro-modal-x" data-nitro-close aria-label="' . esc_attr__( 'Close', 'nitrobuilder' ) . '">&times;</button><h3>' . esc_html( $s['title'] ) . '</h3>' . $body . '</div></div>';
	}

	public static function offcanvas( $s ) {
		$body = $s['template'] ? Plugin::instance()->renderer->render_template( (int) $s['template'] ) : wp_kses_post( $s['content'] );
		return '<button type="button" class="nitro-btn nitro-btn-solid" data-nitro-open>' . esc_html( $s['button'] ) . '</button><div class="nitro-offcanvas nitro-offcanvas-' . ( 'left' === $s['side'] ? 'left' : 'right' ) . '" data-lenis-prevent hidden><button type="button" class="nitro-oc-close" data-nitro-close aria-label="' . esc_attr__( 'Close', 'nitrobuilder' ) . '">' . Icons::svg( 'x', 22 ) . '</button><h3>' . esc_html( $s['title'] ) . '</h3>' . $body . '</div><div class="nitro-backdrop" hidden></div>';
	}

	public static function tracker( $s ) {
		$cur = (int) $s['current'];
		$o   = '<ol class="nitro-tracker">';
		foreach ( array_values( (array) $s['items'] ) as $i => $it ) {
			$o .= '<li class="' . ( $i + 1 < $cur ? 'is-done' : ( $i + 1 === $cur ? 'is-current' : '' ) ) . '"><span class="nitro-tr-dot">' . ( $i + 1 < $cur ? Icons::svg( 'check', 14 ) : ( $i + 1 ) ) . '</span><span>' . esc_html( $it['title'] ) . '</span></li>';
		}
		return $o . '</ol>';
	}

	/**
	 * Star rating markup.
	 *
	 * @param int $n Rating.
	 * @return string
	 */
	private static function stars( $n ) {
		$n = max( 0, min( 5, (int) $n ) );
		return '<span class="nitro-stars" role="img" aria-label="' . esc_attr( $n . '/5' ) . '">' . str_repeat( '★', $n ) . str_repeat( '☆', 5 - $n ) . '</span>';
	}

	public static function testimonials( $s ) {
		$o = '<div class="nitro-carousel"><div class="nitro-carousel-track">';
		foreach ( (array) $s['items'] as $t ) {
			$o .= '<figure class="nitro-slide nitro-testi">' . self::stars( $t['rating'] ) . '<blockquote>' . esc_html( $t['quote'] ) . '</blockquote><figcaption>' . ( ! empty( $t['photo']['url'] ) ? Tpl::img( $t['photo'], 'thumbnail', 'nitro-avatar' ) : '' ) . '<span><b>' . esc_html( $t['name'] ) . '</b><small>' . esc_html( $t['role'] ) . '</small></span></figcaption></figure>';
		}
		return $o . '</div></div>';
	}

	public static function reviews( $s ) {
		$o = '<div class="nitro-reviews' . ( ! empty( $s['wall'] ) ? ' nitro-wall' : '' ) . '">';
		foreach ( (array) $s['items'] as $r ) {
			$o .= '<article class="nitro-review">' . self::stars( $r['rating'] ) . '<p>' . esc_html( $r['text'] ) . '</p><footer><b>' . esc_html( $r['name'] ) . '</b>' . ( ! empty( $r['source'] ) ? ' <small>' . esc_html( $r['source'] ) . '</small>' : '' ) . '</footer></article>';
		}
		return $o . '</div>';
	}

	public static function headline( $s ) {
		$tag   = in_array( $s['tag'], array( 'h1', 'h2', 'h3' ), true ) ? $s['tag'] : 'h2';
		$words = array_values( array_filter( array_map( 'trim', explode( "\n", $s['words'] ) ) ) );
		return '<' . $tag . ' class="nitro-heading nitro-ah nitro-ah-' . esc_attr( $s['style'] ) . '"><span>' . esc_html( $s['before'] ) . '</span> <span class="nitro-ah-word" data-words="' . esc_attr( wp_json_encode( $words ) ) . '">' . esc_html( $words ? $words[0] : '' ) . '</span> <span>' . esc_html( $s['after'] ) . '</span></' . $tag . '>';
	}

	public static function dual_heading( $s ) {
		$tag = in_array( $s['tag'], array( 'h1', 'h2', 'h3', 'h4' ), true ) ? $s['tag'] : 'h2';
		return '<' . $tag . ' class="nitro-heading"><span>' . esc_html( $s['first'] ) . '</span> <span class="nitro-dc-2">' . esc_html( $s['second'] ) . '</span></' . $tag . '>';
	}

	public static function multi_heading( $s ) {
		$o = '<div class="nitro-multi">';
		foreach ( (array) $s['items'] as $i => $h ) {
			$tag = in_array( $h['tag'], array( 'h1', 'h2', 'h3', 'h4', 'p', 'span' ), true ) ? $h['tag'] : 'p';
			$o  .= '<' . $tag . ' class="nitro-heading"' . ( Renderer::$editing ? ' data-nitro-edit="items.' . (int) $i . '.text"' : '' ) . '>' . esc_html( $h['text'] ) . '</' . $tag . '>';
		}
		return $o . '</div>';
	}

	public static function marquee( $s ) {
		$items = array_values( array_filter( array_map( 'trim', explode( "\n", $s['text'] ) ) ) );
		$seq   = '';
		foreach ( $items as $it ) {
			$seq .= '<span>' . esc_html( $it ) . '</span>';
		}
		return '<div class="nitro-marquee' . ( $s['pause'] ? ' is-pausable' : '' ) . ( $s['reverse'] ? ' is-reverse' : '' ) . '" aria-label="' . esc_attr( implode( ', ', $items ) ) . '"><div class="nitro-marquee-track"><div class="nitro-marquee-seq">' . $seq . '</div><div class="nitro-marquee-seq" aria-hidden="true">' . $seq . '</div></div></div>';
	}

	public static function reveal( $s ) {
		$words = preg_split( '/\s+/', trim( $s['text'] ) );
		$o     = '<p class="nitro-reveal" aria-label="' . esc_attr( $s['text'] ) . '">';
		foreach ( $words as $w ) {
			$o .= '<span class="nitro-rw" aria-hidden="true">' . esc_html( $w ) . '</span> ';
		}
		return $o . '</p>';
	}

	public static function orbit( $s ) {
		$items = array_values( (array) $s['items'] );
		$n     = max( 1, count( $items ) );
		$o     = '<div class="nitro-orbit"><div class="nitro-orbit-core">' . Icons::svg( $s['center'], 32 ) . '</div><div class="nitro-orbit-ring">';
		foreach ( $items as $i => $it ) {
			$o .= '<span class="nitro-orbit-i" style="--a:' . round( 360 / $n * $i ) . 'deg">' . Icons::svg( $it['icon'], 22 ) . '</span>';
		}
		return $o . '</div></div>';
	}

	public static function woo_carousel( $s ) {
		if ( ! function_exists( 'WC' ) ) {
			return '';
		}
		$sc = '[products limit="' . (int) $s['limit'] . '" columns="4"' . ( $s['category'] ? ' category="' . esc_attr( $s['category'] ) . '"' : '' ) . ']';
		return '<div class="nitro-carousel nitro-woo-carousel">' . do_shortcode( $sc ) . '</div>';
	}

	public static function soundcloud( $s ) {
		return self::embed( array( 'url' => 'https://w.soundcloud.com/player/?url=' . rawurlencode( esc_url_raw( $s['sc_url'] ) ) . '&color=%236c5ce7&auto_play=false', 'ratio' => '16/5' ) );
	}

	public static function paypal( $s ) {
		if ( ! is_email( $s['email'] ) ) {
			return self::note( __( 'Enter your PayPal business email.', 'nitrobuilder' ) );
		}
		return '<form action="https://www.paypal.com/cgi-bin/webscr" method="post" target="_blank" class="nitro-pay"><input type="hidden" name="cmd" value="_xclick"><input type="hidden" name="business" value="' . esc_attr( $s['email'] ) . '"><input type="hidden" name="item_name" value="' . esc_attr( $s['item'] ) . '"><input type="hidden" name="amount" value="' . esc_attr( preg_replace( '/[^0-9.]/', '', $s['amount'] ) ) . '"><input type="hidden" name="currency_code" value="' . esc_attr( strtoupper( substr( $s['currency'], 0, 3 ) ) ) . '"><button class="nitro-btn nitro-btn-solid" type="submit">' . esc_html( $s['label'] ) . '</button></form>';
	}

	public static function sticky_video( $s ) {
		$src = self::video_src( $s['url'] );
		$src = $src ? str_replace( 'autoplay=1', 'autoplay=0', $src ) : '';
		return $src ? '<div class="nitro-sticky-video"><div class="nitro-sv-frame nitro-video"><button type="button" class="nitro-sv-x" aria-label="' . esc_attr__( 'Close', 'nitrobuilder' ) . '">&times;</button><iframe src="' . esc_url( $src ) . '" title="' . esc_attr__( 'Video', 'nitrobuilder' ) . '" loading="lazy" allowfullscreen></iframe></div></div>' : self::note( __( 'Enter a video URL.', 'nitrobuilder' ) );
	}

	/* ---------------- Theme builder widgets ---------------- */

	public static function site_logo( $s ) {
		$m   = is_array( $s['logo'] ?? null ) ? $s['logo'] : array();
		$inner = '';
		if ( ! empty( $m['url'] ) ) {
			$inner = '<img src="' . esc_url( $m['url'] ) . '" alt="' . esc_attr( ! empty( $m['alt'] ) ? $m['alt'] : get_bloginfo( 'name' ) ) . '" decoding="async">';
		} elseif ( get_theme_mod( 'custom_logo' ) ) {
			$inner = wp_get_attachment_image( (int) get_theme_mod( 'custom_logo' ), 'full', false, array( 'class' => '', 'loading' => 'eager' ) );
		}
		if ( '' === $inner ) {
			$inner = '<span class="nitro-logo-text">' . esc_html( get_bloginfo( 'name' ) ) . '</span>' . ( ! empty( $s['tagline'] ) ? '<small class="nitro-logo-tag">' . esc_html( get_bloginfo( 'description' ) ) . '</small>' : '' );
		}
		$out = '<div class="nitro-logo">' . ( ! empty( $s['link'] ) ? '<a href="' . esc_url( home_url( '/' ) ) . '" rel="home" aria-label="' . esc_attr( get_bloginfo( 'name' ) ) . '">' . $inner . '</a>' : $inner ) . '</div>';
		return $out;
	}

	public static function site_title( $s ) {
		$tag = in_array( $s['tag'], array( 'h1', 'h2', 'p', 'div' ), true ) ? $s['tag'] : 'p';
		$t   = esc_html( get_bloginfo( 'name' ) );
		if ( ! empty( $s['link'] ) ) {
			$t = '<a href="' . esc_url( home_url( '/' ) ) . '" rel="home">' . $t . '</a>';
		}
		return '<' . $tag . ' class="nitro-site-title">' . $t . '</' . $tag . '>' . ( ! empty( $s['tagline'] ) ? '<p class="nitro-site-tag">' . esc_html( get_bloginfo( 'description' ) ) . '</p>' : '' );
	}

	private static function menu_markup( $menu ) {
		$menu = (int) $menu;
		if ( ! $menu ) {
			$all  = wp_get_nav_menus();
			$menu = $all ? (int) $all[0]->term_id : 0;
		}
		if ( ! $menu ) {
			return '';
		}
		add_filter( 'nav_menu_item_id', '__return_empty_string' );
		$html = wp_nav_menu( array( 'menu' => $menu, 'container' => false, 'menu_class' => 'nitro-hm-list', 'menu_id' => '', 'echo' => false, 'fallback_cb' => '__return_empty_string' ) );
		remove_filter( 'nav_menu_item_id', '__return_empty_string' );
		return (string) $html;
	}

	public static function header_menu( $s ) {
		$list = self::menu_markup( $s['menu'] );
		if ( '' === $list ) {
			return self::note( __( 'Create a menu under Appearance → Menus, then select it here.', 'nitrobuilder' ) );
		}
		$id = 'nhm-' . $s['@id'];
		$bp = in_array( $s['bp'], array( 'tablet', 'mobile', 'never' ), true ) ? $s['bp'] : 'tablet';
		return '<nav class="nitro-hm nitro-hm-bp-' . esc_attr( $bp ) . ' nitro-hm-' . esc_attr( 'vertical' === $s['layout'] ? 'vertical' : 'horizontal' ) . ' nitro-hm-hover-' . esc_attr( $s['hover'] ) . '" aria-label="' . esc_attr__( 'Main menu', 'nitrobuilder' ) . '">'
			. '<div class="nitro-hm-desk">' . $list . '</div>'
			. '<button type="button" class="nitro-hm-burger" aria-expanded="false" aria-controls="' . esc_attr( $id ) . '" aria-label="' . esc_attr__( 'Open menu', 'nitrobuilder' ) . '">' . Icons::svg( 'menu', 26 ) . '</button>'
			. '<div class="nitro-hm-drawer nitro-hm-side-' . esc_attr( 'right' === $s['side'] ? 'right' : 'left' ) . '" id="' . esc_attr( $id ) . '" data-lenis-prevent hidden><button type="button" class="nitro-hm-close" aria-label="' . esc_attr__( 'Close menu', 'nitrobuilder' ) . '">' . Icons::svg( 'x', 24 ) . '</button>' . $list . '</div>'
			. '<div class="nitro-hm-back" hidden></div></nav>';
	}

	public static function header_search( $s ) {
		$id = 'nhs-' . $s['@id'];
		return '<button type="button" class="nitro-hs-btn" data-nitro-open aria-label="' . esc_attr__( 'Search', 'nitrobuilder' ) . '">' . Icons::svg( 'search', 22 ) . '</button>'
			. '<div class="nitro-modal" hidden role="dialog" aria-modal="true" aria-label="' . esc_attr__( 'Search', 'nitrobuilder' ) . '"><div class="nitro-modal-box"><form role="search" method="get" class="nitro-search" action="' . esc_url( home_url( '/' ) ) . '"><label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html__( 'Search', 'nitrobuilder' ) . '</label><input id="' . esc_attr( $id ) . '" type="search" name="s" placeholder="' . esc_attr( $s['placeholder'] ) . '"><button type="submit" aria-label="' . esc_attr__( 'Search', 'nitrobuilder' ) . '">' . Icons::svg( 'search', 18 ) . '</button></form><button type="button" class="nitro-modal-x" data-nitro-close aria-label="' . esc_attr__( 'Close', 'nitrobuilder' ) . '">&times;</button></div></div>';
	}

	public static function account_icon( $s ) {
		$url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : '';
		if ( ! $url ) {
			$url = is_user_logged_in() ? get_edit_profile_url() : wp_login_url();
		}
		return '<a class="nitro-account" href="' . esc_url( $url ) . '" aria-label="' . esc_attr( $s['label'] ?: __( 'My account', 'nitrobuilder' ) ) . '">' . Icons::svg( $s['icon'] ?: 'user', 22 ) . ( $s['label'] ? '<span>' . esc_html( $s['label'] ) . '</span>' : '' ) . '</a>';
	}

	public static function language_switcher( $s ) {
		$items = array();
		if ( function_exists( 'pll_the_languages' ) ) {
			$html = pll_the_languages( array( 'echo' => 0, 'show_flags' => ! empty( $s['flags'] ) ? 1 : 0, 'show_names' => 1, 'dropdown' => 'dropdown' === $s['style'] ? 1 : 0 ) );
			return '<div class="nitro-lang"><ul>' . wp_kses_post( (string) $html ) . '</ul></div>';
		}
		$langs = apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
		if ( is_array( $langs ) ) {
			foreach ( $langs as $l ) {
				$items[] = '<li class="' . ( ! empty( $l['active'] ) ? 'is-active' : '' ) . '"><a href="' . esc_url( $l['url'] ) . '" hreflang="' . esc_attr( $l['language_code'] ) . '">' . esc_html( strtoupper( $l['language_code'] ) ) . '</a></li>';
			}
			return '<div class="nitro-lang"><ul>' . implode( '', $items ) . '</ul></div>';
		}
		return self::note( __( 'Install WPML or Polylang to show a language switcher.', 'nitrobuilder' ) );
	}

	public static function copyright( $s ) {
		$t = str_replace( array( '{year}', '{site}' ), array( gmdate( 'Y' ), get_bloginfo( 'name' ) ), (string) $s['text'] );
		return '<p class="nitro-copy">' . wp_kses_post( $t ) . '</p>';
	}

	public static function back_to_top( $s ) {
		return '<button type="button" class="nitro-btt nitro-btt-' . esc_attr( 'left' === $s['pos'] ? 'left' : 'right' ) . '" data-offset="' . (int) $s['offset'] . '" aria-label="' . esc_attr__( 'Back to top', 'nitrobuilder' ) . '" hidden>' . Icons::svg( 'arrow-up', 20 ) . '</button>';
	}
}
