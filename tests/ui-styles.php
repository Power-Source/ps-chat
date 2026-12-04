<?php
/** Run with: php tests/ui-styles.php */
define( 'ABSPATH', __DIR__ . '/' );
function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return $text; }
function esc_html_e( $text, $domain = '' ) { echo htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function wp_json_encode( $value ) { return json_encode( $value ); }
function plugins_url( $path, $plugin ) { return 'https://example.test/ps-chat/' . $path; }
function add_query_arg( $key, $value, $url ) { return $url . '?' . $key . '=' . $value; }
function selected( $value, $expected ) { if ( $value === $expected ) { echo 'selected="selected"'; } }
function add_action() {}
function apply_filters( $name, $value ) { return $value; }
function is_network_admin() { return false; }
function wp_die( $message, $title = '', $args = array() ) { throw new RuntimeException( $message ); }
class WP_Widget {}
require dirname( __DIR__ ) . '/includes/class-psource-chat.php';
require dirname( __DIR__ ) . '/includes/class-psource-chat-emoji.php';
require dirname( __DIR__ ) . '/lib/psource_chat_widget.php';

function check_ui( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$fonts = array( 'Arial' => 'Arial, sans-serif' );
ob_start();
PSource_Chat_UI_Styles::render_fields( array( 'ui_menu_color' => '#abc' ), $fonts );
$rendered = ob_get_clean();
foreach ( PSource_Chat_UI_Styles::fields() as $key => $field ) {
	if ( $field[1] !== 'color' ) {
		continue;
	}
	check_ui( (bool) preg_match( '/<input type="text" class="pickcolor_input psource-chat-optional-color" id="chat_' . $key . '" name="chat\[' . $key . '\]" value="([^"]*)"/', $rendered, $match ), 'Each UI color must use an optional color picker.' );
	check_ui( $match[1] === ( $key === 'ui_menu_color' ? '#abc' : '' ), 'Color inputs must preserve saved or inherited values.' );
}
check_ui( strpos( $rendered, '<td class="chat-label-column">' ) !== false && strpos( $rendered, '<td class="chat-value-column">' ) !== false, 'Settings must use the existing dashboard layout.' );
check_ui( strpos( $rendered, '<summary>Teilnehmerleiste und Teilnehmermenü</summary>' ) !== false && strpos( $rendered, '<summary>Emoji-Auswahl und Medien</summary>' ) !== false, 'Presentation fields must be grouped into collapsible categories.' );
check_ui( substr_count( $rendered, 'name="chat[' ) === count( PSource_Chat_UI_Styles::fields() ), 'Every presentation field must appear once after grouping.' );
ob_start();
PSource_Chat_UI_Styles::render_fields( array(), $fonts, 'widget[ui]', 'widget-ui-', false );
$widget_fields = ob_get_clean();
check_ui( strpos( $widget_fields, '<table' ) === false && strpos( $widget_fields, 'name="widget[ui][ui_menu_color]"' ) !== false, 'Widget settings must retain their compact layout and field names.' );
ob_start();
PSource_Chat_Mobile_Styles::render_fields( 'mobile', 'mobile', array( 'box_background_color' => '#12345680' ), $fonts, 'Mobile Styles' );
$mobile_fields = ob_get_clean();
check_ui( strpos( $mobile_fields, '<summary>Nachrichteneingabe</summary>' ) !== false && strpos( $mobile_fields, '<summary>Teilnehmerleiste</summary>' ) !== false, 'Mobile styles must be grouped into collapsible categories.' );
check_ui( strpos( $mobile_fields, '<fieldset class="psource-chat-mobile-style-settings">' ) !== false && strpos( $mobile_fields, '<details class="psource-chat-ui-style-category">' ) !== false && strpos( $mobile_fields, '<td class="chat-label-column">' ) !== false && strpos( $mobile_fields, '<td class="chat-value-column">' ) !== false, 'Mobile settings must use the same category and dashboard field layout as other styles.' );
check_ui( strpos( $mobile_fields, 'Einstellungen anzeigen' ) !== false && strpos( $mobile_fields, 'Einstellungen ausblenden' ) !== false, 'The mobile settings must communicate that their sections can be opened and closed.' );
check_ui( substr_count( $mobile_fields, 'name="mobile[' ) === count( PSource_Chat_Mobile_Styles::fields() ), 'Every mobile field must appear once after grouping.' );
check_ui( strpos( $mobile_fields, 'class="pickcolor_input psource-chat-optional-color" id="mobile-box_background_color" name="mobile[box_background_color]" value="#12345680"' ) !== false, 'Mobile color controls must preserve transparent values and inheritance.' );
ob_start();
PSource_Chat_Mobile_Styles::render_fields( 'widget[mobile]', 'widget-mobile', array(), $fonts, 'Mobile Styles', '', false );
$mobile_widget_fields = ob_get_clean();
check_ui( strpos( $mobile_widget_fields, '<table' ) === false && strpos( $mobile_widget_fields, 'name="widget[mobile][box_background_color]"' ) !== false, 'Widget mobile styles must retain their compact layout and field names.' );
$styles = array(
	'ui_header_icon_color' => '#123456',
	'ui_menu_background' => '#234',
	'ui_menu_color' => '#345678',
	'ui_menu_icon_color' => '#456789',
	'ui_menu_hover_background' => '#567890',
	'ui_menu_hover_color' => '#678901',
	'ui_menu_font' => 'Arial',
	'ui_menu_size' => '18px',
	'ui_toolbar_color' => '#789012',
	'ui_toolbar_hover_background' => '#890123',
);
check_ui( PSource_Chat_UI_Styles::valid( $styles, $fonts ), 'Valid styles rejected.' );
foreach ( array(
	array( 'ui_menu_color' => 'red;display:none' ),
	array( 'ui_menu_font' => 'Arial;}' ),
	array( 'ui_menu_size' => '999px' ),
	array( 'ui_toolbar_color' => array( '#fff' ) ),
	array( 'ui_menu_size' => null ),
	array( 'ui_menu_color' => '#1234' ),
	array( 'ui_menu_color' => '#123456800' ),
) as $invalid ) {
	check_ui( ! PSource_Chat_UI_Styles::valid( $invalid, $fonts ), 'Unsafe style accepted.' );
}
$css = PSource_Chat_UI_Styles::css( $styles, $fonts, '#chat-one' );
check_ui( strpos( $css, '#chat-one ul.psource-chat-actions-menu ul.psource-chat-actions-settings-menu li a{font-size:18px !important;}' ) !== false, 'Dropdown font size is not scoped.' );
check_ui( strpos( $css, 'font-family:Arial, sans-serif !important' ) !== false, 'Selected font was not emitted.' );
check_ui( strpos( $css, 'button.psource-chat-markup-button{color:#789012 !important;}' ) !== false, 'Formatting toolbar color missing.' );
check_ui( strpos( $css, 'button.psource-chat-markup-button:hover{background-color:#890123 !important;}' ) !== false, 'Formatting toolbar hover missing.' );
$theme = PSource_Chat_UI_Styles::css( array( 'ui_menu_font' => 'theme', 'ui_menu_size' => 'theme' ), $fonts, '#chat-two' );
check_ui( strpos( $theme, '--psource-chat-theme-font' ) !== false && strpos( $theme, '--psource-chat-theme-size' ) !== false, 'Theme typography missing.' );
check_ui( PSource_Chat_UI_Styles::css( array( 'ui_menu_color' => '' ), $fonts, '#chat-one' ) === '', 'Empty styles must preserve defaults.' );
$extra = array( 'ui_list_gap' => '0', 'ui_participant_background' => '#123456', 'ui_participant_size' => '14px' );
check_ui( PSource_Chat_UI_Styles::valid( $extra, $fonts ), 'Valid participant presentation settings must be accepted.' );
$extra_css = PSource_Chat_UI_Styles::css( $extra, $fonts, '#chat-one' );
check_ui( PSource_Chat_UI_Styles::valid( array( 'ui_participant_background' => '#12345680' ), $fonts ), 'Transparent colors must be accepted.' );
check_ui( strpos( PSource_Chat_UI_Styles::css( array( 'ui_participant_background' => '#12345600' ), $fonts, '#chat-one' ), 'background-color:#12345600 !important' ) !== false, 'Fully transparent colors must reach the chat CSS.' );
check_ui( strpos( $extra_css, '#chat-one .psource-chat-module-users-list ul{gap:0 !important;}' ) !== false, 'Zero spacing must remain configurable.' );
check_ui( strpos( $extra_css, '#chat-one .psource-chat-participant-options{background-color:#123456 !important;}' ) !== false, 'Participant menu colors must be scoped to the chat.' );
check_ui( strpos( $extra_css, '#chat-one .psource-chat-participant-options select{font-size:14px !important;}' ) !== false, 'Participant menu typography must include the status selector.' );
$avatar_css = PSource_Chat_UI_Styles::css( array( 'ui_list_avatar_size' => '28px' ), $fonts, '#chat-one' );
check_ui( strpos( $avatar_css, 'img{width:28px !important;}' ) !== false && strpos( $avatar_css, 'img{height:28px !important;}' ) !== false && strpos( $avatar_css, 'li.psource-chat-user-avatar-only > a{height:28px !important;}' ) !== false, 'Participant avatar dimensions and their click target must scale together.' );
$media_css = PSource_Chat_UI_Styles::css( array( 'ui_attachment_background' => '#abc', 'ui_link_preview_text' => '#123456', 'ui_login_input_radius' => '0' ), $fonts, '#chat-one' );
check_ui( strpos( $media_css, '#chat-one .psource-chat-file-attachment:not(.uploading):not(.upload-success):not(.upload-error){background-color:#abc !important;}' ) !== false, 'Attachment styling must preserve upload status indications.' );
check_ui( strpos( $media_css, '#chat-one .psource-chat-link-description,#chat-one .psource-chat-link-site{color:#123456 !important;}' ) !== false, 'Link preview text must be scoped to the chat.' );
check_ui( strpos( $media_css, '#chat-one .psource-chat-login-name,#chat-one .psource-chat-login-email{border-radius:0 !important;}' ) !== false, 'Guest input styling must be scoped to the chat.' );
$emoji_css = PSource_Chat_UI_Styles::css( array( 'ui_emoji_background' => '#abc', 'ui_emoji_radius' => '0' ), $fonts, '#chat-one' );
check_ui( strpos( $emoji_css, '#chat-one{--psource-chat-emoji-background:#abc !important;}' ) !== false && strpos( $emoji_css, '#chat-one{--psource-chat-emoji-radius:0 !important;}' ) !== false, 'Emoji overlay styles must be stored on the originating chat.' );
check_ui( ! PSource_Chat_UI_Styles::valid( array( 'ui_list_gap' => '1px;display:none' ), $fonts ), 'Unsafe spacing must be rejected.' );
check_ui( ! PSource_Chat_UI_Styles::valid( array( 'ui_list_gap' => '201px' ), $fonts ), 'Oversized spacing must be rejected.' );
$inherited = PSource_Chat_UI_Styles::inherit( array( 'ui_participant_background' => '', 'ui_list_gap' => '0' ), array( 'ui_participant_background' => '#abc', 'ui_list_gap' => '4px' ) );
check_ui( $inherited['ui_participant_background'] === '#abc' && $inherited['ui_list_gap'] === '0', 'Global styles must be inherited only when no chat override is set.' );
$color_defaults = PSource_Chat_UI_Styles::inherited_colors(
	array( 'ui_header_background' => '#12345680', 'ui_menu_color' => '#abc', 'ui_list_background' => '' ),
	array( 'box_border_color' => '#ffffff', 'users_list_background_color' => '#456789', 'users_list_header_color' => 'invalid' )
);
check_ui( $color_defaults['ui_header_background'] === '#12345680' && $color_defaults['ui_list_background'] === '#456789' && $color_defaults['ui_menu_color'] === '#abc', 'Inherited color hints must follow global and legacy chat precedence.' );
check_ui( ! isset( $color_defaults['ui_list_header_color'] ), 'Invalid inherited colors must not be displayed.' );
ob_start();
PSource_Chat_UI_Styles::render_fields( array(), $fonts, 'chat', 'chat_', true, $color_defaults );
$inherited_fields = ob_get_clean();
check_ui( strpos( $inherited_fields, 'name="chat[ui_header_background]" value="" placeholder="#ffffff" data-inherited-color="#12345680"' ) !== false, 'An inherited color must not become a saved override.' );
$widget_defaults = PSource_Chat_UI_Styles::inherit( array( 'ui_menu_color' => '#abcdef' ), array( 'ui_menu_color' => '#123456' ) );
check_ui( PSource_Chat_UI_Styles::inherited_colors( $widget_defaults, array() )['ui_menu_color'] === '#abcdef', 'Widget chat colors must take precedence over global colors.' );
$preview = PSource_Chat_UI_Styles::color_preview( array( 'ui_menu_color' => '#abc' ), $fonts, array( 'box_text_color' => '#123456', 'box_background_color' => 'bad;}' ), 'site' );
check_ui( $preview['colors']['box_text_color'] === '#123456' && ! isset( $preview['colors']['box_background_color'] ), 'Preview settings must only include valid chat colors.' );
check_ui( strpos( $preview['styles'], '#psource-chat-color-preview ul.psource-chat-actions-menu' ) !== false && strpos( $preview['styles'], 'color:#abc !important' ) !== false, 'Preview must use the actual scoped UI style rules.' );
ob_start();
PSource_Chat_UI_Styles::render_fields( array(), $fonts, 'chat', 'chat_', true, array(), $preview );
$preview_fields = ob_get_clean();
check_ui( strpos( $preview_fields, 'data-color-preview=' ) !== false && strpos( $preview_fields, 'data-preview-key="ui_message_background" data-preview-selector=".psource-chat-row-content p.psource-chat-message" data-preview-property="background-color"' ) !== false, 'Chat color previews must provide their source CSS selectors without saving overrides.' );

$psource_chat = new class extends PSOURCE_Chat {
	public function __construct() { $this->_chat_options_defaults['fonts_list'] = array( 'Arial' => 'Arial, sans-serif' ); }
};
$widget = ( new ReflectionClass( 'PSOURCEChatWidget' ) )->newInstanceWithoutConstructor();
$saved = $widget->update( array( 'ui' => array( 'ui_menu_color' => '#123456', 'ui_menu_font' => 'theme' ) ), array() );
check_ui( $saved['ui_menu_color'] === '#123456' && $saved['ui_menu_font'] === 'theme', 'Widget styles were not saved.' );
$transparent_saved = $widget->update( array( 'ui' => array( 'ui_menu_color' => '#12345680' ), 'mobile_styles' => array( 'box_background_color' => '#abcdef00' ) ), array() );
check_ui( $transparent_saved['ui_menu_color'] === '#12345680' && $transparent_saved['mobile_styles']['box_background_color'] === '#abcdef00', 'Widget colors must retain their opacity in regular and mobile styles.' );
$zero_saved = $widget->update( array( 'ui' => array( 'ui_list_gap' => '0' ) ), array() );
check_ui( isset( $zero_saved['ui_list_gap'] ) && $zero_saved['ui_list_gap'] === '0', 'A zero widget spacing must not be treated as an inherited value.' );
$saved = $widget->update( array( 'ui' => array( 'ui_menu_color' => '', 'ui_menu_font' => '' ) ), $saved );
check_ui( ! isset( $saved['ui_menu_color'], $saved['ui_menu_font'] ), 'Empty widget fields must inherit.' );
try {
	$widget->update( array( 'ui' => array( 'ui_menu_color' => 'bad' ) ), array() );
	throw new RuntimeException( 'Invalid widget styles were saved.' );
} catch ( RuntimeException $error ) {
	check_ui( strpos( $error->getMessage(), 'ungültig' ) !== false, 'Invalid widget styles must report an error.' );
}
echo "UI style tests passed.\n";
