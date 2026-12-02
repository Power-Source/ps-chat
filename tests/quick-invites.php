<?php
/**
 * Run with: php tests/quick-invites.php
 */
define( 'ABSPATH', __DIR__ . '/' );
function __( $text, $domain = '' ) { return $text; }
function esc_attr__( $text, $domain = '' ) { return esc_attr( $text ); }
function esc_attr( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $url ) { return $url; }
function plugins_url( $path, $plugin ) { return '/plugin' . $path; }
function is_email( $value ) { return false; }
function apply_filters( $name, $value ) { return $value; }
function convert_smilies( $value ) { return $value; }

class PSource_Chat_Avatar {
	public static function get_safe_avatar_url( $avatar, $size ) { return ''; }
	public static function escape_avatar_url( $url ) { return $url; }
}

require dirname( __DIR__ ) . '/includes/class-psource-chat.php';
class Quick_Invite_Test extends PSOURCE_Chat {
	public function __construct() {}
}

$chat = new Quick_Invite_Test();
$chat->_chat_options['global']['blocked_ip_addresses_active'] = 'disabled';
$session = array(
	'session_type' => 'site',
	'row_avatar_width' => '30px',
	'row_name_avatar' => 'name',
	'row_date' => 'disabled',
	'row_time' => 'disabled',
	'box_moderator_footer' => 'enabled',
);
$row = (object) array(
	'id' => 1,
	'message' => 'Hallo',
	'moderator' => 'no',
	'avatar' => '',
	'name' => 'Mitglied',
	'auth_hash' => 'test-hash',
	'ip_address' => '',
	'timestamp' => '2026-01-01 12:00:00',
);
if ( strpos( $chat->chat_session_build_row( clone $row, $session ), 'psource-chat-user-invite' ) === false ) {
	throw new RuntimeException( 'Normal chats must offer the quick private chat action.' );
}
$session['session_type'] = 'private';
if ( strpos( $chat->chat_session_build_row( clone $row, $session ), 'psource-chat-user-invite' ) !== false ) {
	throw new RuntimeException( 'Private chats must not show the quick private chat action.' );
}
echo "Quick invite checks passed.\n";
