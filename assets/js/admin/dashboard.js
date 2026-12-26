/**
 * GEO Rank Optimizer — dashboard admin script.
 *
 * Data provided by wp_localize_script() under the global "georankoptDashboard".
 * Translatable strings use wp.i18n loaded via wp_set_script_translations().
 *
 * @package GeoRankOpt
 */
( function() {
    'use strict';

    var __ = ( window.wp && window.wp.i18n && window.wp.i18n.__ ) || function( s ) { return s; };

    // ─── Block #1 ───

// Dados pré-carregados pelo PHP — sem espera de AJAX na primeira carga
const geoDashboardData    = georankoptDashboard.stats;
const geoDashboardWooData = georankoptDashboard.wooStats;

    // ─── Block #2 ───

jQuery(document).ready(function($) {

    // ── Visibilidade para Agentes ─────────────────────────────────────────
    // Score com a vírgula ou o ponto do idioma do painel (51,8 em português).
    function geoFmtScore(v) {
        var num = Number(v);
        if (!isFinite(num)) { return v; }
        try { return num.toLocaleString(document.documentElement.lang || undefined, { maximumFractionDigits: 1 }); }
        catch (e) { return String(num); }
    }

    $('#geo-refresh-visibility').on('click', function () {
        const $btn  = $(this);
        const $body = $('#geo-visibility-body');
        $btn.prop('disabled', true);
        $btn.find('.dashicons').addClass('geo-spin');
        $body.css('opacity', '0.5');

        $.post(georankoptAdmin.ajaxUrl, {
            action: 'georankopt_refresh_site_visibility',
            nonce:  georankoptAdmin.nonce,
        }, function (res) {
            if ( res.success ) {
                location.reload();
            }
        }).always(function () {
            $btn.prop('disabled', false);
            $btn.find('.dashicons').removeClass('geo-spin');
            $body.css('opacity', '1');
        });
    });

    // Renderizar dashboard com dados pré-carregados (sem AJAX)
    (function() {
        const stats = geoDashboardData;
        $('[data-stat="total_posts"]').text(stats.total_posts);
        $('[data-stat="analyzed"]').text(stats.analyzed);
        $('[data-stat="not_analyzed"]').text(stats.not_analyzed);
        $('[data-stat="avg_score"]').text(geoFmtScore(stats.avg_score));
        $('[data-stat="excellent"]').text(stats.excellent);
        $('[data-stat="good"]').text(stats.good);
        $('[data-stat="needs_improvement"]').text(stats.needs_improvement);

        $('#geo-chart-loading').hide();
        $('#georankopt-distribution-chart').css('opacity', '1');
        updateDistributionChart(stats);

        if (stats.score_history && stats.score_history.labels.length >= 1) {
            renderHistoryChart(stats.score_history);
        } else {
            $('#geo-history-loading').html(
                '<p style="color:var(--md-on-surface-light);font-size:12px;text-align:center;">' +
                '' + __('Analyzing more posts to build the history.', 'geo-rank-optimizer') + '' +
                '</p>'
            );
        }
        renderUrgentPosts(stats.urgent_posts || []);
        renderTopPosts(stats.top_posts || []);
    })();

    function updateDistributionChart(data) {
        const ctx = document.getElementById('georankopt-distribution-chart');
        if (!ctx) return;

        const existingChart = Chart.getChart(ctx);
        if (existingChart) existingChart.destroy();

        const total = (data.excellent||0) + (data.good||0) + (data.needs_improvement||0);

        // Plugin inline para mostrar % no centro do gráfico
        const centerTextPlugin = {
            id: 'centerText',
            afterDraw(chart) {
                if (chart.config.type !== 'doughnut') return;
                const { ctx, chartArea: { left, right, top, bottom } } = chart;
                const cx = (left + right) / 2;
                const cy = (top + bottom) / 2;
                const pctNeeds = total > 0 ? Math.round((data.needs_improvement||0) / total * 100) : 0;
                ctx.save();
                ctx.font = 'bold 22px Roboto, sans-serif';
                ctx.fillStyle = '#f44336';
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                ctx.fillText(pctNeeds + '%', cx, cy - 10);
                ctx.font = '11px Roboto, sans-serif';
                ctx.fillStyle = '#9ca3af';
                ctx.fillText('' + __('Needs Improvement', 'geo-rank-optimizer') + '', cx, cy + 12);
                ctx.restore();
            }
        };

        new Chart(ctx, {
            type: 'doughnut',
            plugins: [centerTextPlugin],
            data: {
                labels: [
                    '' + __('Excellent', 'geo-rank-optimizer') + '',
                    '' + __('Good', 'geo-rank-optimizer') + '',
                    '' + __('Needs Improvement', 'geo-rank-optimizer') + ''
                ],
                datasets: [{
                    data: [data.excellent || 0, data.good || 0, data.needs_improvement || 0],
                    backgroundColor: ['#4caf50', '#ff9800', '#f44336'],
                    hoverBackgroundColor: ['#388e3c', '#e65100', '#c62828'],
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    hoverBorderWidth: 3,
                    borderRadius: 4,
                    spacing: 2,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 16,
                            boxWidth: 10,
                            boxHeight: 10,
                            borderRadius: 5,
                            usePointStyle: true,
                            pointStyle: 'circle',
                            font: { family: 'Roboto', size: 12 },
                            color: '#666666',
                            generateLabels(chart) {
                                const ds = chart.data.datasets[0];
                                return chart.data.labels.map((label, i) => {
                                    const val = ds.data[i] || 0;
                                    const pct = total > 0 ? Math.round(val / total * 100) : 0;
                                    return {
                                        text: `${label}: ${pct}%`,
                                        fillStyle: ds.backgroundColor[i],
                                        strokeStyle: ds.backgroundColor[i],
                                        pointStyle: 'circle',
                                        index: i,
                                    };
                                });
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(ctx) {
                                const pct = total > 0 ? Math.round(ctx.parsed / total * 100) : 0;
                                return ` ${ctx.label}: ${ctx.parsed} (${pct}%)`;
                            }
                        },
                        backgroundColor: 'rgba(33,33,33,0.92)',
                        titleFont: { family: 'Roboto', size: 12 },
                        bodyFont: { family: 'Roboto', size: 12 },
                        padding: 10,
                        cornerRadius: 8,
                    }
                },
                animation: {
                    animateRotate: true,
                    duration: 600,
                    easing: 'easeOutQuart',
                }
            }
        });
    }

    function renderHistoryChart(history) {
        $('#geo-history-loading').hide();
        const canvas = document.getElementById('geo-history-chart');
        if (!canvas) return;
        $(canvas).css('opacity', '1');

        const existing = Chart.getChart(canvas);
        if (existing) existing.destroy();

        // Linha de referência: score médio geral
        const avg = history.values.reduce((a,b) => a+b, 0) / history.values.length;

        new Chart(canvas, {
            type: 'line',
            data: {
                labels: history.labels,
                datasets: [{
                    label: '' + __('Average Score', 'geo-rank-optimizer') + '',
                    data: history.values,
                    borderColor: '#f7194e',
                    backgroundColor: 'rgba(247,25,78,0.07)',
                    borderWidth: 2.5,
                    pointBackgroundColor: '#f7194e',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    fill: true,
                    tension: 0.35,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        min: 0,
                        max: 100,
                        grid: { color: 'rgba(0,0,0,0.05)', drawBorder: false },
                        ticks: {
                            font: { family: 'Roboto', size: 11 },
                            color: '#9e9e9e',
                            stepSize: 20,
                        },
                        border: { display: false },
                    },
                    x: {
                        grid: { display: false },
                        ticks: { font: { family: 'Roboto', size: 11 }, color: '#9e9e9e' },
                        border: { display: false },
                    }
                },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: ctx => ` Score: ${ctx.parsed.y}`
                        },
                        backgroundColor: 'rgba(33,33,33,0.92)',
                        bodyFont: { family: 'Roboto', size: 12 },
                        padding: 10,
                        cornerRadius: 8,
                    },
                    annotation: undefined,
                },
                animation: { duration: 700, easing: 'easeOutQuart' },
            }
        });
    }

    function renderUrgentPosts(posts) {
        const $body = $('#geo-urgent-body');
        if (!posts || posts.length === 0) {
            $body.html(
                '<div class="geo-urgent-empty">' +
                '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" style="margin-bottom:8px;opacity:.4;">' +
                '<path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" stroke="#4caf50" stroke-width="1.5" stroke-linecap="round"/>' +
                '</svg>' +
                '<p>' + __('No posts need urgent attention.', 'geo-rank-optimizer') + '</p>' +
                '</div>'
            );
            return;
        }

        let html = '';
        posts.forEach(function(p) {
            const score = p.score;
            const cls   = score >= 60 ? 'geo-urgent-good' : (score >= 40 ? 'geo-urgent-medium' : 'geo-urgent-low');
            const color = score >= 60 ? '#ff9800'         : (score >= 40 ? '#f44336'            : '#b71c1c');
            const pct   = score + '%';
            html += `
            <div class="geo-urgent-item">
                <div class="geo-urgent-info">
                    <span class="geo-urgent-title" title="${p.title}">${p.title}</span>
                    <div class="geo-urgent-bar-wrap">
                        <div class="geo-urgent-bar" style="width:${pct};background:${color};"></div>
                    </div>
                </div>
                <div class="geo-urgent-right">
                    <span class="geo-urgent-score ${cls}">${score}</span>
                    <a href="${p.edit_url}" class="geo-urgent-edit" title="` + __('Edit post', 'geo-rank-optimizer') + `">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
                            <path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                </div>
            </div>`;
        });
        $body.html(html);
    }

    function renderTopPosts(posts) {
        const $body = $('#geo-top-body');
        if (!posts || posts.length === 0) {
            $body.html(
                '<div class="geo-urgent-empty">' +
                '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" style="margin-bottom:8px;opacity:.4;">' +
                '<path d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" stroke="#9e9e9e" stroke-width="1.5" stroke-linecap="round"/>' +
                '</svg>' +
                '<p>' + __('No analyzed posts yet.', 'geo-rank-optimizer') + '</p>' +
                '</div>'
            );
            return;
        }

        let html = '';
        posts.forEach(function(p) {
            const score = p.score;
            const cls   = score >= 80 ? 'geo-top-excellent' : 'geo-top-good';
            const color = score >= 80 ? '#4caf50' : '#8bc34a';
            const pct   = score + '%';
            html += `
            <div class="geo-urgent-item">
                <div class="geo-urgent-info">
                    <span class="geo-urgent-title" title="${p.title}">${p.title}</span>
                    <div class="geo-urgent-bar-wrap">
                        <div class="geo-urgent-bar geo-top-bar" style="width:${pct};background:${color};"></div>
                    </div>
                </div>
                <div class="geo-urgent-right">
                    <span class="geo-urgent-score ${cls}">${score}</span>
                    <a href="${p.edit_url}" class="geo-urgent-edit" title="` + __('Edit post', 'geo-rank-optimizer') + `">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none">
                            <path d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                </div>
            </div>`;
        });
        $body.html(html);
    }

    // ── Exportar & Compartilhar — gerar link público via AJAX ─────────────────
    $(document).on('click', '.geo-btn-share-dashboard', function() {
        var $btn   = $(this);
        var scope  = $btn.data('scope') || 'posts';
        var $box   = $('.geo-share-link-box-' + scope);
        var $input = $box.find('.geo-share-link-input');

        $btn.prop('disabled', true).text('' + __('Generating link...', 'geo-rank-optimizer') + '');

        $.post(ajaxurl, {
            action: 'georankopt_generate_share_link',
            nonce:  georankoptAdmin.nonce,
            scope:  scope
        }, function(response) {
            $btn.prop('disabled', false).html(
                '<span class="dashicons dashicons-share geo-btn-icon"></span>' +
                '' + __('Export & Share', 'geo-rank-optimizer') + ''
            );
            if (response.success) {
                $input.val(response.data.url);
                $box.show();
            } else {
                alert(response.data.message || '' + __('Error generating link.', 'geo-rank-optimizer') + '');
            }
        });
    });

    // Clicar no input copia o link
    $(document).on('click', '.geo-share-link-input', function() {
        var $input = $(this);
        var url    = $input.val();
        if (!url) return;
        if (navigator.clipboard) {
            navigator.clipboard.writeText(url).then(function() {
                $input.val('' + __('Copied!', 'geo-rank-optimizer') + '');
                setTimeout(function(){ $input.val(url); }, 2000);
            });
        } else {
            $input.select();
            document.execCommand('copy');
            $input.val('' + __('Copied!', 'geo-rank-optimizer') + '');
            setTimeout(function(){ $input.val(url); }, 2000);
        }
    });


    // ── Dashboard WooCommerce ────────────────────────────────────────────────

}); // end jQuery(document).ready


} )();
