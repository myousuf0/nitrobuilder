<?php
/**
 * Layout & interactive widgets.
 *
 * @package Nitro
 */

defined( 'ABSPATH' ) || exit;

$W = '{{WRAPPER}}';
$P = '#6c5ce7';

$tabs_items = array(
	array( 'title' => 'Tab one', 'content' => 'Content for the first tab.' ),
	array( 'title' => 'Tab two', 'content' => 'Content for the second tab.' ),
	array( 'title' => 'Tab three', 'content' => 'Content for the third tab.' ),
);
$qa         = array( 'title' => 'title', 'fields' => array( array( 'title', 'text', 'Title', 'Item' ), array( 'content', 'textarea', 'Content', 'Content' ) ) );
$accent     = array( 'accent', 'color', 'Accent Color', null, array( 'sel' => array( $W => '--nitro-accent:{{VALUE}}' ) ) );

return array(
	array(
		'id' => 'tabs', 'title' => 'Tabs', 'icon' => 'layers', 'cat' => 'layout', 'js' => 'ui:tabs',
		'fields' => array( array( 'items', 'repeater', 'Tabs', $tabs_items, $qa ), array( 'layout', 'choose', 'Layout', 'horizontal', array( 'o' => array( 'horizontal' => 'Horizontal', 'vertical' => 'Vertical' ) ) ), $accent ),
		'tpl' => '<div class="nitro-tabs nitro-tabs-{layout:attr}"><div class="nitro-tab-nav" role="tablist">{#items}<button type="button" role="tab" class="nitro-tab-btn{?@first} is-active{/?@first}">{title}</button>{/items}</div><div class="nitro-tab-panels">{#items}<div class="nitro-tab-panel" role="tabpanel">{content:br}</div>{/items}</div></div>',
	),
	array(
		'id' => 'accordion', 'title' => 'Accordion', 'icon' => 'menu', 'cat' => 'layout', 'kw' => 'faq collapse', 'js' => 'ui:accordion', 'jscfg' => array( 'multiple' ),
		'fields' => array( array( 'items', 'repeater', 'Items', $tabs_items, $qa ), array( 'multiple', 'switch', 'Allow multiple open', false ), $accent ),
		'tpl' => '<div class="nitro-acc">{#items}<div class="nitro-acc-item"><button type="button" class="nitro-acc-head" aria-expanded="false"><span>{title}</span><i class="nitro-acc-ico"></i></button><div class="nitro-acc-body" hidden><div>{content:br}</div></div></div>{/items}</div>',
	),
	array(
		'id' => 'toggle', 'title' => 'Toggle', 'icon' => 'plus', 'cat' => 'layout', 'kw' => 'multiple panels open', 'js' => 'ui:accordion', 'jscfg' => array( 'multiple' ),
		'fields' => array( array( 'items', 'repeater', 'Items', $tabs_items, $qa ), array( 'multiple', 'switch', 'Allow multiple open', true ), $accent ),
		'tpl' => '<div class="nitro-acc">{#items}<div class="nitro-acc-item"><button type="button" class="nitro-acc-head" aria-expanded="false"><span>{title}</span><i class="nitro-acc-ico"></i></button><div class="nitro-acc-body" hidden><div>{content:br}</div></div></div>{/items}</div>',
	),
	array(
		'id' => 'progress-bar', 'title' => 'Progress Bar', 'icon' => 'trending-up', 'cat' => 'layout', 'js' => 'ui:progress',
		'fields' => array(
			array( 'title', 'text', 'Title', 'Web Design' ), array( 'percent', 'slider', 'Percentage', 80, array( 'min' => 0, 'max' => 100, 'unit' => '%' ) ),
			array( 'bar', 'color', 'Bar Color', null, array( 'sel' => array( $W . ' .nitro-bar-fill' => 'background:{{VALUE}}' ) ) ),
			array( 'track', 'color', 'Track Color', null, array( 'sel' => array( $W . ' .nitro-bar' => 'background:{{VALUE}}' ) ) ),
			array( 'height', 'slider', 'Height', 10, array( 'min' => 4, 'max' => 40, 'unit' => 'px', 'sel' => array( $W . ' .nitro-bar' => 'height:{{VALUE}}' ) ) ),
		),
		'tpl' => '<div class="nitro-progress"><div class="nitro-progress-head"><span>{title}</span><span class="nitro-pct">{percent:int}%</span></div><div class="nitro-bar" role="progressbar" aria-valuenow="{percent:int}" aria-valuemin="0" aria-valuemax="100"><div class="nitro-bar-fill" data-w="{percent:int}"></div></div></div>',
	),
	array(
		'id' => 'counter', 'title' => 'Counter', 'icon' => 'trending-up', 'cat' => 'layout', 'kw' => 'number stats animated', 'js' => 'ui:counter', 'jscfg' => array( 'to', 'duration' ),
		'fields' => array(
			array( 'start', 'number', 'Starting', 0 ), array( 'to', 'number', 'Ending', 1500 ), array( 'prefix', 'text', 'Prefix', '' ), array( 'suffix', 'text', 'Suffix', '+' ),
			array( 'duration', 'number', 'Duration (ms)', 2000 ), array( 'title', 'text', 'Title', 'Happy Clients' ),
			array( 'num_color', 'color', 'Number Color', null, array( 'sel' => array( $W . ' .nitro-count-num' => 'color:{{VALUE}}' ) ) ),
			array( 'num_typo', 'typo', 'Number Typography', null, array( 'sel' => array( $W . ' .nitro-count-num' => '' ) ) ),
		),
		'tpl' => '<div class="nitro-count"><div class="nitro-count-num">{prefix}<span class="nitro-count-val">{start:int}</span>{suffix}</div><div class="nitro-count-title">{title}</div></div>',
	),
	array(
		'id' => 'pie-chart', 'title' => 'Pie / Circle Counter', 'icon' => 'clock', 'cat' => 'layout', 'js' => 'ui:pie', 'jscfg' => array( 'percent' ),
		'fields' => array(
			array( 'percent', 'slider', 'Percentage', 75, array( 'min' => 0, 'max' => 100, 'unit' => '%' ) ), array( 'title', 'text', 'Title', 'Satisfaction' ),
			array( 'stroke', 'color', 'Stroke', null, array( 'sel' => array( $W . ' .nitro-pie-fg' => 'stroke:{{VALUE}}' ) ) ),
			array( 'size', 'slider', 'Size', 160, array( 'min' => 80, 'max' => 320, 'unit' => 'px', 'sel' => array( $W . ' .nitro-pie' => 'width:{{VALUE}};height:{{VALUE}}' ) ) ),
		),
		'tpl' => '<div class="nitro-piew"><div class="nitro-pie"><svg viewBox="0 0 100 100" aria-hidden="true"><circle class="nitro-pie-bg" cx="50" cy="50" r="44"/><circle class="nitro-pie-fg" cx="50" cy="50" r="44" pathLength="100" stroke-dasharray="0 100" transform="rotate(-90 50 50)"/></svg><span class="nitro-pie-num">{percent:int}%</span></div><p>{title}</p></div>',
	),
	array(
		'id' => 'countdown', 'title' => 'Countdown Timer', 'icon' => 'clock', 'cat' => 'layout', 'js' => 'ui:countdown', 'jscfg' => array( 'date', 'expired' ),
		'fields' => array( array( 'date', 'text', 'Due date (YYYY-MM-DD HH:MM, site time)', gmdate( 'Y-m-d H:i', time() + 14 * DAY_IN_SECONDS ) ), array( 'expired', 'text', 'Message when expired', 'Offer ended' ),
			array( 'box_bg', 'color', 'Box Background', null, array( 'sel' => array( $W . ' .nitro-cd-box' => 'background:{{VALUE}}' ) ) ), array( 'num_color', 'color', 'Number Color', null, array( 'sel' => array( $W . ' .nitro-cd-box b' => 'color:{{VALUE}}' ) ) ) ),
		'tpl' => '<div class="nitro-cd" data-due="{date:attr}"><div class="nitro-cd-box"><b data-u="d">00</b><small>Days</small></div><div class="nitro-cd-box"><b data-u="h">00</b><small>Hours</small></div><div class="nitro-cd-box"><b data-u="m">00</b><small>Minutes</small></div><div class="nitro-cd-box"><b data-u="s">00</b><small>Seconds</small></div></div>',
	),
	array(
		'id' => 'price-table', 'title' => 'Price Table', 'icon' => 'tag', 'cat' => 'layout', 'kw' => 'pricing plan',
		'fields' => array(
			array( 'heading', 'text', 'Plan', 'Pro' ), array( 'sub', 'text', 'Subtitle', 'For growing teams' ), array( 'currency', 'text', 'Currency', '$' ), array( 'price', 'text', 'Price', '49' ), array( 'period', 'text', 'Period', '/ month' ),
			array( 'features', 'repeater', 'Features', array( array( 'text' => '10 projects', 'on' => true ), array( 'text' => 'Priority support', 'on' => true ), array( 'text' => 'Custom domain', 'on' => false ) ), array( 'title' => 'text', 'fields' => array( array( 'text', 'text', 'Text', 'Feature' ), array( 'on', 'switch', 'Included', true ) ) ) ),
			array( 'button', 'text', 'Button Text', 'Get Started' ), array( 'link', 'url', 'Button Link' ), array( 'ribbon', 'text', 'Ribbon (optional)', 'Popular' ), array( 'featured', 'switch', 'Featured', false ),
			array( 'price_color', 'color', 'Price Color', null, array( 'sel' => array( $W . ' .nitro-price' => 'color:{{VALUE}}' ) ) ),
		),
		'tpl' => '<div class="nitro-pt{?featured} is-featured{/?featured}">{?ribbon}<span class="nitro-ribbon">{ribbon}</span>{/?ribbon}<h3>{heading}</h3><p class="nitro-pt-sub">{sub}</p><div class="nitro-price"><sup>{currency}</sup>{price}<small>{period}</small></div><ul class="nitro-pt-list">{#features}<li class="{?on}on{/?on}{?!on}off{/?!on}">{text}</li>{/features}</ul><a class="nitro-btn nitro-btn-solid nitro-btn-full"{link:href}>{button}</a></div>',
	),
	array(
		'id' => 'price-list', 'title' => 'Price List', 'icon' => 'menu', 'cat' => 'layout', 'kw' => 'menu restaurant',
		'fields' => array( array( 'items', 'repeater', 'Items', array( array( 'title' => 'Espresso', 'price' => '$3', 'desc' => 'Rich and bold.' ), array( 'title' => 'Cappuccino', 'price' => '$4', 'desc' => 'Silky foam.' ) ), array( 'title' => 'title', 'fields' => array( array( 'title', 'text', 'Name', 'Item' ), array( 'price', 'text', 'Price', '$0' ), array( 'desc', 'textarea', 'Description', '' ), array( 'image', 'media', 'Image' ) ) ) ) ),
		'tpl' => '<ul class="nitro-pricelist">{#items}<li>{?image}{image:img}{/?image}<div><div class="nitro-pl-row"><span class="nitro-pl-t">{title}</span><span class="nitro-pl-dots"></span><span class="nitro-pl-p">{price}</span></div><p>{desc}</p></div></li>{/items}</ul>',
	),
	array(
		'id' => 'content-toggle', 'title' => 'Content Toggle', 'icon' => 'layers', 'cat' => 'layout', 'js' => 'ui:switch', 'kw' => 'monthly yearly switch',
		'fields' => array( array( 'a_label', 'text', 'Label A', 'Monthly' ), array( 'a_content', 'textarea', 'Content A', 'Content for option A.' ), array( 'b_label', 'text', 'Label B', 'Yearly' ), array( 'b_content', 'textarea', 'Content B', 'Content for option B.' ) ),
		'tpl' => '<div class="nitro-switch"><div class="nitro-switch-ctl"><span>{a_label}</span><button type="button" role="switch" aria-checked="false" aria-label="Toggle"><i></i></button><span>{b_label}</span></div><div class="nitro-switch-a">{a_content:br}</div><div class="nitro-switch-b" hidden>{b_content:br}</div></div>',
	),
	array(
		'id' => 'modal-popup', 'title' => 'Modal Popup', 'icon' => 'layers', 'cat' => 'layout', 'js' => 'ui:modal', 'jscfg' => array( 'trigger', 'delay', 'once' ), 'kw' => 'lightbox exit intent',
		'fields' => array(
			array( 'trigger', 'select', 'Trigger', 'click', array( 'o' => array( 'click' => 'Button click', 'load' => 'Page load (delay)', 'exit' => 'Exit intent' ) ) ), array( 'delay', 'number', 'Delay (s)', 3 ), array( 'once', 'switch', 'Show once per visitor', true ),
			array( 'button', 'text', 'Button Text', 'Open Modal' ), array( 'title', 'text', 'Title', 'Join our newsletter' ), array( 'content', 'wysiwyg', 'Content', '<p>Modal content goes here.</p>' ), array( 'template', 'select', 'Or use saved template', '', array( 'dyn' => 'templates' ) ),
		),
		'cb' => 'modal',
	),
	array(
		'id' => 'off-canvas', 'title' => 'Off-Canvas', 'icon' => 'menu', 'cat' => 'layout', 'js' => 'ui:modal', 'jscfg' => array( 'trigger' ),
		'alias' => array( 'offcanvas-content' => 'Offcanvas Content' ),
		'fields' => array( array( 'button', 'text', 'Button Text', 'Open Panel' ), array( 'side', 'choose', 'Side', 'right', array( 'o' => array( 'left' => 'Left', 'right' => 'Right' ) ) ), array( 'title', 'text', 'Title', 'Menu' ), array( 'content', 'wysiwyg', 'Content', '<p>Panel content.</p>' ), array( 'template', 'select', 'Or saved template', '', array( 'dyn' => 'templates' ) ) ),
		'cb' => 'offcanvas',
	),
	array(
		'id' => 'timeline', 'title' => 'Timeline', 'icon' => 'clock', 'cat' => 'layout', 'js' => 'fx:reveal-items',
		'fields' => array( array( 'items', 'repeater', 'Milestones', array( array( 'date' => '2022', 'title' => 'Founded', 'text' => 'We started.' ), array( 'date' => '2024', 'title' => 'Growth', 'text' => 'We scaled.' ) ), array( 'title' => 'title', 'fields' => array( array( 'date', 'text', 'Date', '2024' ), array( 'title', 'text', 'Title', 'Milestone' ), array( 'text', 'textarea', 'Text', '' ) ) ) ), array( 'layout', 'choose', 'Layout', 'vertical', array( 'o' => array( 'vertical' => 'Vertical', 'horizontal' => 'Horizontal' ) ) ), $accent ),
		'tpl' => '<div class="nitro-timeline nitro-tl-{layout:attr}">{#items}<div class="nitro-tl-item"><span class="nitro-tl-dot"></span><time>{date}</time><h4>{title}</h4><p>{text}</p></div>{/items}</div>',
	),
	array(
		'id' => 'table', 'title' => 'Table', 'icon' => 'grid', 'cat' => 'layout', 'js' => 'ui:table', 'kw' => 'sortable data',
		'fields' => array( array( 'csv', 'textarea', 'Rows (one per line, columns separated by |)', "Name | Role | Country\nAda | Engineer | UK\nLinus | Maintainer | FI" ), array( 'sortable', 'switch', 'Sortable', true ) ),
		'cb' => 'table',
	),
	array(
		'id' => 'business-hours', 'title' => 'Business Hours', 'icon' => 'clock', 'cat' => 'layout',
		'fields' => array( array( 'items', 'repeater', 'Days', array( array( 'day' => 'Monday – Friday', 'hours' => '9:00 – 18:00' ), array( 'day' => 'Saturday', 'hours' => '10:00 – 14:00' ), array( 'day' => 'Sunday', 'hours' => 'Closed' ) ), array( 'title' => 'day', 'fields' => array( array( 'day', 'text', 'Day', 'Monday' ), array( 'hours', 'text', 'Hours', '9:00 – 17:00' ) ) ) ) ),
		'tpl' => '<ul class="nitro-hours">{#items}<li><span>{day}</span><span class="nitro-hours-dots"></span><b>{hours}</b></li>{/items}</ul>',
	),
	array(
		'id' => 'scroll-nav', 'title' => 'Scroll Navigation (dots)', 'icon' => 'arrow-down', 'cat' => 'layout', 'js' => 'ui:scrollnav', 'jscfg' => array( 'offset' ), 'kw' => 'dots scrollspy',
		'alias' => array( 'onepage-nav' => 'Onepage Navigation' ),
		'fields' => array( array( 'items', 'repeater', 'Sections', array( array( 'label' => 'Home', 'target' => 'home' ), array( 'label' => 'About', 'target' => 'about' ) ), array( 'title' => 'label', 'fields' => array( array( 'label', 'text', 'Label', 'Section' ), array( 'target', 'text', 'Target ID (no #)', '' ) ) ) ), array( 'style', 'choose', 'Style', 'dots', array( 'o' => array( 'dots' => 'Dots (fixed right)', 'bar' => 'Top bar' ) ) ), array( 'offset', 'number', 'Offset (px)', 0 ) ),
		'tpl' => '<nav class="nitro-scrollnav nitro-sn-{style:attr}" aria-label="Page sections"><ul>{#items}<li><a href="#{target:attr}" data-t="{target:attr}"><span>{label}</span></a></li>{/items}</ul></nav>',
	),
	array(
		'id' => 'dropbar', 'title' => 'Dropbar', 'icon' => 'arrow-down', 'cat' => 'layout',
		'fields' => array( array( 'label', 'text', 'Label', 'More info' ), array( 'content', 'wysiwyg', 'Content', '<p>Additional details.</p>' ) ),
		'tpl' => '<details class="nitro-dropbar"><summary>{label}</summary><div>{content:raw}</div></details>',
	),
	array(
		'id' => 'flip-box', 'title' => 'Flip Box', 'icon' => 'layers', 'cat' => 'layout', 'js' => 'ui:flip', 'kw' => '3d card',
		'fields' => array(
			array( 'front_icon', 'icon', 'Front Icon', 'star' ), array( 'front_title', 'text', 'Front Title', 'Front' ), array( 'front_text', 'textarea', 'Front Text', 'Hover me' ),
			array( 'back_title', 'text', 'Back Title', 'Back' ), array( 'back_text', 'textarea', 'Back Text', 'More details here.' ), array( 'link', 'url', 'Back Link' ), array( 'button', 'text', 'Back Button', 'Learn more' ),
			array( 'dir', 'select', 'Flip Direction', 'y', array( 'o' => array( 'y' => 'Horizontal', 'x' => 'Vertical' ) ) ), array( 'height', 'slider', 'Height', 280, array( 'min' => 160, 'max' => 600, 'unit' => 'px', 'sel' => array( $W . ' .nitro-flip' => 'height:{{VALUE}}' ) ) ),
			array( 'front_bg', 'color', 'Front Background', null, array( 'sel' => array( $W . ' .nitro-flip-f' => 'background:{{VALUE}}' ) ) ), array( 'back_bg', 'color', 'Back Background', null, array( 'sel' => array( $W . ' .nitro-flip-b' => 'background:{{VALUE}}' ) ) ),
		),
		'tpl' => '<div class="nitro-flip nitro-flip-{dir:attr}" tabindex="0"><div class="nitro-flip-in"><div class="nitro-flip-f">{front_icon:icon}<h3>{front_title}</h3><p>{front_text}</p></div><div class="nitro-flip-b"><h3>{back_title}</h3><p>{back_text}</p>{?link}<a class="nitro-btn nitro-btn-outline"{link:href}>{button}</a>{/?link}</div></div></div>',
	),
	array(
		'id' => 'progress-tracker', 'title' => 'Progress Tracker', 'icon' => 'check', 'cat' => 'layout', 'kw' => 'steps wizard',
		'fields' => array( array( 'items', 'repeater', 'Steps', array( array( 'title' => 'Order placed' ), array( 'title' => 'Processing' ), array( 'title' => 'Shipped' ), array( 'title' => 'Delivered' ) ), array( 'title' => 'title', 'fields' => array( array( 'title', 'text', 'Title', 'Step' ) ) ) ), array( 'current', 'number', 'Current step (1-based)', 2 ), $accent ),
		'cb' => 'tracker',
	),
	array(
		'id' => 'menu-anchor', 'title' => 'Menu Anchor', 'icon' => 'link', 'cat' => 'layout', 'kw' => 'anchor jump section lenis',
		'fields' => array( array( 'anchor', 'text', 'Anchor ID (no #)', 'section-1' ), array( 'offset', 'number', 'Offset (px)', 0, array( 'sel' => array( $W . ' .nitro-anchor' => 'scroll-margin-top:{{VALUE}}px;top:-{{VALUE}}px' ), 'tab' => 'content', 'unit' => '' ) ) ),
		'tpl' => '<span class="nitro-anchor" id="{anchor:attr}" data-nitro-anchor></span>',
	),
	array(
		'id' => 'sitemap', 'title' => 'Sitemap', 'icon' => 'globe', 'cat' => 'layout',
		'fields' => array( array( 'posts', 'switch', 'Include recent posts', true ) ),
		'cb' => 'sitemap',
	),
);
