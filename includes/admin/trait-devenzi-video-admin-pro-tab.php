<?php
/**
 * Admin: the Pro upgrade tab and Pro teasers in the free version.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the Pro upgrade tab and Pro teasers in the free version.
 */
trait Devenzi_Video_Admin_Pro_Tab {

	/**
	 * Returns the shop URL.
	 *
	 * @return string
	 */
	public static function pro_url() {
		return (string) apply_filters( 'devenzi_video_pro_url', self::PRO_URL );
	}

	/**
	 * Returns the Pro trial checkout URL; empty once the trial was used, which hides trial links.
	 *
	 * @return string
	 */
	public static function trial_url() {
		return (string) apply_filters( 'devenzi_video_trial_url', self::TRIAL_URL );
	}

	/**
	 * Pro features as key => [ icon, title, benefit, location in the UI ].
	 *
	 * @return array
	 */
	public static function pro_features() {
		return array(
			'custom'    => array( 'plgrid', __( 'Own layout', 'screenroom' ), __( 'Place videos, search, buttons and text freely – and use one layout in several galleries.', 'screenroom' ), __( '“Layouts” tab', 'screenroom' ) ),
			'coverflow' => array( 'coverflow', __( 'Coverflow', 'screenroom' ), __( 'A 3D carousel that puts the current video center stage.', 'screenroom' ), __( 'Gallery → Layout', 'screenroom' ) ),
			'styles'    => array( 'palette', __( 'Style worlds', 'screenroom' ), __( 'Neon, Frosted, Editorial, Retro TV, Film reel and Polaroid: a complete look with one click.', 'screenroom' ), __( 'Design → Quick start', 'screenroom' ) ),
			'aura'      => array( 'sun', __( 'Aura and room light', 'screenroom' ), __( 'Each video glows in its own colors or in yours when visitors point at it – or the room around the gallery lights up.', 'screenroom' ), __( 'Design → On hover', 'screenroom' ) ),
			'pages'     => array( 'doc', __( 'Video pages', 'screenroom' ), __( 'Every video gets a page of its own that Google can find – made automatically.', 'screenroom' ), __( 'Pro → Video pages', 'screenroom' ) ),
			'moments'   => array( 'clock', __( 'Moments', 'screenroom' ), __( 'At the right second, a note, a button, a coupon or your newsletter form appears below the video.', 'screenroom' ), __( 'Gallery → Extras', 'screenroom' ) ),
			'tabs'      => array( 'tabs', __( 'Galleries as tabs', 'screenroom' ), __( 'Several galleries on one page, sorted by topic.', 'screenroom' ), __( 'Gallery → Source “Tabs”', 'screenroom' ) ),
			'multi'     => array( 'layers', __( 'Several channels in one gallery', 'screenroom' ), __( 'Mixed by date – ideal for teams and networks.', 'screenroom' ), __( 'Gallery → Source “Several channels”', 'screenroom' ) ),
			'smart'     => array( 'bolt', __( 'Smart gallery', 'screenroom' ), __( 'Fills itself from your videos by rules – e.g. the newest of all channels, or everything about a topic.', 'screenroom' ), __( 'Gallery → Source “Smart gallery”', 'screenroom' ) ),
			'api'       => array( 'server', __( 'Up to 200 videos', 'screenroom' ), __( 'Older videos too, with length and views – via your free YouTube key.', 'screenroom' ), __( 'Further down on this page', 'screenroom' ) ),
			'pip'       => array( 'pip', __( 'Mini player', 'screenroom' ), __( 'The video keeps playing in a corner while visitors scroll.', 'screenroom' ), __( 'Gallery → Playback', 'screenroom' ) ),
			'cta'       => array( 'cursor', __( 'Call-to-action button', 'screenroom' ), __( 'Turns viewers into inquiries, e.g. “Book an appointment”.', 'screenroom' ), __( 'Gallery → Extras', 'screenroom' ) ),
			'links'     => array( 'link', __( 'Links below each video', 'screenroom' ), __( 'Links or buttons below each video – to the matching article, product or booking page. Screenroom finds the post that contains a video by itself, or you enter up to three links per video.', 'screenroom' ), __( 'Gallery → Extras', 'screenroom' ) ),
			'seo'       => array( 'search', __( 'Video SEO for Google', 'screenroom' ), __( 'Structured data, so your videos can show up in Google.', 'screenroom' ), __( 'Gallery → Extras', 'screenroom' ) ),
			'stats'     => array( 'eye', __( 'Click statistics', 'screenroom' ), __( 'See which videos get played – without cookies.', 'screenroom' ), __( '“Statistics” tab', 'screenroom' ) ),
			'builders'  => array( 'block', __( 'Elementor and Divi', 'screenroom' ), __( 'Drag the gallery in as a widget or module.', 'screenroom' ), __( 'In your page builder', 'screenroom' ) ),
		);
	}

