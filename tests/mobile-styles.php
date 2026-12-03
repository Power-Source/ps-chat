<?php
/** Run with: php tests/mobile-styles.php [1.7.2|1.8] */
define( 'ABSPATH', __DIR__ . '/' );
function __( $text, $domain = '' ) { return $text; }
function esc_html__( $text, $domain = '' ) { return $text; }
function esc_attr( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function add_action() {}
function wp_verify_nonce( $nonce, $action ) { return $nonce === 'valid'; }
function wp_die( $message, $title = '', $args = array() ) { throw new RuntimeException( $message ); }
function bp_is_group_admin_screen( $slug ) { return true; }
function bp_core_add_message( $message, $type = '' ) { $GLOBALS['notice'] = $type; }
function groups_update_groupmeta( $id, $key, $value ) { $GLOBALS['group_meta'][ $key ] = $value; }
function groups_is_user_mod( $user, $group ) { return true; }
function groups_is_user_admin( $user, $group ) { return false; }
function is_super_admin() { return false; }
function is_admin() { return false; }
function is_network_admin() { return false; }
function bp_get_group_permalink( $group ) { return '/group/'; }
function bp_core_redirect( $url ) {}
class WP_Widget {}
class BP_Group_Extension {
	public $slug;
}
require dirname( __DIR__ ) . '/includes/class-psource-chat.php';
require dirname( __DIR__ ) . '/lib/psource_chat_widget.php';

function check_mobile( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$psource_chat = new class extends PSOURCE_Chat {
	public function __construct() {
		$this->_chat_options_defaults['fonts_list'] = array( 'Arial' => 'Arial, sans-serif' );
	}
};
$styles = array( 'box_width' => '250px', 'box_header_height' => '28px', 'box_border_color' => '#12345680' );
$widget = ( new ReflectionClass( 'PSOURCEChatWidget' ) )->newInstanceWithoutConstructor();
$widget_push = $widget->update( array( 'push_instance' => 'disabled' ), array() );
check_mobile( $widget_push['push_instance'] === 'disabled', 'Widget-specific push settings must be stored.' );
try {
	$widget->update( array( 'push_instance' => 'invalid' ), $widget_push );
	throw new RuntimeException( 'Invalid widget push setting was accepted.' );
} catch ( RuntimeException $error ) {
	check_mobile( strpos( $error->getMessage(), 'ungültig' ) !== false, 'Invalid widget push settings must cause a visible error.' );
}
$saved = $widget->update( array( 'mobile_styles' => $styles, 'mobile_toolbar_height' => '25' ), array() );
check_mobile( $saved['mobile_styles'] === $styles && $saved['mobile_toolbar_height'] === 25, 'Widget instance overrides must be stored.' );
$cleared = $widget->update( array( 'mobile_styles' => array( 'box_width' => '', 'box_header_height' => '28px' ) ), $saved );
check_mobile( $cleared['mobile_styles'] === array( 'box_header_height' => '28px' ), 'Empty widget fields must inherit the widget defaults.' );
$saved = $widget->update( array( 'mobile_toolbar_height' => '' ), $saved );
check_mobile( ! isset( $saved['mobile_toolbar_height'] ), 'An empty widget toolbar height must inherit its default.' );
try {
	$widget->update( array( 'mobile_styles' => array( 'box_width' => '1px;display:none' ) ), $saved );
	throw new RuntimeException( 'Invalid widget styles were accepted.' );
} catch ( RuntimeException $error ) {
	check_mobile( strpos( $error->getMessage(), 'ungültig' ) !== false, 'Invalid widget styles must cause a visible error.' );
}

$version = isset( $argv[1] ) ? $argv[1] : '1.8';
check_mobile( in_array( $version, array( '1.7.2', '1.8' ), true ), 'Unknown group integration.' );
require dirname( __DIR__ ) . '/lib/buddypress/wpmudec_chat_buddypress_group_' . $version . '.php';
$group = ( new ReflectionClass( 'PSOURCE_Chat_BuddyPress' ) )->newInstanceWithoutConstructor();
if ( $version === '1.7.2' ) {
	$group->slug = 'chat';
	$group->settings_slug = 'psource_chat_bp_group';
}
$bp = (object) array( 'groups' => (object) array( 'current_group' => (object) array( 'id' => 3 ) ), 'loggedin_user' => (object) array( 'id' => 9 ) );
$wpdb = (object) array( 'blogid' => 1 );
$GLOBALS['group_meta'] = array();
$_POST = array( 'psource_chat_settings_save_wpnonce' => 'valid', 'chat' => array( 'mobile_styles' => $styles, 'users_list_context_actions' => array( 'wordpress' => array( 'invite', 'status', 'invalid' ), 'public_user' => array( 'invite', 'ban', 'status' ) ) ) );
if ( $version === '1.7.2' ) {
	$group->edit_screen_save();
} else {
	$group->settings_screen_save();
}
check_mobile( $GLOBALS['group_meta']['psource_chat_bp_group']['mobile_styles'] === $styles, 'Group styles must be saved with the group.' );
check_mobile( $GLOBALS['group_meta']['psource_chat_bp_group']['users_list_context_actions'] === array( 'wordpress' => array( 'invite', 'status' ), 'public_user' => array( 'ban' ) ), 'Group context actions must be restricted to valid options.' );
$_POST['chat']['mobile_styles']['box_border_color'] = '#123456; color:red';
$GLOBALS['group_meta'] = array();
if ( $version === '1.7.2' ) {
	$group->edit_screen_save();
} else {
	$group->settings_screen_save();
}
check_mobile( $GLOBALS['notice'] === 'error' && ! $GLOBALS['group_meta'], 'Invalid group styles must not alter group metadata.' );
echo "Mobile style checks passed for group integration $version.\n";
