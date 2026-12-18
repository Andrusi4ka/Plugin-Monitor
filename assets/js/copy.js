/**
 * Plugin Monitor: the Copy buttons. data-plugin-monitor-copy names the
 * field to copy, data-done the label shown for a moment afterwards.
 */
( function () {
	'use strict';

	function copy( field ) {
		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( field.value );
		}
		// Without HTTPS there is no clipboard API.
		field.select();
		return document.execCommand( 'copy' ) ? Promise.resolve() : Promise.reject();
	}

	function bind( button ) {
		var label = button.textContent;
		button.addEventListener( 'click', function () {
			var field = document.getElementById( button.dataset.pluginMonitorCopy );
			copy( field ).then( function () {
				button.textContent = button.dataset.done;
				setTimeout( function () {
					button.textContent = label;
				}, 1500 );
			}, function () {
				// Not allowed to copy: select it, for Ctrl+C.
				field.select();
			} );
		} );
	}

	document.querySelectorAll( '[data-plugin-monitor-copy]' ).forEach( bind );
}() );
