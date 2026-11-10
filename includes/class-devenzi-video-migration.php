<?php
/**
 * First-run setup and import from "NR Video Slider" and "Video Slider Rich".
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Creates the default gallery and imports older setups.
 */
final class Devenzi_Video_Migration {

	const OPT_DB_VERSION = 'devenzi_video_db_version';
	const OPT_LEGACY     = 'devenzi_video_legacy_shortcodes'; // [ shortcode tag => gallery slug ].
	const OPT_RENAMED    = 'devenzi_video_renamed';           // Moved from the old "vsfy" names (2.1 and before).
	const OPT_OLD_TAG    = 'devenzi_video_old_shortcode';     // Keep [vsfy_videos] working on sites that used it.
	const OPT_SCREENROOM = 'devenzi_video_screenroom';        // Blocks moved from "video-slider-for-youtube/videos" (2.3).

	/**
	 * Block names of earlier versions, without "wp:" – up to 2.1 and up to 2.2 (then the plugin was "Video Slider for YouTube").
	 */
	const OLD_BLOCKS = array( 'vsfy/videos', 'video-slider-for-youtube/videos' );

	/**
	 * Settings up to 2.1 carried the prefix "vsfy"; [ name without prefix => autoload ].
	 */
	const RENAMED_OPTIONS = array(
		'galleries'         => true,
		'appearance'        => true,
		'privacy'           => true,
		'legacy_shortcodes' => true,
		'db_version'        => true,
		'last_refresh'      => true,
		'retry'             => true,
		'pro_api_key'       => true,
		'pro_stats_db'      => true,
		'feeds'             => false,
		'handles'           => false,
		'video_meta'        => false,
		'adhoc'             => false,
		'pro_api_cache'     => false,
		'pro_stats'         => false,
	);

	/**
	 * Runs once per plugin version.
	 */
	public static function maybe_run() {
		// Before anything reads a setting: an older installation still has them under "vsfy_".
		if ( ! get_option( self::OPT_RENAMED ) ) {
			self::rename_from_vsfy();
		}
		if ( ! get_option( self::OPT_SCREENROOM ) ) {
			self::move_block( 'video-slider-for-youtube/videos' );
			update_option( self::OPT_SCREENROOM, 1, true );
		}
		if ( get_option( self::OPT_DB_VERSION ) === DEVENZI_VIDEO_VERSION ) {
			return;
		}
		self::run();
		update_option( self::OPT_DB_VERSION, DEVENZI_VIDEO_VERSION, true );
	}

