<?php
/** Run with: php tests/mute-visibility.php */
define( 'ABSPATH', __DIR__ . '/' );
class WP_Error {
	public function __construct( $code, $message = '' ) {}
}
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return $text; }
function esc_attr( $value ) { return htmlspecialchars( $value, ENT_QUOTES, 'UTF-8' ); }
function get_current_blog_id() { return $GLOBALS['blog']; }
function get_option( $key, $default = false ) { return $key === 'psource_chat_mute_visibility' ? $GLOBALS['policy'] : $default; }
function get_site_option( $key ) { return '2'; }

require dirname( __DIR__ ) . '/includes/class-psource-chat-sanctions.php';
require dirname( __DIR__ ) . '/includes/class-psource-chat.php';

class Visibility_Test_DB {
	public $base_prefix = 'wp_';
	public $last_error = '';
	public $args;
	public $rows = array();
	public $fail = false;
	public function prepare( $query, ...$args ) { $this->args = $args; return $query; }
	public function get_results( $query ) {
		if ( $this->fail ) {
			$this->last_error = 'simulated failure';
			return null;
		}
		$this->last_error = '';
		$rows = isset( $this->rows[ $this->args[0] ] ) ? $this->rows[ $this->args[0] ] : array();
		return array_values( array_filter( $rows, function ( $row ) {
			return empty( $row->expires_at ) || $row->expires_at > $this->args[1];
		} ) );
	}
}
class Visibility_Test_Chat extends PSOURCE_Chat {
	public function __construct() {}
	public function chat_session_user_allowed( $user_id ) { return in_array( $user_id, $GLOBALS['allowed_users'], true ); }
	public function chat_session_ip_allowed( $ip ) { return in_array( $ip, $GLOBALS['allowed_ips'], true ); }
}
function check_visibility( $condition, $message ) {
	if ( ! $condition ) throw new RuntimeException( $message );
}
function new_visibility_request() {
	$cache = new ReflectionProperty( 'PSource_Chat_Sanctions', 'hidden_targets_cache' );
	$cache->setAccessible( true );
	$cache->setValue( null, array() );
}

$GLOBALS['blog'] = 1;
$GLOBALS['policy'] = 'hide';
$GLOBALS['allowed_users'] = array();
$GLOBALS['allowed_ips'] = array();
$GLOBALS['wpdb'] = new Visibility_Test_DB();
$GLOBALS['psource_chat'] = new Visibility_Test_Chat();
$GLOBALS['wpdb']->rows[1] = array(
	(object) array( 'user_id' => 20, 'ip_address' => '' ),
	(object) array( 'user_id' => 0, 'ip_address' => '2001:db8::1' ),
);
$account = (object) array( 'id' => 7, 'timestamp' => '2025-01-01 10:00:00', 'user_type' => 'wordpress', 'auth_hash' => md5( '20' ), 'message' => 'private text' );
$guest = (object) array( 'user_type' => 'public_user', 'ip_verified' => 1, 'ip_address' => '2001:0db8::1' );
$targets = PSource_Chat_Sanctions::hidden_targets();
$hidden_token = PSource_Chat_Sanctions::visibility_token();
check_visibility( PSource_Chat_Sanctions::message_hidden( $account, $targets ), 'Muted account messages must be hidden.' );
check_visibility( PSource_Chat_Sanctions::message_hidden( $guest, $targets ), 'A verified, equivalent guest IP must be hidden.' );
$GLOBALS['policy'] = 'block';
check_visibility( ! PSource_Chat_Sanctions::message_hidden( $account, PSource_Chat_Sanctions::hidden_targets() ) && PSource_Chat_Sanctions::visibility_token() !== $hidden_token, 'Switching to the block-only policy must reveal messages and change the token.' );
$GLOBALS['policy'] = 'hide';
$guest->ip_verified = 0;
check_visibility( ! PSource_Chat_Sanctions::message_hidden( $guest, $targets ), 'An unverified guest IP must not be used.' );
$html = $GLOBALS['psource_chat']->chat_session_build_row( $account, array() );
check_visibility( strpos( $html, 'private text' ) === false && strpos( $html, 'psource-chat-row-muted' ) !== false, 'Hidden content must never be rendered into HTML.' );
$GLOBALS['blog'] = 2;
check_visibility( ! PSource_Chat_Sanctions::message_hidden( $account, PSource_Chat_Sanctions::hidden_targets() ), 'Muted identities must not affect another website.' );
$GLOBALS['blog'] = 1;
$GLOBALS['allowed_users'] = array( 20 );
$GLOBALS['allowed_ips'] = array( '2001:db8::1' );
new_visibility_request();
check_visibility( ! PSource_Chat_Sanctions::message_hidden( $account, PSource_Chat_Sanctions::hidden_targets() ), 'Account exceptions must be respected.' );
$guest->ip_verified = 1;
check_visibility( ! PSource_Chat_Sanctions::message_hidden( $guest, PSource_Chat_Sanctions::hidden_targets() ), 'IP exceptions must be respected.' );
$GLOBALS['allowed_users'] = array();
$GLOBALS['allowed_ips'] = array();
$GLOBALS['wpdb']->rows[1][0]->expires_at = time() - 1;
new_visibility_request();
check_visibility( ! PSource_Chat_Sanctions::message_hidden( $account, PSource_Chat_Sanctions::hidden_targets() ), 'Expired mutes must automatically reveal messages.' );
check_visibility( PSource_Chat_Sanctions::visibility_token() !== $hidden_token, 'Expiration must change the visibility token.' );
$GLOBALS['wpdb']->rows[1] = array();
new_visibility_request();
check_visibility( PSource_Chat_Sanctions::hidden_targets() === array( 'users' => array(), 'ips' => array() ), 'Removing mutes must reveal their messages.' );
$GLOBALS['wpdb']->fail = true;
new_visibility_request();
check_visibility( is_wp_error( PSource_Chat_Sanctions::hidden_targets() ), 'Database failures must be explicit.' );
check_visibility( strpos( $GLOBALS['psource_chat']->chat_session_build_row( $account, array() ), 'private text' ) === false, 'Visibility failures must not disclose message content.' );
echo "Mute visibility checks passed.\n";
