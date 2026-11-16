<?php
/**
 * YouTube data: RSS feeds, oEmbed titles, channel handle resolution.
 *
 * Runs only in WP-Cron or the admin, never during a front-end request.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Fetches and parses YouTube data.
 */
final class Devenzi_Video_Feed {

	const OPT_FEEDS   = 'devenzi_video_feeds';      // [ key => [ items, fetched, error ] ].
	const OPT_HANDLES = 'devenzi_video_handles';    // [ normalized input => UC… ].
	const OPT_META    = 'devenzi_video_video_meta'; // [ video id => [ title ] ] for manual lists.
	const MAX_ITEMS   = 15;                // The YouTube feed never returns more.

	/**
	 * Extracts an 11-character video ID from a URL or returns the ID itself.
	 *
	 * @param string $input URL or ID.
	 * @return string
	 */
	public static function video_id( $input ) {
		$input = trim( (string) $input );
		if ( preg_match( '~^[A-Za-z0-9_-]{11}$~', $input ) ) {
			return $input;
		}
		if ( preg_match( '~(?:youtube(?:-nocookie)?\.com/(?:embed/|watch\?(?:.*&)?v=|v/|vi/|shorts/|live/)|youtu\.be/|ytimg\.com/vi/)([A-Za-z0-9_-]{11})~', $input, $m ) ) {
			return $m[1];
		}
		return '';
	}

	/**
	 * Extracts a playlist ID from a URL or returns the ID itself.
	 *
	 * @param string $input URL or ID.
	 * @return string
	 */
	public static function playlist_id( $input ) {
		$input = trim( (string) $input );
		if ( preg_match( '~[?&]list=([A-Za-z0-9_-]{10,64})~', $input, $m ) ) {
			return $m[1];
		}
		if ( preg_match( '~^(?:PL|UU|LL|FL|OL|RD)[A-Za-z0-9_-]{8,62}$~', $input ) ) {
			return $input;
		}
		return '';
	}

	/**
	 * Normalizes a channel input to a lookup key (@handle, c/name or user/name).
	 *
	 * @param string $input Raw input.
	 * @return string
	 */
	private static function normalize_channel_input( $input ) {
		$input = preg_replace( '~^https?://(?:www\.|m\.)?youtube\.com/~i', '', trim( (string) $input ) );

		if ( preg_match( '~^(c|user)/([^/?#]+)~i', $input, $m ) ) {
			return strtolower( $m[1] . '/' . $m[2] );
		}

		$handle = strtolower( ltrim( preg_replace( '~[/?#].*$~', '', $input ), '@' ) );
		return '' !== $handle ? '@' . $handle : '';
	}

	/**
	 * Resolves a channel input to its UC… ID.
	 *
	 * @param string $input        @handle, channel URL or channel ID.
	 * @param bool   $allow_remote Whether YouTube may be contacted (admin/cron only).
	 * @return string Channel ID or ''.
	 */
	public static function channel_id( $input, $allow_remote ) {
		$input = trim( (string) $input );

		if ( preg_match( '~(UC[A-Za-z0-9_-]{22})~', $input, $m ) ) {
			return $m[1];
		}

		$key = self::normalize_channel_input( $input );
		if ( '' === $key ) {
			return '';
		}

		$map = get_option( self::OPT_HANDLES, array() );
		if ( ! empty( $map[ $key ] ) ) {
			return $map[ $key ];
		}
		if ( ! $allow_remote ) {
			return '';
		}

		$id = self::resolve_channel_remote( $key );
		if ( $id ) {
			$map[ $key ] = $id;
			update_option( self::OPT_HANDLES, $map, false );
		}
		return $id;
	}

	/**
	 * Whether the input is an @handle or /c/ link without a channel ID.
	 *
	 * @param string $input Raw input.
	 * @return bool
	 */
	public static function is_handle( $input ) {
		$input = trim( (string) $input );
		if ( '' === $input || preg_match( '~UC[A-Za-z0-9_-]{22}~', $input ) ) {
			return false;
		}
		return false !== strpos( $input, '@' ) || (bool) preg_match( '~youtube\.com/c/~i', $input );
	}

