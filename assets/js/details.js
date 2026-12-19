/**
 * Plugin Monitor: a plugin's name opens its details in a window (modal.js),
 * on its first tab. The tabs switch with a click or the arrow keys.
 * A screenshot that does not load is taken away.
 */
( function () {
	'use strict';

	var KEYS = { ArrowLeft: -1, ArrowRight: 1, Home: 'first', End: 'last' };

	function tabs( box ) {
		return Array.prototype.slice.call( box.querySelectorAll( '[role="tab"]' ) );
	}

	function select( tab, focus ) {
		var box = tab.closest( '.plugin-monitor-details' );
		tabs( box ).forEach( function ( other ) {
			var on = other === tab;
			other.setAttribute( 'aria-selected', on ? 'true' : 'false' );
			other.tabIndex = on ? 0 : -1;
			document.getElementById( other.getAttribute( 'aria-controls' ) ).hidden = ! on;
		} );
		box.querySelector( '.plugin-monitor-modal__body' ).scrollTop = 0;
		if ( focus ) {
			tab.focus();
		}
	}

	function show( box ) {
		select( tabs( box )[ 0 ], false );
		window.pluginMonitorModal.open( box, box.querySelector( '.plugin-monitor-modal__close' ) );
	}

	// Where the arrow keys, Home or End take the focus from a tab.
	function target( tab, key ) {
		var all  = tabs( tab.closest( '.plugin-monitor-details' ) );
		var move = KEYS[ key ];
		if ( 'first' === move ) {
			return all[ 0 ];
		}
		if ( 'last' === move ) {
			return all[ all.length - 1 ];
		}
		return all[ ( all.indexOf( tab ) + move + all.length ) % all.length ];
	}

	document.addEventListener( 'click', function ( event ) {
		var name = event.target.closest( '.plugin-monitor-pcard__name' );
		var tab  = event.target.closest( '.plugin-monitor-details [role="tab"]' );
		var box  = name && document.getElementById( name.getAttribute( 'aria-controls' ) );
		if ( box ) {
			show( box );
		} else if ( tab ) {
			select( tab, false );
		}
	} );

	document.addEventListener( 'keydown', function ( event ) {
		var tab = event.target.closest && event.target.closest( '.plugin-monitor-details [role="tab"]' );
		if ( tab && event.key in KEYS ) {
			event.preventDefault();
			select( target( tab, event.key ), true );
		}
	} );

	// A picture GitHub does not give (a private repository, a moved file)
	// goes away, and the Screenshots tab with it when none is left.
	document.addEventListener( 'error', function ( event ) {
		var figure = event.target.closest && event.target.closest( '.plugin-monitor-details__shots figure' );
		if ( ! figure ) {
			return;
		}
		var shots = figure.parentNode;
		figure.remove();
		if ( shots.querySelector( 'figure' ) ) {
			return;
		}
		var tab = document.getElementById( shots.id + '-tab' );
		if ( 'true' === tab.getAttribute( 'aria-selected' ) ) {
			select( tabs( shots.closest( '.plugin-monitor-details' ) )[ 0 ], false );
		}
		tab.remove();
		shots.remove();
	}, true );
}() );
