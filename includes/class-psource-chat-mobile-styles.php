<?php

defined( 'ABSPATH' ) or die();

/**
 * Optional, validated overrides for the compact chat layout.
 */
class PSource_Chat_Mobile_Styles {
	/**
	 * @return array Mobile fields, their input type and CSS declarations.
	 */
	public static function fields() {
		return array(
			'box_width' => array( __( 'Chatbox: Breite', 'psource-chat' ), 'size', '', 'width' ),
			'box_height' => array( __( 'Chatbox: Höhe', 'psource-chat' ), 'size', '', 'height' ),
			'box_header_height' => array( __( 'Titelbereich: Höhe', 'psource-chat' ), 'size', ' div.psource-chat-module-header', 'height,min-height' ),
			'box_font_family' => array( __( 'Chatbox: Schrift', 'psource-chat' ), 'font', '', 'font-family' ),
			'box_font_size' => array( __( 'Chatbox und Titel: Schriftgröße', 'psource-chat' ), 'size', '', 'font-size,--psource-chat-title-size' ),
			'box_text_color' => array( __( 'Chatbox: Textfarbe', 'psource-chat' ), 'color', '', 'color' ),
			'box_background_color' => array( __( 'Chatbox: Hintergrund', 'psource-chat' ), 'color', '', 'background-color' ),
			'box_border_color' => array( __( 'Chatbox: Rahmen und Titelhintergrund', 'psource-chat' ), 'color', '', 'border-color,--psource-chat-mobile-control-border' ),
			'box_border_width' => array( __( 'Chatbox: Rahmenbreite', 'psource-chat' ), 'size', '', 'border-width' ),
			'row_area_background_color' => array( __( 'Nachrichtenbereich: Hintergrund', 'psource-chat' ), 'color', ' div.psource-chat-module-messages-list', 'background-color' ),
			'row_background_color' => array( __( 'Nachrichten: Hintergrund', 'psource-chat' ), 'color', ' div.psource-chat-module-messages-list div.psource-chat-row', 'background-color' ),
			'row_border_color' => array( __( 'Nachrichten: Rahmenfarbe', 'psource-chat' ), 'color', ' div.psource-chat-module-messages-list div.psource-chat-row', 'border-color' ),
			'row_border_width' => array( __( 'Nachrichten: Rahmenbreite', 'psource-chat' ), 'size', ' div.psource-chat-module-messages-list div.psource-chat-row', 'border-top-width,border-bottom-width' ),
			'row_spacing' => array( __( 'Nachrichten: Abstand', 'psource-chat' ), 'size', '', '--psource-chat-density-gap,--psource-chat-row-padding-y,--psource-chat-row-padding-x' ),
			'row_avatar_width' => array( __( 'Nachrichten: Avatargröße', 'psource-chat' ), 'size', '', '--psource-chat-avatar-size' ),
			'row_text_color' => array( __( 'Nachrichten: Textfarbe', 'psource-chat' ), 'color', ' div.psource-chat-module-messages-list div.psource-chat-row p.psource-chat-message', 'color' ),
			'row_font_family' => array( __( 'Nachrichten: Schrift', 'psource-chat' ), 'font', ' div.psource-chat-module-messages-list div.psource-chat-row p.psource-chat-message', 'font-family' ),
			'row_font_size' => array( __( 'Nachrichten: Schriftgröße', 'psource-chat' ), 'size', ' div.psource-chat-module-messages-list div.psource-chat-row p.psource-chat-message', 'font-size' ),
			'row_name_color' => array( __( 'Nachrichten: Namensfarbe', 'psource-chat' ), 'color', ' div.psource-chat-module-messages-list div.psource-chat-row a.psource-chat-user-name', 'color' ),
			'row_moderator_name_color' => array( __( 'Nachrichten: Moderatorfarbe', 'psource-chat' ), 'color', ' div.psource-chat-module-messages-list div.psource-chat-row-moderator a.psource-chat-user-name', 'color' ),
			'row_date_text_color' => array( __( 'Datum und Uhrzeit: Textfarbe', 'psource-chat' ), 'color', ' div.psource-chat-module-messages-list div.psource-chat-row :is(span.date, span.time)', 'color' ),
			'row_date_color' => array( __( 'Datum und Uhrzeit: Hintergrund', 'psource-chat' ), 'color', ' div.psource-chat-module-messages-list div.psource-chat-row :is(span.date, span.time)', 'background-color' ),
			'row_code_color' => array( __( 'Code: Hintergrund', 'psource-chat' ), 'color', ' div.psource-chat-module-messages-list div.psource-chat-row code', 'background-color' ),
			'row_message_input_height' => array( __( 'Nachrichteneingabe: Höhe', 'psource-chat' ), 'size', ' div.psource-chat-module-message-area textarea.psource-chat-send', 'height' ),
			'row_message_input_background_color' => array( __( 'Nachrichteneingabe: Hintergrund', 'psource-chat' ), 'color', '', '--psource-chat-mobile-control-bg' ),
			'row_message_input_text_color' => array( __( 'Nachrichteneingabe: Textfarbe', 'psource-chat' ), 'color', '', '--psource-chat-mobile-control-color' ),
			'row_message_input_font_family' => array( __( 'Nachrichteneingabe: Schrift', 'psource-chat' ), 'font', ' div.psource-chat-module-message-area textarea.psource-chat-send', 'font-family' ),
			'row_message_input_font_size' => array( __( 'Nachrichteneingabe: Schriftgröße', 'psource-chat' ), 'size', ' div.psource-chat-module-message-area textarea.psource-chat-send', 'font-size' ),
			'users_list_width' => array( __( 'Teilnehmerliste: Breite', 'psource-chat' ), 'size', ' div.psource-chat-module-users-list', 'width' ),
			'users_list_height' => array( __( 'Teilnehmerliste: Höhe', 'psource-chat' ), 'size', ' div.psource-chat-module-users-list', 'height' ),
			'users_list_avatar_width' => array( __( 'Teilnehmerliste: Avatargröße', 'psource-chat' ), 'size', ' div.psource-chat-module-users-list ul li.psource-chat-user a img', 'width,height' ),
			'users_list_avatar_shape' => array( __( 'Teilnehmerliste: Avatarform', 'psource-chat' ), 'shape', ' div.psource-chat-module-users-list ul li.psource-chat-user img.avatar', 'border-radius' ),
			'users_list_avatar_border_width' => array( __( 'Teilnehmerliste: Avatarrahmenbreite', 'psource-chat' ), 'size', ' div.psource-chat-module-users-list ul li.psource-chat-user a img', 'border-width' ),
			'users_list_background_color' => array( __( 'Teilnehmerliste: Hintergrund', 'psource-chat' ), 'color', ' div.psource-chat-module-users-list', 'background-color' ),
			'users_list_name_color' => array( __( 'Teilnehmerliste: Namensfarbe', 'psource-chat' ), 'color', ' div.psource-chat-module-users-list ul.psource-chat-users li.psource-chat-user a', 'color' ),
			'users_list_moderator_color' => array( __( 'Teilnehmerliste: Moderatorfarbe', 'psource-chat' ), 'color', ' div.psource-chat-module-users-list ul.psource-chat-moderators li.psource-chat-user a', 'color' ),
			'users_list_user_avatar_border_color' => array( __( 'Teilnehmerliste: Avatarrahmen', 'psource-chat' ), 'color', ' div.psource-chat-module-users-list ul.psource-chat-users li.psource-chat-user a img', 'border-color' ),
			'users_list_moderator_avatar_border_color' => array( __( 'Teilnehmerliste: Moderator-Avatarrahmen', 'psource-chat' ), 'color', ' div.psource-chat-module-users-list ul.psource-chat-moderators li.psource-chat-user a img', 'border-color' ),
			'users_list_font_family' => array( __( 'Teilnehmerliste: Schrift', 'psource-chat' ), 'font', ' div.psource-chat-module-users-list ul li.psource-chat-user a', 'font-family' ),
			'users_list_font_size' => array( __( 'Teilnehmerliste: Schriftgröße', 'psource-chat' ), 'size', ' div.psource-chat-module-users-list ul li.psource-chat-user a', 'font-size' ),
			'users_list_header_color' => array( __( 'Teilnehmerliste: Überschriftfarbe', 'psource-chat' ), 'color', ' div.psource-chat-module-users-list .psource-chat-users-list-header', 'color' ),
			'users_list_header_font_family' => array( __( 'Teilnehmerliste: Schrift der Überschrift', 'psource-chat' ), 'font', ' div.psource-chat-module-users-list .psource-chat-users-list-header', 'font-family' ),
			'users_list_header_font_size' => array( __( 'Teilnehmerliste: Schriftgröße der Überschrift', 'psource-chat' ), 'size', ' div.psource-chat-module-users-list .psource-chat-users-list-header', 'font-size' ),
		);
	}

