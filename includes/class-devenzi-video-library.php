<?php
/**
 * Video library: every video any gallery has loaded, including ones no longer shown.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Video library and global hide list.
 */
final class Devenzi_Video_Library {

	const OPT        = 'devenzi_video_library'; // [ video id => [ title, published, short, views, likes, from => [ key => label ], added ] ].
	const OPT_HIDDEN = 'devenzi_video_hidden';  // Video IDs that no gallery shows.
	const MAX        = 3000;                    // Oldest entries are dropped beyond this.

	/**
	 * All videos, newest first, after merging in the current sources.
	 *
	 * @return array [ id => entry ]; "live" marks videos still in a loaded source.
	 */
	public static function all() {
		$lib  = self::remember();
		$live = self::live();
		foreach ( $lib as $id => $entry ) {
			$lib[ $id ]['id']   = (string) $id;
			$lib[ $id ]['live'] = isset( $live[ $id ] );
		}
		uasort(
			$lib,
			static function ( $a, $b ) {
				$ta = $a['published'] ? $a['published'] : $a['added'];
				$tb = $b['published'] ? $b['published'] : $b['added'];
				return $tb - $ta;
			}
		);
		return $lib;
	}

	/**
	 * Stored library without merging or writes; safe for front-end requests.
	 *
	 * @return array [ id => entry ]
	 */
	public static function entries() {
		$lib = get_option( self::OPT, array() );
		return is_array( $lib ) ? $lib : array();
	}

	/**
	 * Library sources as feed key (or "manual") => feed name.
	 *
	 * @return array
	 */
	public static function sources() {
		$out = array();
		foreach ( self::entries() as $v ) {
			foreach ( (array) $v['from'] as $key => $label ) {
				if ( ! isset( $out[ $key ] ) || '' === $out[ $key ] ) {
					$out[ $key ] = (string) $label;
				}
			}
		}
		return $out;
	}

	/**
	 * Merges the videos of all loaded sources into the library.
	 *
	 * @return array The library.
	 */
	public static function remember() {
		$lib     = get_option( self::OPT, array() );
		$lib     = is_array( $lib ) ? $lib : array();
		$changed = false;
		foreach ( self::live() as $id => $seen ) {
			$old = isset( $lib[ $id ] ) ? $lib[ $id ] : array(
				'title'     => '',
				'published' => 0,
				'short'     => false,
				'views'     => 0,
				'likes'     => 0,
				'desc'      => '',
				'from'      => array(),
				'added'     => time(),
			);
			$new = $old;
			foreach ( array( 'title', 'published', 'short', 'views', 'likes', 'desc' ) as $field ) {
				if ( ! empty( $seen[ $field ] ) ) {
					$new[ $field ] = $seen[ $field ];
				}
			}
			$new['from'] = array_merge( (array) $old['from'], $seen['from'] );
			if ( $new !== $old || ! isset( $lib[ $id ] ) ) {
				$lib[ $id ] = $new;
				$changed    = true;
			}
		}
		if ( count( $lib ) > self::MAX ) {
			uasort(
				$lib,
				static function ( $a, $b ) {
					return (int) $b['added'] - (int) $a['added'];
				}
			);
			$lib     = array_slice( $lib, 0, self::MAX, true );
			$changed = true;
		}
		if ( $changed ) {
			update_option( self::OPT, $lib, false );
		}
		return $lib;
	}

	/**
	 * Removes videos from the library; videos still in a loaded source are kept, they would return anyway.
	 *
	 * @param string[] $ids Video IDs.
	 * @return int Number removed.
	 */
	public static function forget( array $ids ) {
		$lib  = get_option( self::OPT, array() );
		$live = self::live();
		$gone = 0;
		foreach ( $ids as $id ) {
			if ( isset( $lib[ $id ] ) && ! isset( $live[ $id ] ) ) {
				unset( $lib[ $id ] );
				++$gone;
			}
		}
		if ( $gone ) {
			update_option( self::OPT, $lib, false );
		}
		return $gone;
	}

	/**
	 * Copies known titles into the video meta cache to save oEmbed lookups.
	 *
	 * @param string[] $ids Video IDs.
	 */
	public static function lend_titles( array $ids ) {
		$lib     = get_option( self::OPT, array() );
		$meta    = get_option( Devenzi_Video_Feed::OPT_META, array() );
		$changed = false;
		foreach ( $ids as $id ) {
			if ( ! isset( $meta[ $id ] ) && ! empty( $lib[ $id ]['title'] ) ) {
				$meta[ $id ] = array( 'title' => (string) $lib[ $id ]['title'] );
				$changed     = true;
			}
		}
		if ( $changed ) {
			update_option( Devenzi_Video_Feed::OPT_META, $meta, false );
		}
	}

