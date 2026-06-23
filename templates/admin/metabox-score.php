<?php
/**
 * Template: Metabox de Score — v1.9.9
 */
if (!defined('ABSPATH')) exit;

use GeoRankOpt\Helpers\GeoIaWpHelpers;

$georankopt_score      = intval($georankopt_score);
$georankopt_last_dt    = get_post_meta($post->ID, '_georankopt_ai_last_analysis', true);
$georankopt_last_fmt   = $georankopt_last_dt ? GeoIaWpHelpers::format_date($georankopt_last_dt) : '';
$georankopt_diag_url   = admin_url('admin.php?page=geo-rank-optimizer&tab=diagnostics&post_id=' . intval($post->ID));
$georankopt_pro_applied_dt = get_post_meta($post->ID, '_georankopt_pro_applied', true);
$georankopt_pro_applied_fmt = $georankopt_pro_applied_dt ? GeoIaWpHelpers::format_date($georankopt_pro_applied_dt) : '';

// Label e cor por faixa
if ($georankopt_score >= 80) {
    $georankopt_score_color = '#4caf50';
    $georankopt_score_bg    = 'rgba(76,175,80,0.10)';
    $georankopt_score_label = __('Excellent', 'geo-rank-optimizer');
} elseif ($georankopt_score >= 50) {
    $georankopt_score_color = '#ff9800';
    $georankopt_score_bg    = 'rgba(255,152,0,0.10)';
    $georankopt_score_label = __('Good', 'geo-rank-optimizer');
} elseif ($georankopt_score > 0) {
    $georankopt_score_color = '#f44336';
    $georankopt_score_bg    = 'rgba(244,67,54,0.10)';
    $georankopt_score_label = __('Needs Improvement', 'geo-rank-optimizer');
} else {
    $georankopt_score_color = '#9e9e9e';
    $georankopt_score_bg    = 'rgba(158,158,158,0.08)';
    $georankopt_score_label = '';
}

// Mapa de prefixo → label traduzido
$georankopt_group_labels = [
    'structure'  => __('Content Structure', 'geo-rank-optimizer'),
    'semantic'   => __('Semantic Analysis', 'geo-rank-optimizer'),
    'seo'        => __('Technical SEO', 'geo-rank-optimizer'),
    'readability'=> __('Readability', 'geo-rank-optimizer'),
    'context'    => __('Context', 'geo-rank-optimizer'),
    'generative' => __('Generative Search', 'geo-rank-optimizer'),
    'technical'  => __('Technical Formatting', 'geo-rank-optimizer'),
    'authority'  => __('Authority', 'geo-rank-optimizer'),
];

// Fallback manual para traduções que podem não estar no .mo
$georankopt_locale = get_locale();
$georankopt_group_labels_i18n = [
    'pt_BR' => [
        'structure'  => 'Estrutura do Conteúdo',
        'semantic'   => 'Análise Semântica',
        'seo'        => 'SEO Técnico',
        'readability'=> 'Legibilidade',
        'context'    => 'Contexto',
        'generative' => 'Busca Generativa',
        'technical'  => 'Formatação Técnica',
        'authority'  => 'Autoridade',
    ],
    'es_ES' => [
        'structure'  => 'Estructura del Contenido',
        'semantic'   => 'Análisis Semántico',
        'seo'        => 'SEO Técnico',
        'readability'=> 'Legibilidad',
        'context'    => 'Contexto',
        'generative' => 'Búsqueda Generativa',
        'technical'  => 'Formato Técnico',
        'authority'  => 'Autoridad',
    ],
    'fr_FR' => [
        'structure'  => 'Structure du Contenu',
        'semantic'   => 'Analyse Sémantique',
        'seo'        => 'SEO Technique',
        'readability'=> 'Lisibilité',
        'context'    => 'Contexte',
        'generative' => 'Recherche Générative',
        'technical'  => 'Formatage Technique',
        'authority'  => 'Autorité',
    ],
    'de_DE' => [
        'structure'  => 'Inhaltsstruktur',
        'semantic'   => 'Semantische Analyse',
        'seo'        => 'Technisches SEO',
        'readability'=> 'Lesbarkeit',
        'context'    => 'Kontext',
        'generative' => 'Generative Suche',
        'technical'  => 'Technische Formatierung',
        'authority'  => 'Autorität',
    ],
];
if (isset($georankopt_group_labels_i18n[$georankopt_locale])) {
    $georankopt_group_labels = $georankopt_group_labels_i18n[$georankopt_locale];
}

// Agrupar categorias
$georankopt_category_groups = [];
if (!empty($georankopt_analysis) && is_array($georankopt_analysis)) {
    foreach ($georankopt_analysis as $georankopt_key => $georankopt_data) {
        if (!isset($georankopt_data['score'])) continue;
        $georankopt_prefix = strtolower(explode('_', $georankopt_key)[0]);
        $georankopt_label  = isset($georankopt_group_labels[$georankopt_prefix]) ? $georankopt_group_labels[$georankopt_prefix] : ucfirst($georankopt_prefix);
        if (!isset($georankopt_category_groups[$georankopt_label])) {
            $georankopt_category_groups[$georankopt_label] = ['total' => 0, 'count' => 0];
        }
        $georankopt_category_groups[$georankopt_label]['total'] += intval($georankopt_data['score']);
        $georankopt_category_groups[$georankopt_label]['count']++;
    }
}
?>

