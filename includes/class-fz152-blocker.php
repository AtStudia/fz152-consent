<?php
/**
 * Server-side neutralization of tracking scripts.
 *
 * @package FZ152_Consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Rewrites tracking scripts in the page HTML so the browser decides whether to run them.
 */
class FZ152_Blocker {

	/**
	 * Whether the buffer was started.
	 *
	 * @var bool
	 */
	private static $buffering = false;

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'init', array( __CLASS__, 'expire_cookies' ), 1 );
		add_action( 'template_redirect', array( __CLASS__, 'start_buffer' ), 1 );
		add_filter( 'script_loader_tag', array( __CLASS__, 'filter_script_tag' ), 99 );
	}

	/**
	 * Known analytics and advertising script sources.
	 *
	 * @return string[]
	 */
	public static function sources() {
		$sources = array(
			'mc.yandex.',
			'yandex.ru/metrika',
			'yandex.ru/watch',
			'yastatic.net/metrika',
			'an.yandex.ru/system',
			'googletagmanager.com',
			'google-analytics.com',
			'googlesyndication.com',
			'doubleclick.net',
			'googleadservices.com',
			'connect.facebook.net',
			'facebook.com/tr',
			'top-fwz1.mail.ru',
			'top.mail.ru',
			'vk.com/rtrg',
			'top100.rambler.ru',
			'counter.rambler.ru',
			'static.hotjar.com',
			'clarity.ms',
			'analytics.tiktok.com',
			'mc.webvisor.org',
			'cdn.roistat.com',
			'mod.calltouch.ru',
			'app.comagic.ru',
			'counter.yadro.ru',
			'liveinternet.ru',
			'cdn.mxpnl.com',
			'cdn.amplitude.com',
			'cdn.segment.com',
			'js.hs-scripts.com',
			'snap.licdn.com',
			'bat.bing.com',
			'plausible.io/js',
			'matomo.js',
			'piwik.js',
			'stats.wp.com',
			'pixel.wp.com',
			'wc-analytics',
			'order-attribution',
			'sourcebuster',
		);
		return array_values( (array) apply_filters( 'fz152_tracker_sources', array_merge( $sources, FZ152_Settings::lines( 'extra_scripts' ) ) ) );
	}

	/**
	 * Markers of inline tracking snippets.
	 *
	 * @return string[]
	 */
	public static function inline_markers() {
		$markers = array(
			'Ya.Metrika',
			'Ya.Metrika2',
			'yaCounter',
			'yandex_metrika',
			'gtag(',
			'GoogleAnalyticsObject',
			'fbq(',
			'_tmr.push',
			'_tmr =',
			'_tmr=',
			'VK.Retargeting',
			'VK.Goal',
			'_hjSettings',
			'ttq.load',
			'_paq.push',
			'_gaq.push',
			'wc_order_attribution',
		);
		return array_values( (array) apply_filters( 'fz152_tracker_inline_markers', $markers ) );
	}

	/**
	 * Strictly necessary cookies. A trailing * matches a prefix.
	 *
	 * @return string[]
	 */
	public static function allowed_cookies() {
		$cookies = array(
			'fz152_*',
			'wordpress_*',
			'wordpresspass*',
			'wordpressuser*',
			'wp-settings-*',
			'wp_lang',
			'wp-postpass_*',
			'wp_woocommerce_session_*',
			'woocommerce_*',
			'wp_wc_*',
			'wc_cart_created',
			'edd_*',
			'PHPSESSID',
			'JSESSIONID',
			'sessionid',
			'csrf*',
			'_csrf*',
			'XSRF-TOKEN',
			'__cf_bm',
			'cf_clearance',
			'__cflb',
			'cf_chl_*',
			'__cfruid',
			'_cfuvid',
			'_GRECAPTCHA',
			'__stripe_mid',
			'__stripe_sid',
			'pll_language',
			'wp-wpml_*',
			'wpml_*',
			'trp_language',
			'wmc_current_currency*',
			'wcml_client_currency*',
			'bp-*',
			'bp_*',
			'user_switched_*',
			'memberpress_*',
			'learndash_*',
			'lifterlms_*',
			'_lscache_vary',
			'wp_cache_*',
			'cookielawinfo*',
			'cookieyes*',
			'cmplz_*',
			'CookieConsent',
			'moove_gdpr_*',
			'viewed_cookie_policy',
			'cookie_notice_accepted',
		);
		return array_values( (array) apply_filters( 'fz152_allowed_cookies', array_merge( $cookies, FZ152_Settings::lines( 'allowed_cookies' ) ) ) );
	}

	/**
	 * Known tracking cookie prefixes.
	 *
	 * @return string[]
	 */
	public static function tracking_cookies() {
		return array( '_ym', 'yandexuid', 'yabs-', 'yuidss', 'i_ym', '_ga', '_gid', '_gat', '_gcl', '__utm', '_fbp', '_fbc', 'tmr_', 'rb_sync', 'sbjs_', 'tk_', '_hj', '_clck', '_clsk', '_ttp', '_tt_', 'roistat', '_ct', 'call_s', 'comagic', '_pk_', 'mp_', 'amplitude', 'ajs_', 'hubspotutk', '__hs', '_uetsid', '_uetvid', 'li_fat_id', 'top100', 'ruid' );
	}

	/**
	 * Whether a cookie name belongs to a known tracker.
	 *
	 * @param string $name Cookie name.
	 * @return bool
	 */
	public static function is_tracking_cookie( $name ) {
		foreach ( self::tracking_cookies() as $prefix ) {
			if ( 0 === strpos( $name, $prefix ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a cookie name is strictly necessary.
	 *
	 * @param string $name Cookie name.
	 * @return bool
	 */
	public static function is_allowed_cookie( $name ) {
		foreach ( self::allowed_cookies() as $rule ) {
			if ( '*' === substr( $rule, -1 ) ) {
				if ( 0 === strpos( $name, substr( $rule, 0, -1 ) ) ) {
					return true;
				}
			} elseif ( $rule === $name ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Expires non-essential cookies on the server for visitors who rejected.
	 */
	public static function expire_cookies() {
		if ( headers_sent() || wp_doing_cron() || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
			return;
		}
		$choice = isset( $_COOKIE['fz152_consent'] ) ? sanitize_key( wp_unslash( $_COOKIE['fz152_consent'] ) ) : '';
		if ( 'rejected' !== $choice ) {
			return;
		}

		$host    = wp_parse_url( home_url(), PHP_URL_HOST );
		$domains = array( '' );
		if ( $host && ! filter_var( $host, FILTER_VALIDATE_IP ) ) {
			$parts = explode( '.', $host );
			for ( $i = 0; $i < count( $parts ) - 1; $i++ ) {
				$domains[] = '.' . implode( '.', array_slice( $parts, $i ) );
			}
		}

		foreach ( array_keys( $_COOKIE ) as $name ) {
			$name = (string) $name;
			if ( self::is_allowed_cookie( $name ) || ! preg_match( '/^[A-Za-z0-9_\-.%]+$/', $name ) || ! self::is_tracking_cookie( $name ) ) {
				continue;
			}
			foreach ( $domains as $domain ) {
				setcookie( $name, '', time() - YEAR_IN_SECONDS, '/', $domain, is_ssl(), false );
			}
		}
	}

	/**
	 * Starts output buffering for frontend HTML pages.
	 */
	public static function start_buffer() {
		if ( ! FZ152_Frontend::is_enabled() ) {
			return;
		}
		self::$buffering = true;
		ob_start( array( __CLASS__, 'filter_html' ) );
	}

	/**
	 * Neutralizes enqueued tracking scripts when buffering is unavailable.
	 *
	 * @param string $tag Script tag.
	 * @return string
	 */
	public static function filter_script_tag( $tag ) {
		if ( self::$buffering || ! FZ152_Frontend::is_enabled() ) {
			return $tag;
		}
		return self::neutralize_scripts( $tag );
	}

	/**
	 * Output buffer callback.
	 *
	 * @param string $html Page HTML.
	 * @return string
	 */
	public static function filter_html( $html ) {
		if ( ! is_string( $html ) || false === stripos( $html, '<head' ) || false === stripos( $html, '</html>' ) ) {
			return $html;
		}

		$html = self::neutralize_scripts( $html );

		// Resource hints that would fetch trackers early.
		$html = preg_replace_callback(
			'/<link\b[^>]*>/i',
			function ( $m ) {
				$tag = $m[0];
				if ( preg_match( '/\brel\s*=\s*["\']?(preload|prefetch|modulepreload|preconnect|dns-prefetch)\b/i', $tag ) && self::matches_source( $tag ) ) {
					return '';
				}
				return $tag;
			},
			$html
		);

		// Tracking pixels inside noscript cannot respect a client-side choice.
		$html = preg_replace_callback(
			'/<noscript\b[^>]*>(.*?)<\/noscript>/is',
			function ( $m ) {
				return self::matches_source( $m[1] ) ? '' : $m[0];
			},
			$html
		);

		// Tracking pixels and iframes.
		$html = preg_replace_callback(
			'/<(img|iframe)\b([^>]*)>/i',
			function ( $m ) {
				if ( ! preg_match( '/\ssrc\s*=\s*(["\'])(.*?)\1/i', $m[2], $src ) || ! self::matches_source( $src[2] ) ) {
					return $m[0];
				}
				$attrs = str_replace( $src[0], ' data-fz152-src="' . esc_attr( html_entity_decode( $src[2] ) ) . '"', $m[2] );
				return '<' . $m[1] . $attrs . '>';
			},
			$html
		);

		// Move the consent bootstrap to the very top of <head>.
		$bootstrap = FZ152_Frontend::bootstrap_tag();
		$pos       = strpos( $html, $bootstrap );
		if ( false !== $pos ) {
			$html = substr_replace( $html, '', $pos, strlen( $bootstrap ) );
			$html = preg_replace_callback(
				'/<head\b[^>]*>/i',
				function ( $m ) use ( $bootstrap ) {
					return $m[0] . $bootstrap;
				},
				$html,
				1
			);
		}

		return $html;
	}

	/**
	 * Neutralizes tracking scripts in a fragment.
	 *
	 * @param string $html HTML.
	 * @return string
	 */
	public static function neutralize_scripts( $html ) {
		$result = preg_replace_callback(
			'/<script\b([^>]*)>(.*?)<\/script>/is',
			function ( $m ) {
				$attrs = $m[1];
				$body  = $m[2];

				if ( false !== strpos( $attrs, 'data-fz152' ) || false !== strpos( $attrs, 'id="fz152' ) || false !== strpos( $attrs, "id='fz152" ) ) {
					return $m[0];
				}

				$type = '';
				if ( preg_match( '/\stype\s*=\s*(["\']?)([^"\'\s>]*)\1/i', $attrs, $t ) ) {
					$type = strtolower( $t[2] );
					if ( '' !== $type && ! in_array( $type, array( 'text/javascript', 'application/javascript', 'module', 'text/ecmascript', 'application/x-javascript', 'rocketlazyloadscript', 'litespeed/javascript' ), true ) ) {
						return $m[0];
					}
				}

				$src = '';
				if ( preg_match( '/\s(?:data-rocket-src|data-src|src)\s*=\s*(["\'])(.*?)\1/i', $attrs, $s ) ) {
					$src = $s[2];
				}

				if ( ! ( '' !== $src ? self::matches_source( $src ) : self::matches_inline( $body ) ) ) {
					return $m[0];
				}

				$clean = preg_replace( '/\s(?:type|src|data-src|data-rocket-src)\s*=\s*(["\'])(.*?)\1/i', '', $attrs );
				$clean = preg_replace( '/\stype\s*=\s*[^\s"\'>]+/i', '', $clean );
				$new   = ' type="text/plain" data-fz152-blocked="1" data-fz152-type="' . esc_attr( $type ) . '" data-no-optimize="1" data-no-minify="1" data-cfasync="false" nowprocket';
				if ( '' !== $src ) {
					$new .= ' data-fz152-src="' . esc_attr( html_entity_decode( $src ) ) . '"';
				}
				return '<script' . $new . $clean . '>' . $body . '</script>';
			},
			$html
		);

		return null === $result ? $html : $result;
	}

	/**
	 * Whether a string contains a tracker source.
	 *
	 * @param string $value Value.
	 * @return bool
	 */
	public static function matches_source( $value ) {
		static $sources = null;
		if ( null === $sources ) {
			$sources = self::sources();
		}
		foreach ( $sources as $needle ) {
			if ( '' !== $needle && false !== stripos( $value, $needle ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether inline code is a tracking snippet.
	 *
	 * @param string $code Code.
	 * @return bool
	 */
	public static function matches_inline( $code ) {
		// Large bundles are usually application code that merely references a tracker.
		if ( '' === trim( $code ) || strlen( $code ) > 12000 ) {
			return false;
		}
		if ( self::matches_source( $code ) ) {
			return true;
		}
		if ( preg_match( '/\bym\s*\(\s*["\']?\d+["\']?\s*,\s*["\'](init|reachGoal|hit|params|userParams)["\']/', $code ) ) {
			return true;
		}
		static $markers = null;
		if ( null === $markers ) {
			$markers = self::inline_markers();
		}
		foreach ( $markers as $needle ) {
			if ( '' !== $needle && false !== strpos( $code, $needle ) ) {
				return true;
			}
		}
		return false;
	}
}
