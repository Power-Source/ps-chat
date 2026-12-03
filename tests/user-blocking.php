<?php
/**
 * Run with: php tests/user-blocking.php
 */
define( 'ABSPATH', __DIR__ . '/' );

function __( $text, $domain = '' ) { return $text; }
function sanitize_text_field( $value ) { return $value; }
function sanitize_key( $value ) { return $value; }
function wp_unslash( $value ) { return $value; }
function wp_verify_nonce( $nonce, $action ) { return $nonce === 'valid'; }
function is_user_logged_in() { return $GLOBALS['logged_in']; }
function get_current_user_id() { return 2; }
function wp_get_current_user() { return (object) array( 'user_email' => 'BLOCKED@example.test' ); }
function psource_chat_is_moderator( $session ) { return $GLOBALS['moderator']; }
function psource_chat_session_access( $session ) { return true; }
function get_transient( $key ) { return isset( $GLOBALS['sessions'][ $key ] ) ? $GLOBALS['sessions'][ $key ] : false; }
function get_option( $key, $default = false ) { return isset( $GLOBALS['options'][ $GLOBALS['blog'] ] ) ? $GLOBALS['options'][ $GLOBALS['blog'] ] : $default; }
function update_option( $key, $value ) { $GLOBALS['options'][ $GLOBALS['blog'] ] = $value; return true; }
function wp_send_json( $data, $status = 200 ) { $GLOBALS['json_response'] = $data; throw new RuntimeException( 'HTTP ' . $status ); }
function wp_send_json_error( $data = null, $status = 200 ) { throw new RuntimeException( 'HTTP ' . $status ); }
function wp_send_json_success() { throw new RuntimeException( 'success' ); }

require dirname( __DIR__ ) . '/includes/class-psource-chat.php';

class User_Block_Test_DB {
	public $base_prefix = 'wp_';
	public $users = 'wp_users';
	public $last_error = '';
	private $args;
	public function prepare( $query, ...$args ) { $this->args = $args; return $query; }
	public function get_row( $query ) {
		check_user_block( strpos( $query, "m.user_type='wordpress'" ) !== false, 'Only WordPress authors can be moderated.' );
		return $this->args === array( 7, 1, 'room', 'page' )
			? (object) array( 'ID' => 3, 'user_email' => 'target@example.test' ) : null;
	}
	public function get_results( $query ) {
		check_user_block( strpos( $query, 'LOWER(u.user_email)' ) !== false, 'Rows must be resolved from account email addresses.' );
		return array( (object) array( 'id' => 7, 'user_id' => 3, 'timestamp' => '2025-01-01 00:00:00' ) );
	}
}

class User_Block_Test_Chat extends PSOURCE_Chat {
	public function __construct() {
		$this->chat_auth = array( 'type' => 'wordpress', 'email' => 'forged@example.test' );
		$this->_chat_options['global'] = array( 'blocked_users' => array( 'blocked@example.test' ) );
	}
	public function get_option( $key, $section = 'page' ) {
		return isset( $this->_chat_options[ $section ][ $key ] ) ? $this->_chat_options[ $section ][ $key ] : null;
	}
}

class Preflight_Test_Chat extends User_Block_Test_Chat {
	public function chat_session_current_ip_blocked( $session ) { return false; }
	public function chat_session_current_user_blocked( $session ) { return $session['id'] === 'blocked'; }
}

function check_user_block( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}
function request_user_block( $chat, $expected ) {
	try {
		$chat->process_chat_actions();
		throw new RuntimeException( 'No response' );
	} catch ( RuntimeException $error ) {
		check_user_block( $error->getMessage() === $expected, 'Expected ' . $expected . ', got ' . $error->getMessage() );
	}
}

