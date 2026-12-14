<?php
/**
 * Server-to-server calls from WordPress to Hupuna Care (never from the visitor's browser).
 *
 * - HTTPS only, certificate verified, 10 s timeout; wp_safe_remote_* (blocks private networks)
 *   unless a local development Care is explicitly allowed (HPLC_ALLOW_LOCAL_API).
 * - Heartbeat is HMAC signed: X-HPLC-Signature = hmac_sha256( key = sha256(siteSecret), "<ts>.<body>" ).
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Care API client.
 */
class Api_Client {

	const PREFIX  = '/api/public/v1/web-chat';
	const TIMEOUT = 10;

	/**
	 * Care address (origin).
	 *
	 * @var string
	 */
	private $api_base;

	/**
	 * Constructor.
	 *
	 * @param string $api_base Care origin.
	 */
	public function __construct( $api_base ) {
		$this->api_base = rtrim( (string) $api_base, '/' );
	}

	/**
	 * Exchange a one-time connect code for siteKey + siteSecret.
	 *
	 * @param string $code Connect code (HPC-XXXX-XXXX).
	 * @return array{ok:bool,data?:array,code?:string,message?:string}
	 */
	public function connect( $code ) {
		return $this->request(
			'POST',
			'/connect',
			array_merge( array( 'code' => strtoupper( trim( (string) $code ) ) ), self::environment(), array( 'siteName' => self::site_name() ) )
		);
	}

	/**
	 * Check that this site key works from this website's address (same check the widget does).
	 *
	 * @param string $site_key Site key.
	 * @return array{ok:bool,data?:array,code?:string,message?:string}
	 */
	public function check( $site_key ) {
		return $this->request( 'GET', '/config?siteKey=' . rawurlencode( $site_key ), null, array( 'Origin' => self::home_origin() ) );
	}

	/**
	 * Signed heartbeat (only after the admin connected the site — WordPress.org guideline 7).
	 *
	 * @param string $site_key    Site key.
	 * @param string $site_secret Site secret (plain).
	 * @param int    $now         Unix time (tests).
	 * @return array{ok:bool,data?:array,code?:string,message?:string}
	 */
	public function heartbeat( $site_key, $site_secret, $now = 0 ) {
		$body = wp_json_encode( self::environment() );
		$ts   = (string) ( $now ? $now : time() );
		return $this->request(
			'POST',
			'/heartbeat',
			$body,
			array(
				'X-HPLC-Site'      => $site_key,
				'X-HPLC-Timestamp' => $ts,
				'X-HPLC-Signature' => self::sign( $site_secret, $ts, $body ),
			)
		);
	}

	/**
	 * Signed upload of this website's texts + assistant knowledge (Content::payload()).
	 * UTF-8 kept unescaped so 12 000 Vietnamese characters stay well under Care's 64 KB body limit.
	 *
	 * @param string              $site_key    Site key.
	 * @param string              $site_secret Site secret (plain).
	 * @param array<string,mixed> $payload     Body.
	 * @param int                 $ts          Unix time (always newer than the last send).
	 * @return array{ok:bool,data?:array,code?:string,message?:string}
	 */
	public function site_settings( $site_key, $site_secret, array $payload, $ts ) {
		$body = wp_json_encode( $payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		$ts   = (string) (int) $ts;
		return $this->request(
			'POST',
			'/site-settings',
			(string) $body,
			array(
				'X-HPLC-Site'      => $site_key,
				'X-HPLC-Timestamp' => $ts,
				'X-HPLC-Signature' => self::sign( $site_secret, $ts, (string) $body ),
			)
		);
	}

	/**
	 * HMAC signature, identical to Care's signHeartbeat().
	 *
	 * @param string $secret Site secret.
	 * @param string $ts     Unix seconds as string.
	 * @param string $body   Raw JSON body.
	 * @return string Hex.
	 */
	public static function sign( $secret, $ts, $body ) {
		return hash_hmac( 'sha256', $ts . '.' . $body, hash( 'sha256', (string) $secret ) );
	}

	/**
	 * Versions Care shows on the site page (no visitor or user data).
	 *
	 * @return array<string,mixed>
	 */
	public static function environment() {
		return array(
			'homeUrl'       => home_url( '/' ),
			'wpVersion'     => (string) get_bloginfo( 'version' ),
			'phpVersion'    => PHP_VERSION,
			'pluginVersion' => HPLC_VERSION,
			'isMultisite'   => is_multisite(),
		);
	}

	/**
	 * Site name trimmed to Care's limit.
	 *
	 * @return string
	 */
	private static function site_name() {
		$name = trim( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) );
		$name = function_exists( 'mb_substr' ) ? mb_substr( $name, 0, 100 ) : substr( $name, 0, 100 );
		return '' === $name ? (string) wp_parse_url( home_url(), PHP_URL_HOST ) : $name;
	}

