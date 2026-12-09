<?php
/**
 * Admin: the galleries tab and the studio editor panels.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the galleries tab and the studio editor panels.
 */
trait Devenzi_Video_Admin_Galleries {

	/**
	 * Gallery list or editor.
	 */
	private static function tab_galleries() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only navigation parameter.
		$edit = isset( $_GET['gallery'] ) ? Devenzi_Video_Settings::resolve( sanitize_key( wp_unslash( $_GET['gallery'] ) ) ) : null;

		// Fallback for old edit links; studio_route() normally redirects them.
		if ( null !== $edit ) {
			echo '<p><a class="vsfya-btn vsfya-btn--primary" href="' . esc_url( self::studio_url( $edit ) ) . '">' . esc_html__( 'Open in the studio', 'screenroom' ) . '</a></p>';
			return;
		}

		$galleries = Devenzi_Video_Settings::galleries();
		$usage     = self::usage();
		$layouts   = self::admin_layouts();
		?>
		<div class="vsfya-galleries" id="vsfya-galleries">
			<?php
			$status = Devenzi_Video_Feed::status();
			foreach ( $galleries as $slug => $g ) {
				self::the_gallery_card( $slug, $g, $usage, $layouts, $status );
			}
			?>
			<a class="vsfya-card vsfya-gal vsfya-gal-new" href="<?php echo esc_url( self::studio_url( '' ) ); ?>">
				<span class="vsfya-gal-new-plus"><?php self::the_icon( 'plus' ); ?></span>
				<strong><?php esc_html_e( 'New gallery', 'screenroom' ); ?></strong>
				<span><?php esc_html_e( 'Takes less than a minute', 'screenroom' ); ?></span>
			</a>
		</div>

		<div class="vsfya-tip">
			<?php self::the_icon( 'bulb' ); ?>
			<p><?php esc_html_e( 'Tip: In the block editor, add the “Screenroom” block and pick a gallery – no shortcode needed.', 'screenroom' ); ?></p>
		</div>
		<?php // admin.js refreshes this slot (and the count in the head) after deleting or bringing back a gallery. ?>
		<div data-vsfy-trash-slot><?php self::trash_list(); ?></div>

