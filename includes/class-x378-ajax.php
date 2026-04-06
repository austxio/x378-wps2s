<?php
/**
 * AJAX handler for frontend event logging
 */
class X378_Ajax {

    public function __construct() {
        add_action( 'wp_ajax_x378_log_event', array( $this, 'handle_log_event' ) );
        add_action( 'wp_ajax_nopriv_x378_log_event', array( $this, 'handle_log_event' ) );
    }

    /**
     * Handle log event AJAX request
     */
    public function handle_log_event() {
        // Verify nonce
        if ( ! wp_verify_nonce( $_POST['nonce'] ?? '', 'x378_log_event' ) ) {
            wp_send_json_error( 'Invalid nonce', 403 );
        }

        $data = array(
            'event_name'   => $_POST['event_name'] ?? '',
            'subid'        => $_POST['subid'] ?? '',
            'status'       => $_POST['status'] ?? '',
            'payout'       => $_POST['payout'] ?? '0',
            'extra_params' => $_POST['extra_params'] ?? '',
            'page_url'     => $_POST['page_url'] ?? '',
        );

        $result = X378_Logger::log_event( $data );

        if ( $result ) {
            wp_send_json_success( 'logged' );
        } else {
            wp_send_json_error( 'log_failed' );
        }
    }
}
