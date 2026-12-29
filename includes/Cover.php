<?php
/**
 * A notice drawn small, for Taselo Hub: a page of the site and the notice on it, in its layout on a computer (on a
 * phone when it is hidden on a computer), its colours and its heading. Made here, as SVG: nothing is asked of anyone else.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

defined( 'ABSPATH' ) || exit;

final class Cover {

	private const W = 240;
	private const H = 180;

	public static function register(): void {
		add_action( 'wp_ajax_taselo_popups_cover', array( self::class, 'send' ) );
	}

	/** Its address, for Taselo Hub: it changes when the notice changes. */
	public static function url( string $id, int $time ): string {
		return add_query_arg(
			array(
				'action' => 'taselo_popups_cover',
				'id'     => rawurlencode( $id ),
				'v'      => TASELO_POPUPS_VERSION . '-' . $time, // a new version may draw it differently
			),
			admin_url( 'admin-ajax.php' )
		);
	}

	/** The picture, for who looks after the notices. */
	public static function send(): void {
		$id = isset( $_GET['id'] ) ? sanitize_key( wp_unslash( $_GET['id'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- a picture, only read, for who may open the panel.
		$store = Plugin::instance()->store();
		if ( ! current_user_can( Settings::who() ) || '' === $id || ! isset( $store->collections()[ $id ] ) ) {
			status_header( 404 );
			exit;
		}
		header( 'Content-Type: image/svg+xml; charset=utf-8' );
		header( 'Cache-Control: private, max-age=604800' );
		echo self::svg( (array) $store->info( $id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- an SVG file made in svg(), every word and value escaped there; wp_kses() would lowercase viewBox and linearGradient, which an SVG file needs as they are.
		exit;
	}

	private static function x( string $text ): string {
		return htmlspecialchars( $text, ENT_XML1 | ENT_QUOTES, 'UTF-8' );
	}

	private static function colour( $value, string $usual ): string {
		$value = is_string( $value ) ? sanitize_hex_color( $value ) : '';
		return $value ? $value : $usual;
	}

	/** @param array<string, mixed> $info What the list keeps of a notice. */
	public static function svg( array $info ): string {
		$look    = (array) ( $info['look'] ?? array() );
		if ( 'device' === ( $look['scheme'] ?? '' ) ) { // light by day: the cover shows that one
			$look = array_merge( $look, array( 'bg' => '#ffffff', 'ink' => '#1c1f24' ) );
		}
		$bg      = self::colour( $look['bg'] ?? '', '#0a0a0a' );
		$accent  = self::colour( $look['accent'] ?? '', '#f59e0b' );
		$ink     = self::colour( $look['ink'] ?? '', Plugin::ink_on( $bg ) );
		$layouts = (array) ( $info['layouts'] ?? array() );
		$layout  = (string) ( $layouts[0] ?? 'popup' );
		if ( '' === $layout || 'none' === $layout ) {
			$layout = (string) ( $layouts[2] ?? 'popup' );
		}
		$words = trim( (string) ( $info['title'] ?? '' ) );
		$words = '' !== $words ? $words : trim( (string) ( $info['words'] ?? '' ) );
		$short = static fn( int $n ): string => mb_strlen( $words ) > $n ? rtrim( mb_substr( $words, 0, $n - 1 ) ) . '…' : $words;

		// The page: a light page with lines of text.
		$page = '<rect width="240" height="180" fill="#f4f4f5"/><rect width="240" height="22" fill="#e4e4e7"/>'
			. '<rect x="14" y="8" width="44" height="6" rx="3" fill="#a1a1aa"/><rect x="150" y="8" width="76" height="6" rx="3" fill="#d4d4d8"/>';
		for ( $i = 0; $i < 9; $i++ ) {
			$page .= '<rect x="40" y="' . ( 36 + $i * 14 ) . '" width="' . ( 0 === $i % 3 ? 120 : 160 ) . '" height="6" rx="3" fill="#d4d4d8"/>';
		}
		$text  = static fn( float $tx, float $ty, int $size, string $line, string $anchor = 'middle' ): string => '' === $line ? '' : '<text x="' . $tx . '" y="' . $ty . '" font-family="system-ui,-apple-system,Segoe UI,Roboto,sans-serif" font-size="' . $size . '" font-weight="700" fill="' . $ink . '" text-anchor="' . $anchor . '">' . self::x( $line ) . '</text>';
		// The heading, large, on two lines at most; a short one larger still. $foot: where its last line stands.
		$head  = static function ( float $tx, float $foot, int $size, float $room, string $anchor = 'start' ) use ( $words, $text ): string {
			$size  = mb_strlen( $words ) <= 8 ? (int) round( $size * 1.5 ) : $size;
			$most  = max( 5, (int) floor( $room / ( $size * 0.56 ) ) );
			$lines = array( '' );
			foreach ( (array) preg_split( '~\s+~u', $words ) as $word ) {
				$last = count( $lines ) - 1;
				$next = trim( $lines[ $last ] . ' ' . $word );
				if ( '' === $lines[ $last ] || mb_strlen( $next ) <= $most ) {
					$lines[ $last ] = $next;
				} else {
					$lines[] = (string) $word;
				}
			}
			if ( count( $lines ) > 2 ) {
				$lines = array( $lines[0], $lines[1] . '…' );
			}
			$out = '';
			foreach ( $lines as $i => $line ) {
				$line = mb_strlen( $line ) > $most ? rtrim( mb_substr( $line, 0, $most - 1 ) ) . '…' : $line;
				$out .= $text( $tx, $foot - ( count( $lines ) - 1 - $i ) * $size, $size, $line, $anchor );
			}
			return $out;
		};
		$btn   = static fn( float $bx, float $by, float $bw ): string => '<rect x="' . $bx . '" y="' . $by . '" width="' . $bw . '" height="9" rx="4.5" fill="' . $accent . '"/>';
		$bar   = static fn( float $y, float $h ): string => '<rect y="' . $y . '" width="240" height="' . $h . '" fill="' . $bg . '"/>';
		$notice = '';
		switch ( $layout ) {
			case 'top':
			case 'ticker':
				$notice = $bar( 0, 22 ) . $text( 'ticker' === $layout ? 14 : 120, 15, 10, $short( 34 ), 'ticker' === $layout ? 'start' : 'middle' );
				break;
			case 'bottom':
				$notice = $bar( 158, 22 ) . $text( 120, 173, 10, $short( 34 ) );
				break;
			case 'floating':
				$notice = '<rect x="36" y="146" width="168" height="22" rx="11" fill="' . $bg . '"/>' . $text( 120, 161, 10, $short( 26 ) );
				break;
			case 'corner':
				$notice = '<rect x="126" y="104" width="102" height="64" rx="10" fill="' . $bg . '"/>' . $head( 136, 140, 13, 84 ) . $btn( 136, 150, 44 );
				break;
			case 'drawer':
				$notice = '<rect width="240" height="180" fill="#000" opacity=".35"/><path d="M148 0h80a12 12 0 0 1 12 12v156a12 12 0 0 1-12 12h-80z" fill="' . $bg . '"/>'
					. $head( 160, 92, 15, 72 ) . $btn( 160, 104, 64 );
				break;
			case 'hint':
				$notice = '<rect x="40" y="36" width="70" height="12" rx="3" fill="#a1a1aa"/><path d="M75 56l7 8h46a10 10 0 0 1 10 10v24a10 10 0 0 1-10 10H38a10 10 0 0 1-10-10V74a10 10 0 0 1 10-10h30z" fill="' . $bg . '"/>'
					. $head( 40, 94, 12, 88 );
				break;
			case 'sheet':
				$notice = '<path d="M40 112a12 12 0 0 1 12-12h136a12 12 0 0 1 12 12v68H40z" fill="' . $bg . '"/><rect x="108" y="106" width="24" height="3" rx="1.5" fill="' . $ink . '" opacity=".4"/>'
					. $head( 54, 144, 16, 134 ) . $btn( 54, 156, 132 );
				break;
			case 'door':
				$notice = '<path d="M120 24 86 54M120 24l34 30" stroke="#71717a" stroke-width="1.5" fill="none"/><circle cx="120" cy="24" r="3" fill="#71717a"/>'
					. '<rect x="62" y="54" width="116" height="58" rx="8" fill="' . $bg . '"/>' . $head( 120, 90, 17, 104, 'middle' );
				break;
			default: // popup and the layouts of add-ons
				$notice = '<rect width="240" height="180" fill="#000" opacity=".35"/><rect x="48" y="38" width="144" height="100" rx="12" fill="' . $bg . '"/>'
					. $head( 62, 104, 18, 118 ) . $btn( 62, 116, 52 );
		}
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . self::W . ' ' . self::H . '" width="' . self::W . '" height="' . self::H . '">' . $page . $notice . '</svg>';
	}
}
