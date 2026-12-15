<?php
/**
 * Admin: the "Overview" tab (welcome, key figures, recent galleries, open issues).
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the tab "Overview".
 */
trait Devenzi_Video_Admin_Overview {

	/**
	 * Right after activating, a newcomer lands on the welcome page instead of the plugin list, where nothing
	 * says what to do next. Once: the mark is taken away whatever happens.
	 */
	public static function welcome_redirect() {
		if ( ! get_transient( 'devenzi_video_welcome' ) ) {
			return;
		}
		delete_transient( 'devenzi_video_welcome' );
		// Stay where WordPress put you: several plugins at once, a network, a background request, or no access.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only reads whether WordPress activated several plugins.
		if ( isset( $_GET['activate-multi'] ) || is_network_admin() || wp_doing_ajax() || ( defined( 'WP_CLI' ) && WP_CLI ) || ! current_user_can( self::cap() ) ) {
			return;
		}
		// Pro: Freemius leads to its own page after activating.
		if ( function_exists( 'devenzi_video_fs' ) ) {
			return;
		}
		// Whoever has a gallery with videos knows the way already (activated again after a pause).
		foreach ( Devenzi_Video_Settings::galleries() as $g ) {
			if ( Devenzi_Video_Settings::is_configured( $g ) ) {
				return;
			}
		}
		wp_safe_redirect( self::url( 'overview' ) );
		exit;
	}

	/**
	 * Renders the "Overview" tab.
	 */
	private static function tab_overview() {
		$galleries  = Devenzi_Video_Settings::galleries();
		$configured = array_filter( $galleries, array( 'Devenzi_Video_Settings', 'is_configured' ) );
		$usage      = self::usage();
		$status     = Devenzi_Video_Feed::status();
		$privacy    = Devenzi_Video_Settings::privacy();
		$last       = (int) get_option( 'devenzi_video_last_refresh', 0 );
		$new_page   = admin_url( 'post-new.php?post_type=page' );

		$ids       = array();
		$pages     = array();
		$attention = array();
		$items_of  = array();
		// Galleries of another YouTube plugin wait to be brought over.
		if ( current_user_can( self::CAP ) ) {
			foreach ( Devenzi_Video_Import::all_found() as $plugin => $data ) {
				$waiting = count(
					array_filter(
						$data['items'],
						static function ( $item ) {
							return $item['ok'] && '' === $item['slug'];
						}
					)
				);
				if ( $waiting ) {
					/* translators: 1: name of another plugin, 2: number of galleries. */
					$attention[] = array( 'info', sprintf( _n( '%1$s: %2$d gallery can move to Screenroom.', '%1$s: %2$d galleries can move to Screenroom.', $waiting, 'screenroom' ), $data['name'], $waiting ), self::url( 'settings' ) . '#vsfya-set-import', __( 'Have a look', 'screenroom' ) );
				} elseif ( ! empty( $data['singles'] ) && empty( Devenzi_Video_Import::imported()[ $plugin ] ) ) {
					/* translators: %s: name of another plugin. */
					$attention[] = array( 'info', sprintf( __( '%s: Screenroom can take over its videos.', 'screenroom' ), $data['name'] ), self::url( 'settings' ) . '#vsfya-set-import', __( 'Have a look', 'screenroom' ) );
				}
			}
		}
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
			foreach ( $items_of[ $slug ] as $item ) {
				$ids[ isset( $item['id'] ) ? $item['id'] : count( $ids ) ] = true; // a video in two galleries counts once
			}
			$key               = Devenzi_Video_Sources::feed_key( $g );
			if ( ! Devenzi_Video_Settings::is_configured( $g ) && ! $configured ) {
				// Nothing set up yet: the welcome above leads the way, so this is a next step, not a warning.
				$attention[] = array( 'info', __( 'Your first gallery is waiting – it takes about two minutes.', 'screenroom' ), $edit, __( 'Let’s go', 'screenroom' ) );
			} elseif ( ! Devenzi_Video_Settings::is_configured( $g ) ) {
				/* translators: %s: name of the gallery. */
				$attention[] = array( 'warn', sprintf( __( '“%s” is not set up yet.', 'screenroom' ), $name ), $edit, __( 'Set up', 'screenroom' ) );
			} elseif ( $key && ! empty( $status[ $key ]['error'] ) ) {
				/* translators: %s: name of the gallery. */
				$attention[] = array( 'warn', sprintf( __( 'YouTube shows nothing for “%s” right now.', 'screenroom' ), $name ), $edit, __( 'Check', 'screenroom' ) );
			} elseif ( empty( $usage[ $slug ] ) ) {
				/* translators: %s: name of the gallery. */
				$attention[] = array( 'info', sprintf( __( '“%s” is not on any page yet.', 'screenroom' ), $name ), current_user_can( 'edit_pages' ) ? self::make_page_url( $slug ) : $new_page, __( 'New page with this gallery', 'screenroom' ) );
			}
		}
		// The same number as in the "Videos" tab the figure leads to: each video once, also when two galleries show it.
		$videos = max( count( $ids ), count( Devenzi_Video_Library::all() ) );
		if ( $galleries && empty( $privacy['local_thumbs'] ) ) {
			$attention[] = array( 'info', __( 'The thumbnails come from YouTube – your own server would be more private.', 'screenroom' ), self::url( 'privacy' ), __( 'Change', 'screenroom' ) );
		}

