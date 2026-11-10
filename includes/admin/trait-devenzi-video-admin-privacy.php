<?php
/**
 * Admin: the privacy tab.
 * Part of Devenzi_Video_Admin – a trait, so the methods keep calling each other with self::.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the privacy tab.
 */
trait Devenzi_Video_Admin_Privacy {

	/* ---------- Privacy ---------- */

	/**
	 * Privacy settings with a short check.
	 */
	private static function tab_privacy() {
		$p      = Devenzi_Video_Settings::privacy();
		$opt    = Devenzi_Video_Settings::OPT_PRIVACY;
		$banner = $p['consent_banner'] ? Devenzi_Video_Settings::cookie_banner() : '';
		$asked  = 'ask' === $p['consent'] || '' !== $banner;
		$score  = 1 + (int) $p['local_thumbs'] + ( $asked ? 1 : 0 );
		$levels = array(
			1 => array( __( 'Okay', 'screenroom' ), __( 'Videos play in privacy-enhanced mode. Turn on local thumbnails for more.', 'screenroom' ), 50 ),
			2 => array( __( 'Good', 'screenroom' ), __( 'Your settings are privacy-friendly.', 'screenroom' ), 78 ),
			3 => array( __( 'Very good', 'screenroom' ), __( 'Your settings are especially privacy-friendly.', 'screenroom' ), 100 ),
		);
		$level  = $levels[ $score ];
		// The suggested text follows the current settings, sentence by sentence.
		$policy = array(
			__( 'Our website shows videos from YouTube, a service of Google Ireland Limited, Gordon House, Barrow Street, Dublin 4, Ireland.', 'screenroom' ),
			$p['local_thumbs'] ? __( 'The video thumbnails are served from our own server.', 'screenroom' ) : __( 'The video thumbnails are loaded from YouTube servers; your IP address is transferred to Google in the process.', 'screenroom' ),
			'ask' === $p['consent'] ? __( 'Before a video is loaded, we ask for your consent.', 'screenroom' ) : '',
			'ask' === $p['consent'] && ! empty( $p['consent_remember'] ) ? __( 'If you choose to always play videos, this choice is stored in your browser (local storage, not a cookie).', 'screenroom' ) : '',
			$banner ? __( 'Whether a video may load follows your choice in our cookie banner.', 'screenroom' ) : '',
			__( 'Only when you click play is the video loaded from youtube-nocookie.com (privacy-enhanced mode). Data such as your IP address is then transferred to Google, possibly also to the USA.', 'screenroom' ),
		);
		/**
		 * Sentences of the suggested privacy policy text, before the legal basis (Pro adds the course mode).
		 *
		 * @param string[] $policy  Sentences; empty ones are left out.
		 * @param array    $privacy The privacy settings.
		 */
		$policy   = (array) apply_filters( 'devenzi_video_policy_sentences', $policy, $p );
		$policy[] = __( 'Legal basis: your consent (Art. 6(1)(a) GDPR) or our legitimate interest in an appealing presentation (Art. 6(1)(f) GDPR). More: https://policies.google.com/privacy', 'screenroom' );
		$policy   = implode( ' ', array_filter( $policy ) );
		$flow     = array(
			array( 'server', __( 'Page opens', 'screenroom' ), __( 'Only your server', 'screenroom' ) ),
			array( 'cursor', __( 'Click on play', 'screenroom' ), __( 'Optionally with a consent notice', 'screenroom' ) ),
			array( 'play', __( 'Video plays', 'screenroom' ), __( 'Privacy-enhanced mode', 'screenroom' ) ),
		);
		$covers   = array(
			__( 'Provider and address', 'screenroom' ),
			__( 'Where thumbnails come from', 'screenroom' ),
			__( 'Privacy-enhanced mode', 'screenroom' ),
			__( 'Legal basis (GDPR)', 'screenroom' ),
		);
		?>
		<div class="vsfya-privacy">
			<form method="post" action="options.php" data-vsfy-autosave="privacy">
				<?php settings_fields( 'devenzi_video_privacy' ); ?>

				<section class="vsfya-card vsfya-block" id="vsfya-privacy-flow">
					<h3 class="vsfya-block-h"><?php esc_html_e( 'How the data flows', 'screenroom' ); ?></h3>
					<ol class="vsfya-flow">
						<?php foreach ( $flow as $step ) : ?>
							<li><span class="vsfya-flow-ic"><?php self::the_icon( $step[0] ); ?></span><strong><?php echo esc_html( $step[1] ); ?></strong><?php echo esc_html( $step[2] ); ?></li>
						<?php endforeach; ?>
					</ol>
				</section>

				<section class="vsfya-card vsfya-block" id="vsfya-privacy-settings">
					<h3 class="vsfya-block-h"><?php esc_html_e( 'Settings', 'screenroom' ); ?></h3>
					<?php
					self::toggle( $opt . '[local_thumbs]', $p['local_thumbs'], __( 'Serve thumbnails from this website (recommended)', 'screenroom' ), __( 'No connection to Google before the click.', 'screenroom' ), 'image' );
					?>
					<div class="vsfya-setting">
						<span class="vsfya-set-ic"><?php self::the_icon( 'lock' ); ?></span>
						<div class="vsfya-setting-body">
							<div class="vsfya-setting-head">
								<span class="vsfya-toggle-text"><strong><?php esc_html_e( 'Before playing', 'screenroom' ); ?></strong><span><?php esc_html_e( 'Ask visitors before YouTube loads?', 'screenroom' ); ?></span></span>
								<?php
								self::segmented(
									$opt . '[consent]',
									array(
										'off' => __( 'Play right away', 'screenroom' ),
										'ask' => __( 'Ask first', 'screenroom' ),
									),
									$p['consent'],
									__( 'Before playing', 'screenroom' )
								);
								?>
							</div>
							<div class="vsfya-setting-more" data-vsfy-show-if="<?php echo esc_attr( $opt ); ?>[consent]=ask">
								<label class="vsfya-label" for="vsfy-consent-text"><?php esc_html_e( 'Notice text', 'screenroom' ); ?></label>
								<textarea id="vsfy-consent-text" class="vsfya-input" rows="2" name="<?php echo esc_attr( $opt ); ?>[consent_text]" placeholder="<?php echo esc_attr( Devenzi_Video_Settings::default_consent_text() ); ?>"><?php echo esc_textarea( $p['consent_text'] ); ?></textarea>
								<?php self::toggle( $opt . '[consent_remember]', $p['consent_remember'], __( 'Offer “Always play YouTube videos”', 'screenroom' ), __( 'Remembered in the visitor’s browser, no cookie.', 'screenroom' ) ); ?>
							</div>
						</div>
					</div>
					<?php
					$found = Devenzi_Video_Settings::cookie_banner();
					self::toggle(
						$opt . '[consent_banner]',
						$p['consent_banner'],
						__( 'Follow the cookie banner', 'screenroom' ),
						( $found
							/* translators: %s: name of the cookie banner plugin, e.g. Complianz. */
							? sprintf( __( '%s is active on this site.', 'screenroom' ), $found )
							: __( 'Works with Borlabs Cookie, Complianz, Real Cookie Banner, CookieYes, Cookiebot, Usercentrics and Klaro.', 'screenroom' )
						) . ' ' . __( 'If YouTube is allowed there, videos play without asking again; if not, visitors are asked first – also when “Play right away” is set.', 'screenroom' ),
						'shield'
					);
					?>
				</section>

				<p class="vsfya-hint vsfya-autosave-hint"><?php esc_html_e( 'Every change is saved right away.', 'screenroom' ); ?></p>
			</form>

			<aside>
				<section class="vsfya-card vsfya-block vsfya-score">
					<div class="vsfya-ring" style="--p:<?php echo esc_attr( $level[2] ); ?>"><span><?php echo esc_html( $level[0] ); ?></span></div>
					<h3><?php esc_html_e( 'Privacy check', 'screenroom' ); ?></h3>
					<p><?php echo esc_html( $level[1] ); ?></p>
					<ul class="vsfya-checks">
						<li class="<?php echo $p['local_thumbs'] ? 'is-ok' : 'is-warn'; ?>"><?php self::the_icon( $p['local_thumbs'] ? 'check' : 'warn' ); ?><?php echo $p['local_thumbs'] ? esc_html__( 'Thumbnails come from your server', 'screenroom' ) : esc_html__( 'Thumbnails come from YouTube', 'screenroom' ); ?></li>
						<li class="is-ok"><?php self::the_icon( 'check' ); ?><?php esc_html_e( 'Videos play in privacy-enhanced mode', 'screenroom' ); ?></li>
						<?php if ( $banner ) : ?>
							<li class="is-ok">
								<?php
								self::the_icon( 'check' );
								/* translators: %s: name of the cookie banner plugin. */
								echo esc_html( sprintf( __( 'Your cookie banner (%s) decides about YouTube', 'screenroom' ), $banner ) );
								?>
							</li>
						<?php else : ?>
							<li class="<?php echo $asked ? 'is-ok' : 'is-warn'; ?>"><?php self::the_icon( $asked ? 'check' : 'warn' ); ?><?php echo $asked ? esc_html__( 'Visitors are asked before playing', 'screenroom' ) : esc_html__( 'Visitors are not asked before playing', 'screenroom' ); ?></li>
						<?php endif; ?>
						<li class="is-warn"><?php self::the_icon( 'warn' ); ?><?php esc_html_e( 'Mention YouTube in your privacy policy', 'screenroom' ); ?></li>
					</ul>
				</section>
				<section class="vsfya-card vsfya-block" id="vsfya-privacy-policy">
					<div class="vsfya-policy-h">
						<span class="vsfya-set-ic"><?php self::the_icon( 'doc' ); ?></span>
						<div>
							<h3><?php esc_html_e( 'Text for your privacy policy', 'screenroom' ); ?></h3>
							<p><?php esc_html_e( 'Ready to paste, matches your settings.', 'screenroom' ); ?></p>
						</div>
					</div>
					<ul class="vsfya-checks vsfya-checks--compact">
						<?php foreach ( $covers as $cover ) : ?>
							<li class="is-ok"><?php self::the_icon( 'check' ); ?><?php echo esc_html( $cover ); ?></li>
						<?php endforeach; ?>
					</ul>
					<?php self::copy_button( $policy, __( 'Copy text', 'screenroom' ), 'vsfya-btn--primary vsfya-btn--block' ); ?>
					<details class="vsfya-more">
						<summary><?php esc_html_e( 'Show text', 'screenroom' ); ?></summary>
						<p class="vsfya-policy-text"><?php echo esc_html( $policy ); ?></p>
					</details>
					<p class="vsfya-hint"><?php esc_html_e( 'A suggestion, not legal advice. Please check it for your website.', 'screenroom' ); ?></p>
				</section>
			</aside>
		</div>
		<?php
	}
}
