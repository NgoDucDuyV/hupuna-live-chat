<?php
/**
 * Connect / disconnect / check — used by the settings page and WP-CLI.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Connection workflow.
 */
class Connection {

	/**
	 * Connect with a one-time code from Hupuna Care.
	 *
	 * @param string $api_base Care address (raw).
	 * @param string $code     Connect code (raw).
	 * @return array{ok:bool,message:string}
	 */
	public static function connect_with_code( $api_base, $code ) {
		$base = Options::sanitize_api_base( (string) $api_base );
		if ( '' === $base ) {
			return self::fail( __( 'The Hupuna Care address must be a valid https:// address.', 'hupuna-live-chat' ) );
		}
		$code = strtoupper( trim( (string) $code ) );
		if ( ! preg_match( Options::CONNECT_CODE_PATTERN, $code ) ) {
			return self::fail( __( 'The connect code looks like HPC-XXXX-XXXX.', 'hupuna-live-chat' ) );
		}
		$r = ( new Api_Client( $base ) )->connect( $code );
		if ( ! $r['ok'] ) {
			return self::fail( $r['message'] );
		}
		$key    = isset( $r['data']['siteKey'] ) ? (string) $r['data']['siteKey'] : '';
		$secret = isset( $r['data']['siteSecret'] ) ? (string) $r['data']['siteSecret'] : '';
		if ( ! preg_match( Options::SITE_KEY_PATTERN, $key ) || strlen( $secret ) < 32 ) {
			return self::fail( Api_Client::message_for( 'UNEXPECTED_RESPONSE' ) );
		}
		Options::update(
			array(
				'api_base' => $base,
				'site_key' => $key,
			)
		);
		Options::save_connection(
			array(
				'mode'         => 'code',
				'site_name'    => isset( $r['data']['siteName'] ) ? sanitize_text_field( (string) $r['data']['siteName'] ) : '',
				'secret'       => Crypto::encrypt( $secret ),
				'connected_at' => time(),
				'reconnected'  => ! empty( $r['data']['reconnected'] ),
			)
		);
		Heartbeat::schedule();
		// Texts + knowledge written before connecting (or kept from an earlier connection) go to Care now.
		if ( Content::has_content( Content::get() ) ) {
			Content::sync();
		}
		return array(
			'ok'      => true,
			'message' => ! empty( $r['data']['reconnected'] )
				? __( 'Reconnected. This website keeps its previous conversations in Hupuna Care.', 'hupuna-live-chat' )
				: __( 'Connected. The chat is now live on your website.', 'hupuna-live-chat' ),
		);
	}

	/**
	 * Manual mode: paste a site key (for hosts that block outgoing requests). No heartbeat.
	 *
	 * @param string $api_base Care address (raw).
	 * @param string $site_key Site key (raw).
	 * @return array{ok:bool,message:string}
	 */
	public static function connect_manually( $api_base, $site_key ) {
		$base = Options::sanitize_api_base( (string) $api_base );
		if ( '' === $base ) {
			return self::fail( __( 'The Hupuna Care address must be a valid https:// address.', 'hupuna-live-chat' ) );
		}
		$site_key = trim( (string) $site_key );
		if ( ! preg_match( Options::SITE_KEY_PATTERN, $site_key ) ) {
			return self::fail( __( 'The site key looks like hpk_ followed by 24 characters.', 'hupuna-live-chat' ) );
		}
		Heartbeat::unschedule();
		Options::update(
			array(
				'api_base' => $base,
				'site_key' => $site_key,
			)
		);
		Options::save_connection(
			array(
				'mode'         => 'manual',
				'connected_at' => time(),
			)
		);
		return array(
			'ok'      => true,
			'message' => __( 'Site key saved. Use "Check connection" to confirm it works from this website.', 'hupuna-live-chat' ),
		);
	}

	/**
	 * Forget the keys and stop all calls to Care.
	 *
	 * @return array{ok:bool,message:string}
	 */
	public static function disconnect() {
		Heartbeat::unschedule();
		Options::update( array( 'site_key' => '' ) );
		delete_option( Options::CONNECTION );
		return array(
			'ok'      => true,
			'message' => __( 'Disconnected. The chat no longer appears and the plugin stops contacting Hupuna Care.', 'hupuna-live-chat' ),
		);
	}

	/**
	 * Same check the widget does: is this site key valid from this website's address.
	 *
	 * @return array{ok:bool,message:string}
	 */
	public static function check() {
		$s = Options::get();
		if ( '' === $s['site_key'] || '' === $s['api_base'] ) {
			return self::fail( __( 'Not connected yet.', 'hupuna-live-chat' ) );
		}
		$r = ( new Api_Client( $s['api_base'] ) )->check( $s['site_key'] );
		if ( ! $r['ok'] ) {
			return self::fail( $r['message'] );
		}
		$name = isset( $r['data']['siteName'] ) ? sanitize_text_field( (string) $r['data']['siteName'] ) : '';
		return array(
			'ok'      => true,
			/* translators: %s: website name in Hupuna Care. */
			'message' => sprintf( __( 'Working. Hupuna Care recognises this website as "%s".', 'hupuna-live-chat' ), $name ),
		);
	}

	/**
	 * Decrypted site secret ('' for manual mode or unreadable).
	 *
	 * @return string
	 */
	public static function secret() {
		$c = Options::connection();
		return isset( $c['secret'] ) ? Crypto::decrypt( (string) $c['secret'] ) : '';
	}

	/**
	 * Failure result.
	 *
	 * @param string $message Message.
	 * @return array{ok:bool,message:string}
	 */
	private static function fail( $message ) {
		return array(
			'ok'      => false,
			'message' => (string) $message,
		);
	}
}
