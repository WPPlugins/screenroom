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
	 * Thumbnail URL for the front end. Returns '' when local thumbnails are required but missing.
	 *
	 * @param string $id          Video ID.
	 * @param string $size        large|small.
	 * @param bool   $allow_remote Allow YouTube URLs (admin preview or local thumbnails disabled).
	 * @return string
	 */
	public static function url( $id, $size, $allow_remote = false ) {
		$loc = self::location();
		if ( self::exists( $id, $size ) ) {
			return $loc['url'] . '/' . self::file( $id, $size );
		}

		$privacy = Devenzi_Video_Settings::privacy();
		if ( $privacy['local_thumbs'] && ! $allow_remote ) {
			return '';
		}

		return 'https://i.ytimg.com/vi/' . rawurlencode( $id ) . '/' . ( 'small' === $size ? 'mqdefault' : 'hqdefault' ) . '.jpg';
	}

	/**
	 * Videos lacking a local thumbnail, excluding recent failures.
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
			if ( ! self::exists( $id, 'large' ) || ! self::exists( $id, 'small' ) ) {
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

			if ( ! self::exists( $id, 'large' ) ) {
				// Best quality first; not every video has maxres or sd.
				foreach ( array( 'maxresdefault', 'sddefault', 'hqdefault' ) as $variant ) {
					$t = $timeout();
					if ( ! $t || self::fetch_image( $id, $variant, $loc['path'] . '/' . self::file( $id, 'large' ), $t ) ) {
						break;
					}
				}
			}
			$t = $timeout();
			if ( $t && ! self::exists( $id, 'small' ) ) {
				self::fetch_image( $id, 'mqdefault', $loc['path'] . '/' . self::file( $id, 'small' ), $t );
			}

			if ( self::exists( $id, 'large' ) && self::exists( $id, 'small' ) ) {
				unset( $fails[ $id ] );
			} elseif ( $timeout() ) {
				$fails[ $id ] = time(); // A real failure, not a budget timeout.
			}
		}
		if ( $fails !== $was ) {
			update_option( self::OPT_FAILS, $fails, false );
		}

		return $done;
	}

	/**
	 * Downloads one image and validates it.
	 *
	 * @param string $id      Video ID.
	 * @param string $variant YouTube thumbnail name.
	 * @param string $target  Target path.
	 * @param int    $timeout Seconds the request may take.
	 * @return bool
	 */
	private static function fetch_image( $id, $variant, $target, $timeout = 10 ) {
		$tmp      = $target . '.part';
		$response = wp_remote_get(
			'https://i.ytimg.com/vi/' . rawurlencode( $id ) . '/' . $variant . '.jpg',
			array(
				'timeout'  => $timeout,
				'stream'   => true,
				'filename' => $tmp,
			)
		);

		$ok = ! is_wp_error( $response ) && 200 === (int) wp_remote_retrieve_response_code( $response );

		if ( $ok ) {
			$info = wp_getimagesize( $tmp );
			// YouTube serves a 120×90 grey placeholder for missing variants.
			$ok = $info && IMAGETYPE_JPEG === $info[2] && $info[0] > 120;
		}

		if ( $ok ) {
			$ok = copy( $tmp, $target );
		}
		wp_delete_file( $tmp );

		return $ok;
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
