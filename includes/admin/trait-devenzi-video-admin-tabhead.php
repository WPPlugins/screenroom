<?php
/**
 * Admin: tab headers with a summary line, a status chip and quick links.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: tab headers.
 */
trait Devenzi_Video_Admin_Tabhead {

	/**
	 * Returns the header data of a tab, or null for tabs with their own header.
	 *
	 * @param string $tab Tab.
	 * @return array|null [ icon, title, line, state, jumps ] for tab_head().
	 */
	private static function head_for( $tab ) {
		$admin = current_user_can( self::CAP );
		switch ( $tab ) {
			case 'galleries':
				// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only which view is shown.
				if ( isset( $_GET['gallery'] ) ) {
					return null; // The editor has its own header.
				}
				$galleries = Devenzi_Video_Settings::galleries();
				$usage     = self::usage();
				$unused    = count( array_diff_key( $galleries, array_filter( $usage ) ) );
				$n         = count( $galleries );
				if ( ! $n ) {
					$state = array( 'text' => __( 'No gallery yet', 'screenroom' ) );
				} elseif ( $unused ) {
					$state = array(
						/* translators: 1: number of galleries, 2: how many of them are on no page. */
						'text' => sprintf( _n( '%1$d gallery · %2$d on no page', '%1$d galleries · %2$d on no page', $n, 'screenroom' ), $n, $unused ),
						'kind' => 'warn',
					);
				} else {
					$state = array(
						/* translators: %d: number of galleries. */
						'text' => sprintf( _n( '%d gallery, on a page', '%d galleries, all on pages', $n, 'screenroom' ), $n ),
						'kind' => 'ok',
					);
				}
				return array(
					'grid',
					__( 'Galleries', 'screenroom' ),
					__( 'Your video galleries – each one on as many pages as you like.', 'screenroom' ),
					$state,
					array(
						array( 'plus', __( 'New gallery', 'screenroom' ), self::studio_url( '' ), __( 'Pick a source and a look – done in a minute.', 'screenroom' ), 'link' ),
						array( 'grid', __( 'Your galleries', 'screenroom' ), '#vsfya-galleries', __( 'Edit, copy the shortcode or delete.', 'screenroom' ) ),
						array( 'block', __( 'Add to a page', 'screenroom' ), admin_url( 'post-new.php?post_type=page' ), __( 'With the “Screenroom” block or the shortcode.', 'screenroom' ), 'link' ),
					),
				);

			case 'videos':
				$lib    = Devenzi_Video_Library::all(); // the same list as below it, own lists included
				$hidden = count( Devenzi_Video_Library::hidden() );
				$jumps  = array();
				if ( 'sources' === self::library_view() ) {
					$rows   = Devenzi_Video_Library::source_overview( Devenzi_Video_Settings::galleries() );
					$live   = array_filter( wp_list_pluck( $rows, 'loaded' ) );
					$errors = array_filter(
						$rows,
						static function ( $row ) {
							return $row['loaded'] && ( '' !== $row['error'] || self::source_overdue( $row ) );
						}
					);
					if ( ! $live ) {
						$state = array( 'text' => __( 'No source loaded', 'screenroom' ) );
					} elseif ( $errors ) {
						$state = array(
							/* translators: 1: sources, 2: how many of them have a problem. */
							'text' => sprintf( _n( '%1$d source · %2$d with a problem', '%1$d sources · %2$d with a problem', count( $live ), 'screenroom' ), count( $live ), count( $errors ) ),
							'kind' => 'warn',
						);
					} else {
						$state = array(
							/* translators: %d: number of sources. */
							'text' => sprintf( _n( '%d source, loads fine', '%d sources, all load fine', count( $live ), 'screenroom' ), count( $live ) ),
							'kind' => 'ok',
						);
					}
					return array( 'play', __( 'Videos', 'screenroom' ), __( 'The channels and playlists your galleries load, and what each one brought.', 'screenroom' ), $state, array() );
				}
				if ( $lib ) {
					$jumps[] = array( 'search', __( 'Find a video', 'screenroom' ), '[data-vsfy-lib-q]', __( 'Search the titles, filter by source.', 'screenroom' ) );
					$jumps[] = array( 'grid', __( 'In no gallery', 'screenroom' ), '[data-vsfy-f="status:unused"]', __( 'Videos waiting for a new gallery.', 'screenroom' ), 'click' );
					if ( $hidden ) {
						$jumps[] = array( 'ban', __( 'Hidden everywhere', 'screenroom' ), '[data-vsfy-f="status:hidden"]', __( 'Show them again with one click.', 'screenroom' ), 'click' );
					}
				}
				return array(
					'play',
					__( 'Videos', 'screenroom' ),
					__( 'Every video your galleries loaded – pick, reuse, hide.', 'screenroom' ),
					/* translators: 1: number of videos, 2: how many are hidden everywhere. */
					array( 'text' => $lib ? sprintf( __( '%1$d videos · %2$d hidden', 'screenroom' ), count( $lib ), $hidden ) : __( 'No videos yet', 'screenroom' ) ),
					$jumps,
				);

			case 'appearance':
				$a     = Devenzi_Video_Settings::appearance();
				$names = array(
					'modern'    => __( 'Modern', 'screenroom' ),
					'classic'   => __( 'Classic', 'screenroom' ),
					'minimal'   => __( 'Minimal', 'screenroom' ),
					'cinematic' => __( 'Cinema', 'screenroom' ),
				);
				return array(
					'palette',
					__( 'Design', 'screenroom' ),
					__( 'The shared style of your galleries – the preview shows every change.', 'screenroom' ),
					array(
						/* translators: %s: name of the style, e.g. "Modern". */
						'text'  => isset( $names[ $a['preset'] ] ) ? sprintf( __( 'Style: %s', 'screenroom' ), $names[ $a['preset'] ] ) : __( 'Your own style', 'screenroom' ),
						'color' => $a['accent'],
					),
					array(
						array( 'sparkle', __( 'Pick a style', 'screenroom' ), '#vsfya-design-styles', __( 'One click sets matching values.', 'screenroom' ) ),
						array( 'palette', __( 'Your color', 'screenroom' ), '#vsfya-design-color', __( 'For play button, arrows and highlights.', 'screenroom' ) ),
						array( 'refresh', __( 'Reset to defaults', 'screenroom' ), '[data-vsfy-reset]', __( 'Back to the look you started with.', 'screenroom' ), 'click' ),
					),
				);

			case 'privacy':
				$p = Devenzi_Video_Settings::privacy();
				return array(
					'shield',
					__( 'Privacy', 'screenroom' ),
					__( 'When YouTube gets data – and the text for your privacy policy.', 'screenroom' ),
					array(
						'id'  => 'vsfya-state-consent',
						'on'  => 'ask' === $p['consent'],
						'yes' => __( 'Visitors are asked before playing', 'screenroom' ),
						'no'  => __( 'Videos play without asking', 'screenroom' ),
					),
					array(
						array( 'lock', __( 'Ask before playing', 'screenroom' ), '#vsfya-privacy-settings', __( 'Thumbnails from your server, a notice first.', 'screenroom' ) ),
						array( 'server', __( 'How the data flows', 'screenroom' ), '#vsfya-privacy-flow', __( 'Nothing reaches Google before the click.', 'screenroom' ) ),
						array( 'copy', __( 'Copy the text', 'screenroom' ), '#vsfya-privacy-policy [data-vsfy-copy]', __( 'Ready-made text for your privacy policy.', 'screenroom' ), 'click' ),
					),
				);

			case 'settings':
				if ( ! $admin ) {
					return array( 'gear', __( 'Settings', 'screenroom' ), __( 'What you set for yourself – others keep their own.', 'screenroom' ), null, array() );
				}
				$every = array(
					'hourly'     => __( 'Updates every hour', 'screenroom' ),
					'twicedaily' => __( 'Updates twice a day', 'screenroom' ),
					'daily'      => __( 'Updates once a day', 'screenroom' ),
				);
				$s     = Devenzi_Video_Settings::general();
				return array(
					'gear',
					__( 'Settings', 'screenroom' ),
					__( 'How often YouTube is asked, defaults, access and moving.', 'screenroom' ),
					array(
						'text' => isset( $every[ $s['refresh'] ] ) ? $every[ $s['refresh'] ] : $every['hourly'],
						'kind' => 'ok',
					),
					array(
						array( 'refresh', __( 'Updates from YouTube', 'screenroom' ), '#vsfya-set-refresh', __( 'How soon new videos show up.', 'screenroom' ) ),
						array( 'plus', __( 'New galleries start with', 'screenroom' ), '#vsfya-set-new-first', __( 'Only for galleries you create from now on.', 'screenroom' ) ),
						array( 'layers', __( 'Move to another website', 'screenroom' ), '#vsfya-set-move', __( 'Export and import galleries and design.', 'screenroom' ) ),
					),
				);

			case 'help':
				$feeds  = Devenzi_Video_Feed::status();
				$errors = count(
					array_filter(
						$feeds,
						static function ( $feed ) {
							return ! empty( $feed['error'] );
						}
					)
				);
				return array(
					'help',
					__( 'Help & status', 'screenroom' ),
					__( 'Guides, answers to common questions – and how the sources are doing.', 'screenroom' ),
					$errors
						? array(
							/* translators: %d: number of sources with a problem. */
							'text' => sprintf( _n( '%d source has a problem', '%d sources have a problem', $errors, 'screenroom' ), $errors ),
							'kind' => 'warn',
						)
						: array(
							'text' => __( 'All sources load', 'screenroom' ),
							'kind' => 'ok',
						),
					array(
						array( 'list', __( 'Guides', 'screenroom' ), '#vsfya-guides', __( 'Step by step: sources, layout, style, pages.', 'screenroom' ) ),
						array( 'server', __( 'Status', 'screenroom' ), '#vsfya-status', __( 'Last update, sources, thumbnails.', 'screenroom' ) ),
						array( 'refresh', __( 'Refresh now', 'screenroom' ), '#vsfya-status [data-vsfy-busy]', __( 'Loads new videos right away.', 'screenroom' ), 'click' ),
					),
				);
		}
		/**
		 * Header of a tab an extension adds: [ icon, title, line, state, jumps ] as for the built-in tabs, or null.
		 *
		 * @param array|null $head Header data.
		 * @param string     $tab  Tab.
		 */
		return apply_filters( 'devenzi_video_tab_head', null, $tab );
	}

