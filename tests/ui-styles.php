<?php
/** Run with: php tests/ui-styles.php */
define( 'ABSPATH', __DIR__ . '/' );
function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return $text; }
function add_action() {}
function is_network_admin() { return false; }
function wp_die( $message, $title = '', $args = array() ) { throw new RuntimeException( $message ); }
class WP_Widget {}
require dirname( __DIR__ ) . '/includes/class-psource-chat.php';
require dirname( __DIR__ ) . '/lib/psource_chat_widget.php';

function check_ui( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$fonts = array( 'Arial' => 'Arial, sans-serif' );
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

$psource_chat = new class extends PSOURCE_Chat {
	public function __construct() { $this->_chat_options_defaults['fonts_list'] = array( 'Arial' => 'Arial, sans-serif' ); }
};
$widget = ( new ReflectionClass( 'PSOURCEChatWidget' ) )->newInstanceWithoutConstructor();
$saved = $widget->update( array( 'ui' => array( 'ui_menu_color' => '#123456', 'ui_menu_font' => 'theme' ) ), array() );
check_ui( $saved['ui_menu_color'] === '#123456' && $saved['ui_menu_font'] === 'theme', 'Widget styles were not saved.' );
$saved = $widget->update( array( 'ui' => array( 'ui_menu_color' => '', 'ui_menu_font' => '' ) ), $saved );
check_ui( ! isset( $saved['ui_menu_color'], $saved['ui_menu_font'] ), 'Empty widget fields must inherit.' );
try {
	$widget->update( array( 'ui' => array( 'ui_menu_color' => 'bad' ) ), array() );
	throw new RuntimeException( 'Invalid widget styles were saved.' );
} catch ( RuntimeException $error ) {
	check_ui( strpos( $error->getMessage(), 'ungültig' ) !== false, 'Invalid widget styles must report an error.' );
}
echo "UI style tests passed.\n";