	/**
	 * @param mixed $styles Submitted overrides.
	 * @param array $fonts Allowed font names.
	 * @return bool
	 */
	public static function valid( $styles, $fonts ) {
		if ( ! is_array( $styles ) ) {
			return false;
		}
		$fields = self::fields();
		foreach ( $styles as $key => $value ) {
			if ( ! isset( $fields[ $key ] ) || ! is_string( $value ) ) {
				return false;
			}
			$value = trim( $value );
			if ( $value === '' ) {
				continue;
			}
			switch ( $fields[ $key ][1] ) {
				case 'size':
					if ( ! preg_match( '/^(?:[0-9]{1,4}(?:\.[0-9]{1,2})?)(?:px|em|rem|%|vh|vw)$/D', $value ) || (float) $value > 2000 ) {
						return false;
					}
					break;
				case 'color':
					if ( ! preg_match( '/^#(?:[0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/iD', $value ) ) {
						return false;
					}
					break;
				case 'font':
					if ( ! isset( $fonts[ $value ] ) ) {
						return false;
					}
					break;
				case 'shape':
					if ( ! in_array( $value, array( 'circle', 'square' ), true ) ) {
						return false;
					}
					break;
			}
		}
		return true;
	}

	/**
	 * @param string $name Input name prefix.
	 * @param string $id Input ID prefix.
	 * @param array $styles Saved values.
	 * @param array $fonts Allowed fonts.
	 * @param string $title Fieldset title.
	 * @param string $inheritance_description Optional description of inherited values.
	 * @param bool $table_layout Whether to use the settings-page table layout.
	 * @return void
	 */
	public static function render_fields( $name, $id, $styles, $fonts, $title, $inheritance_description = '', $table_layout = true ) {
		$styles = is_array( $styles ) ? $styles : array();
		if ( $inheritance_description === '' ) {
			$inheritance_description = __( 'Leere Felder übernehmen die normale Darstellung. Größen mit Einheit angeben, z. B. 30px oder 90%. Farben und Deckkraft können ausgewählt werden.', 'psource-chat' );
		}
		$groups = array(
			'box' => __( 'Chatbox und Titel', 'psource-chat' ),
			'message' => __( 'Nachrichten und Metadaten', 'psource-chat' ),
			'input' => __( 'Nachrichteneingabe', 'psource-chat' ),
			'participant' => __( 'Teilnehmerleiste', 'psource-chat' ),
			'other' => __( 'Weitere Einstellungen', 'psource-chat' ),
		);
		$grouped = array_fill_keys( array_keys( $groups ), array() );
		foreach ( self::fields() as $key => $field ) {
			if ( strpos( $key, 'box_' ) === 0 ) {
				$group = 'box';
			} elseif ( strpos( $key, 'row_message_input_' ) === 0 ) {
				$group = 'input';
			} elseif ( strpos( $key, 'row_' ) === 0 ) {
				$group = 'message';
			} elseif ( strpos( $key, 'users_list_' ) === 0 ) {
				$group = 'participant';
			} else {
				$group = 'other';
			}
			$grouped[ $group ][ $key ] = $field;
		}
		?>
		<fieldset class="psource-chat-mobile-style-settings">
		<details class="psource-chat-ui-style-category">
			<summary>
				<?php echo esc_html( $title ); ?>
				<span class="psource-chat-mobile-style-hint">
					<span class="psource-chat-mobile-style-hint-open"><?php esc_html_e( 'Einstellungen anzeigen', 'psource-chat' ); ?></span>
					<span class="psource-chat-mobile-style-hint-close"><?php esc_html_e( 'Einstellungen ausblenden', 'psource-chat' ); ?></span>
				</span>
			</summary>
			<p class="description"><?php echo esc_html( $inheritance_description ); ?></p>
			<?php foreach ( $grouped as $group => $fields ) : if ( ! $fields ) continue; ?>
			<details class="psource-chat-ui-style-category">
				<summary><?php echo esc_html( $groups[ $group ] ); ?></summary>
			<?php if ( $table_layout ) : ?><table border="0" cellpadding="4" cellspacing="0"><tbody><?php endif; ?>
			<?php foreach ( $fields as $key => $field ) :
				$value = isset( $styles[ $key ] ) && is_string( $styles[ $key ] ) ? $styles[ $key ] : '';
				$field_id = $id . '-' . $key;
				?>
				<?php if ( $table_layout ) : ?><tr><td class="chat-label-column"><?php else : ?><p><?php endif; ?>
					<label for="<?php echo esc_attr( $field_id ); ?>"><?php echo esc_html( $field[0] ); ?></label>
					<?php if ( $table_layout ) : ?></td><td class="chat-value-column"><?php else : ?><br /><?php endif; ?>
					<?php if ( $field[1] === 'font' || $field[1] === 'shape' ) : ?>
						<select data-psource-mobile-style-type="<?php echo esc_attr( $field[1] ); ?>" id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $name . '[' . $key . ']' ); ?>">
							<option value=""><?php esc_html_e( 'Vorgabe übernehmen', 'psource-chat' ); ?></option>
							<?php $choices = $field[1] === 'font' ? array_keys( $fonts ) : array( 'circle', 'square' ); ?>
							<?php foreach ( $choices as $choice ) : ?>
								<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $value, $choice ); ?>><?php echo esc_html( $field[1] === 'shape' ? ( $choice === 'circle' ? __( 'Rund', 'psource-chat' ) : __( 'Eckig', 'psource-chat' ) ) : $choice ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php else : ?>
						<input type="text" data-psource-mobile-style-type="<?php echo esc_attr( $field[1] ); ?>" <?php if ( $field[1] === 'color' ) : ?>class="pickcolor_input psource-chat-optional-color" <?php endif; ?>id="<?php echo esc_attr( $field_id ); ?>" name="<?php echo esc_attr( $name . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>" />
					<?php endif; ?>
				<?php if ( $table_layout ) : ?></td><td class="chat-help-column"></td></tr><?php else : ?></p><?php endif; ?>
			<?php endforeach; ?>
			<?php if ( $table_layout ) : ?></tbody></table><?php endif; ?>
			</details>
			<?php endforeach; ?>
		</details>
		</fieldset>
		<?php
	}

	/**
	 * @param array $styles Validated overrides.
	 * @param array $fonts Font definitions.
	 * @param string $prefix CSS selector for the chat.
	 * @param bool $grouped Whether the selector targets a grouped chat.
	 * @param string $users_position Position of the user list.
	 * @return string
	 */
	public static function css( $styles, $fonts, $prefix, $grouped = false, $users_position = 'none' ) {
		if ( ! self::valid( $styles, $fonts ) ) {
			error_log( 'PS Chat: invalid mobile style settings.' );
			return '';
		}
		$rules = '';
		foreach ( self::fields() as $key => $field ) {
			if ( ! isset( $styles[ $key ] ) || trim( $styles[ $key ] ) === '' ) {
				continue;
			}
			if ( ( $key === 'users_list_width' && ! in_array( $users_position, array( 'left', 'right' ), true ) )
				|| ( $key === 'users_list_height' && ! in_array( $users_position, array( 'above', 'below' ), true ) ) ) {
				continue;
			}
			$value = trim( $styles[ $key ] );
			if ( $field[1] === 'font' ) {
				$value = $fonts[ $value ];
			} elseif ( $field[1] === 'shape' ) {
				$value = $value === 'circle' ? '50%' : '0';
			}
			if ( $key === 'box_width' || $key === 'box_height' ) {
				if ( ! $grouped ) {
					$rules .= $prefix . ':not(.psource-chat-box-min):not(.psource-chat-mobile-panel){' . $field[3] . ':' . $value . ' !important;max-' . $field[3] . ':100' . ( $key === 'box_width' ? 'vw' : 'vh' ) . ';}';
				} elseif ( $key === 'box_width' ) {
					$rules .= $prefix . '{--psource-chat-mobile-group-width:' . $value . ';}';
				} else {
					$rules .= $prefix . '.psource-chat-mobile-panel{height:min(' . $value . ', calc(100vh - 112px)) !important;}';
				}
				continue;
			}
			$declarations = '';
			foreach ( explode( ',', $field[3] ) as $property ) {
				$declarations .= $property . ':' . $value . ( $key === 'users_list_avatar_width' ? ' !important' : '' ) . ';';
			}
			$rules .= $prefix . $field[2] . '{' . $declarations . '}';
			if ( $key === 'box_background_color' ) {
				$rules .= $prefix . ' div.psource-chat-module-message-area{background:' . $value . ';}';
			} elseif ( $key === 'box_header_height' ) {
				$rules .= $prefix . ' div.psource-chat-module-header{box-sizing:border-box;}';
			} elseif ( $key === 'box_border_color' ) {
				$rules .= $prefix . ' div.psource-chat-module-header,' . $prefix . ' ul.psource-chat-actions-menu ul.psource-chat-actions-settings-menu,' . $prefix . ' ul.psource-chat-actions-menu ul.psource-chat-actions-settings-menu li,' . $prefix . ' ul.psource-chat-actions-menu ul.psource-chat-actions-settings-menu a{background-color:' . $value . ';}';
			} elseif ( $key === 'row_message_input_background_color' || $key === 'row_message_input_text_color' ) {
				$property = $key === 'row_message_input_background_color' ? 'background-color' : 'color';
				$rules .= $prefix . ' div.psource-chat-module-message-area textarea.psource-chat-send{' . $property . ':' . $value . ';}';
				if ( $key === 'row_message_input_text_color' ) {
					$rules .= $prefix . ' div.psource-chat-module-message-area textarea.psource-chat-send::placeholder{color:' . $value . ';}';
				}
			} elseif ( $key === 'row_message_input_height' ) {
				$rules .= $prefix . '{--psource-chat-input-min-height:' . $value . ';}';
			} elseif ( $key === 'row_avatar_width' ) {
				$rules .= $prefix . ' div.psource-chat-module-messages-list div.psource-chat-row a.psource-chat-user-avatar,' . $prefix . ' div.psource-chat-module-messages-list div.psource-chat-row a.psource-chat-user-avatar img{width:' . $value . ';height:' . $value . ';}';
			} elseif ( $key === 'row_spacing' ) {
				$rules .= $prefix . ' div.psource-chat-module-messages-list div.psource-chat-row{margin-bottom:' . $value . ';}';
			} elseif ( $key === 'users_list_avatar_width' ) {
				$rules .= $prefix . ' div.psource-chat-module-users-list ul li.psource-chat-user a{width:' . $value . ';}';
				$rules .= $prefix . ' div.psource-chat-module-users-list.psource-chat-users-list-show-avatar ul li.psource-chat-user a{height:' . $value . ';}';
			} elseif ( $key === 'users_list_width' ) {
				$rules .= $prefix . ' div.psource-chat-module-messages-list{width:max(0px, calc(100% - ' . $value . '));}';
			}
		}
		return $rules;
	}
}
