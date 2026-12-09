<?php
/**
 * Settings: galleries, appearance and privacy.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores and sanitizes all plugin settings.
 */
final class Devenzi_Video_Settings {

	const OPT_GALLERIES  = 'devenzi_video_galleries';
	const OPT_APPEARANCE = 'devenzi_video_appearance';
	const OPT_PRIVACY    = 'devenzi_video_privacy';
	const OPT_GENERAL    = 'devenzi_video_general'; // Refresh interval, new-gallery defaults, access, uninstall.
	const OPT_ALIASES    = 'devenzi_video_gallery_aliases'; // [ old shortcode name => new one ]: renamed galleries.
	const REFRESH        = array( 'hourly', 'twicedaily', 'daily' );

	const SOURCES    = array( 'channel', 'playlist', 'manual' );
	const CONTENTS   = array( 'videos', 'shorts', 'all' );
	const LAYOUTS    = array( 'slider', 'playlist', 'grid', 'shorts', 'list', 'single' );
	const OPEN_MODES = array( 'inline', 'stage', 'lightbox' );
	const LIST_SIDES = array( 'side', 'below', 'grid' ); // Playlist position in the player layout.
	const SUB_ICONS  = array( 'youtube', 'bell', 'none' ); // Subscribe button.
	const SUB_COLORS = array( 'accent', 'red', 'dark', 'outline' ); // "accent" and "outline" use sub_fill.
	const SUB_SHAPES = array( 'pill', 'rounded' );

	/* Slider navigation options. */
	const NAV_PLACES   = array( 'left', 'center', 'right', 'split', 'sides' );
	const NAV_STYLES   = array( 'ring', 'filled', 'glass', 'bare' );
	const NAV_SIZES    = array( 's', 'm', 'l' );
	const NAV_PROGRESS = array( 'lines', 'dots', 'count', 'bar', 'none' );
	const ORDERS       = array( 'source', 'newest', 'oldest', 'title', 'views', 'random' );
	const MAX_MANUAL   = 50;

	// Sources whose gallery takes videos added one by one (the list "videos").
	const SINGLE_SOURCES = array( 'manual', 'channel', 'playlist' );

	/**
	 * Deleted galleries, kept for TRASH_DAYS: slug => [ gallery, deleted (timestamp) ].
	 */
	const OPT_TRASH  = 'devenzi_video_trash';
	const TRASH_DAYS = 30;

	/* Appearance choices. */
	const SCHEMES  = array( 'auto', 'light', 'dark' );
	const RATIOS   = array( '16x9', '4x3', '1x1', '9x16' );
	const SIZES    = array( 's', 'm', 'l' );
	const CAPTIONS = array( 'below', 'overlay' );
	const PLAYS    = array( 'solid', 'glass' ); // Material of the play button.
	// Each part has a fill of its own: "#hex" or "#hex,#hex,direction" (a gradient; the direction is an angle or "radial"). Empty: the color from before
	// the parts had their own (the old accent color), so galleries from before look the same.
	const FILLS      = array( 'play_fill', 'nav_fill', 'badge_fill', 'active_fill', 'aura_fill' );
	const SHAPES     = array( 'circle', 'square', 'wide', 'bare' );
	const ICONS      = array( 'solid', 'round', 'slim', 'outline' );
	const HOVERS     = array( 'zoom', 'drift', 'shine', 'lift', 'none' );
	const PRESETS    = array( 'modern', 'classic', 'minimal', 'cinematic', 'custom' );
	const MAX_RADIUS = 28;

	/**
	 * Available video sources (extensible).
	 *
	 * @return array
	 */
	public static function sources() {
		return (array) apply_filters( 'devenzi_video_sources', self::SOURCES );
	}

	/**
	 * Available layouts (extensible).
	 *
	 * @return array
	 */
	public static function layouts() {
		return (array) apply_filters( 'devenzi_video_layouts', self::LAYOUTS );
	}

	/**
	 * Highest number of videos a gallery may show (extensible).
	 *
	 * @return int
	 */
	public static function max_count() {
		return max( 1, (int) apply_filters( 'devenzi_video_max_count', self::MAX_MANUAL ) );
	}

	/**
	 * Default values of a gallery.
	 *
	 * @return array
	 */
	public static function gallery_defaults() {
		return apply_filters( 'devenzi_video_gallery_defaults', self::core_gallery_defaults() );
	}

	/**
	 * Default values of a gallery without extensions.
	 *
	 * @return array
	 */
	private static function core_gallery_defaults() {
		return array(
			'name'           => '',
			'source'         => 'channel',
			'channel_input'  => '',
			'channel_id'     => '',
			'content'        => 'videos',
			'playlist_input' => '',
			'playlist_id'    => '',
			'videos'         => array(),
			'starts'         => array(), // Video ID => start second, from "t=" in manual links.
			'captions'       => 0,
			'look_own'       => 0,       // 1: use 'look' instead of the site-wide appearance.
			'look'           => array(), // Same keys as appearance().
			'muted'          => 0,
			'count'          => 6,
			'layout'         => 'slider',
			'show_title'     => 1,
			'show_date'      => 1,
			'show_views'     => 0,
			'show_new'       => 0,
			'show_desc'      => 0,
			'show_subscribe' => 1,
			'pl_subscribe'   => 0, // Playlists: off until switched on, so existing playlist galleries do not change.
			'sub_text'       => '', // Empty: "Subscribe" in the site's language.
			'sub_icon'       => 'youtube',
			'sub_color'      => 'accent',
			'sub_fill'       => '',
			'sub_shape'      => 'pill',
			'open'           => 'inline',
			'autonext'       => 1,
			'list'           => 'side',
			'nav_place'      => 'left',
			'nav_style'      => 'ring',
			'nav_size'       => 'm',
			'nav_progress'   => 'lines',
			'order'          => 'source',
			'hidden'         => array(),
			'pinned'         => array(), // Video IDs shown first, in this order, whatever the sort.
			'include_words'  => '',
			'exclude_words'  => '',
			'modified'       => 0, // Last save timestamp.
		);
	}