		<?php
		$legacy = Devenzi_Video_Migration::legacy_shortcodes();
		if ( $legacy ) :
			?>
			<p class="vsfya-legacy">
				<?php
				printf(
					/* translators: %s: list of shortcodes. */
					esc_html__( 'Imported from an earlier plugin – these shortcodes keep working: %s', 'screenroom' ),
					'<code>[' . implode( ']</code>, <code>[', array_map( 'esc_html', array_keys( $legacy ) ) ) . ']</code>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above.
				);
				?>
			</p>
			<?php
		endif;
	}

	/**
	 * Deleted galleries with "Restore", kept for TRASH_DAYS.
	 */
	private static function trash_list() {
		$gone = Devenzi_Video_Settings::trashed();
		if ( ! $gone ) {
			return;
		}
		?>
		<details class="vsfya-trash" id="vsfya-trash">
			<summary>
				<?php
				/* translators: %d: number of galleries */
				echo esc_html( sprintf( __( 'Recently deleted (%d)', 'screenroom' ), count( $gone ) ) );
				?>
			</summary>
			<p class="description">
				<?php
				/* translators: %d: number of days */
				echo esc_html( sprintf( __( 'Deleted galleries stay here for %d days, then they are gone for good.', 'screenroom' ), Devenzi_Video_Settings::TRASH_DAYS ) );
				?>
			</p>
			<ul>
				<?php foreach ( $gone as $slug => $t ) : ?>
					<li>
						<span>
							<b><?php echo esc_html( '' !== (string) ( $t['gallery']['name'] ?? '' ) ? $t['gallery']['name'] : $slug ); ?></b>
							<?php
							/* translators: %s: time since, e.g. "2 hours" */
							echo '<small>' . esc_html( sprintf( __( 'deleted %s ago', 'screenroom' ), human_time_diff( (int) $t['deleted'] ) ) ) . '</small>';
							?>
						</span>
						<button type="button" class="vsfya-btn" data-vsfy-restore="<?php echo esc_attr( $slug ); ?>"><?php esc_html_e( 'Restore', 'screenroom' ); ?></button>
					</li>
				<?php endforeach; ?>
			</ul>
		</details>
		<?php
	}

	/**
	 * Renders a gallery card (used on "Galleries" and "Overview").
	 *
	 * @param string $slug    Slug.
	 * @param array  $g       Gallery.
	 * @param array  $usage   Pages per gallery (usage()).
	 * @param array  $layouts Layouts (admin_layouts()).
	 * @param array  $status  Feed states (Devenzi_Video_Feed::status()).
	 */
	private static function the_gallery_card( $slug, $g, $usage, $layouts, $status ) {
			$edit_url   = self::studio_url( $slug );
			$delete_url = wp_nonce_url(
				add_query_arg(
					array(
						'action'  => 'devenzi_video_delete_gallery',
						'gallery' => $slug,
					),
					admin_url( 'admin-post.php' )
				),
				'devenzi_video_delete_gallery_' . $slug
			);
			$shown      = Devenzi_Video_Settings::as_shown( $g ); // Resolves expired Pro sources to what the site shows.
			$items      = Devenzi_Video_Sources::items( $shown );
			$key        = Devenzi_Video_Sources::feed_key( $shown );
			$error      = $key && ! empty( $status[ $key ]['error'] ) ? $status[ $key ]['error'] : '';
			$uses       = isset( $usage[ $slug ] ) ? count( $usage[ $slug ] ) : 0;
		?>
			<?php
			$thumbs = array();
			foreach ( array_slice( (array) $items, 0, 3 ) as $item ) {
				$size  = $thumbs ? 'small' : 'large';
				$thumb = Devenzi_Video_Thumbs::url( $item['id'], $size, true );
				if ( $thumb ) {
					$thumbs[] = $thumb;
				}
			}
			$more   = is_array( $items ) ? count( $items ) - count( $thumbs ) : 0;
			$source = self::source_parts( $g );
			$mini   = self::mini_widget( $shown, $items );
			?>
			<article class="vsfya-card vsfya-gal">
				<div class="vsfya-gal-cover<?php echo $mini ? ' has-mini' : ''; ?>">
					<?php if ( $mini ) : ?>
						<div class="vsfya-gal-mini" inert><div class="vsfya-gal-mini-in" data-vsfy-mini><?php echo $mini; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped by the renderer, as on the site. ?></div></div>
					<?php elseif ( $thumbs ) : ?>
						<img class="vsfya-gal-main" src="<?php echo esc_url( $thumbs[0] ); ?>" alt="" loading="lazy">
					<?php else : ?>
						<span class="vsfya-gal-empty"><?php self::the_icon( 'play' ); ?></span>
					<?php endif; ?>
					<?php $layout = $layouts + self::pro_layouts(); // Inactive Pro layouts still need a label. ?>
					<span class="vsfya-gal-badge"><?php self::the_icon( self::layout_icon( $g['layout'] ) ); ?><?php self::the_label( isset( $layout[ $g['layout'] ] ) ? $layout[ $g['layout'] ][0] : $g['layout'] ); ?></span>
					<?php if ( ! $mini && count( $thumbs ) > 1 ) : ?>
						<span class="vsfya-gal-strip">
							<?php foreach ( array_slice( $thumbs, 1 ) as $thumb ) : ?>
								<img src="<?php echo esc_url( $thumb ); ?>" alt="" loading="lazy">
							<?php endforeach; ?>
							<?php if ( $more > 0 ) : ?>
								<span>+<?php echo esc_html( number_format_i18n( $more ) ); ?></span>
							<?php endif; ?>
						</span>
					<?php endif; ?>
					<span class="vsfya-gal-hover"><?php self::the_icon( 'edit' ); ?><?php esc_html_e( 'Edit', 'screenroom' ); ?></span>
					<a class="vsfya-gal-hit" href="<?php echo esc_url( $edit_url ); ?>" tabindex="-1" aria-hidden="true"></a>
				</div>
				<div class="vsfya-gal-body">
					<h3><a href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $g['name'] ? $g['name'] : $slug ); ?></a></h3>
					<ul class="vsfya-gal-meta">
						<li><?php self::the_icon( $source[0] ); ?><span><?php self::the_label( $source[1] ); ?>
						<?php
						if ( '' !== $source[2] ) :
							?>
							<strong><?php echo esc_html( $source[2] ); ?></strong><?php endif; ?></span></li>
						<?php if ( $uses ) : ?>
							<?php // Which pages: unfolds to the list, each page to view or to edit. ?>
							<li class="vsfya-gal-pages"><?php self::the_icon( 'doc' ); ?>
								<details>
									<?php /* translators: %d: number of pages. */ ?>
									<summary><?php echo esc_html( sprintf( _n( 'On %d page', 'On %d pages', $uses, 'screenroom' ), $uses ) ); ?></summary>
									<ul>
										<?php foreach ( $usage[ $slug ] as $page ) : ?>
											<li>
												<a href="<?php echo esc_url( (string) get_permalink( $page['id'] ) ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $page['title'] ); ?></a>
												<?php $edit = get_edit_post_link( $page['id'] ); ?>
												<?php if ( $edit ) : ?>
													<a class="vsfya-gal-pages-edit" href="<?php echo esc_url( $edit ); ?>"><?php esc_html_e( 'Edit', 'screenroom' ); ?></a>
												<?php endif; ?>
											</li>
										<?php endforeach; ?>
									</ul>
								</details>
							</li>
						<?php else : ?>
							<li><?php self::the_icon( 'doc' ); ?><span><?php esc_html_e( 'Not on any page yet', 'screenroom' ); ?></span></li>
						<?php endif; ?>
					</ul>
					<?php // The shortcode in plain sight (a visitor's "short-code ?" on leaving): what it is, a button to copy it, where it goes. ?>
					<button type="button" class="vsfya-gal-code" data-vsfy-copy="<?php echo esc_attr( self::shortcode( $slug ) ); ?>" title="<?php esc_attr_e( 'Copy the shortcode', 'screenroom' ); ?>"><code><?php echo esc_html( self::shortcode( $slug ) ); ?></code><?php self::the_icon( 'copy' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Copy the shortcode', 'screenroom' ); ?></span></button>
					<p class="vsfya-gal-code-hint"><?php echo esc_html( __( 'Paste it where the gallery should appear: a “Shortcode” block, Elementor’s “Shortcode” widget or any other page builder.', 'screenroom' ) ); ?></p>
					<div class="vsfya-gal-foot">
						<?php if ( ! Devenzi_Video_Settings::is_configured( $g ) ) : ?>
							<span class="vsfya-chip vsfya-chip--warn"><?php esc_html_e( 'Not set up yet', 'screenroom' ); ?></span>
						<?php elseif ( $error ) : ?>
							<span class="vsfya-chip vsfya-chip--warn" title="<?php echo esc_attr( $error ); ?>"><?php esc_html_e( 'Problem loading', 'screenroom' ); ?></span>
						<?php elseif ( null === $items ) : ?>
							<span class="vsfya-chip"><?php esc_html_e( 'Loading…', 'screenroom' ); ?></span>
						<?php else : ?>
							<?php /* translators: %d: number of videos. */ ?>
							<span class="vsfya-chip vsfya-chip--ok"><i class="vsfya-dot"></i><?php echo esc_html( sprintf( _n( '%d video', '%d videos', count( $items ), 'screenroom' ), count( $items ) ) ); ?></span>
						<?php endif; ?>
						<span class="vsfya-gal-actions">
							<a class="vsfya-icon-btn" href="<?php echo esc_url( $edit_url ); ?>" title="<?php esc_attr_e( 'Edit', 'screenroom' ); ?>" aria-label="<?php esc_attr_e( 'Edit', 'screenroom' ); ?>"><?php self::the_icon( 'edit' ); ?></a>
							<a class="vsfya-icon-btn" href="<?php echo esc_url( $delete_url ); ?>" data-vsfy-delete data-vsfy-name="<?php echo esc_attr( $g['name'] ? $g['name'] : $slug ); ?>" title="<?php esc_attr_e( 'Delete', 'screenroom' ); ?>" aria-label="<?php esc_attr_e( 'Delete', 'screenroom' ); ?>"><?php self::the_icon( 'trash' ); ?></a>
						</span>
					</div>
				</div>
			</article>
		<?php
	}

	/**
	 * Renders the gallery for the card preview, without autoplay. Empty when there is nothing to show.
	 *
	 * @param array      $g     Gallery.
	 * @param array|null $items Its videos (null: not loaded yet).
	 * @return string HTML.
	 */
	private static function mini_widget( $g, $items ) {
		if ( ! $items || ! Devenzi_Video_Settings::is_configured( $g ) ) {
			return '';
		}
		$a             = Devenzi_Video_Settings::appearance_for( $g );
		$a['autoplay'] = 0;
		$opts          = array(
			'preview'    => true,
			'appearance' => $a,
			'privacy'    => Devenzi_Video_Settings::privacy(),
		);
		$custom        = apply_filters( 'devenzi_video_pre_render', null, $g, $opts );
		return null !== $custom ? (string) $custom : Devenzi_Video_Render::gallery( $g, $items, $opts );
	}

	/**
	 * First-run welcome.
	 *
	 * @param string $slug  Gallery to set up first ('' for a new one).
	 * @param bool   $again Galleries already exist; word it as the next one.
	 */
	private static function welcome( $slug, $again = false ) {
		?>
		<section class="vsfya-card vsfya-hero">
			<div>
				<span class="vsfya-chip vsfya-chip--accent"><?php esc_html_e( 'Welcome', 'screenroom' ); ?></span>
				<h2><?php echo $again ? esc_html__( 'Your next video gallery – in three easy steps.', 'screenroom' ) : esc_html__( 'Your first video gallery – in three easy steps.', 'screenroom' ); ?></h2>
				<p><?php esc_html_e( 'No API key, no Google account – and a live preview for every change.', 'screenroom' ); ?></p>
				<?php // A look ahead at the three steps of the guide, not three doors: until 2.9.0 step 2 led to the Design tab and step 3 to an empty new page without the gallery. The one button below leads into them. ?>
				<ol class="vsfya-wsteps">
					<li><span class="vsfya-wstep"><span class="vsfya-wstep-ic"><?php self::the_icon( 'play' ); ?><b>1</b></span><strong><?php esc_html_e( 'Pick videos', 'screenroom' ); ?></strong><span><?php esc_html_e( 'Channel, playlist or favorites', 'screenroom' ); ?></span></span></li>
					<li><span class="vsfya-wstep"><span class="vsfya-wstep-ic"><?php self::the_icon( 'palette' ); ?><b>2</b></span><strong><?php esc_html_e( 'Choose the look', 'screenroom' ); ?></strong><span><?php esc_html_e( 'Slider, player, grid or single', 'screenroom' ); ?></span></span></li>
					<li><span class="vsfya-wstep"><span class="vsfya-wstep-ic"><?php self::the_icon( 'block' ); ?><b>3</b></span><strong><?php esc_html_e( 'Add it to a page', 'screenroom' ); ?></strong><span><?php esc_html_e( 'Block or shortcode', 'screenroom' ); ?></span></span></li>
				</ol>
				<a class="vsfya-btn vsfya-btn--primary vsfya-btn--lg" href="<?php echo esc_url( self::studio_url( $slug ) ); ?>"><?php esc_html_e( 'Let’s go', 'screenroom' ); ?><?php self::the_icon( 'arrow' ); ?></a>
				<ul class="vsfya-trust vsfya-trust--light">
					<li><?php self::the_icon( 'server' ); ?><?php esc_html_e( 'Loads nothing from YouTube when a page opens', 'screenroom' ); ?></li>
					<li><?php self::the_icon( 'shield' ); ?><?php esc_html_e( 'No connection to Google before the click', 'screenroom' ); ?></li>
					<li><?php self::the_icon( 'refresh' ); ?><?php esc_html_e( 'New videos appear automatically', 'screenroom' ); ?></li>
				</ul>
			</div>
			<div class="vsfya-hero-art" aria-hidden="true"><img src="<?php echo esc_url( DEVENZI_VIDEO_URL . 'assets/img/hero.svg' ); ?>" alt="" width="520" height="300"></div>
		</section>
		<?php
	}

	/**
	 * Under the source tiles: the channels and playlists this site loads already (or did), so another gallery
	 * takes one with a click instead of its link again. admin.js shows it while the tiles show.
	 *
	 * @param array $g Gallery.
	 */
	private static function own_sources( array $g ) {
		$own  = Devenzi_Video_Sources::feed_key( $g );
		$rows = array_filter(
			Devenzi_Video_Library::source_overview( Devenzi_Video_Settings::galleries() ),
			static function ( $row ) use ( $own ) {
				return $row['key'] !== $own && ( $row['loaded'] || $row['known'] );
			}
		);
		if ( ! $rows ) {
			return;
		}
		?>
		<div class="vsfya-src-mine" data-vsfy-src-mine>
			<p class="vsfya-src-mine-h"><?php esc_html_e( 'Or one of your sources', 'screenroom' ); ?></p>
			<div class="vsfya-src-mine-list">
				<?php
				foreach ( array_slice( $rows, 0, 12 ) as $row ) :
					$name  = '' !== $row['name'] ? $row['name'] : ( 'playlist' === $row['kind'] ? __( 'Playlist', 'screenroom' ) : __( 'Channel', 'screenroom' ) );
					$thumb = $row['newest_id'] ? Devenzi_Video_Thumbs::url( $row['newest_id'], 'small', true ) : '';
					$value = 'playlist' === $row['kind'] ? 'https://www.youtube.com/playlist?list=' . $row['id'] : $row['id'];
					/* translators: 1: e.g. "Channel · only Shorts", 2: number of videos. */
					$what = sprintf( _n( '%1$s · %2$s video', '%1$s · %2$s videos', max( 1, $row['known'] ), 'screenroom' ), self::source_kind( $row ), number_format_i18n( $row['known'] ) );
					?>
					<button type="button" class="vsfya-src-pick" data-vsfy-pick-source="<?php echo esc_attr( $row['kind'] ); ?>" data-value="<?php echo esc_attr( $value ); ?>" data-content="<?php echo esc_attr( $row['content'] ); ?>" data-label="<?php echo esc_attr( self::library_source( $row['key'], $name )[1] ); ?>">
						<span class="vsfya-src-pick-img">
							<?php if ( $thumb ) : ?>
								<img src="<?php echo esc_url( $thumb ); ?>" alt="" loading="lazy">
							<?php endif; ?>
							<?php self::the_icon( 'playlist' === $row['kind'] ? 'list' : 'user' ); ?>
						</span>
						<span class="vsfya-src-pick-text"><strong><?php echo esc_html( $name ); ?></strong><small><?php echo esc_html( $what ); ?></small></span>
					</button>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Studio "Videos" panel: source, count, order, filters and hidden videos.
	 *
	 * @param array  $g Gallery.
	 * @param string $n Field name prefix.
	 */
	public static function editor_source( array $g, $n ) {
		?>
				<section class="vsfs-sect" data-vsfs-sect="source">
					<?php self::studio_sh( 'link', __( 'Source', 'screenroom' ), __( 'Where the videos come from', 'screenroom' ), 'sources' ); ?>
					<?php // The source is a state, not three tabs: once the gallery has videos, admin.js shows only the chosen one here. ?>
					<?php // One frame around all that belongs to the source: its line, its field, what was found. ?>
					<div class="vsfya-src-box" data-vsfy-src-box>
					<div class="vsfya-src-now" data-vsfy-src-now hidden>
						<span class="vsfya-tile-ic" data-vsfy-src-ic></span>
						<span class="vsfya-src-now-text"><strong data-vsfy-src-name></strong><small data-vsfy-src-what></small></span>
						<button type="button" class="vsfya-btn vsfya-btn--sm" data-vsfy-src-change aria-expanded="false" aria-controls="vsfya-src-tiles"><?php esc_html_e( 'Change', 'screenroom' ); ?></button>
					</div>
					<p class="vsfya-hint vsfya-src-warn" data-vsfy-src-warn hidden><?php esc_html_e( 'With another source, its videos replace the current ones. Videos you added one by one stay.', 'screenroom' ); ?></p>
					<div class="vsfya-tiles vsfya-tiles--rows" id="vsfya-src-tiles" data-vsfy-src-tiles role="radiogroup" aria-label="<?php esc_attr_e( 'Source', 'screenroom' ); ?>">
						<?php
						$sources = self::source_tiles();
						// Keep an inactive Pro source selectable so its settings survive a save.
						$locked = self::locked_source( $g ) ? $g['source'] : '';
						if ( $locked ) {
							$sources[ $locked ]    = self::pro_sources()[ $locked ];
							$sources[ $locked ][1] = $sources[ $locked ][1] . ' · Pro';
						}
						foreach ( $sources as $key => $info ) :
							?>
							<label class="vsfya-tile<?php echo $key === $locked ? ' is-locked' : ''; ?>">
								<input type="radio" name="<?php echo esc_attr( $n ); ?>[source]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $g['source'], $key ); ?> data-vsfy-source>
								<span><span class="vsfya-tile-ic"><?php self::the_icon( $key === $locked ? 'lock' : $info[0] ); ?></span><strong><?php self::the_label( $info[1] ); ?></strong><small><?php echo esc_html( $info[2] ); ?></small></span>
							</label>
						<?php endforeach; ?>
					</div>
					<?php self::own_sources( $g ); ?>
					<?php if ( $locked ) : ?>
						<div data-vsfy-panel="<?php echo esc_attr( $locked ); ?>">
							<?php self::the_locked_note( 'source', in_array( $locked, Devenzi_Video_Settings::sources(), true ) ); ?>
						</div>
					<?php endif; ?>

					<div data-vsfy-panel="channel">
						<?php // The way to one's own channel ID is a link: it sits in the head of the field, not as a line of its own. ?>
						<?php self::studio_fh( 'user', __( 'YouTube channel', 'screenroom' ), __( 'Any channel: its ID or a link with it.', 'screenroom' ), 'vsfy-channel', __( 'Any channel, yours or someone else’s: its ID starting with “UC”, or a link that contains it.', 'screenroom' ), array( 'https://www.youtube.com/account_advanced', __( 'My ID', 'screenroom' ), __( 'Show my channel ID on YouTube', 'screenroom' ) ) ); ?>
						<?php // admin.js docks the "Found" message right under the field of the chosen source. ?>
						<input id="vsfy-channel" class="vsfya-input" type="text" name="<?php echo esc_attr( $n ); ?>[channel_input]" value="<?php echo esc_attr( $g['channel_input'] ); ?>" placeholder="UC…">
						<?php if ( ! Devenzi_Video_Feed::handles_resolvable() ) : ?>
							<?php // Toggled by admin.js while the field holds an @handle. ?>
							<div class="vsfya-handle-hint" data-vsfy-handle-hint <?php echo Devenzi_Video_Feed::is_handle( $g['channel_input'] ) ? '' : 'hidden'; ?>>
								<strong><?php esc_html_e( 'Please use the channel ID instead of the @name', 'screenroom' ); ?></strong>
								<p><?php esc_html_e( 'Without a YouTube API key the @name cannot be looked up – the feed of a channel needs its ID, which starts with “UC”.', 'screenroom' ); ?></p>
								<p><button type="button" class="vsfya-btn vsfya-btn--sm" data-vsfy-open-idsteps><?php self::the_icon( 'info' ); ?><?php esc_html_e( 'Show me where (4 steps)', 'screenroom' ); ?></button></p>
								<p><?php esc_html_e( 'Or show a playlist or your own list of video links:', 'screenroom' ); ?>
									<button type="button" class="vsfya-btn vsfya-btn--sm" data-vsfy-use-source="playlist"><?php self::the_icon( 'list' ); ?><?php esc_html_e( 'Playlist', 'screenroom' ); ?></button>
									<button type="button" class="vsfya-btn vsfya-btn--sm" data-vsfy-use-source="manual"><?php self::the_icon( 'link' ); ?><?php esc_html_e( 'Video links', 'screenroom' ); ?></button>
								</p>
							</div>
						<?php endif; ?>
						<?php // Closed: the note above says what is wrong, the steps open from its button. ?>
						<?php self::channel_id_steps( false ); ?>
					</div>
					<div data-vsfy-panel="playlist">
						<?php self::studio_fh( 'list', __( 'Playlist link', 'screenroom' ), __( 'The address of the playlist on YouTube.', 'screenroom' ), 'vsfy-playlist', __( 'Open the playlist on YouTube and copy the address from the browser. It contains “list=”.', 'screenroom' ) ); ?>
						<input id="vsfy-playlist" class="vsfya-input" type="url" name="<?php echo esc_attr( $n ); ?>[playlist_input]" value="<?php echo esc_attr( $g['playlist_input'] ); ?>" placeholder="https://www.youtube.com/playlist?list=…">
					</div>
					<?php
					/**
					 * Fires to add input fields for extra sources (wrap them in data-vsfy-panel="source-key").
					 *
					 * @param array  $g Gallery.
					 * @param string $n Field name prefix.
					 */
					do_action( 'devenzi_video_admin_source_panels', $g, $n );
					?>

					<div class="vsfya-found" data-vsfy-found hidden></div>
					</div>
				</section>

				<?php // A section of its own, apart from the source: the videos added by hand – all of "Own selection", or the single videos on top of a channel or playlist. They stay when the source changes. ?>
				<section class="vsfs-sect" data-vsfs-sect="singles" data-vsfy-singles data-vsfy-panel="<?php echo esc_attr( implode( ' ', Devenzi_Video_Settings::SINGLE_SOURCES ) ); ?>">
					<?php self::studio_sh( 'play', __( 'Your videos', 'screenroom' ), __( 'The videos of this gallery, in your order', 'screenroom' ), '', false, 'manual' ); ?>
					<?php self::studio_sh( 'plus', __( 'Single videos', 'screenroom' ), __( 'On top of the source – they stay when you change it', 'screenroom' ), '', true, 'channel playlist' ); ?>
						<div data-vsfy-panel="manual">
							<?php self::studio_fh( 'link', __( 'Add a video', 'screenroom' ), __( 'Paste a link and press Enter.', 'screenroom' ), 'vsfy-video-add', __( 'Paste a link from any channel and press Enter. Shorts links work too. A link with a start time (“&t=90s”) starts there.', 'screenroom' ) ); ?>
						</div>
						<div data-vsfy-panel="channel playlist">
							<?php self::studio_fh( 'link', __( 'Add a video', 'screenroom' ), __( 'Paste a link and press Enter.', 'screenroom' ), 'vsfy-video-add', __( 'Any video from any channel, on top of the videos of this source – for example an older video the channel no longer lists, or one from another channel. Single videos come first; with another order (under “Selection”) they are sorted with the rest. They are shown in addition to the number of videos.', 'screenroom' ) ); ?>
						</div>
						<?php // admin.js keeps the hidden field below in sync with this list; the field is what gets saved. ?>
						<div class="vsfya-vadd">
							<input id="vsfy-video-add" class="vsfya-input" type="text" data-vsfy-vadd placeholder="https://www.youtube.com/watch?v=…" autocomplete="off">
							<button type="button" class="vsfya-btn" data-vsfy-vadd-btn><?php esc_html_e( 'Add', 'screenroom' ); ?></button>
							<?php // Picker for videos already loaded by other galleries. ?>
							<button type="button" class="vsfya-btn vsfya-libpick-open" data-vsfy-libpick-open aria-expanded="false" title="<?php esc_attr_e( 'Pick from your videos', 'screenroom' ); ?>"><?php self::the_icon( 'image' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Pick from your videos', 'screenroom' ); ?></span></button>
						</div>
						<div class="vsfya-libpick" data-vsfy-libpick hidden>
							<label class="vsfya-lib-search"><?php self::the_icon( 'search' ); ?><input type="search" data-vsfy-libpick-q placeholder="<?php esc_attr_e( 'Search your videos', 'screenroom' ); ?>" aria-label="<?php esc_attr_e( 'Search your videos', 'screenroom' ); ?>"></label>
							<ul class="vsfya-libpick-list" data-vsfy-libpick-list></ul>
						</div>
						<p class="vsfya-found is-warn" data-vsfy-badlinks hidden></p>
						<ol class="vsfya-vrows" data-vsfy-vrows></ol>
						<p class="screen-reader-text" aria-live="polite" data-vsfy-vlive></p>
						<textarea id="vsfy-videos" class="vsfya-input vsfya-code" rows="6" hidden name="<?php echo esc_attr( $n ); ?>[videos]" placeholder="https://www.youtube.com/watch?v=…&#10;https://youtu.be/…">
						<?php
						$starts = isset( $g['starts'] ) ? (array) $g['starts'] : array();
						echo esc_textarea(
							implode(
								"\n",
								array_map(
									function ( $id ) use ( $starts ) {
										return self::watch_url( $id ) . ( empty( $starts[ $id ] ) ? '' : '&t=' . (int) $starts[ $id ] . 's' );
									},
									(array) $g['videos']
								)
							)
						);
						?>
						</textarea>
						<?php // Only the videos added by hand are in this list; says where the others are and how they are sorted. ?>
						<p class="vsfya-hint vsfya-singles-note" data-vsfy-panel="channel playlist"><?php esc_html_e( 'They come first, in this order – drag to sort. The videos of the source follow; their order is set under “Selection”.', 'screenroom' ); ?></p>
						<?php // Shown by admin.js while a video in the list brings only its title. ?>
						<p class="vsfya-hint vsfya-singles-bare" data-vsfy-singles-bare hidden><?php self::the_icon( 'info' ); ?><span><?php esc_html_e( 'A video added by link brings only its title: YouTube gives date, views and description only for videos that are in one of your channels or playlists.', 'screenroom' ); ?></span></p>
				</section>

				<section class="vsfs-sect" data-vsfs-sect="selection">
					<?php self::studio_sh( 'slides', __( 'Selection', 'screenroom' ), __( 'How many videos and in which order', 'screenroom' ) ); ?>
					<div data-vsfy-panel="<?php echo esc_attr( self::feed_like_sources() ); ?>">
						<div class="vsfs-field">
							<?php self::studio_fh( 'slides', __( 'Number of videos', 'screenroom' ), __( 'Up to 15, the newest first.', 'screenroom' ), '', __( 'YouTube provides the 15 newest videos of a channel or playlist. Add older ones as single videos, under “Source” – they come on top of this number.', 'screenroom' ) ); ?>
							<span class="vsfya-stepper">
								<button type="button" data-vsfy-step="-1" aria-label="<?php esc_attr_e( 'Fewer', 'screenroom' ); ?>">−</button>
								<input type="number" min="1" max="<?php echo esc_attr( self::editor_max_count() ); ?>" name="<?php echo esc_attr( $n ); ?>[count]" value="<?php echo esc_attr( min( self::editor_max_count(), (int) $g['count'] ) ); ?>" aria-label="<?php esc_attr_e( 'Number of videos', 'screenroom' ); ?>">
								<button type="button" data-vsfy-step="1" aria-label="<?php esc_attr_e( 'More', 'screenroom' ); ?>">+</button>
							</span>
						</div>
					</div>
					<?php
					$sel_defaults = Devenzi_Video_Settings::gallery_defaults();
					self::more_open( __( 'More: order, pinned videos, videos or Shorts', 'screenroom' ), (string) $g['order'] !== (string) $sel_defaults['order'] || (string) $g['content'] !== (string) $sel_defaults['content'] || array_filter( (array) $g['pinned'] ) );
					?>
					<div data-vsfy-panel="<?php echo esc_attr( self::feed_like_sources() ); ?> manual">
						<div class="vsfs-field">
							<?php self::studio_fh( 'refresh', __( 'Order', 'screenroom' ), __( 'How the videos are sorted.', 'screenroom' ), '', __( 'How the videos are sorted. “Random” mixes them on each page view.', 'screenroom' ) ); ?>
							<?php
							self::segmented(
								$n . '[order]',
								array(
									// admin.js swaps the first label when the source changes.
									'source' => 'manual' === $g['source'] ? __( 'As in your list', 'screenroom' ) : __( 'As in the source', 'screenroom' ),
									'newest' => __( 'Newest first', 'screenroom' ),
									'oldest' => __( 'Oldest first', 'screenroom' ),
									'title'  => __( 'A–Z', 'screenroom' ),
									'views'  => __( 'Most viewed', 'screenroom' ),
									'random' => __( 'Random', 'screenroom' ),
								),
								$g['order'],
								__( 'Order', 'screenroom' ),
								array(
									'source' => 'list',
									'newest' => 'clock',
									'oldest' => 'history',
									'title'  => 'az',
									'views'  => 'eye',
									'random' => 'shuffle',
								),
								'grid'
							);
							?>
							<?php // admin.js names the videos of "Own selection" whose date or views are unknown. ?>
							<p class="vsfya-hint vsfya-order-note" data-vsfy-order-note hidden></p>
						</div>
						<?php // admin.js keeps the hidden fields and the chips; the studio pins from the video's popup. ?>
						<div class="vsfs-field vsfya-pins" data-vsfy-pins data-l-unpin="<?php esc_attr_e( 'Unpin', 'screenroom' ); ?>">
							<?php self::studio_fh( 'pin', __( 'Pinned to the top', 'screenroom' ), __( 'Always first, whatever the order.', 'screenroom' ), '', __( 'Pinned videos come first in the order you pinned them, the rest follows the order above.', 'screenroom' ) ); ?>
							<input type="hidden" name="<?php echo esc_attr( $n ); ?>[pinned][]" value="">
							<?php foreach ( (array) $g['pinned'] as $id ) : ?>
								<input type="hidden" name="<?php echo esc_attr( $n ); ?>[pinned][]" value="<?php echo esc_attr( $id ); ?>" data-vsfy-pin>
							<?php endforeach; ?>
							<div class="vsfya-pin-list" data-vsfy-pin-list></div>
							<p class="vsfya-hint" data-vsfy-pins-empty<?php echo $g['pinned'] ? ' hidden' : ''; ?>><?php esc_html_e( 'To pin a video, click it in the preview and choose “Pin to the top”.', 'screenroom' ); ?></p>
						</div>
					</div>
					<div data-vsfy-panel="<?php echo esc_attr( implode( ' ', (array) apply_filters( 'devenzi_video_admin_content_sources', array( 'channel' ) ) ) ); ?>">
						<div class="vsfs-field">
							<?php self::studio_fh( 'play', __( 'Show', 'screenroom' ), __( 'Regular videos, Shorts or both.', 'screenroom' ) ); ?>
							<?php
							self::segmented(
								$n . '[content]',
								self::content_labels(),
								$g['content'],
								__( 'Show', 'screenroom' ),
								array(
									'videos' => 'play',
									'shorts' => 'phone',
									'all'    => 'layers',
								),
								'fill'
							);
							?>
						</div>
					</div>
					<?php self::more_close(); ?>

				</section>

				<section class="vsfs-sect" data-vsfs-sect="filter" data-vsfy-panel="<?php echo esc_attr( self::feed_like_sources() ); ?>">
					<?php self::studio_sh( 'search', __( 'Filter', 'screenroom' ), __( 'Show only some of the videos', 'screenroom' ), 'filter', true ); ?>
						<?php $hidden_count = count( array_filter( (array) $g['hidden'] ) ); ?>
						<?php self::more_open( __( 'Words in titles, hide single videos', 'screenroom' ), '' !== trim( (string) $g['include_words'] ) || '' !== trim( (string) $g['exclude_words'] ) || $hidden_count > 0 ); ?>
						<div class="vsfya-filter-grid">
							<div>
								<?php self::studio_fh( 'check', __( 'Only titles with', 'screenroom' ), __( 'Only videos with one of these words.', 'screenroom' ), 'vsfy-include', __( 'Shows only videos whose title contains one of these words. Type a word and press Enter.', 'screenroom' ) ); ?>
								<input id="vsfy-include" class="vsfya-input" type="text" data-vsfy-tags name="<?php echo esc_attr( $n ); ?>[include_words]" value="<?php echo esc_attr( $g['include_words'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. tutorial', 'screenroom' ); ?>">
							</div>
							<div>
								<?php self::studio_fh( 'ban', __( 'Without titles with', 'screenroom' ), __( 'Hides videos with one of these words.', 'screenroom' ), 'vsfy-exclude', __( 'Hides videos whose title contains one of these words, e.g. “live” or “trailer”.', 'screenroom' ) ); ?>
								<input id="vsfy-exclude" class="vsfya-input" type="text" data-vsfy-tags name="<?php echo esc_attr( $n ); ?>[exclude_words]" value="<?php echo esc_attr( $g['exclude_words'] ); ?>" placeholder="<?php esc_attr_e( 'e.g. live', 'screenroom' ); ?>">
							</div>
						</div>
						<?php self::studio_fh( 'eye', __( 'Hide single videos', 'screenroom' ), __( 'Click “Hide” on a video.', 'screenroom' ), '', __( 'Click “Hide” on a video. Hidden videos stay out of the gallery until you bring them back.', 'screenroom' ) ); ?>
						<input type="hidden" name="<?php echo esc_attr( $n ); ?>[hidden][]" value="">
						<?php self::more_open( __( 'Choose videos to hide', 'screenroom' ), $hidden_count > 0 ); ?>
							<div class="vsfya-hide-list" data-vsfy-hidden="<?php echo esc_attr( wp_json_encode( array_values( (array) $g['hidden'] ) ) ); ?>">
								<?php foreach ( (array) $g['hidden'] as $id ) : ?>
									<input type="hidden" name="<?php echo esc_attr( $n ); ?>[hidden][]" value="<?php echo esc_attr( $id ); ?>">
								<?php endforeach; ?>
								<p class="vsfya-hint"><?php esc_html_e( 'The videos appear here as soon as the preview has loaded.', 'screenroom' ); ?></p>
							</div>
						<?php self::more_close(); ?>
						<?php self::more_close(); ?>
				</section>
		<?php
	}

	/**
	 * Studio: layout tiles and layout-specific options.
	 *
	 * @param array  $g    Gallery.
	 * @param string $n    Field name prefix.
	 * @param array  $look The look the gallery shows (its own or the shared one), for the color fields.
	 */
	public static function editor_layout( array $g, $n, $look = null ) {
		?>
					<?php list( $layouts, $locked ) = self::gallery_layouts( $g ); ?>
					<div class="vsfya-layouts" role="radiogroup" aria-label="<?php esc_attr_e( 'Layout', 'screenroom' ); ?>">
						<?php foreach ( $layouts as $key => $info ) : ?>
							<label class="vsfya-layout<?php echo $key === $locked ? ' is-locked' : ''; ?>">
								<input type="radio" name="<?php echo esc_attr( $n ); ?>[layout]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $g['layout'], $key ); ?>>
								<span>
									<span class="vsfya-layout-art vsfya-layout-art--<?php echo esc_attr( $key ); ?>" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></span>
									<strong><?php self::the_label( $info[0] ); ?></strong>
									<small><?php echo esc_html( $info[1] ); ?></small>
								</span>
							</label>
						<?php endforeach; ?>
					</div>
					<?php if ( $locked ) : ?>
						<div data-vsfy-show-if="<?php echo esc_attr( $n ); ?>[layout]=<?php echo esc_attr( $locked ); ?>">
							<?php self::the_locked_note( 'layout', in_array( $locked, Devenzi_Video_Settings::layouts(), true ) ); ?>
						</div>
					<?php endif; ?>
					<div class="vsfya-navset" data-vsfy-show-if="<?php echo esc_attr( $n ); ?>[layout]=slider">
						<?php
						$nav_defaults = Devenzi_Video_Settings::gallery_defaults();
						$nav_changed  = false;
						foreach ( array( 'nav_place', 'nav_style', 'nav_size', 'nav_progress' ) as $nav_key ) {
							$nav_changed = $nav_changed || (string) $g[ $nav_key ] !== (string) $nav_defaults[ $nav_key ];
						}
						self::more_open( __( 'More: arrows and progress of the slider', 'screenroom' ), $nav_changed );
						?>
						<div class="vsfya-row vsfya-row--tiles">
							<span class="vsfya-row-label"><?php self::the_icon( 'next' ); ?><?php esc_html_e( 'Arrows and progress', 'screenroom' ); ?></span>
							<?php
							self::pick_tiles(
								$n . '[nav_place]',
								array(
									'left'   => __( 'Left', 'screenroom' ),
									'center' => __( 'Center', 'screenroom' ),
									'right'  => __( 'Right', 'screenroom' ),
									'split'  => __( 'Far apart', 'screenroom' ),
									'sides'  => __( 'On the pictures', 'screenroom' ),
								),
								$g['nav_place'],
								__( 'Arrows and progress', 'screenroom' ),
								'nav-place'
							);
							?>
						</div>
						<div class="vsfya-row vsfya-row--tiles">
							<span class="vsfya-row-label"><?php self::the_icon( 'cursor' ); ?><?php esc_html_e( 'Arrows', 'screenroom' ); ?></span>
							<?php
							self::pick_tiles(
								$n . '[nav_style]',
								array(
									'ring'   => __( 'Ring', 'screenroom' ),
									'filled' => __( 'Filled', 'screenroom' ),
									'glass'  => __( 'Glass', 'screenroom' ),
									'bare'   => __( 'Arrow only', 'screenroom' ),
								),
								$g['nav_style'],
								__( 'Arrows', 'screenroom' ),
								'nav-style'
							);
							?>
						</div>
						<div class="vsfya-row vsfya-row--tiles">
							<span class="vsfya-row-label"><?php self::the_icon( 'block' ); ?><?php esc_html_e( 'Arrow size', 'screenroom' ); ?></span>
							<?php
							self::pick_tiles(
								$n . '[nav_size]',
								array(
									's' => __( 'Small', 'screenroom' ),
									'm' => __( 'Medium', 'screenroom' ),
									'l' => __( 'Large', 'screenroom' ),
								),
								$g['nav_size'],
								__( 'Arrow size', 'screenroom' ),
								'nav-size'
							);
							?>
						</div>
						<div class="vsfya-row vsfya-row--tiles">
							<span class="vsfya-row-label"><?php self::the_icon( 'list' ); ?><?php esc_html_e( 'Progress', 'screenroom' ); ?></span>
							<?php
							self::pick_tiles(
								$n . '[nav_progress]',
								array(
									'lines' => __( 'Lines', 'screenroom' ),
									'dots'  => __( 'Dots', 'screenroom' ),
									'count' => __( 'Number', 'screenroom' ),
									'bar'   => __( 'Bar', 'screenroom' ),
									'none'  => __( 'None', 'screenroom' ),
								),
								$g['nav_progress'],
								__( 'Progress', 'screenroom' ),
								'nav-progress'
							);
							?>
						</div>
						<?php
						if ( is_array( $look ) ) {
							self::fill_field( $n . '[look][nav_fill]', Devenzi_Video_Settings::fills( $look )['nav_fill'], __( 'Color of arrows and progress', 'screenroom' ), 'palette' );
						}
						?>
						<?php self::more_close(); ?>
						<?php
						if ( is_array( $look ) ) {
							self::toggle( $n . '[look][autoplay]', $look['autoplay'], __( 'Slider moves on by itself', 'screenroom' ), __( 'Every 4 seconds – pauses as soon as someone points at it.', 'screenroom' ), 'next' );
						}
						?>
					</div>
					<div class="vsfya-setting vsfya-setting--first" data-vsfy-show-if="<?php echo esc_attr( $n ); ?>[layout]=playlist">
						<span class="vsfya-set-ic"><?php self::the_icon( 'list' ); ?></span>
						<div class="vsfya-setting-body">
							<div class="vsfya-setting-head">
								<span class="vsfya-toggle-text"><strong><?php esc_html_e( 'The list', 'screenroom' ); ?></strong><span><?php esc_html_e( 'Beside: next to the player when the gallery is wide enough, below it on phones. Below: the video gets the whole width, the list is a row to swipe. Visitors can switch with the theater button. Grid below: all videos in rows of three below the player – good for long playlists.', 'screenroom' ); ?></span></span>
								<?php
								self::segmented(
									$n . '[list]',
									array(
										'side'  => __( 'Beside the player', 'screenroom' ),
										'below' => __( 'Below the player', 'screenroom' ),
										'grid'  => __( 'Grid below', 'screenroom' ),
									),
									$g['list'],
									__( 'The list', 'screenroom' ),
									array(
										'side'  => 'plside',
										'below' => 'plbelow',
										'grid'  => 'plgrid',
									),
									'shapes'
								);
								?>
							</div>
						</div>
					</div>
		<?php
	}

	/**
	 * Studio: what the cards and the player show.
	 *
	 * @param array  $g    Gallery.
	 * @param string $n    Field name prefix.
	 * @param array  $look The look the gallery shows (its own or the shared one), for the color fields.
	 */
	public static function editor_shown( array $g, $n, $look = null ) {
		?>
					<?php
					self::toggle( $n . '[show_title]', $g['show_title'], __( 'Show titles', 'screenroom' ), __( 'Hashtags are removed automatically.', 'screenroom' ), 'type' );
					self::toggle( $n . '[show_date]', $g['show_date'], __( 'Show dates', 'screenroom' ), __( 'When the video was published.', 'screenroom' ), 'date' );
					self::toggle( $n . '[show_views]', $g['show_views'], __( 'Show views', 'screenroom' ), __( 'For example “12,345 views”. Updated every hour.', 'screenroom' ), 'eye' );
					self::toggle( $n . '[show_new]', $g['show_new'], __( '“New” badge', 'screenroom' ), __( 'For videos younger than 7 days.', 'screenroom' ), 'sparkle' );
					if ( is_array( $look ) ) {
						self::fill_field( $n . '[look][badge_fill]', Devenzi_Video_Settings::fills( $look )['badge_fill'], __( 'Color of the “New” badge', 'screenroom' ), 'palette' );
					}
					self::toggle( $n . '[show_desc]', $g['show_desc'], __( 'Show the description', 'screenroom' ), __( 'The start of the YouTube description below the player and on the cards – expandable, links clickable.', 'screenroom' ), 'doc' );
					?>
		<?php
	}

	/**
	 * Studio: click and playback options.
	 *
	 * @param array  $g    Gallery.
	 * @param string $n    Field name prefix.
	 * @param array  $look The look the gallery shows (its own or the shared one), for the color fields.
	 */
	public static function editor_playback( array $g, $n, $look = null ) {
		?>
					<?php
					// Each way of opening with a small picture and one line, so nobody has to try them out first.
					// [ name, line for the card layouts, line for "Player with playlist", line for "Single video" ].
					$opens  = array(
						'inline'   => array( __( 'Play in place', 'screenroom' ), __( 'The video plays right in its card. The page stays as it is.', 'screenroom' ), __( 'The video plays in the big player, also when it is clicked in the list.', 'screenroom' ), __( 'The video plays right where it is.', 'screenroom' ) ),
						'stage'    => array( __( 'Large in the row', 'screenroom' ), __( 'Opens big below its row, the videos below move down.', 'screenroom' ) ),
						'lightbox' => array( __( 'Lightbox', 'screenroom' ), __( 'Opens large over the darkened page, with arrows to the next videos.', 'screenroom' ), __( 'Opens large over the darkened page, also from the list, with arrows to the next videos.', 'screenroom' ), __( 'Opens large over the darkened page.', 'screenroom' ) ),
					);
					$layout = $n . '[layout]';
					// The player layouts play in their own player: "Large in the row" has no row there.
					$player = 'playlist|single';
					?>
					<div class="vsfya-setting vsfya-setting--first">
						<span class="vsfya-set-ic"><?php self::the_icon( 'cursor' ); ?></span>
						<div class="vsfya-setting-body">
							<div class="vsfya-setting-head">
								<span class="vsfya-toggle-text"><strong><?php esc_html_e( 'On click', 'screenroom' ); ?> <?php self::help( __( 'A card smaller than YouTube’s minimum player (200 × 200 px) always opens in the lightbox.', 'screenroom' ) ); ?></strong><span><?php esc_html_e( 'What happens when a visitor clicks a video.', 'screenroom' ); ?></span></span>
							</div>
							<div class="vsfya-opens" role="radiogroup" aria-label="<?php esc_attr_e( 'On click', 'screenroom' ); ?>">
								<?php foreach ( $opens as $key => $info ) : ?>
									<label class="vsfya-open vsfya-open--<?php echo esc_attr( $key ); ?>"<?php echo 'stage' === $key ? ' data-vsfy-show-if="' . esc_attr( $layout . '!=' . $player ) . '"' : ''; ?>>
										<input type="radio" name="<?php echo esc_attr( $n ); ?>[open]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $g['open'], $key ); ?>>
										<span class="vsfya-open-card">
											<?php echo self::open_art( $key ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?>
											<span class="vsfya-open-text">
												<strong><?php echo esc_html( $info[0] ); ?></strong>
												<?php if ( isset( $info[2] ) ) : ?>
													<small data-vsfy-show-if="<?php echo esc_attr( $layout . '!=' . $player ); ?>"><?php echo esc_html( $info[1] ); ?></small>
													<small data-vsfy-show-if="<?php echo esc_attr( $layout ); ?>=playlist"><?php echo esc_html( $info[2] ); ?></small>
													<small data-vsfy-show-if="<?php echo esc_attr( $layout ); ?>=single"><?php echo esc_html( $info[3] ); ?></small>
												<?php else : ?>
													<small><?php echo esc_html( $info[1] ); ?></small>
												<?php endif; ?>
												<?php if ( 'stage' === $key ) : ?>
													<small class="vsfya-open-note" data-vsfy-show-if="<?php echo esc_attr( $layout ); ?>=slider"><?php esc_html_e( 'In the slider it plays in place.', 'screenroom' ); ?></small>
												<?php endif; ?>
											</span>
										</span>
									</label>
								<?php endforeach; ?>
							</div>
						</div>
					</div>
					<?php
					$play_defaults = Devenzi_Video_Settings::gallery_defaults();
					$play_changed  = false;
					foreach ( array( 'autonext', 'captions', 'muted' ) as $play_key ) {
						$play_changed = $play_changed || (int) $g[ $play_key ] !== (int) $play_defaults[ $play_key ];
					}
					if ( is_array( $look ) ) {
						$site_look    = Devenzi_Video_Settings::appearance();
						$play_changed = $play_changed || (int) $look['ambient'] !== (int) $site_look['ambient'];
					}
					self::more_open( __( 'More: next video, subtitles, sound, glow', 'screenroom' ), $play_changed );
					self::toggle( $n . '[autonext]', $g['autonext'], __( 'Play the next video automatically', 'screenroom' ), __( 'In the player with playlist and in the lightbox.', 'screenroom' ), 'next' );
					self::toggle( $n . '[captions]', $g['captions'], __( 'Subtitles on', 'screenroom' ), __( 'In the language of the page, where the video has them – good for accessibility and quiet offices.', 'screenroom' ), 'doc' );
					self::toggle( $n . '[muted]', $g['muted'], __( 'Start muted', 'screenroom' ), __( 'Visitors turn the sound on in the player – e.g. for trade fairs or shop windows.', 'screenroom' ), 'ban' );
					if ( is_array( $look ) ) {
						// The glow only exists behind the player; "Slider moves on by itself" sits with the slider under "Layout".
						echo '<div data-vsfy-show-if="' . esc_attr( $n . '[layout]=playlist|single' ) . '">';
						self::toggle( $n . '[look][ambient]', $look['ambient'], __( 'Glow behind the player', 'screenroom' ), __( 'While a video plays, its colors glow softly behind it – like the cinema mode on YouTube.', 'screenroom' ), 'sparkle' );
						echo '</div>';
					}
					self::more_close();

					/**
					 * Fires to add playback options.
					 *
					 * @param array  $g Gallery.
					 * @param string $n Field name prefix.
					 */
					do_action( 'devenzi_video_admin_playback_fields', $g, $n );
					?>
		<?php
	}

	/**
	 * Small picture of a way of opening a video: cards, and where the video plays.
	 *
	 * @param string $key inline, stage or lightbox.
	 * @return string Static SVG markup.
	 */
	private static function open_art( $key ) {
		$tri = function ( $x, $y, $s ) {
			return '<path class="w" d="M' . $x . ' ' . $y . 'v' . ( 2 * $s ) . 'l' . ( 1.7 * $s ) . ' -' . $s . 'z"/>';
		};
		switch ( $key ) {
			case 'stage':
				$art = '<rect class="o" x="2" y="2" width="18" height="9" rx="2"/><rect class="o is-on" x="23" y="2" width="18" height="9" rx="2"/><rect class="o" x="44" y="2" width="18" height="9" rx="2"/>'
					. '<rect class="f" x="2" y="14" width="60" height="18" rx="3"/>' . $tri( 30, 19, 4 )
					. '<rect class="o" x="2" y="35" width="18" height="7" rx="2"/><rect class="o" x="23" y="35" width="18" height="7" rx="2"/><rect class="o" x="44" y="35" width="18" height="7" rx="2"/>';
				break;
			case 'lightbox':
				$art = '<rect class="o" x="2" y="4" width="18" height="12" rx="2"/><rect class="o" x="23" y="4" width="18" height="12" rx="2"/><rect class="o" x="44" y="4" width="18" height="12" rx="2"/>'
					. '<rect class="o" x="2" y="28" width="18" height="12" rx="2"/><rect class="o" x="23" y="28" width="18" height="12" rx="2"/><rect class="o" x="44" y="28" width="18" height="12" rx="2"/>'
					. '<rect class="dim" x="0" y="0" width="64" height="44" rx="4"/>'
					. '<rect class="f" x="12" y="8" width="40" height="28" rx="3"/>' . $tri( 29, 17, 5 )
					. '<path class="a" d="M7 19l-3 3 3 3M57 19l3 3-3 3"/>';
				break;
			default:
				$art = '<rect class="o" x="2" y="8" width="18" height="12" rx="2"/><rect class="f" x="23" y="8" width="18" height="12" rx="2"/>' . $tri( 30, 11, 3 )
					. '<path class="w-line" d="M25 18.2h7"/><rect class="o" x="44" y="8" width="18" height="12" rx="2"/>'
					. '<rect class="o" x="2" y="24" width="18" height="12" rx="2"/><rect class="o" x="23" y="24" width="18" height="12" rx="2"/><rect class="o" x="44" y="24" width="18" height="12" rx="2"/>';
		}
		return '<svg class="vsfya-open-art" viewBox="0 0 64 44" aria-hidden="true">' . $art . '</svg>';
	}

	/**
	 * Studio: extras such as the subscribe button.
	 *
	 * @param array  $g    Gallery.
	 * @param string $n    Field name prefix.
	 * @param array  $look The look the gallery shows (its own or the shared one), for the color fields.
	 */
	public static function editor_extras( array $g, $n, $look = null ) {
		?>
					<div data-vsfy-panel="channel">
						<?php self::toggle( $n . '[show_subscribe]', $g['show_subscribe'], __( '“Subscribe” button', 'screenroom' ), __( 'Takes visitors straight to your channel.', 'screenroom' ), 'bell' ); ?>
					</div>
					<div data-vsfy-panel="playlist">
						<?php self::toggle( $n . '[pl_subscribe]', $g['pl_subscribe'], __( '“Subscribe” button', 'screenroom' ), __( 'Takes visitors to the channel the playlist belongs to.', 'screenroom' ), 'bell' ); ?>
					</div>
					<?php // How the subscribe button looks; the defaults are the button as it always was. ?>
					<div class="vsfya-subcfg" data-vsfy-panel="channel playlist">
						<?php
						$sub_defaults = Devenzi_Video_Settings::gallery_defaults();
						$sub_changed  = false;
						foreach ( array( 'sub_text', 'sub_icon', 'sub_color', 'sub_shape' ) as $sub_key ) {
							$sub_changed = $sub_changed || (string) $g[ $sub_key ] !== (string) $sub_defaults[ $sub_key ];
						}
						self::more_open( __( 'More: text and look of the button', 'screenroom' ), $sub_changed );
						?>
						<div class="vsfya-row vsfya-row--stack">
							<label class="vsfya-row-label" for="vsfy-sub-text"><?php self::the_icon( 'type' ); ?><?php esc_html_e( 'Text', 'screenroom' ); ?></label>
							<input id="vsfy-sub-text" class="vsfya-input" type="text" maxlength="40" name="<?php echo esc_attr( $n ); ?>[sub_text]" value="<?php echo esc_attr( $g['sub_text'] ); ?>" placeholder="<?php esc_attr_e( 'Subscribe', 'screenroom' ); ?>">
						</div>
						<div class="vsfya-row vsfya-row--tiles">
							<span class="vsfya-row-label"><?php self::the_icon( 'bell' ); ?><?php esc_html_e( 'Symbol', 'screenroom' ); ?></span>
							<?php
							self::pick_tiles(
								$n . '[sub_icon]',
								array(
									'youtube' => __( 'YouTube', 'screenroom' ),
									'bell'    => __( 'Bell', 'screenroom' ),
									'none'    => __( 'None', 'screenroom' ),
								),
								$g['sub_icon'],
								__( 'Symbol', 'screenroom' ),
								'sub-icon'
							);
							?>
						</div>
						<div class="vsfya-row vsfya-row--tiles">
							<span class="vsfya-row-label"><?php self::the_icon( 'palette' ); ?><?php esc_html_e( 'Color', 'screenroom' ); ?></span>
							<?php
							self::pick_tiles(
								$n . '[sub_color]',
								array(
									'accent'  => __( 'Filled', 'screenroom' ),
									'red'     => __( 'YouTube red', 'screenroom' ),
									'dark'    => __( 'Dark', 'screenroom' ),
									'outline' => __( 'Outline', 'screenroom' ),
								),
								$g['sub_color'],
								__( 'Color', 'screenroom' ),
								'sub-color'
							);
							$sub_fill = ! empty( $g['sub_fill'] ) ? $g['sub_fill'] : Devenzi_Video_Settings::fills( Devenzi_Video_Settings::appearance_for( $g ) )['active_fill']; // The look in effect, not one the gallery has put aside.
							?>
							<div class="vsfya-sub-fill" data-vsfy-show-if="<?php echo esc_attr( $n ); ?>[sub_color]=accent|outline" data-vsfy-sub-fill style="--vsfya-subfill:<?php echo esc_attr( Devenzi_Video_Render::fill_css( $sub_fill ) ); ?>">
								<?php self::fill_field( $n . '[sub_fill]', $sub_fill, __( 'Color of the button', 'screenroom' ), 'palette' ); ?>
							</div>
						</div>
						<div class="vsfya-row">
							<span class="vsfya-row-label"><?php self::the_icon( 'block' ); ?><?php esc_html_e( 'Shape', 'screenroom' ); ?></span>
							<?php
							self::segmented(
								$n . '[sub_shape]',
								array(
									'pill'    => __( 'Pill', 'screenroom' ),
									'rounded' => __( 'Rounded', 'screenroom' ),
								),
								$g['sub_shape'],
								__( 'Shape', 'screenroom' ),
								array(
									'pill'    => 'pill',
									'rounded' => 'roundsq',
								),
								'shapes'
							);
							?>
						</div>
						<?php self::more_close(); ?>
					</div>
					<?php
					/**
					 * Fires to add extra gallery options.
					 *
					 * @param array  $g Gallery.
					 * @param string $n Field name prefix.
					 */
					do_action( 'devenzi_video_admin_gallery_fields', $g, $n );
					?>
		<?php
	}

	/**
	 * Studio: embed instructions and the pages using the gallery.
	 *
	 * @param string $slug Gallery slug ('' while new).
	 * @param array  $g    Gallery.
	 * @param array  $uses Pages that show it.
	 */
	public static function editor_embed( $slug, array $g, array $uses ) {
		?>
					<?php if ( $slug ) : ?>
						<?php if ( current_user_can( 'edit_pages' ) ) : ?>
							<a class="vsfya-embed-new" href="<?php echo esc_url( self::make_page_url( $slug ) ); ?>" data-vsfy-make-page>
								<span class="vsfya-embed-ic"><?php self::the_icon( 'plus' ); ?></span>
								<span>
									<strong><?php esc_html_e( 'New page with this gallery', 'screenroom' ); ?></strong>
									<span><?php esc_html_e( 'Opens a draft in the editor – you publish it there.', 'screenroom' ); ?></span>
								</span>
								<?php self::the_icon( 'arrow' ); ?>
							</a>
							<p class="vsfya-lead"><?php esc_html_e( 'Or add it to a page yourself:', 'screenroom' ); ?></p>
						<?php else : ?>
							<p class="vsfya-lead"><?php esc_html_e( 'Use one of these two ways:', 'screenroom' ); ?></p>
						<?php endif; ?>
						<div class="vsfya-embed">
							<div class="vsfya-embed-opt">
								<span class="vsfya-embed-ic"><?php self::the_icon( 'block' ); ?></span>
								<div>
									<strong><?php esc_html_e( 'Block editor (recommended)', 'screenroom' ); ?></strong>
									<?php /* translators: %s: gallery name. */ ?>
									<span><?php echo esc_html( sprintf( __( 'Add the “Screenroom” block and pick “%s”.', 'screenroom' ), $g['name'] ) ); ?></span>
								</div>
							</div>
							<div class="vsfya-embed-opt">
								<span class="vsfya-embed-ic"><?php self::the_icon( 'code' ); ?></span>
								<div>
									<strong><?php esc_html_e( 'Shortcode – for page builders', 'screenroom' ); ?></strong>
									<code class="vsfya-code-line"><?php echo esc_html( self::shortcode( $slug ) ); ?></code>
									<span><?php echo esc_html( __( 'Paste it where the gallery should appear: a “Shortcode” block, Elementor’s “Shortcode” widget or any other page builder.', 'screenroom' ) ); ?></span>
									<button type="button" class="vsfya-btn vsfya-btn--ghost vsfya-btn--sm vsfya-rename-open" data-vsfy-rename-open><?php self::the_icon( 'edit' ); ?><?php esc_html_e( 'Change the name in the shortcode', 'screenroom' ); ?></button>
									<span class="vsfya-rename" data-vsfy-rename hidden>
										<label class="screen-reader-text" for="vsfy-rename-input"><?php esc_html_e( 'Name in the shortcode', 'screenroom' ); ?></label>
										<?php /* No name attribute: the gallery's own saving leaves it alone, only "Save" renames. */ ?>
										<input id="vsfy-rename-input" class="vsfya-input" type="text" value="<?php echo esc_attr( $slug ); ?>" maxlength="60" spellcheck="false" autocomplete="off" data-vsfy-rename-input>
										<button type="button" class="vsfya-btn vsfya-btn--primary vsfya-btn--sm" data-vsfy-rename-save><?php esc_html_e( 'Save', 'screenroom' ); ?></button>
										<button type="button" class="vsfya-btn vsfya-btn--ghost vsfya-btn--sm" data-vsfy-rename-cancel><?php esc_html_e( 'Cancel', 'screenroom' ); ?></button>
										<small><?php esc_html_e( 'Letters, numbers and dashes. Pages that already use the old name keep working.', 'screenroom' ); ?></small>
									</span>
								</div>
								<?php self::copy_button( self::shortcode( $slug ), __( 'Copy', 'screenroom' ) ); ?>
							</div>
						</div>
						<p class="vsfya-label"><?php self::the_icon( 'doc' ); ?><?php esc_html_e( 'Used on', 'screenroom' ); ?></p>
						<?php if ( $uses ) : ?>
							<ul class="vsfya-uses">
								<?php foreach ( $uses as $use ) : ?>
									<li><a href="<?php echo esc_url( (string) get_edit_post_link( $use['id'] ) ); ?>"><?php echo esc_html( $use['title'] ); ?></a> · <a href="<?php echo esc_url( (string) get_permalink( $use['id'] ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'View', 'screenroom' ); ?> ↗</a></li>
								<?php endforeach; ?>
							</ul>
						<?php else : ?>
							<p class="vsfya-hint"><?php esc_html_e( 'Not on any page yet.', 'screenroom' ); ?></p>
						<?php endif; ?>
					<?php else : ?>
						<p class="vsfya-lead"><?php esc_html_e( 'As soon as videos are found, the gallery is saved and you get its block and shortcode here.', 'screenroom' ); ?></p>
					<?php endif; ?>
		<?php
	}

	/**
	 * Returns the watch URL for a video ID.
	 *
	 * @param string $id Video ID.
	 * @return string
	 */
	public static function watch_url( $id ) {
		return 'https://www.youtube.com/watch?v=' . $id;
	}

	/**
	 * Live preview panel.
	 *
	 * @param bool $devices Device switcher; otherwise layout and background switchers.
	 */
	private static function preview_panel( $devices ) {
		?>
		<aside class="vsfya-card vsfya-preview" aria-label="<?php esc_attr_e( 'Preview', 'screenroom' ); ?>">
			<div class="vsfya-preview-bar">
				<strong><?php esc_html_e( 'Preview', 'screenroom' ); ?></strong>
				<span class="vsfya-live"><i></i><?php esc_html_e( 'Live', 'screenroom' ); ?></span>
				<span class="vsfya-spacer"></span>
				<?php if ( $devices ) : ?>
					<span class="vsfya-devices" role="group" aria-label="<?php esc_attr_e( 'Preview width', 'screenroom' ); ?>">
						<button type="button" class="is-active" data-vsfy-device="100%" aria-pressed="true" title="<?php esc_attr_e( 'Desktop', 'screenroom' ); ?>"><?php self::the_icon( 'desktop' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Desktop', 'screenroom' ); ?></span></button>
						<button type="button" data-vsfy-device="640px" aria-pressed="false" title="<?php esc_attr_e( 'Tablet', 'screenroom' ); ?>"><?php self::the_icon( 'tablet' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Tablet', 'screenroom' ); ?></span></button>
						<button type="button" data-vsfy-device="375px" aria-pressed="false" title="<?php esc_attr_e( 'Phone', 'screenroom' ); ?>"><?php self::the_icon( 'phone' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Phone', 'screenroom' ); ?></span></button>
					</span>
				<?php else : ?>
					<span class="vsfya-devices" role="group" aria-label="<?php esc_attr_e( 'Preview layout', 'screenroom' ); ?>">
						<button type="button" class="is-active" data-vsfy-preview-layout="slider" aria-pressed="true"><?php esc_html_e( 'Slider', 'screenroom' ); ?></button>
						<button type="button" data-vsfy-preview-layout="grid" aria-pressed="false"><?php esc_html_e( 'Grid', 'screenroom' ); ?></button>
						<button type="button" data-vsfy-preview-layout="playlist" aria-pressed="false"><?php esc_html_e( 'Player', 'screenroom' ); ?></button>
					</span>
					<span class="vsfya-devices" role="group" aria-label="<?php esc_attr_e( 'Website background', 'screenroom' ); ?>">
						<button type="button" class="is-active" data-vsfy-preview-bg="light" aria-pressed="true" title="<?php esc_attr_e( 'Light website', 'screenroom' ); ?>"><?php self::the_icon( 'sun' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Light website', 'screenroom' ); ?></span></button>
						<button type="button" data-vsfy-preview-bg="dark" aria-pressed="false" title="<?php esc_attr_e( 'Dark website', 'screenroom' ); ?>"><?php self::the_icon( 'moon' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Dark website', 'screenroom' ); ?></span></button>
					</span>
				<?php endif; ?>
				<button type="button" class="vsfya-preview-toggle" data-vsfy-preview-toggle aria-expanded="true" title="<?php esc_attr_e( 'Show or hide preview', 'screenroom' ); ?>"><?php self::the_icon( 'up' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Show or hide preview', 'screenroom' ); ?></span></button>
			</div>
			<div class="vsfya-stage">
				<div class="vsfya-frame" data-vsfy-preview-frame>
					<div class="vsfya-preview-inner" data-vsfy-preview aria-live="polite"></div>
				</div>
			</div>
			<p class="vsfya-preview-foot"><?php self::the_icon( 'check' ); ?><?php esc_html_e( 'The preview shows every change at once. Visitors get the thumbnails from your own server.', 'screenroom' ); ?></p>
		</aside>
		<?php
	}
}
