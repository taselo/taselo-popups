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
 * - A popup takes the focus and gives it back; Escape closes; with "less movement" nothing moves by itself. While it
 *   is open over its veil, the page behind stays where it is.
 *
 * - Days of the week and hours are those of the site (taseloNoticeSite.tz), as a shop's opening hours are.
 * - A discount code is copied with one tap; an email address is sent to the site, and who has signed up does not
 *   see the notice again.
 * - How many times each notice is seen, clicked and closed goes back to the site, without saying who: not for who
 *   has logged in, and never from the panel's preview.
 *
 * The panel's preview shows a notice at once: window.taseloNotices.show( element ).
 *
 * An add-on, loaded before, leaves in window.taseloNoticeMore:
 *   pick   [ ( rules, element ) => false when it is not on this page at all, not even with a link ]
 *   start  [ ( rules, element ) => false when the notice is not for this visitor ], asked when the page opens
 *   show   [ ( rules, element ) => false, or a promise of it ], asked when it is about to show
 *   on     { moment: ( rules, element, go ) => calls go() when that moment comes }
 *   tell   [ ( body, id, form ) => adds to what goes back to the site; form when it is a sign-up ]
 * and listens to tsl-notice-in, tsl-notice-out, tsl-notice-joined (detail.answer: what the site said), and tsl-notice-here
 * for a card in the text. tsl-notice-closing comes before a notice goes: prevented, it stays. data-stay on a notice: how
 * many milliseconds its way out takes, when it is longer than the usual.
 */
