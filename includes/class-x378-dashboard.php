<?php
/**
 * Dashboard Widget
 */
class X378_Dashboard {

    public function __construct() {
        add_action( 'wp_dashboard_setup', array( $this, 'add_dashboard_widget' ) );
    }

    /**
     * Add widget to WordPress dashboard
     */
    public function add_dashboard_widget() {
        $settings = X378_Settings::get_settings();
        if ( empty( $settings['enable_logging'] ) ) {
            return;
        }

        wp_add_dashboard_widget(
            'x378_s2s_dashboard',
            'X378 S2S Tracking - Today',
            array( $this, 'render_widget' )
        );
    }

    /**
     * Render dashboard widget
     */
    public function render_widget() {
        $stats = X378_Logger::get_stats();
        $recent = X378_Logger::get_logs( 10 );
        ?>
        <div class="x378-dashboard-widget">
            <div style="display:flex;gap:15px;margin-bottom:15px;">
                <div style="flex:1;text-align:center;padding:10px;background:#f0f6fc;border-radius:6px;">
                    <div style="font-size:24px;font-weight:bold;color:#0073aa;"><?php echo esc_html( $stats['leads_today'] ); ?></div>
                    <div style="font-size:12px;color:#666;">Leads</div>
                </div>
                <div style="flex:1;text-align:center;padding:10px;background:#f0faf0;border-radius:6px;">
                    <div style="font-size:24px;font-weight:bold;color:#00a32a;"><?php echo esc_html( $stats['registers_today'] ); ?></div>
                    <div style="font-size:12px;color:#666;">Registers</div>
                </div>
                <div style="flex:1;text-align:center;padding:10px;background:#fef8ee;border-radius:6px;">
                    <div style="font-size:24px;font-weight:bold;color:#dba617;"><?php echo esc_html( $stats['total_7days'] ); ?></div>
                    <div style="font-size:12px;color:#666;">7-Day Total</div>
                </div>
            </div>

            <?php if ( ! empty( $recent ) ) : ?>
            <table style="width:100%;font-size:12px;">
                <thead>
                    <tr><th style="text-align:left;">Time</th><th>Event</th><th>SubID</th></tr>
                </thead>
                <tbody>
                    <?php foreach ( $recent as $log ) : ?>
                    <tr>
                        <td><?php echo esc_html( gmdate( 'H:i:s', strtotime( $log->created_at ) ) ); ?></td>
                        <td style="text-align:center;">
                            <span style="display:inline-block;padding:2px 8px;border-radius:3px;font-size:11px;
                                background:<?php echo $log->event_name === 'lead' ? '#e8f4fd' : '#e8fde8'; ?>;
                                color:<?php echo $log->event_name === 'lead' ? '#0073aa' : '#00a32a'; ?>;">
                                <?php echo esc_html( $log->event_name ); ?>
                            </span>
                        </td>
                        <td style="text-align:right;"><code style="font-size:11px;"><?php echo esc_html( substr( $log->subid, 0, 20 ) ); ?></code></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else : ?>
                <p style="text-align:center;color:#999;">No events recorded yet.</p>
            <?php endif; ?>

            <p style="text-align:right;margin-top:10px;">
                <a href="<?php echo admin_url( 'admin.php?page=x378-s2s-log' ); ?>">View Full Log &rarr;</a>
            </p>
        </div>
        <?php
    }
}
