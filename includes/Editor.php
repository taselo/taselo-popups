<?php
/**
 * The panel of taselo.popups: the notice on a real page of the site, autosave, undo, draft and publish.
 *
 * Every change is kept in a draft. The site shows the published version until the draft is published.
 * Each save carries the number of the last one it knows, so two people cannot overwrite each other unnoticed.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class Editor {

	public const PAGE    = 'taselo_popups_frame';
	private const STYLES = 'taselo_popups_styles';

	public function __construct( private Plugin $plugin ) {}

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		add_action( 'template_redirect', array( $this, 'page' ), 0 );
		add_action( 'admin_enqueue_scripts', array( $this, 'clothes' ), 5 );
	}

	/** The panel expanded for who left it so, before the page is drawn. */
	public function clothes( string $hook ): void {
		if ( ! str_ends_with( $hook, '_page_taselo-popups' ) || ! current_user_can( $this->plugin->capability() ) ) {
			return;
		}
		wp_register_script( 'taselo-popups-expanded', false, array(), (string) $this->plugin->get( 'version' ), false );
		wp_add_inline_script( 'taselo-popups-expanded', 'try{if(localStorage.getItem(' . wp_json_encode( 'taseloPopupsExpanded-' . get_current_user_id() ) . '))document.documentElement.classList.add("tsl-expanded")}catch(e){}' );
		wp_enqueue_script( 'taselo-popups-expanded' );
	}

	public function routes(): void {
		$allowed = fn() => current_user_can( $this->plugin->capability() );
		register_rest_route(
			'taselo/v1',
			'/popups/settings',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'settings' ),
				'permission_callback' => static fn() => current_user_can( 'manage_options' ),
			)
		);
		foreach ( array( 'preview', 'draft', 'discard', 'create', 'copy', 'rename', 'order', 'trash', 'styles', 'numbers', 'all', 'pages' ) as $name ) {
			register_rest_route(
				'taselo/v1',
				'/popups/' . $name,
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, $name ),
					'permission_callback' => $allowed,
				)
			);
		}
	}

	/** The numbers of a notice; with reset, back to zero first. */
	public function numbers( WP_REST_Request $request ): WP_REST_Response {
		$id = $this->asked( $request->get_param( 'collection' ) );
		if ( null === $id ) {
			return $this->gone();
		}
		if ( $request->get_param( 'reset' ) ) {
			Visitors::reset( $id );
		}
		return new WP_REST_Response( Visitors::numbers( $id ) );
	}

	/**
	 * Pages of the site, to choose a part of one with a click: those asked for by name, or the home page, the ones the
	 * notice shows on, and the last ones changed.
	 */
	public function pages( WP_REST_Request $request ): WP_REST_Response {
		$search = mb_substr( sanitize_text_field( (string) $request->get_param( 'search' ) ), 0, 80 );
		$types  = array_values( array_diff( get_post_types( array( 'public' => true, 'publicly_queryable' => true ) ) + array( 'page' => 'page' ), array( 'attachment' ) ) );
		$out    = array();
		$add    = static function ( string $title, mixed $url, string $kind ) use ( &$out ): void {
			$path = is_string( $url ) ? (string) wp_make_link_relative( $url ) : '';
			if ( '' !== $path ) {
				$out[ $path ] ??= array( 'title' => '' !== trim( $title ) ? html_entity_decode( wp_strip_all_tags( $title ), ENT_QUOTES, 'UTF-8' ) : $path, 'path' => $path, 'kind' => $kind );
			}
		};
		$post = static fn( \WP_Post $p ) => $add( $p->post_title, get_permalink( $p ), (string) ( get_post_type_object( $p->post_type )->labels->singular_name ?? '' ) );
		if ( '' === $search ) {
			$add( __( 'Home page', 'taselo-popups' ), home_url( '/' ), '' );
			foreach ( array_slice( (array) $request->get_param( 'places' ), 0, 20 ) as $place ) {
				$id   = absint( is_array( $place ) ? $place['id'] ?? 0 : 0 );
				$term = $id && 'term' === ( $place['kind'] ?? '' ) ? get_term( $id ) : null;
				$page = $id && 'post' === ( $place['kind'] ?? '' ) ? get_post( $id ) : null;
				if ( $term instanceof \WP_Term ) {
					$add( $term->name, get_term_link( $term ), (string) ( get_taxonomy( $term->taxonomy )->labels->singular_name ?? '' ) );
				} elseif ( $page && 'publish' === $page->post_status && in_array( $page->post_type, $types, true ) ) {
					$post( $page );
				}
			}
		}
		$found = get_posts( array( 'post_type' => '' === $search ? 'page' : $types, 'post_status' => 'publish', 's' => $search, 'numberposts' => 12, 'orderby' => '' === $search ? 'modified' : 'relevance', 'suppress_filters' => false ) );
		array_map( $post, $found );
		return new WP_REST_Response( array( 'pages' => array_slice( array_values( $out ), 0, 12 ) ) );
	}

	/** The settings of the whole site, for administrators only. */
	public function settings( WP_REST_Request $request ): WP_REST_Response {
		Settings::save( (array) $request->get_json_params() );
		return new WP_REST_Response( Settings::now( $this->plugin ) );
	}

	/** The notice asked for, if it is there. */
	public function asked( mixed $id ): ?string {
		$id = is_string( $id ) ? sanitize_key( $id ) : '';
		return '' !== $id && isset( $this->plugin->store()->collections()[ $id ] ) && current_user_can( 'edit_post', $this->plugin->store()->entry( $id ) ) ? $id : null;
	}

	private function wrong( string $code, string $message, int $status ): WP_REST_Response {
		return new WP_REST_Response( array( 'code' => $code, 'message' => $message ), $status );
	}

	private function gone(): WP_REST_Response {
		return $this->wrong( 'taselo_gone', __( 'This notice has been deleted.', 'taselo-popups' ), 404 );
	}

	/** Unsaved data in, HTML out: the notice as the site writes it, to be shown at once in the preview. */
	public function preview( WP_REST_Request $request ): WP_REST_Response {
		$clean  = $this->plugin->clean( (array) $request->get_param( 'data' ) );
		/** An add-on that shows other words on some pages: the ones being written, here. */
		$clean  = (array) apply_filters( 'taselo_popups_preview', $clean );
		$sample = '' === trim( (string) $clean['title'] ) && '' === trim( (string) $clean['text'] ) && '' === (string) $clean['picture'] // a picture alone is a notice
			&& ! apply_filters( 'taselo_popups_has_words', false, $clean ); // as is what an add-on puts in it
		if ( $sample ) {
			// No words yet: the preview shows words for the shape, in grey; the site never has them.
			$clean['title'] = __( 'Your heading', 'taselo-popups' );
			$clean['text']  = __( 'A few words for your visitors.', 'taselo-popups' );
			if ( '' === (string) $clean['button'] && ! $clean['signup'] && '' === (string) $clean['code'] ) {
				$clean['button'] = __( 'A button', 'taselo-popups' );
			}
		}
		$html = $this->plugin->notice( $clean, 'preview' );
		if ( $sample ) {
			$html = (string) preg_replace( '~^<div class="tsl-ntc"~', '<div class="tsl-ntc" data-sample=""', $html, 1 );
		}
		return new WP_REST_Response( array( 'html' => $html ) );
	}

	public function draft( WP_REST_Request $request ): WP_REST_Response {
		$store = $this->plugin->store();
		$id    = $this->asked( $request->get_param( 'collection' ) );
		if ( null === $id ) {
			return $this->gone();
		}
		if ( (int) $request->get_param( 'rev' ) !== $store->rev( $id ) && ! $request->get_param( 'force' ) ) {
			return $this->wrong( 'taselo_changed', __( 'Someone else has changed this notice.', 'taselo-popups' ), 409 );
		}
		if ( is_string( $request->get_param( 'name' ) ) ) {
			$store->rename( $id, $request->get_param( 'name' ) );
		}
		$rev = $store->write( $id, (array) $request->get_param( 'data' ) );
		if ( $request->get_param( 'publish' ) ) {
			$store->publish( $id );
		}
		$info = $store->info( $id );
		return new WP_REST_Response( array( 'rev' => $rev, 'draft' => (bool) ( $info['draft'] ?? false ), 'live' => (bool) ( $info['live'] ?? false ) ) );
	}

	/** Back to the published version. */
	public function discard( WP_REST_Request $request ): WP_REST_Response {
		$id = $this->asked( $request->get_param( 'collection' ) );
		if ( null === $id ) {
			return $this->gone();
		}
		$this->plugin->store()->discard( $id );
		return new WP_REST_Response( array( 'data' => $this->plugin->clean( $this->plugin->store()->draft( $id ) ), 'rev' => $this->plugin->store()->rev( $id ) ) );
	}

	private function made( string $id ): WP_REST_Response {
		return '' === $id ? $this->wrong( 'taselo_not_made', __( 'WordPress could not save the notice.', 'taselo-popups' ), 500 ) : new WP_REST_Response( array( 'id' => $id, 'name' => $this->plugin->store()->name( $id ) ) );
	}

	public function create( WP_REST_Request $request ): WP_REST_Response {
		$data = array_replace( Framework\Options::resolve( $this->plugin->options(), array(), array() ), (array) $request->get_param( 'data' ) );
		return $this->made( $this->plugin->store()->add( (string) $request->get_param( 'name' ), $data ) );
	}

	public function copy( WP_REST_Request $request ): WP_REST_Response {
		$id = $this->asked( $request->get_param( 'id' ) );
		if ( null === $id ) {
			return $this->gone();
		}
		return $this->made( $this->plugin->store()->create( $this->plugin->store()->name( $id ), $id ) );
	}

	public function rename( WP_REST_Request $request ): WP_REST_Response {
		$id = $this->asked( $request->get_param( 'id' ) );
		if ( null === $id ) {
			return $this->gone();
		}
		$this->plugin->store()->rename( $id, (string) $request->get_param( 'name' ) );
		return $this->lists();
	}

	/** The notices in the order given: when two are due at once, the one before shows. */
	public function order( WP_REST_Request $request ): WP_REST_Response {
		$this->plugin->store()->arrange( array_filter( array_slice( (array) $request->get_param( 'ids' ), 0, 2000 ), 'is_string' ) );
		return $this->lists();
	}

	/** The list and the trash as they are now: after some notices came from elsewhere. */
	public function all(): WP_REST_Response {
		return $this->lists();
	}

	private function lists( array $more = array() ): WP_REST_Response {
		return new WP_REST_Response( array( 'notices' => $this->notices(), 'trash' => $this->plugin->store()->buried() ) + $more );
	}

	public function trash( WP_REST_Request $request ): WP_REST_Response {
		$store = $this->plugin->store();
		$id    = is_string( $request->get_param( 'id' ) ) ? sanitize_key( $request->get_param( 'id' ) ) : '';
		$entry = '' !== $id ? $store->entry( $id ) : 0;
		if ( ! $entry || ! current_user_can( 'delete_post', $entry ) ) {
			return $this->lists();
		}
		match ( $request->get_param( 'action' ) ) {
			'move'    => $store->bury( $id ),
			'restore' => $store->unbury( $id ),
			'delete'  => $store->erase( $id ),
			default   => null,
		};
		return $this->lists();
	}

	/** @return array<int, array<string, mixed>> */
	public function my_styles(): array {
		$saved = get_option( self::STYLES, array() );
		return is_array( $saved ) ? array_values( $saved ) : array();
	}

	public function styles( WP_REST_Request $request ): WP_REST_Response {
		$keys = array_flip( Plugin::style_keys() );
		$out  = array();
		foreach ( array_slice( (array) $request->get_param( 'styles' ), 0, 200 ) as $style ) {
			$name = is_array( $style ) ? mb_substr( sanitize_text_field( (string) ( $style['name'] ?? '' ) ), 0, 40 ) : '';
			if ( '' !== $name ) {
				$out[] = array(
					'id'     => sanitize_key( (string) ( $style['id'] ?? '' ) ) ?: uniqid(),
					'name'   => $name,
					'values' => array_intersect_key( Framework\Options::resolve( $this->plugin->options(), (array) ( $style['values'] ?? array() ), array() ), $keys ),
				);
			}
		}
		update_option( self::STYLES, $out, false );
		return new WP_REST_Response( $out );
	}

	/** @return array<int, array<string, mixed>> */
	public function notices(): array {
		$uses = Uses::map();
		$out  = array();
		update_meta_cache( 'post', array_filter( array_map( array( $this->plugin->store(), 'entry' ), array_map( 'strval', array_keys( $this->plugin->store()->collections() ) ) ) ) ); // the numbers of all, in one question
		foreach ( $this->plugin->store()->collections() as $id => $name ) {
			$info  = $this->plugin->store()->info( (string) $id );
			// A layout that is not here any more (an add-on switched off) shows as a popup, on the site and in the list.
			$info['layouts'] = array_map( static fn( $key ): string => 'none' === $key || isset( Layouts::all()[ $key ] ) ? (string) $key : 'popup', (array) ( $info['layouts'] ?? array() ) );
			$out[] = array_intersect_key( $info, array_flip( array( 'title', 'words', 'layouts', 'active', 'on', 'where', 'places', 'look', 'draft', 'live', 'time' ) ) ) + array(
				'id'    => (string) $id,
				'name'  => $name,
				'pages' => $uses[ $id ] ?? array(),
				'src'   => Cover::url( (string) $id, (int) ( $info['time'] ?? 0 ) ),
				'numbers' => Visitors::numbers( (string) $id ),
			);
		}
		return $out;
	}

	/** What Taselo Hub shows. */
	public function summary(): array {
		$notices = $this->notices();
		$count   = count( $notices );
		$on      = count( array_filter( $notices, static fn( array $n ): bool => ! empty( $n['live'] ) && ! empty( $n['active'] ) ) );
		$wait    = array_values( array_filter( $notices, static fn( array $n ): bool => ! empty( $n['draft'] ) && ! empty( $n['live'] ) ) );
		$at      = static fn( string $more ): string => admin_url( 'admin.php?page=taselo-popups' . $more );
		usort( $notices, static fn( array $a, array $b ): int => (int) ( $b['time'] ?? 0 ) <=> (int) ( $a['time'] ?? 0 ) );
		$tell = array(
			'facts'  => $count ? array(
				array( number_format_i18n( $count ), _n( 'notice', 'notices', $count, 'taselo-popups' ) ),
				array( number_format_i18n( $on ), __( 'on the site', 'taselo-popups' ) ),
			) : array(),
			'open'   => $count ? __( 'Open the notices', 'taselo-popups' ) : __( 'Create your first notice', 'taselo-popups' ),
			'new'    => $count ? array( __( 'New notice', 'taselo-popups' ), $at( '&new=1' ) ) : array(),
			'settings' => current_user_can( 'manage_options' ) ? $at( '&settings=1' ) : '', // as in Gallery: Settings on its card in the Hub
			'todo'   => $wait ? array(
				/* translators: %d: how many notices. */
				sprintf( _n( '%d notice has changes that are not on the site yet.', '%d notices have changes that are not on the site yet.', count( $wait ), 'taselo-popups' ), count( $wait ) ),
				__( 'Look at them', 'taselo-popups' ),
				$at( '&collection=' . rawurlencode( $wait[0]['id'] ) ),
			) : array(),
			'recent' => array_map(
				static fn( array $n ): array => array( 'title' => $n['name'], 'url' => $at( '&collection=' . rawurlencode( $n['id'] ) ), 'src' => Cover::url( $n['id'], (int) ( $n['time'] ?? 0 ) ) ),
				array_slice( $notices, 0, 4 )
			),
			'levels' => array(
				array(
					'name'  => __( 'What it does', 'taselo-popups' ),
					'state' => 'on',
					'items' => array(
						__( 'Notices and views without limits, and no "made with" line', 'taselo-popups' ),
						__( 'Six layouts for every screen: Popup, Bar, Corner, Side panel, Hint and Door sign', 'taselo-popups' ),
						__( 'A heading, a message with bold and links, a picture or a video, two buttons, a countdown', 'taselo-popups' ),
						__( 'A form already on your site, chosen from a list', 'taselo-popups' ),
						__( 'A discount code that visitors copy with one tap', 'taselo-popups' ),
						__( 'Email sign-ups kept on your site, with the box to agree, downloaded as a CSV file', 'taselo-popups' ),
						__( 'When it appears: at once, after scrolling, at a part of the page you click, when the visitor stops or is about to leave, with a click', 'taselo-popups' ),
						__( 'Where, for whom, from which day to which, on which days of the week and at which hours, and what happens once it is closed', 'taselo-popups' ),
						__( 'How many saw it, clicked it and closed it, without knowing who', 'taselo-popups' ),
						__( 'Never two at once: one notice that stops the visitor at a time', 'taselo-popups' ),
						__( 'My styles: save a look and use it again', 'taselo-popups' ),
						__( 'Light or dark, as the phone or computer of the visitor', 'taselo-popups' ),
						__( 'Popups of Popup Maker, Popup Builder and Hustle copied here; notices moved between sites with a file', 'taselo-popups' ),
						__( 'Translated with WPML and Polylang', 'taselo-popups' ),
					),
				),
			),
		);
		/** An add-on adds what it brings. */
		return (array) apply_filters( 'taselo_popups_hub', $tell );
	}

	/**
	 * The options, as the panel draws them. One of an add-on may say its group in its tab (group: one that is there, or a
	 * new one with its group_name), and what its own control needs (more).
	 */
	private function options(): array {
		$all  = $this->plugin->options();
		$more = array_column( $all, null, 'key' );
		return array_map( static fn( array $o ): array => $o + array_intersect_key( $more[ $o['key'] ] ?? array(), array_flip( array( 'group', 'group_name', 'more' ) ) ), Framework\Options::for_editor( $all, array() ) );
	}

	/** Everything the panel needs, sent with the page. */
	public function data( string $collection ): array {
		$asked   = isset( $_GET['collection'] ) ? sanitize_key( wp_unslash( $_GET['collection'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
		$lost    = '' !== $asked && $asked !== $collection; // in the trash or deleted: the list, never another one in its place
		$home    = '' === $collection || $lost || ! isset( $_GET['collection'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
		$store   = $this->plugin->store();
		$info    = '' !== $collection ? $store->info( $collection ) : array();
		$layouts = array();
		foreach ( Layouts::all() as $key => $layout ) {
			$layouts[] = array( 'key' => $key, 'label' => $layout['label'], 'text' => $layout['text'], 'family' => (string) ( $layout['family'] ?? '' ), 'sets' => (object) ( $layout['sets'] ?? array() ), 'of' => (string) ( $layout['of'] ?? '' ), 'group' => (string) ( $layout['group'] ?? '' ), 'ask' => (string) ( $layout['ask'] ?? '' ), 'style' => (string) ( $layout['style'] ?? '' ), 'art' => (string) ( $layout['art'] ?? '' ), 'looks' => Plugin::looks_of( $layout ), 'fill' => (string) ( $layout['fill'] ?? '' ), 'guide' => array_values( (array) ( $layout['guide'] ?? array() ) ) ); // of, group, ask, style: a layout with its styles; art: its drawing, for a layout of an add-on; fill, guide: how it is filled
		}
		$data = array(
			'collection' => $collection,
			'name'       => '' !== $collection ? $store->name( $collection ) : '',
			'home'       => $home,
			'lost'       => $lost ? $asked : '',
			'data'       => $this->plugin->clean( '' !== $collection ? $store->draft( $collection ) : array() ),
			'rev'        => '' !== $collection ? $store->rev( $collection ) : 0,
			'draft'      => (bool) ( $info['draft'] ?? false ),
			'live'       => (bool) ( $info['live'] ?? false ),
			'waits'      => '' !== $collection && Site::waits( $store->draft( $collection ) ), // for an add-on that is not on
			'notices'    => $this->notices(),
			'trash'      => $store->buried(),
			'options'    => $this->options(),
			'defaults'   => Framework\Options::resolve( $this->plugin->options(), array(), array() ),
			'layouts'    => $layouts,
			'stops'      => Layouts::stops(),
			'kinds'      => Layouts::kinds(),
			'styleKeys'  => Plugin::style_keys(),
			'styles'     => $this->my_styles(),
			'yours'      => self::yours(), // the colours of the site, chosen in the Settings, as a quick style
			'user'       => get_current_user_id(),
			'settings'   => current_user_can( 'manage_options' ) ? Settings::now( $this->plugin ) : null,
			'import'     => $home ? array_map( static fn( array $s ): array => array( 'key' => $s['key'], 'label' => $s['label'], 'new' => count( array_filter( $s['popups'], static fn( array $p ): bool => ! $p['done'] && '' === $p['note'] ) ) ), ( new Import( $this->plugin ) )->lists() ) : array(), // popups of other plugins
			'signups'    => People::allowed() ? array( 'count' => People::count() ) : null, // the email addresses: administrators only
			'numbers'    => '' !== $collection ? Visitors::numbers( $collection ) : null,
			'shortcode'  => '[taselo_popups collection="' . $collection . '"]',
			'anchor'     => '#' . $collection,
			'placeKinds' => $home ? array() : array_map( static fn( $type ): string => (string) $type->labels->singular_name, get_post_types( array( 'public' => true ), 'objects' ) + get_taxonomies( array( 'public' => true ), 'objects' ) ), // what is found in Where
			'frame'      => add_query_arg( array( self::PAGE => wp_create_nonce( self::PAGE ), 'taselo_notice' => $collection ), home_url( '/' ) ),
			'forms'      => $home ? array() : Forms::all(), // made with form plugins, to put one in the notice
			'path'       => '/taselo/v1/popups',
			'site'       => home_url( '/' ),
			'elementor'  => did_action( 'elementor/loaded' ) > 0,
			'text'       => Texts::all(),
		);
		// The review, the news and one other Taselo plugin, at the top of the list once something of it is on the site (Asks.php).
		$data['ask'] = $home ? Framework\Asks::data( $this->plugin, (bool) array_filter( array_column( $data['notices'], 'live' ) ) ) : null;
		/** An add-on adds what its panel needs. */
		return (array) apply_filters( 'taselo_popups_panel_data', $data );
	}

	/**
	 * The preview: a page of the site (the home page, or the one where a part is chosen) as a visitor sees it, with no
	 * notice of its own. The panel sends the notice being made, and it is shown there at once.
	 */
	public function page(): void {
		if ( ! isset( $_GET[ self::PAGE ] ) ) {
			return;
		}
		if ( ! current_user_can( $this->plugin->capability() ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_GET[ self::PAGE ] ) ), self::PAGE ) ) {
			wp_die( esc_html__( 'This preview has expired. Reload the panel.', 'taselo-popups' ), '', array( 'response' => 403 ) );
		}
		nocache_headers();
		show_admin_bar( false );
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		add_action(
			'wp_enqueue_scripts',
			function (): void {
				wp_enqueue_style( 'taselo-popups-style' );
				wp_add_inline_style( 'taselo-popups-style', Layouts::css() ); // any layout can be chosen here
				// While moving from another plugin both are on: here only the notice being made is seen, not the popups of the other.
				wp_add_inline_style( 'taselo-popups-style', 'body > :is(.pum, .hustle-ui, .sgpb-popup-overlay, .sgpb-popup-dialog-main-div-wrapper) { display: none !important; }' );
				wp_enqueue_script( 'taselo-popups-view' );
				( new Site( $this->plugin ) )->words();
				wp_enqueue_script( 'taselo-popups-frame', $this->plugin->url( 'assets/js/tsl-editor-frame.js' ), array( 'taselo-popups-view' ), (string) $this->plugin->get( 'version' ), true );
			}
		);
		add_action( 'wp_footer', array( $this, 'form' ), 0 );
	}

	/**
	 * In the preview, the form of the notice as the site itself writes it, with the styles and scripts of its plugin:
	 * tsl-editor-frame.js moves it in the notice.
	 */
	public function form(): void {
		$id   = $this->asked( sanitize_key( wp_unslash( $_GET['taselo_notice'] ?? '' ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checked in page().
		$form = null !== $id ? (string) $this->plugin->clean( $this->plugin->store()->draft( $id ) )['form'] : '';
		if ( '' !== $form ) {
			echo '<div id="tsl-ntc-own-form" hidden data-form="' . esc_attr( $form ) . '">' . do_shortcode( $form ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the output of the form's own plugin, as in Site::write().
		}
	}

	/** The colours of the site (Settings, for every Taselo plugin) as a quick style, offered before those of the layout; null when there are none. */
	public static function yours(): ?array {
		$c = Framework\Hub::site_colours();
		if ( '' === $c['main'] ) {
			return null;
		}
		$values = array( 'accent' => $c['main'] );
		if ( '' !== $c['ink'] ) {
			$values['ink'] = $c['ink'];
		}
		if ( '' !== $c['bg'] ) {
			$values['bg'] = $c['bg'];
		}
		return array(
			'key'    => 'yours',
			'label'  => __( 'Your colours', 'taselo-popups' ),
			'title'  => __( 'The colours of your site, chosen in the Settings', 'taselo-popups' ),
			'values' => (object) $values,
		);
	}
}
