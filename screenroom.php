<?php
/**
 * Plugin Name:       Screenroom – YouTube Gallery & Video Slider for Channels, Playlists & Shorts
 * Plugin URI:        https://devenzi.com/screenroom.html
 * Description:       Fast, privacy-friendly sliders and galleries for YouTube videos. Show the latest videos of a YouTube channel or playlist automatically, or any list of YouTube videos. No API key, no slowdown on page load, no connection to YouTube before the visitor clicks play.
 * Version:           2.10.10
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

define( 'DEVENZI_VIDEO_VERSION', '2.10.10' );
define( 'DEVENZI_VIDEO_FILE', __FILE__ );
define( 'DEVENZI_VIDEO_DIR', plugin_dir_path( __FILE__ ) );
define( 'DEVENZI_VIDEO_URL', plugin_dir_url( __FILE__ ) );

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

Devenzi_Video_Plugin::init();
Devenzi_Video_Feedback::init();