	/**
	 * All galleries, keyed by slug.
	 *
	 * @return array
	 */
	public static function galleries() {
		$galleries = get_option( self::OPT_GALLERIES, array() );
		$out       = array();
		foreach ( (array) $galleries as $slug => $g ) {
			$out[ $slug ]         = wp_parse_args( (array) $g, self::gallery_defaults() );
			$out[ $slug ]['slug'] = (string) $slug; // Identifies the gallery for extensions at render time.
		}
		return $out;
	}

	/**
	 * One gallery or null.
	 *
	 * @param string $slug Gallery slug.
	 * @return array|null
	 */
	public static function gallery( $slug ) {
		$all  = self::galleries();
		$slug = self::resolve( (string) $slug, $all );
		return isset( $all[ $slug ] ) ? $all[ $slug ] : null;
	}

	/**
	 * The gallery a shortcode name stands for now: a renamed gallery still answers to its old names, so pages that
	 * use them keep working.
	 *
	 * @param string     $slug Shortcode name.
	 * @param array|null $all  Galleries, if already loaded.
	 * @return string
	 */
	public static function resolve( $slug, $all = null ) {
		$all     = null === $all ? get_option( self::OPT_GALLERIES, array() ) : $all;
		$aliases = (array) get_option( self::OPT_ALIASES, array() );
		$hops    = 0;
		while ( ! isset( $all[ $slug ] ) && isset( $aliases[ $slug ] ) && $hops < 10 ) {
			$slug = (string) $aliases[ $slug ];
			++$hops;
		}
		return $slug;
	}

	/**
	 * Old shortcode names that still lead to a gallery: [ old => current ].
	 *
	 * @return array
	 */
	public static function aliases() {
		$all = get_option( self::OPT_GALLERIES, array() );
		$out = array();
		foreach ( array_keys( (array) get_option( self::OPT_ALIASES, array() ) ) as $old ) {
			$now = self::resolve( (string) $old, $all );
			if ( $now !== $old && isset( $all[ $now ] ) ) {
				$out[ $old ] = $now;
			}
		}
		return $out;
	}

	/**
	 * Gives a gallery a new shortcode name. The old one keeps working, and everything that points to the gallery by
	 * name (tabs, statistics, imported shortcodes) follows through the "devenzi_video_gallery_renamed" action.
	 *
	 * @param string $slug Current name (or an old one).
	 * @param string $want New name.
	 * @return string|WP_Error The new name.
	 */
	public static function rename_gallery( $slug, $want ) {
		$all  = get_option( self::OPT_GALLERIES, array() );
		$slug = self::resolve( (string) $slug, $all );
		if ( ! isset( $all[ $slug ] ) ) {
			return new WP_Error( 'devenzi_video_gallery', __( 'This gallery does not exist.', 'screenroom' ), array( 'status' => 404 ) );
		}
		$want = self::clean_slug( sanitize_title( (string) $want ) );
		if ( '' === $want ) {
			return new WP_Error( 'devenzi_video_rename', __( 'Use letters, numbers and dashes.', 'screenroom' ), array( 'status' => 400 ) );
		}
		if ( $want === $slug ) {
			return $slug;
		}
		$aliases = (array) get_option( self::OPT_ALIASES, array() );
		// Taken: another gallery has this name, or still answers to it. Its own old names are free to take back.
		if ( isset( $all[ $want ] ) || ( isset( $aliases[ $want ] ) && self::resolve( $want, $all ) !== $slug && isset( $all[ self::resolve( $want, $all ) ] ) ) ) {
			return new WP_Error( 'devenzi_video_rename', __( 'Another gallery already uses this name.', 'screenroom' ), array( 'status' => 409 ) );
		}
		// Same place in the list, new key.
		$moved = array();
		foreach ( $all as $key => $g ) {
			$moved[ $key === $slug ? $want : $key ] = $g;
		}
		update_option( self::OPT_GALLERIES, $moved, true );
		unset( $aliases[ $want ] );
		foreach ( $aliases as $old => $to ) {
			if ( $to === $slug ) {
				$aliases[ $old ] = $want;
			}
		}
		$aliases[ $slug ] = $want;
		update_option( self::OPT_ALIASES, $aliases, false );

		/**
		 * A gallery got a new shortcode name.
		 *
		 * @param string $slug Old name.
		 * @param string $want New name.
		 */
		do_action( 'devenzi_video_gallery_renamed', $slug, $want );
		return $want;
	}

	/**
	 * Saves one gallery (already sanitized).
	 *
	 * @param string $slug    Gallery slug.
	 * @param array  $gallery Gallery data.
	 */
	public static function save_gallery( $slug, array $gallery ) {
		$all                 = get_option( self::OPT_GALLERIES, array() );
		$gallery['modified'] = time();
		// Version stamp, new on every save: the studio sends the one it started from, so a save over a newer
		// version (another tab, a colleague, the library) is refused instead of replacing it.
		$gallery['rev'] = wp_generate_uuid4();
		$all[ $slug ]   = $gallery;
		update_option( self::OPT_GALLERIES, $all, true );
	}

	/**
	 * Plain text from a field, like sanitize_text_field() but keeping what people type: "20%ab" stays (WordPress
	 * would drop "%ab" as an encoded byte) and a lone "<" stays "<" instead of "&lt;". Every output escapes it.
	 *
	 * @param mixed $s Text.
	 * @return string
	 */
	public static function text( $s ) {
		return self::keep_typed( 'sanitize_text_field', $s );
	}

	/**
	 * Like text(), keeping line breaks (sanitize_textarea_field()).
	 *
	 * @param mixed $s Text.
	 * @return string
	 */
	public static function area( $s ) {
		return self::keep_typed( 'sanitize_textarea_field', $s );
	}

