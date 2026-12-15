<?php
/**
 * Front-end markup for all layouts.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders galleries.
 */
final class Devenzi_Video_Render {

	/**
	 * Play icon of the gallery currently being rendered.
	 *
	 * @var string
	 */
	private static $play_icon = 'solid';

	// Videos younger than this get the "New" badge.
	const NEW_AGE = 7 * DAY_IN_SECONDS;

	/**
	 * Running instance counter for unique IDs.
	 *
	 * @var int
	 */
	private static $instance = 0;

	/**
	 * Empty slots the studio preview adds after the videos, so a short list already shows the full layout.
	 *
	 * @var int
	 */
	private static $ghosts = 0;

	/**
	 * How many times wider than its box the 16:9 picture is shown in the gallery being rendered: the picture covers
	 * the box, so a square box shows it 16/9 as wide, a portrait 9:16 box (Shorts) about 3.2 times. image() asks
	 * for a picture that wide, else the browser takes the small copy and blows it up.
	 *
	 * @var float
	 */
	private static $stretch = 1.0;

	/**
	 * Strips hashtags from a title, keeping the original if nothing would remain.
	 *
	 * @param string $title Raw title.
	 * @return string
	 */
	public static function clean_title( $title ) {
		$clean = trim( (string) preg_replace( '/\s*#[\p{L}\p{N}_]+/u', '', (string) $title ) );
		return '' !== $clean ? $clean : trim( (string) $title );
	}

	/**
	 * Date and view count line, as enabled in the gallery.
	 *
	 * @param array $g    Gallery.
	 * @param array $item Video.
	 * @return string Plain text, '' when nothing is shown.
	 */
	private static function meta( array $g, array $item ) {
		$parts = array();
		if ( $g['show_date'] && ! empty( $item['published'] ) ) {
			$parts[] = date_i18n( get_option( 'date_format' ), (int) $item['published'] );
		}
		if ( $g['show_views'] && ! empty( $item['views'] ) ) {
			/* translators: %s: number of views. */
			$parts[] = sprintf( _n( '%s view', '%s views', (int) $item['views'], 'screenroom' ), number_format_i18n( (int) $item['views'] ) );
		}
		return implode( ' · ', $parts );
	}

	/**
	 * Whether a video gets the "New" badge.
	 *
	 * @param array $g    Gallery.
	 * @param array $item Video.
	 * @return bool
	 */
	private static function is_new( array $g, array $item ) {
		return ! empty( $g['show_new'] ) && ! empty( $item['published'] ) && (int) $item['published'] > time() - self::NEW_AGE;
	}

	/**
	 * The data-start attribute for manual videos linked with "t=".
	 *
	 * @param array $item Video.
	 * @return string
	 */
	private static function start_attr( array $item ) {
		return ! empty( $item['start'] ) ? ' data-start="' . (int) $item['start'] . '"' : '';
	}

	/**
	 * Escapes plain text and turns URLs into nofollow links.
	 *
	 * @param string $text Plain text.
	 * @return string
	 */
	public static function linkify( $text ) {
		$parts = preg_split( '~(https?://[^\s<>"]+[^\s<>".,;:!?)\]])~u', (string) $text, -1, PREG_SPLIT_DELIM_CAPTURE );
		$out   = '';
		foreach ( (array) $parts as $i => $part ) {
			$out .= $i % 2
				? '<a href="' . esc_url( $part ) . '" target="_blank" rel="noopener nofollow">' . esc_html( $part ) . '</a>'
				: esc_html( $part );
		}
		return $out;
	}

	/**
	 * Inline CSS variables from the appearance settings.
	 *
	 * @param array $a Appearance.
	 * @return string
	 */
	private static function style_vars( array $a ) {
		$ratios = array(
			'16x9' => '16 / 9',
			'4x3'  => '4 / 3',
			'1x1'  => '1 / 1',
			'9x16' => '9 / 16',
		);
		// Every part has a fill of its own. The marked parts (playing video, sort buttons, tabs …) carry the general
		// --vsfy-accent, so parts without a setting of their own and custom CSS keep working.
		$fills  = Devenzi_Video_Settings::fills( $a );
		$marked = Devenzi_Video_Settings::fill_parts( $fills['active_fill'] );
		$vars   = array(
			'--vsfy-accent' => $marked[0],
			'--vsfy-radius' => (int) $a['radius'] . 'px',
			'--vsfy-gap'    => (int) $a['gap'] . 'px',
			'--vsfy-ratio'  => isset( $ratios[ $a['ratio'] ] ) ? $ratios[ $a['ratio'] ] : '16 / 9',
		);
		if ( $a['text_color'] ) {
			$vars['--vsfy-ink'] = $a['text_color'];
		}
		// Text on a light fill is dark, with a thin edge so a white button still shows on a light page.
		$vars += self::on_vars( $fills['active_fill'], '', false );
		if ( '' !== $marked[1] ) {
			$vars['--vsfy-accent-2'] = $marked[1];
			$vars['--vsfy-fill']     = self::fill_css( $fills['active_fill'] );
		}
		// "Aura in your colors" (Pro): the two colors of its light, from a fill of its own or the highlight.
		if ( 'aurabrand' === ( isset( $a['hover'] ) ? $a['hover'] : '' ) ) {
			$aura                  = Devenzi_Video_Settings::fill_parts( $fills['aura_fill'] );
			$vars['--vsfy-aura-1'] = $aura[0];
			$vars['--vsfy-aura-2'] = '' !== $aura[1] ? $aura[1] : $aura[0];
		}
		// The play button: white and dark have looks of their own (frontend.css), any other fill comes as variables.
		if ( 'own' === self::play_tone( $fills['play_fill'] ) ) {
			$play                    = Devenzi_Video_Settings::fill_parts( $fills['play_fill'] );
			$vars['--vsfy-c-play']   = $play[0];
			$vars['--vsfy-f-play']   = self::fill_css( $fills['play_fill'] );
			$vars['--vsfy-g-play']   = self::fill_css( $fills['play_fill'], 'ad' );
			$vars['--vsfy-g-play-h'] = self::fill_css( $fills['play_fill'], 'd9' );
		}
		if ( ! empty( $a['play_ink'] ) ) {
			$vars['--vsfy-i-play'] = $a['play_ink'];
		}
		foreach ( array(
			'nav_fill'   => 'nav',
			'badge_fill' => 'badge',
		) as $key => $part ) {
			if ( $fills[ $key ] !== $fills['active_fill'] ) {
				$one                         = Devenzi_Video_Settings::fill_parts( $fills[ $key ] );
				$vars[ '--vsfy-c-' . $part ] = $one[0];
				$vars[ '--vsfy-f-' . $part ] = self::fill_css( $fills[ $key ] );
				$vars                       += self::on_vars( $fills[ $key ], '-' . $part, true );
			}
		}

		$css = '';
		foreach ( $vars as $name => $value ) {
			$css .= $name . ':' . $value . ';';
		}
		return $css;
	}

