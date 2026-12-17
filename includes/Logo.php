<?php
/**
 * The moving logo of Taselo Popups in Taselo Hub: a notice pops out of the tiles, as its WordPress.org icon
 * (brand/logo-taselo/animated-popups). The rules that move it are in assets/css/tsl-popups-logo.css; Taselo Hub asks
 * for it with the filter taselo_popups_hub_logo.
 *
 * @package Taselo\Popups
 */

namespace Taselo\Popups;

defined( 'ABSPATH' ) || exit;

final class Logo {

	private const SVG = '<svg class="tsl-logo" viewBox="0 0 100 100" aria-hidden="true" fill="currentColor"><rect class="tsl-pp-t0" x="10" y="12" width="23" height="23" rx="6"/><rect class="tsl-pp-t1" x="37" y="12" width="23" height="23" rx="6"/><rect class="tsl-pp-t3" x="10" y="39" width="23" height="23" rx="6"/><rect class="tsl-pp-t4" x="37" y="39" width="23" height="23" rx="6"/><rect class="tsl-pp-t5" x="64" y="39" width="23" height="23" rx="6"/><rect class="tsl-pp-t6" x="10" y="66" width="23" height="23" rx="6"/><rect class="tsl-pp-t7" x="37" y="66" width="23" height="23" rx="6"/><rect class="tsl-pp-t8" x="64" y="66" width="23" height="23" rx="6"/><rect class="tsl-pp-t2" x="64" y="10" width="23" height="23" rx="6" style="fill:var(--tsl-c)"/><rect class="tsl-pp-w0" opacity="0"/><rect class="tsl-pp-w1" opacity="0"/><rect class="tsl-pp-w2" opacity="0"/><rect class="tsl-pp-xa" opacity="0"/><rect class="tsl-pp-xb" opacity="0"/></svg>';

	public static function register(): void {
		add_filter( 'taselo_popups_hub_logo', static fn(): string => self::SVG );
		add_action( 'admin_enqueue_scripts', array( self::class, 'style' ), 20 );
	}

	/** The rules that move it, on the page of Taselo Hub only. */
	public static function style( string $hook ): void {
		if ( 'toplevel_page_taselo' === $hook ) {
			wp_enqueue_style( 'taselo-popups-logo', Plugin::instance()->url( 'assets/css/tsl-popups-logo.css' ), array(), TASELO_POPUPS_VERSION );
		}
	}
}
