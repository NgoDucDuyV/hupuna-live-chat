<?php
/**
 * Keep cache / optimisation plugins from combining, delaying or deferring the chat script.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Compatibility with WP Rocket, LiteSpeed Cache, Autoptimize, SiteGround Optimizer, W3 Total Cache.
 */
class Compat {

	/**
	 * Patterns that identify our scripts (external file + inline queue).
	 */
	const PATTERNS = array( 'hupuna-chat.js', 'HupunaChat' );

	/**
	 * Register hooks (filters are harmless when the plugin is not installed).
	 *
	 * @return void
	 */
	public static function init() {
		foreach ( array( 'rocket_exclude_js', 'rocket_delay_js_exclusions', 'rocket_exclude_defer_js', 'rocket_excluded_inline_js_content', 'litespeed_optimize_js_excludes', 'litespeed_optm_js_defer_exc', 'litespeed_optm_gm_js_exc' ) as $hook ) {
			add_filter( $hook, array( __CLASS__, 'add_patterns' ) );
		}
		add_filter( 'autoptimize_filter_js_exclude', array( __CLASS__, 'add_patterns_csv' ) );
		add_filter( 'sgo_javascript_combine_exclude', array( __CLASS__, 'add_handle' ) );
		add_filter( 'sgo_js_minify_exclude', array( __CLASS__, 'add_handle' ) );
		add_filter( 'sgo_js_async_exclude', array( __CLASS__, 'add_handle' ) );
	}

	/**
	 * Array lists (WP Rocket, LiteSpeed).
	 *
	 * @param mixed $items Existing list.
	 * @return array
	 */
	public static function add_patterns( $items ) {
		$items = is_array( $items ) ? $items : array();
		return array_values( array_unique( array_merge( $items, self::PATTERNS ) ) );
	}

	/**
	 * Comma-separated list (Autoptimize).
	 *
	 * @param mixed $csv Existing list.
	 * @return string
	 */
	public static function add_patterns_csv( $csv ) {
		$csv = is_string( $csv ) ? trim( $csv ) : '';
		return ( '' === $csv ? '' : rtrim( $csv, ', ' ) . ', ' ) . implode( ', ', self::PATTERNS );
	}

	/**
	 * Handle lists (SiteGround Optimizer).
	 *
	 * @param mixed $handles Existing handles.
	 * @return array
	 */
	public static function add_handle( $handles ) {
		$handles   = is_array( $handles ) ? $handles : array();
		$handles[] = Embed::HANDLE;
		return array_values( array_unique( $handles ) );
	}
}
