<?php
/** Run with: php tests/report-polling.php */
define( 'ABSPATH', __DIR__ . '/' );
function psource_chat_session_access( $session ) { return $GLOBALS['access']; }
function sanitize_text_field( $value ) { return $value; }
function wp_unslash( $value ) { return $value; }
function absint( $value ) { return abs( (int) $value ); }
function get_current_blog_id() { return $GLOBALS['blog']; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function add_action( $hook, $callback ) {}
function get_transient( $key ) { return isset( $GLOBALS['cache'][$key] ) ? $GLOBALS['cache'][$key] : false; }
function set_transient( $key, $value, $ttl ) { $GLOBALS['cache'][$key] = $value; }
class WP_Error {
	public function __construct( $code, $message = '' ) {}
}
class PSource_Chat_Sanctions {
	public static function visibility_token() { return $GLOBALS['visibility']; }
}
function __( $text, $domain = '' ) { return $text; }
class Poll_Test_Chat {
	public $chat_sessions = array( 'room' => array( 'id' => 'room', 'moderator' => 'no' ) );
	public $polls = array();
	public $identity = '';
	public $queries = 0;
	public function chat_session_users_update_polltime( $session ) { $this->polls[] = $this->identity; }
	public function chat_session_get_message_new( $session ) { $this->queries++; return array(); }
	public function chat_session_build_row( $row, $session ) { return ''; }
}
require dirname( __DIR__ ) . '/includes/class-psource-chat-ajax.php';
$GLOBALS['cache'] = array();
$GLOBALS['access'] = true;
$GLOBALS['blog'] = 1;
$GLOBALS['visibility'] = 'first';
$GLOBALS['psource_chat'] = new Poll_Test_Chat();
$_SERVER['REMOTE_ADDR'] = '192.0.2.10';
$poll = new ReflectionMethod( 'PSource_Chat_AJAX', 'get_messages_optimized' );
$poll->setAccessible( true );
$GLOBALS['psource_chat']->identity = 'first';
$poll->invoke( null, 'room', 0 );
$GLOBALS['psource_chat']->identity = 'second';
$poll->invoke( null, 'room', 0 );
if ( $GLOBALS['psource_chat']->polls !== array( 'first', 'second' ) || $GLOBALS['psource_chat']->queries !== 1 ) {
	throw new RuntimeException( 'Each visitor must be recorded even when message rows are cached.' );
}
$GLOBALS['visibility'] = 'second';
$poll->invoke( null, 'room', 0 );
$GLOBALS['blog'] = 2;
$poll->invoke( null, 'room', 0 );
if ( $GLOBALS['psource_chat']->queries !== 3 ) {
	throw new RuntimeException( 'The message cache must be isolated by visibility state and website.' );
}
$GLOBALS['visibility'] = new WP_Error( 'sanctions_unavailable' );
if ( ! $poll->invoke( null, 'room', 0 ) instanceof WP_Error || $GLOBALS['psource_chat']->queries !== 3 ) {
	throw new RuntimeException( 'A visibility lookup failure must not return cached messages.' );
}
$GLOBALS['access'] = false;
if ( ! $poll->invoke( null, 'room', 0 ) instanceof WP_Error ) {
	throw new RuntimeException( 'Cached message rows must not bypass session access.' );
}
echo "Report polling checks passed.\n";
