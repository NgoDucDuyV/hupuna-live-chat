<?php
/**
 * Embed: script tag attributes, inline context, cache-plugin compatibility.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat\Tests;

use Brain\Monkey\Functions;
use Hupuna\LiveChat\Compat;
use Hupuna\LiveChat\Context;
use Hupuna\LiveChat\Embed;
use Hupuna\LiveChat\Options;

/**
 * Embed tests.
 */
class EmbedTest extends TestCase {

	/**
	 * Script URL.
	 */
	public function test_script_url() {
		$this->assertSame( 'https://care.example.com/widget/hupuna-chat.js', Embed::script_url( 'https://care.example.com/' ) );
	}

	/**
	 * Hourly cache-busting version: same within the hour, new the next hour.
	 */
	public function test_script_version_changes_hourly() {
		$t = gmmktime( 10, 5, 0, 12, 11, 2026 );
		$this->assertSame( HPLC_VERSION . '.2026121110', Embed::script_version( $t ) );
		$this->assertSame( Embed::script_version( $t ), Embed::script_version( $t + 1500 ) );
		$this->assertNotSame( Embed::script_version( $t ), Embed::script_version( $t + 3600 ) );
	}

	/**
	 * Optional attributes only when set.
	 */
	public function test_attributes() {
		$s = array_merge(
			Options::defaults(),
			array(
				'api_base' => 'https://care.example.com',
				'site_key' => 'hpk_k',
			)
		);
		$a = Embed::attributes( $s );
		$this->assertSame( 'hpk_k', $a['data-site-key'] );
		$this->assertSame( 'https://care.example.com', $a['data-api-base'] );
		$this->assertSame( 'false', $a['data-cfasync'] );
		$this->assertArrayNotHasKey( 'data-delay', $a );
		$this->assertArrayNotHasKey( 'data-device', $a );

		$a = Embed::attributes(
			array_merge(
				$s,
				array(
					'delay'  => 8,
					'device' => 'mobile',
				)
			)
		);
		$this->assertSame( '8', $a['data-delay'] );
		$this->assertSame( 'mobile', $a['data-device'] );
	}

	/**
	 * Position and offsets: only sent when they differ from the defaults (Care keeps control otherwise).
	 */
	public function test_attributes_position_offsets() {
		$s = array_merge(
			Options::defaults(),
			array(
				'api_base' => 'https://care.example.com',
				'site_key' => 'hpk_k',
			)
		);
		$a = Embed::attributes( $s );
		foreach ( array( 'data-position', 'data-offset-x', 'data-offset-y', 'data-offset-x-mobile', 'data-offset-y-mobile' ) as $k ) {
			$this->assertArrayNotHasKey( $k, $a );
		}

		$a = Embed::attributes(
			array_merge(
				$s,
				array(
					'position'        => 'left',
					'offset_y'        => 90,
					'offset_y_mobile' => 84,
				)
			)
		);
		$this->assertSame( 'left', $a['data-position'] );
		$this->assertSame( '90', $a['data-offset-y'] );
		$this->assertSame( '84', $a['data-offset-y-mobile'] );
		$this->assertArrayNotHasKey( 'data-offset-x', $a );
		$this->assertArrayNotHasKey( 'data-offset-x-mobile', $a );
	}

	/**
	 * Avatar / logo and chat window size: sent only when set; only image attachments with an http(s) URL.
	 */
	public function test_attributes_avatar_and_size() {
		Functions\when( 'wp_attachment_is_image' )->alias(
			static function ( $id ) {
				return in_array( (int) $id, array( 7, 8 ), true );
			}
		);
		Functions\when( 'wp_get_attachment_image_url' )->alias(
			static function ( $id ) {
				return 7 === (int) $id ? 'https://shop.example.com/wp-content/uploads/logo-150x150.png' : 'javascript:alert(1)';
			}
		);
		$s = array_merge(
			Options::defaults(),
			array(
				'api_base' => 'https://care.example.com',
				'site_key' => 'hpk_k',
			)
		);
		$a = Embed::attributes( $s );
		foreach ( array( 'data-avatar', 'data-launcher', 'data-width', 'data-height' ) as $k ) {
			$this->assertArrayNotHasKey( $k, $a );
		}

		$a = Embed::attributes(
			array_merge(
				$s,
				array(
					'avatar_id'     => 7,
					'launcher_icon' => 'avatar',
					'panel_width'   => 440,
					'offset_y'      => 650,
				)
			)
		);
		$this->assertSame( 'https://shop.example.com/wp-content/uploads/logo-150x150.png', $a['data-avatar'] );
		$this->assertSame( 'avatar', $a['data-launcher'] );
		$this->assertSame( '440', $a['data-width'] );
		$this->assertArrayNotHasKey( 'data-height', $a );
		$this->assertSame( '650', $a['data-offset-y'] );

		// Not an image, or a non-http(s) URL: nothing is sent (and no launcher image without an avatar).
		foreach ( array( 9, 8 ) as $id ) {
			$a = Embed::attributes(
				array_merge(
					$s,
					array(
						'avatar_id'     => $id,
						'launcher_icon' => 'avatar',
					)
				)
			);
			$this->assertArrayNotHasKey( 'data-avatar', $a );
			$this->assertArrayNotHasKey( 'data-launcher', $a );
		}
	}

