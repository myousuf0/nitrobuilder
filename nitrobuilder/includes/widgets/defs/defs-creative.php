<?php
/**
 * Creative & special-effects widgets.
 *
 * @package Nitro
 */

defined( 'ABSPATH' ) || exit;

$W    = '{{WRAPPER}}';
$cat  = 'creative';
$rep  = function ( $key, $label, $default, $fields, $title = 'title' ) {
	return array( $key, 'repeater', $label, $default, array( 'title' => $title, 'fields' => $fields ) );
};
$t    = array( 'title', 'text', 'Title', 'Title' );
$tx   = array( 'text', 'textarea', 'Text', '' );
$img  = array( 'image', 'media', 'Image' );
$lnk  = array( 'link', 'url', 'Link' );
$tyh  = function ( $sel ) {
	return array( 'typo', 'typo', 'Typography', null, array( 'sel' => array( $sel => '' ) ) );
};

return array(
	array( 'id' => 'animated-headline', 'title' => 'Animated Headline', 'icon' => 'zap', 'cat' => $cat, 'kw' => 'typing rotating highlight', 'js' => 'fx:headline', 'jscfg' => array( 'style', 'words', 'speed' ),
		'fields' => array( array( 'before', 'text', 'Before text', 'We build' ), array( 'words', 'textarea', 'Animated words (one per line)', "websites\nbrands\nexperiences" ), array( 'after', 'text', 'After text', 'that convert.' ), array( 'style', 'select', 'Animation', 'typing', array( 'o' => array( 'typing' => 'Typing', 'rotate' => 'Rotate', 'highlight' => 'Highlight' ) ) ), array( 'speed', 'number', 'Speed (ms)', 2200 ), array( 'tag', 'select', 'Tag', 'h2', array( 'o' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3' ) ) ), array( 'accent', 'color', 'Animated color', null, array( 'sel' => array( $W . ' .nitro-ah-word' => 'color:{{VALUE}}' ) ) ), $tyh( $W . ' .nitro-heading' ) ),
		'cb' => 'headline' ),
	array( 'id' => 'dual-color-heading', 'title' => 'Dual Color Heading', 'icon' => 'menu', 'cat' => $cat,
		'fields' => array( array( 'first', 'text', 'First part', 'Make it' ), array( 'second', 'text', 'Highlighted part', 'Stand Out' ), array( 'tag', 'select', 'Tag', 'h2', array( 'o' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4' ) ) ), array( 'c2', 'color', 'Highlight Color', null, array( 'sel' => array( $W . ' .nitro-dc-2' => 'color:{{VALUE}}' ) ) ), $tyh( $W . ' .nitro-heading' ) ),
		'cb' => 'dual_heading' ),
	array( 'id' => 'multi-heading', 'title' => 'Multi Heading', 'icon' => 'menu', 'cat' => $cat,
		'fields' => array( $rep( 'items', 'Headings', array( array( 'text' => 'Overline', 'tag' => 'p' ), array( 'text' => 'Main heading', 'tag' => 'h2' ), array( 'text' => 'Supporting subtitle', 'tag' => 'p' ) ), array( array( 'text', 'text', 'Text', 'Heading' ), array( 'tag', 'select', 'Tag', 'h2', array( 'o' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'h4' => 'H4', 'p' => 'p', 'span' => 'span' ) ) ) ), 'text' ) ),
		'cb' => 'multi_heading' ),
	array( 'id' => 'code-highlight', 'title' => 'Code Highlight', 'icon' => 'code', 'cat' => $cat, 'js' => 'fx:highlight',
		'fields' => array( array( 'code', 'code', 'Code', "function hello(name) {\n  // greet\n  return 'Hi ' + name;\n}" ), array( 'lang', 'text', 'Language label', 'javascript' ), array( 'copy', 'switch', 'Copy button', true ) ),
		'tpl' => '<div class="nitro-code"><div class="nitro-code-bar"><span>{lang}</span>{?copy}<button type="button" data-copy>Copy</button>{/?copy}</div><pre><code>{code}</code></pre></div>' ),
	array( 'id' => 'global-widget', 'title' => 'Global Widget', 'icon' => 'globe', 'cat' => $cat, 'kw' => 'reusable saved',
		'fields' => array( array( 'template', 'select', 'Saved global widget', '', array( 'dyn' => 'templates' ) ) ), 'cb' => 'template' ),
	array( 'id' => 'template', 'title' => 'Template', 'icon' => 'layers', 'cat' => $cat, 'kw' => 'saved section insert',
		'fields' => array( array( 'template', 'select', 'Saved template', '', array( 'dyn' => 'templates' ) ) ), 'cb' => 'template' ),
	array( 'id' => 'reviews', 'title' => 'Reviews', 'icon' => 'star', 'cat' => $cat, 'kw' => 'google stars rating',
		'fields' => array( $rep( 'items', 'Reviews', array( array( 'name' => 'Alex P.', 'text' => 'Great service!', 'rating' => 5 ), array( 'name' => 'Jordan K.', 'text' => 'Fast and friendly.', 'rating' => 5 ) ), array( array( 'name', 'text', 'Name', 'Name' ), array( 'text', 'textarea', 'Review', '' ), array( 'rating', 'number', 'Rating', 5 ), array( 'source', 'text', 'Source', 'Google' ) ), 'name' ) ),
		'cb' => 'reviews' ),
	array( 'id' => 'embed-anywhere', 'title' => 'Embed Anywhere', 'icon' => 'code', 'cat' => $cat, 'kw' => 'iframe',
		'fields' => array( array( 'url', 'text', 'https:// URL', '' ), array( 'ratio', 'text', 'Aspect ratio', '16/9' ) ), 'cb' => 'embed' ),
	array( 'id' => 'banner', 'title' => 'Banner', 'icon' => 'image', 'cat' => $cat, 'kw' => 'promo',
		'fields' => array( $img, array( 'title', 'text', 'Title', 'Summer Sale' ), array( 'text', 'text', 'Text', 'Up to 50% off' ), array( 'button', 'text', 'Button', 'Shop now' ), $lnk, array( 'height', 'slider', 'Height', 320, array( 'min' => 120, 'max' => 800, 'unit' => 'px', 'sel' => array( $W . ' .nitro-banner' => 'min-height:{{VALUE}}' ) ) ), array( 'overlay', 'color', 'Overlay', 'rgba(15,23,42,.45)', array( 'sel' => array( $W . ' .nitro-banner::before' => 'background:{{VALUE}}' ) ) ) ),
		'tpl' => '<div class="nitro-banner">{image:img}<div class="nitro-banner-in"><h3>{title}</h3><p>{text}</p>{?link}<a class="nitro-btn nitro-btn-solid"{link:href}>{button}</a>{/?link}</div></div>' ),
	array( 'id' => 'brands', 'title' => 'Brands / Client Logos', 'icon' => 'award', 'cat' => $cat, 'kw' => 'logos clients strip', 'js' => 'media:carousel', 'jscfg' => array( 'autoplay', 'delay', 'arrows', 'dots' ),
		'fields' => array( array( 'gallery', 'gallery', 'Logos' ), array( 'autoplay', 'switch', 'Autoplay', true ), array( 'delay', 'number', 'Delay (ms)', 2500 ), array( 'arrows', 'hidden', 'a', false ), array( 'dots', 'hidden', 'd', false ), array( 'gray', 'switch', 'Grayscale until hover', true ), array( 'slides', 'slider', 'Logos visible', 5, array( 'min' => 2, 'max' => 8, 'unit' => '', 'r' => true, 'sel' => array( $W . ' .nitro-carousel-track' => '--slides:{{VALUE}}' ), 'tab' => 'content' ) ) ),
		'tpl' => '<div class="nitro-carousel nitro-brands{?gray} is-gray{/?gray}"><div class="nitro-carousel-track">{#gallery}<div class="nitro-slide">{@item:img}</div>{/gallery}</div></div>' ),
	array( 'id' => 'image-hover-effects', 'title' => 'Image Hover Effects', 'icon' => 'image', 'cat' => $cat,
		'fields' => array( $img, $lnk, array( 'title', 'text', 'Caption', 'Project name' ), array( 'effect', 'select', 'Effect', 'slide-up', array( 'o' => array( 'slide-up' => 'Slide-up caption', 'zoom' => 'Zoom + overlay', 'reveal' => 'Fade overlay', 'rotate' => 'Rotate zoom' ) ) ) ),
		'tpl' => '<a class="nitro-ihe nitro-ihe-{effect:attr}"{link:href}>{image:img}<span class="nitro-ihe-cap">{title}</span></a>' ),
	array( 'id' => 'tilt', 'title' => 'Tilt Effect', 'icon' => 'layers', 'cat' => $cat, 'js' => 'fx:tilt', 'jscfg' => array( 'max', 'glare' ), 'alias' => array( '3d-tilt-card' => '3D Tilt Card' ),
		'fields' => array( array( 'icon', 'icon', 'Icon', 'zap' ), array( 'title', 'text', 'Title', 'Tilt me' ), array( 'text', 'textarea', 'Text', 'Move your mouse over this card.' ), array( 'max', 'number', 'Max tilt (deg)', 12 ), array( 'glare', 'switch', 'Glare', true ) ),
		'tpl' => '<div class="nitro-tilt"><div class="nitro-tilt-in">{icon:icon}<h3>{title}</h3><p>{text}</p></div><span class="nitro-glare"></span></div>' ),
	array( 'id' => 'marquee', 'title' => 'Marquee / Ticker', 'icon' => 'arrow-right', 'cat' => $cat, 'kw' => 'scrolling text logos',
		'alias' => array( 'gradient-text-marquee' => 'Gradient Text Marquee' ),
		'fields' => array( array( 'text', 'textarea', 'Items (one per line)', "Design\nDevelop\nLaunch" ), array( 'speed', 'slider', 'Duration (s)', 20, array( 'min' => 4, 'max' => 90, 'unit' => 's', 'sel' => array( $W . ' .nitro-marquee-track' => 'animation-duration:{{VALUE}}' ), 'tab' => 'content' ) ), array( 'reverse', 'switch', 'Reverse', false ), array( 'pause', 'switch', 'Pause on hover', true ), $tyh( $W . ' .nitro-marquee' ) ),
		'cb' => 'marquee' ),
	array( 'id' => 'scroll-progress', 'title' => 'Scroll Progress Bar', 'icon' => 'trending-up', 'cat' => $cat, 'js' => 'fx:scrollprogress', 'jscfg' => array( 'target' ), 'alias' => array( 'reading-progress' => 'Reading Progress Bar' ),
		'fields' => array( array( 'target', 'text', 'Track element (CSS selector, empty = page)', '' ), array( 'pos', 'select', 'Position', 'top', array( 'o' => array( 'top' => 'Fixed top', 'inline' => 'Inline' ) ) ), array( 'height', 'slider', 'Height', 4, array( 'min' => 2, 'max' => 20, 'unit' => 'px', 'sel' => array( $W . ' .nitro-spb' => 'height:{{VALUE}}' ), 'tab' => 'content' ) ), array( 'color', 'color', 'Color', null, array( 'sel' => array( $W . ' .nitro-spb i' => 'background:{{VALUE}}' ) ) ) ),
		'tpl' => '<div class="nitro-spb nitro-spb-{pos:attr}" role="progressbar" aria-label="Reading progress"><i></i></div>' ),
	array( 'id' => 'parallax-bg', 'title' => 'Parallax Background', 'icon' => 'image', 'cat' => $cat, 'js' => 'fx:parallax', 'jscfg' => array( 'speed' ),
		'fields' => array( $img, array( 'speed', 'slider', 'Speed', 0.3, array( 'min' => -1, 'max' => 1, 'unit' => '' ) ), array( 'height', 'slider', 'Height', 420, array( 'min' => 160, 'max' => 900, 'unit' => 'px', 'sel' => array( $W . ' .nitro-pbg' => 'height:{{VALUE}}' ) ) ), array( 'text', 'text', 'Overlay text', '' ) ),
		'tpl' => '<div class="nitro-pbg"><div class="nitro-pbg-img" style="background-image:url({image:imgurl})"></div>{?text}<div class="nitro-pbg-text">{text}</div>{/?text}</div>' ),
	array( 'id' => 'video-bg', 'title' => 'Video Background', 'icon' => 'video', 'cat' => $cat, 'kw' => 'section background loop',
		'fields' => array( array( 'file', 'media', 'MP4 video', null, array( 'mt' => 'video' ) ), array( 'poster', 'media', 'Poster' ), array( 'height', 'slider', 'Height', 420, array( 'min' => 160, 'max' => 900, 'unit' => 'px', 'sel' => array( $W . ' .nitro-vbg' => 'height:{{VALUE}}' ) ) ), array( 'text', 'text', 'Overlay text', 'Video background' ) ),
		'tpl' => '<div class="nitro-vbg"><video src="{file:imgurl}" poster="{poster:imgurl}" autoplay muted loop playsinline aria-hidden="true"></video><div class="nitro-vbg-text">{text}</div></div>' ),
	array( 'id' => 'animated-gradient', 'title' => 'Animated Gradient Background', 'icon' => 'sun', 'cat' => $cat,
		'fields' => array( array( 'c1', 'color', 'Color 1', '#6c5ce7' ), array( 'c2', 'color', 'Color 2', '#00c2ff' ), array( 'c3', 'color', 'Color 3', '#ff6ec4' ), array( 'text', 'text', 'Text', 'Moving gradient' ), array( 'height', 'slider', 'Height', 320, array( 'min' => 100, 'max' => 900, 'unit' => 'px', 'sel' => array( $W . ' .nitro-ag' => 'min-height:{{VALUE}}' ) ) ) ),
		'tpl' => '<div class="nitro-ag" style="--c1:{c1:attr};--c2:{c2:attr};--c3:{c3:attr}"><span>{text}</span></div>' ),
	array( 'id' => 'text-reveal', 'title' => 'Text Reveal on Scroll', 'icon' => 'menu', 'cat' => $cat, 'js' => 'fx:reveal', 'jscfg' => array( 'mode' ),
		'fields' => array( array( 'text', 'textarea', 'Text', 'Words light up as you scroll past this sentence.' ), array( 'mode', 'select', 'Mode', 'scrub', array( 'o' => array( 'scrub' => 'Scrub with scroll', 'once' => 'Once in view' ) ) ), array( 'typo', 'typo', 'Typography', null, array( 'sel' => array( $W . ' .nitro-reveal' => '' ) ) ) ),
		'cb' => 'reveal' ),
	array( 'id' => 'spotlight', 'title' => 'Mouse-follow Spotlight Section', 'icon' => 'sun', 'cat' => $cat, 'js' => 'fx:spotlight',
		'fields' => array( array( 'title', 'text', 'Title', 'Spotlight' ), array( 'text', 'textarea', 'Text', 'Move your mouse across this section.' ), array( 'color', 'color', 'Spotlight color', 'rgba(108,92,231,.35)', array( 'sel' => array( $W . ' .nitro-spot' => '--spot:{{VALUE}}' ) ) ), array( 'size', 'slider', 'Size', 420, array( 'min' => 120, 'max' => 900, 'unit' => 'px', 'sel' => array( $W . ' .nitro-spot' => '--spot-size:{{VALUE}}' ), 'tab' => 'content' ) ) ),
		'tpl' => '<div class="nitro-spot"><h3>{title}</h3><p>{text}</p></div>' ),
	array( 'id' => 'bento-grid', 'title' => 'Bento Grid', 'icon' => 'grid', 'cat' => $cat, 'kw' => 'tiles layout',
		'fields' => array( $rep( 'items', 'Tiles', array( array( 'title' => 'Big feature', 'text' => 'Hero tile', 'size' => 'wide' ), array( 'title' => 'Fast', 'text' => 'Lightweight', 'size' => 'sq' ), array( 'title' => 'Flexible', 'text' => 'Every layout', 'size' => 'tall' ), array( 'title' => 'Secure', 'text' => 'Sanitised', 'size' => 'sq' ) ), array( $t, $tx, array( 'icon', 'icon', 'Icon', '' ), $img, array( 'size', 'select', 'Size', 'sq', array( 'o' => array( 'sq' => '1×1', 'wide' => '2×1', 'tall' => '1×2', 'big' => '2×2' ) ) ) ) ) ),
		'tpl' => '<div class="nitro-bento">{#items}<div class="nitro-bento-i nitro-bs-{size:attr}">{?image}{image:img}{/?image}{?icon}<span class="nitro-bento-ic">{icon:icon}</span>{/?icon}<h3>{title}</h3><p>{text}</p></div>{/items}</div>' ),
	array( 'id' => 'horizontal-scroll', 'title' => 'Horizontal Scroll Showcase', 'icon' => 'arrow-right', 'cat' => $cat, 'js' => 'fx:hscroll', 'libs' => array(),
		'fields' => array( $rep( 'items', 'Panels', array( array( 'title' => 'One', 'text' => 'First panel' ), array( 'title' => 'Two', 'text' => 'Second panel' ), array( 'title' => 'Three', 'text' => 'Third panel' ) ), array( $t, $tx, $img ) ) ),
		'tpl' => '<div class="nitro-hs-wrap"><div class="nitro-hs-sticky"><div class="nitro-hs-track">{#items}<article class="nitro-hs-panel">{?image}{image:img}{/?image}<h3>{title}</h3><p>{text}</p></article>{/items}</div></div></div>' ),
	array( 'id' => 'parallax-layers', 'title' => 'Parallax Layers', 'icon' => 'layers', 'cat' => $cat, 'js' => 'fx:parallax',
		'fields' => array( $rep( 'items', 'Layers (back → front)', array( array( 'speed' => 0.1 ), array( 'speed' => 0.3 ) ), array( $img, array( 'speed', 'number', 'Speed (-1…1)', 0.2 ) ), 'speed' ), array( 'height', 'slider', 'Height', 480, array( 'min' => 200, 'max' => 900, 'unit' => 'px', 'sel' => array( $W . ' .nitro-layers' => 'height:{{VALUE}}' ) ) ) ),
		'tpl' => '<div class="nitro-layers">{#items}<div class="nitro-layer" data-speed="{speed}">{image:img}</div>{/items}</div>' ),
	array( 'id' => 'scroll-stack-cards', 'title' => 'Scroll Stack Cards', 'icon' => 'layers', 'cat' => $cat, 'kw' => 'sticky stacking',
		'fields' => array( $rep( 'items', 'Cards', array( array( 'title' => 'Step one', 'text' => 'Plan' ), array( 'title' => 'Step two', 'text' => 'Design' ), array( 'title' => 'Step three', 'text' => 'Launch' ) ), array( $t, $tx, array( 'bg', 'color', 'Card color', '' ) ) ), array( 'top', 'slider', 'Sticky top', 100, array( 'min' => 0, 'max' => 300, 'unit' => 'px', 'sel' => array( $W . ' .nitro-ss-card' => 'top:calc({{VALUE}} + var(--i) * 18px)' ), 'tab' => 'content' ) ) ),
		'tpl' => '<div class="nitro-ss">{#items}<article class="nitro-ss-card" style="--i:{@i:int};background:{bg:attr}"><h3>{title}</h3><p>{text}</p></article>{/items}</div>' ),
	array( 'id' => 'visual-tabs', 'title' => 'Visual Tabs', 'icon' => 'layers', 'cat' => $cat, 'js' => 'ui:tabs',
		'fields' => array( $rep( 'items', 'Tabs', array( array( 'title' => 'Design', 'text' => 'Describe design.' ), array( 'title' => 'Build', 'text' => 'Describe build.' ) ), array( $t, $tx, $img ) ), array( 'layout', 'hidden', 'l', 'horizontal' ) ),
		'tpl' => '<div class="nitro-tabs nitro-tabs-visual"><div class="nitro-tab-nav" role="tablist">{#items}<button type="button" role="tab" class="nitro-tab-btn{?@first} is-active{/?@first}">{title}</button>{/items}</div><div class="nitro-tab-panels">{#items}<div class="nitro-tab-panel" role="tabpanel"><div><p>{text}</p></div>{image:img}</div>{/items}</div></div>' ),
	array( 'id' => 'ai-chat-showcase', 'title' => 'AI Chat Showcase', 'icon' => 'message', 'cat' => $cat, 'js' => 'fx:chat',
		'fields' => array( $rep( 'items', 'Messages', array( array( 'who' => 'user', 'text' => 'Build me a landing page.' ), array( 'who' => 'ai', 'text' => 'Done — hero, pricing and FAQ are ready.' ) ), array( array( 'who', 'select', 'From', 'user', array( 'o' => array( 'user' => 'User', 'ai' => 'AI' ) ) ), array( 'text', 'textarea', 'Message', '' ) ), 'text' ) ),
		'tpl' => '<div class="nitro-chat">{#items}<div class="nitro-msg nitro-msg-{who:attr}" hidden>{text}</div>{/items}</div>' ),
	array( 'id' => 'integrations-orbit', 'title' => 'Integrations Orbit', 'icon' => 'globe', 'cat' => $cat,
		'fields' => array( array( 'center', 'icon', 'Center icon', 'zap' ), array( 'items', 'repeater', 'Orbiting icons', array( array( 'icon' => 'mail' ), array( 'icon' => 'cart' ), array( 'icon' => 'calendar' ), array( 'icon' => 'message' ), array( 'icon' => 'cpu' ) ), array( 'title' => 'icon', 'fields' => array( array( 'icon', 'icon', 'Icon', 'star' ) ) ) ), array( 'size', 'slider', 'Size', 360, array( 'min' => 200, 'max' => 700, 'unit' => 'px', 'sel' => array( $W . ' .nitro-orbit' => 'width:{{VALUE}};height:{{VALUE}}' ) ) ) ),
		'cb' => 'orbit' ),
	array( 'id' => 'gsap-scroll-scenes', 'title' => 'GSAP Scroll Scenes', 'icon' => 'zap', 'cat' => $cat, 'js' => 'fx:gsapscene', 'libs' => array( 'gsap' ), 'jscfg' => array( 'effect', 'scrub', 'pin' ), 'kw' => 'scrolltrigger pin scrub',
		'fields' => array( array( 'title', 'text', 'Title', 'Scroll scene' ), array( 'text', 'textarea', 'Text', 'This block is animated by GSAP ScrollTrigger and stays in sync with Lenis.' ), array( 'effect', 'select', 'Effect', 'rise', array( 'o' => array( 'rise' => 'Rise + fade', 'scale' => 'Scale up', 'rotate' => 'Rotate in', 'slide' => 'Slide from left', 'pin' => 'Pin & scrub' ) ) ), array( 'scrub', 'switch', 'Scrub with scroll', true ), array( 'pin', 'switch', 'Pin while animating', false ) ),
		'tpl' => '<div class="nitro-scene"><h3>{title}</h3><p>{text}</p></div>' ),
	array( 'id' => 'scrollytelling', 'title' => 'Scrollytelling', 'icon' => 'play', 'cat' => $cat, 'js' => 'fx:story',
		'fields' => array( $rep( 'items', 'Steps', array( array( 'title' => 'Chapter 1', 'text' => 'Story text.' ), array( 'title' => 'Chapter 2', 'text' => 'More story.' ), array( 'title' => 'Chapter 3', 'text' => 'The end.' ) ), array( $t, $tx, $img ) ) ),
		'tpl' => '<div class="nitro-story"><div class="nitro-story-visual">{#items}<div class="nitro-story-img">{image:img}</div>{/items}</div><div class="nitro-story-steps">{#items}<section class="nitro-story-step"><h3>{title}</h3><p>{text}</p></section>{/items}</div></div>' ),
);
