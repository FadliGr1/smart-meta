<?php
if ( ! defined('ABSPATH') ) exit;

/**
 * Menambahkan menu admin dengan ikon kustom.
 */
function aamr_pro_add_admin_menu() {
    $icon_svg = 'data:image/svg+xml;base64,' . base64_encode('<svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12.9429 3.34286L14.4857 6.42857L17.5714 7.97143L14.4857 9.51429L12.9429 12.6L11.4 9.51429L8.31429 7.97143L11.4 6.42857L12.9429 3.34286ZM4.8 8.4L5.82857 10.4571L7.88571 11.4857L5.82857 12.5143L4.8 14.5714L3.77143 12.5143L1.71429 11.4857L3.77143 10.4571L4.8 8.4ZM8.4 14.5714L9.51429 17.0286L12.0571 18.2L9.51429 19.3714L8.4 21.8286L7.28571 19.3714L4.8 18.2L7.28571 17.0286L8.4 14.5714Z" fill="currentColor"/></svg>');
    add_menu_page(__('AI Auto Meta', 'aamr-pro'), __('AI Auto Meta', 'aamr-pro'), 'manage_options', 'ai-auto-meta-rankmath-pro', 'aamr_pro_create_admin_page', $icon_svg, 80);
}

/**
 * Merender halaman admin dengan tab.
 */
function aamr_pro_create_admin_page() {
    $active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'dashboard';
    ?>
    <div class="wrap">
        <h1><?php _e('AI Auto Meta for Rank Math PRO+', 'aamr-pro'); ?></h1>
        
        <h2 class="nav-tab-wrapper">
            <a href="?page=ai-auto-meta-rankmath-pro&tab=dashboard" class="nav-tab <?php echo $active_tab == 'dashboard' ? 'nav-tab-active' : ''; ?>"><?php _e('Batch Processing', 'aamr-pro'); ?></a>
            <a href="?page=ai-auto-meta-rankmath-pro&tab=automation" class="nav-tab <?php echo $active_tab == 'automation' ? 'nav-tab-active' : ''; ?>"><?php _e('Automasi (Cron)', 'aamr-pro'); ?></a>
            <a href="?page=ai-auto-meta-rankmath-pro&tab=prompts" class="nav-tab <?php echo $active_tab == 'prompts' ? 'nav-tab-active' : ''; ?>"><?php _e('Custom Prompts', 'aamr-pro'); ?></a>
            <a href="?page=ai-auto-meta-rankmath-pro&tab=logs" class="nav-tab <?php echo $active_tab == 'logs' ? 'nav-tab-active' : ''; ?>"><?php _e('Logs', 'aamr-pro'); ?></a>
            <a href="?page=ai-auto-meta-rankmath-pro&tab=settings" class="nav-tab <?php echo $active_tab == 'settings' ? 'nav-tab-active' : ''; ?>"><?php _e('Settings', 'aamr-pro'); ?></a>
        </h2>
        
        <?php if ($active_tab == 'dashboard' || $active_tab == 'logs') : ?>
            <?php
            if ($active_tab == 'dashboard') aamr_pro_display_dashboard_tab();
            if ($active_tab == 'logs') aamr_pro_display_logs_tab();
            ?>
        <?php else : ?>
            <form action="options.php" method="post">
                <?php
                switch ($active_tab) {
                    case 'automation': settings_fields('aamr_pro_automation_group'); do_settings_sections('aamr_pro_automation_page'); break;
                    case 'prompts': settings_fields('aamr_pro_prompts_group'); do_settings_sections('aamr_pro_prompts_page'); break;
                    case 'settings': settings_fields('aamr_pro_main_group'); do_settings_sections('aamr_pro_settings_page'); break;
                }
                submit_button();
                ?>
            </form>
        <?php endif; ?>
    </div>
    <?php
}

/**
 * Menampilkan konten tab Dashboard (Batch Processing).
 */
