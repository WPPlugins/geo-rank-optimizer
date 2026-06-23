<?php
/**
 * Classe de API REST
 *
 * @package GeoIaWp
 * @subpackage Api
 * @author Alex Barbosa
 */

namespace GeoRankOpt\Api;

use GeoRankOpt\Security\GeoIaWpSanitizer;
use GeoRankOpt\Optimizer\GeoIaWpAiOptimizer;

/**
 * Classe responsável pelos endpoints REST do plugin
 */
class GeoIaWpRestApi {

    /**
     * Instância única da classe
     *
     * @var GeoIaWpRestApi
     */
    private static $instance = null;

    /**
     * Namespace da API
     *
     * @var string
     */
    private $namespace = 'georankopt/v1';

    /**
     * Obter instância única
     *
     * @return GeoIaWpRestApi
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
        $this->register_routes();
    }

    /**
     * Registrar rotas
     */
    private function register_routes() {
        // Analisar post
        register_rest_route($this->namespace, '/analyze', [
            'methods' => 'POST',
            'callback' => [$this, 'analyze_post'],
            'permission_callback' => [$this, 'check_permission'],
            'args' => [
                'post_id' => [
                    'required' => true,
                    'type' => 'integer',
                    'sanitize_callback' => 'absint'
                ]
            ]
        ]);

        // Obter análise
        register_rest_route($this->namespace, '/analysis/(?P<post_id>\d+)', [
            'methods' => 'GET',
            'callback' => [$this, 'get_analysis'],
            'permission_callback' => [$this, 'check_permission']
        ]);

        // Obter estatísticas
        register_rest_route($this->namespace, '/stats', [
            'methods' => 'GET',
            'callback' => [$this, 'get_stats'],
            'permission_callback' => [$this, 'check_permission']
        ]);

        // Salvar configurações
        register_rest_route($this->namespace, '/settings', [
            'methods' => 'POST',
            'callback' => [$this, 'save_settings'],
            'permission_callback' => [$this, 'check_admin_permission'],
            'args' => [
                'settings' => [
                    'required' => true,
                    'type' => 'object'
                ]
            ]
        ]);

        // Obter configurações
        register_rest_route($this->namespace, '/settings', [
            'methods' => 'GET',
            'callback' => [$this, 'get_settings'],
            'permission_callback' => [$this, 'check_admin_permission']
        ]);
    }

    /**
     * Callback: Analisar post
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function analyze_post($request) {
        $post_id = $request->get_param('post_id');

        $optimizer = GeoIaWpAiOptimizer::get_instance();
        $result = $optimizer->analyze_post($post_id);

        if ($result) {
            return new \WP_REST_Response($result, 200);
        }

        return new \WP_REST_Response(
            ['message' => __('Error analyzing post', 'geo-rank-optimizer')],
            400
        );
    }

    /**
     * Callback: Obter análise
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function get_analysis($request) {
        $post_id = $request->get_param('post_id');

        $score = get_post_meta($post_id, '_georankopt_ai_score', true);
        $analysis = get_post_meta($post_id, '_georankopt_ai_analysis', true);
        $recommendations = get_post_meta($post_id, '_georankopt_ai_recommendations', true);
        $last_analysis = get_post_meta($post_id, '_georankopt_ai_last_analysis', true);

        if (!$score) {
            return new \WP_REST_Response(
                ['message' => __('Post not analyzed', 'geo-rank-optimizer')],
                404
            );
        }

        return new \WP_REST_Response([
            'post_id' => $post_id,
            'score' => intval($score),
            'analysis' => is_array($analysis) ? $analysis : [],
            'recommendations' => is_array($recommendations) ? $recommendations : [],
            'last_analysis' => $last_analysis
        ], 200);
    }

    /**
     * Callback: Obter estatísticas
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function get_stats($request) {
        global $wpdb;

        // Verificar cache
        $stats = get_transient('georankopt_dashboard_stats');

        if ($stats === false) {
            // Total de posts
            $total_posts = wp_count_posts('post')->publish;

            // Posts analisados
            $analyzed = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
                $wpdb->prepare(
                    "SELECT COUNT(post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value > 0",
                    '_georankopt_ai_score'
                )
            );

            // Score médio
            $avg_score = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
                $wpdb->prepare(
                    "SELECT AVG(CAST(meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} WHERE meta_key = %s",
                    '_georankopt_ai_score'
                )
            );

            // Posts por categoria
            $excellent = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
                $wpdb->prepare(
                    "SELECT COUNT(post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s AND CAST(meta_value AS UNSIGNED) >= 80",
                    '_georankopt_ai_score'
                )
            );

            $good = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
                $wpdb->prepare(
                    "SELECT COUNT(post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s AND CAST(meta_value AS UNSIGNED) >= 60 AND CAST(meta_value AS UNSIGNED) < 80",
                    '_georankopt_ai_score'
                )
            );

            $needs_improvement = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
                $wpdb->prepare(
                    "SELECT COUNT(post_id) FROM {$wpdb->postmeta} WHERE meta_key = %s AND CAST(meta_value AS UNSIGNED) < 60",
                    '_georankopt_ai_score'
                )
            );

            // Posts recentes
            $recent_posts = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
                $wpdb->prepare(
                    "SELECT p.ID, p.post_title, pm.meta_value as score 
                    FROM {$wpdb->posts} p 
                    LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = %s
                    WHERE p.post_type = %s AND p.post_status = %s
                    ORDER BY p.post_date DESC
                    LIMIT 5",
                    '_georankopt_ai_score',
                    'post',
                    'publish'
                )
            );

            $stats = [
                'total_posts' => intval($total_posts),
                'analyzed' => intval($analyzed),
                'not_analyzed' => intval($total_posts - $analyzed),
                'avg_score' => round(floatval($avg_score), 1),
                'excellent' => intval($excellent),
                'good' => intval($good),
                'needs_improvement' => intval($needs_improvement),
                'recent_posts' => $recent_posts
            ];

            // Cachear por 1 hora
            set_transient('georankopt_dashboard_stats', $stats, HOUR_IN_SECONDS);
        }

        return new \WP_REST_Response($stats, 200);
    }

    /**
     * Callback: Salvar configurações
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function save_settings($request) {
        $settings = $request->get_param('settings');

        if (!is_array($settings)) {
            return new \WP_REST_Response(
                ['message' => __('Invalid Settings', 'geo-rank-optimizer')],
                400
            );
        }

        // Sanitizar configurações
        $settings = GeoIaWpSanitizer::sanitize_array($settings);

        // Salvar opções
        update_option('georankopt_settings', $settings);

        // Limpar cache
        delete_transient('georankopt_dashboard_stats');

        return new \WP_REST_Response([
            'message' => __('Settings saved successfully', 'geo-rank-optimizer'),
            'settings' => $settings
        ], 200);
    }

    /**
     * Callback: Obter configurações
     *
     * @param \WP_REST_Request $request
     * @return \WP_REST_Response
     */
    public function get_settings($request) {
        $settings = get_option('georankopt_settings', []);

        return new \WP_REST_Response($settings, 200);
    }

    /**
     * Verificar permissão
     *
     * @return bool
     */
    public function check_permission() {
        return current_user_can('edit_posts');
    }

    /**
     * Verificar permissão de admin
     *
     * @return bool
     */
    public function check_admin_permission() {
        return current_user_can('manage_options');
    }
}
