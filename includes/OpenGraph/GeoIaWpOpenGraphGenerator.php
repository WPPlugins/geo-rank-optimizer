<?php
/**
 * Open Graph Meta Tags Generator
 *
 * Generates Open Graph meta tags for posts and pages
 * to improve social sharing and AI engine visibility.
 *
 * @package GeoOptimizer
 * @subpackage OpenGraph
 * @author Alex Barbosa
 * @license GPLv2 or later
 */

namespace GeoRankOpt\OpenGraph;

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Class responsible for generating Open Graph meta tags
 */
class GeoIaWpOpenGraphGenerator {

    /**
     * Singleton instance
     *
     * @var self
     */
    private static $instance;

    /**
     * Get singleton instance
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
     * Private constructor
     */
    private function __construct() {
        $this->init();
    }

    /**
     * Initialize hooks
     */
    private function init() {
        // Only render on frontend
        if (!is_admin()) {
            add_action('wp_head', [$this, 'render_open_graph_tags'], 5);
        }
    }

    /**
     * Render Open Graph meta tags in the <head>
     */
    public function render_open_graph_tags() {
        // Check if Open Graph is enabled
        $og_enabled = get_option('georankopt_enable_open_graph', 1);
        if (empty($og_enabled)) {
            return;
        }

        // Only on singular posts/pages
        if (!is_singular(['post', 'page'])) {
            return;
        }

        global $post;
        if (!$post) {
            return;
        }

        $og_tags = $this->build_open_graph_tags($post);

        if (empty($og_tags)) {
            return;
        }

        echo "\n<!-- GEO Rank Optimizer - Open Graph Tags -->\n";
        foreach ($og_tags as $property => $content) {
            if (!empty($content)) {
                printf(
                    '<meta property="%s" content="%s" />' . "\n",
                    esc_attr($property),
                    esc_attr($content)
                );
            }
        }
        echo "<!-- /GEO Rank Optimizer - Open Graph Tags -->\n\n";
    }

    /**
     * Build Open Graph tags array for a post
     *
     * @param \WP_Post $post
     * @return array
     */
    public function build_open_graph_tags($post) {
        $tags = [];

        // og:title
        $tags['og:title'] = $this->get_og_title($post);

        // og:description
        $tags['og:description'] = $this->get_og_description($post);

        // og:image
        $tags['og:image'] = $this->get_og_image($post);

        // og:url
        $tags['og:url'] = get_permalink($post->ID);

        // og:type
        $tags['og:type'] = ($post->post_type === 'page') ? 'website' : 'article';

        // og:site_name
        $tags['og:site_name'] = get_bloginfo('name');

        // og:locale
        $tags['og:locale'] = get_locale();

        // og:logo (site icon)
        $site_icon = get_site_icon_url(512);
        if ($site_icon) {
            $tags['og:logo'] = $site_icon;
        }

        // Article-specific tags
        if ($post->post_type === 'post') {
            $tags['article:published_time'] = get_the_date('c', $post);
            $tags['article:modified_time'] = get_the_modified_date('c', $post);
            $tags['article:author'] = get_the_author_meta('display_name', $post->post_author);

            // Categories as article:section
            $categories = get_the_category($post->ID);
            if (!empty($categories)) {
                $tags['article:section'] = $categories[0]->name;
            }

            // Tags as article:tag
            $post_tags = get_the_tags($post->ID);
            if (!empty($post_tags) && !is_wp_error($post_tags)) {
                $tag_names = array_slice(wp_list_pluck($post_tags, 'name'), 0, 5);
                $tags['article:tag'] = implode(', ', $tag_names);
            }
        }

        // Image dimensions if available
        if (!empty($tags['og:image'])) {
            $image_id = get_post_thumbnail_id($post->ID);
            if ($image_id) {
                $image_meta = wp_get_attachment_image_src($image_id, 'full');
                if ($image_meta) {
                    $tags['og:image:width'] = $image_meta[1];
                    $tags['og:image:height'] = $image_meta[2];
                }
            }
        }

        return $tags;
    }

