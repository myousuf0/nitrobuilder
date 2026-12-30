<?php
/**
 * Query-driven post widgets: one class, many presets
 * (Posts, Post Grid, Carousel, Portfolio, Masonry, Filterable, Latest, Archive, Loop Grid, Query Grid, Magazine, Post Filter, Related).
 *
 * @package Nitro
 */

namespace Nitro\Widgets;

use Nitro\Tpl;

defined( 'ABSPATH' ) || exit;

/**
 * Posts widget.
 */
class Posts extends Widget_Base {

	/** @var string */
	private $id;

	/** @var array */
	private $p;

	/**
	 * @param string $id Widget id.
	 * @param array  $p  Preset.
	 */
	public function __construct( $id, array $p ) {
		$this->id = $id;
		$this->p  = $p;
	}

	/**
	 * Presets.
	 *
	 * @return array
	 */
	public static function presets() {
		return array(
			'posts'                => array( 'Posts', 'wordpress', array( 'layout' => 'grid' ) ),
			'post-grid'            => array( 'Post Grid (Filterable)', 'wordpress', array( 'layout' => 'grid', 'filter' => true ) ),
			'post-carousel'        => array( 'Post Carousel / Slider', 'wordpress', array( 'layout' => 'carousel' ) ),
			'portfolio'            => array( 'Portfolio', 'wordpress', array( 'layout' => 'grid', 'show_excerpt' => false, 'ratio' => '4/3', 'overlay' => true ) ),
			'masonry-portfolio'    => array( 'Masonry Portfolio', 'wordpress', array( 'layout' => 'masonry', 'show_excerpt' => false, 'overlay' => true ) ),
			'filterable-portfolio' => array( 'Filterable Portfolio', 'wordpress', array( 'layout' => 'grid', 'filter' => true, 'show_excerpt' => false, 'overlay' => true ) ),
			'latest-posts'         => array( 'Latest Posts', 'wordpress', array( 'layout' => 'list', 'count' => 5, 'show_excerpt' => false ) ),
			'archive-posts'        => array( 'Archive Posts', 'wordpress', array( 'layout' => 'grid', 'source' => 'current' ) ),
			'loop-grid'            => array( 'Loop Grid', 'creative', array( 'layout' => 'grid' ) ),
			'query-grid'           => array( 'Query Grid', 'thirdparty', array( 'layout' => 'grid' ) ),
			'magazine-grid'        => array( 'Magazine Grid / Slider', 'thirdparty', array( 'layout' => 'magazine', 'count' => 5 ) ),
			'post-filter'          => array( 'Post Filter Module', 'thirdparty', array( 'layout' => 'grid', 'filter' => true ) ),
			'related-posts'        => array( 'Related Posts', 'wordpress', array( 'layout' => 'grid', 'count' => 3, 'source' => 'related' ) ),
		);
	}

	public function name() {
		return $this->id;
	}
	public function title() {
		return $this->p[0];
	}
	public function category() {
		return $this->p[1];
	}
	public function icon() {
		return 'layers';
	}
	public function keywords() {
		return 'blog query loop archive cpt';
	}
	public function js() {
		return 'media:posts';
	}
	public function js_config( array $s ) {
		return array( 'layout' => $s['layout'], 'filter' => ! empty( $s['filter'] ) );
	}

