<?php
/**
 * Privacy policy and consent document generator.
 *
 * @package FZ152_Consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Renders document templates and publishes them to pages.
 */
class FZ152_Documents {

	/**
	 * Available documents.
	 *
	 * @return array
	 */
	public static function documents() {
		return array(
			'privacy' => 'Политика конфиденциальности',
			'consent' => 'Согласие на обработку персональных данных',
		);
	}

	/**
	 * Placeholders: name => array( setting, label ).
	 *
	 * @return array
	 */
	public static function placeholders() {
		return array(
			'operator'        => array( 'operator_name', 'ФИО или название организации' ),
			'address'         => array( 'operator_address', 'Адрес оператора' ),
			'inn'             => array( 'operator_inn', 'ИНН' ),
			'ogrn'            => array( 'operator_ogrn', 'ОГРН или ОГРНИП' ),
			'phone'           => array( 'operator_phone', 'Телефон оператора' ),
			'email'           => array( 'operator_email', 'Email оператора' ),
			'site_url'        => array( 'site_url', 'Адрес сайта' ),
			'privacy_url'     => array( 'privacy_url', 'Адрес страницы политики' ),
			'consent_url'     => array( 'consent_url', 'Адрес страницы согласия' ),
			'offer_url'       => array( 'offer_url', 'Адрес страницы публичной оферты' ),
			'data_categories' => array( 'data_categories', 'Перечень персональных данных' ),
			'purposes'        => array( 'purposes', 'Цели обработки (списком)' ),
			'processors'      => array( 'processors', 'Лица, обрабатывающие данные по поручению оператора' ),
			'retention'       => array( 'retention', 'Срок обработки' ),
			'consent_days'    => array( 'consent_days', 'Срок хранения выбора cookie, дней' ),
		);
	}

	/**
	 * Default template.
	 *
	 * @param string $doc Document key.
	 * @return string
	 */
	public static function default_template( $doc ) {
		return 'consent' === $doc ? self::consent_template() : self::privacy_template();
	}

	/**
	 * Current template.
	 *
	 * @param string $doc Document key.
	 * @return string
	 */
	public static function template( $doc ) {
		$saved = (string) FZ152_Settings::get( $doc . '_template' );
		return '' === $saved ? self::default_template( $doc ) : $saved;
	}

	/**
	 * Sanitizes a template while keeping placeholders intact.
	 *
	 * @param string $template Raw template.
	 * @return string
	 */
	public static function sanitize_template( $template ) {
		$template = trim( str_replace( array( "\r\n", "\r" ), "\n", $template ) );
		if ( '' === $template ) {
			return '';
		}
		$tokens   = array();
		$template = preg_replace_callback(
			'/\{\/?[a-z_]+\}/',
			function ( $m ) use ( &$tokens ) {
				$token            = 'fz152token' . count( $tokens ) . 'x';
				$tokens[ $token ] = $m[0];
				return $token;
			},
			$template
		);
		return trim( strtr( wp_kses_post( $template ), $tokens ) );
	}

	/**
	 * Renders a document into HTML.
	 *
	 * @param string $doc     Document key.
	 * @param bool   $preview Whether to highlight missing values.
	 * @return string
	 */
	public static function render( $doc, $preview = false ) {
		$html = self::template( $doc );
		$map  = self::placeholders();

		// Conditional blocks: {if_name}...{/if_name}.
		$html = preg_replace_callback(
			'/\{if_([a-z_]+)\}(.*?)\{\/if_\1\}/s',
			function ( $m ) use ( $map ) {
				if ( ! isset( $map[ $m[1] ] ) ) {
					return $m[0];
				}
				return '' === trim( (string) FZ152_Settings::get( $map[ $m[1] ][0] ) ) ? '' : $m[2];
			},
			$html
		);

		$html = preg_replace_callback(
			'/\{(privacy|consent|offer|site)\}(.*?)\{\/\1\}/s',
			function ( $m ) {
				$url = (string) FZ152_Settings::get( $m[1] . '_url' );
				if ( '' === $url ) {
					return $m[2];
				}
				return '<a href="' . esc_url( $url ) . '">' . $m[2] . '</a>';
			},
			$html
		);

		$replace = array();
		foreach ( $map as $name => $def ) {
			$value = trim( (string) FZ152_Settings::get( $def[0] ) );
			if ( '' === $value ) {
				$out = $preview ? '<mark>[' . esc_html( $def[1] ) . ']</mark>' : '';
			} elseif ( 'purposes' === $name ) {
				$out = '<ul>';
				foreach ( FZ152_Settings::lines( $def[0] ) as $line ) {
					$out .= '<li>' . esc_html( $line ) . '</li>';
				}
				$out .= '</ul>';
			} else {
				$out = nl2br( esc_html( $value ), false );
			}
			$replace[ '{' . $name . '}' ] = $out;
		}
		$html = strtr( $html, $replace );
		$html = wp_kses_post( $html );

		if ( ! preg_match( '/<(p|h[1-6]|ul|ol|div|table)\b/i', self::template( $doc ) ) ) {
			$html = wpautop( $html );
		}

		return trim( $html );
	}

