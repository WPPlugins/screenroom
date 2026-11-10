<?php
/**
 * Uninstall handler for the free version; Pro cleans up through Freemius' after_uninstall instead.
 *
 * @package Screenroom
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Pro is still active and owns the shared data.
if ( defined( 'DEVENZI_VIDEO_VERSION' ) ) {
	return;
}

require_once __DIR__ . '/includes/cleanup.php';
devenzi_video_cleanup_all();
