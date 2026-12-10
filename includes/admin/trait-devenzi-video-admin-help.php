<?php
/**
 * Admin: the help and status tab.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the help and status tab.
 */
trait Devenzi_Video_Admin_Help {

	/**
	 * Renders the help and status tab.
	 */
	private static function tab_help() {
		$feeds   = Devenzi_Video_Feed::status();
		$stats   = Devenzi_Video_Thumbs::stats();
		$last    = (int) get_option( 'devenzi_video_last_refresh', 0 );
		$next    = wp_next_scheduled( Devenzi_Video_Plugin::CRON );
		$privacy = Devenzi_Video_Settings::privacy();
		$errors  = array_filter(
			$feeds,
			function ( $feed ) {
				return ! empty( $feed['error'] );
			}
		);
		$ok      = ! $errors;

		$faq = self::faq();

		$guides = self::guides();

		$topics = array(
			''        => array( 'help', __( 'All', 'screenroom' ) ),
			'embed'   => array( 'block', __( 'Embedding', 'screenroom' ) ),
			'videos'  => array( 'play', __( 'Videos', 'screenroom' ) ),
			'privacy' => array( 'shield', __( 'Privacy', 'screenroom' ) ),
			'speed'   => array( 'bolt', __( 'Speed', 'screenroom' ) ),
		);

		?>
		<div class="vsfya-help-grid">
			<div class="vsfya-help-main">
			<div class="vsfya-search vsfya-help-search">
				<?php self::the_icon( 'search' ); ?>
				<label class="screen-reader-text" for="vsfy-faq-search"><?php esc_html_e( 'Search guides and questions', 'screenroom' ); ?></label>
				<input id="vsfy-faq-search" class="vsfya-input" type="search" placeholder="<?php esc_attr_e( 'What do you want to do? e.g. “Shorts”, “shortcode” or “privacy”', 'screenroom' ); ?>" data-vsfy-faq-search>
			</div>

			<?php self::tutorial_card(); ?>

			<section class="vsfya-card vsfya-block" id="vsfya-guides">
				<h3 class="vsfya-block-h"><?php esc_html_e( 'Guides', 'screenroom' ); ?></h3>
				<p class="vsfya-hint vsfya-guides-lead"><?php esc_html_e( 'Short steps for the most common tasks. “Show me” opens the right place.', 'screenroom' ); ?></p>
				<div class="vsfya-guides" data-vsfy-guides>
					<?php foreach ( $guides as $key => $guide ) : ?>
						<details class="vsfya-guide" id="vsfya-guide-<?php echo esc_attr( $key ); ?>" data-vsfy-guide>
							<summary>
								<span class="vsfya-guide-ic"><?php self::the_icon( $guide[0] ); ?></span>
								<span class="vsfya-guide-t"><strong><?php echo esc_html( $guide[1] ); ?></strong><small><?php echo esc_html( $guide[2] ); ?></small></span>
							</summary>
							<div class="vsfya-guide-body">
								<ol>
									<?php foreach ( $guide[3] as $step ) : ?>
										<li><?php echo esc_html( $step ); ?></li>
									<?php endforeach; ?>
								</ol>
								<?php if ( ! empty( $guide[4] ) ) : ?>
									<p class="vsfya-btn-row">
										<?php foreach ( $guide[4] as $i => $link ) : ?>
											<a class="vsfya-btn vsfya-btn--sm<?php echo 0 === $i ? ' vsfya-btn--primary' : ''; ?>" href="<?php echo esc_url( $link[1] ); ?>"><?php echo esc_html( $link[0] ); ?><?php self::the_icon( 'arrow' ); ?></a>
										<?php endforeach; ?>
									</p>
								<?php endif; ?>
							</div>
						</details>
					<?php endforeach; ?>
				</div>
				<p class="vsfya-hint vsfya-guides-more"><?php esc_html_e( 'More detail, with pictures:', 'screenroom' ); ?> <a href="<?php echo esc_url( self::guide_url() ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Screenroom explained on devenzi.com', 'screenroom' ); ?> ↗</a></p>
			</section>

			<section class="vsfya-card vsfya-block" id="vsfya-faq" data-devenzi-helfer-ort="screenroom/hilfe.fragen">
				<h3 class="vsfya-block-h"><?php esc_html_e( 'Frequently asked questions', 'screenroom' ); ?></h3>
				<div class="vsfya-topics" role="group" aria-label="<?php esc_attr_e( 'Topics', 'screenroom' ); ?>">
					<?php foreach ( $topics as $key => $t ) : ?>
						<button type="button" data-vsfy-topic="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo '' === $key ? 'true' : 'false'; ?>"><?php self::the_icon( $t[0] ); ?><?php echo esc_html( $t[1] ); ?></button>
					<?php endforeach; ?>
				</div>
				<div class="vsfya-faq" data-vsfy-faq>
					<?php
					$first = true;
					foreach ( $faq as $qa ) :
						$qt = isset( $qa[2], $topics[ $qa[2] ] ) ? $qa[2] : 'embed';
						?>
						<details data-topic="<?php echo esc_attr( $qt ); ?>" <?php echo $first ? 'open' : ''; ?>><summary><span class="vsfya-faq-ic"><?php self::the_icon( $topics[ $qt ][0] ); ?></span><span class="vsfya-faq-q"><?php echo esc_html( $qa[0] ); ?></span></summary><p><?php echo esc_html( $qa[1] ); ?></p></details>
						<?php $first = false; ?>
					<?php endforeach; ?>
				</div>
				<p class="vsfya-hint" data-vsfy-faq-empty hidden><?php esc_html_e( 'Nothing found. Feel free to ask us directly – see “Need help?”.', 'screenroom' ); ?></p>
			</section>
			</div>

			<aside>
				<section class="vsfya-card vsfya-block" id="vsfya-status" data-devenzi-helfer-ort="screenroom/hilfe.status">
					<div class="vsfya-status-h <?php echo $ok ? 'is-ok' : 'is-warn'; ?>">
						<span><?php self::the_icon( $ok ? 'check' : 'warn' ); ?></span>
						<div>
							<h3><?php echo $ok ? esc_html__( 'Everything runs smoothly', 'screenroom' ) : esc_html__( 'A source has a problem', 'screenroom' ); ?></h3>
							<p><?php echo $ok ? esc_html__( 'All sources were loaded successfully.', 'screenroom' ) : esc_html__( 'Check the channel or playlist in the gallery.', 'screenroom' ); ?></p>
						</div>
					</div>
					<dl class="vsfya-kv">
						<div><dt><?php self::the_icon( 'refresh' ); ?><?php esc_html_e( 'Last refresh', 'screenroom' ); ?></dt><dd>
							<?php
							/* translators: %s: time span, e.g. "5 minutes". */
							echo $last ? esc_html( sprintf( __( '%s ago', 'screenroom' ), human_time_diff( $last ) ) ) : '–';
							?>
						</dd></div>
						<div><dt><?php self::the_icon( 'date' ); ?><?php esc_html_e( 'Next refresh', 'screenroom' ); ?></dt><dd>
							<?php
							/* translators: %s: time span, e.g. "40 minutes". */
							echo $next ? esc_html( sprintf( __( 'in %s', 'screenroom' ), human_time_diff( $next ) ) ) : '–';
							?>
						</dd></div>
						<?php /* translators: 1: sources without problems, 2: all sources. */ ?>
						<div><dt><?php self::the_icon( 'list' ); ?><?php esc_html_e( 'Sources', 'screenroom' ); ?></dt><dd><?php echo esc_html( sprintf( __( '%1$d of %2$d fine', 'screenroom' ), count( $feeds ) - count( $errors ), count( $feeds ) ) ); ?></dd></div>
						<div><dt><?php self::the_icon( 'image' ); ?><?php esc_html_e( 'Local thumbnails', 'screenroom' ); ?></dt><dd><?php echo $privacy['local_thumbs'] ? esc_html( (int) $stats['count'] . ' · ' . size_format( $stats['bytes'] ) ) : esc_html__( 'off', 'screenroom' ); ?></dd></div>
						<?php $referrer = Devenzi_Video_Settings::strict_referrer(); ?>
						<div><dt><?php self::the_icon( 'shield' ); ?><?php esc_html_e( 'Referrer rule', 'screenroom' ); ?></dt><dd><?php echo '?' === $referrer ? '–' : ( $referrer ? esc_html( $referrer ) : esc_html__( 'fine', 'screenroom' ) ); ?></dd></div>
						<div><dt><?php self::the_icon( 'server' ); ?><?php esc_html_e( 'Background refresh', 'screenroom' ); ?></dt><dd><?php echo Devenzi_Video_Plugin::cron_disabled() ? esc_html__( 'after page views', 'screenroom' ) : esc_html__( 'WP-Cron', 'screenroom' ); ?></dd></div>
					</dl>
					<?php if ( Devenzi_Video_Plugin::cron_disabled() ) : ?>
						<p class="vsfya-hint"><?php esc_html_e( 'WP-Cron is disabled on this site. If no cron job of the server runs it either, a page view starts the overdue refresh in the background – visitors do not wait for it.', 'screenroom' ); ?></p>
					<?php endif; ?>
					<?php if ( $referrer && '?' !== $referrer ) : ?>
						<?php /* translators: %s: the referrer rule, e.g. no-referrer. */ ?>
						<p class="vsfya-hint"><?php echo esc_html( sprintf( __( 'Your site sends the rule “%s”. The plugin gives the YouTube player its own rule, so videos should still play. If a video shows “Error 153”, set the rule to “strict-origin-when-cross-origin”.', 'screenroom' ), $referrer ) ); ?></p>
					<?php endif; ?>
					<?php foreach ( $errors as $key => $feed ) : ?>
						<p class="vsfya-error"><code><?php echo esc_html( $key ); ?></code> <?php echo esc_html( $feed['error'] ); ?></p>
					<?php endforeach; ?>
					<?php
					$retry = Devenzi_Video_Plugin::next_retry();
					if ( $errors && $retry > time() ) :
						?>
						<?php /* translators: %s: time span, e.g. "5 minutes". */ ?>
						<p class="vsfya-hint"><?php echo esc_html( sprintf( __( 'YouTube did not answer. Next attempt in %s – no need to do anything.', 'screenroom' ), human_time_diff( $retry ) ) ); ?></p>
					<?php endif; ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="devenzi_video_refresh">
						<?php wp_nonce_field( 'devenzi_video_refresh' ); ?>
						<button type="submit" class="vsfya-btn vsfya-btn--block" data-vsfy-busy><?php esc_html_e( 'Refresh now', 'screenroom' ); ?></button>
					</form>
				</section>

				<section class="vsfya-card vsfya-block">
					<div class="vsfya-policy-h">
						<span class="vsfya-set-ic"><?php self::the_icon( 'chat' ); ?></span>
						<div>
							<h3 class="vsfya-block-h"><?php esc_html_e( 'Need help?', 'screenroom' ); ?></h3>
							<p class="vsfya-hint"><?php esc_html_e( 'Write to us in the support forum and paste the diagnostics – versions, cache plugins, background jobs and the state of each gallery. They contain no personal data and no address but your site’s.', 'screenroom' ); ?></p>
						</div>
					</div>
					<p class="vsfya-btn-row">
						<a class="vsfya-btn vsfya-btn--primary" href="<?php echo esc_url( self::SUPPORT_URL ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Support forum', 'screenroom' ); ?> ↗</a>
						<button type="button" class="vsfya-btn vsfya-btn--sm" data-vsfy-diag><?php self::the_icon( 'copy' ); ?><span><?php esc_html_e( 'Copy diagnostics', 'screenroom' ); ?></span></button>
					</p>
					<?php // Fallback when the Clipboard API is unavailable (no HTTPS). ?>
					<textarea class="vsfya-input vsfya-code vsfya-diag" rows="10" readonly hidden data-vsfy-diag-text aria-label="<?php esc_attr_e( 'Diagnostics', 'screenroom' ); ?>"><?php echo esc_textarea( self::diagnostics() ); ?></textarea>
					<p class="vsfya-hint" data-vsfy-diag-hint hidden></p>
				</section>
			</aside>
		</div>
		<?php
	}

