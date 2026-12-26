/**
 * The panel of taselo.popups: the notice on a real page of the site, its words, its rules, few and clear choices.
 *
 * - Every change is saved by itself as a draft, and can be undone (Ctrl/Cmd + Z).
 * - The preview is the home page of the site at the real size of a computer, tablet or phone, with the notice on it.
 * - The options come from the product (Plugin.php: all_options), declared once for block and panel.
 *
 * Its common parts are the panel every Taselo plugin shares (shared/js/tsl-panel.js, shared/css/tsl-panel.css). No build step.
 */
( function () {
	'use strict';

	const D = window.taseloEditor;
	const root = document.querySelector( '[data-tsl-editor]' );
	if ( ! D || ! root ) {
		return;
	}
	// The panel every Taselo plugin shares (shared/js/tsl-panel.js): helpers, messages, windows, menus, the frame.
	const P = window.TaseloPanel( { D, root, key: 'taseloPopups', watch: ( fn ) => watchers.push( fn ), icons: {
		mail: 'M3 6h18v12H3zM3 7l9 6 9-6',
		numbers: 'M5 20V11M12 20V5M19 20v-6',
	} } );
	const { api, t, speak, clone, plain, h, icon, btn, iconBtn, store, toasts, toast, fail, ask, askText, closeActions, menuToggle, finder, wideBtn, backBtn, drawExpanded, height, railBtn, showRail, fold } = P;
	let uid = 0;

	const params = new URLSearchParams( location.search );
	const addressOf = ( id ) => location.pathname + '?page=taselo-popups' + ( id ? '&collection=' + encodeURIComponent( id ) : '' );

	/* What a new notice can start from: words to change, and the layouts, colours and rules that suit them. --- */
	const inDays = ( n ) => {
		const d = new Date( Date.now() + n * 864e5 );
		return d.getFullYear() + '-' + String( d.getMonth() + 1 ).padStart( 2, '0' ) + '-' + String( d.getDate() ).padStart( 2, '0' );
	};
	const ALL = ( key ) => ( { layout: key, layout_tablet: key, layout_phone: key } );
	const BIG = ALL( 'popup' ); // on a phone, opening at once, a popup comes up as a sheet by itself (Plugin::screens)
	const STARTS = [
		{ key: 'sale', name: t( 'Sale with a countdown' ), when: t( 'Popup, when the page opens' ), data: { ...BIG, title: t( 'Winter sale' ), text: t( 'Up to 40% off, this week only.' ), button: t( 'Shop the sale' ), until: inDays( 7 ), until_words: t( 'Ends in' ), on: 'load', delay: 3, again: 'day', bg: '#111827', accent: '#f43f5e', radius: 20 } },
		{ key: 'welcome', name: t( 'Welcome code' ), when: t( 'Popup, after a few seconds' ), data: { ...BIG, title: t( '10% off your first order' ), text: t( 'Copy the code and use it at the checkout.' ), code: 'WELCOME10', code_words: t( 'Your code' ), on: 'load', delay: 6, again: 'week', bg: '#fef3c7', accent: '#92400e', radius: 24, buttons: 'soft' } },
		{ key: 'signup', name: t( 'Email sign-up' ), when: t( 'Popup, halfway down the page' ), data: { ...BIG, title: t( 'Join our letter' ), text: t( 'News, offers and what is new in the shop. Once a month, no more.' ), signup: true, signup_button: t( 'Sign up' ), on: 'scroll', scroll: 50, again: 'week', bg: '#0f766e', accent: '#fde68a', radius: 18 } },
		{ key: 'delivery', name: t( 'Free delivery' ), when: t( 'Bar at the top, always' ), data: { ...ALL( 'top' ), title: t( 'Free delivery' ), text: t( 'On every order over £50.' ), on: 'load', delay: 0, again: 'week', bg: '#14532d', accent: '#bbf7d0', buttons: 'soft' } },
		{ key: 'open', name: t( 'Open now' ), when: t( 'Door sign, only in opening hours' ), data: { ...ALL( 'door' ), title: t( 'Open' ), text: t( 'Come in: we are open until 6 pm.' ), weekdays: '123456', hours_from: '09:00', hours_to: '18:00', on: 'load', delay: 1, again: 'sign', bg: '#fffbeb', accent: '#b45309' } },
		{ key: 'closed', name: t( 'Closed for the holidays' ), when: t( 'Door sign, on the days you choose' ), data: { ...ALL( 'door' ), title: t( 'Closed' ), text: t( 'We are closed from 24 to 27 December. Orders leave again on the 28th.' ), on: 'load', delay: 1, again: 'sign', bg: '#ffffff', accent: '#0a0a0a' } },
		{ key: 'order', name: t( 'Order by 2 pm' ), when: t( 'Bar at the foot, weekday mornings' ), data: { ...ALL( 'bottom' ), title: t( 'Order by 2 pm' ), text: t( 'and it leaves today.' ), weekdays: '12345', hours_from: '06:00', hours_to: '14:00', on: 'load', delay: 2, again: 'day', bg: '#1e3a8a', accent: '#fbbf24', buttons: 'soft' } },
		{ key: 'new', name: t( 'New in' ), when: t( 'Corner card, after a few seconds' ), data: { ...ALL( 'corner' ), title: t( 'New in the shop' ), text: t( 'The spring collection has arrived.' ), button: t( 'Have a look' ), on: 'load', delay: 5, again: 'week', bg: '#ffffff', accent: '#0a0a0a', radius: 12, buttons: 'square' } },
		{ key: 'event', name: t( 'Event' ), when: t( 'Popup, with the days to go' ), data: { ...BIG, title: t( 'Workshop on Saturday' ), text: t( 'Two hours, all materials included. Ten places.' ), button: t( 'Book a place' ), until: inDays( 14 ), until_words: t( 'Starts in' ), on: 'load', delay: 4, again: 'week', bg: '#3b0764', accent: '#f0abfc', radius: 22 } },
		{ key: 'leave', name: t( 'Before you go' ), when: t( 'Popup, when the visitor is about to leave' ), data: { ...BIG, title: t( 'Before you go' ), text: t( 'Here is 5% off, for today only.' ), code: 'STAY5', code_words: t( 'Your code' ), on: 'leave', again: 'day', bg: '#0a0a0a', accent: '#facc15', radius: 16 } },
		{ key: 'ticker', name: t( 'News in a line' ), when: t( 'Ticker at the top, always' ), data: { ...ALL( 'ticker' ), text: t( 'Gift cards are here · Free delivery over £50 · Open on Sunday from 10 to 4' ), on: 'load', delay: 0, again: 'day', bg: '#f59e0b', accent: '#0a0a0a', speed: 'normal' } },
		{ key: 'help', name: t( 'Need a hand?' ), when: t( 'Floating, when the visitor stops' ), data: { ...ALL( 'floating' ), title: t( 'Need a hand?' ), text: t( 'Call or write to us: we answer within the day.' ), button: t( 'Contact us' ), on: 'idle', idle: 30, again: 'day', bg: '#2563eb', accent: '#ffffff' } },
	];

	/* Drawings of the layouts: a page, and the notice on it. */
	const PAGE = '<rect width="96" height="60" rx="4" opacity=".14"/>';
	const ART = {
		popup: PAGE + '<rect width="96" height="60" rx="4" opacity=".22"/><rect x="28" y="13" width="40" height="34" rx="4"/>',
		top: PAGE + '<rect width="96" height="11" rx="2"/>',
		bottom: PAGE + '<rect y="49" width="96" height="11" rx="2"/>',
		floating: PAGE + '<rect x="20" y="43" width="56" height="11" rx="5.5"/>',
		corner: PAGE + '<rect x="56" y="30" width="34" height="24" rx="4"/>',
		drawer: PAGE + '<rect width="96" height="60" rx="4" opacity=".22"/><path d="M62 0h30a4 4 0 0 1 4 4v52a4 4 0 0 1-4 4H62z"/>',
		hint: PAGE + '<rect x="14" y="10" width="26" height="9" rx="2" opacity=".45"/><path d="M27 24l5 6H54a4 4 0 0 1 4 4v14a4 4 0 0 1-4 4H14a4 4 0 0 1-4-4V34a4 4 0 0 1 4-4h8z"/>',
		sheet: PAGE + '<path d="M22 30a6 6 0 0 1 6-6h40a6 6 0 0 1 6 6v30H22z"/>',
		ticker: PAGE + '<rect width="96" height="11" rx="2"/><path d="M62 30H34m7-6-7 6 7 6" fill="none" stroke="currentColor" stroke-width="3"/>',
		door: PAGE + '<path d="M48 3 36 16M48 3l12 13" fill="none" stroke="currentColor" stroke-width="2"/><rect x="29" y="16" width="38" height="24" rx="3"/>',
		none: PAGE + '<path d="M36 18l24 24M60 18 36 42" fill="none" stroke="currentColor" stroke-width="3"/>',
	};
	function drawing( key ) {
		const box = h( 'span', { class: 'tsl-s-art' } );
		const own = ( D.layouts.find( ( l ) => l.key === key ) || {} ).art;
		box.innerHTML = '<svg viewBox="0 0 96 60" aria-hidden="true" focusable="false" style="fill:currentColor">' + ( ART[ key ] || own || ART.popup ) + '</svg>';
		return box;
	}
	/** A notice drawn small, in its colours: for the list of notices and the starts. */
	function sceneOf( layout, look ) {
		const box = h( 'span', { class: 'tsl-p-scene', 'aria-hidden': 'true' }, drawing( layout || 'popup' ) );
		box.style.setProperty( '--c', ( look && look.bg ) || D.defaults.bg || '#0a0a0a' );
		return box;
	}
	/** White or black, whichever reads better on a colour: as the notice itself does. */
	const inkOn = ( hex ) => {
		const n = parseInt( String( hex || '#0a0a0a' ).replace( '#', '' ).padEnd( 6, '0' ).slice( 0, 6 ), 16 );
		const lin = ( c ) => ( c /= 255 ) <= 0.03928 ? c / 12.92 : Math.pow( ( c + 0.055 ) / 1.055, 2.4 );
		const l = 0.2126 * lin( n >> 16 ) + 0.7152 * lin( ( n >> 8 ) & 255 ) + 0.0722 * lin( n & 255 );
		return l > 0.36 ? '#0a0a0a' : '#ffffff';
	};
	/** An example drawn small, as it will look: a page, and the notice on it with its words, colours and parts. */
	function exampleOf( d ) {
		const slim = [ 'top', 'bottom', 'ticker', 'floating' ].includes( d.layout );
		const parts = [
			d.title ? h( 'b', { text: d.title } ) : null,
			h( 'i', { text: slim ? String( d.text || '' ).split( ' · ' )[ 0 ] : d.text } ),
		];
		if ( ! slim ) {
			if ( d.until ) {
				parts.push( h( 'span', { class: 'tsl-p-ex__clock' }, ...[ '6', '23', '59' ].map( ( x ) => h( 'u', { text: x } ) ) ) );
			}
			if ( d.code ) {
				parts.push( h( 'span', { class: 'tsl-p-ex__code', text: d.code } ) );
			}
			if ( d.signup ) {
				parts.push( h( 'span', { class: 'tsl-p-ex__field' } ) );
			}
		}
		if ( d.button || d.signup ) {
			parts.push( h( 'span', { class: 'tsl-p-ex__btn', text: d.button || d.signup_button || t( 'Sign up' ) } ) );
		}
		const box = h( 'span', { class: 'tsl-p-ex is-' + d.layout, 'aria-hidden': 'true' },
			h( 'span', { class: 'tsl-p-ex__page' }, h( 'span' ), h( 'span' ), h( 'span' ) ),
			h( 'span', { class: 'tsl-p-ex__box' }, ...parts.filter( Boolean ) )
		);
		box.style.cssText = '--bg:' + d.bg + ';--ink:' + ( d.ink || inkOn( d.bg ) ) + ';--ac:' + d.accent + ';--on:' + inkOn( d.accent ) + ';--r:' + Math.round( ( d.radius ?? 16 ) / 3 ) + 'px;--b:' + ( { square: '1px', soft: '3px' }[ d.buttons ] || '99px' );
		return box;
	}
	const layoutName = ( key ) => ( D.layouts.find( ( l ) => l.key === key ) || {} ).label || t( 'Not shown' );

	/* The page of the notices ------------------------------------------------------------------ */
	function startHome() {
		let notices = D.notices;
		let trashed = D.trash;
		let looking = '';
		const bar = h( 'div', { class: 'tsl-s-bar tsl-s-bar--home' }, backBtn, h( 'div', { class: 'tsl-s-title' }, h( 'nav', { class: 'tsl-s-crumbs', 'aria-label': t( 'You are here' ) }, h( 'span', { class: 'tsl-s-crumb', 'aria-current': 'page' }, h( 'h1', { text: t( 'Notices' ) } ) ) ) ), h( 'div', { class: 'tsl-s-actions' }, wideBtn ) );
		const actions = bar.lastChild;
		const inner = h( 'div', { class: 'tsl-s-home__in' } );
		const find = h( 'div', { class: 'tsl-s-home__find' }, finder( t( 'Search notices' ), ( text ) => {
			looking = text;
			draw();
		} ) );
		const home = h( 'main', { class: 'tsl-s-home' }, find, inner );

		let busy = false;
		async function make( path, data ) {
			if ( busy ) {
				return;
			}
			busy = true;
			try {
				const r = await api( { path: D.path + path, method: 'POST', data } );
				location.href = addressOf( r.id ) + '&made=1';
			} catch ( e ) {
				busy = false;
				fail( e );
			}
		}
		function add() {
			const start = ( cover, name, fn, when ) => h( 'button', { type: 'button', class: 'tsl-t-start', onclick: fn }, cover, h( 'span', { class: 'tsl-t-start__words' }, h( 'b', { text: name } ), when ? h( 'small', { text: when } ) : null ) );
			const box = ask( t( 'New notice' ), [
				h( 'p', { class: 'tsl-s-help', text: t( 'Start empty, or from an example to change.' ) } ),
				h( 'div', { class: 'tsl-t-starts' },
					start( h( 'span', { class: 'tsl-t-start__icon' }, icon( 'plus' ) ), t( 'Empty notice' ), () => make( '/create', { name: t( 'New notice' ), data: {} } ) ),
					STARTS.map( ( s ) => start( exampleOf( s.data ), s.name, () => make( '/create', { name: s.name, data: s.data } ), s.when ) )
				),
			] );
			box.querySelector( '.tsl-t-start' ).focus();
		}
		const took = ( r ) => {
			notices = r.notices;
			trashed = r.trash;
			draw();
		};
		const send = async ( path, data ) => {
			try {
				const r = await api( { path: D.path + path, method: 'POST', data } );
				took( r );
				return r;
			} catch ( e ) {
				fail( e );
			}
		};
		async function toTrash( g ) {
			if ( g.pages.length && ! await window.TaseloAsk( { title: t( 'Move %s to the trash?', g.name ), text: t( 'These pages will show nothing in its place: %s.', g.pages.map( ( x ) => x.title ).join( ', ' ) ), yes: t( 'Move to the trash' ), no: t( 'Cancel' ), danger: true } ) ) {
				return;
			}
			if ( await send( '/trash', { id: g.id, action: 'move' } ) ) {
				toast( t( '%s is in the trash.', g.name ), () => send( '/trash', { id: g.id, action: 'restore' } ) );
			}
		}
		/** The settings of the whole site: who makes the notices, and what deleting the plugin does. */
		function askSettings() {
			const now = D.settings;
			const radios = ( name, list, on ) => list.map( ( [ value, label, more ] ) => h( 'label', { class: 'tsl-s-choice' }, h( 'input', { type: 'radio', name, value, checked: on === value } ), h( 'span', {}, h( 'b', { text: label } ), h( 'small', { text: more } ) ) ) );
			const id = 'tsl-s-set-' + ++uid;
			const who = h( 'fieldset', { class: 'tsl-s-field tsl-s-set' },
				h( 'legend', { class: 'tsl-s-label', text: t( 'Who can make notices' ) } ),
				...radios( id + 'w', [
					[ 'manage_options', t( 'Administrators' ), t( 'Only who looks after the site.' ) ],
					[ 'edit_pages', t( 'Editors and administrators' ), t( 'Who can change every page of the site.' ) ],
					[ 'publish_posts', t( 'Authors too' ), t( 'Who writes and publishes posts. They see and change every notice.' ) ],
				], now.who )
			);
			const warn = h( 'p', { class: 'tsl-s-help tsl-s-warn', hidden: ! now.leave, text: t( 'Deleting the plugin will also delete all the notices (now %d), with their drafts, styles and trash, and the email addresses of Sign-ups, for good. The pictures of your media library stay.', now.notices ) } );
			const leave = h( 'fieldset', { class: 'tsl-s-field tsl-s-set', onchange: ( e ) => ( warn.hidden = e.target.value !== '1' ) },
				h( 'legend', { class: 'tsl-s-label', text: t( 'If Taselo Popups is deleted' ) } ),
				...radios( id + 'l', [
					[ '0', t( 'Keep the notices' ), t( 'They come back if you install it again.' ) ],
					[ '1', t( 'Delete them too' ), t( 'For good, with their drafts, styles, trash and sign-ups.' ) ],
				], now.leave ? '1' : '0' ),
				warn
			);
			const colours = window.TaseloColours ? window.TaseloColours( now.colours || {}, t ) : null; // the colours of the site, for every Taselo plugin
			ask( t( 'Settings' ), [ who, colours ? colours.node : null, leave ].filter( Boolean ), async () => {
				try {
					const next = { who: who.querySelector( 'input:checked' ).value, leave: leave.querySelector( 'input:checked' ).value === '1' };
					const c = colours && colours.read();
					if ( c ) {
						next.colours = c;
					}
					D.settings = await api( { path: D.path + '/settings', method: 'POST', data: next } );
					D.yours = D.settings.yours || null;
					toast( t( 'Saved' ) );
				} catch ( e ) {
					toast( t( 'It did not work. Try again.' ) );
				}
			} );
			who.querySelector( 'input:checked' ).focus();
		}
		function askTrash() {
			const list = h( 'ul', { class: 'tsl-t-list' } );
			const fill = () => list.replaceChildren( ...( trashed.length ? trashed.map( ( g ) => h( 'li', {}, h( 'b', { text: g.name } ),
				btn( t( 'Restore' ), { onclick: async () => {
					await send( '/trash', { id: g.id, action: 'restore' } );
					fill();
				} } ),
				btn( t( 'Delete for good' ), { class: 'tsl-s-btn tsl-s-danger', onclick: async () => {
					if ( await window.TaseloAsk( { title: t( 'Delete %s for good?', g.name ), text: t( 'It cannot be brought back.' ), yes: t( 'Delete for good' ), no: t( 'Cancel' ), danger: true } ) ) {
						await send( '/trash', { id: g.id, action: 'delete' } );
						fill();
					}
				} } ) ) ) : [ h( 'li', { text: t( 'The trash is empty.' ) } ) ] ) );
			fill();
			ask( t( 'Trash' ), list );
		}
		/** The email addresses given in the notices: searched, downloaded, deleted. For administrators. */
		async function askSignups() {
			let people = [];
			let csv = '';
			const id = 'tsl-p-people-' + ++uid;
			const count = h( 'p', { class: 'tsl-s-help', role: 'status' } );
			const list = h( 'ul', { class: 'tsl-t-list tsl-p-people', id } );
			const download = h( 'a', { class: 'tsl-s-btn tsl-s-btn--main', href: '#' }, icon( 'import' ), h( 'span', { text: t( 'Download as CSV' ) } ) );
			let timer = 0;
			const search = h( 'input', { type: 'search', class: 'tsl-s-input', placeholder: t( 'Search addresses and names' ), 'aria-label': t( 'Search addresses and names' ), 'aria-controls': id, oninput: () => {
				clearTimeout( timer );
				timer = setTimeout( () => load(), 300 );
			} } );
			const fill = ( all ) => {
				D.signups.count = all;
				count.textContent = all === 1 ? t( 'One address.' ) : t( '%d addresses.', all );
				download.href = csv;
				download.hidden = ! all;
				list.replaceChildren( ...( people.length ? people.map( ( x ) => h( 'li', {},
					h( 'span', { class: 'tsl-p-person' }, h( 'b', { text: x.email } ), h( 'small', { text: [ x.name, x.date, x.notice ].filter( Boolean ).join( ' · ' ) } ) ),
					iconBtn( t( 'Delete %s', x.email ), 'trash', { class: 'tsl-s-icon tsl-s-icon--sm', onclick: async () => {
						if ( await window.TaseloAsk( { title: t( 'Delete %s?', x.email ), text: t( 'It cannot be brought back.' ), yes: t( 'Delete' ), no: t( 'Cancel' ), danger: true } ) ) {
							load( [ x.id ] );
						}
					} } )
				) ) : [ h( 'li', { class: 'tsl-s-help', text: search.value ? t( 'No address has these words.' ) : t( 'No sign-ups yet. Turn on "Ask for an email address" in the Message of a notice.' ) } ) ] ) );
				draw();
			};
			async function load( remove ) {
				try {
					const r = await api( { path: D.path + '/signups', method: 'POST', data: { search: search.value.trim(), delete: remove || [] } } );
					people = r.people;
					csv = r.csv;
					fill( r.count );
					if ( remove ) {
						toast( t( 'Deleted' ) );
					}
				} catch ( e ) {
					fail( e );
				}
			}
			ask( t( 'Sign-ups' ), [
				h( 'p', { class: 'tsl-s-help', text: t( 'The addresses given in your notices, with the box ticked. They stay on your site: download them for your mailing service. WordPress\'s privacy tools (Tools › Export and Erase Personal Data) find them too.' ) } ),
				h( 'div', { class: 'tsl-s-row' }, search, download ),
				count,
				list,
			] );
			await load();
			search.focus();
		}
		/** Seen, clicked, closed: what visitors did with a notice. */
		const numbersOf = ( n ) => n && n.seen ? [ t( '%d seen', n.seen ), n.clicked ? t( '%d clicked', n.clicked ) : '', n.joined ? t( '%d signed up', n.joined ) : '' ].filter( Boolean ).join( ' · ' ) : '';
		function tile( g ) {
			const [ computer, tablet, phone ] = g.layouts || [];
			const shapes = [ ...new Set( [ computer, tablet, phone ].filter( ( x ) => x && x !== 'none' ) ) ].map( layoutName ).join( ', ' );
			const state = ! g.live ? t( 'Not published yet' ) : ! g.active ? t( 'Off' ) : g.draft ? t( 'Changes not published' ) : t( 'On the site' );
			const li = h( 'li', { class: 'tsl-s-tile' } );
			const more = iconBtn( t( 'Actions for %s', g.name ), 'more', { class: 'tsl-s-icon tsl-s-icon--sm tsl-s-menu__more', 'aria-haspopup': 'menu', 'aria-expanded': 'false', onclick: () => menuToggle( li, home, more, g.name, [
				[ t( 'Open' ), 'open', () => ( location.href = addressOf( g.id ) ) ],
				[ t( 'Rename' ), 'pencil', () => askText( t( 'Rename' ), g.name, 60, ( name ) => send( '/rename', { id: g.id, name } ) ) ],
				[ t( 'Duplicate' ), 'copy', () => make( '/copy', { id: g.id } ) ],
				[ t( 'Move to the trash' ), 'trash', () => toTrash( g ), 'is-danger' ],
			] ) } );
			li.append( h( 'a', { href: addressOf( g.id ), draggable: 'false' },
				// The same drawing as in Taselo Hub: the notice on a page, in its layout, colours and heading.
				h( 'span', { class: 'tsl-s-tile__cover' }, g.src ? h( 'img', { class: 'tsl-p-cover', src: g.src, alt: '', loading: 'lazy', decoding: 'async' } ) : sceneOf( computer && computer !== 'none' ? computer : phone, g.look ) ),
				h( 'b', { text: g.name } ), h( 'small', { text: [ state, shapes ].filter( Boolean ).join( ' · ' ) } ),
				numbersOf( g.numbers ) ? h( 'small', { class: 'tsl-p-numbers' }, icon( 'numbers' ), h( 'span', { text: numbersOf( g.numbers ) } ) ) : null,
				g.pages.length ? h( 'small', { class: 'tsl-s-tile__pages', title: g.pages.map( ( x ) => x.title ).join( ', ' ) }, icon( 'use' ), h( 'span', { text: t( 'On: %s', g.pages[ 0 ].title ) } ), g.pages.length > 1 ? h( 'span', { class: 'tsl-s-tile__more', text: t( '+%d more', g.pages.length - 1 ) } ) : null ) : null
			), more );
			return li;
		}
		function draw() {
			closeActions();
			find.hidden = notices.length < 8;
			actions.querySelectorAll( '[data-home]' ).forEach( ( n ) => n.remove() );
			actions.prepend( ...[
				trashed.length ? btn( String( trashed.length ), { 'data-home': '1', class: 'tsl-s-btn tsl-s-btn--quiet', 'aria-label': t( 'Trash' ) + ' (' + trashed.length + ')', title: t( 'Trash' ), onclick: askTrash }, 'trash' ) : '',
				D.signups ? btn( t( 'Sign-ups' ) + ( D.signups.count ? ' ' + D.signups.count : '' ), { 'data-home': '1', class: 'tsl-s-btn tsl-s-btn--quiet', onclick: askSignups }, 'mail' ) : '',
				D.settings ? iconBtn( t( 'Settings' ), 'gear', { 'data-home': '1', class: 'tsl-s-icon tsl-s-icon--bar', onclick: askSettings } ) : '',
				btn( t( 'New notice' ), { 'data-home': '1', class: 'tsl-s-btn tsl-s-btn--main', onclick: add }, 'plus' ),
			].filter( Boolean ) );
			const words = plain( looking ).split( /\s+/ ).filter( Boolean );
			const list = notices.filter( ( g ) => {
				const text = words.length && plain( [ g.name, g.title || '', g.words || '' ].join( ' ' ) );
				return ! words.length || words.every( ( w ) => text.includes( w ) );
			} );
			inner.replaceChildren( ...[
				words.length ? null : P.askCard( D.ask ),
				list.length ? h( 'ul', { class: 'tsl-s-tiles is-l' }, list.map( tile ) ) : h( 'div', { class: 'tsl-s-empty' }, h( 'h2', { text: words.length ? t( 'No notice has these words.' ) : t( 'No notices yet' ) } ), words.length ? null : h( 'p', { text: t( 'Sales, closing days, free delivery: a notice with the right shape for each screen, that people don’t mind.' ) } ), words.length ? null : btn( t( 'New notice' ), { class: 'tsl-s-btn tsl-s-btn--main', onclick: add }, 'plus' ) ),
				list.length > 1 ? h( 'p', { class: 'tsl-s-help tsl-p-order', text: t( 'When two notices that stop the visitor are due at once, the one higher in this list shows; the other waits for the next page.' ) } ) : null,
				words.length || ! list.length ? null : P.askLine( D.ask ),
			].filter( Boolean ) );
		}
		root.classList.add( 'is-home' );
		root.replaceChildren( bar, home, toasts );
		drawExpanded();
		draw();
		height();
		if ( params.has( 'settings' ) ) {
			params.delete( 'settings' );
			history.replaceState( null, '', location.pathname + '?' + params );
			if ( D.settings ) {
				askSettings();
			}
		}
		if ( params.has( 'signups' ) && D.signups ) {
			params.delete( 'signups' );
			history.replaceState( null, '', location.pathname + '?' + params );
			askSignups();
		}
		if ( params.has( 'new' ) ) {
			params.delete( 'new' );
			history.replaceState( null, '', location.pathname + '?' + params );
			add();
		}
	}
	if ( D.home ) {
		startHome();
		return;
	}

	/* State ---------------------------------------------------------------------------- */
	const S = { name: D.name, data: D.data, styles: D.styles, tab: 'message', device: 'computer' };
	const options = Object.fromEntries( D.options.map( ( c ) => [ c.key, c ] ) );
	let watchers = [];
	const past = [];
	const future = [];
	let lastKey = '';
	let lastTime = 0;
	const snapshot = () => JSON.stringify( { name: S.name, data: S.data } );
	let now = snapshot();
	const LAYOUT = { computer: 'layout', tablet: 'layout_tablet', phone: 'layout_phone' };
	const shapeNow = () => Object.values( LAYOUT ).map( ( k ) => S.data[ k ] ).join() + S.device;
	let shape = '';

	/** Changes the state: undo, preview and saving follow from here. Changes with the same key, close in time, are one step back. */
	function change( fn, key ) {
		fn();
		const next = snapshot();
		if ( next === now ) {
			return;
		}
		if ( ! key || key !== lastKey || Date.now() - lastTime > 1200 ) {
			past.push( now );
			if ( past.length > 100 ) {
				past.shift();
			}
		}
		future.length = 0;
		lastKey = key || '';
		lastTime = Date.now();
		now = next;
		after();
	}
	function travel( from, to ) {
		if ( from.length ) {
			to.push( now );
			now = from.pop();
			lastKey = '';
			Object.assign( S, JSON.parse( now ) );
			after( true );
		}
	}
	const undo = () => travel( past, future );
	const redo = () => travel( future, past );
	function after( all ) {
		refresh( all );
		preview();
		save();
	}

	/* Saving --------------------------------------------------------------------------- */
	let rev = D.rev;
	let hasDraft = D.draft;
	let live = D.live;
	let pending = false;
	let saving = null;
	let saveTimer = 0;
	let stuck = ''; // conflict or gone: nothing more is saved until someone decides
	function save() {
		pending = true;
		if ( stuck ) {
			return;
		}
		status( 'saving' );
		clearTimeout( saveTimer );
		saveTimer = setTimeout( flush, 700 );
	}
	async function flush( how = {} ) {
		clearTimeout( saveTimer );
		while ( saving ) {
			await saving;
		}
		if ( stuck && ! how.force ) {
			return false;
		}
		if ( ! pending && ! how.publish && ! how.force ) {
			return true;
		}
		pending = false;
		saving = api( { path: D.path + '/draft', method: 'POST', data: { collection: D.collection, rev, name: S.name.trim() || D.name, data: S.data, publish: !! how.publish, force: !! how.force } } )
			.then( ( r ) => {
				rev = r.rev;
				hasDraft = r.draft;
				live = r.live;
				stuck = '';
				status( pending ? 'saving' : 'saved' );
				return true;
			} )
			.catch( ( e ) => {
				pending = true;
				stuck = e && e.code === 'taselo_changed' ? 'conflict' : e && e.code === 'taselo_gone' ? 'gone' : '';
				status( stuck || 'error' );
				speak( statusText.textContent, 'assertive' );
				if ( ! stuck ) {
					saveTimer = setTimeout( flush, 10000 );
				}
				return false;
			} )
			.finally( () => ( saving = null ) );
		return saving;
	}
	window.addEventListener( 'online', () => pending && flush() );
	window.addEventListener( 'beforeunload', ( e ) => {
		if ( stuck !== 'gone' && ( pending || saving ) ) {
			flush();
			e.preventDefault();
			e.returnValue = '';
		}
	} );
	const statusText = h( 'span', { class: 'tsl-s-status' } );
	let onStatus = () => {}; // the first steps, once they are there: Publish ticks itself
	const publishBtn = btn( t( 'Publish' ), { class: 'tsl-s-btn tsl-s-btn--main', onclick: async () => {
		publishBtn.disabled = true;
		if ( await flush( { publish: true } ) ) {
			speak( t( 'Published' ) );
		}
	} } );
	function status( state ) {
		publishBtn.disabled = ! hasDraft && state === 'saved' || state === 'gone';
		if ( state === 'error' && statusText.dataset.state === 'error' ) {
			return; // already said, and the button may have the focus
		}
		statusText.dataset.state = state === 'saved' && hasDraft ? 'draft' : state === 'gone' ? 'error' : state;
		const say = {
			saving: () => [ t( 'Saving…' ) ],
			saved: () => [ hasDraft ? t( 'Draft saved' ) : t( 'Published' ) ],
			error: () => [ t( 'Not saved' ) + ' ', btn( t( 'Try again' ), { class: 'tsl-s-link', onclick: () => flush() } ) ],
			gone: () => [ t( 'This notice has been deleted.' ) ],
			conflict: () => [ t( 'Someone else has changed this notice.' ) + ' ',
				btn( t( 'Load their version' ), { class: 'tsl-s-link', onclick: () => {
					pending = false;
					location.reload();
				} } ),
				btn( t( 'Keep mine' ), { class: 'tsl-s-link', onclick: () => flush( { force: true } ) } ) ],
		};
		statusText.replaceChildren( ...say[ state ]() );
		watchers.forEach( ( fn ) => fn() );
		onStatus();
	}

	/* Preview: the home page of the site, with the notice on it ---------------------------------- */
	const WIDTH = { computer: 1280, tablet: 820, phone: 390 };
	const HIGH = { computer: 800, tablet: 1100, phone: 780 };
	const frame = h( 'iframe', { class: 'tsl-s-frame', title: t( 'Preview' ) } );
	const url = new URL( D.frame, location.href );
	url.protocol = location.protocol;
	url.host = location.host;
	frame.src = url.href;
	// A small round button in the top corner where no notice keeps its close button.
	const again = h( 'button', { type: 'button', class: 'tsl-s-icon tsl-p-again', title: t( 'Show it arriving again' ), onclick: () => preview( 0, true ) }, icon( 'refresh' ), h( 'span', { text: t( 'Play again' ) } ) );
	const stage = h( 'div', { class: 'tsl-s-stage tsl-p-stage' }, h( 'div', { class: 'tsl-s-screen' }, frame ) );
	const note = h( 'p', { class: 'tsl-s-note', role: 'alert', hidden: true, text: t( 'The preview could not be loaded.' ) } );
	const check = h( 'div', { class: 'tsl-t-check', role: 'status', hidden: true } );
	stage.append( note, check, again );
	let ready = false;
	let html = null;
	let fresh = true; // the next one arrives again
	let previewTimer = 0;
	let request = 0;
	const post = ( message ) => ready && frame.contentWindow.postMessage( Object.assign( { taselo: 'popups-panel' }, message ), location.origin );
	function preview( wait = 140, anew = false ) {
		if ( anew || shape !== shapeNow() ) {
			fresh = true;
			shape = shapeNow();
		}
		clearTimeout( previewTimer );
		previewTimer = setTimeout( async () => {
			const mine = ++request;
			try {
				const r = await api( { path: D.path + '/preview', method: 'POST', data: { data: S.data } } );
				if ( mine === request ) {
					html = r.html;
					note.hidden = true;
					post( { html, again: fresh } );
					fresh = ! ready;
				}
			} catch ( e ) {
				if ( mine === request ) {
					note.hidden = false;
					preview( 15000 );
				}
			}
		}, wait );
	}
	window.addEventListener( 'message', ( e ) => {
		const m = e.data || {};
		if ( e.source !== frame.contentWindow || m.taselo !== 'popups-frame' ) {
			return;
		}
		if ( m.ready ) {
			ready = true;
			if ( html !== null ) {
				post( { html, again: true } );
				fresh = false;
			}
		}
		if ( m.undo || m.redo ) {
			( m.undo ? undo : redo )();
		}
	} );
	/** The frame keeps the real size of the screen, scaled to fit the space: the whole screen, as a visitor sees it. */
	function fit() {
		const style = getComputedStyle( stage );
		const w = stage.clientWidth - parseFloat( style.paddingLeft ) * 2;
		const tall = stage.clientHeight - parseFloat( style.paddingTop ) * 2;
		const width = WIDTH[ S.device ];
		const high = S.device === 'computer' ? Math.max( 600, Math.round( width * tall / Math.max( 1, w ) ) ) : HIGH[ S.device ];
		const scale = Math.min( 1, w / width, tall / high );
		const screen = stage.firstChild;
		screen.style.width = Math.floor( width * scale ) + 'px';
		screen.style.height = Math.floor( high * scale ) + 'px';
		screen.style.marginInlineStart = Math.max( 0, Math.floor( ( w - width * scale ) / 2 ) ) + 'px';
		screen.style.marginTop = Math.max( 0, Math.round( ( tall - high * scale ) / 2 ) ) + 'px';
		frame.style.width = width + 'px';
		frame.style.height = high + 'px';
		frame.style.transform = scale < 1 ? 'scale(' + scale + ')' : 'none';
	}
	new ResizeObserver( fit ).observe( stage );

	/* The layout of the screen shown ---------------------------------------------------- */
	// One layout for every screen, fitting itself to each, unless the notice has "A different layout on each
	// screen". Either way a screen can leave it out ('none').
	const perScreen = () => !! S.data.per_screen;
	const oneLayout = () => Object.values( LAYOUT ).map( ( k ) => S.data[ k ] ).find( ( k ) => k && k !== 'none' ) || 'popup';
	const shownHere = () => S.data[ LAYOUT[ S.device ] ] !== 'none';
	const layoutNow = () => ( perScreen() || ! shownHere() ? S.data[ LAYOUT[ S.device ] ] : oneLayout() );
	const lastShown = {}; // with a layout for each screen: the one a screen had before it was hidden
	const setLayout = ( key ) => change( () => {
		const keys = Object.values( LAYOUT );
		if ( perScreen() ) {
			S.data[ LAYOUT[ S.device ] ] = key;
			return;
		}
		keys.forEach( ( k ) => ( S.data[ k ] = S.data[ k ] === 'none' ? 'none' : key ) );
		if ( keys.every( ( k ) => S.data[ k ] === 'none' ) ) {
			S.data[ LAYOUT[ S.device ] ] = key; // shown nowhere: chosen here, it shows here
		}
	} );
	const turnScreens = ( on ) => change( () => {
		const one = oneLayout();
		S.data.per_screen = on;
		Object.values( LAYOUT ).forEach( ( k ) => ( S.data[ k ] = S.data[ k ] === 'none' ? 'none' : one ) ); // off: one for all, the screens left out stay out
	} );
	const SLIM = ( D.kinds && D.kinds.slim ) || [ 'top', 'bottom', 'floating', 'ticker' ];
	/** The bars that give the page room, and on which side: two on one side stack. */
	const SIDE = ( D.kinds && D.kinds.push ) || { top: 'top', ticker: 'top', bottom: 'bottom' };
	const firstWords = () => String( S.data.text || '' ).split( /\n\s*\n/ )[ 0 ].replace( /<[^>]*>/g, '' ).trim();
	/** What would not work well on this screen, with the way out. */
	function drawCheck() {
		const l = layoutNow();
		let say = '';
		let fix = null;
		const onHere = ( n ) => ( n.layouts || [] )[ Object.keys( LAYOUT ).indexOf( S.device ) ];
		const comes = S.data.active !== false && S.data.on !== 'click'; // this one off, or opened only with a click: it never meets the others by itself
		const live = ! comes ? [] : ( D.notices || [] ).filter( ( n ) => n.id !== D.collection && n.live && n.active && n.on !== 'click' ); // one that opens only with a click never comes by itself
		const others = live.filter( ( n ) => D.stops.includes( onHere( n ) ) );
		const besides = live.filter( ( n ) => SIDE[ onHere( n ) ] && SIDE[ onHere( n ) ] === SIDE[ l ] );
		if ( ! String( S.data.title || '' ).trim() && ! String( S.data.text || '' ).trim() && ! String( S.data.button || '' ).trim() ) {
			say = t( 'The notice has no words yet: write them in Message.' );
			fix = [ t( 'Go to Message' ), () => go( 'message' ) ];
		} else if ( l === 'hint' && ! String( S.data.hint_at || '' ).trim() ) {
			say = t( 'A hint points at a part of the page: write which, under the layout. Until then it stands in the corner.' );
		} else if ( S.data.signup && [ 'floating', 'ticker', 'door', 'hint' ].includes( l ) ) {
			say = t( '%s does not show the email form: on this screen choose Popup, Side panel, Sheet, Corner or a bar.', layoutName( l ) );
		} else if ( SLIM.includes( l ) && ( String( S.data.title || '' ) + firstWords() ).length > 140 ) {
			say = t( 'The words are long for a bar: a short message is read. Or choose a larger layout.' );
		} else if ( S.device === 'phone' && l === 'popup' && S.data.on === 'load' ) {
			say = t( 'On a phone a popup that opens at once comes up as a sheet: it covers less of the page, and Google prefers it. To keep the popup, choose another moment in When.' );
			fix = [ t( 'Choose when it appears' ), () => go( 'rules' ) ];
		} else if ( D.stops.includes( l ) && others.length ) {
			say = t( 'Another notice that stops the visitor is on: %s. Only one shows at a time; the first in the list wins.', others.map( ( n ) => n.name ).join( ', ' ) );
		} else if ( SIDE[ l ] && besides.length ) {
			say = t( 'Another bar is on the same side of this screen: %s. They go one under the other, and together they take more of the page.', besides.map( ( n ) => n.name ).join( ', ' ) );
		}
		check.hidden = ! say;
		if ( check.dataset.say !== say ) {
			check.dataset.say = say;
			check.replaceChildren( ...[ h( 'span', { text: say } ), fix && btn( fix[ 0 ], { onclick: fix[ 1 ] } ) ].filter( Boolean ) ); // a null would be written as "null"
		}
	}
	function go( tab ) {
		S.tab = tab;
		refresh( true );
		panel.scrollTop = 0;
	}

	/* Header --------------------------------------------------------------------------- */
	const nameInput = h( 'input', { class: 'tsl-s-name', type: 'text', maxlength: 60, 'aria-label': t( 'Name of this notice' ), value: S.name,
		oninput: ( e ) => change( () => ( S.name = e.target.value ), 'name' ),
		onkeydown: ( e ) => e.key === 'Enter' && e.target.blur(),
		onblur: ( e ) => {
			if ( ! S.name.trim() ) {
				change( () => ( S.name = D.name ) );
			}
			e.target.value = S.name;
		},
	} );
	const undoBtn = iconBtn( t( 'Undo' ), 'undo', { onclick: undo } );
	const redoBtn = iconBtn( t( 'Redo' ), 'redo', { onclick: redo } );
	const devices = h( 'div', { class: 'tsl-s-seg tsl-s-devices', role: 'group', 'aria-label': t( 'Preview size' ) }, [ [ 'computer', t( 'Computer' ) ], [ 'tablet', t( 'Tablet' ) ], [ 'phone', t( 'Phone' ) ] ].map( ( [ key, label ] ) =>
		h( 'button', { type: 'button', 'data-device': key, onclick: () => device( key ) }, icon( key ), h( 'span', { text: label } ) )
	) );
	function device( key ) {
		S.device = key;
		devices.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b.dataset.device === key ) ) );
		fit();
		preview( 0, true );
		refresh();
	}
	const crumb = h( 'nav', { class: 'tsl-s-crumbs', 'aria-label': t( 'You are here' ) }, h( 'a', { class: 'tsl-s-crumb', href: addressOf( '' ), onclick: async ( e ) => {
		if ( ! ( e.metaKey || e.ctrlKey || e.shiftKey ) && ( pending || saving ) && stuck !== 'gone' ) {
			e.preventDefault();
			if ( await flush() ) {
				location.href = addressOf( '' );
			} else {
				toast( t( 'Not saved yet. Check the connection and try again.' ) );
			}
		}
	} }, icon( 'bell' ), h( 'span', { text: t( 'Notices' ) } ) ), icon( 'right' ) );
	const header = h( 'div', { class: 'tsl-s-bar' }, backBtn, h( 'div', { class: 'tsl-s-title' }, crumb, nameInput ), h( 'div', { class: 'tsl-s-actions' }, statusText, undoBtn, redoBtn, devices, railBtn, wideBtn, publishBtn ) );

	/* Controls ------------------------------------------------------------------------- */
	const shows = ( rule ) => ! rule || ( rule[ 0 ] === 'any' ? rule[ 1 ].some( shows ) : rule[ 0 ] === 'all' ? rule[ 1 ].every( shows ) : showsOne( rule ) );
	const facts = {};
	const valueOf = ( key ) => ( facts[ key ] ? facts[ key ]() : S.data[ key ] );
	const showsOne = ( rule ) => rule[ 1 ].some( ( v ) => ( v[ 0 ] === '!' ? String( valueOf( rule[ 0 ] ) ?? '' ) !== v.slice( 1 ) : String( valueOf( rule[ 0 ] ) ) === v ) );
	const put = ( c, value ) => change( () => ( S.data[ c.key ] = value ), 'data.' + c.key );
	function lightOf( hex ) {
		const c = [ 1, 3, 5 ].map( ( i ) => parseInt( hex.slice( i, i + 2 ), 16 ) / 255 ).map( ( v ) => ( v <= 0.03928 ? v / 12.92 : ( ( v + 0.055 ) / 1.055 ) ** 2.4 ) );
		return 0.2126 * c[ 0 ] + 0.7152 * c[ 1 ] + 0.0722 * c[ 2 ];
	}
	const contrast = ( a, b ) => {
		const [ x, y ] = [ lightOf( a ), lightOf( b ) ].sort( ( p, q ) => q - p );
		return ( x + 0.05 ) / ( y + 0.05 );
	};
	/** The parts of a control, for an option or for anything else: get and set its value. */
	function control( c, get = () => S.data[ c.key ], give = ( value ) => put( c, value ) ) {
		const id = 'tsl-s-' + c.key + '-' + ++uid;
		const label = ( tag = 'label' ) => h( tag, tag === 'label' ? { class: 'tsl-s-label', for: id, text: c.label } : { class: 'tsl-s-label', id: id + '-l', text: c.label } );
		const help = c.help ? h( 'p', { class: 'tsl-s-help', text: c.help } ) : null;
		let node;
		let update;
		if ( c.type === 'range' ) {
			const slider = h( 'input', { type: 'range', id, min: c.min, max: c.max, step: c.step || 1, oninput: ( e ) => give( Number( e.target.value ) ) } );
			const number = h( 'input', { type: 'number', class: 'tsl-s-number', 'aria-label': c.label, min: c.min, max: c.max, onchange: ( e ) => give( Math.max( c.min, Math.min( c.max, Math.round( Number( e.target.value ) ) || 0 ) ) ) } );
			const auto = c.nullable ? btn( t( 'Automatic' ), { class: 'tsl-s-link', onclick: () => give( null ) } ) : null;
			node = h( 'div', { class: 'tsl-s-field' }, h( 'div', { class: 'tsl-s-row' }, label(), h( 'span', { class: 'tsl-s-value' }, auto, number, c.unit ? h( 'span', { 'aria-hidden': 'true', text: c.unit } ) : null ) ), slider, help );
			update = () => {
				const v = get();
				const none = v === null || v === undefined;
				const shown = none ? c.usual || c.min : v;
				slider.value = shown;
				if ( document.activeElement !== number ) {
					number.value = none ? '' : shown;
				}
				slider.style.setProperty( '--at', ( ( shown - c.min ) / ( c.max - c.min ) ) * 100 + '%' );
				if ( auto ) {
					auto.setAttribute( 'aria-pressed', String( none ) );
				}
			};
		} else if ( c.type === 'toggle' ) {
			const box = h( 'input', { type: 'checkbox', role: 'switch', class: 'tsl-switch', id, onchange: ( e ) => give( e.target.checked ) } );
			node = h( 'div', { class: 'tsl-s-field tsl-s-field--switch' }, label(), box, help );
			update = () => ( box.checked = !! get() );
		} else if ( c.type === 'color' ) {
			const pick = h( 'input', { type: 'color', id, oninput: ( e ) => give( e.target.value ) } );
			const hex = h( 'input', { type: 'text', class: 'tsl-s-hex', 'aria-label': c.label, maxlength: 7, placeholder: t( 'Automatic' ), onchange: ( e ) => {
				const v = e.target.value.trim().replace( /^([0-9a-f]{3}|[0-9a-f]{6})$/i, '#$1' );
				if ( v === '' || /^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test( v ) ) {
					give( v.replace( /^#(.)(.)(.)$/, '#$1$1$2$2$3$3' ).toLowerCase() || c.inherit || '' );
				}
				update();
			} } );
			const clear = iconBtn( t( 'Automatic' ), 'close', { class: 'tsl-s-icon tsl-s-icon--sm', onclick: () => {
				give( c.inherit || '' );
				pick.focus();
			} } );
			const warn = c.key === 'ink' ? h( 'p', { class: 'tsl-s-warn', role: 'status' } ) : null;
			node = h( 'div', { class: 'tsl-s-field' }, h( 'div', { class: 'tsl-s-row' }, label(), h( 'span', { class: 'tsl-s-color' }, h( 'span', { class: 'tsl-s-swatch' }, pick ), hex, clear ) ), warn, help );
			update = () => {
				const v = get() || '';
				pick.value = v || '#ffffff';
				pick.parentNode.classList.toggle( 'is-auto', ! v );
				hex.value = v;
				clear.classList.toggle( 'is-off', v === ( c.inherit || '' ) );
				if ( warn ) {
					warn.textContent = v && S.data.bg && contrast( v, S.data.bg ) < 4.5 ? t( 'This text may be hard to read on this background.' ) : '';
				}
			};
		} else if ( c.type === 'select' ) {
			// A list too long for buttons: the categories of a shop, what a column shows.
			const select = h( 'select', { class: 'tsl-s-input', id, onchange: ( e ) => give( e.target.value ) }, c.choices.map( ( o ) => h( 'option', { value: o.value, text: o.label } ) ) );
			node = h( 'div', { class: 'tsl-s-field' }, label(), select, help );
			update = () => ( select.value = String( get() ?? '' ) );
		} else if ( c.type === 'date' ) {
			const input = h( 'input', { type: 'date', class: 'tsl-s-input', id, onchange: ( e ) => give( e.target.value ) } );
			node = h( 'div', { class: 'tsl-s-field' }, label(), input, help );
			update = () => document.activeElement !== input && ( input.value = get() || '' );
		} else if ( c.type === 'text' && ! c.ui ) {
			const input = h( 'input', { type: 'text', class: 'tsl-s-input', id, maxlength: c.maxlength || 200, placeholder: c.placeholder || '', spellcheck: c.placeholder ? 'false' : 'true', oninput: ( e ) => give( e.target.value ) } );
			node = h( 'div', { class: 'tsl-s-field' }, label(), input, help );
			update = () => document.activeElement !== input && ( input.value = get() || '' );
		} else if ( c.ui === 'area' ) {
			const input = h( 'textarea', { class: 'tsl-s-input', id, rows: 4, maxlength: 3000, oninput: ( e ) => give( e.target.value ) } );
			node = h( 'div', { class: 'tsl-s-field' }, label(), input, help );
			update = () => document.activeElement !== input && ( input.value = get() || '' );
		} else if ( c.ui === 'time' ) {
			const input = h( 'input', { type: 'time', class: 'tsl-s-input', id, onchange: ( e ) => give( e.target.value || '00:00' ) } );
			node = h( 'div', { class: 'tsl-s-field' }, label(), input, help );
			update = () => document.activeElement !== input && ( input.value = get() || '00:00' );
		} else if ( c.type === 'url' ) {
			const input = h( 'input', { type: 'url', class: 'tsl-s-input', id, maxlength: 500, placeholder: c.placeholder || 'https://', spellcheck: 'false', oninput: ( e ) => give( e.target.value.trim() ) } );
			node = h( 'div', { class: 'tsl-s-field' }, label(), input, help );
			update = () => document.activeElement !== input && ( input.value = get() || '' );
		} else if ( c.type === 'media' ) {
			// A picture of the media library.
			const thumb = h( 'img', { class: 'tsl-p-thumb', alt: '' } );
			const pick = btn( t( 'Choose' ), { id, onclick: () => {
				const media = window.wp.media( { title: c.label, multiple: false, library: { type: 'image' }, button: { text: t( 'Choose' ) } } );
				media.on( 'select', () => {
					const a = media.state().get( 'selection' ).first().toJSON();
					change( () => {
						S.data[ c.key ] = ( ( a.sizes && ( a.sizes.large || a.sizes.medium_large ) ) || a ).url;
						if ( c.key === 'picture' && ! String( S.data.picture_alt || '' ).trim() && a.alt ) {
							S.data.picture_alt = a.alt;
						}
					} );
				} );
				media.open();
			} }, 'picture' );
			const drop = btn( t( 'Remove' ), { onclick: () => give( '' ) } );
			node = h( 'div', { class: 'tsl-s-field' }, label(), h( 'div', { class: 'tsl-p-media' }, thumb, pick, drop ), help );
			update = () => {
				const v = get() || '';
				thumb.hidden = drop.hidden = ! v;
				if ( v && thumb.getAttribute( 'src' ) !== v ) {
					thumb.src = v;
				}
				pick.lastChild.textContent = v ? t( 'Change' ) : t( 'Choose' );
			};
		} else {
			const group = h( 'div', { class: 'tsl-s-seg tsl-s-seg--fill', role: 'group', 'aria-labelledby': id + '-l' }, c.choices.map( ( o ) => h( 'button', { type: 'button', 'data-v': o.value, text: o.label, onclick: () => give( o.value ) } ) ) );
			node = h( 'div', { class: 'tsl-s-field' }, label( 'span' ), group, help );
			update = () => group.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b.dataset.v === String( get() ) ) ) );
		}
		node.dataset.control = c.key;
		watchers.push( () => {
			node.hidden = ! shows( c.show_if );
			update();
		} );
		return node;
	}
	/* Design --------------------------------------------------------------------------- */
	/** The settings of one layout: seen with it. */
	// The options of Layout besides the three screens (those of add-ons too): each seen with the layouts its rule names.
	const SCREEN_KEYS = [ 'layout', 'layout_tablet', 'layout_phone', 'per_screen' ];
	/** Of a rule: the layouts it names (its 'any' over the screens), and the rest of it (what else it needs). */
	const layoutRule = ( rule ) => {
		const parts = rule && rule[ 0 ] === 'all' ? rule[ 1 ] : [ rule ];
		const any = parts.find( ( r ) => r && r[ 0 ] === 'any' && r[ 1 ].some( ( x ) => SCREEN_KEYS.includes( x[ 0 ] ) ) );
		return { layouts: any ? [ ...new Set( any[ 1 ].flatMap( ( r ) => ( SCREEN_KEYS.includes( r[ 0 ] ) ? r[ 1 ] : [] ) ) ) ] : [], rest: parts.filter( ( r ) => r && r !== any ) };
	};
	function layoutBox() {
		const art = h( 'span', { class: 'tsl-s-layout-now__art' } );
		const name = h( 'span', { class: 'tsl-s-layout-now__name' } );
		const what = h( 'span', { class: 'tsl-s-layout-now__family' } );
		// The layouts in their groups, each with its name when there is more than one (as in Gallery).
		const families = [];
		D.layouts.forEach( ( l ) => {
			const f = families.find( ( x ) => x[ 0 ] === ( l.family || '' ) ) || families[ families.push( [ l.family || '', [] ] ) - 1 ];
			f[ 1 ].push( l );
		} );
		const list = h( 'div', { class: 'tsl-s-families', role: 'group', 'aria-label': t( 'Layout' ), hidden: true, onkeydown: ( e ) => {
			if ( e.key === 'Escape' ) {
				e.stopPropagation();
				show( false );
				changeBtn.focus();
			}
		} }, families.map( ( [ name, layouts ] ) => h( 'div', { class: 'tsl-s-family' },
			families.length > 1 && name ? h( 'p', { class: 'tsl-s-family__name', text: name } ) : null,
			h( 'div', { class: 'tsl-s-layouts' }, layouts.map( ( l ) => h( 'button', { type: 'button', 'data-v': l.key, title: l.text, onclick: () => {
				setLayout( l.key );
				show( false );
				changeBtn.focus( { preventScroll: true } );
			} }, drawing( l.key ), h( 'span', { text: l.label } ) ) ) )
		) ) );
		const changeBtn = btn( t( 'Change' ), { 'aria-label': t( 'Change layout' ), 'aria-expanded': 'false', onclick: () => show( list.hidden ) } );
		function show( on ) {
			list.hidden = ! on;
			changeBtn.textContent = on ? t( 'Close' ) : t( 'Change' );
			changeBtn.setAttribute( 'aria-label', on ? t( 'Close' ) : t( 'Change layout' ) );
			changeBtn.setAttribute( 'aria-expanded', String( on ) );
			if ( on ) {
				( list.querySelector( '[aria-pressed="true"]' ) || list.querySelector( 'button' ) ).focus();
			}
		}
		const layoutName = () => ( D.layouts.find( ( x ) => x.key === layoutNow() ) || { label: t( 'Not shown' ) } ).label;
		// A different layout on each screen: the switch, and a row for each screen (the same in every Taselo plugin).
		const each = P.screens( { on: perScreen, turn: turnScreens, layoutOf: ( s ) => S.data[ LAYOUT[ s ] ], nameOf: ( k ) => ( D.layouts.find( ( x ) => x.key === k ) || { label: k } ).label, drawing, here: () => S.device, pick: ( s ) => {
			device( s );
			show( true );
		} } );
		watchers.push( each.update );
		const box = fold( 'layout', t( 'Layout' ), layoutName,
			h( 'div', { class: 'tsl-s-layout-now' }, art, h( 'span', { class: 'tsl-s-layout-now__words' }, name, what ), changeBtn ), list, each.node );
		// Shown or not on this screen: the layout stays the same, for when it comes back.
		const shownId = 'tsl-p-shown-' + ++uid;
		const shownBox = h( 'input', { type: 'checkbox', role: 'switch', class: 'tsl-switch', id: shownId, onchange: ( e ) => {
			const here = LAYOUT[ S.device ];
			if ( ! e.target.checked ) {
				lastShown[ S.device ] = S.data[ here ];
			}
			const back = perScreen() ? lastShown[ S.device ] || oneLayout() : oneLayout();
			change( () => ( S.data[ here ] = e.target.checked ? back : 'none' ) );
		} } );
		const shownLabel = h( 'label', { class: 'tsl-s-label', for: shownId } );
		const shown = h( 'div', { class: 'tsl-s-field tsl-s-field--switch', 'data-control': 'shown' }, shownLabel, shownBox );
		watchers.push( () => {
			shownBox.checked = shownHere();
			shownLabel.textContent = { computer: t( 'Shown on a computer' ), tablet: t( 'Shown on a tablet' ), phone: t( 'Shown on a phone' ) }[ S.device ];
		} );
		list.after( shown );
		box.dataset.control = 'layout';
		watchers.push( () => {
			const l = D.layouts.find( ( x ) => x.key === layoutNow() ) || ( shownHere() ? D.layouts[ 0 ] : { key: 'none', label: t( 'Not shown' ), text: t( 'Visitors on this screen do not see it.' ) } );
			name.textContent = l.label;
			what.textContent = l.text;
			art.replaceChildren( drawing( l.key ) );
			list.querySelectorAll( 'button' ).forEach( ( b ) => b.setAttribute( 'aria-pressed', String( b.dataset.v === l.key ) ) );
		} );
		return box;
	}
	const valuesNow = () => Object.fromEntries( D.styleKeys.map( ( k ) => [ k, clone( S.data[ k ] ?? null ) ] ) );
	const same = ( s ) => D.styleKeys.every( ( k ) => JSON.stringify( s.values[ k ] ?? null ) === JSON.stringify( S.data[ k ] ?? null ) );
	async function storeStyles( styles ) {
		const before = S.styles;
		S.styles = styles;
		refresh( true );
		try {
			S.styles = await api( { path: D.path + '/styles', method: 'POST', data: { styles } } );
		} catch ( e ) {
			S.styles = before;
			fail( e );
		}
		refresh( true );
	}
	function stylesBox() {
		const row = ( s ) => {
			const tick = icon( 'check' );
			const use = h( 'button', { type: 'button', class: 'tsl-s-styles__use', title: s.name, onclick: () => {
				change( () => Object.assign( S.data, clone( s.values ) ) );
				speak( s.name );
			} }, h( 'span', { class: 'tsl-t-style', style: '--c:' + ( s.values.accent || '#f59e0b' ) + ';--b:' + ( s.values.bg || '#0a0a0a' ) } ), h( 'span', { class: 'tsl-s-menu__what' }, h( 'b', { text: s.name } ) ), tick );
			const more = iconBtn( t( 'Actions for %s', s.name ), 'more', { class: 'tsl-s-icon tsl-s-icon--sm tsl-s-menu__more', 'aria-haspopup': 'menu', 'aria-expanded': 'false', onclick: () => menuToggle( box, list, more, s.name, [
				[ t( 'Rename' ), 'pencil', () => askText( t( 'Name of the style' ), s.name, 40, ( name ) => storeStyles( S.styles.map( ( x ) => ( x === s ? Object.assign( {}, x, { name } ) : x ) ) ) ) ],
				! same( s ) && [ t( 'Update with this design' ), 'refresh', () => storeStyles( S.styles.map( ( x ) => ( x === s ? Object.assign( {}, x, { values: valuesNow() } ) : x ) ) ) ],
				[ t( 'Delete' ), 'trash', async () => {
					if ( await window.TaseloAsk( { title: t( 'Delete %s?', s.name ), text: t( 'Your notices do not change.' ), yes: t( 'Delete' ), no: t( 'Cancel' ), danger: true } ) ) {
						storeStyles( S.styles.filter( ( x ) => x !== s ) );
					}
				}, 'is-danger' ],
			] ) } );
			const li = h( 'li', { class: 'tsl-s-menu__row' }, use, more );
			watchers.push( () => {
				const here = same( s );
				li.classList.toggle( 'is-here', here );
				use.setAttribute( 'aria-pressed', String( here ) );
				tick.style.display = here ? '' : 'none';
			} );
			return li;
		};
		const list = h( 'ul', { class: 'tsl-s-styles__list' } );
		const box = h( 'div', { class: 'tsl-s-styles' },
			S.styles.length ? list : h( 'p', { class: 'tsl-s-help', text: t( 'Save the design of this notice as a style, to use it in others.' ) } ),
			h( 'div', { class: 'tsl-s-styles__foot' }, btn( t( 'Save as a style' ), { class: 'tsl-s-btn tsl-s-styles__new', onclick: () => askText( t( 'Name of the style' ), t( 'My style' ) + ' ', 40, ( name ) => storeStyles( S.styles.concat( { id: 's' + Date.now().toString( 36 ), name, values: valuesNow() } ) ) ) }, 'plus' ) )
		);
		list.append( ...S.styles.map( row ) );
		return box;
	}
	/* Quick styles: looks made of options that exist, three for each layout (Plugin::looks), as in Tables ------ */
	const SIMPLE = { key: 'simple', label: t( 'Simple' ), values: {} };
	const YOURS = () => ( D.yours ? [ D.yours ] : [] ); // the colours of the site, chosen in Settings: in every layout, after Simple
	const looksHere = () => [ SIMPLE ].concat( YOURS(), ( D.layouts.find( ( l ) => l.key === layoutNow() ) || {} ).looks || [] );
	/** What a quick style sets back first: everything any style touches, so one never keeps a piece of another. */
	const LOOK_KEYS = D.styleKeys.filter( ( k ) => k !== 'size' );
	const startOf = ( k ) => clone( ( D.defaults || {} )[ k ] ?? null );
	const lookIs = ( l ) => LOOK_KEYS.every( ( k ) => JSON.stringify( k in l.values ? l.values[ k ] : startOf( k ) ) === JSON.stringify( S.data[ k ] ?? null ) );
	function useLook( l ) {
		change( () => {
			LOOK_KEYS.forEach( ( k ) => ( S.data[ k ] = startOf( k ) ) );
			Object.assign( S.data, clone( l.values ) );
		} );
		S.look = l.key;
		speak( l.label );
	}
	S.look = '';
	const looksAll = () => [ SIMPLE ].concat( YOURS(), D.layouts.flatMap( ( l ) => l.looks || [] ) );
	const lookNow = () => looksAll().find( lookIs ) || null;
	/** What the closed Styles section says: the style in use, or the one chosen here and changed since. */
	function styleNow() {
		const mine = S.styles.find( same );
		if ( mine ) {
			return mine.name;
		}
		const l = lookNow();
		if ( l ) {
			return l.key === 'simple' ? '' : l.label;
		}
		const was = S.look && looksAll().find( ( x ) => x.key === S.look );
		return was && was.key !== 'simple' ? t( '%s · changed', was.label ) : '';
	}
	/** The layout drawn on a page, in the style's background, with a stroke of its button colour. */
	function lookArt( layout, values ) {
		const v = Object.assign( {}, D.defaults, values );
		const box = sceneOf( layout, { bg: v.bg } );
		box.classList.add( 'tsl-p-look' );
		box.style.setProperty( '--a', v.accent || '#f59e0b' );
		box.style.setProperty( '--r', Math.round( ( v.radius || 0 ) / 4 ) + 'px' );
		return box;
	}
	function looksBox() {
		const id = 'tsl-s-looks-' + ++uid;
		const list = h( 'div', { class: 'tsl-s-looks', role: 'group', 'aria-labelledby': id } );
		let drawn = '';
		watchers.push( () => {
			const looks = looksHere();
			const now = JSON.stringify( [ layoutNow(), looks.map( ( l ) => l.key ), D.yours && D.yours.values ] );
			if ( now !== drawn ) {
				drawn = now;
				list.replaceChildren( ...looks.map( ( l ) => h( 'button', { type: 'button', class: 'tsl-s-look', 'data-look': l.key, title: l.title || null, onclick: () => useLook( l ) }, lookArt( layoutNow() && layoutNow() !== 'none' ? layoutNow() : 'popup', l.values ), h( 'span', { text: l.label } ) ) ) );
			}
			[ ...list.children ].forEach( ( b, i ) => {
				b.setAttribute( 'aria-pressed', String( lookIs( looks[ i ] ) ) );
				b.classList.toggle( 'is-changed', ! lookNow() && S.look === looks[ i ].key && ! S.styles.find( same ) ); // where one started from: a dashed border
			} );
		} );
		return h( 'div', { class: 'tsl-s-field tsl-s-looks-box', 'data-control': 'looks' }, h( 'span', { class: 'tsl-s-label', id, text: t( 'Quick styles' ) } ), list, h( 'p', { class: 'tsl-s-help', text: t( 'One click sets the whole look, on every screen; change anything after.' ) } ) );
	}
	function stylesFold() {
		return fold( 'styles', t( 'Styles' ), styleNow, looksBox(), h( 'div', { class: 'tsl-s-mystyles' }, h( 'span', { class: 'tsl-s-label', text: t( 'My styles' ) } ), stylesBox() ) );
	}
	const TABS_OF = { [ options.title.panel ]: 'message', [ options.on.panel ]: 'rules', [ options.active.panel ]: 'use' };
	const tabOf = ( c ) => TABS_OF[ c.panel ] || 'style';
	const groupsOf = ( tab ) => {
		const out = {};
		D.options.filter( ( c ) => c.panel !== options.layout.panel && tabOf( c ) === tab ).forEach( ( c ) => ( out[ c.panel ] = out[ c.panel ] || [] ).push( c ) );
		return Object.entries( out );
	};
	options.size.usual = 16;
	/** The options of the layout of this screen, as in Gallery: after Styles, in a row that folds; none, no row. */
	function ownBox() {
		const nodes = D.options.filter( ( c ) => c.panel === options.layout.panel && ! SCREEN_KEYS.includes( c.key ) ).map( ( c ) => {
			const { layouts, rest } = layoutRule( c.show_if );
			const node = control( Object.assign( {}, options[ c.key ], { show_if: null } ) );
			// Under the layout of this screen; and what else it needs (a picture, for where the picture goes).
			node.hidden = ! layouts.includes( layoutNow() ) || ! rest.every( shows );
			watchers.push( () => ( node.hidden = ! layouts.includes( layoutNow() ) || ! rest.every( shows ) ) );
			return node;
		} );
		const title = h( 'span', { class: 'tsl-s-fold__title' } );
		const own = h( 'details', { class: 'tsl-s-own', open: true }, h( 'summary', {}, title, icon( 'down' ) ), h( 'div', { class: 'tsl-s-own__in' }, nodes ) );
		watchers.push( () => {
			own.hidden = nodes.every( ( n ) => n.hidden );
			title.textContent = t( 'Options: %s', ( D.layouts.find( ( x ) => x.key === layoutNow() ) || { label: '' } ).label );
		} );
		return own;
	}
	function styleTab() {
		return [
			layoutBox(),
			stylesFold(),
			ownBox(),
			h( 'div', { class: 'tsl-s-groups' }, groupsOf( 'style' ).map( ( [ title, list ], i ) => P.groupBox( title, list.map( ( c ) => control( c ) ), i === 0 ) ) ),
		];
	}
	/** Groups of a tab, in the order given: [ key, title, [ option keys or nodes ] ]. */
	const grouped = ( list ) => h( 'div', { class: 'tsl-s-groups' }, list.map( ( [ key, title, items ], i ) => P.groupBox( title, items.map( ( x ) => ( typeof x === 'string' ? control( options[ x ] ) : x ) ), i < 2, key ) ) );
	function messageTab() {
		return [
			grouped( [
				[ 'words', t( 'Words' ), [ 'title', 'text' ] ],
				[ 'buttons', t( 'Buttons' ), [ 'button', 'link', 'button2', 'link2' ] ],
				[ 'picture', t( 'Picture or video' ), [ 'picture', 'picture_alt', 'video' ] ],
				[ 'countdown', t( 'Countdown' ), [ 'until', 'until_time', 'until_words' ] ],
				[ 'code', t( 'Discount code' ), [ 'code', 'code_words' ] ],
				[ 'signup', t( 'Email sign-up' ), [ 'signup', 'signup_name', 'signup_button', 'signup_consent', 'signup_thanks' ] ],
				[ 'form', t( 'A form of your site' ), [ 'form' ] ],
			] ),
		];
	}
	/* The pages and categories chosen, for Where: Only on, Not on. */
	function placesBox() {
		const id = 'tsl-p-places-' + ++uid;
		const chosen = h( 'ul', { class: 'tsl-p-places', 'aria-label': t( 'Chosen' ) } );
		const found = h( 'ul', { class: 'tsl-p-found', hidden: true } );
		let asked = 0;
		let timer = 0;
		const search = h( 'input', { type: 'search', class: 'tsl-s-input', id, placeholder: t( 'Search pages, posts, products, categories' ), autocomplete: 'off', oninput: () => {
			clearTimeout( timer );
			timer = setTimeout( look, 250 );
		}, onkeydown: ( e ) => {
			if ( e.key === 'Escape' && search.value ) {
				e.preventDefault();
				e.stopPropagation();
				search.value = '';
				found.hidden = true;
			}
		} } );
		async function look() {
			const words = search.value.trim();
			const mine = ++asked;
			if ( words.length < 2 ) {
				found.hidden = true;
				return;
			}
			const plain = ( html ) => new DOMParser().parseFromString( html || '', 'text/html' ).body.textContent; // WordPress writes an & as &#038;
			try {
				const q = ( type ) => api( { path: '/wp/v2/search?' + new URLSearchParams( { search: words, type, per_page: '8', _fields: 'id,title,subtype,type' } ) } );
				const [ posts, terms ] = await Promise.all( [ q( 'post' ), q( 'term' ) ] );
				if ( mine !== asked ) {
					return;
				}
				const list = posts.map( ( x ) => ( { kind: 'post', id: x.id, label: plain( x.title ) || '#' + x.id, what: x.subtype } ) ).concat( terms.map( ( x ) => ( { kind: 'term', id: x.id, label: plain( x.title ), what: x.subtype } ) ) );
				const taken = ( x ) => S.data.places.some( ( y ) => y.kind === x.kind && y.id === x.id );
				found.replaceChildren( ...( list.length ? list.map( ( x ) => h( 'li', {}, h( 'button', { type: 'button', disabled: taken( x ), onclick: () => {
					change( () => S.data.places.push( { kind: x.kind, id: x.id, label: x.label } ) );
					search.value = '';
					found.hidden = true;
					search.focus();
				} }, h( 'b', { text: x.label } ), h( 'small', { text: x.what } ) ) ) ) : [ h( 'li', { class: 'tsl-s-help', text: t( 'Nothing found.' ) } ) ] ) );
				found.hidden = false;
			} catch ( e ) {
				fail( e );
			}
		}
		const node = h( 'div', { class: 'tsl-s-field', 'data-control': 'places' }, h( 'label', { class: 'tsl-s-label', for: id, text: t( 'Pages and categories' ) } ), search, found, chosen, h( 'p', { class: 'tsl-s-help', text: t( 'A category counts for its page and for the posts or products in it.' ) } ) );
		let drawn = '';
		watchers.push( () => {
			node.hidden = ! [ 'only', 'not' ].includes( S.data.where );
			const sign = JSON.stringify( S.data.places );
			if ( sign !== drawn ) {
				drawn = sign;
				chosen.replaceChildren( ...S.data.places.map( ( x, i ) => h( 'li', {}, h( 'span', { text: x.label } ), iconBtn( t( 'Take away %s', x.label ), 'close', { class: 'tsl-s-icon tsl-s-icon--sm', onclick: () => change( () => S.data.places.splice( i, 1 ) ) } ) ) ) );
			}
		} );
		return node;
	}
	/** The days of the week, as seven buttons; none pressed is every day. Kept as digits: 1 Monday … 7 Sunday. */
	function weekdaysBox() {
		const id = 'tsl-p-days-' + ++uid;
		const names = [ t( 'Mon' ), t( 'Tue' ), t( 'Wed' ), t( 'Thu' ), t( 'Fri' ), t( 'Sat' ), t( 'Sun' ) ];
		const full = [ t( 'Monday' ), t( 'Tuesday' ), t( 'Wednesday' ), t( 'Thursday' ), t( 'Friday' ), t( 'Saturday' ), t( 'Sunday' ) ];
		const help = h( 'p', { class: 'tsl-s-help' } );
		const row = h( 'div', { class: 'tsl-p-days', role: 'group', 'aria-labelledby': id }, names.map( ( name, i ) => h( 'button', { type: 'button', class: 'tsl-p-day', 'aria-label': full[ i ], title: full[ i ], text: name, onclick: () => change( () => {
			const on = new Set( String( S.data.weekdays || '' ).split( '' ).filter( Boolean ) );
			const d = String( i + 1 );
			on.has( d ) ? on.delete( d ) : on.add( d );
			S.data.weekdays = on.size === 7 ? '' : [ ...on ].sort().join( '' );
		} ) } ) ) );
		watchers.push( () => {
			const on = String( S.data.weekdays || '' );
			[ ...row.children ].forEach( ( b, i ) => b.setAttribute( 'aria-pressed', String( on.includes( String( i + 1 ) ) ) ) );
			help.textContent = on ? t( 'Only on the days chosen, at the time of your site.' ) : t( 'None chosen: every day.' );
		} );
		return h( 'div', { class: 'tsl-s-field', 'data-control': 'weekdays' }, h( 'span', { class: 'tsl-s-label', id, text: t( 'Days of the week' ) } ), row, help );
	}
	function rulesTab() {
		return [
			grouped( [
				[ 'when', t( 'When it appears' ), [ 'on', 'delay', 'scroll', 'idle', 'target' ] ],
				[ 'where', t( 'Where' ), [ 'where', placesBox() ] ],
				[ 'who', t( 'For whom' ), [ 'who' ] ],
				[ 'days', t( 'Days and hours' ), [ 'from', 'to', weekdaysBox(), 'hours_from', 'hours_to' ] ],
				[ 'closed', t( 'Once it is closed' ), [ 'again' ] ],
			] ),
		];
	}

	/* Use it ------------------------------------------------------------------------------- */
	function copyRow( value, label ) {
		const code = h( 'input', { type: 'text', class: 'tsl-s-input tsl-s-code', readonly: true, value, 'aria-label': label, onfocus: ( e ) => e.target.select() } );
		const copy = btn( t( 'Copy' ), { onclick: async () => {
			try {
				await navigator.clipboard.writeText( value );
			} catch ( e ) {
				code.select();
				document.execCommand( 'copy' );
			}
			copy.textContent = t( 'Copied' );
			speak( t( 'Copied' ) );
			setTimeout( () => ( copy.textContent = t( 'Copy' ) ), 1600 );
		} } );
		return h( 'div', { class: 'tsl-s-row tsl-s-row--code' }, code, copy );
	}
	/** What visitors did with it, since it is on the site: totals only, nobody named. */
	function numbersBox() {
		const n = D.numbers || {};
		const share = ( part ) => ( n.seen ? ' (' + Math.round( ( part / n.seen ) * 100 ) + '%)' : '' );
		const facts = [
			[ t( 'Seen' ), n.seen || 0, '' ],
			[ t( 'Clicked' ), n.clicked || 0, share( n.clicked || 0 ) ],
			[ t( 'Closed' ), n.closed || 0, share( n.closed || 0 ) ],
		].concat( S.data.signup || n.joined ? [ [ t( 'Signed up' ), n.joined || 0, share( n.joined || 0 ) ] ] : [] );
		const reset = btn( t( 'Start again from zero' ), { class: 'tsl-s-btn tsl-s-btn--quiet', hidden: ! n.seen, onclick: async () => {
			if ( ! await window.TaseloAsk( { title: t( 'Start again from zero?' ), text: t( 'The numbers of this notice go back to zero. The sign-ups stay.' ), yes: t( 'Start again from zero' ), no: t( 'Cancel' ), danger: true } ) ) {
				return;
			}
			try {
				D.numbers = await api( { path: D.path + '/numbers', method: 'POST', data: { collection: D.collection, reset: true } } );
				refresh( true );
			} catch ( e ) {
				fail( e );
			}
		} } );
		return h( 'div', { class: 'tsl-s-plain tsl-p-stats' },
			h( 'h3', { text: t( 'Numbers' ) } ),
			h( 'dl', { class: 'tsl-p-facts' }, facts.map( ( [ label, value, more ] ) => h( 'div', {}, h( 'dt', { text: label } ), h( 'dd', {}, h( 'b', { text: Number( value ).toLocaleString() } ), more ? h( 'small', { text: more } ) : null ) ) ) ),
			h( 'p', { class: 'tsl-s-help', text: n.since ? t( 'Since %s, on this site only. Visits by people who are logged in do not count.', new Date( n.since * 1000 ).toLocaleDateString() ) : t( 'They start when the notice is on the site. Visits by people who are logged in do not count.' ) } ),
			reset
		);
	}
	function useTab() {
		const back = btn( t( 'Back to the published version' ), { onclick: async () => {
			if ( ! await window.TaseloAsk( { title: t( 'Back to the published version?' ), text: t( 'The changes since the last Publish will be lost.' ), yes: t( 'Back to the published version' ), no: t( 'Cancel' ), danger: true } ) ) {
				return;
			}
			clearTimeout( saveTimer );
			while ( saving ) {
				await saving;
			}
			try {
				const r = await api( { path: D.path + '/discard', method: 'POST', data: { collection: D.collection } } );
				S.data = r.data;
				rev = r.rev;
				hasDraft = false;
				pending = false;
				clearTimeout( saveTimer );
				past.length = future.length = 0;
				now = snapshot();
				status( 'saved' );
				refresh( true );
				preview( 0, true );
			} catch ( e ) {
				fail( e );
				pending && save(); // still here: what was about to be saved is
			}
		} } );
		watchers.push( () => ( back.hidden = ! hasDraft || ! live ) );
		const state = h( 'p', { class: 'tsl-s-help' } );
		watchers.push( () => {
			state.textContent = ! S.data.active ? t( 'Off: visitors do not see it.' ) : ! live ? t( 'It goes on the site when you choose Publish.' ) : hasDraft ? t( 'On the site; your latest changes go there when you choose Publish.' ) : t( 'On the site, by its rules.' );
		} );
		const todo = [
			S.data.picture && ! String( S.data.picture_alt || '' ).trim() && t( 'The picture has no description, for who cannot see it.' ),
			S.data.on === 'click' && ! String( S.data.target || '' ).trim() && t( 'It appears only with a click: put a link to %s in your pages, or choose the part to click in When.', D.anchor ),
			[ 'only', 'not' ].includes( S.data.where ) && ! S.data.places.length && t( 'Where: no page chosen yet.' ),
			S.data.to && S.data.from && S.data.to < S.data.from && t( 'Days: the last one comes before the first.' ),
			S.data.hours_from && S.data.hours_from === S.data.hours_to && t( 'Hours: it starts and ends at the same time, so it never shows.' ),
		].filter( Boolean );
		return [
			h( 'div', { class: 'tsl-s-use' }, control( options.active ), state ),
			numbersBox(),
			h( 'h3', { text: t( 'Open it with a link' ) } ),
			h( 'p', { class: 'tsl-s-help', text: t( 'A link to this address, in any page or menu, opens the notice: whatever its rules.' ) } ),
			copyRow( D.anchor, t( 'Link' ) ),
			h( 'h3', { text: t( 'In a page, as a card' ) } ),
			h( 'p', { class: 'tsl-s-help', text: t( 'Add the Taselo Popups block and choose this notice, or use the shortcode.' ) } ),
			copyRow( D.shortcode, t( 'Shortcode' ) ),
			todo.length ? h( 'div', { class: 'tsl-s-plain' }, h( 'h3', { text: t( 'To look at' ) } ), todo.map( ( text ) => h( 'p', { class: 'tsl-s-help', text } ) ) ) : null,
			h( 'div', { class: 'tsl-s-plain tsl-s-publishing' }, h( 'h3', { text: t( 'Publishing' ) } ), h( 'p', { class: 'tsl-s-help', text: t( 'Your site changes only when you choose Publish.' ) } ), back ),
			helpBox(),
		];
	}

	/* Rail ------------------------------------------------------------------------------- */
	const TABS = [ [ 'style', t( 'Design' ), styleTab ], [ 'message', t( 'Message' ), messageTab ], [ 'rules', t( 'When' ), rulesTab ], [ 'use', t( 'Use it' ), useTab ] ];
	const tabs = h( 'div', { class: 'tsl-s-tabs', role: 'tablist', 'aria-label': t( 'Settings' ) }, TABS.map( ( [ key, label ] ) => h( 'button', {
		type: 'button', role: 'tab', id: 'tsl-s-tab-' + key, 'aria-controls': 'tsl-s-panel', 'data-tab': key,
		onclick: () => {
			S.tab = key;
			refresh( true );
			panel.scrollTop = 0;
		},
		onkeydown: ( e ) => {
			const by = { ArrowLeft: -1, ArrowRight: 1 }[ e.key ];
			if ( by ) {
				e.preventDefault();
				const list = [ ...tabs.children ];
				const next = list[ ( list.indexOf( e.currentTarget ) + by * ( document.dir === 'rtl' ? -1 : 1 ) + list.length ) % list.length ];
				next.focus();
				next.click();
			}
		},
	}, icon( key ), h( 'span', { text: label } ) ) ) );
	const panel = h( 'div', { class: 'tsl-s-panel', id: 'tsl-s-panel', role: 'tabpanel', tabindex: '0' } );

	/* Find a setting */
	const places = D.options.map( ( c ) => ( { key: Object.values( LAYOUT ).includes( c.key ) || c.key === 'per_screen' ? 'layout' : c.key, label: c.label, panel: c.panel, words: plain( [ c.label, c.panel, c.help ].join( ' ' ) ), tab: tabOf( c ), device: Object.keys( LAYOUT ).find( ( d ) => LAYOUT[ d ] === c.key ) } ) );
	let results = [];
	let chosen = 0;
	const foundList = h( 'ul', { role: 'listbox', id: 'tsl-s-found', 'aria-label': t( 'Settings found' ) } );
	const foundNone = h( 'p', { class: 'tsl-s-help', text: t( 'No setting found.' ) } );
	const foundBox = h( 'div', { class: 'tsl-s-found', hidden: true, onpointerdown: ( e ) => e.preventDefault() }, foundList, foundNone );
	const point = ( i ) => {
		chosen = i;
		[ ...foundList.children ].forEach( ( li, n ) => li.setAttribute( 'aria-selected', String( n === i ) ) );
		foundList.children[ i ] ? settingInput.setAttribute( 'aria-activedescendant', 'tsl-s-found-' + i ) : settingInput.removeAttribute( 'aria-activedescendant' );
	};
	const showFound = ( on ) => {
		foundBox.hidden = ! on;
		settingInput.setAttribute( 'aria-expanded', String( on ) );
	};
	function drawFound( text ) {
		const words = plain( text ).split( /\s+/ ).filter( Boolean );
		results = places.filter( ( p ) => words.every( ( w ) => p.words.includes( w ) ) ).slice( 0, 12 );
		foundList.replaceChildren( ...results.map( ( p, i ) => h( 'li', { role: 'option', id: 'tsl-s-found-' + i, 'aria-selected': 'false', onclick: () => take( i ), onpointermove: () => chosen !== i && point( i ) }, h( 'b', { text: p.label } ), h( 'small', { text: [ ...new Set( [ TABS.find( ( x ) => x[ 0 ] === p.tab )[ 1 ], p.panel ] ) ].join( ' · ' ) } ) ) ) );
		foundList.hidden = ! results.length;
		foundNone.hidden = !! results.length;
		showFound( words.length > 0 );
		point( 0 );
	}
	function take( i ) {
		const p = results[ i ];
		if ( ! p ) {
			return;
		}
		settingInput.value = '';
		showFound( false );
		S.tab = p.tab;
		if ( p.device ) {
			device( p.device );
		}
		refresh( true );
		const node = panel.querySelector( '[data-control="' + p.key + '"]' );
		if ( ! node || node.hidden ) {
			toast( t( 'This setting needs another one first: another layout, a picture, or another choice.' ) );
			return;
		}
		const box = node.closest( 'details' );
		if ( box ) {
			box.open = true;
		}
		node.scrollIntoView( { block: 'center' } );
		const field = node.querySelector( 'input, select, button' );
		if ( field ) {
			field.focus( { preventScroll: true } );
		}
		node.classList.add( 'is-found' );
		setTimeout( () => node.classList.remove( 'is-found' ), 2400 );
	}
	const settingFind = finder( t( 'Find a setting' ), drawFound, {
		role: 'combobox', 'aria-autocomplete': 'list', 'aria-expanded': 'false', 'aria-controls': 'tsl-s-found',
		onblur: () => showFound( false ),
		onkeydown: ( e ) => {
			const by = { ArrowDown: 1, ArrowUp: -1 }[ e.key ];
			if ( by && results.length && ! foundBox.hidden ) {
				e.preventDefault();
				point( ( chosen + by + results.length ) % results.length );
			} else if ( e.key === 'Enter' && ! foundBox.hidden ) {
				e.preventDefault();
				take( chosen );
			} else if ( e.key === 'Escape' ) {
				e.target.value = '';
				showFound( false );
			}
		},
	} );
	const settingInput = settingFind.querySelector( 'input' );
	/* First steps ------------------------------------------------------------------------------------------
	   As in Gallery: four steps from a new notice to the site, ticked by what has really been done. They stay
	   away once a notice of the site is published, or when they are hidden. */
	const STEPS_KEY = 'taseloPopupsSteps-' + D.user;
	const stepsKept = ( () => {
		try {
			return JSON.parse( store.get( STEPS_KEY ) || '{}' ) || {};
		} catch ( e ) {
			return {};
		}
	} )();
	const keepSteps = () => store.set( STEPS_KEY, JSON.stringify( stepsKept ) );
	const stepsHere = stepsKept[ D.collection ] || ( stepsKept[ D.collection ] = {} );
	const anyLive = ( D.notices || [] ).some( ( x ) => x.live && x.id !== D.collection );
	let stepsOn = ! stepsKept.off && ! anyLive;
	const written = () => !! ( String( S.data.title || '' ).trim() || String( S.data.text || '' ).trim() );
	const STEPS = [
		{ key: 'write', label: 'Write the message', help: 'A heading, a few words, and a button if it leads somewhere.', done: written, go: () => ( S.tab = 'message' ) },
		{ key: 'design', label: 'Choose how it looks', help: 'In Design, the layout, and its colours.', done: () => !! stepsHere.design, go: () => ( S.tab = 'style' ) },
		{ key: 'rules', label: 'Choose when it appears', help: 'In When: when, where, for whom, and what happens once it is closed.', done: () => !! stepsHere.rules, go: () => ( S.tab = 'rules' ) },
		{ key: 'published', label: 'Publish', help: 'Your site changes when you choose Publish.', done: () => !! stepsHere.published, go: () => ( publishBtn.disabled ? null : publishBtn.click() ) },
	];
	const stepsList = h( 'ol', { class: 'tsl-s-steps__list' } );
	const stepsCount = h( 'span', { class: 'tsl-s-steps__count' } );
	const stepsBar = h( 'span', { class: 'tsl-s-steps__bar', 'aria-hidden': 'true' }, h( 'span' ) );
	const stepsNext = h( 'div', { class: 'tsl-s-steps__next' } );
	const stepsMore = h( 'details', { class: 'tsl-s-steps__more' }, h( 'summary', {}, h( 'span', { text: t( 'All the steps' ) } ), icon( 'down' ) ), stepsList );
	const stepsBox = h( 'section', { class: 'tsl-s-steps', 'aria-label': t( 'First steps' ), hidden: true },
		h( 'div', { class: 'tsl-s-steps__head' }, h( 'strong', { text: t( 'First steps' ) } ), stepsCount, iconBtn( t( 'Hide the first steps' ), 'close', { class: 'tsl-s-icon tsl-s-steps__off', onclick: () => {
			stepsKept.off = true;
			keepSteps();
			stepsOn = false;
			refresh( true ); // Use it offers them again
			settingInput.focus();
			speak( t( 'The first steps are hidden. Use it shows them again.' ) );
		} } ) ),
		stepsBar, stepsNext, stepsMore );
	let stepsSign = '';
	/** A step taken: its tab opens, and the focus goes there (the first cell, for the first step). */
	function takeStep( step ) {
		step.go();
		refresh( true );
		panel.scrollTop = 0;
		if ( step.key === 'write' ) {
			focusFirst();
			return;
		}
		const at = tabs.querySelector( '[aria-selected="true"]' );
		if ( at && step.key !== 'published' ) {
			at.focus( { preventScroll: true } );
		}
	}
	function updateSteps() {
		// What has been done since: Design and Rules looked at with words in the notice; a version on the site.
		const seen = { style: 'design', rules: 'rules' }[ S.tab ];
		if ( seen && written() && ! stepsHere[ seen ] ) {
			stepsHere[ seen ] = 1;
			keepSteps();
		}
		if ( live && ! hasDraft && ! pending && written() && ! stepsHere.published ) {
			stepsHere.published = 1;
			keepSteps();
		}
		const done = STEPS.map( ( x ) => x.done() );
		const count = done.filter( Boolean ).length;
		const next = STEPS[ done.indexOf( false ) ];
		const sign = ( stepsOn ? 1 : 0 ) + done.join() + S.tab;
		if ( sign === stepsSign ) {
			return;
		}
		stepsSign = sign;
		stepsBox.hidden = ! stepsOn;
		if ( ! stepsOn ) {
			return;
		}
		stepsCount.textContent = t( '%1$d of %2$d', count, STEPS.length );
		stepsBar.firstChild.style.width = ( 100 * count / STEPS.length ) + '%';
		stepsList.replaceChildren( ...STEPS.map( ( x, i ) => h( 'li', { class: done[ i ] ? 'is-done' : x === next ? 'is-next' : '' },
			h( 'button', { type: 'button', class: 'tsl-s-steps__step', onclick: () => takeStep( x ) }, h( 'span', { class: 'tsl-s-steps__tick', 'aria-hidden': 'true' }, done[ i ] ? icon( 'check' ) : String( i + 1 ) ), h( 'span', { text: t( x.label ) } ),
				done[ i ] ? h( 'span', { class: 'screen-reader-text', text: t( 'Done' ) } ) : null )
		) ) );
		const had = stepsBox.contains( document.activeElement ); // a step taken from here: the focus stays here
		stepsNext.replaceChildren( ...[ next ? h( 'p', {}, h( 'strong', { text: t( next.label ) } ), ' ', h( 'span', { class: 'tsl-s-help', text: t( next.help ) } ) ) : h( 'p', { text: t( 'Done: this notice is on your site.' ) } ),
			next ? btn( t( next.key === 'published' ? 'Publish' : 'Go there' ), { class: 'tsl-s-btn tsl-s-btn--main', onclick: () => takeStep( next ) } ) : null ].filter( Boolean ) ); // a null would be written as "null"
		if ( had && ! document.querySelector( 'dialog[open]' ) && document.activeElement === document.body ) {
			( stepsNext.querySelector( 'button' ) || stepsBox.querySelector( '.tsl-s-steps__off' ) ).focus( { preventScroll: true } );
		}
	}
	onStatus = updateSteps;
	/** Once, for who opens a notice for the first time: what the four steps are. */
	function welcome() {
		stepsKept.welcomed = true;
		keepSteps();
		const box = ask( t( 'Welcome to Taselo Popups' ), [
			h( 'p', { text: t( 'Four steps, and your notice is on your site:' ) } ),
			h( 'ol', { class: 'tsl-s-welcome' }, STEPS.map( ( x ) => h( 'li', {}, h( 'strong', { text: t( x.label ) } ), h( 'span', { class: 'tsl-s-help', text: t( x.help ) } ) ) ) ),
			h( 'p', { class: 'tsl-s-help' }, t( 'The first steps stay at the top of the options, and tick themselves as you go.' ) + ' ', h( 'a', { href: 'https://taselo.com/docs/popups', target: '_blank', rel: 'noopener', text: t( 'Read the guide' ) } ) ),
		], null, t( 'Start: write the message' ) );
		box.classList.add( 'tsl-s-ask--welcome' );
		box.addEventListener( 'close', () => focusFirst() );
	}
	/** The first field of Message: where one starts to write. */
	function focusFirst() {
		go( 'message' );
		const field = panel.querySelector( '[data-control="title"] input' );
		if ( field ) {
			field.focus();
		}
	}
	/** In Use it: the guide, and the steps again for who hid them. */
	function helpBox() {
		return h( 'div', { class: 'tsl-s-plain tsl-s-helpbox' },
			h( 'h3', { text: t( 'Help' ) } ),
			h( 'a', { class: 'tsl-s-link', href: 'https://taselo.com/docs/popups', target: '_blank', rel: 'noopener', text: t( 'Read the guide' ) } ),
			stepsOn ? null : btn( t( 'Show the first steps' ), { class: 'tsl-s-link', onclick: () => {
				stepsKept.off = false;
				keepSteps();
				stepsOn = true;
				updateSteps();
				refresh( true );
				stepsBox.querySelector( 'button' ).focus();
			} } )
		);
	}
	const rail = h( 'aside', { class: 'tsl-s-rail', id: 'tsl-s-rail' }, h( 'div', { class: 'tsl-s-settings', role: 'search' }, settingFind, foundBox, stepsBox ), tabs, panel );

	let built = '';
	function refresh( all ) {
		const sign = S.tab + S.styles.length;
		if ( all || sign !== built ) {
			built = sign;
			const at = panel.scrollTop;
			watchers = [];
			panel.replaceChildren( ...TABS.find( ( x ) => x[ 0 ] === S.tab )[ 2 ]().flat().filter( Boolean ) );
			panel.setAttribute( 'aria-labelledby', 'tsl-s-tab-' + S.tab );
			panel.scrollTop = at;
			tabs.querySelectorAll( 'button' ).forEach( ( b ) => {
				const on = b.dataset.tab === S.tab;
				b.setAttribute( 'aria-selected', String( on ) );
				b.tabIndex = on ? 0 : -1;
			} );
		}
		watchers.forEach( ( fn ) => fn() );
		drawCheck();
		updateSteps();
		undoBtn.disabled = ! past.length;
		redoBtn.disabled = ! future.length;
		if ( document.activeElement !== nameInput ) {
			nameInput.value = S.name;
		}
	}
	document.addEventListener( 'keydown', ( e ) => {
		const inField = e.target.closest && e.target.closest( 'input:not([type="checkbox"], [type="range"], [type="color"]), textarea, dialog' );
		if ( ( e.metaKey || e.ctrlKey ) && ! e.altKey && ! inField && ! document.body.classList.contains( 'modal-open' ) ) {
			const key = e.key.toLowerCase();
			if ( key === 'z' || key === 'y' ) {
				e.preventDefault();
				( key === 'y' || e.shiftKey ? redo : undo )();
			}
		} else if ( e.key === '/' && ! inField && ! P.acting && ! e.target.closest( 'select' ) ) {
			e.preventDefault();
			if ( root.classList.contains( 'is-alone' ) ) {
				showRail( true );
			}
			settingInput.focus();
		}
	} );

	/* Start ------------------------------------------------------------------------------ */
	root.replaceChildren( header, h( 'div', { class: 'tsl-s-body' }, stage, rail ), toasts );
	drawExpanded();
	P.railAsLeft();
	height();
	status( 'saved' );
	device( 'computer' );
	refresh( true );
	if ( params.has( 'made' ) ) {
		params.delete( 'made' );
		history.replaceState( null, '', location.pathname + '?' + params );
		focusFirst();
	}
	if ( stepsOn && ! stepsKept.welcomed ) {
		welcome();
	}
} )();
