<?php
/**
 * Moving in from another YouTube plugin: reads what that plugin has set up on this site and makes galleries of it.
 *
 * Two plugins so far: "Feeds for YouTube" (Smash Balloon; feeds in the table {prefix}sby_feeds, settings as JSON)
 * and "Embed Plus for YouTube" (no central list; playlists and channels sit in [embedyt] shortcodes on the pages).
 * Nothing of the other plugin is changed. What was imported is remembered, so the other plugin's shortcodes keep
 * showing videos once it is deactivated: Screenroom answers them with the matching gallery.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Finds, imports and stands in for other YouTube plugins.
 */
final class Devenzi_Video_Import {

	const OPT   = 'devenzi_video_imported';     // [ plugin key => [ their id => our gallery slug ] ].
	const CACHE = 'devenzi_video_import_found'; // What the scan of the pages found (Embed Plus), for an hour.
	const MARK  = '_';                          // Entry of a plugin Screenroom stands in for without a gallery made.

	/**
	 * The plugins Screenroom can move in from: key => [ name, shortcode tag ].
	 *
	 * @return array
	 */
	public static function plugins() {
		return array(
			'sby'       => array( 'Feeds for YouTube', 'youtube-feed' ),
			'embedplus' => array( 'Embed Plus for YouTube', 'embedyt' ),
		);
	}

	/**
	 * What was imported so far.
	 *
	 * @return array [ plugin key => [ their id => slug ] ]
	 */
	public static function imported() {
		$map = get_option( self::OPT, array() );
		return is_array( $map ) ? $map : array();
	}

	/**
	 * Everything found on this site, per plugin; plugins without anything are left out.
	 *
	 * @return array [ key => [ 'name' => string, 'items' => array, 'singles' => int ] ]
	 */
	public static function all_found() {
		$out = array();
		foreach ( self::plugins() as $key => $info ) {
			$found = 'sby' === $key ? self::found_sby() : self::found_embedplus();
			if ( $found['items'] || $found['singles'] ) {
				$out[ $key ] = array( 'name' => $info[0] ) + $found;
			}
		}
		return $out;
	}

	/**
	 * Marks the items that are galleries already.
	 *
	 * @param string $key   Plugin key.
	 * @param array  $items Found items.
	 * @return array
	 */
	private static function with_slugs( $key, array $items ) {
		$map = self::imported();
		$map = isset( $map[ $key ] ) ? (array) $map[ $key ] : array();
		foreach ( $items as $i => $item ) {
			$slug                = isset( $map[ $item['id'] ] ) && self::MARK !== $item['id'] ? (string) $map[ $item['id'] ] : '';
			$now                 = $slug ? Devenzi_Video_Settings::gallery( $slug ) : null;
			$items[ $i ]['slug'] = $now ? $now['slug'] : '';
		}
		return $items;
	}

	/**
	 * Our layout for one of theirs.
	 *
	 * @param string $theirs grid, gallery, list or carousel.
	 * @return string
	 */
	private static function layout( $theirs ) {
		$map = array(
			'grid'     => 'grid',
			'gallery'  => 'playlist', // A player with the other videos below it.
			'list'     => 'list',
			'carousel' => 'slider',
		);
		return isset( $map[ $theirs ] ) ? $map[ $theirs ] : 'grid';
	}

	/**
	 * A setting that may be a string, a comma list or an array: its first value.
	 *
	 * @param mixed $value Setting.
	 * @return string
	 */
	private static function first( $value ) {
		if ( is_array( $value ) ) {
			$value = reset( $value );
		}
		$parts = preg_split( '/[\s,]+/', trim( (string) $value ) );
		return isset( $parts[0] ) ? (string) $parts[0] : '';
	}