( function () {
	'use strict';

	const KEY = 'taseloNotices';
	const words = window.taseloNoticeWords || {};
	const site = window.taseloNoticeSite || {};
	const more = Object.assign( { pick: [], start: [], show: [], on: {}, tell: [] }, window.taseloNoticeMore );
	const still = () => window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	const SCREENS = [ [ 'computer', '(min-width: 1025px)' ], [ 'tablet', '(min-width: 601px) and (max-width: 1024px)' ], [ 'phone', '(max-width: 600px)' ] ];
	// What the layouts are (Layouts::kinds), those of add-ons too: they stop the visitor, take the focus, move the page.
	const kinds = site.kinds || {};
	const STOPS = kinds.stops || [ 'popup', 'drawer', 'sheet', 'corner', 'door' ];
	const MODAL = kinds.modal || [ 'popup', 'drawer' ]; // they take the focus, and keep it inside until closed
	const DAY = 86400000;

	/* A bar at the top or the foot moves the page instead of covering it: the page gets room as tall as the bar. */
	const PUSH = kinds.push || { top: 'top', ticker: 'top', bottom: 'bottom' };
	const pushing = new Set(); // the notices open now
	let own = null; // the padding of the page, from its theme: the room of the bars is added to it
	/** Read without the bars: the theme may give another one on another width. */
	function ownRoom() {
		const body = document.body;
		const pushed = body.classList.contains( 'tsl-ntc-push' );
		const was = body.style.transition;
		if ( pushed ) {
			body.style.transition = 'none';
			body.classList.remove( 'tsl-ntc-push' );
		}
		const now = getComputedStyle( body );
		own = { top: now.paddingTop, bottom: now.paddingBottom };
		if ( pushed ) {
			body.classList.add( 'tsl-ntc-push' );
			void body.offsetHeight;
			body.style.transition = was;
		}
		body.style.setProperty( '--tsl-ntc-own-top', own.top );
		body.style.setProperty( '--tsl-ntc-own-bottom', own.bottom );
	}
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
		// What is not a bar keeps clear of the bars: a sign hangs under them, a card stands over them.
		pushing.forEach( ( n ) => {
			n.el.style.setProperty( '--ntc-under', room.top + 'px' );
			n.el.style.setProperty( '--ntc-over', room.bottom + 'px' );
		} );
		const body = document.body;
		own || ownRoom();
		body.classList.add( 'tsl-ntc-moves' ); // from now on the page moves smoothly, also when the bar goes
		body.classList.toggle( 'tsl-ntc-push', room.top > 0 || room.bottom > 0 );
		body.style.setProperty( '--tsl-ntc-top', room.top + 'px' );
		body.style.setProperty( '--tsl-ntc-bottom', room.bottom + 'px' );
		if ( above !== room.top ) {
			const root = document.documentElement;
			if ( ! above ) {
				scrollRoom = [ root.style.scrollPaddingTop, parseFloat( window.getComputedStyle( root ).scrollPaddingTop ) || 0 ];
			}
			above = room.top;
			root.style.scrollPaddingTop = above ? scrollRoom[ 1 ] + above + 'px' : scrollRoom[ 0 ];
			headers();
		}
	}
	let scrollRoom = [ '', 0 ]; // what the theme keeps free above a part reached with a link
	/* The header of a theme that stays at the top of the screen goes under the bars too, and a link to a part of the page stops below them. */
	const HEADERS = 'header, header *, nav, body > *, [class*="header"], [id*="header"], [class*="sticky"], [class*="navbar"]';
	const lowered = new Map(); // header => { own: its top, was: what its style said, put: what we wrote }
	let above = 0; // the room the bars take at the top
	let looking = 0;
	function headers() {
		looking = 0;
		const give = ( el, h ) => {
			if ( el.style.top === h.put ) { // changed since by the theme: it is not ours to put back
				el.style.setProperty( 'top', h.was[ 0 ], h.was[ 1 ] );
			}
			lowered.delete( el );
		};
		if ( ! above ) {
			lowered.forEach( ( h, el ) => give( el, h ) );
			return;
		}
		const bar = document.getElementById( 'wpadminbar' );
		const edge = bar && window.getComputedStyle( bar ).position === 'fixed' ? bar.offsetHeight : 0;
		document.querySelectorAll( HEADERS ).forEach( ( el ) => {
			if ( el === bar || el.closest( '#wpadminbar, .tsl-ntc-all, .tsl-ntc' ) ) {
				return;
			}
			const now = window.getComputedStyle( el );
			const stays = now.position === 'fixed' || now.position === 'sticky';
			const h = lowered.get( el );
			if ( h && ( ! stays || el.style.top !== h.put ) ) {
				give( el, h );
			} else if ( h ) {
				return;
			}
			const top = parseFloat( window.getComputedStyle( el ).top );
			if ( ! stays || ! ( top >= 0 && top <= edge + 1 ) || el.offsetWidth < window.innerWidth * 0.6 || ! el.offsetHeight || el.offsetHeight > window.innerHeight * 0.5 || [ ...lowered.keys() ].some( ( x ) => x.contains( el ) ) ) {
				return;
			}
			lowered.set( el, { own: top, was: [ el.style.getPropertyValue( 'top' ), el.style.getPropertyPriority( 'top' ) ], put: '' } );
		} );
		lowered.forEach( ( h, el ) => {
			el.style.setProperty( 'top', h.own + above + 'px', 'important' );
			h.put = el.style.top;
		} );
	}
	function lookAgain() {
		if ( above && ! looking ) {
			looking = setTimeout( headers, 120 ); // a header that holds on only once the page scrolls
		}
	}
	window.addEventListener( 'scroll', lookAgain, { passive: true } );

	/* What is measured again when a notice that is open changes: a bar that has become shorter, a sheet too tall for the screen. */
	const grown = window.ResizeObserver ? new ResizeObserver( ( list ) => {
		const open = new Set( [ ...pushing ].filter( ( n ) => list.some( ( x ) => n.box.contains( x.target ) ) ) );
		open.forEach( ( n ) => n.fit() );
		if ( [ ...open ].some( ( n ) => PUSH[ n.layout ] ) ) {
			push();
		}
	} ) : null;

	window.addEventListener( 'resize', () => {
		if ( pushing.size ) {
			ownRoom();
			pushing.forEach( ( n ) => n.fit() );
			lowered.forEach( ( h, el ) => el.style.setProperty( 'top', h.was[ 0 ], h.was[ 1 ] ) );
			lowered.clear(); // another width, perhaps another header
			push();
		}
		hold();
	}, { passive: true } );

	/* While a popup is open over its veil the page behind does not scroll, and nothing moves where the scrollbar was. */
	let held = null;
	function hold() {
		const n = stopping;
		const on = !! n && n.open && ! n.preview && MODAL.includes( n.layout ) && ! n.el.hasAttribute( 'data-clear' );
		if ( on === !! held ) {
			return;
		}
		const root = document.documentElement;
		const body = document.body;
		if ( ! on ) {
			held.at.style.overflow = held.overflow;
			body.style.paddingRight = held.pad;
			held = null;
			return;
		}
		const at = window.getComputedStyle( root ).overflowY === 'visible' ? body : root; // whichever of the two scrolls the page
		const bar = window.innerWidth - root.clientWidth;
		held = { at, overflow: at.style.overflow, pad: body.style.paddingRight };
		if ( bar > 0 ) {
			body.style.paddingRight = ( parseFloat( window.getComputedStyle( body ).paddingRight ) || 0 ) + bar + 'px';
		}
		at.style.setProperty( 'overflow', 'hidden', 'important' );
	}

	/*
	 * On a phone the WordPress bar of who has logged in scrolls away with the page (WordPress does not fix it there):
	 * a notice at the top follows it up, so no gap opens above. Only with that bar: visitors never run this.
	 */
	function wpbar() {
		const bar = document.getElementById( 'wpadminbar' );
		if ( ! bar || ! document.body.classList.contains( 'admin-bar' ) ) {
			return;
		}
		let waiting = false;
		const place = () => {
			waiting = false;
			const loose = 'fixed' !== window.getComputedStyle( bar ).position;
			document.documentElement.style.setProperty( '--tsl-wpbar', loose ? Math.max( 0, bar.offsetHeight - window.scrollY ) + 'px' : '' );
		};
		const soon = () => {
			if ( ! waiting ) {
				waiting = true;
				window.requestAnimationFrame( place );
			}
		};
		window.addEventListener( 'scroll', soon, { passive: true } );
		window.addEventListener( 'resize', soon, { passive: true } );
		place();
	}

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

	/**
	 * Its days, as the calendar of the site says them (as its hours and its countdown): from the first to the last, both
	 * included. Hours that go past midnight belong to the day they began: after midnight, the day is still the one before.
	 */
	function inItsDays( r ) {
		const now = siteNow();
		const d = new Date( Date.UTC( now.y, now.m - 1, now.d ) );
		const from = minutes( ( r.hours || [] )[ 0 ] );
		const to = minutes( ( r.hours || [] )[ 1 ] );
		if ( from !== null && to !== null && from > to && now.min < to ) {
			d.setUTCDate( d.getUTCDate() - 1 );
		}
		const today = d.toISOString().slice( 0, 10 );
		return ( ! r.from || today >= r.from ) && ( ! r.to || today <= r.to );
	}

	/** The date, the day of the week (1 Monday … 7 Sunday) and the minutes of the day, now, at the site. */
	function siteNow() {
		const d = new Date();
		try {
			if ( site.tz ) {
				const parts = Object.fromEntries( new Intl.DateTimeFormat( 'en-GB', { timeZone: site.tz, weekday: 'short', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' } ).formatToParts( d ).map( ( x ) => [ x.type, x.value ] ) );
				return { y: Number( parts.year ), m: Number( parts.month ), d: Number( parts.day ), day: [ 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun' ].indexOf( parts.weekday ) + 1, min: Number( parts.hour ) * 60 + Number( parts.minute ) };
			}
		} catch ( e ) {} // a time zone the browser does not know: the site's offset from UTC
		const at = new Date( d.getTime() + ( Number( site.off ) || 0 ) * 60000 );
		return { y: at.getUTCFullYear(), m: at.getUTCMonth() + 1, d: at.getUTCDate(), day: at.getUTCDay() || 7, min: at.getUTCHours() * 60 + at.getUTCMinutes() };
	}
	const minutes = ( hhmm ) => ( /^\d\d:\d\d$/.test( hhmm || '' ) ? Number( hhmm.slice( 0, 2 ) ) * 60 + Number( hhmm.slice( 3 ) ) : null );

	/** Its days of the week and its hours, at the site. From 22:00 to 02:00 goes past midnight, and counts for the day it began. */
	function inItsHours( r ) {
		const now = siteNow();
		const from = minutes( ( r.hours || [] )[ 0 ] );
		const to = minutes( ( r.hours || [] )[ 1 ] );
		let day = now.day;
		let open = true;
		if ( from !== null || to !== null ) {
			const a = from === null ? 0 : from;
			const b = to === null ? 1440 : to;
			if ( a < b ) {
				open = now.min >= a && now.min < b;
			} else if ( a > b ) {
				open = now.min >= a || now.min < b;
				if ( now.min < b ) {
					day = day === 1 ? 7 : day - 1; // after midnight: still the evening before
				}
			}
		}
		return open && ( ! r.days || r.days.indexOf( String( day ) ) > -1 );
	}

	/* What happens, back to the site: totals only, nobody named. -------------------------------- */
	function tell( r, what, placed ) {
		const rest = r.rest || site.rest; // a notice may come from another site
		if ( ! r.id || ! rest || loggedIn() ) {
			return;
		}
		const say = Object.assign( { notice: r.id, what }, placed ? { placed: true } : {} ); // placed: a card in the text
		more.tell.forEach( ( fn ) => fn( say, r.id ) );
		const body = JSON.stringify( say );
		try {
			if ( navigator.sendBeacon && navigator.sendBeacon( rest + 'tell', new Blob( [ body ], { type: 'application/json' } ) ) ) {
				return;
			}
		} catch ( e ) {}
		fetch( rest + 'tell', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body, keepalive: true } ).catch( () => {} );
	}

	/** Closed before, and still to stay away? 'sign' when it waits in its sign. */
	function away( r ) {
		const was = memory.get( r.id );
		if ( ! was ) {
			return false;
		}
		if ( was.joined ) {
			return true; // signed up: it does not ask again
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
		// The numbers large, what they count small after them: 3 days 06 h 25 m 08 s.
		const part = () => {
			const span = document.createElement( 'span' );
			const unit = document.createElement( 'i' );
			span.append( document.createTextNode( '' ), unit );
			out.append( span );
			return { span, unit };
		};
		out.textContent = '';
		const parts = [ part(), part(), part(), part() ];
		const put = ( i, number, unit ) => {
			parts[ i ].span.firstChild.data = number;
			parts[ i ].unit.textContent = unit;
		};
		const two = ( n ) => String( n ).padStart( 2, '0' );
		const tick = () => {
			const left = Math.max( 0, Math.floor( ( at - Date.now() ) / 1000 ) );
			if ( ! left ) {
				el.hidden = true;
				return;
			}
			const days = Math.floor( left / 86400 );
			parts[ 0 ].span.hidden = ! days;
			put( 0, days, days === 1 ? words.day || 'day' : words.days || 'days' );
			put( 1, two( Math.floor( ( left % 86400 ) / 3600 ) ), words.h || 'h' );
			put( 2, two( Math.floor( ( left % 3600 ) / 60 ) ), words.m || 'm' );
			put( 3, two( left % 60 ), words.s || 's' );
			setTimeout( tick, 1000 - ( Date.now() % 1000 ) );
		};
		tick();
	}

	/* One notice -------------------------------------------------------------------------------- */
	let stopping = null; // the notice that stops the visitor, while it is open
	const waiting = []; // notices that stop the visitor and came while another was open: they wait for the next page

	/** The small signs, one over the other, with no gap and none on top of another. */
	function signs() {
		[ ...document.querySelectorAll( '.tsl-ntc__sign:not([hidden])' ) ].filter( ( x ) => ! x.tslGoes ).forEach( ( x, i ) => x.style.setProperty( '--at', String( i ) ) );
	}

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
					tell( this.r, 'clicked' );
					this.close( true ); // gone where it leads: not to come back as if never seen
				} else if ( e.target.closest( '[data-copy]' ) ) {
					tell( this.r, 'clicked' );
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
				if ( stopping ) {
					return; // it waits for an answer, and stays
				}
			}
			if ( this.stops ) {
				stopping = this;
			}
			this.open = true;
			this.been = true;
			this.hideSign();
			film( this.el );
			this.el.hidden = false;
			if ( ! this.told ) {
				this.told = true;
				tell( this.r, 'seen' );
			}
			const popup = MODAL.includes( this.layout );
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
				this.aim();
				const kept = this.el.classList.contains( 'is-in' ); // in the panel: changed in its place, not arriving
				this.el.classList.add( 'is-in' );
				this.el.dispatchEvent( new CustomEvent( 'tsl-notice-in', { bubbles: true, detail: { layout: this.layout, kept, asked: !! by && ! this.preview } } ) ); // for the layouts of add-ons
				pushing.add( this );
				this.fit();
				push();
				hold();
				if ( grown ) {
					grown.observe( this.box );
					[ ...this.box.children ].forEach( ( x ) => grown.observe( x ) );
				}
				if ( popup && ! this.preview ) {
					this.box.focus( { preventScroll: true } ); // the notice itself: no ring on a button nobody reached, no keyboard up on a phone
				}
			};
			requestAnimationFrame( go );
			setTimeout( go, 50 );
		}

		/** Closed by the visitor. went: through its button, to where it leads. aside: only out of the way for now, nothing to remember. */
		close( went, aside ) {
			if ( ! this.open || ! this.el.dispatchEvent( new CustomEvent( 'tsl-notice-closing', { bubbles: true, cancelable: true, detail: { layout: this.layout, went: !! went, aside: !! aside } } ) ) ) {
				return; // an add-on keeps it open: a question still to answer
			}
			this.open = false;
			if ( ! went ) {
				tell( this.r, 'closed' );
			}
			this.el.classList.remove( 'is-in' );
			this.aim( false );
			this.el.dispatchEvent( new CustomEvent( 'tsl-notice-out', { bubbles: true, detail: { layout: this.layout, went: !! went, aside: !! aside } } ) );
			pushing.delete( this );
			if ( grown ) {
				grown.unobserve( this.box );
				[ ...this.box.children ].forEach( ( x ) => grown.unobserve( x ) );
			}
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
			still() ? end() : setTimeout( end, Math.max( 560, parseInt( this.el.getAttribute( 'data-stay' ), 10 ) || 0 ) ); // data-stay: of a layout that takes longer to go
			const joined = !! ( this.r.id && ( memory.get( this.r.id ) || {} ).joined );
			if ( this.r.id && this.r.again !== 'page' && ! joined && ! aside ) {
				memory.set( this.r.id, { at: Date.now() } );
			}
			if ( this.r.again === 'sign' && ! went && ! joined ) {
				this.showSign();
			}
			if ( this.back && this.back.isConnected && this.el.contains( document.activeElement ) ) {
				this.back.focus( { preventScroll: true } );
			}
			this.back = null;
			if ( stopping === this ) {
				stopping = null;
			}
			hold();
		}

		/**
		 * A Hint stands beside the part of the page it points at, below it or, without room there, above; it follows
		 * the part as the page scrolls, and waits out of sight while the part is off the screen. Where the page does
		 * not have the part, it stands in the corner. on false: it stops following.
		 */
		aim( on = true ) {
			if ( ! on || this.layout !== 'hint' ) {
				if ( this.follow ) {
					window.removeEventListener( 'scroll', this.follow );
					window.removeEventListener( 'resize', this.follow );
					this.follow = null;
				}
				if ( on ) {
					this.el.classList.remove( 'is-loose', 'is-away' ); // another layout on this screen
				}
				return;
			}
			const part = this.el.getAttribute( 'data-at' ) && safeQuery( this.el.getAttribute( 'data-at' ) );
			const place = () => {
				waiting = false;
				const r = part && part.isConnected ? boundsOf( part ) : null;
				const loose = ! r || ( ! r.width && ! r.height );
				this.el.classList.toggle( 'is-loose', loose );
				if ( loose ) {
					return;
				}
				const vw = document.documentElement.clientWidth;
				const vh = window.innerHeight;
				const box = this.el.getBoundingClientRect();
				const gap = 12;
				const above = r.bottom + gap + box.height > vh - 8 && r.top - gap - box.height >= 8;
				const x = Math.min( Math.max( 12, r.left + r.width / 2 - box.width / 2 ), Math.max( 12, vw - box.width - 12 ) );
				const tip = Math.min( Math.max( 18, r.left + r.width / 2 - x ), box.width - 18 );
				this.el.toggleAttribute( 'data-above', above );
				this.el.classList.toggle( 'is-away', r.bottom < 0 || r.top > vh );
				this.el.style.setProperty( '--hint-x', Math.round( x ) + 'px' );
				this.el.style.setProperty( '--hint-y', Math.round( above ? r.top - gap - box.height : r.bottom + gap ) + 'px' );
				this.el.style.setProperty( '--hint-tip', Math.round( tip ) + 'px' );
			};
			let waiting = false;
			if ( ! this.follow ) {
				this.follow = () => {
					if ( ! waiting ) {
						waiting = true;
						window.requestAnimationFrame( () => ( this.layout === 'hint' ? place() : this.aim() ) );
					}
				};
				window.addEventListener( 'scroll', this.follow, { passive: true } );
				window.addEventListener( 'resize', this.follow, { passive: true } );
			}
			place();
		}

		/** What depends on its size: a sheet taller than the screen scrolls with the finger, a door sign with no room under it keeps its button inside. */
		fit() {
			const layout = this.layout;
			this.el.classList.toggle( 'is-tall', layout === 'sheet' && this.box.scrollHeight > this.box.clientHeight + 1 );
			this.el.classList.remove( 'is-low' );
			if ( layout === 'door' ) {
				this.el.classList.toggle( 'is-low', this.el.offsetTop + this.box.offsetTop + this.box.offsetHeight + 64 > window.innerHeight );
			}
		}

		showSign() {
			if ( ! this.sign ) {
				return;
			}
			this.sign.hidden = false;
			this.sign.tslGoes = false;
			signs();
			void this.sign.offsetWidth;
			requestAnimationFrame( () => this.sign.classList.add( 'is-in' ) );
		}

		hideSign() {
			if ( this.sign && ! this.sign.hidden ) {
				this.sign.classList.remove( 'is-in' );
				this.sign.tslGoes = true;
				signs();
				setTimeout( () => ( this.sign.hidden = ! this.sign.classList.contains( 'is-in' ) ), still() ? 0 : 450 );
			}
		}

		keys( e ) {
			if ( e.key === 'Escape' && this.open ) {
				e.stopPropagation();
				this.close();
				return;
			}
			if ( e.key !== 'Tab' || ! MODAL.includes( this.layout ) ) {
				return;
			}
			// In a popup the focus goes round inside it.
			const all = [ ...this.box.querySelectorAll( 'a[href], button, input, select, textarea, iframe, [tabindex]:not([tabindex="-1"])' ) ].filter( ( x ) => x.tabIndex >= 0 && x.getClientRects().length && ! x.disabled && ! x.closest( '[inert]' ) ); // not the field only machines fill in
			if ( ! all.length ) {
				e.preventDefault();
				return;
			}
			const first = all[ 0 ];
			const last = all[ all.length - 1 ];
			const at = document.activeElement; // the notice itself, or the thanks: the next one is found from where it is
			if ( e.shiftKey && ( at === this.box || ! all.some( ( x ) => x !== at && at.compareDocumentPosition( x ) & Node.DOCUMENT_POSITION_PRECEDING ) ) ) {
				e.preventDefault();
				last.focus();
			} else if ( ! e.shiftKey && ( at === last || ! all.some( ( x ) => at.compareDocumentPosition( x ) & Node.DOCUMENT_POSITION_FOLLOWING ) ) ) {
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
			const done = ( e ) => {
				if ( from === null ) {
					return;
				}
				from = null;
				this.el.classList.remove( 'is-pulled' );
				if ( e.type === 'pointerup' && y > Math.min( 120, this.box.offsetHeight * 0.3 ) ) {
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
					const mine = a && ( a.getAttribute( 'href' ) === '#' + r.id || ( a.hash === '#' + r.id && a.origin === location.origin && a.pathname === location.pathname && a.search === location.search ) ); // also with the whole address of this page before it
					const part = ( r.on === 'click' && r.target && safeClosest( e.target, r.target ) ) || ( r.links && safeClosest( e.target, r.links ) ); // links: of the plugin it was copied from
					if ( ( mine || part ) && ! this.el.contains( e.target ) ) {
						e.preventDefault();
						this.show( true );
					}
				} );
				const asked = () => window.location.hash === '#' + r.id && this.show( true );
				window.addEventListener( 'hashchange', asked );
				asked();
			}
			if ( more.start.some( ( fn ) => fn( r, this.el ) === false ) ) {
				return;
			}
			if ( r.on === 'click' || ! inItsDays( r ) || ! inItsHours( r ) || ( r.who === 'in' && ! loggedIn() ) || ( r.who === 'out' && loggedIn() ) ) {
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
			photosSoon( this.el );
			const go = async () => {
				if ( this.been || away( r ) ) {
					return true; // opened with a link before its moment came: closed, or signed up, it does not come again by itself
				}
				if ( more.show.length && ( await Promise.all( more.show.map( ( fn ) => fn( r, this.el ) ) ) ).includes( false ) ) {
					return false;
				}
				this.show();
				return true;
			};
			if ( more.on[ r.on ] ) {
				more.on[ r.on ]( r, this.el, go );
			} else if ( r.on === 'scroll' ) {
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
				}, { threshold: Math.min( 0.25, 0.25 * window.innerHeight / Math.max( 1, part.getBoundingClientRect().height ) ) } ); // a part of it, but never more than a screen can hold: a tall one would never be seen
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
				const out = async ( e ) => {
					if ( ! e.relatedTarget && e.clientY <= 0 ) {
						document.removeEventListener( 'mouseout', out );
						if ( ! await go() ) {
							document.addEventListener( 'mouseout', out ); // not now (an add-on said so): perhaps the next time
						}
					}
				};
				setTimeout( () => document.addEventListener( 'mouseout', out ), 3000 ); // not as soon as the page opens
			} else {
				setTimeout( go, ( r.delay || 0 ) * 1000 );
			}
		}
	}

	/** The video of a notice, from YouTube: only once the notice is there to be seen. */
	function film( el ) {
		const video = el.querySelector( '.tsl-ntc__video[data-video]' );
		if ( ! video || video.firstChild ) {
			return;
		}
		const frame = document.createElement( 'iframe' );
		frame.src = video.getAttribute( 'data-video' );
		frame.title = video.getAttribute( 'data-title' ) || words.video || 'Video';
		frame.allow = 'accelerometer; encrypted-media; gyroscope; picture-in-picture; fullscreen';
		frame.loading = 'lazy';
		frame.referrerPolicy = 'strict-origin-when-cross-origin'; // YouTube needs to know the site, even where the page sends no referrer
		video.append( frame );
	}

	const loggedIn = () => document.body.classList.contains( 'logged-in' );
	/** Where a part is: for a heading or a paragraph where its words are, not the empty width beside them. */
	function boundsOf( part ) {
		if ( part.matches( 'h1, h2, h3, h4, h5, h6, p, li' ) && part.textContent.trim() ) {
			const words = document.createRange();
			words.selectNodeContents( part );
			const r = words.getBoundingClientRect();
			if ( r.width && r.height ) {
				return r;
			}
		}
		return part.getBoundingClientRect();
	}

	/** The part of the page a rule names: the one that is seen, where a menu is there twice, for a wide and a narrow screen. */
	function safeQuery( selector ) {
		try {
			const all = [ ...document.querySelectorAll( selector ) ].filter( ( x ) => ! x.closest( '.tsl-ntc' ) );
			return all.find( ( x ) => x.getClientRects().length ) || all[ 0 ] || null;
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

	/* A heading of a notice is written as the headings of the site are: their typeface and weight, read from the page. */
	let dressed = false;
	function dress() {
		if ( dressed ) {
			return;
		}
		dressed = true;
		const h = document.createElement( 'h2' );
		h.style.cssText = 'position:absolute;visibility:hidden';
		h.textContent = 'a';
		document.body.append( h );
		const look = window.getComputedStyle( h );
		document.documentElement.style.setProperty( '--tsl-ntc-head', look.fontFamily );
		document.documentElement.style.setProperty( '--tsl-ntc-head-weight', look.fontWeight );
		h.remove();
	}

	const notices = new Map();
	function wake( el ) {
		dress();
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

	/* A discount code, copied with one tap. ------------------------------------------------------- */
	async function copy( button ) {
		const code = button.getAttribute( 'data-copy' ) || '';
		let done = true;
		try {
			await navigator.clipboard.writeText( code );
		} catch ( e ) {
			// Without the clipboard of the browser: the code, selected, for the visitor to copy.
			const range = document.createRange();
			range.selectNodeContents( button.querySelector( 'b' ) || button );
			const sel = window.getSelection();
			sel.removeAllRanges();
			sel.addRange( range );
			try {
				done = document.execCommand( 'copy' );
			} catch ( e2 ) {
				done = false;
			}
		}
		if ( ! done ) {
			return; // it stays selected, ready to copy by hand: nothing says it was copied
		}
		const label = button.querySelector( '.tsl-ntc__copied' );
		const said = button.parentNode.querySelector( '.tsl-ntc__said' );
		button.classList.add( 'is-copied' );
		if ( label ) {
			label.textContent = words.copied || 'Copied';
		}
		if ( said ) {
			said.textContent = words.saidCopied || 'Copied';
		}
		clearTimeout( button.tslTimer );
		button.tslTimer = setTimeout( () => {
			button.classList.remove( 'is-copied' );
			if ( label ) {
				label.textContent = words.copy || 'Copy';
			}
			if ( said ) {
				said.textContent = '';
			}
		}, 2400 );
	}
	document.addEventListener( 'click', ( e ) => {
		const button = e.target.closest && e.target.closest( '.tsl-ntc [data-copy]' );
		if ( button ) {
			e.preventDefault();
			copy( button );
		}
	} );

	/** Signed up: the thanks in place of the form, and the gift, which was not in the page before. */
	function thank( form, answer, quiet ) {
		const el = form.closest( '.tsl-ntc' );
		const said = form.querySelector( '.tsl-ntc__said' );
		const thanks = form.querySelector( '.tsl-ntc__thanks' );
		[ ...form.children ].forEach( ( x ) => x !== thanks && x !== said && ( x.hidden = true ) );
		thanks.hidden = false; // focused just below, so it is read out too
		if ( answer.sent ) {
			const sent = document.createElement( 'span' );
			sent.className = 'tsl-ntc__sent';
			sent.textContent = answer.sent;
			thanks.append( ' ', sent );
		}
		if ( answer.gift ) {
			form.insertAdjacentHTML( 'afterend', answer.gift );
			const text = el.querySelector( '.tsl-ntc__text' );
			if ( text ) {
				text.hidden = true; // it asked to sign up
			}
			if ( notices.has( el ) ) {
				el.dispatchEvent( new CustomEvent( 'tsl-notice-gift', { bubbles: true, detail: { layout: notices.get( el ).layout } } ) ); // a layout that does something with a code finds it now
			}
		}
		if ( ! quiet ) {
			thanks.setAttribute( 'tabindex', '-1' );
			thanks.focus( { preventScroll: true } );
		}
	}
	/** In the panel nothing is sent: the notice carries what the site would answer. */
	function sampleGift( form ) {
		const sample = form.querySelector( 'template[data-gift]' );
		return sample ? JSON.parse( sample.getAttribute( 'data-gift' ) ) : {};
	}

	/* An email address, sent to the site. ------------------------------------------------------ */
	document.addEventListener( 'submit', async ( e ) => {
		const form = e.target.closest && e.target.closest( '.tsl-ntc form[data-join]' );
		if ( ! form ) {
			return;
		}
		e.preventDefault();
		const said = form.querySelector( '.tsl-ntc__said' );
		const from = form.closest( '.tsl-ntc' );
		const own = ( notices.has( from ) && notices.get( from ).r ) || {};
		const rest = own.rest || site.rest;
		const email = form.elements.email;
		const agree = form.elements.agree;
		const say = ( text, field ) => {
			said.textContent = text;
			[ email, agree ].forEach( ( x ) => x && x.removeAttribute( 'aria-invalid' ) );
			if ( field ) {
				field.setAttribute( 'aria-invalid', 'true' );
				field.setAttribute( 'aria-describedby', said.id );
				field.focus();
			}
		};
		if ( ! email.value.trim() || ! email.checkValidity() ) {
			return say( words.email || 'Write your email address.', email );
		}
		if ( ! agree.checked ) {
			return say( words.agree || 'Tick the box to agree first.', agree );
		}
		if ( form.classList.contains( 'is-busy' ) || ! rest ) {
			return;
		}
		form.classList.add( 'is-busy' );
		say( '' );
		const id = own.id || form.getAttribute( 'data-join' );
		const extra = {};
		more.tell.forEach( ( fn ) => fn( extra, id, form ) );
		try {
			await new Promise( ( done ) => setTimeout( done, Math.max( 0, 2100 - performance.now() ) ) ); // the site takes a form filled in less than two seconds for a machine
			// In the panel's preview nothing is sent: it only shows what visitors see once signed up.
			const r = id === 'preview' ? { ok: true, json: async () => ( {} ) } : await fetch( rest + 'join', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify( Object.assign( extra, {
				notice: id,
				email: email.value.trim(),
				name: form.elements.name ? form.elements.name.value.trim() : '',
				agree: true,
				website: form.elements.website ? form.elements.website.value : '',
				page: location.href,
				took: Math.round( performance.now() ),
				in: loggedIn(), // the shop trying its own form: kept, not counted
				lang: form.getAttribute( 'data-lang' ) || '',
			} ) ) } );
			const answer = await r.json().catch( () => ( {} ) );
			if ( ! r.ok ) {
				throw Object.assign( new Error( 'refused' ), { said: /^taselo_/.test( answer.code || '' ) ? answer.message : '' } ); // WordPress's own refusals say nothing to a visitor
			}
			thank( form, id === 'preview' ? sampleGift( form ) : answer );
			if ( id && id !== 'preview' ) {
				memory.set( id, { at: Date.now(), joined: true } );
				form.dispatchEvent( new CustomEvent( 'tsl-notice-joined', { bubbles: true, detail: { id, answer } } ) );
			}
		} catch ( err ) {
			say( err.said || words.wrong || 'It did not work. Try again.' );
		} finally {
			form.classList.remove( 'is-busy' );
		}
	} );

	window.taseloNotices = {
		/** The panel's preview: shown at once, without its rules. */
		show( el ) {
			const n = wake( el );
			n.r = Object.assign( {}, n.r, { id: '' } );
			n.preview = true; // in the panel the focus stays where the shop owner is typing
			n.show( true );
			return n;
		},
		/** Closed: for the layouts of add-ons. by itself: it went on its own, not closed by the visitor (not counted). aside: it may come back on this page. */
		close( el, byItself, aside ) {
			if ( notices.has( el ) ) {
				notices.get( el ).close( !! byItself, !! aside );
			}
		},
		/** The panel's preview: as it is once signed up. */
		thank( el ) {
			const form = el.querySelector( 'form[data-join]' );
			if ( form ) {
				thank( form, sampleGift( form ), true );
			}
		},
		/** Something the visitor did in a part an add-on put there ('clicked'), counted with the rest. */
		told( el, what ) {
			tell( notices.has( el ) ? notices.get( el ).r : JSON.parse( el.getAttribute( 'data-rules' ) || '{}' ), what ); // a card in the text stays one
		},
		/** Opened, as a link to it does. */
		open( el ) {
			wake( el ).show( true );
		},
		/** A notice written in the page after it was read: from now on it follows its rules. */
		start( el ) {
			if ( ! notices.has( el ) ) {
				begin( [ el ] );
			}
		},
	};

	/** The photos of a notice that will come: once the page itself has loaded, so they are there when it arrives. */
	function photosSoon( el ) {
		const get = () => ( window.requestIdleCallback || setTimeout )( () => el.querySelectorAll( 'img[loading="lazy"]' ).forEach( ( img ) => { img.loading = 'eager'; } ) );
		document.readyState === 'complete' ? get() : window.addEventListener( 'load', get, { once: true } );
	}

	function begin( list ) {
		list.forEach( ( el ) => {
			if ( notices.has( el ) ) {
				return;
			}
			const n = wake( el );
			try {
				if ( n.r.id && ! more.pick.some( ( fn ) => fn( n.r, el ) === false ) ) {
					n.start();
				}
			} catch ( e ) {
				console.error( e ); // one that cannot start does not stop the others
			}
		} );
	}
	const all = () => {
		wpbar();
		begin( document.querySelectorAll( '.tsl-ntc:not(.tsl-ntc--here)[data-rules]' ) );
	};
	document.readyState === 'loading' ? document.addEventListener( 'DOMContentLoaded', all ) : all();

	/** A card in the text counts as the others do: once when it is seen, and at each click. */
	function counted( el ) {
		let r = {};
		try {
			r = JSON.parse( el.dataset.rules || '{}' );
		} catch ( e ) {}
		if ( ! r.id || el.tslCounted ) {
			return;
		}
		el.tslCounted = true;
		el.addEventListener( 'click', ( e ) => e.target.closest( '[data-go], [data-copy]' ) && tell( r, 'clicked', true ) );
		if ( window.IntersectionObserver ) {
			const eye = new IntersectionObserver( ( all ) => {
				if ( all.some( ( x ) => x.isIntersecting ) ) {
					eye.disconnect();
					tell( r, 'seen', true );
				}
			}, { threshold: 0.4 } );
			eye.observe( el );
		}
	}

	/* The block and the shortcode: <tsl-popups>, a notice in the text. Its countdown runs, its video is there. */
	if ( window.customElements && ! window.customElements.get( 'tsl-popups' ) ) {
		window.customElements.define( 'tsl-popups', class extends HTMLElement {
			connectedCallback() {
				dress();
				this.querySelectorAll( '.tsl-ntc__clock' ).forEach( clock );
				this.querySelectorAll( '.tsl-ntc' ).forEach( ( el ) => {
					film( el );
					counted( el );
					el.dispatchEvent( new CustomEvent( 'tsl-notice-here', { bubbles: true } ) ); // for the parts of add-ons
				} );
			}
		} );
	}
} )();
