<?php
/**
 * Suggested text for Settings → Privacy.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Privacy policy content.
 */
class Privacy {

	/**
	 * Register.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'add_policy_text' ) );
	}

	/**
	 * Add the suggested paragraph.
	 *
	 * @return void
	 */
	public static function add_policy_text() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}
		$text = '<p class="privacy-policy-tutorial">' . esc_html__( 'Hupuna Live Chat loads a chat window from your Hupuna Care server. Review and adapt this text.', 'hupuna-live-chat' ) . '</p>'
			. '<p><strong class="privacy-policy-tutorial">' . esc_html__( 'Suggested text:', 'hupuna-live-chat' ) . '</strong> '
			. esc_html__( 'When you use the chat on this website, the messages, files and contact details you send, the page you are viewing and basic technical data (browser, approximate time) are sent to our customer care system so that our assistant and staff can answer you. Replies may be written by an automated assistant. The chat stores a small session token in your browser so you can continue the conversation. You can ask us to delete your chat history at any time.', 'hupuna-live-chat' )
			. '</p>';
		wp_add_privacy_policy_content( __( 'Hupuna Live Chat', 'hupuna-live-chat' ), wp_kses_post( $text ) );
	}
}
