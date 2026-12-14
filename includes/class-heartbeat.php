<?php
/**
 * Twice-daily signed heartbeat so Care can show plugin/WP versions — only after an explicit connect.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Heartbeat cron.
 */
class Heartbeat {

	const HOOK = 'hplc_heartbeat';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( self::HOOK, array( __CLASS__, 'run' ) );
	}

	/**
	 * Schedule (idempotent).
	 *
	 * @return void
	 */
	public static function schedule() {
		if ( ! wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, 'twicedaily', self::HOOK );
		}
	}

	/**
	 * Remove every scheduled run.
	 *
	 * @return void
	 */
	public static function unschedule() {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * Send one heartbeat. Stops itself when the site is not connected by code.
	 *
	 * @return array{ok:bool,code?:string}
	 */
	public static function run() {
		$s      = Options::get();
		$conn   = Options::connection();
		$secret = Connection::secret();
		if ( '' === $s['site_key'] || '' === $s['api_base'] || ! isset( $conn['mode'] ) || 'code' !== $conn['mode'] || '' === $secret ) {
			self::unschedule();
			return array(
				'ok'   => false,
				'code' => 'NOT_CONNECTED',
			);
		}
		$r = ( new Api_Client( $s['api_base'] ) )->heartbeat( $s['site_key'], $secret );

		$conn['last_heartbeat']        = time();
		$conn['last_heartbeat_status'] = $r['ok'] ? 'ok' : (string) $r['code'];
		Options::save_connection( $conn );

		// Texts + knowledge that could not reach Care when saved: try again while Care answers.
		if ( $r['ok'] && Content::needs_retry() ) {
			Content::sync();
		}

		return $r['ok'] ? array( 'ok' => true ) : array(
			'ok'   => false,
			'code' => (string) $r['code'],
		);
	}
}
