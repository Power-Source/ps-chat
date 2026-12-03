<?php
/** Run with: php tests/web-push-access.php */
define( 'ABSPATH', __DIR__ . '/' );
class WP_Error {}
class WP_User {
	public $roles;
	public function __construct( $id, $name = '', $blog = 0 ) { $this->roles = $GLOBALS['users'][ $id ]->roles; }
}
class PSource_Chat_Sanctions {
	public static function active( $id ) { return $GLOBALS['restriction']; }
	public static function background_read_allowed() { return $GLOBALS['background_ip']; }
}
class PSource_Chat_System {
	public static function is_system_session( $id ) { return strpos( $id, 'private-ps-system-' ) === 0; }
	public static function session_id() { return 'private-ps-system-1'; }
	public static function recipients() { return $GLOBALS['system_recipients']; }
	public static function eligible( $id ) { return $GLOBALS['system_eligible']; }
}
class PSOURCE_Chat {
	public $chat_auth = array( 'auth_hash' => 'recipient' );
	public static function tablename( $name ) { return 'wp_chat_' . $name; }
	public function chat_session_get_blocked_users( $session ) { return $GLOBALS['blocked']; }
	public function chat_session_user_allowed( $id ) { return false; }
}
class Push_Access_DB {
	public $last_error = '';
	public function prepare( $query, ...$args ) { return $query; }
	public function get_row( $query ) { return $GLOBALS['invite']; }
}
function __( $message, $domain = '' ) { return $message; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function get_userdata( $id ) { return isset( $GLOBALS['users'][ $id ] ) ? $GLOBALS['users'][ $id ] : false; }
function get_current_blog_id() { return 1; }
function is_multisite() { return true; }
function is_super_admin( $id ) { return false; }
function is_user_member_of_blog( $id, $blog ) { return $GLOBALS['member']; }
function groups_is_user_member( $id, $group ) { return $GLOBALS['group_member']; }
function maybe_unserialize( $value ) { return unserialize( $value ); }
function url_to_postid( $url ) { return 42; }
function get_post( $id ) { return (object) array( 'post_password' => $GLOBALS['password'] ); }
function user_can( $id, $cap, $post ) { return $GLOBALS['read_post']; }
function get_current_user_id() { return $GLOBALS['current_user']; }
function psource_chat_session_access( $session ) {
	check_push_access( $GLOBALS['current_user'] === 7 && $GLOBALS['psource_chat']->chat_auth['auth_hash'] === 'recipient', 'Filters must use the actual recipient request.' );
	check_push_access( $_SERVER['REMOTE_ADDR'] === '192.0.2.7', 'Filters must see the recipient request address.' );
	return $GLOBALS['filter_allowed'];
}
require dirname( __DIR__ ) . '/includes/class-psource-chat-push-access.php';

function check_push_access( $condition, $message ) {
	if ( ! $condition ) throw new RuntimeException( $message );
}
$GLOBALS['users'] = array( 7 => (object) array( 'roles' => array( 'subscriber' ), 'user_email' => 'member@example.test', 'display_name' => 'Member' ) );
$GLOBALS['wpdb'] = new Push_Access_DB();
$GLOBALS['psource_chat'] = new PSOURCE_Chat();
$GLOBALS['restriction'] = null;
$GLOBALS['background_ip'] = true;
$GLOBALS['wp_filter'] = array();
$GLOBALS['blocked'] = array();
$GLOBALS['member'] = true;
$GLOBALS['group_member'] = true;
$GLOBALS['password'] = '';
$GLOBALS['read_post'] = true;
$GLOBALS['system_recipients'] = array( 7 );
$GLOBALS['system_eligible'] = true;
$GLOBALS['invite'] = (object) array( 'message' => serialize( array( 'invite-status' => 'accepted' ) ), 'archived' => 'no', 'deleted' => 'no' );
$GLOBALS['current_user'] = 7;
$GLOBALS['filter_allowed'] = true;
$_SERVER['REMOTE_ADDR'] = '192.0.2.7';

$site = array( 'id' => 'bottom_corner', 'session_type' => 'site', 'blog_id' => 1, 'login_options' => array( 'subscriber' ) );
check_push_access( PSource_Chat_Push_Access::allowed( 7, $site ), 'A member with an allowed role may receive a site-chat signal.' );
$GLOBALS['current_user'] = 3;
$_SERVER['REMOTE_ADDR'] = '192.0.2.3';
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $site ), 'Another user request must not be used to authorize the recipient.' );
check_push_access( $GLOBALS['current_user'] === 3 && $GLOBALS['psource_chat']->chat_auth['auth_hash'] === 'recipient', 'Access checks must not impersonate the recipient.' );
$GLOBALS['current_user'] = 0;
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $site ), 'A background request must not be mistaken for the recipient.' );
check_push_access( PSource_Chat_Push_Access::background_allowed( 7, $site ), 'Background checks should use recipient data without impersonation.' );
$GLOBALS['background_ip'] = false;
check_push_access( ! PSource_Chat_Push_Access::background_allowed( 7, $site ), 'Unknown recipient IP with an IP read ban must suppress signals.' );
$GLOBALS['background_ip'] = new WP_Error();
check_push_access( is_wp_error( PSource_Chat_Push_Access::background_allowed( 7, $site ) ), 'Failed background IP checks must surface errors.' );
$GLOBALS['background_ip'] = true;
$GLOBALS['wp_filter']['psource_chat_session_access'] = (object) array( 'callbacks' => array( 10 => array( array( 'function' => function () {} ) ) ) );
check_push_access( ! PSource_Chat_Push_Access::background_allowed( 7, $site ), 'Unknown access filters must suppress background signals.' );
$GLOBALS['wp_filter']['psource_chat_session_access'] = (object) array( 'callbacks' => array( 10 => array( array( 'function' => array( 'PSource_Chat_Sanctions', 'filter_session_access' ) ) ) ) );
check_push_access( PSource_Chat_Push_Access::background_allowed( 7, $site ), 'The built-in filter is covered by explicit background checks.' );
unset( $GLOBALS['wp_filter']['psource_chat_session_access'] );
$GLOBALS['current_user'] = 7;
$_SERVER['REMOTE_ADDR'] = '192.0.2.7';
$GLOBALS['filter_allowed'] = false;
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $site ), 'Existing access filters must be respected.' );
$GLOBALS['filter_allowed'] = true;
$wrong_site = $site;
$wrong_site['blog_id'] = 2;
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $wrong_site ), 'Chats from another site must be denied.' );
$GLOBALS['users'][7]->roles = array( 'editor' );
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $site ), 'Removing a role must revoke access.' );
$GLOBALS['users'][7]->roles = array( 'subscriber' );
$GLOBALS['member'] = false;
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $site ), 'A nonmember must not receive a site-only chat.' );
$network_login = $site;
$network_login['login_options'] = array( 'network' );
check_push_access( PSource_Chat_Push_Access::allowed( 7, $network_login ), 'Network login can permit a user who is not a site member.' );
$GLOBALS['member'] = true;
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $network_login ), 'Site members must still match an allowed role even if network login is enabled.' );
$GLOBALS['restriction'] = array( 'kind' => 'ban', 'read_denied' => 1 );
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $site ), 'A reading ban must revoke access.' );
$GLOBALS['restriction'] = new WP_Error();
check_push_access( is_wp_error( PSource_Chat_Push_Access::allowed( 7, $site ) ), 'A failed sanction lookup must be surfaced.' );
$GLOBALS['restriction'] = null;
$GLOBALS['blocked'] = array( 'MEMBER@example.test' );
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $site ), 'Legacy email blocks must apply case-insensitively.' );
$GLOBALS['blocked'] = array();

