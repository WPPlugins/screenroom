<?php
/**
 * Admin: the diagnostics behind "Copy diagnostics" on the help page – plain text for the support forum.
 * Part of Devenzi_Video_Admin – a trait, so the methods keep calling each other with self::.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: diagnostics for the support forum. No personal data, and no address but the site's own: galleries appear
 * by their shortcode name, sources by their kind (no channel or playlist IDs).
 */
trait Devenzi_Video_Admin_Diagnostics {

	/**
	 * The diagnostics as plain text.
	 *
	 * @return string
	 */
	public static function diagnostics() {
		global $wp_version;
		$theme     = wp_get_theme();
		$parent    = $theme->parent();
		$feeds     = Devenzi_Video_Feed::status();
		$stats     = Devenzi_Video_Thumbs::stats();
		$privacy   = Devenzi_Video_Settings::privacy();
		$last      = (int) get_option( 'devenzi_video_last_refresh', 0 );
		$next      = (int) wp_next_scheduled( Devenzi_Video_Plugin::CRON );
		$errors    = count(
			array_filter(
				$feeds,
				function ( $feed ) {
					return ! empty( $feed['error'] );
				}
			)
		);
		$referrer  = Devenzi_Video_Settings::strict_referrer();
		$galleries = Devenzi_Video_Settings::galleries();

		/**
		 * The edition named in the diagnostics ("free", or Pro with its state).
		 *
		 * @param string $edition Edition.
		 */
		$edition = (string) apply_filters( 'devenzi_video_edition', 'free' );

		$lines = array(
			'Screenroom ' . DEVENZI_VIDEO_VERSION . ' (' . $edition . ')',
			'Site: ' . home_url( '/' ),
			'WordPress ' . $wp_version . ' · PHP ' . PHP_VERSION . ' · ' . get_locale() . ( is_multisite() ? ' · multisite' : '' ),
			'Theme: ' . $theme->get( 'Name' ) . ' ' . $theme->get( 'Version' ) . ( $parent ? ' (child of ' . $parent->get( 'Name' ) . ' ' . $parent->get( 'Version' ) . ')' : '' ),
			'Cache / optimisation: ' . self::diag_cache_plugins(),
			'WP-Cron: ' . ( Devenzi_Video_Plugin::cron_disabled() ? 'disabled (DISABLE_WP_CRON)' : 'enabled' ) . ( defined( 'ALTERNATE_WP_CRON' ) && ALTERNATE_WP_CRON ? ' · ALTERNATE_WP_CRON' : '' ) . ' · loopback: ' . self::diag_loopback(),
			'Refresh: ' . Devenzi_Video_Settings::general()['refresh'] . ' · last: ' . ( $last ? gmdate( 'Y-m-d H:i', $last ) . ' UTC (' . human_time_diff( $last ) . ' ago)' : 'never' ) . ' · next: ' . self::diag_next( $next ),
			'Referrer rule: ' . ( '?' === $referrer ? 'could not be checked' : ( $referrer ? $referrer : 'fine' ) ),
			'Privacy: local thumbnails ' . ( $privacy['local_thumbs'] ? 'on' : 'off' ) . ' · consent: ' . $privacy['consent'] . ' · cookie banner: ' . ( Devenzi_Video_Settings::cookie_banner() ? Devenzi_Video_Settings::cookie_banner() : '–' ),
			'Galleries: ' . count( $galleries ) . ' · feeds: ' . count( $feeds ) . ' · feed errors: ' . $errors,
			'Thumbnails: ' . ( $privacy['local_thumbs'] ? $stats['count'] . ' files (' . size_format( $stats['bytes'] ) . ') · pending: ' . Devenzi_Video_Sources::thumbs_pending() . ' · waiting after a failed download: ' . count( (array) get_option( Devenzi_Video_Thumbs::OPT_FAILS, array() ) ) : 'from YouTube (local copies off)' ),
		);

		if ( $galleries ) {
			$lines[] = '';
			$lines[] = 'Galleries (shortcode name: source, layout – feed):';
			foreach ( $galleries as $slug => $g ) {
				$lines[] = '- ' . $slug . ': ' . self::diag_gallery( Devenzi_Video_Settings::as_shown( $g ), $feeds );
			}
		}

		/**
		 * Lines of the diagnostics (plain text, no personal data).
		 *
		 * @param string[] $lines Lines.
		 */
		return implode( "\n", (array) apply_filters( 'devenzi_video_diagnostics', $lines ) );
	}

