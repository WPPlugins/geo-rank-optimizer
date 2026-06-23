/**
 * GEO Rank Optimizer — diagnostico admin script.
 *
 * Data provided by wp_localize_script() under the global "georankoptDiagnostico".
 * Translatable strings use wp.i18n loaded via wp_set_script_translations().
 *
 * @package GeoRankOpt
 */
( function() {
    'use strict';

    var __ = ( window.wp && window.wp.i18n && window.wp.i18n.__ ) || function( s ) { return s; };

    // ─── Block #1 ───

(function($) {
    $(document).ready(function() {
        // Filtrar posts por status
        $('#georankopt-status-filter').on('change', function() {
            const filterValue = $(this).val();
            const $select = $('#georankopt-post-select');

            $select.find('option').each(function() {
                const $option = $(this);
                const status = $option.data('status');
                if (!filterValue || !status) {
                    $option.css('display', '');
                } else if (filterValue === status) {
                    $option.css('display', '');
                } else {
                    $option.css('display', 'none');
                }
            });

            const selectedOption = $select.find('option:selected');
            if (selectedOption.css('display') === 'none') {
                $select.val('');
                $('#georankopt-analysis').hide();
                $('#georankopt-error').hide();
                $('#georankopt-loading').hide();
            }
        });
        
        // Carregar análise ao selecionar post
        $('#georankopt-post-select').on('change', function() {
            const postId = $(this).val();
            // Remover banner de resultado do Pro ao trocar de post
            $('#geo-boost-applied-banner').remove();
            if (!postId) {
                $('#georankopt-analysis').hide();
                return;
            }
            // Atualizar link de edição
            const editUrl    = $(this).find('option:selected').data('edit') || '#';
            const viewUrl    = $(this).find('option:selected').data('url') || '#';
            const proApplied = $(this).find('option:selected').data('pro-applied') || '';
            $('#geo-btn-edit-post').attr('href', editUrl);
            $('#geo-action-edit-post').attr('href', editUrl);
            $('#geo-action-view-post').attr('href', viewUrl);

            loadAnalysis(postId);
        });
        
        function loadAnalysis(postId) {
            $('#georankopt-loading').show();
            $('#georankopt-analysis').hide();
            $('#georankopt-error').hide();
            
            $.ajax({
                url: georankoptAdmin.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'georankopt_get_post_analysis',
                    post_id: postId,
                    nonce: georankoptAdmin.nonce
                },
                success: function(response) {
                    $('#georankopt-loading').hide();
                    
                    if (response.success && response.data) {
                        displayAnalysis(response.data);
                        $('#georankopt-analysis').show();
                        $('#georankopt-reanalyze').data('post-id', postId);
                    } else {
                        showError(response.data?.message || 'Error loading analysis', response.data?.code || '');
                    }
                },
                error: function() {
                    $('#georankopt-loading').hide();
                    showError('Error processing request');
                }
            });
        }
        
        function formatProDate(dateStr) {
            if (!dateStr) return '';
            var d = new Date(dateStr.replace(' ', 'T'));
            if (isNaN(d)) return '';
            var dd = String(d.getDate()).padStart(2, '0');
            var mm = String(d.getMonth() + 1).padStart(2, '0');
            var yy = String(d.getFullYear()).slice(-2);
            if (georankoptAdmin.i18n.date_format === 'mm/dd/yy') {
                return mm + '/' + dd + '/' + yy;
            }
            return dd + '/' + mm + '/' + yy;
        }

        function displayAnalysis(data) {
            // Atualizar score geral
            $('#analysis-score').text(data.overall_score || 0);

            // Declarar todas as variáveis primeiro
            const editUrl    = $('#georankopt-post-select').find('option:selected').data('edit') || '#';
            const viewUrl    = $('#georankopt-post-select').find('option:selected').data('url') || '#';
            const proApplied = $('#georankopt-post-select').find('option:selected').data('pro-applied') || '';
            const postId     = $('#georankopt-post-select').val();

            // Montar status — "Bom — 🚀 Otimizado pelo GEO Rank Optimizer Pro em 28/02/26"
            var statusText = getScoreStatus(data.overall_score);
            if (proApplied) {
                var proDate = formatProDate(proApplied);
                var proLabel = proDate
                    ? ' — 🚀 ' + georankoptAdmin.i18n.optimized_by_pro + ' ' + proDate
                    : ' — 🚀 ' + georankoptAdmin.i18n.optimized_by_pro;
                statusText += '<span style="font-size:12px;font-weight:400;color:#f7194e;">' + proLabel + '</span>';
            }
            const status = statusText;

            $('#analysis-status').html(
                status +
                '<div class="geo-diag-action-btns">' +
                '<a href="#recomendacoes" class="geo-diag-btn geo-diag-btn--outline ver-recomendacoes-link">' +
                '<span class="dashicons dashicons-list-view"></span>' +
                '' + __('See Recommendations', 'geo-rank-optimizer') + '' +
                '</a>' +
                '<a href="' + editUrl + '" class="geo-diag-btn geo-diag-btn--outline geo-edit-post-link" target="_blank" rel="noopener">' +
                '<span class="dashicons dashicons-edit"></span>' +
                '' + __('Edit Post', 'geo-rank-optimizer') + '' +
                '</a>' +
                '<a href="' + viewUrl + '" class="geo-diag-btn geo-diag-btn--outline" target="_blank" rel="noopener">' +
                '<span class="dashicons dashicons-visibility"></span>' +
                '' + __('View Post', 'geo-rank-optimizer') + '' +
                '</a>' +
                '<button type="button" class="geo-diag-btn geo-diag-btn--outline georankopt-analyze-btn" data-post-id="' + postId + '">' +
                '<span class="dashicons dashicons-update"></span>' +
                '' + __('Analyze Again', 'geo-rank-optimizer') + '' +
                '</button>' +
                '</div>'
            );
            $('.ver-recomendacoes-link').show();
            
            // Atualizar cor do circulo
            const color = getScoreColor(data.overall_score);
            $('.score-circle').css('border-color', color);
            
            // Preencher pontuacoes dos criterios
            if (data.criteria_scores) {
                Object.keys(data.criteria_scores).forEach(function(key) {
                    const score = data.criteria_scores[key];
                    const $element = $('[data-key="' + key + '"]');
                    if ($element.length > 0) {
                        $element.text(score + '%');
                    }
                });
            }
            
            // Processar recomendacoes
            processRecommendations(data.recommendations || {});
        }
        
        function processRecommendations(recommendations) {
            // Limpar listas
            $('#critical-list, #important-list, #suggestion-list').empty();
            
            // Arrays de recomendações por severidade
            const critical = recommendations.critical || [];
            const important = recommendations.important || [];
            const suggestion = recommendations.suggestion || [];
            
            // Ordenar por impacto (maior primeiro)
            critical.sort((a, b) => (b.impact || 0) - (a.impact || 0));
            important.sort((a, b) => (b.impact || 0) - (a.impact || 0));
            suggestion.sort((a, b) => (b.impact || 0) - (a.impact || 0));
            
            // Processar críticas
            critical.forEach(function(item) {
                const html = createRecommendationItem(item);
                $('#critical-list').append(html);
            });
            
            // Processar importantes
            important.forEach(function(item) {
                const html = createRecommendationItem(item);
                $('#important-list').append(html);
            });
            
            // Processar sugestões
            suggestion.forEach(function(item) {
                const html = createRecommendationItem(item);
                $('#suggestion-list').append(html);
            });
            
            // Atualizar contadores
            $('#critical-count, #count-critical').text(critical.length);
            $('#important-count, #count-important').text(important.length);
            $('#suggestion-count, #count-suggestion').text(suggestion.length);
            
            // Mostrar mensagem se coluna vazia
            if (critical.length === 0) {
                $('#critical-list').html('<li class="empty-column-message">No critical recommendations</li>');
            }
            if (important.length === 0) {
                $('#important-list').html('<li class="empty-column-message">No important recommendations</li>');
            }
            if (suggestion.length === 0) {
                $('#suggestion-list').html('<li class="empty-column-message">No suggestions</li>');
            }
        }
        
        function createRecommendationItem(issue) {
            const description = issue.description || '';
            const impact = issue.impact || 0;
            
            let html = '<li>';
            html += '<div class="recommendation-item">';
            html += '<span class="recommendation-title">' + escapeHtml(issue.message) + '</span>';
            
            if (description) {
                html += '<span class="recommendation-description">' + escapeHtml(description) + '</span>';
            }
            
            // pontos removidos da exibição
            
            html += '</div>';
            html += '</li>';
            
            return html;
        }
        
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        // Filtros de visualização
        $('#filter-critical').on('change', function() {
            $('#critical-column').toggleClass('hidden', !this.checked);
        });
        
        $('#filter-important').on('change', function() {
            $('#important-column').toggleClass('hidden', !this.checked);
        });
        
        $('#filter-suggestion').on('change', function() {
            $('#suggestion-column').toggleClass('hidden', !this.checked);
        });
        
        function getScoreStatus(score) {
            var i18n = (typeof georankoptAdmin !== 'undefined' && georankoptAdmin.i18n) ? georankoptAdmin.i18n : {};
            if (score >= 80) return i18n.score_excellent        || '' + __('Excellent', 'geo-rank-optimizer') + '';
            if (score >= 50) return i18n.score_good             || '' + __('Good', 'geo-rank-optimizer') + '';
            if (score >= 40) return i18n.score_needs_improvement|| '' + __('Needs Improvement', 'geo-rank-optimizer') + '';
            return              i18n.score_critical             || '' + __('Critical', 'geo-rank-optimizer') + '';
        }
        
        function getScoreColor(score) {
            if (score >= 80) return '#27ae60';
            if (score >= 50) return '#f39c12';
            if (score >= 40) return '#e67e22';
            return '#e74c3c';
        }
        
        function showError(message, code) {
            $('#georankopt-analysis').hide();
            $('#georankopt-loading').hide();
            $('#georankopt-error .error-message').text(message);
            var noAnalysis = code === 'no_analysis';
            $('#geo-error-analyze-btn-wrap').toggle(noAnalysis);
            if (noAnalysis) {
                var postId = $('#georankopt-post-select').val();
                $('#geo-error-analyze-btn').data('post-id', postId);
            }
            $('#georankopt-error').show();
        }

        // Pre-selecionar post da URL se presente
        var urlParams = new URLSearchParams(window.location.search);
        var preselectedPostId = urlParams.get('post_id');
        if (preselectedPostId) {
            var $select = $('#georankopt-post-select');
            if ($select.find('option[value="' + preselectedPostId + '"]').length) {
                $select.val(preselectedPostId).trigger('change');
            }
        }

        // Expor funções ao escopo global para uso pelo admin.js
        window.geoDiagDisplayAnalysis = displayAnalysis;
        window.geoDiagLoadAnalysis    = loadAnalysis;
    });
})(jQuery);


} )();
