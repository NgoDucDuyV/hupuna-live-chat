<?php
/**
 * Options: address / key / settings whitelist.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat\Tests;

use Hupuna\LiveChat\Options;

/**
 * Options tests.
 */
class OptionsTest extends TestCase {

	/**
	 * Care address cases.
	 *
	 * @return array
	 */
	public function api_base_cases() {
		return array(
			'https origin'            => array( 'https://care.example.com', 'https://care.example.com' ),
			'path, query dropped'     => array( 'https://care.example.com/inbox?x=1#y', 'https://care.example.com' ),
			'upper case host'         => array( 'HTTPS://Care.Example.COM/', 'https://care.example.com' ),
			'port kept'               => array( 'https://care.example.com:8443', 'https://care.example.com:8443' ),
			'trailing spaces'         => array( "  https://care.example.com  \n", 'https://care.example.com' ),
			'http rejected'           => array( 'http://care.example.com', '' ),
			'http localhost no flag'  => array( 'http://localhost:3000', '' ),
			'credentials rejected'    => array( 'https://user:pass@care.example.com', '' ),
			'javascript rejected'     => array( 'javascript:alert(1)', '' ),
			'no scheme rejected'      => array( 'care.example.com', '' ),
			'odd host rejected'       => array( 'https://care_example.com', '' ),
			'unicode host rejected'   => array( 'https://cáre.example.com', '' ),
			'empty'                   => array( '', '' ),
			'too long'                => array( 'https://' . str_repeat( 'a', 200 ) . '.com', '' ),
			'data url rejected'       => array( 'data:text/html,hi', '' ),
			'protocol relative'       => array( '//care.example.com', '' ),
		);
	}

	/**
	 * Address normalisation.
	 *
	 * @dataProvider api_base_cases
	 * @param string $raw      Input.
	 * @param string $expected Output.
	 */
	public function test_sanitize_api_base( $raw, $expected ) {
		$this->assertSame( $expected, Options::sanitize_api_base( $raw ) );
	}

	/**
	 * Unknown keys dropped, values typed and bounded.
	 */
	public function test_sanitize_whitelists_and_bounds() {
		$out = Options::sanitize(
			array(
				'api_base'     => 'https://care.example.com/x',
				'site_key'     => 'hpk_<script>alert(1)</script>',
				'enabled'      => '0',
				'device'       => 'tv',
				'delay'        => '999',
				'hide_on'      => array( 'checkout', 'evil', 'front' ),
				'exclude_urls' => "/a\n/a\n\x07/b",
				'secret'       => 'should-not-be-stored',
				'injected'     => 'x',
			)
		);
		$this->assertSame( 'https://care.example.com', $out['api_base'] );
		$this->assertSame( '', $out['site_key'] );
		$this->assertFalse( $out['enabled'] );
		$this->assertSame( 'all', $out['device'] );
		$this->assertSame( 120, $out['delay'] );
		$this->assertSame( array( 'front', 'checkout' ), $out['hide_on'] );
		$this->assertSame( "/a\n/b", $out['exclude_urls'] );
		$this->assertArrayNotHasKey( 'secret', $out );
		$this->assertArrayNotHasKey( 'injected', $out );
	}

	/**
	 * Negative delay → 0; valid key kept.
	 */
	public function test_sanitize_valid_values() {
		$key = 'hpk_' . str_repeat( 'Ab1_-', 4 ) . 'Zz9x';
		$out = Options::sanitize(
			array(
				'site_key' => $key,
				'delay'    => -5,
				'device'   => 'mobile',
			)
		);
		$this->assertSame( $key, $out['site_key'] );
		$this->assertSame( 0, $out['delay'] );
		$this->assertSame( 'mobile', $out['device'] );
	}

