<?php
/**
 * Admin Settings Page
 */
class X378_Settings {

    private $option_name = 'x378_s2s_settings';

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_menu_page' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    }

    /**
     * Set default options on activation
     */
    public static function set_defaults() {
        $defaults = array(
            'postback_url'    => 'https://ufa378th.org/2eee05a/postback',
            'cookie_name'     => 'x378_subid',
            'cookie_days'     => 30,
            'url_params'      => array( 'subid', 'external_id', 'cost' ),
            'events'          => array(
                array(
                    'name'       => 'lead',
                    'status'     => 'lead',
                    'payout'     => '0',
                    'trigger'    => 'pageview',
                    'url_match'  => '',
                    'once_only'  => true,
                    'enabled'    => true,
                ),
                array(
                    'name'       => 'register',
                    'status'     => 'register',
                    'payout'     => '0',
                    'trigger'    => 'click',
                    'url_match'  => 'member.ufa378.com/register',
                    'once_only'  => false,
                    'enabled'    => true,
                ),
            ),
            'enable_logging'  => true,
            'log_retention'   => 90,
            'debug_mode'      => false,
        );

        if ( ! get_option( 'x378_s2s_settings' ) ) {
            update_option( 'x378_s2s_settings', $defaults );
        }
    }

    /**
     * Get all settings
     */
    public static function get_settings() {
        return get_option( 'x378_s2s_settings', array() );
    }

    /**
     * Add admin menu
     */
    public function add_menu_page() {
        add_menu_page(
            'X378 S2S Tracking',
            'X378 Tracking',
            'manage_options',
            'x378-s2s-tracking',
            array( $this, 'render_settings_page' ),
            'dashicons-chart-area',
            100
        );

        add_submenu_page(
            'x378-s2s-tracking',
            'Settings',
            'Settings',
            'manage_options',
            'x378-s2s-tracking',
            array( $this, 'render_settings_page' )
        );

        add_submenu_page(
            'x378-s2s-tracking',
            'Event Log',
            'Event Log',
            'manage_options',
            'x378-s2s-log',
            array( $this, 'render_log_page' )
        );
    }

    /**
     * Register settings
     */
    public function register_settings() {
        register_setting( 'x378_s2s_group', $this->option_name, array( $this, 'sanitize_settings' ) );
    }

    /**
     * Sanitize settings before save
     */
    public function sanitize_settings( $input ) {
        $sanitized = array();

        $sanitized['postback_url']   = esc_url_raw( $input['postback_url'] ?? '' );
        $sanitized['cookie_name']    = sanitize_key( $input['cookie_name'] ?? 'x378_subid' );
        $sanitized['cookie_days']    = absint( $input['cookie_days'] ?? 30 );
        $sanitized['enable_logging'] = ! empty( $input['enable_logging'] );
        $sanitized['log_retention']  = absint( $input['log_retention'] ?? 90 );
        $sanitized['debug_mode']     = ! empty( $input['debug_mode'] );

        // URL params
        $params = $input['url_params'] ?? 'subid';
        if ( is_string( $params ) ) {
            $params = array_map( 'trim', explode( ',', $params ) );
        }
        $sanitized['url_params'] = array_filter( array_map( 'sanitize_key', $params ) );

        // Events
        $sanitized['events'] = array();
        if ( ! empty( $input['events'] ) && is_array( $input['events'] ) ) {
            foreach ( $input['events'] as $event ) {
                $sanitized['events'][] = array(
                    'name'      => sanitize_text_field( $event['name'] ?? '' ),
                    'status'    => sanitize_text_field( $event['status'] ?? '' ),
                    'payout'    => sanitize_text_field( $event['payout'] ?? '0' ),
                    'trigger'   => in_array( $event['trigger'] ?? '', array( 'pageview', 'click' ) ) ? $event['trigger'] : 'click',
                    'url_match' => sanitize_text_field( $event['url_match'] ?? '' ),
                    'once_only' => ! empty( $event['once_only'] ),
                    'enabled'   => ! empty( $event['enabled'] ),
                );
            }
        }

        return $sanitized;
    }

    /**
     * Enqueue admin CSS/JS
     */
    public function enqueue_admin_assets( $hook ) {
        if ( strpos( $hook, 'x378-s2s' ) === false ) {
            return;
        }
        wp_enqueue_style( 'x378-admin', X378_S2S_URL . 'assets/admin.css', array(), X378_S2S_VERSION );
        wp_enqueue_script( 'x378-admin', X378_S2S_URL . 'assets/admin.js', array( 'jquery' ), X378_S2S_VERSION, true );
    }

