<?php
/** Run with: php tests/push-integration.php */
define( 'ABSPATH', __DIR__ . '/' );
define( 'PS_UPDATE_MANAGER_BASENAME', 'ps-update-manager/ps-update-manager.php' );
class WP_Error {
	private $code;
	public function __construct( $code ) { $this->code = $code; }
	public function get_error_code() { return $this->code; }
}
class WP_Embed {}
class PSOURCE_Chat {
	public $_chat_options = array(
		'site' => array( 'login_options' => array( 'subscriber' ) ),
		'page' => array( 'login_options' => array( 'subscriber' ) ),
		'widget' => array( 'login_options' => array( 'subscriber' ) ),
	);
	public $_chat_options_defaults = array( 'dashboard' => array( 'login_options' => array( 'subscriber' ), 'dashboard_widget' => 'disabled' ) );
	public static function tablename( $name ) { return 'wp_chat_' . $name; }
	public function get_option( $key, $section ) { return $key === 'bottom_corner' ? 'enabled' : ''; }
	public function chat_session_get_blocked_user_rows( $session ) { return $GLOBALS['blocked_users']; }
	public function chat_session_get_blocked_ip_rows( $session ) { return $GLOBALS['blocked_ips']; }
}
class PSource_Chat_System {
	public static function is_system_session( $id ) { return strpos( $id, 'private-ps-system-' ) === 0; }
}
class PSource_Chat_Sanctions {
	public static function hidden_targets() { return array(); }
	public static function message_hidden( $row, $hidden ) { return $GLOBALS['hidden']; }
}
class PSource_Chat_Push_Access {
	public static function allowed( $user, $session, $event = 'message' ) { return $GLOBALS['request_access']; }
	public static function background_allowed( $user, $session, $event = 'message' ) { return $GLOBALS['background_access']; }
}
class Push_Integration_DB {
	public $last_error = '';
	public $posts = 'wp_posts';
	public function prepare( $query, ...$args ) { return array( $query, $args ); }
	public function get_col( $query ) { return array_keys( $GLOBALS['posts'] ); }
	public function get_results( $query ) { return $GLOBALS['invites']; }
	public function get_row( $query ) {
		list( $id, $blog, $chat, $type ) = $query[1];
		$row = isset( $GLOBALS['rows'][$id] ) ? $GLOBALS['rows'][$id] : null;
		return $row && $row->blog_id === $blog && $row->chat_id === $chat && $row->session_type === $type && $row->deleted === 'no' && $row->archived === 'no' ? $row : null;
	}
}
function __( $text, $domain = '' ) { return $text; }
function plugin_basename( $file ) { return 'ps-chat/psource-chat.php'; }
function get_option( $key, $default = false ) { return $GLOBALS['options'][$key] ?? $default; }
function get_current_blog_id() { return $GLOBALS['blog']; }
function get_current_network_id() { return 1; }
function get_main_site_id( $network_id = null ) { return 1; }
function get_site( $id ) { return (object) array( 'site_id' => $id === 3 ? 2 : 1, 'deleted' => 0, 'archived' => 0, 'spam' => 0 ); }
function switch_to_blog( $id ) { $GLOBALS['previous_blog'] = $GLOBALS['blog']; $GLOBALS['blog'] = $id; }
function restore_current_blog() { $GLOBALS['blog'] = $GLOBALS['previous_blog']; }
function wp_schedule_single_event( $time, $hook, $args ) { $GLOBALS['scheduled'][] = array( $GLOBALS['blog'], $hook, $args ); return true; }
function is_multisite() { return $GLOBALS['multisite']; }
function get_site_option( $key, $default = false ) { return $GLOBALS['network_options'][$key] ?? $default; }
function get_current_user_id() { return $GLOBALS['user']; }
function get_userdata( $user ) { return $user > 0 ? (object) array( 'ID' => $user ) : false; }
function wp_json_encode( $value ) { return json_encode( $value ); }
function add_query_arg( $key, $value, $url ) { return $url . '?' . $key . '=' . rawurlencode( $value ); }
function wp_parse_args( $args, $defaults ) { return array_merge( $defaults, $args ); }
function get_post( $id ) { return $GLOBALS['posts'][ is_object( $id ) ? $id->ID : $id ] ?? null; }
function get_the_title( $post ) { return $post->post_title; }
function get_permalink( $post ) { return 'https://example.test/post/' . ( is_object( $post ) ? $post->ID : $post ); }
function url_to_postid( $url ) { return preg_match( '~/post/([0-9]+)$~', $url, $match ) ? (int) $match[1] : 0; }
function get_shortcode_regex( $tags ) { return '\[(\[?)(chat)([^\]]*)(\])()(\]?)'; }
function shortcode_parse_atts( $value ) {
	preg_match_all( '/([a-z_]+)="([^"]*)"/', $value, $matches, PREG_SET_ORDER );
	$result = array();
	foreach ( $matches as $match ) $result[$match[1]] = $match[2];
	return $result;
}
function wp_get_sidebars_widgets() { return $GLOBALS['sidebars']; }
function has_filter( $name ) { return in_array( $name, $GLOBALS['widget_filters'], true ); }
function user_can( $id, $cap, ...$args ) { return ! empty( $GLOBALS['capabilities'][$cap] ); }
function get_user_meta( $id, $key, $single ) { return $GLOBALS['user_meta']; }
function admin_url( $path ) { return 'https://example.test/wp-admin/' . $path; }
function network_admin_url( $path ) { return 'https://example.test/wp-admin/network/' . $path; }
function groups_get_user_groups( $user ) { return array( 'groups' => array( 5 ) ); }
function groups_get_groupmeta( $id, $key, $single = false ) { return $key === 'psource_chat_bp_group_enable' ? $GLOBALS['group_enabled'] : $GLOBALS['group_settings']; }
function groups_get_group( $args ) { return (object) array( 'id' => $args['group_id'], 'name' => 'Testgruppe' ); }
function bp_get_group_permalink( $group ) { return 'https://example.test/groups/test/'; }
function trailingslashit( $url ) { return rtrim( $url, '/' ) . '/'; }
function is_wp_error( $value ) { return $value instanceof WP_Error; }
function maybe_unserialize( $value ) { return unserialize( $value ); }
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function apply_filters( $name, $value, ...$args ) { return $value; }
function home_url( $path ) { return 'https://example.test' . $path; }
function psource_push_management_register_channel( $id, $args ) {
	if ( isset( $GLOBALS['channels'][$id] ) ) return new WP_Error( 'duplicate' );
	$GLOBALS['channels'][$id] = $args;
	return true;
}
function psource_push_management_subscribers( $channel ) {
	PSource_Chat_Push::resolve( $channel );
	return $GLOBALS['subscribers'][$channel] ?? array();
}
function psource_push_management_subscription_sites( $channel ) { return array( 1, 2, 3 ); }
function psource_push_management_send( $channel, $user, $context ) {
	PSource_Chat_Push::resolve( $channel );
	if ( ! isset( $GLOBALS['channels'][$channel] ) || ! call_user_func( $GLOBALS['channels'][$channel]['authorize'], $user, $context, 'send' ) ) return new WP_Error( 'push_forbidden' );
	$GLOBALS['queued'][] = array( $channel, $user, $context );
	return 1;
}
require dirname( __DIR__ ) . '/includes/class-psource-chat-push.php';
function push_integration_check( $condition, $message ) { if ( ! $condition ) throw new RuntimeException( $message ); }
$GLOBALS['wpdb'] = new Push_Integration_DB();
$GLOBALS['psource_chat'] = new PSOURCE_Chat();
$GLOBALS['options'] = array( 'psource-chat-global' => array( 'push_private' => 'enabled', 'push_site' => 'enabled', 'push_group' => 'enabled' ) );
$GLOBALS['posts'] = array();
$GLOBALS['sidebars'] = array();
$GLOBALS['widget_filters'] = array();
$GLOBALS['wp_registered_sidebars'] = array();
$GLOBALS['capabilities'] = array( 'read' => true, 'read_post' => true, 'manage_network' => true );
$GLOBALS['user_meta'] = array();
$GLOBALS['user'] = 7;
$GLOBALS['blog'] = 1;
$GLOBALS['scheduled'] = array();
$GLOBALS['multisite'] = false;
$GLOBALS['network_options'] = array();
$GLOBALS['request_access'] = true;
$GLOBALS['background_access'] = true;
$GLOBALS['blocked_users'] = array();
$GLOBALS['blocked_ips'] = array();
$GLOBALS['hidden'] = false;
$GLOBALS['group_enabled'] = 'yes';
$GLOBALS['group_settings'] = array();
$GLOBALS['channels'] = array();
$GLOBALS['queued'] = array();
$chat_id = 'private-123456789';
$channel = PSource_Chat_Push::PRIVATE_PREFIX . bin2hex( $chat_id );
$GLOBALS['invites'] = array( (object) array( 'chat_id' => $chat_id, 'message' => serialize( array( 'invite-status' => 'accepted' ) ) ) );
$GLOBALS['subscribers'] = array( $channel => array( 7, 8 ), PSource_Chat_Push::SITE => array( 7 ) );
$GLOBALS['rows'] = array(
	10 => (object) array( 'id' => 10, 'blog_id' => 0, 'chat_id' => $chat_id, 'session_type' => 'private', 'deleted' => 'no', 'archived' => 'no', 'timestamp' => '2026-01-01 00:00:00', 'auth_hash' => md5( '8' ), 'user_type' => 'wordpress', 'message' => '<b>Hallo</b>' ),
	11 => (object) array( 'id' => 11, 'blog_id' => 0, 'chat_id' => $chat_id, 'session_type' => 'invite', 'deleted' => 'no', 'archived' => 'no', 'timestamp' => '2026-01-01 00:00:00', 'auth_hash' => md5( '7' ), 'user_type' => 'wordpress', 'message' => '' ),
	12 => (object) array( 'id' => 12, 'blog_id' => 1, 'chat_id' => 'bottom_corner', 'session_type' => 'site', 'deleted' => 'no', 'archived' => 'no', 'timestamp' => '2026-01-01 00:00:00', 'auth_hash' => md5( '8' ), 'user_type' => 'wordpress', 'message' => 'Website' ),
	13 => (object) array( 'id' => 13, 'blog_id' => 1, 'chat_id' => 'bp-group-5', 'session_type' => 'bp-group', 'deleted' => 'no', 'archived' => 'no', 'timestamp' => '2026-01-01 00:00:00', 'auth_hash' => md5( '8' ), 'user_type' => 'wordpress', 'message' => 'Gruppe' ),
	14 => (object) array( 'id' => 14, 'blog_id' => 1, 'chat_id' => 'page-42', 'session_type' => 'page', 'deleted' => 'no', 'archived' => 'no', 'timestamp' => '2026-01-01 00:00:00', 'auth_hash' => md5( '8' ), 'user_type' => 'wordpress', 'message' => 'Seite' ),
	15 => (object) array( 'id' => 15, 'blog_id' => 1, 'chat_id' => 'psourcechatwidget-2', 'session_type' => 'widget', 'deleted' => 'no', 'archived' => 'no', 'timestamp' => '2026-01-01 00:00:00', 'auth_hash' => md5( '8' ), 'user_type' => 'wordpress', 'message' => 'Widget' ),
	16 => (object) array( 'id' => 16, 'blog_id' => 1, 'chat_id' => 'dashboard-1', 'session_type' => 'dashboard', 'deleted' => 'no', 'archived' => 'no', 'timestamp' => '2026-01-01 00:00:00', 'auth_hash' => md5( '8' ), 'user_type' => 'wordpress', 'message' => 'Dashboard' ),
	17 => (object) array( 'id' => 17, 'blog_id' => 0, 'chat_id' => 'dashboard-0', 'session_type' => 'dashboard', 'deleted' => 'no', 'archived' => 'no', 'timestamp' => '2026-01-01 00:00:00', 'auth_hash' => md5( '8' ), 'user_type' => 'wordpress', 'message' => 'Netzwerk-Dashboard' ),
);
PSource_Chat_Push::register_fixed_channels();
PSource_Chat_Push::discover( 7 );
push_integration_check( isset( $GLOBALS['channels'][$channel] ), 'Accepted private conversations must be discoverable.' );
push_integration_check( $GLOBALS['channels'][PSource_Chat_Push::SITE]['scope'] === 'site', 'Site chat must use site scope.' );
push_integration_check( $GLOBALS['channels'][PSource_Chat_Push::INVITATIONS]['scope'] === 'network'
	&& $GLOBALS['channels'][PSource_Chat_Push::NETWORK_SITE]['scope'] === 'network'
	&& $GLOBALS['channels'][PSource_Chat_Push::NETWORK_DASHBOARD]['scope'] === 'network'
	&& $GLOBALS['channels'][$channel]['scope'] === 'network', 'Shared chats and invitations must use network scope.' );
