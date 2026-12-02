<?php
/**
 * Run with: php tests/friendship-status.php
 */
define( 'ABSPATH', __DIR__ . '/' );

function __( $text, $domain = '' ) { return $text; }
function absint( $value ) { return abs( (int) $value ); }
function is_user_logged_in() { return $GLOBALS['logged_in']; }
function get_current_user_id() { return 1; }
function psource_chat_is_moderator( $session ) { return $GLOBALS['moderator']; }
function cpc_is_blocked_either_direction( $a, $b ) { return $b === 6; }
function cpc_are_friends( $a, $b ) {
	$states = array(
		2 => array( 'status' => false ),
		3 => array( 'status' => 'publish' ),
		4 => array( 'status' => 'pending', 'direction' => 'to' ),
		5 => array( 'status' => 'pending', 'direction' => 'from' ),
	);
	return $states[ $b ];
}
function cpc_get_shortcode_options( $name ) { return array(); }
function cpc_get_shortcode_value( $options, $key, $default ) { return $key === 'cpc_friends_status-friends_yes' ? 'Community-Begriff' : $default; }
function wp_send_json_success( $data ) { throw new Test_Response( true, $data ); }
function wp_send_json_error( $data, $status = 400 ) { throw new Test_Response( false, $data, $status ); }

class Test_Response extends Exception {
	public $success;
	public $data;
	public function __construct( $success, $data, $status = 200 ) {
		parent::__construct( '', $status );
		$this->success = $success;
		$this->data = $data;
	}
}

class Test_DB {
	public $users = 'wp_users';
	public $prefix = 'wp_';
	public $base_prefix = 'wp_';
	public $last_error = '';
	public $rows = array();
	public function prepare( $query, $args ) { return $query; }
	public function get_results( $query ) { return $this->rows; }
}

require dirname( __DIR__ ) . '/includes/class-psource-chat.php';
class Friendship_Test_Chat extends PSOURCE_Chat {
	public function __construct() {}
}

function assert_friendship( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}
function friendship_response( $chat ) {
	try {
		$chat->chat_session_friendship_status();
		throw new RuntimeException( 'No response.' );
	} catch ( Test_Response $response ) {
		return $response;
	}
}

$GLOBALS['wpdb'] = new Test_DB();
$GLOBALS['logged_in'] = true;
$GLOBALS['moderator'] = true;
$_POST = array(
	'chat_session' => array( 'id' => 'room', 'session_type' => 'site', 'blog_id' => 1 ),
	'message_ids' => array( 11, 12, 13, 14, 15, 16 ),
);
foreach ( range( 1, 6 ) as $id ) {
	$GLOBALS['wpdb']->rows[] = (object) array( 'id' => $id + 10, 'user_id' => $id );
}
$chat = new Friendship_Test_Chat();
$response = friendship_response( $chat );
assert_friendship( $response->success, 'Expected successful status lookup.' );
assert_friendship( ! isset( $response->data[11] ) && ! isset( $response->data[16] ), 'Own and blocked users must not be offered.' );
assert_friendship( $response->data[12]['state'] === 'add', 'Non-friends must be offered a request.' );
assert_friendship( $response->data[13]['state'] === 'friend' && $response->data[13]['label'] === 'Community-Begriff', 'Friends must use the Community label.' );
assert_friendship( $response->data[14]['state'] === 'pending' && $response->data[15]['state'] === 'incoming', 'Both pending directions must be distinguished.' );

$GLOBALS['moderator'] = false;
assert_friendship( ! friendship_response( $chat )->success, 'Non-moderators must be denied.' );
$GLOBALS['moderator'] = true;
$_POST['chat_session']['session_type'] = 'private';
assert_friendship( ! friendship_response( $chat )->success, 'Private sessions must not use this moderation endpoint.' );
$_POST['chat_session']['session_type'] = 'site';
$_POST['message_ids'] = range( 1, 51 );
assert_friendship( ! friendship_response( $chat )->success, 'Oversized batches must be denied.' );

echo "Friendship status checks passed.\n";
