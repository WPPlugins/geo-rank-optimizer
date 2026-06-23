<?php
/**
 * Template: Onboarding
 * @package GeoIaWp
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

$georankopt_ob_step     = isset( $_GET['step'] ) ? absint( $_GET['step'] ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading step param for onboarding navigation only
$georankopt_ob_step     = max( 1, min( 6, $georankopt_ob_step ) );
$georankopt_ob_url      = admin_url( 'admin.php?page=geo-rank-optimizer&tab=onboarding' );
$georankopt_ob_nonce    = wp_create_nonce( 'georankopt_nonce' );
$georankopt_ob_llmf     = file_exists( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'llm-full.txt' );
$georankopt_ob_llms     = file_exists( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'llms.txt' );
$georankopt_ob_ai       = file_exists( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'ai.txt' );
$georankopt_ob_rb       = \GeoRankOpt\Robots\GeoIaWpRobotsManager::get_instance()->get_robots_status();
$georankopt_ob_so       = (int) get_option( 'georankopt_enable_schema_organization', 1 );
$georankopt_ob_sp       = (int) get_option( 'georankopt_enable_schema_markup', 1 );
$georankopt_ob_og       = (int) get_option( 'georankopt_enable_open_graph', 1 );
$georankopt_ob_sl       = get_option( 'georankopt_social_links', [] );
$georankopt_ob_sc       = count( array_filter( $georankopt_ob_sl ) );
$georankopt_ob_steps    = [
    1 => __( 'Welcome', 'geo-rank-optimizer' ),
    2 => __( 'LLM Files', 'geo-rank-optimizer' ),
    3 => __( 'robots.txt', 'geo-rank-optimizer' ),
    4 => __( 'Visibility', 'geo-rank-optimizer' ),
    5 => __( 'Competitors', 'geo-rank-optimizer' ),
    6 => __( 'Done', 'geo-rank-optimizer' ),
];
?>
<div class="geo-onboarding-wrap">
    <div class="geo-ob-header">
        <img src="<?php echo esc_url( GEORANKOPT_ASSETS_DIR . 'images/geo-rank-optimizer-logo.svg' ); ?>" alt="GEO Rank Optimizer" class="geo-ob-logo" />
        <span class="geo-ob-title"><?php esc_html_e( 'Onboarding', 'geo-rank-optimizer' ); ?></span>
        <?php if ( $georankopt_ob_step < 6 ) : ?>
        <a href="<?php echo esc_url( admin_url( 'admin.php?page=geo-rank-optimizer&tab=dashboard' ) ); ?>" class="geo-ob-skip-all"><?php esc_html_e( 'Skip setup', 'geo-rank-optimizer' ); ?> →</a>
        <?php endif; ?>
    </div>
    <div class="geo-ob-progress">
        <?php foreach ( $georankopt_ob_steps as $georankopt_ob_n => $georankopt_ob_l ) :
            $georankopt_ob_c = 'geo-ob-step-dot';
            if ( $georankopt_ob_n < $georankopt_ob_step ) $georankopt_ob_c .= ' completed';
            elseif ( $georankopt_ob_n === $georankopt_ob_step ) $georankopt_ob_c .= ' active';
        ?>
            <?php if ( $georankopt_ob_n > 1 ) : ?><div class="geo-ob-step-line <?php echo esc_attr( $georankopt_ob_n <= $georankopt_ob_step ? 'completed' : '' ); ?>"></div><?php endif; ?>
            <div class="geo-ob-step-item">
                <div class="<?php echo esc_attr( $georankopt_ob_c ); ?>">
                    <?php if ( $georankopt_ob_n < $georankopt_ob_step ) : ?><span class="dashicons dashicons-yes"></span>
                    <?php else : echo esc_html( $georankopt_ob_n ); endif; ?>
                </div>
                <span class="geo-ob-step-label"><?php echo esc_html( $georankopt_ob_l ); ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="geo-ob-content">
        <?php if ( $georankopt_ob_step === 1 ) : ?>
        <div class="geo-ob-card">
            <div class="geo-ob-icon-big"><span class="dashicons dashicons-heart" style="font-size:48px;width:48px;height:48px;color:var(--md-primary);"></span></div>
            <h2><?php esc_html_e( 'Welcome to GEO Rank Optimizer', 'geo-rank-optimizer' ); ?></h2>
            <p class="geo-ob-desc"><?php esc_html_e( 'Let\'s set up your site to be found and cited by AI models like ChatGPT, Claude, Gemini, Perplexity and others. This will take about 2 minutes.', 'geo-rank-optimizer' ); ?></p>
            <div class="geo-ob-checklist">
                <div class="geo-ob-check-item"><span><?php esc_html_e( 'Generate LLM files so AIs can read your site', 'geo-rank-optimizer' ); ?></span></div>
                <div class="geo-ob-check-item"><span><?php esc_html_e( 'Configure robots.txt for AI crawlers', 'geo-rank-optimizer' ); ?></span></div>
                <div class="geo-ob-check-item"><span><?php esc_html_e( 'Check AI visibility and analyze recent posts', 'geo-rank-optimizer' ); ?></span></div>
                <div class="geo-ob-check-item"><span><?php esc_html_e( 'Add a competitor to track', 'geo-rank-optimizer' ); ?></span></div>
            </div>
            <div class="geo-ob-actions"><button type="button" onclick="window.location.href='<?php echo esc_url( add_query_arg( 'step', 2, $georankopt_ob_url ) ); ?>'" class="geo-ob-btn-primary"><?php esc_html_e( 'Get Started', 'geo-rank-optimizer' ); ?> →</button></div>
        </div>

        <?php elseif ( $georankopt_ob_step === 2 ) : ?>
        <div class="geo-ob-card">
            <h2><?php esc_html_e( 'Generate LLM Files', 'geo-rank-optimizer' ); ?></h2>
            <p class="geo-ob-desc"><?php esc_html_e( 'These files help AI models understand your site. They are the first thing AI crawlers look for.', 'geo-rank-optimizer' ); ?></p>
            <div class="geo-ob-file-list">
                <?php foreach ( [ 'llm-full.txt' => [ $georankopt_ob_llmf, __('Full site content for AIs','geo-rank-optimizer') ], 'llms.txt' => [ $georankopt_ob_llms, __('Site index for AIs','geo-rank-optimizer') ], 'ai.txt' => [ $georankopt_ob_ai, __('Technical sheet for AIs','geo-rank-optimizer') ] ] as $georankopt_ob_fname => $georankopt_ob_fdata ) :
                    $georankopt_ob_fid = 'geo-ob-file-' . str_replace( ['.txt','.', '-'], '', $georankopt_ob_fname );
                ?>
                <div class="geo-ob-file-item" id="<?php echo esc_attr( $georankopt_ob_fid ); ?>">
                    <div class="geo-ob-file-icon <?php echo esc_attr( $georankopt_ob_fdata[0] ? 'done' : '' ); ?>"><span class="dashicons <?php echo esc_attr( $georankopt_ob_fdata[0] ? 'dashicons-yes-alt' : 'dashicons-media-text' ); ?>"></span></div>
                    <div class="geo-ob-file-info"><strong><?php echo esc_html( $georankopt_ob_fname ); ?></strong><span><?php echo esc_html( $georankopt_ob_fdata[1] ); ?></span></div>
                    <span class="geo-ob-file-status <?php echo esc_attr( $georankopt_ob_fdata[0] ? 'done' : '' ); ?>"><?php
                        if ( $georankopt_ob_fdata[0] ) {
                            esc_html_e( 'Created', 'geo-rank-optimizer' );
                        } else {
                            esc_html_e( 'Pending', 'geo-rank-optimizer' );
                        }
                        ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <div class="geo-ob-actions" id="geo-ob-step2-actions">
                <button type="button" id="geo-ob-generate-all" class="geo-ob-btn-primary" data-nonce="<?php echo esc_attr( $georankopt_ob_nonce ); ?>"><span class="dashicons dashicons-update"></span> <?php esc_html_e('Generate All Files','geo-rank-optimizer'); ?></button>
                <a href="<?php echo esc_url( add_query_arg('step',3,$georankopt_ob_url) ); ?>" class="geo-ob-btn-skip"><?php esc_html_e('Skip','geo-rank-optimizer'); ?></a>
            </div>
            <div class="geo-ob-actions" style="display:none;" id="geo-ob-step2-next"><button type="button" onclick="window.location.href='<?php echo esc_url( add_query_arg('step',3,$georankopt_ob_url) ); ?>'" class="geo-ob-btn-primary"><?php esc_html_e('Continue','geo-rank-optimizer'); ?> →</button></div>
        </div>

        <?php elseif ( $georankopt_ob_step === 3 ) : ?>
        <div class="geo-ob-card">
            <h2><?php esc_html_e('Configure robots.txt','geo-rank-optimizer'); ?></h2>
            <p class="geo-ob-desc"><?php esc_html_e('Add explicit permissions in robots.txt so AI crawlers can access your LLM files.','geo-rank-optimizer'); ?></p>
            <div class="geo-ob-status-box" id="geo-ob-robots-status">
                <?php if ( $georankopt_ob_rb['has_geo_section'] ) : ?>
                    <span class="dashicons dashicons-yes-alt" style="color:var(--md-success);"></span><span><?php esc_html_e('robots.txt is already configured with GEO directives.','geo-rank-optimizer'); ?></span>
                <?php else : ?>
                    <span class="dashicons dashicons-clock" style="color:var(--md-warning);"></span><span><?php esc_html_e('robots.txt needs to be updated with GEO directives.','geo-rank-optimizer'); ?></span>
                <?php endif; ?>
            </div>
            <div class="geo-ob-actions">
                <?php if ( ! $georankopt_ob_rb['has_geo_section'] ) : ?>
                <button type="button" id="geo-ob-update-robots" class="geo-ob-btn-primary" data-nonce="<?php echo esc_attr( $georankopt_ob_nonce ); ?>"><span class="dashicons dashicons-update"></span> <?php esc_html_e('Update robots.txt','geo-rank-optimizer'); ?></button>
                <?php endif; ?>
                <button type="button" onclick="window.location.href='<?php echo esc_url( add_query_arg('step',4,$georankopt_ob_url) ); ?>'" class="<?php echo $georankopt_ob_rb['has_geo_section'] ? 'geo-ob-btn-primary' : 'geo-ob-btn-skip'; ?>"><?php echo $georankopt_ob_rb['has_geo_section'] ? esc_html__('Continue','geo-rank-optimizer').' →' : esc_html__('Skip','geo-rank-optimizer'); ?></button>
            </div>
        </div>

        <?php elseif ( $georankopt_ob_step === 4 ) : ?>
        <div class="geo-ob-card">
            <h2><?php esc_html_e('AI Visibility','geo-rank-optimizer'); ?></h2>
            <p class="geo-ob-desc"><?php esc_html_e('Check your site\'s visibility for AI engines and analyze your most recent posts.','geo-rank-optimizer'); ?></p>
            <div class="geo-ob-visibility-grid">
                <?php
                $georankopt_ob_vis_items = [
                    [ $georankopt_ob_sp, 'Schema Posts' ],
                    [ $georankopt_ob_so, 'Schema Organization' ],
                    [ $georankopt_ob_og, 'Open Graph' ],
                    [ $georankopt_ob_llmf, 'llm-full.txt' ],
                    [ $georankopt_ob_llms, 'llms.txt' ],
                    [ $georankopt_ob_ai, 'ai.txt' ],
                    [ $georankopt_ob_rb['has_geo_section'], 'robots.txt' ],
                    [ $georankopt_ob_sc > 0, __( 'Social Networks', 'geo-rank-optimizer' ) . ' (' . $georankopt_ob_sc . ')' ],
                ];
                foreach ( $georankopt_ob_vis_items as $georankopt_ob_vi ) : ?>
                <div class="geo-ob-vis-item <?php echo esc_attr( $georankopt_ob_vi[0] ? 'active' : '' ); ?>">
                    <span class="dashicons <?php echo esc_attr( $georankopt_ob_vi[0] ? 'dashicons-yes-alt' : 'dashicons-minus' ); ?>"></span>
                    <span><?php echo esc_html( $georankopt_ob_vi[1] ); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
            <?php
            $georankopt_ob_vt = 8;
            $georankopt_ob_va = (int)$georankopt_ob_sp + (int)$georankopt_ob_so + (int)$georankopt_ob_og + (int)$georankopt_ob_llmf + (int)$georankopt_ob_llms + (int)$georankopt_ob_ai + (int)$georankopt_ob_rb['has_geo_section'] + ($georankopt_ob_sc>0?1:0);
            $georankopt_ob_vp = round(($georankopt_ob_va/$georankopt_ob_vt)*100);
            ?>
            <div class="geo-ob-vis-score">
                <div class="geo-ob-vis-bar"><div class="geo-ob-vis-bar-fill" style="width:<?php echo esc_attr($georankopt_ob_vp); ?>%;"></div></div>
                <span class="geo-ob-vis-pct"><?php echo esc_html("$georankopt_ob_va/$georankopt_ob_vt — $georankopt_ob_vp%"); ?></span>
            </div>

            <div style="border-top:1px solid var(--md-secondary-light);padding-top:20px;margin-top:20px;">
                <h3 style="font-size:15px;font-weight:500;color:var(--md-on-surface);margin:0 0 8px;"><?php esc_html_e('Analyze Recent Posts','geo-rank-optimizer'); ?></h3>
                <p class="geo-ob-hint" style="margin-bottom:16px;"><?php esc_html_e('Run a GEO analysis on your 5 most recent posts to see their optimization score.','geo-rank-optimizer'); ?></p>
                <?php
                $georankopt_ob_rp = get_posts(['post_type'=>'post','post_status'=>'publish','posts_per_page'=>5,'orderby'=>'date','order'=>'DESC']);
                if ( ! empty( $georankopt_ob_rp ) ) : ?>
                <div class="geo-ob-file-list" id="geo-ob-posts-list">
                    <?php foreach ( $georankopt_ob_rp as $georankopt_ob_p ) :
                        $georankopt_ob_ps = get_post_meta( $georankopt_ob_p->ID, '_georankopt_ai_score', true );
                        $georankopt_ob_hs = ! empty($georankopt_ob_ps) && intval($georankopt_ob_ps) > 0;
                    ?>
                    <div class="geo-ob-file-item" data-post-id="<?php echo esc_attr($georankopt_ob_p->ID); ?>">
                        <div class="geo-ob-file-icon <?php echo esc_attr( $georankopt_ob_hs ? 'done' : '' ); ?>"><span class="dashicons <?php echo esc_attr( $georankopt_ob_hs ? 'dashicons-yes-alt' : 'dashicons-edit' ); ?>"></span></div>
                        <div class="geo-ob-file-info">
                            <strong><?php echo esc_html(wp_trim_words($georankopt_ob_p->post_title,8)); ?></strong>
                            <span class="geo-ob-post-score"><?php echo $georankopt_ob_hs ? esc_html("GEO Score: $georankopt_ob_ps/100") : esc_html__('Not analyzed yet','geo-rank-optimizer'); ?></span>
                        </div>
                        <span class="geo-ob-file-status <?php echo $georankopt_ob_hs ? 'done' : ''; ?>"><?php echo $georankopt_ob_hs ? esc_html("$georankopt_ob_ps/100") : '—'; ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="geo-ob-actions" style="margin-top:12px;position:relative;z-index:100;">
                    <button type="button" id="geo-ob-analyze-posts" class="geo-ob-btn-primary" data-nonce="<?php echo esc_attr($georankopt_ob_nonce); ?>" style="font-size:13px;padding:10px 24px;position:relative;z-index:100;">
                        <span class="dashicons dashicons-search"></span> <?php esc_html_e('Analyze 5 Posts','geo-rank-optimizer'); ?>
                    </button>
                </div>
                <?php else : ?>
                <p class="geo-ob-hint"><?php esc_html_e('No published posts found.','geo-rank-optimizer'); ?></p>
                <?php endif; ?>
            </div>
            <div class="geo-ob-actions" style="margin-top:24px;position:relative;z-index:100;">
                <button type="button" onclick="window.location.href='<?php echo esc_url(add_query_arg('step',5,$georankopt_ob_url)); ?>'" class="geo-ob-btn-primary" style="position:relative;z-index:100;"><?php esc_html_e('Continue','geo-rank-optimizer'); ?> →</button>
            </div>
        </div>

        <?php elseif ( $georankopt_ob_step === 5 ) :
            $georankopt_ob_existing_competitors = \GeoRankOpt\Competitor\GeoCompetitorAnalyzer::get_instance()->get_competitors();
            $georankopt_ob_has_competitors      = ! empty( $georankopt_ob_existing_competitors );
            $georankopt_ob_max                  = \GeoRankOpt\Competitor\GeoCompetitorAnalyzer::MAX;
        ?>
        <div class="geo-ob-card">
            <h2><?php esc_html_e('Track Competitor','geo-rank-optimizer'); ?></h2>
            <?php if ( $georankopt_ob_has_competitors ) : ?>
                <p class="geo-ob-desc" style="text-align:center;"><?php esc_html_e('You are already tracking a competitor. Manage this monitoring in the Competitors menu.','geo-rank-optimizer'); ?></p>
                <div class="geo-ob-competitor-existing" style="display:flex;flex-direction:column;align-items:center;gap:8px;margin:16px 0;">
                    <?php foreach ( $georankopt_ob_existing_competitors as $georankopt_ob_ec ) : ?>
                        <div class="geo-ob-comp-row geo-ob-comp-row--existing" style="display:flex;align-items:center;gap:8px;justify-content:center;">
                            <span class="dashicons dashicons-yes-alt" style="color:var(--md-success);"></span>
                            <span class="geo-ob-comp-url" style="font-weight:600;"><?php echo esc_html( $georankopt_ob_ec['url'] ); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="geo-ob-actions" style="justify-content:center;">
                    <button type="button" onclick="window.location.href='<?php echo esc_url(add_query_arg('step',6,$georankopt_ob_url)); ?>'" class="geo-ob-btn-primary"><?php esc_html_e('Continue','geo-rank-optimizer'); ?> →</button>
                </div>
            <?php else : ?>
                <p class="geo-ob-desc"><?php esc_html_e('Add a competitor URL to monitor their AI visibility compared to yours. You can add more later.','geo-rank-optimizer'); ?></p>
                <div class="geo-ob-competitor-fields" id="geo-ob-competitors">
                    <div class="geo-ob-comp-row"><span class="dashicons dashicons-admin-site-alt3"></span><input type="url" class="geo-ob-comp-input" placeholder="https://competitor.com" /></div>
                </div>
                <div class="geo-ob-actions">
                    <button type="button" id="geo-ob-save-competitors" class="geo-ob-btn-primary" data-nonce="<?php echo esc_attr($georankopt_ob_nonce); ?>"><?php esc_html_e('Save & Continue','geo-rank-optimizer'); ?> →</button>
                    <a href="<?php echo esc_url(add_query_arg('step',6,$georankopt_ob_url)); ?>" class="geo-ob-btn-skip"><?php esc_html_e('Skip','geo-rank-optimizer'); ?></a>
                </div>
            <?php endif; ?>
        </div>

        <?php elseif ( $georankopt_ob_step === 6 ) : ?>
        <?php update_option( 'georankopt_onboarding_done', true ); ?>
        <div class="geo-ob-card geo-ob-card-done">
            <div class="geo-ob-icon-big"><span class="dashicons dashicons-yes-alt" style="font-size:48px;width:48px;height:48px;color:var(--md-success);"></span></div>
            <h2><?php esc_html_e('Setup complete!','geo-rank-optimizer'); ?></h2>
            <p class="geo-ob-desc"><?php esc_html_e('Your site is now optimized to be found and cited by AI models. Head to the Dashboard to see your GEO Score and start optimizing your posts.','geo-rank-optimizer'); ?></p>
            <div class="geo-ob-done-summary">
                <div class="geo-ob-done-item <?php echo esc_attr( ($georankopt_ob_llmf&&$georankopt_ob_llms&&$georankopt_ob_ai)?'done':'' ); ?>"><span class="dashicons <?php echo esc_attr( ($georankopt_ob_llmf&&$georankopt_ob_llms&&$georankopt_ob_ai)?'dashicons-yes-alt':'dashicons-marker' ); ?>"></span> <?php esc_html_e('LLM Files','geo-rank-optimizer'); ?></div>
                <div class="geo-ob-done-item <?php echo esc_attr( $georankopt_ob_rb['has_geo_section']?'done':'' ); ?>"><span class="dashicons <?php echo esc_attr( $georankopt_ob_rb['has_geo_section']?'dashicons-yes-alt':'dashicons-marker' ); ?>"></span> robots.txt</div>
                <div class="geo-ob-done-item <?php echo esc_attr( ($georankopt_ob_so&&$georankopt_ob_og)?'done':'' ); ?>"><span class="dashicons <?php echo esc_attr( ($georankopt_ob_so&&$georankopt_ob_og)?'dashicons-yes-alt':'dashicons-marker' ); ?>"></span> <?php esc_html_e('AI Visibility','geo-rank-optimizer'); ?></div>
            </div>
            <div class="geo-ob-actions">
                <button type="button" onclick="window.location.href='<?php echo esc_url(admin_url('admin.php?page=geo-rank-optimizer&tab=dashboard')); ?>'" class="geo-ob-btn-primary"><?php esc_html_e('Go to Dashboard','geo-rank-optimizer'); ?> →</button>
                <a href="<?php echo esc_url(admin_url('admin.php?page=geo-rank-optimizer&tab=settings')); ?>" class="geo-ob-btn-skip"><?php esc_html_e('Go to Settings','geo-rank-optimizer'); ?></a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>
