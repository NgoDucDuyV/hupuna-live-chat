<?php
/**
 * Should the chat render on this request. Pure logic (tested without WordPress).
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Display rules.
 */
class Display_Rules {

	/**
	 * Decide.
	 *
	 * @param array<string,mixed> $s   Settings (Options::get()).
	 * @param array<string,mixed> $req { is_admin_user: bool, page_type: string, path: string }.
	 * @return bool
	 */
	public static function should_render( array $s, array $req ) {
		if ( empty( $s['enabled'] ) || empty( $s['site_key'] ) || empty( $s['api_base'] ) ) {
			return false;
		}
		if ( ! empty( $s['hide_for_admins'] ) && ! empty( $req['is_admin_user'] ) ) {
			return false;
		}
		$type = isset( $req['page_type'] ) ? (string) $req['page_type'] : 'other';
		if ( in_array( $type, (array) $s['hide_on'], true ) ) {
			return false;
		}
		$path = isset( $req['path'] ) ? (string) $req['path'] : '/';
		return ! self::url_excluded( $path, (string) $s['exclude_urls'] );
	}

	/**
	 * Each line is a pattern for the path (+ query). "*" = anything. Full URLs are reduced to their path.
	 * Examples: "/checkout*", "/blog/*", "*?preview=true", "https://example.com/landing".
	 *
	 * @param string $path     Request path, e.g. "/san-pham/mang-pe?x=1".
	 * @param string $patterns One per line.
	 * @return bool
	 */
	public static function url_excluded( $path, $patterns ) {
		foreach ( preg_split( '/\r\n|\r|\n/', $patterns ) as $line ) {
			$line = trim( (string) $line );
			if ( '' === $line ) {
				continue;
			}
			if ( preg_match( '#^https?://#i', $line ) ) {
				$p     = wp_parse_url( $line );
				$query = isset( $p['query'] ) ? '?' . $p['query'] : '';
				$line  = ( isset( $p['path'] ) ? $p['path'] : '/' ) . $query;
			}
			$line  = rawurldecode( $line );
			$regex = '#^' . str_replace( '\*', '.*', preg_quote( $line, '#' ) ) . '$#i';
			if ( preg_match( $regex, $path ) || preg_match( $regex, rtrim( $path, '/' ) ) || preg_match( $regex, strtok( $path, '?' ) ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Current request → rule input. Needs WordPress conditionals (call at wp_enqueue_scripts).
	 *
	 * @return array<string,mixed>
	 */
	public static function current_request() {
		return array(
			'is_admin_user' => current_user_can( 'manage_options' ),
			'page_type'     => self::page_type(),
			'path'          => self::request_path(),
		);
	}

	/**
	 * Current path + query, percent-decoded (Vietnamese slugs), control characters removed.
	 * Only matched against the admin's patterns or sent through esc_url_raw(); never printed or stored as is.
	 *
	 * @return string
	 */
	public static function request_path() {
		$raw = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		return self::normalize_path( (string) $raw );
	}

	/**
	 * Normalise a raw request URI.
	 *
	 * @param string $raw Raw URI.
	 * @return string
	 */
	public static function normalize_path( $raw ) {
		$path = (string) preg_replace( '/[\x00-\x1F\x7F]+/', '', rawurldecode( (string) $raw ) );
		return '' === $path || '/' !== $path[0] ? '/' . $path : $path;
	}

	/**
	 * Page type of the current request.
	 *
	 * @return string
	 */
	public static function page_type() {
		$woo = function_exists( 'is_woocommerce' );
		if ( $woo && function_exists( 'is_checkout' ) && is_checkout() ) {
			return 'checkout';
		}
		if ( $woo && function_exists( 'is_cart' ) && is_cart() ) {
			return 'cart';
		}
		if ( $woo && function_exists( 'is_account_page' ) && is_account_page() ) {
			return 'account';
		}
		if ( $woo && function_exists( 'is_product' ) && is_product() ) {
			return 'product';
		}
		if ( is_front_page() || is_home() ) {
			return 'front';
		}
		if ( is_search() ) {
			return 'search';
		}
		if ( is_singular( 'post' ) ) {
			return 'post';
		}
		if ( is_page() ) {
			return 'page';
		}
		if ( is_archive() ) {
			return 'archive';
		}
		return 'other';
	}
}
