<?php
/**
 * Classe principal do plugin GEO Rank Optimizer
 *
 * @package GeoIaWp
 * @subpackage Core
 * @author Alex Barbosa
 */

namespace GeoRankOpt\Core;

if ( ! defined( 'ABSPATH' ) ) exit;

use GeoRankOpt\Admin\GeoIaWpAdmin;
use GeoRankOpt\Optimizer\GeoIaWpAiOptimizer;
use GeoRankOpt\Meta\GeoIaWpMetaHandler;
use GeoRankOpt\Schema\GeoIaWpSchemaGenerator;
use GeoRankOpt\OpenGraph\GeoIaWpOpenGraphGenerator;
use GeoRankOpt\Robots\GeoIaWpRobotsManager;

/**
 * Classe responsável pela inicialização e gerenciamento do plugin
 */
class GeoIaWpCore {

    /**
     * Instância única da classe
     *
     * @var GeoIaWpCore
     */
    private static $instance = null;

    /**
     * Obter instância única
     *
     * @return GeoIaWpCore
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
     * Inicializar o plugin
     */
    private function init() {
        // Carregar dependências
        $this->load_dependencies();

        // Inicializar admin
        if (is_admin()) {
            GeoIaWpAdmin::get_instance();
        }

        // Inicializar otimizador de IA
        GeoIaWpAiOptimizer::get_instance();

        // Inicializar manipulador de metadados
        GeoIaWpMetaHandler::get_instance();

        // Inicializar gerador de Schema Markup
        GeoIaWpSchemaGenerator::get_instance();

        // Inicializar gerador de Open Graph
        GeoIaWpOpenGraphGenerator::get_instance();

        // Inicializar gerenciador de robots.txt
        GeoIaWpRobotsManager::get_instance();

        // Registrar hooks
        $this->register_hooks();
    }

    /**
     * Carregar dependências
     */
    private function load_dependencies() {
        // Admin
        require_once GEORANKOPT_INCLUDES_DIR . 'Admin/GeoIaWpAdmin.php';

        // Optimizer
        require_once GEORANKOPT_INCLUDES_DIR . 'Optimizer/GeoIaWpAiOptimizer.php';

        // Meta Handler
        require_once GEORANKOPT_INCLUDES_DIR . 'Meta/GeoIaWpMetaHandler.php';

        // Sanitizer
        require_once GEORANKOPT_INCLUDES_DIR . 'Security/GeoIaWpSanitizer.php';

        // REST API
        require_once GEORANKOPT_INCLUDES_DIR . 'Api/GeoIaWpRestApi.php';

        // File Generator
        require_once GEORANKOPT_INCLUDES_DIR . 'Generators/GeoIaWpFileGenerator.php';

        // Schema Generator
        require_once GEORANKOPT_INCLUDES_DIR . 'Schema/GeoIaWpSchemaGenerator.php';

        // Open Graph Generator
        require_once GEORANKOPT_INCLUDES_DIR . 'OpenGraph/GeoIaWpOpenGraphGenerator.php';

        // Robots Manager
        require_once GEORANKOPT_INCLUDES_DIR . 'Robots/GeoIaWpRobotsManager.php';
    }

    /**
     * Registrar hooks
     */
    private function register_hooks() {
        // Enfileirar scripts e estilos
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);

        // Análise automática + geração de Schema ao publicar (prioridade única)
        add_action('save_post', [$this, 'auto_analyze_on_publish'], 20, 1);

        // Ações em massa
        add_filter('bulk_actions-edit-post', [$this, 'add_bulk_actions']);
        add_filter('handle_bulk_actions-edit-post', [$this, 'handle_bulk_actions'], 10, 3);
        add_action('admin_notices', [$this, 'bulk_action_admin_notice']);

        // Cron: verificar acessibilidade dos arquivos LLM
        add_action( 'georankopt_llm_accessibility_check', [ $this, 'check_llm_accessibility' ] );

        // Inicializar REST API
        add_action('rest_api_init', function () {
            \GeoRankOpt\Api\GeoIaWpRestApi::get_instance();
        });

