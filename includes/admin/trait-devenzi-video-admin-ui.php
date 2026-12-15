<?php
/**
 * Admin: UI helpers (icons, controls, labels, source and layout names).
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: UI helpers (icons, controls, labels, source and layout names).
 */
trait Devenzi_Video_Admin_Ui {
	/**
	 * Inline SVG icon.
	 *
	 * @param string $name Icon name.
	 * @return string
	 */
	public static function icon( $name ) {
		$paths = array(
			'grid'    => '<rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="11" y="3" width="6" height="6" rx="1.5"/><rect x="3" y="11" width="6" height="6" rx="1.5"/><rect x="11" y="11" width="6" height="6" rx="1.5"/>',
			'palette' => '<path d="M10 17a7 7 0 1 1 7-7c0 1.7-1.3 2.5-2.6 2.5h-1.6a1.5 1.5 0 0 0-1.1 2.5c.6.7.2 2-1.7 2z"/><circle cx="6.8" cy="9" r=".9"/><circle cx="9.5" cy="6.3" r=".9"/><circle cx="13" cy="7.3" r=".9"/>',
			'shield'  => '<path d="M10 2.5 3.5 5v5c0 4 2.8 6.6 6.5 7.5 3.7-.9 6.5-3.5 6.5-7.5V5z"/><path d="m7.3 10 1.9 1.9 3.6-3.7"/>',
			'help'    => '<circle cx="10" cy="10" r="8"/><path d="M7.8 7.6a2.3 2.3 0 1 1 3.3 2.1c-.7.3-1.1.9-1.1 1.6v.4M10 14.4v.1"/>',
			'plus'    => '<path d="M10 4v12M4 10h12"/>',
			// Widths of a block on the page: content, wide, full (the gallery as a filled bar between page edges).
			'w-content' => '<path d="M2.5 4v12M17.5 4v12"/><rect x="7" y="7" width="6" height="6" rx="1.2"/>',
			'w-wide'    => '<path d="M2.5 4v12M17.5 4v12"/><rect x="5" y="7" width="10" height="6" rx="1.2"/>',
			'w-full'    => '<path d="M2.5 4v12M17.5 4v12"/><rect x="2.5" y="7" width="15" height="6" rx="1.2"/>',
			'close'   => '<path d="m5.5 5.5 9 9M14.5 5.5l-9 9"/>',
			'check'   => '<path d="m5 10.5 3 3 7-7"/>',
			'chevron' => '<path d="m6 8 4 4 4-4"/>',
			'warn'    => '<circle cx="10" cy="10" r="8"/><path d="M10 6v5M10 14v.1"/>',
			'copy'    => '<rect x="7" y="7" width="10" height="10" rx="2"/><path d="M13 7V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/>',
			'duplicate' => '<path d="M13 4.5V4a1.5 1.5 0 0 0-1.5-1.5h-7A1.5 1.5 0 0 0 3 4v7a1.5 1.5 0 0 0 1.5 1.5H5"/><rect x="7" y="6.5" width="10" height="10" rx="2"/><path d="M12 9.5v4M10 11.5h4"/>',
			'trash'   => '<path d="M4 6h12M8 6V4h4v2M6 6l1 10h6l1-10"/>',
			'user'    => '<circle cx="10" cy="7.5" r="3"/><path d="M4.5 17c.8-3 3-4.6 5.5-4.6s4.7 1.6 5.5 4.6"/>',
			'list'    => '<path d="M3.5 5.5h9M3.5 9.5h9M3.5 13.5h5.5"/><path d="m13 12 4 2.5-4 2.5z"/>',
			'star'    => '<path d="M10 3.5 12 7.6l4.4.6-3.2 3.1.8 4.4L10 13.6l-4 2.1.8-4.4-3.2-3.1 4.4-.6z"/>',
			'block'   => '<rect x="3" y="3" width="14" height="14" rx="3"/><path d="M10 7v6M7 10h6"/>',
			'code'    => '<path d="M7 5 3 10l4 5M13 5l4 5-4 5"/>',
			'search'  => '<circle cx="9" cy="9" r="6"/><path d="m14 14 3.5 3.5"/>',
			'arrow'   => '<path d="M5 10h10M11 6l4 4-4 4"/>',
			'back'    => '<path d="M15 10H5M9 6l-4 4 4 4"/>',
			'undo'    => '<path d="M7.5 11.5 3.5 7.5l4-4"/><path d="M3.5 7.5h8a5 5 0 0 1 0 10H9"/>',
			'redo'    => '<path d="m12.5 11.5 4-4-4-4"/><path d="M16.5 7.5h-8a5 5 0 0 0 0 10H11"/>',
			'desktop' => '<rect x="2.5" y="3.5" width="15" height="10" rx="1.5"/><path d="M7 17h6M10 13.5V17"/>',
			'tablet'  => '<rect x="4" y="2.5" width="12" height="15" rx="2"/>',
			'phone'   => '<rect x="6" y="2.5" width="8" height="15" rx="2"/><path d="M9 15h2"/>',
			'bulb'    => '<path d="M7.5 15h5M8.5 17.5h3M10 2.5a5 5 0 0 0-2.9 9.1c.5.4.9.9.9 1.6v.3h4v-.3c0-.7.4-1.2.9-1.6A5 5 0 0 0 10 2.5z"/>',
			'eye'     => '<path d="M1.5 10S4.5 4.5 10 4.5 18.5 10 18.5 10 15.5 15.5 10 15.5 1.5 10 1.5 10z"/><circle cx="10" cy="10" r="2.5"/>',
			'sun'     => '<circle cx="10" cy="10" r="3.5"/><path d="M10 2v2M10 16v2M2 10h2M16 10h2M4.3 4.3l1.4 1.4M14.3 14.3l1.4 1.4M4.3 15.7l1.4-1.4M14.3 5.7l1.4-1.4"/>',
			'moon'    => '<path d="M16 12.5A6.5 6.5 0 0 1 7.5 4a6.5 6.5 0 1 0 8.5 8.5z"/>',
			'server'  => '<rect x="3" y="3" width="14" height="5.5" rx="1.5"/><rect x="3" y="11.5" width="14" height="5.5" rx="1.5"/><path d="M6 5.75h.01M6 14.25h.01"/>',
			'cursor'  => '<path d="m5 3 10 6-4.3 1.2L8.8 15z"/><path d="m11 10.5 3.5 4.5"/>',
			'play'    => '<circle cx="10" cy="10" r="8"/><path d="m8.3 6.8 4.6 3.2-4.6 3.2z"/>',
			'pause'   => '<path d="M7.5 5v10M12.5 5v10"/>',
			'gear'    => '<g transform="scale(.8333)"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-1.8-.3 1.6 1.6 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.6 1.6 0 0 0-1-1.5 1.6 1.6 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.6 1.6 0 0 0 .3-1.8 1.6 1.6 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.6 1.6 0 0 0 1.5-1 1.6 1.6 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.6 1.6 0 0 0 1.8.3H9a1.6 1.6 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.6 1.6 0 0 0 1 1.5 1.6 1.6 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0-.3 1.8V9a1.6 1.6 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.6 1.6 0 0 0-1.5 1Z"/></g>',
			'home'    => '<path d="M3 9.5 10 4l7 5.5V16a1 1 0 0 1-1 1h-3.5v-4.5h-5V17H4a1 1 0 0 1-1-1z"/>',
			'ban'     => '<circle cx="10" cy="10" r="7.5"/><path d="m4.8 4.8 10.4 10.4"/>',
			'info'    => '<circle cx="10" cy="10" r="8"/><path d="M10 9v5M10 6v.1"/>',
			'share'   => '<path d="M11.5 4.5 17 9.5l-5.5 5v-3c-4 0-6.5 1.2-8.5 4 .6-4.6 3.3-7.6 8.5-8z"/>',
			'image'   => '<rect x="2.5" y="3.5" width="15" height="13" rx="2"/><circle cx="7" cy="8" r="1.4"/><path d="m3 15 4.5-4.5 3 3 2-2 4.5 4.5"/>',
			'doc'     => '<path d="M5 2.5h6.5L15 6v11.5H5z"/><path d="M11.5 2.5V6H15M7.5 10h5M7.5 13h5"/>',
			'lock'    => '<rect x="4" y="9" width="12" height="8.5" rx="2"/><path d="M6.8 9V6.5a3.2 3.2 0 0 1 6.4 0V9"/>',
			'type'    => '<path d="M4 5.5V4h12v1.5M10 4v12M7.5 16h5"/>',
			'date'    => '<rect x="3" y="4.5" width="14" height="12.5" rx="2"/><path d="M3 8.5h14M7 2.5v3M13 2.5v3"/>',
			'sparkle' => '<path d="M10 3c.5 3.3 1.7 4.5 5 5-3.3.5-4.5 1.7-5 5-.5-3.3-1.7-4.5-5-5 3.3-.5 4.5-1.7 5-5zM15.5 13.5c.2 1.2.8 1.8 2 2-1.2.2-1.8.8-2 2-.2-1.2-.8-1.8-2-2 1.2-.2 1.8-.8 2-2z"/>',
			'next'    => '<path d="m4.5 5 7 5-7 5zM15 5v10"/>',
			'bell'    => '<path d="M5 14V9a5 5 0 0 1 10 0v5l1.5 1.5h-13zM8.5 17.5h3"/>',
			'pip'     => '<rect x="2.5" y="3.5" width="15" height="12" rx="2"/><rect x="9.5" y="9.5" width="6" height="4" rx="1"/>',
			'up'      => '<path d="m5 12.5 5-5 5 5"/>',
			'down'    => '<path d="m5 7.5 5 5 5-5"/>',
			'refresh' => '<path d="M16 10a6 6 0 1 1-1.8-4.3M16 3.5v3.2h-3.2"/>',
			'chat'    => '<path d="M4 4.5h12a1.5 1.5 0 0 1 1.5 1.5v7a1.5 1.5 0 0 1-1.5 1.5H9l-4 3v-3H4A1.5 1.5 0 0 1 2.5 13V6A1.5 1.5 0 0 1 4 4.5z"/>',
			'rank'    => '<path d="M4 16.5v-4M8.5 16.5v-7M13 16.5V8M17 16.5V3.5"/>',
			'progress' => '<rect x="2.5" y="8" width="15" height="4" rx="2"/><path d="M4.5 10h6"/>',
			'shadow'  => '<rect x="3" y="3" width="11" height="11" rx="2"/><path d="M17 7v8a2 2 0 0 1-2 2H7"/>',
			'bolt'    => '<path d="M11 2.5 4.5 11H10l-1 6.5L15.5 9H10z"/>',
			'edit'    => '<path d="M12.5 4.5l3 3L7 16H4v-3z"/><path d="m11 6 3 3"/>',
			'slides'  => '<rect x="5.5" y="4.5" width="9" height="11" rx="1.5"/><path d="M2.5 6.5v7M17.5 6.5v7"/>',
			'slider'  => '<rect x="5" y="4" width="10" height="9" rx="1.5"/><path d="M2.8 6.6 1.2 8.5l1.6 1.9M17.2 6.6l1.6 1.9-1.6 1.9"/><circle cx="7" cy="16.3" r="1" fill="currentColor" stroke="none"/><circle cx="10" cy="16.3" r="1" fill="currentColor" stroke="none"/><circle cx="13" cy="16.3" r="1" fill="currentColor" stroke="none" opacity=".4"/>',
			'r16x9'   => '<rect x="1.5" y="5.5" width="17" height="9.5" rx="1.5"/>',
			'plside'  => '<rect x="1" y="4.5" width="9.5" height="11" rx="1.5"/><path d="M13.5 6h5.5M13.5 9h3.5M13.5 12h5.5M13.5 15h3"/>',
			'pill'    => '<rect x="2" y="6.5" width="16" height="7" rx="3.5"/>',
			'roundsq' => '<rect x="2" y="6" width="16" height="8" rx="2"/>',
			'plbelow' => '<rect x="2.5" y="1" width="15" height="8.5" rx="1.5"/><path d="M2.5 12.5h15M2.5 15.5h9M2.5 18.5h12"/>',
			'plgrid'  => '<rect x="2.5" y="1" width="15" height="8.5" rx="1.5"/><rect x="2.5" y="12" width="4" height="3" rx=".6"/><rect x="8" y="12" width="4" height="3" rx=".6"/><rect x="13.5" y="12" width="4" height="3" rx=".6"/><rect x="2.5" y="16.5" width="4" height="2.5" rx=".6"/><rect x="8" y="16.5" width="4" height="2.5" rx=".6"/>',
			'r4x3'    => '<rect x="3" y="4.5" width="14" height="10.5" rx="1.5"/>',
			'r1x1'    => '<rect x="4" y="4" width="12" height="12" rx="1.5"/>',
			'r9x16'   => '<rect x="5.5" y="1.5" width="9" height="17" rx="1.5"/>',
			'dense-s' => '<rect x="1" y="7" width="3.4" height="6" rx=".8"/><rect x="5.9" y="7" width="3.4" height="6" rx=".8"/><rect x="10.8" y="7" width="3.4" height="6" rx=".8"/><rect x="15.7" y="7" width="3.4" height="6" rx=".8"/>',
			'dense-m' => '<rect x="1.5" y="6" width="4.6" height="8" rx="1"/><rect x="7.7" y="6" width="4.6" height="8" rx="1"/><rect x="13.9" y="6" width="4.6" height="8" rx="1"/>',
			'dense-l' => '<rect x="1.5" y="4.5" width="7.8" height="11" rx="1.2"/><rect x="10.7" y="4.5" width="7.8" height="11" rx="1.2"/>',
			'cap-low' => '<rect x="3" y="2.5" width="14" height="9" rx="1.5"/><path d="M3 14.5h11M3 17.5h7"/>',
			'cap-on'  => '<rect x="3" y="3" width="14" height="14" rx="1.5"/><path d="M5.5 11.5h9M5.5 14.5h6"/>',
			'tabs'    => '<rect x="2.5" y="7" width="15" height="10" rx="1.5"/><path d="M2.5 8.5V5a1 1 0 0 1 1-1h4l1.5 3M9 4h3.5l1.5 3"/>',
			'layers'  => '<rect x="6" y="4" width="8" height="12" rx="1.5"/><path d="M3.5 6l-1 1v6l1 1M16.5 6l1 1v6l-1 1"/>',
			'coverflow' => '<rect x="7" y="4" width="6" height="12" rx="1.2"/><path d="M5 6.2 2 7.4v5.2L5 13.8zM15 6.2l3 1.2v5.2l-3 1.2z"/>',
			'link'    => '<path d="M8.5 11.5a3 3 0 0 0 4.2 0l2.6-2.6a3 3 0 0 0-4.2-4.2l-.9.9M11.5 8.5a3 3 0 0 0-4.2 0l-2.6 2.6a3 3 0 0 0 4.2 4.2l.9-.9"/>',
			'pin'     => '<path d="M7.5 3h5l-.8 4.2 2.8 2.8v1.5h-9V10l2.8-2.8z"/><path d="M10 11.5v5.5"/>',
			'clock'   => '<circle cx="10" cy="10" r="7.5"/><path d="M10 6v4l2.8 1.8"/>',
			'sort'    => '<path d="M6 4v12M3.5 13.5 6 16l2.5-2.5M14 16V4M11.5 6.5 14 4l2.5 2.5"/>',
			'rows'    => '<rect x="3" y="4" width="5" height="4" rx="1"/><rect x="3" y="12" width="5" height="4" rx="1"/><path d="M11 6h6M11 14h6"/>',
			'youtube' => '<rect x="2.5" y="4.5" width="15" height="11" rx="3"/><path d="m8.5 7.8 3.8 2.2-3.8 2.2z"/>',
			'heart'   => '<path d="M10 16.5s-6.5-3.9-6.5-8.3A3.6 3.6 0 0 1 10 6a3.6 3.6 0 0 1 6.5 2.2c0 4.4-6.5 8.3-6.5 8.3z"/>',
			'history' => '<path d="M3.5 10a6.5 6.5 0 1 0 2-4.7"/><path d="M3.3 3.5v2.8h2.8M10 6.5V10l2.5 1.6"/>',
			'az'      => '<path d="m2.5 15.5 3.3-11 3.3 11M3.7 11.8h4.2M11.5 4.5h5.5l-5.5 11h5.5"/>',
			'shuffle' => '<path d="M2.5 6H5c2 0 3 1 4.5 4s2.5 4 4.5 4h3M2.5 14H5c1.3 0 2.2-.5 3-1.6M11 7.6C11.8 6.5 12.7 6 14 6h3M15 4l2 2-2 2M15 12l2 2-2 2"/>',
			// The library's filters: the "not" side of a pair is its icon struck through; views as rising bars.
			'grid-off' => '<rect x="3" y="3" width="6" height="6" rx="1.5"/><rect x="11" y="3" width="6" height="6" rx="1.5"/><rect x="3" y="11" width="6" height="6" rx="1.5"/><rect x="11" y="11" width="6" height="6" rx="1.5"/><path d="m2 18 16-16"/>',
			'doc-off'  => '<path d="M5 2.5h6.5L15 6v11.5H5z"/><path d="M11.5 2.5V6H15"/><path d="m2.5 17.5 15-15"/>',
			'eye-off'  => '<path d="M1.5 10S4.5 4.5 10 4.5 18.5 10 18.5 10 15.5 15.5 10 15.5 1.5 10 1.5 10z"/><circle cx="10" cy="10" r="2.5"/><path d="m2.5 17.5 15-15"/>',
			'bars1'    => '<path d="M4 16v-3"/><path d="M8 16V10M12 16V7M16 16V4" opacity=".25"/>',
			'bars2'    => '<path d="M4 16v-3M8 16V10"/><path d="M12 16V7M16 16V4" opacity=".25"/>',
			'bars3'    => '<path d="M4 16v-3M8 16V10M12 16V7"/><path d="M16 16V4" opacity=".25"/>',
			'bars4'    => '<path d="M4 16v-3M8 16V10M12 16V7M16 16V4"/>',
		);
		return '<svg class="vsfya-icon" viewBox="0 0 20 20" aria-hidden="true" focusable="false">' . ( isset( $paths[ $name ] ) ? $paths[ $name ] : '' ) . '</svg>';
	}

