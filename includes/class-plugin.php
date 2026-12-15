<?php
/**
 * Bootstrap.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin lifecycle.
 */
class Plugin {

	/**
	 * Hook everything.
	 *
	 * @return void
	 */
	public static function boot() {
		add_action( 'init', array( __CLASS__, 'load_textdomain' ) );
		Embed::init();
		Compat::init();
		Cache::init();
		Heartbeat::init();
		Shortcode::init();
		Site_Health::init();
		Privacy::init();
		if ( is_admin() ) {
			Admin::init();
		}
	}

	/**
	 * Bundled translations (languages/, Vietnamese first). Files from translate.wordpress.org in
	 * wp-content/languages/plugins still take precedence.
	 *
	 * @return void
	 */
	public static function load_textdomain() {
		load_plugin_textdomain( 'hupuna-live-chat', false, dirname( plugin_basename( HPLC_FILE ) ) . '/languages' );
	}

	/**
	 * Activation: no network call; resume the heartbeat only if the admin had connected by code before.
	 *
	 * @return void
	 */
	public static function activate() {
		$conn = Options::connection();
		if ( Options::is_connected() && isset( $conn['mode'] ) && 'code' === $conn['mode'] ) {
			Heartbeat::schedule();
		}
	}

	/**
	 * Deactivation: stop the cron, keep the settings.
	 *
	 * @return void
	 */
	public static function deactivate() {
		Heartbeat::unschedule();
	}
}
