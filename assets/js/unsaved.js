/**
 * Plugin Monitor: ask before leaving a page with unsaved changes. Watches
 * the forms marked data-plugin-monitor-unsaved; submitting one clears it.
 */
( function () {
	'use strict';

	var dirty = false;

	function setDirty( value ) {
		return function () {
			dirty = value;
		};
	}

	function watch( form ) {
		form.addEventListener( 'input', setDirty( true ) );
		form.addEventListener( 'change', setDirty( true ) );
		form.addEventListener( 'submit', setDirty( false ) );
	}

	document.querySelectorAll( 'form[data-plugin-monitor-unsaved]' ).forEach( watch );

	window.addEventListener( 'beforeunload', function ( event ) {
		if ( dirty ) {
			// Browsers show their own text; returnValue must be set for the dialog.
			event.preventDefault();
			event.returnValue = '';
		}
	} );
}() );
