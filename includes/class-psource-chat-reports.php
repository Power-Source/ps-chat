<?php
/**
 * Ticket reports for messages in the regular chat.
 */
defined( 'ABSPATH' ) || exit;

class PSource_Chat_Reports {
	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_post_psource_chat_report_moderate', array( __CLASS__, 'moderate' ) );
		add_action( 'support_system_delete_ticket', array( __CLASS__, 'delete_report_data' ), 10, 2 );
	}

	public static function admin_menu() {
		add_submenu_page( null, __( 'Chat-Meldung moderieren', 'psource-chat' ), __( 'Chat-Meldung moderieren', 'psource-chat' ), 'read', 'psource-chat-report-action', array( __CLASS__, 'admin_page' ) );
	}

	private static function authorized_report( $ticket_id, $moderation = false ) {
		if ( ! function_exists( 'psource_support_get_ticket' ) || ! function_exists( 'psource_support_get_ticket_meta' )
			|| ! function_exists( 'psource_support_current_user_can' ) || ( $moderation && ! PSource_Chat_Sanctions::is_site_moderator() )
			|| ! psource_support_current_user_can( 'update_ticket', $ticket_id ) ) {
			return false;
		}
		$ticket = psource_support_get_ticket( $ticket_id );
		$report = psource_support_get_ticket_meta( $ticket_id, 'ps_chat_report', true );
		if ( ! $ticket || (int) $ticket->site_id !== ( is_multisite() ? get_current_network_id() : 1 )
			|| (int) $ticket->blog_id !== get_current_blog_id() || ! is_array( $report )
			|| empty( $report['origin_blog'] ) || (int) $report['origin_blog'] !== get_current_blog_id()
			|| empty( $report['message_id'] ) || empty( $report['id'] ) || ! isset( $report['blog_id'], $report['session_type'] )
			|| ! isset( $report['rows'] ) || ! is_array( $report['rows'] )
			|| ! in_array( $report['session_type'], array( 'page', 'site', 'widget', 'dashboard', 'network-site', 'bp-group', 'private' ), true ) ) {
			return false;
		}
		return $report;
	}

	public static function delete_report_data( $ticket_id, $ticket ) {
		if ( ! function_exists( 'psource_support_get_ticket_meta' ) || ! function_exists( 'psource_support_delete_ticket_meta' ) ) return;
		$report = psource_support_get_ticket_meta( $ticket_id, 'ps_chat_report', true );
		if ( ! is_array( $report ) || empty( $report['origin_blog'] ) || empty( $report['reporter_id'] ) || empty( $report['message_id'] ) ) return;
		$switched = is_multisite() && get_current_blog_id() !== (int) $report['origin_blog'];
		if ( $switched ) switch_to_blog( (int) $report['origin_blog'] );
		$key = self::dedup_key( $report['origin_blog'], $report['reporter_id'], $report['message_id'] );
		if ( (int) get_option( $key, 0 ) === (int) $ticket_id ) delete_option( $key );
		if ( $switched ) restore_current_blog();
		psource_support_delete_ticket_meta( $ticket_id, 'ps_chat_report' );
	}

	private static function dedup_key( $blog_id, $user_id, $message_id ) {
		return 'ps_chat_report_' . hash( 'sha256', $blog_id . ':' . $user_id . ':' . $message_id );
	}

	private static function reported_message( $report ) {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare(
			'SELECT * FROM ' . PSOURCE_Chat::tablename( 'message' ) . " WHERE id=%d AND blog_id=%d AND chat_id=%s AND session_type=%s AND archived='no' LIMIT 1",
			$report['message_id'], $report['blog_id'], $report['id'], $report['session_type']
		) );
		if ( $wpdb->last_error ) {
			error_log( 'PS Chat: reported message moderation lookup failed: ' . $wpdb->last_error );
			return new WP_Error( 'report_database', __( 'Die Nachricht konnte nicht geladen werden.', 'psource-chat' ) );
		}
		return $row ?: new WP_Error( 'report_missing', __( 'Die Nachricht ist nicht mehr verfügbar.', 'psource-chat' ) );
	}

	public static function admin_page() {
		$ticket_id = isset( $_GET['ticket'] ) ? absint( $_GET['ticket'] ) : 0;
		$report = self::authorized_report( $ticket_id );
		if ( ! $report ) wp_die( esc_html__( 'Keine Berechtigung für diese Meldung.', 'psource-chat' ), '', array( 'response' => 403 ) );
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Chat-Meldung moderieren', 'psource-chat' ); ?></h1>
			<p><?php esc_html_e( 'Vertraulicher Verlauf zum Meldezeitpunkt:', 'psource-chat' ); ?></p>
			<?php if ( ! empty( $report['session_url'] ) ) : ?>
				<p><a href="<?php echo esc_url( $report['session_url'] ); ?>"><?php esc_html_e( 'Chat öffnen', 'psource-chat' ); ?></a></p>
			<?php endif; ?>
			<?php foreach ( array( 'reporter_id' => __( 'Meldendes Konto', 'psource-chat' ), 'author_id' => __( 'Gemeldetes Konto', 'psource-chat' ) ) as $key => $label ) : ?>
				<?php if ( ! empty( $report[ $key ] ) ) : ?>
					<p><?php echo esc_html( $label ); ?>: <a href="<?php echo esc_url( add_query_arg( 'user_id', $report[ $key ], admin_url( 'user-edit.php' ) ) ); ?>"><?php echo esc_html( (string) $report[ $key ] ); ?></a></p>
				<?php endif; ?>
			<?php endforeach; ?>
			<?php foreach ( (array) $report['rows'] as $entry ) : ?>
				<p><?php echo esc_html( $entry ); ?></p>
			<?php endforeach; ?>
			<?php if ( isset( $_GET['moderated'] ) && $_GET['moderated'] === '1' ) : ?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Die Maßnahme wurde gespeichert.', 'psource-chat' ); ?></p></div>
			<?php endif; ?>
			<?php if ( PSource_Chat_Sanctions::is_site_moderator() ) : ?>
			<?php $row = self::reported_message( $report ); ?>
			<?php if ( is_wp_error( $row ) ) : ?>
				<p><?php echo esc_html( $row->get_error_message() ); ?></p>
			<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="psource_chat_report_moderate">
				<input type="hidden" name="ticket_id" value="<?php echo esc_attr( $ticket_id ); ?>">
				<?php wp_nonce_field( 'psource_chat_report_moderate_' . $ticket_id ); ?>
				<p><label><?php esc_html_e( 'Dauer in Minuten (0 für dauerhaften Bann)', 'psource-chat' ); ?> <input type="number" name="minutes" min="0" max="5256000" value="60"></label></p>
				<p><label><input type="checkbox" name="read_denied" value="1"> <?php esc_html_e( 'Beim Bann auch Lesezugriff sperren', 'psource-chat' ); ?></label></p>
				<p><label><?php esc_html_e( 'Interner Grund', 'psource-chat' ); ?><br><textarea name="reason" rows="3" cols="50"></textarea></label></p>
				<?php if ( $row->user_type === 'public_user' ) : ?>
					<p><?php esc_html_e( 'Eine Gastmaßnahme betrifft die IP-Adresse und möglicherweise weitere Personen am selben Anschluss.', 'psource-chat' ); ?></p>
				<?php endif; ?>
				<button class="button" type="submit" name="moderation_action" value="hide"><?php esc_html_e( 'Nachricht ausblenden', 'psource-chat' ); ?></button>
				<button class="button" type="submit" name="moderation_action" value="mute"><?php esc_html_e( 'Stummschalten', 'psource-chat' ); ?></button>
				<button class="button" type="submit" name="moderation_action" value="ban"><?php esc_html_e( 'Bannen', 'psource-chat' ); ?></button>
			</form>
			<?php endif; ?>
			<?php else : ?>
				<p><?php esc_html_e( 'Für Moderationsaktionen ist zusätzlich eine Chat-Moderationsberechtigung auf dieser Website erforderlich.', 'psource-chat' ); ?></p>
			<?php endif; ?>
		</div>
		<?php
	}

	public static function moderate() {
		global $wpdb, $psource_chat;
		$ticket_id = isset( $_POST['ticket_id'] ) ? absint( $_POST['ticket_id'] ) : 0;
		check_admin_referer( 'psource_chat_report_moderate_' . $ticket_id );
		$report = self::authorized_report( $ticket_id, true );
		if ( ! $report ) wp_die( esc_html__( 'Keine Berechtigung für diese Meldung.', 'psource-chat' ), '', array( 'response' => 403 ) );
		$row = self::reported_message( $report );
		if ( is_wp_error( $row ) ) wp_die( esc_html( $row->get_error_message() ) );
		$action = isset( $_POST['moderation_action'] ) && is_string( $_POST['moderation_action'] ) ? sanitize_key( wp_unslash( $_POST['moderation_action'] ) ) : '';
		if ( $action === 'hide' ) {
			$result = $wpdb->update( PSOURCE_Chat::tablename( 'message' ), array( 'deleted' => 'yes' ), array(
				'id' => $row->id, 'blog_id' => $report['blog_id'], 'chat_id' => $report['id'], 'session_type' => $report['session_type'], 'archived' => 'no',
			), array( '%s' ) );
			if ( $result === false ) {
				error_log( 'PS Chat: report hide failed: ' . $wpdb->last_error );
				wp_die( esc_html__( 'Die Nachricht konnte nicht ausgeblendet werden.', 'psource-chat' ) );
			}
			if ( ! $psource_chat->chat_session_update_message_rows_deleted( $report ) ) {
				wp_die( esc_html__( 'Die Nachricht wurde ausgeblendet, aber die Anzeige konnte nicht aktualisiert werden.', 'psource-chat' ) );
			}
		} elseif ( in_array( $action, array( 'mute', 'ban' ), true ) ) {
			$minutes = isset( $_POST['minutes'] ) && is_string( $_POST['minutes'] ) ? wp_unslash( $_POST['minutes'] ) : '';
			$reason = isset( $_POST['reason'] ) && is_string( $_POST['reason'] ) ? sanitize_textarea_field( wp_unslash( $_POST['reason'] ) ) : '';
			if ( ! preg_match( '/^(?:0|[1-9][0-9]{0,6})$/D', $minutes ) ) wp_die( esc_html__( 'Die Sperrdauer ist ungültig.', 'psource-chat' ) );
			if ( $row->user_type === 'wordpress' ) {
				$user_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE MD5(ID)=%s LIMIT 1", $row->auth_hash ) );
				if ( $wpdb->last_error ) {
					error_log( 'PS Chat: reported author lookup failed: ' . $wpdb->last_error );
					wp_die( esc_html__( 'Der Benutzer konnte nicht überprüft werden.', 'psource-chat' ) );
				}
				$result = PSource_Chat_Sanctions::save( $user_id, $action, (int) $minutes, ! empty( $_POST['read_denied'] ), $reason );
			} elseif ( $row->user_type === 'public_user' && ! empty( $row->ip_verified ) ) {
				$result = PSource_Chat_Sanctions::save_ip( $row->ip_address, $action, (int) $minutes, ! empty( $_POST['read_denied'] ), $reason );
			} else {
				wp_die( esc_html__( 'Für diese Nachricht ist kein überprüfbares Ziel verfügbar.', 'psource-chat' ) );
			}
			if ( is_wp_error( $result ) ) wp_die( esc_html( $result->get_error_message() ) );
		} else {
			wp_die( esc_html__( 'Ungültige Moderationsaktion.', 'psource-chat' ) );
		}
		wp_safe_redirect( add_query_arg( array( 'page' => 'psource-chat-report-action', 'ticket' => $ticket_id, 'moderated' => 1 ), admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function categories() {
		if ( ! function_exists( 'psource_support_get_ticket_categories' ) ) {
			return array();
		}
		$scopes = array( 0 );
		if ( is_multisite() && function_exists( 'psource_support_get_subsite_front_settings' ) ) {
			$site = psource_support_get_subsite_front_settings();
			if ( $site && ! empty( $site['tickets_enabled'] ) ) {
				$scopes[] = get_current_blog_id();
			}
		}
		$result = array();
		foreach ( $scopes as $scope ) {
			foreach ( psource_support_get_ticket_categories( array( 'blog_id' => $scope ) ) as $category ) {
				if ( $category && (int) $category->blog_id === (int) $scope ) {
					$result[ $scope . ':' . (int) $category->cat_id ] = sprintf(
						'%s: %s',
						$scope || ! is_multisite() ? __( 'Diese Website', 'psource-chat' ) : __( 'Netzwerk', 'psource-chat' ),
						$category->cat_name
					);
				}
			}
		}
		return $result;
	}

	/**
	 * Verify both access rules and actual participation; a session ID is not a credential.
	 *
	 * @param array $session Saved session.
	 * @return bool
	 */
	public static function can_report( $session ) {
		global $psource_chat, $wpdb;
		if ( ! is_user_logged_in() || ! isset( $session['id'], $session['blog_id'], $session['session_type'] )
			|| empty( $psource_chat->chat_auth['type'] ) || $psource_chat->chat_auth['type'] !== 'wordpress'
			|| empty( $psource_chat->chat_auth['auth_hash'] )
			|| ! hash_equals( md5( (string) get_current_user_id() ), $psource_chat->chat_auth['auth_hash'] )
			|| ! psource_chat_session_access( $session ) ) {
			return false;
		}
		$type = $session['session_type'];
		if ( $type === 'private' ) {
			return (int) $session['blog_id'] === 0 && (bool) $psource_chat->chat_private_invite_get_participant( $session['id'], get_current_user_id() );
		}
		if ( ! in_array( $type, array( 'page', 'site', 'widget', 'dashboard', 'network-site', 'bp-group' ), true ) ) {
			return false;
		}
		if ( $type === 'network-site' ? (int) $session['blog_id'] !== 0 : (int) $session['blog_id'] !== get_current_blog_id() ) {
			return false;
		}
		if ( $type === 'bp-group' ) {
			if ( ! preg_match( '/^bp-group-([1-9][0-9]*)$/D', $session['id'], $matches )
				|| ! function_exists( 'groups_is_user_member' ) || ! groups_is_user_member( get_current_user_id(), (int) $matches[1] ) ) {
				return false;
			}
		} else {
			$user = wp_get_current_user();
			$roles = isset( $session['login_options'] ) && is_array( $session['login_options'] ) ? $session['login_options'] : array();
			if ( ! is_super_admin() && ! array_intersect( $roles, (array) $user->roles )
				&& ! ( is_multisite() && in_array( 'network', $roles, true ) && ! is_user_member_of_blog( get_current_user_id(), get_current_blog_id() ) ) ) {
				return false;
			}
			if ( $type === 'page' ) {
				$post_id = ! empty( $session['session_url'] ) ? url_to_postid( $session['session_url'] ) : 0;
				if ( ! $post_id || ! current_user_can( 'read_post', $post_id ) || post_password_required( $post_id ) ) {
					return false;
				}
			}
		}
		$participant = $wpdb->get_var( $wpdb->prepare(
			'SELECT auth_hash FROM ' . PSOURCE_Chat::tablename( 'users' ) . " WHERE blog_id=%d AND chat_id=%s AND auth_hash=%s AND user_type='wordpress' AND last_polled > DATE_SUB(NOW(), INTERVAL 5 MINUTE) LIMIT 1",
			$session['blog_id'], $session['id'], $psource_chat->chat_auth['auth_hash']
		) );
		if ( $wpdb->last_error ) {
			error_log( 'PS Chat: report participation lookup failed: ' . $wpdb->last_error );
			return false;
		}
		return $participant === $psource_chat->chat_auth['auth_hash'];
	}

	/**
	 * @return WP_Error|array
	 */
	private static function context( $session, $message_id ) {
		global $wpdb, $psource_chat;
		$hidden_targets = PSource_Chat_Sanctions::hidden_targets();
		if ( is_wp_error( $hidden_targets ) ) {
			return $hidden_targets;
		}
		$table = PSOURCE_Chat::tablename( 'message' );
		$ip_verified = ! empty( $psource_chat->ip_moderation_schema_ready ) ? 'ip_verified' : '0 AS ip_verified';
		$row = $wpdb->get_row( $wpdb->prepare(
			"SELECT * FROM $table WHERE id=%d AND blog_id=%d AND chat_id=%s AND session_type=%s AND archived='no' AND deleted='no' LIMIT 1",
			$message_id, $session['blog_id'], $session['id'], $session['session_type']
		) );
		if ( $wpdb->last_error ) {
			error_log( 'PS Chat: reported message lookup failed: ' . $wpdb->last_error );
			return new WP_Error( 'report_database', __( 'Die Nachricht konnte nicht überprüft werden.', 'psource-chat' ) );
		}
		if ( ! $row || $row->user_type === 'system' || $row->auth_hash === md5( (string) get_current_user_id() ) || PSource_Chat_Sanctions::message_hidden( $row, $hidden_targets ) ) {
			return new WP_Error( 'report_message', __( 'Diese Nachricht kann nicht gemeldet werden.', 'psource-chat' ) );
		}
		$before = $wpdb->get_results( $wpdb->prepare(
			"SELECT id, timestamp, name, message, auth_hash, user_type, ip_address, $ip_verified FROM $table WHERE blog_id=%d AND chat_id=%s AND session_type=%s AND archived='no' AND deleted='no' AND (timestamp<%s OR (timestamp=%s AND id<%d)) ORDER BY timestamp DESC, id DESC LIMIT 20",
			$session['blog_id'], $session['id'], $session['session_type'], $row->timestamp, $row->timestamp, $row->id
		) );
		if ( $wpdb->last_error ) {
			error_log( 'PS Chat: report context lookup failed: ' . $wpdb->last_error );
			return new WP_Error( 'report_database', __( 'Der Chatverlauf konnte nicht geladen werden.', 'psource-chat' ) );
		}
		$after = $wpdb->get_results( $wpdb->prepare(
			"SELECT id, timestamp, name, message, auth_hash, user_type, ip_address, $ip_verified FROM $table WHERE blog_id=%d AND chat_id=%s AND session_type=%s AND archived='no' AND deleted='no' AND (timestamp>%s OR (timestamp=%s AND id>%d)) ORDER BY timestamp ASC, id ASC LIMIT 20",
			$session['blog_id'], $session['id'], $session['session_type'], $row->timestamp, $row->timestamp, $row->id
		) );
		if ( $wpdb->last_error ) {
			error_log( 'PS Chat: report context lookup failed: ' . $wpdb->last_error );
			return new WP_Error( 'report_database', __( 'Der Chatverlauf konnte nicht geladen werden.', 'psource-chat' ) );
		}
		$rows = array_merge( array_reverse( $before ), array( $row ), $after );
		$rows = array_values( array_filter( $rows, function ( $entry ) use ( $hidden_targets ) {
			return ! PSource_Chat_Sanctions::message_hidden( $entry, $hidden_targets );
		} ) );
		return array( 'message' => $row, 'rows' => $rows );
	}

	public static function submit( $session, $message_id, $reason_index ) {
		global $psource_chat, $wpdb;
		if ( $psource_chat->get_option( 'reports_enabled', 'global' ) !== 'enabled'
			|| ! function_exists( 'psource_support_insert_ticket' ) || ! function_exists( 'psource_support_insert_ticket_reply' )
			|| ! function_exists( 'psource_support_update_ticket_meta' ) || ! class_exists( 'PSource_Chat_Support' )
			|| get_site_option( 'ps_chat_support_schema' ) !== PSource_Chat_Support::VERSION ) {
			return new WP_Error( 'report_unavailable', __( 'Support-Meldungen sind nicht verfügbar.', 'psource-chat' ) );
		}
		if ( ! self::can_report( $session ) ) {
			return new WP_Error( 'report_access', __( 'Du darfst diese Nachricht nicht melden.', 'psource-chat' ) );
		}
		$reasons = $psource_chat->get_option( 'reports_reasons', 'global' );
		$category = $psource_chat->get_option( 'reports_category', 'global' );
		$categories = self::categories();
		if ( ! is_array( $reasons ) || ! isset( $reasons[ $reason_index ] ) || ! is_string( $reasons[ $reason_index ] )
			|| ! is_string( $category ) || ! isset( $categories[ $category ] ) || ! preg_match( '/^([0-9]+):([1-9][0-9]*)$/D', $category, $parts ) ) {
			return new WP_Error( 'report_settings', __( 'Meldegrund oder Support-Kategorie sind ungültig.', 'psource-chat' ) );
		}
		$context = self::context( $session, $message_id );
		if ( is_wp_error( $context ) ) return $context;
		$rate = PSource_Chat_Support::rate_limit( 'report:' . get_current_blog_id() . ':' . get_current_user_id(), 5, HOUR_IN_SECONDS );
		if ( is_wp_error( $rate ) ) return $rate;
		$author_id = 0;
		if ( $context['message']->user_type === 'wordpress' ) {
			$author_id = (int) $wpdb->get_var( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE MD5(ID)=%s LIMIT 1", $context['message']->auth_hash ) );
			if ( $wpdb->last_error ) {
				error_log( 'PS Chat: report author lookup failed: ' . $wpdb->last_error );
				return new WP_Error( 'report_database', __( 'Der Verfasser konnte nicht überprüft werden.', 'psource-chat' ) );
			}
		}
		$key = self::dedup_key( get_current_blog_id(), get_current_user_id(), $message_id );
		if ( ! add_option( $key, 'pending', '', 'no' ) ) {
			if ( get_option( $key, false ) === false ) {
				error_log( 'PS Chat: report deduplication could not be stored.' );
				return new WP_Error( 'report_database', __( 'Die Meldung konnte nicht gespeichert werden.', 'psource-chat' ) );
			}
			return new WP_Error( 'report_duplicate', __( 'Du hast diese Nachricht bereits gemeldet.', 'psource-chat' ) );
		}
		$had_override = array_key_exists( 'psource_support_data_blog_id_override', $GLOBALS );
		$old_override = $had_override ? $GLOBALS['psource_support_data_blog_id_override'] : null;
		$GLOBALS['psource_support_data_blog_id_override'] = (int) $parts[1];
		try {
			$valid_category = psource_support_get_ticket_category( (int) $parts[2] );
			$default = psource_support_get_default_ticket_category();
			if ( ! $valid_category || (int) $valid_category->blog_id !== (int) $parts[1] || ! $default ) {
				delete_option( $key );
				return new WP_Error( 'report_category', __( 'Die Support-Kategorie ist nicht mehr verfügbar.', 'psource-chat' ) );
			}
			$ticket = psource_support_insert_ticket( array(
				'user_id' => get_current_user_id(), 'blog_id' => get_current_blog_id(), 'cat_id' => (int) $parts[2],
				'title' => __( 'Meldung einer Chatnachricht', 'psource-chat' ),
				'message' => sprintf( __( 'Meldegrund: %s', 'psource-chat' ), $reasons[ $reason_index ] ),
			) );
			if ( is_wp_error( $ticket ) || ! $ticket ) {
				delete_option( $key );
				return new WP_Error( 'report_ticket', __( 'Das Support-Ticket konnte nicht erstellt werden.', 'psource-chat' ) );
			}
			update_option( $key, (int) $ticket, false );
			$metadata = array(
				'origin_blog' => get_current_blog_id(), 'message_id' => (int) $message_id,
				'id' => $session['id'], 'blog_id' => (int) $session['blog_id'], 'session_type' => $session['session_type'],
				'reporter_id' => get_current_user_id(), 'author_id' => $author_id,
				'session_url' => ! empty( $session['session_url'] ) ? esc_url_raw( $session['session_url'] ) : '',
				'rows' => array(),
			);
			foreach ( $context['rows'] as $row ) {
				$prefix = (int) $row->id === (int) $message_id ? '▶ ' : '';
				$metadata['rows'][] = $prefix . $row->timestamp . ' ' . $row->name . ': ' . wp_strip_all_tags( stripslashes( $row->message ) );
			}
			$stored = psource_support_update_ticket_meta( $ticket, 'ps_chat_report', wp_slash( $metadata ) );
			if ( ! $stored ) {
				error_log( 'PS Chat: report metadata failed for ticket ' . (int) $ticket );
				return new WP_Error( 'report_partial', sprintf( __( 'Ticket #%d wurde erstellt, aber die Moderationsdaten konnten nicht gespeichert werden. Bitte den Support kontaktieren.', 'psource-chat' ), $ticket ) );
			}
			$url = add_query_arg( array( 'page' => 'psource-chat-report-action', 'ticket' => (int) $ticket ), admin_url( 'admin.php' ) );
			$note = '<p><a href="' . esc_url( $url ) . '">' . esc_html__( 'Vertraulichen Chatkontext und Moderationsaktionen öffnen', 'psource-chat' ) . '</a></p>';
			$reply = psource_support_insert_ticket_reply( $ticket, array( 'poster_id' => get_current_user_id(), 'message' => $note, 'is_internal' => 1, 'send_emails' => false ) );
			if ( ! $reply || is_wp_error( $reply ) ) {
				error_log( 'PS Chat: report internal note failed for ticket ' . (int) $ticket );
				return new WP_Error( 'report_partial', sprintf( __( 'Ticket #%d wurde erstellt, aber der Chatkontext konnte nicht gespeichert werden. Bitte den Support kontaktieren.', 'psource-chat' ), $ticket ) );
			}
			$notification = PSource_Chat_System::notify();
			if ( is_wp_error( $notification ) ) {
				return new WP_Error( 'report_partial', sprintf( __( 'Ticket #%d wurde erstellt, aber die Systembenachrichtigung konnte nicht zugestellt werden. Bitte den Support kontaktieren.', 'psource-chat' ), $ticket ) );
			}
			return array( 'ticket_id' => (int) $ticket, 'url' => psource_support_get_user_ticket_url( $ticket, get_current_user_id() ) );
		} finally {
			if ( $had_override ) $GLOBALS['psource_support_data_blog_id_override'] = $old_override;
			else unset( $GLOBALS['psource_support_data_blog_id_override'] );
		}
	}
}