	/**
	 * Bubble position: whitelist only; offsets are whole px clamped to 0..500, junk falls back to defaults.
	 */
	public function test_sanitize_position_and_offsets() {
		$out = Options::sanitize(
			array(
				'position'        => 'left',
				'offset_x'        => '32',
				'offset_y'        => '9999',
				'offset_x_mobile' => '-4',
				'offset_y_mobile' => 'abc',
			)
		);
		$this->assertSame( 'left', $out['position'] );
		$this->assertSame( 32, $out['offset_x'] );
		$this->assertSame( 800, $out['offset_y'], 'the button can be raised up to 800 px' );
		$this->assertSame( 0, $out['offset_x_mobile'] );
		$this->assertSame( 16, $out['offset_y_mobile'] );

		$out = Options::sanitize( array( 'position' => 'top;}body{' ) );
		$this->assertSame( '', $out['position'] );
		$this->assertSame( 20, $out['offset_x'] );
	}

	/**
	 * Chat window size is clamped to 320–560 × 420–900; avatar is a non-negative ID; launcher icon whitelisted.
	 */
	public function test_sanitize_size_avatar_launcher() {
		$out = Options::sanitize(
			array(
				'panel_width'   => '9999',
				'panel_height'  => '100',
				'avatar_id'     => '42',
				'launcher_icon' => 'avatar',
				'offset_x'      => '9999',
			)
		);
		$this->assertSame( 560, $out['panel_width'] );
		$this->assertSame( 420, $out['panel_height'] );
		$this->assertSame( 42, $out['avatar_id'] );
		$this->assertSame( 'avatar', $out['launcher_icon'] );
		$this->assertSame( 500, $out['offset_x'], 'side distance stays capped at 500 px' );

		$out = Options::sanitize(
			array(
				'panel_width'   => 'abc',
				'avatar_id'     => '-3',
				'launcher_icon' => '"><script>',
			)
		);
		$this->assertSame( 380, $out['panel_width'] );
		$this->assertSame( 620, $out['panel_height'] );
		$this->assertSame( 0, $out['avatar_id'] );
		$this->assertSame( 'chat', $out['launcher_icon'] );
	}

	/**
	 * Chat button: 56 px on both devices with glow + shake by default; sizes clamped to 40–96; effect whitelisted.
	 */
	/**
	 * Colours, effect tuning, shape, auto-open and invitation: typed and clamped, bad values fall back.
	 */
	public function test_sanitize_look_auto_open_and_teaser() {
		$d = Options::defaults();
		$this->assertSame( '', $d['primary_color'] );
		$this->assertSame( 'off', $d['auto_open'] );
		$this->assertSame( '', $d['teaser'] );
		$this->assertFalse( $d['hide_launcher'] );

		$out = Options::sanitize(
			array(
				'primary_color'         => ' #FF6600 ',
				'launcher_color'        => '#12ab34',
				'glow_color'            => 'red',
				'launcher_border_color' => 'javascript:alert(1)',
				'launcher_border'       => '3',
				'glow_speed'            => '1.25',
				'glow_size'             => '999',
				'glow_opacity'          => '1',
				'shake_every'           => 'abc',
				'shake_angle'           => '20',
				'launcher_shape'        => 'rounded',
				'panel_radius'          => '-5',
				'font_scale'            => '110',
				'z_index'               => '99999',
				'hide_launcher'         => '1',
				'auto_open'             => 'mobile',
				'auto_open_delay'       => '500',
				'auto_open_quiet'       => '9999',
				'teaser'                => "  <b>Cần báo giá?</b>\n  Nhắn ngay  ",
				'teaser_delay'          => '7',
			)
		);
		$this->assertSame( '#ff6600', $out['primary_color'] );
		$this->assertSame( '#12ab34', $out['launcher_color'] );
		$this->assertSame( '', $out['glow_color'], 'only #rrggbb is accepted' );
		$this->assertSame( '#ffffff', $out['launcher_border_color'], 'bad border colour falls back to white' );
		$this->assertSame( 3, $out['launcher_border'] );
		$this->assertSame( 1.3, $out['glow_speed'] );
		$this->assertSame( 250, $out['glow_size'] );
		$this->assertSame( 10, $out['glow_opacity'] );
		$this->assertSame( 3.5, $out['shake_every'], 'not a number = default' );
		$this->assertSame( 20, $out['shake_angle'] );
		$this->assertSame( 'rounded', $out['launcher_shape'] );
		$this->assertSame( 0, $out['panel_radius'] );
		$this->assertSame( 110, $out['font_scale'] );
		$this->assertSame( 99999, $out['z_index'] );
		$this->assertTrue( $out['hide_launcher'] );
		$this->assertSame( 'mobile', $out['auto_open'] );
		$this->assertSame( 120, $out['auto_open_delay'] );
		$this->assertSame( 720, $out['auto_open_quiet'] );
		$this->assertSame( 'Cần báo giá? Nhắn ngay', $out['teaser'] );
		$this->assertSame( 7, $out['teaser_delay'] );

		$out = Options::sanitize(
			array(
				'launcher_shape' => 'star',
				'auto_open'      => 'always',
				'teaser'         => str_repeat( 'á', 300 ),
			)
		);
		$this->assertSame( 'circle', $out['launcher_shape'] );
		$this->assertSame( 'off', $out['auto_open'] );
		$this->assertSame( Options::TEASER_MAX, mb_strlen( $out['teaser'], 'UTF-8' ) );
	}

