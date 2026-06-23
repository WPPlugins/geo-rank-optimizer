<?php
/**
 * Migration v3.6.0: rename de prefixo geo_* e geo_ia_wp_* para georankopt_*
 *
 * Executa uma única vez após upgrade, migrando:
 * - Options no wp_options (renomeia chaves preservando valores)
 * - Post meta keys (UPDATE SQL com REPLACE)
 * - Cron hooks (desagenda hooks antigos, reagenda com nome novo)
 *
 * @package GeoRankOpt
 * @subpackage Helpers
 */

namespace GeoRankOpt\Helpers;

if ( ! defined( 'ABSPATH' ) ) { exit; }

class GeoRankOptMigration {

    const MIGRATION_FLAG = 'georankopt_migrated_v360';

    /**
     * Ponto de entrada — chamado em plugins_loaded.
     * Idempotente: só roda uma vez por instalação.
     */
    public static function maybe_run() {
        if ( get_option( self::MIGRATION_FLAG ) ) {
            return;
        }

        self::migrate_options();
        self::migrate_share_tokens();
        self::migrate_post_meta();
        self::migrate_cron_hooks();
        self::migrate_user_meta();

        update_option( self::MIGRATION_FLAG, GEORANKOPT_VERSION, false );
    }

    /**
     * Mapa de renomeações de options.
     * Chaves antigas são montadas programaticamente via helpers para evitar
     * que renames automáticos de prefixo no código corrompam este mapa.
     */
    public static function get_option_map() {
        return [
            // Options com prefixo "geo_" puro (inválido — 3 chars)
            self::old_short( 'competitors' )                 => 'georankopt_competitors',
            self::old_short( 'score_history' )               => 'georankopt_score_history',
            self::old_short( 'site_visibility' )             => 'georankopt_site_visibility',
            self::old_short( 'optimizer_bot_rules' )         => 'georankopt_bot_rules',
            self::old_short( 'llm_accessibility_alert' )     => 'georankopt_llm_accessibility_alert',
            self::old_short( 'bot_tracker_table_ok' )        => 'georankopt_bot_tracker_table_ok',
            self::old_short( 'bot_tracker_started_at' )      => 'georankopt_bot_tracker_started_at',
            self::old_short( 'auto_generate_llm_full_txt' )  => 'georankopt_auto_generate_llm_full_txt',
            self::old_short( 'auto_generate_llms_txt' )      => 'georankopt_auto_generate_llms_txt',
            self::old_short( 'auto_generate_ai_txt' )        => 'georankopt_auto_generate_ai_txt',
            self::old_short( 'auto_generate_llms_shop_txt' ) => 'georankopt_auto_generate_llms_shop_txt',
            self::old_short( 'woo_enable_schema_markup' )    => 'georankopt_woo_enable_schema_markup',
            self::old_short( 'woo_score_history' )           => 'georankopt_woo_score_history',

            // Options com prefixo "geo_ia_wp_" (válido, mas padronizado)
            self::old_long( 'enable_schema_markup' )         => 'georankopt_enable_schema_markup',
            self::old_long( 'enable_schema_organization' )   => 'georankopt_enable_schema_organization',
            self::old_long( 'enable_open_graph' )            => 'georankopt_enable_open_graph',
            self::old_long( 'social_links' )                 => 'georankopt_social_links',
            self::old_long( 'settings' )                     => 'georankopt_settings',
            self::old_long( 'version' )                      => 'georankopt_previous_version',
            self::old_long( 'installed_at' )                 => 'georankopt_installed_at',
            self::old_long( 'needs_onboarding' )             => 'georankopt_needs_onboarding',
            self::old_long( 'onboarding_done' )              => 'georankopt_onboarding_done',
        ];
    }

    /** Monta chave legada com prefixo curto "geo_" em runtime. */
    private static function old_short( $suffix ) {
        return 'geo_' . $suffix;
    }

    /** Monta chave legada com prefixo longo "geo_ia_wp_" em runtime. */
    private static function old_long( $suffix ) {
        return 'geo_ia_wp_' . $suffix;
    }

    /**
     * Migra options renomeando chaves.
     * Não sobrescreve se a chave nova já existir (primeira execução vence).
     */
    private static function migrate_options() {
        foreach ( self::get_option_map() as $old_key => $new_key ) {
            if ( $old_key === $new_key ) {
                continue; // sanity guard
            }

            $old_value = get_option( $old_key, null );
            if ( $old_value === null ) {
                continue;
            }

            $new_value = get_option( $new_key, null );
            if ( $new_value === null ) {
                update_option( $new_key, $old_value, false );
            }

            delete_option( $old_key );
        }

        // Transient antigo (regenera na próxima query)
        delete_transient( 'geo_ia_wp_dashboard_stats' );
    }