	/**
	 * The channel of an account connected in "Feeds for YouTube": a feed without a channel of its own shows it.
	 * Only the channel ID is read, nothing else of the account.
	 *
	 * @param mixed $id The account a feed names (setting "id"), or empty for the first one.
	 * @return string Channel ID, or ''.
	 */
	private static function sby_account_channel( $id = '' ) {
		$settings = get_option( 'sby_settings', array() );
		$accounts = is_array( $settings ) && isset( $settings['connected_accounts'] ) && is_array( $settings['connected_accounts'] ) ? $settings['connected_accounts'] : array();
		$id       = self::first( $id );
		if ( '' !== $id && preg_match( '/^UC[A-Za-z0-9_-]{22}$/', $id ) ) {
			return $id;
		}
		if ( '' !== $id && isset( $accounts[ $id ] ) ) {
			$accounts = array( $accounts[ $id ] );
		}
		foreach ( $accounts as $account ) {
			if ( is_array( $account ) && ! empty( $account['channel_id'] ) && preg_match( '/^UC[A-Za-z0-9_-]{22}$/', (string) $account['channel_id'] ) ) {
				return (string) $account['channel_id'];
			}
		}
		return '';
	}

	/**
	 * One feed of "Feeds for YouTube" as an item to import.
	 *
	 * @param string $id   Their feed ID, or "legacy".
	 * @param string $name Their name of the feed.
	 * @param array  $s    Their settings.
	 * @return array
	 */
	private static function sby_item( $id, $name, array $s ) {
		$type = isset( $s['type'] ) && '' !== (string) $s['type'] ? (string) $s['type'] : 'channel';
		$item = array(
			'id'        => (string) $id,
			'name'      => '' !== trim( (string) $name ) ? (string) $name : sprintf( 'Feed %s', $id ),
			'source'    => '',
			'value'     => '',
			'content'   => '',
			'more'      => 0,
			'layout'    => self::layout( isset( $s['layout'] ) ? (string) $s['layout'] : 'grid' ),
			'count'     => max( 1, isset( $s['num'] ) ? (int) $s['num'] : 9 ),
			'subscribe' => ! isset( $s['showsubscribe'] ) || ! empty( $s['showsubscribe'] ) ? 1 : 0,
			'ok'        => true,
			'why'       => '',
			'named'     => '' !== trim( (string) $name ),
		);
		// A channel feed names its channel, or shows the channel of the connected account. A Shorts feed keeps
		// its channel under "shorts".
		$of      = 'shorts' === $type ? 'shorts' : 'channel';
		$named   = isset( $s[ $of ] ) ? array_values( array_filter( is_array( $s[ $of ] ) ? array_map( 'strval', $s[ $of ] ) : (array) preg_split( '/[\s,]+/', trim( (string) $s[ $of ] ) ), 'strlen' ) ) : array();
		$channel = $named ? $named[0] : self::sby_account_channel( isset( $s['id'] ) ? $s['id'] : '' );
		if ( in_array( $type, array( 'channel', 'shorts' ), true ) && '' !== $channel ) {
			$item['source'] = 'channel';
			$item['value']  = $channel;
			$item['more']   = max( 0, count( $named ) - 1 );
			if ( 'shorts' === $type ) {
				$item['content'] = 'shorts';
				$item['layout']  = 'shorts';
			}
		} elseif ( 'playlist' === $type && '' !== self::first( isset( $s['playlist'] ) ? $s['playlist'] : '' ) ) {
			$item['source'] = 'playlist';
			$item['value']  = self::first( $s['playlist'] );
		} elseif ( 'single' === $type && ! empty( $s['single'] ) ) {
			$item['source'] = 'manual';
			$item['value']  = Devenzi_Video_Settings::parse_video_list( is_array( $s['single'] ) ? implode( "\n", $s['single'] ) : str_replace( ',', "\n", (string) $s['single'] ) );
			$item['ok']     = (bool) $item['value'];
		} else {
			$item['ok'] = false;
		}
		if ( ! $item['ok'] ) {
			$item['why'] = in_array( $type, array( 'search', 'live', 'favorites' ), true )
				? __( 'Search, live and favorites feeds have no counterpart in Screenroom.', 'screenroom' )
				: __( 'No channel, playlist or videos are set in this feed.', 'screenroom' );
		}
		return $item;
	}

