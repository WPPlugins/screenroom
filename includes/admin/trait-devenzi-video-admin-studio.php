<?php
/**
 * Admin: the studio – the gallery editor as a page of its own, full screen.
 * Part of Devenzi_Video_Admin – a trait, so the methods keep calling each other with self::.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * The studio (docs/design-system.md, sections 2 and 6): its own HTML document without the WordPress admin around it.
 * The real gallery sits in the middle; "Videos" on the left, "Design" on the right with a rail of topics, devices and
 * the website background in a dark bar below. It saves itself (admin.js); Pro adds its fields through the same hooks
 * as before.
 */
trait Devenzi_Video_Admin_Studio {

	/**
	 * Address of the studio.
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
	 * Registers the studio as a page without a menu entry (WordPress lets nobody open unknown pages).
	 */
	public static function studio_menu() {
		add_submenu_page( 'options.php', __( 'Studio', 'screenroom' ), '', self::cap(), self::STUDIO, '__return_null' );
	}

	/**
	 * Opens the studio: old editor links lead there, and the studio itself is printed before WordPress starts its admin
	 * page (admin_init) – then nothing else is sent.
	 */
	public static function studio_route() {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only navigation parameters.
		if ( ! isset( $_GET['page'] ) ) {
			return;
		}
		$page = sanitize_key( wp_unslash( $_GET['page'] ) );
		$slug = isset( $_GET['gallery'] ) ? sanitize_key( wp_unslash( $_GET['gallery'] ) ) : null;
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		// Opened as a layer over the block editor (the block's "Edit in the studio").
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
		self::studio_document( (string) $slug, $gallery ? $gallery : Devenzi_Video_Settings::new_gallery(), $embed );
		exit;
	}

	/**
	 * Head of a studio section: large icon in the accent colour, title and what it is for.
	 *
	 * @param string $icon  Icon name.
	 * @param string $title Title.
	 * @param string $sub   One line.
	 */
	private static function studio_sh( $icon, $title, $sub ) {
		?>
		<div class="vsfs-sh"><span class="vsfs-sh-ic"><?php self::the_icon( $icon ); ?></span><div><h3><?php echo esc_html( $title ); ?></h3><small><?php echo esc_html( $sub ); ?></small></div></div>
		<?php
	}

