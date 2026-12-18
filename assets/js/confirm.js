/**
 * Plugin Monitor: forms with data-plugin-monitor-confirm ask that question
 * before they are sent; with data-plugin-monitor-wait the button then shows
 * that text and cannot be pressed twice.
 */
( function () {
	'use strict';

	function send( form, event ) {
		var question = form.dataset.pluginMonitorConfirm;
		var button = form.querySelector( 'button[type="submit"]' );
		if ( question && ! window.confirm( question ) ) {
			event.preventDefault();
		} else if ( form.dataset.pluginMonitorWait ) {
			button.disabled = true;
			button.textContent = form.dataset.pluginMonitorWait;
		}
	}

	document.querySelectorAll( 'form[data-plugin-monitor-confirm], form[data-plugin-monitor-wait]' ).forEach( function ( form ) {
		form.addEventListener( 'submit', send.bind( null, form ) );
	} );
}() );