	/**
	 * Copies known date, views and description into the video meta cache, so "Own selection" can show and sort
	 * them on page views without loading the library. Videos only ever added by link stay without them.
	 *
	 * @param string[] $ids Video IDs.
	 */
	public static function lend_stats( array $ids ) {
		$lib     = get_option( self::OPT, array() );
		$meta    = get_option( Devenzi_Video_Feed::OPT_META, array() );
		$changed = false;
		foreach ( $ids as $id ) {
			if ( empty( $lib[ $id ] ) ) {
				continue;
			}
			// A link whose title is not fetched yet gets its entry now; fetch_meta() still asks for the title.
			if ( ! isset( $meta[ $id ] ) ) {
				$meta[ $id ] = array(
					'title'   => (string) ( $lib[ $id ]['title'] ?? '' ),
					'checked' => 0,
				);
				$changed     = true;
			}
			foreach ( array(
				'published' => 'sort_published',
				'views'     => 'sort_views',
			) as $from => $to ) {
				$value = isset( $lib[ $id ][ $from ] ) ? (int) $lib[ $id ][ $from ] : 0;
				if ( $value && ( ! isset( $meta[ $id ][ $to ] ) || (int) $meta[ $id ][ $to ] !== $value ) ) {
					$meta[ $id ][ $to ] = $value;
					$changed            = true;
				}
			}
			$desc = isset( $lib[ $id ]['desc'] ) ? (string) $lib[ $id ]['desc'] : '';
			if ( '' !== $desc && ( $meta[ $id ]['desc'] ?? '' ) !== $desc ) {
				$meta[ $id ]['desc'] = $desc;
				$changed             = true;
			}
		}
		if ( $changed ) {
			update_option( Devenzi_Video_Feed::OPT_META, $meta, false );
		}
	}

	/**
	 * Video IDs hidden in every gallery.
	 *
	 * @return string[]
	 */
	public static function hidden() {
		return array_values( array_filter( (array) get_option( self::OPT_HIDDEN, array() ), 'is_string' ) );
	}

	/**
	 * Hides videos everywhere, or shows them again.
	 *
	 * @param string[] $ids  Video IDs.
	 * @param bool     $hide Hide (true) or show again (false).
	 */
	public static function set_hidden( array $ids, $hide ) {
		$ids    = array_filter( array_map( array( 'Devenzi_Video_Feed', 'video_id' ), $ids ) );
		$hidden = self::hidden();
		$hidden = $hide ? array_merge( $hidden, $ids ) : array_diff( $hidden, $ids );
		update_option( self::OPT_HIDDEN, array_values( array_unique( $hidden ) ), true );
	}

