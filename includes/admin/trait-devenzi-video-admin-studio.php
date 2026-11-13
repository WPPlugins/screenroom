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
		$slug = isset( $_GET['gallery'] ) ? sanitize_key( wp_unslash( $_GET['gallery'] ) ) : null;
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
	 * Renders a studio section header.
	 *
	 * @param string $icon  Icon name.
	 * @param string $title Title.
	 * @param string $sub   Subtitle.
	 */
	private static function studio_sh( $icon, $title, $sub ) {
		?>
		<div class="vsfs-sh"><span class="vsfs-sh-ic"><?php self::the_icon( $icon ); ?></span><div><h3><?php echo esc_html( $title ); ?></h3><small><?php echo esc_html( $sub ); ?></small></div></div>
		<?php
	}

	/**
	 * Field head in the studio: icon tile, title and a short description, like the setting rows of the design panel.
	 *
	 * @param string $icon  Icon name.
	 * @param string $title Title.
	 * @param string $desc  Short description.
	 * @param string $field ID of the field the title labels, or ''.
	 */
	private static function studio_fh( $icon, $title, $desc, $field = '' ) {
		?>
		<div class="vsfs-fh">
			<span class="vsfya-set-ic"><?php self::the_icon( $icon ); ?></span>
			<span class="vsfs-fh-text">
				<?php if ( $field ) : ?>
					<label for="<?php echo esc_attr( $field ); ?>"><?php echo esc_html( $title ); ?></label>
				<?php else : ?>
					<strong><?php echo esc_html( $title ); ?></strong>
				<?php endif; ?>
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
		wp_enqueue_style( 'devenzi-video-studio', DEVENZI_VIDEO_URL . 'assets/css/studio.css', array( 'devenzi-video-admin' ), DEVENZI_VIDEO_VERSION );
		wp_enqueue_script( 'devenzi-video-studio', DEVENZI_VIDEO_URL . 'assets/js/studio.js', array( 'devenzi-video-admin' ), DEVENZI_VIDEO_VERSION, true );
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
				'embed'     => $embed,
				'layouts'   => $layout_names,
				'icons'     => array(
					'gallery'   => self::icon( 'grid' ),
					'video'     => self::icon( 'play' ),
					'title'     => self::icon( 'type' ),
					'meta'      => self::icon( 'date' ),
					'badge'     => self::icon( 'sparkle' ),
					'play'      => self::icon( 'play' ),
					'controls'  => self::icon( 'next' ),
					'subscribe' => self::icon( 'bell' ),
				),
				'subs'      => array(
					'gallery'   => __( 'Layout, what is shown and what a click does', 'screenroom' ),
					'video'     => __( 'This one video', 'screenroom' ),
					'title'     => __( 'What the cards show', 'screenroom' ),
					'meta'      => __( 'What the cards show', 'screenroom' ),
					'badge'     => __( 'For videos younger than 7 days', 'screenroom' ),
					'play'      => __( 'How it looks and what a click does', 'screenroom' ),
					'controls'  => __( 'How visitors page through the slider', 'screenroom' ),
					'subscribe' => __( 'A button to your YouTube channel', 'screenroom' ),
				),
				'l'         => array(
					'gallery'    => __( 'Gallery', 'screenroom' ),
					'video'      => __( 'Video', 'screenroom' ),
					'title'      => __( 'Title', 'screenroom' ),
					'meta'       => __( 'Date and views', 'screenroom' ),
					'badge'      => __( 'Badge', 'screenroom' ),
					'play'       => __( 'Play button', 'screenroom' ),
					'controls'   => __( 'Arrows and progress', 'screenroom' ),
					'navPlace'   => __( 'Where', 'screenroom' ),
					'navStyle'   => __( 'Arrows', 'screenroom' ),
					'navSize'    => __( 'Size', 'screenroom' ),
					'navProgress' => __( 'Progress', 'screenroom' ),
					'playIcon'   => __( 'Triangle', 'screenroom' ),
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
					'hidden'     => __( 'Hidden. You can bring it back under “Filter”.', 'screenroom' ),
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
	<input type="hidden" name="rev" value="<?php echo esc_attr( (string) ( $g['rev'] ?? '' ) ); ?>">
		<?php wp_nonce_field( 'devenzi_video_save_gallery' ); ?>

	<header class="vsfs-top">
		<div class="vsfs-titlebar vsfs-float">
			<?php if ( ! $embed ) : ?>
				<a class="vsfs-back" href="<?php echo esc_url( self::url( 'galleries' ) ); ?>" title="<?php esc_attr_e( 'All galleries', 'screenroom' ); ?>"><?php self::the_icon( 'back' ); ?><span class="screen-reader-text"><?php esc_html_e( 'All galleries', 'screenroom' ); ?></span></a>
			<?php endif; ?>
			<span class="vsfya-logo" aria-hidden="true"><img src="<?php echo esc_url( DEVENZI_VIDEO_URL . 'assets/img/screenroom.svg' ); ?>" alt="" width="42" height="42"></span>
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
