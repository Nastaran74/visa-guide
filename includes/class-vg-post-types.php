<?php
/**
 * Two private post types:
 * - vg_country: visa info per country (edited by the agency)
 * - vg_lead:    consultation requests sent by visitors
 *
 * @package VisaGuide
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class VG_Post_Types {

	const COUNTRY = 'vg_country';
	const LEAD    = 'vg_lead';
	const NONCE   = 'vg_save_country';

	/** Country fields: meta key => [label, type]. */
	const FIELDS = array(
		'_vg_flag'       => array( 'پرچم (ایموجی، مثلاً 🇹🇷)', 'text' ),
		'_vg_region'     => array( 'منطقه', 'region' ),
		'_vg_visa_type'  => array( 'نوع ویزا', 'text' ),
		'_vg_processing' => array( 'زمان صدور', 'text' ),
		'_vg_cost'       => array( 'هزینه', 'text' ),
		'_vg_validity'   => array( 'مدت اعتبار', 'text' ),
		'_vg_documents'  => array( 'مدارک لازم (هر مورد در یک خط)', 'textarea' ),
		'_vg_tip'        => array( 'نکته‌ی مهم', 'textarea' ),
	);

	const REGIONS = array(
		'europe'  => 'اروپا',
		'asia'    => 'آسیا',
		'america' => 'آمریکا',
		'africa'  => 'آفریقا',
		'oceania' => 'اقیانوسیه',
	);

	public function __construct() {
		add_action( 'init', array( $this, 'register' ) );
		add_action( 'add_meta_boxes', array( $this, 'meta_boxes' ) );
		add_action( 'save_post_' . self::COUNTRY, array( $this, 'save' ) );
		add_filter( 'manage_' . self::LEAD . '_posts_columns', array( $this, 'lead_columns' ) );
		add_action( 'manage_' . self::LEAD . '_posts_custom_column', array( $this, 'lead_column' ), 10, 2 );
	}

	public function register() {
		register_post_type(
			self::COUNTRY,
			array(
				'labels'       => array(
					'name'          => 'راهنمای ویزا',
					'singular_name' => 'کشور',
					'add_new_item'  => 'افزودن کشور',
					'edit_item'     => 'ویرایش کشور',
					'all_items'     => 'کشورها',
				),
				'public'       => false,
				'show_ui'      => true,
				'menu_icon'    => 'dashicons-admin-site-alt3',
				'supports'     => array( 'title', 'thumbnail' ),
			)
		);

		register_post_type(
			self::LEAD,
			array(
				'labels'       => array(
					'name'          => 'درخواست‌های مشاوره',
					'singular_name' => 'درخواست',
					'all_items'     => 'درخواست‌های مشاوره',
				),
				'public'       => false,
				'show_ui'      => true,
				'show_in_menu' => 'edit.php?post_type=' . self::COUNTRY,
				'supports'     => array( 'title' ),
				'capabilities' => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap' => true,
			)
		);
	}

	public function meta_boxes() {
		add_meta_box( 'vg-details', 'اطلاعات ویزا', array( $this, 'render' ), self::COUNTRY, 'normal', 'high' );
	}

	/**
	 * @param WP_Post $post Country.
	 */
	public function render( $post ) {
		wp_nonce_field( self::NONCE, 'vg_nonce' );
		echo '<table class="form-table">';

		foreach ( self::FIELDS as $key => list( $label, $type ) ) {
			$value = get_post_meta( $post->ID, $key, true );
			echo '<tr><th><label for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label></th><td>';

			if ( 'textarea' === $type ) {
				printf( '<textarea id="%1$s" name="%1$s" rows="5" class="large-text">%2$s</textarea>', esc_attr( $key ), esc_textarea( $value ) );
			} elseif ( 'region' === $type ) {
				echo '<select id="' . esc_attr( $key ) . '" name="' . esc_attr( $key ) . '">';
				foreach ( self::REGIONS as $slug => $name ) {
					printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $slug ), selected( $value, $slug, false ), esc_html( $name ) );
				}
				echo '</select>';
			} else {
				printf( '<input type="text" id="%1$s" name="%1$s" value="%2$s" class="regular-text">', esc_attr( $key ), esc_attr( $value ) );
			}
			echo '</td></tr>';
		}
		echo '</table>';
	}

	/**
	 * @param int $post_id Country ID.
	 */
	public function save( $post_id ) {
		if ( ! isset( $_POST['vg_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['vg_nonce'] ) ), self::NONCE ) ) {
			return;
		}
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		foreach ( self::FIELDS as $key => list( , $type ) ) {
			if ( ! isset( $_POST[ $key ] ) ) {
				continue;
			}
			$raw   = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			$value = 'textarea' === $type ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );

			if ( 'region' === $type && ! isset( self::REGIONS[ $value ] ) ) {
				$value = 'europe';
			}
			update_post_meta( $post_id, $key, $value );
		}
	}

	public function lead_columns( $columns ) {
		return array(
			'cb'         => $columns['cb'],
			'title'      => 'نام',
			'vg_phone'   => 'موبایل',
			'vg_country' => 'کشور',
			'vg_travel'  => 'زمان سفر',
			'date'       => 'تاریخ ثبت',
		);
	}

	public function lead_column( $column, $post_id ) {
		switch ( $column ) {
			case 'vg_phone':
				$phone = get_post_meta( $post_id, '_vg_phone', true );
				printf( '<a href="tel:%1$s" dir="ltr">%1$s</a>', esc_attr( $phone ) );
				break;
			case 'vg_country':
				echo esc_html( get_the_title( (int) get_post_meta( $post_id, '_vg_country_id', true ) ) );
				break;
			case 'vg_travel':
				echo esc_html( get_post_meta( $post_id, '_vg_travel', true ) ?: '—' );
				break;
		}
	}
}
