<?php
/**
 * Plugin Name:       AI Auto Meta Rank Math PRO+
 * Plugin URI:        https://goaja.id/
 * Description:       Secara otomatis mengisi metadata SEO Rank Math (deskripsi & keyword) menggunakan AI, dengan fitur cron, bulk-actions, dan custom prompts.
 * Version:           2.1.0
 * Author:            Goaja ID
 * Author URI:        https://goaja.id/
 * License:           GPL v2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       aamr-pro
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'AAMR_PRO_PLUGIN_PATH', plugin_dir_path( __FILE__ ) );
define( 'AAMR_PRO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'AAMR_PRO_VERSION', '2.1.0' );

require_once AAMR_PRO_PLUGIN_PATH . 'includes/admin-page.php';
require_once AAMR_PRO_PLUGIN_PATH . 'includes/ai-processor.php';
require_once AAMR_PRO_PLUGIN_PATH . 'includes/logger.php';
require_once AAMR_PRO_PLUGIN_PATH . 'includes/automation.php';
require_once AAMR_PRO_PLUGIN_PATH . 'includes/bulk-regenerate.php';

function aamr_pro_get_setting($key, $default = '') {
    $settings_groups = [
        'main'       => ['api_key', 'model'],
        'automation' => ['enable_cron', 'cron_frequency', 'enable_on_publish'],
        'prompts'    => ['prompt_language', 'keyword_prompt', 'description_prompt'],
    ];
    $option_name = '';
    foreach ($settings_groups as $group_name => $keys) {
        if (in_array($key, $keys)) {
            $option_name = 'aamr_pro_settings_' . $group_name;
            break;
        }
    }
    if (empty($option_name)) return $default;
    $options = get_option($option_name);
    return isset($options[$key]) && !empty($options[$key]) ? $options[$key] : $default;
}

function aamr_pro_init() {
    add_action('admin_menu', 'aamr_pro_add_admin_menu');
    add_action('admin_init', 'aamr_pro_register_settings');
    add_action('admin_enqueue_scripts', 'aamr_pro_enqueue_admin_scripts');

    // AJAX Actions
    add_action('wp_ajax_aamr_pro_regenerate_meta', 'aamr_pro_ajax_regenerate_meta');
    add_action('wp_ajax_aamr_pro_clear_logs', 'aamr_pro_ajax_clear_logs');
    add_action('wp_ajax_aamr_pro_test_cron', 'aamr_pro_ajax_test_cron');
    
    // AJAX untuk Batch Processing
    add_action('wp_ajax_aamr_pro_batch_start', 'aamr_pro_ajax_batch_start');
    add_action('wp_ajax_aamr_pro_batch_process', 'aamr_pro_ajax_batch_process');

    // Automation Hooks (Cron)
    add_action('aamr_pro_cron_hook', 'aamr_pro_run_cron_process');
    add_action('transition_post_status', 'aamr_pro_run_on_publish', 10, 3);
    register_activation_hook(__FILE__, 'aamr_pro_activate');
    register_deactivation_hook(__FILE__, 'aamr_pro_deactivate');
    
    // Fitur Tambahan
    add_filter('bulk_actions-edit-post', 'aamr_pro_register_bulk_action');
    add_filter('handle_bulk_actions-edit-post', 'aamr_pro_handle_bulk_action', 10, 3);
    add_action('admin_notices', 'aamr_pro_bulk_action_admin_notice');
    add_filter('post_row_actions', 'aamr_pro_add_regenerate_row_action', 10, 2);
    add_action('add_meta_boxes', 'aamr_pro_add_regenerate_meta_box');
    add_action('admin_init', 'aamr_pro_handle_csv_export');
}
add_action('plugins_loaded', 'aamr_pro_init');