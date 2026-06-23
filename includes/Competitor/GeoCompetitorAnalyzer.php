<?php
/**
 * Analisador de Concorrentes GEO
 * Verifica arquivos GEO, robots.txt (diretivas IA) e protocolos emergentes (ACP/UCP)
 *
 * @package GeoIaWp
 * @subpackage Competitor
 */

namespace GeoRankOpt\Competitor;

if ( ! defined( 'ABSPATH' ) ) exit;

class GeoCompetitorAnalyzer {

    const MAX = 1;
    const COOLDOWN    = 30; // 30 segundos (guarda anti-duplo-clique; nao se aplica ao proprio site)
    const OPTION_KEY  = 'georankopt_competitors';
    const TIMEOUT     = 10;

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'wp_ajax_georankopt_analyze_competitor',         [ $this, 'ajax_analyze' ] );
        add_action( 'wp_ajax_georankopt_analyze_competitor_preview', [ $this, 'ajax_analyze_preview' ] );
        add_action( 'wp_ajax_georankopt_save_competitor_single',     [ $this, 'ajax_save_single' ] );
        add_action( 'wp_ajax_georankopt_save_competitors',           [ $this, 'ajax_save' ] );
        add_action( 'wp_ajax_georankopt_delete_competitor',          [ $this, 'ajax_delete' ] );
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    public function get_competitors() {
        return get_option( self::OPTION_KEY, [] );
    }


    /**
     * Normaliza URL: garante https://, sem trailing slash
     */
    private function normalize_url( $url ) {
        $url = trim( $url );
        if ( ! preg_match( '#^https?://#i', $url ) ) {
            $url = 'https://' . $url;
        }
        return rtrim( $url, '/' );
    }

    /**
     * Verifica um arquivo no domínio do concorrente.
     * Retorna array com status, http_code e message.
     */


    /**
     * Analisa um único arquivo em um domínio.
     * Usado pelo cron de verificação do próprio site.
     */
    public function analyze_single_file( string $base_url, string $filename ): array {
        return $this->check_file( $base_url, $filename );
    }

    /**
     * Valida se o conteúdo retornado é um arquivo LLM/texto legítimo.
     * Detecta soft-404: servidores que retornam 200 para qualquer URL
     * (como VTEX, Shopify, etc.) mas entregam HTML de erro ou página vazia.
     */
    private function is_valid_llm_content( string $filename, string $body ): bool {
        $body = trim( $body );

        // Conteúdo vazio nunca é válido
        if ( empty( $body ) ) return false;

        // Se começa com tag HTML — é uma página, não um arquivo de texto
        $start = strtolower( substr( $body, 0, 100 ) );
        if (
            strpos( $start, '<!doctype' ) !== false ||
            strpos( $start, '<html' )     !== false ||
            strpos( $start, '<head' )     !== false ||
            strpos( $start, '<body' )     !== false
        ) {
            return false;
        }

        // JSON (agent.json, ucp) — verificar se é JSON válido
        $ext = pathinfo( $filename, PATHINFO_EXTENSION );
        if ( $ext === 'json' || $filename === 'ucp' ) {
            $decoded = json_decode( $body, true );
            return ( $decoded !== null && is_array( $decoded ) );
        }

        // robots.txt — deve conter User-agent
        if ( $filename === 'robots.txt' ) {
            return ( stripos( $body, 'user-agent' ) !== false );
        }

        // Arquivos LLM (llms.txt, llm-full.txt, ai.txt, llms-shop.txt)
        // Precisam ter pelo menos 30 chars de texto legível (não HTML)
        $text_chars = strlen( preg_replace( '/\s+/', '', wp_strip_all_tags( $body ) ) );
        return $text_chars >= 30;
    }

    private function check_file( $base_url, $filename ) {
        $url      = $base_url . '/' . $filename;

        // ── Short-circuit local: evita requisição HTTP quando é o próprio site ──
        // Muitos hosts bloqueiam requisições loopback (server -> self), o que
        // causa timeouts espúrios mesmo com o arquivo presente e servindo 200.
        // Ler direto do filesystem elimina essa classe de falso positivo.
        $home = rtrim( home_url(), '/' );
        if ( strpos( $url, $home ) === 0 ) {
            $relative  = substr( $url, strlen( $home ) );
            $file_path = rtrim( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path(), '/' ) . $relative;

            if ( ! file_exists( $file_path ) ) {
                return [ 'status' => 'missing', 'code' => 404, 'message' => __( 'File not found', 'geo-rank-optimizer' ) ];
            }
            if ( ! is_readable( $file_path ) ) {
                return [ 'status' => 'blocked', 'code' => 403, 'message' => __( 'File not readable', 'geo-rank-optimizer' ) ];
            }

            // Use WP_Filesystem-compatible read; checks above ensured file exists and is readable.
            $body = file_get_contents( $file_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local filesystem read inside plugin install root, file_exists+is_readable checked above
            if ( $body === false ) {
                return [ 'status' => 'error', 'code' => 0, 'message' => __( 'Could not read file', 'geo-rank-optimizer' ) ];
            }

            if ( $this->is_valid_llm_content( $filename, $body ) ) {
                return [ 'status' => 'found', 'code' => 200, 'message' => __( 'File found', 'geo-rank-optimizer' ) ];
            }
            return [ 'status' => 'soft404', 'code' => 200, 'message' => __( 'Invalid file (soft-404)', 'geo-rank-optimizer' ) ];
        }

        // ── Verificação remota (concorrentes): via HTTP ─────────────────────
        $response = wp_remote_get( $url, [
            'timeout'    => self::TIMEOUT,
            'user-agent' => 'GEO-Optimizer-Bot/1.0 (WordPress Plugin; Competitor Analysis)',
            'sslverify'  => false, // phpcs:ignore WordPressVIPMinimum.Performance.WPRemoteSSLVerify -- competitor sites may have invalid/expired SSL certs; analysis still must proceed
            'redirection'=> 3,
        ]);

        if ( is_wp_error( $response ) ) {
            $msg = $response->get_error_message();
            // Identificar tipo de erro curl
            if ( strpos( $msg, 'cURL error 28' ) !== false || strpos( $msg, 'timed out' ) !== false ) {
                return [ 'status' => 'timeout',  'code' => 0,   'message' => __( 'Server did not respond (timeout)', 'geo-rank-optimizer' ) ];
            }
            if ( strpos( $msg, 'cURL error 6' ) !== false ) {
                return [ 'status' => 'dns',      'code' => 0,   'message' => __( 'Domain not found', 'geo-rank-optimizer' ) ];
            }
            if ( strpos( $msg, 'cURL error 35' ) !== false || strpos( $msg, 'SSL' ) !== false ) {
                return [ 'status' => 'ssl',      'code' => 0,   'message' => __( 'SSL/TLS connection rejected', 'geo-rank-optimizer' ) ];
            }
            return [ 'status' => 'error', 'code' => 0, 'message' => $msg ];
        }

        $code = wp_remote_retrieve_response_code( $response );
        $code = intval( $code );

        switch ( true ) {
            case $code === 200:
                $body = wp_remote_retrieve_body( $response );
                if ( $this->is_valid_llm_content( $filename, $body ) ) {
                    return [ 'status' => 'found', 'code' => 200, 'message' => __( 'File found', 'geo-rank-optimizer' ) ];
                }
                // Soft-404: servidor retornou 200 mas conteúdo não é válido
                return [ 'status' => 'soft404', 'code' => 200, 'message' => __( 'Invalid file (soft-404)', 'geo-rank-optimizer' ) ];
            case $code === 404:
                return [ 'status' => 'missing',  'code' => 404, 'message' => __( 'File not found', 'geo-rank-optimizer' ) ];
            case $code === 403:
                return [ 'status' => 'blocked',  'code' => 403, 'message' => __( 'Access blocked by server (403)', 'geo-rank-optimizer' ) ];
            case $code === 401:
                return [ 'status' => 'blocked',  'code' => 401, 'message' => __( 'Authentication required (401)', 'geo-rank-optimizer' ) ];
            case $code === 429:
                return [ 'status' => 'ratelimit','code' => 429, 'message' => __( 'Rate limit reached (429)', 'geo-rank-optimizer' ) ];
            case $code >= 500:
                // translators: %d is the HTTP error status code.
                return [ 'status' => 'servererr','code' => $code, 'message' => sprintf( __( 'Competitor server error (%d)', 'geo-rank-optimizer' ), $code ) ];
            case $code === 0:
                return [ 'status' => 'timeout',  'code' => 0,   'message' => __( 'No response received', 'geo-rank-optimizer' ) ];
            default:
                // translators: %d is the HTTP status code.
                return [ 'status' => 'unknown',  'code' => $code, 'message' => sprintf( __( 'Unexpected status (%d)', 'geo-rank-optimizer' ), $code ) ];
        }
    }

    /**
     * Verifica apenas se uma URL existe (200) ou não — sem análise de conteúdo.
     *
     * Para o próprio site usa file_exists() direto no servidor (evita problemas
     * com servidores que bloqueiam HEAD em .well-known/).
     * Para URLs externas: tenta HEAD, se 4xx/5xx tenta GET como fallback.
     */
    private function check_exists( $url ) {
        // ── Verificação local: evita requisição HTTP quando é o próprio site ──
        $home = rtrim( home_url(), '/' );
        if ( strpos( $url, $home ) === 0 ) {
            $relative = substr( $url, strlen( $home ) );
            $file_path = rtrim( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path(), '/' ) . $relative;
            if ( file_exists( $file_path ) ) {
                return [ 'status' => 'found', 'code' => 200, 'message' => __( 'Found', 'geo-rank-optimizer' ) ];
            }
            // Arquivo não existe no servidor
            return [ 'status' => 'missing', 'code' => 404, 'message' => __( 'Not found', 'geo-rank-optimizer' ) ];
        }

        // ── Verificação remota (concorrentes): HEAD com fallback para GET ─────
        $args = [
            'timeout'    => self::TIMEOUT,
            'user-agent' => 'GEO-Optimizer-Bot/1.0 (WordPress Plugin; Competitor Analysis)',
            'sslverify'  => false, // phpcs:ignore WordPressVIPMinimum.Performance.WPRemoteSSLVerify -- competitor sites may have invalid/expired SSL certs; analysis still must proceed
            'redirection'=> 3,
        ];

        $response = wp_remote_head( $url, $args );
        $code     = is_wp_error( $response ) ? 0 : intval( wp_remote_retrieve_response_code( $response ) );

        // HEAD bloqueado pelo servidor? Tenta GET como fallback
        if ( $code === 0 || $code === 405 || $code === 403 || $code === 400 ) {
            $response = wp_remote_get( $url, $args );
            $code     = is_wp_error( $response ) ? 0 : intval( wp_remote_retrieve_response_code( $response ) );
        }

        if ( $code === 200 || $code === 204 ) {
            return [ 'status' => 'found', 'code' => $code, 'message' => __( 'Found', 'geo-rank-optimizer' ) ];
        }
        return [ 'status' => 'missing', 'code' => $code, 'message' => __( 'Not found', 'geo-rank-optimizer' ) ];
    }

    /**
     * Analisa robots.txt buscando diretivas de crawlers de IA conhecidos.
     */
    private function analyze_robots( $base_url ) {
        $url      = $base_url . '/robots.txt';
        $response = wp_remote_get( $url, [
            'timeout'    => self::TIMEOUT,
            'sslverify'  => false, // phpcs:ignore WordPressVIPMinimum.Performance.WPRemoteSSLVerify -- competitor sites may have invalid/expired SSL certs; analysis still must proceed
            'redirection'=> 5,
            'headers'    => [
                'User-Agent'      => 'Mozilla/5.0 (compatible; GEO-Optimizer-Bot/1.0; +https://geo-rank-optimizer.com/bot)',
                'Accept'          => 'text/plain, text/html, */*',
                'Accept-Language' => 'en-US,en;q=0.9',
            ],
        ]);

        if ( is_wp_error( $response ) ) {
            return [
                'status'     => 'missing',
                'code'       => 0,
                'message'    => __( 'robots.txt not found', 'geo-rank-optimizer' ),
                'directives' => [],
            ];
        }

        $code = intval( wp_remote_retrieve_response_code( $response ) );
        if ( $code !== 200 ) {
            return [
                'status'     => 'missing',
                'code'       => $code,
                'message'    => __( 'robots.txt not found', 'geo-rank-optimizer' ),
                'directives' => [],
            ];
        }

        $body = wp_remote_retrieve_body( $response );

        // Normalizar quebras de linha
        $body = str_replace( "\r\n", "\n", $body );
        $body = str_replace( "\r", "\n", $body );

        // Crawlers de IA conhecidos
        $ai_bots = [
            'GPTBot'          => 'OpenAI',
            'ChatGPT-User'    => 'OpenAI',
            'Google-Extended' => 'Google Gemini',
            'Gemini-Extended' => 'Google Gemini',
            'ClaudeBot'       => 'Anthropic',
            'anthropic-ai'    => 'Anthropic',
            'PerplexityBot'   => 'Perplexity',
            'cohere-ai'       => 'Cohere',
            'Bytespider'      => 'ByteDance/TikTok',
            'CCBot'           => 'Common Crawl',
            'omgili'          => 'Omgili',
            'Applebot'        => 'Apple',
            'Amazonbot'       => 'Amazon',
        ];

        /**
         * Divide o robots.txt em blocos por User-agent.
         * Retorna array de [ 'agents' => [...], 'rules' => '...' ]
         */
        $parse_blocks = function( $text ) {
            $blocks  = [];
            $current = [ 'agents' => [], 'rules' => '' ];
            foreach ( explode( "\n", $text ) as $line ) {
                $line = trim( $line );
                if ( $line === '' || $line[0] === '#' ) continue;
                if ( stripos( $line, 'User-agent:' ) === 0 ) {
                    $agent = trim( substr( $line, 11 ) );
                    // Novo bloco quando chega um User-agent após regras já coletadas
                    if ( ! empty( $current['rules'] ) ) {
                        $blocks[]  = $current;
                        $current   = [ 'agents' => [], 'rules' => '' ];
                    }
                    $current['agents'][] = strtolower( $agent );
                } else {
                    $current['rules'] .= $line . "\n";
                }
            }
            if ( ! empty( $current['agents'] ) ) {
                $blocks[] = $current;
            }
            return $blocks;
        };

        $is_blocked = function( $rules ) {
            foreach ( explode( "\n", $rules ) as $line ) {
                $line = trim( $line );
                // Disallow: / = bloqueia tudo
                if ( stripos( $line, 'Disallow:' ) === 0 ) {
                    $val = trim( substr( $line, 9 ) );
                    if ( $val === '/' ) return true;
                }
                // Content-Signal (Cloudflare): ai-input=no ou ai-train=no = bloqueia IA
                if ( stripos( $line, 'Content-Signal:' ) === 0 ) {
                    $signals = trim( substr( $line, 15 ) );
                    if ( preg_match( '/\bai-input\s*=\s*no\b/i', $signals ) ||
                         preg_match( '/\bai-train\s*=\s*no\b/i', $signals ) ) {
                        return true;
                    }
                }
            }
            return false;
        };

        $blocks    = $parse_blocks( $body );
        $directives = [];

        // Verificar se há um bloco User-agent: * que bloqueia tudo
        $star_blocked = false;
        foreach ( $blocks as $block ) {
            if ( in_array( '*', $block['agents'], true ) ) {
                $star_blocked = $is_blocked( $block['rules'] );
                break;
            }
        }

        foreach ( $ai_bots as $bot => $owner ) {
            $bot_lower = strtolower( $bot );
            $found_block = null;
            foreach ( $blocks as $block ) {
                if ( in_array( $bot_lower, $block['agents'], true ) ) {
                    $found_block = $block;
                    break;
                }
            }

            if ( $found_block !== null ) {
                // Bloco específico para este bot
                $status = $is_blocked( $found_block['rules'] ) ? 'blocked' : 'allowed';
                $directives[ $bot ] = [ 'owner' => $owner, 'status' => $status, 'found' => true ];
            } else {
                // Herda do User-agent: *
                $status = $star_blocked ? 'blocked' : 'allowed';
                $directives[ $bot ] = [ 'owner' => $owner, 'status' => $status, 'found' => false ];
            }
        }

        return [
            'status'     => 'found',
            'code'       => 200,
            'message'    => __( 'robots.txt found', 'geo-rank-optimizer' ),
            'directives' => $directives,
        ];
    }

    /**
     * Analisa os arquivos GEO + robots.txt + protocolos emergentes de um concorrente.
     */
    public function analyze( $url ) {
        $base = $this->normalize_url( $url );

        // Arquivos GEO padrão
        $georankopt_files = [ 'llm-full.txt', 'llms.txt', 'llms-shop.txt', 'ai.txt' ];
        $results = [];
        foreach ( $georankopt_files as $f ) {
            $results[ $f ] = $this->check_file( $base, $f );
        }

        // robots.txt — análise de diretivas IA
        $results['robots.txt'] = $this->analyze_robots( $base );

        // Protocolos emergentes — apenas verifica existência
        $results['agent.json'] = $this->check_exists( $base . '/.well-known/agent.json' );
        $results['ucp']        = $this->check_exists( $base . '/.well-known/ucp' );

        return [
            'url'      => $base,
            'results'  => $results,
            'analyzed' => time(),
        ];
    }

    // ── AJAX handlers ─────────────────────────────────────────────────────────

    /**
     * AJAX: Analisar preview (sem salvar) — para o form de novo concorrente
     */
    public function ajax_analyze_preview() {
        check_ajax_referer( 'georankopt_competitor_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( [ 'message' => __( 'Permission denied', 'geo-rank-optimizer' ) ] );

        $url = isset( $_POST['url'] ) ? sanitize_url( wp_unslash( $_POST['url'] ) ) : '';
        if ( empty( $url ) ) wp_send_json_error( [ 'message' => __( 'Invalid URL', 'geo-rank-optimizer' ) ] );

        $result = $this->analyze( $url );
        wp_send_json_success( [ 'competitor' => $result ] );
    }

    /**
     * AJAX: Salvar único concorrente novo (com resultados já analisados)
     */
    public function ajax_save_single() {
        check_ajax_referer( 'georankopt_competitor_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( [ 'message' => __( 'Permission denied', 'geo-rank-optimizer' ) ] );

        $max         = self::MAX;
        $competitors = $this->get_competitors();

        if ( count( $competitors ) >= $max ) {
            // translators: %d is the maximum number of competitors allowed.
            wp_send_json_error( [ 'message' => sprintf( __( 'Maximum of %d competitors allowed.', 'geo-rank-optimizer' ), $max ) ] );
        }

        $url      = isset( $_POST['url'] )      ? sanitize_url( wp_unslash( $_POST['url'] ) ) : '';
        $analyzed = isset( $_POST['analyzed'] ) ? intval( $_POST['analyzed'] ) : 0;
        $results_raw = isset( $_POST['results'] ) ? sanitize_text_field( wp_unslash( $_POST['results'] ) ) : '';

        if ( empty( $url ) ) wp_send_json_error( [ 'message' => __( 'Invalid URL', 'geo-rank-optimizer' ) ] );

        $results = [];
        if ( $results_raw ) {
            $decoded = json_decode( $results_raw, true );
            if ( is_array( $decoded ) ) {
                // Sanitize decoded values
                array_walk_recursive( $decoded, function( &$val ) {
                    if ( is_string( $val ) ) {
                        $val = sanitize_text_field( $val );
                    }
                } );
                $results = $decoded;
            }
        }

        $new_entry = [
            'url'      => $this->normalize_url( $url ),
            'results'  => $results,
            'analyzed' => $analyzed ?: time(),
        ];

        $competitors[] = $new_entry;
        update_option( self::OPTION_KEY, array_values( $competitors ) );
        wp_send_json_success( [ 'competitor' => $new_entry ] );
    }

    public function ajax_analyze() {
        check_ajax_referer( 'georankopt_competitor_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( [ 'message' => __( 'Permission denied', 'geo-rank-optimizer' ) ] );

        $url    = isset( $_POST['url'] ) ? sanitize_url( wp_unslash( $_POST['url'] ) ) : '';
        $index  = isset( $_POST['index'] ) ? intval( $_POST['index'] ) : 0;

        if ( empty( $url ) ) wp_send_json_error( [ 'message' => __( 'Invalid URL', 'geo-rank-optimizer' ) ] );

        // Verificar cooldown — NÃO se aplica ao próprio site (análise local, sem
        // servidor externo a proteger). Para concorrentes externos é só uma
        // guarda anti-duplo-clique de poucos segundos.
        $competitors = $this->get_competitors();
        $georankopt_is_own_site = ( strpos( $this->normalize_url( $url ), rtrim( home_url(), '/' ) ) === 0 );
        if ( ! $georankopt_is_own_site && isset( $competitors[ $index ]['analyzed'] ) ) {
            $elapsed = time() - $competitors[ $index ]['analyzed'];
            if ( $elapsed < self::COOLDOWN ) {
                $remaining = self::COOLDOWN - $elapsed;
                wp_send_json_error( [
                    // translators: %d is the number of seconds to wait before re-analyzing.
                    'message'   => sprintf( __( 'Wait %d seconds before re-analyzing this competitor.', 'geo-rank-optimizer' ), $remaining ),
                    'cooldown'  => $remaining,
                ]);
            }
        }

        $result = $this->analyze( $url );

        // Salvar resultado
        $competitors[ $index ] = array_merge(
            isset( $competitors[ $index ] ) ? $competitors[ $index ] : [ 'url' => $url ],
            $result
        );
        update_option( self::OPTION_KEY, $competitors );

        wp_send_json_success( [ 'competitor' => $competitors[ $index ] ] );
    }

    public function ajax_save() {
        check_ajax_referer( 'georankopt_competitor_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( [ 'message' => __( 'Permission denied', 'geo-rank-optimizer' ) ] );

        $max         = self::MAX;
        $competitors = $this->get_competitors();
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- unslashed and sanitized via array_map above
        $urls        = isset( $_POST['urls'] ) ? map_deep( wp_unslash( (array) $_POST['urls'] ), 'sanitize_text_field' ) : [];

        if ( count( $urls ) > $max ) {
            // translators: %d is the maximum number of competitors allowed.
            wp_send_json_error( [ 'message' => sprintf( __( 'Maximum of %d competitors allowed.', 'geo-rank-optimizer' ), $max ) ] );
        }

        // Preservar resultados anteriores para URLs que não mudaram
        $updated = [];
        foreach ( $urls as $i => $url ) {
            $url = sanitize_url( wp_unslash( $url ) );
            if ( empty( $url ) ) continue;
            $existing = null;
            foreach ( $competitors as $c ) {
                if ( isset( $c['url'] ) && rtrim( $c['url'], '/' ) === rtrim( $url, '/' ) ) {
                    $existing = $c;
                    break;
                }
            }
            $updated[] = $existing ?? [ 'url' => $url ];
        }

        update_option( self::OPTION_KEY, $updated );
        wp_send_json_success( [ 'message' => __( 'Competitors saved.', 'geo-rank-optimizer' ), 'competitors' => $updated ] );
    }

    public function ajax_delete() {
        check_ajax_referer( 'georankopt_competitor_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error();

        $index       = intval( $_POST['index'] ?? -1 );
        $competitors = $this->get_competitors();

        if ( isset( $competitors[ $index ] ) ) {
            array_splice( $competitors, $index, 1 );
            update_option( self::OPTION_KEY, array_values( $competitors ) );
        }

        wp_send_json_success();
    }
}
