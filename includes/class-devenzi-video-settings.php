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
	const OPT_GENERAL    = 'devenzi_video_general'; // Tab "Settings": refresh, new galleries, access, remove.
	const REFRESH        = array( 'hourly', 'twicedaily', 'daily' );

	const SOURCES    = array( 'channel', 'playlist', 'manual' );
	const CONTENTS   = array( 'videos', 'shorts', 'all' );
	const LAYOUTS    = array( 'slider', 'playlist', 'grid', 'shorts', 'list', 'single' );
	const OPEN_MODES = array( 'inline', 'stage', 'lightbox' );
	const LIST_SIDES = array( 'side', 'below' ); // Where the list of "Player with playlist" sits.
	const ORDERS     = array( 'source', 'newest', 'oldest', 'title', 'views', 'random' );
	const MAX_MANUAL = 50;

	/* Appearance choices. */
	const SCHEMES    = array( 'auto', 'light', 'dark' );
	const RATIOS     = array( '16x9', '4x3', '1x1', '9x16' );
	const SIZES      = array( 's', 'm', 'l' );
	const CAPTIONS   = array( 'below', 'overlay' );
	const PLAYS      = array( 'glass', 'white', 'accent' );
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
			'starts'         => array(), // Own list: video ID => second to start at (from "t=" in the link).
			'captions'       => 0,
			'look_own'       => 0,       // 1: the gallery has a style of its own (studio), else the website's (tab "Design").
			'look'           => array(), // Its style: the same keys as appearance().
			'muted'          => 0,
			'count'          => 6,
			'layout'         => 'slider',
			'show_title'     => 1,
			'show_date'      => 1,
			'show_views'     => 0,
			'show_new'       => 0,
			'show_desc'      => 0,
			'show_subscribe' => 1,
			'open'           => 'inline',
			'autonext'       => 1,
			'list'           => 'side',
			'order'          => 'source',
			'hidden'         => array(),
			'include_words'  => '',
			'exclude_words'  => '',
			'modified'       => 0, // When it was saved last (the overview lists the galleries edited last).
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
			$out[ $slug ]['slug'] = (string) $slug; // Lets extensions tell galleries apart in the output.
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
		$all = self::galleries();
		return isset( $all[ $slug ] ) ? $all[ $slug ] : null;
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
		$all[ $slug ]        = $gallery;
		update_option( self::OPT_GALLERIES, $all, true );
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
	 * Builds a unique slug from a name.
	 *
	 * @param string $name Gallery name.
	 * @return string
	 */
	public static function unique_slug( $name ) {
		$base = sanitize_title( $name );
		$base = '' !== $base ? $base : 'gallery';
		$all  = self::galleries();
		$slug = $base;
		$i    = 2;
		while ( isset( $all[ $slug ] ) ) {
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
				// A source that is not available (Pro after the trial): set up when its stand-in is.
				$shown = self::as_shown( $g );
				$ok    = $shown['source'] !== $g['source'] && self::is_configured( $shown );
		}
		return (bool) apply_filters( 'devenzi_video_gallery_configured', $ok, $g );
	}

	/**
	 * The gallery as this site can show it. A source that is not available – one of Pro after a trial that ended
	 * without buying – is shown with the free source closest to it instead of leaving a hole: several channels
	 * show their first channel, a smart gallery its first channel or playlist, tabs their first gallery. Only for
	 * showing: the saved gallery keeps everything, so with Pro back it is as it was.
	 *
	 * @param array $g Gallery.
	 * @return array The gallery itself, or its stand-in (without one: an empty own selection, which shows nothing).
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
				// Picked sources are feed keys of the library ("channel:ID|content", "playlist:ID"); none: all of them.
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

		// A changed channel input must be resolved again.
		if ( isset( $in['channel_input'] ) && sanitize_text_field( $in['channel_input'] ) !== $g['channel_input'] ) {
			$g['channel_id'] = '';
		}

		$g['name']           = isset( $in['name'] ) ? sanitize_text_field( $in['name'] ) : $g['name'];
		$g['source']         = self::choice( $in, 'source', self::sources(), $g['source'] );
		$g['channel_input']  = isset( $in['channel_input'] ) ? sanitize_text_field( $in['channel_input'] ) : $g['channel_input'];
		$g['content']        = self::choice( $in, 'content', self::CONTENTS, $g['content'] );
		$g['playlist_input'] = isset( $in['playlist_input'] ) ? sanitize_text_field( $in['playlist_input'] ) : $g['playlist_input'];
		$g['count']          = isset( $in['count'] ) ? max( 1, min( self::max_count(), absint( $in['count'] ) ) ) : $g['count'];
		$g['layout']         = self::choice( $in, 'layout', self::layouts(), $g['layout'] );
		$g['open']           = self::choice( $in, 'open', self::OPEN_MODES, $g['open'] );
		$g['list']           = self::choice( $in, 'list', self::LIST_SIDES, $g['list'] );
		$g['order']          = self::choice( $in, 'order', self::ORDERS, $g['order'] );
		$g['include_words']  = isset( $in['include_words'] ) ? sanitize_text_field( $in['include_words'] ) : $g['include_words'];
		$g['exclude_words']  = isset( $in['exclude_words'] ) ? sanitize_text_field( $in['exclude_words'] ) : $g['exclude_words'];

		foreach ( array( 'show_title', 'show_date', 'show_views', 'show_new', 'show_desc', 'show_subscribe', 'autonext', 'captions', 'muted' ) as $flag ) {
			$g[ $flag ] = empty( $in[ $flag ] ) ? 0 : 1;
		}

		$g['look_own'] = empty( $in['look_own'] ) ? 0 : 1;
		if ( isset( $in['look'] ) && is_array( $in['look'] ) ) {
			// The form sends every switch it has; one that is not sent is off.
			$g['look'] = self::sanitize_appearance( array_merge( $in['look'], array( '_toggles' => 1 ) ), self::appearance() );
		}

		if ( isset( $in['videos'] ) ) {
			$g['videos'] = self::parse_video_list( $in['videos'] );
			$g['starts'] = self::parse_video_starts( $in['videos'] );
		}
		if ( isset( $in['hidden'] ) ) {
			$g['hidden'] = self::parse_video_list( $in['hidden'] );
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
	 * Start times in a list of links: "…?v=ID&t=90", "youtu.be/ID?t=1m30s", "…&start=90".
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

	/* ------------------------------------------------------------------ */

	/**
	 * Default appearance ("Modern" preset).
	 *
	 * @return array
	 */
	public static function appearance_defaults() {
		return array(
			'preset'     => 'modern',
			'accent'     => '#0f2d7a',
			'scheme'     => 'auto',
			'text_color' => '',
			'radius'     => 14,
			'gap'        => 18,
			'ratio'      => '16x9',
			'card_size'  => 'm',
			'caption'    => 'below',
			'play_style' => 'glass',
			'play_shape' => 'circle',
			'play_icon'  => 'solid',
			'hover'      => 'zoom',
			'shadow'     => 1,
			'ambient'    => 1,
			'autoplay'   => 0,
		);
	}

	/**
	 * Values each preset sets.
	 *
	 * @return array
	 */
	public static function presets() {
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
				'play_style' => 'white',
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
				'play_style' => 'accent',
				'hover'      => 'lift',
				'shadow'     => 1,
				'caption'    => 'overlay',
			),
		);
	}

	/**
	 * Appearance settings. Values saved by version 2.0 are mapped to the new options.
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
		if ( isset( $saved['play_style'] ) ) {
			$plays               = array(
				'light' => 'white',
				'dark'  => 'glass',
				'red'   => 'accent',
			);
			$saved['play_style'] = isset( $plays[ $saved['play_style'] ] ) ? $plays[ $saved['play_style'] ] : $saved['play_style'];
		}
		if ( ! isset( $saved['accent'] ) && ! empty( $saved['button_bg'] ) ) {
			$saved['accent'] = $saved['button_bg'];
		}

		return self::sanitize_appearance( $saved, self::appearance_defaults() );
	}

	/**
	 * The style a gallery is drawn with: its own (studio), else the website's.
	 *
	 * @param array $g Gallery.
	 * @return array Appearance.
	 */
	public static function appearance_for( array $g ) {
		$site = self::appearance();
		if ( empty( $g['look_own'] ) || empty( $g['look'] ) || ! is_array( $g['look'] ) ) {
			return $site;
		}
		return self::sanitize_appearance( array_merge( $g['look'], array( '_toggles' => 1 ) ), $site );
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

		$out['preset']     = self::choice( $in, 'preset', self::PRESETS, $out['preset'] );
		$out['scheme']     = self::choice( $in, 'scheme', self::SCHEMES, $out['scheme'] );
		$out['ratio']      = self::choice( $in, 'ratio', self::RATIOS, $out['ratio'] );
		$out['card_size']  = self::choice( $in, 'card_size', self::SIZES, $out['card_size'] );
		$out['caption']    = self::choice( $in, 'caption', self::CAPTIONS, $out['caption'] );
		$out['play_style'] = self::choice( $in, 'play_style', self::PLAYS, $out['play_style'] );
		$out['play_shape'] = self::choice( $in, 'play_shape', self::SHAPES, $out['play_shape'] );
		$out['play_icon']  = self::choice( $in, 'play_icon', self::ICONS, $out['play_icon'] );
		$out['hover']      = self::choice( $in, 'hover', self::HOVERS, $out['hover'] );

		if ( isset( $in['accent'] ) ) {
			$color         = sanitize_hex_color( $in['accent'] );
			$out['accent'] = $color ? $color : $out['accent'];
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

		// Checkboxes: only touched when the form says it contains them (unchecked boxes are not submitted).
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
		$in = (array) $in;
		return array(
			'local_thumbs'     => empty( $in['local_thumbs'] ) ? 0 : 1,
			'consent'          => isset( $in['consent'] ) && in_array( $in['consent'], array( 'off', 'ask' ), true ) ? $in['consent'] : 'off',
			'consent_text'     => isset( $in['consent_text'] ) ? sanitize_textarea_field( $in['consent_text'] ) : '',
			'consent_remember' => empty( $in['consent_remember'] ) ? 0 : 1,
			'consent_banner'   => empty( $in['consent_banner'] ) ? 0 : 1,
		);
	}

	/**
	 * The referrer rule the site's pages send (header or meta tag) – a strict one ("no-referrer", "same-origin") is
	 * the usual cause of YouTube's "Error 153". Asked once a day from the admin, by a request to the own home page.
	 *
	 * @param bool $fresh Ask again instead of using the stored answer.
	 * @return string The strict rule found, '' when the rule is fine, '?' when the page could not be read.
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
				'sslverify'   => false, // Our own site, often with a local certificate.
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
	 * The cookie banner plugin active on this site, by name – for the privacy tab only. The front end asks the
	 * banner itself (frontend.js), so banners added without a plugin work too.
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
	 * Defaults of the tab "Settings". "remove" lived under privacy up to 7.1 – a site that switched it on keeps it.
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
	 * The settings of the tab "Settings".
	 *
	 * @return array
	 */
	public static function general() {
		return wp_parse_args( (array) get_option( self::OPT_GENERAL, array() ), self::general_defaults() );
	}

	/**
	 * Sanitizes the tab "Settings" (a switch not sent is off).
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
	 * A new gallery: the defaults, with what the tab "Settings" says new galleries start with.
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
