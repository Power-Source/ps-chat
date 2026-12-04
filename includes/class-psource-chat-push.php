<?php
/**
 * Optional PSOURCE Push Management integration.
 */
defined( 'ABSPATH' ) || exit;

class PSource_Chat_Push {
	const INVITATIONS = 'ps-chat-invitations';
	const SITE = 'ps-chat-site';
	const NETWORK_SITE = 'ps-chat-network-site';
	const PRIVATE_PREFIX = 'ps-chat-private-';
	const GROUP_PREFIX = 'ps-chat-group-';
	const PAGE_PREFIX = 'ps-chat-page-';
	const WIDGET_PREFIX = 'ps-chat-widget-';
	const DASHBOARD = 'ps-chat-dashboard';
	const NETWORK_DASHBOARD = 'ps-chat-network-dashboard';
	private static $registered = array();

	public static function boot() {
		add_action( 'init', array( __CLASS__, 'register_fixed_channels' ), 20 );
		add_action( 'psource_push_management_discover_channels', array( __CLASS__, 'discover' ) );
		add_action( 'psource_push_management_resolve_channel', array( __CLASS__, 'resolve' ) );
		add_action( 'psource_chat_message_saved', array( __CLASS__, 'message_saved' ), 10, 5 );
		add_action( 'psource_chat_private_invitation_saved', array( __CLASS__, 'invitation_saved' ), 10, 3 );
		add_action( 'psource_chat_push_deliver', array( __CLASS__, 'deliver_event' ), 10, 5 );
	}

	private static function enabled( $type ) {
		$options = get_option( 'psource-chat-global', array() );
		$options = is_array( $options ) ? $options : array();
		$key = 'push_' . $type;
		$site = isset( $options[ $key ] ) ? $options[ $key ] : 'inherit';
		$active_plugins = is_multisite() ? get_site_option( 'active_sitewide_plugins', array() ) : array();
		if ( is_array( $active_plugins ) && isset( $active_plugins[ plugin_basename( dirname( __DIR__ ) . '/psource-chat.php' ) ] ) ) {
			$network = get_site_option( 'psource-chat-global', array() );
			if ( ! is_array( $network ) || empty( $network['push_network'] ) || $network['push_network'] !== 'enabled' ) {
				return false;
			}
			if ( empty( $network['push_site_override'] ) || $network['push_site_override'] !== 'enabled' || $site === 'inherit' ) {
				return isset( $network[ $key ] ) && $network[ $key ] === 'enabled';
			}
		}
		return $site === 'enabled';
	}

	private static function private_id( $id ) {
		return is_string( $id ) && strlen( $id ) <= 40 && preg_match( '/^private-[a-zA-Z0-9_-]+$/D', $id )
			&& ! PSource_Chat_System::is_system_session( $id );
	}

	private static function private_channel( $id ) {
		return self::PRIVATE_PREFIX . bin2hex( $id );
	}

	private static function register( $id, $label, $session ) {
		$blog_id = get_current_blog_id();
		if ( isset( self::$registered[ $blog_id ][ $id ] ) ) {
			return;
		}
		$active = is_multisite() ? get_site_option( 'active_sitewide_plugins', array() ) : array();
		$shared = in_array( $session['kind'], array( 'invitation', 'private', 'network_site' ), true )
			|| ( $session['kind'] === 'dashboard' && ! empty( $session['network'] ) );
		$network_scope = $shared && ( ! is_multisite() || ( is_array( $active )
			&& isset( $active[ plugin_basename( dirname( __DIR__ ) . '/psource-chat.php' ) ] ) ) );
		$result = psource_push_management_register_channel( $id, array(
			'label' => $label,
			'scope' => $network_scope ? 'network' : 'site',
			'authorize' => function ( $user_id, $context, $phase ) use ( $session ) {
				return PSource_Chat_Push::authorize( $user_id, $context, $phase, $session );
			},
			'render' => function ( $user_id, $context ) use ( $session ) {
				return PSource_Chat_Push::render( $user_id, $context, $session );
			},
		) );
		if ( is_wp_error( $result ) ) {
			error_log( 'PS Chat: Push channel registration failed.' );
		} else {
			self::$registered[ $blog_id ][ $id ] = true;
		}
	}

