<?php
/**
 * Classe de administração do plugin GEO Rank Optimizer
 *
 * @package GeoIaWp
 * @subpackage Admin
 * @author Alex Barbosa
 */

namespace GeoRankOpt\Admin;

if ( ! defined( 'ABSPATH' ) ) exit;

use GeoRankOpt\Generators\GeoIaWpFileGenerator;

/**
 * Classe responsável pela interface administrativa do plugin
 */
class GeoIaWpAdmin {

    /**
     * Instância única da classe
     *
     * @var GeoIaWpAdmin
     */
    private static $instance = null;

    /**
     * Obter instância única
     *
     * @return GeoIaWpAdmin
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Construtor
     */
    private function __construct() {
        $this->init();
    }

    /**
     * Inicializar admin
     */
    private function init() {
        // Redirect to onboarding on first activation
        add_action( 'admin_init', [ $this, 'maybe_redirect_onboarding' ] );

        // Registrar settings nativas do WordPress
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_init', [$this, 'maybe_render_pdf_export']);
        // Bot CSV export is Pro-only

        // Registrar menu
        add_action('admin_menu', [$this, 'register_menu']);

        // Registrar metabox
        add_action('add_meta_boxes', [$this, 'register_metabox']);

        // Dashboard widget
        add_action('wp_dashboard_setup', [$this, 'register_dashboard_widget']);

        // Adicionar coluna customizada (apenas para posts, não produtos)
        add_filter('manage_post_posts_columns', [$this, 'add_score_column']);
        add_action('manage_post_posts_custom_column', [$this, 'render_score_column'], 10, 2);
        add_filter('manage_edit-post_sortable_columns', [$this, 'make_score_column_sortable']);

        // Enfileirar assets no head (evita tela branca)
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);

        // CSS crítico inline para dashboard (skeleton imediato)
        add_action('admin_enqueue_scripts', [$this, 'print_critical_css'], 20);

        // Suprimir admin notices de terceiros quando estamos na nossa página
        add_action('admin_head', [$this, 'suppress_third_party_notices'], 1);

        // Barra de administração
        add_action('admin_bar_menu', [$this, 'add_admin_bar_menu'], 100);

        // AJAX handlers
        add_action('wp_ajax_georankopt_analyze_post', [$this, 'ajax_analyze_post']);
        add_action('wp_ajax_georankopt_get_dashboard_data', [$this, 'ajax_get_dashboard_data']);
        add_action('wp_ajax_georankopt_generate_file', [$this, 'ajax_generate_file']);
        add_action('wp_ajax_georankopt_delete_file', [$this, 'ajax_delete_file']);
        add_action('wp_ajax_georankopt_save_config', [$this, 'ajax_save_config']);
        add_action('wp_ajax_georankopt_get_post_analysis', [$this, 'ajax_get_post_analysis']);
        add_action('wp_ajax_georankopt_reset_all_analysis', [$this, 'ajax_reset_all_analysis']);
        add_action('wp_ajax_georankopt_bot_tracker_reset',        [$this, 'ajax_bot_tracker_reset']);
        add_action('wp_ajax_georankopt_update_robots', [$this, 'ajax_update_robots']);
        add_action('wp_ajax_georankopt_save_bot_rules', [$this, 'ajax_save_bot_rules']);
        add_action('wp_ajax_georankopt_onboarding_save_competitors', [$this, 'ajax_onboarding_save_competitors']);
        add_action('wp_ajax_georankopt_refresh_site_visibility', [$this, 'ajax_refresh_site_visibility']);
        add_action('wp_ajax_georankopt_export_dashboard_pdf', [$this, 'ajax_export_dashboard_pdf']);

        // Link público de compartilhamento (sem login)
        add_action('wp_ajax_georankopt_generate_share_link',        [$this, 'ajax_generate_share_link']);
        add_action('wp_ajax_nopriv_georankopt_generate_share_link', [$this, 'ajax_generate_share_link']);