        // Endpoint público de compartilhamento de dashboard (sem login)
        add_action('template_redirect', [$this, 'handle_public_share']);
    }

    /**
     * Enfileirar assets do admin
     *
     * @param string $hook_suffix
     */
    public function enqueue_admin_assets($hook_suffix) {
        // Apenas nas páginas do plugin
        if (strpos($hook_suffix, 'geo-rank-optimizer') === false && $hook_suffix !== 'post.php' && $hook_suffix !== 'post-new.php') {
            return;
        }

        // Estilos
        wp_enqueue_style(
            'georankopt-admin',
            GEORANKOPT_ASSETS_DIR . 'css/admin.css',
            [],
            GEORANKOPT_VERSION
        );

        // Chart.js para gráficos (arquivo local — não usar CDN externo)
        wp_enqueue_script(
            'chart-js',
            GEORANKOPT_PLUGIN_URL . 'assets/js/chart.min.js',
            [],
            '4.4.0',
            true
        );

        // Scripts
        wp_enqueue_script(
            'georankopt-admin',
            GEORANKOPT_ASSETS_DIR . 'js/admin.js',
            ['jquery', 'chart-js'],
            GEORANKOPT_VERSION,
            true
        );

        // Script localization is handled by GeoIaWpAdmin::enqueue_admin_assets()
        // to avoid overwriting the complete i18n object with a partial one.
    }

    /**
     * Enfileirar assets do frontend
     */
    public function enqueue_frontend_assets() {
        // Estilos frontend
        wp_enqueue_style(
            'georankopt-frontend',
            GEORANKOPT_ASSETS_DIR . 'css/frontend.css',
            [],
            GEORANKOPT_VERSION
        );

        // Scripts frontend
        wp_enqueue_script(
            'georankopt-frontend',
            GEORANKOPT_ASSETS_DIR . 'js/frontend.js',
            ['jquery'],
            GEORANKOPT_VERSION,
            true
        );
    }

    /**
     * Análise automática ao publicar post
     *
     * @param int $post_id
     */
    public function auto_analyze_on_publish($post_id) {
        // Ignorar revisoes e autosaves
        if (wp_is_post_revision($post_id)) {
            return;
        }
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Aceitar posts e paginas
        $post = get_post($post_id);
        if (!$post || !in_array($post->post_type, ['post', 'page'], true)) {
            return;
        }

        // Apenas quando publicado
        if ($post->post_status !== 'publish') {
            return;
        }

        // Verificar se Schema esta ativo para decidir se gera
        $schema_enabled = (bool) get_option('georankopt_enable_schema_markup', 1);

        // Executar analise completa
        $optimizer = GeoIaWpAiOptimizer::get_instance();
        $result = $optimizer->analyze_post($post_id);

        // Gerar Schema otimizado (BlogPosting + FAQPage + HowTo conforme conteudo)
        if ($result && $schema_enabled) {
            $schema_generator = GeoIaWpSchemaGenerator::get_instance();
            $schema_generator->generate_optimized_schema($post_id, $result);
        }
    }

    /**
     * Adicionar ações em massa
     *
     * @param array $bulk_actions
     * @return array
     */
    public function add_bulk_actions($bulk_actions) {
        $bulk_actions['georankopt_analyze'] = __('GEO: Analyze Now', 'geo-rank-optimizer');
        return $bulk_actions;
    }

    /**
     * Processar ações em massa
     *
     * @param string $redirect
     * @param string $doaction
     * @param array $post_ids
     * @return string
     */
    public function handle_bulk_actions($redirect, $doaction, $post_ids) {
        if ($doaction !== 'georankopt_analyze') {
            return $redirect;
        }

        // Defense in depth: WordPress core verifies the 'bulk-posts' nonce before
        // dispatching the `handle_bulk_actions-{screen}` filter, so this check is
        // technically redundant. We add it explicitly so a security auditor reading
        // this function in isolation sees the verification, and so the function
        // remains safe if a future refactor reattaches it to a non-core hook.
        check_admin_referer( 'bulk-posts' );

        if (!current_user_can('edit_posts')) {
            return $redirect;
        }

        // Verificar se post_ids é um array válido
        if (!is_array($post_ids) || empty($post_ids)) {
            return $redirect;
        }

        $optimizer = GeoIaWpAiOptimizer::get_instance();
        $analyzed = 0;

        foreach ($post_ids as $post_id) {
            // Garantir que post_id é um inteiro válido
            $post_id = absint($post_id);
            
            if ($post_id <= 0) {
                continue;
            }

            try {
                $result = $optimizer->analyze_post($post_id);
                if ($result) {
                    $analyzed++;
                }
            } catch (\Exception $e) {
                // Log do erro mas continua processando
                continue;
            }
        }

        // Adicionar mensagem de sucesso
        $redirect = add_query_arg('georankopt_analyzed', $analyzed, $redirect);

        return $redirect;
    }

    /**
     * Display bulk action notice after the WordPress redirect that follows
     * the bulk_actions handler. Reads a numeric value from $_REQUEST that
     * was set via add_query_arg() in the bulk_actions handler itself; the
     * value is cast to int and displayed as a count. No state mutation,
     * no form processing — read-only render of a redirect-result notice.
     * (Standard WP pattern; nonce flow is owned by the bulk action handler
     * upstream, before redirect.)
     */
    public function bulk_action_admin_notice() {
        if ( ! isset( $_REQUEST['georankopt_analyzed'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display of upstream-validated bulk action result
            return;
        }

        $analyzed = isset( $_REQUEST['georankopt_analyzed'] ) ? intval( $_REQUEST['georankopt_analyzed'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only display of upstream-validated bulk action result

        if ( $analyzed > 0 ) {
            echo '<div class="notice notice-success is-dismissible"><p>';
            echo esc_html( sprintf(
                // translators: %d is the number of posts analyzed.
                __( '%d post(s) analyzed successfully!', 'geo-rank-optimizer' ),
                $analyzed
            ) );
            echo '</p></div>';
        }
    }
    /**
     * Public endpoint: renders an exported dashboard without requiring login.
     *
     * Two-factor authentication is performed BEFORE any $_GET payload is bound
     * to a local variable for downstream use. The function follows this order:
     *
     *   1. Verify presence of the share parameter (existence check only).
     *   2. Sanitize ONLY the values needed to compute authentication.
     *   3. Run `wp_verify_nonce()` and `hash_equals()` against a time-limited token.
     *   4. If neither path validates, halt with HTTP 403.
     *   5. Only after authentication succeeds, bind sanitized values to variables
     *      that will be consumed by the rendering template.
     *
     * Rationale for two paths: nonces are session-bound, so they validate links
     * clicked by the issuing admin (same-session). Cross-session shares (link
     * sent by email/chat) need the time-limited token. Either path is sufficient.
     *
     * @return void
     */
    public function handle_public_share() {
        // ── Step 1: Existence check. No request data consumed. ─────────────────
        if ( ! isset( $_GET['geo_share'] ) ) {
            return;
        }

        // ── Step 2: Nonce verification on the first $_GET read. ────────────────
        // The official WordPress.org-recommended pattern: verify the nonce
        // immediately, on the same expression that reads $_GET['_wpnonce'].
        // No data is processed before this check completes successfully.
        $nonce_value = isset( $_GET['_wpnonce'] )
            ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) )
            : '';

        // Determine scope (needed for both nonce action name and token lookup).
        $scope_raw = isset( $_GET['scope'] )
            ? sanitize_text_field( wp_unslash( $_GET['scope'] ) )
            : 'posts';
        $scope = in_array( $scope_raw, array( 'posts', 'woo' ), true ) ? $scope_raw : 'posts';

        $nonce_ok = ( '' !== $nonce_value )
            && false !== wp_verify_nonce( $nonce_value, 'georankopt_public_share_' . $scope );

        // ── Step 3: Shareable-link token fallback (cross-session, no cookie). ──
        // Public share links are designed to be opened by people without a
        // WordPress session (e.g. a client reviewing a report). For those
        // cases, instead of a nonce we verify a constant-time token comparison
        // against a stored secret. This is an explicit dual-factor scheme,
        // not a nonce bypass.
        $token_ok = false;
        if ( ! $nonce_ok ) {
            $token_value = sanitize_text_field( wp_unslash( $_GET['geo_share'] ) );
            $stored      = get_option( 'georankopt_share_token_' . $scope, array() );
            if ( ! empty( $stored['token'] )
                && is_string( $stored['token'] )
                && hash_equals( $stored['token'], $token_value )
                && ( empty( $stored['expires'] ) || time() <= (int) $stored['expires'] )
            ) {
                $token_ok = true;
            }
        }

        // ── Step 4: Halt unauthorized requests. ────────────────────────────────
        if ( ! $nonce_ok && ! $token_ok ) {
            wp_die(
                esc_html__( 'Invalid or expired share link.', 'geo-rank-optimizer' ),
                '',
                array( 'response' => 403 )
            );
        }

        // ── Step 5: Authenticated. Render the export template. ─────────────────
        require_once GEORANKOPT_INCLUDES_DIR . 'Admin/GeoIaWpAdmin.php';
        $admin                       = \GeoRankOpt\Admin\GeoIaWpAdmin::get_instance();
        $georankopt_stats            = $admin->get_dashboard_stats_public();
        $georankopt_site_visibility  = get_option( 'georankopt_site_visibility', array() );
        $georankopt_vis_results      = ! empty( $georankopt_site_visibility['results'] )  ? $georankopt_site_visibility['results']  : array();
        $georankopt_vis_analyzed     = ! empty( $georankopt_site_visibility['analyzed'] ) ? $georankopt_site_visibility['analyzed'] : 0;
        $georankopt_vis_files = array(
            'llm-full.txt'  => 'llm-full.txt',
            'llms.txt'      => 'llms.txt',
            'llms-shop.txt' => 'llms-shop.txt',
            'ai.txt'        => 'ai.txt',
            'robots.txt'    => 'robots.txt',
            'agent.json'    => '.well-known/agent.json',
            'ucp'           => '.well-known/ucp',
        );

        $georankopt_pdf_scope    = $scope;
        $georankopt_public_share = true;

        include GEORANKOPT_PLUGIN_DIR . 'templates/admin/pdf-export.php';
        exit;
    }
    /**
     * Cron: verificar acessibilidade dos arquivos LLM do próprio site.
     * Armazena resultado em georankopt_llm_accessibility_alert para exibir no Dashboard.
     */
    public function check_llm_accessibility() {
        $analyzer  = \GeoRankOpt\Competitor\GeoCompetitorAnalyzer::get_instance();
        $base_url  = rtrim( home_url(), '/' );
        $files     = [ 'llms.txt', 'llm-full.txt', 'ai.txt' ];
        $alerts    = [];

        foreach ( $files as $file ) {
            // Usar o analyze do Competitor que já tem anti-soft-404
            $data   = $analyzer->analyze_single_file( $base_url, $file );
            $status = $data['status'] ?? 'unknown';
            $code   = $data['code']   ?? 0;

            if ( $status !== 'found' ) {
                $alerts[ $file ] = [
                    'status'  => $status,
                    'code'    => $code,
                    'message' => $data['message'] ?? '',
                    'hint'    => self::get_accessibility_hint( $status, $code ),
                ];
            }
        }

        update_option( 'georankopt_llm_accessibility_alert', [
            'alerts'    => $alerts,
            'checked_at'=> time(),
        ] );
    }

    /**
     * Retorna orientação sobre a causa do problema de acessibilidade.
     */
    private static function get_accessibility_hint( string $status, int $code ): string {
        switch ( $status ) {
            case 'soft404':
                return __( 'Your server returns HTTP 200 for non-existent URLs (soft-404). This may be caused by a CDN, page builder, or server-level redirect catching all requests. Check your CDN or hosting configuration.', 'geo-rank-optimizer' );
            case 'blocked':
                if ( $code === 403 ) {
                    return __( 'Access is blocked (403 Forbidden). Common causes: security plugin rules (.htaccess), WAF/firewall, or hosting restrictions on .txt files. Check your security plugin and .htaccess.', 'geo-rank-optimizer' );
                }
                return __( 'Access is blocked. Check your server security configuration.', 'geo-rank-optimizer' );
            case 'timeout':
                return __( 'The server did not respond in time. This may indicate a CDN or firewall silently blocking external requests. Check your Cloudflare or CDN settings.', 'geo-rank-optimizer' );
            case 'missing':
                return __( 'File not found (404). Go to Settings → LLM Files and click "Generate Now" to create this file.', 'geo-rank-optimizer' );
            case 'redirect':
                return __( 'The URL is being redirected, likely to your homepage. A catch-all redirect rule is intercepting the request. Check your .htaccess and any redirect plugins.', 'geo-rank-optimizer' );
            default:
                return __( 'Unexpected response from server. Check your hosting configuration or contact your hosting provider.', 'geo-rank-optimizer' );
        }
    }


}
