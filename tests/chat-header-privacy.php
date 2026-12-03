<?php
/**
 * Run with: php tests/chat-header-privacy.php
 */
define( 'ABSPATH', __DIR__ . '/' );
require dirname( __DIR__ ) . '/includes/class-psource-chat-system.php';

function __( $text, $domain = '' ) { return $text; }
function esc_attr__( $text, $domain = '' ) { return esc_attr( $text ); }
function esc_html__( $text, $domain = '' ) { return esc_html( $text ); }
function esc_attr( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function is_user_logged_in() { return true; }
function get_current_user_id() { return 7; }
function wp_verify_nonce( $nonce, $action ) { return $nonce === 'valid'; }
function is_multisite() { return false; }
function is_network_admin() { return false; }
function wp_kses( $value, $allowed, $protocols ) { return $value; }
function update_option( $key, $value ) { $GLOBALS['saved_options'][ $key ] = $value; return true; }
function wp_parse_args( $args, $defaults ) { return array_merge( $defaults, $args ); }
function psource_chat_session_access( $session ) { $GLOBALS['checked_session'] = $session; return false; }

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
$blog_id = 1;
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

foreach ( array( '25', '30', '64' ) as $height ) {
	check_chat( PSOURCE_Chat::valid_mobile_toolbar_height( $height ), 'Valid mobile toolbar height must be accepted.' );
}
foreach ( array( '24', '65', '30px', array( 30 ) ) as $height ) {
	check_chat( ! PSOURCE_Chat::valid_mobile_toolbar_height( $height ), 'Invalid mobile toolbar height must be rejected.' );
}
$settings_chat = new Chat_Header_Test();
$settings_chat->_chat_options_defaults['fonts_list'] = array();
$settings_chat->_chat_plugin_settings['options_version'] = 'test';
$_POST = array(
	'psource_chat_settings_save_wpnonce' => 'valid',
	'chat' => array( 'section' => 'page', 'mobile_toolbar_height' => '25' ),
);
$settings_chat->process_panel_actions();
check_chat( (int) $GLOBALS['saved_options']['psource-chat-page']['mobile_toolbar_height'] === 25, 'Valid toolbar height must be saved with the chat settings.' );
$_POST['chat']['mobile_toolbar_height'] = '24';
$settings_chat->process_panel_actions();
check_chat( $settings_chat->_admin_notice_messages_key === 'invalid-mobile-toolbar-height' && (int) $GLOBALS['saved_options']['psource-chat-page']['mobile_toolbar_height'] === 25, 'Invalid toolbar height must not overwrite saved settings.' );
$_POST['chat'] = array( 'section' => 'site', 'mobile_toolbar_height' => '50', 'private_mobile_toolbar_height' => '25' );
$settings_chat->process_panel_actions();
check_chat( (int) $GLOBALS['saved_options']['psource-chat-site']['private_mobile_toolbar_height'] === 25, 'Private toolbar height must be saved independently.' );
$_POST['chat']['private_mobile_toolbar_height'] = '';
$settings_chat->process_panel_actions();
check_chat( $GLOBALS['saved_options']['psource-chat-site']['private_mobile_toolbar_height'] === '', 'An empty private height must be allowed for inheritance.' );
$_POST['chat']['private_mobile_toolbar_height'] = '65';
$settings_chat->process_panel_actions();
check_chat( $settings_chat->_admin_notice_messages_key === 'invalid-mobile-toolbar-height' && $GLOBALS['saved_options']['psource-chat-site']['private_mobile_toolbar_height'] === '', 'Invalid private toolbar height must not overwrite saved settings.' );

$chat->_chat_options['site']['mobile_toolbar_height'] = 50;
$chat->_chat_options['site']['private_mobile_toolbar_height'] = '';
$chat->process_chat_shortcode( array( 'id' => 'private-test', 'session_type' => 'private' ) );
check_chat( $GLOBALS['checked_session']['mobile_toolbar_height'] === 50, 'Private chats must inherit the frontend height when no override is set.' );
$chat->_chat_options['site']['private_mobile_toolbar_height'] = 25;
$chat->process_chat_shortcode( array( 'id' => 'private-test', 'session_type' => 'private' ) );
check_chat( $GLOBALS['checked_session']['mobile_toolbar_height'] === 25, 'Private chats must use their configured toolbar height.' );

$fonts = array( 'Arial' => 'Arial, sans-serif' );
$styles = array( 'box_width' => '250px', 'box_header_height' => '28px', 'box_border_color' => '#abc', 'row_font_family' => 'Arial' );
check_chat( PSource_Chat_Mobile_Styles::valid( $styles, $fonts ), 'Valid mobile styles should be accepted.' );
foreach ( array(
	array( 'box_width' => '5px;display:none' ),
	array( 'box_border_color' => '#123456; color:red' ),
	array( 'row_font_family' => 'unknown' ),
	array( 'unexpected' => '1px' ),
	array( 'box_width' => array( '1px' ) ),
) as $invalid_styles ) {
	check_chat( ! PSource_Chat_Mobile_Styles::valid( $invalid_styles, $fonts ), 'Invalid mobile styles must be rejected.' );
}
$settings_chat->_chat_options_defaults['fonts_list'] = $fonts;
$_POST['chat'] = array( 'section' => 'page', 'ui_menu_color' => '#123456', 'ui_menu_font' => 'Arial', 'ui_menu_size' => '18px' );
$settings_chat->process_panel_actions();
check_chat( $GLOBALS['saved_options']['psource-chat-page']['ui_menu_color'] === '#123456', 'Valid dropdown styles must be saved.' );
$_POST['chat']['ui_menu_color'] = '#123456;display:none';
$settings_chat->process_panel_actions();
check_chat( $settings_chat->_admin_notice_messages_key === 'invalid-ui-styles' && $GLOBALS['saved_options']['psource-chat-page']['ui_menu_color'] === '#123456', 'Invalid dropdown styles must not overwrite saved settings.' );
$chat->_chat_options['widget'] = array( 'ui_menu_color' => '#123456' );
$chat->process_chat_shortcode( array( 'id' => 'widget-test', 'session_type' => 'widget', 'ui_menu_color' => '' ) );
check_chat( $GLOBALS['checked_session']['ui_menu_color'] === '#123456', 'Empty widget styles must inherit their chat type.' );
$chat->_chat_options['page'] = array( 'ui_menu_color' => '#123456' );
$chat->process_chat_shortcode( array( 'id' => 'group-test', 'session_type' => 'bp-group', 'ui_menu_color' => '' ) );
check_chat( $GLOBALS['checked_session']['ui_menu_color'] === '#123456', 'Empty group styles must inherit page defaults.' );
$chat->process_chat_shortcode( array( 'id' => 'page-test', 'ui_menu_color' => '#abcdef' ) );
check_chat( $GLOBALS['checked_session']['ui_menu_color'] === '#abcdef', 'A shortcode must override its chat type.' );
$_POST['chat'] = array( 'section' => 'site', 'mobile_styles' => $styles, 'private_mobile_styles' => array( 'box_border_color' => '#fedcba' ) );
$settings_chat->process_panel_actions();
check_chat( $GLOBALS['saved_options']['psource-chat-site']['mobile_styles'] === $styles, 'Frontend mobile styles must be saved.' );
check_chat( $GLOBALS['saved_options']['psource-chat-site']['private_mobile_styles']['box_border_color'] === '#fedcba', 'Private mobile styles must be saved separately.' );
$_POST['chat']['mobile_styles']['box_width'] = '5px;display:none';
$settings_chat->process_panel_actions();
check_chat( $settings_chat->_admin_notice_messages_key === 'invalid-mobile-styles' && $GLOBALS['saved_options']['psource-chat-site']['mobile_styles'] === $styles, 'Invalid mobile styles must not be saved.' );
$_POST['chat'] = array( 'section' => 'page', 'users_list_context_actions' => array( 'wordpress' => array( 'invite', 'status', 'unexpected' ), 'public_user' => array( 'invite', 'status', 'mute' ) ) );
$settings_chat->process_panel_actions();
check_chat( $GLOBALS['saved_options']['psource-chat-page']['users_list_context_actions'] === array( 'wordpress' => array( 'invite', 'status' ), 'public_user' => array( 'mute' ) ), 'Participant context actions must be validated before saving.' );
$_POST['chat']['users_list_context_actions'] = 'invalid';
$settings_chat->process_panel_actions();
check_chat( $settings_chat->_admin_notice_messages_key === 'invalid-context-actions', 'Invalid participant action settings must not be saved.' );
$chat->_chat_options['site']['private_mobile_styles'] = array( 'box_border_color' => '#fedcba' );
$chat->process_chat_shortcode( array( 'id' => 'private-test', 'session_type' => 'private' ) );
check_chat( $GLOBALS['checked_session']['mobile_styles']['box_border_color'] === '#fedcba', 'Private chats must receive their own mobile styles.' );
$chat->_chat_options['widget'] = array_merge( $chat->_chat_options['site'], array( 'mobile_styles' => array( 'box_width' => '300px', 'box_header_height' => '40px' ) ) );
$chat->process_chat_shortcode( array( 'id' => 'widget-test', 'session_type' => 'widget', 'mobile_styles' => array( 'box_width' => '', 'box_header_height' => '28px' ) ) );
check_chat( $GLOBALS['checked_session']['mobile_styles'] === array( 'box_width' => '300px', 'box_header_height' => '28px' ), 'Widget overrides must inherit individual empty mobile fields from the widget defaults.' );
$css = PSource_Chat_Mobile_Styles::css( $styles, $fonts, '#box' );
check_chat( strpos( $css, 'width:250px !important' ) !== false && strpos( $css, 'background-color:#abc' ) !== false, 'Mobile overrides must generate the requested dimensions and title color.' );
check_chat( PSource_Chat_Mobile_Styles::css( array( 'box_width' => '' ), $fonts, '#box' ) === '', 'Empty mobile overrides must not change the presentation.' );
check_chat( strpos( PSource_Chat_Mobile_Styles::css( array( 'users_list_avatar_width' => '24px' ), $fonts, '#box' ), 'width:24px !important;height:24px !important' ) !== false, 'Mobile participant avatar sizes must override their inline dimensions.' );

echo "Chat header and privacy checks passed.\n";
