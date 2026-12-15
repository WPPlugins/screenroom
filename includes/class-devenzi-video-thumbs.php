<?php
/**
 * Local thumbnail copies, so visitors never contact Google before clicking play.
 *
 * @package Screenroom
 */

defined( 'ABSPATH' ) || exit;

/**
 * Downloads (cron/admin) and resolves (front end) thumbnail URLs.
 */
final class Devenzi_Video_Thumbs {

	const DIR = 'vsfy-thumbs';

	// Failed downloads [ id => time ] back off, so the catch-up never stalls on a deleted video.
	// Pictures no gallery needs any more: video ID => since when. They go after GRACE.
	const OPT_UNUSED = 'devenzi_video_thumb_unused';
	const GRACE      = 7 * DAY_IN_SECONDS;
	const OPT_FAILS  = 'devenzi_video_thumb_fails';
	const FAIL_PAUSE = 30 * MINUTE_IN_SECONDS;
	// A copy is checked against YouTube once a day: an unchanged picture is answered with "304 Not Modified"
	// and no image, so a new one arrives within a day at almost no cost.
	const REFRESH    = DAY_IN_SECONDS;
	const OPT_TAGS   = 'devenzi_video_thumb_tags'; // [ file name => [ variant, ETag ] ].

	/**
	 * Upload directory info for thumbnails.
	 *
	 * @return array [ path, url ]
	 */
	private static function location() {
		$uploads = wp_upload_dir( null, false );
		return array(
			'path' => trailingslashit( $uploads['basedir'] ) . self::DIR,
			'url'  => trailingslashit( $uploads['baseurl'] ) . self::DIR,
		);
	}

	/**
	 * File name of a thumbnail.
	 *
	 * @param string $id   Video ID.
	 * @param string $size large|small.
	 * @return string
	 */
	private static function file( $id, $size ) {
		return preg_replace( '~[^A-Za-z0-9_-]~', '', $id ) . ( 'small' === $size ? '-s' : '' ) . '.jpg';
	}

	/**
	 * Whether a local copy exists.
	 *
	 * @param string $id   Video ID.
	 * @param string $size large|small.
	 * @return bool
	 */
	public static function exists( $id, $size ) {
		$loc = self::location();
		return file_exists( $loc['path'] . '/' . self::file( $id, $size ) );
	}

	/**
	 * Whether a local copy exists and was checked against YouTube within REFRESH; an older one is checked in the
	 * background and serves until then.
	 *
	 * @param string $id   Video ID.
	 * @param string $size large|small.
	 * @return bool
	 */
	public static function fresh( $id, $size ) {
		$loc  = self::location();
		$path = $loc['path'] . '/' . self::file( $id, $size );
		return file_exists( $path ) && time() - (int) filemtime( $path ) < self::REFRESH;
	}

	/**
	 * Thumbnail URL for the front end. Returns '' when local thumbnails are required but missing. With local
	 * thumbnails switched off, the picture comes from YouTube even where a copy is left from before.
	 *
	 * @param string $id          Video ID.
	 * @param string $size        large|small.
	 * @param bool   $allow_remote Allow YouTube URLs (admin preview or local thumbnails disabled).
	 * @return string
	 */
	public static function url( $id, $size, $allow_remote = false ) {
		$loc     = self::location();
		$privacy = Devenzi_Video_Settings::privacy();
		if ( $privacy['local_thumbs'] && self::exists( $id, $size ) ) {
			return $loc['url'] . '/' . self::file( $id, $size );
		}
		if ( $privacy['local_thumbs'] && ! $allow_remote ) {
			return '';
		}

		return 'https://i.ytimg.com/vi/' . rawurlencode( $id ) . '/' . ( 'small' === $size ? 'mqdefault' : 'hqdefault' ) . '.jpg';
	}

	/**
	 * Real width of the large picture url() gives, for the srcset: the local copy is the best YouTube had
	 * (maxres 1280, sd 640, hq 480), the picture from YouTube is hqdefault (480). hqdefault is the largest one every
	 * video has; for a Short it holds the portrait frame at full height (360 px), twice that of mqdefault.
	 *
	 * @param string $id Video ID.
	 * @return int
	 */
	public static function width( $id ) {
		if ( ! Devenzi_Video_Settings::privacy()['local_thumbs'] || ! self::exists( $id, 'large' ) ) {
			return 480;
		}
		$widths = array(
			'maxresdefault' => 1280,
			'sddefault'     => 640,
			'hqdefault'     => 480,
		);
		$tags   = (array) get_option( self::OPT_TAGS, array() );
		$name   = self::file( $id, 'large' );
		return isset( $tags[ $name ][0], $widths[ $tags[ $name ][0] ] ) ? $widths[ $tags[ $name ][0] ] : 640;
	}

