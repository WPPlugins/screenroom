<?php
/**
 * Admin: the tab "Settings" – how often YouTube is asked, what new galleries start with, who may edit, moving
 * galleries to another site, what happens on deleting, and each person's own settings.
 * Part of Devenzi_Video_Admin – a trait, so the methods keep calling each other with self::.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the tab "Settings", export and import.
 */
trait Devenzi_Video_Admin_Settings {

	/**
	 * Tab "Settings". The look of the galleries is under "Design", what is loaded from YouTube under "Privacy".
	 */
	private static function tab_settings() {
		if ( ! current_user_can( self::CAP ) ) {
			// Editors who may edit galleries see only their own settings.
			echo '<div class="vsfya-settings-page">';
			self::prefs_card();
			echo '</div>';
			return;
		}
		$s       = Devenzi_Video_Settings::general();
		$opt     = Devenzi_Video_Settings::OPT_GENERAL;
		$last    = (int) get_option( 'devenzi_video_last_refresh', 0 );
		$next    = wp_next_scheduled( Devenzi_Video_Plugin::CRON );
		$layouts = self::admin_layouts();
		$refresh = wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'devenzi_video_refresh',
					'back'   => 'settings',
				),
				admin_url( 'admin-post.php' )
			),
			'devenzi_video_refresh'
		);
		?>
		<div class="vsfya-settings-grid">
			<form class="vsfya-settings-col" method="post" action="options.php" data-vsfy-autosave="general">
				<?php settings_fields( 'devenzi_video_general' ); ?>

				<section class="vsfya-card vsfya-block" id="vsfya-set-refresh">
					<?php self::settings_head( 'refresh', __( 'Updates from YouTube', 'screenroom' ), __( 'New videos of a channel or playlist appear in the galleries by then at the latest.', 'screenroom' ) ); ?>
					<?php
					self::segmented(
						$opt . '[refresh]',
						array(
							'hourly'     => __( 'Every hour', 'screenroom' ),
							'twicedaily' => __( 'Twice a day', 'screenroom' ),
							'daily'      => __( 'Once a day', 'screenroom' ),
						),
						$s['refresh'],
						__( 'Updates from YouTube', 'screenroom' )
					);
					?>
					<div class="vsfya-set-status">
						<span>
							<?php self::the_icon( 'check' ); ?>
							<?php
							echo esc_html(
								$last
									/* translators: %s: time span, e.g. "5 mins". */
									? sprintf( __( 'Last update %s ago', 'screenroom' ), human_time_diff( $last ) )
									: __( 'Not updated yet', 'screenroom' )
							);
							if ( $next ) {
								/* translators: %s: time span, e.g. "55 mins". */
								echo ' · ' . esc_html( sprintf( __( 'next in %s', 'screenroom' ), human_time_diff( $next ) ) );
							}
							?>
						</span>
						<a class="vsfya-btn vsfya-btn--sm" href="<?php echo esc_url( $refresh ); ?>" data-vsfy-busy><?php self::the_icon( 'refresh' ); ?><?php esc_html_e( 'Refresh now', 'screenroom' ); ?></a>
					</div>
				</section>

				<section class="vsfya-card vsfya-block" id="vsfya-set-new">
					<?php self::settings_head( 'plus', __( 'New galleries start with', 'screenroom' ), __( 'Saves a few clicks when your galleries look alike. Each gallery can change it.', 'screenroom' ) ); ?>
					<div class="vsfya-set-layouts" role="radiogroup" aria-label="<?php esc_attr_e( 'Layout', 'screenroom' ); ?>">
						<?php foreach ( $layouts as $key => $info ) : ?>
							<label>
								<input type="radio" name="<?php echo esc_attr( $opt ); ?>[new_layout]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $s['new_layout'], $key ); ?>>
								<span><?php self::the_icon( self::layout_icon( $key ) ); ?><?php echo esc_html( is_array( $info ) ? $info[0] : $info ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
					<div class="vsfya-row">
						<span class="vsfya-row-label"><?php self::the_icon( 'slides' ); ?><?php esc_html_e( 'Number of videos', 'screenroom' ); ?></span>
						<span class="vsfya-stepper">
							<button type="button" data-vsfy-step="-1" aria-label="<?php esc_attr_e( 'Fewer', 'screenroom' ); ?>">−</button>
							<input type="number" min="1" max="<?php echo esc_attr( self::editor_max_count() ); ?>" name="<?php echo esc_attr( $opt ); ?>[new_count]" value="<?php echo esc_attr( min( self::editor_max_count(), (int) $s['new_count'] ) ); ?>" aria-label="<?php esc_attr_e( 'Number of videos', 'screenroom' ); ?>">
							<button type="button" data-vsfy-step="1" aria-label="<?php esc_attr_e( 'More', 'screenroom' ); ?>">+</button>
						</span>
					</div>
					<div class="vsfya-setting">
						<span class="vsfya-set-ic"><?php self::the_icon( 'cursor' ); ?></span>
						<div class="vsfya-setting-body">
							<div class="vsfya-setting-head">
								<span class="vsfya-toggle-text"><strong><?php esc_html_e( 'On click', 'screenroom' ); ?></strong></span>
								<?php
								self::segmented(
									$opt . '[new_open]',
									array(
										'inline'   => __( 'Play in place', 'screenroom' ),
										'stage'    => __( 'Large in the row', 'screenroom' ),
										'lightbox' => __( 'Lightbox', 'screenroom' ),
									),
									$s['new_open'],
									__( 'On click', 'screenroom' )
								);
								?>
							</div>
						</div>
					</div>
					<?php
					self::toggle( $opt . '[new_title]', $s['new_title'], __( 'Show titles', 'screenroom' ), '', 'type' );
					self::toggle( $opt . '[new_date]', $s['new_date'], __( 'Show dates', 'screenroom' ), '', 'date' );
					?>
				</section>

				<section class="vsfya-card vsfya-block">
					<?php self::settings_head( 'user', __( 'Who may edit galleries', 'screenroom' ), __( 'Design, privacy and these settings stay with administrators.', 'screenroom' ) ); ?>
					<?php
					self::segmented(
						$opt . '[editors]',
						array(
							'0' => __( 'Administrators', 'screenroom' ),
							'1' => __( 'Administrators and editors', 'screenroom' ),
						),
						(string) $s['editors'],
						__( 'Who may edit galleries', 'screenroom' )
					);
					?>
				</section>

				<section class="vsfya-card vsfya-block">
					<?php self::settings_head( 'trash', __( 'When the plugin is deleted', 'screenroom' ), '' ); ?>
					<?php self::toggle( $opt . '[remove]', $s['remove'], __( 'Remove all galleries and settings', 'screenroom' ), __( 'Off: deleting the plugin keeps your galleries and settings – for example to switch to Pro. On: deleting it removes the galleries, all settings, the statistics and the stored thumbnails for good.', 'screenroom' ) ); ?>
				</section>
				<p class="vsfya-hint vsfya-autosave-hint"><?php esc_html_e( 'Every change is saved right away.', 'screenroom' ); ?></p>
			</form>

			<div class="vsfya-settings-col">
				<section class="vsfya-card vsfya-block" id="vsfya-set-move" data-vsfy-move data-slugs="<?php echo esc_attr( wp_json_encode( array_keys( Devenzi_Video_Settings::galleries() ) ) ); ?>">
					<?php self::settings_head( 'layers', __( 'Move to another website', 'screenroom' ), __( 'For example from your test site to the live site: the galleries and the design in one file.', 'screenroom' ) ); ?>
					<div class="vsfya-move">
						<a class="vsfya-btn" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=devenzi_video_export' ), 'devenzi_video_export' ) ); ?>"><?php self::the_icon( 'up' ); ?><?php esc_html_e( 'Export', 'screenroom' ); ?></a>
						<label class="vsfya-btn vsfya-move-file"><?php self::the_icon( 'doc' ); ?><?php esc_html_e( 'Import a file…', 'screenroom' ); ?><input type="file" accept=".json,application/json" data-vsfy-import-file></label>
					</div>
					<div class="vsfya-import" data-vsfy-import hidden>
						<p data-vsfy-import-text></p>
						<label class="vsfya-ask-check"><input type="checkbox" data-vsfy-import-design checked> <span><?php esc_html_e( 'Take over the design too', 'screenroom' ); ?></span></label>
						<div class="vsfya-ask-btns">
							<button type="button" class="vsfya-btn vsfya-btn--sm" data-vsfy-import-cancel><?php esc_html_e( 'Cancel', 'screenroom' ); ?></button>
							<button type="button" class="vsfya-btn vsfya-btn--sm vsfya-btn--primary" data-vsfy-import-go><?php esc_html_e( 'Import', 'screenroom' ); ?></button>
						</div>
					</div>
					<noscript><p class="vsfya-hint"><?php esc_html_e( 'Importing needs JavaScript.', 'screenroom' ); ?></p></noscript>
				</section>
				<?php self::prefs_card(); ?>
			</div>
		</div>
		<?php
	}

	/**
	 * The head of a settings card: icon, title, one line.
	 *
	 * @param string $icon  Icon.
	 * @param string $title Title.
	 * @param string $text  One line below (may be empty).
	 */
	private static function settings_head( $icon, $title, $text ) {
		?>
		<div class="vsfya-policy-h">
			<span class="vsfya-set-ic"><?php self::the_icon( $icon ); ?></span>
			<div>
				<h3 class="vsfya-block-h"><?php echo esc_html( $title ); ?></h3>
				<?php if ( '' !== $text ) : ?>
					<p class="vsfya-hint"><?php echo esc_html( $text ); ?></p>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * "Your settings": what each person sets for themselves (stored per user, saved right away).
	 */
	private static function prefs_card() {
		?>
		<section class="vsfya-card vsfya-block">
			<?php self::settings_head( 'user', __( 'Your settings', 'screenroom' ), __( 'Only for you – other people with access keep their own.', 'screenroom' ) ); ?>
			<form method="post" action="#" data-vsfy-autosave="prefs">
				<?php self::toggle( 'devenzi_video_prefs[confirm_delete]', self::confirm_delete(), __( 'Ask before deleting a gallery', 'screenroom' ), __( 'A short question with “Don’t ask again”. A deleted gallery can be brought back for an hour either way.', 'screenroom' ), 'trash' ); ?>
			</form>
		</section>
		<?php
	}

	/**
	 * Export: the galleries and the design as a JSON file.
	 */
	public static function export() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'screenroom' ) );
		}
		check_admin_referer( 'devenzi_video_export' );
		$galleries = array();
		foreach ( Devenzi_Video_Settings::galleries() as $slug => $g ) {
			unset( $g['slug'], $g['modified'] );
			$galleries[ $slug ] = $g;
		}
		nocache_headers();
		header( 'Content-Type: application/json; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="video-slider-' . gmdate( 'Y-m-d' ) . '.json"' );
		echo wp_json_encode(
			array(
				'plugin'     => 'screenroom',
				'version'    => DEVENZI_VIDEO_VERSION,
				'galleries'  => $galleries,
				'appearance' => Devenzi_Video_Settings::appearance(),
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
		exit;
	}

	/**
	 * REST: imports an exported file. Galleries with the same shortcode are replaced, others are added.
	 *
	 * @param WP_REST_Request $request Request (data: the file's text, design: also take the design).
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_import( WP_REST_Request $request ) {
		$data = json_decode( (string) $request->get_param( 'data' ), true );
		if ( ! is_array( $data ) || ! in_array( isset( $data['plugin'] ) ? $data['plugin'] : '', array( 'screenroom', 'video-slider-for-youtube' ), true ) || ! isset( $data['galleries'] ) || ! is_array( $data['galleries'] ) ) {
			return new WP_Error( 'devenzi_video_import', __( 'This is not an export of Screenroom.', 'screenroom' ), array( 'status' => 400 ) );
		}
		$have     = Devenzi_Video_Settings::galleries();
		$added    = 0;
		$replaced = 0;
		foreach ( $data['galleries'] as $slug => $raw ) {
			$slug = sanitize_key( (string) $slug );
			if ( '' === $slug || ! is_array( $raw ) ) {
				continue;
			}
			$raw = map_deep( $raw, 'sanitize_textarea_field' );
			$g   = Devenzi_Video_Settings::sanitize_gallery( $raw, array() );
			// Resolved IDs come along, so the import needs no lookups on YouTube.
			if ( isset( $raw['channel_id'] ) && preg_match( '~^UC[A-Za-z0-9_-]{22}$~', $raw['channel_id'] ) ) {
				$g['channel_id'] = $raw['channel_id'];
			}
			$resolved = Devenzi_Video_Sources::resolve( $g );
			$g        = is_wp_error( $resolved ) ? $g : $resolved;
			if ( isset( $have[ $slug ] ) ) {
				++$replaced;
			} else {
				++$added;
			}
			Devenzi_Video_Settings::save_gallery( $slug, $g );
		}
		if ( $request->get_param( 'design' ) && isset( $data['appearance'] ) && is_array( $data['appearance'] ) ) {
			update_option( Devenzi_Video_Settings::OPT_APPEARANCE, Devenzi_Video_Settings::sanitize_appearance( $data['appearance'] ) );
		}
		Devenzi_Video_Plugin::refresh_now();
		return rest_ensure_response(
			array(
				'added'    => $added,
				'replaced' => $replaced,
			)
		);
	}
}
