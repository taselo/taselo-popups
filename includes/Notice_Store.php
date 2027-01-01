<?php
/**
 * Where the notices are kept: each one is an entry of its own (a private content type).
 *
 *   post_name   its id, the one in the shortcode and in the block; it never changes
 *   post_title  its name
 *   _taselo_notice_live   what the site shows (JSON)      none: never published
 *   _taselo_notice_draft  the changes not published yet (JSON)
 *   _taselo_notice_rev    grows at each saving, so two people do not write over each other
 *
 * The option taselo_popups_info has a few facts of every notice (words, layouts, look), for the lists; the option
 * taselo_popups_order, their order, once someone has chosen one: a notice that is not in it yet comes first.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

defined( 'ABSPATH' ) || exit;

final class Notice_Store extends Framework\Store {

	public const TYPE   = 'taselo_notice';
	public const BURIED = 'taselo-trash';
	private const LIVE  = '_taselo_notice_live';
	private const DRAFT = '_taselo_notice_draft';
	private const REV   = '_taselo_notice_rev';
	private const INFO  = 'taselo_popups_info';
	private const ORDER = 'taselo_popups_order';
	private const LOOK  = array( 'scheme', 'bg', 'ink', 'accent', 'radius' ); // what a block takes from its notice

	/** @var array<string, \WP_Post>|null */
	private ?array $list = null;

	public function __construct( protected Framework\Plugin $plugin ) {
		add_action( 'switch_blog', fn() => $this->list = null );
	}

	public static function types(): void {
		register_post_type(
			self::TYPE,
			array(
				'labels'          => array( 'name' => 'Taselo Popups' ),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'can_export'      => true,
				'supports'        => array( 'title' ),
				'rewrite'         => false,
				'query_var'       => false,
				'capability_type' => 'page',
				'map_meta_cap'    => true,
			)
		);
		register_post_status( self::BURIED, array( 'internal' => true, 'public' => false ) );
	}

	/**
	 * Each notice is checked by itself: to read, change or delete one, a person needs the capability chosen in
	 * Settings (Who can make notices), not the one for pages.
	 */
	public static function caps( array $caps, string $cap, int $user, array $args ): array {
		if ( ! in_array( $cap, array( 'edit_post', 'delete_post', 'read_post', 'publish_post' ), true ) || empty( $args[0] ) ) {
			return $caps;
		}
		$post = get_post( (int) $args[0] );
		return $post && self::TYPE === $post->post_type ? array( Settings::who() ) : $caps;
	}

	/** The number of the entry of a notice, in the trash too; 0 when there is none. */
	public function entry( string $id ): int {
		if ( $this->number( $id ) ) {
			return $this->number( $id );
		}
		$post = $this->read( self::BURIED )[ $id ] ?? null;
		return $post ? (int) $post->ID : 0;
	}

	/** A title as it was written: for who cannot write HTML, WordPress keeps an & as &amp;. */
	public static function bare( string $title ): string {
		return wp_specialchars_decode( $title, ENT_QUOTES );
	}

	/** @return array<string, \WP_Post> id => its entry, the newest first. */
	private function read( string $status = 'publish' ): array {
		$out = array();
		foreach ( get_posts(
			array(
				'post_type'              => self::TYPE,
				'post_status'            => $status,
				'numberposts'            => -1,
				'orderby'                => 'ID',
				'order'                  => 'DESC',
				'update_post_meta_cache' => false, // the notices themselves: not read for a list
				'update_post_term_cache' => false,
			)
		) as $post ) {
			$out[ $post->post_name ] = $post;
		}
		return $out;
	}

	/** @return array<string, \WP_Post> In the order chosen; the ones made since then before the others, the newest first. */
	private function list(): array {
		if ( null === $this->list ) {
			$all        = $this->read();
			$chosen     = array_intersect_key( array_flip( array_filter( (array) get_option( self::ORDER, array() ), 'is_string' ) ), $all );
			$this->list = array_diff_key( $all, $chosen ) + array_replace( $chosen, array_intersect_key( $all, $chosen ) );
		}
		return $this->list;
	}

	/**
	 * The order of the notices, from the first. When two are due at once, the one before shows.
	 *
	 * @param string[] $ids
	 */
	public function arrange( array $ids ): void {
		$ids = array_values( array_unique( array_filter( $ids, fn( $id ): bool => is_string( $id ) && isset( $this->list()[ $id ] ) ) ) );
		if ( array_keys( $this->list() ) !== array_map( 'strval', $ids ) ) {
			update_option( self::ORDER, array_merge( array_map( 'strval', array_keys( array_diff_key( $this->list(), array_flip( $ids ) ) ) ), $ids ), false );
			$this->list = null;
			Cache::empty_all();
		}
	}

	private function number( string $id ): int {
		return isset( $this->list()[ $id ] ) ? (int) $this->list()[ $id ]->ID : 0;
	}

	public function collections(): array {
		return array_map( static fn( \WP_Post $p ): string => '' !== $p->post_title ? self::bare( $p->post_title ) : __( 'Untitled', 'taselo-popups' ), $this->list() );
	}

	public function default_id(): string {
		$newest = array_reduce( $this->list(), static fn( ?\WP_Post $a, \WP_Post $b ): \WP_Post => $a && $a->ID > $b->ID ? $a : $b ); // whatever their order: a block without a choice keeps its notice
		return $newest ? $newest->post_name : '';
	}

	public function resolve( ?string $id ): string {
		return null !== $id && isset( $this->list()[ $id ] ) ? $id : $this->default_id();
	}

	public function name( ?string $id = null ): string {
		return (string) ( $this->collections()[ $this->resolve( $id ) ] ?? '' );
	}

	/** @return array<string, mixed>|null */
	private function meta( string $id, string $key ): ?array {
		$number = $this->number( $id );
		$data   = $number ? json_decode( (string) get_post_meta( $number, $key, true ), true ) : null;
		return is_array( $data ) ? $data : null;
	}

	private function keep( int $number, string $key, array $data ): void {
		update_post_meta( $number, $key, wp_slash( (string) wp_json_encode( $data ) ) );
	}

	/** What the site shows. */
	public function data( ?string $id = null ): array {
		return array_replace( (array) $this->plugin->get( 'defaults' ), $this->meta( $this->resolve( $id ), self::LIVE ) ?? array() );
	}

	/** What the panel shows: the changes not published yet, or what is published. */
	public function draft( string $id ): array {
		return array_replace( (array) $this->plugin->get( 'defaults' ), $this->meta( $id, self::DRAFT ) ?? $this->meta( $id, self::LIVE ) ?? array() );
	}

	/** Whether it was published once at least. */
	public function live( string $id ): bool {
		return null !== $this->meta( $id, self::LIVE );
	}

	/** Whether it has changes the site does not show yet. */
	public function waiting( string $id ): bool {
		return null !== $this->meta( $id, self::DRAFT );
	}

	/** What was read of the notices in this request is forgotten: another request may have changed them. */
	public function fresh( string $id = '' ): void {
		$number = '' !== $id ? $this->number( $id ) : 0;
		if ( $number ) {
			clean_post_cache( $number );
			wp_cache_delete( $number, 'post_meta' );
		}
		wp_cache_delete( self::INFO, 'options' );
		wp_cache_delete( self::ORDER, 'options' );
		$this->list = null;
	}

	public function rev( string $id ): int {
		return (int) get_post_meta( $this->number( $id ), self::REV, true );
	}

	/** What the block says it takes from here: what the site shows, not the changes still to publish. */
	public function looks( string $id ): array {
		$info = $this->info( $id );
		return ! empty( $info['draft'] ) ? array_intersect_key( $this->data( $id ), array_flip( self::LOOK ) ) : (array) ( $info['look'] ?? array() );
	}

	public function envelope( ?string $id = null, ?array $data = null ): array {
		$id = $this->resolve( $id );
		return array(
			'schema'     => (string) $this->plugin->get( 'schema' ),
			'collection' => $id,
			'name'       => $this->name( $id ),
			'updated'    => isset( $this->list()[ $id ] ) ? (string) mysql2date( 'c', $this->list()[ $id ]->post_modified_gmt, false ) : null,
			'data'       => $this->plugin->export( $data ?? $this->data( $id ) ),
		);
	}

	/**
	 * A notice with a rule of an add-on that is not on keeps the options of that add-on, which nobody here can read: it goes
	 * on waiting (Site::waits), and has its rule again when the add-on is back. Without them it would come up for everyone.
	 * Whoever wants it without the rule says so in the panel: rule_of is then 'none'.
	 */
	private function carry( array $clean, array ...$from ): array {
		if ( has_filter( 'taselo_popups_rules' ) || 'none' === ( $from[0]['rule_of'] ?? '' ) ) {
			return $clean;
		}
		foreach ( $from as $was ) {
			if ( ! empty( $was['rule_of'] ) ) {
				return $clean + array_filter( $was, static fn( $value, $key ): bool => preg_match( '~^[a-z0-9_]{1,40}$~', (string) $key ) && ( is_scalar( $value ) || is_array( $value ) ), ARRAY_FILTER_USE_BOTH );
			}
		}
		return $clean;
	}

	/** Keeps the changes as a draft. Returns the new number of the saving. */
	public function write( string $id, array $data ): int {
		$number = $this->number( $id );
		$data   = $this->carry( $this->plugin->sanitize( $data ), $data, $this->meta( $id, self::DRAFT ) ?? $this->meta( $id, self::LIVE ) ?? array() );
		$rev    = $this->rev( $id ) + 1;
		// Back to what the site shows: nothing left to publish.
		$live = $this->meta( $id, self::LIVE );
		$same = null !== $live && wp_json_encode( $live ) === wp_json_encode( $data );
		if ( $same ) {
			delete_post_meta( $number, self::DRAFT );
		} else {
			$this->keep( $number, self::DRAFT, $data );
		}
		update_post_meta( $number, self::REV, $rev );
		$this->touch( $number );
		$this->note( $id, $data, ! $same );
		return $rev;
	}

	/** Puts the draft on the site. */
	public function publish( string $id ): void {
		$number = $this->number( $id );
		$data   = $this->meta( $id, self::DRAFT );
		if ( null !== $data ) {
			$this->keep( $number, self::LIVE, $data );
			delete_post_meta( $number, self::DRAFT );
			$this->touch( $number );
		}
		$this->note( $id, $this->draft( $id ), false );
		/** A notice is on the site. */
		do_action( 'taselo_popups_published', $id );
		Cache::empty_all();
	}

	/** Switched on or off on the site at once: the other changes still to publish stay in the draft. */
	public function turn( string $id, bool $on ): void {
		$number = $this->number( $id );
		$both   = array();
		foreach ( array( self::LIVE, self::DRAFT ) as $key ) {
			$data = $this->meta( $id, $key );
			if ( null !== $data ) {
				$data['active'] = $on;
				$both[ $key ]   = wp_json_encode( $data );
				$this->keep( $number, $key, $data );
			}
		}
		if ( isset( $both[ self::DRAFT ] ) && $both[ self::DRAFT ] === ( $both[ self::LIVE ] ?? '' ) ) { // it was all there was to publish
			delete_post_meta( $number, self::DRAFT );
		}
		update_post_meta( $number, self::REV, $this->rev( $id ) + 1 );
		$this->touch( $number );
		$this->note( $id, $this->draft( $id ), $this->waiting( $id ) );
		/** A notice was switched on or off, without publishing it again. */
		do_action( 'taselo_popups_turned', $id, $on );
		Cache::empty_all();
	}

	/** Leaves the draft. */
	public function discard( string $id ): void {
		if ( null === $this->meta( $id, self::LIVE ) ) {
			return;
		}
		delete_post_meta( $this->number( $id ), self::DRAFT );
		update_post_meta( $this->number( $id ), self::REV, $this->rev( $id ) + 1 );
		$this->note( $id, $this->data( $id ), false );
	}

	public function save( array $data, ?string $id = null, ?string $name = null ): string {
		$id = $this->resolve( $id );
		$this->write( $id, $data );
		$this->publish( $id );
		if ( null !== $name ) {
			$this->rename( $id, $name );
		}
		return $id;
	}

	/** @param string[] $taken */
	public function create( string $name, ?string $copy_from = null, array $taken = array() ): string {
		return $this->add( $name, null !== $copy_from && isset( $this->list()[ $copy_from ] ) ? $this->draft( $copy_from ) : (array) $this->plugin->get( 'defaults' ) );
	}

	/** A new notice, as a draft: its id. Empty when WordPress could not make it. */
	public function add( string $name, array $data ): string {
		$name  = mb_substr( sanitize_text_field( $name ), 0, 60 );
		$name  = $this->free_name( '' !== $name ? $name : __( 'Untitled', 'taselo-popups' ) );
		$base  = sanitize_key( str_replace( ' ', '-', remove_accents( mb_strtolower( $name ) ) ) );
		$base  = trim( substr( $base, 0, 60 ), '-_' );
		$bare  = '' === $base; // a name with no Latin letters or digits: notice-1, notice-2
		$base  = $bare ? 'notice' : 'notice-' . $base; // the address #notice-… opens it: not to be mistaken for a part of a page
		$taken = $this->list() + $this->read( self::BURIED );
		$id    = $bare ? 'notice-1' : $base;
		for ( $i = 2; isset( $taken[ $id ] ); $i++ ) {
			$id = $base . '-' . $i;
		}
		$number = wp_insert_post(
			array(
				'post_type'   => self::TYPE,
				'post_status' => 'publish',
				'post_title'  => wp_slash( $name ),
				'post_name'   => $id,
			)
		);
		$this->list = null;
		if ( ! $number || is_wp_error( $number ) ) {
			return '';
		}
		$id = (string) get_post_field( 'post_name', $number );
		$this->write( $id, $data );
		/** A new notice, still a draft. */
		do_action( 'taselo_popups_created', $id );
		return $id;
	}

	public function rename( string $id, string $name ): void {
		$name = mb_substr( sanitize_text_field( $name ), 0, 60 );
		if ( '' !== $name && isset( $this->list()[ $id ] ) && $name !== $this->name( $id ) ) {
			wp_update_post( array( 'ID' => $this->number( $id ), 'post_title' => wp_slash( $name ) ) );
			$this->list = null;
		}
	}

	private function touch( int $number ): void {
		wp_update_post( array( 'ID' => $number ) );
		$this->list = null;
	}

	/** To the trash: it stays there until someone deletes it. */
	public function bury( string $id ): void {
		if ( $this->number( $id ) ) {
			wp_update_post( array( 'ID' => $this->number( $id ), 'post_status' => self::BURIED ) );
			$this->list = null;
			/** A notice went to the trash: the site does not show it any more. */
			do_action( 'taselo_popups_trashed', $id );
			Cache::empty_all();
		}
	}

	/** @return array<int, array{id: string, name: string}> */
	public function buried(): array {
		return array_values( array_map( static fn( \WP_Post $p ): array => array( 'id' => $p->post_name, 'name' => self::bare( $p->post_title ) ), $this->read( self::BURIED ) ) );
	}

	public function unbury( string $id ): bool {
		$post = $this->read( self::BURIED )[ $id ] ?? null;
		if ( ! $post ) {
			return false;
		}
		wp_update_post( array( 'ID' => $post->ID, 'post_status' => 'publish' ) );
		$this->list = null;
		Cache::empty_all();
		if ( ! isset( $this->list()[ $id ] ) ) {
			return false;
		}
		/** A notice is back from the trash, as it was. */
		do_action( 'taselo_popups_restored', $id );
		return true;
	}

	/** For good, and only from the trash. */
	public function erase( string $id ): void {
		$post = $this->read( self::BURIED )[ $id ] ?? null;
		if ( $post ) {
			wp_delete_post( $post->ID, true );
			$info = (array) get_option( self::INFO, array() );
			unset( $info[ $id ] );
			update_option( self::INFO, $info, false );
		}
	}

	public function remove( string $id, bool $last = false, array $taken = array() ): bool {
		$this->bury( $id );
		return true;
	}

	/** The facts of a notice, for the lists: its words, its layouts, whether it is on. */
	private function note( string $id, array $data, bool $draft ): void {
		$all        = (array) get_option( self::INFO, array() );
		$all[ $id ] = array(
			'title'   => mb_substr( (string) ( $data['title'] ?? '' ), 0, 80 ),
			'words'   => mb_substr( wp_strip_all_tags( (string) ( $data['text'] ?? '' ) ), 0, 120 ),
			'layouts' => array_values( Plugin::screens( $data ) ), // as visitors see them
			'active'  => ! empty( $data['active'] ),
			'on'      => (string) ( $data['on'] ?? 'load' ),
			'where'   => (string) ( $data['where'] ?? 'all' ),
			'places'  => array_map( static fn( $p ): string => ( $p['kind'] ?? '' ) . ':' . ( $p['id'] ?? '' ), (array) ( $data['places'] ?? array() ) ),
			'look'    => array_intersect_key( $data, array_flip( self::LOOK ) ),
			'draft'   => $draft,
			'live'    => null !== $this->meta( $id, self::LIVE ),
			'time'    => time(),
		);
		update_option( self::INFO, $all, false );
	}

	/**
	 * The notices on the site now, in the order of the list: id => what the site shows.
	 *
	 * @param bool $off Also the published ones that are turned off: a page may have them, with the block or the shortcode.
	 * @return array<string, array<string, mixed>>
	 */
	public function on_site( bool $off = false ): array {
		update_meta_cache( 'post', array_values( array_map( static fn( \WP_Post $p ): int => (int) $p->ID, $this->list() ) ) ); // one question to the database, not one for each
		$out = array();
		foreach ( array_keys( $this->list() ) as $id ) {
			$out[ (string) $id ] = $this->one_on_site( (string) $id, $off );
		}
		return array_filter( $out, 'is_array' );
	}

	/** One of them; null when it is not on the site. @return array<string, mixed>|null */
	public function one_on_site( string $id, bool $off = false ): ?array {
		$data = $this->meta( $id, self::LIVE );
		return null !== $data && ( $off || ! empty( $data['active'] ) ) ? array_replace( (array) $this->plugin->get( 'defaults' ), $data ) : null;
	}

	/** @return array<string, mixed> */
	public function info( string $id ): array {
		$all = (array) get_option( self::INFO, array() );
		if ( ! isset( $all[ $id ] ) && $this->number( $id ) ) { // brought from another site, for example
			$this->note( $id, $this->draft( $id ), null !== $this->meta( $id, self::DRAFT ) );
			$all = (array) get_option( self::INFO, array() );
		}
		return (array) ( $all[ $id ] ?? array() );
	}
}
