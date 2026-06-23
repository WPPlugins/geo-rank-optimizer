<?php
/**
 * Class to generate llms.txt and ai.txt files
 *
 * @package GeoOptimizer
 * @subpackage Generators
 * @author Alex Barbosa
 */

namespace GeoRankOpt\Generators;

/**
 * Class responsible for generating files for AI
 */
class GeoIaWpFileGenerator {

    /**
     * Singleton instance of the class
     *
     * @var GeoIaWpFileGenerator
     */
    private static $instance = null;

    /**
     * Get singleton instance
     *
     * @return GeoIaWpFileGenerator
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        // No initialization needed
    }

    /**
     * Generate llms.txt file
     *
     * @return bool
     */
    public function generate_llms_txt() {
        $home_url         = home_url();
        $site_name        = get_bloginfo( 'name' );
        $site_description = get_bloginfo( 'description' );
        $language         = get_bloginfo( 'language' );
        $date             = current_time( 'Y-m-d' );

        $content  = "# {$site_name}\n\n";
        if ( $site_description ) {
            $content .= "> {$site_description}\n\n";
        }
        $content .= "URL: {$home_url}\n";
        $content .= "Language: {$language}\n";
        $content .= "Updated: {$date}\n\n";

        // About section — entity identity
        $content .= "## About\n\n";
        $content .= "{$site_name} — {$site_description}\n\n";

        // Social links (sameAs) for entity recognition
        $social_links = get_option( 'georankopt_social_links', [] );
        if ( ! empty( $social_links ) ) {
            $content .= "Official profiles:\n";
            foreach ( $social_links as $url ) {
                if ( ! empty( $url ) ) {
                    $content .= "- {$url}\n";
                }
            }
            $content .= "\n";
        }

        // Important pages
        $pages = get_pages( [
            'post_status'  => 'publish',
            'sort_column'  => 'menu_order,post_title',
            'number'       => 20,
        ] );
        if ( ! empty( $pages ) ) {
            $content .= "## Pages\n\n";
            foreach ( $pages as $page ) {
                $url     = get_permalink( $page->ID );
                $excerpt = $page->post_excerpt
                    ? wp_trim_words( $page->post_excerpt, 15 )
                    : wp_trim_words( wp_strip_all_tags( $page->post_content ), 15 );
                $content .= "- [{$page->post_title}]({$url})";
                if ( $excerpt ) {
                    $content .= ": {$excerpt}";
                }
                $content .= "\n";
            }
            $content .= "\n";
        }

        // Categories
        $categories = get_categories( [ 'hide_empty' => true, 'number' => 20 ] );
        if ( ! empty( $categories ) ) {
            $content .= "## Topics\n\n";
            foreach ( $categories as $cat ) {
                $cat_url = get_category_link( $cat->term_id );
                $content .= "- [{$cat->name}]({$cat_url}) ({$cat->count} posts)";
                if ( $cat->description ) {
                    $content .= ": {$cat->description}";
                }
                $content .= "\n";
            }
            $content .= "\n";
        }

        // Published posts with excerpts
        $posts = get_posts( [
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        ] );

        if ( ! empty( $posts ) ) {
            $content .= "## Posts\n\n";
            foreach ( $posts as $post ) {
                $url     = get_permalink( $post->ID );
                $excerpt = $post->post_excerpt
                    ? wp_trim_words( $post->post_excerpt, 20 )
                    : wp_trim_words( wp_strip_all_tags( $post->post_content ), 20 );
                $content .= "- [{$post->post_title}]({$url})";
                if ( $excerpt ) {
                    $content .= ": {$excerpt}";
                }
                $content .= "\n";
            }
            $content .= "\n";
        }

        // Resources
        $content .= "## Resources\n\n";
        $content .= "- [RSS Feed](" . get_bloginfo( 'rss2_url' ) . ")\n";
        $content .= "- [Sitemap](" . home_url( '/sitemap.xml' ) . ")\n";
        if ( file_exists( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'llm-full.txt' ) ) {
            $content .= "- [Full content for LLMs](" . home_url( '/llm-full.txt' ) . ")\n";
        }
        if ( file_exists( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'ai.txt' ) ) {
            $content .= "- [AI information](" . home_url( '/ai.txt' ) . ")\n";
        }
        $content .= "\n";

        return $this->write_file( 'llms.txt', $content );
    }

