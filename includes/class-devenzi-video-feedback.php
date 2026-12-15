<?php
/**
 * Feedback: a "Feedback" button in the studio and on the admin pages, and the short question when Screenroom is
 * deactivated (what did not fit? skippable). Nothing is sent unless the person presses "Send": then this site forwards
 * the message to devenzi.com (from the server, so no browser talks to devenzi.com), with the facts the window names –
 * Screenroom and WordPress version, language, screen and browser. Not the site's address, not the user's name.
 * Pro has Freemius, which asks its own question on deactivation, so there only the button shows.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Deactivation question and the REST route that forwards it.
 */
class Devenzi_Video_Feedback {

	const URL     = 'https://devenzi.com/feedback.php';
	const FORUM   = 'https://wordpress.org/support/plugin/screenroom/';
	const REASONS = array( 'hard', 'missing', 'bug', 'testing', 'other', 'temp' );

	/**
	 * What a reason can be narrowed down to with one click – most people leave the text field empty, a click is
	 * easier than a sentence. [ reason => [ key => [ label on the button, label in the mail ] ] ].
	 *
	 * The label in the mail is fixed German: the answers are read by one team, whatever language the site runs in.
	 * "temp" has none: someone who only pauses has nothing to explain.
	 *
	 * @return array
	 */
	public static function picks() {
		$else = array( __( 'Something else', 'screenroom' ), 'Sonstiges' );
		return array(
			'hard'    => array(
				'start'    => array( __( 'Getting started', 'screenroom' ), 'Einstieg' ),
				'source'   => array( __( 'Channel ID or link', 'screenroom' ), 'Kanal-ID oder Link' ),
				'settings' => array( __( 'Too many settings', 'screenroom' ), 'Zu viele Einstellungen' ),
				'embed'    => array( __( 'Getting it onto a page', 'screenroom' ), 'Auf die Seite bringen' ),
				'language' => array( __( 'Language', 'screenroom' ), 'Sprache' ),
				'else'     => $else,
			),
			'missing' => array(
				'channel' => array( __( 'Whole channel', 'screenroom' ), 'Ganzer Kanal' ),
				'layout'  => array( __( 'A layout', 'screenroom' ), 'Ein Layout' ),
				'search'  => array( __( 'Search or filter', 'screenroom' ), 'Suche oder Filter' ),
				'builder' => array( __( 'My page builder', 'screenroom' ), 'Mein Page Builder' ),
				'live'    => array( __( 'Live streams', 'screenroom' ), 'Livestreams' ),
				'else'    => $else,
			),
			'bug'     => array(
				'novideos' => array( __( 'No videos showed', 'screenroom' ), 'Keine Videos' ),
				'channel'  => array( __( 'Channel not found', 'screenroom' ), 'Kanal nicht gefunden' ),
				'play'     => array( __( 'Videos did not play', 'screenroom' ), 'Videos spielten nicht' ),
				'look'     => array( __( 'Looked broken', 'screenroom' ), 'Sah kaputt aus' ),
				'studio'   => array( __( 'Studio or saving', 'screenroom' ), 'Studio oder Speichern' ),
				'else'     => $else,
			),
			'testing' => array(
				'gallery' => array( __( 'A gallery or slider', 'screenroom' ), 'Galerie oder Slider' ),
				'single'  => array( __( 'A single video', 'screenroom' ), 'Einzelnes Video' ),
				'shorts'  => array( __( 'Shorts', 'screenroom' ), 'Shorts' ),
				'channel' => array( __( 'Whole channel', 'screenroom' ), 'Ganzer Kanal' ),
				'looking' => array( __( 'Just looking around', 'screenroom' ), 'Nur umgesehen' ),
			),
			'other'   => array(
				'channel'  => array( __( 'Whole channel', 'screenroom' ), 'Ganzer Kanal' ),
				'embed'    => array( __( 'Shortcode or embedding', 'screenroom' ), 'Shortcode/Einbau' ),
				'layouts'  => array( __( 'Layouts', 'screenroom' ), 'Layouts' ),
				'price'    => array( __( 'Price', 'screenroom' ), 'Preis' ),
				'language' => array( __( 'Language', 'screenroom' ), 'Sprache' ),
				'else'     => $else,
			),
		);
	}

