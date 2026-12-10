<?php
/**
 * The toolbox of Screenroom for the Devenzi Helfer (helfer/): places, settings, knowledge and
 * likely causes ("diagnose") the helper panel answers from – without AI, nothing leaves the site.
 * Needs WordPress 6.9 (abilities); below that the helper stays off and the plugin works as before.
 *
 * Knowledge comes from the help tab (guides and questions), so both say the same.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Screenroom's entries for the helper.
 */
class Devenzi_Video_Helfer {

	/** Name of the studio for the helper (it has no admin screen of its own). */
	const STUDIO = 'screenroom-studio';

	/** Layouts with an image format of their own: the Shorts wall 9:16, player, list and single video 16:9. */
	const FESTES_FORMAT = array( 'shorts', 'playlist', 'single', 'list' );

	/**
	 * Hooks.
	 */
	public static function init() {
		add_action( 'devenzi_helfer_register', array( __CLASS__, 'register' ) );
		add_filter( 'devenzi_helfer_seiten', array( __CLASS__, 'seiten' ) );
		add_filter( 'devenzi_helfer_figur', array( __CLASS__, 'figur' ), 10, 2 );
		add_filter( 'devenzi_helfer_figur_knopf', array( __CLASS__, 'figur_knopf' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'kontext' ), 20 );
		add_action( 'devenzi_video_studio_enqueue', array( __CLASS__, 'studio' ) );
	}

	/**
	 * The panel shows on the plugin's admin page.
	 *
	 * @param string[] $seiten Screen IDs.
	 * @return string[]
	 */
	public static function seiten( $seiten ) {
		$seiten[] = 'toplevel_page_' . Devenzi_Video_Admin::PAGE;
		return $seiten;
	}

	/**
	 * The video window of the overview is the helper's face on Screenroom's pages.
	 *
	 * @param string $url       Address of the face.
	 * @param string $screen_id Screen.
	 * @return string
	 */
	public static function figur( $url, $screen_id ) {
		if ( 'toplevel_page_' . Devenzi_Video_Admin::PAGE === $screen_id || self::STUDIO === $screen_id ) {
			return DEVENZI_VIDEO_URL . 'assets/img/helfer.svg';
		}
		return $url;
	}

	/**
	 * The same face as a light line drawing for the dark round button.
	 *
	 * @param string $url       Address so far.
	 * @param string $screen_id Screen.
	 * @return string
	 */
	public static function figur_knopf( $url, $screen_id ) {
		if ( 'toplevel_page_' . Devenzi_Video_Admin::PAGE === $screen_id || self::STUDIO === $screen_id ) {
			return DEVENZI_VIDEO_URL . 'assets/img/helfer-knopf.svg';
		}
		return $url;
	}

	/**
	 * The studio prints its own document: the panel is enqueued here, with the state of the site.
	 */
	public static function studio() {
		if ( ! class_exists( '\Devenzi\Helfer\Panel' ) || ! method_exists( '\Devenzi\Helfer\Panel', 'laden_fuer' ) ) {
			return;
		}
		\Devenzi\Helfer\Panel::laden_fuer( self::STUDIO );
		self::kontext();
	}

	/**
	 * What the likely causes are checked against: plain values of the site, no content. The studio
	 * adds the open gallery's state (studio.js); a key a page does not report stays unknown.
	 */
	public static function kontext() {
		if ( ! class_exists( '\Devenzi\Helfer\Panel' ) || ! wp_script_is( \Devenzi\Helfer\Panel::HANDLE, 'enqueued' ) ) {
			return;
		}
		$general = Devenzi_Video_Settings::general();
		$privacy = Devenzi_Video_Settings::privacy();
		$k       = array(
			'pro'            => defined( 'DEVENZI_VIDEO_PRO_DIR' ),
			'api_schluessel' => '' !== (string) get_option( 'devenzi_video_pro_api_key', '' ),
			'cache_seite'    => defined( 'WP_CACHE' ) && WP_CACHE,
			'zustimmung'     => (string) $privacy['consent'],
			'banner_folgen'  => ! empty( $privacy['consent_banner'] ) && '' !== Devenzi_Video_Settings::cookie_banner(),
			'bilder_laden'   => ! empty( $privacy['local_thumbs'] ) && (bool) wp_next_scheduled( Devenzi_Video_Plugin::CRON_THUMB ),
			'papierkorb'     => (bool) get_option( Devenzi_Video_Settings::OPT_TRASH, array() ),
			'eigene_stile'   => false,
		);
		foreach ( Devenzi_Video_Settings::galleries() as $g ) {
			if ( ! empty( $g['look_own'] ) ) {
				$k['eigene_stile'] = true;
				break;
			}
		}
		// Only what is known already: the check of the referrer rule itself is a request of its own.
		$referrer = get_transient( 'devenzi_video_referrer' );
		if ( false !== $referrer ) {
			$k['referrer_streng'] = '' !== (string) $referrer;
		}
		$last = (int) get_option( 'devenzi_video_last_refresh', 0 );
		if ( $last ) {
			$takt                    = array(
				'hourly'     => HOUR_IN_SECONDS,
				'twicedaily' => 12 * HOUR_IN_SECONDS,
				'daily'      => DAY_IN_SECONDS,
			);
			$every                   = isset( $takt[ $general['refresh'] ] ) ? $takt[ $general['refresh'] ] : HOUR_IN_SECONDS;
			$k['aktualisierung_alt'] = time() - $last > 2 * $every + 15 * MINUTE_IN_SECONDS;
		}
		wp_add_inline_script(
			\Devenzi\Helfer\Panel::HANDLE,
			'window.devenzi_helfer_kontext = window.devenzi_helfer_kontext || {}; window.devenzi_helfer_kontext.screenroom = Object.assign( window.devenzi_helfer_kontext.screenroom || {}, ' . wp_json_encode( $k ) . ' );',
			'before'
		);
	}

