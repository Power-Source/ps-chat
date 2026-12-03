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
		add_action( 'admin_post_psource_chat_sanction_save', array( __CLASS__, 'save_from_admin' ) );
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
	public static function save_ip( $ip, $kind, $minutes, $read_denied, $reason ) {
		global $wpdb, $psource_chat;
		if ( get_site_option( 'psource_chat_sanctions_schema' ) !== self::SCHEMA_VERSION ) {
			return new WP_Error( 'sanctions_unavailable', __( 'Die Sperrverwaltung ist nicht verfügbar.', 'psource-chat' ) );
		}
		if ( ! is_string( $ip ) || ! filter_var( $ip, FILTER_VALIDATE_IP )
			|| ! in_array( $kind, array( 'mute', 'ban' ), true ) || ! is_int( $minutes ) || $minutes < 0 || ( $minutes === 0 && $kind !== 'ban' ) || $minutes > 5256000 ) {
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
			$minutes === 0 ? 0 : $now + $minutes * 60, get_current_user_id(), $now, $reason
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
	public static function save( $user_id, $kind, $minutes, $read_denied, $reason ) {
		global $wpdb, $psource_chat;
		if ( get_site_option( 'psource_chat_sanctions_schema' ) !== self::SCHEMA_VERSION ) {
			return new WP_Error( 'sanctions_unavailable', __( 'Die Sperrverwaltung ist nicht verfügbar.', 'psource-chat' ) );
		}
		if ( ! is_int( $user_id ) || ! is_int( $minutes ) || ! $user_id || ! get_userdata( $user_id ) || $user_id === get_current_user_id()
			|| ! in_array( $kind, array( 'mute', 'ban' ), true ) || $minutes < 0 || ( $minutes === 0 && $kind !== 'ban' ) || $minutes > 5256000 ) {
			return new WP_Error( 'invalid_sanction', __( 'Benutzer oder Sperrdauer sind ungültig.', 'psource-chat' ) );
		}
		if ( isset( $psource_chat ) && $psource_chat->chat_session_user_allowed( $user_id ) ) {
			return new WP_Error( 'allowed_user', __( 'Dieses Konto steht auf der Ausnahmeliste.', 'psource-chat' ) );
		}
		$now = time();
		$result = $wpdb->query( $wpdb->prepare(
			'INSERT INTO ' . self::table() . ' (blog_id,user_id,kind,read_denied,expires_at,created_by,updated_at,reason) VALUES (%d,%d,%s,%d,%d,%d,%d,%s) ON DUPLICATE KEY UPDATE kind=VALUES(kind),read_denied=VALUES(read_denied),expires_at=VALUES(expires_at),created_by=VALUES(created_by),updated_at=VALUES(updated_at),reason=VALUES(reason)',
			get_current_blog_id(), $user_id, $kind, $kind === 'ban' && $read_denied ? 1 : 0,
			$minutes === 0 ? 0 : $now + $minutes * 60, get_current_user_id(), $now, $reason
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
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Chat-Sperren', 'psource-chat' ); ?></h1>
			<p><?php esc_html_e( 'Diese Sperren gelten nur für diese Website, auch für den gemeinsamen Netzwerk-Chat.', 'psource-chat' ); ?></p>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=chat_settings_panel_global#psource_chat_blocked_ip_addresses_panel' ) ); ?>"><?php esc_html_e( 'Vorhandene IP- und E-Mail-Sperrlisten verwalten', 'psource-chat' ); ?></a></p>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="psource_chat_moderation_policy">
				<?php wp_nonce_field( 'psource_chat_moderation_policy' ); ?>
				<label for="psource-chat-mute-visibility"><?php esc_html_e( 'Stufe für Stummschaltungen', 'psource-chat' ); ?></label>
				<select id="psource-chat-mute-visibility" name="mute_visibility">
					<option value="block" <?php selected( get_option( 'psource_chat_mute_visibility', 'block' ), 'block' ); ?>><?php esc_html_e( 'Schreiben sperren', 'psource-chat' ); ?></option>
					<option value="hide" <?php selected( get_option( 'psource_chat_mute_visibility', 'block' ), 'hide' ); ?>><?php esc_html_e( 'Schreiben sperren und vorhandene Nachrichten bis zur Aufhebung ausblenden', 'psource-chat' ); ?></option>
				</select>
				<?php submit_button( __( 'Moderationsstufe speichern', 'psource-chat' ), 'secondary', 'submit', false ); ?>
			</form>
			<?php if ( isset( $_GET['notice'] ) && in_array( $_GET['notice'], array( 'saved', 'removed' ), true ) ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Die Sperrliste wurde aktualisiert.', 'psource-chat' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="psource_chat_sanction_save">
				<?php wp_nonce_field( 'psource_chat_sanction_save' ); ?>
				<p><label><?php esc_html_e( 'WordPress-Benutzer-ID', 'psource-chat' ); ?> <input type="number" name="user_id" min="1" required></label></p>
				<p><label><?php esc_html_e( 'Maßnahme', 'psource-chat' ); ?> <select name="kind"><option value="mute"><?php esc_html_e( 'Stummschalten', 'psource-chat' ); ?></option><option value="ban"><?php esc_html_e( 'Bannen', 'psource-chat' ); ?></option></select></label></p>
				<p><label><?php esc_html_e( 'Dauer in Minuten (0 für dauerhaften Bann)', 'psource-chat' ); ?> <input type="number" name="minutes" min="0" max="5256000" required></label></p>
				<p><label><input type="checkbox" name="read_denied" value="1"> <?php esc_html_e( 'Beim Bann auch Lesezugriff sperren', 'psource-chat' ); ?></label></p>
				<p><label><?php esc_html_e( 'Interner Grund', 'psource-chat' ); ?><br><textarea name="reason" rows="3" cols="50"></textarea></label></p>
				<?php submit_button( __( 'Sperre speichern', 'psource-chat' ) ); ?>
			</form>
			<h2><?php esc_html_e( 'Sperrliste', 'psource-chat' ); ?></h2>
			<table class="widefat striped"><thead><tr>
				<th><?php esc_html_e( 'Benutzer', 'psource-chat' ); ?></th><th><?php esc_html_e( 'Maßnahme', 'psource-chat' ); ?></th><th><?php esc_html_e( 'Lesezugriff', 'psource-chat' ); ?></th><th><?php esc_html_e( 'Ablauf', 'psource-chat' ); ?></th><th><?php esc_html_e( 'Grund', 'psource-chat' ); ?></th><th><?php esc_html_e( 'Aktion', 'psource-chat' ); ?></th>
			</tr></thead><tbody>
			<?php foreach ( $rows as $row ) : $user = $row->user_id ? get_userdata( $row->user_id ) : false; ?>
				<tr>
					<td><?php echo ! $row->user_id ? esc_html( sprintf( __( 'Gast-IP: %s', 'psource-chat' ), $row->ip_address ) ) : ( $user ? esc_html( $user->display_name . ' (#' . $row->user_id . ')' ) : esc_html( sprintf( __( 'WordPress-Konto gelöscht (#%d)', 'psource-chat' ), $row->user_id ) ) ); ?></td>
					<td><?php echo esc_html( $row->kind === 'ban' ? __( 'Bann', 'psource-chat' ) : __( 'Stummschaltung', 'psource-chat' ) ); ?></td>
					<td><?php echo esc_html( $row->read_denied ? __( 'Gesperrt', 'psource-chat' ) : __( 'Erlaubt', 'psource-chat' ) ); ?></td>
					<td><?php if ( (int) $row->expires_at === 0 ) : echo esc_html__( 'Dauerhaft', 'psource-chat' ); else : echo esc_html( function_exists( 'wp_date' ) ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $row->expires_at ) : date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $row->expires_at + (int) ( get_option( 'gmt_offset' ) * 3600 ) ) ); if ( (int) $row->expires_at <= time() ) echo ' (' . esc_html__( 'abgelaufen', 'psource-chat' ) . ')'; endif; ?></td>
					<td><?php echo esc_html( $row->reason ); ?></td>
					<td><form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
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
					</td>
				</tr>
			<?php endforeach; ?>
			</tbody></table>
		</div>
		<?php
	}
}
