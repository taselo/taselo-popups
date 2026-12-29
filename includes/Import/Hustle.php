<?php
/**
 * The popups and slide-ins of Hustle: rows of its own tables, their parts kept as JSON.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups\Import;

defined( 'ABSPATH' ) || exit;

final class Hustle extends Source {

	/** Its ready palettes: background, words, button. */
	private const PALETTES = array(
		'gray_slate' => array( '#38454e', '#ffffff', '#38c5b5' ),
		'coffee'     => array( '#46403b', '#ffffff', '#c6a685' ),
		'ectoplasm'  => array( '#403159', '#ffffff', '#b9ce33' ),
		'blue'       => array( '#176387', '#ffffff', '#78b5d1' ),
		'sunrise'    => array( '#b03e34', '#ffffff', '#cbb000' ),
		'midnight'   => array( '#25282b', '#ffffff', '#dd4f3d' ),
	);

	private const SECONDS = array( 'seconds' => 1, 'minutes' => MINUTE_IN_SECONDS, 'hours' => HOUR_IN_SECONDS, 'days' => DAY_IN_SECONDS, 'weeks' => WEEK_IN_SECONDS, 'months' => MONTH_IN_SECONDS, 'years' => YEAR_IN_SECONDS );

	public function label(): string {
		return 'Hustle';
	}

	public function shortcodes(): array {
		return array( 'wd_hustle' );
	}

	public function links( string $id ): string {
		return '.hustle_module_' . (int) $id;
	}

	/** Its versions before 4.2 wrote a name in the shortcode; it still reads them. */
	public function name( string $id ): string {
		global $wpdb;
		$name = $wpdb->get_var( $wpdb->prepare( "SELECT meta_value FROM %i WHERE module_id = %d AND meta_key = 'shortcode_id'", $wpdb->prefix . 'hustle_modules_meta', (int) $id ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the table of another plugin, read once while importing.
		return trim( (string) $name, '" ' );
	}

	public function popups(): array {
		global $wpdb;
		$table = $wpdb->prefix . 'hustle_modules';
		if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the table of another plugin, read once while importing.
			return array();
		}
		$rows = (array) $wpdb->get_results( $wpdb->prepare( "SELECT module_id, module_name, module_type, active FROM %i WHERE module_type IN ( 'popup', 'slidein', 'embedded' ) ORDER BY module_id DESC LIMIT 500", $table ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- as above.
		return array_map(
			static fn( array $row ): array => array(
				'id'   => (string) $row['module_id'],
				'name' => '' !== (string) $row['module_name'] ? (string) $row['module_name'] : '#' . $row['module_id'],
				'on'   => (bool) $row['active'],
				'note' => 'embedded' === $row['module_type'] ? __( 'It sits inside a page: not a popup', 'taselo-popups' ) : '',
			),
			$rows
		);
	}

	/** @return array<string, array<string, mixed>> Its parts: content, design, settings, visibility, emails. */
	private static function meta( string $id ): array {
		global $wpdb;
		$out  = array();
		$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT meta_key, meta_value FROM %i WHERE module_id = %d', $wpdb->prefix . 'hustle_modules_meta', (int) $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the table of another plugin, read once while importing.
		foreach ( $rows as $row ) {
			$value                    = json_decode( (string) $row['meta_value'], true ) ?? json_decode( stripslashes( (string) $row['meta_value'] ), true );
			$out[ $row['meta_key'] ] = is_array( $value ) ? $value : array();
		}
		return $out + array_fill_keys( array( 'content', 'design', 'settings', 'visibility', 'emails' ), array() );
	}

	public function read( string $id ): array {
		global $wpdb;
		$row     = (array) $wpdb->get_row( $wpdb->prepare( 'SELECT module_type, module_mode FROM %i WHERE module_id = %d', $wpdb->prefix . 'hustle_modules', (int) $id ), ARRAY_A ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- the table of another plugin, read once while importing.
		$meta    = self::meta( $id );
		$content = $meta['content'];
		$design  = $meta['design'];
		$set     = $meta['settings'];
		$left    = array();
		$inside  = self::parts( (string) ( $content['main_content'] ?? '' ) );
		$title   = self::plain( (string) ( $content['title'] ?? '' ) );
		$sub     = self::plain( (string) ( $content['sub_title'] ?? '' ) );
		$data    = $inside;
		if ( '' !== $title ) {
			$first         = array_filter( array( $sub, (string) ( $inside['title'] ?? '' ) ), 'strlen' );
			$data['title'] = $title;
			$data['text']  = trim( implode( "\n\n", array_merge( array_map( static fn( string $s ): string => '<strong>' . esc_html( $s ) . '</strong>', $first ), array( (string) ( $inside['text'] ?? '' ) ) ) ) );
		}
		if ( ! empty( $content['feature_image'] ) ) {
			$data['picture']       = (string) $content['feature_image'];
			$data['picture_place'] = in_array( $design['feature_image_position'] ?? 'left', array( 'above', 'below' ), true ) ? 'above' : 'beside';
		}
		if ( ! empty( $content['background_image'] ) ) {
			$data = self::behind( $data, (string) $content['background_image'], $left );
		}
		if ( '0' !== (string) ( $content['show_cta'] ?? '0' ) && ! empty( $content['cta_label'] ) ) {
			$data['button'] = self::plain( (string) $content['cta_label'] );
			$data['link']   = 'close' === ( $content['cta_target'] ?? '' ) ? '' : self::address( $content['cta_url'] ?? '' );
			if ( '2' === (string) $content['show_cta'] && ! empty( $content['cta_two_label'] ) ) {
				$data['button2'] = self::plain( (string) $content['cta_two_label'] );
				$data['link2']   = 'close' === ( $content['cta_two_target'] ?? '' ) ? '' : self::address( $content['cta_two_url'] ?? '' );
			}
		}
		if ( 'optin' === ( $row['module_mode'] ?? '' ) ) {
			$fields                = (array) ( $meta['emails']['form_elements'] ?? array() );
			$data['signup']        = true;
			$data['signup_name']   = isset( $fields['first_name'] );
			$data['signup_button'] = self::plain( (string) ( $fields['submit']['label'] ?? '' ) );
			$data['signup_thanks'] = self::plain( (string) ( $meta['emails']['success_message'] ?? '' ) );
			$left[]                = __( 'Its sign-up form is now the one of the notice: the addresses go in Sign-ups', 'taselo-popups' );
		}

		if ( 'slidein' === ( $row['module_type'] ?? '' ) ) {
			$at           = (string) ( $set['display_position'] ?? 's' );
			// In the middle of an edge it is a bar, if its words fit in one: a bar shows no form and only the first lines.
			$short        = empty( $data['signup'] ) && mb_strlen( wp_strip_all_tags( (string) ( $data['text'] ?? '' ) ) ) <= 90;
			$data        += self::layout( $short ? ( array( 'n' => 'top', 's' => 'floating' )[ $at ] ?? 'corner' ) : 'corner' );
			$data['side'] = str_contains( $at, 'w' ) ? 'start' : 'end';
			$data['edge'] = str_starts_with( $at, 'n' ) ? 'top' : 'bottom';
		} else {
			$data += self::layout( 'popup' );
		}
		[ $bg, $ink, $accent ] = self::PALETTES[ $design['color_palette'] ?? '' ] ?? self::PALETTES['gray_slate'];
		if ( ! empty( $design['customize_colors'] ) ) {
			$bg     = self::colour( $design['main_bg_color'] ?? '' ) ?: $bg;
			$ink    = self::colour( $design['title_color'] ?? '' ) ?: $ink;
			$accent = self::colour( $design[ 'optin' === ( $row['module_mode'] ?? '' ) ? 'optin_submit_button_static_bg' : 'cta_button_static_bg' ] ?? '' ) ?: $accent;
		}
		$data = self::readable( array_replace( $data, array( 'bg' => $bg, 'ink' => $ink, 'accent' => $accent ) ) );

		$closed        = (string) ( $set['after_close'] ?? 'keep_show' );
		$data['again'] = 'keep_show' === $closed ? 'page' : self::again( (int) ( $set['expiration'] ?? 365 ) * ( self::SECONDS[ $set['expiration_unit'] ?? 'days' ] ?? DAY_IN_SECONDS ), $left );
		if ( ! empty( $set['is_schedule'] ) ) {
			$plan = (array) ( $set['schedule'] ?? array() );
			foreach ( array( 'from' => 'start', 'to' => 'end' ) as $ours => $theirs ) {
				$day = empty( $plan[ 'not_schedule_' . $theirs ] ) ? \DateTime::createFromFormat( '!m/d/Y', (string) ( $plan[ $theirs . '_date' ] ?? '' ) ) : false;
				if ( $day ) {
					$data[ $ours ] = $day->format( 'Y-m-d' );
				}
			}
			if ( 'week_days' === ( $plan['active_days'] ?? '' ) || empty( $plan['is_active_all_day'] ) ) {
				$left[] = __( 'Its days of the week and hours: choose them again', 'taselo-popups' );
			}
		}
		return array( 'data' => $data + self::when( $id, (array) ( $set['triggers'] ?? array() ), $left ) + self::places( (array) ( $meta['visibility']['conditions'] ?? array() ), $left ), 'left' => $left );
	}

	/** @return array<string, mixed> */
	private static function when( string $id, array $set, array &$left ): array {
		$out  = array();
		$more = false;
		foreach ( (array) ( $set['trigger'] ?? array( 'time' ) ) as $kind ) {
			$now = match ( (string) $kind ) {
				'time'        => array( 'on' => 'load', 'delay' => min( 60, (int) ( $set['on_time_delay'] ?? 0 ) * ( self::SECONDS[ $set['on_time_unit'] ?? 'seconds' ] ?? 1 ) ) ),
				'scroll'      => 'selector' === ( $set['on_scroll'] ?? '' ) && ! empty( $set['on_scroll_css_selector'] )
					? array( 'on' => 'reach', 'target' => (string) $set['on_scroll_css_selector'] )
					: array( 'on' => 'scroll', 'scroll' => max( 10, min( 100, (int) ( $set['on_scroll_page_percent'] ?? 20 ) ) ) ),
				'click'       => array( 'on' => 'click', 'target' => implode( ', ', array_filter( array( '.hustle_module_' . $id, ! empty( $set['enable_on_click_element'] ) ? (string) ( $set['on_click_element'] ?? '' ) : '' ) ) ) ),
				'exit_intent' => array( 'on' => 'leave' ),
				default       => null,
			};
			if ( $now && ! $out ) {
				$out = $now;
			} else {
				$more = true;
			}
		}
		if ( $more || ! $out ) {
			$left[] = $out ? __( 'It opened in more than one way: a notice has one', 'taselo-popups' ) : __( 'When it appears: choose it again', 'taselo-popups' );
		}
		return $out ?: array( 'on' => 'click' );
	}

	/** Its conditions: groups of rules, each for some pages, or for all but some. @return array<string, mixed> */
	private static function places( array $groups, array &$left ): array {
		$only    = array();
		$not     = array();
		$who     = '';
		$unknown = false;
		$rules   = 0;
		foreach ( $groups as $group ) {
			$hide = 'hide' === ( $group['show_or_hide_conditions'] ?? '' );
			foreach ( (array) $group as $kind => $rule ) {
				if ( ! is_array( $rule ) ) {
					continue;
				}
				if ( 'visitor_logged_in_status' === $kind && ! $hide ) {
					$who = 'logged_in' === ( $rule['show_to'] ?? '' ) ? 'in' : 'out';
					continue;
				}
				++$rules;
				$list = match ( (string) $kind ) {
					'pages', 'posts'     => array_map( static fn( int $n ): array => array( 'kind' => 'post', 'id' => $n ), self::ids( $rule[ $kind ] ?? array() ) ),
					'categories', 'tags' => array_map( static fn( int $n ): array => array( 'kind' => 'term', 'id' => $n ), self::ids( $rule[ $kind ] ?? array() ) ),
					'wp_conditions'      => array( 'is_front_page' ) === array_values( (array) ( $rule['wp_conditions'] ?? array() ) ) ? array( 'home' ) : array(),
					default              => array(),
				};
				if ( ! $list ) {
					$unknown = true;
				} elseif ( ( 'only' === ( $rule['filter_type'] ?? 'except' ) ) !== $hide ) {
					$only = array_merge( $only, $list );
				} else {
					$not = array_merge( $not, $list );
				}
			}
			if ( $rules > 1 && $only && 'any' !== ( $group['filter_type'] ?? 'all' ) ) {
				$unknown = true; // all of them together: a place is not enough
			}
		}
		return self::where( $only, $not, $unknown, $left ) + ( '' !== $who ? array( 'who' => $who ) : array() );
	}
}
