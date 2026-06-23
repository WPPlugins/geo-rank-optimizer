/**
 * GEO Rank Optimizer - Admin JavaScript
 *
 * @package GeoOptimizer
 * @subpackage Assets
 */

(function($) {
    'use strict';

    /**
     * Main admin object
     */
    const GeoIaWpAdmin = {

        /**
         * Initialize
         */
        init: function() {
            this.bindEvents();
            this.loadDashboardData();
            this.loadMetaboxData();
        },

        /**
         * Bind events
         */
        bindEvents: function() {
            // Post analysis
            $(document).on('click', '.georankopt-analyze-btn', this.analyzePost.bind(this));

            // Post selection in diagnostics
            $(document).on('change', '#georankopt-post-select', this.onPostSelect.bind(this));

            // Generate file
            $(document).on('click', '.georankopt-generate-file-btn', this.generateFile.bind(this));

            // Delete file
            $(document).on('click', '.georankopt-delete-file-btn', this.deleteFile.bind(this));

            // Save settings
            $(document).on('click', '#georankopt-save-config', this.saveConfig.bind(this));

            // Refresh dashboard
            $(document).on('click', '#georankopt-refresh-dashboard', this.loadDashboardData.bind(this));

            // Analyze all
            $(document).on('click', '#georankopt-analyze-all', this.analyzeAllPosts.bind(this));

            // Update robots.txt
            $(document).on('click', '.georankopt-update-robots', this.updateRobots.bind(this));

            // Save bot rules
            $(document).on('click', '.geo-save-bot-rules', this.saveBotRules.bind(this));

            // Toggle bot control table
            $(document).on('click', '.geo-bot-customize-toggle', function() {
                const $wrap = $(this).closest('.geo-bot-control-table');
                $wrap.find('.geo-bot-summary').toggle();
                $wrap.find('.geo-bot-table-full').toggle();
            });
        },

        /**
         * Analyze post
         */
        analyzePost: function(e) {
            e.preventDefault();

            const $btn = $(e.target).closest('.georankopt-analyze-btn');
            const postId = $btn.data('post-id') || $('input[name="post_ID"]').val() || $('#georankopt-post-select').val();

            if (!postId) {
                alert('Please select a post to analyze');
                return;
            }

            const isMetabox = $btn.closest('#geo-metabox-root').length > 0;

            if (isMetabox) {
                $('#geo-mb-score-wrap').hide();
                $('#geo-mb-categories').hide();
                $('#geo-mb-error').hide();
                $('#geo-mb-loading').show();
                $btn.prop('disabled', true);
            } else {
                $btn.prop('disabled', true);
                $btn.data('original-html', $btn.html());
                $btn.html('<span class="dashicons dashicons-update geo-spin"></span> Analisando...');
                $('#georankopt-analysis').hide();
                $('#georankopt-error').hide();
                $('#georankopt-loading').show();
            }

            $.ajax({
                url: georankoptAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'georankopt_analyze_post',
                    post_id: postId,
                    nonce: georankoptAdmin.nonce
                },
                success: (response) => {
                    if (response.success && response.data) {
                        if (isMetabox) {
                            this.updateMetabox(response.data);
                        } else {
                            $('#georankopt-loading').hide();
                            $('#georankopt-error').hide();
                            if (typeof window.geoDiagDisplayAnalysis === 'function') {
                                window.geoDiagDisplayAnalysis(response.data);
                                const postId = $('#georankopt-post-select').val();
                                $('#georankopt-reanalyze').data('post-id', postId);
                                $('#georankopt-analysis').show();
                                jQuery('html,body').animate({ scrollTop: jQuery('#georankopt-analysis').offset().top - 40 }, 300);
                            } else {
                                // Fallback: reload para garantir exibição
                                location.reload();
                            }
                        }
                    } else {
                        const message = response.data && response.data.message ? response.data.message : 'Error analyzing post';
                        if (isMetabox) {
                            $('#geo-mb-loading').hide();
                            $('#geo-mb-error .geo-mb-error-msg').text(message);
                            $('#geo-mb-error').show();
                            $('#geo-mb-score-wrap').show();
                        } else {
                            $('#georankopt-loading').hide();
                            alert(message);
                        }
                    }
                },
                error: () => {
                    if (isMetabox) {
                        $('#geo-mb-loading').hide();
                        $('#geo-mb-error .geo-mb-error-msg').text('Error processing request');
                        $('#geo-mb-error').show();
                        $('#geo-mb-score-wrap').show();
                    } else {
                        alert('Error processing request');
                    }
                },
                complete: () => {
                    $btn.prop('disabled', false);
                    if (!isMetabox) {
                        $('#georankopt-loading').hide();
                        const origHtml = $btn.data('original-html');
                        if (origHtml) $btn.html(origHtml);
                    }
                }
            });
        },

        /**
         * Update robots.txt - ROBUST VERSION
         */
        updateRobots: function(e) {
            e.preventDefault();

            const $btn = $(e.target).closest('.georankopt-update-robots');
            const originalHtml = $btn.html();

            // Validation: check if nonce exists
            if (!georankoptAdmin || !georankoptAdmin.nonce) {
                alert('Error: Nonce not found. Please reload the page.');
                console.error('georankoptAdmin.nonce not defined', georankoptAdmin);
                return;
            }

            // Disable button and show feedback
            $btn.prop('disabled', true).html(
                '<span class="dashicons dashicons-update" style="animation: spin 1s linear infinite;"></span> Updating...'
            );

            // Prepare data
            const ajaxData = {
                action: 'georankopt_update_robots',
                nonce: georankoptAdmin.nonce
            };

            console.log('Sending AJAX to update robots.txt:', ajaxData);

            $.ajax({
                url: georankoptAdmin.ajaxUrl || '/wp-admin/admin-ajax.php',
                type: 'POST',
                dataType: 'json',
                data: ajaxData,
                timeout: 60000,
                success: (response) => {
                    console.log('AJAX response received:', response);

                    if (response.success) {
                        // Success
                        const message = response.data && response.data.message 
                            ? response.data.message 
                            : 'robots.txt file updated successfully!';
                        
                        alert(message);
                        
                        // Update visual status if exists
                        const $statusBadge = $btn.closest('.option-actions').find('.status-badge');
                        if ($statusBadge.length > 0) {
                            $statusBadge
                                .removeClass('status-pending')
                                .addClass('status-success')
                                .html('<span class="dashicons dashicons-yes"></span> Configured');
                        }
                        
                        // Reload after 1 second
                        setTimeout(() => location.reload(), 1000);
                    } else {
                        // API error
                        const message = response.data && response.data.message 
                            ? response.data.message 
                            : 'Error updating robots.txt';
                        alert('Error: ' + message);
                        console.error('AJAX Error:', response);
                    }
                },
                error: (xhr, status, error) => {
                    // Connection error
                    console.error('AJAX Error:', {
                        status: status,
                        error: error,
                        response: xhr.responseText,
                        statusCode: xhr.status
                    });
                    
                    let errorMsg = 'Error processing request';
                    if (status === 'timeout') {
                        errorMsg = 'Request timed out. The server may be busy. Please try again in a few seconds.';
                    } else if (xhr.status === 0) {
                        errorMsg = 'Connection error. Check your internet.';
                    } else if (xhr.status === 403) {
                        errorMsg = 'Access denied. You do not have permission.';
                    } else if (xhr.status === 404) {
                        errorMsg = 'Admin AJAX not found.';
                    }
                    
                    alert(errorMsg);
                },
                complete: () => {
                    // Restore button
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        },

        saveBotRules: function(e) {
            e.preventDefault();
            const $btn      = $(e.target).closest('.geo-save-bot-rules');
            const $feedback = $btn.siblings('.geo-bot-rules-feedback');
            const origHtml  = $btn.html();

            // Collect radio values
            const rules = {};
            $('input[name^="georankopt_bot_rules"]').each(function() {
                if ($(this).is(':checked')) {
                    const agent = $(this).attr('name').replace('geo_bot_rules[', '').replace(']', '');
                    rules[agent] = $(this).val();
                }
            });

            $btn.prop('disabled', true).html('<span class="dashicons dashicons-update geo-spin"></span>');

            $.post(georankoptAdmin.ajaxUrl, {
                action:    'georankopt_save_bot_rules',
                nonce:     georankoptAdmin.nonce,
                bot_rules: rules,
            }, function(res) {
                if (res.success) {
                    $feedback.text(res.data.message).css('color','#2e7d32').show();
                } else {
                    $feedback.text(res.data.message || 'Error').css('color','#c62828').show();
                }
                setTimeout(() => $feedback.fadeOut(), 3000);
            }).always(function() {
                $btn.prop('disabled', false).html(origHtml);
            });
        },

        /**
         * Generate file
         */
        generateFile: function(e) {
            e.preventDefault();

            const $btn = $(e.target).closest('.georankopt-generate-file-btn');
            const fileType = $btn.data('file-type');

            if (!fileType) {
                alert('File type not specified');
                return;
            }

            const originalText = $btn.text();
            $btn.prop('disabled', true).text('Generating...');

            $.ajax({
                url: georankoptAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'georankopt_generate_file',
                    file_type: fileType,
                    nonce: georankoptAdmin.nonce
                },
                success: (response) => {
                    if (response.success) {
                        alert('File generated successfully!');
                        location.reload();
                    } else {
                        alert(response.data && response.data.message ? response.data.message : 'Error generating file');
                    }
                },
                error: () => {
                    alert('Error processing request');
                },
                complete: () => {
                    $btn.prop('disabled', false).text(originalText);
                }
            });
        },

        /**
         * Delete file
         */
        deleteFile: function(e) {
            e.preventDefault();

            const $btn = $(e.target).closest('.georankopt-delete-file-btn');
            const fileType = $btn.data('file-type');

            if (!fileType) {
                alert('File type not specified');
                return;
            }

            if (!confirm('Are you sure you want to delete this file?')) {
                return;
            }

            const originalText = $btn.text();
            $btn.prop('disabled', true).text('Deleting...');

            $.ajax({
                url: georankoptAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'georankopt_delete_file',
                    file_type: fileType,
                    nonce: georankoptAdmin.nonce
                },
                success: (response) => {
                    if (response.success) {
                        alert('File deleted successfully!');
                        location.reload();
                    } else {
                        alert(response.data && response.data.message ? response.data.message : 'Error deleting file');
                    }
                },
                error: () => {
                    alert('Error processing request');
                },
                complete: () => {
                    $btn.prop('disabled', false).text(originalText);
                }
            });
        },

        /**
         * Save settings
         */
        saveConfig: function(e) {
            e.preventDefault();

            const $btn = $('#georankopt-save-config');
            const originalHtml = $btn.html();

            // Feedback: spinner + texto "Salvando..."
            $btn.prop('disabled', true).html(
                '<span class="dashicons dashicons-update geo-spin"></span> ' +
                (georankoptAdmin.i18n.saving || 'Saving...')
            );

            const formData = {
                action: 'georankopt_save_config',
                nonce: georankoptAdmin.nonce,
                schema_enabled: $('input[name="georankopt_enable_schema_markup"]').is(':checked') ? 1 : 0,
                og_enabled:     $('input[name="georankopt_enable_open_graph"]').is(':checked') ? 1 : 0,
            };

            $.ajax({
                url: georankoptAdmin.ajaxUrl,
                type: 'POST',
                data: formData,
                success: (response) => {
                    if (response.success) {
                        // Feedback: check verde antes de recarregar
                        $btn.html('<span class="dashicons dashicons-yes-alt"></span> ' + (georankoptAdmin.i18n.saved || 'Saved!'));
                        setTimeout(() => window.location.reload(), 800);
                    } else {
                        alert(response.data && response.data.message ? response.data.message : 'Error saving settings');
                        $btn.prop('disabled', false).html(originalHtml);
                    }
                },
                error: () => {
                    alert('Error processing request');
                    $btn.prop('disabled', false).html(originalHtml);
                }
            });
        },

        /**
         * Load dashboard data
         */
        loadDashboardData: function() {
            $.ajax({
                url: georankoptAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'georankopt_get_dashboard_data',
                    nonce: georankoptAdmin.nonce
                },
                success: (response) => {
                    if (response.success && response.data) {
                        this.displayDashboardData(response.data);
                    }
                }
            });
        },

        /**
         * Display dashboard data
         */
        displayDashboardData: function(data) {
            // Implement data display
        },

        /**
         * Load metabox data
         */
        loadMetaboxData: function() {
            const $metabox = $('#georankopt-score');
            if ($metabox.length === 0) return;

            const postId = $('input[name="post_ID"]').val();
            if (!postId) return;

            $.ajax({
                url: georankoptAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'georankopt_get_post_score',
                    post_id: postId,
                    nonce: georankoptAdmin.nonce
                },
                success: (response) => {
                    if (response.success && response.data) {
                        this.updateMetabox($metabox, response.data);
                    }
                }
            });
        },

        /**
         * Update metabox
         */
        updateMetabox: function(data) {
            const score = data.overall_score || 0;
            const scoreColor = score >= 80 ? '#4caf50' : (score >= 50 ? '#ff9800' : '#f44336');
            const scoreBg    = score >= 80 ? 'rgba(76,175,80,0.10)' : (score >= 50 ? 'rgba(255,152,0,0.10)' : 'rgba(244,67,54,0.10)');
            const status     = score >= 80
                ? (georankoptAdmin.i18n.score_excellent || 'Excellent')
                : (score >= 50
                    ? (georankoptAdmin.i18n.score_good || 'Good')
                    : (georankoptAdmin.i18n.score_needs_improvement || 'Needs Improvement'));

            const groupMap = georankoptAdmin.i18n.group_labels || {};

            // Score row — data em linha separada
            const lastDate = data.last_analysis ? '<br><span class="geo-mb-date" style="display:block;margin-top:4px;margin-bottom:10px;">' + data.last_analysis + '</span>' : '';
            $('#geo-mb-score-wrap').html(
                '<div class="geo-mb-score-row" style="background:' + scoreBg + ';">' +
                    '<span class="geo-mb-score-text">Score: <strong>' + score + '/100</strong> — ' + status + '</span>' +
                    lastDate +
                '</div>'
            ).show();

            // Agrupar por prefixo com labels traduzidos
            const groups = {};
            if (data.criteria_scores) {
                $.each(data.criteria_scores, function(key, val) {
                    const prefix = key.split('_')[0].toLowerCase();
                    const name   = groupMap[prefix] || (prefix.charAt(0).toUpperCase() + prefix.slice(1));
                    if (!groups[name]) groups[name] = { total: 0, count: 0 };
                    groups[name].total += parseInt(val) || 0;
                    groups[name].count++;
                });
            }

            let catsHtml = '';
            $.each(groups, function(name, g) {
                const avg = g.count > 0 ? Math.round(g.total / g.count) : 0;
                const bc  = avg >= 80 ? '#4caf50' : (avg >= 50 ? '#ff9800' : '#f44336');
                catsHtml +=
                    '<div class="geo-mb-cat-item" style="display:flex!important;align-items:center;gap:8px;margin-bottom:6px;flex-wrap:nowrap;">' +
                        '<span class="geo-mb-cat-name" style="flex:0 0 auto;font-size:11px;white-space:nowrap;">' + name + '</span>' +
                        '<span class="geo-mb-cat-score" style="flex:0 0 auto;font-size:11px;font-weight:600;white-space:nowrap;color:' + bc + ';">' + avg + '%</span>' +
                        '<div class="geo-mb-bar-wrap" style="flex:1 1 auto;min-width:0;height:5px;background:#e0e0e0;border-radius:3px;overflow:hidden;"><div class="geo-mb-bar" style="width:' + avg + '%;background:' + bc + ';height:100%;border-radius:3px;transition:width 0.5s ease;"></div></div>' +
                    '</div>';
            });

            let $cats = $('#geo-mb-categories');
            if ($cats.length === 0) {
                $('#geo-mb-score-wrap').after('<div class="geo-mb-categories" id="geo-mb-categories"></div>');
                $cats = $('#geo-mb-categories');
            }
            $cats.html(catsHtml).show();

            // Botão
            const $btn = $('#geo-mb-analyze');
            $btn.html('<span class="dashicons dashicons-update" style="font-size:14px;width:14px;height:14px;"></span> ' + (georankoptAdmin.i18n.analyze_again || 'Analyze Again'));
            $btn.attr('style', 'display:flex!important;width:100%;box-sizing:border-box;align-items:center;justify-content:center;gap:5px;padding:7px 12px;background:#fff!important;border:1px solid #f7194e!important;border-radius:10px!important;color:#f7194e!important;font-size:13px!important;font-weight:500!important;cursor:pointer;text-decoration:none!important;line-height:1.4!important;height:auto!important;');

            // Mostrar "Ver Relatório Completo" se não existir
            if ($('.geo-mb-btn-yoast--outline').length === 0 && georankoptAdmin.diagUrl) {
                var diagPostId = $('input[name="post_ID"]').val() || $('#geo-mb-analyze').data('post-id') || '';
                var fullDiagUrl = georankoptAdmin.diagUrl + (diagPostId ? '&post_id=' + diagPostId : '');
                $('.geo-mb-actions').append(
                    '<a href="' + fullDiagUrl + '" target="_blank" rel="noopener noreferrer" class="geo-mb-btn-yoast geo-mb-btn-yoast--outline" ' +
                    'style="display:flex!important;width:100%;box-sizing:border-box;align-items:center;justify-content:center;gap:5px;padding:7px 12px;background:transparent!important;border:1px solid #f7194e!important;border-radius:10px!important;color:#f7194e!important;font-size:13px!important;font-weight:500!important;cursor:pointer;text-decoration:none!important;line-height:1.4!important;height:auto!important;">' +
                    (georankoptAdmin.i18n.see_full_report || 'See Full Report') + '</a>'
                );
            }

            $('#geo-mb-loading').hide();
            $('#geo-mb-error').hide();
        },

        /**
         * Display analysis
         */
        displayAnalysis: function(data) {
            // Implement analysis display
        },

        /**
         * Select post in diagnostics
         */
        onPostSelect: function(e) {
            const postId = $(e.target).val();
            if (postId) {
                this.analyzePost.call(this, { target: $('[data-post-id="' + postId + '"]') });
            }
        },

        /**
         * Analyze all posts
         */
        analyzeAllPosts: function(e) {
            e.preventDefault();

            const $btn = $('#georankopt-analyze-all');
            const originalText = $btn.text();
            $btn.prop('disabled', true).text('Analyzing...');

            $.ajax({
                url: georankoptAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'georankopt_analyze_all',
                    nonce: georankoptAdmin.nonce
                },
                success: (response) => {
                    if (response.success) {
                        alert('All posts analysis complete!');
                        location.reload();
                    } else {
                        alert(response.data && response.data.message ? response.data.message : 'Error analyzing posts');
                    }
                },
                error: () => {
                    alert('Error processing request');
                },
                complete: () => {
                    $btn.prop('disabled', false).text(originalText);
                }
            });
        }
    };

    /**
     * Initialize when document is ready
     */
    $(document).ready(function() {
        GeoIaWpAdmin.init();
    });

})(jQuery);
