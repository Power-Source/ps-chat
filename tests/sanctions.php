<?php
/** Run with: php tests/sanctions.php */
define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );

class WP_Error {
	public $code;
	public function __construct( $code, $message = '' ) { $this->code = $code; }
	public function get_error_message() { return $this->code; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function __( $text, $domain = '' ) { return $text; }
function add_action( $hook, $callback ) {}
function get_site_option( $key ) { return '2'; }
function get_current_blog_id() { return $GLOBALS['blog']; }
function get_current_user_id() { return $GLOBALS['user']; }
function is_user_logged_in() { return $GLOBALS['user'] > 0; }
function current_user_can( $capability ) { return $GLOBALS['admin']; }
function get_userdata( $user_id ) { return $user_id === 20 || $user_id === 30 ? (object) array( 'ID' => $user_id, 'display_name' => 'Test ' . $user_id ) : false; }
function wp_get_current_user() { return (object) array( 'roles' => $GLOBALS['roles'] ); }
function psource_chat_is_moderator( $session ) { return $GLOBALS['moderator']; }
function psource_chat_session_access( $session ) { return PSource_Chat_Sanctions::filter_session_access( true, $session ); }
function wp_unslash( $value ) { return $value; }
function sanitize_key( $value ) { return $value; }
function sanitize_text_field( $value ) { return $value; }
function sanitize_textarea_field( $value ) { return $value; }
function absint( $value ) { return abs( (int) $value ); }
function wp_verify_nonce( $nonce, $action ) { return $nonce === 'valid'; }
function is_multisite() { return false; }
function update_option( $key, $value ) { $GLOBALS['saved_options'][ $key ] = $value; return true; }
function get_option( $key, $default = false ) { return isset( $GLOBALS['saved_options'][ $key ] ) ? $GLOBALS['saved_options'][ $key ] : $default; }
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function add_query_arg( $args, $url ) { return $url . '?' . http_build_query( $args ); }
function wp_nonce_url( $url, $action ) { return $url . '&_wpnonce=' . $action; }
function get_transient( $key ) { return isset( $GLOBALS['sessions'][ $key ] ) ? $GLOBALS['sessions'][ $key ] : false; }
function wp_send_json( $data, $status = 200 ) { throw new RuntimeException( 'HTTP ' . $status ); }
function wp_send_json_error( $data = null, $status = 200 ) { throw new RuntimeException( 'HTTP ' . $status ); }
function wp_send_json_success( $data = null ) { $GLOBALS['json_data'] = $data; throw new RuntimeException( 'success' ); }
function esc_html__( $text, $domain = '' ) { return $text; }
function esc_html( $text ) { return $text; }
function esc_attr( $text ) { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $text ) { return esc_attr( $text ); }
function esc_html_e( $text, $domain = '' ) { echo esc_html( $text ); }
function esc_attr_e( $text, $domain = '' ) { echo esc_attr( $text ); }
function selected( $value, $expected ) { if ( $value === $expected ) echo 'selected'; }
function wp_nonce_field( $action ) { echo '<input type="hidden" name="_wpnonce" value="valid">'; }
function submit_button( $text, $type = 'primary' ) { echo '<button>' . esc_html( $text ) . '</button>'; }
function wp_date( $format, $time ) { return (string) $time; }
function check_admin_referer( $action ) {
	if ( ! isset( $_POST['_wpnonce'] ) || $_POST['_wpnonce'] !== 'valid' ) throw new RuntimeException( 'nonce' );
}
function wp_die( $message, $title = '', $args = array() ) { throw new RuntimeException( 'HTTP ' . ( isset( $args['response'] ) ? $args['response'] : 500 ) ); }
function wp_safe_redirect( $url ) { throw new RuntimeException( 'redirect' ); }

require dirname( __DIR__ ) . '/includes/class-psource-chat-sanctions.php';
require dirname( __DIR__ ) . '/includes/class-psource-chat.php';
require dirname( __DIR__ ) . '/includes/class-psource-chat-ajax.php';

class Sanction_Test_DB {
	public $base_prefix = 'wp_';
	public $users = 'wp_users';
	public $last_error = '';
	public $rows = array();
	public $ip_rows = array();
	public $args;
	public $fail = false;
	public $render_rows = array();
	public function prepare( $query, ...$args ) { $this->args = $args; return $query; }
	public function get_results( $query ) { return $this->render_rows; }
	public function query( $query ) {
		if ( $this->fail ) { $this->last_error = 'test failure'; return false; }
		if ( strpos( $query, '(blog_id,user_id,ip_address,kind' ) !== false ) {
			list( $blog, $ip, $kind, $read, $expires ) = $this->args;
			$this->ip_rows[$blog][$ip] = array( 'kind' => $kind, 'read_denied' => $read, 'expires_at' => $expires );
			return 1;
		}
		list( $blog, $user, $kind, $read, $expires, $actor, $updated, $reason ) = $this->args;
		$this->rows[$blog][$user] = array( 'kind' => $kind, 'read_denied' => $read, 'expires_at' => $expires );
		return 1;
	}
	public function get_row( $query, $format ) {
		if ( $this->fail ) { $this->last_error = 'test failure'; return null; }
		if ( strpos( $query, 'SELECT expires_at FROM' ) !== false ) {
			if ( strpos( $query, 'user_id=0 AND ip_address=' ) !== false ) {
				list( $blog, $ip ) = $this->args;
				return isset( $this->ip_rows[$blog][$ip] ) ? $this->ip_rows[$blog][$ip] : null;
			}
			list( $blog, $user ) = $this->args;
			return isset( $this->rows[$blog][$user] ) ? $this->rows[$blog][$user] : null;
		}
		check_sanction( strpos( $query, 'expires_at=0 OR expires_at>%d' ) !== false, 'Restriction lookups must include permanent bans.' );
		if ( strpos( $query, 'user_id=0 AND ip_address=' ) !== false ) {
			list( $blog, $ip, $now ) = $this->args;
			$row = isset( $this->ip_rows[$blog][$ip] ) ? $this->ip_rows[$blog][$ip] : null;
			return $row && ( $row['expires_at'] === 0 || $row['expires_at'] > $now ) ? $row : null;
		}
		list( $blog, $user, $now ) = $this->args;
		$row = isset( $this->rows[$blog][$user] ) ? $this->rows[$blog][$user] : null;
		return $row && ( $row['expires_at'] === 0 || $row['expires_at'] > $now ) ? $row : null;
	}
	public function get_var( $query ) {
		if ( strpos( $query, 'SELECT COUNT(*)' ) !== false ) {
			if ( $this->fail ) { $this->last_error = 'test failure'; return null; }
			list( $blog, $now ) = $this->args;
			return count( array_filter( isset( $this->ip_rows[$blog] ) ? $this->ip_rows[$blog] : array(), function ( $row ) use ( $now ) {
				return $row['kind'] === 'ban' && ! empty( $row['read_denied'] ) && ( $row['expires_at'] === 0 || $row['expires_at'] > $now );
			} ) );
		}
		if ( strpos( $query, "ip_verified=1" ) !== false ) {
			if ( $this->args === array( 9, 1, 'room', 'page' ) ) return '192.0.2.9';
			return $this->args === array( 7, 1, 'room', 'page' ) && strpos( $query, "user_type IN ('wordpress','public_user')" ) !== false ? '192.0.2.9' : null;
		}
		check_sanction( strpos( $query, "m.user_type='wordpress'" ) !== false, 'Target must be a WordPress author.' );
		return in_array( $this->args, array(
			array( 7, 1, 'room', 'page' ),
			array( 7, 0, 'private-room', 'private' ),
		), true ) ? 20 : null;
	}
}
class Sanction_Test_Chat extends PSOURCE_Chat {
	public function __construct() {
		$this->_chat_options_defaults['fonts_list'] = array();
	}
	public function chat_private_invite_get_participant( $chat_id, $user_id ) { return $GLOBALS['participant']; }
	public function get_option( $key, $section = 'page' ) {
		if ( $key === 'moderator_roles' ) return $GLOBALS['site_moderator_roles'];
		if ( $key === 'allowed_ip_addresses' ) return $GLOBALS['allowed_ip_addresses'];
		if ( $key === 'allowed_user_ids' ) return $GLOBALS['allowed_user_ids'];
		return array();
	}
}
function check_sanction( $condition, $message ) {
	if ( ! $condition ) throw new RuntimeException( $message );
}
function request_sanction( $chat, $expected ) {
	try {
		$chat->process_chat_actions();
		throw new RuntimeException( 'No response' );
	} catch ( RuntimeException $error ) {
		check_sanction( $error->getMessage() === $expected, 'Expected ' . $expected . ', got ' . $error->getMessage() );
	}
}
function request_sanction_edit( $expected ) {
	try {
		PSource_Chat_Sanctions::edit_from_admin();
		throw new RuntimeException( 'No response' );
	} catch ( RuntimeException $error ) {
		check_sanction( $error->getMessage() === $expected, 'Expected ' . $expected . ', got ' . $error->getMessage() );
	}
}

$GLOBALS['wpdb'] = new Sanction_Test_DB();
$_SERVER['REMOTE_ADDR'] = '192.0.2.30';
$GLOBALS['blog'] = 1;
$GLOBALS['user'] = 30;
$GLOBALS['admin'] = false;
$GLOBALS['moderator'] = true;
$GLOBALS['roles'] = array( 'subscriber' );
$GLOBALS['site_moderator_roles'] = array( 'editor' );
$GLOBALS['allowed_ip_addresses'] = array();
$GLOBALS['allowed_user_ids'] = array();
$GLOBALS['participant'] = true;
$session = array( 'id' => 'room', 'blog_id' => 1, 'session_type' => 'page' );
$GLOBALS['sessions'] = array( 'chat-session-room-page' => $session );
$chat = new Sanction_Test_Chat();
$chat->ip_moderation_schema_ready = true;
$GLOBALS['psource_chat'] = $chat;
$private = array( 'id' => 'private-room', 'blog_id' => 0, 'session_type' => 'private' );
check_sanction( ! PSource_Chat_Sanctions::can_moderate( $private ), 'A private host is not automatically a site moderator.' );
$GLOBALS['roles'] = array( 'editor' );
check_sanction( PSource_Chat_Sanctions::can_moderate( $private ), 'An accepted participant with a configured site moderator role can moderate.' );
$GLOBALS['participant'] = false;
check_sanction( ! PSource_Chat_Sanctions::can_moderate( $private ), 'A site moderator cannot moderate a private chat without participating.' );
$GLOBALS['admin'] = true;
check_sanction( ! PSource_Chat_Sanctions::can_moderate( $private ), 'An administrator must also be an accepted participant.' );
$GLOBALS['participant'] = true;
check_sanction( PSource_Chat_Sanctions::can_moderate( $private ), 'An administrator who participates can moderate.' );
$GLOBALS['admin'] = false;
$_POST = array(
	'function' => 'chat_session_sanction_user', 'nonce' => 'valid',
	'chat_id' => 'room', 'chat_session' => $session, 'message_id' => '7',
	'kind' => 'ban', 'minutes' => '10', 'read_denied' => '1', 'reason' => 'test',
	'user_id' => '30',
);
request_sanction( $chat, 'success' );
check_sanction( isset( $GLOBALS['wpdb']->rows[1][20] ) && ! isset( $GLOBALS['wpdb']->rows[1][30] ), 'The target must be resolved from the message, not the request.' );
$_POST['target'] = 'ip';
request_sanction( $chat, 'success' );
check_sanction( isset( $GLOBALS['wpdb']->ip_rows[1]['192.0.2.9'] ), 'An account IP ban must use the verified address of the message.' );
$_POST['target'] = 'invalid';
request_sanction( $chat, 'HTTP 403' );
$_POST['target'] = 'ip';
$_POST['kind'] = 'mute';
request_sanction( $chat, 'HTTP 403' );
$_POST['kind'] = 'ban';
$_POST['target'] = 'author';
$saved_restriction = $GLOBALS['wpdb']->rows[1][20];
unset( $GLOBALS['wpdb']->rows[1][20] );
$GLOBALS['user'] = 20;
$_POST['target'] = 'ip';
request_sanction( $chat, 'HTTP 400' );
$GLOBALS['user'] = 30;
$GLOBALS['wpdb']->rows[1][20] = $saved_restriction;
$_POST['target'] = 'author';
$sanction_request = $_POST;
$_POST['function'] = 'chat_session_allow_target';
$_POST['target'] = 'account';
request_sanction( $chat, 'HTTP 403' );
$GLOBALS['admin'] = true;
request_sanction( $chat, 'success' );
check_sanction( $GLOBALS['saved_options']['psource-chat-global']['allowed_user_ids'] === array( 20 ), 'Only an administrator can add the message author to the account allowlist.' );
request_sanction( $chat, 'success' );
check_sanction( $GLOBALS['saved_options']['psource-chat-global']['allowed_user_ids'] === array( 20 ), 'Adding the same account twice must not duplicate it.' );
$_POST['target'] = 'ip';
request_sanction( $chat, 'success' );
check_sanction( $GLOBALS['saved_options']['psource-chat-global']['allowed_ip_addresses'] === array( '192.0.2.9' ), 'The IP allowlist must use the verified address from the message.' );
$_POST['nonce'] = 'invalid';
request_sanction( $chat, 'HTTP 200' );
$_POST['nonce'] = 'valid';
$_SERVER['REMOTE_ADDR'] = '192.0.2.9';
request_sanction( $chat, 'HTTP 403' );
$_SERVER['REMOTE_ADDR'] = '192.0.2.30';
$_POST['message_id'] = '999';
request_sanction( $chat, 'HTTP 400' );
$_POST['function'] = 'chat_session_delete_account_link';
$_POST['message_id'] = '7';
$GLOBALS['allowed_user_ids'] = array( 20 );
request_sanction( $chat, 'HTTP 403' );
$GLOBALS['allowed_user_ids'] = array();
request_sanction( $chat, 'success' );
check_sanction( strpos( $GLOBALS['json_data']['url'], 'users.php?action=delete&user=20&_wpnonce=bulk-users' ) !== false, 'The account action must lead to the core confirmation for the message author.' );
$GLOBALS['admin'] = false;
request_sanction( $chat, 'HTTP 403' );
$_POST = $sanction_request;
$_POST['minutes'] = '0';
request_sanction( $chat, 'success' );
check_sanction( $GLOBALS['wpdb']->rows[1][20]['expires_at'] === 0, 'A permanent ban can be created through the moderation endpoint.' );
$_POST['kind'] = 'mute';
request_sanction( $chat, 'HTTP 400' );
$_POST['kind'] = 'ban';
$_POST['minutes'] = '10';
$GLOBALS['sessions']['chat-session-private-room-private'] = $private;
$public_request = $_POST;
$_POST['chat_id'] = 'private-room';
$_POST['chat_session'] = $private;
$GLOBALS['participant'] = false;
request_sanction( $chat, 'HTTP 403' );
$GLOBALS['participant'] = true;
request_sanction( $chat, 'success' );
$_POST = $public_request;
$_POST['message_id'] = '9';
request_sanction( $chat, 'success' );
check_sanction( isset( $GLOBALS['wpdb']->ip_rows[1]['192.0.2.9'] ), 'Guest restrictions use the verified message IP.' );
$GLOBALS['user'] = 0;
$_SERVER['REMOTE_ADDR'] = '192.0.2.9';
check_sanction( PSource_Chat_Sanctions::current_user_cannot_write() && PSource_Chat_Sanctions::current_user_cannot_read(), 'The guest IP ban prevents writes and reads.' );
$GLOBALS['allowed_ip_addresses'] = array( '192.0.2.9' );
check_sanction( ! PSource_Chat_Sanctions::current_user_cannot_write() && ! PSource_Chat_Sanctions::current_user_cannot_read(), 'The IP allowlist overrides guest IP sanctions.' );
$GLOBALS['allowed_ip_addresses'] = array();
$GLOBALS['blog'] = 2;
check_sanction( ! PSource_Chat_Sanctions::current_user_cannot_write(), 'Guest restrictions are isolated per website.' );
$GLOBALS['blog'] = 1;
$GLOBALS['wpdb']->ip_rows[1]['192.0.2.9']['expires_at'] = time() - 1;
check_sanction( ! PSource_Chat_Sanctions::current_user_cannot_write(), 'Guest restrictions expire.' );
$GLOBALS['user'] = 30;
$_SERVER['REMOTE_ADDR'] = '192.0.2.30';
check_sanction( is_wp_error( PSource_Chat_Sanctions::save_ip( '192.0.2.30', 'ban', 5, true, '' ) ), 'The moderator cannot ban their own IP.' );
$GLOBALS['allowed_ip_addresses'] = array( '192.0.2.9' );
check_sanction( is_wp_error( PSource_Chat_Sanctions::save_ip( '192.0.2.9', 'mute', 5, false, '' ) ), 'Allowed IP addresses cannot be sanctioned.' );
$GLOBALS['allowed_ip_addresses'] = array();
$_POST = $public_request;
$GLOBALS['user'] = 20;
check_sanction( PSource_Chat_Sanctions::current_user_cannot_write(), 'An active ban prevents sending.' );
check_sanction( ! psource_chat_session_access( $session ), 'A read ban denies access.' );
$original_post = $_POST;
$_POST = array( 'function' => 'chat_messages_update', 'nonce' => 'valid' );
request_sanction( $chat, 'HTTP 403' );
$validate = new ReflectionMethod( 'PSource_Chat_AJAX', 'validate_session' );
check_sanction( ! $validate->invoke( null, 'room' ), 'A read ban must reject modern and lightweight polling before cache access.' );
$_POST = $original_post;
$GLOBALS['blog'] = 2;
check_sanction( ! PSource_Chat_Sanctions::current_user_cannot_write() && psource_chat_session_access( $session ), 'Restrictions are isolated per website, including shared sessions.' );
$GLOBALS['blog'] = 1;
$GLOBALS['wpdb']->rows[1][20]['expires_at'] = time() - 1;
check_sanction( ! PSource_Chat_Sanctions::current_user_cannot_write() && psource_chat_session_access( $session ), 'Expired restrictions no longer apply.' );
$GLOBALS['user'] = 30;
check_sanction( is_wp_error( PSource_Chat_Sanctions::save( 30, 'mute', 5, false, '' ) ), 'Self-sanctions must be rejected.' );
check_sanction( is_wp_error( PSource_Chat_Sanctions::save( 20, 'mute', 0, false, '' ) ), 'A mute cannot use the permanent-ban duration.' );
check_sanction( PSource_Chat_Sanctions::save( 20, 'ban', 0, false, '' ) === true && PSource_Chat_Sanctions::active( 20 )['expires_at'] === 0, 'A permanent account ban remains active without expiry.' );
$GLOBALS['allowed_user_ids'] = array( 20 );
check_sanction( PSource_Chat_Sanctions::active( 20 ) === null, 'Allowed accounts bypass active account sanctions.' );
check_sanction( is_wp_error( PSource_Chat_Sanctions::save( 20, 'ban', 0, false, '' ) ), 'Allowed accounts cannot be sanctioned.' );
$_SERVER['REMOTE_ADDR'] = '192.0.2.9';
$GLOBALS['wpdb']->ip_rows[1]['192.0.2.9'] = array( 'kind' => 'ban', 'read_denied' => 1, 'expires_at' => time() + 300 );
check_sanction( ! PSource_Chat_Sanctions::background_read_allowed(), 'An active IP read ban prevents background authorization.' );
$GLOBALS['blog'] = 2;
check_sanction( PSource_Chat_Sanctions::background_read_allowed(), 'IP bans on another site do not prevent background authorization.' );
$GLOBALS['blog'] = 1;
$GLOBALS['user'] = 20;
check_sanction( PSource_Chat_Sanctions::current_user_cannot_write(), 'Account exemptions must not bypass IP restrictions.' );
$GLOBALS['user'] = 30;
$_SERVER['REMOTE_ADDR'] = '192.0.2.30';
$GLOBALS['allowed_user_ids'] = array();
check_sanction( PSource_Chat_Sanctions::active( 20 )['expires_at'] === 0, 'Removing an exemption restores an existing ban.' );
check_sanction( PSource_Chat_Sanctions::save_ip( '192.0.2.9', 'ban', 0, false, '' ) === true, 'A permanent guest IP ban can be stored.' );
check_sanction( PSource_Chat_Sanctions::background_read_allowed(), 'An IP write-only ban does not prevent background read authorization.' );
$_SERVER['REMOTE_ADDR'] = '192.0.2.9';
check_sanction( PSource_Chat_Sanctions::active_ip()['expires_at'] === 0, 'A permanent IP ban remains active without expiry.' );
$_SERVER['REMOTE_ADDR'] = '192.0.2.30';
check_sanction( PSource_Chat_Sanctions::save( 20, 'mute', 5, true, '' ) === true, 'A mute can be stored.' );
$GLOBALS['user'] = 20;
check_sanction( PSource_Chat_Sanctions::current_user_cannot_write() && psource_chat_session_access( $session ), 'A mute blocks writes but not reads.' );
$chat->_chat_plugin_settings['options_version'] = 'test';
$_POST = array( 'psource_chat_settings_save_wpnonce' => 'valid', 'chat' => array( 'section' => 'global', 'allowed_user_ids' => "20\n30\n20\n" ) );
$chat->process_panel_actions();
check_sanction( $chat->_chat_options['global']['allowed_user_ids'] === array( 20, 30 ), 'Account exceptions are validated, deduplicated and saved as IDs.' );
$_POST['chat']['allowed_user_ids'] = "20\n999";
$chat->process_panel_actions();
check_sanction( $chat->_admin_notice_messages_key === 'invalid-allowed-users' && $chat->_chat_options['global']['allowed_user_ids'] === array( 20, 30 ), 'An invalid account rejects the entire settings update.' );
$GLOBALS['wpdb']->fail = true;
check_sanction( is_wp_error( PSource_Chat_Sanctions::background_read_allowed() ), 'Failed background IP checks must report an error.' );
check_sanction( PSource_Chat_Sanctions::current_user_cannot_write() && ! psource_chat_session_access( $session ), 'Database errors must fail closed.' );
$GLOBALS['wpdb']->fail = false;
$GLOBALS['wpdb']->last_error = '';
$GLOBALS['user'] = 30;
$_POST = $public_request;
$_POST['nonce'] = 'invalid';
request_sanction( $chat, 'HTTP 200' );
$_POST['nonce'] = 'valid';
$GLOBALS['moderator'] = false;
request_sanction( $chat, 'HTTP 403' );
$GLOBALS['moderator'] = true;
$_POST['message_id'] = '8';
request_sanction( $chat, 'HTTP 400' );
$_POST['message_id'] = '7';
$_POST['chat_id'] = 'other';
request_sanction( $chat, 'HTTP 403' );

$GLOBALS['admin'] = true;
$expiry = time() + 321;
$GLOBALS['wpdb']->rows[1][20] = array( 'kind' => 'ban', 'read_denied' => 1, 'expires_at' => $expiry );
$_POST = array( '_wpnonce' => 'valid', 'target' => 'user', 'user_id' => '20', 'kind' => 'mute', 'duration_mode' => 'keep', 'reason' => 'changed' );
request_sanction_edit( 'redirect' );
check_sanction( $GLOBALS['wpdb']->rows[1][20]['expires_at'] === $expiry && $GLOBALS['wpdb']->rows[1][20]['read_denied'] === 0, 'Editing preserves the precise expiry and a mute cannot deny reads.' );
$_POST['duration_mode'] = 'custom';
$_POST['minutes'] = '15';
$before = time();
request_sanction_edit( 'redirect' );
check_sanction( $GLOBALS['wpdb']->rows[1][20]['expires_at'] >= $before + 900 && $GLOBALS['wpdb']->rows[1][20]['expires_at'] <= time() + 900, 'A new duration starts at the time of editing.' );
$_POST['kind'] = 'ban';
$_POST['duration_mode'] = 'permanent';
request_sanction_edit( 'redirect' );
check_sanction( $GLOBALS['wpdb']->rows[1][20]['expires_at'] === 0, 'An edited ban can be made permanent.' );
$_POST['kind'] = 'mute';
request_sanction_edit( 'HTTP 400' );
$_POST['duration_mode'] = 'keep';
request_sanction_edit( 'HTTP 400' );
check_sanction( $GLOBALS['wpdb']->rows[1][20]['expires_at'] === 0 && $GLOBALS['wpdb']->rows[1][20]['kind'] === 'ban', 'A permanent ban cannot become a permanent mute.' );
$_POST['duration_mode'] = 'custom';
$_POST['minutes'] = '0';
request_sanction_edit( 'HTTP 400' );
$_POST['minutes'] = '10';
$GLOBALS['allowed_user_ids'] = array( 20 );
request_sanction_edit( 'HTTP 400' );
$GLOBALS['allowed_user_ids'] = array();
$GLOBALS['blog'] = 2;
request_sanction_edit( 'HTTP 404' );
$GLOBALS['blog'] = 1;
$_POST['user_id'] = '999';
request_sanction_edit( 'HTTP 404' );
$_POST['user_id'] = '20';
$GLOBALS['admin'] = false;
request_sanction_edit( 'HTTP 403' );
$GLOBALS['admin'] = true;
$_POST['_wpnonce'] = 'invalid';
request_sanction_edit( 'nonce' );
$_POST = array( '_wpnonce' => 'valid', 'target' => 'ip', 'ip_address' => '192.0.2.9', 'kind' => 'ban', 'duration_mode' => 'keep', 'read_denied' => '1' );
$expired = time() - 42;
$GLOBALS['wpdb']->ip_rows[1]['192.0.2.9']['expires_at'] = $expired;
request_sanction_edit( 'redirect' );
check_sanction( $GLOBALS['wpdb']->ip_rows[1]['192.0.2.9']['expires_at'] === $expired, 'Editing an expired IP entry does not reactivate it.' );
$GLOBALS['allowed_ip_addresses'] = array( '192.0.2.9' );
request_sanction_edit( 'HTTP 400' );
$GLOBALS['allowed_ip_addresses'] = array();
$_SERVER['REMOTE_ADDR'] = '192.0.2.9';
request_sanction_edit( 'HTTP 400' );
$_SERVER['REMOTE_ADDR'] = '192.0.2.30';
$_POST['ip_address'] = '192.0.2.8';
request_sanction_edit( 'HTTP 404' );

$GLOBALS['wpdb']->render_rows = array(
	(object) array( 'user_id' => 20, 'ip_address' => '', 'kind' => 'ban', 'read_denied' => 1, 'expires_at' => 0, 'reason' => "Erste Zeile\nZweite Zeile" ),
	(object) array( 'user_id' => 0, 'ip_address' => '192.0.2.9', 'kind' => 'mute', 'read_denied' => 0, 'expires_at' => time() + 300, 'reason' => '' ),
	(object) array( 'user_id' => 99, 'ip_address' => '', 'kind' => 'ban', 'read_denied' => 0, 'expires_at' => time() - 300, 'reason' => '' ),
);
ob_start();
PSource_Chat_Sanctions::admin_page();
$html = ob_get_clean();
foreach ( array( 'active' => 2, 'mute' => 1, 'ban' => 1, 'expired' => 1 ) as $filter => $count ) {
	check_sanction( preg_match( '/data-sanction-filter="' . $filter . '"[^>]*>.*?<strong>' . $count . '<\/strong>/s', $html ) === 1, 'Statistics must count ' . $filter . ' entries correctly.' );
}
check_sanction( substr_count( $html, 'data-sanction-edit ' ) === 2, 'Deleted accounts cannot be edited.' );
check_sanction( substr_count( $html, 'data-sanction-remove ' ) === 3, 'All entries, including deleted accounts, can be removed.' );
check_sanction( strpos( $html, 'data-reason="Erste Zeile&#10;Zweite Zeile"' ) !== false, 'Multiline reasons must retain their line breaks in the editor.' );

echo "Sanction checks passed.\n";
