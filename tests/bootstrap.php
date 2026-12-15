<?php
/**
 * Unit test bootstrap: no WordPress — WordPress functions are mocked with Brain Monkey.
 *
 * @package HupunaLiveChat
 */

require_once dirname( __DIR__ ) . '/vendor/autoload.php';

define( 'ABSPATH', __DIR__ . '/' );
define( 'HPLC_VERSION', '1.2.0' );
define( 'HPLC_FILE', dirname( __DIR__ ) . '/hupuna-live-chat.php' );
define( 'HPLC_DIR', dirname( __DIR__ ) . '/' );
define( 'HPLC_URL', 'https://wp.example.com/wp-content/plugins/hupuna-live-chat/' );
define( 'AUTH_KEY', 'test-auth-key-0123456789' );
define( 'SECURE_AUTH_SALT', 'test-secure-auth-salt-0123456789' );
define( 'MINUTE_IN_SECONDS', 60 );

if ( ! class_exists( 'WP_Error' ) ) {
	/**
	 * Minimal WP_Error.
	 */
	class WP_Error { // phpcs:ignore
		/**
		 * Message.
		 *
		 * @var string
		 */
		public $message;

		/**
		 * Constructor.
		 *
		 * @param string $code    Code.
		 * @param string $message Message.
		 */
		public function __construct( $code = '', $message = '' ) {
			$this->message = $message;
		}

		/**
		 * Message.
		 *
		 * @return string
		 */
		public function get_error_message() {
			return $this->message;
		}
	}
}

foreach ( array( 'options', 'crypto', 'api-client', 'connection', 'content', 'display-rules', 'context', 'embed', 'compat', 'cache', 'heartbeat', 'shortcode', 'site-health', 'privacy', 'admin', 'plugin' ) as $hplc_file ) {
	require_once HPLC_DIR . 'includes/class-' . $hplc_file . '.php';
}

require_once __DIR__ . '/unit/TestCase.php';
