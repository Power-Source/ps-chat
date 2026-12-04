<?php

defined( 'ABSPATH' ) or die();

class PSource_Chat_UI_Styles {
	public static function fields() {
		return array(
			'ui_header_icon_color' => array( __( 'Titelbereich: Iconfarbe', 'psource-chat' ), 'color' ),
			'ui_menu_background' => array( __( 'Dropdown: Hintergrund', 'psource-chat' ), 'color' ),
			'ui_menu_color' => array( __( 'Dropdown: Textfarbe', 'psource-chat' ), 'color' ),
			'ui_menu_icon_color' => array( __( 'Dropdown: Iconfarbe', 'psource-chat' ), 'color' ),
			'ui_menu_hover_background' => array( __( 'Dropdown: Hintergrund beim Darüberfahren', 'psource-chat' ), 'color' ),
			'ui_menu_hover_color' => array( __( 'Dropdown: Text und Icons beim Darüberfahren', 'psource-chat' ), 'color' ),
			'ui_menu_font' => array( __( 'Dropdown: Schrift', 'psource-chat' ), 'font' ),
			'ui_menu_size' => array( __( 'Dropdown: Schriftgröße', 'psource-chat' ), 'size' ),
			'ui_toolbar_color' => array( __( 'Werkzeugleiste: Iconfarbe', 'psource-chat' ), 'color' ),
			'ui_toolbar_background' => array( __( 'Werkzeugleiste: Hintergrund der Icons', 'psource-chat' ), 'color' ),
			'ui_toolbar_hover_color' => array( __( 'Werkzeugleiste: Iconfarbe beim Darüberfahren', 'psource-chat' ), 'color' ),
			'ui_toolbar_hover_background' => array( __( 'Werkzeugleiste: Hintergrund beim Darüberfahren', 'psource-chat' ), 'color' ),
			'ui_emoji_background' => array( __( 'Emoji-Auswahl: Hintergrund', 'psource-chat' ), 'color', '', '--psource-chat-emoji-background' ),
			'ui_emoji_border' => array( __( 'Emoji-Auswahl: Rahmenfarbe', 'psource-chat' ), 'color', '', '--psource-chat-emoji-border' ),
			'ui_emoji_radius' => array( __( 'Emoji-Auswahl: Rundung', 'psource-chat' ), 'length', '', '--psource-chat-emoji-radius' ),
			'ui_emoji_categories_background' => array( __( 'Emoji-Auswahl: Hintergrund der Kategorien', 'psource-chat' ), 'color', '', '--psource-chat-emoji-categories-background' ),
			'ui_emoji_active_background' => array( __( 'Emoji-Auswahl: Hintergrund der aktiven Kategorie', 'psource-chat' ), 'color', '', '--psource-chat-emoji-active-background' ),
			'ui_emoji_search_background' => array( __( 'Emoji-Auswahl: Hintergrund des Suchfelds', 'psource-chat' ), 'color', '', '--psource-chat-emoji-search-background' ),
			'ui_emoji_search_color' => array( __( 'Emoji-Auswahl: Textfarbe des Suchfelds', 'psource-chat' ), 'color', '', '--psource-chat-emoji-search-color' ),
			'ui_box_radius' => array( __( 'Chatbox: Rundung', 'psource-chat' ), 'length', '', 'border-radius' ),
			'ui_header_background' => array( __( 'Titelbereich: Hintergrund', 'psource-chat' ), 'color', '.psource-chat-module-header', 'background-color' ),
			'ui_header_text' => array( __( 'Titelbereich: Textfarbe', 'psource-chat' ), 'color', '.psource-chat-module-header-title,.psource-chat-module-header-title a,.psource-chat-title-text', 'color' ),
			'ui_header_padding' => array( __( 'Titelbereich: Innenabstand', 'psource-chat' ), 'length', '.psource-chat-module-header', 'padding' ),
			'ui_message_background' => array( __( 'Nachrichtenblase: Hintergrund', 'psource-chat' ), 'color', '.psource-chat-row-content p.psource-chat-message', 'background-color' ),
			'ui_message_border' => array( __( 'Nachrichtenblase: Rahmenfarbe', 'psource-chat' ), 'color', '.psource-chat-row-content p.psource-chat-message', 'border-color' ),
			'ui_message_moderator_background' => array( __( 'Moderator-Nachrichtenblase: Hintergrund', 'psource-chat' ), 'color', '.psource-chat-row-moderator .psource-chat-row-content p.psource-chat-message', 'background-color' ),
			'ui_message_moderator_border' => array( __( 'Moderator-Nachrichtenblase: Rahmenfarbe', 'psource-chat' ), 'color', '.psource-chat-row-moderator .psource-chat-row-content p.psource-chat-message', 'border-color' ),
			'ui_message_radius' => array( __( 'Nachrichtenblase: Rundung', 'psource-chat' ), 'length', '.psource-chat-row-content p.psource-chat-message', 'border-radius' ),
			'ui_message_padding' => array( __( 'Nachrichtenblase: Innenabstand', 'psource-chat' ), 'length', '.psource-chat-row-content p.psource-chat-message', 'padding' ),
			'ui_input_border' => array( __( 'Nachrichteneingabe: Rahmenfarbe', 'psource-chat' ), 'color', 'textarea.psource-chat-send', 'border-color' ),
			'ui_input_radius' => array( __( 'Nachrichteneingabe: Rundung', 'psource-chat' ), 'length', 'textarea.psource-chat-send', 'border-radius' ),
			'ui_send_background' => array( __( 'Senden-Schaltfläche: Hintergrund', 'psource-chat' ), 'color', 'button.psource-chat-send-button', 'background-color' ),
			'ui_send_color' => array( __( 'Senden-Schaltfläche: Farbe', 'psource-chat' ), 'color', 'button.psource-chat-send-button', 'color' ),
			'ui_send_border' => array( __( 'Senden-Schaltfläche: Rahmenfarbe', 'psource-chat' ), 'color', 'button.psource-chat-send-button', 'border-color' ),
			'ui_send_hover_background' => array( __( 'Senden-Schaltfläche: Hintergrund beim Darüberfahren', 'psource-chat' ), 'color', 'button.psource-chat-send-button:hover,button.psource-chat-send-button:focus-visible', 'background-color' ),
			'ui_send_hover_color' => array( __( 'Senden-Schaltfläche: Farbe beim Darüberfahren', 'psource-chat' ), 'color', 'button.psource-chat-send-button:hover,button.psource-chat-send-button:focus-visible', 'color' ),
			'ui_send_radius' => array( __( 'Senden-Schaltfläche: Rundung', 'psource-chat' ), 'length', 'button.psource-chat-send-button', 'border-radius' ),
			'ui_message_action_color' => array( __( 'Nachrichtenaktionen: Farbe', 'psource-chat' ), 'color', '.psource-chat-row-footer a,.psource-chat-row-footer button', 'color' ),
			'ui_message_action_hover_color' => array( __( 'Nachrichtenaktionen: Farbe beim Darüberfahren', 'psource-chat' ), 'color', '.psource-chat-row-footer a:hover,.psource-chat-row-footer button:hover,.psource-chat-row-footer a:focus-visible,.psource-chat-row-footer button:focus-visible', 'color' ),
			'ui_attachment_background' => array( __( 'Dateianhang: Hintergrund', 'psource-chat' ), 'color', '.psource-chat-file-attachment:not(.uploading):not(.upload-success):not(.upload-error)', 'background-color' ),
			'ui_attachment_border' => array( __( 'Dateianhang: Rahmenfarbe', 'psource-chat' ), 'color', '.psource-chat-file-attachment:not(.uploading):not(.upload-success):not(.upload-error)', 'border-color' ),
			'ui_attachment_radius' => array( __( 'Dateianhang: Rundung', 'psource-chat' ), 'length', '.psource-chat-file-attachment', 'border-radius' ),
			'ui_attachment_text' => array( __( 'Dateianhang: Textfarbe', 'psource-chat' ), 'color', '.psource-chat-file-name,.psource-chat-file-size,.psource-chat-file-info', 'color' ),
			'ui_link_preview_background' => array( __( 'Linkvorschau: Hintergrund', 'psource-chat' ), 'color', '.psource-chat-link-preview', 'background-color' ),
			'ui_link_preview_border' => array( __( 'Linkvorschau: Rahmenfarbe', 'psource-chat' ), 'color', '.psource-chat-link-preview', 'border-color' ),
			'ui_link_preview_radius' => array( __( 'Linkvorschau: Rundung', 'psource-chat' ), 'length', '.psource-chat-link-preview', 'border-radius' ),
			'ui_link_preview_title' => array( __( 'Linkvorschau: Titelfarbe', 'psource-chat' ), 'color', '.psource-chat-link-title', 'color' ),
			'ui_link_preview_text' => array( __( 'Linkvorschau: Textfarbe', 'psource-chat' ), 'color', '.psource-chat-link-description,.psource-chat-link-site', 'color' ),
			'ui_login_background' => array( __( 'Gastanmeldung: Hintergrund', 'psource-chat' ), 'color', '.psource-chat-module-login', 'background-color' ),
			'ui_login_text' => array( __( 'Gastanmeldung: Textfarbe', 'psource-chat' ), 'color', '.psource-chat-module-login,.psource-chat-login-label', 'color' ),
			'ui_login_input_background' => array( __( 'Gastanmeldung: Hintergrund der Eingabefelder', 'psource-chat' ), 'color', '.psource-chat-login-name,.psource-chat-login-email', 'background-color' ),
			'ui_login_input_color' => array( __( 'Gastanmeldung: Textfarbe der Eingabefelder', 'psource-chat' ), 'color', '.psource-chat-login-name,.psource-chat-login-email', 'color' ),
			'ui_login_input_border' => array( __( 'Gastanmeldung: Rahmenfarbe der Eingabefelder', 'psource-chat' ), 'color', '.psource-chat-login-name,.psource-chat-login-email', 'border-color' ),
			'ui_login_input_radius' => array( __( 'Gastanmeldung: Rundung der Eingabefelder', 'psource-chat' ), 'length', '.psource-chat-login-name,.psource-chat-login-email', 'border-radius' ),
			'ui_list_background' => array( __( 'Teilnehmerleiste: Hintergrund', 'psource-chat' ), 'color', '.psource-chat-module-users-list', 'background-color' ),
			'ui_list_border' => array( __( 'Teilnehmerleiste: Rahmenfarbe', 'psource-chat' ), 'color', '.psource-chat-module-users-list', 'border-color' ),
			'ui_list_border_width' => array( __( 'Teilnehmerleiste: Rahmenbreite', 'psource-chat' ), 'length', '.psource-chat-module-users-list', 'border-width' ),
			'ui_list_radius' => array( __( 'Teilnehmerleiste: Rundung', 'psource-chat' ), 'length', '.psource-chat-module-users-list', 'border-radius' ),
			'ui_list_padding' => array( __( 'Teilnehmerleiste: Innenabstand', 'psource-chat' ), 'length', '.psource-chat-module-users-list', 'padding' ),
			'ui_list_gap' => array( __( 'Teilnehmerleiste: Abstand zwischen Einträgen', 'psource-chat' ), 'length', '.psource-chat-module-users-list ul', 'gap' ),
			'ui_list_header_background' => array( __( 'Teilnehmerleiste: Hintergrund der Überschrift', 'psource-chat' ), 'color', '.psource-chat-users-list-header', 'background-color' ),
			'ui_list_header_color' => array( __( 'Teilnehmerleiste: Textfarbe der Überschrift', 'psource-chat' ), 'color', '.psource-chat-users-list-header', 'color' ),
			'ui_list_header_font' => array( __( 'Teilnehmerleiste: Schrift der Überschrift', 'psource-chat' ), 'font', '.psource-chat-users-list-header', 'font-family' ),
			'ui_list_header_size' => array( __( 'Teilnehmerleiste: Schriftgröße der Überschrift', 'psource-chat' ), 'size', '.psource-chat-users-list-header', 'font-size' ),
			'ui_list_header_padding' => array( __( 'Teilnehmerleiste: Innenabstand der Überschrift', 'psource-chat' ), 'length', '.psource-chat-users-list-header', 'padding' ),
			'ui_list_user_color' => array( __( 'Teilnehmereintrag: Textfarbe', 'psource-chat' ), 'color', '.psource-chat-module-users-list ul.psource-chat-users li.psource-chat-user > a', 'color' ),
			'ui_list_moderator_color' => array( __( 'Moderationseintrag: Textfarbe', 'psource-chat' ), 'color', '.psource-chat-module-users-list ul.psource-chat-moderators li.psource-chat-user > a', 'color' ),
			'ui_list_font' => array( __( 'Teilnehmereintrag: Schrift', 'psource-chat' ), 'font', '.psource-chat-module-users-list li.psource-chat-user > a', 'font-family' ),
			'ui_list_size' => array( __( 'Teilnehmereintrag: Schriftgröße', 'psource-chat' ), 'size', '.psource-chat-module-users-list li.psource-chat-user > a', 'font-size' ),
			'ui_list_avatar_size' => array( __( 'Teilnehmereintrag: Avatargröße', 'psource-chat' ), 'length', '.psource-chat-module-users-list li.psource-chat-user img', 'width' ),
			'ui_list_avatar_radius' => array( __( 'Teilnehmereintrag: Avatarrundung', 'psource-chat' ), 'length', '.psource-chat-module-users-list li.psource-chat-user img', 'border-radius' ),
			'ui_list_entry_background' => array( __( 'Teilnehmereintrag: Hintergrund', 'psource-chat' ), 'color', '.psource-chat-module-users-list li.psource-chat-user > a', 'background-color' ),
			'ui_list_entry_border' => array( __( 'Teilnehmereintrag: Rahmenfarbe', 'psource-chat' ), 'color', '.psource-chat-module-users-list li.psource-chat-user > a', 'border-color' ),
			'ui_list_entry_border_width' => array( __( 'Teilnehmereintrag: Rahmenbreite', 'psource-chat' ), 'length', '.psource-chat-module-users-list li.psource-chat-user > a', 'border-width' ),
			'ui_list_entry_radius' => array( __( 'Teilnehmereintrag: Rundung', 'psource-chat' ), 'length', '.psource-chat-module-users-list li.psource-chat-user > a', 'border-radius' ),
			'ui_list_entry_padding' => array( __( 'Teilnehmereintrag: Innenabstand', 'psource-chat' ), 'length', '.psource-chat-module-users-list li.psource-chat-user > a', 'padding' ),
			'ui_list_entry_hover' => array( __( 'Teilnehmereintrag: Hintergrund beim Darüberfahren', 'psource-chat' ), 'color', '.psource-chat-module-users-list li.psource-chat-user > a:hover,.psource-chat-module-users-list li.psource-chat-user > a:focus-visible', 'background-color' ),
			'ui_list_entry_hover_color' => array( __( 'Teilnehmereintrag: Textfarbe beim Darüberfahren', 'psource-chat' ), 'color', '.psource-chat-module-users-list li.psource-chat-user > a:hover,.psource-chat-module-users-list li.psource-chat-user > a:focus-visible', 'color' ),
			'ui_list_avatar_gap' => array( __( 'Teilnehmereintrag: Abstand zwischen Avatar und Name', 'psource-chat' ), 'length', '.psource-chat-user-name-label', 'margin-top' ),
			'ui_participant_background' => array( __( 'Teilnehmermenü: Hintergrund', 'psource-chat' ), 'color', '.psource-chat-participant-options', 'background-color' ),
			'ui_participant_color' => array( __( 'Teilnehmermenü: Textfarbe', 'psource-chat' ), 'color', '.psource-chat-participant-options,.psource-chat-participant-options button,.psource-chat-participant-options select', 'color' ),
			'ui_participant_border' => array( __( 'Teilnehmermenü: Rahmenfarbe', 'psource-chat' ), 'color', '.psource-chat-participant-options', 'border-color' ),
			'ui_participant_radius' => array( __( 'Teilnehmermenü: Rundung', 'psource-chat' ), 'length', '.psource-chat-participant-options', 'border-radius' ),
			'ui_participant_hover_background' => array( __( 'Teilnehmermenü: Hintergrund beim Darüberfahren', 'psource-chat' ), 'color', '.psource-chat-participant-options button:hover,.psource-chat-participant-options button:focus-visible', 'background-color' ),
			'ui_participant_hover_color' => array( __( 'Teilnehmermenü: Textfarbe beim Darüberfahren', 'psource-chat' ), 'color', '.psource-chat-participant-options button:hover,.psource-chat-participant-options button:focus-visible', 'color' ),
			'ui_participant_font' => array( __( 'Teilnehmermenü: Schrift', 'psource-chat' ), 'font', '.psource-chat-participant-options,.psource-chat-participant-options button,.psource-chat-participant-options select', 'font-family' ),
			'ui_participant_size' => array( __( 'Teilnehmermenü: Schriftgröße', 'psource-chat' ), 'size', '.psource-chat-participant-options,.psource-chat-participant-options button,.psource-chat-participant-options select', 'font-size' ),
			'ui_invite_background' => array( __( 'Einladungsmenü: Hintergrund', 'psource-chat' ), 'color', '.psource-chat-private-invite-panel', 'background-color' ),
			'ui_invite_color' => array( __( 'Einladungsmenü: Textfarbe', 'psource-chat' ), 'color', '.psource-chat-private-invite-panel,.psource-chat-private-invite-panel label', 'color' ),
			'ui_invite_border' => array( __( 'Einladungsmenü: Rahmenfarbe', 'psource-chat' ), 'color', '.psource-chat-private-invite-panel', 'border-color' ),
			'ui_invite_radius' => array( __( 'Einladungsmenü: Rundung', 'psource-chat' ), 'length', '.psource-chat-private-invite-panel', 'border-radius' ),
			'ui_ban_background' => array( __( 'Sperrmenü: Hintergrund', 'psource-chat' ), 'color', '.psource-chat-ban-options', 'background-color' ),
			'ui_ban_color' => array( __( 'Sperrmenü: Textfarbe', 'psource-chat' ), 'color', '.psource-chat-ban-options,.psource-chat-ban-options button', 'color' ),
			'ui_ban_border' => array( __( 'Sperrmenü: Rahmenfarbe', 'psource-chat' ), 'color', '.psource-chat-ban-options', 'border-color' ),
			'ui_ban_radius' => array( __( 'Sperrmenü: Rundung', 'psource-chat' ), 'length', '.psource-chat-ban-options', 'border-radius' ),
		);
	}

