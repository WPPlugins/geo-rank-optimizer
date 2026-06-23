<?php
/**
 * GEO Rank Optimizer - Robots.txt Manager
 *
 * @package GeoIaWp
 * @subpackage Robots
 * @since 1.0.63
 */

namespace GeoRankOpt\Robots;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Dual-strategy robots.txt manager.
 *
 * Strategy 1 — WP filter (priority 99, runs after Yoast/RankMath):
 *   Covers all setups where WordPress handles the /robots.txt request,
 *   which is the vast majority of WordPress installs.
 *
 * Strategy 2 — Physical file write:
 *   When a physical robots.txt exists on disk, also writes our GEO block
 *   directly into it. This covers edge cases where the server (Nginx, cheap
 *   hosting) serves the file directly without going through WordPress.
 *
 * Status detection uses wp_remote_get() to check what the browser actually
 * receives — reliable regardless of which strategy is active.
 */
class GeoIaWpRobotsManager {

    /** @var GeoIaWpRobotsManager */
    private static $instance;

    const KNOWN_BOTS = [
        'GPTBot'             => 'GPTBot (OpenAI)',
        'ChatGPT-User'       => 'ChatGPT-User (OpenAI)',
        'OAI-SearchBot'      => 'OAI-SearchBot (OpenAI)',
        'ClaudeBot'          => 'ClaudeBot (Anthropic)',
        'anthropic-ai'       => 'anthropic-ai (Anthropic)',
        'PerplexityBot'      => 'PerplexityBot (Perplexity)',
        'Googlebot'          => 'Googlebot (Google)',
        'Google-Extended'    => 'Google-Extended (Gemini / AI)',
        'Bingbot'            => 'Bingbot (Microsoft)',
        'bingbot'            => 'bingbot (Microsoft / Copilot)',
        'Applebot'           => 'Applebot (Apple)',
        'Applebot-Extended'  => 'Applebot-Extended (Apple AI)',
        'Meta-ExternalAgent' => 'Meta-ExternalAgent (Meta AI)',
        'FacebookBot'        => 'FacebookBot (Meta)',
        'Bytespider'         => 'Bytespider (TikTok / ByteDance)',
        'YouBot'             => 'YouBot (You.com)',
        'cohere-ai'          => 'cohere-ai (Cohere)',
        'CCBot'              => 'CCBot (Common Crawl)',
    ];

