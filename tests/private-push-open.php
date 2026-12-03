<?php
/** Run with: php tests/private-push-open.php */
define( 'ABSPATH', __DIR__ . '/' );
define( 'ARRAY_A', 'ARRAY_A' );
function is_user_logged_in() { return true; }
function get_current_user_id() { return 7; }
function __( $text, $domain = '' ) { return $text; }
function esc_attr( $value ) { return $value; }
function maybe_unserialize( $value ) { return unserialize( $value ); }
class PSource_Chat_System {
	public static function is_system_session( $id ) { return false; }
}
class PSource_Chat_Push_Access {
	public static function allowed( $user, $session, $event ) { return $GLOBALS['allowed']; }
}
class Private_Open_DB {
	public $base_prefix = 'wp_';
	public function prepare( $query, ...$args ) {
		foreach ( $args as $arg ) {
			$query = preg_replace( '/%s/', "'" . $arg . "'", $query, 1 );
		}
		return $query;
	}
	public function get_results( $query, $format ) {
		$rows = $GLOBALS['invites'];
		if ( strpos( $query, "moderator='yes' OR chat_id='private-target'" ) !== false ) {
			return array_values( array_filter( $rows, function ( $row ) { return $row['moderator'] === 'yes' || $row['chat_id'] === 'private-target'; } ) );
		}
		if ( strpos( $query, "moderator='yes'" ) !== false ) {
			return array_values( array_filter( $rows, function ( $row ) { return $row['moderator'] === 'yes'; } ) );
		}
		return $rows;
	}
}
require dirname( __DIR__ ) . '/includes/class-psource-chat.php';
class Private_Open_Chat extends PSOURCE_Chat {
	public function __construct() {
		$this->chat_auth = array( 'auth_hash' => md5( '7' ), 'type' => 'wordpress' );
		$this->chat_sessions = array();
		$this->chat_user = array( '__global__' => array() );
		$this->user_meta = array( 'chat_user_status' => 'busy' );
	}
	public function process_chat_shortcode( $atts, $content = null, $shortcode_tag = '', $render_initial_box = false ) {
		$this->chat_sessions[$atts['id']] = $atts;
		return '<div></div>';
	}
	public function chat_session_box_styles( $session, $id_override = '' ) { return ''; }
	public function chat_session_user_list_view( $session ) { return $session; }
}
function private_open_check( $value, $message ) { if ( ! $value ) throw new RuntimeException( $message ); }
$GLOBALS['wpdb'] = new Private_Open_DB();
$GLOBALS['allowed'] = true;
$GLOBALS['invites'] = array(
	array( 'id' => 1, 'chat_id' => 'private-target', 'name' => 'Member', 'avatar' => 'avatar', 'ip_address' => '127.0.0.1', 'moderator' => 'no', 'message' => serialize( array( 'invite-status' => 'pending' ) ) ),
	array( 'id' => 2, 'chat_id' => 'private-other', 'name' => 'Member', 'avatar' => 'avatar', 'ip_address' => '127.0.0.1', 'moderator' => 'no', 'message' => serialize( array( 'invite-status' => 'pending' ) ) ),
);
$chat = new Private_Open_Chat();
private_open_check( $chat->chat_session_get_invites_new() === array(), 'Busy users should not automatically receive other invitations.' );
$result = $chat->chat_session_get_invites_new( 'private-target' );
private_open_check( isset( $result['private-target'] ) && ! isset( $result['private-other'] ), 'A direct link should load only the requested invitation while busy.' );
$GLOBALS['allowed'] = false;
$chat = new Private_Open_Chat();
private_open_check( $chat->chat_session_get_invites_new( 'private-target' ) === array(), 'Revoked access must prevent opening the requested chat.' );
$GLOBALS['allowed'] = true;
$GLOBALS['invites'][0]['message'] = serialize( array( 'invite-status' => 'declined' ) );
private_open_check( $chat->chat_session_get_invites_new( 'private-target' ) === array(), 'A declined invitation must not be reopened.' );
$GLOBALS['invites'][0]['message'] = serialize( array( 'invite-status' => 'pending' ) );
$chat->chat_auth['auth_hash'] = md5( '8' );
private_open_check( $chat->chat_session_get_invites_new( 'private-target' ) === array(), 'A mismatched chat identity must not bypass the availability setting.' );
echo "Private push opening checks passed.\n";
