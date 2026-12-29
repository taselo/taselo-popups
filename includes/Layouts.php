<?php
/**
 * The layouts: the shape a notice takes on a screen. Each has its folder, layouts/<key>/:
 *
 *   layout.php   its name, its group and what it is for; its guide in the panel (fill, guide). A layout that is a style
 *                of another says so (of: its key; style: its name there): chosen under it, not in the list of layouts
 *   <key>.css    its rules, written on .tsl-here: the notice on the screen where this layout is chosen
 *
 * A notice has one layout for each screen (or none: not shown there), so the rules of each layout are
 * made for the three screens here.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

defined( 'ABSPATH' ) || exit;

final class Layouts {

	/** The screens, as the panel shows them: computer 1280 px, tablet 820 px, phone 390 px. */
	public const SCREENS = array(
		'computer' => '(min-width:1025px)',
		'tablet'   => '(min-width:601px) and (max-width:1024px)',
		'phone'    => '(max-width:600px)',
	);

	/*
	 * What a layout is, in its layout.php besides its name: 'stops' (it stops the visitor: one of them at a time on a
	 * page; bars do not), 'modal' (it takes the focus and keeps it inside until closed), 'push' ('top' or 'bottom': a
	 * bar that moves the page instead of covering it), 'slim' (a line: short words read best), 'no_form' (it has no room for the email form). A layout of an add-on says the same of itself.
	 */

	/** @return string[] The layouts that stop the visitor. */
	public static function stops(): array {
		return array_keys( array_filter( self::all(), static fn( array $l ): bool => ! empty( $l['stops'] ) ) );
	}

	/** @return array{stops: string[], modal: string[], push: array<string, string>, slim: string[], no_form: string[]} What the scripts need to know of them. */
	public static function kinds(): array {
		$all = self::all();
		return array(
			'stops' => self::stops(),
			'modal' => array_keys( array_filter( $all, static fn( array $l ): bool => ! empty( $l['modal'] ) ) ),
			'push'  => array_filter( array_map( static fn( array $l ): string => in_array( $l['push'] ?? '', array( 'top', 'bottom' ), true ) ? (string) $l['push'] : '', $all ) ),
			'slim'  => array_keys( array_filter( $all, static fn( array $l ): bool => ! empty( $l['slim'] ) ) ),
			'no_form' => array_keys( array_filter( $all, static fn( array $l ): bool => ! empty( $l['no_form'] ) ) ),
		);
	}

	/** @return array<string, array{label: string, family: string, text: string, css: string|array<string, string>}> */
	public static function all(): array {
		static $all = null;
		if ( null === $all ) {
			$all = array();
			foreach ( array( 'popup', 'sheet', 'top', 'bottom', 'floating', 'ticker', 'corner', 'drawer', 'hint', 'door' ) as $key ) {
				$all[ $key ] = (array) require __DIR__ . '/../layouts/' . $key . '/layout.php';
				$all[ $key ]['css'] ??= __DIR__ . '/../layouts/' . $key . '/' . $key . '.css';
			}
			/** An add-on brings its own. */
			$all = (array) apply_filters( 'taselo_popups_layouts', $all );
		}
		return $all;
	}

	/** @return array<string, string> */
	public static function labels(): array {
		return array_map( static fn( array $l ): string => (string) $l['label'], self::all() );
	}

	/**
	 * The rules of the layouts on the screens.
	 *
	 * @param array<string, string[]>|null $used For each screen, the layouts a page has; null: all of them (the panel's preview).
	 */
	public static function css( ?array $used = null ): string {
		$out = '';
		foreach ( self::all() as $key => $layout ) {
			$files = (array) $layout['css'];
			$rules = array();
			foreach ( self::SCREENS as $screen => $query ) {
				if ( null !== $used && ! in_array( $key, $used[ $screen ] ?? array(), true ) ) {
					continue;
				}
				$file = (string) ( $files[ $screen ] ?? $files[''] ?? $files[0] ?? '' );
				$css  = $rules[ $file ] ??= self::read( $file );
				$out .= '' !== $css ? '@media ' . $query . '{' . str_replace( '.tsl-here', '.tsl-ntc:not(.tsl-ntc--here)[data-' . $screen . '="' . $key . '"]', $css ) . '}' : '';
			}
		}
		return $out;
	}

	private static function read( string $file ): string {
		$css = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a file of the plugin.
		$css = str_replace( '<', '', wp_strip_all_tags( $css ) ); // it goes in the page: a file an add-on gives, too
		return trim( (string) preg_replace( array( '~/\*.*?\*/~s', '~\s+~' ), array( '', ' ' ), $css ) );
	}
}