    public static function get_instance() {
        if ( ! isset( self::$instance ) ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init();
    }

    private function init() {
        // Strategy 1: WP filter — runs after Yoast (10) and RankMath (10)
        add_filter( 'robots_txt', [ $this, 'append_via_filter' ], 999, 2 ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- robots_txt is a WordPress core hook
    }

    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * Main entry point called by "Update robots.txt" button.
     * Applies both strategies simultaneously.
     */
    public function update_robots_txt_file() {
        // Strategy 2: write to physical file if it exists
        $physical_result = $this->sync_physical_file();
        if ( is_wp_error( $physical_result ) ) {
            return $physical_result;
        }
        // Strategy 1 (filter) is always active via init() — nothing extra needed
        return true;
    }

    /**
     * Save bot rules and re-sync physical file.
     */
    public function save_bot_rules( array $rules ): void {
        $clean = [];
        foreach ( self::KNOWN_BOTS as $agent => $label ) {
            $val = $rules[ $agent ] ?? 'default';
            if ( in_array( $val, [ 'block', 'allow', 'default' ], true ) ) {
                $clean[ $agent ] = $val;
            }
        }
        update_option( 'georankopt_bot_rules', $clean );
        $this->sync_physical_file();
    }

    /**
     * Get current bot rules.
     */
    public function get_bot_rules(): array {
        $saved = get_option( 'georankopt_bot_rules', [] );
        $rules = [];
        foreach ( self::KNOWN_BOTS as $agent => $label ) {
            $rules[ $agent ] = $saved[ $agent ] ?? 'default';
        }
        return $rules;
    }

    /**
     * Strategy 1: WP filter callback.
     * Appends GEO section to whatever WordPress/Yoast/RankMath already output.
     */
    public function append_via_filter( string $output, bool $public ): string {
        // GEO directives are always added — LLM file access should work
        // regardless of the "Discourage search engines" WordPress setting.
        // The $public flag only affects traditional search engine crawling.

        // Remover blocos antigos (# GEO Optimizer) que possam ter sido adicionados
        // por versões anteriores do plugin via outros filtros
        $output = $this->strip_geo_blocks( $output );

        $section = $this->build_geo_section();
        if ( $section === '' ) {
            return $output;
        }
        return rtrim( $output ) . $section;
    }

    /**
     * Status for the settings UI.
     * Verifica o status localmente aplicando o filtro robots_txt do WordPress.
     * Não faz requisição HTTP — imune a cache do Cloudflare e outros proxies.
     */
    public function get_robots_status(): array {
        $robots_path     = \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'robots.txt';
        $physical_exists = file_exists( $robots_path );

        // Use WP_Filesystem for is_writable check
        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        WP_Filesystem();
        global $wp_filesystem;
        $is_writable     = $physical_exists ? $wp_filesystem->is_writable( $robots_path ) : true;
        $has_geo         = false;
        $method          = 'filter';

        // Estratégia 1: verificar via filtro WordPress (mesma lógica que o browser recebe)
        // Simula o que o WordPress gera para /robots.txt sem fazer HTTP request
        // Testa com o valor real de blog_public para simular o cenário exato do site
        $default_output = "User-agent: *\n";
        $site_public    = (bool) get_option( 'blog_public', true );
        $filtered       = apply_filters( 'robots_txt', $default_output, $site_public ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- robots_txt is a WordPress core hook
        if ( strpos( $filtered, 'GEO Rank Optimizer' ) !== false ) {
            $has_geo = true;
            $method  = 'filter';
        }

        // Estratégia 2: arquivo físico (fallback para servidores que servem direto sem WP)
        if ( ! $has_geo && $physical_exists ) {
            // physical_exists check above already validates accessibility.
            $content = file_exists( $robots_path ) && is_readable( $robots_path )
                ? file_get_contents( $robots_path ) // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local filesystem read of own robots.txt with prior file_exists+is_readable checks
                : false;
            if ( $content && strpos( $content, 'GEO Rank Optimizer' ) !== false ) {
                $has_geo = true;
                $method  = 'file';
            }
        }

        // Check if the plugin filter is registered (active regardless of files)
        $filter_active = has_filter( 'robots_txt', [ $this, 'append_via_filter' ] ) !== false;
        $has_llm_files = $this->virtual_has_llm();

        return [
            'physical_exists' => $physical_exists,
            'is_writable'     => $is_writable,
            'has_llm'         => $has_llm_files,
            'has_geo_section' => $has_geo,
            'filter_active'   => $filter_active,
            'has_llm_files'   => $has_llm_files,
            'check_method'    => $method,
            'robots_url'      => home_url( '/robots.txt' ),
            'path'            => $robots_path,
        ];
    }

    public function virtual_has_llm(): bool {
        // LLM section is active if any LLM file actually exists on disk
        $root = \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path();
        return file_exists( $root . 'llms.txt' )
            || file_exists( $root . 'llm-full.txt' )
            || file_exists( $root . 'ai.txt' )
            || file_exists( $root . 'llms-shop.txt' );
    }

    public function has_llm_files_in_robots(): bool {
        return $this->virtual_has_llm();
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Build the full GEO block string (LLM files + bot rules).
     * Returns empty string if nothing is configured.
     */
    private function build_geo_section(): string {
        // LLM files: include Allow lines for each file that actually exists
        $llm_files = [];
        foreach ( [ 'llms.txt', 'llm-full.txt', 'ai.txt', 'llms-shop.txt' ] as $f ) {
            if ( file_exists( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . $f ) ) {
                $llm_files[] = $f;
            }
        }
        $bot_rules    = $this->get_bot_rules();
        $blocked      = array_keys( array_filter( $bot_rules, fn( $r ) => $r === 'block' ) );
        $allowed_bots = array_keys( array_filter( $bot_rules, fn( $r ) => $r === 'allow' ) );

        if ( empty( $llm_files ) && empty( $blocked ) && empty( $allowed_bots ) ) {
            return '';
        }

        $s = '';

        if ( ! empty( $llm_files ) ) {
            $s .= "\n\n# GEO Rank Optimizer - LLM Files\n";
            $s .= "User-agent: *\n";
            foreach ( $llm_files as $f ) {
                $s .= "Allow: /{$f}\n";
            }
        }

        if ( ! empty( $blocked ) ) {
            $s .= "\n# GEO Rank Optimizer - Blocked AI Bots\n";
            foreach ( $blocked as $agent ) {
                $s .= "User-agent: {$agent}\n";
                $s .= "Disallow: /\n";
            }
        }

        if ( ! empty( $allowed_bots ) ) {
            $s .= "\n# GEO Rank Optimizer - Allowed AI Bots\n";
            foreach ( $allowed_bots as $agent ) {
                $s .= "User-agent: {$agent}\n";
                $s .= "Allow: /\n";
            }
        }

        return $s;
    }

    /**
     * Strategy 2: write GEO block into the physical robots.txt.
     * If no physical file exists, creates one with WordPress default content + GEO directives.
     * If file exists, preserves existing content and replaces only the GEO block.
     */
    private function sync_physical_file() {
        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        WP_Filesystem();
        global $wp_filesystem;

        $robots_path = \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'robots.txt';
        $georankopt_section = $this->build_geo_section();

        if ( file_exists( $robots_path ) ) {
            // File exists — read, strip old GEO blocks, append new
            if ( ! $wp_filesystem->is_readable( $robots_path ) ) {
                return new \WP_Error( 'robots_not_readable', __( 'robots.txt is not readable. Check file permissions.', 'geo-rank-optimizer' ) );
            }
            if ( ! $wp_filesystem->is_writable( $robots_path ) ) {
                return new \WP_Error( 'robots_not_writable', __( 'robots.txt is not writable. Check file permissions.', 'geo-rank-optimizer' ) );
            }

            $existing    = $wp_filesystem->get_contents( $robots_path );
            if ( $existing === false ) {
                return new \WP_Error( 'robots_not_readable', __( 'Could not read robots.txt.', 'geo-rank-optimizer' ) );
            }
            $clean       = $this->strip_geo_blocks( $existing );
            $new_content = rtrim( $clean ) . $georankopt_section . "\n";
        } else {
            // No physical file — create one with WordPress defaults + GEO directives
            if ( ! $wp_filesystem->is_writable( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() ) ) {
                return new \WP_Error( 'dir_not_writable', __( 'WordPress root directory is not writable. Cannot create robots.txt.', 'geo-rank-optimizer' ) );
            }

            // Build standard WordPress robots.txt content
            $site_url    = wp_parse_url( home_url(), PHP_URL_PATH ) ?: '/';
            $new_content = "User-agent: *\n";
            $new_content .= "Disallow: /wp-admin/\n";
            $new_content .= "Allow: /wp-admin/admin-ajax.php\n";
            $new_content .= "\n";
            $new_content .= "Sitemap: " . home_url( '/sitemap.xml' ) . "\n";
            $new_content .= $georankopt_section . "\n";
        }

        $result = $wp_filesystem->put_contents( $robots_path, $new_content, FS_CHMOD_FILE );

        if ( ! $result ) {
            return new \WP_Error( 'robots_write_failed', __( 'Failed to write robots.txt file. Check directory permissions.', 'geo-rank-optimizer' ) );
        }

        return true;
    }

    /**
     * Remove all GEO Rank Optimizer blocks from a robots.txt string.
     */
    private function strip_geo_blocks( string $content ): string {
        // Remove blocos novos (# GEO Rank Optimizer - ...) e antigos (# GEO Optimizer - ...)
        // O padrão captura a linha do comentário + todas as linhas não-vazias seguintes
        $pattern = '/\n# GEO(?:\s+Rank)?\s+Optimizer[^\n]*(?:\n[^\n]+)*/';
        return preg_replace( $pattern, '', $content ) ?? $content;
    }
}