	/**
	 * Thumbnail markup, or a placeholder while no local copy exists.
	 *
	 * @param string $id           Video ID.
	 * @param string $sizes        The sizes attribute: the width of the box.
	 * @param bool   $allow_remote Allow YouTube URLs.
	 * @param float  $stretch      How many times wider than the box the picture is shown (cut to a narrower box).
	 * @return string
	 */
	public static function image( $id, $sizes, $allow_remote, $stretch = 1.0 ) {
		$large = Devenzi_Video_Thumbs::url( $id, 'large', $allow_remote );
		$small = Devenzi_Video_Thumbs::url( $id, 'small', $allow_remote );

		if ( ! $large && ! $small ) {
			return '<span class="vsfy-ph" aria-hidden="true"></span>';
		}

		$src    = $small ? $small : $large;
		$srcset = array();
		if ( $small ) {
			$srcset[] = esc_url( $small ) . ' 320w';
		}
		if ( $large ) {
			$srcset[] = esc_url( $large ) . ' ' . Devenzi_Video_Thumbs::width( $id ) . 'w';
		}
		// The CSS sets the picture's size, so width and height only matter to WordPress: in a post it puts "auto" in
		// front of the sizes of a lazy picture with a width, and the browser then picks by the box, the small copy.
		// A cut picture leaves them out and keeps the sizes given here.
		$dims = ' width="640" height="360"';
		if ( $stretch > 1 ) {
			$sizes = self::stretch_sizes( $sizes, $stretch );
			$dims  = '';
		}

		return sprintf(
			'<img src="%1$s" srcset="%2$s" sizes="%3$s" alt=""%4$s loading="lazy" decoding="async">',
			esc_url( $src ),
			esc_attr( implode( ', ', $srcset ) ),
			esc_attr( $sizes ),
			$dims
		);
	}

	/**
	 * A sizes attribute for a picture shown $stretch times as wide as its box: each width (the last value of each
	 * entry, not the media condition) grows by that factor.
	 *
	 * @param string $sizes   The sizes attribute.
	 * @param float  $stretch Factor.
	 * @return string
	 */
	public static function stretch_sizes( $sizes, $stretch ) {
		$out = array();
		foreach ( explode( ',', $sizes ) as $part ) {
			$out[] = preg_replace_callback(
				'~(\d+(?:\.\d+)?)(px|vw)\s*$~',
				static function ( $m ) use ( $stretch ) {
					return (int) ceil( (float) $m[1] * $stretch ) . $m[2];
				},
				trim( $part )
			);
		}
		return implode( ', ', $out );
	}

	/**
	 * Badges on a thumbnail.
	 *
	 * @param array $g    Gallery.
	 * @param array $item Video.
	 * @return string
	 */
	private static function badges( array $g, array $item ) {
		$out = '';
		if ( self::is_new( $g, $item ) ) {
			$out .= '<span class="vsfy-badge vsfy-badge--new">' . esc_html__( 'New', 'screenroom' ) . '</span>';
		}
		// Redundant on the Shorts wall.
		if ( ! empty( $item['short'] ) && 'shorts' !== $g['layout'] ) {
			$out .= '<span class="vsfy-badge">' . esc_html__( 'Short', 'screenroom' ) . '</span>';
		}
		/**
		 * Filters the badge markup, without the wrapper.
		 *
		 * @param string $out  Markup.
		 * @param array  $g    Gallery.
		 * @param array  $item Video.
		 */
		$out = (string) apply_filters( 'devenzi_video_badges', $out, $g, $item );
		$out = $out ? '<span class="vsfy-badges">' . $out . '</span>' : '';

		// Only API sources (Pro) provide a duration.
		if ( ! empty( $item['duration'] ) ) {
			$out .= '<span class="vsfy-duration">' . esc_html( self::duration( (int) $item['duration'] ) ) . '</span>';
		}
		return $out;
	}

	/**
	 * Formats a length in seconds as 4:05 or 1:02:09.
	 *
	 * @param int $seconds Length.
	 * @return string
	 */
	public static function duration( $seconds ) {
		$h = intdiv( $seconds, 3600 );
		$m = intdiv( $seconds % 3600, 60 );
		$s = $seconds % 60;
		return $h ? sprintf( '%d:%02d:%02d', $h, $m, $s ) : sprintf( '%d:%02d', $m, $s );
	}

	/**
	 * Play icon.
	 *
	 * @return string
	 */
	private static function play_icon() {
		return '<span class="vsfy-play" aria-hidden="true">' . self::play_svg( self::$play_icon ) . '</span>';
	}

