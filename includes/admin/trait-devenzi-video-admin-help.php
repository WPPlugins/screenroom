<?php
/**
 * Admin: the help and status tab.
 * Part of Devenzi_Video_Admin – a trait, so the methods keep calling each other with self::.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the help and status tab.
 */
trait Devenzi_Video_Admin_Help {

	/* ---------- Help & status ---------- */

	/**
	 * Help and status.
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

		$faq = array(
			array( __( 'How do I get the gallery onto my page?', 'screenroom' ), __( 'In the block editor, add the “Screenroom” block and pick the gallery on the right. In page builders such as Elementor or BeTheme, paste the shortcode, e.g. [devenzi_video gallery="default"].', 'screenroom' ), 'embed' ),
			array( __( 'Do I need a YouTube API key?', 'screenroom' ), __( 'No. The plugin uses the public video feeds of YouTube. You do not need to set up anything at Google.', 'screenroom' ), 'videos' ),
			array( __( 'Why at most 15 videos per channel or playlist?', 'screenroom' ), __( 'The public feeds contain the 15 newest entries. To show older videos, pick them as a list.', 'screenroom' ), 'videos' ),
			array( __( 'A new video does not show up yet.', 'screenroom' ), __( 'Lists refresh every hour. Use “Refresh now” on the right to update immediately.', 'screenroom' ), 'videos' ),
			array( __( 'Can I show only Shorts?', 'screenroom' ), __( 'Yes. Choose “Shorts” for the channel and the 9:16 image format under Design – then they look like in the YouTube app.', 'screenroom' ), 'videos' ),
			array( __( 'Do plays on my website count as views on YouTube?', 'screenroom' ), __( 'Visitors watch in YouTube’s own player, so YouTube can count the views. Which plays it counts is YouTube’s decision – very short ones, for example, often do not count. The plugin cannot see or change this.', 'screenroom' ), 'videos' ),
			array( __( 'A video shows “Error 153”.', 'screenroom' ), __( 'YouTube needs to know on which website its player runs. The plugin asks the browser to tell it, but some security plugins or servers forbid that for the whole site (rule “Referrer-Policy: no-referrer”). Set this rule to “strict-origin-when-cross-origin” in the security plugin or ask your host – the status on the right shows the rule your site sends.', 'screenroom' ), 'videos' ),
			array( __( 'Can I hide single videos?', 'screenroom' ), __( 'Yes. In the gallery, open “Filter and hide videos” and click “Hide” next to the video. You can also filter by words in the title.', 'screenroom' ), 'videos' ),
			array( __( 'Is the plugin GDPR compliant?', 'screenroom' ), __( 'It is built so that no data reaches Google before the click, and it can ask for consent first. Still mention YouTube in your privacy policy – you find a text suggestion under “Privacy”.', 'screenroom' ), 'privacy' ),
			array( __( 'Does it slow down my site?', 'screenroom' ), __( 'No. Video lists are loaded in the background and cached. Pages never wait for YouTube, and the player is only loaded after a click.', 'screenroom' ), 'speed' ),
		);

		/**
		 * Extra questions for the help tab.
		 *
		 * @param array $faq List of array( question, answer, topic ) – topic: embed, videos, privacy or speed.
		 */
		$faq = (array) apply_filters( 'devenzi_video_admin_faq', $faq );

		$topics = array(
			''        => array( 'help', __( 'All', 'screenroom' ) ),
			'embed'   => array( 'block', __( 'Embedding', 'screenroom' ) ),
			'videos'  => array( 'play', __( 'Videos', 'screenroom' ) ),
			'privacy' => array( 'shield', __( 'Privacy', 'screenroom' ) ),
			'speed'   => array( 'bolt', __( 'Speed', 'screenroom' ) ),
		);

		?>
		<div class="vsfya-help-grid">
			<section class="vsfya-card vsfya-block" id="vsfya-faq">
				<h3 class="vsfya-block-h"><?php esc_html_e( 'Frequently asked questions', 'screenroom' ); ?></h3>
				<div class="vsfya-topics" role="group" aria-label="<?php esc_attr_e( 'Topics', 'screenroom' ); ?>">
					<?php foreach ( $topics as $key => $t ) : ?>
						<button type="button" data-vsfy-topic="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo '' === $key ? 'true' : 'false'; ?>"><?php self::the_icon( $t[0] ); ?><?php echo esc_html( $t[1] ); ?></button>
					<?php endforeach; ?>
				</div>
				<div class="vsfya-search">
					<?php self::the_icon( 'search' ); ?>
					<label class="screen-reader-text" for="vsfy-faq-search"><?php esc_html_e( 'Search the questions', 'screenroom' ); ?></label>
					<input id="vsfy-faq-search" class="vsfya-input" type="search" placeholder="<?php esc_attr_e( 'What are you looking for? e.g. “Shorts” or “privacy”', 'screenroom' ); ?>" data-vsfy-faq-search>
				</div>
				<div class="vsfya-faq" data-vsfy-faq>
					<?php
					foreach ( $faq as $i => $qa ) :
						$qt = isset( $qa[2], $topics[ $qa[2] ] ) ? $qa[2] : 'embed';
						?>
						<details data-topic="<?php echo esc_attr( $qt ); ?>" <?php echo 0 === $i ? 'open' : ''; ?>><summary><span class="vsfya-faq-ic"><?php self::the_icon( $topics[ $qt ][0] ); ?></span><span class="vsfya-faq-q"><?php echo esc_html( $qa[0] ); ?></span></summary><p><?php echo esc_html( $qa[1] ); ?></p></details>
					<?php endforeach; ?>
				</div>
				<p class="vsfya-hint" data-vsfy-faq-empty hidden><?php esc_html_e( 'Nothing found. Feel free to ask us directly – see “Need help?”.', 'screenroom' ); ?></p>
			</section>

			<aside>
				<section class="vsfya-card vsfya-block" id="vsfya-status">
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
					<?php // Shown when the browser does not let the page copy (a site without HTTPS): select and copy by hand. ?>
					<textarea class="vsfya-input vsfya-code vsfya-diag" rows="10" readonly hidden data-vsfy-diag-text aria-label="<?php esc_attr_e( 'Diagnostics', 'screenroom' ); ?>"><?php echo esc_textarea( self::diagnostics() ); ?></textarea>
					<p class="vsfya-hint" data-vsfy-diag-hint hidden></p>
				</section>
			</aside>
		</div>
		<?php
	}
}
