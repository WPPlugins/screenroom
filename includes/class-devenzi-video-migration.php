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
	// "show": this site was updated to the design panel sorted by part and has not read the note about it yet.
	const OPT_PANEL_NOTE = 'devenzi_video_panel_note';
	const OPT_LEGACY     = 'devenzi_video_legacy_shortcodes'; // [ shortcode tag => gallery slug ].
	const OPT_RENAMED    = 'devenzi_video_renamed';           // Set once the "vsfy" prefix has been migrated.
	const OPT_OLD_TAG    = 'devenzi_video_old_shortcode';     // Keeps [vsfy_videos] registered where it was used.
	const OPT_SCREENROOM = 'devenzi_video_screenroom';        // Set once blocks are renamed to screenroom/videos.
	const OPT_LIST_DESC  = 'devenzi_video_list_desc';         // Set once compact lists got their description switch.
	const OPT_SINGLES    = 'devenzi_video_singles';           // Set once old video lists of channel/playlist galleries are parked.
	const OPT_ON_TOP     = 'devenzi_video_singles_on_top';    // Set once "Number of videos" was adjusted to single videos on top.

	// 2.10.1 reached WordPress.org on 3 December 2026 (UTC): a gallery saved before was set up with the old count.
	const ON_TOP_SINCE = 1796256000;

	// Former block names, without the "wp:" prefix.
	const OLD_BLOCKS = array( 'vsfy/videos', 'video-slider-for-youtube/videos' );

	// Options formerly prefixed "vsfy_": [ name without prefix => autoload ].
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
		// Must run before any setting is read.
		if ( ! get_option( self::OPT_RENAMED ) ) {
			self::rename_from_vsfy();
		}
		if ( ! get_option( self::OPT_SCREENROOM ) ) {
			self::move_block( 'video-slider-for-youtube/videos' );
			update_option( self::OPT_SCREENROOM, 1, true );
		}
		if ( ! get_option( self::OPT_LIST_DESC ) ) {
			self::list_desc();
			update_option( self::OPT_LIST_DESC, 1, true );
		}
		if ( ! get_option( self::OPT_SINGLES ) ) {
			self::park_old_lists();
			update_option( self::OPT_SINGLES, 1, true );
		}
		if ( ! get_option( self::OPT_ON_TOP ) ) {
			// Reads the version this site ran before, so it must come before the version stamp below.
			self::singles_on_top( (string) get_option( self::OPT_DB_VERSION ) );
			update_option( self::OPT_ON_TOP, 1, true );
		}
		if ( false === get_option( self::OPT_PANEL_NOTE ) ) {
			// An earlier version ran here and there are galleries: say once, in the studio, that the panel is sorted anew.
			$seen = get_option( self::OPT_DB_VERSION ) && Devenzi_Video_Settings::galleries();
			update_option( self::OPT_PANEL_NOTE, $seen ? 'show' : 'no', false );
		}
		if ( get_option( self::OPT_DB_VERSION ) === DEVENZI_VIDEO_VERSION ) {
			return;
		}
		self::run();
		update_option( self::OPT_DB_VERSION, DEVENZI_VIDEO_VERSION, true );
	}

	/**
	 * Migrates options, schedules, the stats table and blocks from the "vsfy" prefix to "devenzi_video".
	 *
	 * Idempotent: a partially migrated site loses nothing.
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
			wp_clear_scheduled_hook( $hook ); // ensure_cron() schedules the new hooks.
		}
		delete_transient( 'vsfy_fallback_lock' );
		delete_option( 'vsfy_bg_token' );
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
	 * Renames a former block name in post content and block widgets.
	 *
	 * @param string $from Former block name without "wp:", one of OLD_BLOCKS.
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
	 * Whether the legacy [vsfy_videos] shortcode is still registered.
	 *
	 * @return bool
	 */
	public static function old_shortcode() {
		return (bool) get_option( self::OPT_OLD_TAG );
	}

	/**
	 * Until 2.8.0 the compact list showed the description whatever the switch said. Now the switch counts, so
	 * galleries saved as a list get it switched on once: they look as before, and the switch can turn it off.
	 */
	public static function list_desc() {
		$changed = false;
		foreach ( array( Devenzi_Video_Settings::OPT_GALLERIES, Devenzi_Video_Settings::OPT_TRASH ) as $opt ) {
			$all = get_option( $opt, array() );
			if ( ! is_array( $all ) ) {
				continue;
			}
			$changed = false;
			foreach ( $all as $slug => $g ) {
				if ( is_array( $g ) && 'list' === ( $g['layout'] ?? '' ) && empty( $g['show_desc'] ) ) {
					$all[ $slug ]['show_desc'] = 1;
					$changed                   = true;
				}
			}
			if ( $changed ) {
				update_option( $opt, $all );
			}
		}
	}

	/**
	 * A channel or playlist gallery now shows the videos of its list "videos" in front of its source. Before,
	 * that list only counted for "Own selection", and a gallery switched to a channel kept its old list unseen.
	 * Such a list must not appear on the website with the update: it moves to "videos_before" (kept, shown nowhere).
	 */
	public static function park_old_lists() {
		foreach ( array( Devenzi_Video_Settings::OPT_GALLERIES, Devenzi_Video_Settings::OPT_TRASH ) as $opt ) {
			$all = get_option( $opt, array() );
			if ( ! is_array( $all ) ) {
				continue;
			}
			$changed = false;
			foreach ( $all as $slug => $g ) {
				if ( is_array( $g ) && 'manual' !== ( $g['source'] ?? 'manual' ) && ! empty( $g['videos'] ) ) {
					$all[ $slug ]['videos_before'] = array_values( (array) $g['videos'] );
					$all[ $slug ]['videos']        = array();
					$changed                       = true;
				}
			}
			if ( $changed ) {
				update_option( $opt, $all );
			}
		}
	}

	/**
	 * Until 2.10.0 "Number of videos" counted a gallery's single videos and its source together; since 2.10.1 it
	 * counts the source only and the single videos come on top. A gallery set up the old way showed more videos
	 * after the update, a hand-picked list on top of a channel even its whole number again from the channel.
	 * Such galleries get a number that shows what they showed before: the single videos plus the rest from the
	 * source, or "Own selection" when the single videos filled every place. The channel or playlist stays saved,
	 * so switching back is one click.
	 *
	 * On a site that already ran 2.10.1 or later, only galleries saved before 2.10.1 existed are changed: one saved
	 * since may have been set up with the new count.
	 *
	 * @param string $before Version that ran before this update ('' on a new site).
	 * @return string[] Slugs of the changed galleries.
	 */
	public static function singles_on_top( $before ) {
		if ( '' === $before ) {
			return array();
		}
		$all_old = version_compare( $before, '2.10.1', '<' );
		$changed = array();
		$hidden  = array_flip( Devenzi_Video_Library::hidden() );
		// Only single videos that show took a place before: one gone from YouTube or hidden everywhere did not.
		$shown = static function ( $id ) use ( $hidden ) {
			$meta = Devenzi_Video_Feed::meta( $id );
			return empty( $meta['unavailable'] ) && ! isset( $hidden[ $id ] );
		};
		foreach ( array( Devenzi_Video_Settings::OPT_GALLERIES, Devenzi_Video_Settings::OPT_TRASH ) as $opt ) {
			$all = get_option( $opt, array() );
			if ( ! is_array( $all ) ) {
				continue;
			}
			$touched = false;
			foreach ( $all as $slug => $g ) {
				if ( ! is_array( $g ) || 'manual' === ( $g['source'] ?? 'channel' ) ) {
					continue;
				}
				$singles = count( array_filter( Devenzi_Video_Sources::single_ids( $g ), $shown ) );
				if ( ! $singles || ( ! $all_old && (int) ( $g['modified'] ?? 0 ) >= self::ON_TOP_SINCE ) ) {
					continue;
				}
				$count = max( 1, (int) ( $g['count'] ?? 6 ) );
				if ( $singles >= $count ) {
					$all[ $slug ]['source'] = 'manual';
				} else {
					$all[ $slug ]['count'] = $count - $singles;
				}
				$touched = true;
				if ( Devenzi_Video_Settings::OPT_GALLERIES === $opt ) {
					$changed[] = (string) $slug;
				}
			}
			if ( $touched ) {
				update_option( $opt, $all, Devenzi_Video_Settings::OPT_GALLERIES === $opt );
			}
		}
		if ( $changed ) {
			Devenzi_Video_Purge::galleries( $changed );
		}
		return $changed;
	}

	/**
	 * Creates the default gallery, importing older setups where present.
	 */
	public static function run() {
		// Only on a first install: a site whose galleries were all deleted on purpose does not get "Default" back
		// with the next update.
		if ( Devenzi_Video_Settings::galleries() || get_option( self::OPT_DB_VERSION ) || Devenzi_Video_Settings::trashed() ) {
			return;
		}

		$g         = Devenzi_Video_Settings::gallery_defaults();
		$g['name'] = __( 'Default', 'screenroom' );
		$legacy    = array();

		$nr_settings = get_option( 'nrvs_settings' );
		$nr_videos   = get_option( 'nrvs_videos' );

		if ( is_array( $nr_settings ) && ! empty( $nr_settings['channel_id'] ) ) {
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

			// Match NR Video Slider's look so imported sites do not change visually.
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