    /**
     * Generate ai.txt file
     *
     * @return bool
     */
    public function generate_ai_txt() {
        $home_url         = home_url();
        $site_name        = get_bloginfo( 'name' );
        $site_description = get_bloginfo( 'description' );
        $language         = get_bloginfo( 'language' );
        $date             = current_time( 'Y-m-d' );

        $content  = "# ai.txt — Structured Site Information for AI Models\n\n";

        // Identity
        $content .= "## Site Identity\n\n";
        $content .= "Name: {$site_name}\n";
        $content .= "URL: {$home_url}\n";
        if ( $site_description ) {
            $content .= "Description: {$site_description}\n";
        }
        $content .= "Language: {$language}\n";
        $content .= "Updated: {$date}\n";

        // Social / sameAs
        $social_links = get_option( 'georankopt_social_links', [] );
        if ( ! empty( $social_links ) ) {
            $content .= "Profiles:\n";
            foreach ( $social_links as $url ) {
                if ( ! empty( $url ) ) {
                    $content .= "  - {$url}\n";
                }
            }
        }
        $content .= "\n";

        // Content statistics
        $posts_count = wp_count_posts( 'post' );
        $pages_count = wp_count_posts( 'page' );
        $categories  = get_categories( [ 'hide_empty' => true ] );

        $content .= "## Content Overview\n\n";
        $content .= "Published posts: {$posts_count->publish}\n";
        $content .= "Published pages: {$pages_count->publish}\n";
        $content .= "Categories: " . count( $categories ) . "\n\n";

        // Topics / categories with descriptions
        if ( ! empty( $categories ) ) {
            $content .= "## Topics Covered\n\n";
            foreach ( $categories as $cat ) {
                $content .= "- {$cat->name} ({$cat->count} posts)";
                if ( $cat->description ) {
                    $content .= " — {$cat->description}";
                }
                $content .= "\n";
            }
            $content .= "\n";
        }

        // Indexing preferences
        $content .= "## AI Indexing Preferences\n\n";
        $content .= "Crawling: Allowed\n";
        $content .= "Summarization: Allowed\n";
        $content .= "Citation: Encouraged with link to source\n";
        $content .= "Training: See robots.txt for specific bot rules\n\n";

        // Available structured data
        $content .= "## Structured Data Available\n\n";

        $schema_posts = (int) get_option( 'georankopt_enable_schema_markup', 1 );
        $schema_org   = (int) get_option( 'georankopt_enable_schema_organization', 1 );
        $schema_woo   = (int) get_option( 'georankopt_woo_enable_schema_markup', 1 );
        $og_enabled   = (int) get_option( 'georankopt_enable_open_graph', 1 );

        if ( $schema_posts ) {
            $content .= "- Schema.org/BlogPosting on all posts (JSON-LD)\n";
            $content .= "- Schema.org/FAQPage when FAQ content is detected\n";
            $content .= "- Schema.org/HowTo when tutorial content is detected\n";
        }
        if ( $schema_org ) {
            $content .= "- Schema.org/Organization on homepage\n";
        }
        if ( $schema_woo && function_exists( 'wc_get_product' ) ) {
            $content .= "- Schema.org/Product on all WooCommerce products\n";
        }
        if ( $og_enabled ) {
            $content .= "- Open Graph meta tags on all posts and pages\n";
        }
        $content .= "\n";

        // LLM files available
        $content .= "## LLM Files\n\n";
        if ( file_exists( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'llms.txt' ) ) {
            $content .= "- llms.txt: " . home_url( '/llms.txt' ) . " (site overview and post index)\n";
        }
        if ( file_exists( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'llm-full.txt' ) ) {
            $content .= "- llm-full.txt: " . home_url( '/llm-full.txt' ) . " (complete content map)\n";
        }
        if ( file_exists( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'llms-shop.txt' ) ) {
            $content .= "- llms-shop.txt: " . home_url( '/llms-shop.txt' ) . " (product catalog for AI commerce)\n";
        }
        $content .= "- robots.txt: " . home_url( '/robots.txt' ) . "\n";
        $content .= "- sitemap.xml: " . home_url( '/sitemap.xml' ) . "\n";
        $content .= "\n";

        // Top posts by score
        $top_posts = get_posts( [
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
        ] );

        if ( ! empty( $top_posts ) ) {
            $content .= "## Recommended Content (Highest Quality)\n\n";
            foreach ( $top_posts as $post ) {
                $url     = get_permalink( $post->ID );
                $score   = get_post_meta( $post->ID, '_georankopt_ai_score', true );
                $excerpt = $post->post_excerpt
                    ? wp_trim_words( $post->post_excerpt, 20 )
                    : wp_trim_words( wp_strip_all_tags( $post->post_content ), 20 );
                $pub_date = gmdate( 'Y-m-d', strtotime( $post->post_date ) );
                $content .= "- {$post->post_title} (quality: {$score}/100, published: {$pub_date})\n";
                $content .= "  URL: {$url}\n";
                if ( $excerpt ) {
                    $content .= "  Summary: {$excerpt}\n";
                }
                $content .= "\n";
            }
        }

        return $this->write_file( 'ai.txt', $content );
    }

