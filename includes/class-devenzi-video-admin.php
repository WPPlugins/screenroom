<?php
/**
 * Admin area: own menu with galleries, design, privacy and help.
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
	const STUDIO    = 'devenzi-video-studio'; // The gallery editor, full screen (trait Studio).
	const CAP       = 'manage_options'; // Design, privacy and settings; galleries: cap().
	const USAGE_KEY = 'devenzi_video_usage_index'; // [ post id => [ gallery slugs ] ], kept up to date per post.

	/* Seconds a save may spend on the first thumbnails of its gallery (trait Actions, store_gallery()). */
	const SAVE_BUDGET = 6;

	// Asking for a review (trait Review): [ first_seen, state ''|'later'|'done', later_until ] in one option; the card
	// comes 7 days after a gallery was first seen on a published page, "Maybe later" hides it for 30 days.
	const REVIEW_KEY   = 'devenzi_video_review';
	const REVIEW_WAIT  = 7 * DAY_IN_SECONDS;
	const REVIEW_LATER = 30 * DAY_IN_SECONDS;
	const REVIEW_URL   = 'https://wordpress.org/support/plugin/screenroom/reviews/#new-post';
	const SUPPORT_URL  = 'https://wordpress.org/support/plugin/screenroom/';

	/**
	 * Post statuses whose posts count as "used on".
	 */
	const USAGE_STATUSES = array( 'publish', 'draft', 'pending', 'private', 'future' );

	/* Upgrade page: price per year for one website (14-day money-back guarantee); the link goes to the pricing on devenzi.com. */
	const PRO_URL   = 'https://devenzi.com/screenroom.html#pricing';
	const PRO_PRICE = '49 €';
	/* The free trial of the Pro plan in the Freemius checkout (product 43571, plan 76643); the plan sets its length, so no text names a number of days. */
	const TRIAL_URL = 'https://checkout.freemius.com/product/43571/plan/76643/?trial=true';

	/**
	 * Registers admin hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_menu', array( __CLASS__, 'studio_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'studio_route' ), 5 );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'enqueue_block_editor_assets', array( __CLASS__, 'block_data' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_action( 'admin_post_devenzi_video_save_gallery', array( __CLASS__, 'save_gallery' ) );
		add_action( 'admin_post_devenzi_video_delete_gallery', array( __CLASS__, 'delete_gallery' ) );
		add_action( 'admin_post_devenzi_video_refresh', array( __CLASS__, 'refresh' ) );
		add_action( 'admin_post_devenzi_video_export', array( __CLASS__, 'export' ) );
		add_action( 'admin_post_devenzi_video_review', array( __CLASS__, 'review_action' ) );
		add_action( 'rest_api_init', array( __CLASS__, 'review_rest' ) );
		// A new interval for the refresh takes effect right away.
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
		wp_enqueue_style( 'devenzi-video-admin', DEVENZI_VIDEO_URL . 'assets/css/admin.css', array(), DEVENZI_VIDEO_VERSION );
		wp_enqueue_script( 'devenzi-video-admin', DEVENZI_VIDEO_URL . 'assets/js/admin.js', array( 'devenzi-video-frontend' ), DEVENZI_VIDEO_VERSION, true );
		wp_localize_script(
			'devenzi-video-admin',
			'devenziVideoAdmin',
			array(
				'previewUrl'    => rest_url( 'devenzi-video/v1/preview' ),
				'restUrl'       => rest_url( 'devenzi-video/v1/' ),
				'listUrl'       => self::url(),
				// Ask before deleting a gallery – until the person ticks "Don't ask again".
				'confirmDelete' => self::confirm_delete(),
				'nonce'         => wp_create_nonce( 'wp_rest' ),
				// WordPress' own way to a fresh REST nonce, for a tab open longer than the nonce lives.
				'nonceUrl'      => admin_url( 'admin-ajax.php?action=rest-nonce' ),
				'presets'       => Devenzi_Video_Settings::presets(),
				'i18n'          => array(
					'loading'       => __( 'Loading preview…', 'screenroom' ),
					'error'         => __( 'The preview could not be loaded.', 'screenroom' ),
					'copied'        => __( 'Copied!', 'screenroom' ),
					'diagSelect'    => __( 'Selected – press Ctrl+C (⌘+C on a Mac) to copy.', 'screenroom' ),
					'leave'         => __( 'You have unsaved changes. Leave anyway?', 'screenroom' ),
					'savedShort'    => __( 'Saved.', 'screenroom' ),
					'gallerySaved'  => __( 'Gallery saved.', 'screenroom' ),
					'deleted'       => __( 'Gallery deleted.', 'screenroom' ),
					'undo'          => __( 'Undo', 'screenroom' ),
					'saveError'     => __( 'Could not save. Please try again.', 'screenroom' ),
					'stateSaved'    => __( 'All changes saved', 'screenroom' ),
					'stateDirty'    => __( 'Unsaved changes', 'screenroom' ),
					'stateSaving'   => __( 'Saving…', 'screenroom' ),
					'stateNew'      => __( 'Saved as soon as videos are found', 'screenroom' ),
					'stateError'    => __( 'Not saved – trying again with the next change', 'screenroom' ),
					/* translators: %s: the lines of the "Video links" field that are no YouTube video, separated by commas. */
					'badLinks'      => __( 'Left out – not a YouTube video link: %s', 'screenroom' ),
					/* translators: %s: name of the gallery. */
					'askDelete'     => __( 'Delete “%s”?', 'screenroom' ),
					'askDeleteText' => __( 'Pages that show it will show nothing. You can bring it back for an hour.', 'screenroom' ),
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
					'warnTitle'     => __( 'Nothing to show yet', 'screenroom' ),
					/* translators: %s: a word of the filter. */
					'removeWord'    => __( 'Remove “%s”', 'screenroom' ),
					'addWord'       => __( 'Type a word, press Enter', 'screenroom' ),
					/* translators: 1: number of videos, 2: name of the gallery. */
					'libAdded'      => __( '%1$d added to “%2$s”.', 'screenroom' ),
					'libNone'       => __( 'All of them are in it already.', 'screenroom' ),
					'libHidden'     => __( 'Hidden in every gallery.', 'screenroom' ),
					'libShown'      => __( 'Shown again.', 'screenroom' ),
					'libShow'       => __( 'Show again', 'screenroom' ),
					'libHide'       => __( 'Hide everywhere', 'screenroom' ),
					'libRemoved'    => __( 'Removed from the library.', 'screenroom' ),
					'libPickTo'     => __( 'Add to which gallery?', 'screenroom' ),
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
					'adminUrl'  => current_user_can( self::cap() ) ? self::url() : '',
					// The studio, opened by the block as a layer over the editor.
					'studio'    => current_user_can( self::cap() ) ? add_query_arg( 'page', self::STUDIO, admin_url( 'admin.php' ) ) : '',
				)
			) . ';',
			'before'
		);
		wp_set_script_translations( 'screenroom-videos-editor-script', 'screenroom', DEVENZI_VIDEO_DIR . 'languages' );
	}

	/**
	 * Who may edit galleries: administrators, or also editors (tab "Settings").
	 *
	 * @return string Capability.
	 */
	public static function cap() {
		return Devenzi_Video_Settings::general()['editors'] ? 'edit_others_posts' : self::CAP;
	}

	/**
	 * The place of each tab; the tens are its group: 1x your work, 2x settings, 3x help and Pro (always last).
	 * Unknown tabs join the work.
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
	 * Whether the person wants a question before a gallery is deleted (on until they tick "Don't ask again").
	 *
	 * @return bool
	 */
	public static function confirm_delete() {
		return 'no' !== get_user_meta( get_current_user_id(), 'devenzi_video_confirm_delete', true );
	}

	/*
	 * ---------- Page ----------
	 */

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

		/**
		 * Admin tabs: [ key => [ label, icon ] ]. Extra tabs render via the "devenzi_video_admin_tab_{key}" action.
		 *
		 * @param array $tabs Tabs.
		 */
		// Editors who may edit galleries: no design, privacy or Pro (those stay with administrators).
		if ( ! current_user_can( self::CAP ) ) {
			unset( $tabs['appearance'], $tabs['privacy'], $tabs['pro'] );
		}
		$tabs = (array) apply_filters( 'devenzi_video_admin_tabs', $tabs );
		// Always the same order, in groups: your work, the settings, help and Pro (a short line between groups).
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
				<span class="vsfya-logo" aria-hidden="true"><svg viewBox="0 0 26 26"><rect x="3" y="6" width="20" height="14" rx="3.5" fill="#3d5bb0"/><circle cx="13" cy="13" r="4.6" fill="#ffb84d"/><path d="M11.6 10.8 L15.4 13 L11.6 15.2 Z" fill="#14161f"/></svg></span>
				<div>
					<p class="vsfya-head-title"><?php esc_html_e( 'Screenroom', 'screenroom' ); ?></p>
					<p class="vsfya-head-sub"><?php esc_html_e( 'Beautiful video galleries – fast and privacy-friendly', 'screenroom' ); ?></p>
				</div>
				<span class="vsfya-spacer"></span>
				<a class="vsfya-new" href="<?php echo esc_url( self::studio_url( '' ) ); ?>"><span class="vsfya-new-plus"><?php self::the_icon( 'plus' ); ?></span><span class="vsfya-new-text"><?php esc_html_e( 'New gallery', 'screenroom' ); ?></span></a>
			</header>

			<?php ob_start(); ?>
				<?php $group = 0; ?>
				<?php foreach ( $tabs as $key => $info ) : ?>
					<?php
					$in = intdiv( isset( $groups[ $key ] ) ? $groups[ $key ] : 15, 10 );
					if ( $group && $in !== $group ) {
						echo '<span class="vsfya-nav-sep" aria-hidden="true"></span>';
					}
					$group = $in;
					?>
					<a href="<?php echo esc_url( self::url( $key ) ); ?>" class="<?php echo $tab === $key ? 'is-active' : ''; ?>"<?php echo $tab === $key ? ' aria-current="page"' : ''; ?>><?php self::the_icon( $info[1] ); ?><?php echo esc_html( $info[0] ); ?></a>
				<?php endforeach; ?>
			<?php $links = ob_get_clean(); ?>
			<?php // While the page scrolls, a slim bar keeps the app and the tabs at hand (admin.js shows it once the tab bar has left the screen); the wrapper takes no room. ?>
			<div class="vsfya-stickybar-wrap"><div class="vsfya-stickybar" data-vsfy-stickybar inert>
				<span class="vsfya-logo" aria-hidden="true"><svg viewBox="0 0 26 26"><rect x="3" y="6" width="20" height="14" rx="3.5" fill="#3d5bb0"/><circle cx="13" cy="13" r="4.6" fill="#ffb84d"/><path d="M11.6 10.8 L15.4 13 L11.6 15.2 Z" fill="#14161f"/></svg></span>
				<strong><?php esc_html_e( 'Screenroom', 'screenroom' ); ?></strong>
				<nav class="vsfya-nav" aria-label="<?php esc_attr_e( 'Sections', 'screenroom' ); ?>"><?php echo $links; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built above, escaped there. ?></nav>
				<a class="vsfya-new" href="<?php echo esc_url( self::studio_url( '' ) ); ?>"><span class="vsfya-new-plus"><?php self::the_icon( 'plus' ); ?></span><span class="vsfya-new-text"><?php esc_html_e( 'New gallery', 'screenroom' ); ?></span></a>
			</div></div>
			<?php // The tab bar and the head of the tab form one box: where you are, how things stand, where to start. ?>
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
	 * A notice in the plugin's own look. A success shows as a toast (admin.js), a warning or error stays on the page.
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
