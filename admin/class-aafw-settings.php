<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class AAFW_Settings {
	private static $instance = null;
	private $tabs = array();

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->tabs = array(
			'general'  => __( 'General', 'advanced-uploads-for-woocommerce' ),
			'frontend' => __( 'Frontend', 'advanced-uploads-for-woocommerce' ),
			'email'    => __( 'Email', 'advanced-uploads-for-woocommerce' ),
			'order'    => __( 'Order & Invoice', 'advanced-uploads-for-woocommerce' ),
			'security' => __( 'Security', 'advanced-uploads-for-woocommerce' ),
		);
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	public function add_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Advanced Uploads', 'advanced-uploads-for-woocommerce' ),
			__( 'Advanced Uploads', 'advanced-uploads-for-woocommerce' ),
			'manage_woocommerce',
			'aafw-settings',
			array( $this, 'render_page' )
		);
	}

	public function enqueue_assets( $hook ) {
		if ( false === strpos( $hook, 'aafw-settings' ) ) {
			return;
		}
		wp_enqueue_style( 'aafw-admin', AAFW_URL . 'assets/css/admin.css', array(), AAFW_VERSION );
		wp_enqueue_script( 'aafw-admin', AAFW_URL . 'assets/js/admin.js', array( 'jquery' ), AAFW_VERSION, true );
	}

	public function register_settings() {
		register_setting( 'aafw_settings_group', 'aafw_settings', array(
			'type'              => 'array',
			'sanitize_callback' => array( $this, 'sanitize_settings' ),
			'default'           => aafw_default_settings(),
		) );
	}

	public function sanitize_settings( $input ) {
		$defaults = aafw_default_settings();
		$output   = array();
		$current = wp_parse_args( get_option( 'aafw_settings', array() ), $defaults );
		$output  = $current;
		$checkboxes = array( 'enabled', 'enable_drag_drop', 'multiple_files', 'required_upload', 'show_in_cart', 'show_in_checkout', 'attach_to_admin_email', 'email_download_links', 'randomize_filenames', 'ajax_uploads', 'show_upload_progress', 'image_lightbox', 'show_in_admin_order', 'show_in_order_details', 'show_in_invoices' );

		foreach ( $checkboxes as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$output[ $key ] = ( 'yes' === $input[ $key ] ) ? 'yes' : 'no';
			}
		}

		if ( isset( $input['upload_location'] ) ) { $output['upload_location'] = in_array( $input['upload_location'], array( 'product', 'checkout', 'both' ), true ) ? $input['upload_location'] : $defaults['upload_location']; }
		if ( isset( $input['frontend_style'] ) ) { $output['frontend_style'] = in_array( $input['frontend_style'], array( 'modern_card', 'minimal_line', 'boxed_dropzone' ), true ) ? $input['frontend_style'] : $defaults['frontend_style']; }
		if ( isset( $input['upload_label'] ) ) { $output['upload_label'] = sanitize_text_field( $input['upload_label'] ); }
		if ( isset( $input['upload_description'] ) ) { $output['upload_description'] = sanitize_textarea_field( $input['upload_description'] ); }
		if ( isset( $input['preview_label'] ) ) { $output['preview_label'] = sanitize_text_field( $input['preview_label'] ); }
		if ( isset( $input['uploaded_files_label'] ) ) { $output['uploaded_files_label'] = sanitize_text_field( $input['uploaded_files_label'] ); }
		if ( isset( $input['max_files'] ) ) { $output['max_files'] = max( 1, absint( $input['max_files'] ) ); }
		if ( isset( $input['max_file_size'] ) ) { $output['max_file_size'] = max( 1, absint( $input['max_file_size'] ) ); }
		if ( isset( $input['email_attachment_limit'] ) ) { $output['email_attachment_limit'] = max( 0, absint( $input['email_attachment_limit'] ) ); }
		if ( isset( $input['allowed_types'] ) ) { $output['allowed_types'] = sanitize_text_field( $input['allowed_types'] ); }
		if ( isset( $input['temp_cleanup_hours'] ) ) { $output['temp_cleanup_hours'] = max( 1, absint( $input['temp_cleanup_hours'] ) ); }
		foreach ( array( 'button_color', 'button_text_color', 'uploader_background', 'uploader_border_color', 'label_color' ) as $color_key ) {
			if ( isset( $input[ $color_key ] ) ) {
				$color = sanitize_hex_color( $input[ $color_key ] );
				$output[ $color_key ] = $color ? $color : $defaults[ $color_key ];
			}
		}
		if ( isset( $input['button_font_size'] ) ) { $output['button_font_size'] = max( 10, min( 30, absint( $input['button_font_size'] ) ) ); }
		if ( isset( $input['label_font_size'] ) ) { $output['label_font_size'] = max( 10, min( 32, absint( $input['label_font_size'] ) ) ); }

		return wp_parse_args( $output, $defaults );
	}

	private function field( $key, $type = 'text', $label = '', $description = '', $args = array() ) {
		$options = wp_parse_args( aafw_get_option(), aafw_default_settings() );
		$value   = $options[ $key ] ?? '';
		$name    = 'aafw_settings[' . esc_attr( $key ) . ']';
		echo '<div class="aafw-field">';
		echo '<div><label for="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</label>';
		if ( $description ) {
			echo '<p>' . esc_html( $description ) . '</p>';
		}
		echo '</div><div>';
		if ( 'checkbox' === $type ) {
			echo '<input type="hidden" name="' . $name . '" value="no">';
			echo '<label class="aafw-switch"><input type="checkbox" id="' . esc_attr( $key ) . '" name="' . $name . '" value="yes" ' . checked( $value, 'yes', false ) . '><span></span></label>';
		} elseif ( 'select' === $type ) {
			echo '<select id="' . esc_attr( $key ) . '" name="' . $name . '">';
			foreach ( $args['options'] as $opt_key => $opt_label ) {
				echo '<option value="' . esc_attr( $opt_key ) . '" ' . selected( $value, $opt_key, false ) . '>' . esc_html( $opt_label ) . '</option>';
			}
			echo '</select>';
		} elseif ( 'textarea' === $type ) {
			echo '<textarea id="' . esc_attr( $key ) . '" name="' . $name . '" rows="3">' . esc_textarea( $value ) . '</textarea>';
		} else {
			echo '<input type="' . esc_attr( $type ) . '" id="' . esc_attr( $key ) . '" name="' . $name . '" value="' . esc_attr( $value ) . '">';
		}
		echo '</div></div>';
	}

	public function render_page() {
		$active_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general';
		if ( ! isset( $this->tabs[ $active_tab ] ) ) {
			$active_tab = 'general';
		}
		?>
		<div class="wrap aafw-notices-wrap">
			<?php settings_errors( 'aafw_settings' ); ?>
		</div>
		<div class="wrap aafw-wrap">
			<div class="aafw-hero">
				<div>
					<span class="aafw-badge"><?php esc_html_e( 'WooCommerce Uploads', 'advanced-uploads-for-woocommerce' ); ?></span>
					<h1><?php esc_html_e( 'Advanced Uploads for WooCommerce', 'advanced-uploads-for-woocommerce' ); ?></h1>
					<p><?php esc_html_e( 'Professional product and checkout uploads with drag and drop, multi-file limits, secure storage, and smart email delivery.', 'advanced-uploads-for-woocommerce' ); ?></p>
				</div>
				<div class="aafw-hero-card"><strong><?php esc_html_e( 'Version', 'advanced-uploads-for-woocommerce' ); ?></strong><span><?php echo esc_html( AAFW_VERSION ); ?></span></div>
			</div>

			<div class="aafw-layout">
				<div class="aafw-sidebar">
					<?php foreach ( $this->tabs as $tab => $label ) : ?>
						<a class="<?php echo esc_attr( $active_tab === $tab ? 'active' : '' ); ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=aafw-settings&tab=' . $tab ) ); ?>"><?php echo esc_html( $label ); ?></a>
					<?php endforeach; ?>
				</div>
				<form method="post" action="options.php" class="aafw-panel">
					<?php settings_fields( 'aafw_settings_group' ); ?>
					<?php $this->render_tab( $active_tab ); ?>
					<?php submit_button( __( 'Save Settings', 'advanced-uploads-for-woocommerce' ), 'primary aafw-save' ); ?>
				</form>
			</div>
		</div>
		<?php
	}

	private function render_tab( $tab ) {
		echo '<h2>' . esc_html( $this->tabs[ $tab ] ) . '</h2>';
		switch ( $tab ) {
			case 'frontend':
				$this->field( 'upload_label', 'text', __( 'Upload Label', 'advanced-uploads-for-woocommerce' ), __( 'Shown above the upload box.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'upload_description', 'textarea', __( 'Upload Description', 'advanced-uploads-for-woocommerce' ), __( 'Helper text shown to customers.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'preview_label', 'text', __( 'Preview Button Label', 'advanced-uploads-for-woocommerce' ), __( 'Text shown on uploaded image preview buttons.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'uploaded_files_label', 'text', __( 'Uploaded Files Label', 'advanced-uploads-for-woocommerce' ), __( 'Label used in cart, checkout, order admin, emails, and invoices.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'frontend_style', 'select', __( 'Frontend Style', 'advanced-uploads-for-woocommerce' ), __( 'Choose one of three professional upload UI styles.', 'advanced-uploads-for-woocommerce' ), array( 'options' => array( 'modern_card' => __( 'Modern Card', 'advanced-uploads-for-woocommerce' ), 'minimal_line' => __( 'Minimal Line', 'advanced-uploads-for-woocommerce' ), 'boxed_dropzone' => __( 'Boxed Dropzone', 'advanced-uploads-for-woocommerce' ) ) ) );
				$this->field( 'button_color', 'color', __( 'Button Color', 'advanced-uploads-for-woocommerce' ), __( 'Controls Preview, Browse, and upload action button color.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'button_text_color', 'color', __( 'Button Text Color', 'advanced-uploads-for-woocommerce' ), __( 'Controls text color inside upload action buttons.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'button_font_size', 'number', __( 'Button Font Size (px)', 'advanced-uploads-for-woocommerce' ), __( 'Controls frontend upload button font size.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'uploader_background', 'color', __( 'Uploader Background Color', 'advanced-uploads-for-woocommerce' ), __( 'Controls the upload box background color.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'uploader_border_color', 'color', __( 'Uploader Border Color', 'advanced-uploads-for-woocommerce' ), __( 'Controls the upload box border color.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'label_color', 'color', __( 'Label Color', 'advanced-uploads-for-woocommerce' ), __( 'Controls upload label text color.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'label_font_size', 'number', __( 'Label Font Size (px)', 'advanced-uploads-for-woocommerce' ), __( 'Controls frontend upload label font size.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'enable_drag_drop', 'checkbox', __( 'Drag & Drop Upload', 'advanced-uploads-for-woocommerce' ), __( 'Let customers drag files into the upload area or click to browse.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'ajax_uploads', 'checkbox', __( 'AJAX Uploads', 'advanced-uploads-for-woocommerce' ), __( 'Upload files immediately and keep temporary files until the product is added to cart.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'show_upload_progress', 'checkbox', __( 'Upload Progress Percentage', 'advanced-uploads-for-woocommerce' ), __( 'Show real-time 0% to 100% upload progress to customers.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'image_lightbox', 'checkbox', __( 'Image Preview Lightbox', 'advanced-uploads-for-woocommerce' ), __( 'Open uploaded image previews in a clean lightbox.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'temp_cleanup_hours', 'number', __( 'Temporary File Cleanup Hours', 'advanced-uploads-for-woocommerce' ), __( 'Unused AJAX uploads should be automatically deleted after this many hours.', 'advanced-uploads-for-woocommerce' ) );
				break;
			case 'email':
				$this->field( 'attach_to_admin_email', 'checkbox', __( 'Attach Small Files to Admin Email', 'advanced-uploads-for-woocommerce' ), __( 'Files under the limit are attached to WooCommerce new order emails.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'email_attachment_limit', 'number', __( 'Attachment Limit (MB)', 'advanced-uploads-for-woocommerce' ), __( 'Files above this size are shown as download links only.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'email_download_links', 'checkbox', __( 'Show Download Links in Emails', 'advanced-uploads-for-woocommerce' ), __( 'Recommended for large files and reliable email delivery.', 'advanced-uploads-for-woocommerce' ) );
				break;
			case 'order':
				$this->field( 'show_in_admin_order', 'checkbox', __( 'Show in Admin Order Page', 'advanced-uploads-for-woocommerce' ), __( 'Display uploaded files inside WooCommerce order details for shop managers.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'show_in_order_details', 'checkbox', __( 'Show in Customer Order Details', 'advanced-uploads-for-woocommerce' ), __( 'Display uploaded files on customer order received and My Account order pages.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'show_in_invoices', 'checkbox', __( 'Show in Admin/Custom Invoices', 'advanced-uploads-for-woocommerce' ), __( 'Adds readable uploaded file links to order item meta and common invoice hooks.', 'advanced-uploads-for-woocommerce' ) );
				break;
			case 'security':
				$this->field( 'allowed_types', 'text', __( 'Allowed File Types', 'advanced-uploads-for-woocommerce' ), __( 'Comma separated extensions, for example: jpg,png,pdf,zip.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'randomize_filenames', 'checkbox', __( 'Randomize File Names', 'advanced-uploads-for-woocommerce' ), __( 'Improves privacy and prevents filename conflicts.', 'advanced-uploads-for-woocommerce' ) );
				break;
			default:
				$this->field( 'enabled', 'checkbox', __( 'Enable Uploads', 'advanced-uploads-for-woocommerce' ), __( 'Turn upload fields on or off globally.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'upload_location', 'select', __( 'Upload Location', 'advanced-uploads-for-woocommerce' ), __( 'Choose where customers can upload files.', 'advanced-uploads-for-woocommerce' ), array( 'options' => array( 'product' => __( 'Product Page', 'advanced-uploads-for-woocommerce' ), 'checkout' => __( 'Checkout Page', 'advanced-uploads-for-woocommerce' ), 'both' => __( 'Product + Checkout', 'advanced-uploads-for-woocommerce' ) ) ) );
				$this->field( 'multiple_files', 'checkbox', __( 'Allow Multiple Files', 'advanced-uploads-for-woocommerce' ), __( 'Enable uploading more than one file.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'max_files', 'number', __( 'Maximum Files', 'advanced-uploads-for-woocommerce' ), __( 'Limit how many files a customer can upload.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'max_file_size', 'number', __( 'Max File Size (MB)', 'advanced-uploads-for-woocommerce' ), __( 'Maximum size allowed for each file.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'required_upload', 'checkbox', __( 'Require Upload', 'advanced-uploads-for-woocommerce' ), __( 'Customers must upload files before ordering.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'show_in_cart', 'checkbox', __( 'Show Files in Cart', 'advanced-uploads-for-woocommerce' ), __( 'Display uploaded file names in cart.', 'advanced-uploads-for-woocommerce' ) );
				$this->field( 'show_in_checkout', 'checkbox', __( 'Show Files in Checkout', 'advanced-uploads-for-woocommerce' ), __( 'Display uploaded file names in checkout review.', 'advanced-uploads-for-woocommerce' ) );
		}
	}
}
