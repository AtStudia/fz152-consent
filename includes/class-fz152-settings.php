<?php
/**
 * Settings storage and defaults.
 *
 * @package FZ152_Consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin settings.
 */
class FZ152_Settings {

	const OPTION = 'fz152_settings';

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			// Operator.
			'operator_name'   => '',
			'site_url'        => '',
			'privacy_url'     => '',
			'consent_url'     => '',
			'operator_email'  => '',
			'operator_address' => '',
			'operator_inn'    => '',
			'operator_ogrn'   => '',
			'operator_phone'  => '',

			// Documents.
			'data_categories' => 'фамилия, имя, отчество, номер телефона, адрес электронной почты, адрес',
			'purposes'        => "обработка заявок и обращений, направленных через Сайт;\nобратная связь с Субъектом персональных данных;\nзаключение и исполнение договоров.",
			'processors'      => 'партнёры и поставщики услуг Оператора, в том числе хостинг-провайдер и сервис веб-аналитики Яндекс.Метрика',
			'retention'       => 'до достижения целей обработки или до отзыва согласия, если иной срок не установлен законодательством Российской Федерации',
			'offer_url'       => '',
			'privacy_template' => '',
			'consent_template' => '',
			'privacy_autopublish' => 0,
			'consent_autopublish' => 0,
			'delete_on_uninstall' => 0,

			// Banner.
			'banner_title'    => 'Для улучшения работы сайта, мы используем файлы cookie и Яндекс.Метрику',
			'banner_text'     => 'Продолжая использовать этот сайт, вы соглашаетесь с условиями обработки cookie-файлов и пользовательских данных с помощью Яндекс.Метрики, необходимых для аналитики и улучшения качества работы сайта. Запретить эти действия можно в настройках браузера или нажав кнопку «отклонить».',
			'reject_label'    => 'отклонить',
			'accept_label'    => 'Принять и закрыть',
			'privacy_label'   => 'Политика конфиденциальности',
			'consent_label'   => 'Согласие на обработку персональных данных',
			'show_banner_links' => 0,
			'analytics_mode'  => 'opt_in',
			'consent_days'    => 365,
			'show_reopen'     => 0,
			'reopen_label'    => 'Настройки cookie',
			'extra_scripts'   => '',
			'allowed_cookies' => '',

			// Appearance.
			'position'        => 'bottom-center',
			'bg_color'        => '#ffffff',
			'text_color'      => '#2b2b2b',
			'link_color'      => '#1565e0',
			'accept_bg'       => '#1565e0',
			'accept_text'     => '#ffffff',
			'reject_bg'       => '#ffffff',
			'reject_text'     => '#bfbfbf',
			'reject_border'   => '#bfbfbf',
			'width'           => 550,
			'font_size'       => 15,
			'title_size'      => 18,
			'padding'         => 25,
			'radius'          => 8,
			'button_radius'   => 4,
			'button_font_size' => 16,
			'button_padding'  => 8,
			'offset'          => 15,

			// Forms.
			'form_text'       => 'Отправляя форму, я даю {consent}согласие{/consent} на обработку моих персональных данных в соответствии с {privacy}политикой{/privacy} по обработке персональных данных',
			'form_text_color' => '#4a4a4a',
			'form_font_size'  => 13,
			'form_error'      => 'Подтвердите согласие на обработку персональных данных.',
			'form_exclusions' => '',

