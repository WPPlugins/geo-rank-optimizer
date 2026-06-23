<?php
/**
 * Classe de manipulação de metadados
 *
 * @package GeoIaWp
 * @subpackage Meta
 * @author Alex Barbosa
 */

namespace GeoRankOpt\Meta;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Classe responsável pelo gerenciamento de metadados do plugin
 */
class GeoIaWpMetaHandler {

    /**
     * Instância única da classe
     *
     * @var GeoIaWpMetaHandler
     */
    private static $instance = null;

    /**
     * Obter instância única
     *
     * @return GeoIaWpMetaHandler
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
     * Inicializar
     */
    private function init() {
        // Salvar metadados ao salvar post
        add_action('save_post', [$this, 'save_post_meta'], 10, 2);

        // Registrar campos meta
        add_action('init', [$this, 'register_meta_fields']);
    }

    /**
     * Registrar campos meta
     */
    public function register_meta_fields() {
        // Score de IA
        register_post_meta('post', '_georankopt_ai_score', [
            'type' => 'number',
            'description' => __('AI optimization score', 'geo-rank-optimizer'),
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'absint',
            'auth_callback' => function () {
                return current_user_can('edit_posts');
            }
        ]);

        // Análise completa
        register_post_meta('post', '_georankopt_ai_analysis', [
            'type' => 'object',
            'description' => __('Complete optimization analysis', 'geo-rank-optimizer'),
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function () {
                return current_user_can('edit_posts');
            }
        ]);

        // Recomendações
        register_post_meta('post', '_georankopt_ai_recommendations', [
            'type' => 'object',
            'description' => __('Optimization recommendations', 'geo-rank-optimizer'),
            'single' => true,
            'show_in_rest' => true,
            'auth_callback' => function () {
                return current_user_can('edit_posts');
            }
        ]);

        // Keyword-foco própria do plugin
        register_post_meta('post', '_georankopt_focus_keyword', [
            'type'              => 'string',
            'description'       => __('Focus keyword for GEO analysis', 'geo-rank-optimizer'),
            'single'            => true,
            'show_in_rest'      => true,
            'sanitize_callback' => 'sanitize_text_field',
            'auth_callback'     => function () {
                return current_user_can('edit_posts');
            }
        ]);

        // Última análise
        register_post_meta('post', '_georankopt_ai_last_analysis', [
            'type' => 'string',
            'description' => __('Last analysis date', 'geo-rank-optimizer'),
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field',
            'auth_callback' => function () {
                return current_user_can('edit_posts');
            }
        ]);
    }

    /**
     * Salvar metadados do post
     *
     * @param int $post_id
     * @param \WP_Post $post
     */
    public function save_post_meta($post_id, $post) {
        // Verificar nonce
        if (!isset($_POST['georankopt_metabox_nonce']) || !wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['georankopt_metabox_nonce'] ) ), 'georankopt_metabox_nonce' )) {
            return;
        }

        // Verificar permissão
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Evitar loop infinito
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        // Apenas para posts
        if ($post->post_type !== 'post') {
            return;
        }

        // Salvar keyword-foco
        if (isset($_POST['georankopt_focus_keyword'])) {
            $focus_keyword = sanitize_text_field( wp_unslash( $_POST['georankopt_focus_keyword'] ) );
            if (!empty($focus_keyword)) {
                update_post_meta($post_id, '_georankopt_focus_keyword', $focus_keyword);
            } else {
                delete_post_meta($post_id, '_georankopt_focus_keyword');
            }
        }

        // Limpar cache de transientes
        delete_transient('georankopt_post_' . $post_id . '_score');
        delete_transient('georankopt_dashboard_stats');
    }

    /**
     * Obter score do post
     *
     * @param int $post_id
     * @return int
     */
    public static function get_post_score($post_id) {
        $score = get_post_meta($post_id, '_georankopt_ai_score', true);
        return intval($score) ?: 0;
    }

    /**
     * Obter análise do post
     *
     * @param int $post_id
     * @return array
     */
    public static function get_post_analysis($post_id) {
        $analysis = get_post_meta($post_id, '_georankopt_ai_analysis', true);
        return is_array($analysis) ? $analysis : [];
    }

    /**
     * Obter recomendações do post
     *
     * @param int $post_id
     * @return array
     */
    public static function get_post_recommendations($post_id) {
        $recommendations = get_post_meta($post_id, '_georankopt_ai_recommendations', true);
        return is_array($recommendations) ? $recommendations : [];
    }

    /**
     * Obter última análise do post
     *
     * @param int $post_id
     * @return string
     */
    public static function get_post_last_analysis($post_id) {
        return get_post_meta($post_id, '_georankopt_ai_last_analysis', true) ?: '';
    }

    /**
     * Limpar metadados do post
     *
     * @param int $post_id
     */
    public static function clear_post_data($post_id) {
        delete_post_meta($post_id, '_georankopt_ai_score');
        delete_post_meta($post_id, '_georankopt_ai_analysis');
        delete_post_meta($post_id, '_georankopt_ai_recommendations');
        delete_post_meta($post_id, '_georankopt_ai_last_analysis');
        delete_transient('georankopt_post_' . $post_id . '_score');
    }
}
