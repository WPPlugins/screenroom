<?php
/**
 * Bootstrapping: hooks, cron, assets, shortcode and block.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin class.
 */
final class Devenzi_Video_Plugin {

	const CRON       = 'devenzi_video_refresh';
	const CRON_SOON  = 'devenzi_video_refresh_soon';
	const CRON_RETRY = 'devenzi_video_refresh_retry';
	const CRON_THUMB = 'devenzi_video_thumbs'; // Catch-up for thumbnails a refresh did not manage.
	const OPT_ADHOC  = 'devenzi_video_adhoc'; // Sources used only via shortcode attributes: [ hash => [ gallery, seen ] ].
	const OPT_RETRY  = 'devenzi_video_retry'; // Quick retry after a failed first load: [ attempt, at ].

	/* Minutes until the quick retries; afterwards the hourly refresh takes over. */
	const RETRY_MINUTES = array( 5, 15, 30 );

	/**
	 * Registers all hooks.
	 */
	public static function init() {
		register_activation_hook( DEVENZI_VIDEO_FILE, array( __CLASS__, 'activate' ) );
		register_deactivation_hook( DEVENZI_VIDEO_FILE, array( __CLASS__, 'deactivate' ) );

		add_action( 'init', array( __CLASS__, 'on_init' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 5 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'register_assets' ), 5 );
		add_action( self::CRON, array( __CLASS__, 'refresh' ) );
		add_action( self::CRON_SOON, array( __CLASS__, 'refresh' ) );
		add_action( self::CRON_RETRY, array( __CLASS__, 'retry' ) );
		add_action( self::CRON_THUMB, array( 'Devenzi_Video_Sources', 'catch_up_thumbs' ) );

		// Sites with WP-Cron switched off and no server cron: a page view starts our overdue jobs.
		add_action( 'shutdown', array( __CLASS__, 'nudge_cron' ) );

		Devenzi_Video_Admin::init();
	}

	/**
	 * Activation: import, schedule and load everything once.
	 */
	public static function activate() {
		Devenzi_Video_Migration::maybe_run();
		self::ensure_cron();
		self::refresh();
	}

