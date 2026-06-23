<?php
/**
 * Template: Análise do Concorrente
 */
if ( ! defined( 'ABSPATH' ) ) exit;

use GeoRankOpt\Competitor\GeoCompetitorAnalyzer;

$georankopt_analyzer    = GeoCompetitorAnalyzer::get_instance();
$georankopt_competitors = $georankopt_analyzer->get_competitors();
$georankopt_max         = GeoCompetitorAnalyzer::MAX;
$georankopt_nonce       = wp_create_nonce( 'georankopt_competitor_nonce' );
$georankopt_files       = [ 'llm-full.txt', 'llms.txt', 'llms-shop.txt', 'ai.txt', 'robots.txt', 'agent.json', 'ucp' ];
$georankopt_count       = count( $georankopt_competitors );

$georankopt_status_map = [
    'found'     => [ 'icon' => 'dashicons-yes-alt',    'cls' => 'geo-status-found'   ],
    'missing'   => [ 'icon' => 'dashicons-dismiss',     'cls' => 'geo-status-missing' ],
    'blocked'   => [ 'icon' => 'dashicons-lock',        'cls' => 'geo-status-blocked' ],
    'timeout'   => [ 'icon' => 'dashicons-clock',       'cls' => 'geo-status-warn'    ],
    'ratelimit' => [ 'icon' => 'dashicons-warning',     'cls' => 'geo-status-warn'    ],
    'servererr' => [ 'icon' => 'dashicons-warning',     'cls' => 'geo-status-warn'    ],
    'dns'       => [ 'icon' => 'dashicons-no-alt',      'cls' => 'geo-status-missing' ],
    'ssl'       => [ 'icon' => 'dashicons-shield',      'cls' => 'geo-status-warn'    ],
    'unknown'   => [ 'icon' => 'dashicons-editor-help', 'cls' => 'geo-status-warn'    ],
    'error'     => [ 'icon' => 'dashicons-warning',     'cls' => 'geo-status-warn'    ],
    'soft404'   => [ 'icon' => 'dashicons-warning',     'cls' => 'geo-status-warn'    ],
];
$georankopt_status_msg = [
    'found'     => __( 'File found',    'geo-rank-optimizer' ),
    'missing'   => __( 'File not found','geo-rank-optimizer' ),
    'blocked'   => __( 'Access blocked by server (403)', 'geo-rank-optimizer' ),
    'timeout'   => __( 'Timeout',       'geo-rank-optimizer' ),
    'ratelimit' => __( 'Rate limited',  'geo-rank-optimizer' ),
    'servererr' => __( 'Server error',  'geo-rank-optimizer' ),
    'dns'       => __( 'Domain not found', 'geo-rank-optimizer' ),
    'ssl'       => __( 'SSL error',     'geo-rank-optimizer' ),
    'unknown'   => __( 'Unknown status','geo-rank-optimizer' ),
    'error'     => __( 'Unknown status','geo-rank-optimizer' ),
    'soft404'   => __( 'Invalid file (soft-404)', 'geo-rank-optimizer' ),
];

$georankopt_file_meta = [
    'llm-full.txt'  => [ 'label' => 'llm-full.txt',  'badge' => '',    'badge_cls' => '' ],
    'llms.txt'      => [ 'label' => 'llms.txt',       'badge' => '',    'badge_cls' => '' ],
    'llms-shop.txt' => [ 'label' => 'llms-shop.txt',  'badge' => 'WOO', 'badge_cls' => 'geo-badge-woo' ],
    'ai.txt'        => [ 'label' => 'ai.txt',          'badge' => '',    'badge_cls' => '' ],
    'robots.txt'    => [ 'label' => 'robots.txt',      'badge' => 'IA',  'badge_cls' => 'geo-badge-ia' ],
    'agent.json'    => [ 'label' => 'agent.json',      'badge' => 'ACP', 'badge_cls' => 'geo-badge-emerging' ],
    'ucp'           => [ 'label' => '.well-known/ucp', 'badge' => 'UCP', 'badge_cls' => 'geo-badge-emerging' ],
];
?>


