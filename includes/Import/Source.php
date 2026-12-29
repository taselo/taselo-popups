<?php
/**
 * A plugin whose popups can be copied, and what the sources share: reading the words of a popup out of its HTML.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups\Import;

use Taselo\Popups\Plugin;

defined( 'ABSPATH' ) || exit;

abstract class Source {

	/** The name of the plugin. */
	abstract public function label(): string;

	/** @return array<int, array{id: string, name: string, on: bool, note?: string}> A note: why it cannot be copied. */
	abstract public function popups(): array;

	/**
	 * A popup as the data of a notice, and what a notice cannot keep of it, in words.
	 *
	 * @return array{data: array<string, mixed>, left: string[]}
	 */
	abstract public function read( string $id ): array;

	/** @return string[] The shortcodes that open its popups from a page. */
	abstract public function shortcodes(): array;

	/** What in a page opens one of its popups, besides the shortcodes: a selector. */
	abstract public function links( string $id ): string;

	/** The name its shortcodes may call it by, in place of the number. */
	public function name( string $id ): string {
		return '';
	}

	/** The forms a notice can hold, by the shortcode of their plugins. */
	private const FORMS = 'contact-form-7|contact-form|wpforms|gravityform|ninja_forms?|formidable|fluentform|forminator_form|everest_form|mc4wp_form|sibwp_form|mailpoet_form|newsletter_form|happyforms|weforms|ws_form|jetpack-form|sureforms';

	/** Popups kept as entries of WordPress. @return \WP_Post[] */
	protected static function entries( string $type ): array {
		return get_posts(
			array(
				'post_type'        => $type,
				'post_status'      => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'numberposts'      => 500,
				'orderby'          => 'ID',
				'order'            => 'DESC',
				'suppress_filters' => true, // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.SuppressFilters_suppress_filters -- the entries of another plugin, in every language.
			)
		);
	}

	/**
	 * The parts of a notice in a piece of HTML: the first heading, the words, a picture, a video, two buttons, a form.
	 *
	 * @return array<string, string>
	 */
	protected static function parts( string $html ): array {
		$out  = array();
		$html = str_replace( "\r", '', $html );
		if ( preg_match( '~<!-- wp:wpforms/form-selector (\{.*?\}) /-->~', $html, $m ) ) {
			$form = json_decode( $m[1], true );
			if ( ! empty( $form['formId'] ) ) {
				$out['form'] = '[wpforms id="' . absint( $form['formId'] ) . '"]';
			}
		}
		if ( ! isset( $out['form'] ) && preg_match( '~\[(?:' . self::FORMS . ')(?:\s[^\]]*)?\]~', $html, $m ) ) {
			$out['form'] = $m[0];
		}
		if ( preg_match( '~(?:youtube(?:-nocookie)?\.com/(?:watch\?(?:[^"\s<]*&)?v=|embed/|shorts/)|youtu\.be/)([\w-]{11})~', $html, $m ) ) {
			$out['video'] = 'https://www.youtube.com/watch?v=' . $m[1];
			$html         = (string) preg_replace( '~^\s*https?://(?:www\.|m\.)?(?:youtube\.com|youtu\.be)/\S+\s*$~m', '', $html );
			$html         = (string) preg_replace( '~\[/?embed[^\]]*\]~', '', $html );
		}
		if ( preg_match( '~<img\s[^>]*>~i', $html, $m ) ) {
			$out['picture']       = self::attribute( $m[0], 'src' );
			$out['picture_alt']   = self::attribute( $m[0], 'alt' );
			$out['picture_place'] = 'above'; // among the words, never behind them
		}
		// A link drawn as a button is a button of the notice, not a link in its words.
		$buttons = array();
		$html    = (string) preg_replace_callback(
			'~<a\s([^>]*)>(.*?)</a>~is',
			static function ( array $m ) use ( &$buttons ): string {
				$words = self::plain( $m[2] );
				if ( '' === $words ) {
					return '';
				}
				if ( count( $buttons ) < 2 && preg_match( '~\b(?:btn|button|cta)|(?:btn|button|cta)\b~i', self::attribute( '<a ' . $m[1] . '>', 'class' ) ) ) {
					$buttons[] = array( $words, self::attribute( '<a ' . $m[1] . '>', 'href' ) );
					return '';
				}
				return $m[0];
			},
			$html
		);
		foreach ( $buttons as $n => [ $words, $link ] ) {
			$out[ $n ? 'button2' : 'button' ] = $words;
			$out[ $n ? 'link2' : 'link' ]     = self::address( $link );
		}
		if ( preg_match( '~<h[1-6][^>]*>(.*?)</h[1-6]>~is', $html, $m ) && '' !== self::plain( $m[1] ) ) {
			$out['title'] = self::plain( $m[1] );
			$html         = (string) preg_replace( '~' . preg_quote( $m[0], '~' ) . '~', '', $html, 1 );
		}
		$out['text'] = self::words( $html );
		return array_filter( $out, 'strlen' );
	}

	/** Words with their lines, bold, italic and links; no other tag, no shortcode. */
	protected static function words( string $html ): string {
		$html = (string) preg_replace( array( '~<!--.*?-->~s', '~<(script|style|form|iframe|noscript|button|select|textarea)\b.*?</\1>~is' ), '', $html );
		$html = strip_shortcodes( $html );
		$html = (string) preg_replace( '~\[/?(?:' . self::FORMS . '|[a-z0-9]+[_-][a-z0-9_-]*)(?:\s[^\]]*)?/?\]~i', '', $html ); // those of plugins that are off
		$html = (string) preg_replace( '~<li[^>]*>~i', "\n• ", $html );
		$html = (string) preg_replace( '~<br\s*/?>~i', "\n", $html );
		$html = (string) preg_replace( '~</(?:p|div|h[1-6]|ul|ol|section|blockquote|figure|table|tr)>~i', "\n\n", $html );
		$html = wp_kses( $html, array( 'a' => array( 'href' => true ), 'strong' => array(), 'b' => array(), 'em' => array(), 'i' => array() ) );
		$html = str_replace( array( '&nbsp;', "\xc2\xa0" ), ' ', $html );
		$html = (string) preg_replace( array( '~[ \t]+~', '~ *\n *~', '~<(strong|b|em|i)>\s*</\1>~', '~\n{3,}~' ), array( ' ', "\n", '', "\n\n" ), $html );
		return trim( $html );
	}

	/** One line of words. A new line in it is a space: "Spring<br>Collection" is two words. */
	protected static function plain( string $html ): string {
		$html = (string) preg_replace( '~<br\s*/?>|</(?:p|div|h[1-6]|li)>~i', ' ', strip_shortcodes( $html ) );
		return trim( (string) preg_replace( '~\s+~u', ' ', html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) ) );
	}

	/** Where a button goes; '' when nobody ever wrote it ("#"): then it closes the notice. */
	protected static function address( mixed $link ): string {
		$link = trim( (string) ( is_scalar( $link ) ? $link : '' ) );
		return preg_match( '~^(?:https?://)?#?$~i', $link ) ? '' : $link;
	}

	private static function attribute( string $tag, string $name ): string {
		return preg_match( '~\s' . $name . '\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i', $tag, $m ) ? html_entity_decode( '' !== $m[1] ? $m[1] : ( $m[2] ?? '' ), ENT_QUOTES, 'UTF-8' ) : '';
	}

	/** A colour as #rrggbb; '' when there is none, or when it cannot be seen. */
	protected static function colour( mixed $value ): string {
		$value = trim( (string) ( is_scalar( $value ) ? $value : '' ) );
		if ( preg_match( '~^rgba?\(\s*(\d+)[\s,]+(\d+)[\s,]+(\d+)(?:[\s,/]+([\d.]+))?\s*\)$~', $value, $m ) ) {
			return isset( $m[4] ) && (float) $m[4] < 0.2 ? '' : sprintf( '#%02x%02x%02x', min( 255, (int) $m[1] ), min( 255, (int) $m[2] ), min( 255, (int) $m[3] ) );
		}
		return strtolower( (string) sanitize_hex_color( 9 === strlen( $value ) ? substr( $value, 0, 7 ) : $value ) );
	}

	/** The picture behind the words of the other popup. A notice has one picture: the one of the message comes first. @return array<string, mixed> */
	protected static function behind( array $data, string $picture, array &$left ): array {
		if ( ! empty( $data['picture'] ) ) {
			$left[] = __( 'The picture behind its words: a notice has one picture', 'taselo-popups' );
			return $data;
		}
		return array_replace( $data, array( 'picture' => $picture, 'picture_place' => 'over' ) );
	}

	/**
	 * Colours that could be read only on the picture of the other popup. White on white: the picture was the background,
	 * so the background becomes one the words are read on. Otherwise the words choose white or black by themselves.
	 *
	 * @return array<string, mixed>
	 */
	protected static function readable( array $data ): array {
		$apart = ! empty( $data['ink'] ) && ! empty( $data['bg'] ) ? Plugin::contrast( $data['ink'], $data['bg'] ) : 21;
		if ( $apart < 1.3 && 'over' === ( $data['picture_place'] ?? '' ) ) {
			$data['bg'] = Plugin::ink_on( $data['ink'] );
		} elseif ( $apart < 3 ) {
			$data['ink'] = '';
		}
		return $data;
	}

	/** How soon it comes back, from the seconds the other plugin waits; more than two weeks is never, the kinder choice. */
	protected static function again( int $seconds, array &$left ): string {
		if ( $seconds <= 0 ) {
			return 'page';
		}
		if ( $seconds > 15 * DAY_IN_SECONDS && $seconds < 300 * DAY_IN_SECONDS ) {
			/* translators: %d: how many days. */
			$left[] = sprintf( __( 'Once closed, it came back after %d days: now it does not come back', 'taselo-popups' ), (int) round( $seconds / DAY_IN_SECONDS ) );
		}
		return $seconds <= 2 * DAY_IN_SECONDS ? 'day' : ( $seconds <= 15 * DAY_IN_SECONDS ? 'week' : 'never' );
	}

	/**
	 * Where it shows, from what the other plugin asks: places it is on, and places it is not on. What it cannot say
	 * leaves it on no page, and says so: better than on every page.
	 *
	 * @param array<int, array{kind: string, id: int}|string> $only 'home', or a page, post or category.
	 * @param array<int, array{kind: string, id: int}|string> $not
	 * @return array<string, mixed>
	 */
	protected static function where( array $only, array $not, bool $unknown, array &$left ): array {
		if ( array( 'home' ) === $only && ! $not && ! $unknown ) {
			return array( 'where' => 'home' );
		}
		$front = (int) get_option( 'page_on_front' );
		$ids   = static function ( array $list ) use ( $front, &$unknown ): array {
			$out = array();
			foreach ( $list as $place ) {
				if ( 'home' === $place ) {
					$place   = array( 'kind' => 'post', 'id' => $front );
					$unknown = $unknown || ! $front;
				}
				if ( is_array( $place ) && ! empty( $place['id'] ) ) {
					$out[ $place['kind'] . $place['id'] ] = $place;
				}
			}
			return array_values( $out );
		};
		$only  = $ids( $only );
		$not   = $ids( $not );
		if ( $unknown || ( $only && $not ) ) {
			$left[] = __( 'Where it shows: choose it again', 'taselo-popups' );
			return array( 'where' => 'only', 'places' => $only );
		}
		return $only ? array( 'where' => 'only', 'places' => $only ) : ( $not ? array( 'where' => 'not', 'places' => $not ) : array( 'where' => 'all' ) );
	}

	/** The same layout everywhere, or none on the screens where the other plugin hides it. @return array<string, mixed> */
	protected static function layout( string $layout, bool $tablet = true, bool $phone = true ): array {
		return $tablet && $phone ? array( 'layout' => $layout, 'layout_tablet' => $layout, 'layout_phone' => $layout ) : array(
			'per_screen'    => true,
			'layout'        => $layout,
			'layout_tablet' => $tablet ? $layout : 'none',
			'layout_phone'  => $phone ? $layout : 'none',
		);
	}

	/** @return int[] Numbers in a list, in words with commas, or as the keys of a list of titles. */
	protected static function ids( mixed $value ): array {
		if ( is_string( $value ) || is_int( $value ) ) {
			$value = explode( ',', (string) $value );
		}
		$value = (array) $value;
		if ( ! array_is_list( $value ) ) {
			$value = array_keys( $value );
		}
		return array_values( array_filter( array_map( 'absint', array_filter( $value, 'is_scalar' ) ) ) );
	}
}