        // AI Bot Tracker — features Pro
    }

    /**
     * Registrar settings usando a API nativa do WordPress.
     * O save é feito pelo options.php do WP — 100% confiável.
     */
    /**
     * Redirect to onboarding page on first activation.
     * Uses a persistent option (not transient) to survive the Freemius opt-in flow.
     * Only redirects when the user lands on the main plugin page (dashboard).
     */
    public function maybe_redirect_onboarding() {
        // Don't redirect during AJAX, CLI, or bulk activation
        if ( wp_doing_ajax() || ( defined( 'WP_CLI' ) && WP_CLI ) || isset( $_GET['activate-multi'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- checking URL param to abort, not processing form data
            return;
        }

        // Only redirect if the flag is set
        if ( ! get_option( 'georankopt_needs_onboarding' ) ) {
            return;
        }

        // Don't redirect if already on onboarding -- reading URL params only, no form processing
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        $page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
        $tab  = isset( $_GET['tab'] )  ? sanitize_text_field( wp_unslash( $_GET['tab'] ) )  : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading URL tab param for redirect decision only
        if ( $page === 'geo-rank-optimizer' && $tab === 'onboarding' ) {
            // Already on onboarding — clear flag and stop
            delete_option( 'georankopt_needs_onboarding' );
            return;
        }

        // Don't redirect on plugins.php (activation just happened, let WP finish)
        global $pagenow;
        if ( $pagenow === 'plugins.php' ) {
            return;
        }

        // Skip Freemius opt-in/activation pages
        if ( $page === 'geo-rank-optimizer-affiliation' || $page === 'geo-rank-optimizer-account' ) {
            return;
        }

        // If we're on our plugin page (dashboard), redirect to onboarding
        if ( $page === 'geo-rank-optimizer' ) {
            delete_option( 'georankopt_needs_onboarding' );
            wp_safe_redirect( admin_url( 'admin.php?page=geo-rank-optimizer&tab=onboarding' ) );
            exit;
        }
    }

    public function register_settings() {
        register_setting( 'georankopt_settings_group', 'georankopt_enable_schema_markup', [
            'type'              => 'integer',
            'sanitize_callback' => 'intval',
            'default'           => 1,
        ]);
        register_setting( 'georankopt_settings_group', 'georankopt_enable_schema_organization', [
            'type'              => 'integer',
            'sanitize_callback' => 'intval',
            'default'           => 1,
        ]);
        register_setting( 'georankopt_settings_group', 'georankopt_woo_enable_schema_markup', [
            'type'              => 'integer',
            'sanitize_callback' => 'intval',
            'default'           => 1,
        ]);
        register_setting( 'georankopt_settings_group', 'georankopt_enable_open_graph', [
            'type'              => 'integer',
            'sanitize_callback' => 'intval',
            'default'           => 1,
        ]);

        // Schedule options (Pro auto-generation)
        $schedule_sanitize = function ( $value ) {
            $allowed = [ 'disabled', 'on_publish', 'daily', 'weekly' ];
            return in_array( $value, $allowed, true ) ? $value : 'disabled';
        };
        register_setting( 'georankopt_settings_group', 'georankopt_auto_generate_llm_full_txt', [
            'type'              => 'string',
            'sanitize_callback' => $schedule_sanitize,
            'default'           => 'disabled',
        ]);
        register_setting( 'georankopt_settings_group', 'georankopt_auto_generate_llms_txt', [
            'type'              => 'string',
            'sanitize_callback' => $schedule_sanitize,
            'default'           => 'disabled',
        ]);
        register_setting( 'georankopt_settings_group', 'georankopt_auto_generate_ai_txt', [
            'type'              => 'string',
            'sanitize_callback' => $schedule_sanitize,
            'default'           => 'disabled',
        ]);
        register_setting( 'georankopt_settings_group', 'georankopt_auto_generate_llms_shop_txt', [
            'type'              => 'string',
            'sanitize_callback' => $schedule_sanitize,
            'default'           => 'disabled',
        ]);

        // Social links for Schema Organization sameAs
        register_setting( 'georankopt_settings_group', 'georankopt_social_links', [
            'type'              => 'array',
            'sanitize_callback' => function ( $value ) {
                if ( ! is_array( $value ) ) {
                    return [];
                }
                return array_values( array_filter( array_map( 'esc_url_raw', $value ) ) );
            },
            'default'           => [],
        ]);

    }

    /**
     * Registrar menu do plugin
     */
    public function register_menu() {
        // Menu principal
        add_menu_page(
            __('GEO Rank Optimizer', 'geo-rank-optimizer'),
            __('GEO Rank Optimizer', 'geo-rank-optimizer'),
            'manage_options',
            'geo-rank-optimizer',
            [$this, 'render_admin_page'],
            'dashicons-heart',
            80
        );
    }

    /**
     * Renderizar página do admin
     */
    public function render_admin_page() {
        // Determinar aba ativa
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading tab URL param for page rendering, not processing form data
        $active_tab = isset($_GET['tab']) ? sanitize_text_field( wp_unslash( $_GET['tab'] ) ) : 'dashboard';

        ?>
        <div class="wrap georankopt-admin">
            <div class="geo-admin-header">
                <img src="<?php echo esc_url( GEORANKOPT_ASSETS_DIR . 'images/geo-rank-optimizer-logo.svg' ); ?>" alt="GEO Rank Optimizer" class="geo-admin-logo" />
                <span class="geo-admin-subtitle"><?php esc_html_e( 'Generative Engine Optimization', 'geo-rank-optimizer' ); ?></span>
            </div>

            <?php
            // Check file status for the nav bar
            $generator = GeoIaWpFileGenerator::get_instance();
            $llm_full_exists = file_exists(\GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'llm-full.txt');
            $llms_txt_exists = $generator->file_exists('llms.txt');
            $ai_txt_exists = $generator->file_exists('ai.txt');
            ?>
            <div class="geo-layout-wrapper">

                <nav class="geo-sidebar-nav">
                    <a href="<?php echo esc_url(admin_url('admin.php?page=geo-rank-optimizer&tab=dashboard')); ?>" class="nav-tab <?php echo $active_tab === 'dashboard' ? 'nav-tab-active' : ''; ?>">
                        <span class="dashicons dashicons-dashboard geo-nav-icon"></span>
                        <?php echo esc_html(__('Dashboard', 'geo-rank-optimizer')); ?>
                    </a>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=geo-rank-optimizer&tab=diagnostics')); ?>" class="nav-tab <?php echo $active_tab === 'diagnostics' ? 'nav-tab-active' : ''; ?>">
                        <span class="dashicons dashicons-heart geo-nav-icon"></span>
                        <?php echo esc_html(__('Post Optimization', 'geo-rank-optimizer')); ?>
                    </a>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=geo-rank-optimizer&tab=bot-tracker')); ?>" class="nav-tab <?php echo $active_tab === 'bot-tracker' ? 'nav-tab-active' : ''; ?>">
                        <span class="dashicons dashicons-visibility geo-nav-icon"></span>
                        <?php echo esc_html(__('AI Bot Tracker', 'geo-rank-optimizer')); ?>
                    </a>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=geo-rank-optimizer&tab=competitors')); ?>" class="nav-tab <?php echo $active_tab === 'competitors' ? 'nav-tab-active' : ''; ?>">
                        <span class="dashicons dashicons-chart-bar geo-nav-icon"></span>
                        <?php echo esc_html(__('Competitors', 'geo-rank-optimizer')); ?>
                    </a>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=geo-rank-optimizer&tab=settings')); ?>" class="nav-tab <?php echo $active_tab === 'settings' ? 'nav-tab-active' : ''; ?>">
                        <span class="dashicons dashicons-admin-generic geo-nav-icon"></span>
                        <?php echo esc_html(__('Settings', 'geo-rank-optimizer')); ?>
                    </a>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=geo-rank-optimizer&tab=onboarding')); ?>" class="nav-tab <?php echo $active_tab === 'onboarding' ? 'nav-tab-active' : ''; ?>">
                        <span class="dashicons dashicons-lightbulb geo-nav-icon"></span>
                        <?php echo esc_html(__('Onboarding', 'geo-rank-optimizer')); ?>
                    </a>
                    <?php
                    // O botão e o card formam um bloco visual único, então os
                    // dois trocam de cor juntos durante a campanha.
                    $georankopt_promo_class = \GeoRankOpt\Helpers\GeoIaWpHelpers::is_promo_active() ? ' nav-tab-pro--promo' : '';

                    // Em lojas, o botão nomeia o plano que só elas podem
                    // comprar. O rótulo mais longo foi medido no botão real:
                    // cabe em uma linha nos cinco idiomas apenas com o padding
                    // horizontal reduzido, que a classe --woo aplica.
                    $georankopt_is_woo  = class_exists( 'WooCommerce' );
                    $georankopt_pro_label = $georankopt_is_woo
                        ? __( 'Pro+Woo Version', 'geo-rank-optimizer' )
                        : __( 'Pro Version', 'geo-rank-optimizer' );
                    $georankopt_woo_class = $georankopt_is_woo ? ' nav-tab-pro--woo' : '';
                    ?>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=geo-rank-optimizer&tab=pro')); ?>" class="nav-tab nav-tab-pro<?php echo esc_attr( $georankopt_promo_class . $georankopt_woo_class ); ?> <?php echo $active_tab === 'pro' ? 'nav-tab-active' : ''; ?>">
                        <span class="dashicons dashicons-star-filled geo-pro-star"></span>
                        <?php echo esc_html( $georankopt_pro_label ); ?>
                    </a>

                    <?php $this->render_sidebar_upsell( $active_tab ); ?>
                </nav>

            <div class="tab-content">
        <?php
        switch ($active_tab) {
            case 'diagnostics':
                include GEORANKOPT_PLUGIN_DIR . 'templates/admin/diagnostico.php';
                break;
            case 'bot-tracker':
                include GEORANKOPT_PLUGIN_DIR . 'templates/admin/bot-tracker.php';
                break;
            case 'competitors':
                include GEORANKOPT_PLUGIN_DIR . 'templates/admin/concorrentes.php';
                break;
            case 'settings':
                include GEORANKOPT_PLUGIN_DIR . 'templates/admin/configuracao.php';
                break;
            case 'pro':
                include GEORANKOPT_PLUGIN_DIR . 'templates/admin/versao-pro.php';
                break;
            case 'onboarding':
                include GEORANKOPT_PLUGIN_DIR . 'templates/admin/onboarding.php';
                break;
            case 'dashboard':
            default:
                include GEORANKOPT_PLUGIN_DIR . 'templates/admin/dashboard.php';
                break;
        }
        ?>
            </div><!-- .tab-content -->
            </div><!-- .geo-layout-wrapper -->
        </div>
        <?php
    }

    /**
     * Renderiza o card contextual da versão Pro no rodapé da barra lateral.
     *
     * O conteúdo muda conforme a aba ativa, destacando o recurso Pro mais
     * relevante para a tela em que o usuário está. Texto estático, sem
     * requisições remotas, restrito às telas do próprio plugin.
     *
     * @param string $active_tab Aba atualmente selecionada.
     */
    private function render_sidebar_upsell( $active_tab ) {
        // A própria aba Pro já é a página de vendas: não exibir o card nela.
        if ( $active_tab === 'pro' ) {
            return;
        }

        $messages = [
            'dashboard'   => __( 'Rewriting with AI, scheduled LLMs, advanced Bot Tracker and much more!', 'geo-rank-optimizer' ),
            'diagnostics' => __( 'Integrate with GPT, Claude or Gemini and get your post rewritten and optimized for GEO', 'geo-rank-optimizer' ),
            'bot-tracker' => __( 'See the daily history and which URLs each bot accessed.', 'geo-rank-optimizer' ),
            'competitors' => __( 'Monitor up to 10 competitors instead of 1.', 'geo-rank-optimizer' ),
            'settings'    => __( 'Generate and update your LLM files automatically.', 'geo-rank-optimizer' ),
            'onboarding'  => __( 'Pro goes further: it rewrites what it finds.', 'geo-rank-optimizer' ),
        ];

        if ( ! isset( $messages[ $active_tab ] ) ) {
            $active_tab = 'dashboard';
        }

        // Em sites com loja, duas telas recebem o argumento que só vale para
        // elas. O gerador de agent.json e llms-shop.txt é o recurso mais raro
        // do plugin e só interessa a quem vende, então não faz sentido ocupar
        // o card com ele nos sites que não têm WooCommerce.
        if ( class_exists( 'WooCommerce' ) ) {
            $georankopt_woo = [
                'dashboard' => __( 'Your store too: product diagnostics, llms-shop.txt and agent.json.', 'geo-rank-optimizer' ),
                'settings'  => __( 'Generate llms-shop.txt and agent.json for your store.', 'geo-rank-optimizer' ),
            ];
            if ( isset( $georankopt_woo[ $active_tab ] ) ) {
                $messages[ $active_tab ] = $georankopt_woo[ $active_tab ];
            }
        }

        $text = $messages[ $active_tab ];

        // A onboarding tem 6 etapas em páginas próprias (?step=N). Cada uma
        // recebe o argumento que responde à dúvida daquele momento, em vez
        // de repetir a mesma mensagem nas seis.
        if ( 'onboarding' === $active_tab ) {
            $text = $this->get_onboarding_upsell_text();
        }

        $promo    = \GeoRankOpt\Helpers\GeoIaWpHelpers::is_promo_active();
        $pro_url  = admin_url( 'admin.php?page=geo-rank-optimizer&tab=pro' );
        $classes  = 'geo-sidebar-upsell-inner' . ( $promo ? ' geo-sidebar-upsell-inner--promo' : '' );
        ?>
        <div class="geo-sidebar-upsell<?php echo $promo ? ' geo-sidebar-upsell--promo' : ''; ?>">
            <a href="<?php echo esc_url( $pro_url ); ?>" class="<?php echo esc_attr( $classes ); ?>">
                <span class="geo-sidebar-upsell-text"><?php echo esc_html( $text ); ?></span>

                <?php if ( $promo ) :
                    $georankopt_pct  = \GeoRankOpt\Helpers\GeoIaWpHelpers::get_promo_percent();
                    $georankopt_code = \GeoRankOpt\Helpers\GeoIaWpHelpers::get_promo_code();
                    ?>
                <span class="geo-sidebar-promo">
                    <span class="geo-sidebar-promo-off">
                        <?php
                        /* translators: %d: discount percentage. */
                        printf( esc_html__( '%d%% discount', 'geo-rank-optimizer' ), (int) $georankopt_pct );
                        ?>
                    </span>
                    <span class="geo-sidebar-promo-ticket">
                        <span class="dashicons dashicons-tickets-alt" aria-hidden="true"></span>
                        <span class="geo-sidebar-promo-code-label"><?php esc_html_e( 'Coupon:', 'geo-rank-optimizer' ); ?></span>
                        <span class="geo-sidebar-promo-code-value"><?php echo esc_html( $georankopt_code ); ?></span>
                    </span>
                </span>
                <?php endif; ?>

                <span class="geo-sidebar-upsell-cta">
                    <?php
                    echo $promo
                        ? esc_html__( 'Get the discount', 'geo-rank-optimizer' )
                        : esc_html__( 'Unlock now', 'geo-rank-optimizer' );
                    ?>
                    &rarr;
                </span>
                <span class="geo-sidebar-upsell-guarantee">
                    <span class="dashicons dashicons-lock"></span>
                    <?php esc_html_e( '30-day guarantee', 'geo-rank-optimizer' ); ?>
                </span>
            </a>

            <?php
            // Bloco fixo do recurso "Marca nas IAs", que existe só no Pro.
            // Leva à página Versão Pro, onde o recurso é explicado. Não há
            // aba nem tela do recurso na versão gratuita.
            ?>
            <a href="<?php echo esc_url( $pro_url . '#geo-brand-promo' ); ?>" class="geo-sidebar-brand">
                <span class="dashicons dashicons-format-chat" aria-hidden="true"></span>
                <span class="geo-sidebar-brand-text">
                    <span class="geo-sidebar-brand-title"><?php esc_html_e( 'Does AI cite your brand?', 'geo-rank-optimizer' ); ?></span>
                    <span class="geo-sidebar-brand-sub"><?php esc_html_e( 'Brand in AI', 'geo-rank-optimizer' ); ?> &middot; Pro</span>
                </span>
                <span class="dashicons dashicons-arrow-right-alt2 geo-sidebar-brand-arrow" aria-hidden="true"></span>
            </a>
        </div>
        <?php
    }

    /**
     * Texto do card para a etapa atual da onboarding.
     *
     * As etapas são páginas separadas (?step=1 a 6), então o parâmetro já
     * chega no servidor e não é preciso JavaScript. Cada texto se apoia no
     * que a pessoa acabou de fazer naquela tela.
     *
     * @return string
     */
    private function get_onboarding_upsell_text() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- leitura do passo da onboarding, sem efeito colateral.
        $georankopt_step = isset( $_GET['step'] ) ? absint( $_GET['step'] ) : 1;
        $georankopt_step = max( 1, min( 6, $georankopt_step ) );

        $georankopt_by_step = [
            // 1 — Boas-vindas: a pessoa ainda não sabe o que o plugin faz.
            1 => __( 'Pro goes further: it rewrites what it finds.', 'geo-rank-optimizer' ),
            // 2 — Arquivos LLM: acabou de gerar na mão e se pergunta se terá de repetir.
            2 => __( 'In Pro, these files regenerate on their own.', 'geo-rank-optimizer' ),
            // 3 — robots.txt: define quem pode entrar; o Pro mostra quem entrou.
            3 => __( 'Pro shows which bots came and what they read.', 'geo-rank-optimizer' ),
            // 4 — Visibilidade: viu a nota dos posts, agora quer corrigir.
            4 => __( 'Pro rewrites the post with GPT, Claude or Gemini.', 'geo-rank-optimizer' ),
            // 5 — Concorrentes: esbarrou no limite de 1.
            5 => __( 'Monitor 10 competitors in Pro, not just 1.', 'geo-rank-optimizer' ),
            // 6 — Concluído: maior boa vontade do fluxo.
            6 => __( 'From here, Pro keeps it all running for you.', 'geo-rank-optimizer' ),
        ];

        // A etapa 6 é o momento de maior boa vontade do fluxo. Numa loja, é
        // onde cabe dizer que existe um plano próprio para ela.
        if ( 6 === $georankopt_step && class_exists( 'WooCommerce' ) ) {
            return __( 'Your store has a plan of its own, with agent.json and llms-shop.txt.', 'geo-rank-optimizer' );
        }

        return $georankopt_by_step[ $georankopt_step ];
    }

    /**
     * Enfileirar assets na página do plugin (via admin_enqueue_scripts)
     * Garante que CSS/JS entram no <head> e não causam tela branca
     */
    public function enqueue_admin_assets( $hook ) {
        if ( strpos( $hook, 'geo-rank-optimizer' ) === false ) {
            return;
        }
        wp_enqueue_style( 'georankopt-admin-modern', GEORANKOPT_PLUGIN_URL . 'assets/css/admin-modern.css', [], GEORANKOPT_VERSION );
        wp_enqueue_style( 'georankopt-admin', GEORANKOPT_PLUGIN_URL . 'assets/css/admin.css', [], GEORANKOPT_VERSION );
        wp_enqueue_script( 'wp-i18n' );
        wp_enqueue_script( 'chart-js', GEORANKOPT_PLUGIN_URL . 'assets/js/chart.min.js', [], '4.5.1', true );
        wp_enqueue_script( 'georankopt-admin', GEORANKOPT_PLUGIN_URL . 'assets/js/admin.js', [ 'jquery', 'chart-js', 'wp-i18n' ], GEORANKOPT_VERSION, true );

        wp_localize_script( 'georankopt-admin', 'georankoptAdmin', [
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'restUrl' => rest_url( 'georankopt/v1' ),
            'nonce'   => wp_create_nonce( 'georankopt_nonce' ),
            'i18n'    => [
                'error'                   => __( 'Error processing request', 'geo-rank-optimizer' ),
                'analyzed'                => __( 'Post analyzed successfully!', 'geo-rank-optimizer' ),
                'analyzing'               => __( 'Analyzing...', 'geo-rank-optimizer' ),
                'loading'                 => __( 'Loading...', 'geo-rank-optimizer' ),
                'saving'                  => __( 'Saving...', 'geo-rank-optimizer' ),
                'saved'                   => __( 'Saved!', 'geo-rank-optimizer' ),
                'score_excellent'         => __( 'Excellent', 'geo-rank-optimizer' ),
                'score_good'              => __( 'Good', 'geo-rank-optimizer' ),
                'score_needs_improvement' => __( 'Needs Improvement', 'geo-rank-optimizer' ),
                'score_critical'          => __( 'Critical', 'geo-rank-optimizer' ),
                'analyze_again'           => __( 'Analyze Again', 'geo-rank-optimizer' ),
                'analysis_by_category'    => __( 'Analysis by Category', 'geo-rank-optimizer' ),
                'see_full_report'         => __( 'See Full Report', 'geo-rank-optimizer' ),
                'optimized_by_pro'        => __( 'Optimized by GEO Rank Optimizer Pro on', 'geo-rank-optimizer' ),
                'date_format'             => in_array( get_locale(), [ 'en_US', 'en_AU', 'en_CA' ] ) ? 'mm/dd/yy' : 'dd/mm/yy',
                'group_labels'            => $this->get_group_labels(),
                // Schedule dropdown labels (safe from JS minification)
                'sched_disabled'          => __( 'Disabled', 'geo-rank-optimizer' ),
                'sched_on_publish'        => __( 'On each new post', 'geo-rank-optimizer' ),
                'sched_daily'             => __( 'Daily', 'geo-rank-optimizer' ),
                'sched_weekly'            => __( 'Weekly', 'geo-rank-optimizer' ),
                'sched_next_on_publish'   => __( 'Will generate on the next published post.', 'geo-rank-optimizer' ),
                'sched_next_run'          => __( 'Next auto-generation:', 'geo-rank-optimizer' ),
                'sched_save_error'        => __( 'Error saving settings.', 'geo-rank-optimizer' ),
            ],
            'diagUrl' => admin_url( 'admin.php?page=geo-rank-optimizer&tab=diagnostics' ),
        ] );

        wp_set_script_translations( 'georankopt-admin', 'geo-rank-optimizer', GEORANKOPT_LANGUAGES_DIR );

        // ──────────────────────────────────────────────────────────────────────
        // Per-tab admin scripts (one .js file per tab, no inline JS).
        //
        // Each script is registered with:
        //   - dependencies on jquery/wp-i18n (and chart-js where used)
        //   - wp_localize_script() for any PHP data the JS needs
        //   - wp_set_script_translations() so __( 'string', 'geo-rank-optimizer' ) calls
        //     inside the .js are translated automatically via the .json files in /languages/.
        //
        // Translatable strings inside each .js are handled by the wp.i18n API.
        // ──────────────────────────────────────────────────────────────────────
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- $_GET['tab'] is a read-only navigation parameter, not a form submission. Used only to decide which JS handle to enqueue.
        $georankopt_tab = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard';

        $georankopt_lang_dir = defined( 'GEORANKOPT_LANGUAGES_DIR' ) ? GEORANKOPT_LANGUAGES_DIR : GEORANKOPT_PLUGIN_DIR . 'languages';

        // ── dashboard ──
        if ( 'dashboard' === $georankopt_tab ) {
            wp_register_script(
                'georankopt-dashboard',
                GEORANKOPT_PLUGIN_URL . 'assets/js/admin/dashboard.js',
                array( 'jquery', 'wp-i18n', 'chart-js', 'georankopt-admin' ),
                GEORANKOPT_VERSION,
                true
            );
            wp_localize_script( 'georankopt-dashboard', 'georankoptDashboard', $this->get_dashboard_localize_data() );
            wp_set_script_translations( 'georankopt-dashboard', 'geo-rank-optimizer', $georankopt_lang_dir );
            wp_enqueue_script( 'georankopt-dashboard' );
        }

        // ── diagnostics ──
        if ( 'diagnostics' === $georankopt_tab ) {
            wp_register_script(
                'georankopt-diagnostico',
                GEORANKOPT_PLUGIN_URL . 'assets/js/admin/diagnostico.js',
                array( 'jquery', 'wp-i18n', 'georankopt-admin' ),
                GEORANKOPT_VERSION,
                true
            );
            wp_localize_script( 'georankopt-diagnostico', 'georankoptDiagnostico', $this->get_diagnostico_localize_data() );
            wp_set_script_translations( 'georankopt-diagnostico', 'geo-rank-optimizer', $georankopt_lang_dir );
            wp_enqueue_script( 'georankopt-diagnostico' );
        }

        // ── bot-tracker ──
        if ( 'bot-tracker' === $georankopt_tab ) {
            wp_register_script(
                'georankopt-bot-tracker',
                GEORANKOPT_PLUGIN_URL . 'assets/js/admin/bot-tracker.js',
                array( 'jquery', 'wp-i18n', 'georankopt-admin' ),
                GEORANKOPT_VERSION,
                true
            );
            wp_localize_script( 'georankopt-bot-tracker', 'georankoptBotTracker', $this->get_bot_tracker_localize_data() );
            wp_set_script_translations( 'georankopt-bot-tracker', 'geo-rank-optimizer', $georankopt_lang_dir );
            wp_enqueue_script( 'georankopt-bot-tracker' );
        }

        // ── competitors ──
        if ( 'competitors' === $georankopt_tab ) {
            wp_register_script(
                'georankopt-concorrentes',
                GEORANKOPT_PLUGIN_URL . 'assets/js/admin/concorrentes.js',
                array( 'jquery', 'wp-i18n', 'georankopt-admin' ),
                GEORANKOPT_VERSION,
                true
            );
            wp_localize_script( 'georankopt-concorrentes', 'georankoptConcorrentes', $this->get_concorrentes_localize_data() );
            wp_set_script_translations( 'georankopt-concorrentes', 'geo-rank-optimizer', $georankopt_lang_dir );
            wp_enqueue_script( 'georankopt-concorrentes' );
        }

        // ── settings ──
        if ( 'settings' === $georankopt_tab ) {
            wp_register_script(
                'georankopt-configuracao',
                GEORANKOPT_PLUGIN_URL . 'assets/js/admin/configuracao.js',
                array( 'jquery', 'wp-i18n', 'georankopt-admin' ),
                GEORANKOPT_VERSION,
                true
            );
            wp_localize_script( 'georankopt-configuracao', 'georankoptConfiguracao', $this->get_configuracao_localize_data() );
            wp_set_script_translations( 'georankopt-configuracao', 'geo-rank-optimizer', $georankopt_lang_dir );
            wp_enqueue_script( 'georankopt-configuracao' );
        }

        // ── onboarding ──
        if ( 'onboarding' === $georankopt_tab ) {
            wp_register_script(
                'georankopt-onboarding',
                GEORANKOPT_PLUGIN_URL . 'assets/js/admin/onboarding.js',
                array( 'jquery', 'wp-i18n', 'georankopt-admin' ),
                GEORANKOPT_VERSION,
                true
            );
            wp_localize_script( 'georankopt-onboarding', 'georankoptOnboarding', $this->get_onboarding_localize_data() );
            wp_set_script_translations( 'georankopt-onboarding', 'geo-rank-optimizer', $georankopt_lang_dir );
            wp_enqueue_script( 'georankopt-onboarding' );
        }

        // ── pro upsell page (always available — countdown timer only) ──
        if ( 'pro' === $georankopt_tab ) {
            wp_register_script(
                'georankopt-versao-pro',
                GEORANKOPT_PLUGIN_URL . 'assets/js/admin/versao-pro.js',
                array( 'jquery', 'wp-i18n', 'georankopt-admin' ),
                GEORANKOPT_VERSION,
                true
            );
            wp_localize_script( 'georankopt-versao-pro', 'georankoptVersaoPro', $this->get_versao_pro_localize_data() );
            wp_set_script_translations( 'georankopt-versao-pro', 'geo-rank-optimizer', $georankopt_lang_dir );
            wp_enqueue_script( 'georankopt-versao-pro' );
        }
        // Inline CSS from admin templates (registered as plugin asset, enqueued via wp_add_inline_style for WP.org compliance)
        $georankopt_templates_css = <<<'GEO_TMPL_CSS'
/* ── bot-tracker.php ── */
.geo-bt-header { margin-bottom: 24px; }
.geo-bt-header h2 { margin: 0 0 8px; font-family: 'Roboto', sans-serif; font-size: 20px; font-weight: 500; color: var(--md-on-surface); }
.geo-bt-header p { color: var(--md-on-surface-medium); font-size: 14px; margin: 0; }
.geo-bt-header-row { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
.geo-bt-started { display: inline-flex; align-items: flex-start; gap: 5px; margin-top: 10px; padding: 6px 10px; background: #fffbeb; border: 1px solid #fde68a; border-radius: 6px; font-size: 12px; color: #92400e; line-height: 1.5; }
.geo-bt-started strong { color: #78350f; }
.geo-bt-started .dashicons { font-size: 14px; width: 14px; height: 14px; flex-shrink: 0; margin-top: 2px; }
.geo-bt-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 24px; }.geo-bt-kpi-card { padding: 20px; border-radius: var(--md-radius-md); box-shadow: var(--md-elevation-1); background: var(--md-surface); }
.geo-bt-kpi-label { margin: 0 0 6px; font-family: 'Roboto', sans-serif; font-size: 11px; font-weight: 500; color: var(--md-on-surface-medium); text-transform: uppercase; letter-spacing: 1px; display: flex; align-items: center; gap: 5px; }
.geo-bt-dot { width: 7px; height: 7px; border-radius: 50%; display: inline-block; flex-shrink: 0; }
.geo-bt-kpi-value { margin: 0 0 4px; font-family: 'Roboto', sans-serif; font-size: 28px; font-weight: 500; color: var(--md-on-surface); line-height: 1; }
.geo-bt-stars { font-size: 14px; color: #f59e0b; letter-spacing: 1px; margin-bottom: 2px; }
.geo-bt-kpi-sub { font-size: 19px; line-height: 1.3; color: var(--md-on-surface-medium); margin: 0; }
.geo-bt-table-card { background: var(--md-surface); border-radius: var(--md-radius-md); box-shadow: var(--md-elevation-1); overflow: hidden; margin-bottom: 16px; }
.geo-bt-toolbar { display: flex; align-items: center; justify-content: space-between; padding: 16px 20px; border-bottom: 1px solid rgba(0,0,0,.06); gap: 8px; flex-wrap: wrap; }
.geo-bt-toolbar h3 { margin: 0; font-family: 'Roboto', sans-serif; font-size: 14px; font-weight: 500; color: var(--md-on-surface); }
.geo-bt-toolbar-right { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.geo-bt-row-count { font-size: 12px; color: var(--md-on-surface-medium); }
.geo-bt-toggle-label { display: flex; align-items: center; gap: 8px; font-size: 12px; color: var(--md-on-surface-medium); cursor: pointer; user-select: none; }
.geo-bt-toggle { position: relative; width: 36px; height: 20px; flex-shrink: 0; }
.geo-bt-toggle input { opacity: 0; width: 0; height: 0; position: absolute; }
.geo-bt-toggle-track { position: absolute; inset: 0; background: #9ca3af; border-radius: 10px; transition: background .2s; cursor: pointer; }
.geo-bt-toggle input:checked + .geo-bt-toggle-track { background: #2563eb; }
.geo-bt-toggle-thumb { position: absolute; top: 3px; left: 3px; width: 14px; height: 14px; background: #fff; border-radius: 50%; transition: transform .2s; pointer-events: none; box-shadow: 0 1px 3px rgba(0,0,0,.3); }
.geo-bt-toggle input:checked ~ .geo-bt-toggle-thumb { transform: translateX(16px); }
.geo-bt-period-tabs { display: flex; align-items: center; gap: 5px; flex-wrap: wrap; }
.geo-bt-period-btn { font-size: 11px; padding: 4px 12px; border-radius: 20px; border: 1px solid rgba(0,0,0,.15); background: var(--md-surface); color: var(--md-on-surface-medium); cursor: pointer; font-family: 'Roboto', sans-serif; transition: all .15s; }
.geo-bt-period-btn.active { background: var(--md-primary, #f7194e); color: #fff; border-color: var(--md-primary, #f7194e); }
.geo-bt-export-btn { font-size: 11px; padding: 4px 12px; border-radius: 20px; border: 1px solid rgba(0,0,0,.15); background: var(--md-surface); color: var(--md-on-surface-medium); cursor: pointer; display: flex; align-items: center; gap: 4px; }
.geo-bt-export-btn:hover { background: #f0fdf4; color: #065f46; border-color: #6ee7b7; }
table.geo-bt-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.geo-bt-table thead th { padding: 10px 20px; text-align: left; font-size: 11px; font-weight: 500; color: var(--md-on-surface-medium); text-transform: uppercase; letter-spacing: .5px; border-bottom: 1px solid rgba(0,0,0,.06); background: rgba(0,0,0,.02); white-space: nowrap; }
.geo-bt-table tbody tr { border-bottom: 1px solid rgba(0,0,0,.04); transition: background .15s; }
.geo-bt-table tbody tr:last-child { border-bottom: none; }
.geo-bt-table tbody tr.geo-bt-inactive { opacity: .4; }
.geo-bt-table tbody tr:hover { background: rgba(0,0,0,.02); }
.geo-bt-table td { padding: 11px 20px; vertical-align: middle; }
.geo-bt-name { font-weight: 500; font-size: 13px; color: var(--md-on-surface); }
.geo-bt-company { font-size: 11px; color: var(--md-on-surface-medium); margin-top: 1px; }
.geo-bt-pill { display: inline-block; font-size: 11px; font-weight: 500; padding: 2px 9px; border-radius: 20px; white-space: nowrap; }
.geo-bt-pill-assistant { background: #ede9fe; color: #5b21b6; }
.geo-bt-pill-search    { background: #dbeafe; color: #1e40af; }
.geo-bt-pill-crawler   { background: #d1fae5; color: #065f46; }
.geo-bt-pill-se        { background: #fef3c7; color: #78350f; }
.geo-bt-col-label { display: flex; align-items: center; gap: 4px; }
.geo-bt-info { position: relative; display: inline-flex; align-items: center; justify-content: center; width: 14px; height: 14px; border-radius: 50%; border: 1px solid rgba(0,0,0,.2); font-size: 9px; color: var(--md-on-surface-medium); cursor: help; flex-shrink: 0; }
.geo-bt-info .geo-bt-tip { display: none; position: absolute; left: 18px; top: -4px; background: var(--md-surface); border: 1px solid rgba(0,0,0,.12); border-radius: 8px; padding: 10px 12px; font-size: 12px; color: var(--md-on-surface-medium); white-space: nowrap; z-index: 99; box-shadow: 0 4px 12px rgba(0,0,0,.1); line-height: 1.7; min-width: 200px; }
.geo-bt-info:hover .geo-bt-tip { display: block; }
.geo-bt-bar-cell { display: flex; align-items: center; gap: 8px; }
.geo-bt-bar-track { flex: 1; height: 5px; background: rgba(0,0,0,.08); border-radius: 3px; overflow: hidden; min-width: 60px; }
.geo-bt-bar-fill { height: 100%; border-radius: 3px; }
.geo-bt-bar-num { font-size: 13px; font-weight: 500; min-width: 24px; text-align: right; color: var(--md-on-surface); }
.geo-bt-zero { color: var(--md-on-surface-medium); font-size: 13px; }
.geo-bt-btn { font-size: 12px; padding: 5px 12px; border-radius: 6px; border: 1px solid rgba(0,0,0,.15); background: var(--md-surface); color: var(--md-on-surface); cursor: pointer; font-family: 'Roboto', sans-serif; }
.geo-bt-btn:hover { background: rgba(0,0,0,.04); }
.geo-bt-disclaimer { margin-bottom: 24px; padding: 10px 14px; background: rgba(0,0,0,.03); border-radius: 8px; font-size: 12px; color: var(--md-on-surface-medium); display: flex; align-items: flex-start; gap: 6px; line-height: 1.5; }
.geo-bt-pro-gate { background: var(--md-surface); border-radius: var(--md-radius-md); box-shadow: var(--md-elevation-1); padding: 28px; text-align: center; border: 1px dashed #c4b5fd; margin-bottom: 24px; }
.geo-bt-pro-gate h3 { font-size: 16px; font-weight: 500; margin: 0 0 8px; }
.geo-bt-pro-gate p { font-size: 13px; color: var(--md-on-surface-medium); margin: 0 0 16px; }
.geo-bt-pro-features { display: flex; flex-wrap: wrap; justify-content: center; gap: 8px; margin-bottom: 20px; }
.geo-bt-pro-features span { background: var(--md-surface); border: 1px solid rgba(0,0,0,.1); border-radius: 6px; padding: 4px 12px; font-size: 12px; color: var(--md-on-surface-medium); }
.geo-btn-pro { display: inline-block; background: #f7194e; color: #fff; font-weight: 500; font-size: 13px; padding: 10px 24px; border-radius: 8px; text-decoration: none; }
.geo-btn-pro:hover { background: #d4103e; color: #fff; }
.geo-bt-result { margin-top: 8px; font-size: 12px; display: none; }

/* ── versao-pro.php ── */
.geo-pro-page { max-width: 1000px; margin-top: 20px; }

/* Hero */
.geo-upgrade-hero { background: linear-gradient(135deg,#1a1a2e 0%,#16213e 60%,#0f3460 100%); border-radius: 16px; padding: 48px 40px; margin-bottom: 32px; color:#fff; }
.geo-hero-inner { display:flex; align-items:center; gap:40px; }
.geo-hero-left { flex:1; min-width:0; }
.geo-hero-right { flex-shrink:0; }
.geo-upgrade-badge { display:inline-block; background:#f7194e; color:#fff; font-size:11px; font-weight:700; letter-spacing:1.5px; padding:4px 12px; border-radius:20px; margin-bottom:16px; }
.geo-upgrade-hero h2 { color:#fff; font-size:22px; margin:0 0 24px; line-height:1.3; white-space:nowrap; }
.geo-hero-buttons { display:flex; align-items:center; gap:14px; flex-wrap:wrap; margin-bottom:14px; }
.geo-upgrade-guarantee { color:rgba(255,255,255,.5)!important; font-size:12px!important; margin:4px 0 0!important; }
/* Coupon box */
.geo-coupon-box { background:rgba(255,255,255,.08); border:1.5px solid rgba(255,255,255,.18); border-radius:16px; padding:24px 28px; text-align:center; min-width:220px; }
.geo-coupon-label { font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:1.5px; color:rgba(255,255,255,.7); margin-bottom:6px; }
.geo-coupon-discount { font-size:20px; font-weight:700; color:#fff; margin-bottom:14px; }
.geo-coupon-code-wrap { display:flex; align-items:center; justify-content:center; gap:8px; margin-bottom:14px; }
.geo-coupon-code { font-family:monospace; font-size:18px; font-weight:700; letter-spacing:3px; color:#fbbf24; background:rgba(251,191,36,.12); border:1.5px dashed rgba(251,191,36,.4); padding:6px 14px; border-radius:8px; }
.geo-coupon-copy { display:inline-flex; align-items:center; gap:4px; background:rgba(251,191,36,.15); border:1px solid rgba(251,191,36,.4); color:#fbbf24; border-radius:6px; padding:5px 10px; font-size:12px; font-weight:600; cursor:pointer; transition:background .15s; }
.geo-coupon-copy:hover { background:rgba(251,191,36,.3); }
/* Variante Black Friday: caixa preta sobre o hero escuro, com o desconto
   em destaque. Só é emitida enquanto a campanha estiver no ar. */
.geo-coupon-box--bf { background:#0d0d0d; border-color:rgba(251,191,36,.55); box-shadow:0 8px 28px rgba(0,0,0,.45); }
.geo-coupon-box--bf .geo-coupon-label { color:#fbbf24; }
.geo-coupon-box--bf .geo-coupon-discount { font-size:28px; letter-spacing:-.5px; margin-bottom:16px; }
.geo-coupon-coupon-label { font-size:11px; font-weight:600; letter-spacing:.5px; color:rgba(255,255,255,.72); margin-bottom:5px; }
.geo-coupon-copy .dashicons { font-size:14px!important; width:14px!important; height:14px!important; }
.geo-coupon-expires { font-size:11px; color:rgba(255,255,255,.6); margin-bottom:8px; }
.geo-countdown { display:flex; align-items:center; justify-content:center; gap:4px; }
.geo-countdown-unit { display:flex; flex-direction:column; align-items:center; min-width:42px; }
.geo-cd-num { font-size:24px; font-weight:700; color:#fff; line-height:1; font-variant-numeric:tabular-nums; }
.geo-cd-label { font-size:9px; color:rgba(255,255,255,.5); text-transform:uppercase; letter-spacing:1px; margin-top:2px; }
.geo-countdown-sep { font-size:20px; font-weight:700; color:rgba(255,255,255,.4); margin-bottom:10px; }
.geo-coupon-expired .geo-coupon-label { color:rgba(255,255,255,.4); }
.geo-coupon-expired-msg { font-size:12px; color:rgba(255,255,255,.45); margin-top:8px; }

/* Botão Upgrade */
.geo-btn-upgrade-main { display:inline-flex; align-items:center; gap:8px; background:#f7194e; color:#fff!important; text-decoration:none!important; padding:13px 28px; border-radius:999px; font-size:14px; font-weight:700; box-shadow:0 4px 20px rgba(247,25,78,.4); transition:background .15s,transform .15s; border:2px solid #f7194e; cursor:pointer; }
.geo-btn-upgrade-main:hover { background:#d4143f; border-color:#d4143f; transform:translateY(-1px); color:#fff!important; }
.geo-btn-upgrade-main .dashicons { font-size:17px!important; line-height:1!important; }

/* Botão Ativar Licença */
.geo-btn-activate-license { display:inline-flex; align-items:center; gap:8px; background:transparent; color:#fff!important; padding:13px 28px; border-radius:999px; font-size:14px; font-weight:700; border:2px solid #f7194e; transition:background .15s,transform .15s; cursor:pointer; text-decoration:none!important; }
.geo-btn-activate-license:hover { background:rgba(247,25,78,.15); transform:translateY(-1px); }
.geo-btn-activate-license .dashicons { font-size:17px!important; line-height:1!important; }

/* Disclaimer below plans */
.geo-plans-disclaimer { font-size:12px; color:#9ca3af; margin:0 0 32px; line-height:1.5; }
.geo-plans-disclaimer strong { color:#6b7280; font-weight:600; }
/* O badge "Mais Popular" é absoluto em top:-13px, ou seja, sobe acima da
   grid. Como .tab-content > * aplica overflow-x:hidden e a spec converte
   overflow-y de visible para auto nesse caso, tudo que ultrapassa o topo
   era cortado. O padding reserva o espaço dentro da caixa e a margem
   negativa devolve o espaçamento original, sem mexer no overflow. */
.geo-plans-grid { display:grid; grid-template-columns:1fr 1fr 1fr; gap:20px; margin-top:-16px; padding-top:16px; margin-bottom:32px; align-items:stretch; }

.geo-plan-card { background:#fff; border:1px solid #e5e7eb; border-radius:16px; padding:28px 24px; position:relative; display:flex; flex-direction:column; }

/* Popular card highlight */
.geo-plan-card--popular { border:2px solid #f7194e; box-shadow:0 8px 32px rgba(247,25,78,.13); }
.geo-plan-popular-badge { position:absolute; top:-13px; left:50%; transform:translateX(-50%); background:#f7194e; color:#fff; font-size:11px; font-weight:700; padding:4px 16px; border-radius:999px; letter-spacing:.5px; text-transform:uppercase; white-space:nowrap; }

/* Woo card subtle highlight */
.geo-plan-card--woo { border:1px solid #7c3aed33; }

/* Plan header */
.geo-plan-header { margin-bottom:20px; }
.geo-plan-badge { display:inline-block; font-size:11px; font-weight:700; padding:3px 12px; border-radius:999px; letter-spacing:.5px; text-transform:uppercase; margin-bottom:10px; }
.geo-plan-badge--free  { background:#f3f4f6; color:#6b7280; }
.geo-plan-badge--pro   { background:#fef2f2; color:#f7194e; }
.geo-plan-badge--woo   { background:#f5f3ff; color:#7c3aed; }
.geo-plan-name { margin:0; font-size:17px; font-weight:700; color:#111; }

/* Feature list */
.geo-plan-features { list-style:none; margin:0 0 24px; padding:0; display:flex; flex-direction:column; gap:10px; flex:1; }
.geo-plan-features li { display:flex; align-items:flex-start; gap:9px; font-size:13px; color:#374151; line-height:1.45; }
.geo-check { flex-shrink:0; font-size:13px; font-weight:700; color:#9ca3af; margin-top:1px; }
.geo-check--pro { color:#f7194e; }
.geo-check--woo { color:#7c3aed; }

/* Footer button */
.geo-plan-footer { margin-top:auto; }
.geo-plan-btn { display:flex; align-items:center; justify-content:center; gap:8px; width:100%; padding:11px 20px; border-radius:999px; font-size:13px; font-weight:700; text-decoration:none!important; transition:transform .15s, box-shadow .15s; cursor:pointer; border:none; box-sizing:border-box; }
.geo-plan-btn--pro { background:#f7194e; color:#fff!important; box-shadow:0 4px 14px rgba(247,25,78,.3); }
.geo-plan-btn--pro:hover { transform:translateY(-1px); box-shadow:0 6px 20px rgba(247,25,78,.4); }
.geo-plan-btn--woo { background:#7c3aed; color:#fff!important; box-shadow:0 4px 14px rgba(124,58,237,.25); }
.geo-plan-btn--woo:hover { transform:translateY(-1px); box-shadow:0 6px 20px rgba(124,58,237,.35); }
.geo-plan-btn .dashicons { font-size:15px!important; width:15px!important; height:15px!important; }

/* Modal overlay */
.geo-modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,.55); z-index:99999; display:flex; align-items:center; justify-content:center; }
.geo-modal-box { background:#fff; border-radius:16px; padding:40px 36px; max-width:460px; width:90%; position:relative; text-align:center; box-shadow:0 20px 60px rgba(0,0,0,.25); }
.geo-modal-close { position:absolute; top:14px; right:16px; background:none; border:none; font-size:18px; cursor:pointer; color:#9ca3af; line-height:1; padding:0; }
.geo-modal-close:hover { color:#111; }
.geo-modal-icon { font-size:40px!important; color:#f7194e; margin-bottom:12px; display:block; }
.geo-modal-box h3 { margin:0 0 8px; font-size:20px; color:#111; }
.geo-modal-box > p { color:#6b7280; font-size:14px; margin:0 0 24px; }
.geo-modal-form { display:flex; flex-direction:column; gap:10px; text-align:left; }
.geo-modal-input { width:100%; padding:10px 14px; border:1px solid #d1d5db; border-radius:8px; font-size:14px; box-sizing:border-box; }
.geo-modal-input:focus { border-color:#f7194e; outline:none; box-shadow:0 0 0 3px rgba(247,25,78,.12); }
.geo-modal-btn { display:flex; align-items:center; justify-content:center; gap:8px; background:#f7194e; color:#fff; border:none; border-radius:8px; padding:12px; font-size:15px; font-weight:700; cursor:pointer; transition:background .15s; margin-top:4px; }
.geo-modal-btn:hover { background:#d4143f; }
.geo-modal-btn:disabled { opacity:.6; cursor:not-allowed; }
.geo-modal-btn-icon { font-size:17px!important; }
.geo-modal-message { margin-top:14px; padding:10px 14px; border-radius:8px; font-size:13px; text-align:left; }
.geo-msg-success { background:#d1fae5; color:#065f46; border:1px solid #6ee7b7; }
.geo-msg-error   { background:#fee2e2; color:#991b1b; border:1px solid #fca5a5; }
.geo-modal-hint { margin:16px 0 0; font-size:13px; color:#9ca3af; }
.geo-modal-hint a { color:#f7194e; font-weight:600; text-decoration:none; }

/* Active panel — redesign */
.geo-pro-active-panel {
    background: #fff;
    border: 1px solid #e5e7eb;
    border-radius: 16px;
    overflow: hidden;
    max-width: 640px;
    box-shadow: 0 2px 12px rgba(0,0,0,.06);
}

/* Status banner — topo verde */
.geo-pro-status-banner {
    display: flex;
    align-items: center;
    justify-content: space-between;
    background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
    border-bottom: 1px solid #a7f3d0;
    padding: 24px 28px;
    gap: 16px;
}
.geo-pro-status-left {
    display: flex;
    align-items: center;
    gap: 14px;
}
.geo-pro-status-dot {
    width: 14px;
    height: 14px;
    border-radius: 50%;
    background: #10b981;
    flex-shrink: 0;
    box-shadow: 0 0 0 4px rgba(16,185,129,.2);
}
.geo-pro-status-label {
    margin: 0 0 3px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .8px;
    color: #059669;
}
.geo-pro-status-title {
    margin: 0;
    font-size: 15px;
    font-weight: 700;
    color: #065f46;
    line-height: 1.3;
}
.geo-pro-status-badge {
    flex-shrink: 0;
    background: #10b981;
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    padding: 5px 14px;
    border-radius: 999px;
    letter-spacing: .4px;
}

/* Detalhes em grid */
.geo-pro-details-grid {
    padding: 8px 0;
}
.geo-pro-detail-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 28px;
    border-bottom: 1px solid #f9fafb;
}
.geo-pro-detail-item:last-child { border-bottom: none; }
.geo-pro-detail-label {
    font-size: 13px;
    color: #6b7280;
    font-weight: 500;
}
.geo-pro-detail-value {
    font-size: 13px;
    color: #111827;
    font-weight: 500;
}

/* Rodapé desativar */
.geo-pro-active-footer {
    border-top: 1px solid #f3f4f6;
    padding: 18px 28px;
    background: #fafafa;
}

/* Deactivate section — keep old class too */
.geo-pro-deactivate-section { border-top:1px solid #f3f4f6; padding-top:20px; margin-top:4px; }
.geo-btn-deactivate { display:inline-flex; align-items:center; gap:6px; background:transparent; color:#dc2626; border:1.5px solid #fca5a5; border-radius:999px; padding:8px 18px; font-size:13px; font-weight:600; cursor:pointer; transition:background .15s,border-color .15s; }
.geo-btn-deactivate:hover { background:#fee2e2; border-color:#dc2626; }
.geo-btn-deactivate .dashicons { font-size:15px!important; width:15px!important; height:15px!important; }
.geo-deactivate-hint { color:#9ca3af; font-size:12px; margin:8px 0 0; }

/* Logo: mix-blend-mode remove fundo preto/branco */
.geo-admin-logo { mix-blend-mode: multiply; }

@media (max-width:900px) {
    .geo-plans-grid { grid-template-columns:1fr; }
    .geo-plan-card--popular { margin-top:16px; }
}
@media (max-width:780px) {
    .geo-hero-buttons { flex-direction:column; align-items:flex-start; }
    .geo-upgrade-hero { padding:32px 24px; }
    .geo-hero-inner { flex-direction:column; gap:24px; }
    .geo-coupon-box { width:100%; }
    .geo-modal-box { padding:32px 24px; }
}

/* ── concorrentes.php ── */
.geo-competitor-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 16px;
    margin-top: 20px;
}
.geo-competitor-grid-card {
    background: var(--md-surface);
    border-radius: var(--md-radius-md);
    box-shadow: var(--md-elevation-1);
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 0;
    transition: box-shadow 0.2s;
}
.geo-competitor-grid-card:hover { box-shadow: var(--md-elevation-3); }
.geo-competitor-grid-card .geo-card-header {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}
.geo-competitor-grid-card .geo-card-url {
    font-weight: 600;
    font-size: 13px;
    color: var(--md-on-surface);
    flex: 1;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    font-family: 'Roboto', sans-serif;
}
.geo-competitor-grid-card .geo-card-actions { display: flex; gap: 6px; flex-shrink: 0; }
.geo-competitor-grid-card .geo-competitor-files { display: flex; flex-direction: column; gap: 4px; }
.geo-competitor-grid-card .geo-competitor-file-row {
    display: flex;
    align-items: center;
    gap: 6px;
    padding: 5px 8px;
    border-radius: 6px;
    font-size: 12px;
}
.geo-competitor-grid-card .geo-file-status-icon { font-size: 14px !important; width: 14px !important; height: 14px !important; flex-shrink: 0; }
.geo-competitor-grid-card .geo-file-name { font-family: monospace; font-size: 11px; color: var(--md-on-surface); flex-shrink: 0; min-width: 80px; }
.geo-competitor-grid-card .geo-file-label { font-size: 11px; color: var(--md-on-surface-light); flex: 1; }
.geo-competitor-grid-card .geo-competitor-timestamp { font-size: 11px; color: var(--md-on-surface-light); margin: 10px 0 0; display: flex; align-items: center; gap: 4px; }
.geo-competitor-grid-card .geo-competitor-timestamp .dashicons { font-size: 12px !important; width: 12px !important; height: 12px !important; color: var(--md-error); }
.geo-add-url-bar { display: flex; align-items: center; gap: 10px; margin-top: 12px; flex-wrap: wrap; }
.geo-add-url-bar input {
    flex: 0 1 480px;
    height: 32px !important;
    padding: 0 12px !important;
    border: 1px solid var(--md-secondary-light) !important;
    border-radius: var(--md-radius-sm) !important;
    font-size: 13px !important;
    font-family: 'Roboto', sans-serif !important;
    background: var(--md-surface) !important;
    box-sizing: border-box !important;
    transition: border-color 0.15s !important;
}
.geo-add-url-bar input:focus { outline: none !important; border-color: var(--md-primary) !important; box-shadow: 0 0 0 2px var(--md-primary-surface) !important; }

/* ── widget-dashboard.php ── */
.georankopt-widget {
    padding: 10px 0;
}

.widget-stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-bottom: 20px;
}

.stat-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 15px;
    background: #f8f9fa;
    border-radius: 6px;
    text-align: center;
}

.stat-label {
    font-size: 12px;
    color: #666;
    text-transform: uppercase;
    margin-bottom: 8px;
}

.stat-value {
    font-size: 20px;
    font-weight: bold;
    color: #333;
}

.widget-categories {
    display: flex;
    flex-direction: column;
    gap: 10px;
    margin-bottom: 20px;
}

.category-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 10px;
    background: #f8f9fa;
    border-radius: 6px;
    border-left: 4px solid #007cba;
}

.category-item.excellent {
    border-left-color: #27ae60;
}

.category-item.good {
    border-left-color: #f39c12;
}

.category-item.needs-improvement {
    border-left-color: #e74c3c;
}

.category-icon {
    font-size: 18px;
}

.category-label {
    flex: 1;
    font-size: 12px;
    font-weight: 500;
}

.category-count {
    font-weight: bold;
    color: #333;
}

.widget-recent {
    margin-bottom: 20px;
}

.widget-recent h4 {
    margin: 0 0 10px 0;
    font-size: 12px;
    text-transform: uppercase;
    color: #666;
}

.recent-list {
    list-style: none;
    padding: 0;
    margin: 0;
}

.recent-list li {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #e5e5e5;
    font-size: 12px;
}

.recent-list li:last-child {
    border-bottom: none;
}

.recent-list a {
    flex: 1;
    color: #0073aa;
    text-decoration: none;
}

.recent-list a:hover {
    text-decoration: underline;
}

.score-badge {
    padding: 3px 8px;
    background: #e8f5e9;
    border-radius: 3px;
    font-weight: bold;
    color: #27ae60;
    font-size: 11px;
}

.score-badge.not-analyzed {
    background: #f5f5f5;
    color: #999;
}

.widget-actions {
    text-align: center;
    padding-top: 10px;
    border-top: 1px solid #e5e5e5;
}

.widget-actions .button {
    width: 100%;
}
/* ── versao-pro.php: layout compacto (3.9.40) ──
   Faixa no lugar do banner grande, cupom em etiqueta, card do recurso
   "Marca nas IAs" e botões no topo dos planos, para os planos aparecerem
   na primeira rolagem em monitores menores. */
.geo-upgrade-hero--compact { padding:18px 24px; margin-bottom:16px; }
.geo-upgrade-hero--compact .geo-hero-inner { gap:20px; flex-wrap:wrap; }
.geo-upgrade-hero--compact .geo-upgrade-badge { margin-bottom:8px; }
.geo-upgrade-hero--compact h2 { font-size:19px; margin:0 0 6px; white-space:normal; }
.geo-upgrade-hero--compact .geo-upgrade-guarantee { margin:0!important; }
.geo-upgrade-hero--compact .geo-btn-activate-license { margin-top:10px; }
.geo-coupon-box--compact { padding:12px 16px; min-width:0; }
.geo-coupon-box--compact .geo-coupon-discount { font-size:20px; color:#fbbf24; margin-bottom:8px; letter-spacing:0; }
.geo-coupon-ticket { display:flex; align-items:center; gap:8px; border:1.5px dashed #fbbf24; border-radius:8px; padding:5px 6px 5px 10px; margin-bottom:8px; }
.geo-coupon-ticket > .dashicons { color:#fbbf24; font-size:18px; width:18px; height:18px; }
.geo-coupon-ticket-text { color:#fff; font-size:13px; white-space:nowrap; }
.geo-coupon-ticket .geo-coupon-code { font-size:15px; letter-spacing:2px; color:#fff; background:none; border:0; padding:0; border-radius:0; }
.geo-coupon-ticket .geo-coupon-copy { background:#fbbf24; border-color:#fbbf24; color:#111; padding:3px 9px; }
.geo-coupon-ticket .geo-coupon-copy:hover { background:#f59e0b; }
.geo-countdown--inline { display:flex; align-items:baseline; justify-content:center; gap:2px; font-size:12px; color:rgba(255,255,255,.65); }
.geo-countdown--inline .geo-countdown-label { margin-right:5px; }
.geo-countdown--inline .geo-cd-num { font-size:13px; }
.geo-countdown--inline .geo-cd-label { font-size:11px; margin:0; text-transform:none; letter-spacing:0; color:rgba(255,255,255,.65); }
.geo-countdown--inline .geo-countdown-sep { font-size:12px; margin:0 3px; }

.geo-brand-promo { display:grid; grid-template-columns:minmax(0,1.1fr) minmax(0,1fr); gap:16px; align-items:center; background:#1a1a1a; border:1.5px solid rgba(251,191,36,.55); border-radius:14px; padding:12px 18px; margin-bottom:28px; color:#e8e8e8; }
.geo-brand-promo .geo-brand-promo-title { display:flex; align-items:center; flex-wrap:wrap; gap:8px; color:#fff; font-size:16px; margin:0 0 5px; line-height:1.25; }
.geo-brand-promo-badge { background:#fbbf24; color:#111; font-size:10px; font-weight:700; letter-spacing:.8px; text-transform:uppercase; padding:3px 7px; border-radius:4px; line-height:1.2; }
.geo-brand-promo .geo-brand-promo-desc { color:rgba(255,255,255,.75); font-size:12.5px; line-height:1.45; margin:0; }
.geo-brand-promo-example { align-self:center; border:1px dashed rgba(251,191,36,.45); background:rgba(251,191,36,.08); border-radius:10px; padding:8px 12px; }
.geo-brand-promo-example-q { font-size:11px; color:rgba(255,255,255,.6); margin-bottom:4px; }
.geo-brand-promo-table { width:100%; border-collapse:collapse; font-size:12.5px; }
.geo-brand-promo-table th { text-align:left; font-weight:500; color:rgba(255,255,255,.55); padding:1px 8px 1px 0; }
.geo-brand-promo-table td { color:#e8e8e8; padding:1px 8px 1px 0; }
.geo-brand-promo-table td:first-child { color:#fff; font-weight:600; }
.geo-brand-promo-table td.is-yes { color:#fbbf24; }

.geo-plan-card .geo-plan-header { margin-bottom:14px; }
.geo-plan-cta { margin-bottom:18px; }
.geo-plan-btn--current { background:#f3f4f6; color:#6b7280!important; cursor:default; box-shadow:none; }
.geo-plan-features .geo-plan-feature--new { align-items:center; font-weight:600; color:#111; }
.geo-new-badge { background:#fbbf24; color:#111; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:.5px; padding:2px 6px; border-radius:4px; flex-shrink:0; }

@media (max-width: 900px) {
    .geo-brand-promo { grid-template-columns:1fr; }
}
GEO_TMPL_CSS;
        wp_add_inline_style( 'georankopt-admin-modern', $georankopt_templates_css );
    }

    /**
     * Imprime CSS crítico inline no <head> para evitar tela branca no dashboard.
     * Garante que os cards skeleton aparecem imediatamente, antes do CSS completo carregar.
     */
    /**
     * Remove todos os admin notices de terceiros quando o usuário está
     * numa página do GEO Rank Optimizer — mesmo comportamento do Rank Math,
     * Yoast e outros plugins de nível enterprise.
     *
     * Preserva apenas os notices do próprio plugin (prefixo 'geo_').
     */
    public function suppress_third_party_notices(): void {
        $screen = get_current_screen();
        if ( ! $screen || strpos( $screen->id, 'geo-rank-optimizer' ) === false ) {
            return;
        }

        // Remover todos os hooks de notices registrados por terceiros
        remove_all_actions( 'admin_notices' );
        remove_all_actions( 'all_admin_notices' );
        remove_all_actions( 'network_admin_notices' );
    }

    public function print_critical_css( $hook ) {
        if ( strpos( $hook, 'geo-rank-optimizer' ) === false ) {
            return;
        }
        $css = <<<'GEO_CSS'
            .georankopt-dashboard,
            .geo-woo-dashboard {
                opacity: 1 !important;
                visibility: visible !important;
            }
            .dashboard-grid {
                display: grid;
                grid-template-columns: repeat(4, 1fr);
                gap: 16px;
                margin-bottom: 24px;
            }
            .dashboard-card {
                background: #fff;
                border-radius: 8px;
                box-shadow: 0 1px 3px rgba(0,0,0,0.08);
                padding: 20px;
                display: flex;
                align-items: center;
                gap: 16px;
                min-height: 80px;
            }
            .card-icon {
                width: 48px;
                height: 48px;
                border-radius: 12px;
                background: rgba(232,57,57,0.08);
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }
            .card-content h3 {
                margin: 0 0 4px;
                font-size: 11px;
                text-transform: uppercase;
                color: #888;
                font-weight: 500;
                letter-spacing: 0.5px;
            }
            .card-value {
                margin: 0;
                font-size: 28px;
                font-weight: 700;
                color: #1a1a1a;
                line-height: 1;
            }
            .geo-stat-loading {
                display: inline-block;
                width: 40px;
                height: 14px;
                background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
                background-size: 200% 100%;
                animation: geo-shimmer 1.2s infinite;
                border-radius: 4px;
                vertical-align: middle;
            }
            @keyframes geo-shimmer {
                0%   { background-position: 200% 0; }
                100% { background-position: -200% 0; }
            }
GEO_CSS;
        wp_add_inline_style( 'georankopt-admin-modern', $css );
    }

        /**
     * Expõe get_dashboard_stats para uso no template (pré-carregamento sem AJAX)
     */
    public function get_dashboard_stats_public() {
        return $this->get_dashboard_stats();
    }

    /**
     * Registrar metabox
     */
    public function register_metabox() {
        add_meta_box(
            'georankopt-score',
            __('GEO Rank Optimizer', 'geo-rank-optimizer'),
            [$this, 'render_metabox_score'],
            'post',
            'side',
            'high'
        );
    }

    /**
     * Renderizar metabox de score
     */
    public function render_metabox_score($post) {
        $georankopt_score = get_post_meta($post->ID, '_georankopt_ai_score', true) ?: 0;
        $georankopt_analysis = get_post_meta($post->ID, '_georankopt_ai_analysis', true);
        include GEORANKOPT_PLUGIN_DIR . 'templates/admin/metabox-score.php';
    }

    /**
     * Retorna labels dos grupos com fallback por locale
     */
    private function get_group_labels() {
        $labels_i18n = [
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

        $locale = get_locale();
        if (isset($labels_i18n[$locale])) {
            return $labels_i18n[$locale];
        }

        return [
            'structure'  => 'Content Structure',
            'semantic'   => 'Semantic Analysis',
            'seo'        => 'Technical SEO',
            'readability'=> 'Readability',
            'context'    => 'Context',
            'generative' => 'Generative Search',
            'technical'  => 'Technical Formatting',
            'authority'  => 'Authority',
        ];
    }

    /**
     * Registrar dashboard widget
     */
    public function register_dashboard_widget() {
        wp_add_dashboard_widget(
            'georankopt-dashboard',
            __('GEO Rank Optimizer - Overview', 'geo-rank-optimizer'),
            [$this, 'render_dashboard_widget']
        );
    }

    /**
     * Renderizar dashboard widget
     */
    public function render_dashboard_widget() {
        include GEORANKOPT_PLUGIN_DIR . 'templates/admin/widget-dashboard.php';
    }

    /**
     * Adicionar coluna customizada
     */
    public function add_score_column($columns) {
        $columns['georankopt_score'] = __('GEO Rank Optimizer Score', 'geo-rank-optimizer');
        return $columns;
    }

    /**
     * Renderizar coluna customizada
     */
    public function render_score_column($column, $post_id) {
        if ($column === 'georankopt_score') {
            $score = get_post_meta($post_id, '_georankopt_ai_score', true);

            if ($score) {
                $color = $score >= 80 ? '#27ae60' : ($score >= 50 ? '#f39c12' : '#e74c3c');
                $emoji = $score >= 80 ? '🟢' : ($score >= 50 ? '🟡' : '🔴');

                printf(
                    '<span style="color: %s; font-weight: bold;">%s %d/100</span>',
                    esc_attr($color),
                    esc_html($emoji),
                    intval($score)
                );
            } else {
                echo '<span style="color: #95a5a6;">' . esc_html(__('Not analyzed', 'geo-rank-optimizer')) . '</span>';
            }
        }
    }

    /**
     * Tornar coluna ordenável
     */
    public function make_score_column_sortable($columns) {
        $columns['georankopt_score'] = 'georankopt_score';
        return $columns;
    }

    /**
     * Adicionar menu na barra de administração
     */
    public function add_admin_bar_menu($wp_admin_bar) {
        if (!current_user_can('manage_options')) {
            return;
        }

        $wp_admin_bar->add_menu([
            'id' => 'geo-rank-optimizer',
            'title' => __('GEO Rank Optimizer', 'geo-rank-optimizer'),
            'href' => admin_url('admin.php?page=geo-rank-optimizer'),
        ]);
    }

    /**
     * AJAX: Analisar post
     */
    public function ajax_analyze_post() {
        check_ajax_referer('georankopt_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => __('Permission denied', 'geo-rank-optimizer')]);
        }

        $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

        if (!$post_id) {
            wp_send_json_error(['message' => __('Invalid post', 'geo-rank-optimizer')]);
        }

        // Executar análise
        $optimizer = \GeoRankOpt\Optimizer\GeoIaWpAiOptimizer::get_instance();
        $result = $optimizer->analyze_post($post_id);

        if ($result) {
            // Gerar Schema Markup otimizado após análise
            $schema_generator = \GeoRankOpt\Schema\GeoIaWpSchemaGenerator::get_instance();
            $schema_generator->generate_optimized_schema($post_id, $result);
            
            wp_send_json_success($result);
        } else {
            wp_send_json_error(['message' => __('Error analyzing post', 'geo-rank-optimizer')]);
        }
    }

    /**
     * AJAX: Obter dados do dashboard
     */
    public function ajax_get_dashboard_data() {
        check_ajax_referer('georankopt_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied', 'geo-rank-optimizer')]);
        }

        // Obter estatísticas
        $stats = $this->get_dashboard_stats();

        wp_send_json_success($stats);
    }

    /**
     * AJAX: Gerar arquivo
     */
    public function ajax_generate_file() {
        check_ajax_referer('georankopt_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied', 'geo-rank-optimizer')]);
        }

        $file = isset($_POST['file']) ? sanitize_text_field( wp_unslash( $_POST['file'] ) ) : '';

        if (!in_array($file, ['llms.txt', 'ai.txt', 'llm-full.txt'])) {
            wp_send_json_error(['message' => __('Invalid file', 'geo-rank-optimizer')]);
        }

        if ($file === 'llm-full.txt') {
            $result = \GeoRankOpt\Generators\GeoOptimizerLlmFullGenerator::generate_llm_full();
            if (is_wp_error($result)) {
                wp_send_json_error(['message' => $result->get_error_message()]);
            }
            \GeoRankOpt\Robots\GeoIaWpRobotsManager::get_instance()->update_robots_txt_file();
            $this->refresh_llm_status_options();
            wp_send_json_success(['message' => $result['message']]);
        }

        $generator = GeoIaWpFileGenerator::get_instance();

        if ($file === 'llms.txt') {
            $result = $generator->generate_llms_txt();
        } else {
            $result = $generator->generate_ai_txt();
        }

        if ($result) {
            \GeoRankOpt\Robots\GeoIaWpRobotsManager::get_instance()->update_robots_txt_file();
            $this->refresh_llm_status_options();
            wp_send_json_success(['message' => __('File generated successfully', 'geo-rank-optimizer')]);
        } else {
            wp_send_json_error(['message' => __('Error generating file', 'geo-rank-optimizer')]);
        }
    }

    /**
     * Re-verifica acessibilidade dos arquivos LLM e atualiza ambas as options
     * que alimentam o Dashboard (georankopt_llm_accessibility_alert e
     * georankopt_site_visibility). Chamado após cada geração e exclusão para
     * manter as duas seções do Dashboard sincronizadas.
     */
    private function refresh_llm_status_options() {
        // 1. Acessibilidade (alerta laranja no topo do Dashboard)
        if ( class_exists( '\GeoRankOpt\Core\GeoIaWpCore' ) ) {
            \GeoRankOpt\Core\GeoIaWpCore::get_instance()->check_llm_accessibility();
        }
        // 2. Visibilidade para Agentes de IA (cards no Dashboard)
        if ( class_exists( '\GeoRankOpt\Competitor\GeoCompetitorAnalyzer' ) ) {
            $analyzer = \GeoRankOpt\Competitor\GeoCompetitorAnalyzer::get_instance();
            $base_url = rtrim( home_url(), '/' );
            $data     = $analyzer->analyze( $base_url );
            update_option( 'georankopt_site_visibility', [
                'results'  => $data['results'],
                'analyzed' => $data['analyzed'],
            ] );
        }
    }

    /**
     * AJAX: Deletar arquivo
     */
    public function ajax_delete_file() {
        check_ajax_referer('georankopt_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied', 'geo-rank-optimizer')]);
        }

        $file = isset($_POST['file']) ? sanitize_text_field( wp_unslash( $_POST['file'] ) ) : '';

        if (!in_array($file, ['llms.txt', 'ai.txt', 'llm-full.txt'])) {
            wp_send_json_error(['message' => __('Invalid file', 'geo-rank-optimizer')]);
        }

        // Deletar llm-full.txt
        if ($file === 'llm-full.txt') {
            if ( ! function_exists( 'WP_Filesystem' ) ) {
                require_once ABSPATH . 'wp-admin/includes/file.php';
            }
            WP_Filesystem();
            global $wp_filesystem;

            $file_path = \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'llm-full.txt';
            if ( $wp_filesystem->exists( $file_path ) ) {
                $result = $wp_filesystem->delete( $file_path );
            } else {
                $result = true;
            }
            if ($result) {
                \GeoRankOpt\Robots\GeoIaWpRobotsManager::get_instance()->update_robots_txt_file();
                $this->refresh_llm_status_options();
                wp_send_json_success(['message' => __('File deleted successfully', 'geo-rank-optimizer')]);
            } else {
                wp_send_json_error(['message' => __('Error deleting file', 'geo-rank-optimizer')]);
            }
        }

        $generator = GeoIaWpFileGenerator::get_instance();
        $result = $generator->delete_file($file);

        if ($result) {
            \GeoRankOpt\Robots\GeoIaWpRobotsManager::get_instance()->update_robots_txt_file();
            $this->refresh_llm_status_options();
            wp_send_json_success(['message' => __('File deleted successfully', 'geo-rank-optimizer')]);
        } else {
            wp_send_json_error(['message' => __('Error deleting file', 'geo-rank-optimizer')]);
        }
    }

    /**
     * AJAX: Salvar configurações
     */
    public function ajax_save_config() {
        check_ajax_referer('georankopt_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('Permission denied', 'geo-rank-optimizer')]);
        }

        $schema_enabled = isset($_POST['schema_enabled']) ? intval($_POST['schema_enabled']) : 0;
        $schema_org_enabled = isset($_POST['schema_org_enabled']) ? intval($_POST['schema_org_enabled']) : 0;
        $og_enabled = isset($_POST['og_enabled']) ? intval($_POST['og_enabled']) : 0;

        update_option('georankopt_enable_schema_markup', $schema_enabled);
        update_option('georankopt_enable_schema_organization', $schema_org_enabled);
        update_option('georankopt_enable_open_graph', $og_enabled);

        wp_send_json_success(['message' => __('Settings saved successfully', 'geo-rank-optimizer')]);
    }


    /**
     * AJAX: Obter análise do post
     */
    public function ajax_get_post_analysis() {
        check_ajax_referer('georankopt_nonce', 'nonce');

        if (!current_user_can('edit_posts')) {
            wp_send_json_error(['message' => __('Permission denied', 'geo-rank-optimizer')]);
        }

        $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;

        if (!$post_id) {
            wp_send_json_error(['message' => __('Invalid post', 'geo-rank-optimizer')]);
        }

        // Obter analise salva
        $score = get_post_meta($post_id, '_georankopt_ai_score', true);
        $analysis = get_post_meta($post_id, '_georankopt_ai_analysis', true);
        $recommendations = get_post_meta($post_id, '_georankopt_ai_recommendations', true);
        $criteria_scores = get_post_meta($post_id, '_georankopt_criteria_scores', true);
        $last_analysis = get_post_meta($post_id, '_georankopt_ai_last_analysis', true);

        if (!$score) {
            wp_send_json_error(['message' => __('No analysis found for this post', 'geo-rank-optimizer'), 'code' => 'no_analysis']);
        }

        // Traduzir recomendações dinamicamente para o idioma atual do WordPress
        if (is_array($recommendations)) {
            $optimizer = \GeoRankOpt\Optimizer\GeoIaWpAiOptimizer::get_instance();
            $recommendations = $optimizer->translate_recommendations($recommendations);
        }

        wp_send_json_success([
            'overall_score' => intval($score),
            'analysis' => is_array($analysis) ? $analysis : [],
            'recommendations' => is_array($recommendations) ? $recommendations : [],
            'criteria_scores' => is_array($criteria_scores) ? $criteria_scores : [],
            'last_analysis' => $last_analysis ? wp_date('d/m/Y H:i', strtotime($last_analysis)) : ''
        ]);
    }

    /**
     * Obter estatísticas do dashboard
     *
     * @return array
     */
    private function get_dashboard_stats() {
        global $wpdb;

        // Total de posts publicados
        $total_posts = wp_count_posts('post')->publish;

        // Posts analisados (apenas publicados)
        $analyzed = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required for real-time bot tracking data
            "SELECT COUNT(pm.post_id) FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE pm.meta_key = '_georankopt_ai_score' AND pm.meta_value > 0
            AND p.post_status = 'publish' AND p.post_type = 'post'"
        );

        // Score médio (apenas publicados)
        $avg_score = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required for real-time bot tracking data
            "SELECT AVG(CAST(pm.meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE pm.meta_key = '_georankopt_ai_score'
            AND p.post_status = 'publish' AND p.post_type = 'post'"
        );

        // Posts por categoria de score (apenas publicados)
        $excellent = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required for real-time bot tracking data
            "SELECT COUNT(pm.post_id) FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE pm.meta_key = '_georankopt_ai_score' AND CAST(pm.meta_value AS UNSIGNED) >= 80
            AND p.post_status = 'publish' AND p.post_type = 'post'"
        );

        $good = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required for real-time bot tracking data
            "SELECT COUNT(pm.post_id) FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE pm.meta_key = '_georankopt_ai_score' AND CAST(pm.meta_value AS UNSIGNED) >= 50 AND CAST(pm.meta_value AS UNSIGNED) < 80
            AND p.post_status = 'publish' AND p.post_type = 'post'"
        );

        $needs_improvement = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required for real-time bot tracking data
            "SELECT COUNT(pm.post_id) FROM {$wpdb->postmeta} pm
            INNER JOIN {$wpdb->posts} p ON pm.post_id = p.ID
            WHERE pm.meta_key = '_georankopt_ai_score' AND CAST(pm.meta_value AS UNSIGNED) < 50
            AND p.post_status = 'publish' AND p.post_type = 'post'"
        );

        return [
            'total_posts'      => intval($total_posts),
            'analyzed'         => intval($analyzed),
            'not_analyzed'     => intval($total_posts - $analyzed),
            'avg_score'        => round(floatval($avg_score), 1),
            'excellent'        => intval($excellent),
            'good'             => intval($good),
            'needs_improvement'=> intval($needs_improvement),
            'score_history'    => $this->get_score_history( round(floatval($avg_score), 1) ),
            'urgent_posts'     => $this->get_urgent_posts(),
            'top_posts'        => $this->get_top_posts(),
        ];
    }

    /**
     * Salva snapshot semanal do score médio e retorna histórico das últimas 8 semanas.
     */
    private function get_score_history( $current_avg ) {
        $history = get_option( 'georankopt_score_history', [] );

        // Sanitizar: remover chaves que não sejam datas válidas no formato Y-m-d
        $history = array_filter( $history, function( $key ) {
            if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $key ) ) return false;
            $d = \DateTime::createFromFormat( 'Y-m-d', $key );
            return $d && $d->format( 'Y-m-d' ) === $key;
        }, ARRAY_FILTER_USE_KEY );

        // Usar wp_date() para respeitar o timezone configurado no WordPress
        $day_key = wp_date( 'Y-m-d' );

        // Salvar snapshot do dia atual
        $history[ $day_key ] = $current_avg;

        // Manter apenas os últimos 30 dias
        if ( count( $history ) > 30 ) {
            ksort( $history );
            $history = array_slice( $history, -30, 30, true );
        }

        update_option( 'georankopt_score_history', $history );

        // Formatar para o gráfico — ksort por Y-m-d garante ordem cronológica
        ksort( $history );
        $labels = [];
        $values = [];
        foreach ( $history as $day => $avg ) {
            $ts       = strtotime( $day . ' 12:00:00' ); // meio-dia evita ambiguidade de DST
            $labels[] = date_i18n( 'd/m', $ts );
            $values[] = floatval( $avg );
        }

        return [ 'labels' => $labels, 'values' => $values ];
    }

    /**
     * Retorna os 5 posts com menor score (apenas publicados e já analisados).
     */
    private function get_urgent_posts() {
        global $wpdb;

        $rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required for real-time bot tracking data
            "SELECT p.ID, p.post_title, pm.meta_value AS score
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
             WHERE p.post_status = 'publish'
               AND p.post_type  = 'post'
               AND pm.meta_key  = '_georankopt_ai_score'
               AND CAST(pm.meta_value AS UNSIGNED) > 0
             ORDER BY CAST(pm.meta_value AS UNSIGNED) ASC
             LIMIT 5"
        );

        $posts = [];
        foreach ( $rows as $row ) {
            $posts[] = [
                'id'       => intval( $row->ID ),
                'title'    => esc_html( $row->post_title ),
                'score'    => intval( $row->score ),
                'edit_url' => esc_url( get_edit_post_link( $row->ID, 'raw' ) ),
            ];
        }
        return $posts;
    }

    /**
     * Retorna os 5 posts com maior score (apenas publicados e já analisados).
     */
    private function get_top_posts() {
        global $wpdb;

        $rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required for real-time bot tracking data
            "SELECT p.ID, p.post_title, pm.meta_value AS score
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
             WHERE p.post_status = 'publish'
               AND p.post_type  = 'post'
               AND pm.meta_key  = '_georankopt_ai_score'
               AND CAST(pm.meta_value AS UNSIGNED) > 0
             ORDER BY CAST(pm.meta_value AS UNSIGNED) DESC
             LIMIT 5"
        );

        $posts = [];
        foreach ( $rows as $row ) {
            $posts[] = [
                'id'       => intval( $row->ID ),
                'title'    => esc_html( $row->post_title ),
                'score'    => intval( $row->score ),
                'edit_url' => esc_url( get_edit_post_link( $row->ID, 'raw' ) ),
            ];
        }
        return $posts;
    }

    /**
     * AJAX: Apagar todas as análises
     */
    public function ajax_reset_all_analysis() {
        // Verificar nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'georankopt_nonce')) {
            wp_send_json_error(['message' => __('Security error. Reload the page.', 'geo-rank-optimizer')]);
        }

        // Verificar permissões
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('You do not have permission to perform this action.', 'geo-rank-optimizer')]);
        }

        global $wpdb;

        // Contar posts afetados antes de deletar (posts + produtos)
        $count = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required for real-time bot tracking data
            "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta}
            WHERE meta_key LIKE '_georankopt_%'
            OR meta_key LIKE '_geo_woo_%'"
        );

        // Deletar metadados de posts
        $deleted_posts = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required for real-time bot tracking data
            "DELETE FROM {$wpdb->postmeta}
            WHERE meta_key LIKE '_georankopt_%'"
        );

        // Deletar metadados de produtos WooCommerce
        $deleted_woo = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required for real-time bot tracking data
            "DELETE FROM {$wpdb->postmeta}
            WHERE meta_key LIKE '_geo_woo_%'"
        );

        if ($deleted_posts !== false && $deleted_woo !== false) {
            // Limpar transients de posts e de produtos WooCommerce
            $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required for real-time bot tracking data
                "DELETE FROM {$wpdb->options}
                WHERE option_name LIKE '_transient_geo_ia_wp_%' OR option_name LIKE '_transient_georankopt_%'
                OR option_name LIKE '_transient_timeout_geo_ia_wp_%' OR option_name LIKE '_transient_timeout_georankopt_%'
                OR option_name LIKE '_transient_geo_woo_%'
                OR option_name LIKE '_transient_timeout_geo_woo_%'"
            );

            wp_send_json_success([
                'message' => __('All analyses have been successfully deleted!', 'geo-rank-optimizer'),
                'count' => intval($count)
            ]);
        } else {
            wp_send_json_error(['message' => __('Error deleting analyses.', 'geo-rank-optimizer')]);
        }
    }

    /**
     * AJAX handler para atualizar robots.txt
     */
    public function ajax_update_robots() {
        // Verificar nonce
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'georankopt_nonce')) {
            wp_send_json_error([
                'message' => __('Security error. Please reload the page.', 'geo-rank-optimizer'),
                'code' => 'nonce_failed'
            ]);
            return;
        }

        // Verificar permissões
        if (!current_user_can('manage_options')) {
            wp_send_json_error([
                'message' => __('You do not have permission to perform this action.', 'geo-rank-optimizer'),
                'code' => 'permission_denied'
            ]);
            return;
        }

        // Validar se a classe existe
        if (!class_exists('\GeoRankOpt\Robots\GeoIaWpRobotsManager')) {
            wp_send_json_error([
                'message' => __('Robots manager class not found.', 'geo-rank-optimizer'),
                'code' => 'class_not_found'
            ]);
            return;
        }

        try {
            $robots_manager = \GeoRankOpt\Robots\GeoIaWpRobotsManager::get_instance();

            $result = $robots_manager->update_robots_txt_file();

            if ( is_wp_error( $result ) ) {
                wp_send_json_error( [
                    'message' => $result->get_error_message(),
                    'code'    => $result->get_error_code(),
                ] );
            }

            $status = $robots_manager->get_robots_status();
            wp_send_json_success( [
                'message' => $status['physical_exists']
                    ? __( 'robots.txt updated successfully! GEO directives are now in the physical file.', 'geo-rank-optimizer' )
                    : __( 'Could not create physical robots.txt. GEO directives are applied via WordPress filter only.', 'geo-rank-optimizer' ),
                'status'  => $status,
            ] );
        } catch ( \Exception $e ) {
            wp_send_json_error( [
                'message' => __( 'An error occurred: ', 'geo-rank-optimizer' ) . $e->getMessage(),
                'code'    => 'exception',
            ] );
        }
    }

    /**
     * AJAX: Save per-bot allow/block rules.
     */
    public function ajax_save_bot_rules() {
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'georankopt_nonce' ) ) {
            wp_send_json_error( [ 'message' => __( 'Security error. Reload the page.', 'geo-rank-optimizer' ) ] );
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'geo-rank-optimizer' ) ] );
        }

        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized per-element in foreach below
        $raw_rules = isset( $_POST['bot_rules'] ) && is_array( $_POST['bot_rules'] ) ? map_deep( wp_unslash( (array) $_POST['bot_rules'] ), 'sanitize_text_field' ) : [];
        $sanitized = [];
        foreach ( $raw_rules as $agent => $rule ) {
            $agent = sanitize_text_field( $agent );
            $rule  = sanitize_text_field( $rule );
            if ( $agent && in_array( $rule, [ 'block', 'allow', 'default' ], true ) ) {
                $sanitized[ $agent ] = $rule;
            }
        }

        $robots_manager = \GeoRankOpt\Robots\GeoIaWpRobotsManager::get_instance();
        $robots_manager->save_bot_rules( $sanitized );

        wp_send_json_success( [
            'message' => __( 'Bot rules saved successfully!', 'geo-rank-optimizer' ),
        ] );
    }

    /**
     * AJAX: Save and analyze competitors from onboarding wizard.
     */
    public function ajax_onboarding_save_competitors() {
        check_ajax_referer( 'georankopt_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'geo-rank-optimizer' ) ] );
        }

        $raw  = isset( $_POST['urls'] ) ? sanitize_text_field( wp_unslash( $_POST['urls'] ) ) : '[]';
        $urls = json_decode( $raw, true );
        if ( ! is_array( $urls ) ) {
            wp_send_json_error( [ 'message' => __( 'Invalid data.', 'geo-rank-optimizer' ) ] );
        }

        $existing   = get_option( 'georankopt_competitors', [] );
        $analyzer   = \GeoRankOpt\Competitor\GeoCompetitorAnalyzer::get_instance();

        foreach ( $urls as $url ) {
            $url = esc_url_raw( $url );
            if ( empty( $url ) ) {
                continue;
            }
            // Avoid duplicates
            $already = false;
            foreach ( $existing as $entry ) {
                if ( isset( $entry['url'] ) && rtrim( $entry['url'], '/' ) === rtrim( $url, '/' ) ) {
                    $already = true;
                    break;
                }
            }
            if ( ! $already ) {
                // Analyze the competitor URL
                $result     = $analyzer->analyze( $url );
                $existing[] = $result;
            }
        }
        update_option( 'georankopt_competitors', array_values( $existing ) );
        wp_send_json_success( [ 'message' => __( 'Competitors saved and analyzed.', 'geo-rank-optimizer' ) ] );
    }

    /**
     * AJAX: Atualiza a visibilidade do próprio site para IA (Dashboard).
     */
    public function ajax_refresh_site_visibility() {
        check_ajax_referer( 'georankopt_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied', 'geo-rank-optimizer' ) ] );
        }

        $analyzer = \GeoRankOpt\Competitor\GeoCompetitorAnalyzer::get_instance();
        $base_url = rtrim( home_url(), '/' );
        $data     = $analyzer->analyze( $base_url );

        update_option( 'georankopt_site_visibility', [
            'results'  => $data['results'],
            'analyzed' => $data['analyzed'],
        ] );

        wp_send_json_success();
    }

    /**
     * Se a request for de exportação de PDF, renderiza a página de impressão e sai.
     */
    public function maybe_render_pdf_export() {
        if ( empty( $_GET['georankopt_pdf_export'] ) || sanitize_text_field( wp_unslash( $_GET['georankopt_pdf_export'] ) ) !== '1' ) {
            return;
        }

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html( __( 'Permission denied.', 'geo-rank-optimizer' ) ) );
        }

        if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'georankopt_pdf_export' ) ) {
            wp_die( esc_html( __( 'Security check failed.', 'geo-rank-optimizer' ) ) );
        }

        // Coleta dados do dashboard
        $georankopt_stats = $this->get_dashboard_stats();

        // Coleta dados de visibilidade para agentes de IA
        $georankopt_site_visibility = get_option( 'georankopt_site_visibility', [] );
        $georankopt_vis_results     = ! empty( $georankopt_site_visibility['results'] ) ? $georankopt_site_visibility['results'] : [];
        $georankopt_vis_analyzed    = ! empty( $georankopt_site_visibility['analyzed'] ) ? $georankopt_site_visibility['analyzed'] : 0;

        $georankopt_vis_files = [
            'llm-full.txt'  => 'llm-full.txt',
            'llms.txt'      => 'llms.txt',
            'llms-shop.txt' => 'llms-shop.txt',
            'ai.txt'        => 'ai.txt',
            'robots.txt'    => 'robots.txt',
            'agent.json'    => '.well-known/agent.json',
            'ucp'           => '.well-known/ucp',
        ];

        // Define scope explicitly so the template never needs to read $_GET.
        // (Nonce already verified above; PHPCS sees wp_verify_nonce in this function
        // and suppresses warnings for the $_GET read below.)
        $scope_raw     = isset( $_GET['scope'] ) ? sanitize_text_field( wp_unslash( $_GET['scope'] ) ) : 'posts';
        $georankopt_pdf_scope = in_array( $scope_raw, [ 'posts', 'woo' ], true ) ? $scope_raw : 'posts';

        include GEORANKOPT_PLUGIN_DIR . 'templates/admin/pdf-export.php';
        exit;
    }

    /**
     * AJAX: Gerar link público de compartilhamento do dashboard.
     */
    public function ajax_generate_share_link() {
        check_ajax_referer( 'georankopt_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'geo-rank-optimizer' ) ] );
        }

        $scope = isset( $_POST['scope'] ) ? sanitize_text_field( wp_unslash( $_POST['scope'] ) ) : 'posts';
        $scope = in_array( $scope, [ 'posts', 'woo' ], true ) ? $scope : 'posts';

        // Generate two-factor auth credentials:
        //   1. nonce — works for same-session consumption (admin clicks own link)
        //   2. token — works for cross-session sharing (link sent via email)
        $nonce     = wp_create_nonce( 'georankopt_public_share_' . $scope );
        $token     = wp_generate_password( 32, false );
        $option    = 'georankopt_share_token_' . $scope;
        $expires   = time() + ( 7 * DAY_IN_SECONDS ); // valid for 7 days

        update_option( $option, [ 'token' => $token, 'expires' => $expires ], false );

        $url = add_query_arg( [
            'geo_share' => $token,
            'scope'     => $scope,
            '_wpnonce'  => $nonce,
        ], home_url( '/' ) );

        wp_send_json_success( [ 'url' => $url ] );
    }

    /**
     * AJAX: Apagar todos os dados do AI Bot Tracker (tabela wp_geo_bot_visits).
     * Equivalente ao "Apagar Todas as Análises" mas específico para o tracker.
     */
    public function ajax_bot_tracker_reset(): void {
        check_ajax_referer( 'georankopt_nonce', 'nonce' );

        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( [ 'message' => __( 'Permission denied.', 'geo-rank-optimizer' ) ] );
        }

        global $wpdb;
        $table = \GeoRankOpt\BotTracker\GeoBotTracker::table_name();

        $deleted = $wpdb->query( "TRUNCATE TABLE `{$table}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always from table_name(), never from user input

        // Resetar a data de início do rastreamento
        delete_option( 'georankopt_bot_tracker_started_at' );

        if ( $deleted !== false ) {
            wp_send_json_success( [
                'message' => __( 'AI Bot Tracker data deleted successfully.', 'geo-rank-optimizer' ),
            ] );
        } else {
            wp_send_json_error( [ 'message' => __( 'Error deleting AI Bot Tracker data.', 'geo-rank-optimizer' ) ] );
        }
    }

    // ── AI Bot Tracker — Pro handlers ────────────────────────────────────────

    // ── CSV download endpoint ─────────────────────────────────────────────────
    // Chamado via template_redirect quando ?geo_bt_csv=1 está na URL.
    // Registrado em GeoIaWpCore::register_hooks() não é necessário —
    // usamos admin_init que já está disponível.
    // Adicionado ao init do Admin via register_hooks abaixo.


    /**
     * Data passed to dashboard.js via wp_localize_script().
     *
     * @return array
     */
    public function get_dashboard_localize_data() {
        $georankopt_stats = $this->get_dashboard_stats();
        $georankopt_woo_stats = array();
        return array(
            'stats' => $georankopt_stats,
            'wooStats' => $georankopt_woo_stats,
        );
    }

    /**
     * Data passed to diagnostico.js via wp_localize_script().
     *
     * @return array
     */
    public function get_diagnostico_localize_data() {
        return array(
        );
    }

    /**
     * Data passed to bot-tracker.js via wp_localize_script().
     *
     * @return array
     */
    public function get_bot_tracker_localize_data() {
        return array(
        );
    }

    /**
     * Data passed to concorrentes.js via wp_localize_script().
     *
     * @return array
     */
    public function get_concorrentes_localize_data() {
        $georankopt_max = \GeoRankOpt\Competitor\GeoCompetitorAnalyzer::MAX;
        $georankopt_nonce = wp_create_nonce( 'georankopt_competitor_nonce' );
        $georankopt_pro_badge_tpl = sprintf( /* translators: %1$d = used count, %2$d = max */ __( 'Used %1$d of %2$d', 'geo-rank-optimizer' ), 0, $georankopt_max );
        return array(
            'max' => (int) $georankopt_max,
            'nonce' => $georankopt_nonce,
            'proBadgeTpl' => $georankopt_pro_badge_tpl,
        );
    }

    /**
     * Data passed to configuracao.js via wp_localize_script().
     *
     * @return array
     */
    public function get_configuracao_localize_data() {
        $georankopt_locale = get_locale();
        return array(
        );
    }

    /**
     * Data passed to onboarding.js via wp_localize_script().
     *
     * @return array
     */
    public function get_onboarding_localize_data() {
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only navigation parameter for step display
        $georankopt_ob_step  = isset( $_GET['step'] ) ? absint( wp_unslash( $_GET['step'] ) ) : 1;
        // Same action as the handler ajax_refresh_site_visibility expects
        // (check_ajax_referer( 'georankopt_nonce', 'nonce' )), so the step-6
        // auto-refresh call validates correctly.
        $georankopt_ob_nonce = wp_create_nonce( 'georankopt_nonce' );
        return array(
            'adminUrl1' => admin_url( 'admin.php' ),
            'adminUrl2' => admin_url( 'admin-ajax.php' ),
            'obNonce' => $georankopt_ob_nonce,
            'obStep' => $georankopt_ob_step,
        );
    }

    /**
     * Data passed to versao-pro.js via wp_localize_script().
     *
     * @return array
     */
    public function get_versao_pro_localize_data() {
        return array();
    }

}
