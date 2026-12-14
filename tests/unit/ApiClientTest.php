<?php
/**
 * Api_Client: Care envelope, error mapping, signed heartbeat, safe HTTP.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat\Tests;

use Brain\Monkey\Functions;
use Hupuna\LiveChat\Api_Client;

/**
 * Api_Client tests.
 */
class ApiClientTest extends TestCase {

	/**
	 * Same vector as Care's plugin-signature-vector.test.ts (PHP ↔ Node must agree).
	 */
	public function test_signature_matches_care_vector() {
		$body = file_get_contents( dirname( __DIR__ ) . '/fixtures/heartbeat-vector-body.json' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$this->assertStringContainsString( 'Vệ tinh 1', $body );
		$this->assertSame(
			'61bffb393b3c0b243b93029b5d173a21920d6345828907b7ec6562922bf54df0',
			Api_Client::sign( 'hps_vector_secret_0123456789abcdefABCDEF', '1765000000', $body )
		);
	}

	/**
	 * Envelope parsing.
	 */
	public function test_parse() {
		$ok = Api_Client::parse(
			self::response(
				200,
				array(
					'success' => true,
					'data'    => array( 'siteKey' => 'k' ),
				)
			)
		);
		$this->assertTrue( $ok['ok'] );
		$this->assertSame( array( 'siteKey' => 'k' ), $ok['data'] );

		$net = Api_Client::parse( new \WP_Error( 'http_request_failed', 'cURL error 60' ) );
		$this->assertSame( 'NETWORK', $net['code'] );
		$this->assertStringNotContainsString( 'cURL', $net['message'] );

		$bad = Api_Client::parse(
			self::response(
				400,
				array(
					'success'   => false,
					'errorCode' => 'CONNECT_CODE_INVALID',
					'message'   => '<b>raw server text</b>',
				)
			)
		);
		$this->assertSame( 'CONNECT_CODE_INVALID', $bad['code'] );
		$this->assertStringNotContainsString( 'raw server text', $bad['message'] );

		$this->assertSame( 'SERVER_ERROR', Api_Client::parse( self::response( 502, '<html>Bad gateway</html>' ) )['code'] );
		$this->assertSame( 'UNEXPECTED_RESPONSE', Api_Client::parse( self::response( 200, '<html>login page</html>' ) )['code'] );
		$this->assertSame( 'UNEXPECTED_RESPONSE', Api_Client::parse( self::response( 301, '' ) )['code'] );
		$this->assertFalse( Api_Client::parse( self::response( 200, array( 'success' => false ) ) )['ok'] );
	}

	/**
	 * Every Care error code has its own explanation; unknown codes get the generic one.
	 */
	public function test_messages() {
		$codes = array( 'CONNECT_CODE_INVALID', 'SITE_NOT_FOUND', 'ORIGIN_NOT_ALLOWED', 'SERVICE_UNAVAILABLE', 'RATE_LIMIT_EXCEEDED', 'VALIDATION_FAILED', 'UNAUTHORIZED', 'SERVER_ERROR' );
		$seen  = array();
		foreach ( $codes as $code ) {
			$seen[] = Api_Client::message_for( $code );
		}
		$this->assertCount( count( $codes ), array_unique( $seen ) );
		$this->assertNotContains( Api_Client::message_for( 'WHATEVER' ), $seen );
	}

	/**
	 * Heartbeat: signed headers over the exact body; safe request, no redirects, TLS verified.
	 */
	public function test_heartbeat_request() {
		$captured = null;
		Functions\expect( 'wp_safe_remote_request' )->once()->andReturnUsing(
			function ( $url, $args ) use ( &$captured ) {
				$captured = array( $url, $args );
				return self::response( 200, array( 'success' => true ) );
			}
		);
		Functions\expect( 'wp_remote_request' )->never();

		$r = ( new Api_Client( 'https://care.example.com/' ) )->heartbeat( 'hpk_x', 'secret-1', 1765000000 );
		$this->assertTrue( $r['ok'] );
		list( $url, $args ) = $captured;
		$this->assertSame( 'https://care.example.com/api/public/v1/web-chat/heartbeat', $url );
		$this->assertSame( 'POST', $args['method'] );
		$this->assertSame( 0, $args['redirection'] );
		$this->assertTrue( $args['sslverify'] );
		$this->assertSame( 'hpk_x', $args['headers']['X-HPLC-Site'] );
		$this->assertSame( '1765000000', $args['headers']['X-HPLC-Timestamp'] );
		$this->assertSame( Api_Client::sign( 'secret-1', '1765000000', $args['body'] ), $args['headers']['X-HPLC-Signature'] );

		$body = json_decode( $args['body'], true );
		$this->assertSame( array( 'homeUrl', 'wpVersion', 'phpVersion', 'pluginVersion', 'isMultisite' ), array_keys( $body ) );
	}

	/**
	 * Connect sends only the code + versions + site name (no user / visitor data).
	 */
	public function test_connect_payload() {
		$captured = null;
		Functions\expect( 'wp_safe_remote_request' )->once()->andReturnUsing(
			function ( $url, $args ) use ( &$captured ) {
				$captured = json_decode( $args['body'], true );
				return self::response( 200, array( 'success' => true ) );
			}
		);
		( new Api_Client( 'https://care.example.com' ) )->connect( ' hpc-abcd-efgh ' );
		$this->assertSame( 'HPC-ABCD-EFGH', $captured['code'] );
		$this->assertSame( 'Vệ tinh 1', $captured['siteName'] );
		$this->assertSame( array( 'code', 'homeUrl', 'wpVersion', 'phpVersion', 'pluginVersion', 'isMultisite', 'siteName' ), array_keys( $captured ) );
	}

	/**
	 * Check sends this website's Origin, like the widget.
	 */
	public function test_check_sends_origin() {
		Functions\expect( 'wp_safe_remote_request' )->once()->andReturnUsing(
			function ( $url, $args ) {
				$this->assertSame( 'https://care.example.com/api/public/v1/web-chat/config?siteKey=hpk_a%2Bb', $url );
				$this->assertSame( 'GET', $args['method'] );
				$this->assertSame( 'https://ve-tinh-1.example.com', $args['headers']['Origin'] );
				$this->assertArrayNotHasKey( 'body', $args );
				return self::response( 200, array( 'success' => true ) );
			}
		);
		( new Api_Client( 'https://care.example.com' ) )->check( 'hpk_a+b' );
	}

	/**
	 * No address → no request.
	 */
	public function test_no_api_base() {
		Functions\expect( 'wp_safe_remote_request' )->never();
		$r = ( new Api_Client( '' ) )->check( 'x' );
		$this->assertSame( 'NO_API_BASE', $r['code'] );
	}

	/**
	 * A localhost address without the dev flag still goes through wp_safe_remote_request (which blocks it).
	 */
	public function test_localhost_uses_safe_request_without_flag() {
		Functions\expect( 'wp_remote_request' )->never();
		Functions\expect( 'wp_safe_remote_request' )->once()->andReturn( new \WP_Error( 'blocked', 'blocked' ) );
		$r = ( new Api_Client( 'http://localhost:3000' ) )->check( 'x' );
		$this->assertSame( 'NETWORK', $r['code'] );
	}
}
