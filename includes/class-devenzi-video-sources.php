<?php
/**
 * Turns a gallery configuration into a list of videos, from cache only.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Resolves galleries to items and keeps the background refresh in sync.
 */
final class Devenzi_Video_Sources {

	/**
	 * Feed cache key of a gallery, or '' for manual lists.
	 *
	 * @param array $g Gallery.
	 * @return string
	 */
	public static function feed_key( array $g ) {
		if ( 'channel' === $g['source'] && $g['channel_id'] ) {
			return Devenzi_Video_Feed::key( 'channel', $g['channel_id'], $g['content'] );
		}
		if ( 'playlist' === $g['source'] && $g['playlist_id'] ) {
			return Devenzi_Video_Feed::key( 'playlist', $g['playlist_id'] );
		}
		return '';
	}

	/**
	 * Removes hidden videos and applies the keyword filters of a gallery.
	 *
	 * @param array $items Videos.
	 * @param array $g     Gallery.
	 * @return array
	 */
	public static function filter( array $items, array $g ) {
		$hidden  = array_flip( array_merge( (array) $g['hidden'], Devenzi_Video_Library::hidden() ) );
		$include = Devenzi_Video_Settings::words( $g['include_words'] );
		$exclude = Devenzi_Video_Settings::words( $g['exclude_words'] );

		$keep = function ( $item ) use ( $hidden, $include, $exclude ) {
			if ( isset( $hidden[ $item['id'] ] ) ) {
				return false;
			}
			$title = Devenzi_Video_Settings::lower( $item['title'] );
			foreach ( $exclude as $word ) {
				if ( false !== strpos( $title, $word ) ) {
					return false;
				}
			}
			if ( ! $include ) {
				return true;
			}
			foreach ( $include as $word ) {
				if ( false !== strpos( $title, $word ) ) {
					return true;
				}
			}
			return false;
		};

		return array_values( array_filter( $items, $keep ) );
	}

	/**
	 * Items of a gallery. Never contacts YouTube.
	 *
	 * @param array $g        Gallery.
	 * @param bool  $filtered Apply hiding, keyword filters, order and count; false returns the whole feed.
	 * @return array|null Items, or null if the source has not been loaded yet.
	 */
	public static function items( array $g, $filtered = true ) {
		$g = Devenzi_Video_Settings::as_shown( $g );

		/**
		 * Provides videos for custom sources. Runs on page views: cached data only.
		 *
		 * @param array|false|null $items null: not handled, false: not loaded yet, array: videos.
		 * @param array            $g     Gallery.
		 */
		$custom = apply_filters( 'devenzi_video_pre_items', null, $g );
		if ( null !== $custom ) {
			if ( false === $custom ) {
				return null;
			}
			return self::with_singles( (array) $custom, $g, $filtered );
		}

		if ( 'manual' === $g['source'] ) {
			$items = self::single_items( $g, $filtered );
			// "count" only limits feeds; manual lists show every video.
			return $filtered ? self::order( $items, $g ) : $items;
		}

		$key = self::feed_key( $g );
		if ( '' === $key ) {
			return array();
		}

		$items = Devenzi_Video_Feed::cached( $key );
		if ( null === $items ) {
			return $items;
		}
		return self::with_singles( $items, $g, $filtered );
	}

	/**
	 * Video IDs added to a gallery one by one: all of "Own selection", and the single videos a channel or
	 * playlist gallery shows on top of its source.
	 *
	 * @param array $g Gallery.
	 * @return string[]
	 */
	public static function single_ids( array $g ) {
		if ( ! in_array( $g['source'] ?? '', Devenzi_Video_Settings::SINGLE_SOURCES, true ) ) {
			return array();
		}
		return array_values( array_filter( (array) ( $g['videos'] ?? array() ), 'is_string' ) );
	}

	/**
	 * The single videos of a gallery as items; they only bring what the video meta cache knows.
	 *
	 * @param array $g        Gallery.
	 * @param bool  $filtered Leave out videos hidden everywhere.
	 * @return array
	 */
	private static function single_items( array $g, $filtered ) {
		$items  = array();
		$hidden = array_flip( Devenzi_Video_Library::hidden() );
		foreach ( self::single_ids( $g ) as $id ) {
			$meta = Devenzi_Video_Feed::meta( $id );
			if ( ! empty( $meta['unavailable'] ) || ( $filtered && isset( $hidden[ $id ] ) ) ) {
				continue;
			}
			$items[] = array(
				'id'        => $id,
				'title'     => isset( $meta['title'] ) ? $meta['title'] : '',
				// Known when the video was in one of the site's channel or playlist feeds (see Library::lend_stats()).
				'published' => isset( $meta['sort_published'] ) ? (int) $meta['sort_published'] : 0,
				'short'     => false,
				'views'     => isset( $meta['sort_views'] ) ? (int) $meta['sort_views'] : 0,
				'desc'      => isset( $meta['desc'] ) ? (string) $meta['desc'] : '',
				'start'     => isset( $g['starts'][ $id ] ) ? (int) $g['starts'][ $id ] : 0,
			);
		}
		return $items;
	}

