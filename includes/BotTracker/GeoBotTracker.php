<?php
/**
 * AI Bot Tracker — GEO Rank Optimizer
 *
 * IMPORTANTE — Início do rastreamento:
 * A captura começa no momento em que o plugin é ativado.
 * Visitas anteriores à instalação NÃO são recuperáveis.
 * O usuário é informado disso claramente na interface.
 *
 * Gravação assíncrona via shutdown hook + micro-buffer em memória:
 * padrão equivalente ao usado por Jetpack/MonsterInsights.
 * Zero impacto no TTFB. Uma única transação por requisição.
 * Sites com 100k+ visitas/mês devem monitorar o volume da tabela.
 *
 * @package GeoIaWp
 * @subpackage BotTracker
 * @author Alex Barbosa
 */

namespace GeoRankOpt\BotTracker;

if ( ! defined( 'ABSPATH' ) ) exit;

class GeoBotTracker {

    private static $instance = null;

    /**
     * Máximo de visitas acumuladas no buffer por requisição.
     * Protege contra bots que fazem centenas de requests simultâneos
     * (burst) — entradas acima deste limite são descartadas silenciosamente.
     */
    private const BUFFER_CAP = 50;

    /**
     * Máximo de registros na tabela (todas as idades).
     * Quando ultrapassado no cron diário, os mais antigos são removidos
     * até o total voltar a este limite.
     * Valor padrão adequado para sites com 100k–1M+ visitas/mês.
     */
    private const TABLE_MAX_ROWS = 100_000;

    /**
     * Buffer em memória: acumula visitas detectadas durante a requisição.
     * Gravadas todas de uma vez no shutdown — uma única transação.
     * Limitado a BUFFER_CAP entradas por requisição.
     * @var array[]
     */
    private array $pending_visits = [];