	public static function valid( $values, $fonts ) {
		if ( ! is_array( $values ) ) {
			return false;
		}
		foreach ( self::fields() as $key => $field ) {
			if ( ! array_key_exists( $key, $values ) ) {
				continue;
			}
			$value = $values[ $key ];
			if ( ! is_string( $value ) ) {
				return false;
			}
			if ( $value === '' ) {
				continue;
			}
			if ( $field[1] === 'color' && ! preg_match( '/^#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/iD', $value ) ) {
				return false;
			}
			if ( $field[1] === 'font' && $value !== 'theme' && ! isset( $fonts[ $value ] ) ) {
				return false;
			}
			if ( $field[1] === 'size' && ! in_array( $value, array( 'theme', '10px', '11px', '12px', '13px', '14px', '15px', '16px', '18px', '20px', '24px' ), true ) ) {
				return false;
			}
			if ( $field[1] === 'length' && ( ! preg_match( '/^(?:0|[0-9]{1,3}(?:\.[0-9]{1,2})?(?:px|em|rem))$/D', $value ) || (float) $value > 200 ) ) {
				return false;
			}
		}
		return true;
	}

	public static function inherit( $values, $defaults ) {
		foreach ( self::fields() as $key => $field ) {
			if ( ( ! isset( $values[ $key ] ) || $values[ $key ] === '' ) && isset( $defaults[ $key ] ) ) {
				$values[ $key ] = $defaults[ $key ];
			}
		}
		return $values;
	}

