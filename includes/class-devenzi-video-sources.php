<?php
/**
 * Turns a gallery configuration into a list of videos – from cache only.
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
		// Hidden in this gallery, or in the library for every gallery.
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
	 * @param bool  $filtered Apply hidden videos, keyword filters and the count (false: the whole feed).
	 * @return array|null Items, or null if the source has not been loaded yet.
	 */
	public static function items( array $g, $filtered = true ) {
		// A source that is not available (Pro after the trial) shows the videos of its stand-in.
		$g = Devenzi_Video_Settings::as_shown( $g );

		/**
		 * Lets extensions provide the videos of their own sources (from their cache, never remote).
		 *
		 * @param array|false|null $items null: not handled, false: not loaded yet, array: videos.
		 * @param array            $g     Gallery.
		 */
		$custom = apply_filters( 'devenzi_video_pre_items', null, $g );
		if ( null !== $custom ) {
			if ( false === $custom ) {
				return null;
			}
			return $filtered ? array_slice( self::order( self::filter( (array) $custom, $g ), $g ), 0, max( 1, (int) $g['count'] ) ) : (array) $custom;
		}

		if ( 'manual' === $g['source'] ) {
			$items  = array();
			$hidden = array_flip( Devenzi_Video_Library::hidden() );
			foreach ( (array) $g['videos'] as $id ) {
				$meta = Devenzi_Video_Feed::meta( $id );
				if ( ! empty( $meta['unavailable'] ) || ( $filtered && isset( $hidden[ $id ] ) ) ) {
					continue;
				}
				$items[] = array(
					'id'        => $id,
					'title'     => isset( $meta['title'] ) ? $meta['title'] : '',
					'published' => 0,
					'short'     => false,
					'views'     => 0,
					'desc'      => '',
					'start'     => isset( $g['starts'][ $id ] ) ? (int) $g['starts'][ $id ] : 0,
				);
			}
			// Manual lists show every listed video; "count" only limits channel and playlist feeds.
			return $filtered ? self::order( $items, $g ) : $items;
		}

		$key = self::feed_key( $g );
		if ( '' === $key ) {
			return array();
		}

		$items = Devenzi_Video_Feed::cached( $key );
		if ( null === $items || ! $filtered ) {
			return $items;
		}
		return array_slice( self::order( self::filter( $items, $g ), $g ), 0, max( 1, (int) $g['count'] ) );
	}

	/**
	 * Puts the videos in the order the gallery asks for (before the number is cut, so "oldest first" means the
	 * oldest of all loaded videos). "source" keeps the order of YouTube or of the own list.
	 *
	 * @param array $items Videos.
	 * @param array $g     Gallery.
	 * @return array
	 */
	public static function order( array $items, array $g ) {
		$order = isset( $g['order'] ) ? $g['order'] : 'source';
		$pos   = array_flip( array_keys( $items ) ); // Equal values keep their place (sorting in PHP 7 is not stable).
		$cmp   = null;
		switch ( $order ) {
			case 'newest':
			case 'oldest':
				$dir = 'newest' === $order ? -1 : 1;
				$cmp = function ( $a, $b ) use ( $dir ) {
					return $dir * ( (int) $a['published'] - (int) $b['published'] );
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
			function ( $x, $y ) use ( $items, $cmp, $pos ) {
				$c = $cmp( $items[ $x ], $items[ $y ] );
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
		 * Lets extensions resolve the input of their own sources.
		 *
		 * @param array|WP_Error $g Gallery with IDs filled in, or an error.
		 */
		return apply_filters( 'devenzi_video_resolve_gallery', $g );
	}

	/**
	 * Why a channel input gave no channel ID: an @name (without Pro's API key) gets the steps to the ID.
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
	 * Background refresh of everything the galleries need: feeds, titles and thumbnails.
	 */
	public static function refresh_all() {
		$before    = Devenzi_Video_Purge::signatures();
		$galleries = self::all_galleries();
		$keys      = self::feed_keys( $galleries );

		foreach ( $galleries as $g ) {
			if ( ! self::feed_key( $g ) && 'manual' === $g['source'] ) {
				Devenzi_Video_Feed::fetch_meta( (array) $g['videos'] );
			}
		}

		foreach ( $keys as $key ) {
			Devenzi_Video_Feed::refresh( $key );
		}
		Devenzi_Video_Feed::prune( $keys );

		/**
		 * Lets extensions refresh the data of their own sources (background, never during a page view).
		 *
		 * @param array $galleries All galleries, including ad-hoc ones.
		 */
		do_action( 'devenzi_video_refresh_sources', $galleries );

		// Thumbnails for the whole source, so a larger "count" in a shortcode needs no extra download. What a run
		// does not manage, the catch-up loads a minute later, until every thumbnail is there.
		$ids = self::video_ids( $galleries );
		Devenzi_Video_Thumbs::download( $ids );
		Devenzi_Video_Thumbs::prune( $ids );
		Devenzi_Video_Plugin::schedule_thumbs( $ids );

		// The library keeps every video seen, also after a feed has moved on.
		Devenzi_Video_Library::remember();

		update_option( 'devenzi_video_last_refresh', time(), false );

		// Pages that show a gallery with new videos or its first thumbnails leave the page caches.
		Devenzi_Video_Purge::changed( $before );
	}

	/**
	 * Loads again only the feeds that failed and have no videos yet (quick retry after an error).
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
	 * Catch-up: the next thumbnails still missing (background, a minute after a refresh that did not manage all).
	 */
	public static function catch_up_thumbs() {
		$before = Devenzi_Video_Purge::signatures();
		$ids    = self::video_ids( self::all_galleries() );
		Devenzi_Video_Thumbs::download( $ids );
		Devenzi_Video_Plugin::schedule_thumbs( $ids );
		Devenzi_Video_Purge::changed( $before );
	}

	/**
	 * Thumbnails still missing for all galleries (for the help page).
	 *
	 * @return int
	 */
	public static function thumbs_pending() {
		return count( Devenzi_Video_Thumbs::missing( self::video_ids( self::all_galleries() ) ) );
	}

	/**
	 * Right after saving: the videos the gallery shows first get their thumbnails now, within a few seconds, so the
	 * page does not wait for the background (on quiet sites, or where the site cannot call its own WP-Cron).
	 * A feed not loaded yet is loaded first (the preview has usually done so already).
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
	 * Feeds that failed and have nothing to show yet.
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
	 * Saved galleries plus those used only via shortcode attributes – as shown, so the feed of a stand-in for a
	 * source that is not available keeps loading.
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
			// Extensions may build a gallery from several feeds (e.g. several channels).
			$keys = array_merge( $keys, (array) apply_filters( 'devenzi_video_gallery_feed_keys', array(), $g ) );
		}
		return array_values( array_unique( $keys ) );
	}

	/**
	 * IDs of all videos the galleries can show – first those each gallery shows, then the rest of their sources.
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
		return array_values( array_unique( array_merge( $first, $rest ) ) );
	}
}
