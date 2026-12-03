<?php
/**
 * Purges page caches of posts showing a changed gallery, so caching plugins do not keep a "still loading" state.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Batches gallery changes and purges affected pages once per request.
 */
final class Devenzi_Video_Purge {

	/**
	 * Galleries queued for purging: [ slug => true ].
	 *
	 * @var array
	 */
	private static $queue = array();

	/**
	 * Queues galleries for a single purge on shutdown.
	 *
	 * @param string[] $slugs Gallery slugs.
	 */
	public static function galleries( array $slugs ) {
		foreach ( $slugs as $slug ) {
			if ( '' !== (string) $slug ) {
				self::$queue[ (string) $slug ] = true;
			}
		}
		if ( self::$queue && ! has_action( 'shutdown', array( __CLASS__, 'flush' ) ) ) {
			add_action( 'shutdown', array( __CLASS__, 'flush' ), 5 );
		}
	}

	/**
	 * Purges every post that uses a queued gallery.
	 *
	 * @return int[] IDs of the purged posts.
	 */
	public static function flush() {
		$slugs       = self::$queue;
		self::$queue = array();
		if ( ! $slugs ) {
			return array();
		}
		$index = get_option( Devenzi_Video_Admin::USAGE_KEY, null );
		if ( ! is_array( $index ) ) {
			Devenzi_Video_Admin::usage(); // Builds the index once.
			$index = (array) get_option( Devenzi_Video_Admin::USAGE_KEY, array() );
		}
		$done = array();
		foreach ( $index as $post_id => $used ) {
			if ( array_intersect_key( array_flip( (array) $used ), $slugs ) ) {
				self::post( (int) $post_id );
				$done[] = (int) $post_id;
			}
		}
		return $done;
	}

	/**
	 * Purges one post from the object cache, Elementor's element cache and known page caches.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function post( $post_id ) {
		clean_post_cache( $post_id );
		// Elementor caches widget output, including its shortcode widget, per post.
		delete_post_meta( $post_id, '_elementor_element_cache' );

		if ( 'publish' === get_post_status( $post_id ) ) {
			if ( function_exists( 'rocket_clean_post' ) ) {
				rocket_clean_post( $post_id ); // WP Rocket.
			}
			if ( has_action( 'litespeed_purge_post' ) ) {
				do_action( 'litespeed_purge_post', $post_id ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- LiteSpeed Cache's own hook.
			}
			if ( function_exists( 'w3tc_flush_post' ) ) {
				w3tc_flush_post( $post_id ); // W3 Total Cache.
			}
			if ( function_exists( 'wp_cache_post_change' ) ) {
				wp_cache_post_change( $post_id ); // WP Super Cache.
			}
			if ( function_exists( 'sg_cachepress_purge_cache' ) ) {
				sg_cachepress_purge_cache( get_permalink( $post_id ) ); // SiteGround Optimizer.
			}
		}

		/**
		 * Fires after a post's caches were purged, for unsupported cache plugins.
		 *
		 * @param int $post_id Post ID.
		 */
		do_action( 'devenzi_video_purge_post', $post_id );
	}

	/**
	 * Hashes the visible state of each gallery: videos, titles and where each thumbnail comes from (so switching
	 * local thumbnails on or off empties the page caches too).
	 *
	 * @return array [ slug => hash ]
	 */
	public static function signatures() {
		$out = array();
		foreach ( Devenzi_Video_Settings::galleries() as $slug => $g ) {
			$items = Devenzi_Video_Sources::items( $g );
			if ( is_array( $items ) && isset( $g['order'] ) && 'random' === $g['order'] ) {
				// Random order picks per view, so hash the whole pool.
				$items = Devenzi_Video_Sources::filter( (array) Devenzi_Video_Sources::items( $g, false ), Devenzi_Video_Settings::as_shown( $g ) );
			}
			$parts = array();
			foreach ( (array) $items as $item ) {
				$parts[] = $item['id'] . '|' . $item['title'] . '|' . Devenzi_Video_Thumbs::url( $item['id'], 'large' );
			}
			sort( $parts ); // Ignore shuffle order.
			$out[ $slug ] = md5( ( null === $items ? 'loading' : 'ready' ) . implode( "\n", $parts ) );
		}
		return $out;
	}

	/**
	 * Marks the galleries whose signature changed since $before.
	 *
	 * @param array $before signatures() from earlier.
	 */
	public static function changed( array $before ) {
		$changed = array();
		foreach ( self::signatures() as $slug => $sig ) {
			if ( ! isset( $before[ $slug ] ) || $before[ $slug ] !== $sig ) {
				$changed[] = $slug;
			}
		}
		self::galleries( $changed );
	}
}
