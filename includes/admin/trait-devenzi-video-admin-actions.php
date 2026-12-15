<?php
/**
 * Admin: live preview, saving and deleting (REST and form handlers).
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Admin: the live preview, saving and deleting (REST and the form handlers).
 */
trait Devenzi_Video_Admin_Actions {
	/**
	 * Registers the admin REST routes.
	 */
	public static function rest() {
		$can = function () {
			return current_user_can( self::cap() );
		};
		// Settings autosave; "prefs" are per-user options.
		register_rest_route(
			'devenzi-video/v1',
			'/settings/(?P<group>appearance|privacy|general|prefs)',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_settings' ),
				'permission_callback' => $can,
			)
		);
		// Without a slug, POST creates a new gallery.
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
			'/galleries/(?P<slug>[a-z0-9_-]+)/rename',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_rename_gallery' ),
				'permission_callback' => $can,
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
		// The quick settings of the info window: only the number of videos and the layout, everything else stays.
		register_rest_route(
			'devenzi-video/v1',
			'/galleries/(?P<slug>[a-z0-9_-]+)/quick',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_quick_gallery' ),
				'permission_callback' => $can,
			)
		);
		// "Add to a page" in the info window: find a page, then put the gallery at its end.
		register_rest_route(
			'devenzi-video/v1',
			'/galleries/(?P<slug>[a-z0-9_-]+)/page-search',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'rest_page_search' ),
				'permission_callback' => function () {
					return current_user_can( 'edit_pages' );
				},
			)
		);
		register_rest_route(
			'devenzi-video/v1',
			'/galleries/(?P<slug>[a-z0-9_-]+)/place',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest_place_gallery' ),
				'permission_callback' => function () {
					return current_user_can( 'edit_pages' );
				},
			)
		);
		// Export is a file download and runs through admin-post instead.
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
			'/library/(?P<do>gallery|add|remove|hide|forget)',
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
		$raw    = map_deep( (array) $request->get_param( 'gallery' ), array( 'Devenzi_Video_Settings', 'area' ) );
		$g      = $raw ? Devenzi_Video_Settings::sanitize_gallery( $raw, $base ? $base : array() ) : $base;
		$a_raw  = $request->get_param( 'appearance' );
		$p_raw  = $request->get_param( 'privacy' );
		$layout = sanitize_key( (string) $request->get_param( 'layout' ) );
		$opts   = array(
			'preview'    => true,
			// Empty slots only while designing a gallery; "Try it" and the Design tab show it as on the site.
			'ghosts'     => null !== $request->get_param( 'gallery' ) && ! $request->get_param( 'site' ),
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
		$g = Devenzi_Video_Settings::with_layout( $g, $layout );
		// Match the front end: after the trial, Pro sources fall back to their free stand-in.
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
					// An @name is not YouTube's fault: name the real reason.
					'message' => 'devenzi_video_handle' === $g->get_error_code()
						? __( 'Screenroom needs the channel ID, not the @name – the note under the channel field shows where to find it.', 'screenroom' )
						: __( 'YouTube shows nothing for this source yet – the note under the field says why.', 'screenroom' ),
					'notice'  => 'warn',
					'source'  => array(
						'ok'    => false,
						'error' => $g->get_error_message(),
					),
				)
			);
		}

		// Fetching an uncached feed synchronously is acceptable here, in the admin only.
		$key   = Devenzi_Video_Sources::feed_key( $g );
		$tried = 'devenzi_video_channel_tried_' . md5( (string) $key );
		if ( $key && null !== Devenzi_Video_Feed::cached( $key ) && 'playlist' === $g['source'] && ! empty( $g['pl_subscribe'] ) && '' === Devenzi_Video_Feed::channel( $key ) && ! get_transient( $tried ) ) {
			// Playlists cached before the feed's channel was stored learn it once the button is switched on;
			// a failed fetch keeps the cached videos, and the next try waits an hour, so the preview stays quick.
			set_transient( $tried, 1, HOUR_IN_SECONDS );
			Devenzi_Video_Feed::refresh( $key );
		}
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
		if ( Devenzi_Video_Sources::single_ids( $g ) ) {
			Devenzi_Video_Feed::fetch_meta( Devenzi_Video_Sources::single_ids( $g ), 10 );
			Devenzi_Video_Library::lend_stats( Devenzi_Video_Sources::single_ids( $g ) );
		}

		$all    = (array) Devenzi_Video_Sources::items( $g, false );
		$source = array(
			'ok'    => (bool) $all,
			'label' => (string) apply_filters( 'devenzi_video_source_title', $key ? Devenzi_Video_Feed::title( $key ) : '', $g ),
			// What the source itself brings: the single videos of a channel or playlist are listed next to it.
			'count' => 'manual' === $g['source'] ? count( $all ) : count( $all ) - count( array_intersect( wp_list_pluck( $all, 'id' ), Devenzi_Video_Sources::single_ids( $g ) ) ),
			'items' => array(),
		);
		// Date and views as far as known (for "Own selection" from the library), so the studio can say what cannot be sorted.
		$lib = 'manual' === $g['source'] ? Devenzi_Video_Library::entries() : array();
		foreach ( $all as $item ) {
			$known             = isset( $lib[ $item['id'] ] ) ? $lib[ $item['id'] ] : array();
			$source['items'][] = array(
				'id'    => $item['id'],
				'title' => Devenzi_Video_Render::clean_title( $item['title'] ),
				'thumb' => Devenzi_Video_Thumbs::url( $item['id'], 'small', true ),
				'dated' => ! empty( $item['published'] ) || ! empty( $known['published'] ),
				'views' => ! empty( $item['views'] ) || ! empty( $known['views'] ),
			);
		}
		/**
		 * What the studio learns about the source after each change: its name and its videos.
		 *
		 * @param array $source ok, label, count, items (id, title, thumb, dated, views).
		 * @param array $g      Gallery.
		 */
		$kinds = self::channel_kinds( $g );
		if ( $kinds ) {
			$source['kinds'] = $kinds;
		}
		$source = (array) apply_filters( 'devenzi_video_studio_source', $source, $g );

		$items = Devenzi_Video_Sources::items( $g );
		if ( ! $items ) {
			$notice = $all ? 'info' : 'start'; // "start": the studio shows ways to add videos instead.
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
					'notice'  => $notice,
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

	/**
	 * What a channel has besides the chosen kind (2.10.11): its regular videos and its Shorts, each with a count and
	 * three thumbnails, so the step-by-step guide can ask which to show. A feed no gallery loads is read on its own
	 * and remembered for an hour in a transient, never in the feed cache: that cache belongs to the galleries (the
	 * background refresh rewrites and prunes it, and the studio lists its feeds as "your sources"). Empty for other
	 * sources.
	 *
	 * @param array $g Resolved gallery.
	 * @return array [ videos|shorts => [ count, thumbs ] ]
	 */
	public static function channel_kinds( array $g ) {
		if ( 'channel' !== $g['source'] || empty( $g['channel_id'] ) ) {
			return array();
		}
		$out = array();
		foreach ( array( 'videos', 'shorts' ) as $kind ) {
			$key   = Devenzi_Video_Feed::key( 'channel', $g['channel_id'], $kind );
			$items = Devenzi_Video_Feed::cached( $key );
			if ( null !== $items ) {
				$out[ $kind ] = self::kind_summary( $items );
				continue;
			}
			$mark = 'devenzi_video_kinds_' . md5( $key );
			$seen = get_transient( $mark );
			if ( ! is_array( $seen ) ) {
				// A failed fetch counts as none and waits the hour too, so the preview stays quick.
				$fetched = Devenzi_Video_Feed::fetch( Devenzi_Video_Feed::url_for_key( $key ), 'shorts' === $kind );
				$seen    = self::kind_summary( is_wp_error( $fetched ) ? array() : $fetched );
				set_transient( $mark, $seen, HOUR_IN_SECONDS );
			}
			$out[ $kind ] = $seen;
		}
		return $out;
	}

	/**
	 * Count and the first three thumbnails of a list of videos.
	 *
	 * @param array $items Videos.
	 * @return array [ count, thumbs ]
	 */
	private static function kind_summary( array $items ) {
		$items = array_values( $items );
		return array(
			'count'  => count( $items ),
			'thumbs' => array_map(
				function ( $item ) {
					return Devenzi_Video_Thumbs::url( $item['id'], 'small', true );
				},
				array_slice( $items, 0, 3 )
			),
		);
	}

	/**
	 * Saves a gallery.
	 */
	public static function save_gallery() {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'screenroom' ) );
		}
		check_admin_referer( 'devenzi_video_save_gallery' );

		$slug  = isset( $_POST['slug'] ) ? sanitize_key( wp_unslash( $_POST['slug'] ) ) : '';
		$raw   = isset( $_POST['devenzi_video_gallery'] ) && is_array( $_POST['devenzi_video_gallery'] ) ? map_deep( wp_unslash( $_POST['devenzi_video_gallery'] ), array( 'Devenzi_Video_Settings', 'area' ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized via map_deep and again field by field in store_gallery().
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
	 * Saves a gallery from form values (REST route and no-JS form).
	 *
	 * @param string $slug Slug ('' for a new gallery).
	 * @param array  $raw  Form values.
	 * @return array [ slug, notice: saved|unresolved, message ]
	 */
	private static function store_gallery( $slug, array $raw ) {
		$old = $slug ? Devenzi_Video_Settings::gallery( $slug ) : null;
		// Saved under an old shortcode name (a studio open since before a rename): it is this gallery.
		$slug = $old ? $old['slug'] : $slug;
		$g    = Devenzi_Video_Settings::sanitize_gallery( $raw, $old ? $old : Devenzi_Video_Settings::new_gallery() );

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

		// A switch like "Show dates" changes how the videos look, not which ones there are: such a save neither
		// downloads pictures nor asks YouTube again, so the studio answers at once.
		$same_videos = $old && self::video_part( $old ) === self::video_part( $g );
		if ( ! $same_videos ) {
			// Warm the first thumbnails now so visitors never wait for WP-Cron; the rest load in the background.
			if ( 'saved' === $notice ) {
				Devenzi_Video_Sources::warm( Devenzi_Video_Settings::gallery( $slug ), self::SAVE_BUDGET );
			}
			Devenzi_Video_Plugin::refresh_now();
		}
		// Page cache purge is deferred to the end of the request.
		Devenzi_Video_Purge::galleries( array( $slug ) );

		return array(
			'slug'    => $slug,
			'notice'  => $notice,
			'message' => $message,
		);
	}

	/**
	 * The part of a gallery that decides which videos it has: everything but the settings known to change only
	 * how they are shown. A setting this list does not know (an extension's) counts as deciding, to stay safe.
	 *
	 * @param array $g Gallery.
	 * @return array
	 */
	private static function video_part( array $g ) {
		$display = array(
			'name',
			'modified',
			'rev',
			'layout',
			'look_own',
			'look',
			'captions',
			'muted',
			'autonext',
			'open',
			'list',
			'show_title',
			'show_date',
			'show_views',
			'show_new',
			'show_desc',
			'show_subscribe',
			'sub_text',
			'sub_icon',
			'sub_color',
			'sub_fill',
			'sub_shape',
			'nav_place',
			'nav_style',
			'nav_size',
			'nav_progress',
		);
		$part    = array_diff_key( $g, array_flip( $display ) );
		ksort( $part );
		return $part;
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
		// Gallery editors without the admin capability may only change their own prefs.
		if ( 'prefs' !== $group && ! current_user_can( self::CAP ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You are not allowed to do this.', 'screenroom' ), array( 'status' => 403 ) );
		}
		if ( 'general' === $group ) {
			$clean = Devenzi_Video_Settings::sanitize_general( $raw );
			update_option( Devenzi_Video_Settings::OPT_GENERAL, $clean );
			return self::stored( Devenzi_Video_Settings::OPT_GENERAL, $clean );
		}
		if ( 'prefs' === $group && isset( $raw['panel_note'] ) ) {
			update_option( Devenzi_Video_Migration::OPT_PANEL_NOTE, 'no', false );
			return rest_ensure_response( array( 'saved' => array( 'panel_note' => false ) ) );
		}
		if ( 'prefs' === $group && isset( $raw['fills'] ) ) {
			// Colors and gradients used for a part, per person: newest first, at most 12.
			$fills = array_slice( array_values( array_unique( array_filter( array_map( array( 'Devenzi_Video_Settings', 'sanitize_fill' ), (array) $raw['fills'] ) ) ) ), 0, 12 );
			update_user_meta( get_current_user_id(), 'devenzi_video_fills', $fills );
			return rest_ensure_response( array( 'saved' => array( 'fills' => $fills ) ) );
		}
		if ( 'prefs' === $group && isset( $raw['colors'] ) ) {
			// Own colours, per person: newest first, at most 10, only valid hex values.
			$colors = array_slice( array_values( array_unique( array_filter( array_map( 'strtolower', array_map( 'sanitize_hex_color', (array) $raw['colors'] ) ) ) ) ), 0, 10 );
			update_user_meta( get_current_user_id(), 'devenzi_video_colors', $colors );
			return rest_ensure_response( array( 'saved' => array( 'colors' => $colors ) ) );
		}
		if ( 'prefs' === $group ) {
			$ask   = ! empty( $raw['confirm_delete'] );
			$saved = array( 'confirm_delete' => $ask );
			update_user_meta( get_current_user_id(), 'devenzi_video_confirm_delete', $ask ? 'yes' : 'no' );
			// Only the whole form carries this switch; "Don't ask again" at deleting sends confirm_delete alone.
			if ( ! empty( $raw['form'] ) ) {
				$saved['all_options'] = ! empty( $raw['all_options'] );
				update_user_meta( get_current_user_id(), 'devenzi_video_all_options', $saved['all_options'] ? 'yes' : 'no' );
			}
			return rest_ensure_response( array( 'saved' => $saved ) );
		}
		if ( 'appearance' === $group ) {
			$clean = Devenzi_Video_Settings::sanitize_appearance( $raw );
			update_option( Devenzi_Video_Settings::OPT_APPEARANCE, $clean );
			return self::stored( Devenzi_Video_Settings::OPT_APPEARANCE, $clean );
		}
		$clean = Devenzi_Video_Settings::sanitize_privacy( $raw );
		update_option( Devenzi_Video_Settings::OPT_PRIVACY, $clean );
		return self::stored( Devenzi_Video_Settings::OPT_PRIVACY, $clean );
	}

	/**
	 * Answers "saved" only when the option now holds the values (update_option() is false also for "no change").
	 *
	 * @param string $option Option name.
	 * @param array  $clean  Values meant to be stored.
	 * @return WP_REST_Response|WP_Error
	 */
	private static function stored( $option, array $clean ) {
		wp_cache_delete( $option, 'options' );
		if ( get_option( $option ) != $clean ) { // phpcs:ignore Universal.Operators.StrictComparisons.LooseNotEqual -- Values may come back as strings from the database.
			return new WP_Error( 'devenzi_video_not_saved', __( 'The settings could not be saved. Please try again.', 'screenroom' ), array( 'status' => 500 ) );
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
		$slug = sanitize_key( (string) $request['slug'] );
		$base = $request->get_param( 'rev' );
		if ( '' !== $slug && null !== $base ) {
			$old = Devenzi_Video_Settings::gallery( $slug );
			// Deleted in another window: saving would make it again under a new slug, so ask instead.
			if ( ! $old ) {
				return new WP_Error(
					'devenzi_video_gone',
					__( 'This gallery was deleted in the meantime.', 'screenroom' ),
					array(
						'status'  => 409,
						'trashed' => isset( Devenzi_Video_Settings::trashed()[ $slug ] ),
					)
				);
			}
			if ( ! hash_equals( (string) ( $old['rev'] ?? '' ), (string) $base ) ) {
				return new WP_Error(
					'devenzi_video_conflict',
					__( 'This gallery was saved elsewhere in the meantime.', 'screenroom' ),
					array(
						'status' => 409,
						'rev'    => (string) ( $old['rev'] ?? '' ),
					)
				);
			}
		}
		$raw          = map_deep( (array) $request->get_param( 'devenzi_video_gallery' ), array( 'Devenzi_Video_Settings', 'area' ) );
		$saved        = self::store_gallery( $slug, $raw );
		$saved['url'] = self::studio_url( $saved['slug'] );
		$saved['rev'] = (string) ( Devenzi_Video_Settings::gallery( $saved['slug'] )['rev'] ?? '' );
		return rest_ensure_response( $saved );
	}

	/**
	 * REST: changes the number of videos or the layout of a gallery from the info window. Unlike a studio save it
	 * touches nothing else – the studio form would send every switch, this sends two values.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_quick_gallery( WP_REST_Request $request ) {
		$slug = Devenzi_Video_Settings::resolve( sanitize_key( (string) $request['slug'] ) );
		$g    = $slug ? Devenzi_Video_Settings::gallery( $slug ) : null;
		if ( ! $g ) {
			return new WP_Error( 'devenzi_video_gallery', __( 'This gallery does not exist.', 'screenroom' ), array( 'status' => 404 ) );
		}
		$count  = $request->get_param( 'count' );
		$layout = (string) $request->get_param( 'layout' );
		if ( null !== $count && '' !== $count ) {
			$g['count'] = max( 1, min( Devenzi_Video_Settings::max_count(), absint( $count ) ) );
		}
		if ( '' !== $layout && in_array( $layout, Devenzi_Video_Settings::layouts(), true ) ) {
			$g['layout'] = $layout;
		}
		unset( $g['slug'] );
		Devenzi_Video_Settings::save_gallery( $slug, $g );
		Devenzi_Video_Purge::galleries( array( $slug ) );
		$items = Devenzi_Video_Sources::items( array_merge( $g, array( 'slug' => $slug ) ) );
		return rest_ensure_response(
			array(
				'count'  => (int) $g['count'],
				'layout' => $g['layout'],
				'videos' => is_array( $items ) ? count( $items ) : 0,
			)
		);
	}

	/**
	 * REST: moves a gallery to "Recently deleted".
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_delete_gallery( WP_REST_Request $request ) {
		$slug = Devenzi_Video_Settings::resolve( sanitize_key( (string) $request['slug'] ) );
		if ( ! $slug || ! Devenzi_Video_Settings::trash_gallery( $slug ) ) {
			return new WP_Error( 'devenzi_video_gallery', __( 'This gallery does not exist.', 'screenroom' ), array( 'status' => 404 ) );
		}
		Devenzi_Video_Purge::galleries( array( $slug ) );
		Devenzi_Video_Plugin::refresh_soon();
		return rest_ensure_response( array( 'deleted' => $slug ) );
	}

	/**
	 * REST: new shortcode name. Pages with the old one keep working.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_rename_gallery( WP_REST_Request $request ) {
		$old = Devenzi_Video_Settings::resolve( sanitize_key( (string) $request['slug'] ) );
		$now = Devenzi_Video_Settings::rename_gallery( $old, (string) $request->get_param( 'to' ) );
		if ( is_wp_error( $now ) ) {
			return $now;
		}
		Devenzi_Video_Purge::galleries( array( $old, $now ) );
		return rest_ensure_response(
			array(
				'slug'      => $now,
				'shortcode' => self::shortcode( $now ),
				'url'       => self::studio_url( $now ),
				'rev'       => (string) ( Devenzi_Video_Settings::gallery( $now )['rev'] ?? '' ),
			)
		);
	}

	/**
	 * REST: "Undo" after deleting.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_restore_gallery( WP_REST_Request $request ) {
		$now = Devenzi_Video_Settings::restore_gallery( sanitize_key( (string) $request['slug'] ) );
		if ( is_wp_error( $now ) ) {
			return $now;
		}
		Devenzi_Video_Purge::galleries( array( $now ) );
		Devenzi_Video_Plugin::refresh_soon();
		return rest_ensure_response(
			array(
				'restored' => $now,
				'url'      => self::studio_url( $now ),
				// Restoring saves it, so an open studio goes on from this version.
				'rev'      => (string) ( Devenzi_Video_Settings::gallery( $now )['rev'] ?? '' ),
			)
		);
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

		Devenzi_Video_Settings::trash_gallery( $slug );
		Devenzi_Video_Purge::galleries( array( $slug ) );
		Devenzi_Video_Plugin::refresh_soon();

		wp_safe_redirect( self::url( 'galleries', array( 'notice' => 'deleted' ) ) );
		exit;
	}

	/**
	 * Copies a gallery under a new name ("… (copy)") and its own shortcode; pages keep showing the original.
	 */
	public static function copy_gallery() {
		if ( ! current_user_can( self::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'screenroom' ) );
		}
		$slug = isset( $_GET['gallery'] ) ? sanitize_key( wp_unslash( $_GET['gallery'] ) ) : '';
		check_admin_referer( 'devenzi_video_copy_gallery_' . $slug );

		$all = get_option( Devenzi_Video_Settings::OPT_GALLERIES, array() );
		if ( empty( $all[ $slug ] ) || ! is_array( $all[ $slug ] ) ) {
			wp_safe_redirect( self::url( 'galleries' ) );
			exit;
		}
		$g = $all[ $slug ];
		/* translators: %s: gallery name. */
		$g['name'] = sprintf( __( '%s (copy)', 'screenroom' ), '' !== (string) ( $g['name'] ?? '' ) ? $g['name'] : $slug );
		unset( $g['slug'] );
		$new = Devenzi_Video_Settings::unique_slug( $g['name'] );
		Devenzi_Video_Settings::save_gallery( $new, $g );

		wp_safe_redirect( self::url( 'galleries', array( 'notice' => 'copied' ) ) );
		exit;
	}

	/**
	 * Link that puts a gallery on a new draft page and opens it in the editor.
	 *
	 * @param string $slug Gallery slug.
	 * @return string
	 */
	public static function make_page_url( $slug ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=devenzi_video_make_page&gallery=' . rawurlencode( $slug ) ), 'devenzi_video_make_page_' . $slug );
	}

	/**
	 * The block of a gallery as Screenroom puts it on a page: wide, as the studio shows the gallery while it is
	 * designed. As wide as the text, a grid of the studio's three columns came out as two large ones (Twenty
	 * Twenty-Five: 645 px). Themes without a wide width show it as wide as the text.
	 *
	 * @param string $slug Gallery slug.
	 * @return string
	 */
	public static function block_markup( $slug ) {
		return '<!-- wp:screenroom/videos ' . wp_json_encode(
			array(
				'gallery' => $slug,
				'align'   => 'wide',
			)
		) . ' /-->';
	}

	/**
	 * Creates a draft page that shows the gallery: with the block, or the shortcode where pages use the classic editor.
	 *
	 * @param string $slug Gallery slug.
	 * @return int|WP_Error Page ID.
	 */
	public static function page_for( $slug ) {
		$g = Devenzi_Video_Settings::gallery( $slug );
		if ( ! $g || ! current_user_can( 'edit_pages' ) ) {
			return new WP_Error( 'devenzi_video_page', __( 'This gallery cannot be put on a page: it does not exist, or you may not create pages.', 'screenroom' ), array( 'status' => 403 ) );
		}
		$content = use_block_editor_for_post_type( 'page' )
			? self::block_markup( $slug )
			: self::shortcode( $slug );
		// wp_insert_post() unslashes; the block comment holds JSON.
		return wp_insert_post(
			wp_slash(
				array(
					'post_type'    => 'page',
					'post_status'  => 'draft',
					'post_title'   => '' !== $g['name'] ? $g['name'] : __( 'Videos', 'screenroom' ),
					'post_content' => $content,
				)
			),
			true
		);
	}

	/**
	 * REST: pages to put a gallery on – the last edited first, or those whose title matches.
	 *
	 * @param WP_REST_Request $request Request (search).
	 * @return WP_REST_Response
	 */
	public static function rest_page_search( WP_REST_Request $request ) {
		$slug  = sanitize_key( (string) $request['slug'] );
		$query = new WP_Query(
			array(
				'post_type'              => 'page',
				'post_status'            => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				's'                      => sanitize_text_field( (string) $request->get_param( 'search' ) ),
				'search_columns'         => array( 'post_title' ), // The title only: a word of the text finds too much.
				'posts_per_page'         => 30,
				'orderby'                => 'modified',
				'order'                  => 'DESC',
				'no_found_rows'          => true,
				'update_post_term_cache' => false,
			)
		);
		$states = get_post_statuses();
		$out    = array();
		foreach ( $query->posts as $post ) {
			if ( ! current_user_can( 'edit_post', $post->ID ) ) {
				continue;
			}
			$out[] = array(
				'id'     => $post->ID,
				'title'  => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'screenroom' ),
				'status' => 'publish' === $post->post_status ? '' : ( isset( $states[ $post->post_status ] ) ? $states[ $post->post_status ] : $post->post_status ),
				'has'    => self::page_shows( $post->post_content, $slug ),
			);
		}
		return rest_ensure_response( $out );
	}

	/**
	 * Whether page content already holds the gallery, as block or shortcode.
	 *
	 * @param string $content Post content.
	 * @param string $slug    Gallery slug.
	 * @return bool
	 */
	private static function page_shows( $content, $slug ) {
		return (bool) preg_match( '/(?:"gallery":"|gallery=["\']?)' . preg_quote( $slug, '/' ) . '(?:["\'\s\]])/', (string) $content );
	}

	/**
	 * REST: puts the gallery at the end of a page – as a block, or the shortcode where the page is not built of blocks.
	 *
	 * @param WP_REST_Request $request Request (page).
	 * @return WP_REST_Response|WP_Error
	 */
	public static function rest_place_gallery( WP_REST_Request $request ) {
		$slug = Devenzi_Video_Settings::resolve( sanitize_key( (string) $request['slug'] ) );
		$post = get_post( absint( $request->get_param( 'page' ) ) );
		if ( ! $slug || ! Devenzi_Video_Settings::gallery( $slug ) ) {
			return new WP_Error( 'devenzi_video_gallery', __( 'This gallery does not exist.', 'screenroom' ), array( 'status' => 404 ) );
		}
		if ( ! $post || 'page' !== $post->post_type || ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error( 'devenzi_video_page', __( 'You may not edit this page.', 'screenroom' ), array( 'status' => 403 ) );
		}
		$content = (string) $post->post_content;
		if ( ! self::page_shows( $content, $slug ) ) {
			$blocks = has_blocks( $content ) || ( '' === trim( $content ) && use_block_editor_for_post( $post ) );
			$add    = $blocks
				? self::block_markup( $slug )
				: self::shortcode( $slug );
			// wp_update_post() unslashes; the block comment holds JSON.
			$done = wp_update_post(
				wp_slash(
					array(
						'ID'           => $post->ID,
						'post_content' => rtrim( $content ) . ( '' !== trim( $content ) ? "\n\n" : '' ) . $add,
					)
				),
				true
			);
			if ( is_wp_error( $done ) ) {
				return $done;
			}
		}
		return rest_ensure_response(
			array(
				'id'    => $post->ID,
				'title' => '' !== $post->post_title ? $post->post_title : __( '(no title)', 'screenroom' ),
				'view'  => (string) get_permalink( $post->ID ),
				'edit'  => (string) get_edit_post_link( $post->ID, 'raw' ),
			)
		);
	}

	/**
	 * "New page with this gallery": makes the draft and goes on to the editor.
	 */
	public static function make_page() {
		$slug = isset( $_GET['gallery'] ) ? sanitize_key( wp_unslash( $_GET['gallery'] ) ) : '';
		check_admin_referer( 'devenzi_video_make_page_' . $slug );
		$page = self::page_for( $slug );
		if ( is_wp_error( $page ) ) {
			wp_die( esc_html( $page->get_error_message() ), '', array( 'response' => 403 ) );
		}
		wp_safe_redirect( get_edit_post_link( $page, 'raw' ) );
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
