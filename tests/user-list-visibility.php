<?php
/**
 * Run with: php tests/user-list-visibility.php
 */
define( 'ABSPATH', __DIR__ . '/' );

function is_user_logged_in() { return ! empty( $GLOBALS['test_roles'] ); }
function wp_get_current_user() { return (object) array( 'roles' => $GLOBALS['test_roles'] ); }

require dirname( __DIR__ ) . '/includes/class-psource-chat.php';

class User_List_Visibility_Test extends PSOURCE_Chat {
	public function __construct() {}
}

function check_list_visibility( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$chat = new User_List_Visibility_Test();
$session = array(
	'users_list_position' => 'right',
	'users_list_width' => '25%',
	'show_messages_width' => '75%',
	'users_list_visibility' => 'selected',
	'users_list_visible_roles' => array( 'editor', 'public_user' ),
);

$GLOBALS['test_roles'] = array( 'subscriber' );
check_list_visibility( ! $chat->chat_session_can_view_user_list( $session ), 'Unselected roles must not see the list.' );
$view = $chat->chat_session_user_list_view( $session );
check_list_visibility( $view['users_list_position'] === 'none' && $view['show_messages_width'] === '100%', 'Hidden lists must not reserve space.' );
check_list_visibility( $session['users_list_position'] === 'right', 'Visitor-specific rendering must not change stored settings.' );

$GLOBALS['test_roles'] = array( 'subscriber', 'editor' );
check_list_visibility( $chat->chat_session_can_view_user_list( $session ), 'Any selected role must allow the list.' );
check_list_visibility( $chat->chat_session_user_list_view( $session ) === $session, 'Allowed visitors retain the configured layout.' );

$GLOBALS['test_roles'] = array();
check_list_visibility( $chat->chat_session_can_view_user_list( $session ), 'Selected guests must see the list.' );
$session['users_list_visible_roles'] = array( 'editor' );
check_list_visibility( ! $chat->chat_session_can_view_user_list( $session ), 'Unselected guests must not see the list.' );
$session['users_list_visible_roles'] = array();
check_list_visibility( ! $chat->chat_session_can_view_user_list( $session ), 'An empty selection must hide the list.' );
$session['users_list_visibility'] = 'all';
check_list_visibility( $chat->chat_session_can_view_user_list( $session ), 'The default must preserve existing visibility.' );
unset( $session['users_list_visibility'] );
check_list_visibility( $chat->chat_session_can_view_user_list( $session ), 'Older saved sessions must preserve existing visibility.' );

$actions = PSOURCE_Chat::sanitize_user_list_context_actions( array(
	'wordpress' => array( 'invite', 'mute', 'status', 'invite', 'unknown' ),
	'public_user' => array( 'invite', 'ban', 'report', 'status', array( 'mute' ) ),
) );
check_list_visibility( $actions['wordpress'] === array( 'invite', 'mute', 'status' ), 'Member actions must contain only unique supported options, including the personal status.' );
check_list_visibility( $actions['public_user'] === array( 'report', 'ban' ), 'Guest menus must exclude account-only and invalid actions.' );

echo "User-list visibility checks passed.\n";