	/**
	 * Runs a WordPress text sanitizer with "%" set aside and the entities it adds turned back.
	 *
	 * @param callable $clean Sanitizer.
	 * @param mixed    $s     Text.
	 * @return string
	 */
	private static function keep_typed( $clean, $s ) {
		$pct = "\u{E000}"; // A private-use character no sanitizer touches.
		$out = call_user_func( $clean, str_replace( '%', $pct, str_replace( $pct, '', is_scalar( $s ) ? (string) $s : '' ) ) );
		// After a lone "<" WordPress escapes the rest of the text ("&lt;3 &amp; …"); turn that back.
		return wp_specialchars_decode( str_replace( $pct, '%', $out ), ENT_QUOTES );
	}

	/**
	 * Deleted galleries still to be restored, newest first; older ones than TRASH_DAYS are dropped.
	 *
	 * @return array Slug => [ gallery, deleted ].
	 */
	public static function trashed() {
		$trash = (array) get_option( self::OPT_TRASH, array() );
		$keep  = array_filter(
			$trash,
			function ( $t ) {
				return is_array( $t ) && isset( $t['gallery'] ) && is_array( $t['gallery'] ) && (int) ( $t['deleted'] ?? 0 ) > time() - self::TRASH_DAYS * DAY_IN_SECONDS;
			}
		);
		if ( count( $keep ) !== count( $trash ) ) {
			update_option( self::OPT_TRASH, $keep, false );
		}
		uasort(
			$keep,
			function ( $a, $b ) {
				return (int) $b['deleted'] - (int) $a['deleted'];
			}
		);
		return $keep;
	}

	/**
	 * Moves a gallery to "Recently deleted".
	 *
	 * @param string $slug Gallery slug.
	 * @return bool Whether there was such a gallery.
	 */
	public static function trash_gallery( $slug ) {
		$g = self::gallery( $slug );
		if ( ! $g ) {
			return false;
		}
		$slug = $g['slug'];
		$trash          = self::trashed();
		$trash[ $slug ] = array(
			'gallery' => $g,
			'deleted' => time(),
		);
		update_option( self::OPT_TRASH, $trash, false );
		self::delete_gallery( $slug );
		return true;
	}

	/**
	 * Brings a deleted gallery back, under its own slug or, if that is taken by now, under a new one.
	 *
	 * @param string $slug Slug it had.
	 * @return string|WP_Error The slug it has now.
	 */
	public static function restore_gallery( $slug ) {
		$trash = self::trashed();
		if ( empty( $trash[ $slug ] ) ) {
			return new WP_Error( 'devenzi_video_gallery', __( 'This gallery can no longer be restored.', 'screenroom' ), array( 'status' => 410 ) );
		}
		$g   = $trash[ $slug ]['gallery'];
		$now = self::gallery( $slug ) ? self::unique_slug( (string) ( $g['name'] ?? $slug ) ) : $slug;
		self::save_gallery( $now, $g );
		unset( $trash[ $slug ] );
		update_option( self::OPT_TRASH, $trash, false );
		return $now;
	}

	/**
	 * Deletes one gallery.
	 *
	 * @param string $slug Gallery slug.
	 */
	public static function delete_gallery( $slug ) {
		$all = get_option( self::OPT_GALLERIES, array() );
		unset( $all[ $slug ] );
		update_option( self::OPT_GALLERIES, $all, true );
	}

	/**
	 * A shortcode name as the routes and shortcodes accept it: lower-case letters, digits, "-" and "_".
	 *
	 * @param string $s Text.
	 * @return string
	 */
	public static function clean_slug( $s ) {
		return trim( (string) preg_replace( '/-+/', '-', sanitize_key( preg_replace( '/%[0-9a-f]{2}/i', '', (string) $s ) ) ), '-' );
	}

	/**
	 * Builds a unique slug from a name.
	 *
	 * @param string $name Gallery name.
	 * @return string
	 */
	public static function unique_slug( $name ) {
		// Only what the routes and shortcodes accept: sanitize_title() keeps "%ab" and encodes non-Latin letters
		// as "%e4…", which no route matches.
		$base = self::clean_slug( sanitize_title( $name ) );
		$base = '' !== $base ? $base : 'gallery';
		$all  = self::galleries();
		$slug = $base;
		$i    = 2;
		// Old names of renamed galleries stay with them.
		while ( isset( $all[ $slug ] ) || isset( $all[ self::resolve( $slug, $all ) ] ) ) {
			$slug = $base . '-' . $i;
			++$i;
		}
		return $slug;
	}

	/**
	 * Whether a gallery has a source the plugin can show.
	 *
	 * @param array $g Gallery.
	 * @return bool
	 */
	public static function is_configured( array $g ) {
		switch ( $g['source'] ) {
			case 'manual':
				$ok = ! empty( $g['videos'] );
				break;
			case 'playlist':
				$ok = '' !== trim( (string) $g['playlist_input'] );
				break;
			case 'channel':
				$ok = '' !== trim( (string) $g['channel_input'] );
				break;
			default:
				// Unavailable source (Pro after the trial): configured if its stand-in is.
				$shown = self::as_shown( $g );
				$ok    = $shown['source'] !== $g['source'] && self::is_configured( $shown );
		}
		return (bool) apply_filters( 'devenzi_video_gallery_configured', $ok, $g );
	}