			// Footer.
			'footer_notice'   => 1,
			'footer_text'     => 'Продолжая использовать этот сайт, вы соглашаетесь с условиями обработки cookie-файлов и пользовательских данных с помощью Яндекс.Метрики. {privacy}Политика конфиденциальности{/privacy}.  {consent}Согласие на обработку персональных данных{/consent}',
			'footer_font_size' => 13,
			'footer_text_color' => '#6b6b6b',
			'footer_link_color' => '#5c5c5c',
			'footer_bg_color' => '',
			'footer_align'    => 'center',
			'footer_padding'  => 12,
			'footer_border'   => 1,
		);
	}

	/**
	 * Integer fields with [min, max].
	 *
	 * @return array
	 */
	public static function int_fields() {
		return array(
			'consent_days'  => array( 1, 3650 ),
			'width'         => array( 260, 1200 ),
			'font_size'     => array( 10, 28 ),
			'title_size'    => array( 12, 40 ),
			'padding'       => array( 0, 80 ),
			'footer_font_size' => array( 10, 22 ),
			'form_font_size' => array( 10, 22 ),
			'footer_padding' => array( 0, 48 ),
			'radius'        => array( 0, 60 ),
			'button_radius' => array( 0, 60 ),
			'button_font_size' => array( 10, 28 ),
			'button_padding' => array( 0, 40 ),
			'offset'        => array( 0, 200 ),
		);
	}

	/**
	 * Footer notice alignments.
	 *
	 * @return array
	 */
	public static function footer_alignments() {
		return array(
			'left'   => 'Слева',
			'center' => 'По центру',
			'right'  => 'Справа',
		);
	}

	/**
	 * Banner positions.
	 *
	 * @return array
	 */
	public static function positions() {
		return array(
			'bottom-right'  => 'Снизу справа',
			'bottom-left'   => 'Снизу слева',
			'bottom-center' => 'Снизу по центру',
			'top-right'     => 'Сверху справа',
			'top-left'      => 'Сверху слева',
			'top-center'    => 'Сверху по центру',
			'center'        => 'По центру экрана',
			'bottom-bar'    => 'Полосой внизу на всю ширину',
			'top-bar'       => 'Полосой вверху на всю ширину',
		);
	}

	/**
	 * Previous default form consent text, before «Политикой» became «политикой».
	 *
	 * @return string
	 */
	public static function previous_form_text() {
		return 'Отправляя форму, я даю {consent}согласие{/consent} на обработку моих персональных данных в соответствии с {privacy}Политикой{/privacy} по обработке персональных данных';
	}

	/**
	 * Previous default footer notice text, before the document links moved into the sentence.
	 *
	 * @return string
	 */
	public static function previous_footer_text() {
		return 'Продолжая использовать этот сайт, вы соглашаетесь с условиями обработки cookie-файлов и пользовательских данных с помощью Яндекс.Метрики.';
	}

	/**
	 * Footer notice text used as the default after the document links moved into the sentence.
	 *
	 * @return string
	 */
	public static function linked_footer_text() {
		return 'Продолжая использовать этот сайт, вы соглашаетесь с условиями обработки cookie-файлов и пользовательских данных с помощью Яндекс.Метрики. {privacy}Политика конфиденциальности{/privacy} {consent}Согласие на обработку персональных данных{/consent}';
	}

	/**
	 * Footer notice text used as the default in version 1.2.15.
	 *
	 * @return string
	 */
	public static function previous_short_footer_text() {
		return '{privacy}Политика конфиденциальности{/privacy}.  {consent}Согласие на обработку персональных данных{/consent}';
	}

	/**
	 * Whether a stored footer notice text is still a previous default.
	 *
	 * @param string $text Stored footer text.
	 * @return bool
	 */
	public static function is_previous_footer_text( $text ) {
		return in_array(
			$text,
			array(
				self::previous_footer_text(),
				self::linked_footer_text(),
				self::previous_short_footer_text(),
			),
			true
		);
	}

	/**
	 * Replaces a stored copy of a previous default footer notice text.
	 */
	public static function maybe_upgrade_footer_text() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) || empty( $saved['footer_text'] ) || ! is_string( $saved['footer_text'] ) ) {
			return;
		}
		if ( ! self::is_previous_footer_text( $saved['footer_text'] ) ) {
			return;
		}
		$saved['footer_text'] = self::defaults()['footer_text'];
		update_option( self::OPTION, $saved );
		self::flush();
	}

	/**
	 * Previous default personal-data list, before «адрес» was added.
	 *
	 * @return string
	 */
	public static function previous_data_categories() {
		return 'фамилия, имя, отчество, номер телефона, адрес электронной почты';
	}

	/**
	 * Replaces a stored copy of the previous default personal-data list.
	 */
	public static function maybe_upgrade_data_categories() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) || empty( $saved['data_categories'] ) || ! is_string( $saved['data_categories'] ) ) {
			return;
		}
		if ( $saved['data_categories'] !== self::previous_data_categories() ) {
			return;
		}
		$saved['data_categories'] = self::defaults()['data_categories'];
		update_option( self::OPTION, $saved );
		self::flush();
	}

	/**
	 * Banner defaults from before version 1.2.14.
	 *
	 * @return array
	 */
	public static function previous_banner_defaults() {
		return array(
			'banner_title'     => 'Использование файлов cookie и Яндекс.Метрики',
			'accept_label'     => 'Принять все',
			'position'         => 'bottom-left',
			'reject_text'      => '#1565e0',
			'reject_border'    => '#1565e0',
			'width'            => 440,
			'title_size'       => 19,
			'padding'          => 24,
			'button_font_size' => 15,
			'button_padding'   => 10,
			'offset'           => 20,
		);
	}

	/**
	 * Whether a stored banner value is still the previous default.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Stored value.
	 * @return bool
	 */
	private static function is_previous_banner_default( $key, $value ) {
		$previous = self::previous_banner_defaults();
		if ( ! isset( $previous[ $key ] ) ) {
			return false;
		}
		if ( is_int( $previous[ $key ] ) ) {
			return is_numeric( $value ) && (int) $value === $previous[ $key ];
		}
		if ( in_array( $key, array( 'reject_text', 'reject_border' ), true ) ) {
			return is_string( $value ) && strtolower( $value ) === $previous[ $key ];
		}
		return $value === $previous[ $key ];
	}

	/**
	 * Banner defaults introduced in version 1.2.14.
	 *
	 * Stored copies of the pre-1.2.14 defaults still receive these values.
	 * Later unsaved defaults, such as accept_label, do not rewrite stored keys.
	 *
	 * @return array
	 */
	private static function banner_defaults_1_2_14() {
		$defaults                 = self::defaults();
		$defaults['accept_label'] = 'Принять';
		return $defaults;
	}

	/**
	 * Replaces stored banner values that are still the previous defaults.
	 *
	 * Missing keys are left unset so the current defaults apply. Custom values stay.
	 *
	 * @param array $settings Settings.
	 * @return array
	 */
	private static function with_upgraded_banner_defaults( array $settings ) {
		$defaults = self::banner_defaults_1_2_14();
		foreach ( self::previous_banner_defaults() as $key => $previous ) {
			if ( isset( $settings[ $key ] ) && self::is_previous_banner_default( $key, $settings[ $key ] ) ) {
				$settings[ $key ] = $defaults[ $key ];
			}
		}
		return $settings;
	}

	/**
	 * Writes the new banner defaults over stored copies of the previous defaults.
	 */
	public static function maybe_upgrade_banner_defaults() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			return;
		}
		$updated = self::with_upgraded_banner_defaults( $saved );
		if ( $updated === $saved ) {
			return;
		}
		update_option( self::OPTION, $updated );
		self::flush();
	}

	/**
	 * Replaces a stored copy of the previous default form consent text.
	 */
	public static function maybe_upgrade_form_text() {
		$saved = get_option( self::OPTION, array() );
		if ( ! is_array( $saved ) || empty( $saved['form_text'] ) || ! is_string( $saved['form_text'] ) ) {
			return;
		}
		if ( $saved['form_text'] !== self::previous_form_text() ) {
			return;
		}
		$saved['form_text'] = self::defaults()['form_text'];
		update_option( self::OPTION, $saved );
		self::flush();
	}

	/**
	 * Returns all settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			$saved       = is_array( $saved ) ? self::with_upgraded_banner_defaults( $saved ) : array();
			self::$cache = self::with_page_url_defaults( wp_parse_args( $saved, self::defaults() ) );
			if ( isset( self::$cache['form_text'] ) && self::previous_form_text() === self::$cache['form_text'] ) {
				self::$cache['form_text'] = self::defaults()['form_text'];
			}
			if ( isset( self::$cache['footer_text'] ) && self::is_previous_footer_text( self::$cache['footer_text'] ) ) {
				self::$cache['footer_text'] = self::defaults()['footer_text'];
			}
		}
		return self::$cache;
	}

	/**
	 * Returns one setting.
	 *
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		if ( 'site_url' === $key && '' === (string) $all['site_url'] ) {
			return home_url( '/' );
		}
		return isset( $all[ $key ] ) ? $all[ $key ] : '';
	}

	/**
	 * Temporarily replaces the cached settings, for previews.
	 *
	 * @param array $values Settings.
	 */
	public static function override( array $values ) {
		self::$cache = self::with_page_url_defaults( wp_parse_args( $values, self::defaults() ) );
	}

	/**
	 * Default document page URL on the current site.
	 *
	 * @param string $key Setting key.
	 * @return string
	 */
	public static function default_page_url( $key ) {
		if ( 'privacy_url' === $key ) {
			return home_url( '/privacy-policy/' );
		}
		if ( 'consent_url' === $key ) {
			return home_url( '/consent-processing-personal-data/' );
		}
		return '';
	}

	/**
	 * Whether a URL setting has been saved by the admin.
	 *
	 * @param string $key Setting key.
	 * @return bool
	 */
	public static function has_saved_url( $key ) {
		$saved = get_option( self::OPTION, array() );
		return is_array( $saved ) && isset( $saved[ $key ] ) && '' !== trim( (string) $saved[ $key ] );
	}

	/**
	 * Uses the current-site page URLs when those settings are empty.
	 *
	 * Saved URLs are left unchanged. The option itself is not rewritten.
	 *
	 * @param array $settings Settings.
	 * @return array
	 */
	private static function with_page_url_defaults( array $settings ) {
		foreach ( array( 'privacy_url', 'consent_url' ) as $key ) {
			if ( ! isset( $settings[ $key ] ) || '' === trim( (string) $settings[ $key ] ) ) {
				$settings[ $key ] = self::default_page_url( $key );
			}
		}
		return $settings;
	}

	/**
	 * Clears the cache.
	 */
	public static function flush() {
		self::$cache = null;
	}

	/**
	 * Splits a newline-separated option into a list.
	 *
	 * @param string $key Setting key.
	 * @return string[]
	 */
	public static function lines( $key ) {
		$lines = preg_split( '/\r\n|\r|\n/', (string) self::get( $key ) );
		return array_values( array_filter( array_map( 'trim', $lines ), 'strlen' ) );
	}

	/**
	 * HTML allowed in customizable texts.
	 *
	 * @return array
	 */
	public static function allowed_html() {
		return array(
			'a'      => array(
				'href'   => true,
				'target' => true,
				'rel'    => true,
			),
			'br'     => array(),
			'strong' => array(),
			'b'      => array(),
			'em'     => array(),
			'i'      => array(),
			'p'      => array(),
		);
	}

	/**
	 * Sanitizes submitted settings.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public static function sanitize( $input ) {
		$defaults = self::defaults();
		$current  = self::all();

		if ( ! current_user_can( 'manage_options' ) || ! is_array( $input ) ) {
			return $current;
		}

		$out = $defaults;

		foreach ( array( 'operator_name', 'reject_label', 'accept_label', 'privacy_label', 'consent_label', 'reopen_label', 'form_error' ) as $key ) {
			$out[ $key ] = isset( $input[ $key ] ) ? sanitize_text_field( $input[ $key ] ) : $defaults[ $key ];
			if ( 'operator_name' !== $key && '' === $out[ $key ] ) {
				$out[ $key ] = $defaults[ $key ];
			}
		}

		foreach ( array( 'operator_address', 'operator_inn', 'operator_ogrn', 'operator_phone' ) as $key ) {
			$out[ $key ] = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? sanitize_text_field( (string) $input[ $key ] ) : '';
		}

		foreach ( array( 'data_categories', 'purposes', 'processors', 'retention' ) as $key ) {
			$value       = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? trim( sanitize_textarea_field( (string) $input[ $key ] ) ) : '';
			$out[ $key ] = '' === $value ? $defaults[ $key ] : $value;
		}

		foreach ( array( 'privacy', 'consent' ) as $doc ) {
			$key         = $doc . '_template';
			$value       = isset( $input[ $key ] ) && is_scalar( $input[ $key ] ) ? FZ152_Documents::sanitize_template( (string) $input[ $key ] ) : '';
			$out[ $key ] = ( '' === $value || FZ152_Documents::is_default_template( $doc, $value ) ) ? '' : $value;

			$key         = $doc . '_autopublish';
			$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
		}

		foreach ( array( 'site_url', 'privacy_url', 'consent_url', 'offer_url' ) as $key ) {
			$value       = isset( $input[ $key ] ) ? trim( (string) $input[ $key ] ) : '';
			$out[ $key ] = '' === $value ? '' : esc_url_raw( $value, array( 'http', 'https' ) );
			if ( '' !== $value && '' === $out[ $key ] ) {
				add_settings_error( self::OPTION, $key, 'Указан некорректный адрес. Используйте ссылку, начинающуюся с https://.' );
			}
		}

		$email = isset( $input['operator_email'] ) ? trim( (string) $input['operator_email'] ) : '';
		if ( '' !== $email && ! is_email( $email ) ) {
			add_settings_error( self::OPTION, 'operator_email', 'Указан некорректный адрес электронной почты.' );
			$out['operator_email'] = $current['operator_email'];
		} else {
			$out['operator_email'] = sanitize_email( $email );
		}

		foreach ( array( 'banner_title', 'banner_text', 'form_text', 'footer_text' ) as $key ) {
			$value       = isset( $input[ $key ] ) ? (string) $input[ $key ] : $defaults[ $key ];
			$value       = trim( wp_kses( $value, self::allowed_html() ) );
			$out[ $key ] = '' === $value ? $defaults[ $key ] : $value;
		}

		foreach ( array( 'extra_scripts', 'allowed_cookies', 'form_exclusions' ) as $key ) {
			$value = isset( $input[ $key ] ) ? (string) $input[ $key ] : '';
			$lines = array();
			foreach ( preg_split( '/\r\n|\r|\n/', $value ) as $line ) {
				// CSS selectors may contain ">", which sanitize_text_field keeps.
				$line = trim( wp_strip_all_tags( $line ) );
				if ( '' !== $line ) {
					$lines[] = wp_check_invalid_utf8( $line, true );
				}
			}
			$out[ $key ] = implode( "\n", $lines );
		}

		$out['analytics_mode'] = ( isset( $input['analytics_mode'] ) && 'opt_out' === $input['analytics_mode'] ) ? 'opt_out' : 'opt_in';
		$out['position']       = ( isset( $input['position'] ) && isset( self::positions()[ $input['position'] ] ) ) ? $input['position'] : $defaults['position'];
		$out['show_banner_links'] = empty( $input['show_banner_links'] ) ? 0 : 1;
		$out['show_reopen']    = empty( $input['show_reopen'] ) ? 0 : 1;
		$out['footer_notice']  = empty( $input['footer_notice'] ) ? 0 : 1;
		$out['footer_border']  = empty( $input['footer_border'] ) ? 0 : 1;
		$out['delete_on_uninstall'] = empty( $input['delete_on_uninstall'] ) ? 0 : 1;
		$out['footer_align']   = ( isset( $input['footer_align'] ) && isset( self::footer_alignments()[ $input['footer_align'] ] ) ) ? $input['footer_align'] : $defaults['footer_align'];

		foreach ( array( 'footer_text_color', 'footer_link_color', 'form_text_color' ) as $key ) {
			$color       = isset( $input[ $key ] ) ? sanitize_hex_color( (string) $input[ $key ] ) : '';
			$out[ $key ] = $color ? $color : $defaults[ $key ];
		}

		$footer_bg = isset( $input['footer_bg_color'] ) ? trim( (string) $input['footer_bg_color'] ) : '';
		$out['footer_bg_color'] = '' === $footer_bg ? '' : ( sanitize_hex_color( $footer_bg ) ? sanitize_hex_color( $footer_bg ) : $defaults['footer_bg_color'] );

		foreach ( array( 'bg_color', 'text_color', 'link_color', 'accept_bg', 'accept_text', 'reject_bg', 'reject_text', 'reject_border' ) as $key ) {
			$color       = isset( $input[ $key ] ) ? sanitize_hex_color( (string) $input[ $key ] ) : '';
			$out[ $key ] = $color ? $color : $defaults[ $key ];
		}

		foreach ( self::int_fields() as $key => $range ) {
			$value       = isset( $input[ $key ] ) ? absint( $input[ $key ] ) : $defaults[ $key ];
			$out[ $key ] = max( $range[0], min( $range[1], $value ) );
		}

		self::flush();
		return $out;
	}
}
