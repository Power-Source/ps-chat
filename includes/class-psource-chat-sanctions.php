<?php
/**
 * Website-specific restrictions on WordPress chat users.
 */
defined( 'ABSPATH' ) || exit;

class PSource_Chat_Sanctions {
	const SCHEMA_VERSION = '2';
	private static $hidden_targets_cache = array();

	public static function boot() {
		add_action( 'plugins_loaded', array( __CLASS__, 'install' ), 1 );
		add_filter( 'psource_chat_session_access', array( __CLASS__, 'filter_session_access' ), 100, 2 );
		add_action( 'admin_notices', array( __CLASS__, 'schema_notice' ) );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_post_psource_chat_sanction_save', array( __CLASS__, 'save_from_admin' ) );
		add_action( 'admin_post_psource_chat_sanction_edit', array( __CLASS__, 'edit_from_admin' ) );
		add_action( 'admin_post_psource_chat_sanction_remove', array( __CLASS__, 'remove_from_admin' ) );
		add_action( 'admin_post_psource_chat_sanction_remove_ip', array( __CLASS__, 'remove_ip_from_admin' ) );
		add_action( 'admin_post_psource_chat_moderation_policy', array( __CLASS__, 'save_policy' ) );
	}

	/**
	 * Load the current site's muted identities for message visibility.
	 *
	 * @return array|WP_Error
	 */
	public static function hidden_targets() {
		global $wpdb, $psource_chat;
		$policy = get_option( 'psource_chat_mute_visibility', 'block' );
		if ( $policy === 'block' ) {
			return array( 'users' => array(), 'ips' => array() );
		}
		if ( $policy !== 'hide' ) {
			error_log( 'PS Chat: invalid mute visibility policy.' );
			return new WP_Error( 'sanctions_unavailable', __( 'Die Moderation ist nicht verfügbar.', 'psource-chat' ) );
		}
		$cache_key = get_current_blog_id();
		if ( isset( self::$hidden_targets_cache[ $cache_key ] ) ) {
			return self::$hidden_targets_cache[ $cache_key ];
		}
		if ( get_site_option( 'psource_chat_sanctions_schema' ) !== self::SCHEMA_VERSION ) {
			return new WP_Error( 'sanctions_unavailable', __( 'Die Moderation ist nicht verfügbar.', 'psource-chat' ) );
		}
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT user_id, ip_address FROM ' . self::table() . " WHERE blog_id=%d AND kind='mute' AND (expires_at=0 OR expires_at>%d)",
			get_current_blog_id(), time()
		) );
		if ( $wpdb->last_error ) {
			error_log( 'PS Chat: muted message visibility lookup failed: ' . $wpdb->last_error );
			return new WP_Error( 'sanctions_unavailable', __( 'Die Moderation ist nicht verfügbar.', 'psource-chat' ) );
		}
		$targets = array( 'users' => array(), 'ips' => array() );
		foreach ( $rows as $row ) {
			if ( (int) $row->user_id > 0 && ! $psource_chat->chat_session_user_allowed( (int) $row->user_id ) ) {
				$targets['users'][] = md5( (string) (int) $row->user_id );
			} elseif ( (int) $row->user_id === 0 && filter_var( $row->ip_address, FILTER_VALIDATE_IP ) && ! $psource_chat->chat_session_ip_allowed( $row->ip_address ) ) {
				$targets['ips'][] = inet_ntop( inet_pton( $row->ip_address ) );
			}
		}
		sort( $targets['users'] );
		sort( $targets['ips'] );
		self::$hidden_targets_cache = array( $cache_key => $targets );
		return $targets;
	}

	/**
	 * @param object $row Stored message.
	 * @param array $targets Current hidden identities.
	 * @return bool
	 */
	public static function message_hidden( $row, $targets ) {
		if ( isset( $row->user_type, $row->auth_hash ) && $row->user_type === 'wordpress' && in_array( $row->auth_hash, $targets['users'], true ) ) {
			return true;
		}

		return ! empty( $row->ip_verified ) && ! empty( $row->ip_address )
			&& filter_var( $row->ip_address, FILTER_VALIDATE_IP )
			&& in_array( inet_ntop( inet_pton( $row->ip_address ) ), $targets['ips'], true );
	}

	/** @return string|WP_Error */
	public static function visibility_token() {
		$targets = self::hidden_targets();
		if ( is_wp_error( $targets ) ) {
			return $targets;
		}
		return hash( 'sha256', serialize( $targets ) );
	}

	public static function save_policy() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'psource-chat' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'psource_chat_moderation_policy' );
		$policy = isset( $_POST['mute_visibility'] ) && is_string( $_POST['mute_visibility'] ) ? wp_unslash( $_POST['mute_visibility'] ) : '';
		if ( ! in_array( $policy, array( 'block', 'hide' ), true ) ) {
			wp_die( esc_html__( 'Die Moderationsstufe ist ungültig.', 'psource-chat' ), '', array( 'response' => 400 ) );
		}
		if ( ! update_option( 'psource_chat_mute_visibility', $policy, false ) && get_option( 'psource_chat_mute_visibility', 'block' ) !== $policy ) {
			wp_die( esc_html__( 'Die Moderationsstufe konnte nicht gespeichert werden.', 'psource-chat' ), '', array( 'response' => 500 ) );
		}
		self::$hidden_targets_cache = array();
		self::admin_redirect( 'saved' );
	}

	private static function table() {
		global $wpdb;
		return $wpdb->base_prefix . 'psource_chat_sanctions';
	}

	public static function install() {
		global $wpdb;
		if ( get_site_option( 'psource_chat_sanctions_schema' ) === self::SCHEMA_VERSION ) {
			return;
		}
		$table = self::table();
		$charset = $wpdb->get_charset_collate();
		$exists = $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) === $table;
		if ( ! $exists && ! $wpdb->last_error ) {
			require_once ABSPATH . 'wp-admin/includes/upgrade.php';
			dbDelta( "CREATE TABLE $table (
			blog_id bigint(20) unsigned NOT NULL,
			user_id bigint(20) unsigned NOT NULL,
			ip_address varchar(45) NOT NULL DEFAULT '',
			kind varchar(10) NOT NULL,
			read_denied tinyint(1) NOT NULL DEFAULT 0,
			expires_at bigint(20) unsigned NOT NULL,
			created_by bigint(20) unsigned NOT NULL,
			updated_at bigint(20) unsigned NOT NULL,
			reason text NOT NULL,
			PRIMARY KEY  (blog_id,user_id,ip_address),
			KEY expires_at (expires_at)
		) $charset;" );
		} elseif ( $exists && ! $wpdb->last_error ) {
			$column = $wpdb->get_var( "SHOW COLUMNS FROM `$table` LIKE 'ip_address'" );
			if ( ! $wpdb->last_error && ! $column ) {
				$wpdb->query( "ALTER TABLE `$table` ADD COLUMN ip_address varchar(45) NOT NULL DEFAULT ''" );
			}
			if ( ! $wpdb->last_error ) {
				$indexes = $wpdb->get_results( "SHOW INDEX FROM `$table` WHERE Key_name = 'PRIMARY'" );
				$columns = array();
				foreach ( (array) $indexes as $index ) {
					$columns[ (int) $index->Seq_in_index ] = $index->Column_name;
				}
				ksort( $columns );
				if ( ! $wpdb->last_error && array_values( $columns ) !== array( 'blog_id', 'user_id', 'ip_address' ) ) {
					$wpdb->query( "ALTER TABLE `$table` DROP PRIMARY KEY, ADD PRIMARY KEY (blog_id,user_id,ip_address)" );
				}
			}
		}
		if ( $wpdb->last_error || $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) !== $table ) {
			error_log( 'PS Chat: sanctions schema installation failed: ' . $wpdb->last_error );
			return;
		}
		$column = $wpdb->get_var( "SHOW COLUMNS FROM `$table` LIKE 'ip_address'" );
		$indexes = $wpdb->get_results( "SHOW INDEX FROM `$table` WHERE Key_name = 'PRIMARY'" );
		$columns = array();
		foreach ( (array) $indexes as $index ) {
			$columns[ (int) $index->Seq_in_index ] = $index->Column_name;
		}
		ksort( $columns );
		if ( $wpdb->last_error || $column !== 'ip_address' || array_values( $columns ) !== array( 'blog_id', 'user_id', 'ip_address' ) ) {
			error_log( 'PS Chat: sanctions schema verification failed: ' . $wpdb->last_error );
			return;
		}
		update_site_option( 'psource_chat_sanctions_schema', self::SCHEMA_VERSION );
	}

	public static function schema_notice() {
		if ( current_user_can( 'manage_options' ) && get_site_option( 'psource_chat_sanctions_schema' ) !== self::SCHEMA_VERSION ) {
			echo '<div class="notice notice-error"><p>' . esc_html__( 'Die Sperrverwaltung ist nicht verfügbar. Bitte Datenbankrechte und Serverprotokoll prüfen.', 'psource-chat' ) . '</p></div>';
		}
	}

	/**
	 * @param int $user_id WordPress user ID.
	 * @return array|null|WP_Error Active restriction, null if absent, or database error.
	 */
	public static function active( $user_id ) {
		global $wpdb, $psource_chat;
		if ( ! $user_id ) {
			return null;
		}
		if ( isset( $psource_chat ) && $psource_chat->chat_session_user_allowed( $user_id ) ) {
			return null;
		}
		if ( get_site_option( 'psource_chat_sanctions_schema' ) !== self::SCHEMA_VERSION ) {
			return new WP_Error( 'sanctions_unavailable', __( 'Die Sperrverwaltung ist nicht verfügbar.', 'psource-chat' ) );
		}
		$row = $wpdb->get_row( $wpdb->prepare(
			'SELECT kind, read_denied, expires_at FROM ' . self::table() . " WHERE blog_id=%d AND user_id=%d AND ip_address='' AND (expires_at=0 OR expires_at>%d)",
			get_current_blog_id(), $user_id, time()
		), ARRAY_A );
		if ( $wpdb->last_error ) {
			error_log( 'PS Chat: sanctions lookup failed: ' . $wpdb->last_error );
			return new WP_Error( 'sanctions_unavailable', __( 'Die Sperrverwaltung ist nicht verfügbar.', 'psource-chat' ) );
		}
		return $row ?: null;
	}

	public static function filter_session_access( $allowed, $session ) {
		return $allowed && ! self::current_user_cannot_read();
	}

	public static function current_user_cannot_read() {
		$ip_restriction = self::active_ip();
		if ( is_wp_error( $ip_restriction ) || ( $ip_restriction && $ip_restriction['kind'] === 'ban' && ! empty( $ip_restriction['read_denied'] ) ) ) {
			return true;
		}
		if ( ! is_user_logged_in() ) return false;
		$restriction = self::active( get_current_user_id() );
		return is_wp_error( $restriction ) || ( $restriction && $restriction['kind'] === 'ban' && ! empty( $restriction['read_denied'] ) );
	}

	/**
	 * Determine whether a background job can rule out IP-based read bans.
	 *
	 * @return bool|WP_Error
	 */
	public static function background_read_allowed() {
		global $wpdb;
		if ( get_site_option( 'psource_chat_sanctions_schema' ) !== self::SCHEMA_VERSION ) {
			return new WP_Error( 'sanctions_unavailable', __( 'Die Sperrverwaltung ist nicht verfügbar.', 'psource-chat' ) );
		}
		$count = $wpdb->get_var( $wpdb->prepare(
			'SELECT COUNT(*) FROM ' . self::table() . " WHERE blog_id=%d AND user_id=0 AND ip_address<>'' AND kind='ban' AND read_denied=1 AND (expires_at=0 OR expires_at>%d)",
			get_current_blog_id(), time()
		) );
		if ( $wpdb->last_error || $count === null ) {
			error_log( 'PS Chat: background IP sanction lookup failed.' );
			return new WP_Error( 'sanctions_unavailable', __( 'Die IP-Sperren konnten nicht überprüft werden.', 'psource-chat' ) );
		}
		return (int) $count === 0;
	}

	public static function current_user_cannot_write() {
		$ip_restriction = self::active_ip();
		if ( is_wp_error( $ip_restriction ) || $ip_restriction ) {
			return true;
		}
		if ( ! is_user_logged_in() ) return false;
		$restriction = self::active( get_current_user_id() );
		return is_wp_error( $restriction ) || (bool) $restriction;
	}

	/**
	 * @return array|null|WP_Error
	 */
	public static function active_ip() {
		global $wpdb, $psource_chat;
		if ( get_site_option( 'psource_chat_sanctions_schema' ) !== self::SCHEMA_VERSION ) {
			return new WP_Error( 'sanctions_unavailable', __( 'Die Sperrverwaltung ist nicht verfügbar.', 'psource-chat' ) );
		}
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
		if ( ! is_string( $ip ) || ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			error_log( 'PS Chat: sanctions require a valid REMOTE_ADDR.' );
			return new WP_Error( 'invalid_ip', __( 'Die IP-Adresse konnte nicht geprüft werden.', 'psource-chat' ) );
		}
		if ( isset( $psource_chat ) && $psource_chat->chat_session_ip_allowed( $ip ) ) {
			return null;
		}
		$ip = inet_ntop( inet_pton( $ip ) );
		$row = $wpdb->get_row( $wpdb->prepare(
			'SELECT kind, read_denied, expires_at FROM ' . self::table() . ' WHERE blog_id=%d AND user_id=0 AND ip_address=%s AND (expires_at=0 OR expires_at>%d)',
			get_current_blog_id(), $ip, time()
		), ARRAY_A );
		if ( $wpdb->last_error ) {
			error_log( 'PS Chat: IP sanction lookup failed: ' . $wpdb->last_error );
			return new WP_Error( 'sanctions_unavailable', __( 'Die Sperrverwaltung ist nicht verfügbar.', 'psource-chat' ) );
		}
		return $row ?: null;
	}

	/**
	 * @return true|WP_Error
	 */
	public static function save_ip( $ip, $kind, $minutes, $read_denied, $reason, $retained_expiry = null ) {
		global $wpdb, $psource_chat;
		if ( get_site_option( 'psource_chat_sanctions_schema' ) !== self::SCHEMA_VERSION ) {
			return new WP_Error( 'sanctions_unavailable', __( 'Die Sperrverwaltung ist nicht verfügbar.', 'psource-chat' ) );
		}
		if ( ! is_string( $ip ) || ! filter_var( $ip, FILTER_VALIDATE_IP )
			|| ! in_array( $kind, array( 'mute', 'ban' ), true ) || ! is_int( $minutes ) || $minutes < 0 || ( $minutes === 0 && $kind !== 'ban' ) || $minutes > 5256000
			|| ( $retained_expiry !== null && ( ! is_int( $retained_expiry ) || $retained_expiry < 0 || ( $retained_expiry === 0 && $kind !== 'ban' ) ) ) ) {
			return new WP_Error( 'invalid_sanction', __( 'IP-Adresse oder Sperrdauer sind ungültig.', 'psource-chat' ) );
		}
		$ip = inet_ntop( inet_pton( $ip ) );
		$own_ip = isset( $_SERVER['REMOTE_ADDR'] ) && is_string( $_SERVER['REMOTE_ADDR'] ) ? wp_unslash( $_SERVER['REMOTE_ADDR'] ) : '';
		if ( ! filter_var( $own_ip, FILTER_VALIDATE_IP ) || inet_pton( $ip ) === inet_pton( $own_ip ) ) {
			return new WP_Error( 'own_ip', __( 'Die eigene IP-Adresse kann nicht gesperrt werden.', 'psource-chat' ) );
		}
		if ( isset( $psource_chat ) && $psource_chat->chat_session_ip_allowed( $ip ) ) {
			return new WP_Error( 'allowed_ip', __( 'Diese IP-Adresse steht auf der Ausnahmeliste.', 'psource-chat' ) );
		}
		$now = time();
		$result = $wpdb->query( $wpdb->prepare(
			'INSERT INTO ' . self::table() . ' (blog_id,user_id,ip_address,kind,read_denied,expires_at,created_by,updated_at,reason) VALUES (%d,0,%s,%s,%d,%d,%d,%d,%s) ON DUPLICATE KEY UPDATE kind=VALUES(kind),read_denied=VALUES(read_denied),expires_at=VALUES(expires_at),created_by=VALUES(created_by),updated_at=VALUES(updated_at),reason=VALUES(reason)',
			get_current_blog_id(), $ip, $kind, $kind === 'ban' && $read_denied ? 1 : 0,
			$retained_expiry !== null ? $retained_expiry : ( $minutes === 0 ? 0 : $now + $minutes * 60 ), get_current_user_id(), $now, $reason
		) );
		if ( $result === false ) {
			error_log( 'PS Chat: IP sanction save failed: ' . $wpdb->last_error );
			return new WP_Error( 'sanction_save_failed', __( 'Die Sperre konnte nicht gespeichert werden.', 'psource-chat' ) );
		}
		self::$hidden_targets_cache = array();
		return true;
	}

	public static function can_moderate( $session ) {
		if ( ! is_user_logged_in() || empty( $session['session_type'] )
			|| $session['session_type'] === 'log' || ! psource_chat_session_access( $session ) ) {
			return false;
		}
		if ( $session['session_type'] === 'bp-group' ) {
			if ( empty( $session['id'] ) || ! preg_match( '/^bp-group-([1-9][0-9]*)$/D', $session['id'], $matches )
				|| ! function_exists( 'groups_is_user_member' ) || ! groups_is_user_member( get_current_user_id(), (int) $matches[1] ) ) {
				return false;
			}
		}
		if ( $session['session_type'] === 'private' ) {
			global $psource_chat;
			if ( empty( $session['id'] ) || ! isset( $psource_chat )
				|| ! $psource_chat->chat_private_invite_get_participant( $session['id'], get_current_user_id() ) ) {
				return false;
			}
			return self::is_site_moderator();
		}
		return current_user_can( 'manage_options' ) || psource_chat_is_moderator( $session );
	}

	public static function is_site_moderator() {
		global $psource_chat;
		if ( ! is_user_logged_in() || ! isset( $psource_chat ) ) {
			return false;
		}
		$roles = $psource_chat->get_option( 'moderator_roles', 'site' );
		$user = wp_get_current_user();
		return current_user_can( 'manage_options' )
			|| ( is_array( $roles ) && ! empty( $user->roles ) && (bool) array_intersect( $roles, $user->roles ) );
	}

	/**
	 * Save one temporary restriction for the current site.
	 *
	 * @return true|WP_Error
	 */
	public static function save( $user_id, $kind, $minutes, $read_denied, $reason, $retained_expiry = null ) {
		global $wpdb, $psource_chat;
		if ( get_site_option( 'psource_chat_sanctions_schema' ) !== self::SCHEMA_VERSION ) {
			return new WP_Error( 'sanctions_unavailable', __( 'Die Sperrverwaltung ist nicht verfügbar.', 'psource-chat' ) );
		}
		if ( ! is_int( $user_id ) || ! is_int( $minutes ) || ! $user_id || ! get_userdata( $user_id ) || $user_id === get_current_user_id()
			|| ! in_array( $kind, array( 'mute', 'ban' ), true ) || $minutes < 0 || ( $minutes === 0 && $kind !== 'ban' ) || $minutes > 5256000
			|| ( $retained_expiry !== null && ( ! is_int( $retained_expiry ) || $retained_expiry < 0 || ( $retained_expiry === 0 && $kind !== 'ban' ) ) ) ) {
			return new WP_Error( 'invalid_sanction', __( 'Benutzer oder Sperrdauer sind ungültig.', 'psource-chat' ) );
		}
		if ( isset( $psource_chat ) && $psource_chat->chat_session_user_allowed( $user_id ) ) {
			return new WP_Error( 'allowed_user', __( 'Dieses Konto steht auf der Ausnahmeliste.', 'psource-chat' ) );
		}
		$now = time();
		$result = $wpdb->query( $wpdb->prepare(
			'INSERT INTO ' . self::table() . ' (blog_id,user_id,kind,read_denied,expires_at,created_by,updated_at,reason) VALUES (%d,%d,%s,%d,%d,%d,%d,%s) ON DUPLICATE KEY UPDATE kind=VALUES(kind),read_denied=VALUES(read_denied),expires_at=VALUES(expires_at),created_by=VALUES(created_by),updated_at=VALUES(updated_at),reason=VALUES(reason)',
			get_current_blog_id(), $user_id, $kind, $kind === 'ban' && $read_denied ? 1 : 0,
			$retained_expiry !== null ? $retained_expiry : ( $minutes === 0 ? 0 : $now + $minutes * 60 ), get_current_user_id(), $now, $reason
		) );
		if ( $result === false ) {
			error_log( 'PS Chat: sanction save failed: ' . $wpdb->last_error );
			return new WP_Error( 'sanction_save_failed', __( 'Die Sperre konnte nicht gespeichert werden.', 'psource-chat' ) );
		}
		self::$hidden_targets_cache = array();
		return true;
	}

	public static function admin_menu() {
		add_submenu_page( 'chat_settings_panel', __( 'Chat-Sperren', 'psource-chat' ), __( 'Chat-Sperren', 'psource-chat' ), 'manage_options', 'psource-chat-sanctions', array( __CLASS__, 'admin_page' ) );
	}

	public static function admin_assets() {
		if ( ! isset( $_GET['page'] ) || $_GET['page'] !== 'psource-chat-sanctions' || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$root = dirname( __DIR__ );
		$plugin = $root . '/psource-chat.php';
		wp_enqueue_style( 'psource-chat-sanctions-admin', plugins_url( 'css/psource-chat-sanctions-admin.css', $plugin ), array(), filemtime( $root . '/css/psource-chat-sanctions-admin.css' ) );
		wp_enqueue_script( 'psource-chat-sanctions-admin', plugins_url( 'js/psource-chat-sanctions-admin.js', $plugin ), array(), filemtime( $root . '/js/psource-chat-sanctions-admin.js' ), true );
	}

	private static function admin_redirect( $notice ) {
		wp_safe_redirect( add_query_arg( array( 'page' => 'psource-chat-sanctions', 'notice' => $notice ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function save_from_admin() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'psource-chat' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'psource_chat_sanction_save' );
		$user_id = isset( $_POST['user_id'] ) && is_string( $_POST['user_id'] ) && preg_match( '/^[1-9][0-9]*$/D', $_POST['user_id'] ) ? (int) $_POST['user_id'] : 0;
		$kind = isset( $_POST['kind'] ) && is_string( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
		$minutes = isset( $_POST['minutes'] ) && is_string( $_POST['minutes'] ) && preg_match( '/^(?:0|[1-9][0-9]{0,6})$/D', $_POST['minutes'] ) ? (int) $_POST['minutes'] : -1;
		$reason = isset( $_POST['reason'] ) && is_string( $_POST['reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['reason'] ) ) : '';
		$result = self::save( $user_id, $kind, $minutes, ! empty( $_POST['read_denied'] ), $reason );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		self::admin_redirect( 'saved' );
	}

	public static function edit_from_admin() {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'psource-chat' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'psource_chat_sanction_edit' );
		$target = isset( $_POST['target'] ) && is_string( $_POST['target'] ) ? wp_unslash( $_POST['target'] ) : '';
		$user_id = isset( $_POST['user_id'] ) && is_string( $_POST['user_id'] ) && preg_match( '/^[1-9][0-9]*$/D', $_POST['user_id'] ) ? (int) $_POST['user_id'] : 0;
		$ip = isset( $_POST['ip_address'] ) && is_string( $_POST['ip_address'] ) ? wp_unslash( $_POST['ip_address'] ) : '';
		if ( $target === 'user' && $user_id ) {
			$row = $wpdb->get_row( $wpdb->prepare( 'SELECT expires_at FROM ' . self::table() . " WHERE blog_id=%d AND user_id=%d AND ip_address=''", get_current_blog_id(), $user_id ), ARRAY_A );
		} elseif ( $target === 'ip' && filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$ip = inet_ntop( inet_pton( $ip ) );
			$row = $wpdb->get_row( $wpdb->prepare( 'SELECT expires_at FROM ' . self::table() . ' WHERE blog_id=%d AND user_id=0 AND ip_address=%s', get_current_blog_id(), $ip ), ARRAY_A );
		} else {
			wp_die( esc_html__( 'Das Sperrziel ist ungültig.', 'psource-chat' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		if ( $wpdb->last_error ) {
			error_log( 'PS Chat: sanction edit lookup failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Die Sperre konnte nicht geladen werden.', 'psource-chat' ), '', array( 'response' => 500, 'back_link' => true ) );
		}
		if ( ! $row ) {
			wp_die( esc_html__( 'Diese Sperre existiert nicht mehr.', 'psource-chat' ), '', array( 'response' => 404, 'back_link' => true ) );
		}
		$kind = isset( $_POST['kind'] ) && is_string( $_POST['kind'] ) ? sanitize_key( wp_unslash( $_POST['kind'] ) ) : '';
		$mode = isset( $_POST['duration_mode'] ) && is_string( $_POST['duration_mode'] ) ? wp_unslash( $_POST['duration_mode'] ) : '';
		$retained_expiry = null;
		if ( $mode === 'keep' ) {
			$retained_expiry = (int) $row['expires_at'];
			$minutes = $retained_expiry === 0 ? 0 : 1;
		} elseif ( $mode === 'permanent' ) {
			$minutes = 0;
		} elseif ( $mode === 'custom' && isset( $_POST['minutes'] ) && is_string( $_POST['minutes'] ) && preg_match( '/^[1-9][0-9]{0,6}$/D', $_POST['minutes'] ) ) {
			$minutes = (int) $_POST['minutes'];
		} else {
			wp_die( esc_html__( 'Bitte eine gültige Sperrdauer wählen.', 'psource-chat' ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		$reason = isset( $_POST['reason'] ) && is_string( $_POST['reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['reason'] ) ) : '';
		$result = $target === 'user'
			? self::save( $user_id, $kind, $minutes, ! empty( $_POST['read_denied'] ), $reason, $retained_expiry )
			: self::save_ip( $ip, $kind, $minutes, ! empty( $_POST['read_denied'] ), $reason, $retained_expiry );
		if ( is_wp_error( $result ) ) {
			wp_die( esc_html( $result->get_error_message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}
		self::admin_redirect( 'saved' );
	}

	public static function remove_from_admin() {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'psource-chat' ), '', array( 'response' => 403 ) );
		}
		$user_id = isset( $_POST['user_id'] ) ? absint( $_POST['user_id'] ) : 0;
		check_admin_referer( 'psource_chat_sanction_remove_' . $user_id );
		if ( ! $user_id || $wpdb->delete( self::table(), array( 'blog_id' => get_current_blog_id(), 'user_id' => $user_id, 'ip_address' => '' ), array( '%d', '%d', '%s' ) ) === false ) {
			error_log( 'PS Chat: sanction removal failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Die Sperre konnte nicht aufgehoben werden.', 'psource-chat' ), '', array( 'response' => 500, 'back_link' => true ) );
		}
		self::$hidden_targets_cache = array();
		self::admin_redirect( 'removed' );
	}

	public static function remove_ip_from_admin() {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'psource-chat' ), '', array( 'response' => 403 ) );
		}
		$ip = isset( $_POST['ip_address'] ) && is_string( $_POST['ip_address'] ) ? wp_unslash( $_POST['ip_address'] ) : '';
		check_admin_referer( 'psource_chat_sanction_remove_ip_' . $ip );
		if ( ! filter_var( $ip, FILTER_VALIDATE_IP )
			|| $wpdb->delete( self::table(), array( 'blog_id' => get_current_blog_id(), 'user_id' => 0, 'ip_address' => $ip ), array( '%d', '%d', '%s' ) ) === false ) {
			error_log( 'PS Chat: IP sanction removal failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Die Sperre konnte nicht aufgehoben werden.', 'psource-chat' ), '', array( 'response' => 500, 'back_link' => true ) );
		}
		self::$hidden_targets_cache = array();
		self::admin_redirect( 'removed' );
	}

	public static function admin_page() {
		global $wpdb;
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Keine Berechtigung.', 'psource-chat' ) );
		}
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE blog_id=%d ORDER BY updated_at DESC', get_current_blog_id() ) );
		if ( $wpdb->last_error ) {
			error_log( 'PS Chat: sanctions list failed: ' . $wpdb->last_error );
			wp_die( esc_html__( 'Die Sperrliste konnte nicht geladen werden.', 'psource-chat' ) );
		}
		$now = time();
		$counts = array( 'active' => 0, 'mute' => 0, 'ban' => 0, 'expired' => 0 );
		foreach ( $rows as $row ) {
			if ( (int) $row->expires_at !== 0 && (int) $row->expires_at <= $now ) {
				++$counts['expired'];
			} else {
				++$counts['active'];
				if ( isset( $counts[ $row->kind ] ) ) {
					++$counts[ $row->kind ];
				}
			}
		}
		?>
		<div class="wrap psource-sanctions-admin">
			<h1><?php esc_html_e( 'Chat-Sperren', 'psource-chat' ); ?></h1>
			<p class="psource-sanctions-intro"><?php esc_html_e( 'Verwalte Stummschaltungen und Sperren dieser Website. Sie gelten hier auch im gemeinsamen Netzwerk-Chat.', 'psource-chat' ); ?></p>
			<?php if ( isset( $_GET['notice'] ) && in_array( $_GET['notice'], array( 'saved', 'removed' ), true ) ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Die Sperrliste wurde aktualisiert.', 'psource-chat' ); ?></p></div>
			<?php endif; ?>
			<div class="psource-sanctions-stats" aria-label="<?php esc_attr_e( 'Übersicht der Sperren', 'psource-chat' ); ?>">
				<?php foreach ( array( 'active' => __( 'Aktive Maßnahmen', 'psource-chat' ), 'mute' => __( 'Stummschaltungen', 'psource-chat' ), 'ban' => __( 'Banns', 'psource-chat' ), 'expired' => __( 'Abgelaufen', 'psource-chat' ) ) as $filter => $label ) : ?>
					<a class="psource-sanctions-stat" href="#psource-sanctions-list" data-sanction-filter="<?php echo esc_attr( $filter ); ?>"><span><?php echo esc_html( $label ); ?></span><strong><?php echo esc_html( $counts[ $filter ] ); ?></strong></a>
				<?php endforeach; ?>
			</div>
			<nav class="psource-sanctions-toolbar" aria-label="<?php esc_attr_e( 'Schnellzugriffe', 'psource-chat' ); ?>">
				<a class="button button-primary" href="#psource-sanction-new" data-open-details><?php esc_html_e( 'Neue Sperre', 'psource-chat' ); ?></a>
				<a class="button" href="#psource-sanction-policy" data-open-details><?php esc_html_e( 'Moderationsstufe', 'psource-chat' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'users.php' ) ); ?>"><?php esc_html_e( 'Benutzerverwaltung', 'psource-chat' ); ?></a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=chat_settings_panel_global#psource_chat_blocked_ip_addresses_panel' ) ); ?>"><?php esc_html_e( 'IP- und E-Mail-Sperrlisten', 'psource-chat' ); ?></a>
			</nav>
			<details id="psource-sanction-new" class="psource-sanctions-panel" open>
				<summary><?php esc_html_e( 'Neue Kontosperre', 'psource-chat' ); ?></summary>
				<p class="description"><?php esc_html_e( 'Gäste können über ihre Nachricht anhand der überprüften IP-Adresse gesperrt werden.', 'psource-chat' ); ?></p>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psource-sanctions-form">
					<input type="hidden" name="action" value="psource_chat_sanction_save">
					<?php wp_nonce_field( 'psource_chat_sanction_save' ); ?>
					<label><?php esc_html_e( 'WordPress-Benutzer-ID', 'psource-chat' ); ?><input type="number" name="user_id" min="1" required></label>
					<label><?php esc_html_e( 'Maßnahme', 'psource-chat' ); ?><select name="kind"><option value="mute"><?php esc_html_e( 'Stummschalten', 'psource-chat' ); ?></option><option value="ban"><?php esc_html_e( 'Bannen', 'psource-chat' ); ?></option></select></label>
					<label><?php esc_html_e( 'Dauer in Minuten (0 für dauerhaften Bann)', 'psource-chat' ); ?><input type="number" name="minutes" min="0" max="5256000" required></label>
					<label class="psource-sanctions-check"><input type="checkbox" name="read_denied" value="1"> <?php esc_html_e( 'Beim Bann auch Lesezugriff sperren', 'psource-chat' ); ?></label>
					<label><?php esc_html_e( 'Interner Grund', 'psource-chat' ); ?><textarea name="reason" rows="3"></textarea></label>
					<?php submit_button( __( 'Sperre speichern', 'psource-chat' ) ); ?>
				</form>
			</details>
			<details id="psource-sanction-policy" class="psource-sanctions-panel">
				<summary><?php esc_html_e( 'Moderationsstufe für Stummschaltungen', 'psource-chat' ); ?></summary>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psource-sanctions-form">
					<input type="hidden" name="action" value="psource_chat_moderation_policy">
					<?php wp_nonce_field( 'psource_chat_moderation_policy' ); ?>
					<label for="psource-chat-mute-visibility"><?php esc_html_e( 'Wirkung der Stummschaltung', 'psource-chat' ); ?>
						<select id="psource-chat-mute-visibility" name="mute_visibility">
							<option value="block" <?php selected( get_option( 'psource_chat_mute_visibility', 'block' ), 'block' ); ?>><?php esc_html_e( 'Schreiben sperren', 'psource-chat' ); ?></option>
							<option value="hide" <?php selected( get_option( 'psource_chat_mute_visibility', 'block' ), 'hide' ); ?>><?php esc_html_e( 'Schreiben sperren und vorhandene Nachrichten bis zur Aufhebung ausblenden', 'psource-chat' ); ?></option>
						</select>
					</label>
					<?php submit_button( __( 'Moderationsstufe speichern', 'psource-chat' ), 'secondary' ); ?>
				</form>
			</details>
			<section id="psource-sanctions-list" class="psource-sanctions-panel">
			<div class="psource-sanctions-list-header">
				<div><h2><?php esc_html_e( 'Sperrliste', 'psource-chat' ); ?></h2><p class="description"><?php esc_html_e( 'Aktive und abgelaufene Maßnahmen dieser Website.', 'psource-chat' ); ?></p></div>
				<div class="psource-sanctions-search" hidden><label for="psource-sanctions-search"><?php esc_html_e( 'Sperrliste durchsuchen', 'psource-chat' ); ?></label><input type="search" id="psource-sanctions-search"></div>
			</div>
			<div class="psource-sanctions-filters" hidden>
				<button class="button" type="button" data-sanction-filter="all" aria-pressed="true"><?php esc_html_e( 'Alle', 'psource-chat' ); ?></button>
				<button class="button" type="button" data-sanction-filter="active" aria-pressed="false"><?php esc_html_e( 'Aktiv', 'psource-chat' ); ?></button>
				<button class="button" type="button" data-sanction-filter="expired" aria-pressed="false"><?php esc_html_e( 'Abgelaufen', 'psource-chat' ); ?></button>
			</div>
			<div class="psource-sanctions-table-wrap"><table class="widefat striped"><thead><tr>
				<th><?php esc_html_e( 'Benutzer', 'psource-chat' ); ?></th><th><?php esc_html_e( 'Maßnahme', 'psource-chat' ); ?></th><th><?php esc_html_e( 'Lesezugriff', 'psource-chat' ); ?></th><th><?php esc_html_e( 'Ablauf', 'psource-chat' ); ?></th><th><?php esc_html_e( 'Grund', 'psource-chat' ); ?></th><th><?php esc_html_e( 'Aktion', 'psource-chat' ); ?></th>
			</tr></thead><tbody>
			<?php foreach ( $rows as $row ) :
				$user = $row->user_id ? get_userdata( $row->user_id ) : false;
				$name = ! $row->user_id ? sprintf( __( 'Gast-IP: %s', 'psource-chat' ), $row->ip_address ) : ( $user ? $user->display_name . ' (#' . $row->user_id . ')' : sprintf( __( 'WordPress-Konto gelöscht (#%d)', 'psource-chat' ), $row->user_id ) );
				$expired = (int) $row->expires_at !== 0 && (int) $row->expires_at <= $now;
				?>
				<tr data-sanction-row data-kind="<?php echo esc_attr( $row->kind ); ?>" data-status="<?php echo $expired ? 'expired' : 'active'; ?>">
					<td><strong><?php echo esc_html( $name ); ?></strong></td>
					<td><span class="psource-sanctions-badge <?php echo $expired ? 'is-expired' : ( $row->kind === 'ban' ? 'is-ban' : 'is-mute' ); ?>"><?php echo esc_html( $row->kind === 'ban' ? __( 'Bann', 'psource-chat' ) : __( 'Stummschaltung', 'psource-chat' ) ); ?></span><?php if ( $expired ) : ?> <span class="psource-sanctions-expired"><?php esc_html_e( 'Abgelaufen', 'psource-chat' ); ?></span><?php endif; ?></td>
					<td><?php echo esc_html( $row->read_denied ? __( 'Gesperrt', 'psource-chat' ) : __( 'Erlaubt', 'psource-chat' ) ); ?></td>
					<td><?php if ( (int) $row->expires_at === 0 ) : echo esc_html__( 'Dauerhaft', 'psource-chat' ); else : echo esc_html( function_exists( 'wp_date' ) ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $row->expires_at ) : date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $row->expires_at + (int) ( get_option( 'gmt_offset' ) * 3600 ) ) ); endif; ?></td>
					<td><?php echo esc_html( $row->reason ); ?></td>
					<td><div class="psource-sanctions-actions">
					<?php if ( ! $row->user_id || $user ) : ?>
						<button type="button" class="button" hidden data-sanction-edit data-target="<?php echo $row->user_id ? 'user' : 'ip'; ?>" data-user-id="<?php echo esc_attr( $row->user_id ); ?>" data-ip="<?php echo esc_attr( $row->ip_address ); ?>" data-name="<?php echo esc_attr( $name ); ?>" data-kind="<?php echo esc_attr( $row->kind ); ?>" data-read-denied="<?php echo esc_attr( $row->read_denied ); ?>" data-expiry="<?php echo esc_attr( $row->expires_at ); ?>" data-reason="<?php echo str_replace( array( "\r", "\n" ), array( '&#13;', '&#10;' ), esc_attr( $row->reason ) ); ?>"><?php esc_html_e( 'Bearbeiten', 'psource-chat' ); ?></button>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-sanction-remove data-name="<?php echo esc_attr( $name ); ?>">
						<?php if ( ! $row->user_id ) : ?>
							<input type="hidden" name="action" value="psource_chat_sanction_remove_ip"><input type="hidden" name="ip_address" value="<?php echo esc_attr( $row->ip_address ); ?>">
							<?php wp_nonce_field( 'psource_chat_sanction_remove_ip_' . $row->ip_address ); ?>
						<?php else : ?>
							<input type="hidden" name="action" value="psource_chat_sanction_remove"><input type="hidden" name="user_id" value="<?php echo esc_attr( $row->user_id ); ?>">
							<?php wp_nonce_field( 'psource_chat_sanction_remove_' . $row->user_id ); ?>
						<?php endif; ?>
						<button class="button" type="submit"><?php esc_html_e( 'Aufheben', 'psource-chat' ); ?></button>
					</form>
					<?php if ( $user && is_multisite() && is_super_admin() && current_user_can( 'manage_network_users' ) ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 's', $user->user_login, network_admin_url( 'users.php' ) ) ); ?>"><?php esc_html_e( 'In der Netzwerkverwaltung öffnen', 'psource-chat' ); ?></a>
					<?php endif; ?>
					</div></td>
				</tr>
			<?php endforeach; ?>
			<?php if ( ! $rows ) : ?><tr><td colspan="6" class="psource-sanctions-empty"><?php esc_html_e( 'Es sind noch keine Sperren oder Stummschaltungen vorhanden.', 'psource-chat' ); ?></td></tr><?php endif; ?>
			</tbody></table></div>
			<p class="psource-sanctions-no-results" hidden><?php esc_html_e( 'Keine passenden Einträge gefunden.', 'psource-chat' ); ?></p>
			</section>
			<dialog id="psource-sanction-edit-dialog" class="psource-sanctions-dialog" aria-labelledby="psource-sanction-edit-title">
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="psource-sanctions-form">
					<input type="hidden" name="action" value="psource_chat_sanction_edit">
					<input type="hidden" name="target"><input type="hidden" name="user_id"><input type="hidden" name="ip_address">
					<?php wp_nonce_field( 'psource_chat_sanction_edit' ); ?>
					<h2 id="psource-sanction-edit-title"><?php esc_html_e( 'Sperre bearbeiten', 'psource-chat' ); ?></h2>
					<p class="psource-sanctions-dialog-target"></p>
					<label><?php esc_html_e( 'Maßnahme', 'psource-chat' ); ?><select name="kind"><option value="mute"><?php esc_html_e( 'Stummschalten', 'psource-chat' ); ?></option><option value="ban"><?php esc_html_e( 'Bannen', 'psource-chat' ); ?></option></select></label>
					<label><?php esc_html_e( 'Dauer', 'psource-chat' ); ?><select name="duration_mode"><option value="keep"><?php esc_html_e( 'Bisherigen Ablauf beibehalten', 'psource-chat' ); ?></option><option value="custom"><?php esc_html_e( 'Neue Dauer ab jetzt', 'psource-chat' ); ?></option><option value="permanent"><?php esc_html_e( 'Dauerhafter Bann', 'psource-chat' ); ?></option></select></label>
					<label data-duration-field hidden><?php esc_html_e( 'Neue Dauer in Minuten', 'psource-chat' ); ?><input type="number" name="minutes" min="1" max="5256000" value="60" disabled></label>
					<label class="psource-sanctions-check" data-read-field><input type="checkbox" name="read_denied" value="1"> <?php esc_html_e( 'Auch Lesezugriff sperren', 'psource-chat' ); ?></label>
					<label><?php esc_html_e( 'Interner Grund', 'psource-chat' ); ?><textarea name="reason" rows="3"></textarea></label>
					<div class="psource-sanctions-dialog-actions"><button type="button" class="button" data-dialog-close><?php esc_html_e( 'Abbrechen', 'psource-chat' ); ?></button><button type="submit" class="button button-primary"><?php esc_html_e( 'Änderungen speichern', 'psource-chat' ); ?></button></div>
				</form>
			</dialog>
			<dialog id="psource-sanction-remove-dialog" class="psource-sanctions-dialog" aria-labelledby="psource-sanction-remove-title">
				<h2 id="psource-sanction-remove-title"><?php esc_html_e( 'Sperre aufheben?', 'psource-chat' ); ?></h2>
				<p><?php esc_html_e( 'Die Maßnahme für den folgenden Eintrag wird entfernt:', 'psource-chat' ); ?></p>
				<p class="psource-sanctions-dialog-target"></p>
				<div class="psource-sanctions-dialog-actions"><button type="button" class="button" data-dialog-close><?php esc_html_e( 'Abbrechen', 'psource-chat' ); ?></button><button type="button" class="button button-primary" data-confirm-remove><?php esc_html_e( 'Sperre aufheben', 'psource-chat' ); ?></button></div>
			</dialog>
		</div>
		<?php
	}
}
