<?php
/**
 * Texts the visitor sees (title, subtitle, button label, greeting, suggestion buttons) and this website's
 * own knowledge for the assistant (free text + .md / .txt documents).
 *
 * Stored in hplc_content (not autoloaded: up to ~12 000 characters) and sent to Hupuna Care with the
 * same signed request as the heartbeat, so the assistant can answer differently on every website.
 * Empty values mean "use the setting in Hupuna Care".
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Site texts + assistant knowledge.
 */
class Content {

	const OPTION = 'hplc_content';

	/** Limits, identical to Hupuna Care (siteSettingsSchema). */
	const TITLE_MAX         = 60;
	const SUBTITLE_MAX      = 100;
	const LAUNCHER_MAX      = 40;
	const GREETING_MAX      = 500;
	const QUICK_REPLIES_MAX = 6;
	const QUICK_REPLY_MAX   = 60;
	const KNOWLEDGE_MAX     = 12000;
	const DOCS_MAX          = 5;
	const DOC_NAME_MAX      = 120;
	const DOC_BYTES_MAX     = 65536;
	const DOC_EXTENSIONS    = array( 'md', 'markdown', 'txt' );

	/**
	 * Defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'title'          => '',
			'subtitle'       => '',
			'launcher_label' => '',
			'greeting'       => '',
			'quick_replies'  => '',
			'ai_context'     => '',
			'ai_docs'        => array(),
			'last_ts'        => 0,
			'sync'           => array(),
		);
	}

	/**
	 * Saved values over defaults.
	 *
	 * @return array<string,mixed>
	 */
	public static function get() {
		$saved = get_option( self::OPTION, array() );
		return array_merge( self::defaults(), is_array( $saved ) ? $saved : array() );
	}

	/**
	 * Save (sanitized), keep last_ts / sync.
	 *
	 * @param array<string,mixed> $changes Raw values.
	 * @return array<string,mixed>
	 */
	public static function update( array $changes ) {
		$cur  = self::get();
		$next = array_merge( self::sanitize( array_merge( $cur, $changes ) ), array_intersect_key( $cur, array_flip( array( 'last_ts', 'sync' ) ) ) );
		update_option( self::OPTION, $next, false );
		return $next;
	}

