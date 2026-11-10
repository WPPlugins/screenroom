<?php
/**
 * Admin: the live preview, saving and deleting (REST and the form handlers).
 * Part of Devenzi_Video_Admin – a trait, so the methods keep calling each other with self::.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the live preview, saving and deleting (REST and the form handlers).
 */
trait Devenzi_Video_Admin_Actions {
	/*
	 * ---------- REST: live preview ----------
	 */

	/**
	 * Registers the preview endpoint.
	 */
	public static function rest() {
		$can = function () {
			return current_user_can( self::cap() );
		};
		// Design and privacy save themselves while they change; "prefs" are the person's own (ask before deleting).
		register_rest_route(
			'devenzi-video/v1',
			'/settings/(?P<group>appearance|privacy|general|prefs)',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_settings' ),
				'permission_callback' => $can,
			)
		);
		// A gallery: save (new without a slug), delete, and bring a deleted one back.
		register_rest_route(
			'devenzi-video/v1',
			'/galleries(?:/(?P<slug>[a-z0-9_-]+))?',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( __CLASS__, 'rest_save_gallery' ),
					'permission_callback' => $can,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( __CLASS__, 'rest_delete_gallery' ),
					'permission_callback' => $can,
				),
			)
		);
		register_rest_route(
			'devenzi-video/v1',
			'/galleries/(?P<slug>[a-z0-9_-]+)/restore',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_restore_gallery' ),
				'permission_callback' => $can,
			)
		);
		// Moving galleries to another site (export is a download: admin-post).
		register_rest_route(
			'devenzi-video/v1',
			'/import',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_import' ),
				'permission_callback' => function () {
					return current_user_can( self::CAP );
				},
			)
		);
		// The library: the list for the picker in the editor, and what the bar under picked videos does.
		register_rest_route(
			'devenzi-video/v1',
			'/library',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_library' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'devenzi-video/v1',
			'/library/(?P<do>gallery|add|hide|forget)',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_library_do' ),
				'permission_callback' => $can,
			)
		);
		register_rest_route(
			'devenzi-video/v1',
			'/preview',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'preview' ),
				'permission_callback' => $can,
			)
		);
	}

	/**
	 * Renders a preview from unsaved form values.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function preview( WP_REST_Request $request ) {
		$slug   = sanitize_key( (string) $request->get_param( 'slug' ) );
		$base   = $slug ? Devenzi_Video_Settings::gallery( $slug ) : null;
		$raw    = (array) $request->get_param( 'gallery' );
		$g      = $raw ? Devenzi_Video_Settings::sanitize_gallery( $raw, $base ? $base : array() ) : $base;
		$a_raw  = $request->get_param( 'appearance' );
		$p_raw  = $request->get_param( 'privacy' );
		$layout = sanitize_key( (string) $request->get_param( 'layout' ) );
		$opts   = array(
			'preview'    => true,
			'appearance' => $a_raw ? Devenzi_Video_Settings::sanitize_appearance( $a_raw ) : Devenzi_Video_Settings::appearance_for( $g ? $g : array() ),
			'privacy'    => $p_raw ? Devenzi_Video_Settings::sanitize_privacy( $p_raw ) : Devenzi_Video_Settings::privacy(),
		);

		if ( ! $g ) {
			foreach ( Devenzi_Video_Settings::galleries() as $candidate ) {
				if ( Devenzi_Video_Settings::is_configured( $candidate ) ) {
					$g = $candidate;
					break;
				}
			}
		}
		if ( ! $g ) {
			return rest_ensure_response(
				array(
					'html'    => '',
					'message' => __( 'Create a gallery first.', 'screenroom' ),
				)
			);
		}
		if ( in_array( $layout, Devenzi_Video_Settings::layouts(), true ) ) {
			$g['layout'] = $layout;
		}
		// As on the site: a Pro source after the trial shows its free stand-in.
		$g = Devenzi_Video_Settings::as_shown( $g );

		$custom = apply_filters( 'devenzi_video_pre_render', null, $g, $opts );
		if ( null !== $custom ) {
			return rest_ensure_response(
				array(
					'html'    => (string) $custom,
					'message' => '' === (string) $custom ? __( 'Nothing to show yet.', 'screenroom' ) : '',
				)
			);
		}

		$g = Devenzi_Video_Sources::resolve( $g );
		if ( is_wp_error( $g ) ) {
			return rest_ensure_response(
				array(
					'html'    => '',
					'message' => __( 'YouTube shows nothing for this source yet – the note under the field says why.', 'screenroom' ),
					'notice'  => 'warn',
					'source'  => array(
						'ok'    => false,
						'error' => $g->get_error_message(),
					),
				)
			);
		}

		// The preview may load data that is not cached yet – this runs in the admin only.
		$key = Devenzi_Video_Sources::feed_key( $g );
		if ( $key && null === Devenzi_Video_Feed::cached( $key ) ) {
			$result = Devenzi_Video_Feed::refresh( $key );
			if ( is_wp_error( $result ) ) {
				return rest_ensure_response(
					array(
						'html'    => '',
						'message' => __( 'YouTube shows nothing for this source yet – the note under the field says why.', 'screenroom' ),
						'notice'  => 'warn',
						'source'  => array(
							'ok'    => false,
							'error' => $result->get_error_message(),
						),
					)
				);
			}
		}
		if ( 'manual' === $g['source'] ) {
			Devenzi_Video_Feed::fetch_meta( (array) $g['videos'], 10 );
		}

		$all    = (array) Devenzi_Video_Sources::items( $g, false );
		$source = array(
			'ok'    => (bool) $all,
			'label' => (string) apply_filters( 'devenzi_video_source_title', $key ? Devenzi_Video_Feed::title( $key ) : '', $g ),
			'count' => count( $all ),
			'items' => array(),
		);
		foreach ( $all as $item ) {
			$source['items'][] = array(
				'id'    => $item['id'],
				'title' => Devenzi_Video_Render::clean_title( $item['title'] ),
				'thumb' => Devenzi_Video_Thumbs::url( $item['id'], 'small', true ),
			);
		}

		$items = Devenzi_Video_Sources::items( $g );
		if ( ! $items ) {
			if ( $all ) {
				$message = __( 'All videos are filtered out. Check the filters and hidden videos.', 'screenroom' );
			} elseif ( 'manual' === $g['source'] ) {
				$message = __( 'Add video links to see a preview.', 'screenroom' );
			} else {
				$message = __( 'Enter a channel or playlist to see a preview.', 'screenroom' );
			}
			return rest_ensure_response(
				array(
					'html'    => '',
					'message' => $message,
					'source'  => $source,
				)
			);
		}

		return rest_ensure_response(
			array(
				'html'    => Devenzi_Video_Render::gallery( $g, $items, $opts ),
				'message' => '',
				'source'  => $source,
			)
		);
	}

	/*
	 * ---------- Actions ----------
	 */

	/**
	 * Saves a gallery.
	 */
	public static function save_gallery() {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'screenroom' ) );
		}
		check_admin_referer( 'devenzi_video_save_gallery' );

		$slug  = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
		$raw   = isset( $_POST['devenzi_video_gallery'] ) && is_array( $_POST['devenzi_video_gallery'] ) ? map_deep( wp_unslash( $_POST['devenzi_video_gallery'] ), 'sanitize_textarea_field' ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized via map_deep and again field by field in store_gallery().
		$saved = self::store_gallery( $slug, $raw );
		if ( $saved['message'] ) {
			set_transient( 'devenzi_video_notice_' . get_current_user_id(), $saved['message'], MINUTE_IN_SECONDS );
		}

		wp_safe_redirect(
			self::url(
				'galleries',
				array(
					'gallery' => $saved['slug'],
					'notice'  => $saved['notice'],
				)
			)
		);
		exit;
	}

	/**
	 * Saves a gallery from form values – for the REST route and the form without JavaScript.
	 *
	 * @param string $slug Slug ('' for a new gallery).
	 * @param array  $raw  Form values.
	 * @return array [ slug, notice: saved|unresolved, message ]
	 */
	private static function store_gallery( $slug, array $raw ) {
		$old = $slug ? Devenzi_Video_Settings::gallery( $slug ) : null;
		$g   = Devenzi_Video_Settings::sanitize_gallery( $raw, $old ? $old : Devenzi_Video_Settings::new_gallery() );

		if ( '' === $g['name'] ) {
			$g['name'] = __( 'Untitled gallery', 'screenroom' );
		}

		$resolved = Devenzi_Video_Sources::resolve( $g );
		$notice   = 'saved';
		$message  = '';
		if ( is_wp_error( $resolved ) ) {
			$notice  = 'unresolved';
			$message = $resolved->get_error_message();
		} else {
			$g = $resolved;
		}

		if ( ! $slug || ! $old ) {
			$slug = Devenzi_Video_Settings::unique_slug( $g['name'] );
		}
		Devenzi_Video_Settings::save_gallery( $slug, $g );

		// The videos the gallery shows first get their thumbnails now (a few seconds at most, and only once – later
		// saves find them there), so visitors never wait for WP-Cron. Everything else loads in the background.
		if ( 'saved' === $notice ) {
			Devenzi_Video_Sources::warm( Devenzi_Video_Settings::gallery( $slug ), self::SAVE_BUDGET );
		}
		// Its pages leave the page caches (once at the end of the request).
		Devenzi_Video_Purge::galleries( array( $slug ) );
		Devenzi_Video_Plugin::refresh_now();

		return array(
			'slug'    => $slug,
			'notice'  => $notice,
			'message' => $message,
		);
	}

	/**
	 * REST: saves design or privacy settings.
	 *
	 * @param WP_REST_Request $request Request (the form fields, e.g. devenzi_video_appearance[accent]).
	 * @return WP_REST_Response
	 */
	public static function rest_settings( WP_REST_Request $request ) {
		$group = $request['group'];
		$raw   = (array) $request->get_param( 'devenzi_video_' . $group );
		// Editors who may edit galleries change only their own settings.
		if ( 'prefs' !== $group && ! current_user_can( self::CAP ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You are not allowed to do this.', 'screenroom' ), array( 'status' => 403 ) );
		}
		if ( 'general' === $group ) {
			$clean = Devenzi_Video_Settings::sanitize_general( $raw );
			update_option( Devenzi_Video_Settings::OPT_GENERAL, $clean );
			return rest_ensure_response( array( 'saved' => $clean ) );
		}
		if ( 'prefs' === $group ) {
			$ask = ! empty( $raw['confirm_delete'] );
			update_user_meta( get_current_user_id(), 'devenzi_video_confirm_delete', $ask ? 'yes' : 'no' );
			return rest_ensure_response( array( 'saved' => array( 'confirm_delete' => $ask ) ) );
		}
		if ( 'appearance' === $group ) {
			$clean = Devenzi_Video_Settings::sanitize_appearance( $raw );
			update_option( Devenzi_Video_Settings::OPT_APPEARANCE, $clean );
		} else {
			$clean = Devenzi_Video_Settings::sanitize_privacy( $raw );
			update_option( Devenzi_Video_Settings::OPT_PRIVACY, $clean );
		}
		return rest_ensure_response( array( 'saved' => $clean ) );
	}

	/**
	 * REST: saves a gallery.
	 *
	 * @param WP_REST_Request $request Request (the editor's form fields).
	 * @return WP_REST_Response
	 */
	public static function rest_save_gallery( WP_REST_Request $request ) {
		$raw          = map_deep( (array) $request->get_param( 'devenzi_video_gallery' ), 'sanitize_textarea_field' );
		$saved        = self::store_gallery( sanitize_key( (string) $request['slug'] ), $raw );
		$saved['url'] = self::studio_url( $saved['slug'] );
		return rest_ensure_response( $saved );
	}

	/**
	 * REST: deletes a gallery; it waits an hour for "Undo".
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_delete_gallery( WP_REST_Request $request ) {
		$slug = sanitize_key( (string) $request['slug'] );
		$g    = $slug ? Devenzi_Video_Settings::gallery( $slug ) : null;
		if ( ! $g ) {
			return new WP_Error( 'devenzi_video_gallery', __( 'This gallery does not exist.', 'screenroom' ), array( 'status' => 404 ) );
		}
		$trash          = (array) get_transient( 'devenzi_video_trash_' . get_current_user_id() );
		$trash[ $slug ] = $g;
		set_transient( 'devenzi_video_trash_' . get_current_user_id(), $trash, HOUR_IN_SECONDS );
		Devenzi_Video_Settings::delete_gallery( $slug );
		Devenzi_Video_Purge::galleries( array( $slug ) );
		Devenzi_Video_Plugin::refresh_soon();
		return rest_ensure_response( array( 'deleted' => $slug ) );
	}

	/**
	 * REST: "Undo" after deleting.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_restore_gallery( WP_REST_Request $request ) {
		$slug  = sanitize_key( (string) $request['slug'] );
		$trash = (array) get_transient( 'devenzi_video_trash_' . get_current_user_id() );
		if ( empty( $trash[ $slug ] ) || Devenzi_Video_Settings::gallery( $slug ) ) {
			return new WP_Error( 'devenzi_video_gallery', __( 'This gallery can no longer be restored.', 'screenroom' ), array( 'status' => 410 ) );
		}
		Devenzi_Video_Settings::save_gallery( $slug, $trash[ $slug ] );
		unset( $trash[ $slug ] );
		set_transient( 'devenzi_video_trash_' . get_current_user_id(), $trash, HOUR_IN_SECONDS );
		Devenzi_Video_Purge::galleries( array( $slug ) );
		Devenzi_Video_Plugin::refresh_soon();
		return rest_ensure_response( array( 'restored' => $slug ) );
	}

	/**
	 * Deletes a gallery.
	 */
	public static function delete_gallery() {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'screenroom' ) );
		}
		$slug = isset( $_GET['gallery'] ) ? sanitize_key( wp_unslash( $_GET['gallery'] ) ) : '';
		check_admin_referer( 'devenzi_video_delete_gallery_' . $slug );

		Devenzi_Video_Settings::delete_gallery( $slug );
		Devenzi_Video_Purge::galleries( array( $slug ) );
		Devenzi_Video_Plugin::refresh_soon();

		wp_safe_redirect( self::url( 'galleries', array( 'notice' => 'deleted' ) ) );
		exit;
	}

	/**
	 * Manual refresh.
	 */
	public static function refresh() {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'screenroom' ) );
		}
		check_admin_referer( 'devenzi_video_refresh' );
		Devenzi_Video_Plugin::refresh();
		$back = isset( $_GET['back'] ) && 'settings' === $_GET['back'] ? 'settings' : 'help'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Checked above (check_admin_referer); only compared.
		wp_safe_redirect( self::url( $back, array( 'notice' => 'refreshed' ) ) );
		exit;
	}
}
