<?php
/**
 * Texts + assistant knowledge: sanitizing, uploads, signed send to Hupuna Care.
 *
 * @package HupunaLiveChat
 */

namespace Hupuna\LiveChat\Tests;

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use Hupuna\LiveChat\Api_Client;
use Hupuna\LiveChat\Connection;
use Hupuna\LiveChat\Content;
use Hupuna\LiveChat\Heartbeat;

/**
 * Content tests.
 */
class ContentTest extends TestCase {

	const KEY    = 'hpk_abcdefghijklmnopqrstuvwx';
	const SECRET = 'hps_0123456789abcdefghijklmnopqrstuvwxyzABCD';

	/**
	 * File name helpers.
	 */
	protected function set_up() {
		parent::set_up();
		Functions\stubs(
			array(
				'wp_basename'        => static function ( $p ) {
					return basename( str_replace( '\\', '/', (string) $p ) );
				},
				'sanitize_file_name' => static function ( $n ) {
					return preg_replace( '/[^A-Za-z0-9._-]+/', '-', (string) $n );
				},
			)
		);
	}

	/**
	 * Connect by code (Care answers once).
	 *
	 * @return void
	 */
	private function connect() {
		Functions\expect( 'wp_safe_remote_request' )->once()->andReturn(
			self::response(
				200,
				array(
					'success' => true,
					'data'    => array(
						'siteKey'    => self::KEY,
						'siteSecret' => self::SECRET,
					),
				)
			)
		);
		Connection::connect_with_code( 'https://care.example.com', 'HPC-ABCD-EFGH' );
	}

	/**
	 * Fields are clipped, tags removed, line breaks kept only where they belong.
	 */
	public function test_sanitize() {
		$c = Content::sanitize(
			array(
				'title'          => '<b>Thùng carton</b> ' . str_repeat( 'a', 80 ),
				'subtitle'       => "Trả lời\nnhanh",
				'launcher_label' => 'Hỏi giá',
				'greeting'       => "Chào anh/chị!\r\n\r\n\r\n\r\nCần size nào ạ?\x07",
				'quick_replies'  => "Bảng giá\n\nBảng giá\nSize\n3\n4\n5\n6\n7",
				'ai_context'     => "# Bán gì\n- Thùng 3 lớp\n- **Thùng 5 lớp**",
				'evil'           => 'x',
			)
		);
		$this->assertSame( 60, mb_strlen( $c['title'] ) );
		$this->assertStringStartsWith( 'Thùng carton ', $c['title'] );
		$this->assertSame( 'Trả lời nhanh', $c['subtitle'] );
		$this->assertSame( "Chào anh/chị!\n\nCần size nào ạ?", $c['greeting'] );
		$this->assertSame( "Bảng giá\nSize\n3\n4\n5\n6", $c['quick_replies'], 'unique, at most 6' );
		$this->assertSame( "# Bán gì\n- Thùng 3 lớp\n- **Thùng 5 lớp**", $c['ai_context'], 'Markdown kept' );
		$this->assertArrayNotHasKey( 'evil', $c );
	}

	/**
	 * Knowledge never goes over 12 000 characters or 5 files; bad documents are dropped.
	 */
	public function test_knowledge_limits() {
		$docs = array();
		for ( $i = 1; $i <= 7; $i++ ) {
			$docs[] = array(
				'name'    => "../../doc $i.md",
				'content' => str_repeat( 'b', 100 ),
			);
		}
		$docs[] = array(
			'name'    => 'empty.md',
			'content' => '   ',
		);
		$c = Content::sanitize(
			array(
				'ai_context' => str_repeat( 'á', 11950 ),
				'ai_docs'    => $docs,
			)
		);
		$this->assertSame( 12000, Content::knowledge_chars( $c ) );
		$this->assertCount( 1, $c['ai_docs'], 'only what fits' );
		$this->assertSame( 'doc-1.md', $c['ai_docs'][0]['name'], 'no path in the name' );
		$this->assertSame( 50, mb_strlen( $c['ai_docs'][0]['content'] ) );

		$c = Content::sanitize( array( 'ai_docs' => $docs ) );
		$this->assertCount( 5, $c['ai_docs'] );
		$this->assertSame( array(), Content::sanitize( array( 'ai_docs' => 'x' ) )['ai_docs'] );
		$this->assertSame( '', Content::sanitize( array( 'ai_context' => "\xC3\x28 bad utf8" ) )['ai_context'] );
	}

	/**
	 * Emoji count as 2, the way Hupuna Care counts (JavaScript length): text near a limit is never rejected there.
	 */
	public function test_emoji_counted_like_care() {
		$c = Content::sanitize(
			array(
				'ai_context' => str_repeat( 'a', 11990 ) . str_repeat( '😀', 20 ),
				'greeting'   => str_repeat( '🙂', 300 ),
			)
		);
		$this->assertSame( 12000, Content::knowledge_chars( $c ) );
		$this->assertSame( str_repeat( 'a', 11990 ) . str_repeat( '😀', 5 ), $c['ai_context'], 'clipped on a whole emoji' );
		$this->assertSame( 250, mb_strlen( $c['greeting'], 'UTF-8' ), '500 UTF-16 units = 250 emoji' );
		$this->assertSame( 'Chào 👋 bạn', Content::sanitize( array( 'greeting' => 'Chào 👋 bạn' ) )['greeting'] );
	}

