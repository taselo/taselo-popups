<?php
/**
 * What visitors send back, on this site only: the numbers of each notice (seen, clicked, closed, signed up) and the
 * email addresses given in a notice that asks for one.
 *
 * - The numbers are totals for each notice, kept with it: nobody is recognised, nothing is kept about the person.
 *   Visits of who has logged in do not count (the shop looking at its own site).
 * - An address is kept only with the box ticked, with what was agreed to, the notice and the day (People).
 * - Nothing goes to another site. What the notice gives for signing up goes back with the answer, and by email (Mail).
 *
 * Both routes are open to visitors, as a form is: each checks that the notice asked for is published, and for a
 * sign-up that it asks for an email address.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class Visitors {

	/** What is counted, and the key it is kept under in the notice. */
	public const COUNTS = array(
		'seen'    => '_taselo_notice_seen',
		'clicked' => '_taselo_notice_clicked',
		'closed'  => '_taselo_notice_closed',
		'joined'  => '_taselo_notice_joined',
	);
	private const SINCE = '_taselo_notice_since';

	public function __construct( private Plugin $plugin ) {}

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes(): void {
		register_rest_route(
			'taselo/v1',
			'/notices/tell',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'tell' ),
				'permission_callback' => '__return_true', // any visitor: it only adds one to the totals of a notice on the site
			)
		);
		register_rest_route(
			'taselo/v1',
			'/notices/join',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'join' ),
				'permission_callback' => array( $this, 'asks_for_email' ),
			)
		);
	}

	/**
	 * The notice asked for, when visitors can see it; its data, as they see it.
	 *
	 * @param bool $placed Also one turned off for the site: placed in a page with the block or the shortcode, it is there.
	 */
	private function live( WP_REST_Request $request, bool $placed = false ): ?array {
		$id   = sanitize_key( (string) $request->get_param( 'notice' ) );
		$data = '' !== $id ? $this->plugin->store()->one_on_site( $id, $placed ) : null;
		return $data ? array( 'id' => $id ) + Languages::view( $this->plugin->clean( $data ), $id, (string) $request->get_param( 'lang' ) ) : null;
	}

	/** Only a published notice that asks for an email address takes one. */
	public function asks_for_email( WP_REST_Request $request ): bool {
		$notice = $this->live( $request, true );
		return null !== $notice && ! empty( $notice['signup'] );
	}

	/**
	 * Seen, clicked or closed: one more, for a notice that visitors can see. One taken off the site can still be on a
	 * page kept by a cache: it is not counted, and that is no error.
	 */
	public function tell( WP_REST_Request $request ): WP_REST_Response {
		$what = (string) $request->get_param( 'what' );
		if ( isset( self::COUNTS[ $what ] ) && 'joined' !== $what && ! is_user_logged_in() ) {
			$notice = $this->live( $request, (bool) $request->get_param( 'placed' ) ); // a card in the text is there also when the notice is off
			if ( null !== $notice ) {
				self::add( (string) $notice['id'], $what );
				/** One more, counted: seen, clicked or closed. */
				do_action( 'taselo_popups_told', (string) $notice['id'], $what, $request );
			}
		}
		return new WP_REST_Response( null, 204 );
	}

	/** An email address, with the box ticked. */
	public function join( WP_REST_Request $request ): WP_REST_Response {
		Languages::speak( (string) $request->get_param( 'lang' ) ); // the answers, in the language of the page
		$notice = (array) $this->live( $request, true );
		if ( '' !== trim( (string) $request->get_param( 'website' ) ) ) {
			return new WP_REST_Response( array( 'ok' => true ), 200 ); // filled by a machine: thanked, not kept
		}
		$given = trim( (string) $request->get_param( 'email' ) );
		$email = sanitize_email( $given );
		if ( $email !== $given || ! is_email( $email ) ) { // WordPress takes away what it does not like: it would be the address of someone else
			return new WP_REST_Response( array( 'code' => 'taselo_email', 'message' => __( 'This email address does not look right.', 'taselo-popups' ) ), 400 );
		}
		if ( ! $request->get_param( 'agree' ) ) {
			return new WP_REST_Response( array( 'code' => 'taselo_agree', 'message' => __( 'Tick the box to agree first.', 'taselo-popups' ) ), 400 );
		}
		if ( (int) $request->get_param( 'took' ) < 2000 ) { // the page says how long it has been open: no person fills in a form so soon
			return new WP_REST_Response( array( 'code' => 'taselo_quick', 'message' => __( 'It did not work. Try again.', 'taselo-popups' ) ), 400 );
		}
		if ( ! self::slow_enough() ) {
			return new WP_REST_Response( array( 'code' => 'taselo_busy', 'message' => __( 'Too many tries. Try again in a few minutes.', 'taselo-popups' ) ), 429 );
		}
		/** Why this address cannot sign up here, said to the visitor; empty when it can. For an add-on: a list that is full. */
		$no = (string) apply_filters( 'taselo_popups_join_no', '', $notice, $email, $request );
		if ( '' !== $no ) {
			return new WP_REST_Response( array( 'code' => 'taselo_no', 'message' => $no ), 409 );
		}
		$consent = '' !== (string) $notice['signup_consent'] ? (string) $notice['signup_consent'] : __( 'I agree to get emails with news and offers. I can stop them at any time.', 'taselo-popups' );
		$page    = esc_url_raw( (string) $request->get_param( 'page' ) );
		/** What an add-on writes beside the address, by a name of its own: seen in Sign-ups, in the CSV file and in the privacy tools. */
		$notes   = (array) apply_filters( 'taselo_popups_signup_notes', People::notes( People::find( $email ) ), $notice, $request );
		$new     = People::add( $email, sanitize_text_field( mb_substr( (string) $request->get_param( 'name' ), 0, 80 ) ), (string) $notice['id'], $consent, wp_validate_redirect( $page, '' ), $notes );
		if ( null === $new ) {
			return new WP_REST_Response( array( 'code' => 'taselo_kept', 'message' => __( 'It did not work. Try again.', 'taselo-popups' ) ), 500 );
		}
		if ( $new ) {
			Mail::tell( $email, sanitize_text_field( mb_substr( (string) $request->get_param( 'name' ), 0, 80 ) ), wp_validate_redirect( $page, '' ), $notice );
		}
		$sent = Mail::gift( $email, $notice );
		if ( $new && ! is_user_logged_in() && true !== $request->get_param( 'in' ) ) { // this answer does not know who is logged in: the page says it
			self::add( (string) $notice['id'], 'joined' );
			/** One more, counted: signed up. */
			do_action( 'taselo_popups_told', (string) $notice['id'], 'joined', $request );
		}
		/** An address kept, with the box ticked. */
		do_action( 'taselo_popups_joined', $email, $notice, $request );
		/** What goes back to the page: an add-on adds what its layout says next. */
		return new WP_REST_Response( (array) apply_filters( 'taselo_popups_join_answer', array( 'ok' => true ) + Plugin::gift_answer( $notice, $email, $sent ), $notice, $email ), 200 );
	}

	/**
	 * No more than 30 sign-ups in 10 minutes from the same address on the internet: a whole office, or the visitors of a
	 * phone company, can share one.
	 */
	private static function slow_enough(): bool {
		/** How many sign-ups one address on the internet can send in 10 minutes. */
		return self::few( 'join', (int) apply_filters( 'taselo_popups_signup_limit', 30 ) );
	}

	/**
	 * One more of something from here; false when there have been too many in 10 minutes. Behind a network such as
	 * Cloudflare every visitor can come from its address: who they say they are counts too, and since anyone can write
	 * that, all of them together have ten times as many. The addresses are kept only as short hashes, for those 10 minutes.
	 */
	public static function few( string $what, int $most ): bool {
		$ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$said = '';
		foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR' ) as $name ) {
			$said = '' === $said && isset( $_SERVER[ $name ] ) ? trim( explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $name ] ) ) )[0] ) : $said;
		}
		$limits = array( wp_hash( $ip . '|' . $said . $what ) => $most );
		if ( '' !== $said && $said !== $ip ) {
			$limits[ wp_hash( $ip . $what ) ] = 10 * $most;
		}
		$count = array();
		foreach ( $limits as $who => $limit ) {
			$key           = 'taselo_popups_' . sanitize_key( $what ) . '_' . substr( $who, 0, 16 ) . '_' . (int) floor( time() / ( 10 * MINUTE_IN_SECONDS ) ); // each 10 minutes count from zero
			$count[ $key ] = (int) get_transient( $key );
			if ( $count[ $key ] >= $limit ) {
				return false;
			}
		}
		foreach ( $count as $key => $many ) {
			set_transient( $key, $many + 1, 10 * MINUTE_IN_SECONDS );
		}
		return true;
	}

	/** One more, in one step of the database, so two visitors at once both count. */
	private static function add( string $id, string $what ): void {
		global $wpdb;
		$entry = Plugin::instance()->store()->entry( $id );
		if ( ! $entry ) {
			return;
		}
		$key = self::COUNTS[ $what ];
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- an atomic +1; the cache is cleared below.
		$done = $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = meta_value + 1 WHERE post_id = %d AND meta_key = %s", $entry, $key ) );
		if ( ! $done ) {
			add_post_meta( $entry, $key, 1, true ) || $wpdb->query( $wpdb->prepare( "UPDATE {$wpdb->postmeta} SET meta_value = meta_value + 1 WHERE post_id = %d AND meta_key = %s", $entry, $key ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- as above.
			if ( ! get_post_meta( $entry, self::SINCE, true ) ) {
				add_post_meta( $entry, self::SINCE, time(), true );
			}
		}
		wp_cache_delete( $entry, 'post_meta' );
	}

	/**
	 * The numbers of a notice, for the panel.
	 *
	 * @return array{seen: int, clicked: int, closed: int, joined: int, since: int}
	 */
	public static function numbers( string $id ): array {
		$entry = Plugin::instance()->store()->entry( $id );
		$out   = array();
		foreach ( self::COUNTS as $what => $key ) {
			$out[ $what ] = $entry ? (int) get_post_meta( $entry, $key, true ) : 0;
		}
		$out['since'] = $entry ? (int) get_post_meta( $entry, self::SINCE, true ) : 0;
		return $out;
	}

	/** The numbers of a notice back to zero. */
	public static function reset( string $id ): void {
		$entry = Plugin::instance()->store()->entry( $id );
		if ( $entry ) {
			foreach ( array_merge( array_values( self::COUNTS ), array( self::SINCE ) ) as $key ) {
				delete_post_meta( $entry, $key );
			}
			/** Its numbers are back to zero. */
			do_action( 'taselo_popups_numbers_reset', $id );
		}
	}
}
