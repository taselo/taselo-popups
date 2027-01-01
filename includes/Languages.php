<?php
/**
 * Sites in more than one language, with WPML or Polylang.
 *
 * The words of a notice (its heading, message, buttons and their addresses, code, countdown, sign-up) are strings of
 * that plugin: they appear in WPML → String Translation and in Polylang → Languages → Translations, in the group
 * "Taselo Popups". On the site each language shows its own; a word with no translation stays as it was written. A
 * notice that is only on some pages is on their translations too.
 *
 * The panel always shows the words as they were written.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

defined( 'ABSPATH' ) || exit;

final class Languages {

	public const GROUP = 'Taselo Popups';

	/** What a notice says, and where it leads: a shop has another page, another form or another code in each language. */
	private const WORDS = array( 'title', 'text', 'button', 'link', 'button2', 'link2', 'code', 'code_words', 'picture_alt', 'until_words', 'form', 'signup_button', 'signup_consent', 'signup_thanks', 'gift_words', 'gift_file' );

	/** What has been told to WPML: so it is told again only when something changes. */
	private const TOLD = 'taselo_popups_words_told';

	public static function register(): void {
		if ( '' === self::which() ) {
			return;
		}
		add_action( 'admin_init', array( self::class, 'admin' ) );
		add_action( 'taselo_popups_published', array( self::class, 'published' ) );
	}

	/** 'polylang', 'wpml' or '' when the site has one language. */
	public static function which(): string {
		if ( function_exists( 'pll_register_string' ) && function_exists( 'pll_translate_string' ) && function_exists( 'pll_current_language' ) ) {
			return 'polylang'; // Polylang first: it can answer to some WPML names too.
		}
		return defined( 'ICL_SITEPRESS_VERSION' ) ? 'wpml' : '';
	}

	/** @return string[] The codes of the languages of the site. */
	private static function languages(): array {
		if ( 'polylang' === self::which() ) {
			return function_exists( 'pll_languages_list' ) ? array_map( 'strval', (array) pll_languages_list( array( 'fields' => 'slug' ) ) ) : array();
		}
		return array_map( 'strval', array_keys( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) ) ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a hook of WPML, which answers it.
	}

	private static function main(): string {
		if ( 'polylang' === self::which() ) {
			return function_exists( 'pll_default_language' ) ? (string) pll_default_language( 'slug' ) : '';
		}
		return (string) apply_filters( 'wpml_default_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a hook of WPML, which answers it.
	}

	/** The language of the page being shown; '' when the site has one language. */
	public static function current(): string {
		$which = self::which();
		if ( '' === $which ) {
			return '';
		}
		if ( 'polylang' === $which ) {
			return (string) pll_current_language( 'slug' );
		}
		$lang = (string) apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a hook of WPML, which answers it.
		return 'all' === $lang ? '' : $lang;
	}

	/** A notice in the language of the page, or in the one asked for (what a page sends back says its own). */
	public static function view( array $data, string $id, string $asked = '' ): array {
		if ( '' === self::which() || '' === $id ) {
			return $data;
		}
		$lang = '' !== $asked && in_array( $asked, self::languages(), true ) ? $asked : self::current();
		if ( '' === $lang || $lang === self::main() ) {
			return $data;
		}
		$wpml = 'wpml' === self::which();
		foreach ( self::words( $data ) as $what => $value ) {
			$data[ $what ] = $wpml
				? (string) apply_filters( 'wpml_translate_single_string', $value, self::GROUP, self::name( $id, $what ), $lang ) // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a hook of WPML, which answers it.
				: (string) pll_translate_string( $value, $lang );
		}
		return Plugin::instance()->clean( $data ); // the translations follow the same rules as the words
	}

	/** What a page sends back carries its language: the answers are said in it. */
	public static function speak( string $lang ): void {
		$locale = '';
		if ( 'polylang' === self::which() && function_exists( 'pll_languages_list' ) ) {
			$locale = array_combine( self::languages(), (array) pll_languages_list( array( 'fields' => 'locale' ) ) )[ $lang ] ?? '';
		} elseif ( 'wpml' === self::which() ) {
			$locale = ( (array) apply_filters( 'wpml_active_languages', null, array( 'skip_missing' => 0 ) ) )[ $lang ]['default_locale'] ?? ''; // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a hook of WPML, which answers it.
		}
		if ( '' !== (string) $locale ) {
			switch_to_locale( (string) $locale );
		}
	}

	/** A page, post, category or tag in the language of the page being shown, or in the one asked for; itself when it has no translation. */
	public static function same( int $id, string $kind, string $lang = '' ): int {
		$which = self::which();
		if ( '' === $which || ! $id ) {
			return $id;
		}
		if ( 'polylang' === $which ) {
			$get = 'term' === $kind ? 'pll_get_term' : 'pll_get_post';
			return function_exists( $get ) ? ( (int) ( '' !== $lang ? $get( $id, $lang ) : $get( $id ) ) ?: $id ) : $id;
		}
		$term = 'term' === $kind ? get_term( $id ) : null;
		$type = 'term' === $kind ? ( $term instanceof \WP_Term ? $term->taxonomy : '' ) : (string) get_post_type( $id );
		return '' === $type ? $id : ( (int) apply_filters( 'wpml_object_id', $id, $type, true, '' !== $lang ? $lang : null ) ?: $id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a hook of WPML, which answers it.
	}

	/** The same page, product or category in every language, with itself. @return int[] */
	public static function twins( int $id, string $kind ): array {
		$all = array( $id );
		foreach ( $id && '' !== self::which() ? self::languages() : array() as $lang ) {
			$all[] = self::same( $id, $kind, $lang );
		}
		return array_values( array_unique( $all ) );
	}

	/** @return array<string, string> What => words, for one notice. */
	private static function words( array $data ): array {
		return array_filter( array_intersect_key( $data, array_flip( (array) apply_filters( 'taselo_popups_words', self::WORDS ) ) ), static fn( $value ): bool => is_string( $value ) && '' !== trim( $value ) );
	}

	/** How WPML knows a word: by its notice and its place there, never by the words themselves. */
	private static function name( string $id, string $what ): string {
		return $id . ' · ' . $what;
	}

	/** WPML: the words of a notice that has just been published. */
	public static function published( string $id ): void {
		if ( 'wpml' === self::which() ) {
			self::tell( $id );
		}
	}

	private static function tell( string $id ): void {
		foreach ( self::words( Plugin::instance()->store()->data( $id ) ) as $what => $value ) {
			do_action( 'wpml_register_single_string', self::GROUP, self::name( $id, $what ), $value ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- a hook of WPML, which answers it.
		}
	}

	/**
	 * In the admin: Polylang lists the words that are registered while its page is open; WPML keeps them, so it is told
	 * about every notice once (and again after an update of Taselo Popups).
	 */
	public static function admin(): void {
		$plugin = Plugin::instance();
		if ( 'polylang' === self::which() ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only decides when to list the words.
			if ( 'mlang_strings' !== ( isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '' ) ) {
				return;
			}
			$names = $plugin->store()->collections();
			foreach ( $plugin->store()->on_site( true ) as $id => $data ) {
				foreach ( self::words( $data ) as $what => $value ) {
					pll_register_string( ( $names[ $id ] ?? $id ) . ' · ' . $what, $value, self::GROUP, 'text' === $what );
				}
			}
			return;
		}
		$version = (string) $plugin->get( 'version' );
		if ( ! has_action( 'wpml_register_single_string' ) || get_option( self::TOLD ) === $version ) { // WPML without its String Translation: told when that is there
			return;
		}
		foreach ( array_keys( $plugin->store()->on_site( true ) ) as $id ) {
			self::tell( (string) $id );
		}
		update_option( self::TOLD, $version, false );
	}
}