	public static function register_fixed_channels() {
		if ( ! function_exists( 'psource_push_management_register_channel' ) ) {
			return;
		}
		self::register( self::INVITATIONS, __( 'Private Chat-Einladungen', 'psource-chat' ), array( 'kind' => 'invitation' ) );
		self::register( self::SITE, __( 'Website-Chat', 'psource-chat' ), array( 'kind' => 'site' ) );
		self::register( self::NETWORK_SITE, __( 'Netzwerk-Chat', 'psource-chat' ), array( 'kind' => 'network_site' ) );
		self::register( self::DASHBOARD, __( 'Dashboardchat', 'psource-chat' ), array( 'kind' => 'dashboard', 'network' => false ) );
		self::register( self::NETWORK_DASHBOARD, __( 'Netzwerk-Dashboardchat', 'psource-chat' ), array( 'kind' => 'dashboard', 'network' => true ) );
	}

	public static function discover( $user_id ) {
		global $wpdb;
		if ( (int) $user_id !== get_current_user_id() ) {
			return;
		}
		if ( self::enabled( 'page' ) ) {
			$posts = $wpdb->get_col( $wpdb->prepare(
				"SELECT ID FROM {$wpdb->posts} WHERE post_status='publish' AND post_password='' AND post_content LIKE %s",
				'%[chat%'
			) );
			if ( $wpdb->last_error || ! is_array( $posts ) ) {
				error_log( 'PS Chat: Push-enabled posts could not be discovered.' );
			} else {
				foreach ( $posts as $post_id ) {
					$post = get_post( (int) $post_id );
					foreach ( self::post_sessions( $post ) as $id => $settings ) {
						self::resolve( self::page_channel( (int) $post_id, $id ) );
					}
				}
			}
		}
		if ( self::enabled( 'widget' ) ) {
			$sidebars = wp_get_sidebars_widgets();
			if ( is_array( $sidebars ) ) {
				foreach ( $sidebars as $sidebar => $widgets ) {
					if ( ! isset( $GLOBALS['wp_registered_sidebars'][ $sidebar ] ) || ! is_array( $widgets ) ) {
						continue;
					}
					foreach ( $widgets as $widget ) {
						if ( is_string( $widget ) && preg_match( '/^psourcechatwidget-([1-9][0-9]*)$/D', $widget, $match ) ) {
							self::resolve( self::WIDGET_PREFIX . $match[1] );
						}
					}
				}
			}
		}
		if ( self::enabled( 'group' ) && function_exists( 'groups_get_user_groups' ) ) {
			$groups = groups_get_user_groups( $user_id );
			if ( is_array( $groups ) && isset( $groups['groups'] ) && is_array( $groups['groups'] ) ) {
				foreach ( $groups['groups'] as $group_id ) {
					self::resolve( self::GROUP_PREFIX . (int) $group_id );
				}
			}
		}
		if ( ! self::enabled( 'private' ) ) {
			return;
		}
		$rows = $wpdb->get_results( $wpdb->prepare(
			'SELECT chat_id, message FROM ' . PSOURCE_Chat::tablename( 'message' )
			. " WHERE blog_id=0 AND session_type='invite' AND auth_hash=%s AND archived='no' AND deleted='no'",
			md5( (string) $user_id )
		) );
		if ( $wpdb->last_error || ! is_array( $rows ) ) {
			error_log( 'PS Chat: private Push channels could not be discovered.' );
			return;
		}
		foreach ( $rows as $row ) {
			$invite = maybe_unserialize( $row->message );
			if ( self::private_id( $row->chat_id ) && is_array( $invite )
				&& isset( $invite['invite-status'] ) && $invite['invite-status'] === 'accepted' ) {
				self::resolve( self::private_channel( $row->chat_id ) );
			}
		}
	}

