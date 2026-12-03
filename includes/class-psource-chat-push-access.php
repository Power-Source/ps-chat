<?php
/**
 * Recipient-side access checks for Web Push.
 */
defined( 'ABSPATH' ) || exit;

class PSource_Chat_Push_Access {
	/**
	 * Check the authenticated recipient against a server-resolved session.
	 *
	 * This check is for requests made by the recipient, not background jobs:
	 * access filters can depend on the request's IP address and other context.
	 *
	 * @param int    $user_id Recipient.
	 * @param array  $session Server-resolved session.
	 * @param string $event Either message or invitation.
	 * @return bool|WP_Error
	 */
	public static function allowed( $user_id, $session, $event = 'message' ) {
		return self::check( $user_id, $session, $event, false );
	}

	/**
	 * Check a recipient without treating the sender's request as their request.
	 *
	 * @param int    $user_id Recipient.
	 * @param array  $session Server-resolved session.
	 * @param string $event Either message or invitation.
	 * @return bool|WP_Error
	 */
	public static function background_allowed( $user_id, $session, $event = 'message' ) {
		return self::check( $user_id, $session, $event, true );
	}

	private static function check( $user_id, $session, $event, $background ) {
		global $wpdb, $psource_chat;

		if ( ! is_int( $user_id ) || $user_id < 1 || ( ! $background && get_current_user_id() !== $user_id ) || ! get_userdata( $user_id )
			|| ! is_array( $session ) || empty( $session['id'] ) || empty( $session['session_type'] )
			|| ! isset( $session['blog_id'] ) || ! in_array( $event, array( 'message', 'invitation' ), true ) ) {
			return false;
		}
		$type = $session['session_type'];
		if ( ! in_array( $type, array( 'page', 'site', 'widget', 'dashboard', 'bp-group', 'private', 'network-site' ), true )
			|| ( $event === 'invitation' && $type !== 'private' )
			|| ( ! in_array( $type, array( 'private', 'network-site' ), true ) && ! ( $type === 'dashboard' && $session['id'] === 'dashboard-0' )
				&& (int) $session['blog_id'] !== get_current_blog_id() )
			|| ( ( in_array( $type, array( 'private', 'network-site' ), true ) || ( $type === 'dashboard' && $session['id'] === 'dashboard-0' ) )
				&& (int) $session['blog_id'] !== 0 ) ) {
			return false;
		}

		if ( ! empty( $session['access_provider'] ) ) {
			// Provider-specific permissions must not be inferred from the sender's session.
			return false;
		}
		if ( $background ) {
			$ip_allowed = PSource_Chat_Sanctions::background_read_allowed();
			if ( is_wp_error( $ip_allowed ) || ! $ip_allowed ) {
				return $ip_allowed;
			}
			if ( ! self::background_filters_supported() ) {
				return false;
			}
		}
		$restriction = PSource_Chat_Sanctions::active( $user_id );
		if ( is_wp_error( $restriction ) ) {
			return $restriction;
		}
		if ( $restriction && $restriction['kind'] === 'ban' && ! empty( $restriction['read_denied'] ) ) {
			return false;
		}
		$user = get_userdata( $user_id );
		$blocked = $psource_chat->chat_session_get_blocked_users( $session );
		if ( ! $psource_chat->chat_session_user_allowed( $user_id ) && ! empty( $user->user_email ) ) {
			$blocked = array_map( 'strtolower', array_filter( $blocked, 'is_string' ) );
			if ( in_array( strtolower( $user->user_email ), $blocked, true ) ) {
				return false;
			}
		}

		if ( $type === 'private' ) {
			if ( PSource_Chat_System::is_system_session( $session['id'] )
				&& ( $session['id'] !== PSource_Chat_System::session_id()
					|| ! in_array( $user_id, PSource_Chat_System::recipients(), true )
					|| ! PSource_Chat_System::eligible( $user_id ) ) ) {
				return false;
			}
			$row = $wpdb->get_row( $wpdb->prepare(
				'SELECT message, archived, deleted FROM ' . PSOURCE_Chat::tablename( 'message' )
					. ' WHERE blog_id=%d AND chat_id=%s AND session_type=%s AND auth_hash=%s LIMIT 1',
				0, $session['id'], 'invite', md5( (string) $user_id )
			) );
			if ( $wpdb->last_error ) {
				error_log( 'PS Chat: Web Push invitation lookup failed: ' . $wpdb->last_error );
				return new WP_Error( 'push_access_database', __( 'Die Chat-Berechtigung konnte nicht überprüft werden.', 'psource-chat' ) );
			}
			$invite = $row ? maybe_unserialize( $row->message ) : false;
			$status = is_array( $invite ) && isset( $invite['invite-status'] ) ? $invite['invite-status'] : '';
			if ( ! $row || $row->archived !== 'no' || $row->deleted !== 'no'
				|| $status !== ( $event === 'invitation' ? 'pending' : 'accepted' ) ) {
				return false;
			}
			$session['invite-info'] = array( 'message' => $invite );
			return $background || psource_chat_session_access( $session );
		}

		if ( $type === 'bp-group' ) {
			if ( ! preg_match( '/^bp-group-([1-9][0-9]*)$/D', $session['id'], $matches )
				|| ! function_exists( 'groups_is_user_member' )
				|| ! groups_is_user_member( $user_id, (int) $matches[1] ) ) {
				return false;
			}
		} else {
			if ( ! isset( $session['login_options'] ) || ! is_array( $session['login_options'] ) ) {
				return false;
			}
			$user = new WP_User( $user_id, '', get_current_blog_id() );
			if ( ! is_super_admin( $user_id ) ) {
				if ( is_multisite() && ! is_user_member_of_blog( $user_id, get_current_blog_id() ) ) {
					if ( ! in_array( 'network', $session['login_options'], true ) ) {
						return false;
					}
				} elseif ( ! array_intersect( (array) $user->roles, $session['login_options'] )
					&& ( ! in_array( 'current_user', $session['login_options'], true ) || empty( $user->roles ) ) ) {
					return false;
				}
			}
		}

		if ( $type === 'page' ) {
			$post_id = ! empty( $session['session_url'] ) ? url_to_postid( $session['session_url'] ) : 0;
			$post = $post_id ? get_post( $post_id ) : null;
			if ( ! $post || ! empty( $post->post_password ) || ! user_can( $user_id, 'read_post', $post_id ) ) {
				return false;
			}
		}
		return $background || psource_chat_session_access( $session );
	}

	private static function background_filters_supported() {
		global $wp_filter;
		if ( ! isset( $wp_filter['psource_chat_session_access'] ) ) {
			return true;
		}
		$hook = $wp_filter['psource_chat_session_access'];
		if ( ! is_object( $hook ) || ! isset( $hook->callbacks ) || ! is_array( $hook->callbacks ) ) {
			return false;
		}
		$known = array(
			array( 'PSource_Chat_System', 'session_access' ),
			array( 'PSource_Chat_Sanctions', 'filter_session_access' ),
		);
		foreach ( $hook->callbacks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( ! isset( $callback['function'] ) || ! in_array( $callback['function'], $known, true ) ) {
					return false;
				}
			}
		}
		return true;
	}
}
