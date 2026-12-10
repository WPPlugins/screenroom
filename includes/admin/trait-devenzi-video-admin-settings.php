<?php
/**
 * Admin: the "Settings" tab, export and import.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the "Settings" tab, export and import.
 */
trait Devenzi_Video_Admin_Settings {

	/**
	 * Renders the "Settings" tab.
	 */
	private static function tab_settings() {
		if ( ! current_user_can( self::CAP ) ) {
			// Gallery editors without the admin capability only get their own prefs.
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

				<section class="vsfya-card vsfya-block" id="vsfya-set-refresh" data-devenzi-helfer-ort="screenroom/einstellungen.aktualisierung">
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
					<?php self::settings_head( 'plus', __( 'New galleries start with', 'screenroom' ), __( 'Only for galleries you create from now on: your existing galleries and the design stay as they are. Saves a few clicks when your galleries look alike.', 'screenroom' ) ); ?>
					<?php self::more_open( __( 'Change: layout, number of videos, click, titles and dates', 'screenroom' ) ); ?>
					<div class="vsfya-set-layouts" id="vsfya-set-new-first" role="radiogroup" aria-label="<?php esc_attr_e( 'Layout', 'screenroom' ); ?>">
						<?php foreach ( $layouts as $key => $info ) : ?>
							<label>
								<input type="radio" name="<?php echo esc_attr( $opt ); ?>[new_layout]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $s['new_layout'], $key ); ?>>
								<span><?php self::the_icon( self::layout_icon( $key ) ); ?><?php self::the_label( is_array( $info ) ? $info[0] : $info ); ?></span>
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
					self::more_close();
					?>
				</section>

				<section class="vsfya-card vsfya-block" data-devenzi-helfer-ort="screenroom/einstellungen.rechte">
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

				<section class="vsfya-card vsfya-block" data-devenzi-helfer-ort="screenroom/einstellungen.entfernen">
					<?php self::settings_head( 'trash', __( 'When the plugin is deleted', 'screenroom' ), '' ); ?>
					<?php self::toggle( $opt . '[remove]', $s['remove'], __( 'Remove all galleries and settings', 'screenroom' ), __( 'Off: deleting the plugin keeps your galleries and settings – for example to switch to Pro. On: deleting it removes the galleries, all settings, the statistics and the stored thumbnails for good.', 'screenroom' ) ); ?>
				</section>
				<p class="vsfya-hint vsfya-autosave-hint"><?php esc_html_e( 'Every change is saved right away.', 'screenroom' ); ?></p>
			</form>

			<div class="vsfya-settings-col">
				<?php self::import_card(); ?>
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
	 * Renders a settings card header.
	 *
	 * @param string $icon  Icon.
	 * @param string $title Title.
	 * @param string $text  Subtitle, may be empty.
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
	 * Renders the per-user preferences card.
	 */
	private static function prefs_card() {
		?>
		<section class="vsfya-card vsfya-block">
			<?php self::settings_head( 'user', __( 'Your settings', 'screenroom' ), __( 'Only for you – other people with access keep their own.', 'screenroom' ) ); ?>
			<form method="post" action="#" data-vsfy-autosave="prefs">
				<?php // Marks a save of this whole form: the delete question alone sends only confirm_delete. ?>
				<input type="hidden" name="devenzi_video_prefs[form]" value="1">
				<?php self::toggle( 'devenzi_video_prefs[confirm_delete]', self::confirm_delete(), __( 'Ask before deleting a gallery', 'screenroom' ), __( 'A short question with “Don’t ask again”. A deleted gallery can be brought back for 30 days either way.', 'screenroom' ), 'trash' ); ?>
				<?php self::toggle( 'devenzi_video_prefs[all_options]', self::all_options(), __( 'Show every design option', 'screenroom' ), __( 'Off: rarely changed settings such as corners or the play icon wait under “More …”. On: everything is open at once.', 'screenroom' ), 'list' ); ?>
			</form>
		</section>
		<?php
	}

	/**
	 * "Move in from another plugin": what Devenzi_Video_Import found on this site, to tick and import. The card
	 * only shows where another YouTube plugin left something, or right after an import.
	 */
	private static function import_card() {
		$found = Devenzi_Video_Import::all_found();
		$key   = 'devenzi_video_imported_' . get_current_user_id();
		$done  = get_transient( $key );
		delete_transient( $key );
		if ( ! $found && ! is_array( $done ) ) {
			return;
		}
		$layouts = self::admin_layouts() + self::pro_layouts();
		$kinds   = array(
			'channel'  => __( 'Channel', 'screenroom' ),
			'playlist' => __( 'Playlist', 'screenroom' ),
			'manual'   => __( 'Own selection', 'screenroom' ),
		);
		// Without a YouTube API key a channel or playlist brings its 15 newest videos.
		$cap = self::editor_max_count();
		?>
		<section class="vsfya-card vsfya-block" id="vsfya-set-import" data-devenzi-helfer-ort="screenroom/umzug">
			<?php self::settings_head( 'layers', __( 'Move in from another plugin', 'screenroom' ), __( 'Screenroom found YouTube galleries of another plugin on this site. Bring them over with one click – nothing in the other plugin changes.', 'screenroom' ) ); ?>
			<?php if ( is_array( $done ) ) : ?>
				<div class="vsfya-found vsfya-imp-done">
					<?php self::the_icon( 'check' ); ?>
					<div>
						<strong>
							<?php
							$n = count( (array) $done['slugs'] );
							/* translators: %d: number of galleries. */
							echo esc_html( $n ? sprintf( _n( '%d gallery made.', '%d galleries made.', $n, 'screenroom' ), $n ) : ( ! empty( $done['taken'] ) ? __( 'Noted: Screenroom takes over once the other plugin is deactivated.', 'screenroom' ) : __( 'Nothing new to import.', 'screenroom' ) ) );
							?>
						</strong>
						<?php foreach ( (array) $done['slugs'] as $slug ) : ?>
							<?php $made = Devenzi_Video_Settings::gallery( $slug ); ?>
							<?php if ( $made ) : ?>
								<a href="<?php echo esc_url( self::studio_url( $slug ) ); ?>"><?php echo esc_html( $made['name'] ); ?></a>
							<?php endif; ?>
						<?php endforeach; ?>
					</div>
				</div>
			<?php endif; ?>
			<?php foreach ( $found as $plugin => $data ) : ?>
				<?php
				$open = array_filter(
					$data['items'],
					static function ( $item ) {
						return $item['ok'] && '' === $item['slug'];
					}
				);
				// Single videos need no gallery, only the word that Screenroom may answer for them later.
				$marked = ! empty( Devenzi_Video_Import::imported()[ $plugin ] );
				$take   = ! $open && ! $marked && ! empty( $data['singles'] );
				?>
				<form class="vsfya-imp" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
					<input type="hidden" name="action" value="devenzi_video_import_plugin">
					<input type="hidden" name="source" value="<?php echo esc_attr( $plugin ); ?>">
					<?php wp_nonce_field( 'devenzi_video_import_plugin' ); ?>
					<h4 class="vsfya-imp-h"><?php echo esc_html( $data['name'] ); ?></h4>
					<ul class="vsfya-imp-list">
						<?php foreach ( $data['items'] as $item ) : ?>
							<?php
							$todo = $item['ok'] && '' === $item['slug'];
							$what = array();
							if ( $item['ok'] ) {
								$what[] = ( isset( $kinds[ $item['source'] ] ) ? $kinds[ $item['source'] ] : $item['source'] ) . ( is_string( $item['value'] ) && '' !== $item['value'] ? ' ' . $item['value'] : '' );
								$what[] = isset( $layouts[ $item['layout'] ] ) ? ( is_array( $layouts[ $item['layout'] ] ) ? $layouts[ $item['layout'] ][0] : $layouts[ $item['layout'] ] ) : $item['layout'];
								$count  = 'manual' === $item['source'] ? count( (array) $item['value'] ) : (int) $item['count'];
								/* translators: %d: number of videos. */
								$what[] = sprintf( _n( '%d video', '%d videos', $count, 'screenroom' ), $count );
							}
							?>
							<li class="<?php echo $todo ? '' : ( $item['slug'] ? 'is-done' : 'is-off' ); ?>">
								<label>
									<input type="checkbox" name="items[]" value="<?php echo esc_attr( $item['id'] ); ?>" <?php checked( $todo ); ?> <?php disabled( ! $todo ); ?>>
									<span class="vsfya-imp-text">
										<strong><?php echo esc_html( $item['name'] ); ?></strong>
										<?php if ( $what ) : ?>
											<small><?php echo esc_html( implode( ' · ', $what ) ); ?></small>
										<?php endif; ?>
										<?php if ( ! $item['ok'] ) : ?>
											<small><?php echo esc_html( $item['why'] ); ?></small>
										<?php elseif ( 'manual' !== $item['source'] && (int) $item['count'] > $cap ) : ?>
											<?php /* translators: %d: number of videos. */ ?>
											<small><?php echo esc_html( sprintf( __( 'Screenroom shows the %d newest of them – more need a YouTube API key (Pro).', 'screenroom' ), $cap ) ); ?></small>
										<?php endif; ?>
										<?php if ( $item['ok'] && ! empty( $item['more'] ) ) : ?>
											<small><?php esc_html_e( 'This feed shows several channels; Screenroom takes the first one.', 'screenroom' ); ?></small>
										<?php endif; ?>
									</span>
								</label>
								<?php if ( $item['slug'] ) : ?>
									<a class="vsfya-chip vsfya-chip--ok" href="<?php echo esc_url( self::studio_url( $item['slug'] ) ); ?>"><?php self::the_icon( 'check' ); ?><?php esc_html_e( 'Imported – open', 'screenroom' ); ?></a>
								<?php endif; ?>
							</li>
						<?php endforeach; ?>
					</ul>
					<?php if ( ! empty( $data['singles'] ) && $take ) : ?>
						<?php /* translators: 1: number of single videos, 2: name of the other plugin. */ ?>
						<p class="vsfya-hint"><?php echo esc_html( sprintf( _n( '%1$d single video needs no gallery. Screenroom can show it in its place once you deactivate %2$s.', '%1$d single videos need no gallery. Screenroom can show them in their place once you deactivate %2$s.', (int) $data['singles'], 'screenroom' ), (int) $data['singles'], $data['name'] ) ); ?></p>
					<?php elseif ( ! empty( $data['singles'] ) ) : ?>
						<?php /* translators: 1: number of shortcodes, 2: name of the other plugin. */ ?>
						<p class="vsfya-hint"><?php echo esc_html( sprintf( _n( '%1$d shortcode with a single video stays as it is. Once you deactivate %2$s, Screenroom shows that video in its place.', '%1$d shortcodes with a single video stay as they are. Once you deactivate %2$s, Screenroom shows those videos in their place.', (int) $data['singles'], 'screenroom' ), (int) $data['singles'], $data['name'] ) ); ?></p>
					<?php endif; ?>
					<?php if ( $data['items'] ) : ?>
						<?php /* translators: %s: name of the other plugin. */ ?>
						<p class="vsfya-hint"><?php echo esc_html( sprintf( __( 'Your pages need no change: once you deactivate %s, Screenroom answers its shortcodes and blocks with the imported galleries.', 'screenroom' ), $data['name'] ) ); ?></p>
					<?php endif; ?>
					<?php if ( $open ) : ?>
						<button type="submit" class="vsfya-btn vsfya-btn--primary"><?php self::the_icon( 'plus' ); ?><?php esc_html_e( 'Import the selected', 'screenroom' ); ?></button>
					<?php elseif ( $take ) : ?>
						<button type="submit" class="vsfya-btn vsfya-btn--primary"><?php self::the_icon( 'check' ); ?><?php esc_html_e( 'Let Screenroom take over', 'screenroom' ); ?></button>
					<?php endif; ?>
				</form>
			<?php endforeach; ?>
		</section>
		<?php
	}

	/**
	 * Makes galleries of what another plugin has set up (the card "Move in from another plugin").
	 */
	public static function import_plugin() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'screenroom' ) );
		}
		check_admin_referer( 'devenzi_video_import_plugin' );
		$source = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '';
		$items  = isset( $_POST['items'] ) && is_array( $_POST['items'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['items'] ) ) : array();
		$made   = $items ? Devenzi_Video_Import::run( $source, $items ) : array();
		// Nothing to make a gallery of, but single videos on the pages: Screenroom may answer for them later.
		$found = Devenzi_Video_Import::all_found();
		$taken = ! $made && ! empty( $found[ $source ]['singles'] ) && empty( Devenzi_Video_Import::imported()[ $source ] );
		if ( $taken ) {
			Devenzi_Video_Import::take_over( $source );
		}
		// The other plugin's shortcodes now stand for these galleries: "Used on" is built anew.
		delete_option( self::USAGE_KEY );
		set_transient(
			'devenzi_video_imported_' . get_current_user_id(),
			array(
				'slugs' => array_values( $made ),
				'taken' => $taken,
			),
			MINUTE_IN_SECONDS
		);
		wp_safe_redirect( self::url( 'settings' ) . '#vsfya-set-import' );
		exit;
	}

	/**
	 * Sends galleries and design as a JSON download.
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
				// The video list of a channel or playlist gallery is meant: its single videos (see import).
				'singles'    => 1,
				'galleries'  => $galleries,
				'appearance' => Devenzi_Video_Settings::appearance(),
			),
			JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
		);
		exit;
	}

	/**
	 * REST: imports an export file; galleries with an existing slug are replaced.
	 *
	 * @param WP_REST_Request $request Request with "data" (file contents) and "design" (import the design too).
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
			$raw = map_deep( $raw, array( 'Devenzi_Video_Settings', 'area' ) );
			$g   = Devenzi_Video_Settings::sanitize_gallery( $raw, array() );
			// An export from before single videos: the list of a channel or playlist gallery was an unseen leftover.
			if ( empty( $data['singles'] ) && 'manual' !== $g['source'] ) {
				$g['videos'] = array();
				$g['starts'] = array();
			}
			// The export lists video IDs; their start times ("t=") come along separately.
			if ( isset( $raw['starts'] ) && is_array( $raw['starts'] ) ) {
				foreach ( $raw['starts'] as $id => $sec ) {
					if ( in_array( $id, (array) $g['videos'], true ) && absint( $sec ) > 0 ) {
						$g['starts'][ $id ] = absint( $sec );
					}
				}
			}
			// Keep the resolved channel ID to skip a YouTube lookup.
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
