<?php
/**
 * Template: Dashboard
 *
 * @package GeoIaWp
 * @subpackage Templates
 */

if (!defined('ABSPATH')) {
    exit;
}


$georankopt_pro_url = admin_url('admin.php?page=geo-rank-optimizer&tab=pro');

// Pré-carregar dados no PHP para evitar tela branca (elimina AJAX na primeira carga)
$georankopt_admin    = \GeoRankOpt\Admin\GeoIaWpAdmin::get_instance();
$georankopt_stats    = $georankopt_admin->get_dashboard_stats_public();
$georankopt_woo_stats = null; // Free version — no WooCommerce
?>

<div class="geo-dashboards-wrapper" style="display:block;width:100%;">
<div class="georankopt-dashboard">


    <!-- ══ Alerta de Acessibilidade dos Arquivos LLM ══ -->
    <?php
    $georankopt_llm_alert    = get_option( 'georankopt_llm_accessibility_alert', [] );
    $georankopt_llm_alerts   = $georankopt_llm_alert['alerts']     ?? [];
    $georankopt_llm_checked  = $georankopt_llm_alert['checked_at'] ?? 0;

    if ( ! empty( $georankopt_llm_alerts ) ) : ?>
    <div class="geo-llm-accessibility-alert" style="
        background:#fff8e1;border-left:4px solid #f39c12;
        border-radius:6px;padding:14px 18px;margin-bottom:20px;
        display:flex;flex-direction:column;gap:10px;">
        <div style="display:flex;align-items:center;gap:8px;font-weight:600;color:#e67e22;font-size:14px;">
            <span class="dashicons dashicons-warning" style="font-size:18px;"></span>
            <?php esc_html_e( 'LLM File Accessibility Issue Detected', 'geo-rank-optimizer' ); ?>
        </div>
        <p style="margin:0;font-size:13px;color:#555;">
            <?php esc_html_e( 'The following files may not be accessible to AI crawlers. Verified automatically by the plugin.', 'geo-rank-optimizer' ); ?>
        </p>
        <?php foreach ( $georankopt_llm_alerts as $georankopt_file => $georankopt_alert ) : ?>
        <div style="background:#fff;border:1px solid #f0e0b0;border-radius:6px;padding:10px 14px;">
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px;">
                <strong style="font-size:13px;"><?php echo esc_html( $georankopt_file ); ?></strong>
                <span style="background:#f39c12;color:#fff;font-size:11px;padding:1px 8px;border-radius:10px;">
                    <?php echo esc_html( strtoupper( $georankopt_alert['status'] ) ); ?>
                    <?php echo $georankopt_alert['code'] ? '(' . esc_html( $georankopt_alert['code'] ) . ')' : ''; ?>
                </span>
            </div>
            <p style="margin:0 0 6px;font-size:12px;color:#666;"><?php echo esc_html( $georankopt_alert['message'] ); ?></p>
            <p style="margin:0;font-size:12px;color:#444;background:#fffbf0;padding:6px 10px;border-radius:4px;border-left:3px solid #f39c12;">
                💡 <?php echo esc_html( $georankopt_alert['hint'] ); ?>
            </p>
        </div>
        <?php endforeach; ?>
        <p style="margin:0;font-size:11px;color:#999;">
            <?php
            if ( $georankopt_llm_checked ) {
                // translators: %s is the date/time of the last check.
                printf( esc_html__( 'Last checked: %s', 'geo-rank-optimizer' ), esc_html( date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $georankopt_llm_checked ) ) );
            }
            ?>
        </p>
    </div>
    <?php endif; ?>

    <!-- ══ Resumo: um número de cada tela, com link para ela ══ -->
    <?php
    
    $georankopt_sum_visits = \GeoRankOpt\BotTracker\GeoBotTracker::count_visits_window( 7, 0 );
    $georankopt_sum_prev   = \GeoRankOpt\BotTracker\GeoBotTracker::count_visits_window( 7, 7 );
    $georankopt_sum_trend  = $georankopt_sum_prev > 0 ? (int) round( 100 * ( $georankopt_sum_visits - $georankopt_sum_prev ) / $georankopt_sum_prev ) : null;
    $georankopt_sum_comp   = (array) \GeoRankOpt\Competitor\GeoCompetitorAnalyzer::get_instance()->get_competitors();
    $georankopt_sum_ctotal = count( $georankopt_sum_comp );
    $georankopt_sum_cllms  = count( array_filter( $georankopt_sum_comp, function ( $georankopt_c ) {
        return 'found' === ( $georankopt_c['results']['llms.txt']['status'] ?? '' );
    } ) );
    $georankopt_sum_own    = file_exists( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'llms.txt' );
    $georankopt_sum_max    = \GeoRankOpt\Competitor\GeoCompetitorAnalyzer::get_instance()->get_max( false );
    // Arquivos para IA: o mesmo resultado da seção Visibilidade, abaixo.
    $georankopt_sum_vis    = (array) ( get_option( 'georankopt_site_visibility', [] )['results'] ?? [] );
    $georankopt_sum_fkeys  = [ 'llm-full.txt', 'llms.txt', 'ai.txt', 'robots.txt' ];
    $georankopt_sum_ffound = count( array_filter( $georankopt_sum_fkeys, function ( $georankopt_f ) use ( $georankopt_sum_vis ) {
        return 'found' === ( $georankopt_sum_vis[ $georankopt_f ]['status'] ?? '' );
    } ) );
    ?>
    <div class="geo-section-heading" style="margin-bottom:12px;">
        <h2 class="geo-section-heading-title">
            <span class="dashicons dashicons-chart-area"></span>
            <?php esc_html_e( 'Summary', 'geo-rank-optimizer' ); ?>
        </h2>
    </div>
    <div class="geo-bt-grid geo-sum-grid">
        <a class="geo-bt-kpi-card geo-sum-card" href="<?php echo esc_url( admin_url( 'admin.php?page=geo-rank-optimizer&tab=bot-tracker' ) ); ?>">
            <p class="geo-bt-kpi-label"><span class="geo-bt-dot" style="background:#7c3aed"></span><?php esc_html_e( 'AI visits', 'geo-rank-optimizer' ); ?></p>
            <p class="geo-bt-kpi-value"><?php echo esc_html( number_format_i18n( $georankopt_sum_visits ) ); ?></p>
            <p class="geo-sum-sub">
                <?php
                if ( null === $georankopt_sum_trend ) {
                    esc_html_e( 'Last 7 days', 'geo-rank-optimizer' );
                } else {
                    $georankopt_sum_cls = $georankopt_sum_trend >= 0 ? 'is-up' : 'is-down';
                    echo '<span class="' . esc_attr( $georankopt_sum_cls ) . '">';
                    /* translators: %s: change in percent, such as +12%. */
                    printf( esc_html__( '%s vs the previous 7 days', 'geo-rank-optimizer' ), esc_html( ( $georankopt_sum_trend > 0 ? '+' : '' ) . $georankopt_sum_trend . '%' ) );
                    echo '</span>';
                }
                ?>
            </p>
            <p class="geo-sum-link"><?php esc_html_e( 'AI Bot Tracker', 'geo-rank-optimizer' ); ?> &rarr;</p>
        </a>
        <a class="geo-bt-kpi-card geo-sum-card" href="<?php echo esc_url( admin_url( 'admin.php?page=geo-rank-optimizer&tab=settings' ) ); ?>">
            <p class="geo-bt-kpi-label"><span class="geo-bt-dot" style="background:#b45309"></span><?php esc_html_e( 'AI files', 'geo-rank-optimizer' ); ?></p>
            <?php if ( empty( $georankopt_sum_vis ) ) : ?>
            <p class="geo-bt-kpi-value">&ndash;</p>
            <p class="geo-sum-sub"><?php esc_html_e( 'Click Update in AI Agent Visibility', 'geo-rank-optimizer' ); ?></p>
            <?php else : ?>
            <p class="geo-bt-kpi-value">
                <?php
                /* translators: 1: files found, 2: files checked. */
                printf( esc_html__( '%1$d of %2$d', 'geo-rank-optimizer' ), (int) $georankopt_sum_ffound, (int) count( $georankopt_sum_fkeys ) );
                ?>
            </p>
            <p class="geo-sum-sub"><?php echo esc_html( implode( ', ', $georankopt_sum_fkeys ) ); ?></p>
            <?php endif; ?>
            <p class="geo-sum-link"><?php esc_html_e( 'Settings', 'geo-rank-optimizer' ); ?> &rarr;</p>
        </a>
        <a class="geo-bt-kpi-card geo-sum-card" href="<?php echo esc_url( admin_url( 'admin.php?page=geo-rank-optimizer&tab=competitors' ) ); ?>">
            <p class="geo-bt-kpi-label"><span class="geo-bt-dot" style="background:#0f766e"></span><?php esc_html_e( 'Competitors', 'geo-rank-optimizer' ); ?></p>
            <?php if ( 0 === $georankopt_sum_ctotal ) : ?>
            <p class="geo-bt-kpi-value">
                <?php
                /* translators: 1: competitors registered, 2: maximum allowed. */
                printf( esc_html__( '%1$d of %2$d', 'geo-rank-optimizer' ), 0, (int) $georankopt_sum_max );
                ?>
            </p>
            <p class="geo-sum-sub"><?php esc_html_e( 'No competitor added yet', 'geo-rank-optimizer' ); ?></p>
            <?php else : ?>
            <p class="geo-bt-kpi-value">
                <?php
                /* translators: 1: competitors registered, 2: maximum allowed. */
                printf( esc_html__( '%1$d of %2$d', 'geo-rank-optimizer' ), (int) $georankopt_sum_ctotal, (int) $georankopt_sum_max );
                ?>
            </p>
            <p class="geo-sum-sub">
                <?php
                /* translators: %d: number of competitors that have llms.txt. */
                echo esc_html( sprintf( _n( '%d has llms.txt', '%d have llms.txt', (int) $georankopt_sum_cllms, 'geo-rank-optimizer' ), (int) $georankopt_sum_cllms ) );
                echo ' &middot; ';
                echo $georankopt_sum_own ? esc_html__( 'you have it', 'geo-rank-optimizer' ) : esc_html__( 'you do not', 'geo-rank-optimizer' );
                ?>
            </p>
            <?php endif; ?>
            <p class="geo-sum-link"><?php esc_html_e( 'Competitors', 'geo-rank-optimizer' ); ?> &rarr;</p>
        </a>
    </div>

    <!-- ══ Visibilidade para Agentes de IA (linha inteira, topo do dashboard) ══ -->
    <?php
    $georankopt_site_visibility = get_option( 'georankopt_site_visibility', [] );
    $georankopt_vis_analyzed    = ! empty( $georankopt_site_visibility['analyzed'] ) ? $georankopt_site_visibility['analyzed'] : 0;
    $georankopt_vis_results     = ! empty( $georankopt_site_visibility['results'] )  ? $georankopt_site_visibility['results']  : [];

    $georankopt_vis_files = [
        'llm-full.txt'  => [ 'label' => 'llm-full.txt',          'badge' => '',    'badge_cls' => '' ],
        'llms.txt'      => [ 'label' => 'llms.txt',               'badge' => '',    'badge_cls' => '' ],
        'llms-shop.txt' => [ 'label' => 'llms-shop.txt',          'badge' => 'WOO', 'badge_cls' => 'geo-badge-woo' ],
        'ai.txt'        => [ 'label' => 'ai.txt',                 'badge' => '',    'badge_cls' => '' ],
        'robots.txt'    => [ 'label' => 'robots.txt',             'badge' => 'IA',  'badge_cls' => 'geo-badge-ia' ],
        'agent.json'    => [ 'label' => '.well-known/agent.json', 'badge' => 'ACP', 'badge_cls' => 'geo-badge-emerging' ],
        'ucp'           => [ 'label' => '.well-known/ucp',        'badge' => 'UCP', 'badge_cls' => 'geo-badge-emerging' ],
    ];

    $georankopt_status_map_vis = [
        'found'    => [ 'icon' => 'dashicons-yes-alt',       'cls' => 'geo-status-found'   ],
        'missing'  => [ 'icon' => 'dashicons-dismiss',        'cls' => 'geo-status-missing' ],
        'blocked'  => [ 'icon' => 'dashicons-lock',           'cls' => 'geo-status-blocked' ],
        'timeout'  => [ 'icon' => 'dashicons-clock',          'cls' => 'geo-status-missing' ],
        'dns'      => [ 'icon' => 'dashicons-no-alt',         'cls' => 'geo-status-missing' ],
        'ssl'      => [ 'icon' => 'dashicons-warning',        'cls' => 'geo-status-warn'    ],
        'unknown'  => [ 'icon' => 'dashicons-minus',          'cls' => 'geo-status-missing' ],
        'soft404'  => [ 'icon' => 'dashicons-warning',        'cls' => 'geo-status-warn'    ],
    ];
    // Mensagens traduzidas em tempo de renderização (não usar $r['message'] que vem do banco)
    $georankopt_status_msg_vis = [
        'found'    => __( 'File found',    'geo-rank-optimizer' ),
        'missing'  => __( 'File not found','geo-rank-optimizer' ),
        'blocked'  => __( 'Access blocked by server (403)', 'geo-rank-optimizer' ),
        'timeout'  => __( 'Timeout',       'geo-rank-optimizer' ),
        'dns'      => __( 'Domain not found', 'geo-rank-optimizer' ),
        'ssl'      => __( 'SSL error',     'geo-rank-optimizer' ),
        'unknown'  => __( 'Unknown status','geo-rank-optimizer' ),
        'soft404'  => __( 'Invalid file (soft-404)', 'geo-rank-optimizer' ),
    ];
    ?>
    <div class="geo-section-heading geo-section-heading--action">
        <h2 class="geo-section-heading-title">
            <span class="dashicons dashicons-media-text"></span>
            <?php echo esc_html( __( 'AI Agent Visibility', 'geo-rank-optimizer' ) ); ?>
        </h2>
        <button type="button" id="geo-refresh-visibility" class="geo-diag-btn geo-diag-btn--outline">
            <span class="dashicons dashicons-update" style="font-size:13px;width:13px;height:13px;"></span>
            <?php esc_html_e( 'Update', 'geo-rank-optimizer' ); ?>
        </button>
    </div>
    <p class="section-description geo-vis-desc"><?php esc_html_e( 'Check if your site is visible and accessible to AI models like ChatGPT, Claude, Gemini and Perplexity.', 'geo-rank-optimizer' ); ?>
                    <?php
                    $georankopt_ai_files_missing = ! empty( $georankopt_vis_results ) &&
                        ( ( $georankopt_vis_results['llm-full.txt']['status'] ?? '' ) !== 'found' ) &&
                        ( ( $georankopt_vis_results['llms.txt']['status']     ?? '' ) !== 'found' ) &&
                        ( ( $georankopt_vis_results['ai.txt']['status']       ?? '' ) !== 'found' );
                    if ( $georankopt_ai_files_missing ) :
                        $georankopt_no_files_locale = get_locale();
                        $georankopt_no_files_texts  = [
                            'pt_BR' => 'Clique em Configuração e crie Arquivos para IA.',
                            'es_ES' => 'Haz clic en Configuración y crea Archivos para IA.',
                            'fr_FR' => 'Cliquez sur Configuration et créez des Fichiers pour l\'IA.',
                            'de_DE' => 'Klicken Sie auf Einstellungen und erstellen Sie KI-Dateien.',
                        ];
                        $georankopt_no_files_msg = $georankopt_no_files_texts[ $georankopt_no_files_locale ] ?? 'Click on Settings and create AI Files.';
                    ?>
                    <span style="font-size:12px;color:#f7194e;font-weight:500;display:inline-flex;align-items:center;gap:4px;">
                        <span class="dashicons dashicons-warning" style="font-size:14px;width:14px;height:14px;"></span>
                        <?php echo esc_html( $georankopt_no_files_msg ); ?>
                    </span>
                    <?php endif; ?>
    </p>
    <div class="geo-vis-card">
            <div id="geo-visibility-body">
                <?php if ( empty( $georankopt_vis_results ) ) : ?>
                    <p style="font-size:12px;color:var(--md-on-surface-light);margin:12px 0 4px;">
                        <span class="dashicons dashicons-search" style="font-size:13px;width:13px;height:13px;vertical-align:middle;"></span>
                        <?php
                        $georankopt_click_update_texts = [
                            'pt_BR' => 'Clique em "Atualizar" para analisar este site.',
                            'es_ES' => 'Haz clic en "Actualizar" para analizar este sitio.',
                            'fr_FR' => 'Cliquez sur "Mettre à jour" pour analyser ce site.',
                            'de_DE' => 'Klicken Sie auf "Aktualisieren", um diese Website zu analysieren.',
                        ];
                        $georankopt_click_update_locale = get_locale();
                        echo esc_html( $georankopt_click_update_texts[ $georankopt_click_update_locale ] ?? 'Click "Update" to analyze this site.' );
                        ?>
                    </p>
                <?php else : ?>
                    <div class="geo-visibility-grid">

                        <!-- Linha 1: arquivos TXT padrão + WooCommerce -->
                        <?php
                        $georankopt_vis_txt_files = [ 'llm-full.txt', 'llms.txt', 'llms-shop.txt', 'ai.txt' ];
                        ?>
                        <div class="geo-competitor-files geo-visibility-files">
                            <?php foreach ( $georankopt_vis_txt_files as $georankopt_f ) :
                                $georankopt_fm = $georankopt_vis_files[ $georankopt_f ];
                                $georankopt_r  = $georankopt_vis_results[ $georankopt_f ] ?? [ 'status' => 'missing', 'message' => '', 'code' => 0 ];
                                $georankopt_m  = $georankopt_status_map_vis[ $georankopt_r['status'] ] ?? $georankopt_status_map_vis['unknown'];
                                $georankopt_code_str = ! empty( $georankopt_r['code'] ) ? ' (' . intval( $georankopt_r['code'] ) . ')' : '';
                                ?>
                                <div class="geo-competitor-file-row <?php echo esc_attr( $georankopt_m['cls'] ); ?>">
                                    <div class="geo-file-left">
                                        <span class="dashicons <?php echo esc_attr( $georankopt_m['icon'] ); ?> geo-file-status-icon"></span>
                                        <span class="geo-file-name"><?php echo esc_html( $georankopt_fm['label'] ); ?>
                                            <?php if ( $georankopt_fm['badge'] ) : ?>
                                                <span class="<?php echo esc_attr( $georankopt_fm['badge_cls'] ); ?>"><?php echo esc_html( $georankopt_fm['badge'] ); ?></span>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <span class="geo-file-label"><?php echo esc_html( ( $georankopt_status_msg_vis[ $georankopt_r['status'] ] ?? $georankopt_r['message'] ) . $georankopt_code_str ); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Linha 2: robots.txt (com detalhes de bots) + protocolos emergentes -->
                        <div class="geo-competitor-files geo-visibility-files">

                            <?php
                            // robots.txt
                            $georankopt_r_robots   = $georankopt_vis_results['robots.txt'] ?? [ 'status' => 'missing' ];
                            $georankopt_directives = $georankopt_r_robots['directives'] ?? [];
                            $georankopt_blocked    = array_filter( $georankopt_directives, fn($georankopt_d) => $georankopt_d['status'] === 'blocked' );
                            $georankopt_allowed    = array_filter( $georankopt_directives, fn($georankopt_d) => $georankopt_d['status'] === 'allowed' );
                            ?>
                            <div class="geo-vis-robots-wrap">
                                <?php if ( $georankopt_r_robots['status'] === 'missing' ) : ?>
                                    <div class="geo-competitor-file-row geo-status-missing">
                                        <div class="geo-file-left">
                                            <span class="dashicons dashicons-dismiss geo-file-status-icon"></span>
                                            <span class="geo-file-name">robots.txt <span class="geo-badge-ia">IA</span></span>
                                        </div>
                                        <span class="geo-file-label"><?php esc_html_e( 'File not found', 'geo-rank-optimizer' ); ?></span>
                                    </div>
                                <?php else : ?>
                                    <div class="geo-competitor-file-row geo-status-robots">
                                        <div class="geo-file-left">
                                            <span class="dashicons dashicons-shield-alt geo-file-status-icon"></span>
                                            <span class="geo-file-name">robots.txt <span class="geo-badge-ia">IA</span></span>
                                        </div>
                                        <span class="geo-file-label geo-robots-summary">
                                            <?php if ( empty( $georankopt_directives ) ) : ?>
                                                <?php esc_html_e( 'No AI directives', 'geo-rank-optimizer' ); ?>
                                            <?php else :
                                                $georankopt_n_blocked = count( $georankopt_blocked );
                                                $georankopt_n_allowed = count( $georankopt_allowed ); ?>
                                                <?php if ( $georankopt_n_blocked > 0 ) : ?>
                                                    <span class="geo-robots-blocked"><?php echo esc_html( sprintf( /* translators: %d: number of blocked bots */ _n( '%d bot blocked', '%d bots blocked', $georankopt_n_blocked, 'geo-rank-optimizer' ), $georankopt_n_blocked ) ); ?></span>
                                                <?php endif; ?>
                                                <?php if ( $georankopt_n_allowed > 0 ) : ?>
                                                    <span class="geo-robots-allowed"><?php echo esc_html( sprintf( /* translators: %d: number of allowed bots */ _n( '%d bot allowed', '%d bots allowed', $georankopt_n_allowed, 'geo-rank-optimizer' ), $georankopt_n_allowed ) ); ?></span>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <?php if ( ! empty( $georankopt_directives ) ) : ?>
                                    <div class="geo-robots-details" style="margin-left:20px;margin-top:4px;display:flex;flex-wrap:wrap;gap:3px;">
                                        <?php foreach ( $georankopt_directives as $georankopt_bot => $georankopt_d ) : ?>
                                        <span class="geo-robots-bot <?php echo esc_attr( $georankopt_d['status'] === 'blocked' ? 'geo-bot-blocked' : 'geo-bot-allowed' ); ?>"
                                              title="<?php echo esc_attr( $georankopt_d['owner'] ); ?>">
                                            <?php echo esc_html( $georankopt_bot ); ?>
                                        </span>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>

                            <?php
                            // Protocolos emergentes: agent.json + ucp
                            foreach ( [ 'agent.json', 'ucp' ] as $georankopt_f ) :
                                $georankopt_r           = $georankopt_vis_results[ $georankopt_f ] ?? [ 'status' => 'missing' ];
                                $georankopt_badge_label = $georankopt_f === 'agent.json' ? 'ACP' : 'UCP';
                                $georankopt_label_name  = $georankopt_f === 'agent.json' ? '.well-known/agent.json' : '.well-known/ucp';
                                $georankopt_row_cls     = $georankopt_r['status'] === 'found' ? 'geo-status-found' : 'geo-status-missing';
                                $georankopt_icon        = $georankopt_r['status'] === 'found' ? 'dashicons-yes-alt' : 'dashicons-dismiss';
                            ?>
                                <div class="geo-competitor-file-row <?php echo esc_attr( $georankopt_row_cls ); ?>">
                                    <div class="geo-file-left">
                                        <span class="dashicons <?php echo esc_attr( $georankopt_icon ); ?> geo-file-status-icon"></span>
                                        <span class="geo-file-name"><?php echo esc_html( $georankopt_label_name ); ?> <span class="geo-badge-emerging"><?php echo esc_html( $georankopt_badge_label ); ?></span></span>
                                    </div>
                                    <span class="geo-file-label"><?php
                    if ( $georankopt_r['status'] === 'found' ) {
                        esc_html_e( 'Found', 'geo-rank-optimizer' );
                    } else {
                        esc_html_e( 'Not found', 'geo-rank-optimizer' );
                    }
                    ?></span>
                                </div>
                            <?php endforeach; ?>

                        </div>

                        <?php if ( $georankopt_vis_analyzed ) :
                            $georankopt_ts = date_i18n( get_option('date_format') . ' ' . get_option('time_format'), $georankopt_vis_analyzed ); ?>
                            <p class="geo-competitor-timestamp geo-visibility-timestamp">
                                <span class="dashicons dashicons-calendar-alt"></span>
                                <?php echo esc_html( $georankopt_ts ); ?>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
    </div>

    <!-- ── Título: Dashboard para Posts ── -->
    <div class="geo-section-heading">
        <h2 class="geo-section-heading-title">
            <span class="dashicons dashicons-admin-post"></span>
            <?php echo esc_html( __( 'Posts Dashboard', 'geo-rank-optimizer' ) ); ?>
        </h2>
    </div>

    <div class="geo-bt-grid geo-dash-kpis" id="geo-dashboard-grid">
        <!-- Card: Total de Posts -->
        <div class="geo-bt-kpi-card">
            <p class="geo-bt-kpi-label"><span class="geo-bt-dot" style="background:#7c3aed"></span><?php echo esc_html(__('Total Posts', 'geo-rank-optimizer')); ?></p>
            <p class="geo-bt-kpi-value card-value" data-stat="total_posts"><span class="geo-stat-loading"></span></p>
        </div>

        <!-- Card: Posts Analisados -->
        <div class="geo-bt-kpi-card">
            <p class="geo-bt-kpi-label"><span class="geo-bt-dot" style="background:#2563eb"></span><?php echo esc_html(__('Analyzed Posts', 'geo-rank-optimizer')); ?></p>
            <p class="geo-bt-kpi-value card-value" data-stat="analyzed"><span class="geo-stat-loading"></span></p>
        </div>

        <!-- Card: Não Analisados -->
        <div class="geo-bt-kpi-card">
            <p class="geo-bt-kpi-label"><span class="geo-bt-dot" style="background:#0f766e"></span><?php echo esc_html(__('Not Analyzed', 'geo-rank-optimizer')); ?></p>
            <p class="geo-bt-kpi-value card-value" data-stat="not_analyzed"><span class="geo-stat-loading"></span></p>
        </div>

        <!-- Card: Score Médio -->
        <div class="geo-bt-kpi-card">
            <p class="geo-bt-kpi-label"><span class="geo-bt-dot" style="background:#b45309"></span><?php echo esc_html(__('Average Score', 'geo-rank-optimizer')); ?></p>
            <p class="geo-bt-kpi-value card-value" data-stat="avg_score"><span class="geo-stat-loading"></span></p>
        </div>
    </div>

    <!-- ── Linha: Distribuição de Scores | Estatísticas ── -->
    <div class="dashboard-row geo-row-two-cols geo-row-dist-stats">

        <!-- Gráfico de Distribuição -->
        <div class="dashboard-section">
            <h3><?php echo esc_html(__('Score Distribution', 'geo-rank-optimizer')); ?></h3>
            <div class="chart-container" style="position:relative;">
                <div id="geo-chart-loading" class="geo-section-loader">
                    <div class="geo-loader-ring"><div></div><div></div><div></div><div></div></div>
                </div>
                <canvas id="georankopt-distribution-chart" style="opacity:0;transition:opacity 0.3s;"></canvas>
            </div>
        </div>

        <!-- Estatísticas de Scores -->
        <div class="dashboard-section">
            <h3><?php echo esc_html(__('Statistics', 'geo-rank-optimizer')); ?></h3>
            <div class="stats-list">
                <div class="stat-item excellent">
                    <span class="stat-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                            <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" stroke="#4caf50" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span class="stat-label"><?php echo esc_html(__('Excellent (80+)', 'geo-rank-optimizer')); ?></span>
                    <span class="stat-value" data-stat="excellent"><span class="geo-stat-loading"></span></span>
                </div>
                <div class="stat-item good">
                    <span class="stat-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                            <path d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" stroke="#ff9800" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span class="stat-label"><?php echo esc_html(__('Good (50-79)', 'geo-rank-optimizer')); ?></span>
                    <span class="stat-value" data-stat="good"><span class="geo-stat-loading"></span></span>
                </div>
                <div class="stat-item needs-improvement">
                    <span class="stat-icon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none">
                            <path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" stroke="#f44336" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </span>
                    <span class="stat-label"><?php echo esc_html(__('Needs Improvement (<50)', 'geo-rank-optimizer')); ?></span>
                    <span class="stat-value" data-stat="needs_improvement"><span class="geo-stat-loading"></span></span>
                </div>
            </div>
        </div>

    </div>

    <!-- ── Linha: Score ao Longo do Tempo ── -->
    <div class="dashboard-row geo-row-full geo-row-history">
        <div class="dashboard-section">
            <h3><?php echo esc_html(__('Score Over Time', 'geo-rank-optimizer')); ?></h3>
            <div class="chart-container" style="position:relative;min-height:220px;">
                <div id="geo-history-loading" class="geo-section-loader">
                    <div class="geo-loader-ring"><div></div><div></div><div></div><div></div></div>
                </div>
                <canvas id="geo-history-chart" style="opacity:0;transition:opacity 0.3s;"></canvas>
            </div>
        </div>
    </div>

    <!-- ── Segunda linha: Posts de Menor e Maior Pontuação lado a lado ── -->
    <div class="dashboard-row geo-row-two-cols">

        <!-- Posts de Menor Pontuação -->
        <div class="dashboard-section">
            <h3><?php echo esc_html(__('Lowest Score Posts', 'geo-rank-optimizer')); ?></h3>
            <div id="geo-urgent-body" class="geo-urgent-list">
                <div class="geo-section-loader" style="position:relative;height:180px;">
                    <div class="geo-loader-ring"><div></div><div></div><div></div><div></div></div>
                </div>
            </div>
        </div>

        <!-- Posts de Maior Pontuação -->
        <div class="dashboard-section">
            <h3><?php echo esc_html(__('Highest Score Posts', 'geo-rank-optimizer')); ?></h3>
            <div id="geo-top-body" class="geo-urgent-list">
                <div class="geo-section-loader" style="position:relative;height:180px;">
                    <div class="geo-loader-ring"><div></div><div></div><div></div><div></div></div>
                </div>
            </div>
        </div>

    </div>


    <!-- ── Botão Exportar & Compartilhar ── -->
    <div class="geo-dashboard-footer" style="position:relative;z-index:999;">
        <button type="button" class="geo-btn-export-pdf geo-btn-share-dashboard" data-scope="posts" style="cursor:pointer !important;position:relative;z-index:999;">
            <span class="dashicons dashicons-share geo-btn-icon"></span>
            <?php echo esc_html( __( 'Export & Share', 'geo-rank-optimizer' ) ); ?>
        </button>
        <div class="geo-share-link-box geo-share-link-box-posts" style="display:none;margin-top:10px;">
            <input type="text" class="geo-share-link-input" readonly style="width:100%;padding:6px 8px;font-size:12px;border:1px solid #ddd;border-radius:4px;" />
            <p class="geo-share-link-hint" style="font-size:11px;color:#6b7280;margin:4px 0 0;">
                <?php echo esc_html( __( 'Public link — valid for 7 days. Anyone with this link can view the dashboard.', 'geo-rank-optimizer' ) ); ?>
            </p>
        </div>
    </div>

</div>


<!-- Styles moved to admin-modern.css for Material Design consistency -->

</div><!-- .geo-dashboards-wrapper -->