	/**
	 * Fills the toolbox.
	 *
	 * @param \Devenzi\Helfer\Kasten $k Toolbox.
	 */
	public static function register( $k ) {
		$k->plugin(
			'screenroom',
			'Screenroom',
			array(
				'version'   => DEVENZI_VIDEO_VERSION,
				'beispiele' => DEVENZI_VIDEO_DIR . 'assets/helfer',
			)
		);
		self::orte( $k );
		self::einstellungen( $k );
		self::wissen( $k );
		self::diagnosen( $k );
	}

	/**
	 * Who may edit galleries (administrators, or editors too when the setting says so).
	 *
	 * @return bool
	 */
	public static function darf_galerien() {
		return current_user_can( Devenzi_Video_Admin::cap() );
	}

	/**
	 * The gallery edited last: the studio of the helper opens it (or a new one).
	 *
	 * @return string
	 */
	private static function letzte() {
		$last = '';
		$when = -1;
		foreach ( Devenzi_Video_Settings::galleries() as $slug => $g ) {
			$m = isset( $g['modified'] ) ? (int) $g['modified'] : 0;
			if ( $m > $when ) {
				$when = $m;
				$last = (string) $slug;
			}
		}
		return $last;
	}

	/* ---------- Places ---------- */

	/**
	 * Tabs of the admin page and the parts of the studio.
	 *
	 * @param \Devenzi\Helfer\Kasten $k Toolbox.
	 */
	private static function orte( $k ) {
		$galerien = array( __CLASS__, 'darf_galerien' );
		$admin    = Devenzi_Video_Admin::CAP;
		$ort      = static function ( $id, $title, $url, $cap, $de, $en, $more = array() ) use ( $k ) {
			$k->ort(
				$id,
				$more + array(
					'title'    => $title,
					'url'      => $url,
					'cap'      => $cap,
					'synonyms' => array(
						'de' => $de,
						'en' => $en,
					),
				)
			);
		};
		$tab = static function ( $tab ) {
			return Devenzi_Video_Admin::url( $tab );
		};

		$ort( 'uebersicht', __( 'Overview', 'screenroom' ), $tab( 'overview' ), $galerien, array( 'Übersicht', 'Start', 'Dashboard', 'Startseite des Plugins' ), array( 'overview', 'start', 'dashboard' ) );
		$ort( 'galerien', __( 'Galleries', 'screenroom' ), $tab( 'galleries' ), $galerien, array( 'Galerie', 'Galerien', 'meine Galerien', 'Slider', 'alle Galerien' ), array( 'gallery', 'galleries', 'my galleries', 'sliders' ), array( 'beliebt' => true ) );
		$ort( 'galerien.papierkorb', __( 'Recently deleted', 'screenroom' ), '', $galerien, array( 'gelöscht', 'Papierkorb', 'wiederherstellen', 'gelöschte Galerie' ), array( 'deleted', 'trash', 'restore', 'deleted gallery' ), array( 'eltern' => 'galerien' ) );
		$ort( 'galerie-neu', __( 'New gallery', 'screenroom' ), Devenzi_Video_Admin::studio_url(), $galerien, array( 'neue Galerie', 'Galerie anlegen', 'Galerie erstellen', 'neuer Slider' ), array( 'new gallery', 'create gallery', 'add gallery', 'new slider' ), array( 'beliebt' => true ) );
		$ort( 'studio', __( 'Studio', 'screenroom' ), Devenzi_Video_Admin::studio_url( self::letzte() ), $galerien, array( 'Studio', 'Editor', 'Galerie bearbeiten', 'gestalten' ), array( 'studio', 'editor', 'edit gallery', 'design gallery' ) );
		$studio = array( 'eltern' => 'studio' );
		$ort( 'studio.quelle', __( 'Source', 'screenroom' ), '', $galerien, array( 'Quelle', 'Playlist eintragen', 'Quelle wechseln', 'Adresse einfügen' ), array( 'source', 'enter playlist', 'change source', 'paste address' ), $studio );
		$ort( 'studio.auswahl', __( 'Own selection', 'screenroom' ), '', $galerien, array( 'eigene Auswahl', 'Videos auswählen', 'einzelne Videos', 'Video-Links' ), array( 'own selection', 'pick videos', 'single videos', 'video links' ), $studio );
		$ort( 'studio.filter', __( 'Filter', 'screenroom' ), '', $galerien, array( 'Filter', 'Video ausblenden', 'Wörter', 'nur bestimmte Videos' ), array( 'filter', 'hide video', 'words', 'only some videos' ), $studio );
		$ort( 'studio.layout', __( 'Layout', 'screenroom' ), '', $galerien, array( 'Layout', 'Anordnung', 'Raster', 'Grid', 'Slider', 'Player' ), array( 'layout', 'arrangement', 'grid', 'slider', 'player' ), $studio );
		$ort( 'studio.style', __( 'Style and colors', 'screenroom' ), '', $galerien, array( 'Stil', 'Farben', 'Farbe', 'Schnellstil', 'Textfarbe' ), array( 'style', 'colors', 'colour', 'quick style', 'text color' ), $studio );
		$ort( 'studio.cards', __( 'Cards', 'screenroom' ), '', $galerien, array( 'Karten', 'Format', 'Ecken', 'Größe', 'Hover', 'Bildformat' ), array( 'cards', 'format', 'corners', 'size', 'hover', 'image format' ), $studio );
		$ort( 'studio.play', __( 'Play button', 'screenroom' ), '', $galerien, array( 'Play-Knopf', 'Abspielknopf', 'Play-Button' ), array( 'play button', 'play icon' ), $studio );
		$ort( 'studio.shown', __( 'What is shown', 'screenroom' ), '', $galerien, array( 'Titel', 'Datum', 'Aufrufe', 'Beschreibung', 'Badge', 'Neu-Badge' ), array( 'title', 'date', 'views', 'description', 'badge' ), $studio );
		$ort( 'studio.playback', __( 'On click', 'screenroom' ), '', $galerien, array( 'Klick', 'Lightbox', 'Abspielen', 'Autoplay', 'Untertitel', 'stumm' ), array( 'click', 'lightbox', 'playback', 'autoplay', 'captions', 'muted' ), $studio );
		$ort( 'studio.extras', __( 'Extras', 'screenroom' ), '', $galerien, array( 'Extras', 'Abonnieren', 'Abo-Knopf' ), array( 'extras', 'subscribe', 'subscribe button' ), $studio );
		$ort( 'studio.einbinden', __( 'Add to a page', 'screenroom' ), '', $galerien, array( 'einbinden', 'Shortcode', 'auf die Seite', 'einfügen', 'Block' ), array( 'embed', 'shortcode', 'add to page', 'insert', 'block' ), $studio );
		$ort( 'studio.modus', __( 'Try it', 'screenroom' ), '', $galerien, array( 'ausprobieren', 'testen', 'Vorschau', 'wie auf der Seite' ), array( 'try it', 'test', 'preview', 'like on the site' ), $studio );
		$ort( 'videos', __( 'Videos', 'screenroom' ), $tab( 'videos' ), $galerien, array( 'Videos', 'Videobibliothek', 'alle Videos' ), array( 'videos', 'video library', 'all videos' ) );
		$ort( 'design', __( 'Design', 'screenroom' ), $tab( 'appearance' ), $admin, array( 'Design', 'Aussehen', 'gemeinsamer Stil', 'Farben für alle' ), array( 'design', 'appearance', 'shared style', 'colors for all' ) );
		$ort( 'datenschutz', __( 'Privacy', 'screenroom' ), $tab( 'privacy' ), $admin, array( 'Datenschutz', 'DSGVO', 'Cookies', 'Einwilligung' ), array( 'privacy', 'gdpr', 'cookies', 'consent' ) );
		$ort( 'datenschutz.klick', __( 'Before a video plays', 'screenroom' ), '', $admin, array( 'Zustimmung', 'erst fragen', 'Cookie-Banner', 'Vorschaubilder' ), array( 'consent', 'ask first', 'cookie banner', 'thumbnails' ), array( 'eltern' => 'datenschutz' ) );
		$ort( 'datenschutz.text', __( 'Text for your privacy policy', 'screenroom' ), '', $admin, array( 'Datenschutzerklärung', 'Text für die Datenschutzerklärung' ), array( 'privacy policy', 'policy text' ), array( 'eltern' => 'datenschutz' ) );
		$ort( 'einstellungen', __( 'Settings', 'screenroom' ), $tab( 'settings' ), $admin, array( 'Einstellungen', 'Optionen' ), array( 'settings', 'options' ) );
		$ort( 'einstellungen.aktualisierung', __( 'Updates from YouTube', 'screenroom' ), '', $admin, array( 'Aktualisierung', 'jetzt aktualisieren', 'neu laden', 'wie oft' ), array( 'updates', 'refresh now', 'reload', 'how often' ), array( 'eltern' => 'einstellungen' ) );
		$ort( 'einstellungen.rechte', __( 'Who may edit galleries', 'screenroom' ), '', $admin, array( 'Rechte', 'Redakteure', 'wer darf' ), array( 'rights', 'editors', 'who may' ), array( 'eltern' => 'einstellungen' ) );
		$ort( 'einstellungen.entfernen', __( 'When the plugin is deleted', 'screenroom' ), '', $admin, array( 'Deinstallieren', 'Plugin löschen', 'Daten entfernen' ), array( 'uninstall', 'delete plugin', 'remove data' ), array( 'eltern' => 'einstellungen' ) );
		$ort( 'umzug', __( 'Move in from another plugin', 'screenroom' ), Devenzi_Video_Admin::url( 'settings' ) . '#vsfya-set-import', $admin, array( 'Umzug', 'importieren', 'anderes Plugin', 'wechseln', 'Import' ), array( 'move', 'import', 'other plugin', 'switch', 'migrate' ) );
		$ort( 'hilfe', __( 'Help & status', 'screenroom' ), $tab( 'help' ), $galerien, array( 'Hilfe', 'Anleitung', 'Support' ), array( 'help', 'guide', 'support' ) );
		$ort( 'hilfe.status', __( 'Status', 'screenroom' ), '', $galerien, array( 'Status', 'Diagnose', 'Zustand', 'Fehler der Quellen' ), array( 'status', 'diagnostics', 'source errors' ), array( 'eltern' => 'hilfe' ) );
		$ort( 'hilfe.fragen', __( 'Frequently asked questions', 'screenroom' ), '', $galerien, array( 'Fragen', 'FAQ', 'häufige Fragen' ), array( 'faq', 'questions' ), array( 'eltern' => 'hilfe' ) );
		$ort( 'pro', __( 'Pro', 'screenroom' ), $tab( 'pro' ), $admin, array( 'Pro', 'Pro-Version', 'Lizenz', 'kaufen', 'Upgrade' ), array( 'pro', 'pro version', 'license', 'buy', 'upgrade' ) );
	}

