<?php
/**
 * Template: Widget de Dashboard
 *
 * @package GeoIaWp
 * @subpackage Templates
 */

if (!defined('ABSPATH')) {
    exit;
}

global $wpdb;

// Total de posts
$georankopt_total_posts = wp_count_posts('post')->publish;

// Posts analisados
$georankopt_analyzed = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
    "SELECT COUNT(post_id) FROM {$wpdb->postmeta} 
    WHERE meta_key = '_georankopt_ai_score' AND meta_value > 0"
);

// Score médio
$georankopt_avg_score = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
    "SELECT AVG(CAST(meta_value AS UNSIGNED)) FROM {$wpdb->postmeta} 
    WHERE meta_key = '_georankopt_ai_score'"
);

// Posts por categoria
$georankopt_excellent = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
    "SELECT COUNT(post_id) FROM {$wpdb->postmeta} 
    WHERE meta_key = '_georankopt_ai_score' AND CAST(meta_value AS UNSIGNED) >= 80"
);

$georankopt_good = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
    "SELECT COUNT(post_id) FROM {$wpdb->postmeta} 
    WHERE meta_key = '_georankopt_ai_score' AND CAST(meta_value AS UNSIGNED) >= 50 AND CAST(meta_value AS UNSIGNED) < 80"
);

$georankopt_needs_improvement = $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
    "SELECT COUNT(post_id) FROM {$wpdb->postmeta} 
    WHERE meta_key = '_georankopt_ai_score' AND CAST(meta_value AS UNSIGNED) < 50"
);

// Posts recentes
$georankopt_recent_posts = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required, no suitable caching layer for this data
    "SELECT p.ID, p.post_title, pm.meta_value as score 
    FROM {$wpdb->posts} p 
    LEFT JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id AND pm.meta_key = '_georankopt_ai_score'
    WHERE p.post_type = 'post' AND p.post_status = 'publish'
    ORDER BY p.post_date DESC
    LIMIT 5"
);
?>

<div class="georankopt-widget">
    <div class="widget-stats">
        <div class="stat-box">
            <span class="stat-label"><?php echo esc_html(__('Analyzed Posts', 'geo-rank-optimizer')); ?></span>
            <span class="stat-value"><?php echo intval($georankopt_analyzed); ?>/<?php echo intval($georankopt_total_posts); ?></span>
        </div>

        <div class="stat-box">
            <span class="stat-label"><?php echo esc_html(__('Average Score', 'geo-rank-optimizer')); ?></span>
            <span class="stat-value"><?php echo esc_html( number_format( floatval( $georankopt_avg_score ), 1 ) ); ?>/100</span>
        </div>
    </div>

    <div class="widget-categories">
        <div class="category-item excellent">
            <span class="category-icon">🟢</span>
            <span class="category-label"><?php echo esc_html(__('Excellent', 'geo-rank-optimizer')); ?></span>
            <span class="category-count"><?php echo intval($georankopt_excellent); ?></span>
        </div>

        <div class="category-item good">
            <span class="category-icon">🟡</span>
            <span class="category-label"><?php echo esc_html(__('Good', 'geo-rank-optimizer')); ?></span>
            <span class="category-count"><?php echo intval($georankopt_good); ?></span>
        </div>

        <div class="category-item needs-improvement">
            <span class="category-icon">🔴</span>
            <span class="category-label"><?php echo esc_html(__('Needs Improvement', 'geo-rank-optimizer')); ?></span>
            <span class="category-count"><?php echo intval($georankopt_needs_improvement); ?></span>
        </div>
    </div>

    <?php if (!empty($georankopt_recent_posts)) : ?>
        <div class="widget-recent">
            <h4><?php echo esc_html(__('Latest Analyses', 'geo-rank-optimizer')); ?></h4>
            <ul class="recent-list">
                <?php foreach ($georankopt_recent_posts as $georankopt_post) : ?>
                    <li>
                        <a href="<?php echo esc_url(admin_url('post.php?post=' . $georankopt_post->ID . '&action=edit')); ?>">
                            <?php echo esc_html($georankopt_post->post_title); ?>
                        </a>
                        <?php if ($georankopt_post->score) : ?>
                            <span class="score-badge">
                                <?php echo intval($georankopt_post->score); ?>/100
                            </span>
                        <?php else : ?>
                            <span class="score-badge not-analyzed">
                                <?php echo esc_html(__('Not analyzed', 'geo-rank-optimizer')); ?>
                            </span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <div class="widget-actions">
        <a href="<?php echo esc_url(admin_url('admin.php?page=geo-rank-optimizer')); ?>" class="button button-primary button-small">
            <?php echo esc_html(__('Access Dashboard', 'geo-rank-optimizer')); ?>
        </a>
    </div>
</div>