	public function test_sanitize_launcher_size_and_effect() {
		$d = Options::defaults();
		$this->assertSame( 56, $d['launcher_size'] );
		$this->assertSame( 56, $d['launcher_size_mobile'] );
		$this->assertSame( 'both', $d['launcher_effect'] );

		$out = Options::sanitize(
			array(
				'launcher_size'        => '72',
				'launcher_size_mobile' => '48',
				'launcher_effect'      => 'glow',
			)
		);
		$this->assertSame( 72, $out['launcher_size'] );
		$this->assertSame( 48, $out['launcher_size_mobile'] );
		$this->assertSame( 'glow', $out['launcher_effect'] );

		$out = Options::sanitize(
			array(
				'launcher_size'        => '9999',
				'launcher_size_mobile' => '10',
				'launcher_effect'      => '"><script>',
			)
		);
		$this->assertSame( 96, $out['launcher_size'] );
		$this->assertSame( 40, $out['launcher_size_mobile'] );
		$this->assertSame( 'both', $out['launcher_effect'], 'unknown effect falls back to the default' );

		$out = Options::sanitize( array( 'launcher_size' => 'abc', 'launcher_effect' => 'none' ) );
		$this->assertSame( 56, $out['launcher_size'] );
		$this->assertSame( 'none', $out['launcher_effect'] );
	}

	/**
	 * Form before the chat: on by default (name + phone required); mode whitelisted; intro is plain text ≤ 300.
	 */
	public function test_sanitize_prechat() {
		$d = Options::defaults();
		$this->assertSame( 'on', $d['prechat'] );
		$this->assertTrue( $d['prechat_name_required'] );
		$this->assertTrue( $d['prechat_phone_required'] );

		$out = Options::sanitize(
			array(
				'prechat'                => 'off',
				'prechat_name_required'  => false,
				'prechat_phone_required' => '1',
				'prechat_intro'          => "<b>Để lại</b>\n\nSĐT  " . str_repeat( 'á', 400 ),
			)
		);
		$this->assertSame( 'off', $out['prechat'] );
		$this->assertFalse( $out['prechat_name_required'] );
		$this->assertTrue( $out['prechat_phone_required'] );
		$this->assertStringStartsWith( 'Để lại SĐT á', $out['prechat_intro'] );
		$this->assertStringNotContainsString( '<', $out['prechat_intro'] );
		$this->assertSame( 300, mb_strlen( $out['prechat_intro'], 'UTF-8' ) );

		$this->assertSame( 'on', Options::sanitize( array( 'prechat' => '"><x>' ) )['prechat'] );
		$this->assertSame( 'care', Options::sanitize( array( 'prechat' => 'care' ) )['prechat'] );
	}

