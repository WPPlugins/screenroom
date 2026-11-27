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
	 * @return array|WP_Error
	 */
	public static function message( $reason, $text, $browser, $kind = 'deactivate', $email = '', $screen = '' ) {
		$kind   = 'feedback' === $kind ? 'feedback' : 'deactivate';
		$reason = 'deactivate' === $kind && in_array( $reason, self::REASONS, true ) ? $reason : '';
		$text   = trim( sanitize_textarea_field( (string) $text ) );
		$email  = 'feedback' === $kind ? sanitize_email( (string) $email ) : '';
		if ( '' === $text && ( 'feedback' === $kind || '' === $reason ) ) {
			return new WP_Error( 'devenzi_video_feedback_empty', __( 'Please pick a reason or write a few words.', 'screenroom' ), array( 'status' => 400 ) );
		}
		return array(
			'product' => 'screenroom',
			'kind'    => $kind,
			'reason'  => $reason,
			'text'    => mb_substr( $text, 0, 5000 ),
			'email'   => is_email( $email ) ? $email : '',
			'version' => DEVENZI_VIDEO_VERSION . ( self::is_pro() ? ' Pro' : '' ),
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
		$body = self::message( (string) $request['reason'], (string) $request['text'], (string) $request['browser'], (string) $request['kind'], (string) $request['email'], (string) $request['screen'] );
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
				)
			) . ';',
			'before'
		);
	}
}
