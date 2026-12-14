<?php
/**
 * Settings → Hupuna Live Chat. Every change goes through admin-post.php with a nonce + manage_options.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Admin screens.
 */
class Admin {

	const SLUG = 'hupuna-live-chat';
	const CAP  = 'manage_options';
	const TABS = array( 'connect', 'display', 'content', 'advanced' );

	/**
	 * Settings saved by each tab (checkbox missing = off, only for that tab's keys).
	 */
	const PRECHAT_FIELDS = array( 'prechat', 'prechat_name_required', 'prechat_phone_required', 'prechat_intro' );

	const TAB_FIELDS = array(
		'display' => array( 'enabled', 'hide_for_admins', 'device', 'delay', 'position', 'offset_x', 'offset_y', 'offset_x_mobile', 'offset_y_mobile', 'panel_width', 'panel_height', 'avatar_id', 'staff_avatar_id', 'staff_name_alias', 'staff_name', 'launcher_icon', 'launcher_size', 'launcher_size_mobile', 'launcher_effect', 'primary_color', 'launcher_color', 'glow_color', 'launcher_border', 'launcher_border_color', 'glow_speed', 'glow_size', 'glow_opacity', 'shake_every', 'shake_angle', 'launcher_shape', 'panel_radius', 'font_scale', 'z_index', 'hide_launcher', 'auto_open', 'auto_open_delay', 'auto_open_quiet', 'teaser', 'teaser_delay', 'hide_on', 'exclude_urls', 'product_context' ),
	);

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'notices' ) );
		foreach ( array( 'connect', 'connect_manual', 'disconnect', 'check', 'save', 'save_content', 'dismiss_notice' ) as $action ) {
			add_action( 'admin_post_hplc_' . $action, array( __CLASS__, 'handle_' . $action ) );
		}
		add_filter( 'plugin_action_links_' . plugin_basename( HPLC_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Settings page URL.
	 *
	 * @param string $tab Tab.
	 * @return string
	 */
	public static function page_url( $tab = 'connect' ) {
		return add_query_arg(
			array(
				'page' => self::SLUG,
				'tab'  => in_array( $tab, self::TABS, true ) ? $tab : 'connect',
			),
			admin_url( 'options-general.php' )
		);
	}

	/**
	 * Menu entry.
	 *
	 * @return void
	 */
	public static function menu() {
		add_options_page(
			__( 'Hupuna Live Chat', 'hupuna-live-chat' ),
			__( 'Hupuna Live Chat', 'hupuna-live-chat' ),
			self::CAP,
			self::SLUG,
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Our stylesheet on our page only.
	 *
	 * @param string $hook Screen hook.
	 * @return void
	 */
	public static function assets( $hook ) {
		if ( 'settings_page_' . self::SLUG !== $hook ) {
			return;
		}
		wp_enqueue_style( 'hplc-admin', HPLC_URL . 'admin/css/admin.css', array(), self::asset_version( 'admin/css/admin.css' ) );
		// Display tab: Media Library picker for the avatar / logo + live preview of the chat button.
		$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( 'display' === $tab || 'content' === $tab || 'connect' === $tab || '' === $tab ) {
			if ( 'display' === $tab ) {
				wp_enqueue_media();
			}
			wp_enqueue_script(
				'hplc-admin',
				HPLC_URL . 'admin/js/settings.js',
				array(),
				self::asset_version( 'admin/js/settings.js' ),
				array(
					'in_footer' => true,
					'strategy'  => 'defer',
				)
			);
			if ( 'content' === $tab && Options::is_connected() ) {
				wp_add_inline_script( 'hplc-admin', 'window.hplcTestChat=' . wp_json_encode( self::test_chat_config( Options::get() ), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES ) . ';', 'before' );
			}
		}
	}

	/**
	 * Version for our own files: plugin version + file time, so an updated file is never served from cache.
	 *
	 * @param string $path Path inside the plugin.
	 * @return string
	 */
	private static function asset_version( $path ) {
		$time = file_exists( HPLC_DIR . $path ) ? (int) filemtime( HPLC_DIR . $path ) : 0;
		return HPLC_VERSION . ( $time ? '.' . $time : '' );
	}

	/**
	 * "Test the chat" on the Texts & AI tab: the real widget of this website, opened inside the settings page.
	 * Conversations are real (they appear in the Hupuna Care inbox), labelled as a test from the settings page.
	 *
	 * @param array<string,mixed> $s Settings.
	 * @return array<string,mixed>
	 */
	public static function test_chat_config( array $s ) {
		return array(
			'src'        => add_query_arg( 'ver', Embed::script_version(), Embed::script_url( $s['api_base'] ) ),
			'attrs'      => Embed::attributes(
				array_merge(
					$s,
					array(
						'delay'  => 0,
						'device' => 'all',
					)
				)
			),
			'storageKey' => 'hpn_chat:' . $s['site_key'],
			'context'    => array(
				'page' => array(
					'url'   => esc_url_raw( home_url( '/' ) ),
					'title' => __( 'Test chat from the plugin settings page', 'hupuna-live-chat' ),
				),
			),
		);
	}

	/**
	 * Render the page.
	 *
	 * @return void
	 */
	public static function render() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		// Read-only navigation parameter; no state change.
		$tab   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'connect'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab   = in_array( $tab, self::TABS, true ) ? $tab : 'connect';
		$s     = Options::get();
		$conn  = Options::connection();
		$flash = self::take_flash();
		$c     = Content::get();
		include HPLC_DIR . 'admin/views/settings-page.php';
	}

	/**
	 * "Not connected" reminder on Dashboard and Plugins (dismissible for good) + Care key errors.
	 *
	 * @return void
	 */
	public static function notices() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || ! in_array( $screen->id, array( 'dashboard', 'plugins' ), true ) ) {
			return;
		}
		$s = Options::get();
		if ( ! Options::is_connected() && empty( $s['hide_notice'] ) ) {
			$dismiss = wp_nonce_url( admin_url( 'admin-post.php?action=hplc_dismiss_notice' ), 'hplc_dismiss_notice' );
			printf(
				'<div class="notice notice-info"><p>%s <a href="%s">%s</a> · <a href="%s">%s</a></p></div>',
				esc_html__( 'Hupuna Live Chat is installed but not connected yet, so the chat is not shown on your website.', 'hupuna-live-chat' ),
				esc_url( self::page_url() ),
				esc_html__( 'Connect now', 'hupuna-live-chat' ),
				esc_url( $dismiss ),
				esc_html__( 'Do not show again', 'hupuna-live-chat' )
			);
			return;
		}
		$conn = Options::connection();
		$last = isset( $conn['last_heartbeat_status'] ) ? (string) $conn['last_heartbeat_status'] : '';
		if ( in_array( $last, array( 'UNAUTHORIZED', 'SITE_NOT_FOUND' ), true ) ) {
			printf(
				'<div class="notice notice-error"><p><strong>%s</strong> %s <a href="%s">%s</a></p></div>',
				esc_html__( 'Hupuna Live Chat:', 'hupuna-live-chat' ),
				esc_html( Api_Client::message_for( $last ) ),
				esc_url( self::page_url() ),
				esc_html__( 'Open settings', 'hupuna-live-chat' )
			);
		}
	}

	/**
	 * Settings link in the plugins list.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, sprintf( '<a href="%s">%s</a>', esc_url( self::page_url() ), esc_html__( 'Settings', 'hupuna-live-chat' ) ) );
		return $links;
	}

	/* ---------- admin-post handlers ---------- */

	/**
	 * Connect with a code.
	 *
	 * @return void
	 */
	public static function handle_connect() {
		self::guard( 'hplc_connect' );
		$r = Connection::connect_with_code( self::post( 'api_base' ), self::post( 'code' ) );
		self::finish( $r, 'connect' );
	}

	/**
	 * Paste a site key.
	 *
	 * @return void
	 */
	public static function handle_connect_manual() {
		self::guard( 'hplc_connect_manual' );
		$r = Connection::connect_manually( self::post( 'api_base' ), self::post( 'site_key' ) );
		self::finish( $r, 'connect' );
	}

	/**
	 * Disconnect.
	 *
	 * @return void
	 */
	public static function handle_disconnect() {
		self::guard( 'hplc_disconnect' );
		self::finish( Connection::disconnect(), 'connect' );
	}

	/**
	 * Check connection.
	 *
	 * @return void
	 */
	public static function handle_check() {
		self::guard( 'hplc_check' );
		self::finish( Connection::check(), 'connect' );
	}

	/**
	 * Save one tab's settings.
	 *
	 * @return void
	 */
	public static function handle_save() {
		self::guard( 'hplc_save' );
		$tab    = sanitize_key( self::post( 'tab' ) );
		$fields = isset( self::TAB_FIELDS[ $tab ] ) ? self::TAB_FIELDS[ $tab ] : array();
		// Nonce verified in guard(); values are sanitized by Options::sanitize().
		$raw = isset( $_POST['hplc'] ) && is_array( $_POST['hplc'] ) ? wp_unslash( $_POST['hplc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
		Options::update( self::pick( $raw, $fields ) );
		self::finish(
			array(
				'ok'      => true,
				'message' => __( 'Settings saved.', 'hupuna-live-chat' ),
			),
			$tab
		);
	}

	/**
	 * Save the texts + assistant knowledge tab, then send it to Hupuna Care (signed).
	 *
	 * @return void
	 */
	public static function handle_save_content() {
		self::guard( 'hplc_save_content' );
		// Nonce verified in guard(); values are sanitized by Content::sanitize().
		$raw = isset( $_POST['hplc'] ) && is_array( $_POST['hplc'] ) ? wp_unslash( $_POST['hplc'] ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
		$cur = Content::get();

		// Documents: keep the ones not ticked for removal, then add the uploaded files (read, never stored).
		$remove = isset( $raw['remove_docs'] ) && is_array( $raw['remove_docs'] ) ? array_map( 'strval', $raw['remove_docs'] ) : array();
		$docs   = array();
		foreach ( (array) $cur['ai_docs'] as $doc ) {
			if ( ! in_array( (string) $doc['name'], $remove, true ) ) {
				$docs[ (string) $doc['name'] ] = $doc;
			}
		}
		// Nonce verified in guard(); every file is checked in read_uploads() (real upload, extension, size, UTF-8).
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized,WordPress.Security.NonceVerification.Missing
		$files = isset( $_FILES['hplc_docs'] ) && is_array( $_FILES['hplc_docs'] ) ? $_FILES['hplc_docs'] : array();
		$up    = Content::read_uploads( $files );
		foreach ( $up['docs'] as $doc ) {
			$docs[ $doc['name'] ] = $doc; // Same name = replace the old copy.
		}
		$fields = array();
		foreach ( array( 'title', 'subtitle', 'launcher_label', 'greeting', 'quick_replies', 'ai_context' ) as $key ) {
			$fields[ $key ] = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? (string) $raw[ $key ] : '';
		}
		$fields['ai_docs'] = array_values( $docs );
		$saved             = Content::update( $fields );
		// Form before the chat: a website setting (sent with the chat script), works without a connect code.
		Options::update( self::pick( $raw, self::PRECHAT_FIELDS ) );

		$notes = $up['errors'];
		if ( count( $saved['ai_docs'] ) < count( $docs ) || Content::knowledge_chars( $fields ) > Content::KNOWLEDGE_MAX ) {
			/* translators: %d: character limit. */
			$notes[] = sprintf( __( 'The knowledge is limited to %d characters in total (or 5 files): the part over the limit was not kept.', 'hupuna-live-chat' ), Content::KNOWLEDGE_MAX );
		}
		$r = Content::sync();
		self::finish(
			array(
				'ok'      => $r['ok'] && ! $notes,
				'message' => trim( $r['message'] . ' ' . implode( ' ', $notes ) ),
			),
			'content'
		);
	}

	/**
	 * Hide the "not connected" notice for good.
	 *
	 * @return void
	 */
	public static function handle_dismiss_notice() {
		self::guard( 'hplc_dismiss_notice' );
		Options::update( array( 'hide_notice' => true ) );
		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}

	/**
	 * Pick a tab's keys; unchecked checkboxes and empty multi-selects become false / [].
	 *
	 * @param array<string,mixed> $raw    Posted values.
	 * @param string[]            $fields Keys.
	 * @return array<string,mixed>
	 */
	public static function pick( array $raw, array $fields ) {
		$flags = array( 'enabled', 'hide_for_admins', 'product_context', 'prechat_name_required', 'prechat_phone_required', 'hide_launcher', 'staff_name_alias' );
		$out   = array();
		foreach ( $fields as $key ) {
			if ( in_array( $key, $flags, true ) ) {
				$out[ $key ] = ! empty( $raw[ $key ] );
			} elseif ( 'hide_on' === $key ) {
				$out[ $key ] = isset( $raw[ $key ] ) && is_array( $raw[ $key ] ) ? $raw[ $key ] : array();
			} elseif ( isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ) {
				$out[ $key ] = $raw[ $key ];
			}
		}
		return $out;
	}

	/**
	 * Capability + nonce, or stop.
	 *
	 * @param string $action Nonce action.
	 * @return void
	 */
	private static function guard( $action ) {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to change Hupuna Live Chat settings.', 'hupuna-live-chat' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Posted string (nonce verified by guard()).
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function post( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		return isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ $key ] ) ) : '';
	}

	/**
	 * Store a one-time message and go back to the page.
	 *
	 * @param array{ok:bool,message:string} $result Result.
	 * @param string                        $tab    Tab.
	 * @return void
	 */
	private static function finish( array $result, $tab ) {
		set_transient(
			'hplc_flash_' . get_current_user_id(),
			array(
				'ok'      => (bool) $result['ok'],
				'message' => (string) $result['message'],
			),
			MINUTE_IN_SECONDS
		);
		wp_safe_redirect( self::page_url( $tab ) );
		exit;
	}

	/**
	 * Read and clear the message.
	 *
	 * @return array{ok:bool,message:string}|null
	 */
	private static function take_flash() {
		$key   = 'hplc_flash_' . get_current_user_id();
		$flash = get_transient( $key );
		if ( false === $flash ) {
			return null;
		}
		delete_transient( $key );
		return is_array( $flash ) ? $flash : null;
	}
}