	/**
	 * The videos of a source with the gallery's single videos in front. The word filters and "hide in this
	 * gallery" only reach the source: a video added by hand was picked on purpose. A video that is in both
	 * shows once, as the single one. With "As in the source" the single videos stay first; any other order
	 * sorts them with the rest. "Number of videos" counts the videos of the source only: the single videos
	 * come on top and never push one of them out.
	 *
	 * @param array $feed     Videos of the source.
	 * @param array $g        Gallery.
	 * @param bool  $filtered Apply filters, order and the number of videos.
	 * @return array
	 */
	private static function with_singles( array $feed, array $g, $filtered ) {
		$singles = self::single_items( $g, $filtered );
		if ( $singles ) {
			$taken = array_flip( wp_list_pluck( $singles, 'id' ) );
			$feed  = array_values(
				array_filter(
					$feed,
					static function ( $item ) use ( $taken ) {
						return ! isset( $taken[ $item['id'] ] );
					}
				)
			);
		}
		if ( ! $filtered ) {
			return array_merge( $singles, $feed );
		}
		// The source is sorted first, so the number takes its first videos in the chosen order (pinned ones included).
		$feed = array_slice( self::order( self::filter( $feed, $g ), $g ), 0, max( 1, (int) $g['count'] ) );
		return $singles ? self::order( array_merge( $singles, $feed ), $g ) : $feed;
	}

	/**
	 * Fills in date and views the video list does not carry (videos of "Own selection" only have a title).
	 * They come from the video meta cache, where Devenzi_Video_Library::lend_stats() puts what the library knows
	 * from channel and playlist feeds. Only for sorting: order() compares these copies and returns the original items.
	 *
	 * @param array $items Videos.
	 * @return array
	 */
	private static function with_known_stats( array $items ) {
		foreach ( $items as $i => $item ) {
			if ( ! empty( $item['published'] ) && ! empty( $item['views'] ) ) {
				continue;
			}
			$meta = Devenzi_Video_Feed::meta( $item['id'] );
			foreach ( array(
				'published' => 'sort_published',
				'views'     => 'sort_views',
			) as $field => $key ) {
				if ( empty( $item[ $field ] ) && ! empty( $meta[ $key ] ) ) {
					$items[ $i ][ $field ] = (int) $meta[ $key ];
				}
			}
		}
		return $items;
	}

	/**
	 * Sorts videos by the gallery's order; called before the count is applied.
	 *
	 * @param array $items Videos.
	 * @param array $g     Gallery.
	 * @return array
	 */
	public static function order( array $items, array $g ) {
		$items  = self::sorted( $items, $g );
		$pinned = isset( $g['pinned'] ) ? array_values( (array) $g['pinned'] ) : array();
		if ( ! $pinned ) {
			return $items;
		}
		// Pinned videos go first, in the order they were pinned; the rest keeps its sort.
		$rank = array_flip( $pinned );
		$top  = array();
		$rest = array();
		foreach ( $items as $item ) {
			$id = isset( $item['id'] ) ? (string) $item['id'] : '';
			if ( isset( $rank[ $id ] ) ) {
				$top[ $rank[ $id ] ] = $item;
			} else {
				$rest[] = $item;
			}
		}
		ksort( $top );
		return array_merge( array_values( $top ), $rest );
	}

	/**
	 * Items in the order chosen for the gallery, before pinning.
	 *
	 * @param array $items Videos.
	 * @param array $g     Gallery.
	 * @return array
	 */
	private static function sorted( array $items, array $g ) {
		$order = isset( $g['order'] ) ? $g['order'] : 'source';
		$pos   = array_flip( array_keys( $items ) ); // usort() is not stable before PHP 8.
		$cmp   = null;
		// Compared on a copy with the known stats; the videos themselves stay as they are.
		$stats = in_array( $order, array( 'newest', 'oldest', 'views' ), true ) ? self::with_known_stats( $items ) : $items;
		switch ( $order ) {
			case 'newest':
			case 'oldest':
				$dir = 'newest' === $order ? -1 : 1;
				$cmp = function ( $a, $b ) use ( $dir ) {
					$ta = (int) $a['published'];
					$tb = (int) $b['published'];
					// Videos without a known date go last either way, instead of counting as the oldest.
					if ( ! $ta || ! $tb ) {
						return (int) ! $ta - (int) ! $tb;
					}
					return $dir * ( $ta - $tb );
				};
				break;
			case 'views':
				$cmp = function ( $a, $b ) {
					return (int) $b['views'] - (int) $a['views'];
				};
				break;
			case 'title':
				$cmp = function ( $a, $b ) {
					return strnatcasecmp( remove_accents( (string) $a['title'] ), remove_accents( (string) $b['title'] ) );
				};
				break;
			case 'random':
				shuffle( $items );
				return $items;
		}
		if ( ! $cmp ) {
			return $items;
		}
		$keys = array_keys( $items );
		usort(
			$keys,
			function ( $x, $y ) use ( $stats, $cmp, $pos ) {
				$c = $cmp( $stats[ $x ], $stats[ $y ] );
				return $c ? $c : $pos[ $x ] - $pos[ $y ];
			}
		);
		$out = array();
		foreach ( $keys as $k ) {
			$out[] = $items[ $k ];
		}
		return $out;
	}