	/**
	 * Maps a Pro-only source to its closest free equivalent for display after the trial ends.
	 *
	 * The stored gallery is left untouched, so reactivating Pro restores it.
	 *
	 * @param array $g Gallery.
	 * @return array The gallery, its stand-in, or an empty manual gallery.
	 */
	public static function as_shown( array $g ) {
		if ( in_array( $g['source'], self::sources(), true ) ) {
			return $g;
		}
		$out           = $g;
		$out['source'] = 'manual';
		$out['videos'] = array();
		switch ( $g['source'] ) {
			case 'multi':
				$lines = array_values( array_filter( array_map( 'trim', preg_split( '/[\r\n,]+/', isset( $g['channels'] ) ? (string) $g['channels'] : '' ) ), 'strlen' ) );
				$ids   = isset( $g['channel_ids'] ) ? array_values( (array) $g['channel_ids'] ) : array();
				if ( $lines || $ids ) {
					$out['source']        = 'channel';
					$out['channel_input'] = $lines ? $lines[0] : (string) $ids[0];
					$out['channel_id']    = $ids ? (string) $ids[0] : '';
				}
				break;
			case 'smart':
				// Library feed keys ("channel:ID|content", "playlist:ID"); empty means all.
				$from = empty( $g['smart_from'] ) ? array_keys( Devenzi_Video_Library::sources() ) : (array) $g['smart_from'];
				foreach ( $from as $key ) {
					if ( preg_match( '~^channel:([A-Za-z0-9_-]+)\|(videos|shorts|all)$~', (string) $key, $m ) ) {
						$out['source']        = 'channel';
						$out['channel_input'] = $m[1];
						$out['channel_id']    = $m[1];
						$out['content']       = $m[2];
					} elseif ( preg_match( '~^playlist:([A-Za-z0-9_-]+)$~', (string) $key, $m ) ) {
						$out['source']         = 'playlist';
						$out['playlist_input'] = 'https://www.youtube.com/playlist?list=' . $m[1];
						$out['playlist_id']    = $m[1];
					} else {
						continue;
					}
					$out['order'] = isset( $g['smart_order'] ) && 'views' === $g['smart_order'] ? 'views' : 'newest';
					break;
				}
				break;
			case 'tabs':
				$all = self::galleries();
				foreach ( isset( $g['tabs'] ) ? (array) $g['tabs'] : array() as $slug ) {
					if ( isset( $all[ $slug ] ) && 'tabs' !== $all[ $slug ]['source'] ) {
						return self::as_shown( $all[ $slug ] );
					}
				}
				break;
		}
		return $out;
	}

	/**
	 * Sanitizes raw gallery input. Resolving channel/playlist inputs happens in the caller.
	 *
	 * @param array $in  Raw input.
	 * @param array $old Previous values.
	 * @return array
	 */
	public static function sanitize_gallery( array $in, array $old ) {
		$g = wp_parse_args( $old, self::gallery_defaults() );

		// Force re-resolution when the channel input changed.
		if ( isset( $in['channel_input'] ) && self::text( $in['channel_input'] ) !== $g['channel_input'] ) {
			$g['channel_id'] = '';
		}

		$g['name']           = isset( $in['name'] ) ? self::text( $in['name'] ) : $g['name'];
		$g['source']         = self::choice( $in, 'source', self::sources(), $g['source'] );
		$g['channel_input']  = isset( $in['channel_input'] ) ? self::text( $in['channel_input'] ) : $g['channel_input'];
		$g['content']        = self::choice( $in, 'content', self::CONTENTS, $g['content'] );
		$g['playlist_input'] = isset( $in['playlist_input'] ) ? self::text( $in['playlist_input'] ) : $g['playlist_input'];
		$g['count']          = isset( $in['count'] ) ? max( 1, min( self::max_count(), absint( $in['count'] ) ) ) : $g['count'];
		$g['layout']         = self::choice( $in, 'layout', self::layouts(), $g['layout'] );
		$g['open']           = self::choice( $in, 'open', self::OPEN_MODES, $g['open'] );
		$g['list']           = self::choice( $in, 'list', self::LIST_SIDES, $g['list'] );
		$g['sub_icon']       = self::choice( $in, 'sub_icon', self::SUB_ICONS, $g['sub_icon'] );
		$g['sub_color']      = self::choice( $in, 'sub_color', self::SUB_COLORS, $g['sub_color'] );
		$g['sub_fill']       = isset( $in['sub_fill'] ) ? self::sanitize_fill( $in['sub_fill'] ) : ( isset( $g['sub_fill'] ) ? $g['sub_fill'] : '' );
		$g['sub_shape']      = self::choice( $in, 'sub_shape', self::SUB_SHAPES, $g['sub_shape'] );
		$g['sub_text']       = isset( $in['sub_text'] ) ? mb_substr( self::text( $in['sub_text'] ), 0, 40 ) : $g['sub_text'];
		$g['nav_place']      = self::choice( $in, 'nav_place', self::NAV_PLACES, $g['nav_place'] );
		$g['nav_style']      = self::choice( $in, 'nav_style', self::NAV_STYLES, $g['nav_style'] );
		$g['nav_size']       = self::choice( $in, 'nav_size', self::NAV_SIZES, $g['nav_size'] );
		$g['nav_progress']   = self::choice( $in, 'nav_progress', self::NAV_PROGRESS, $g['nav_progress'] );
		$g['order']          = self::choice( $in, 'order', self::ORDERS, $g['order'] );
		$g['include_words']  = isset( $in['include_words'] ) ? self::text( $in['include_words'] ) : $g['include_words'];
		$g['exclude_words']  = isset( $in['exclude_words'] ) ? self::text( $in['exclude_words'] ) : $g['exclude_words'];

		foreach ( array( 'show_title', 'show_date', 'show_views', 'show_new', 'show_desc', 'show_subscribe', 'pl_subscribe', 'autonext', 'captions', 'muted' ) as $flag ) {
			$g[ $flag ] = empty( $in[ $flag ] ) ? 0 : 1;
		}

		$g['look_own'] = empty( $in['look_own'] ) ? 0 : 1;
		if ( isset( $in['look'] ) && is_array( $in['look'] ) ) {
			// Unchecked boxes are not submitted, so treat missing toggles as off.
			$g['look'] = self::sanitize_appearance( array_merge( $in['look'], array( '_toggles' => 1 ) ), self::appearance() );
		}

		if ( isset( $in['videos'] ) ) {
			$g['videos'] = self::parse_video_list( $in['videos'] );
			$g['starts'] = self::parse_video_starts( $in['videos'] );
		}
		if ( isset( $in['hidden'] ) ) {
			$g['hidden'] = self::parse_video_list( $in['hidden'] );
		}
		if ( isset( $in['pinned'] ) ) {
			$g['pinned'] = array_slice( self::parse_video_list( $in['pinned'] ), 0, 12 );
		}

		// The subscribe button in the color of the marked parts stays tied to it: the form sends that color when
		// nothing was picked, and a stored copy would stop following the design.
		if ( '' !== $g['sub_fill'] && self::fills( self::appearance_for( $g ) )['active_fill'] === $g['sub_fill'] ) {
			$g['sub_fill'] = '';
		}

		/**
		 * Lets extensions sanitize their own gallery fields.
		 *
		 * @param array $g   Sanitized gallery.
		 * @param array $in  Raw input.
		 * @param array $old Previous values.
		 */
		return apply_filters( 'devenzi_video_sanitize_gallery', $g, $in, $old );
	}