	/**
	 * Chat button size and effect: size only when changed, phone size when it differs from the computer one,
	 * effect unless "none" (the widget shows no effect without the attribute).
	 */
	/**
	 * Fine-tuning attributes: nothing when unchanged, only what changed otherwise, numbers with a "." decimal point.
	 */
	public function test_look_attributes() {
		$s = array_merge(
			Options::defaults(),
			array(
				'api_base' => 'https://care.example.com',
				'site_key' => 'hpk_k',
			)
		);
		$this->assertSame( array(), Embed::look_attributes( $s ), 'defaults print nothing' );

		$a = Embed::look_attributes(
			array_merge(
				$s,
				array(
					'primary_color'         => '#ff6600',
					'glow_color'            => '#00aa00',
					'launcher_border'       => 2,
					'launcher_border_color' => '#000000',
					'glow_speed'            => 1.5,
					'shake_every'           => 5,
					'shake_angle'           => 20,
					'launcher_shape'        => 'rounded',
					'panel_radius'          => 8,
					'font_scale'            => 110,
					'z_index'               => 50,
					'auto_open'             => 'desktop',
					'auto_open_delay'       => 8,
					'auto_open_quiet'       => 24,
					'teaser'                => 'Cần báo giá?',
					'teaser_delay'          => 3,
				)
			)
		);
		$this->assertSame(
			array(
				'data-color'                 => '#ff6600',
				'data-glow-color'            => '#00aa00',
				'data-launcher-border'       => '2',
				'data-launcher-border-color' => '#000000',
				'data-glow-speed'            => '1.5',
				'data-shake-every'           => '5',
				'data-shake-angle'           => '20',
				'data-radius'                => '8',
				'data-font-scale'            => '110',
				'data-launcher-shape'        => 'rounded',
				'data-z-index'               => '1000',
				'data-auto-open'             => 'desktop',
				'data-auto-open-delay'       => '8',
				'data-auto-open-quiet'       => '24',
				'data-teaser'                => 'Cần báo giá?',
				'data-teaser-delay'          => '3',
			),
			$a
		);

		// Border colour alone (no border) prints nothing; a hidden button hides the invitation too.
		$a = Embed::look_attributes(
			array_merge(
				$s,
				array(
					'launcher_border_color' => '#000000',
					'hide_launcher'         => true,
					'teaser'                => 'Hi',
					'launcher_color'        => 'bad',
				)
			)
		);
		$this->assertSame( array( 'data-hide-launcher' => '1' ), $a );

		// And they reach the script tag through attributes().
		$a = Embed::attributes( array_merge( $s, array( 'auto_open' => 'all' ) ) );
		$this->assertSame( 'all', $a['data-auto-open'] );
		$this->assertSame( '5', $a['data-auto-open-delay'] );
		// Default: open again on every page load, even after the visitor closed it.
		$this->assertSame( '0', $a['data-auto-open-quiet'] );
	}

