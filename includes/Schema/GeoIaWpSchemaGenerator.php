<?php
/**
 * Classe para geração de Schema Markup (JSON-LD)
 *
 * @package GeoIaWp
 * @subpackage Schema
 * @author Alex Barbosa
 */

namespace GeoRankOpt\Schema;

if ( ! defined( 'ABSPATH' ) ) exit;

use GeoRankOpt\Helpers\GeoIaWpHelpers;

/**
 * Classe para gerar Schema Markup em formato JSON-LD
 */
class GeoIaWpSchemaGenerator {

    /**
     * Instância singleton
     *
     * @var self
     */
    private static $instance;

    /**
     * Obter instância singleton
     *
     * @return self
     */
    public static function get_instance() {
        if (!isset(self::$instance)) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Construtor privado
     */
    private function __construct() {
        // Injetar Organization schema na home
        add_action( 'wp_head', [ $this, 'output_organization_schema' ], 7 );
    }

    /**
     * Renderizar schema JSON-LD no <head>
     */
    public function output_schema_in_head(): void {
        if ( ! is_singular( [ 'post', 'page' ] ) ) return;

        $schema_enabled = get_option( 'georankopt_enable_schema_markup', 1 );
        if ( empty( $schema_enabled ) ) return;

        $post_id = get_queried_object_id();
        $json    = get_post_meta( $post_id, '_georankopt_schema_json', true );

        if ( empty( $json ) ) {
            // Gerar na primeira visita se ainda não foi gerado
            $post = get_post( $post_id );
            if ( $post && in_array( $post->post_type, [ 'post', 'page' ], true ) ) {
                $this->generate_basic_schema( $post_id );
                $json = get_post_meta( $post_id, '_georankopt_schema_json', true );
            }
        }

        if ( ! empty( $json ) ) {
            echo "\n<!-- GEO Rank Optimizer — Schema Markup -->\n";
            echo '<script type="application/ld+json">' . "\n";
            echo wp_json_encode( json_decode( $json, true ) ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD structured data, freshly re-encoded via wp_json_encode at output (late escaping)
            echo '</script>' . "\n";
        }
    }

    /**
     * Gerar schema básico ao publicar post
     *
     * @param int $post_id
     * @return void
     */
    public function generate_basic_schema($post_id) {
        $post = get_post($post_id);

        if (!$post || !in_array($post->post_type, ['post', 'page'], true)) {
            return;
        }

        // Verificar se está habilitado
        $schema_enabled = get_option('georankopt_enable_schema_markup', 1);
        if (empty($schema_enabled)) {
            return;
        }

        $schema = $this->build_article_schema($post);
        update_post_meta($post_id, '_georankopt_schema_basic', $schema);
        $this->insert_schema_in_head($post_id, $schema);
    }

    /**
     * Gerar schema otimizado ao analisar post
     *
     * @param int $post_id
     * @param array $analysis
     * @return void
     */
    public function generate_optimized_schema($post_id, $analysis) {
        $post = get_post($post_id);

        if (!$post || !in_array($post->post_type, ['post', 'page'], true)) {
            return;
        }

        // Verificar se está habilitado
        $schema_enabled = get_option('georankopt_enable_schema_markup', 1);
        if (empty($schema_enabled)) {
            return;
        }

        $schemas = [];

        // Adicionar schema Article
        $schemas[] = $this->build_article_schema($post);

        // Detectar e adicionar schema FAQPage
        if ($this->has_faq_content($post->post_content)) {
            $faq_schema = $this->build_faq_schema($post);
            if ($faq_schema) {
                $schemas[] = $faq_schema;
            }
        }

        // Detectar e adicionar schema HowTo
        if ($this->has_howto_content($post->post_content)) {
            $howto_schema = $this->build_howto_schema($post);
            if ($howto_schema) {
                $schemas[] = $howto_schema;
            }
        }

        // Salvar schema otimizado
        $combined_schema = [
            '@context' => 'https://schema.org',
            '@graph' => $schemas
        ];

        update_post_meta($post_id, '_georankopt_schema_optimized', $combined_schema);
        $this->insert_schema_in_head($post_id, $combined_schema);
    }

    /**
     * Construir schema Article
     *
     * @param \WP_Post $post
     * @return array
     */
    private function build_article_schema($post) {
        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->post_title,
            'description' => $this->get_excerpt($post),
            'datePublished' => $post->post_date_gmt,
            'dateModified' => $post->post_modified_gmt,
            'url' => get_permalink($post->ID),
            'author' => [
                '@type' => 'Person',
                'name' => get_the_author_meta('display_name', $post->post_author),
                'url' => get_author_posts_url($post->post_author)
            ]
        ];

        // Adicionar imagem em destaque
        if (has_post_thumbnail($post->ID)) {
            $image_id = get_post_thumbnail_id($post->ID);
            $image_url = wp_get_attachment_image_src($image_id, 'full')[0];
            $schema['image'] = [
                '@type' => 'ImageObject',
                'url' => $image_url,
                'width' => 1200,
                'height' => 630
            ];
        }

        // Adicionar organização
        $schema['publisher'] = [
            '@type' => 'Organization',
            'name' => get_bloginfo('name'),
            'logo' => [
                '@type' => 'ImageObject',
                'url' => get_site_icon_url(),
                'width' => 60,
                'height' => 60
            ]
        ];

        return $schema;
    }

    /**
     * Construir schema FAQPage
     *
     * @param \WP_Post $post
     * @return array|null
     */
    private function build_faq_schema($post) {
        $faqs = $this->extract_faqs($post->post_content);

        if (empty($faqs)) {
            return null;
        }

        $faq_items = [];
        foreach ($faqs as $faq) {
            $faq_items[] = [
                '@type' => 'Question',
                'name' => $faq['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $faq['answer']
                ]
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faq_items
        ];
    }

    /**
     * Construir schema HowTo
     *
     * @param \WP_Post $post
     * @return array|null
     */
    private function build_howto_schema($post) {
        $steps = $this->extract_howto_steps($post->post_content);

        if (empty($steps)) {
            return null;
        }

        $step_items = [];
        foreach ($steps as $index => $step) {
            $step_items[] = [
                '@type' => 'HowToStep',
                'position' => $index + 1,
                'name' => $step['title'],
                'text' => $step['description']
            ];
        }

        return [
            '@context' => 'https://schema.org',
            '@type' => 'HowTo',
            'name' => $post->post_title,
            'description' => $this->get_excerpt($post),
            'step' => $step_items
        ];
    }

    /**
     * Extrair FAQs do conteúdo
     *
     * @param string $content
     * @return array
     */
    private function extract_faqs($content) {
        $faqs = [];
        
        // Padrão 1: <h2>Pergunta?</h2> seguido de parágrafo
        preg_match_all('#<h2[^>]*>([^<]*\?[^<]*)<\/h2>\s*<p[^>]*>([^<]+(?:<[^>]*>[^<]*)*)<\/p>#i', $content, $matches);
        
        if (!empty($matches[1])) {
            for ($i = 0; $i < count($matches[1]); $i++) {
                $faqs[] = [
                    'question' => wp_strip_all_tags($matches[1][$i]),
                    'answer' => wp_strip_all_tags($matches[2][$i])
                ];
            }
        }

        // Padrão 2: <h3>Pergunta?</h3> seguido de parágrafo
        preg_match_all('#<h3[^>]*>([^<]*\?[^<]*)<\/h3>\s*<p[^>]*>([^<]+(?:<[^>]*>[^<]*)*)<\/p>#i', $content, $matches);
        
        if (!empty($matches[1])) {
            for ($i = 0; $i < count($matches[1]); $i++) {
                $faqs[] = [
                    'question' => wp_strip_all_tags($matches[1][$i]),
                    'answer' => wp_strip_all_tags($matches[2][$i])
                ];
            }
        }

        // Padrão 3: <strong>Pergunta?</strong> seguido de texto
        preg_match_all('#<strong>([^<]*\?[^<]*)<\/strong>\s*<br\s*\/?>\s*([^<]+)#i', $content, $matches);
        
        if (!empty($matches[1])) {
            for ($i = 0; $i < count($matches[1]); $i++) {
                $faqs[] = [
                    'question' => wp_strip_all_tags($matches[1][$i]),
                    'answer' => wp_strip_all_tags($matches[2][$i])
                ];
            }
        }

        return array_slice($faqs, 0, 10); // Máximo 10 FAQs
    }

    /**
     * Extrair passos de HowTo
     *
     * @param string $content
     * @return array
     */
    private function extract_howto_steps($content) {
        $steps = [];

        // Procurar por padrões como "1.", "2.", "3." seguidos de títulos
        preg_match_all('#<h[2-4][^>]*>(?:\d+\.?\s+)?([^<]+)<\/h[2-4]>\s*<p[^>]*>([^<]+(?:<[^>]*>[^<]*)*)<\/p>#i', $content, $matches);

        if (!empty($matches[1])) {
            for ($i = 0; $i < count($matches[1]); $i++) {
                $steps[] = [
                    'title' => wp_strip_all_tags($matches[1][$i]),
                    'description' => wp_strip_all_tags($matches[2][$i])
                ];
            }
        }

        return array_slice($steps, 0, 20); // Máximo 20 passos
    }

    /**
     * Verificar se conteúdo tem FAQ
     *
     * @param string $content
     * @return bool
     */
    private function has_faq_content($content) {
        // Verificar presença de interrogações em headings
        return preg_match('#<h[2-4][^>]*>[^<]*\?[^<]*<\/h[2-4]>#i', $content) ||
               preg_match('#<strong>[^<]*\?[^<]*<\/strong>#i', $content);
    }

    /**
     * Verificar se conteúdo tem HowTo
     *
     * @param string $content
     * @return bool
     */
    private function has_howto_content($content) {
        // Critério 1: headings numerados (ex: <h2>1. Instalar</h2> ou <h2>Passo 1:</h2>)
        // O numero precisa estar DENTRO do heading, nao apenas no corpo do texto
        $has_numbered_headings = preg_match(
            '#<h[2-4][^>]*>\s*(?:\d+[.)\-:]|passo\s+\d+|etapa\s+\d+|step\s+\d+|schritt\s+\d+|étape\s+\d+|paso\s+\d+)[^<]*</h[2-4]>#i',
            $content
        );

        if (!$has_numbered_headings) {
            return false;
        }

        // Critério 2: palavra-chave de tutorial deve aparecer no titulo (h1/h2) ou na URL,
        // nao apenas em qualquer paragrafo (evita falso positivo com "como" generico)
        $keywords = [
            // PT
            'passo a passo', 'como fazer', 'como instalar', 'como configurar', 'como criar', 'guia',
            // EN
            'how to', 'guide', 'step by step',
            // DE
            'anleitung', 'schritt für schritt', 'wie man', 'leitfaden',
            // FR
            'étape par étape', 'comment faire', 'tutoriel',
            // ES
            'paso a paso', 'cómo hacer', 'guía',
        ];
        $headings = '';
        preg_match_all('#<h[1-3][^>]*>([^<]+)</h[1-3]>#i', $content, $heading_matches);
        if (!empty($heading_matches[1])) {
            $headings = strtolower(implode(' ', $heading_matches[1]));
        }

        foreach ($keywords as $keyword) {
            if (strpos($headings, $keyword) !== false) {
                return true;
            }
        }

        // Critério 3: minimo de 3 headings numerados consecutivos (estrutura real de tutorial)
        $count = preg_match_all(
            '#<h[2-4][^>]*>\s*(?:\d+[.)\-:]|passo\s+\d+|etapa\s+\d+|step\s+\d+|schritt\s+\d+|étape\s+\d+|paso\s+\d+)[^<]*</h[2-4]>#i',
            $content,
            $m
        );
        return $count >= 3;
    }

    /**
     * Obter excerpt do post
     *
     * @param \WP_Post $post
     * @return string
     */
    private function get_excerpt($post) {
        if (!empty($post->post_excerpt)) {
            return $post->post_excerpt;
        }

        $content = wp_strip_all_tags($post->post_content);
        return wp_trim_words($content, 30);
    }

    /**
     * Inserir schema no head do post
     *
     * @param int $post_id
     * @param array $schema
     * @return void
     */
    private function insert_schema_in_head($post_id, $schema) {
        // Salvar como meta para ser renderizado no template
        update_post_meta($post_id, '_georankopt_schema_json', wp_json_encode($schema));
    }

    /**
     * Gerar e injetar Schema.org/Organization na home do site.
     * Ajuda IAs a identificar o site como uma entidade reconhecida.
     */
    public function output_organization_schema(): void {
        if ( ! is_front_page() && ! is_home() ) return;

        if ( ! get_option( 'georankopt_enable_schema_organization', 1 ) ) return;

        $name        = get_bloginfo( 'name' );
        $description = get_bloginfo( 'description' );
        $url         = home_url( '/' );

        // Logo: tenta custom logo, fallback para site icon
        $logo_url = '';
        if ( has_custom_logo() ) {
            $logo_id  = get_theme_mod( 'custom_logo' );
            $logo_src = wp_get_attachment_image_src( $logo_id, 'full' );
            if ( $logo_src ) {
                $logo_url = $logo_src[0];
            }
        }
        if ( empty( $logo_url ) ) {
            $site_icon_id = get_option( 'site_icon' );
            if ( $site_icon_id ) {
                $icon_src = wp_get_attachment_image_src( $site_icon_id, 'full' );
                if ( $icon_src ) {
                    $logo_url = $icon_src[0];
                }
            }
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type'    => 'Organization',
            'name'     => $name,
            'url'      => $url,
        ];

        if ( ! empty( $description ) ) {
            $schema['description'] = $description;
        }

        if ( ! empty( $logo_url ) ) {
            $schema['logo'] = [
                '@type' => 'ImageObject',
                'url'   => $logo_url,
            ];
        }

        // Redes sociais: verificar opções salvas pelo usuário
        $social_links = get_option( 'georankopt_social_links', [] );
        if ( ! empty( $social_links ) ) {
            $schema['sameAs'] = array_values( array_filter( $social_links ) );
        }

        echo "\n<!-- GEO Rank Optimizer — Organization Schema -->\n";
        echo '<script type="application/ld+json">' . "\n";
        // Late escaping: encode $schema directly at echo site (no intermediate variable).
        echo wp_json_encode( $schema ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- JSON-LD structured data, freshly encoded via wp_json_encode at output (late escaping)
        echo '</script>' . "\n";
    }
}
