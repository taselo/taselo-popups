<?php
/**
 * The notices on the pages of the site.
 *
 * Here the site decides which notices belong to the page (everywhere, the home page, the pages and categories
 * chosen) and writes them at the foot of the page, hidden. The browser decides the rest (tsl-popups.js): the
 * day, who is visiting, when it appears, whether it was closed. So a page kept in a cache is still right.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

defined( 'ABSPATH' ) || exit;

final class Site {

	/** @var array<string, array<string, mixed>>|null The notices of this page. */
	private ?array $here = null;

	/** @var array<string, bool> The notices some link of this page opens. */
	private array $linked = array();

	public function __construct( private Plugin $plugin ) {}

	public function register(): void {
		add_action( 'wp_enqueue_scripts', array( $this, 'files' ) );
		add_action( 'wp_footer', array( $this, 'write' ), 0 ); // before form plugins look whether the page has a form of theirs (Formidable, at 1)
		foreach ( array( 'render_block', 'the_content', 'wp_nav_menu', 'widget_text', 'elementor/frontend/the_content' ) as $words ) {
			add_filter( $words, array( $this, 'links' ), 99 );
		}
	}

	/** A link to #notice-… opens its notice on any page, also where its own pages leave it out: it is brought here. The words stay as they are. */
	public function links( mixed $html ): mixed {
		if ( is_string( $html ) && str_contains( $html, '#notice-' ) && did_action( 'wp' ) && preg_match_all( '~\shref=["\'][^"\']*#(notice-[a-z0-9_-]+)["\']~i', $html, $found ) ) {
			foreach ( array_unique( $found[1] ) as $id ) {
				if ( ! isset( $this->linked[ $id ] ) ) {
					$this->linked[ $id ] = true;
					$this->bring( $id, false );
				}
			}
		}
		return $html;
	}

	/** What the address of a page says while it is being written in a page builder: a notice would cover what is being written. */
	private const WRITING = array( 'elementor-preview', 'et_fb', 'fl_builder', 'bricks', 'ct_builder', 'oxygen_iframe', 'breakdance_iframe', 'brizy-edit', 'brizy-edit-iframe', 'vc_editable', 'vcv-editable', 'tve', 'fb-edit' );

	/** Not in the preview of a Taselo panel, ours or another plugin's, nor in a page builder, nor where WordPress shows a page for another reason (embeds, the customizer's frames are fine). */
	private function wanted(): bool {
		if ( is_user_logged_in() && array_intersect( self::WRITING, array_map( 'strval', array_keys( $_GET ) ) ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only says whether the page is open in a page builder.
			return false;
		}
		return ! is_admin() && ! is_embed() && ! is_feed() && ! wp_doing_ajax() && ! preg_grep( '/^taselo_[a-z]+_(frame|preview)$/', array_map( 'strval', array_keys( $_GET ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only says whether this is the preview of a Taselo plugin.
	}

	/** @return array<string, array<string, mixed>> */
	private function here(): array {
		if ( null !== $this->here ) {
			return $this->here;
		}
		$this->here = array();
		if ( ! $this->wanted() ) {
			return $this->here;
		}
		foreach ( $this->plugin->store()->on_site() as $id => $data ) {
			if ( self::waits( $data ) ) {
				continue;
			}
			$data = $this->plugin->clean( $data );
			if ( ! self::over( $data ) && self::on_this_page( $data ) ) {
				$this->here[ $id ] = Languages::view( $data, (string) $id );
			}
		}
		/** The notices of this page: id => data. */
		$this->here = array_filter( (array) apply_filters( 'taselo_popups_here', $this->here ), 'is_array' );
		return $this->here;
	}

	/**
	 * A notice with a rule of an add-on that says who sees it, or when: while that add-on is not here nobody can tell, so
	 * it waits. Shown to everyone it would say the wrong thing.
	 */
	public static function waits( array $data ): bool {
		return ! empty( $data['rule_of'] ) && ! has_filter( 'taselo_popups_rules' );
	}

	/** A notice whose last day is long gone stays out of the page; the browser checks the days that are close. */
	private static function over( array $data ): bool {
		return '' !== $data['to'] && $data['to'] < gmdate( 'Y-m-d', strtotime( current_datetime()->format( 'Y-m-d' ) . ' -1 day' ) );
	}

	/**
	 * A notice asked for by something in this page, whatever its pages are: it opens from there, or by itself.
	 *
	 * @return bool Whether it is on the site.
	 */
	public function bring( string $id, bool $itself ): bool {
		$here = $this->here();
		if ( isset( $here[ $id ] ) && ( ! $itself || 'click' !== $here[ $id ]['on'] ) ) {
			return true;
		}
		$data = $this->wanted() ? $this->plugin->store()->one_on_site( $id ) : null;
		if ( ! $data || ( $itself && self::waits( $data ) ) || self::over( $this->plugin->clean( $data ) ) ) {
			return false;
		}
		// As on its own pages: an add-on may show other words here, or write two versions of it.
		$mine    = array_filter( $here, static fn( $key ): bool => $key === $id || str_starts_with( (string) $key, $id . '--' ), ARRAY_FILTER_USE_KEY );
		$brought = $mine ? $mine : array_filter( (array) apply_filters( 'taselo_popups_here', array( $id => Languages::view( $this->plugin->clean( $data ), $id ) ) ), 'is_array' );
		if ( ! $brought ) {
			return false;
		}
		$layouts = array();
		foreach ( $brought as $key => $data ) {
			if ( ! $itself ) {
				$data['on']     = 'click';
				$data['target'] = ''; // only the link opens it here: the part chosen is of its own pages
			} elseif ( 'click' === $data['on'] ) {
				$data['on']    = 'load';
				$data['delay'] = 0;
			}
			$this->here[ $key ] = $data;
			$layouts            = array_merge( $layouts, array_values( Plugin::screens( $data ) ) );
		}
		if ( did_action( 'wp_enqueue_scripts' ) && ! doing_action( 'wp_enqueue_scripts' ) ) { // the head is written: its styles go at the foot
			wp_enqueue_style( 'taselo-popups-style' );
			wp_enqueue_script( 'taselo-popups-view' );
			$this->words();
			wp_register_style( 'taselo-popups-brought', false, array( 'taselo-popups-style' ), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters.MissingVersion -- no file: only the lines below.
			wp_enqueue_style( 'taselo-popups-brought' );
			wp_add_inline_style( 'taselo-popups-brought', Layouts::css( array_map( static fn( string $key ): array => array( $key ), array_unique( $layouts ) ) ) );
		}
		return true;
	}

	/** Whether a notice belongs to the page being shown. */
	public static function on_this_page( array $data ): bool {
		$where = (string) ( $data['where'] ?? 'all' );
		if ( 'home' === $where ) {
			return is_front_page();
		}
		if ( 'only' !== $where && 'not' !== $where ) {
			return true;
		}
		$hit = false;
		foreach ( (array) ( $data['places'] ?? array() ) as $place ) {
			if ( self::is_place( (array) $place ) ) {
				$hit = true;
				break;
			}
		}
		return 'only' === $where ? $hit : ! $hit;
	}

	/** A page, a post or a product, or a category or tag: its own page, and for a category the posts in it. */
	private static function is_place( array $place ): bool {
		$id = Languages::same( (int) ( $place['id'] ?? 0 ), (string) ( $place['kind'] ?? '' ) );
		if ( 'post' === ( $place['kind'] ?? '' ) ) {
			if ( is_singular() && get_queried_object_id() === $id ) {
				return true;
			}
			if ( is_home() && Languages::same( (int) get_option( 'page_for_posts' ), 'post' ) === $id ) {
				return true;
			}
			return function_exists( 'is_shop' ) && function_exists( 'wc_get_page_id' ) && is_shop() && Languages::same( (int) wc_get_page_id( 'shop' ), 'post' ) === $id;
		}
		$term = get_term( $id );
		if ( ! $term instanceof \WP_Term ) {
			return false;
		}
		// A category has in it what is in the ones under it, as its own page shows.
		if ( ( is_category() || is_tag() || is_tax() ) && ( get_queried_object_id() === $id || term_is_ancestor_of( $id, get_queried_object_id(), $term->taxonomy ) ) ) {
			return true;
		}
		if ( ! is_singular() ) {
			return false;
		}
		$under = is_taxonomy_hierarchical( $term->taxonomy ) ? get_term_children( $id, $term->taxonomy ) : array();
		return has_term( array_merge( array( $id ), is_array( $under ) ? array_map( 'intval', $under ) : array() ), $term->taxonomy, get_queried_object_id() );
	}

	/** The script and the styles, only on the pages that have a notice. */
	public function files(): void {
		if ( ! $this->here() ) {
			return;
		}
		wp_enqueue_style( 'taselo-popups-style' );
		wp_enqueue_script( 'taselo-popups-view' );
		$this->words();
		// Only the layouts of this page's notices, on the screens where they have them.
		$used = array();
		foreach ( $this->here() as $data ) {
			foreach ( Plugin::screens( $data ) as $screen => $key ) {
				$used[ $screen ][] = $key;
			}
		}
		wp_add_inline_style( 'taselo-popups-style', Layouts::css( $used ) );
	}

	/** The words the script says, in the language of the site. */
	public function words(): void {
		static $said = false;
		if ( $said ) {
			return;
		}
		$said = true;
		$words = array(
			'days'  => __( 'days', 'taselo-popups' ),
			'day'   => __( 'day', 'taselo-popups' ),
			'h'     => _x( 'h', 'hours, short, in a countdown', 'taselo-popups' ),
			'm'     => _x( 'm', 'minutes, short, in a countdown', 'taselo-popups' ),
			's'     => _x( 's', 'seconds, short, in a countdown', 'taselo-popups' ),
			'stop'  => __( 'Stop the words', 'taselo-popups' ),
			'play'  => __( 'Let the words run', 'taselo-popups' ),
			'video' => __( 'Video', 'taselo-popups' ),
			'copy'  => __( 'Copy', 'taselo-popups' ),
			'copied' => __( 'Copied', 'taselo-popups' ),
			'saidCopied' => __( 'The code is copied: paste it at the checkout.', 'taselo-popups' ),
			'email' => __( 'Write your email address.', 'taselo-popups' ),
			'agree' => __( 'Tick the box to agree first.', 'taselo-popups' ),
			'wrong' => __( 'It did not work. Try again.', 'taselo-popups' ),
		);
		// The time of the site, for the days and hours of the notices; and where visitors send back what happens.
		$site = array(
			'tz'   => wp_timezone_string(),
			'off'  => (int) round( (float) wp_timezone()->getOffset( new \DateTime( 'now' ) ) / 60 ),
			'rest' => esc_url_raw( rest_url( 'taselo/v1/notices/' ) ),
			'kinds' => Layouts::kinds(), // which layouts stop the visitor, take the focus, move the page
		);
		wp_add_inline_script( 'taselo-popups-view', 'window.taseloNoticeWords=' . wp_json_encode( $words ) . ';window.taseloNoticeSite=' . wp_json_encode( $site ) . ';', 'before' );
	}

	/** What a notice may hold: what a post may, our buttons and drawings, and the fields of a form. */
	public static function allowed(): array {
		$any  = array( 'id' => true, 'class' => true, 'style' => true, 'hidden' => true, 'role' => true, 'tabindex' => true, 'title' => true, 'aria-label' => true, 'aria-labelledby' => true, 'aria-hidden' => true, 'aria-pressed' => true, 'aria-describedby' => true, 'aria-live' => true, 'aria-required' => true, 'aria-invalid' => true, 'data-*' => true );
		$tags = array(
			'div'      => $any,
			'span'     => $any,
			'p'        => $any,
			'figure'   => $any,
			'img'      => $any + array( 'src' => true, 'alt' => true, 'loading' => true, 'decoding' => true, 'width' => true, 'height' => true, 'srcset' => true, 'sizes' => true ),
			'a'        => $any + array( 'href' => true, 'target' => true, 'rel' => true ),
			'button'   => $any + array( 'type' => true, 'name' => true, 'value' => true, 'disabled' => true ),
			'svg'      => array( 'viewbox' => true, 'aria-hidden' => true, 'focusable' => true, 'class' => true, 'width' => true, 'height' => true ),
			'path'     => array( 'd' => true ),
			'form'     => $any + array( 'action' => true, 'method' => true, 'novalidate' => true, 'enctype' => true, 'name' => true, 'accept-charset' => true ),
			'input'    => $any + array( 'type' => true, 'name' => true, 'value' => true, 'placeholder' => true, 'required' => true, 'checked' => true, 'disabled' => true, 'autocomplete' => true, 'size' => true, 'min' => true, 'max' => true, 'step' => true, 'maxlength' => true, 'pattern' => true, 'accept' => true ),
			'textarea' => $any + array( 'name' => true, 'rows' => true, 'cols' => true, 'placeholder' => true, 'required' => true, 'maxlength' => true ),
			'select'   => $any + array( 'name' => true, 'required' => true, 'multiple' => true ),
			'option'   => array( 'value' => true, 'selected' => true, 'disabled' => true ),
			'label'    => $any + array( 'for' => true ),
			'fieldset' => $any,
			'legend'   => $any,
		);
		return array_replace_recursive( wp_kses_allowed_html( 'post' ), $tags );
	}

	public function write(): void {
		$out = '';
		$this->plugin->hold_forms();
		$done = array();
		while ( $next = array_diff_key( $this->here(), $done ) ) { // a notice may have a link to another
			foreach ( $next as $id => $data ) {
				$done[ $id ] = true;
				$out        .= $this->links( $this->plugin->notice( $data, (string) $id ) );
			}
		}
		// Everything of ours is filtered; a form of another plugin goes in after, as that plugin wrote and escaped it (its own styles, scripts and noscript included).
		$out = '' !== $out ? $this->plugin->forms( wp_kses( '<div class="tsl-ntc-all">' . $out . '</div>', self::allowed() ) ) : $this->plugin->forms( '' );
		echo $out; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- filtered with wp_kses above; the forms are do_shortcode() output of their own plugins

	}
}
