<?php
/** Run with: php tests/support-reports.php */
define( 'ABSPATH', __DIR__ . '/' );
define( 'HOUR_IN_SECONDS', 3600 );
class WP_Error {
	public $code;
	public $message;
	public function __construct( $code, $message = '' ) { $this->code = $code; $this->message = $message; }
	public function get_error_message() { return $this->message; }
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return $text; }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $url ) { return $url; }
function esc_url_raw( $url ) { return $url; }
function wp_slash( $value ) { return $value; }
function wp_strip_all_tags( $text ) { return strip_tags( $text ); }
function is_user_logged_in() { return true; }
function get_current_user_id() { return 100; }
function get_current_blog_id() { return $GLOBALS['blog']; }
function get_site_option( $key ) { return '1'; }
function is_multisite() { return false; }
function is_super_admin() { return false; }
function current_user_can( $cap, ...$args ) { return $GLOBALS['can_read']; }
function wp_get_current_user() { return (object) array( 'roles' => array( 'subscriber' ) ); }
function psource_chat_session_access( $session ) { return $GLOBALS['access']; }
function groups_is_user_member( $user, $group ) { return $GLOBALS['group_member']; }
function url_to_postid( $url ) { return $url === 'https://example.test/post' ? 42 : 0; }
function post_password_required( $post_id ) { return $GLOBALS['password_required']; }
function psource_support_get_ticket_categories( $args ) { return array( (object) array( 'blog_id' => 0, 'cat_id' => 4, 'cat_name' => 'Reports' ) ); }
function psource_support_get_ticket_category( $id ) { return $id === 4 ? (object) array( 'blog_id' => 0 ) : false; }
function psource_support_get_default_ticket_category() { return (object) array( 'cat_id' => 4 ); }
function psource_support_insert_ticket( $args ) {
	$GLOBALS['ticket_args'] = $args;
	$GLOBALS['ticket_count']++;
	return 77;
}
function psource_support_insert_ticket_reply( $ticket, $args ) { $GLOBALS['reply_args'] = $args; return $GLOBALS['reply_ok'] ? 9 : false; }
function psource_support_update_ticket_meta( $ticket, $key, $value ) { $GLOBALS['report_meta'] = $value; return true; }
function psource_support_get_ticket_meta( $ticket, $key, $single ) { return $GLOBALS['report_meta']; }
function psource_support_delete_ticket_meta( $ticket, $key ) { $GLOBALS['report_meta'] = null; return true; }
function psource_support_get_ticket( $ticket ) { return (object) array( 'blog_id' => $GLOBALS['ticket_blog'], 'site_id' => 1 ); }
function psource_support_current_user_can( $cap, $ticket ) { return $GLOBALS['support_staff']; }
function psource_support_get_user_ticket_url( $ticket, $user ) { return 'https://example.test/ticket/77'; }
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function add_query_arg( $args, $value = null, $url = null ) {
	if ( is_array( $args ) ) return $value . '?' . http_build_query( $args );
	return $url . '?' . rawurlencode( $args ) . '=' . rawurlencode( $value );
}
function add_option( $key, $value, $deprecated = '', $autoload = 'yes' ) {
	if ( isset( $GLOBALS['options'][$key] ) ) return false;
	$GLOBALS['options'][$key] = $value;
	return true;
}
function get_option( $key, $default = false ) { return isset( $GLOBALS['options'][$key] ) ? $GLOBALS['options'][$key] : $default; }
function update_option( $key, $value, $autoload = null ) { $GLOBALS['options'][$key] = $value; return true; }
function delete_option( $key ) { unset( $GLOBALS['options'][$key] ); }
function absint( $value ) { return abs( (int) $value ); }
function sanitize_key( $value ) { return $value; }
function sanitize_textarea_field( $value ) { return $value; }
function wp_unslash( $value ) { return $value; }
function check_admin_referer( $action ) { if ( empty( $_POST['nonce'] ) || $_POST['nonce'] !== 'valid' ) throw new RuntimeException( 'nonce' ); }
function wp_die( $message, $title = '', $args = array() ) { throw new RuntimeException( 'denied' ); }
function wp_safe_redirect( $url ) { throw new RuntimeException( 'redirect' ); }
function add_submenu_page( $parent, $title, $menu_title, $capability, $slug, $callback ) { $GLOBALS['report_menu'] = array( $parent, $capability, $slug, $callback ); }

