<?php
/**
 * Page / product context handed to the widget (HupunaChat.setContext).
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Context builder. Only public page data — never user or order data.
 */
class Context {

	/**
	 * Context for the current request.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return array<string,mixed>
	 */
	public static function current( array $settings ) {
		$ctx = array(
			'page' => array(
				'url'   => self::current_url(),
				'title' => self::plain_text( (string) wp_get_document_title(), 200 ),
				'type'  => Display_Rules::page_type(),
			),
		);
		if ( ! empty( $settings['product_context'] ) ) {
			$product = self::product();
			if ( $product ) {
				$ctx['product'] = $product;
			}
		}
		/**
		 * Filter the context sent to the chat (page and product only; no personal data).
		 *
		 * @param array $ctx Context.
		 */
		$ctx = apply_filters( 'hplc_context', $ctx );
		return is_array( $ctx ) ? $ctx : array();
	}

	/**
	 * WooCommerce product on a single product page.
	 *
	 * @return array<string,string>|null
	 */
	public static function product() {
		if ( ! function_exists( 'is_product' ) || ! is_product() || ! function_exists( 'wc_get_product' ) ) {
			return null;
		}
		$product = wc_get_product( get_queried_object_id() );
		if ( ! $product ) {
			return null;
		}
		$out   = array(
			'name' => self::plain_text( (string) $product->get_name(), 200 ),
			'url'  => (string) get_permalink( $product->get_id() ),
		);
		$price = function_exists( 'wc_get_price_to_display' ) ? wc_get_price_to_display( $product ) : $product->get_price();
		if ( '' !== (string) $price ) {
			$out['price'] = (string) $price;
			if ( function_exists( 'get_woocommerce_currency' ) ) {
				$out['currency'] = (string) get_woocommerce_currency();
			}
		}
		return $out;
	}

	/**
	 * Current URL without the query string (may hold tokens).
	 *
	 * @return string
	 */
	private static function current_url() {
		$path = (string) strtok( Display_Rules::request_path(), '?' );
		return self::clip( esc_url_raw( Api_Client::home_origin() . $path ), 500 );
	}

	/**
	 * Visible text: tags removed, entities decoded ("&#8211;" → "–"), spaces collapsed, cut to N characters.
	 * Output is JSON-encoded later, never printed as HTML.
	 *
	 * @param string $s Text or HTML.
	 * @param int    $n Max length.
	 * @return string
	 */
	public static function plain_text( $s, $n ) {
		$s = html_entity_decode( wp_strip_all_tags( $s ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return self::clip( trim( (string) preg_replace( '/\s+/u', ' ', $s ) ), $n );
	}

	/**
	 * Cut a string to N characters.
	 *
	 * @param string $s String.
	 * @param int    $n Max length.
	 * @return string
	 */
	private static function clip( $s, $n ) {
		return function_exists( 'mb_substr' ) ? mb_substr( $s, 0, $n ) : substr( $s, 0, $n );
	}
}