	/**
	 * Required values missing from the settings.
	 *
	 * @param string $doc Document key.
	 * @return string[]
	 */
	public static function missing( $doc ) {
		$template = self::template( $doc );
		$map      = self::placeholders();
		$missing  = array();
		foreach ( array( 'operator', 'email' ) as $name ) {
			if ( false !== strpos( $template, '{' . $name . '}' ) && '' === trim( (string) FZ152_Settings::get( $map[ $name ][0] ) ) ) {
				$missing[] = $map[ $name ][1];
			}
		}
		return $missing;
	}

	/**
	 * Finds the page a document should be published to.
	 *
	 * @param string $doc Document key.
	 * @return WP_Post|WP_Error
	 */
	public static function find_page( $doc ) {
		$url = (string) FZ152_Settings::get( $doc . '_url' );
		if ( '' === $url ) {
			return new WP_Error( 'fz152_no_url', 'Адрес страницы не указан в настройках.' );
		}

		$host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
		$home = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
		if ( $host !== $home ) {
			return new WP_Error( 'fz152_external', 'Адрес страницы ведёт на другой сайт.' );
		}

		$id = url_to_postid( $url );
		if ( ! $id ) {
			$id = self::find_unpublished( $url );
		}
		$post = $id ? get_post( $id ) : null;

		if ( ! $post || ! in_array( $post->post_type, array( 'page', 'post' ), true ) || in_array( $post->post_status, array( 'trash', 'auto-draft' ), true ) ) {
			return new WP_Error( 'fz152_not_found', 'Страница по этому адресу не найдена. Создайте её в разделе «Страницы» и проверьте адрес.' );
		}

		if ( (int) $post->ID === (int) get_option( 'page_on_front' ) || (int) $post->ID === (int) get_option( 'page_for_posts' ) ) {
			return new WP_Error( 'fz152_front', 'Нельзя публиковать документ на главную страницу или страницу записей.' );
		}

		return $post;
	}

	/**
	 * Looks up a draft or pending page by its path.
	 *
	 * @param string $url URL.
	 * @return int
	 */
	private static function find_unpublished( $url ) {
		$query = array();
		wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
		foreach ( array( 'page_id', 'p' ) as $key ) {
			if ( ! empty( $query[ $key ] ) && is_scalar( $query[ $key ] ) ) {
				return absint( $query[ $key ] );
			}
		}

		$path = trim( rawurldecode( (string) wp_parse_url( $url, PHP_URL_PATH ) ), '/' );
		$base = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		if ( '' !== $base && 0 === strpos( $path, $base . '/' ) ) {
			$path = substr( $path, strlen( $base ) + 1 );
		}
		if ( '' === $path ) {
			return 0;
		}
		$page = get_page_by_path( $path, OBJECT, 'page' );
		return $page ? (int) $page->ID : 0;
	}