	public static function resolve( $channel ) {
		if ( ! function_exists( 'psource_push_management_register_channel' ) || ! is_string( $channel ) ) {
			return;
		}
		if ( preg_match( '/^ps-chat-page-([1-9][0-9]*)-([a-f0-9]+)$/D', $channel, $match ) && strlen( $match[2] ) % 2 === 0 ) {
			$id = hex2bin( $match[2] );
			$post = get_post( (int) $match[1] );
			$sessions = self::post_sessions( $post );
			if ( isset( $sessions[ $id ] ) ) {
				self::register( $channel, sprintf( __( 'Beitragschat: %s (%s)', 'psource-chat' ), get_the_title( $post ), $id ), array( 'kind' => 'page', 'post_id' => (int) $match[1], 'id' => $id ) );
			}
			return;
		}
		if ( preg_match( '/^ps-chat-widget-([1-9][0-9]*)$/D', $channel, $match ) ) {
			$number = (int) $match[1];
			$session = self::widget_session( $number );
			if ( $session ) {
				$title = ! empty( $session['box_title'] ) && is_string( $session['box_title'] ) ? wp_strip_all_tags( $session['box_title'] ) : (string) $number;
				self::register( $channel, sprintf( __( 'Widgetchat: %s', 'psource-chat' ), $title ), array( 'kind' => 'widget', 'number' => $number ) );
			}
			return;
		}
		if ( preg_match( '/^ps-chat-group-([1-9][0-9]*)$/D', $channel, $match ) ) {
			$group_id = (int) $match[1];
			if ( ! function_exists( 'groups_get_group' ) || ! function_exists( 'groups_get_groupmeta' )
				|| groups_get_groupmeta( $group_id, 'psource_chat_bp_group_enable', true ) !== 'yes' ) {
				return;
			}
			$group = groups_get_group( array( 'group_id' => $group_id ) );
			if ( ! $group || empty( $group->id ) || empty( $group->name ) ) {
				return;
			}
			self::register( $channel, sprintf( __( 'Gruppenchat: %s', 'psource-chat' ), $group->name ), array( 'kind' => 'group', 'id' => $group_id ) );
			return;
		}
		if ( strpos( $channel, self::PRIVATE_PREFIX ) !== 0 ) {
			return;
		}
		$encoded = substr( $channel, strlen( self::PRIVATE_PREFIX ) );
		if ( $encoded === '' || strlen( $encoded ) % 2 || ! ctype_xdigit( $encoded ) || strtolower( $encoded ) !== $encoded ) {
			return;
		}
		$id = hex2bin( $encoded );
		if ( ! self::private_id( $id ) ) {
			return;
		}
		$label = sprintf( __( 'Privater Chat %s', 'psource-chat' ), substr( $id, -8 ) );
		self::register( $channel, $label, array( 'kind' => 'private', 'id' => $id ) );
	}

	private static function page_channel( $post_id, $id ) {
		return self::PAGE_PREFIX . $post_id . '-' . bin2hex( $id );
	}

	private static function post_sessions( $post ) {
		global $psource_chat;
		if ( ! $post || $post->post_status !== 'publish' || ! empty( $post->post_password )
			|| ! is_string( $post->post_content ) || empty( $psource_chat->_chat_options['page'] )
			|| ! self::post_filters_supported( $post->post_content ) ) {
			return array();
		}
		$sessions = array();
		$duplicates = array();
		if ( false === preg_match_all( '/' . get_shortcode_regex( array( 'chat' ) ) . '/s', $post->post_content, $matches, PREG_SET_ORDER ) ) {
			error_log( 'PS Chat: Push shortcode discovery failed.' );
			return array();
		}
		foreach ( $matches as $match ) {
			if ( $match[1] === '[' && $match[6] === ']' ) {
				continue;
			}
			$atts = shortcode_parse_atts( $match[3] );
			$atts = is_array( $atts ) ? $atts : array();
			if ( ! empty( $atts['session_type'] ) && $atts['session_type'] !== 'page' ) {
				continue;
			}
			$id = isset( $atts['id'] ) && $atts['id'] !== '' ? $atts['id'] : $post->post_type . '-' . $post->ID;
			if ( ! is_string( $id ) || strlen( $id ) > 40 || ! preg_match( '/^[a-zA-Z0-9_-]+$/D', $id ) ) {
				continue;
			}
			if ( isset( $sessions[ $id ] ) || isset( $duplicates[ $id ] ) ) {
				unset( $sessions[ $id ] );
				$duplicates[ $id ] = true;
				continue;
			}
			// Even a disabled duplicate makes it impossible to identify the message's source.
			$duplicates[ $id ] = true;
			if ( ( isset( $atts['push_instance'] ) && $atts['push_instance'] !== 'enabled' ) || ! empty( $atts['access_provider'] ) ) {
				continue;
			}
			if ( ! empty( $atts['login_options'] ) && is_string( $atts['login_options'] ) ) {
				$atts['login_options'] = array_map( 'trim', explode( ',', $atts['login_options'] ) );
			}
			$session = wp_parse_args( $atts, $psource_chat->_chat_options['page'] );
			$session['id'] = $id;
			$session['session_type'] = 'page';
			$session['blog_id'] = get_current_blog_id();
			$session['session_url'] = get_permalink( $post );
			$sessions[ $id ] = $session;
		}
		return $sessions;
	}

