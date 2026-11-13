<?php
/**
 * Admin: the "Videos" tab, a library of every video the galleries have loaded.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the video library.
 */
trait Devenzi_Video_Admin_Library {

	/**
	 * Renders the "Videos" tab with selectable tiles and a bulk action bar.
	 */
	private static function tab_library() {
		$lib       = Devenzi_Video_Library::all();
		$hidden    = array_flip( Devenzi_Video_Library::hidden() );
		$galleries = Devenzi_Video_Settings::galleries();
		$usage     = self::usage();

		$in    = array();
		$pages = array();
		foreach ( $galleries as $slug => $g ) {
			foreach ( (array) Devenzi_Video_Sources::items( $g ) as $item ) {
				$in[ $item['id'] ][ $slug ] = $g['name'] ? $g['name'] : $slug;
				foreach ( isset( $usage[ $slug ] ) ? $usage[ $slug ] : array() as $page ) {
					$pages[ $item['id'] ][ $page['id'] ] = true;
				}
			}
		}

		$sources = array();
		$counts  = array(
			'all'    => count( $lib ),
			'used'   => 0,
			'unused' => 0,
			'hidden' => 0,
		);
		foreach ( $lib as $id => $v ) {
			foreach ( $v['from'] as $key => $label ) {
				$sources[ $key ] = isset( $sources[ $key ] ) && '' !== $sources[ $key ] ? $sources[ $key ] : $label;
			}
			++$counts[ isset( $in[ $id ] ) ? 'used' : 'unused' ];
			if ( isset( $hidden[ $id ] ) ) {
				++$counts['hidden'];
			}
		}
		$shows = array(
			'all'    => __( 'All', 'screenroom' ),
			'used'   => __( 'In a gallery', 'screenroom' ),
			'unused' => __( 'In no gallery', 'screenroom' ),
			'hidden' => __( 'Hidden everywhere', 'screenroom' ),
		);
		$own   = array();
		foreach ( $galleries as $slug => $g ) {
			if ( 'manual' === $g['source'] ) {
				$own[] = array(
					'slug'  => $slug,
					'name'  => $g['name'] ? $g['name'] : $slug,
					'count' => count( (array) $g['videos'] ),
				);
			}
		}
		?>
		<?php if ( ! $lib ) : ?>
			<div class="vsfya-card vsfya-empty vsfya-lib-empty">
				<div class="vsfya-empty-ghost" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></div>
				<div class="vsfya-empty-note">
					<span class="vsfya-empty-ic"><?php self::the_icon( 'play' ); ?></span>
					<div class="vsfya-empty-text">
						<strong><?php esc_html_e( 'No videos yet', 'screenroom' ); ?></strong>
						<?php esc_html_e( 'As soon as a gallery has loaded videos, they are collected here – to reuse them in other galleries.', 'screenroom' ); ?>
						<p><a class="vsfya-btn vsfya-btn--primary vsfya-btn--sm" href="<?php echo esc_url( self::studio_url( '' ) ); ?>"><?php self::the_icon( 'plus' ); ?><?php esc_html_e( 'New gallery', 'screenroom' ); ?></a></p>
					</div>
				</div>
			</div>
			<?php
			return;
		endif;
		?>

		<div class="vsfya-lib" data-vsfy-lib data-own="<?php echo esc_attr( wp_json_encode( $own ) ); ?>">
			<div class="vsfya-card vsfya-lib-bar" id="vsfya-lib-bar">
				<label class="vsfya-lib-search">
					<?php self::the_icon( 'search' ); ?>
					<input type="search" data-vsfy-lib-q placeholder="<?php esc_attr_e( 'Search titles', 'screenroom' ); ?>" aria-label="<?php esc_attr_e( 'Search titles', 'screenroom' ); ?>">
				</label>
				<div class="vsfya-lib-chips" role="group" aria-label="<?php esc_attr_e( 'Show', 'screenroom' ); ?>">
					<?php foreach ( $shows as $key => $label ) : ?>
						<button type="button" class="vsfya-lib-chip<?php echo 'all' === $key ? ' is-on' : ''; ?>" data-vsfy-lib-show="<?php echo esc_attr( $key ); ?>" aria-pressed="<?php echo 'all' === $key ? 'true' : 'false'; ?>"<?php echo 'hidden' === $key && ! $counts['hidden'] ? ' hidden' : ''; ?>><?php echo esc_html( $label ); ?> <b><?php echo esc_html( number_format_i18n( $counts[ $key ] ) ); ?></b></button>
					<?php endforeach; ?>
				</div>
				<?php if ( count( $sources ) > 1 ) : ?>
					<div class="vsfya-lib-chips vsfya-lib-chips--src" role="group" aria-label="<?php esc_attr_e( 'Source', 'screenroom' ); ?>">
						<?php foreach ( $sources as $key => $label ) : ?>
							<?php $src = self::library_source( $key, $label ); ?>
							<button type="button" class="vsfya-lib-chip" data-vsfy-lib-src="<?php echo esc_attr( $key ); ?>" aria-pressed="false"><?php self::the_icon( $src[0] ); ?><?php echo esc_html( $src[1] ); ?></button>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
			</div>

			<ul class="vsfya-lib-grid">
				<?php
				foreach ( $lib as $id => $v ) :
					$used  = isset( $in[ $id ] ) ? $in[ $id ] : array();
					$title = '' !== $v['title'] ? Devenzi_Video_Render::clean_title( $v['title'] ) : $id;
					$thumb = Devenzi_Video_Thumbs::url( $id, 'small', true );
					$n     = isset( $pages[ $id ] ) ? count( $pages[ $id ] ) : 0;
					?>
					<li class="vsfya-vid<?php echo isset( $hidden[ $id ] ) ? ' is-hidden' : ''; ?>" data-vsfy-vid="<?php echo esc_attr( $id ); ?>" data-q="<?php echo esc_attr( Devenzi_Video_Settings::lower( $title ) ); ?>" data-src="<?php echo esc_attr( implode( ' ', array_keys( $v['from'] ) ) ); ?>" data-used="<?php echo $used ? '1' : '0'; ?>" data-live="<?php echo $v['live'] ? '1' : '0'; ?>">
						<button type="button" class="vsfya-vid-pick" aria-pressed="false">
							<span class="vsfya-vid-thumb">
								<?php if ( $thumb ) : ?>
									<img src="<?php echo esc_url( $thumb ); ?>" alt="" loading="lazy">
								<?php endif; ?>
								<span class="vsfya-vid-check"><?php self::the_icon( 'check' ); ?></span>
								<?php if ( $v['short'] ) : ?>
									<span class="vsfya-vid-flag"><?php esc_html_e( 'Short', 'screenroom' ); ?></span>
								<?php endif; ?>
								<span class="vsfya-vid-off"><?php self::the_icon( 'ban' ); ?><?php esc_html_e( 'Hidden everywhere', 'screenroom' ); ?></span>
							</span>
							<span class="vsfya-vid-title"><?php echo esc_html( $title ); ?></span>
						</button>
						<div class="vsfya-vid-meta">
							<span class="vsfya-vid-date">
								<?php
								echo esc_html( $v['published'] ? date_i18n( get_option( 'date_format' ), $v['published'] ) : __( 'Added by link', 'screenroom' ) );
								if ( $n ) {
									/* translators: %d: number of pages. */
									echo ' · ' . esc_html( sprintf( _n( 'on %d page', 'on %d pages', $n, 'screenroom' ), $n ) );
								}
								?>
							</span>
							<a class="vsfya-vid-yt" href="<?php echo esc_url( self::watch_url( $id ) ); ?>" target="_blank" rel="noopener" title="<?php esc_attr_e( 'Watch on YouTube', 'screenroom' ); ?>" aria-label="<?php esc_attr_e( 'Watch on YouTube', 'screenroom' ); ?>"><?php self::the_icon( 'next' ); ?></a>
						</div>
						<div class="vsfya-vid-in" data-vsfy-vid-in>
							<?php if ( $used ) : ?>
								<?php foreach ( array_slice( $used, 0, 2, true ) as $slug => $name ) : ?>
									<a class="vsfya-chip vsfya-chip--accent" href="<?php echo esc_url( self::studio_url( $slug ) ); ?>"><?php self::the_icon( 'grid' ); ?><?php echo esc_html( $name ); ?></a>
								<?php endforeach; ?>
								<?php if ( count( $used ) > 2 ) : ?>
									<span class="vsfya-chip" title="<?php echo esc_attr( implode( ', ', array_slice( $used, 2 ) ) ); ?>">+<?php echo esc_html( number_format_i18n( count( $used ) - 2 ) ); ?></span>
								<?php endif; ?>
							<?php else : ?>
								<span class="vsfya-chip"><?php esc_html_e( 'In no gallery', 'screenroom' ); ?></span>
							<?php endif; ?>
						</div>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="vsfya-lib-none" data-vsfy-lib-none hidden><?php esc_html_e( 'No video matches.', 'screenroom' ); ?></p>

			<div class="vsfya-lib-sel" data-vsfy-lib-sel hidden>
				<span class="vsfya-lib-sel-n"><b data-vsfy-lib-n>0</b> <?php esc_html_e( 'picked', 'screenroom' ); ?></span>
				<button type="button" class="vsfya-btn vsfya-btn--primary vsfya-btn--sm" data-vsfy-lib-do="gallery"><?php self::the_icon( 'plus' ); ?><?php esc_html_e( 'New gallery', 'screenroom' ); ?></button>
				<button type="button" class="vsfya-btn vsfya-btn--sm" data-vsfy-lib-do="add"><?php self::the_icon( 'grid' ); ?><?php esc_html_e( 'Add to gallery', 'screenroom' ); ?></button>
				<button type="button" class="vsfya-btn vsfya-btn--sm" data-vsfy-lib-do="hide"><?php self::the_icon( 'ban' ); ?><span><?php esc_html_e( 'Hide everywhere', 'screenroom' ); ?></span></button>
				<button type="button" class="vsfya-btn vsfya-btn--sm" data-vsfy-lib-do="forget" hidden><?php self::the_icon( 'trash' ); ?><?php esc_html_e( 'Remove from library', 'screenroom' ); ?></button>
				<button type="button" class="vsfya-icon-btn" data-vsfy-lib-do="clear" title="<?php esc_attr_e( 'Clear selection', 'screenroom' ); ?>" aria-label="<?php esc_attr_e( 'Clear selection', 'screenroom' ); ?>"><?php self::the_icon( 'close' ); ?></button>
			</div>
		</div>
		<?php
	}

