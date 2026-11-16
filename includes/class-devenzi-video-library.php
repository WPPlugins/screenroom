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
			if ( 'manual' !== $g['source'] ) {
				continue;
			}
			foreach ( (array) $g['videos'] as $id ) {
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