	/**
	 * Detects a page builder used on a page.
	 *
	 * @param WP_Post $post Page.
	 * @return string Builder name or empty string.
	 */
	public static function builder( WP_Post $post ) {
		$id      = $post->ID;
		$content = (string) $post->post_content;
		$meta    = function ( $key ) use ( $id ) {
			return get_post_meta( $id, $key, true );
		};

		$checks = array(
			'Elementor'          => 'builder' === $meta( '_elementor_edit_mode' ),
			'Divi'               => 'on' === $meta( '_et_pb_use_builder' ) || false !== strpos( $content, '[et_pb_section' ),
			'WPBakery'           => 'true' === (string) $meta( '_wpb_vc_js_status' ) || false !== strpos( $content, '[vc_row' ),
			'Beaver Builder'     => (bool) $meta( '_fl_builder_enabled' ),
			'Brizy'              => (bool) $meta( 'brizy_post_uid' ) || (bool) $meta( '_brizy' ),
			'Oxygen'             => (bool) $meta( 'ct_builder_shortcodes' ) || (bool) $meta( '_ct_builder_json' ),
			'Bricks'             => 'bricks' === $meta( '_bricks_editor_mode' ),
			'Breakdance'         => (bool) $meta( '_breakdance_data' ),
			'SiteOrigin'         => (bool) $meta( 'panels_data' ),
			'Avada'              => 'active' === $meta( 'fusion_builder_status' ) || false !== strpos( $content, '[fusion_builder_container' ),
			'Thrive Architect'   => (bool) $meta( 'tve_updated_post' ),
			'Visual Composer'    => (bool) $meta( 'vcv-pageContent' ),
		);

		$found = '';
		foreach ( $checks as $name => $used ) {
			if ( $used ) {
				$found = $name;
				break;
			}
		}
		return (string) apply_filters( 'fz152_page_builder', $found, $post );
	}

	/**
	 * Publishes a document to its page.
	 *
	 * @param string $doc   Document key.
	 * @param bool   $force Whether to overwrite a page built with a page builder.
	 * @return array|WP_Error array( 'updated' => bool, 'post' => WP_Post ).
	 */
	public static function publish( $doc, $force = false ) {
		$post = self::find_page( $doc );
		if ( is_wp_error( $post ) ) {
			return $post;
		}
		if ( ! current_user_can( 'edit_post', $post->ID ) ) {
			return new WP_Error( 'fz152_forbidden', 'Недостаточно прав для изменения этой страницы.' );
		}

		$other = self::find_page( 'privacy' === $doc ? 'consent' : 'privacy' );
		if ( ! is_wp_error( $other ) && $other->ID === $post->ID ) {
			return new WP_Error( 'fz152_same_page', 'Для политики и согласия указана одна и та же страница.' );
		}

		$missing = self::missing( $doc );
		if ( $missing ) {
			return new WP_Error( 'fz152_missing', 'Заполните поля: ' . implode( ', ', $missing ) . '.' );
		}

		$builder = self::builder( $post );
		if ( '' !== $builder && ! $force ) {
			return new WP_Error( 'fz152_builder', 'Страница создана в конструкторе ' . $builder . ', поэтому её содержимое не заменено.' );
		}

		$content = self::render( $doc );
		if ( '' === trim( wp_strip_all_tags( $content ) ) ) {
			return new WP_Error( 'fz152_empty', 'Сформированный документ пуст.' );
		}
		if ( normalize_whitespace( $content ) === normalize_whitespace( $post->post_content ) ) {
			return array(
				'updated' => false,
				'post'    => $post,
			);
		}

		// Keep the replaced content as a revision even when revisions are limited or disabled.
		$keep = function ( $num, $target ) use ( $post ) {
			if ( $target->ID !== $post->ID || $num < 0 ) {
				return $num;
			}
			return max( 2, $num );
		};
		add_filter( 'wp_revisions_to_keep', $keep, 99, 2 );

		$revision = wp_save_post_revision( $post->ID );
		if ( is_wp_error( $revision ) || ! self::has_backup( $post ) ) {
			remove_filter( 'wp_revisions_to_keep', $keep, 99 );
			return new WP_Error( 'fz152_revision', 'Не удалось сохранить редакцию текущего содержимого страницы, поэтому оно не заменено.' );
		}

		$result = wp_update_post(
			array(
				'ID'           => $post->ID,
				'post_content' => wp_slash( $content ),
			),
			true
		);
		remove_filter( 'wp_revisions_to_keep', $keep, 99 );

		if ( is_wp_error( $result ) ) {
			return $result;
		}
		return array(
			'updated' => true,
			'post'    => get_post( $result ),
		);
	}

