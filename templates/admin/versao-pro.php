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


    <div class="geo-upgrade-hero">
        <div class="geo-hero-inner">
            <div class="geo-hero-left">
                <div class="geo-upgrade-badge"><?php esc_html_e( 'PRO VERSION', 'geo-rank-optimizer' ); ?></div>
                <h2><?php esc_html_e( 'Unlock the full power of GEO Rank Optimizer', 'geo-rank-optimizer' ); ?></h2>

                <div class="geo-hero-buttons">
                    <a href="<?php echo esc_url( $georankopt_upgrade_url ); ?>" class="geo-btn-upgrade-main">
                        <span class="dashicons dashicons-cart"></span>
                        <?php esc_html_e( 'Upgrade to Pro', 'geo-rank-optimizer' ); ?>
                    </a>
                </div>

                <p class="geo-upgrade-guarantee">
                    🔒 <?php esc_html_e( '30-day money-back guarantee · Secure checkout by Freemius', 'geo-rank-optimizer' ); ?>
                </p>
            </div>

            <div class="geo-hero-right">
                <?php
                // Campanha promocional. Cupom, desconto e prazo vêm todos do
                // helper, que é o ponto único de verdade. Fora da janela nada
                // é renderizado: deixar um "cupom expirado" fixo na tela seria
                // pior que não mostrar nada.
                if ( \GeoRankOpt\Helpers\GeoIaWpHelpers::is_promo_active() ) :

                    $georankopt_expires_at = \GeoRankOpt\Helpers\GeoIaWpHelpers::get_promo_ends_at();
                    $georankopt_code       = \GeoRankOpt\Helpers\GeoIaWpHelpers::get_promo_code();
                    $georankopt_pct        = (int) \GeoRankOpt\Helpers\GeoIaWpHelpers::get_promo_percent();

                    $georankopt_locale = get_locale();
                    $georankopt_labels = [
                        'pt_BR' => [ 'title' => 'Oferta de Black Friday', 'discount' => $georankopt_pct . '% de desconto', 'copy' => 'Copiar',   'copied' => 'Copiado!',   'coupon' => 'Cupom:', 'expires' => 'A oferta termina em', 'days' => 'dias',  'hrs' => 'hrs', 'min' => 'min', 'sec' => 'seg' ],
                        'es_ES' => [ 'title' => 'Oferta de Black Friday', 'discount' => $georankopt_pct . '% de descuento', 'copy' => 'Copiar',   'copied' => '¡Copiado!',  'coupon' => 'Cupón:', 'expires' => 'La oferta termina en', 'days' => 'días', 'hrs' => 'hrs', 'min' => 'min', 'sec' => 'seg' ],
                        'fr_FR' => [ 'title' => 'Offre Black Friday',     'discount' => $georankopt_pct . '% de réduction', 'copy' => 'Copier',   'copied' => 'Copié !',    'coupon' => 'Code promo :', 'expires' => "Fin de l'offre dans",  'days' => 'jours', 'hrs' => 'hrs', 'min' => 'min', 'sec' => 'sec' ],
                        'de_DE' => [ 'title' => 'Black-Friday-Angebot',   'discount' => $georankopt_pct . '% Rabatt',       'copy' => 'Kopieren', 'copied' => 'Kopiert!',   'coupon' => 'Gutschein:', 'expires' => 'Angebot endet in',     'days' => 'Tage',  'hrs' => 'Std', 'min' => 'Min', 'sec' => 'Sek' ],
                    ];
                    $georankopt_l = $georankopt_labels[ $georankopt_locale ] ?? [ 'title' => 'Black Friday offer', 'discount' => $georankopt_pct . '% off', 'copy' => 'Copy', 'copied' => 'Copied!', 'coupon' => 'Coupon:', 'expires' => 'Offer ends in', 'days' => 'days', 'hrs' => 'hrs', 'min' => 'min', 'sec' => 'sec' ];
                    ?>
                <div class="geo-coupon-box geo-coupon-box--bf">
                    <div class="geo-coupon-label"><?php echo esc_html( $georankopt_l['title'] ); ?></div>
                    <div class="geo-coupon-discount"><?php echo esc_html( $georankopt_l['discount'] ); ?></div>
                    <div class="geo-coupon-coupon-label"><?php echo esc_html( $georankopt_l['coupon'] ); ?></div>
                    <div class="geo-coupon-code-wrap">
                        <span class="geo-coupon-code" id="geo-coupon-code"><?php echo esc_html( $georankopt_code ); ?></span>
                        <button class="geo-coupon-copy" id="geo-coupon-copy" data-code="<?php echo esc_attr( $georankopt_code ); ?>" data-copied="<?php echo esc_attr( $georankopt_l['copied'] ); ?>">
                            <span class="dashicons dashicons-clipboard"></span>
                            <span id="geo-coupon-copy-label"><?php echo esc_html( $georankopt_l['copy'] ); ?></span>
                        </button>
                    </div>
                    <div class="geo-coupon-expires"><?php echo esc_html( $georankopt_l['expires'] ); ?>:</div>
                    <div class="geo-countdown" id="geo-countdown"
                         data-expires="<?php echo esc_attr( $georankopt_expires_at ); ?>"
                         data-labels='<?php echo esc_attr( wp_json_encode( [ $georankopt_l['days'], $georankopt_l['hrs'], $georankopt_l['min'], $georankopt_l['sec'] ] ) ); ?>'>
                        <div class="geo-countdown-unit"><span class="geo-cd-num" id="geo-cd-days">--</span><span class="geo-cd-label"><?php echo esc_html( $georankopt_l['days'] ); ?></span></div>
                        <div class="geo-countdown-sep">:</div>
                        <div class="geo-countdown-unit"><span class="geo-cd-num" id="geo-cd-hrs">--</span><span class="geo-cd-label"><?php echo esc_html( $georankopt_l['hrs'] ); ?></span></div>
                        <div class="geo-countdown-sep">:</div>
                        <div class="geo-countdown-unit"><span class="geo-cd-num" id="geo-cd-min">--</span><span class="geo-cd-label"><?php echo esc_html( $georankopt_l['min'] ); ?></span></div>
                        <div class="geo-countdown-sep">:</div>
                        <div class="geo-countdown-unit"><span class="geo-cd-num" id="geo-cd-sec">--</span><span class="geo-cd-label"><?php echo esc_html( $georankopt_l['sec'] ); ?></span></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Pricing table -->
    <div class="geo-plans-grid">

        <!-- FREE -->
        <div class="geo-plan-card">
            <div class="geo-plan-header">
                <span class="geo-plan-badge geo-plan-badge--free"><?php esc_html_e( 'Free', 'geo-rank-optimizer' ); ?></span>
                <h3 class="geo-plan-name"><?php esc_html_e( 'Free Plan', 'geo-rank-optimizer' ); ?></h3>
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
                <h3 class="geo-plan-name"><?php esc_html_e( 'Pro Plan', 'geo-rank-optimizer' ); ?></h3>
            </div>
            <ul class="geo-plan-features">
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'Free Plan +', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'Rewriting a Blog Post with AI', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'Integration with GPT, Claude, and Gemini', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'Automatic and scheduled LLMs', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'AI Bot Tracker - Advanced', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'Competitor Analysis (10 units)', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'Priority Support', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--pro">✓</span><?php esc_html_e( 'All future features included', 'geo-rank-optimizer' ); ?></li>
            </ul>
            <div class="geo-plan-footer">
                <a href="<?php echo esc_url( $georankopt_upgrade_url ); ?>" class="geo-plan-btn geo-plan-btn--pro">
                    <span class="dashicons dashicons-cart"></span>
                    <?php esc_html_e( 'Upgrade to Pro', 'geo-rank-optimizer' ); ?>
                </a>
            </div>
        </div>

        <!-- PRO + WOO -->
        <div class="geo-plan-card geo-plan-card--woo">
            <div class="geo-plan-header">
                <span class="geo-plan-badge geo-plan-badge--woo">Pro + Woo</span>
                <h3 class="geo-plan-name"><?php esc_html_e( 'Pro + WooCommerce', 'geo-rank-optimizer' ); ?></h3>
            </div>
            <ul class="geo-plan-features">
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'Free Plan + Pro Plan +', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'GEO Product Diagnosis', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'Product Rewriting with AI', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'Schema Markup for Products', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'Generating llms-shop.txt', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'Generating .well-known/agent.json (ACP)', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'WooCommerce Dashboard for Products', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'Priority Support', 'geo-rank-optimizer' ); ?></li>
                <li><span class="geo-check geo-check--woo">✓</span><?php esc_html_e( 'All future features included', 'geo-rank-optimizer' ); ?></li>
            </ul>
            <div class="geo-plan-footer">
                <a href="<?php echo esc_url( $georankopt_upgrade_url ); ?>" class="geo-plan-btn geo-plan-btn--woo">
                    <span class="dashicons dashicons-cart"></span>
                    <?php esc_html_e( 'Upgrade to Pro + WooCommerce', 'geo-rank-optimizer' ); ?>
                </a>
            </div>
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


