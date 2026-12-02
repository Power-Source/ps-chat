<?php
/**
 * Run with: php tests/ip-moderation.php
 */
define( 'ABSPATH', __DIR__ . '/' );

function __( $text, $domain = '' ) { return $text; }
function sanitize_text_field( $value ) { return $value; }
function sanitize_key( $value ) { return $value; }
function wp_unslash( $value ) { return $value; }
function wp_verify_nonce( $nonce, $action ) { return $nonce === 'valid'; }
function is_user_logged_in() { return $GLOBALS['logged_in']; }
function psource_chat_is_moderator( $session ) { return $GLOBALS['moderator']; }
function psource_chat_session_access( $session ) { return true; }
function get_transient( $key ) { return isset( $GLOBALS['sessions'][ $key ] ) ? $GLOBALS['sessions'][ $key ] : false; }
function get_option( $key, $default = false ) { return isset( $GLOBALS['saved_options'] ) ? $GLOBALS['saved_options'] : $default; }
function update_option( $key, $value ) { $GLOBALS['saved_options'] = $value; return true; }
function get_site_option( $key, $default = false ) { return isset( $GLOBALS['ip_schema_version'] ) ? $GLOBALS['ip_schema_version'] : $default; }
function update_site_option( $key, $value ) { $GLOBALS['ip_schema_version'] = $value; return true; }
function wp_send_json( $data, $status = 200 ) { throw new RuntimeException( 'HTTP ' . $status ); }
function wp_send_json_error( $data = null, $status = 200 ) { throw new RuntimeException( 'HTTP ' . $status ); }
function wp_send_json_success() { throw new RuntimeException( 'success' ); }

require dirname( __DIR__ ) . '/includes/class-psource-chat.php';

class IP_Test_DB {
	public $base_prefix = 'wp_';
	public $last_error = '';
	public $column_exists = false;
	public $alter_succeeds = true;
	private $args;
	public function prepare( $query, ...$args ) { $this->args = $args; return $query; }
	public function get_var( $query ) {
		if ( strpos( $query, 'SHOW COLUMNS' ) === 0 ) {
			return $this->column_exists ? 'ip_verified' : null;
		}
		check_ip( strpos( $query, 'ip_verified=1' ) !== false, 'Only addresses recorded as verified may be moderated.' );
		return $this->args === array( 7, 1, 'room', 'page' ) ? '192.0.2.10' : null;
	}
	public function query( $query ) {
		if ( $this->alter_succeeds ) {
			$this->column_exists = true;
			return 1;
		}
		$this->last_error = 'Schema update failed';
		return false;
	}
	public function get_results( $query ) {
		check_ip( strpos( $query, 'ip_verified=1' ) !== false, 'Only verified messages may be marked as IP-blocked.' );
		return array( (object) array( 'id' => 7, 'timestamp' => '2025-01-01 00:00:00' ) );
	}
}

class IP_Test_Chat extends PSOURCE_Chat {
	public function __construct() {
		$this->chat_auth = array( 'type' => 'wordpress' );
		$this->ip_moderation_schema_ready = true;
		$this->_chat_options['global'] = array(
			'blocked_ip_addresses_active' => 'enabled',
			'blocked_ip_addresses' => array(),
		);
	}
	public function get_option( $key, $section = 'page' ) {
		return isset( $this->_chat_options[ $section ][ $key ] ) ? $this->_chat_options[ $section ][ $key ] : null;
	}
}

function check_ip( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}
function request_ip_action( $chat, $expected ) {
	try {
		$chat->process_chat_actions();
		throw new RuntimeException( 'No response' );
	} catch ( RuntimeException $error ) {
		check_ip( $error->getMessage() === $expected, 'Expected ' . $expected . ', got ' . $error->getMessage() );
	}
}

