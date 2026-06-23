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
                $georankopt_installed_at = (int) get_option( 'georankopt_installed_at', 0 );
                // Fallback: se não tiver data, usar a data do primeiro post/opção conhecida
                if ( ! $georankopt_installed_at ) {
                    $georankopt_installed_at = time();
                    add_option( 'georankopt_installed_at', $georankopt_installed_at );
                }
                $georankopt_coupon_days    = 7;
                $georankopt_expires_at     = $georankopt_installed_at + ( $georankopt_coupon_days * DAY_IN_SECONDS );
                $georankopt_now            = time();
                $georankopt_seconds_left   = max( 0, $georankopt_expires_at - $georankopt_now );
                $georankopt_coupon_expired = $georankopt_seconds_left === 0;

                $georankopt_locale = get_locale();
                $georankopt_labels = [
                    'pt_BR' => [ 'title' => 'Cupom de boas-vindas', 'discount' => '10% de desconto', 'copy' => 'Copiar', 'copied' => 'Copiado!', 'expires' => 'Expira em', 'expired_title' => 'Cupom expirado', 'expired_sub' => 'O desconto de boas-vindas expirou após 7 dias.', 'days' => 'dias', 'hrs' => 'hrs', 'min' => 'min', 'sec' => 'seg' ],
                    'es_ES' => [ 'title' => 'Cupón de bienvenida', 'discount' => '10% de descuento', 'copy' => 'Copiar', 'copied' => '¡Copiado!', 'expires' => 'Expira en', 'expired_title' => 'Cupón expirado', 'expired_sub' => 'El descuento de bienvenida expiró después de 7 días.', 'days' => 'días', 'hrs' => 'hrs', 'min' => 'min', 'sec' => 'seg' ],
                    'fr_FR' => [ 'title' => 'Coupon de bienvenue', 'discount' => '10% de réduction', 'copy' => 'Copier', 'copied' => 'Copié !', 'expires' => 'Expire dans', 'expired_title' => 'Coupon expiré', 'expired_sub' => 'La réduction de bienvenue a expiré après 7 jours.', 'days' => 'jours', 'hrs' => 'hrs', 'min' => 'min', 'sec' => 'sec' ],
                    'de_DE' => [ 'title' => 'Willkommensgutschein', 'discount' => '10% Rabatt', 'copy' => 'Kopieren', 'copied' => 'Kopiert!', 'expires' => 'Läuft ab in', 'expired_title' => 'Gutschein abgelaufen', 'expired_sub' => 'Der Willkommensrabatt lief nach 7 Tagen ab.', 'days' => 'Tage', 'hrs' => 'Std', 'min' => 'Min', 'sec' => 'Sek' ],
                ];
                $georankopt_l = $georankopt_labels[ $georankopt_locale ] ?? [ 'title' => 'Welcome coupon', 'discount' => '10% off', 'copy' => 'Copy', 'copied' => 'Copied!', 'expires' => 'Expires in', 'expired_title' => 'Coupon expired', 'expired_sub' => 'The welcome discount expired after 7 days.', 'days' => 'days', 'hrs' => 'hrs', 'min' => 'min', 'sec' => 'sec' ];
                ?>
                <div class="geo-coupon-box <?php echo esc_attr( $georankopt_coupon_expired ? 'geo-coupon-expired' : '' ); ?>">
                    <?php if ( ! $georankopt_coupon_expired ) : ?>
                    <div class="geo-coupon-label"><?php echo esc_html( $georankopt_l['title'] ); ?></div>
                    <div class="geo-coupon-discount"><?php echo esc_html( $georankopt_l['discount'] ); ?></div>
                    <div class="geo-coupon-code-wrap">
                        <span class="geo-coupon-code" id="geo-coupon-code">HAPPYBOT10</span>
                        <button class="geo-coupon-copy" id="geo-coupon-copy" data-code="HAPPYBOT10" data-copied="<?php echo esc_attr( $georankopt_l['copied'] ); ?>">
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
                    <?php else : ?>
                    <div class="geo-coupon-label"><?php echo esc_html( $georankopt_l['expired_title'] ); ?></div>
                    <div class="geo-coupon-expired-msg"><?php echo esc_html( $georankopt_l['expired_sub'] ); ?></div>
                    <?php endif; ?>
                </div>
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


