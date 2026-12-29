<?php
/**
 * Plugin Name:       Taselo Popups
 * Plugin URI:        https://github.com/taselo/taselo-popups
 * Description:       Popups people don't mind: notices, bars and signs with the right shape for each screen, shown when you choose, and seen on your real page before you publish.
 * Version:           1.1.0
 * Requires at least: 6.5
 * Requires PHP:      8.1
 * Author:            Taselo
 * Author URI:        https://taselo.com/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       taselo-popups
 * Domain Path:       /languages
 *
 * @package Taselo\Popups
 * @copyright 2026 Taselo Ltd
 */

defined( 'ABSPATH' ) || exit;

const TASELO_POPUPS_VERSION = '1.1.0';
const TASELO_POPUPS_FILE    = __FILE__;
// What an add-on can rely on here (the hooks taselo_popups_*, and in the scripts taseloNoticeMore and taseloPopupsPanel): it grows when they change.
const TASELO_POPUPS_ADDONS  = 1;

spl_autoload_register(
	static function ( string $class ): void {
		$map = array(
			'Taselo\\Popups\\Framework\\' => __DIR__ . '/framework/',
			'Taselo\\Popups\\'            => __DIR__ . '/includes/',
		);
		foreach ( $map as $prefix => $dir ) {
			if ( str_starts_with( $class, $prefix ) ) {
				$file = $dir . str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) ) . '.php';
				if ( is_readable( $file ) ) {
					require $file;
				}
				return;
			}
		}
	}
);

add_action( 'plugins_loaded', static fn() => \Taselo\Popups\Plugin::instance()->boot() );
