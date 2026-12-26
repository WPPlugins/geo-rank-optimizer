<?php
/**
 * Template: Versão Pro (FREE build)
 * Página de upgrade para usuários da versão gratuita.
 * O FREE não contém GeoLicenseManager nem qualquer lógica de license check.
 * O upgrade é feito via checkout nativo do Freemius.
 *
 * @package GeoIaWp
 * @subpackage Templates
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

$georankopt_fs          = function_exists( 'georankopt_fs' ) ? georankopt_fs() : null;
$georankopt_upgrade_url = $georankopt_fs ? $georankopt_fs->get_upgrade_url() : 'https://alexbarbosa.com/geo-rank-optimizer-pro';
?>

<div class="geo-pro-page">

<!-- ── Upgrade page (FREE build) ───────────────────────────── -->


    <div class="geo-upgrade-hero geo-upgrade-hero--compact">
        <div class="geo-hero-inner">
            <div class="geo-hero-left">
                <div class="geo-upgrade-badge"><?php esc_html_e( 'PRO VERSION', 'geo-rank-optimizer' ); ?></div>
                <h2><?php esc_html_e( 'Unlock the full power of GEO Rank Optimizer', 'geo-rank-optimizer' ); ?></h2>
                <p class="geo-upgrade-guarantee">
                    &#128274; <?php esc_html_e( '30-day money-back guarantee · Secure checkout by Freemius', 'geo-rank-optimizer' ); ?>
                </p>
            </div>

            <?php
            // Campanha promocional. Cupom, desconto e prazo vêm todos do helper,
            // que é o ponto único de verdade. Fora da janela nada é renderizado.
            if ( \GeoRankOpt\Helpers\GeoIaWpHelpers::is_promo_active() ) :
                $georankopt_expires_at = \GeoRankOpt\Helpers\GeoIaWpHelpers::get_promo_ends_at();
                $georankopt_code       = \GeoRankOpt\Helpers\GeoIaWpHelpers::get_promo_code();
                $georankopt_pct        = (int) \GeoRankOpt\Helpers\GeoIaWpHelpers::get_promo_percent();
                ?>
            <div class="geo-hero-right">
                <div class="geo-coupon-box geo-coupon-box--bf geo-coupon-box--compact">
                    <div class="geo-coupon-discount">
                        <?php
                        /* translators: %d: discount percentage. */
                        printf( esc_html__( '%d%% discount', 'geo-rank-optimizer' ), (int) $georankopt_pct );
                        ?>
                    </div>
                    <div class="geo-coupon-ticket">
                        <span class="dashicons dashicons-tickets-alt" aria-hidden="true"></span>
                        <span class="geo-coupon-ticket-text">
                            <?php esc_html_e( 'Coupon:', 'geo-rank-optimizer' ); ?>
                            <span class="geo-coupon-code" id="geo-coupon-code"><?php echo esc_html( $georankopt_code ); ?></span>
                        </span>
                        <button type="button" class="geo-coupon-copy" id="geo-coupon-copy" data-code="<?php echo esc_attr( $georankopt_code ); ?>" data-copied="<?php esc_attr_e( 'Copied!', 'geo-rank-optimizer' ); ?>">
                            <span class="dashicons dashicons-clipboard"></span>
                            <span id="geo-coupon-copy-label"><?php esc_html_e( 'Copy', 'geo-rank-optimizer' ); ?></span>
                        </button>
                    </div>
                    <div class="geo-countdown geo-countdown--inline" id="geo-countdown" data-expires="<?php echo esc_attr( $georankopt_expires_at ); ?>">
                        <span class="geo-countdown-label"><?php esc_html_e( 'Offer ends in', 'geo-rank-optimizer' ); ?></span>
                        <span class="geo-cd-num" id="geo-cd-days">--</span><span class="geo-cd-label"><?php echo esc_html_x( 'd', 'days, short', 'geo-rank-optimizer' ); ?></span>
                        <span class="geo-countdown-sep">:</span>
                        <span class="geo-cd-num" id="geo-cd-hrs">--</span><span class="geo-cd-label"><?php echo esc_html_x( 'h', 'hours, short', 'geo-rank-optimizer' ); ?></span>
                        <span class="geo-countdown-sep">:</span>
                        <span class="geo-cd-num" id="geo-cd-min">--</span><span class="geo-cd-label"><?php echo esc_html_x( 'm', 'minutes, short', 'geo-rank-optimizer' ); ?></span>
                        <span class="geo-countdown-sep">:</span>
                        <span class="geo-cd-num" id="geo-cd-sec">--</span><span class="geo-cd-label"><?php echo esc_html_x( 's', 'seconds, short', 'geo-rank-optimizer' ); ?></span>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Novo recurso do Pro: Marca nas IAs. Só a explicação e um exemplo
         ilustrativo; nenhum código do recurso existe na versão gratuita. -->
    <div class="geo-brand-promo" id="geo-brand-promo">
        <div class="geo-brand-promo-text">
            <h3 class="geo-brand-promo-title">
                <span class="geo-brand-promo-badge"><?php esc_html_e( 'New in Pro', 'geo-rank-optimizer' ); ?></span>
                <?php esc_html_e( 'Does AI talk about your brand?', 'geo-rank-optimizer' ); ?>
            </h3>
            <p class="geo-brand-promo-desc"><?php esc_html_e( 'In the Pro plan you connect your ChatGPT, Claude and/or Gemini key. The new feature shows whether your brand and your site are cited in searches.', 'geo-rank-optimizer' ); ?><br />
                <?php esc_html_e( 'To see more results in the AIs, connect each one\'s key. Queries are billed to each AI account.', 'geo-rank-optimizer' ); ?></p>
        </div>
        <div class="geo-brand-promo-example">
            <div class="geo-brand-promo-example-q">
                <?php esc_html_e( 'Example with 3 AIs connected', 'geo-rank-optimizer' ); ?> &middot; &ldquo;<?php esc_html_e( 'Best clothing stores in Rio de Janeiro?', 'geo-rank-optimizer' ); ?>&rdquo;
            </div>
            <table class="geo-brand-promo-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e( 'AI', 'geo-rank-optimizer' ); ?></th>
                        <th><?php esc_html_e( 'Brand mentioned', 'geo-rank-optimizer' ); ?></th>
                        <th><?php esc_html_e( 'Site cited', 'geo-rank-optimizer' ); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>ChatGPT</td>
                        <td class="is-yes"><?php /* translators: %d: position of the brand in the AI answer. */ printf( esc_html__( 'Position %d', 'geo-rank-optimizer' ), 3 ); ?></td>
                        <td><?php esc_html_e( 'No', 'geo-rank-optimizer' ); ?></td>
                    </tr>
                    <tr>
                        <td>Claude</td>
                        <td class="is-yes"><?php /* translators: %d: position of the brand in the AI answer. */ printf( esc_html__( 'Position %d', 'geo-rank-optimizer' ), 5 ); ?></td>
                        <td class="is-yes"><?php esc_html_e( 'Yes', 'geo-rank-optimizer' ); ?></td>
                    </tr>
                    <tr>
                        <td>Gemini</td>
                        <td><?php esc_html_e( 'No', 'geo-rank-optimizer' ); ?></td>
                        <td><?php esc_html_e( 'No', 'geo-rank-optimizer' ); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pricing table -->
    <div class="geo-plans-grid">

        <!-- FREE -->
        <div class="geo-plan-card">
            <div class="geo-plan-header">
                <span class="geo-plan-badge geo-plan-badge--free"><?php esc_html_e( 'Free', 'geo-rank-optimizer' ); ?></span>
            </div>
            <div class="geo-plan-cta">
                <span class="geo-plan-btn geo-plan-btn--current"><?php esc_html_e( 'Your current plan', 'geo-rank-optimizer' ); ?></span>
            </div>
            <ul class="geo-plan-features" style="margin-bottom:0;">
                <li><span class="geo-check">✓</span><?php esc_html_e( 'GEO Diagnosis for Blog Posts', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check">✓</span><?php esc_html_e( 'Schema Markup Post Generation Blog', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check">✓</span><?php esc_html_e( 'Schema Markup Organization Generation', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check">✓</span><?php esc_html_e( 'Open Graph Generation', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check">✓</span><?php esc_html_e( 'Generation of llm-full.txt, llms.txt, ai.txt', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check">✓</span><?php esc_html_e( 'List LLM files in robots.txt', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check">✓</span><?php esc_html_e( 'AI bot access control', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check">✓</span><?php esc_html_e( 'AI Bot Tracker (we monitor 50 bots)', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check">✓</span><?php esc_html_e( 'Competitor Analysis (1 unit)', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check">✓</span><?php esc_html_e( 'Dashboard with Score and History', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check">✓</span><?php esc_html_e( 'Languages: EN, ES, PT, DE and FR', 'geo-rank-optimizer' ); ?></li>
            </ul>
        </div>

        <!-- PRO (destaque) -->
        <div class="geo-plan-card geo-plan-card--popular">
            <div class="geo-plan-popular-badge"><?php esc_html_e( 'Most Popular', 'geo-rank-optimizer' ); ?></div>
            <div class="geo-plan-header">
                <span class="geo-plan-badge geo-plan-badge--pro">Pro</span>
            </div>
            <div class="geo-plan-cta">
                <a href="<?php echo esc_url( $georankopt_upgrade_url ); ?>" class="geo-plan-btn geo-plan-btn--pro">
                    <span class="dashicons dashicons-cart"></span>
                    <?php esc_html_e( 'Upgrade to Pro', 'geo-rank-optimizer' ); ?>
                </a>
            </div>
            <ul class="geo-plan-features">
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'Free Plan +', 'geo-rank-optimizer' ); ?></li>
                <li class="geo-plan-feature--new"><span class="geo-new-badge"><?php esc_html_e( 'New', 'geo-rank-optimizer' ); ?></span><?php esc_html_e( 'Brand in AI', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'Rewriting a Blog Post with AI', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'Integration with GPT, Claude, and Gemini', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'Automatic and scheduled LLMs', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'AI Bot Tracker - Advanced', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'Competitor Analysis (10 units)', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'Priority Support', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'All future features included', 'geo-rank-optimizer' ); ?></li>
            </ul>
        </div>

        <!-- PRO + WOO -->
        <div class="geo-plan-card geo-plan-card--woo">
            <div class="geo-plan-header">
                <span class="geo-plan-badge geo-plan-badge--woo">Pro + Woo</span>
            </div>
            <div class="geo-plan-cta">
                <a href="<?php echo esc_url( $georankopt_upgrade_url ); ?>" class="geo-plan-btn geo-plan-btn--woo">
                    <span class="dashicons dashicons-cart"></span>
                    <?php esc_html_e( 'Upgrade to Pro + WooCommerce', 'geo-rank-optimizer' ); ?>
                </a>
            </div>
            <ul class="geo-plan-features">
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'Free Plan + Pro Plan +', 'geo-rank-optimizer' ); ?></li>
                <li class="geo-plan-feature--new"><span class="geo-new-badge"><?php esc_html_e( 'New', 'geo-rank-optimizer' ); ?></span><?php esc_html_e( 'Brand in AI', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'GEO Product Diagnosis', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'Product Rewriting with AI', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'Schema Markup for Products', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'Generating llms-shop.txt', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'Generating .well-known/agent.json (ACP)', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'WooCommerce Dashboard for Products', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'Priority Support', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'All future features included', 'geo-rank-optimizer' ); ?></li>
            </ul>
        </div>

    </div>

    <!-- Disclaimer abaixo da tabela -->
    <p class="geo-plans-disclaimer">
        <?php
        printf(
            wp_kses(
                __( 'The <strong>AI content rewriting</strong> uses an AI integration of your choice: OpenAI/GPT, Anthropic/Claude or Google/Gemini, via API keys.', 'geo-rank-optimizer' ),
                [ 'strong' => [] ]
            )
        );
        ?>
    </p>


</div><!-- .geo-pro-page -->


