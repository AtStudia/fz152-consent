<?php
/**
 * GitHub release based updates.
 *
 * @package FZ152_Consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Integrates GitHub releases into WordPress plugin updates.
 */
class FZ152_Updater {

	const REPO      = 'AtStudia/fz152-consent';
	const SLUG      = 'fz152-consent';
	const ASSET     = 'fz152-consent.zip';
	const TRANSIENT = 'fz152_github_release';

	/**
	 * Whether core's last plugin update request to WordPress.org failed.
	 *
	 * @var bool
	 */
	private static $core_check_failed = false;

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_filter( 'update_plugins_github.com', array( __CLASS__, 'check_update' ), 10, 3 );
		add_filter( 'plugins_api', array( __CLASS__, 'plugin_info' ), 20, 3 );
		add_filter( 'upgrader_source_selection', array( __CLASS__, 'fix_source' ), 10, 4 );
		add_action( 'upgrader_process_complete', array( __CLASS__, 'clear_cache' ), 10, 2 );
		add_action( 'load-update-core.php', array( __CLASS__, 'maybe_force_check' ), 5 );
		add_action( 'http_api_debug', array( __CLASS__, 'watch_core_check' ), 10, 5 );
		foreach ( array( 'load-plugins.php', 'load-update.php', 'load-update-core.php', 'wp_update_plugins' ) as $hook ) {
			add_action( $hook, array( __CLASS__, 'fallback_check' ), 20 );
		}
	}

	/**
	 * Plugin basename.
	 *
	 * @return string
	 */
	private static function basename() {
		return plugin_basename( FZ152_FILE );
	}

	/**
	 * Repository URL.
	 *
	 * @return string
	 */
	private static function repo_url() {
		return 'https://github.com/' . self::REPO;
	}

	/**
	 * Returns the latest release, cached.
	 *
	 * @return array|false
	 */
	public static function get_release() {
		$cached = get_site_transient( self::TRANSIENT );
		if ( is_array( $cached ) ) {
			return empty( $cached['version'] ) ? false : $cached;
		}

		$release = self::fetch_release();
		if ( false === $release ) {
			// Remember failures briefly so an unavailable API is not hit on every request.
			set_site_transient( self::TRANSIENT, array( 'version' => '' ), 15 * MINUTE_IN_SECONDS );
			return false;
		}

		// Shorter than core's hourly check on the Plugins screen, so each of those checks sees new releases.
		set_site_transient( self::TRANSIENT, $release, 30 * MINUTE_IN_SECONDS );
		return $release;
	}

	/**
	 * Fetches the latest release from GitHub.
	 *
	 * @return array|false
	 */
	private static function fetch_release() {
		$response = wp_safe_remote_get(
			'https://api.github.com/repos/' . self::REPO . '/releases/latest',
			array(
				'timeout' => 10,
				'headers' => array(
					'Accept'     => 'application/vnd.github+json',
					'User-Agent' => 'fz152-consent/' . FZ152_VERSION,
				),
			)
		);

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return false;
		}

		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( ! is_array( $data ) || empty( $data['tag_name'] ) || ! empty( $data['draft'] ) || ! empty( $data['prerelease'] ) ) {
			return false;
		}

		$version = ltrim( (string) $data['tag_name'], 'vV' );
		if ( ! preg_match( '/^\d+(\.\d+){0,3}$/', $version ) ) {
			return false;
		}

		// Only the dedicated asset has the right folder layout; the source zipball does not.
		$package = '';
		$prefix  = self::repo_url() . '/releases/download/';
		foreach ( isset( $data['assets'] ) && is_array( $data['assets'] ) ? $data['assets'] : array() as $asset ) {
			if ( isset( $asset['name'], $asset['browser_download_url'] ) && self::ASSET === $asset['name'] && 0 === strpos( (string) $asset['browser_download_url'], $prefix ) ) {
				$package = esc_url_raw( $asset['browser_download_url'], array( 'https' ) );
				break;
			}
		}
		if ( '' === $package ) {
			return false;
		}

		return array(
			'version'   => $version,
			'package'   => $package,
			'url'       => isset( $data['html_url'] ) ? esc_url_raw( $data['html_url'] ) : self::repo_url(),
			'body'      => isset( $data['body'] ) ? (string) $data['body'] : '',
			'published' => isset( $data['published_at'] ) ? (string) $data['published_at'] : '',
		);
	}

	/**
	 * Provides update data to WordPress.
	 *
	 * @param array|false $update      Update data.
	 * @param array       $plugin_data Plugin headers.
	 * @param string      $plugin_file Plugin file.
	 * @return array|false
	 */
	public static function check_update( $update, $plugin_data, $plugin_file ) {
		if ( self::basename() !== $plugin_file ) {
			return $update;
		}

		$release = self::get_release();
		if ( false === $release ) {
			return $update;
		}

		return array(
			'slug'         => self::SLUG,
			'version'      => $release['version'],
			'url'          => $release['url'],
			'package'      => $release['package'],
			'requires'     => '5.8',
			'requires_php' => '7.4',
		);
	}

	/**
	 * Provides the plugin details modal.
	 *
	 * @param false|object|array $result Result.
	 * @param string             $action Action.
	 * @param object             $args   Args.
	 * @return false|object|array
	 */
	public static function plugin_info( $result, $action, $args ) {
		if ( 'plugin_information' !== $action || ! isset( $args->slug ) || self::SLUG !== $args->slug ) {
			return $result;
		}

		$release = self::get_release();
		$notes   = $release && '' !== trim( $release['body'] ) ? wpautop( esc_html( $release['body'] ) ) : '<p>Нет описания изменений.</p>';

		return (object) array(
			'name'          => 'Согласие 152-ФЗ',
			'slug'          => self::SLUG,
			'version'       => $release ? $release['version'] : FZ152_VERSION,
			'author'        => '<a href="https://github.com/AtStudia">AtStudia</a>',
			'homepage'      => self::repo_url(),
			'requires'      => '5.8',
			'requires_php'  => '7.4',
			'last_updated'  => $release ? $release['published'] : '',
			'download_link' => $release ? $release['package'] : '',
			'sections'      => array(
				'description' => '<p>Баннер согласия на использование cookie и Яндекс.Метрики и обязательное согласие на обработку персональных данных в формах.</p>',
				'changelog'   => $notes,
			),
		);
	}

	/**
	 * Makes sure the update is installed into the fz152-consent folder.
	 *
	 * @param string|WP_Error $source        Source directory.
	 * @param string          $remote_source Remote source directory.
	 * @param WP_Upgrader     $upgrader      Upgrader.
	 * @param array           $hook_extra    Extra data.
	 * @return string|WP_Error
	 */
	public static function fix_source( $source, $remote_source, $upgrader, $hook_extra = array() ) {
		if ( is_wp_error( $source ) || empty( $hook_extra['plugin'] ) || self::basename() !== $hook_extra['plugin'] ) {
			return $source;
		}

		global $wp_filesystem;
		$target = trailingslashit( $remote_source ) . self::SLUG . '/';
		if ( untrailingslashit( $source ) === untrailingslashit( $target ) || ! $wp_filesystem ) {
			return $source;
		}

		if ( ! $wp_filesystem->exists( trailingslashit( $source ) . 'fz152-consent.php' ) ) {
			return new WP_Error( 'fz152_invalid_package', 'Пакет обновления не содержит плагин fz152-consent.' );
		}

		if ( untrailingslashit( $source ) === untrailingslashit( $remote_source ) ) {
			if ( ! $wp_filesystem->mkdir( $target ) ) {
				return new WP_Error( 'fz152_rename_failed', 'Не удалось подготовить пакет обновления.' );
			}
			foreach ( (array) $wp_filesystem->dirlist( $source ) as $name => $item ) {
				if ( self::SLUG !== $name && ! $wp_filesystem->move( trailingslashit( $source ) . $name, $target . $name, true ) ) {
					return new WP_Error( 'fz152_rename_failed', 'Не удалось подготовить пакет обновления.' );
				}
			}
			return $target;
		}

		if ( ! $wp_filesystem->move( $source, $target, true ) ) {
			return new WP_Error( 'fz152_rename_failed', 'Не удалось подготовить пакет обновления.' );
		}
		return $target;
	}

	/**
	 * Clears the cached release after an update.
	 *
	 * @param WP_Upgrader $upgrader Upgrader.
	 * @param array       $options  Options.
	 */
	public static function clear_cache( $upgrader, $options ) {
		if ( isset( $options['type'] ) && 'plugin' === $options['type'] ) {
			delete_site_transient( self::TRANSIENT );
		}
	}

	/**
	 * Refreshes the release when the admin forces an update check.
	 */
	public static function maybe_force_check() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Core's force-check link carries no nonce.
		if ( ! empty( $_GET['force-check'] ) && current_user_can( 'update_plugins' ) ) {
			delete_site_transient( self::TRANSIENT );

			// Core only forces its own version check, so expire the plugin check as well.
			if ( ! self::core_check_enabled( 'load-update-core.php' ) ) {
				return;
			}
			$updates = get_site_transient( 'update_plugins' );
			if ( is_object( $updates ) ) {
				$updates->last_checked = 0;
				set_site_transient( 'update_plugins', $updates );
			}
		}
	}

	/**
	 * Whether core's plugin update check is still attached to a hook.
	 *
	 * @param string $hook Hook name.
	 * @return bool
	 */
	private static function core_check_enabled( $hook ) {
		return false !== has_action( $hook, 'wp_update_plugins' );
	}

	/**
	 * Records whether core's request to WordPress.org failed.
	 *
	 * @param array|WP_Error $response Response.
	 * @param string         $context  Context.
	 * @param string         $class    Transport class.
	 * @param array          $args     Request args.
	 * @param string         $url      URL.
	 */
	public static function watch_core_check( $response, $context, $class, $args, $url ) {
		if ( 'response' !== $context || false === strpos( (string) $url, 'api.wordpress.org/plugins/update-check/' ) ) {
			return;
		}
		if ( is_wp_error( $response ) && 'http_request_not_executed' === $response->get_error_code() ) {
			self::$core_check_failed = false;
			return;
		}
		self::$core_check_failed = is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response );
	}

	/**
	 * Adds the update when core ran its check but could not reach WordPress.org.
	 */
	public static function fallback_check() {
		if ( wp_installing() || ! self::$core_check_failed || ! self::core_check_enabled( current_action() ) ) {
			return;
		}
		self::$core_check_failed = false;
		$file    = self::basename();
		$updates = get_site_transient( 'update_plugins' );
		if ( ! is_object( $updates ) ) {
			return;
		}
		$response  = isset( $updates->response ) && is_array( $updates->response ) ? $updates->response : array();
		$no_update = isset( $updates->no_update ) && is_array( $updates->no_update ) ? $updates->no_update : array();
		if ( ( isset( $response[ $file ] ) || isset( $no_update[ $file ] ) ) && false !== get_site_transient( self::TRANSIENT ) ) {
			return;
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$plugins = get_plugins();
		if ( ! isset( $plugins[ $file ] ) ) {
			return;
		}

		$update = self::check_update( false, $plugins[ $file ], $file );
		if ( ! $update ) {
			return;
		}
		$update              = (object) $update;
		$update->id          = $plugins[ $file ]['UpdateURI'];
		$update->plugin      = $file;
		$update->new_version = $update->version;

		unset( $response[ $file ], $no_update[ $file ] );
		if ( version_compare( $update->new_version, $plugins[ $file ]['Version'], '>' ) ) {
			$response[ $file ] = $update;
		} else {
			$no_update[ $file ] = $update;
		}
		$updates->response  = $response;
		$updates->no_update = $no_update;
		set_site_transient( 'update_plugins', $updates );
	}
}