	/**
	 * Whitelist + clip every field.
	 *
	 * @param array<string,mixed> $raw Raw values.
	 * @return array<string,mixed>
	 */
	public static function sanitize( array $raw ) {
		$out                   = array();
		$out['title']          = self::line( isset( $raw['title'] ) ? $raw['title'] : '', self::TITLE_MAX );
		$out['subtitle']       = self::line( isset( $raw['subtitle'] ) ? $raw['subtitle'] : '', self::SUBTITLE_MAX );
		$out['launcher_label'] = self::line( isset( $raw['launcher_label'] ) ? $raw['launcher_label'] : '', self::LAUNCHER_MAX );
		$out['greeting']       = self::text( isset( $raw['greeting'] ) ? $raw['greeting'] : '', self::GREETING_MAX );

		$replies = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) ( isset( $raw['quick_replies'] ) && is_scalar( $raw['quick_replies'] ) ? $raw['quick_replies'] : '' ) ) as $line ) {
			$line = self::line( $line, self::QUICK_REPLY_MAX );
			if ( '' !== $line && ! in_array( $line, $replies, true ) ) {
				$replies[] = $line;
			}
			if ( count( $replies ) >= self::QUICK_REPLIES_MAX ) {
				break;
			}
		}
		$out['quick_replies'] = implode( "\n", $replies );

		// Knowledge: free text first, then documents, never more than KNOWLEDGE_MAX characters in total.
		$left              = self::KNOWLEDGE_MAX;
		$out['ai_context'] = self::text( isset( $raw['ai_context'] ) ? $raw['ai_context'] : '', $left );
		$left             -= self::len( $out['ai_context'] );
		$docs              = array();
		$names             = array();
		foreach ( ( isset( $raw['ai_docs'] ) && is_array( $raw['ai_docs'] ) ? $raw['ai_docs'] : array() ) as $doc ) {
			if ( ! is_array( $doc ) || count( $docs ) >= self::DOCS_MAX || $left <= 0 ) {
				continue;
			}
			$name    = self::doc_name( isset( $doc['name'] ) ? $doc['name'] : '' );
			$content = self::text( isset( $doc['content'] ) ? $doc['content'] : '', $left );
			if ( '' === $name || '' === $content || in_array( $name, $names, true ) ) {
				continue;
			}
			$docs[]  = array(
				'name'    => $name,
				'content' => $content,
			);
			$names[] = $name;
			$left   -= self::len( $content );
		}
		$out['ai_docs'] = $docs;
		return $out;
	}

	/**
	 * Characters used by the knowledge (free text + documents).
	 *
	 * @param array<string,mixed> $c Content.
	 * @return int
	 */
	public static function knowledge_chars( array $c ) {
		$n = self::len( (string) $c['ai_context'] );
		foreach ( (array) $c['ai_docs'] as $doc ) {
			$n += self::len( (string) $doc['content'] );
		}
		return $n;
	}

	/**
	 * Uploaded .md / .txt files ($_FILES shape, several files) → documents. The file is only read, never
	 * stored on the server. Returns the documents and one message per rejected file.
	 *
	 * @param array<string,mixed> $files $_FILES['hplc_docs'].
	 * @return array{docs:array<int,array{name:string,content:string}>,errors:string[]}
	 */
	public static function read_uploads( array $files ) {
		$out = array(
			'docs'   => array(),
			'errors' => array(),
		);
		if ( ! isset( $files['name'], $files['tmp_name'], $files['error'], $files['size'] ) || ! is_array( $files['name'] ) ) {
			return $out;
		}
		foreach ( $files['name'] as $i => $raw_name ) {
			$error = isset( $files['error'][ $i ] ) ? (int) $files['error'][ $i ] : UPLOAD_ERR_NO_FILE;
			if ( UPLOAD_ERR_NO_FILE === $error ) {
				continue;
			}
			$name = self::doc_name( $raw_name );
			$tmp  = isset( $files['tmp_name'][ $i ] ) ? (string) $files['tmp_name'][ $i ] : '';
			$size = isset( $files['size'][ $i ] ) ? (int) $files['size'][ $i ] : 0;
			$ext  = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
			if ( UPLOAD_ERR_OK !== $error || '' === $tmp || ! self::is_uploaded( $tmp ) ) {
				/* translators: %s: file name. */
				$out['errors'][] = sprintf( __( '%s: the file could not be uploaded. Try again.', 'hupuna-live-chat' ), $name );
				continue;
			}
			if ( ! in_array( $ext, self::DOC_EXTENSIONS, true ) ) {
				/* translators: %s: file name. */
				$out['errors'][] = sprintf( __( '%s: only .md and .txt files are accepted.', 'hupuna-live-chat' ), $name );
				continue;
			}
			if ( $size > self::DOC_BYTES_MAX ) {
				/* translators: %s: file name. */
				$out['errors'][] = sprintf( __( '%s: the file is larger than 64 KB. Shorten it or split it.', 'hupuna-live-chat' ), $name );
				continue;
			}
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local temporary upload, read once.
			$body = (string) file_get_contents( $tmp );
			if ( '' === trim( $body ) || ! self::is_utf8( $body ) || false !== strpos( $body, "\0" ) ) {
				/* translators: %s: file name. */
				$out['errors'][] = sprintf( __( '%s: the file is empty or not UTF-8 text.', 'hupuna-live-chat' ), $name );
				continue;
			}
			$out['docs'][] = array(
				'name'    => $name,
				'content' => preg_replace( '/^\xEF\xBB\xBF/', '', $body ),
			);
		}
		return $out;
	}

	/**
	 * Body sent to Hupuna Care (camelCase, every key present: empty = use the Care setting).
	 *
	 * @param array<string,mixed> $c Content.
	 * @return array<string,mixed>
	 */
	public static function payload( array $c ) {
		$replies = '' === $c['quick_replies'] ? array() : explode( "\n", (string) $c['quick_replies'] );
		return array(
			'title'         => (string) $c['title'],
			'subtitle'      => (string) $c['subtitle'],
			'launcherLabel' => (string) $c['launcher_label'],
			'greeting'      => (string) $c['greeting'],
			'quickReplies'  => array_values( $replies ),
			'aiContext'     => (string) $c['ai_context'],
			'aiDocs'        => array_values( (array) $c['ai_docs'] ),
		);
	}

	/**
	 * Send the saved content to Hupuna Care. Needs a connection made with a connect code (it holds the
	 * secret used to sign). The timestamp always grows, so Care ignores an older copy sent again.
	 *
	 * @param int $now Unix time (tests).
	 * @return array{ok:bool,code?:string,message:string}
	 */
	public static function sync( $now = 0 ) {
		$s      = Options::get();
		$conn   = Options::connection();
		$secret = Connection::secret();
		$c      = self::get();
		if ( '' === $s['site_key'] || '' === $s['api_base'] || ! isset( $conn['mode'] ) || 'code' !== $conn['mode'] || '' === $secret ) {
			$r = array(
				'ok'      => false,
				'code'    => 'NO_SECRET',
				'message' => __( 'Saved on this website only. To send texts and knowledge to Hupuna Care, connect with a connect code (Connection tab).', 'hupuna-live-chat' ),
			);
			self::save_sync( $c, $r, (int) $c['last_ts'] );
			return $r;
		}
		$ts  = max( $now ? (int) $now : time(), (int) $c['last_ts'] + 1 );
		$res = ( new Api_Client( $s['api_base'] ) )->site_settings( $s['site_key'], $secret, self::payload( $c ), $ts );
		$r   = $res['ok']
			? array(
				'ok'      => true,
				'message' => __( 'Saved and sent to Hupuna Care. New chats use these texts and this knowledge right away.', 'hupuna-live-chat' ),
			)
			: array(
				'ok'      => false,
				'code'    => (string) $res['code'],
				/* translators: %s: reason from Hupuna Care. */
				'message' => sprintf( __( 'Saved on this website, but not sent to Hupuna Care yet: %s It will be sent again automatically with the next check.', 'hupuna-live-chat' ), (string) $res['message'] ),
			);
		self::save_sync( $c, $r, $ts );
		return $r;
	}

	/**
	 * Anything set (a text or some knowledge).
	 *
	 * @param array<string,mixed> $c Content.
	 * @return bool
	 */
	public static function has_content( array $c ) {
		foreach ( array( 'title', 'subtitle', 'launcher_label', 'greeting', 'quick_replies', 'ai_context' ) as $k ) {
			if ( isset( $c[ $k ] ) && '' !== (string) $c[ $k ] ) {
				return true;
			}
		}
		return ! empty( $c['ai_docs'] );
	}

	/**
	 * Send again with the heartbeat: the last send failed, or content was never sent.
	 *
	 * @return bool
	 */
	public static function needs_retry() {
		$c    = self::get();
		$sync = $c['sync'];
		if ( ! is_array( $sync ) || ! isset( $sync['ok'] ) ) {
			return self::has_content( $c );
		}
		return ! $sync['ok'];
	}

	/**
	 * Store the last send result.
	 *
	 * @param array<string,mixed> $c  Content.
	 * @param array<string,mixed> $r  Result.
	 * @param int                 $ts Timestamp used.
	 * @return void
	 */
	private static function save_sync( array $c, array $r, $ts ) {
		$c['last_ts'] = (int) $ts;
		$c['sync']    = array(
			'ok'   => (bool) $r['ok'],
			'code' => isset( $r['code'] ) ? (string) $r['code'] : '',
			'at'   => time(),
		);
		update_option( self::OPTION, $c, false );
	}

	/* ---------- helpers ---------- */

	/**
	 * One line: no tags, no control characters, clipped.
	 *
	 * @param mixed $v   Value.
	 * @param int   $max Characters.
	 * @return string
	 */
	private static function line( $v, $max ) {
		$v = is_scalar( $v ) ? (string) $v : '';
		$v = trim( preg_replace( '/[\x00-\x1F\x7F]+/', ' ', wp_strip_all_tags( $v ) ) );
		return self::clip( preg_replace( '/\s{2,}/', ' ', $v ), $max );
	}

	/**
	 * Multi-line text: keeps line breaks and Markdown, drops other control characters, clipped.
	 * Shown back only inside <textarea> (escaped) and sent to Care as plain text.
	 *
	 * @param mixed $v   Value.
	 * @param int   $max Characters.
	 * @return string
	 */
	private static function text( $v, $max ) {
		$v = is_scalar( $v ) ? (string) $v : '';
		if ( ! self::is_utf8( $v ) ) {
			return '';
		}
		$v = str_replace( array( "\r\n", "\r" ), "\n", $v );
		$v = preg_replace( '/[\x00-\x08\x0B-\x1F\x7F]+/', ' ', $v );
		$v = preg_replace( "/\n{3,}/", "\n\n", $v );
		return self::clip( trim( $v ), max( 0, (int) $max ) );
	}

	/**
	 * Document name: file name only, safe characters, ≤ 120.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	private static function doc_name( $v ) {
		$v = is_scalar( $v ) ? wp_basename( (string) $v ) : '';
		return self::clip( sanitize_file_name( $v ), self::DOC_NAME_MAX );
	}

	/**
	 * Valid UTF-8.
	 *
	 * @param string $v Value.
	 * @return bool
	 */
	private static function is_utf8( $v ) {
		return '' === $v || 1 === preg_match( '//u', $v );
	}

	/**
	 * Upload check (overridable in tests).
	 *
	 * @param string $tmp Temporary path.
	 * @return bool
	 */
	protected static function is_uploaded( $tmp ) {
		return (bool) apply_filters( 'hplc_is_uploaded_file', is_uploaded_file( $tmp ), $tmp );
	}

	/**
	 * Length counted the way Hupuna Care counts it (JavaScript string length: UTF-16 units), so text that
	 * passes here is never rejected there. Emoji and other characters outside the BMP count as 2.
	 *
	 * @param string $v Value.
	 * @return int
	 */
	private static function len( $v ) {
		$n      = function_exists( 'mb_strlen' ) ? mb_strlen( $v, 'UTF-8' ) : strlen( $v );
		$astral = preg_match_all( '/[\x{10000}-\x{10FFFF}]/u', $v );
		return $n + ( $astral ? (int) $astral : 0 );
	}

	/**
	 * Clip to $max UTF-16 units without cutting a character in half.
	 *
	 * @param string $v   Value.
	 * @param int    $max UTF-16 units.
	 * @return string
	 */
	private static function clip( $v, $max ) {
		if ( self::len( $v ) <= $max ) {
			return $v;
		}
		if ( ! preg_match_all( '/./us', $v, $m ) ) {
			return function_exists( 'mb_substr' ) ? mb_substr( $v, 0, $max, 'UTF-8' ) : substr( $v, 0, $max );
		}
		$out   = '';
		$units = 0;
		foreach ( $m[0] as $ch ) {
			$w = 4 === strlen( $ch ) ? 2 : 1;
			if ( $units + $w > $max ) {
				break;
			}
			$out   .= $ch;
			$units += $w;
		}
		return $out;
	}
}
