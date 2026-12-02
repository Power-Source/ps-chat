<?php
/** Run with: php tests/support-sanctions.php */
define( 'ABSPATH', __DIR__ . '/' );
class WP_Error {
	public $code;
	public function __construct( $code, $message = '', $data = null ) { $this->code = $code; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function __( $text, $domain = '' ) { return $text; }
function get_current_network_id() { return 1; }
function get_current_blog_id() { return 1; }
class PSource_Chat_Sanctions {
	public static $read = false;
	public static $write = false;
	public static function current_user_cannot_read() { return self::$read; }
	public static function current_user_cannot_write() { return self::$write; }
}
class Support_Test_Request {
	public function get_method() { return 'GET'; }
	public function get_header( $name ) { return ''; }
}
require dirname( __DIR__ ) . '/includes/class-psource-chat-support.php';
$request = new Support_Test_Request();
PSource_Chat_Sanctions::$write = true;
$result = PSource_Chat_Support::start( $request );
if ( ! is_wp_error( $result ) || $result->code !== 'ps_chat_support_restricted' ) throw new RuntimeException( 'A mute must prevent starting support chat.' );
$result = PSource_Chat_Support::guest_message( $request );
if ( ! is_wp_error( $result ) || $result->code !== 'ps_chat_support_restricted' ) throw new RuntimeException( 'A mute must prevent support chat messages.' );
$result = PSource_Chat_Support::guest_permission( $request );
if ( ! is_wp_error( $result ) || $result->code !== 'ps_chat_support_expired' ) throw new RuntimeException( 'A mute must not block reading.' );
PSource_Chat_Sanctions::$read = true;
$result = PSource_Chat_Support::guest_permission( $request );
if ( ! is_wp_error( $result ) || $result->code !== 'ps_chat_support_restricted' ) throw new RuntimeException( 'A read ban must block support chat retrieval.' );
echo "Support sanction checks passed.\n";
