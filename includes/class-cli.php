<?php
/**
 * WP-CLI: wp hupuna-chat connect|status|test|disconnect — for agencies managing many sites.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Manage the Hupuna Live Chat connection.
 */
class Cli {

	/**
	 * Connect this site with a connect code.
	 *
	 * ## OPTIONS
	 *
	 * <code>
	 * : Connect code from Hupuna Care (HPC-XXXX-XXXX).
	 *
	 * [--api-base=<url>]
	 * : Hupuna Care address. Defaults to the saved one.
	 *
	 * ## EXAMPLES
	 *
	 *     wp hupuna-chat connect HPC-ABCD-EFGH --api-base=https://care.example.com
	 *
	 * @param array $args       Positional.
	 * @param array $assoc_args Named.
	 * @return void
	 */
	public function connect( $args, $assoc_args ) {
		$s    = Options::get();
		$base = isset( $assoc_args['api-base'] ) ? (string) $assoc_args['api-base'] : $s['api_base'];
		self::out( Connection::connect_with_code( $base, (string) $args[0] ) );
	}

	/**
	 * Show the connection status (no secrets).
	 *
	 * @return void
	 */
	public function status() {
		$s    = Options::get();
		$conn = Options::connection();
		$rows = array(
			array(
				'field' => 'connected',
				'value' => Options::is_connected() ? 'yes' : 'no',
			),
			array(
				'field' => 'mode',
				'value' => isset( $conn['mode'] ) ? (string) $conn['mode'] : '',
			),
			array(
				'field' => 'api_base',
				'value' => $s['api_base'],
			),
			array(
				'field' => 'site_key',
				'value' => Site_Health::mask( $s['site_key'] ),
			),
			array(
				'field' => 'enabled',
				'value' => $s['enabled'] ? 'yes' : 'no',
			),
			array(
				'field' => 'last_heartbeat',
				'value' => empty( $conn['last_heartbeat'] ) ? '' : gmdate( 'c', (int) $conn['last_heartbeat'] ) . ' ' . ( isset( $conn['last_heartbeat_status'] ) ? $conn['last_heartbeat_status'] : '' ),
			),
		);
		\WP_CLI\Utils\format_items( 'table', $rows, array( 'field', 'value' ) );
	}

	/**
	 * Check that Hupuna Care accepts this site key from this website's address.
	 *
	 * @return void
	 */
	public function test() {
		self::out( Connection::check() );
	}

	/**
	 * Forget the keys and stop all calls to Hupuna Care.
	 *
	 * @return void
	 */
	public function disconnect() {
		self::out( Connection::disconnect() );
	}

	/**
	 * Print a result.
	 *
	 * @param array{ok:bool,message:string} $r Result.
	 * @return void
	 */
	private static function out( array $r ) {
		if ( $r['ok'] ) {
			\WP_CLI::success( $r['message'] );
			return;
		}
		\WP_CLI::error( $r['message'] );
	}
}
