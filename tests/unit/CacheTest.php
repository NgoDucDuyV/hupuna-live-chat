<?php
/**
 * Page caches + home page check, and the "Chat on the website" words.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat\Tests;

use Brain\Monkey\Actions;
use Brain\Monkey\Functions;
use Hupuna\LiveChat\Admin;
use Hupuna\LiveChat\Cache;
use Hupuna\LiveChat\Options;

/**
 * Cache tests.
 */
class CacheTest extends TestCase {

	/**
	 * Connected settings.
	 *
	 * @param array $over Overrides.
	 * @return array
	 */
	private function connected( array $over = array() ) {
		return array_merge(
			Options::defaults(),
			array(
				'api_base' => 'https://care.example.com',
				'site_key' => 'hpk_abcdefghijklmnopqrstuvwx',
			),
			$over
		);
	}

	/**
	 * Page type labels as the settings page passes them.
	 *
	 * @return array
	 */
	private function types() {
		return array(
			'front' => 'Home page',
			'cart'  => 'WooCommerce cart',
		);
	}

	/**
	 * Fake HTTP: the plain home page and the never-cached address answer with these bodies.
	 *
	 * @param string|\WP_Error $plain Body of the plain address (or an error).
	 * @param string           $fresh Body of the address with ?hplc_check=.
	 * @param array            $headers Headers of the plain answer.
	 * @return void
	 */
	private function http( $plain, $fresh = '', array $headers = array() ) {
		Functions\stubs(
			array(
				'add_query_arg'             => static function ( $k, $v, $url ) {
					return $url . '?' . $k . '=' . $v;
				},
				'wp_rand'                   => 123456,
				'human_time_diff'           => '2 hours',
				'wp_remote_retrieve_body'   => static function ( $r ) {
					return $r['body'];
				},
				'wp_remote_retrieve_headers' => static function ( $r ) {
					return $r['headers'];
				},
				'wp_remote_retrieve_response_code' => static function ( $r ) {
					return $r['code'];
				},
			)
		);
		Functions\when( 'wp_remote_get' )->alias(
			static function ( $url ) use ( $plain, $fresh, $headers ) {
				if ( false !== strpos( $url, 'hplc_check=' ) ) {
					return array(
						'code'    => 200,
						'body'    => $fresh,
						'headers' => array(),
					);
				}
				if ( $plain instanceof \WP_Error ) {
					return $plain;
				}
				return array(
					'code'    => 200,
					'body'    => $plain,
					'headers' => $headers,
				);
			}
		);
	}

	/**
	 * Verdicts: chat on the page, old saved copy, or not printed at all.
	 */
	public function test_verdict() {
		$this->assertSame( 'ok', Cache::verdict( true, true ) );
		$this->assertSame( 'ok', Cache::verdict( true, false ) );
		$this->assertSame( 'stale_cache', Cache::verdict( false, true ) );
		$this->assertSame( 'not_printed', Cache::verdict( false, false ) );
		$this->assertTrue( Cache::has_chat( '<script src="https://care.example.com/widget/hupuna-chat.js?ver=1"></script>' ) );
		$this->assertFalse( Cache::has_chat( '<html><body>no chat</body></html>' ) );
	}

	/**
	 * Home page served from an old Cloudflare copy: stale_cache, cache details kept, result stored.
	 */
	public function test_check_home_stale_cache() {
		$this->http(
			'<html>old copy</html>',
			'<html><script src="x/hupuna-chat.js"></script></html>',
			array(
				'CF-Cache-Status' => 'HIT',
				'Age'             => '6904',
			)
		);
		$r = Cache::check_home();
		$this->assertSame( 'stale_cache', $r['status'] );
		$this->assertStringContainsString( 'Cloudflare: HIT', $r['cache'] );
		$this->assertStringContainsString( 'saved 2 hours ago', $r['cache'] );
		$this->assertSame( $r, Cache::last_check() );
		$msg = Admin::home_check_message( $r, $this->connected() );
		$this->assertStringContainsString( 'Clear caches and check again', $msg );
		$this->assertStringContainsString( 'Purge Everything', $msg, 'says where to purge Cloudflare' );
	}

	/**
	 * Home page carries the chat: one request only.
	 */
	public function test_check_home_ok() {
		$this->http( '<script src="x/hupuna-chat.js"></script>', 'never asked' );
		$r = Cache::check_home();
		$this->assertSame( 'ok', $r['status'] );
		$this->assertSame( '', $r['cache'] );
	}