	private static function post_filters_supported( $content ) {
		global $wp_filter;
		if ( strpos( $content, '<!-- wp:' ) !== false ) {
			foreach ( array( 'render_block', 'pre_render_block', 'render_block_data' ) as $filter ) {
				if ( has_filter( $filter ) ) {
					return false;
				}
			}
		}
		if ( ! isset( $wp_filter['the_content'] ) ) {
			return true;
		}
		$hook = $wp_filter['the_content'];
		if ( ! is_object( $hook ) || ! isset( $hook->callbacks ) || ! is_array( $hook->callbacks ) ) {
			return false;
		}
		$core = array( 'wptexturize', 'convert_smilies', 'wpautop', 'shortcode_unautop', 'prepend_attachment',
			'wp_filter_content_tags', 'wp_replace_insecure_home_url', 'do_shortcode', 'do_blocks',
			'capital_P_dangit', 'wp_make_content_images_responsive' );
		foreach ( $hook->callbacks as $callbacks ) {
			foreach ( $callbacks as $callback ) {
				$function = isset( $callback['function'] ) ? $callback['function'] : null;
				if ( is_string( $function ) && in_array( $function, $core, true ) ) {
					continue;
				}
				if ( is_array( $function ) && count( $function ) === 2 && $function[0] instanceof WP_Embed
					&& in_array( $function[1], array( 'run_shortcode', 'autoembed' ), true ) ) {
					continue;
				}
				return false;
			}
		}
		return true;
	}

	private static function widget_session( $number ) {
		global $psource_chat;
		foreach ( array( 'widget_display_callback', 'dynamic_sidebar_params', 'sidebars_widgets' ) as $filter ) {
			if ( has_filter( $filter ) ) {
				return false;
			}
		}
		$id = 'psourcechatwidget-' . $number;
		$sidebars = wp_get_sidebars_widgets();
		$active = false;
		if ( is_array( $sidebars ) ) {
			foreach ( $sidebars as $sidebar => $widgets ) {
				if ( isset( $GLOBALS['wp_registered_sidebars'][ $sidebar ] ) && is_array( $widgets ) && in_array( $id, $widgets, true ) ) {
					$active = true;
					break;
				}
			}
		}
		$widgets = get_option( 'widget_psourcechatwidget', array() );
		if ( ! $active || ! is_array( $widgets ) || ! isset( $widgets[ $number ] ) || ! is_array( $widgets[ $number ] )
			|| ( isset( $widgets[ $number ]['push_instance'] ) && $widgets[ $number ]['push_instance'] !== 'enabled' )
			|| empty( $psource_chat->_chat_options['widget'] ) ) {
			return false;
		}
		$session = wp_parse_args( $widgets[ $number ], $psource_chat->_chat_options['widget'] );
		$session['id'] = $id;
		$session['session_type'] = 'widget';
		$session['blog_id'] = get_current_blog_id();
		return $session;
	}