	/* ---------- Settings ---------- */

	/**
	 * Site settings the helper may show and change (administrators only).
	 *
	 * @param \Devenzi\Helfer\Kasten $k Toolbox.
	 */
	private static function einstellungen( $k ) {
		$enum = static function ( $labels ) {
			return array(
				'type'   => 'string',
				'enum'   => array_map( 'strval', array_keys( $labels ) ),
				'labels' => $labels,
			);
		};
		$allgemein = static function ( $id, $key, $title, $text, $ort, $schema, $de, $en, $more = array() ) use ( $k ) {
			$type = $schema['type'];
			$k->einstellung(
				$id,
				$more + array(
					'title'      => $title,
					'erklaerung' => $text,
					'ort'        => $ort,
					'schema'     => $schema,
					'feld'       => $key,
					'cap'        => Devenzi_Video_Admin::CAP,
					'synonyms'   => array(
						'de' => $de,
						'en' => $en,
					),
					'read'       => static function () use ( $key, $type ) {
						$v = Devenzi_Video_Settings::general()[ $key ];
						return 'boolean' === $type ? (bool) $v : (string) $v;
					},
					'save'       => static function ( $v ) use ( $key, $type ) {
						$all         = Devenzi_Video_Settings::general();
						$all[ $key ] = 'boolean' === $type ? ( $v ? 1 : 0 ) : (string) $v;
						update_option( Devenzi_Video_Settings::OPT_GENERAL, Devenzi_Video_Settings::sanitize_general( $all ) );
					},
				)
			);
		};
		$schutz = static function ( $id, $key, $title, $text, $schema, $de, $en, $more = array() ) use ( $k ) {
			$type = $schema['type'];
			$k->einstellung(
				$id,
				$more + array(
					'title'      => $title,
					'erklaerung' => $text,
					'ort'        => 'datenschutz.klick',
					'schema'     => $schema,
					'feld'       => $key,
					'cap'        => Devenzi_Video_Admin::CAP,
					'synonyms'   => array(
						'de' => $de,
						'en' => $en,
					),
					'read'       => static function () use ( $key, $type ) {
						$v = Devenzi_Video_Settings::privacy()[ $key ];
						return 'boolean' === $type ? (bool) $v : (string) $v;
					},
					'save'       => static function ( $v ) use ( $key, $type ) {
						$all         = Devenzi_Video_Settings::privacy();
						$all[ $key ] = 'boolean' === $type ? ( $v ? 1 : 0 ) : (string) $v;
						update_option( Devenzi_Video_Settings::OPT_PRIVACY, Devenzi_Video_Settings::sanitize_privacy( $all ) );
					},
				)
			);
		};
		// Who may edit, consent and data loss have consequences: the helper asks before it changes them.
		$heikel = array( 'sensibel' => true );

		$allgemein(
			'aktualisierung',
			'refresh',
			__( 'Updates from YouTube', 'screenroom' ),
			__( 'New videos of a channel or playlist appear in the galleries by then at the latest.', 'screenroom' ),
			'einstellungen.aktualisierung',
			$enum(
				array(
					'hourly'     => __( 'Every hour', 'screenroom' ),
					'twicedaily' => __( 'Twice a day', 'screenroom' ),
					'daily'      => __( 'Once a day', 'screenroom' ),
				)
			),
			array( 'Aktualisierung', 'wie oft aktualisieren', 'stündlich', 'täglich', 'Abstand' ),
			array( 'refresh interval', 'how often', 'hourly', 'daily' )
		);
		$allgemein(
			'bearbeiter',
			'editors',
			__( 'Who may edit galleries', 'screenroom' ),
			__( 'Design, privacy and these settings stay with administrators.', 'screenroom' ),
			'einstellungen.rechte',
			$enum(
				array(
					'0' => __( 'Administrators', 'screenroom' ),
					'1' => __( 'Administrators and editors', 'screenroom' ),
				)
			),
			array( 'Redakteure', 'Redakteure dürfen bearbeiten', 'wer darf Galerien bearbeiten', 'Rechte' ),
			array( 'editors', 'editors may edit', 'who may edit galleries', 'rights' ),
			$heikel
		);
		$allgemein(
			'entfernen',
			'remove',
			__( 'Remove all galleries and settings', 'screenroom' ),
			__( 'Off: deleting the plugin keeps your galleries and settings – for example to switch to Pro. On: deleting it removes the galleries, all settings, the statistics and the stored thumbnails for good.', 'screenroom' ),
			'einstellungen.entfernen',
			array( 'type' => 'boolean' ),
			array( 'Daten beim Löschen entfernen', 'beim Deinstallieren alles löschen', 'Daten behalten' ),
			array( 'remove data on delete', 'delete everything on uninstall', 'keep data' ),
			$heikel
		);
		$schutz(
			'vorschaubilder',
			'local_thumbs',
			__( 'Serve thumbnails from this website (recommended)', 'screenroom' ),
			__( 'No connection to Google before the click.', 'screenroom' ),
			array( 'type' => 'boolean' ),
			array( 'Vorschaubilder', 'Thumbnails', 'Bilder vom eigenen Server', 'lokale Vorschaubilder' ),
			array( 'thumbnails', 'local thumbnails', 'images from own server' )
		);
		$schutz(
			'zustimmung',
			'consent',
			__( 'Before a video plays', 'screenroom' ),
			__( 'Under “Privacy” you choose whether a click plays right away, asks first or follows your cookie banner.', 'screenroom' ),
			$enum(
				array(
					'off' => __( 'Play right away', 'screenroom' ),
					'ask' => __( 'Ask first', 'screenroom' ),
				)
			),
			array( 'Zustimmung', 'erst fragen', 'Einwilligung', 'sofort abspielen', 'Zwei-Klick' ),
			array( 'consent', 'ask first', 'play right away', 'two click' ),
			$heikel
		);
		$schutz(
			'cookie-banner',
			'consent_banner',
			__( 'Follow the cookie banner', 'screenroom' ),
			__( 'Works with Borlabs Cookie, Complianz, Real Cookie Banner, CookieYes, Cookiebot, Usercentrics and Klaro.', 'screenroom' ),
			array( 'type' => 'boolean' ),
			array( 'Cookie-Banner', 'Borlabs', 'Complianz', 'Cookiebot', 'Banner folgen' ),
			array( 'cookie banner', 'borlabs', 'complianz', 'cookiebot', 'follow banner' ),
			$heikel
		);
	}

