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
	const CRON_THUMB = 'devenzi_video_thumbs'; // Catch-up for thumbnails a refresh missed.
	const OPT_ADHOC  = 'devenzi_video_adhoc'; // Shortcode-only sources: [ hash => [ gallery, seen ] ].
	const OPT_LOCK   = 'devenzi_video_refresh_lock'; // Start time of the running refresh.
	const MAX_ADHOC  = 50; // Shortcode-only sources kept for the background refresh.
	const OPT_RETRY  = 'devenzi_video_retry'; // [ attempt, at ].

	/* Backoff for failed first loads; the regular refresh takes over afterwards. */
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

		add_action( 'shutdown', array( __CLASS__, 'nudge_cron' ) );

		Devenzi_Video_Admin::init();
	}

	/**
	 * Activation: migrate, schedule and run a first refresh.
	 */
	public static function activate( $network_wide = false ) {
		Devenzi_Video_Migration::maybe_run();
		self::ensure_cron();
		self::refresh();
		// The next admin page leads on to the welcome page (Devenzi_Video_Admin::welcome_redirect()).
		if ( ! $network_wide ) {
			set_transient( 'devenzi_video_welcome', 1, 2 * MINUTE_IN_SECONDS );
		}
	}

	/**
	 * Deactivation: clears all scheduled hooks.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON );
		wp_clear_scheduled_hook( self::CRON_SOON );
		wp_clear_scheduled_hook( self::CRON_RETRY );
		wp_clear_scheduled_hook( self::CRON_THUMB );
	}

	/**
	 * Schedules the refresh, rescheduling if the configured interval changed.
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
	 * Starts a background refresh immediately so saving does not wait for YouTube.
	 *
	 * Works with DISABLE_WP_CRON too, which only disables the per-request trigger.
	 */
	public static function refresh_now() {
		self::refresh_soon();
		spawn_cron();
	}

	/**
	 * Background refresh of galleries and ad-hoc sources.
	 */
	public static function refresh() {
		// Cron, the quick refresh and "Refresh now" can meet; one run at a time, as each rewrites whole options.
		// add_option() succeeds only once; a lock older than ten minutes is from a run that died.
		if ( ! add_option( self::OPT_LOCK, time(), '', false ) ) {
			if ( time() - (int) get_option( self::OPT_LOCK ) < 10 * MINUTE_IN_SECONDS ) {
				return;
			}
			update_option( self::OPT_LOCK, time(), false );
		}
		try {
			self::refresh_run();
		} finally {
			delete_option( self::OPT_LOCK );
		}
	}

	/**
	 * The refresh itself, see refresh().
	 */
	private static function refresh_run() {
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

		// A full refresh resets the retry backoff.
		delete_option( self::OPT_RETRY );
		self::schedule_retry();
	}

	/**
	 * Schedules the thumbnail catch-up while thumbnails are missing.
	 *
	 * Terminates because failed thumbnails are skipped for a while (see Devenzi_Video_Thumbs::missing()).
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
	 * Retries only failed feeds that have no videos yet.
	 */
	public static function retry() {
		Devenzi_Video_Sources::refresh_failed();
		self::schedule_retry();
	}

	/**
	 * Schedules the next retry while an empty feed is failing.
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
	 * Timestamp of the next retry, or 0.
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
	 * Fallback for DISABLE_WP_CRON without a working server cron.
	 *
	 * Spawns wp-cron.php (non-blocking) when one of our jobs is 15+ minutes overdue, at most every 5 minutes.
	 */
	public static function nudge_cron() {
		if ( ! self::cron_disabled() || wp_doing_cron() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || get_transient( 'devenzi_video_cron_nudge' ) ) {
			return;
		}
		set_transient( 'devenzi_video_cron_nudge', 1, 5 * MINUTE_IN_SECONDS );
		foreach ( wp_get_ready_cron_jobs() as $at => $hooks ) {
			if ( $at > time() - 15 * MINUTE_IN_SECONDS ) {
				break; // Sorted by time, so the rest is not overdue either.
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
		// German comes with the plugin (free and Pro); language packs from translate.wordpress.org take precedence.
		add_filter( 'load_script_translation_file', array( __CLASS__, 'bundled_script_translation' ), 10, 3 );
		self::load_bundled_translation();

		Devenzi_Video_Migration::maybe_run();
		self::ensure_cron();

		add_shortcode( 'devenzi_video', array( __CLASS__, 'shortcode' ) );
		if ( Devenzi_Video_Migration::old_shortcode() && ! shortcode_exists( 'vsfy_videos' ) ) {
			add_shortcode( 'vsfy_videos', array( __CLASS__, 'shortcode' ) );
		}
		self::register_legacy_shortcodes();
		// Shortcodes of a plugin galleries were imported from, once that plugin is gone.
		Devenzi_Video_Import::register_shortcodes();

		self::register_assets();
		// The iframed editor canvas needs the front-end script for sliders to work.
		add_action( 'enqueue_block_assets', array( __CLASS__, 'editor_canvas' ) );
		register_block_type(
			DEVENZI_VIDEO_DIR . 'blocks/videos',
			array( 'render_callback' => array( __CLASS__, 'render_block' ) )
		);
		// Former block name, for content the migration missed (imports, pasted copies); hidden from the inserter.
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
	 * Enqueues the front-end script in the block editor canvas.
	 */
	public static function editor_canvas() {
		if ( is_admin() ) {
			wp_enqueue_script( 'devenzi-video-frontend' );
		}
	}

	/**
	 * Registers imported shortcodes of predecessor plugins, unless another plugin owns the tag.
	 */
	public static function register_legacy_shortcodes() {
		foreach ( Devenzi_Video_Migration::legacy_shortcodes() as $tag => $slug ) {
			if ( ! shortcode_exists( $tag ) ) {
				add_shortcode( $tag, array( __CLASS__, 'legacy_shortcode' ) );
			}
		}
	}

	// Bundled translations (see on_init).
	/**
	 * Loads the bundled translation unless a language pack is installed; de_* variants fall back to de_DE.
	 */
	public static function load_bundled_translation() {
		$locale = determine_locale();
		if ( file_exists( WP_LANG_DIR . '/plugins/screenroom-' . $locale . '.mo' ) ) {
			return;
		}
		$file = DEVENZI_VIDEO_DIR . 'languages/screenroom-' . $locale . '.mo';
		if ( ! file_exists( $file ) && 0 === strpos( $locale, 'de_' ) ) {
			$file = DEVENZI_VIDEO_DIR . 'languages/screenroom-de_DE.mo';
		}
		if ( file_exists( $file ) ) {
			load_textdomain( 'screenroom', $file, $locale );
		}
	}

	/**
	 * Same fallback for the block editor script.
	 *
	 * @param string|false $file   Translation file.
	 * @param string       $handle Script handle.
	 * @param string       $domain Text domain.
	 * @return string|false
	 */
	public static function bundled_script_translation( $file, $handle, $domain ) {
		if ( 'screenroom' !== $domain || ! $file || is_readable( $file ) ) {
			return $file;
		}
		$fallback = preg_replace( '~-de_[A-Za-z_]+-([0-9a-f]{32})\.json$~', '-de_DE-$1.json', $file );
		return $fallback && is_readable( $fallback ) ? $fallback : $file;
	}

	/**
	 * Version for an asset URL: the plugin version plus the file's change time,
	 * so a changed file never comes from an old browser cache (also while testing a version).
	 *
	 * @param string $rel Path below the plugin folder.
	 * @return string
	 */
	public static function asset_ver( $rel ) {
		$file = DEVENZI_VIDEO_DIR . $rel;
		return DEVENZI_VIDEO_VERSION . ( file_exists( $file ) ? '.' . filemtime( $file ) : '' );
	}

	/**
	 * Registers front-end assets (enqueued only where a gallery is shown).
	 */
	public static function register_assets() {
		if ( wp_style_is( 'devenzi-video-frontend', 'registered' ) ) {
			return;
		}
		wp_register_style( 'devenzi-video-frontend', DEVENZI_VIDEO_URL . 'assets/css/frontend.css', array(), self::asset_ver( 'assets/css/frontend.css' ) );
		wp_register_script(
			'devenzi-video-frontend',
			DEVENZI_VIDEO_URL . 'assets/js/frontend.js',
			array(),
			self::asset_ver( 'assets/js/frontend.js' ),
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
	 * [devenzi_video channel="UC…" count="8"]  (@handles need Pro with an API key)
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
		 * Short-circuits rendering, e.g. for tabbed galleries.
		 *
		 * @param string|null $html Markup, or null for the normal output.
		 * @param array       $g    Gallery.
		 * @param array       $opts Render options.
		 */
		$custom = apply_filters( 'devenzi_video_pre_render', null, $g, array() );
		if ( null !== $custom ) {
			return (string) $custom;
		}

		// Unresolved @handle: explain why instead of reporting "no videos found".
		if ( 'channel' === $g['source'] && empty( $g['channel_id'] ) && '' !== trim( (string) $g['channel_input'] ) ) {
			if ( empty( $g['slug'] ) && Devenzi_Video_Feed::handles_resolvable() ) {
				self::refresh_soon(); // The background refresh resolves it via the API.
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
			// Pro-only sources fall back to a free equivalent after the trial ends.
			$g = Devenzi_Video_Settings::as_shown( $g );
		}

		$g = Devenzi_Video_Settings::with_layout( $g, $atts['layout'] );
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

		// Throttle writes to once a week per source; this runs on page views.
		if ( isset( $adhoc[ $hash ] ) && $adhoc[ $hash ]['seen'] > time() - WEEK_IN_SECONDS ) {
			return;
		}

		$known = isset( $adhoc[ $hash ] );
		// Every new combination in a shortcode would be fetched in the background; keep the newest MAX_ADHOC.
		if ( ! $known && count( $adhoc ) >= self::MAX_ADHOC ) {
			uasort(
				$adhoc,
				function ( $a, $b ) {
					return (int) $b['seen'] - (int) $a['seen'];
				}
			);
			$adhoc = array_slice( $adhoc, 0, self::MAX_ADHOC - 1, true );
		}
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
	 * Notice visible only to users who can edit posts.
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