function aamr_pro_display_dashboard_tab() {
    ?>
    <style>
        #aamr-pro-batch-progress-bar-container { background-color: #ddd; border-radius: 4px; width: 100%; }
        #aamr-pro-batch-progress-bar { width: 0%; height: 28px; background-color: #0073aa; border-radius: 4px; text-align: center; color: white; line-height: 28px; transition: width 0.5s; }
        #aamr-pro-batch-log { margin-top: 15px; background: #fafafa; border: 1px solid #ddd; padding: 10px; height: 300px; overflow-y: scroll; font-family: monospace; font-size: 12px; }
        #aamr-pro-batch-log .log-success { color: #008000; }
        #aamr-pro-batch-log .log-error { color: #d63638; }
        #aamr-pro-batch-log .log-info { color: #50575e; }
    </style>
    <div id="aamr-pro-dashboard" class="tab-content" style="margin-top:20px;">
        <div class="postbox">
            <h2 class="hndle"><span>🚀 <?php _e('Proses Semua Artikel yang Belum Teroptimasi', 'aamr-pro'); ?></span></h2>
            <div class="inside">
                <p><?php _e('Gunakan metode ini untuk memproses semua artikel Anda dalam satu kali klik. Proses akan berjalan dalam batch kecil agar aman untuk server. **Penting: Jangan tutup tab browser ini selama proses berjalan.**', 'aamr-pro'); ?></p>
                
                <table class="form-table">
                    <tr>
                        <th><label for="aamr_pro_filter_category_batch"><?php _e('Filter Kategori (Opsional)', 'aamr-pro'); ?></label></th>
                        <td><?php wp_dropdown_categories(['show_option_all' => 'Semua Kategori', 'name' => 'aamr_pro_filter_category_batch', 'id' => 'aamr_pro_filter_category_batch', 'hide_empty' => 0, 'hierarchical' => 1, 'class' => '']); ?></td>
                    </tr>
                </table>

                <button id="aamr-pro-batch-start-button" class="button button-primary button-hero">Mulai Proses Batch</button>
                <button id="aamr-pro-batch-stop-button" class="button button-secondary button-hero" style="display:none;">Hentikan Proses</button>
                
                <div id="aamr-pro-batch-status" style="margin-top: 20px; display: none;">
                    <h4>Status Proses</h4>
                    <div id="aamr-pro-batch-progress-bar-container">
                        <div id="aamr-pro-batch-progress-bar">0%</div>
                    </div>
                    <div id="aamr-pro-batch-log-container">
                        <p><strong>Detail Log:</strong></p>
                        <div id="aamr-pro-batch-log"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
}

/**
 * Menampilkan konten tab Logs.
 */
function aamr_pro_display_logs_tab() {
    $logs = aamr_pro_get_logs();
    ?>
    <div id="aamr-pro-logs" class="tab-content">
        <h3 style="margin-top:20px;"><?php _e( 'Log Aktivitas', 'aamr-pro' ); ?></h3>
        <p><?php _e( 'Berikut adalah catatan dari setiap artikel yang telah diproses oleh AI dan aktivitas sistem.', 'aamr-pro' ); ?></p>
        <div style="margin-bottom: 15px;">
             <a href="<?php echo admin_url('admin.php?page=ai-auto-meta-rankmath-pro&tab=logs&aamr-pro-export-csv=true'); ?>" class="button"><?php _e( '📥 Export Log ke CSV', 'aamr-pro' ); ?></a>
             <button id="aamr-pro-clear-logs-button" class="button button-secondary"><?php _e( '🔄 Clear Log', 'aamr-pro' ); ?></button>
             <span class="spinner" style="float: none; vertical-align: middle; margin-left: 5px;"></span>
        </div>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr><th style="width:20%"><?php _e('Tanggal','aamr-pro'); ?></th><th style="width:30%"><?php _e('Judul Artikel / Sistem','aamr-pro'); ?></th><th style="width:15%"><?php _e('Focus Keyword','aamr-pro'); ?></th><th><?php _e('Meta Description / Detail','aamr-pro'); ?></th><th style="width:10%"><?php _e('Status','aamr-pro'); ?></th></tr></thead>
            <tbody id="aamr-pro-logs-table-body">
                <?php if (empty($logs)) : ?>
                    <tr><td colspan="5"><?php _e( 'Belum ada aktivitas yang tercatat.', 'aamr-pro' ); ?></td></tr>
                <?php else : ?>
                    <?php foreach ($logs as $log) : 
                        $is_system_log = (isset($log['post_id']) && $log['post_id'] == 0) || in_array($log['status'], ['System', 'Queued']);
                        if ($is_system_log) : ?>
                            <tr style="background-color: #f8f9fa;">
                                <td><?php echo esc_html($log['timestamp']); ?></td>
                                <td colspan="4">
                                    <span style="font-weight: bold; color: #50575e;"><?php echo esc_html($log['title']); ?>:</span>
                                    <span style="color: #646970;"><?php echo esc_html($log['description']); ?></span>
                                    <em style="float: right; color: #007cba;">(Status: <?php echo esc_html($log['status']); ?>)</em>
                                </td>
                            </tr>
                        <?php else: ?>
                            <tr>
                                <td><?php echo esc_html($log['timestamp']); ?></td>
                                <td>
                                    <?php if (!empty($log['post_id']) && $log['post_id'] > 0): ?>
                                        <a href="<?php echo get_edit_post_link($log['post_id']); ?>" target="_blank"><?php echo esc_html($log['title']); ?></a>
                                    <?php else: echo esc_html($log['title']); endif; ?>
                                </td>
                                <td><?php echo esc_html($log['keyword']); ?></td>
                                <td><?php echo esc_html($log['description']); ?></td>
                                <td><span style="font-weight:bold; color: <?php echo $log['status'] === 'Success' ? '#2271b1' : '#d63638'; ?>;"><?php echo esc_html($log['status']); ?></span></td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}

