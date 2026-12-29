/**
 * Inside the preview of the panel: a page of the site, and on it the notice the panel sends, shown at once as a
 * visitor would see it. Here a part of the page is chosen too, with a click.
 *
 *   panel → frame  { html, again, joined, form, parts }  { pick: words | false }  { show: selector, clear }
 *   frame → panel  { ready } { undo } { redo } { seen: { parts, form } } { picked: { at, name } } { cancel }
 *
 * again: show it arriving once more (a layout or a screen changed). joined: as it is once signed up. form: the
 * shortcode of its form. parts: selectors to look for here; seen says which are on this page, and whether the form shows. clear: without the notice
 * over it, while it is shown.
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
	const ownForm = document.getElementById( 'tsl-ntc-own-form' ); // the form of the notice, as its plugin starts it (Editor.php: form)

	window.addEventListener( 'message', ( e ) => {
		if ( e.origin !== origin || ! e.data || e.data.taselo !== 'popups-panel' ) {
			return;
		}
		if ( 'pick' in e.data ) {
			pick( e.data.pick );
		}
		if ( e.data.show ) {
			flash( find( e.data.show ), e.data.clear );
		}
		if ( typeof e.data.html !== 'string' ) {
			return;
		}
		const keep = shown && ! e.data.again;
		if ( ownForm ) {
			document.body.append( ownForm ); // out of the notice that goes
			ownForm.hidden = true;
		}
		place.innerHTML = e.data.html;
		const el = place.querySelector( '.tsl-ntc' );
		const form = el && el.querySelector( '.tsl-ntc__form' );
		if ( form && ownForm && ownForm.dataset.form === e.data.form ) {
			form.replaceChildren( ownForm );
			ownForm.hidden = false;
		}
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
		if ( e.data.joined ) {
			window.taseloNotices.thank( el );
		}
		el.querySelectorAll( 'a' ).forEach( ( a ) => a.removeAttribute( 'data-go' ) );
		send( { seen: {
			parts: Object.fromEntries( Object.entries( e.data.parts || {} ).map( ( [ key, at ] ) => [ key, { at, here: !! find( at ) } ] ) ),
			form: ! form || getComputedStyle( form ).display !== 'none',
		} } );
	} );
	// A form of the site is only looked at here: nothing is sent.
	document.addEventListener( 'submit', ( e ) => {
		if ( e.target.closest( '.tsl-ntc__form' ) || ! e.target.closest( '.tsl-ntc-all' ) ) {
			e.preventDefault();
			e.stopImmediatePropagation();
		}
	}, true );

	/* A part of the page, chosen with a click ------------------------------------------------------------ */
	const find = ( at ) => {
		try {
			const all = [ ...document.querySelectorAll( at ) ].filter( ( x ) => ! place.contains( x ) );
			return all.find( ( x ) => x.getClientRects().length ) || all[ 0 ] || null;
		} catch ( e ) {
			return null;
		}
	};
	const ring = document.createElement( 'div' );
	ring.setAttribute( 'aria-hidden', 'true' );
	ring.style.cssText = 'position:fixed;z-index:2147483646;display:none;box-sizing:border-box;border:3px solid #1f6feb;border-radius:8px;background:rgb(31 111 235 / 14%);box-shadow:0 0 0 2px #fff;pointer-events:none';
	const tag = document.createElement( 'span' );
	tag.style.cssText = 'position:absolute;inset-inline-start:-3px;max-width:min(320px,90vw);overflow:hidden;padding:5px 10px;border-radius:7px;background:#1f6feb;color:#fff;font:600 14px/1.35 system-ui,sans-serif;letter-spacing:0;text-overflow:ellipsis;text-transform:none;white-space:nowrap';
	ring.append( tag );
	const still = document.createElement( 'style' ); // what a frame (a map, a video) or a switched-off button would keep for itself
	still.textContent = 'html{cursor:crosshair!important}body *{cursor:inherit!important}iframe,:disabled{pointer-events:none!important}';
	let words = null; // the names of the parts, while one is being chosen
	let over = null;
	let from = []; // the smaller parts, to come back to with the down arrow
	let flashing = 0;

	/** The ring around a part, with its name over it, or inside it where there is no room. */
	function draw( el, name ) {
		const r = el && el.isConnected ? el.getBoundingClientRect() : null;
		ring.style.display = r && r.width && r.height ? 'block' : 'none';
		if ( ! r ) {
			return;
		}
		const left = Math.max( 2, r.left - 4 );
		const top = Math.max( 2, r.top - 4 );
		Object.assign( ring.style, { left: left + 'px', top: top + 'px', width: Math.min( window.innerWidth - 2, r.right + 4 ) - left + 'px', height: Math.max( 12, Math.min( window.innerHeight - 2, r.bottom + 4 ) - top ) + 'px' } );
		tag.textContent = name || '';
		tag.style.display = name ? 'block' : 'none';
		tag.style.top = top > 40 ? '-36px' : '4px';
		const right = left + tag.offsetWidth > window.innerWidth - 8;
		tag.style.insetInlineStart = right ? 'auto' : '-3px';
		tag.style.insetInlineEnd = right ? '-3px' : 'auto';
	}
	function flash( el, clear ) {
		clearTimeout( flashing );
		place.style.visibility = '';
		if ( ! el || words ) {
			return;
		}
		el.scrollIntoView( { block: 'center', behavior: window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ? 'auto' : 'smooth' } );
		place.style.visibility = clear ? 'hidden' : '';
		const end = performance.now() + 2600;
		const follow = () => {
			if ( words || performance.now() > end ) {
				words || draw( null );
				place.style.visibility = '';
				return;
			}
			draw( el );
			flashing = setTimeout( follow, 30 );
		};
		follow();
	}
	/** What a click there means: a whole link or button, not the word in it; a paragraph, not its bold word. */
	function partOf( el ) {
		if ( ! el || ! el.closest || place.contains( el ) || ring.contains( el ) ) {
			return null;
		}
		const press = el.closest( 'a, button, summary, label, [role="button"], [role="tab"]' );
		el = press || el.closest( 'svg' ) || el;
		const inner = press ? [] : el.querySelectorAll( 'a, button' );
		if ( inner.length === 1 && inner[ 0 ].innerText.trim() && inner[ 0 ].innerText.trim() === ( el.innerText || '' ).trim() ) {
			return inner[ 0 ]; // beside the words of a link that is all there is there
		}
		while ( ! press && el.parentElement && el.localName !== 'img' && getComputedStyle( el ).display === 'inline' ) {
			el = el.parentElement;
		}
		return el === document.body || el === document.documentElement ? null : el;
	}
	function nameOf( el ) {
		const is = ( list ) => el.matches( list );
		const kind = is( 'h1,h2,h3,h4,h5,h6' ) ? 'heading' : is( 'button,summary,input[type="submit"],[role="button"],.wp-element-button,.button' ) ? 'button' : is( 'a' ) ? 'link'
			: is( 'img,svg,picture,figure' ) ? 'picture' : is( 'p,li,blockquote' ) ? 'text' : is( 'form,input,select,textarea,label' ) ? 'form' : is( 'nav,nav ul' ) ? 'menu' : 'section';
		const said = ( el.innerText || el.value || el.getAttribute( 'alt' ) || el.getAttribute( 'aria-label' ) || ( el.querySelector( 'img[alt]' ) || {} ).alt || '' ).replace( /\s+/g, ' ' ).trim();
		return words[ kind ] + ( said ? ': ' + ( said.length > 44 ? said.slice( 0, 42 ).trim() + '…' : said ) : '' );
	}
	/** Whether a name is one the page gives to that part, and not one that changes, or that parts of every page have. */
	const steady = ( x ) => /^[a-z][\w-]*$/i.test( x ) && ! /\d{4,}|[a-f\d]*\d[a-f\d]{5,}/i.test( x );
	const goodId = ( x ) => steady( x ) && ! /^(tsl-|wp--|main$|content$|primary$|page$|wrapper$|wp-container|wp-elements|radix|react|ember|headlessui)|(^|-)uid/i.test( x );
	const goodClass = ( x ) => steady( x ) && ! /(^|[-_])(is|has|js|active|current|open|opened|closed|hover|focus|visible|hidden|show|shown|loaded|loading|lazy|animated?|sticky|scrolled|container|elements)([-_]|$)/i.test( x )
		&& ! /^(wp-(block|image|post|elementor)|elementor|e-|et_pb|et-|vc_|fl-|brxe-|menu-item$|page_item$|page-item$|nav-link$|button$|btn|entry|post|page|hentry|section$|row$|col|align|size-|attachment)/i.test( x );
	/** The shortest address of a part that finds it alone, and still will after a change elsewhere in the page. */
	function addressOf( el ) {
		const alone = ( at ) => {
			const all = [ ...document.querySelectorAll( at ) ].filter( ( x ) => ! place.contains( x ) );
			return all.length === 1 && all[ 0 ] === el;
		};
		/** A menu may be there twice, for a wide and for a narrow screen: the same link, both times. */
		const twins = ( at ) => [ ...document.querySelectorAll( at ) ].every( ( x ) => x.textContent.trim() === el.textContent.trim() );
		// A part of one page only is looked for on that page; one of the header, the footer or a menu, on every page.
		const own = el.closest( 'header, footer, nav, aside, [role="banner"], [role="contentinfo"], [role="navigation"]' ) && ! el.closest( 'main, article' ) ? ''
			: [ ...document.body.classList ].filter( ( x ) => x === 'home' || /^page-id-\d+$/.test( x ) ).sort()[ 0 ] || '';
		const page = own ? 'body.' + own + ' ' : '';
		if ( el.id && goodId( el.id ) && alone( '#' + el.id ) ) {
			return '#' + el.id;
		}
		const link = el.localName === 'a' ? el.getAttribute( 'href' ) || '' : '';
		if ( link ) {
			const inside = el.origin === origin && el.pathname.length > 1 && ! el.hash && ! el.search;
			const at = inside ? 'a[href$="' + el.pathname + '"]' : 'a[href="' + link + '"]';
			if ( /^a\[href\$?="[\w#./:-]+"\]$/.test( at ) && link !== '#' && at.length < 200 ) {
				if ( alone( at ) ) {
					return page + at;
				}
				// The same link is elsewhere in the page too: this one, in its menu or its part of the page.
				for ( let x = el.parentElement; x && x !== document.body; x = x.parentElement ) {
					const near = x.id && goodId( x.id ) ? '#' + x.id : [ ...x.classList ].filter( goodClass ).map( ( c ) => '.' + c ).find( ( c ) => alone( c + ' ' + at ) ) || ( /^(header|footer|nav|main|aside)$/.test( x.localName ) ? x.localName : '' );
					if ( near && ( alone( near + ' ' + at ) || twins( near + ' ' + at ) ) ) {
						return page + near + ' ' + at;
					}
				}
			}
		}
		for ( const name of el.classList ) {
			if ( goodClass( name ) && alone( '.' + name ) ) {
				return page + '.' + name;
			}
		}
		let path = '';
		for ( let x = el; x && x !== document.body; x = x.parentElement ) {
			if ( x !== el ) {
				const near = x.id && goodId( x.id ) && document.querySelectorAll( '#' + x.id ).length === 1 ? '#' + x.id : [ ...x.classList ].filter( goodClass ).map( ( c ) => '.' + c ).find( ( c ) => document.querySelectorAll( c ).length === 1 );
				if ( near && alone( near + ' > ' + path ) ) {
					return page + near + ' > ' + path;
				}
			}
			const same = [ ...x.parentElement.children ].filter( ( y ) => y.localName === x.localName );
			path = x.localName + ( same.length > 1 ? ':nth-of-type(' + ( same.indexOf( x ) + 1 ) + ')' : '' ) + ( path ? ' > ' + path : '' );
			if ( path.length > 220 && alone( path ) ) {
				return page + path;
			}
		}
		return ( page.trim() || 'body' ) + ' > ' + path;
	}
	function point( el, keep ) {
		over = el;
		from = keep ? from : [];
		draw( over, over ? nameOf( over ) : '' );
	}
	function take() {
		if ( over ) {
			send( { picked: { at: addressOf( over ), name: nameOf( over ) } } );
		}
	}
	function pick( on ) {
		words = on || null;
		clearTimeout( flashing );
		place.style.visibility = '';
		point( null );
		place.style.display = on ? 'none' : '';
		if ( on ) {
			document.head.append( still );
			document.documentElement.append( ring );
			document.activeElement && document.activeElement.blur();
			window.focus();
		} else {
			still.remove();
			window.dispatchEvent( new Event( 'resize' ) ); // a hint takes its place again
		}
		document.documentElement.append( ring );
	}
	window.addEventListener( 'pointermove', ( e ) => {
		if ( words && e.pointerType !== 'touch' ) {
			const el = partOf( e.target );
			if ( el !== over && ! ( from.length && over && over.contains( e.target ) && ! e.movementX && ! e.movementY ) ) {
				point( el );
			}
		}
	}, true );
	document.addEventListener( 'mouseleave', () => words && point( null ) );
	[ 'pointerdown', 'mousedown', 'pointerup', 'mouseup', 'touchstart', 'touchend', 'click', 'dblclick', 'auxclick', 'contextmenu' ].forEach( ( type ) => window.addEventListener( type, ( e ) => {
		if ( ! words ) {
			return;
		}
		e.stopImmediatePropagation(); // nothing of the page answers while a part is chosen
		if ( ! type.startsWith( 'touch' ) ) { // a finger still scrolls the page
			e.preventDefault();
		}
		if ( type === 'click' && e.button === 0 ) {
			point( partOf( e.target ) );
			take();
		}
	}, { capture: true, passive: false } ) );
	[ 'scroll', 'resize' ].forEach( ( type ) => window.addEventListener( type, () => words && draw( over, over ? nameOf( over ) : '' ), { capture: true, passive: true } ) );
	// With the keyboard: Tab goes from link to link, the arrows to a larger or a smaller part, Enter chooses.
	document.addEventListener( 'focusin', ( e ) => words && ! place.contains( e.target ) && point( partOf( e.target ) ) );
	window.addEventListener( 'keydown', ( e ) => {
		if ( ! words || ! [ 'Escape', 'Enter', ' ', 'ArrowUp', 'ArrowDown' ].includes( e.key ) ) {
			return;
		}
		if ( ! over && e.key.startsWith( 'Arrow' ) ) {
			return; // nothing to grow: they scroll the page
		}
		e.preventDefault();
		e.stopImmediatePropagation();
		if ( e.key === 'Escape' ) {
			send( { cancel: true } );
		} else if ( e.key === 'ArrowUp' ) {
			if ( over.parentElement && over.parentElement !== document.body ) {
				from.push( over );
				point( over.parentElement, true );
			}
		} else if ( e.key === 'ArrowDown' ) {
			from.length && point( from.pop(), true );
		} else {
			take();
		}
	}, true );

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
