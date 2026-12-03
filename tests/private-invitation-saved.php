<?php
/** Run with: php tests/private-invitation-saved.php */
define( 'ABSPATH', __DIR__ . '/' );
class Invite_Response extends Exception {
	public $success;
	public function __construct( $success ) { $this->success = $success; }
}
class PSource_Chat_Avatar {
	public static function get_avatar( $id ) { return ''; }
}
class Invitation_DB {
	public $base_prefix = 'wp_';
	public $users = 'wp_users';
	public $last_error = '';
	public $insert_id = 0;
	public $queries = 0;
	public $fail = false;
	public $existing = false;
	public $participant_exists = false;
	public function prepare( $query, ...$args ) { return $query; }
	public function get_var( $query ) { return 7; }
	public function get_row( $query ) {
		if ( strpos( $query, 'invite_from.chat_id' ) !== false ) {
			return $this->existing ? (object) array( 'chat_id' => 'private-existing', 'invite_from_id' => 10, 'invite_to_id' => 11 ) : null;
		}
		return $this->participant_exists ? (object) array( 'id' => 60, 'archived' => 'yes', 'message' => '' ) : null;
	}
	public function get_results( $query ) { return array(); }
	public function query( $query ) {
		$this->queries++;
		if ( $this->fail && $this->queries === 2 ) return false;
		$this->insert_id = strpos( $query, 'INSERT INTO' ) === 0 ? 40 + $this->queries : 0;
		return 1;
	}
	public function insert( $table, $row, $formats ) {
		if ( $this->fail ) return false;
		$this->insert_id = 55;
		return 1;
	}
	public function update( $table, $row, $where, $formats, $where_formats ) {
		return $this->fail ? false : 1;
	}
}
function __( $text, $domain = '' ) { return $text; }
function is_user_logged_in() { return true; }
function get_current_user_id() { return 2; }
function wp_unslash( $value ) { return $value; }
function sanitize_text_field( $value ) { return $value; }
function sanitize_key( $value ) { return $value; }
function wp_generate_uuid4() { return '12345678-1234-1234-1234-123456789012'; }
function get_user_meta( $id, $key, $single ) { return array(); }
function get_userdata( $id ) { return (object) array( 'display_name' => 'Member' ); }
function current_time( $type, $gmt ) { return '2026-01-01 00:00:00'; }
function maybe_serialize( $value ) { return serialize( $value ); }
function wp_send_json_error( $data = null, $status = null ) { throw new Invite_Response( false ); }
function wp_send_json_success( $data = null ) { throw new Invite_Response( true ); }
function do_action( $name, ...$args ) { $GLOBALS['hooks'][] = array( $name, $args ); }
require dirname( __DIR__ ) . '/includes/class-psource-chat.php';
class Invitation_Chat extends PSOURCE_Chat {
	public function __construct() {
		$this->chat_auth = array( 'name' => 'Sender', 'avatar' => '', 'auth_hash' => md5( '2' ), 'ip_address' => '', 'type' => 'wordpress' );
	}
	public function chat_private_invite_authorize_request( $chat_id ) { return 2; }
	public function chat_private_invite_is_friend( $user_id, $target_id ) { return false; }
	public function chat_private_invite_get_participant( $chat_id, $user_id ) { return (object) array( 'id' => 10 ); }
	public function get_option( $key, $section = 'page' ) { return 'both'; }
}
function invite_check( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }
function run_invite( $chat, $method ) {
	try { $chat->$method(); } catch ( Invite_Response $result ) { return $result->success; }
	throw new RuntimeException( 'No response.' );
}
$GLOBALS['wpdb'] = new Invitation_DB();
$GLOBALS['hooks'] = array();
$chat = new Invitation_Chat();
$_REQUEST['psource-chat-to-user'] = md5( '7' );
invite_check( run_invite( $chat, 'chat_session_invite_private' ), 'New private invitation should succeed.' );
invite_check( $GLOBALS['hooks'] === array( array( 'psource_chat_private_invitation_saved', array( 42, 'private-12345678123412341234123456789012', 7 ) ) ), 'New invitation must emit its saved identity.' );

$GLOBALS['wpdb'] = new Invitation_DB();
$GLOBALS['wpdb']->existing = true;
$GLOBALS['hooks'] = array();
invite_check( run_invite( $chat, 'chat_session_invite_private' ), 'Existing private conversation can be reinvited.' );
invite_check( $GLOBALS['hooks'] === array( array( 'psource_chat_private_invitation_saved', array( 11, 'private-existing', 7 ) ) ), 'Reinvitation must use the existing conversation identity.' );

$GLOBALS['wpdb'] = new Invitation_DB();
$GLOBALS['wpdb']->fail = true;
$GLOBALS['hooks'] = array();
invite_check( ! run_invite( $chat, 'chat_session_invite_private' ) && ! $GLOBALS['hooks'], 'Failed recipient insert must not emit an invitation.' );
$GLOBALS['wpdb'] = new Invitation_DB();
$GLOBALS['wpdb']->existing = true;
$GLOBALS['wpdb']->fail = true;
$GLOBALS['hooks'] = array();
invite_check( ! run_invite( $chat, 'chat_session_invite_private' ) && ! $GLOBALS['hooks'], 'Failed recipient update must not emit an invitation.' );

$GLOBALS['wpdb'] = new Invitation_DB();
$GLOBALS['hooks'] = array();
$_POST = array( 'chat-id' => 'private-existing', 'user-hash' => md5( '7' ), 'source' => 'search' );
invite_check( run_invite( $chat, 'chat_private_invite_add_user' ), 'Adding a participant should succeed.' );
invite_check( $GLOBALS['hooks'] === array( array( 'psource_chat_private_invitation_saved', array( 55, 'private-existing', 7 ) ) ), 'Adding a participant must emit its saved invitation.' );
$GLOBALS['wpdb']->fail = true;
$GLOBALS['hooks'] = array();
invite_check( ! run_invite( $chat, 'chat_private_invite_add_user' ) && ! $GLOBALS['hooks'], 'A failed participant insert must not emit an invitation.' );
$GLOBALS['wpdb'] = new Invitation_DB();
$GLOBALS['wpdb']->participant_exists = true;
$GLOBALS['hooks'] = array();
invite_check( run_invite( $chat, 'chat_private_invite_add_user' ), 'An archived participant can be reinvited.' );
invite_check( $GLOBALS['hooks'] === array( array( 'psource_chat_private_invitation_saved', array( 60, 'private-existing', 7 ) ) ), 'Reinviting a participant must emit the stored invitation ID.' );
$GLOBALS['wpdb']->fail = true;
$GLOBALS['hooks'] = array();
invite_check( ! run_invite( $chat, 'chat_private_invite_add_user' ) && ! $GLOBALS['hooks'], 'A failed participant update must not emit an invitation.' );
echo "Private invitation event checks passed.\n";
