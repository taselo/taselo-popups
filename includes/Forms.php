<?php
/**
 * The forms already on the site, made with form plugins: a notice shows one by its shortcode, and the panel offers them
 * by name. Each plugin is asked with its own functions; one that is off, or answers nothing, is not in the list.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

defined( 'ABSPATH' ) || exit;

final class Forms {

	/** The most forms listed for one plugin. */
	private const MOST = 200;

	/**
	 * @return array<int, array{name: string, forms: array<int, array{code: string, name: string, ids: string[]}>}>
	 */
	public static function all(): array {
		$out = array();
		foreach ( self::plugins() as $name => $list ) {
			$forms = array();
			try {
				foreach ( $list() as [ $id, $title, $code ] ) {
					$title   = trim( html_entity_decode( wp_strip_all_tags( (string) $title ), ENT_QUOTES, 'UTF-8' ) );
					$forms[] = array(
						'code' => (string) $code,
						'name' => '' !== $title ? mb_substr( $title, 0, 100 ) : '#' . $id,
						'ids'  => array( (string) $id ),
					);
				}
			} catch ( \Throwable $e ) { // another plugin changed or broken: the panel opens all the same, and a shortcode can be written
				continue;
			}
			if ( $forms ) {
				$out[] = array( 'name' => $name, 'forms' => $forms );
			}
		}
		/** The forms offered in Message: an add-on or a form plugin adds its own. */
		return array_values( (array) apply_filters( 'taselo_popups_forms', $out ) );
	}

	/** @return array<string, callable(): iterable<array{0: int|string, 1: string, 2: string}>> The plugins that are on: name => its forms, as [ id, title, shortcode ]. */
	private static function plugins(): array {
		$posts = static fn( string $type, string $tag ): callable => static fn(): array => array_map(
			static fn( \WP_Post $p ): array => array( $p->ID, $p->post_title, '[' . $tag . ' id="' . $p->ID . '"]' ),
			get_posts( array( 'post_type' => $type, 'post_status' => 'publish', 'numberposts' => self::MOST, 'orderby' => 'title', 'order' => 'ASC' ) )
		);
		$code = static fn( string $tag, int $id, string $more = '' ): string => '[' . $tag . ' id="' . $id . '"' . $more . ']';
		return array_filter(
			array(
				'Contact Form 7' => ! class_exists( '\WPCF7_ContactForm' ) ? null : static fn(): array => array_map(
					static fn( $f ): array => array( $f->id(), $f->title(), $f->shortcode() ),
					\WPCF7_ContactForm::find( array( 'posts_per_page' => self::MOST, 'orderby' => 'title' ) )
				),
				'WPForms'        => shortcode_exists( 'wpforms' ) ? $posts( 'wpforms', 'wpforms' ) : null,
				'Fluent Forms'   => ! function_exists( 'fluentFormApi' ) ? null : static fn(): array => array_map(
					static fn( $f ): array => array( (int) $f->id, (string) $f->title, $code( 'fluentform', (int) $f->id ) ),
					array_values( array_filter( self::rows( fluentFormApi( 'forms' )->forms( array( 'status' => 'published', 'per_page' => self::MOST, 'sort_column' => 'title', 'sort_by' => 'ASC' ) ) ), 'is_object' ) )
				),
				'Ninja Forms'    => ! function_exists( 'Ninja_Forms' ) ? null : static fn(): array => array_map(
					static fn( $f ): array => array( (int) $f->get_id(), (string) $f->get_setting( 'title' ), $code( 'ninja_form', (int) $f->get_id() ) ),
					array_slice( (array) Ninja_Forms()->form()->get_forms(), 0, self::MOST )
				),
				'Forminator'     => ! class_exists( '\Forminator_API' ) ? null : static fn(): array => array_map(
					static fn( $f ): array => array( (int) $f->id, (string) ( $f->settings['formName'] ?? $f->name ?? '' ), $code( 'forminator_form', (int) $f->id ) ),
					array_values( (array) \Forminator_API::get_forms( null, 1, self::MOST, 'publish' ) )
				),
				'Formidable'     => ! class_exists( '\FrmForm' ) ? null : static fn(): array => array_map(
					static fn( $f ): array => array( (int) $f->id, (string) $f->name, $code( 'formidable', (int) $f->id ) ),
					array_values( array_filter( (array) \FrmForm::get_published_forms( array(), self::MOST ), 'is_object' ) )
				),
				'Gravity Forms'  => ! class_exists( '\GFAPI' ) ? null : static fn(): array => array_map(
					static fn( array $f ): array => array( (int) $f['id'], (string) $f['title'], $code( 'gravityform', (int) $f['id'], ' title="false" description="false" ajax="true"' ) ), // ajax: the page is not loaded again, so the thanks show in the notice
					array_slice( array_map( static fn( $f ): array => array( 'id' => $f['id'], 'title' => $f['title'] ), (array) \GFAPI::get_forms() ), 0, self::MOST )
				),
				'Everest Forms'  => shortcode_exists( 'everest_form' ) ? $posts( 'everest_form', 'everest_form' ) : null,
				'SureForms'      => shortcode_exists( 'sureforms' ) ? $posts( 'sureforms_form', 'sureforms' ) : null,
				'MC4WP'          => ! function_exists( 'mc4wp_get_forms' ) ? null : static fn(): array => array_map(
					static fn( $f ): array => array( (int) $f->ID, (string) $f->name, $code( 'mc4wp_form', (int) $f->ID ) ),
					(array) mc4wp_get_forms( array( 'posts_per_page' => self::MOST ) )
				),
			)
		);
	}

	/** The rows of a list that comes in pages. */
	private static function rows( mixed $list ): array {
		$rows = is_array( $list ) ? $list['data'] ?? array() : array();
		return is_array( $rows ) ? $rows : ( is_object( $rows ) && method_exists( $rows, 'all' ) ? $rows->all() : array() );
	}
}
