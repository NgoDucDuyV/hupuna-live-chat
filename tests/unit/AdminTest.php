<?php
/**
 * Admin helpers, shortcode, site health.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat\Tests;

use Brain\Monkey\Functions;
use Hupuna\LiveChat\Admin;
use Hupuna\LiveChat\Plugin;
use Hupuna\LiveChat\Shortcode;
use Hupuna\LiveChat\Site_Health;

/**
 * Admin tests.
 */
class AdminTest extends TestCase {

	/**
	 * Only the tab's keys; unchecked boxes become false; non-scalars dropped.
	 */
	public function test_pick() {
		$out = Admin::pick(
			array(
				'enabled'  => '1',
				'delay'    => array( 'x' ),
				'device'   => 'mobile',
				'site_key' => 'hpk_injected',
			),
			Admin::TAB_FIELDS['display']
		);
		$this->assertTrue( $out['enabled'] );
		$this->assertFalse( $out['hide_for_admins'] );
		$this->assertFalse( $out['product_context'] );
		$this->assertSame( array(), $out['hide_on'] );
		$this->assertSame( 'mobile', $out['device'] );
		$this->assertArrayNotHasKey( 'delay', $out );
		$this->assertArrayNotHasKey( 'site_key', $out, 'settings form cannot change the key' );
		$this->assertArrayNotHasKey( 'api_base', $out );
	}

	/**
	 * Handlers refuse users without manage_options before doing anything.
	 */
	public function test_handlers_require_capability() {
		Functions\when( 'current_user_can' )->justReturn( false );
		Functions\expect( 'check_admin_referer' )->never();
		Functions\expect( 'wp_safe_remote_request' )->never();
		Functions\expect( 'wp_die' )->once()->andReturnUsing(
			static function () {
				throw new \RuntimeException( 'died' );
			}
		);
		$this->expectException( \RuntimeException::class );
		Admin::handle_disconnect();
	}

	/**
	 * Handlers check the nonce for their own action.
	 */
	public function test_handlers_check_nonce() {
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\expect( 'check_admin_referer' )->once()->with( 'hplc_connect' )->andReturnUsing(
			static function () {
				throw new \RuntimeException( 'bad nonce' );
			}
		);
		Functions\expect( 'wp_safe_remote_request' )->never();
		$this->expectExceptionMessage( 'bad nonce' );
		Admin::handle_connect();
	}

	/**
	 * Texts & AI tab: own nonce; ticked files removed, others kept; saved even when Care cannot be reached.
	 */
	public function test_save_content() {
		Functions\when( 'current_user_can' )->justReturn( true );
		Functions\expect( 'check_admin_referer' )->once()->with( 'hplc_save_content' )->andReturn( true );
		Functions\expect( 'wp_safe_remote_request' )->never();
		Functions\stubs(
			array(
				'get_current_user_id' => 1,
				'admin_url'           => 'https://wp.example.com/wp-admin/options-general.php',
				'add_query_arg'       => 'https://wp.example.com/wp-admin/options-general.php?page=hupuna-live-chat&tab=content',
				'wp_basename'         => 'basename',
				'sanitize_file_name'  => static function ( $n ) {
					return (string) $n;
				},
			)
		);
		$flash = null;
		Functions\when( 'set_transient' )->alias(
			static function ( $k, $v ) use ( &$flash ) {
				$flash = $v;
				return true;
			}
		);
		Functions\when( 'wp_safe_redirect' )->alias(
			static function () {
				throw new \RuntimeException( 'redirect' );
			}
		);
		$this->options['hplc_content'] = array(
			'ai_docs' => array(
				array(
					'name'    => 'a.md',
					'content' => 'A',
				),
				array(
					'name'    => 'b.md',
					'content' => 'B',
				),
			),
		);
		$_POST['hplc'] = array(
			'title'       => 'Web vệ tinh',
			'ai_context'  => 'Bán thùng',
			'remove_docs'   => array( 'a.md' ),
			'last_ts'       => 999999999999,
			'prechat'       => 'on',
			'prechat_intro' => '<b>Để lại SĐT</b> nhé',
			'site_key'      => 'hpk_evil', // Not a field of this form: ignored.
		);
		try {
			Admin::handle_save_content();
			$this->fail( 'should redirect' );
		} catch ( \RuntimeException $e ) {
			$this->assertSame( 'redirect', $e->getMessage() );
		} finally {
			unset( $_POST['hplc'] );
		}
		$saved = $this->options['hplc_content'];
		$this->assertSame( 'Web vệ tinh', $saved['title'] );
		$this->assertSame( 'Bán thùng', $saved['ai_context'] );
		$this->assertSame( array( 'b.md' ), array_column( $saved['ai_docs'], 'name' ) );
		$this->assertSame( 0, (int) $saved['last_ts'], 'form cannot set the timestamp' );
		$this->assertFalse( $flash['ok'] );
		$this->assertStringContainsString( 'connect with a connect code', $flash['message'] );
		// Form before the chat: saved in the website settings (no connect code needed); unticked = not required.
		$s = $this->options['hplc_settings'];
		$this->assertSame( 'on', $s['prechat'] );
		$this->assertFalse( $s['prechat_name_required'] );
		$this->assertFalse( $s['prechat_phone_required'] );
		$this->assertSame( 'Để lại SĐT nhé', $s['prechat_intro'] );
		$this->assertSame( '', $s['site_key'] );
	}

