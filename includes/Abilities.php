<?php
/**
 * What an AI assistant may do with the notices, written in the register of abilities of WordPress (Abilities API,
 * WordPress 6.9 and later). One connector for the whole site (such as the MCP Adapter plugin) shows them to Claude,
 * ChatGPT or Cursor, together with those of the other plugins.
 *
 * The rules of the panel hold here too: the assistant can do only what the person it works for can do, every change
 * goes in the draft (the site changes with Publish), nothing is deleted for good. The email addresses of Sign-ups are
 * never given.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

final class Abilities {

	private const NS = 'taselo-popups/';

	private Editor $editor;

	public function __construct( private Plugin $plugin ) {
		$this->editor = new Editor( $plugin );
	}

	public function register(): void {
		if ( ! function_exists( 'wp_register_ability' ) ) {
			return; // WordPress before 6.9
		}
		add_action( 'wp_abilities_api_categories_init', array( $this, 'category' ) );
		add_action( 'wp_abilities_api_init', array( $this, 'abilities' ) );
	}

	public function category(): void {
		if ( ! function_exists( 'wp_register_ability_category' ) ) {
			return;
		}
		wp_register_ability_category(
			'taselo-popups',
			array(
				'label'       => __( 'Taselo Popups', 'taselo-popups' ),
				'description' => __( 'Popups, bars and notices: write them, choose how they look and when they appear, publish them.', 'taselo-popups' ),
			)
		);
	}

	public function abilities(): void {
		$id    = array( 'type' => 'string', 'description' => __( 'The id of the notice, as List notices gives it.', 'taselo-popups' ) );
		$set   = array( 'type' => 'object', 'description' => __( 'Options by their key, as Layouts and options names them.', 'taselo-popups' ), 'additionalProperties' => true );
		$text  = array( 'type' => 'string' );
		$only  = static fn( array $props, array $required = array() ): array => array_filter( array( 'type' => 'object', 'properties' => $props, 'required' => $required, 'additionalProperties' => false ), static fn( $v ): bool => array() !== $v ) + ( $required ? array() : array( 'default' => array() ) ); // nothing asked: it can be called with no input
		$read  = array( 'readonly' => true, 'destructive' => false, 'idempotent' => true );
		$write = array( 'readonly' => false, 'destructive' => false, 'idempotent' => false );
		$same  = array( 'readonly' => false, 'destructive' => false, 'idempotent' => true );
		$undo  = array( 'readonly' => false, 'destructive' => true, 'idempotent' => true );

		$list = array(
			'list-notices'     => array( __( 'List notices', 'taselo-popups' ), __( 'All the notices: id, name, heading, layouts, whether they are on the site, and how many people saw, clicked and closed them.', 'taselo-popups' ), $only( array() ), 'list_notices', $read ),
			'get-notice'       => array( __( 'Open a notice', 'taselo-popups' ), __( 'One notice as it is in its draft: its words, layout, rules, and the options changed from the defaults.', 'taselo-popups' ), $only( array( 'id' => $id ), array( 'id' ) ), 'get_notice', $read ),
			'list-options'     => array( __( 'Layouts and options', 'taselo-popups' ), __( 'The layouts, and every option of a notice: type, choices, limits, default, and when it counts.', 'taselo-popups' ), $only( array() ), 'list_options', $read ),
			'list-styles'      => array( __( 'List My styles', 'taselo-popups' ), __( 'The looks saved with a name in My styles, to give to a notice with Use a style.', 'taselo-popups' ), $only( array() ), 'list_styles', $read ),
			'create-notice'    => array( __( 'Create a notice', 'taselo-popups' ), __( 'A new notice, as a draft: its name, and its words, layout and rules in options.', 'taselo-popups' ), $only( array( 'name' => $text, 'options' => $set ), array( 'name' ) ), 'create', $write ),
			'set-options'      => array( __( 'Change a notice', 'taselo-popups' ), __( 'Words, layout, look and rules of a notice, by their key. Only what is given changes; values out of their limits are brought back in.', 'taselo-popups' ), $only( array( 'id' => $id, 'options' => $set ), array( 'id', 'options' ) ), 'set_options', $same ),
			'use-style'        => array( __( 'Use a style', 'taselo-popups' ), __( 'A look saved in My styles, given to a notice.', 'taselo-popups' ), $only( array( 'id' => $id, 'style' => array( 'type' => 'string', 'description' => __( 'Its name or id.', 'taselo-popups' ) ) ), array( 'id', 'style' ) ), 'use_style', $same ),
			'publish'          => array( __( 'Publish', 'taselo-popups' ), __( 'The draft of a notice goes on the site. Only when the person asks for it.', 'taselo-popups' ), $only( array( 'id' => $id ), array( 'id' ) ), 'publish', $same ),
			'discard-draft'    => array( __( 'Discard the draft', 'taselo-popups' ), __( 'The changes not published yet go away; the notice is again as the site shows it.', 'taselo-popups' ), $only( array( 'id' => $id ), array( 'id' ) ), 'discard', $undo ),
			'rename-notice'    => array( __( 'Rename a notice', 'taselo-popups' ), __( 'A new name for a notice. Visitors do not see it.', 'taselo-popups' ), $only( array( 'id' => $id, 'name' => $text ), array( 'id', 'name' ) ), 'rename', $same ),
			'duplicate-notice' => array( __( 'Duplicate a notice', 'taselo-popups' ), __( 'A copy of a notice, as a draft.', 'taselo-popups' ), $only( array( 'id' => $id ), array( 'id' ) ), 'duplicate', $write ),
			'trash-notice'     => array( __( 'Move a notice to the trash', 'taselo-popups' ), __( 'It leaves the site. It can be brought back from the trash in the panel.', 'taselo-popups' ), $only( array( 'id' => $id ), array( 'id' ) ), 'trash', $undo ),
		);
		$allowed = fn(): bool => current_user_can( $this->plugin->capability() );
		foreach ( $list as $name => [ $label, $about, $input, $method, $marks ] ) {
			wp_register_ability(
				self::NS . $name,
				array(
					'label'               => $label,
					'description'         => $about,
					'category'            => 'taselo-popups',
					'input_schema'        => $input,
					'execute_callback'    => fn( $input = array() ) => $this->$method( is_array( $input ) ? $input : array() ),
					'permission_callback' => $allowed,
					'meta'                => array( 'public' => true, 'mcp' => array( 'public' => true ), 'annotations' => $marks ),
				)
			);
		}
	}

	/* Reading ---------------------------------------------------------------------------------------- */

	private function list_notices(): array {
		return array(
			'notices' => array_map(
				static fn( array $n ): array => array(
					'id'                  => $n['id'],
					'name'                => $n['name'],
					'heading'             => (string) ( $n['title'] ?? '' ),
					'layouts'             => array_values( array_unique( (array) ( $n['layouts'] ?? array() ) ) ),
					'on_the_site'         => ! empty( $n['live'] ) && ! empty( $n['active'] ),
					'unpublished_changes' => ! empty( $n['draft'] ),
					'numbers'             => $n['numbers'],
					'panel'               => self::panel( $n['id'] ),
				),
				$this->editor->notices()
			),
		);
	}

	private function get_notice( array $in ): array|WP_Error {
		$id = $this->id( $in );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$data     = $this->data( $id );
		$defaults = Framework\Options::resolve( $this->plugin->options(), array(), array() );
		$info     = $this->plugin->store()->info( $id );
		return array(
			'id'                  => $id,
			'name'                => $this->plugin->store()->name( $id ),
			'on_the_site'         => ! empty( $info['live'] ) && ! empty( $this->plugin->store()->data( $id )['active'] ),
			'unpublished_changes' => ! empty( $info['draft'] ),
			'options'             => array( 'layout' => $data['layout'] ) + array_filter( $data, static fn( $value, $key ): bool => $value !== ( $defaults[ $key ] ?? null ), ARRAY_FILTER_USE_BOTH ),
			'panel'               => self::panel( $id ),
		);
	}

	private function list_options(): array {
		$layouts = array();
		foreach ( Layouts::all() as $key => $layout ) {
			$layouts[ $key ] = trim( $layout['label'] . ': ' . $layout['text'], ': ' );
		}
		$out = array();
		foreach ( $this->plugin->options() as $c ) {
			if ( str_starts_with( $c['key'], '_' ) ) {
				continue;
			}
			$out[] = array_filter(
				array(
					'key'       => $c['key'],
					'label'     => $c['label'] ?? '',
					'type'      => $c['type'],
					'choices'   => str_starts_with( $c['key'], 'layout' ) ? null : ( $c['choices'] ?? null ),
					'min'       => $c['min'] ?? null,
					'max'       => $c['max'] ?? null,
					'unit'      => $c['unit'] ?? null,
					'default'   => $c['default'] ?? null,
					'help'      => $c['help'] ?? null,
					'only_when' => self::when( $c['show_if'] ?? null ),
				),
				static fn( $v ): bool => null !== $v && '' !== $v && array() !== $v
			);
		}
		$out[] = array( 'key' => 'places', 'type' => 'list', 'label' => __( 'Pages and categories', 'taselo-popups' ), 'help' => __( 'With where = only or not: a list of { kind: post or term, id }.', 'taselo-popups' ) );
		return array( 'layouts' => $layouts, 'options' => $out, 'note' => __( 'One layout for every screen: set layout. For a different one on each screen, set per_screen, layout_tablet and layout_phone too; none hides the notice there.', 'taselo-popups' ) );
	}

	private function list_styles(): array {
		return array( 'styles' => array_map( static fn( array $s ): array => array( 'id' => $s['id'], 'name' => $s['name'] ), $this->editor->my_styles() ) );
	}

	/* Changing: in the draft ------------------------------------------------------------------------- */

	private function create( array $in ): array|WP_Error {
		$use = $this->known( (array) ( $in['options'] ?? array() ), $unknown );
		$bad = $this->no_layout( $use );
		if ( $bad ) {
			return $bad;
		}
		$made = $this->call( 'create', array( 'name' => (string) ( $in['name'] ?? '' ), 'data' => self::everywhere( $use ) ) );
		return is_wp_error( $made ) ? $made : $this->after( (string) $made['id'], $unknown );
	}

	private function set_options( array $in ): array|WP_Error {
		$use = $this->known( (array) ( $in['options'] ?? array() ), $unknown );
		if ( ! $use ) {
			return new WP_Error( 'taselo_no_options', __( 'None of these is an option of a notice. Layouts and options names them.', 'taselo-popups' ) );
		}
		return $this->no_layout( $use ) ?? $this->change( $in, self::everywhere( $use ), $unknown );
	}

	private function use_style( array $in ): array|WP_Error {
		$asked = (string) ( $in['style'] ?? '' );
		foreach ( $this->editor->my_styles() as $style ) {
			if ( $style['id'] === $asked || 0 === strcasecmp( $style['name'], $asked ) ) {
				return $this->change( $in, (array) $style['values'] );
			}
		}
		return new WP_Error( 'taselo_no_style', __( 'There is no style with this name in My styles.', 'taselo-popups' ) );
	}

	private function publish( array $in ): array|WP_Error {
		$done = $this->change( $in, array(), array(), true );
		if ( ! is_wp_error( $done ) ) {
			$done['note'] = empty( $this->data( $done['id'] )['active'] ) ? __( 'Published, but turned off: set active to show it.', 'taselo-popups' ) : __( 'Published: the site shows it now.', 'taselo-popups' );
		}
		return $done;
	}

	private function discard( array $in ): array|WP_Error {
		$id = $this->id( $in );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		if ( empty( $this->plugin->store()->info( $id )['live'] ) ) {
			return new WP_Error( 'taselo_never_published', __( 'This notice was never published: its draft is all there is.', 'taselo-popups' ) );
		}
		$done = $this->call( 'discard', array( 'collection' => $id ) );
		return is_wp_error( $done ) ? $done : array( 'id' => $id, 'note' => __( 'The draft is gone: the notice is as the site shows it.', 'taselo-popups' ) );
	}

	private function rename( array $in ): array|WP_Error {
		$id   = $this->id( $in );
		$done = is_wp_error( $id ) ? $id : $this->call( 'rename', array( 'id' => $id, 'name' => (string) ( $in['name'] ?? '' ) ) );
		return is_wp_error( $done ) ? $done : array( 'id' => $id, 'name' => $this->plugin->store()->name( $id ) );
	}

	private function duplicate( array $in ): array|WP_Error {
		$id   = $this->id( $in );
		$done = is_wp_error( $id ) ? $id : $this->call( 'copy', array( 'id' => $id ) );
		return is_wp_error( $done ) ? $done : $this->after( (string) $done['id'] );
	}

	private function trash( array $in ): array|WP_Error {
		$id = $this->id( $in );
		if ( ! is_wp_error( $id ) && ! current_user_can( 'delete_post', $this->plugin->store()->entry( $id ) ) ) {
			return new WP_Error( 'taselo_not_yours', __( 'You cannot move this notice to the trash.', 'taselo-popups' ) );
		}
		$done = is_wp_error( $id ) ? $id : $this->call( 'trash', array( 'id' => $id, 'action' => 'move' ) );
		return is_wp_error( $done ) ? $done : array( 'id' => $id, 'note' => __( 'In the trash. It can be brought back from the panel, in Notices.', 'taselo-popups' ) );
	}

	/* What they share -------------------------------------------------------------------------------- */

	private function id( array $in ): string|WP_Error {
		return $this->editor->asked( $in['id'] ?? '' ) ?? new WP_Error( 'taselo_no_notice', __( 'There is no notice with this id. List notices gives them.', 'taselo-popups' ) );
	}

	/** The notice as its draft has it, or as the site shows it when there is no draft. */
	private function data( string $id ): array {
		return $this->plugin->clean( $this->plugin->store()->draft( $id ) );
	}

	private static function panel( string $id ): string {
		return admin_url( 'admin.php?page=taselo-popups&collection=' . rawurlencode( $id ) );
	}

	/** Only what is an option of a notice. */
	private function known( array $given, ?array &$unknown ): array {
		$known   = array_flip( array_filter( array_column( $this->plugin->options(), 'key' ), static fn( string $k ): bool => ! str_starts_with( $k, '_' ) ) ) + array( 'places' => 1 );
		$unknown = array_keys( array_diff_key( $given, $known ) );
		return array_intersect_key( $given, $known );
	}

	private function no_layout( array $use ): ?WP_Error {
		foreach ( array( 'layout', 'layout_tablet', 'layout_phone' ) as $key ) {
			if ( isset( $use[ $key ] ) && 'none' !== $use[ $key ] && ! isset( Layouts::all()[ (string) $use[ $key ] ] ) ) {
				return new WP_Error( 'taselo_no_layout', __( 'This layout is not one of those that Layouts and options names.', 'taselo-popups' ) );
			}
		}
		return null;
	}

	/** A layout given alone is for every screen, as when it is chosen in the panel. */
	private static function everywhere( array $use ): array {
		if ( isset( $use['layout'] ) && ! array_intersect_key( $use, array( 'per_screen' => 1, 'layout_tablet' => 1, 'layout_phone' => 1 ) ) ) {
			$use += array( 'per_screen' => false, 'layout_tablet' => $use['layout'], 'layout_phone' => $use['layout'] );
		}
		return $use;
	}

	/** A change, saved in the draft as the panel saves it, or published when asked. */
	private function change( array $in, array $use, array $unknown = array(), bool $publish = false ): array|WP_Error {
		$id = $this->id( $in );
		if ( is_wp_error( $id ) ) {
			return $id;
		}
		$done = $this->call( 'draft', array( 'collection' => $id, 'rev' => $this->plugin->store()->rev( $id ), 'data' => array_replace( $this->data( $id ), $use ), 'publish' => $publish ) );
		return is_wp_error( $done ) ? $done : $this->after( $id, $unknown );
	}

	private function after( string $id, array $unknown = array() ): array {
		$draft = ! empty( $this->plugin->store()->info( $id )['draft'] );
		$out   = array(
			'id'                  => $id,
			'name'                => $this->plugin->store()->name( $id ),
			'unpublished_changes' => $draft,
			'note'                => $draft ? __( 'Saved in the draft. The site shows it after Publish.', 'taselo-popups' ) : __( 'Saved. Nothing is left to publish.', 'taselo-popups' ),
			'panel'               => self::panel( $id ),
		);
		if ( $unknown ) {
			/* translators: %s: option keys. */
			$out['not_changed'] = sprintf( __( 'Not options of a notice: %s', 'taselo-popups' ), implode( ', ', $unknown ) );
		}
		return $out;
	}

	/** One of the panel's own actions, with what it is given. */
	private function call( string $action, array $body ): array|WP_Error {
		$request = new WP_REST_Request( 'POST', '/taselo/v1/popups/' . $action );
		$request->set_body_params( $body );
		$response = $this->editor->$action( $request );
		$out      = (array) $response->get_data();
		return $response->get_status() < 400 ? $out : new WP_Error( (string) ( $out['code'] ?? 'taselo_failed' ), (string) ( $out['message'] ?? __( 'It did not work. Try again.', 'taselo-popups' ) ) );
	}

	/** When an option counts, in words: key = one of these values. */
	private static function when( mixed $rule ): array {
		if ( ! is_array( $rule ) || ! $rule ) {
			return array();
		}
		if ( 'all' === $rule[0] || 'any' === $rule[0] ) {
			return array_values( array_unique( array_merge( array(), ...array_map( array( self::class, 'when' ), array_values( (array) $rule[1] ) ) ) ) );
		}
		return str_starts_with( (string) $rule[0], '_' ) ? array() : array( $rule[0] . ' = ' . implode( ' / ', array_map( 'strval', (array) $rule[1] ) ) );
	}
}
