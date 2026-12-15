<?php
/**
 * Plugin settings: defaults, read, sanitize.
 *
 * Two options:
 * - hplc_settings   (autoload): display settings + Care address + site key. Nothing secret.
 * - hplc_connection (no autoload): site name, encrypted site secret, heartbeat status.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Settings store.
 */
class Options {

	const SETTINGS   = 'hplc_settings';
	const CONNECTION = 'hplc_connection';

	const SITE_KEY_PATTERN     = '/^hpk_[A-Za-z0-9_-]{24}$/';
	const CONNECT_CODE_PATTERN = '/^HPC-[2-9A-HJKMNP-Z]{4}-[2-9A-HJKMNP-Z]{4}$/';

	/** Page types an admin can hide the chat on. */
	const PAGE_TYPES = array( 'front', 'post', 'page', 'archive', 'search', 'product', 'cart', 'checkout', 'account' );

	/** Launcher position: "" = follow the Care setting. Offsets in px from the screen edge. */
	const POSITIONS    = array( '', 'right', 'left' );
	const OFFSET_MAX   = 500;
	const OFFSET_Y_MAX = 800;

	/** Chat window size on computers (px). Phones always use the full screen. */
	const PANEL_W_MIN = 320;
	const PANEL_W_MAX = 560;
	const PANEL_H_MIN = 420;
	const PANEL_H_MAX = 900;

	/** What the round chat button shows: the chat icon, or the avatar / logo chosen below. */
	const LAUNCHER_ICONS = array( 'chat', 'avatar' );

	/** Round chat button size (px), set separately for computers and phones. */
	const LAUNCHER_SIZE_MIN     = 40;
	const LAUNCHER_SIZE_MAX     = 96;
	const LAUNCHER_SIZE_DEFAULT = 56;

	/** Attention effect on the chat button: none, a glowing ring, a gentle shake, or both. */
	const LAUNCHER_EFFECTS = array( 'none', 'glow', 'shake', 'both' );

	/** Button shape: circle or rounded square. */
	const LAUNCHER_SHAPES = array( 'circle', 'rounded' );

	/** Open the chat by itself after a delay: never, on computers, on phones, or everywhere. */
	const AUTO_OPEN_MODES = array( 'off', 'desktop', 'mobile', 'all' );

	/** Characters of the invitation bubble next to the chat button. */
	const TEASER_MAX = 140;

	/** Shared staff name shown to visitors (e.g. "Tư vấn viên Hupuna"), in characters. */
	const STAFF_NAME_MAX = 40;

	/**
	 * Fine-tuning limits: [ min, max ] (same numbers as the widget, which clamps them again).
	 * glow_speed and shake_every are seconds with one decimal; the others are whole numbers.
	 */
	const LOOK_LIMITS = array(
		'launcher_border' => array( 0, 8 ),
		'glow_speed'      => array( 0.8, 6 ),
		'glow_size'       => array( 110, 250 ),
		'glow_opacity'    => array( 10, 90 ),
		'shake_every'     => array( 2, 20 ),
		'shake_angle'     => array( 4, 30 ),
		'panel_radius'    => array( 0, 28 ),
		'font_scale'      => array( 85, 125 ),
		'z_index'         => array( 0, 2147483600 ),
		'auto_open_delay' => array( 0, 120 ),
		// Hours a visitor who closed the chat is left alone (0 = open again on every page load / refresh).
		'auto_open_quiet' => array( 0, 720 ),
		'teaser_delay'    => array( 0, 120 ),
	);

	/** Form before the chat: as set in Hupuna Care, always on, or always off on this website. */
	const PRECHAT_MODES = array( 'care', 'on', 'off' );

	/** Characters of the short text above the form. */
	const PRECHAT_INTRO_MAX = 300;

	const MAX_EXCLUDE_LINES = 50;
	const MAX_LINE_LENGTH   = 200;

