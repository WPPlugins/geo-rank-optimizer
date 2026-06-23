<?php
/**
 * Generator for llm-full.txt - Complete site map for LLMs
 *
 * @package GeoOptimizer
 * @subpackage Generators
 * @author Alex Barbosa
 */

namespace GeoRankOpt\Generators;

/**
 * Class responsible for generating the llm-full.txt file
 * Creates a complete and structured map of the most important site content
 */
class GeoOptimizerLlmFullGenerator {

    /**
     * Instance method for compatibility with GeoAutoGenerator.
     *
     * @return bool
     */
    public function generate(): bool {
        $result = self::generate_llm_full();
        return is_array( $result ) && ! empty( $result['success'] );
    }

    /**
     * Generate llm-full.txt file
     *
     * @return array|\WP_Error
     */
    public static function generate_llm_full() {
        $content = self::build_llm_full_content();
        
        if (empty($content)) {
            return new \WP_Error('empty_content', __('No content available to generate llm-full.txt', 'geo-rank-optimizer'));
        }

        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }
        WP_Filesystem();
        global $wp_filesystem;

        // Use WordPress root (ABSPATH)
        $file_path = \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'llm-full.txt';

        // Check if root directory is writable
        if ( ! $wp_filesystem->is_writable( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() ) ) {
            return new \WP_Error( 'not_writable', __( 'WordPress root directory is not writable. Check permissions.', 'geo-rank-optimizer' ) );
        }

        // Write file using WP_Filesystem
        $result = $wp_filesystem->put_contents( $file_path, $content, FS_CHMOD_FILE );

        if ( $result === false ) {
            return new \WP_Error( 'write_failed', __( 'Failed to write llm-full.txt file. Check file permissions.', 'geo-rank-optimizer' ) );
        }

        // Get site URL
        $site_url = trailingslashit(home_url());
        
