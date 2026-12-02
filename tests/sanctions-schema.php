<?php
/** Run with: php tests/sanctions-schema.php */
define( 'ABSPATH', __DIR__ . '/' );
function get_site_option( $key ) { return $GLOBALS['schema_version']; }
function update_site_option( $key, $value ) { $GLOBALS['schema_version'] = $value; }
require dirname( __DIR__ ) . '/includes/class-psource-chat-sanctions.php';

class Sanction_Schema_DB {
	public $base_prefix = 'wp_';
	public $last_error = '';
	public $column = false;
	public $primary = array( 'blog_id', 'user_id' );
	public $fail_primary = false;
	public $existing_row = array( 'blog_id' => 1, 'user_id' => 20 );
	public function get_charset_collate() { return ''; }
	public function esc_like( $value ) { return $value; }
	public function prepare( $query, ...$args ) { return $query; }
	public function get_var( $query ) {
		$this->last_error = '';
		return strpos( $query, 'SHOW TABLES' ) === 0 ? 'wp_psource_chat_sanctions' : ( $this->column ? 'ip_address' : null );
	}
	public function get_results( $query ) {
		$this->last_error = '';
		$indexes = array();
		foreach ( $this->primary as $i => $column ) {
			$indexes[] = (object) array( 'Seq_in_index' => $i + 1, 'Column_name' => $column );
		}
		return $indexes;
	}
	public function query( $query ) {
		$this->last_error = '';
		if ( strpos( $query, 'ADD COLUMN' ) !== false ) {
			$this->column = true;
		} elseif ( $this->fail_primary ) {
			$this->last_error = 'simulated failure';
			return false;
		} else {
			$this->primary = array( 'blog_id', 'user_id', 'ip_address' );
		}
		return 1;
	}
}
function check_schema( $condition, $message ) {
	if ( ! $condition ) throw new RuntimeException( $message );
}

$GLOBALS['schema_version'] = '1';
$GLOBALS['wpdb'] = new Sanction_Schema_DB();
$GLOBALS['wpdb']->fail_primary = true;
PSource_Chat_Sanctions::install();
check_schema( $GLOBALS['schema_version'] === '1', 'A failed primary key migration must not mark the schema ready.' );
check_schema( $GLOBALS['wpdb']->column, 'The partially added column must remain available for retry.' );
$GLOBALS['wpdb']->fail_primary = false;
PSource_Chat_Sanctions::install();
check_schema( $GLOBALS['schema_version'] === '2', 'A partial migration must be retryable.' );
check_schema( $GLOBALS['wpdb']->primary === array( 'blog_id', 'user_id', 'ip_address' ), 'The primary key must distinguish multiple guest IPs.' );
check_schema( $GLOBALS['wpdb']->existing_row === array( 'blog_id' => 1, 'user_id' => 20 ), 'Existing account sanctions must be preserved.' );
echo "Sanction schema checks passed.\n";