<div class="geo-metabox" id="geo-metabox-root">
    <?php wp_nonce_field('georankopt_metabox_nonce', 'georankopt_metabox_nonce'); ?>

    <!-- Score principal -->
    <div id="geo-mb-score-wrap">
    <?php if ($georankopt_score > 0) : ?>

        <div class="geo-mb-score-row" style="background:<?php echo esc_attr( $georankopt_score_bg ); ?>;">
            <span class="geo-mb-score-text">
                <?php echo wp_kses(
                    sprintf( 'Score: <strong>%d/100</strong> — %s', absint( $georankopt_score ), esc_html( $georankopt_score_label ) ),
                    [ 'strong' => [] ]
                ); ?>
            </span>
            <?php if ($georankopt_last_fmt) : ?>
                <br>
                <span class="geo-mb-date" style="display:block;margin-top:4px;margin-bottom:4px;"><?php echo esc_html($georankopt_last_fmt); ?></span>
        <?php if ( $georankopt_pro_applied_fmt ) : ?>
        <span style="display:inline-flex;align-items:center;gap:4px;margin-bottom:10px;background:#fff0f5;border:1px solid #f7194e;border-radius:20px;padding:2px 9px;font-size:10px;color:#f7194e;font-weight:600;">
            🚀 <?php /* translators: %s: date when content was optimized */ echo esc_html( sprintf( __('Optimized by GEO Rank Optimizer Pro on %s', 'geo-rank-optimizer'), $georankopt_pro_applied_fmt ) ); ?>
        </span>
        <?php else : ?>
        <span style="display:block;margin-bottom:10px;"></span>
        <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Barras por grupo -->
        <?php if (!empty($georankopt_category_groups)) : ?>
        <div class="geo-mb-categories" id="geo-mb-categories">
            <?php foreach ($georankopt_category_groups as $georankopt_label => $georankopt_gdata) :
                $georankopt_avg    = $georankopt_gdata['count'] > 0 ? round($georankopt_gdata['total'] / $georankopt_gdata['count']) : 0;
                $georankopt_bcolor = $georankopt_avg >= 80 ? '#4caf50' : ($georankopt_avg >= 50 ? '#ff9800' : '#f44336');
            ?>
                <div class="geo-mb-cat-item" style="display:flex!important;align-items:center;gap:8px;margin-bottom:6px;flex-wrap:nowrap;">
                    <span class="geo-mb-cat-name" style="flex:0 0 auto;font-size:11px;white-space:nowrap;"><?php echo esc_html($georankopt_label); ?></span>
                    <span class="geo-mb-cat-score" style="flex:0 0 auto;font-size:11px;font-weight:600;white-space:nowrap;color:<?php echo esc_attr( $georankopt_bcolor ); ?>;"><?php echo absint( $georankopt_avg ); ?>%</span>
                    <div class="geo-mb-bar-wrap" style="flex:1 1 auto;min-width:0;height:5px;background:#e0e0e0;border-radius:3px;overflow:hidden;">
                        <div class="geo-mb-bar" style="width:<?php echo absint( $georankopt_avg ); ?>%;background:<?php echo esc_attr( $georankopt_bcolor ); ?>;height:100%;border-radius:3px;transition:width 0.5s ease;"></div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    <?php else : ?>
        <div class="geo-mb-empty">
            <span class="dashicons dashicons-chart-line"></span>
            <p><?php esc_html_e('Not analyzed yet.', 'geo-rank-optimizer'); ?></p>
        </div>
    <?php endif; ?>
    </div>

    <!-- Loading -->
    <div class="geo-mb-loading" id="geo-mb-loading" style="display:none;">
        <div class="geo-loader-ring geo-loader-ring--sm"><div></div><div></div><div></div><div></div></div>
        <p class="geo-mb-loading-text"><?php esc_html_e('Analyzing...', 'geo-rank-optimizer'); ?></p>
    </div>

    <!-- Erro -->
    <div class="geo-mb-error" id="geo-mb-error" style="display:none;">
        <span class="dashicons dashicons-warning"></span>
        <p class="geo-mb-error-msg"></p>
    </div>

    <!-- Ações com borda #f7194e e radius 10px -->
    <div class="geo-mb-actions" style="display:flex!important;flex-direction:column;gap:6px;margin-top:10px;">
        <button type="button"
            class="geo-mb-btn-yoast georankopt-analyze-btn"
            id="geo-mb-analyze"
            style="display:flex!important;width:100%;box-sizing:border-box;align-items:center;justify-content:center;gap:5px;padding:7px 12px;background:#fff!important;border:1px solid #f7194e!important;border-radius:10px!important;color:#f7194e!important;font-size:13px!important;font-weight:500!important;cursor:pointer;text-decoration:none!important;line-height:1.4!important;height:auto!important;"
            data-post-id="<?php echo intval($post->ID); ?>">
            <span class="dashicons dashicons-update" style="font-size:14px;width:14px;height:14px;"></span>
            <?php echo esc_html($georankopt_score > 0 ? __('Analyze Again', 'geo-rank-optimizer') : __('Analyze Now', 'geo-rank-optimizer')); ?>
        </button>
        <?php if ($georankopt_score > 0) : ?>
        <a href="<?php echo esc_url($georankopt_diag_url); ?>"
            target="_blank"
            rel="noopener noreferrer"
            class="geo-mb-btn-yoast geo-mb-btn-yoast--outline"
            style="display:flex!important;width:100%;box-sizing:border-box;align-items:center;justify-content:center;gap:5px;padding:7px 12px;background:transparent!important;border:1px solid #f7194e!important;border-radius:10px!important;color:#f7194e!important;font-size:13px!important;font-weight:500!important;cursor:pointer;text-decoration:none!important;line-height:1.4!important;height:auto!important;">
            <?php esc_html_e('See Full Report', 'geo-rank-optimizer'); ?>
        </a>
        <?php endif; ?>
    </div>

</div>