    /**
     * Render settings page
     */
    public function render_settings_page() {
        $settings = self::get_settings();
        ?>
        <div class="wrap x378-wrap">
            <h1>X378 S2S Postback Tracking</h1>

            <form method="post" action="options.php">
                <?php settings_fields( 'x378_s2s_group' ); ?>

                <!-- General Settings -->
                <div class="x378-card">
                    <h2>General Settings</h2>
                    <table class="form-table">
                        <tr>
                            <th>Postback URL</th>
                            <td>
                                <input type="url" name="x378_s2s_settings[postback_url]"
                                       value="<?php echo esc_attr( $settings['postback_url'] ?? '' ); ?>"
                                       class="regular-text" style="width:100%;max-width:600px;"
                                       placeholder="https://example.com/postback">
                                <p class="description">Base postback URL (without query parameters)</p>
                            </td>
                        </tr>
                        <tr>
                            <th>Cookie Name</th>
                            <td>
                                <input type="text" name="x378_s2s_settings[cookie_name]"
                                       value="<?php echo esc_attr( $settings['cookie_name'] ?? 'x378_subid' ); ?>"
                                       class="regular-text">
                            </td>
                        </tr>
                        <tr>
                            <th>Cookie Duration (days)</th>
                            <td>
                                <input type="number" name="x378_s2s_settings[cookie_days]"
                                       value="<?php echo esc_attr( $settings['cookie_days'] ?? 30 ); ?>"
                                       min="1" max="365" class="small-text">
                            </td>
                        </tr>
                        <tr>
                            <th>URL Parameters to Capture</th>
                            <td>
                                <input type="text" name="x378_s2s_settings[url_params]"
                                       value="<?php echo esc_attr( implode( ', ', $settings['url_params'] ?? array( 'subid' ) ) ); ?>"
                                       class="regular-text" style="width:100%;max-width:600px;">
                                <p class="description">Comma-separated list of URL parameters to capture from ads traffic (e.g., <code>subid, external_id, cost</code>)</p>
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Tracking Events -->
                <div class="x378-card">
                    <h2>Tracking Events</h2>
                    <p class="description">Define what events to track and when to fire postbacks.</p>

                    <div id="x378-events-list">
                        <?php
                        $events = $settings['events'] ?? array();
                        if ( empty( $events ) ) {
                            $events = array( array( 'name' => '', 'status' => '', 'payout' => '0', 'trigger' => 'click', 'url_match' => '', 'once_only' => false, 'enabled' => true ) );
                        }
                        foreach ( $events as $i => $event ) :
                        ?>
                        <div class="x378-event-row" data-index="<?php echo $i; ?>">
                            <div class="x378-event-header">
                                <span class="x378-event-title"><?php echo esc_html( $event['name'] ?: 'New Event' ); ?></span>
                                <label class="x378-toggle">
                                    <input type="checkbox" name="x378_s2s_settings[events][<?php echo $i; ?>][enabled]" value="1" <?php checked( $event['enabled'] ?? true ); ?>>
                                    <span>Enabled</span>
                                </label>
                                <button type="button" class="button x378-remove-event" title="Remove">&times;</button>
                            </div>
                            <div class="x378-event-body">
                                <table class="form-table">
                                    <tr>
                                        <th>Event Name</th>
                                        <td><input type="text" name="x378_s2s_settings[events][<?php echo $i; ?>][name]" value="<?php echo esc_attr( $event['name'] ?? '' ); ?>" placeholder="e.g., lead, register, deposit"></td>
                                    </tr>
                                    <tr>
                                        <th>Status Value</th>
                                        <td><input type="text" name="x378_s2s_settings[events][<?php echo $i; ?>][status]" value="<?php echo esc_attr( $event['status'] ?? '' ); ?>" placeholder="Value sent as &status=">
                                        <p class="description">Sent as <code>&status=<?php echo esc_html( $event['status'] ?? 'value' ); ?></code></p></td>
                                    </tr>
                                    <tr>
                                        <th>Payout</th>
                                        <td><input type="text" name="x378_s2s_settings[events][<?php echo $i; ?>][payout]" value="<?php echo esc_attr( $event['payout'] ?? '0' ); ?>" placeholder="0" class="small-text">
                                        <p class="description">Sent as <code>&payout=<?php echo esc_html( $event['payout'] ?? '0' ); ?></code></p></td>
                                    </tr>
                                    <tr>
                                        <th>Trigger Type</th>
                                        <td>
                                            <select name="x378_s2s_settings[events][<?php echo $i; ?>][trigger]">
                                                <option value="pageview" <?php selected( $event['trigger'] ?? '', 'pageview' ); ?>>Page View (fires on page load)</option>
                                                <option value="click" <?php selected( $event['trigger'] ?? '', 'click' ); ?>>Click (fires on link click)</option>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <th>URL Pattern to Match</th>
                                        <td><input type="text" name="x378_s2s_settings[events][<?php echo $i; ?>][url_match]" value="<?php echo esc_attr( $event['url_match'] ?? '' ); ?>" class="regular-text" style="width:100%;max-width:600px;" placeholder="e.g., member.ufa378.com/register">
                                        <p class="description">For <strong>Page View</strong>: matches current page URL. For <strong>Click</strong>: matches the link's href. Leave empty to match all pages (for lead tracking).</p></td>
                                    </tr>
                                    <tr>
                                        <th>Fire Once Only</th>
                                        <td><label><input type="checkbox" name="x378_s2s_settings[events][<?php echo $i; ?>][once_only]" value="1" <?php checked( $event['once_only'] ?? false ); ?>> Only fire this event once per visitor (uses cookie)</label></td>
                                    </tr>
                                </table>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <p><button type="button" class="button button-secondary" id="x378-add-event">+ Add Event</button></p>
                </div>

                <!-- Logging Settings -->
                <div class="x378-card">
                    <h2>Logging</h2>
                    <table class="form-table">
                        <tr>
                            <th>Enable Event Logging</th>
                            <td><label><input type="checkbox" name="x378_s2s_settings[enable_logging]" value="1" <?php checked( $settings['enable_logging'] ?? true ); ?>> Log all postback events to database</label></td>
                        </tr>
                        <tr>
                            <th>Log Retention (days)</th>
                            <td>
                                <input type="number" name="x378_s2s_settings[log_retention]"
                                       value="<?php echo esc_attr( $settings['log_retention'] ?? 90 ); ?>"
                                       min="1" max="365" class="small-text">
                                <p class="description">Automatically delete logs older than this many days</p>
                            </td>
                        </tr>
                        <tr>
                            <th>Debug Mode</th>
                            <td><label><input type="checkbox" name="x378_s2s_settings[debug_mode]" value="1" <?php checked( $settings['debug_mode'] ?? false ); ?>> Log events to browser console</label></td>
                        </tr>
                    </table>
                </div>

                <?php submit_button( 'Save Settings' ); ?>
            </form>
        </div>
        <?php
    }