	public static function inherited_colors( $global, $chat ) {
		$legacy = array(
			'ui_header_background' => 'box_border_color',
			'ui_header_text' => 'box_text_color',
			'ui_list_background' => 'users_list_background_color',
			'ui_list_header_color' => 'users_list_header_color',
			'ui_list_user_color' => 'users_list_name_color',
			'ui_list_moderator_color' => 'users_list_moderator_color',
		);
		$colors = array();
		foreach ( self::fields() as $key => $field ) {
			if ( $field[1] !== 'color' ) {
				continue;
			}
			$value = isset( $global[ $key ] ) ? $global[ $key ] : '';
			if ( $value === '' && isset( $legacy[ $key ], $chat[ $legacy[ $key ] ] ) ) {
				$value = $chat[ $legacy[ $key ] ];
			}
			if ( is_string( $value ) && preg_match( '/^#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/iD', $value ) ) {
				$colors[ $key ] = $value;
			}
		}
		return $colors;
	}

	public static function send_button_colors() {
		return array( 'background' => '#f5f5f5', 'border' => '#ccc', 'hover_background' => '#e8e8e8', 'hover_border' => '#999' );
	}

	/**
	 * @param array $values Effective UI overrides.
	 * @param array $fonts Available fonts.
	 * @param array $chat Chat settings.
	 * @param string $type Chat type.
	 * @return array Preview stylesheet and color data.
	 */
	public static function color_preview( $values, $fonts, $chat, $type ) {
		$emoji = new PSource_Chat_Emoji();
		$colors = array();
		foreach ( array( 'box_text_color', 'box_background_color', 'box_border_color', 'row_text_color', 'row_message_input_text_color', 'row_message_input_background_color', 'users_list_background_color', 'users_list_header_color', 'users_list_name_color', 'users_list_moderator_color' ) as $key ) {
			if ( isset( $chat[ $key ] ) && is_string( $chat[ $key ] ) && preg_match( '/^#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/iD', $chat[ $key ] ) ) {
				$colors[ $key ] = $chat[ $key ];
			}
		}
		return array(
			'stylesheets' => array(
				add_query_arg( 'ver', filemtime( dirname( __DIR__ ) . '/css/psource-chat-style.css' ), plugins_url( 'css/psource-chat-style.css', dirname( __DIR__ ) . '/psource-chat.php' ) ),
				add_query_arg( 'ver', filemtime( dirname( __DIR__ ) . '/css/psource-chat-modern-phase1.css' ), plugins_url( 'css/psource-chat-modern-phase1.css', dirname( __DIR__ ) . '/psource-chat.php' ) ),
			),
			'emoji' => $emoji->get_emoji_picker_styles(),
			'styles' => self::css( $values, $fonts, '#psource-chat-color-preview' ),
			'colors' => $colors,
			'send_button' => self::send_button_colors(),
			'type' => in_array( $type, array( 'page', 'site', 'widget', 'dashboard', 'network-site', 'bp-group' ), true ) ? $type : 'page',
		);
	}