<div class="georankopt-configuracao">

    <div class="configuracao-header" style="flex-direction:column;align-items:flex-start;gap:12px;">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;width:100%;flex-wrap:wrap;gap:12px;">
            <div>
                <h2><?php esc_html_e( 'Competitor Analysis', 'geo-rank-optimizer' ); ?></h2>
                <p class="section-description" style="margin:0;">
                    <?php esc_html_e( 'Check if your competitors have GEO optimization files, AI directives in robots.txt and emerging protocols ACP and UCP.', 'geo-rank-optimizer' ); ?>
                </p>
            </div>
        </div>

        <?php if ( $georankopt_count < $georankopt_max ) : ?>
        <div class="geo-add-url-bar">
            <input type="url" id="geo-competitor-new-url" placeholder="https://competitor.com" autocomplete="off">
            <button type="button" class="button geo-btn-analyze-new" id="geo-btn-analyze-new">
                <span class="dashicons dashicons-search"></span>
                <?php esc_html_e( 'Analyze', 'geo-rank-optimizer' ); ?>
            </button>
            <span id="geo-analyzing-msg" style="display:none;font-size:12px;color:var(--md-on-surface-light);">
                <span class="dashicons dashicons-update geo-spin"></span>
                <?php esc_html_e( 'Analyzing...', 'geo-rank-optimizer' ); ?>
            </span>
        </div>
        <?php endif; ?>
    </div>

    <!-- Grid de cards -->
    <?php if ( empty( $georankopt_competitors ) ) : ?>
        <p class="section-description"><?php esc_html_e( 'No competitors added yet. Enter a URL above and click "Analyze".', 'geo-rank-optimizer' ); ?></p>
    <?php else : ?>
    <div class="geo-competitor-grid" id="geo-competitor-grid">
        <?php foreach ( $georankopt_competitors as $georankopt_i => $georankopt_comp ) : ?>
        <?php $georankopt_has_results = ! empty( $georankopt_comp['results'] ); ?>
        <div class="geo-competitor-grid-card geo-competitor-card" data-index="<?php echo absint( $georankopt_i ); ?>">
            <div class="geo-card-header">
                <span class="geo-card-url geo-competitor-url-text" title="<?php echo esc_attr( $georankopt_comp['url'] ); ?>">
                    <?php echo esc_html( $georankopt_comp['url'] ); ?>
                </span>
                <div class="geo-card-actions" style="position:relative;z-index:999;">
                    <button type="button" class="button geo-btn-analyze" data-index="<?php echo absint( $georankopt_i ); ?>"
                            style="height:28px !important;padding:0 10px !important;font-size:12px !important;cursor:pointer !important;position:relative;z-index:999;">
                        <span class="dashicons dashicons-search" style="font-size:12px !important;width:12px !important;height:12px !important;"></span>
                        <?php echo esc_html( $georankopt_has_results ? __( 'Re-analyze', 'geo-rank-optimizer' ) : __( 'Analyze', 'geo-rank-optimizer' ) ); ?>
                    </button>
                    <button type="button" class="button geo-btn-delete-competitor" data-index="<?php echo absint( $georankopt_i ); ?>"
                            title="<?php esc_attr_e( 'Remove', 'geo-rank-optimizer' ); ?>"
                            style="height:28px !important;padding:0 7px !important;border-color:transparent !important;background:transparent !important;box-shadow:none !important;color:var(--md-on-surface-light) !important;cursor:pointer !important;position:relative;z-index:999;">
                        <span class="dashicons dashicons-trash" style="font-size:13px !important;width:13px !important;height:13px !important;"></span>
                    </button>
                </div>
            </div>

            <div class="geo-competitor-results <?php echo esc_attr( $georankopt_has_results ? '' : 'geo-competitor-results-empty' ); ?>">
                <?php if ( $georankopt_has_results ) : ?>
                    <div class="geo-competitor-files">
                    <?php foreach ( $georankopt_files as $georankopt_f ) : ?>
                    <?php
                        $georankopt_r       = $georankopt_comp['results'][ $georankopt_f ] ?? [ 'status' => 'missing', 'message' => '', 'code' => 0 ];
                        $georankopt_m       = $georankopt_status_map[ $georankopt_r['status'] ] ?? $georankopt_status_map['unknown'];
                        $georankopt_fm  = $georankopt_file_meta[ $georankopt_f ] ?? [ 'label' => $georankopt_f, 'badge' => '', 'badge_cls' => '' ];
                    ?>
                    <?php if ( $georankopt_f === 'robots.txt' ) : ?>
                        <?php
                        $georankopt_directives = $georankopt_r['directives'] ?? [];
                        $georankopt_blocked    = array_filter( $georankopt_directives, fn( $georankopt_d ) => $georankopt_d['status'] === 'blocked' );
                        $georankopt_allowed    = array_filter( $georankopt_directives, fn( $georankopt_d ) => $georankopt_d['status'] === 'allowed' );
                        ?>
                        <?php if ( $georankopt_r['status'] === 'missing' ) : ?>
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
                                    <?php else : ?>
                                        <?php $georankopt_n_blocked = count( $georankopt_blocked ); $georankopt_n_allowed = count( $georankopt_allowed ); ?>
                                        <?php if ( $georankopt_n_blocked > 0 ) : ?>
                                            <span class="geo-robots-blocked"><?php /* translators: %d: number of blocked bots */ echo esc_html( sprintf( _n( '%d bot blocked', '%d bots blocked', $georankopt_n_blocked, 'geo-rank-optimizer' ), $georankopt_n_blocked ) ); ?></span>
                                        <?php endif; ?>
                                        <?php if ( $georankopt_n_allowed > 0 ) : ?>
                                            <span class="geo-robots-allowed"><?php /* translators: %d: number of allowed bots */ echo esc_html( sprintf( _n( '%d bot allowed', '%d bots allowed', $georankopt_n_allowed, 'geo-rank-optimizer' ), $georankopt_n_allowed ) ); ?></span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <?php if ( ! empty( $georankopt_directives ) ) : ?>
                            <div class="geo-robots-details" style="margin-left:20px;margin-bottom:2px;">
                                <?php foreach ( $georankopt_directives as $georankopt_bot => $georankopt_d ) : ?>
                                <span class="geo-robots-bot <?php echo esc_attr( $georankopt_d['status'] === 'blocked' ? 'geo-bot-blocked' : 'geo-bot-allowed' ); ?>"
                                      title="<?php echo esc_attr( $georankopt_d['owner'] ); ?>">
                                    <?php echo esc_html( $georankopt_bot ); ?>
                                </span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        <?php endif; ?>

                    <?php elseif ( $georankopt_f === 'agent.json' || $georankopt_f === 'ucp' ) : ?>
                        <?php
                        $georankopt_badge_label = $georankopt_f === 'agent.json' ? 'ACP' : 'UCP';
                        $georankopt_icon        = $georankopt_r['status'] === 'found' ? 'dashicons-yes-alt geo-status-found' : 'dashicons-dismiss';
                        $georankopt_row_cls     = $georankopt_r['status'] === 'found' ? 'geo-status-found' : 'geo-status-missing';
                        $georankopt_label_name  = $georankopt_f === 'agent.json' ? '.well-known/agent.json' : '.well-known/ucp';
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

                    <?php else : ?>
                        <?php $georankopt_code_str = ! empty( $georankopt_r['code'] ) ? ' (' . intval( $georankopt_r['code'] ) . ')' : ''; ?>
                        <div class="geo-competitor-file-row <?php echo esc_attr( $georankopt_m['cls'] ); ?>">
                            <div class="geo-file-left">
                                <span class="dashicons <?php echo esc_attr( $georankopt_m['icon'] ); ?> geo-file-status-icon"></span>
                                <span class="geo-file-name"><?php echo esc_html( $georankopt_f ); ?></span>
                            </div>
                            <span class="geo-file-label"><?php echo esc_html( ( $georankopt_status_msg[ $georankopt_r['status'] ] ?? $georankopt_r['message'] ) . ( $georankopt_r['status'] !== 'soft404' ? $georankopt_code_str : '' ) ); ?></span>
                        </div>

                    <?php endif; ?>
                    <?php endforeach; ?>
                    </div>
                    <?php if ( ! empty( $georankopt_comp['analyzed'] ) ) : ?>
                        <?php $georankopt_ts = date_i18n( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $georankopt_comp['analyzed'] ); ?>
                        <p class="geo-competitor-timestamp">
                            <span class="dashicons dashicons-calendar-alt"></span>
                            <?php echo esc_html( $georankopt_ts ); ?>
                        </p>
                    <?php endif; ?>
                <?php else : ?>
                    <p style="font-size:12px;color:var(--md-on-surface-light);margin:0;">
                        <span class="dashicons dashicons-search" style="font-size:13px;width:13px;height:13px;vertical-align:middle;"></span>
                        <?php esc_html_e( 'Click "Analyze"', 'geo-rank-optimizer' ); ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <!-- Legenda -->
    <div class="geo-legend-section">
        <h4 class="geo-legend-title">
            <span class="dashicons dashicons-info-outline"></span>
            <?php esc_html_e( 'What we check', 'geo-rank-optimizer' ); ?>
        </h4>
        <div class="geo-legend-grid">
            <div class="geo-legend-item">
                <span class="geo-legend-icon geo-legend-standard">TXT</span>
                <div>
                    <strong>llm-full.txt · llms.txt · ai.txt</strong>
                    <p><?php esc_html_e( 'Standard GEO files that help AI models understand your site\'s content and purpose. Having these files is the foundation of GEO optimization.', 'geo-rank-optimizer' ); ?></p>
                </div>
            </div>
            <div class="geo-legend-item">
                <span class="geo-legend-icon geo-legend-woo"><span class="geo-badge-woo" style="font-size:10px;margin:0;">WOO</span></span>
                <div>
                    <strong>llms-shop.txt <span class="geo-badge-woo">WOO</span></strong>
                    <?php
                    $georankopt_legend_woo_locale = get_locale();
                    $georankopt_legend_woo_texts  = [
                        'pt_BR' => 'Arquivo GEO específico para lojas WooCommerce. Lista produtos, categorias e informações de e-commerce para que IAs possam recomendar e indexar sua loja.',
                        'es_ES' => 'Archivo GEO específico para tiendas WooCommerce. Lista productos, categorías e información de e-commerce para que las IAs puedan recomendar e indexar tu tienda.',
                        'fr_FR' => 'Fichier GEO spécifique aux boutiques WooCommerce. Liste les produits, catégories et informations e-commerce pour que les IA puissent recommander et indexer votre boutique.',
                        'de_DE' => 'GEO-Datei speziell für WooCommerce-Shops. Listet Produkte, Kategorien und E-Commerce-Informationen auf, damit KIs Ihren Shop empfehlen und indexieren können.',
                    ];
                    $georankopt_legend_woo_txt = $georankopt_legend_woo_texts[ $georankopt_legend_woo_locale ] ?? 'WooCommerce-specific GEO file. Lists products, categories and e-commerce information so AI models can recommend and index your store.';
                    ?>
                    <p><?php echo esc_html( $georankopt_legend_woo_txt ); ?></p>
                </div>
            </div>
            <div class="geo-legend-item">
                <span class="geo-legend-icon geo-legend-robots"><span class="geo-badge-ia" style="font-size:10px;">IA</span></span>
                <div>
                    <strong>robots.txt <span class="geo-badge-ia">IA</span></strong>
                    <p><?php esc_html_e( 'We check if the site\'s robots.txt has directives for known AI crawlers (GPTBot, ClaudeBot, Google-Extended, PerplexityBot and others). Blocking these bots reduces AI visibility.', 'geo-rank-optimizer' ); ?></p>
                </div>
            </div>
            <div class="geo-legend-item">
                <span class="geo-legend-icon geo-legend-emerging"><span class="geo-badge-emerging" style="font-size:10px;">ACP</span></span>
                <div>
                    <strong>.well-known/agent.json <span class="geo-badge-emerging">ACP</span></strong>
                    <p><?php esc_html_e( 'Emerging protocol for AI agent discovery (Agent Communication Protocol). We only check if the file exists — the standard is still being defined.', 'geo-rank-optimizer' ); ?></p>
                </div>
            </div>
            <div class="geo-legend-item">
                <span class="geo-legend-icon geo-legend-emerging"><span class="geo-badge-emerging" style="font-size:10px;">UCP</span></span>
                <div>
                    <strong>.well-known/ucp <span class="geo-badge-emerging">UCP</span></strong>
                    <p><?php esc_html_e( 'Universal Commerce Protocol — Google\'s emerging standard for AI agent control and governance. We only check if the file exists — announced January 2026, not yet widespread.', 'geo-rank-optimizer' ); ?></p>
                </div>
            </div>
        </div>
    </div>

</div>

<?php
if ( ! isset( $georankopt_pro_badge_tpl ) ) {
    $georankopt_pro_badge_locale = get_locale();
    $georankopt_pro_badge_texts  = [
        'pt_BR' => 'Pro · %1$d de %2$d concorrentes',
        'es_ES' => 'Pro · %1$d de %2$d competidores',
        'fr_FR' => 'Pro · %1$d sur %2$d concurrents',
        'de_DE' => 'Pro · %1$d von %2$d Mitbewerbern',
    ];
    $georankopt_pro_badge_tpl = $georankopt_pro_badge_texts[ $georankopt_pro_badge_locale ] ?? 'Pro · %1$d of %2$d competitors';
}
?>