/**
 * Mendaftarkan semua settings, sections, dan fields.
 */
function aamr_pro_register_settings() {
    register_setting('aamr_pro_main_group', 'aamr_pro_settings_main');
    add_settings_section('aamr_pro_openai_section',__('Pengaturan OpenAI API','aamr-pro'),null,'aamr_pro_settings_page');
    add_settings_field('api_key',__('OpenAI API Key','aamr-pro'),'aamr_pro_field_callback','aamr_pro_settings_page','aamr_pro_openai_section',['group'=>'main','type'=>'text','id'=>'api_key','placeholder'=>'sk-...']);
    add_settings_field('model',__('Model AI','aamr-pro'),'aamr_pro_field_callback','aamr_pro_settings_page','aamr_pro_openai_section',['group'=>'main','type'=>'select','id'=>'model','options'=>['gpt-4-turbo-preview'=>'GPT-4 Turbo (Recommended)','gpt-4'=>'GPT-4','gpt-3.5-turbo'=>'GPT-3.5-Turbo']]);
    register_setting('aamr_pro_automation_group','aamr_pro_settings_automation','aamr_pro_sanitize_automation_settings');
    add_settings_section('aamr_pro_automation_section',__('Otomatisasi Latar Belakang','aamr-pro'),null,'aamr_pro_automation_page');
    add_settings_field('enable_cron',__('Aktifkan Proses Cron','aamr-pro'),'aamr_pro_field_callback','aamr_pro_automation_page','aamr_pro_automation_section',['group'=>'automation','type'=>'checkbox','id'=>'enable_cron','label'=>'Jalankan proses optimasi otomatis di latar belakang.']);
    add_settings_field('cron_frequency',__('Frekuensi Cron','aamr-pro'),'aamr_pro_field_callback','aamr_pro_automation_page','aamr_pro_automation_section',['group'=>'automation','type'=>'select','id'=>'cron_frequency','options'=>['once_a_minute'=>'Setiap 1 Menit','five_minutes'=>'Setiap 5 Menit','fifteen_minutes'=>'Setiap 15 Menit','hourly'=>'Setiap Jam']]);
    add_settings_section('aamr_pro_test_cron_section',__('Debugging','aamr-pro'),null,'aamr_pro_automation_page');
    add_settings_field('test_cron_button',__('Tes Fungsi Cron','aamr-pro'),'aamr_pro_test_cron_button_callback','aamr_pro_automation_page','aamr_pro_test_cron_section');
    add_settings_field('cron_command',__('Perintah Cron Job','aamr-pro'),'aamr_pro_cron_command_display_callback','aamr_pro_automation_page','aamr_pro_automation_section');
    add_settings_section('aamr_pro_cron_guide_section',__('Panduan Pengaturan Server Cron (Best Practice)','aamr-pro'),'aamr_pro_cron_guide_display_callback','aamr_pro_automation_page');
    add_settings_section('aamr_pro_publish_section',__('Otomatisasi Saat Terbit','aamr-pro'),null,'aamr_pro_automation_page');
    add_settings_field('enable_on_publish',__('Proses Saat Terbit','aamr-pro'),'aamr_pro_field_callback','aamr_pro_automation_page','aamr_pro_publish_section',['group'=>'automation','type'=>'checkbox','id'=>'enable_on_publish','label'=>'Secara otomatis generate meta saat artikel baru dipublikasikan.']);
    register_setting('aamr_pro_prompts_group','aamr_pro_settings_prompts');
    add_settings_section('aamr_pro_language_section',__('Bahasa Prompt','aamr-pro'),null,'aamr_pro_prompts_page');
    add_settings_field('prompt_language',__('Bahasa Output AI','aamr-pro'),'aamr_pro_field_callback','aamr_pro_prompts_page','aamr_pro_language_section',['group'=>'prompts','type'=>'select','id'=>'prompt_language','options'=>['indonesian'=>'Indonesia','english'=>'English']]);
    add_settings_section('aamr_pro_custom_prompts_section',__('Custom Prompts (Opsional)','aamr-pro'),function(){echo'<p class="description">Ganti prompt default dengan instruksi Anda sendiri. Gunakan placeholder <code>[post_title]</code> dan <code>[post_content]</code>. Kosongkan untuk menggunakan prompt default.</p>';},'aamr_pro_prompts_page');
    add_settings_field('keyword_prompt',__('Prompt Focus Keyword','aamr-pro'),'aamr_pro_field_callback','aamr_pro_prompts_page','aamr_pro_custom_prompts_section',['group'=>'prompts','type'=>'textarea','id'=>'keyword_prompt']);
    add_settings_field('description_prompt',__('Prompt Meta Description','aamr-pro'),'aamr_pro_field_callback','aamr_pro_prompts_page','aamr_pro_custom_prompts_section',['group'=>'prompts','type'=>'textarea','id'=>'description_prompt']);
}

