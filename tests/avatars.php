<?php
/** Run with: php tests/avatars.php */
define( 'ABSPATH', dirname( __DIR__ ) . '/' );
define( 'WP_CONTENT_DIR', dirname( __DIR__ ) );
function __( $text, $domain = '' ) { return $text; }
function esc_attr__( $text, $domain = '' ) { return esc_attr( $text ); }
function esc_html__( $text, $domain = '' ) { return esc_html( $text ); }
function esc_attr( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $url ) { return htmlspecialchars( $url, ENT_QUOTES, 'UTF-8' ); }
function get_current_blog_id() { return $GLOBALS['blog']; }
function content_url() { return 'https://example.test/subsite/wp-content'; }
function wp_parse_url( $url, $component ) { return parse_url( $url, $component ); }
function wp_normalize_path( $path ) { return $path; }
function trailingslashit( $path ) { return rtrim( $path, '/' ) . '/'; }
function get_option( $key ) { return 'identicon'; }
function get_user_by( $field, $id ) { return (object) array( 'ID' => $id, 'display_name' => 'Member', 'user_email' => 'member@example.test' ); }
function get_avatar( $id, $size, $default, $alt ) { return '<img src="' . esc_attr( $GLOBALS['wordpress_avatar'] ) . '" />'; }
function user_avatar_fetch_avatar( $args ) {
	$GLOBALS['community_calls'][] = $args;
	return isset( $GLOBALS['community'][$args['type']] ) ? $GLOBALS['community'][$args['type']] : false;
}
function plugins_url( $path, $plugin ) { return '/plugin' . $path; }
function is_email( $value ) { return false; }
function apply_filters( $name, $value ) { return $value; }
function convert_smilies( $value ) { return $value; }
function maybe_unserialize( $value ) { return unserialize( $value ); }

class Avatar_Test_DB {
	public $users = 'wp_users';
	public $base_prefix = 'wp_';
	public $last_error = '';
	public $hash_queries = 0;
	public $participants = array();
	public function prepare( $query, ...$args ) { return $query; }
	public function query( $query ) { return 1; }
	public function get_results( $query ) {
		if ( strpos( $query, 'MD5(ID)' ) !== false ) {
			$this->hash_queries++;
			return array( (object) array( 'ID' => 42 ) );
		}
		return $this->participants;
	}
}

require dirname( __DIR__ ) . '/includes/class-psource-chat-avatar.php';
require dirname( __DIR__ ) . '/includes/class-psource-chat.php';
require dirname( __DIR__ ) . '/includes/class-psource-chat-system.php';
class Avatar_Test_Chat extends PSOURCE_Chat {
	public function __construct() {}
}
function check_avatar( $condition, $message ) {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
}

$GLOBALS['blog'] = 1;
$GLOBALS['community'] = array( 'full' => content_url() . '/tests/avatars.php', 'thumb' => 'https://cdn.example.test/thumb.jpg' );
$GLOBALS['community_calls'] = array();
$GLOBALS['wordpress_avatar'] = 'https://gravatar.example.test/avatar?id=1&d=identicon';
$GLOBALS['wpdb'] = new Avatar_Test_DB();

