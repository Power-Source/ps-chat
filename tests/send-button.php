<?php
/** Run with: php tests/send-button.php */
define( 'ABSPATH', __DIR__ . '/' );
function __( $text, $domain = '' ) { return $text; }
function _e( $text, $domain = '' ) { echo $text; }
function esc_attr( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr__( $text, $domain = '' ) { return esc_attr( $text ); }
function selected( $value, $expected ) { if ( $value === $expected ) echo 'selected="selected"'; }
function psource_chat_get_help_item() { return ''; }
require dirname( __DIR__ ) . '/includes/class-psource-chat.php';
require dirname( __DIR__ ) . '/lib/psource_chat_form_sections.php';

class Send_Button_Test extends PSOURCE_Chat {
	public function __construct() {
		$this->chat_localized['settings']['wp_is_mobile'] = false;
	}
	public function chat_session_module_wrap( $session, $content = '', $class = '', $style = '' ) { return $content; }
	public function chat_session_buttonbar_module( $session ) { return ''; }
	public function get_option( $key, $session_type = 'page' ) { return $key === 'box_send_button_position' ? 'inline' : ''; }
}
function check_send( $condition, $message ) {
	if ( ! $condition ) throw new RuntimeException( $message );
}

$psource_chat = new Send_Button_Test();
$session = array(
	'id' => 'example', 'session_status' => 'open', 'row_message_input_length' => 100,
	'box_send_button_enable' => 'enabled', 'box_send_button_position' => 'inline',
	'box_send_button_label' => 'Nachricht senden', 'buttonbar' => 'plain',
	'box_emoticons' => 'disabled', 'box_sound' => 'disabled', 'file_uploads_enabled' => 'disabled',
);
$html = $psource_chat->chat_session_message_area_module( $session );
check_send( strpos( $html, 'psource-chat-input-wrapper psource-chat-input-inline' ) !== false, 'Inline layout must be enabled only on the input wrapper.' );
check_send( strpos( $html, '<textarea' ) < strpos( $html, '<button' ) && strpos( $html, '</button></div>' ) !== false, 'The inline send button must sit inside the input wrapper.' );
check_send( strpos( $html, '<svg' ) !== false && strpos( $html, 'aria-label="Nachricht senden"' ) !== false, 'The icon button must have the configured accessible label.' );
check_send( substr_count( $html, 'class="psource-chat-send-button"' ) === 1, 'Only one send button may be rendered.' );
$session['box_send_button_label'] = '';
check_send( strpos( $psource_chat->chat_session_message_area_module( $session ), 'aria-label="Senden"' ) !== false, 'Icon buttons must remain accessible when the configured label is empty.' );
$session['box_send_button_label'] = 'Nachricht senden';
$session['box_send_button_enable'] = 'disabled';
$html = $psource_chat->chat_session_message_area_module( $session );
check_send( strpos( $html, 'psource-chat-input-inline' ) === false && strpos( $html, 'psource-chat-send-button' ) === false, 'Disabled send buttons must not reserve space.' );
$session['box_send_button_enable'] = 'mobile_only';
check_send( strpos( $psource_chat->chat_session_message_area_module( $session ), 'psource-chat-input-inline' ) === false, 'Mobile-only buttons must remain hidden on desktop.' );
$psource_chat->chat_localized['settings']['wp_is_mobile'] = true;
check_send( strpos( $psource_chat->chat_session_message_area_module( $session ), 'psource-chat-input-inline' ) !== false, 'Mobile-only buttons must use the inline layout on mobile.' );
$session['box_send_button_enable'] = 'enabled';
$session['box_send_button_position'] = 'right';
$html = $psource_chat->chat_session_message_area_module( $session );
check_send( strpos( $html, 'psource-chat-input-inline' ) === false && strpos( $html, '</button></div>' ) !== false && strpos( $html, '<svg' ) !== false, 'The existing right-hand icon layout must remain unchanged.' );
$session['box_send_button_position'] = 'below';
$html = $psource_chat->chat_session_message_area_module( $session );
check_send( strpos( $html, '</textarea></div><button' ) !== false && strpos( $html, '>Nachricht senden</button>' ) !== false, 'The existing below-input text button must remain unchanged.' );
ob_start();
psource_chat_form_section_messages_send_button();
$settings = ob_get_clean();
check_send( strpos( $settings, '<option value="inline" selected="selected">' ) !== false, 'The inline position must be selectable and restore its saved value.' );
echo "Send button checks passed.\n";
