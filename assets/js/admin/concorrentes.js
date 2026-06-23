/**
 * GEO Rank Optimizer — concorrentes admin script.
 *
 * Data provided by wp_localize_script() under the global "georankoptConcorrentes".
 * Translatable strings use wp.i18n loaded via wp_set_script_translations().
 *
 * @package GeoRankOpt
 */
( function() {
    'use strict';

    var __ = ( window.wp && window.wp.i18n && window.wp.i18n.__ ) || function( s ) { return s; };

    // ─── Block #1 ───

document.addEventListener('DOMContentLoaded', function () {
    const nonce    = '' + georankoptConcorrentes.nonce + '';
    const ajaxUrl  = georankoptAdmin.ajaxUrl;
    const files    = ['llm-full.txt', 'llms.txt', 'llms-shop.txt', 'ai.txt', 'robots.txt', 'agent.json', 'ucp'];
    const maxItems = georankoptConcorrentes.max;

    const i18n = {
        analyzing:        '' + __('Analyzing...', 'geo-rank-optimizer') + '',
        reanalyze:        '' + __('Re-analyze', 'geo-rank-optimizer') + '',
        analyze:          '' + __('Analyze', 'geo-rank-optimizer') + '',
        found:            '' + __('File found', 'geo-rank-optimizer') + '',
        missing:          '' + __('File not found', 'geo-rank-optimizer') + '',
        blocked:          '' + __('Access blocked', 'geo-rank-optimizer') + '',
        timeout:          '' + __('Timeout', 'geo-rank-optimizer') + '',
        ratelimit:        '' + __('Rate limited', 'geo-rank-optimizer') + '',
        servererr:        '' + __('Server error', 'geo-rank-optimizer') + '',
        dns:              '' + __('Domain not found', 'geo-rank-optimizer') + '',
        ssl:              '' + __('SSL error', 'geo-rank-optimizer') + '',
        unknown:          '' + __('Unknown status', 'geo-rank-optimizer') + '',
        analyzed_at:      '' + __('Analyzed at', 'geo-rank-optimizer') + '',
        no_ai_directives: '' + __('No AI directives', 'geo-rank-optimizer') + '',
        found_simple:     '' + __('Found', 'geo-rank-optimizer') + '',
        missing_simple:   '' + __('Not found', 'geo-rank-optimizer') + '',
        clickAnalyze:     '' + __('Click "Analyze"', 'geo-rank-optimizer') + '',
    };

    const statusMeta = {
        found:     { icon:'dashicons-yes-alt',    cls:'geo-status-found'   },
        missing:   { icon:'dashicons-dismiss',     cls:'geo-status-missing' },
        blocked:   { icon:'dashicons-lock',        cls:'geo-status-blocked' },
        timeout:   { icon:'dashicons-clock',       cls:'geo-status-warn'    },
        ratelimit: { icon:'dashicons-warning',     cls:'geo-status-warn'    },
        servererr: { icon:'dashicons-warning',     cls:'geo-status-warn'    },
        dns:       { icon:'dashicons-no-alt',      cls:'geo-status-missing' },
        ssl:       { icon:'dashicons-shield',      cls:'geo-status-warn'    },
        unknown:   { icon:'dashicons-editor-help', cls:'geo-status-warn'    },
        error:     { icon:'dashicons-warning',     cls:'geo-status-warn'    },
    };

    function buildFilesHtml( results, showTimestamp, analyzed ) {
        let html = '<div class="geo-competitor-files">';
        files.forEach( f => {
            const r = (results||{})[f] || { status:'missing', message:'', code:0, directives:{} };
            const m = statusMeta[r.status] || statusMeta.unknown;

            if ( f === 'robots.txt' ) {
                const dirs    = r.directives || {};
                const bots    = Object.entries( dirs );
                const blocked = bots.filter( ([,d]) => d.status === 'blocked' );
                const allowed = bots.filter( ([,d]) => d.status === 'allowed' );
                if ( r.status === 'missing' ) {
                    html += `<div class="geo-competitor-file-row geo-status-missing"><div class="geo-file-left"><span class="dashicons dashicons-dismiss geo-file-status-icon"></span><span class="geo-file-name">robots.txt <span class="geo-badge-ia">IA</span></span></div><span class="geo-file-label">${i18n.missing}</span></div>`;
                } else {
                    let summary = bots.length === 0 ? `<span style='color:var(--md-on-surface-light)'>${i18n.no_ai_directives}</span>` : '';
                    if ( bots.length > 0 ) {
                        const parts = [];
                        if ( blocked.length ) parts.push( `<span class="geo-robots-blocked">${blocked.length} bot${blocked.length>1?'s':''} bloqueado${blocked.length>1?'s':''}</span>` );
                        if ( allowed.length ) parts.push( `<span class="geo-robots-allowed">${allowed.length} bot${allowed.length>1?'s':''} permitido${allowed.length>1?'s':''}</span>` );
                        summary = parts.join(' · ');
                    }
                    html += `<div class="geo-competitor-file-row geo-status-robots"><div class="geo-file-left"><span class="dashicons dashicons-shield-alt geo-file-status-icon"></span><span class="geo-file-name">robots.txt <span class="geo-badge-ia">IA</span></span></div><span class="geo-file-label geo-robots-summary">${summary}</span></div>`;
                    if ( bots.length > 0 ) {
                        html += '<div class="geo-robots-details" style="margin-left:20px;margin-bottom:2px;flex-wrap:wrap;display:flex;gap:3px;">';
                        bots.forEach( ([bot, d]) => { html += `<span class="geo-robots-bot ${d.status==='blocked'?'geo-bot-blocked':'geo-bot-allowed'}" title="${d.owner}">${bot}</span>`; });
                        html += '</div>';
                    }
                }
            } else if ( f === 'agent.json' || f === 'ucp' ) {
                const badgeLabel = f === 'agent.json' ? 'ACP' : 'UCP';
                const labelName  = f === 'agent.json' ? '.well-known/agent.json' : '.well-known/ucp';
                const found      = r.status === 'found';
                html += `<div class="geo-competitor-file-row ${found?'geo-status-found':'geo-status-missing'}"><div class="geo-file-left"><span class="dashicons ${found?'dashicons-yes-alt':'dashicons-dismiss'} geo-file-status-icon"></span><span class="geo-file-name">${labelName} <span class="geo-badge-emerging">${badgeLabel}</span></span></div><span class="geo-file-label">${found ? i18n.found_simple : i18n.missing_simple}</span></div>`;
            } else if ( f === 'llms-shop.txt' ) {
                const lbl = ( r.message || i18n[r.status] || i18n.unknown ) + ( r.code ? ' (' + r.code + ')' : '' );
                html += `<div class="geo-competitor-file-row ${m.cls}"><div class="geo-file-left"><span class="dashicons ${m.icon} geo-file-status-icon"></span><span class="geo-file-name">llms-shop.txt <span class="geo-badge-woo">WOO</span></span></div><span class="geo-file-label">${lbl}</span></div>`;
            } else {
                const lbl = ( r.message || i18n[r.status] || i18n.unknown ) + ( r.code ? ' (' + r.code + ')' : '' );
                html += `<div class="geo-competitor-file-row ${m.cls}"><div class="geo-file-left"><span class="dashicons ${m.icon} geo-file-status-icon"></span><span class="geo-file-name">${f}</span></div><span class="geo-file-label">${lbl}</span></div>`;
            }
        });
        html += '</div>';
        if ( showTimestamp && analyzed ) {
            const ts = new Date( analyzed * 1000 ).toLocaleString();
            html += `<p class="geo-competitor-timestamp"><span class="dashicons dashicons-calendar-alt"></span> ${ts}</p>`;
        }
        return html;
    }

    function buildNewCard( index, comp ) {
        const url       = comp.url || '';
        const filesHtml = buildFilesHtml( comp.results, true, comp.analyzed );
        return `<div class="geo-competitor-grid-card geo-competitor-card" data-index="${index}">
            <div class="geo-card-header">
                <span class="geo-card-url geo-competitor-url-text" title="${url}">${url}</span>
                <div class="geo-card-actions" style="position:relative;z-index:999;">
                    <button type="button" class="button geo-btn-analyze" data-index="${index}" style="height:28px !important;padding:0 10px !important;font-size:12px !important;">
                        <span class="dashicons dashicons-search" style="font-size:12px !important;width:12px !important;height:12px !important;"></span> ${i18n.reanalyze}
                    </button>
                    <button type="button" class="button geo-btn-delete-competitor" data-index="${index}" title="Remove" style="height:28px !important;padding:0 7px !important;border-color:transparent !important;background:transparent !important;box-shadow:none !important;color:var(--md-on-surface-light) !important;">
                        <span class="dashicons dashicons-trash" style="font-size:13px !important;width:13px !important;height:13px !important;"></span>
                    </button>
                </div>
            </div>
            <div class="geo-competitor-results">${filesHtml}</div>
        </div>`;
    }

    function updateResultsInCard( card, comp ) {
        const resultsDiv = card.querySelector('.geo-competitor-results');
        resultsDiv.innerHTML = buildFilesHtml( comp.results, true, comp.analyzed );
        resultsDiv.classList.remove('geo-competitor-results-empty');
        const btn = card.querySelector('.geo-btn-analyze');
        if ( btn ) btn.innerHTML = `<span class="dashicons dashicons-search" style="font-size:12px !important;width:12px !important;height:12px !important;"></span> ${i18n.reanalyze}`;
    }

    function bindCard( card ) {
        card.querySelector('.geo-btn-analyze')?.addEventListener('click', function () {
            const index = parseInt( this.dataset.index );
            const url   = card.querySelector('.geo-competitor-url-text').textContent.trim();
            const btn   = this;
            const orig  = btn.innerHTML;
            btn.disabled  = true;
            btn.innerHTML = `<span class="dashicons dashicons-update geo-spin" style="font-size:12px !important;width:12px !important;height:12px !important;"></span> ${i18n.analyzing}`;
            fetch( ajaxUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action:'georankopt_analyze_competitor', nonce, url, index })
            })
            .then( r => r.json() )
            .then( data => {
                if ( data.success ) updateResultsInCard( card, data.data.competitor );
                else btn.innerHTML = orig;
                btn.disabled = false;
            })
            .catch( () => { btn.innerHTML = orig; btn.disabled = false; });
        });

        card.querySelector('.geo-btn-delete-competitor')?.addEventListener('click', function () {
            const btn  = this;
            const icon = btn.querySelector('.dashicons');
            // Spinner enquanto deleta
            btn.disabled = true;
            if ( icon ) {
                icon.className = 'dashicons dashicons-update geo-spin';
                icon.style.fontSize = '13px';
                icon.style.width    = '13px';
                icon.style.height   = '13px';
            }
            fetch( ajaxUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ action:'georankopt_delete_competitor', nonce, index: btn.dataset.index })
            })
            .then( r => r.json() )
            .then( data => {
                if ( data.success ) {
                    window.location.reload();
                } else {
                    // Restaurar ícone em caso de erro
                    btn.disabled = false;
                    if ( icon ) {
                        icon.className = 'dashicons dashicons-trash';
                        icon.style.fontSize = '13px';
                        icon.style.width    = '13px';
                        icon.style.height   = '13px';
                    }
                }
            })
            .catch( () => {
                btn.disabled = false;
                if ( icon ) icon.className = 'dashicons dashicons-trash';
            });
        });
    }

    document.querySelectorAll('.geo-competitor-card').forEach( bindCard );

    document.getElementById('geo-btn-analyze-new')?.addEventListener('click', function () {
        const input = document.getElementById('geo-competitor-new-url');
        const url   = input?.value.trim();
        if ( !url ) { input?.focus(); return; }
        const btn     = this;
        const origBtn = btn.innerHTML;
        btn.disabled  = true;
        btn.innerHTML = `<span class="dashicons dashicons-update geo-spin"></span> ${i18n.analyzing}`;
        const currentIndex = document.querySelectorAll('.geo-competitor-card').length;
        fetch( ajaxUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ action:'georankopt_analyze_competitor', nonce, url, index: currentIndex })
        })
        .then( r => r.json() )
        .then( data => {
            if ( data.success ) {
                const comp   = data.data.competitor;
                const grid   = document.getElementById('geo-competitor-grid');
                if ( !grid ) { window.location.reload(); return; }
                const wrapper = document.createElement('div');
                wrapper.innerHTML = buildNewCard( currentIndex, comp );
                const newCard = wrapper.firstElementChild;
                grid.appendChild( newCard );
                bindCard( newCard );
                input.value   = '';
                btn.innerHTML = origBtn;
                btn.disabled  = false;
                const badge = document.getElementById('geo-counter-badge');
                if ( badge ) {
                    const nums = badge.textContent.match(/\d+/g);
                    if ( nums && nums.length >= 2 ) {
                        const next     = parseInt(nums[0]) + 1;
                        const badgeTpl = '' + georankoptConcorrentes.proBadgeTpl + '';
                        badge.innerHTML = '<span class="dashicons dashicons-yes-alt"></span> ' + badgeTpl.replace('%1$d', next).replace('%2$d', nums[1]);
                    }
                }
                if ( currentIndex + 1 >= maxItems ) {
                    document.querySelector('.geo-add-url-bar')?.remove();
                }
            } else {
                alert( data.data.message );
                btn.innerHTML = origBtn;
                btn.disabled  = false;
            }
        })
        .catch( () => { btn.innerHTML = origBtn; btn.disabled = false; });
    });

    document.getElementById('geo-competitor-new-url')?.addEventListener('keydown', e => {
        if ( e.key === 'Enter' ) { e.preventDefault(); document.getElementById('geo-btn-analyze-new')?.click(); }
    });
});


} )();