	/**
	 * A value from a fixed list, or the fallback.
	 *
	 * @param array  $in       Raw input.
	 * @param string $key      Key.
	 * @param array  $allowed  Allowed values.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	private static function choice( array $in, $key, array $allowed, $fallback ) {
		return isset( $in[ $key ] ) && in_array( $in[ $key ], $allowed, true ) ? $in[ $key ] : $fallback;
	}

	/**
	 * Turns a textarea or array of links/IDs into a clean list of video IDs.
	 *
	 * @param string|array $raw Raw input.
	 * @return array
	 */
	public static function parse_video_list( $raw ) {
		$parts = is_array( $raw ) ? $raw : preg_split( '/[\s,]+/', (string) $raw );
		$ids   = array();
		foreach ( $parts as $part ) {
			$id = Devenzi_Video_Feed::video_id( trim( (string) $part ) );
			if ( $id && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}
		return array_slice( $ids, 0, self::MAX_MANUAL );
	}

	/**
	 * Start times from links ("t=90", "t=1m30s", "start=90").
	 *
	 * @param string|array $raw Links.
	 * @return array Video ID => seconds (only those with a start).
	 */
	public static function parse_video_starts( $raw ) {
		$parts = is_array( $raw ) ? $raw : preg_split( '/[\s,]+/', (string) $raw );
		$out   = array();
		foreach ( $parts as $part ) {
			$part = trim( (string) $part );
			$id   = Devenzi_Video_Feed::video_id( $part );
			if ( $id && preg_match( '~[?&#](?:t|start)=(?:(\d+)h)?(?:(\d+)m)?(\d+)?s?(?:&|$)~', $part, $m ) ) {
				$m   = array_pad( $m, 4, '' );
				$sec = (int) $m[1] * 3600 + (int) $m[2] * 60 + (int) $m[3];
				if ( $sec > 0 && ! isset( $out[ $id ] ) ) {
					$out[ $id ] = $sec;
				}
			}
		}
		return $out;
	}

	/**
	 * Splits a comma-separated word list.
	 *
	 * @param string $raw Raw list.
	 * @return array Lowercase words.
	 */
	public static function words( $raw ) {
		$words = array_map( 'trim', explode( ',', (string) $raw ) );
		$words = array_filter( $words, 'strlen' );
		return array_values( array_map( array( __CLASS__, 'lower' ), $words ) );
	}

	/**
	 * Lowercase, multibyte-safe where possible.
	 *
	 * @param string $text Text.
	 * @return string
	 */
	public static function lower( $text ) {
		return function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $text, 'UTF-8' ) : strtolower( (string) $text );
	}

	/**
	 * Default appearance ("Modern" preset).
	 *
	 * @return array
	 */
	public static function appearance_defaults() {
		return array(
			'preset'      => 'modern',
			'accent'      => '#0f2d7a',
			'accent2'     => '', // Second color of a gradient; empty: a plain color.
			'grad_dir'    => '135', // Gradient direction: an angle, or "radial".
			'scheme'      => 'auto',
			'text_color'  => '',
			'play_fill'   => '#ffffff',
			'play_ink'    => '', // Color of the play icon; empty: white or dark, whichever shows on the button.
			'nav_fill'    => '',
			'badge_fill'  => '',
			'active_fill' => '',
			'aura_fill'   => '', // Pro "Aura in your colors"; empty: the highlight color.
			'radius'      => 14,
			'gap'         => 18,
			'ratio'       => '16x9',
			'card_size'   => 'm',
			'caption'     => 'below',
			'play_style'  => 'glass',
			'play_shape'  => 'circle',
			'play_icon'   => 'solid',
			'hover'       => 'zoom',
			'shadow'      => 1,
			'ambient'     => 1,
			'autoplay'    => 0,
		);
	}

	/**
	 * Available style keys.
	 *
	 * @return string[]
	 */
	public static function preset_keys() {
		/**
		 * Filters the available styles. Each becomes the class vsfy--style-{key}.
		 *
		 * @param string[] $keys Style keys, "custom" included.
		 */
		return (array) apply_filters( 'devenzi_video_presets', self::PRESETS );
	}

	/**
	 * Values each preset sets.
	 *
	 * @return array
	 */
	public static function presets() {
		/**
		 * Filters the values each style sets.
		 *
		 * @param array $values [ style => [ field => value ] ].
		 */
		$values = (array) apply_filters( 'devenzi_video_preset_values', self::core_presets() );
		foreach ( $values as $key => $set ) {
			// Styles written before material and color were apart. A style sets the material, never a color.
			$values[ $key ] = self::play_pair( (array) $set );
			unset( $values[ $key ]['play_fill'], $values[ $key ]['play_color'] );
		}
		return $values;
	}

