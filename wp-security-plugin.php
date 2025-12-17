<?php
/**
 * Plugin Name: WP Security Plugin
 * Description: A simple plugin to secure your WordPress site.
 * Version: 1.0
 * Author: Your Name
 * License: GPL2
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Plugin activation hook
function wp_security_plugin_activate() {
    // Create necessary database tables or options here
    update_option('wp_security_plugin_installed', true);
}
register_activation_hook( __FILE__, 'wp_security_plugin_activate' );

// Plugin deactivation hook
function wp_security_plugin_deactivate() {
    // Clean up or remove any settings here
    delete_option('wp_security_plugin_installed');
}
register_deactivation_hook( __FILE__, 'wp_security_plugin_deactivate' );

// Check for brute force attacks: Limit login attempts
function wp_security_plugin_login_protection() {
    if ( isset( $_POST['log'] ) && isset( $_POST['pwd'] ) ) {
        $login_attempts = get_option( 'wp_security_plugin_login_attempts', 0 );

        if ( $login_attempts > 5 ) {
            wp_die( 'Too many login attempts. Please try again later.' );
        }
    }
}
add_action( 'login_form', 'wp_security_plugin_login_protection' );

// Limit login attempts on wp-login.php
function wp_security_plugin_limit_login_attempts() {
    $login_attempts = get_option( 'wp_security_plugin_login_attempts', 0 );
    $max_attempts = 5;

    if ( $_SERVER['REQUEST_METHOD'] === 'POST' && isset( $_POST['log'], $_POST['pwd'] ) ) {
        if ( $login_attempts >= $max_attempts ) {
            wp_die( 'Too many login attempts. Please wait a minute before trying again.' );
        }

        // Increment login attempts
        update_option( 'wp_security_plugin_login_attempts', $login_attempts + 1 );
    }
}
add_action( 'init', 'wp_security_plugin_limit_login_attempts' );

// Add 2FA option for users (Example: basic 2FA with email)
function wp_security_plugin_enable_2fa( $user_id ) {
    // Example: Send a random code to the user's email and verify it.
    $verification_code = rand( 100000, 999999 );
    update_user_meta( $user_id, 'wp_security_plugin_2fa_code', $verification_code );
    wp_mail( get_userdata( $user_id )->user_email, 'Your 2FA Code', 'Your 2FA code is: ' . $verification_code );
}

// Hook 2FA into login (a real implementation would involve verification)
function wp_security_plugin_verify_2fa( $user, $username, $password ) {
    $user_id = $user->ID;
    $stored_code = get_user_meta( $user_id, 'wp_security_plugin_2fa_code', true );

    if ( ! isset( $_POST['2fa_code'] ) || $_POST['2fa_code'] != $stored_code ) {
        return new WP_Error( 'invalid_2fa', 'Invalid 2FA code.' );
    }

    return $user;
}
add_filter( 'wp_authenticate_user', 'wp_security_plugin_verify_2fa', 10, 3 );

// Admin dashboard alert
function wp_security_plugin_dashboard_alert() {
    $login_attempts = get_option( 'wp_security_plugin_login_attempts', 0 );
    if ( $login_attempts > 3 ) {
        echo '<div class="notice notice-warning is-dismissible">
                 <p><strong>Security Alert:</strong> There have been ' . $login_attempts . ' failed login attempts recently.</p>
              </div>';
    }
}
add_action( 'admin_notices', 'wp_security_plugin_dashboard_alert' );

// Add custom security settings to the WordPress settings menu
function wp_security_plugin_settings_page() {
    add_options_page( 'WP Security Settings', 'WP Security', 'manage_options', 'wp-security-plugin', 'wp_security_plugin_settings_page_html' );
}
add_action( 'admin_menu', 'wp_security_plugin_settings_page' );

function wp_security_plugin_settings_page_html() {
    ?>
    <div class="wrap">
        <h1>WP Security Plugin Settings</h1>
        <form method="post" action="options.php">
            <?php
            settings_fields( 'wp_security_plugin_options_group' );
            do_settings_sections( 'wp-security-plugin' );
            submit_button();
            ?>
        </form>
    </div>
    <?php
}

// Register plugin settings
function wp_security_plugin_register_settings() {
    register_setting( 'wp_security_plugin_options_group', 'wp_security_plugin_login_attempts' );
}
add_action( 'admin_init', 'wp_security_plugin_register_settings' );
