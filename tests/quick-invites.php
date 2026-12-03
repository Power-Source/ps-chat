<?php
/**
 * Run with: php tests/quick-invites.php
 */
define( 'ABSPATH', __DIR__ . '/' );
function __( $text, $domain = '' ) { return $text; }
function esc_attr__( $text, $domain = '' ) { return esc_attr( $text ); }
function esc_html__( $text, $domain = '' ) { return esc_html( $text ); }
function esc_attr( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $url ) { return $url; }
function plugins_url( $path, $plugin ) { return '/plugin' . $path; }
function is_email( $value ) { return false; }
function apply_filters( $name, $value ) { return $value; }
function convert_smilies( $value ) { return $value; }
function wp_send_json_error( $data = null, $status = null ) { throw new RuntimeException( 'forbidden:' . $status ); }

class PSource_Chat_Avatar {
	public static function get_safe_avatar_url( $avatar, $size ) { return ''; }
	public static function get_record_avatar( $row, $size ) { return ''; }
	public static function escape_avatar_url( $url ) { return $url; }
}

require dirname( __DIR__ ) . '/includes/class-psource-chat.php';
require dirname( __DIR__ ) . '/includes/class-psource-chat-system.php';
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
	'user_type' => 'wordpress',
	'ip_address' => '',
	'timestamp' => '2026-01-01 12:00:00',
);
$html = $chat->chat_session_build_row( clone $row, $session );
if ( strpos( $html, 'psource-chat-user-invite' ) === false ) {
	throw new RuntimeException( 'Normal chats must offer the quick private chat action.' );
}
if ( ! preg_match( '/<header class="psource-chat-row-header">.*<ul class="psource-chat-row-footer">.*<\/ul><\/header><section class="psource-chat-row-content">/s', $html ) ) {
	throw new RuntimeException( 'Message actions must be in the header, before the message content.' );
}
if ( strpos( $html, 'aria-label="Nachricht ausblenden"' ) === false || strpos( $html, 'psource-chat-icon-strike' ) === false ) {
	throw new RuntimeException( 'The visibility action must have an accessible label and an icon for its state.' );
}
if ( strpos( $html, 'aria-label="Bannoptionen"' ) === false || strpos( $html, 'data-duration="temporary"' ) === false || strpos( $html, 'data-duration="permanent"' ) === false ) {
	throw new RuntimeException( 'The ban menu must offer temporary and permanent bans.' );
}
$session['session_type'] = 'private';
if ( strpos( $chat->chat_session_build_row( clone $row, $session ), 'psource-chat-user-invite' ) !== false ) {
	throw new RuntimeException( 'Private chats must not show the quick private chat action.' );
}
try {
	$chat->chat_private_invite_authorize_request( 'private-ps-system-1' );
	throw new RuntimeException( 'System chats must not allow invitations.' );
} catch ( RuntimeException $error ) {
	if ( $error->getMessage() !== 'forbidden:403' ) throw $error;
}
echo "Quick invite checks passed.\n";