	/**
	 * A fill as a CSS background: the color, or the gradient of its two colors.
	 *
	 * @param string $fill  "#hex" or "#hex,#hex,direction".
	 * @param string $alpha Two hex digits of opacity for every color ('' for solid), e.g. for glass.
	 * @return string CSS background value ('' when it is not a fill).
	 */
	public static function fill_css( $fill, $alpha = '' ) {
		$p = Devenzi_Video_Settings::fill_parts( $fill );
		if ( ! $p ) {
			return '';
		}
		$one = self::hex6( $p[0] ) . $alpha;
		if ( '' === $p[1] ) {
			return $one;
		}
		$two = self::hex6( $p[1] ) . $alpha;
		return 'radial' === $p[2]
			? 'radial-gradient(circle at 50% 40%, ' . $one . ', ' . $two . ')'
			: 'linear-gradient(' . (int) $p[2] . 'deg, ' . $one . ', ' . $two . ')';
	}

	/**
	 * A hex color with six digits (#abc becomes #aabbcc), so an opacity can be appended.
	 *
	 * @param string $hex Color.
	 * @return string
	 */
	private static function hex6( $hex ) {
		return 4 === strlen( $hex ) ? '#' . $hex[1] . $hex[1] . $hex[2] . $hex[2] . $hex[3] . $hex[3] : $hex;
	}

	/**
	 * Which look the play button's fill has: white, dark, or a color of its own.
	 *
	 * @param string $fill Fill.
	 * @return string white, dark or own.
	 */
	public static function play_tone( $fill ) {
		if ( in_array( $fill, array( '#ffffff', '#fff' ), true ) ) {
			return 'white';
		}
		return '#14161b' === $fill ? 'dark' : 'own';
	}

	/**
	 * Text color and edge for what sits on a fill: dark text and a thin edge on a light fill (white, amber …), so the
	 * subscribe button, the "New" badge, filled arrows and pressed buttons stay readable. A gradient counts by the
	 * color halfway.
	 *
	 * @param string $fill   Fill ("#hex" or "#hex,#hex,direction").
	 * @param string $suffix Name suffix of the variables, e.g. "-nav".
	 * @param bool   $always Also give white text and no edge (a part inside a light gallery color).
	 * @return array CSS variables.
	 */
	public static function on_vars( $fill, $suffix = '', $always = false ) {
		$parts = Devenzi_Video_Settings::fill_parts( $fill );
		$color = $parts ? self::hex6( $parts[0] ) : '';
		if ( $parts && '' !== $parts[1] && 7 === strlen( $color ) ) {
			$two = self::hex6( $parts[1] );
			$mid = '#';
			for ( $i = 1; $i < 7; $i += 2 ) {
				$mid .= sprintf( '%02x', (int) round( ( hexdec( substr( $color, $i, 2 ) ) + hexdec( substr( $two, $i, 2 ) ) ) / 2 ) );
			}
			$color = $mid;
		}
		if ( self::is_light( $color ) ) {
			return array(
				'--vsfy-on' . $suffix   => '#14161b',
				'--vsfy-edge' . $suffix => 'inset 0 0 0 1px rgba(20, 22, 27, .16)',
			);
		}
		return $always ? array(
			'--vsfy-on' . $suffix   => '#fff',
			'--vsfy-edge' . $suffix => '0 0 0 0 transparent',
		) : array();
	}

	/**
	 * Whether a color is light, so that what sits on it has to be dark.
	 *
	 * @param string $hex Color.
	 * @return bool
	 */
	public static function is_light( $hex ) {
		$hex = self::hex6( (string) $hex );
		if ( 7 !== strlen( $hex ) ) {
			return false;
		}
		return ( 0.299 * hexdec( substr( $hex, 1, 2 ) ) + 0.587 * hexdec( substr( $hex, 3, 2 ) ) + 0.114 * hexdec( substr( $hex, 5, 2 ) ) ) > 170;
	}

	/**
	 * Play icon SVG; also used by the admin icon picker.
	 *
	 * @param string $icon One of Devenzi_Video_Settings::ICONS.
	 * @return string
	 */
	public static function play_svg( $icon ) {
		// Each triangle has its area centroid at the centre (12, 12), so it sits optically in the middle of any
		// button shape without CSS nudging; the rounded one already does.
		$paths = array(
			'solid'   => 'M7.67 4.5v15l13-7.5z',
			'round'   => 'M7.5 6.1c0-1.2 1.3-1.9 2.3-1.3l9.2 5.9c.9.6.9 2 0 2.6l-9.2 5.9c-1 .6-2.3-.1-2.3-1.3z',
			'slim'    => 'M8.83 3.5v17l9.5-8.5z',
			'outline' => 'M7.5 6.1c0-1.2 1.3-1.9 2.3-1.3l9.2 5.9c.9.6.9 2 0 2.6l-9.2 5.9c-1 .6-2.3-.1-2.3-1.3z',
		);
		$path  = isset( $paths[ $icon ] ) ? $paths[ $icon ] : $paths['solid'];
		return '<svg viewBox="0 0 24 24" focusable="false"><path d="' . $path . '"/></svg>';
	}

	/**
	 * Play-button facade.
	 *
	 * @param array  $g            Gallery.
	 * @param array  $item         Video.
	 * @param string $sizes        The sizes attribute.
	 * @param bool   $allow_remote Allow YouTube URLs.
	 * @return string
	 */
	public static function facade( array $g, array $item, $sizes, $allow_remote ) {
		$title = self::clean_title( $item['title'] );
		$label = $title
			/* translators: %s: video title. */
			? sprintf( __( 'Play video: %s', 'screenroom' ), $title )
			: __( 'Play video', 'screenroom' );

		return sprintf(
			'<button type="button" class="vsfy-facade" data-vsfy-facade aria-label="%1$s">%2$s%3$s%4$s</button>',
			esc_attr( $label ),
			self::image( $item['id'], $sizes, $allow_remote, self::$stretch ),
			self::play_icon(),
			self::badges( $g, $item )
		);
	}