	/**
	 * The line of the mail that names what was clicked, e.g. "Gewählt: Ganzer Kanal, Sprache" – or '' for nothing.
	 *
	 * @param string $reason One of REASONS.
	 * @param array  $picks  Keys of picks().
	 * @return string
	 */
	public static function picked_line( $reason, array $picks ) {
		$all = self::picks();
		$set = isset( $all[ $reason ] ) ? $all[ $reason ] : array();
		$out = array();
		foreach ( $set as $key => $labels ) {
			if ( in_array( $key, $picks, true ) ) {
				$out[] = $labels[1];
			}
		}
		return $out ? 'Gewählt: ' . implode( ', ', $out ) : '';
	}

	/**
	 * Hooks everything up.
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'rest' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue' ) );
		add_action( 'devenzi_video_studio_enqueue', array( __CLASS__, 'enqueue_studio' ) );
	}

	/**
	 * Where answers go. A filter, so a test site can send them to a local copy of the receiver.
	 *
	 * @return string
	 */
	public static function url() {
		return (string) apply_filters( 'devenzi_video_feedback_url', self::URL );
	}

	/**
	 * POST devenzi-video/v1/feedback: forwards one answer.
	 */
	public static function rest() {
		register_rest_route(
			'devenzi-video/v1',
			'/feedback',
			array(
				'methods'             => 'POST',
				'permission_callback' => function () {
					return current_user_can( 'activate_plugins' ) || current_user_can( Devenzi_Video_Admin::cap() );
				},
				'args'                => array(
					'kind'    => array(
						'type' => 'string',
						'enum' => array( 'feedback', 'deactivate' ),
					),
					'text'    => array( 'type' => 'string' ),
					'reason'  => array( 'type' => 'string' ),
					'picks'   => array(
						'type'  => 'array',
						'items' => array( 'type' => 'string' ),
					),
					'email'   => array( 'type' => 'string' ),
					'screen'  => array( 'type' => 'string' ),
					'browser' => array( 'type' => 'string' ),
				),
				'callback'            => array( __CLASS__, 'send' ),
			)
		);
	}

	/**
	 * The fields sent to devenzi.com, without the network call (also used by the tests).
	 *
	 * @param string $reason  One of REASONS, or '' (deactivation only).
	 * @param string $text    What the person wrote.
	 * @param string $browser Browser and window size.
	 * @param string $kind    "deactivate" or "feedback" (the button).
	 * @param string $email   An address for an answer, optional (button only).
	 * @param string $screen  Where the button was pressed: studio or a tab of the admin pages.
	 * @param array  $picks   What was clicked under the reason (keys of picks()); goes in front of the text.
	 * @return array|WP_Error
	 */
	public static function message( $reason, $text, $browser, $kind = 'deactivate', $email = '', $screen = '', $picks = array() ) {
		$kind   = 'feedback' === $kind ? 'feedback' : 'deactivate';
		$reason = 'deactivate' === $kind && in_array( $reason, self::REASONS, true ) ? $reason : '';
		$text   = trim( sanitize_textarea_field( (string) $text ) );
		$email  = 'feedback' === $kind ? sanitize_email( (string) $email ) : '';
		// One readable line in the mail, then what the person wrote.
		$line = '' !== $reason ? self::picked_line( $reason, array_map( 'sanitize_key', (array) $picks ) ) : '';
		if ( '' !== $line ) {
			$text = '' === $text ? $line : $line . "\n\n" . $text;
		}
		if ( '' === $text && ( 'feedback' === $kind || '' === $reason ) ) {
			return new WP_Error( 'devenzi_video_feedback_empty', __( 'Please pick a reason or write a few words.', 'screenroom' ), array( 'status' => 400 ) );
		}
		return array(
			'product' => 'screenroom',
			'kind'    => $kind,
			'reason'  => $reason,
			'text'    => mb_substr( $text, 0, 5000 ),
			'email'   => is_email( $email ) ? $email : '',
			'version' => DEVENZI_VIDEO_VERSION . ( self::is_pro() ? ' Pro' : '' ) . ( self::newer() ? ' · ' . sprintf( 'newest %s', self::newer() ) : '' ),
			'wp'      => get_bloginfo( 'version' ),
			'locale'  => get_user_locale(),
			'screen'  => 'deactivate' === $kind ? 'deactivate' : mb_substr( sanitize_key( (string) $screen ), 0, 40 ),
			'browser' => mb_substr( sanitize_text_field( (string) $browser ), 0, 200 ),
		);
	}

