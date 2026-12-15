<?php
/**
 * Admin: the studio, a full-screen gallery editor.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the studio, rendered as a standalone HTML document outside the admin chrome.
 */
trait Devenzi_Video_Admin_Studio {

	/**
	 * Returns the studio URL.
	 *
	 * @param string $slug Gallery ('' for a new one).
	 * @return string
	 */
	public static function studio_url( $slug = '' ) {
		return add_query_arg(
			array(
				'page'    => self::STUDIO,
				'gallery' => (string) $slug,
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Registers the studio as a hidden admin page, since WordPress refuses unregistered pages.
	 */
	public static function studio_menu() {
		add_submenu_page( 'options.php', __( 'Studio', 'screenroom' ), '', self::cap(), self::STUDIO, '__return_null' );
	}

	/**
	 * Redirects old editor links and prints the studio on admin_init, before any admin output.
	 */
	public static function studio_route() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only navigation parameters.
		if ( ! isset( $_GET['page'] ) ) {
			return;
		}
		$page = sanitize_key( wp_unslash( $_GET['page'] ) );
		$slug = isset( $_GET['gallery'] ) ? Devenzi_Video_Settings::resolve( sanitize_key( wp_unslash( $_GET['gallery'] ) ) ) : null;
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		// Set when opened as an overlay from the block editor.
		$embed = ! empty( $_GET['embed'] );
		// phpcs:enable
		if ( self::PAGE === $page && null !== $slug && ( '' === $tab || 'galleries' === $tab ) ) {
			wp_safe_redirect( self::studio_url( $slug ) );
			exit;
		}
		if ( self::STUDIO !== $page ) {
			return;
		}
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to edit video galleries.', 'screenroom' ), 403 );
		}
		$gallery = $slug ? Devenzi_Video_Settings::gallery( $slug ) : null;
		if ( $slug && ! $gallery ) {
			wp_safe_redirect( self::url( 'galleries' ) );
			exit;
		}
		// The studio is printed before WordPress sends its frame header (admin_init 10), so send it here: no other
		// site may show the studio in a frame and steer an admin's clicks.
		send_frame_options_header();
		self::studio_document( (string) $slug, $gallery ? $gallery : Devenzi_Video_Settings::new_gallery(), $embed );
		exit;
	}

	/**
	 * The theme's content and wide width as CSS variables for "Try it" (theme.json; classic themes: $content_width).
	 *
	 * @return string Inline style, '' when the theme does not say.
	 */
	private static function theme_widths() {
		$layout = function_exists( 'wp_get_global_settings' ) ? (array) wp_get_global_settings( array( 'layout' ) ) : array();
		$sizes  = array(
			'--vsfs-content' => isset( $layout['contentSize'] ) ? (string) $layout['contentSize'] : '',
			'--vsfs-wide'    => isset( $layout['wideSize'] ) ? (string) $layout['wideSize'] : '',
		);
		if ( '' === $sizes['--vsfs-content'] && ! empty( $GLOBALS['content_width'] ) ) {
			$sizes['--vsfs-content'] = absint( $GLOBALS['content_width'] ) . 'px';
		}
		$style = '';
		foreach ( $sizes as $var => $value ) {
			// Plain lengths only; anything else (var(), clamp() …) keeps the studio's own width.
			if ( preg_match( '/^\d+(\.\d+)?(px|rem|em)$/', trim( $value ) ) ) {
				$style .= $var . ':' . trim( $value ) . ';';
			}
		}
		return $style;
	}

	/**
	 * Renders a studio section header.
	 *
	 * @param string $icon  Icon name.
	 * @param string $title Title.
	 * @param string $sub   Subtitle.
	 * @param string $guide    Anchor of the guide on the help page, or ''.
	 * @param bool   $optional Marks a section that can be left as it is.
	 * @param string $panel    Sources this heading is for (data-vsfy-panel), or '' for all.
	 */
	private static function studio_sh( $icon, $title, $sub, $guide = '', $optional = false, $panel = '' ) {
		?>
		<div class="vsfs-sh"<?php echo $panel ? ' data-vsfy-panel="' . esc_attr( $panel ) . '"' : ''; ?>><span class="vsfs-sh-ic"><?php self::the_icon( $icon ); ?></span><div><h3><?php echo esc_html( $title ); ?>
		<?php
		if ( $optional ) :
			?>
			<em class="vsfs-opt"><?php esc_html_e( 'optional', 'screenroom' ); ?></em><?php endif; ?></h3><small><?php echo esc_html( $sub ); ?></small></div>
			<?php if ( $guide ) : ?>
				<a class="vsfs-sh-guide" href="<?php echo esc_url( self::url( 'help' ) . '#vsfya-guide-' . $guide ); ?>" target="_blank" rel="noopener" title="<?php esc_attr_e( 'How it works – the guide opens in a new tab', 'screenroom' ); ?>"><?php self::the_icon( 'help' ); ?><span class="screen-reader-text"><?php esc_html_e( 'How it works – the guide opens in a new tab', 'screenroom' ); ?></span></a>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Steps for finding the ID of any channel on YouTube, drawn after its channel page.
	 *
	 * @param bool $open Open from the start.
	 */
	private static function channel_id_steps( $open ) {
		// Drawn after YouTube's channel page, in its own words, so people recognise the buttons.
		$more  = __( '…more', 'screenroom' );
		$share = __( 'Share channel', 'screenroom' );
		$copy  = __( 'Copy channel ID', 'screenroom' );
		$flag  = __( 'Report user', 'screenroom' );
		?>
		<details class="vsfya-idsteps"<?php echo $open ? ' open' : ''; ?> data-vsfy-idsteps>
			<summary><?php self::the_icon( 'info' ); ?><?php esc_html_e( 'Another channel: how to find its ID', 'screenroom' ); ?></summary>
			<p class="vsfya-idsteps-lead"><?php esc_html_e( 'Works for every channel, not only your own – in the YouTube website on a computer.', 'screenroom' ); ?></p>
			<ol>
				<li>
					<span class="vsfya-ids-art vsfya-ids-art--1" aria-hidden="true"><i class="vsfya-ids-ava"></i><span><b></b><u></u><em><u></u><span class="vsfya-ids-hl"><?php echo esc_html( $more ); ?></span></em></span></span>
					<span>
						<?php
						printf(
							/* translators: %s: label of the YouTube link after the channel description, e.g. "…more". */
							esc_html__( 'Open the channel on YouTube and click %s after the description, under the channel name.', 'screenroom' ),
							'<strong>' . esc_html( $more ) . '</strong>'
						);
						?>
					</span>
				</li>
				<li>
					<?php // The window, scrolled to its end: the button only shows after scrolling. ?>
					<span class="vsfya-ids-art vsfya-ids-art--2" aria-hidden="true"><span class="vsfya-ids-pop"><u></u><u class="is-s"></u><span class="vsfya-ids-hl"><?php self::the_icon( 'share' ); ?><?php echo esc_html( $share ); ?></span><i class="vsfya-ids-dim"><?php echo esc_html( $flag ); ?></i><i class="vsfya-ids-bar"></i></span><span class="vsfya-ids-down"><?php self::the_icon( 'down' ); ?></span></span>
					<span>
						<?php
						printf(
							/* translators: %s: label of the YouTube button, e.g. "Share channel". */
							esc_html__( 'A window opens. %s is at the very end – scroll down inside the window until you see it.', 'screenroom' ),
							'<strong>' . esc_html( $share ) . '</strong>'
						);
						?>
					</span>
				</li>
				<li>
					<span class="vsfya-ids-art vsfya-ids-art--3" aria-hidden="true"><span class="vsfya-ids-menu"><u></u><span class="vsfya-ids-hl"><?php self::the_icon( 'copy' ); ?><?php echo esc_html( $copy ); ?></span></span></span>
					<span>
						<?php
						printf(
							/* translators: %s: label of the YouTube menu entry, e.g. "Copy channel ID". */
							esc_html__( 'Choose %s. YouTube copies the ID for you.', 'screenroom' ),
							'<strong>' . esc_html( $copy ) . '</strong>'
						);
						?>
					</span>
				</li>
				<li>
					<?php // admin.js passes what is pasted here on to the channel field above. ?>
					<span class="vsfya-ids-art vsfya-ids-art--4"><input type="text" class="vsfya-input" placeholder="UC…" autocomplete="off" spellcheck="false" aria-label="<?php esc_attr_e( 'Paste the channel ID', 'screenroom' ); ?>" data-vsfy-ids-paste></span>
					<span><?php esc_html_e( 'Paste the ID here – it goes into the channel field above by itself.', 'screenroom' ); ?></span>
					<span class="vsfya-ids-ok" data-vsfy-ids-ok hidden><?php self::the_icon( 'check' ); ?><?php esc_html_e( 'Taken over – the preview loads the videos.', 'screenroom' ); ?></span>
				</li>
			</ol>
		</details>
		<?php
	}

	/**
	 * Field head in the studio: icon tile, title and a short description, like the setting rows of the design panel.
	 *
	 * @param string $icon  Icon name.
	 * @param string $title Title.
	 * @param string $desc  Short description.
	 * @param string $field ID of the field the title labels, or ''.
	 * @param string $tip   Optional longer explanation, shown in a "?" bubble next to the title.
	 */
	private static function studio_fh( $icon, $title, $desc, $field = '', $tip = '', array $link = array() ) {
		?>
		<div class="vsfs-fh">
			<span class="vsfya-set-ic"><?php self::the_icon( $icon ); ?></span>
			<span class="vsfs-fh-text">
				<span class="vsfs-fh-title">
				<?php if ( $field ) : ?>
					<label for="<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $title ); ?></label>
				<?php else : ?>
					<strong><?php echo esc_html( $title ); ?></strong>
				<?php endif; ?>
				<?php
				if ( $tip ) {
					self::help( $tip );
				}
				// A link that belongs to the field, at the right of its title: [ url, label, what it does ].
				if ( $link ) {
					printf( '<a class="vsfya-fh-link" href="%1$s" target="_blank" rel="noopener" title="%3$s">%2$s <span aria-hidden="true">↗</span></a>', esc_url( $link[0] ), esc_html( $link[1] ), esc_attr( $link[2] ) );
				}
				?>
				</span>
				<small><?php echo esc_html( $desc ); ?></small>
			</span>
		</div>
		<?php
	}

	/**
	 * Prints the studio document.
	 *
	 * @param string $slug  Gallery slug ('' while new).
	 * @param array  $g     Gallery.
	 * @param bool   $embed Block editor overlay: "Done" button, no back link or embed popover.
	 */
	private static function studio_document( $slug, array $g, $embed = false ) {
		$n     = 'devenzi_video_gallery';
		$usage = $slug ? self::usage() : array();
		$uses  = $slug && isset( $usage[ $slug ] ) ? $usage[ $slug ] : array();

		self::enqueue( 'toplevel_page_' . self::PAGE );
		wp_enqueue_style( 'devenzi-video-studio', DEVENZI_VIDEO_URL . 'assets/css/studio.css', array( 'devenzi-video-admin' ), Devenzi_Video_Plugin::asset_ver( 'assets/css/studio.css' ) );
		wp_enqueue_script( 'devenzi-video-studio', DEVENZI_VIDEO_URL . 'assets/js/studio.js', array( 'devenzi-video-admin' ), Devenzi_Video_Plugin::asset_ver( 'assets/js/studio.js' ), true );
		/**
		 * Fires after the studio assets are enqueued.
		 */
		do_action( 'devenzi_video_studio_enqueue' );
		$layout_names = array();
		foreach ( self::gallery_layouts( $g )[0] as $key => $info ) {
			$layout_names[ $key ] = wp_strip_all_tags( (string) $info[0] );
		}
		wp_localize_script(
			'devenzi-video-studio',
			'devenziVideoStudio',
			array(
				'designUrl' => self::url( 'appearance' ),
				// "Reset" in the design panel and the bars: defaults of a gallery, and the shared style for the style fields.
				'defaults'  => Devenzi_Video_Settings::gallery_defaults(),
				'siteLook'  => Devenzi_Video_Settings::appearance(),
				'embed'     => $embed,
				'layouts'   => $layout_names,
				'icons'     => array(
					'gallery'        => self::icon( 'grid' ),
					'video'          => self::icon( 'play' ),
					'title'          => self::icon( 'type' ),
					'meta'           => self::icon( 'date' ),
					'badge'          => self::icon( 'sparkle' ),
					'play'           => self::icon( 'play' ),
					'controls'       => self::icon( 'next' ),
					'subscribe'      => self::icon( 'bell' ),
					'show_title'     => self::icon( 'type' ),
					'show_date'      => self::icon( 'date' ),
					'show_views'     => self::icon( 'eye' ),
					'show_desc'      => self::icon( 'doc' ),
					'show_new'       => self::icon( 'sparkle' ),
					'show_subscribe' => self::icon( 'bell' ),
					'pl_subscribe'   => self::icon( 'bell' ),
					'views'          => self::icon( 'eye' ),
					'eye'            => self::icon( 'eye' ),
					'palette'        => self::icon( 'palette' ),
					'ban'            => self::icon( 'ban' ),
					'pin'            => self::icon( 'pin' ),
					'chat'           => self::icon( 'chat' ),
					'youtube'        => self::icon( 'youtube' ),
					'undo'           => self::icon( 'undo' ),
					'info'           => self::icon( 'info' ),
				),
				'subs'      => array(
					'gallery'   => __( 'Layout, what is shown and what a click does', 'screenroom' ),
					'video'     => __( 'What the cards show, this video, the look', 'screenroom' ),
					'title'     => __( 'What the cards show', 'screenroom' ),
					'meta'      => __( 'What the cards show', 'screenroom' ),
					'badge'     => __( 'For videos younger than 7 days', 'screenroom' ),
					'play'      => __( 'How it looks and what a click does', 'screenroom' ),
					'controls'  => __( 'How visitors page through the slider', 'screenroom' ),
					'subscribe' => __( 'A button to your YouTube channel', 'screenroom' ),
				),
				'l'         => array(
					'gallery'        => __( 'Gallery', 'screenroom' ),
					'video'          => __( 'Video', 'screenroom' ),
					'title'          => __( 'Title', 'screenroom' ),
					'meta'           => __( 'Date and views', 'screenroom' ),
					'badge'          => __( 'Badge', 'screenroom' ),
					'play'           => __( 'Play button', 'screenroom' ),
					'controls'       => __( 'Arrows and progress', 'screenroom' ),
					'navPlace'       => __( 'Where', 'screenroom' ),
					'navStyle'       => __( 'Arrows', 'screenroom' ),
					'navSize'        => __( 'Size', 'screenroom' ),
					'navProgress'    => __( 'Progress', 'screenroom' ),
					'playIcon'       => __( 'Triangle', 'screenroom' ),
					'subscribe'      => __( '“Subscribe” button', 'screenroom' ),
					'subIcon'        => __( 'Symbol', 'screenroom' ),
					'subColor'       => __( 'Color', 'screenroom' ),
					'subShape'       => __( 'Shape', 'screenroom' ),
					'subPill'        => __( 'Pill', 'screenroom' ),
					'subRounded'     => __( 'Rounded', 'screenroom' ),
					'subText'        => __( 'Change the text', 'screenroom' ),
					'layout'         => __( 'Layout', 'screenroom' ),
					'onClick'        => __( 'On click', 'screenroom' ),
					'inline'         => __( 'Play in place', 'screenroom' ),
					'stage'          => __( 'Large in the row', 'screenroom' ),
					'lightbox'       => __( 'Lightbox', 'screenroom' ),
					'showTitle'      => __( 'Title', 'screenroom' ),
					'showDate'       => __( 'Date', 'screenroom' ),
					'showViews'      => __( 'Views', 'screenroom' ),
					'showDesc'       => __( 'Description', 'screenroom' ),
					'showNew'        => __( '“New” badge', 'screenroom' ),
					'show'           => __( 'Show', 'screenroom' ),
					'hide'           => __( 'Hide this video', 'screenroom' ),
					'pin'            => __( 'Pin to the top', 'screenroom' ),
					'pinLine'        => __( 'Always first in this gallery.', 'screenroom' ),
					'unpin'          => __( 'Unpin', 'screenroom' ),
					'unpinLine'      => __( 'Goes back to its place in the order.', 'screenroom' ),
					'pinned'         => __( 'Pinned to the top.', 'screenroom' ),
					'unpinned'       => __( 'Unpinned.', 'screenroom' ),
					'hidden'         => __( 'Hidden. You can bring it back under “Filter”.', 'screenroom' ),
					'youtube'        => __( 'On YouTube', 'screenroom' ),
					'quote'          => __( 'Edit the quote', 'screenroom' ),
					'look'           => __( 'Shared style under “Design”', 'screenroom' ),
					'ownLook'        => __( 'Give this gallery its own style', 'screenroom' ),
					'moreLook'       => __( 'Cards', 'screenroom' ),
					'showAll'        => __( 'Shown with every video', 'screenroom' ),
					'forAll'         => __( 'For all videos', 'screenroom' ),
					'allGo'          => __( 'Title, date, views, description', 'screenroom' ),
					'allLine'        => __( 'Opens “What is shown” on the right – it applies to every video.', 'screenroom' ),
					'thisVideo'      => __( 'Only this video', 'screenroom' ),
					'lookGo'         => __( 'Change corners, format and hover', 'screenroom' ),
					'resetDone'      => __( 'Back to the defaults.', 'screenroom' ),
					'linkOnly'       => __( 'Videos added only by link bring just their title. Date, views and description appear for videos that are also in one of your channels or playlists.', 'screenroom' ),
					'descImage'      => __( 'With the title on the image, the cards leave the description out, so the picture stays free.', 'screenroom' ),
					'resetShort'     => __( 'Reset', 'screenroom' ),
					'resetHere'      => __( 'Put what you see here back to the defaults', 'screenroom' ),
					'lookLine'       => __( 'Opens “Cards” on the right.', 'screenroom' ),
					'hideLine'       => __( 'Stays out of this gallery. Bring it back under “Filter”.', 'screenroom' ),
					'quoteLine'      => __( 'The quote shown with this video.', 'screenroom' ),
					'youtubeLine'    => __( 'Opens the video in a new tab.', 'screenroom' ),
					'newBadge'       => __( 'New', 'screenroom' ),
					'ownOn'          => __( 'This gallery now has a style of its own.', 'screenroom' ),
					'undoIt'         => __( 'Undo', 'screenroom' ),
					'playMaterial'   => __( 'Material', 'screenroom' ),
					'playMore'       => __( 'More for the play button', 'screenroom' ),
					'playShape'      => __( 'Button shape', 'screenroom' ),
					'glass'          => __( 'Glass', 'screenroom' ),
					'white'          => __( 'White', 'screenroom' ),
					'color'          => __( 'Accent color', 'screenroom' ),
					'circle'         => __( 'Circle', 'screenroom' ),
					'square'         => __( 'Rounded square', 'screenroom' ),
					'wide'           => __( 'Wide', 'screenroom' ),
					'bare'           => __( 'Triangle only', 'screenroom' ),
					'deselect'       => __( 'Close', 'screenroom' ),
					'undo'           => __( 'Undo', 'screenroom' ),
					'redo'           => __( 'Redo', 'screenroom' ),
					'undone'         => __( 'Undone', 'screenroom' ),
					'redone'         => __( 'Redone', 'screenroom' ),
					'panelWidth'     => __( 'Drag to change the width – double-click: back to normal', 'screenroom' ),
					// The step-by-step guide of a new gallery (studio.js).
					'guideTag'       => __( 'Step by step', 'screenroom' ),
					'guideAll'       => __( 'Show all settings', 'screenroom' ),
					'guide1'         => __( 'Videos', 'screenroom' ),
					'guide2'         => __( 'Look', 'screenroom' ),
					'guide3'         => __( 'On a page', 'screenroom' ),
					'guideNext'      => __( 'Next', 'screenroom' ),
					'guideBack'      => __( 'Back', 'screenroom' ),
					'guideDone'      => __( 'Done', 'screenroom' ),
					'g1Title'        => __( 'Which videos should play?', 'screenroom' ),
					'g1Text'         => __( 'Paste a link from YouTube into the field in the preview: your channel, a playlist or a single video. Your videos appear right away.', 'screenroom' ),
					'g1Wait'         => __( 'Waiting for a link …', 'screenroom' ),
					'g1Help'         => __( 'Show me where to find the channel ID', 'screenroom' ),
					'gKind'          => __( 'Videos, Shorts or both?', 'screenroom' ),
					/* translators: %d: number of videos or Shorts the channel's feed lists. */
					'gKindCount'     => __( '%d newest', 'screenroom' ),
					'gKindNone'      => __( 'None yet', 'screenroom' ),
					'shortsWall'     => __( 'The Shorts wall now shows the channel’s Shorts.', 'screenroom' ),
					'shortsLink'     => __( 'A Shorts link: the gallery shows the channel’s Shorts.', 'screenroom' ),
					/* translators: %d: number of videos. */
					'guideCount'     => __( '%d videos in the preview.', 'screenroom' ),
					'g2Title'        => __( 'How should it look?', 'screenroom' ),
					'g2Text'         => __( 'Every click shows in the preview at once. You can change all of it later.', 'screenroom' ),
					'gLayout'        => __( 'Layout', 'screenroom' ),
					'gStyle'         => __( 'Style', 'screenroom' ),
					'gColor'         => __( 'Color', 'screenroom' ),
					'g3Title'        => __( 'Put it on your website', 'screenroom' ),
					'g3Text'         => __( 'Your gallery is saved. Its name is at the top – change it if you like. Then put it on a page:', 'screenroom' ),
					'g3Embed'        => __( 'Your gallery is saved. Click “Done” and it goes into your page.', 'screenroom' ),
					'guideDoneToast' => __( 'Done! Titles, playback and extras wait in the panels on the left and right.', 'screenroom' ),
					/* translators: %s: name of a quick style, e.g. "Cinema". */
					'presetSet'      => __( '%s set:', 'screenroom' ),
					'presetParts'    => array(
						'radius'     => __( 'corners', 'screenroom' ),
						'caption'    => __( 'title position', 'screenroom' ),
						'shadow'     => __( 'shadow', 'screenroom' ),
						'hover'      => __( 'hover effect', 'screenroom' ),
						'play_style' => __( 'play button', 'screenroom' ),
					),
					'toCards'        => __( 'See “Cards”', 'screenroom' ),
					'toPlay'         => __( 'See “Play button”', 'screenroom' ),
				),
			)
		);

		// One topic per thing: each part of the gallery is set in exactly one place.
		$topics = array(
			'layout'   => array( 'grid', __( 'Layout', 'screenroom' ), __( 'Arrangement, and what belongs to it', 'screenroom' ) ),
			'style'    => array( 'palette', __( 'Style and colors', 'screenroom' ), __( 'Quick styles, highlight and text color', 'screenroom' ) ),
			'cards'    => array( 'image', __( 'Cards', 'screenroom' ), __( 'Format, size, corners, title, hover', 'screenroom' ) ),
			'play'     => array( 'play', __( 'Play button', 'screenroom' ), __( 'Material, color and shape', 'screenroom' ) ),
			'shown'    => array( 'eye', __( 'What is shown', 'screenroom' ), __( 'Titles, dates, badges, description', 'screenroom' ) ),
			'playback' => array( 'cursor', __( 'On click', 'screenroom' ), __( 'What happens on a click, and playback', 'screenroom' ) ),
			'extras'   => array( 'sparkle', __( 'Extras', 'screenroom' ), __( 'More for your visitors', 'screenroom' ) ),
		);
		$name   = $g['name'] ? $g['name'] : __( 'New gallery', 'screenroom' );
		$look   = Devenzi_Video_Settings::appearance_for( array_merge( $g, array( 'look_own' => 1 ) ) );
		?>
		<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php /* translators: %s: name of the gallery. */ ?>
<title><?php echo esc_html( sprintf( __( '%s – Screenroom Studio', 'screenroom' ), $name ) ); ?></title>
		<?php
		// The studio is its own document without the admin head, so WordPress never unhooks its old emoji styles
		// (deprecated since 6.4, a notice with WP_DEBUG). The studio needs no emoji styles.
		remove_action( 'wp_print_styles', 'print_emoji_styles' );
		wp_print_styles();
		wp_print_head_scripts();
		?>
</head>
<body class="vsfs-body is-design<?php echo $embed ? ' is-embed' : ''; ?>">
<form class="vsfy-admin vsfs" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-vsfy-form="gallery" data-slug="<?php echo esc_attr( $slug ); ?>" data-configured="<?php echo $slug && Devenzi_Video_Settings::is_configured( $g ) ? '1' : '0'; ?>">
	<input type="hidden" name="action" value="devenzi_video_save_gallery">
	<input type="hidden" name="slug" value="<?php echo esc_attr( $slug ); ?>">
	<input type="hidden" name="rev" value="<?php echo esc_attr( (string) ( $g['rev'] ?? '' ) ); ?>">
		<?php wp_nonce_field( 'devenzi_video_save_gallery' ); ?>

	<header class="vsfs-top">
		<div class="vsfs-titlebar vsfs-float">
			<?php if ( ! $embed ) : ?>
				<a class="vsfs-back" href="<?php echo esc_url( self::url( 'galleries' ) ); ?>" title="<?php esc_attr_e( 'All galleries', 'screenroom' ); ?>"><?php self::the_icon( 'back' ); ?><span class="screen-reader-text"><?php esc_html_e( 'All galleries', 'screenroom' ); ?></span></a>
			<?php endif; ?>
			<span class="vsfya-logo" aria-hidden="true"><img src="<?php echo esc_url( DEVENZI_VIDEO_URL . 'assets/img/screenroom.svg' ); ?>" alt="" width="42" height="42"></span>
			<label class="screen-reader-text" for="vsfy-name"><?php esc_html_e( 'Name', 'screenroom' ); ?></label>
			<?php
			// The gallery made on install is called "Default" until someone names it: show the placeholder instead,
			// admin.js fills in the name of the channel or playlist once it is found.
			$shown_name = ( ! Devenzi_Video_Settings::is_configured( $g ) && __( 'Default', 'screenroom' ) === $g['name'] ) ? '' : $g['name'];
			?>
			<span class="vsfs-name-wrap">
				<input id="vsfy-name" class="vsfs-name" type="text" name="<?php echo esc_attr( $n ); ?>[name]" value="<?php echo esc_attr( $shown_name ); ?>" placeholder="<?php esc_attr_e( 'Name of the gallery, e.g. Home page', 'screenroom' ); ?>">
				<span class="vsfs-name-pen" aria-hidden="true"><?php self::the_icon( 'edit' ); ?></span>
			</span>
			<span class="vsfya-state" data-vsfy-state><i></i><span><?php echo $slug && Devenzi_Video_Settings::is_configured( $g ) ? esc_html__( 'All changes saved', 'screenroom' ) : esc_html__( 'Saved as soon as videos are found', 'screenroom' ); ?></span></span>
			<noscript><button type="submit" class="vsfya-btn vsfya-btn--primary vsfya-btn--sm"><?php esc_html_e( 'Save gallery', 'screenroom' ); ?></button></noscript>
		</div>
		<div class="vsfs-mode vsfs-float" data-devenzi-helfer-ort="screenroom/studio.modus" role="group" aria-label="<?php esc_attr_e( 'Mode', 'screenroom' ); ?>">
			<button type="button" data-vsfs-mode="design" aria-pressed="true"><?php self::the_icon( 'cursor' ); ?><?php echo esc_html_x( 'Design', 'studio mode', 'screenroom' ); ?></button>
			<button type="button" data-vsfs-mode="preview" aria-pressed="false"><?php self::the_icon( 'play' ); ?><?php esc_html_e( 'Try it', 'screenroom' ); ?></button>
		</div>
		<?php if ( $embed ) : ?>
			<button type="button" class="vsfs-btn vsfs-btn--done" data-vsfs-done><?php self::the_icon( 'check' ); ?><?php esc_html_e( 'Done', 'screenroom' ); ?></button>
		<?php else : ?>
			<div class="vsfs-embedwrap" data-devenzi-helfer-ort="screenroom/studio.einbinden">
				<?php // The shortcode always in view, one click copies it; a new gallery gets it once it is saved (admin.js). ?>
				<button type="button" class="vsfs-code" data-vsfs-code data-vsfy-copy="<?php echo esc_attr( self::shortcode( $slug ) ); ?>" data-vsfy-copy-note="<?php echo esc_attr( __( 'Paste it where the gallery should appear: a “Shortcode” block, Elementor’s “Shortcode” widget or any other page builder.', 'screenroom' ) ); ?>" title="<?php esc_attr_e( 'Copy the shortcode', 'screenroom' ); ?>"<?php echo $slug && Devenzi_Video_Settings::is_configured( $g ) ? '' : ' hidden'; ?>><code><?php echo esc_html( self::shortcode( $slug ) ); ?></code><?php self::the_icon( 'copy' ); ?><span><?php esc_html_e( 'Copy', 'screenroom' ); ?></span></button>
				<button type="button" class="vsfs-btn" data-vsfs-embed aria-expanded="false"><?php self::the_icon( 'code' ); ?><?php esc_html_e( 'Add to a page', 'screenroom' ); ?></button>
				<div class="vsfs-pop vsfs-float" data-vsfs-embed-pop hidden>
					<div data-vsfy-embed><?php self::editor_embed( $slug, $g, $uses ); ?></div>
				</div>
			</div>
		<?php endif; ?>
	</header>

	<aside class="vsfs-panel vsfs-left" aria-label="<?php esc_attr_e( 'Videos', 'screenroom' ); ?>">
		<div class="vsfs-head"><span class="vsfs-head-ic"><?php self::the_icon( 'play' ); ?></span><div><h2><?php esc_html_e( 'Videos', 'screenroom' ); ?></h2><small><?php esc_html_e( 'Where they come from and which are shown', 'screenroom' ); ?></small></div></div>
		<div class="vsfs-scroll">
			<?php self::editor_source( $g, $n ); ?>
		</div>
		<span class="vsfs-grip" data-vsfs-grip="l" role="separator" aria-orientation="vertical" tabindex="0"></span>
	</aside>

	<main class="vsfs-stage" aria-label="<?php esc_attr_e( 'Preview', 'screenroom' ); ?>">
		<?php // "Try it" uses the widths of the theme, so the preview shows as many videos side by side as the page. ?>
		<div class="vsfya-frame vsfs-page" data-vsfy-preview-frame style="<?php echo esc_attr( self::theme_widths() ); ?>">
			<?php // Mock page around the preview for "Try it" mode. ?>
			<div class="vsfs-site vsfs-site--top" aria-hidden="true">
				<div class="vsfs-browser"><i></i><i></i><i></i><span><?php echo esc_html( wp_parse_url( home_url( '/videos/' ), PHP_URL_HOST ) . '/videos/' ); ?></span></div>
				<div class="vsfs-site-head"><b class="vsfs-site-logo"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></b><span class="vsfs-site-nav"><i></i><i></i><i></i><i class="is-btn"></i></span></div>
				<div class="vsfs-site-hero"><strong><?php esc_html_e( 'Our videos', 'screenroom' ); ?></strong><i></i><i class="is-short"></i></div>
			</div>
			<div class="vsfya-preview-inner" data-vsfy-preview aria-live="polite"></div>
			<div class="vsfs-site vsfs-site--bottom" aria-hidden="true">
				<div class="vsfs-site-cols"><span><b></b><i></i><i></i><i class="is-short"></i></span><span><b></b><i></i><i></i><i class="is-short"></i></span><span><b></b><i></i><i></i><i class="is-short"></i></span></div>
				<div class="vsfs-site-foot"><b></b><i></i></div>
			</div>
		</div>
	</main>

	<aside class="vsfs-panel vsfs-right" aria-label="<?php esc_attr_e( 'Design', 'screenroom' ); ?>">
		<div class="vsfs-head"><span class="vsfs-head-ic"><?php self::the_icon( 'palette' ); ?></span><div><h2><?php esc_html_e( 'Design', 'screenroom' ); ?></h2><small><?php esc_html_e( 'For this gallery', 'screenroom' ); ?></small></div>
			<?php // studio.js shows it as soon as the design differs from the defaults. ?>
			<button type="button" class="vsfs-reset" data-vsfs-reset hidden title="<?php esc_attr_e( 'Layout, style, what is shown and playback back to the defaults', 'screenroom' ); ?>"><?php self::the_icon( 'undo' ); ?><?php esc_html_e( 'Reset', 'screenroom' ); ?></button>
		</div>
		<nav class="vsfs-rail" aria-label="<?php esc_attr_e( 'Topics', 'screenroom' ); ?>">
			<?php foreach ( $topics as $key => $t ) : ?>
				<button type="button" data-rail="<?php echo esc_attr( $key ); ?>" title="<?php echo esc_attr( $t[1] ); ?>"><?php self::the_icon( $t[0] ); ?><span class="screen-reader-text"><?php echo esc_html( $t[1] ); ?></span></button>
			<?php endforeach; ?>
		</nav>
		<div class="vsfs-scroll" data-vsfs-topics>
			<?php if ( 'show' === get_option( Devenzi_Video_Migration::OPT_PANEL_NOTE ) ) : ?>
				<div class="vsfs-note" data-vsfy-panel-note role="note">
					<strong><?php self::the_icon( 'sparkle' ); ?><?php esc_html_e( 'This panel has a new order', 'screenroom' ); ?></strong>
					<p><?php esc_html_e( 'Every part now has its color right where you set it up: play button, arrows, badge and the mark of the current video. Your galleries look the same as before.', 'screenroom' ); ?></p>
					<button type="button" class="vsfs-note-ok" data-vsfy-panel-note-ok><?php esc_html_e( 'Got it', 'screenroom' ); ?></button>
				</div>
			<?php endif; ?>
			<section class="vsfs-sect" data-topic="layout" data-devenzi-helfer-ort="screenroom/studio.layout">
				<?php self::studio_sh( $topics['layout'][0], $topics['layout'][1], $topics['layout'][2], 'layout' ); ?>
				<?php self::editor_layout( $g, $n, $look ); ?>
			</section>
			<section class="vsfs-sect" data-topic="style" data-devenzi-helfer-ort="screenroom/studio.style">
				<?php self::studio_sh( $topics['style'][0], $topics['style'][1], $topics['style'][2], 'style' ); ?>
				<div class="vsfs-look vsfs-look--quick">
					<?php self::appearance_fields( $look, $n . '[look]', true, 'style' ); ?>
				</div>
				<?php // "Shared or own style" is no question up front: changing a style field gives the gallery its own (studio.js). ?>
				<div class="vsfs-look-mode">
					<input type="radio" class="screen-reader-text" tabindex="-1" aria-hidden="true" name="<?php echo esc_attr( $n ); ?>[look_own]" value="0" <?php checked( empty( $g['look_own'] ) ); ?>>
					<input type="radio" class="screen-reader-text" tabindex="-1" aria-hidden="true" name="<?php echo esc_attr( $n ); ?>[look_own]" value="1" <?php checked( ! empty( $g['look_own'] ) ); ?>>
					<p class="vsfs-look-line is-shared"><?php self::the_icon( 'home' ); ?><span><?php esc_html_e( 'Uses the shared style of all galleries.', 'screenroom' ); ?> <a href="<?php echo esc_url( self::url( 'appearance' ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Change it under Design', 'screenroom' ); ?></a></span></p>
					<p class="vsfs-look-line is-own"><?php self::the_icon( 'palette' ); ?><span><?php esc_html_e( 'This gallery has a style of its own.', 'screenroom' ); ?> <button type="button" data-vsfs-look-shared><?php esc_html_e( 'Use the shared style again', 'screenroom' ); ?></button></span></p>
				</div>
			</section>
			<section class="vsfs-sect" data-topic="cards" data-devenzi-helfer-ort="screenroom/studio.cards">
				<?php self::studio_sh( $topics['cards'][0], $topics['cards'][1], $topics['cards'][2], '', true ); ?>
				<?php // Changing a value here gives the gallery a style of its own (studio.js); the line under "Style and colors" says which. ?>
				<div class="vsfs-look">
					<input type="hidden" name="<?php echo esc_attr( $n ); ?>[look][_toggles]" value="1">
					<?php self::appearance_fields( $look, $n . '[look]', true, 'cards' ); ?>
				</div>
			</section>
			<section class="vsfs-sect" data-topic="play" data-devenzi-helfer-ort="screenroom/studio.play">
				<?php self::studio_sh( $topics['play'][0], $topics['play'][1], $topics['play'][2], '', true ); ?>
				<div class="vsfs-look">
					<?php self::appearance_fields( $look, $n . '[look]', true, 'play' ); ?>
				</div>
			</section>
			<section class="vsfs-sect" data-topic="shown" data-devenzi-helfer-ort="screenroom/studio.shown">
				<?php self::studio_sh( $topics['shown'][0], $topics['shown'][1], $topics['shown'][2], '', true ); ?>
				<?php self::editor_shown( $g, $n, $look ); ?>
			</section>
			<section class="vsfs-sect" data-topic="playback" data-devenzi-helfer-ort="screenroom/studio.playback">
				<?php self::studio_sh( $topics['playback'][0], $topics['playback'][1], $topics['playback'][2] ); ?>
				<?php self::editor_playback( $g, $n, $look ); ?>
			</section>
			<section class="vsfs-sect" data-topic="extras" data-devenzi-helfer-ort="screenroom/studio.extras">
				<?php self::studio_sh( $topics['extras'][0], $topics['extras'][1], $topics['extras'][2], '', true ); ?>
				<?php self::editor_extras( $g, $n, $look ); ?>
			</section>
		</div>
		<span class="vsfs-grip" data-vsfs-grip="r" role="separator" aria-orientation="vertical" tabindex="0"></span>
	</aside>

	<div class="vsfs-dock" role="toolbar" aria-label="<?php esc_attr_e( 'Preview', 'screenroom' ); ?>">
		<button type="button" class="is-active" data-vsfy-device="100%" aria-pressed="true" title="<?php esc_attr_e( 'Desktop', 'screenroom' ); ?>"><?php self::the_icon( 'desktop' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Desktop', 'screenroom' ); ?></span></button>
		<button type="button" data-vsfy-device="768px" aria-pressed="false" title="<?php esc_attr_e( 'Tablet', 'screenroom' ); ?>"><?php self::the_icon( 'tablet' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Tablet', 'screenroom' ); ?></span></button>
		<button type="button" data-vsfy-device="390px" aria-pressed="false" title="<?php esc_attr_e( 'Phone', 'screenroom' ); ?>"><?php self::the_icon( 'phone' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Phone', 'screenroom' ); ?></span></button>
		<?php // "Try it": how wide the gallery sits on the page, as the block's alignment sets it there. Wide first: Screenroom puts the block on a page so (block_markup()). ?>
		<span class="vsfs-dock-sep vsfs-dock-try" aria-hidden="true"></span>
		<button type="button" class="vsfs-dock-try" data-vsfs-align="content" aria-pressed="false" title="<?php esc_attr_e( 'Gallery as wide as the text', 'screenroom' ); ?>"><?php self::the_icon( 'w-content' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Gallery as wide as the text', 'screenroom' ); ?></span></button>
		<button type="button" class="vsfs-dock-try is-active" data-vsfs-align="wide" aria-pressed="true" title="<?php esc_attr_e( 'Wide gallery', 'screenroom' ); ?>"><?php self::the_icon( 'w-wide' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Wide gallery', 'screenroom' ); ?></span></button>
		<button type="button" class="vsfs-dock-try" data-vsfs-align="full" aria-pressed="false" title="<?php esc_attr_e( 'Gallery across the full width', 'screenroom' ); ?>"><?php self::the_icon( 'w-full' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Gallery across the full width', 'screenroom' ); ?></span></button>
		<span class="vsfs-dock-sep" aria-hidden="true"></span>
		<button type="button" class="is-active" data-vsfy-preview-bg="light" aria-pressed="true" title="<?php esc_attr_e( 'Light website', 'screenroom' ); ?>"><?php self::the_icon( 'sun' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Light website', 'screenroom' ); ?></span></button>
		<button type="button" data-vsfy-preview-bg="dark" aria-pressed="false" title="<?php esc_attr_e( 'Dark website', 'screenroom' ); ?>"><?php self::the_icon( 'moon' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Dark website', 'screenroom' ); ?></span></button>
		<span class="vsfs-dock-sep" aria-hidden="true"></span>
		<button type="button" data-vsfs-undo disabled><?php self::the_icon( 'undo' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Undo', 'screenroom' ); ?></span></button>
		<button type="button" data-vsfs-redo disabled><?php self::the_icon( 'redo' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Redo', 'screenroom' ); ?></span></button>
	</div>
</form>
		<?php wp_print_footer_scripts(); ?>
</body>
</html>
		<?php
	}
}
