<?php
/**
 * Forms & marketing widgets. (Contact Form / Email Opt-in / Client Feedback = class Contact_Form.)
 *
 * @package Nitro
 */

defined( 'ABSPATH' ) || exit;

$W = '{{WRAPPER}}';

/**
 * Shared styling controls for third-party form plugins.
 */
$form_style = array(
	array( 'label_color', 'color', 'Label Color', null, array( 'sel' => array( $W . ' label' => 'color:{{VALUE}}' ) ) ),
	array( 'input_bg', 'color', 'Field Background', null, array( 'sel' => array( $W . ' input:not([type=submit]):not([type=checkbox]):not([type=radio]),' . $W . ' textarea,' . $W . ' select' => 'background:{{VALUE}}' ) ) ),
	array( 'input_color', 'color', 'Field Text Color', null, array( 'sel' => array( $W . ' input:not([type=submit]),' . $W . ' textarea,' . $W . ' select' => 'color:{{VALUE}}' ) ) ),
	array( 'input_border', 'color', 'Field Border Color', null, array( 'sel' => array( $W . ' input:not([type=submit]):not([type=checkbox]):not([type=radio]),' . $W . ' textarea,' . $W . ' select' => 'border:1px solid {{VALUE}}' ) ) ),
	array( 'input_radius', 'dims', 'Field Radius', null, array( 'sel' => array( $W . ' input:not([type=submit]):not([type=checkbox]),' . $W . ' textarea,' . $W . ' select' => 'border-radius:{{VALUE}}' ) ) ),
	array( 'input_pad', 'dims', 'Field Padding', null, array( 'sel' => array( $W . ' input:not([type=submit]):not([type=checkbox]),' . $W . ' textarea,' . $W . ' select' => 'padding:{{VALUE}}' ) ) ),
	array( 'btn_bg', 'color', 'Button Background', null, array( 'sel' => array( $W . ' input[type=submit],' . $W . ' button[type=submit],' . $W . ' .gform_button,' . $W . ' .wpforms-submit,' . $W . ' .frm_button_submit' => 'background:{{VALUE}};border-color:{{VALUE}}' ) ) ),
	array( 'btn_color', 'color', 'Button Text Color', null, array( 'sel' => array( $W . ' input[type=submit],' . $W . ' button[type=submit],' . $W . ' .gform_button,' . $W . ' .wpforms-submit,' . $W . ' .frm_button_submit' => 'color:{{VALUE}}' ) ) ),
	array( 'btn_radius', 'dims', 'Button Radius', null, array( 'sel' => array( $W . ' input[type=submit],' . $W . ' button[type=submit],' . $W . ' .gform_button,' . $W . ' .wpforms-submit,' . $W . ' .frm_button_submit' => 'border-radius:{{VALUE}}' ) ) ),
);

$styler = function ( $id, $title, $req, $sc, $dyn, $kw = '' ) use ( $form_style ) {
	return array(
		'id'     => $id, 'title' => $title, 'icon' => 'mail', 'cat' => 'forms', 'req' => array( $req ), 'kw' => 'form styler ' . $kw,
		'fields' => array( array( 'form_id', $dyn ? 'select' : 'text', 'Form', '', $dyn ? array( 'dyn' => $dyn ) : array() ) ),
		'style'  => $form_style,
		'sc'     => $sc,
		'wrapclass' => 'nitro-formstyle',
	);
};
$btn_fields = array( array( 'text', 'text', 'Text', 'Get Started' ), array( 'sub', 'text', 'Sub text', '' ), array( 'link', 'url', 'Link' ), array( 'icon', 'icon', 'Icon', 'arrow-right' ), array( 'color', 'color', 'Text Color', null, array( 'sel' => array( $W . ' .nitro-btn' => 'color:{{VALUE}}' ) ) ), array( 'bg', 'color', 'Background', null, array( 'sel' => array( $W . ' .nitro-btn' => 'background:{{VALUE}}' ) ) ) );