	/**
	 * Returns icon and display name of a library source.
	 *
	 * @param string $key   Feed key, or "manual".
	 * @param string $label Name of the feed (may be empty).
	 * @return array [ icon, name ]
	 */
	public static function library_source( $key, $label ) {
		if ( 'manual' === $key ) {
			return array( 'link', __( 'Added by link', 'screenroom' ) );
		}
		if ( 0 === strpos( $key, 'channel:' ) ) {
			return array( 'user', '' !== $label ? $label : __( 'Channel', 'screenroom' ) );
		}
		if ( 0 === strpos( $key, 'playlist:' ) ) {
			return array( 'list', '' !== $label ? $label : __( 'Playlist', 'screenroom' ) );
		}
		return array( 'layers', '' !== $label ? $label : $key );
	}

	/**
	 * REST: the library for the editor's video picker.
	 *
	 * @return WP_REST_Response
	 */
	public static function rest_library() {
		$out = array();
		foreach ( Devenzi_Video_Library::all() as $id => $v ) {
			$out[] = array(
				'id'    => (string) $id,
				'title' => '' !== $v['title'] ? Devenzi_Video_Render::clean_title( $v['title'] ) : (string) $id,
				'thumb' => Devenzi_Video_Thumbs::url( $id, 'small', true ),
				'date'  => $v['published'] ? date_i18n( get_option( 'date_format' ), $v['published'] ) : '',
				'url'   => self::watch_url( $id ),
			);
		}
		return rest_ensure_response( $out );
	}