	/**
	 * Moves everything from the old prefix "vsfy" (four characters, too short for WordPress.org) to "devenzi_video":
	 * the settings, the schedules, the statistics table (Pro) and the blocks in posts and widgets. The shortcode
	 * [vsfy_videos] keeps working where it was used. Runs once; nothing is lost if it meets a half-moved site.
	 */
	public static function rename_from_vsfy() {
		global $wpdb;
		$moved = false;
		foreach ( self::RENAMED_OPTIONS as $name => $autoload ) {
			$old = get_option( 'vsfy_' . $name, null );
			if ( null === $old ) {
				continue;
			}
			if ( null === get_option( 'devenzi_video_' . $name, null ) ) {
				add_option( 'devenzi_video_' . $name, $old, '', $autoload );
			}
			delete_option( 'vsfy_' . $name );
			$moved = true;
		}
		foreach ( array( 'vsfy_refresh', 'vsfy_refresh_soon', 'vsfy_refresh_retry' ) as $hook ) {
			wp_clear_scheduled_hook( $hook ); // The new schedule is set up right after (Devenzi_Video_Plugin::ensure_cron()).
		}
		delete_transient( 'vsfy_fallback_lock' );
		delete_option( 'vsfy_bg_token' ); // The secret of the old background request, no longer needed.
		delete_transient( 'vsfy_usage' );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- One-time move of the plugin's own table and blocks.
		$old_table = $wpdb->prefix . 'vsfy_stats';
		$new_table = $wpdb->prefix . 'devenzi_video_stats';
		if ( $old_table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $old_table ) ) )
			&& $new_table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $new_table ) ) ) ) {
			$wpdb->query( $wpdb->prepare( 'RENAME TABLE %i TO %i', $old_table, $new_table ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange
			$moved = true;
		}
		// phpcs:enable
		$moved = self::move_block( 'vsfy/videos' ) || $moved;

		if ( $moved ) {
			update_option( self::OPT_OLD_TAG, 1, true );
		}
		update_option( self::OPT_RENAMED, 1, true );
	}

	/**
	 * Gives the gallery blocks of an earlier block name the current one, in posts and in block widgets.
	 *
	 * @param string $from The old block name without "wp:", one of OLD_BLOCKS.
	 * @return bool Whether something was changed.
	 */
	public static function move_block( $from ) {
		global $wpdb;
		$old = 'wp:' . $from;
		$new = 'wp:screenroom/videos';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- One-time move of the plugin's own blocks.
		$changed = (int) $wpdb->query(
			$wpdb->prepare(
				"UPDATE {$wpdb->posts} SET post_content = REPLACE( post_content, %s, %s ) WHERE post_content LIKE %s",
				$old,
				$new,
				'%' . $wpdb->esc_like( $old ) . '%'
			)
		);
		// phpcs:enable
		if ( $changed && function_exists( 'wp_cache_supports' ) && wp_cache_supports( 'flush_group' ) ) {
			wp_cache_flush_group( 'posts' );
		}
		$widgets = get_option( 'widget_block' );
		if ( is_array( $widgets ) && false !== strpos( wp_json_encode( $widgets, JSON_UNESCAPED_SLASHES ), $old ) ) {
			array_walk_recursive(
				$widgets,
				function ( &$v ) use ( $old, $new ) {
					$v = is_string( $v ) ? str_replace( $old, $new, $v ) : $v;
				}
			);
			update_option( 'widget_block', $widgets );
			$changed = 1;
		}
		return $changed > 0;
	}

	/**
	 * Whether [vsfy_videos] (the shortcode up to 2.1) is still served.
	 *
	 * @return bool
	 */
	public static function old_shortcode() {
		return (bool) get_option( self::OPT_OLD_TAG );
	}

	/**
	 * Creates the default gallery, importing older setups where present.
	 */
	public static function run() {
		if ( Devenzi_Video_Settings::galleries() ) {
			return;
		}

		$g         = Devenzi_Video_Settings::gallery_defaults();
		$g['name'] = __( 'Default', 'screenroom' );
		$legacy    = array();

		$nr_settings = get_option( 'nrvs_settings' );
		$nr_videos   = get_option( 'nrvs_videos' );

		if ( is_array( $nr_settings ) && ! empty( $nr_settings['channel_id'] ) ) {
			// NR Video Slider with a channel.
			$g['source']         = 'channel';
			$g['channel_input']  = isset( $nr_settings['channel_input'] ) ? $nr_settings['channel_input'] : $nr_settings['channel_id'];
			$g['channel_id']     = $nr_settings['channel_id'];
			$g['content']        = isset( $nr_settings['source'] ) && in_array( $nr_settings['source'], Devenzi_Video_Settings::CONTENTS, true ) ? $nr_settings['source'] : 'videos';
			$g['count']          = isset( $nr_settings['count'] ) ? max( 1, (int) $nr_settings['count'] ) : 6;
			$g['show_subscribe'] = ! empty( $nr_settings['show_subscribe'] ) ? 1 : 0;
			$g['layout']         = 'playlist';
		} else {
			$ids = array();
			if ( is_array( $nr_videos ) && ! empty( $nr_videos ) ) {
				$first = reset( $nr_videos );
				$ids   = (array) $first;
			} else {
				$ids = self::rich_web_ids();
			}
			if ( $ids ) {
				$g['source'] = 'manual';
				$g['videos'] = Devenzi_Video_Settings::parse_video_list( $ids );
				$g['layout'] = 'playlist';
			}
		}

		if ( is_array( $nr_settings ) || is_array( $nr_videos ) ) {
			$legacy['nr_videos']      = 'default';
			$legacy['Rich_Web_Video'] = 'default';

			// Keep the look NR Video Slider had, so nothing changes visually.
			if ( false === get_option( Devenzi_Video_Settings::OPT_APPEARANCE ) ) {
				update_option(
					Devenzi_Video_Settings::OPT_APPEARANCE,
					array(
						'preset'     => 'custom',
						'accent'     => '#282828',
						'text_color' => '#161922',
						'play_style' => 'white',
						'radius'     => 3,
						'card_size'  => 'm',
						'hover'      => 'zoom',
						'shadow'     => 1,
					)
				);
			}
		} elseif ( 'manual' === $g['source'] && $g['videos'] ) {
			$legacy['Rich_Web_Video'] = 'default';
		}

		$handles = get_option( 'nrvs_handles' );
		if ( is_array( $handles ) ) {
			update_option( Devenzi_Video_Feed::OPT_HANDLES, array_filter( $handles ), false );
		}

		Devenzi_Video_Settings::save_gallery( 'default', $g );
		update_option( self::OPT_LEGACY, $legacy, true );
	}

	/**
	 * Video IDs from the "Video Slider Rich" tables (first slider).
	 *
	 * @return array
	 */
	private static function rich_web_ids() {
		global $wpdb;

		$table = $wpdb->prefix . 'rich_web_video_slider_videos';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time import.
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) !== $table ) {
			return array();
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- One-time import.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i ORDER BY Slider_ID, id', $table ) );
		$ids  = array();
		$sid  = null;

		foreach ( (array) $rows as $row ) {
			$slider = isset( $row->Slider_ID ) ? (int) $row->Slider_ID : 0; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			if ( null === $sid ) {
				$sid = $slider;
			}
			if ( $slider !== $sid ) {
				break;
			}
			foreach ( array( 'Rich_Web_VSldier_Add_Src', 'Rich_Web_VSldier_Add_Img' ) as $field ) {
				$id = isset( $row->$field ) ? Devenzi_Video_Feed::video_id( $row->$field ) : '';
				if ( $id ) {
					$ids[] = $id;
					break;
				}
			}
		}

		return array_values( array_unique( $ids ) );
	}

	/**
	 * Shortcodes of older plugins that should keep working.
	 *
	 * @return array [ tag => gallery slug ]
	 */
	public static function legacy_shortcodes() {
		return (array) get_option( self::OPT_LEGACY, array() );
	}
}
