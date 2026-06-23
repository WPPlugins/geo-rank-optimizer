/**
 * GEO Rank Optimizer — configuracao admin script.
 *
 * Data provided by wp_localize_script() under the global "georankoptConfiguracao".
 * Translatable strings use wp.i18n loaded via wp_set_script_translations().
 *
 * @package GeoRankOpt
 */
( function() {
    'use strict';

    var __ = ( window.wp && window.wp.i18n && window.wp.i18n.__ ) || function( s ) { return s; };

    // ─── Block #1 ───

document.addEventListener('DOMContentLoaded', function() {
    const nonce = georankoptAdmin.nonce;

    // Gerar arquivo
    document.querySelectorAll('.georankopt-generate-file').forEach(btn => {
        btn.addEventListener('click', function() {
            const file = this.dataset.file;
            const originalText = this.innerHTML;

            this.disabled = true;
            this.innerHTML = '<span class="dashicons dashicons-update geo-spin"></span> ' + __('Generating...', 'geo-rank-optimizer') + '';

            fetch(georankoptAdmin.ajaxUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'georankopt_generate_file',
                    file: file,
                    nonce: nonce
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('File generated successfully!');
                    location.reload();
                } else {
                    alert('Error generating file: ' + (data.data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Error: ' + error);
            })
            .finally(() => {
                this.disabled = false;
                this.innerHTML = originalText;
            });
        });
    });

    // Deletar arquivo
    document.querySelectorAll('.georankopt-delete-file').forEach(btn => {
        btn.addEventListener('click', function() {
            if (!confirm('Are you sure you want to delete this file?')) {
                return;
            }

            const file = this.dataset.file;
            const originalText = this.innerHTML;

            this.disabled = true;
            this.innerHTML = '<span class="dashicons dashicons-update"></span> Deleting...';

            fetch(georankoptAdmin.ajaxUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({
                    action: 'georankopt_delete_file',
                    file: file,
                    nonce: nonce
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('File deleted successfully!');
                    location.reload();
                } else {
                    alert('Error deleting file: ' + (data.data.message || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Error: ' + error);
            })
            .finally(() => {
                this.disabled = false;
                this.innerHTML = originalText;
            });
        });
    });

    // Save via form POST nativo (ver processamento PHP no topo do template)

    // Apagar todas as análises
    document.getElementById('georankopt-reset-all-analysis')?.addEventListener('click', function() {
        if (!confirm('Are you SURE you want to delete ALL analyses?\n\nThis action CANNOT be undone!')) {
            return;
        }

        // Segunda confirmação
        if (!confirm('This is your last chance to cancel.\n\nDo you really want to delete ALL analyses from ALL posts?')) {
            return;
        }

        const btn = this;
        const originalText = btn.innerHTML;

        btn.disabled = true;
        btn.innerHTML = '<span class="dashicons dashicons-update"></span> Deleting...';

        fetch(georankoptAdmin.ajaxUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams({
                action: 'georankopt_reset_all_analysis',
                nonce: nonce
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('All analyses have been deleted successfully!\n\nAffected posts: ' + (data.data.count || 0));
                location.reload();
            } else {
                alert('Error deleting analyses: ' + (data.data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            alert('Error: ' + error);
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
    });

    document.getElementById('georankopt-reset-bot-tracker')?.addEventListener('click', function() {
        if (!confirm('' + __('Are you sure you want to delete ALL AI Bot Tracker data?\\n\\nThis action CANNOT be undone!', 'geo-rank-optimizer') + '')) {
            return;
        }

        const btn = this;
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="dashicons dashicons-update"></span> ' + __('Deleting...', 'geo-rank-optimizer') + '';

        fetch(georankoptAdmin.ajaxUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: 'georankopt_bot_tracker_reset',
                nonce: nonce
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('' + __('AI Bot Tracker deleted successfully!', 'geo-rank-optimizer') + '');
                location.reload();
            } else {
                alert('Error: ' + (data.data?.message || 'Unknown error'));
            }
        })
        .catch(error => { alert('Error: ' + error); })
        .finally(() => { btn.disabled = false; btn.innerHTML = originalText; });
    });

    // ── Social Links Repeater ────────────────────────────────────────
    var socialList = document.getElementById('geo-social-links-list');
    var socialAddBtn = document.getElementById('geo-social-add-btn');

    if (socialAddBtn && socialList) {
        socialAddBtn.addEventListener('click', function() {
            var row = document.createElement('div');
            row.className = 'geo-social-link-row';
            row.style.cssText = 'display:flex;align-items:center;gap:6px;margin-bottom:6px;';
            row.innerHTML = '<span class="dashicons dashicons-admin-links" style="color:var(--md-on-surface-light);font-size:14px;flex-shrink:0;"></span>'
                + '<input type="url" name="georankopt_social_links[]" value="" placeholder="' + __('Enter your official social media URL...', 'geo-rank-optimizer') + '" class="regular-text" style="flex:1;font-size:12px;padding:4px 8px;border-radius:4px;border:1px solid #ddd;">'
                + '<button type="button" class="geo-social-remove-btn" title="Remove" style="background:none;border:none;cursor:pointer;padding:2px;color:#cc0000;">'
                + '<span class="dashicons dashicons-dismiss" style="font-size:16px;"></span></button>';
            socialList.appendChild(row);
            row.querySelector('input').focus();
        });

        socialList.addEventListener('click', function(e) {
            var btn = e.target.closest('.geo-social-remove-btn');
            if (btn) {
                btn.closest('.geo-social-link-row').remove();
            }
        });
    }

});

    // ─── Block #2 ───

// Spinner no botão Salvar ao submeter o form
(function() {
    var form = document.getElementById('geo-settings-form');
    if ( ! form ) return;
    form.addEventListener('submit', function() {
        var btns = form.querySelectorAll('.geo-save-config-btn');
        btns.forEach(function(btn) {
            btn.disabled = true;
            btn.innerHTML = '<span class="dashicons dashicons-update geo-spin"></span> ' +
                ( (window.georankoptAdmin && georankoptAdmin.i18n && georankoptAdmin.i18n.saving) || 'Saving...' );
        });
    });
})();


} )();