	/**
	 * Origin of this website.
	 *
	 * @return string
	 */
	public static function home_origin() {
		$p    = wp_parse_url( home_url() );
		$port = isset( $p['port'] ) ? ':' . $p['port'] : '';
		return ( isset( $p['scheme'] ) ? $p['scheme'] : 'https' ) . '://' . ( isset( $p['host'] ) ? $p['host'] : '' ) . $port;
	}

	/**
	 * Send a request and normalise the Care envelope.
	 *
	 * @param string               $method  Method.
	 * @param string               $path    Path after the prefix.
	 * @param array|string|null    $body    Body (array → JSON).
	 * @param array<string,string> $headers Extra headers.
	 * @return array{ok:bool,data?:array,code?:string,message?:string,status?:int}
	 */
	private function request( $method, $path, $body = null, array $headers = array() ) {
		if ( '' === $this->api_base ) {
			return array(
				'ok'      => false,
				'code'    => 'NO_API_BASE',
				'message' => __( 'Enter the Hupuna Care address first.', 'hupuna-live-chat' ),
			);
		}
		$args = array(
			'method'      => $method,
			'timeout'     => self::TIMEOUT,
			'redirection' => 0,
			'sslverify'   => true,
			'headers'     => array_merge( array( 'Accept' => 'application/json' ), $headers ),
		);
		if ( null !== $body ) {
			$args['headers']['Content-Type'] = 'application/json';
			$args['body']                    = is_string( $body ) ? $body : wp_json_encode( $body );
		}
		$url      = $this->api_base . self::PREFIX . $path;
		$host     = (string) wp_parse_url( $url, PHP_URL_HOST );
		$response = Options::is_local_host( $host ) && Options::allow_local()
			? wp_remote_request( $url, $args )
			: wp_safe_remote_request( $url, $args );

		return self::parse( $response );
	}

	/**
	 * Care envelope → result. Public for tests.
	 *
	 * @param array|\WP_Error $response wp_remote_* result.
	 * @return array{ok:bool,data?:array,code?:string,message?:string,status?:int}
	 */
	public static function parse( $response ) {
		if ( is_wp_error( $response ) ) {
			return array(
				'ok'      => false,
				'code'    => 'NETWORK',
				'message' => __( 'Could not reach Hupuna Care. Check the address, the SSL certificate and that your host allows outgoing HTTPS requests.', 'hupuna-live-chat' ),
			);
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$json   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( $status >= 200 && $status < 300 && is_array( $json ) && ! empty( $json['success'] ) ) {
			return array(
				'ok'     => true,
				'status' => $status,
				'data'   => isset( $json['data'] ) && is_array( $json['data'] ) ? $json['data'] : array(),
			);
		}
		$code = is_array( $json ) && isset( $json['errorCode'] ) && is_string( $json['errorCode'] ) ? $json['errorCode'] : ( $status >= 500 || 0 === $status ? 'SERVER_ERROR' : 'UNEXPECTED_RESPONSE' );
		return array(
			'ok'      => false,
			'status'  => $status,
			'code'    => $code,
			'message' => self::message_for( $code ),
		);
	}

	/**
	 * Admin-facing explanation for each Care error code (what happened + what to do).
	 *
	 * @param string $code Error code.
	 * @return string
	 */
	public static function message_for( $code ) {
		switch ( $code ) {
			case 'CONNECT_CODE_INVALID':
				return __( 'The connect code is wrong, expired or used up. Create a new connect code in Hupuna Care.', 'hupuna-live-chat' );
			case 'SITE_NOT_FOUND':
				return __( 'Hupuna Care does not know this site key. Copy it again from Hupuna Care or reconnect with a new code.', 'hupuna-live-chat' );
			case 'ORIGIN_NOT_ALLOWED':
				return __( 'This website address is not in the allowed domains of the site in Hupuna Care. Add it there, then check again.', 'hupuna-live-chat' );
			case 'SERVICE_UNAVAILABLE':
				return __( 'Web chat is currently turned off in Hupuna Care.', 'hupuna-live-chat' );
			case 'RATE_LIMIT_EXCEEDED':
				return __( 'Too many attempts. Wait a few minutes and try again.', 'hupuna-live-chat' );
			case 'VALIDATION_FAILED':
				return __( 'Hupuna Care rejected the data sent by the plugin. Update the plugin to the latest version.', 'hupuna-live-chat' );
			case 'UNAUTHORIZED':
				return __( 'The site secret is no longer valid (the key was rotated in Hupuna Care). Open "Change connection" on the Connection tab and connect with a new code.', 'hupuna-live-chat' );
			case 'SERVER_ERROR':
				return __( 'Hupuna Care had a temporary error. Try again in a few minutes.', 'hupuna-live-chat' );
			default:
				return __( 'Unexpected answer from the Hupuna Care address. Check that the address is correct.', 'hupuna-live-chat' );
		}
	}
}