    /**
     * Render event log page
     */
    public function render_log_page() {
        $logs = X378_Logger::get_logs( 100 );
        $stats = X378_Logger::get_stats();
        ?>
        <div class="wrap x378-wrap">
            <h1>Event Log</h1>

            <!-- Stats Summary -->
            <div class="x378-stats-row">
                <div class="x378-stat-card">
                    <div class="x378-stat-number"><?php echo esc_html( $stats['total_today'] ?? 0 ); ?></div>
                    <div class="x378-stat-label">Events Today</div>
                </div>
                <div class="x378-stat-card">
                    <div class="x378-stat-number"><?php echo esc_html( $stats['leads_today'] ?? 0 ); ?></div>
                    <div class="x378-stat-label">Leads Today</div>
                </div>
                <div class="x378-stat-card">
                    <div class="x378-stat-number"><?php echo esc_html( $stats['registers_today'] ?? 0 ); ?></div>
                    <div class="x378-stat-label">Registers Today</div>
                </div>
                <div class="x378-stat-card">
                    <div class="x378-stat-number"><?php echo esc_html( $stats['total_7days'] ?? 0 ); ?></div>
                    <div class="x378-stat-label">Last 7 Days</div>
                </div>
            </div>

            <!-- Log Table -->
            <div class="x378-card">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:15px;">
                    <h2 style="margin:0;">Recent Events</h2>
                    <form method="post" style="margin:0;">
                        <?php wp_nonce_field( 'x378_clear_logs', 'x378_nonce' ); ?>
                        <button type="submit" name="x378_clear_logs" value="1" class="button"
                                onclick="return confirm('Are you sure you want to clear all logs?');">Clear All Logs</button>
                    </form>
                </div>

                <?php
                // Handle clear logs
                if ( isset( $_POST['x378_clear_logs'] ) && wp_verify_nonce( $_POST['x378_nonce'] ?? '', 'x378_clear_logs' ) ) {
                    X378_Logger::clear_logs();
                    echo '<div class="notice notice-success"><p>Logs cleared.</p></div>';
                    $logs = array();
                }
                ?>

                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Event</th>
                            <th>SubID</th>
                            <th>Status</th>
                            <th>Payout</th>
                            <th>Extra Params</th>
                            <th>Page URL</th>
                            <th>IP</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ( empty( $logs ) ) : ?>
                            <tr><td colspan="8" style="text-align:center;padding:20px;">No events logged yet.</td></tr>
                        <?php else : ?>
                            <?php foreach ( $logs as $log ) : ?>
                            <tr>
                                <td><?php echo esc_html( $log->created_at ); ?></td>
                                <td><span class="x378-badge x378-badge-<?php echo esc_attr( $log->event_name ); ?>"><?php echo esc_html( $log->event_name ); ?></span></td>
                                <td><code><?php echo esc_html( $log->subid ); ?></code></td>
                                <td><?php echo esc_html( $log->status ); ?></td>
                                <td><?php echo esc_html( $log->payout ); ?></td>
                                <td><small><?php echo esc_html( $log->extra_params ); ?></small></td>
                                <td><small><?php echo esc_html( $log->page_url ); ?></small></td>
                                <td><small><?php echo esc_html( $log->ip_address ); ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
    }
}
