<?php
/**
 * Admin area: menu page, tabs, assets and editor data.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/admin/trait-devenzi-video-admin-actions.php';
require_once __DIR__ . '/admin/trait-devenzi-video-admin-usage.php';
require_once __DIR__ . '/admin/trait-devenzi-video-admin-ui.php';
require_once __DIR__ . '/admin/trait-devenzi-video-admin-galleries.php';
require_once __DIR__ . '/admin/trait-devenzi-video-admin-library.php';
require_once __DIR__ . '/admin/trait-devenzi-video-admin-overview.php';
require_once __DIR__ . '/admin/trait-devenzi-video-admin-pro-tab.php';
require_once __DIR__ . '/admin/trait-devenzi-video-admin-design.php';
require_once __DIR__ . '/admin/trait-devenzi-video-admin-privacy.php';
require_once __DIR__ . '/admin/trait-devenzi-video-admin-help.php';
require_once __DIR__ . '/admin/trait-devenzi-video-admin-diagnostics.php';
require_once __DIR__ . '/admin/trait-devenzi-video-admin-settings.php';
require_once __DIR__ . '/admin/trait-devenzi-video-admin-tabhead.php';
require_once __DIR__ . '/admin/trait-devenzi-video-admin-studio.php';
require_once __DIR__ . '/admin/trait-devenzi-video-admin-review.php';

/**
 * Admin UI.
 */
final class Devenzi_Video_Admin {

	use Devenzi_Video_Admin_Actions;
	use Devenzi_Video_Admin_Usage;
	use Devenzi_Video_Admin_Ui;
	use Devenzi_Video_Admin_Galleries;
	use Devenzi_Video_Admin_Library;
	use Devenzi_Video_Admin_Overview;
	use Devenzi_Video_Admin_Pro_Tab;
	use Devenzi_Video_Admin_Design;
	use Devenzi_Video_Admin_Privacy;
	use Devenzi_Video_Admin_Help;
	use Devenzi_Video_Admin_Diagnostics;
	use Devenzi_Video_Admin_Settings;
	use Devenzi_Video_Admin_Tabhead;
	use Devenzi_Video_Admin_Studio;
	use Devenzi_Video_Admin_Review;

	const PAGE      = 'devenzi-video';
	const STUDIO    = 'devenzi-video-studio'; // Full-screen gallery editor.
	const CAP       = 'manage_options'; // Gallery editing uses cap() instead.
	const USAGE_KEY = 'devenzi_video_usage_index'; // [ post id => [ gallery slugs ] ].

	/* Seconds a save may spend fetching the gallery's first thumbnails. */
	const SAVE_BUDGET = 6;

	// Review prompt: stores when a gallery was first seen, the prompt state and a snooze deadline.
	const REVIEW_KEY   = 'devenzi_video_review';
	const REVIEW_WAIT  = 7 * DAY_IN_SECONDS;
	const REVIEW_LATER = 30 * DAY_IN_SECONDS;
	const REVIEW_URL   = 'https://wordpress.org/support/plugin/screenroom/reviews/#new-post';
	const SUPPORT_URL  = 'https://wordpress.org/support/plugin/screenroom/';

	/* The video guide and our YouTube channel; '' hides the places that show them. */
	const TUTORIAL_URL = 'https://www.youtube.com/watch?v=VsxRvbcqK5c';
	const CHANNEL_URL  = 'https://www.youtube.com/@Devenzi';

	// Post statuses that count for the "used on" index.
	const USAGE_STATUSES = array( 'publish', 'draft', 'pending', 'private', 'future' );

	/* Yearly price for one site, shown on the upgrade tab. */
	const PRO_URL   = 'https://devenzi.com/screenroom.html#pricing';
	const PRO_PRICE = '49 €';
	/* Freemius trial checkout; the plan defines the trial length, so no copy names a day count. */
	const TRIAL_URL = 'https://checkout.freemius.com/product/43571/plan/76643/?trial=true';

