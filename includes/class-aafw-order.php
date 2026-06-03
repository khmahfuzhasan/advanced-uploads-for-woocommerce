<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class AAFW_Order {
	private static $instance = null;
	public static function instance(){ return null === self::$instance ? self::$instance = new self() : self::$instance; }
	private function __construct(){
		add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_order_item_meta' ), 10, 4 );
		add_action( 'woocommerce_checkout_create_order', array( $this, 'save_checkout_uploads' ), 20, 2 );
		add_action( 'woocommerce_admin_order_data_after_order_details', array( $this, 'display_admin_order_files' ) );
		add_action( 'woocommerce_after_order_itemmeta', array( $this, 'display_admin_order_item_files' ), 20, 3 );
		add_action( 'woocommerce_order_item_meta_end', array( $this, 'display_public_order_item_files' ), 20, 4 );
		add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( $this, 'hide_public_duplicate_upload_meta' ), 10, 2 );
		add_action( 'wpo_wcpdf_after_item_meta', array( $this, 'display_pdf_invoice_item_files' ), 20, 3 );
		add_action( 'wpo_wcpdf_after_order_details', array( $this, 'display_pdf_invoice_order_files' ), 20, 2 );
	}
	public function save_order_item_meta( $item, $cart_item_key, $values, $order ){
		if ( ! empty( $values['_aafw_uploaded_files'] ) ) {
			// Store only hidden structured meta. Public display, email, and invoice output are rendered by dedicated hooks to avoid duplicates.
			$item->add_meta_data( '_aafw_uploaded_files', $values['_aafw_uploaded_files'], true );
		}
	}
	public function save_checkout_uploads( $order, $data ){
		$files = array();
		if ( ! empty( $_POST['aafw_uploaded_files_checkout'] ) && 'yes' === aafw_get_option( 'ajax_uploads', 'yes' ) ) {
			$files = AAFW_Uploader::instance()->sanitize_uploaded_file_payload( $_POST['aafw_uploaded_files_checkout'] );
		} elseif ( ! empty( $_FILES['aafw_uploads_checkout']['name'][0] ) ) {
			$files = AAFW_Uploader::instance()->handle_files( $_FILES['aafw_uploads_checkout'], 'checkout' );
		}
		if ( $files ) {
			// Store only hidden structured meta. Public display, email, and invoice output are rendered by dedicated hooks to avoid duplicates.
			$order->update_meta_data( '_aafw_checkout_uploaded_files', $files );
		}
	}
	public function display_admin_order_files( $order ){
		$files = $this->get_order_files( $order );
		if ( empty( $files ) ) { return; }
		echo '<div class="aafw-admin-order-files"><h3>' . esc_html( aafw_get_option( 'uploaded_files_label', __( 'Uploaded Files', 'advanced-uploads-for-woocommerce' ) ) ) . '</h3><ul>';
		foreach ( $files as $file ) {
			echo '<li><a href="' . esc_url( $file['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $file['name'] ) . '</a> <small>(' . esc_html( aafw_format_file_size( $file['size'] ) ) . ')</small></li>';
		}
		echo '</ul></div>';
	}

	public function display_admin_order_item_files( $item_id, $item, $product ){
		if ( 'yes' !== aafw_get_option( 'show_in_admin_order', 'yes' ) || ! is_a( $item, 'WC_Order_Item_Product' ) ) { return; }
		$files = $item->get_meta( '_aafw_uploaded_files', true );
		if ( empty( $files ) || ! is_array( $files ) ) { return; }
		echo '<div class="aafw-admin-order-item-files"><strong>' . esc_html( aafw_get_option( 'uploaded_files_label', __( 'Uploaded Files', 'advanced-uploads-for-woocommerce' ) ) ) . '</strong><ul>';
		foreach ( $files as $file ) {
			echo '<li><a href="' . esc_url( $file['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $file['name'] ) . '</a></li>';
		}
		echo '</ul></div>';
	}

	public function hide_public_duplicate_upload_meta( $formatted_meta, $item ){
		$label = aafw_get_option( 'uploaded_files_label', __( 'Uploaded Files', 'advanced-uploads-for-woocommerce' ) );
		foreach ( $formatted_meta as $meta_id => $meta ) {
			$key = isset( $meta->key ) ? $meta->key : '';
			if ( '_aafw_uploaded_files' === $key || $label === $key ) {
				unset( $formatted_meta[ $meta_id ] );
			}
		}
		return $formatted_meta;
	}

	public function display_public_order_item_files( $item_id, $item, $order, $plain_text = false ){
		if ( 'yes' !== aafw_get_option( 'show_in_order_details', 'yes' ) || ! is_a( $item, 'WC_Order_Item_Product' ) ) { return; }
		$files = $item->get_meta( '_aafw_uploaded_files', true );
		if ( empty( $files ) || ! is_array( $files ) ) { return; }
		if ( $plain_text ) {
			echo "
" . aafw_get_option( 'uploaded_files_label', __( 'Uploaded Files', 'advanced-uploads-for-woocommerce' ) ) . ":
";
			foreach ( $files as $file ) { echo $file['name'] . ' - ' . $file['url'] . "
"; }
			return;
		}
		echo '<div class="aafw-order-item-files"><strong>' . esc_html( aafw_get_option( 'uploaded_files_label', __( 'Uploaded Files', 'advanced-uploads-for-woocommerce' ) ) ) . '</strong><div class="aafw-cart-files">';
		foreach ( $files as $file ) {
			$name = isset( $file['name'] ) ? $file['name'] : '';
			$url  = isset( $file['url'] ) ? $file['url'] : '';
			$type = isset( $file['type'] ) ? $file['type'] : '';
			$is_image = ( 0 === strpos( $type, 'image/' ) ) || preg_match( '/\.(jpg|jpeg|png|gif|webp)$/i', $name );
			if ( $url ) {
				echo '<div class="aafw-cart-file"><a href="' . esc_url( $url ) . '" class="aafw-cart-preview"' . ( $is_image ? ' data-aafw-lightbox="1"' : '' ) . ' target="_blank" rel="noopener" aria-label="' . esc_attr( $name ) . '">' . ( $is_image ? '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $name ) . '" />' : '<span class="aafw-file-icon" aria-hidden="true">📄</span>' ) . '<span class="aafw-file-tooltip">' . esc_html( $name ) . '</span></a></div>';
			}
		}
		echo '</div></div>';
	}

	public function display_pdf_invoice_item_files( $template_type, $item, $order ){
		if ( 'yes' !== aafw_get_option( 'show_in_invoices', 'yes' ) || empty( $item['item'] ) || ! is_a( $item['item'], 'WC_Order_Item_Product' ) ) { return; }
		$files = $item['item']->get_meta( '_aafw_uploaded_files', true );
		if ( empty( $files ) || ! is_array( $files ) ) { return; }
		echo '<div class="aafw-invoice-files"><strong>' . esc_html( aafw_get_option( 'uploaded_files_label', __( 'Uploaded Files', 'advanced-uploads-for-woocommerce' ) ) ) . ':</strong> ' . esc_html( $this->invoice_file_summary( $files ) ) . '</div>';
	}


	public function display_pdf_invoice_order_files( $template_type, $order ){
		if ( 'yes' !== aafw_get_option( 'show_in_invoices', 'yes' ) || ! $order instanceof WC_Order ) { return; }
		$files = $order->get_meta( '_aafw_checkout_uploaded_files', true );
		if ( empty( $files ) || ! is_array( $files ) ) { return; }
		echo '<div class="aafw-invoice-order-files"><strong>' . esc_html( aafw_get_option( 'uploaded_files_label', __( 'Uploaded Files', 'advanced-uploads-for-woocommerce' ) ) ) . ':</strong> ' . esc_html( $this->invoice_file_summary( $files ) ) . '</div>';
	}

	private function invoice_file_summary( $files ){
		$items = array();
		foreach ( (array) $files as $file ) {
			$name = isset( $file['name'] ) ? $file['name'] : '';
			$url  = isset( $file['url'] ) ? $file['url'] : '';
			$items[] = $url ? $name . ' (' . $url . ')' : $name;
		}
		return implode( ', ', array_filter( $items ) );
	}

	public function get_order_files( $order ){
		$files = array();
		foreach ( $order->get_items() as $item ) {
			$item_files = $item->get_meta( '_aafw_uploaded_files', true );
			if ( is_array( $item_files ) ) { $files = array_merge( $files, $item_files ); }
		}
		$checkout_files = $order->get_meta( '_aafw_checkout_uploaded_files', true );
		if ( is_array( $checkout_files ) ) { $files = array_merge( $files, $checkout_files ); }
		return $files;
	}
}
