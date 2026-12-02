<?php
/**
 * Run with: php tests/chat-header-privacy.php
 */
define( 'ABSPATH', __DIR__ . '/' );

function __( $text, $domain = '' ) { return $text; }
function esc_attr__( $text, $domain = '' ) { return esc_attr( $text ); }
function esc_html__( $text, $domain = '' ) { return esc_html( $text ); }
function esc_attr( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function is_user_logged_in() { return true; }
function get_current_user_id() { return 7; }

require dirname( __DIR__ ) . '/includes/class-psource-chat.php';

class Chat_Header_Test extends PSOURCE_Chat {
	public function __construct() {}

	public function chat_session_settings_action_menu( $chat_session ) {
		return '<ul class="psource-chat-actions-settings-menu"></ul>';
	}
}

function check_chat( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$chat = new Chat_Header_Test();
$chat->chat_auth = array( 'type' => 'wordpress', 'auth_hash' => md5( '7' ) );
$chat->chat_user['private-test'] = array( 'status_max_min' => 'max' );
$chat->_chat_options['site'] = array( 'private_invites_enabled' => 'enabled', 'private_invite_source' => 'both' );
$session = array(
	'id' => 'private-test',
	'session_type' => 'private',
	'box_popout' => 'disabled',
	'box_title' => 'Privat',
	'session_status' => 'open',
);

$header = $chat->chat_box_header_container( $session );
check_chat( strpos( $header, 'psource-chat-actions-menu' ) < strpos( $header, 'psource-chat-private-invite-toggle' ), 'Invite action must be in the header toolbar.' );
check_chat( strpos( $header, 'psource-chat-private-invite-friends' ) !== false && strpos( $header, 'psource-chat-private-invite-search' ) !== false, 'Both friend selection and search should be rendered.' );

$chat->_chat_options['site']['private_invite_source'] = 'friends';
$header = $chat->chat_box_header_container( $session );
check_chat( strpos( $header, 'psource-chat-private-invite-friends' ) !== false && strpos( $header, 'psource-chat-private-invite-search' ) === false, 'Friends-only mode should not render search.' );

$chat->_chat_options['site']['private_invite_source'] = 'users';
$header = $chat->chat_box_header_container( $session );
check_chat( strpos( $header, 'psource-chat-private-invite-friends' ) === false && strpos( $header, 'psource-chat-private-invite-search' ) !== false, 'Search-only mode should not render friends.' );

$chat->_chat_options['site']['private_invites_enabled'] = 'disabled';
check_chat( strpos( $chat->chat_box_header_container( $session ), 'psource-chat-private-invite-toggle' ) === false, 'Disabled invitations must not render an action.' );

$old_notice = 'Für die Chat-Anmeldung werden die ausgewählten Angaben benötigt. Chatnachrichten und zugehörige technische Daten werden entsprechend der unten gewählten Aufbewahrungsregel gespeichert. Bitte ergänze den konkreten Zweck und die Kontaktdaten in deiner Datenschutzerklärung.';
check_chat( PSOURCE_Chat::normalize_public_user_privacy_notice( $old_notice ) === '', 'The old administrator instruction must not be shown to guests.' );
check_chat( PSOURCE_Chat::normalize_public_user_privacy_notice( 'Individueller Hinweis' ) === 'Individueller Hinweis', 'Custom privacy notices must remain unchanged.' );
$chat->_chat_options['site']['public_user_privacy_notice'] = $old_notice;
check_chat( $chat->get_option( 'public_user_privacy_notice', 'site' ) === '', 'Saved old defaults must be hidden as well.' );
$chat->_chat_options['site']['public_user_privacy_notice'] = 'Individueller Hinweis';
check_chat( $chat->get_option( 'public_user_privacy_notice', 'site' ) === 'Individueller Hinweis', 'Saved custom notices must remain available.' );

echo "Chat header and privacy checks passed.\n";