	/* ---------- Knowledge ---------- */

	/**
	 * The guides and questions of the help tab.
	 *
	 * @param \Devenzi\Helfer\Kasten $k Toolbox.
	 */
	private static function wissen( $k ) {
		$galerien = array( __CLASS__, 'darf_galerien' );
		$extra    = array(
			// Guides: places to show, words.
			'first'    => array( array( 'galerie-neu', 'studio' ), array( 'erste Galerie', 'wie fange ich an', 'Galerie erstellen', 'loslegen' ), array( 'first gallery', 'getting started', 'how to start' ) ),
			'sources'  => array( array( 'studio.quelle' ), array( 'Kanal-ID', 'Kanal ID finden', 'Kanal-ID finden', 'Kanal', 'UC', 'Playlist-Adresse', 'welche Quelle' ), array( 'channel id', 'find channel id', 'channel', 'playlist address', 'which source' ) ),
			'layout'   => array( array( 'studio.layout' ), array( 'Layout wählen', 'Layout ändern', 'Anordnung ändern' ), array( 'choose layout', 'change layout' ) ),
			'style'    => array( array( 'design', 'studio.style' ), array( 'Farben ändern', 'Stil ändern', 'eigener Stil', 'gemeinsamer Stil' ), array( 'change colors', 'change style', 'own style', 'shared style' ) ),
			'embed'    => array( array( 'studio.einbinden' ), array( 'auf die Seite bringen', 'einbinden', 'Elementor', 'Divi', 'Shortcode einfügen' ), array( 'put on page', 'embed', 'elementor', 'divi', 'insert shortcode' ) ),
			'filter'   => array( array( 'studio.filter' ), array( 'nur bestimmte Videos', 'Videos filtern', 'Video ausblenden', 'Wörter filtern' ), array( 'only some videos', 'filter videos', 'hide video' ) ),
			'privacy'  => array( array( 'datenschutz' ), array( 'Datenschutz', 'Cookie-Banner', 'DSGVO' ), array( 'privacy', 'cookie banner', 'gdpr' ) ),
			'trouble'  => array( array( 'hilfe.status' ), array( 'funktioniert nicht', 'Problem', 'geht nicht', 'leere Galerie' ), array( 'does not work', 'problem', 'empty gallery' ) ),
			// Questions.
			'embed_q'  => array( array( 'studio.einbinden' ), array( 'Galerie auf die Seite', 'wie einbinden', 'Block' ), array( 'gallery on page', 'how to embed', 'block' ) ),
			'apikey'   => array( array(), array( 'API-Schlüssel', 'API Key', 'Google-Konto' ), array( 'api key', 'google account' ) ),
			'fifteen'  => array( array( 'studio.auswahl' ), array( 'nur 15 Videos', 'mehr Videos', 'ältere Videos', 'alle Videos zeigen' ), array( 'only 15 videos', 'more videos', 'older videos', 'show all videos' ) ),
			'newvideo' => array( array( 'einstellungen.aktualisierung' ), array( 'neues Video fehlt', 'neues Video', 'Video erscheint nicht', 'aktualisiert nicht' ), array( 'new video missing', 'new video', 'video does not appear', 'not updating' ) ),
			'shorts'   => array( array( 'studio.quelle' ), array( 'Shorts', 'nur Shorts', 'Hochformat', '9:16' ), array( 'shorts', 'only shorts', 'vertical', '9:16' ) ),
			'views'    => array( array(), array( 'Aufrufe zählen', 'zählt YouTube', 'Views' ), array( 'views count', 'does youtube count' ) ),
			'error153' => array( array( 'hilfe.status' ), array( 'Error 153', 'Fehler 153', '153', 'Video spielt nicht', 'Referrer' ), array( 'error 153', '153', 'video does not play', 'referrer' ) ),
			'hide'     => array( array( 'studio.filter' ), array( 'Video ausblenden', 'einzelne Videos verstecken' ), array( 'hide video', 'hide single videos' ) ),
			'gdpr'     => array( array( 'datenschutz' ), array( 'DSGVO', 'datenschutzkonform', 'Datenschutz' ), array( 'gdpr', 'privacy compliant' ) ),
			'speed'    => array( array(), array( 'langsam', 'Ladezeit', 'Geschwindigkeit', 'bremst' ), array( 'slow', 'speed', 'loading time', 'performance' ) ),
		);
		$admin_only = array( 'style', 'privacy' );
		foreach ( Devenzi_Video_Admin::guides( true ) as $key => $g ) {
			$x = isset( $extra[ $key ] ) ? $extra[ $key ] : array( array(), array(), array() );
			$k->wissen(
				'anleitung-' . sanitize_key( $key ),
				array(
					'title'    => (string) $g[1],
					'text'     => trim( $g[2] . ' ' . implode( ' ', array_map( 'strval', (array) $g[3] ) ) ),
					'verweise' => $x[0],
					'cap'      => in_array( $key, $admin_only, true ) ? Devenzi_Video_Admin::CAP : $galerien,
					'synonyms' => array(
						'de' => $x[1],
						'en' => $x[2],
					),
				)
			);
		}
		$n = 0;
		foreach ( Devenzi_Video_Admin::faq() as $key => $qa ) {
			++$n;
			$key = is_int( $key ) ? 'pro-' . $n : sanitize_key( $key );
			// A question may share its key with a guide (embed): its own words then carry "_q".
			$x   = isset( $extra[ $key . '_q' ] ) ? $extra[ $key . '_q' ] : ( isset( $extra[ $key ] ) ? $extra[ $key ] : array( array(), array(), array() ) );
			$k->wissen(
				'frage-' . $key,
				array(
					'title'    => (string) $qa[0],
					'text'     => (string) $qa[1],
					'verweise' => $x[0],
					'cap'      => $galerien,
					'synonyms' => array(
						'de' => $x[1],
						'en' => $x[2],
					),
				)
			);
		}
	}

