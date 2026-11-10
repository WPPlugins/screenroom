<?php
/**
 * Runs when the free version is deleted in the plugin list (Pro has no uninstall.php: it cleans up through
 * Freemius, after its uninstall feedback).
 *
 * @package Screenroom
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// The other copy (Pro) is active and loaded: the galleries, settings and schedules are its own now.
if ( defined( 'DEVENZI_VIDEO_VERSION' ) ) {
	return;
}

require_once __DIR__ . '/includes/cleanup.php';
devenzi_video_cleanup_all();