	/**
	 * The video guide and the channel ('' when not set).
	 *
	 * @param string $which tutorial or channel.
	 * @return string
	 */
	public static function video_url( $which = 'tutorial' ) {
		$url = 'channel' === $which ? self::CHANNEL_URL : self::TUTORIAL_URL;
		/**
		 * Filters the address of the video guide or of the channel.
		 *
		 * @param string $url   Address.
		 * @param string $which tutorial or channel.
		 */
		return (string) apply_filters( 'devenzi_video_guide_video', $url, $which );
	}

	/**
	 * Our videos for the three places of the welcome picture, front first, then left and right: [ id, title ].
	 * The places without a video keep the drawn ones.
	 *
	 * @return array[]
	 */
	public static function hero_videos() {
		$list = array();
		$id   = self::video_id( self::video_url() );
		if ( '' !== $id ) {
			$list[] = array( $id, __( 'How to add a YouTube video gallery to WordPress', 'screenroom' ) );
		}
		/**
		 * Filters the videos in the welcome picture (at most three): [ [ YouTube id, title ], … ].
		 *
		 * @param array[] $list Videos.
		 */
		$list = (array) apply_filters( 'devenzi_video_hero_videos', $list );
		$out  = array();
		foreach ( $list as $v ) {
			if ( is_array( $v ) && isset( $v[0], $v[1] ) && preg_match( '/^[A-Za-z0-9_-]{11}$/', (string) $v[0] ) ) {
				$out[] = array( (string) $v[0], (string) $v[1] );
			}
		}
		return array_slice( $out, 0, 3 );
	}

