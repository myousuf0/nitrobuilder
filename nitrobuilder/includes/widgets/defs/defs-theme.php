<?php
/**
 * Theme-building widgets (header / footer / site chrome). Category: Theme.
 *
 * @package Nitro
 */

defined( 'ABSPATH' ) || exit;

$W = '{{WRAPPER}}';
$t = function ( $id, $title, $icon, $cb, $fields = array(), $kw = '', $extra = array() ) {
	return array_merge( array( 'id' => $id, 'title' => $title, 'icon' => $icon, 'cat' => 'wordpress', 'kw' => 'header footer theme ' . $kw, 'fields' => $fields, 'cb' => $cb ), $extra );
};

return array(
	$t( 'site-logo', 'Site Logo', 'home', 'site_logo', array(
		array( 'logo', 'media', 'Logo (empty = Customizer logo or site title)', null, array( 'mt' => 'image' ) ),
		array( 'width', 'slider', 'Logo width', 140, array( 'min' => 40, 'max' => 400, 'unit' => 'px', 'r' => true, 'sel' => array( $W . ' .nitro-logo img' => 'width:{{VALUE}}' ), 'tab' => 'content' ) ),
		array( 'link', 'switch', 'Link to home page', true ),
		array( 'tagline', 'switch', 'Show tagline under text logo', false ),
	), 'logo brand' ),
	$t( 'site-title', 'Site Title', 'type', 'site_title', array(
		array( 'tag', 'select', 'HTML tag', 'p', array( 'o' => array( 'h1' => 'H1', 'h2' => 'H2', 'p' => 'p', 'div' => 'div' ) ) ),
		array( 'link', 'switch', 'Link to home page', true ),
		array( 'tagline', 'switch', 'Show tagline', false ),
	), 'name' ),
	$t( 'header-menu', 'Menu (responsive header)', 'menu', 'header_menu', array(
		array( 'menu', 'select', 'Menu', '', array( 'dyn' => 'menus' ) ),
		array( 'layout', 'choose', 'Desktop layout', 'horizontal', array( 'o' => array( 'horizontal' => 'Horizontal', 'vertical' => 'Vertical' ) ) ),
		array( 'bp', 'select', 'Switch to hamburger on', 'tablet', array( 'o' => array( 'tablet' => 'Tablet & mobile', 'mobile' => 'Mobile only', 'never' => 'Never' ) ) ),
		array( 'side', 'choose', 'Drawer side', 'left', array( 'o' => array( 'left' => 'Left', 'right' => 'Right' ) ) ),
		array( 'hover', 'select', 'Hover style', 'underline', array( 'o' => array( 'underline' => 'Underline', 'pill' => 'Pill', 'none' => 'Color only' ) ) ),
		array( 'gap', 'slider', 'Item spacing', 28, array( 'min' => 0, 'max' => 80, 'unit' => 'px', 'r' => true, 'sel' => array( $W . ' .nitro-hm-desk .nitro-hm-list' => 'gap:{{VALUE}}' ), 'tab' => 'style', 'sec' => 'Menu' ) ),
		array( 'link_color', 'color', 'Link color', '', array( 'sel' => array( $W . ' .nitro-hm-list a' => 'color:{{VALUE}}' ), 'tab' => 'style', 'sec' => 'Menu' ) ),
		array( 'hover_color', 'color', 'Hover / active color', '', array( 'sel' => array( $W . ' .nitro-hm-list a:hover,' . $W . ' .nitro-hm-list .current-menu-item>a' => 'color:{{VALUE}}' ), 'tab' => 'style', 'sec' => 'Menu' ) ),
		array( 'typo', 'typo', 'Typography', array(), array( 'sel' => array( $W . ' .nitro-hm-list a' => '' ), 'tab' => 'style', 'sec' => 'Menu' ) ),
		array( 'sub_bg', 'color', 'Submenu / drawer background', '', array( 'sel' => array( $W . ' .nitro-hm-list .sub-menu,' . $W . ' .nitro-hm-drawer' => 'background:{{VALUE}}' ), 'tab' => 'style', 'sec' => 'Dropdown & drawer' ) ),
		array( 'burger_color', 'color', 'Hamburger color', '', array( 'sel' => array( $W . ' .nitro-hm-burger' => 'color:{{VALUE}}' ), 'tab' => 'style', 'sec' => 'Dropdown & drawer' ) ),
	), 'navigation nav burger mobile', array( 'js' => 'ui:hmenu', 'alias' => array( 'footer-menu' => 'Footer Menu' ) ) ),
	$t( 'header-search', 'Search Icon (popup)', 'search', 'header_search', array(
		array( 'placeholder', 'text', 'Placeholder', 'Search…' ),
	), 'search icon popup', array( 'js' => 'ui:modal' ) ),
	$t( 'account-icon', 'Account / Login Icon', 'user', 'account_icon', array(
		array( 'icon', 'icon', 'Icon', 'user' ),
		array( 'label', 'text', 'Label (optional)', '' ),
	), 'user login my account' ),
	$t( 'language-switcher', 'Language Switcher', 'globe', 'language_switcher', array(
		array( 'style', 'select', 'Style', 'list', array( 'o' => array( 'list' => 'List', 'dropdown' => 'Dropdown' ) ) ),
		array( 'flags', 'switch', 'Show flags (Polylang)', false ),
	), 'wpml polylang translate language' ),
	$t( 'copyright', 'Copyright', 'shield', 'copyright', array(
		array( 'text', 'textarea', 'Text ({year} {site})', '© {year} {site}. All rights reserved.' ),
	), 'footer legal year' ),
	$t( 'back-to-top', 'Back to Top', 'arrow-up', 'back_to_top', array(
		array( 'offset', 'number', 'Show after scrolling (px)', 400 ),
		array( 'pos', 'choose', 'Position', 'right', array( 'o' => array( 'left' => 'Left', 'right' => 'Right' ) ) ),
	), 'scroll top', array( 'js' => 'ui:backtotop' ) ),
);
