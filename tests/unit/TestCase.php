<?php
/**
 * Base test case: Brain Monkey + an in-memory options table.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat\Tests;

use Brain\Monkey;
use Brain\Monkey\Functions;
use Yoast\PHPUnitPolyfills\TestCases\TestCase as PolyfillTestCase;

/**
 * Base.
 */
abstract class TestCase extends PolyfillTestCase {

	/**
	 * Fake wp_options.
	 *
	 * @var array<string,mixed>
	 */
	protected $options = array();

	/**
	 * Autoload flag per option.
	 *
	 * @var array<string,bool>
	 */
	protected $autoload = array();

	/**
	 * Cron state.
	 *
	 * @var array<string,int>
	 */
	protected $cron = array();

	/**
	 * Set up.
	 */
	protected function set_up() {
		parent::set_up();
		Monkey\setUp();
		$this->options  = array();
		$this->autoload = array();
		$this->cron     = array();

		Functions\stubTranslationFunctions();
		Functions\stubEscapeFunctions();
		Functions\stubs(
			array(
				'wp_parse_url'        => static function ( $url, $component = -1 ) {
					return parse_url( $url, $component ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
				},
				'wp_json_encode'      => static function ( $data, $flags = 0 ) {
					return json_encode( $data, $flags ); // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
				},
				'wp_strip_all_tags'   => static function ( $s ) {
					return trim( strip_tags( (string) $s ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
				},
				'sanitize_text_field' => static function ( $s ) {
					return trim( preg_replace( '/[\r\n\t ]+/', ' ', strip_tags( (string) $s ) ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.strip_tags_strip_tags
				},
				'sanitize_key'        => static function ( $s ) {
					return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $s ) );
				},
				'sanitize_html_class' => static function ( $s ) {
					return preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $s );
				},
				'wp_unslash'          => static function ( $v ) {
					return $v;
				},
				'is_wp_error'         => static function ( $v ) {
					return $v instanceof \WP_Error;
				},
				'home_url'            => static function ( $path = '' ) {
					return 'https://ve-tinh-1.example.com' . ( '' === $path ? '' : '/' . ltrim( $path, '/' ) );
				},
				'get_bloginfo'        => static function ( $what ) {
					return 'version' === $what ? '6.7.1' : 'Vệ tinh 1';
				},
				'is_multisite'        => false,
				'plugin_basename'     => 'hupuna-live-chat/hupuna-live-chat.php',
				'get_option'          => function ( $name, $default = false ) {
					return array_key_exists( $name, $this->options ) ? $this->options[ $name ] : $default;
				},
				'update_option'       => function ( $name, $value, $autoload = null ) {
					$this->options[ $name ]  = $value;
					$this->autoload[ $name ] = (bool) $autoload;
					return true;
				},
				'delete_option'       => function ( $name ) {
					unset( $this->options[ $name ] );
					return true;
				},
				'wp_next_scheduled'   => function ( $hook ) {
					return isset( $this->cron[ $hook ] ) ? $this->cron[ $hook ] : false;
				},
				'wp_schedule_event'   => function ( $ts, $recurrence, $hook ) {
					$this->cron[ $hook ] = $ts;
					return true;
				},
				'wp_clear_scheduled_hook' => function ( $hook ) {
					unset( $this->cron[ $hook ] );
					return 1;
				},
				'wp_remote_retrieve_response_code' => static function ( $r ) {
					return isset( $r['response']['code'] ) ? $r['response']['code'] : '';
				},
				'wp_remote_retrieve_body' => static function ( $r ) {
					return isset( $r['body'] ) ? $r['body'] : '';
				},
			)
		);
	}

	/**
	 * Tear down.
	 */
	protected function tear_down() {
		Monkey\tearDown();
		parent::tear_down();
	}

	/**
	 * Fake HTTP response.
	 *
	 * @param int   $code Status.
	 * @param mixed $json Body (array → JSON, string as is).
	 * @return array
	 */
	protected static function response( $code, $json ) {
		return array(
			'response' => array( 'code' => $code ),
			'body'     => is_string( $json ) ? $json : json_encode( $json ), // phpcs:ignore WordPress.WP.AlternativeFunctions.json_encode_json_encode
		);
	}
}
