<?php
/**
 * WordPress integration widgets. (Posts-based widgets live in class Posts; forms in Contact_Form.)
 *
 * @package Nitro
 */

defined( 'ABSPATH' ) || exit;

$W      = '{{WRAPPER}}';
$social = array( array( 'network', 'select', 'Network', 'facebook', array( 'o' => array( 'facebook' => 'Facebook', 'twitter' => 'X / Twitter', 'instagram' => 'Instagram', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube', 'github' => 'GitHub', 'whatsapp' => 'WhatsApp', 'pinterest' => 'Pinterest', 'mail' => 'Email' ) ) ), array( 'url', 'url', 'Link' ) );
$wpw    = function ( $id, $title, $icon, $class, $fields = array(), $args = array(), $kw = '' ) {
	return array( 'id' => $id, 'title' => $title, 'icon' => $icon, 'cat' => 'wordpress', 'kw' => $kw, 'fields' => $fields, 'wp' => array( $class, $args ) );
};
$cb     = function ( $id, $title, $icon, $cbname, $fields = array(), $kw = '', $extra = array() ) {
	return array_merge( array( 'id' => $id, 'title' => $title, 'icon' => $icon, 'cat' => 'wordpress', 'kw' => $kw, 'fields' => $fields, 'cb' => $cbname ), $extra );
};

return array(
	array(
		'id' => 'wp-widget', 'title' => 'WordPress Widget', 'icon' => 'layers', 'cat' => 'wordpress', 'kw' => 'widget sidebar',
		'fields' => array( array( 'widget_class', 'select', 'Widget', '', array( 'dyn' => 'wp_widgets' ) ) ),
		'wp' => array( 'WP_Widget_Class', array() ),
	),
	$cb( 'sidebar', 'Sidebar', 'menu', 'sidebar', array( array( 'sidebar', 'select', 'Sidebar', '', array( 'dyn' => 'sidebars' ) ) ) ),
	array(
		'id' => 'google-maps', 'title' => 'Google Maps', 'icon' => 'map-pin', 'cat' => 'wordpress', 'kw' => 'map address embed location',
		'fields' => array( array( 'address', 'text', 'Address or coordinates', 'London, UK' ), array( 'zoom', 'slider', 'Zoom', 14, array( 'min' => 1, 'max' => 20, 'unit' => '' ) ), array( 'height', 'slider', 'Height', 380, array( 'min' => 120, 'max' => 900, 'unit' => 'px' ) ) ),
		'cb' => 'maps',
	),
	array(
		'id' => 'team-members', 'title' => 'Team Members', 'icon' => 'users', 'cat' => 'wordpress', 'kw' => 'staff people bio', 'js' => 'media:posts', 'jscfg' => array( 'layout' ),
		'fields' => array(
			array( 'items', 'repeater', 'Members', array( array( 'name' => 'Jane Doe', 'role' => 'CEO', 'bio' => 'Short bio goes here.' ), array( 'name' => 'John Smith', 'role' => 'CTO', 'bio' => 'Short bio goes here.' ), array( 'name' => 'Amy Lee', 'role' => 'Designer', 'bio' => 'Short bio goes here.' ) ), array( 'title' => 'name', 'fields' => array( array( 'photo', 'media', 'Photo' ), array( 'name', 'text', 'Name', 'Name' ), array( 'role', 'text', 'Role', 'Role' ), array( 'bio', 'textarea', 'Bio', '' ), array( 'twitter', 'url', 'X / Twitter' ), array( 'linkedin', 'url', 'LinkedIn' ), array( 'mail', 'url', 'Email link (mailto:)' ) ) ) ),
			array( 'layout', 'hidden', 'Layout', 'grid' ),
			array( 'cols', 'slider', 'Columns', 3, array( 'min' => 1, 'max' => 5, 'unit' => '', 'r' => true, 'sel' => array( $W . ' .nitro-team' => '--cols:{{VALUE}}' ), 'tab' => 'content' ) ),
		),
		'tpl' => '<div class="nitro-team">{#items}<article class="nitro-member">{?photo}<div class="nitro-member-img">{photo:img}</div>{/?photo}<h3>{name}</h3><p class="nitro-member-role">{role}</p><p>{bio}</p><div class="nitro-social">{?twitter}<a{twitter:href} aria-label="X">{@ico:twitter}</a>{/?twitter}{?linkedin}<a{linkedin:href} aria-label="LinkedIn">&#8599;</a>{/?linkedin}</div></article>{/items}</div>',
	),
	array(
		'id' => 'testimonials', 'title' => 'Testimonials', 'icon' => 'quote', 'cat' => 'wordpress', 'kw' => 'reviews feedback clients slider', 'js' => 'media:carousel', 'jscfg' => array( 'autoplay', 'delay', 'dots', 'arrows' ),
		'fields' => array(
			array( 'items', 'repeater', 'Testimonials', array( array( 'quote' => 'Absolutely love it — we launched in a day.', 'name' => 'Sam Rivera', 'role' => 'Founder, Acme', 'rating' => 5 ), array( 'quote' => 'The best builder we have used.', 'name' => 'Priya Nair', 'role' => 'Marketing Lead', 'rating' => 5 ) ), array( 'title' => 'name', 'fields' => array( array( 'quote', 'textarea', 'Quote', '' ), array( 'name', 'text', 'Name', 'Name' ), array( 'role', 'text', 'Role', '' ), array( 'photo', 'media', 'Photo' ), array( 'rating', 'number', 'Rating (0-5)', 5 ) ) ) ),
			array( 'slides', 'slider', 'Slides to show', 1, array( 'min' => 1, 'max' => 4, 'unit' => '', 'r' => true, 'sel' => array( $W . ' .nitro-carousel-track' => '--slides:{{VALUE}}' ), 'tab' => 'content' ) ),
			array( 'arrows', 'switch', 'Arrows', true ), array( 'dots', 'switch', 'Dots', true ), array( 'autoplay', 'switch', 'Autoplay', true ), array( 'delay', 'number', 'Delay (ms)', 5000 ),
		),
		'cb' => 'testimonials',
	),
	array(
		'id' => 'search', 'title' => 'Search', 'icon' => 'search', 'cat' => 'wordpress',
		'fields' => array( array( 'placeholder', 'text', 'Placeholder', 'Search…' ) ), 'cb' => 'search',
	),
	array(
		'id' => 'nav-menu', 'title' => 'Navigation Menu', 'icon' => 'menu', 'cat' => 'wordpress',
		'fields' => array( array( 'menu', 'select', 'Menu', '', array( 'dyn' => 'menus' ) ), array( 'layout', 'choose', 'Layout', 'horizontal', array( 'o' => array( 'horizontal' => 'Horizontal', 'vertical' => 'Vertical' ) ) ), array( 'link_color', 'color', 'Link Color', null, array( 'sel' => array( $W . ' .nitro-nav a' => 'color:{{VALUE}}' ) ) ) ),
		'cb' => 'nav_menu',
	),
	array(
		'id' => 'mega-menu', 'title' => 'Mega / Mobile Off-canvas Menu', 'icon' => 'menu', 'cat' => 'thirdparty', 'js' => 'ui:modal', 'jscfg' => array( 'trigger' ),
		'fields' => array( array( 'menu', 'select', 'Menu', '', array( 'dyn' => 'menus' ) ), array( 'layout', 'hidden', 'Layout', 'vertical' ), array( 'trigger', 'hidden', 'Trigger', 'click' ) ),
		'cb' => 'mega_menu',
	),
	array(
		'id' => 'login-form', 'title' => 'Login Form', 'icon' => 'lock', 'cat' => 'wordpress',
		'fields' => array( array( 'redirect', 'text', 'Redirect URL after login', '' ) ), 'cb' => 'login',
	),
	array(
		'id' => 'registration-form', 'title' => 'User Registration Form', 'icon' => 'user', 'cat' => 'wordpress',
		'fields' => array( array( 'button', 'text', 'Button Text', 'Register' ) ), 'cb' => 'register',
	),
	array(
		'id' => 'social-share', 'title' => 'Social Share', 'icon' => 'share', 'cat' => 'wordpress',
		'fields' => array( array( 'networks', 'text', 'Networks (comma separated)', 'facebook,twitter,linkedin,whatsapp,mail' ), array( 'color', 'color', 'Icon Color', null, array( 'sel' => array( $W . ' .nitro-social a' => 'color:{{VALUE}}' ) ) ) ),
		'cb' => 'social_share',
	),
	array(
		'id' => 'social-icons', 'title' => 'Social Networks / Icons', 'icon' => 'heart', 'cat' => 'wordpress',
		'fields' => array(
			array( 'items', 'repeater', 'Networks', array( array( 'network' => 'facebook', 'url' => array( 'url' => '#' ) ), array( 'network' => 'instagram', 'url' => array( 'url' => '#' ) ), array( 'network' => 'linkedin', 'url' => array( 'url' => '#' ) ) ), array( 'title' => 'network', 'fields' => $social ) ),
			array( 'size', 'slider', 'Icon Size', 20, array( 'min' => 12, 'max' => 64, 'unit' => 'px', 'sel' => array( $W . ' .nitro-social svg' => 'width:{{VALUE}};height:{{VALUE}}' ) ) ),
			array( 'color', 'color', 'Color', null, array( 'sel' => array( $W . ' .nitro-social a' => 'color:{{VALUE}}' ) ) ),
		),
		'tpl' => '<ul class="nitro-social">{#items}<li><a{url:href} aria-label="{network:attr}">{network:icon}</a></li>{/items}</ul>',
	),
	$cb( 'breadcrumb', 'Breadcrumb', 'arrow-right', 'breadcrumb', array( array( 'separator', 'text', 'Separator', '›' ) ), 'trail yoast rank math' ),
	$cb( 'rss', 'RSS', 'link', 'rss', array( array( 'url', 'text', 'Feed URL', '' ), array( 'count', 'number', 'Items', 5 ) ), 'atom feed' ),
	$wpw( 'recent-comments', 'Recent Comments', 'message', 'WP_Widget_Recent_Comments', array( array( 'n', 'number', 'Number', 5 ) ), array( 'number' => '{n:int}' ) ),
	$cb( 'tag-cloud', 'Tag Cloud', 'tag', 'tag_cloud', array( array( 'count', 'number', 'Tags', 30 ) ) ),
	$cb( 'categories-list', 'Categories List', 'menu', 'categories', array( array( 'dropdown', 'switch', 'Dropdown', false ), array( 'count', 'switch', 'Show counts', true ) ) ),
	$cb( 'archives', 'Archives', 'calendar', 'archives', array( array( 'limit', 'number', 'Months', 12 ) ) ),
	$cb( 'pages-list', 'Pages List', 'menu', 'pages', array( array( 'depth', 'number', 'Depth (0 = all)', 0 ) ), 'sitemap', array( 'alias' => array( 'page-list' => 'Page List' ) ) ),
	$cb( 'calendar', 'Calendar', 'calendar', 'calendar' ),
	$cb( 'author-box', 'Author Box', 'user', 'author_box', array( array( 'link', 'switch', 'Link to archive', true ) ) ),
	$cb( 'post-info', 'Post Info', 'clock', 'post_info', array( array( 'items', 'text', 'Items (date,author,comments,category)', 'date,author,comments' ) ) ),
	$cb( 'post-excerpt', 'Post Excerpt', 'quote', 'post_excerpt', array( array( 'words', 'number', 'Words', 40 ) ) ),
	$cb( 'post-navigation', 'Post Navigation', 'arrow-right', 'post_nav' ),
	$cb( 'archive-title', 'Archive Title', 'menu', 'archive_title', array( array( 'tag', 'select', 'Tag', 'h1', array( 'o' => array( 'h1' => 'H1', 'h2' => 'H2', 'h3' => 'H3', 'div' => 'div' ) ) ) ) ),
);
