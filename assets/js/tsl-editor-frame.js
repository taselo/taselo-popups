/**
 * Inside the preview of the panel: the home page of the site, and on it the notice the panel sends, shown at once
 * as a visitor would see it.
 *
 *   panel → frame  { html, again }    frame → panel  { ready } { undo } { redo }
 *
 * again: show it arriving once more (a layout or a screen changed).
 */
( function () {
	'use strict';

	if ( window.parent === window ) {
		return;
	}
	const origin = window.location.origin;
	const send = ( message ) => window.parent.postMessage( Object.assign( { taselo: 'popups-frame' }, message ), origin );
	const place = document.createElement( 'div' );
	place.className = 'tsl-ntc-all';
	document.body.append( place );
	let shown = null;

	window.addEventListener( 'message', ( e ) => {
		if ( e.origin !== origin || ! e.data || e.data.taselo !== 'popups-panel' || typeof e.data.html !== 'string' ) {
			return;
		}
		const keep = shown && ! e.data.again;
		place.innerHTML = e.data.html;
		const el = place.querySelector( '.tsl-ntc' );
		shown = null;
		if ( ! el || ! window.taseloNotices ) {
			return;
		}
		if ( keep ) {
			// The same notice, its words or colours changed: in its place at once, without arriving again.
			el.hidden = false;
			el.classList.add( 'is-in' );
		}
		shown = window.taseloNotices.show( el );
		el.querySelectorAll( 'a' ).forEach( ( a ) => a.removeAttribute( 'data-go' ) );
	} );
	// Links go nowhere here; a closed notice comes back with the next change.
	document.addEventListener( 'click', ( e ) => e.target.closest( 'a' ) && e.preventDefault(), true );
	document.addEventListener( 'keydown', ( e ) => {
		if ( ( e.metaKey || e.ctrlKey ) && e.key.toLowerCase() === 'z' && ! e.target.closest( 'input, textarea' ) ) {
			e.preventDefault();
			send( e.shiftKey ? { redo: true } : { undo: true } );
		}
	} );
	send( { ready: true } );
} )();