	/**
	 * The sources the galleries load, with what they brought: one row per channel feed or playlist, also for the
	 * ones no gallery loads any more but whose videos are still in the library.
	 *
	 * "New" counts the videos that arrived after the first load of a source: the first load brings up to 15 at
	 * once, which says nothing about how often the channel publishes.
	 *
	 * @param array    $galleries Galleries ( slug => gallery ).
	 * @param int|null $now       Time to count from (for the tests).
	 * @return array[] Rows: key, kind (channel|playlist), content (videos|shorts|all|''), id, name, url, loaded,
	 *                 fetched, error, known, since, fresh, last_new, newest, newest_id, galleries ( slug => name ).
	 */
	public static function source_overview( array $galleries, $now = null ) {
		$now   = null === $now ? time() : (int) $now;
		$feeds = Devenzi_Video_Feed::status();
		$rows  = array();
		$add   = function ( $key ) use ( &$rows, $feeds ) {
			if ( isset( $rows[ $key ] ) || ( 0 !== strpos( $key, 'channel:' ) && 0 !== strpos( $key, 'playlist:' ) ) ) {
				return;
			}
			$channel = 0 === strpos( $key, 'channel:' );
			$parts   = $channel ? array_pad( explode( '|', substr( $key, 8 ), 2 ), 2, 'videos' ) : array( substr( $key, 9 ), '' );
			$feed    = isset( $feeds[ $key ] ) ? (array) $feeds[ $key ] : array();
			$paths   = array(
				'shorts' => '/shorts',
				'all'    => '',
			);
			$rows[ $key ] = array(
				'key'       => $key,
				'kind'      => $channel ? 'channel' : 'playlist',
				'content'   => $channel ? (string) $parts[1] : '',
				'id'        => (string) $parts[0],
				'name'      => isset( $feed['title'] ) ? (string) $feed['title'] : '',
				'url'       => $channel ? 'https://www.youtube.com/channel/' . rawurlencode( $parts[0] ) . ( isset( $paths[ $parts[1] ] ) ? $paths[ $parts[1] ] : '/videos' ) : 'https://www.youtube.com/playlist?list=' . rawurlencode( $parts[0] ),
				'loaded'    => isset( $feeds[ $key ] ),
				'fetched'   => isset( $feed['fetched'] ) ? (int) $feed['fetched'] : 0,
				'error'     => isset( $feed['error'] ) ? (string) $feed['error'] : '',
				'known'     => 0,
				'since'     => 0,
				'fresh'     => 0,
				'last_new'  => 0,
				'newest'    => 0,
				'newest_id' => '',
				'galleries' => array(),
			);
		};
		foreach ( $galleries as $slug => $g ) {
			$keys = array( Devenzi_Video_Sources::feed_key( $g ) );
			/** This filter is documented in includes/class-devenzi-video-sources.php */
			$keys = array_merge( $keys, (array) apply_filters( 'devenzi_video_gallery_feed_keys', array(), $g ) );
			foreach ( array_filter( $keys ) as $key ) {
				$add( $key );
				if ( isset( $rows[ $key ] ) ) {
					$rows[ $key ]['galleries'][ (string) $slug ] = ! empty( $g['name'] ) ? (string) $g['name'] : (string) $slug;
				}
			}
		}
		foreach ( array_keys( $feeds ) as $key ) {
			$add( (string) $key );
		}
		$lib = self::entries();
		// Which videos each source brought, and when they arrived.
		$seen = array();
		foreach ( $lib as $id => $v ) {
			foreach ( array_keys( (array) ( isset( $v['from'] ) ? $v['from'] : array() ) ) as $key ) {
				$key = (string) $key;
				$add( $key );
				if ( ! isset( $rows[ $key ] ) ) {
					continue;
				}
				if ( '' === $rows[ $key ]['name'] && '' !== (string) $v['from'][ $key ] ) {
					$rows[ $key ]['name'] = (string) $v['from'][ $key ];
				}
				$seen[ $key ][] = array( (int) ( isset( $v['added'] ) ? $v['added'] : 0 ), (int) ( isset( $v['published'] ) ? $v['published'] : 0 ), (string) $id );
			}
		}
		foreach ( $seen as $key => $list ) {
			$row          = &$rows[ $key ];
			$row['known'] = count( $list );
			$row['since'] = min( array_column( $list, 0 ) );
			foreach ( $list as $video ) {
				list( $added, $published, $id ) = $video;
				// Arrived later than the first load (an hour leaves room for a slow first refresh).
				if ( $added > $row['since'] + HOUR_IN_SECONDS ) {
					$row['last_new'] = max( $row['last_new'], $added );
					$row['fresh']   += $added >= $now - 30 * DAY_IN_SECONDS ? 1 : 0;
				}
				if ( $published > $row['newest'] ) {
					$row['newest']    = $published;
					$row['newest_id'] = $id;
				}
			}
			if ( '' === $row['newest_id'] && $list ) {
				$row['newest_id'] = $list[0][2];
			}
			unset( $row );
		}
		// Sources in use first, then by name; the ones no gallery loads any more at the end.
		uasort(
			$rows,
			static function ( $a, $b ) {
				if ( $a['loaded'] !== $b['loaded'] ) {
					return $a['loaded'] ? -1 : 1;
				}
				return strcasecmp( $a['name'] . $a['content'], $b['name'] . $b['content'] );
			}
		);
		return array_values( $rows );
	}

	/**
	 * Videos currently in loaded feeds and manual galleries, with their sources.
	 *
	 * @return array [ id => [ title, published, short, views, from => [ key => label ] ] ]
	 */
	private static function live() {
		$out = array();
		foreach ( Devenzi_Video_Feed::status() as $key => $feed ) {
			if ( empty( $feed['items'] ) ) {
				continue;
			}
			$label = ! empty( $feed['title'] ) ? (string) $feed['title'] : '';
			foreach ( (array) $feed['items'] as $item ) {
				if ( empty( $item['id'] ) ) {
					continue;
				}
				$id = (string) $item['id'];
				if ( ! isset( $out[ $id ] ) ) {
					$out[ $id ] = array(
						'title'     => isset( $item['title'] ) ? (string) $item['title'] : '',
						'published' => isset( $item['published'] ) ? (int) $item['published'] : 0,
						'short'     => ! empty( $item['short'] ),
						'views'     => isset( $item['views'] ) ? (int) $item['views'] : 0,
						'likes'     => isset( $item['likes'] ) ? (int) $item['likes'] : 0,
						'desc'      => isset( $item['desc'] ) ? (string) $item['desc'] : '',
						'from'      => array(),
					);
				}
				$out[ $id ]['from'][ $key ] = $label;
			}
		}
		foreach ( Devenzi_Video_Settings::galleries() as $g ) {
			foreach ( Devenzi_Video_Sources::single_ids( $g ) as $id ) {
				$meta = Devenzi_Video_Feed::meta( $id );
				if ( ! empty( $meta['unavailable'] ) ) {
					continue;
				}
				if ( ! isset( $out[ $id ] ) ) {
					$out[ $id ] = array(
						'title'     => isset( $meta['title'] ) ? (string) $meta['title'] : '',
						'published' => 0,
						'short'     => false,
						'views'     => 0,
						'likes'     => 0,
						'from'      => array(),
					);
				}
				$out[ $id ]['from']['manual'] = '';
			}
		}
		return $out;
	}
}
