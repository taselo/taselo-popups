<?php
/**
 * Notices from one site to another: a file with the notices chosen, made and read by the browser of who does it.
 *
 * On the other site each notice arrives by itself, as a draft: its picture is copied in the media library, and the
 * pages where it shows are looked up by their address. The numbers and the sign-ups stay where they are.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

use WP_REST_Request;
use WP_REST_Response;

defined( 'ABSPATH' ) || exit;

final class Transfer {

	public const FORMAT = 'taselo-popups';

	public const VERSION = 1;

	/** Where a picture brought here came from: its address there. */
	private const FROM = '_taselo_from';

	public function __construct( private Plugin $plugin ) {}

	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
	}

	public function routes(): void {
		foreach ( array( 'export', 'transfer' ) as $name ) {
			register_rest_route(
				'taselo/v1',
				'/popups/' . $name,
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, $name ),
					'permission_callback' => fn() => current_user_can( $this->plugin->capability() ),
				)
			);
		}
	}

	/** The file: the notices as the panel has them, with the changes not published yet. What belongs to this site only (an add-on says so) stays here. */
	public function export( WP_REST_Request $request ): WP_REST_Response {
		$store = $this->plugin->store();
		$names = $store->collections();
		$out   = array();
		foreach ( array_unique( array_map( 'sanitize_key', array_filter( (array) $request->get_param( 'ids' ), 'is_string' ) ) ) as $id ) {
			if ( ! isset( $names[ $id ] ) || ! current_user_can( 'edit_post', $store->entry( $id ) ) ) {
				continue;
			}
			$data   = $this->plugin->clean( $store->draft( $id ) );
			$places = array();
			foreach ( (array) ( $data['places'] ?? array() ) as $place ) {
				$places[] = self::place_out( (array) $place );
			}
			$points = array();
			foreach ( self::points() as $key ) {
				$points[ $key ] = empty( $data[ $key ] ) ? null : self::place_out( array( 'id' => (int) $data[ $key ], 'kind' => in_array( $key, self::terms(), true ) ? 'term' : 'post' ) );
			}
			$stays = array_flip( array_merge( array( 'places' ), self::points(), (array) apply_filters( 'taselo_popups_stays', array() ) ) );
			$out[] = array( 'name' => $names[ $id ], 'data' => array_diff_key( $data, $stays ), 'places' => array_values( array_filter( $places ) ) ) + array_filter( array( 'points' => array_filter( $points ) ) );
		}
		if ( ! $out ) {
			return new WP_REST_Response( array( 'message' => __( 'Choose the notices to export.', 'taselo-popups' ) ), 400 );
		}
		return new WP_REST_Response(
			array(
				'format'  => self::FORMAT,
				'version' => self::VERSION,
				'plugin'  => (string) $this->plugin->get( 'version' ),
				'site'    => home_url( '/' ),
				'made'    => gmdate( 'c' ),
				'notices' => $out,
			)
		);
	}

	/** The options of an add-on that hold the number of a post, such as a product: another site has another number. @return string[] */
	private static function points(): array {
		return array_merge( array_filter( (array) apply_filters( 'taselo_popups_points', array() ), 'is_string' ), self::terms() );
	}

	/** And those that hold the number of a category. @return string[] */
	private static function terms(): array {
		return array_filter( (array) apply_filters( 'taselo_popups_term_points', array() ), 'is_string' );
	}

	/** A page or a category by what it has in common with its twin on another site: its kind and its address. */
	private static function place_out( array $place ): ?array {
		$id = (int) ( $place['id'] ?? 0 );
		if ( 'term' === ( $place['kind'] ?? '' ) ) {
			$term = get_term( $id );
			return $term instanceof \WP_Term ? array( 'kind' => 'term', 'type' => $term->taxonomy, 'path' => $term->slug, 'title' => $term->name ) : null;
		}
		$post = get_post( $id );
		return $post ? array( 'kind' => 'post', 'type' => $post->post_type, 'path' => (string) get_page_uri( $post ), 'title' => $post->post_title ) : null;
	}

	/** @return array{kind: string, id: int}|null */
	private static function place_in( array $place ): ?array {
		$type = sanitize_key( (string) ( $place['type'] ?? '' ) );
		$path = (string) ( $place['path'] ?? '' );
		if ( '' === $path ) {
			return null;
		}
		if ( 'term' === ( $place['kind'] ?? '' ) ) {
			$term = taxonomy_exists( $type ) ? get_term_by( 'slug', sanitize_title( $path ), $type ) : false;
			return $term instanceof \WP_Term ? array( 'kind' => 'term', 'id' => $term->term_id ) : null;
		}
		$post = post_type_exists( $type ) && is_post_type_viewable( $type ) ? get_page_by_path( $path, OBJECT, $type ) : null;
		return $post ? array( 'kind' => 'post', 'id' => $post->ID ) : null;
	}

	/** One notice of the file, made here as a draft. */
	public function transfer( WP_REST_Request $request ): WP_REST_Response {
		$one = $request->get_param( 'notice' );
		if ( ! is_array( $one ) || ! is_array( $one['data'] ?? null ) ) {
			return new WP_REST_Response( array( 'message' => __( 'This is not a file of Taselo Popups. Export it again from the other site.', 'taselo-popups' ) ), 400 );
		}
		$data = $one['data'];
		$left = array();
		$asks = array_slice( array_filter( (array) ( $one['places'] ?? array() ), 'is_array' ), 0, 100 );
		foreach ( $asks as $place ) {
			$here = self::place_in( $place );
			if ( $here ) {
				$data['places'][] = $here;
			} else {
				/* translators: %s: the title of a page or a category. */
				$left[] = sprintf( __( 'Page not found here: %s', 'taselo-popups' ), sanitize_text_field( (string) ( $place['title'] ?? '' ) ) );
			}
		}
		// Links to the other site go to this one; a form, or a part of a page, may not be here.
		$from = untrailingslashit( esc_url_raw( (string) $request->get_param( 'site' ) ) );
		$here = untrailingslashit( home_url() );
		if ( '' !== $from && $from !== $here ) {
			foreach ( $data as $key => $value ) {
				if ( is_string( $value ) && preg_match( '~^(link|text|button_link)~', (string) $key ) ) {
					$data[ $key ] = (string) preg_replace( '~' . preg_quote( $from, '~' ) . '(?=[/?#"\'\s]|$)~i', $here, $value );
				}
			}
			if ( '' !== trim( (string) ( $data['form'] ?? '' ) ) ) {
				$left[] = __( 'Its form is of the other site: choose one of this site.', 'taselo-popups' );
			}
			if ( '' !== trim( (string) ( $data['target'] ?? '' ) ) || '' !== trim( (string) ( $data['hint_at'] ?? '' ) ) ) {
				$left[] = __( 'The part of the page it uses may not be here: choose it again.', 'taselo-popups' );
			}
		}
		$data = array_diff_key( $data, array_flip( self::points() ) );
		foreach ( self::points() as $key ) {
			$point = $one['points'][ $key ] ?? null;
			$here  = is_array( $point ) ? self::place_in( $point ) : null;
			if ( $here ) {
				$data[ $key ] = (string) $here['id'];
			} elseif ( is_array( $point ) ) {
				$left[] = sprintf(
					/* translators: %s: the name of a product. */
					in_array( $key, self::terms(), true ) ? /* translators: %s: the name of a category. */ __( 'Category not found here: %s', 'taselo-popups' ) : __( 'Product not found here: %s', 'taselo-popups' ),
					sanitize_text_field( (string) ( $point['title'] ?? '' ) )
				);
			}
		}
		return new WP_REST_Response( $this->plugin->arrive( (string) ( $one['name'] ?? '' ), $data, $left ) );
	}

	/**
	 * A picture in the media library of this site from its address; one of this site stays as it is, and one that came
	 * from there before is used again. The same address when it cannot be copied.
	 *
	 * @param string $why What went wrong, in words; empty when it is here.
	 */
	public static function picture( string $url, string $alt, ?string &$why = null ): string {
		$why  = '';
		$base = set_url_scheme( (string) wp_get_upload_dir()['baseurl'], 'https' );
		if ( '' === $url || str_starts_with( set_url_scheme( $url, 'https' ), $base ) ) {
			return $url;
		}
		$here = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::FROM, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- once per picture, while importing.
				'meta_value'     => $url, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		if ( $here ) {
			return (string) wp_get_attachment_url( (int) $here[0] );
		}
		if ( ! current_user_can( 'upload_files' ) ) {
			$why = __( 'You cannot add files to this site.', 'taselo-popups' );
			return $url;
		}
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		$temp = download_url( $url, 30 );
		if ( is_wp_error( $temp ) ) {
			$why = $temp->get_error_message();
			return $url;
		}
		$id = media_handle_sideload( array( 'name' => wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ), 'tmp_name' => $temp ), 0 );
		if ( is_wp_error( $id ) ) {
			if ( is_file( $temp ) ) {
				wp_delete_file( $temp );
			}
			$why = $id->get_error_message();
			return $url;
		}
		update_post_meta( $id, self::FROM, $url );
		if ( '' !== $alt ) {
			update_post_meta( $id, '_wp_attachment_image_alt', wp_slash( $alt ) );
		}
		return (string) wp_get_attachment_url( $id );
	}
}