	/**
	 * The server cannot load itself: failed, with the error and a way to look by hand.
	 */
	public function test_check_home_failed() {
		$this->http( new \WP_Error( 'http_request_failed', 'cURL error 28' ) );
		$r = Cache::check_home();
		$this->assertSame( 'failed', $r['status'] );
		$this->assertSame( 'cURL error 28', $r['error'] );
		$this->assertStringContainsString( 'private window', Admin::home_check_message( $r, $this->connected() ) );
	}

	/**
	 * Not printed: the message names the setting that hides the chat on the home page.
	 */
	public function test_not_printed_reasons() {
		$r = array(
			'status' => 'not_printed',
			'cache'  => '',
			'at'     => 1,
			'error'  => '',
		);
		$this->assertStringContainsString( 'not connected', Admin::home_check_message( $r, Options::defaults() ) );
		$this->assertStringContainsString( 'turned off', Admin::home_check_message( $r, $this->connected( array( 'enabled' => false ) ) ) );
		$this->assertStringContainsString( '"Home page"', Admin::home_check_message( $r, $this->connected( array( 'hide_on' => array( 'front' ) ) ) ) );
		$this->assertStringContainsString( 'matches the home page', Admin::home_check_message( $r, $this->connected( array( 'exclude_urls' => "/\n/blog/*" ) ) ) );
		$this->assertStringContainsString( 'wp_footer', Admin::home_check_message( $r, $this->connected() ), 'settings allow it: theme or optimiser' );
		$this->assertSame( '', Admin::front_block_reason( $this->connected( array( 'hide_on' => array( 'cart' ) ) ) ) );
	}

	/**
	 * No cache plugin: nothing is called except our own hook for hosts.
	 */
	public function test_purge_all_without_cache_plugins() {
		Actions\expectDone( 'hplc_purge_cache' )->once();
		Actions\expectDone( 'litespeed_purge_all' )->never();
		$this->assertSame( array(), Cache::purge_all() );
		$this->assertSame( array(), Cache::detected() );
	}

	/**
	 * After the plugin files change version: clear once (when connected), then never again for that version.
	 */
	public function test_purge_after_update_runs_once() {
		$this->options['hplc_settings'] = $this->connected();
		$this->options['hplc_connection'] = array( 'mode' => 'code' );
		Actions\expectDone( 'hplc_purge_cache' )->once();
		Cache::purge_after_update();
		$this->assertSame( HPLC_VERSION, $this->options[ Cache::VERSION_OPTION ] );
		Cache::purge_after_update();
	}

	/**
	 * Status rows: everything fine by default; hidden pages, phones only, hidden for admins are flagged.
	 */
	public function test_visibility_rows() {
		$rows = Admin::visibility_rows( $this->connected(), $this->types() );
		$this->assertSame( array( 'ok' ), array_values( array_unique( array_column( $rows, 'state' ) ) ) );
		$this->assertContains( 'Every page', array_column( $rows, 'value' ) );

		$rows   = Admin::visibility_rows(
			$this->connected(
				array(
					'hide_on'         => array( 'cart', 'unknown' ),
					'exclude_urls'    => "/checkout*\n\n/landing",
					'device'          => 'desktop',
					'hide_for_admins' => true,
					'enabled'         => false,
					'delay'           => 3,
				)
			),
			$this->types()
		);
		$by     = array_column( $rows, null, 'label' );
		$this->assertSame( 'off', $by['Chat']['state'] );
		$this->assertSame( 'Every page except: WooCommerce cart, hidden addresses: 2', $by['Pages']['value'] );
		$this->assertSame( 'warn', $by['Devices']['state'] );
		$this->assertStringContainsString( 'private window', $by['Administrators']['value'] );
		$this->assertSame( 'Shown 3 s after the page opens', $by['Chat button']['value'] );

		$rows = Admin::visibility_rows( Options::defaults(), $this->types() );
		$this->assertSame( 'off', $rows[0]['state'], 'not connected' );
	}

	/**
	 * New installs show the chat to administrators too (they kept asking why the chat was missing).
	 */
	public function test_admins_see_the_chat_by_default() {
		$this->assertFalse( Options::defaults()['hide_for_admins'] );
	}
}
