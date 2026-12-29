<?php
/**
 * Popups made with another plugin on this site become notices of ours: copies, the others are not touched.
 *
 * Where they come from is in includes/Import/. Each arrives as a draft, so a visitor never sees two at once; what a
 * notice cannot keep is said. With the other plugin off, the links in the pages that opened its popups open our copies.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class Import {

	private const MADE = 'taselo_popups_brought'; // where from => ( their id => ours )

	/** @var array<string, string> Ours => what opened theirs, for the plugins that are off. */
	private static array $links = array();

	public function __construct( private Plugin $plugin ) {}

	/** @return array<string, Import\Source> */
	private static function sources(): array {
		return array(
			'popupmaker'   => new Import\PopupMaker(),
			'popupbuilder' => new Import\PopupBuilder(),
			'hustle'       => new Import\Hustle(),
		);
	}

	public function register(): void {
		add_action(
			'rest_api_init',
			function (): void {
				register_rest_route(
					'taselo/v1',
					'/popups/import',
					array(
						'methods'             => 'POST',
						'callback'            => array( $this, 'answer' ),
						'permission_callback' => fn() => current_user_can( $this->plugin->capability() ),
					)
				);
			}
		);
		add_action(
			'init',
			function (): void {
				$made = (array) get_option( self::MADE, array() );
				if ( ! $made ) {
					return;
				}
				foreach ( self::sources() as $key => $source ) {
					$off = false;
					foreach ( empty( $made[ $key ] ) ? array() : $source->shortcodes() as $tag ) {
						if ( ! shortcode_exists( $tag ) ) {
							$off = true;
							add_shortcode( $tag, fn( $atts, $content = '' ): string => $this->link( (string) $key, (array) $atts, (string) $content ) );
						}
					}
					foreach ( $off ? (array) $made[ $key ] : array() as $theirs => $ours ) {
						if ( is_int( $theirs ) ) { // a name is only for the shortcodes
							self::$links[ $ours ] = $source->links( (string) $theirs );
						}
					}
				}
			},
			99
		);
	}

	/** The parts of a page that opened, with the other plugin, the popup a notice comes from: a selector, or nothing. */
	public static function links( string $id ): string {
		return self::$links[ $id ] ?? '';
	}

	/** A shortcode of the other plugin: its words open our copy; with no words, the copy comes on this page by itself. */
	private function link( string $key, array $atts, string $content ): string {
		$made   = (array) get_option( self::MADE, array() );
		$theirs = (string) ( $atts['id'] ?? '' );
		$theirs = 'custom' === $theirs ? (string) ( $atts['custom_id'] ?? '' ) : $theirs;
		$id     = (string) ( $made[ $key ][ $theirs ] ?? '' );
		$in     = wp_kses_post( do_shortcode( $content ) );
		$words  = '' !== trim( $in );
		if ( '' === $id || ! $this->plugin->site()->bring( $id, ! $words || 'onload' === ( $atts['event'] ?? '' ) ) || ! $words ) {
			return $in; // not copied, or not published yet: only its words
		}
		// Its classes stay: the theme or the page may give them a look.
		$class = trim( implode( ' ', array_map( 'sanitize_html_class', preg_split( '/\s+/', implode( ' ', array_map( 'strval', array_intersect_key( $atts, array_flip( array( 'class', 'classes', 'css_class' ) ) ) ) ) ) ?: array() ) ) . ( 'button' === ( $atts['tag'] ?? $atts['wrap'] ?? '' ) ? ' wp-element-button' : '' ) );
		if ( ! str_contains( $in, '<a ' ) ) {
			return '<a href="#' . esc_attr( $id ) . '"' . ( '' !== $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>' . $in . '</a>';
		}
		$tags = new \WP_HTML_Tag_Processor( $in ); // a link among its words already: it opens the notice
		while ( $tags->next_tag( 'a' ) ) {
			$tags->set_attribute( 'href', '#' . $id );
		}
		return $tags->get_updated_html();
	}

	/** With nothing asked, the popups there are; with one of them, its copy. */
	public function answer( WP_REST_Request $request ): WP_REST_Response {
		$from = (string) $request->get_param( 'from' );
		if ( '' === $from ) {
			return new WP_REST_Response( array( 'sources' => $this->lists() ) );
		}
		$source = self::sources()[ $from ] ?? null;
		$theirs = (string) $request->get_param( 'id' );
		$one    = null;
		foreach ( $source ? $source->popups() : array() as $popup ) {
			$one = $popup['id'] === $theirs && '' === ( $popup['note'] ?? '' ) ? $popup : $one;
		}
		if ( ! $one ) {
			return new WP_REST_Response( array( 'message' => __( 'It did not work. Try again.', 'taselo-popups' ) ), 404 );
		}
		$read = $source->read( $theirs );
		$done = $this->plugin->arrive( $one['name'], $read['data'], $read['left'], 200 );
		if ( '' !== $done['id'] ) {
			$made                     = (array) get_option( self::MADE, array() );
			$made[ $from ][ $theirs ] = $done['id'];
			$name                     = $source->name( $theirs );
			if ( '' !== $name && ! is_numeric( $name ) ) {
				$made[ $from ][ $name ] = $done['id'];
			}
			update_option( self::MADE, $made );
		}
		return new WP_REST_Response( $done );
	}

	/** @return array<int, array{key: string, label: string, popups: array<int, array<string, mixed>>}> Only the plugins that have some. */
	public function lists(): array {
		$made = (array) get_option( self::MADE, array() );
		$ours = $this->plugin->store()->collections();
		$out  = array();
		foreach ( self::sources() as $key => $source ) {
			$list = array();
			foreach ( $source->popups() as $popup ) {
				$list[] = $popup + array( 'note' => '', 'done' => isset( $ours[ $made[ $key ][ $popup['id'] ] ?? '' ] ) );
			}
			if ( $list ) {
				$out[] = array( 'key' => $key, 'label' => $source->label(), 'popups' => $list );
			}
		}
		return $out;
	}
}