	protected function controls() {
		$o = $this->p[2];
		$g = '{{WRAPPER}} .nitro-posts-grid';
		return array(
			array( 'source', 'select', 'Source', $o['source'] ?? 'query', array( 'o' => array( 'query' => 'Custom Query', 'current' => 'Current Archive / Main Query', 'related' => 'Related (same category)' ) ) ),
			array( 'post_type', 'select', 'Post Type', 'post', array( 'dyn' => 'post_types', 'cond' => array( 'source' => 'query' ) ) ),
			array( 'terms', 'text', 'Category slugs (comma separated)', '', array( 'cond' => array( 'source' => 'query' ) ) ),
			array( 'count', 'number', 'Posts Count', $o['count'] ?? 6 ),
			array( 'orderby', 'select', 'Order By', 'date', array( 'o' => array( 'date' => 'Date', 'title' => 'Title', 'rand' => 'Random', 'comment_count' => 'Comments', 'menu_order' => 'Menu Order' ) ) ),
			array( 'order', 'select', 'Order', 'DESC', array( 'o' => array( 'DESC' => 'Descending', 'ASC' => 'Ascending' ) ) ),
			array( 'layout', 'select', 'Layout', $o['layout'], array( 'o' => array( 'grid' => 'Grid', 'list' => 'List', 'masonry' => 'Masonry', 'carousel' => 'Carousel', 'magazine' => 'Magazine' ) ) ),
			array( 'filter', 'switch', 'Category Filter Buttons', ! empty( $o['filter'] ) ),
			array( 'columns', 'slider', 'Columns', 3, array( 'min' => 1, 'max' => 6, 'unit' => '', 'r' => true, 'sel' => array( $g => '--cols:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'gap', 'slider', 'Gap', 24, array( 'min' => 0, 'max' => 80, 'unit' => 'px', 'r' => true, 'sel' => array( $g => 'gap:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'ratio', 'select', 'Image Ratio', $o['ratio'] ?? '16/10', array( 'o' => array( '16/10' => '16:10', '1/1' => '1:1', '4/3' => '4:3', '3/4' => '3:4', 'auto' => 'Auto' ), 'sel' => array( '{{WRAPPER}} .nitro-post-img img' => 'aspect-ratio:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'overlay', 'switch', 'Title over image', ! empty( $o['overlay'] ) ),
			array( 'show_image', 'switch', 'Show Image', true ),
			array( 'show_meta', 'switch', 'Show Meta', true ),
			array( 'show_excerpt', 'switch', 'Show Excerpt', $o['show_excerpt'] ?? true ),
			array( 'excerpt_len', 'number', 'Excerpt Words', 22, array( 'cond' => array( 'show_excerpt' => true ) ) ),
			array( 'more', 'text', 'Read More Text', 'Read more →' ),
			array( 'card_bg', 'color', 'Card Background', null, array( 'sel' => array( '{{WRAPPER}} .nitro-post' => 'background:{{VALUE}}' ) ) ),
			array( 'card_radius', 'dims', 'Card Radius', null, array( 'sel' => array( '{{WRAPPER}} .nitro-post' => 'border-radius:{{VALUE}}' ) ) ),
			array( 'title_typo', 'typo', 'Title Typography', null, array( 'sel' => array( '{{WRAPPER}} .nitro-post-title' => '' ) ) ),
		);
	}

	public function render( array $s, array $ctx ) {
		global $wp_query;
		$args = array(
			'post_status'         => 'publish',
			'posts_per_page'      => max( 1, min( 48, (int) $s['count'] ) ),
			'orderby'             => in_array( $s['orderby'], array( 'date', 'title', 'rand', 'comment_count', 'menu_order' ), true ) ? $s['orderby'] : 'date',
			'order'               => 'ASC' === $s['order'] ? 'ASC' : 'DESC',
			'ignore_sticky_posts' => true,
		);
		if ( 'current' === $s['source'] && ! \Nitro\Renderer::$editing && $wp_query && $wp_query->have_posts() ) {
			$posts = $wp_query->posts;
			$q     = null;
		} else {
			if ( 'related' === $s['source'] ) {
				$pid              = get_the_ID();
				$args['post_type'] = get_post_type( $pid ) ? get_post_type( $pid ) : 'post';
				$args['category__in'] = $pid ? wp_get_post_categories( $pid ) : array();
				$args['post__not_in'] = $pid ? array( $pid ) : array();
			} else {
				$args['post_type'] = post_type_exists( $s['post_type'] ) ? $s['post_type'] : 'post';
				if ( $s['terms'] ) {
					$args['category_name'] = sanitize_text_field( $s['terms'] );
				}
			}
			$q     = new \WP_Query( apply_filters( 'nitro/posts/query_args', $args, $s ) );
			$posts = $q->posts;
		}
		if ( ! $posts ) {
			return '<p class="nitro-empty">' . esc_html__( 'No posts found.', 'nitrobuilder' ) . '</p>';
		}
		$cats  = array();
		$cards = '';
		foreach ( $posts as $p ) {
			$terms = get_the_category( $p->ID );
			$slugs = array();
			foreach ( (array) $terms as $t ) {
				$slugs[]           = $t->slug;
				$cats[ $t->slug ] = $t->name;
			}
			$img = '';
			if ( $s['show_image'] && has_post_thumbnail( $p ) ) {
				$img = '<a class="nitro-post-img" href="' . esc_url( get_permalink( $p ) ) . '" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail( $p, 'large', \Nitro\Renderer::$editing ? array() : array( 'loading' => 'lazy' ) ) . '</a>';
			} elseif ( $s['show_image'] ) {
				$img = '<a class="nitro-post-img nitro-noimg" href="' . esc_url( get_permalink( $p ) ) . '" tabindex="-1" aria-hidden="true"></a>';
			}
			$meta = $s['show_meta'] ? '<div class="nitro-post-meta"><time datetime="' . esc_attr( get_the_date( 'c', $p ) ) . '">' . esc_html( get_the_date( '', $p ) ) . '</time> · ' . esc_html( get_the_author_meta( 'display_name', $p->post_author ) ) . '</div>' : '';
			$ex   = $s['show_excerpt'] ? '<p class="nitro-post-excerpt">' . esc_html( wp_trim_words( has_excerpt( $p ) ? $p->post_excerpt : wp_strip_all_tags( strip_shortcodes( $p->post_content ) ), (int) $s['excerpt_len'] ) ) . '</p>' : '';
			$more = $s['more'] ? '<a class="nitro-post-more" href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( $s['more'] ) . '</a>' : '';
			$cards .= '<article class="nitro-post' . ( $s['overlay'] ? ' nitro-post-overlay' : '' ) . '" data-cats="' . esc_attr( implode( ' ', $slugs ) ) . '">' . $img . '<div class="nitro-post-body">' . $meta . '<h3 class="nitro-post-title"><a href="' . esc_url( get_permalink( $p ) ) . '">' . esc_html( get_the_title( $p ) ) . '</a></h3>' . $ex . ( $s['overlay'] ? '' : $more ) . '</div></article>';
		}
		$filter = '';
		if ( ! empty( $s['filter'] ) && $cats ) {
			$filter = '<div class="nitro-posts-filter" role="group" aria-label="' . esc_attr__( 'Filter', 'nitrobuilder' ) . '"><button type="button" class="is-active" data-f="*">' . esc_html__( 'All', 'nitrobuilder' ) . '</button>';
			foreach ( $cats as $slug => $name ) {
				$filter .= '<button type="button" data-f="' . esc_attr( $slug ) . '">' . esc_html( $name ) . '</button>';
			}
			$filter .= '</div>';
		}
		wp_reset_postdata();
		$lay = in_array( $s['layout'], array( 'grid', 'list', 'masonry', 'carousel', 'magazine' ), true ) ? $s['layout'] : 'grid';
		return '<div class="nitro-posts nitro-layout-' . $lay . '">' . $filter . '<div class="nitro-posts-grid' . ( 'carousel' === $lay ? ' nitro-carousel-track' : '' ) . '">' . $cards . '</div></div>';
	}
}
