<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class AAFW_Email {
	private static $instance = null;
	public static function instance(){ return null === self::$instance ? self::$instance = new self() : self::$instance; }
	private function __construct(){
		add_filter( 'woocommerce_email_attachments', array( $this, 'email_attachments' ), 10, 3 );
		add_action( 'woocommerce_email_after_order_table', array( $this, 'email_file_links' ), 20, 4 );
	}
	public function email_attachments( $attachments, $email_id, $order ){
		if ( ! $order instanceof WC_Order || 'new_order' !== $email_id || 'yes' !== aafw_get_option( 'attach_to_admin_email', 'yes' ) ) { return $attachments; }
		$limit = absint( aafw_get_option( 'email_attachment_limit', 10 ) ) * MB_IN_BYTES;
		$files = AAFW_Order::instance()->get_order_files( $order );
		foreach ( $files as $file ) {
			if ( ! empty( $file['path'] ) && file_exists( $file['path'] ) && (int) $file['size'] <= $limit ) { $attachments[] = $file['path']; }
		}
		return $attachments;
	}
	public function email_file_links( $order, $sent_to_admin, $plain_text, $email ){
		if ( ! $order instanceof WC_Order || 'yes' !== aafw_get_option( 'email_download_links', 'yes' ) ) { return; }
		$files = AAFW_Order::instance()->get_order_files( $order );
		if ( empty( $files ) ) { return; }
		if ( $plain_text ) {
			echo "\n" . esc_html__( 'Uploaded Files:', 'advanced-uploads-for-woocommerce' ) . "\n";
			foreach ( $files as $file ) { echo esc_html( $file['name'] . ' - ' . $file['url'] ) . "\n"; }
			return;
		}
		echo '<h2>' . esc_html__( 'Uploaded Files', 'advanced-uploads-for-woocommerce' ) . '</h2><ul>';
		foreach ( $files as $file ) {
			echo '<li><a href="' . esc_url( $file['url'] ) . '">' . esc_html( $file['name'] ) . '</a> <small>(' . esc_html( aafw_format_file_size( $file['size'] ) ) . ')</small></li>';
		}
		echo '</ul>';
	}
}