	/**
	 * Renders a gallery.
	 *
	 * @param array $g     Gallery settings.
	 * @param array $items Videos.
	 * @param array $opts  Options: preview (bool), appearance (array), privacy (array).
	 * @return string
	 */
	public static function gallery( array $g, array $items, array $opts = array() ) {
		$g       = wp_parse_args( $g, Devenzi_Video_Settings::gallery_defaults() );
		$preview = ! empty( $opts['preview'] );

		/**
		 * Filters the videos right before rendering. Runs on page views, so use cached data only.
		 *
		 * @param array $items Videos.
		 * @param array $g     Gallery.
		 */
		$items   = (array) apply_filters( 'devenzi_video_render_items', $items, $g );
		$a       = isset( $opts['appearance'] ) ? $opts['appearance'] : Devenzi_Video_Settings::appearance_for( $g );
		$privacy = isset( $opts['privacy'] ) ? $opts['privacy'] : Devenzi_Video_Settings::privacy();
		$layout  = in_array( $g['layout'], Devenzi_Video_Settings::layouts(), true ) ? $g['layout'] : 'slider';
		$a       = wp_parse_args( $a, Devenzi_Video_Settings::appearance_defaults() );

		self::$play_icon = $a['play_icon'];

		// Shorts are always portrait.
		if ( 'shorts' === $layout ) {
			$a['ratio'] = '9x16';
		}
		$stretches     = array(
			'4x3'  => 4 / 3,
			'1x1'  => 16 / 9,
			'9x16' => 256 / 81,
		);
		self::$stretch = isset( $stretches[ $a['ratio'] ] ) ? $stretches[ $a['ratio'] ] : 1.0;

		// On the site a single video is shown as the single player. The studio's design mode keeps the
		// chosen layout and fills it up with empty slots instead, so the layout can be judged with one video.
		$ghosts       = $preview && ! empty( $opts['ghosts'] );
		self::$ghosts = $ghosts ? self::ghost_count( $g, $layout, count( $items ) ) : 0;
		if ( ! $ghosts && 1 === count( $items ) && in_array( $layout, array( 'playlist', 'slider' ), true ) ) {
			$layout = 'single';
		}

		$fills   = Devenzi_Video_Settings::fills( $a );
		$tone    = self::play_tone( $fills['play_fill'] );
		$classes = array(
			'vsfy',
			'vsfy--' . $layout,
			// Solid buttons keep their old classes (vsfy--play-white, vsfy--play-accent), so custom CSS keeps working.
			'vsfy--play-' . ( 'solid' === $a['play_style'] ? ( 'own' === $tone ? 'accent' : $tone ) : $a['play_style'] ),
			'vsfy--pcolor-' . $tone,
			'vsfy--shape-' . $a['play_shape'],
			'vsfy--icon-' . $a['play_icon'],
			'vsfy--hover-' . $a['hover'],
			'vsfy--style-' . sanitize_html_class( $a['preset'] ),
			'vsfy--cap-' . ( 'list' === $layout ? 'below' : $a['caption'] ), // List rows always place text beside the image.
			'vsfy--size-' . $a['card_size'],
		);
		foreach ( array(
			'nav_fill'   => 'nav',
			'badge_fill' => 'badge',
		) as $key => $part ) {
			if ( $fills[ $key ] !== $fills['active_fill'] ) {
				$classes[] = 'vsfy--c-' . $part; // That part in a fill of its own (--vsfy-c-…, --vsfy-f-…).
			}
		}
		if ( ! empty( $a['play_ink'] ) ) {
			$classes[] = 'vsfy--play-inked'; // The icon in a color of its own (--vsfy-i-play).
		}
		if ( 'own' === $tone && 'solid' === $a['play_style'] ) {
			$first = Devenzi_Video_Settings::fill_parts( $fills['play_fill'] );
			if ( self::is_light( $first[0] ) ) {
				$classes[] = 'vsfy--play-ink'; // A light button: the icon is dark.
			}
		}
		if ( ! $a['shadow'] ) {
			$classes[] = 'vsfy--flat';
		}
		if ( 'auto' !== $a['scheme'] ) {
			$classes[] = 'vsfy--' . $a['scheme'];
		}
		if ( $a['ambient'] ) {
			$classes[] = 'vsfy--ambient';
		}
		if ( '9x16' === $a['ratio'] ) {
			$classes[] = 'vsfy--portrait';
		}
		if ( 'stage' === $g['open'] ) {
			$classes[] = 'vsfy--open-stage';
		}
		// Navigation options as classes, so the studio preview can toggle them client-side.
		if ( 'slider' === $layout ) {
			foreach ( array(
				'nav_place'    => 'nav',
				'nav_style'    => 'arrows',
				'nav_size'     => 'arrows',
				'nav_progress' => 'progress',
			) as $key => $prefix ) {
				$classes[] = 'vsfy--' . $prefix . '-' . ( isset( $g[ $key ] ) ? sanitize_html_class( $g[ $key ] ) : Devenzi_Video_Settings::gallery_defaults()[ $key ] );
			}
		}
		// "List below" is theater mode from the start.
		if ( 'playlist' === $layout && 'below' === $g['list'] ) {
			$classes[] = 'is-theater';
		}
		// "Grid below": the whole list in rows below the player, no theater switch.
		if ( 'playlist' === $layout && 'grid' === $g['list'] ) {
			$classes[] = 'vsfy--list-grid';
		}

		$uid  = 'vsfy-' . ( ++self::$instance );
		$attr = array(
			'class'                 => implode( ' ', $classes ),
			'id'                    => $uid,
			'style'                 => self::style_vars( $a ),
			'data-vsfy'             => $layout,
			'data-open'             => in_array( $g['open'], array( 'lightbox', 'stage' ), true ) ? $g['open'] : 'inline',
			'data-autonext'         => $g['autonext'] ? '1' : '0',
			'data-captions'         => empty( $g['captions'] ) ? '0' : '1',
			'data-muted'            => empty( $g['muted'] ) ? '0' : '1',
			'data-autoplay'         => $a['autoplay'] && 'slider' === $layout ? '1' : '0',
			'data-consent'          => 'ask' === $privacy['consent'] ? 'ask' : 'off',
			'data-consent-banner'   => empty( $privacy['consent_banner'] ) ? '0' : '1',
			'data-consent-text'     => $privacy['consent_text'] ? $privacy['consent_text'] : Devenzi_Video_Settings::default_consent_text(),
			'data-consent-button'   => __( 'Play video', 'screenroom' ),
			'data-consent-remember' => $privacy['consent_remember'] ? __( 'Always play YouTube videos', 'screenroom' ) : '',
			'data-label-play'       => __( 'Play video', 'screenroom' ),
			'data-label-close'      => __( 'Close', 'screenroom' ),
			'data-label-prev'       => __( 'Previous video', 'screenroom' ),
			'data-label-next'       => __( 'Next video', 'screenroom' ),
			'data-label-upnext'     => __( 'Up next', 'screenroom' ),
			'data-label-now'        => __( 'Play now', 'screenroom' ),
			'data-label-cancel'     => __( 'Cancel', 'screenroom' ),
			'data-label-youtube'    => __( 'Watch on YouTube', 'screenroom' ),
		);

		/**
		 * Attributes of the gallery root element.
		 *
		 * @param array  $attr   Attributes (escaped on output).
		 * @param array  $g      Gallery.
		 * @param string $layout Layout.
		 * @param array  $a      Appearance.
		 */
		$attr = apply_filters( 'devenzi_video_gallery_attributes', $attr, $g, $layout, $a );

		$html = '<div';
		foreach ( $attr as $name => $value ) {
			$html .= ' ' . $name . '="' . esc_attr( $value ) . '"';
		}
		$html .= '>';

		/**
		 * Extra markup at the start of the gallery, inside the root element (e.g. a search field).
		 *
		 * @param string $extra  Markup.
		 * @param array  $g      Gallery.
		 * @param array  $items  Videos.
		 * @param string $layout Layout.
		 */
		$html .= apply_filters( 'devenzi_video_gallery_start', '', $g, $items, $layout );

		$allow_remote = $preview || ! $privacy['local_thumbs'];

		/**
		 * Short-circuits layout rendering; return null for the built-in layouts.
		 *
		 * @param string|null $inner        Markup inside the root element.
		 * @param string      $layout       Layout.
		 * @param array       $g            Gallery.
		 * @param array       $items        Videos.
		 * @param bool        $allow_remote Whether YouTube thumbnail URLs may be used.
		 */
		$inner = apply_filters( 'devenzi_video_render_layout', null, $layout, $g, $items, $allow_remote );
		if ( null === $inner ) {
			switch ( $layout ) {
				case 'playlist':
				case 'single':
					$inner = self::layout_player( $g, $items, $allow_remote, 'playlist' === $layout );
					break;
				default:
					$inner = self::layout_cards( $g, $items, $allow_remote, $layout );
			}
		}
		// Layouts of their own (Stories, the testimonial wall …) get the button at the top right too.
		if ( false === strpos( (string) $inner, 'vsfy-subscribe' ) ) {
			$subscribe = self::subscribe( $g );
			if ( '' !== $subscribe ) {
				$inner = '<div class="vsfy-head">' . $subscribe . '</div>' . $inner;
			}
		}
		$html        .= $inner;
		self::$ghosts = 0;

		/**
		 * Extra markup at the end of the gallery, inside the root element.
		 *
		 * @param string $extra  Markup.
		 * @param array  $g      Gallery.
		 * @param array  $items  Videos.
		 * @param string $layout Layout.
		 */
		$html .= apply_filters( 'devenzi_video_gallery_end', '', $g, $items, $layout );
		$html .= '</div>';

		/**
		 * Complete gallery markup.
		 *
		 * @param string $html  Markup.
		 * @param array  $g     Gallery.
		 * @param array  $items Videos.
		 * @param array  $opts  Render options.
		 */
		return apply_filters( 'devenzi_video_gallery_html', $html, $g, $items, $opts );
	}