	/**
	 * Renders a tab header. Quick links scroll to a target by default, or act as "link" or "click".
	 *
	 * @param string     $icon  Icon.
	 * @param string     $title Title.
	 * @param string     $text  Summary line.
	 * @param array|null $state [ text, kind, color ], or [ id, on, yes, no ] for a chip that follows a toggle.
	 * @param array      $jumps List of [ icon, title, target, subtitle, optional "link"|"click" ].
	 */
	private static function tab_head( $icon, $title, $text, $state, $jumps ) {
		echo '<div class="vsfya-tabhead"><span class="vsfya-tabhead-ic">';
		self::the_icon( $icon );
		echo '</span><div class="vsfya-tabhead-text"><h2>' . esc_html( $title ) . '</h2><p>' . esc_html( $text ) . '</p></div>';
		if ( $state ) {
			if ( isset( $state['id'] ) ) {
				printf(
					'<span class="vsfya-tabhead-state %1$s" id="%2$s" data-yes="%3$s" data-no="%4$s" role="status"><i></i><span>%5$s</span></span>',
					esc_attr( $state['on'] ? 'is-ok' : 'is-warn' ),
					esc_attr( $state['id'] ),
					esc_attr( $state['yes'] ),
					esc_attr( $state['no'] ),
					esc_html( $state['on'] ? $state['yes'] : $state['no'] )
				);
			} else {
				printf(
					'<span class="vsfya-tabhead-state %1$s"><i%2$s></i><span>%3$s</span></span>',
					esc_attr( isset( $state['kind'] ) ? 'is-' . $state['kind'] : '' ),
					isset( $state['color'] ) ? ' style="background:' . esc_attr( $state['color'] ) . '"' : '',
					esc_html( $state['text'] )
				);
			}
		}
		if ( $jumps ) {
			echo '<div class="vsfya-tabhead-jumps">';
			foreach ( $jumps as $j ) {
				$how = isset( $j[4] ) ? $j[4] : 'jump';
				if ( 'link' === $how ) {
					echo '<a class="vsfya-jump" href="' . esc_url( $j[2] ) . '">';
				} else {
					echo '<button type="button" class="vsfya-jump" data-vsfy-' . ( 'click' === $how ? 'click' : 'jump' ) . '="' . esc_attr( $j[2] ) . '">';
				}
				echo '<span class="vsfya-jump-ic">';
				self::the_icon( $j[0] );
				echo '</span><span class="vsfya-jump-text"><b>' . esc_html( $j[1] ) . '</b><small>' . esc_html( $j[3] ) . '</small></span>';
				self::the_icon( 'arrow' );
				echo 'link' === $how ? '</a>' : '</button>';
			}
			echo '</div>';
		}
		echo '</div>';
	}
}
