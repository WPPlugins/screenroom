<?php
/**
 * Admin: the design tab.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the design tab.
 */
trait Devenzi_Video_Admin_Design {

	/**
	 * Appearance settings with preview.
	 */
	private static function tab_appearance() {
		$a   = Devenzi_Video_Settings::appearance();
		$opt = Devenzi_Video_Settings::OPT_APPEARANCE;
		?>
		<?php // Triggered by "Reset to defaults" in the tab head. ?>
		<button type="button" data-vsfy-reset hidden><?php esc_html_e( 'Reset to defaults', 'screenroom' ); ?></button>

		<form class="vsfya-editor" method="post" action="options.php" data-vsfy-form="appearance" data-vsfy-autosave="appearance" data-defaults="<?php echo esc_attr( wp_json_encode( Devenzi_Video_Settings::appearance_defaults() ) ); ?>">
			<?php settings_fields( 'devenzi_video_appearance' ); ?>
			<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[_toggles]" value="1">

			<div class="vsfya-editor-main">
				<?php // Inside the column: as its own grid item it took the second column and pushed the options under the preview. ?>
				<p class="vsfya-tip vsfya-tip--flush" data-vsfy-shared-note><?php self::the_icon( 'bulb' ); ?><span><?php echo esc_html( self::shared_style_note() ); ?></span></p>
				<?php self::appearance_fields( $a, $opt, false ); ?>
				<p class="vsfya-hint vsfya-autosave-hint"><?php esc_html_e( 'Every change is saved right away.', 'screenroom' ); ?></p>
			</div>

			<?php self::preview_panel( false ); ?>
		</form>
		<?php
	}

	/**
	 * Says which galleries a change on the Design tab reaches, by name: the shared style is not a preset for new
	 * galleries only, and it leaves galleries with a style of their own alone.
	 *
	 * @return string
	 */
	public static function shared_style_note() {
		$shared = array();
		$own    = array();
		foreach ( Devenzi_Video_Settings::galleries() as $slug => $g ) {
			$name = '' !== (string) $g['name'] ? (string) $g['name'] : (string) $slug;
			if ( ! empty( $g['look_own'] ) ) {
				$own[] = $name;
			} else {
				$shared[] = $name;
			}
		}
		$where = __( 'A gallery gets a style of its own in the studio, under “Layout and style”.', 'screenroom' );
		if ( ! $shared && ! $own ) {
			return __( 'The shared style: every gallery uses it until it gets a style of its own.', 'screenroom' ) . ' ' . $where;
		}
		if ( ! $shared ) {
			return _n(
				'Your gallery has a style of its own, so a change here does not show on it. It shows once the gallery uses the shared style again – in the studio, under “Layout and style”.',
				'All your galleries have a style of their own, so a change here does not show on them. It shows once a gallery uses the shared style again – in the studio, under “Layout and style”.',
				count( $own ),
				'screenroom'
			);
		}
		$total = count( $shared ) + count( $own );
		if ( ! $own ) {
			$text = 1 === $total
				/* translators: %s: name of the gallery. */
				? sprintf( __( 'A change here changes your gallery “%s”.', 'screenroom' ), $shared[0] )
				/* translators: 1: number of galleries, 2: their names. */
				: sprintf( __( 'A change here changes all %1$d galleries: %2$s.', 'screenroom' ), $total, self::name_list( $shared ) );
			return $text . ' ' . $where;
		}
		/* translators: 1: how many galleries use the shared style, 2: number of all galleries, 3: their names. */
		$text = sprintf( __( 'A change here changes %1$d of %2$d galleries: %3$s.', 'screenroom' ), count( $shared ), $total, self::name_list( $shared ) );
		if ( 1 === count( $own ) ) {
			return $text . ' ' . __( 'The other one has a style of its own and stays as it is.', 'screenroom' );
		}
		/* translators: %d: number of galleries with a style of their own. */
		return $text . ' ' . sprintf( _n( 'The other %d has a style of its own and stays as it is.', 'The other %d have a style of their own and stay as they are.', count( $own ), 'screenroom' ), count( $own ) );
	}

	/**
	 * Up to four names in a row, the rest as a number.
	 *
	 * @param string[] $names Names.
	 * @return string
	 */
	private static function name_list( array $names ) {
		$quoted = array_map(
			function ( $name ) {
				return '“' . $name . '”';
			},
			array_slice( $names, 0, 4 )
		);
		$list   = implode( ', ', $quoted );
		$more   = count( $names ) - count( $quoted );
		/* translators: 1: names of galleries, 2: how many more there are. */
		return $more > 0 ? sprintf( _n( '%1$s and %2$d more', '%1$s and %2$d more', $more, 'screenroom' ), $list, $more ) : $list;
	}