	/**
	 * Where a feature is found: a link when it is a tab of its own, else a hint.
	 *
	 * @param string $key   Feature.
	 * @param string $where Location in the UI.
	 * @return string
	 */
	private static function feature_where( $key, $where ) {
		$tabs = array(
			'custom' => 'layouts',
			'styles' => 'appearance',
			'aura'   => 'appearance',
			'stats'  => 'stats',
		);
		$inner = self::icon( 'arrow' ) . esc_html( $where );
		if ( isset( $tabs[ $key ] ) ) {
			return '<a class="vsfya-feature-where" href="' . esc_url( self::url( $tabs[ $key ] ) ) . '">' . $inner . '</a>';
		}
		return '<small class="vsfya-feature-where">' . $inner . '</small>';
	}

	/**
	 * Renders the Pro feature grid.
	 *
	 * @param bool $active Whether Pro is active; adds where to find each feature.
	 */
	public static function pro_feature_grid( $active ) {
		echo '<div class="vsfya-features">';
		foreach ( self::pro_features() as $key => $f ) {
			printf(
				'<div class="vsfya-feature vsfya-feature--%1$s"><span class="vsfya-feature-ic">%2$s</span><strong>%3$s</strong><p>%4$s</p>%5$s</div>',
				esc_attr( $key ),
				self::icon( $f[0] ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
				esc_html( $f[1] ),
				esc_html( $f[2] ),
				$active ? self::feature_where( $key, $f[3] ) : '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped there.
			);
		}
		echo '</div>';
	}

	/**
	 * Up to eight of the site's own videos for the upgrade page scenes.
	 *
	 * @return array[] [ img, title ]
	 */
	private static function showcase_videos() {
		$out = array();
		foreach ( Devenzi_Video_Settings::galleries() as $g ) {
			$items = Devenzi_Video_Sources::items( $g );
			if ( ! is_array( $items ) ) {
				continue;
			}
			foreach ( $items as $item ) {
				if ( count( $out ) >= 8 ) {
					break 2;
				}
				if ( empty( $item['id'] ) || isset( $out[ $item['id'] ] ) ) {
					continue;
				}
				$img = Devenzi_Video_Thumbs::url( $item['id'], 'small', true );
				if ( $img ) {
					$out[ $item['id'] ] = array(
						'img'   => $img,
						'title' => isset( $item['title'] ) ? (string) $item['title'] : '',
					);
				}
			}
		}
		return array_values( $out );
	}

	/**
	 * Renders a scene tile with a site thumbnail or a colored placeholder.
	 *
	 * @param array  $v     Videos from showcase_videos().
	 * @param int    $i     Index, wraps around.
	 * @param string $extra Extra class.
	 * @param string $badge Plain-text badge.
	 * @param int    $pos   Coverflow position (-3 to 3), or null.
	 */
	private static function the_sc_video( $v, $i, $extra = '', $badge = '', $pos = null ) {
		$img = $v ? $v[ $i % count( $v ) ]['img'] : '';
		echo '<span class="vsfya-sc-v ' . esc_attr( $extra ) . ( $img ? '' : ' vsfya-sc-v--ph' . (int) ( $i % 4 ) ) . '"' . ( null === $pos ? '' : ' data-p="' . (int) $pos . '"' ) . '>';
		if ( $img ) {
			echo '<img src="' . esc_url( $img ) . '" alt="" loading="lazy">';
		}
		if ( '' !== $badge ) {
			echo '<b>' . esc_html( $badge ) . '</b>';
		}
		echo '</span>';
	}

	/**
	 * Returns a showcase video title, or a numbered fallback.
	 *
	 * @param array $v Videos from showcase_videos().
	 * @param int   $i Index, wraps around.
	 * @return string
	 */
	private static function sc_title( $v, $i ) {
		$t = $v ? $v[ $i % count( $v ) ]['title'] : '';
		/* translators: %d: number of the video */
		return '' !== $t ? $t : sprintf( __( 'Video %d', 'screenroom' ), $i + 1 );
	}

	/**
	 * Renders the animated Pro feature showcase. Scenes are static mock-ups, not Pro code (WordPress.org guideline 5).
	 */
	private static function pro_showcase() {
		$features = self::pro_features();
		$v        = self::showcase_videos();
		$first    = key( $features );
		?>
		<div class="vsfya-showcase" data-vsfy-showcase>
			<div class="vsfya-sc-list" role="tablist" aria-orientation="vertical" aria-label="<?php esc_attr_e( 'Pro features', 'screenroom' ); ?>">
				<?php foreach ( $features as $key => $f ) : ?>
					<button type="button" class="vsfya-sc-tab" role="tab" id="vsfy-sc-tab-<?php echo esc_attr( $key ); ?>" aria-controls="vsfy-sc-<?php echo esc_attr( $key ); ?>" aria-selected="<?php echo $key === $first ? 'true' : 'false'; ?>" tabindex="<?php echo $key === $first ? '0' : '-1'; ?>">
						<span class="vsfya-sc-tab-ic"><?php self::the_icon( $f[0] ); ?></span>
						<span><?php echo esc_html( $f[1] ); ?></span>
					</button>
				<?php endforeach; ?>
			</div>
			<div class="vsfya-sc-stage">
				<button type="button" class="vsfya-sc-pause" data-vsfy-sc-pause aria-pressed="false" title="<?php esc_attr_e( 'Pause the animations', 'screenroom' ); ?>">
					<?php self::the_icon( 'pause' ); ?><?php self::the_icon( 'play' ); ?>
					<span class="screen-reader-text"><?php esc_html_e( 'Pause the animations', 'screenroom' ); ?></span>
				</button>
				<?php foreach ( $features as $key => $f ) : ?>
					<div class="vsfya-sc-panel" role="tabpanel" id="vsfy-sc-<?php echo esc_attr( $key ); ?>" aria-labelledby="vsfy-sc-tab-<?php echo esc_attr( $key ); ?>" data-vsfy-sc="<?php echo esc_attr( $key ); ?>"<?php echo $key === $first ? '' : ' hidden'; ?>>
						<div class="vsfya-sc-scene vsfya-sc-scene--<?php echo esc_attr( $key ); ?>" aria-hidden="true">
							<?php self::showcase_scene( $key, $v ); ?>
						</div>
						<div class="vsfya-sc-caption">
							<h3><?php echo esc_html( $f[1] ); ?></h3>
							<p><?php echo esc_html( $f[2] ); ?></p>
							<span class="vsfya-sc-where"><?php self::the_icon( 'arrow' ); ?><?php echo esc_html( $f[3] ); ?></span>
							<?php if ( self::trial_url() ) : ?>
								<a class="vsfya-sc-try" href="<?php echo esc_url( self::trial_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Try it on your site for free', 'screenroom' ); ?><?php self::the_icon( 'arrow' ); ?></a>
							<?php endif; ?>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Renders the decorative scene of one feature.
	 *
	 * @param string $key Feature key.
	 * @param array  $v   Videos from showcase_videos().
	 */
	private static function showcase_scene( $key, $v ) {
		switch ( $key ) {
			case 'custom':
				// A free layout: a large video, a search, two smaller ones and a button – one field is being moved.
				echo '<div class="vsfya-sc-own">';
				self::the_sc_video( $v, 0, 'vsfya-sc-own-big' );
				echo '<span class="vsfya-sc-own-search">' . self::icon( 'search' ) . esc_html__( 'Search', 'screenroom' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
				self::the_sc_video( $v, 1, 'vsfya-sc-own-a' );
				self::the_sc_video( $v, 2, 'vsfya-sc-own-b' );
				echo '<span class="vsfya-sc-own-btn">' . esc_html__( 'Book now', 'screenroom' ) . '</span>' . self::icon( 'cursor' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
				break;

			case 'coverflow':
				echo '<div class="vsfya-sc-cf" data-vsfy-sc-cf>';
				for ( $i = 0; $i < 7; $i++ ) {
					self::the_sc_video( $v, $i, 'vsfya-sc-cf-i', '', ( ( $i + 3 ) % 7 ) - 3 );
				}
				echo '</div>';
				break;

			case 'styles':
				// Three cards, each in a style world of its own.
				$looks = array(
					'neon'     => __( 'Neon', 'screenroom' ),
					'polaroid' => __( 'Polaroid', 'screenroom' ),
					'film'     => __( 'Film reel', 'screenroom' ),
				);
				echo '<div class="vsfya-sc-styles">';
				$i = 0;
				foreach ( $looks as $look => $name ) {
					echo '<div class="vsfya-sc-style is-' . esc_attr( $look ) . '" style="--n:' . (int) $i . '">';
					self::the_sc_video( $v, $i + 1 );
					echo '<strong>' . esc_html( self::sc_title( $v, $i + 1 ) ) . '</strong><span class="vsfya-sc-style-name">' . esc_html( $name ) . '</span></div>';
					++$i;
				}
				echo '</div>';
				break;

			case 'aura':
				echo '<div class="vsfya-sc-aura"><span class="vsfya-sc-aura-glow"></span>';
				self::the_sc_video( $v, 0, 'vsfya-sc-aura-video' );
				echo self::icon( 'cursor' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
				break;

			case 'pages':
				$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
				$slug = sanitize_title( self::sc_title( $v, 0 ) );
				echo '<div class="vsfya-sc-browser vsfya-sc-pages"><div class="vsfya-sc-browser-bar"><i></i><i></i><i></i><span class="vsfya-sc-pages-url">' . esc_html( $host . '/videos/' . mb_substr( $slug, 0, 40 ) ) . '</span></div><div class="vsfya-sc-pages-body">';
				self::the_sc_video( $v, 0, 'vsfya-sc-pages-video' );
				echo '<div class="vsfya-sc-pages-text"><strong>' . esc_html( self::sc_title( $v, 0 ) ) . '</strong><small>' . esc_html( date_i18n( get_option( 'date_format' ), time() - 3 * DAY_IN_SECONDS ) ) . '</small><p></p><p></p><p></p><p></p></div></div></div>';
				break;

			case 'moments':
				echo '<div class="vsfya-sc-moments">';
				self::the_sc_video( $v, 3, 'vsfya-sc-moments-video' );
				echo '<div class="vsfya-sc-moments-bar"><i></i><b></b><span>0:42</span></div>';
				echo '<div class="vsfya-sc-moments-note">' . self::icon( 'sparkle' ) . '<span>' . esc_html__( 'Our tip: 10 % off this week', 'screenroom' ) . '</span><em>' . esc_html__( 'Get the code', 'screenroom' ) . '</em></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG, escaped text.
				break;

			case 'links':
				echo '<div class="vsfya-sc-links">';
				for ( $i = 0; $i < 2; $i++ ) {
					echo '<div class="vsfya-sc-links-card" style="--n:' . (int) $i . '">';
					self::the_sc_video( $v, $i + 4 );
					echo '<strong>' . esc_html( self::sc_title( $v, $i + 4 ) ) . '</strong><span class="vsfya-sc-links-btn">' . esc_html__( 'Read the review', 'screenroom' ) . self::icon( 'arrow' ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG, escaped text.
				}
				echo self::icon( 'cursor' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
				break;

			case 'tabs':
				$names = array( __( 'Tutorials', 'screenroom' ), __( 'Reviews', 'screenroom' ), __( 'Behind the scenes', 'screenroom' ) );
				echo '<div class="vsfya-sc-tabs" data-vsfy-sc-tabs><div class="vsfya-sc-tabs-bar">';
				foreach ( $names as $t => $name ) {
					echo '<span class="' . ( 0 === $t ? 'is-on' : '' ) . '">' . esc_html( $name ) . '</span>';
				}
				echo '</div>';
				foreach ( $names as $t => $name ) {
					echo '<div class="vsfya-sc-tabs-grid' . ( 0 === $t ? ' is-on' : '' ) . '">';
					for ( $i = 0; $i < 3; $i++ ) {
						self::the_sc_video( $v, $t * 3 + $i );
					}
					echo '</div>';
				}
				echo '</div>';
				break;

			case 'multi':
				echo '<div class="vsfya-sc-multi"><div class="vsfya-sc-multi-src"><span class="is-a"><i></i>' . esc_html__( 'Main channel', 'screenroom' ) . '</span><span class="is-b"><i></i>' . esc_html__( 'Team channel', 'screenroom' ) . '</span></div><div class="vsfya-sc-multi-list">';
				for ( $i = 0; $i < 4; $i++ ) {
					echo '<div class="vsfya-sc-multi-row ' . ( $i % 2 ? 'is-b' : 'is-a' ) . '" style="--n:' . (int) $i . '">';
					self::the_sc_video( $v, $i );
					echo '<span><strong>' . esc_html( self::sc_title( $v, $i ) ) . '</strong><small><i></i>' . esc_html( date_i18n( get_option( 'date_format' ), time() - ( 1 + $i * 3 ) * DAY_IN_SECONDS ) ) . '</small></span></div>';
				}
				echo '</div></div>';
				break;

			case 'smart':
				echo '<div class="vsfya-sc-multi vsfya-sc-smart"><div class="vsfya-sc-multi-src"><span>' . self::icon( 'sparkle' ) . esc_html__( 'Newest first', 'screenroom' ) . '</span><span>' . esc_html__( 'All your channels', 'screenroom' ) . '</span><span>' . esc_html__( 'Title with “Tutorial”', 'screenroom' ) . '</span></div><div class="vsfya-sc-multi-list">'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG, escaped text.
				for ( $i = 0; $i < 4; $i++ ) {
					echo '<div class="vsfya-sc-multi-row ' . ( 1 === $i % 3 ? 'is-b' : 'is-a' ) . '" style="--n:' . (int) $i . '">';
					self::the_sc_video( $v, $i + 2 );
					/* translators: %d: number of the tutorial. */
					echo '<span><strong>' . esc_html( sprintf( __( 'Tutorial %d', 'screenroom' ), 4 - $i ) ) . '</strong><small><i></i>' . esc_html( date_i18n( get_option( 'date_format' ), time() - ( 2 + $i * 5 ) * DAY_IN_SECONDS ) ) . '</small></span></div>';
				}
				echo '</div></div>';
				break;

			case 'api':
				echo '<div class="vsfya-sc-api"><div class="vsfya-sc-api-count"><strong data-vsfy-sc-count>200</strong><span>' . esc_html__( 'videos', 'screenroom' ) . '</span>';
				echo '<div class="vsfya-sc-api-bar"><span>' . esc_html__( 'Free', 'screenroom' ) . '</span><i style="--w:7.5%"></i><b>15</b></div>';
				echo '<div class="vsfya-sc-api-bar is-pro"><span>Pro</span><i style="--w:100%"></i><b>200</b></div></div>';
				echo '<div class="vsfya-sc-api-col"><div class="vsfya-sc-api-roll">';
				$lengths = array( '12:04', '3:41', '25:10', '8:57', '1:02:13', '6:30' );
				for ( $r = 0; $r < 2; $r++ ) { // Duplicated for a seamless loop.
					for ( $i = 0; $i < 6; $i++ ) {
						echo '<div class="vsfya-sc-api-row">';
						self::the_sc_video( $v, $i, '', $lengths[ $i ] );
						echo '<span><strong>' . esc_html( self::sc_title( $v, $i ) ) . '</strong><small>' . self::icon( 'eye' ) . esc_html( number_format_i18n( 1200 + $i * 3170 ) ) . '</small></span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG, escaped text.
					}
				}
				echo '</div></div></div>';
				break;

			case 'pip':
				echo '<div class="vsfya-sc-browser"><div class="vsfya-sc-browser-bar"><i></i><i></i><i></i></div><div class="vsfya-sc-pip-page"><div class="vsfya-sc-pip-roll">';
				self::the_sc_video( $v, 0, 'vsfya-sc-pip-main' );
				echo str_repeat( '<p></p>', 9 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup.
				echo '</div>';
				self::the_sc_video( $v, 0, 'vsfya-sc-pip-mini' );
				echo '</div></div>';
				break;

			case 'cta':
				echo '<div class="vsfya-sc-cta">';
				self::the_sc_video( $v, 1, 'vsfya-sc-cta-video' );
				echo '<span class="vsfya-sc-playbtn"></span><span class="vsfya-sc-cta-btn">' . self::icon( 'date' ) . esc_html__( 'Book an appointment', 'screenroom' ) . '</span>' . self::icon( 'cursor' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG, escaped text.
				break;

			case 'seo':
				$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
				echo '<div class="vsfya-sc-serp"><div class="vsfya-sc-serp-q">' . self::icon( 'search' ) . '<span>' . esc_html( self::sc_title( $v, 2 ) ) . '</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG, escaped text.
				echo '<div class="vsfya-sc-serp-hit"><small>' . esc_html( $host ) . ' › ' . esc_html__( 'videos', 'screenroom' ) . '</small><strong>' . esc_html( self::sc_title( $v, 2 ) ) . '</strong><div class="vsfya-sc-serp-row">';
				self::the_sc_video( $v, 2, '', '4:12' );
				echo '<span><em>' . esc_html( date_i18n( get_option( 'date_format' ), time() - 5 * DAY_IN_SECONDS ) ) . '</em><i></i><i></i><i></i></span></div></div></div>';
				break;

			case 'stats':
				echo '<div class="vsfya-sc-stats"><div class="vsfya-sc-stats-h"><strong>' . esc_html__( 'Plays in the last 30 days', 'screenroom' ) . '</strong><span>' . esc_html__( 'No cookies', 'screenroom' ) . '</span></div>';
				foreach ( array( 100, 72, 55, 31, 18 ) as $i => $w ) {
					echo '<div class="vsfya-sc-stats-row" style="--w:' . (int) $w . '%;--n:' . (int) $i . '">';
					self::the_sc_video( $v, $i );
					echo '<span><strong>' . esc_html( self::sc_title( $v, $i ) ) . '</strong><i></i></span><b>' . esc_html( number_format_i18n( (int) round( 412 * $w / 100 ) ) ) . '</b></div>';
				}
				echo '</div>';
				break;

			case 'builders':
				echo '<div class="vsfya-sc-builder"><div class="vsfya-sc-builder-side"><span class="vsfya-sc-builder-chips"><b>Elementor</b><b>Divi</b></span><i></i><i></i><span class="vsfya-sc-builder-w">' . self::icon( 'slides' ) . 'Screenroom</span><i></i></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
				echo '<div class="vsfya-sc-builder-page"><p></p><p></p><div class="vsfya-sc-builder-drop">';
				for ( $i = 0; $i < 3; $i++ ) {
					self::the_sc_video( $v, $i );
				}
				echo '</div><p></p></div><span class="vsfya-sc-builder-ghost">' . self::icon( 'slides' ) . 'Screenroom</span></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
				break;
		}
	}

	/**
	 * Renders the upgrade tab of the free version.
	 */
	private static function tab_upgrade() {
		$url     = self::pro_url();
		$pro     = self::pro_features();
		$compare = array(
			array(
				'layers',
				__( 'Layouts', 'screenroom' ),
				array(
					array( 'slides', __( 'Slider, grid, player, Shorts wall, list and single video', 'screenroom' ), __( 'Six layouts that fit every page.', 'screenroom' ), true, true ),
					array( 'layers', __( 'Spotlight, Bento, Stories and Testimonial wall', 'screenroom' ), __( 'Four more layouts for start pages, Shorts and reviews.', 'screenroom' ), false, true ),
					array( 'layers', $pro['coverflow'][1], $pro['coverflow'][2], false, true ),
					array( 'plgrid', $pro['custom'][1], $pro['custom'][2], false, true ),
					array( 'tabs', $pro['tabs'][1], $pro['tabs'][2], false, true ),
				),
			),
			array(
				'palette',
				__( 'Look', 'screenroom' ),
				array(
					array( 'palette', $pro['styles'][1], $pro['styles'][2], false, true ),
					array( 'sparkle', $pro['aura'][1], $pro['aura'][2], false, true ),
				),
			),
			array(
				'server',
				__( 'Videos and sources', 'screenroom' ),
				array(
					array( 'list', __( 'Unlimited galleries', 'screenroom' ), __( 'As many as you like, each with its own look.', 'screenroom' ), true, true ),
					array( 'server', __( 'Videos per channel or playlist', 'screenroom' ), $pro['api'][2], '15', '200' ),
					array( 'grid', $pro['multi'][1], $pro['multi'][2], false, true ),
					array( 'sparkle', $pro['smart'][1], $pro['smart'][2], false, true ),
				),
			),
			array(
				'link',
				__( 'More inquiries', 'screenroom' ),
				array(
					array( 'pip', $pro['pip'][1], $pro['pip'][2], false, true ),
					array( 'link', $pro['cta'][1], $pro['cta'][2], false, true ),
					array( 'link', $pro['links'][1], $pro['links'][2], false, true ),
					array( 'clock', $pro['moments'][1], $pro['moments'][2], false, true ),
				),
			),
			array(
				'search',
				__( 'Found and measured', 'screenroom' ),
				array(
					array( 'search', $pro['seo'][1], $pro['seo'][2], false, true ),
					array( 'doc', $pro['pages'][1], $pro['pages'][2], false, true ),
					array( 'eye', $pro['stats'][1], $pro['stats'][2], false, true ),
				),
			),
			array(
				'shield',
				__( 'Privacy and editing', 'screenroom' ),
				array(
					array( 'shield', __( 'Privacy mode and thumbnails from your server', 'screenroom' ), __( 'No connection to Google before the click.', 'screenroom' ), true, true ),
					array( 'palette', __( 'Design options with live preview', 'screenroom' ), __( 'Colors, corners, play button and effects – every change shows at once.', 'screenroom' ), true, true ),
					array( 'block', __( 'Block and shortcode', 'screenroom' ), __( 'In the block editor, the classic editor and widgets.', 'screenroom' ), true, true ),
					array( 'block', $pro['builders'][1], $pro['builders'][2], false, true ),
				),
			),
		);
		$columns = array(
			3 => 'vsfya-cmp-free',
			4 => 'vsfya-cmp-pro',
		);
		$faq     = array(
			array( __( 'Do I have to set everything up again?', 'screenroom' ), __( 'No. Your galleries, design and privacy settings stay exactly as they are – Pro simply adds more options.', 'screenroom' ) ),
			array( __( 'What happens after one year?', 'screenroom' ), __( 'Your galleries keep working. Without renewing you just get no more updates and support.', 'screenroom' ) ),
			array( __( 'Is Pro privacy-friendly too?', 'screenroom' ), __( 'Yes. All Pro features follow your privacy settings, and the statistics work without cookies or personal data.', 'screenroom' ) ),
		);
		?>
		<section class="vsfya-hero-pro">
			<div class="vsfya-hero-pro-text">
				<span class="vsfya-eyebrow"><?php self::the_icon( 'star' ); ?><?php esc_html_e( 'Screenroom Pro', 'screenroom' ); ?></span>
				<h2><?php esc_html_e( 'Get more out of your videos', 'screenroom' ); ?></h2>
				<p><?php esc_html_e( 'More layouts, more videos and more inquiries – with the same simple editor you already know.', 'screenroom' ); ?></p>
				<div class="vsfya-hero-pro-cta">
					<a class="vsfya-btn vsfya-btn--lg vsfya-btn--gold" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'screenroom' ); ?><?php self::the_icon( 'arrow' ); ?></a>
					<?php if ( self::trial_url() ) : ?>
						<a class="vsfya-btn vsfya-btn--lg vsfya-btn--glass" href="<?php echo esc_url( self::trial_url() ); ?>" target="_blank" rel="noopener"><?php self::the_icon( 'sparkle' ); ?><?php esc_html_e( 'Try Pro for free', 'screenroom' ); ?></a>
					<?php endif; ?>
					<a class="vsfya-hero-pro-link" href="#vsfy-compare"><?php esc_html_e( 'Compare Free and Pro', 'screenroom' ); ?></a>
				</div>
				<ul class="vsfya-trust">
					<li><?php self::the_icon( 'shield' ); ?><?php esc_html_e( '14-day money-back guarantee', 'screenroom' ); ?></li>
					<li><?php self::the_icon( 'check' ); ?><?php esc_html_e( 'Settings stay as they are', 'screenroom' ); ?></li>
					<li><?php self::the_icon( 'bell' ); ?><?php esc_html_e( 'Updates and support', 'screenroom' ); ?></li>
				</ul>
			</div>
			<div class="vsfya-hero-pro-art" aria-hidden="true">
				<span class="vsfya-hpa-card vsfya-hpa-card--l"><i></i></span>
				<span class="vsfya-hpa-card vsfya-hpa-card--c"><i></i></span>
				<span class="vsfya-hpa-card vsfya-hpa-card--r"><i></i></span>
				<span class="vsfya-hpa-chip vsfya-hpa-chip--a"><?php self::the_icon( 'server' ); ?>200 <?php esc_html_e( 'videos', 'screenroom' ); ?></span>
				<span class="vsfya-hpa-chip vsfya-hpa-chip--b"><?php self::the_icon( 'eye' ); ?><?php esc_html_e( 'Statistics', 'screenroom' ); ?></span>
				<span class="vsfya-hpa-chip vsfya-hpa-chip--c"><?php self::the_icon( 'link' ); ?><?php esc_html_e( 'Book now', 'screenroom' ); ?></span>
			</div>
		</section>

		<div class="vsfya-section-title vsfya-section-title--center">
			<div>
				<h2><?php esc_html_e( 'Everything in Pro', 'screenroom' ); ?></h2>
				<p><?php esc_html_e( 'The extras that make your galleries stand out – pick one to see it.', 'screenroom' ); ?></p>
			</div>
		</div>
		<?php self::pro_showcase(); ?>

		<div class="vsfya-section-title vsfya-section-title--center" id="vsfy-compare">
			<div>
				<h2><?php esc_html_e( 'Free and Pro compared', 'screenroom' ); ?></h2>
				<p><?php esc_html_e( 'Everything in Free stays free. Pro adds the extras.', 'screenroom' ); ?></p>
			</div>
		</div>
		<div class="vsfya-plans">
			<section class="vsfya-cmp">
				<table>
					<caption class="screen-reader-text"><?php esc_html_e( 'Free and Pro compared', 'screenroom' ); ?></caption>
					<thead>
						<tr>
							<td></td>
							<th scope="col" class="vsfya-cmp-free"><strong><?php esc_html_e( 'Free', 'screenroom' ); ?></strong><small><?php esc_html_e( 'Always free', 'screenroom' ); ?></small></th>
							<th scope="col" class="vsfya-cmp-pro"><strong><?php self::the_icon( 'star' ); ?>Pro</strong><small><?php echo esc_html( self::PRO_PRICE ); ?> <?php esc_html_e( 'per year', 'screenroom' ); ?></small></th>
						</tr>
					</thead>
					<?php foreach ( $compare as $group ) : ?>
						<tbody>
							<tr class="vsfya-cmp-group">
								<th scope="colgroup" colspan="2"><?php self::the_icon( $group[0] ); ?><?php echo esc_html( $group[1] ); ?></th>
								<td class="vsfya-cmp-pro"></td>
							</tr>
							<?php foreach ( $group[2] as $row ) : ?>
								<tr>
									<th scope="row">
										<span class="vsfya-cmp-ic"><?php self::the_icon( $row[0] ); ?></span>
										<span><strong><?php echo esc_html( $row[1] ); ?></strong><small><?php echo esc_html( $row[2] ); ?></small></span>
									</th>
									<?php foreach ( $columns as $col => $cls ) : ?>
										<td class="<?php echo esc_attr( $cls ); ?>">
											<?php
											$cell = $row[ $col ];
											if ( true === $cell ) {
												echo '<span class="vsfya-cmp-yes">' . self::icon( 'check' ) . '<span class="screen-reader-text">' . esc_html__( 'Yes', 'screenroom' ) . '</span></span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
											} elseif ( false === $cell ) {
												echo '<span class="vsfya-cmp-no"><span class="screen-reader-text">' . esc_html__( 'No', 'screenroom' ) . '</span></span>';
											} else {
												echo '<span class="vsfya-cmp-val">' . esc_html( $cell ) . '</span>';
											}
											?>
										</td>
									<?php endforeach; ?>
								</tr>
							<?php endforeach; ?>
						</tbody>
					<?php endforeach; ?>
				</table>
			</section>

			<aside class="vsfya-buy">
				<div class="vsfya-buy-art" aria-hidden="true">
					<span class="vsfya-hpa-card vsfya-hpa-card--l"><i></i></span>
					<span class="vsfya-hpa-card vsfya-hpa-card--c"><i></i></span>
					<span class="vsfya-hpa-card vsfya-hpa-card--r"><i></i></span>
				</div>
				<span class="vsfya-buy-seal"><?php self::the_icon( 'shield' ); ?><span><?php esc_html_e( '14-day money-back guarantee', 'screenroom' ); ?></span></span>
				<span class="vsfya-eyebrow"><?php self::the_icon( 'star' ); ?><?php esc_html_e( 'All features', 'screenroom' ); ?></span>
				<h3><?php esc_html_e( 'Pro for one website', 'screenroom' ); ?></h3>
				<p class="vsfya-buy-amount"><strong><?php echo esc_html( self::PRO_PRICE ); ?></strong><span><?php esc_html_e( 'per year', 'screenroom' ); ?></span></p>
				<ul class="vsfya-buy-list">
					<li><?php self::the_icon( 'check' ); ?><?php esc_html_e( 'All Pro features', 'screenroom' ); ?></li>
					<li><?php self::the_icon( 'check' ); ?><?php esc_html_e( 'Updates and support for one year', 'screenroom' ); ?></li>
					<li><?php self::the_icon( 'check' ); ?><?php esc_html_e( 'Settings stay as they are', 'screenroom' ); ?></li>
					<li><?php self::the_icon( 'check' ); ?><?php esc_html_e( 'Also for 5 or 25 websites, yearly or for life', 'screenroom' ); ?></li>
				</ul>
				<a class="vsfya-btn vsfya-btn--lg vsfya-btn--gold" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Get Pro', 'screenroom' ); ?><?php self::the_icon( 'arrow' ); ?></a>
				<?php if ( self::trial_url() ) : ?>
					<a class="vsfya-btn vsfya-btn--lg vsfya-btn--glass" href="<?php echo esc_url( self::trial_url() ); ?>" target="_blank" rel="noopener"><?php self::the_icon( 'sparkle' ); ?><?php esc_html_e( 'Try Pro for free', 'screenroom' ); ?></a>
				<?php endif; ?>
				<p class="vsfya-buy-note"><?php self::the_icon( 'lock' ); ?><?php esc_html_e( 'Secure checkout. Cancel any time.', 'screenroom' ); ?></p>
			</aside>
		</div>

		<section class="vsfya-card vsfya-block vsfya-pro-faq">
			<h3 class="vsfya-block-h"><?php esc_html_e( 'Questions before buying', 'screenroom' ); ?></h3>
			<?php foreach ( $faq as $item ) : ?>
				<details class="vsfya-more">
					<summary><?php echo esc_html( $item[0] ); ?></summary>
					<p><?php echo esc_html( $item[1] ); ?></p>
				</details>
			<?php endforeach; ?>
		</section>
		<?php
	}
}
