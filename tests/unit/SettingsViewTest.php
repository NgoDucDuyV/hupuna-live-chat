<?php
/**
 * Settings page renders every tab in every state without notices, and escapes stored values.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat\Tests;

use Brain\Monkey\Functions;
use Hupuna\LiveChat\Admin;

/**
 * View tests.
 */
class SettingsViewTest extends TestCase {

	/**
	 * Stubs for template tags.
	 */
	protected function set_up() {
		parent::set_up();
		Functions\stubs(
			array(
				'current_user_can'    => true,
				'get_current_user_id' => 1,
				'get_transient'       => false,
				'delete_transient'    => true,
				'admin_url'           => static function ( $p = '' ) {
					return 'https://wp.example.com/wp-admin/' . $p;
				},
				'add_query_arg'       => static function ( $args, $url ) {
					return $url . '?' . http_build_query( $args );
				},
				'wp_nonce_field'      => static function ( $action ) {
					echo '<input type="hidden" name="_wpnonce" value="n-' . $action . '">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				},
				'submit_button'       => static function ( $text = 'Save Changes' ) {
					echo '<button type="submit">' . $text . '</button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				},
				'checked'             => static function ( $a, $b = true ) {
					echo (string) $a === (string) $b ? ' checked' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				},
				'selected'            => static function ( $a, $b = true ) {
					echo (string) $a === (string) $b ? ' selected' : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				},
				'esc_textarea'        => static function ( $s ) {
					return htmlspecialchars( (string) $s, ENT_QUOTES );
				},
				'wp_date'             => '1/1/2026 10:00',
				'number_format_i18n'  => static function ( $n ) {
					return number_format( (float) $n );
				},
				'human_time_diff'     => '5 mins',
				'wp_kses'             => static function ( $s ) {
					return (string) $s;
				},
			)
		);
	}

	/**
	 * Render a tab.
	 *
	 * @param string $tab Tab.
	 * @return string
	 */
	private function render( $tab ) {
		$_GET['tab'] = $tab;
		ob_start();
		Admin::render();
		$html = (string) ob_get_clean();
		unset( $_GET['tab'] );
		return $html;
	}

	/**
	 * States.
	 *
	 * @return array
	 */
	public function states() {
		return array(
			'fresh'     => array( array(), array() ),
			'by code'   => array(
				array(
					'api_base' => 'https://care.example.com',
					'site_key' => 'hpk_abcdefghijklmnopqrstuvwx',
				),
				array(
					'mode'                  => 'code',
					'site_name'             => 'Vệ tinh 1',
					'last_heartbeat'        => 1765000000,
					'last_heartbeat_status' => 'UNAUTHORIZED',
				),
			),
			'by key'    => array(
				array(
					'api_base' => 'https://care.example.com',
					'site_key' => 'hpk_abcdefghijklmnopqrstuvwx',
					'enabled'  => false,
				),
				array( 'mode' => 'manual' ),
			),
		);
	}

	/**
	 * Every tab × state renders (PHPUnit turns notices/warnings into failures).
	 *
	 * @dataProvider states
	 * @param array $settings   Saved settings.
	 * @param array $connection Saved connection.
	 */
	public function test_every_tab_renders( $settings, $connection ) {
		$this->options['hplc_settings']   = $settings;
		$this->options['hplc_connection'] = $connection;
		foreach ( array( 'connect', 'display', 'content', 'advanced', 'evil"tab' ) as $tab ) {
			$html = $this->render( $tab );
			$this->assertStringContainsString( '<div class="wrap hplc-wrap">', $html );
			$this->assertSame( substr_count( $html, '<form' ), substr_count( $html, '</form>' ) );
			$this->assertSame( substr_count( $html, '<form' ), substr_count( $html, 'name="_wpnonce"' ), 'every form has a nonce' );
			$this->assertStringNotContainsString( 'evil', $html );
		}
		$connect = $this->render( 'connect' );
		if ( ! empty( $settings['site_key'] ) ) {
			$this->assertStringNotContainsString( $settings['site_key'], $connect, 'full key never printed' );
			$this->assertStringContainsString( 'hplc_disconnect', $connect );
			// Change connection without disconnecting: both connect forms are offered, the Care address prefilled.
			$this->assertStringContainsString( 'Change connection', $connect );
			$this->assertStringContainsString( 'value="hplc_connect"', $connect );
			$this->assertStringContainsString( 'value="hplc_connect_manual"', $connect );
			$this->assertStringContainsString( 'value="https://care.example.com"', $connect );
		} else {
			$this->assertStringContainsString( 'name="code"', $connect );
			$this->assertStringNotContainsString( 'Change connection', $connect );
		}
	}

	/**
	 * Stored text is escaped in the page.
	 */
	public function test_escapes_stored_values() {
		$this->options['hplc_settings']   = array(
			'api_base'     => 'https://care.example.com',
			'site_key'     => 'hpk_abcdefghijklmnopqrstuvwx',
			'exclude_urls' => '</textarea><script>alert(1)</script>',
		);
		$this->options['hplc_connection'] = array(
			'mode'      => 'code',
			'site_name' => '<img src=x onerror=alert(1)>',
		);
		$this->assertStringNotContainsString( '<img src=x', $this->render( 'connect' ) );
		$this->assertStringNotContainsString( '<script>alert', $this->render( 'display' ) );

		$this->options['hplc_content'] = array(
			'title'      => '"><svg onload=alert(1)>',
			'greeting'   => '</textarea><script>alert(2)</script>',
			'ai_context' => '</textarea><img src=x onerror=alert(3)>',
			'ai_docs'    => array(
				array(
					'name'    => 'a"><b>.md',
					'content' => '</pre><script>alert(4)</script>',
				),
			),
			'sync'       => array(
				'ok'   => false,
				'code' => 'UNAUTHORIZED',
				'at'   => 1765000000,
			),
		);
		$html = $this->render( 'content' );
		$this->assertStringNotContainsString( '<svg onload', $html );
		$this->assertStringNotContainsString( '<script>alert', $html );
		$this->assertStringNotContainsString( '<img src=x', $html );
		$this->assertStringNotContainsString( 'a"><b>', $html );
		$this->assertStringContainsString( 'enctype="multipart/form-data"', $html );
		$this->assertStringContainsString( 'name="hplc_docs[]"', $html );
		$this->assertStringContainsString( 'key was rotated', $html, 'failed send explained' );
	}

	/**
	 * Display tab has the staff photo picker: empty state, then the chosen image.
	 */
	public function test_staff_photo_field() {
		$html = $this->render( 'display' );
		$this->assertStringContainsString( 'name="hplc[staff_avatar_id]" value="0"', $html );
		$this->assertStringContainsString( 'dashicons-businessperson', $html );
		$this->assertMatchesRegularExpression( '/data-hplc-staff-clear\s+hidden/', $html );

		Functions\when( 'wp_attachment_is_image' )->justReturn( true );
		Functions\when( 'wp_get_attachment_image_url' )->justReturn( 'https://wp.example.com/up/staff-150x150.jpg' );
		$this->options['hplc_settings'] = array( 'staff_avatar_id' => 12 );
		$html                           = $this->render( 'display' );
		$this->assertStringContainsString( 'name="hplc[staff_avatar_id]" value="12"', $html );
		$this->assertStringContainsString( '<img src="https://wp.example.com/up/staff-150x150.jpg" alt="">', $html );
		$this->assertStringNotContainsString( 'dashicons-businessperson', $html );
	}

	/**
	 * Display tab: shared staff name is on by default (box enabled, "Consultant" as hint); off disables the box.
	 */
	public function test_staff_name_field() {
		$html = $this->render( 'display' );
		$this->assertMatchesRegularExpression( '/name="hplc\[staff_name_alias\]" value="1"\s+checked/', $html );
		$this->assertMatchesRegularExpression( '/name="hplc\[staff_name\]"[^>]*placeholder="Consultant"[^>]*data-hplc-alias-name>/', $html );

		$this->options['hplc_settings'] = array(
			'staff_name_alias' => false,
			'staff_name'       => 'Tư vấn viên "Hupuna"',
		);
		$html                           = $this->render( 'display' );
		$this->assertStringContainsString( 'value="Tư vấn viên &quot;Hupuna&quot;"', $html );
		$this->assertStringContainsString( 'data-hplc-alias-name disabled>', $html );
		$this->assertDoesNotMatchRegularExpression( '/name="hplc\[staff_name_alias\]" value="1"\s+checked/', $html );
	}

	/**
	 * Connection tab suggests the live Hupuna Care address: prefilled when not connected, one click away otherwise.
	 */
	public function test_connect_suggests_live_care_address() {
		$html = $this->render( 'connect' );
		$this->assertStringContainsString( 'id="hplc-api-base" name="api_base" class="regular-text" required list="hplc-care-urls" placeholder="https://care.hpntech.net" value="https://care.hpntech.net"', $html );
		$this->assertStringNotContainsString( 'data-hplc-fill', $html );

		$this->options['hplc_settings']   = array(
			'api_base' => 'http://localhost:3012',
			'site_key' => 'hpk_abcdefghijklmnopqrstuvwx',
		);
		$this->options['hplc_connection'] = array( 'mode' => 'manual' );
		$html                             = $this->render( 'connect' );
		$this->assertStringContainsString( 'value="http://localhost:3012"', $html );
		$this->assertStringContainsString( 'data-hplc-fill="hplc-api-base" data-value="https://care.hpntech.net"', $html );
		$this->assertStringContainsString( '<option value="https://care.hpntech.net"></option>', $html );
	}

	/**
	 * Connect form links the service Terms of Service and Privacy Policy (WordPress.org: documented external service).
	 */
	public function test_connect_links_terms_and_privacy() {
		$html = $this->render( 'connect' );
		$this->assertStringContainsString( 'href="https://care.hpntech.net/dieu-khoan"', $html );
		$this->assertStringContainsString( 'href="https://care.hpntech.net/chinh-sach-bao-mat"', $html );
	}

	/**
	 * Display tab: drag handles, "Real size", quick sliders and the colour fields (own picker, no wp-color-picker).
	 */
	public function test_visual_editor_controls() {
		$this->options['hplc_settings'] = array( 'primary_color' => '#dc2626' );
		$html                           = $this->render( 'display' );
		$this->assertStringContainsString( 'data-hplc-size', $html );
		$this->assertStringContainsString( 'data-hplc-round', $html );
		$this->assertSame( 2, substr_count( $html, 'data-hplc-zoom' ) );
		$this->assertSame( 6, substr_count( $html, 'data-hplc-quick="' ) );
		// Sliders and the browser colour pickers have no name: only the real fields are saved.
		$this->assertDoesNotMatchRegularExpression( '/<input type="range"[^>]*name=/', $html );
		$this->assertDoesNotMatchRegularExpression( '/<input type="color"[^>]*name=/', $html );
		$this->assertSame( 4, substr_count( $html, 'data-hplc-color-box' ) );
		$this->assertSame( 40, substr_count( $html, 'data-hplc-swatch=' ) );
		$this->assertStringContainsString( 'name="hplc[primary_color]" value="#dc2626"', $html );
		$this->assertStringNotContainsString( 'wp-picker', $html );
	}

	/**
	 * A one-time result message is shown once, escaped.
	 */
	public function test_flash_message() {
		Functions\when( 'get_transient' )->justReturn(
			array(
				'ok'      => false,
				'message' => '<b>Bad</b>',
			)
		);
		$deleted = array();
		Functions\when( 'delete_transient' )->alias(
			static function ( $key ) use ( &$deleted ) {
				$deleted[] = $key;
				return true;
			}
		);
		$html = $this->render( 'connect' );
		$this->assertSame( array( 'hplc_flash_1' ), $deleted, 'shown once, then removed' );
		$this->assertStringContainsString( 'notice-error', $html );
		$this->assertStringContainsString( '&lt;b&gt;Bad&lt;/b&gt;', $html );
	}

	/**
	 * No output for users without the capability.
	 */
	public function test_no_capability_no_output() {
		Functions\when( 'current_user_can' )->justReturn( false );
		$this->assertSame( '', $this->render( 'connect' ) );
	}
}
