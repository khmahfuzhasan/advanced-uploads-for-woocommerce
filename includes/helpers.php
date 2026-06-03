<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function aafw_get_option( $key = '', $default = null ) {
	$options = get_option( 'aafw_settings', array() );
	if ( '' === $key ) {
		return is_array( $options ) ? $options : array();
	}
	return isset( $options[ $key ] ) ? $options[ $key ] : $default;
}

function aafw_default_settings() {
	return array(
		'enabled'                 => 'yes',
		'upload_location'         => 'product',
		'upload_label'            => __( 'Upload your files', 'advanced-uploads-for-woocommerce' ),
		'upload_description'      => __( 'Drag and drop files here or click to browse.', 'advanced-uploads-for-woocommerce' ),
		'preview_label'           => __( 'Preview', 'advanced-uploads-for-woocommerce' ),
		'uploaded_files_label'    => __( 'Uploaded Files', 'advanced-uploads-for-woocommerce' ),
		'frontend_style'          => 'modern_card',
		'enable_drag_drop'        => 'yes',
		'multiple_files'          => 'yes',
		'max_files'               => 5,
		'max_file_size'           => 10,
		'allowed_types'           => 'jpg,jpeg,png,webp,pdf,doc,docx,zip,ai,eps,psd',
		'required_upload'         => 'no',
		'show_in_cart'            => 'yes',
		'show_in_checkout'        => 'yes',
		'attach_to_admin_email'   => 'yes',
		'email_attachment_limit'  => 10,
		'email_download_links'    => 'yes',
		'show_in_admin_order'     => 'yes',
		'show_in_order_details'   => 'yes',
		'show_in_invoices'        => 'yes',
		'randomize_filenames'     => 'yes',
		'ajax_uploads'             => 'yes',
		'show_upload_progress'    => 'yes',
		'image_lightbox'          => 'yes',
		'temp_cleanup_hours'      => 24,
		'button_color'            => '#2271b1',
		'button_text_color'       => '#ffffff',
		'button_font_size'        => 14,
		'uploader_background'     => '#ffffff',
		'uploader_border_color'   => '#d5dbe7',
		'label_color'             => '#1d2327',
		'label_font_size'         => 15,
	);
}

function aafw_parse_allowed_types() {
	$types = aafw_get_option( 'allowed_types', aafw_default_settings()['allowed_types'] );
	$types = array_map( 'trim', explode( ',', strtolower( $types ) ) );
	return array_filter( array_unique( $types ) );
}

function aafw_format_file_size( $bytes ) {
	$bytes = absint( $bytes );
	if ( $bytes >= 1048576 ) {
		return round( $bytes / 1048576, 2 ) . ' MB';
	}
	return round( $bytes / 1024, 2 ) . ' KB';
}
