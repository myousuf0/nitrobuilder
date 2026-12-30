( function ( wp, cfg ) {
	'use strict';
	if ( ! wp || ! cfg ) { return; }
	var el = wp.element.createElement;
	var Fill = wp.editPost.PluginPostStatusInfo;
	wp.plugins.registerPlugin( 'nitrobuilder', {
		render: function () {
			return el( Fill, null,
				el( wp.components.Button, { variant: 'primary', href: cfg.url, style: { width: '100%', justifyContent: 'center' } }, cfg.label )
			);
		}
	} );
}( window.wp, window.NitroGB ) );