	/**
	 * Resolves channel/playlist input of a gallery (admin/cron only).
	 *
	 * @param array $g Gallery.
	 * @return array|WP_Error Gallery with IDs filled in.
	 */
	public static function resolve( array $g ) {
		if ( 'channel' === $g['source'] ) {
			if ( '' === trim( $g['channel_input'] ) ) {
				$g['channel_id'] = '';
			} elseif ( empty( $g['channel_id'] ) ) {
				$g['channel_id'] = Devenzi_Video_Feed::channel_id( $g['channel_input'], true );
			}
			if ( '' !== trim( $g['channel_input'] ) && ! $g['channel_id'] ) {
				return self::channel_error( $g['channel_input'] );
			}
		}
		if ( 'playlist' === $g['source'] ) {
			$g['playlist_id'] = Devenzi_Video_Feed::playlist_id( $g['playlist_input'] );
			if ( '' !== trim( $g['playlist_input'] ) && ! $g['playlist_id'] ) {
				return new WP_Error( 'devenzi_video_playlist', __( 'This is not a valid playlist link. It should contain “list=”.', 'screenroom' ) );
			}
		}

		/**
		 * Resolves the input of custom sources.
		 *
		 * @param array|WP_Error $g Gallery with IDs filled in, or an error.
		 */
		return apply_filters( 'devenzi_video_resolve_gallery', $g );
	}

	/**
	 * Error for an unresolvable channel input, with instructions for finding the ID.
	 *
	 * @param string $input Channel input.
	 * @return WP_Error
	 */
	public static function channel_error( $input ) {
		if ( Devenzi_Video_Feed::is_handle( $input ) && ! Devenzi_Video_Feed::handles_resolvable() ) {
			return new WP_Error( 'devenzi_video_handle', Devenzi_Video_Feed::handle_help() );
		}
		return new WP_Error( 'devenzi_video_channel', __( 'Please enter the channel ID (it starts with “UC”) or a channel link that contains it. Your own: on YouTube under Settings → Advanced settings. Any channel: on its page under “more” → “Share channel” → “Copy channel ID”.', 'screenroom' ) );
	}

	/**
	 * Background refresh of feeds, titles and thumbnails for all galleries.
	 */
	public static function refresh_all() {
		$before    = Devenzi_Video_Purge::signatures();
		$galleries = self::all_galleries();
		$keys      = self::feed_keys( $galleries );

		foreach ( $galleries as $g ) {
			// Titles of the videos added one by one ("Own selection", and the single videos of a channel or playlist).
			if ( self::single_ids( $g ) ) {
				Devenzi_Video_Feed::fetch_meta( self::single_ids( $g ) );
			}
		}

		foreach ( $keys as $key ) {
			Devenzi_Video_Feed::refresh( $key );
		}
		Devenzi_Video_Feed::prune( $keys );

		/**
		 * Fires during the background refresh so custom sources can update their caches.
		 *
		 * @param array $galleries All galleries, including ad-hoc ones.
		 */
		do_action( 'devenzi_video_refresh_sources', $galleries );

		// Fetch thumbnails for the whole source so a larger shortcode "count" works without another download.
		$ids = self::video_ids( $galleries );
		Devenzi_Video_Thumbs::download( $ids );
		Devenzi_Video_Thumbs::prune( $ids );
		Devenzi_Video_Plugin::schedule_thumbs( $ids );

		Devenzi_Video_Library::remember();
		// Date and views for sorting "Own selection", from what the feeds told the library.
		foreach ( $galleries as $g ) {
			if ( self::single_ids( $g ) ) {
				Devenzi_Video_Library::lend_stats( self::single_ids( $g ) );
			}
		}

		update_option( 'devenzi_video_last_refresh', time(), false );

		Devenzi_Video_Purge::changed( $before );
	}