$private = array( 'id' => 'private-123', 'session_type' => 'private', 'blog_id' => 0 );
check_push_access( PSource_Chat_Push_Access::allowed( 7, $private ), 'Accepted private participants may receive message signals.' );
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $private, 'invitation' ), 'Accepted invitations are not pending invitations.' );
$GLOBALS['invite']->message = serialize( array( 'invite-status' => 'pending' ) );
check_push_access( PSource_Chat_Push_Access::allowed( 7, $private, 'invitation' ), 'Pending invitees may receive invitation signals.' );
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $private ), 'Pending invitees must not receive message signals.' );
$GLOBALS['invite']->archived = 'yes';
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $private, 'invitation' ), 'Archived invitations must revoke access.' );
$GLOBALS['invite']->archived = 'no';
$GLOBALS['blocked'] = array( 'member@example.test' );
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $private, 'invitation' ), 'Private invitations must respect legacy blocks.' );
$GLOBALS['blocked'] = array();
$GLOBALS['wpdb']->last_error = 'simulated failure';
check_push_access( is_wp_error( PSource_Chat_Push_Access::allowed( 7, $private ) ), 'Invitation database errors must be surfaced.' );
$GLOBALS['wpdb']->last_error = '';

$group = array( 'id' => 'bp-group-5', 'session_type' => 'bp-group', 'blog_id' => 1 );
check_push_access( PSource_Chat_Push_Access::allowed( 7, $group ), 'A group member may receive a group-chat signal.' );
$GLOBALS['group_member'] = false;
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $group ), 'A removed group member must lose access.' );
$page = array_merge( $site, array( 'session_type' => 'page', 'session_url' => 'https://example.test/page/' ) );
$GLOBALS['password'] = 'secret';
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $page ), 'Password-protected pages must not expose activity.' );
$GLOBALS['password'] = '';
$GLOBALS['read_post'] = false;
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $page ), 'Unreadable pages must not expose activity.' );
$page['access_provider'] = 'custom';
check_push_access( ! PSource_Chat_Push_Access::allowed( 7, $page ), 'Unknown access providers must fail closed.' );

echo "Web Push access checks passed.\n";
