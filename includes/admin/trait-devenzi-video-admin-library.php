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
		$rows      = Devenzi_Video_Library::source_overview( Devenzi_Video_Settings::galleries() );
		$manual    = count(
			array_filter(
				$lib,
				static function ( $v ) {
					return isset( $v['from']['manual'] );
				}
			)
		);
		if ( $lib || $rows ) {
			self::library_views( self::library_view(), count( $lib ), count( $rows ) );
		}
		if ( 'sources' === self::library_view() ) {
			self::tab_sources( $rows, $manual );
			return;
		}
		$hidden    = array_flip( Devenzi_Video_Library::hidden() );
		$galleries = Devenzi_Video_Settings::galleries();
		$usage     = self::usage();

		$in    = array();
		$pages = array();
		$gn    = array(); // Gallery => videos it shows and the first of them, for the menu on a card.
		foreach ( $galleries as $slug => $g ) {
			$its         = (array) Devenzi_Video_Sources::items( $g );
			$gn[ $slug ] = array( count( $its ), $its ? $its[0]['id'] : '' );
			foreach ( $its as $item ) {
				$in[ $item['id'] ][ $slug ] = $g['name'] ? $g['name'] : $slug;
				foreach ( isset( $usage[ $slug ] ) ? $usage[ $slug ] : array() as $page ) {
					$pages[ $item['id'] ][ $page['id'] ] = true;
				}
			}
		}

		$sources = array();
		foreach ( $lib as $id => $v ) {
			foreach ( $v['from'] as $key => $label ) {
				$sources[ $key ] = isset( $sources[ $key ] ) && '' !== $sources[ $key ] ? $sources[ $key ] : $label;
			}
		}

		/**
		 * Plays per video on this website in the last 30 days, for filters and sorting.
		 *
		 * @param array|null $clicks Null: nothing counts plays (the group and the figure stay hidden).
		 */
		$clicks = apply_filters( 'devenzi_video_library_clicks', null );
		$clicks = is_array( $clicks ) ? $clicks : null;

		// Filter groups: value => [ label, icon ]. admin.js reads the matching data attributes of each video.
		$groups       = array(
			'status' => array(
				'label'   => __( 'Status', 'screenroom' ),
				'icon'    => 'check',
				'options' => array(
					'used'    => array( __( 'In a gallery', 'screenroom' ), 'grid' ),
					'unused'  => array( __( 'In no gallery', 'screenroom' ), 'grid-off' ),
					'onpage'  => array( __( 'On a page', 'screenroom' ), 'doc' ),
					'offpage' => array( __( 'On no page', 'screenroom' ), 'doc-off' ),
					'hidden'  => array( __( 'Hidden everywhere', 'screenroom' ), 'eye-off' ),
				),
			),
			'kind'   => array(
				'label'   => __( 'Type', 'screenroom' ),
				'icon'    => 'play',
				'options' => array(
					'video' => array( __( 'Videos', 'screenroom' ), 'r16x9' ),
					'short' => array( __( 'Shorts', 'screenroom' ), 'r9x16' ),
				),
			),
		);
		$gallery_opts = array();
		foreach ( $galleries as $slug => $g ) {
			$gallery_opts[ $slug ] = array( $g['name'] ? $g['name'] : $slug, self::layout_icon( $g['layout'] ) ); // its layout's icon
		}
		if ( $gallery_opts ) {
			$groups['gallery'] = array(
				'label'   => __( 'Gallery', 'screenroom' ),
				'icon'    => 'grid',
				'options' => $gallery_opts,
			);
		}
		$source_opts = array();
		foreach ( $sources as $key => $label ) {
			$src                 = self::library_source( $key, $label );
			$source_opts[ $key ] = array( $src[1], $src[0] );
		}
		if ( count( $source_opts ) > 1 ) {
			$groups['source'] = array(
				'label'   => __( 'Source', 'screenroom' ),
				'icon'    => 'link',
				'options' => $source_opts,
			);
		}
		$groups['date']  = array(
			'label'   => __( 'Published', 'screenroom' ),
			'icon'    => 'date',
			'options' => array(
				'd30'    => array( __( 'Last 30 days', 'screenroom' ), 'clock' ),
				'y1'     => array( __( 'Last 12 months', 'screenroom' ), 'date' ),
				'older'  => array( __( 'Older', 'screenroom' ), 'history' ),
				'nodate' => array( __( 'Date unknown', 'screenroom' ), 'help' ),
			),
		);
		$groups['views'] = array(
			'label'   => __( 'Views on YouTube', 'screenroom' ),
			'icon'    => 'eye',
			'options' => array(
				'v1k'     => array( sprintf( /* translators: %s: number. */ __( 'Under %s', 'screenroom' ), number_format_i18n( 1000 ) ), 'bars1' ),
				'v10k'    => array( sprintf( /* translators: 1: number, 2: number. */ __( '%1$s to %2$s', 'screenroom' ), number_format_i18n( 1000 ), number_format_i18n( 10000 ) ), 'bars2' ),
				'v100k'   => array( sprintf( /* translators: 1: number, 2: number. */ __( '%1$s to %2$s', 'screenroom' ), number_format_i18n( 10000 ), number_format_i18n( 100000 ) ), 'bars3' ),
				'vmore'   => array( sprintf( /* translators: %s: number. */ __( 'Over %s', 'screenroom' ), number_format_i18n( 100000 ) ), 'bars4' ),
				'noviews' => array( __( 'Unknown', 'screenroom' ), 'help' ),
			),
		);
		if ( null !== $clicks ) {
			$groups['clicks'] = array(
				'label'   => __( 'Plays on your website', 'screenroom' ),
				'icon'    => 'cursor',
				'options' => array(
					'some' => array( __( 'Played in the last 30 days', 'screenroom' ), 'cursor' ),
					'none' => array( __( 'Not played', 'screenroom' ), 'ban' ),
				),
			);
		}
		$sorts = array(
			'newest' => __( 'Newest first', 'screenroom' ),
			'oldest' => __( 'Oldest first', 'screenroom' ),
			'views'  => __( 'Most viewed', 'screenroom' ),
			'likes'  => __( 'Most liked', 'screenroom' ),
			'title'  => __( 'A–Z', 'screenroom' ),
			'added'  => __( 'Recently added', 'screenroom' ),
		);
		if ( null !== $clicks ) {
			$sorts['clicks'] = __( 'Most played here', 'screenroom' );
		}
		$own  = array();
		$lays = self::admin_layouts() + self::pro_layouts(); // Inactive Pro layouts still need a label.
		$gals = array(); // Every gallery, for the "In galleries" menu on a card: name, studio, takes single videos.
		$hand = array(); // Video => galleries it was added to by hand (those can take it out again).
		foreach ( $galleries as $slug => $g ) {
			$takes  = in_array( $g['source'], Devenzi_Video_Settings::SINGLE_SOURCES, true );
			$lname  = isset( $lays[ $g['layout'] ] ) ? $lays[ $g['layout'] ] : $g['layout'];
			$gals[] = array(
				'slug'   => $slug,
				'name'   => $g['name'] ? $g['name'] : $slug,
				'url'    => self::studio_url( $slug ),
				'own'    => $takes,
				'videos' => $gn[ $slug ][0],
				'layout' => preg_replace( '/ · Pro$/', '', is_array( $lname ) ? (string) reset( $lname ) : (string) $lname ),
				'icon'   => self::icon( self::layout_icon( $g['layout'] ) ),
				'thumb'  => '' !== $gn[ $slug ][1] ? Devenzi_Video_Thumbs::url( $gn[ $slug ][1], 'small', true ) : '',
			);
			if ( $takes ) {
				$own[] = array(
					'slug'  => $slug,
					'name'  => $g['name'] ? $g['name'] : $slug,
					'count' => count( (array) $g['videos'] ),
				);
				foreach ( (array) $g['videos'] as $vid ) {
					$hand[ is_array( $vid ) ? ( $vid['id'] ?? '' ) : (string) $vid ][] = $slug;
				}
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

		<div class="vsfya-lib" data-vsfy-lib data-own="<?php echo esc_attr( wp_json_encode( $own ) ); ?>" data-gals="<?php echo esc_attr( wp_json_encode( $gals ) ); ?>">
			<?php // Left: search and filters. admin.js counts each option against the other filters. ?>
			<aside class="vsfya-card vsfya-lib-side" aria-label="<?php esc_attr_e( 'Filters', 'screenroom' ); ?>">
				<label class="vsfya-lib-search">
					<?php self::the_icon( 'search' ); ?>
					<input type="search" data-vsfy-lib-q placeholder="<?php esc_attr_e( 'Search titles', 'screenroom' ); ?>" aria-label="<?php esc_attr_e( 'Search titles', 'screenroom' ); ?>">
				</label>
				<?php // Only on narrow screens: the groups fold away behind this button. ?>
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
							<button type="button" class="vsfya-fmore" data-vsfy-fmore aria-expanded="false"><?php echo esc_html( sprintf( __( 'Show all %d', 'screenroom' ), count( $info['options'] ) ) ); ?></button>
						<?php endif; ?>
					</section>
				<?php endforeach; ?>
			</aside>

			<div class="vsfya-lib-main">
				<?php // Right: one row over the videos, level with the search. ?>
				<div class="vsfya-lib-tools">
					<span class="vsfya-lib-total"><b data-vsfy-lib-total><?php echo esc_html( number_format_i18n( count( $lib ) ) ); ?></b> <span data-vsfy-lib-word><?php echo esc_html( _n( 'video', 'videos', count( $lib ), 'screenroom' ) ); ?></span></span>
					<?php // Picks every video the filters show; once all are picked it clears instead. ?>
					<button type="button" class="vsfya-lib-all" data-vsfy-lib-do="all"><?php self::the_icon( 'check' ); ?><span><?php esc_html_e( 'Select all', 'screenroom' ); ?></span></button>
					<div class="vsfya-lib-active" data-vsfy-lib-active></div>
					<div class="vsfya-lib-sortwrap">
						<button type="button" class="vsfya-lib-sort" data-vsfy-lib-sort aria-haspopup="true" aria-expanded="false"><?php self::the_icon( 'sort' ); ?><span data-vsfy-lib-sort-label><?php echo esc_html( $sorts['newest'] ); ?></span></button>
						<div class="vsfya-lib-sortmenu" data-vsfy-lib-sortmenu role="menu" hidden>
							<?php foreach ( $sorts as $key => $label ) : ?>
								<button type="button" role="menuitemradio" data-vsfy-sort="<?php echo esc_attr( $key ); ?>" aria-checked="<?php echo 'newest' === $key ? 'true' : 'false'; ?>"><?php echo esc_html( $label ); ?></button>
							<?php endforeach; ?>
						</div>
					</div>
					<span class="vsfya-seg vsfya-seg--icons vsfya-lib-view" role="group" aria-label="<?php echo esc_attr_x( 'View', 'tiles or list', 'screenroom' ); ?>">
						<button type="button" data-vsfy-view="grid" aria-pressed="true" title="<?php esc_attr_e( 'Tiles', 'screenroom' ); ?>"><?php self::the_icon( 'grid' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Tiles', 'screenroom' ); ?></span></button>
						<button type="button" data-vsfy-view="list" aria-pressed="false" title="<?php esc_attr_e( 'List', 'screenroom' ); ?>"><?php self::the_icon( 'rows' ); ?><span class="screen-reader-text"><?php esc_html_e( 'List', 'screenroom' ); ?></span></button>
					</span>
				</div>

			<ul class="vsfya-lib-grid" data-vsfy-lib-grid>
				<?php
				foreach ( $lib as $id => $v ) :
					$used  = isset( $in[ $id ] ) ? $in[ $id ] : array();
					$title = '' !== $v['title'] ? Devenzi_Video_Render::clean_title( $v['title'] ) : $id;
					$thumb = Devenzi_Video_Thumbs::url( $id, 'small', true );
					$n     = isset( $pages[ $id ] ) ? count( $pages[ $id ] ) : 0;
					$likes = isset( $v['likes'] ) ? (int) $v['likes'] : 0;
					$plays = null !== $clicks && isset( $clicks[ $id ] ) ? (int) $clicks[ $id ] : 0;
					?>
					<li class="vsfya-vid<?php echo isset( $hidden[ $id ] ) ? ' is-hidden' : ''; ?>" data-vsfy-vid="<?php echo esc_attr( $id ); ?>" data-q="<?php echo esc_attr( Devenzi_Video_Settings::lower( $title ) ); ?>" data-src="<?php echo esc_attr( implode( ' ', array_keys( $v['from'] ) ) ); ?>" data-used="<?php echo $used ? '1' : '0'; ?>" data-live="<?php echo $v['live'] ? '1' : '0'; ?>" data-galleries="<?php echo esc_attr( implode( ' ', array_keys( $used ) ) ); ?>" data-hand="<?php echo esc_attr( implode( ' ', isset( $hand[ $id ] ) ? $hand[ $id ] : array() ) ); ?>" data-gnames="<?php echo esc_attr( (string) wp_json_encode( array_values( $used ) ) ); ?>" data-pages="<?php echo esc_attr( (string) $n ); ?>" data-kind="<?php echo $v['short'] ? 'short' : 'video'; ?>" data-date="<?php echo esc_attr( (string) (int) $v['published'] ); ?>" data-views="<?php echo esc_attr( (string) (int) $v['views'] ); ?>" data-likes="<?php echo esc_attr( (string) $likes ); ?>" data-added="<?php echo esc_attr( (string) (int) ( $v['added'] ?? 0 ) ); ?>"<?php echo null !== $clicks ? ' data-clicks="' . esc_attr( (string) $plays ) . '"' : ''; ?>>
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
							<?php // Figures as far as known; the title of each says what it counts. ?>
							<span class="vsfya-vid-stats">
								<?php if ( $v['views'] ) : ?>
									<span title="<?php esc_attr_e( 'Views on YouTube', 'screenroom' ); ?>"><?php self::the_icon( 'eye' ); ?><?php echo esc_html( self::short_number( (int) $v['views'] ) ); ?></span>
								<?php endif; ?>
								<?php if ( $likes ) : ?>
									<span title="<?php esc_attr_e( 'Likes on YouTube', 'screenroom' ); ?>"><?php self::the_icon( 'heart' ); ?><?php echo esc_html( self::short_number( $likes ) ); ?></span>
								<?php endif; ?>
								<?php if ( null !== $clicks ) : ?>
									<span title="<?php esc_attr_e( 'Plays on your website, last 30 days', 'screenroom' ); ?>"><?php self::the_icon( 'cursor' ); ?><?php echo esc_html( self::short_number( $plays ) ); ?></span>
								<?php endif; ?>
							</span>
							<a class="vsfya-vid-yt" href="<?php echo esc_url( self::watch_url( $id ) ); ?>" target="_blank" rel="noopener" title="<?php esc_attr_e( 'Watch on YouTube', 'screenroom' ); ?>" aria-label="<?php esc_attr_e( 'Watch on YouTube', 'screenroom' ); ?>"><?php self::the_icon( 'next' ); ?></a>
						</div>
						<div class="vsfya-vid-in" data-vsfy-vid-in>
							<?php // One button whatever the number: no gallery, its name, or how many. A click opens the list with ticks. ?>
							<button type="button" class="vsfya-vid-gals<?php echo $used ? '' : ' is-none'; ?>" data-vsfy-vid-add aria-haspopup="dialog" title="<?php echo esc_attr( $used ? implode( ', ', $used ) : __( 'Add to gallery', 'screenroom' ) ); ?>">
								<?php self::the_icon( $used ? 'grid' : 'plus' ); ?>
								<span><?php echo esc_html( ! $used ? __( 'In no gallery', 'screenroom' ) : ( 1 === count( $used ) ? reset( $used ) : sprintf( /* translators: %d: number of galleries */ _n( 'In %d gallery', 'In %d galleries', count( $used ), 'screenroom' ), count( $used ) ) ) ); ?></span>
								<?php self::the_icon( 'chevron' ); ?>
							</button>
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
		</div>
		<?php
	}

	/**
	 * Which of the two views of the "Videos" tab is asked for.
	 *
	 * @return string videos|sources
	 */
	private static function library_view() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only which view is shown.
		return isset( $_GET['view'] ) && 'sources' === sanitize_key( wp_unslash( $_GET['view'] ) ) ? 'sources' : 'videos';
	}

	/**
	 * The switch between the videos and the sources they come from.
	 *
	 * @param string $view    The view on show.
	 * @param int    $videos  Videos in the library.
	 * @param int    $sources Sources.
	 */
	private static function library_views( $view, $videos, $sources ) {
		$views = array(
			'videos'  => array( 'play', __( 'Videos', 'screenroom' ), $videos, self::url( 'videos' ) ),
			'sources' => array( 'link', __( 'Sources', 'screenroom' ), $sources, self::url( 'videos', array( 'view' => 'sources' ) ) ),
		);
		?>
		<nav class="vsfya-views" aria-label="<?php esc_attr_e( 'Videos or their sources', 'screenroom' ); ?>">
			<?php foreach ( $views as $key => $v ) : ?>
				<a href="<?php echo esc_url( $v[3] ); ?>"<?php echo $key === $view ? ' aria-current="page"' : ''; ?>><?php self::the_icon( $v[0] ); ?><span><?php echo esc_html( $v[1] ); ?></span><b><?php echo esc_html( number_format_i18n( $v[2] ) ); ?></b></a>
			<?php endforeach; ?>
		</nav>
		<?php
	}

	/**
	 * What a source loads, in words.
	 *
	 * @param array $row Row of Devenzi_Video_Library::source_overview().
	 * @return string
	 */
	private static function source_kind( array $row ) {
		if ( 'playlist' === $row['kind'] ) {
			return __( 'Playlist', 'screenroom' );
		}
		switch ( $row['content'] ) {
			case 'shorts':
				return __( 'Channel · only Shorts', 'screenroom' );
			case 'all':
				return __( 'Channel · videos and Shorts', 'screenroom' );
		}
		return __( 'Channel · videos without Shorts', 'screenroom' );
	}

	/**
	 * Whether a loaded source was last checked three rounds ago or longer: the background refresh does not run
	 * ("Help & status" says why).
	 *
	 * @param array $row Row of Devenzi_Video_Library::source_overview().
	 * @return bool
	 */
	private static function source_overdue( array $row ) {
		$steps = array(
			'hourly'     => HOUR_IN_SECONDS,
			'twicedaily' => 12 * HOUR_IN_SECONDS,
			'daily'      => DAY_IN_SECONDS,
		);
		$s     = Devenzi_Video_Settings::general();
		$step  = isset( $steps[ $s['refresh'] ] ) ? $steps[ $s['refresh'] ] : HOUR_IN_SECONDS;
		return $row['loaded'] && $row['fetched'] && time() - $row['fetched'] > 3 * $step;
	}

	/**
	 * A point in time as "3 hours ago", or the date when it is older than a week.
	 *
	 * @param int $time Unix time.
	 * @return string
	 */
	private static function ago( $time ) {
		if ( time() - $time > WEEK_IN_SECONDS ) {
			return date_i18n( get_option( 'date_format' ), $time );
		}
		/* translators: %s: time span, e.g. "5 minutes". */
		return sprintf( __( '%s ago', 'screenroom' ), human_time_diff( $time ) );
	}

	/**
	 * The "Sources" view: every channel and playlist the galleries load, with what each one brought.
	 *
	 * @param array[] $rows   Rows of Devenzi_Video_Library::source_overview().
	 * @param int     $manual Videos added by link.
	 */
	private static function tab_sources( array $rows, $manual ) {
		$usage = self::usage();
		$every = array(
			'hourly'     => __( 'every hour', 'screenroom' ),
			'twicedaily' => __( 'twice a day', 'screenroom' ),
			'daily'      => __( 'once a day', 'screenroom' ),
		);
		$s     = Devenzi_Video_Settings::general();
		$when  = isset( $every[ $s['refresh'] ] ) ? $every[ $s['refresh'] ] : $every['hourly'];
		$live  = array_filter( wp_list_pluck( $rows, 'loaded' ) );
		$old   = count( $rows ) - count( $live );
		$can   = current_user_can( self::cap() );
		?>
		<div class="vsfya-src" data-vsfy-sources>
			<?php if ( ! $rows ) : ?>
				<div class="vsfya-card vsfya-src-empty">
					<span class="vsfya-empty-ic"><?php self::the_icon( 'link' ); ?></span>
					<div>
						<strong><?php esc_html_e( 'No channel or playlist yet', 'screenroom' ); ?></strong>
						<p><?php esc_html_e( 'A gallery with a YouTube channel or playlist adds it here. From then on Screenroom fetches its new videos by itself.', 'screenroom' ); ?></p>
						<p><a class="vsfya-btn vsfya-btn--primary vsfya-btn--sm" href="<?php echo esc_url( self::studio_url( '' ) ); ?>"><?php self::the_icon( 'plus' ); ?><?php esc_html_e( 'New gallery', 'screenroom' ); ?></a></p>
					</div>
				</div>
			<?php else : ?>
				<?php /* translators: %s: how often, e.g. "every hour". */ ?>
				<p class="vsfya-src-intro"><?php echo esc_html( sprintf( __( 'Screenroom asks YouTube %s for the newest videos of these channels and playlists – up to 15 each time. Every video that came in stays under “Videos”, also when it is no longer among the newest.', 'screenroom' ), $when ) ); ?></p>
				<?php
				$printed_old = false;
				echo '<ul class="vsfya-src-list">';
				foreach ( $rows as $row ) :
					if ( ! $row['loaded'] && ! $printed_old ) {
						$printed_old = true;
						echo '</ul>';
						echo '<h3 class="vsfya-src-h">' . esc_html__( 'No longer loaded', 'screenroom' ) . '</h3>';
						echo '<p class="vsfya-src-intro">' . esc_html( _n( 'No gallery loads this source any more. Its videos stay under “Videos” until you remove them there.', 'No gallery loads these sources any more. Their videos stay under “Videos” until you remove them there.', $old, 'screenroom' ) ) . '</p>';
						echo '<ul class="vsfya-src-list is-old">';
					}
					$name  = '' !== $row['name'] ? $row['name'] : ( 'playlist' === $row['kind'] ? __( 'Playlist', 'screenroom' ) : __( 'Channel', 'screenroom' ) );
					$thumb = $row['newest_id'] ? Devenzi_Video_Thumbs::url( $row['newest_id'], 'small', true ) : '';
					$pages = array();
					foreach ( array_keys( $row['galleries'] ) as $slug ) {
						foreach ( isset( $usage[ $slug ] ) ? $usage[ $slug ] : array() as $page ) {
							$pages[ $page['id'] ] = true;
						}
					}
					/**
					 * A line of its own under a source, e.g. how many videos Pro loads through the YouTube API.
					 *
					 * @param string $note Text, or ''.
					 * @param array  $row  The source.
					 */
					$note = (string) apply_filters( 'devenzi_video_source_note', '', $row );
					?>
					<li class="vsfya-card vsfya-src-row<?php echo $row['error'] ? ' has-error' : ''; ?>" data-vsfy-source="<?php echo esc_attr( $row['key'] ); ?>">
						<span class="vsfya-src-thumb">
							<?php if ( $thumb ) : ?>
								<img src="<?php echo esc_url( $thumb ); ?>" alt="" loading="lazy">
							<?php endif; ?>
							<span class="vsfya-src-badge"><?php self::the_icon( 'playlist' === $row['kind'] ? 'list' : 'user' ); ?></span>
						</span>
						<div class="vsfya-src-main">
							<h3 class="vsfya-src-name"><?php echo esc_html( $name ); ?></h3>
							<p class="vsfya-src-kind"><?php echo esc_html( self::source_kind( $row ) ); ?> · <a href="<?php echo esc_url( $row['url'] ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'On YouTube', 'screenroom' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'screenroom' ); ?></span></a></p>
							<div class="vsfya-chips vsfya-src-used">
								<?php if ( $row['galleries'] ) : ?>
									<?php
									// The first four galleries, the rest behind "+N more": a source in many galleries keeps its card small.
									$shown = 0;
									foreach ( $row['galleries'] as $slug => $gname ) :
										$shown++;
										?>
										<a class="vsfya-chip vsfya-chip--accent" href="<?php echo esc_url( self::studio_url( $slug ) ); ?>"<?php echo $shown > 4 ? ' hidden' : ''; ?>><?php self::the_icon( 'grid' ); ?><?php echo esc_html( '' !== trim( (string) $gname ) ? $gname : __( 'Untitled gallery', 'screenroom' ) ); ?></a>
									<?php endforeach; ?>
									<?php if ( $shown > 4 ) : ?>
										<?php /* translators: %d: number of further galleries. */ ?>
										<button type="button" class="vsfya-chip vsfya-chip--more" data-vsfy-src-more><?php echo esc_html( sprintf( __( '+%d more', 'screenroom' ), $shown - 4 ) ); ?></button>
									<?php endif; ?>
								<?php elseif ( $row['loaded'] ) : ?>
									<span class="vsfya-chip"><?php esc_html_e( 'Only in a shortcode', 'screenroom' ); ?></span>
								<?php endif; ?>
							</div>
							<?php if ( $row['galleries'] ) : ?>
								<p class="vsfya-src-pages"><?php self::the_icon( $pages ? 'doc' : 'doc-off' ); ?><?php echo esc_html( $pages ? sprintf( /* translators: %d: number of pages. */ _n( 'on %d page', 'on %d pages', count( $pages ), 'screenroom' ), count( $pages ) ) : __( 'on no page yet', 'screenroom' ) ); ?></p>
							<?php endif; ?>
							<?php if ( '' !== $note ) : ?>
								<p class="vsfya-src-note"><?php echo esc_html( $note ); ?></p>
							<?php endif; ?>
						</div>
						<dl class="vsfya-src-figs">
							<div>
								<dt><?php esc_html_e( 'Videos', 'screenroom' ); ?></dt>
								<dd><?php echo esc_html( number_format_i18n( $row['known'] ) ); ?></dd>
								<?php /* translators: %s: date. */ ?>
								<small><?php echo esc_html( $row['since'] ? sprintf( __( 'collected since %s', 'screenroom' ), date_i18n( get_option( 'date_format' ), $row['since'] ) ) : __( 'none yet', 'screenroom' ) ); ?></small>
							</div>
							<div>
								<dt><?php esc_html_e( 'New, 30 days', 'screenroom' ); ?></dt>
								<dd><?php echo esc_html( $row['fresh'] ? '+' . number_format_i18n( $row['fresh'] ) : '0' ); ?></dd>
								<?php /* translators: %s: e.g. "3 days ago". */ ?>
								<small><?php echo esc_html( $row['last_new'] ? sprintf( __( 'last one came in %s', 'screenroom' ), self::ago( $row['last_new'] ) ) : __( 'nothing since the first load', 'screenroom' ) ); ?></small>
							</div>
							<div>
								<dt><?php esc_html_e( 'Newest video', 'screenroom' ); ?></dt>
								<dd class="is-text"><?php echo esc_html( $row['newest'] ? self::ago( $row['newest'] ) : '–' ); ?></dd>
								<small><?php esc_html_e( 'published on YouTube', 'screenroom' ); ?></small>
							</div>
							<?php
							if ( $row['loaded'] ) :
								$overdue = ! $row['error'] && self::source_overdue( $row );
								if ( $row['error'] ) {
									$says = $row['error'];
								} elseif ( $overdue ) {
									$says = __( 'later than planned – see “Help & status”', 'screenroom' );
								} else {
									$says = __( 'all fine', 'screenroom' );
								}
								?>
								<div class="vsfya-src-check <?php echo $row['error'] || $overdue ? 'is-warn' : 'is-ok'; ?>">
									<dt><?php esc_html_e( 'Last check', 'screenroom' ); ?></dt>
									<dd class="is-text"><i></i><?php echo esc_html( $row['fetched'] ? self::ago( $row['fetched'] ) : __( 'not yet', 'screenroom' ) ); ?></dd>
									<small><?php echo esc_html( $says ); ?></small>
								</div>
							<?php endif; ?>
						</dl>
						<div class="vsfya-src-acts">
							<?php if ( $row['known'] ) : ?>
								<a class="vsfya-btn vsfya-btn--sm" href="<?php echo esc_url( self::url( 'videos', array( 'src' => $row['key'] ) ) ); ?>"><?php self::the_icon( 'play' ); ?><?php esc_html_e( 'Show its videos', 'screenroom' ); ?></a>
							<?php endif; ?>
							<?php if ( $can ) : ?>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="devenzi_video_source_gallery">
									<input type="hidden" name="key" value="<?php echo esc_attr( $row['key'] ); ?>">
									<?php wp_nonce_field( 'devenzi_video_source_gallery' ); ?>
									<button type="submit" class="vsfya-btn vsfya-btn--sm" data-vsfy-busy><?php self::the_icon( 'plus' ); ?><?php esc_html_e( 'New gallery from it', 'screenroom' ); ?></button>
								</form>
							<?php endif; ?>
						</div>
					</li>
					<?php
				endforeach;
				echo '</ul>';
				?>
				<?php if ( $manual ) : ?>
					<p class="vsfya-src-manual"><?php self::the_icon( 'link' ); ?>
						<?php /* translators: %s: number of videos. */ ?>
						<span><?php echo esc_html( sprintf( _n( '%s video was added by link, one by one.', '%s videos were added by link, one by one.', $manual, 'screenroom' ), number_format_i18n( $manual ) ) ); ?></span>
						<a href="<?php echo esc_url( self::url( 'videos', array( 'src' => 'manual' ) ) ); ?>"><?php esc_html_e( 'Show them', 'screenroom' ); ?></a>
					</p>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Admin post: a new gallery that loads a source of the "Sources" view, then on to the studio.
	 */
	public static function source_gallery() {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'screenroom' ) );
		}
		check_admin_referer( 'devenzi_video_source_gallery' );
		$key = isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '';
		$g   = Devenzi_Video_Settings::new_gallery();
		if ( preg_match( '~^channel:(UC[A-Za-z0-9_-]{22})\|(videos|shorts|all)$~', $key, $m ) ) {
			$g['source']     = 'channel';
			$g['channel_id'] = $m[1];
			$g['content']    = $m[2];
		} elseif ( preg_match( '~^playlist:([A-Za-z0-9_-]{10,64})$~', $key, $m ) ) {
			$g['source']      = 'playlist';
			$g['playlist_id'] = $m[1];
		} else {
			wp_die( esc_html__( 'This source is not known.', 'screenroom' ) );
		}
		$name      = '';
		$feeds     = Devenzi_Video_Feed::status();
		$name      = isset( $feeds[ $key ]['title'] ) ? (string) $feeds[ $key ]['title'] : '';
		$sources   = Devenzi_Video_Library::sources();
		$name      = '' !== $name ? $name : ( isset( $sources[ $key ] ) ? (string) $sources[ $key ] : '' );
		$g['name'] = '' !== $name ? $name : __( 'New gallery', 'screenroom' );
		$slug      = Devenzi_Video_Settings::unique_slug( $g['name'] );
		Devenzi_Video_Settings::save_gallery( $slug, $g );
		Devenzi_Video_Plugin::refresh_now();
		wp_safe_redirect( self::studio_url( $slug ) );
		exit;
	}

	/**
	 * Short figure for tight places: 950, 1.2K, 3.4M (the letters follow the site language).
	 *
	 * @param int $n Number.
	 * @return string
	 */
	private static function short_number( $n ) {
		if ( $n < 1000 ) {
			return number_format_i18n( $n );
		}
		$unit = $n < 999500 ? 1000 : 1000000;
		$v    = $n / $unit;
		// One decimal only below 10 and only when it is not zero: 1K, 1.2K, 10K (not 1.0K or 10.0K).
		$r   = round( $v, 1 );
		$dec = $r < 10 && floor( $r ) !== $r ? 1 : 0;
		$v   = round( $v, $dec );
		if ( 1000 === $unit ) {
			/* translators: %s: number of thousands, e.g. 1.2 for 1,200. */
			return sprintf( _x( '%sK', 'thousands, short', 'screenroom' ), number_format_i18n( $v, $dec ) );
		}
		/* translators: %s: number of millions, e.g. 3.4 for 3,400,000. */
		return sprintf( _x( '%sM', 'millions, short', 'screenroom' ), number_format_i18n( $v, $dec ) );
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
			$name = '' !== $label ? $label : __( 'Channel', 'screenroom' );
			// One channel can be loaded as videos and as Shorts: two sources with the same name otherwise.
			if ( '|shorts' === substr( $key, -7 ) ) {
				/* translators: %s: name of the channel. */
				$name = sprintf( __( '%s · Shorts', 'screenroom' ), $name );
			} elseif ( '|all' === substr( $key, -4 ) ) {
				/* translators: %s: name of the channel. */
				$name = sprintf( __( '%s · videos and Shorts', 'screenroom' ), $name );
			}
			return array( 'user', $name );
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
				if ( ! $g || ! in_array( $g['source'], Devenzi_Video_Settings::SINGLE_SOURCES, true ) ) {
					return new WP_Error( 'devenzi_video_gallery', __( 'Videos cannot be added to this kind of gallery.', 'screenroom' ), array( 'status' => 400 ) );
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

			case 'remove':
				// Only what was added by hand leaves: videos that come from the gallery's channel or playlist stay.
				$slug = sanitize_key( (string) $request->get_param( 'slug' ) );
				$g    = Devenzi_Video_Settings::gallery( $slug );
				if ( ! $g || ! in_array( $g['source'], Devenzi_Video_Settings::SINGLE_SOURCES, true ) ) {
					return new WP_Error( 'devenzi_video_gallery', __( 'Videos cannot be added to this kind of gallery.', 'screenroom' ), array( 'status' => 400 ) );
				}
				$g['videos'] = array_values( array_diff( (array) $g['videos'], $ids ) );
				Devenzi_Video_Settings::save_gallery( $slug, $g );
				Devenzi_Video_Plugin::refresh_now();
				return rest_ensure_response( array( 'name' => $g['name'] ? $g['name'] : $slug ) );

			case 'hide':
				Devenzi_Video_Library::set_hidden( $ids, (bool) $request->get_param( 'hide' ) );
				return rest_ensure_response( array( 'hidden' => Devenzi_Video_Library::hidden() ) );

			default: // forget.
				return rest_ensure_response( array( 'removed' => Devenzi_Video_Library::forget( $ids ) ) );
		}
	}
}
