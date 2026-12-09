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
	 * now and then (admin.js) and says one thing: the review question when it is due, otherwise what the galleries
	 * do. Plain face – two oval eyes, a line for a mouth –, never cute.
	 *
	 * @param bool $review Whether the review question is due.
	 * @param int  $videos Videos in all galleries.
	 * @param int  $pages  Pages that show a gallery.
	 */
	private static function buddy( $review, $videos, $pages ) {
		/* translators: 1: number of videos, 2: number of pages. */
		$calm = sprintf( _n( 'Your galleries show %1$s videos on %2$s page.', 'Your galleries show %1$s videos on %2$s pages.', $pages, 'screenroom' ), number_format_i18n( $videos ), number_format_i18n( $pages ) ) . ' ' . __( 'New videos come in by themselves.', 'screenroom' );
		$news = self::buddy_news();
		?>
		<section class="vsfya-card vsfya-buddy" data-vsfy-buddy<?php echo $review ? ' data-vsfy-review-card' : ''; ?> data-vsfy-buddy-calm="<?php echo esc_attr( $calm ); ?>">
			<span class="vsfya-buddy-me" aria-hidden="true"><?php echo self::buddy_svg(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG markup. ?></span>
			<div class="vsfya-buddy-body">
				<?php if ( $review ) : ?>
					<p class="vsfya-buddy-bubble" aria-live="polite"><strong><?php esc_html_e( 'Could you do us a small favor?', 'screenroom' ); ?></strong> <?php esc_html_e( 'Screenroom is still new, and on WordPress.org reviews help decide who finds it. Every single one really makes a difference for us. If you like how your galleries turned out, we would be very grateful for a few words – it takes about a minute.', 'screenroom' ); ?></p>
					<div class="vsfya-buddy-actions">
						<?php // admin.js swaps in the direct WordPress.org URL and stores the choice via REST. ?>
						<a class="vsfya-btn vsfya-btn--primary" href="<?php echo esc_url( self::review_link( 'rate' ) ); ?>" target="_blank" rel="noopener" data-vsfy-review="rate" data-vsfy-review-url="<?php echo esc_url( self::REVIEW_URL ); ?>"><?php self::the_icon( 'star' ); ?><?php esc_html_e( 'Rate on WordPress.org', 'screenroom' ); ?></a>
						<a class="vsfya-btn" href="<?php echo esc_url( self::review_link( 'later' ) ); ?>" data-vsfy-review="later"><?php esc_html_e( 'Maybe later', 'screenroom' ); ?></a>
						<a class="vsfya-buddy-done" href="<?php echo esc_url( self::review_link( 'done' ) ); ?>" data-vsfy-review="done"><?php esc_html_e( 'Already done', 'screenroom' ); ?></a>
						<span class="vsfya-buddy-help"><?php esc_html_e( 'Something not working?', 'screenroom' ); ?> <a href="<?php echo esc_url( self::SUPPORT_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Tell us first in the support forum.', 'screenroom' ); ?> ↗</a></span>
					</div>
				<?php else : ?>
					<p class="vsfya-buddy-bubble" aria-live="polite"><?php echo esc_html( $news ? $news : $calm ); ?></p>
					<div class="vsfya-buddy-actions">
						<a class="vsfya-btn vsfya-btn--primary" href="<?php echo esc_url( self::studio_url( '' ) ); ?>"><?php self::the_icon( 'plus' ); ?><?php esc_html_e( 'New gallery', 'screenroom' ); ?></a>
						<a class="vsfya-btn" href="<?php echo esc_url( self::url( 'galleries' ) ); ?>"><?php esc_html_e( 'All galleries', 'screenroom' ); ?></a>
					</div>
				<?php endif; ?>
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
	 * The video window: a screen with the face on it and a player bar below (pause, progress, sound, full screen) – only the face is strong.
	 *
	 * @return string SVG.
	 */
	private static function buddy_svg() {
		return '<svg class="vsfya-buddy-face" viewBox="0 0 72 58" focusable="false">'
			. '<rect x="2" y="3" width="68" height="52" rx="9" fill="#e8edf4" stroke="#a9b8cc" stroke-width="1.6"/>'
			. '<rect x="7" y="8" width="58" height="32" rx="5" fill="#f8fafc"/>'
			. '<path d="M10 44.5h52" stroke="#c9d3e0" stroke-width="2" stroke-linecap="round"/>'
			. '<path d="M10 44.5h21" stroke="#14233a" stroke-width="2" stroke-linecap="round"/>'
			. '<circle cx="31" cy="44.5" r="2.4" fill="#14233a"/>'
			. '<path d="M10.5 48.5v3.6M13.5 48.5v3.6" stroke="#14233a" stroke-width="1.6" stroke-linecap="round"/>'
			. '<path d="M45 49.2h1.6l2.4-1.8v5.2l-2.4-1.8H45z" fill="#14233a"/>'
			. '<path d="M51 48.6q1.4 1.4 0 2.8" stroke="#14233a" stroke-width="1.1" fill="none" stroke-linecap="round"/>'
			. '<path d="M56 50v-2h2M60 48h2v2M62 51v2h-2M58 53h-2v-2" stroke="#14233a" stroke-width="1.2" fill="none" stroke-linecap="round" stroke-linejoin="round"/>'
			. '<g class="vsfya-buddy-eyes"><ellipse cx="29" cy="21" rx="2.6" ry="3.4" fill="#1f1d1b"/><ellipse cx="43" cy="21" rx="2.6" ry="3.4" fill="#1f1d1b"/></g>'
			. '<path class="vsfya-buddy-mouth" d="M30 30q6 2 12 0" stroke="#1f1d1b" stroke-width="2" fill="none" stroke-linecap="round"/>'
			. '</svg>';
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
