<?php
/**
 * Classe de funções auxiliares
 *
 * @package GeoIaWp
 * @subpackage Helpers
 * @author Alex Barbosa
 */

namespace GeoRankOpt\Helpers;

/**
 * Classe com funções auxiliares do plugin
 */
class GeoIaWpHelpers {

    /**
     * Ativar plugin
     */
    public static function activate_plugin() {
        // Criar tabela de cache se necessário
        global $wpdb;

        // Criar tabela do AI Bot Tracker
        require_once GEORANKOPT_INCLUDES_DIR . 'BotTracker/GeoBotTracker.php';
        \GeoRankOpt\BotTracker\GeoBotTracker::create_table();

        $table_name = $wpdb->prefix . 'geo_ia_wp_cache';

        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            post_id bigint(20) NOT NULL,
            score int(11) NOT NULL,
            analysis longtext NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY post_id (post_id),
            KEY created_at (created_at)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);

        // Adicionar versão do plugin
        add_option('georankopt_previous_version', GEORANKOPT_VERSION);

        // Gravar data de instalação (apenas na primeira ativação — add_option não sobrescreve)
        add_option('georankopt_installed_at', time());

        // Flag para redirect ao onboarding na primeira ativação
        // Uses add_option so it doesn't overwrite on reactivation
        add_option( 'georankopt_needs_onboarding', true );

        // Adicionar configurações padrão
        add_option('georankopt_settings', [
            'auto_analyze' => false,
            'min_score' => 60,
            'show_notice' => true
        ]);


        // Agendar cron de verificação de acessibilidade dos arquivos LLM (diário)
        if ( ! wp_next_scheduled( 'georankopt_llm_accessibility_check' ) ) {
            wp_schedule_event( time(), 'daily', 'georankopt_llm_accessibility_check' );
        }

        // Limpar alerta antigo (pode conter falsos positivos de versões anteriores).
        // NÃO executar check imediato na ativação: os arquivos LLM ainda não foram
        // gerados (o usuário faz isso pelo onboarding ou Settings → LLM Files), e
        // checar agora resultaria em falsos positivos persistentes. O check é
        // re-executado automaticamente em ajax_generate_file() após cada geração,
        // e diariamente via cron.
        delete_option( 'georankopt_llm_accessibility_alert' );

        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Desativar plugin
     */
    public static function deactivate_plugin() {
        // Limpar scheduled events
        wp_clear_scheduled_hook('georankopt_daily_cleanup');
        wp_clear_scheduled_hook( 'georankopt_llm_accessibility_check' );


        // Flush rewrite rules
        flush_rewrite_rules();
    }

    /**
     * Formatar score com cor
     *
     * @param int $score
     * @return string
     */
    public static function format_score_with_color($score) {
        $color = $score >= 80 ? '#27ae60' : ($score >= 50 ? '#f39c12' : '#e74c3c');
        $emoji = $score >= 80 ? '🟢' : ($score >= 50 ? '🟡' : '🔴');

        return sprintf(
            '<span style="color: %s; font-weight: bold;">%s %d/100</span>',
            esc_attr($color),
            $emoji,
            intval($score)
        );
    }

    /**
     * Obter status do score
     *
     * @param int $score
     * @return string
     */
    public static function get_score_status($score) {
        if ($score >= 80) {
            return __('Excellent', 'geo-rank-optimizer');
        } elseif ($score >= 50) {
            return __('Good', 'geo-rank-optimizer');
        } else {
            return __('Needs Improvement', 'geo-rank-optimizer');
        }
    }

    /**
     * Obter classe CSS do score
     *
     * @param int $score
     * @return string
     */
    public static function get_score_class($score) {
        if ($score >= 80) {
            return 'georankopt-score-excellent';
        } elseif ($score >= 50) {
            return 'georankopt-score-good';
        } else {
            return 'georankopt-score-needs-improvement';
        }
    }

