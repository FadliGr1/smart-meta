<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Jadwalkan event saat plugin diaktifkan.
 */
function aamr_pro_activate() {
    if (aamr_pro_get_setting('enable_cron', 0) == 1) {
        if (!wp_next_scheduled('aamr_pro_cron_hook')) {
            $frequency = aamr_pro_get_setting('cron_frequency', 'fifteen_minutes');
            wp_schedule_event(time(), $frequency, 'aamr_pro_cron_hook');
        }
    }
}

/**
 * Hapus jadwal saat plugin dinonaktifkan.
 */
function aamr_pro_deactivate() {
    wp_clear_scheduled_hook('aamr_pro_cron_hook');
}

/**
 * Menambahkan interval custom ke jadwal cron.
 */
add_filter('cron_schedules', function($schedules) {
    $schedules['once_a_minute'] = ['interval' => 60, 'display' => __('Setiap 1 Menit')];
    $schedules['five_minutes'] = ['interval' => 300, 'display' => __('Setiap 5 Menit')];
    $schedules['fifteen_minutes'] = ['interval' => 900, 'display' => __('Setiap 15 Menit')];
    return $schedules;
});

/**
 * Mengambil satu artikel untuk diproses (digunakan oleh Cron & Bulk Action Queue).
 */
function aamr_pro_get_next_unprocessed_post() {
    $bulk_queue = get_transient('aamr_pro_bulk_queue');
    if (!empty($bulk_queue) && is_array($bulk_queue)) {
        $post_id = array_shift($bulk_queue);
        set_transient('aamr_pro_bulk_queue', $bulk_queue, DAY_IN_SECONDS);
        return get_post($post_id);
    }
    $result = aamr_pro_get_unprocessed_posts_batch(['posts_per_page' => 1]);
    return !empty($result['posts']) ? get_post($result['posts'][0]) : null;
}

/**
 * Mengambil sekumpulan artikel untuk diproses (digunakan oleh AJAX Batch).
 */
function aamr_pro_get_unprocessed_posts_batch($args = []) {
    $defaults = [
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => 5,
        'offset'         => 0,
        'orderby'        => 'ID',
        'order'          => 'ASC',
        'fields'         => 'ids',
        'meta_query'     => [
            'relation' => 'OR',
            ['key' => 'rank_math_focus_keyword', 'compare' => 'NOT EXISTS'],
            ['key' => 'rank_math_focus_keyword', 'value'   => '', 'compare' => '='],
            ['key' => 'rank_math_description', 'compare' => 'NOT EXISTS'],
            ['key' => 'rank_math_description', 'value'   => '', 'compare' => '='],
        ],
    ];
    $query_args = wp_parse_args($args, $defaults);
    if (!empty($args['category']) && $args['category'] > 0) $query_args['cat'] = intval($args['category']);
    $posts_query = new WP_Query($query_args);
    return ['posts' => $posts_query->posts, 'total_found' => $posts_query->found_posts];
}

/**
 * Fungsi yang dijalankan oleh cron.
 */
function aamr_pro_run_cron_process() {
    aamr_pro_add_log(['post_id' => 0, 'title' => 'Sistem Cron', 'keyword' => 'Info', 'description' => 'Cron job terpicu. Memulai pengecekan...', 'status' => 'System']);
    if (aamr_pro_get_setting('enable_cron') != 1) {
        aamr_pro_add_log(['post_id' => 0, 'title' => 'Sistem Cron', 'keyword' => 'Info', 'description' => 'Fitur proses Cron tidak aktif di pengaturan. Proses dihentikan.', 'status' => 'System']);
        return;
    }
    $post = aamr_pro_get_next_unprocessed_post();
    if ($post) {
        aamr_pro_process_single_post($post->ID);
    } else {
        aamr_pro_add_log(['post_id' => 0, 'title' => 'Sistem Cron', 'keyword' => 'Info', 'description' => 'Tidak ditemukan artikel baru atau artikel yang belum dioptimasi untuk diproses.', 'status' => 'System']);
    }
}

/**
 * Handler AJAX untuk tombol tes cron.
 */
function aamr_pro_ajax_test_cron() {
    check_ajax_referer('aamr_pro_nonce');
    if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Izin ditolak.']);
    aamr_pro_run_cron_process();
    wp_send_json_success(['message' => 'Fungsi Cron berhasil dijalankan manual. Silakan periksa tab Logs untuk melihat jejak aktivitasnya.']);
}

/**
 * Fungsi yang dijalankan saat artikel baru dipublikasikan.
 */
function aamr_pro_run_on_publish($new_status, $old_status, $post) {
    if (aamr_pro_get_setting('enable_on_publish') != 1) return;
    if ($new_status === 'publish' && $old_status !== 'publish' && $post->post_type === 'post') {
        $keyword = get_post_meta($post->ID, 'rank_math_focus_keyword', true);
        $desc = get_post_meta($post->ID, 'rank_math_description', true);
        if (empty($keyword) || empty($desc)) aamr_pro_process_single_post($post->ID);
    }
}