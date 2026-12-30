<?php
/**
 * Media & gallery widgets.
 *
 * @package Nitro
 */

defined( 'ABSPATH' ) || exit;

$W   = '{{WRAPPER}}';
$gal = function ( $n = 3 ) {
	$d = array();
	for ( $i = 1; $i <= $n; $i++ ) {
		$d[] = array( 'id' => 0, 'url' => '', 'alt' => '' );
	}
	return array( 'gallery', 'gallery', 'Images', array() );
};
$cols = function ( $def = 3, $sel = '.nitro-gal' ) use ( $W ) {
	return array( 'cols', 'slider', 'Columns', $def, array( 'min' => 1, 'max' => 8, 'unit' => '', 'r' => true, 'sel' => array( $W . ' ' . $sel => '--cols:{{VALUE}}' ), 'tab' => 'content' ) );
};
$gap  = function ( $sel = '.nitro-gal' ) use ( $W ) {
	return array( 'gap', 'slider', 'Gap', 16, array( 'min' => 0, 'max' => 80, 'unit' => 'px', 'r' => true, 'sel' => array( $W . ' ' . $sel => 'gap:{{VALUE}};column-gap:{{VALUE}}' ), 'tab' => 'content' ) );
};

return array(
	array(
		'id'     => 'image-box', 'title' => 'Image Box', 'icon' => 'image', 'cat' => 'media', 'kw' => 'card feature',
		'fields' => array(
			array( 'image', 'media', 'Image' ),
			array( 'title', 'text', 'Title', 'This is the heading' ),
			array( 'text', 'textarea', 'Description', 'Click edit button to change this text. Lorem ipsum dolor sit amet.' ),
			array( 'link', 'url', 'Link' ),
			array( 'pos', 'choose', 'Image Position', 'top', array( 'o' => array( 'top' => 'Top', 'left' => 'Left', 'right' => 'Right' ) ) ),
			array( 'align', 'choose', 'Align', null, array( 'o' => array( 'left' => 'Left', 'center' => 'Center', 'right' => 'Right' ), 'r' => true, 'sel' => array( $W . ' .nitro-box' => 'text-align:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'title_color', 'color', 'Title Color', null, array( 'sel' => array( $W . ' .nitro-box-title' => 'color:{{VALUE}}' ) ) ),
			array( 'title_typo', 'typo', 'Title Typography', null, array( 'sel' => array( $W . ' .nitro-box-title' => '' ) ) ),
		),
		'tpl'    => '<div class="nitro-box nitro-box-img nitro-pos-{pos:attr}">{?image}<div class="nitro-box-media">{image:img}</div>{/?image}<div class="nitro-box-body"><h3 class="nitro-box-title">{title}</h3><p>{text}</p>{?link}<a class="nitro-box-link"{link:href}>Learn more →</a>{/?link}</div></div>',
	),
	array(
		'id'     => 'icon-box', 'title' => 'Icon Box', 'icon' => 'star', 'cat' => 'media', 'kw' => 'feature service',
		'fields' => array(
			array( 'icon', 'icon', 'Icon', 'zap' ),
			array( 'title', 'text', 'Title', 'This is the heading' ),
			array( 'text', 'textarea', 'Description', 'Click edit button to change this text. Lorem ipsum dolor sit amet.' ),
			array( 'link', 'url', 'Link' ),
			array( 'pos', 'choose', 'Icon Position', 'top', array( 'o' => array( 'top' => 'Top', 'left' => 'Left', 'right' => 'Right' ) ) ),
			array( 'align', 'choose', 'Align', null, array( 'o' => array( 'left' => 'Left', 'center' => 'Center', 'right' => 'Right' ), 'r' => true, 'sel' => array( $W . ' .nitro-box' => 'text-align:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'icon_color', 'color', 'Icon Color', null, array( 'sel' => array( $W . ' .nitro-box-icon' => 'color:{{VALUE}}' ) ) ),
			array( 'icon_bg', 'color', 'Icon Background', null, array( 'sel' => array( $W . ' .nitro-box-icon' => 'background:{{VALUE}}' ) ) ),
			array( 'icon_size', 'slider', 'Icon Size', 28, array( 'min' => 16, 'max' => 96, 'unit' => 'px', 'sel' => array( $W . ' .nitro-box-icon svg,' . $W . ' .nitro-box-icon i' => 'width:{{VALUE}};height:{{VALUE}};font-size:{{VALUE}}' ) ) ),
			array( 'title_typo', 'typo', 'Title Typography', null, array( 'sel' => array( $W . ' .nitro-box-title' => '' ) ) ),
		),
		'tpl'    => '<div class="nitro-box nitro-pos-{pos:attr}"><div class="nitro-box-icon">{icon:icon}</div><div class="nitro-box-body"><h3 class="nitro-box-title">{title}</h3><p>{text}</p>{?link}<a class="nitro-box-link"{link:href}>Learn more →</a>{/?link}</div></div>',
	),
	array(
		'id'     => 'image-carousel', 'title' => 'Image Carousel', 'icon' => 'image', 'cat' => 'media', 'kw' => 'slider lightbox',
		'js'     => 'media:carousel', 'jscfg' => array( 'autoplay', 'delay', 'dots', 'arrows', 'lightbox' ),
		'fields' => array(
			array( 'gallery', 'gallery', 'Images' ),
			array( 'slides', 'slider', 'Slides to show', 3, array( 'min' => 1, 'max' => 6, 'unit' => '', 'r' => true, 'sel' => array( $W . ' .nitro-carousel-track' => '--slides:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'gap', 'slider', 'Gap', 16, array( 'min' => 0, 'max' => 60, 'unit' => 'px', 'sel' => array( $W . ' .nitro-carousel-track' => 'gap:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'arrows', 'switch', 'Arrows', true ),
			array( 'dots', 'switch', 'Dots', true ),
			array( 'autoplay', 'switch', 'Autoplay', false ),
			array( 'delay', 'number', 'Autoplay delay (ms)', 4000 ),
			array( 'lightbox', 'switch', 'Lightbox', true ),
		),
		'tpl'    => '<div class="nitro-carousel"><div class="nitro-carousel-track">{#gallery}<figure class="nitro-slide"><a href="{url:url}" data-nitro-lightbox="1">{@item:img}</a></figure>{/gallery}</div></div>',
	),
	array(
		'id'     => 'media-gallery', 'title' => 'Media Gallery', 'icon' => 'image', 'cat' => 'media', 'kw' => 'grid masonry photos',
		'js'     => 'media:lightbox',
		'fields' => array(
			array( 'gallery', 'gallery', 'Images' ),
			array( 'layout', 'select', 'Layout', 'grid', array( 'o' => array( 'grid' => 'Grid', 'masonry' => 'Masonry' ) ) ),
			$cols(), $gap(),
			array( 'radius', 'dims', 'Image Radius', null, array( 'sel' => array( $W . ' .nitro-gal img' => 'border-radius:{{VALUE}}' ) ) ),
		),
		'tpl'    => '<div class="nitro-gal nitro-gal-{layout:attr}">{#gallery}<a href="{url:url}" data-nitro-lightbox="1">{@item:img}</a>{/gallery}</div>',
	),
	array(
		'id'     => 'video-gallery', 'title' => 'Video Gallery', 'icon' => 'video', 'cat' => 'media', 'kw' => 'youtube vimeo',
		'js'     => 'media:video',
		'fields' => array(
			array( 'items', 'repeater', 'Videos', array( array( 'title' => 'Video one', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' ) ), array( 'title' => 'title', 'fields' => array( array( 'title', 'text', 'Title', 'Video' ), array( 'url', 'text', 'YouTube / Vimeo URL', '' ), array( 'thumb', 'media', 'Thumbnail' ) ) ) ),
			$cols(), $gap(),
		),
		'cb'     => 'video_gallery',
	),
	array(
		'id'     => 'before-after', 'title' => 'Before / After Slider', 'icon' => 'layers', 'cat' => 'media', 'kw' => 'compare slider',
		'alias'  => array( 'image-comparison' => 'Image Comparison' ),
		'js'     => 'media:compare', 'jscfg' => array( 'start', 'vertical' ),
		'fields' => array(
			array( 'before', 'media', 'Before Image' ),
			array( 'after', 'media', 'After Image' ),
			array( 'start', 'slider', 'Start position %', 50, array( 'min' => 0, 'max' => 100, 'unit' => '%' ) ),
			array( 'vertical', 'switch', 'Vertical', false ),
			array( 'before_label', 'text', 'Before label', 'Before' ),
			array( 'after_label', 'text', 'After label', 'After' ),
		),
		'tpl'    => '<div class="nitro-compare" style="--pos:{start:int}%">{before:img}<div class="nitro-compare-after">{after:img}</div><span class="nitro-cl nitro-cl-b">{before_label}</span><span class="nitro-cl nitro-cl-a">{after_label}</span><div class="nitro-compare-handle" role="slider" tabindex="0" aria-label="Comparison" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{start:int}"></div></div>',
	),
	array(
		'id'     => 'hotspots', 'title' => 'Hotspots', 'icon' => 'map-pin', 'cat' => 'media', 'kw' => 'tooltip image points',
		'fields' => array(
			array( 'image', 'media', 'Image' ),
			array( 'points', 'repeater', 'Hotspots', array( array( 'x' => 30, 'y' => 40, 'title' => 'Feature', 'text' => 'Describe this spot.' ) ), array( 'title' => 'title', 'fields' => array( array( 'x', 'number', 'X %', 50 ), array( 'y', 'number', 'Y %', 50 ), array( 'title', 'text', 'Title', 'Hotspot' ), array( 'text', 'textarea', 'Text', '' ) ) ) ),
		),
		'tpl'    => '<div class="nitro-hotspots">{image:img}{#points}<button type="button" class="nitro-hs" style="left:{x:int}%;top:{y:int}%" aria-label="{title:attr}"><span class="nitro-hs-dot"></span><span class="nitro-hs-tip"><strong>{title}</strong>{text}</span></button>{/points}</div>',
	),
	array(
		'id'     => 'lottie', 'title' => 'Lottie Animation', 'icon' => 'play', 'cat' => 'media', 'kw' => 'json animation',
		'js'     => 'media:lottie', 'jscfg' => array( 'url', 'loop', 'autoplay', 'scroll' ),
		'fields' => array(
			array( 'url', 'text', 'Lottie JSON URL', '' ),
			array( 'file', 'media', 'or upload JSON', null, array( 'mt' => 'any' ) ),
			array( 'loop', 'switch', 'Loop', true ),
			array( 'autoplay', 'switch', 'Autoplay', true ),
			array( 'scroll', 'switch', 'Play on scroll (scrub)', false ),
			array( 'width', 'slider', 'Width', 100, array( 'min' => 10, 'max' => 100, 'unit' => '%', 'sel' => array( $W . ' .nitro-lottie' => 'width:{{VALUE}};margin:0 auto' ), 'tab' => 'content' ) ),
		),
		'tpl'    => '<div class="nitro-lottie" role="img" aria-label="Animation"></div>',
	),
	array(
		'id'     => 'svg-animator', 'title' => 'SVG Animator', 'icon' => 'zap', 'cat' => 'media', 'kw' => 'draw stroke path',
		'js'     => 'fx:svgdraw', 'jscfg' => array( 'duration', 'trigger' ),
		'fields' => array(
			array( 'svg', 'svg', 'SVG markup', '<svg viewBox="0 0 100 100"><path d="M10 80 C 30 10, 70 10, 90 80" fill="none" stroke="currentColor" stroke-width="3"/></svg>' ),
			array( 'duration', 'number', 'Draw duration (ms)', 2000 ),
			array( 'trigger', 'select', 'Trigger', 'view', array( 'o' => array( 'view' => 'When in view', 'hover' => 'On hover', 'scroll' => 'Scroll scrub' ) ) ),
			array( 'stroke', 'color', 'Stroke', null, array( 'sel' => array( $W . ' svg *' => 'stroke:{{VALUE}}' ) ) ),
		),
		'cb'     => 'svg',
	),
	array(
		'id'     => 'image-scroller', 'title' => 'Image Scroller', 'icon' => 'image', 'cat' => 'media', 'kw' => 'screenshot tall hover scroll',
		'fields' => array(
			array( 'image', 'media', 'Tall Image / Screenshot' ),
			array( 'height', 'slider', 'Frame Height', 420, array( 'min' => 200, 'max' => 900, 'unit' => 'px', 'sel' => array( $W . ' .nitro-imgscroll' => 'height:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'speed', 'number', 'Scroll duration (s)', 6, array( 'sel' => array( $W . ' .nitro-imgscroll img' => 'transition-duration:{{VALUE}}s' ), 'tab' => 'content', 'unit' => '' ) ),
			array( 'link', 'url', 'Link' ),
		),
		'tpl'    => '<a class="nitro-imgscroll"{link:href}>{image:img}</a>',
	),
	array(
		'id'     => 'stacked-cards', 'title' => 'Stacked Cards', 'icon' => 'layers', 'cat' => 'media', 'kw' => 'cards showcase hover',
		'fields' => array(
			array( 'items', 'repeater', 'Cards', array( array( 'title' => 'Card one', 'text' => 'Short description.' ), array( 'title' => 'Card two', 'text' => 'Short description.' ), array( 'title' => 'Card three', 'text' => 'Short description.' ) ), array( 'title' => 'title', 'fields' => array( array( 'title', 'text', 'Title', 'Card' ), array( 'text', 'textarea', 'Text', '' ), array( 'image', 'media', 'Image' ) ) ) ),
		),
		'tpl'    => '<div class="nitro-stackcards">{#items}<article class="nitro-sc" style="--i:{@i:int}">{?image}{image:img}{/?image}<h3>{title}</h3><p>{text}</p></article>{/items}</div>',
	),
	array(
		'id'     => 'viewer-360', 'title' => '360° Photo Viewer', 'icon' => 'globe', 'cat' => 'media', 'kw' => '360 rotate product spin',
		'js'     => 'media:view360',
		'fields' => array(
			array( 'frames', 'gallery', 'Frames (in rotation order)' ),
			array( 'sensitivity', 'number', 'Drag sensitivity (px per frame)', 12 ),
		),
		'tpl'    => '<div class="nitro-360" tabindex="0" role="img" aria-label="360 view">{#frames}<img src="{url:url}" alt="" loading="lazy" hidden>{/frames}<span class="nitro-360-hint">⟲ Drag</span></div>',
	),
	array(
		'id'     => 'video-playlist', 'title' => 'Video Playlist', 'icon' => 'video', 'cat' => 'media', 'kw' => 'youtube list',
		'js'     => 'media:playlist',
		'fields' => array(
			array( 'items', 'repeater', 'Videos', array( array( 'title' => 'First video', 'url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' ) ), array( 'title' => 'title', 'fields' => array( array( 'title', 'text', 'Title', 'Video' ), array( 'url', 'text', 'YouTube / Vimeo URL', '' ) ) ) ),
		),
		'cb'     => 'playlist',
	),
);