	/**
	 * Default settings.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'api_base'               => defined( 'HPLC_DEFAULT_API_BASE' ) ? (string) HPLC_DEFAULT_API_BASE : '',
			'site_key'               => '',
			'enabled'                => true,
			'hide_for_admins'        => false,
			'hide_on'                => array(),
			'exclude_urls'           => '',
			'device'                 => 'all',
			'delay'                  => 0,
			'product_context'        => true,
			'hide_notice'            => false,
			'position'               => '',
			'offset_x'               => 20,
			'offset_y'               => 20,
			'offset_x_mobile'        => 16,
			'offset_y_mobile'        => 16,
			'panel_width'            => 380,
			'panel_height'           => 620,
			'avatar_id'              => 0,
			'staff_avatar_id'        => 0,
			// Visitors see one professional name for every staff member ("" = the translated "Consultant").
			'staff_name_alias'       => true,
			'staff_name'             => '',
			'launcher_icon'          => 'chat',
			'launcher_size'          => 56,
			'launcher_size_mobile'   => 56,
			// Glow + shake by default so the button is noticed; visitors who reduce motion see no animation.
			'launcher_effect'        => 'both',
			// Colours: "" = follow Hupuna Care (main colour) / the main colour (button) / the button colour (glow).
			'primary_color'          => '',
			'launcher_color'         => '',
			'glow_color'             => '',
			'launcher_border'        => 0,
			'launcher_border_color'  => '#ffffff',
			'glow_speed'             => 2.4,
			'glow_size'              => 175,
			'glow_opacity'           => 50,
			'shake_every'            => 3.5,
			'shake_angle'            => 14,
			'launcher_shape'         => 'circle',
			'panel_radius'           => 20,
			'font_scale'             => 100,
			// 0 = the widget default (very high, above almost every theme layer).
			'z_index'                => 0,
			'hide_launcher'          => false,
			'auto_open'              => 'off',
			'auto_open_delay'        => 5,
			'auto_open_quiet'        => 0,
			'teaser'                 => '',
			'teaser_delay'           => 4,
			// Form before the chat (name, phone, note): on by default so every visitor can be called back.
			'prechat'                => 'on',
			'prechat_name_required'  => true,
			'prechat_phone_required' => true,
			'prechat_intro'          => '',
		);
	}

	/**
	 * Current settings merged over defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function get() {
		$saved = get_option( self::SETTINGS, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Update some settings keys (sanitized) and keep the others.
	 *
	 * @param array<string,mixed> $changes Raw values.
	 * @return array<string,mixed> Saved settings.
	 */
	public static function update( array $changes ) {
		$next = self::sanitize( array_merge( self::get(), $changes ) );
		update_option( self::SETTINGS, $next, true );
		return $next;
	}

