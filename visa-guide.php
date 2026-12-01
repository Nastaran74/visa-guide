<?php
/**
 * Plugin Name:       Visa Guide
 * Description:       Interactive visa guide for travel agencies: searchable country cards, document checklists and a consultation request form, powered by the REST API.
 * Version:           1.0.0
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Nastaran Azizi
 * Author URI:        https://github.com/Nastaran74
 * License:           GPL-2.0-or-later
 * Text Domain:       visa-guide
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'VG_VERSION', '1.0.0' );
define( 'VG_PATH', plugin_dir_path( __FILE__ ) );
define( 'VG_URL', plugin_dir_url( __FILE__ ) );

require_once VG_PATH . 'includes/class-vg-post-types.php';
require_once VG_PATH . 'includes/class-vg-rest.php';
require_once VG_PATH . 'includes/class-vg-shortcode.php';

new VG_Post_Types();
new VG_Rest();
new VG_Shortcode();