	/**
	 * Deactivation: stop the background refresh.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON );
		wp_clear_scheduled_hook( self::CRON_SOON );
		wp_clear_scheduled_hook( self::CRON_RETRY );
		wp_clear_scheduled_hook( self::CRON_THUMB );
	}

	/**
	 * Schedules the refresh if missing, in the interval of the tab "Settings" (hourly by default).
	 */
	public static function ensure_cron() {
		$want = Devenzi_Video_Settings::general()['refresh'];
		$has  = wp_get_schedule( self::CRON );
		if ( $has && $has !== $want ) {
			wp_clear_scheduled_hook( self::CRON );
			$has = false;
		}
		if ( ! $has ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, $want, self::CRON );
		}
	}

	/**
	 * Schedules a refresh as soon as possible (runs in the background).
	 */
	public static function refresh_soon() {
		if ( ! wp_next_scheduled( self::CRON_SOON ) ) {
			wp_schedule_single_event( time(), self::CRON_SOON );
		}
	}

	/**
	 * Starts a refresh in the background right away (after saving a gallery), so saving does not wait for YouTube.
	 * spawn_cron() works with DISABLE_WP_CRON too – that only stops WordPress from starting it on every page view.
	 */
	public static function refresh_now() {
		self::refresh_soon();
		spawn_cron();
	}

	/**
	 * Background refresh of galleries and ad-hoc sources.
	 */
	public static function refresh() {
		// Resolve ad-hoc @handles before the feeds are loaded.
		$adhoc = get_option( self::OPT_ADHOC, array() );
		foreach ( $adhoc as $hash => $entry ) {
			if ( $entry['seen'] < time() - 30 * DAY_IN_SECONDS ) {
				unset( $adhoc[ $hash ] );
				continue;
			}
			$resolved = Devenzi_Video_Sources::resolve( $entry['gallery'] );
			if ( ! is_wp_error( $resolved ) ) {
				$adhoc[ $hash ]['gallery'] = $resolved;
			}
		}
		update_option( self::OPT_ADHOC, $adhoc, false );

		Devenzi_Video_Sources::refresh_all();

		// Every full refresh starts a new round of quick retries.
		delete_option( self::OPT_RETRY );
		self::schedule_retry();
	}

	/**
	 * Plans the thumbnail catch-up in a minute while thumbnails are missing. Ends by itself: a video whose thumbnail
	 * fails waits half an hour (Devenzi_Video_Thumbs::missing()), so every run gets further.
	 *
	 * @param array $ids Video IDs of all galleries.
	 */
	public static function schedule_thumbs( array $ids ) {
		if ( Devenzi_Video_Thumbs::missing( $ids ) ) {
			if ( ! wp_next_scheduled( self::CRON_THUMB ) ) {
				wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::CRON_THUMB );
			}
		} else {
			wp_clear_scheduled_hook( self::CRON_THUMB );
		}
	}

	/**
	 * Quick retry: loads only the feeds that failed and have no videos yet.
	 */
	public static function retry() {
		Devenzi_Video_Sources::refresh_failed();
		self::schedule_retry();
	}

	/**
	 * Plans the next quick retry while a feed has failed and shows nothing yet (5, 15, 30 minutes).
	 * Feeds that already have videos keep them and wait for the hourly refresh.
	 */
	public static function schedule_retry() {
		$state = wp_parse_args(
			(array) get_option( self::OPT_RETRY, array() ),
			array(
				'attempt' => 0,
				'at'      => 0,
			)
		);
		if ( ! Devenzi_Video_Sources::failed_keys() ) {
			delete_option( self::OPT_RETRY );
			wp_clear_scheduled_hook( self::CRON_RETRY );
			return;
		}
		if ( $state['attempt'] >= count( self::RETRY_MINUTES ) ) {
			update_option( self::OPT_RETRY, array_merge( $state, array( 'at' => 0 ) ), false );
			return;
		}
		$at = time() + self::RETRY_MINUTES[ $state['attempt'] ] * MINUTE_IN_SECONDS;
		update_option(
			self::OPT_RETRY,
			array(
				'attempt' => $state['attempt'] + 1,
				'at'      => $at,
			),
			false
		);
		wp_clear_scheduled_hook( self::CRON_RETRY );
		wp_schedule_single_event( $at, self::CRON_RETRY );
	}

	/**
	 * When the next quick retry is due (0 if none is planned).
	 *
	 * @return int Timestamp.
	 */
	public static function next_retry() {
		$state = (array) get_option( self::OPT_RETRY, array() );
		return isset( $state['at'] ) ? (int) $state['at'] : 0;
	}

	/**
	 * Whether WP-Cron is disabled on this site.
	 *
	 * @return bool
	 */
	public static function cron_disabled() {
		return defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;
	}

	/**
	 * With DISABLE_WP_CRON, WordPress leaves wp-cron.php to a cron job of the server. If none runs, the videos would
	 * never be refreshed. When one of our jobs is overdue by 15 minutes – a server cron would have started it by
	 * then – this page view starts wp-cron.php once, without waiting for it (as WordPress itself does). At most
	 * every 5 minutes; a working server cron never meets it. The same as in Affiliate Studio.
	 */
	public static function nudge_cron() {
		if ( ! self::cron_disabled() || wp_doing_cron() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || get_transient( 'devenzi_video_cron_nudge' ) ) {
			return;
		}
		set_transient( 'devenzi_video_cron_nudge', 1, 5 * MINUTE_IN_SECONDS );
		foreach ( wp_get_ready_cron_jobs() as $at => $hooks ) {
			if ( $at > time() - 15 * MINUTE_IN_SECONDS ) {
				break; // Sorted by time: the rest is not overdue enough.
			}
			foreach ( array_keys( $hooks ) as $hook ) {
				if ( 0 === strpos( $hook, 'devenzi_video_' ) ) {
					spawn_cron();
					return;
				}
			}
		}
	}

	/**
	 * Init: migration, cron, shortcodes, block.
	 */
	public static function on_init() {

		Devenzi_Video_Migration::maybe_run();
		self::ensure_cron();

		add_shortcode( 'devenzi_video', array( __CLASS__, 'shortcode' ) );
		// The shortcode up to 2.1, on sites that come from there.
		if ( Devenzi_Video_Migration::old_shortcode() && ! shortcode_exists( 'vsfy_videos' ) ) {
			add_shortcode( 'vsfy_videos', array( __CLASS__, 'shortcode' ) );
		}
		self::register_legacy_shortcodes();

		self::register_assets();
		// The editor's canvas (an iframe) needs the gallery script too, so sliders move there as on the page.
		add_action( 'enqueue_block_assets', array( __CLASS__, 'editor_canvas' ) );
		register_block_type(
			DEVENZI_VIDEO_DIR . 'blocks/videos',
			array( 'render_callback' => array( __CLASS__, 'render_block' ) )
		);
		// The block name up to 2.2, for content the move missed (an import, a pasted copy): shown on the site,
		// not offered in the editor.
		if ( ! WP_Block_Type_Registry::get_instance()->is_registered( 'video-slider-for-youtube/videos' ) ) {
			register_block_type(
				'video-slider-for-youtube/videos',
				array(
					'render_callback' => array( __CLASS__, 'render_block' ),
					'supports'        => array( 'inserter' => false ),
				)
			);
		}
	}

	/**
	 * The gallery script in the block editor's canvas (on the site, a gallery loads it itself).
	 */
	public static function editor_canvas() {
		if ( is_admin() ) {
			wp_enqueue_script( 'devenzi-video-frontend' );
		}
	}

	/**
	 * Shortcodes of the predecessor plugins (unprefixed by origin). Only present after an import,
	 * and never registered when another plugin already owns the tag.
	 */
	public static function register_legacy_shortcodes() {
		foreach ( Devenzi_Video_Migration::legacy_shortcodes() as $tag => $slug ) {
			if ( ! shortcode_exists( $tag ) ) {
				add_shortcode( $tag, array( __CLASS__, 'legacy_shortcode' ) );
			}
		}
	}

	/**
	 * Registers front-end assets (enqueued only where a gallery is shown).
	 */
	public static function register_assets() {
		if ( wp_style_is( 'devenzi-video-frontend', 'registered' ) ) {
			return;
		}
		wp_register_style( 'devenzi-video-frontend', DEVENZI_VIDEO_URL . 'assets/css/frontend.css', array(), DEVENZI_VIDEO_VERSION );
		wp_register_script(
			'devenzi-video-frontend',
			DEVENZI_VIDEO_URL . 'assets/js/frontend.js',
			array(),
			DEVENZI_VIDEO_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Old shortcodes ([Rich_Web_Video], [nr_videos]) map to their imported gallery.
	 *
	 * @param array  $atts Attributes.
	 * @param string $content Content.
	 * @param string $tag  Shortcode tag.
	 * @return string
	 */
	public static function legacy_shortcode( $atts, $content, $tag ) {
		$map = Devenzi_Video_Migration::legacy_shortcodes();
		return self::shortcode( array( 'gallery' => isset( $map[ $tag ] ) ? $map[ $tag ] : 'default' ) );
	}

	/**
	 * Block render callback.
	 *
	 * @param array $attributes Block attributes.
	 * @return string
	 */
	public static function render_block( $attributes ) {
		$atts = array( 'gallery' => isset( $attributes['gallery'] ) ? $attributes['gallery'] : 'default' );
		if ( ! empty( $attributes['layout'] ) ) {
			$atts['layout'] = $attributes['layout'];
		}
		if ( ! empty( $attributes['count'] ) ) {
			$atts['count'] = (int) $attributes['count'];
		}

		$html = self::shortcode( $atts );
		return $html ? '<div ' . get_block_wrapper_attributes() . '>' . $html . '</div>' : '';
	}

	/**
	 * [devenzi_video gallery="default"]
	 * [devenzi_video gallery="default" layout="grid" count="3"]
	 * [devenzi_video ids="https://youtu.be/…, https://youtu.be/…"]
	 * [devenzi_video channel="UC…" count="8"]  (the channel ID; an @handle only with Pro and its API key)
	 * [devenzi_video playlist="https://www.youtube.com/playlist?list=…"]
	 *
	 * @param array|string $atts Attributes.
	 * @return string
	 */
	public static function shortcode( $atts ) {
		$atts = shortcode_atts(
			array(
				'gallery'  => 'default',
				'layout'   => '',
				'count'    => '',
				'ids'      => '',
				'channel'  => '',
				'playlist' => '',
				'content'  => '',
			),
			$atts,
			'devenzi_video'
		);

		$g = self::gallery_from_atts( $atts );
		if ( ! $g ) {
			return self::admin_notice( __( 'Screenroom: this gallery does not exist.', 'screenroom' ) );
		}

		/**
		 * Lets extensions render galleries that are not a list of videos (e.g. tabs of galleries).
		 *
		 * @param string|null $html Markup, or null for the normal output.
		 * @param array       $g    Gallery.
		 * @param array       $opts Render options.
		 */
		$custom = apply_filters( 'devenzi_video_pre_render', null, $g, array() );
		if ( null !== $custom ) {
			return (string) $custom;
		}

		// A channel without its ID (an @name the free version cannot look up): say so, not "no videos found".
		if ( 'channel' === $g['source'] && empty( $g['channel_id'] ) && '' !== trim( (string) $g['channel_input'] ) ) {
			if ( empty( $g['slug'] ) && Devenzi_Video_Feed::handles_resolvable() ) {
				self::refresh_soon(); // Pro with its API key: the background refresh looks it up.
				return self::admin_notice( __( 'Screenroom: the videos are being loaded in the background and will appear shortly.', 'screenroom' ) );
			}
			return self::admin_notice( Devenzi_Video_Sources::channel_error( $g['channel_input'] )->get_error_message() );
		}

		$items = Devenzi_Video_Sources::items( $g );

		if ( null === $items ) {
			self::refresh_soon();
			return self::admin_notice( __( 'Screenroom: the videos are being loaded in the background and will appear shortly.', 'screenroom' ) );
		}
		if ( ! $items ) {
			return self::admin_notice( __( 'Screenroom: no videos found for this gallery.', 'screenroom' ) );
		}

		wp_enqueue_style( 'devenzi-video-frontend' );
		wp_enqueue_script( 'devenzi-video-frontend' );

		return Devenzi_Video_Render::gallery( $g, $items );
	}

	/**
	 * Builds the effective gallery from shortcode attributes.
	 *
	 * @param array $atts Attributes.
	 * @return array|null
	 */
	private static function gallery_from_atts( array $atts ) {
		$adhoc = '' !== trim( $atts['ids'] ) || '' !== trim( $atts['channel'] ) || '' !== trim( $atts['playlist'] );

		if ( $adhoc ) {
			$g = Devenzi_Video_Settings::gallery_defaults();
			if ( '' !== trim( $atts['ids'] ) ) {
				$g['source'] = 'manual';
				$g['videos'] = Devenzi_Video_Settings::parse_video_list( $atts['ids'] );
			} elseif ( '' !== trim( $atts['channel'] ) ) {
				$g['source']        = 'channel';
				$g['channel_input'] = sanitize_text_field( $atts['channel'] );
				$g['channel_id']    = Devenzi_Video_Feed::channel_id( $atts['channel'], false );
			} else {
				$g['source']         = 'playlist';
				$g['playlist_input'] = sanitize_text_field( $atts['playlist'] );
				$g['playlist_id']    = Devenzi_Video_Feed::playlist_id( $atts['playlist'] );
			}
			if ( in_array( $atts['content'], Devenzi_Video_Settings::CONTENTS, true ) ) {
				$g['content'] = $atts['content'];
			}
			self::remember_adhoc( $g );
		} else {
			$g = Devenzi_Video_Settings::gallery( sanitize_key( $atts['gallery'] ) );
			if ( ! $g ) {
				return null;
			}
			// A source from Pro (several channels, smart, tabs) after the trial: the free stand-in, no hole.
			$g = Devenzi_Video_Settings::as_shown( $g );
		}

		if ( in_array( $atts['layout'], Devenzi_Video_Settings::layouts(), true ) ) {
			$g['layout'] = $atts['layout'];
		}
		if ( '' !== $atts['count'] && absint( $atts['count'] ) > 0 ) {
			$g['count'] = min( Devenzi_Video_Settings::max_count(), absint( $atts['count'] ) );
		}

		return $g;
	}

	/**
	 * Remembers sources used only in shortcodes, so the background refresh knows them.
	 *
	 * @param array $g Gallery built from attributes.
	 */
	private static function remember_adhoc( array $g ) {
		$hash  = md5( $g['source'] . '|' . $g['channel_input'] . '|' . $g['playlist_input'] . '|' . $g['content'] . '|' . implode( ',', $g['videos'] ) );
		$adhoc = get_option( self::OPT_ADHOC, array() );

		// Write at most once a week per source, not on every page view.
		if ( isset( $adhoc[ $hash ] ) && $adhoc[ $hash ]['seen'] > time() - WEEK_IN_SECONDS ) {
			return;
		}

		$known          = isset( $adhoc[ $hash ] );
		$adhoc[ $hash ] = array(
			'gallery' => isset( $adhoc[ $hash ] ) ? $adhoc[ $hash ]['gallery'] : $g,
			'seen'    => time(),
		);
		update_option( self::OPT_ADHOC, $adhoc, false );

		if ( ! $known ) {
			self::refresh_soon();
		}
	}

	/**
	 * Ad-hoc galleries (for the background refresh).
	 *
	 * @return array
	 */
	public static function adhoc_galleries() {
		$out = array();
		foreach ( (array) get_option( self::OPT_ADHOC, array() ) as $entry ) {
			$out[] = wp_parse_args( $entry['gallery'], Devenzi_Video_Settings::gallery_defaults() );
		}
		return $out;
	}

	/**
	 * A hint only editors see.
	 *
	 * @param string $message Message.
	 * @return string
	 */
	private static function admin_notice( $message ) {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return '';
		}
		return '<p class="vsfy-notice">' . esc_html( $message ) . '</p>';
	}
}