	/**
	 * Whether @handles can be resolved here (requires Pro with an API key).
	 *
	 * @return bool
	 */
	public static function handles_resolvable() {
		/**
		 * Filters whether devenzi_video_resolve_channel can resolve @handles.
		 *
		 * @param bool $can False in the free version.
		 */
		return (bool) apply_filters( 'devenzi_video_handles_resolvable', false );
	}

	/**
	 * Help text explaining how to find a channel ID instead of an @handle.
	 *
	 * @return string
	 */
	public static function handle_help() {
		return __( 'Screenroom shows a channel by its ID (it starts with “UC”), not by its @name: without a YouTube API key the @name cannot be looked up. Your own channel: youtube.com/account_advanced shows the ID. Any channel: on its page under “more” → “Share channel” → “Copy channel ID”. A playlist link or a list of video links works too.', 'screenroom' );
	}

	/**
	 * Resolves a channel ID without scraping: legacy usernames via the feed, @handles only via the filter.
	 *
	 * @param string $key Normalized input.
	 * @return string
	 */
	private static function resolve_channel_remote( $key ) {
		$id = '';
		if ( 0 === strpos( $key, 'user/' ) ) {
			$response = wp_remote_get(
				'https://www.youtube.com/feeds/videos.xml?user=' . rawurlencode( substr( $key, 5 ) ),
				array(
					'timeout'    => 10,
					'user-agent' => 'Screenroom/' . DEVENZI_VIDEO_VERSION . '; ' . home_url( '/' ),
				)
			);
			if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response )
				&& preg_match( '~<yt:channelId>(?:UC)?([A-Za-z0-9_-]{22})</yt:channelId>~', wp_remote_retrieve_body( $response ), $m ) ) {
				$id = 'UC' . $m[1];
			}
		}
		/**
		 * Filters the channel ID for an input without one (Pro resolves @handles via the API).
		 *
		 * @param string $id  Channel ID found so far, or ''.
		 * @param string $key Normalized input: "@handle", "user/name" or "c/name".
		 */
		return (string) apply_filters( 'devenzi_video_resolve_channel', $id, $key );
	}

	/**
	 * Cache key of a feed.
	 *
	 * @param string $type   channel|playlist.
	 * @param string $id     Channel or playlist ID.
	 * @param string $content videos|shorts|all (channels only).
	 * @return string
	 */
	public static function key( $type, $id, $content = '' ) {
		return 'channel' === $type ? 'channel:' . $id . '|' . $content : 'playlist:' . $id;
	}

	/**
	 * Feed URL for a cache key.
	 *
	 * @param string $key Cache key.
	 * @return string
	 */
	public static function url_for_key( $key ) {
		if ( 0 === strpos( $key, 'playlist:' ) ) {
			return 'https://www.youtube.com/feeds/videos.xml?playlist_id=' . rawurlencode( substr( $key, 9 ) );
		}

		list( $channel, $content ) = array_pad( explode( '|', substr( $key, 8 ), 2 ), 2, 'videos' );
		$base                      = substr( $channel, 2 );

		switch ( $content ) {
			case 'all':
				return 'https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode( $channel );
			case 'shorts':
				return 'https://www.youtube.com/feeds/videos.xml?playlist_id=UUSH' . rawurlencode( $base );
			default:
				return 'https://www.youtube.com/feeds/videos.xml?playlist_id=UULF' . rawurlencode( $base );
		}
	}

	/**
	 * Cached items of a feed (never fetches).
	 *
	 * @param string $key Cache key.
	 * @return array|null Items, or null if the feed has never been fetched.
	 */
	public static function cached( $key ) {
		$feeds = get_option( self::OPT_FEEDS, array() );
		return isset( $feeds[ $key ] ) && $feeds[ $key ]['fetched'] ? (array) $feeds[ $key ]['items'] : null;
	}

	/**
	 * Status of all cached feeds.
	 *
	 * @return array
	 */
	public static function status() {
		return get_option( self::OPT_FEEDS, array() );
	}

	/**
	 * Fetches a feed and stores the result. On failure the previous items are kept.
	 *
	 * @param string $key Cache key.
	 * @return array|WP_Error Items or error.
	 */
	public static function refresh( $key ) {
		$title   = '';
		$channel = '';
		$items   = self::fetch( self::url_for_key( $key ), false !== strpos( $key, '|shorts' ), $title, $channel );
		$feeds   = get_option( self::OPT_FEEDS, array() );

		if ( ! isset( $feeds[ $key ] ) ) {
			$feeds[ $key ] = array(
				'items'   => array(),
				'fetched' => 0,
				'error'   => '',
				'title'   => '',
			);
		}

		$had = ! empty( $feeds[ $key ]['items'] );
		if ( is_wp_error( $items ) ) {
			$feeds[ $key ]['error'] = $items->get_error_message();
		} elseif ( ! $items && $had && time() - (int) ( $feeds[ $key ]['empty_since'] ?? time() ) < DAY_IN_SECONDS ) {
			// An empty answer after a full one is more often a YouTube hiccup than a channel without videos: the
			// last list stays for a day, then the empty one counts.
			$feeds[ $key ]['empty_since'] = (int) ( $feeds[ $key ]['empty_since'] ?? time() );
			$feeds[ $key ]['error']       = __( 'YouTube answered with an empty list – the last videos stay for now.', 'screenroom' );
			$items                        = new WP_Error( 'devenzi_video_empty', $feeds[ $key ]['error'] );
		} else {
			unset( $feeds[ $key ]['empty_since'] );
			$feeds[ $key ]['items']   = $items;
			$feeds[ $key ]['fetched'] = time();
			$feeds[ $key ]['error']   = '';
			$feeds[ $key ]['title']   = $title;
			$feeds[ $key ]['channel'] = $channel;
		}

		update_option( self::OPT_FEEDS, $feeds, false );
		return $items;
	}

	/**
	 * Removes cached feeds no gallery uses any more.
	 *
	 * @param array $keep Keys still in use.
	 */
	public static function prune( array $keep ) {
		$feeds = get_option( self::OPT_FEEDS, array() );
		$clean = array_intersect_key( $feeds, array_flip( $keep ) );
		if ( count( $clean ) !== count( $feeds ) ) {
			update_option( self::OPT_FEEDS, $clean, false );
		}
	}

	/**
	 * Name of a cached feed's channel or playlist.
	 *
	 * @param string $key Cache key.
	 * @return string
	 */
	public static function title( $key ) {
		$feeds = get_option( self::OPT_FEEDS, array() );
		return isset( $feeds[ $key ]['title'] ) ? (string) $feeds[ $key ]['title'] : '';
	}

	/**
	 * ID of the channel a cached feed belongs to (for a playlist: its owner), or '' before the next fetch.
	 *
	 * @param string $key Cache key.
	 * @return string
	 */
	public static function channel( $key ) {
		$feeds = get_option( self::OPT_FEEDS, array() );
		return isset( $feeds[ $key ]['channel'] ) ? (string) $feeds[ $key ]['channel'] : '';
	}

	/**
	 * Downloads and parses a feed.
	 *
	 * @param string $url       Feed URL.
	 * @param bool   $all_short Mark every item as a Short.
	 * @param string $title     Receives the channel or playlist name.
	 * @param string $channel   Receives the ID of the channel the feed belongs to.
	 * @return array|WP_Error
	 */
	public static function fetch( $url, $all_short = false, &$title = '', &$channel = '' ) {
		$response = wp_remote_get(
			$url,
			array(
				'timeout'    => 8,
				'user-agent' => 'Screenroom/' . DEVENZI_VIDEO_VERSION . '; ' . home_url( '/' ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		if ( 200 !== $code ) {
			return self::http_error( $url, $code );
		}

		return self::parse( wp_remote_retrieve_body( $response ), $all_short, $title, $channel );
	}

	/**
	 * Turns a failed feed response into a readable error.
	 *
	 * YouTube also returns 404 intermittently for public playlists, so the message covers both cases.
	 *
	 * @param string $url  Feed URL.
	 * @param int    $code HTTP status code.
	 * @return WP_Error
	 */
	public static function http_error( $url, $code ) {
		// Channel uploads are served as UULF/UUSH playlists.
		$channel = false !== strpos( $url, 'channel_id=' ) || preg_match( '~playlist_id=UU(?:LF|SH)~', $url );
		if ( 404 === $code && ! $channel ) {
			return new WP_Error( 'devenzi_video_playlist_not_found', __( 'YouTube does not show this playlist. Private playlists – and your own lists like “Watch later” or “Liked videos” – cannot appear on a website: set the playlist to “Public” in YouTube, or show your channel instead. If it is public already, YouTube is only not answering for a moment – Screenroom tries again by itself.', 'screenroom' ) );
		}
		if ( 404 === $code ) {
			return new WP_Error( 'devenzi_video_channel_not_found', __( 'YouTube shows no public videos for this channel. Please check the link – if the channel only has Shorts, choose “Shorts”. If the link is right, YouTube is only not answering for a moment – Screenroom tries again by itself.', 'screenroom' ) );
		}
		if ( $code >= 500 ) {
			/* translators: %d: HTTP status code. */
			return new WP_Error( 'devenzi_video_http', sprintf( __( 'YouTube is not answering right now (error %d). Screenroom tries again by itself.', 'screenroom' ), $code ) );
		}
		/* translators: %d: HTTP status code. */
		return new WP_Error( 'devenzi_video_http', sprintf( __( 'YouTube answered with HTTP %d. Please check the channel or playlist.', 'screenroom' ), $code ) );
	}

	/**
	 * Parses a YouTube Atom feed.
	 *
	 * @param string $xml       Feed body.
	 * @param bool   $all_short Mark every item as a Short.
	 * @param string $title     Receives the channel or playlist name.
	 * @param string $channel   Receives the ID of the channel the feed belongs to.
	 * @return array|WP_Error List of [ id, title, published, short, views ].
	 */
	public static function parse( $xml, $all_short = false, &$title = '', &$channel = '' ) {
		if ( ! function_exists( 'simplexml_load_string' ) ) {
			return new WP_Error( 'devenzi_video_xml', __( 'The PHP extension SimpleXML is missing on this server.', 'screenroom' ) );
		}

		$previous = libxml_use_internal_errors( true );
		$feed     = simplexml_load_string( (string) $xml );
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		if ( ! $feed ) {
			return new WP_Error( 'devenzi_video_xml', __( 'The YouTube feed could not be read.', 'screenroom' ) );
		}

		// Upload playlists (UU…) are titled just "Videos", so prefer the author name there.
		$title = isset( $feed->author->name ) ? (string) $feed->author->name : '';
		if ( preg_match( '~^yt:playlist:(?!UU)~', (string) $feed->id ) && isset( $feed->title ) ) {
			$title = (string) $feed->title;
		}
		$title = wp_strip_all_tags( $title );

		// Channel and playlist feeds name the channel they belong to.
		$own     = $feed->children( 'http://www.youtube.com/xml/schemas/2015' );
		$channel = isset( $own->channelId ) && preg_match( '~^UC[A-Za-z0-9_-]{22}$~', (string) $own->channelId ) ? (string) $own->channelId : ''; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase

		$items = array();
		foreach ( $feed->entry as $entry ) {
			$yt   = $entry->children( 'http://www.youtube.com/xml/schemas/2015' );
			$rss  = $entry->children( 'http://search.yahoo.com/mrss/' );
			$stat = isset( $rss->group->community->statistics ) ? $rss->group->community->statistics->attributes() : null;
			// The feed's star rating counts the likes.
			$star = isset( $rss->group->community->starRating ) ? $rss->group->community->starRating->attributes() : null; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$id   = (string) $yt->videoId; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase
			$href = isset( $entry->link ) ? (string) $entry->link->attributes()->href : '';

			if ( ! preg_match( '~^[A-Za-z0-9_-]{11}$~', $id ) ) {
				continue;
			}

			$published = strtotime( (string) $entry->published );
			$items[]   = array(
				'id'        => $id,
				'title'     => wp_strip_all_tags( (string) $entry->title ),
				'published' => $published ? $published : 0,
				'short'     => $all_short || false !== strpos( $href, '/shorts/' ),
				'views'     => $stat && isset( $stat['views'] ) ? (int) $stat['views'] : 0,
				'likes'     => $star && isset( $star['count'] ) ? (int) $star['count'] : 0,
				'desc'      => self::excerpt( isset( $rss->group->description ) ? (string) $rss->group->description : '' ),
				'chapters'  => self::chapters( isset( $rss->group->description ) ? (string) $rss->group->description : '' ),
			);

			if ( count( $items ) >= self::MAX_ITEMS ) {
				break;
			}
		}

		return $items;
	}

	/**
	 * Parses chapters from description timestamps, using YouTube's rules: start at 0:00, at least three, ascending.
	 *
	 * @param string $text Description.
	 * @return array [ [ seconds, label ], … ] (at most 60), or an empty array.
	 */
	public static function chapters( $text ) {
		$out = array();
		foreach ( (array) preg_split( '/\R/u', wp_strip_all_tags( (string) $text ) ) as $line ) {
			if ( preg_match( '~^\s*[(\[]?(?:(\d{1,2}):)?(\d{1,2}):(\d{2})[)\]]?\s*[-–—:|.]?\s*(\S.{0,88}?)\s*$~u', (string) $line, $m ) ) {
				$out[] = array( (int) $m[1] * 3600 + (int) $m[2] * 60 + (int) $m[3], $m[4] );
			}
		}
		if ( count( $out ) < 3 || 0 !== $out[0][0] ) {
			return array();
		}
		$count = count( $out );
		for ( $i = 1; $i < $count; $i++ ) {
			if ( $out[ $i ][0] <= $out[ $i - 1 ][0] ) {
				return array();
			}
		}
		return array_slice( $out, 0, 60 );
	}

	/**
	 * Short plain-text version of a video description (first 300 characters).
	 *
	 * @param string $text Description.
	 * @return string
	 */
	private static function excerpt( $text ) {
		$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $text ) ) );
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $text ) > 300 ) {
			return rtrim( mb_substr( $text, 0, 299 ) ) . '…';
		}
		return strlen( $text ) > 300 ? rtrim( substr( $text, 0, 299 ) ) . '…' : $text;
	}

	/**
	 * Cached meta of a video.
	 *
	 * @param string $id Video ID.
	 * @return array
	 */
	public static function meta( $id ) {
		$meta = get_option( self::OPT_META, array() );
		return isset( $meta[ $id ] ) ? (array) $meta[ $id ] : array();
	}

	/**
	 * Fetches missing titles via oEmbed.
	 *
	 * @param array $ids   Video IDs.
	 * @param int   $limit Maximum requests in this run.
	 */
	public static function fetch_meta( array $ids, $limit = 20 ) {
		$meta    = get_option( self::OPT_META, array() );
		$changed = false;

		foreach ( $ids as $id ) {
			if ( $limit <= 0 ) {
				break;
			}
			// Known titles stay. A video that was private or deleted is asked again after a day (it may be back),
			// one without a title because YouTube was busy after an hour.
			if ( isset( $meta[ $id ] ) ) {
				$m     = (array) $meta[ $id ];
				$since = time() - (int) ( $m['checked'] ?? 0 );
				$due   = ! empty( $m['unavailable'] ) ? $since > DAY_IN_SECONDS : ( '' === (string) ( $m['title'] ?? '' ) && $since > HOUR_IN_SECONDS );
				if ( ! $due ) {
					continue;
				}
			}
			--$limit;

			$response = wp_remote_get(
				'https://www.youtube.com/oembed?format=json&url=' . rawurlencode( 'https://www.youtube.com/watch?v=' . $id ),
				array( 'timeout' => 6 )
			);
			if ( is_wp_error( $response ) ) {
				continue;
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$data = json_decode( wp_remote_retrieve_body( $response ), true );

			// Private or deleted videos are noted too, with the time, so they are asked again only later. A busy
			// YouTube (429, 5xx) changes nothing that was known.
			$old         = isset( $meta[ $id ] ) ? (array) $meta[ $id ] : array();
			$meta[ $id ] = array_merge(
				$old,
				array(
					'title'       => 200 === $code && ! empty( $data['title'] ) ? Devenzi_Video_Settings::text( $data['title'] ) : (string) ( $old['title'] ?? '' ),
					'unavailable' => 200 === $code ? false : ( in_array( $code, array( 401, 403, 404 ), true ) ? true : ! empty( $old['unavailable'] ) ),
					'checked'     => time(),
				)
			);
			$changed     = true;
		}

		if ( $changed ) {
			update_option( self::OPT_META, $meta, false );
		}
	}
}
