<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Daftarkan aksi massal baru
 */
function aamr_pro_register_bulk_action($bulk_actions) {
    $bulk_actions['aamr_pro_generate_meta'] = __('Generate AI Meta', 'aamr-pro');
    return $bulk_actions;
}

/**
 * Tangani aksi massal
 */
function aamr_pro_handle_bulk_action($redirect_to, $doaction, $post_ids) {
    if ($doaction !== 'aamr_pro_generate_meta') return $redirect_to;
    $queued_ids = get_transient('aamr_pro_bulk_queue');
    if (empty($queued_ids) || !is_array($queued_ids)) $queued_ids = [];
    $new_queue = array_unique(array_merge($queued_ids, $post_ids));
    set_transient('aamr_pro_bulk_queue', $new_queue, DAY_IN_SECONDS);
    $count = count($post_ids);
    aamr_pro_add_log(['post_id' => 0, 'title' => 'Sistem Bulk Action', 'keyword' => 'Info', 'description' => sprintf('%d artikel ditambahkan ke antrian proses.', $count), 'status' => 'Queued']);
    $redirect_to = add_query_arg('aamr_pro_bulk_queued', $count, $redirect_to);
    return $redirect_to;
}

/**
 * Tampilkan notifikasi setelah aksi massal
 */
function aamr_pro_bulk_action_admin_notice() {
    if (!empty($_REQUEST['aamr_pro_bulk_queued'])) {
        $count = intval($_REQUEST['aamr_pro_bulk_queued']);
        printf('<div class="notice notice-success is-dismissible"><p>' . _n('%s artikel telah ditambahkan ke antrian untuk diproses oleh AI.', '%s artikel telah ditambahkan ke antrian untuk diproses oleh AI.', $count, 'aamr-pro') . '</p></div>', $count);
    }
}

/**
 * Tambahkan link "Regenerate" di baris daftar post
 */
function aamr_pro_add_regenerate_row_action($actions, $post) {
    if ($post->post_type === 'post' && current_user_can('edit_post', $post->ID)) {
        $actions['aamr_regenerate'] = '<a href="#" class="aamr-pro-regenerate-link" data-post-id="' . $post->ID . '">' . __('Regenerate AI Meta', 'aamr-pro') . '</a><span class="spinner" style="float:none; display:inline-block; vertical-align:middle; visibility:hidden;"></span>';
    }
    return $actions;
}

/**
 * Tambahkan meta box untuk regenerate di halaman editor
 */
function aamr_pro_add_regenerate_meta_box() {
    add_meta_box('aamr-pro-regenerate-box', 'AI Auto Meta PRO+', 'aamr_pro_regenerate_meta_box_html', 'post', 'side', 'high');
}

/**
 * HTML untuk meta box regenerate
 */
function aamr_pro_regenerate_meta_box_html($post) {
    echo '<p>' . __('Tidak puas dengan meta saat ini? Klik untuk membuat versi baru menggunakan AI.', 'aamr-pro') . '</p>';
    echo '<button type="button" class="button aamr-pro-regenerate-link" data-post-id="' . $post->ID . '">' . __('Generate Ulang Meta', 'aamr-pro') . '</button>';
    echo '<span class="spinner" style="visibility:hidden; margin-left:8px;"></span>';
}

/**
 * Handler AJAX untuk regenerate
 */
function aamr_pro_ajax_regenerate_meta() {
    check_ajax_referer('aamr_pro_nonce');
    if (!isset($_POST['post_id']) || !current_user_can('edit_post', $_POST['post_id'])) wp_send_json_error(['message' => 'Izin ditolak.']);
    $result = aamr_pro_process_single_post(intval($_POST['post_id']));
    if ($result['success']) {
        wp_send_json_success($result);
    } else {
        wp_send_json_error(['message' => $result['message']]);
    }
}