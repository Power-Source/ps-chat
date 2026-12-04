<?php
/** Run with: php tests/moderator-availability-upload.php */
define( 'ABSPATH', __DIR__ . '/' );
$test_upload_base = sys_get_temp_dir() . '/ps-chat-upload-test-' . getmypid();
mkdir( $test_upload_base );
mkdir( $test_upload_base . '/psource-chat-files' );
register_shutdown_function( function () use ( $test_upload_base ) {
	rmdir( $test_upload_base . '/psource-chat-files' );
	rmdir( $test_upload_base );
} );
function wp_upload_dir() { return array( 'basedir' => $GLOBALS['test_upload_base'] ); }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function wp_next_scheduled( $hook ) { return true; }
function __( $message, $domain = '' ) { return $message; }
function sanitize_text_field( $value ) { return $value; }
function wp_unslash( $value ) { return $value; }
function wp_verify_nonce( $nonce, $action ) { return true; }
function is_user_logged_in() { return true; }
function psource_chat_session_access( $session ) { return true; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function wp_send_json_error( $data, $status = null ) { throw new RuntimeException( $status . ':' . $data ); }
function wp_send_json_success( $data ) { throw new RuntimeException( 'Unexpected success' ); }
function wp_kses_post( $value ) { return $value; }
class WP_Error {
	public function get_error_message() { return 'Warte auf Moderator'; }
}
class PSource_Chat_Sanctions {
	public static function current_user_cannot_write() { return false; }
}
class Upload_Availability_Chat {
	public $chat_sessions = array( 'room' => array( 'id' => 'room', 'file_uploads_enabled' => 'enabled' ) );
	public function get_option( $name, $section ) { return 'enabled'; }
	public function chat_session_toolbar_feature_allowed( $session, $feature ) { return true; }
	public function chat_session_check_moderator_availability( $session ) { return new WP_Error(); }
	public function chat_session_send_message( $message, $session ) { return new WP_Error(); }
}
require dirname( __DIR__ ) . '/includes/class-psource-chat-upload.php';
$GLOBALS['psource_chat'] = new Upload_Availability_Chat();
$_REQUEST = array( 'nonce' => 'valid', 'session_id' => 'room' );
$_FILES = array();
try {
	PSource_Chat_Upload::ajax_upload_file();
	throw new RuntimeException( 'Upload unexpectedly accepted.' );
} catch ( RuntimeException $error ) {
	if ( $error->getMessage() !== '403:Warte auf Moderator' ) throw $error;
}
$_POST = array( 'nonce' => 'valid', 'session_id' => 'room', 'message' => 'Test' );
try {
	PSource_Chat_Upload::ajax_send_message();
	throw new RuntimeException( 'Message unexpectedly accepted.' );
} catch ( RuntimeException $error ) {
	if ( $error->getMessage() !== '403:Warte auf Moderator' ) throw $error;
}
echo "Moderator availability upload checks passed.\n";
