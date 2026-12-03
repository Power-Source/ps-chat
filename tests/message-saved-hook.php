<?php
/** Run with: php tests/message-saved-hook.php */
define( 'ABSPATH', __DIR__ . '/' );
function __( $message, $domain = '' ) { return $message; }
function sanitize_text_field( $value ) { return $value; }
function wp_unslash( $value ) { return $value; }
function do_action( $name, ...$args ) { $GLOBALS['hooks'][] = array( $name, $args ); }
require dirname( __DIR__ ) . '/includes/class-psource-chat.php';
class Saved_Message_DB {
	public $base_prefix = 'wp_';
	public $charset = 'utf8mb4';
	public $insert_id = 0;
	public $succeed = true;
	public function prepare( $query, ...$args ) { return $query; }
	public function query( $query ) {
		if ( $this->succeed ) {
			$this->insert_id = 42;
			return 1;
		}
		$this->insert_id = 42;
		return false;
	}
}
class Saved_Message_Chat extends PSOURCE_Chat {
	public function __construct() {
		$this->chat_auth = array( 'name' => 'Member', 'auth_hash' => 'sender', 'type' => 'wordpress' );
	}
	public function chat_session_current_ip_blocked( $session ) { return false; }
	public function chat_session_current_user_blocked( $session ) { return false; }
	public function chat_session_get_meta( $session, $key = '' ) { return 12; }
	public function chat_session_set_meta( $session, $key = '', $meta = '' ) {
		$GLOBALS['wpdb']->insert_id = 99;
		return true;
	}
}
function check_saved_message( $condition, $message ) {
	if ( ! $condition ) throw new RuntimeException( $message );
}
$GLOBALS['wpdb'] = new Saved_Message_DB();
$GLOBALS['hooks'] = array();
$chat = new Saved_Message_Chat();
$session = array( 'id' => 'room', 'blog_id' => 1, 'session_type' => 'site', 'moderator' => 'no' );
check_saved_message( $chat->chat_session_send_message( 'Hallo', $session ) === 42, 'The saved message ID must survive metadata writes.' );
check_saved_message( count( $GLOBALS['hooks'] ) === 1 && $GLOBALS['hooks'][0][0] === 'psource_chat_message_saved', 'A successful save must emit one event.' );
check_saved_message( $GLOBALS['hooks'][0][1] === array( 42, array( 'id' => 'room', 'blog_id' => 1, 'session_type' => 'site' ), 'sender', 'wordpress', array( 'access_provider' => '', 'login_options' => null, 'session_url' => '' ) ), 'The event must identify the saved message, session and sender.' );
$GLOBALS['wpdb']->succeed = false;
check_saved_message( ! $chat->chat_session_send_message( 'Hallo', $session ), 'A failed insert must not succeed.' );
check_saved_message( count( $GLOBALS['hooks'] ) === 1, 'A failed insert must not emit an event even with a stale insert ID.' );
echo "Message saved hook checks passed.\n";
