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
			if ( $field[1] === 'color' && ! preg_match( '/^#(?:[0-9a-f]{3}|[0-9a-f]{6})$/iD', $value ) ) {
				return false;
			}
			if ( $field[1] === 'font' && $value !== 'theme' && ! isset( $fonts[ $value ] ) ) {
				return false;
			}
			if ( $field[1] === 'size' && ! in_array( $value, array( 'theme', '10px', '11px', '12px', '13px', '14px', '15px', '16px', '18px', '20px', '24px' ), true ) ) {
				return false;
			}
		}
		return true;
	}

	public static function render_fields( $values, $fonts, $name_prefix = 'chat', $id_prefix = 'chat_' ) {
		?>
		<fieldset class="psource-chat-ui-style-settings">
			<legend><?php esc_html_e( 'Icons und Dropdownmenü', 'psource-chat' ); ?></legend>
			<p class="description"><?php esc_html_e( 'Leere Felder übernehmen die jeweilige Vorgabe. Farben als Hexwert, z. B. #ffffff.', 'psource-chat' ); ?></p>
			<?php foreach ( self::fields() as $key => $field ) :
				$value = isset( $values[ $key ] ) && is_string( $values[ $key ] ) ? $values[ $key ] : '';
				$id = $id_prefix . $key;
				?>
				<p><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field[0] ); ?></label><br />
				<?php if ( $field[1] === 'color' ) : ?>
					<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name_prefix . '[' . $key . ']' ); ?>" value="<?php echo esc_attr( $value ); ?>" placeholder="#ffffff" />
				<?php else : ?>
					<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name_prefix . '[' . $key . ']' ); ?>">
						<option value=""><?php esc_html_e( 'Vorgabe übernehmen', 'psource-chat' ); ?></option>
						<option value="theme" <?php selected( $value, 'theme' ); ?>><?php esc_html_e( 'Vom Theme übernehmen', 'psource-chat' ); ?></option>
						<?php $choices = $field[1] === 'font' ? array_keys( $fonts ) : array( '10px', '11px', '12px', '13px', '14px', '15px', '16px', '18px', '20px', '24px' ); ?>
						<?php foreach ( $choices as $choice ) : ?>
							<option value="<?php echo esc_attr( $choice ); ?>" <?php selected( $value, $choice ); ?>><?php echo esc_html( $choice ); ?></option>
						<?php endforeach; ?>
					</select>
				<?php endif; ?></p>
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
			if ( empty( $values[ $key ] ) ) {
				continue;
			}
			$value = $values[ $key ];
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
