<?php
/*
 * Version: 1.5.10
Plugin Name: Soundwave
Plugin URI: https://github.com/emkowale/soundwave
Description: Pushes WooCommerce orders from affiliate/source sites to thebeartraxs.com (“hub”) via WooCommerce REST API.
Requires at least: 6.0
Requires PHP: 7.2
Requires Plugins: woocommerce, bumblebee
Author: Eric Kowalewski
License: GPL2
*/

if ( ! defined('ABSPATH') ) exit;
define('SOUNDWAVE_VERSION','1.5.10');
define('SOUNDWAVE_DIR', plugin_dir_path(__FILE__));
define('SOUNDWAVE_URL', plugin_dir_url(__FILE__));

register_deactivation_hook(__FILE__, function(){
    if (function_exists('wp_clear_scheduled_hook')) {
        wp_clear_scheduled_hook('soundwave_resync_unsynced_batch');
        wp_clear_scheduled_hook('soundwave_popup_manifest_check');
        wp_clear_scheduled_hook('soundwave_popup_manifest_catchup');
    }
});

add_action('plugins_loaded', function(){
    $missing = [];
    if ( ! class_exists('WooCommerce') ) {
        $missing[] = 'WooCommerce';
    }
    if ( ! defined('BUMBLEBEE_VERSION') ) {
        $missing[] = 'Bumblebee';
    }

    if ( ! empty($missing) ) {
        if ( ! function_exists('deactivate_plugins') ) {
            require_once ABSPATH . 'wp-admin/includes/plugin.php';
        }

        if ( function_exists('deactivate_plugins') ) {
            deactivate_plugins(plugin_basename(__FILE__));
        }

        add_action('admin_notices', function() use ($missing){
            $required = implode(', ', $missing);
            echo '<div class="notice notice-error"><p><strong>Soundwave requires: ' . esc_html($required) . '.</strong> The plugin was deactivated.</p></div>';
        });
        return;
    }
    require_once SOUNDWAVE_DIR . 'includes/bootstrap.php';
    require_once SOUNDWAVE_DIR . 'includes/admin.php';
    require_once SOUNDWAVE_DIR . 'includes/utils.php';
    require_once SOUNDWAVE_DIR . 'includes/sync.php';
    require_once SOUNDWAVE_DIR . 'includes/updater.php';
});

// --- ShipStation finalizer bootstrap (runs after Soundwave marks an order as synced) ---
if ( ! defined('ABSPATH') ) exit;
$__sw_inc_base = defined('SOUNDWAVE_DIR') ? SOUNDWAVE_DIR : plugin_dir_path(__FILE__);
if ( file_exists($__sw_inc_base . 'includes/finalizer-bootstrap.php') ) {
    require_once $__sw_inc_base . 'includes/finalizer-bootstrap.php';
}
unset($__sw_inc_base);

add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'soundwave_settings_link');

function soundwave_settings_link($links) {
    // This must match the slug you used in add_menu_page()
    $settings_url = admin_url('admin.php?page=soundwave-settings');

    $settings_link = '<a href="' . esc_url($settings_url) . '">Settings</a>';

    array_unshift($links, $settings_link);
    return $links;
}
