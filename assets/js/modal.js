/**
 * Plugin Monitor: a window over the page, shared by the details of a plugin
 * (details.js) and "What's new" (whats-new.js). One is open at a time. It
 * closes with any element marked data-plugin-monitor-close (its button,
 * the shade beside it) or Escape; the focus goes back where it was.
 */
( function () {
	'use strict';

	var open = null, lastFocus = null, onClose = null;

	function close() {
		if ( ! open ) {
			return;
		}
		var after = onClose;
		open.hidden = true;
		open = null;
		onClose = null;
		document.body.classList.remove( 'plugin-monitor-modal-is-open' );
		if ( after ) {
			after();
		}
		if ( lastFocus && lastFocus.focus && document.body.contains( lastFocus ) ) {
			lastFocus.focus();
		}
	}

	/**
	 * @param {Element}  box   The window ([role="dialog"]).
	 * @param {Element}  focus What gets the focus once it is open.
	 * @param {Function} after Optional: called when it closes.
	 */
	function show( box, focus, after ) {
		close();
		lastFocus = document.activeElement;
		open = box;
		onClose = after || null;
		document.body.appendChild( box );
		box.hidden = false;
		document.body.classList.add( 'plugin-monitor-modal-is-open' );
		focus.focus();
	}

	document.addEventListener( 'click', function ( event ) {
		if ( open && open.contains( event.target ) && event.target.closest( '[data-plugin-monitor-close]' ) ) {
			close();
		}
	} );

	document.addEventListener( 'keydown', function ( event ) {
		if ( 'Escape' === event.key && open ) {
			close();
		}
	} );

	window.pluginMonitorModal = { open: show, close: close };
}() );