push_integration_check( isset( $GLOBALS['channels']['ps-chat-group-5'] ), 'Joined group conversations must be discoverable.' );
PSource_Chat_Push::message_saved( 10, array( 'session_type' => 'private', 'id' => $chat_id, 'blog_id' => 0 ), md5( '8' ), 'wordpress', array() );
push_integration_check( $GLOBALS['queued'] === array( array( $channel, 7, array( 'id' => 10 ) ) ), 'Private messages must notify subscribers other than their author.' );
$context = array( 'id' => 10 );
$provider = $GLOBALS['channels'][$channel];
push_integration_check( $provider['authorize']( 7, $context, 'display' ) && $provider['render']( 7, $context )['body'] === 'Hallo', 'Authorized recipients can render the saved message.' );
push_integration_check( $provider['render']( 7, $context )['url'] === 'https://example.test/?psource_chat_open=private-123456789', 'Private notifications must link to the specific conversation.' );
$GLOBALS['multisite'] = true;
$GLOBALS['network_options'] = array( 'active_sitewide_plugins' => array( 'ps-chat/psource-chat.php' => 1 ), 'psource-chat-global' => array( 'push_network' => 'enabled', 'push_site_override' => 'disabled', 'push_private' => 'disabled' ) );
push_integration_check( ! $provider['authorize']( 7, $context, 'display' ), 'Locked network settings must override site settings.' );
$GLOBALS['network_options']['psource-chat-global']['push_site_override'] = 'enabled';
push_integration_check( $provider['authorize']( 7, $context, 'display' ), 'Network-authorized site settings must apply.' );
$GLOBALS['network_options']['psource-chat-global']['push_network'] = 'disabled';
push_integration_check( ! $provider['authorize']( 7, $context, 'display' ), 'The network master switch must suppress site overrides.' );
$GLOBALS['multisite'] = false;
$GLOBALS['request_access'] = false;
push_integration_check( ! $provider['authorize']( 7, $context, 'display' ), 'Revoked recipient access must suppress display.' );
$GLOBALS['request_access'] = true;
$GLOBALS['background_access'] = false;
$GLOBALS['queued'] = array();
PSource_Chat_Push::message_saved( 10, array( 'session_type' => 'private', 'id' => $chat_id, 'blog_id' => 0 ), md5( '8' ), 'wordpress', array() );
push_integration_check( $GLOBALS['queued'] === array(), 'Unverifiable background access must suppress signals.' );
$GLOBALS['background_access'] = true;
$GLOBALS['hidden'] = true;
PSource_Chat_Push::message_saved( 10, array( 'session_type' => 'private', 'id' => $chat_id, 'blog_id' => 0 ), md5( '8' ), 'wordpress', array() );
push_integration_check( $GLOBALS['queued'] === array(), 'Hidden messages must not trigger signals.' );
$GLOBALS['hidden'] = false;
$GLOBALS['queued'] = array();
PSource_Chat_Push::message_saved( 12, array( 'session_type' => 'site', 'id' => 'bottom_corner', 'blog_id' => 1 ), md5( '8' ), 'wordpress', array( 'login_options' => array( 'subscriber' ) ) );
push_integration_check( count( $GLOBALS['queued'] ) === 1, 'The site channel must notify its subscribers.' );
$site_event = $GLOBALS['queued'][0][2];
$GLOBALS['psource_chat']->_chat_options['site']['login_options'] = array( 'editor' );
push_integration_check( ! $GLOBALS['channels'][PSource_Chat_Push::SITE]['authorize']( 7, $site_event, 'display' ), 'Changed site roles invalidate a pending notification.' );
$GLOBALS['psource_chat']->_chat_options['site']['login_options'] = array( 'subscriber' );
$GLOBALS['queued'] = array();
$GLOBALS['subscribers']['ps-chat-group-5'] = array( 7 );
PSource_Chat_Push::message_saved( 13, array( 'session_type' => 'bp-group', 'id' => 'bp-group-5', 'blog_id' => 1 ), md5( '8' ), 'wordpress', array() );
push_integration_check( count( $GLOBALS['queued'] ) === 1, 'The group channel must notify its subscribers.' );
$group_provider = $GLOBALS['channels']['ps-chat-group-5'];
push_integration_check( $group_provider['render']( 7, array( 'id' => 13 ) )['url'] === 'https://example.test/groups/test/', 'Group notifications must link to their group.' );
$GLOBALS['group_settings']['push_group_instance'] = 'disabled';
push_integration_check( ! $group_provider['authorize']( 7, array( 'id' => 13 ), 'display' ), 'A group administrator can disable push for an individual group.' );
$GLOBALS['group_settings']['push_group_instance'] = 'enabled';
$GLOBALS['options']['psource-chat-global']['push_group'] = 'disabled';
push_integration_check( ! $group_provider['authorize']( 7, array( 'id' => 13 ), 'display' ), 'Group settings cannot override the site-wide push switch.' );
$GLOBALS['options']['psource-chat-global']['push_group'] = 'enabled';
$GLOBALS['group_enabled'] = 'no';
push_integration_check( ! $group_provider['authorize']( 7, array( 'id' => 13 ), 'display' ), 'Disabling a group chat must revoke pending notifications.' );
$GLOBALS['group_enabled'] = 'yes';
$GLOBALS['options']['psource-chat-global'] += array( 'push_page' => 'enabled', 'push_widget' => 'enabled', 'push_dashboard' => 'enabled' );
$GLOBALS['options']['widget_psourcechatwidget'] = array( 2 => array( 'box_title' => 'Seitenleiste' ) );
$GLOBALS['options']['psource-chat-dashboard'] = array( 'dashboard_widget' => 'enabled', 'login_options' => array( 'subscriber' ) );
$GLOBALS['posts'][42] = (object) array( 'ID' => 42, 'post_type' => 'page', 'post_status' => 'publish', 'post_password' => '', 'post_title' => 'Beispiel', 'post_content' => '[chat]' );
$GLOBALS['sidebars'] = array( 'sidebar-1' => array( 'psourcechatwidget-2' ) );
$GLOBALS['wp_registered_sidebars'] = array( 'sidebar-1' => array() );
$page_channel = PSource_Chat_Push::PAGE_PREFIX . '42-' . bin2hex( 'page-42' );
$widget_channel = PSource_Chat_Push::WIDGET_PREFIX . '2';
PSource_Chat_Push::discover( 7 );
push_integration_check( isset( $GLOBALS['channels'][$page_channel], $GLOBALS['channels'][$widget_channel] ), 'Published shortcode chats and active widgets must be discoverable.' );
$GLOBALS['subscribers'][$page_channel] = array( 7 );
$GLOBALS['subscribers'][$widget_channel] = array( 7 );
$GLOBALS['subscribers'][PSource_Chat_Push::DASHBOARD] = array( 7 );
$roles = array( 'login_options' => array( 'subscriber' ) );
$GLOBALS['queued'] = array();
PSource_Chat_Push::message_saved( 14, array( 'session_type' => 'page', 'id' => 'page-42', 'blog_id' => 1 ), md5( '8' ), 'wordpress', $roles + array( 'session_url' => 'https://example.test/post/42' ) );
push_integration_check( count( $GLOBALS['queued'] ) === 1 && $GLOBALS['queued'][0][0] === $page_channel, 'A saved page message must route to its post channel.' );
$page_event = $GLOBALS['queued'][0][2];
$page_provider = $GLOBALS['channels'][$page_channel];
push_integration_check( $page_provider['render']( 7, $page_event )['url'] === 'https://example.test/post/42', 'Page messages must link to the actual post.' );
$GLOBALS['posts'][42]->post_content = '[chat push_instance="disabled"]';
push_integration_check( ! $page_provider['authorize']( 7, $page_event, 'display' ), 'Disabling a post instance must revoke queued events.' );
$GLOBALS['posts'][42]->post_content = '[chat][chat]';
push_integration_check( ! $page_provider['authorize']( 7, $page_event, 'display' ), 'Ambiguous duplicate instances must not expose messages.' );
$GLOBALS['posts'][42]->post_content = '[chat login_options="editor"]';
push_integration_check( ! $page_provider['authorize']( 7, $page_event, 'display' ), 'Changed shortcode roles invalidate queued events.' );
$GLOBALS['posts'][42]->post_content = '[chat]';
$GLOBALS['wp_filter']['the_content'] = (object) array( 'callbacks' => array(
	8 => array( array( 'function' => array( new WP_Embed(), 'run_shortcode' ) ) ),
	10 => array( array( 'function' => 'wpautop' ), array( 'function' => 'do_shortcode' ) ),
) );
push_integration_check( $page_provider['authorize']( 7, $page_event, 'display' ), 'Standard content filters must allow page chat push.' );
$GLOBALS['wp_filter']['the_content'] = (object) array( 'callbacks' => array( 10 => array( array( 'function' => function () {} ) ) ) );
push_integration_check( ! $page_provider['authorize']( 7, $page_event, 'display' ), 'Unknown content visibility filters must fail closed.' );
unset( $GLOBALS['wp_filter']['the_content'] );
$GLOBALS['posts'][42]->post_content = '<!-- wp:shortcode -->[chat]<!-- /wp:shortcode -->';
$GLOBALS['widget_filters'] = array( 'render_block' );
push_integration_check( ! $page_provider['authorize']( 7, $page_event, 'display' ), 'Unknown block visibility filters must fail closed.' );
$GLOBALS['widget_filters'] = array();
$GLOBALS['posts'][42]->post_content = '[chat]';
$GLOBALS['posts'][42]->post_password = 'secret';
push_integration_check( ! $page_provider['authorize']( 7, $page_event, 'display' ), 'Password-protected content must revoke queued events.' );
$GLOBALS['posts'][42]->post_password = '';
$GLOBALS['queued'] = array();
PSource_Chat_Push::message_saved( 15, array( 'session_type' => 'widget', 'id' => 'psourcechatwidget-2', 'blog_id' => 1 ), md5( '8' ), 'wordpress', $roles );
push_integration_check( count( $GLOBALS['queued'] ) === 1 && $GLOBALS['queued'][0][0] === $widget_channel, 'An active widget message must reach its own channel.' );
$widget_event = $GLOBALS['queued'][0][2];
$GLOBALS['options']['widget_psourcechatwidget'][2]['push_instance'] = 'disabled';
push_integration_check( ! $GLOBALS['channels'][$widget_channel]['authorize']( 7, $widget_event, 'display' ), 'Per-widget push can be disabled.' );
$GLOBALS['options']['widget_psourcechatwidget'][2]['push_instance'] = 'enabled';
$GLOBALS['widget_filters'] = array( 'widget_display_callback' );
push_integration_check( ! $GLOBALS['channels'][$widget_channel]['authorize']( 7, $widget_event, 'display' ), 'Unknown widget visibility filters must fail closed.' );
$GLOBALS['widget_filters'] = array();
$GLOBALS['sidebars'] = array( 'wp_inactive_widgets' => array( 'psourcechatwidget-2' ) );
push_integration_check( ! $GLOBALS['channels'][$widget_channel]['authorize']( 7, $widget_event, 'display' ), 'Removed widgets cannot produce notifications.' );
$GLOBALS['queued'] = array();
PSource_Chat_Push::message_saved( 16, array( 'session_type' => 'dashboard', 'id' => 'dashboard-1', 'blog_id' => 1 ), md5( '8' ), 'wordpress', $roles );
push_integration_check( count( $GLOBALS['queued'] ) === 1, 'An enabled dashboard chat must notify its subscribers.' );
$dashboard_event = $GLOBALS['queued'][0][2];
$dashboard = $GLOBALS['channels'][PSource_Chat_Push::DASHBOARD];
push_integration_check( $dashboard['render']( 7, $dashboard_event )['url'] === 'https://example.test/wp-admin/index.php', 'Dashboard notifications must link to the dashboard.' );
$GLOBALS['user_meta']['chat_dashboard_widget'] = 'disabled';
push_integration_check( ! $dashboard['authorize']( 7, $dashboard_event, 'display' ), 'A user who hid the dashboard chat must not receive its notifications.' );
$GLOBALS['user_meta'] = array();
$GLOBALS['widget_filters'] = array( 'psource-chat-options-defaults' );
push_integration_check( ! $dashboard['authorize']( 7, $dashboard_event, 'display' ), 'Unknown user-default filters must not be reconstructed in another user context.' );
$GLOBALS['widget_filters'] = array();
$GLOBALS['multisite'] = true;
$GLOBALS['network_options'] = array(
	'active_sitewide_plugins' => array( 'ps-chat/psource-chat.php' => 1 ),
	'psource-chat-global' => array( 'push_network' => 'enabled', 'push_site_override' => 'disabled', 'push_dashboard' => 'enabled' ),
	'psource-chat-dashboard' => array( 'dashboard_widget' => 'enabled', 'login_options' => array( 'subscriber' ) ),
);
$GLOBALS['subscribers'][PSource_Chat_Push::NETWORK_DASHBOARD] = array( 7 );
$GLOBALS['queued'] = array();
PSource_Chat_Push::message_saved( 17, array( 'session_type' => 'dashboard', 'id' => 'dashboard-0', 'blog_id' => 0 ), md5( '8' ), 'wordpress', $roles );
push_integration_check( count( $GLOBALS['queued'] ) === 1, 'A network dashboard message must use the network dashboard channel.' );
$network_dashboard = $GLOBALS['channels'][PSource_Chat_Push::NETWORK_DASHBOARD];
$network_event = $GLOBALS['queued'][0][2];
push_integration_check( $network_dashboard['render']( 7, $network_event )['url'] === 'https://example.test/wp-admin/network/index.php', 'Network dashboard notifications must link to the network dashboard.' );
$GLOBALS['capabilities']['manage_network'] = false;
push_integration_check( ! $network_dashboard['authorize']( 7, $network_event, 'display' ), 'Network dashboard access must be revoked when network administration rights are removed.' );
$GLOBALS['capabilities']['manage_network'] = true;
$GLOBALS['blog'] = 2;
push_integration_check( ! $network_dashboard['authorize']( 7, $network_event, 'display' ), 'Network dashboard subscriptions must be scoped to the main site.' );
$GLOBALS['blog'] = 1;
$GLOBALS['multisite'] = false;
$GLOBALS['queued'] = array();
PSource_Chat_Push::invitation_saved( 11, $chat_id, 7 );
push_integration_check( $GLOBALS['queued'] === array( array( PSource_Chat_Push::INVITATIONS, 7, array( 'id' => 11, 'chat_id' => $chat_id ) ) ), 'Saved invitations must target the invited member.' );
$GLOBALS['multisite'] = true;
$GLOBALS['network_options'] = array(
	'active_sitewide_plugins' => array( 'ps-chat/psource-chat.php' => 1, PS_UPDATE_MANAGER_BASENAME => 1 ),
	'psource-chat-global' => array( 'push_network' => 'enabled', 'push_site_override' => 'enabled' ),
);
$GLOBALS['queued'] = array();
PSource_Chat_Push::invitation_saved( 11, $chat_id, 7 );
push_integration_check( count( $GLOBALS['queued'] ) === 1 && count( $GLOBALS['scheduled'] ) === 1 && $GLOBALS['scheduled'][0][0] === 2, 'Shared invitations must schedule another site in the same network, but not another network.' );
push_integration_check( $GLOBALS['blog'] === 1, 'Network routing must restore the original site.' );
$GLOBALS['multisite'] = false;
$GLOBALS['rows'][11]->deleted = 'yes';
push_integration_check( ! $GLOBALS['channels'][PSource_Chat_Push::INVITATIONS]['authorize']( 7, array( 'id' => 11, 'chat_id' => $chat_id ), 'display' ), 'Deleted invitations must not render.' );
echo "Push integration checks passed.\n";