function aamr_pro_field_callback($args){$group=$args['group'];$id=$args['id'];$type=$args['type'];$option_name='aamr_pro_settings_'.$group;$options=get_option($option_name);$value=isset($options[$id])? $options[$id] : (isset($args['default'])? $args['default'] : '');$field_name=$option_name.'['.$id.']';switch($type){case'text':echo"<input type='text' name='{$field_name}' value='".esc_attr($value)."' class='regular-text' placeholder='".($args['placeholder']??'')."' />";break;case'textarea':echo"<textarea name='{$field_name}' rows='5' class='large-text'>".esc_textarea($value)."</textarea>";break;case'checkbox':echo"<input type='hidden' name='{$field_name}' value='0' /><label><input type='checkbox' name='{$field_name}' value='1' ".checked(1,$value,false)." /> {$args['label']}</label>";break;case'select':echo"<select name='{$field_name}'>";foreach($args['options']as $val=>$label){echo"<option value='{$val}' ".selected($value,$val,false).">{$label}</option>";}echo"</select>";break;}}
function aamr_pro_cron_command_display_callback(){$cron_url=site_url('/wp-cron.php?doing_wp_cron');$command='wget -q -O - '.$cron_url.' >/dev/null 2>&1';echo'<input type="text" readonly class="large-text" value="'.esc_attr($command).'" />';echo'<p class="description">'.__('Salin perintah ini untuk digunakan di panel hosting Anda.','aamr-pro').'</p>';}
function aamr_pro_cron_guide_display_callback(){?> <p><?php _e('Untuk keandalan maksimal, disarankan menggunakan <strong>Server Cron</strong> (bukan WP-Cron bawaan). Ini memastikan tugas berjalan tepat waktu, bahkan di website dengan traffic rendah.','aamr-pro');?></p> <h4>Langkah 1: Nonaktifkan WP-Cron Bawaan</h4> <p><?php _e('Tambahkan baris berikut ke file <code>wp-config.php</code> Anda, tepat sebelum baris <code>/* That\'s all, stop editing! */</code>:','aamr-pro');?></p> <pre style="background-color: #f1f1f1; padding: 10px; border-radius: 4px;"><code>define('DISABLE_WP_CRON', true);</code></pre> <h4>Langkah 2: Tambahkan Cron Job di Hosting (Contoh cPanel)</h4> <ol> <li><?php _e('Login ke <strong>cPanel</strong> hosting Anda.','aamr-pro');?></li> <li><?php _e('Cari dan klik menu <strong>"Cron Jobs"</strong> di bagian "Advanced".','aamr-pro');?></li> <li><?php _e('Di bawah "Add New Cron Job", pilih interval pada <strong>"Common Settings"</strong>. Contoh: "Once Per Five Minutes".','aamr-pro');?></li> <li><?php _e('Pada kolom <strong>"Command"</strong>, tempelkan perintah yang sudah Anda salin dari atas.','aamr-pro');?></li> <li><?php _e('Klik <strong>"Add New Cron Job"</strong>.','aamr-pro');?></li> </ol> <p><?php _e('Sekarang, server Anda akan "membangunkan" WordPress setiap 5 menit untuk menjalankan semua tugas terjadwal, termasuk dari plugin ini.','aamr-pro');?></p> <?php }
function aamr_pro_test_cron_button_callback(){?><button type="button" id="aamr-pro-test-cron-button" class="button button-secondary"><span class="dashicons dashicons-controls-play" style="vertical-align: text-bottom;"></span> Jalankan Fungsi Cron Sekarang</button> <span class="spinner" style="float: none; vertical-align: middle;"></span> <p class="description">Klik tombol ini untuk menjalankan fungsi proses latar belakang secara manual. Ini berguna untuk memproses antrian atau melakukan tes tanpa menunggu jadwal.</p> <?php }
function aamr_pro_sanitize_automation_settings($input){$old_options=get_option('aamr_pro_settings_automation');$new_options=[];$new_options['enable_cron']=isset($input['enable_cron'])&&$input['enable_cron']==1?1:0;$new_options['enable_on_publish']=isset($input['enable_on_publish'])&&$input['enable_on_publish']==1?1:0;$new_options['cron_frequency']=isset($input['cron_frequency'])?sanitize_text_field($input['cron_frequency']):'fifteen_minutes';$old_cron_status=isset($old_options['enable_cron'])?$old_options['enable_cron']:0;$old_cron_freq=isset($old_options['cron_frequency'])?$old_options['cron_frequency']:'';if($old_cron_status!=$new_options['enable_cron']||($new_options['enable_cron']&&$old_cron_freq!=$new_options['cron_frequency'])){aamr_pro_deactivate();if($new_options['enable_cron']==1){aamr_pro_activate();}}return $new_options;}
function aamr_pro_enqueue_admin_scripts($hook){if(strpos($hook,'ai-auto-meta-rankmath-pro')===false&&$hook!=='edit.php'&&$hook!=='post.php'){return;}wp_enqueue_script('aamr-pro-admin-script',AAMR_PRO_PLUGIN_URL.'assets/js/admin-script.js',['jquery'],AAMR_PRO_VERSION,true);wp_localize_script('aamr-pro-admin-script','aamr_pro_ajax',['ajax_url'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('aamr_pro_nonce'),'i18n'=>['processing'=>__('Memproses...','aamr-pro'),'regenerating'=>__('Generate ulang...','aamr-pro'),'error'=>__('Terjadi kesalahan AJAX.','aamr-pro'),'confirm_clear_logs'=>__('Apakah Anda yakin ingin menghapus semua log?','aamr-pro'),'logs_cleared'=>__('Log berhasil dibersihkan!','aamr-pro'),'logs_clear_failed'=>__('Gagal membersihkan log.','aamr-pro'),'regenerate_success_alert'=>__('Meta untuk post "[post_title]" berhasil digenerate ulang!','aamr-pro'),]]);}