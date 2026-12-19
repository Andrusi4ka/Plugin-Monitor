/**
 * Plugin Monitor: a plugin's own icon in place of its letter, once GitHub
 * gave it. Without one (no such file, a private repository) the letter stays.
 */
( function () {
	'use strict';

	function load( place ) {
		var image = new Image();
		image.alt = '';
		image.addEventListener( 'load', function () {
			place.textContent = '';
			place.classList.add( 'plugin-monitor-icon--own' );
			place.appendChild( image );
		} );
		image.src = place.dataset.pluginMonitorIcon;
	}

	document.querySelectorAll( '[data-plugin-monitor-icon]' ).forEach( load );
}() );
