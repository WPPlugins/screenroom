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
		/* translators: %d: number of galleries with a style of their own. */
		return $text . ' ' . sprintf( _n( 'The other one has a style of its own and stays as it is.', 'The other %d have a style of their own and stay as they are.', count( $own ), 'screenroom' ), count( $own ) );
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
		$presets  = self::mark_pro( (array) apply_filters(
			'devenzi_video_admin_presets',
			array(
				'modern'    => array( __( 'Modern', 'screenroom' ), __( 'Soft corners, glass play button', 'screenroom' ) ),
				'classic'   => array( __( 'Classic', 'screenroom' ), __( 'Subtle, white play button', 'screenroom' ) ),
				'minimal'   => array( __( 'Minimal', 'screenroom' ), __( 'Sharp edges, no shadows', 'screenroom' ) ),
				'cinematic' => array( __( 'Cinema', 'screenroom' ), __( 'Title on the image, color play button', 'screenroom' ) ),
			)
		), Devenzi_Video_Settings::PRESETS, 0 );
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
		$changed  = function ( array $keys ) use ( $a, $defaults ) {
			foreach ( $keys as $key ) {
				if ( isset( $a[ $key ] ) && (string) $a[ $key ] !== (string) $defaults[ $key ] ) {
					return true;
				}
			}
			return false;
		};
		?>
				<?php if ( 'rest' !== $part ) : ?>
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
				<?php self::look_group_end( $studio ); ?>

				<?php self::look_group( __( 'Colors', 'screenroom' ), $studio, 'vsfya-design-color' ); ?>
					<?php // admin.js: "Gradient" shows the preview with the two color slots and the directions; the swatches color the chosen slot. ?>
					<div class="vsfya-row vsfya-row--stack vsfya-colorbox<?php echo $a['accent2'] ? ' is-grad' : ''; ?>" data-vsfy-colorbox style="--a1:<?php echo esc_attr( $a['accent'] ); ?>;--a2:<?php echo esc_attr( $a['accent2'] ? $a['accent2'] : '#ff2e88' ); ?>">
						<span class="vsfya-row-label"><?php self::the_icon( 'palette' ); ?><?php esc_html_e( 'Accent color', 'screenroom' ); ?> <?php self::help( __( 'For the play button, buttons and badges. Tip: use the main color of your website. As a gradient, it flows from color 1 to color 2.', 'screenroom' ) ); ?></span>
						<div class="vsfya-cmodes" role="group" aria-label="<?php esc_attr_e( 'Single color or gradient', 'screenroom' ); ?>">
							<button type="button" class="vsfya-cmode" data-vsfy-mode="solid" aria-pressed="<?php echo $a['accent2'] ? 'false' : 'true'; ?>">
								<span class="vsfya-cmode-art vsfya-cmode-art--solid" aria-hidden="true"></span>
								<strong><?php esc_html_e( 'Single color', 'screenroom' ); ?></strong>
								<small><?php esc_html_e( 'One color for everything', 'screenroom' ); ?></small>
							</button>
							<button type="button" class="vsfya-cmode" data-vsfy-mode="grad" aria-pressed="<?php echo $a['accent2'] ? 'true' : 'false'; ?>">
								<span class="vsfya-cmode-art vsfya-cmode-art--grad" aria-hidden="true"></span>
								<strong><?php esc_html_e( 'Gradient', 'screenroom' ); ?></strong>
								<small><?php esc_html_e( 'Two colors flow into each other', 'screenroom' ); ?></small>
							</button>
						</div>
						<div class="vsfya-cpanel">
							<div class="vsfya-gpreview">
								<span class="vsfya-gbar" aria-hidden="true"><i></i></span>
								<div class="vsfya-slots" data-vsfy-slots>
									<button type="button" class="vsfya-slot is-on" data-vsfy-slot="1"><i class="vsfya-slot-c vsfya-slot-c--1" aria-hidden="true"></i><span><?php esc_html_e( 'Color 1', 'screenroom' ); ?><code data-vsfy-slot-hex="1"><?php echo esc_html( $a['accent'] ); ?></code></span></button>
									<button type="button" class="vsfya-slot" data-vsfy-slot="2"><i class="vsfya-slot-c vsfya-slot-c--2" aria-hidden="true"></i><span><?php esc_html_e( 'Color 2', 'screenroom' ); ?><code data-vsfy-slot-hex="2"><?php echo esc_html( $a['accent2'] ? $a['accent2'] : '#ff2e88' ); ?></code></span></button>
								</div>
							</div>
							<div class="vsfya-csec">
								<p class="vsfya-csec-head">
									<span class="vsfya-csec-t vsfya-csec-t--solid"><?php esc_html_e( 'Color', 'screenroom' ); ?></span>
									<span class="vsfya-csec-t vsfya-csec-t--1"><?php esc_html_e( 'Choose color 1', 'screenroom' ); ?></span>
									<span class="vsfya-csec-t vsfya-csec-t--2"><?php esc_html_e( 'Choose color 2', 'screenroom' ); ?></span>
									<code class="vsfya-hex" data-vsfy-hex><?php echo esc_html( $a['accent'] ); ?></code>
								</p>
								<div class="vsfya-swatches">
									<?php foreach ( $swatches as $hex => $label ) : ?>
										<button type="button" class="vsfya-swatch" style="--c:<?php echo esc_attr( $hex ); ?>" data-vsfy-swatch="<?php echo esc_attr( $hex ); ?>" title="<?php echo esc_attr( $label ); ?>" aria-label="<?php echo esc_attr( $label ); ?>"></button>
									<?php endforeach; ?>
									<label class="vsfya-swatch vsfya-swatch--custom vsfya-pick-1" title="<?php esc_attr_e( 'Pick your own color', 'screenroom' ); ?>">
										<span class="screen-reader-text"><?php esc_html_e( 'Pick your own color', 'screenroom' ); ?></span>
										<input type="color" name="<?php echo esc_attr( $opt ); ?>[accent]" value="<?php echo esc_attr( $a['accent'] ); ?>" data-vsfy-accent>
									</label>
									<label class="vsfya-swatch vsfya-swatch--custom vsfya-pick-2" title="<?php esc_attr_e( 'Pick your own color', 'screenroom' ); ?>">
										<span class="screen-reader-text"><?php esc_html_e( 'Pick your own color', 'screenroom' ); ?></span>
										<input type="color" value="<?php echo esc_attr( $a['accent2'] ? $a['accent2'] : '#ff2e88' ); ?>" data-vsfy-grad-pick>
									</label>
								</div>
								<?php $mine_accent = array_values( array_diff( $mine, array_keys( $swatches ) ) ); ?>
								<div class="vsfya-mine" data-vsfy-mine data-colors="<?php echo esc_attr( wp_json_encode( $mine ) ); ?>"<?php echo $mine_accent ? '' : ' hidden'; ?>>
									<span class="vsfya-mine-label"><?php esc_html_e( 'Your colors', 'screenroom' ); ?></span>
									<div class="vsfya-swatches vsfya-swatches--mine" data-vsfy-mine-list>
										<?php foreach ( $mine_accent as $hex ) : ?>
											<button type="button" class="vsfya-swatch" style="--c:<?php echo esc_attr( $hex ); ?>" data-vsfy-swatch="<?php echo esc_attr( $hex ); ?>" title="<?php echo esc_attr( $hex ); ?>" aria-label="<?php echo esc_attr( $hex ); ?>"></button>
										<?php endforeach; ?>
									</div>
								</div>
							</div>
							<div class="vsfya-csec vsfya-dirs">
								<p class="vsfya-csec-head"><span><?php esc_html_e( 'Direction', 'screenroom' ); ?></span></p>
								<div class="vsfya-dir-list" role="radiogroup" aria-label="<?php esc_attr_e( 'Direction of the gradient', 'screenroom' ); ?>">
									<?php
									$dirs = array(
										'135'    => __( 'Diagonal', 'screenroom' ),
										'90'     => __( 'From left', 'screenroom' ),
										'180'    => __( 'From top', 'screenroom' ),
										'45'     => __( 'Upwards', 'screenroom' ),
										'radial' => __( 'Round', 'screenroom' ),
									);
									foreach ( $dirs as $value => $label ) :
										?>
										<label class="vsfya-dir">
											<input type="radio" name="<?php echo esc_attr( $opt ); ?>[grad_dir]" value="<?php echo esc_attr( $value ); ?>" <?php checked( (string) $a['grad_dir'], (string) $value ); ?>>
											<span class="vsfya-dir-art vsfya-dir-art--<?php echo esc_attr( $value ); ?>" aria-hidden="true"></span>
											<span class="vsfya-dir-name"><?php echo esc_html( $label ); ?></span>
										</label>
									<?php endforeach; ?>
								</div>
							</div>
						</div>
						<input type="text" class="screen-reader-text" tabindex="-1" aria-hidden="true" name="<?php echo esc_attr( $opt ); ?>[accent2]" value="<?php echo esc_attr( $a['accent2'] ); ?>" data-vsfy-grad>
					</div>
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

				<?php if ( 'quick' !== $part ) : ?>
				<?php self::look_group( __( 'Cards', 'screenroom' ), $studio ); ?>
					<div class="vsfya-row" data-vsfy-ratio-row>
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
						<?php // admin.js shows it for layouts with a fixed format. ?>
						<p class="vsfya-hint vsfya-ratio-note" data-vsfy-ratio-note data-wide="<?php esc_attr_e( 'This layout always shows 16:9, like the YouTube player – otherwise the videos would get black bars. The image format applies to slider and grid.', 'screenroom' ); ?>" data-tall="<?php esc_attr_e( 'The Shorts wall is always 9:16. The image format applies to slider and grid.', 'screenroom' ); ?>" hidden></p>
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
					<?php self::more_open( __( 'More: corners, spacing, shadow', 'screenroom' ), $changed( array( 'radius', 'gap', 'shadow' ) ) ); ?>
					<div class="vsfya-range">
						<label for="vsfy-radius"><i class="vsfya-rg vsfya-rg--radius" data-vsfy-glyph="vsfy-radius" style="--v:<?php echo esc_attr( $a['radius'] ); ?>;--max:<?php echo esc_attr( Devenzi_Video_Settings::MAX_RADIUS ); ?>" aria-hidden="true"></i><?php esc_html_e( 'Corners', 'screenroom' ); ?> <output data-vsfy-output="vsfy-radius"><?php echo esc_html( $a['radius'] ); ?></output> px</label>
						<input id="vsfy-radius" type="range" min="0" max="<?php echo esc_attr( Devenzi_Video_Settings::MAX_RADIUS ); ?>" name="<?php echo esc_attr( $opt ); ?>[radius]" value="<?php echo esc_attr( $a['radius'] ); ?>">
					</div>
					<div class="vsfya-range">
						<label for="vsfy-gap"><i class="vsfya-rg vsfya-rg--gap" data-vsfy-glyph="vsfy-gap" style="--v:<?php echo esc_attr( $a['gap'] ); ?>;--max:40" aria-hidden="true"></i><?php esc_html_e( 'Space between videos', 'screenroom' ); ?> <output data-vsfy-output="vsfy-gap"><?php echo esc_html( $a['gap'] ); ?></output> px</label>
						<input id="vsfy-gap" type="range" min="4" max="40" name="<?php echo esc_attr( $opt ); ?>[gap]" value="<?php echo esc_attr( $a['gap'] ); ?>">
					</div>
					<?php self::toggle( $opt . '[shadow]', $a['shadow'], __( 'Shadow and depth', 'screenroom' ), __( 'A light shadow and a gradient over the image.', 'screenroom' ) ); ?>
					<?php self::more_close(); ?>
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
							__( 'Title', 'screenroom' ),
							array(
								'below'   => 'cap-low',
								'overlay' => 'cap-on',
							),
							'shapes'
						);
						?>
					</div>
				<?php self::look_group_end( $studio ); ?>

				<?php self::look_group( __( 'Play button', 'screenroom' ), $studio ); ?>
					<div class="vsfya-row vsfya-row--tiles">
						<span class="vsfya-row-label"><?php self::the_icon( 'play' ); ?><?php esc_html_e( 'Style', 'screenroom' ); ?></span>
						<?php
						self::pick_tiles(
							$opt . '[play_style]',
							array(
								'glass'  => __( 'Glass', 'screenroom' ),
								'white'  => __( 'White', 'screenroom' ),
								'accent' => __( 'Accent color', 'screenroom' ),
							),
							$a['play_style'],
							__( 'Play button', 'screenroom' ),
							'play-style'
						);
						?>
					</div>
					<?php self::more_open( __( 'More: button shape, play icon', 'screenroom' ), $changed( array( 'play_shape', 'play_icon' ) ) ); ?>
					<div class="vsfya-row vsfya-row--tiles">
						<span class="vsfya-row-label"><?php self::the_icon( 'block' ); ?><?php esc_html_e( 'Button shape', 'screenroom' ); ?></span>
						<?php
						self::pick_tiles(
							$opt . '[play_shape]',
							array(
								'circle' => __( 'Circle', 'screenroom' ),
								'square' => __( 'Rounded square', 'screenroom' ),
								'wide'   => __( 'Wide', 'screenroom' ),
								'bare'   => __( 'No button', 'screenroom' ),
							),
							$a['play_shape'],
							__( 'Button shape', 'screenroom' ),
							'play-shape'
						);
						?>
					</div>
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
					<?php self::more_close(); ?>
				<?php self::look_group_end( $studio ); ?>

				<?php self::look_group( __( 'Motion and effects', 'screenroom' ), $studio ); ?>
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
					<?php endif; ?>
					<?php
					// In the studio these two are behaviour, not look: they sit under "Playback" (motion_toggles()).
					if ( ! $studio ) {
						self::motion_toggles( $a, $opt );
					}
					?>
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
		self::toggle( $opt . '[autoplay]', $a['autoplay'], __( 'Slider moves on by itself', 'screenroom' ), __( 'Every 4 seconds – pauses as soon as someone points at it.', 'screenroom' ), 'next' );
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
			'<details class="vsfya-fold"%1$s><summary>%2$s<span>%3$s</span></summary><div class="vsfya-fold-body">',
			$open || self::all_options() ? ' open' : '',
			self::icon( 'plus' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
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
			echo '<div class="vsfs-group"><h4 class="vsfya-group-h">' . esc_html( $title ) . '</h4>';
		} else {
			echo '<section class="vsfya-card vsfya-block"' . ( $id ? ' id="' . esc_attr( $id ) . '"' : '' ) . '><h3 class="vsfya-block-h">' . esc_html( $title ) . '</h3>';
		}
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
