<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Mendapatkan default prompts berdasarkan bahasa.
 */
function aamr_pro_get_default_prompts($lang = 'indonesian') {
    $prompts = [
        'english' => [
            'keyword' => "You are an SEO expert. Analyze the following article content. Provide ONE single, highly relevant focus keyword for it. The keyword should be 2-5 words long. Return ONLY the keyword phrase and nothing else. Content: [post_content]",
            'description' => "You are an expert copywriter and SEO specialist. Based on the article titled '[post_title]', write a compelling meta description of around 155 characters. It must be engaging and entice users to click. Return ONLY the meta description text and nothing else."
        ],
        'indonesian' => [
            'keyword' => "Anda adalah ahli SEO. Analisis konten artikel berikut. Berikan SATU 'focus keyword' yang paling relevan. Keyword harus terdiri dari 2-5 kata. HANYA kembalikan frasa keyword tersebut, tanpa teks lain. Konten: [post_content]",
            'description' => "Anda adalah copywriter dan spesialis SEO ahli. Berdasarkan artikel berjudul '[post_title]', tuliskan satu meta description yang menarik sekitar 155 karakter. Deskripsi harus memikat dan mengundang klik. HANYA kembalikan teks meta description tersebut, tanpa penjelasan lain."
        ]
    ];
    return isset($prompts[$lang]) ? $prompts[$lang] : $prompts['indonesian'];
}

/**
 * Fungsi inti pemanggil OpenAI API.
 */
function aamr_pro_call_openai_api($prompt, $model, $api_key) {
    $current_month = date('Y-m');
    $usage_stats = get_option('aamr_pro_usage_stats', []);
    if (!isset($usage_stats[$current_month])) $usage_stats = [$current_month => 0];
    $usage_stats[$current_month]++;
    update_option('aamr_pro_usage_stats', $usage_stats);

    $response = wp_remote_post('https://api.openai.com/v1/chat/completions', [
        'method'  => 'POST',
        'headers' => ['Authorization' => 'Bearer ' . $api_key, 'Content-Type' => 'application/json'],
        'body'    => json_encode(['model' => $model, 'messages' => [['role' => 'user', 'content' => $prompt]], 'temperature' => 0.7]),
        'timeout' => 60,
    ]);

    if (is_wp_error($response)) return ['error' => $response->get_error_message()];
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (isset($data['error'])) return ['error' => $data['error']['message']];
    return trim($data['choices'][0]['message']['content']);
}

/**
 * Fungsi utama untuk memproses satu post.
 */
function aamr_pro_process_single_post($post_id) {
    $post = get_post($post_id);
    if (!$post) return ['success' => false, 'message' => 'Post tidak ditemukan.'];

    $api_key = aamr_pro_get_setting('api_key');
    $model = aamr_pro_get_setting('model', 'gpt-4-turbo-preview');
    if (empty($api_key)) return ['success' => false, 'message' => 'API Key OpenAI tidak diatur.'];

    $lang = aamr_pro_get_setting('prompt_language', 'indonesian');
    $default_prompts = aamr_pro_get_default_prompts($lang);
    $keyword_prompt = aamr_pro_get_setting('keyword_prompt', $default_prompts['keyword']);
    $desc_prompt = aamr_pro_get_setting('description_prompt', $default_prompts['description']);

    $content_placeholders = ['[post_title]' => $post->post_title, '[post_content]' => wp_strip_all_tags(strip_shortcodes($post->post_content))];
    $final_keyword_prompt = str_replace(array_keys($content_placeholders), array_values($content_placeholders), $keyword_prompt);
    $final_desc_prompt = str_replace(array_keys($content_placeholders), array_values($content_placeholders), $desc_prompt);

    $keyword_result = aamr_pro_call_openai_api($final_keyword_prompt, $model, $api_key);
    if (is_array($keyword_result) && isset($keyword_result['error'])) {
        aamr_pro_add_log(['post_id' => $post->ID, 'title' => $post->post_title, 'keyword' => 'N/A', 'description' => 'Keyword Error: ' . $keyword_result['error'], 'status' => 'Failed']);
        return ['success' => false, 'message' => 'Keyword API Error: ' . $keyword_result['error']];
    }

    $desc_result = aamr_pro_call_openai_api($final_desc_prompt, $model, $api_key);
    if (is_array($desc_result) && isset($desc_result['error'])) {
        aamr_pro_add_log(['post_id' => $post->ID, 'title' => $post->post_title, 'keyword' => 'N/A', 'description' => 'Description Error: ' . $desc_result['error'], 'status' => 'Failed']);
        return ['success' => false, 'message' => 'Description API Error: ' . $desc_result['error']];
    }
    
    $character_mask = " \t\n\r\0\x0B'\"`";
    $focus_keyword = sanitize_text_field( trim($keyword_result, $character_mask) );
    $meta_desc = sanitize_textarea_field( trim($desc_result, $character_mask) );

    update_post_meta($post->ID, 'rank_math_focus_keyword', strtolower($focus_keyword));
    update_post_meta($post->ID, 'rank_math_description', $meta_desc);

    aamr_pro_add_log(['post_id' => $post->ID, 'title' => $post->post_title, 'keyword' => $focus_keyword, 'description' => $meta_desc, 'status' => 'Success']);
    
    return [
        'success' => true, 'message' => __('Artikel berhasil diproses!', 'aamr-pro'),
        'title' => $post->post_title, 'edit_link' => get_edit_post_link($post->ID),
        'keyword' => $focus_keyword, 'description' => $meta_desc,
    ];
}

/**
 * AJAX Handler untuk memulai proses batch dan mendapatkan total.
 */
function aamr_pro_ajax_batch_start() {
    check_ajax_referer('aamr_pro_nonce');
    if (!current_user_can('manage_options')) wp_send_json_error();
    $filters = [];
    if (!empty($_POST['category'])) $filters['category'] = intval($_POST['category']);
    $result = aamr_pro_get_unprocessed_posts_batch($filters);
    wp_send_json_success(['total' => $result['total_found']]);
}

/**
 * AJAX Handler untuk memproses satu batch.
 */
function aamr_pro_ajax_batch_process() {
    check_ajax_referer('aamr_pro_nonce');
    if (!current_user_can('manage_options')) wp_send_json_error();

    $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
    $batch_size = 5;
    $filters = ['posts_per_page' => $batch_size, 'offset' => $offset];
    if (!empty($_POST['category'])) $filters['category'] = intval($_POST['category']);
    
    $result = aamr_pro_get_unprocessed_posts_batch($filters);
    $processed_posts_details = [];

    if (!empty($result['posts'])) {
        foreach ($result['posts'] as $post_id) {
            $process_result = aamr_pro_process_single_post($post_id);
            $processed_posts_details[] = [
                'id' => $post_id, 'title' => get_the_title($post_id),
                'success' => $process_result['success'],
                'message' => $process_result['success'] ? 'OK' : $process_result['message']
            ];
        }
    }

    $total_remaining = $result['total_found'] - ($offset + count($result['posts']));
    wp_send_json_success([
        'processed_count' => count($result['posts']),
        'total_remaining' => max(0, $total_remaining),
        'processed_details' => $processed_posts_details
    ]);
}