	/**
	 * Videos lacking a local thumbnail or with one not checked within REFRESH, excluding recent failures.
	 *
	 * @param array $ids Video IDs.
	 * @return string[]
	 */
	public static function missing( array $ids ) {
		if ( ! Devenzi_Video_Settings::privacy()['local_thumbs'] ) {
			return array();
		}
		$fails = (array) get_option( self::OPT_FAILS, array() );
		$out   = array();
		foreach ( array_unique( $ids ) as $id ) {
			if ( isset( $fails[ $id ] ) && $fails[ $id ] > time() - self::FAIL_PAUSE ) {
				continue;
			}
			if ( ! self::fresh( $id, 'large' ) || ! self::fresh( $id, 'small' ) ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	/**
	 * Downloads missing thumbnails.
	 *
	 * @param array $ids    Video IDs, by priority.
	 * @param int   $limit  Maximum videos per run.
	 * @param float $budget Time limit in seconds; 0 for none.
	 * @return int Number of videos processed.
	 */
	public static function download( array $ids, $limit = 25, $budget = 0 ) {
		$todo = array_slice( self::missing( $ids ), 0, max( 0, (int) $limit ) );
		if ( ! $todo ) {
			return 0;
		}

		$loc = self::location();
		if ( ! wp_mkdir_p( $loc['path'] ) ) {
			return 0;
		}

		// Prevent directory listing.
		if ( ! file_exists( $loc['path'] . '/index.php' ) ) {
			self::write_index( $loc['path'] . '/index.php' );
		}

		$end   = $budget > 0 ? microtime( true ) + $budget : 0;
		$fails = (array) get_option( self::OPT_FAILS, array() );
		$was   = $fails;
		$tags  = (array) get_option( self::OPT_TAGS, array() );
		$had   = $tags;
		$done  = 0;
		// Per-request timeout: 10 s or the remaining budget; 0 leaves the rest to the background.
		$timeout = function () use ( $end ) {
			if ( ! $end ) {
				return 10;
			}
			$left = $end - microtime( true );
			return $left < 1 ? 0 : (int) min( 10, floor( $left ) );
		};
		foreach ( $todo as $id ) {
			if ( ! $timeout() ) {
				break;
			}
			++$done;

			if ( ! self::fresh( $id, 'large' ) ) {
				$name = self::file( $id, 'large' );
				$t    = $timeout();
				// A copy known to YouTube is only asked whether it changed; else best quality first (not every video
				// has maxres or sd). A failed fetch keeps the old copy.
				$tag = $t && isset( $tags[ $name ][1] ) && '' !== $tags[ $name ][1] && self::exists( $id, 'large' ) ? self::fetch_image( $id, $tags[ $name ][0], $loc['path'] . '/' . $name, $t, $tags[ $name ][1] ) : false;
				if ( false !== $tag ) {
					$tags[ $name ][1] = $tag;
				} else {
					foreach ( array( 'maxresdefault', 'sddefault', 'hqdefault' ) as $variant ) {
						$t   = $timeout();
						$tag = $t ? self::fetch_image( $id, $variant, $loc['path'] . '/' . $name, $t ) : false;
						if ( false !== $tag ) {
							$tags[ $name ] = array( $variant, $tag );
						}
						if ( ! $t || false !== $tag ) {
							break;
						}
					}
				}
			}
			$t = $timeout();
			if ( $t && ! self::fresh( $id, 'small' ) ) {
				$name  = self::file( $id, 'small' );
				$known = isset( $tags[ $name ][1] ) && self::exists( $id, 'small' ) ? (string) $tags[ $name ][1] : '';
				$tag   = self::fetch_image( $id, 'mqdefault', $loc['path'] . '/' . $name, $t, $known );
				if ( false !== $tag ) {
					$tags[ $name ] = array( 'mqdefault', $tag );
				}
			}

			if ( self::fresh( $id, 'large' ) && self::fresh( $id, 'small' ) ) {
				unset( $fails[ $id ] );
			} elseif ( $timeout() ) {
				$fails[ $id ] = time(); // A real failure, not a budget timeout.
			}
		}
		if ( $fails !== $was ) {
			update_option( self::OPT_FAILS, $fails, false );
		}
		if ( $tags !== $had ) {
			update_option( self::OPT_TAGS, $tags, false );
		}

		return $done;
	}

	/**
	 * Downloads one image and validates it. With the ETag of the copy, YouTube answers "304 Not Modified" for an
	 * unchanged picture: the copy stays and counts as checked.
	 *
	 * @param string $id      Video ID.
	 * @param string $variant YouTube thumbnail name.
	 * @param string $target  Target path.
	 * @param int    $timeout Seconds the request may take.
	 * @param string $etag    ETag of the copy at $target, or ''.
	 * @return string|false The ETag of the picture now at $target ('' when YouTube sent none), false on failure.
	 */
	private static function fetch_image( $id, $variant, $target, $timeout = 10, $etag = '' ) {
		$tmp      = $target . '.part';
		$response = wp_remote_get(
			'https://i.ytimg.com/vi/' . rawurlencode( $id ) . '/' . $variant . '.jpg',
			array(
				'timeout'  => $timeout,
				'stream'   => true,
				'filename' => $tmp,
				'headers'  => '' !== $etag ? array( 'If-None-Match' => $etag ) : array(),
			)
		);

		$code = is_wp_error( $response ) ? 0 : (int) wp_remote_retrieve_response_code( $response );
		if ( 304 === $code && '' !== $etag && file_exists( $target ) ) {
			wp_delete_file( $tmp );
			global $wp_filesystem;
			if ( ! function_exists( 'WP_Filesystem' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			if ( WP_Filesystem() && $wp_filesystem ) {
				$wp_filesystem->touch( $target ); // Checked today.
			}
			return $etag;
		}
		$ok = 200 === $code;

		if ( $ok ) {
			$info = wp_getimagesize( $tmp );
			// YouTube serves a 120×90 grey placeholder for missing variants.
			$ok = $info && IMAGETYPE_JPEG === $info[2] && $info[0] > 120;
		}

		if ( $ok ) {
			$ok = copy( $tmp, $target );
		}
		wp_delete_file( $tmp );

		return $ok ? (string) wp_remote_retrieve_header( $response, 'etag' ) : false;
	}

	/**
	 * Writes a silent index.php.
	 *
	 * @param string $path File path.
	 */
	private static function write_index( $path ) {
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( WP_Filesystem() && $wp_filesystem ) {
			$wp_filesystem->put_contents( $path, "<?php\n// Silence is golden.\n", FS_CHMOD_FILE );
		}
	}

	/**
	 * Number and total size of stored thumbnails.
	 *
	 * @return array [ count, bytes ]
	 */
	public static function stats() {
		$loc   = self::location();
		$files = glob( $loc['path'] . '/*.jpg' );
		$bytes = 0;
		foreach ( (array) $files as $file ) {
			$bytes += (int) filesize( $file );
		}
		return array(
			'count' => is_array( $files ) ? count( $files ) : 0,
			'bytes' => $bytes,
		);
	}

	/**
	 * Deletes thumbnails no gallery uses any more.
	 *
	 * @param array $keep Video IDs still in use.
	 */
	public static function prune( array $keep ) {
		$loc    = self::location();
		$keep   = array_flip( $keep );
		$unused = (array) get_option( self::OPT_UNUSED, array() );
		$now    = time();
		$seen   = array();
		// Cached pages can still show a picture for a while, so one no gallery needs waits GRACE before it goes.
		foreach ( (array) glob( $loc['path'] . '/*.jpg' ) as $file ) {
			$id = preg_replace( '~-s$~', '', basename( $file, '.jpg' ) );
			if ( isset( $keep[ $id ] ) ) {
				continue;
			}
			if ( ! isset( $unused[ $id ] ) ) {
				$unused[ $id ] = $now;
			}
			if ( $now - (int) $unused[ $id ] > self::GRACE ) {
				wp_delete_file( $file );
			} else {
				$seen[ $id ] = true;
			}
		}
		$tags = (array) get_option( self::OPT_TAGS, array() );
		$left = array_filter(
			$tags,
			static function ( $name ) use ( $loc ) {
				return file_exists( $loc['path'] . '/' . $name );
			},
			ARRAY_FILTER_USE_KEY
		);
		if ( count( $left ) !== count( $tags ) ) {
			update_option( self::OPT_TAGS, $left, false );
		}
		// Back in use, or gone: no longer waiting.
		$unused = array_intersect_key( $unused, $seen );
		update_option( self::OPT_UNUSED, $unused, false );
		$fails = (array) get_option( self::OPT_FAILS, array() );
		$left  = array_intersect_key( $fails, $keep );
		if ( count( $left ) !== count( $fails ) ) {
			update_option( self::OPT_FAILS, $left, false );
		}
	}

	/**
	 * Removes the whole thumbnail directory (uninstall).
	 */
	public static function delete_all() {
		global $wp_filesystem;
		$loc = self::location();
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( WP_Filesystem() && $wp_filesystem && $wp_filesystem->is_dir( $loc['path'] ) ) {
			$wp_filesystem->delete( $loc['path'], true );
		}
	}
}