	/**
	 * Values of the built-in styles.
	 *
	 * @return array
	 */
	private static function core_presets() {
		return array(
			'modern'    => array(
				'radius'     => 14,
				'play_style' => 'glass',
				'hover'      => 'zoom',
				'shadow'     => 1,
				'caption'    => 'below',
			),
			'classic'   => array(
				'radius'     => 4,
				'play_style' => 'solid',
				'hover'      => 'none',
				'shadow'     => 1,
				'caption'    => 'below',
			),
			'minimal'   => array(
				'radius'     => 0,
				'play_style' => 'glass',
				'hover'      => 'lift',
				'shadow'     => 0,
				'caption'    => 'below',
			),
			'cinematic' => array(
				'radius'     => 18,
				'play_style' => 'solid',
				'hover'      => 'lift',
				'shadow'     => 1,
				'caption'    => 'overlay',
			),
		);
	}

	/**
	 * Appearance settings, with legacy option values mapped to current ones.
	 *
	 * @return array
	 */
	public static function appearance() {
		$saved = (array) get_option( self::OPT_APPEARANCE, array() );

		if ( isset( $saved['card_size'] ) ) {
			$sizes              = array(
				'small'  => 's',
				'medium' => 'm',
				'large'  => 'l',
			);
			$saved['card_size'] = isset( $sizes[ $saved['card_size'] ] ) ? $sizes[ $saved['card_size'] ] : $saved['card_size'];
		}
		$saved = self::play_pair( $saved );
		if ( ! isset( $saved['accent'] ) && ! empty( $saved['button_bg'] ) ) {
			$saved['accent'] = $saved['button_bg'];
		}

		return self::sanitize_appearance( $saved, self::appearance_defaults() );
	}

	/**
	 * Play button values from before material and color were two choices, as material and fill.
	 * "white" was a solid white button, "accent" a solid one in the accent color (an empty fill), "glass" clear glass.
	 *
	 * @param array $v Appearance values, complete or not.
	 * @return array
	 */
	public static function play_pair( array $v ) {
		if ( ! isset( $v['play_style'] ) ) {
			return $v;
		}
		$old   = array(
			'light'  => array( 'solid', '#ffffff' ),
			'white'  => array( 'solid', '#ffffff' ),
			'red'    => array( 'solid', '' ),
			'accent' => array( 'solid', '' ),
			'dark'   => array( 'glass', '#ffffff' ),
		);
		$style = (string) $v['play_style'];
		if ( isset( $old[ $style ] ) ) {
			$v['play_style'] = $old[ $style ][0];
			$v['play_fill']  = $old[ $style ][1];
		}
		return $v;
	}

	/**
	 * Cleans a fill: "#hex", or "#hex,#hex,direction" for a gradient. Anything else is empty.
	 *
	 * @param mixed $fill Raw value.
	 * @return string
	 */
	public static function sanitize_fill( $fill ) {
		$parts = self::fill_parts( $fill );
		if ( ! $parts ) {
			return '';
		}
		return '' === $parts[1] ? $parts[0] : $parts[0] . ',' . $parts[1] . ',' . $parts[2];
	}

	/**
	 * A fill as [ color, second color or '', direction ]; null when it is not a fill.
	 *
	 * @param mixed $fill "#hex" or "#hex,#hex,direction".
	 * @return array|null
	 */
	public static function fill_parts( $fill ) {
		$bits = array_map( 'trim', explode( ',', strtolower( (string) $fill ) ) );
		$one  = sanitize_hex_color( $bits[0] );
		if ( ! $one ) {
			return null;
		}
		$two = isset( $bits[1] ) ? (string) sanitize_hex_color( $bits[1] ) : '';
		// The direction: an angle in degrees (0 points up, 90 to the right), or "radial".
		$dir = '135';
		if ( isset( $bits[2] ) ) {
			$dir = 'radial' === $bits[2] ? 'radial' : ( ctype_digit( $bits[2] ) ? (string) ( (int) $bits[2] % 360 ) : '135' );
		}
		return array( $one, $two, $dir );
	}

	/**
	 * The fills of a look with nothing left open: a part without a fill of its own gets the color it had before
	 * (the old accent color, for the play button what play_pair() says). What the studio shows and the page draws.
	 *
	 * @param array $a Appearance.
	 * @return array [ play_fill, nav_fill, badge_fill, active_fill ] => fill.
	 */
	public static function fills( array $a ) {
		$accent = isset( $a['accent'] ) ? (string) $a['accent'] : '#0f2d7a';
		$before = empty( $a['accent2'] ) ? $accent : $accent . ',' . $a['accent2'] . ',' . ( isset( $a['grad_dir'] ) ? $a['grad_dir'] : '135' );
		$before = self::sanitize_fill( $before );
		$out    = array();
		foreach ( self::FILLS as $key ) {
			$out[ $key ] = ! empty( $a[ $key ] ) ? $a[ $key ] : $before;
		}
		// Arrows and badge followed the accent color; they follow the marked parts while they have no fill of their own.
		foreach ( array( 'nav_fill', 'badge_fill', 'aura_fill' ) as $key ) {
			if ( empty( $a[ $key ] ) ) {
				$out[ $key ] = $out['active_fill'];
			}
		}
		return $out;
	}

	/**
	 * Available materials of the play button: solid, glass, and what Pro adds.
	 *
	 * @return string[]
	 */
	public static function plays() {
		/**
		 * Filters the available play button materials.
		 *
		 * @param string[] $plays Material keys; each becomes the class vsfy--play-{key}.
		 */
		return (array) apply_filters( 'devenzi_video_plays', self::PLAYS );
	}

	/**
	 * Available hover effects.
	 *
	 * @return string[]
	 */
	public static function hovers() {
		/**
		 * Filters the available hover effects.
		 *
		 * @param string[] $hovers Effect keys; each becomes the class vsfy--hover-{key}.
		 */
		return (array) apply_filters( 'devenzi_video_hovers', self::HOVERS );
	}