	/**
	 * Forwards an answer to devenzi.com.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return array|WP_Error
	 */
	public static function send( WP_REST_Request $request ) {
		if ( 'deactivate' === $request['kind'] && ! current_user_can( 'activate_plugins' ) ) {
			return new WP_Error( 'devenzi_video_feedback_forbidden', __( 'You are not allowed to do this.', 'screenroom' ), array( 'status' => 403 ) );
		}
		$body = self::message( (string) $request['reason'], (string) $request['text'], (string) $request['browser'], (string) $request['kind'], (string) $request['email'], (string) $request['screen'], (array) $request['picks'] );
		if ( is_wp_error( $body ) ) {
			return $body;
		}
		$res = wp_remote_post(
			self::url(),
			array(
				'timeout' => 15,
				'body'    => $body,
			)
		);
		if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
			return new WP_Error( 'devenzi_video_feedback_failed', __( 'The message could not be sent.', 'screenroom' ), array( 'status' => 502 ) );
		}
		return array( 'ok' => true );
	}

	/**
	 * The picks as the scripts take them: [ reason => [ [ key, label on the button, label in the mail ], … ] ].
	 *
	 * @return array
	 */
	public static function picks_for_script() {
		$out = array();
		foreach ( self::picks() as $reason => $set ) {
			foreach ( $set as $key => $labels ) {
				$out[ $reason ][] = array( $key, $labels[0], $labels[1] );
			}
		}
		return $out;
	}

	/**
	 * The newer version WordPress knows of (it asks WordPress.org, or Freemius for Pro, by itself) – '' when this one is
	 * the newest or nobody has asked yet.
	 *
	 * @return string
	 */
	public static function newer() {
		$t    = get_site_transient( 'update_plugins' );
		$file = plugin_basename( DEVENZI_VIDEO_FILE );
		if ( ! is_object( $t ) || empty( $t->response[ $file ] ) || ! is_object( $t->response[ $file ] ) || empty( $t->response[ $file ]->new_version ) ) {
			return '';
		}
		$new = (string) $t->response[ $file ]->new_version;
		return preg_match( '/^\d+(\.\d+)*$/', $new ) && version_compare( $new, DEVENZI_VIDEO_VERSION, '>' ) ? $new : '';
	}

	/**
	 * The hint at the top of the feedback and deactivation question when an update is waiting: how far behind this
	 * version is, that the matter may be solved already, and a button that updates right away.
	 *
	 * @param string $now This version.
	 * @param string $new The newest.
	 * @return array{text: string, url: string, button: string}|array Empty when up to date.
	 */
	public static function update_hint( $now = DEVENZI_VIDEO_VERSION, $new = null ) {
		$new = null === $new ? self::newer() : (string) $new;
		if ( '' === $new || ! version_compare( $new, $now, '>' ) ) {
			return array();
		}
		$a = array_map( 'intval', array_pad( explode( '.', $now ), 3, 0 ) );
		$b = array_map( 'intval', array_pad( explode( '.', $new ), 3, 0 ) );
		if ( $b[0] > $a[0] ) {
			/* translators: 1: version in use, 2: newest version */
			$lead = sprintf( __( 'You are using Screenroom %1$s – since then there has been a new major version, %2$s.', 'screenroom' ), $now, $new );
		} elseif ( $b[1] > $a[1] ) {
			$n = $b[1] - $a[1];
			/* translators: 1: version in use, 2: number of updates, 3: newest version */
			$lead = sprintf( _n( 'You are using Screenroom %1$s – since then there has been %2$d larger update (now %3$s).', 'You are using Screenroom %1$s – since then there have been %2$d larger updates (now %3$s).', $n, 'screenroom' ), $now, $n, $new );
		} else {
			/* translators: 1: version in use, 2: newest version */
			$lead = sprintf( __( 'You are using Screenroom %1$s – %2$s is out, with fixes.', 'screenroom' ), $now, $new );
		}
		$file = plugin_basename( DEVENZI_VIDEO_FILE );
		$can  = current_user_can( 'update_plugins' );
		return array(
			'text'   => $lead . ' ' . __( 'Maybe what you are about to tell us is solved there already.', 'screenroom' ),
			// A plain address: the script escapes it (wp_nonce_url() would give "&amp;", escaped twice, and the update would not start).
			'url'    => $can ? add_query_arg( '_wpnonce', wp_create_nonce( 'upgrade-plugin_' . $file ), self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( $file ) ) ) : '',
			'button' => __( 'Update now', 'screenroom' ),
		);
	}

	/**
	 * Pro brings Freemius, which asks its own question on deactivation.
	 *
	 * @return bool
	 */
	public static function is_pro() {
		return function_exists( 'devenzi_video_fs' );
	}

	/**
	 * The button on the plugin's admin pages; the question on the plugins screen, for people who may deactivate plugins.
	 *
	 * @param string $hook Admin page.
	 */
	public static function enqueue( $hook ) {
		if ( 'toplevel_page_' . Devenzi_Video_Admin::PAGE === $hook ) {
			$tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'overview'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only names the screen.
			self::assets( 'admin', $tab );
		} elseif ( 'plugins.php' === $hook && ! self::is_pro() && current_user_can( 'activate_plugins' ) ) {
			self::assets( 'deactivate', 'deactivate' );
		}
	}

	/**
	 * The button in the studio.
	 */
	public static function enqueue_studio() {
		self::assets( 'studio', 'studio' );
	}

	/**
	 * Script, styles and their data.
	 *
	 * @param string $where  admin, studio or deactivate.
	 * @param string $screen Name of the screen sent with a message.
	 */
	private static function assets( $where, $screen ) {
		wp_enqueue_style( 'devenzi-video-feedback', DEVENZI_VIDEO_URL . 'assets/css/feedback.css', array(), DEVENZI_VIDEO_VERSION );
		wp_enqueue_script( 'devenzi-video-feedback', DEVENZI_VIDEO_URL . 'assets/js/feedback.js', array( 'wp-api-fetch', 'wp-i18n' ), DEVENZI_VIDEO_VERSION, true );
		wp_set_script_translations( 'devenzi-video-feedback', 'screenroom', DEVENZI_VIDEO_DIR . 'languages' );
		wp_add_inline_script(
			'devenzi-video-feedback',
			'window.devenziVideoFeedback = ' . wp_json_encode(
				array(
					'where'  => $where,
					'screen' => $screen,
					'plugin' => plugin_basename( DEVENZI_VIDEO_FILE ),
					'forum'  => self::FORUM,
					'mail'   => 'hey@devenzi.com',
					// Buttons under each reason of the deactivation question: [ reason => [ [ key, label ], … ] ].
					'picks'  => 'deactivate' === $where ? self::picks_for_script() : array(),
					// An update is waiting: the hint at the top of both questions.
					'update' => self::update_hint(),
				)
			) . ';',
			'before'
		);
	}
}
