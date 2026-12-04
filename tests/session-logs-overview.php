<?php
/** Run with: php tests/session-logs-overview.php */
define( 'ABSPATH', __DIR__ . '/' );

class WP_List_Table {
	public $items;
	public $_column_headers;
	public $pagination;
	public function __construct( $args ) {}
	public function get_pagenum() { return 1; }
	public function set_pagination_args( $args ) { $this->pagination = $args; }
}
class PSOURCE_Chat {
	public static function tablename( $name ) { return 'chat_' . $name; }
}
class WP_Error {
	public $code;
	public function __construct( $code, $message ) { $this->code = $code; }
}
function __( $text, $domain = '' ) { return $text; }
function _e( $text, $domain = '' ) { echo $text; }
function esc_html__( $text, $domain = '' ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_html( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ) { return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ); }
function is_multisite() { return true; }
function is_network_admin() { return ! empty( $GLOBALS['network_admin'] ); }
function sanitize_text_field( $value ) { return $value; }
function wp_unslash( $value ) { return stripslashes( $value ); }
function get_user_meta( $id, $key, $single ) { return 20; }
function get_current_user_id() { return 3; }

require dirname( __DIR__ ) . '/lib/psource_chat_admin_session_logs.php';

class Session_Logs_Test_DB {
	public $queries = array();
	public $items = array();
	public $groups = array();
	public $last_error = '';
	public $last_args = array();
	public function prepare( $query, ...$args ) { $this->last_args = $args; return $query; }
	public function esc_like( $value ) { return $value; }
	public function get_row( $query ) {
		$this->queries[] = $query;
		return (object) array( 'total_items' => strpos( $query, "log.session_type != 'private'" ) !== false ? 3 : 4 );
	}
	public function get_col( $query ) { $this->queries[] = $query; return array( 7 ); }
	public function get_results( $query ) {
		$this->queries[] = $query;
		return strpos( $query, 'GROUP BY l.chat_id, l.session_type' ) !== false ? $this->groups : $this->items;
	}
}
class Session_Logs_Test_Table extends PSOURCEChat_Session_Logs_Table {
	public function get_hidden_columns() { return array(); }
	public function preload_message_stats( $items = array() ) {}
	public function preload_participant_names( $items = array() ) {}
	public function get_active_users_cached( $item ) {
		return array( 'users' => array( 'active' => array( 'name' => '<Active>' ) ), 'moderators' => array() );
	}
}
function check_log_overview( $condition, $message ) {
	if ( ! $condition ) throw new RuntimeException( $message );
}

$GLOBALS['blog_id'] = 1;
$GLOBALS['current_user'] = (object) array( 'ID' => 3 );
$GLOBALS['wpdb'] = new Session_Logs_Test_DB();
$GLOBALS['wpdb']->items = array(
	(object) array( 'id' => 1, 'archived' => 'no', 'deleted' => 'no' ),
	(object) array( 'id' => 2, 'archived' => 'yes', 'deleted' => 'no' ),
	(object) array( 'id' => 3, 'archived' => 'yes', 'deleted' => 'yes' ),
);
$_GET = array();
$table = new Session_Logs_Test_Table();
$table->prepare_items();
check_log_overview( $table->get_page_overview() === array( 'total' => 3, 'open' => 1, 'archived' => 1, 'hidden' => 1 ), 'The overview must count the displayed statuses only.' );
check_log_overview( $table->pagination['total_items'] === 3, 'Pagination must not count private logs excluded from the list.' );

$GLOBALS['wpdb']->groups = array( (object) array( 'chat_id' => 'corner', 'session_type' => 'site', 'total' => 3, 'open_count' => 2, 'empty_open_count' => 1 ) );
check_log_overview( $table->get_chat_groups() === $GLOBALS['wpdb']->groups, 'Chat groups must include counts for the whole scope, not only the current page.' );
$group_query = end( $GLOBALS['wpdb']->queries );
check_log_overview( strpos( $group_query, "l.session_type != 'private'" ) !== false && strpos( $group_query, 'm.log_id = l.id' ) !== false, 'Grouping must exclude private chats and count empty entries only when no messages reference them.' );
check_log_overview( $GLOBALS['wpdb']->last_args === array( 1 ), 'Website grouping must use the current website.' );
$GLOBALS['network_admin'] = true;
$table->get_chat_groups();
check_log_overview( $GLOBALS['wpdb']->last_args === array( 0 ), 'Network grouping must use the network-chat scope.' );
$GLOBALS['network_admin'] = false;
$GLOBALS['wpdb']->last_error = 'simulated failure';
check_log_overview( $table->get_chat_groups() instanceof WP_Error, 'Failed grouping queries must report an error.' );
$GLOBALS['wpdb']->last_error = '';

$_GET = array( 'chat_id' => 'room & one', 'session_type' => 'site' );
$special_table = new Session_Logs_Test_Table();
check_log_overview( $special_table->filters['chat_id'] === 'room & one', 'Chat IDs must remain unescaped until output so grouping filters match their stored values.' );

$table->participant_names['1|no|no'] = array( 'inactive' => '<Former>' );
ob_start();
$table->column_users( $GLOBALS['wpdb']->items[0] );
$names = ob_get_clean();
check_log_overview( strpos( $names, '&lt;Active&gt; <span class="psource-session-presence">(aktiv)' ) !== false && strpos( $names, '&lt;Former&gt; <span class="psource-session-presence">(nicht aktiv)' ) !== false, 'Participant names must be escaped and indicate presence without relying on color.' );

$_GET = array( 'session_type' => 'private' );
$GLOBALS['wpdb']->queries = array();
$table = new Session_Logs_Test_Table();
$table->prepare_items();
$log_query = end( $GLOBALS['wpdb']->queries );
check_log_overview( strpos( $log_query, "session_type != 'private'" ) === false, 'Explicit private-message searches must keep their existing visibility.' );

$GLOBALS['wpdb']->items = array();
$_GET = array();
$table = new Session_Logs_Test_Table();
$table->prepare_items();
check_log_overview( $table->get_page_overview() === array( 'total' => 0, 'open' => 0, 'archived' => 0, 'hidden' => 0 ), 'An empty page must have zero counts.' );

echo "Session log overview checks passed.\n";