return array(
	array( 'id' => 'cta', 'title' => 'Call to Action', 'icon' => 'zap', 'cat' => 'forms', 'kw' => 'banner promo',
		'fields' => array( array( 'image', 'media', 'Image' ), array( 'title', 'text', 'Title', 'Ready to get started?' ), array( 'text', 'textarea', 'Description', 'Join thousands of happy customers today.' ), array( 'button', 'text', 'Button', 'Start free trial' ), array( 'link', 'url', 'Link' ), array( 'layout', 'choose', 'Image side', 'right', array( 'o' => array( 'left' => 'Left', 'right' => 'Right', 'none' => 'None' ) ) ) ),
		'tpl' => '<div class="nitro-cta nitro-cta-{layout:attr}"><div class="nitro-cta-body"><h3>{title}</h3><p>{text}</p><a class="nitro-btn nitro-btn-solid"{link:href}>{button}</a></div>{?image}<div class="nitro-cta-img">{image:img}</div>{/?image}</div>' ),
	$styler( 'cf7-styler', 'Contact Form 7 Styler', 'cf7', '[contact-form-7 id="{form_id:int}"]', 'cf7' ),
	$styler( 'gravity-styler', 'Gravity Form Styler', 'gravity', '[gravityform id="{form_id:int}" title="false" ajax="true"]', 'gravity' ),
	$styler( 'wpforms-styler', 'WPForms Styler', 'wpforms', '[wpforms id="{form_id:int}"]', 'wpforms' ),
	$styler( 'ninja-forms', 'Ninja Forms', 'ninja', '[ninja_form id={form_id:int}]', '' ),
	$styler( 'fluent-styler', 'Fluent Forms Styler', 'fluent', '[fluentform id="{form_id:int}"]', '' ),
	$styler( 'formidable-styler', 'Formidable Forms Styler', 'formidable', '[formidable id="{form_id:int}"]', '' ),
	$styler( 'mailchimp-styler', 'Mailchimp Styler (Mailchimp for WP)', 'mailchimp', '[mc4wp_form id="{form_id:int}"]', 'mc4wp', 'newsletter' ),
	array( 'id' => 'marketing-button', 'title' => 'Marketing Button', 'icon' => 'zap', 'cat' => 'forms', 'fields' => $btn_fields,
		'tpl' => '<a class="nitro-btn nitro-btn-solid nitro-btn-lg nitro-mkt"{link:href}><span>{text}{?sub}<small>{sub}</small>{/?sub}</span>{icon:icon}</a>' ),
	array( 'id' => 'multi-buttons', 'title' => 'Multi Buttons', 'icon' => 'zap', 'cat' => 'forms',
		'fields' => array( array( 'items', 'repeater', 'Buttons', array( array( 'text' => 'Primary', 'variant' => 'solid' ), array( 'text' => 'Secondary', 'variant' => 'outline' ) ), array( 'title' => 'text', 'fields' => array( array( 'text', 'text', 'Text', 'Button' ), array( 'link', 'url', 'Link' ), array( 'variant', 'select', 'Style', 'solid', array( 'o' => array( 'solid' => 'Solid', 'outline' => 'Outline', 'gradient' => 'Gradient', 'soft' => 'Soft', 'ghost' => 'Ghost' ) ) ) ) ) ), array( 'gap', 'slider', 'Gap', 12, array( 'min' => 0, 'max' => 48, 'unit' => 'px', 'sel' => array( $W . ' .nitro-multibtn' => 'gap:{{VALUE}}' ) ) ) ),
		'tpl' => '<div class="nitro-multibtn">{#items}<a class="nitro-btn nitro-btn-{variant:attr}"{link:href}>{text}</a>{/items}</div>' ),
	array( 'id' => 'business-reviews', 'title' => 'Business Reviews', 'icon' => 'star', 'cat' => 'forms', 'cb' => 'reviews',
		'fields' => array( array( 'items', 'repeater', 'Reviews', array( array( 'name' => 'Casey L.', 'text' => 'Fantastic experience!', 'rating' => 5, 'source' => 'Google' ) ), array( 'title' => 'name', 'fields' => array( array( 'name', 'text', 'Name', 'Name' ), array( 'text', 'textarea', 'Review', '' ), array( 'rating', 'number', 'Rating', 5 ), array( 'source', 'text', 'Source', 'Google' ) ) ) ) ) ),
	array( 'id' => 'calculator', 'title' => 'Calculator Builder', 'icon' => 'cpu', 'cat' => 'forms', 'js' => 'tools:calculator', 'jscfg' => array( 'formula', 'prefix', 'suffix', 'decimals' ), 'kw' => 'estimate quote loan',
		'fields' => array( array( 'inputs', 'repeater', 'Inputs', array( array( 'name' => 'a', 'label' => 'Amount', 'value' => 1000 ), array( 'name' => 'b', 'label' => 'Rate %', 'value' => 5 ) ), array( 'title' => 'label', 'fields' => array( array( 'name', 'text', 'Variable (a-z)', 'a' ), array( 'label', 'text', 'Label', 'Value' ), array( 'value', 'number', 'Default', 0 ) ) ) ), array( 'formula', 'text', 'Formula (use variables, + - * / ( ) )', 'a * b / 100' ), array( 'label', 'text', 'Result label', 'Result' ), array( 'prefix', 'text', 'Prefix', '$' ), array( 'suffix', 'text', 'Suffix', '' ), array( 'decimals', 'number', 'Decimals', 2 ) ),
		'tpl' => '<div class="nitro-calc">{#inputs}<label class="nitro-field">{label}<input type="number" step="any" data-var="{name:attr}" value="{value}"></label>{/inputs}<div class="nitro-calc-out"><span>{label}</span><b class="nitro-calc-val">—</b></div></div>' ),
	array( 'id' => 'comparison-table', 'title' => 'Comparison Table', 'icon' => 'grid', 'cat' => 'forms', 'cb' => 'compare',
		'fields' => array( array( 'csv', 'textarea', 'Rows (| separated; first row = headers)', "Feature | Free | Pro\nProjects | 1 | Unlimited\nSupport | Email | Priority\nWhite label | No | Yes" ) ) ),
	array( 'id' => 'live-stats', 'title' => 'Live Stats Dashboard', 'icon' => 'trending-up', 'cat' => 'forms', 'js' => 'tools:livestats', 'jscfg' => array( 'endpoint', 'interval' ),
		'fields' => array( array( 'items', 'repeater', 'Stats', array( array( 'key' => 'users', 'label' => 'Users online', 'value' => 128 ), array( 'key' => 'sales', 'label' => 'Sales today', 'value' => 42 ) ), array( 'title' => 'label', 'fields' => array( array( 'key', 'text', 'JSON key', 'key' ), array( 'label', 'text', 'Label', 'Stat' ), array( 'value', 'number', 'Fallback value', 0 ) ) ) ), array( 'endpoint', 'text', 'JSON endpoint (https, same-origin or CORS; optional)', '' ), array( 'interval', 'number', 'Refresh (seconds)', 30 ) ),
		'tpl' => '<div class="nitro-live">{#items}<div class="nitro-live-i" data-key="{key:attr}"><b class="nitro-live-v">{value}</b><span>{label}</span><i class="nitro-live-dot"></i></div>{/items}</div>' ),
	array( 'id' => 'currency-converter', 'title' => 'Currency Converter', 'icon' => 'globe', 'cat' => 'forms', 'js' => 'tools:currency', 'jscfg' => array( 'base', 'rates', 'endpoint' ),
		'fields' => array( array( 'base', 'text', 'Base currency', 'USD' ), array( 'currencies', 'text', 'Currencies (comma separated)', 'USD,EUR,GBP,JPY,PKR,INR' ), array( 'endpoint', 'text', 'Rates API (JSON with "rates")', 'https://open.er-api.com/v6/latest/' ), array( 'rates', 'text', 'Offline fallback rates JSON', '{"USD":1,"EUR":0.92,"GBP":0.79,"JPY":150,"PKR":280,"INR":83}' ) ),
		'tpl' => '<div class="nitro-cur" data-list="{currencies:attr}"><input type="number" value="1" step="any" aria-label="Amount"><select class="nitro-cur-from" aria-label="From"></select><span>→</span><select class="nitro-cur-to" aria-label="To"></select><output class="nitro-cur-out"></output></div>' ),
);