	private static function session( $definition, $context ) {
		global $psource_chat;
		if ( $definition['kind'] === 'page' ) {
			$sessions = self::post_sessions( get_post( $definition['post_id'] ) );
			return self::enabled( 'page' ) && isset( $sessions[ $definition['id'] ] ) ? $sessions[ $definition['id'] ] : false;
		}
		if ( $definition['kind'] === 'widget' ) {
			return self::enabled( 'widget' ) ? self::widget_session( $definition['number'] ) : false;
		}
		if ( $definition['kind'] === 'dashboard' ) {
			if ( ! self::enabled( 'dashboard' ) || ( $definition['network']
				&& ( ! is_multisite() || get_current_blog_id() !== (int) get_main_site_id( get_current_network_id() ) ) ) ) {
				return false;
			}
			$options = $definition['network'] ? get_site_option( 'psource-chat-dashboard', array() ) : get_option( 'psource-chat-dashboard', array() );
			$defaults = isset( $psource_chat->_chat_options_defaults['dashboard'] ) ? $psource_chat->_chat_options_defaults['dashboard'] : array();
			$session = wp_parse_args( $options, $defaults );
			if ( empty( $session['dashboard_widget'] ) || $session['dashboard_widget'] !== 'enabled' ) {
				return false;
			}
			$session['id'] = 'dashboard-' . ( $definition['network'] ? 0 : get_current_blog_id() );
			$session['session_type'] = 'dashboard';
			$session['blog_id'] = $definition['network'] ? 0 : get_current_blog_id();
			return $session;
		}
		if ( in_array( $definition['kind'], array( 'site', 'network_site' ), true ) ) {
			$section = $definition['kind'] === 'site' ? 'site' : 'network-site';
			if ( ! self::enabled( $definition['kind'] ) || $psource_chat->get_option( 'bottom_corner', $section ) !== 'enabled'
				|| empty( $psource_chat->_chat_options[ $section ] ) ) {
				return false;
			}
			$session = $psource_chat->_chat_options[ $section ];
			$session['id'] = $section === 'site' ? 'bottom_corner' : 'network-site';
			$session['session_type'] = $section;
			$session['blog_id'] = $section === 'site' ? get_current_blog_id() : 0;
			return $session;
		}
		if ( $definition['kind'] === 'group' ) {
			if ( ! self::enabled( 'group' ) || ! function_exists( 'groups_get_groupmeta' )
				|| groups_get_groupmeta( $definition['id'], 'psource_chat_bp_group_enable', true ) !== 'yes' ) {
				return false;
			}
			$settings = groups_get_groupmeta( $definition['id'], 'psource_chat_bp_group', true );
			$session = is_array( $settings ) ? $settings : array();
			if ( isset( $session['push_group_instance'] ) && $session['push_group_instance'] !== 'enabled' ) {
				return false;
			}
			$session['id'] = 'bp-group-' . $definition['id'];
			$session['session_type'] = 'bp-group';
			$session['blog_id'] = get_current_blog_id();
			return $session;
		}
		if ( ! self::enabled( 'private' ) ) {
			return false;
		}
		$id = $definition['kind'] === 'private' ? $definition['id'] : ( isset( $context['chat_id'] ) ? $context['chat_id'] : '' );
		if ( ! self::private_id( $id ) ) {
			return false;
		}
		return array( 'id' => $id, 'session_type' => 'private', 'blog_id' => 0 );
	}

	private static function event_row( $session, $context, $event ) {
		global $wpdb, $psource_chat;
		if ( ! isset( $context['id'] ) || ! is_int( $context['id'] ) || $context['id'] < 1 ) {
			return false;
		}
		$row = $wpdb->get_row( $wpdb->prepare(
			'SELECT * FROM ' . PSOURCE_Chat::tablename( 'message' )
			. " WHERE id=%d AND blog_id=%d AND chat_id=%s AND session_type=%s AND archived='no' AND deleted='no' LIMIT 1",
			$context['id'], $session['blog_id'], $session['id'], $event === 'invitation' ? 'invite' : $session['session_type']
		) );
		if ( $wpdb->last_error ) {
			error_log( 'PS Chat: Push event lookup failed.' );
			return false;
		}
		if ( ! $row ) {
			return false;
		}
		if ( $event === 'message' ) {
			$hidden = PSource_Chat_Sanctions::hidden_targets();
			$blocked_users = $psource_chat->chat_session_get_blocked_user_rows( $session );
			$blocked_ips = $psource_chat->chat_session_get_blocked_ip_rows( $session );
			$key = strtotime( $row->timestamp ) . '-' . $row->id;
			if ( is_wp_error( $hidden ) || ! is_array( $blocked_users ) || ! is_array( $blocked_ips )
				|| PSource_Chat_Sanctions::message_hidden( $row, $hidden )
				|| in_array( $key, $blocked_users, true ) || in_array( $key, $blocked_ips, true ) ) {
				return false;
			}
		}
		return $row;
	}

