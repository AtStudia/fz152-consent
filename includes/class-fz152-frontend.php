<?php
/**
 * Frontend output.
 *
 * @package FZ152_Consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Outputs the consent bootstrap, banner and assets.
 */
class FZ152_Frontend {

	/**
	 * Cached bootstrap markup.
	 *
	 * @var string|null
	 */
	private static $bootstrap = null;

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_head', array( __CLASS__, 'print_bootstrap' ), 0 );
		add_action( 'wp_footer', array( __CLASS__, 'print_banner' ), 5 );
		add_action( 'wp_footer', array( __CLASS__, 'print_footer_notice' ), 20 );
		add_filter( 'script_loader_tag', array( __CLASS__, 'protect_script' ), 10, 2 );
	}

	/**
	 * Whether the plugin runs on the current request.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
			return false;
		}
		if ( did_action( 'wp' ) && ( is_feed() || is_robots() || is_trackback() || is_embed() ) ) {
			return false;
		}
		if ( is_customize_preview() ) {
			return false;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only detection of the Elementor editor.
		if ( isset( $_GET['elementor-preview'] ) || isset( $_GET['fl_builder'] ) || isset( $_GET['et_fb'] ) ) {
			return false;
		}
		return (bool) apply_filters( 'fz152_enabled', true );
	}

	/**
	 * Enqueues frontend assets.
	 */
	public static function assets() {
		if ( ! self::is_enabled() ) {
			return;
		}
		wp_enqueue_style( 'fz152-frontend', FZ152_URL . 'assets/frontend.css', array(), FZ152_VERSION );
		wp_add_inline_style( 'fz152-frontend', self::appearance_css() );

		// Loaded in <head> so the submit guards are registered before other scripts.
		wp_enqueue_script( 'fz152-frontend', FZ152_URL . 'assets/frontend.js', array(), FZ152_VERSION, false );
		$config = array(
			'formText'   => FZ152_Text::render( FZ152_Settings::get( 'form_text' ) ),
			'formError'  => FZ152_Settings::get( 'form_error' ),
			'exclusions' => FZ152_Settings::lines( 'form_exclusions' ),
		);
		wp_add_inline_script( 'fz152-frontend', 'window.fz152Config = ' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	}

	/**
	 * Marks the plugin script as excluded from optimizers.
	 *
	 * @param string $tag    Script tag.
	 * @param string $handle Handle.
	 * @return string
	 */
	public static function protect_script( $tag, $handle ) {
		if ( 'fz152-frontend' !== $handle ) {
			return $tag;
		}
		return str_replace( '<script ', '<script data-fz152="1" data-no-optimize="1" data-no-minify="1" data-cfasync="false" nowprocket ', $tag );
	}

	/**
	 * CSS custom properties from the appearance settings.
	 *
	 * @return string
	 */
	private static function appearance_css() {
		$s    = FZ152_Settings::all();
		$vars = array(
			'--fz152-bg'            => $s['bg_color'],
			'--fz152-text'          => $s['text_color'],
			'--fz152-link'          => $s['link_color'],
			'--fz152-accept-bg'     => $s['accept_bg'],
			'--fz152-accept-text'   => $s['accept_text'],
			'--fz152-reject-bg'     => $s['reject_bg'],
			'--fz152-reject-text'   => $s['reject_text'],
			'--fz152-reject-border' => $s['reject_border'],
			'--fz152-width'         => (int) $s['width'] . 'px',
			'--fz152-font'          => (int) $s['font_size'] . 'px',
			'--fz152-title'         => (int) $s['title_size'] . 'px',
			'--fz152-padding'       => (int) $s['padding'] . 'px',
			'--fz152-radius'        => (int) $s['radius'] . 'px',
			'--fz152-button-radius' => (int) $s['button_radius'] . 'px',
			'--fz152-button-font'   => (int) $s['button_font_size'] . 'px',
			'--fz152-button-padding' => (int) $s['button_padding'] . 'px',
			'--fz152-offset'        => (int) $s['offset'] . 'px',
			'--fz152-form-text'     => $s['form_text_color'],
			'--fz152-form-font'     => (int) $s['form_font_size'] . 'px',
		);
		$css = ':root{';
		foreach ( $vars as $name => $value ) {
			$css .= $name . ':' . esc_attr( $value ) . ';';
		}
		return $css . '}';
	}

	/**
	 * Returns the early bootstrap script tag.
	 *
	 * @return string
	 */
	public static function bootstrap_tag() {
		if ( null !== self::$bootstrap ) {
			return self::$bootstrap;
		}
		$config = array(
			'mode'     => FZ152_Settings::get( 'analytics_mode' ),
			'days'     => (int) FZ152_Settings::get( 'consent_days' ),
			'sources'  => FZ152_Blocker::sources(),
			'markers'  => FZ152_Blocker::inline_markers(),
			'allowed'  => FZ152_Blocker::allowed_cookies(),
			'tracking' => FZ152_Blocker::tracking_cookies(),
		);
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local plugin file.
		$code = (string) file_get_contents( FZ152_DIR . 'assets/bootstrap.js' );
		$code = 'window.fz152Boot = ' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP ) . ";\n" . $code;

		self::$bootstrap = '<script id="fz152-bootstrap" data-fz152="1" data-no-optimize="1" data-no-minify="1" data-cfasync="false" nowprocket>' . $code . '</script>';
		return self::$bootstrap;
	}

	/**
	 * Prints the bootstrap script.
	 */
	public static function print_bootstrap() {
		if ( ! self::is_enabled() ) {
			return;
		}
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Static plugin code with JSON-encoded config.
		echo self::bootstrap_tag();
	}

	/**
	 * Whether the footer notice has already been printed.
	 *
	 * @var bool
	 */
	private static $footer_printed = false;

	/**
	 * Prints the footer notice once.
	 */
	public static function print_footer_notice() {
		if ( self::$footer_printed || ! self::is_enabled() || ! FZ152_Settings::get( 'footer_notice' ) ) {
			return;
		}
		self::$footer_printed = true;

		$s     = FZ152_Settings::all();
		$bg    = '' !== (string) $s['footer_bg_color'] ? $s['footer_bg_color'] : 'transparent';
		$align = isset( FZ152_Settings::footer_alignments()[ $s['footer_align'] ] ) ? $s['footer_align'] : 'center';
		$style = sprintf(
			'--fz152-footer-font:%1$dpx;--fz152-footer-text:%2$s;--fz152-footer-link:%3$s;--fz152-footer-bg:%4$s;--fz152-footer-align:%5$s;--fz152-footer-padding:%6$dpx;--fz152-footer-border:%7$s;',
			(int) $s['footer_font_size'],
			$s['footer_text_color'],
			$s['footer_link_color'],
			$bg,
			$align,
			(int) $s['footer_padding'],
			! empty( $s['footer_border'] ) ? '1px solid #e2e2e2' : '0'
		);
		?>
		<div id="fz152-footer-notice" class="fz152-footer-notice" style="<?php echo esc_attr( $style ); ?>">
			<div class="fz152-footer-notice__text"><?php echo FZ152_Text::render( $s['footer_text'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
		</div>
		<?php
	}

	/**
	 * Prints the banner markup. Visibility is decided in the browser so pages stay cacheable.
	 */
	public static function print_banner() {
		if ( ! self::is_enabled() ) {
			return;
		}
		$s     = FZ152_Settings::all();
		$links = array();
		if ( ! empty( $s['show_banner_links'] ) ) {
			if ( '' !== $s['privacy_url'] ) {
				$links[] = '<a href="' . esc_url( $s['privacy_url'] ) . '" target="_blank" rel="noopener">' . esc_html( $s['privacy_label'] ) . '</a>';
			}
			if ( '' !== $s['consent_url'] ) {
				$links[] = '<a href="' . esc_url( $s['consent_url'] ) . '" target="_blank" rel="noopener">' . esc_html( $s['consent_label'] ) . '</a>';
			}
		}
		?>
		<div id="fz152-banner" class="fz152-banner fz152-pos-<?php echo esc_attr( $s['position'] ); ?>" role="dialog" aria-modal="false" aria-labelledby="fz152-banner-title" hidden>
			<div class="fz152-banner__inner">
				<div class="fz152-banner__content">
					<div class="fz152-banner__title" id="fz152-banner-title"><?php echo FZ152_Text::render( $s['banner_title'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					<div class="fz152-banner__text"><?php echo FZ152_Text::render( $s['banner_text'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					<?php if ( $links ) : ?>
						<div class="fz152-banner__links"><?php echo implode( '', $links ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					<?php endif; ?>
				</div>
				<div class="fz152-banner__actions">
					<button type="button" class="fz152-btn fz152-btn--accept" data-fz152-action="accepted"><?php echo esc_html( $s['accept_label'] ); ?></button>
					<button type="button" class="fz152-btn fz152-btn--reject" data-fz152-action="rejected"><?php echo esc_html( $s['reject_label'] ); ?></button>
				</div>
			</div>
		</div>
		<?php if ( $s['show_reopen'] ) : ?>
			<button type="button" id="fz152-reopen" class="fz152-reopen fz152-open-settings<?php echo false !== strpos( $s['position'], 'left' ) ? ' fz152-reopen--right' : ''; ?>" hidden><?php echo esc_html( $s['reopen_label'] ); ?></button>
		<?php endif; ?>
		<?php
	}
}
