/**
 * Plugin Monitor: the "What's new" window (modal.js).
 * Opens by itself on the plugin's screens, or from the Dashboard notice.
 * Closing it (or dismissing the notice) tells the server it was seen.
 */
( function () {
	'use strict';

	var config = window.pluginMonitorWhatsNew || {};
	var modal, notice, reported = false;

	function markSeen() {
		if ( reported ) {
			return;
		}
		reported = true;
		var body = new FormData();
		body.append( 'action', config.action );
		body.append( '_ajax_nonce', config.nonce );
		fetch( config.ajaxUrl, { method: 'POST', body: body, credentials: 'same-origin' } );
	}

	function closed() {
		if ( notice ) {
			notice.remove();
		}
		markSeen();
	}

	function open() {
		window.pluginMonitorModal.open( modal, modal.querySelector( '.plugin-monitor-news__done' ), closed );
	}

	function bindNotice() {
		if ( ! notice ) {
			return;
		}
		notice.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( '.plugin-monitor-news-open' ) ) {
				open();
			} else if ( event.target.closest( '.notice-dismiss' ) ) {
				markSeen();
			}
		} );
	}

	document.addEventListener( 'DOMContentLoaded', function () {
		modal = document.querySelector( '.plugin-monitor-news' );
		notice = document.querySelector( '.plugin-monitor-news-notice' );
		if ( ! modal ) {
			return;
		}
		bindNotice();
		if ( config.autoOpen ) {
			open();
		}
	} );
}() );
