<?php
/**
 * Plugin Name: Advanced Uploads for WooCommerce
 * Plugin URI: https://github.com/khmahfuzhasan/advanced-uploads-for-woocommerce
 * Description: Professional product, cart, and checkout file uploads for WooCommerce with drag and drop, multi-file limits, admin order access, and smart email attachment rules.
 * Version: 1.0.8
 * Author: Kh. Mahfuz Hasan
 * Author URI: https://github.com/khmahfuzhasan/
 * Text Domain: advanced-uploads-for-woocommerce
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * WC tested up to: 9.5
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'AAFW_VERSION', '1.0.8' );
define( 'AAFW_FILE', __FILE__ );
define( 'AAFW_PATH', plugin_dir_path( __FILE__ ) );
define( 'AAFW_URL', plugin_dir_url( __FILE__ ) );
define( 'AAFW_BASENAME', plugin_basename( __FILE__ ) );

require_once AAFW_PATH . 'includes/class-aafw-plugin.php';

add_action( 'plugins_loaded', array( 'AAFW_Plugin', 'instance' ) );

register_activation_hook( __FILE__, array( 'AAFW_Plugin', 'activate' ) );
