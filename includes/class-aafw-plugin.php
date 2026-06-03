<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class AAFW_Plugin {
	private static $instance = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->includes();
		add_action( 'before_woocommerce_init', array( $this, 'declare_hpos_compatibility' ) );
		add_action( 'init', array( $this, 'load_textdomain' ) );
		add_action( 'admin_notices', array( $this, 'woocommerce_missing_notice' ) );
		add_filter( 'plugin_action_links_' . AAFW_BASENAME, array( $this, 'plugin_action_links' ) );

		if ( $this->is_woocommerce_active() ) {
			AAFW_Settings::instance();
			AAFW_Product_Settings::instance();
			AAFW_Uploader::instance();
			AAFW_Frontend::instance();
			AAFW_Cart::instance();
			AAFW_Order::instance();
			AAFW_Email::instance();
		}
	}

	private function includes() {
		require_once AAFW_PATH . 'includes/helpers.php';
		require_once AAFW_PATH . 'admin/class-aafw-settings.php';
		require_once AAFW_PATH . 'admin/class-aafw-product-settings.php';
		require_once AAFW_PATH . 'includes/class-aafw-uploader.php';
		require_once AAFW_PATH . 'public/class-aafw-frontend.php';
		require_once AAFW_PATH . 'includes/class-aafw-cart.php';
		require_once AAFW_PATH . 'includes/class-aafw-order.php';
		require_once AAFW_PATH . 'includes/class-aafw-email.php';
	}

	public function is_woocommerce_active() {
		return class_exists( 'WooCommerce' );
	}

	public function load_textdomain() {
		load_plugin_textdomain( 'advanced-uploads-for-woocommerce', false, dirname( AAFW_BASENAME ) . '/languages' );
	}

	public function declare_hpos_compatibility() {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', AAFW_FILE, true );
		}
	}

	public function woocommerce_missing_notice() {
		if ( $this->is_woocommerce_active() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}
		echo '<div class="notice notice-error"><p><strong>' . esc_html__( 'Advanced Uploads for WooCommerce', 'advanced-uploads-for-woocommerce' ) . '</strong> ' . esc_html__( 'requires WooCommerce to be installed and active.', 'advanced-uploads-for-woocommerce' ) . '</p></div>';
	}

	public function plugin_action_links( $links ) {
		$settings = '<a href="' . esc_url( admin_url( 'admin.php?page=aafw-settings' ) ) . '">' . esc_html__( 'Settings', 'advanced-uploads-for-woocommerce' ) . '</a>';
		array_unshift( $links, $settings );
		return $links;
	}

	public static function activate() {
		$upload_dir = wp_upload_dir();
		$dir = trailingslashit( $upload_dir['basedir'] ) . 'advanced-uploads-for-woocommerce';
		wp_mkdir_p( $dir );
		if ( ! file_exists( $dir . '/index.html' ) ) {
			file_put_contents( $dir . '/index.html', '' );
		}
		if ( ! file_exists( $dir . '/.htaccess' ) ) {
			file_put_contents( $dir . '/.htaccess', "Options -Indexes\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|phar|cgi|pl|asp|aspx|jsp|sh)$\">\nDeny from all\n</FilesMatch>\n" );
		}
	}
}