class PSource_Chat_Support {
	const VERSION = '1';
	public static function rate_limit( $key, $maximum, $seconds ) { return $GLOBALS['rate_ok'] ? true : new WP_Error( 'rate', 'rate limit' ); }
}
class PSource_Chat_Sanctions {
	public static function hidden_targets() { return $GLOBALS['hidden_targets']; }
	public static function message_hidden( $row, $targets ) { return in_array( $row->id, $targets['ids'], true ); }
	public static function is_site_moderator() { return $GLOBALS['site_moderator']; }
	public static function save( $user_id, $kind, $minutes, $read, $reason ) {
		$GLOBALS['sanction'] = array( $user_id, $kind, $minutes, $read, $reason );
		return true;
	}
	public static function save_ip( $ip, $kind, $minutes, $read, $reason ) { return true; }
}
class PSource_Chat_System {
	public static function notify() {
		$GLOBALS['system_notifications']++;
		return $GLOBALS['system_ok'] ? true : new WP_Error( 'system_failure', 'System notification failed' );
	}
}
class PSOURCE_Chat {
	public $chat_auth;
	public $options;
	public function __construct() {
		$this->chat_auth = array( 'type' => 'wordpress', 'auth_hash' => md5( '100' ) );
		$this->options = array( 'reports_enabled' => 'enabled', 'reports_category' => '0:4', 'reports_reasons' => array( 'Spam', 'Belästigung' ) );
	}
	public static function tablename( $name ) { return 'wp_chat_' . $name; }
	public function get_option( $key, $section ) { return $this->options[$key]; }
	public function chat_private_invite_get_participant( $id, $user ) { return $GLOBALS['participant']; }
	public function chat_session_update_message_rows_deleted( $session ) { $GLOBALS['deleted_refreshed'] = $session; return true; }
}
class Report_Test_DB {
	public $users = 'wp_users';
	public $last_error = '';
	public $args;
	public $queries = array();
	public $fail_context = false;
	public function prepare( $query, ...$args ) { $this->args = $args; return $query; }
	public function get_var( $query ) {
		if ( strpos( $query, 'SELECT auth_hash' ) === 0 ) return $GLOBALS['participant'] ? md5( '100' ) : null;
		if ( strpos( $query, 'SELECT ID' ) === 0 ) return 200;
		throw new RuntimeException( 'Unexpected query: ' . $query );
	}
	public function get_row( $query ) {
		if ( $this->fail_context ) { $this->last_error = 'test failure'; return null; }
		if ( $this->args !== array( 7, 1, 'room', 'site' ) ) return null;
		return (object) array( 'id' => 7, 'timestamp' => '2025-01-01 10:00:00', 'name' => 'Author', 'message' => '<b>Reported</b>', 'auth_hash' => md5( '200' ), 'user_type' => 'wordpress' );
	}
	public function get_results( $query ) {
		$this->queries[] = $query;
		$rows = array();
		for ( $i = 0; $i < 20; $i++ ) $rows[] = (object) array( 'id' => strpos( $query, 'DESC' ) !== false ? 100 - $i : 200 + $i, 'timestamp' => '2025-01-01', 'name' => 'User', 'message' => 'context' );
		return $rows;
	}
	public function update( $table, $data, $where, $format = null ) { $GLOBALS['hidden'] = array( $table, $data, $where, $format ); return 1; }
}
require dirname( __DIR__ ) . '/includes/class-psource-chat-reports.php';
function check_report( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }
PSource_Chat_Reports::admin_menu();
check_report( $GLOBALS['report_menu'] === array( '', 'read', 'psource-chat-report-action', array( 'PSource_Chat_Reports', 'admin_page' ) ), 'The hidden moderation page must use a string parent and preserve its access and callback.' );

