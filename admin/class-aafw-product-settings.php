<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class AAFW_Product_Settings {
	private static $instance = null;
	public static function instance(){ return null === self::$instance ? self::$instance = new self() : self::$instance; }
	private function __construct(){
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_panel' ) );
		add_action( 'woocommerce_admin_process_product_object', array( $this, 'save' ) );
	}
	public function add_tab( $tabs ){
		$tabs['aafw_uploads'] = array( 'label' => __( 'Uploads', 'advanced-uploads-for-woocommerce' ), 'target' => 'aafw_uploads_product_data', 'class' => array(), 'priority' => 80 );
		return $tabs;
	}
	public function render_panel(){
		global $post;
		$product_id = $post ? $post->ID : 0;
		?>
		<div id="aafw_uploads_product_data" class="panel woocommerce_options_panel hidden">
			<div class="options_group">
				<?php
				woocommerce_wp_checkbox( array( 'id' => '_aafw_override', 'label' => __( 'Override global upload settings', 'advanced-uploads-for-woocommerce' ), 'value' => get_post_meta( $product_id, '_aafw_override', true ) ) );
				woocommerce_wp_checkbox( array( 'id' => '_aafw_enabled', 'label' => __( 'Enable uploads for this product', 'advanced-uploads-for-woocommerce' ), 'value' => get_post_meta( $product_id, '_aafw_enabled', true ) ?: 'yes' ) );
				woocommerce_wp_checkbox( array( 'id' => '_aafw_required', 'label' => __( 'Required upload', 'advanced-uploads-for-woocommerce' ), 'value' => get_post_meta( $product_id, '_aafw_required', true ) ) );
				woocommerce_wp_text_input( array( 'id' => '_aafw_label', 'label' => __( 'Upload label', 'advanced-uploads-for-woocommerce' ), 'placeholder' => aafw_get_option( 'upload_label', aafw_default_settings()['upload_label'] ) ) );
				woocommerce_wp_text_input( array( 'id' => '_aafw_max_files', 'label' => __( 'Maximum files', 'advanced-uploads-for-woocommerce' ), 'type' => 'number', 'custom_attributes' => array( 'min' => '1' ), 'placeholder' => aafw_get_option( 'max_files', 5 ) ) );
				woocommerce_wp_text_input( array( 'id' => '_aafw_max_file_size', 'label' => __( 'Max file size (MB)', 'advanced-uploads-for-woocommerce' ), 'type' => 'number', 'custom_attributes' => array( 'min' => '1' ), 'placeholder' => aafw_get_option( 'max_file_size', 10 ) ) );
				woocommerce_wp_text_input( array( 'id' => '_aafw_allowed_types', 'label' => __( 'Allowed types', 'advanced-uploads-for-woocommerce' ), 'placeholder' => aafw_get_option( 'allowed_types', 'jpg,png,pdf,zip' ), 'description' => __( 'Comma separated extensions.', 'advanced-uploads-for-woocommerce' ) ) );
				?>
			</div>
		</div>
		<?php
	}
	public function save( $product ){
		$checkboxes = array( '_aafw_override', '_aafw_enabled', '_aafw_required' );
		foreach ( $checkboxes as $key ) { $product->update_meta_data( $key, isset( $_POST[ $key ] ) ? 'yes' : 'no' ); }
		foreach ( array( '_aafw_label', '_aafw_allowed_types' ) as $key ) { if ( isset( $_POST[ $key ] ) ) { $product->update_meta_data( $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) ); } }
		foreach ( array( '_aafw_max_files', '_aafw_max_file_size' ) as $key ) { if ( isset( $_POST[ $key ] ) ) { $product->update_meta_data( $key, absint( $_POST[ $key ] ) ); } }
	}
}
