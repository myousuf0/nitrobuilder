<?php
/**
 * Basic widgets (declarative). Dedicated classes: Heading, Text Editor, Button, Image, Icon, Video, Divider, Spacer.
 *
 * @package Nitro
 */

defined( 'ABSPATH' ) || exit;

$W = '{{WRAPPER}}';

return array(
	array(
		'id'     => 'audio', 'title' => 'Audio', 'icon' => 'music', 'cat' => 'basic', 'kw' => 'mp3 wav player sound',
		'fields' => array(
			array( 'file', 'media', 'Audio File (MP3/WAV)', null, array( 'mt' => 'audio' ) ),
			array( 'url', 'text', 'or External URL', '' ),
			array( 'loop', 'switch', 'Loop', false ),
		),
		'tpl'    => '<audio class="nitro-audio" controls preload="none"{?loop} loop{/?loop} src="{file:imgurl}"></audio>',
	),
	array(
		'id'     => 'alert', 'title' => 'Alert / Message Box', 'icon' => 'bell', 'cat' => 'basic', 'kw' => 'notice message info warning',
		'alias'  => array( 'alert-box' => 'Alert Box' ),
		'js'     => 'ui:alert',
		'fields' => array(
			array( 'type', 'select', 'Type', 'info', array( 'o' => array( 'info' => 'Info', 'success' => 'Success', 'warning' => 'Warning', 'danger' => 'Danger' ) ) ),
			array( 'title', 'text', 'Title', 'Heads up!' ),
			array( 'text', 'textarea', 'Message', 'This is an alert message.' ),
			array( 'dismiss', 'switch', 'Dismissable', true ),
			array( 'bg', 'color', 'Background', null, array( 'sel' => array( $W . ' .nitro-alert' => 'background:{{VALUE}}' ) ) ),
			array( 'color', 'color', 'Accent', null, array( 'sel' => array( $W . ' .nitro-alert' => 'border-left-color:{{VALUE}}' ) ) ),
		),
		'tpl'    => '<div class="nitro-alert nitro-alert-{type:attr}" role="alert"><div><strong>{title}</strong><p>{text}</p></div>{?dismiss}<button type="button" class="nitro-alert-x" aria-label="Dismiss">&times;</button>{/?dismiss}</div>',
	),
	array(
		'id'     => 'raw-html', 'title' => 'Raw HTML', 'icon' => 'code', 'cat' => 'basic', 'kw' => 'embed snippet',
		'alias'  => array( 'custom-html' => 'Custom HTML' ),
		'fields' => array( array( 'html', 'code', 'HTML', '<div>Custom HTML</div>', array( 'trusted' => true ) ) ),
		'cb'     => 'raw_html',
	),
	array(
		'id'     => 'shortcode', 'title' => 'Shortcode', 'icon' => 'code', 'cat' => 'basic', 'kw' => 'wordpress shortcode',
		'fields' => array( array( 'code', 'text', 'Shortcode', '[your_shortcode]' ) ),
		'cb'     => 'shortcode',
	),
	array(
		'id'     => 'toc', 'title' => 'Table of Contents', 'icon' => 'menu', 'cat' => 'basic', 'kw' => 'headings index anchors',
		'js'     => 'ui:toc', 'jscfg' => array( 'levels', 'scope', 'offset' ),
		'fields' => array(
			array( 'title', 'text', 'Title', 'Table of Contents' ),
			array( 'levels', 'text', 'Heading levels', 'h2,h3' ),
			array( 'scope', 'text', 'Scan inside (CSS selector)', '.nitro-page' ),
			array( 'offset', 'number', 'Scroll offset (px)', 80 ),
			array( 'link_color', 'color', 'Link Color', null, array( 'sel' => array( $W . ' .nitro-toc a' => 'color:{{VALUE}}' ) ) ),
		),
		'tpl'    => '<nav class="nitro-toc" aria-label="{title:attr}"><p class="nitro-toc-title">{title}</p><ol class="nitro-toc-list"></ol></nav>',
	),
	array(
		'id'     => 'list', 'title' => 'List', 'icon' => 'menu', 'cat' => 'basic', 'kw' => 'bullets icons checklist',
		'fields' => array(
			array( 'items', 'repeater', 'Items', array( array( 'text' => 'List item one', 'icon' => 'check' ), array( 'text' => 'List item two', 'icon' => 'check' ), array( 'text' => 'List item three', 'icon' => 'check' ) ), array( 'title' => 'text', 'fields' => array( array( 'text', 'text', 'Text', 'List item' ), array( 'icon', 'icon', 'Icon', 'check' ), array( 'link', 'url', 'Link' ) ) ) ),
			array( 'icon_color', 'color', 'Icon Color', null, array( 'sel' => array( $W . ' .nitro-li-icon' => 'color:{{VALUE}}' ) ) ),
			array( 'gap', 'slider', 'Spacing', 10, array( 'min' => 0, 'max' => 40, 'unit' => 'px', 'sel' => array( $W . ' .nitro-list' => 'gap:{{VALUE}}' ), 'tab' => 'content' ) ),
		),
		'tpl'    => '<ul class="nitro-list">{#items}<li><span class="nitro-li-icon">{icon:icon}</span>{?link}<a{link:href}>{text}</a>{/?link}{?!link}<span>{text}</span>{/?!link}</li>{/items}</ul>',
	),
	array(
		'id'     => 'code', 'title' => 'Code (HTML/CSS/JS)', 'icon' => 'code', 'cat' => 'basic', 'kw' => 'snippet script style',
		'fields' => array(
			array( 'html', 'code', 'HTML', '', array( 'trusted' => true ) ),
			array( 'css', 'code', 'CSS', '' ),
			array( 'js', 'code', 'JavaScript (only runs if the page author has unfiltered_html)', '' ),
		),
		'cb'     => 'code',
	),
);
