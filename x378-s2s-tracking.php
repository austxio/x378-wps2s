<?php
/**
 * Plugin Name: X378 S2S Postback Tracking
 * Plugin URI: https://github.com/austxio/x378-wps2s
 * Description: Advanced S2S postback tracking with admin settings, custom events, URL parameter capture, and event logging dashboard.
 * Version: 1.0.0
 * Author: https://github.com/austxio
 * License: GPL v2 or later
 * Text Domain: x378-s2s
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'X378_S2S_VERSION', '1.0.0' );
define( 'X378_S2S_PATH', plugin_dir_path( __FILE__ ) );
define( 'X378_S2S_URL', plugin_dir_url( __FILE__ ) );

// Include files
require_once X378_S2S_PATH . 'includes/class-x378-settings.php';
require_once X378_S2S_PATH . 'includes/class-x378-logger.php';
require_once X378_S2S_PATH . 'includes/class-x378-dashboard.php';
require_once X378_S2S_PATH . 'includes/class-x378-tracker.php';
require_once X378_S2S_PATH . 'includes/class-x378-ajax.php';

/**
 * Plugin activation: create log table and set default options
 */
function x378_s2s_activate() {
    X378_Logger::create_table();
    X378_Settings::set_defaults();
}
register_activation_hook( __FILE__, 'x378_s2s_activate' );

/**
 * Plugin deactivation: cleanup
 */
function x378_s2s_deactivate() {
    // Keep data on deactivation, only clean on uninstall
}
register_deactivation_hook( __FILE__, 'x378_s2s_deactivate' );

/**
 * Initialize plugin
 */
function x378_s2s_init() {
    new X378_Settings();
    new X378_Dashboard();
    new X378_Tracker();
    new X378_Ajax();
}
add_action( 'plugins_loaded', 'x378_s2s_init' );
