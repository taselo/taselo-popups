/**
 * The notices of a page: when each one appears, and what happens once it is closed.
 *
 * The page has them all, hidden (Site.php). Here the browser decides what the site cannot, because a page may be
 * kept in a cache: the day, whether the visitor has logged in, the moment it appears, whether it was closed.
 *
 * - Only one notice that stops the visitor (Popup, Sheet, Corner, Door sign) at a time: the first in the list
 *   wins, the others wait for the next page. Bars do not count.
 * - A notice closed is remembered in this browser only (localStorage), as its rule says: a sign in the corner,
 *   the next page, the next day, a week, never. Nobody is recognised.
 * - A link to #<id of the notice>, or a click on the part chosen in Rules, always opens it.
 * - A popup takes the focus and gives it back; Escape closes; with "less movement" nothing moves by itself.
 *
 * The panel's preview shows a notice at once: window.taseloNotices.show( element ).
 */
( function () {
	'use strict';

	const KEY = 'taseloNotices';
	const words = window.taseloNoticeWords || {};
	const still = () => window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	const SCREENS = [ [ 'computer', '(min-width: 1025px)' ], [ 'tablet', '(min-width: 601px) and (max-width: 1024px)' ], [ 'phone', '(max-width: 600px)' ] ];
	const STOPS = [ 'popup', 'sheet', 'corner', 'door' ];
	const DAY = 86400000;

	/* A bar at the top or the foot moves the page instead of covering it: the page gets room as tall as the bar. */
	const PUSH = { top: 'top', ticker: 'top', bottom: 'bottom' };
	const pushing = new Set(); // the notices open now
	function push() {
		// Two bars on the same side go one after the other, in the order of the page (the first in the list nearest the edge).
		const room = { top: 0, bottom: 0 };
		[ ...pushing ].sort( ( a, b ) => ( a.el.compareDocumentPosition( b.el ) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1 ) ).forEach( ( n ) => {
			const side = PUSH[ n.layout ];
			n.el.style.setProperty( '--ntc-at', ( side ? room[ side ] : 0 ) + 'px' );
			if ( side ) {
				room[ side ] += Math.ceil( n.box.getBoundingClientRect().height );
			}
		} );
		const body = document.body;
		body.classList.add( 'tsl-ntc-moves' ); // from now on the page moves smoothly, also when the bar goes
		body.classList.toggle( 'tsl-ntc-push', room.top > 0 || room.bottom > 0 );
		body.style.setProperty( '--tsl-ntc-top', room.top + 'px' );
		body.style.setProperty( '--tsl-ntc-bottom', room.bottom + 'px' );
	}
	window.addEventListener( 'resize', () => pushing.size && push(), { passive: true } );

	const memory = {
		read() {
			try {
				return JSON.parse( localStorage.getItem( KEY ) || '{}' ) || {};
			} catch ( e ) {
				return {};
			}
		},
		write( all ) {
			try {
				localStorage.setItem( KEY, JSON.stringify( all ) );
			} catch ( e ) {}
		},
		get( id ) {
			return this.read()[ id ] || null;
		},
		set( id, value ) {
			const all = this.read();
			value === null ? delete all[ id ] : ( all[ id ] = value );
			this.write( all );
		},
	};

	/** The layout of a notice on this screen. */
	function layoutOf( el ) {
		const screen = SCREENS.find( ( [ , q ] ) => window.matchMedia( q ).matches );
		return el.getAttribute( 'data-' + ( screen ? screen[ 0 ] : 'computer' ) ) || 'none';
	}

	/** Its days, as the visitor's calendar says them: from the first to the last, both included. */
	function inItsDays( r ) {
		const d = new Date();
		const today = d.getFullYear() + '-' + String( d.getMonth() + 1 ).padStart( 2, '0' ) + '-' + String( d.getDate() ).padStart( 2, '0' );
		return ( ! r.from || today >= r.from ) && ( ! r.to || today <= r.to );
	}

	/** Closed before, and still to stay away? 'sign' when it waits in its sign. */
	function away( r ) {
		const was = memory.get( r.id );
		if ( ! was ) {
			return false;
		}
		const since = Date.now() - ( was.at || 0 );
		const gone = { sign: 'sign', page: false, day: since < DAY, week: since < 7 * DAY, never: true }[ r.again ];
		if ( ! gone ) {
			memory.set( r.id, null );
		}
		return gone;
	}

	/* The countdown ----------------------------------------------------------------------------- */
	function clock( el ) {
		const at = Date.parse( el.getAttribute( 'data-until' ) );
		const out = el.querySelector( 'b' );
		if ( ! at || ! out ) {
			el.hidden = true;
			return;
		}
		const two = ( n ) => String( n ).padStart( 2, '0' );
		const tick = () => {
			const left = Math.max( 0, Math.floor( ( at - Date.now() ) / 1000 ) );
			if ( ! left ) {
				el.hidden = true;
				return;
			}
			const days = Math.floor( left / 86400 );
			const rest = two( Math.floor( ( left % 86400 ) / 3600 ) ) + ':' + two( Math.floor( ( left % 3600 ) / 60 ) ) + ':' + two( left % 60 );
			out.textContent = ( days ? days + ' ' + ( days === 1 ? words.day || 'day' : words.days || 'days' ) + ' ' : '' ) + rest;
			setTimeout( tick, 1000 - ( Date.now() % 1000 ) );
		};
		tick();
	}

	/* One notice -------------------------------------------------------------------------------- */
	let stopping = null; // the notice that stops the visitor, while it is open
	const waiting = []; // notices that stop the visitor and came while another was open: they wait for the next page

	class Notice {
		constructor( el ) {
			this.el = el;
			this.box = el.querySelector( '.tsl-ntc__box' );
			this.sign = el.nextElementSibling && el.nextElementSibling.classList.contains( 'tsl-ntc__sign' ) ? el.nextElementSibling : null;
			try {
				this.r = JSON.parse( el.getAttribute( 'data-rules' ) || '{}' );
			} catch ( e ) {
				this.r = {};
			}
			this.open = false;
			this.back = null;
			el.addEventListener( 'click', ( e ) => {
				const close = e.target.closest( '[data-close]' );
				if ( close ) {
					e.preventDefault();
					this.close();
				} else if ( e.target.closest( '[data-go]' ) ) {
					this.close( true ); // gone where it leads: not to come back as if never seen
				}
			} );
			el.addEventListener( 'keydown', ( e ) => this.keys( e ) );
			const pause = el.querySelector( '.tsl-ntc__pause' );
			if ( pause ) {
				pause.addEventListener( 'click', () => {
					const on = el.classList.toggle( 'is-still' );
					pause.setAttribute( 'aria-pressed', String( on ) );
					pause.setAttribute( 'aria-label', on ? words.play || 'Let the words run' : words.stop || 'Stop the words' );
				} );
			}
			if ( this.sign ) {
				this.sign.addEventListener( 'click', () => this.show( true ) );
			}
			el.querySelectorAll( '.tsl-ntc__clock' ).forEach( clock );
			this.pull();
		}

		get layout() {
			return layoutOf( this.el );
		}

		get stops() {
			return STOPS.includes( this.layout );
		}

		/** Shown. by: a click asked for it (it opens whatever the rules). */
		show( by ) {
			if ( this.open || this.layout === 'none' ) {
				return;
			}
			if ( this.stops && ! by ) {
				if ( stopping && stopping !== this ) {
					waiting.push( this );
					return;
				}
			} else if ( this.stops && stopping && stopping !== this ) {
				stopping.close();
			}
			if ( this.stops ) {
				stopping = this;
			}
			this.open = true;
			this.hideSign();
			const video = this.el.querySelector( '.tsl-ntc__video[data-video]' );
			if ( video && ! video.firstChild ) {
				const frame = document.createElement( 'iframe' );
				frame.src = video.getAttribute( 'data-video' );
				frame.title = video.getAttribute( 'data-title' ) || words.video || 'Video';
				frame.allow = 'accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen';
				frame.loading = 'lazy';
				frame.referrerPolicy = 'strict-origin-when-cross-origin'; // YouTube needs to know the site, even where the page sends no referrer
				video.append( frame );
			}
			this.el.hidden = false;
			const popup = this.layout === 'popup';
			this.box.setAttribute( 'role', popup ? 'dialog' : 'region' );
			popup ? this.box.setAttribute( 'aria-modal', 'true' ) : this.box.removeAttribute( 'aria-modal' );
			void this.el.offsetWidth; // from where it was, so it moves
			if ( popup ) {
				this.back = document.activeElement;
			}
			// In: on the next frame, or soon if the page is not drawing frames. Then a popup takes the focus.
			let done = false;
			const go = () => {
				if ( done || ! this.open ) {
					return;
				}
				done = true;
				this.el.classList.add( 'is-in' );
				pushing.add( this );
				push();
				if ( popup ) {
					const first = [ ...this.box.querySelectorAll( 'input, select, textarea, a[href], button:not(.tsl-ntc__x)' ) ].find( ( x ) => x.getClientRects().length );
					( first || this.box ).focus( { preventScroll: true } );
				}
			};
			requestAnimationFrame( go );
			setTimeout( go, 50 );
		}

		/** Closed by the visitor. went: through its button, to where it leads. */
		close( went ) {
			if ( ! this.open ) {
				return;
			}
			this.open = false;
			this.el.classList.remove( 'is-in' );
			pushing.delete( this );
			push();
			this.el.style.removeProperty( '--pull' );
			const end = () => {
				if ( ! this.open ) {
					this.el.hidden = true;
					const frame = this.el.querySelector( '.tsl-ntc__video iframe' );
					if ( frame ) {
						frame.remove(); // the video stops
					}
				}
			};
			still() ? end() : setTimeout( end, 560 );
			if ( this.r.id && this.r.again !== 'page' ) {
				memory.set( this.r.id, { at: Date.now() } );
			}
			if ( this.r.again === 'sign' && ! went ) {
				this.showSign();
			}
			if ( this.back && this.back.isConnected && this.el.contains( document.activeElement ) ) {
				this.back.focus( { preventScroll: true } );
			}
			this.back = null;
			if ( stopping === this ) {
				stopping = null;
			}
		}

		showSign() {
			if ( ! this.sign ) {
				return;
			}
			const all = [ ...document.querySelectorAll( '.tsl-ntc__sign:not([hidden])' ) ];
			this.sign.style.setProperty( '--at', String( all.length ) );
			this.sign.hidden = false;
			void this.sign.offsetWidth;
			requestAnimationFrame( () => this.sign.classList.add( 'is-in' ) );
		}

		hideSign() {
			if ( this.sign && ! this.sign.hidden ) {
				this.sign.classList.remove( 'is-in' );
				setTimeout( () => ( this.sign.hidden = ! this.sign.classList.contains( 'is-in' ) ), still() ? 0 : 450 );
			}
		}

		keys( e ) {
			if ( e.key === 'Escape' && this.open ) {
				e.stopPropagation();
				this.close();
				return;
			}
			if ( e.key !== 'Tab' || this.layout !== 'popup' ) {
				return;
			}
			// In a popup the focus goes round inside it.
			const all = [ ...this.box.querySelectorAll( 'a[href], button, input, select, textarea, iframe, [tabindex]:not([tabindex="-1"])' ) ].filter( ( x ) => x.getClientRects().length && ! x.disabled );
			if ( ! all.length ) {
				e.preventDefault();
				return;
			}
			const first = all[ 0 ];
			const last = all[ all.length - 1 ];
			if ( e.shiftKey && ( document.activeElement === first || document.activeElement === this.box ) ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && document.activeElement === last ) {
				e.preventDefault();
				first.focus();
			}
		}

		/** A Sheet goes when it is pulled down with the finger; let go early, it comes back. */
		pull() {
			let from = null;
			let y = 0;
			this.box.addEventListener( 'pointerdown', ( e ) => {
				if ( this.layout !== 'sheet' || e.pointerType === 'mouse' || this.box.scrollTop > 0 || e.target.closest( 'a, button, input, select, textarea, iframe' ) ) {
					return;
				}
				from = e.clientY;
				y = 0;
			} );
			this.box.addEventListener( 'pointermove', ( e ) => {
				if ( from === null ) {
					return;
				}
				y = Math.max( 0, e.clientY - from );
				if ( y > 4 ) {
					this.el.classList.add( 'is-pulled' );
					this.el.style.setProperty( '--pull', y + 'px' );
				}
			} );
			const done = () => {
				if ( from === null ) {
					return;
				}
				from = null;
				this.el.classList.remove( 'is-pulled' );
				if ( y > Math.min( 120, this.box.offsetHeight * 0.3 ) ) {
					this.close();
				} else {
					this.el.style.removeProperty( '--pull' );
				}
			};
			this.box.addEventListener( 'pointerup', done );
			this.box.addEventListener( 'pointercancel', done );
		}

		/** When its rule says. */
		start() {
			const r = this.r;
			// Links to it, and the part chosen for a click, always open it.
			if ( r.id ) {
				document.addEventListener( 'click', ( e ) => {
					const a = e.target.closest( 'a[href]' );
					const mine = a && a.getAttribute( 'href' ) === '#' + r.id;
					const part = r.on === 'click' && r.target && safeClosest( e.target, r.target );
					if ( ( mine || part ) && ! this.el.contains( e.target ) ) {
						e.preventDefault();
						this.show( true );
					}
				} );
				if ( window.location.hash === '#' + r.id ) {
					this.show( true );
				}
			}
			if ( r.on === 'click' || ! inItsDays( r ) || ( r.who === 'in' && ! loggedIn() ) || ( r.who === 'out' && loggedIn() ) ) {
				return;
			}
			const gone = away( r );
			if ( gone === 'sign' ) {
				this.showSign();
				return;
			}
			if ( gone ) {
				return;
			}
			const go = () => this.show();
			if ( r.on === 'scroll' ) {
				const check = () => {
					const high = document.documentElement.scrollHeight - window.innerHeight;
					if ( high <= 0 || window.scrollY / high >= ( r.scroll || 50 ) / 100 ) {
						window.removeEventListener( 'scroll', check );
						go();
					}
				};
				window.addEventListener( 'scroll', check, { passive: true } );
				check();
			} else if ( r.on === 'reach' ) {
				const part = r.target && safeQuery( r.target );
				if ( ! part || ! window.IntersectionObserver ) {
					return;
				}
				const seen = new IntersectionObserver( ( list ) => {
					if ( list.some( ( x ) => x.isIntersecting ) ) {
						seen.disconnect();
						go();
					}
				}, { threshold: 0.25 } );
				seen.observe( part );
			} else if ( r.on === 'idle' ) {
				let timer = 0;
				const wait = () => {
					clearTimeout( timer );
					timer = setTimeout( () => {
						[ 'pointermove', 'keydown', 'scroll', 'touchstart' ].forEach( ( x ) => window.removeEventListener( x, wait ) );
						go();
					}, ( r.idle || 30 ) * 1000 );
				};
				[ 'pointermove', 'keydown', 'scroll', 'touchstart' ].forEach( ( x ) => window.addEventListener( x, wait, { passive: true } ) );
				wait();
			} else if ( r.on === 'leave' ) {
				// Only with a mouse: the pointer leaves the page by the top, towards the tabs and the address.
				if ( ! window.matchMedia( '(pointer: fine)' ).matches ) {
					return;
				}
				const out = ( e ) => {
					if ( ! e.relatedTarget && e.clientY <= 0 ) {
						document.removeEventListener( 'mouseout', out );
						go();
					}
				};
				setTimeout( () => document.addEventListener( 'mouseout', out ), 3000 ); // not as soon as the page opens
			} else {
				setTimeout( go, ( r.delay || 0 ) * 1000 );
			}
		}
	}

	const loggedIn = () => document.body.classList.contains( 'logged-in' );
	function safeQuery( selector ) {
		try {
			return document.querySelector( selector );
		} catch ( e ) {
			return null;
		}
	}
	function safeClosest( el, selector ) {
		try {
			return el.closest( selector );
		} catch ( e ) {
			return null;
		}
	}

	const notices = new Map();
	function wake( el ) {
		if ( ! notices.has( el ) ) {
			notices.set( el, new Notice( el ) );
		}
		return notices.get( el );
	}
	document.addEventListener( 'keydown', ( e ) => {
		if ( e.key === 'Escape' && stopping ) {
			stopping.close();
		}
	} );

	window.taseloNotices = {
		/** The panel's preview: shown at once, without its rules. */
		show( el ) {
			const n = wake( el );
			n.r = Object.assign( {}, n.r, { id: '' } );
			n.show( true );
			return n;
		},
	};

	function begin() {
		document.querySelectorAll( '.tsl-ntc:not(.tsl-ntc--here)[data-rules]' ).forEach( ( el ) => {
			const n = wake( el );
			if ( n.r.id ) {
				n.start();
			}
		} );
	}
	document.readyState === 'loading' ? document.addEventListener( 'DOMContentLoaded', begin ) : begin();

	/* The block and the shortcode: <tsl-popups>, a notice in the text. Its countdown runs. */
	if ( window.customElements && ! window.customElements.get( 'tsl-popups' ) ) {
		window.customElements.define( 'tsl-popups', class extends HTMLElement {
			connectedCallback() {
				this.querySelectorAll( '.tsl-ntc__clock' ).forEach( clock );
			}
		} );
	}
} )();