	/**
	 * Whether a revision holds the page's current content.
	 *
	 * @param WP_Post $post Page.
	 * @return bool
	 */
	private static function has_backup( WP_Post $post ) {
		foreach ( wp_get_post_revisions( $post->ID ) as $revision ) {
			if ( ! wp_is_post_autosave( $revision ) && normalize_whitespace( $revision->post_content ) === normalize_whitespace( $post->post_content ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Default consent template.
	 *
	 * @return string
	 */
	private static function consent_template() {
		return <<<'HTML'
<h2>СОГЛАСИЕ НА ОБРАБОТКУ ПЕРСОНАЛЬНЫХ ДАННЫХ</h2>
<p>Настоящим, оставляя свои персональные данные на сайте {site}{site_url}{/site}, его сервисах или его доменах и поддоменах (далее — Сайт), даю свое согласие {operator}{if_address}, адрес: {address}{/if_address} (далее — Оператор), партнерам и поставщикам услуг Оператора на обработку персональных данных в указанном в настоящем документе объеме.</p>
<p>Давая согласие, я подтверждаю, что:</p>
<ul>
<li>действую свободно, по своей воле и в своем интересе;</li>
<li>являюсь дееспособным;</li>
<li>согласие является конкретным, информированным и сознательным.</li>
</ul>
<p>Согласие дается на обработку персональных данных, как с использованием средств автоматизации, так и без использования таких средств.</p>
<p>Согласие дается на обработку следующих персональных данных:</p>
<ul>
<li>общие персональные данные: {data_categories};</li>
<li>иная информация, обрабатываемая Оператором: данные о технических средствах (устройствах) — IP-адрес, вид операционной системы, тип браузера, географическое положение, поставщик услуг сети Интернет; сведения об использовании Сайта; информация, автоматически получаемая при доступе к Сайту, в том числе с использованием cookies; информация, полученная в результате действий Субъекта персональных данных, в том числе следующие сведения: о направленных запросах, отзывах и вопросах, пользовательские клики, просмотры страниц, заполнения полей, показы и просмотры баннеров и видео; данные, характеризующие аудиторные сегменты; параметры сессии; данные о времени посещения.</li>
</ul>
<p>Цель обработки персональных данных:</p>
{purposes}
<p>Персональные данные не являются общедоступными.</p>
<p>Оператор осуществляет связанные с обработкой персональных данных процессы в целях выполнения обязательств в соответствии с {if_offer_url}{offer}Публичной офертой{/offer} и {/if_offer_url}{privacy}Политикой в отношении обработки и защиты персональных данных{/privacy}.</p>
<p>Такими обязательствами Оператора являются:</p>
<ul>
<li>предоставление Субъекту персональных данных доступа к Сайту, в том числе для постановки и выполнения различных задач;</li>
<li>оказание консультационной и технической поддержки Субъекту персональных данных;</li>
<li>направление на указанный Субъектом персональных данных адрес электронной почты сообщений, уведомлений, запросов, сведений информационного и рекламного характера;</li>
<li>проведение, при необходимости, исследований любых категорий, в том числе анализа по улучшению качества Сайта;</li>
<li>обеспечение работоспособности и безопасности Сайта;</li>
<li>осуществление звонков, направление на указанный Субъектом персональных данных телефонный номер сообщений, уведомлений, запросов, сведений информационного и рекламного характера.</li>
</ul>
<p>Я уведомлен(а), что основанием для обработки персональных данных является: ст. 24 Конституции Российской Федерации; ст. 6 Федерального закона № 152-ФЗ «О персональных данных»; {if_offer_url}акцепт {offer}Публичной оферты{/offer}; {/if_offer_url}Политика в отношении обработки и защиты персональных данных; Согласие на обработку персональных данных.</p>
<p>Я уведомлен(а), что в ходе обработки с персональными данными будут совершены следующие действия: сбор, запись, систематизация, накопление, хранение, уточнение (обновление, изменение), электронное копирование, извлечение, использование, обезличивание, блокирование, удаление и уничтожение.</p>
<p>Я уведомлен(а), что персональные данные обрабатываются {retention}. Также уведомлен(а), что обработка персональных данных может быть прекращена по запросу Субъекта персональных данных.</p>
<p>Я уведомлен(а), что согласие может быть отозвано Субъектом персональных данных или его представителем путем направления письменного заявления на адрес электронной почты: {email}.</p>
<p>Я уведомлен(а), что в случае отзыва физическим лицом или его представителем согласия на обработку персональных данных Оператор вправе продолжить обработку персональных данных без согласия физического лица при наличии оснований, указанных в пунктах 2–11 части 1 статьи 6, части 2 статьи 10 и части 2 статьи 11 Федерального закона от 27 июля 2006 года № 152-ФЗ «О персональных данных».</p>
<p>Я уведомлен(а), что Согласие действует все время до момента прекращения обработки персональных данных.</p>
<p>Я уведомлен(а), что во всем остальном, что не предусмотрено настоящим Согласием, Оператор и Субъекты персональных данных руководствуются Политикой в отношении обработки и защиты персональных данных и применимыми нормами действующего законодательства Российской Федерации.</p>
<p>Я уведомлен(а), что по поручению Оператора мои персональные данные могут обрабатываться следующими лицами: {processors}, и даю на это свое согласие.</p>
<p>Оформляя заявку на сайте, я подтверждаю, что ознакомлен(а) с политикой обработки персональных данных: {privacy}{privacy_url}{/privacy}</p>
HTML;
	}

	/**
	 * Default privacy policy template.
	 *
	 * @return string
	 */
	private static function privacy_template() {
		return <<<'HTML'
<h2>ПОЛИТИКА В ОТНОШЕНИИ ОБРАБОТКИ И ЗАЩИТЫ ПЕРСОНАЛЬНЫХ ДАННЫХ</h2>
<h3>1. Общие положения</h3>
<p>1.1. Настоящая Политика определяет порядок обработки и защиты персональных данных пользователей сайта {site}{site_url}{/site} (далее — Сайт) и разработана в соответствии с Федеральным законом от 27 июля 2006 года № 152-ФЗ «О персональных данных» (далее — Закон).</p>
<p>1.2. Политика применяется ко всем персональным данным, которые Оператор получает от посетителей Сайта.</p>
<p>1.3. Политика является общедоступным документом и публикуется на Сайте в соответствии с частью 2 статьи 18.1 Закона.</p>
<h3>2. Сведения об Операторе</h3>
<ul>
<li>Оператор: {operator}</li>
{if_address}<li>Адрес: {address}</li>{/if_address}
{if_inn}<li>ИНН: {inn}</li>{/if_inn}
{if_ogrn}<li>ОГРН (ОГРНИП): {ogrn}</li>{/if_ogrn}
{if_phone}<li>Телефон: {phone}</li>{/if_phone}
<li>Электронная почта: {email}</li>
</ul>
<h3>3. Основные понятия</h3>
<p>3.1. Персональные данные — любая информация, относящаяся к прямо или косвенно определенному или определяемому физическому лицу (Субъекту персональных данных).</p>
<p>3.2. Обработка персональных данных — любое действие (операция) или совокупность действий (операций) с персональными данными, совершаемых с использованием средств автоматизации или без их использования.</p>
<p>3.3. Иные понятия используются в значениях, установленных Законом.</p>
<h3>4. Цели обработки персональных данных</h3>
{purposes}
<p>Персональные данные также обрабатываются для предоставления доступа к Сайту, оказания консультационной и технической поддержки, направления информационных и рекламных сообщений, улучшения качества Сайта и обеспечения его работоспособности и безопасности.</p>
<h3>5. Категории субъектов и перечень персональных данных</h3>
<p>5.1. Оператор обрабатывает персональные данные посетителей Сайта и лиц, направляющих заявки и обращения через Сайт.</p>
<p>5.2. Общие персональные данные: {data_categories}.</p>
<p>5.3. Иная информация: IP-адрес, вид операционной системы, тип браузера, географическое положение, поставщик услуг сети Интернет, сведения об использовании Сайта, в том числе получаемые с использованием cookies, сведения о направленных запросах, отзывах и вопросах, пользовательские клики, просмотры страниц, параметры сессии и данные о времени посещения.</p>
<p>5.4. Оператор не обрабатывает специальные категории персональных данных и биометрические персональные данные через Сайт.</p>
<h3>6. Правовые основания обработки</h3>
<ul>
<li>{consent}согласие Субъекта персональных данных на обработку персональных данных{/consent};</li>
<li>заключение и исполнение договора, стороной которого является Субъект персональных данных{if_offer_url}, в том числе {offer}Публичной оферты{/offer}{/if_offer_url};</li>
<li>исполнение обязанностей, возложенных на Оператора законодательством Российской Федерации.</li>
</ul>
<h3>7. Порядок и условия обработки</h3>
<p>7.1. Оператор совершает с персональными данными следующие действия: сбор, запись, систематизацию, накопление, хранение, уточнение (обновление, изменение), электронное копирование, извлечение, использование, обезличивание, блокирование, удаление и уничтожение.</p>
<p>7.2. Обработка осуществляется как с использованием средств автоматизации, так и без их использования.</p>
<p>7.3. При сборе персональных данных граждан Российской Федерации Оператор обеспечивает их запись, систематизацию, накопление, хранение, уточнение и извлечение с использованием баз данных, находящихся на территории Российской Федерации.</p>
<p>7.4. Оператор не раскрывает персональные данные третьим лицам и не распространяет их без согласия Субъекта персональных данных, если иное не предусмотрено федеральным законом.</p>
<p>7.5. Оператор вправе поручить обработку персональных данных следующим лицам: {processors}. Такие лица обязаны соблюдать конфиденциальность и обеспечивать безопасность персональных данных.</p>
<h3>8. Файлы cookie и веб-аналитика</h3>
<p>8.1. Сайт использует файлы cookie и сервис веб-аналитики Яндекс.Метрика для анализа посещаемости и улучшения работы Сайта.</p>
<p>8.2. Посетитель может принять или отклонить использование аналитических cookie в баннере на Сайте. Выбор посетителя хранится в браузере {consent_days} дн. Посетитель также может удалить или отключить cookie в настройках браузера.</p>
<h3>9. Сроки обработки и уничтожение</h3>
<p>9.1. Персональные данные обрабатываются {retention}.</p>
<p>9.2. По достижении целей обработки, при отзыве согласия или по требованию Субъекта персональных данных Оператор прекращает обработку и уничтожает персональные данные в сроки, установленные статьей 21 Закона, если у Оператора нет иных законных оснований для их обработки.</p>
<h3>10. Права Субъекта персональных данных</h3>
<p>10.1. Субъект персональных данных вправе:</p>
<ul>
<li>получать сведения об обработке своих персональных данных;</li>
<li>требовать уточнения, блокирования или уничтожения персональных данных, если они являются неполными, устаревшими, неточными, незаконно полученными или не являются необходимыми для заявленной цели обработки;</li>
<li>отозвать согласие на обработку персональных данных;</li>
<li>требовать прекращения обработки персональных данных;</li>
<li>обжаловать действия или бездействие Оператора в Роскомнадзоре или в судебном порядке.</li>
</ul>
<p>10.2. Запросы и отзыв согласия направляются на адрес электронной почты {email}. Оператор отвечает на запрос в течение 10 рабочих дней с момента его получения. Этот срок может быть продлен не более чем на 5 рабочих дней с направлением мотивированного уведомления.</p>
<h3>11. Защита персональных данных</h3>
<p>11.1. Оператор принимает правовые, организационные и технические меры, предусмотренные статьями 18.1 и 19 Закона, для защиты персональных данных от неправомерного или случайного доступа, уничтожения, изменения, блокирования, копирования, предоставления и распространения.</p>
<h3>12. Заключительные положения</h3>
<p>12.1. Оператор вправе вносить изменения в настоящую Политику. Новая редакция вступает в силу с момента ее размещения на Сайте, если иное не предусмотрено новой редакцией.</p>
<p>12.2. Вопросы, связанные с обработкой персональных данных, можно направить Оператору по адресу электронной почты {email}.</p>
HTML;
	}
}