	/**
	 * Design fields, shared by the Design tab (site-wide style) and the studio (per-gallery style).
	 *
	 * @param array  $a      Appearance.
	 * @param string $opt    Field name prefix, e.g. devenzi_video_appearance or devenzi_video_gallery[look].
	 * @param bool   $studio Render as studio groups instead of cards.
	 * In the studio the fields come in two parts: 'quick' (style and color, under the layout) and 'rest' (cards,
	 * play button, hover); the design tab shows 'all'.
	 *
	 * @param string $part all, quick or rest.
	 */
	public static function appearance_fields( array $a, $opt, $studio, $part = 'all' ) {
		/**
		 * Filters the style tiles as key => [ name, description ].
		 *
		 * @param array $presets Tiles.
		 */
		$presets  = self::mark_pro(
			(array) apply_filters(
				'devenzi_video_admin_presets',
				array(
					'modern'    => array( __( 'Modern', 'screenroom' ), __( 'Soft corners, glass play button', 'screenroom' ) ),
					'classic'   => array( __( 'Classic', 'screenroom' ), __( 'Subtle, solid play button', 'screenroom' ) ),
					'minimal'   => array( __( 'Minimal', 'screenroom' ), __( 'Sharp edges, no shadows', 'screenroom' ) ),
					'cinematic' => array( __( 'Cinema', 'screenroom' ), __( 'Title on the image, solid play button', 'screenroom' ) ),
				)
			),
			Devenzi_Video_Settings::PRESETS,
			0
		);
		$swatches = array(
			'#0f2d7a' => __( 'Navy', 'screenroom' ),
			'#1739d6' => __( 'Royal blue', 'screenroom' ),
			'#0a5a66' => __( 'Petrol', 'screenroom' ),
			'#8a1538' => __( 'Bordeaux', 'screenroom' ),
			'#ff4f1a' => __( 'Signal orange', 'screenroom' ),
			'#ff2e88' => __( 'Pink', 'screenroom' ),
			'#00b3a4' => __( 'Turquoise', 'screenroom' ),
			'#ffb800' => __( 'Amber', 'screenroom' ),
			'#111318' => __( 'Black', 'screenroom' ),
		);
		$inks     = array(
			'#1d2327' => __( 'Dark grey', 'screenroom' ),
			'#111318' => __( 'Black', 'screenroom' ),
			'#64748b' => __( 'Grey', 'screenroom' ),
			'#ffffff' => __( 'White', 'screenroom' ),
		);
		// Colours picked with a colour field, remembered per person (newest first, at most 10); admin.js adds new ones.
		$mine = self::my_colors();
		// Rarely changed settings sit under "More …"; they stay open where they differ from the defaults.
		$defaults = Devenzi_Video_Settings::appearance_defaults();
		// In the studio the hints name the layouts where a choice does nothing; they follow the gallery's layout field.
		$fills  = Devenzi_Video_Settings::fills( $a ); // What each part shows now, also where nothing was chosen yet.
		$layout = $studio ? substr( $opt, 0, -strlen( '[look]' ) ) . '[layout]' : '';
		// What a layout does not use is left out (measured: each setting flipped in each layout, the pictures compared).
		$not_in  = function ( $layouts ) use ( $layout ) {
			return '' === $layout ? '' : ' data-vsfy-show-if="' . esc_attr( $layout . '!=' . $layouts ) . '"';
		};
		$changed = function ( array $keys ) use ( $a, $defaults ) {
			foreach ( $keys as $key ) {
				if ( isset( $a[ $key ] ) && (string) $a[ $key ] !== (string) $defaults[ $key ] ) {
					return true;
				}
			}
			return false;
		};
		?>
				<?php if ( in_array( $part, array( 'all', 'style' ), true ) ) : ?>
					<?php self::look_group( __( 'Quick start: pick a style', 'screenroom' ), $studio, 'vsfya-design-styles' ); ?>
					<p class="vsfya-lead vsfya-lead--flush"><?php esc_html_e( 'One click sets matching values. Afterwards you can adjust everything.', 'screenroom' ); ?></p>
					<div class="vsfya-presets" role="radiogroup" aria-label="<?php esc_attr_e( 'Style', 'screenroom' ); ?>">
						<?php foreach ( $presets as $key => $info ) : ?>
							<label class="vsfya-preset">
								<input type="radio" name="<?php echo esc_attr( $opt ); ?>[preset]" value="<?php echo esc_attr( $key ); ?>" <?php checked( $a['preset'], $key ); ?> data-vsfy-preset<?php echo in_array( $key, Devenzi_Video_Settings::PRESETS, true ) ? '' : ' data-vsfy-preset-keep'; ?>>
								<span><span class="vsfya-preset-art vsfya-preset-art--<?php echo esc_attr( $key ); ?>" aria-hidden="true"><?php echo str_repeat( '<span class="vsfya-pa-card"><span class="vsfya-pa-img"><i></i></span><span class="vsfya-pa-line"></span><span class="vsfya-pa-line vsfya-pa-line--s"></span></span>', 2 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?></span><strong><?php self::the_label( $info[0] ); ?></strong><small><?php echo esc_html( $info[1] ); ?></small></span>
							</label>
						<?php endforeach; ?>
						<input type="radio" name="<?php echo esc_attr( $opt ); ?>[preset]" value="custom" <?php checked( $a['preset'], 'custom' ); ?> data-vsfy-preset-custom hidden>
					</div>
					<?php if ( $studio ) : ?>
						<p class="vsfya-preset-note" data-vsfy-preset-note hidden></p>
					<?php endif; ?>
					<?php self::look_group_end( $studio ); ?>

					<?php self::look_group( __( 'Colors', 'screenroom' ), $studio, 'vsfya-design-color' ); ?>
					<?php // The accent color from before every part had a fill of its own: kept for galleries that were never opened since. ?>
					<input type="hidden" name="<?php echo esc_attr( $opt ); ?>[accent]" value="<?php echo esc_attr( $a['accent'] ); ?>" data-vsfy-accent>
					<p class="vsfya-hint vsfya-fill-lead"><?php esc_html_e( 'Every part has its own color, right where the part is set: the play button, the slider arrows, the “New” badge, the subscribe button.', 'screenroom' ); ?></p>
					<?php if ( $studio ) : ?>
						<?php // studio.js lists every part that has a color here, in its color; a click leads to the part. ?>
						<div class="vsfya-colormap" data-vsfy-colormap aria-label="<?php esc_attr_e( 'Colors of the parts', 'screenroom' ); ?>"></div>
					<?php endif; ?>
					<?php self::fill_field( $opt . '[active_fill]', $fills['active_fill'], __( 'Highlight', 'screenroom' ), 'sparkle', __( 'Marks what is active: the playing video in the list, the open video, sort buttons, tabs.', 'screenroom' ) ); ?>
					<?php self::more_open( __( 'More: text color, light or dark', 'screenroom' ), $changed( array( 'text_color', 'scheme' ) ) ); ?>
					<div class="vsfya-row vsfya-row--stack">
						<span class="vsfya-row-label"><?php self::the_icon( 'type' ); ?><?php esc_html_e( 'Text color', 'screenroom' ); ?> <?php self::help( __( '“Automatic” takes the text color of your theme, so the gallery fits light and dark pages.', 'screenroom' ) ); ?></span>
						<?php // admin.js keeps the text field below in sync with these swatches; empty means the theme's text color. ?>
						<div class="vsfya-swatches">
							<button type="button" class="vsfya-swatch vsfya-swatch--auto" data-vsfy-ink-swatch="" title="<?php esc_attr_e( 'Automatic (from the theme)', 'screenroom' ); ?>" aria-label="<?php esc_attr_e( 'Automatic (from the theme)', 'screenroom' ); ?>">A</button>
							<?php foreach ( $inks as $hex => $label ) : ?>
								<button type="button" class="vsfya-swatch" style="--c:<?php echo esc_attr( $hex ); ?>" data-vsfy-ink-swatch="<?php echo esc_attr( $hex ); ?>" title="<?php echo esc_attr( $label ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"></button>
							<?php endforeach; ?>
							<label class="vsfya-swatch vsfya-swatch--custom" title="<?php esc_attr_e( 'Pick your own color', 'screenroom' ); ?>">
								<span class="screen-reader-text"><?php esc_html_e( 'Pick your own color', 'screenroom' ); ?></span>
								<input type="color" value="<?php echo esc_attr( $a['text_color'] ? $a['text_color'] : '#1d2327' ); ?>" data-vsfy-ink-pick>
							</label>
							<code class="vsfya-hex" data-vsfy-ink-hex data-auto="<?php esc_attr_e( 'Automatic', 'screenroom' ); ?>"><?php echo esc_html( $a['text_color'] ? $a['text_color'] : __( 'Automatic', 'screenroom' ) ); ?></code>
							<input type="text" class="screen-reader-text" tabindex="-1" aria-hidden="true" name="<?php echo esc_attr( $opt ); ?>[text_color]" value="<?php echo esc_attr( $a['text_color'] ); ?>" data-vsfy-ink>
						</div>
						<?php $mine_ink = array_values( array_diff( $mine, array_keys( $inks ) ) ); ?>
						<div class="vsfya-mine" data-vsfy-ink-mine<?php echo $mine_ink ? '' : ' hidden'; ?>>
							<span class="vsfya-mine-label"><?php esc_html_e( 'Your colors', 'screenroom' ); ?></span>
							<div class="vsfya-swatches vsfya-swatches--mine" data-vsfy-ink-mine-list>
								<?php foreach ( $mine_ink as $hex ) : ?>
									<button type="button" class="vsfya-swatch" style="--c:<?php echo esc_attr( $hex ); ?>" data-vsfy-ink-swatch="<?php echo esc_attr( $hex ); ?>" title="<?php echo esc_attr( $hex ); ?>" aria-label="<?php echo esc_attr( $hex ); ?>"></button>
								<?php endforeach; ?>
							</div>
						</div>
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
					<?php self::more_close(); ?>
					<?php self::look_group_end( $studio ); ?>
				<?php endif; ?>

				<?php if ( in_array( $part, array( 'all', 'play' ), true ) ) : ?>
					<?php self::look_group( $studio ? '' : __( 'Play button', 'screenroom' ), $studio, 'vsfya-design-play' ); // In the studio the topic is the heading. ?>
					<?php
					/**
					 * Filters the material tiles of the play button as key => label.
					 *
					 * @param array $plays Tiles.
					 */
					$plays = self::mark_pro(
						(array) apply_filters(
							'devenzi_video_admin_plays',
							array(
								'solid' => __( 'Solid', 'screenroom' ),
								'glass' => __( 'Glass', 'screenroom' ),
							)
						),
						Devenzi_Video_Settings::PLAYS
					);
					$pb    = array(
						'm' => $a['play_style'],
						's' => $a['play_shape'],
					);
					// One place for the button: material, color and shape. The tiles keep one fixed, neutral look (a white
					// round button), so the eye always finds them the same; only the tick shows the choice. What the button
					// looks like now shows the sketch of a card above and the preview.
					?>
					<div class="vsfya-pbset" data-vsfy-pbset="<?php echo esc_attr( $opt ); ?>" style="<?php echo esc_attr( self::play_vars( '#ffffff' ) ); ?>">
						<div class="vsfya-row vsfya-row--tiles">
							<span class="vsfya-row-label"><?php self::the_icon( 'play' ); ?><?php esc_html_e( 'Material', 'screenroom' ); ?> <?php self::help( __( 'Solid fills the button with its color. Glass lets the picture shine through, tinted in its color.', 'screenroom' ) ); ?></span>
							<?php self::pb_tiles( $opt . '[play_style]', $plays, 'm', $pb, __( 'Material of the play button', 'screenroom' ) ); ?>
						</div>
						<div data-vsfy-show-if="<?php echo esc_attr( $opt ); ?>[play_style]=solid|glass">
							<?php self::fill_field( $opt . '[play_fill]', $fills['play_fill'], __( 'Color', 'screenroom' ), 'palette' ); ?>
						</div>
						<div class="vsfya-row vsfya-row--tiles">
							<span class="vsfya-row-label"><?php self::the_icon( 'block' ); ?><?php esc_html_e( 'Button shape', 'screenroom' ); ?></span>
							<?php
							self::pb_tiles(
								$opt . '[play_shape]',
								array(
									'circle' => __( 'Circle', 'screenroom' ),
									'square' => __( 'Rounded square', 'screenroom' ),
									'wide'   => __( 'Wide', 'screenroom' ),
									'bare'   => __( 'No button', 'screenroom' ),
								),
								's',
								$pb,
								__( 'Button shape', 'screenroom' )
							);
							?>
						</div>
					</div>
					<?php self::more_open( __( 'More: play icon and its color', 'screenroom' ), $changed( array( 'play_icon', 'play_ink' ) ) ); ?>
					<div class="vsfya-row vsfya-row--tiles">
						<span class="vsfya-row-label"><?php self::the_icon( 'next' ); ?><?php esc_html_e( 'Play icon', 'screenroom' ); ?></span>
						<?php
						self::pick_tiles(
							$opt . '[play_icon]',
							array(
								'solid'   => __( 'Classic', 'screenroom' ),
								'round'   => __( 'Rounded', 'screenroom' ),
								'slim'    => __( 'Slim', 'screenroom' ),
								'outline' => __( 'Outline', 'screenroom' ),
							),
							$a['play_icon'],
							__( 'Play icon', 'screenroom' ),
							'play-icon'
						);
						?>
					</div>
					<?php self::fill_field( $opt . '[play_ink]', $a['play_ink'], __( 'Color of the icon', 'screenroom' ), 'palette', '', __( 'Automatic', 'screenroom' ) ); ?>
					<?php self::more_close(); ?>
					<?php self::look_group_end( $studio ); ?>
				<?php endif; ?>

				<?php if ( in_array( $part, array( 'all', 'cards' ), true ) ) : ?>
					<?php
					if ( $studio ) {
						self::card_map();
					}
					?>
					<?php self::look_group( __( 'Card', 'screenroom' ), $studio ); ?>
					<div class="vsfya-row" data-vsfy-ratio-row<?php echo $not_in( 'playlist|shorts|list|single|bento|spotlight|stories|custom' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $not_in. ?>>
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
							__( 'Image format', 'screenroom' ),
							array(
								'16x9' => 'r16x9',
								'4x3'  => 'r4x3',
								'1x1'  => 'r1x1',
								'9x16' => 'r9x16',
							),
							'shapes'
						);
						?>
					</div>
					<?php if ( $layout ) : ?>
						<?php /* The Shorts wall has no image format to choose: say where 16:9 is instead of leaving people searching. */ ?>
						<div class="vsfya-row vsfya-ratio-hint" data-vsfy-show-if="<?php echo esc_attr( $layout . '=shorts' ); ?>">
							<span class="vsfya-row-label"><?php self::the_icon( 'image' ); ?><?php esc_html_e( 'Image format', 'screenroom' ); ?></span>
							<p class="vsfya-hint"><?php esc_html_e( 'The Shorts wall is always portrait (9:16). For 16:9, pick the grid or the slider.', 'screenroom' ); ?></p>
							<button type="button" class="vsfya-btn vsfya-btn--sm" data-vsfy-use-layout="grid"><?php self::the_icon( 'grid' ); ?><?php esc_html_e( 'Switch to the grid', 'screenroom' ); ?></button>
						</div>
					<?php endif; ?>
					<div class="vsfya-row"<?php echo $not_in( 'playlist|grid|list|single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $not_in. ?>>
						<span class="vsfya-row-label"><?php self::the_icon( 'grid' ); ?><?php esc_html_e( 'Card size', 'screenroom' ); ?> <?php self::help( __( 'How large the videos are. Smaller cards show more videos side by side.', 'screenroom' ) ); ?></span>
						<?php
						self::segmented(
							$opt . '[card_size]',
							array(
								's' => __( 'Small', 'screenroom' ),
								'm' => __( 'Medium', 'screenroom' ),
								'l' => __( 'Large', 'screenroom' ),
							),
							$a['card_size'],
							__( 'Card size', 'screenroom' ),
							array(
								's' => 'dense-s',
								'm' => 'dense-m',
								'l' => 'dense-l',
							),
							'shapes'
						);
						?>
					</div>
					<div class="vsfya-range">
						<label for="vsfy-radius"><i class="vsfya-rg vsfya-rg--radius" data-vsfy-glyph="vsfy-radius" style="--v:<?php echo esc_attr( $a['radius'] ); ?>;--max:<?php echo esc_attr( Devenzi_Video_Settings::MAX_RADIUS ); ?>" aria-hidden="true"></i><?php esc_html_e( 'Corners', 'screenroom' ); ?> <output data-vsfy-output="vsfy-radius"><?php echo esc_html( $a['radius'] ); ?></output> px</label>
						<input id="vsfy-radius" type="range" min="0" max="<?php echo esc_attr( Devenzi_Video_Settings::MAX_RADIUS ); ?>" name="<?php echo esc_attr( $opt ); ?>[radius]" value="<?php echo esc_attr( $a['radius'] ); ?>">
					</div>
					<div class="vsfya-range"<?php echo $not_in( 'playlist|list|single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $not_in. ?>>
						<label for="vsfy-gap"><i class="vsfya-rg vsfya-rg--gap" data-vsfy-glyph="vsfy-gap" style="--v:<?php echo esc_attr( $a['gap'] ); ?>;--max:40" aria-hidden="true"></i><?php esc_html_e( 'Space between videos', 'screenroom' ); ?> <output data-vsfy-output="vsfy-gap"><?php echo esc_html( $a['gap'] ); ?></output> px</label>
						<input id="vsfy-gap" type="range" min="4" max="40" name="<?php echo esc_attr( $opt ); ?>[gap]" value="<?php echo esc_attr( $a['gap'] ); ?>">
					</div>
					<?php self::toggle( $opt . '[shadow]', $a['shadow'], __( 'Shadow and depth', 'screenroom' ), __( 'A light shadow and a gradient over the image.', 'screenroom' ), 'shadow' ); ?>
					<div class="vsfya-row"<?php echo $not_in( 'playlist|list|single' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $not_in. ?>>
						<span class="vsfya-row-label"><?php self::the_icon( 'type' ); ?><?php esc_html_e( 'Title', 'screenroom' ); ?></span>
						<?php
						self::segmented(
							$opt . '[caption]',
							array(
								'below'   => __( 'Below the image', 'screenroom' ),
								'overlay' => __( 'On the image', 'screenroom' ),
							),
							$a['caption'],
							__( 'Title', 'screenroom' ),
							array(
								'below'   => 'cap-low',
								'overlay' => 'cap-on',
							),
							'shapes'
						);
						?>
						<p class="vsfya-hint"><?php esc_html_e( 'Whether titles are shown at all: under “What is shown”.', 'screenroom' ); ?></p>
					</div>
					<?php self::look_group_end( $studio ); ?>

				<div<?php echo $not_in( 'list' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in $not_in. ?>>
					<?php self::look_group( __( 'On hover', 'screenroom' ), $studio ); ?>
					<?php
					$motion = array( 'zoom', 'drift', 'shine', 'lift', 'none' );
					$hovers = self::mark_pro(
						(array) apply_filters(
							'devenzi_video_admin_hovers',
							array(
								'zoom'  => __( 'Zoom', 'screenroom' ),
								'drift' => __( 'Drift', 'screenroom' ),
								'shine' => __( 'Shine', 'screenroom' ),
								'lift'  => __( 'Lift', 'screenroom' ),
								'none'  => __( 'Nothing', 'screenroom' ),
							)
						),
						$motion
					);
					$lights = array_diff_key( $hovers, array_flip( $motion ) );
					?>
					<div class="vsfya-row vsfya-row--tiles">
						<span class="vsfya-row-label"><?php self::the_icon( 'cursor' ); ?><?php echo esc_html( $lights ? __( 'On hover: motion', 'screenroom' ) : __( 'On hover', 'screenroom' ) ); ?> <?php self::help( __( 'What happens when visitors move the mouse over a video. Point at a tile to see it. Phones have no hover effect.', 'screenroom' ) ); ?></span>
						<?php self::pick_tiles( $opt . '[hover]', array_intersect_key( $hovers, array_flip( $motion ) ), $a['hover'], __( 'On hover', 'screenroom' ), 'hover' ); ?>
					</div>
					<?php if ( $lights ) : ?>
						<?php // The same choice as the row above (one effect at a time), shown apart because these are light, not motion. ?>
						<div class="vsfya-row vsfya-row--tiles">
							<span class="vsfya-row-label"><?php self::the_icon( 'sparkle' ); ?><?php esc_html_e( 'On hover: light', 'screenroom' ); ?> <?php self::help( __( 'Instead of a motion: the video lights up in its own colors or in yours, or the room around the gallery glows. One hover effect at a time.', 'screenroom' ) ); ?></span>
							<?php self::pick_tiles( $opt . '[hover]', $lights, $a['hover'], __( 'On hover', 'screenroom' ), 'hover' ); ?>
						</div>
						<?php if ( isset( $lights['aurabrand'] ) ) : ?>
							<?php // The colors of "Aura in your colors": shown while it is chosen (admin.js). ?>
							<div data-vsfy-aura-color<?php echo 'aurabrand' === $a['hover'] ? '' : ' hidden'; ?>>
								<?php self::fill_field( $opt . '[aura_fill]', $fills['aura_fill'], __( 'Light color', 'screenroom' ), 'palette', __( 'A gradient gives the light two colors.', 'screenroom' ) ); ?>
							</div>
						<?php endif; ?>
					<?php endif; ?>
					<?php self::look_group_end( $studio ); ?>
				</div>
				<?php endif; ?>

				<?php if ( 'all' === $part ) : ?>
					<?php // In the studio these sit with their part: arrows under "Layout", the badge under "What is shown". ?>
					<?php self::look_group( __( 'Colors of single parts', 'screenroom' ), $studio ); ?>
					<?php self::fill_field( $opt . '[nav_fill]', $fills['nav_fill'], __( 'Slider arrows and progress', 'screenroom' ), 'next' ); ?>
					<?php self::fill_field( $opt . '[badge_fill]', $fills['badge_fill'], __( '“New” badge', 'screenroom' ), 'sparkle' ); ?>
					<?php self::look_group_end( $studio ); ?>
					<?php self::look_group( __( 'Motion', 'screenroom' ), $studio ); ?>
					<?php self::motion_toggles( $a, $opt ); ?>
					<?php self::look_group_end( $studio ); ?>
				<?php endif; ?>

				<?php if ( ! $studio ) : ?>
					<p class="vsfya-hint vsfya-css-hint">
						<?php
						printf(
							/* translators: %s: CSS custom property names. */
							esc_html__( 'In CSS you can fine-tune everything with the custom properties %s.', 'screenroom' ),
							'<code>--vsfy-accent</code>, <code>--vsfy-ink</code>, <code>--vsfy-radius</code>, <code>--vsfy-gap</code>'
						);
						?>
					</p>
				<?php endif; ?>
		<?php
	}

	/**
	 * The glow behind the player and the slider moving on by itself – style fields that act while the gallery plays.
	 *
	 * @param array  $a   Appearance.
	 * @param string $opt Field name prefix.
	 */
	public static function motion_toggles( array $a, $opt ) {
		self::toggle( $opt . '[ambient]', $a['ambient'], __( 'Glow behind the player', 'screenroom' ), __( 'While a video plays, its colors glow softly behind it – like the cinema mode on YouTube.', 'screenroom' ), 'sparkle' );
		self::toggle( $opt . '[autoplay]', $a['autoplay'], __( 'Slider moves on by itself', 'screenroom' ), __( 'Every 4 seconds – pauses as soon as someone points at it.', 'screenroom' ), 'play' );
	}

	/**
	 * Whether this person wants every design option open (Settings → Your settings).
	 *
	 * @return bool
	 */
	public static function all_options() {
		return 'yes' === get_user_meta( get_current_user_id(), 'devenzi_video_all_options', true );
	}

	/**
	 * Opens a "More …" block for rarely changed settings.
	 *
	 * @param string $summary What is inside, e.g. "More: corners, spacing, shadow".
	 * @param bool   $open    Open from the start, e.g. because a value inside differs from the default.
	 */
	public static function more_open( $summary, $open = false ) {
		printf(
			// A row that reads as "opens": text, how many options (studio.js), and a chevron that turns.
			'<details class="vsfya-fold"%1$s><summary><span class="vsfya-fold-t">%3$s</span><b class="vsfya-fold-n" hidden></b>%2$s</summary><div class="vsfya-fold-body">',
			$open || self::all_options() ? ' open' : '',
			self::icon( 'down' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
			esc_html( $summary )
		);
	}

	/**
	 * Closes a "More …" block.
	 */
	public static function more_close() {
		echo '</div></details>';
	}

	/**
	 * Opens a group of design fields: a card on the tab, a heading in the studio.
	 *
	 * @param string $title  Title.
	 * @param bool   $studio In the studio.
	 * @param string $id     Anchor ID on the tab, targeted by the tab head links.
	 */
	private static function look_group( $title, $studio, $id = '' ) {
		if ( $studio ) {
			echo '<div class="vsfs-group">' . ( '' === $title ? '' : '<h4 class="vsfya-group-h">' . esc_html( $title ) . '</h4>' );
		} else {
			echo '<section class="vsfya-card vsfya-block"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '><h3 class="vsfya-block-h">' . esc_html( $title ) . '</h3>';
		}
	}

	/**
	 * Studio: a sketch of a card, labelled like a drawing: the name of every setting stands at its part, with a
	 * line to it. A click on a name leads to the setting; studio.js keeps the sketch in step (corners, format,
	 * title, size, shadow) and leaves out the names of what the layout does not use.
	 */
	private static function card_map() {
		$lab = function ( $key, $text, $side ) {
			return '<button type="button" class="vsfya-cm-lab vsfya-cm-lab--' . esc_attr( $side ) . ' vsfya-cm-lab--' . esc_attr( $key ) . '" data-vsfy-cm-go="' . esc_attr( $key ) . '">' . esc_html( $text ) . '</button>';
		};
		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- $lab() returns escaped markup.
		?>
		<div class="vsfya-cm" data-vsfy-cm>
			<p class="vsfya-cm-lead"><?php esc_html_e( 'What you can set on a card. Click a name to get to it.', 'screenroom' ); ?></p>
			<div class="vsfya-cm-stage">
				<div class="vsfya-cm-card">
					<div class="vsfya-cm-img">
						<i class="vsfya-cm-play" aria-hidden="true"><svg viewBox="0 0 10 10"><path d="M2.6 1.3v7.4L8.6 5z"/></svg></i><i class="vsfya-cm-corner" aria-hidden="true"></i>
						<?php
						echo $lab( 'radius', __( 'Corners', 'screenroom' ), 'l' );
						echo $lab( 'ratio', __( 'Format', 'screenroom' ), 'l' );
						echo $lab( 'card_size', __( 'Size', 'screenroom' ), 'l' );
						echo $lab( 'hover', __( 'Hover', 'screenroom' ), 'r' );
						echo $lab( 'play', __( 'Play button', 'screenroom' ), 'r' );
						echo $lab( 'shadow', __( 'Shadow', 'screenroom' ), 'r' );
						?>
					</div>
					<div class="vsfya-cm-text"><i></i><i></i><?php echo $lab( 'caption', __( 'Title', 'screenroom' ), 'l' ); ?></div>
				</div>
			</div>
		</div>
		<?php
		// phpcs:enable
	}

	/**
	 * The color of one part, as one row: a chip with the fill, which opens the picker (single color or gradient,
	 * fixed colors, your colors, "use for all parts"). admin.js builds the picker and keeps the hidden field.
	 *
	 * @param string $name  Field name.
	 * @param string $value Fill: "#hex" or "#hex,#hex,direction".
	 * @param string $label Label.
	 * @param string $icon  Icon name.
	 * @param string $hint  Optional line below.
	 * @param string $auto  For a single color that may be left to the plugin: the name of that choice (the value is then empty).
	 */
	public static function fill_field( $name, $value, $label, $icon, $hint = '', $auto = '' ) {
		$parts = Devenzi_Video_Settings::fill_parts( $value );
		$text  = $parts ? ( '' === $parts[1] ? $parts[0] : $parts[0] . ' → ' . $parts[1] ) : $auto;
		?>
		<div class="vsfya-row vsfya-fill" data-vsfy-fill<?php echo $auto ? ' data-vsfy-fill-solid data-vsfy-fill-auto="' . esc_attr( $auto ) . '"' : ''; ?>>
			<span class="vsfya-row-label"><?php self::the_icon( $icon ); ?><?php echo esc_html( $label ); ?></span>
			<button type="button" class="vsfya-fill-btn" data-vsfy-fill-open aria-expanded="false" aria-label="<?php echo esc_attr( $label ); ?>"><i class="vsfya-fill-chip" aria-hidden="true" style="background:<?php echo esc_attr( Devenzi_Video_Render::fill_css( $value ) ); ?>"></i><span data-vsfy-fill-name><?php echo esc_html( $text ); ?></span><?php self::the_icon( 'down' ); ?></button>
			<input type="text" class="screen-reader-text" tabindex="-1" aria-hidden="true" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" data-vsfy-fill-value>
			<?php if ( $hint ) : ?>
				<p class="vsfya-hint"><?php echo esc_html( $hint ); ?></p>
			<?php endif; ?>
			<div class="vsfya-fill-pop" data-vsfy-fill-pop hidden></div>
		</div>
		<?php
	}

	/**
	 * CSS variables for the play button tiles: the button solid, as glass, and the color of its icon.
	 *
	 * @param string $fill Fill of the play button.
	 * @param string $ink  Color of the icon ('' for automatic).
	 * @return string Inline style.
	 */
	public static function play_vars( $fill, $ink = '' ) {
		$tone  = Devenzi_Video_Render::play_tone( $fill );
		$parts = Devenzi_Video_Settings::fill_parts( $fill );
		$glass = 'white' === $tone ? 'rgba(255, 255, 255, .26)' : ( 'dark' === $tone ? 'rgba(12, 14, 20, .5)' : Devenzi_Video_Render::fill_css( $fill, 'ad' ) );
		return '--vsfya-pf:' . Devenzi_Video_Render::fill_css( $fill ) . ';--vsfya-pg:' . $glass . ';--vsfya-pi:' . ( $ink ? $ink : ( $parts && Devenzi_Video_Render::is_light( $parts[0] ) ? '#14161b' : '#fff' ) ) . ';--vsfya-pc:' . ( $parts ? $parts[0] : '#fff' );
	}

	/**
	 * Tiles of one play button choice. Each shows the whole button: its own value, and the other two choices
	 * as they are now (admin.js repaints them when one changes).
	 *
	 * @param string $name    Field name.
	 * @param array  $options value => label.
	 * @param string $dim     m (material), c (color) or s (shape).
	 * @param array  $now     Current values [ m, c, s ].
	 * @param string $label   Group label.
	 */
	private static function pb_tiles( $name, array $options, $dim, array $now, $label ) {
		$prefix = array(
			'm' => 'vsfya-pm-',
			's' => 'vsfya-ps-',
		);
		echo '<span class="vsfya-picks vsfya-picks--pb" role="radiogroup" aria-label="' . esc_attr( $label ) . '">';
		foreach ( $options as $value => $text ) {
			$classes = array( 'vsfya-pb' );
			$neutral = array(
				'm' => 'solid',
				's' => 'circle',
			);
			foreach ( $prefix as $key => $pre ) {
				$classes[] = $pre . ( $key === $dim ? $value : $neutral[ $key ] ); // the other choice stays neutral
			}
			printf(
				'<label class="vsfya-pick" title="%4$s"><input type="radio" name="%1$s" value="%2$s" %3$s><span class="vsfya-pick-card"><span class="vsfya-pick-art vsfya-pick-art--pb" aria-hidden="true"><i class="vsfya-plain"></i><b class="%5$s" data-vsfy-pb="%6$s">%7$s</b></span><span class="vsfya-pick-name">%8$s</span></span></label>',
				esc_attr( $name ),
				esc_attr( $value ),
				checked( (string) $now[ $dim ], (string) $value, false ),
				esc_attr( str_replace( ' · Pro', '', $text ) ),
				esc_attr( implode( ' ', $classes ) ),
				esc_attr( $dim . ':' . $value ),
				Devenzi_Video_Render::play_svg( 'solid' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup.
				self::label_html( $text ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in label_html().
			);
		}
		echo '</span>';
	}

	/**
	 * Closes a group of design fields.
	 *
	 * @param bool $studio In the studio.
	 */
	private static function look_group_end( $studio ) {
		echo $studio ? '</div>' : '</section>';
	}
}