	/**
	 * Uploads: only real uploads of .md/.txt UTF-8 text ≤ 64 KB; nothing is stored.
	 */
	public function test_read_uploads() {
		$dir = sys_get_temp_dir();
		$ok  = tempnam( $dir, 'hplc' );
		$bin = tempnam( $dir, 'hplc' );
		file_put_contents( $ok, "\xEF\xBB\xBF# Đổi trả\nĐổi trong 7 ngày." ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		file_put_contents( $bin, "\x89PNG\0\0" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		Filters\expectApplied( 'hplc_is_uploaded_file' )->andReturnUsing(
			static function ( $is, $tmp ) use ( $ok, $bin ) {
				return in_array( $tmp, array( $ok, $bin ), true );
			}
		);
		$r = Content::read_uploads(
			array(
				'name'     => array( 'doi-tra.md', 'logo.png', 'anh.md', 'big.txt', 'none', 'fake.md' ),
				'tmp_name' => array( $ok, $bin, $bin, $ok, '', '/etc/passwd' ),
				'error'    => array( 0, 0, 0, 0, UPLOAD_ERR_NO_FILE, 0 ),
				'size'     => array( 40, 6, 6, 70000, 0, 10 ),
			)
		);
		unlink( $ok ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
		unlink( $bin ); // phpcs:ignore WordPress.WP.AlternativeFunctions.unlink_unlink
		$this->assertSame(
			array(
				array(
					'name'    => 'doi-tra.md',
					'content' => "# Đổi trả\nĐổi trong 7 ngày.",
				),
			),
			$r['docs'],
			'BOM removed'
		);
		$this->assertCount( 4, $r['errors'], 'png, binary .md, too big, not an upload' );
	}

	/**
	 * Without a connect-code connection nothing is sent.
	 */
	public function test_sync_needs_secret() {
		Functions\expect( 'wp_safe_remote_request' )->never();
		Connection::connect_manually( 'https://care.example.com', self::KEY );
		Content::update( array( 'title' => 'Web A' ) );
		$r = Content::sync();
		$this->assertFalse( $r['ok'] );
		$this->assertSame( 'NO_SECRET', $r['code'] );
		$this->assertFalse( $this->autoload['hplc_content'], 'never autoloaded' );
	}

	/**
	 * Signed send: Care's signature, UTF-8 body, every key present, timestamp always newer.
	 */
	public function test_sync_signed_and_monotonic() {
		$this->connect();
		Content::update(
			array(
				'title'         => 'Thùng carton Hà Nội',
				'quick_replies' => "Bảng giá\nSize",
				'ai_context'    => 'Chỉ bán thùng.',
			)
		);
		$sent = array();
		Functions\expect( 'wp_safe_remote_request' )->twice()->andReturnUsing(
			static function ( $url, $args ) use ( &$sent ) {
				$sent[] = array( $url, $args );
				return self::response(
					200,
					array(
						'success' => true,
						'data'    => array( 'applied' => true ),
					)
				);
			}
		);
		$this->assertTrue( Content::sync( 1765000000 )['ok'] );
		$this->assertTrue( Content::sync( 1765000000 )['ok'] );

		list( $url, $args ) = $sent[0];
		$this->assertSame( 'https://care.example.com/api/public/v1/web-chat/site-settings', $url );
		$h = $args['headers'];
		$this->assertSame( self::KEY, $h['X-HPLC-Site'] );
		$this->assertSame( '1765000000', $h['X-HPLC-Timestamp'] );
		$this->assertSame( Api_Client::sign( self::SECRET, '1765000000', $args['body'] ), $h['X-HPLC-Signature'] );
		$this->assertStringContainsString( 'Thùng carton Hà Nội', $args['body'], 'UTF-8 not escaped' );
		$this->assertSame(
			array(
				'title'         => 'Thùng carton Hà Nội',
				'subtitle'      => '',
				'launcherLabel' => '',
				'greeting'      => '',
				'quickReplies'  => array( 'Bảng giá', 'Size' ),
				'aiContext'     => 'Chỉ bán thùng.',
				'aiDocs'        => array(),
			),
			json_decode( $args['body'], true )
		);
		$this->assertSame( '1765000001', $sent[1][1]['headers']['X-HPLC-Timestamp'], 'same second → still newer' );
		$this->assertTrue( $this->options['hplc_content']['sync']['ok'] );
		$this->assertFalse( Content::needs_retry() );
	}

	/**
	 * A failed send is retried by the next successful heartbeat.
	 */
	public function test_failed_send_retried_by_heartbeat() {
		$this->connect();
		Content::update( array( 'greeting' => 'Chào' ) );
		Functions\expect( 'wp_safe_remote_request' )->times( 3 )->andReturn(
			self::response( 503, array( 'success' => false ) ),
			self::response(
				200,
				array(
					'success' => true,
					'data'    => array(),
				)
			),
			self::response(
				200,
				array(
					'success' => true,
					'data'    => array(),
				)
			)
		);
		$r = Content::sync();
		$this->assertFalse( $r['ok'] );
		$this->assertStringContainsString( 'not sent to Hupuna Care yet', $r['message'] );
		$this->assertTrue( Content::needs_retry() );
		$this->assertTrue( Heartbeat::run()['ok'] );
		$this->assertFalse( Content::needs_retry(), 'sent with the heartbeat' );
	}
}