	public static function render_fields( $values, $fonts, $name_prefix = 'chat', $id_prefix = 'chat_', $table_layout = true, $inherited_colors = array(), $preview = array() ) {
		$groups = array(
			'box' => array( __( 'Chatbox und Titel', 'psource-chat' ), array( 'ui_box_', 'ui_header_' ) ),
			'message' => array( __( 'Nachrichten und Eingabe', 'psource-chat' ), array( 'ui_message_', 'ui_input_', 'ui_send_', 'ui_toolbar_' ) ),
			'participant' => array( __( 'Teilnehmerleiste und Teilnehmermenü', 'psource-chat' ), array( 'ui_list_', 'ui_participant_' ) ),
			'menus' => array( __( 'Dropdown-, Einladungs- und Sperrmenü', 'psource-chat' ), array( 'ui_menu_', 'ui_invite_', 'ui_ban_' ) ),
			'media' => array( __( 'Emoji-Auswahl und Medien', 'psource-chat' ), array( 'ui_emoji_', 'ui_attachment_', 'ui_link_preview_' ) ),
			'login' => array( __( 'Gastanmeldung', 'psource-chat' ), array( 'ui_login_' ) ),
			'other' => array( __( 'Weitere Einstellungen', 'psource-chat' ), array() ),
		);
		$grouped = array_fill_keys( array_keys( $groups ), array() );
		foreach ( self::fields() as $key => $field ) {
			$group = 'other';
			foreach ( $groups as $group_key => $definition ) {
				foreach ( $definition[1] as $prefix ) {
					if ( strpos( $key, $prefix ) === 0 ) {
						$group = $group_key;
						break 2;
					}
				}
			}
			$grouped[ $group ][ $key ] = $field;
		}
		?>
		<fieldset class="psource-chat-ui-style-settings"<?php if ( $preview ) : ?> data-color-preview="<?php echo esc_attr( wp_json_encode( $preview ) ); ?>"<?php endif; ?>>
			<legend><?php esc_html_e( 'Darstellung: Icons, Menüs und Chatbereiche', 'psource-chat' ); ?></legend>
			<p class="description"><?php esc_html_e( 'Leere Felder übernehmen die jeweilige Vorgabe. Farben und Deckkraft wählen; Abstände und Rundungen mit px, em oder rem angeben.', 'psource-chat' ); ?></p>
			<?php if ( $preview ) : ?><p class="description"><?php esc_html_e( 'Plugin-Standard zeigt die Farbvorschau ohne zusätzliche Theme- oder Seiten-Styles.', 'psource-chat' ); ?></p><?php endif; ?>
			<?php foreach ( $grouped as $group_key => $fields ) : if ( ! $fields ) continue; ?>
			<details class="psource-chat-ui-style-category">
				<summary><?php echo esc_html( $groups[ $group_key ][0] ); ?></summary>
			<?php if ( $table_layout ) : ?><table border="0" cellpadding="4" cellspacing="0"><tbody><?php endif; ?>
			<?php foreach ( $fields as $key => $field ) :
				$value = isset( $values[ $key ] ) && is_string( $values[ $key ] ) ? $values[ $key ] : '';
				$id = $id_prefix . $key;
				?>
				<?php if ( $table_layout ) : ?><tr><td class="chat-label-column"><?php else : ?><p><?php endif; ?>
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field[0] ); ?></label>
				<?php if ( $table_layout ) : ?></td><td class="chat-value-column"><?php else : ?><br /><?php endif; ?>
				<?php if ( $field[1] === 'color' ) : ?>
					<input type="text" class="pickcolor_input psource-chat-optional-color" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name_prefix . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="#ffffff"<?php if ( isset( $inherited_colors[ $key ] ) ) : ?> data-inherited-color="<?php echo esc_attr( $inherited_colors[ $key ] ); ?>"<?php endif; ?><?php if ( $preview ) : ?> data-preview-key="<?php echo esc_attr( $key ); ?>"<?php if ( ! empty( $field[2] ) ) : ?> data-preview-selector="<?php echo esc_attr( $field[2] ); ?>" data-preview-property="<?php echo esc_attr( $field[3] ); ?>"<?php endif; ?><?php endif; ?> />
				<?php elseif ( $field[1] === 'length' ) : ?>
					<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name_prefix . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="0px" />
				<?php else : ?>
					<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name_prefix . '[' . $key . ']' ); ?>">
						<option value=""><?php esc_html_e( 'Vorgabe übernehmen', 'psource-chat' ); ?></option>
						<option value="theme" <?php selected( $value, 'theme' ); ?>><?php esc_html_e( 'Vom Theme übernehmen', 'psource-chat' ); ?></option>
						<?php $choices = $field[1] === 'font' ? array_keys( $fonts ) : array( '10px', '11px', '12px', '13px', '14px', '15px', '16px', '18px', '20px', '24px' ); ?>
						<?php foreach ( $choices as $choice ) : ?>
							<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $value, $choice ); ?>><?php echo esc_html( $choice ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?>
				<?php if ( $table_layout ) : ?></td><td class="chat-help-column"></td></tr><?php else : ?></p><?php endif; ?>
			<?php endforeach; ?>
			<?php if ( $table_layout ) : ?></tbody></table><?php endif; ?>
			</details>
			<?php endforeach; ?>
		</fieldset>
		<?php
	}

	public static function css( $values, $fonts, $prefix ) {
		if ( ! self::valid( $values, $fonts ) ) {
			error_log( 'PS Chat: invalid icon or dropdown style settings.' );
			return '';
		}
		$menu = $prefix . ' ul.psource-chat-actions-menu ul.psource-chat-actions-settings-menu';
		$toolbar = $prefix . ' div.psource-chat-module-message-area ul.psource-chat-send-meta li';
		$rules = '';
		foreach ( self::fields() as $key => $field ) {
			if ( ! isset( $values[ $key ] ) || $values[ $key ] === '' ) {
				continue;
			}
			$value = $values[ $key ];
			if ( isset( $field[2], $field[3] ) ) {
				if ( $field[1] === 'font' ) {
					$value = $value === 'theme' ? 'var(--psource-chat-theme-font, inherit)' : $fonts[ $value ];
				} elseif ( $field[1] === 'size' && $value === 'theme' ) {
					$value = 'var(--psource-chat-theme-size, inherit)';
				}
				$selectors = array_map( function ( $selector ) use ( $prefix ) {
					return $prefix . ( $selector === '' ? '' : ' ' . $selector );
				}, explode( ',', $field[2] ) );
				$rules .= implode( ',', $selectors ) . '{' . $field[3] . ':' . $value . ' !important;}';
				if ( $key === 'ui_list_border_width' || $key === 'ui_list_entry_border_width' ) {
					$rules .= implode( ',', $selectors ) . '{border-style:solid !important;}';
				}
				if ( $key === 'ui_list_avatar_size' ) {
					$rules .= implode( ',', $selectors ) . '{height:' . $value . ' !important;}';
					$rules .= $prefix . ' .psource-chat-module-users-list li.psource-chat-user-avatar-only > a,' . $prefix . ' .psource-chat-module-users-list li.psource-chat-user-avatar-name > a{width:' . $value . ' !important;}';
					$rules .= $prefix . ' .psource-chat-module-users-list li.psource-chat-user-avatar-only > a{height:' . $value . ' !important;}';
				}
				continue;
			}
			switch ( $key ) {
				case 'ui_header_icon_color':
					$rules .= $prefix . ' div.psource-chat-module-header ul.psource-chat-actions-menu > li > a,' . $prefix . ' div.psource-chat-module-header ul.psource-chat-actions-menu > li > a span{color:' . $value . ' !important;}';
					break;
				case 'ui_menu_background':
					$rules .= $menu . ',' . $menu . ' li,' . $menu . ' li a{background-color:' . $value . ' !important;}';
					break;
				case 'ui_menu_color':
					$rules .= $menu . ' li a{color:' . $value . ' !important;}';
					break;
				case 'ui_menu_icon_color':
					$rules .= $menu . ' li a span[class*="psource-chat-icon-"]{color:' . $value . ' !important;}';
					break;
				case 'ui_menu_hover_background':
					$rules .= $menu . ' li a:hover,' . $menu . ' li a:focus-visible{background-color:' . $value . ' !important;}';
					break;
				case 'ui_menu_hover_color':
					$rules .= $menu . ' li a:hover,' . $menu . ' li a:focus-visible,' . $menu . ' li a:hover span[class*="psource-chat-icon-"],' . $menu . ' li a:focus-visible span[class*="psource-chat-icon-"]{color:' . $value . ' !important;}';
					break;
				case 'ui_menu_font':
					$value = $value === 'theme' ? 'var(--psource-chat-theme-font, inherit)' : $fonts[ $value ];
					$rules .= $menu . ' li a{font-family:' . $value . ' !important;}';
					break;
				case 'ui_menu_size':
					$value = $value === 'theme' ? 'var(--psource-chat-theme-size, inherit)' : $value;
					$rules .= $menu . ' li a{font-size:' . $value . ' !important;}';
					break;
				default:
					$hover = strpos( $key, 'hover' ) !== false ? ':hover' : '';
					$property = strpos( $key, 'background' ) !== false ? 'background-color' : 'color';
					$rules .= $toolbar . ' a' . $hover . ',' . $toolbar . ' button' . $hover . ',' . $prefix . ' div.psource-chat-module-message-area button.psource-chat-markup-button' . $hover . '{' . $property . ':' . $value . ' !important;}';
					break;
			}
		}
		return $rules;
	}
}
