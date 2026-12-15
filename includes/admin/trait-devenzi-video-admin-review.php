<?php
/**
 * Admin: review prompt (in the video window at the top of the overview only, never an admin notice: WordPress.org guideline 11) and "Rate" row link.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the review prompt.
 */
trait Devenzi_Video_Admin_Review {
	/**
	 * Returns the stored prompt state; state is '', 'later' or 'done'.
	 *
	 * @return array{first_seen:int,state:string,later_until:int}
	 */
	public static function review_state() {
		$s = get_option( self::REVIEW_KEY, array() );
		$s = is_array( $s ) ? $s : array();
		return array(
			'first_seen'  => isset( $s['first_seen'] ) ? (int) $s['first_seen'] : 0,
			'state'       => isset( $s['state'] ) && in_array( $s['state'], array( 'later', 'done' ), true ) ? $s['state'] : '',
			'later_until' => isset( $s['later_until'] ) ? (int) $s['later_until'] : 0,
		);
	}

	/**
	 * Whether a configured gallery is embedded in a published post.
	 *
	 * @param array $usage Result of usage().
	 * @return bool
	 */
	public static function review_embedded( array $usage ) {
		foreach ( $usage as $slug => $list ) {
			$g = Devenzi_Video_Settings::gallery( (string) $slug );
			if ( ! $g || ! Devenzi_Video_Settings::is_configured( $g ) ) {
				continue;
			}
			foreach ( $list as $p ) {
				if ( 'publish' === get_post_status( $p['id'] ) ) {
					return true;
				}
			}
		}
		return false;
	}

	/**
	 * Pure due check: embedded for at least REVIEW_WAIT, not done, not snoozed.
	 *
	 * @param array $state    review_state().
	 * @param bool  $embedded review_embedded().
	 * @param int   $now      Timestamp.
	 * @return bool
	 */
	public static function review_due( array $state, $embedded, $now ) {
		if ( ! $embedded || 'done' === $state['state'] || $state['first_seen'] <= 0 ) {
			return false;
		}
		if ( $now - $state['first_seen'] < self::REVIEW_WAIT ) {
			return false;
		}
		return ! ( 'later' === $state['state'] && $now < $state['later_until'] );
	}

	/**
	 * Whether to show the card now; records when an embedded gallery is first seen.
	 *
	 * @param array|null $usage Result of usage(), if already available.
	 * @return bool
	 */
	public static function review_show( $usage = null ) {
		$state    = self::review_state();
		$embedded = self::review_embedded( is_array( $usage ) ? $usage : self::usage() );
		if ( $embedded && ! $state['first_seen'] && 'done' !== $state['state'] ) {
			$state['first_seen'] = time();
			update_option( self::REVIEW_KEY, $state, false );
		}
		return self::review_due( $state, $embedded, time() );
	}

	/**
	 * Starts the clock when a gallery goes onto a published page, whether or not anyone opens the overview then.
	 *
	 * @param string[] $slugs Galleries in the post.
	 */
	public static function review_start( array $slugs ) {
		$state = self::review_state();
		if ( $state['first_seen'] || 'done' === $state['state'] ) {
			return;
		}
		foreach ( $slugs as $slug ) {
			$g = Devenzi_Video_Settings::gallery( Devenzi_Video_Settings::resolve( (string) $slug ) );
			if ( $g && Devenzi_Video_Settings::is_configured( $g ) ) {
				$state['first_seen'] = time();
				update_option( self::REVIEW_KEY, $state, false );
				return;
			}
		}
	}

	/**
	 * Stores the choice; "later" snoozes for REVIEW_LATER, anything else is final.
	 *
	 * @param string $choice rate|done|later.
	 * @return bool False for an unknown choice.
	 */
	public static function review_choose( $choice ) {
		if ( ! in_array( $choice, array( 'rate', 'done', 'later' ), true ) ) {
			return false;
		}
		$state = self::review_state();
		if ( 'later' === $choice ) {
			$state['state']       = 'later';
			$state['later_until'] = time() + self::REVIEW_LATER;
		} else {
			$state['state'] = 'done';
		}
		update_option( self::REVIEW_KEY, $state, false );
		return true;
	}

