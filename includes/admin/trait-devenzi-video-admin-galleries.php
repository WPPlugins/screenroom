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
		$status    = Devenzi_Video_Feed::status();
		$all_lay   = $layouts + self::pro_layouts(); // Inactive Pro layouts still need a label.
		/** This filter is documented in includes/admin/trait-devenzi-video-admin-library.php */
		$clicks    = apply_filters( 'devenzi_video_library_clicks', null );
		$clicks    = is_array( $clicks ) ? $clicks : null;

		// One pass for the cards and the filter counts: the card reads its own data, the filter options list what occurs.
		$cards = array();
		$lay_o = array();
		$src_o = array();
		foreach ( $galleries as $slug => $g ) {
			$card  = self::gallery_card_data( $slug, $g, $usage, $status );
			$label = isset( $all_lay[ $g['layout'] ] ) ? $all_lay[ $g['layout'] ][0] : $g['layout'];
			$lay_o[ $g['layout'] ] = array( preg_replace( '/ · Pro$/', '', $label ), self::layout_icon( $g['layout'] ) );
			$src_o[ $card['src'] ] = array( preg_replace( '/ · Pro$/', '', $card['source'][1] ), $card['source'][0] );
			$cards[ $slug ]        = $card;
		}
		$groups = array(
			'status' => array(
				'label'   => __( 'Status', 'screenroom' ),
				'icon'    => 'check',
				'options' => array(
					'onpage'  => array( __( 'On a page', 'screenroom' ), 'doc' ),
					'offpage' => array( __( 'On no page', 'screenroom' ), 'ban' ),
					'unset'   => array( __( 'Not set up yet', 'screenroom' ), 'clock' ),
					'error'   => array( __( 'Problem loading', 'screenroom' ), 'warn' ),
				),
			),
		);
		if ( count( $lay_o ) > 1 ) {
			$groups['layout'] = array(
				'label'   => __( 'Layout', 'screenroom' ),
				'icon'    => 'palette',
				'options' => $lay_o,
			);
		}
		if ( count( $src_o ) > 1 ) {
			$groups['source'] = array(
				'label'   => __( 'Source', 'screenroom' ),
				'icon'    => 'link',
				'options' => $src_o,
			);
		}
		$sorts = array(
			'edited' => __( 'Edited last', 'screenroom' ),
			'title'  => __( 'A–Z', 'screenroom' ),
			'videos' => __( 'Most videos', 'screenroom' ),
			'pages'  => __( 'On most pages', 'screenroom' ),
		);
		?>
		<div class="vsfya-lib vsfya-gals" data-vsfy-gals>
			<?php // Left: search and filters, as in the "Videos" tab. admin.js counts each option against the other filters. ?>
			<aside class="vsfya-card vsfya-lib-side" aria-label="<?php esc_attr_e( 'Filters', 'screenroom' ); ?>">
				<label class="vsfya-lib-search">
					<?php self::the_icon( 'search' ); ?>
					<input type="search" data-vsfy-gals-q placeholder="<?php esc_attr_e( 'Search galleries', 'screenroom' ); ?>" aria-label="<?php esc_attr_e( 'Search galleries', 'screenroom' ); ?>">
				</label>
				<button type="button" class="vsfya-lib-ftoggle" data-vsfy-ftoggle aria-expanded="false"><?php self::the_icon( 'search' ); ?><?php esc_html_e( 'Filters', 'screenroom' ); ?><b data-vsfy-fcount></b></button>
				<?php foreach ( $groups as $group => $info ) : ?>
					<section class="vsfya-fgroup" data-vsfy-fgroup="<?php echo esc_attr( $group ); ?>">
						<h3 class="vsfya-fgroup-h"><?php self::the_icon( $info['icon'] ); ?><?php echo esc_html( $info['label'] ); ?></h3>
						<div class="vsfya-fopts" role="group" aria-label="<?php echo esc_attr( $info['label'] ); ?>">
							<?php foreach ( $info['options'] as $value => $option ) : ?>
								<button type="button" class="vsfya-fopt" data-vsfy-f="<?php echo esc_attr( $group . ':' . $value ); ?>" aria-pressed="false">
									<span class="vsfya-fopt-box" aria-hidden="true"><?php self::the_icon( 'check' ); ?></span>
									<?php if ( ! empty( $option[1] ) ) : ?>
										<?php self::the_icon( $option[1] ); ?>
									<?php endif; ?>
									<span class="vsfya-fopt-name"><?php echo esc_html( $option[0] ); ?></span>
									<b class="vsfya-fopt-n"></b>
								</button>
							<?php endforeach; ?>
						</div>
						<?php if ( count( $info['options'] ) > 6 ) : ?>
							<?php /* translators: %d: number of entries. */ ?>
							<button type="button" class="vsfya-fmore" data-vsfy-fmore aria-expanded="false" data-label="<?php echo esc_attr( sprintf( __( 'Show all %d', 'screenroom' ), count( $info['options'] ) ) ); ?>"><?php echo esc_html( sprintf( __( 'Show all %d', 'screenroom' ), count( $info['options'] ) ) ); ?></button>
						<?php endif; ?>
					</section>
				<?php endforeach; ?>
			</aside>

			<div class="vsfya-lib-main">
				<div class="vsfya-lib-tools">
					<span class="vsfya-lib-total"><b data-vsfy-gals-total><?php echo esc_html( number_format_i18n( count( $cards ) ) ); ?></b> <span data-vsfy-gals-word><?php echo esc_html( _n( 'gallery', 'galleries', count( $cards ), 'screenroom' ) ); ?></span></span>
					<div class="vsfya-lib-active" data-vsfy-lib-active></div>
					<div class="vsfya-lib-sortwrap">
						<button type="button" class="vsfya-lib-sort" data-vsfy-lib-sort aria-haspopup="true" aria-expanded="false"><?php self::the_icon( 'sort' ); ?><span data-vsfy-lib-sort-label><?php echo esc_html( $sorts['edited'] ); ?></span></button>
						<div class="vsfya-lib-sortmenu" data-vsfy-lib-sortmenu role="menu" hidden>
							<?php foreach ( $sorts as $key => $label ) : ?>
								<button type="button" role="menuitemradio" data-vsfy-sort="<?php echo esc_attr( $key ); ?>" aria-checked="<?php echo 'edited' === $key ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</div>
					</div>
					<span class="vsfya-seg vsfya-seg--icons vsfya-lib-view" role="group" aria-label="<?php echo esc_attr_x( 'View', 'tiles or list', 'screenroom' ); ?>">
						<button type="button" data-vsfy-view="grid" aria-pressed="true" title="<?php esc_attr_e( 'Tiles', 'screenroom' ); ?>"><?php self::the_icon( 'grid' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Tiles', 'screenroom' ); ?></span></button>
						<button type="button" data-vsfy-view="list" aria-pressed="false" title="<?php esc_attr_e( 'List', 'screenroom' ); ?>"><?php self::the_icon( 'rows' ); ?><span class="screen-reader-text"><?php esc_html_e( 'List', 'screenroom' ); ?></span></button>
					</span>
				</div>

				<div class="vsfya-galleries" id="vsfya-galleries" data-vsfy-gals-grid>
					<?php
					foreach ( $cards as $slug => $card ) {
						self::the_gallery_card( $slug, $galleries[ $slug ], $card, $all_lay, $clicks );
					}
					?>
					<a class="vsfya-gal vsfya-gal-new" href="<?php echo esc_url( self::studio_url( '' ) ); ?>">
						<span class="vsfya-gal-new-plus"><?php self::the_icon( 'plus' ); ?></span>
						<strong><?php esc_html_e( 'New gallery', 'screenroom' ); ?></strong>
						<span><?php esc_html_e( 'Takes less than a minute', 'screenroom' ); ?></span>
					</a>
				</div>
				<p class="vsfya-lib-none" data-vsfy-gals-none hidden><?php esc_html_e( 'No gallery matches.', 'screenroom' ); ?></p>
			</div>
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
		<details class="vsfya-trash" id="vsfya-trash" data-devenzi-helfer-ort="screenroom/galerien.papierkorb">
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
	 * What a gallery card shows and what the filters and the order read from it.
	 *
	 * @param string $slug   Gallery slug.
	 * @param array  $g      Gallery.
	 * @param array  $usage  Pages per gallery.
	 * @param array  $status Feed status.
	 * @return array
	 */
	private static function gallery_card_data( $slug, $g, $usage, $status ) {
		$shown = Devenzi_Video_Settings::as_shown( $g ); // Resolves expired Pro sources to what the site shows.
		$items = Devenzi_Video_Sources::items( $shown );
		$key   = Devenzi_Video_Sources::feed_key( $shown );
		$error = $key && ! empty( $status[ $key ]['error'] ) ? $status[ $key ]['error'] : '';
		$fetch = $key && ! empty( $status[ $key ]['fetched'] ) ? (int) $status[ $key ]['fetched'] : 0;
		$set   = Devenzi_Video_Settings::is_configured( $g );
		$pages = isset( $usage[ $slug ] ) ? $usage[ $slug ] : array();
		return array(
			'shown'  => $shown,
			'items'  => $items,
			'error'  => $error,
			'fetched' => $fetch,
			'set'    => $set,
			'pages'  => $pages,
			'videos' => is_array( $items ) ? count( $items ) : 0,
			'source' => self::source_parts( $g ),
			'src'    => (string) $g['source'],
			'state'  => ! $set ? 'unset' : ( $error ? 'error' : ( $pages ? 'onpage' : 'offpage' ) ),
		);
	}

	/**
	 * One gallery as a compact card: the preview with layout and state on it, the name, one line of facts and the
	 * shortcode to copy. Edit, duplicate and delete sit on the picture.
	 *
	 * @param string $slug    Gallery slug.
	 * @param array  $g       Gallery.
	 * @param array  $c       From gallery_card_data().
	 * @param array  $layouts Layout labels.
	 * @param array|null $clicks Plays per video, last 30 days (null: nothing counts them).
	 */
	private static function the_gallery_card( $slug, $g, $c, $layouts, $clicks = null ) {
		$edit_url   = self::studio_url( $slug );
		$name       = $g['name'] ? $g['name'] : $slug;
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
		$copy_url   = wp_nonce_url(
			add_query_arg(
				array(
					'action'  => 'devenzi_video_copy_gallery',
					'gallery' => $slug,
				),
				admin_url( 'admin-post.php' )
			),
			'devenzi_video_copy_gallery_' . $slug
		);
		$items      = $c['items'];
		$thumb      = '';
		foreach ( array_slice( (array) $items, 0, 1 ) as $item ) {
			$thumb = (string) Devenzi_Video_Thumbs::url( $item['id'], 'large', true );
		}
		$mini   = self::mini_widget( $c['shown'], $items );
		$source = $c['source'];
		$uses   = count( $c['pages'] );
		$states = array(
			'onpage'  => array( 'is-live', __( 'Live', 'screenroom' ) ),
			'offpage' => array( 'is-off', __( 'On no page', 'screenroom' ) ),
			'unset'   => array( 'is-warn', __( 'Not set up yet', 'screenroom' ) ),
			'error'   => array( 'is-warn', __( 'Problem loading', 'screenroom' ) ),
		);
		$state  = $states[ $c['state'] ];
		?>
		<article class="vsfya-gal" data-vsfy-gal data-q="<?php echo esc_attr( Devenzi_Video_Settings::lower( $name . ' ' . $slug . ' ' . $source[2] ) ); ?>" data-name="<?php echo esc_attr( Devenzi_Video_Settings::lower( $name ) ); ?>" data-status="<?php echo esc_attr( $c['state'] ); ?>" data-layout="<?php echo esc_attr( $g['layout'] ); ?>" data-source="<?php echo esc_attr( $c['src'] ); ?>" data-videos="<?php echo esc_attr( (string) $c['videos'] ); ?>" data-pages="<?php echo esc_attr( (string) $uses ); ?>" data-edited="<?php echo esc_attr( (string) (int) ( $g['modified'] ?? 0 ) ); ?>">
			<div class="vsfya-gal-cover<?php echo $mini ? ' has-mini' : ''; ?>">
				<?php if ( $mini ) : ?>
					<div class="vsfya-gal-mini" inert><div class="vsfya-gal-mini-in" data-vsfy-mini><?php echo $mini; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built and escaped by the renderer, as on the site. ?></div></div>
				<?php elseif ( $thumb ) : ?>
					<img class="vsfya-gal-main" src="<?php echo esc_url( $thumb ); ?>" alt="" loading="lazy">
				<?php else : ?>
					<span class="vsfya-gal-empty"><?php self::the_icon( 'play' ); ?></span>
				<?php endif; ?>
				<span class="vsfya-gal-badge"><?php self::the_icon( self::layout_icon( $g['layout'] ) ); ?><?php self::the_label( isset( $layouts[ $g['layout'] ] ) ? $layouts[ $g['layout'] ][0] : $g['layout'] ); ?></span>
				<span class="vsfya-gal-state <?php echo esc_attr( $state[0] ); ?>"<?php echo $c['error'] ? ' title="' . esc_attr( $c['error'] ) . '"' : ''; ?>><?php echo 'onpage' === $c['state'] ? '<i></i>' : ''; ?><?php echo esc_html( $state[1] ); ?></span>
				<a class="vsfya-gal-hit" href="<?php echo esc_url( $edit_url ); ?>" tabindex="-1" aria-hidden="true"></a>
				<?php // The whole picture opens the gallery: on hover one big "Edit" in the middle says so, duplicate and delete sit small in the corner. ?>
				<a class="vsfya-gal-edit" href="<?php echo esc_url( $edit_url ); ?>"><?php self::the_icon( 'edit' ); ?><?php esc_html_e( 'Edit', 'screenroom' ); ?></a>
				<span class="vsfya-gal-tools">
					<a class="vsfya-gal-tool" href="<?php echo esc_url( $copy_url ); ?>" data-tip="<?php esc_attr_e( 'Duplicate', 'screenroom' ); ?>" aria-label="<?php esc_attr_e( 'Duplicate', 'screenroom' ); ?>"><?php self::the_icon( 'duplicate' ); ?></a>
					<a class="vsfya-gal-tool is-danger" href="<?php echo esc_url( $delete_url ); ?>" data-vsfy-delete data-vsfy-name="<?php echo esc_attr( $name ); ?>" data-tip="<?php esc_attr_e( 'Delete', 'screenroom' ); ?>" aria-label="<?php esc_attr_e( 'Delete', 'screenroom' ); ?>"><?php self::the_icon( 'trash' ); ?></a>
				</span>
			</div>
			<div class="vsfya-gal-body">
				<h3><a href="<?php echo esc_url( $edit_url ); ?>"><?php echo esc_html( $name ); ?></a></h3>
				<div class="vsfya-gal-facts">
					<span class="vsfya-gal-src"><?php self::the_icon( $source[0] ); ?><?php echo esc_html( preg_replace( '/ · Pro$/', '', $source[1] ) . ( '' !== $source[2] ? ' ' . $source[2] : '' ) ); ?></span>
					<?php if ( $c['set'] && is_array( $items ) ) : ?>
						<?php /* translators: %d: number of videos. */ ?>
						<span><?php echo esc_html( sprintf( _n( '%d video', '%d videos', $c['videos'], 'screenroom' ), $c['videos'] ) ); ?></span>
					<?php endif; ?>
					<?php // Where it is shown opens the info window, with the pages to view or edit. ?>
					<span><button type="button" class="vsfya-gal-pageslink" data-vsfy-galinfo><?php self::the_icon( $uses ? 'doc' : 'ban' ); ?>
						<?php /* translators: %d: number of pages. */ ?>
						<?php echo esc_html( $uses ? sprintf( _n( 'On %d page', 'On %d pages', $uses, 'screenroom' ), $uses ) : __( 'Not on any page yet', 'screenroom' ) ); ?>
					</button></span>
				</div>
				<?php // Two buttons instead of the shortcode as text: copy it, or open everything about the gallery. ?>
				<div class="vsfya-gal-bar">
					<button type="button" class="vsfya-gal-btn is-code" data-vsfy-copy="<?php echo esc_attr( self::shortcode( $slug ) ); ?>" title="<?php echo esc_attr( __( 'Copy the shortcode', 'screenroom' ) . ': ' . self::shortcode( $slug ) ); ?>"><?php self::the_icon( 'copy' ); ?><span><?php esc_html_e( 'Shortcode', 'screenroom' ); ?></span></button>
					<button type="button" class="vsfya-gal-btn" data-vsfy-galinfo aria-haspopup="dialog"><?php self::the_icon( 'info' ); ?><span><?php esc_html_e( 'Info', 'screenroom' ); ?></span></button>
				</div>
			</div>
			<?php self::the_gallery_info( $slug, $g, $c, $layouts, $thumb, $clicks, $edit_url, $copy_url ); ?>
		</article>
		<?php
	}

/**
	 * Whether a gallery has a layout of its own: linked to a layout of the site, or a pattern other than the start.
	 *
	 * @param array $g Gallery.
	 * @return bool
	 */
	private static function has_own_layout( array $g ) {
		if ( ! empty( $g['custom_layout'] ) ) {
			return true;
		}
		$d = Devenzi_Video_Settings::gallery_defaults();
		return isset( $g['custom_fields'], $d['custom_fields'] ) && $g['custom_fields'] != $d['custom_fields']; // phpcs:ignore Universal.Operators.StrictComparisons -- Same fields, numbers may be strings.
	}

		/**
	 * The info window of a gallery: where it is shown, how to embed it, what it is made of, and what to do with it.
	 *
	 * @param string     $slug     Gallery slug.
	 * @param array      $g        Gallery.
	 * @param array      $c        From gallery_card_data().
	 * @param array      $layouts  Layout labels.
	 * @param string     $thumb    Picture of the first video.
	 * @param array|null $clicks   Plays per video, last 30 days.
	 * @param string     $edit_url Studio link.
	 * @param string     $copy_url Duplicate link.
	 */
	private static function the_gallery_info( $slug, $g, $c, $layouts, $thumb, $clicks, $edit_url, $copy_url ) {
		$name   = $g['name'] ? $g['name'] : $slug;
		$source = $c['source'];
		$code   = self::shortcode( $slug );
		$id     = 'vsfya-galinfo-' . $slug;
		$plays  = null;
		if ( null !== $clicks && is_array( $c['items'] ) ) {
			$plays = 0;
			foreach ( $c['items'] as $item ) {
				$plays += isset( $clicks[ $item['id'] ] ) ? (int) $clicks[ $item['id'] ] : 0;
			}
		}
		$lay_name = preg_replace( '/ · Pro$/', '', isset( $layouts[ $g['layout'] ] ) ? $layouts[ $g['layout'] ][0] : $g['layout'] );
		// How many videos the source has: a channel or playlist brings more than the gallery shows; the slider
		// goes up to that. Own selections and tabs show what they hold, there is nothing to set.
		$pool = null;
		if ( $c['set'] && ! in_array( $g['source'], array( 'manual', 'tabs' ), true ) ) {
			$all  = Devenzi_Video_Sources::items( array_merge( $c['shown'], array( 'count' => Devenzi_Video_Settings::max_count() ) ) );
			$pool = is_array( $all ) ? count( $all ) : null;
		}
		$quick_lay = 'tabs' !== $g['source'] ? array_values( array_diff( Devenzi_Video_Settings::layouts(), array( 'single' ) ) ) : array();
		$states    = array(
			'onpage'  => array( 'is-live', __( 'Live', 'screenroom' ) ),
			'offpage' => array( 'is-off', __( 'On no page', 'screenroom' ) ),
			'unset'   => array( 'is-warn', __( 'Not set up yet', 'screenroom' ) ),
			'error'   => array( 'is-warn', __( 'Problem loading', 'screenroom' ) ),
		);
		$state     = $states[ $c['state'] ];
		$facts     = array(
			array( $source[0], __( 'Source', 'screenroom' ), preg_replace( '/ · Pro$/', '', $source[1] ) . ( '' !== $source[2] ? ' – ' . $source[2] : '' ) ),
			array( 'play', __( 'Videos', 'screenroom' ), $c['set'] && is_array( $c['items'] ) ? number_format_i18n( $c['videos'] ) : '–' ),
		);
		if ( null !== $plays ) {
			$facts[] = array( 'eye', __( 'Plays on your website, last 30 days', 'screenroom' ), number_format_i18n( $plays ) );
		}
		?>
		<dialog class="vsfya-galinfo" id="<?php echo esc_attr( $id ); ?>" aria-labelledby="<?php echo esc_attr( $id ); ?>-h" data-slug="<?php echo esc_attr( $slug ); ?>">
			<div class="vsfya-galinfo-head">
				<span class="vsfya-galinfo-pic">
					<?php if ( $thumb ) : ?>
						<img src="<?php echo esc_url( $thumb ); ?>" alt="" loading="lazy">
					<?php else : ?>
						<?php self::the_icon( 'play' ); ?>
					<?php endif; ?>
				</span>
				<span class="vsfya-galinfo-title">
					<span class="vsfya-galinfo-state <?php echo esc_attr( $state[0] ); ?>"><?php echo 'onpage' === $c['state'] ? '<i></i>' : ''; ?><?php echo esc_html( $state[1] ); ?></span>
					<h2 id="<?php echo esc_attr( $id ); ?>-h"><?php echo esc_html( $name ); ?></h2>
					<span class="vsfya-galinfo-times">
						<?php if ( $c['fetched'] ) : ?>
							<?php /* translators: %s: time span, e.g. "2 hours". */ ?>
							<span title="<?php esc_attr_e( 'Videos updated', 'screenroom' ); ?>"><?php self::the_icon( 'refresh' ); ?><?php echo esc_html( sprintf( __( 'Videos updated %s ago', 'screenroom' ), human_time_diff( $c['fetched'] ) ) ); ?></span>
						<?php endif; ?>
						<?php if ( ! empty( $g['modified'] ) ) : ?>
							<?php /* translators: %s: time span, e.g. "2 hours". */ ?>
							<span title="<?php esc_attr_e( 'Last edited', 'screenroom' ); ?>"><?php self::the_icon( 'edit' ); ?><?php echo esc_html( sprintf( __( 'Edited %s ago', 'screenroom' ), human_time_diff( (int) $g['modified'] ) ) ); ?></span>
						<?php endif; ?>
					</span>
				</span>
				<button type="button" class="vsfya-galinfo-x" data-vsfy-galinfo-close aria-label="<?php esc_attr_e( 'Close', 'screenroom' ); ?>"><?php self::the_icon( 'close' ); ?></button>
			</div>
			<div class="vsfya-galinfo-tabs" role="tablist">
				<button type="button" role="tab" aria-selected="true" aria-controls="<?php echo esc_attr( $id . '-pages' ); ?>" data-vsfy-galtab="pages"><?php self::the_icon( 'doc' ); ?><?php esc_html_e( 'Pages', 'screenroom' ); ?><b><?php echo esc_html( number_format_i18n( count( $c['pages'] ) ) ); ?></b></button>
				<?php if ( $quick_lay || null !== $pool ) : ?>
					<button type="button" role="tab" aria-selected="false" aria-controls="<?php echo esc_attr( $id . '-quick' ); ?>" data-vsfy-galtab="quick"><?php self::the_icon( 'sparkle' ); ?><?php esc_html_e( 'Quick changes', 'screenroom' ); ?></button>
				<?php endif; ?>
				<button type="button" role="tab" aria-selected="false" aria-controls="<?php echo esc_attr( $id . '-embed' ); ?>" data-vsfy-galtab="embed"><?php self::the_icon( 'code' ); ?><?php esc_html_e( 'Embed', 'screenroom' ); ?></button>
				<button type="button" role="tab" aria-selected="false" aria-controls="<?php echo esc_attr( $id . '-details' ); ?>" data-vsfy-galtab="details"><?php self::the_icon( 'info' ); ?><?php esc_html_e( 'Details', 'screenroom' ); ?></button>
			</div>
			<div class="vsfya-galinfo-body">
				<section class="vsfya-galinfo-panel" role="tabpanel" id="<?php echo esc_attr( $id . '-pages' ); ?>" data-vsfy-galtab-panel="pages">
					<?php // The new page sits up here: with many pages it would be out of sight at the end of the list. ?>
					<div class="vsfya-galinfo-lead">
						<span><?php esc_html_e( 'Pages and posts that show this gallery.', 'screenroom' ); ?></span>
						<?php if ( current_user_can( 'edit_pages' ) ) : ?>
							<span class="vsfya-galinfo-adds">
								<button type="button" class="vsfya-galinfo-add" data-vsfy-place-open aria-expanded="false"><?php self::the_icon( 'doc' ); ?><?php esc_html_e( 'Add to a page', 'screenroom' ); ?></button>
								<a class="vsfya-galinfo-add" href="<?php echo esc_url( self::make_page_url( $slug ) ); ?>"><?php self::the_icon( 'plus' ); ?><?php esc_html_e( 'New page', 'screenroom' ); ?></a>
							</span>
						<?php endif; ?>
					</div>
					<?php if ( current_user_can( 'edit_pages' ) ) : ?>
						<?php // Pick a page that exists: the gallery goes to its end, the page stays as it is otherwise. ?>
						<div class="vsfya-galinfo-place" data-vsfy-place hidden>
							<label class="vsfya-galinfo-place-q"><?php self::the_icon( 'search' ); ?><input type="search" data-vsfy-place-q placeholder="<?php esc_attr_e( 'Search pages', 'screenroom' ); ?>" aria-label="<?php esc_attr_e( 'Search pages', 'screenroom' ); ?>" autocomplete="off"></label>
							<ul class="vsfya-galinfo-place-list" data-vsfy-place-list></ul>
							<p class="vsfya-galinfo-place-hint"><?php esc_html_e( 'The gallery goes to the end of the page. Move it there in the editor if you like.', 'screenroom' ); ?></p>
						</div>
					<?php endif; ?>
					<p class="vsfya-galinfo-placed" data-vsfy-placed aria-live="polite" hidden></p>
					<?php if ( $c['pages'] ) : ?>
						<ul class="vsfya-galinfo-pages" data-vsfy-pages-list>
							<?php foreach ( $c['pages'] as $page ) : ?>
								<li>
									<span><?php echo esc_html( $page['title'] ); ?></span>
									<a class="vsfya-galinfo-act" href="<?php echo esc_url( (string) get_permalink( $page['id'] ) ); ?>" target="_blank" rel="noopener" title="<?php esc_attr_e( 'Open page', 'screenroom' ); ?>"><?php self::the_icon( 'eye' ); ?><span><?php esc_html_e( 'Open page', 'screenroom' ); ?></span></a>
									<?php $edit = get_edit_post_link( $page['id'] ); ?>
									<?php if ( $edit ) : ?>
										<a class="vsfya-galinfo-act" href="<?php echo esc_url( $edit ); ?>" title="<?php esc_attr_e( 'Edit', 'screenroom' ); ?>"><?php self::the_icon( 'edit' ); ?><span><?php esc_html_e( 'Edit', 'screenroom' ); ?></span></a>
									<?php endif; ?>
								</li>
							<?php endforeach; ?>
						</ul>
					<?php else : ?>
						<p class="vsfya-galinfo-none"><?php esc_html_e( 'Not on any page yet', 'screenroom' ); ?></p>
					<?php endif; ?>
				</section>
				<?php if ( $quick_lay || null !== $pool ) : ?>
					<section class="vsfya-galinfo-panel vsfya-galinfo-quick" role="tabpanel" id="<?php echo esc_attr( $id . '-quick' ); ?>" data-vsfy-galtab-panel="quick" hidden>
						<p class="vsfya-galinfo-lead"><?php esc_html_e( 'Saved at once – for more, open the studio.', 'screenroom' ); ?><span class="vsfya-galinfo-saved" data-vsfy-quick-saved aria-live="polite"></span></p>
						<?php if ( $quick_lay ) : ?>
							<div class="vsfya-galinfo-lays" role="radiogroup" aria-label="<?php esc_attr_e( 'Layout', 'screenroom' ); ?>">
								<?php foreach ( $quick_lay as $lay ) : ?>
									<?php $label = preg_replace( '/ · Pro$/', '', isset( $layouts[ $lay ] ) ? $layouts[ $lay ][0] : $lay ); ?>
									<?php if ( 'custom' === $lay && $lay !== $g['layout'] && ! self::has_own_layout( $g ) ) : ?>
										<?php // Without a layout of its own the gallery would show the starting pattern: build it first. ?>
										<a class="vsfya-galinfo-lay is-off" href="<?php echo esc_url( $edit_url ); ?>" title="<?php esc_attr_e( 'This gallery has no layout of its own yet. Build one in the studio first.', 'screenroom' ); ?>"><?php self::the_icon( self::layout_icon( $lay ) ); ?><span><?php echo esc_html( $label ); ?></span><small><?php esc_html_e( 'Build in the studio', 'screenroom' ); ?></small></a>
									<?php else : ?>
										<button type="button" class="vsfya-galinfo-lay" role="radio" aria-checked="<?php echo $lay === $g['layout'] ? 'true' : 'false'; ?>" data-vsfy-quick-layout="<?php echo esc_attr( $lay ); ?>" data-label="<?php echo esc_attr( $label ); ?>"><?php self::the_icon( self::layout_icon( $lay ) ); ?><span><?php echo esc_html( $label ); ?></span></button>
									<?php endif; ?>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
						<?php if ( null !== $pool && $pool > 1 ) : ?>
							<?php $now = min( (int) $g['count'], $pool ); ?>
							<div class="vsfya-galinfo-count">
								<div class="vsfya-galinfo-count-top">
									<span><?php esc_html_e( 'Videos shown', 'screenroom' ); ?></span>
									<?php /* translators: 1: videos shown, 2: videos available. */ ?>
									<b data-vsfy-quick-out data-of="<?php echo esc_attr( __( '%1$s of %2$s available', 'screenroom' ) ); ?>" data-pool="<?php echo esc_attr( (string) $pool ); ?>"><?php echo esc_html( sprintf( __( '%1$s of %2$s available', 'screenroom' ), number_format_i18n( $now ), number_format_i18n( $pool ) ) ); ?></b>
								</div>
								<input type="range" min="1" max="<?php echo esc_attr( (string) $pool ); ?>" value="<?php echo esc_attr( (string) $now ); ?>" data-vsfy-quick-count aria-label="<?php esc_attr_e( 'Videos shown', 'screenroom' ); ?>" style="--p: <?php echo esc_attr( (string) ( $pool > 1 ? round( ( $now - 1 ) / ( $pool - 1 ) * 100 ) : 100 ) ); ?>%">
							</div>
						<?php endif; ?>
					</section>
				<?php endif; ?>
				<section class="vsfya-galinfo-panel" role="tabpanel" id="<?php echo esc_attr( $id . '-embed' ); ?>" data-vsfy-galtab-panel="embed" hidden>
					<button type="button" class="vsfya-galinfo-code" data-vsfy-copy="<?php echo esc_attr( $code ); ?>"><code><?php echo esc_html( $code ); ?></code><b><?php self::the_icon( 'copy' ); ?><span><?php esc_html_e( 'Copy', 'screenroom' ); ?></span></b></button>
					<p class="vsfya-galinfo-hint"><?php esc_html_e( 'Tip: In the block editor, add the “Screenroom” block and pick a gallery – no shortcode needed.', 'screenroom' ); ?> <?php echo esc_html( __( 'Paste it where the gallery should appear: a “Shortcode” block, Elementor’s “Shortcode” widget or any other page builder.', 'screenroom' ) ); ?></p>
				</section>
				<section class="vsfya-galinfo-panel" role="tabpanel" id="<?php echo esc_attr( $id . '-details' ); ?>" data-vsfy-galtab-panel="details" hidden>
					<dl class="vsfya-galinfo-facts">
						<?php foreach ( $facts as $fact ) : ?>
							<div><?php self::the_icon( $fact[0] ); ?><dt><?php echo esc_html( $fact[1] ); ?></dt><dd><?php echo esc_html( $fact[2] ); ?></dd></div>
						<?php endforeach; ?>
					</dl>
					<?php if ( $c['error'] ) : ?>
						<p class="vsfya-galinfo-warn"><?php self::the_icon( 'warn' ); ?><?php echo esc_html( $c['error'] ); ?></p>
					<?php endif; ?>
				</section>
			</div>
			<div class="vsfya-galinfo-foot">
				<a class="vsfya-btn vsfya-btn--primary" href="<?php echo esc_url( $edit_url ); ?>"><?php self::the_icon( 'edit' ); ?><?php esc_html_e( 'Edit in the studio', 'screenroom' ); ?></a>
				<a class="vsfya-btn" href="<?php echo esc_url( $copy_url ); ?>"><?php self::the_icon( 'duplicate' ); ?><?php esc_html_e( 'Duplicate', 'screenroom' ); ?></a>
				<button type="button" class="vsfya-btn vsfya-galinfo-del" data-vsfy-galinfo-del><?php self::the_icon( 'trash' ); ?><?php esc_html_e( 'Delete', 'screenroom' ); ?></button>
			</div>
		</dialog>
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
		<section class="vsfya-hero vsfya-hero--stage">
			<div>
				<p class="vsfya-buddy-eyebrow"><?php esc_html_e( 'Welcome', 'screenroom' ); ?></p>
				<h2><?php echo $again ? esc_html__( 'Your next video gallery – in three easy steps.', 'screenroom' ) : esc_html__( 'Your first video gallery – in three easy steps.', 'screenroom' ); ?></h2>
				<p><?php esc_html_e( 'No API key, no Google account – and a live preview for every change.', 'screenroom' ); ?></p>
				<?php // A look ahead at the three steps of the guide, not three doors: until 2.9.0 step 2 led to the Design tab and step 3 to an empty new page without the gallery. The one button below leads into them. ?>
				<ol class="vsfya-wsteps">
					<li><span class="vsfya-wstep"><span class="vsfya-wstep-ic"><?php self::the_icon( 'play' ); ?><b>1</b></span><strong><?php esc_html_e( 'Pick videos', 'screenroom' ); ?></strong><span><?php esc_html_e( 'Channel, playlist or favorites', 'screenroom' ); ?></span></span></li>
					<li><span class="vsfya-wstep"><span class="vsfya-wstep-ic"><?php self::the_icon( 'palette' ); ?><b>2</b></span><strong><?php esc_html_e( 'Choose the look', 'screenroom' ); ?></strong><span><?php esc_html_e( 'Slider, player, grid or single', 'screenroom' ); ?></span></span></li>
					<li><span class="vsfya-wstep"><span class="vsfya-wstep-ic"><?php self::the_icon( 'block' ); ?><b>3</b></span><strong><?php esc_html_e( 'Add it to a page', 'screenroom' ); ?></strong><span><?php esc_html_e( 'Block or shortcode', 'screenroom' ); ?></span></span></li>
				</ol>
				<span class="vsfya-buddy-actions"><a class="vsfya-btn vsfya-btn--primary vsfya-btn--lg" href="<?php echo esc_url( self::studio_url( $slug ) ); ?>"><?php esc_html_e( 'Let’s go', 'screenroom' ); ?><?php self::the_icon( 'arrow' ); ?></a>
				<?php if ( '' !== self::video_url() ) : ?>
					<a class="vsfya-btn vsfya-btn--lg vsfya-hero-video" href="<?php echo esc_url( self::video_url() ); ?>" target="_blank" rel="noopener"<?php echo self::tutorial_attrs(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in tutorial_attrs(). ?>><span class="vsfya-hero-video-play" aria-hidden="true"></span><?php esc_html_e( 'Rather watch? Every step in the video', 'screenroom' ); ?></a>
				<?php endif; ?></span>
				<ul class="vsfya-trust vsfya-trust--light">
					<li><?php self::the_icon( 'server' ); ?><?php esc_html_e( 'Loads nothing from YouTube when a page opens', 'screenroom' ); ?></li>
					<li><?php self::the_icon( 'shield' ); ?><?php esc_html_e( 'No connection to Google before the click', 'screenroom' ); ?></li>
					<li><?php self::the_icon( 'refresh' ); ?><?php esc_html_e( 'New videos appear automatically', 'screenroom' ); ?></li>
				</ul>
			</div>
			<?php self::hero_flow(); ?>
		</section>
		<?php
	}

	/**
	 * The welcome picture as a small coverflow: our own videos and the two drawn ones, the first video in front, its
	 * neighbours tilted left and right. Arrows, dots, keys, a swipe or a click on a side card turn it (admin.js); a
	 * click on the video in front plays it in the lightbox. Nothing loads from YouTube before that click.
	 */
	private static function hero_flow() {
		$cards = array();
		foreach ( self::hero_videos() as $v ) {
			$cards[] = $v;
		}
		foreach ( array( 'night', 'dusk', 'hills' ) as $art ) {
			if ( count( $cards ) >= 3 ) {
				break;
			}
			$cards[] = $art;
		}
		// The first video in the middle: one card before it on the left.
		$n     = count( $cards );
		$first = $n > 1 ? 1 : 0;
		if ( $n > 1 ) {
			$last = array_pop( $cards );
			array_unshift( $cards, $last );
		}
		?>
		<?php
		$pos = static function ( $i ) use ( $first, $n ) {
			$d = ( ( $i - $first ) % $n + $n ) % $n;
			return $d > $n / 2 ? $d - $n : $d;
		};
		?>
		<div class="vsfya-hero-art vsfya-flow" data-vsfy-flow data-current="<?php echo esc_attr( (string) $first ); ?>" tabindex="0" role="group" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Video guides', 'screenroom' ); ?>">
			<div class="vsfya-flow-stage">
				<?php foreach ( $cards as $i => $c ) : ?>
					<?php if ( is_array( $c ) ) : ?>
						<a class="vsfya-flow-card vsfya-hero-vid" data-vsfy-flow-card data-pos="<?php echo esc_attr( (string) $pos( $i ) ); ?>" href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . $c[0] ); ?>" target="_blank" rel="noopener"<?php echo self::play_attrs( $c[0], $c[1] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in play_attrs(). ?>>
							<span class="vsfya-hero-vid-chip"><?php esc_html_e( 'Video guide', 'screenroom' ); ?></span>
							<span class="vsfya-hero-vid-play" aria-hidden="true"></span>
							<span class="vsfya-hero-vid-t"><?php echo esc_html( $c[1] ); ?></span>
						</a>
					<?php else : ?>
						<span class="vsfya-flow-card vsfya-flow-art" data-vsfy-flow-card data-pos="<?php echo esc_attr( (string) $pos( $i ) ); ?>" aria-hidden="true"><?php echo self::hero_art( $c ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG markup. ?></span>
					<?php endif; ?>
				<?php endforeach; ?>
			</div>
			<?php if ( $n > 1 ) : ?>
				<div class="vsfya-flow-nav">
					<button type="button" class="vsfya-flow-btn" data-vsfy-flow-go="-1" aria-label="<?php esc_attr_e( 'Previous', 'screenroom' ); ?>"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M12.5 4.5 7 10l5.5 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
					<span class="vsfya-flow-dots">
						<?php for ( $i = 0; $i < $n; $i++ ) : ?>
							<button type="button" class="vsfya-flow-dot" data-vsfy-flow-to="<?php echo esc_attr( (string) $i ); ?>" aria-label="<?php /* translators: %d: number of the card */ echo esc_attr( sprintf( __( 'Card %d', 'screenroom' ), $i + 1 ) ); ?>"></button>
						<?php endfor; ?>
					</span>
					<button type="button" class="vsfya-flow-btn" data-vsfy-flow-go="1" aria-label="<?php esc_attr_e( 'Next', 'screenroom' ); ?>"><svg viewBox="0 0 20 20" aria-hidden="true"><path d="M7.5 4.5 13 10l-5.5 5.5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * The drawn pictures of the welcome (the same as in the icon): a mountain by moonlight, the sea at sunset, hills at dusk.
	 *
	 * @param string $art night, dusk or hills.
	 * @return string SVG.
	 */
	private static function hero_art( $art ) {
		$svg = '<svg viewBox="0 0 300 169" preserveAspectRatio="xMidYMid slice" focusable="false">';
		if ( 'night' === $art ) {
			$svg .= '<defs><linearGradient id="vsfya-fa-n" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#1f3f8f"/><stop offset="1" stop-color="#3fa7c9"/></linearGradient></defs>'
				. '<rect width="300" height="169" fill="url(#vsfya-fa-n)"/><circle cx="68" cy="48" r="18" fill="#eaf3ff"/>'
				. '<path d="M0 169 L106 63 L157 114 L197 80 L300 149 V169 Z" fill="#14285e"/><path d="M106 63 L129 86 L109 80 L91 86 Z" fill="#eaf3ff" opacity=".9"/>'
				. '<path d="M0 169 C71 149 171 152 300 163 V169 Z" fill="#0d1a42"/>';
		} elseif ( 'dusk' === $art ) {
			$svg .= '<defs><linearGradient id="vsfya-fa-d" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ff7ab6"/><stop offset="1" stop-color="#ffb46b"/></linearGradient></defs>'
				. '<rect width="300" height="169" fill="url(#vsfya-fa-d)"/><circle cx="211" cy="80" r="28" fill="#fff3c4"/><rect y="97" width="300" height="72" fill="#6a3a8a"/>'
				. '<path d="M34 117 H137 M171 117 H251 M86 137 H214 M23 154 H100 M157 154 H280" stroke="#ffd2a0" stroke-opacity=".7" stroke-width="5" stroke-linecap="round"/>';
		} else {
			$svg .= '<defs><linearGradient id="vsfya-fa-h" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#5b6cff"/><stop offset=".55" stop-color="#c46bd6"/><stop offset="1" stop-color="#ff9a6b"/></linearGradient>'
				. '<linearGradient id="vsfya-fa-s" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ffe7a8"/><stop offset="1" stop-color="#ffb36b"/></linearGradient></defs>'
				. '<rect width="300" height="169" fill="url(#vsfya-fa-h)"/><circle cx="206" cy="72" r="34" fill="url(#vsfya-fa-s)"/>'
				. '<path d="M0 132 C60 92 116 100 160 122 C204 144 248 114 300 100 V169 H0 Z" fill="#2b2f6b" opacity=".85"/><path d="M0 150 C80 128 170 132 300 144 V169 H0 Z" fill="#171a42"/>';
		}
		return $svg . '</svg>';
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
				<section class="vsfs-sect" data-vsfs-sect="source" data-devenzi-helfer-ort="screenroom/studio.quelle">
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

				<section class="vsfs-sect" data-vsfs-sect="selection" data-devenzi-helfer-ort="screenroom/studio.auswahl">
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

				<section class="vsfs-sect" data-vsfs-sect="filter" data-devenzi-helfer-ort="screenroom/studio.filter" data-vsfy-panel="<?php echo esc_attr( self::feed_like_sources() ); ?>">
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
							<span class="vsfya-row-label"><?php self::the_icon( 'progress' ); ?><?php esc_html_e( 'Progress', 'screenroom' ); ?></span>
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
							self::toggle( $n . '[look][autoplay]', $look['autoplay'], __( 'Slider moves on by itself', 'screenroom' ), __( 'Every 4 seconds – pauses as soon as someone points at it.', 'screenroom' ), 'play' );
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
					/**
					 * Fires to add options of a layout below the layout tiles.
					 *
					 * @param array  $g Gallery.
					 * @param string $n Field name prefix.
					 */
					do_action( 'devenzi_video_admin_layout_fields', $g, $n );
					?>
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