	/**
	 * The YouTube id in a watch address – '' when there is none.
	 *
	 * @param string $url Address.
	 * @return string
	 */
	private static function video_id( $url ) {
		$q = array();
		wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $q );
		return isset( $q['v'] ) && preg_match( '/^[A-Za-z0-9_-]{11}$/', $q['v'] ) ? $q['v'] : '';
	}

	/**
	 * Attributes that let admin.js play the video guide in the galleries' own lightbox (youtube-nocookie, only after
	 * the click) – the link to YouTube stays for when scripts are off.
	 *
	 * @return string
	 */
	public static function tutorial_attrs() {
		$id = self::video_id( self::video_url() );
		return '' === $id ? '' : self::play_attrs( $id, __( 'How to add a YouTube video gallery to WordPress', 'screenroom' ) );
	}

	/**
	 * Attributes for admin.js to play a video in the lightbox.
	 *
	 * @param string $id    YouTube id.
	 * @param string $title Title.
	 * @return string
	 */
	public static function play_attrs( $id, $title ) {
		return sprintf( ' data-vsfy-tutorial="%s" data-title="%s" data-label-close="%s"', esc_attr( $id ), esc_attr( $title ), esc_attr__( 'Close', 'screenroom' ) );
	}

	/**
	 * The video guide as a card: a picture drawn here, not the thumbnail from YouTube – the admin loads nothing from
	 * Google before the click, just like the galleries. The click opens the video on YouTube.
	 */
	private static function tutorial_card() {
		$url = self::video_url();
		if ( '' === $url ) {
			return;
		}
		$channel = self::video_url( 'channel' );
		?>
		<section class="vsfya-card vsfya-block vsfya-tut" id="vsfya-video-guide">
			<a class="vsfya-tut-pic" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener" aria-label="<?php esc_attr_e( 'Play the video guide', 'screenroom' ); ?>"<?php echo self::tutorial_attrs(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tutorial_attrs(). ?>>
				<span class="vsfya-tut-play" aria-hidden="true"></span>
				<span class="vsfya-tut-cap"><?php esc_html_e( 'How to add a YouTube video gallery to WordPress', 'screenroom' ); ?></span>
			</a>
			<div class="vsfya-tut-body">
				<h3 class="vsfya-block-h"><?php esc_html_e( 'Rather watch than read?', 'screenroom' ); ?></h3>
				<p class="vsfya-hint"><?php esc_html_e( 'The video shows every step: pick the videos, choose the look, add the gallery to a page.', 'screenroom' ); ?></p>
				<p class="vsfya-btn-row">
					<a class="vsfya-btn vsfya-btn--primary vsfya-btn--sm" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"<?php echo self::tutorial_attrs(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tutorial_attrs(). ?>><?php self::the_icon( 'play' ); ?><?php esc_html_e( 'Play the video', 'screenroom' ); ?></a>
					<a class="vsfya-btn vsfya-btn--sm" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Watch on YouTube', 'screenroom' ); ?> ↗</a>
					<?php if ( '' !== $channel ) : ?>
						<a class="vsfya-btn vsfya-btn--sm" href="<?php echo esc_url( $channel ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'All videos on our channel', 'screenroom' ); ?> ↗</a>
					<?php endif; ?>
				</p>
				<p class="vsfya-hint vsfya-tut-note"><?php esc_html_e( 'Plays right here, in the same window as your galleries – nothing loads from YouTube before you click.', 'screenroom' ); ?></p>
			</div>
		</section>
		<?php
	}

	/**
	 * Frequently asked questions of the help tab – also the knowledge of the helper (class-devenzi-video-helfer.php).
	 *
	 * @return array[] Key => array( question, answer, topic ).
	 */
	public static function faq() {
		$faq = array(
			'embed'    => array( __( 'How do I get the gallery onto my page?', 'screenroom' ), __( 'In the block editor, add the “Screenroom” block and pick the gallery on the right. In page builders such as Elementor or BeTheme, paste the shortcode, e.g. [devenzi_video gallery="default"].', 'screenroom' ), 'embed' ),
			'apikey'   => array( __( 'Do I need a YouTube API key?', 'screenroom' ), __( 'No. The plugin uses the public video feeds of YouTube. You do not need to set up anything at Google.', 'screenroom' ), 'videos' ),
			'fifteen'  => array( __( 'Why at most 15 videos per channel or playlist?', 'screenroom' ), __( 'The public feeds contain the 15 newest entries. To show older videos, pick them as a list.', 'screenroom' ), 'videos' ),
			'newvideo' => array( __( 'A new video does not show up yet.', 'screenroom' ), __( 'Lists refresh every hour. Use “Refresh now” on the right to update immediately.', 'screenroom' ), 'videos' ),
			'shorts'   => array( __( 'Can I show only Shorts?', 'screenroom' ), __( 'Yes. Choose “Shorts” for the channel and the 9:16 image format under Design – then they look like in the YouTube app.', 'screenroom' ), 'videos' ),
			'views'    => array( __( 'Do plays on my website count as views on YouTube?', 'screenroom' ), __( 'Visitors watch in YouTube’s own player, so YouTube can count the views. Which plays it counts is YouTube’s decision – very short ones, for example, often do not count. The plugin cannot see or change this.', 'screenroom' ), 'videos' ),
			'error153' => array( __( 'A video shows “Error 153”.', 'screenroom' ), __( 'YouTube needs to know on which website its player runs. The plugin asks the browser to tell it, but some security plugins or servers forbid that for the whole site (rule “Referrer-Policy: no-referrer”). Set this rule to “strict-origin-when-cross-origin” in the security plugin or ask your host – the status on the right shows the rule your site sends.', 'screenroom' ), 'videos' ),
			'hide'     => array( __( 'Can I hide single videos?', 'screenroom' ), __( 'Yes. In the gallery, go to “Filter” in the Videos panel and click “Hide” next to the video. You can also filter by words in the title.', 'screenroom' ), 'videos' ),
			'gdpr'     => array( __( 'Is the plugin GDPR compliant?', 'screenroom' ), __( 'It is built so that no data reaches Google before the click, and it can ask for consent first. Still mention YouTube in your privacy policy – you find a text suggestion under “Privacy”.', 'screenroom' ), 'privacy' ),
			'speed'    => array( __( 'Does it slow down my site?', 'screenroom' ), __( 'No. Video lists are loaded in the background and cached. Pages never wait for YouTube, and the player is only loaded after a click.', 'screenroom' ), 'speed' ),
		);

		/**
		 * Filters the FAQ entries.
		 *
		 * @param array $faq Entries as key => array( question, answer, topic ); topic is embed, videos, privacy or speed.
		 */
		return (array) apply_filters( 'devenzi_video_admin_faq', $faq );
	}

	/**
	 * The long guide on devenzi.com, in German for German admins.
	 *
	 * @return string
	 */
	private static function guide_url() {
		return 0 === strpos( get_user_locale(), 'de' ) ? 'https://devenzi.com/de/screenroom.html#guide' : 'https://devenzi.com/screenroom.html#guide';
	}

	/**
	 * Short guides for the help tab: steps for one task and a way to the right place.
	 *
	 * @param bool $all Also those for administrators only, whoever asks (the helper's index is the same for everyone).
	 * @return array[] Key => array( icon, title, summary, steps, links ); a link is array( label, url ).
	 */
	public static function guides( $all = false ) {
		// "Show me" opens the gallery edited last (or a new one) and points at the part.
		$galleries = Devenzi_Video_Settings::galleries();
		uasort(
			$galleries,
			static function ( $a, $b ) {
				return (int) ( isset( $b['modified'] ) ? $b['modified'] : 0 ) - (int) ( isset( $a['modified'] ) ? $a['modified'] : 0 );
			}
		);
		$last  = $galleries ? (string) key( $galleries ) : '';
		$feeds = explode( ' ', self::feed_like_sources() );
		$feed  = $last; // The filter exists only for channels and playlists.
		foreach ( $galleries as $slug => $g ) {
			if ( isset( $g['source'] ) && in_array( $g['source'], $feeds, true ) ) {
				$feed = (string) $slug;
				break;
			}
		}
		$show = static function ( $part, $slug = null ) use ( $last ) {
			return add_query_arg( 'show', $part, self::studio_url( null === $slug ? $last : $slug ) );
		};

		$guides = array(
			'first'   => array(
				'plus',
				__( 'Your first gallery', 'screenroom' ),
				__( 'From the videos to the page in two minutes.', 'screenroom' ),
				array(
					__( 'Click “New gallery” at the top right. The studio opens.', 'screenroom' ),
					__( 'On the left under “Source”, choose a channel, a playlist or your own selection and paste the address.', 'screenroom' ),
					__( 'On the right, pick a layout. The preview in the middle shows every change at once – everything is saved by itself.', 'screenroom' ),
					__( 'Click “Add to a page” at the top and choose the page, or copy the shortcode.', 'screenroom' ),
				),
				array( array( __( 'Create a gallery', 'screenroom' ), self::studio_url() ) ),
			),
			'sources' => array(
				'link',
				__( 'Channel, playlist or your own selection', 'screenroom' ),
				__( 'Which source fits, and where to find the address.', 'screenroom' ),
				array(
					__( 'Channel: always shows the newest videos. It needs the channel ID starting with “UC” – the studio shows under the field how to find it, for other people’s channels too.', 'screenroom' ),
					__( 'Playlist: open the playlist on YouTube and copy the address from the browser. It contains “list=”.', 'screenroom' ),
					__( 'Own selection: paste video links one by one and sort them by dragging.', 'screenroom' ),
					__( 'Channels and playlists show the 15 newest videos. For older ones, use your own selection.', 'screenroom' ),
				),
				array( array( __( 'Show me', 'screenroom' ), $show( 'source' ) ) ),
			),
			'layout'  => array(
				'grid',
				__( 'Choose a layout', 'screenroom' ),
				__( 'Slider, player with playlist, grid and more.', 'screenroom' ),
				array(
					__( 'In the studio, open “Layout” on the right.', 'screenroom' ),
					__( 'Point at a layout to see it in the preview, click to keep it. Videos and settings stay as they are.', 'screenroom' ),
					__( 'Below the layouts are the matching options, e.g. arrows and progress for the slider.', 'screenroom' ),
				),
				array( array( __( 'Show me', 'screenroom' ), $show( 'layout' ) ) ),
			),
			'style'   => array(
				'palette',
				__( 'Colors and style', 'screenroom' ),
				__( 'One style for all galleries, or one of its own.', 'screenroom' ),
				array(
					__( 'Under “Design” you set the shared style: colors, cards, play button and effects. It applies to every gallery.', 'screenroom' ),
					__( 'A quick start style sets matching values in one click. Afterwards you can adjust everything.', 'screenroom' ),
					__( 'A single gallery gets a style of its own in the studio under “Style and colors” – change any option there and it switches by itself.', 'screenroom' ),
				),
				array(
					array( __( 'Open Design', 'screenroom' ), self::url( 'appearance' ) ),
					array( __( 'In the studio', 'screenroom' ), $show( 'style' ) ),
				),
			),
			'embed'   => array(
				'block',
				__( 'Put a gallery on a page', 'screenroom' ),
				__( 'Block editor, shortcode, Elementor, Divi.', 'screenroom' ),
				array(
					__( 'Block editor: add the “Screenroom” block and pick the gallery on the right.', 'screenroom' ),
					__( 'Elementor, Divi, BeTheme and other page builders: paste the shortcode. The studio shows it under “Add to a page”.', 'screenroom' ),
					__( 'The overview shows which galleries are not on any page yet.', 'screenroom' ),
				),
				array( array( __( 'Show me the shortcode', 'screenroom' ), $show( 'embed' ) ) ),
			),
			'filter'  => array(
				'search',
				__( 'Show only some videos', 'screenroom' ),
				__( 'Filter by words or hide single videos.', 'screenroom' ),
				array(
					__( 'In the studio, go to “Filter” on the left (for channels and playlists).', 'screenroom' ),
					__( '“Only titles with” keeps videos with one of the words, “Without titles with” leaves them out – type a word and press Enter.', 'screenroom' ),
					__( 'Click “Hide” on a video to leave it out. It stays hidden after updates until you bring it back.', 'screenroom' ),
				),
				array( array( __( 'Show me', 'screenroom' ), $show( 'filter', $feed ) ) ),
			),
			'privacy' => array(
				'shield',
				__( 'Privacy and cookie banner', 'screenroom' ),
				__( 'Nothing reaches YouTube before the click.', 'screenroom' ),
				array(
					__( 'Visitors first see a thumbnail from your own server. YouTube only loads after the click.', 'screenroom' ),
					__( 'Under “Privacy” you choose whether a click plays right away, asks first or follows your cookie banner.', 'screenroom' ),
					__( 'There you also find a text for your privacy policy.', 'screenroom' ),
				),
				array( array( __( 'Open Privacy', 'screenroom' ), self::url( 'privacy' ) ) ),
			),
			'trouble' => array(
				'warn',
				__( 'When something does not work', 'screenroom' ),
				__( 'A missing video, “Error 153”, an empty gallery.', 'screenroom' ),
				array(
					__( 'A new video is missing: lists refresh every hour. “Refresh now” under the status updates them at once.', 'screenroom' ),
					__( 'A video shows “Error 153”: a security rule of your site holds back the YouTube player. The status shows the rule, the questions below explain the fix.', 'screenroom' ),
					__( 'Still stuck: copy the diagnostics and write to us in the support forum.', 'screenroom' ),
				),
				array( array( __( 'Show the status', 'screenroom' ), '#vsfya-status' ) ),
			),
		);

		if ( ! $all && ! current_user_can( self::CAP ) ) {
			unset( $guides['style'], $guides['privacy'] );
		}

		/**
		 * Filters the guides of the help tab.
		 *
		 * @param array $guides Key => array( icon, title, summary, steps, links ); a link is array( label, url ).
		 */
		return (array) apply_filters( 'devenzi_video_admin_guides', $guides );
	}
}