	/**
	 * Staff photo is a non-negative attachment ID; junk becomes 0 (no photo); default is 0.
	 */
	public function test_sanitize_staff_avatar() {
		$this->assertSame( 0, Options::defaults()['staff_avatar_id'] );
		$this->assertSame( 15, Options::sanitize( array( 'staff_avatar_id' => '15' ) )['staff_avatar_id'] );
		foreach ( array( '-1', 'abc', '"><img onerror=1>', null ) as $bad ) {
			$this->assertSame( 0, Options::sanitize( array( 'staff_avatar_id' => $bad ) )['staff_avatar_id'] );
		}
		$this->assertSame( 0, Options::sanitize( array() )['staff_avatar_id'] );
	}

	/**
	 * Shared staff name: on by default, plain text only, spaces collapsed, at most 40 characters.
	 */
	public function test_sanitize_staff_name() {
		$d = Options::defaults();
		$this->assertTrue( $d['staff_name_alias'] );
		$this->assertSame( '', $d['staff_name'] );
		$this->assertSame( 'Tư vấn viên Hupuna', Options::sanitize( array( 'staff_name' => "  <b>Tư vấn viên</b>\n  Hupuna " ) )['staff_name'] );
		$this->assertSame( 40, mb_strlen( Options::sanitize( array( 'staff_name' => str_repeat( 'á', 80 ) ) )['staff_name'], 'UTF-8' ) );
		$this->assertSame( '', Options::sanitize( array( 'staff_name' => array( 'x' ) ) )['staff_name'] );
		$this->assertFalse( Options::sanitize( array( 'staff_name_alias' => '' ) )['staff_name_alias'] );
		$this->assertTrue( Options::sanitize( array() )['staff_name_alias'] );
	}

	/**
	 * At most 50 lines, 200 chars each.
	 */
	public function test_sanitize_lines_limits() {
		$lines = array();
		for ( $i = 0; $i < 80; $i++ ) {
			$lines[] = '/p' . $i . str_repeat( 'x', 300 );
		}
		$out = explode( "\n", Options::sanitize_lines( implode( "\r\n", $lines ) ) );
		$this->assertCount( 50, $out );
		$this->assertSame( 200, strlen( $out[0] ) );
	}

	/**
	 * Defaults are safe: enabled but not connected, shown to admins too, no auto-update.
	 */
	public function test_defaults() {
		$d = Options::get();
		$this->assertSame( '', $d['site_key'] );
		$this->assertFalse( $d['hide_for_admins'] );
		$this->assertFalse( Options::is_connected() );
	}

	/**
	 * update() merges, sanitises and saves with autoload on; connection never autoloads.
	 */
	public function test_update_and_connection_autoload() {
		Options::update( array( 'delay' => 7 ) );
		Options::update( array( 'device' => 'desktop' ) );
		$this->assertSame( 7, $this->options['hplc_settings']['delay'] );
		$this->assertSame( 'desktop', $this->options['hplc_settings']['device'] );
		$this->assertTrue( $this->autoload['hplc_settings'] );

		Options::save_connection( array( 'mode' => 'code' ) );
		$this->assertFalse( $this->autoload['hplc_connection'] );
	}

	/**
	 * Http localhost only with HPLC_ALLOW_LOCAL_API.
	 *
	 * @runInSeparateProcess
	 * @preserveGlobalState disabled
	 */
	public function test_local_http_when_allowed() {
		define( 'HPLC_ALLOW_LOCAL_API', true );
		$this->assertSame( 'http://localhost:3000', Options::sanitize_api_base( 'http://localhost:3000/x' ) );
		$this->assertSame( 'http://127.0.0.1:3000', Options::sanitize_api_base( 'http://127.0.0.1:3000' ) );
		$this->assertSame( '', Options::sanitize_api_base( 'http://10.0.0.5:3000' ) );
	}
}
