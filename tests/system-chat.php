<?php
/** Run with: php tests/system-chat.php */
define( 'ABSPATH', __DIR__ . '/' );
class WP_Error {
	public $code;
	public function __construct( $code, $message = '' ) { $this->code = $code; }
}
class WP_User {
	public $roles;
	public $ID;
	public function __construct( $id, $name = '', $blog = 0 ) { $this->ID = $id; $this->roles = $GLOBALS['users'][$id]->roles; }
}
function __( $text, $domain = '' ) { return $text; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function get_current_blog_id() { return $GLOBALS['blog']; }
function get_current_user_id() { return $GLOBALS['user']; }
function is_multisite() { return true; }
function is_super_admin( $id ) { return false; }
function is_user_member_of_blog( $id, $blog ) { return isset( $GLOBALS['users'][$id] ) && in_array( $blog, $GLOBALS['users'][$id]->blogs, true ); }
function get_userdata( $id ) { return isset( $GLOBALS['users'][$id] ) ? $GLOBALS['users'][$id] : false; }
function user_can( $user, $cap ) { return in_array( 'administrator', $user->roles, true ); }
function get_option( $key, $default = false ) { return isset( $GLOBALS['options'][$GLOBALS['blog']][$key] ) ? $GLOBALS['options'][$GLOBALS['blog']][$key] : $default; }
function current_time( $type, $gmt ) { return '2026-01-01 10:00:00'; }
function get_avatar_url( $id ) { return 'https://example.test/avatar/' . $id; }
class PSource_Chat_Avatar {
	public static function get_avatar( $id ) { return get_avatar_url( $id ); }
}
function maybe_serialize( $value ) { return serialize( $value ); }
function maybe_unserialize( $value ) { return unserialize( $value ); }
class PSOURCE_Chat {
	public static function tablename( $name ) { return 'wp_chat_' . $name; }
}
class System_Test_DB {
	public $base_prefix = 'wp_';
	public $last_error = '';
	public $args = array();
	public $rows = array();
	public $locks = 0;
	public $fail = false;
	public $lock_fail = false;
	public function prepare( $query, ...$args ) { $this->args = $args; return $query; }
	public function get_var( $query ) {
		if ( strpos( $query, 'SELECT GET_LOCK' ) === 0 ) { if ( $this->lock_fail ) return 0; $this->locks++; return 1; }
		if ( strpos( $query, 'SELECT RELEASE_LOCK' ) === 0 ) { $this->locks--; return 1; }
		throw new RuntimeException( 'Unexpected query.' );
	}
	public function get_row( $query ) {
		foreach ( $this->rows as $row ) {
			if ( $row['blog_id'] === 0 && $row['chat_id'] === $this->args[1] && $row['session_type'] === 'invite' && $row['auth_hash'] === $this->args[3] ) {
				return (object) $row;
			}
		}
		return null;
	}
	public function insert( $table, $row, $formats = null ) {
		if ( $this->fail ) { $this->last_error = 'simulated failure'; return false; }
		if ( ! is_array( $formats ) || count( $formats ) !== count( $row ) || $formats[ array_search( 'deleted', array_keys( $row ), true ) ] !== '%s' ) throw new RuntimeException( 'Deleted state must be stored as a string.' );
		$row['id'] = count( $this->rows ) + 1;
		$this->rows[] = $row;
		return 1;
	}
	public function update( $table, $row, $where, $formats = null, $where_formats = null ) {
		if ( ! is_array( $formats ) || count( $formats ) !== count( $row ) || $formats[ array_search( 'deleted', array_keys( $row ), true ) ] !== '%s' ) throw new RuntimeException( 'Updated deleted state must be stored as a string.' );
		foreach ( $this->rows as &$existing ) {
			if ( $existing['id'] === $where['id'] ) { $existing = array_merge( $existing, $row ); return 1; }
		}
		return false;
	}
}
require dirname( __DIR__ ) . '/includes/class-psource-chat-system.php';
function check_system( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }

$GLOBALS['blog'] = 1;
$GLOBALS['user'] = 1;
$GLOBALS['users'] = array(
	1 => (object) array( 'ID' => 1, 'display_name' => 'Admin', 'roles' => array( 'administrator' ), 'blogs' => array( 1 ) ),
	2 => (object) array( 'ID' => 2, 'display_name' => 'Moderator', 'roles' => array( 'editor' ), 'blogs' => array( 1 ) ),
	3 => (object) array( 'ID' => 3, 'display_name' => 'Member', 'roles' => array( 'subscriber' ), 'blogs' => array( 1 ) ),
);
$GLOBALS['options'] = array( 1 => array(
	'psource-chat-global' => array( 'reports_system_recipients' => array( 1, 2 ) ),
	'psource-chat-site' => array( 'moderator_roles' => array( 'editor' ) ),
) );
$GLOBALS['wpdb'] = new System_Test_DB();
$session = array( 'id' => PSource_Chat_System::session_id(), 'session_type' => 'private', 'blog_id' => 0 );
check_system( PSource_Chat_System::session_access( true, $session ), 'A selected administrator may enter the system conversation.' );
check_system( ! PSource_Chat_System::session_access( false, $session ), 'An existing access denial must not be overridden.' );
$forged = $session;
$forged['session_type'] = 'page';
check_system( ! PSource_Chat_System::session_access( true, $forged ), 'The reserved system ID cannot be used with another session type.' );
$GLOBALS['user'] = 2;
check_system( PSource_Chat_System::session_access( true, $session ), 'A selected moderator may enter.' );
$GLOBALS['user'] = 3;
check_system( ! PSource_Chat_System::session_access( true, $session ), 'Unselected users may not enter.' );
$GLOBALS['user'] = 2;
$GLOBALS['users'][2]->roles = array( 'subscriber' );
check_system( ! PSource_Chat_System::session_access( true, $session ), 'Access must be revoked when moderator rights are removed.' );
$GLOBALS['users'][2]->roles = array( 'editor' );
$GLOBALS['options'][1]['psource-chat-global']['reports_system_recipients'] = array( 1 );
check_system( ! PSource_Chat_System::session_access( true, $session ), 'Removing a recipient must immediately revoke access.' );
$GLOBALS['options'][1]['psource-chat-global']['reports_system_recipients'] = array( 1, 2 );
$GLOBALS['blog'] = 2;
check_system( ! PSource_Chat_System::session_access( true, $session ), 'System conversations are isolated by website.' );
$GLOBALS['blog'] = 1;
check_system( PSource_Chat_System::session_access( true, array( 'id' => 'private-ordinary' ) ), 'Other chats must keep their existing access behavior.' );
check_system( PSource_Chat_System::notify() === true, 'A report should create the conversation and notification.' );
check_system( count( $GLOBALS['wpdb']->rows ) === 3 && $GLOBALS['wpdb']->locks === 0, 'Both recipients and one message must be created while releasing the lock.' );
$notice = $GLOBALS['wpdb']->rows[2];
check_system( $notice['name'] === 'System' && $notice['user_type'] === 'system' && strpos( $notice['message'], 'PS Support' ) !== false, 'The sender and neutral notification must be visible.' );
check_system( PSource_Chat_System::notify() === true && count( $GLOBALS['wpdb']->rows ) === 4, 'Subsequent reports reuse the same invitations and conversation.' );
$GLOBALS['wpdb']->rows[0]['archived'] = 'yes';
check_system( PSource_Chat_System::notify() === true && $GLOBALS['wpdb']->rows[0]['archived'] === 'no', 'A new notification reopens an archived conversation.' );
$GLOBALS['wpdb']->rows[1]['deleted'] = '';
check_system( PSource_Chat_System::notify() === true && $GLOBALS['wpdb']->rows[1]['deleted'] === 'no', 'A malformed invitation state is repaired.' );
$GLOBALS['wpdb']->fail = true;
check_system( is_wp_error( PSource_Chat_System::notify() ) && $GLOBALS['wpdb']->locks === 0, 'Database failures must be explicit and release the lock.' );
$GLOBALS['wpdb']->fail = false;
$GLOBALS['wpdb']->lock_fail = true;
check_system( is_wp_error( PSource_Chat_System::notify() ) && $GLOBALS['wpdb']->locks === 0, 'Concurrent notification lock failures must be explicit.' );
$GLOBALS['wpdb']->lock_fail = false;
$GLOBALS['options'][1]['psource-chat-global']['reports_system_recipients'] = array( 3 );
check_system( is_wp_error( PSource_Chat_System::notify() ), 'A configured but no longer eligible recipient must not receive notifications.' );
$GLOBALS['options'][1]['psource-chat-global']['reports_system_recipients'] = array();
check_system( PSource_Chat_System::notify() === true, 'Notifications are optional when no recipients are selected.' );
echo "System chat checks passed.\n";