	/**
	 * Effective appearance of a gallery: its own look, else the site-wide one.
	 *
	 * @param array $g Gallery.
	 * @return array Appearance.
	 */
	public static function appearance_for( array $g ) {
		$site = self::appearance();
		if ( empty( $g['look_own'] ) || empty( $g['look'] ) || ! is_array( $g['look'] ) ) {
			return $site;
		}
		$look = $g['look'];
		if ( ! array_key_exists( 'active_fill', $look ) ) {
			// A look stored before every part had a color of its own: its parts have the look's accent color (an
			// empty fill), never the colors of the site-wide design, and a glass play button is clear.
			foreach ( array( 'nav_fill', 'badge_fill', 'active_fill', 'play_ink' ) as $key ) {
				$look[ $key ] = '';
			}
			if ( ! array_key_exists( 'play_fill', $look ) ) {
				$look['play_fill'] = '#ffffff'; // "white" and "accent" get theirs from play_pair().
			}
		}
		return self::sanitize_appearance( array_merge( $look, array( '_toggles' => 1 ) ), $site );
	}

	/**
	 * Sanitizes appearance input.
	 *
	 * @param array      $in   Raw input.
	 * @param array|null $base Values for missing keys (default: current settings).
	 * @return array
	 */
	public static function sanitize_appearance( $in, $base = null ) {
		$in  = (array) $in;
		$out = null === $base ? self::appearance() : $base;

		$out['preset']     = self::choice( $in, 'preset', self::preset_keys(), $out['preset'] );
		$out['scheme']     = self::choice( $in, 'scheme', self::SCHEMES, $out['scheme'] );
		$out['ratio']      = self::choice( $in, 'ratio', self::RATIOS, $out['ratio'] );
		$out['card_size']  = self::choice( $in, 'card_size', self::SIZES, $out['card_size'] );
		$out['caption']    = self::choice( $in, 'caption', self::CAPTIONS, $out['caption'] );
		$in                = self::play_pair( $in );
		$out['play_style'] = self::choice( $in, 'play_style', self::plays(), $out['play_style'] );
		$out['play_shape'] = self::choice( $in, 'play_shape', self::SHAPES, $out['play_shape'] );
		$out['play_icon']  = self::choice( $in, 'play_icon', self::ICONS, $out['play_icon'] );
		$out['hover']      = self::choice( $in, 'hover', self::hovers(), $out['hover'] );

		if ( isset( $in['accent'] ) ) {
			$color         = sanitize_hex_color( $in['accent'] );
			$out['accent'] = $color ? $color : $out['accent'];
		}
		$out['grad_dir'] = self::choice( $in, 'grad_dir', array( '135', '90', '180', '45', 'radial' ), isset( $out['grad_dir'] ) ? (string) $out['grad_dir'] : '135' );
		if ( isset( $in['accent2'] ) ) {
			$color          = sanitize_hex_color( $in['accent2'] );
			$out['accent2'] = $color ? $color : '';
		}
		if ( array_key_exists( 'play_ink', $in ) ) {
			$out['play_ink'] = strtolower( (string) sanitize_hex_color( $in['play_ink'] ) );
		} elseif ( ! isset( $out['play_ink'] ) ) {
			$out['play_ink'] = '';
		}
		foreach ( self::FILLS as $part ) {
			if ( array_key_exists( $part, $in ) ) {
				$out[ $part ] = self::sanitize_fill( $in[ $part ] );
			} elseif ( ! isset( $out[ $part ] ) ) {
				$out[ $part ] = 'play_fill' === $part ? '#ffffff' : '';
			}
		}
		if ( isset( $in['text_color'] ) ) {
			$color             = sanitize_hex_color( $in['text_color'] );
			$out['text_color'] = $color ? $color : '';
		}
		if ( isset( $in['radius'] ) ) {
			$out['radius'] = max( 0, min( self::MAX_RADIUS, absint( $in['radius'] ) ) );
		}
		if ( isset( $in['gap'] ) ) {
			$out['gap'] = max( 4, min( 40, absint( $in['gap'] ) ) );
		}

		// Unchecked boxes are not submitted; only reset toggles when the form declares them.
		if ( ! empty( $in['_toggles'] ) || null !== $base ) {
			foreach ( array( 'shadow', 'ambient', 'autoplay' ) as $flag ) {
				if ( ! empty( $in['_toggles'] ) || isset( $in[ $flag ] ) ) {
					$out[ $flag ] = empty( $in[ $flag ] ) ? 0 : 1;
				}
			}
		}

		return $out;
	}

	/**
	 * Privacy settings.
	 *
	 * @return array
	 */
	public static function privacy() {
		return wp_parse_args(
			get_option( self::OPT_PRIVACY, array() ),
			array(
				'local_thumbs'     => 1,
				'consent'          => 'off',
				'consent_text'     => '',
				'consent_remember' => 1,
				'consent_banner'   => 1,
			)
		);
	}

	/**
	 * Sanitizes privacy input.
	 *
	 * @param array $in Raw input.
	 * @return array
	 */
	public static function sanitize_privacy( $in ) {
		// The old "remove" switch lived here; general_defaults() still falls back to it. Saving Privacy drops it,
		// so move it to General first instead of switching it off on the way.
		$old = (array) get_option( self::OPT_PRIVACY, array() );
		$gen = get_option( self::OPT_GENERAL, null );
		if ( isset( $old['remove'] ) && ( ! is_array( $gen ) || ! isset( $gen['remove'] ) ) ) {
			update_option( self::OPT_GENERAL, array( 'remove' => empty( $old['remove'] ) ? 0 : 1 ) + ( is_array( $gen ) ? $gen : array() ) );
		}
		$in = (array) $in;
		return array(
			'local_thumbs'     => empty( $in['local_thumbs'] ) ? 0 : 1,
			'consent'          => isset( $in['consent'] ) && in_array( $in['consent'], array( 'off', 'ask' ), true ) ? $in['consent'] : 'off',
			'consent_text'     => isset( $in['consent_text'] ) ? self::area( $in['consent_text'] ) : '',
			'consent_remember' => empty( $in['consent_remember'] ) ? 0 : 1,
			'consent_banner'   => empty( $in['consent_banner'] ) ? 0 : 1,
		);
	}

