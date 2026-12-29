<?php
/**
 * Server-side verification of form consent.
 *
 * @package FZ152_Consent
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Verifies the consent checkbox in supported form handlers.
 */
class FZ152_Forms {

	const FIELD  = 'fz152_consent';
	const MARKER = 'fz152_form';
	const EXEMPT = 'fz152_exempt';

	/**
	 * Registers hooks.
	 */
	public static function init() {
		// WordPress comments and registration.
		add_action( 'pre_comment_on_post', array( __CLASS__, 'check_comment' ), 1 );
		add_filter( 'registration_errors', array( __CLASS__, 'check_wp_error' ), 10 );

		// Contact Form 7.
		add_filter( 'wpcf7_validate', array( __CLASS__, 'check_cf7' ), 99 );

		// WPForms.
		add_action( 'wpforms_process_before', array( __CLASS__, 'check_wpforms' ), 10, 2 );

		// Elementor Pro.
		add_action( 'elementor_pro/forms/validation', array( __CLASS__, 'check_elementor' ), 10, 2 );

		// Gravity Forms.
		add_filter( 'gform_validation', array( __CLASS__, 'check_gravity' ), 99 );

		// Fluent Forms.
		add_filter( 'fluentform/validation_errors', array( __CLASS__, 'check_fluent' ), 99, 2 );

		// Forminator.
		add_filter( 'forminator_custom_form_submit_errors', array( __CLASS__, 'check_forminator' ), 99 );

		// WooCommerce.
		add_action( 'woocommerce_after_checkout_validation', array( __CLASS__, 'check_wc_checkout' ), 10, 2 );
		add_filter( 'woocommerce_process_registration_errors', array( __CLASS__, 'check_wp_error' ), 10 );
	}

	/**
	 * Reads a submitted value from the request.
	 *
	 * @param string     $key  Field name.
	 * @param array|null $data Optional data array.
	 * @return string
	 */
	private static function value( $key, $data = null ) {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- The hosting form handler verifies its own nonce.
		if ( null === $data ) {
			$data = wp_unslash( $_POST );
		}
		// phpcs:enable
		if ( isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ) {
			return sanitize_text_field( (string) $data[ $key ] );
		}
		return '';
	}

	/**
	 * Whether consent is missing.
	 *
	 * @param bool       $strict True when the handler always receives every form field.
	 * @param array|null $data   Optional data array.
	 * @return bool
	 */
	private static function missing( $strict = true, $data = null ) {
		if ( '1' === self::value( self::FIELD, $data ) ) {
			return false;
		}
		// Forms excluded by the admin's CSS selectors are flagged in the browser.
		if ( '1' === self::value( self::EXEMPT, $data ) && FZ152_Settings::lines( 'form_exclusions' ) ) {
			return false;
		}
		if ( ! $strict && '1' !== self::value( self::MARKER, $data ) ) {
			return false;
		}
		return (bool) apply_filters( 'fz152_consent_missing', true, $data );
	}

	/**
	 * Error message.
	 *
	 * @return string
	 */
	private static function message() {
		return (string) FZ152_Settings::get( 'form_error' );
	}

	/**
	 * Whether the current request comes from the wp-admin screens.
	 *
	 * @return bool
	 */
	private static function is_backend() {
		return ( is_admin() && ! wp_doing_ajax() ) || ( defined( 'WP_CLI' ) && WP_CLI ) || wp_doing_cron();
	}

	/**
	 * WordPress comment form.
	 */
	public static function check_comment() {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Core comment submission has no nonce.
		if ( self::is_backend() || ! isset( $_POST['comment_post_ID'] ) || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}
		if ( self::missing() ) {
			wp_die( esc_html( self::message() ), '', array( 'response' => 400, 'back_link' => true ) );
		}
	}

