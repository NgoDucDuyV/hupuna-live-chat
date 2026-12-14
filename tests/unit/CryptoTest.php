<?php
/**
 * Crypto: the site secret is stored encrypted.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat\Tests;

use Hupuna\LiveChat\Crypto;

/**
 * Crypto tests.
 */
class CryptoTest extends TestCase {

	/**
	 * Round trip; ciphertext hides the secret and changes every time.
	 */
	public function test_round_trip() {
		$secret = 'hps_' . str_repeat( 'S3cr3t', 8 );
		$a      = Crypto::encrypt( $secret );
		$b      = Crypto::encrypt( $secret );
		$this->assertStringStartsWith( 'hplc1:', $a );
		$this->assertStringNotContainsString( 'S3cr3t', $a );
		$this->assertNotSame( $a, $b );
		$this->assertSame( $secret, Crypto::decrypt( $a ) );
		$this->assertSame( $secret, Crypto::decrypt( $b ) );
	}

	/**
	 * Tampering, garbage and a different key all give ''.
	 */
	public function test_rejects_tampered_and_foreign() {
		$enc  = Crypto::encrypt( 'value' );
		$raw  = base64_decode( substr( $enc, 6 ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		$last = strlen( $raw ) - 1;
		$raw[ $last ] = chr( ord( $raw[ $last ] ) ^ 1 );
		$this->assertSame( '', Crypto::decrypt( 'hplc1:' . base64_encode( $raw ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

		$this->assertSame( '', Crypto::decrypt( 'plain-secret' ) );
		$this->assertSame( '', Crypto::decrypt( 'hplc1:%%%' ) );
		$this->assertSame( '', Crypto::decrypt( 'hplc1:' ) );
		$this->assertSame( '', Crypto::decrypt( '' ) );

		$other = sodium_crypto_generichash( 'another-site-salts', '', 32 );
		$nonce = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$box   = sodium_crypto_secretbox( 'value', $nonce, $other );
		$this->assertSame( '', Crypto::decrypt( 'hplc1:' . base64_encode( $nonce . $box ) ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}
}
