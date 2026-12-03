<?php
/** Run with: php tests/shared-deleted-rows.php */
define( 'ABSPATH', __DIR__ . '/' );
function is_multisite() { return true; }
function get_site_option( $key, $default = false ) { return isset( $GLOBALS['network'][$key] ) ? $GLOBALS['network'][$key] : $default; }
function update_site_option( $key, $value ) { $GLOBALS['network'][$key] = $value; return true; }
function get_transient( $key ) { return isset( $GLOBALS['sites'][$GLOBALS['blog']][$key] ) ? $GLOBALS['sites'][$GLOBALS['blog']][$key] : false; }
function set_transient( $key, $value, $ttl ) {
	if ( ! empty( $GLOBALS['fail_transient'] ) ) return false;
	if ( get_transient( $key ) === $value ) return false;
	$GLOBALS['sites'][$GLOBALS['blog']][$key] = $value;
	return true;
}
require dirname( __DIR__ ) . '/includes/class-psource-chat.php';
class Deleted_Rows_Test_Chat extends PSOURCE_Chat {
	public function __construct() {}
	public function chat_session_get_last_row_id( $session ) { return 0; }
	public function chat_session_get_log_row_id( $session ) { return 0; }
}
$GLOBALS['network'] = array();
$GLOBALS['sites'] = array();
$GLOBALS['blog'] = 1;
$chat = new Deleted_Rows_Test_Chat();
$shared = array( 'id' => 'network', 'session_type' => 'network-site', 'blog_id' => 0 );
$chat->chat_session_set_meta( $shared, 'deleted_rows', array( '100-7' ) );
$GLOBALS['blog'] = 2;
if ( $chat->chat_session_get_meta( $shared, 'deleted_rows' ) !== array( '100-7' ) ) {
	throw new RuntimeException( 'A hidden network-chat message must be reflected on other websites.' );
}
$local = array( 'id' => 'local', 'session_type' => 'site', 'blog_id' => 2 );
$chat->chat_session_set_meta( $local, 'deleted_rows', array( '100-9' ) );
if ( ! $chat->chat_session_set_meta( $local, 'deleted_rows', array( '100-9' ) ) ) {
	throw new RuntimeException( 'An unchanged stored transient must be considered saved.' );
}
$GLOBALS['fail_transient'] = true;
if ( $chat->chat_session_set_meta( $local, 'deleted_rows', array( '100-10' ) ) ) {
	throw new RuntimeException( 'A failed transient write must not be reported as successful.' );
}
$GLOBALS['fail_transient'] = false;
$GLOBALS['blog'] = 1;
if ( $chat->chat_session_get_meta( $local, 'deleted_rows' ) !== array() ) {
	throw new RuntimeException( 'Local chat moderation must remain website-specific.' );
}
echo "Shared deleted-row checks passed.\n";