	/**
	 * Feeds of "Feeds for YouTube".
	 *
	 * @return array [ items, singles ]
	 */
	public static function found_sby() {
		global $wpdb;
		$items = array();
		$table = $wpdb->prefix . 'sby_feeds';
		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- Reads another plugin's table; its name is built from the prefix only.
		if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
			foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT id, feed_name, settings FROM %i ORDER BY id LIMIT 200', $table ), ARRAY_A ) as $row ) {
				$s = json_decode( (string) $row['settings'], true );
				if ( is_array( $s ) ) {
					$items[] = self::sby_item( (string) (int) $row['id'], (string) $row['feed_name'], $s );
				}
			}
		}
		// phpcs:enable
		// The feed from before their feed builder: one set of settings for every [youtube-feed] without "feed=".
		$legacy = get_option( 'sby_legacy_feed_settings', false );
		$legacy = is_string( $legacy ) ? json_decode( $legacy, true ) : get_option( 'sby_settings', array() );
		// Their own mark that pages still use the shortcode without a number.
		$status = get_option( 'sby_statuses', array() );
		$in_use = is_array( $status ) && ! empty( $status['support_legacy_shortcode'] );
		if ( is_array( $legacy ) && ( ! empty( $legacy['channel'] ) || ! empty( $legacy['playlist'] ) || ( $in_use && '' !== self::sby_account_channel() ) ) ) {
			$items[] = self::sby_item( 'legacy', __( 'First feed (without a number)', 'screenroom' ), $legacy );
		}
		return array(
			'items'   => self::with_slugs( 'sby', $items ),
			'singles' => 0,
		);
	}

	/**
	 * What an [embedyt] shortcode points at.
	 *
	 * @param string $content The address between the tags.
	 * @return array [ kind: list|video|live|'', id, layout ]
	 */
	public static function embedplus_target( $content ) {
		$url   = trim( html_entity_decode( wp_strip_all_tags( (string) $content ), ENT_QUOTES ) );
		$query = array();
		wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		$path = (string) wp_parse_url( $url, PHP_URL_PATH );
		if ( false !== strpos( $path, 'live_stream' ) ) {
			return array( 'live', '', '' );
		}
		if ( ! empty( $query['list'] ) && preg_match( '/^[A-Za-z0-9_-]{10,}$/', (string) $query['list'] ) ) {
			return array( 'list', (string) $query['list'], isset( $query['layout'] ) ? (string) $query['layout'] : '' );
		}
		$id = Devenzi_Video_Feed::video_id( $url );
		return $id ? array( 'video', $id, '' ) : array( '', '', '' );
	}

	/**
	 * The addresses in the [embedyt] shortcodes of a text. In the comment of their block "&" is written "&".
	 *
	 * @param string $content Post content.
	 * @return string[]
	 */
	private static function embedplus_inners( $content ) {
		$content = str_replace( array( '&', '=' ), array( '&', '=' ), $content );
		return preg_match_all( '~\[embedyt\](.*?)\[/embedyt\]~s', $content, $m ) ? $m[1] : array();
	}

	/**
	 * Playlists and channels in the [embedyt] shortcodes of "Embed Plus for YouTube".
	 *
	 * @return array [ items, singles: number of single-video shortcodes ]
	 */
	public static function found_embedplus() {
		// Without a trace of the plugin there is nothing to look for on the pages.
		if ( false === get_option( 'youtubeprefs_alloptions', false ) && ! shortcode_exists( 'embedyt' ) && empty( self::imported()['embedplus'] ) ) {
			return array(
				'items'   => array(),
				'singles' => 0,
			);
		}
		$found = get_transient( self::CACHE );
		if ( ! is_array( $found ) ) {
			global $wpdb;
			$found = array(
				'lists'   => array(),
				'singles' => 0,
			);
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- One scan for the shortcode, cached for an hour.
			$posts = (array) $wpdb->get_col( "SELECT post_content FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','private','future','pending') AND post_type <> 'revision' AND post_content LIKE '%[embedyt]%' LIMIT 500" );
			foreach ( $posts as $content ) {
				// Their block keeps the shortcode twice (in its comment and as its content): each playlist and
				// video counts once per page.
				$seen = array();
				foreach ( self::embedplus_inners( (string) $content ) as $inner ) {
					$t = self::embedplus_target( $inner );
					if ( '' === $t[0] || isset( $seen[ $t[0] . $t[1] ] ) ) {
						continue;
					}
					$seen[ $t[0] . $t[1] ] = true;
					if ( 'list' === $t[0] ) {
						$found['lists'][ $t[1] ] = isset( $found['lists'][ $t[1] ] ) ? $found['lists'][ $t[1] ] + 1 : 1;
					} elseif ( 'video' === $t[0] ) {
						++$found['singles'];
					}
				}
			}
			set_transient( self::CACHE, $found, HOUR_IN_SECONDS );
		}
		$prefs = get_option( 'youtubeprefs_alloptions', array() );
		$count = is_array( $prefs ) && ! empty( $prefs['gallery_pagesize'] ) ? (int) $prefs['gallery_pagesize'] : 15;
		$items = array();
		$start = microtime( true );
		foreach ( (array) $found['lists'] as $list => $uses ) {
			$list    = (string) $list;
			$channel = 0 === strpos( $list, 'UU' ); // The uploads of a channel are the list "UU…" of the channel "UC…".
			$title   = self::list_title( $channel ? Devenzi_Video_Feed::key( 'channel', 'UC' . substr( $list, 2 ), 'videos' ) : Devenzi_Video_Feed::key( 'playlist', $list ), $start );
			$items[] = array(
				'id'        => $list,
				/* translators: %s: ID of a channel or playlist. */
				'name'      => '' !== $title ? $title : sprintf( $channel ? __( 'Channel %s', 'screenroom' ) : __( 'Playlist %s', 'screenroom' ), $channel ? 'UC' . substr( $list, 2 ) : $list ),
				'named'     => '' !== $title,
				'source'    => $channel ? 'channel' : 'playlist',
				'value'     => $channel ? 'UC' . substr( $list, 2 ) : $list,
				'content'   => '',
				'more'      => 0,
				'layout'    => 'playlist',
				'count'     => max( 1, $count ),
				'subscribe' => 1,
				'ok'        => true,
				'why'       => '',
				'uses'      => (int) $uses,
			);
		}
		$items = self::with_slugs( 'embedplus', $items );
		// Once imported, a line carries the name of its gallery, as the studio shows it.
		foreach ( $items as $i => $item ) {
			$g = '' !== $item['slug'] ? Devenzi_Video_Settings::gallery( $item['slug'] ) : null;
			if ( $g && '' !== (string) $g['name'] ) {
				$items[ $i ]['name'] = (string) $g['name'];
			}
		}
		return array(
			'items'   => $items,
			'singles' => (int) $found['singles'],
		);
	}

	/**
	 * Name of a channel or playlist that Embed Plus shows, from its YouTube feed: the cached one, or fetched now while
	 * the time for the whole list lasts (a few seconds; the rest keeps its ID until the next look). A feed that failed
	 * once is not asked again here: the import itself tries once more.
	 *
	 * @param string $feed  Feed key.
	 * @param float  $start When the list began.
	 * @return string '' if unknown.
	 */
	private static function list_title( $feed, $start ) {
		$title = (string) Devenzi_Video_Feed::title( $feed );
		if ( '' === $title && ! isset( Devenzi_Video_Feed::status()[ $feed ] ) && microtime( true ) - $start < 6 ) {
			Devenzi_Video_Feed::refresh( $feed );
			$title = (string) Devenzi_Video_Feed::title( $feed );
		}
		return $title;
	}

	/**
	 * Makes galleries of the chosen items.
	 *
	 * @param string   $key Plugin key.
	 * @param string[] $ids Their IDs; empty for everything that can be imported.
	 * @return array [ their id => our slug ] of the galleries made now.
	 */
	public static function run( $key, array $ids = array() ) {
		$plugins = self::plugins();
		if ( ! isset( $plugins[ $key ] ) ) {
			return array();
		}
		$found = 'sby' === $key ? self::found_sby() : self::found_embedplus();
		$map   = self::imported();
		$made  = array();
		$start = microtime( true );
		foreach ( $found['items'] as $item ) {
			if ( ! $item['ok'] || '' !== $item['slug'] || ( $ids && ! in_array( $item['id'], $ids, true ) ) ) {
				continue;
			}
			$g                   = Devenzi_Video_Settings::new_gallery();
			$g['name']           = Devenzi_Video_Settings::text( $item['name'] );
			$g['source']         = $item['source'];
			$g['layout']         = $item['layout'];
			$g['count']          = min( Devenzi_Video_Settings::max_count(), (int) $item['count'] );
			$g['show_subscribe'] = (int) $item['subscribe'];
			if ( 'list' === $g['layout'] ) {
				$g['show_desc'] = 1;
			}
			if ( ! empty( $item['content'] ) ) {
				$g['content'] = $item['content'];
			}
			if ( 'channel' === $item['source'] ) {
				$g['channel_input'] = Devenzi_Video_Settings::text( $item['value'] );
			} elseif ( 'playlist' === $item['source'] ) {
				$g['playlist_input'] = Devenzi_Video_Settings::text( $item['value'] );
			} else {
				$g['videos'] = (array) $item['value'];
			}
			$resolved = Devenzi_Video_Sources::resolve( $g );
			$g        = is_wp_error( $resolved ) ? $g : $resolved;
			// Embed Plus has no names for its galleries: take the channel's or playlist's own, where YouTube
			// answers in time (a few seconds for the whole import; the rest is named in the studio).
			if ( empty( $item['named'] ) && microtime( true ) - $start < 8 ) {
				$feed = Devenzi_Video_Sources::feed_key( $g );
				if ( $feed && null === Devenzi_Video_Feed::cached( $feed ) ) {
					Devenzi_Video_Feed::refresh( $feed );
				}
				$title = $feed ? (string) Devenzi_Video_Feed::title( $feed ) : '';
				if ( '' !== $title ) {
					$g['name'] = Devenzi_Video_Settings::text( $title );
				}
			}
			$slug     = Devenzi_Video_Settings::unique_slug( $g['name'] );
			Devenzi_Video_Settings::save_gallery( $slug, $g );
			$map[ $key ][ $item['id'] ] = $slug;
			$made[ $item['id'] ]        = $slug;
		}
		if ( $made ) {
			update_option( self::OPT, $map, true );
			Devenzi_Video_Plugin::refresh_now();
		}
		return $made;
	}

	/**
	 * Notes that Screenroom may answer a plugin's shortcodes once it is gone, without a gallery made: for a site
	 * that only has single videos in Embed Plus.
	 *
	 * @param string $key Plugin key.
	 */
	public static function take_over( $key ) {
		$map = self::imported();
		if ( isset( self::plugins()[ $key ] ) && empty( $map[ $key ] ) ) {
			$map[ $key ] = array( self::MARK => '' );
			update_option( self::OPT, $map, true );
		}
	}

	/**
	 * The blocks of the other plugins: block name => plugin key.
	 *
	 * @return array
	 */
	public static function blocks() {
		return array(
			'smashballoon/youtube-feed' => 'sby',       // Their block of today: { feedId }.
			'sby/sby-feed-block'        => 'sby',       // Their older block: { shortcodeSettings: 'feed="1"' }.
			'epyt/youtube'              => 'embedplus', // { shortcode: '[embedyt] …[/embedyt]' }.
		);
	}

	/**
	 * Stands in for the other plugins' shortcodes and blocks once those plugins are gone – only for plugins
	 * something was imported from, and never while the other plugin answers them itself. Runs after the other
	 * plugins have registered theirs (init, 20).
	 */
	public static function register_shortcodes() {
		$map = self::imported();
		foreach ( self::plugins() as $key => $info ) {
			if ( ! empty( $map[ $key ] ) && ! shortcode_exists( $info[1] ) ) {
				add_shortcode( $info[1], array( __CLASS__, 'stand_in' ) );
				// Embed Plus also turns the address of a playlist on a line of its own into a gallery, and
				// WordPress itself knows no such address.
				if ( 'embedplus' === $key ) {
					wp_embed_register_handler( 'devenzi_video_embedplus', '~^https?://(?:www\.)?youtube\.com/embed/?\?\S*list=\S+$~i', array( __CLASS__, 'embed_stand_in' ) );
				}
			}
		}
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}
		$registry = WP_Block_Type_Registry::get_instance();
		foreach ( self::blocks() as $name => $key ) {
			if ( ! empty( $map[ $key ] ) && ! $registry->is_registered( $name ) ) {
				register_block_type(
					$name,
					array(
						'attributes'      => array(
							'feedId'            => array( 'type' => 'string' ),
							'shortcodeSettings' => array( 'type' => 'string' ),
							'shortcode'         => array( 'type' => 'string' ),
						),
						'supports'        => array( 'inserter' => false ),
						'render_callback' => array( __CLASS__, 'block_stand_in' ),
					)
				);
			}
		}
	}

	/**
	 * What one of their blocks stands for, as their shortcode: [ tag, attributes, content ]; null for nothing.
	 *
	 * @param string $name  Block name.
	 * @param array  $attrs Block attributes.
	 * @return array|null
	 */
	public static function block_as_shortcode( $name, array $attrs ) {
		if ( 'smashballoon/youtube-feed' === $name ) {
			return empty( $attrs['feedId'] ) ? null : array( 'youtube-feed', array( 'feed' => (string) (int) $attrs['feedId'] ), '' );
		}
		if ( 'sby/sby-feed-block' === $name ) {
			$raw  = str_replace( array( '[youtube-feed', ']' ), '', isset( $attrs['shortcodeSettings'] ) ? (string) $attrs['shortcodeSettings'] : '' );
			$atts = shortcode_parse_atts( trim( $raw ) );
			$atts = is_array( $atts ) ? $atts : array();
			$map  = self::imported();
			$ours = isset( $map['sby'] ) ? (array) $map['sby'] : array();
			// As in their plugin: a block that names no feed shows the first one, unless the old feed is in use.
			if ( empty( $atts['feed'] ) && empty( $ours['legacy'] ) ) {
				$ids = array_filter( array_map( 'intval', array_keys( $ours ) ) );
				if ( $ids ) {
					$atts['feed'] = (string) min( $ids );
				}
			}
			return array( 'youtube-feed', $atts, '' );
		}
		if ( 'epyt/youtube' === $name && ! empty( $attrs['shortcode'] ) ) {
			$inner = self::embedplus_inners( (string) $attrs['shortcode'] );
			return array( 'embedyt', array(), $inner ? $inner[0] : (string) $attrs['shortcode'] );
		}
		return null;
	}

	/**
	 * Render callback for the other plugins' blocks.
	 *
	 * @param array    $attrs   Attributes.
	 * @param string   $content Saved content (Embed Plus saves its shortcode here too; it is answered once).
	 * @param WP_Block $block   Block.
	 * @return string
	 */
	public static function block_stand_in( $attrs, $content = '', $block = null ) {
		$as = $block instanceof WP_Block ? self::block_as_shortcode( $block->name, (array) $attrs ) : null;
		return $as ? self::stand_in( $as[1], $as[2], $as[0] ) : '';
	}

	/**
	 * What one of their shortcodes shows in Screenroom, as attributes of [devenzi_video]; null for nothing.
	 *
	 * @param string       $tag     Their shortcode tag.
	 * @param array|string $atts    Its attributes.
	 * @param string       $content What is between its tags.
	 * @return array|null
	 */
	public static function atts_for( $tag, $atts, $content = '' ) {
		$atts = is_array( $atts ) ? $atts : array();
		$map  = self::imported();
		if ( 'youtube-feed' === $tag ) {
			$ours = isset( $map['sby'] ) ? (array) $map['sby'] : array();
			$feed = ! empty( $atts['feed'] ) ? (string) (int) $atts['feed'] : '';
			// A shortcode with a feed number shows that feed as saved: their plugin ignores what else it says.
			if ( '' !== $feed ) {
				return ! empty( $ours[ $feed ] ) ? array( 'gallery' => (string) $ours[ $feed ] ) : null;
			}
			// Without a number it is the old feed, and the shortcode may name its own source, number and layout.
			$out = null;
			if ( ! empty( $atts['playlist'] ) ) {
				$out = array( 'playlist' => self::first( $atts['playlist'] ) );
			} elseif ( ! empty( $atts['channel'] ) ) {
				$out = array( 'channel' => self::first( $atts['channel'] ) );
			} elseif ( ! empty( $ours['legacy'] ) ) {
				$out = array( 'gallery' => (string) $ours['legacy'] );
			}
			if ( $out && ! empty( $atts['num'] ) && (int) $atts['num'] > 0 ) {
				$out['count'] = (int) $atts['num'];
			}
			if ( $out && ! empty( $atts['layout'] ) && in_array( $atts['layout'], array( 'grid', 'gallery', 'list', 'carousel' ), true ) ) {
				$out['layout'] = self::layout( (string) $atts['layout'] );
			}
			return $out;
		}
		if ( 'embedyt' === $tag ) {
			$ours = isset( $map['embedplus'] ) ? (array) $map['embedplus'] : array();
			$t    = self::embedplus_target( $content );
			if ( 'list' === $t[0] ) {
				if ( ! empty( $ours[ $t[1] ] ) ) {
					return array( 'gallery' => (string) $ours[ $t[1] ] );
				}
				return 0 === strpos( $t[1], 'UU' )
					? array(
						'channel' => 'UC' . substr( $t[1], 2 ),
						'layout'  => 'playlist',
					)
					: array(
						'playlist' => $t[1],
						'layout'   => 'playlist',
					);
			}
			if ( 'video' === $t[0] ) {
				return array(
					'ids'    => $t[1],
					'layout' => 'single',
				);
			}
		}
		return null;
	}

	/**
	 * Shortcode callback for the other plugins' tags.
	 *
	 * @param array|string $atts    Attributes.
	 * @param string       $content Content.
	 * @param string       $tag     Tag.
	 * @return string
	 */
	public static function stand_in( $atts, $content, $tag ) {
		$ours = self::atts_for( $tag, $atts, (string) $content );
		if ( $ours && isset( $ours['gallery'] ) && ! Devenzi_Video_Settings::gallery( $ours['gallery'] ) ) {
			return ''; // The gallery made from it was deleted: show nothing, as with the plugin gone.
		}
		return $ours ? Devenzi_Video_Plugin::shortcode( $ours ) : '';
	}

	/**
	 * Embed handler for the address of a playlist on a line of its own (Embed Plus).
	 *
	 * @param array  $matches Matches of the pattern.
	 * @param array  $attr    Embed attributes.
	 * @param string $url     The address.
	 * @return string
	 */
	public static function embed_stand_in( $matches, $attr, $url ) {
		return self::stand_in( array(), (string) $url, 'embedyt' );
	}

	/**
	 * Gallery slugs the other plugins' shortcodes in a text stand for (for "Used on").
	 *
	 * @param string $content Post content.
	 * @return string[]
	 */
	public static function slugs_in( $content ) {
		$slugs = array();
		if ( ! self::imported() || ( false === strpos( $content, '[youtube-feed' ) && false === strpos( $content, '[embedyt]' ) && false === strpos( $content, 'wp:smashballoon/youtube-feed' ) && false === strpos( $content, 'wp:sby/sby-feed-block' ) ) ) {
			return $slugs;
		}
		if ( preg_match_all( '~<!--\s+wp:(smashballoon/youtube-feed|sby/sby-feed-block)\s+(\{.*?\})\s*/?-->~s', $content, $m, PREG_SET_ORDER ) ) {
			foreach ( $m as $block ) {
				$attrs = json_decode( $block[2], true );
				$as    = is_array( $attrs ) ? self::block_as_shortcode( $block[1], $attrs ) : null;
				$a     = $as ? self::atts_for( $as[0], $as[1] ) : null;
				if ( $a && isset( $a['gallery'] ) ) {
					$slugs[] = $a['gallery'];
				}
			}
		}
		if ( preg_match_all( '~\[youtube-feed\b([^\]]*)\]~', $content, $m ) ) {
			foreach ( $m[1] as $raw ) {
				$a = self::atts_for( 'youtube-feed', shortcode_parse_atts( $raw ) );
				if ( $a && isset( $a['gallery'] ) ) {
					$slugs[] = $a['gallery'];
				}
			}
		}
		foreach ( self::embedplus_inners( $content ) as $inner ) {
			$a = self::atts_for( 'embedyt', array(), $inner );
			if ( $a && isset( $a['gallery'] ) ) {
				$slugs[] = $a['gallery'];
			}
		}
		return array_values( array_unique( $slugs ) );
	}
}
