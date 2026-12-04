<?php

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once( ABSPATH . 'wp-admin/includes/class-wp-list-table.php' );
}

if ( ! class_exists( 'PSOURCEChat_Session_Messages_Table' ) ) {
	class PSOURCEChat_Session_Messages_Table extends WP_List_Table {

		//var $_parent;	// The parent Snapshot instance
		var $filters = array();
		var $item;
		var $log_item;

		var $moderator_names_loaded = false;
		var $moderator_names = array();

		var $user_names_loaded = false;
		var $user_names = array();

		function __construct() {
			global $status, $page;

			//Set parent defaults
			parent::__construct( array(
					'singular' => 'Message',     //singular name of the listed records
					'plural'   => 'Messages',    //plural name of the listed records
					'ajax'     => true        //does this table support ajax?
				)
			);

			$this->check_table_filters();
		}

		function get_table_classes() {
			return array( 'widefat', 'fixed', 'psource-chat-session-messages-table' );
		}

		function get_bulk_actions() {
			global $psource_chat;

			$actions = array(
				'hide'   => __( 'Ausblenden', 'psource-chat' ),
				'unhide' => __( 'Einblenden', 'psource-chat' )
			);

			if ( $this->log_item->archived == 'yes' ) {
				$actions['delete'] = __( 'Löschen', 'psource-chat' );
			}

			return $actions;
		}

		function check_table_filters() {
			global $wpdb, $blog_id;

			$this->filters = array();

			if ( isset( $_GET['lid'] ) ) {
				$this->filters['chat-log-id'] = intval( $_GET['lid'] );
			} else {
				$this->filters['chat-log-id'] = 0;
			}

			if ( isset( $_GET['chat_id'] ) ) {
				$this->filters['chat_id'] = esc_attr( $_GET['chat_id'] );
			} else {
				$this->filters['chat_id'] = 0;
			}

			if ( ( isset( $_GET['status'] ) ) && ( ! empty( $_GET['status'] ) ) ) {
				$this->filters['status'] = strtolower( esc_attr( $_GET['status'] ) );
				if ( $this->filters['status'] == "open" ) {
					$this->filters['status'] = 'no';
				} else if ( $this->filters['status'] == "archived" ) {
					$this->filters['status'] = 'yes';
				} else if ( $this->filters['status'] == "hidden" ) {
					$this->filters['status'] = 'hidden';
				} else {
					$this->filters['status'] = '';
				}

			} else {
				$this->filters['status'] = '';
			}

			if ( ( isset( $_GET['users'] ) ) && ( ! empty( $_GET['users'] ) ) ) {
				$this->filters['users'] = esc_attr( $_GET['users'] );
			} else {
				$this->filters['users'] = '';
			}

			if ( ( isset( $_GET['moderators'] ) ) && ( ! empty( $_GET['moderators'] ) ) ) {
				$this->filters['moderators'] = esc_attr( $_GET['moderators'] );
			} else {
				$this->filters['moderators'] = '';
			}

			if ( ( isset( $_GET['s'] ) ) && ( ! empty( $_GET['s'] ) ) ) {
				$this->filters['search'] = esc_attr( $_GET['s'] );
			} else {
				$this->filters['search'] = '';
			}

			if ( is_multisite() ) {
				if ( strncasecmp( $this->filters['chat_id'], 'private-', strlen( 'private-' ) ) === 0 ) {
					$this->filters['blog_id'] = 0;
				} else if ( is_network_admin() ) {
					$this->filters['blog_id'] = 0;
				} else {
					$this->filters['blog_id'] = $blog_id;
				}
			} else {
				$this->filters['blog_id'] = $blog_id;
			}

			$sql_str = $wpdb->prepare( "SELECT * FROM " . PSOURCE_Chat::tablename( 'log' ) . " WHERE id=%d", $this->filters['chat-log-id'] );
			if ( is_multisite() ) {
				$sql_str .= " AND blog_id=" . $this->filters['blog_id'];
			}
			$sql_str .= " LIMIT 1";
			$this->log_item = $wpdb->get_row( $sql_str );

			if ( $this->moderator_names_loaded == false ) {
				if ( $this->log_item->archived == 'no' ) {
					$sql_str = $wpdb->prepare( "SELECT name FROM " . PSOURCE_Chat::tablename( 'message' ) . " WHERE moderator = %s AND chat_id = %s AND archived = %s GROUP BY name ORDER BY name", 'yes', $this->filters['chat_id'], 'no' );

				} else {
					$sql_str = $wpdb->prepare( "SELECT name FROM " . PSOURCE_Chat::tablename( 'message' ) . " WHERE moderator = %s AND chat_id = %s AND log_id = %d GROUP BY name ORDER BY name", 'yes', $this->filters['chat_id'], $this->filters['chat-log-id'] );
				}
				$this->moderator_names        = $wpdb->get_col( $sql_str );
				$this->moderator_names_loaded = true;
			}

			if ( $this->user_names_loaded == false ) {
				if ( $this->log_item->archived == 'no' ) {
					$sql_str = $wpdb->prepare( "SELECT name FROM " . PSOURCE_Chat::tablename( 'message' ) . " WHERE moderator = %s AND chat_id = %s AND archived = %s GROUP BY name ORDER BY name", 'no', $this->filters['chat_id'], 'no' );
				} else {
					$sql_str = $wpdb->prepare( "SELECT name FROM " . PSOURCE_Chat::tablename( 'message' ) . " WHERE moderator = %s AND chat_id = %s AND log_id = %d GROUP BY name ORDER BY name", 'no', $this->filters['chat_id'], $this->filters['chat-log-id'] );

				}
				//echo "sql_str=[". $sql_str ."]<br />";
				$this->user_names        = $wpdb->get_col( $sql_str );
				$this->user_names_loaded = true;
			}

			return $this->filters;
		}

		function extra_tablenav( $which ) {

			if ( $which == "top" ) {
				$HAS_FILTERS = false;

				?>
				<div class="alignleft actions"><?php

				$this->show_filters_chat_status();
				$this->show_filters_moderators();
				$this->show_filters_users();

				?></div><?php
				?>
				<input id="post-query-submit" class="button-secondary" type="submit" value="Filter" name="chat-filter"><?php
			}
		}

		function show_filters_chat_status() {
			global $psource_chat;
			?>
			<select name="status" id="status">
				<option value=""><?php _e( 'Zeige jeden Status', 'psource-chat' ); ?></option>
				<option <?php if ( 'archived' == $this->filters['status'] ) {
					echo ' selected="selected" ';
				} ?>
					value="archived"><?php _e( 'Archiviert', 'psource-chat' ); ?></option>
				<option <?php if ( 'hidden' == $this->filters['status'] ) {
					echo ' selected="selected" ';
				} ?>
					value="hidden"><?php _e( 'Versteckt', 'psource-chat' ); ?></option>
			</select>
		<?php
		}

		function show_filters_moderators() {
			global $psource_chat;

			if ( ( $this->moderator_names ) && ( count( $this->moderator_names ) ) ) {
				?>
				<select name="moderators" id="moderators">
					<option value=""><?php _e( 'Alle Moderatoren anzeigen', 'psource-chat' ); ?></option>
					<?php if ( $this->filters['users'] != '__NONE__' ) { ?>
						<option value="__NONE__" <?php selected( $this->filters['moderators'], '__NONE__' ) ?>><?php _e( 'Keine Moderatoren anzeigen', 'psource-chat' ); ?></option>
					<?php } ?>
					<?php
					foreach ( $this->moderator_names as $moderator_name ) {
						?>
						<option <?php selected( $this->filters['moderators'], urlencode( $moderator_name ) ) ?>
						value="<?php echo urlencode( $moderator_name ) ?>"><?php echo $moderator_name; ?></option><?php
					}
					?>
				</select>
			<?php
			}
		}

		function show_filters_users() {
			global $psource_chat;

			if ( ( $this->user_names ) && ( count( $this->user_names ) ) ) {
				?>
				<select name="users" id="users">
					<option value=""><?php _e( 'Alle Benutzer anzeigen', 'psource-chat' ); ?></option>
					<?php if ( $this->filters['moderators'] != '__NONE__' ) { ?>
						<option value="__NONE__" <?php selected( $this->filters['users'], '__NONE__' ) ?>><?php _e( 'Keine Benutzer anzeigen', 'psource-chat' ); ?></option>
					<?php } ?>
					<?php
					foreach ( $this->user_names as $user_name ) {
						?>
						<option <?php if ( $user_name == $this->filters['users'] ) {
							echo ' selected="selected" ';
						} ?>
						value="<?php echo urlencode( $user_name ) ?>"><?php echo $user_name; ?></option><?php
					}
					?>
				</select>
			<?php
			}
		}

		function single_row_columns( $item ) {
			list( $columns, $hidden ) = $this->get_column_info();

			if ( $item->deleted == "yes" ) {
				$chat_log_class = " chat-log-deleted";
			} else {
				$chat_log_class = "";
			}

			foreach ( $columns as $column_name => $column_display_name ) {
				$class = "class='$column_name column-$column_name $chat_log_class'";

				$style = '';
				if ( in_array( $column_name, $hidden ) ) {
					$style = ' style="display:none;"';
				}

				$attributes = "$class$style";

				if ( 'cb' == $column_name ) {
					echo '<th scope="row" class="check-column ' . $chat_log_class . '">';
					echo $this->column_cb( $item );
					echo '</th>';
				} elseif ( method_exists( $this, 'column_' . $column_name ) ) {
					echo "<td $attributes>";
					echo call_user_func( array( &$this, 'column_' . $column_name ), $item );
					echo "</td>";
				} else {
					echo "<td $attributes>";
					echo $this->column_default( $item, $column_name );
					echo "</td>";
				}
			}
		}

		function highlight_search_term( $text ) {
			//$this->filters = $this->check_table_filters();
			if ( ( isset( $this->filters['search'] ) ) && ( ! empty( $this->filters['search'] ) ) ) {
				$keys = implode( '|', explode( ' ', $this->filters['search'] ) );
				$text = preg_replace( '/(' . $keys . ')/iu', '<span class="chat-search-term">\0</span>', $text );
			}

			return $text;
		}


		function column_default( $item, $column_name ) {
			echo "&nbsp;";
		}

		function column_cb( $item ) {
			?><input type="checkbox" name="chat-messages-bulk[]" value="<?php echo $item->id; ?>" /><?php
		}

		function get_columns() {
			global $psource_chat;

			$columns = array();

			$columns['cb']        = '<input type="checkbox" />';
			$columns['timestamp'] = __( 'Zeit', 'psource-chat' );
			$columns['status']    = __( 'Status', 'psource-chat' );
			$columns['user']      = __( 'Benutzer', 'psource-chat' );
			$columns['message']   = __( 'Nachricht', 'psource-chat' );

			return $columns;
		}

		function column_timestamp( $item ) {
			global $psource_chat;

			if ( isset( $psource_chat->_chat_options_defaults[ $item->session_type ]['row_date_format'] ) ) {
				$row_date_format = $psource_chat->_chat_options_defaults[ $item->session_type ]['row_date_format'];
			} else {
				$row_date_format = get_option( 'date_format' );
			}

			if ( isset( $psource_chat->_chat_options_defaults[ $item->session_type ]['row_time_format'] ) ) {
				$row_time_format = $psource_chat->_chat_options_defaults[ $item->session_type ]['row_time_format'];
			} else {
				$row_time_format = get_option( 'time_format' );
			}

			$date_str = date_i18n( $row_date_format, strtotime( $item->timestamp ) + get_option( 'gmt_offset' ) * 3600, false );
			$date_str .= " ";
			$date_str .= date_i18n( $row_time_format, strtotime( $item->timestamp ) + get_option( 'gmt_offset' ) * 3600, false );

			echo $date_str;

			$chat_href = esc_url_raw( remove_query_arg( array( '_wpnonce', 'maction', 'message' ) ) );

			$chat_href = add_query_arg( 'mid', $item->id, $chat_href );
			$chat_href = add_query_arg( '_wpnonce', wp_create_nonce( 'chat-message-item' ), $chat_href );

			$details_array = array();


			$chat_href_tmp = remove_query_arg( array( 's' ), $chat_href );

			if ( $item->session_type != 'private' ) {
				if ( $item->deleted == 'no' ) {
					$chat_hide_href        = add_query_arg( 'maction', 'hide', $chat_href_tmp );
					$details_array['hide'] = array(
						'label' => __( 'hide', 'psource-chat' ),
						'title' => __( 'Blende diese Chat-Nachricht aus der Öffentlichkeit aus', 'psource-chat' ),
						'href'  => $chat_hide_href
					);
				} else {
					$chat_unhide_href        = add_query_arg( 'maction', 'unhide', $chat_href_tmp );
					$details_array['unhide'] = array(
						'label' => __( 'unhide', 'psource-chat' ),
						'title' => __( 'Blende diese Chat-Nachricht ein, um die öffentliche Ansicht zu ermöglichen', 'psource-chat' ),
						'href'  => $chat_unhide_href
					);
				}
			}
			if ( $this->log_item->archived == 'yes' ) {
				$chat_delete_href        = add_query_arg( 'maction', 'delete', $chat_href_tmp );
				$details_array['delete'] = array(
					'label' => __( 'delete', 'psource-chat' ),
					'title' => __( 'Lösche diese Chat-Nachricht dauerhaft', 'psource-chat' ),
					'href'  => $chat_delete_href
				);
			}
			?>
			<div class="row-actions" style="margin:0; padding:0;"><?php
				$details_link_str = '';
				foreach ( $details_array as $key => $link ) {
					if ( ! empty( $details_link_str ) ) {
						$details_link_str .= ' | ';
					}

					$details_link_str .= '<span class="' . $key . '"><a href="' . $link['href'] . '" title="' . $link['title'] . '">' . $link['label'] . '</a></span>';
				}
				echo $details_link_str;

				?></div>
		<?php
		}

		function column_user( $item ) {
			if ( $item->moderator == 'yes' ) {
				$chat_user_moderator_class = ' chat-user-moderator ';
			} else {
				$chat_user_moderator_class = '';
			}
			$avatar_url = PSource_Chat_Avatar::get_record_avatar( $item, 32 );
			echo '<span class="chat-user-avatar ' . $chat_user_moderator_class . '"><img src="' . PSource_Chat_Avatar::escape_avatar_url( $avatar_url ) . '" alt="' . esc_attr( $item->name ) . '" width="32" height="32" class="avatar avatar-32 photo" /></span><span class="chat-user-name ' . $chat_user_moderator_class . '">' . $item->name . '</span><br /><span class="chat-ip-address ' . $chat_user_moderator_class . '">' . $item->ip_address . '</span>';
		}

		function column_status( $item ) {
			global $psource_chat;

			if ( $item->archived == "yes" ) {
				if ( $item->deleted == "yes" ) {
					_e( 'Versteckt', 'psource-chat' );
				} else {
					_e( 'Archiviert', 'psource-chat' );
				}
			} else if ( $item->archived == "no" ) {
				_e( 'Offen', 'psource-chat' );
			}
		}

		function column_message( $item ) {
			global $psource_chat;

			echo $this->highlight_search_term( stripslashes( $item->message ) );
		}

		function column_blog( $item ) {

			if ( isset( $item->blog_id ) ) {
				$blog = get_blog_details( $item->blog_id );
				if ( $blog ) {
					echo $blog->blogname . "<br /> (" . $blog->domain . ")";
				} else {
					echo "&nbsp;";
				}
			} else {
				echo "&nbsp;";
			}
		}

		function get_hidden_columns() {
			$screen = get_current_screen();
			$hidden = get_hidden_columns( $screen );

			// Don't want the user to hide the 'File' column
			//$file_idx = array_search('file', $hidden);
			//if ($file_idx !== false) {
			//	unset($hidden[$file_idx]);
			//}

			return $hidden;
		}

		function get_sortable_columns() {

			$sortable_columns = array();

			return $sortable_columns;
		}

		function display() {
			extract( $this->_args );
			$this->display_tablenav( 'top' );
			?>
			<div class="psource-session-logs-table-wrap">
			<table class="wp-list-table <?php echo implode( ' ', $this->get_table_classes() ); ?>" cellspacing="0">
				<thead>
				<tr>
					<?php $this->print_column_headers(); ?>
				</tr>
				</thead>
				<tbody id="the-list"<?php if ( $singular ) {
					echo " class='list:$singular'";
				} ?>>
				<?php $this->display_rows_or_placeholder(); ?>
				</tbody>
				<tfoot>
				<tr>
					<?php $this->print_column_headers( false ); ?>
				</tr>
				</tfoot>
			</table>
			</div>
			<?php
			$this->display_tablenav( 'bottom' );
		}


		function prepare_items() {
			global $wpdb, $blog_id;

			$columns  = $this->get_columns();
			$hidden   = $this->get_hidden_columns();
			$sortable = $this->get_sortable_columns();

			$this->_column_headers = array( $columns, $hidden, $sortable );

			$current_page = $this->get_pagenum();

			$per_page = get_user_meta( get_current_user_id(), 'chat_page_chat_session_messages_per_page', true );
			//echo "per_page[". $per_page ."]<br />";
			if ( ( ! $per_page ) || ( $per_page < 1 ) ) {
				$per_page = 20;
			}

			$current_page = $this->get_pagenum();
			$page_offset  = ( $current_page - 1 ) * intval( $per_page );

			if ( empty( $this->filters['chat-log-id'] ) ) {
				return;
			}

			$message_table = PSOURCE_Chat::tablename( 'message' );

			$where_clauses = array(
				'blog_id = %d',
				'chat_id = %s',
				'log_id = %d',
				'session_type = %s',
			);
			$query_params  = array(
				intval( $this->filters['blog_id'] ),
				(string) $this->filters['chat_id'],
				intval( $this->log_item->id ),
				(string) $this->log_item->session_type,
			);

			if ( ! empty( $this->filters['search'] ) ) {
				$where_clauses[] = 'message LIKE %s';
				$query_params[]  = '%' . $wpdb->esc_like( $this->filters['search'] ) . '%';
			}

			if ( ( isset( $this->filters['status'] ) ) && ( ! empty( $this->filters['status'] ) ) ) {
				if ( $this->filters['status'] == 'hidden' ) {
					$where_clauses[] = "`deleted` = 'yes'";
				}
			}

			$names_array = array();

			if ( ( isset( $this->filters['moderators'] ) ) && ( ! empty( $this->filters['moderators'] ) ) ) {
				if ( $this->filters['moderators'] != '__NONE__' ) {
					$names_array = array_merge( $names_array, array( urldecode( $this->filters['moderators'] ) ) );
				}
			} else {
				$names_array = array_merge( $this->moderator_names, $names_array );
			}

			if ( ( isset( $this->filters['users'] ) ) && ( ! empty( $this->filters['users'] ) ) ) {
				if ( $this->filters['users'] != '__NONE__' ) {
					$names_array = array_merge( $names_array, array( urldecode( $this->filters['users'] ) ) );
				}
			} else {
				$names_array = array_merge( $names_array, $this->user_names );
			}
			$names_array = array_unique( $names_array );

			if ( count( $names_array ) ) {
				$placeholders    = implode( ',', array_fill( 0, count( $names_array ), '%s' ) );
				$where_clauses[] = "name IN ({$placeholders})";
				foreach ( $names_array as $name ) {
					$query_params[] = (string) $name;
				}
			}

			$where_sql = ' WHERE ' . implode( ' AND ', $where_clauses );

			$count_sql      = "SELECT COUNT(*) FROM {$message_table}{$where_sql}";
			$count_prepared = call_user_func_array( array( $wpdb, 'prepare' ), array_merge( array( $count_sql ), $query_params ) );
			$total_items    = intval( $wpdb->get_var( $count_prepared ) );

			if ( $total_items > 0 ) {
				$items_sql      = "SELECT * FROM {$message_table}{$where_sql} ORDER BY timestamp ASC LIMIT %d OFFSET %d";
				$items_params   = array_merge( $query_params, array( intval( $per_page ), intval( $page_offset ) ) );
				$items_prepared = call_user_func_array( array( $wpdb, 'prepare' ), array_merge( array( $items_sql ), $items_params ) );
				$this->items    = $wpdb->get_results( $items_prepared );
				if ( is_array( $this->items ) ) {
					PSource_Chat_Avatar::prime_user_ids( $this->items );
				}
			}

			$this->set_pagination_args( array(
				'total_items' => $total_items,
				'per_page'    => intval( $per_page ),
				'total_pages' => ceil( intval( $total_items ) / intval( $per_page ) ),
			) );
		}
	}
}