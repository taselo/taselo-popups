<?php
/**
 * The two emails of a sign-up: the gift to who signed up, and a line to the shop.
 *
 * Both leave from this site, as any email of WordPress, once the visitor has had the answer: nobody waits for them. The
 * gift is on the notice too, so nothing is lost when an email does not arrive.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

defined( 'ABSPATH' ) || exit;

final class Mail {

	/** @var array<int, array{0: string, 1: string, 2: string, 3: string}> To, subject, HTML, what says it was sent. */
	private static array $waiting = array();

	/**
	 * The gift, in the language of the page. The same one to the same address once a day, and no more than a hundred an
	 * hour from the whole site: a machine cannot use it to write to people who never asked. Past that the notice shows it.
	 */
	public static function gift( string $email, array $o ): bool {
		$gift = Plugin::gift( $o );
		if ( '' === $gift || empty( $o['gift_mail'] ) ) {
			return false;
		}
		$key = 'taselo_popups_gift_' . substr( wp_hash( strtolower( $email ) . '|' . $o['id'] . '|' . $o['code'] . '|' . $o['gift_file'] ), 0, 20 );
		if ( get_transient( $key ) ) {
			return true; // it has it already
		}
		$hour = 'taselo_popups_gifts_' . gmdate( 'YmdH' );
		$many = (int) get_transient( $hour );
		/** How many gifts the site sends by email in an hour. */
		if ( $many >= (int) apply_filters( 'taselo_popups_gift_limit', 100 ) ) {
			return false;
		}
		set_transient( $hour, $many + 1, HOUR_IN_SECONDS );
		set_transient( $key, 1, DAY_IN_SECONDS );
		$site  = self::site();
		$file  = 'file' === $gift;
		$words = $file
			? __( 'Thank you for signing up. Here is your file.', 'taselo-popups' )
			: __( 'Thank you for signing up. Here is your code: write it at the checkout.', 'taselo-popups' );
		$link  = $file ? (string) $o['gift_file'] : ( '' !== (string) $o['button'] && preg_match( '~^https?://~', (string) $o['link'] ) ? (string) $o['link'] : home_url( '/' ) );
		$label = $file
			? Plugin::gift_label( $o )
			/* translators: %s: the name of the site. */
			: ( home_url( '/' ) === $link ? sprintf( __( 'Go to %s', 'taselo-popups' ), $site ) : (string) $o['button'] );
		$html  = self::text( $words )
			. ( $file ? '' : '<p style="margin:0 0 22px;padding:16px;border:2px dashed #8b919d;border-radius:12px;text-align:center;font-size:24px;line-height:1.3;font-weight:700;letter-spacing:2px;word-break:break-all">' . esc_html( (string) $o['code'] ) . '</p>' )
			. self::button( $link, $label, $o );
		/* translators: %s: the name of the site. */
		$why = sprintf( __( 'You get this email because you signed up on %s.', 'taselo-popups' ), $site );
		self::later(
			$email,
			/* translators: %s: the name of the site. */
			$file ? sprintf( __( 'Your file from %s', 'taselo-popups' ), $site ) : sprintf( __( 'Your code from %s', 'taselo-popups' ), $site ),
			self::page( '' !== (string) $o['title'] ? (string) $o['title'] : __( 'Thank you', 'taselo-popups' ), $html, $why, (string) $o['bg'] ),
			$key
		);
		return true;
	}

	/** A line to the administration address of the site, in the language of the site. */
	public static function tell( string $email, string $name, string $page, array $o ): void {
		$to = (string) get_option( 'admin_email' );
		if ( empty( $o['signup_tell'] ) || ! is_email( $to ) ) {
			return;
		}
		$own  = switch_to_locale( (string) get_option( 'WPLANG' ) ?: 'en_US' );
		$rows = array_filter(
			array(
				__( 'Email', 'taselo-popups' )  => $email,
				__( 'Name', 'taselo-popups' )   => $name,
				__( 'Notice', 'taselo-popups' ) => Plugin::instance()->store()->name( (string) $o['id'] ),
				__( 'Page', 'taselo-popups' )   => $page,
			),
			'strlen'
		);
		$html = '<table role="presentation" cellpadding="0" cellspacing="0" style="width:100%;margin:0 0 22px;border-collapse:collapse">';
		foreach ( $rows as $what => $value ) {
			$html .= '<tr><td style="padding:5px 16px 5px 0;color:#5b6270;vertical-align:top;white-space:nowrap">' . esc_html( $what ) . '</td><td style="width:100%;padding:5px 0;font-weight:600;word-break:break-word">' . esc_html( $value ) . '</td></tr>';
		}
		$html .= '</table>' . self::button( add_query_arg( 'signups', '1', admin_url( 'admin.php?page=taselo-popups' ) ), __( 'See all the sign-ups', 'taselo-popups' ), array() );
		self::later(
			$to,
			/* translators: %s: the name of the site. */
			sprintf( __( 'New sign-up on %s', 'taselo-popups' ), self::site() ),
			self::page( __( 'New sign-up', 'taselo-popups' ), $html, __( 'To stop these emails, open the notice in Taselo Popups: Message, Email sign-up.', 'taselo-popups' ), '' )
		);
		if ( $own ) {
			restore_previous_locale();
		}
	}

	/**
	 * An email with the look of the others, for an add-on: it leaves at once.
	 *
	 * @param array{title: string, text: string, button: string, link: string, why: string} $say What it says.
	 * @param array<string, string>                                                        $o   The colours of the notice: accent, bg.
	 * @return bool Whether it left.
	 */
	public static function write( string $to, string $subject, array $say, array $o = array() ): bool {
		return is_email( $to ) && self::leave( $to, $subject, self::page( $say['title'], self::text( $say['text'] ) . self::button( $say['link'], $say['button'], $o ), $say['why'], (string) ( $o['bg'] ?? '' ) ) );
	}

	private static function site(): string {
		$name = trim( wp_specialchars_decode( (string) get_option( 'blogname' ), ENT_QUOTES ) );
		return '' !== $name ? $name : (string) wp_parse_url( home_url(), PHP_URL_HOST );
	}

	private static function text( string $words ): string {
		return '<p style="margin:0 0 22px">' . esc_html( $words ) . '</p>';
	}

	/** In the colours of the button of the notice; black without one. */
	private static function button( string $link, string $label, array $o ): string {
		$ground = sanitize_hex_color( (string) ( $o['accent'] ?? '' ) ) ?: '#0a0a0a';
		$ink    = '#0a0a0a' === $ground ? '#ffffff' : Plugin::ink_on( $ground );
		return '<p style="margin:0"><a href="' . esc_url( $link ) . '" style="display:block;padding:14px 20px;border-radius:26px;background:' . $ground . ';color:' . $ink . ';' . ( '#ffffff' === $ground ? 'border:1px solid #8b919d;' : '' ) . 'text-align:center;text-decoration:none;font-weight:600">' . esc_html( $label ) . '</a></p>';
	}

	/** Tables and styles on each part: the programs that read emails know no others. */
	private static function page( string $title, string $html, string $why, string $colour ): string {
		$dir = is_rtl() ? 'rtl' : 'ltr';
		return '<!doctype html><html dir="' . $dir . '" lang="' . esc_attr( str_replace( '_', '-', determine_locale() ) ) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>' . esc_html( $title ) . '</title></head>'
			. '<body style="margin:0;padding:0;background:#f2f3f5"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f3f5"><tr><td align="center" style="padding:28px 14px">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border-radius:14px;border-top:8px solid ' . ( sanitize_hex_color( $colour ) ?: '#0a0a0a' ) . '"><tr><td dir="' . $dir . '" align="' . ( is_rtl() ? 'right' : 'left' ) . '" style="padding:30px 28px;font-family:Helvetica,Arial,sans-serif;font-size:16px;line-height:1.5;color:#17191e">'
			. '<h1 style="margin:0 0 12px;font-size:26px;line-height:1.2">' . esc_html( $title ) . '</h1>' . $html
			. '<p style="margin:26px 0 0;font-size:13px;color:#5b6270">' . esc_html( $why ) . '</p></td></tr></table></td></tr></table></body></html>';
	}

	private static function later( string $to, string $subject, string $html, string $key = '' ): void {
		if ( ! self::$waiting ) {
			add_action( 'shutdown', array( self::class, 'send' ) );
		}
		self::$waiting[] = array( $to, $subject, $html, $key );
	}

	/** The answer has gone to the visitor; now the emails. */
	public static function send(): void {
		if ( function_exists( 'fastcgi_finish_request' ) ) {
			fastcgi_finish_request();
		} elseif ( function_exists( 'litespeed_finish_request' ) ) {
			litespeed_finish_request();
		}
		foreach ( self::$waiting as $one ) {
			if ( ! self::leave( $one[0], $one[1], $one[2] ) && '' !== $one[3] ) {
				delete_transient( $one[3] ); // it did not leave: signing up again sends it
			}
		}
		self::$waiting = array();
	}

	private static function leave( string $to, string $subject, string $html ): bool {
		// WordPress signs its emails "WordPress": here the name of the site, unless something else has chosen.
		$name = static fn( $from ) => 'WordPress' === $from ? self::site() : $from;
		add_filter( 'wp_mail_from_name', $name, 5 );
		$left = wp_mail( $to, $subject, $html, array( 'Content-Type: text/html; charset=UTF-8' ) );
		remove_filter( 'wp_mail_from_name', $name, 5 );
		return (bool) $left;
	}
}