	/**
	 * Refetches failed feeds that have no videos yet.
	 */
	public static function refresh_failed() {
		$galleries = self::all_galleries();
		$failed    = self::failed_keys( $galleries );
		if ( ! $failed ) {
			return;
		}
		$before = Devenzi_Video_Purge::signatures();
		foreach ( $failed as $key ) {
			Devenzi_Video_Feed::refresh( $key );
		}
		$ids = self::video_ids( $galleries );
		Devenzi_Video_Thumbs::download( $ids );
		Devenzi_Video_Plugin::schedule_thumbs( $ids );
		Devenzi_Video_Purge::changed( $before );
	}

	/**
	 * Downloads the next batch of missing thumbnails.
	 */
	public static function catch_up_thumbs() {
		$before = Devenzi_Video_Purge::signatures();
		$ids    = self::video_ids( self::all_galleries() );
		// As many as fit into 20 seconds, not 25 a run: a new gallery of 200 videos would show placeholders for
		// minutes otherwise, and on a quiet site WP-Cron waits for the next visitor between the runs.
		Devenzi_Video_Thumbs::download( $ids, 400, 20 );
		Devenzi_Video_Plugin::schedule_thumbs( $ids );
		Devenzi_Video_Purge::changed( $before );
	}

	/**
	 * Number of thumbnails still missing.
	 *
	 * @return int
	 */
	public static function thumbs_pending() {
		return count( Devenzi_Video_Thumbs::missing( self::video_ids( self::all_galleries() ) ) );
	}

	/**
	 * Fetches the gallery's first thumbnails synchronously after saving, within a time budget.
	 *
	 * Avoids waiting on WP-Cron, which may be slow on quiet sites or blocked loopbacks.
	 *
	 * @param array $g      Gallery (resolved).
	 * @param float $budget Seconds at most.
	 */
	public static function warm( array $g, $budget ) {
		$end = microtime( true ) + $budget;
		$g   = Devenzi_Video_Settings::as_shown( $g );
		$key = self::feed_key( $g );
		if ( $key && null === Devenzi_Video_Feed::cached( $key ) ) {
			Devenzi_Video_Feed::refresh( $key );
		}
		$items = (array) self::items( $g );
		$left  = $end - microtime( true );
		if ( $items && $left >= 1 ) {
			Devenzi_Video_Thumbs::download( wp_list_pluck( $items, 'id' ), count( $items ), $left );
		}
	}

	/**
	 * Keys of failed feeds that have nothing to show yet.
	 *
	 * @param array|null $galleries Galleries (default: all).
	 * @return string[]
	 */
	public static function failed_keys( $galleries = null ) {
		$feeds  = Devenzi_Video_Feed::status();
		$failed = array();
		foreach ( self::feed_keys( null === $galleries ? self::all_galleries() : $galleries ) as $key ) {
			if ( ! isset( $feeds[ $key ] ) || ( ! empty( $feeds[ $key ]['error'] ) && empty( $feeds[ $key ]['items'] ) ) ) {
				$failed[] = $key;
			}
		}
		return $failed;
	}

	/**
	 * Saved and ad-hoc galleries, mapped through as_shown() so stand-in feeds keep loading.
	 *
	 * @return array
	 */
	private static function all_galleries() {
		$all = array_merge( array_values( Devenzi_Video_Settings::galleries() ), Devenzi_Video_Plugin::adhoc_galleries() );
		return array_map( array( 'Devenzi_Video_Settings', 'as_shown' ), $all );
	}

	/**
	 * Feed keys the galleries need.
	 *
	 * @param array $galleries Galleries.
	 * @return string[]
	 */
	private static function feed_keys( array $galleries ) {
		$keys = array();
		foreach ( $galleries as $g ) {
			$key = self::feed_key( $g );
			if ( $key ) {
				$keys[] = $key;
			}
			// Extensions may combine several feeds in one gallery.
			$keys = array_merge( $keys, (array) apply_filters( 'devenzi_video_gallery_feed_keys', array(), $g ) );
		}
		return array_values( array_unique( $keys ) );
	}

	/**
	 * All video IDs the galleries can show, visible ones first.
	 *
	 * @param array $galleries Galleries.
	 * @return string[]
	 */
	private static function video_ids( array $galleries ) {
		$first = array();
		$rest  = array();
		foreach ( $galleries as $g ) {
			foreach ( (array) self::items( $g ) as $item ) {
				$first[] = $item['id'];
			}
			foreach ( (array) self::items( $g, false ) as $item ) {
				$rest[] = $item['id'];
			}
		}
		/**
		 * Filters the videos whose pictures are kept locally, e.g. a live stream put first at render time.
		 *
		 * @param string[] $ids       Video IDs.
		 * @param array    $galleries Galleries.
		 */
		return array_values( array_unique( (array) apply_filters( 'devenzi_video_thumb_ids', array_merge( $first, $rest ), $galleries ) ) );
	}
}
