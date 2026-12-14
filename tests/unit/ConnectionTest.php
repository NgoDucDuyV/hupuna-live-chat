<?php
/**
 * Connection workflow + heartbeat.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat\Tests;

use Brain\Monkey\Functions;
use Hupuna\LiveChat\Connection;
use Hupuna\LiveChat\Heartbeat;
use Hupuna\LiveChat\Options;

/**
 * Connection tests.
 */
class ConnectionTest extends TestCase {

	const KEY    = 'hpk_abcdefghijklmnopqrstuvwx';
	const SECRET = 'hps_0123456789abcdefghijklmnopqrstuvwxyzABCD';

	/**
	 * Care answers the connect call.
	 *
	 * @param array $data Data.
	 * @return void
	 */
	private function care_returns( array $data ) {
		Functions\expect( 'wp_safe_remote_request' )->once()->andReturn(
			self::response(
				200,
				array(
					'success' => true,
					'data'    => $data,
				)
			)
		);
	}

	/**
	 * Bad input never reaches the network.
	 */
	public function test_rejects_bad_input_without_request() {
		Functions\expect( 'wp_safe_remote_request' )->never();
		$this->assertFalse( Connection::connect_with_code( 'http://care.example.com', 'HPC-ABCD-EFGH' )['ok'] );
		$this->assertFalse( Connection::connect_with_code( 'https://care.example.com', 'HPC-ABCD-EFG1' )['ok'], '1 is not in the alphabet' );
		$this->assertFalse( Connection::connect_with_code( 'https://care.example.com', 'abc' )['ok'] );
		$this->assertFalse( Connection::connect_manually( 'https://care.example.com', 'hpk_short' )['ok'] );
		$this->assertSame( array(), $this->options );
	}

	/**
	 * Success: key saved, secret encrypted in a non-autoloaded option, heartbeat scheduled.
	 */
	public function test_connect_success() {
		$this->care_returns(
			array(
				'siteKey'     => self::KEY,
				'siteSecret'  => self::SECRET,
				'siteName'    => '<b>Vệ tinh 1</b>',
				'reconnected' => false,
			)
		);
		$r = Connection::connect_with_code( 'https://care.example.com/x', 'hpc-abcd-efgh' );
		$this->assertTrue( $r['ok'], $r['message'] );

		$s = Options::get();
		$this->assertSame( self::KEY, $s['site_key'] );
		$this->assertSame( 'https://care.example.com', $s['api_base'] );
		$this->assertTrue( Options::is_connected() );

		$conn = $this->options['hplc_connection'];
		$this->assertSame( 'code', $conn['mode'] );
		$this->assertSame( 'Vệ tinh 1', $conn['site_name'] );
		$this->assertStringNotContainsString( self::SECRET, serialize( $this->options ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
		$this->assertFalse( $this->autoload['hplc_connection'] );
		$this->assertSame( self::SECRET, Connection::secret() );
		$this->assertArrayHasKey( Heartbeat::HOOK, $this->cron );
	}

	/**
	 * Reconnect message differs.
	 */
	public function test_reconnected_message() {
		$this->care_returns(
			array(
				'siteKey'     => self::KEY,
				'siteSecret'  => self::SECRET,
				'reconnected' => true,
			)
		);
		$r = Connection::connect_with_code( 'https://care.example.com', 'HPC-ABCD-EFGH' );
		$this->assertStringContainsString( 'Reconnected', $r['message'] );
	}

	/**
	 * A malformed answer saves nothing.
	 */
	public function test_unexpected_answer_saves_nothing() {
		$this->care_returns(
			array(
				'siteKey'    => 'not-a-key',
				'siteSecret' => 'short',
			)
		);
		$r = Connection::connect_with_code( 'https://care.example.com', 'HPC-ABCD-EFGH' );
		$this->assertFalse( $r['ok'] );
		$this->assertFalse( Options::is_connected() );
		$this->assertArrayNotHasKey( Heartbeat::HOOK, $this->cron );
	}

	/**
	 * Care error code → friendly message, nothing saved.
	 */
	public function test_care_error() {
		Functions\expect( 'wp_safe_remote_request' )->once()->andReturn(
			self::response(
				400,
				array(
					'success'   => false,
					'errorCode' => 'CONNECT_CODE_INVALID',
				)
			)
		);
		$r = Connection::connect_with_code( 'https://care.example.com', 'HPC-ABCD-EFGH' );
		$this->assertFalse( $r['ok'] );
		$this->assertStringContainsString( 'connect code', $r['message'] );
		$this->assertFalse( Options::is_connected() );
	}

	/**
	 * Manual mode: no secret, no heartbeat; disconnect forgets everything.
	 */
	public function test_manual_then_disconnect() {
		$this->cron[ Heartbeat::HOOK ] = 1;
		$r                             = Connection::connect_manually( 'https://care.example.com', self::KEY );
		$this->assertTrue( $r['ok'] );
		$this->assertTrue( Options::is_connected() );
		$this->assertArrayNotHasKey( Heartbeat::HOOK, $this->cron );
		$this->assertSame( '', Connection::secret() );

		Connection::disconnect();
		$this->assertFalse( Options::is_connected() );
		$this->assertArrayNotHasKey( 'hplc_connection', $this->options );
		$this->assertSame( 'https://care.example.com', Options::get()['api_base'], 'address kept for reconnecting' );
	}

	/**
	 * Heartbeat stops itself when not connected by code — no request.
	 */
	public function test_heartbeat_not_connected() {
		Functions\expect( 'wp_safe_remote_request' )->never();
		$this->cron[ Heartbeat::HOOK ] = 1;
		Connection::connect_manually( 'https://care.example.com', self::KEY );
		$this->cron[ Heartbeat::HOOK ] = 1;
		$this->assertSame( 'NOT_CONNECTED', Heartbeat::run()['code'] );
		$this->assertArrayNotHasKey( Heartbeat::HOOK, $this->cron );
	}

	/**
	 * Heartbeat records its result; a rotated secret shows UNAUTHORIZED.
	 */
	public function test_heartbeat_records_status() {
		$this->care_returns(
			array(
				'siteKey'    => self::KEY,
				'siteSecret' => self::SECRET,
			)
		);
		Connection::connect_with_code( 'https://care.example.com', 'HPC-ABCD-EFGH' );

		Functions\expect( 'wp_safe_remote_request' )->once()->andReturn(
			self::response(
				401,
				array(
					'success'   => false,
					'errorCode' => 'UNAUTHORIZED',
				)
			)
		);
		$r = Heartbeat::run();
		$this->assertFalse( $r['ok'] );
		$this->assertSame( 'UNAUTHORIZED', $this->options['hplc_connection']['last_heartbeat_status'] );
		$this->assertTrue( Options::is_connected(), 'never disconnects on its own' );
	}

	/**
	 * Schedule is idempotent.
	 */
	public function test_schedule_idempotent() {
		Heartbeat::schedule();
		$first = $this->cron[ Heartbeat::HOOK ];
		Heartbeat::schedule();
		$this->assertSame( $first, $this->cron[ Heartbeat::HOOK ] );
	}
}
