<?php
/**
 * Admin: the "please rate us" card on the overview, and the "★ Rate" link in the plugin list.
 * Only once the plugin has really helped: a gallery on a published page, noticed at least 7 days ago. Only on the
 * overview – no admin notice, nothing on other screens (WordPress.org guideline 11). Nothing in exchange.
 * Part of Devenzi_Video_Admin – a trait, so the methods keep calling each other with self::.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the "please rate us" card.
 */
trait Devenzi_Video_Admin_Review {
	/*
	 * ---------- Asking for a review ----------
	 */

	/**
	 * The prompt's state: when a gallery on a published page was first noticed, and the person's choice.
	 *
	 * @return array{first_seen:int,state:string,later_until:int} state: '' | 'later' | 'done'.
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
	 * Whether a gallery that exists and is set up is on a published post or page.
	 *
	 * @param array $usage usage(): [ slug => [ [ id, title ], … ] ].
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
	 * The rule alone: embedded, noticed 7 days ago or more, not "done", and not inside "Maybe later".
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
	 * Whether the overview shows the card now. Notes the first time it sees a gallery on a published page.
	 *
	 * @param array|null $usage usage(), if the caller has it already.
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
	 * Saves the person's choice: rated or "Already done" for good, "Maybe later" for 30 days.
	 *
	 * @param string $choice rate|done|later.
	 * @return bool Whether it was a known choice.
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
	 * REST: the card's buttons save the choice without leaving the page (admin.js).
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
	 * REST: saves the choice.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function rest_review( WP_REST_Request $request ) {
		self::review_choose( (string) $request->get_param( 'do' ) );
		return rest_ensure_response( self::review_state() );
	}

	/**
	 * Without JavaScript the buttons are links here: saves the choice, then on to WordPress.org (rate) or back.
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
	 * The link for one choice through admin-post (the way without JavaScript).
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
	 * The card on the overview. The way to the support forum is as visible as the way to the review.
	 */
	private static function review_card() {
		?>
		<section class="vsfya-card vsfya-block vsfya-review" data-vsfy-review-card>
			<span class="vsfya-review-ic"><?php self::the_icon( 'star' ); ?></span>
			<div class="vsfya-review-body">
				<h3 class="vsfya-block-h"><?php esc_html_e( 'Enjoying Screenroom?', 'screenroom' ); ?></h3>
				<p><?php esc_html_e( 'A short review on WordPress.org helps other website owners find it – and helps us keep improving it. It takes a minute.', 'screenroom' ); ?></p>
				<div class="vsfya-review-actions">
					<?php // admin.js points the link straight at WordPress.org and saves "done" on the side. ?>
					<a class="vsfya-btn vsfya-btn--primary" href="<?php echo esc_url( self::review_link( 'rate' ) ); ?>" target="_blank" rel="noopener" data-vsfy-review="rate" data-vsfy-review-url="<?php echo esc_url( self::REVIEW_URL ); ?>"><?php self::the_icon( 'star' ); ?><?php esc_html_e( 'Rate on WordPress.org', 'screenroom' ); ?></a>
					<a class="vsfya-btn" href="<?php echo esc_url( self::review_link( 'later' ) ); ?>" data-vsfy-review="later"><?php esc_html_e( 'Maybe later', 'screenroom' ); ?></a>
					<a class="vsfya-review-done" href="<?php echo esc_url( self::review_link( 'done' ) ); ?>" data-vsfy-review="done"><?php esc_html_e( 'Already done', 'screenroom' ); ?></a>
				</div>
				<p class="vsfya-review-help"><?php self::the_icon( 'chat' ); ?><span><?php esc_html_e( 'Something not working?', 'screenroom' ); ?> <a href="<?php echo esc_url( self::SUPPORT_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Tell us first in the support forum.', 'screenroom' ); ?> ↗</a></span></p>
			</div>
		</section>
		<?php
	}

	/**
	 * "★ Rate" in the plugin list, in the free version's row only.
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
