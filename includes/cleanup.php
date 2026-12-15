<?php
/**
 * Uninstall cleanup shared by the free uninstall.php and Pro's Freemius after_uninstall hook.
 *
 * Schedules and transients always go. User data is kept unless the "remove" setting is on, so switching
 * from free to Pro loses nothing.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * What the Devenzi helper keeps (learned phrases, open questions, a lock) – unless another active
 * Devenzi plugin still brings the helper along.
 */
function devenzi_video_cleanup_helfer() {
	$own     = basename( dirname( __DIR__ ) );
	$plugins = array_merge( (array) get_option( 'active_plugins', array() ), array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
	foreach ( $plugins as $plugin ) {
		$dir = dirname( (string) $plugin );
		if ( '.' !== $dir && $own !== $dir && file_exists( WP_PLUGIN_DIR . '/' . $dir . '/helfer/helfer.php' ) ) {
			return;
		}
	}
	foreach ( array( 'devenzi_helfer_gelernt', 'devenzi_helfer_offen', 'devenzi_helfer_sperre' ) as $option ) {
		delete_option( $option );
	}
}

/**
 * Cleans up the current site.
 *
 * @return bool Whether galleries and settings were removed.
 */
function devenzi_video_cleanup() {
	wp_clear_scheduled_hook( 'devenzi_video_refresh' );
	wp_clear_scheduled_hook( 'devenzi_video_refresh_soon' );
	wp_clear_scheduled_hook( 'devenzi_video_refresh_retry' );
	wp_clear_scheduled_hook( 'devenzi_video_live_check' );
	wp_clear_scheduled_hook( 'devenzi_video_thumbs' );
	delete_option( 'devenzi_video_thumb_fails' );
	delete_option( 'devenzi_video_thumb_unused' );
	delete_option( 'devenzi_video_thumb_tags' );
	delete_transient( 'devenzi_video_cron_nudge' );
	delete_transient( 'devenzi_video_referrer' );
	delete_transient( 'devenzi_video_loopback' );
	delete_transient( 'devenzi_video_usage' );
	delete_option( 'devenzi_video_usage_index' );
	// Pro: which post contains which video (rebuilt when needed).
	delete_option( 'devenzi_video_pro_post_index' );
	delete_transient( 'devenzi_video_pro_post_index_lock' );
	// Hour-long marks of a playlist whose channel could not be read yet (one per playlist), and what a channel has
	// besides the chosen kind (videos or Shorts, for the step-by-step guide).
	global $wpdb;
	$marks = array();
	foreach ( array( 'devenzi_video_channel_tried_', 'devenzi_video_kinds_' ) as $prefix ) {
		$marks = array_merge( $marks, $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM $wpdb->options WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_' . $prefix ) . '%', $wpdb->esc_like( '_transient_timeout_' . $prefix ) . '%' ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- this plugin's transients.
	}
	foreach ( $marks as $mark ) {
		delete_option( $mark );
	}

	devenzi_video_cleanup_helfer();

	$general = (array) get_option( 'devenzi_video_general', array() );
	$privacy = (array) get_option( 'devenzi_video_privacy', array() );
	$remove  = isset( $general['remove'] ) ? ! empty( $general['remove'] ) : ! empty( $privacy['remove'] );
	if ( ! $remove ) {
		return false;
	}

	$options = array(
		'devenzi_video_galleries',
		'devenzi_video_trash',
		'devenzi_video_appearance',
		'devenzi_video_privacy',
		'devenzi_video_feeds',
		'devenzi_video_handles',
		'devenzi_video_video_meta',
		'devenzi_video_adhoc',
		'devenzi_video_legacy_shortcodes',
		'devenzi_video_db_version',
		'devenzi_video_panel_note',
		'devenzi_video_renamed',
		'devenzi_video_screenroom',
		'devenzi_video_list_desc',
		'devenzi_video_singles',
		'devenzi_video_singles_on_top',
		'devenzi_video_imported',
		'devenzi_video_refresh_lock',
		'devenzi_video_old_shortcode',
		'devenzi_video_last_refresh',
		'devenzi_video_retry',
		'devenzi_video_general',
		'devenzi_video_gallery_aliases',
		'devenzi_video_library',
		'devenzi_video_hidden',
		'devenzi_video_review',
		// Pro.
		'devenzi_video_pro_api_key',
		'devenzi_video_pro_playlists',
		'devenzi_video_pro_api_cache',
		'devenzi_video_pro_live',
		'devenzi_video_pro_stats',
		'devenzi_video_pro_stats_db',
		'devenzi_video_paid',
		'devenzi_video_pages', // Video pages themselves are posts: they stay, as the site's own content.
		'devenzi_video_pages_map',
		'devenzi_video_pages_flush',
	);
	foreach ( $options as $option ) {
		delete_option( $option );
	}
	// User meta is network-wide; deleting it from one site would affect the others.
	if ( ! is_multisite() ) {
		delete_metadata( 'user', 0, 'devenzi_video_confirm_delete', '', true );
		delete_metadata( 'user', 0, 'devenzi_video_all_options', '', true );
		delete_metadata( 'user', 0, 'devenzi_video_trial_notice', '', true );
		delete_metadata( 'user', 0, 'devenzi_video_fills', '', true );
		delete_metadata( 'user', 0, 'devenzi_video_colors', '', true );
	}

	global $wpdb;
	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Drops the plugin's own stats tables.
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'devenzi_video_stats' ) );
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $wpdb->prefix . 'devenzi_video_clicks' ) );
	// phpcs:enable

	$uploads = wp_upload_dir( null, false );
	$dir     = trailingslashit( $uploads['basedir'] ) . 'vsfy-thumbs';
	global $wp_filesystem;
	require_once ABSPATH . 'wp-admin/includes/file.php';
	if ( WP_Filesystem() && $wp_filesystem && $wp_filesystem->is_dir( $dir ) ) {
		$wp_filesystem->delete( $dir, true );
	} elseif ( is_dir( $dir ) ) {
		// No direct file access (e.g. FTP method): the folder holds only flat .jpg files, so delete them one by one.
		foreach ( (array) glob( $dir . '/*' ) as $file ) {
			wp_delete_file( $file );
		}
		@rmdir( $dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir, WordPress.PHP.NoSilencedErrors.Discouraged -- Empty own folder; WP_Filesystem was not available.
	}
	return true;
}

/**
 * Cleans up the site, or every site of a network (each honours its own "remove" setting).
 */
function devenzi_video_cleanup_all() {
	if ( ! is_multisite() ) {
		devenzi_video_cleanup();
		return;
	}
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $site ) {
		switch_to_blog( $site );
		devenzi_video_cleanup();
		restore_current_blog();
	}
}