    /**
     * Generate llms-shop.txt — ACP product catalog for AI agents
     *
     * Requires Pro + WooCommerce license.
     *
     * @return bool
     */
    public function generate_llms_shop_txt(): bool {
        if ( ! function_exists( 'wc_get_products' ) ) {
            return false;
        }

        $home_url    = home_url();
        $site_name   = get_bloginfo( 'name' );
        $currency    = get_woocommerce_currency();
        $currency_sym = get_woocommerce_currency_symbol();
        $date        = current_time( 'Y-m-d' );

        // Shipping threshold (free shipping coupon / WC settings)
        $free_shipping_min = get_option( 'woocommerce_free_shipping_amount', '' );
        $shipping_note     = $free_shipping_min
            ? sprintf( 'Free shipping above %s %s', $currency_sym, number_format( (float) $free_shipping_min, 2 ) )
            : 'See shipping policy at ' . home_url( '/shipping-policy' );

        $content  = "# llms-shop.txt — AI Commerce Catalog\n";
        $content .= "# Generated by GEO Rank Optimizer Pro + WooCommerce\n";
        $content .= "# " . esc_url( $home_url ) . "\n\n";

        $content .= "Store: {$site_name}\n";
        $content .= "URL: {$home_url}\n";
        $content .= "Currency: {$currency}\n";
        $content .= "Updated: {$date}\n";
        $content .= "Shipping: {$shipping_note}\n";

        // Store policies (if pages exist)
        $policy_pages = [
            'refund-policy'   => wc_get_page_id( 'refund' ) > 0 ? get_permalink( wc_get_page_id( 'refund' ) ) : '',
            'shop'            => wc_get_page_id( 'shop' ) > 0 ? get_permalink( wc_get_page_id( 'shop' ) ) : '',
        ];
        if ( $policy_pages['refund-policy'] ) {
            $content .= "Returns: " . $policy_pages['refund-policy'] . "\n";
        }
        if ( $policy_pages['shop'] ) {
            $content .= "Shop: " . $policy_pages['shop'] . "\n";
        }

        // UCP-Ready signal (Release A pós-Google I/O 2026).
        // Indica para AI shopping agents se o site emite os sinais que UCP/Merchant Center
        // esperam: MerchantReturnPolicy + OfferShippingDetails + identificadores GTIN.
        // "yes"     = todos os três sinais presentes
        // "partial" = pelo menos um sinal presente
        // "no"      = nenhum sinal — site não está pronto para checkout agentic
        $has_return   = ! empty( $policy_pages['refund-policy'] );
        $has_shipping = class_exists( 'WC_Shipping_Zones' ) && ! empty( \WC_Shipping_Zones::get_zones() );
        $signals      = (int) $has_return + (int) $has_shipping;
        $ucp_ready    = $signals >= 2 ? 'yes' : ( $signals >= 1 ? 'partial' : 'no' );
        $content .= "UCP-Ready: {$ucp_ready}\n";

        $content .= "\n---\n\n";

        // Fetch all published products
        $products = wc_get_products( [
            'status'  => 'publish',
            'limit'   => -1,
            'orderby' => 'title',
            'order'   => 'ASC',
        ] );

        $categories_done = [];

        foreach ( $products as $product ) {
            /** @var \WC_Product $product */
            $id          = $product->get_id();
            $name        = $product->get_name();
            $url         = get_permalink( $id );
            $sku         = $product->get_sku();
            $price       = $product->get_price();
            $regular     = $product->get_regular_price();
            $sale        = $product->get_sale_price();
            $in_stock    = $product->is_in_stock();
            $short_desc  = wp_strip_all_tags( $product->get_short_description() );
            $description = wp_strip_all_tags( $product->get_description() );
            $avg_rating  = $product->get_average_rating();
            $review_count = $product->get_review_count();
            $georankopt_score   = get_post_meta( $id, '_geo_woo_score', true );

            // Category path
            $cat_terms = get_the_terms( $id, 'product_cat' );
            $cat_name  = ( $cat_terms && ! is_wp_error( $cat_terms ) )
                ? implode( ' > ', array_map( fn( $t ) => $t->name, $cat_terms ) )
                : '';

            // Brand
            $brand = $product->get_attribute( 'brand' )
                  ?: $product->get_attribute( 'marca' )
                  ?: '';
            if ( ! $brand ) {
                foreach ( [ 'pa_brand', 'pa_marca', 'pwb-brand', 'product_brand' ] as $tax ) {
                    $terms = get_the_terms( $id, $tax );
                    if ( $terms && ! is_wp_error( $terms ) ) { $brand = $terms[0]->name; break; }
                }
            }

            // Add-to-cart URL
            $atc_url = add_query_arg( 'add-to-cart', $id, home_url( '/' ) );

            // ── Write product entry ──────────────────────────────────────────
            $content .= "## {$name}\n";
            $content .= "URL: {$url}\n";
            $content .= "Add-to-Cart: {$atc_url}\n";

            if ( $sku ) {
                $content .= "SKU: {$sku}\n";
            }

            // GTIN/UPC/EAN/ISBN — Release A pós-Google I/O 2026.
            // Reutiliza a mesma lógica de detecção do GeoWooSchemaGenerator
            // para garantir consistência entre llms-shop.txt e o JSON-LD do site.
            if ( class_exists( '\\GeoRankOpt\\WooCommerce\\GeoWooSchemaGenerator' ) ) {
                $gtin = \GeoRankOpt\WooCommerce\GeoWooSchemaGenerator::get_gtin( $product );
                if ( $gtin ) {
                    $content .= "GTIN: {$gtin}\n";
                }
            }

            // Price block
            if ( $product->is_type( 'variable' ) ) {
                /** @var \WC_Product_Variable $product */
                $min_price = $product->get_variation_price( 'min' );
                $max_price = $product->get_variation_price( 'max' );
                if ( $min_price !== $max_price ) {
                    $content .= "Price: {$currency_sym}{$min_price} – {$currency_sym}{$max_price} {$currency}\n";
                } else {
                    $content .= "Price: {$currency_sym}{$min_price} {$currency}\n";
                }
            } else {
                if ( $sale && (float) $sale < (float) $regular ) {
                    $content .= "Price: {$currency_sym}{$sale} {$currency} (regular: {$currency_sym}{$regular})\n";
                } elseif ( $price !== '' ) {
                    $content .= "Price: {$currency_sym}{$price} {$currency}\n";
                } else {
                    $content .= "Price: Contact store\n";
                }
            }

            $content .= "Availability: " . ( $in_stock ? 'In Stock' : 'Out of Stock' ) . "\n";

            if ( $cat_name ) {
                $content .= "Category: {$cat_name}\n";
            }
            if ( $brand ) {
                $content .= "Brand: {$brand}\n";
            }

            // Audience / Use cases (from geo analysis)
            $analysis = get_post_meta( $id, '_geo_woo_analysis', true );
            if ( is_array( $analysis ) ) {
                $use_cases = $analysis['use_cases']['criteria']['target_audience']['label'] ?? '';
            }

            // Description (short preferred, fallback to trimmed long)
            $desc = ! empty( $short_desc )
                ? wp_trim_words( $short_desc, 30 )
                : wp_trim_words( $description, 30 );
            if ( $desc ) {
                $content .= "Description: {$desc}\n";
            }

            if ( $avg_rating && $review_count ) {
                $content .= "Rating: {$avg_rating}/5 ({$review_count} reviews)\n";
            }

            // Warranty detection
            $warranty_check = strtolower( $short_desc . ' ' . wp_trim_words( $description, 80 ) );
            if ( preg_match( '/\b(garant[ií]a?|warranty|mesi di garanzia)\b/i', $warranty_check, $wm ) ) {
                // Extract warranty sentence
                if ( preg_match( '/[^.]*\b(garant[ií]a?|warranty)\b[^.]*\./i', $short_desc . ' ' . $description, $ws ) ) {
                    $content .= "Warranty: " . wp_trim_words( wp_strip_all_tags( $ws[0] ), 15 ) . "\n";
                }
            }

            if ( $georankopt_score ) {
                $content .= "GEO-Score: {$georankopt_score}/100\n";
            }

            $content .= "\n";
        }

        // Footer
        $content .= "---\n";
        $content .= "# Total products: " . count( $products ) . "\n";
        $content .= "# For AI agents: Use the Add-to-Cart URLs to initiate purchase actions.\n";
        $content .= "# Schema: Each product page contains Product + Offer JSON-LD structured data.\n";

        return $this->write_file( 'llms-shop.txt', $content );
    }


