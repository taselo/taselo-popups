<?php
/**
 * The popups of Popup Builder (Sygnoos): entries of the type "popupbuilder", with their options, events and targets.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups\Import;

defined( 'ABSPATH' ) || exit;

final class PopupBuilder extends Source {

	public function label(): string {
		return 'Popup Builder';
	}

	public function shortcodes(): array {
		return array( 'sg_popup' );
	}

	public function links( string $id ): string {
		return '.sg-popup-id-' . (int) $id . ', [href="#sg-popup-id-' . (int) $id . '"]';
	}

	public function popups(): array {
		return array_map(
			static function ( \WP_Post $p ): array {
				$set = (array) get_post_meta( $p->ID, 'sg_popup_options', true );
				return array(
					'id'   => (string) $p->ID,
					'name' => '' !== $p->post_title ? $p->post_title : '#' . $p->ID,
					'on'   => 'publish' === $p->post_status && '' !== (string) ( $set['sgpb-is-active'] ?? '' ),
					'note' => 'fblike' === ( $set['sgpb-type'] ?? '' ) ? __( 'A Facebook button: a notice has none', 'taselo-popups' ) : '',
				);
			},
			self::entries( 'popupbuilder' )
		);
	}

	public function read( string $id ): array {
		$post = get_post( (int) $id );
		$set  = (array) get_post_meta( (int) $id, 'sg_popup_options', true );
		$type = (string) ( $set['sgpb-type'] ?? 'html' );
		$left = array();
		$data = self::parts( (string) $post->post_content );
		if ( 'image' === $type ) {
			$data['picture']       = (string) ( $set['sgpb-image-url'] ?? '' );
			$data['picture_place'] = 'over';
		} elseif ( 'subscription' === $type ) {
			$data['signup']        = true;
			$data['signup_name']   = ! empty( $set['sgpb-subs-first-name-status'] );
			$data['signup_button'] = self::plain( (string) ( $set['sgpb-subs-btn-title'] ?? '' ) );
			$data['signup_thanks'] = self::plain( (string) ( $set['sgpb-subs-success-message'] ?? '' ) );
			$left[]                = __( 'Its sign-up form is now the one of the notice: the addresses go in Sign-ups', 'taselo-popups' );
		} elseif ( 'html' !== $type ) {
			$left[] = __( 'Only its words and its picture are copied', 'taselo-popups' );
		}

		if ( 'image' !== $type && ! empty( $set['sgpb-background-image'] ) ) {
			$data = self::behind( $data, (string) $set['sgpb-background-image'], $left );
		}

		// Its nine places on the screen: 1 to 3 at the top, 4 to 6 in the middle, 7 to 9 at the foot. Its free version
		// always darkens the page: whoever chose a side still meant that side.
		$place  = ! empty( $set['sgpb-popup-fixed'] ) ? (int) ( $set['sgpb-popup-fixed-position'] ?? 5 ) : 5;
		$clear  = array_key_exists( 'sgpb-enable-popup-overlay', $set ) && ! $set['sgpb-enable-popup-overlay'];
		$layout = 'popup';
		if ( $place >= 1 && $place <= 9 && 2 !== $place % 3 ) {
			$layout       = 'corner';
			$data['side'] = 1 === $place % 3 ? 'start' : 'end';
			$data['edge'] = $place < 4 ? 'top' : 'bottom';
		} elseif ( $clear && ( 2 === $place || 8 === $place ) ) {
			$layout = 2 === $place ? 'top' : 'bottom';
		}
		$data        += self::layout( $layout );
		$data['veil'] = ! $clear;
		$data['bg']   = self::colour( $set['sgpb-background-color'] ?? '' ) ?: '#ffffff';
		$button = 'subscription' === $type ? self::colour( $set['sgpb-subs-btn-bg-color'] ?? '' ) : '';
		if ( '' !== $button ) {
			$data['accent'] = $button;
		}

		$data['again'] = ! empty( $set['sgpb-show-popup-same-user'] ) ? self::again( max( 1, (int) ( $set['sgpb-show-popup-same-user-expiry'] ?? 1 ) ) * DAY_IN_SECONDS, $left ) : 'page';
		$rules         = (array) get_post_meta( (int) $id, 'sg_popup_target', true );
		foreach ( self::rows( $rules['sgpb-conditions'] ?? array() ) as $row ) {
			if ( ! empty( $row['value'] ) && 'select_role' !== $row['param'] ) {
				$left[] = __( 'For whom: choose it again', 'taselo-popups' );
				break;
			}
		}
		$data = self::readable( $data );
		return array( 'data' => $data + self::when( $id, $left ) + self::places( self::rows( $rules['sgpb-target'] ?? array() ), $left ), 'left' => $left );
	}

	/** The rows of its rules, out of their groups. @return array<int, array<string, mixed>> */
	private static function rows( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}
		return isset( $value['param'] ) ? array( $value ) : array_merge( array(), ...array_map( array( self::class, 'rows' ), array_values( $value ) ) );
	}

	/** @return array<string, mixed> */
	private static function when( string $id, array &$left ): array {
		$out  = array();
		$more = false;
		foreach ( self::rows( get_post_meta( (int) $id, 'sg_popup_events', true ) ) as $event ) {
			$kind  = (string) $event['param'];
			$value = is_scalar( $event['value'] ?? '' ) ? (string) ( $event['value'] ?? '' ) : '';
			// The class chosen for it: the value of the event, or among its hidden options in the older versions.
			$own   = str_ends_with( (string) ( $event['operator'] ?? '' ), 'ActionCustomClass' ) ? $value : '';
			$own   = ltrim( trim( '' !== $own ? $own : (string) ( $event['hiddenOption']['clickActionCustomClass'] ?? '' ) ), '.' );
			$own   = '' !== $own ? ', .' . $own : '';
			$now   = match ( true ) {
				'load' === $kind                        => array( 'on' => 'load', 'delay' => min( 60, (int) $value ) ),
				(bool) preg_match( '~click|css~i', $kind ) => array( 'on' => 'click', 'target' => '.sg-popup-id-' . $id . ', [href="#sg-popup-id-' . $id . '"]' . $own ),
				(bool) preg_match( '~hover~i', $kind )  => array( 'on' => 'click', 'target' => '.sg-popup-hover-' . $id . $own ),
				(bool) preg_match( '~scroll~i', $kind ) => array( 'on' => 'scroll', 'scroll' => max( 10, min( 100, (int) $value ?: 50 ) ) ),
				(bool) preg_match( '~inactiv~i', $kind ) => array( 'on' => 'idle', 'idle' => max( 5, min( 120, (int) $value ?: 30 ) ) ),
				(bool) preg_match( '~exit~i', $kind )   => array( 'on' => 'leave' ),
				default                                 => null,
			};
			if ( $now && ! $out ) {
				$out = $now;
				if ( preg_match( '~hover~i', $kind ) ) {
					$left[] = __( 'It opened when the mouse passed over a link: now it opens with a click', 'taselo-popups' );
				}
			} else {
				$more = true;
			}
		}
		if ( $more ) {
			$left[] = $out ? __( 'It opened in more than one way: a notice has one', 'taselo-popups' ) : __( 'When it appears: choose it again', 'taselo-popups' );
		}
		return $out ?: array( 'on' => 'click', 'target' => '.sg-popup-id-' . $id );
	}

	/** @return array<string, mixed> */
	private static function places( array $rows, array &$left ): array {
		$only    = array();
		$not     = array();
		$unknown = ! $rows;
		$all     = false;
		foreach ( $rows as $row ) {
			$kind = (string) $row['param'];
			$list = null;
			if ( 'everywhere' === $kind ) {
				$all = true;
				continue;
			}
			if ( 'post_selected' === $kind || 'page_selected' === $kind ) {
				$list = array_map( static fn( int $n ): array => array( 'kind' => 'post', 'id' => $n ), self::ids( $row['value'] ?? array() ) );
			} elseif ( 'post_category' === $kind || 'post_tags_ids' === $kind ) {
				$list = array_map( static fn( int $n ): array => array( 'kind' => 'term', 'id' => $n ), self::ids( $row['value'] ?? array() ) );
			} elseif ( 'page_type' === $kind && array( 'is_home_page' ) === array_values( (array) ( $row['value'] ?? array() ) ) ) {
				$list = array( 'home' );
			}
			if ( ! $list ) {
				$unknown = true;
			} elseif ( '!=' === ( $row['operator'] ?? '==' ) ) {
				$not = array_merge( $not, $list );
			} else {
				$only = array_merge( $only, $list );
			}
		}
		return self::where( $all ? array() : $only, $not, $unknown, $left );
	}
}
