<?php
/**
 * Placeholders and shortcodes.
 *
 * @package FZ152_Consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders customizable texts and registers shortcodes.
 */
class FZ152_Text {

	/**
	 * Placeholder to setting map.
	 *
	 * @var array
	 */
	private static $map = array(
		'operator'    => 'operator_name',
		'site_url'    => 'site_url',
		'email'       => 'operator_email',
		'privacy_url' => 'privacy_url',
		'consent_url' => 'consent_url',
	);

	/**
	 * Registers shortcodes.
	 */
	public static function init() {
		add_shortcode( 'fz152_operator', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'fz152_site_url', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'fz152_email', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'fz152_privacy_url', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'fz152_consent_url', array( __CLASS__, 'shortcode' ) );
		add_shortcode( 'fz152_cookie_settings', array( __CLASS__, 'cookie_settings_shortcode' ) );
	}

	/**
	 * Shortcodes available to the admin.
	 *
	 * @return array
	 */
	public static function shortcodes() {
		return array(
			'[fz152_operator]'        => 'ФИО или название организации',
			'[fz152_site_url]'        => 'Адрес сайта',
			'[fz152_email]'           => 'Email оператора',
			'[fz152_privacy_url]'     => 'Адрес страницы политики конфиденциальности',
			'[fz152_consent_url]'     => 'Адрес страницы согласия',
			'[fz152_cookie_settings]' => 'Ссылка для повторного открытия баннера cookie',
		);
	}

	/**
	 * Outputs an operator value.
	 *
	 * @param array  $atts Attributes.
	 * @param string $content Content.
	 * @param string $tag Shortcode tag.
	 * @return string
	 */
	public static function shortcode( $atts, $content = '', $tag = '' ) {
		$name = substr( $tag, 6 );
		if ( ! isset( self::$map[ $name ] ) ) {
			return '';
		}
		$atts  = shortcode_atts( array( 'link' => '0' ), $atts, $tag );
		$value = (string) FZ152_Settings::get( self::$map[ $name ] );
		if ( '' === $value ) {
			return '';
		}

		if ( '1' === (string) $atts['link'] ) {
			if ( 'email' === $name ) {
				return '<a href="' . esc_url( 'mailto:' . antispambot( $value ) ) . '">' . esc_html( antispambot( $value ) ) . '</a>';
			}
			if ( 'operator' !== $name ) {
				return '<a href="' . esc_url( $value ) . '">' . esc_html( $value ) . '</a>';
			}
		}

		return esc_html( $value );
	}

	/**
	 * Link that reopens the cookie banner.
	 *
	 * @param array  $atts Attributes.
	 * @param string $content Content.
	 * @return string
	 */
	public static function cookie_settings_shortcode( $atts, $content = '' ) {
		$label = '' !== trim( (string) $content ) ? wp_strip_all_tags( $content ) : FZ152_Settings::get( 'reopen_label' );
		return '<a href="#fz152-cookie" class="fz152-open-settings">' . esc_html( $label ) . '</a>';
	}

	/**
	 * Renders a customizable text with placeholders into safe HTML.
	 *
	 * @param string $text Stored text.
	 * @return string
	 */
	public static function render( $text ) {
		$html = wp_kses( (string) $text, FZ152_Settings::allowed_html() );

		$replace = array();
		foreach ( self::$map as $name => $key ) {
			$replace[ '{' . $name . '}' ] = esc_html( (string) FZ152_Settings::get( $key ) );
		}
		$html = strtr( $html, $replace );

		$html = preg_replace_callback(
			'/\{(privacy|consent)\}(.*?)\{\/\1\}/s',
			function ( $m ) {
				$url = (string) FZ152_Settings::get( $m[1] . '_url' );
				if ( '' === $url ) {
					return $m[2];
				}
				return '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . $m[2] . '</a>';
			},
			$html
		);

		if ( false === stripos( $html, '<p' ) ) {
			$html = nl2br( $html, false );
		}

		return $html;
	}
}
