=== NitroBuilder ===
Contributors: nitrobuilder
Tags: page builder, drag and drop, lenis, smooth scroll, elementor alternative, woocommerce, widgets
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A lightweight drag & drop page builder with 225+ widgets, a full-screen live editor and built-in Lenis smooth scrolling.

== Description ==

NitroBuilder is a standalone, full-screen visual page builder.

* **Editor**: widget panel with search and categories, Content / Style / Advanced inspector, Desktop / Tablet / Mobile preview, Navigator tree, undo / redo, dark and light mode, inline text editing, draft / publish workflow, template library.
* **225+ widgets** in eight categories: Basic, Media & Gallery, Layout & Interactive, WordPress, WooCommerce, Creative & Effects, Forms & Marketing, Third-party Plugins (Contact Form 7, WPForms, Gravity Forms, MC4WP and more).
* **Lenis smooth scroll**: global and per-page switch, `data-lenis-prevent` on any element, anchor / Menu Anchor links, GSAP ScrollTrigger sync, native-scroll fallback and `prefers-reduced-motion` support.
* **Fast by design**: CSS is generated per element, scripts are enqueued only for the widgets present on the page (UI, Media, FX, Tools, Forms bundles), no jQuery on the front end.
* **Secure**: capability and nonce checks on every endpoint, all saved data is sanitised against each control's definition, public form endpoint has honeypot, time trap and rate limit.
* **Compatible**: Yoast / Rank Math (static HTML fallback is stored in post content), WPML and Polylang (builder meta is copied), WooCommerce, WP Rocket / LiteSpeed / Autoptimize exclusions for the builder, security plugins (no inline event handlers, no eval).

= Developer API =

Filters: `nitro/widgets/register` (action), `nitro/widget/controls`, `nitro/render/widget_output`, `nitro/library`, `nitro/icons`, `nitro/settings`, `nitro/lenis/enabled`, `nitro/lenis/config`, `nitro/lenis/src`, `nitro/gsap/src`, `nitro/scrolltrigger/src`, `nitro/lottie/src`, `nitro/posts/query_args`, `nitro/dynamic_options`, `nitro/compat/is_active`.
Actions: `nitro/loaded`, `nitro/editor/boot`, `nitro/form/submitted`.

Register a widget by extending `Nitro\Widgets\Widget_Base` (see `includes/widgets/class-nitro-heading.php`) or by adding a declarative definition (see `includes/widgets/defs/`).

== Installation ==

1. Upload the `nitrobuilder` folder to `/wp-content/plugins/` and activate it.
2. Go to NitroBuilder > Settings and choose the post types to enable.
3. Edit a page and click "Edit with NitroBuilder".
4. Optional: for a fully self-hosted setup place `lenis.min.js`, `gsap.min.js`, `ScrollTrigger.min.js` in `assets/vendor/`. Otherwise they load from jsDelivr / cdnjs only when needed.

== Frequently Asked Questions ==

= Does it replace my theme? =
No. NitroBuilder renders inside the normal page content area. Use a "canvas"/full-width page template for edge-to-edge sections.

= How do I stop smooth scroll inside a scrollable element? =
Add the attribute `data-lenis-prevent` (Advanced tab > "Prevent Lenis scroll").

= How do I disable Lenis on one page? =
Open the editor, deselect everything and set "Smooth scroll (Lenis) on this page" to "Force off".

== Known limitations ==

* Only about 17 widgets are dedicated classes; the rest are declarative definitions with HTML templates, which makes them easy to extend but less specialised.
* Lenis, GSAP and Lottie are loaded from a CDN unless vendor files are supplied.
* Third-party widgets (CF7, WPForms, etc.) render the other plugin's shortcode; styling of those forms is limited to generic form styles.
* The plugin has been checked with PHP lint, JS syntax checks and stubbed PHP smoke tests. It has not yet been run on a live WordPress install with real third-party plugins; please test on staging first.

== Changelog ==

= 1.0.0 =
* Initial release.

== Theme Builder ==
Dashboard > NitroBuilder > Theme Builder: design headers and footers with the same visual editor, pick a starter design, and set display conditions (entire site, front page, posts, archives, WooCommerce, specific pages, language, logged-in state; include/exclude). Compatibility modes: Automatic, Replace theme files, or Keep theme markup and hide its header/footer with CSS (default for WoodMart, Flatsome, Avada, Divi). Add your own CSS selectors if a theme is unusual. Pages can use Theme default, Full width, or Canvas layout.

Note: Lenis, GSAP and Lottie load from a CDN unless you place local copies in assets/vendor/.