	/**
	 * REST: bulk actions on picked videos (new gallery, add, hide, forget).
	 *
	 * @param WP_REST_Request $request Request (do, ids[], slug, hide).
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_library_do( WP_REST_Request $request ) {
		$ids = array_values( array_unique( array_filter( array_map( array( 'Devenzi_Video_Feed', 'video_id' ), (array) $request->get_param( 'ids' ) ) ) ) );
		if ( ! $ids ) {
			return new WP_Error( 'devenzi_video_ids', __( 'Pick at least one video.', 'screenroom' ), array( 'status' => 400 ) );
		}

		switch ( $request['do'] ) {
			case 'gallery':
				Devenzi_Video_Library::lend_titles( $ids );
				// Start from new_gallery(); sanitize_gallery() would read missing toggles as off.
				$g           = Devenzi_Video_Settings::new_gallery();
				$g['name']   = __( 'Hand-picked videos', 'screenroom' );
				$g['source'] = 'manual';
				$g['videos'] = Devenzi_Video_Settings::parse_video_list( $ids );
				$slug        = Devenzi_Video_Settings::unique_slug( $g['name'] );
				Devenzi_Video_Settings::save_gallery( $slug, $g );
				Devenzi_Video_Plugin::refresh_now();
				return rest_ensure_response(
					array(
						'url'  => self::studio_url( $slug ),
						'left' => max( 0, count( $ids ) - Devenzi_Video_Settings::MAX_MANUAL ),
					)
				);

			case 'add':
				$slug = sanitize_key( (string) $request->get_param( 'slug' ) );
				$g    = Devenzi_Video_Settings::gallery( $slug );
				if ( ! $g || 'manual' !== $g['source'] ) {
					return new WP_Error( 'devenzi_video_gallery', __( 'Videos can only be added to a gallery with “Own selection”.', 'screenroom' ), array( 'status' => 400 ) );
				}
				$new = array_values( array_diff( $ids, (array) $g['videos'] ) );
				// A hand-picked list holds MAX_MANUAL videos; what does not fit is named, not dropped silently.
				$room = max( 0, Devenzi_Video_Settings::MAX_MANUAL - count( (array) $g['videos'] ) );
				$left = max( 0, count( $new ) - $room );
				$new  = array_slice( $new, 0, $room );
				Devenzi_Video_Library::lend_titles( $new );
				$g['videos'] = Devenzi_Video_Settings::parse_video_list( array_merge( (array) $g['videos'], $new ) );
				Devenzi_Video_Settings::save_gallery( $slug, $g );
				Devenzi_Video_Plugin::refresh_now();
				return rest_ensure_response(
					array(
						'added' => count( $new ),
						'left'  => $left,
						'name'  => $g['name'] ? $g['name'] : $slug,
						'url'   => self::studio_url( $slug ),
					)
				);

			case 'hide':
				Devenzi_Video_Library::set_hidden( $ids, (bool) $request->get_param( 'hide' ) );
				return rest_ensure_response( array( 'hidden' => Devenzi_Video_Library::hidden() ) );

			default: // forget.
				return rest_ensure_response( array( 'removed' => Devenzi_Video_Library::forget( $ids ) ) );
		}
	}
}