	/**
	 * Subscribe button.
	 *
	 * @param array $g Gallery.
	 * @return string
	 */
	private static function subscribe( array $g ) {
		$channel = '';
		if ( 'channel' === $g['source'] && ! empty( $g['show_subscribe'] ) ) {
			$channel = (string) $g['channel_id'];
		} elseif ( 'playlist' === $g['source'] && ! empty( $g['pl_subscribe'] ) ) {
			// The channel the playlist belongs to, as named by its feed.
			$key     = Devenzi_Video_Sources::feed_key( $g );
			$channel = $key ? Devenzi_Video_Feed::channel( $key ) : '';
		}
		if ( '' === $channel ) {
			return '';
		}
		$g['channel_id'] = $channel;
		$g               = wp_parse_args( $g, Devenzi_Video_Settings::gallery_defaults() );
		$text            = '' !== trim( (string) $g['sub_text'] ) ? $g['sub_text'] : __( 'Subscribe', 'screenroom' );
		return sprintf(
			'<a class="vsfy-subscribe vsfy-subscribe--%3$s vsfy-subscribe--%4$s" href="%1$s" target="_blank" rel="noopener"%6$s>%5$s<span>%2$s</span></a>',
			esc_url( 'https://www.youtube.com/channel/' . $g['channel_id'] . '?sub_confirmation=1' ),
			esc_html( $text ),
			esc_attr( $g['sub_color'] ),
			esc_attr( $g['sub_shape'] ),
			self::subscribe_icon( $g['sub_icon'] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup.
			// The button's own fill takes the place of the general color for this button only.
			in_array( $g['sub_color'], array( 'accent', 'outline' ), true ) && ! empty( $g['sub_fill'] ) ? ' style="' . esc_attr( '--vsfy-accent:' . Devenzi_Video_Settings::fill_parts( $g['sub_fill'] )[0] . ';--vsfy-fill:' . self::fill_css( $g['sub_fill'] ) . self::on_css( $g['sub_fill'] ) ) . '"' : ''
		);
	}

	/**
	 * on_vars() of a fill of its own as inline CSS, starting with ";".
	 *
	 * @param string $fill Fill.
	 * @return string
	 */
	private static function on_css( $fill ) {
		$css = '';
		foreach ( self::on_vars( $fill, '', true ) as $name => $value ) {
			$css .= ';' . $name . ':' . $value;
		}
		return $css;
	}

	/**
	 * Symbol of the subscribe button.
	 *
	 * @param string $icon youtube, bell or none.
	 * @return string Static SVG markup.
	 */
	public static function subscribe_icon( $icon ) {
		if ( 'bell' === $icon ) {
			return '<svg viewBox="0 0 24 24" width="17" height="17" aria-hidden="true" focusable="false" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 16.5V11a6 6 0 0 1 12 0v5.5l1.6 1.8H4.4z"/><path d="M10 21a2.2 2.2 0 0 0 4 0"/></svg>';
		}
		if ( 'none' === $icon ) {
			return '';
		}
		return '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M23.5 6.2a3 3 0 0 0-2.1-2.1C19.5 3.6 12 3.6 12 3.6s-7.5 0-9.4.5A3 3 0 0 0 .5 6.2 31 31 0 0 0 0 12a31 31 0 0 0 .5 5.8 3 3 0 0 0 2.1 2.1c1.9.5 9.4.5 9.4.5s7.5 0 9.4-.5a3 3 0 0 0 2.1-2.1A31 31 0 0 0 24 12a31 31 0 0 0-.5-5.8ZM9.6 15.6V8.4l6.3 3.6-6.3 3.6Z"/></svg>';
	}

	/**
	 * Number of empty slots the studio preview adds, so a short list shows the layout as it will look.
	 * Feeds stop at the chosen number of videos; "Own selection" fills the layout.
	 *
	 * @param array  $g      Gallery.
	 * @param string $layout Layout.
	 * @param int    $count  Videos shown.
	 * @return int
	 */
	private static function ghost_count( array $g, $layout, $count ) {
		$fill = array(
			'slider'   => 6,
			'playlist' => 5,
			'grid'     => 6,
			'shorts'   => 6,
			'list'     => 4,
		);
		/**
		 * Number of slots the studio's design mode shows at least, per layout (0: no empty slots).
		 *
		 * @param int    $target Slots.
		 * @param array  $g      Gallery.
		 * @param string $layout Layout.
		 */
		$target = (int) apply_filters( 'devenzi_video_ghost_target', isset( $fill[ $layout ] ) ? $fill[ $layout ] : 0, $g, $layout );
		if ( $target < 1 ) {
			return 0;
		}
		if ( 'manual' !== $g['source'] && ! empty( $g['count'] ) ) {
			// The number counts the videos of the source; single videos come on top.
			$target = min( $target, (int) $g['count'] + count( Devenzi_Video_Sources::single_ids( $g ) ) );
		}
		return max( 0, $target - (int) $count );
	}

	/**
	 * Empty slots after the cards of the studio preview.
	 *
	 * @param array $g     Gallery.
	 * @param int   $first Position of the first slot.
	 * @return string
	 */
	private static function ghost_cards( array $g, $first ) {
		$html = '';
		for ( $i = 0; $i < self::$ghosts; $i++ ) {
			$html .= sprintf(
				'<div class="vsfy-card vsfy-ghost" aria-hidden="true"><div class="vsfy-media"><span class="vsfy-ghost-label">%1$s</span></div>%2$s</div>',
				/* translators: %d: position of the video in the list. */
				esc_html( sprintf( __( 'Video %d', 'screenroom' ), $first + $i ) ),
				$g['show_title'] ? '<div class="vsfy-card-body"><span class="vsfy-ghost-line"></span><span class="vsfy-ghost-line is-short"></span></div>' : ''
			);
		}
		return $html;
	}

	/**
	 * Card layouts: slider, grid, list and Shorts wall.
	 *
	 * @param array  $g            Gallery.
	 * @param array  $items        Videos.
	 * @param bool   $allow_remote Allow YouTube URLs.
	 * @param string $layout       slider|grid|list|shorts.
	 * @return string
	 */
	public static function layout_cards( array $g, array $items, $allow_remote, $layout ) {
		// The Shorts wall's cards are narrower (Card size large: about 320 px); facade() widens it for the portrait cut.
		$sizes = 'shorts' === $layout ? '(max-width: 600px) 45vw, 340px' : '(max-width: 600px) 85vw, 480px';
		$cards = '';
		$lead  = 'grid' === $layout; // The first card of the grid is the large one.

		foreach ( $items as $item ) {
			$title = self::clean_title( $item['title'] );
			$meta  = self::meta( $g, $item );
			$body  = '';
			if ( $g['show_title'] && $title ) {
				$body .= '<h3 class="vsfy-card-title">' . esc_html( $title ) . '</h3>';
			}
			if ( $meta ) {
				$body .= '<p class="vsfy-card-meta">' . esc_html( $meta ) . '</p>';
			}
			// The compact list comes with the description switched on (see Settings::with_layout()), and obeys the switch.
			if ( ! empty( $g['show_desc'] ) && ! empty( $item['desc'] ) ) {
				$body .= '<p class="vsfy-card-desc">' . self::linkify( $item['desc'] ) . '</p>';
			} elseif ( $lead && ! empty( $item['desc'] ) ) {
				// The large first card keeps its picture uncut: the start of the description fills the room beside the
				// two rows of small cards (shown only where the card is large, see frontend.css).
				$body .= '<p class="vsfy-card-desc vsfy-lead-desc">' . self::linkify( $item['desc'] ) . '</p>';
			}
			// Behind the large picture: the same picture, blurred, for the edges when the card is stretched to the
			// height of the two small cards beside it (frontend.css). The picture itself stays uncut.
			$fill = '';
			if ( $lead ) {
				$fill_url = Devenzi_Video_Thumbs::url( $item['id'], 'small', $allow_remote );
				$fill     = $fill_url ? '<span class="vsfy-lead-fill" aria-hidden="true" style="background-image:url(&quot;' . esc_url( $fill_url ) . '&quot;)"></span>' : '';
			}
			$lead = false;
			/**
			 * Filters the text below a card (title, date, description), e.g. to add links of the video.
			 *
			 * @param string $body   Markup, without the wrapper.
			 * @param array  $g      Gallery.
			 * @param array  $item   Video.
			 * @param string $layout Layout.
			 */
			$body = (string) apply_filters( 'devenzi_video_card_body', $body, $g, $item, $layout );

			$extra = '';
			if ( 'slider' === $layout ) {
				$extra = ' role="group" aria-roledescription="' . esc_attr__( 'slide', 'screenroom' ) . '"';
			} elseif ( 'list' === $layout ) {
				$extra = ' data-published="' . esc_attr( (string) (int) $item['published'] ) . '"';
			}
			/**
			 * Extra markup at the end of a card, after its text. With the titles on the pictures this is the place
			 * below the picture.
			 *
			 * @param string $extra  Markup.
			 * @param array  $g      Gallery.
			 * @param array  $item   Video.
			 * @param string $layout Layout.
			 */
			$end    = (string) apply_filters( 'devenzi_video_card_end', '', $g, $item, $layout );
			$cards .= sprintf(
				'<div class="vsfy-card" data-vsfy-card%1$s><div class="vsfy-media" data-vsfy-player data-video="%2$s" data-title="%3$s"%6$s>%4$s</div>%5$s%7$s</div>',
				$extra,
				esc_attr( $item['id'] ),
				esc_attr( $title ),
				$fill . self::facade( $g, $item, $sizes, $allow_remote ),
				$body ? '<div class="vsfy-card-body">' . $body . '</div>' : '',
				self::start_attr( $item ),
				$end
			);
		}

		$cards    .= self::ghost_cards( $g, count( $items ) + 1 );
		$subscribe = self::subscribe( $g );

		// Grid, Shorts and list carry the button at the top right, where it is seen: below a long gallery nobody
		// would find it.
		if ( 'grid' === $layout || 'shorts' === $layout ) {
			return ( $subscribe ? '<div class="vsfy-head">' . $subscribe . '</div>' : '' ) . '<div class="vsfy-' . $layout . '">' . $cards . '</div>';
		}
		if ( 'list' === $layout ) {
			// Sorting only makes sense when every video has a date.
			$dated = count( $items ) > 2 && ! in_array( 0, array_map( 'intval', wp_list_pluck( $items, 'published' ) ), true );
			$sort  = $dated ? sprintf(
				'<div class="vsfy-sort" role="group" aria-label="%1$s"><button type="button" data-vsfy-sort="new" aria-pressed="true">%2$s</button><button type="button" data-vsfy-sort="old" aria-pressed="false">%3$s</button></div>',
				esc_attr__( 'Order', 'screenroom' ),
				esc_html__( 'Newest first', 'screenroom' ),
				esc_html__( 'Oldest first', 'screenroom' )
			) : '';
			$head = $sort . $subscribe;
			return ( '' !== $head ? '<div class="vsfy-head">' . $head . '</div>' : '' ) . '<div class="vsfy-rows">' . $cards . '</div>';
		}

		$controls = sprintf(
			'<div class="vsfy-controls"><div class="vsfy-nav"><button type="button" class="vsfy-arrow vsfy-arrow--prev" data-vsfy-prev aria-label="%1$s"><svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M15 10H5M9 6l-4 4 4 4"/></svg></button><div class="vsfy-dots" data-vsfy-dots aria-hidden="true"></div><button type="button" class="vsfy-arrow vsfy-arrow--next" data-vsfy-next aria-label="%2$s"><svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M5 10h10M11 6l4 4-4 4"/></svg></button><button type="button" class="vsfy-arrow vsfy-autoplay" data-vsfy-autoplay aria-pressed="false" aria-label="%4$s" data-label-play="%5$s" data-label-pause="%4$s" hidden><svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><path d="M7.5 5v10M12.5 5v10"/></svg></button></div>%3$s</div>',
			esc_attr__( 'Previous videos', 'screenroom' ),
			esc_attr__( 'Next videos', 'screenroom' ),
			$subscribe,
			esc_attr__( 'Pause the slideshow', 'screenroom' ),
			esc_attr__( 'Play the slideshow', 'screenroom' )
		);

		return sprintf(
			'<div class="vsfy-track" data-vsfy-track tabindex="0" role="region" aria-label="%1$s">%2$s</div>%3$s',
			esc_attr__( 'Videos', 'screenroom' ),
			$cards,
			$controls
		);
	}

	/**
	 * Player layouts: playlist and single video.
	 *
	 * @param array $g            Gallery.
	 * @param array $items        Videos.
	 * @param bool  $allow_remote Allow YouTube URLs.
	 * @param bool  $with_list    Show the playlist.
	 * @return string
	 */
	public static function layout_player( array $g, array $items, $allow_remote, $with_list ) {
		$first  = $items[0];
		$title0 = self::clean_title( $first['title'] );
		$meta0  = self::meta( $g, $first );
		$glow   = Devenzi_Video_Thumbs::url( $first['id'], 'small', $allow_remote );

		$main  = '<div class="vsfy-main"><div class="vsfy-stage">';
		$main .= $glow ? '<div class="vsfy-ambient" data-vsfy-ambient aria-hidden="true"><img src="' . esc_url( $glow ) . '" alt="" loading="lazy" decoding="async"></div>' : '';
		$main .= sprintf(
			'<div class="vsfy-media" data-vsfy-player data-video="%1$s" data-title="%2$s"%4$s>%3$s</div></div>',
			esc_attr( $first['id'] ),
			esc_attr( $title0 ),
			self::facade( $g, $first, '(max-width: 900px) 100vw, 860px', $allow_remote ),
			self::start_attr( $first )
		);

		$main .= '<div class="vsfy-caption"><div class="vsfy-caption-text">';
		if ( $g['show_title'] ) {
			$main .= '<h3 class="vsfy-title" data-vsfy-title' . ( $title0 ? '' : ' hidden' ) . '>' . esc_html( $title0 ) . '</h3>';
		}
		$main .= sprintf(
			'<p class="vsfy-meta"><span data-vsfy-date>%1$s</span><a data-vsfy-link href="%2$s" target="_blank" rel="noopener">%3$s&nbsp;&#8599;</a></p>',
			esc_html( $meta0 ),
			esc_url( 'https://www.youtube.com/watch?v=' . $first['id'] ),
			esc_html__( 'Watch on YouTube', 'screenroom' )
		);
		if ( ! empty( $g['show_desc'] ) ) {
			$desc0 = isset( $first['desc'] ) ? (string) $first['desc'] : '';
			$main .= sprintf(
				'<div class="vsfy-desc" data-vsfy-desc%1$s><p>%2$s</p><button type="button" class="vsfy-desc-more" aria-expanded="false" data-label-less="%4$s">%3$s</button></div>',
				'' === $desc0 ? ' hidden' : '',
				self::linkify( $desc0 ),
				esc_html__( 'More', 'screenroom' ),
				esc_attr__( 'Less', 'screenroom' )
			);
		}
		/**
		 * Extra markup at the end of the text below the player. The front end fires 'vsfy:show' with the video ID
		 * when another video is picked, so extensions can keep it in step.
		 *
		 * @param string $extra Markup.
		 * @param array  $g     Gallery.
		 * @param array  $first The video shown first.
		 */
		$main .= (string) apply_filters( 'devenzi_video_caption_end', '', $g, $first );
		$theater = $with_list && 'grid' !== $g['list'] ? sprintf(
			'<button type="button" class="vsfy-theater" data-vsfy-theater aria-pressed="%2$s" aria-label="%1$s" title="%1$s"><svg viewBox="0 0 20 20" aria-hidden="true" focusable="false"><rect x="2.5" y="5" width="15" height="10" rx="1.6"/><path d="M6 8.5 4.8 10 6 11.5M14 8.5l1.2 1.5-1.2 1.5"/></svg></button>',
			esc_attr__( 'Theater mode', 'screenroom' ),
			'below' === $g['list'] ? 'true' : 'false'
		) : '';
		$main   .= '</div>' . $theater . self::subscribe( $g ) . '</div></div>';

		if ( ! $with_list ) {
			return $main;
		}

		$list = '';
		foreach ( $items as $i => $item ) {
			$t     = self::clean_title( $item['title'] );
			$m     = self::meta( $g, $item );
			$list .= sprintf(
				'<li><button type="button" class="vsfy-item%1$s" data-vsfy-item data-video="%2$s" data-title="%3$s" data-date="%4$s"%10$s%5$s><span class="vsfy-item-thumb">%6$s%7$s</span><span class="vsfy-item-text"><span class="vsfy-item-title">%8$s</span>%9$s<span class="vsfy-eq" aria-hidden="true"><i></i><i></i><i></i></span></span></button>%11$s</li>',
				0 === $i ? ' is-active' : '',
				esc_attr( $item['id'] ),
				esc_attr( $t ),
				esc_attr( $m ),
				0 === $i ? ' aria-current="true"' : '',
				self::image( $item['id'], 'grid' === $g['list'] ? '(max-width: 600px) 50vw, 340px' : '160px', $allow_remote ),
				self::badges( $g, $item ),
				/* translators: %d: position of the video in the list. */
				esc_html( $t ? $t : sprintf( __( 'Video %d', 'screenroom' ), $i + 1 ) ),
				$m ? '<span class="vsfy-item-date">' . esc_html( $m ) . '</span>' : '',
				( ! empty( $g['show_desc'] ) && ! empty( $item['desc'] ) ? ' data-desc="' . esc_attr( $item['desc'] ) . '"' : '' ) . self::start_attr( $item ),
				/**
				 * Extra markup after an entry of the list beside the player (outside its button), e.g. a link.
				 *
				 * @param string $extra Markup.
				 * @param array  $g     Gallery.
				 * @param array  $item  Video.
				 */
				(string) apply_filters( 'devenzi_video_list_item_end', '', $g, $item )
			);
		}
		for ( $i = 0; $i < self::$ghosts; $i++ ) {
			$list .= sprintf(
				'<li class="vsfy-ghost-row" aria-hidden="true"><span class="vsfy-item vsfy-ghost"><span class="vsfy-item-thumb"></span><span class="vsfy-item-text"><span class="vsfy-item-title">%s</span><span class="vsfy-ghost-line is-short"></span></span></span></li>',
				/* translators: %d: position of the video in the list. */
				esc_html( sprintf( __( 'Video %d', 'screenroom' ), count( $items ) + 1 + $i ) )
			);
		}

		return sprintf(
			'<div class="vsfy-layout">%1$s<div class="vsfy-aside"><ol class="vsfy-list" aria-label="%2$s">%3$s</ol></div></div>',
			$main,
			esc_attr__( 'More videos', 'screenroom' ),
			$list
		);
	}
}