	/**
	 * Detects a strict Referrer-Policy on the home page, the usual cause of YouTube's "Error 153".
	 *
	 * @param bool $fresh Bypass the daily cache.
	 * @return string The strict rule, '' if none, '?' if the page could not be fetched.
	 */
	public static function strict_referrer( $fresh = false ) {
		$cached = get_transient( 'devenzi_video_referrer' );
		if ( false !== $cached && ! $fresh ) {
			return (string) $cached;
		}
		$found    = '?';
		$response = wp_remote_get(
			home_url( '/' ),
			array(
				'timeout'     => 5,
				'redirection' => 2,
				'sslverify'   => false, // Loopback request; local certificates are often self-signed.
			)
		);
		if ( ! is_wp_error( $response ) ) {
			$found = '';
			$rules = strtolower( (string) wp_remote_retrieve_header( $response, 'referrer-policy' ) );
			if ( preg_match( '~<meta[^>]+name=["\']referrer["\'][^>]+content=["\']([^"\']+)~i', (string) wp_remote_retrieve_body( $response ), $m ) ) {
				$rules .= ',' . strtolower( $m[1] );
			}
			foreach ( array_map( 'trim', explode( ',', $rules ) ) as $rule ) {
				if ( in_array( $rule, array( 'no-referrer', 'same-origin' ), true ) ) {
					$found = $rule;
				}
			}
		}
		set_transient( 'devenzi_video_referrer', $found, DAY_IN_SECONDS );
		return $found;
	}

	/**
	 * Name of an active known cookie banner plugin, for the admin only; the front end detects banners itself.
	 *
	 * @return string Name, or '' when none of the known ones is active.
	 */
	public static function cookie_banner() {
		$known  = array(
			'borlabs-cookie'     => 'Borlabs Cookie',
			'complianz-gdpr'     => 'Complianz',
			'real-cookie-banner' => 'Real Cookie Banner',
			'cookie-law-info'    => 'CookieYes',
			'cookiebot'          => 'Cookiebot',
		);
		$active = (array) get_option( 'active_plugins', array() );
		if ( is_multisite() ) {
			$active = array_merge( $active, array_keys( (array) get_site_option( 'active_sitewide_plugins', array() ) ) );
		}
		foreach ( $active as $file ) {
			$dir = strtok( (string) $file, '/' );
			foreach ( $known as $slug => $name ) {
				if ( 0 === strpos( (string) $dir, $slug ) ) {
					return $name;
				}
			}
		}
		return '';
	}

	/**
	 * General settings defaults; "remove" falls back to its former location in the privacy option.
	 *
	 * @return array
	 */
	public static function general_defaults() {
		$privacy = (array) get_option( self::OPT_PRIVACY, array() );
		return array(
			'refresh'    => 'hourly',
			'editors'    => 0,
			'remove'     => empty( $privacy['remove'] ) ? 0 : 1,
			'new_layout' => 'slider',
			'new_count'  => 6,
			'new_open'   => 'inline',
			'new_title'  => 1,
			'new_date'   => 1,
		);
	}

	/**
	 * General settings.
	 *
	 * @return array
	 */
	public static function general() {
		return wp_parse_args( (array) get_option( self::OPT_GENERAL, array() ), self::general_defaults() );
	}

	/**
	 * Sanitizes the general settings; missing checkboxes count as off.
	 *
	 * @param array $in Raw input.
	 * @return array
	 */
	public static function sanitize_general( $in ) {
		$in = (array) $in;
		$d  = self::general_defaults();
		return array(
			'refresh'    => self::choice( $in, 'refresh', self::REFRESH, $d['refresh'] ),
			'editors'    => empty( $in['editors'] ) ? 0 : 1,
			'remove'     => empty( $in['remove'] ) ? 0 : 1,
			'new_layout' => self::choice( $in, 'new_layout', self::layouts(), $d['new_layout'] ),
			'new_count'  => isset( $in['new_count'] ) ? max( 1, min( self::max_count(), absint( $in['new_count'] ) ) ) : $d['new_count'],
			'new_open'   => self::choice( $in, 'new_open', self::OPEN_MODES, $d['new_open'] ),
			'new_title'  => empty( $in['new_title'] ) ? 0 : 1,
			'new_date'   => empty( $in['new_date'] ) ? 0 : 1,
		);
	}

	/**
	 * Defaults for a new gallery, including the configured new-gallery settings.
	 *
	 * @return array
	 */
	public static function new_gallery() {
		$g               = self::gallery_defaults();
		$s               = self::general();
		$g['layout']     = in_array( $s['new_layout'], self::layouts(), true ) ? $s['new_layout'] : $g['layout'];
		$g['count']      = (int) $s['new_count'];
		$g['open']       = $s['new_open'];
		$g['show_title'] = (int) $s['new_title'];
		$g['show_date']  = (int) $s['new_date'];
		// The compact list starts with the description: it is what makes a row more than a thumbnail.
		if ( 'list' === $g['layout'] ) {
			$g['show_desc'] = 1;
		}
		return $g;
	}

	/**
	 * A gallery shown in another layout than the saved one (shortcode or block attribute, the Design tab's preview).
	 *
	 * A gallery turned into a compact list this way shows the description, as the list always did before the
	 * switch counted there (2.9.0); a gallery saved as a list keeps what its switch says.
	 *
	 * @param array  $g      Gallery.
	 * @param string $layout Layout to show it in.
	 * @return array
	 */
	public static function with_layout( array $g, $layout ) {
		if ( ! in_array( $layout, self::layouts(), true ) ) {
			return $g;
		}
		if ( 'list' === $layout && 'list' !== ( $g['layout'] ?? '' ) ) {
			$g['show_desc'] = 1;
		}
		$g['layout'] = $layout;
		return $g;
	}

	/**
	 * Default consent text.
	 *
	 * @return string
	 */
	public static function default_consent_text() {
		return __( 'This video is hosted on YouTube. When you play it, data such as your IP address is transferred to Google.', 'screenroom' );
	}
}