	public static function authorize( $user_id, $context, $phase, $definition ) {
		if ( $phase === 'subscribe' && $definition['kind'] === 'invitation' ) {
			return self::enabled( 'private' ) && get_current_user_id() === $user_id && (bool) get_userdata( $user_id );
		}
		$session = self::session( $definition, $context );
		if ( ! $session ) {
			return false;
		}
		if ( $definition['kind'] === 'dashboard' && ! self::dashboard_visible( $user_id, $session, $definition['network'] ) ) {
			return false;
		}
		$event = $definition['kind'] === 'invitation' ? 'invitation' : 'message';
		if ( $phase !== 'subscribe' ) {
			$row = self::event_row( $session, $context, $event );
			if ( ! $row || ( $event === 'invitation' && $row->auth_hash !== md5( (string) $user_id ) )
				|| ( $event === 'message' && $row->user_type === 'wordpress' && $row->auth_hash === md5( (string) $user_id ) ) ) {
				return false;
			}
			if ( in_array( $definition['kind'], array( 'site', 'network_site', 'page', 'widget', 'dashboard' ), true ) ) {
				$policy = self::role_policy( isset( $session['login_options'] ) ? $session['login_options'] : null );
				if ( ! $policy || ! isset( $context['policy'] ) || ! is_string( $context['policy'] ) || ! hash_equals( $policy, $context['policy'] ) ) {
					return false;
				}
			}
		}
		$result = $phase === 'send'
			? PSource_Chat_Push_Access::background_allowed( $user_id, $session, $event )
			: PSource_Chat_Push_Access::allowed( $user_id, $session, $event );
		if ( is_wp_error( $result ) ) {
			error_log( 'PS Chat: Push recipient authorization failed.' );
			return false;
		}
		return $result === true;
	}

	private static function dashboard_visible( $user_id, $session, $network ) {
		if ( has_filter( 'psource-chat-options-defaults' )
			|| ( $network ? ! user_can( $user_id, 'manage_network' ) : ! user_can( $user_id, 'read' ) ) ) {
			return false;
		}
		$defaults = get_option( 'psource-chat-user-meta', array() );
		$defaults = is_array( $defaults ) ? $defaults : array();
		$defaults += array(
			'chat_wp_admin' => 'enabled',
			'chat_dashboard_widget' => $session['dashboard_widget'],
			'chat_network_dashboard_widget' => $session['dashboard_widget'],
		);
		$meta = get_user_meta( $user_id, 'psource-chat-user', true );
		$meta = wp_parse_args( is_array( $meta ) ? $meta : array(), $defaults );
		$key = $network ? 'chat_network_dashboard_widget' : 'chat_dashboard_widget';
		return $meta['chat_wp_admin'] === 'enabled' && $meta[ $key ] === 'enabled';
	}

	public static function render( $user_id, $context, $definition ) {
		$session = self::session( $definition, $context );
		$event = $definition['kind'] === 'invitation' ? 'invitation' : 'message';
		$row = $session ? self::event_row( $session, $context, $event ) : false;
		if ( ! $row ) {
			return false;
		}
		$title = $event === 'invitation' ? __( 'Private Chat-Einladung', 'psource-chat' ) : __( 'Neue Chatnachricht', 'psource-chat' );
		$body = $event === 'invitation' ? __( 'Du wurdest zu einem Chat eingeladen.', 'psource-chat' )
			: apply_filters( 'psource_chat_display_message', $row->message, (array) $row );
		if ( ! is_string( $body ) ) {
			error_log( 'PS Chat: Push message filter returned invalid content.' );
			return false;
		}
		$body = wp_strip_all_tags( $body );
		if ( $definition['kind'] === 'page' ) {
			return array( 'title' => $title, 'body' => $body, 'url' => $session['session_url'] );
		}
		if ( $definition['kind'] === 'dashboard' ) {
			return array( 'title' => $title, 'body' => $body, 'url' => $definition['network'] ? network_admin_url( 'index.php' ) : admin_url( 'index.php' ) );
		}
		$options = get_option( 'psource-chat-global', array() );
		$page_id = is_array( $options ) && isset( $options['push_destination'] ) ? (int) $options['push_destination'] : 0;
		if ( $definition['kind'] === 'group' ) {
			global $psource_chat;
			$group = function_exists( 'groups_get_group' ) ? groups_get_group( array( 'group_id' => $definition['id'] ) ) : false;
			if ( ! $group || empty( $group->id ) || ! function_exists( 'bp_get_group_permalink' ) ) {
				return false;
			}
			return array( 'title' => $title, 'body' => $body, 'url' => trailingslashit( bp_get_group_permalink( $group ) ) . $psource_chat->get_option( 'bp_menu_slug', 'global' ) );
		}
		if ( $page_id ) {
			$page = get_post( $page_id );
			if ( ! $page || $page->post_type !== 'page' || $page->post_status !== 'publish' || ! empty( $page->post_password )
				|| ! user_can( $user_id, 'read_post', $page_id ) ) {
				return false;
			}
		}
		$url = $page_id ? get_permalink( $page_id ) : home_url( '/' );
		if ( ! is_string( $url ) || $url === '' ) {
			error_log( 'PS Chat: Push destination is unavailable.' );
			return false;
		}
		if ( $definition['kind'] === 'private' || $definition['kind'] === 'invitation' ) {
			$url = add_query_arg( 'psource_chat_open', $session['id'], $url );
		}
		return array( 'title' => $title, 'body' => $body, 'url' => $url );
	}

