<?php
/**
 * Loads the chat script from Hupuna Care on the front end.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Front-end embed.
 */
class Embed {

	const HANDLE = 'hupuna-live-chat';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_filter( 'script_loader_tag', array( __CLASS__, 'tag' ), 10, 2 );
	}

	/**
	 * Script URL served by Care.
	 *
	 * @param string $api_base Care origin.
	 * @return string
	 */
	public static function script_url( $api_base ) {
		return rtrim( $api_base, '/' ) . '/widget/hupuna-chat.js';
	}

	/**
	 * Cache-busting version for the Care-hosted widget: changes every hour.
	 *
	 * @param int|null $now Unix time (tests).
	 * @return string
	 */
	public static function script_version( $now = null ) {
		return HPLC_VERSION . '.' . gmdate( 'YmdH', null === $now ? time() : (int) $now );
	}

	/**
	 * Enqueue when the display rules allow it.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( is_admin() || is_feed() || is_embed() || ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() ) ) {
			return;
		}
		$s = Options::get();
		if ( ! Display_Rules::should_render( $s, Display_Rules::current_request() ) ) {
			return;
		}
		// The file is served by Care and updated there without a plugin release: an hourly version makes
		// browsers pick up a new widget within the hour instead of keeping a stale copy.
		wp_register_script(
			self::HANDLE,
			self::script_url( $s['api_base'] ),
			array(),
			self::script_version(),
			array(
				'in_footer' => true,
				'strategy'  => 'async',
			)
		);
		wp_add_inline_script( self::HANDLE, self::inline_context( Context::current( $s ) ), 'before' );
		wp_enqueue_script( self::HANDLE );
	}

	/**
	 * Inline queue call. wp_json_encode escapes "</script>" via JSON_HEX_TAG.
	 *
	 * @param array<string,mixed> $ctx Context.
	 * @return string
	 */
	public static function inline_context( array $ctx ) {
		$json = wp_json_encode( $ctx, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES );
		return 'window.HupunaChat=window.HupunaChat||{};window.HupunaChat.q=window.HupunaChat.q||[];window.HupunaChat.q.push(["setContext",' . ( $json ? $json : '{}' ) . ']);';
	}

	/**
	 * Data attributes the widget reads + "do not optimise" hints for cache plugins.
	 *
	 * @param array<string,mixed> $s Settings.
	 * @return array<string,string>
	 */
	public static function attributes( array $s ) {
		$attrs = array(
			'data-site-key'    => (string) $s['site_key'],
			'data-api-base'    => (string) $s['api_base'],
			'data-cfasync'     => 'false',
			'data-no-optimize' => '1',
			'data-no-minify'   => '1',
			'data-no-defer'    => '1',
		);
		if ( (int) $s['delay'] > 0 ) {
			$attrs['data-delay'] = (string) (int) $s['delay'];
		}
		if ( 'all' !== $s['device'] ) {
			$attrs['data-device'] = (string) $s['device'];
		}
		// Launcher placement chosen in the plugin overrides the Care default (side + px from the edges).
		if ( ! empty( $s['position'] ) ) {
			$attrs['data-position'] = (string) $s['position'];
		}
		$d = Options::defaults();
		foreach ( array( 'offset_x', 'offset_y', 'offset_x_mobile', 'offset_y_mobile' ) as $k ) {
			$v = isset( $s[ $k ] ) ? (int) $s[ $k ] : (int) $d[ $k ];
			if ( $v !== (int) $d[ $k ] ) {
				$max = 'offset_y' === $k || 'offset_y_mobile' === $k ? Options::OFFSET_Y_MAX : Options::OFFSET_MAX;
				$attrs[ 'data-' . str_replace( '_', '-', $k ) ] = (string) max( 0, min( $max, $v ) );
			}
		}
		// Chat window size on computers: only when changed (the widget default is 380 × 620).
		$sizes = array(
			'panel_width'  => array( 'data-width', Options::PANEL_W_MIN, Options::PANEL_W_MAX ),
			'panel_height' => array( 'data-height', Options::PANEL_H_MIN, Options::PANEL_H_MAX ),
		);
		foreach ( $sizes as $k => $spec ) {
			$v = isset( $s[ $k ] ) ? (int) $s[ $k ] : (int) $d[ $k ];
			if ( $v !== (int) $d[ $k ] ) {
				$attrs[ $spec[0] ] = (string) max( $spec[1], min( $spec[2], $v ) );
			}
		}
		// Chat button size. The widget uses 56 px on computers and, on phones, the computer size: so print the
		// computer size only when changed, and the phone size whenever it differs from the computer size.
		$fit    = function ( $key ) use ( $s, $d ) {
			$v = isset( $s[ $key ] ) ? (int) $s[ $key ] : (int) $d[ $key ];
			return max( Options::LAUNCHER_SIZE_MIN, min( Options::LAUNCHER_SIZE_MAX, $v ) );
		};
		$size   = $fit( 'launcher_size' );
		$size_m = $fit( 'launcher_size_mobile' );
		if ( Options::LAUNCHER_SIZE_DEFAULT !== $size ) {
			$attrs['data-launcher-size'] = (string) $size;
		}
		if ( $size_m !== $size ) {
			$attrs['data-launcher-size-mobile'] = (string) $size_m;
		}
		// Attention effect: the widget shows none unless told, so "none" needs no attribute.
		$effect = isset( $s['launcher_effect'] ) ? (string) $s['launcher_effect'] : 'none';
		if ( 'none' !== $effect && in_array( $effect, Options::LAUNCHER_EFFECTS, true ) ) {
			$attrs['data-launcher-effect'] = $effect;
		}
		// Fine-tuning: only what differs from the defaults is printed (the widget keeps its own defaults and clamps again).
		foreach ( self::look_attributes( $s ) as $attr => $value ) {
			$attrs[ $attr ] = $value;
		}
		// Avatar / logo chosen in the plugin overrides the Care image; optionally shown on the chat button too.
		$avatar = self::avatar_url( isset( $s['avatar_id'] ) ? (int) $s['avatar_id'] : 0 );
		if ( '' !== $avatar ) {
			$attrs['data-avatar'] = $avatar;
			if ( isset( $s['launcher_icon'] ) && 'avatar' === $s['launcher_icon'] ) {
				$attrs['data-launcher'] = 'avatar';
			}
		}
		// Photo next to staff replies; without it the widget shows the staff member's initial on a grey disc.
		// Form before the chat (name / phone / note): "care" = leave it to Hupuna Care.
		$prechat = isset( $s['prechat'] ) ? (string) $s['prechat'] : 'care';
		if ( 'off' === $prechat ) {
			$attrs['data-prechat'] = 'off';
		} elseif ( 'on' === $prechat ) {
			$attrs['data-prechat'] = 'on';
			$required              = array();
			if ( ! empty( $s['prechat_name_required'] ) ) {
				$required[] = 'name';
			}
			if ( ! empty( $s['prechat_phone_required'] ) ) {
				$required[] = 'phone';
			}
			if ( $required ) {
				$attrs['data-prechat-required'] = implode( ',', $required );
			}
			if ( isset( $s['prechat_intro'] ) && '' !== (string) $s['prechat_intro'] ) {
				$attrs['data-prechat-intro'] = (string) $s['prechat_intro'];
			}
		}
		$staff_avatar = self::avatar_url( isset( $s['staff_avatar_id'] ) ? (int) $s['staff_avatar_id'] : 0 );
		if ( '' !== $staff_avatar ) {
			$attrs['data-staff-avatar'] = $staff_avatar;
		}
		// One shared, professional name for every staff member; off = each staff member's own first name (from Care).
		if ( ! empty( $s['staff_name_alias'] ) ) {
			$name                     = isset( $s['staff_name'] ) ? trim( (string) $s['staff_name'] ) : '';
			$attrs['data-staff-name'] = '' !== $name ? $name : __( 'Consultant', 'hupuna-live-chat' );
		}
		return $attrs;
	}

	/**
	 * Colours, glow / shake tuning, shape, layer, auto-open and invitation bubble: only values that differ
	 * from the defaults, so a site that changed nothing prints nothing.
	 *
	 * @param array<string,mixed> $s Settings.
	 * @return array<string,string>
	 */
	public static function look_attributes( array $s ) {
		$d     = Options::defaults();
		$v     = Options::sanitize( array_merge( $d, $s ) );
		$attrs = array();
		$color = array(
			'primary_color'  => 'data-color',
			'launcher_color' => 'data-launcher-color',
			'glow_color'     => 'data-glow-color',
		);
		foreach ( $color as $k => $attr ) {
			if ( '' !== $v[ $k ] ) {
				$attrs[ $attr ] = $v[ $k ];
			}
		}
		if ( $v['launcher_border'] > 0 ) {
			$attrs['data-launcher-border'] = (string) $v['launcher_border'];
			if ( $v['launcher_border_color'] !== $d['launcher_border_color'] ) {
				$attrs['data-launcher-border-color'] = $v['launcher_border_color'];
			}
		}
		$tune = array(
			'glow_speed'   => 'data-glow-speed',
			'glow_size'    => 'data-glow-size',
			'glow_opacity' => 'data-glow-opacity',
			'shake_every'  => 'data-shake-every',
			'shake_angle'  => 'data-shake-angle',
			'panel_radius' => 'data-radius',
			'font_scale'   => 'data-font-scale',
		);
		foreach ( $tune as $k => $attr ) {
			if ( abs( (float) $v[ $k ] - (float) $d[ $k ] ) > 0.001 ) {
				$attrs[ $attr ] = self::num( $v[ $k ] );
			}
		}
		if ( 'rounded' === $v['launcher_shape'] ) {
			$attrs['data-launcher-shape'] = 'rounded';
		}
		if ( $v['z_index'] > 0 ) {
			$attrs['data-z-index'] = (string) max( 1000, (int) $v['z_index'] );
		}
		if ( $v['hide_launcher'] ) {
			$attrs['data-hide-launcher'] = '1';
		}
		if ( 'off' !== $v['auto_open'] ) {
			$attrs['data-auto-open']       = $v['auto_open'];
			$attrs['data-auto-open-delay'] = (string) (int) $v['auto_open_delay'];
			$attrs['data-auto-open-quiet'] = (string) (int) $v['auto_open_quiet'];
		}
		if ( '' !== $v['teaser'] && ! $v['hide_launcher'] ) {
			$attrs['data-teaser']       = $v['teaser'];
			$attrs['data-teaser-delay'] = (string) (int) $v['teaser_delay'];
		}
		return $attrs;
	}

	/**
	 * Number with "." as decimal point and no trailing ".0" (locale-proof).
	 *
	 * @param int|float $n Number.
	 * @return string
	 */
	private static function num( $n ) {
		$n = round( (float) $n, 1 );
		return floor( $n ) === $n ? (string) (int) $n : number_format( $n, 1, '.', '' );
	}

	/**
	 * URL of the chosen avatar / logo (square thumbnail), or '' when none, not an image, or not http(s).
	 *
	 * @param int $id Attachment ID.
	 * @return string
	 */
	public static function avatar_url( $id ) {
		$id = (int) $id;
		if ( $id <= 0 || ! wp_attachment_is_image( $id ) ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $id, 'thumbnail' );
		if ( ! is_string( $url ) || strlen( $url ) > 500 ) {
			return '';
		}
		$scheme = strtolower( (string) wp_parse_url( $url, PHP_URL_SCHEME ) );
		return in_array( $scheme, array( 'http', 'https' ), true ) ? $url : '';
	}

	/**
	 * Add the attributes to our <script src> tag only.
	 *
	 * @param string $tag    Tag HTML.
	 * @param string $handle Handle.
	 * @return string
	 */
	public static function tag( $tag, $handle ) {
		if ( self::HANDLE !== $handle ) {
			return $tag;
		}
		$html = '';
		foreach ( self::attributes( Options::get() ) as $name => $value ) {
			$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		// Only the external tag has " src=" — the inline "before" block is untouched.
		return preg_replace( '/<script(?=[^>]*\ssrc=)/', '<script' . $html, $tag, 1 );
	}
}
