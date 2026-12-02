<?php
/**
 * Guest-data retention and privacy-policy helpers for PS Chat.
 *
 * @package PSource_Chat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PSource_Chat_Privacy {

	const CLEANUP_HOOK = 'psource_chat_cleanup_guest_data';

	public static function boot() {
		add_action( 'init', array( __CLASS__, 'schedule_cleanup' ) );
		add_action( self::CLEANUP_HOOK, array( __CLASS__, 'cleanup_expired_guest_data' ) );
		add_action( 'admin_init', array( __CLASS__, 'add_privacy_policy_content' ) );
	}

	public static function schedule_cleanup() {
		if ( ! wp_next_scheduled( self::CLEANUP_HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::CLEANUP_HOOK );
		}
	}

	public static function deactivate() {
		wp_clear_scheduled_hook( self::CLEANUP_HOOK );
	}

	public static function cleanup_expired_guest_data() {
		global $wpdb;

		$message_table = PSOURCE_Chat::tablename( 'message' );
		$blog_id = get_current_blog_id();
		$session_types = array( 'page', 'site', 'widget', 'bp-group', 'network-site' );

		foreach ( $session_types as $session_type ) {
			if ( 'network-site' === $session_type && is_multisite() && ! is_main_site() ) {
				continue;
			}

			$settings = self::get_settings( $session_type );
			if ( ! isset( $settings['public_user_retention'] ) || $settings['public_user_retention'] !== 'inactivity' ) {
				continue;
			}

			$session_blog_id = 'network-site' === $session_type ? 0 : $blog_id;
			$retention_days = isset( $settings['public_user_retention_days'] ) ? absint( $settings['public_user_retention_days'] ) : 30;
			$retention_days = max( 1, min( 3650, $retention_days ) );
			$rows = $wpdb->get_results( $wpdb->prepare(
				"SELECT chat_id, auth_hash FROM `{$message_table}`
				WHERE blog_id = %d AND session_type = %s AND user_type = 'public_user' AND auth_hash <> ''
				GROUP BY chat_id, auth_hash
				HAVING MAX(timestamp) < DATE_SUB(NOW(), INTERVAL %d DAY)
				ORDER BY MAX(timestamp) ASC
				LIMIT 500",
				$session_blog_id,
				$session_type,
				$retention_days
			) );

			if ( null === $rows ) {
				error_log( 'PS Chat guest retention: could not find expired guest data: ' . $wpdb->last_error );
				continue;
			}

			$action = isset( $settings['public_user_retention_action'] ) && $settings['public_user_retention_action'] === 'anonymize' ? 'anonymize' : 'delete';
			foreach ( $rows as $row ) {
				self::purge_guest_data( $session_blog_id, $row->chat_id, $session_type, $row->auth_hash, $action );
			}
		}
	}

	public static function purge_guest_data( $blog_id, $chat_id, $session_type, $auth_hash, $action ) {
		global $wpdb;

		if ( ! is_numeric( $blog_id ) || (int) $blog_id < 0 || empty( $chat_id ) || empty( $auth_hash ) || ! in_array( $action, array( 'delete', 'anonymize' ), true ) ) {
			return false;
		}

		$message_table = PSOURCE_Chat::tablename( 'message' );
		$user_table = PSOURCE_Chat::tablename( 'users' );
		$where = array(
			'blog_id'     => absint( $blog_id ),
			'chat_id'     => $chat_id,
			'session_type'=> $session_type,
			'auth_hash'   => $auth_hash,
			'user_type'   => 'public_user',
		);
		$formats = array( '%d', '%s', '%s', '%s', '%s' );

		if ( 'delete' === $action ) {
			$messages = $wpdb->get_col( $wpdb->prepare(
				"SELECT message FROM `{$message_table}`
				WHERE blog_id = %d AND chat_id = %s AND session_type = %s AND auth_hash = %s AND user_type = 'public_user'",
				$where['blog_id'],
				$where['chat_id'],
				$where['session_type'],
				$where['auth_hash']
			) );
			if ( null === $messages ) {
				error_log( 'PS Chat guest retention: could not read guest messages: ' . $wpdb->last_error );
				return false;
			}

			if ( class_exists( 'PSource_Chat_Upload' ) ) {
				PSource_Chat_Upload::cleanup_guest_message_files( $chat_id, $messages, $where['blog_id'], $chat_id, $session_type, $auth_hash );
			}

			$deleted = $wpdb->delete( $message_table, $where, $formats );
			if ( false === $deleted ) {
				error_log( 'PS Chat guest retention: could not delete guest messages: ' . $wpdb->last_error );
				return false;
			}
		} else {
			$updated = $wpdb->update(
				$message_table,
				array(
					'name'      => __( 'Gast', 'psource-chat' ),
					'avatar'    => '',
					'auth_hash' => '',
					'ip_address'=> '',
				),
				$where,
				array( '%s', '%s', '%s', '%s' ),
				$formats
			);
			if ( false === $updated ) {
				error_log( 'PS Chat guest retention: could not anonymize guest messages: ' . $wpdb->last_error );
				return false;
			}
		}

		$deleted_user = $wpdb->delete(
			$user_table,
			array(
				'blog_id'   => $where['blog_id'],
				'chat_id'   => $chat_id,
				'auth_hash' => $auth_hash,
				'user_type' => 'public_user',
			),
			array( '%d', '%s', '%s', '%s' )
		);
		if ( false === $deleted_user ) {
			error_log( 'PS Chat guest retention: could not delete guest presence data: ' . $wpdb->last_error );
			return false;
		}

		return true;
	}

	public static function add_privacy_policy_content() {
		if ( ! function_exists( 'wp_add_privacy_policy_content' ) ) {
			return;
		}

		$session_types = array( 'page', 'site', 'widget', 'bp-group', 'network-site' );
		$policy_sections = array();

		foreach ( $session_types as $session_type ) {
			$settings = self::get_settings( $session_type );
			if ( empty( $settings['login_options'] ) || ! is_array( $settings['login_options'] ) || ! in_array( 'public_user', $settings['login_options'], true ) ) {
				continue;
			}

			$field_mode = isset( $settings['public_user_fields'] ) ? $settings['public_user_fields'] : 'name_email';
			if ( 'name_only' === $field_mode ) {
				$fields_text = __( 'Name', 'psource-chat' );
			} elseif ( 'email_only' === $field_mode ) {
				$fields_text = __( 'E-Mail-Adresse', 'psource-chat' );
			} else {
				$fields_text = __( 'Name und E-Mail-Adresse', 'psource-chat' );
			}

			$retention_mode = isset( $settings['public_user_retention'] ) ? $settings['public_user_retention'] : 'manual';
			$action = isset( $settings['public_user_retention_action'] ) && $settings['public_user_retention_action'] === 'anonymize'
				? __( 'Die Nachrichten bleiben erhalten und die zugehörigen Gästedaten werden anonymisiert.', 'psource-chat' )
				: __( 'Die Nachrichten und zugehörigen Gästedaten werden gelöscht.', 'psource-chat' );

			if ( 'logout' === $retention_mode ) {
				$retention_text = __( 'Bei ausdrücklicher Abmeldung werden die Daten gemäß der gewählten Lösch- oder Anonymisierungsregel verarbeitet. Das Schließen des Browserfensters gilt nicht als ausdrückliche Abmeldung.', 'psource-chat' ) . ' ' . $action;
			} elseif ( 'inactivity' === $retention_mode ) {
				$retention_days = isset( $settings['public_user_retention_days'] ) ? max( 1, absint( $settings['public_user_retention_days'] ) ) : 30;
				$retention_text = sprintf( __( 'Nach %d Tagen ohne neue Nachricht des Gastes werden die Daten verarbeitet. ', 'psource-chat' ), $retention_days ) . $action;
			} else {
				$retention_text = __( 'Es findet keine automatische Löschung statt. Chatnachrichten bleiben gespeichert, bis sie manuell gelöscht werden.', 'psource-chat' );
			}

			$notice = isset( $settings['public_user_privacy_notice'] ) ? PSOURCE_Chat::normalize_public_user_privacy_notice( $settings['public_user_privacy_notice'] ) : '';
			if ( empty( $notice ) ) {
				$notice = __( 'Bitte ergänze hier den konkreten Zweck der Verarbeitung, die Kontaktangaben des Verantwortlichen und weitere standortspezifische Informationen.', 'psource-chat' );
			}

			$section = '<p>' . sprintf(
				esc_html__( 'Bei einer öffentlichen Chat-Anmeldung werden %1$s sowie Chatnachrichten verarbeitet. PS Chat speichert außerdem technische Kennungen wie die IP-Adresse und eine pseudonyme Kennung; je nach Nutzung können Chatnachrichten Dateien enthalten.', 'psource-chat' ),
				esc_html( $fields_text )
			) . '</p>';
			$section .= '<p>' . esc_html( $retention_text ) . '</p>';
			$section .= '<p>' . wp_kses_post( $notice ) . '</p>';
			$policy_sections[ md5( $section ) ] = $section;
		}

		if ( ! empty( $policy_sections ) ) {
			wp_add_privacy_policy_content(
				__( 'PS Chat – öffentliche Benutzer', 'psource-chat' ),
				implode( "\n", $policy_sections )
			);
		}
	}

	private static function get_settings( $session_type ) {
		if ( 'network-site' === $session_type && is_multisite() ) {
			$settings = get_site_option( 'psource-chat-network-site', array() );
		} else {
			$settings = get_option( 'psource-chat-' . $session_type, array() );
		}

		return is_array( $settings ) ? $settings : array();
	}
}
