<?php
/**
 * Display rules.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat\Tests;

use Hupuna\LiveChat\Display_Rules;
use Hupuna\LiveChat\Options;

/**
 * Display rule tests.
 */
class DisplayRulesTest extends TestCase {

	/**
	 * Connected settings.
	 *
	 * @param array $over Overrides.
	 * @return array
	 */
	private function settings( array $over = array() ) {
		return array_merge(
			Options::defaults(),
			array(
				'api_base' => 'https://care.example.com',
				'site_key' => 'hpk_' . str_repeat( 'a', 24 ),
			),
			$over
		);
	}

	/**
	 * Request.
	 *
	 * @param array $over Overrides.
	 * @return array
	 */
	private function req( array $over = array() ) {
		return array_merge(
			array(
				'is_admin_user' => false,
				'page_type'     => 'post',
				'path'          => '/bai-viet/mang-pe',
			),
			$over
		);
	}

	/**
	 * Decision matrix.
	 */
	public function test_should_render() {
		$this->assertTrue( Display_Rules::should_render( $this->settings(), $this->req() ) );
		$this->assertFalse( Display_Rules::should_render( $this->settings( array( 'site_key' => '' ) ), $this->req() ), 'not connected' );
		$this->assertFalse( Display_Rules::should_render( $this->settings( array( 'api_base' => '' ) ), $this->req() ), 'no address' );
		$this->assertFalse( Display_Rules::should_render( $this->settings( array( 'enabled' => false ) ), $this->req() ), 'turned off' );
		$this->assertTrue( Display_Rules::should_render( $this->settings(), $this->req( array( 'is_admin_user' => true ) ) ), 'admin sees it by default' );
		$this->assertFalse( Display_Rules::should_render( $this->settings( array( 'hide_for_admins' => true ) ), $this->req( array( 'is_admin_user' => true ) ) ), 'admin hidden' );
		$this->assertTrue( Display_Rules::should_render( $this->settings( array( 'hide_for_admins' => false ) ), $this->req( array( 'is_admin_user' => true ) ) ), 'admin allowed' );
		$this->assertFalse( Display_Rules::should_render( $this->settings( array( 'hide_on' => array( 'post' ) ) ), $this->req() ), 'page type hidden' );
		$this->assertTrue( Display_Rules::should_render( $this->settings( array( 'hide_on' => array( 'checkout' ) ) ), $this->req() ), 'other type hidden' );
		$this->assertFalse( Display_Rules::should_render( $this->settings( array( 'exclude_urls' => '/bai-viet/*' ) ), $this->req() ), 'url excluded' );
	}

	/**
	 * Request URI is percent-decoded (Vietnamese slugs survive) and stripped of control characters.
	 */
	public function test_normalize_path() {
		$this->assertSame( '/sản-phẩm/màng-pe?x=1', Display_Rules::normalize_path( '/s%E1%BA%A3n-ph%E1%BA%A9m/m%C3%A0ng-pe?x=1' ) );
		$this->assertSame( '/ab', Display_Rules::normalize_path( '/a%0D%0Ab' ) );
		$this->assertSame( '/', Display_Rules::normalize_path( '' ) );
		$this->assertSame( '/x', Display_Rules::normalize_path( 'x' ) );

		$_SERVER['REQUEST_URI'] = '/s%E1%BA%A3n-ph%E1%BA%A9m/';
		$this->assertTrue( Display_Rules::url_excluded( Display_Rules::request_path(), '/sản-phẩm' ) );
		unset( $_SERVER['REQUEST_URI'] );
		$this->assertSame( '/', Display_Rules::request_path() );
	}

	/**
	 * URL patterns.
	 *
	 * @return array
	 */
	public function url_cases() {
		return array(
			array( '/checkout', '/checkout*', true ),
			array( '/checkout/order-received/12', '/checkout*', true ),
			array( '/check', '/checkout*', false ),
			array( '/blog/', '/blog', true ),
			array( '/blog/post-1', '/blog', false ),
			array( '/blog/post-1', '/blog/*', true ),
			array( '/?preview=true', '*?preview=true', true ),
			array( '/landing?utm=x', '/landing', true ),
			array( '/LANDING', '/landing', true ),
			array( '/landing', 'https://ve-tinh-1.example.com/landing', true ),
			array( '/a.b', '/a.b', true ),
			array( '/axb', '/a.b', false ),
			array( '/x', "\n\n  \n", false ),
			array( '/x', "/y\n/x", true ),
			array( '/x', '#(.*)#', false ),
			array( '/sản-phẩm/màng-pe', '/sản-phẩm/*', true ),
			array( '/sản-phẩm/màng-pe', '/s%E1%BA%A3n-ph%E1%BA%A9m/*', true ),
		);
	}

	/**
	 * Patterns are literal except "*".
	 *
	 * @dataProvider url_cases
	 * @param string $path     Path.
	 * @param string $patterns Patterns.
	 * @param bool   $expected Excluded.
	 */
	public function test_url_excluded( $path, $patterns, $expected ) {
		$this->assertSame( $expected, Display_Rules::url_excluded( $path, $patterns ) );
	}
}
