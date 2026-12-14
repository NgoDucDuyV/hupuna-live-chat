<?php
/**
 * Encrypt the site secret at rest with the site's own WordPress salts (sodium secretbox).
 *
 * The secret only signs heartbeats; a database dump without wp-config.php cannot read it.
 * Changing the WordPress salts makes it unreadable → the admin reconnects (no visitor impact).
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat;

defined( 'ABSPATH' ) || exit;

/**
 * Secretbox helpers.
 */
class Crypto {

	const PREFIX = 'hplc1:';

	/**
	 * 32-byte key derived from WordPress salts.
	 *
	 * @return string
	 */
	private static function key() {
		$material = ( defined( 'AUTH_KEY' ) ? AUTH_KEY : '' ) . '|' . ( defined( 'SECURE_AUTH_SALT' ) ? SECURE_AUTH_SALT : '' ) . '|hupuna-live-chat';
		return sodium_crypto_generichash( $material, '', SODIUM_CRYPTO_SECRETBOX_KEYBYTES );
	}

	/**
	 * Encrypt.
	 *
	 * @param string $plain Plain text.
	 * @return string "hplc1:" + base64(nonce|cipher).
	 */
	public static function encrypt( $plain ) {
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$box   = sodium_crypto_secretbox( (string) $plain, $nonce, self::key() );
		return self::PREFIX . base64_encode( $nonce . $box ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- binary ciphertext storage, not obfuscation.
	}

	/**
	 * Decrypt; '' when missing, tampered or salts changed.
	 *
	 * @param string $stored Stored value.
	 * @return string
	 */
	public static function decrypt( $stored ) {
		if ( ! is_string( $stored ) || 0 !== strpos( $stored, self::PREFIX ) ) {
			return '';
		}
		$raw = base64_decode( substr( $stored, strlen( self::PREFIX ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- see encrypt().
		if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES ) {
			return '';
		}
		$nonce = substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$box   = substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$plain = sodium_crypto_secretbox_open( $box, $nonce, self::key() );
		return false === $plain ? '' : $plain;
	}
}
