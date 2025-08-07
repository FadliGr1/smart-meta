jQuery(document).ready(function($) {
    const nonce = aamr_pro_ajax.nonce;
    const i18n = aamr_pro_ajax.i18n;
    let stopBatchProcessing = false;

    // --- LOGIKA BATCH PROCESSING ---
    const batchLog = $('#aamr-pro-batch-log');
    const progressBar = $('#aamr-pro-batch-progress-bar');
    const startButton = $('#aamr-pro-batch-start-button');
    const stopButton = $('#aamr-pro-batch-stop-button');
    const statusDiv = $('#aamr-pro-batch-status');
    const categoryFilter = $('#aamr_pro_filter_category_batch');

    function logMessage(message, type = 'info') {
        const timestamp = new Date().toLocaleTimeString();
        batchLog.prepend(`<div class="log-${type}">[${timestamp}] ${message}</div>`);
    }

    // -- PERBAIKAN: Menggunakan event delegation yang lebih tangguh --
    $(document).on('click', '#aamr-pro-batch-start-button', function(e) {
        e.preventDefault();
        e.stopPropagation();

        console.log('Tombol "Mulai Batch Proses" berhasil diklik. Memulai UI...');
        
        stopBatchProcessing = false;
        $(this).prop('disabled', true);
        stopButton.show();
        statusDiv.show();
        batchLog.html('');
        progressBar.css('width', '0%').text('0%');
        categoryFilter.prop('disabled', true);
        logMessage('Memulai proses batch...', 'info');

        // Step 1: Get total count
        console.log('Mengirim AJAX request pertama untuk menghitung total artikel...');
        $.ajax({
            url: aamr_pro_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'aamr_pro_batch_start',
                _ajax_nonce: nonce,
                category: categoryFilter.val()
            },
            success: function(response) {
                console.log('AJAX Start response diterima:', response);
                if (response.success) {
                    const totalPosts = response.data.total;
                    if (totalPosts > 0) {
                        logMessage(`Ditemukan ${totalPosts} artikel untuk diproses.`);
                        // Step 2: Start processing the first batch
                        processBatch(0, totalPosts);
                    } else {
                        logMessage('Tidak ada artikel yang perlu diproses.', 'success');
                        resetBatchUI();
                    }
                } else {
                    logMessage('Gagal memulai proses.', 'error');
                    resetBatchUI();
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error('AJAX Start gagal:', textStatus, errorThrown);
                logMessage('Error koneksi saat memulai.', 'error');
                resetBatchUI();
            }
        });
    });

    // -- PERBAIKAN: Menggunakan event delegation untuk tombol stop juga --
    $(document).on('click', '#aamr-pro-batch-stop-button', function() {
        stopBatchProcessing = true;
        logMessage('Proses akan dihentikan setelah batch saat ini selesai...', 'info');
        $(this).prop('disabled', true).text('Menghentikan...');
    });
    
    function processBatch(offset, total) {
        if (stopBatchProcessing) {
            logMessage('Proses dihentikan oleh pengguna.', 'info');
            resetBatchUI();
            return;
        }
        const batchSize = 5;
        logMessage(`Memproses artikel ${offset + 1} sampai ${offset + batchSize} dari total ${total}...`);
        
        console.log(`Mengirim AJAX untuk memproses batch, offset: ${offset}`);
        $.ajax({
            url: aamr_pro_ajax.ajax_url,
            type: 'POST',
            data: {
                action: 'aamr_pro_batch_process',
                _ajax_nonce: nonce,
                offset: offset,
                category: categoryFilter.val()
            },
            success: function(response) {
                console.log(`AJAX Process response diterima untuk offset ${offset}:`, response);
                if (response.success) {
                    const data = response.data;
                    data.processed_details.forEach(function(detail) {
                        const message = `[ID: ${detail.id}] ${detail.title} - ${detail.message}`;
                        logMessage(message, detail.success ? 'success' : 'error');
                    });

                    const newOffset = offset + data.processed_count;
                    const progress = Math.min(100, Math.round((newOffset / total) * 100));
                    progressBar.css('width', progress + '%').text(progress + '%');

                    if (data.total_remaining > 0 && data.processed_count > 0) {
                        processBatch(newOffset, total);
                    } else {
                        logMessage('🎉 Semua proses telah selesai!', 'success');
                        progressBar.css('width', '100%').text('100%');
                        resetBatchUI();
                    }
                } else {
                    logMessage(`Error: ${response.data.message}`, 'error');
                    resetBatchUI();
                }
            },
            error: function(jqXHR, textStatus, errorThrown) {
                console.error(`AJAX Process gagal untuk offset ${offset}:`, textStatus, errorThrown);
                logMessage('Terjadi error koneksi. Proses dihentikan.', 'error');
                resetBatchUI();
            }
        });
    }

    function resetBatchUI() {
        console.log('UI direset ke kondisi awal.');
        startButton.prop('disabled', false);
        stopButton.hide().prop('disabled', false).text('Hentikan Proses');
        categoryFilter.prop('disabled', false);
    }
    
    // --- AKHIR LOGIKA BATCH PROCESSING ---

    /**
     * Handler untuk Tombol/Link Regenerate Meta
     */
    $(document).on('click', '.aamr-pro-regenerate-link', function(e) {
        e.preventDefault(); e.stopPropagation();
        const link = $(this);
        const postId = link.data('post-id');
        const spinner = link.parent().find('.spinner');
        spinner.css('visibility', 'visible');
        if (link.is('a')) { link.hide(); } else { link.prop('disabled', true); }
        $.ajax({
            url: aamr_pro_ajax.ajax_url, type: 'POST',
            data: { action: 'aamr_pro_regenerate_meta', _ajax_nonce: nonce, post_id: postId },
            success: function(response) {
                if(response.success) {
                    const alertMessage = i18n.regenerate_success_alert.replace('[post_title]', response.data.title);
                    alert(alertMessage);
                } else { alert('Error: ' + response.data.message); }
            },
            error: function() { alert(i18n.error); },
            complete: function() {
                spinner.css('visibility', 'hidden');
                if (link.is('a')) { link.show(); } else { link.prop('disabled', false); }
            }
        });
    });

    /**
     * Handler untuk Tombol Clear Log di Tab Logs
     */
    $('#aamr-pro-clear-logs-button').on('click', function() {
        if (!confirm(i18n.confirm_clear_logs)) return;
        const button = $(this);
        const spinner = button.next('.spinner');
        button.prop('disabled', true);
        spinner.css('visibility', 'visible');
        $.ajax({
            url: aamr_pro_ajax.ajax_url, type: 'POST',
            data: { action: 'aamr_pro_clear_logs', _ajax_nonce: nonce },
            success: function(response) {
                if (response.success) {
                    $('#aamr-pro-logs-table-body').html('<tr><td colspan="5">' + i18n.logs_cleared + '</td></tr>');
                    alert(i18n.logs_cleared);
                } else { alert(i18n.logs_clear_failed); }
            },
            error: function() { alert(i18n.error); },
            complete: function() { button.prop('disabled', false); spinner.css('visibility', 'hidden'); }
        });
    });

    /**
     * Handler untuk Tombol Tes Fungsi Cron di Tab Automasi
     */
    $('#aamr-pro-test-cron-button').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        const button = $(this);
        const spinner = button.next('.spinner');
        button.prop('disabled', true);
        spinner.css('visibility', 'visible');
        $.ajax({
            url: aamr_pro_ajax.ajax_url, type: 'POST',
            data: { action: 'aamr_pro_test_cron', _ajax_nonce: nonce, },
            success: function(response) {
                if(response.success) { alert(response.data.message); } 
                else { alert('Error: ' + response.data.message); }
            },
            error: function() { alert(i18n.error); },
            complete: function() { button.prop('disabled', false); spinner.css('visibility', 'hidden'); }
        });
    });
});