        return [
            'success' => true,
            'file' => $file_path,
            'url' => $site_url . 'llm-full.txt',
            'size' => filesize($file_path),
            'message' => __('llm-full.txt file generated successfully!', 'geo-rank-optimizer')
        ];
    }

    /**
     * Build content for llm-full.txt
     *
     * @return string
     */
    private static function build_llm_full_content() {
        $content = '';

        $content .= self::get_header_section();
        $content .= self::get_site_info_section();
        $content .= self::get_featured_posts_section();
        $content .= self::get_categories_section();
        $content .= self::get_important_pages_section();
        $content .= self::get_all_posts_section();
        $content .= self::get_resources_section();
        $content .= self::get_footer_section();

        return $content;
    }

    /**
     * Header section
     */
    private static function get_header_section() {
        $site_name = get_bloginfo( 'name' );
        $site_desc = get_bloginfo( 'description' );
        $site_url  = home_url();
        $language  = get_bloginfo( 'language' );

        $header  = "# {$site_name}\n\n";
        if ( $site_desc ) {
            $header .= "> {$site_desc}\n\n";
        }
        $header .= "URL: {$site_url}\n";
        $header .= "Language: {$language}\n";
        $header .= "Generated: " . current_time( 'Y-m-d H:i' ) . "\n\n";

        return $header;
    }

    /**
     * Site information section
     */
    private static function get_site_info_section() {
        $section = "## About This Site\n\n";

        $posts_count = wp_count_posts( 'post' );
        $pages_count = wp_count_posts( 'page' );
        $categories  = get_categories( [ 'hide_empty' => true ] );

        $section .= "Published posts: {$posts_count->publish}\n";
        $section .= "Published pages: {$pages_count->publish}\n";
        $section .= "Categories: " . count( $categories ) . "\n";

        // Social links for entity recognition
        $social_links = get_option( 'georankopt_social_links', [] );
        if ( ! empty( $social_links ) ) {
            $section .= "Official profiles:\n";
            foreach ( $social_links as $url ) {
                if ( ! empty( $url ) ) {
                    $section .= "  - {$url}\n";
                }
            }
        }
        $section .= "\n";

        return $section;
    }

    /**
     * Featured posts section (highest GEO Score)
     */
    private static function get_featured_posts_section() {
        $section = "## Featured Content (Highest Quality)\n\n";

        $args = [
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => 10,
            'meta_key'       => '_georankopt_ai_score', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- required for meta_value_num ordering
            'orderby'        => 'meta_value_num',
            'order'          => 'DESC',
            'meta_query'     => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- required to filter posts with a GEO score
                [
                    'key'     => '_georankopt_ai_score',
                    'value'   => '0',
                    'compare' => '>',
                    'type'    => 'NUMERIC',
                ],
            ],
        ];

        $query = new \WP_Query( $args );

        if ( $query->have_posts() ) {
            while ( $query->have_posts() ) {
                $query->the_post();
                $score   = get_post_meta( get_the_ID(), '_georankopt_ai_score', true );
                $url     = get_permalink();
                $excerpt = get_the_excerpt();
                if ( ! $excerpt ) {
                    $excerpt = wp_trim_words( wp_strip_all_tags( get_the_content() ), 30 );
                }
                $section .= "### [{$query->post->post_title}]({$url})\n";
                $section .= "Quality score: {$score}/100 | Published: " . get_the_date( 'Y-m-d' ) . "\n";
                if ( $excerpt ) {
                    $section .= "{$excerpt}\n";
                }
                $section .= "\n";
            }
            wp_reset_postdata();
        } else {
            // If no scored posts, show most recent
            $recent = get_posts( [
                'post_type'      => 'post',
                'post_status'    => 'publish',
                'posts_per_page' => 5,
                'orderby'        => 'date',
                'order'          => 'DESC',
            ] );
            foreach ( $recent as $post ) {
                $url     = get_permalink( $post->ID );
                $excerpt = $post->post_excerpt
                    ? wp_trim_words( $post->post_excerpt, 30 )
                    : wp_trim_words( wp_strip_all_tags( $post->post_content ), 30 );
                $section .= "### [{$post->post_title}]({$url})\n";
                $section .= "Published: " . gmdate( 'Y-m-d', strtotime( $post->post_date ) ) . "\n";
                if ( $excerpt ) {
                    $section .= "{$excerpt}\n";
                }
                $section .= "\n";
            }
        }

        return $section;
    }

    /**
     * Categories section with top posts per category
     */
    private static function get_categories_section() {
        $section = "## Topics & Categories\n\n";

        $categories = get_categories( [
            'hide_empty' => true,
            'number'     => 20,
            'orderby'    => 'count',
            'order'      => 'DESC',
        ] );

        foreach ( $categories as $category ) {
            $cat_url = get_category_link( $category->term_id );
            $section .= "### {$category->name} ({$category->count} posts)\n";
            $section .= "URL: {$cat_url}\n";
            if ( $category->description ) {
                $section .= "{$category->description}\n";
            }

            $posts = get_posts( [
                'category'       => $category->term_id,
                'posts_per_page' => 5,
                'orderby'        => 'date',
                'order'          => 'DESC',
            ] );

            foreach ( $posts as $post ) {
                $url = get_permalink( $post->ID );
                $section .= "- [{$post->post_title}]({$url})\n";
            }
            $section .= "\n";
        }

        return $section;
    }

    /**
     * Important pages section — detects real published pages
     */
    private static function get_important_pages_section() {
        $section = "## Important Pages\n\n";

        $pages = get_pages( [
            'post_status' => 'publish',
            'sort_column' => 'menu_order,post_title',
            'number'      => 30,
        ] );

        foreach ( $pages as $page ) {
            $url     = get_permalink( $page->ID );
            $excerpt = $page->post_excerpt
                ? wp_trim_words( $page->post_excerpt, 20 )
                : wp_trim_words( wp_strip_all_tags( $page->post_content ), 20 );
            $section .= "- [{$page->post_title}]({$url})";
            if ( $excerpt ) {
                $section .= ": {$excerpt}";
            }
            $section .= "\n";
        }
        $section .= "\n";

        return $section;
    }

    /**
     * All published posts with summaries
     */
    private static function get_all_posts_section() {
        $section = "## All Published Posts\n\n";

        $posts = get_posts( [
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ] );

        foreach ( $posts as $post ) {
            $url      = get_permalink( $post->ID );
            $excerpt  = $post->post_excerpt
                ? wp_trim_words( $post->post_excerpt, 25 )
                : wp_trim_words( wp_strip_all_tags( $post->post_content ), 25 );
            $pub_date = gmdate( 'Y-m-d', strtotime( $post->post_date ) );

            // Categories
            $cats     = get_the_category( $post->ID );
            $cat_list = ! empty( $cats ) ? implode( ', ', wp_list_pluck( $cats, 'name' ) ) : '';

            $section .= "- [{$post->post_title}]({$url}) — {$pub_date}";
            if ( $cat_list ) {
                $section .= " [{$cat_list}]";
            }
            $section .= "\n";
            if ( $excerpt ) {
                $section .= "  {$excerpt}\n";
            }
        }
        $section .= "\n";

        return $section;
    }

    /**
     * Resources section — real URLs only
     */
    private static function get_resources_section() {
        $section = "## Resources\n\n";

        $section .= "- [Home](" . home_url() . ")\n";
        $section .= "- [RSS Feed](" . get_bloginfo( 'rss2_url' ) . ")\n";
        $section .= "- [Sitemap](" . home_url( '/sitemap.xml' ) . ")\n";

        if ( file_exists( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'llms.txt' ) ) {
            $section .= "- [llms.txt](" . home_url( '/llms.txt' ) . ")\n";
        }
        if ( file_exists( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'ai.txt' ) ) {
            $section .= "- [ai.txt](" . home_url( '/ai.txt' ) . ")\n";
        }
        $section .= "\n";

        return $section;
    }

    /**
     * Footer section
     */
    private static function get_footer_section() {
        return "---\nGenerated by GEO Rank Optimizer on " . current_time( 'Y-m-d H:i' ) . "\n";
    }
}