check_avatar( PSource_Chat_Avatar::get_avatar( 42, 40 ) === $GLOBALS['community']['full'], 'Community full avatar must take priority, even for small sizes and subdirectory sites.' );
check_avatar( $GLOBALS['community_calls'][0]['item_id'] === 42 && $GLOBALS['community_calls'][0]['type'] === 'full' && $GLOBALS['community_calls'][0]['html'] === false, 'Use the Community fetch API with its actual arguments.' );
$GLOBALS['community']['full'] = content_url() . '/missing.jpg';
PSource_Chat_Avatar::clear_cache();
check_avatar( PSource_Chat_Avatar::get_avatar( 42, 40 ) === $GLOBALS['community']['thumb'], 'A missing full image must fall back to the Community thumbnail.' );
$GLOBALS['community'] = array();
PSource_Chat_Avatar::clear_cache();
check_avatar( PSource_Chat_Avatar::get_avatar( 42, 40 ) === $GLOBALS['wordpress_avatar'], 'WordPress default and Gravatar URLs must not be discarded and HTML entities must be decoded.' );
$GLOBALS['wordpress_avatar'] = content_url() . '/missing.jpg';
PSource_Chat_Avatar::clear_cache();
check_avatar( strpos( PSource_Chat_Avatar::get_avatar( 42, 40 ), 'data:image/' ) === 0, 'Unusable WordPress images must use the placeholder.' );
$GLOBALS['community'] = array( 'full' => 'https://cdn.example.test/current.jpg' );
$GLOBALS['wordpress_avatar'] = 'https://example.test/wp-avatar.jpg';
PSource_Chat_Avatar::clear_cache();
$member = (object) array( 'user_type' => 'wordpress', 'auth_hash' => md5( '42' ), 'avatar' => 'https://example.test/old.jpg', 'name' => 'Member', 'moderator' => 'no' );
$guest = (object) array( 'user_type' => 'public_user', 'auth_hash' => md5( '42' ), 'avatar' => 'https://example.test/guest.jpg', 'name' => 'Guest', 'moderator' => 'no' );
PSource_Chat_Avatar::prime_user_ids( array( $member, $member, $guest ) );
check_avatar( PSource_Chat_Avatar::get_record_avatar( $member, 40 ) === $GLOBALS['community']['full'], 'Stored member avatars must be refreshed.' );
check_avatar( PSource_Chat_Avatar::get_record_avatar( $guest, 40 ) === $guest->avatar, 'Guest avatars must not be resolved as member avatars.' );
check_avatar( $GLOBALS['wpdb']->hash_queries === 1, 'Member hashes must be looked up in a single batch.' );
$GLOBALS['blog'] = 2;
$GLOBALS['community']['full'] = 'https://cdn.example.test/other-site.jpg';
check_avatar( PSource_Chat_Avatar::get_avatar( 42, 40 ) === $GLOBALS['community']['full'], 'Avatar cache must respect the current site.' );
$GLOBALS['blog'] = 1;
$chat = new Avatar_Test_Chat();
$chat->_chat_options['global']['blocked_ip_addresses_active'] = 'disabled';
$session = array(
	'id' => 'site-chat', 'blog_id' => 1, 'session_type' => 'site',
	'users_list_avatar_width' => 40, 'users_list_threshold_delete' => 20,
	'row_avatar_width' => 40, 'row_name_avatar' => 'name-avatar',
	'row_date' => 'disabled', 'row_time' => 'disabled', 'box_moderator_footer' => 'disabled',
);
$guest->auth_hash = md5( 'guest' );
$GLOBALS['wpdb']->participants = array( $member, $guest );
$active = $chat->chat_session_get_active_users( $session );
check_avatar( strpos( $active['users'][$member->auth_hash]['avatar'], 'current.jpg' ) !== false, 'The participant list must use the same current member avatar.' );
$legacy_invitee = clone $member;
$legacy_invitee->user_type = '';
$legacy_invitee->avatar = '';
$legacy_invitee->archived = 'no';
$legacy_invitee->last_polled = '';
$GLOBALS['wpdb']->participants = array( $legacy_invitee );
$private_session = $session;
$private_session['id'] = 'private-test';
$private_session['session_type'] = 'private';
$private_active = $chat->chat_session_get_active_users( $private_session );
check_avatar( strpos( $private_active['users'][$member->auth_hash]['avatar'], 'current.jpg' ) !== false, 'Legacy private invitations must resolve member avatars without a stored user type or image.' );
check_avatar( $private_active['users'][$member->auth_hash]['user_type'] === '', 'Legacy participant metadata must remain unchanged.' );
$row = clone $member;
$row->id = 1;
$row->message = 'Hello';
$row->ip_address = '';
$row->timestamp = '2026-01-01 12:00:00';
check_avatar( strpos( $chat->chat_session_build_row( $row, $session ), 'current.jpg' ) !== false, 'Existing messages must use the current member avatar.' );
echo "Avatar checks passed.\n";
