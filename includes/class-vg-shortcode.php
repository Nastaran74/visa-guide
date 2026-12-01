<?php
/**
 * [visa_guide] — renders the app shell; JavaScript fills it from the REST API.
 *
 * @package VisaGuide
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class VG_Shortcode {

	public function __construct() {
		add_shortcode( 'visa_guide', array( $this, 'render' ) );
	}

	public function render() {
		wp_enqueue_style( 'vg-front', VG_URL . 'assets/css/vg-front.css', array(), VG_VERSION );
		wp_enqueue_script( 'vg-front', VG_URL . 'assets/js/vg-front.js', array(), VG_VERSION, true );
		wp_localize_script(
			'vg-front',
			'vgData',
			array(
				'api'     => esc_url_raw( rest_url( VG_Rest::NS ) ),
				'nonce'   => wp_create_nonce( VG_Rest::FORM_NONCE ),
				// Keeps logged-in users authenticated in REST requests, so the form nonce matches.
				'rest'    => wp_create_nonce( 'wp_rest' ),
				'regions' => VG_Post_Types::REGIONS,
			)
		);

		ob_start();
		?>
		<section class="vg" dir="rtl">
			<header class="vg__head">
				<h2 class="vg__title">راهنمای ویزا</h2>
				<p class="vg__subtitle">کشور مقصد را پیدا کنید و ببینید چه مدارکی لازم دارید.</p>
				<div class="vg__tools">
					<input type="search" class="vg__search" placeholder="جستجوی کشور…" aria-label="جستجوی کشور">
					<div class="vg__chips" role="tablist" aria-label="منطقه"></div>
				</div>
			</header>

			<div class="vg__grid" aria-live="polite">
				<?php for ( $i = 0; $i < 6; $i++ ) : ?>
					<div class="vg-card vg-card--skeleton" aria-hidden="true"></div>
				<?php endfor; ?>
			</div>

			<div class="vg-modal" hidden>
				<div class="vg-modal__backdrop" data-close></div>
				<div class="vg-modal__panel" role="dialog" aria-modal="true" aria-labelledby="vg-modal-title">
					<button type="button" class="vg-modal__close" data-close aria-label="بستن">×</button>
					<div class="vg-modal__content"></div>
				</div>
			</div>
		</section>
		<?php
		return ob_get_clean();
	}
}