    public static function get_instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->register_hooks();
    }

    public static function table_name(): string {
        global $wpdb;
        return $wpdb->prefix . 'geo_bot_visits';
    }

    /**
     * Valor GEO por categoria (número de estrelas 1-3).
     */
    public static function get_geo_value(): array {
        return [
            'ai_assistant'   => 3,
            'ai_search'      => 2,
            'ai_crawler'     => 1,
            'search_crawler' => 1,
        ];
    }

    /**
     * Lista completa de bots conhecidos.
     * Fonte: Cloudflare AI Crawl Control + bots adicionais conhecidos.
     *
     * Ordem dentro de cada categoria: AI Assistant primeiro (maior valor GEO).
     */
    public static function get_known_bots(): array {
        // ATENÇÃO: a ordem importa. match_bot() retorna no primeiro match (stripos).
        // Strings mais longas e específicas devem vir ANTES das mais curtas para
        // evitar false positives. Ex: 'ClaudeBot' antes de 'Claude' isolado.
        //
        // Fontes: Cloudflare AI Crawl Control, ai.robots.txt (GitHub),
        // documentação oficial OpenAI/Anthropic/Google/Apple/Meta
        // (verificada 22/mai/2026; Google crawlers list atualizada em 08/mai/2026).
        return [
            // ── AI Assistant (acessa URL a pedido do usuário humano) ★★★ ──────
            // Estes têm o maior valor GEO porque indicam que um humano está
            // pedindo conteúdo do seu site em tempo real.
            'ChatGPT-User'         => [ 'name' => 'ChatGPT-User',         'category' => 'ai_assistant', 'company' => 'OpenAI' ],
            'Perplexity-User'      => [ 'name' => 'Perplexity-User',      'category' => 'ai_assistant', 'company' => 'Perplexity' ],
            'Meta-ExternalFetcher' => [ 'name' => 'Meta-ExternalFetcher', 'category' => 'ai_assistant', 'company' => 'Meta' ],
            'Meta-ExternalAgent'   => [ 'name' => 'Meta-ExternalAgent',   'category' => 'ai_assistant', 'company' => 'Meta' ],
            'Claude-User'          => [ 'name' => 'Claude-User',          'category' => 'ai_assistant', 'company' => 'Anthropic' ],
            'DuckAssistBot'        => [ 'name' => 'DuckAssistBot',        'category' => 'ai_assistant', 'company' => 'DuckDuckGo' ],
            'MistralAI-User'       => [ 'name' => 'MistralAI-User',       'category' => 'ai_assistant', 'company' => 'Mistral' ],
            'Manus-User'           => [ 'name' => 'Manus User',           'category' => 'ai_assistant', 'company' => 'Manus' ],
            'Google-NotebookLM'    => [ 'name' => 'Google NotebookLM',    'category' => 'ai_assistant', 'company' => 'Google' ],
            'NotebookLM'           => [ 'name' => 'NotebookLM',           'category' => 'ai_assistant', 'company' => 'Google' ],
            // Google-Agent: user-triggered fetcher oficializado em 20/mar/2026.
            // Usado por agentes do Google (ex: Project Mariner) que navegam a web
            // sob pedido do usuário. Equivalente Google de ChatGPT-User/Claude-User.
            'Google-Agent'         => [ 'name' => 'Google-Agent',         'category' => 'ai_assistant', 'company' => 'Google' ],
            // Google-Read-Aloud: TTS lê a página a pedido do usuário (Android, etc.).
            // 'google-speakr' é o token legado deprecado mas ainda observável em logs.
            'Google-Read-Aloud'    => [ 'name' => 'Google Read Aloud',    'category' => 'ai_assistant', 'company' => 'Google' ],
            'google-speakr'        => [ 'name' => 'Google Speakr (legacy)', 'category' => 'ai_assistant', 'company' => 'Google' ],

            // ── AI Search (busca para responder perguntas em tempo real) ★★ ──
            'PerplexityBot'        => [ 'name' => 'PerplexityBot',        'category' => 'ai_search',    'company' => 'Perplexity' ],
            'OAI-SearchBot'        => [ 'name' => 'OAI-SearchBot',        'category' => 'ai_search',    'company' => 'OpenAI' ],
            'Applebot-Extended'    => [ 'name' => 'Applebot-Extended',    'category' => 'ai_crawler',   'company' => 'Apple' ], // Apple AI training
            'Applebot'             => [ 'name' => 'Applebot',             'category' => 'ai_search',    'company' => 'Apple' ],
            'YouBot'               => [ 'name' => 'YouBot',               'category' => 'ai_search',    'company' => 'You.com' ],
            'BraveBot'             => [ 'name' => 'BraveBot',             'category' => 'ai_search',    'company' => 'Brave' ],
            'iaskspider'           => [ 'name' => 'iAsk Spider',          'category' => 'ai_search',    'company' => 'iAsk.ai' ],

            // ── AI Crawler (coleta dados para treinar modelos) ★ ─────────────
            // Estes vêm depois dos -User/-Search para evitar match parcial.
            // Ex: 'Claude-SearchBot' precisa estar antes de 'ClaudeBot'.
            'Claude-SearchBot'     => [ 'name' => 'Claude-SearchBot',     'category' => 'ai_crawler',   'company' => 'Anthropic' ],
            'ClaudeBot'            => [ 'name' => 'ClaudeBot',            'category' => 'ai_crawler',   'company' => 'Anthropic' ],
            'claude-web'           => [ 'name' => 'Claude Web (legacy)',  'category' => 'ai_crawler',   'company' => 'Anthropic' ],
            'anthropic-ai'         => [ 'name' => 'Anthropic AI',         'category' => 'ai_crawler',   'company' => 'Anthropic' ],
            'GPTBot'               => [ 'name' => 'GPTBot',               'category' => 'ai_crawler',   'company' => 'OpenAI' ],
            'Bytespider'           => [ 'name' => 'Bytespider',           'category' => 'ai_crawler',   'company' => 'ByteDance' ],
            'Amazonbot'            => [ 'name' => 'Amazonbot',            'category' => 'ai_crawler',   'company' => 'Amazon' ],
            'FacebookBot'          => [ 'name' => 'FacebookBot',          'category' => 'ai_crawler',   'company' => 'Meta' ],
            'Google-CloudVertexBot'=> [ 'name' => 'Google-CloudVertexBot','category' => 'ai_crawler',   'company' => 'Google' ],
            'Google-Extended'      => [ 'name' => 'Google-Extended',      'category' => 'ai_crawler',   'company' => 'Google' ],
            // GoogleOther-Image e -Video DEVEM vir antes de GoogleOther,
            // senão stripos faz match parcial em 'GoogleOther' primeiro.
            'GoogleOther-Image'    => [ 'name' => 'GoogleOther-Image',    'category' => 'ai_crawler',   'company' => 'Google' ],
            'GoogleOther-Video'    => [ 'name' => 'GoogleOther-Video',    'category' => 'ai_crawler',   'company' => 'Google' ],
            'GoogleOther'          => [ 'name' => 'GoogleOther',          'category' => 'ai_crawler',   'company' => 'Google' ],
            'CCBot'                => [ 'name' => 'CCBot',                'category' => 'ai_crawler',   'company' => 'Common Crawl' ],
            'cohere-ai'            => [ 'name' => 'Cohere AI',            'category' => 'ai_crawler',   'company' => 'Cohere' ],
            'PetalBot'             => [ 'name' => 'PetalBot',             'category' => 'ai_crawler',   'company' => 'Huawei' ],
            'Timpibot'             => [ 'name' => 'Timpibot',             'category' => 'ai_crawler',   'company' => 'Timpi' ],
            'DiffBot'              => [ 'name' => 'DiffBot',              'category' => 'ai_crawler',   'company' => 'Diffbot' ],
            'Img2Dataset'          => [ 'name' => 'Img2Dataset',          'category' => 'ai_crawler',   'company' => 'HuggingFace' ],
            'DataForSeoBot'        => [ 'name' => 'DataForSeoBot',        'category' => 'ai_crawler',   'company' => 'DataForSEO' ],
            'omgili'               => [ 'name' => 'Omgili',               'category' => 'ai_crawler',   'company' => 'Omgili' ],
            'ImagesiftBot'         => [ 'name' => 'ImagesiftBot',         'category' => 'ai_crawler',   'company' => 'Imagesift' ],
            'ProRataInc'           => [ 'name' => 'ProRataInc',           'category' => 'ai_crawler',   'company' => 'ProRata.ai' ],
            'Novellum'             => [ 'name' => 'Novellum AI Crawl',    'category' => 'ai_crawler',   'company' => 'Novellum' ],
            'AnchorBot'            => [ 'name' => 'Anchor Browser',       'category' => 'ai_crawler',   'company' => 'Anchor' ],

            // ── Search Crawler (indexação tradicional) ★ ─────────────────────
            // Storebot-Google: crawler do Google Shopping. Importante para sites
            // WooCommerce / e-commerce. Vem antes de Googlebot por ser mais específico.
            'Storebot-Google'      => [ 'name' => 'Storebot-Google',      'category' => 'search_crawler', 'company' => 'Google' ],
            'Googlebot'            => [ 'name' => 'Googlebot',            'category' => 'search_crawler', 'company' => 'Google' ],
            'Bingbot'              => [ 'name' => 'Bingbot',              'category' => 'search_crawler', 'company' => 'Microsoft' ],
            'DuckDuckBot'          => [ 'name' => 'DuckDuckBot',          'category' => 'search_crawler', 'company' => 'DuckDuckGo' ],
            'YandexBot'            => [ 'name' => 'YandexBot',            'category' => 'search_crawler', 'company' => 'Yandex' ],
            'Baiduspider'          => [ 'name' => 'Baiduspider',          'category' => 'search_crawler', 'company' => 'Baidu' ],
            'SemrushBot'           => [ 'name' => 'SemrushBot',           'category' => 'search_crawler', 'company' => 'Semrush' ],
            'AhrefsBot'            => [ 'name' => 'AhrefsBot',            'category' => 'search_crawler', 'company' => 'Ahrefs' ],
            'MJ12bot'              => [ 'name' => 'Majestic Bot',         'category' => 'search_crawler', 'company' => 'Majestic' ],
            'Terracotta'           => [ 'name' => 'Terracotta Bot',       'category' => 'search_crawler', 'company' => 'Ceramic' ],
            'Slurp'                => [ 'name' => 'Yahoo! Slurp',         'category' => 'search_crawler', 'company' => 'Yahoo' ],
        ];
    }

    public static function get_category_labels(): array {
        return [
            'ai_assistant'   => __( 'AI Assistant',   'geo-rank-optimizer' ),
            'ai_search'      => __( 'AI Search',      'geo-rank-optimizer' ),
            'ai_crawler'     => __( 'AI Crawler',     'geo-rank-optimizer' ),
            'search_crawler' => __( 'Search Crawler', 'geo-rank-optimizer' ),
        ];
    }

    private function register_hooks(): void {
        add_action( 'init',     [ $this, 'maybe_create_table' ], 1 );
        add_action( 'init',     [ $this, 'detect_and_queue' ], 2 );
        add_action( 'shutdown', [ $this, 'flush_pending_visits' ] );

        if ( ! wp_next_scheduled( 'georankopt_bot_tracker_daily_cleanup' ) ) {
            wp_schedule_event( time(), 'daily', 'georankopt_bot_tracker_daily_cleanup' );
        }
        add_action( 'georankopt_bot_tracker_daily_cleanup', [ $this, 'cleanup_old_records' ] );
    }

    /**
     * Garante que a tabela existe antes de qualquer query.
     * Cobre: update via FTP/upload, restauração de banco, multisite.
     * Usa uma option como flag para evitar SHOW TABLES em toda requisição.
     */
    public function maybe_create_table(): void {
        if ( get_option( 'georankopt_bot_tracker_table_ok' ) ) {
            return;
        }

        global $wpdb;
        $table = self::table_name();

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        if ( $wpdb->get_var( "SHOW TABLES LIKE '{$table}'" ) !== $table ) { // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table always from table_name(), never from user input
            self::create_table();
        }

        update_option( 'georankopt_bot_tracker_table_ok', '1', false );
    }

    /**
     * Detecta o bot e empurra para o buffer.
     * Zero I/O de banco — impacto nulo no TTFB.
     */
    public function detect_and_queue(): void {
        if ( is_admin() ) return;
        if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) return;
        if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) return;

        $user_agent = isset( $_SERVER['HTTP_USER_AGENT'] )
            ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) )
            : '';

        if ( empty( $user_agent ) ) return;

        $bot = $this->match_bot( $user_agent );
        if ( ! $bot ) return;

        // Hard cap: descartar silenciosamente se buffer já está cheio.
        // Um bot legítimo não faz 50+ requisições simultâneas numa única
        // execução PHP — se chegou aqui é burst ou crawler agressivo.
        if ( count( $this->pending_visits ) >= self::BUFFER_CAP ) {
            return;
        }

        $this->pending_visits[] = [
            'bot_key'     => $bot['user_agent_key'],
            'bot_name'    => $bot['name'],
            'category'    => $bot['category'],
            'company'     => $bot['company'],
            'request_uri' => isset( $_SERVER['REQUEST_URI'] )
                ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) )
                : '/',
        ];
    }

    /**
     * Grava todos os registros pendentes no shutdown.
     * Uma única transação de banco por requisição — padrão Jetpack/MonsterInsights.
     */
    public function flush_pending_visits(): void {
        if ( empty( $this->pending_visits ) ) return;

        global $wpdb;
        $table = self::table_name();

        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        if ( $wpdb->get_var( "SHOW TABLES LIKE '{$table}'" ) !== $table ) return; // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table always from table_name(), never from user input

        $now = current_time( 'mysql' );

        foreach ( $this->pending_visits as $visit ) {
            $path    = strtok( $visit['request_uri'], '?' );
            $post_id = url_to_postid( home_url( $path ) );

            $wpdb->insert( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer
                $table,
                [
                    'bot_name'    => $visit['bot_name'],
                    'bot_key'     => $visit['bot_key'],
                    'category'    => $visit['category'],
                    'company'     => $visit['company'],
                    'request_uri' => substr( $visit['request_uri'], 0, 500 ),
                    'post_id'     => $post_id > 0 ? $post_id : 0,
                    'visited_at'  => $now,
                ],
                [ '%s', '%s', '%s', '%s', '%s', '%d', '%s' ]
            );
        }

        $this->pending_visits = [];
    }

    private function match_bot( string $user_agent ): ?array {
        foreach ( self::get_known_bots() as $key => $bot ) {
            if ( stripos( $user_agent, $key ) !== false ) {
                return array_merge( $bot, [ 'user_agent_key' => $key ] );
            }
        }
        return null;
    }

    public function cleanup_old_records( int $days = 90 ): void {
        global $wpdb;
        $table = self::table_name();

        // 1. Remover registros mais antigos que $days dias
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always from table_name(), never from user input
        $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer
            $wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                "DELETE FROM `{$table}` WHERE visited_at < DATE_SUB(NOW(), INTERVAL %d DAY)", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always generated by table_name(), never from user input
                $days
            )
        );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        // 2. Hard cap por volume: se a tabela ainda tiver mais que TABLE_MAX_ROWS
        // registros após a limpeza por tempo, remover os mais antigos até o limite.
        // Protege sites com 100k+ visitas/mês de crescimento descontrolado da tabela.
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $total = (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table always from table_name(), never from user input

        if ( $total > self::TABLE_MAX_ROWS ) {
            $excess = $total - self::TABLE_MAX_ROWS;
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always from table_name(), never from user input
            $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer
                $wpdb->prepare(
                    // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                    "DELETE FROM `{$table}` ORDER BY visited_at ASC LIMIT %d", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always generated by table_name(), never from user input
                    $excess
                )
            );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        }
    }

    public static function create_table(): void {
        global $wpdb;
        $table           = self::table_name();
        $charset_collate = $wpdb->get_charset_collate();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always from table_name(), never from user input
        $sql = "CREATE TABLE IF NOT EXISTS {$table} (
            id          bigint(20)   NOT NULL AUTO_INCREMENT,
            bot_name    varchar(100) NOT NULL,
            bot_key     varchar(100) NOT NULL,
            category    varchar(50)  NOT NULL,
            company     varchar(100) NOT NULL DEFAULT '',
            request_uri varchar(500) NOT NULL DEFAULT '/',
            post_id     bigint(20)   NOT NULL DEFAULT 0,
            visited_at  datetime     NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY category        (category),
            KEY bot_key         (bot_key),
            KEY post_id         (post_id),
            KEY visited_at      (visited_at),
            KEY bot_visited     (bot_key, visited_at)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        if ( ! get_option( 'georankopt_bot_tracker_started_at' ) ) {
            update_option( 'georankopt_bot_tracker_started_at', current_time( 'mysql' ), false );
        }
    }

    public static function drop_table(): void {
        global $wpdb;
        $table = self::table_name();
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- $table always from table_name(), never from user input; schema change is intentional
        delete_option( 'georankopt_bot_tracker_started_at' );
        delete_option( 'georankopt_bot_tracker_table_ok' );
        wp_clear_scheduled_hook( 'georankopt_bot_tracker_daily_cleanup' );
    }

    public static function get_totals_by_category(): array {
        global $wpdb;
        $table = self::table_name();
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always from table_name(), never from user input
        $rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            "SELECT category, COUNT(*) AS total FROM `{$table}` GROUP BY category", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always generated by table_name(), never from user input
            ARRAY_A
        );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $totals = [ 'ai_assistant' => 0, 'ai_search' => 0, 'ai_crawler' => 0, 'search_crawler' => 0 ];
        foreach ( (array) $rows as $row ) {
            if ( isset( $totals[ $row['category'] ] ) ) {
                $totals[ $row['category'] ] = (int) $row['total'];
            }
        }
        return $totals;
    }

    public static function get_totals_by_bot(): array {
        global $wpdb;
        $table = self::table_name();
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always from table_name(), never from user input
        return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer
            // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            "SELECT bot_name, bot_key, category, company, COUNT(*) AS total
             FROM `{$table}` GROUP BY bot_key ORDER BY total DESC", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table is always $wpdb->prefix . geo_bot_visits, never from user input
            ARRAY_A
        ) ?: [];
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }

    public static function get_total_visits(): int {
        global $wpdb;
        $table = self::table_name();
        // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- $table always from table_name(), never from user input
    }

    /**
     * Data de início do rastreamento formatada.
     * IMPORTANTE: visitas anteriores a esta data NÃO são recuperáveis.
     * Retorna string vazia se o plugin ainda não foi ativado corretamente.
     */
    public static function get_tracking_started_at(): string {
        $raw = get_option( 'georankopt_bot_tracker_started_at', '' );
        if ( ! $raw ) return '';
        return wp_date(
            get_option( 'date_format' ) . ' ' . get_option( 'time_format' ),
            strtotime( $raw )
        );
    }

    // ── Queries Pro ──────────────────────────────────────────────────────────

    /**
     * Visitas agrupadas por dia nos últimos $days dias.
     * Retorna [ [ 'date' => 'Y-m-d', 'total' => int, 'category' => string ], ... ]
     * Usado para o gráfico de tendência.
     */
    public static function get_trend_by_day( int $days = 30 ): array {
        global $wpdb;
        $table = self::table_name();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always from table_name(), never from user input
        return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer
            $wpdb->prepare(
                "SELECT DATE(visited_at) AS date, category, COUNT(*) AS total
                 FROM `{$table}`
                 WHERE visited_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
                 GROUP BY DATE(visited_at), category
                 ORDER BY date ASC",
                $days
            ),
            ARRAY_A
        ) ?: [];
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }

    /**
     * URLs mais visitadas por um bot específico.
     * Retorna [ [ 'request_uri' => string, 'post_id' => int,
     *             'post_title' => string, 'total' => int ], ... ]
     */
    public static function get_top_urls_by_bot( string $bot_key, int $limit = 20 ): array {
        global $wpdb;
        $table = self::table_name();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always from table_name(), never from user input
        $rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer
            $wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                "SELECT request_uri, post_id, COUNT(*) AS total
                 FROM `{$table}`
                 WHERE bot_key = %s
                 GROUP BY request_uri
                 ORDER BY total DESC
                 LIMIT %d",
                $bot_key,
                $limit
            ),
            ARRAY_A
        ) ?: [];
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        // Enriquecer com post_title e post_type quando disponível
        foreach ( $rows as &$row ) {
            $pid = (int) $row['post_id'];
            if ( $pid > 0 ) {
                $row['post_title'] = get_the_title( $pid );
                $row['post_type']  = get_post_type( $pid ) ?: '';
            } else {
                $row['post_title'] = '';
                $row['post_type']  = '';
            }
            $row['total'] = (int) $row['total'];
        }
        unset( $row );

        return $rows;
    }

    /**
     * Totais por bot filtrados por período.
     * Retorna o mesmo formato de get_totals_by_bot() mas restrito ao intervalo.
     */
    public static function get_totals_by_bot_period( int $days = 30 ): array {
        global $wpdb;
        $table = self::table_name();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always from table_name(), never from user input
        return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer
            $wpdb->prepare(
                "SELECT bot_name, bot_key, category, company, COUNT(*) AS total
                 FROM `{$table}`
                 WHERE visited_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
                 GROUP BY bot_key
                 ORDER BY total DESC",
                $days
            ),
            ARRAY_A
        ) ?: [];
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }

    /**
     * Totais por categoria filtrados por período.
     */
    public static function get_totals_by_category_period( int $days = 30 ): array {
        global $wpdb;
        $table = self::table_name();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always from table_name(), never from user input
        $rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer
            $wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                "SELECT category, COUNT(*) AS total
                 FROM `{$table}`
                 WHERE visited_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
                 GROUP BY category",
                $days
            ),
            ARRAY_A
        ) ?: [];
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        $totals = [ 'ai_assistant' => 0, 'ai_search' => 0, 'ai_crawler' => 0, 'search_crawler' => 0 ];
        foreach ( $rows as $row ) {
            if ( isset( $totals[ $row['category'] ] ) ) {
                $totals[ $row['category'] ] = (int) $row['total'];
            }
        }
        return $totals;
    }

    /**
     * Visitas num intervalo de dias: as dos últimos $days dias, recuados
     * $offset dias. count_visits_window( 7, 0 ) = últimos 7 dias;
     * count_visits_window( 7, 7 ) = os 7 dias anteriores a esses.
     */
    public static function count_visits_window( int $days = 7, int $offset = 0 ): int {
        global $wpdb;
        $table = self::table_name();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always from table_name(), never from user input
        $total = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer
            $wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                "SELECT COUNT(*) FROM `{$table}`
                 WHERE visited_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
                   AND visited_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
                $days + $offset,
                $offset
            )
        );
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        return (int) $total;
    }

    /**
     * Exporta todas as visitas do período como array CSV-ready.
     */
    public static function get_visits_for_export( int $days = 90 ): array {
        global $wpdb;
        $table = self::table_name();

        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always from table_name(), never from user input
        return $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer
            $wpdb->prepare(
                "SELECT bot_name, bot_key, category, company, request_uri, post_id,
                        DATE_FORMAT(visited_at, '%%Y-%%m-%%d %%H:%%i:%%s') AS visited_at
                 FROM `{$table}`
                 WHERE visited_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
                 ORDER BY visited_at DESC",
                $days
            ),
            ARRAY_A
        ) ?: [];
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
    }

    /**
     * Matriz Score × Visitas — Etapa 4.
     *
     * Para cada post publicado com GEO Score, retorna:
     *   - post_id, post_title, score, edit_url
     *   - bot_visits: total de visitas de bots (todas as categorias)
     *   - ai_visits:  visitas de bots AI (ai_assistant + ai_search + ai_crawler)
     *   - quadrant:   'ideal' | 'opportunity' | 'visibility' | 'low_priority'
     *
     * Quadrantes:
     *   ideal        score >= $score_threshold  AND  ai_visits > 0   → ciclo GEO completo
     *   opportunity  score <  $score_threshold  AND  ai_visits > 0   → otimizar agora (maior ROI)
     *   visibility   score >= $score_threshold  AND  ai_visits = 0   → problema técnico de visibilidade
     *   low_priority score <  $score_threshold  AND  ai_visits = 0   → baixa prioridade
     */
    public static function get_score_matrix(
        int $score_threshold = 50,
        int $limit           = 50
    ): array {
        global $wpdb;
        $table = self::table_name();

        // Posts com score + contagem de visitas de bots (LEFT JOIN para incluir posts sem visitas)
        // phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $table always from table_name(), never from user input
        $rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer
            $wpdb->prepare(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
                "SELECT
                    p.ID                                            AS post_id,
                    p.post_title                                    AS post_title,
                    CAST(pm.meta_value AS UNSIGNED)                 AS score,
                    COUNT(b.id)                                     AS bot_visits,
                    SUM(CASE WHEN b.category IN ('ai_assistant','ai_search','ai_crawler') THEN 1 ELSE 0 END) AS ai_visits
                 FROM {$wpdb->posts} p
                 INNER JOIN {$wpdb->postmeta} pm
                     ON p.ID = pm.post_id
                     AND pm.meta_key = '_georankopt_ai_score'
                     AND CAST(pm.meta_value AS UNSIGNED) > 0
                 LEFT JOIN `{$table}` b
                     ON b.post_id = p.ID
                 WHERE p.post_status = 'publish'
                   AND p.post_type   IN ('post','page','product')
                 GROUP BY p.ID, pm.meta_value
                 ORDER BY ai_visits DESC, score DESC
                 LIMIT %d",
                $limit
            ),
            ARRAY_A
        ) ?: [];
        // phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

        $result = [];
        foreach ( $rows as $row ) {
            $score     = (int) $row['score'];
            $ai_visits = (int) $row['ai_visits'];

            if ( $score >= $score_threshold && $ai_visits > 0 ) {
                $quadrant = 'ideal';
            } elseif ( $score < $score_threshold && $ai_visits > 0 ) {
                $quadrant = 'opportunity';
            } elseif ( $score >= $score_threshold && $ai_visits === 0 ) {
                $quadrant = 'visibility';
            } else {
                $quadrant = 'low_priority';
            }

            $result[] = [
                'post_id'    => (int) $row['post_id'],
                'title'      => $row['post_title'],
                'score'      => $score,
                'bot_visits' => (int) $row['bot_visits'],
                'ai_visits'  => $ai_visits,
                'quadrant'   => $quadrant,
                'edit_url'   => get_edit_post_link( (int) $row['post_id'], 'raw' ),
                'view_url'   => get_permalink( (int) $row['post_id'] ),
            ];
        }

        return $result;
    }
}
