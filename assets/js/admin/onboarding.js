/**
 * GEO Rank Optimizer — onboarding admin script.
 *
 * Data provided by wp_localize_script() under the global "georankoptOnboarding".
 * Translatable strings use wp.i18n loaded via wp_set_script_translations().
 *
 * @package GeoRankOpt
 */
( function() {
    'use strict';

    var __ = ( window.wp && window.wp.i18n && window.wp.i18n.__ ) || function( s ) { return s; };

    // ─── Block #1 ───

document.addEventListener('DOMContentLoaded', function() {
    var ajaxUrl = '' + georankoptOnboarding.adminUrl2 + '';
    var genBtn = document.getElementById('geo-ob-generate-all');
    if (genBtn) {
        genBtn.addEventListener('click', function() {
            var nonce=this.dataset.nonce, btn=this; btn.disabled=true;
            btn.innerHTML='<span class="dashicons dashicons-update geo-spin"></span> ' + __("Generating...", 'geo-rank-optimizer') + '';
            var files=['llm-full.txt','llms.txt','ai.txt'], done=0;
            files.forEach(function(file){
                var itemId='geo-ob-file-'+file.replace('.txt','').replace('.','').replace('-','');
                fetch(ajaxUrl,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=georankopt_generate_file&nonce='+nonce+'&file='+encodeURIComponent(file)})
                .then(function(r){return r.json();}).then(function(res){
                    var el=document.getElementById(itemId);
                    if(el){var ic=el.querySelector('.geo-ob-file-icon'),st=el.querySelector('.geo-ob-file-status');
                    if(res.success){ic.classList.add('done');ic.innerHTML='<span class="dashicons dashicons-yes-alt"></span>';st.classList.add('done');st.textContent='' + __("Created", 'geo-rank-optimizer') + '';}
                    else{st.textContent='' + __("Error", 'geo-rank-optimizer') + '';st.style.color='var(--md-error)';}}
                    done++;if(done===files.length){document.getElementById('geo-ob-step2-actions').style.display='none';document.getElementById('geo-ob-step2-next').style.display='flex';}
                }).catch(function(){done++;});
            });
        });
    }
    var robotsBtn=document.getElementById('geo-ob-update-robots');
    if(robotsBtn){robotsBtn.addEventListener('click',function(){
        var nonce=this.dataset.nonce,btn=this;btn.disabled=true;
        btn.innerHTML='<span class="dashicons dashicons-update geo-spin"></span> ' + __("Updating...", 'geo-rank-optimizer') + '';
        fetch(ajaxUrl,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=georankopt_update_robots&nonce='+nonce})
        .then(function(r){return r.json();}).then(function(res){
            var sb=document.getElementById('geo-ob-robots-status');
            if(res.success){sb.innerHTML='<span class="dashicons dashicons-yes-alt" style="color:var(--md-success);"></span><span>' + __("robots.txt updated!", 'geo-rank-optimizer') + '</span>';
            btn.style.display='none';var sk=btn.parentElement.querySelector('.geo-ob-btn-skip');if(sk){sk.className='geo-ob-btn-primary';sk.textContent='' + __("Continue", 'geo-rank-optimizer') + ' →';}}
        });
    });}
    var analyzeBtn=document.getElementById('geo-ob-analyze-posts');
    if(analyzeBtn){analyzeBtn.addEventListener('click',function(){
        var nonce=this.dataset.nonce,btn=this;btn.disabled=true;
        btn.innerHTML='<span class="dashicons dashicons-update geo-spin"></span> ' + __("Analyzing...", 'geo-rank-optimizer') + '';
        var items=document.querySelectorAll('#geo-ob-posts-list .geo-ob-file-item'),ids=[];
        items.forEach(function(it){ids.push(it.dataset.postId);});
        var done=0;ids.forEach(function(pid){
            fetch(ajaxUrl,{method:'POST',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:'action=georankopt_analyze_post&nonce='+nonce+'&post_id='+pid})
            .then(function(r){return r.json();}).then(function(res){
                var it=document.querySelector('.geo-ob-file-item[data-post-id="'+pid+'"]');
                if(it&&res.success){var ic=it.querySelector('.geo-ob-file-icon'),sc=it.querySelector('.geo-ob-post-score'),st=it.querySelector('.geo-ob-file-status');
                var s=res.data.overall_score||'—';ic.classList.add('done');ic.innerHTML='<span class="dashicons dashicons-yes-alt"></span>';
                sc.textContent='GEO Score: '+s+'/100';st.classList.add('done');st.textContent=s+'/100';}
                done++;if(done===ids.length){btn.innerHTML='<span class="dashicons dashicons-yes"></span> ' + __("Done!", 'geo-rank-optimizer') + '';}
            }).catch(function(){done++;});
        });
    });}
    var compBtn=document.getElementById('geo-ob-save-competitors');
    var obBase='' + georankoptOnboarding.adminUrl1 + '';
    var step6Url=obBase+'?page=geo-rank-optimizer&tab=onboarding&step=6';
    if(compBtn){compBtn.addEventListener('click',function(){
        var nonce=this.dataset.nonce,inputs=document.querySelectorAll('.geo-ob-comp-input'),urls=[];
        inputs.forEach(function(i){if(i.value.trim())urls.push(i.value.trim());});
        if(!urls.length){window.location.href=step6Url;return;}
        var btn=this;btn.disabled=true;btn.textContent='' + __("Analyzing...", 'geo-rank-optimizer') + '';
        var xhr=new XMLHttpRequest();
        xhr.open('POST',ajaxUrl,true);
        xhr.setRequestHeader('Content-Type','application/x-www-form-urlencoded');
        xhr.onload=function(){window.location.href=step6Url;};
        xhr.onerror=function(){window.location.href=step6Url;};
        xhr.send('action=georankopt_onboarding_save_competitors&nonce='+nonce+'&urls='+encodeURIComponent(JSON.stringify(urls)));
    });}

    // Step 6: Auto-refresh site visibility so dashboard is up to date
    if (georankoptOnboarding.obStep === 6) {

    var visNonce='' + georankoptOnboarding.obNonce + '';
    var visXhr=new XMLHttpRequest();
    visXhr.open('POST',ajaxUrl,true);
    visXhr.setRequestHeader('Content-Type','application/x-www-form-urlencoded');
    visXhr.send('action=georankopt_refresh_site_visibility&nonce='+visNonce);
    
}
});


} )();
