<?php
/**
 * The settings of the whole site, for administrators: who makes the notices, and what happens to them
 * when the plugin is deleted.
 *
 * Deleting the plugin deletes nothing, unless an administrator has asked for it here. There is no
 * uninstall.php on purpose: WordPress says "and its data" before deleting a plugin that cleans up
 * after itself. The clean-up is registered the first time a site asks for it, and does nothing in a
 * site that does not ask.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

defined( 'ABSPATH' ) || exit;

final class Settings {

	private const LEAVE = 'taselo_popups_leave';
	private const WHO   = 'taselo_popups_who';

	/** Who makes the notices: what they can do in WordPress. Administrators can always. */
	public const WHO_CAN = array( 'manage_options', 'edit_pages', 'publish_posts' );

	public static function who(): string {
		$who = (string) get_option( self::WHO, 'edit_pages' );
		return in_array( $who, self::WHO_CAN, true ) ? $who : 'edit_pages';
	}

	public static function asked(): bool {
		return '1' === get_option( self::LEAVE );
	}

	/** What the panel shows and sends back. */
	public static function now( Plugin $plugin ): array {
		return array(
			'who'    => self::who(),
			'leave'  => self::asked(),
			'notices' => count( $plugin->store()->collections() ),
			'colours' => Framework\Hub::colours_now(), // the colours of the site, for every Taselo plugin
			'yours'  => Editor::yours(),
		);
	}

	public static function save( array $body ): void {
		if ( isset( $body['colours'] ) && is_array( $body['colours'] ) ) {
			Framework\Hub::set_colours( $body['colours'] );
		}
		if ( isset( $body['who'] ) && in_array( $body['who'], self::WHO_CAN, true ) ) {
			'edit_pages' === $body['who'] ? delete_option( self::WHO ) : update_option( self::WHO, $body['who'], false );
		}
		if ( isset( $body['leave'] ) ) {
			! empty( $body['leave'] ) ? update_option( self::LEAVE, '1', false ) : delete_option( self::LEAVE );
			self::tell_wordpress();
		}
	}

	/** WordPress runs the clean-up only while a site asks for it. In a network it looks in the main site. */
	private static function tell_wordpress(): void {
		$any  = array_filter( self::sites(), static fn( int $site ): bool => (bool) self::in( $site, array( self::class, 'asked' ) ) );
		$main = is_multisite() ? get_main_site_id() : 0;
		self::in(
			$main,
			static function () use ( $any ): void {
				// Once registered it stays: clean() does nothing in a site that no longer asks.
				if ( $any ) {
					register_uninstall_hook( TASELO_POPUPS_FILE, array( self::class, 'clean' ) );
				}
			}
		);
	}

	/** @return int[] 0: the only site. */
	private static function sites(): array {
		return is_multisite() ? array_map( 'intval', get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) ) : array( 0 );
	}

	private static function in( int $site, callable $do ): mixed {
		if ( ! $site ) {
			return $do();
		}
		switch_to_blog( $site );
		$out = $do();
		restore_current_blog();
		return $out;
	}

	/** Called by WordPress when the plugin is deleted, if it has been told to. */
	public static function clean(): void {
		foreach ( self::sites() as $site ) {
			self::in(
				$site,
				static function (): void {
					if ( self::asked() ) {
						self::clean_here();
					}
				}
			);
		}
	}

	/** The notices, in the trash too, the sign-ups, and what the plugin keeps of them. Pictures stay in the media library. */
	private static function clean_here(): void {
		$all = get_posts(
			array(
				'post_type'      => Notice_Store::TYPE,
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		$all = array_merge(
			$all,
			get_posts(
				array(
					'post_type'      => Notice_Store::TYPE,
					'post_status'    => Notice_Store::BURIED,
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'no_found_rows'  => true,
				)
			)
		);
		foreach ( array_unique( $all ) as $id ) {
			wp_delete_post( (int) $id, true );
		}
		People::erase_all(); // the email addresses given in the notices
		foreach ( array( 'info', 'order', 'styles', 'leave', 'who', 'brought', 'words_told', 'api_lock', 'pro_connect', 'pro_trouble', 'pro_trials', 'pro_table', 'pro_votes', 'webhooks' ) as $name ) {
			delete_option( 'taselo_popups_' . $name );
		}
		delete_transient( 'taselo_popups_uses' ); // the pro_ ones: an add-on taken away before this plugin leaves nothing behind, least of all a key
		global $wpdb;
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}taselo_popups_days" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the numbers by day of the add-on.
		$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}taselo_popups_votes" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the votes of the add-on.
		wp_unschedule_hook( 'taselo_popups_pro_send' );
		wp_unschedule_hook( 'taselo_popups_pro_back' );
		wp_unschedule_hook( 'taselo_popups_webhook_send' );
		/** For what an add-on keeps. */
		do_action( 'taselo_popups_cleaned' );
	}
}
