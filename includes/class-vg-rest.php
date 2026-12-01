<?php
/**
 * REST API:
 *   GET  /wp-json/visa-guide/v1/countries   public list for the guide
 *   POST /wp-json/visa-guide/v1/leads       consultation request
 *
 * @package VisaGuide
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class VG_Rest {

	const NS             = 'visa-guide/v1';
	const FORM_NONCE     = 'vg_lead';
	const CACHE_KEY      = 'vg_countries_v1';
	const LEADS_PER_HOUR = 5;

	public function __construct() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );
		// Clear the cached list whenever a country is saved or deleted.
		add_action( 'save_post_' . VG_Post_Types::COUNTRY, array( $this, 'flush_cache' ) );
		add_action( 'deleted_post', array( $this, 'flush_cache' ) );
	}

	public function routes() {
		register_rest_route(
			self::NS,
			'/countries',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'countries' ),
				'permission_callback' => '__return_true',
			)
		);

		register_rest_route(
			self::NS,
			'/leads',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'create_lead' ),
				'permission_callback' => array( $this, 'verify_form' ),
				'args'                => array(
					'name'       => array(
						'required'          => true,
						'sanitize_callback' => 'sanitize_text_field',
						'validate_callback' => function ( $v ) {
							return is_string( $v ) && mb_strlen( trim( $v ) ) >= 3;
						},
					),
					'phone'      => array(
						'required'          => true,
						'sanitize_callback' => array( __CLASS__, 'normalize_phone' ),
						'validate_callback' => function ( $v ) {
							return (bool) preg_match( '/^09\d{9}$/', self::normalize_phone( $v ) );
						},
					),
					'country_id' => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
					'travel'     => array(
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Persian/Arabic digits -> English, digits only.
	 *
	 * @param string $value Raw phone.
	 * @return string
	 */
	public static function normalize_phone( $value ) {
		$value = str_replace(
			array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩' ),
			array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ),
			(string) $value
		);
		return preg_replace( '/\D/', '', $value );
	}

	/**
	 * Public list, cached for 12 hours (the guide changes rarely, visitors are many).
	 */
	public function countries() {
		$data = get_transient( self::CACHE_KEY );

		if ( false === $data ) {
			$posts = get_posts(
				array(
					'post_type'      => VG_Post_Types::COUNTRY,
					'post_status'    => 'publish',
					'posts_per_page' => 200,
					'orderby'        => 'title',
					'order'          => 'ASC',
				)
			);

			$data = array();
			foreach ( $posts as $post ) {
				$docs = array_filter( array_map( 'trim', explode( "\n", (string) get_post_meta( $post->ID, '_vg_documents', true ) ) ) );

				$data[] = array(
					'id'         => $post->ID,
					'name'       => get_the_title( $post ),
					'flag'       => get_post_meta( $post->ID, '_vg_flag', true ),
					'region'     => get_post_meta( $post->ID, '_vg_region', true ),
					'type'       => get_post_meta( $post->ID, '_vg_visa_type', true ),
					'processing' => get_post_meta( $post->ID, '_vg_processing', true ),
					'cost'       => get_post_meta( $post->ID, '_vg_cost', true ),
					'validity'   => get_post_meta( $post->ID, '_vg_validity', true ),
					'tip'        => get_post_meta( $post->ID, '_vg_tip', true ),
					'documents'  => array_values( $docs ),
					'image'      => get_the_post_thumbnail_url( $post, 'medium_large' ),
				);
			}
			set_transient( self::CACHE_KEY, $data, 12 * HOUR_IN_SECONDS );
		}

		return rest_ensure_response( $data );
	}

	public function flush_cache() {
		delete_transient( self::CACHE_KEY );
	}

	/**
	 * Guest-friendly protection: our own nonce, a honeypot and a per-IP rate limit.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return true|WP_Error
	 */
	public function verify_form( $request ) {
		if ( ! wp_verify_nonce( (string) $request->get_param( 'vg_nonce' ), self::FORM_NONCE ) ) {
			return new WP_Error( 'vg_nonce', 'نشست منقضی شده است؛ صفحه را دوباره بارگذاری کنید.', array( 'status' => 403 ) );
		}
		if ( '' !== (string) $request->get_param( 'website' ) ) {
			return new WP_Error( 'vg_spam', 'درخواست نامعتبر است.', array( 'status' => 400 ) );
		}

		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key   = 'vg_rate_' . md5( $ip );
		$count = (int) get_transient( $key );

		if ( $count >= self::LEADS_PER_HOUR ) {
			return new WP_Error( 'vg_rate', 'تعداد درخواست‌ها زیاد است؛ کمی بعد دوباره تلاش کنید.', array( 'status' => 429 ) );
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );

		return true;
	}

	/**
	 * @param WP_REST_Request $request Request.
	 */
	public function create_lead( $request ) {
		$country_id = (int) $request['country_id'];
		if ( VG_Post_Types::COUNTRY !== get_post_type( $country_id ) ) {
			return new WP_Error( 'vg_country', 'کشور نامعتبر است.', array( 'status' => 400 ) );
		}

		$lead_id = wp_insert_post(
			array(
				'post_type'   => VG_Post_Types::LEAD,
				'post_status' => 'publish',
				'post_title'  => $request['name'],
				'meta_input'  => array(
					'_vg_phone'      => $request['phone'],
					'_vg_country_id' => $country_id,
					'_vg_travel'     => $request['travel'],
				),
			),
			true
		);

		if ( is_wp_error( $lead_id ) ) {
			return new WP_Error( 'vg_save', 'ثبت درخواست انجام نشد.', array( 'status' => 500 ) );
		}

		/**
		 * Fires after a consultation request is saved (send SMS, push to a CRM, ...).
		 */
		do_action( 'vg_lead_created', $lead_id, $country_id );

		return rest_ensure_response(
			array(
				'success' => true,
				'message' => 'درخواست شما ثبت شد. مشاوران ویزا به‌زودی تماس می‌گیرند.',
			)
		);
	}
}
