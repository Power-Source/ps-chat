<?php
/** Run with: php tests/moderator-availability.php */
define( 'ABSPATH', __DIR__ . '/' );
function __( $message, $domain = '' ) { return $message; }
function wp_json_encode( $value ) { return json_encode( $value ); }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function psource_chat_is_moderator( $session ) { return $GLOBALS['moderator']; }
function get_site_transient( $key ) {
	$entry = isset( $GLOBALS['presence'][ $key ] ) ? $GLOBALS['presence'][ $key ] : null;
	return $entry && $entry['expires'] > $GLOBALS['clock'] ? $entry['value'] : false;
}
function set_site_transient( $key, $value, $ttl ) {
	$GLOBALS['presence'][ $key ] = array( 'value' => $value, 'expires' => $GLOBALS['clock'] + $ttl );
	return true;
}
function delete_site_transient( $key ) { unset( $GLOBALS['presence'][ $key ] ); }
class WP_Error {
	private $code;
	private $message;
	public function __construct( $code, $message, $data = null ) { $this->code = $code; $this->message = $message; }
	public function get_error_code() { return $this->code; }
	public function get_error_message() { return $this->message; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
require dirname( __DIR__ ) . '/includes/class-psource-chat.php';
class Availability_DB {
	public $base_prefix = 'wp_';
	public $last_error = '';
	public $rows = array();
	public $fail = false;
	public function prepare( $query, ...$args ) {
		return array( $query, count( $args ) === 1 && is_array( $args[0] ) ? $args[0] : $args );
	}
	public function query( $prepared ) {
		list( $query, $args ) = $prepared;
		$this->rows[ $args[0] . '|' . $args[1] . '|' . $args[2] ] = array(
			'blog_id' => $args[0], 'chat_id' => $args[1], 'hash' => $args[2],
			'moderator' => $args[9], 'user_type' => $args[10], 'last_polled' => $GLOBALS['clock'],
		);
		return 1;
	}
	public function get_col( $prepared ) {
		if ( $this->fail ) {
			$this->last_error = 'test database failure';
			return null;
		}
		$this->last_error = '';
		$args = $prepared[1];
		$hashes = array();
		foreach ( $this->rows as $row ) {
			if ( $row['blog_id'] == $args[0] && $row['chat_id'] === $args[1] && $row['user_type'] === 'wordpress' && $row['last_polled'] >= $GLOBALS['clock'] - $args[2] ) {
				$hashes[] = $row['hash'];
			}
		}
		return $hashes;
	}
}
class Availability_Chat extends PSOURCE_Chat {
	public $status = 'open';
	public function __construct() {
		$this->chat_auth = array( 'type' => 'wordpress', 'name' => 'Moderator', 'auth_hash' => 'moderator' );
	}
	public function get_option( $name, $section = '' ) { return $name === 'session_poll_interval_meta' ? 5 : 3; }
	public function chat_session_get_meta( $session, $key = '' ) { return $this->status; }
}
function check_availability( $condition, $message ) {
	if ( ! $condition ) throw new RuntimeException( $message );
}
$GLOBALS['wpdb'] = new Availability_DB();
$GLOBALS['presence'] = array();
$GLOBALS['clock'] = 100;
$GLOBALS['moderator'] = false;
$chat = new Availability_Chat();
$session = array(
	'id' => 'room', 'blog_id' => 1, 'session_type' => 'site', 'ip_address' => '127.0.0.1',
	'users_list_threshold_delete' => 20, 'session_status_auto_close' => 'no',
	'box_input_moderator_hide' => 'disabled', 'box_input_moderator_hide_label' => '<b>Bitte warten</b>',
	'box_input_moderator_available_label' => '<b>Wir sind da</b>',
);
check_availability( $chat->chat_session_moderator_availability( $session ) === null, 'Unconfigured chats remain unchanged.' );
check_availability( $chat->chat_session_check_moderator_availability( $session ) === true, 'Unconfigured chats allow writing.' );
foreach ( array( 'session_status_auto_close', 'box_input_moderator_hide' ) as $option ) {
	$enabled = $session;
	$enabled[ $option ] = $option === 'session_status_auto_close' ? 'yes' : 'enabled';
	check_availability( $chat->chat_session_moderator_availability( $enabled ) === array( 'state' => 'waiting', 'message' => 'Bitte warten' ), 'Either option must show the configured waiting text.' );
	check_availability( is_wp_error( $chat->chat_session_check_moderator_availability( $enabled ) ), 'Writing must be blocked while nobody moderates.' );
	check_availability( is_wp_error( $chat->chat_session_send_message( 'Test', $enabled ) ), 'The shared message path must reject writes while waiting.' );
	check_availability( $chat->chat_session_update_meta_log( $enabled )['moderator-availability']['state'] === 'waiting', 'Polling metadata must contain the current status.' );
}
$session['session_status_auto_close'] = 'yes';
$GLOBALS['moderator'] = true;
check_availability( $chat->chat_session_check_moderator_availability( $session ) === true, 'A moderator can enter while waiting.' );
$chat->chat_auth['type'] = 'public_user';
check_availability( is_wp_error( $chat->chat_session_check_moderator_availability( $session ) ), 'A guest cannot bypass availability through a moderator flag.' );
$chat->chat_auth['type'] = 'wordpress';
$chat->chat_session_users_update_polltime( $session );
$GLOBALS['moderator'] = false;
check_availability( $chat->chat_session_moderator_availability( $session )['state'] === 'available', 'Polling makes the chat available.' );
check_availability( $chat->chat_session_moderator_availability( $session )['message'] === 'Wir sind da', 'The available text is configurable and plain text.' );
$default_label = $session;
$default_label['box_input_moderator_available_label'] = '';
check_availability( $chat->chat_session_moderator_availability( $default_label )['message'] === 'Moderator verfügbar', 'An empty available text uses the default.' );
check_availability( $chat->chat_session_check_moderator_availability( $session ) === true, 'An active moderator permits writing.' );
$other = $session;
$other['blog_id'] = 2;
check_availability( $chat->chat_session_moderator_availability( $other )['state'] === 'waiting', 'Presence must be scoped by site.' );
$other = $session;
$other['id'] = 'other';
check_availability( $chat->chat_session_moderator_availability( $other )['state'] === 'waiting', 'Presence must be scoped by chat.' );
$other = $session;
$other['session_type'] = 'page';
check_availability( $chat->chat_session_moderator_availability( $other )['state'] === 'waiting', 'Presence must be scoped by session type even if IDs collide.' );
$chat->chat_session_users_update_polltime( $other );
check_availability( $chat->chat_session_moderator_availability( $session )['state'] === 'available', 'A different session type must not revoke an active moderator.' );
$network = $session;
$network['id'] = 'network';
$network['session_type'] = 'network-site';
$network['blog_id'] = 0;
$GLOBALS['moderator'] = true;
$chat->chat_session_users_update_polltime( $network );
$GLOBALS['moderator'] = false;
check_availability( $chat->chat_session_moderator_availability( $network )['state'] === 'available', 'Network chats use shared network-scoped presence.' );
$chat->status = 'closed';
check_availability( $chat->chat_session_moderator_availability( $session )['state'] === 'closed', 'A manual closure takes precedence.' );
check_availability( is_wp_error( $chat->chat_session_check_moderator_availability( $session ) ), 'A manual closure blocks non-moderators.' );
$GLOBALS['moderator'] = true;
check_availability( $chat->chat_session_check_moderator_availability( $session ) === true, 'Moderators can manage manually closed chats.' );
$chat->status = 'open';
$GLOBALS['moderator'] = false;
$chat->chat_session_users_update_polltime( $session );
check_availability( $GLOBALS['wpdb']->rows['1|room|moderator']['moderator'] === 'no', 'Role changes update existing presence rows.' );
check_availability( $chat->chat_session_moderator_availability( $session )['state'] === 'waiting', 'Role changes revoke the presence marker.' );
$GLOBALS['moderator'] = true;
$chat->chat_session_users_update_polltime( $session );
$GLOBALS['moderator'] = false;
$GLOBALS['clock'] += $chat->chat_session_moderator_presence_timeout( $session ) + 1;
check_availability( $chat->chat_session_moderator_availability( $session )['state'] === 'waiting', 'Inactive moderators expire.' );
$GLOBALS['moderator'] = true;
$chat->chat_session_users_update_polltime( $session );
$GLOBALS['moderator'] = false;
check_availability( $chat->chat_session_moderator_availability( $session )['state'] === 'available', 'Returning automatically restores availability.' );
$GLOBALS['wpdb']->fail = true;
check_availability( $chat->chat_session_moderator_availability( $session )['state'] === 'error', 'Database errors must be visible.' );
check_availability( is_wp_error( $chat->chat_session_check_moderator_availability( $session ) ), 'Database errors must not permit writing.' );
$other = $session;
$other['session_type'] = 'private';
check_availability( $chat->chat_session_moderator_availability( $other ) === null, 'Private chats retain their existing behavior.' );
$other = $session;
$other['access_provider'] = 'support';
check_availability( $chat->chat_session_moderator_availability( $other ) === null, 'Support-provider chats retain their existing behavior.' );
echo "Moderator availability checks passed.\n";