	public function test_attributes_launcher_size_and_effect() {
		$s = array_merge(
			Options::defaults(),
			array(
				'api_base' => 'https://care.example.com',
				'site_key' => 'hpk_k',
			)
		);
		$a = Embed::attributes( $s );
		$this->assertArrayNotHasKey( 'data-launcher-size', $a );
		$this->assertArrayNotHasKey( 'data-launcher-size-mobile', $a );
		$this->assertSame( 'both', $a['data-launcher-effect'], 'glow + shake by default' );

		$a = Embed::attributes( array_merge( $s, array( 'launcher_size' => 72 ) ) );
		$this->assertSame( '72', $a['data-launcher-size'] );
		$this->assertSame( '56', $a['data-launcher-size-mobile'], 'phones keep 56 px instead of following the computer size' );

		$a = Embed::attributes( array_merge( $s, array( 'launcher_size' => 72, 'launcher_size_mobile' => 72 ) ) );
		$this->assertSame( '72', $a['data-launcher-size'] );
		$this->assertArrayNotHasKey( 'data-launcher-size-mobile', $a );

		$a = Embed::attributes( array_merge( $s, array( 'launcher_size_mobile' => 999, 'launcher_effect' => 'none' ) ) );
		$this->assertArrayNotHasKey( 'data-launcher-size', $a );
		$this->assertSame( '96', $a['data-launcher-size-mobile'] );
		$this->assertArrayNotHasKey( 'data-launcher-effect', $a );

		$a = Embed::attributes( array_merge( $s, array( 'launcher_effect' => 'spin' ) ) );
		$this->assertArrayNotHasKey( 'data-launcher-effect', $a );
	}

	/**
	 * Form before the chat: on (default) → data-prechat + required list + intro; off → data-prechat=off; care → nothing.
	 */
	public function test_attributes_prechat() {
		$s = array_merge(
			Options::defaults(),
			array(
				'api_base' => 'https://care.example.com',
				'site_key' => 'hpk_k',
			)
		);
		$a = Embed::attributes( $s );
		$this->assertSame( 'on', $a['data-prechat'] );
		$this->assertSame( 'name,phone', $a['data-prechat-required'] );
		$this->assertArrayNotHasKey( 'data-prechat-intro', $a );

		$a = Embed::attributes(
			array_merge(
				$s,
				array(
					'prechat_name_required' => false,
					'prechat_intro'         => 'Để lại SĐT để được báo giá',
				)
			)
		);
		$this->assertSame( 'phone', $a['data-prechat-required'] );
		$this->assertSame( 'Để lại SĐT để được báo giá', $a['data-prechat-intro'] );

		$a = Embed::attributes(
			array_merge(
				$s,
				array(
					'prechat_name_required'  => false,
					'prechat_phone_required' => false,
				)
			)
		);
		$this->assertSame( 'on', $a['data-prechat'] );
		$this->assertArrayNotHasKey( 'data-prechat-required', $a );

		$this->assertSame( 'off', Embed::attributes( array_merge( $s, array( 'prechat' => 'off' ) ) )['data-prechat'] );
		$care = Embed::attributes( array_merge( $s, array( 'prechat' => 'care' ) ) );
		foreach ( array( 'data-prechat', 'data-prechat-required', 'data-prechat-intro' ) as $k ) {
			$this->assertArrayNotHasKey( $k, $care );
		}
	}

	/**
	 * Staff photo: sent as data-staff-avatar only for an image attachment with an http(s) URL; independent of the logo.
	 */
	public function test_attributes_staff_avatar() {
		Functions\when( 'wp_attachment_is_image' )->alias(
			static function ( $id ) {
				return in_array( (int) $id, array( 7, 8 ), true );
			}
		);
		Functions\when( 'wp_get_attachment_image_url' )->alias(
			static function ( $id ) {
				return 7 === (int) $id ? 'https://shop.example.com/wp-content/uploads/staff-150x150.jpg' : 'data:image/png;base64,AAAA';
			}
		);
		$s = array_merge(
			Options::defaults(),
			array(
				'api_base' => 'https://care.example.com',
				'site_key' => 'hpk_k',
			)
		);
		$this->assertArrayNotHasKey( 'data-staff-avatar', Embed::attributes( $s ) );

		$a = Embed::attributes( array_merge( $s, array( 'staff_avatar_id' => 7 ) ) );
		$this->assertSame( 'https://shop.example.com/wp-content/uploads/staff-150x150.jpg', $a['data-staff-avatar'] );
		$this->assertArrayNotHasKey( 'data-avatar', $a );

		foreach ( array( 9, 8, 0 ) as $id ) {
			$a = Embed::attributes( array_merge( $s, array( 'staff_avatar_id' => $id ) ) );
			$this->assertArrayNotHasKey( 'data-staff-avatar', $a );
		}
	}

