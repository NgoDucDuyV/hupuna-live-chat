<?php
/**
 * [hupuna_chat_button] — a button that opens the chat. Menu links to "#hupuna-chat" work too.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Shortcode.
 */
class Shortcode {

	/**
	 * Register.
	 *
	 * @return void
	 */
	public static function init() {
		add_shortcode( 'hupuna_chat_button', array( __CLASS__, 'render' ) );
	}

	/**
	 * Render.
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function render( $atts ) {
		$atts  = shortcode_atts(
			array(
				'text'  => __( 'Chat with us', 'hupuna-live-chat' ),
				'class' => '',
			),
			$atts,
			'hupuna_chat_button'
		);
		$extra = implode( ' ', array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $atts['class'] ) ) ) );
		return sprintf(
			'<button type="button" class="%s">%s</button>',
			esc_attr( trim( 'hupuna-chat-open ' . $extra ) ),
			esc_html( (string) $atts['text'] )
		);
	}
}
