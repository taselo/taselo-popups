<?php
/**
 * Sign-ups: the email addresses given in a notice that asks for one, kept on this site.
 *
 * Each is an entry of its own, not public: the address, the name if given, the notice, the page, the day, and the
 * words agreed to. An address given twice is kept once, with its latest day. Administrators see them in the panel
 * (Sign-ups), download them as a CSV file, and delete them; WordPress's own privacy tools find and erase them too.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class People {

	public const TYPE = 'taselo_signup';
	private const CSV = 'taselo_popups_signups';

	public static function register(): void {
		add_action( 'init', array( self::class, 'type' ), 1 );
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
		add_action( 'admin_post_' . self::CSV, array( self::class, 'csv' ) );
		add_filter( 'wp_privacy_personal_data_exporters', array( self::class, 'exporter' ) );
		add_filter( 'wp_privacy_personal_data_erasers', array( self::class, 'eraser' ) );
		add_action( 'admin_init', array( self::class, 'policy' ) );
	}

	public static function type(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'          => array( 'name' => 'Taselo Popups sign-ups' ),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'can_export'      => false,
				'supports'        => array( 'title' ),
				'rewrite'         => false,
				'query_var'       => false,
				'capability_type' => 'post',
				// Only administrators, by every door of WordPress (XML-RPC too): the addresses are personal data.
				'capabilities'    => array_fill_keys(
					array( 'edit_posts', 'edit_others_posts', 'edit_private_posts', 'edit_published_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'create_posts' ),
					'manage_options'
				),
				'map_meta_cap'    => true,
			)
		);
	}

	/** Who sees, downloads and deletes the addresses: administrators. */
	public static function allowed(): bool {
		return current_user_can( 'manage_options' );
	}

	/** The entry of an address, found by a hash of it (its name), so the same address is kept once. */
	public static function find( string $email ): int {
		$found = get_posts(
			array(
				'post_type'      => self::TYPE,
				'post_status'    => 'private',
				'name'           => self::slug( $email ),
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		return $found ? (int) $found[0] : 0;
	}

	private static function slug( string $email ): string {
		return 'e' . md5( strtolower( trim( $email ) ) );
	}

	/** What an add-on has written beside an address (the filter taselo_popups_signup_notes). @return array<string, string> */
	public static function notes( int $id ): array {
		return $id ? array_filter( (array) get_post_meta( $id, '_taselo_notes', true ), 'is_string' ) : array();
	}

	/**
	 * Kept.
	 *
	 * @param array<string, string>|null $notes What an add-on writes beside it; null leaves what is there.
	 * @return bool|null True when the address is new here, null when WordPress could not keep it.
	 */
	public static function add( string $email, string $name, string $notice, string $consent, string $page, ?array $notes = null ): ?bool {
		$email = strtolower( trim( $email ) );
		$was   = self::find( $email );
		$entry = array(
			'post_type'   => self::TYPE,
			'post_status' => 'private',
			'post_title'  => $email,
			'post_name'   => self::slug( $email ),
			'post_date'   => current_time( 'mysql' ),
			'meta_input'  => array(
				'_taselo_name'    => $name,
				'_taselo_notice'  => $notice,
				'_taselo_page'    => $page,
				'_taselo_consent' => $consent,
			),
		);
		if ( null !== $notes ) {
			$entry['meta_input']['_taselo_notes'] = array_map( static fn( $n ): string => mb_substr( sanitize_text_field( (string) $n ), 0, 200 ), array_slice( $notes, -30, null, true ) );
		}
		if ( $was ) {
			$entry['ID'] = $was;
			if ( '' === $name ) {
				unset( $entry['meta_input']['_taselo_name'] ); // a name given before stays
			}
			return wp_update_post( wp_slash( $entry ) ) ? false : null;
		}
		return wp_insert_post( wp_slash( $entry ) ) ? true : null;
	}

	/** @return array<int, array{id: int, email: string, name: string, notice: string, page: string, consent: string, date: string, note: string}> */
	public static function all( string $search = '', int $most = -1 ): array {
		$asks = array(
			'post_type'      => self::TYPE,
			'post_status'    => 'private',
			'posts_per_page' => $most,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'no_found_rows'  => true,
		);
		if ( '' !== $search ) { // in the address, or in the name
			$which = array( 'posts_per_page' => -1, 'fields' => 'ids' ) + $asks;
			$ids   = array_merge(
				get_posts( array( 's' => $search ) + $which ),
				get_posts( array( 'meta_query' => array( array( 'key' => '_taselo_name', 'value' => $search, 'compare' => 'LIKE' ) ) ) + $which ) // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- only when an administrator searches.
			);
			if ( ! $ids ) {
				return array();
			}
			$asks['post__in'] = array_map( 'intval', array_unique( $ids ) );
		}
		$found = get_posts( $asks );
		$names = Plugin::instance()->store()->collections();
		return array_map(
			static fn( \WP_Post $p ): array => array(
				'id'      => (int) $p->ID,
				'email'   => Notice_Store::bare( $p->post_title ),
				'name'    => (string) get_post_meta( $p->ID, '_taselo_name', true ),
				'notice'  => (string) ( $names[ (string) get_post_meta( $p->ID, '_taselo_notice', true ) ] ?? get_post_meta( $p->ID, '_taselo_notice', true ) ),
				'page'    => (string) get_post_meta( $p->ID, '_taselo_page', true ),
				'consent' => (string) get_post_meta( $p->ID, '_taselo_consent', true ),
				'date'    => get_the_date( 'Y-m-d H:i', $p ),
				'note'    => implode( ', ', self::notes( (int) $p->ID ) ),
			),
			$found
		);
	}

	/**
	 * One page of the sign-ups for a program (Api), the newest first.
	 *
	 * @param string $since A day and time of the site, Y-m-d H:i:s: only those from then on.
	 * @return array{people: array<int, array<string, mixed>>, total: int}
	 */
	public static function page( string $search, string $notice, string $since, int $page, int $most ): array {
		$asks = array(
			'post_type'      => self::TYPE,
			'post_status'    => 'private',
			'posts_per_page' => $most,
			'paged'          => $page,
			'orderby'        => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		);
		if ( '' !== $notice ) {
			$asks['meta_query'] = array( array( 'key' => '_taselo_notice', 'value' => $notice ) ); // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- only when an administrator's program asks for one notice.
		}
		if ( '' !== $since ) {
			$asks['date_query'] = array( array( 'after' => $since, 'inclusive' => true ) );
		}
		if ( '' !== $search ) {
			$asks['post__in'] = array_column( self::all( $search ), 'id' ) ?: array( 0 );
		}
		$found = new \WP_Query( $asks );
		return array( 'people' => array_map( array( self::class, 'one' ), $found->posts ), 'total' => (int) $found->found_posts );
	}

	/** A sign-up in plain data. @return array<string, mixed> */
	public static function one( \WP_Post $p ): array {
		$notice = (string) get_post_meta( $p->ID, '_taselo_notice', true );
		return array(
			'id'         => (int) $p->ID,
			'email'      => Notice_Store::bare( $p->post_title ),
			'name'       => (string) get_post_meta( $p->ID, '_taselo_name', true ),
			'popup'      => $notice,
			'popup_name' => (string) ( Plugin::instance()->store()->collections()[ $notice ] ?? '' ),
			'page'       => (string) get_post_meta( $p->ID, '_taselo_page', true ),
			'agreed_to'  => (string) get_post_meta( $p->ID, '_taselo_consent', true ),
			'notes'      => (object) self::notes( (int) $p->ID ),
			'time'       => (string) get_gmt_from_date( $p->post_date, 'c' ), // who signs up again has the day of the last time
		);
	}

	public static function count(): int {
		$counts = wp_count_posts( self::TYPE );
		return (int) ( $counts->private ?? 0 );
	}

	public static function routes(): void {
		register_rest_route(
			'taselo/v1',
			'/popups/signups',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'answer' ),
				'permission_callback' => array( self::class, 'allowed' ),
			)
		);
	}

	/** The list for the panel, searched; with delete: those addresses deleted first. */
	public static function answer( WP_REST_Request $request ): WP_REST_Response {
		foreach ( array_slice( array_map( 'absint', (array) $request->get_param( 'delete' ) ), 0, 500 ) as $id ) {
			if ( $id && self::TYPE === get_post_type( $id ) ) {
				wp_delete_post( $id, true );
			}
		}
		$search = sanitize_text_field( (string) $request->get_param( 'search' ) );
		return new WP_REST_Response(
			array(
				'people' => self::all( $search, 200 ),
				'count'  => self::count(),
				'csv'    => self::csv_url(),
			)
		);
	}

	public static function csv_url(): string {
		return add_query_arg( array( 'action' => self::CSV, '_wpnonce' => wp_create_nonce( self::CSV ) ), admin_url( 'admin-post.php' ) );
	}

	/** Every address, as a CSV file for a spreadsheet or a mailing service. */
	public static function csv(): void {
		if ( ! self::allowed() || ! check_admin_referer( self::CSV ) ) {
			wp_die( esc_html__( 'You cannot download the sign-ups.', 'taselo-popups' ), '', array( 'response' => 403 ) );
		}
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=signups-' . gmdate( 'Y-m-d' ) . '.csv' );
		// A cell that a spreadsheet would read as a formula starts with a quote mark instead.
		$cell = static fn( string $value ): string => '"' . str_replace( '"', '""', preg_match( '~^[=+\-@\t\r]~', $value ) ? "'" . $value : $value ) . '"';
		$rows = array( implode( ',', array_map( $cell, array( 'email', 'name', 'date', 'notice', 'page', 'agreed to', 'notes' ) ) ) );
		foreach ( self::all() as $p ) {
			$rows[] = implode( ',', array_map( $cell, array( $p['email'], $p['name'], $p['date'], $p['notice'], $p['page'], $p['consent'], $p['note'] ) ) );
		}
		echo "\xEF\xBB\xBF" . implode( "\r\n", $rows ) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a CSV file, each cell quoted above.
		exit;
	}

	/* WordPress's privacy tools: Export and Erase Personal Data find these addresses too. */

	public static function exporter( array $all ): array {
		$all['taselo-popups'] = array(
			'exporter_friendly_name' => __( 'Taselo Popups sign-ups', 'taselo-popups' ),
			'callback'               => static function ( string $email ): array {
				$id   = self::find( $email );
				$data = array();
				if ( $id ) {
					$notes = self::notes( $id );
					$p     = get_post( $id );
					$names = Plugin::instance()->store()->collections();
					$data  = array(
						array(
							'group_id'    => 'taselo-popups',
							'group_label' => __( 'Sign-ups', 'taselo-popups' ),
							'item_id'     => 'signup-' . $id,
							'data'        => array(
								array( 'name' => __( 'Email address', 'taselo-popups' ), 'value' => $p ? Notice_Store::bare( $p->post_title ) : '' ),
								array( 'name' => __( 'Name', 'taselo-popups' ), 'value' => (string) get_post_meta( $id, '_taselo_name', true ) ),
								array( 'name' => __( 'Date', 'taselo-popups' ), 'value' => $p ? $p->post_date : '' ),
								array( 'name' => __( 'Agreed to', 'taselo-popups' ), 'value' => (string) get_post_meta( $id, '_taselo_consent', true ) ),
								array( 'name' => __( 'Notice', 'taselo-popups' ), 'value' => $names[ (string) get_post_meta( $id, '_taselo_notice', true ) ] ?? (string) get_post_meta( $id, '_taselo_notice', true ) ),
								array( 'name' => __( 'Page', 'taselo-popups' ), 'value' => (string) get_post_meta( $id, '_taselo_page', true ) ),
								...( $notes ? array( array( 'name' => __( 'Notes', 'taselo-popups' ), 'value' => implode( ', ', $notes ) ) ) : array() ),
							),
						),
					);
				}
				return array( 'data' => $data, 'done' => true );
			},
		);
		return $all;
	}

	public static function eraser( array $all ): array {
		$all['taselo-popups'] = array(
			'eraser_friendly_name' => __( 'Taselo Popups sign-ups', 'taselo-popups' ),
			'callback'             => static function ( string $email ): array {
				$id = self::find( $email );
				if ( $id ) {
					wp_delete_post( $id, true );
				}
				return array( 'items_removed' => (bool) $id, 'items_retained' => false, 'messages' => array(), 'done' => true );
			},
		);
		return $all;
	}

	/** A paragraph for the site's privacy policy, offered in Settings › Privacy. */
	public static function policy(): void {
		if ( function_exists( 'wp_add_privacy_policy_content' ) ) {
			wp_add_privacy_policy_content(
				'Taselo Popups',
				'<p>' . esc_html__( 'When you give your email address in a notice of this site, and tick the box to agree, we keep the address, your name if you give it, the day, the page, and the words you agreed to. We keep them on this site only, to send you what you asked for and what you agreed to, until you ask us to stop or to delete them.', 'taselo-popups' ) . '</p>'
				. '<p>' . esc_html__( 'When you sign up we also keep a short code made from your internet address for ten minutes, to stop machines. The people who look after this site may be told of your sign-up by email.', 'taselo-popups' ) . '</p>'
				. '<p>' . esc_html__( 'The notices remember in your browser which ones you have closed, so they do not come back too soon. This is not sent to us. We count how many times each notice is seen, clicked and closed, without knowing who you are.', 'taselo-popups' ) . '</p>'
			);
		}
	}

	/** Every sign-up, deleted with the plugin when Settings asks for it. */
	public static function erase_all(): void {
		foreach ( get_posts( array( 'post_type' => self::TYPE, 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'no_found_rows' => true ) ) as $id ) {
			wp_delete_post( (int) $id, true );
		}
	}
}