    /**
     * Migra options de scope variável: geo_share_token_{scope} → georankopt_share_token_{scope}
     */
    private static function migrate_share_tokens() {
        global $wpdb;

        $old_prefix = 'geo_share_token_';
        $new_prefix = 'georankopt_share_token_';

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $rows = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT option_name FROM `{$wpdb->options}` WHERE option_name LIKE %s",
                $wpdb->esc_like( $old_prefix ) . '%'
            )
        );
        // phpcs:enable

        if ( $rows ) {
            foreach ( $rows as $row ) {
                $old_name = $row->option_name;
                $new_name = $new_prefix . substr( $old_name, strlen( $old_prefix ) );
                $val      = get_option( $old_name, null );
                if ( $val !== null && get_option( $new_name, null ) === null ) {
                    update_option( $new_name, $val, false );
                }
                delete_option( $old_name );
            }
        }
    }

    /**
     * Renomeia post_meta keys via SQL (mais eficiente que loop por post).
     */
    private static function migrate_post_meta() {
        global $wpdb;

        $meta_map = [
            '_geo_ia_wp_ai_score'           => '_georankopt_ai_score',
            '_geo_ia_wp_ai_analysis'        => '_georankopt_ai_analysis',
            '_geo_ia_wp_ai_recommendations' => '_georankopt_ai_recommendations',
            '_geo_ia_wp_ai_last_analysis'   => '_georankopt_ai_last_analysis',
            '_geo_ia_wp_focus_keyword'      => '_georankopt_focus_keyword',
            '_geo_ia_wp_schema_json'        => '_georankopt_schema_json',
            '_geo_ia_wp_schema_basic'       => '_georankopt_schema_basic',
            '_geo_ia_wp_schema_optimized'   => '_georankopt_schema_optimized',
            '_geo_ia_wp_criteria_scores'    => '_georankopt_criteria_scores',
            '_geo_ia_wp_faq_items'          => '_georankopt_faq_items',
            '_geo_ia_wp_pro_applied'        => '_georankopt_pro_applied',
        ];

        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.SlowDBQuery.slow_db_query_meta_key
        // SlowDBQuery is acceptable here: this migration runs ONCE per installation
        // (guarded by self::MIGRATION_FLAG). After first execution, this code never
        // runs again. Performance impact is one-time only.
        foreach ( $meta_map as $old_key => $new_key ) {
            $wpdb->update(
                $wpdb->postmeta,
                [ 'meta_key' => $new_key ],
                [ 'meta_key' => $old_key ]
            );
        }
        // phpcs:enable

        // Renomear keys com prefixo _geo_ia_wp_post_* → _georankopt_post_* (catch-all)
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE `{$wpdb->postmeta}`
                 SET meta_key = REPLACE(meta_key, %s, %s)
                 WHERE meta_key LIKE %s",
                '_geo_ia_wp_post_',
                '_georankopt_post_',
                $wpdb->esc_like( '_geo_ia_wp_post_' ) . '%'
            )
        );
        // phpcs:enable
    }

    /**
     * Desagenda cron hooks antigos e reagenda com novos nomes.
     */
    private static function migrate_cron_hooks() {
        $cron_map = [
            'geo_bot_tracker_daily_cleanup' => 'georankopt_bot_tracker_daily_cleanup',
            'geo_llm_accessibility_check'   => 'georankopt_llm_accessibility_check',
            'geo_ia_wp_daily_cleanup'       => 'georankopt_daily_cleanup',
            'geo_optimizer_auto_generate'   => 'georankopt_optimizer_auto_generate',
        ];

        foreach ( $cron_map as $old_hook => $new_hook ) {
            $timestamp = wp_next_scheduled( $old_hook );
            if ( $timestamp !== false ) {
                wp_clear_scheduled_hook( $old_hook );
            }
            if ( ! wp_next_scheduled( $new_hook ) ) {
                wp_schedule_event( time() + 60, 'daily', $new_hook );
            }
        }
    }

    /**
     * Migra user_meta keys com prefixo geo_ia_wp_.
     */
    private static function migrate_user_meta() {
        global $wpdb;
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
        $wpdb->query(
            $wpdb->prepare(
                "UPDATE `{$wpdb->usermeta}`
                 SET meta_key = REPLACE(meta_key, %s, %s)
                 WHERE meta_key LIKE %s",
                'geo_ia_wp_',
                'georankopt_',
                $wpdb->esc_like( 'geo_ia_wp_' ) . '%'
            )
        );
        // phpcs:enable
    }
}
