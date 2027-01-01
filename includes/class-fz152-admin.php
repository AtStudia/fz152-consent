<?php
/**
 * Admin settings page.
 *
 * @package FZ152_Consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings API integration.
 */
class FZ152_Admin {

	const PAGE = 'fz152-consent';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'register' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( FZ152_FILE ), array( __CLASS__, 'action_links' ) );
		add_filter( 'option_page_capability_' . FZ152_Settings::OPTION, array( __CLASS__, 'capability' ) );
		add_action( 'wp_ajax_fz152_preview_document', array( __CLASS__, 'preview_document' ) );
		add_filter( 'wp_redirect', array( __CLASS__, 'publish_after_save' ) );
	}

	/**
	 * Publishes documents after the settings form is saved.
	 *
	 * @param string $location Redirect URL.
	 * @return string
	 */
	public static function publish_after_save( $location ) {
		global $pagenow;
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- options.php verifies the nonce before redirecting.
		if ( 'options.php' !== $pagenow || ! isset( $_POST['option_page'] ) || FZ152_Settings::OPTION !== $_POST['option_page'] || ! current_user_can( 'manage_options' ) ) {
			return $location;
		}
		if ( ! isset( $_POST[ FZ152_Settings::OPTION ] ) || ! is_array( $_POST[ FZ152_Settings::OPTION ] ) ) {
			return $location;
		}
		$manual = isset( $_POST['fz152_publish'] ) && is_string( $_POST['fz152_publish'] ) ? sanitize_key( wp_unslash( $_POST['fz152_publish'] ) ) : '';
		$force  = isset( $_POST['fz152_force_builder'] ) && is_array( $_POST['fz152_force_builder'] ) ? array_map( 'sanitize_key', array_keys( $_POST['fz152_force_builder'] ) ) : array();
		// phpcs:enable

		FZ152_Settings::flush();
		$errors = get_transient( 'settings_errors' );
		$errors = is_array( $errors ) ? $errors : array();

		foreach ( FZ152_Documents::documents() as $doc => $title ) {
			$is_manual = $manual === $doc;
			if ( ! $is_manual && ! FZ152_Settings::get( $doc . '_autopublish' ) ) {
				continue;
			}
			$result = FZ152_Documents::publish( $doc, $is_manual && in_array( $doc, $force, true ) );
			if ( is_wp_error( $result ) ) {
				$message = $title . ': ' . $result->get_error_message();
				$type    = 'error';
			} elseif ( $result['updated'] ) {
				$message = $title . ': текст опубликован на странице «' . get_the_title( $result['post'] ) . '». Прежнее содержимое сохранено в редакциях страницы.';
				$type    = 'success';
			} elseif ( $is_manual ) {
				$message = $title . ': на странице уже опубликован этот текст.';
				$type    = 'info';
			} else {
				continue;
			}
			$errors[] = array(
				'setting' => FZ152_Settings::OPTION,
				'code'    => 'fz152_publish_' . $doc,
				'message' => esc_html( $message ),
				'type'    => $type,
			);
		}

		set_transient( 'settings_errors', $errors, 30 );
		return $location;
	}

	/**
	 * Returns a preview of a document built from the submitted form values.
	 */
	public static function preview_document() {
		check_ajax_referer( 'fz152_preview', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( null, 403 );
		}
		$doc = isset( $_POST['doc'] ) && is_string( $_POST['doc'] ) ? sanitize_key( wp_unslash( $_POST['doc'] ) ) : '';
		if ( ! isset( FZ152_Documents::documents()[ $doc ] ) || empty( $_POST[ FZ152_Settings::OPTION ] ) || ! is_array( $_POST[ FZ152_Settings::OPTION ] ) ) {
			wp_send_json_error( null, 400 );
		}
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Sanitized by FZ152_Settings::sanitize().
		$input = wp_unslash( $_POST[ FZ152_Settings::OPTION ] );
		FZ152_Settings::override( FZ152_Settings::sanitize( $input ) );

		wp_send_json_success(
			array(
				'html'   => FZ152_Documents::render( $doc, true ),
				'status' => self::page_status( $doc ),
			)
		);
	}

	/**
	 * Describes the target page of a document.
	 *
	 * @param string $doc Document key.
	 * @return string HTML.
	 */
	private static function page_status( $doc ) {
		$page = FZ152_Documents::find_page( $doc );
		if ( is_wp_error( $page ) ) {
			return '<div class="notice notice-warning inline"><p>' . esc_html( $page->get_error_message() ) . '</p></div>';
		}

		$html = '<p>Страница: <a href="' . esc_url( get_permalink( $page ) ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $page ) ) . '</a>';
		$edit = get_edit_post_link( $page->ID );
		if ( $edit ) {
			$html .= ' · <a href="' . esc_url( $edit ) . '">Редактировать</a>';
		}
		$html .= '</p>';

		if ( 'publish' !== $page->post_status ) {
			$html .= '<div class="notice notice-warning inline"><p>Страница не опубликована. Текст будет записан в неё, но статус страницы не изменится.</p></div>';
		}
		$builder = FZ152_Documents::builder( $page );
		if ( '' !== $builder ) {
			$html .= '<div class="notice notice-warning inline"><p>Страница создана в конструкторе ' . esc_html( $builder ) . '. Автоматическая публикация её пропустит. Если заменить содержимое вручную, конструктор может продолжить показывать прежний макет.</p></div>';
		}
		$missing = FZ152_Documents::missing( $doc );
		if ( $missing ) {
			$html .= '<div class="notice notice-warning inline"><p>Для публикации заполните поля: ' . esc_html( implode( ', ', $missing ) ) . '.</p></div>';
		}
		return $html;
	}

	/**
	 * Renders the document editors.
	 */
	private static function render_documents() {
		$option = FZ152_Settings::OPTION;
		?>
		<details class="fz152-placeholders">
		<summary><strong>Подстановки в шаблонах</strong></summary>
		<p>Нажмите на подстановку, чтобы вставить её в последний выбранный шаблон.</p>
		<table class="widefat striped fz152-help">
			<tbody>
				<?php foreach ( FZ152_Documents::placeholders() as $name => $def ) : ?>
					<tr><td><button type="button" class="button-link fz152-insert" data-token="<?php echo esc_attr( '{' . $name . '}' ); ?>"><code><?php echo esc_html( '{' . $name . '}' ); ?></code></button></td><td><?php echo esc_html( $def[1] ); ?></td></tr>
				<?php endforeach; ?>
				<tr><td><code>{privacy}текст{/privacy}</code></td><td>Ссылка на страницу политики. Так же работают {consent}, {offer} и {site}.</td></tr>
				<tr><td><code>{if_address}…{/if_address}</code></td><td>Выводит фрагмент, только если значение заполнено. Вместо address можно указать любую подстановку.</td></tr>
			</tbody>
		</table>
		</details>

		<?php foreach ( FZ152_Documents::documents() as $doc => $title ) : ?>
			<div class="fz152-doc" data-doc="<?php echo esc_attr( $doc ); ?>">
				<h2><?php echo esc_html( $title ); ?></h2>
				<div class="fz152-doc__status"><?php echo self::page_status( $doc ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<div class="fz152-doc__grid">
					<div>
						<label for="fz152_<?php echo esc_attr( $doc ); ?>_template"><strong>Шаблон</strong></label>
						<textarea id="fz152_<?php echo esc_attr( $doc ); ?>_template" class="fz152-doc__template code" name="<?php echo esc_attr( $option . '[' . $doc . '_template]' ); ?>" rows="24" data-default="<?php echo esc_attr( FZ152_Documents::default_template( $doc ) ); ?>"><?php echo esc_textarea( FZ152_Documents::template( $doc ) ); ?></textarea>
						<p class="description">Можно использовать HTML-разметку или обычный текст с абзацами через пустую строку.</p>
						<p>
							<button type="button" class="button fz152-doc__preview-btn">Предпросмотр</button>
							<button type="button" class="button fz152-doc__reset">Сбросить шаблон</button>
						</p>
					</div>
					<div>
						<strong>Предпросмотр</strong>
						<div class="fz152-doc__preview" aria-live="polite"><?php echo FZ152_Documents::render( $doc, true ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
					</div>
				</div>
				<p>
					<label><input type="checkbox" id="fz152_<?php echo esc_attr( $doc ); ?>_autopublish" name="<?php echo esc_attr( $option . '[' . $doc . '_autopublish]' ); ?>" value="1" <?php checked( 1, (int) FZ152_Settings::get( $doc . '_autopublish' ) ); ?>> Автоматически публиковать текст на странице при каждом сохранении настроек</label>
				</p>
				<p>
					<button type="submit" class="button button-secondary fz152-doc__publish" name="fz152_publish" value="<?php echo esc_attr( $doc ); ?>">Сохранить и опубликовать на странице</button>
				</p>
				<?php
				$page = FZ152_Documents::find_page( $doc );
				if ( ! is_wp_error( $page ) && '' !== FZ152_Documents::builder( $page ) ) :
					?>
					<p><label><input type="checkbox" name="fz152_force_builder[<?php echo esc_attr( $doc ); ?>]" value="1"> Всё равно заменить содержимое страницы, созданной в конструкторе (только для ручной публикации)</label></p>
				<?php endif; ?>
				<p class="description">Публикация заменяет содержимое страницы. Прежний текст сохраняется в редакциях страницы.</p>
			</div>
		<?php endforeach; ?>
		<?php
	}

	/**
	 * Capability required to save settings.
	 *
	 * @return string
	 */
	public static function capability() {
		return 'manage_options';
	}

	/**
	 * Adds the settings page.
	 */
	public static function menu() {
		add_options_page( 'Согласие 152-ФЗ', 'Согласие 152-ФЗ', 'manage_options', self::PAGE, array( __CLASS__, 'render_page' ) );
	}

	/**
	 * Adds a settings link on the plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE ) ) . '">Настройки</a>' );
		return $links;
	}

	/**
	 * Field definitions grouped by section.
	 *
	 * @return array
	 */
	private static function sections() {
		return array(
			'operator'   => array(
				'title'  => 'Оператор персональных данных',
				'fields' => array(
					'operator_name'  => array( 'text', 'ФИО или название организации', '' ),
					'site_url'       => array( 'url', 'Адрес сайта', 'Если поле пустое, используется адрес этого сайта: ' . home_url( '/' ) ),
					'privacy_url'    => array( 'url', 'Адрес страницы политики конфиденциальности', 'Если поле пустое, используется адрес на этом сайте: ' . FZ152_Settings::default_page_url( 'privacy_url' ) ),
					'consent_url'    => array( 'url', 'Адрес страницы согласия на обработку персональных данных', 'Если поле пустое, используется адрес на этом сайте: ' . FZ152_Settings::default_page_url( 'consent_url' ) ),
					'operator_email' => array( 'email', 'Email оператора персональных данных', 'Адрес владельца сайта для связи.' ),
					'operator_address' => array( 'text', 'Адрес оператора', 'Используется в документах. Пустые необязательные поля в шаблонах по умолчанию не выводятся.' ),
					'operator_inn'   => array( 'text', 'ИНН', '' ),
					'operator_ogrn'  => array( 'text', 'ОГРН или ОГРНИП', '' ),
					'operator_phone' => array( 'text', 'Телефон оператора', '' ),
				),
			),
			'banner'     => array(
				'title'  => 'Баннер cookie',
				'fields' => array(
					'banner_title'    => array( 'text', 'Заголовок баннера', '' ),
					'banner_text'     => array( 'textarea', 'Текст баннера', 'Можно использовать подстановки и простую HTML-разметку (ссылки, жирный, курсив).' ),
					'reject_label'    => array( 'text', 'Кнопка отказа', '' ),
					'accept_label'    => array( 'text', 'Кнопка согласия', '' ),
					'privacy_label'   => array( 'text', 'Текст ссылки на политику', '' ),
					'consent_label'   => array( 'text', 'Текст ссылки на согласие', '' ),
					'show_banner_links' => array( 'checkbox', 'Ссылки в баннере', 'Показывать в баннере ссылки на политику конфиденциальности и согласие на обработку персональных данных. Ссылка без адреса не выводится.' ),
					'analytics_mode'  => array(
						'radio',
						'Загрузка аналитики',
						'',
						array(
							'opt_in'  => 'Не загружать аналитику, пока посетитель не нажмёт «Принять» (рекомендуется)',
							'opt_out' => 'Загружать аналитику сразу и отключать её, если посетитель нажмёт «отклонить»',
						),
					),
					'consent_days'    => array( 'number', 'Срок хранения выбора, дней', '' ),
					'show_reopen'     => array( 'checkbox', 'Изменение выбора', 'Показывать кнопку для повторного открытия баннера после выбора' ),
					'reopen_label'    => array( 'text', 'Текст кнопки повторного открытия', 'Баннер также открывается ссылкой на #fz152-cookie или шорткодом [fz152_cookie_settings].' ),
					'extra_scripts'   => array( 'list', 'Дополнительные скрипты для блокировки', 'Фрагмент адреса или кода скрипта, по одному в строке. Яндекс.Метрика и основные счётчики блокируются автоматически.' ),
					'allowed_cookies' => array( 'list', 'Дополнительные необходимые cookie', 'Имена cookie, которые сохраняются после отказа, по одному в строке. Можно использовать * в конце имени. Cookie входа WordPress, корзины и выбора согласия сохраняются всегда.' ),
				),
			),
			'appearance' => array(
				'title'  => 'Внешний вид',
				'fields' => array(
					'position'      => array( 'select', 'Расположение баннера', '', FZ152_Settings::positions() ),
					'bg_color'      => array( 'color', 'Цвет фона', '' ),
					'text_color'    => array( 'color', 'Цвет текста', '' ),
					'link_color'    => array( 'color', 'Цвет ссылок', '' ),
					'accept_bg'     => array( 'color', 'Фон кнопки согласия', '' ),
					'accept_text'   => array( 'color', 'Текст кнопки согласия', '' ),
					'reject_bg'     => array( 'color', 'Фон кнопки отказа', '' ),
					'reject_text'   => array( 'color', 'Текст кнопки отказа', '' ),
					'reject_border' => array( 'color', 'Рамка кнопки отказа', '' ),
					'width'         => array( 'number', 'Ширина баннера, px', 'На мобильных устройствах баннер занимает всю ширину экрана.' ),
					'padding'       => array( 'number', 'Внутренний отступ, px', '' ),
					'offset'        => array( 'number', 'Отступ от края экрана, px', '' ),
					'font_size'     => array( 'number', 'Размер текста, px', '' ),
					'title_size'    => array( 'number', 'Размер заголовка, px', '' ),
					'radius'        => array( 'number', 'Скругление баннера, px', '' ),
					'button_radius' => array( 'number', 'Скругление кнопок, px', '' ),
					'button_font_size' => array( 'number', 'Размер текста кнопок, px', 'Ширина кнопки складывается из размера текста и внутреннего отступа.' ),
					'button_padding' => array( 'number', 'Внутренний отступ кнопок, px', '' ),
				),
			),
			'footer'     => array(
				'title'  => 'Подвал',
				'fields' => array(
					'footer_notice' => array( 'checkbox', 'Уведомление в подвале', 'Показывать уведомление в подвале сайта' ),
					'footer_text'   => array( 'textarea', 'Текст уведомления', 'Ссылки: {privacy}текст{/privacy} — страница политики, {consent}текст{/consent} — страница согласия. Если адрес страницы не задан, выводится обычный текст. Можно использовать подстановки и простую HTML-разметку.' ),
					'footer_font_size' => array( 'number', 'Размер текста, px', '' ),
					'footer_text_color' => array( 'color', 'Цвет текста', '' ),
					'footer_link_color' => array( 'color', 'Цвет ссылок', '' ),
					'footer_bg_color' => array( 'color', 'Цвет фона', 'Оставьте поле пустым, чтобы фон был прозрачным.' ),
					'footer_align'  => array( 'select', 'Выравнивание', '', FZ152_Settings::footer_alignments() ),
					'footer_padding' => array( 'number', 'Внутренний отступ, px', '' ),
					'footer_border' => array( 'checkbox', 'Верхняя граница', 'Показывать тонкую линию над уведомлением' ),
				),
			),
			'forms'      => array(
				'title'  => 'Формы',
				'fields' => array(
					'form_text'       => array( 'textarea', 'Текст уведомления в формах', 'Ссылки: {consent}текст{/consent} — страница согласия, {privacy}текст{/privacy} — страница политики. Если адрес страницы не задан, выводится обычный текст.' ),
					'form_text_color' => array( 'color', 'Цвет текста', 'Цвет текста согласия в формах. Ссылки сохраняют цвет из настроек внешнего вида.' ),
					'form_font_size'  => array( 'number', 'Размер текста, px', '' ),
					'form_error'      => array( 'text', 'Сообщение, если флажок не отмечен', '' ),
					'form_exclusions' => array( 'list', 'Исключённые формы', 'CSS-селекторы форм, по одному в строке, например #my-form. По умолчанию исключены формы поиска, входа, корзины и добавления в корзину WooCommerce, сортировки каталога, фильтра цены и Search & Filter.' ),
				),
			),
			'documents'  => array(
				'title'  => 'Документы',
				'fields' => array(
					'data_categories' => array( 'textarea', 'Перечень персональных данных', 'Какие данные собирают формы сайта. Пункты разделяйте запятыми. Фраза «фамилия, имя, отчество» остаётся одним пунктом. В политике конфиденциальности каждый пункт выводится отдельной строкой списка.' ),
					'purposes'        => array( 'textarea', 'Цели обработки', 'По одной цели в строке.' ),
					'processors'      => array( 'textarea', 'Обработка по поручению оператора', 'Кто обрабатывает данные по поручению оператора.' ),
					'retention'       => array( 'textarea', 'Срок обработки', 'Продолжение фразы «персональные данные обрабатываются…».' ),
					'offer_url'       => array( 'url', 'Адрес страницы публичной оферты', 'Необязательно. Если поле пустое, упоминания оферты в шаблонах по умолчанию не выводятся.' ),
					'delete_on_uninstall' => array( 'checkbox', 'Удаление данных', 'Удалять настройки плагина и кэш обновлений при удалении плагина. Опубликованные страницы остаются на сайте.' ),
				),
			),
		);
	}

	/**
	 * Registers the setting, sections and fields.
	 */
	public static function register() {
		register_setting(
			FZ152_Settings::OPTION,
			FZ152_Settings::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( 'FZ152_Settings', 'sanitize' ),
				'default'           => FZ152_Settings::defaults(),
			)
		);

		foreach ( self::sections() as $id => $section ) {
			add_settings_section( 'fz152_' . $id, $section['title'], '__return_false', self::PAGE . '-' . $id );
			foreach ( $section['fields'] as $key => $field ) {
				add_settings_field(
					'fz152_' . $key,
					'<label for="fz152_' . esc_attr( $key ) . '">' . esc_html( $field[1] ) . '</label>',
					array( __CLASS__, 'render_field' ),
					self::PAGE . '-' . $id,
					'fz152_' . $id,
					array(
						'key'   => $key,
						'field' => $field,
					)
				);
			}
		}
	}

	/**
	 * Renders one field.
	 *
	 * @param array $args Field args.
	 */
	public static function render_field( $args ) {
		$key   = $args['key'];
		$field = $args['field'];
		$type  = $field[0];
		$all   = FZ152_Settings::all();
		$value = $all[ $key ];
		if ( in_array( $key, array( 'privacy_url', 'consent_url' ), true ) && ! FZ152_Settings::has_saved_url( $key ) ) {
			$value = '';
		}
		$id    = 'fz152_' . $key;
		$name  = FZ152_Settings::OPTION . '[' . $key . ']';

		switch ( $type ) {
			case 'textarea':
			case 'list':
				printf(
					'<textarea id="%1$s" name="%2$s" rows="%3$d" class="large-text%4$s">%5$s</textarea>',
					esc_attr( $id ),
					esc_attr( $name ),
					'list' === $type ? 4 : 6,
					'list' === $type ? ' code' : '',
					esc_textarea( $value )
				);
				break;
			case 'select':
				printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
				foreach ( $field[3] as $opt => $label ) {
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $opt ), selected( $value, $opt, false ), esc_html( $label ) );
				}
				echo '</select>';
				break;
			case 'radio':
				echo '<fieldset>';
				foreach ( $field[3] as $opt => $label ) {
					printf(
						'<label style="display:block;margin-bottom:6px"><input type="radio" name="%1$s" value="%2$s" %3$s> %4$s</label>',
						esc_attr( $name ),
						esc_attr( $opt ),
						checked( $value, $opt, false ),
						esc_html( $label )
					);
				}
				echo '</fieldset>';
				break;
			case 'checkbox':
				printf(
					'<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s> %4$s</label>',
					esc_attr( $id ),
					esc_attr( $name ),
					checked( 1, (int) $value, false ),
					esc_html( $field[2] )
				);
				return;
			case 'color':
				$defaults = FZ152_Settings::defaults();
				printf(
					'<input type="text" class="fz152-color" id="%1$s" name="%2$s" value="%3$s" data-default-color="%4$s">',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( $defaults[ $key ] )
				);
				break;
			case 'number':
				$ranges = FZ152_Settings::int_fields();
				printf(
					'<input type="number" class="small-text" id="%1$s" name="%2$s" value="%3$d" min="%4$d" max="%5$d">',
					esc_attr( $id ),
					esc_attr( $name ),
					(int) $value,
					(int) $ranges[ $key ][0],
					(int) $ranges[ $key ][1]
				);
				break;
			default:
				printf(
					'<input type="%1$s" class="regular-text" id="%2$s" name="%3$s" value="%4$s" placeholder="%5$s">',
					esc_attr( $type ),
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_attr( 'site_url' === $key ? home_url( '/' ) : FZ152_Settings::default_page_url( $key ) )
				);
		}

		if ( '' !== $field[2] ) {
			echo '<p class="description">' . esc_html( $field[2] ) . '</p>';
		}
	}

	/**
	 * Enqueues admin assets on the settings page.
	 *
	 * @param string $hook Hook suffix.
	 */
	public static function assets( $hook ) {
		if ( 'settings_page_' . self::PAGE !== $hook ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'fz152-admin', FZ152_URL . 'assets/admin.css', array(), FZ152_VERSION );
		wp_enqueue_script( 'fz152-admin', FZ152_URL . 'assets/admin.js', array( 'jquery', 'wp-color-picker' ), FZ152_VERSION, true );
		wp_add_inline_script( 'fz152-admin', 'window.fz152Admin = ' . wp_json_encode( array( 'nonce' => wp_create_nonce( 'fz152_preview' ) ) ) . ';', 'before' );
	}

	/**
	 * Renders the settings page.
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		?>
		<div class="wrap fz152-admin">
			<h1>Согласие 152-ФЗ</h1>
			<nav class="nav-tab-wrapper">
				<?php foreach ( self::sections() as $id => $section ) : ?>
					<a href="#fz152-tab-<?php echo esc_attr( $id ); ?>" class="nav-tab" data-tab="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $section['title'] ); ?></a>
				<?php endforeach; ?>
				<a href="#fz152-tab-shortcodes" class="nav-tab" data-tab="shortcodes">Подстановки и шорткоды</a>
			</nav>
			<form method="post" action="options.php">
				<?php settings_fields( FZ152_Settings::OPTION ); ?>
				<?php // Default submit, so pressing Enter never triggers publishing. ?>
				<button type="submit" class="screen-reader-text" tabindex="-1" aria-hidden="true">Сохранить настройки</button>
				<?php foreach ( array_keys( self::sections() ) as $id ) : ?>
					<div class="fz152-tab" id="fz152-tab-<?php echo esc_attr( $id ); ?>">
						<?php if ( 'documents' === $id ) : ?>
							<div class="notice notice-info inline fz152-review"><p>Шаблоны документов — это заготовки. Перед публикацией проверьте их и приведите в соответствие с тем, как вы обрабатываете персональные данные. При необходимости покажите их юристу.</p></div>
						<?php endif; ?>
						<?php do_settings_sections( self::PAGE . '-' . $id ); ?>
						<?php
						if ( 'documents' === $id ) {
							self::render_documents();
						}
						?>
					</div>
				<?php endforeach; ?>
				<div class="fz152-tab" id="fz152-tab-shortcodes">
					<h2>Подстановки в текстах</h2>
					<p>Используйте в заголовке и тексте баннера и в уведомлении форм:</p>
					<table class="widefat striped fz152-help">
						<tbody>
							<tr><td><code>{operator}</code></td><td>ФИО или название организации</td></tr>
							<tr><td><code>{site_url}</code></td><td>Адрес сайта</td></tr>
							<tr><td><code>{email}</code></td><td>Email оператора</td></tr>
							<tr><td><code>{privacy_url}</code></td><td>Адрес страницы политики конфиденциальности</td></tr>
							<tr><td><code>{consent_url}</code></td><td>Адрес страницы согласия</td></tr>
							<tr><td><code>{privacy}текст{/privacy}</code></td><td>Ссылка на страницу политики конфиденциальности</td></tr>
							<tr><td><code>{consent}текст{/consent}</code></td><td>Ссылка на страницу согласия</td></tr>
						</tbody>
					</table>
					<h2>Шорткоды для страниц сайта</h2>
					<table class="widefat striped fz152-help">
						<tbody>
							<?php foreach ( FZ152_Text::shortcodes() as $code => $desc ) : ?>
								<tr><td><code><?php echo esc_html( $code ); ?></code></td><td><?php echo esc_html( $desc ); ?></td></tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<p>Добавьте <code>link="1"</code>, чтобы вывести адрес или email ссылкой, например <code>[fz152_email link="1"]</code>.</p>
				</div>
				<?php submit_button( 'Сохранить настройки' ); ?>
			</form>
		</div>
		<?php
	}
}
