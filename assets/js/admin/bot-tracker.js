/**
 * GEO Rank Optimizer — bot-tracker admin script.
 *
 * Data provided by wp_localize_script() under the global "georankoptBotTracker".
 * Translatable strings use wp.i18n loaded via wp_set_script_translations().
 *
 * @package GeoRankOpt
 */
( function() {
    'use strict';

    var __ = ( window.wp && window.wp.i18n && window.wp.i18n.__ ) || function( s ) { return s; };

    // ─── Block #1 ───

jQuery(document).ready(function($){
    var rows=document.querySelectorAll('#geo-bt-tbody tr');
    var toggle=document.getElementById('geo-bt-toggle-inactive');
    var countEl=document.getElementById('geo-bt-row-count');
    function update(){
        var show=toggle.checked, active=0, inactive=0;
        rows.forEach(function(r){
            if(r.dataset.inactive==='1'){r.style.display=show?'':'none';inactive++;}
            else{active++;}
        });
        if(!document.getElementById('geo-bt-period-tabs')){
            countEl.textContent=show?(active+inactive)+' bots ('+inactive+' ' + __('with no visits', 'geo-rank-optimizer') + ')':active+' ' + __('bots with visits', 'geo-rank-optimizer') + '';
        }
    }
    toggle.addEventListener('change',update);
    update();
});


} )();