	/**
	 * Test chat config: the real widget of this site, no delay / device limit, labelled as a test.
	 */
	public function test_test_chat_config() {
		Functions\stubs(
			array(
				'add_query_arg' => static function ( $k, $v, $url ) {
					return $url . '?' . $k . '=' . $v;
				},
				'esc_url_raw'   => static function ( $u ) {
					return $u;
				},
			)
		);
		$c = Admin::test_chat_config(
			array_merge(
				\Hupuna\LiveChat\Options::defaults(),
				array(
					'api_base' => 'https://care.example.com',
					'site_key' => 'hpk_abcdefghijklmnopqrstuvwx',
					'delay'    => 30,
					'device'   => 'mobile',
					'position' => 'left',
				)
			)
		);
		$this->assertStringStartsWith( 'https://care.example.com/widget/hupuna-chat.js?ver=', $c['src'] );
		$this->assertSame( 'hpk_abcdefghijklmnopqrstuvwx', $c['attrs']['data-site-key'] );
		$this->assertSame( 'left', $c['attrs']['data-position'] );
		$this->assertArrayNotHasKey( 'data-delay', $c['attrs'], 'opens at once' );
		$this->assertArrayNotHasKey( 'data-device', $c['attrs'], 'works on any screen' );
		$this->assertSame( 'hpn_chat:hpk_abcdefghijklmnopqrstuvwx', $c['storageKey'] );
		$this->assertSame( 'https://ve-tinh-1.example.com/', $c['context']['page']['url'], 'no wp-admin address sent' );
		$this->assertSame( 'Test chat from the plugin settings page', $c['context']['page']['title'] );
	}

	/**
	 * Shortcode output is escaped and carries the open class.
	 */
	public function test_shortcode() {
		Functions\when( 'shortcode_atts' )->alias(
			static function ( $defaults, $atts ) {
				return array_merge( $defaults, (array) $atts );
			}
		);
		$html = Shortcode::render(
			array(
				'text'  => '<img src=x onerror=alert(1)>',
				'class' => 'btn "bad" big',
			)
		);
		$this->assertStringContainsString( 'class="hupuna-chat-open btn bad big"', $html );
		$this->assertStringNotContainsString( '<img', $html );
		$this->assertStringStartsWith( '<button type="button"', $html );
		$this->assertStringContainsString( 'Chat with us', Shortcode::render( '' ) );
	}

	/**
	 * Site Health never shows the full key; status follows saved state.
	 */
	public function test_site_health() {
		$this->assertSame( 'hpk_abcd…uvwx', Site_Health::mask( 'hpk_abcdefghijklmnopqrstuvwx' ) );
		$this->assertSame( '', Site_Health::mask( '' ) );
		$this->assertSame( '****', Site_Health::mask( 'short' ) );

		Functions\when( 'admin_url' )->alias(
			static function ( $p = '' ) {
				return 'https://ve-tinh-1.example.com/wp-admin/' . $p;
			}
		);
		Functions\when( 'add_query_arg' )->justReturn( 'https://ve-tinh-1.example.com/wp-admin/options-general.php?page=hupuna-live-chat' );
		$this->assertSame( 'recommended', Site_Health::status()['status'] );

		$this->options['hplc_settings']   = array(
			'api_base' => 'https://care.example.com',
			'site_key' => 'hpk_abcdefghijklmnopqrstuvwx',
		);
		$this->options['hplc_connection'] = array( 'last_heartbeat_status' => 'UNAUTHORIZED' );
		$this->assertSame( 'critical', Site_Health::status()['status'] );
		$this->options['hplc_connection'] = array( 'last_heartbeat_status' => 'ok' );
		$this->assertSame( 'good', Site_Health::status()['status'] );

		$debug = Site_Health::debug( array() );
		$this->assertStringNotContainsString( 'hpk_abcdefghijklmnopqrstuvwx', serialize( $debug ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_serialize
	}

	/**
	 * Activation schedules only after an explicit code connect; deactivation clears.
	 */
	public function test_activation() {
		Plugin::activate();
		$this->assertSame( array(), $this->cron, 'fresh install: no call home' );

		$this->options['hplc_settings']   = array(
			'api_base' => 'https://care.example.com',
			'site_key' => 'hpk_abcdefghijklmnopqrstuvwx',
		);
		$this->options['hplc_connection'] = array( 'mode' => 'manual' );
		Plugin::activate();
		$this->assertSame( array(), $this->cron, 'manual mode: no heartbeat' );

		$this->options['hplc_connection'] = array( 'mode' => 'code' );
		Plugin::activate();
		$this->assertArrayHasKey( 'hplc_heartbeat', $this->cron );
		Plugin::deactivate();
		$this->assertSame( array(), $this->cron );
	}
}
