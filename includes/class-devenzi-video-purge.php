<?php
/**
 * Page caches: the pages that show a gallery are emptied from the cache when the gallery changes – after saving, and
 * when the background refresh brings new videos or the first thumbnails. Otherwise WP Rocket, LiteSpeed and others
 * could keep a page from the moment its videos were still loading.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Purges the cached pages of changed galleries, once per request.
 */
final class Devenzi_Video_Purge {

	/**
	 * Galleries whose pages are purged at the end of this request: [ slug => true ].
	 *
	 * @var array
	 */
	private static $queue = array();

	/**
	 * Marks galleries as changed. The purge itself runs once, at the end of the request – never per video or
	 * thumbnail, however often this is called.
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
	 * Purges the pages of the marked galleries (from the "used on" index).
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
	 * Empties one post from WordPress' object cache, Elementor's widget cache and the common page caches.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function post( $post_id ) {
		clean_post_cache( $post_id );
		// Elementor keeps the output of widgets (also its shortcode widget) per post.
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
		 * After the caches of a post that shows a changed gallery were emptied – for other cache plugins.
		 *
		 * @param int $post_id Post ID.
		 */
		do_action( 'devenzi_video_purge_post', $post_id );
	}

	/**
	 * What visitors see of each saved gallery, in short: its videos and whether their thumbnails are there.
	 *
	 * @return array [ slug => hash ]
	 */
	public static function signatures() {
		$out = array();
		foreach ( Devenzi_Video_Settings::galleries() as $slug => $g ) {
			$items = Devenzi_Video_Sources::items( $g );
			if ( is_array( $items ) && isset( $g['order'] ) && 'random' === $g['order'] ) {
				// A new pick on every page view: all videos it picks from.
				$items = Devenzi_Video_Sources::filter( (array) Devenzi_Video_Sources::items( $g, false ), Devenzi_Video_Settings::as_shown( $g ) );
			}
			$parts = array();
			foreach ( (array) $items as $item ) {
				$parts[] = $item['id'] . '|' . $item['title'] . '|' . ( '' === Devenzi_Video_Thumbs::url( $item['id'], 'large' ) ? 0 : 1 );
			}
			sort( $parts ); // "Random order" shuffles on every call; that alone is no change.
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
