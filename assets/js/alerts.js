/**
 * Plugin Monitor: the alerts in the corner (views/alerts.php). The × closes
 * one card, "Close all" every one; the server remembers it for the user.
 */
( function () {
	'use strict';

	var config = window.pluginMonitorAlerts || {};

	function tell( id, upto ) {
		var body = new FormData();
		body.append( 'action', config.action );
		body.append( '_ajax_nonce', config.nonce );
		body.append( 'id', id );
		body.append( 'upto', upto );
		fetch( config.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } );
	}

	function closeOne( box, card ) {
		card.remove();
		tell( card.getAttribute( 'data-id' ), box.getAttribute( 'data-upto' ) );
		if ( ! box.querySelector( '.plugin-monitor-alert' ) ) {
			box.remove();
		}
	}

	function closeAll( box ) {
		box.remove();
		tell( 'all', box.getAttribute( 'data-upto' ) );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		var box = document.querySelector( '.plugin-monitor-alerts' );
		if ( ! box ) {
			return;
		}
		box.addEventListener( 'click', function ( event ) {
			var close = event.target.closest( '.plugin-monitor-alert__close' );
			if ( close ) {
				closeOne( box, close.closest( '.plugin-monitor-alert' ) );
			} else if ( event.target.closest( '.plugin-monitor-alerts__all' ) ) {
				closeAll( box );
			}
		} );
	} );
}() );