	private static function role_policy( $roles ) {
		global $wp_roles;
		if ( ! is_array( $roles ) || count( array_filter( $roles, 'is_string' ) ) !== count( $roles ) ) {
			return false;
		}
		if ( in_array( 'current_user', $roles, true ) ) {
			if ( ! isset( $wp_roles->roles ) || ! is_array( $wp_roles->roles ) ) {
				return false;
			}
			$roles = array_merge( array_diff( $roles, array( 'current_user' ) ), array_keys( $wp_roles->roles ) );
		}
		$roles = array_values( array_unique( $roles ) );
		sort( $roles );
		$json = wp_json_encode( $roles );
		if ( ! is_string( $json ) ) {
			error_log( 'PS Chat: Push role policy could not be encoded.' );
			return false;
		}
		return hash( 'sha256', $json );
	}

	public static function message_saved( $message_id, $session, $sender_hash, $sender_type, $policy ) {
		if ( ! function_exists( 'psource_push_management_subscribers' ) || ! function_exists( 'psource_push_management_send' ) ) {
			return;
		}
		if ( ! is_array( $policy ) || ! empty( $policy['access_provider'] ) || ! isset( $session['blog_id'], $session['session_type'], $session['id'] ) ) {
			return;
		}
		$context = array( 'id' => (int) $message_id );
		if ( $session['session_type'] === 'private' && self::private_id( $session['id'] ) ) {
			if ( (int) $session['blog_id'] !== 0 ) return;
			$channel = self::private_channel( $session['id'] );
		} elseif ( $session['session_type'] === 'site' && $session['id'] === 'bottom_corner' ) {
			if ( (int) $session['blog_id'] !== get_current_blog_id() ) return;
			$channel = self::SITE;
		} elseif ( $session['session_type'] === 'network-site' && $session['id'] === 'network-site' ) {
			if ( (int) $session['blog_id'] !== 0 ) return;
			$channel = self::NETWORK_SITE;
		} elseif ( $session['session_type'] === 'bp-group' && preg_match( '/^bp-group-([1-9][0-9]*)$/D', $session['id'], $matches ) ) {
			if ( (int) $session['blog_id'] !== get_current_blog_id() ) return;
			$channel = self::GROUP_PREFIX . $matches[1];
		} elseif ( $session['session_type'] === 'page' && (int) $session['blog_id'] === get_current_blog_id()
			&& is_string( $session['id'] ) && strlen( $session['id'] ) <= 40
			&& ! empty( $policy['session_url'] ) && is_string( $policy['session_url'] ) ) {
			$post_id = url_to_postid( $policy['session_url'] );
			if ( ! $post_id ) return;
			$channel = self::page_channel( $post_id, $session['id'] );
		} elseif ( $session['session_type'] === 'widget' && (int) $session['blog_id'] === get_current_blog_id()
			&& preg_match( '/^psourcechatwidget-([1-9][0-9]*)$/D', $session['id'], $matches ) ) {
			$channel = self::WIDGET_PREFIX . $matches[1];
		} elseif ( $session['session_type'] === 'dashboard' && $session['id'] === 'dashboard-' . get_current_blog_id()
			&& (int) $session['blog_id'] === get_current_blog_id() ) {
			$channel = self::DASHBOARD;
		} elseif ( $session['session_type'] === 'dashboard' && $session['id'] === 'dashboard-0' && (int) $session['blog_id'] === 0 && is_multisite() ) {
			$channel = self::NETWORK_DASHBOARD;
		} else {
			return;
		}
		if ( in_array( $session['session_type'], array( 'site', 'network-site', 'page', 'widget', 'dashboard' ), true ) ) {
			$context['policy'] = self::role_policy( isset( $policy['login_options'] ) ? $policy['login_options'] : null );
			if ( ! $context['policy'] ) return;
		}
		self::route( $channel, $context, $sender_hash, $sender_type, 0, in_array( $session['session_type'], array( 'private', 'network-site' ), true ) || $channel === self::NETWORK_DASHBOARD );
	}

