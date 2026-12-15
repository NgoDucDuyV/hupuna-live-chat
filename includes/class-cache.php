<?php
/**
 * Page caches: clear them when the chat changes, and check that the home page really carries the chat.
 *
 * A page cache (LiteSpeed, WP Rocket, Cloudflare...) keeps serving the HTML it saved before the plugin was
 * connected, so the chat is missing on those pages until the copy expires. The plugin clears the caches it knows
 * after every change that alters the chat tag, and the settings page can check the live home page.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Page cache helpers.
 */
class Cache {

	/** Option holding the plugin version whose pages were last cleared (clears once after an update). */
	const VERSION_OPTION = 'hplc_cache_version';

	/** Last home page check, per site (shown on the Connection tab). */
	const CHECK_OPTION = 'hplc_home_check';

	/** Text that proves the chat tag is in a page. */
	const MARKER = 'hupuna-chat.js';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'purge_after_update' ) );
	}

	/**
	 * After the plugin files were replaced (update or upload), clear the page caches once.
	 *
	 * @return void
	 */
	public static function purge_after_update() {
		if ( HPLC_VERSION === get_option( self::VERSION_OPTION ) ) {
			return;
		}
		update_option( self::VERSION_OPTION, HPLC_VERSION, false );
		if ( Options::is_connected() ) {
			self::purge_all();
		}
	}

	/**
	 * Cache plugins found on this website (names to show the admin).
	 *
	 * @return string[]
	 */
	public static function detected() {
		$found = array();
		foreach ( self::layers() as $layer ) {
			if ( call_user_func( $layer['active'] ) ) {
				$found[] = $layer['name'];
			}
		}
		return $found;
	}

	/**
	 * Clear every page cache we know. Calls only public APIs of the cache plugins; missing ones are skipped.
	 *
	 * @return string[] Names of the caches that were asked to clear.
	 */
	public static function purge_all() {
		$done = array();
		foreach ( self::layers() as $layer ) {
			if ( ! call_user_func( $layer['active'] ) ) {
				continue;
			}
			try {
				call_user_func( $layer['purge'] );
				$done[] = $layer['name'];
			} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- one broken cache plugin must not stop the others.
			}
		}
		/**
		 * Fires after Hupuna Live Chat cleared the page caches. Hosts with their own cache can hook here.
		 */
		do_action( 'hplc_purge_cache' );
		return $done;
	}

	/**
	 * Known page caches: how to tell they are active and how to clear them.
	 *
	 * @return array<int,array{name:string,active:callable,purge:callable}>
	 */
	private static function layers() {
		return array(
			array(
				'name'   => 'LiteSpeed Cache',
				'active' => static function () {
					return defined( 'LSCWP_V' );
				},
				'purge'  => static function () {
					do_action( 'litespeed_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the cache plugin's own public hook.
				},
			),
			array(
				'name'   => 'WP Rocket',
				'active' => static function () {
					return function_exists( 'rocket_clean_domain' );
				},
				'purge'  => static function () {
					rocket_clean_domain();
				},
			),
			array(
				'name'   => 'W3 Total Cache',
				'active' => static function () {
					return function_exists( 'w3tc_flush_all' );
				},
				'purge'  => static function () {
					w3tc_flush_all();
				},
			),
			array(
				'name'   => 'WP Super Cache',
				'active' => static function () {
					return function_exists( 'wp_cache_clear_cache' );
				},
				'purge'  => static function () {
					wp_cache_clear_cache();
				},
			),
			array(
				'name'   => 'WP Fastest Cache',
				'active' => static function () {
					return class_exists( 'WpFastestCache' );
				},
				'purge'  => static function () {
					do_action( 'wpfc_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the cache plugin's own public hook.
				},
			),
			array(
				'name'   => 'SiteGround Optimizer',
				'active' => static function () {
					return function_exists( 'sg_cachepress_purge_cache' );
				},
				'purge'  => static function () {
					sg_cachepress_purge_cache();
				},
			),
			array(
				'name'   => 'Autoptimize',
				'active' => static function () {
					return class_exists( 'autoptimizeCache' ) && method_exists( 'autoptimizeCache', 'clearall' );
				},
				'purge'  => static function () {
					\autoptimizeCache::clearall();
				},
			),
			array(
				'name'   => 'Breeze',
				'active' => static function () {
					return defined( 'BREEZE_VERSION' );
				},
				'purge'  => static function () {
					do_action( 'breeze_clear_all_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the cache plugin's own public hook.
				},
			),
			array(
				'name'   => 'Cache Enabler',
				'active' => static function () {
					return class_exists( 'Cache_Enabler' );
				},
				'purge'  => static function () {
					do_action( 'cache_enabler_clear_complete_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the cache plugin's own public hook.
				},
			),
			array(
				'name'   => 'Hummingbird',
				'active' => static function () {
					return defined( 'WPHB_VERSION' );
				},
				'purge'  => static function () {
					do_action( 'wphb_clear_page_cache' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the cache plugin's own public hook.
				},
			),
			array(
				'name'   => 'Nginx Helper',
				'active' => static function () {
					return defined( 'NGINX_HELPER_BASEPATH' );
				},
				'purge'  => static function () {
					do_action( 'rt_nginx_helper_purge_all' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- the cache plugin's own public hook.
				},
			),
			array(
				// Official Cloudflare plugin: clears the Cloudflare cache when its APO or "cache by device" is on.
				'name'   => 'Cloudflare',
				'active' => static function () {
					return defined( 'CLOUDFLARE_PLUGIN_DIR' ) && ( class_exists( '\Cloudflare\APO\WordPress\Hooks' ) || class_exists( '\CF\WordPress\Hooks' ) );
				},
				'purge'  => static function () {
					$hooks = isset( $GLOBALS['cloudflareHooks'] ) && is_object( $GLOBALS['cloudflareHooks'] ) ? $GLOBALS['cloudflareHooks'] : null;
					if ( null === $hooks ) {
						$class = class_exists( '\Cloudflare\APO\WordPress\Hooks' ) ? '\Cloudflare\APO\WordPress\Hooks' : '\CF\WordPress\Hooks';
						$hooks = new $class();
					}
					if ( method_exists( $hooks, 'purgeCacheEverything' ) ) {
						$hooks->purgeCacheEverything();
					}
				},
			),
		);
	}

	/**
	 * Load the live home page like a visitor and tell whether it carries the chat.
	 *
	 * @return array{status:string,cache:string,at:int,error:string}
	 */
	public static function check_home() {
		$url   = home_url( '/' );
		$args  = array(
			'timeout'     => 20,
			'redirection' => 3,
			'headers'     => array( 'Accept' => 'text/html' ),
		);
		$plain = wp_remote_get( $url, $args );
		if ( is_wp_error( $plain ) || 200 !== (int) wp_remote_retrieve_response_code( $plain ) ) {
			$result = array(
				'status' => 'failed',
				'cache'  => '',
				'at'     => time(),
				'error'  => is_wp_error( $plain ) ? $plain->get_error_message() : 'HTTP ' . (int) wp_remote_retrieve_response_code( $plain ),
			);
			update_option( self::CHECK_OPTION, $result, false );
			return $result;
		}
		$has_plain = self::has_chat( (string) wp_remote_retrieve_body( $plain ) );
		$has_fresh = $has_plain;
		if ( ! $has_plain ) {
			// A new address skips the saved copy: tells "old copy in a cache" apart from "the plugin prints nothing".
			$fresh     = wp_remote_get( add_query_arg( 'hplc_check', (string) wp_rand( 100000, 999999 ), $url ), $args );
			$has_fresh = ! is_wp_error( $fresh ) && self::has_chat( (string) wp_remote_retrieve_body( $fresh ) );
		}
		$result = array(
			'status' => self::verdict( $has_plain, $has_fresh ),
			'cache'  => self::cache_headers( wp_remote_retrieve_headers( $plain ) ),
			'at'     => time(),
			'error'  => '',
		);
		update_option( self::CHECK_OPTION, $result, false );
		return $result;
	}

	/**
	 * Does this HTML carry the chat tag.
	 *
	 * @param string $html Page HTML.
	 * @return bool
	 */
	public static function has_chat( $html ) {
		return false !== strpos( $html, self::MARKER );
	}

	/**
	 * Outcome of a home page check.
	 *
	 * @param bool $has_plain The normal address carries the chat.
	 * @param bool $has_fresh A never-cached address carries the chat.
	 * @return string ok | stale_cache | not_printed
	 */
	public static function verdict( $has_plain, $has_fresh ) {
		if ( $has_plain ) {
			return 'ok';
		}
		return $has_fresh ? 'stale_cache' : 'not_printed';
	}

	/**
	 * Short summary of the cache headers ("Cloudflare: HIT, LiteSpeed: hit, age 6904 s").
	 *
	 * @param mixed $headers Response headers (array or Requests dictionary).
	 * @return string
	 */
	public static function cache_headers( $headers ) {
		$get   = static function ( $name ) use ( $headers ) {
			if ( is_array( $headers ) ) {
				$headers = array_change_key_case( $headers, CASE_LOWER );
				return isset( $headers[ $name ] ) ? (string) ( is_array( $headers[ $name ] ) ? reset( $headers[ $name ] ) : $headers[ $name ] ) : '';
			}
			return is_object( $headers ) && isset( $headers[ $name ] ) ? (string) $headers[ $name ] : '';
		};
		$parts = array();
		foreach ( array(
			'cf-cache-status'   => 'Cloudflare',
			'x-litespeed-cache' => 'LiteSpeed',
			'x-proxy-cache'     => 'Proxy',
			'x-cache'           => 'Cache',
		) as $name => $label ) {
			$v = sanitize_text_field( $get( $name ) );
			if ( '' !== $v ) {
				$parts[] = $label . ': ' . substr( $v, 0, 20 );
			}
		}
		$age = (int) $get( 'age' );
		if ( $age > 0 ) {
			/* translators: %s: how long ago, e.g. "2 hours". */
			$parts[] = sprintf( __( 'saved %s ago', 'hupuna-live-chat' ), human_time_diff( time() - $age, time() ) );
		}
		return implode( ', ', $parts );
	}

	/**
	 * Last check result, or null.
	 *
	 * @return array{status:string,cache:string,at:int,error:string}|null
	 */
	public static function last_check() {
		$r = get_option( self::CHECK_OPTION );
		return is_array( $r ) && isset( $r['status'] ) ? $r : null;
	}
}