		// Once a gallery is on a published page the three steps are done: the video window takes their place, and asks for
		// a review up here when it is due instead of at the bottom, where hardly anyone scrolled.
		$stage = self::review_embedded( $usage );
		if ( $stage ) {
			self::buddy( self::review_show( $usage ), $videos, count( $pages ), $attention, count( $galleries ), $last );
		} else {
			self::welcome( $configured || ! $galleries ? '' : (string) key( $galleries ), (bool) $configured );
		}
		if ( ! $galleries ) {
			return;
		}

		// The video window shows the numbers itself; the tiles are for the time before, next to the welcome.
		$kpis = $stage ? array() : array(
			/* translators: %d: number of galleries that are set up. */
			array( 'grid', count( $galleries ), _nx( 'Gallery', 'Galleries', count( $galleries ), 'number on the overview', 'screenroom' ), sprintf( _n( '%d set up', '%d set up', count( $configured ), 'screenroom' ), count( $configured ) ), self::url( 'galleries' ) ),
			array( 'play', $videos, _nx( 'Video', 'Videos', $videos, 'number on the overview', 'screenroom' ), __( 'in all galleries together', 'screenroom' ), self::url( 'videos' ) ),
			array( 'doc', count( $pages ), _nx( 'Page', 'Pages', count( $pages ), 'number on the overview', 'screenroom' ), __( 'show a gallery', 'screenroom' ), '' ),
			/* translators: %s: time span, e.g. "5 mins". */
			array( 'refresh', $last ? sprintf( __( '%s ago', 'screenroom' ), human_time_diff( $last ) ) : '–', __( 'Last update', 'screenroom' ), __( 'New videos come in every hour by themselves', 'screenroom' ), self::url( 'help' ) ),
		);
		?>
		<?php if ( $kpis ) : ?>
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
		<?php endif; ?>

		<div class="vsfya-dash">
			<section class="vsfya-card vsfya-block">
				<div class="vsfya-dash-h">
					<h3 class="vsfya-block-h"><?php self::the_icon( 'date' ); ?><?php esc_html_e( 'Edited last', 'screenroom' ); ?></h3>
					<a href="<?php echo esc_url( self::url( 'galleries' ) ); ?>"><?php esc_html_e( 'All galleries', 'screenroom' ); ?><?php self::the_icon( 'arrow' ); ?></a>
				</div>
				<ul class="vsfya-recent">
					<?php
					$recent  = $galleries;
					$layouts = self::admin_layouts() + self::pro_layouts(); // Inactive Pro layouts still need a label.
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

			<section class="vsfya-card vsfya-block" id="vsfya-attention">
				<div class="vsfya-dash-h">
					<h3 class="vsfya-block-h"><?php self::the_icon( 'bell' ); ?><?php esc_html_e( 'Needs attention', 'screenroom' ); ?><?php echo $attention ? '<span class="vsfya-dash-count">' . esc_html( number_format_i18n( count( $attention ) ) ) . '</span>' : ''; ?></h3>
				</div>
				<?php if ( $attention ) : ?>
					<ul class="vsfya-attn">
						<?php foreach ( $attention as $i => $a ) : ?>
							<li class="is-<?php echo esc_attr( $a[0] ); ?>" data-vsfy-attn="<?php echo esc_attr( (string) $i ); ?>">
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
				 * Fires at the end of the overview dashboard.
				 */
				do_action( 'devenzi_video_overview' );
				?>
			</section>
		</div>
		<?php
	}
}
