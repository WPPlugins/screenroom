<?php
/**
 * Plugin Name:       Screenroom – YouTube Gallery & Video Slider for Channels, Playlists & Shorts
 * Plugin URI:        https://devenzi.com/screenroom.html
 * Description:       Fast, privacy-friendly sliders and galleries for YouTube videos. Show the latest videos of a YouTube channel or playlist automatically, or any list of YouTube videos. No API key, no slowdown on page load, no connection to YouTube before the visitor clicks play.
 * Version:           2.12.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Devenzi
 * Author URI:        https://devenzi.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       screenroom
 * Domain Path:       /languages
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

// Free and Pro active together would redeclare the same classes; stand down until one is deactivated.
if ( defined( 'DEVENZI_VIDEO_VERSION' ) ) {
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-warning"><p>' . esc_html__( 'Screenroom is active twice (the free and the Pro version). Please deactivate one of them – your galleries stay.', 'screenroom' ) . '</p></div>';
		}
	);
	return;
}

define( 'DEVENZI_VIDEO_VERSION', '2.12.0' );
define( 'DEVENZI_VIDEO_FILE', __FILE__ );
define( 'DEVENZI_VIDEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'DEVENZI_VIDEO_URL', plugin_dir_url( __FILE__ ) );

// The Devenzi helper (helfer/, a copy of the shared package): announces itself first, the newest copy of all
// Devenzi plugins loads at plugins_loaded. Needs WordPress 6.9; below that it stays off. Not released yet: on only
// where the site asks for it with define( 'SCREENROOM_HELFER', true ); bin/build.sh leaves helfer/ out of the ZIPs.
$devenzi_video_helfer = defined( 'SCREENROOM_HELFER' ) && SCREENROOM_HELFER && file_exists( DEVENZI_VIDEO_DIR . 'helfer/helfer.php' );
if ( $devenzi_video_helfer ) {
	require_once DEVENZI_VIDEO_DIR . 'helfer/helfer.php';
}
require_once DEVENZI_VIDEO_DIR . 'includes/class-devenzi-video-settings.php';
require_once DEVENZI_VIDEO_DIR . 'includes/class-devenzi-video-feed.php';
require_once DEVENZI_VIDEO_DIR . 'includes/class-devenzi-video-thumbs.php';
require_once DEVENZI_VIDEO_DIR . 'includes/class-devenzi-video-sources.php';
require_once DEVENZI_VIDEO_DIR . 'includes/class-devenzi-video-purge.php';
require_once DEVENZI_VIDEO_DIR . 'includes/class-devenzi-video-library.php';
require_once DEVENZI_VIDEO_DIR . 'includes/class-devenzi-video-render.php';
require_once DEVENZI_VIDEO_DIR . 'includes/class-devenzi-video-migration.php';
require_once DEVENZI_VIDEO_DIR . 'includes/class-devenzi-video-import.php';
require_once DEVENZI_VIDEO_DIR . 'includes/class-devenzi-video-plugin.php';
// Not admin-only: also registers the REST preview and block editor data.
require_once DEVENZI_VIDEO_DIR . 'includes/class-devenzi-video-admin.php';
// The question when deactivating (free only; Pro has Freemius). Registers a REST route, so not admin-only either.
require_once DEVENZI_VIDEO_DIR . 'includes/class-devenzi-video-feedback.php';
if ( $devenzi_video_helfer ) {
	require_once DEVENZI_VIDEO_DIR . 'includes/class-devenzi-video-helfer.php';
}

Devenzi_Video_Plugin::init();
Devenzi_Video_Feedback::init();
if ( $devenzi_video_helfer ) {
	Devenzi_Video_Helfer::init();
}
unset( $devenzi_video_helfer );