	/**
	 * Handlers that collect errors in a WP_Error.
	 *
	 * @param WP_Error $errors Errors.
	 * @return WP_Error
	 */
	public static function check_wp_error( $errors ) {
		if ( self::is_backend() || ! is_wp_error( $errors ) || empty( $_POST ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return $errors;
		}
		if ( self::missing( false ) ) {
			$errors->add( 'fz152_consent', esc_html( self::message() ) );
		}
		return $errors;
	}

	/**
	 * Contact Form 7.
	 *
	 * @param WPCF7_Validation $result Validation result.
	 * @return WPCF7_Validation
	 */
	public static function check_cf7( $result ) {
		if ( self::missing() ) {
			$result->invalidate(
				array(
					'type' => 'checkbox',
					'name' => self::FIELD,
				),
				self::message()
			);
		}
		return $result;
	}

	/**
	 * WPForms.
	 *
	 * @param array $entry     Entry.
	 * @param array $form_data Form data.
	 */
	public static function check_wpforms( $entry, $form_data ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		if ( self::is_backend() || ! function_exists( 'wpforms' ) || empty( $_POST['wpforms'] ) ) {
			return;
		}
		if ( self::missing() ) {
			$id = isset( $form_data['id'] ) ? $form_data['id'] : 0;
			wpforms()->obj( 'process' )->errors[ $id ]['header'] = esc_html( self::message() );
		}
	}

	/**
	 * Elementor Pro forms.
	 *
	 * @param object $record       Form record.
	 * @param object $ajax_handler Ajax handler.
	 */
	public static function check_elementor( $record, $ajax_handler ) {
		if ( self::missing( false ) && method_exists( $ajax_handler, 'add_error' ) ) {
			$ajax_handler->add_error( self::FIELD, self::message() );
			if ( method_exists( $ajax_handler, 'add_error_message' ) ) {
				$ajax_handler->add_error_message( self::message() );
			}
		}
	}

	/**
	 * Gravity Forms.
	 *
	 * @param array $result Validation result.
	 * @return array
	 */
	public static function check_gravity( $result ) {
		if ( self::is_backend() || empty( $_POST ) || empty( $result['form']['id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			return $result;
		}
		$key = 'gform_target_page_number_' . $result['form']['id'];
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$target = isset( $_POST[ $key ] ) ? (string) sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) : '0';
		if ( '0' !== $target && '' !== $target ) {
			return $result;
		}
		if ( self::missing( false ) ) {
			$result['is_valid'] = false;
			foreach ( $result['form']['fields'] as $field ) {
				if ( isset( $field->type ) && ! in_array( $field->type, array( 'hidden', 'html', 'section', 'page' ), true ) ) {
					$field->failed_validation  = true;
					$field->validation_message = self::message();
					break;
				}
			}
		}
		return $result;
	}

	/**
	 * Fluent Forms.
	 *
	 * @param array $errors Errors.
	 * @param array $data   Submitted data.
	 * @return array
	 */
	public static function check_fluent( $errors, $data = array() ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( isset( $_POST['data'] ) && is_string( $_POST['data'] ) ) {
			$parsed = array();
			wp_parse_str( wp_unslash( $_POST['data'] ), $parsed ); // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
			$data = $parsed;
		}
		if ( is_array( $data ) && self::missing( false, $data ) ) {
			$errors[ self::FIELD ] = array( self::message() );
		}
		return $errors;
	}

	/**
	 * Forminator.
	 *
	 * @param array $errors Errors.
	 * @return array
	 */
	public static function check_forminator( $errors ) {
		if ( self::missing( false ) ) {
			$errors[] = array( self::FIELD => self::message() );
		}
		return $errors;
	}

	/**
	 * WooCommerce classic checkout.
	 *
	 * @param array    $data   Checkout data.
	 * @param WP_Error $errors Errors.
	 */
	public static function check_wc_checkout( $data, $errors ) {
		if ( is_wp_error( $errors ) && self::missing( false ) ) {
			$errors->add( 'fz152_consent', esc_html( self::message() ) );
		}
	}
}
