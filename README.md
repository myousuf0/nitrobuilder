# NitroBuilder

A lightweight drag and drop page builder for WordPress, with 225+ widgets, a full-screen live editor and built-in Lenis smooth scroll.

**Live page and download:** https://nitrobuilder.myswork14.workers.dev

## Features

- Full-screen editor with Content, Style and Advanced controls, undo and redo, a navigator tree, inline text editing and a template library
- Desktop, tablet and mobile preview
- CSS generated per element, and scripts loaded only for the widgets on the page
- No jQuery on the front end
- Support for WooCommerce, WPML, Polylang, Yoast, Rank Math and common form plugins
- Developer API: extend `Nitro\Widgets\Widget_Base` or add a declarative definition

## Install

1. Download `nitrobuilder.zip` from the live page.
2. In WordPress, go to Plugins, Add New, Upload Plugin, and activate it.
3. Edit a page and click "Edit with NitroBuilder".

Needs WordPress 6.0+ and PHP 7.4+.

## Status

Version 1.0.0 is the first release. It has not been tested on a live WordPress site with third-party plugins yet, so try it on staging first. See [readme.txt](nitrobuilder/readme.txt) for hooks and known limitations.

## Repository

- `nitrobuilder/`: the plugin
- `site/`: the landing page, deployed to Cloudflare Workers with `npx wrangler deploy`

## License

GPL-2.0-or-later