$GLOBALS['wpdb'] = new User_Block_Test_DB();
$GLOBALS['logged_in'] = true;
$GLOBALS['moderator'] = false;
$GLOBALS['blog'] = 1;
$session = array( 'id' => 'room', 'blog_id' => 1, 'session_type' => 'page' );
$GLOBALS['sessions'] = array( 'chat-session-room-page' => $session );
$chat = new User_Block_Test_Chat();
check_user_block( $chat->chat_session_current_user_blocked( $session ), 'The authenticated account, not the browser email, determines blocking.' );
check_user_block( $chat->chat_session_send_message( 'Test', $session ) === false, 'Blocked accounts cannot send messages.' );
check_user_block( $chat->chat_session_get_blocked_user_rows( $session ) === array( strtotime( '2025-01-01 00:00:00' ) . '-7' ), 'Expose message identifiers rather than email addresses.' );
$chat->_chat_options['global']['allowed_user_ids'] = array( 2, 3 );
check_user_block( ! $chat->chat_session_current_user_blocked( $session ), 'Allowed accounts bypass the email block list.' );
check_user_block( $chat->chat_session_get_blocked_user_rows( $session ) === array(), 'Allowed account messages are not marked as blocked.' );
$chat->_chat_options['global']['allowed_user_ids'] = array();
$metadata = $chat->chat_session_update_global_log( $session, array( 'blocked-users' => array( 'secret@example.test' ) ) );
check_user_block( ! isset( $metadata['blocked-users'] ) && $metadata['current-user-blocked'] === true, 'Polling must not expose the email block list.' );
$GLOBALS['moderator'] = true;
check_user_block( ! $chat->chat_session_current_user_blocked( $session ), 'Moderators retain the existing exemption.' );
$_POST = array(
	'function' => 'chat_session_moderate_user', 'nonce' => 'valid',
	'chat_id' => 'room', 'chat_session' => $session, 'row_id' => '100-7',
	'moderate_item' => 'forged@example.test', 'moderate_action' => 'block-user',
);
request_user_block( $chat, 'success' );
check_user_block( $GLOBALS['options'][1]['blocked_users'] === array( 'target@example.test' ), 'The target must come from the stored message.' );
$chat->_chat_options['global']['allowed_user_ids'] = array( 3 );
request_user_block( $chat, 'HTTP 400' );
$chat->_chat_options['global']['allowed_user_ids'] = array();
$_POST['nonce'] = 'invalid';
request_user_block( $chat, 'HTTP 200' );
$_POST['nonce'] = 'valid';
$GLOBALS['moderator'] = false;
request_user_block( $chat, 'HTTP 403' );
$GLOBALS['moderator'] = true;
$_POST['chat_id'] = 'other-room';
request_user_block( $chat, 'HTTP 403' );
$_POST['chat_id'] = 'room';
$_POST['row_id'] = '100-8';
request_user_block( $chat, 'HTTP 400' );
$_POST['row_id'] = '100-7';
$_POST['moderate_action'] = 'unblock-user';
request_user_block( $chat, 'success' );
check_user_block( $GLOBALS['options'][1]['blocked_users'] === array(), 'Unblocking must remove the stored author.' );
$GLOBALS['blog'] = 2;
$_POST['moderate_action'] = 'block-user';
request_user_block( $chat, 'success' );
check_user_block( $GLOBALS['options'][1]['blocked_users'] === array() && $GLOBALS['options'][2]['blocked_users'] === array( 'target@example.test' ), 'Block lists must be stored per website.' );

$preflight = new Preflight_Test_Chat();
$preflight->chat_sessions = array( 'open' => array( 'id' => 'open' ), 'blocked' => array( 'id' => 'blocked' ) );
$_POST = array( 'chat_messages' => array( 'open' => array( 'first' => 'one' ), 'blocked' => array( 'second' => 'two' ) ) );
try {
	$preflight->chat_message_send();
	throw new RuntimeException( 'No response' );
} catch ( RuntimeException $error ) {
	check_user_block( $error->getMessage() === 'HTTP 200' && $GLOBALS['json_response']['chat_id'] === 'blocked', 'A blocked chat must reject the batch before any other message is sent.' );
}

echo "User blocking checks passed.\n";