	/**
	 * The studio as its own document.
	 *
	 * @param string $slug  Gallery slug ('' while new).
	 * @param array  $g     Gallery.
	 * @param bool   $embed As a layer over the block editor: "Done" instead of the way back, no embed popover.
	 */
	private static function studio_document( $slug, array $g, $embed = false ) {
		$n     = 'devenzi_video_gallery';
		$usage = $slug ? self::usage() : array();
		$uses  = $slug && isset( $usage[ $slug ] ) ? $usage[ $slug ] : array();

		self::enqueue( 'toplevel_page_' . self::PAGE );
		wp_enqueue_style( 'devenzi-video-studio', DEVENZI_VIDEO_URL . 'assets/css/studio.css', array( 'devenzi-video-admin' ), DEVENZI_VIDEO_VERSION );
		wp_enqueue_script( 'devenzi-video-studio', DEVENZI_VIDEO_URL . 'assets/js/studio.js', array( 'devenzi-video-admin' ), DEVENZI_VIDEO_VERSION, true );
		/**
		 * Extensions load what the studio needs (Pro: its front end for the preview).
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
				'embed'     => $embed,
				'layouts'   => $layout_names,
				'l'         => array(
					'gallery'    => __( 'Gallery', 'screenroom' ),
					'video'      => __( 'Video', 'screenroom' ),
					'title'      => __( 'Title', 'screenroom' ),
					'meta'       => __( 'Date and views', 'screenroom' ),
					'badge'      => __( 'Badge', 'screenroom' ),
					'play'       => __( 'Play button', 'screenroom' ),
					'controls'   => __( 'Arrows and dots', 'screenroom' ),
					'subscribe'  => __( '“Subscribe” button', 'screenroom' ),
					'layout'     => __( 'Layout', 'screenroom' ),
					'onClick'    => __( 'On click', 'screenroom' ),
					'inline'     => __( 'In place', 'screenroom' ),
					'stage'      => __( 'Large in the row', 'screenroom' ),
					'lightbox'   => __( 'Lightbox', 'screenroom' ),
					'showTitle'  => __( 'Title', 'screenroom' ),
					'showDate'   => __( 'Date', 'screenroom' ),
					'showViews'  => __( 'Views', 'screenroom' ),
					'showDesc'   => __( 'Description', 'screenroom' ),
					'showNew'    => __( '“New” badge', 'screenroom' ),
					'show'       => __( 'Show', 'screenroom' ),
					'hide'       => __( 'Hide this video', 'screenroom' ),
					'hidden'     => __( 'Hidden – shown again under “Filter and hide videos”', 'screenroom' ),
					'youtube'    => __( 'On YouTube', 'screenroom' ),
					'quote'      => __( 'Edit the quote', 'screenroom' ),
					'look'       => __( 'Website style under “Design”', 'screenroom' ),
					'ownLook'    => __( 'Give this gallery its own style', 'screenroom' ),
					'moreLook'   => __( 'Colors and shapes', 'screenroom' ),
					'playStyle'  => __( 'Play button', 'screenroom' ),
					'playShape'  => __( 'Button shape', 'screenroom' ),
					'glass'      => __( 'Glass', 'screenroom' ),
					'white'      => __( 'White', 'screenroom' ),
					'color'      => __( 'Color', 'screenroom' ),
					'circle'     => __( 'Circle', 'screenroom' ),
					'square'     => __( 'Rounded square', 'screenroom' ),
					'wide'       => __( 'Wide', 'screenroom' ),
					'bare'       => __( 'Triangle only', 'screenroom' ),
					'deselect'   => __( 'Close', 'screenroom' ),
					'undo'       => __( 'Undo', 'screenroom' ),
					'redo'       => __( 'Redo', 'screenroom' ),
					'undone'     => __( 'Undone', 'screenroom' ),
					'redone'     => __( 'Redone', 'screenroom' ),
					'panelWidth' => __( 'Drag to change the width – double-click: back to normal', 'screenroom' ),
				),
			)
		);

		// The topics of the design panel, in this order; Pro sections join through the hooks inside them.
		$topics = array(
			'layout'   => array( 'grid', __( 'Layout', 'screenroom' ), __( 'How the videos are arranged', 'screenroom' ) ),
			'look'     => array( 'palette', __( 'Colors and shapes', 'screenroom' ), __( 'Color, corners, play button, effects', 'screenroom' ) ),
			'shown'    => array( 'eye', __( 'What is shown', 'screenroom' ), __( 'Titles, dates, badges, description', 'screenroom' ) ),
			'playback' => array( 'play', __( 'Playback', 'screenroom' ), __( 'What happens on a click', 'screenroom' ) ),
			'extras'   => array( 'sparkle', __( 'Extras', 'screenroom' ), __( 'More for your visitors', 'screenroom' ) ),
		);
		$name   = $g['name'] ? $g['name'] : __( 'New gallery', 'screenroom' );
		?>
		<!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
		<?php /* translators: %s: name of the gallery. */ ?>
<title><?php echo esc_html( sprintf( __( '%s – Screenroom Studio', 'screenroom' ), $name ) ); ?></title>
		<?php
		wp_print_styles();
		wp_print_head_scripts();
		?>
</head>
<body class="vsfs-body is-design<?php echo $embed ? ' is-embed' : ''; ?>">
<form class="vsfy-admin vsfs" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" data-vsfy-form="gallery" data-slug="<?php echo esc_attr( $slug ); ?>">
	<input type="hidden" name="action" value="devenzi_video_save_gallery">
	<input type="hidden" name="slug" value="<?php echo esc_attr( $slug ); ?>">
		<?php wp_nonce_field( 'devenzi_video_save_gallery' ); ?>

	<header class="vsfs-top">
		<div class="vsfs-titlebar vsfs-float">
			<?php if ( ! $embed ) : ?>
				<a class="vsfs-back" href="<?php echo esc_url( self::url( 'galleries' ) ); ?>" title="<?php esc_attr_e( 'All galleries', 'screenroom' ); ?>"><?php self::the_icon( 'back' ); ?><span class="screen-reader-text"><?php esc_html_e( 'All galleries', 'screenroom' ); ?></span></a>
			<?php endif; ?>
			<span class="vsfya-logo" aria-hidden="true"><svg viewBox="0 0 26 26"><rect x="3" y="6" width="20" height="14" rx="3.5" fill="#3d5bb0"/><circle cx="13" cy="13" r="4.6" fill="#ffb84d"/><path d="M11.6 10.8 L15.4 13 L11.6 15.2 Z" fill="#14161f"/></svg></span>
			<label class="screen-reader-text" for="vsfy-name"><?php esc_html_e( 'Name', 'screenroom' ); ?></label>
			<input id="vsfy-name" class="vsfs-name" type="text" name="<?php echo esc_attr( $n ); ?>[name]" value="<?php echo esc_attr( $g['name'] ); ?>" placeholder="<?php esc_attr_e( 'Name of the gallery, e.g. Home page', 'screenroom' ); ?>">
			<span class="vsfya-state" data-vsfy-state><i></i><span><?php echo $slug ? esc_html__( 'All changes saved', 'screenroom' ) : esc_html__( 'Saved as soon as videos are found', 'screenroom' ); ?></span></span>
			<noscript><button type="submit" class="vsfya-btn vsfya-btn--primary vsfya-btn--sm"><?php esc_html_e( 'Save gallery', 'screenroom' ); ?></button></noscript>
		</div>
		<div class="vsfs-mode vsfs-float" role="group" aria-label="<?php esc_attr_e( 'Mode', 'screenroom' ); ?>">
			<button type="button" data-vsfs-mode="design" aria-pressed="true"><?php self::the_icon( 'cursor' ); ?><?php echo esc_html_x( 'Design', 'studio mode', 'screenroom' ); ?></button>
			<button type="button" data-vsfs-mode="preview" aria-pressed="false"><?php self::the_icon( 'play' ); ?><?php esc_html_e( 'Try it', 'screenroom' ); ?></button>
		</div>
		<?php if ( $embed ) : ?>
			<button type="button" class="vsfs-btn vsfs-btn--done" data-vsfs-done><?php self::the_icon( 'check' ); ?><?php esc_html_e( 'Done', 'screenroom' ); ?></button>
		<?php else : ?>
			<div class="vsfs-embedwrap">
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
		<div class="vsfya-frame vsfs-page" data-vsfy-preview-frame>
			<div class="vsfya-preview-inner" data-vsfy-preview aria-live="polite"></div>
		</div>
	</main>

	<aside class="vsfs-panel vsfs-right" aria-label="<?php esc_attr_e( 'Design', 'screenroom' ); ?>">
		<div class="vsfs-head"><span class="vsfs-head-ic"><?php self::the_icon( 'palette' ); ?></span><div><h2><?php esc_html_e( 'Design', 'screenroom' ); ?></h2><small><?php esc_html_e( 'For this gallery', 'screenroom' ); ?></small></div></div>
		<nav class="vsfs-rail" aria-label="<?php esc_attr_e( 'Topics', 'screenroom' ); ?>">
			<?php foreach ( $topics as $key => $t ) : ?>
				<button type="button" data-rail="<?php echo esc_attr( $key ); ?>" title="<?php echo esc_attr( $t[1] ); ?>"><?php self::the_icon( $t[0] ); ?><span class="screen-reader-text"><?php echo esc_html( $t[1] ); ?></span></button>
			<?php endforeach; ?>
		</nav>
		<div class="vsfs-scroll" data-vsfs-topics>
			<section class="vsfs-sect" data-topic="layout">
				<?php self::studio_sh( $topics['layout'][0], $topics['layout'][1], $topics['layout'][2] ); ?>
				<?php self::editor_layout( $g, $n ); ?>
			</section>
			<section class="vsfs-sect" data-topic="look">
				<?php self::studio_sh( $topics['look'][0], $topics['look'][1], $topics['look'][2] ); ?>
				<?php self::toggle( $n . '[look_own]', ! empty( $g['look_own'] ), __( 'A style of its own', 'screenroom' ), __( 'Color, corners, play button and effects for this gallery alone. Off: as on the rest of the website. Titles, dates and the like are under “What is shown”.', 'screenroom' ), 'palette' ); ?>
				<div data-vsfy-show-if="<?php echo esc_attr( $n ); ?>[look_own]=1" class="vsfs-look">
					<input type="hidden" name="<?php echo esc_attr( $n ); ?>[look][_toggles]" value="1">
					<?php self::appearance_fields( Devenzi_Video_Settings::appearance_for( array_merge( $g, array( 'look_own' => 1 ) ) ), $n . '[look]', true ); ?>
				</div>
			</section>
			<section class="vsfs-sect" data-topic="shown">
				<?php self::studio_sh( $topics['shown'][0], $topics['shown'][1], $topics['shown'][2] ); ?>
				<?php self::editor_shown( $g, $n ); ?>
			</section>
			<section class="vsfs-sect" data-topic="playback">
				<?php self::studio_sh( $topics['playback'][0], $topics['playback'][1], $topics['playback'][2] ); ?>
				<?php self::editor_playback( $g, $n ); ?>
			</section>
			<section class="vsfs-sect" data-topic="extras">
				<?php self::studio_sh( $topics['extras'][0], $topics['extras'][1], $topics['extras'][2] ); ?>
				<?php self::editor_extras( $g, $n ); ?>
			</section>
		</div>
		<span class="vsfs-grip" data-vsfs-grip="r" role="separator" aria-orientation="vertical" tabindex="0"></span>
	</aside>

	<div class="vsfs-dock" role="toolbar" aria-label="<?php esc_attr_e( 'Preview', 'screenroom' ); ?>">
		<button type="button" class="is-active" data-vsfy-device="100%" aria-pressed="true" title="<?php esc_attr_e( 'Desktop', 'screenroom' ); ?>"><?php self::the_icon( 'desktop' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Desktop', 'screenroom' ); ?></span></button>
		<button type="button" data-vsfy-device="768px" aria-pressed="false" title="<?php esc_attr_e( 'Tablet', 'screenroom' ); ?>"><?php self::the_icon( 'tablet' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Tablet', 'screenroom' ); ?></span></button>
		<button type="button" data-vsfy-device="390px" aria-pressed="false" title="<?php esc_attr_e( 'Phone', 'screenroom' ); ?>"><?php self::the_icon( 'phone' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Phone', 'screenroom' ); ?></span></button>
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
