<?php
/**
 * Run on a test WordPress/ClassicPress installation:
 * PS_CHAT_AVAILABILITY_TEST=1 wp eval-file tests/moderator-availability-integration.php
 */
if ( ! defined( 'ABSPATH' ) || getenv( 'PS_CHAT_AVAILABILITY_TEST' ) !== '1' ) {
	throw new RuntimeException( 'Explicit PS_CHAT_AVAILABILITY_TEST=1 and WordPress bootstrap required.' );
}
if ( ! class_exists( 'PSOURCE_Chat' ) ) {
	throw new RuntimeException( 'PS Chat must be active.' );
}

class Availability_Integration_Chat extends PSOURCE_Chat {
	public function __construct() {}
	public function get_option( $name, $section = '' ) {
		if ( $section === 'global' && in_array( $name, array( 'session_poll_interval_meta', 'session_poll_interval_messages' ), true ) ) {
			return 20;
		}
		return parent::get_option( $name, $section );
	}
}

global $wpdb, $psource_chat;
$admins = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
if ( ! $admins ) {
	throw new RuntimeException( 'The test requires an existing site administrator.' );
}
$original_user = get_current_user_id();
$user = get_userdata( $admins[0] );
$original_chat = $psource_chat;
$chat = new Availability_Integration_Chat();
$chat->load_configs();
$psource_chat = $chat;
$chat->chat_auth = array( 'type' => 'wordpress', 'name' => $user->display_name, 'auth_hash' => md5( $user->ID ) );
$session = array_merge( $chat->_chat_options['site'], array(
	'id' => 'ps-test-' . strtolower( wp_generate_password( 12, false ) ),
	'blog_id' => get_current_blog_id(),
	'session_type' => 'site',
	'ip_address' => '127.0.0.1',
	'session_status_auto_close' => 'yes',
	'box_input_moderator_hide' => 'disabled',
	'users_list_threshold_delete' => 20,
	'moderator_roles' => array( 'administrator' ),
) );
$table = PSOURCE_Chat::tablename( 'users' );
$other_blog_id = $session['blog_id'] + 1000000000;
$key = $chat->chat_session_moderator_presence_key( $session, $chat->chat_auth['auth_hash'] );
$meta_key = 'chat-meta-' . $session['id'] . '-' . $session['session_type'];
$check = function ( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
};
if ( $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE chat_id=%s", $session['id'] ) ) ) {
	throw new RuntimeException( 'The isolated test chat already exists.' );
}
try {
	wp_set_current_user( $user->ID );
	$check( $chat->chat_session_moderator_availability( $session )['state'] === 'waiting', 'An empty chat must wait.' );
	$chat->chat_session_users_update_polltime( $session );
	$check( $chat->chat_session_moderator_availability( $session )['state'] === 'available', 'Moderator polling must open the chat.' );
	$wpdb->query( $wpdb->prepare(
		"UPDATE $table SET last_polled=TIMESTAMPADD(SECOND, -30, NOW()) WHERE blog_id=%d AND chat_id=%s AND auth_hash=%s",
		$session['blog_id'], $session['id'], $chat->chat_auth['auth_hash']
	) );
	$check( $chat->chat_session_moderator_availability( $session )['state'] === 'available', 'A moderator must remain active during the configured grace period.' );
	$users = $chat->chat_session_get_active_users( $session );
	$check( empty( $users['moderators'] ), 'The visible user list must keep its own shorter threshold.' );
	$check( $chat->chat_session_moderator_availability( $session )['state'] === 'available', 'User-list cleanup must not prematurely remove an active moderator.' );
	$other_session = $session;
	$other_session['session_type'] = 'page';
	$other_session['session_status_auto_close'] = 'no';
	$chat->chat_session_get_active_users( $other_session );
	$check( $chat->chat_session_moderator_availability( $session )['state'] === 'available', 'Cleanup for another chat type must not remove active presence.' );
	$check( $chat->chat_session_moderator_availability( $other_session ) === null, 'Unmanaged chats must not use availability.' );
	$other_session['session_status_auto_close'] = 'yes';
	$check( $chat->chat_session_moderator_availability( $other_session )['state'] === 'waiting', 'Presence must remain isolated by chat type.' );
	$inserted = $wpdb->query( $wpdb->prepare(
		"INSERT INTO $table (blog_id, chat_id, auth_hash, name, avatar, moderator, last_polled, entered, ip_address, user_type)
		SELECT %d, chat_id, auth_hash, name, avatar, moderator, TIMESTAMPADD(SECOND, -120, NOW()), entered, ip_address, user_type FROM $table WHERE blog_id=%d AND chat_id=%s AND auth_hash=%s",
		$other_blog_id, $session['blog_id'], $session['id'], $chat->chat_auth['auth_hash']
	) );
	$check( $inserted === 1, 'A separate site test record must be created.' );
	$chat->chat_session_get_active_users( $session );
	$check( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE blog_id=%d AND chat_id=%s", $other_blog_id, $session['id'] ) ) === 1, 'Cleanup must not remove another site’s presence.' );
	$wpdb->query( $wpdb->prepare(
		"UPDATE $table SET last_polled=TIMESTAMPADD(SECOND, -70, NOW()) WHERE blog_id=%d AND chat_id=%s AND auth_hash=%s",
		$session['blog_id'], $session['id'], $chat->chat_auth['auth_hash']
	) );
	$check( $chat->chat_session_moderator_availability( $session )['state'] === 'waiting', 'An inactive moderator must no longer keep the chat open.' );
	$chat->chat_session_get_active_users( $session );
	$check( (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM $table WHERE blog_id=%d AND chat_id=%s", $session['blog_id'], $session['id'] ) ) === 0, 'Expired presence records must still be cleaned up.' );
	$chat->chat_session_users_update_polltime( $session );
	$check( $chat->chat_session_moderator_availability( $session )['state'] === 'available', 'A returning moderator must reopen the chat.' );
	$chat->chat_session_set_meta( $session, 'session_status', 'closed' );
	$check( $chat->chat_session_moderator_availability( $session )['state'] === 'closed', 'Manual closure must take precedence.' );
	$chat->chat_session_set_meta( $session, 'session_status', 'open' );
	$check( $chat->chat_session_moderator_availability( $session )['state'] === 'available', 'Manual reopening must restore the active moderator.' );
	echo "Moderator availability integration checks passed.\n";
} finally {
	$wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE blog_id=%d AND chat_id=%s", $session['blog_id'], $session['id'] ) );
	$wpdb->query( $wpdb->prepare( "DELETE FROM $table WHERE blog_id=%d AND chat_id=%s", $other_blog_id, $session['id'] ) );
	delete_site_transient( $key );
	if ( defined( 'WP_CACHE' ) && WP_CACHE ) {
		delete_option( $meta_key );
	} else {
		delete_transient( $meta_key );
	}
	wp_set_current_user( $original_user );
	$psource_chat = $original_chat;
}
