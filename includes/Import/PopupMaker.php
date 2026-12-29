<?php
/**
 * The popups of Popup Maker: entries of the type "popup", their settings in one field, their colours in a theme.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups\Import;

defined( 'ABSPATH' ) || exit;

final class PopupMaker extends Source {

	public function label(): string {
		return 'Popup Maker';
	}

	public function shortcodes(): array {
		return array( 'popup_trigger' );
	}

	public function links( string $id ): string {
		return '.popmake-' . (int) $id;
	}

	public function popups(): array {
		return array_map(
			static fn( \WP_Post $p ): array => array(
				'id'   => (string) $p->ID,
				'name' => '' !== $p->post_title ? $p->post_title : '#' . $p->ID,
				'on'   => 'publish' === $p->post_status && '0' !== (string) get_post_meta( $p->ID, 'enabled', true ),
			),
			array_filter( self::entries( 'popup' ), static fn( \WP_Post $p ): bool => metadata_exists( 'post', $p->ID, 'popup_settings' ) ) // another plugin may use the same type
		);
	}

	public function read( string $id ): array {
		$post  = get_post( (int) $id );
		$set   = (array) get_post_meta( (int) $id, 'popup_settings', true );
		$left  = array();
		$data  = self::parts( (string) $post->post_content );
		$title = self::plain( (string) get_post_meta( (int) $id, 'popup_title', true ) );
		if ( '' !== $title ) {
			if ( isset( $data['title'] ) ) { // both: its own title above, the heading first among the words
				$data['text'] = trim( '<strong>' . esc_html( $data['title'] ) . "</strong>\n\n" . ( $data['text'] ?? '' ) );
			}
			$data['title'] = $title;
		}
		if ( preg_match( '~\[pum_(?:sub_form|subscribe)([^\]]*)\]~', (string) $post->post_content, $m ) ) {
			$form                  = (array) shortcode_parse_atts( $m[1] );
			$data['signup']        = true;
			$data['signup_name']   = 'disabled' !== ( $form['name_field_type'] ?? 'fullname' );
			$data['signup_button'] = self::plain( (string) ( $form['label_submit'] ?? $form['button_text'] ?? '' ) );
			$left[]                = __( 'Its sign-up form is now the one of the notice: the addresses go in Sign-ups', 'taselo-popups' );
		}
		if ( str_contains( (string) $post->post_content, '[pum_cta' ) || str_contains( (string) $post->post_content, 'wp:popup-maker/cta' ) ) {
			$left[] = __( 'Its button: write it again', 'taselo-popups' );
		}

		// The shape, from its place on the screen and its size.
		$theme  = (array) get_post_meta( absint( $set['theme_id'] ?? 0 ), 'popup_theme_settings', true );
		$place  = (string) ( $set['location'] ?? 'center top' );
		$clear  = ! empty( $set['overlay_disabled'] );
		$wide   = 'xlarge' === ( $set['size'] ?? '' ) || 'floating-bar' === ( $set['theme_slug'] ?? '' ) || ( 'custom' === ( $set['size'] ?? '' ) && str_contains( (string) ( $set['custom_width'] ?? '' ), '%' ) && (int) $set['custom_width'] >= 90 );
		$layout = 'popup';
		if ( $clear && $wide && 'center' !== $place ) {
			$layout = str_contains( $place, 'bottom' ) ? 'bottom' : 'top';
		} elseif ( $clear && preg_match( '~^(left|right)~', $place, $m ) ) {
			$layout       = 'corner';
			$data['side'] = 'left' === $m[1] ? 'start' : 'end';
			$data['edge'] = str_contains( $place, 'top' ) ? 'top' : 'bottom';
		}
		$data        += self::layout( $layout, empty( $set['disable_on_tablet'] ), empty( $set['disable_on_mobile'] ) );
		$data['veil'] = ! $clear;

		// Its colours.
		$bg = (int) ( $theme['container_background_opacity'] ?? 100 ) >= 20 ? self::colour( $theme['container_background_color'] ?? '' ) : '';
		$data['bg'] = '#ffffff'; // with no theme, or a clear one
		if ( '' !== $bg ) {
			$data['bg']     = $bg;
			$data['ink']    = self::colour( $theme['content_font_color'] ?? '' );
			$close          = (int) ( $theme['close_background_opacity'] ?? 100 ) >= 20 ? self::colour( $theme['close_background_color'] ?? '' ) : '';
			$data['accent'] = '' !== $close && $close !== $bg ? $close : ( $data['ink'] ?: '#0a0a0a' );
			$data['radius'] = min( 32, absint( $theme['container_border_radius'] ?? 0 ) );
		}
		$data = self::readable( $data );

		return array( 'data' => $data + self::when( $id, $set, $left ) + self::places( (array) ( $set['conditions'] ?? array() ), $left ), 'left' => $left );
	}

	/** When it opens, and when it comes back. @return array<string, mixed> */
	private static function when( string $id, array $set, array &$left ): array {
		$out   = array( 'on' => 'click', 'target' => '.popmake-' . $id ); // with no trigger, only the links with its class open it
		$found = false;
		$more  = 0;
		foreach ( (array) ( $set['triggers'] ?? array() ) as $trigger ) {
			$kind = (string) ( $trigger['type'] ?? '' );
			$own  = (array) ( $trigger['settings'] ?? array() );
			$now  = match ( $kind ) {
				'auto_open'   => array( 'on' => 'load', 'delay' => min( 60, (int) round( (int) ( $own['delay'] ?? 500 ) / 1000 ) ) ),
				'click_open'  => array( 'on' => 'click', 'target' => implode( ', ', array_filter( array( '.popmake-' . $id, trim( (string) ( $own['extra_selectors'] ?? '' ) ) ) ) ) ),
				'exit_intent' => array( 'on' => 'leave' ),
				'scroll'      => array( 'on' => 'scroll', 'scroll' => max( 10, min( 100, (int) ( $own['trigger_value'] ?? $own['distance'] ?? 50 ) ?: 50 ) ) ),
				default       => null,
			};
			if ( ! $now ) {
				++$more;
			} elseif ( ! $found ) {
				$out   = $now;
				$found = true;
			} elseif ( 'click_open' !== $kind ) {
				++$more;
			}
		}
		if ( $more ) {
			$left[] = $found ? __( 'It opened in more than one way: a notice has one', 'taselo-popups' ) : __( 'When it appears: choose it again', 'taselo-popups' );
		}
		$out['again'] = 'page';
		foreach ( (array) ( $set['cookies'] ?? array() ) as $cookie ) {
			$own          = (array) ( $cookie['settings'] ?? array() );
			$until        = strtotime( '+' . ltrim( (string) ( $own['time'] ?? '1 month' ), '+ ' ) );
			$out['again'] = ! empty( $own['session'] ) ? 'day' : self::again( $until ? $until - time() : MONTH_IN_SECONDS, $left );
			break;
		}
		return $out;
	}

	/** Its conditions: groups that must all be true, each with choices of which one is enough. @return array<string, mixed> */
	private static function places( array $groups, array &$left ): array {
		$only    = array();
		$not     = array();
		$unknown = false;
		$groups  = array_values( array_filter( $groups, static fn( $g ): bool => is_array( $g ) && array() !== $g ) );
		foreach ( $groups as $group ) {
			foreach ( $group as $one ) {
				$target = (string) ( $one['target'] ?? '' );
				$off    = ! empty( $one['not_operand'] );
				$places = self::place( $target, $one['selected'] ?? $one['settings']['selected'] ?? array() );
				if ( null === $places || ( $off && count( $group ) > 1 ) ) {
					$unknown = true;
				} elseif ( $off ) {
					$not = array_merge( $not, $places );
				} else {
					$only = array_merge( $only, $places );
				}
			}
		}
		$unknown = $unknown || ( $only && count( $groups ) > 1 ); // two groups together: a place is not enough
		return self::where( $only, $not, $unknown, $left );
	}

	/** @return array<int, array{kind: string, id: int}|string>|null Null: a condition that a notice does not have. */
	private static function place( string $target, mixed $selected ): ?array {
		if ( 'is_front_page' === $target ) {
			return array( 'home' );
		}
		if ( 'is_home' === $target ) {
			$blog = (int) get_option( 'page_for_posts' );
			return $blog ? array( array( 'kind' => 'post', 'id' => $blog ) ) : ( 'posts' === get_option( 'show_on_front' ) ? array( 'home' ) : null );
		}
		$kind = preg_match( '~^tax_.+_(?:selected|ID)$|^.+_w_.+$~', $target ) ? 'term' : ( preg_match( '~_(?:selected|ID)$~', $target ) ? 'post' : '' );
		$ids  = '' !== $kind ? self::ids( $selected ) : array();
		return $ids ? array_map( static fn( int $id ): array => array( 'kind' => $kind, 'id' => $id ), $ids ) : null;
	}
}
