<?php
/**
 * Admin: index of the posts that embed each gallery.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: index of the posts that embed each gallery.
 */
trait Devenzi_Video_Admin_Usage {
	/**
	 * Posts showing each gallery. The index is built by one search, then updated per post by index_post().
	 *
	 * @return array [ slug => [ [ id, title ], … ] ]
	 */
	public static function usage() {
		$index = get_option( self::USAGE_KEY, null );
		if ( ! is_array( $index ) ) {
			$index = self::build_usage_index();
			update_option( self::USAGE_KEY, $index, false );
		}
		$usage = array();
		foreach ( $index as $post_id => $slugs ) {
			$title = get_the_title( $post_id );
			foreach ( $slugs as $slug ) {
				// Pages with an old shortcode name show the gallery it has now.
				$slug             = Devenzi_Video_Settings::resolve( $slug );
				$usage[ $slug ][] = array(
					'id'    => (int) $post_id,
					'title' => $title ? $title : __( '(no title)', 'screenroom' ),
				);
			}
		}
		return $usage;
	}

	/**
	 * Updates the index entry of a saved post.
	 *
	 * @param int     $post_id Post ID.
	 * @param WP_Post $post    Post.
	 */
	public static function index_post( $post_id, $post ) {
		$index = get_option( self::USAGE_KEY, null );
		if ( ! is_array( $index ) || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
			return;
		}
		$slugs = in_array( $post->post_status, self::USAGE_STATUSES, true ) ? self::galleries_in( $post->post_content ) : array();
		$known = $index[ $post_id ] ?? array();
		if ( $slugs && 'publish' === $post->post_status ) {
			self::review_start( $slugs );
		}
		if ( $known === $slugs ) {
			return;
		}
		if ( $slugs ) {
			$index[ $post_id ] = $slugs;
		} else {
			unset( $index[ $post_id ] );
		}
		update_option( self::USAGE_KEY, $index, false );
	}

	/**
	 * Removes a deleted post from the index.
	 *
	 * @param int $post_id Post ID.
	 */
	public static function unindex_post( $post_id ) {
		$index = get_option( self::USAGE_KEY, null );
		if ( is_array( $index ) && isset( $index[ $post_id ] ) ) {
			unset( $index[ $post_id ] );
			update_option( self::USAGE_KEY, $index, false );
		}
	}

	/**
	 * Extracts gallery slugs from blocks and shortcodes, including legacy shortcodes.
	 *
	 * @param string $content Post content.
	 * @return string[] Gallery slugs.
	 */
	private static function galleries_in( $content ) {
		$legacy = Devenzi_Video_Migration::legacy_shortcodes();
		$own    = Devenzi_Video_Migration::old_shortcode() ? array( 'devenzi_video', 'vsfy_videos' ) : array( 'devenzi_video' );
		$slugs  = array();
		if ( preg_match_all( '~\[(devenzi_video|[A-Za-z_]+)\b([^\]]*)\]~', $content, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $sc ) {
				if ( in_array( $sc[1], $own, true ) ) {
					$atts = shortcode_parse_atts( $sc[2] );
					if ( empty( $atts['ids'] ) && empty( $atts['channel'] ) && empty( $atts['playlist'] ) ) {
						$slugs[] = ! empty( $atts['gallery'] ) ? sanitize_key( $atts['gallery'] ) : 'default';
					}
				} elseif ( isset( $legacy[ $sc[1] ] ) ) {
					$slugs[] = $legacy[ $sc[1] ];
				}
			}
		}
		if ( preg_match_all( '~<!--\s+wp:(?:screenroom|video-slider-for-youtube)/videos\s*(\{.*?\})?\s*/?-->~s', $content, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $block ) {
				$attrs   = ! empty( $block[1] ) ? json_decode( $block[1], true ) : array();
				$slugs[] = ! empty( $attrs['gallery'] ) ? sanitize_key( $attrs['gallery'] ) : 'default';
			}
		}
		// Shortcodes of a plugin galleries were imported from stand for those galleries.
		$slugs = array_merge( $slugs, Devenzi_Video_Import::slugs_in( $content ) );
		return array_values( array_unique( $slugs ) );
	}

	/**
	 * Builds the initial index with one search per shortcode tag and block name.
	 *
	 * @return array [ post id => [ slugs ] ]
	 */
	private static function build_usage_index() {
		$legacy = Devenzi_Video_Migration::legacy_shortcodes();
		$own    = Devenzi_Video_Migration::old_shortcode() ? array( 'devenzi_video', 'vsfy_videos' ) : array( 'devenzi_video' );
		$terms  = array_merge(
			array( 'wp:screenroom/videos', 'wp:video-slider-for-youtube/videos' ),
			array_map(
				function ( $tag ) {
					return '[' . $tag;
				},
				array_merge( $own, array_keys( $legacy ) )
			)
		);
		if ( Devenzi_Video_Import::imported() ) {
			$terms[] = '[youtube-feed';
			$terms[] = '[embedyt]';
			$terms[] = 'wp:smashballoon/youtube-feed';
			$terms[] = 'wp:sby/sby-feed-block';
		}
		$found  = array();

		foreach ( $terms as $term ) {
			$query = new WP_Query(
				array(
					's'                      => $term,
					'sentence'               => true,
					'post_type'              => 'any',
					'post_status'            => self::USAGE_STATUSES,
					'posts_per_page'         => 500, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- One-time build; kept current per post.
					'no_found_rows'          => true,
					'update_post_term_cache' => false,
					'update_post_meta_cache' => false,
				)
			);
			foreach ( $query->posts as $post ) {
				$found[ $post->ID ] = $post;
			}
		}

		$index = array();
		foreach ( $found as $post ) {
			$slugs = self::galleries_in( $post->post_content );
			if ( $slugs ) {
				$index[ $post->ID ] = $slugs;
			}
		}
		return $index;
	}
}
