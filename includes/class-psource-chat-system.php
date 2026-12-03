<?php
/**
 * Private system notifications for selected site moderators.
 */
defined( 'ABSPATH' ) || exit;

class PSource_Chat_System {
	public static function boot() {
		add_filter( 'psource_chat_session_access', array( __CLASS__, 'session_access' ), 90, 2 );
	}

	public static function session_id() {
		return 'private-ps-system-' . get_current_blog_id();
	}

	public static function is_system_session( $id ) {
		return is_string( $id ) && strpos( $id, 'private-ps-system-' ) === 0;
	}

	public static function recipients() {
		$options = get_option( 'psource-chat-global', array() );
		return isset( $options['reports_system_recipients'] ) && is_array( $options['reports_system_recipients'] )
			? array_map( 'intval', $options['reports_system_recipients'] ) : array();
	}

	public static function eligible( $user_id ) {
		$user = get_userdata( $user_id );
		if ( ! $user || ( is_multisite() && ! is_user_member_of_blog( $user_id, get_current_blog_id() ) && ! is_super_admin( $user_id ) ) ) {
			return false;
		}
		$user = new WP_User( $user_id, '', get_current_blog_id() );
		$options = get_option( 'psource-chat-site', array() );
		$roles = isset( $options['moderator_roles'] ) && is_array( $options['moderator_roles'] ) ? $options['moderator_roles'] : array();
		return user_can( $user, 'manage_options' ) || (bool) array_intersect( (array) $user->roles, $roles );
	}

	public static function recipient_hashes() {
		$hashes = array();
		foreach ( array_unique( self::recipients() ) as $user_id ) {
			if ( self::eligible( $user_id ) ) {
				$hashes[] = md5( (string) $user_id );
			}
		}
		return $hashes;
	}

	public static function session_access( $allowed, $session ) {
		if ( empty( $session['id'] ) || ! self::is_system_session( $session['id'] ) ) {
			return $allowed;
		}
		$user_id = get_current_user_id();
		return $allowed && $session['id'] === self::session_id()
			&& isset( $session['session_type'], $session['blog_id'] )
			&& $session['session_type'] === 'private' && (int) $session['blog_id'] === 0
			&& $user_id && in_array( $user_id, self::recipients(), true ) && self::eligible( $user_id );
	}

	/**
	 * Add a neutral notification to the site's shared system conversation.
	 *
	 * @return true|WP_Error
	 */
	public static function notify() {
		global $wpdb;
		$selected = self::recipients();
		if ( ! $selected ) {
			return true;
		}
		$recipients = array_filter( $selected, array( __CLASS__, 'eligible' ) );
		if ( ! $recipients ) {
			error_log( 'PS Chat: no selected system notification recipient is currently eligible.' );
			return new WP_Error( 'system_chat_recipients', __( 'Für die Systembenachrichtigung ist kein berechtigter Empfänger verfügbar.', 'psource-chat' ) );
		}
		$table = PSOURCE_Chat::tablename( 'message' );
		$id = self::session_id();
		$database = defined( 'DB_NAME' ) ? DB_NAME : '';
		$lock = 'ps-chat-system-' . substr( hash( 'sha256', $database . ':' . $wpdb->base_prefix . ':' . get_current_blog_id() ), 0, 32 );
		$locked = $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, %d)', $lock, 5 ) );
		if ( (string) $locked !== '1' ) {
			error_log( 'PS Chat: system notification lock failed: ' . $wpdb->last_error );
			return new WP_Error( 'system_chat_database', __( 'Die Systembenachrichtigung konnte nicht zugestellt werden.', 'psource-chat' ) );
		}
		try {
			$host = array( 'name' => __( 'System', 'psource-chat' ), 'auth_hash' => md5( 'ps-chat-system-' . get_current_blog_id() ), 'type' => 'system', 'avatar' => '' );
			$invitation = array( 'host' => $host, 'invite-status' => 'accepted' );

			foreach ( array_unique( $recipients ) as $user_id ) {
				$user = get_userdata( $user_id );
				$hash = md5( (string) $user_id );
				$existing = $wpdb->get_row( $wpdb->prepare(
					"SELECT id, message, archived, deleted FROM $table WHERE blog_id=%d AND chat_id=%s AND session_type=%s AND auth_hash=%s LIMIT 1",
					0, $id, 'invite', $hash
				) );
				if ( $wpdb->last_error ) {
					error_log( 'PS Chat: system invitation lookup failed: ' . $wpdb->last_error );
					return new WP_Error( 'system_chat_database', __( 'Die Systembenachrichtigung konnte nicht zugestellt werden.', 'psource-chat' ) );
				}
				$current = $existing ? maybe_unserialize( $existing->message ) : false;
				if ( $existing && $existing->archived === 'no' && $existing->deleted !== '' && is_array( $current ) && isset( $current['invite-status'] ) && $current['invite-status'] === 'accepted' ) {
					continue;
				}
				$row = array(
					'timestamp' => current_time( 'mysql', true ), 'name' => $user->display_name,
					'avatar' => PSource_Chat_Avatar::get_avatar( $user_id ), 'auth_hash' => $hash, 'ip_address' => '',
					'message' => maybe_serialize( $invitation ), 'moderator' => 'yes', 'deleted' => 'no',
					'archived' => 'no', 'user_type' => 'wordpress',
				);
				$result = $existing
					? $wpdb->update( $table, $row, array( 'id' => (int) $existing->id ), array_fill( 0, count( $row ), '%s' ), array( '%d' ) )
					: $wpdb->insert( $table, array_merge( array( 'blog_id' => 0, 'chat_id' => $id, 'session_type' => 'invite', 'log_id' => 0 ), $row ), array_merge( array( '%d', '%s', '%s', '%d' ), array_fill( 0, count( $row ), '%s' ) ) );
				if ( $result === false ) {
					error_log( 'PS Chat: system invitation save failed: ' . $wpdb->last_error );
					return new WP_Error( 'system_chat_database', __( 'Die Systembenachrichtigung konnte nicht zugestellt werden.', 'psource-chat' ) );
				}
			}
			$result = $wpdb->insert( $table, array(
				'blog_id' => 0, 'chat_id' => $id, 'session_type' => 'private',
				'timestamp' => current_time( 'mysql', true ), 'name' => $host['name'], 'avatar' => '',
				'auth_hash' => $host['auth_hash'], 'user_type' => 'system', 'ip_address' => '',
				'message' => __( 'Eine neue Chatmeldung wurde erstellt. Bitte prüfe PS Support.', 'psource-chat' ),
				'moderator' => 'yes', 'deleted' => 'no', 'archived' => 'no', 'log_id' => 0,
			), array( '%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d' ) );
			if ( $result === false ) {
				error_log( 'PS Chat: system notification save failed: ' . $wpdb->last_error );
				return new WP_Error( 'system_chat_database', __( 'Die Systembenachrichtigung konnte nicht zugestellt werden.', 'psource-chat' ) );
			}
			return true;
		} finally {
			$released = $wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock ) );
			if ( (string) $released !== '1' ) {
				error_log( 'PS Chat: system notification lock release failed: ' . $wpdb->last_error );
			}
		}
	}
}
