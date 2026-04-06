<?php
/**
 * Event Logger - stores postback events in database
 */
class X378_Logger {

    private static $table_name = 'x378_s2s_logs';

    /**
     * Create log table
     */
    public static function create_table() {
        global $wpdb;
        $table = $wpdb->prefix . self::$table_name;
        $charset = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            event_name VARCHAR(50) NOT NULL,
            subid VARCHAR(255) NOT NULL,
            status VARCHAR(50) NOT NULL,
            payout VARCHAR(20) DEFAULT '0',
            extra_params TEXT,
            page_url TEXT,
            ip_address VARCHAR(45),
            user_agent TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_event_name (event_name),
            KEY idx_subid (subid),
            KEY idx_created_at (created_at)
        ) $charset;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Log an event
     */
    public static function log_event( $data ) {
        $settings = X378_Settings::get_settings();
        if ( empty( $settings['enable_logging'] ) ) {
            return false;
        }

        global $wpdb;
        $table = $wpdb->prefix . self::$table_name;

        return $wpdb->insert( $table, array(
            'event_name'   => sanitize_text_field( $data['event_name'] ?? '' ),
            'subid'        => sanitize_text_field( $data['subid'] ?? '' ),
            'status'       => sanitize_text_field( $data['status'] ?? '' ),
            'payout'       => sanitize_text_field( $data['payout'] ?? '0' ),
            'extra_params' => sanitize_text_field( $data['extra_params'] ?? '' ),
            'page_url'     => esc_url_raw( $data['page_url'] ?? '' ),
            'ip_address'   => self::get_client_ip(),
            'user_agent'   => sanitize_text_field( substr( $_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500 ) ),
            'created_at'   => current_time( 'mysql' ),
        ) );
    }

    /**
     * Get logs with optional limit
     */
    public static function get_logs( $limit = 100, $offset = 0 ) {
        global $wpdb;
        $table = $wpdb->prefix . self::$table_name;
        return $wpdb->get_results(
            $wpdb->prepare( "SELECT * FROM $table ORDER BY created_at DESC LIMIT %d OFFSET %d", $limit, $offset )
        );
    }

    /**
     * Get stats for dashboard
     */
    public static function get_stats() {
        global $wpdb;
        $table = $wpdb->prefix . self::$table_name;

        $today = current_time( 'Y-m-d' );
        $week_ago = gmdate( 'Y-m-d', strtotime( '-7 days' ) );

        return array(
            'total_today'    => (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE DATE(created_at) = %s", $today
            ) ),
            'leads_today'    => (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE DATE(created_at) = %s AND event_name = 'lead'", $today
            ) ),
            'registers_today' => (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE DATE(created_at) = %s AND event_name = 'register'", $today
            ) ),
            'total_7days'    => (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(*) FROM $table WHERE DATE(created_at) >= %s", $week_ago
            ) ),
        );
    }

    /**
     * Clear all logs
     */
    public static function clear_logs() {
        global $wpdb;
        $table = $wpdb->prefix . self::$table_name;
        $wpdb->query( "TRUNCATE TABLE $table" );
    }

    /**
     * Cleanup old logs based on retention setting
     */
    public static function cleanup_old_logs() {
        $settings = X378_Settings::get_settings();
        $days = $settings['log_retention'] ?? 90;

        global $wpdb;
        $table = $wpdb->prefix . self::$table_name;
        $wpdb->query( $wpdb->prepare(
            "DELETE FROM $table WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)", $days
        ) );
    }

    /**
     * Get client IP
     */
    private static function get_client_ip() {
        $headers = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR' );
        foreach ( $headers as $header ) {
            if ( ! empty( $_SERVER[ $header ] ) ) {
                $ip = explode( ',', $_SERVER[ $header ] )[0];
                $ip = trim( $ip );
                if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
                    return $ip;
                }
            }
        }
        return '0.0.0.0';
    }
}
