<?php
/**
 * Admin: the design tab.
 * Part of Devenzi_Video_Admin – a trait, so the methods keep calling each other with self::.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the design tab.
 */
trait Devenzi_Video_Admin_Design {

	/* ---------- Design ---------- */

	/**
	 * Appearance settings with preview.
	 */
	private static function tab_appearance() {
		$a   = Devenzi_Video_Settings::appearance();
		$opt = Devenzi_Video_Settings::OPT_APPEARANCE;
		?>
		<?php // "Reset to defaults" is one of the places to start in the head; this button does the work. ?>
		<button type="button" data-vsfy-reset hidden><?php esc_html_e( 'Reset to defaults', 'screenroom' ); ?></button>

		<form class="vsfya-editor" method="post" action="options.php" data-vsfy-form="appearance" data-vsfy-autosave="appearance" data-defaults="<?php echo esc_attr( wp_json_encode( Devenzi_Video_Settings::appearance_defaults() ) ); ?>">
			<?php settings_fields( 'devenzi_video_appearance' ); ?>
			<p class="vsfya-tip vsfya-tip--flush"><?php self::the_icon( 'bulb' ); ?><span><?php esc_html_e( 'The website style: it applies to every gallery without a style of its own. A gallery gets its own style in the studio, under “Colors and shapes”.', 'screenroom' ); ?></span></p>
			<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[_toggles]" value="1">

			<div class="vsfya-editor-main">
				<?php self::appearance_fields( $a, $opt, false ); ?>
				<p class="vsfya-hint vsfya-autosave-hint"><?php esc_html_e( 'Every change is saved right away.', 'screenroom' ); ?></p>
			</div>

			<?php self::preview_panel( false ); ?>
		</form>
		<?php
	}

