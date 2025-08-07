<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Mendapatkan semua log dari database.
 */
function aamr_pro_get_logs() {
    return get_option( 'aamr_pro_logs', [] );
}

/**
 * Menambahkan entri log baru ke database.
 */
function aamr_pro_add_log( $entry ) {
    $logs = aamr_pro_get_logs();
    $new_log = ['timestamp' => current_time('mysql'),'post_id' => $entry['post_id'],'title' => $entry['title'],'keyword' => $entry['keyword'],'description' => $entry['description'],'status' => $entry['status']];
    array_unshift( $logs, $new_log );
    $logs = array_slice( $logs, 0, 200 );
    update_option( 'aamr_pro_logs', $logs );
}

/**
 * Handler AJAX untuk membersihkan semua log.
 */
function aamr_pro_ajax_clear_logs() {
    check_ajax_referer('aamr_pro_nonce');
    if (!current_user_can('manage_options')) wp_send_json_error();
    delete_option('aamr_pro_logs');
    wp_send_json_success();
}

/**
 * Handler untuk mengekspor log ke file CSV.
 */
function aamr_pro_handle_csv_export() {
    if (isset($_GET['aamr-pro-export-csv']) && $_GET['aamr-pro-export-csv'] == 'true') {
        if (!current_user_can('manage_options')) wp_die(__('You do not have permission to export logs.','aamr-pro'));
        $logs = aamr_pro_get_logs();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=aamr-pro-logs-'.date('Y-m-d').'.csv');
        $output = fopen('php://output','w');
        fputcsv($output, ['Timestamp','Post ID','Post Title','Focus Keyword','Meta Description','Status']);
        foreach ($logs as $log) {
            fputcsv($output, [$log['timestamp'],$log['post_id'],$log['title'],$log['keyword'],$log['description'],$log['status']]);
        }
        fclose($output);
        exit;
    }
}