$GLOBALS['wpdb'] = new IP_Test_DB();
$GLOBALS['logged_in'] = true;
$GLOBALS['moderator'] = true;
$session = array( 'id' => 'room', 'blog_id' => 1, 'session_type' => 'page', 'blocked_ip_addresses_active' => 'enabled' );
$GLOBALS['sessions'] = array( 'chat-session-room-page' => $session );
$chat = new IP_Test_Chat();
$chat->ip_moderation_schema_ready = false;
$chat->ensure_ip_moderation_schema();
check_ip( $chat->ip_moderation_schema_ready && $GLOBALS['ip_schema_version'] === '1', 'A successful schema upgrade enables verified-IP moderation.' );
unset( $GLOBALS['ip_schema_version'] );
$GLOBALS['wpdb']->column_exists = false;
$GLOBALS['wpdb']->alter_succeeds = false;
$chat->ip_moderation_schema_ready = false;
$chat->ensure_ip_moderation_schema();
check_ip( ! $chat->ip_moderation_schema_ready && ! isset( $GLOBALS['ip_schema_version'] ), 'A failed upgrade must not enable IP moderation.' );
$GLOBALS['wpdb']->last_error = '';
$chat->ip_moderation_schema_ready = true;
$_POST = array(
	'function' => 'chat_session_moderate_ipaddress', 'nonce' => 'valid',
	'chat_id' => 'room', 'chat_session' => $session, 'row_id' => '100-7',
	'ip_address' => '203.0.113.99', 'moderate_action' => 'block-ip',
);
request_ip_action( $chat, 'success' );
check_ip( $GLOBALS['saved_options']['blocked_ip_addresses'] === array( '192.0.2.10' ), 'The address must come from the matching message, not the request.' );

$_SERVER['REMOTE_ADDR'] = '192.0.2.10';
$_SERVER['HTTP_X_FORWARD_FOR'] = '203.0.113.99';
$GLOBALS['moderator'] = false;
check_ip( $chat->chat_session_current_ip_blocked( $session ), 'A blocked peer must not bypass the block with a forwarding header.' );
check_ip( $chat->chat_session_send_message( 'Test', $session ) === false, 'Blocked peers cannot send messages.' );
check_ip( $chat->chat_session_get_blocked_ip_rows( $session ) === array( strtotime( '2025-01-01 00:00:00' ) . '-7' ), 'Only message identifiers should be exposed.' );
$chat->_chat_options['global']['allowed_ip_addresses'] = array( '192.0.2.10', '2001:db8::1' );
check_ip( ! $chat->chat_session_current_ip_blocked( $session ), 'An explicitly allowed address overrides the IP block list.' );
check_ip( $chat->chat_session_get_blocked_ip_rows( $session ) === array(), 'Allowed addresses must not be presented as blocked.' );
check_ip( $chat->chat_session_ip_allowed( '2001:0db8:0:0:0:0:0:1' ), 'Equivalent IPv6 addresses must match the allowlist.' );
$GLOBALS['moderator'] = true;
request_ip_action( $chat, 'HTTP 400' );
$GLOBALS['moderator'] = false;
$chat->_chat_options['global']['allowed_ip_addresses'] = array();
$disabled = $session;
$disabled['blocked_ip_addresses_active'] = 'disabled';
check_ip( ! $chat->chat_session_current_ip_blocked( $disabled ), 'Disabled sessions must not apply IP blocking.' );
request_ip_action( $chat, 'HTTP 403' );
$GLOBALS['moderator'] = true;
$_POST['row_id'] = '100-8';
request_ip_action( $chat, 'HTTP 400' );
$_POST['row_id'] = '100-7';
$chat->ip_moderation_schema_ready = false;
request_ip_action( $chat, 'HTTP 403' );
$chat->ip_moderation_schema_ready = true;
$_POST['nonce'] = 'invalid';
request_ip_action( $chat, 'HTTP 200' );
$_POST['nonce'] = 'valid';
$GLOBALS['sessions']['chat-session-room-page']['blocked_ip_addresses_active'] = 'disabled';
request_ip_action( $chat, 'HTTP 403' );
$GLOBALS['sessions']['chat-session-room-page'] = $session;
$_POST['chat_id'] = 'another-room';
request_ip_action( $chat, 'HTTP 403' );
$_POST['chat_id'] = 'room';
$chat->_chat_options['global']['blocked_ip_addresses_active'] = 'disabled';
request_ip_action( $chat, 'HTTP 403' );
$chat->_chat_options['global']['blocked_ip_addresses_active'] = 'enabled';
$_POST['moderate_action'] = 'unblock-ip';
request_ip_action( $chat, 'success' );
check_ip( $GLOBALS['saved_options']['blocked_ip_addresses'] === array(), 'Unblocking must remove the stored message address.' );

echo "IP moderation checks passed.\n";