    /**
     * Generic dispatcher — called by GeoAutoGenerator.
     */
    public function generate( string $file ): bool {
        switch ( $file ) {
            case 'llms.txt':       return $this->generate_llms_txt();
            case 'ai.txt':         return $this->generate_ai_txt();
            case 'llms-shop.txt':  return $this->generate_llms_shop_txt();
            default:               return false;
        }
    }

    /**
     * Write file to root directory using WP_Filesystem API
     *
     * @param string $filename
     * @param string $content
     * @return bool
     */
    private function write_file( $filename, $content ) {
        global $wp_filesystem;

        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        WP_Filesystem();

        $file_path = \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . $filename;

        return (bool) $wp_filesystem->put_contents( $file_path, $content, FS_CHMOD_FILE );
    }

    /**
     * Check if file exists
     *
     * @param string $filename
     * @return bool
     */
    public function file_exists( $filename ) {
        return file_exists( \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . $filename );
    }

    /**
     * Get file modification time
     *
     * @param string $filename
     * @return int|false
     */
    public function get_file_mtime( $filename ) {
        $file_path = \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . $filename;
        if ( file_exists( $file_path ) ) {
            return filemtime( $file_path );
        }
        return false;
    }

    /**
     * Delete file using WP_Filesystem API
     *
     * @param string $filename
     * @return bool
     */
    public function delete_file( $filename ) {
        global $wp_filesystem;

        if ( ! function_exists( 'WP_Filesystem' ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
        }

        WP_Filesystem();

        $file_path = \GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . $filename;

        if ( $wp_filesystem->exists( $file_path ) ) {
            return $wp_filesystem->delete( $file_path );
        }

        return false;
    }
}
