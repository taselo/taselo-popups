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
		foreach ( array( 'preview', 'draft', 'discard', 'create', 'copy', 'rename', 'trash', 'styles', 'numbers' ) as $name ) {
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

	/** The settings of the whole site, for administrators only. */
	public function settings( WP_REST_Request $request ): WP_REST_Response {
		Settings::save( (array) $request->get_json_params() );
		return new WP_REST_Response( Settings::now( $this->plugin ) );
	}

	/** The notice asked for, if it is there. */
	private function asked( mixed $id ): ?string {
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
		$sample = '' === trim( (string) $clean['title'] ) && '' === trim( (string) $clean['text'] );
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
	private function my_styles(): array {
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
	private function notices(): array {
		$uses = Uses::map();
		$out  = array();
		foreach ( $this->plugin->store()->collections() as $id => $name ) {
			$info  = $this->plugin->store()->info( (string) $id );
			$out[] = array_intersect_key( $info, array_flip( array( 'title', 'words', 'layouts', 'active', 'on', 'look', 'draft', 'live', 'time' ) ) ) + array(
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
						__( 'Ten layouts for every screen: Popup, Top bar, Bottom bar, Floating, Corner, Side panel, Hint, Sheet, Ticker and Door sign', 'taselo-popups' ),
						__( 'A heading, a message, a picture or a video, two buttons, a countdown, a form of your site', 'taselo-popups' ),
						__( 'A discount code that visitors copy with one tap', 'taselo-popups' ),
						__( 'Email sign-ups kept on your site, with the box to agree, downloaded as a CSV file', 'taselo-popups' ),
						__( 'When it appears: at once, after scrolling, at a part of the page, when the visitor stops or is about to leave, with a click', 'taselo-popups' ),
						__( 'Where, for whom, from which day to which, on which days of the week and at which hours, and what happens once it is closed', 'taselo-popups' ),
						__( 'How many saw it, clicked it and closed it, without knowing who', 'taselo-popups' ),
						__( 'Never two at once: one notice that stops the visitor at a time', 'taselo-popups' ),
						__( 'My styles: save a look and use it again', 'taselo-popups' ),
					),
				),
			),
		);
		/** An add-on adds what it brings. */
		return (array) apply_filters( 'taselo_popups_hub', $tell );
	}

	/** Everything the panel needs, sent with the page. */
	public function data( string $collection ): array {
		$home    = '' === $collection || ! isset( $_GET['collection'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- navigation only.
		$store   = $this->plugin->store();
		$info    = '' !== $collection ? $store->info( $collection ) : array();
		$layouts = array();
		foreach ( Layouts::all() as $key => $layout ) {
			$layouts[] = array( 'key' => $key, 'label' => $layout['label'], 'text' => $layout['text'], 'family' => (string) ( $layout['family'] ?? '' ), 'art' => (string) ( $layout['art'] ?? '' ), 'looks' => Plugin::looks_of( $layout ) ); // art: its drawing, for a layout of an add-on
		}
		$data = array(
			'collection' => $collection,
			'name'       => '' !== $collection ? $store->name( $collection ) : '',
			'home'       => $home,
			'data'       => $this->plugin->clean( '' !== $collection ? $store->draft( $collection ) : array() ),
			'rev'        => '' !== $collection ? $store->rev( $collection ) : 0,
			'draft'      => (bool) ( $info['draft'] ?? false ),
			'live'       => (bool) ( $info['live'] ?? false ),
			'notices'    => $this->notices(),
			'trash'      => $store->buried(),
			'options'    => Framework\Options::for_editor( $this->plugin->options(), array() ),
			'defaults'   => Framework\Options::resolve( $this->plugin->options(), array(), array() ),
			'layouts'    => $layouts,
			'stops'      => Layouts::stops(),
			'kinds'      => Layouts::kinds(),
			'styleKeys'  => Plugin::style_keys(),
			'styles'     => $this->my_styles(),
			'yours'      => self::yours(), // the colours of the site, chosen in Settings, as a quick style
			'user'       => get_current_user_id(),
			'settings'   => current_user_can( 'manage_options' ) ? Settings::now( $this->plugin ) : null,
			'signups'    => People::allowed() ? array( 'count' => People::count() ) : null, // the email addresses: administrators only
			'numbers'    => '' !== $collection ? Visitors::numbers( $collection ) : null,
			'shortcode'  => '[taselo_popups collection="' . $collection . '"]',
			'anchor'     => '#' . $collection,
			'frame'      => add_query_arg( self::PAGE, wp_create_nonce( self::PAGE ), home_url( '/' ) ),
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
	 * The preview: the home page of the site, as a visitor sees it, with no notice of its own. The panel sends the
	 * notice being made, and it is shown there at once.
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
				wp_enqueue_script( 'taselo-popups-view' );
				( new Site( $this->plugin ) )->words();
				wp_enqueue_script( 'taselo-popups-frame', $this->plugin->url( 'assets/js/tsl-editor-frame.js' ), array( 'taselo-popups-view' ), (string) $this->plugin->get( 'version' ), true );
			}
		);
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
			'title'  => __( 'The colours of your site, chosen in Settings', 'taselo-popups' ),
			'values' => (object) $values,
		);
	}
}