	/* ---------- Likely causes ---------- */

	/**
	 * "I click … and nothing happens": what usually lies behind it, checked against the state the
	 * page reports (kontext() and studio.js). An "aktion" is carried out by the studio itself,
	 * with its own undo.
	 *
	 * @param \Devenzi\Helfer\Kasten $k Toolbox.
	 */
	private static function diagnosen( $k ) {
		$galerien = array( __CLASS__, 'darf_galerien' );
		$d        = static function ( $id, $title, $text, $wenn, $de, $en, $more = array() ) use ( $k, $galerien ) {
			$k->diagnose(
				$id,
				$more + array(
					'title'    => $title,
					'text'     => $text,
					'wenn'     => $wenn,
					'cap'      => $galerien,
					'synonyms' => array(
						'de' => $de,
						'en' => $en,
					),
				)
			);
		};
		$nicht_slider = array( 'playlist', 'grid', 'shorts', 'list', 'single', 'coverflow', 'stories', 'bento', 'spotlight', 'testimonials' );

		$d(
			'format-fest',
			__( 'This layout sets the image format', 'screenroom' ),
			__( 'The Shorts wall always shows 9:16; player, list and single video always show 16:9. The image format under “Cards” only changes the other layouts.', 'screenroom' ),
			array( 'layout' => self::FESTES_FORMAT ),
			array( '16:9 geht nicht', 'Format ändert sich nicht', 'Bildformat wirkt nicht', 'Seitenverhältnis', '16:9', '9:16', '4:3', 'quadratisch' ),
			array( '16:9 does not work', 'format does not change', 'aspect ratio', '16:9', '9:16', 'square' ),
			array(
				'verweise' => array( 'studio.cards', 'studio.layout' ),
				'zeige'    => 'studio.layout',
				'aktion'   => array(
					'label'    => __( 'Switch to the grid', 'screenroom' ),
					'ereignis' => 'layout',
					'wert'     => 'grid',
				),
			)
		);
		$d(
			'vorschau-still',
			__( 'The preview holds still while you design', 'screenroom' ),
			__( 'While you design, a click picks a part and nothing plays; hover effects stay off too. “Try it” shows the gallery as on your site.', 'screenroom' ),
			array( 'modus' => 'design' ),
			array( 'Hover-Effekt sieht man nicht', 'Video spielt nicht im Studio', 'Klick passiert nichts', 'Hover geht nicht', 'Zoom sieht man nicht' ),
			array( 'hover effect not visible', 'video does not play in the studio', 'click does nothing', 'hover does not work' ),
			array(
				'verweise' => array( 'studio.modus', 'studio.cards' ),
				'zeige'    => 'studio.modus',
				'aktion'   => array(
					'label'    => __( 'Try it', 'screenroom' ),
					'ereignis' => 'modus',
					'wert'     => 'preview',
				),
			)
		);
		$d(
			'eigener-stil',
			__( 'A gallery with a style of its own', 'screenroom' ),
			__( 'A gallery with a style of its own does not take changes under Design. Use the shared style again, or change the color here in the studio.', 'screenroom' ),
			array( 'eigener_stil' => true ),
			array( 'Farbe wirkt nicht', 'Design ändert nichts', 'Farbe im Design-Reiter', 'Farbe übernimmt nicht', 'gemeinsamer Stil wirkt nicht' ),
			array( 'color does not apply', 'design changes nothing', 'color not applied', 'shared style does not work' ),
			array(
				'verweise' => array( 'design', 'studio.style', 'anleitung-style' ),
				'zeige'    => 'studio.style',
				'aktion'   => array(
					'label'    => __( 'Use the shared style again', 'screenroom' ),
					'ereignis' => 'stil',
					'wert'     => 'shared',
				),
			)
		);
		$d(
			'eigene-stile',
			__( 'Some galleries have a style of their own', 'screenroom' ),
			__( 'Changes under Design reach only the galleries that use the shared style. A gallery with a style of its own keeps its colors; in the studio, “Use the shared style again” brings it back.', 'screenroom' ),
			array( 'eigene_stile' => true ),
			array( 'Farbe wirkt nicht', 'Design ändert nichts', 'Farbe übernimmt nicht', 'Galerie bleibt gleich' ),
			array( 'color does not apply', 'design changes nothing', 'gallery stays the same' ),
			array( 'verweise' => array( 'design', 'anleitung-style' ) )
		);
		$d(
			'pfeile-kein-slider',
			__( 'Arrows and progress belong to the slider', 'screenroom' ),
			__( 'In the other layouts, arrows and progress have no effect. Choose “Slider” under Layout to use them.', 'screenroom' ),
			array( 'layout' => $nicht_slider ),
			array( 'Pfeile ändern nichts', 'Pfeile fehlen', 'Fortschritt', 'Punkte fehlen', 'keine Pfeile' ),
			array( 'arrows do nothing', 'arrows missing', 'progress', 'dots missing', 'no arrows' ),
			array(
				'zeige'  => 'studio.layout',
				'aktion' => array(
					'label'    => __( 'Switch to the slider', 'screenroom' ),
					'ereignis' => 'layout',
					'wert'     => 'slider',
				),
			)
		);
		$d(
			'kanal-handle',
			__( 'The channel needs its ID', 'screenroom' ),
			__( 'A channel is found by its ID starting with “UC”, not by its @name. Under the field the studio shows how to find it, for other people’s channels too.', 'screenroom' ),
			array(
				'quelle'         => 'channel',
				'kanal_handle'   => true,
				'api_schluessel' => false,
			),
			array( 'Kanal zeigt keine Videos', 'Kanal wird nicht gefunden', '@name', 'Handle', 'Kanal geht nicht' ),
			array( 'channel shows no videos', 'channel not found', '@handle', 'handle', 'channel does not work' ),
			array(
				'verweise' => array( 'anleitung-sources', 'studio.quelle' ),
				'zeige'    => 'studio.quelle',
			)
		);
		$d(
			'kanal-nur-shorts',
			__( 'A channel with only Shorts', 'screenroom' ),
			__( 'When a channel posts only Shorts and the gallery shows regular videos, it stays empty. Show the Shorts too.', 'screenroom' ),
			array(
				'quelle' => 'channel',
				'inhalt' => 'videos',
				'leer'   => true,
			),
			array( 'Kanal zeigt keine Videos', 'keine Videos', 'Galerie leer', 'leere Galerie', 'Shorts fehlen' ),
			array( 'channel shows no videos', 'no videos', 'gallery empty', 'empty gallery', 'shorts missing' ),
			array(
				'verweise' => array( 'frage-shorts', 'anleitung-sources', 'studio.quelle' ),
				'zeige'    => 'studio.quelle',
				'aktion'   => array(
					'label'    => __( 'Show Shorts too', 'screenroom' ),
					'ereignis' => 'inhalt',
					'wert'     => 'all',
				),
			)
		);
		$d(
			'nur-15',
			__( 'YouTube’s feed holds 15 videos', 'screenroom' ),
			__( 'Channels and playlists come from YouTube’s public feed with the 15 newest videos. For older ones, pick them as your own selection. Pro shows up to 200 with your own YouTube API key.', 'screenroom' ),
			array(
				'quelle'         => array( 'channel', 'playlist' ),
				'api_schluessel' => false,
			),
			array( 'nur 15 Videos', 'mehr Videos', 'ältere Videos fehlen', 'nicht alle Videos', 'alle Videos' ),
			array( 'only 15 videos', 'more videos', 'older videos missing', 'not all videos', 'all videos' ),
			array( 'verweise' => array( 'frage-fifteen', 'studio.auswahl' ) )
		);
		$d(
			'aktualisierung-haengt',
			__( 'Late updates from YouTube', 'screenroom' ),
			__( 'When the last update from YouTube is older than it should be, “Refresh now” under Settings updates the lists at once. If this keeps happening, the scheduled tasks of WordPress (WP-Cron) may not run on your site; your host can help.', 'screenroom' ),
			array( 'aktualisierung_alt' => true ),
			array( 'aktualisiert nicht mehr', 'Aktualisierung hängt', 'Galerie veraltet', 'seit Tagen keine neuen Videos' ),
			array( 'stopped updating', 'updates stuck', 'gallery outdated', 'no new videos for days' ),
			array(
				'verweise' => array( 'frage-newvideo', 'einstellungen.aktualisierung' ),
				'zeige'    => 'einstellungen.aktualisierung',
				'cap'      => Devenzi_Video_Admin::CAP,
			)
		);
		$d(
			'seiten-cache',
			__( 'A page cache may still show the old version', 'screenroom' ),
			__( 'With a page cache, a page can show the old version for a while. Screenroom clears the pages with the gallery where it can; if a page still shows the old version, clear the cache in your cache plugin or at your host.', 'screenroom' ),
			array( 'cache_seite' => true ),
			array( 'Änderung kommt nicht an', 'auf der Seite sieht es anders aus', 'Seite zeigt alte Version', 'Cache', 'Änderung nicht sichtbar' ),
			array( 'change does not show', 'looks different on the page', 'page shows old version', 'cache', 'change not visible' )
		);
		$d(
			'referrer-streng',
			__( 'A rule of the site can hold back the YouTube player', 'screenroom' ),
			__( 'When a site sends “Referrer-Policy: no-referrer”, YouTube does not know where its player runs and shows “Error 153”. Set the rule to “strict-origin-when-cross-origin” in your security plugin, or ask your host.', 'screenroom' ),
			array( 'referrer_streng' => true ),
			array( 'Video spielt nicht', 'Video startet nicht', 'Player Fehler', 'Referrer-Policy' ),
			array( 'video does not play', 'video does not start', 'player error', 'referrer policy' ),
			array(
				'verweise' => array( 'frage-error153', 'hilfe.status' ),
				'zeige'    => 'hilfe.status',
			)
		);
		$d(
			'zustimmung-fragen',
			__( 'Asking before a video plays', 'screenroom' ),
			__( 'With “Ask first” under Privacy, a click asks for consent before YouTube loads. Choose “Play right away” there if you do not need it.', 'screenroom' ),
			array( 'zustimmung' => 'ask' ),
			array( 'Video startet erst nach Hinweis', 'Hinweis vor dem Video', 'Video fragt erst', 'zweimal klicken', 'Zustimmung erscheint' ),
			array( 'video asks first', 'notice before the video', 'click twice', 'consent shows' ),
			array(
				'verweise' => array( 'zustimmung' ),
				'zeige'    => 'zustimmung',
				'cap'      => Devenzi_Video_Admin::CAP,
			)
		);
		$d(
			'banner-folgen',
			__( 'The cookie banner decides', 'screenroom' ),
			__( 'When Screenroom follows your cookie banner, visitors are asked before a video plays until YouTube is allowed there. Allow YouTube (often “external media”) in the banner, or switch off “Follow the cookie banner” under Privacy.', 'screenroom' ),
			array( 'banner_folgen' => true ),
			array( 'Video startet erst nach Hinweis', 'Hinweis vor dem Video', 'Video fragt erst', 'Cookie-Banner blockiert', 'zweimal klicken' ),
			array( 'video asks first', 'notice before the video', 'cookie banner blocks', 'click twice' ),
			array(
				'verweise' => array( 'cookie-banner' ),
				'zeige'    => 'cookie-banner',
				'cap'      => Devenzi_Video_Admin::CAP,
			)
		);
		$d(
			'bilder-laden',
			__( 'Thumbnails are stored in the background', 'screenroom' ),
			__( 'Screenroom stores the thumbnails on your server in the background. Until a picture is there, its card shows a gray box, usually for a few minutes.', 'screenroom' ),
			array( 'bilder_laden' => true ),
			array( 'graue Kästen', 'graue Boxen', 'Vorschaubilder fehlen', 'keine Bilder', 'Bilder laden nicht' ),
			array( 'gray boxes', 'grey boxes', 'thumbnails missing', 'no images', 'images do not load' ),
			array( 'verweise' => array( 'vorschaubilder' ) )
		);
		$d(
			'pro-fehlt',
			__( 'This belongs to Pro', 'screenroom' ),
			__( 'Coverflow, stories, bento, spotlight and testimonials, “Show more” and the other extras are part of Screenroom Pro. The free version works fully on its own.', 'screenroom' ),
			array( 'pro' => false ),
			array( 'Mehr anzeigen fehlt', 'Layout fehlt', 'Bento', 'Coverflow', 'Stories', 'Spotlight', 'Pro-Layout', 'gesperrt' ),
			array( 'show more missing', 'layout missing', 'bento', 'coverflow', 'stories', 'spotlight', 'pro layout', 'locked' ),
			array( 'verweise' => array( 'pro' ) )
		);
		$d(
			'galerie-geloescht',
			__( 'A deleted gallery', 'screenroom' ),
			__( 'A block or shortcode of a deleted gallery shows nothing. Under Galleries, “Recently deleted” brings it back.', 'screenroom' ),
			array( 'papierkorb' => true ),
			array( 'Block zeigt nichts', 'Galerie verschwunden', 'Shortcode zeigt nichts', 'Galerie weg', 'Galerie gelöscht' ),
			array( 'block shows nothing', 'gallery disappeared', 'shortcode shows nothing', 'gallery gone', 'gallery deleted' ),
			array(
				'verweise' => array( 'galerien.papierkorb' ),
				'zeige'    => 'galerien.papierkorb',
			)
		);
	}
}
