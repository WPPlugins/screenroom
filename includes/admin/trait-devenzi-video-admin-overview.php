<?php
/**
 * Admin: the tab "Overview" – the start page. On top always the welcome with its three steps, below a small
 * dashboard: the numbers, the galleries edited last and what needs attention; after a while the review card.
 * Part of Devenzi_Video_Admin – a trait, so the methods keep calling each other with self::.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the tab "Overview".
 */
trait Devenzi_Video_Admin_Overview {

	/**
	 * The start page.
	 */
	private static function tab_overview() {
		$galleries  = Devenzi_Video_Settings::galleries();
		$configured = array_filter( $galleries, array( 'Devenzi_Video_Settings', 'is_configured' ) );
		$usage      = self::usage();
		$status     = Devenzi_Video_Feed::status();
		$privacy    = Devenzi_Video_Settings::privacy();
		$last       = (int) get_option( 'devenzi_video_last_refresh', 0 );
		$new_page   = admin_url( 'post-new.php?post_type=page' );

		// The numbers, and what needs attention – one pass over the galleries.
		$videos    = 0;
		$pages     = array();
		$attention = array();
		$items_of  = array();
		foreach ( $usage as $list ) {
			foreach ( $list as $p ) {
				$pages[ $p['id'] ] = true;
			}
		}
		foreach ( $galleries as $slug => $g ) {
			$name              = '' !== $g['name'] ? $g['name'] : $slug;
			$edit              = self::studio_url( $slug );
			$items             = Devenzi_Video_Sources::items( $g );
			$items_of[ $slug ] = is_array( $items ) ? $items : array();
			$videos           += count( $items_of[ $slug ] );
			$key               = Devenzi_Video_Sources::feed_key( $g );
			if ( ! Devenzi_Video_Settings::is_configured( $g ) ) {
				/* translators: %s: name of the gallery. */
				$attention[] = array( 'warn', sprintf( __( '“%s” is not set up yet.', 'screenroom' ), $name ), $edit, __( 'Set up', 'screenroom' ) );
			} elseif ( $key && ! empty( $status[ $key ]['error'] ) ) {
				/* translators: %s: name of the gallery. */
				$attention[] = array( 'warn', sprintf( __( 'YouTube shows nothing for “%s” right now.', 'screenroom' ), $name ), $edit, __( 'Check', 'screenroom' ) );
			} elseif ( empty( $usage[ $slug ] ) ) {
				/* translators: %s: name of the gallery. */
				$attention[] = array( 'info', sprintf( __( '“%s” is not on any page yet.', 'screenroom' ), $name ), $new_page, __( 'Add to a page', 'screenroom' ) );
			}
		}
		if ( $galleries && empty( $privacy['local_thumbs'] ) ) {
			$attention[] = array( 'info', __( 'The thumbnails come from YouTube – your own server would be more private.', 'screenroom' ), self::url( 'privacy' ), __( 'Change', 'screenroom' ) );
		}

		// The welcome always comes first: the three steps and how quickly it goes (for the next gallery, once one exists).
		self::welcome( $configured || ! $galleries ? '' : (string) key( $galleries ), (bool) $configured );
		if ( ! $galleries ) {
			return; // Nothing to count yet: the welcome says it all.
		}

		$kpis = array(
			/* translators: %d: number of galleries that are set up. */
			array( 'grid', count( $galleries ), _nx( 'Gallery', 'Galleries', count( $galleries ), 'number on the overview', 'screenroom' ), sprintf( _n( '%d set up', '%d set up', count( $configured ), 'screenroom' ), count( $configured ) ), self::url( 'galleries' ) ),
			array( 'play', $videos, _nx( 'Video', 'Videos', $videos, 'number on the overview', 'screenroom' ), __( 'in all galleries together', 'screenroom' ), '' ),
			array( 'doc', count( $pages ), _nx( 'Page', 'Pages', count( $pages ), 'number on the overview', 'screenroom' ), __( 'show a gallery', 'screenroom' ), '' ),
			/* translators: %s: time span, e.g. "5 mins". */
			array( 'refresh', $last ? sprintf( __( '%s ago', 'screenroom' ), human_time_diff( $last ) ) : '–', __( 'Last update', 'screenroom' ), __( 'New videos come in every hour by themselves', 'screenroom' ), self::url( 'help' ) ),
		);
		?>
		<div class="vsfya-kpis">
			<?php foreach ( $kpis as $k ) : ?>
				<?php $tag = $k[4] ? 'a' : 'div'; ?>
				<<?php echo esc_attr( $tag ); ?> class="vsfya-kpi"<?php echo $k[4] ? ' href="' . esc_url( $k[4] ) . '"' : ''; ?>>
					<span class="vsfya-kpi-ic"><?php self::the_icon( $k[0] ); ?></span>
					<span class="vsfya-kpi-text">
						<strong><?php echo esc_html( is_int( $k[1] ) ? number_format_i18n( $k[1] ) : $k[1] ); ?></strong>
						<span><?php echo esc_html( $k[2] ); ?></span>
						<small><?php echo esc_html( $k[3] ); ?></small>
					</span>
				</<?php echo esc_attr( $tag ); ?>>
			<?php endforeach; ?>
		</div>

		<div class="vsfya-dash">
			<section class="vsfya-card vsfya-block">
				<div class="vsfya-dash-h">
					<h3 class="vsfya-block-h"><?php self::the_icon( 'date' ); ?><?php esc_html_e( 'Edited last', 'screenroom' ); ?></h3>
					<a href="<?php echo esc_url( self::url( 'galleries' ) ); ?>"><?php esc_html_e( 'All galleries', 'screenroom' ); ?><?php self::the_icon( 'arrow' ); ?></a>
				</div>
				<ul class="vsfya-recent">
					<?php
					$recent  = $galleries;
					$layouts = self::admin_layouts() + self::pro_layouts(); // A Pro layout while Pro is not active: its name.
					uasort(
						$recent,
						static function ( $a, $b ) {
							return (int) $b['modified'] - (int) $a['modified'];
						}
					);
					foreach ( array_slice( $recent, 0, 4, true ) as $slug => $g ) :
						$first = $items_of[ $slug ] ? reset( $items_of[ $slug ] ) : null;
						$thumb = $first ? Devenzi_Video_Thumbs::url( $first['id'], 'small', true ) : '';
						$uses  = isset( $usage[ $slug ] ) ? count( $usage[ $slug ] ) : 0;
						$n     = count( $items_of[ $slug ] );
						?>
						<li>
							<a href="<?php echo esc_url( self::studio_url( $slug ) ); ?>">
								<span class="vsfya-recent-img">
									<?php if ( $thumb ) : ?>
										<img src="<?php echo esc_url( $thumb ); ?>" alt="" loading="lazy">
									<?php else : ?>
										<?php self::the_icon( 'play' ); ?>
									<?php endif; ?>
								</span>
								<span class="vsfya-recent-text">
									<strong><?php echo esc_html( '' !== $g['name'] ? $g['name'] : $slug ); ?></strong>
									<span>
										<?php self::the_icon( self::layout_icon( $g['layout'] ) ); ?><?php self::the_label( isset( $layouts[ $g['layout'] ] ) ? $layouts[ $g['layout'] ][0] : $g['layout'] ); ?>
										<?php /* translators: %d: number of videos. */ ?>
										<i></i><?php echo esc_html( sprintf( _n( '%d video', '%d videos', $n, 'screenroom' ), $n ) ); ?>
										<?php /* translators: %d: number of pages. */ ?>
										<i></i><?php echo esc_html( $uses ? sprintf( _n( 'On %d page', 'On %d pages', $uses, 'screenroom' ), $uses ) : __( 'Not on any page yet', 'screenroom' ) ); ?>
									</span>
								</span>
								<?php self::the_icon( 'arrow' ); ?>
							</a>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>

			<section class="vsfya-card vsfya-block">
				<div class="vsfya-dash-h">
					<h3 class="vsfya-block-h"><?php self::the_icon( 'bell' ); ?><?php esc_html_e( 'Needs attention', 'screenroom' ); ?></h3>
				</div>
				<?php if ( $attention ) : ?>
					<ul class="vsfya-attn">
						<?php foreach ( $attention as $a ) : ?>
							<li class="is-<?php echo esc_attr( $a[0] ); ?>">
								<span class="vsfya-attn-ic"><?php self::the_icon( 'warn' === $a[0] ? 'warn' : 'bulb' ); ?></span>
								<span><?php echo esc_html( $a[1] ); ?></span>
								<a class="vsfya-btn vsfya-btn--sm" href="<?php echo esc_url( $a[2] ); ?>"><?php echo esc_html( $a[3] ); ?></a>
							</li>
						<?php endforeach; ?>
					</ul>
				<?php else : ?>
					<p class="vsfya-attn-ok"><span class="vsfya-attn-ic"><?php self::the_icon( 'check' ); ?></span><?php esc_html_e( 'All is well – every gallery loads and is on a page.', 'screenroom' ); ?></p>
				<?php endif; ?>
				<?php
				/**
				 * More on the overview's dashboard (Pro: the click statistics).
				 */
				do_action( 'devenzi_video_overview' );
				?>
			</section>
		</div>
		<?php
		// Last, and only once a gallery has been on a published page for a week (trait Review).
		if ( self::review_show( $usage ) ) {
			self::review_card();
		}
	}
}