	/**
	 * Active cache and optimisation plugins, with version.
	 *
	 * @return string
	 */
	private static function diag_cache_plugins() {
		// Cache and optimisation plugins that change what a page shows, or when.
		$known = array(
			'wp-rocket'                => 'WP Rocket',
			'litespeed-cache'          => 'LiteSpeed Cache',
			'w3-total-cache'           => 'W3 Total Cache',
			'wp-super-cache'           => 'WP Super Cache',
			'sg-cachepress'            => 'SiteGround Optimizer',
			'wp-fastest-cache'         => 'WP Fastest Cache',
			'cache-enabler'            => 'Cache Enabler',
			'breeze'                   => 'Breeze',
			'hummingbird-performance'  => 'Hummingbird',
			'wp-optimize'              => 'WP-Optimize',
			'comet-cache'              => 'Comet Cache',
			'nitropack'                => 'NitroPack',
			'flying-press'             => 'FlyingPress',
			'swift-performance'        => 'Swift Performance',
			'jetpack-boost'            => 'Jetpack Boost',
			'wp-cloudflare-page-cache' => 'Super Page Cache',
			'cloudflare'               => 'Cloudflare',
			'autoptimize'              => 'Autoptimize',
			'perfmatters'              => 'Perfmatters',
			'powered-cache'            => 'Powered Cache',
		);
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		$all   = get_plugins();
		$found = array();
		foreach ( $active as $file ) {
			$dir = strtok( (string) $file, '/' );
			if ( isset( $known[ $dir ] ) ) {
				$found[] = $known[ $dir ] . ( isset( $all[ $file ]['Version'] ) ? ' ' . $all[ $file ]['Version'] : '' );
			}
		}
		if ( defined( 'WP_CACHE' ) && WP_CACHE ) {
			$found[] = 'WP_CACHE on';
		}
		if ( wp_using_ext_object_cache() ) {
			$found[] = 'object cache';
		}
		return $found ? implode( ', ', array_unique( $found ) ) : 'none found';
	}

	/**
	 * Whether the site reaches itself – WP-Cron starts its jobs that way. Asked once in 12 hours.
	 *
	 * @param bool $fresh Ask again.
	 * @return string
	 */
	public static function diag_loopback( $fresh = false ) {
		$cached = get_transient( 'devenzi_video_loopback' );
		if ( false !== $cached && ! $fresh ) {
			return (string) $cached;
		}
		$response = wp_remote_get(
			admin_url( 'admin-ajax.php' ),
			array(
				'timeout'   => 3,
				/** This filter is documented in wp-includes/class-wp-http-streams.php */
				'sslverify' => apply_filters( 'https_local_ssl_verify', false ), // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- A core filter.
			)
		);
		// Any answer means the server reached itself (admin-ajax.php answers 400 to a request without an action).
		$result = is_wp_error( $response ) ? 'fails (' . $response->get_error_message() . ')' : 'works (HTTP ' . (int) wp_remote_retrieve_response_code( $response ) . ')';
		set_transient( 'devenzi_video_loopback', $result, 12 * HOUR_IN_SECONDS );
		return $result;
	}

	/**
	 * When the next refresh is due – "overdue" means WP-Cron does not run.
	 *
	 * @param int $next Timestamp or 0.
	 * @return string
	 */
	private static function diag_next( $next ) {
		if ( ! $next ) {
			return 'not scheduled';
		}
		if ( $next < time() - 10 * MINUTE_IN_SECONDS ) {
			return 'overdue by ' . human_time_diff( $next );
		}
		return 'in ' . human_time_diff( $next );
	}

	/**
	 * One gallery: kind of source, layout and the state of its feeds.
	 *
	 * @param array $g     Gallery (as shown).
	 * @param array $feeds Feed status.
	 * @return string
	 */
	private static function diag_gallery( array $g, array $feeds ) {
		$out  = $g['source'] . ( 'channel' === $g['source'] && ! empty( $g['content'] ) ? ' (' . $g['content'] . ')' : '' ) . ', ' . $g['layout'] . ', count ' . (int) $g['count'];
		$keys = array_filter( array_merge( array( Devenzi_Video_Sources::feed_key( $g ) ), (array) apply_filters( 'devenzi_video_gallery_feed_keys', array(), $g ) ) );
		if ( 'channel' === $g['source'] && empty( $g['channel_id'] ) ) {
			return $out . ' – no channel ID' . ( Devenzi_Video_Feed::is_handle( $g['channel_input'] ) ? ' (an @name)' : '' );
		}
		if ( ! $keys ) {
			$items = Devenzi_Video_Sources::items( $g, false );
			return $out . ' – ' . ( null === $items ? 'not loaded yet' : count( (array) $items ) . ' videos' );
		}
		$states = array();
		foreach ( array_values( array_unique( $keys ) ) as $i => $key ) {
			$f = isset( $feeds[ $key ] ) ? $feeds[ $key ] : null;
			if ( ! $f ) {
				$state = 'not loaded yet';
			} elseif ( ! empty( $f['error'] ) ) {
				$state = 'error: ' . $f['error'] . ( empty( $f['items'] ) ? '' : ' (still shows ' . count( $f['items'] ) . ' videos from ' . human_time_diff( (int) $f['fetched'] ) . ' ago)' );
			} else {
				$state = 'ok, ' . count( (array) $f['items'] ) . ' videos, loaded ' . human_time_diff( (int) $f['fetched'] ) . ' ago';
			}
			$states[] = ( count( $keys ) > 1 ? 'feed ' . ( $i + 1 ) . ': ' : '' ) . $state;
		}
		return $out . ' – ' . implode( '; ', $states );
	}
}