    /**
     * Get Open Graph title
     *
     * @param \WP_Post $post
     * @return string
     */
    private function get_og_title($post) {
        // Check for custom OG title
        $custom_title = get_post_meta($post->ID, '_geo_optimizer_og_title', true);
        if (!empty($custom_title)) {
            return $custom_title;
        }

        // Check Yoast SEO OG title
        $yoast_title = get_post_meta($post->ID, '_yoast_wpseo_opengraph-title', true);
        if (!empty($yoast_title)) {
            return $yoast_title;
        }

        // Check RankMath OG title
        $rankmath_title = get_post_meta($post->ID, 'rank_math_facebook_title', true);
        if (!empty($rankmath_title)) {
            return $rankmath_title;
        }

        // Fallback to post title
        return get_the_title($post->ID);
    }

    /**
     * Get Open Graph description
     *
     * @param \WP_Post $post
     * @return string
     */
    private function get_og_description($post) {
        // Check for custom OG description
        $custom_desc = get_post_meta($post->ID, '_geo_optimizer_og_description', true);
        if (!empty($custom_desc)) {
            return $custom_desc;
        }

        // Check Yoast SEO OG description
        $yoast_desc = get_post_meta($post->ID, '_yoast_wpseo_opengraph-description', true);
        if (!empty($yoast_desc)) {
            return $yoast_desc;
        }

        // Check RankMath OG description
        $rankmath_desc = get_post_meta($post->ID, 'rank_math_facebook_description', true);
        if (!empty($rankmath_desc)) {
            return $rankmath_desc;
        }

        // Fallback to excerpt or content
        if (!empty($post->post_excerpt)) {
            return wp_trim_words($post->post_excerpt, 30);
        }

        $content = wp_strip_all_tags($post->post_content);
        return wp_trim_words($content, 30);
    }

    /**
     * Get Open Graph image
     *
     * @param \WP_Post $post
     * @return string
     */
    private function get_og_image($post) {
        // Check for custom OG image
        $custom_image = get_post_meta($post->ID, '_geo_optimizer_og_image', true);
        if (!empty($custom_image)) {
            return $custom_image;
        }

        // Check Yoast SEO OG image
        $yoast_image = get_post_meta($post->ID, '_yoast_wpseo_opengraph-image', true);
        if (!empty($yoast_image)) {
            return $yoast_image;
        }

        // Check RankMath OG image
        $rankmath_image = get_post_meta($post->ID, 'rank_math_facebook_image', true);
        if (!empty($rankmath_image)) {
            return $rankmath_image;
        }

        // Fallback to featured image
        if (has_post_thumbnail($post->ID)) {
            $image = wp_get_attachment_image_src(get_post_thumbnail_id($post->ID), 'full');
            if ($image) {
                return $image[0];
            }
        }

        // Fallback to site icon
        $site_icon = get_site_icon_url(512);
        if ($site_icon) {
            return $site_icon;
        }

        return '';
    }

    /**
     * Check if another plugin is already generating OG tags
     *
     * @return bool
     */
    public function has_conflicting_og_plugin() {
        // Check for Yoast SEO
        if (defined('WPSEO_VERSION')) {
            $yoast_social = get_option('wpseo_social', []);
            if (!empty($yoast_social['opengraph'])) {
                return true;
            }
        }

        // Check for RankMath
        if (class_exists('RankMath')) {
            return true;
        }

        // Check for All in One SEO
        if (defined('AIOSEO_VERSION')) {
            return true;
        }

        return false;
    }

    /**
     * Generate OG tags for a specific post (used in admin preview)
     *
     * @param int $post_id
     * @return array
     */
    public function get_og_preview($post_id) {
        $post = get_post($post_id);
        if (!$post) {
            return [];
        }

        return $this->build_open_graph_tags($post);
    }
}