	/**
	 * Registers the REST route used by the card buttons.
	 */
	public static function review_rest() {
		register_rest_route(
			'devenzi-video/v1',
			'/review',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_review' ),
				'permission_callback' => function () {
					return current_user_can( self::cap() );
				},
				'args'                => array(
					'do' => array(
						'type'     => 'string',
						'enum'     => array( 'rate', 'done', 'later' ),
						'required' => true,
					),
				),
			)
		);
	}

	/**
	 * REST: stores the choice.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function rest_review( WP_REST_Request $request ) {
		self::review_choose( (string) $request->get_param( 'do' ) );
		return rest_ensure_response( self::review_state() );
	}

	/**
	 * No-JS fallback: stores the choice, then redirects to WordPress.org or back.
	 */
	public static function review_action() {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'screenroom' ) );
		}
		check_admin_referer( 'devenzi_video_review' );
		$choice = isset( $_GET['do'] ) ? sanitize_key( wp_unslash( $_GET['do'] ) ) : '';
		self::review_choose( $choice );
		if ( 'rate' === $choice ) {
			add_filter(
				'allowed_redirect_hosts',
				static function ( $hosts ) {
					$hosts[] = 'wordpress.org';
					return $hosts;
				}
			);
			wp_safe_redirect( self::REVIEW_URL );
			exit;
		}
		wp_safe_redirect( self::url( 'overview' ) );
		exit;
	}

	/**
	 * Returns the nonce-protected admin-post link for a choice.
	 *
	 * @param string $choice rate|done|later.
	 * @return string
	 */
	private static function review_link( $choice ) {
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'devenzi_video_review',
					'do'     => $choice,
				),
				admin_url( 'admin-post.php' )
			),
			'devenzi_video_review'
		);
	}

	/**
	 * The video window with a face: once a gallery is on a published page it takes the place of the welcome. It looks, blinks
	 * now and then (admin.js) and says one thing at a time, in this order: something that is broken, the review question
	 * when it is due, something that could be better, otherwise what the galleries do. When it speaks about the list
	 * below, "Show me" scrolls there and lights the entry up. Plain face – two short upright strokes close together for eyes, a flat line for a mouth –, never cute.
	 *
	 * @param bool  $review    Whether the review question is due.
	 * @param int   $videos    Videos in all galleries.
	 * @param int   $pages     Pages that show a gallery.
	 * @param array $attention Entries of "Needs attention" as [ kind, text, url, label ].
	 * @param int   $galleries Number of galleries.
	 * @param int   $last      Time of the last update from YouTube, 0 if none yet.
	 */
	private static function buddy( $review, $videos, $pages, $attention = array(), $galleries = 0, $last = 0 ) {
		/* translators: 1: number of videos, 2: number of pages. */
		$calm  = sprintf( _n( 'Your galleries show %1$s videos on %2$s page.', 'Your galleries show %1$s videos on %2$s pages.', $pages, 'screenroom' ), number_format_i18n( $videos ), number_format_i18n( $pages ) ) . ' ' . __( 'New videos come in by themselves.', 'screenroom' );
		$news  = self::buddy_news();
		$count = count( $attention );
		$top   = 0;
		foreach ( $attention as $i => $a ) {
			if ( 'warn' === $a[0] ) {
				$top = $i;
				break;
			}
		}
		if ( $count && 'warn' === $attention[ $top ][0] ) {
			$mode = 'attention';
		} elseif ( $review ) {
			$mode = 'review';
		} elseif ( $count ) {
			$mode = 'attention';
		} else {
			$mode = 'calm';
		}
		?>
		<section class="vsfya-card vsfya-buddy is-<?php echo esc_attr( $mode ); ?>" data-vsfy-buddy<?php echo 'review' === $mode ? ' data-vsfy-review-card' : ''; ?> data-vsfy-buddy-calm="<?php echo esc_attr( $calm ); ?>">
			<?php // The figure itself is a quiet way to rate: on hover it tilts towards you and "Rate Screenroom" shows below it. ?>
			<a class="vsfya-buddy-me" href="<?php echo esc_url( self::REVIEW_URL ); ?>" target="_blank" rel="noopener">
				<?php echo self::buddy_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG markup. ?>
				<span class="vsfya-buddy-rate"><?php self::the_icon( 'star' ); ?><?php esc_html_e( 'Rate Screenroom', 'screenroom' ); ?></span>
			</a>
			<div class="vsfya-buddy-body">
				<div class="vsfya-buddy-say">
					<?php if ( 'review' === $mode ) : ?>
						<p class="vsfya-buddy-eyebrow"><?php esc_html_e( 'A small favor', 'screenroom' ); ?></p>
						<?php /* translators: %s: highlighted end of the sentence, "a small favor?". */ ?>
						<h2 class="vsfya-buddy-h"><?php echo wp_kses( sprintf( __( 'Could you do us %s', 'screenroom' ), '<b>' . esc_html__( 'a small favor?', 'screenroom' ) . '</b>' ), array( 'b' => array() ) ); ?></h2>
						<p class="vsfya-buddy-bubble" aria-live="polite"><?php esc_html_e( 'Screenroom is still new, and on WordPress.org reviews help decide who finds it. Every single one really makes a difference for us. If you like how your galleries turned out, we would be very grateful for a few words – it takes about a minute.', 'screenroom' ); ?></p>
					<?php elseif ( 'attention' === $mode ) : ?>
						<?php /* translators: %d: number of entries under "Needs attention". */ ?>
						<p class="vsfya-buddy-eyebrow"><i class="vsfya-buddy-dot"></i><?php echo esc_html( sprintf( _n( '%d thing needs your attention', '%d things need your attention', $count, 'screenroom' ), $count ) ); ?></p>
						<h2 class="vsfya-buddy-h"><?php echo esc_html( $attention[ $top ][1] ); ?></h2>
						<?php /* translators: %d: number of further entries under "Needs attention". */ ?>
						<p class="vsfya-buddy-bubble" aria-live="polite"><?php echo esc_html( $count > 1 ? sprintf( _n( 'And %d more in the list below.', 'And %d more in the list below.', $count - 1, 'screenroom' ), $count - 1 ) : __( 'Everything else runs as it should.', 'screenroom' ) ); ?></p>
					<?php else : ?>
						<p class="vsfya-buddy-eyebrow"><?php echo esc_html( $news ? __( 'New in this version', 'screenroom' ) : 'Screenroom' ); ?></p>
						<?php /* translators: %s: highlighted end of the sentence, "live and up to date.". */ ?>
						<h2 class="vsfya-buddy-h"><?php echo wp_kses( sprintf( __( 'Your galleries are %s', 'screenroom' ), '<b>' . esc_html__( 'live and up to date.', 'screenroom' ) . '</b>' ), array( 'b' => array() ) ); ?></h2>
						<p class="vsfya-buddy-bubble" aria-live="polite"><?php echo esc_html( $news ? $news : __( 'New videos come in by themselves every hour – there is nothing you need to do.', 'screenroom' ) ); ?></p>
					<?php endif; ?>
					<?php
					// The numbers of the galleries – they replace the tiles that stood below – each a way into its tab.
					$stats = array(
						array( number_format_i18n( $videos ), _n( 'video', 'videos', $videos, 'screenroom' ), self::url( 'videos' ) ),
						array( number_format_i18n( $galleries ), _n( 'gallery', 'galleries', $galleries, 'screenroom' ), self::url( 'galleries' ) ),
						array( number_format_i18n( $pages ), _n( 'page', 'pages', $pages, 'screenroom' ), '' ),
					);
					if ( $last ) {
						$stats[] = array( human_time_diff( $last ), __( 'last update', 'screenroom' ), self::url( 'help' ) );
					}
					?>
					<ul class="vsfya-buddy-stats">
						<?php foreach ( $stats as $st ) : ?>
							<li>
								<?php if ( $st[2] ) : ?>
									<a href="<?php echo esc_url( $st[2] ); ?>"><strong><?php echo esc_html( $st[0] ); ?></strong><span><?php echo esc_html( $st[1] ); ?></span></a>
								<?php else : ?>
									<strong><?php echo esc_html( $st[0] ); ?></strong><span><?php echo esc_html( $st[1] ); ?></span>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
				<div class="vsfya-buddy-actions">
					<?php if ( 'review' === $mode ) : ?>
						<?php // admin.js swaps in the direct WordPress.org URL and stores the choice via REST. ?>
						<a class="vsfya-btn vsfya-btn--primary" href="<?php echo esc_url( self::review_link( 'rate' ) ); ?>" target="_blank" rel="noopener" data-vsfy-review="rate" data-vsfy-review-url="<?php echo esc_url( self::REVIEW_URL ); ?>"><?php self::the_icon( 'star' ); ?><?php esc_html_e( 'Rate on WordPress.org', 'screenroom' ); ?></a>
						<a class="vsfya-btn" href="<?php echo esc_url( self::review_link( 'later' ) ); ?>" data-vsfy-review="later"><?php esc_html_e( 'Maybe later', 'screenroom' ); ?></a>
						<a class="vsfya-buddy-done" href="<?php echo esc_url( self::review_link( 'done' ) ); ?>" data-vsfy-review="done"><?php esc_html_e( 'Already done', 'screenroom' ); ?></a>
						<span class="vsfya-buddy-help"><?php esc_html_e( 'Something not working?', 'screenroom' ); ?> <a href="<?php echo esc_url( self::SUPPORT_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Tell us first in the support forum.', 'screenroom' ); ?> ↗</a></span>
					<?php elseif ( 'attention' === $mode ) : ?>
						<a class="vsfya-btn vsfya-btn--primary" href="<?php echo esc_url( $attention[ $top ][2] ); ?>"><?php echo esc_html( $attention[ $top ][3] ); ?></a>
						<a class="vsfya-btn vsfya-buddy-show" href="#vsfya-attention" data-vsfy-buddy-show="<?php echo esc_attr( (string) $top ); ?>"><?php echo esc_html( $count > 1 ? __( 'Show all', 'screenroom' ) : __( 'Show me', 'screenroom' ) ); ?><?php self::the_icon( 'arrow' ); ?></a>
					<?php else : ?>
						<a class="vsfya-btn vsfya-btn--primary" href="<?php echo esc_url( self::studio_url( '' ) ); ?>"><?php self::the_icon( 'plus' ); ?><?php esc_html_e( 'New gallery', 'screenroom' ); ?></a>
						<a class="vsfya-btn" href="<?php echo esc_url( self::url( 'galleries' ) ); ?>"><?php esc_html_e( 'All galleries', 'screenroom' ); ?></a>
					<?php endif; ?>
				</div>
			</div>
		</section>
		<?php
	}

	/**
	 * What is new in this version, in one sentence, until the next update – '' when there is nothing worth saying.
	 *
	 * @return string
	 */
	private static function buddy_news() {
		$pro  = Devenzi_Video_Feedback::is_pro();
		$news = array(
			'2.10.7' => $pro ? __( 'New in 2.10.7: tab galleries get a search in every tab, arrows for their order and one row to swipe on phones.', 'screenroom' ) : '',
		);
		return isset( $news[ DEVENZI_VIDEO_VERSION ] ) ? $news[ DEVENZI_VIDEO_VERSION ] : '';
	}

	/**
	 * The video window with the old face: a near-black player like a tablet (pause, progress, sound, full screen) and in the screen
	 * a lake landscape in the icon colours – violet sky, clouds, pine trees, a lake – with the face simply in it. Width and height are set
	 * on the SVG itself, so it stays small even when the stylesheet comes late or from an old cache.
	 *
	 * @return string SVG.
	 */
	private static function buddy_svg() {
		return '<svg class="vsfya-buddy-face" viewBox="0 0 72 58" width="104" height="84" focusable="false">'
			. '<defs>'
			. '<linearGradient id="vsfya-bd-fr" x1="0" y1="0" x2="0" y2="1">'
			. '<stop offset="0" stop-color="#2b2d33"/>'
			. '<stop offset="1" stop-color="#101114"/></linearGradient>'
			. '<linearGradient id="vsfya-bd-sk" x1="0" y1="0" x2="0" y2="1">'
			. '<stop offset="0" stop-color="#5b6cff"/>'
			. '<stop offset=".58" stop-color="#c46bd6"/>'
			. '<stop offset="1" stop-color="#ff9a6b"/></linearGradient>'
			. '<linearGradient id="vsfya-bd-pg" gradientUnits="userSpaceOnUse" x1="7" y1="0" x2="54" y2="0">'
			. '<stop offset="0" stop-color="#5b6cff"/>'
			. '<stop offset=".55" stop-color="#c46bd6"/>'
			. '<stop offset="1" stop-color="#ff9a6b"/></linearGradient>'
			. '<clipPath id="vsfya-bd-cl">'
			. '<rect x="4.5" y="5.5" width="63" height="36" rx="2.5"/></clipPath></defs>'
			. '<rect x="2" y="3" width="68" height="52" rx="5" fill="url(#vsfya-bd-fr)" stroke="#4b4e57" stroke-width=".9"/>'
			. '<g clip-path="url(#vsfya-bd-cl)">'
			. '<rect x="4.5" y="5.5" width="63" height="36" fill="url(#vsfya-bd-sk)"/>'
			. '<linearGradient id="vsfya-bd-dy" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#5ea8e8"/><stop offset=".7" stop-color="#9fd3f3"/><stop offset="1" stop-color="#d4eef8"/></linearGradient>'
			. '<rect class="vsfya-buddy-day" x="4.5" y="5.5" width="63" height="36" fill="url(#vsfya-bd-dy)"/>'
			. '<radialGradient id="vsfya-bd-sn"><stop offset="0" stop-color="#ffe7a8"/><stop offset=".45" stop-color="#ffc178"/><stop offset="1" stop-color="#ff9a6b" stop-opacity="0"/></radialGradient>'
			. '<g class="vsfya-buddy-sun">'
			. '<circle cx="49" cy="38.5" r="7.5" fill="url(#vsfya-bd-sn)" opacity=".55"/>'
			. '<circle cx="49" cy="38.5" r="3.2" fill="#ffd98f"/></g>'
			. '<g fill="#fff" class="vsfya-buddy-clouds">'
			. '<path d="M8 16.2h11.4a2.3 2.3 0 0 0-2.6-2.8 3.4 3.4 0 0 0-6.2-.4A2.1 2.1 0 0 0 8 16.2z" opacity=".55"/>'
			. '<path d="M51 13.6h12a2.4 2.4 0 0 0-2.8-2.9 3.6 3.6 0 0 0-6.6-.3A2.2 2.2 0 0 0 51 13.6z" opacity=".6"/>'
			. '<path d="M15 25.4h7.6a1.7 1.7 0 0 0-1.9-2 2.4 2.4 0 0 0-4.3-.2 1.5 1.5 0 0 0-1.4 2.2z" opacity=".3"/>'
			. '<path d="M50.4 24.6h7.2a1.6 1.6 0 0 0-1.8-1.9 2.3 2.3 0 0 0-4.1-.2 1.4 1.4 0 0 0-1.3 2.1z" opacity=".28"/></g>'
			. '<path d="M4.5 33.5C16 31 24 31.5 32 33S48 32 67.5 31V41.5H4.5z" fill="#3a3474" opacity=".8" class="vsfya-buddy-hills"/>'
			. '<rect x="4.5" y="35.4" width="63" height="6.1" fill="#6a5ab8" class="vsfya-buddy-lake"/>'
			. '<path d="M24 37h10M40 38.6h9M28 40.2h7" stroke="#ffc9a8" stroke-opacity=".7" stroke-width=".6" stroke-linecap="round" class="vsfya-buddy-glint"/>'
			. '<g fill="#1b1c46" class="vsfya-buddy-trees">'
			. '<path d="M10 36l3-9 3 9z"/>'
			. '<path d="M14.5 36.2l2.6-7.4 2.6 7.4z"/>'
			. '<path d="M6.4 36.4l2-5.6 2 5.6z"/>'
			. '<path d="M3.8 36.6l1.8-5 1.8 5z"/>'
			. '<path d="M56 36l3-9.5 3 9.5z"/>'
			. '<path d="M52.4 36.2l2.4-6.6 2.4 6.6z"/>'
			. '<path d="M61.4 36.4l2.2-6.2 2.2 6.2z"/>'
			. '<path d="M64.6 36.6l1.8-5 1.8 5z"/></g></g>'
			. '<path d="M7 45.4h58" stroke="#fff" stroke-opacity=".22" stroke-width="1.6" stroke-linecap="round"/>'
			. '<path class="vsfya-buddy-progress" d="M7 45.4h58" stroke="url(#vsfya-bd-pg)" stroke-width="1.6" stroke-linecap="round" stroke-dasharray="21 80"/>'
			. '<circle class="vsfya-buddy-knob" cx="28" cy="45.4" r="2" fill="#fff"/>'
			. '<g fill="#fff" fill-opacity=".9">'
			. '<rect x="7" y="48.9" width="1.3" height="3.2" rx=".5"/>'
			. '<rect x="9.6" y="48.9" width="1.3" height="3.2" rx=".5"/>'
			. '<path d="M54.2 49.6h1.1l1.9-1.3v4.4l-1.9-1.3h-1.1z"/></g>'
			. '<path d="M58.6 49.4q.9 1.1 0 2.2" stroke="#fff" stroke-opacity=".9" stroke-width=".9" fill="none" stroke-linecap="round"/>'
			. '<path d="M61.6 49.8v-.9h.9M64.1 48.9h.9v.9M65 51.2v.9h-.9M62.5 52.1h-.9v-.9" stroke="#fff" stroke-opacity=".9" stroke-width=".9" fill="none" stroke-linecap="round" stroke-linejoin="round"/>'
			. '<g class="vsfya-buddy-eyes">'
			. '<path d="M31.63 15.5v4.5M40.37 15.5v4.5" stroke="#1f1d1b" stroke-width="2.2" stroke-linecap="round" fill="none"/></g>'
			. '<path class="vsfya-buddy-mouth" d="M29.75 28.5q6.25 1.5 12.5 0" stroke="#1f1d1b" stroke-width="1.7" fill="none" stroke-linecap="round"/></svg>';
	}

	/**
	 * Adds the "Rate" link to the free plugin's row meta.
	 *
	 * @param array  $links Row meta links.
	 * @param string $file  Plugin file of the row.
	 * @return array
	 */
	public static function row_meta( $links, $file ) {
		if ( plugin_basename( DEVENZI_VIDEO_FILE ) !== $file || defined( 'DEVENZI_VIDEO_PRO_DIR' ) ) {
			return $links;
		}
		$links[] = sprintf(
			'<a href="%1$s" target="_blank" rel="noopener" aria-label="%2$s">★ %3$s</a>',
			esc_url( self::REVIEW_URL ),
			esc_attr__( 'Rate on WordPress.org', 'screenroom' ),
			esc_html_x( 'Rate', 'link in the plugin list', 'screenroom' )
		);
		return $links;
	}
}
