/**
 * Plugin Monitor: the "What's new" window.
 * Opens by itself on the plugin's screens, or from the Dashboard notice.
 * Closing it (or dismissing the notice) tells the server it was seen.
 */
( function () {
	'use strict';

	var config = window.pluginMonitorWhatsNew || {};
	var modal, notice, lastFocus = null, reported = false;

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

	function open() {
		lastFocus = document.activeElement;
		modal.hidden = false;
		document.body.classList.add( 'plugin-monitor-news-is-open' );
		modal.querySelector( '.plugin-monitor-news__done' ).focus();
	}

	function close() {
		modal.hidden = true;
		document.body.classList.remove( 'plugin-monitor-news-is-open' );
		if ( notice ) {
			notice.remove();
		}
		markSeen();
		if ( lastFocus && lastFocus.focus && document.body.contains( lastFocus ) ) {
			lastFocus.focus();
		}
	}

	function bindModal() {
		modal.addEventListener( 'click', function ( event ) {
			if ( event.target.closest( '.plugin-monitor-news__done, .plugin-monitor-news__close, .plugin-monitor-news__backdrop' ) ) {
				close();
			}
		} );
		document.addEventListener( 'keydown', function ( event ) {
			if ( 'Escape' === event.key && ! modal.hidden ) {
				close();
			}
		} );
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
		document.body.appendChild( modal );
		bindModal();
		bindNotice();
		if ( config.autoOpen ) {
			open();
		}
	} );
}() );
