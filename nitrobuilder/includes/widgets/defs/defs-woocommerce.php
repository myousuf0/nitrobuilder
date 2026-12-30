<?php
/**
 * WooCommerce widgets (only registered as available when WooCommerce is active).
 *
 * @package Nitro
 */

defined( 'ABSPATH' ) || exit;

$W   = '{{WRAPPER}}';
$pid = array( 'product_id', 'number', 'Product ID (empty = current product)', '' );
$out = array();

$base = function ( $id, $title, $icon, $fields, $extra = array() ) {
	return array_merge( array( 'id' => $id, 'title' => $title, 'icon' => $icon, 'cat' => 'woocommerce', 'req' => array( 'woocommerce' ), 'fields' => $fields ), $extra );
};

// Shortcode based listings.
$cols = array( 'columns', 'number', 'Columns', 4 );
$out[] = $base( 'product-grid', 'Product Grid', 'cart', array( array( 'limit', 'number', 'Products', 8 ), $cols, array( 'category', 'text', 'Category slugs', '' ), array( 'orderby', 'select', 'Order by', 'date', array( 'o' => array( 'date' => 'Date', 'price' => 'Price', 'popularity' => 'Popularity', 'rating' => 'Rating', 'rand' => 'Random' ) ) ), array( 'on_sale', 'switch', 'On sale only', false ) ), array( 'sc' => '[products limit="{limit:int}" columns="{columns:int}" category="{category:attr}" orderby="{orderby:attr}"{?on_sale} on_sale="true"{/?on_sale}]', 'kw' => 'shop products filter' ) );
$out[] = $base( 'product-carousel', 'Product Carousel', 'cart', array( array( 'limit', 'number', 'Products', 8 ), array( 'category', 'text', 'Category slugs', '' ), array( 'slides', 'slider', 'Slides to show', 4, array( 'min' => 1, 'max' => 6, 'unit' => '', 'r' => true, 'sel' => array( $W . ' ul.products' => '--slides:{{VALUE}}' ), 'tab' => 'content' ) ), array( 'arrows', 'switch', 'Arrows', true ), array( 'dots', 'switch', 'Dots', false ), array( 'autoplay', 'switch', 'Autoplay', false ), array( 'delay', 'number', 'Delay (ms)', 4000 ) ), array( 'cb' => 'woo_carousel', 'js' => 'media:carousel', 'jscfg' => array( 'arrows', 'dots', 'autoplay', 'delay' ), 'alias' => array( 'products-carousel' => 'Products Carousel' ) ) );
$out[] = $base( 'add-to-cart', 'Add to Cart Button', 'cart', array( array( 'sku_id', 'number', 'Product ID', '' ), array( 'show_price', 'switch', 'Show price', false ) ), array( 'sc' => '[add_to_cart id="{sku_id:int}" show_price="{show_price}" style=""]' ) );
$out[] = $base( 'product-categories', 'Product Categories', 'layers', array( array( 'number', 'number', 'Categories', 8 ), $cols, array( 'hide_empty', 'switch', 'Hide empty', true ) ), array( 'sc' => '[product_categories number="{number:int}" columns="{columns:int}" hide_empty="{hide_empty:int}"]' ) );
$out[] = $base( 'cart-page', 'Cart Products & Totals', 'cart', array(), array( 'sc' => '[woocommerce_cart]' ) );
$out[] = $base( 'checkout-page', 'Checkout (all modules)', 'cart', array(), array( 'sc' => '[woocommerce_checkout]' ) );
$out[] = $base( 'mini-cart', 'Mini Cart', 'cart', array( array( 'dropdown', 'switch', 'Dropdown contents', true ) ), array( 'cb' => 'woo_mini_cart', 'kw' => 'cart widget count' ) );

// Single-product template functions.
$single = array(
	'product-price'     => array( 'Product Price', 'tag', 'price' ),
	'product-title'     => array( 'Product Title', 'menu', 'title' ),
	'product-images'    => array( 'Product Images', 'image', 'images' ),
	'product-rating'    => array( 'Product Rating', 'star', 'rating' ),
	'product-stock'     => array( 'Product Stock', 'check', 'stock' ),
	'product-meta'      => array( 'Product Meta (SKU, categories)', 'tag', 'meta' ),
	'product-upsells'   => array( 'Product Upsells', 'trending-up', 'upsells' ),
	'product-short-description' => array( 'Product Short Description', 'quote', 'short_desc' ),
	'related-products'  => array( 'Related Products', 'layers', 'related' ),
	'product-tabs'      => array( 'Product Tabs', 'layers', 'tabs' ),
	'product-reviews'   => array( 'Product Reviews', 'message', 'reviews' ),
);
foreach ( $single as $id => $d ) {
	$out[] = $base( $id, $d[0], $d[1], array( $pid, array( 'fn', 'hidden', 'fn', $d[2] ) ), array( 'cb' => 'woo_fn' ) );
}
$out[] = $base( 'wc-gallery', 'WooCommerce Gallery', 'image', array( $pid, array( 'fn', 'hidden', 'fn', 'images' ) ), array( 'cb' => 'woo_fn' ) );

// Cart / checkout pieces.
$cart = array(
	'cross-sells'       => array( 'Cross Sells', 'trending-up', 'cross_sells' ),
	'cart-totals'       => array( 'Cart Totals', 'cart', 'totals' ),
	'woo-notice'        => array( 'Woo Notice', 'bell', 'notices' ),
	'woo-breadcrumbs'   => array( 'Woo Breadcrumbs', 'arrow-right', 'breadcrumb' ),
	'checkout-billing'  => array( 'Checkout Billing', 'user', 'billing' ),
	'checkout-shipping' => array( 'Checkout Shipping', 'map-pin', 'shipping' ),
	'checkout-payment'  => array( 'Checkout Payment', 'lock', 'payment' ),
);
foreach ( $cart as $id => $d ) {
	$out[] = $base( $id, $d[0], $d[1], array( array( 'fn', 'hidden', 'fn', $d[2] ) ), array( 'cb' => 'woo_cart_fn' ) );
}
$out[] = $base( 'woo-product-tabs', 'Woo Product Tabs', 'layers', array( $pid, array( 'fn', 'hidden', 'fn', 'tabs' ) ), array( 'cb' => 'woo_fn' ) );
$out[] = $base( 'woo-product-reviews', 'Woo Product Reviews', 'message', array( $pid, array( 'fn', 'hidden', 'fn', 'reviews' ) ), array( 'cb' => 'woo_fn' ) );

return $out;