    /**
     * Formatar data
     *
     * @param string $date
     * @return string
     */
    public static function format_date($date) {
        return wp_date(get_option('date_format') . ' ' . get_option('time_format'), strtotime($date));
    }

    /**
     * Obter posts com score baixo
     *
     * @param int $min_score
     * @param int $limit
     * @return array
     */
    public static function get_low_score_posts($min_score = 60, $limit = 10) {
        global $wpdb;

        $results = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
            $wpdb->prepare(
                "SELECT p.ID, p.post_title, pm.meta_value as score 
                FROM {$wpdb->posts} p 
                LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_georankopt_ai_score'
                WHERE p.post_type = 'post' AND p.post_status = 'publish' 
                AND (pm.meta_value IS NULL OR CAST(pm.meta_value AS UNSIGNED) < %d)
                ORDER BY pm.meta_value ASC
                LIMIT %d",
                $min_score,
                $limit
            )
        );

        return $results ?: [];
    }

    /**
     * Obter posts com score alto
     *
     * @param int $min_score
     * @param int $limit
     * @return array
     */
    public static function get_high_score_posts($min_score = 80, $limit = 10) {
        global $wpdb;

        $results = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
            $wpdb->prepare(
                "SELECT p.ID, p.post_title, pm.meta_value as score 
                FROM {$wpdb->posts} p 
                LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_georankopt_ai_score'
                WHERE p.post_type = 'post' AND p.post_status = 'publish' 
                AND CAST(pm.meta_value AS UNSIGNED) >= %d
                ORDER BY pm.meta_value DESC
                LIMIT %d",
                $min_score,
                $limit
            )
        );

        return $results ?: [];
    }

    /**
     * Obter score médio
     *
     * @return float
     */
    public static function get_average_score() {
        global $wpdb;

        $avg = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
            $wpdb->prepare(
                "SELECT AVG(CAST(meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} WHERE meta_key = %s",
                '_georankopt_ai_score'
            )
        );

        return round(floatval($avg), 1);
    }

    /**
     * Contar posts por categoria de score
     *
     * @return array
     */
    public static function count_posts_by_score() {
        global $wpdb;

        $excellent = intval($wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
            $wpdb->prepare(
                "SELECT COUNT(post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s AND CAST(meta_value AS UNSIGNED) >= 80",
                '_georankopt_ai_score'
            )
        ));

        $good = intval($wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
            $wpdb->prepare(
                "SELECT COUNT(post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s AND CAST(meta_value AS UNSIGNED) >= 60 AND CAST(meta_value AS UNSIGNED) < 80",
                '_georankopt_ai_score'
            )
        ));

        $needs_improvement = intval($wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
            $wpdb->prepare(
                "SELECT COUNT(post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s AND CAST(meta_value AS UNSIGNED) < 60",
                '_georankopt_ai_score'
            )
        ));

        return [
            'excellent' => $excellent,
            'good' => $good,
            'needs_improvement' => $needs_improvement
        ];
    }

    /**
     * Limpar dados do plugin
     */
    public static function cleanup_plugin_data() {
        global $wpdb;

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

        // Deletar metadados (legacy + novo prefixo)
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", '_geo_ia_wp_%' ) );
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", '_georankopt_%' ) );

        // Deletar opções
        delete_option('georankopt_settings');
        delete_option('georankopt_previous_version');

        // Limpar transientes (legacy + novo prefixo)
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", '%geo_ia_wp%' ) );
        $wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", '%georankopt%' ) );

        // Deletar tabela de cache (nome derivado de prefixo confiável do WP, sem user input)
        $table_name = $wpdb->prefix . 'geo_ia_wp_cache';
        $wpdb->query( "DROP TABLE IF EXISTS `{$table_name}`" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- $table_name derived from $wpdb->prefix, no user input

        // phpcs:enable
    }

    /**
     * Obter versão do plugin
     *
     * @return string
     */
    public static function get_plugin_version() {
        return GEORANKOPT_VERSION;
    }

    /**
     * Verificar se é página do plugin
     *
     * @return bool
     */
    public static function is_plugin_page() {
        $screen = get_current_screen();

        if (!$screen) {
            return false;
        }

        return strpos($screen->id, 'geo-rank-optimizer') !== false;
    }

    /**
     * Log de atividade
     *
     * @param string $message
     * @param string $level
     */
    public static function log_activity($message, $level = 'info') {
        if (!defined('WP_DEBUG_LOG') || !WP_DEBUG_LOG) {
            return;
        }

        $log_file = WP_CONTENT_DIR . '/debug.log';

        $timestamp = wp_date('Y-m-d H:i:s');
        $log_message = sprintf(
            "[%s] [GEO Rank Optimizer] [%s] %s\n",
            $timestamp,
            strtoupper($level),
            $message
        );

    }

    /**
     * Retorna o caminho da raiz do site (onde os arquivos LLM devem ficar).
     *
     * Os padrões llms.txt, llm-full.txt, ai.txt e llms-shop.txt — análogos a
     * robots.txt e sitemap.xml — exigem que o arquivo esteja na raiz do site.
     * Em instalações com WordPress em subdiretório, ABSPATH aponta para o
     * subdiretório (errado). get_home_path() retorna a raiz pública correta.
     *
     * @return string Path absoluto da raiz com trailing slash.
     */
    public static function get_llm_root_path() {
        if ( ! function_exists( 'get_home_path' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        return trailingslashit( get_home_path() );
    }

    /* ──────────────────────────────────────────────────────────────────
     * Campanha promocional
     *
     * Ponto único de verdade para cupom, desconto e prazo. Tudo que exibe
     * a oferta (card da barra lateral e caixa de cupom da página Pro)
     * consulta estes métodos.
     *
     * Passada a data, is_promo_active() devolve false e as duas telas
     * voltam sozinhas ao estado normal, sem precisar de nova versão. Isso
     * é deliberado: banner de Black Friday ainda no ar em março é motivo
     * de reclamação no diretório.
     *
     * Para a próxima campanha, basta alterar as três constantes abaixo.
     * ────────────────────────────────────────────────────────────────── */

    /** Código do cupom, tem de existir no Freemius com o mesmo desconto. */
    const PROMO_CODE = 'HAPPY27';

    /** Percentual de desconto, usado nos textos exibidos. */
    const PROMO_PERCENT = 27;

    /** Fim da campanha. Prazo único, idêntico em todos os fusos. */
    const PROMO_ENDS_AT = '2027-01-31 23:59:59';

    /** Fuso em que o prazo acima é lido. */
    const PROMO_TIMEZONE = 'America/Sao_Paulo';

    /**
     * Timestamp do fim da campanha.
     *
     * Converte o prazo para UTC a partir do fuso da campanha, não do fuso
     * do site. Assim o cronômetro mostra o mesmo tempo restante para todo
     * mundo, e a oferta acaba no mesmo instante no mundo inteiro.
     *
     * @return int Unix timestamp.
     */
    public static function get_promo_ends_at() {
        static $georankopt_ts = null;

        if ( null === $georankopt_ts ) {
            try {
                $georankopt_dt = new \DateTime(
                    self::PROMO_ENDS_AT,
                    new \DateTimeZone( self::PROMO_TIMEZONE )
                );
                $georankopt_ts = $georankopt_dt->getTimestamp();
            } catch ( \Exception $e ) {
                // Fuso inválido não pode derrubar a tela: trata como
                // encerrada, que é o estado seguro (nada é exibido).
                $georankopt_ts = 0;
            }
        }

        return $georankopt_ts;
    }

    /**
     * A campanha ainda está no ar?
     *
     * @return bool
     */
    public static function is_promo_active() {
        return time() < self::get_promo_ends_at();
    }

    /**
     * Código do cupom.
     *
     * @return string
     */
    public static function get_promo_code() {
        return self::PROMO_CODE;
    }

    /**
     * Percentual de desconto.
     *
     * @return int
     */
    public static function get_promo_percent() {
        return self::PROMO_PERCENT;
    }

}
