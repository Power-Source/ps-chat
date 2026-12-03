<?php
/**
 * PSource Chat Avatar Handler
 * 
 * Modern, robust avatar handling with CP Community support, fallbacks, and local placeholders.
 * 
 * Features:
 * - CP Community avatar support (primary)
 * - WordPress/Gravatar fallback
 * - Local placeholder for missing avatars
 * - URL-only or HTML output options
 * - Caching for performance
 * 
 * @package PSource_Chat
 * @subpackage Avatar
 * @since 1.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class PSource_Chat_Avatar {

	/**
	 * Cache for avatar URLs to prevent repeated processing
	 * @var array
	 */
	private static $avatar_cache = array();

	/** @var array User IDs indexed by their chat authentication hash. */
	private static $user_ids_by_hash = array();

	/**
	 * Default placeholder avatar (data URI for a simple user icon)
	 * @var string
	 */
	private static $default_placeholder = 'data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iNjQiIGhlaWdodD0iNjQiIHZpZXdCb3g9IjAgMCA2NCA2NCIgZmlsbD0ibm9uZSIgeG1sbnM9Imh0dHA6Ly93d3cudzMub3JnLzIwMDAvc3ZnIj4KPGNpcmNsZSBjeD0iMzIiIGN5PSIzMiIgcj0iMzIiIGZpbGw9IiNlMGUwZTAiLz4KPGNpcmNsZSBjeD0iMzIiIGN5PSIyNCIgcj0iMTAiIGZpbGw9IiM5OTk5OTkiLz4KPHBhdGggZD0iTTMyIDQwQzI0IDQwIDE4IDQ2IDE4IDU0VjYwSDQ2VjU0QzQ2IDQ2IDQwIDQwIDMyIDQwWiIgZmlsbD0iIzk5OTk5OSIvPgo8L3N2Zz4K';

	/**
	 * Get avatar for a user with intelligent fallback system
	 * 
	 * Priority order:
	 * 1. PS Community avatar
	 * 2. WordPress profile avatar
	 * 3. Local placeholder
	 * 
	 * @param int $user_id User ID
	 * @param int $size Avatar size (default: 96)
	 * @param bool $html_output Return HTML img tag (true) or URL only (false)
	 * @param array $args Additional arguments
	 * @return string Avatar HTML or URL
	 */
	public static function get_avatar( $user_id, $size = 96, $html_output = false, $args = array() ) {
		// Validate input
		$user_id = intval( $user_id );
		$size = intval( $size );
		if ( $user_id <= 0 || $size <= 0 ) {
			return self::get_placeholder_avatar( $size, $html_output );
		}

		// Check cache first
		$cache_key = "user_{$user_id}_blog_" . get_current_blog_id() . "_size_{$size}_html_" . ( $html_output ? '1' : '0' ) . '_' . md5( serialize( $args ) );
		if ( isset( self::$avatar_cache[ $cache_key ] ) ) {
			return self::$avatar_cache[ $cache_key ];
		}

		$avatar_url = '';
		$avatar_html = '';

		$avatar_url = self::get_cp_community_avatar( $user_id, $size );
		if ( ! $avatar_url ) {
			$avatar_url = self::get_wordpress_avatar( $user_id, $size );
		}

		// Final fallback to placeholder
		if ( empty( $avatar_url ) ) {
			$avatar_url = self::$default_placeholder;
		}

		// Ensure we never return a broken local avatar URL.
		if ( ! self::is_avatar_url_usable( $avatar_url ) ) {
			$avatar_url = self::$default_placeholder;
		}

		// Build HTML if requested
		if ( $html_output ) {
			$user = get_user_by( 'id', $user_id );
			$alt_text = $user ? esc_attr( $user->display_name ) : __( 'User Avatar', 'psource-chat' );
			
			$classes = array( 'avatar', 'avatar-' . $size, 'photo' );
			if ( isset( $args['class'] ) ) {
				$classes[] = $args['class'];
			}
			
			$avatar_html = sprintf(
				'<img src="%s" alt="%s" class="%s" width="%d" height="%d" style="width: %dpx !important; height: %dpx !important;" />',
				self::escape_avatar_url( $avatar_url ),
				$alt_text,
				esc_attr( implode( ' ', $classes ) ),
				$size,
				$size,
				$size,
				$size
			);
			$result = $avatar_html;
		} else {
			$result = $avatar_url;
		}

		// Cache the result
		self::$avatar_cache[ $cache_key ] = $result;

		return $result;
	}

	/**
	 * Get CP Community avatar URL if available
	 * 
	 * @param int $user_id User ID
	 * @param int $size Avatar size
	 * @return string|false Avatar URL or false if not available
	 */
	private static function get_cp_community_avatar( $user_id, $size ) {
		// Check if CP Community avatar functions are available
		if ( ! function_exists( 'user_avatar_fetch_avatar' ) ) {
			return false;
		}

		try {
			foreach ( array( 'full', 'thumb' ) as $avatar_type ) {
				$avatar_url = user_avatar_fetch_avatar( array(
					'item_id' => $user_id,
					'width'   => $size,
					'height'  => $size,
					'type'    => $avatar_type,
					'html'    => false,
				) );
				if ( $avatar_url && self::is_avatar_url_usable( $avatar_url ) ) {
					return $avatar_url;
				}
			}
			return false;
		} catch ( Exception $e ) {
			// Log error but don't break functionality
			error_log( 'PSource Chat Avatar: CP Community avatar error - ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * Validate that an avatar URL is safe to use and unlikely to break.
	 *
	 * For local wp-content URLs we verify the file exists to avoid recurring 500/404 image requests.
	 *
	 * @param string $avatar_url Avatar URL.
	 * @return bool
	 */
	private static function is_avatar_url_usable( $avatar_url ) {
		if ( ! is_string( $avatar_url ) || $avatar_url === '' ) {
			return false;
		}

		if ( strpos( $avatar_url, 'data:image/' ) === 0 ) {
			return self::is_safe_data_avatar_url( $avatar_url );
		}

		$avatar_path = wp_parse_url( $avatar_url, PHP_URL_PATH );
		if ( empty( $avatar_path ) ) {
			return false;
		}

		$content_url  = content_url();
		$avatar_host  = wp_parse_url( $avatar_url, PHP_URL_HOST );
		$content_host = wp_parse_url( $content_url, PHP_URL_HOST );
		$content_path = rtrim( wp_parse_url( $content_url, PHP_URL_PATH ), '/' ) . '/';
		if ( ( $avatar_host && strcasecmp( $avatar_host, (string) $content_host ) !== 0 ) || strpos( $avatar_path, $content_path ) !== 0 ) {
			return true;
		}

		$candidate_file = wp_normalize_path( trailingslashit( WP_CONTENT_DIR ) . rawurldecode( substr( $avatar_path, strlen( $content_path ) ) ) );

		return file_exists( $candidate_file ) && is_readable( $candidate_file );
	}

	/**
	 * Normalize arbitrary avatar URLs and return a safe avatar URL.
	 *
	 * @param string $avatar_url Avatar URL candidate.
	 * @param int    $size Optional size for placeholder rendering.
	 * @return string
	 */
	public static function get_safe_avatar_url( $avatar_url, $size = 96 ) {
		if ( ! empty( $avatar_url ) && self::is_avatar_url_usable( $avatar_url ) ) {
			return $avatar_url;
		}

		return self::get_placeholder_avatar( $size, false );
	}

	/**
	 * Escape a URL returned by the avatar resolver, preserving permitted image data URIs.
	 *
	 * @param string $avatar_url Resolved avatar URL.
	 * @return string
	 */
	public static function escape_avatar_url( $avatar_url ) {
		if ( ! is_string( $avatar_url ) || $avatar_url === '' ) {
			return '';
		}

		if ( self::is_safe_data_avatar_url( $avatar_url ) ) {
			return esc_attr( $avatar_url );
		}

		if ( strpos( $avatar_url, 'data:image/' ) === 0 ) {
			return '';
		}

		return esc_url( $avatar_url );
	}

	/**
	 * Allow only the built-in SVG placeholder or base64-encoded raster image data.
	 *
	 * @param string $avatar_url Avatar URL.
	 * @return bool
	 */
	private static function is_safe_data_avatar_url( $avatar_url ) {
		if ( $avatar_url === self::$default_placeholder ) {
			return true;
		}

		return (bool) preg_match( '/^data:image\/(?:png|gif|jpe?g|webp);base64,[A-Za-z0-9+\/]+={0,2}$/i', $avatar_url );
	}

	/**
	 * Get WordPress/Gravatar avatar URL
	 * 
	 * @param int $user_id User ID
	 * @param int $size Avatar size
	 * @return string|false Avatar URL or false if not available
	 */
	private static function get_wordpress_avatar( $user_id, $size ) {
		$user = get_user_by( 'id', $user_id );
		if ( ! $user ) {
			return false;
		}

		// Use user ID like wpadminbar integration does.
		$avatar_html = get_avatar( $user_id, $size, get_option( 'avatar_default' ), $user->display_name );

		// Fallback for environments where ID-based resolution is filtered differently.
		if ( empty( $avatar_html ) ) {
			$avatar_html = get_avatar( $user->user_email, $size, get_option( 'avatar_default' ), $user->display_name );
		}

		if ( empty( $avatar_html ) ) {
			return false;
		}

		// Extract URL from HTML
		$avatar_url = self::extract_avatar_url( $avatar_html );
		
		if ( $avatar_url && self::is_avatar_url_usable( $avatar_url ) ) {
			return $avatar_url;
		}

		return false;
	}

	/**
	 * Extract avatar URL from HTML img tag
	 * 
	 * @param string $avatar_html HTML containing img tag
	 * @return string|false Avatar URL or false if not found
	 */
	private static function extract_avatar_url( $avatar_html ) {
		$avatar_parts = array();
		
		// Try double quotes first
		if ( stristr( $avatar_html, ' src="' ) !== false ) {
			preg_match( '/src="([^"]*)"/i', $avatar_html, $avatar_parts );
		} 
		// Try single quotes
		elseif ( stristr( $avatar_html, " src='" ) !== false ) {
			preg_match( "/src='([^']*)'/i", $avatar_html, $avatar_parts );
		}

		return isset( $avatar_parts[1] ) && ! empty( $avatar_parts[1] ) ? html_entity_decode( $avatar_parts[1], ENT_QUOTES, 'UTF-8' ) : false;
	}

	/**
	 * Preserve the legacy guest fallback for default Gravatar images.
	 *
	 * @param string $url Avatar URL.
	 * @return bool
	 */
	private static function is_default_gravatar( $url ) {
		foreach ( array( 'mystery-man', 'mm.png', 'default=', 'd=mm', 'd=blank', 'd=identicon', 'd=wavatar', 'd=monsterid', 'd=retro' ) as $indicator ) {
			if ( strpos( $url, $indicator ) !== false ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Prime member IDs for a set of stored chat records in one database query.
	 *
	 * @param array $records Chat rows or participant records.
	 * @return void
	 */
	public static function prime_user_ids( $records ) {
		global $wpdb;
		$hashes = array();
		foreach ( $records as $record ) {
			if ( isset( $record->user_type, $record->auth_hash ) && $record->user_type === 'wordpress'
				&& is_string( $record->auth_hash ) && preg_match( '/^[a-f0-9]{32}$/D', $record->auth_hash )
				&& ! array_key_exists( $record->auth_hash, self::$user_ids_by_hash ) ) {
				$hashes[ $record->auth_hash ] = $record->auth_hash;
			}
		}
		if ( ! $hashes ) {
			return;
		}
		$placeholders = implode( ',', array_fill( 0, count( $hashes ), '%s' ) );
		$users = $wpdb->get_results( $wpdb->prepare( "SELECT ID FROM {$wpdb->users} WHERE MD5(ID) IN ($placeholders)", array_values( $hashes ) ) );
		if ( ! empty( $wpdb->last_error ) ) {
			error_log( 'PS Chat: avatar user lookup failed: ' . $wpdb->last_error );
			return;
		}
		foreach ( $hashes as $hash ) {
			self::$user_ids_by_hash[ $hash ] = 0;
		}
		foreach ( $users as $user ) {
			self::$user_ids_by_hash[ md5( (string) $user->ID ) ] = (int) $user->ID;
		}
	}

	/**
	 * Resolve a stored record's current member avatar, preserving guest avatars.
	 *
	 * @param object $record Stored chat record.
	 * @param int $size Avatar size.
	 * @return string Avatar URL.
	 */
	public static function get_record_avatar( $record, $size = 96 ) {
		if ( isset( $record->user_type, $record->auth_hash ) && $record->user_type === 'wordpress' ) {
			self::prime_user_ids( array( $record ) );
			if ( ! empty( self::$user_ids_by_hash[ $record->auth_hash ] ) ) {
				return self::get_avatar( self::$user_ids_by_hash[ $record->auth_hash ], $size );
			}
		}
		return self::get_safe_avatar_url( isset( $record->avatar ) ? $record->avatar : '', $size );
	}

	/**
	 * Get placeholder avatar
	 * 
	 * @param int $size Avatar size
	 * @param bool $html_output Return HTML img tag (true) or URL only (false)
	 * @return string Placeholder avatar HTML or URL
	 */
	public static function get_placeholder_avatar( $size = 96, $html_output = false ) {
		$size = intval( $size );
		
		if ( $html_output ) {
			return sprintf(
				'<img src="%s" alt="%s" class="avatar avatar-%d photo avatar-placeholder" width="%d" height="%d" style="width: %dpx !important; height: %dpx !important;" />',
				self::escape_avatar_url( self::$default_placeholder ),
				esc_attr__( 'Default Avatar', 'psource-chat' ),
				$size,
				$size,
				$size,
				$size,
				$size
			);
		}

		return self::$default_placeholder;
	}

	/**
	 * Clear avatar cache (useful after avatar updates)
	 * 
	 * @param int|null $user_id Specific user ID to clear, or null for all
	 */
	public static function clear_cache( $user_id = null ) {
		if ( $user_id !== null ) {
			$user_id = intval( $user_id );
			foreach ( self::$avatar_cache as $key => $value ) {
				if ( strpos( $key, "user_{$user_id}_" ) === 0 ) {
					unset( self::$avatar_cache[ $key ] );
				}
			}
		} else {
			self::$avatar_cache = array();
		}
	}

	/**
	 * Set custom placeholder avatar
	 * 
	 * @param string $placeholder_url URL or data URI for placeholder
	 */
	public static function set_placeholder( $placeholder_url ) {
		if ( ! empty( $placeholder_url ) ) {
			self::$default_placeholder = $placeholder_url;
		}
	}

	/**
	 * Get avatar for chat authentication array (legacy compatibility)
	 * 
	 * @param int $user_id User ID
	 * @param string $user_email User email (fallback)
	 * @param string $user_name User name (for alt text)
	 * @return string Avatar URL
	 */
	public static function get_chat_avatar( $user_id, $user_email = '', $user_name = '' ) {
		// Try modern method first
		$avatar_url = self::get_avatar( $user_id, 96, false );
		
		// Guests have no user ID, so resolve their email using the legacy method.
		if ( intval( $user_id ) <= 0 && $avatar_url === self::$default_placeholder && ! empty( $user_email ) ) {
			$legacy_avatar = get_avatar( $user_email, 96, '', $user_name );
			if ( $legacy_avatar ) {
				$extracted_url = self::extract_avatar_url( $legacy_avatar );
				if ( $extracted_url && ! self::is_default_gravatar( $extracted_url ) && self::is_avatar_url_usable( $extracted_url ) ) {
					$avatar_url = $extracted_url;
				}
			}
		}

		return $avatar_url;
	}
}
