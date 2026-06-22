<?php
/**
 * Plugin Name: Enrollment Workshop
 * Description: Gestiona matrículas de estudiantes en cursos de LearnPress.
 * Version: 1.4.0
 * Author: Jorge Castrillo
 * Author URI: https://www.slothgeek.com
 * Text Domain: enrollment-workshop
 * Domain Path: /languages
 * Requires at least: 5.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin constants
define( 'EW_VERSION', '1.4.0' );
define( 'EW_PLUGIN_FILE', __FILE__ );
define( 'EW_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'EW_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/**
 * Check if LearnPress is active
 */
function ew_check_learnpress() {
    if ( ! class_exists( 'LearnPress' ) ) {
        add_action( 'admin_notices', 'ew_learnpress_missing_notice' );
        return false;
    }
    return true;
}

/**
 * Admin notice for missing LearnPress
 */
function ew_learnpress_missing_notice() {
    ?>
    <div class="notice notice-error">
        <p><?php esc_html_e( 'Enrollment Workshop requiere que LearnPress esté instalado y activado.', 'enrollment-workshop' ); ?></p>
    </div>
    <?php
}

/**
 * Initialize the plugin
 */
function ew_init() {
    if ( ! ew_check_learnpress() ) {
        return;
    }

    require_once EW_PLUGIN_DIR . 'includes/class-ew-loader.php';
    $loader = new EW_Loader();
    $loader->init();
}
add_action( 'plugins_loaded', 'ew_init' );

/**
 * Activation hook
 */
function ew_activate() {
    ew_maybe_add_meta_indexes();
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'ew_activate' );

/**
 * Add database indexes for frequently queried meta keys.
 * Uses a version option to only run once per schema change.
 */
function ew_maybe_add_meta_indexes() {
    $current_version = get_option( 'ew_db_index_version', 0 );
    $target_version  = 1;

    if ( (int) $current_version >= $target_version ) {
        return;
    }

    global $wpdb;

    // Check existing indexes to avoid duplicate creation
    $existing = $wpdb->get_col( "SHOW INDEX FROM {$wpdb->postmeta} WHERE Key_name LIKE 'ew_%'" );

    if ( ! in_array( 'ew_enrollment_id', $existing, true ) ) {
        $wpdb->query(
            "CREATE INDEX ew_enrollment_id ON {$wpdb->postmeta} (meta_key(20), meta_value(20))"
        );
    }

    update_option( 'ew_db_index_version', $target_version, true );
}

/**
 * Deactivation hook
 */
function ew_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'ew_deactivate' );
