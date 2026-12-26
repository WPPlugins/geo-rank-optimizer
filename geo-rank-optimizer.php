<?php
/**
 * Plugin Name: GEO Rank Optimizer - Generative Engine Optimization
 * Description: Optimize your WordPress blog posts for AI engines, improving clarity, structure, and context to increase the chances of understanding, summarization, and citation in generative search responses.
 * Version:           3.9.64
 * Plugin URI: https://georankoptimizer.com/
 * Author: Alex Barbosa
 * Author URI: https://alexbarbosa.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: geo-rank-optimizer
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 *
 * @package GeoOptimizer
 * @author Alex Barbosa
 * @license GPLv2 or later
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}


if ( function_exists( 'georankopt_fs' ) ) {
    // ── Paid version detected: auto-deactivate free version ──────────────────
    georankopt_fs()->set_basename( false, __FILE__ );

} else {

    /**
     * DO NOT REMOVE THIS IF, IT IS ESSENTIAL FOR THE
     * `function_exists` CALL ABOVE TO PROPERLY WORK.
     */
    if ( ! function_exists( 'georankopt_fs' ) ) {

        // Create a helper function for easy SDK access.
        function georankopt_fs() {  // phpcs:ignore georankopt_ is a valid 11-char prefix
            global $georankopt_fs;

            if ( ! isset( $georankopt_fs ) ) {
                // Include Freemius SDK.
                require_once dirname( __FILE__ ) . '/vendor/freemius/start.php';

                $georankopt_fs = fs_dynamic_init( array(
                    'id'                  => '24903',
                    'slug'                => 'geo-rank-optimizer',
                    'premium_slug'        => 'geo-rank-optimizer-pro',
                    'type'                => 'plugin',
                    'public_key'          => 'pk_847287f56e7597fa7dda80cb6a27d',
                    'is_premium'          => false,
                    'premium_suffix'      => 'Pro',
                    'has_addons'          => false,
                    'has_paid_plans'      => true,
                    'is_org_compliant'    => true,
                    'menu'                => array(
                        'slug'       => 'geo-rank-optimizer',
                        'first-path' => 'admin.php?page=geo-rank-optimizer&tab=onboarding',
                        'support'    => false,
                    ),
                    'is_live'             => true,
                ) );
            }

            return $georankopt_fs;
        }

        // Init Freemius.
        georankopt_fs();
        // Signal that SDK was initiated.
        do_action( 'georankopt_fs_loaded' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- intentional hook name for Freemius integration

        // Redirect to onboarding after Freemius opt-in (Allow or Skip)
        georankopt_fs()->add_action( 'after_account_connection', function() {
            if ( ! get_option( 'georankopt_onboarding_done' ) ) {
                wp_safe_redirect( admin_url( 'admin.php?page=geo-rank-optimizer&tab=onboarding' ) );
                exit;
            }
        });
    }

    // ── Plugin constants ──────────────────────────────────────────────────────
    define( 'GEORANKOPT_VERSION', '3.9.64' );
    define( 'GEORANKOPT_PLUGIN_DIR',      plugin_dir_path( __FILE__ ) );
    define( 'GEORANKOPT_PLUGIN_URL',      plugin_dir_url( __FILE__ ) );
    define( 'GEORANKOPT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
    define( 'GEORANKOPT_PLUGIN_FILE',     __FILE__ );
    define( 'GEORANKOPT_INCLUDES_DIR',    GEORANKOPT_PLUGIN_DIR . 'includes/' );
    define( 'GEORANKOPT_ASSETS_DIR',      GEORANKOPT_PLUGIN_URL . 'assets/' );
    define( 'GEORANKOPT_TEMPLATES_DIR',   GEORANKOPT_PLUGIN_DIR . 'templates/' );
    define( 'GEORANKOPT_LANGUAGES_DIR',   GEORANKOPT_PLUGIN_DIR . 'languages/' );

    // ── PSR-4 Autoloader: GeoRankOpt namespace ──────────────────────────────
    spl_autoload_register( function ( $class ) {
        $prefix   = 'GeoRankOpt\\';
        $base_dir = GEORANKOPT_INCLUDES_DIR;
        $len      = strlen( $prefix );
        if ( strncmp( $prefix, $class, $len ) !== 0 ) {
            return;
        }
        $file = $base_dir . str_replace( '\\', '/', substr( $class, $len ) ) . '.php';
        if ( file_exists( $file ) ) {
            require $file;
        }
    } );

    // ── Helper functions ──────────────────────────────────────────────────────
    require_once GEORANKOPT_INCLUDES_DIR . 'Helpers/GeoIaWpHelpers.php';

    // ── Activation / Deactivation hooks ──────────────────────────────────────
    register_activation_hook( GEORANKOPT_PLUGIN_FILE, 'georankopt_activate_plugin' );
    register_deactivation_hook( GEORANKOPT_PLUGIN_FILE, 'georankopt_deactivate_plugin' );

    function georankopt_activate_plugin() {  // phpcs:ignore georankopt_ is a valid 11-char prefix
        \GeoRankOpt\Helpers\GeoIaWpHelpers::activate_plugin();
    }

    function georankopt_deactivate_plugin() {  // phpcs:ignore georankopt_ is a valid 11-char prefix
        \GeoRankOpt\Helpers\GeoIaWpHelpers::deactivate_plugin();
    }

    // ── Uninstall cleanup (via Freemius) ─────────────────────────────────────
    // Freemius tracks the uninstall event. WordPress only supports one uninstall
    // handler, so we hook into Freemius' after_uninstall action instead of using
    // uninstall.php (which would prevent Freemius from sending uninstall data).
    // Deletes BOTH legacy (geo_*, geo_ia_wp_*, _geo_woo_*) and new (georankopt_*) keys
    // to support users uninstalling v3.6.0 as well as pre-v3.6.0 versions.
    function georankopt_uninstall_cleanup() {  // phpcs:ignore georankopt_ is a valid 11-char prefix
        global $wpdb;

        // Delete post meta (legacy + new prefixes)
        // phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
        $wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_geo_ia_wp_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_geo_woo_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE '_georankopt_%'" );

        // Delete options (legacy + new prefixes)
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'geo_ia_wp_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'geo_ai_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'geo_woo_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'geo_share_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE 'georankopt_%'" );

        // Clear transients (both prefixes)
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '%_transient_geo_%'" );
        $wpdb->query( "DELETE FROM {$wpdb->options} WHERE option_name LIKE '%_transient_georankopt_%'" );

        // Delete cache table (legacy)
        $cache_table = $wpdb->prefix . 'geo_ia_wp_cache';
        $wpdb->query( "DROP TABLE IF EXISTS {$cache_table}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.SchemaChange, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- table name built from $wpdb->prefix, no user input
        // phpcs:enable

        // Delete bot tracker table
        require_once GEORANKOPT_INCLUDES_DIR . 'BotTracker/GeoBotTracker.php';
        \GeoRankOpt\BotTracker\GeoBotTracker::drop_table();
    }

    georankopt_fs()->add_action( 'after_uninstall', 'georankopt_uninstall_cleanup' );

    // ── DB migration v3.6.0 (rename of geo_*/geo_ia_wp_* to georankopt_*) ─────
    // Runs once on plugins_loaded; idempotent after first run.
    add_action( 'plugins_loaded', function () {
        \GeoRankOpt\Helpers\GeoRankOptMigration::maybe_run();
    }, 5 );

    // ── Upgrade fix v3.7.4: clean stale LLM accessibility alert ───────────────
    // The activation routine in v3.7.0–v3.7.3 ran check_llm_accessibility()
    // immediately, before the user generated the LLM files via onboarding.
    // That produced a persistent "404 MISSING" alert that contradicted the
    // "AI Agent Visibility" cards once the files actually existed. v3.7.4
    // removes the immediate check and refreshes status after each generation.
    // For users upgrading from v3.7.0–v3.7.3, clear the poisoned alert once
    // so the next cron run (or next file generation) writes a fresh value.
    add_action( 'plugins_loaded', function () {
        $cleanup_flag = 'georankopt_v374_alert_cleanup_done';
        if ( get_option( $cleanup_flag ) ) {
            return;
        }
        $prev = get_option( 'georankopt_previous_version', '' );
        if ( $prev && version_compare( $prev, '3.7.4', '<' ) ) {
            delete_option( 'georankopt_llm_accessibility_alert' );
        }
        update_option( 'georankopt_previous_version', GEORANKOPT_VERSION, false );
        update_option( $cleanup_flag, 1, false );
    }, 6 );

    // ── Plugin init ───────────────────────────────────────────────────────────
    function georankopt_init() {  // phpcs:ignore georankopt_ is a valid 11-char prefix
        \GeoRankOpt\Core\GeoIaWpCore::get_instance();

        require_once GEORANKOPT_INCLUDES_DIR . 'Competitor/GeoCompetitorAnalyzer.php';
        \GeoRankOpt\Competitor\GeoCompetitorAnalyzer::get_instance();

        // AI Bot Tracker — detecta visitas de bots de IA em toda requisição frontend
        require_once GEORANKOPT_INCLUDES_DIR . 'BotTracker/GeoBotTracker.php';
        \GeoRankOpt\BotTracker\GeoBotTracker::get_instance();
    }

    /**
     * Traducoes: o pacote do translate.wordpress.org continua valendo e a
     * traducao que vem no plugin completa os textos que faltam nele.
     *
     * Quando existe wp-content/languages/plugins/geo-rank-optimizer-{locale}.mo,
     * o WordPress usa so esse arquivo, e os textos que os voluntarios ainda nao
     * traduziram aparecem em ingles. Aqui os dois arquivos sao carregados.
     * WP 6.5+ (WP_Translation_Controller): o primeiro arquivo carregado tem
     * prioridade, entao o pacote vem antes. WP 6.0 a 6.4 (MO::merge_with): o
     * ultimo sobrescreve, entao a ordem e invertida. Sem pacote, nada muda.
     */
    function georankopt_load_bundled_translations() {
        $georankopt_locale = determine_locale();
        if ( 'en_US' === $georankopt_locale ) {
            return;
        }
        $georankopt_pack    = WP_LANG_DIR . '/plugins/geo-rank-optimizer-' . $georankopt_locale . '.mo';
        $georankopt_bundled = GEORANKOPT_LANGUAGES_DIR . 'geo-rank-optimizer-' . $georankopt_locale . '.mo';
        $georankopt_has_pack = file_exists( $georankopt_pack ) || file_exists( substr( $georankopt_pack, 0, -3 ) . '.l10n.php' );
        if ( ! $georankopt_has_pack || ! file_exists( $georankopt_bundled ) ) {
            return;
        }
        if ( class_exists( 'WP_Translation_Controller' ) ) {
            if ( ! is_textdomain_loaded( 'geo-rank-optimizer' ) ) {
                load_textdomain( 'geo-rank-optimizer', $georankopt_pack, $georankopt_locale );
            }
            load_textdomain( 'geo-rank-optimizer', $georankopt_bundled, $georankopt_locale );
        } else {
            unload_textdomain( 'geo-rank-optimizer' );
            load_textdomain( 'geo-rank-optimizer', $georankopt_bundled, $georankopt_locale );
            load_textdomain( 'geo-rank-optimizer', $georankopt_pack, $georankopt_locale );
        }
    }
    add_action( 'init', 'georankopt_load_bundled_translations', -1 );
    add_action( 'change_locale', 'georankopt_load_bundled_translations' );

    add_action( 'init', 'georankopt_init', 0 );

} // end else