	public static function invitation_saved( $invitation_id, $chat_id, $user_id ) {
		if ( ! self::private_id( $chat_id ) || ! function_exists( 'psource_push_management_send' ) ) {
			return;
		}
		self::route( self::INVITATIONS, array( 'id' => (int) $invitation_id, 'chat_id' => $chat_id ), '', '', (int) $user_id, true );
	}

	private static function route( $channel, $context, $sender_hash, $sender_type, $target, $shared ) {
		$active = is_multisite() ? get_site_option( 'active_sitewide_plugins', array() ) : array();
		$network = $shared && is_array( $active ) && defined( 'PS_UPDATE_MANAGER_BASENAME' )
			&& isset( $active[ plugin_basename( dirname( __DIR__ ) . '/psource-chat.php' ) ], $active[ PS_UPDATE_MANAGER_BASENAME ] )
			&& function_exists( 'psource_push_management_subscription_sites' );
		if ( ! $network ) {
			self::deliver_event( $channel, $context, $sender_hash, $sender_type, $target );
			return;
		}
		$sites = psource_push_management_subscription_sites( $channel );
		if ( is_wp_error( $sites ) ) {
			if ( $sites->get_error_code() !== 'push_disabled' ) {
				error_log( 'PS Chat: Push subscription websites could not be loaded: ' . $sites->get_error_code() );
			}
			return;
		}
		$current = get_current_blog_id();
		$network_id = get_current_network_id();
		$args = array( $channel, $context, $sender_hash, $sender_type, $target );
		foreach ( $sites as $site_id ) {
			$site = get_site( $site_id );
			if ( ! $site || (int) $site->site_id !== (int) $network_id || $site->deleted || $site->archived || $site->spam ) {
				continue;
			}
			if ( $site_id === $current ) {
				self::deliver_event( $channel, $context, $sender_hash, $sender_type, $target );
				continue;
			}
			switch_to_blog( $site_id );
			try {
				if ( ! wp_schedule_single_event( time(), 'psource_chat_push_deliver', $args ) ) {
					error_log( 'PS Chat: network Push event could not be scheduled.' );
				} elseif ( function_exists( 'spawn_cron' ) && ! spawn_cron( time() ) ) {
					error_log( 'PS Chat: network Push waits for the next cron run.' );
				}
			} finally {
				restore_current_blog();
			}
		}
	}

	public static function deliver_event( $channel, $context, $sender_hash, $sender_type, $target ) {
		if ( ! function_exists( 'psource_push_management_subscribers' ) || ! function_exists( 'psource_push_management_send' ) ) {
			return;
		}
		if ( $target > 0 ) {
			$result = psource_push_management_send( $channel, $target, $context );
			if ( is_wp_error( $result ) && ! in_array( $result->get_error_code(), array( 'push_forbidden', 'push_disabled' ), true ) ) {
				error_log( 'PS Chat: Push invitation could not be queued: ' . $result->get_error_code() );
			}
			return;
		}
		$recipients = psource_push_management_subscribers( $channel );
		if ( is_wp_error( $recipients ) ) {
			if ( $recipients->get_error_code() !== 'push_disabled' ) {
				error_log( 'PS Chat: Push subscribers could not be loaded: ' . $recipients->get_error_code() );
			}
			return;
		}
		foreach ( $recipients as $user_id ) {
			if ( $sender_type === 'wordpress' && md5( (string) $user_id ) === $sender_hash ) {
				continue;
			}
			$result = psource_push_management_send( $channel, $user_id, $context );
			if ( is_wp_error( $result ) && ! in_array( $result->get_error_code(), array( 'push_forbidden', 'push_disabled' ), true ) ) {
				error_log( 'PS Chat: Push message could not be queued: ' . $result->get_error_code() );
			}
		}
	}

}