$GLOBALS['blog'] = 1;
$GLOBALS['access'] = true;
$GLOBALS['can_read'] = true;
$GLOBALS['password_required'] = false;
$GLOBALS['participant'] = true;
$GLOBALS['group_member'] = true;
$GLOBALS['rate_ok'] = true;
$GLOBALS['reply_ok'] = true;
$GLOBALS['system_ok'] = true;
$GLOBALS['system_notifications'] = 0;
$GLOBALS['ticket_count'] = 0;
$GLOBALS['ticket_blog'] = 1;
$GLOBALS['support_staff'] = true;
$GLOBALS['site_moderator'] = false;
$GLOBALS['options'] = array();
$GLOBALS['hidden_targets'] = array( 'ids' => array() );
$GLOBALS['wpdb'] = new Report_Test_DB();
$GLOBALS['psource_chat'] = new PSOURCE_Chat();
$session = array( 'id' => 'room', 'blog_id' => 1, 'session_type' => 'site', 'login_options' => array( 'subscriber' ) );
check_report( PSource_Chat_Reports::can_report( $session ), 'An active authorized participant may report.' );
$GLOBALS['participant'] = false;
check_report( ! PSource_Chat_Reports::can_report( $session ), 'A nonparticipant may not report.' );
$GLOBALS['participant'] = true;
$GLOBALS['access'] = false;
check_report( ! PSource_Chat_Reports::can_report( $session ), 'Session access is required.' );
$GLOBALS['access'] = true;
$other_site = $session;
$other_site['blog_id'] = 2;
check_report( ! PSource_Chat_Reports::can_report( $other_site ), 'Ordinary sessions must belong to this website.' );
$group = array( 'id' => 'bp-group-5', 'blog_id' => 1, 'session_type' => 'bp-group' );
$GLOBALS['group_member'] = false;
check_report( ! PSource_Chat_Reports::can_report( $group ), 'Group membership is required.' );
$private = array( 'id' => 'private-room', 'blog_id' => 0, 'session_type' => 'private' );
$GLOBALS['participant'] = false;
check_report( ! PSource_Chat_Reports::can_report( $private ), 'Private reports require an accepted invitation.' );
$GLOBALS['participant'] = true;
$page = array( 'id' => 'post-42', 'blog_id' => 1, 'session_type' => 'page', 'login_options' => array( 'subscriber' ), 'session_url' => 'https://example.test/post' );
$GLOBALS['can_read'] = false;
check_report( ! PSource_Chat_Reports::can_report( $page ), 'Post access is required for a page chat.' );
$GLOBALS['can_read'] = true;
$GLOBALS['password_required'] = true;
check_report( ! PSource_Chat_Reports::can_report( $page ), 'A password-protected post requires the correct password.' );
$GLOBALS['password_required'] = false;
$context_method = new ReflectionMethod( 'PSource_Chat_Reports', 'context' );
$context_method->setAccessible( true );
$GLOBALS['hidden_targets']['ids'] = array( 7 );
check_report( is_wp_error( $context_method->invoke( null, $session, 7 ) ), 'A hidden message must not be reportable.' );
$GLOBALS['hidden_targets']['ids'] = array( 100, 200 );
$filtered = $context_method->invoke( null, $session, 7 );
check_report( count( $filtered['rows'] ) === 39, 'Hidden messages must not appear in newly saved report context.' );
$GLOBALS['hidden_targets'] = new WP_Error( 'sanctions_unavailable' );
check_report( is_wp_error( $context_method->invoke( null, $session, 7 ) ), 'Context must fail closed when visibility is unavailable.' );
$GLOBALS['hidden_targets'] = array( 'ids' => array() );
$GLOBALS['wpdb']->queries = array();
$GLOBALS['psource_chat']->options['reports_category'] = '0:999';
check_report( is_wp_error( PSource_Chat_Reports::submit( $session, 7, 0 ) ) && $GLOBALS['ticket_count'] === 0, 'An invalid category must not fall back to another category.' );
$GLOBALS['psource_chat']->options['reports_category'] = '0:4';
check_report( is_wp_error( PSource_Chat_Reports::submit( $session, 7, 2 ) ), 'Invalid report reasons are rejected.' );
$result = PSource_Chat_Reports::submit( $session, 7, 0 );
check_report( ! is_wp_error( $result ) && $result['ticket_id'] === 77, 'A valid report creates a ticket.' );
check_report( $GLOBALS['system_notifications'] === 1, 'A successful report sends a system notification.' );
check_report( $GLOBALS['ticket_args']['user_id'] === 100 && strpos( $GLOBALS['ticket_args']['message'], 'Reported' ) === false, 'The ticket belongs to the reporter and its public message excludes private chat content.' );
check_report( $GLOBALS['reply_args']['is_internal'] === 1 && strpos( $GLOBALS['reply_args']['message'], 'Reported' ) === false, 'The note contains no confidential chat content.' );
check_report( count( $GLOBALS['report_meta']['rows'] ) === 41 && strpos( implode( "\n", $GLOBALS['report_meta']['rows'] ), 'Reported' ) !== false, 'The complete bounded context is stored in protected report metadata.' );
check_report( strpos( $GLOBALS['reply_args']['message'], 'psource-chat-report-action' ) !== false, 'The internal note links to moderation.' );
check_report( $GLOBALS['report_meta']['author_id'] === 200 && $GLOBALS['report_meta']['reporter_id'] === 100, 'The protected context links both accounts.' );
$authorized = new ReflectionMethod( 'PSource_Chat_Reports', 'authorized_report' );
$authorized->setAccessible( true );
check_report( $authorized->invoke( null, 77 ) !== false && $authorized->invoke( null, 77, true ) === false, 'Support staff may view the context but need site moderation rights to act.' );
$GLOBALS['site_moderator'] = true;
check_report( $authorized->invoke( null, 77, true ) !== false, 'A site moderator with support permission may act.' );
$GLOBALS['support_staff'] = false;
check_report( $authorized->invoke( null, 77 ) === false && $authorized->invoke( null, 77, true ) === false, 'Site moderation alone does not grant access to support context.' );
$GLOBALS['support_staff'] = true;
$GLOBALS['ticket_blog'] = 2;
check_report( $authorized->invoke( null, 77 ) === false, 'Support report access is isolated by website.' );
$GLOBALS['ticket_blog'] = 1;
$_POST = array( 'ticket_id' => '77', 'nonce' => 'valid', 'moderation_action' => 'hide' );
try {
	PSource_Chat_Reports::moderate();
	throw new RuntimeException( 'no response' );
} catch ( RuntimeException $error ) {
	check_report( $error->getMessage() === 'redirect', 'An authorized hide should complete.' );
}
check_report( $GLOBALS['hidden'][2]['id'] === 7 && $GLOBALS['hidden'][2]['blog_id'] === 1 && $GLOBALS['hidden'][2]['chat_id'] === 'room', 'Hide must target only the reported message and session.' );
check_report( $GLOBALS['hidden'][3] === array( '%s' ), 'Hide must save the deleted enum as a string, not a WordPress numeric field.' );
check_report( $GLOBALS['deleted_refreshed']['message_id'] === 7, 'Hide must update the deleted-message state.' );
$_POST['moderation_action'] = 'ban';
$_POST['minutes'] = '60';
$_POST['read_denied'] = '1';
$_POST['reason'] = 'test';
try {
	PSource_Chat_Reports::moderate();
	throw new RuntimeException( 'no response' );
} catch ( RuntimeException $error ) {
	check_report( $error->getMessage() === 'redirect', 'An authorized ban should complete.' );
}
check_report( $GLOBALS['sanction'] === array( 200, 'ban', 60, true, 'test' ), 'A ticket action must resolve the author from the reported message.' );
$_POST['nonce'] = 'bad';
try {
	PSource_Chat_Reports::moderate();
	throw new RuntimeException( 'no response' );
} catch ( RuntimeException $error ) {
	check_report( $error->getMessage() === 'nonce', 'A moderation action requires a nonce.' );
}
$_POST['nonce'] = 'valid';
$GLOBALS['site_moderator'] = false;
try {
	PSource_Chat_Reports::moderate();
	throw new RuntimeException( 'no response' );
} catch ( RuntimeException $error ) {
	check_report( $error->getMessage() === 'denied', 'Support access without site moderation cannot apply sanctions.' );
}
$GLOBALS['site_moderator'] = true;
check_report( count( $GLOBALS['wpdb']->queries ) === 2 && strpos( $GLOBALS['wpdb']->queries[0], 'LIMIT 20' ) !== false && strpos( $GLOBALS['wpdb']->queries[1], 'LIMIT 20' ) !== false, 'Context queries are bounded to 20 messages on each side.' );
check_report( is_wp_error( PSource_Chat_Reports::submit( $session, 7, 0 ) ) && $GLOBALS['ticket_count'] === 1, 'Duplicate reports do not create another ticket.' );
$GLOBALS['options'] = array();
$GLOBALS['reply_ok'] = false;
check_report( is_wp_error( PSource_Chat_Reports::submit( $session, 7, 0 ) ) && $GLOBALS['ticket_count'] === 2, 'An internal note failure is reported.' );
check_report( is_wp_error( PSource_Chat_Reports::submit( $session, 7, 0 ) ) && $GLOBALS['ticket_count'] === 2, 'A partial failure must not create duplicate tickets.' );
PSource_Chat_Reports::delete_report_data( 77, (object) array( 'blog_id' => 1 ) );
check_report( $GLOBALS['report_meta'] === null && $GLOBALS['options'] === array(), 'Deleting a ticket removes its private context and deduplication marker.' );
$GLOBALS['reply_ok'] = true;
$GLOBALS['system_ok'] = false;
check_report( is_wp_error( PSource_Chat_Reports::submit( $session, 7, 0 ) ) && $GLOBALS['ticket_count'] === 3, 'A system notification failure must be reported after ticket creation.' );
check_report( is_wp_error( PSource_Chat_Reports::submit( $session, 7, 0 ) ) && $GLOBALS['ticket_count'] === 3, 'A failed notification must not create duplicate tickets.' );
echo "Support report checks passed.\n";
