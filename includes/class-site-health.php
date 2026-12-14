<?php
/**
 * Tools → Site Health: a connection test and a debug section (no secrets).
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Site Health integration.
 */
class Site_Health {

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_filter( 'site_status_tests', array( __CLASS__, 'tests' ) );
		add_filter( 'debug_information', array( __CLASS__, 'debug' ) );
	}

	/**
	 * Add our direct test.
	 *
	 * @param array $tests Tests.
	 * @return array
	 */
	public static function tests( $tests ) {
		$tests['direct']['hupuna_live_chat'] = array(
			'label' => __( 'Hupuna Live Chat connection', 'hupuna-live-chat' ),
			'test'  => array( __CLASS__, 'status' ),
		);
		return $tests;
	}

	/**
	 * Test result built from saved state only (no network call on every Site Health visit).
	 *
	 * @return array
	 */
	public static function status() {
		$s    = Options::get();
		$conn = Options::connection();
		$base = array(
			'badge'       => array(
				'label' => __( 'Hupuna Live Chat', 'hupuna-live-chat' ),
				'color' => 'blue',
			),
			'actions'     => sprintf(
				'<p><a href="%s">%s</a></p>',
				esc_url( Admin::page_url() ),
				esc_html__( 'Open Hupuna Live Chat settings', 'hupuna-live-chat' )
			),
			'test'        => 'hupuna_live_chat',
			'description' => '',
		);
		if ( ! Options::is_connected() ) {
			return array_merge(
				$base,
				array(
					'status'      => 'recommended',
					'label'       => __( 'Hupuna Live Chat is not connected', 'hupuna-live-chat' ),
					'description' => '<p>' . esc_html__( 'The chat does not appear on your website until you connect it to Hupuna Care.', 'hupuna-live-chat' ) . '</p>',
				)
			);
		}
		if ( empty( $s['enabled'] ) ) {
			return array_merge(
				$base,
				array(
					'status'      => 'recommended',
					'label'       => __( 'Hupuna Live Chat is turned off', 'hupuna-live-chat' ),
					'description' => '<p>' . esc_html__( 'The site is connected but the chat is hidden on every page.', 'hupuna-live-chat' ) . '</p>',
				)
			);
		}
		$last = isset( $conn['last_heartbeat_status'] ) ? (string) $conn['last_heartbeat_status'] : '';
		if ( '' !== $last && 'ok' !== $last ) {
			return array_merge(
				$base,
				array(
					'status'      => 'critical',
					'label'       => __( 'Hupuna Live Chat could not reach Hupuna Care', 'hupuna-live-chat' ),
					'description' => '<p>' . esc_html( Api_Client::message_for( $last ) ) . '</p>',
				)
			);
		}
		return array_merge(
			$base,
			array(
				'status'      => 'good',
				'label'       => __( 'Hupuna Live Chat is connected', 'hupuna-live-chat' ),
				'description' => '<p>' . esc_html__( 'The chat is shown on your website according to your display rules.', 'hupuna-live-chat' ) . '</p>',
			)
		);
	}

	/**
	 * Debug information (site key masked, secret never shown).
	 *
	 * @param array $info Info.
	 * @return array
	 */
	public static function debug( $info ) {
		$s    = Options::get();
		$conn = Options::connection();
		$last = isset( $conn['last_heartbeat'] ) ? (int) $conn['last_heartbeat'] : 0;

		$info['hupuna-live-chat'] = array(
			'label'  => __( 'Hupuna Live Chat', 'hupuna-live-chat' ),
			'fields' => array(
				'version'   => array(
					'label' => __( 'Version', 'hupuna-live-chat' ),
					'value' => HPLC_VERSION,
				),
				'api_base'  => array(
					'label' => __( 'Hupuna Care address', 'hupuna-live-chat' ),
					'value' => '' === $s['api_base'] ? __( '(not set)', 'hupuna-live-chat' ) : $s['api_base'],
				),
				'mode'      => array(
					'label' => __( 'Connection', 'hupuna-live-chat' ),
					'value' => isset( $conn['mode'] ) ? (string) $conn['mode'] : __( 'not connected', 'hupuna-live-chat' ),
				),
				'site_key'  => array(
					'label'   => __( 'Site key', 'hupuna-live-chat' ),
					'value'   => self::mask( $s['site_key'] ),
					'private' => true,
				),
				'enabled'   => array(
					'label' => __( 'Chat shown', 'hupuna-live-chat' ),
					'value' => $s['enabled'] ? __( 'Yes', 'hupuna-live-chat' ) : __( 'No', 'hupuna-live-chat' ),
				),
				'heartbeat' => array(
					'label' => __( 'Last heartbeat', 'hupuna-live-chat' ),
					'value' => $last ? gmdate( 'Y-m-d H:i', $last ) . ' UTC (' . ( isset( $conn['last_heartbeat_status'] ) ? $conn['last_heartbeat_status'] : '' ) . ')' : __( 'never', 'hupuna-live-chat' ),
				),
			),
		);
		return $info;
	}

	/**
	 * "hpk_abcd…wxyz".
	 *
	 * @param string $key Key.
	 * @return string
	 */
	public static function mask( $key ) {
		$key = (string) $key;
		return strlen( $key ) < 12 ? ( '' === $key ? '' : '****' ) : substr( $key, 0, 8 ) . '…' . substr( $key, -4 );
	}
}
