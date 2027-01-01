<?php
/**
 * The API for developers: the popups at addresses of their own, for a program of any kind (an app, a script, another
 * site). With every layout and option of this plugin, and no limits on how many.
 *
 *   taselo/v1/popups…          the popups: their words, look and rules, on or off, their numbers
 *   taselo/v1/popup-order      which one comes first
 *   taselo/v1/popup-trash      those in the trash
 *   taselo/v1/popup-layouts    the layouts and their options
 *   taselo/v1/popup-styles     the quick styles and My styles
 *   taselo/v1/popup-signups    who left an email address (administrators only)
 *
 * Who asks signs in with an application password of WordPress, and can do what that person can do in the panel.
 * Changes go in the draft until something publishes them, a new popup too: published, it comes up on the whole site.
 * All that is asked is looked at before anything changes, and no popup is deleted for good.
 *
 * The POST addresses of the panel (Editor, Import, Transfer) are beside these: /popups/draft, /popups/order…
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

use WP_Error;
use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class Api {

	public const NS = 'taselo/v1';

	/** A popup in an address. */
	public const ONE = '/popups/(?P<id>[a-z0-9_-]+)';

	/** Sign-ups in one answer: unless another number is asked, and at most. */
	private const PAGE = 100;
	private const MOST = 500;

	private const LOCK = 'taselo_popups_api_lock';

	/** The places for a layout: on every screen, or on one of them. */
	private const SCREENS = array( 'layout', 'layout_tablet', 'layout_phone' );

	private const STATUS = array(
		'taselo_no_popup'    => 404,
		'taselo_not_found'   => 404,
		'taselo_changed'     => 409,
		'taselo_busy'        => 409,
		'taselo_not_allowed' => 403,
		'taselo_failed'      => 500,
	);

	public function __construct( private Plugin $plugin ) {}

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes(): void {
		$text  = array( 'type' => 'string' );
		$yes   = array( 'type' => 'boolean' );
		$must  = array( 'required' => true );
		$page  = array( 'type' => 'integer', 'minimum' => 1 );
		$looks = array( 'layout' => $text, 'style' => $text, 'options' => array( 'type' => 'object' ) );

		$this->route( '/popups', 'GET', 'all', array( 'search' => $text, 'on_site' => $yes ) );
		$this->route( '/popups', 'POST', 'create', array( 'name' => $text + $must, 'publish' => $yes ) + $looks );
		$this->route( self::ONE, 'GET', 'one' );
		$this->route( self::ONE, 'PUT, PATCH', 'edit', array( 'name' => $text, 'publish' => $yes, 'revision' => array( 'type' => 'integer', 'minimum' => 0 ) ) + $looks );
		$this->route( self::ONE, 'DELETE', 'trash' );
		foreach ( array( 'publish', 'discard', 'duplicate', 'on', 'off' ) as $do ) {
			$this->route( self::ONE . '/' . $do, 'POST', $do );
		}
		$this->route( self::ONE . '/numbers', 'GET', 'numbers' );
		$this->route( self::ONE . '/numbers/reset', 'POST', 'reset' );

		$this->route( '/popup-order', 'PUT', 'order', array( 'popups' => array( 'type' => 'array', 'items' => $text, 'minItems' => 1, 'maxItems' => 2000 ) + $must ) );
		$this->route( '/popup-trash', 'GET', 'trashed' );
		$this->route( '/popup-trash/(?P<id>[a-z0-9_-]+)/restore', 'POST', 'restore' );
		$this->route( '/popup-layouts', 'GET', 'layouts' );
		$this->route( '/popup-layouts/(?P<layout>[a-z0-9_-]+)', 'GET', 'layouts' );
		$this->route( '/popup-styles', 'GET', 'styles' );

		// Email addresses are personal data: only for administrators, as in the panel.
		$this->route( '/popup-signups', 'GET', 'signups', array( 'search' => $text, 'popup' => $text, 'since' => $text, 'page' => $page, 'per_page' => $page + array( 'maximum' => self::MOST ) ), 'manage_options' );
		$this->route( '/popup-signups/(?P<signup>\d+)', 'GET', 'signup', array(), 'manage_options' );
		$this->route( '/popup-signups/(?P<signup>\d+)', 'DELETE', 'drop_signup', array(), 'manage_options' );
	}

	private function route( string $path, string $methods, string $does, array $args = array(), string $also = '' ): void {
		$made = in_array( $does, array( 'create', 'duplicate' ), true ) ? 201 : 200;
		register_rest_route(
			self::NS,
			$path,
			array(
				'methods'             => $methods,
				'callback'            => fn( WP_REST_Request $request ) => self::answer( $this->$does( $request ), $made ),
				'permission_callback' => static fn(): bool|WP_Error => self::allowed( $also ),
				'args'                => $args,
			)
		);
	}

	/**
	 * Who may use the panel may use the API: 401 when nobody signed in, 403 when that person may not.
	 *
	 * @param string $also What that person must be able to do too.
	 */
	public static function allowed( string $also = '' ): bool|WP_Error {
		if ( current_user_can( Plugin::instance()->capability() ) && ( '' === $also || current_user_can( $also ) ) ) {
			return true;
		}
		return new WP_Error(
			'taselo_not_allowed',
			is_user_logged_in() ? __( 'This user may not do this with the popups of this site.', 'taselo-popups' ) : __( 'Sign in with a user name and an application password.', 'taselo-popups' ),
			array( 'status' => rest_authorization_required_code() )
		);
	}

	/** What was done, or why not, with the number the web uses for it. */
	public static function answer( mixed $out, int $status = 200 ): WP_REST_Response|WP_Error {
		if ( ! is_wp_error( $out ) ) {
			return new WP_REST_Response( $out, $status );
		}
		$data = $out->get_error_data();
		if ( empty( $data['status'] ) ) {
			$out->add_data( array( 'status' => self::STATUS[ $out->get_error_code() ] ?? 400 ) );
		}
		return $out;
	}

	/* A change --------------------------------------------------------------------------------------------- */

	/**
	 * One change at a time: two programs that change a popup in the same moment would otherwise write one over the
	 * other. Who comes second waits a little.
	 */
	public static function alone( callable $do ): mixed {
		static $mine = false;
		global $wpdb;
		if ( $mine ) {
			return $do();
		}
		$token = time() . '-' . wp_generate_password( 8, false );
		for ( $i = 0; $i < 50 && ! $mine; $i++ ) {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery -- a lock must be asked of the database itself, as WordPress does for its updates.
			$mine = (bool) $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} ( option_name, option_value, autoload ) VALUES ( %s, %s, 'no' )", self::LOCK, $token ) );
			if ( ! $mine ) {
				$held = (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", self::LOCK ) );
				if ( '' !== $held && (int) $held < time() - 2 * MINUTE_IN_SECONDS ) { // left by a request that broke off
					$wpdb->delete( $wpdb->options, array( 'option_name' => self::LOCK, 'option_value' => $held ) );
				} else {
					usleep( 200000 );
				}
			}
		}
		if ( ! $mine ) {
			return new WP_Error( 'taselo_busy', __( 'The popups are being changed by another program. Try again in a moment.', 'taselo-popups' ) );
		}
		try {
			return $do();
		} finally {
			$wpdb->delete( $wpdb->options, array( 'option_name' => self::LOCK, 'option_value' => $token ) );
			// phpcs:enable
			$mine = false;
		}
	}

	/** Why this popup cannot be used: it is not there, or this user may not. */
	public function missing( string $id, string $may = 'edit_post' ): ?WP_Error {
		$store = $this->plugin->store();
		if ( ! isset( $store->collections()[ $id ] ) ) {
			return new WP_Error( 'taselo_no_popup', __( 'There is no popup with this id.', 'taselo-popups' ) );
		}
		return current_user_can( $may, $store->entry( $id ) ) ? null : self::not_yours();
	}

	private static function not_yours(): WP_Error {
		return new WP_Error( 'taselo_not_allowed', __( 'This user may not change this popup.', 'taselo-popups' ) );
	}

	/** The popup as the panel has it: with the changes still to publish. */
	public function data( string $id ): array {
		return $this->plugin->clean( $this->plugin->store()->draft( $id ) );
	}

	/** Something done to one popup, while no other program changes it. */
	private function with( string $id, callable $do, string $may = 'edit_post' ): mixed {
		return self::alone(
			function () use ( $id, $do, $may ): mixed {
				$store = $this->plugin->store();
				$store->fresh( $id );
				return $this->missing( $id, $may ) ?? $do( $store );
			}
		);
	}

	/**
	 * Changes a popup: $how gets its data and gives it back changed, or says why not. In the draft, and on the site
	 * when asked. A change that changes nothing writes nothing.
	 *
	 * @param int|null $revision The one the program read: with another, someone changed the popup meanwhile.
	 * @return array{changed: bool}|WP_Error
	 */
	public function change( string $id, callable $how, bool $publish = false, ?int $revision = null ): array|WP_Error {
		return $this->with(
			$id,
			function ( Notice_Store $store ) use ( $id, $how, $publish, $revision ): array|WP_Error {
				if ( null !== $revision && $revision !== $store->rev( $id ) ) {
					return new WP_Error( 'taselo_changed', __( 'Someone else has changed this popup. Read it again, then change it.', 'taselo-popups' ) );
				}
				$was = $this->data( $id );
				$now = $how( $was );
				if ( is_wp_error( $now ) ) {
					return $now;
				}
				$now     = $this->plugin->clean( $now );
				$changed = wp_json_encode( $was ) !== wp_json_encode( $now );
				if ( $changed ) {
					$store->write( $id, $now );
				}
				if ( $publish && ( $store->waiting( $id ) || ! $store->live( $id ) ) ) {
					$store->publish( $id );
				}
				return array( 'changed' => $changed );
			}
		);
	}

	private static function failed(): WP_Error {
		return new WP_Error( 'taselo_failed', __( 'WordPress could not save the popup.', 'taselo-popups' ) );
	}

	/* The popups ------------------------------------------------------------------------------------------- */

	private function all( WP_REST_Request $r ): array {
		$store = $this->plugin->store();
		$on    = $store->on_site();
		$list  = array();
		foreach ( $store->collections() as $id => $name ) {
			$id = (string) $id;
			if ( ( null !== $r['on_site'] && (bool) $r['on_site'] !== isset( $on[ $id ] ) ) || ( '' !== (string) $r['search'] && false === mb_stripos( $name . ' ' . ( $store->info( $id )['title'] ?? '' ), (string) $r['search'] ) ) ) {
				continue;
			}
			$list[] = $this->facts( $id, isset( $on[ $id ] ) );
		}
		return array( 'popups' => $list, 'total' => count( $list ) );
	}

	/** What a list says of a popup: it is not read whole for it. */
	private function facts( string $id, bool $on ): array {
		$store = $this->plugin->store();
		$info  = $store->info( $id );
		return array(
			'id'                  => $id,
			'name'                => $store->name( $id ),
			'title'               => (string) ( $info['title'] ?? '' ),
			'layout'              => (string) ( $info['layouts'][0] ?? 'popup' ),
			'appears'             => (string) ( $info['on'] ?? 'load' ),
			'where'               => (string) ( $info['where'] ?? 'all' ),
			'on_site'             => $on, // published and switched on: its rules say who sees it, where and when
			'published'           => (bool) ( $info['live'] ?? false ),
			'unpublished_changes' => (bool) ( $info['draft'] ?? false ),
			'numbers'             => self::counted( $id ),
		);
	}

	private static function counted( string $id ): array {
		$n = Visitors::numbers( $id );
		return array(
			'seen'      => $n['seen'],
			'clicked'   => $n['clicked'],
			'closed'    => $n['closed'],
			'signed_up' => $n['joined'],
			'since'     => $n['since'] ? gmdate( 'c', $n['since'] ) : null,
		);
	}

	/** The popup as it is after a change: what a program needs to go on, without all its options. */
	public function now( string $id ): array {
		$store = $this->plugin->store();
		return array(
			'published'           => $store->live( $id ),
			'unpublished_changes' => $store->waiting( $id ),
		) + $this->facts( $id, null !== $store->one_on_site( $id ) ) + array(
			'revision'  => $store->rev( $id ),
			'link'      => str_starts_with( $id, 'notice-' ) ? '#' . $id : '', // a link to it opens the popup from any page
			'shortcode' => '[taselo_popups collection="' . $id . '"]',
			'panel'     => admin_url( 'admin.php?page=taselo-popups&collection=' . rawurlencode( $id ) ),
		);
	}

	private function one( WP_REST_Request $r ): array|WP_Error {
		$id    = (string) $r['id'];
		$wrong = $this->missing( $id );
		if ( $wrong ) {
			return $wrong;
		}
		$data = $this->data( $id );
		$opts = array();
		foreach ( array_column( $this->plugin->options(), null, 'key' ) as $key => $o ) {
			if ( ! in_array( $key, self::SCREENS, true ) && ( $data[ $key ] ?? null ) !== $o['default'] ) {
				$opts[ $key ] = $data[ $key ] ?? null;
			}
		}
		if ( ! empty( $data['per_screen'] ) ) {
			$opts += array( 'layout_tablet' => $data['layout_tablet'], 'layout_phone' => $data['layout_phone'] );
		}
		if ( $data['places'] ) {
			$opts['places'] = $data['places'];
		}
		return array( 'layout' => $data['layout'] ) + $this->now( $id ) + array(
			'options' => (object) $opts, // those that are not as in a new popup
			'pages'   => Uses::map()[ $id ] ?? array(),
		);
	}

	private function create( WP_REST_Request $r ): array|WP_Error {
		// All that is asked is looked at first: no popup is left half made.
		$wrong = self::no_name( $r ) ?? $this->looks_wrong( $r );
		if ( $wrong ) {
			return $wrong;
		}
		$not  = array();
		$data = $this->looks( (array) $this->plugin->get( 'defaults' ), $r, $not );
		$id   = self::alone(
			function () use ( $r, $data ): string|WP_Error {
				$store = $this->plugin->store();
				$store->fresh();
				$id = $store->add( (string) $r['name'], $data );
				if ( '' === $id ) {
					return self::failed();
				}
				if ( $r['publish'] ) {
					$store->publish( $id );
				}
				return $id;
			}
		);
		return is_wp_error( $id ) ? $id : self::not_changed( $not ) + $this->now( $id );
	}

	private static function no_name( WP_REST_Request $r ): ?WP_Error {
		return null !== $r['name'] && '' === sanitize_text_field( (string) $r['name'] ) ? new WP_Error( 'taselo_no_name', __( 'The popup needs a name.', 'taselo-popups' ) ) : null;
	}

	private function edit( WP_REST_Request $r ): array|WP_Error {
		$id    = (string) $r['id'];
		$wrong = $this->missing( $id ) ?? self::no_name( $r ) ?? $this->looks_wrong( $r );
		if ( $wrong ) {
			return $wrong;
		}
		if ( null === ( $r['name'] ?? $r['layout'] ?? $r['style'] ?? $r['options'] ?? $r['publish'] ) ) {
			return new WP_Error( 'taselo_nothing', __( 'Nothing to change: give at least one of name, layout, style or options.', 'taselo-popups' ) );
		}
		$not  = array();
		$done = $this->change(
			$id,
			function ( array $data ) use ( $r, $id, &$not ): array {
				if ( null !== $r['name'] ) { // saved at once, as in the panel
					$this->plugin->store()->rename( $id, (string) $r['name'] );
				}
				return $this->looks( $data, $r, $not );
			},
			(bool) $r['publish'],
			null === $r['revision'] ? null : (int) $r['revision']
		);
		return is_wp_error( $done ) ? $done : self::not_changed( $not ) + $this->now( $id );
	}

	private static function not_changed( array $not ): array {
		return $not ? array( 'not_changed' => $not ) : array();
	}

	/** What was done to a popup, then the popup as it is. */
	private function after( string $id, mixed $done ): array|WP_Error {
		return is_wp_error( $done ) ? $done : $this->now( $id );
	}

	private function trash( WP_REST_Request $r ): array|WP_Error {
		return $this->bury( (string) $r['id'] );
	}

	public function bury( string $id ): array|WP_Error {
		return $this->with(
			$id,
			static function ( Notice_Store $store ) use ( $id ): array {
				$store->bury( $id );
				return array( 'id' => $id, 'note' => __( 'In the trash: the site does not show it any more. It can be restored.', 'taselo-popups' ) );
			},
			'delete_post'
		);
	}

	private function publish( WP_REST_Request $r ): array|WP_Error {
		$id = (string) $r['id'];
		return $this->after( $id, $this->change( $id, static fn( array $data ): array => $data, true ) );
	}

	private function discard( WP_REST_Request $r ): array|WP_Error {
		return $this->after( (string) $r['id'], $this->leave( (string) $r['id'] ) );
	}

	/** Without the changes still to publish. */
	public function leave( string $id ): array|WP_Error {
		return $this->with(
			$id,
			static function ( Notice_Store $store ) use ( $id ): array|WP_Error {
				if ( ! $store->live( $id ) ) {
					return new WP_Error( 'taselo_not_published', __( 'This popup was never published: there is nothing to go back to.', 'taselo-popups' ) );
				}
				if ( $store->waiting( $id ) ) {
					$store->discard( $id );
				}
				return array( 'id' => $id );
			}
		);
	}

	private function on( WP_REST_Request $r ): array|WP_Error {
		return $this->after( (string) $r['id'], $this->turn( (string) $r['id'], true ) );
	}

	private function off( WP_REST_Request $r ): array|WP_Error {
		return $this->after( (string) $r['id'], $this->turn( (string) $r['id'], false ) );
	}

	/** On or off on the site, now. What else waits to be published goes on waiting. */
	public function turn( string $id, bool $on ): array|WP_Error {
		return $this->with(
			$id,
			static function ( Notice_Store $store ) use ( $id, $on ): array|WP_Error {
				if ( ! $store->live( $id ) ) {
					return new WP_Error( 'taselo_not_published', __( 'This popup was never published: publish it first.', 'taselo-popups' ) );
				}
				if ( $on !== ( null !== $store->one_on_site( $id ) ) || $on !== ! empty( $store->draft( $id )['active'] ) ) {
					$store->turn( $id, $on );
				}
				return array( 'id' => $id );
			}
		);
	}

	private function duplicate( WP_REST_Request $r ): array|WP_Error {
		$id   = (string) $r['id'];
		$copy = $this->with( $id, static fn( Notice_Store $store ): string|WP_Error => $store->create( $store->name( $id ), $id ) ?: self::failed() );
		return is_wp_error( $copy ) ? $copy : $this->now( $copy );
	}

	private function numbers( WP_REST_Request $r ): array|WP_Error {
		$id = (string) $r['id'];
		return $this->missing( $id ) ?? array( 'id' => $id ) + self::counted( $id );
	}

	private function reset( WP_REST_Request $r ): array|WP_Error {
		$id    = (string) $r['id'];
		$wrong = $this->missing( $id );
		if ( $wrong ) {
			return $wrong;
		}
		Visitors::reset( $id );
		return array( 'id' => $id ) + self::counted( $id );
	}

	/** When two are due at once the first of the list shows: those not named keep their order, after the others. */
	private function order( WP_REST_Request $r ): array|WP_Error {
		$first = array_values( array_unique( array_map( 'strval', (array) $r['popups'] ) ) );
		$done  = self::alone(
			function () use ( $first ): bool|WP_Error {
				$store = $this->plugin->store();
				$store->fresh();
				foreach ( $first as $id ) {
					if ( $this->missing( $id ) ) {
						/* translators: %s: the id a program sent. */
						return new WP_Error( 'taselo_no_popup', sprintf( __( 'There is no popup with the id %s.', 'taselo-popups' ), sanitize_key( $id ) ) );
					}
				}
				$all = array_map( 'strval', array_keys( $store->collections() ) );
				$store->arrange( array_merge( $first, array_values( array_diff( $all, $first ) ) ) );
				return true;
			}
		);
		return is_wp_error( $done ) ? $done : array( 'popups' => array_map( 'strval', array_keys( $this->plugin->store()->collections() ) ) );
	}

	private function trashed(): array {
		return array( 'popups' => $this->plugin->store()->buried() );
	}

	private function restore( WP_REST_Request $r ): array|WP_Error {
		$id   = (string) $r['id'];
		$done = self::alone(
			function () use ( $id ): bool|WP_Error {
				$store = $this->plugin->store();
				if ( ! in_array( $id, array_column( $store->buried(), 'id' ), true ) ) {
					return new WP_Error( 'taselo_not_found', __( 'There is no popup with this id in the trash.', 'taselo-popups' ) );
				}
				if ( ! current_user_can( 'delete_post', $store->entry( $id ) ) ) {
					return self::not_yours();
				}
				return $store->unbury( $id ) ?: self::failed();
			}
		);
		return $this->after( $id, $done );
	}

	/* What it says, how it looks, when it comes up ------------------------------------------------------------ */

	/** The options this site may choose: an add-on takes away those it does not have a licence for. @return array<string, array<string, mixed>> */
	private function options(): array {
		$all = array_column( (array) apply_filters( 'taselo_popups_api_options', $this->plugin->options() ), null, 'key' );
		return array_filter( $all, static fn( $key ): bool => ! str_starts_with( (string) $key, '_' ), ARRAY_FILTER_USE_KEY );
	}

	/** A layout, a style, a page or options that are not there: said before anything changes. */
	public function looks_wrong( WP_REST_Request $r ): ?WP_Error {
		$options = $this->options();
		if ( null !== $r['layout'] && ( 'none' === $r['layout'] || ! isset( $options['layout']['choices'][ $r['layout'] ] ) ) ) {
			return self::no_layout();
		}
		if ( null !== $r['style'] && ! $this->style( (string) $r['style'] ) ) {
			return new WP_Error( 'taselo_no_style', __( 'There is no style with this name. popup-styles lists them.', 'taselo-popups' ) );
		}
		$given = (array) ( $r['options'] ?? array() );
		if ( $given && ! array_intersect_key( $given, $options + array( 'places' => 1 ) ) ) {
			return new WP_Error( 'taselo_no_options', __( 'None of these is an option of a popup. popup-layouts, with the name of a layout, lists them.', 'taselo-popups' ) );
		}
		return isset( $given['places'] ) ? self::no_place( $given['places'] ) : null;
	}

	private static function no_layout(): WP_Error {
		return new WP_Error( 'taselo_no_layout', __( 'There is no layout with this name. popup-layouts lists them.', 'taselo-popups' ) );
	}

	/** The pages and categories for "where": each one must be on this site, or the popup would come up in the wrong places. */
	private static function no_place( mixed $places ): ?WP_Error {
		if ( ! is_array( $places ) || ! array_is_list( $places ) || count( $places ) > 100 ) {
			return new WP_Error( 'taselo_no_place', __( 'places is a list of 100 at most, each one like {"kind": "post", "id": 12}. kind is post for a page, a post or a product, term for a category or a tag.', 'taselo-popups' ) );
		}
		foreach ( $places as $i => $place ) {
			$kind = is_array( $place ) ? $place['kind'] ?? '' : '';
			$id   = is_array( $place ) && is_numeric( $place['id'] ?? null ) ? (int) $place['id'] : 0;
			$here = $id > 0 && ( ( 'post' === $kind && get_post( $id ) ) || ( 'term' === $kind && get_term( $id ) instanceof \WP_Term ) );
			if ( ! $here ) {
				/* translators: %d: which one of the list. */
				return new WP_Error( 'taselo_no_place', sprintf( __( 'Number %d of places is not on this site. Each one is like {"kind": "post", "id": 12}: kind is post for a page, a post or a product, term for a category or a tag.', 'taselo-popups' ), $i + 1 ) );
			}
		}
		return null;
	}

	/**
	 * Layout, then style, then options: each one over the one before.
	 *
	 * @param string[] $not The options left out, because they are not there or cannot have that value: they stay as they were.
	 */
	public function looks( array $data, WP_REST_Request $r, array &$not ): array {
		$every = static fn( string $layout ): array => array( 'per_screen' => false ) + array_fill_keys( self::SCREENS, $layout );
		if ( null !== $r['layout'] ) { // for every screen; the options can give another to each
			$data = $every( (string) $r['layout'] ) + $data;
		}
		if ( null !== $r['style'] ) {
			$data = (array) $this->style( (string) $r['style'] ) + $data;
		}
		$data    = $this->plugin->clean( $data );
		$options = $this->options();
		$good    = array();
		foreach ( (array) ( $r['options'] ?? array() ) as $key => $value ) {
			$o = $options[ $key ] ?? null;
			if ( 'places' === $key ) { // looked at before (no_place)
				$good[ $key ] = (array) $value;
			} elseif ( ! $o || ! ( is_scalar( $value ) || null === $value ) || ( $o['choices'] && null !== $value && ! isset( $o['choices'][ is_bool( $value ) ? '' : (string) $value ] ) ) ) {
				$not[] = (string) $key;
			} else {
				$good[ $key ] = 'toggle' === $o['type'] && null !== $value ? rest_sanitize_boolean( $value ) : $value; // null: as in a new popup
			}
		}
		if ( isset( $good['layout'] ) && ! array_intersect_key( $good, array( 'per_screen' => 1, 'layout_tablet' => 1, 'layout_phone' => 1 ) ) ) {
			$good += $every( (string) $good['layout'] );
		} elseif ( array_intersect_key( $good, array( 'layout_tablet' => 1, 'layout_phone' => 1 ) ) ) {
			$good += array( 'per_screen' => true );
		}
		// A value of the wrong kind comes out of the cleaning empty, or as in a new popup: it is said, and changes nothing.
		$try = $this->plugin->clean( $good + $data );
		foreach ( $good as $key => $value ) {
			if ( isset( $options[ $key ] ) && self::lost( $options[ $key ], $value, $try[ $key ] ?? null ) ) {
				unset( $good[ $key ] );
				$not[] = (string) $key;
			}
		}
		return $good + $data;
	}

	/** Whether a value did not go in an option as it was given. Words too long are only cut, numbers brought to the nearest limit. */
	private static function lost( array $o, mixed $given, mixed $kept ): bool {
		if ( null === $given || '' === $given || is_bool( $given ) ) {
			return is_bool( $given ) && 'toggle' !== $o['type'];
		}
		return match ( $o['type'] ) {
			'range' => ! is_numeric( $given ),
			'color' => ! sanitize_hex_color( (string) $given ),
			'date'  => (string) $given !== (string) $kept || ! wp_checkdate( (int) substr( (string) $given, 5, 2 ), (int) substr( (string) $given, 8, 2 ), (int) substr( (string) $given, 0, 4 ), (string) $given ),
			'text', 'url', 'media' => 'time' === ( $o['ui'] ?? '' )
				? (string) $given !== (string) $kept
				: '' === (string) $kept && ! ( 'weekdays' === $o['key'] && preg_match( '~^[1-7]+$~', (string) $given ) ), // all seven days: every day, as none
			default => false,
		};
	}

	/** The values of a style: one of My styles by its id or name, or a quick style of the panel. */
	private function style( string $name ): ?array {
		foreach ( $this->all_styles() as $s ) {
			if ( $s['id'] === $name || 0 === strcasecmp( $s['name'], $name ) ) {
				return (array) $s['values'];
			}
		}
		return null;
	}

	/** @return array<int, array{id: string, name: string, mine: bool, values: array<string, mixed>}> */
	private function all_styles(): array {
		$keys = array_flip( Plugin::style_keys() );
		$out  = array();
		foreach ( ( new Editor( $this->plugin ) )->my_styles() as $s ) {
			if ( is_array( $s ) ) {
				$out[] = array( 'id' => (string) ( $s['id'] ?? '' ), 'name' => (string) ( $s['name'] ?? '' ), 'mine' => true, 'values' => (array) ( $s['values'] ?? array() ) );
			}
		}
		foreach ( Plugin::looks() as $key => $s ) {
			$out[] = array( 'id' => (string) $key, 'name' => (string) ( $s['label'] ?? $key ), 'mine' => false, 'values' => array_intersect_key( (array) ( $s['values'] ?? array() ), $keys ) );
		}
		return $out;
	}

	private function styles(): array {
		return array( 'styles' => $this->all_styles() );
	}

	private function layouts( WP_REST_Request $r ): array|WP_Error {
		$options = $this->options();
		$all     = array_intersect_key( Layouts::all(), (array) $options['layout']['choices'] );
		if ( null === $r['layout'] ) {
			$out = array();
			foreach ( $all as $key => $one ) {
				$out[] = array( 'layout' => $key, 'name' => (string) $one['label'], 'what' => (string) ( $one['text'] ?? '' ) );
			}
			return array( 'layouts' => $out );
		}
		$key = (string) $r['layout'];
		if ( ! isset( $all[ $key ] ) ) {
			return new WP_Error( 'taselo_not_found', self::no_layout()->get_error_message() );
		}
		$out = array();
		foreach ( $options as $o ) {
			if ( 'layout' === $o['key'] || ( $o['show_if'] && ! self::fits( $o['show_if'], $key ) ) ) {
				continue;
			}
			$one = array( 'option' => $o['key'], 'name' => (string) $o['label'], 'group' => (string) $o['panel'], 'type' => $o['type'], 'default' => $o['default'] );
			if ( $o['choices'] ) {
				$one['choices'] = $o['choices'];
			}
			if ( 'range' === $o['type'] ) {
				$one += array( 'min' => $o['min'], 'max' => $o['max'], 'unit' => (string) $o['unit'] );
			}
			$out[] = $one + ( '' !== (string) $o['help'] ? array( 'help' => (string) $o['help'] ) : array() );
		}
		$out[] = array( 'option' => 'places', 'name' => __( 'Pages and categories', 'taselo-popups' ), 'group' => __( 'Rules', 'taselo-popups' ), 'type' => 'list', 'default' => array(), 'help' => __( 'With where = only or not: a list of { kind: post or term, id }.', 'taselo-popups' ) );
		return array( 'layout' => $key, 'name' => (string) $all[ $key ]['label'], 'what' => (string) ( $all[ $key ]['text'] ?? '' ), 'how_to_fill' => (string) ( $all[ $key ]['fill'] ?? '' ), 'options' => $out );
	}

	/** Whether an option can go with a layout: only what its rule says of layouts counts. */
	private static function fits( array $rule, string $layout ): bool {
		[ $what, $of ] = array( $rule[0] ?? '', (array) ( $rule[1] ?? array() ) );
		if ( 'any' === $what || 'all' === $what ) {
			$said = array_map( static fn( $one ): bool => self::fits( (array) $one, $layout ), $of );
			return 'all' === $what ? ! in_array( false, $said, true ) : in_array( true, $said, true );
		}
		return ! in_array( $what, self::SCREENS, true ) || in_array( $layout, $of, true );
	}

	/* The sign-ups, for administrators --------------------------------------------------------------------------- */

	private function signups( WP_REST_Request $r ): array|WP_Error {
		$since = trim( (string) $r['since'] );
		if ( '' !== $since ) {
			$time = preg_match( '~^\d{4}-\d{2}-\d{2}([T ]\d{2}:\d{2}.*)?$~', $since ) ? date_create_immutable( $since, wp_timezone() ) : false;
			if ( ! $time ) {
				return new WP_Error( 'taselo_no_time', __( 'since is a day, such as 2027-01-31, or a day and a time, such as 2027-01-31T09:00:00Z.', 'taselo-popups' ) );
			}
			$since = $time->setTimezone( wp_timezone() )->format( 'Y-m-d H:i:s' );
		}
		$most  = (int) ( $r['per_page'] ?? self::PAGE );
		$page  = (int) ( $r['page'] ?? 1 );
		$found = People::page( sanitize_text_field( (string) $r['search'] ), sanitize_key( (string) $r['popup'] ), $since, $page, $most );
		return array( 'signups' => $found['people'], 'total' => $found['total'], 'page' => $page, 'pages' => (int) ceil( $found['total'] / $most ) );
	}

	private static function no_signup(): WP_Error {
		return new WP_Error( 'taselo_not_found', __( 'There is no sign-up with this id.', 'taselo-popups' ) );
	}

	private function signup( WP_REST_Request $r ): array|WP_Error {
		$one = get_post( (int) $r['signup'] );
		return $one && People::TYPE === $one->post_type ? People::one( $one ) : self::no_signup();
	}

	/** For good, as in the panel: an address someone asked to delete does not stay in a trash. */
	private function drop_signup( WP_REST_Request $r ): array|WP_Error {
		$id = (int) $r['signup'];
		if ( ! $id || People::TYPE !== get_post_type( $id ) ) {
			return self::no_signup();
		}
		return wp_delete_post( $id, true ) ? array( 'id' => $id, 'note' => __( 'Deleted for good.', 'taselo-popups' ) ) : self::failed();
	}
}