	/**
	 * Whitelist + type every setting. Unknown keys are dropped.
	 *
	 * @param array<string,mixed> $raw Raw settings.
	 * @return array<string,mixed>
	 */
	public static function sanitize( array $raw ) {
		$d   = self::defaults();
		$out = array();

		$out['api_base'] = self::sanitize_api_base( isset( $raw['api_base'] ) ? (string) $raw['api_base'] : '' );
		$key             = isset( $raw['site_key'] ) ? trim( (string) $raw['site_key'] ) : '';
		$out['site_key'] = preg_match( self::SITE_KEY_PATTERN, $key ) ? $key : '';

		foreach ( array( 'enabled', 'hide_for_admins', 'product_context', 'hide_notice', 'prechat_name_required', 'prechat_phone_required', 'hide_launcher', 'staff_name_alias' ) as $flag ) {
			$out[ $flag ] = isset( $raw[ $flag ] ) ? (bool) $raw[ $flag ] : $d[ $flag ];
		}

		$hide_on        = isset( $raw['hide_on'] ) && is_array( $raw['hide_on'] ) ? array_map( 'strval', $raw['hide_on'] ) : array();
		$out['hide_on'] = array_values( array_intersect( self::PAGE_TYPES, $hide_on ) );

		$out['exclude_urls'] = self::sanitize_lines( isset( $raw['exclude_urls'] ) ? (string) $raw['exclude_urls'] : '' );

		$device        = isset( $raw['device'] ) ? (string) $raw['device'] : 'all';
		$out['device'] = in_array( $device, array( 'all', 'desktop', 'mobile' ), true ) ? $device : 'all';

		$delay        = isset( $raw['delay'] ) ? (int) $raw['delay'] : 0;
		$out['delay'] = max( 0, min( 120, $delay ) );

		$position        = isset( $raw['position'] ) ? (string) $raw['position'] : '';
		$out['position'] = in_array( $position, self::POSITIONS, true ) ? $position : '';
		foreach ( array( 'offset_x', 'offset_y', 'offset_x_mobile', 'offset_y_mobile' ) as $k ) {
			$v         = isset( $raw[ $k ] ) && is_numeric( $raw[ $k ] ) ? (int) $raw[ $k ] : $d[ $k ];
			$out[ $k ] = max( 0, min( 'offset_y' === $k || 'offset_y_mobile' === $k ? self::OFFSET_Y_MAX : self::OFFSET_MAX, $v ) );
		}
		$width               = isset( $raw['panel_width'] ) && is_numeric( $raw['panel_width'] ) ? (int) $raw['panel_width'] : $d['panel_width'];
		$out['panel_width']  = max( self::PANEL_W_MIN, min( self::PANEL_W_MAX, $width ) );
		$height              = isset( $raw['panel_height'] ) && is_numeric( $raw['panel_height'] ) ? (int) $raw['panel_height'] : $d['panel_height'];
		$out['panel_height'] = max( self::PANEL_H_MIN, min( self::PANEL_H_MAX, $height ) );

		// Avatar / logo: a Media Library attachment ID (the image URL is looked up when the page is built).
		$avatar           = isset( $raw['avatar_id'] ) && is_numeric( $raw['avatar_id'] ) ? (int) $raw['avatar_id'] : 0;
		$out['avatar_id'] = max( 0, $avatar );
		// Photo shown next to replies from staff (any staff member) — a Media Library attachment ID too.
		$staff                  = isset( $raw['staff_avatar_id'] ) && is_numeric( $raw['staff_avatar_id'] ) ? (int) $raw['staff_avatar_id'] : 0;
		$out['staff_avatar_id'] = max( 0, $staff );
		$staff_name             = isset( $raw['staff_name'] ) && is_scalar( $raw['staff_name'] ) ? (string) $raw['staff_name'] : '';
		$staff_name             = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $staff_name ) ) );
		$out['staff_name']      = function_exists( 'mb_substr' ) ? mb_substr( $staff_name, 0, self::STAFF_NAME_MAX, 'UTF-8' ) : substr( $staff_name, 0, self::STAFF_NAME_MAX );
		$icon                   = isset( $raw['launcher_icon'] ) ? (string) $raw['launcher_icon'] : 'chat';
		$out['launcher_icon']   = in_array( $icon, self::LAUNCHER_ICONS, true ) ? $icon : 'chat';
		foreach ( array( 'launcher_size', 'launcher_size_mobile' ) as $k ) {
			$v         = isset( $raw[ $k ] ) && is_numeric( $raw[ $k ] ) ? (int) $raw[ $k ] : $d[ $k ];
			$out[ $k ] = max( self::LAUNCHER_SIZE_MIN, min( self::LAUNCHER_SIZE_MAX, $v ) );
		}
		$effect                 = isset( $raw['launcher_effect'] ) ? (string) $raw['launcher_effect'] : $d['launcher_effect'];
		$out['launcher_effect'] = in_array( $effect, self::LAUNCHER_EFFECTS, true ) ? $effect : $d['launcher_effect'];

		// Colours: #rrggbb only (lower case); anything else = empty (follow the default).
		foreach ( array( 'primary_color', 'launcher_color', 'glow_color', 'launcher_border_color' ) as $k ) {
			$out[ $k ] = self::hex_color( isset( $raw[ $k ] ) ? $raw[ $k ] : '', $d[ $k ] );
		}
		foreach ( self::LOOK_LIMITS as $k => $lim ) {
			$is_dec    = 'glow_speed' === $k || 'shake_every' === $k;
			$v         = isset( $raw[ $k ] ) && is_numeric( $raw[ $k ] ) ? (float) $raw[ $k ] : (float) $d[ $k ];
			$v         = max( $lim[0], min( $lim[1], $v ) );
			$out[ $k ] = $is_dec ? round( $v, 1 ) : (int) round( $v );
		}
		$shape                 = isset( $raw['launcher_shape'] ) ? (string) $raw['launcher_shape'] : $d['launcher_shape'];
		$out['launcher_shape'] = in_array( $shape, self::LAUNCHER_SHAPES, true ) ? $shape : $d['launcher_shape'];
		$auto                  = isset( $raw['auto_open'] ) ? (string) $raw['auto_open'] : $d['auto_open'];
		$out['auto_open']      = in_array( $auto, self::AUTO_OPEN_MODES, true ) ? $auto : $d['auto_open'];
		$teaser                = isset( $raw['teaser'] ) && is_scalar( $raw['teaser'] ) ? (string) $raw['teaser'] : '';
		$teaser                = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $teaser ) ) );
		$out['teaser']         = function_exists( 'mb_substr' ) ? mb_substr( $teaser, 0, self::TEASER_MAX, 'UTF-8' ) : substr( $teaser, 0, self::TEASER_MAX );

		$prechat              = isset( $raw['prechat'] ) ? (string) $raw['prechat'] : $d['prechat'];
		$out['prechat']       = in_array( $prechat, self::PRECHAT_MODES, true ) ? $prechat : $d['prechat'];
		$intro                = isset( $raw['prechat_intro'] ) && is_scalar( $raw['prechat_intro'] ) ? (string) $raw['prechat_intro'] : '';
		$intro                = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $intro ) ) );
		$out['prechat_intro'] = function_exists( 'mb_substr' ) ? mb_substr( $intro, 0, self::PRECHAT_INTRO_MAX, 'UTF-8' ) : substr( $intro, 0, self::PRECHAT_INTRO_MAX );

		return $out;
	}

	/**
	 * Colour as #rrggbb (lower case), or the fallback.
	 *
	 * @param mixed  $value    Raw value.
	 * @param string $fallback Value when invalid or empty.
	 * @return string
	 */
	public static function hex_color( $value, $fallback = '' ) {
		$value = is_scalar( $value ) ? strtolower( trim( (string) $value ) ) : '';
		return preg_match( '/^#[0-9a-f]{6}$/', $value ) ? $value : (string) $fallback;
	}

	/** The Hupuna Care address suggested on the Connection tab (the live server). */
	const SUGGESTED_API_BASE = 'https://care.hpntech.net';

	/**
	 * Care address to suggest when connecting: HPLC_DEFAULT_API_BASE (wp-config.php) if set, else the live server.
	 *
	 * @return string
	 */
	public static function suggested_api_base() {
		$own = defined( 'HPLC_DEFAULT_API_BASE' ) ? self::sanitize_api_base( (string) HPLC_DEFAULT_API_BASE ) : '';
		return '' !== $own ? $own : self::SUGGESTED_API_BASE;
	}

	/**
	 * Care address: origin only (scheme + host + port). https required; http only for a local
	 * development Care (localhost / 127.0.0.1) when HPLC_ALLOW_LOCAL_API is true.
	 *
	 * @param string $value Raw URL.
	 * @return string Origin without trailing slash, or '' when invalid.
	 */
	public static function sanitize_api_base( $value ) {
		$value = trim( $value );
		if ( '' === $value || strlen( $value ) > 200 ) {
			return '';
		}
		$parts = wp_parse_url( $value );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
			return '';
		}
		$scheme = strtolower( $parts['scheme'] );
		$host   = strtolower( $parts['host'] );
		if ( ! preg_match( '/^[a-z0-9.-]+$/', $host ) ) {
			return '';
		}
		if ( 'https' !== $scheme && ! ( 'http' === $scheme && self::is_local_host( $host ) && self::allow_local() ) ) {
			return '';
		}
		$port = isset( $parts['port'] ) ? ':' . (int) $parts['port'] : '';
		return $scheme . '://' . $host . $port;
	}

	/**
	 * Is the host a loopback name.
	 *
	 * @param string $host Host.
	 * @return bool
	 */
	public static function is_local_host( $host ) {
		return in_array( $host, array( 'localhost', '127.0.0.1' ), true );
	}

	/**
	 * Local (http) Care allowed — development only, opt-in in wp-config.php.
	 *
	 * @return bool
	 */
	public static function allow_local() {
		return defined( 'HPLC_ALLOW_LOCAL_API' ) && HPLC_ALLOW_LOCAL_API;
	}

	/**
	 * One pattern per line: trimmed, no control chars, ≤ 50 lines × 200 chars, no duplicates.
	 *
	 * @param string $text Raw textarea.
	 * @return string
	 */
	public static function sanitize_lines( $text ) {
		$lines = preg_split( '/\r\n|\r|\n/', $text );
		$out   = array();
		foreach ( (array) $lines as $line ) {
			$line = trim( preg_replace( '/[\x00-\x1F\x7F]+/', '', (string) $line ) );
			$line = function_exists( 'mb_substr' ) ? mb_substr( $line, 0, self::MAX_LINE_LENGTH ) : substr( $line, 0, self::MAX_LINE_LENGTH );
			if ( '' !== $line && ! in_array( $line, $out, true ) ) {
				$out[] = $line;
			}
			if ( count( $out ) >= self::MAX_EXCLUDE_LINES ) {
				break;
			}
		}
		return implode( "\n", $out );
	}

	/**
	 * Connection record.
	 *
	 * @return array<string,mixed>
	 */
	public static function connection() {
		$c = get_option( self::CONNECTION, array() );
		return is_array( $c ) ? $c : array();
	}

	/**
	 * Save connection record (never autoloaded: holds the encrypted secret).
	 *
	 * @param array<string,mixed> $data Data.
	 * @return void
	 */
	public static function save_connection( array $data ) {
		update_option( self::CONNECTION, $data, false );
	}

	/**
	 * Connected = site key saved (by code or pasted).
	 *
	 * @return bool
	 */
	public static function is_connected() {
		$s = self::get();
		return '' !== $s['site_key'] && '' !== $s['api_base'];
	}
}