	/**
	 * Echoes an icon.
	 *
	 * @param string $name Icon name.
	 */
	public static function the_icon( $name ) {
		echo self::icon( $name ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup.
	}

	/**
	 * Help bubble with a tooltip.
	 *
	 * @param string $text Explanation.
	 */
	public static function help( $text ) {
		printf( '<span class="vsfya-help" tabindex="0" role="note" aria-label="%1$s" data-tip="%1$s">?</span>', esc_attr( $text ) );
	}

	/**
	 * Echoes a label; a trailing " · Pro" becomes a small tag.
	 *
	 * @param string $label Label.
	 */
	public static function the_label( $label ) {
		echo self::label_html( $label ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in label_html().
	}

	/**
	 * A label as HTML; a trailing " · Pro" becomes a small tag.
	 *
	 * @param string $label Label.
	 * @return string Escaped markup.
	 */
	public static function label_html( $label ) {
		$suffix = ' · Pro';
		if ( substr( $label, -strlen( $suffix ) ) === $suffix ) {
			return esc_html( substr( $label, 0, -strlen( $suffix ) ) ) . ' <span class="vsfya-pro-tag">Pro</span>';
		}
		return esc_html( $label );
	}

	/**
	 * Marks the options a filter added on top of the free ones as Pro (" · Pro"), so every Pro choice carries the tag.
	 *
	 * @param array    $options All options, key => label or key => [ label, … ] (the label at $at).
	 * @param string[] $free    Keys of the free options.
	 * @param int|null $at      Index of the label in an array value, null for a plain label.
	 * @return array
	 */
	public static function mark_pro( array $options, array $free, $at = null ) {
		$suffix = ' · Pro';
		foreach ( $options as $key => $value ) {
			if ( in_array( (string) $key, $free, true ) ) {
				continue;
			}
			$label = null === $at ? $value : ( isset( $value[ $at ] ) ? $value[ $at ] : '' );
			if ( ! is_string( $label ) || '' === $label || substr( $label, -strlen( $suffix ) ) === $suffix ) {
				continue;
			}
			if ( null === $at ) {
				$options[ $key ] = $label . $suffix;
			} else {
				$options[ $key ][ $at ] = $label . $suffix;
			}
		}
		return $options;
	}

	/**
	 * Toggle switch (a styled checkbox).
	 *
	 * @param string $name        Field name.
	 * @param bool   $checked     State.
	 * @param string $label       Label.
	 * @param string $description Description.
	 * @param string $icon        Optional icon name shown in front.
	 */
	public static function toggle( $name, $checked, $label, $description = '', $icon = '' ) {
		?>
		<label class="vsfya-toggle<?php echo $icon ? ' vsfya-toggle--icon' : ''; ?>">
			<?php if ( $icon ) : ?>
				<span class="vsfya-set-ic"><?php self::the_icon( $icon ); ?></span>
			<?php endif; ?>
			<span class="vsfya-toggle-text"><strong><?php self::the_label( $label ); ?></strong>
			<?php
			if ( $description ) :
				?>
				<span><?php echo esc_html( $description ); ?></span><?php endif; ?></span>
			<input type="checkbox" class="vsfya-switch" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $checked ); ?>>
		</label>
		<?php
	}

	/**
	 * Segmented control (styled radio buttons).
	 *
	 * @param string $name    Field name.
	 * @param array  $options [ value => label ].
	 * @param string $current Selected value.
	 * @param string $label   Accessible label.
	 * @param array  $icons   Optional [ value => icon name ], shown before each label.
	 * @param string $mod     Optional modifier: "grid" (two columns) or "fill" (full width).
	 */
	public static function segmented( $name, array $options, $current, $label, array $icons = array(), $mod = '' ) {
		echo '<span class="vsfya-seg' . ( $icons ? ' vsfya-seg--icons' : '' ) . ( $mod ? ' vsfya-seg--' . esc_attr( $mod ) : '' ) . '" role="radiogroup" aria-label="' . esc_attr( $label ) . '">';
		foreach ( $options as $value => $text ) {
			printf(
				'<label><input type="radio" name="%1$s" value="%2$s" %3$s><span>%5$s%4$s</span></label>',
				esc_attr( $name ),
				esc_attr( $value ),
				checked( (string) $current, (string) $value, false ),
				esc_html( $text ),
				isset( $icons[ $value ] ) ? self::icon( $icons[ $value ] ) : '' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup.
			);
		}
		echo '</span>';
	}

	/**
	 * Radio group rendered as visual tiles that preview each option.
	 *
	 * @param string $name    Field name.
	 * @param array  $options value => label.
	 * @param string $current Current value.
	 * @param string $label   Group label.
	 * @param string $art     Preview kind: play-style, play-shape, play-icon, hover, nav-place, nav-style, nav-size, nav-progress.
	 */
	public static function pick_tiles( $name, array $options, $current, $label, $art ) {
		echo '<span class="vsfya-picks vsfya-picks--' . esc_attr( $art ) . '" role="radiogroup" aria-label="' . esc_attr( $label ) . '">';
		foreach ( $options as $value => $text ) {
			printf(
				'<label class="vsfya-pick" title="%4$s"><input type="radio" name="%1$s" value="%2$s" %3$s><span class="vsfya-pick-card"><span class="vsfya-pick-art vsfya-pick-art--%5$s" aria-hidden="true">%6$s</span><span class="vsfya-pick-name">%7$s</span></span></label>',
				esc_attr( $name ),
				esc_attr( $value ),
				checked( (string) $current, (string) $value, false ),
				esc_attr( str_replace( ' · Pro', '', $text ) ),
				esc_attr( $art ),
				self::pick_art( $art, (string) $value ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup.
				self::label_html( $text ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in label_html().
			);
		}
		echo '</span>';
	}

	/**
	 * Returns the preview markup of one tile.
	 *
	 * @param string $art   Kind.
	 * @param string $value Option.
	 * @return string Static markup.
	 */
	private static function pick_art( $art, $value ) {
		$prev  = '<svg viewBox="0 0 20 20"><path d="M15 10H5M9 6l-4 4 4 4"/></svg>';
		$next  = '<svg viewBox="0 0 20 20"><path d="M5 10h10M11 6l4 4-4 4"/></svg>';
		$scene = '<i class="vsfya-scene"></i>';
		switch ( $art ) {
			case 'play-style':
				// A round swatch: the button on a dark picture, as it looks on a thumbnail.
				return '<b class="vsfya-pb vsfya-pb--' . esc_attr( $value ) . ' vsfya-pb--circle">' . Devenzi_Video_Render::play_svg( 'solid' ) . '</b>';
			case 'play-shape':
				return '<i class="vsfya-plain"></i><b class="vsfya-pb vsfya-pb--glass vsfya-pb--' . esc_attr( $value ) . '">' . Devenzi_Video_Render::play_svg( 'solid' ) . '</b>';
			case 'play-icon':
				return '<b class="vsfya-tri vsfya-pb-icon--' . esc_attr( $value ) . '">' . Devenzi_Video_Render::play_svg( $value ) . '</b>';
			case 'hover':
				// A small card; admin.css plays the effect while the tile is pointed at.
				$marks = array(
					'zoom'  => '<path d="M3.5 8V3.5H8M16.5 8V3.5H12M3.5 12v4.5H8M16.5 12v4.5H12"/>',
					'drift' => '<path d="M5 15 15 5M9 5h6v6"/>',
					'shine' => '<path d="M5.5 17 13 3M10.5 17 15.5 8"/>',
					'lift'  => '<path d="M10 14V4M6 8l4-4 4 4M5 17h10"/>',
					'aura'  => '<circle cx="10" cy="10" r="3"/><path d="M10 2.5v2M10 15.5v2M2.5 10h2M15.5 10h2M4.7 4.7l1.4 1.4M13.9 13.9l1.4 1.4M4.7 15.3l1.4-1.4M13.9 6.1l1.4-1.4"/>',
					'aurabrand' => '<circle cx="10" cy="10" r="3"/><path d="M10 2.5v2M10 15.5v2M2.5 10h2M15.5 10h2"/>',
					'room'  => '<rect x="3" y="4" width="14" height="12" rx="2"/><path d="M6.5 13 10 9.5l3.5 3.5"/>',
					'none'  => '<circle cx="10" cy="10" r="6.5"/><path d="m5.4 14.6 9.2-9.2"/>',
				);
				$mark  = isset( $marks[ $value ] ) ? '<b class="vsfya-hv-mark"><svg viewBox="0 0 20 20">' . $marks[ $value ] . '</svg></b>' : '';
				return '<span class="vsfya-hv vsfya-hv--' . esc_attr( $value ) . '">' . $scene . '</span>' . $mark;
			case 'sub-icon':
				return '<b class="vsfya-sb">' . Devenzi_Video_Render::subscribe_icon( $value ) . '<i></i></b>';
			case 'sub-color':
				return '<b class="vsfya-sb vsfya-sb--' . esc_attr( $value ) . '">' . Devenzi_Video_Render::subscribe_icon( 'youtube' ) . '<i></i></b>';
			case 'nav-style':
				return ( 'glass' === $value ? $scene : '' ) . '<span class="vsfya-na vsfya-na--' . esc_attr( $value ) . '"><b>' . $prev . '</b><b>' . $next . '</b></span>';
			case 'nav-size':
				return '<span class="vsfya-na vsfya-na--ring vsfya-na--' . esc_attr( $value ) . '"><b>' . $prev . '</b><b>' . $next . '</b></span>';
			case 'nav-progress':
				$inner = array(
					'lines' => '<i class="is-on"></i><i></i><i></i>',
					'dots'  => '<i class="is-on"></i><i></i><i></i><i></i>',
					'count' => '<em><strong>2</strong> / 8</em>',
					'bar'   => '<u><i></i></u>',
					'none'  => '<em>–</em>',
				);
				return '<span class="vsfya-np vsfya-np--' . esc_attr( $value ) . '">' . ( isset( $inner[ $value ] ) ? $inner[ $value ] : '' ) . '</span>';
			case 'nav-place':
				return '<span class="vsfya-nm vsfya-nm--' . esc_attr( $value ) . '"><span class="vsfya-nm-cards"><i></i><i></i><i></i></span><span class="vsfya-nm-bar"><b></b><u></u><b></b></span></span>';
		}
		return '';
	}

	/**
	 * Copy button for a text.
	 *
	 * @param string $text  Text to copy.
	 * @param string $label Button label.
	 * @param string $extra Extra classes.
	 */
	public static function copy_button( $text, $label, $extra = '' ) {
		printf(
			'<button type="button" class="vsfya-btn vsfya-btn--sm %1$s" data-vsfy-copy="%2$s">%3$s<span>%4$s</span></button>',
			esc_attr( $extra ),
			esc_attr( $text ),
			self::icon( 'copy' ), // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static SVG markup.
			esc_html( $label )
		);
	}

	/**
	 * Shortcode of a gallery.
	 *
	 * @param string $slug Gallery slug.
	 * @return string
	 */
	private static function shortcode( $slug ) {
		return '[devenzi_video gallery="' . $slug . '"]';
	}

	/**
	 * Human readable source.
	 *
	 * @param array $g Gallery.
	 * @return string
	 */
	private static function source_label( array $g ) {
		$singles = 'manual' === $g['source'] ? 0 : count( Devenzi_Video_Sources::single_ids( $g ) );
		if ( $singles ) {
			$g['videos'] = array();
			/* translators: 1: the source, e.g. "Channel · Blender", 2: number of videos added one by one. */
			return sprintf( _n( '%1$s + %2$d single video', '%1$s + %2$d single videos', $singles, 'screenroom' ), self::source_label( $g ), $singles );
		}
		switch ( $g['source'] ) {
			case 'playlist':
				$key   = Devenzi_Video_Sources::feed_key( $g );
				$title = $key ? Devenzi_Video_Feed::title( $key ) : '';
				return $title ? sprintf( '%1$s · %2$s', __( 'Playlist', 'screenroom' ), $title ) : __( 'Playlist', 'screenroom' );
			case 'manual':
				/* translators: %d: number of videos. */
				return sprintf( _n( 'Own selection · %d video', 'Own selection · %d videos', count( $g['videos'] ), 'screenroom' ), count( $g['videos'] ) );
			case 'channel':
				return sprintf( '%1$s · %2$s', __( 'Channel', 'screenroom' ), self::channel_name( $g ) );
			default:
				$label = (string) apply_filters( 'devenzi_video_admin_source_label', $g['source'], $g );
				$pro   = self::pro_sources();
				return $label === $g['source'] && isset( $pro[ $label ] ) ? $pro[ $label ][1] : $label;
		}
	}

	/**
	 * Name of a gallery's channel as YouTube shows it; what was typed in until its feed was read.
	 *
	 * @param array $g Gallery.
	 * @return string
	 */
	private static function channel_name( array $g ) {
		$key   = Devenzi_Video_Sources::feed_key( $g );
		$title = $key ? Devenzi_Video_Feed::title( $key ) : '';
		return '' !== $title ? $title : trim( $g['channel_input'] );
	}

	/**
	 * Returns [ icon, type, detail ] describing a gallery's source for its card.
	 *
	 * @param array $g Gallery.
	 * @return array
	 */
	private static function source_parts( array $g ) {
		switch ( $g['source'] ) {
			case 'channel':
				return array( 'user', __( 'Channel', 'screenroom' ), self::channel_name( $g ) );
			case 'playlist':
				$key = Devenzi_Video_Sources::feed_key( $g );
				return array( 'list', __( 'Playlist', 'screenroom' ), $key ? (string) Devenzi_Video_Feed::title( $key ) : '' );
			case 'manual':
				return array( 'star', __( 'Own selection', 'screenroom' ), '' );
			default:
				if ( self::locked_source( $g ) ) {
					// Locked Pro source: label with a Pro tag; Pro may still supply the detail.
					$pro    = self::pro_sources()[ $g['source'] ];
					$detail = (string) apply_filters( 'devenzi_video_admin_source_label', '', $g );
					return array( $pro[0], $pro[1] . ' · Pro', $detail );
				}
				return array( 'grid', self::source_label( $g ), '' );
		}
	}

	/**
	 * Pro sources as key => [ icon, label, description ], shown locked when Pro is inactive.
	 *
	 * @return array
	 */
	private static function pro_sources() {
		return array(
			'multi' => array( 'grid', __( 'Several channels', 'screenroom' ), __( 'Mixed by date, newest first', 'screenroom' ) ),
			'smart' => array( 'sparkle', __( 'Smart gallery', 'screenroom' ), __( 'Fills itself from your videos', 'screenroom' ) ),
			'tabs'  => array( 'list', __( 'Tabs', 'screenroom' ), __( 'Several galleries side by side', 'screenroom' ) ),
		);
	}

	/**
	 * Pro layouts as key => [ label, description ], shown locked when Pro is inactive.
	 *
	 * @return array
	 */
	private static function pro_layouts() {
		return array(
			'coverflow'    => array( __( 'Coverflow', 'screenroom' ) . ' · Pro', __( 'Center video large, the others tilted in 3D', 'screenroom' ) ),
			'spotlight'    => array( __( 'Spotlight', 'screenroom' ) . ' · Pro', __( 'A dark cinema section: one video large, its colors glowing behind, the others as a film strip', 'screenroom' ) ),
			'bento'        => array( __( 'Bento', 'screenroom' ) . ' · Pro', __( 'Large and small tiles mixed – for a start page', 'screenroom' ) ),
			'stories'      => array( __( 'Stories', 'screenroom' ) . ' · Pro', __( 'Round pictures, a tap plays them upright and full screen', 'screenroom' ) ),
			'testimonials' => array( __( 'Testimonial wall', 'screenroom' ) . ' · Pro', __( 'Each video with a quote, a name and stars', 'screenroom' ) ),
		);
	}

	/**
	 * Studio source tiles as key => [ icon, label, description ].
	 *
	 * @return array
	 */
	private static function source_tiles() {
		$sources = array(
			'channel'  => array( 'user', __( 'Channel', 'screenroom' ), __( 'Always the newest videos', 'screenroom' ) ),
			'playlist' => array( 'list', __( 'Playlist', 'screenroom' ), __( 'Any playlist, also from others', 'screenroom' ) ),
			'manual'   => array( 'star', __( 'Own selection', 'screenroom' ), __( 'Your favorite videos', 'screenroom' ) ),
		);

		/**
		 * Filters the studio source tiles.
		 *
		 * @param array $sources Tiles.
		 */
		return self::mark_pro( (array) apply_filters( 'devenzi_video_admin_sources', $sources ), array_keys( $sources ), 1 );
	}

	/**
	 * Whether the gallery uses a Pro source that is currently unavailable.
	 *
	 * @param array $g Gallery.
	 * @return bool
	 */
	private static function locked_source( array $g ) {
		return isset( self::pro_sources()[ $g['source'] ] ) && ! isset( self::source_tiles()[ $g['source'] ] );
	}

	/**
	 * Studio layouts for a gallery, plus its Pro layout as locked when Pro is inactive.
	 *
	 * @param array $g Gallery.
	 * @return array [ layouts, locked layout key or '' ].
	 */
	private static function gallery_layouts( array $g ) {
		$layouts = self::admin_layouts();
		$pro     = self::pro_layouts();
		if ( isset( $layouts[ $g['layout'] ] ) || ! isset( $pro[ $g['layout'] ] ) ) {
			return array( $layouts, '' );
		}
		$layouts[ $g['layout'] ] = $pro[ $g['layout'] ];
		return array( $layouts, $g['layout'] );
	}

	/**
	 * Renders the note under a locked Pro choice.
	 *
	 * @param string $what  'source' or 'layout'.
	 * @param bool   $shown Whether the site still renders the Pro version (expired licence) instead of the fallback.
	 */
	private static function the_locked_note( $what, $shown ) {
		if ( 'source' === $what ) {
			$text = $shown
				? __( 'A Pro source: your site keeps showing this gallery as built. To change it, renew Pro – or pick a free source.', 'screenroom' )
				: __( 'A Pro source: your site now shows the free version – the videos of its first source. Pick a free source, or get Pro and it is back as it was.', 'screenroom' );
		} else {
			$text = $shown
				? __( 'A Pro layout: your site keeps showing it as built. To change it, renew Pro – or pick a free layout.', 'screenroom' )
				: __( 'A Pro layout: your site shows it as a slider for now. Pick a free layout, or get Pro and it is back as it was.', 'screenroom' );
		}
		?>
		<p class="vsfya-locked"><?php self::the_icon( 'lock' ); ?><span><?php echo esc_html( $text ); ?> <a href="<?php echo esc_url( self::pro_url() ); ?>" target="_blank" rel="noopener"><?php echo $shown ? esc_html__( 'Renew Pro', 'screenroom' ) : esc_html__( 'Get Pro', 'screenroom' ); ?></a></span></p>
		<?php
	}

	/**
	 * Icon for a layout.
	 *
	 * @param string $layout Layout slug.
	 * @return string
	 */
	private static function layout_icon( $layout ) {
		$icons = array(
			'slider'    => 'slider',
			'playlist'  => 'list',
			'grid'      => 'grid',
			'shorts'    => 'phone',
			'list'      => 'list',
			'single'    => 'play',
			'coverflow'    => 'coverflow',
			'spotlight'    => 'sun',
			'bento'        => 'plgrid',
			'stories'      => 'image',
			'testimonials' => 'chat',
			'custom'       => 'sparkle',
		);
		return isset( $icons[ $layout ] ) ? $icons[ $layout ] : 'slides';
	}

	/**
	 * Sources that use the count, filter and "hide videos" fields.
	 *
	 * @return string Space-separated source keys (for data-vsfy-panel).
	 */
	private static function feed_like_sources() {
		return implode( ' ', (array) apply_filters( 'devenzi_video_admin_feed_sources', array( 'channel', 'playlist' ) ) );
	}

	/**
	 * Maximum video count in the editor; feeds hold 15 entries unless an extension adds more.
	 *
	 * @return int
	 */
	private static function editor_max_count() {
		return (int) apply_filters( 'devenzi_video_editor_max_count', Devenzi_Video_Feed::MAX_ITEMS );
	}

	/**
	 * Layouts offered in the editor.
	 *
	 * @return array
	 */
	private static function admin_layouts() {
		return (array) apply_filters( 'devenzi_video_admin_layouts', self::layout_labels() );
	}

	/**
	 * Layout names for selects, e.g. in page builders.
	 *
	 * @return array Slug => name.
	 */
	public static function layout_names() {
		$out = array();
		foreach ( self::admin_layouts() as $slug => $label ) {
			$out[ $slug ] = is_array( $label ) ? (string) reset( $label ) : (string) $label;
		}
		return $out;
	}

	/**
	 * Labels for channel content types.
	 *
	 * @return array
	 */
	private static function content_labels() {
		return array(
			'videos' => __( 'Videos', 'screenroom' ),
			'shorts' => __( 'Shorts', 'screenroom' ),
			'all'    => __( 'Both', 'screenroom' ),
		);
	}

	/**
	 * Built-in layouts as slug => [ label, description ].
	 *
	 * @return array
	 */
	private static function layout_labels() {
		return array(
			'slider'   => array( __( 'Slider', 'screenroom' ), __( 'Swipe through, ideal for many videos', 'screenroom' ) ),
			'playlist' => array( __( 'Player with playlist', 'screenroom' ), __( 'Like a small media center', 'screenroom' ) ),
			'grid'     => array( __( 'Grid', 'screenroom' ), __( 'Clear overview with a large lead video', 'screenroom' ) ),
			'shorts'   => array( __( 'Shorts wall', 'screenroom' ), __( 'Upright videos side by side, swipeable on phones', 'screenroom' ) ),
			'list'     => array( __( 'Compact list', 'screenroom' ), __( 'Title, date and a small picture – for long archives', 'screenroom' ) ),
			'single'   => array( __( 'Single video', 'screenroom' ), __( 'One video, big and bold', 'screenroom' ) ),
		);
	}
}
