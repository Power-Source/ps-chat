<?php
/**
 * Run with: php tests/moderation-session.php
 */
define( 'ABSPATH', __DIR__ . '/' );

function __( $text, $domain = '' ) { return $text; }
function sanitize_text_field( $value ) { return $value; }
function sanitize_key( $value ) { return $value; }
function wp_unslash( $value ) { return $value; }
function wp_verify_nonce( $nonce, $action ) { return $nonce === 'valid'; }
function get_transient( $key ) { return isset( $GLOBALS['stored_sessions'][ $key ] ) ? $GLOBALS['stored_sessions'][ $key ] : false; }
function psource_chat_session_access( $session ) { return empty( $session['deny_access'] ); }
function wp_send_json( $data, $status = 200 ) { throw new RuntimeException( 'HTTP ' . $status ); }
function wp_send_json_error( $data ) { throw new RuntimeException( 'Invalid nonce' ); }

require dirname( __DIR__ ) . '/includes/class-psource-chat.php';

class Moderation_Session_Test extends PSOURCE_Chat {
	public $received_session;
	public function __construct() {}
	public function chat_session_moderate_user() { $this->received_session = $_POST['chat_session']; }
	public function chat_session_friendship_status() { $this->received_session = $_POST['chat_session']; }
	public function chat_session_sanction_user() { $this->received_session = $_POST['chat_session']; }
}

function check_moderation( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$chat = new Moderation_Session_Test();
$GLOBALS['stored_sessions'] = array(
	'chat-session-room-page' => array( 'id' => 'room', 'session_type' => 'page', 'moderator_roles' => array( 'administrator' ) ),
);
$_POST = array(
	'function' => 'chat_session_moderate_user',
	'nonce' => 'valid',
	'chat_id' => 'room',
	'chat_session' => array( 'id' => 'room', 'session_type' => 'page', 'moderator_roles' => array( 'subscriber' ) ),
);
$chat->process_chat_actions();
check_moderation( $chat->received_session['moderator_roles'] === array( 'administrator' ), 'Moderation must use stored roles.' );
$_POST['function'] = 'chat_session_friendship_status';
$chat->process_chat_actions();
check_moderation( $chat->received_session['moderator_roles'] === array( 'administrator' ), 'Friendship status must use stored roles.' );
$_POST['function'] = 'chat_session_sanction_user';
$chat->process_chat_actions();
check_moderation( $chat->received_session['moderator_roles'] === array( 'administrator' ), 'Sanctions must use stored roles.' );

foreach ( array( 'missing', 'mismatch', 'denied' ) as $case ) {
	$_POST['chat_session'] = array( 'id' => 'room', 'session_type' => 'page' );
	$_POST['chat_id'] = 'room';
	if ( $case === 'missing' ) {
		$_POST['chat_session']['id'] = 'unknown';
	} elseif ( $case === 'mismatch' ) {
		$_POST['chat_id'] = 'another-room';
	} else {
		$GLOBALS['stored_sessions']['chat-session-room-page']['deny_access'] = true;
	}
	try {
		$chat->process_chat_actions();
		throw new RuntimeException( 'Expected denial for ' . $case );
	} catch ( RuntimeException $error ) {
		check_moderation( $error->getMessage() === 'HTTP 403', 'Unexpected result for ' . $case );
	}
}

echo "Moderation session checks passed.\n";