	/**
	 * The design fields – on the tab "Design" (website style, as cards) and in the studio (a gallery's own style).
	 *
	 * @param array  $a      Appearance.
	 * @param string $opt    Field name prefix, e.g. devenzi_video_appearance or devenzi_video_gallery[look].
	 * @param bool   $studio In the studio: groups instead of cards.
	 */
	public static function appearance_fields( array $a, $opt, $studio ) {
		$presets  = array(
			'modern'    => array( __( 'Modern', 'screenroom' ), __( 'Soft corners, glass play button', 'screenroom' ) ),
			'classic'   => array( __( 'Classic', 'screenroom' ), __( 'Subtle, white play button', 'screenroom' ) ),
			'minimal'   => array( __( 'Minimal', 'screenroom' ), __( 'Sharp edges, no shadows', 'screenroom' ) ),
			'cinematic' => array( __( 'Cinema', 'screenroom' ), __( 'Title on the image, color play button', 'screenroom' ) ),
		);
		$swatches = array(
			'#0f2d7a' => __( 'Navy', 'screenroom' ),
			'#1739d6' => __( 'Royal blue', 'screenroom' ),
			'#0a5a66' => __( 'Petrol', 'screenroom' ),
			'#8a1538' => __( 'Bordeaux', 'screenroom' ),
			'#ff4f1a' => __( 'Signal orange', 'screenroom' ),
			'#111318' => __( 'Black', 'screenroom' ),
		);
		?>
				<?php self::look_group( __( 'Quick start: pick a style', 'screenroom' ), $studio, 'vsfya-design-styles' ); ?>
					<p class="vsfya-lead vsfya-lead--flush"><?php esc_html_e( 'One click sets matching values. Afterwards you can adjust everything.', 'screenroom' ); ?></p>
					<div class="vsfya-presets" role="radiogroup" aria-label="<?php esc_attr_e( 'Style', 'screenroom' ); ?>">
						<?php foreach ( $presets as $key => $info ) : ?>
							<label class="vsfya-preset">
								<input type="radio" name="<?php echo esc_attr( $opt ); ?>[preset]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $a['preset'], $key ); ?> data-vsfy-preset>
								<span><span class="vsfya-preset-art vsfya-preset-art--<?php echo esc_attr( $key ); ?>" aria-hidden="true"><?php echo str_repeat( '<span class="vsfya-pa-card"><span class="vsfya-pa-img"><i></i></span><span class="vsfya-pa-line"></span><span class="vsfya-pa-line vsfya-pa-line--s"></span></span>', 2 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?></span><strong><?php echo esc_html( $info[0] ); ?></strong><small><?php echo esc_html( $info[1] ); ?></small></span>
							</label>
						<?php endforeach; ?>
						<input type="radio" name="<?php echo esc_attr( $opt ); ?>[preset]" value="custom" <?php checked( $a['preset'], 'custom' ); ?> data-vsfy-preset-custom hidden>
					</div>
				<?php self::look_group_end( $studio ); ?>

				<?php self::look_group( __( 'Color', 'screenroom' ), $studio, 'vsfya-design-color' ); ?>
					<p class="vsfya-lead vsfya-lead--flush"><?php esc_html_e( 'For the play button, progress and badges. Tip: use the main color of your website.', 'screenroom' ); ?></p>
					<div class="vsfya-swatches">
						<?php foreach ( $swatches as $hex => $label ) : ?>
							<button type="button" class="vsfya-swatch" style="--c:<?php echo esc_attr( $hex ); ?>" data-vsfy-swatch="<?php echo esc_attr( $hex ); ?>" title="<?php echo esc_attr( $label ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"></button>
						<?php endforeach; ?>
						<label class="vsfya-swatch vsfya-swatch--custom" title="<?php esc_attr_e( 'Pick your own color', 'screenroom' ); ?>">
							<span class="screen-reader-text"><?php esc_html_e( 'Pick your own color', 'screenroom' ); ?></span>
							<input type="color" name="<?php echo esc_attr( $opt ); ?>[accent]" value="<?php echo esc_attr( $a['accent'] ); ?>" data-vsfy-accent>
						</label>
						<code class="vsfya-hex" data-vsfy-hex><?php echo esc_html( $a['accent'] ); ?></code>
					</div>
					<div class="vsfya-row">
						<span class="vsfya-row-label"><?php self::the_icon( 'sun' ); ?><?php esc_html_e( 'Color scheme', 'screenroom' ); ?> <?php self::help( __( '“Automatic” uses the text color of your theme and fits light and dark pages. Almost always the best choice.', 'screenroom' ) ); ?></span>
						<?php
						self::segmented(
							$opt . '[scheme]',
							array(
								'auto'  => __( 'Automatic', 'screenroom' ),
								'light' => __( 'Light', 'screenroom' ),
								'dark'  => __( 'Dark', 'screenroom' ),
							),
							$a['scheme'],
							__( 'Color scheme', 'screenroom' )
						);
						?>
					</div>
				<?php self::look_group_end( $studio ); ?>

				<?php self::look_group( __( 'Shape and spacing', 'screenroom' ), $studio ); ?>
					<div class="vsfya-range">
						<label for="vsfy-radius"><?php esc_html_e( 'Corners', 'screenroom' ); ?> <output data-vsfy-output="vsfy-radius"><?php echo esc_html( $a['radius'] ); ?></output> px</label>
						<input id="vsfy-radius" type="range" min="0" max="<?php echo esc_attr( Devenzi_Video_Settings::MAX_RADIUS ); ?>" name="<?php echo esc_attr( $opt ); ?>[radius]" value="<?php echo esc_attr( $a['radius'] ); ?>">
					</div>
					<div class="vsfya-range">
						<label for="vsfy-gap"><?php esc_html_e( 'Space between videos', 'screenroom' ); ?> <output data-vsfy-output="vsfy-gap"><?php echo esc_html( $a['gap'] ); ?></output> px</label>
						<input id="vsfy-gap" type="range" min="4" max="40" name="<?php echo esc_attr( $opt ); ?>[gap]" value="<?php echo esc_attr( $a['gap'] ); ?>">
					</div>
					<div class="vsfya-row">
						<span class="vsfya-row-label"><?php self::the_icon( 'image' ); ?><?php esc_html_e( 'Image format', 'screenroom' ); ?> <?php self::help( __( 'For slider and grid. Portrait 9:16 suits Shorts perfectly – the thumbnails are cropped automatically.', 'screenroom' ) ); ?></span>
						<?php
						self::segmented(
							$opt . '[ratio]',
							array(
								'16x9' => '16:9',
								'4x3'  => '4:3',
								'1x1'  => '1:1',
								'9x16' => '9:16',
							),
							$a['ratio'],
							__( 'Image format', 'screenroom' )
						);
						?>
					</div>
					<div class="vsfya-row">
						<span class="vsfya-row-label"><?php self::the_icon( 'grid' ); ?><?php esc_html_e( 'Card size', 'screenroom' ); ?> <?php self::help( __( 'How large the videos are in the slider and grid. Smaller cards show more videos side by side.', 'screenroom' ) ); ?></span>
						<?php
						self::segmented(
							$opt . '[card_size]',
							array(
								's' => __( 'Small', 'screenroom' ),
								'm' => __( 'Medium', 'screenroom' ),
								'l' => __( 'Large', 'screenroom' ),
							),
							$a['card_size'],
							__( 'Card size', 'screenroom' )
						);
						?>
					</div>
				<?php self::look_group_end( $studio ); ?>

				<?php self::look_group( __( 'Title, play button and effects', 'screenroom' ), $studio ); ?>
					<div class="vsfya-row">
						<span class="vsfya-row-label"><?php self::the_icon( 'type' ); ?><?php esc_html_e( 'Title', 'screenroom' ); ?></span>
						<?php
						self::segmented(
							$opt . '[caption]',
							array(
								'below'   => __( 'Below the image', 'screenroom' ),
								'overlay' => __( 'On the image', 'screenroom' ),
							),
							$a['caption'],
							__( 'Title', 'screenroom' )
						);
						?>
					</div>
					<div class="vsfya-row">
						<span class="vsfya-row-label"><?php self::the_icon( 'play' ); ?><?php esc_html_e( 'Play button', 'screenroom' ); ?></span>
						<?php
						self::segmented(
							$opt . '[play_style]',
							array(
								'glass'  => __( 'Glass', 'screenroom' ),
								'white'  => __( 'White', 'screenroom' ),
								'accent' => __( 'Color', 'screenroom' ),
							),
							$a['play_style'],
							__( 'Play button', 'screenroom' )
						);
						?>
					</div>
					<div class="vsfya-row">
						<span class="vsfya-row-label"><?php self::the_icon( 'block' ); ?><?php esc_html_e( 'Button shape', 'screenroom' ); ?></span>
						<?php
						self::play_choice(
							$opt . '[play_shape]',
							array(
								'circle' => __( 'Circle', 'screenroom' ),
								'square' => __( 'Rounded square', 'screenroom' ),
								'wide'   => __( 'Wide', 'screenroom' ),
								'bare'   => __( 'Triangle only', 'screenroom' ),
							),
							$a['play_shape'],
							__( 'Button shape', 'screenroom' )
						);
						?>
					</div>
					<div class="vsfya-row">
						<span class="vsfya-row-label"><?php self::the_icon( 'next' ); ?><?php esc_html_e( 'Triangle', 'screenroom' ); ?></span>
						<?php
						self::play_choice(
							$opt . '[play_icon]',
							array(
								'solid'   => __( 'Classic', 'screenroom' ),
								'round'   => __( 'Rounded', 'screenroom' ),
								'slim'    => __( 'Slim', 'screenroom' ),
								'outline' => __( 'Outline', 'screenroom' ),
							),
							$a['play_icon'],
							__( 'Triangle', 'screenroom' )
						);
						?>
					</div>
					<div class="vsfya-row">
						<span class="vsfya-row-label"><?php self::the_icon( 'cursor' ); ?><?php esc_html_e( 'On hover', 'screenroom' ); ?> <?php self::help( __( 'What happens when visitors move the mouse over a video. Phones have no hover effect.', 'screenroom' ) ); ?></span>
						<?php
						self::segmented(
							$opt . '[hover]',
							array(
								'zoom'  => __( 'Zoom', 'screenroom' ),
								'drift' => __( 'Drift', 'screenroom' ),
								'shine' => __( 'Shine', 'screenroom' ),
								'lift'  => __( 'Lift', 'screenroom' ),
								'none'  => __( 'Nothing', 'screenroom' ),
							),
							$a['hover'],
							__( 'On hover', 'screenroom' )
						);
						?>
					</div>
					<?php
					self::toggle( $opt . '[shadow]', $a['shadow'], __( 'Shadow and depth', 'screenroom' ), __( 'A light shadow and a gradient over the image.', 'screenroom' ) );
					self::toggle( $opt . '[ambient]', $a['ambient'], __( 'Ambient glow', 'screenroom' ), __( 'The colors of the video glow softly behind the player – like the cinema mode on YouTube.', 'screenroom' ) );
					self::toggle( $opt . '[autoplay]', $a['autoplay'], __( 'Slider moves on by itself', 'screenroom' ), __( 'Every 4 seconds – pauses as soon as someone points at it.', 'screenroom' ) );
					?>
				<?php self::look_group_end( $studio ); ?>

				<details class="<?php echo $studio ? 'vsfya-more' : 'vsfya-card vsfya-block vsfya-more'; ?>">
					<summary><?php esc_html_e( 'Advanced', 'screenroom' ); ?></summary>
					<label class="vsfya-label" for="vsfy-text-color"><?php self::the_icon( 'palette' ); ?><?php esc_html_e( 'Text color', 'screenroom' ); ?> <?php self::help( __( 'Leave empty to use the text color of your theme.', 'screenroom' ) ); ?></label>
					<input id="vsfy-text-color" class="vsfya-input vsfya-input--short" type="text" name="<?php echo esc_attr( $opt ); ?>[text_color]" value="<?php echo esc_attr( $a['text_color'] ); ?>" placeholder="#1d2327" pattern="#[0-9a-fA-F]{6}">
					<p class="vsfya-hint">
						<?php
						printf(
							/* translators: %s: CSS custom property names. */
							esc_html__( 'In CSS you can fine-tune everything with the custom properties %s.', 'screenroom' ),
							'<code>--vsfy-accent</code>, <code>--vsfy-ink</code>, <code>--vsfy-radius</code>, <code>--vsfy-gap</code>'
						);
						?>
					</p>
				</details>
		<?php
	}

	/**
	 * Start of a group of design fields: a card on the tab, a small head in the studio.
	 *
	 * @param string $title  Title.
	 * @param bool   $studio In the studio.
	 * @param string $id     Anchor on the tab (the places to start in its head link to it).
	 */
	private static function look_group( $title, $studio, $id = '' ) {
		if ( $studio ) {
			echo '<div class="vsfs-group"><h4 class="vsfya-group-h">' . esc_html( $title ) . '</h4>';
		} else {
			echo '<section class="vsfya-card vsfya-block"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '><h3 class="vsfya-block-h">' . esc_html( $title ) . '</h3>';
		}
	}

	/**
	 * End of a group of design fields.
	 *
	 * @param bool $studio In the studio.
	 */
	private static function look_group_end( $studio ) {
		echo $studio ? '</div>' : '</section>';
	}
}