	/**
	 * Registers admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_menu', array( __CLASS__, 'studio_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'welcome_redirect' ), 4 );
		add_action( 'admin_init', array( __CLASS__, 'studio_route' ), 5 );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'block_data' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_action( 'admin_post_devenzi_video_save_gallery', array( __CLASS__, 'save_gallery' ) );
		add_action( 'admin_post_devenzi_video_delete_gallery', array( __CLASS__, 'delete_gallery' ) );
		add_action( 'admin_post_devenzi_video_copy_gallery', array( __CLASS__, 'copy_gallery' ) );
		add_action( 'admin_post_devenzi_video_make_page', array( __CLASS__, 'make_page' ) );
		add_action( 'admin_post_devenzi_video_refresh', array( __CLASS__, 'refresh' ) );
		add_action( 'admin_post_devenzi_video_source_gallery', array( __CLASS__, 'source_gallery' ) );
		add_action( 'admin_post_devenzi_video_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_devenzi_video_import_plugin', array( __CLASS__, 'import_plugin' ) );
		add_action( 'admin_post_devenzi_video_review', array( __CLASS__, 'review_action' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'review_rest' ) );
		// Reschedule immediately when the refresh interval changes.
		add_action( 'add_option_' . Devenzi_Video_Settings::OPT_GENERAL, array( 'Devenzi_Video_Plugin', 'ensure_cron' ) );
		add_action( 'update_option_' . Devenzi_Video_Settings::OPT_GENERAL, array( 'Devenzi_Video_Plugin', 'ensure_cron' ) );
		add_action( 'update_option_' . Devenzi_Video_Settings::OPT_PRIVACY, array( 'Devenzi_Video_Plugin', 'refresh_soon' ) );
		add_action( 'save_post', array( __CLASS__, 'index_post' ), 10, 2 );
		add_action( 'deleted_post', array( __CLASS__, 'unindex_post' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( DEVENZI_VIDEO_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( __CLASS__, 'row_meta' ), 10, 2 );
	}

	/**
	 * URL of an admin tab.
	 *
	 * @param string $tab  Tab.
	 * @param array  $args Extra query args.
	 * @return string
	 */
	public static function url( $tab = 'galleries', array $args = array() ) {
		return add_query_arg(
			array_merge(
				array(
					'page' => self::PAGE,
					'tab'  => $tab,
				),
				$args
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Adds the menu item.
	 */
	public static function menu() {
		add_menu_page(
			__( 'Screenroom', 'screenroom' ),
			__( 'Screenroom', 'screenroom' ),
			self::cap(),
			self::PAGE,
			array( __CLASS__, 'page' ),
			'dashicons-video-alt3',
			58
		);
	}

	/**
	 * "Galleries" link in the plugin list.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Galleries', 'screenroom' ) . '</a>' );
		return $links;
	}

	/**
	 * Settings API for appearance and privacy.
	 */
	public static function register_settings() {
		register_setting( 'devenzi_video_appearance', Devenzi_Video_Settings::OPT_APPEARANCE, array( 'sanitize_callback' => array( 'Devenzi_Video_Settings', 'sanitize_appearance' ) ) );
		register_setting( 'devenzi_video_privacy', Devenzi_Video_Settings::OPT_PRIVACY, array( 'sanitize_callback' => array( 'Devenzi_Video_Settings', 'sanitize_privacy' ) ) );
		register_setting( 'devenzi_video_general', Devenzi_Video_Settings::OPT_GENERAL, array( 'sanitize_callback' => array( 'Devenzi_Video_Settings', 'sanitize_general' ) ) );
	}

	/**
	 * Admin assets, only on our page.
	 *
	 * @param string $hook Page hook.
	 */
	public static function enqueue( $hook ) {
		if ( 'toplevel_page_' . self::PAGE !== $hook ) {
			return;
		}
		Devenzi_Video_Plugin::register_assets();
		wp_enqueue_style( 'devenzi-video-frontend' );
		wp_enqueue_script( 'devenzi-video-frontend' );
		wp_enqueue_style( 'devenzi-video-admin', DEVENZI_VIDEO_URL . 'assets/css/admin.css', array(), Devenzi_Video_Plugin::asset_ver( 'assets/css/admin.css' ) );
		wp_enqueue_script( 'devenzi-video-admin', DEVENZI_VIDEO_URL . 'assets/js/admin.js', array( 'devenzi-video-frontend' ), Devenzi_Video_Plugin::asset_ver( 'assets/js/admin.js' ), true );
		wp_localize_script(
			'devenzi-video-admin',
			'devenziVideoAdmin',
			array(
				'previewUrl'    => rest_url( 'devenzi-video/v1/preview' ),
				'restUrl'       => rest_url( 'devenzi-video/v1/' ),
				'listUrl'       => self::url(),
				'maxManual'     => Devenzi_Video_Settings::MAX_MANUAL,
				'libCount'      => count( Devenzi_Video_Library::entries() ),
				'confirmDelete' => self::confirm_delete(),
				'nonce'         => wp_create_nonce( 'wp_rest' ),
				// Core endpoint for renewing the REST nonce in long-lived tabs.
				'nonceUrl'      => admin_url( 'admin-ajax.php?action=rest-nonce' ),
				'presets'       => Devenzi_Video_Settings::presets(),
				// The color picker of the parts (fill_field()).
				'fills'         => array(
					'swatches' => array(
						'#ffffff' => __( 'White', 'screenroom' ),
						'#14161b' => __( 'Dark', 'screenroom' ),
						'#0f2d7a' => __( 'Navy', 'screenroom' ),
						'#1739d6' => __( 'Royal blue', 'screenroom' ),
						'#0a5a66' => __( 'Petrol', 'screenroom' ),
						'#8a1538' => __( 'Bordeaux', 'screenroom' ),
						'#ff4f1a' => __( 'Signal orange', 'screenroom' ),
						'#ff2e88' => __( 'Pink', 'screenroom' ),
						'#00b3a4' => __( 'Turquoise', 'screenroom' ),
						'#ffb800' => __( 'Amber', 'screenroom' ),
						'#ff0033' => __( 'YouTube red', 'screenroom' ),
					),
					'mine'     => self::my_fills(),
					'l'        => array(
						'single'  => __( 'Single color', 'screenroom' ),
						'grad'    => __( 'Gradient', 'screenroom' ),
						'c1'      => __( 'Color 1', 'screenroom' ),
						'c2'      => __( 'Color 2', 'screenroom' ),
						'own'     => __( 'Pick your own color', 'screenroom' ),
						'pipette' => __( 'Pick a color from the screen', 'screenroom' ),
						'mine'    => __( 'Your colors', 'screenroom' ),
						'dir'     => __( 'Direction', 'screenroom' ),
						'angle'   => __( 'Drag to turn the gradient', 'screenroom' ),
						'round'   => __( 'Round', 'screenroom' ),
						'all'     => __( 'Use for all parts', 'screenroom' ),
						'allDone' => __( 'All parts now have this color.', 'screenroom' ),
						'close'   => __( 'Done', 'screenroom' ),
						'cancel'  => __( 'Cancel', 'screenroom' ),
						'undoAll' => __( 'Undo', 'screenroom' ),
					),
				),
				'i18n'          => array(
					'loading'       => __( 'Loading preview…', 'screenroom' ),
					'error'         => __( 'The preview could not be loaded.', 'screenroom' ),
					'copied'        => __( 'Copied!', 'screenroom' ),
					'diagSelect'    => __( 'Selected – press Ctrl+C (⌘+C on a Mac) to copy.', 'screenroom' ),
					'leave'         => __( 'You have unsaved changes. Leave anyway?', 'screenroom' ),
					'leaveTitle'    => __( 'The last change is not saved', 'screenroom' ),
					'leaveText'     => __( 'Saving did not work just now. If you leave, the last change is lost.', 'screenroom' ),
					'leaveStay'     => __( 'Stay and try again', 'screenroom' ),
					'leaveGo'       => __( 'Leave anyway', 'screenroom' ),
					'savedShort'    => __( 'Saved.', 'screenroom' ),
					'buddyRate'     => __( 'Thank you – that really helps.', 'screenroom' ),
					'buddyLater'    => __( 'Sure. I will ask again in a month.', 'screenroom' ),
					'buddyDone'     => __( 'Thank you! I will not ask again.', 'screenroom' ),
					'untitled'      => __( 'Untitled gallery', 'screenroom' ),
					'gallerySaved'  => __( 'Gallery saved.', 'screenroom' ),
					'deleted'       => __( 'Gallery deleted.', 'screenroom' ),
					'undo'          => __( 'Undo', 'screenroom' ),
					'saveError'     => __( 'Could not save. Please try again.', 'screenroom' ),
					'renamed'       => __( 'New name saved. Pages with the old one keep working.', 'screenroom' ),
					'stateSaved'    => __( 'All changes saved', 'screenroom' ),
					'stateDirty'    => __( 'Unsaved changes', 'screenroom' ),
					'stateSaving'   => __( 'Saving…', 'screenroom' ),
					'stateNew'      => __( 'Saved as soon as videos are found', 'screenroom' ),
					'stateError'    => __( 'Not saved – trying again with the next change', 'screenroom' ),
					/* translators: %s: the lines of the "Video links" field that are no YouTube video, separated by commas. */
					'badLinks'      => __( 'Left out – not a YouTube video link: %s', 'screenroom' ),
					/* translators: %s: links that are already in the list, separated by commas. */
					'dupLinks'      => __( 'Already in the list: %s', 'screenroom' ),
					'removeVideo'   => __( 'Remove from the list', 'screenroom' ),
					'videoRemoved'  => __( 'Removed from the list.', 'screenroom' ),
					/* translators: %s: title of the video. */
					'moveShort'     => __( 'Move: %s', 'screenroom' ),
					/* translators: %s: title of the video. */
					'removeShort'   => __( 'Remove: %s', 'screenroom' ),
					/* translators: 1: position of the video, 2: number of videos. */
					'position'      => __( 'Position %1$d of %2$d', 'screenroom' ),
					'moveVideo'     => __( 'Drag to change the order, or use the arrow keys', 'screenroom' ),
					/* translators: %s: start time, e.g. 1:30. */
					'startsAt'      => __( 'starts at %s', 'screenroom' ),
					'noVideosYet'   => __( 'No videos yet. Paste a YouTube link above.', 'screenroom' ),
					/* translators: %d: position of the video in the list. */
					'videoN'        => __( 'Video %d', 'screenroom' ),
					/* translators: %s: name of a filter, e.g. "Shorts". */
					'libUnfilter'   => __( 'Remove filter: %s', 'screenroom' ),
					'libReset'      => __( 'Reset all', 'screenroom' ),
					'libVideoForms' => array(
						1 => _n( 'video', 'videos', 1, 'screenroom' ),
						2 => _n( 'video', 'videos', 2, 'screenroom' ),
						5 => _n( 'video', 'videos', 5, 'screenroom' ),
					),
					'saving'        => __( 'Saving…', 'screenroom' ),
					'placeLoading'  => __( 'Loading pages…', 'screenroom' ),
					'placeNone'     => __( 'No page found.', 'screenroom' ),
					'placeHas'      => __( 'Already shows it', 'screenroom' ),
					/* translators: %s: page title */
					'placeDone'     => __( 'Added to “%s” – at the end of the page.', 'screenroom' ),
					'placeOpen'     => __( 'Open page', 'screenroom' ),
					'placeEdit'     => __( 'Edit', 'screenroom' ),
					'saved'         => __( 'Saved', 'screenroom' ),
					'galForms'      => array(
						1 => _n( 'gallery', 'galleries', 1, 'screenroom' ),
						2 => _n( 'gallery', 'galleries', 2, 'screenroom' ),
						5 => _n( 'gallery', 'galleries', 5, 'screenroom' ),
					),
					'libLess'       => __( 'Show fewer', 'screenroom' ),
					'srcChange'     => __( 'Change', 'screenroom' ),
					'srcCancel'     => __( 'Cancel', 'screenroom' ),
					'srcPick'       => __( 'Choose a source', 'screenroom' ),
					/* translators: %d: number of videos. */
					'srcOne'        => _n( '%d video', '%d videos', 1, 'screenroom' ),
					/* translators: %d: number of videos. */
					'srcMany'       => _n( '%d video', '%d videos', 2, 'screenroom' ),
					'orderSource'   => __( 'As in the source', 'screenroom' ),
					'orderList'     => __( 'As in your list', 'screenroom' ),
					'noDate'        => __( 'Videos without a known date stay at the end. Screenroom knows the date of videos that were in one of your channels or playlists.', 'screenroom' ),
					'noViews'       => __( 'Videos without a known view count stay at the end. Screenroom knows it for videos that were in one of your channels or playlists.', 'screenroom' ),
					/* translators: %s: name of the gallery. */
					'askDelete'     => __( 'Delete “%s”?', 'screenroom' ),
					'askDeleteText' => __( 'Pages that show it will show nothing. It stays under “Recently deleted” for 30 days.', 'screenroom' ),
					'conflictText'  => __( 'Your changes are not saved yet. Load the newer version (your changes made here since are dropped), or keep yours (the other changes are replaced).', 'screenroom' ),
					'loadNewer'     => __( 'Load the newer one', 'screenroom' ),
					'keepMine'      => __( 'Keep mine', 'screenroom' ),
					'goneText'      => __( 'It is under “Recently deleted”. Bring it back to keep working on it – or leave it deleted; your changes since then are dropped.', 'screenroom' ),
					'goneForGood'   => __( 'It cannot be brought back from here any more; your changes since then are dropped.', 'screenroom' ),
					'bringBack'     => __( 'Bring it back', 'screenroom' ),
					'leaveDeleted'  => __( 'Leave it deleted', 'screenroom' ),
					'dontAsk'       => __( 'Don’t ask again', 'screenroom' ),
					'delete'        => __( 'Delete', 'screenroom' ),
					'cancel'        => __( 'Cancel', 'screenroom' ),
					/* translators: %s: channel or playlist name. */
					'found'         => __( 'Found: %s', 'screenroom' ),
					/* translators: %d: number of videos. */
					'available'     => __( '%d videos available · thumbnails are stored on your website', 'screenroom' ),
					'hide'          => __( 'Hide', 'screenroom' ),
					'hidden'        => __( 'Hidden', 'screenroom' ),
					'previewTitle'  => __( 'Your preview appears here', 'screenroom' ),
					'startTitle'    => __( 'Which videos should play here?', 'screenroom' ),
					'startText'     => __( 'Paste a link from YouTube – a channel, a playlist or a single video. Screenroom recognizes which it is.', 'screenroom' ),
					'startUse'      => __( 'Use', 'screenroom' ),
					'slotAdd'       => __( 'Add a video', 'screenroom' ),
					'slotPh'        => __( 'Paste a video link', 'screenroom' ),
					'slotBad'       => __( 'That is no YouTube video link.', 'screenroom' ),
					'startOr'       => __( 'Or choose:', 'screenroom' ),
					'startChannel'  => __( 'Channel', 'screenroom' ),
					'startPlaylist' => __( 'Playlist', 'screenroom' ),
					/* translators: %d: number of videos Screenroom already knows. */
					'startLib'      => __( 'From your videos (%d)', 'screenroom' ),
					'startHandle'   => __( 'Screenroom needs the channel ID, not the @name – without a YouTube API key the @name cannot be looked up. On the left you see where YouTube shows the ID.', 'screenroom' ),
					'startUnknown'  => __( 'That does not look like a YouTube link. Copy the address of a channel, a playlist or a video from the browser.', 'screenroom' ),
					'warnTitle'     => __( 'Nothing to show yet', 'screenroom' ),
					/* translators: %s: a word of the filter. */
					'removeWord'    => __( 'Remove “%s”', 'screenroom' ),
					'addWord'       => __( 'Type a word, press Enter', 'screenroom' ),
					'addIt'         => __( 'Add', 'screenroom' ),
					/* translators: 1: number of videos, 2: name of the gallery. */
					'libAdded'      => __( '%1$d added to “%2$s”.', 'screenroom' ),
					/* translators: 1: videos that did not fit, 2: videos a hand-picked gallery holds */
					'libLeft'       => __( '%1$d did not fit – a hand-picked gallery holds %2$d videos.', 'screenroom' ),
					'libNone'       => __( 'All of them are in it already.', 'screenroom' ),
					'libHidden'     => __( 'Hidden in every gallery.', 'screenroom' ),
					'libShown'      => __( 'Shown again.', 'screenroom' ),
					'libShow'       => __( 'Show again', 'screenroom' ),
					'libHide'       => __( 'Hide everywhere', 'screenroom' ),
					'libRemoved'    => __( 'Removed from the library.', 'screenroom' ),
					'libAll'        => __( 'Select all', 'screenroom' ),
					'libUnpick'     => __( 'Clear selection', 'screenroom' ),
					/* translators: %d: number of videos. */
					'libUsedTitle'  => __( '%d of them are in galleries', 'screenroom' ),
					'libUsedOne'    => __( 'A gallery shows this video', 'screenroom' ),
					/* translators: %s: names of galleries. */
					'libUsedText'   => __( 'They are shown in %s.', 'screenroom' ),
					'libUsedHow'    => __( 'As long as a gallery shows them, they stay on this list. To remove them, take them out of the gallery first – or hide them everywhere.', 'screenroom' ),
					/* translators: %d: number of videos. */
					'libRemoveRest' => __( 'Remove the other %d', 'screenroom' ),
					'okay'          => __( 'Okay', 'screenroom' ),
					'libPickTo'     => __( 'Add to which gallery?', 'screenroom' ),
					'libInGals'     => __( 'Galleries', 'screenroom' ),
					/* translators: 1: galleries the video is in, 2: all galleries in the list */
					'libInOf'       => __( 'In %1$d of %2$d', 'screenroom' ),
					'libOutAll'     => __( 'Take out of all', 'screenroom' ),
					'libCountOne'   => __( '1 video', 'screenroom' ),
					'libFindGal'    => __( 'Search galleries', 'screenroom' ),
					/* translators: %d: number of galleries */
					'libOutDone'    => __( 'Taken out of %d galleries.', 'screenroom' ),
					'libInNone'     => __( 'In no gallery', 'screenroom' ),
					/* translators: %d: number of galleries */
					'libInN'        => __( 'In %d galleries', 'screenroom' ),
					'libFromSrc'    => __( 'from its source', 'screenroom' ),
					'libOpenGal'    => __( 'Open in the studio', 'screenroom' ),
					/* translators: %s: name of the gallery */
					'libTakenOut'   => __( 'Taken out of “%s”.', 'screenroom' ),
					'libNoOwn'      => __( 'Videos go into galleries with “Own selection”. You have none yet – make one with “New gallery”.', 'screenroom' ),
					/* translators: %d: number of videos. */
					'libCount'      => __( '%d videos', 'screenroom' ),
					'libSearch'     => __( 'Search your videos', 'screenroom' ),
					'libEmpty'      => __( 'No videos in the library yet.', 'screenroom' ),
					/* translators: 1: number of galleries in the file, 2: how many of them replace a gallery here. */
					'importFound'   => __( 'Galleries in the file: %1$d. Of these, %2$d replace a gallery with the same shortcode here.', 'screenroom' ),
					'importBad'     => __( 'This is not an export of Screenroom.', 'screenroom' ),
					/* translators: 1: galleries added, 2: galleries replaced. */
					'importDone'    => __( 'Imported: %1$d new, %2$d replaced.', 'screenroom' ),
				),
			)
		);
	}

	/**
	 * Data for the block editor.
	 */
	public static function block_data() {
		$galleries = array();
		foreach ( Devenzi_Video_Settings::galleries() as $slug => $g ) {
			$galleries[] = array(
				'slug' => $slug,
				'name' => $g['name'] ? $g['name'] : $slug,
			);
		}
		wp_add_inline_script(
			'screenroom-videos-editor-script',
			'window.devenziVideoBlockData = ' . wp_json_encode(
				array(
					'galleries' => $galleries,
					'aliases'   => (object) Devenzi_Video_Settings::aliases(),
					'adminUrl'  => current_user_can( self::cap() ) ? self::url() : '',
					'studio'    => current_user_can( self::cap() ) ? add_query_arg( 'page', self::STUDIO, admin_url( 'admin.php' ) ) : '',
				)
			) . ';',
			'before'
		);
		wp_set_script_translations( 'screenroom-videos-editor-script', 'screenroom', DEVENZI_VIDEO_DIR . 'languages' );
	}

	/**
	 * Capability required to edit galleries; editors can be allowed in the settings.
	 *
	 * @return string Capability.
	 */
	public static function cap() {
		return Devenzi_Video_Settings::general()['editors'] ? 'edit_others_posts' : self::CAP;
	}

	/**
	 * Tab sort order; the tens digit is the nav group. Unknown tabs get 15.
	 *
	 * @return int[]
	 */
	private static function tab_groups() {
		return array(
			'overview'   => 10,
			'galleries'  => 11,
			'videos'     => 12,
			'stats'      => 13,
			'appearance' => 20,
			'privacy'    => 21,
			'settings'   => 22,
			'help'       => 30,
			'pro'        => 39,
		);
	}

	/**
	 * Colours this person picked with the colour field, newest first.
	 *
	 * @return string[]
	 */
	public static function my_colors() {
		$colors = get_user_meta( get_current_user_id(), 'devenzi_video_colors', true );
		return array_values( array_filter( array_map( 'sanitize_hex_color', is_array( $colors ) ? $colors : array() ) ) );
	}

	/**
	 * Colors and gradients this person used for a part, newest first: the single colors picked before included.
	 *
	 * @return string[] Fills.
	 */
	public static function my_fills() {
		$fills = get_user_meta( get_current_user_id(), 'devenzi_video_fills', true );
		$fills = array_filter( array_map( array( 'Devenzi_Video_Settings', 'sanitize_fill' ), is_array( $fills ) ? $fills : array() ) );
		return array_slice( array_values( array_unique( array_merge( $fills, self::my_colors() ) ) ), 0, 12 );
	}

	/**
	 * Whether the current user wants a confirmation before deleting a gallery.
	 *
	 * @return bool
	 */
	public static function confirm_delete() {
		return 'no' !== get_user_meta( get_current_user_id(), 'devenzi_video_confirm_delete', true );
	}

	/**
	 * Renders the admin page.
	 */
	public static function page() {
		if ( ! current_user_can( self::cap() ) ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only navigation parameters.
		$tab    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview';
		$notice = isset( $_GET['notice'] ) ? sanitize_key( wp_unslash( $_GET['notice'] ) ) : '';
		// phpcs:enable

		if ( 'status' === $tab ) {
			$tab = 'help';
		}
		$tabs = array(
			'overview'   => array( __( 'Overview', 'screenroom' ), 'home' ),
			'galleries'  => array( __( 'Galleries', 'screenroom' ), 'grid' ),
			'videos'     => array( __( 'Videos', 'screenroom' ), 'play' ),
			'appearance' => array( __( 'Design', 'screenroom' ), 'palette' ),
			'privacy'    => array( __( 'Privacy', 'screenroom' ), 'shield' ),
			'settings'   => array( __( 'Settings', 'screenroom' ), 'gear' ),
			'pro'        => array( __( 'Pro', 'screenroom' ), 'star' ),
			'help'       => array( __( 'Help & status', 'screenroom' ), 'help' ),
		);

		if ( ! current_user_can( self::CAP ) ) {
			unset( $tabs['appearance'], $tabs['privacy'], $tabs['pro'] );
		}
		/**
		 * Filters the admin tabs. Extra tabs render via the "devenzi_video_admin_tab_{key}" action.
		 *
		 * @param array $tabs [ key => [ label, icon ] ].
		 */
		$tabs = (array) apply_filters( 'devenzi_video_admin_tabs', $tabs );
		// Sort by group; tabs within a group keep their relative order.
		$groups = self::tab_groups();
		$keys   = array_keys( $tabs );
		usort(
			$keys,
			static function ( $a, $b ) use ( $groups, $keys ) {
				$ra = isset( $groups[ $a ] ) ? $groups[ $a ] : 15;
				$rb = isset( $groups[ $b ] ) ? $groups[ $b ] : 15;
				return $ra === $rb ? array_search( $a, $keys, true ) - array_search( $b, $keys, true ) : $ra - $rb;
			}
		);
		$tabs = array_replace( array_flip( $keys ), $tabs );
		if ( ! isset( $tabs[ $tab ] ) ) {
			$tab = 'overview';
		}
		?>
		<div class="wrap vsfy-admin">
			<h1 class="screen-reader-text"><?php esc_html_e( 'Screenroom', 'screenroom' ); ?></h1>
			<header class="vsfya-head">
				<span class="vsfya-logo" aria-hidden="true"><img src="<?php echo esc_url( DEVENZI_VIDEO_URL . 'assets/img/screenroom.svg' ); ?>" alt="" width="42" height="42"></span>
				<div>
					<p class="vsfya-head-title"><?php esc_html_e( 'Screenroom', 'screenroom' ); ?></p>
					<p class="vsfya-head-sub"><?php esc_html_e( 'Beautiful video galleries – fast and privacy-friendly', 'screenroom' ); ?></p>
				</div>
				<span class="vsfya-spacer"></span>
				<a class="vsfya-new" href="<?php echo esc_url( self::studio_url( '' ) ); ?>"><span class="vsfya-new-plus"><?php self::the_icon( 'plus' ); ?></span><span class="vsfya-new-text"><?php esc_html_e( 'New gallery', 'screenroom' ); ?></span></a>
			</header>

			<?php
			// The tabs stand in areas, each under a quiet heading: Overview alone, then what you have (content), how it
			// looks and behaves, help, and Pro under "Extras" – a tab like the others, marked only by a gold star and line.
			$areas = array(
				1 => '',
				2 => __( 'Content', 'screenroom' ),
				3 => __( 'Look & rules', 'screenroom' ),
				4 => __( 'Support', 'screenroom' ),
				9 => __( 'Extras', 'screenroom' ),
			);
			$area_of = static function ( $key ) use ( $groups ) {
				$g = isset( $groups[ $key ] ) ? $groups[ $key ] : 15;
				if ( 'pro' === $key ) {
					return 9;
				}
				return min( 4, intdiv( $g, 10 ) + 1 );
			};
			ob_start();
			$open = 0;
			// One line that scrolls sideways (wipe, wheel or the arrows admin.js adds) instead of wrapping.
			echo '<span class="vsfya-nav-scroll" data-vsfy-navscroll>';
			foreach ( $tabs as $key => $info ) {
				$area = $area_of( $key );
				if ( $area !== $open ) {
					if ( $open ) {
						echo '</span></span>';
					}
					$open = $area;
					echo '<span class="vsfya-nav-area' . ( 9 === $area ? ' is-pro' : '' ) . '">';
					echo '' !== $areas[ $area ] ? '<small class="vsfya-nav-label" aria-hidden="true">' . esc_html( $areas[ $area ] ) . '</small>' : '';
					echo '<span class="vsfya-nav-row">';
				}
				printf(
					'<a href="%1$s" class="%2$s"%3$s>%4$s%5$s</a>',
					esc_url( self::url( $key ) ),
					esc_attr( trim( ( $tab === $key ? 'is-active' : '' ) . ( 'pro' === $key ? ' is-pro' : '' ) ) ),
					$tab === $key ? ' aria-current="page"' : '',
					self::icon( $info[1] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG markup.
					esc_html( $info[0] )
				);
			}
			if ( $open ) {
				echo '</span></span>';
			}
			echo '</span>';
			?>
			<?php $links = ob_get_clean(); ?>
			<?php // Compact sticky nav; admin.js reveals it once the tab bar scrolls out of view. ?>
			<div class="vsfya-stickybar-wrap"><div class="vsfya-stickybar" data-vsfy-stickybar inert>
				<span class="vsfya-logo" aria-hidden="true"><img src="<?php echo esc_url( DEVENZI_VIDEO_URL . 'assets/img/screenroom.svg' ); ?>" alt="" width="42" height="42"></span>
				<strong><?php esc_html_e( 'Screenroom', 'screenroom' ); ?></strong>
				<nav class="vsfya-nav" aria-label="<?php esc_attr_e( 'Sections', 'screenroom' ); ?>"><?php echo $links; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above, escaped there. ?></nav>
				<a class="vsfya-new" href="<?php echo esc_url( self::studio_url( '' ) ); ?>"><span class="vsfya-new-plus"><?php self::the_icon( 'plus' ); ?></span><span class="vsfya-new-text"><?php esc_html_e( 'New gallery', 'screenroom' ); ?></span></a>
			</div></div>
			<?php // The tab bar and the tab head share one box. ?>
			<?php $head = self::head_for( $tab ); ?>
			<div class="vsfya-headbox<?php echo $head ? ' has-head' : ''; ?>">
				<nav class="vsfya-nav" aria-label="<?php esc_attr_e( 'Sections', 'screenroom' ); ?>" data-vsfy-tabbar><?php echo $links; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above, escaped there. ?></nav>
				<?php
				if ( $head ) {
					call_user_func_array( array( __CLASS__, 'tab_head' ), $head );
				}
				?>
			</div>

			<?php self::notices( $notice ); ?>

			<div class="vsfya-content">
				<?php
				switch ( $tab ) {
					case 'appearance':
						self::tab_appearance();
						break;
					case 'privacy':
						self::tab_privacy();
						break;
					case 'help':
						self::tab_help();
						break;
					case 'settings':
						self::tab_settings();
						break;
					case 'overview':
						self::tab_overview();
						break;
					case 'galleries':
						self::tab_galleries();
						break;
					case 'videos':
						self::tab_library();
						break;
					case 'pro':
						if ( has_action( 'devenzi_video_admin_tab_pro' ) ) {
							do_action( 'devenzi_video_admin_tab_pro' );
						} else {
							self::tab_upgrade();
						}
						break;
					default:
						do_action( 'devenzi_video_admin_tab_' . $tab );
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Result notices.
	 *
	 * @param string $notice Notice key.
	 */
	private static function notices( $notice ) {
		$messages = array(
			'saved'     => __( 'Gallery saved.', 'screenroom' ),
			'deleted'   => __( 'Gallery deleted.', 'screenroom' ),
			'copied'    => __( 'Gallery duplicated – the copy has its own shortcode.', 'screenroom' ),
			'refreshed' => __( 'Videos and thumbnails have been refreshed.', 'screenroom' ),
		);

		if ( 'unresolved' === $notice ) {
			$text = get_transient( 'devenzi_video_notice_' . get_current_user_id() );
			delete_transient( 'devenzi_video_notice_' . get_current_user_id() );
			self::flash( $text ? $text : __( 'Saved, but the source could not be found.', 'screenroom' ), 'warn' );
		} elseif ( isset( $messages[ $notice ] ) ) {
			self::flash( $messages[ $notice ], 'ok' );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Set by options.php after saving.
		if ( isset( $_GET['settings-updated'] ) ) {
			self::flash( __( 'Settings saved.', 'screenroom' ), 'ok' );
		}
	}

	/**
	 * Prints a notice; admin.js turns successes into toasts, warnings and errors stay inline.
	 *
	 * @param string $text Text.
	 * @param string $kind ok|warn|bad.
	 */
	public static function flash( $text, $kind = 'ok' ) {
		printf( '<p class="vsfya-flash is-%s" role="%s" data-vsfy-flash>', esc_attr( $kind ), 'ok' === $kind ? 'status' : 'alert' );
		self::the_icon( 'ok' === $kind ? 'check' : 'warn' );
		echo '<span>' . esc_html( $text ) . '</span></p>';
	}
}
