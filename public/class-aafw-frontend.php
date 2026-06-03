<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class AAFW_Frontend {
	private static $instance = null;
	public static function instance(){ return null === self::$instance ? self::$instance = new self() : self::$instance; }
	private function __construct(){
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'product_upload_field' ) );
		add_action( 'woocommerce_after_order_notes', array( $this, 'checkout_upload_field' ) );
	}
	public function enqueue_assets(){
		wp_enqueue_style( 'aafw-frontend', AAFW_URL . 'assets/css/frontend.css', array(), AAFW_VERSION );
		$options = wp_parse_args( aafw_get_option(), aafw_default_settings() );
		$custom_css = ':root{--aafw-button-color:' . esc_attr( $options['button_color'] ) . ';--aafw-button-text-color:' . esc_attr( $options['button_text_color'] ) . ';--aafw-button-font-size:' . absint( $options['button_font_size'] ) . 'px;--aafw-uploader-background:' . esc_attr( $options['uploader_background'] ) . ';--aafw-uploader-border-color:' . esc_attr( $options['uploader_border_color'] ) . ';--aafw-label-color:' . esc_attr( $options['label_color'] ) . ';--aafw-label-font-size:' . absint( $options['label_font_size'] ) . 'px;}';
		wp_add_inline_style( 'aafw-frontend', $custom_css );
		wp_enqueue_script( 'aafw-frontend', AAFW_URL . 'assets/js/frontend.js', array( 'jquery' ), AAFW_VERSION, true );
		wp_localize_script( 'aafw-frontend', 'aafwFrontend', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce' => wp_create_nonce( 'aafw_upload_nonce' ),
			'ajaxUploads' => aafw_get_option( 'ajax_uploads', 'yes' ),
			'showProgress' => aafw_get_option( 'show_upload_progress', 'yes' ),
			'imageLightbox' => aafw_get_option( 'image_lightbox', 'yes' ),
			'i18n' => array(
				'uploading' => __( 'Uploading', 'advanced-uploads-for-woocommerce' ),
				'preview' => aafw_get_option( 'preview_label', __( 'Preview', 'advanced-uploads-for-woocommerce' ) ),
				'remove' => __( 'Remove attachment', 'advanced-uploads-for-woocommerce' ),
				'error' => __( 'Upload failed. Please try again.', 'advanced-uploads-for-woocommerce' ),
				'wait' => __( 'Please wait until all files finish uploading.', 'advanced-uploads-for-woocommerce' ),
			),
		) );
	}
	public function product_upload_field(){
		if ( 'yes' !== aafw_get_option( 'enabled', 'yes' ) ) { return; }
		$location = aafw_get_option( 'upload_location', 'product' );
		if ( ! in_array( $location, array( 'product', 'both' ), true ) ) { return; }
		$this->render_upload_field( 'product' );
	}
	public function checkout_upload_field(){
		if ( 'yes' !== aafw_get_option( 'enabled', 'yes' ) ) { return; }
		$location = aafw_get_option( 'upload_location', 'product' );
		if ( ! in_array( $location, array( 'checkout', 'both' ), true ) ) { return; }
		echo '<div class="aafw-checkout-wrap">';
		$this->render_upload_field( 'checkout' );
		echo '</div>';
	}
	private function render_upload_field( $context ){
		$style = sanitize_html_class( aafw_get_option( 'frontend_style', 'modern_card' ) );
		$multiple = 'yes' === aafw_get_option( 'multiple_files', 'yes' ) ? 'multiple' : '';
		$accept = '.' . implode( ',.', aafw_parse_allowed_types() );
		$required = 'yes' === aafw_get_option( 'required_upload', 'no' ) ? '<span class="required">*</span>' : '';
		?>
		<div class="aafw-uploader aafw-style-<?php echo esc_attr( $style ); ?>" data-context="<?php echo esc_attr( $context ); ?>" data-max-files="<?php echo esc_attr( aafw_get_option( 'max_files', 5 ) ); ?>">
			<label class="aafw-title"><?php echo esc_html( aafw_get_option( 'upload_label', __( 'Upload your files', 'advanced-uploads-for-woocommerce' ) ) ); ?> <?php echo wp_kses_post( $required ); ?></label>
			<div class="aafw-dropzone">
				<div class="aafw-icon">+</div>
				<strong><?php esc_html_e( 'Drag & drop files here', 'advanced-uploads-for-woocommerce' ); ?></strong>
				<span><?php echo esc_html( aafw_get_option( 'upload_description', __( 'or click to browse files.', 'advanced-uploads-for-woocommerce' ) ) ); ?></span>
				<input type="file" name="aafw_uploads_<?php echo esc_attr( $context ); ?>[]" class="aafw-file-input" accept="<?php echo esc_attr( $accept ); ?>" <?php echo esc_attr( $multiple ); ?>>
			</div>
			<input type="hidden" name="aafw_uploaded_files_<?php echo esc_attr( $context ); ?>" class="aafw-uploaded-files" value="[]">
			<div class="aafw-file-list"></div>
			<small><?php printf( esc_html__( 'Allowed: %1$s. Max %2$s MB per file. Max files: %3$s.', 'advanced-uploads-for-woocommerce' ), esc_html( aafw_get_option( 'allowed_types', '' ) ), esc_html( aafw_get_option( 'max_file_size', 10 ) ), esc_html( aafw_get_option( 'max_files', 5 ) ) ); ?></small>
		</div>
		<?php
	}
}