	/**
	 * Shared staff name: on by default with "Consultant"; the site's own name when set; off = no attribute
	 * (the widget then shows each staff member's own name).
	 */
	public function test_attributes_staff_name() {
		$s = array_merge(
			Options::defaults(),
			array(
				'api_base' => 'https://care.example.com',
				'site_key' => 'hpk_k',
			)
		);
		$this->assertSame( 'Consultant', Embed::attributes( $s )['data-staff-name'] );
		$this->assertSame( 'Tư vấn viên Hupuna', Embed::attributes( array_merge( $s, array( 'staff_name' => 'Tư vấn viên Hupuna' ) ) )['data-staff-name'] );
		$this->assertArrayNotHasKey( 'data-staff-name', Embed::attributes( array_merge( $s, array( 'staff_name_alias' => false, 'staff_name' => 'Tư vấn viên Hupuna' ) ) ) );
	}

	/**
	 * Only our external tag is changed; values are attribute-escaped; inline block untouched.
	 */
	public function test_tag_filter() {
		$this->options['hplc_settings'] = array(
			'api_base' => 'https://care.example.com',
			'site_key' => 'hpk_"onload="x',
			'delay'    => 3,
		);
		$inline = "<script id=\"hupuna-live-chat-js-before\">\nwindow.HupunaChat=1;\n</script>\n";
		$ext    = "<script src=\"https://care.example.com/widget/hupuna-chat.js\" id=\"hupuna-live-chat-js\" async data-wp-strategy=\"async\"></script>\n";

		$this->assertSame( 'x', Embed::tag( 'x', 'jquery' ) );
		$out = Embed::tag( $inline . $ext, 'hupuna-live-chat' );
		$this->assertStringStartsWith( $inline, $out );
		$this->assertStringContainsString( 'data-site-key="hpk_&quot;onload=&quot;x"', $out );
		$this->assertStringContainsString( 'data-delay="3"', $out );
		$this->assertStringNotContainsString( '"onload="', $out );
		$this->assertSame( 1, substr_count( $out, 'data-api-base=' ) );
	}

	/**
	 * Inline JSON cannot close the script tag or break the string.
	 */
	public function test_inline_context_is_script_safe() {
		$js = Embed::inline_context(
			array(
				'page' => array(
					'title' => '</script><script>alert(1)</script> & \'x\' "y"',
					'url'   => 'https://ve-tinh-1.example.com/a/b',
				),
			)
		);
		$this->assertStringNotContainsString( '</script', $js );
		$this->assertStringNotContainsString( '<script', $js );
		$this->assertStringContainsString( 'https://ve-tinh-1.example.com/a/b', $js );
		$this->assertStringStartsWith( 'window.HupunaChat=window.HupunaChat||{};', $js );
		$this->assertStringContainsString( 'q.push(["setContext",', $js );
	}

	/**
	 * Context text is what a visitor sees: no tags, no entities, Vietnamese intact, cut by characters.
	 */
	public function test_context_plain_text() {
		$this->assertSame( 'Hello world! – Vệ tinh 1', Context::plain_text( 'Hello world! &#8211; V&#7879; tinh 1', 200 ) );
		$this->assertSame( 'Màng PE "50cm" & lõi', Context::plain_text( "<b>Màng PE</b>\n &quot;50cm&quot; &amp; lõi", 200 ) );
		$this->assertSame( 'Vệ ti', Context::plain_text( 'Vệ tinh', 5 ) );
	}

	/**
	 * Cache plugins get our patterns / handle added, existing values kept.
	 */
	public function test_compat_lists() {
		$this->assertSame( array( 'a.js', 'hupuna-chat.js', 'HupunaChat' ), Compat::add_patterns( array( 'a.js' ) ) );
		$this->assertSame( array( 'hupuna-chat.js', 'HupunaChat' ), Compat::add_patterns( null ) );
		$this->assertSame( 'a.js, hupuna-chat.js, HupunaChat', Compat::add_patterns_csv( 'a.js,' ) );
		$this->assertSame( 'hupuna-chat.js, HupunaChat', Compat::add_patterns_csv( '' ) );
		$this->assertSame( array( 'x', 'hupuna-live-chat' ), Compat::add_handle( array( 'x' ) ) );
	}
}
