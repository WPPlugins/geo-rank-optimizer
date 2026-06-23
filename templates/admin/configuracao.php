<?php
/**
 * Template: Configuração
 *
 * @package GeoIaWp
 * @subpackage Templates
 */

if (!defined('ABSPATH')) {
    exit;
}

use GeoRankOpt\Generators\GeoIaWpFileGenerator;
use GeoOptimizer\Generators\GeoOptimizerLlmFullGenerator;

// Mostrar mensagem de sucesso após redirect do process_settings_save()
// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only: displaying save success message from redirect
$georankopt_show_saved = isset( $_GET['saved'] ) && sanitize_text_field( wp_unslash( $_GET['saved'] ) ) === '1';

$georankopt_generator    = GeoIaWpFileGenerator::get_instance();

// Obter opções salvas
$georankopt_schema_markup_enabled     = (int) get_option('georankopt_enable_schema_markup', 1);
$georankopt_schema_org_enabled        = (int) get_option('georankopt_enable_schema_organization', 1);
$georankopt_open_graph_enabled        = (int) get_option('georankopt_enable_open_graph', 1);
$georankopt_llm_full_exists = file_exists(\GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'llm-full.txt');
$georankopt_llms_txt_exists   = $georankopt_generator->file_exists('llms.txt');
$georankopt_ai_txt_exists     = $georankopt_generator->file_exists('ai.txt');

// Obter datas de última atualização
$georankopt_llm_full_date = $georankopt_llm_full_exists ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), filemtime(\GeoRankOpt\Helpers\GeoIaWpHelpers::get_llm_root_path() . 'llm-full.txt')) : null;
$georankopt_llms_txt_date = $georankopt_llms_txt_exists ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $georankopt_generator->get_file_mtime('llms.txt')) : null;
$georankopt_ai_txt_date      = $georankopt_ai_txt_exists     ? date_i18n(get_option('date_format') . ' ' . get_option('time_format'), $georankopt_generator->get_file_mtime('ai.txt'))         : null;
?>

<div class="georankopt-configuracao">
    <?php if ( $georankopt_show_saved ) : ?>
        <div class="notice notice-success is-dismissible" style="margin:0 0 16px;border-radius:8px;">
            <p><strong><?php echo esc_html( __( 'Settings saved successfully.', 'geo-rank-optimizer' ) ); ?></strong></p>
        </div>
    <?php endif; ?>
    <div class="configuracao-container">
        <!-- Form único usando API nativa do WordPress (options.php) -->
        <form method="post" action="options.php" id="geo-settings-form">
        <?php settings_fields('georankopt_settings_group'); ?>

        <!-- Seção: Arquivos para IA -->
        <div class="configuracao-section">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 8px;">
                <div>
                    <h3 style="margin: 0;"><?php echo esc_html(__('File Generation for AI', 'geo-rank-optimizer')); ?></h3>
                    <p class="section-description" style="margin: 4px 0 0 0;"><?php echo esc_html(__('Configure automatic file generation for better indexing by AI models.', 'geo-rank-optimizer')); ?></p>
                </div>
                <div class="configuracao-actions" style="margin: 0; padding: 0; text-align: right;">
                    <button type="submit" class="button button-primary geo-save-config-btn">
                        <span class="dashicons dashicons-yes"></span>
                        <?php echo esc_html(__('Save Settings', 'geo-rank-optimizer')); ?>
                    </button>
                </div>
            </div>

            <!-- ═══ Grupo 1: Arquivos para Modelos de Linguagem ═══ -->
            <h4 class="geo-group-subtitle"><?php echo esc_html(__('Files for Language Models', 'geo-rank-optimizer')); ?></h4>
            <div class="geo-files-grid">

                <!-- llm-full.txt -->
                <div class="configuracao-option">
                    <div class="option-header">
                        <div class="option-title-group">
                            <strong><?php echo esc_html(__('Generate llm-full.txt file', 'geo-rank-optimizer')); ?></strong>
                            <?php if ($georankopt_llm_full_exists) : ?>
                                <span class="status-badge status-exists">
                                    <span class="dashicons dashicons-yes-alt"></span>
                                    <?php echo esc_html(__('File created', 'geo-rank-optimizer')); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="option-description">
                        <p><?php echo esc_html(__('Full site content: posts, pages and categories with summaries for AIs to read everything.', 'geo-rank-optimizer')); ?></p>
                        <p class="small-text"><?php esc_html_e( 'Location:', 'geo-rank-optimizer' ); ?> <a href="<?php echo esc_url( home_url( '/llm-full.txt' ) ); ?>" target="_blank" rel="noopener" class="geo-file-location-link">/llm-full.txt</a></p>
                        <?php if ($georankopt_llm_full_date) : ?>
                            <p class="small-text file-date"><?php echo esc_html(__('Last update:', 'geo-rank-optimizer')); ?> <?php echo esc_html($georankopt_llm_full_date); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="option-actions">
                        <button type="button" class="button georankopt-generate-file" data-file="llm-full.txt">
                            <span class="dashicons dashicons-update"></span>
                            <?php echo esc_html(__('Generate Now', 'geo-rank-optimizer')); ?>
                        </button>
                        <?php if ($georankopt_llm_full_exists) : ?>
                            <button type="button" class="button georankopt-delete-file" data-file="llm-full.txt">
                                <span class="dashicons dashicons-trash"></span>
                                <?php echo esc_html(__('Delete', 'geo-rank-optimizer')); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- llms.txt -->
                <div class="configuracao-option">
                    <div class="option-header">
                        <div class="option-title-group">
                            <strong><?php echo esc_html(__('Generate llms.txt file', 'geo-rank-optimizer')); ?></strong>
                            <?php if ($georankopt_llms_txt_exists) : ?>
                                <span class="status-badge status-exists">
                                    <span class="dashicons dashicons-yes-alt"></span>
                                    <?php echo esc_html(__('File created', 'geo-rank-optimizer')); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="option-description">
                        <p><?php echo esc_html(__('Site index with links and descriptions. This is the first file AIs look for.', 'geo-rank-optimizer')); ?></p>
                        <p class="small-text"><?php esc_html_e( 'Location:', 'geo-rank-optimizer' ); ?> <a href="<?php echo esc_url( home_url( '/llms.txt' ) ); ?>" target="_blank" rel="noopener" class="geo-file-location-link">/llms.txt</a></p>
                        <?php if ($georankopt_llms_txt_date) : ?>
                            <p class="small-text file-date"><?php echo esc_html(__('Last update:', 'geo-rank-optimizer')); ?> <?php echo esc_html($georankopt_llms_txt_date); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="option-actions">
                        <button type="button" class="button georankopt-generate-file" data-file="llms.txt">
                            <span class="dashicons dashicons-update"></span>
                            <?php echo esc_html(__('Generate Now', 'geo-rank-optimizer')); ?>
                        </button>
                        <?php if ($georankopt_llms_txt_exists) : ?>
                            <button type="button" class="button georankopt-delete-file" data-file="llms.txt">
                                <span class="dashicons dashicons-trash"></span>
                                <?php echo esc_html(__('Delete', 'geo-rank-optimizer')); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- ai.txt -->
                <div class="configuracao-option">
                    <div class="option-header">
                        <div class="option-title-group">
                            <strong><?php echo esc_html(__('Generate ai.txt file', 'geo-rank-optimizer')); ?></strong>
                            <?php if ($georankopt_ai_txt_exists) : ?>
                                <span class="status-badge status-exists">
                                    <span class="dashicons dashicons-yes-alt"></span>
                                    <?php echo esc_html(__('File created', 'geo-rank-optimizer')); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="option-description">
                        <p><?php echo esc_html(__('Site technical sheet: identity, topics, structured data and indexing rules for AIs.', 'geo-rank-optimizer')); ?></p>
                        <p class="small-text"><?php esc_html_e( 'Location:', 'geo-rank-optimizer' ); ?> <a href="<?php echo esc_url( home_url( "/ai.txt" ) ); ?>" target="_blank" rel="noopener" class="geo-file-location-link">/ai.txt</a></p>
                        <?php if ($georankopt_ai_txt_date) : ?>
                            <p class="small-text file-date"><?php echo esc_html(__('Last update:', 'geo-rank-optimizer')); ?> <?php echo esc_html($georankopt_ai_txt_date); ?></p>
                        <?php endif; ?>
                    </div>
                    <div class="option-actions">
                        <button type="button" class="button georankopt-generate-file" data-file="ai.txt">
                            <span class="dashicons dashicons-update"></span>
                            <?php echo esc_html(__('Generate Now', 'geo-rank-optimizer')); ?>
                        </button>
                        <?php if ($georankopt_ai_txt_exists) : ?>
                            <button type="button" class="button georankopt-delete-file" data-file="ai.txt">
                                <span class="dashicons dashicons-trash"></span>
                                <?php echo esc_html(__('Delete', 'geo-rank-optimizer')); ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

            </div><!-- /.geo-files-grid grupo 1 -->

            <!-- ═══ Grupo 3: Controle de Acesso ═══ -->
            <h4 class="geo-group-subtitle"><?php echo esc_html(__('Access Control', 'geo-rank-optimizer')); ?></h4>
            <div class="geo-files-grid">
                <div class="configuracao-option">
                    <div class="option-header">
                        <div class="option-title-group">
                            <strong><?php echo esc_html(__('List LLM files in robots.txt', 'geo-rank-optimizer')); ?></strong>
                            <?php
                            $georankopt_robots_manager    = \GeoRankOpt\Robots\GeoIaWpRobotsManager::get_instance();
                            $georankopt_robots_status     = $georankopt_robots_manager->get_robots_status();
                            $georankopt_bot_rules         = $georankopt_robots_manager->get_bot_rules();
                            $georankopt_robots_configured = $georankopt_robots_status['has_geo_section'];
                            $georankopt_robots_waiting    = ! $georankopt_robots_configured && ( $georankopt_robots_status['filter_active'] ?? false ) && ! ( $georankopt_robots_status['has_llm_files'] ?? false );
                            ?>
                            <?php if ( $georankopt_robots_configured ) : ?>
                                <span class="status-badge status-exists">
                                    <span class="dashicons dashicons-yes-alt"></span>
                                    <?php echo esc_html(__('Configured', 'geo-rank-optimizer')); ?>
                                </span>
                            <?php elseif ( $georankopt_robots_waiting ) : ?>
                                <span class="status-badge status-warning">
                                    <span class="dashicons dashicons-clock"></span>
                                    <?php echo esc_html(__('Waiting for files', 'geo-rank-optimizer')); ?>
                                </span>
                            <?php else : ?>
                                <span class="status-badge status-missing">
                                    <span class="dashicons dashicons-no-alt"></span>
                                    <?php echo esc_html(__('Not configured', 'geo-rank-optimizer')); ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="option-description">
                        <p><?php echo esc_html(__('Adds explicit permissions in robots.txt for AI crawlers to access llm-full.txt, llms.txt and ai.txt files.', 'geo-rank-optimizer')); ?></p>
                        <p class="small-text">
                            <?php if ( $georankopt_robots_status['physical_exists'] ) : ?>
                                <?php if ( ! ( $georankopt_robots_status['is_writable'] ?? true ) ) : ?>
                                    <?php esc_html_e( 'Physical robots.txt detected but is not writable by PHP. GEO directives are applied via WordPress filter (works for most bots), but the file cannot be updated directly.', 'geo-rank-optimizer' ); ?>
                                <?php else : ?>
                                    <?php esc_html_e( 'Physical robots.txt detected. GEO directives are applied via WordPress filter and also written directly to the file (covers all server configurations).', 'geo-rank-optimizer' ); ?>
                                <?php endif; ?>
                            <?php else : ?>
                                <?php esc_html_e( 'No physical robots.txt. WordPress generates it dynamically — GEO directives are included automatically.', 'geo-rank-optimizer' ); ?>
                            <?php endif; ?>
                            &nbsp;·&nbsp;
                            <a href="<?php echo esc_url( home_url( '/robots.txt' ) ); ?>" target="_blank" rel="noopener" class="geo-file-location-link"><?php esc_html_e( 'View robots.txt', 'geo-rank-optimizer' ); ?></a>
                        </p>
                        <?php if ( $georankopt_robots_status['physical_exists'] && ! ( $georankopt_robots_status['is_writable'] ?? true ) ) : ?>
                        <p class="small-text" style="color:#c0392b;margin-top:6px;background:#fef2f2;border:1px solid #fecaca;border-radius:4px;padding:6px 8px;">
                            <span class="dashicons dashicons-lock" style="font-size:14px;vertical-align:middle;"></span>
                            <?php esc_html_e( 'robots.txt is not writable. To fix: set file permissions to 644 via FTP or File Manager, then click "Update robots.txt" again.', 'geo-rank-optimizer' ); ?>
                        </p>
                        <?php endif; ?>
                        <?php if ( $georankopt_robots_waiting ) : ?>
                        <p class="small-text" style="color:#b45309;margin-top:6px;background:#fffbeb;border:1px solid #fde68a;border-radius:4px;padding:6px 8px;">
                            <span class="dashicons dashicons-info" style="font-size:14px;vertical-align:middle;color:#b45309;"></span>
                            <?php esc_html_e( 'The robots.txt filter is active. Directives will appear automatically once you generate the LLM files (llm-full.txt, llms.txt or ai.txt).', 'geo-rank-optimizer' ); ?>
                        </p>
                        <?php elseif ( ! $georankopt_robots_configured ) : ?>
                        <p class="small-text" style="color:#c0392b;margin-top:6px;">
                            <span class="dashicons dashicons-warning" style="font-size:14px;vertical-align:middle;"></span>
                            <?php esc_html_e( 'GEO directives not yet visible in robots.txt. Click "Update robots.txt" to apply.', 'geo-rank-optimizer' ); ?>
                        </p>
                        <?php endif; ?>
                        <p class="small-text" style="color:#b45309;margin-top:6px;background:#fffbeb;border:1px solid #fde68a;border-radius:4px;padding:6px 8px;">
                            <span class="dashicons dashicons-warning" style="font-size:14px;vertical-align:middle;color:#b45309;"></span>
                            <?php esc_html_e( 'If you use Cloudflare\'s robots.txt feature (in the Cloudflare dashboard), it will override this file entirely — rules configured here will have no effect. In that case, configure bot access directly in your Cloudflare panel.', 'geo-rank-optimizer' ); ?>
                        </p>
                    </div>
                    <div class="option-actions">
                        <button type="button" class="button georankopt-update-robots">
                            <span class="dashicons dashicons-update"></span>
                            <?php echo esc_html(__('Update robots.txt', 'geo-rank-optimizer')); ?>
                        </button>
                    </div>
                </div>

                <!-- Bot Control -->
                <div class="configuracao-option">
                    <div class="option-header">
                        <div class="option-title-group">
                            <strong><?php esc_html_e('AI Bot Access Control', 'geo-rank-optimizer'); ?></strong>
                            <span class="status-badge" style="background:#f0f4ff;color:#3b5bdb;">
                                <span class="dashicons dashicons-shield"></span>
                                <?php
                                $georankopt_n_blocked = count( array_filter( $georankopt_bot_rules, fn($r) => $r === 'block' ) );
                                $georankopt_n_allowed = count( array_filter( $georankopt_bot_rules, fn($r) => $r === 'allow' ) );
                                if ( $georankopt_n_blocked || $georankopt_n_allowed ) {
                                    /* translators: %1$d: number of blocked bots, %2$d: number of explicitly allowed bots */
                                    echo esc_html( sprintf( __('%1$d blocked · %2$d explicitly allowed', 'geo-rank-optimizer'), $georankopt_n_blocked, $georankopt_n_allowed ) );
                                } else {
                                    esc_html_e('All bots at default', 'geo-rank-optimizer');
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                    <div class="option-description">
                        <p><?php esc_html_e('Control which AI bots and crawlers can access your site. Rules are appended to robots.txt automatically — no file editing required. Works with Yoast, RankMath, and any other robots.txt manager.', 'geo-rank-optimizer'); ?></p>
                        <p class="small-text" style="color:#b45309;margin-top:4px;background:#fffbeb;border:1px solid #fde68a;border-radius:4px;padding:6px 8px;">
                            <span class="dashicons dashicons-warning" style="font-size:14px;vertical-align:middle;color:#b45309;"></span>
                            <?php esc_html_e( 'These rules do not apply if you use Cloudflare\'s robots.txt feature. In that case, configure bot blocking directly in your Cloudflare dashboard.', 'geo-rank-optimizer' ); ?>
                        </p>
                    </div>
                    <div class="geo-bot-control-table" style="margin-top:12px;">

                        <?php
                        $georankopt_has_custom = count( array_filter( $georankopt_bot_rules, fn($r) => $r !== 'default' ) ) > 0;
                        ?>

                        <!-- Collapsed summary (shown by default) -->
                        <div class="geo-bot-summary" <?php if ( $georankopt_has_custom ) echo 'style="display:none;"'; ?>>
                            <p style="font-size:13px;color:#555;margin:0 0 10px;">
                                <?php esc_html_e( 'By default, all bots follow your existing robots.txt rules — no explicit directives are added.', 'geo-rank-optimizer' ); ?>
                            </p>
                            <button type="button" class="button geo-bot-customize-toggle">
                                <span class="dashicons dashicons-edit" style="margin-right:4px;"></span>
                                <?php esc_html_e( 'Customize bot access', 'geo-rank-optimizer' ); ?>
                            </button>
                        </div>

                        <!-- Full table (shown when customizing or when rules exist) -->
                        <div class="geo-bot-table-full" <?php if ( ! $georankopt_has_custom ) echo 'style="display:none;"'; ?>>
                            <table style="width:100%;border-collapse:collapse;font-size:13px;">
                                <thead>
                                    <tr>
                                        <th style="text-align:left;padding:6px 8px 6px 0;color:#888;font-weight:600;text-transform:uppercase;font-size:11px;letter-spacing:.4px;border-bottom:2px solid #e0e0e0;">
                                            <?php esc_html_e('Bot / Crawler', 'geo-rank-optimizer'); ?>
                                        </th>
                                        <th style="text-align:center;padding:6px 12px;color:#888;font-weight:600;text-transform:uppercase;font-size:11px;letter-spacing:.4px;border-bottom:2px solid #e0e0e0;width:70px;">
                                            <?php esc_html_e('Allow', 'geo-rank-optimizer'); ?>
                                        </th>
                                        <th style="text-align:center;padding:6px 12px;color:#888;font-weight:600;text-transform:uppercase;font-size:11px;letter-spacing:.4px;border-bottom:2px solid #e0e0e0;width:70px;">
                                            <?php esc_html_e('Block', 'geo-rank-optimizer'); ?>
                                        </th>
                                        <th style="text-align:center;padding:6px 12px;color:#888;font-weight:600;text-transform:uppercase;font-size:11px;letter-spacing:.4px;border-bottom:2px solid #e0e0e0;width:70px;">
                                            <?php esc_html_e('Default', 'geo-rank-optimizer'); ?>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php foreach ( \GeoRankOpt\Robots\GeoIaWpRobotsManager::KNOWN_BOTS as $georankopt_agent => $georankopt_label ) :
                                    $georankopt_current = $georankopt_bot_rules[ $georankopt_agent ] ?? 'default';
                                ?>
                                <tr style="border-bottom:1px solid #f0f0f0;">
                                    <td style="padding:8px 8px 8px 0;color:#333;"><?php echo esc_html($georankopt_label); ?></td>
                                    <td style="text-align:center;padding:8px 12px;">
                                        <input type="radio" name="georankopt_bot_rules[<?php echo esc_attr($georankopt_agent); ?>]" value="allow" <?php checked($georankopt_current, 'allow'); ?> style="margin:0;">
                                    </td>
                                    <td style="text-align:center;padding:8px 12px;">
                                        <input type="radio" name="georankopt_bot_rules[<?php echo esc_attr($georankopt_agent); ?>]" value="block" <?php checked($georankopt_current, 'block'); ?> style="margin:0;">
                                    </td>
                                    <td style="text-align:center;padding:8px 12px;">
                                        <input type="radio" name="georankopt_bot_rules[<?php echo esc_attr($georankopt_agent); ?>]" value="default" <?php checked($georankopt_current, 'default'); ?> style="margin:0;">
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>

                            <div style="margin-top:12px;display:flex;align-items:center;gap:12px;">
                                <button type="button" class="button geo-save-bot-rules">
                                    <span class="dashicons dashicons-yes" style="margin-right:2px;"></span>
                                    <?php esc_html_e('Save Bot Rules', 'geo-rank-optimizer'); ?>
                                </button>
                                <button type="button" class="button geo-bot-customize-toggle" style="color:#888;">
                                    <?php esc_html_e('Collapse', 'geo-rank-optimizer'); ?>
                                </button>
                                <span class="geo-bot-rules-feedback" style="font-size:13px;display:none;"></span>
                            </div>
                            <p class="small-text" style="margin-top:8px;color:#888;">
                                <?php esc_html_e('"Default" means no explicit rule is added — the bot follows your existing robots.txt. "Allow" or "Block" adds an explicit directive for that bot.', 'geo-rank-optimizer'); ?>
                            </p>
                        </div>

                    </div>
                </div>

            </div><!-- /.geo-files-grid grupo 3 -->
        </div><!-- /.configuracao-section -->


        <!-- Seção: Schema Markup -->
        <div class="configuracao-section">
            <h3><?php echo esc_html(__('Schema Markup Generation (JSON-LD)', 'geo-rank-optimizer')); ?></h3>
            <p class="section-description">
                <?php echo esc_html(__('Configure automatic generation of Schema Markup for better understanding by AI engines.', 'geo-rank-optimizer')); ?>
            </p>

            <div class="geo-files-grid geo-files-grid--3col">
            <!-- Opção: Schema Markup Posts -->
            <div class="configuracao-option">
                <div class="option-header">
                    <label class="geo-toggle-label">
                        <input type="checkbox" name="georankopt_enable_schema_markup" value="1" <?php checked($georankopt_schema_markup_enabled, 1); ?> class="georankopt-config-checkbox geo-toggle-input">
                        <span class="geo-toggle-switch"></span>
                        <strong><?php echo esc_html(__('Schema Markup Blog Post', 'geo-rank-optimizer')); ?></strong>
                    </label>
                </div>

                <div class="option-description">
                    <p><?php echo esc_html(__('When enabled, the plugin automatically generates Schema Markup (JSON-LD) for your posts.', 'geo-rank-optimizer')); ?></p>
                    <p><?php echo esc_html(__('Supported schemas:', 'geo-rank-optimizer')); ?></p>
                    <ul class="schema-list">
                        <li><strong>BlogPosting:</strong> <?php esc_html_e( 'Automatically generated when publishing', 'geo-rank-optimizer' ); ?></li>
                        <li><strong>FAQPage:</strong> <?php esc_html_e( 'Generated when analysis detects FAQ', 'geo-rank-optimizer' ); ?></li>
                        <li><strong>HowTo:</strong> <?php esc_html_e( 'Generated when analysis detects tutorial', 'geo-rank-optimizer' ); ?></li>
                    </ul>
                </div>
            </div>

            <!-- Opção: Schema Organization (home) -->
            <div class="configuracao-option">
                <div class="option-header">
                    <label class="geo-toggle-label">
                        <input type="checkbox" name="georankopt_enable_schema_organization" value="1" <?php checked($georankopt_schema_org_enabled, 1); ?> class="georankopt-config-checkbox geo-toggle-input" id="geo-schema-org-toggle">
                        <span class="geo-toggle-switch"></span>
                        <strong><?php esc_html_e( 'Schema Markup Organization', 'geo-rank-optimizer' ); ?></strong>
                    </label>
                </div>

                <div class="option-description">
                    <p><?php esc_html_e( 'Generates Schema.org/Organization automatically on the homepage. Helps AI engines identify your site as a recognized entity — critical for GEO visibility.', 'geo-rank-optimizer' ); ?></p>
                    <p><?php esc_html_e( 'Schemas generated:', 'geo-rank-optimizer' ); ?></p>
                    <ul class="schema-list">
                        <li><strong>Organization:</strong> <?php esc_html_e( 'Site name, URL, description and logo', 'geo-rank-optimizer' ); ?></li>
                        <li><strong>sameAs:</strong> <?php esc_html_e( 'Social media links (configured below)', 'geo-rank-optimizer' ); ?></li>
                    </ul>

                    <!-- Social Links Repeater -->
                    <div class="geo-social-links-wrap" style="margin-top: 16px; border-top: 1px solid #f0f0f0; padding-top: 12px;">
                        <p style="margin: 0 0 8px 0; font-weight: 600; font-size: 12px; color: var(--md-on-surface);">
                            <span class="dashicons dashicons-share" style="font-size: 14px; vertical-align: middle; color: var(--md-primary);"></span>
                            <?php esc_html_e( 'Social media profiles (sameAs)', 'geo-rank-optimizer' ); ?>
                        </p>
                        <div id="geo-social-links-list">
                            <?php
                            $georankopt_social_links = get_option( 'georankopt_social_links', [] );
                            if ( ! empty( $georankopt_social_links ) ) :
                                foreach ( $georankopt_social_links as $georankopt_url ) :
                            ?>
                            <div class="geo-social-link-row" style="display: flex; align-items: center; gap: 6px; margin-bottom: 6px;">
                                <span class="dashicons dashicons-admin-links" style="color: var(--md-on-surface-light); font-size: 14px; flex-shrink: 0;"></span>
                                <input type="url" name="georankopt_social_links[]" value="<?php echo esc_attr( $georankopt_url ); ?>" placeholder="<?php esc_attr_e( 'Enter your official social media URL...', 'geo-rank-optimizer' ); ?>" class="regular-text" style="flex: 1; font-size: 12px; padding: 4px 8px; border-radius: 4px; border: 1px solid #ddd;">
                                <button type="button" class="geo-social-remove-btn" title="<?php esc_attr_e( 'Remove', 'geo-rank-optimizer' ); ?>" style="background: none; border: none; cursor: pointer; padding: 2px; color: #cc0000;">
                                    <span class="dashicons dashicons-dismiss" style="font-size: 16px;"></span>
                                </button>
                            </div>
                            <?php
                                endforeach;
                            endif;
                            ?>
                        </div>
                        <button type="button" id="geo-social-add-btn" class="button" style="font-size: 11px; padding: 4px 12px; margin-top: 4px; display: inline-flex; align-items: center; gap: 4px;">
                            <span class="dashicons dashicons-plus-alt2" style="font-size: 14px; width: 14px; height: 14px;"></span>
                            <?php esc_html_e( 'Add social profile', 'geo-rank-optimizer' ); ?>
                        </button>
                        <p class="small-text" style="margin-top: 6px; color: var(--md-on-surface-light);">
                            <?php esc_html_e( 'Add your official social media URLs. They are included in the Organization Schema, strengthening your entity for AI engines.', 'geo-rank-optimizer' ); ?>
                        </p>
                    </div>
                </div>
            </div>

            </div><!-- /.geo-files-grid -->
        </div>


        <!-- Seção: Open Graph -->
        <div class="configuracao-section">
            <h3><?php echo esc_html(__('Open Graph Meta Tags Generation', 'geo-rank-optimizer')); ?></h3>
            <p class="section-description">
                <?php echo esc_html(__('Configure automatic generation of Open Graph meta tags for better social sharing and visibility in AI engines.', 'geo-rank-optimizer')); ?>
            </p>

            <!-- Opção: Open Graph — layout 2 colunas -->
            <div class="configuracao-option">
                <div class="option-header">
                    <label class="geo-toggle-label">
                        <input type="checkbox" name="georankopt_enable_open_graph" value="1" <?php checked((int)get_option('georankopt_enable_open_graph', 1), 1); ?> class="georankopt-config-checkbox geo-toggle-input" id="geo-og-checkbox">
                        <span class="geo-toggle-switch"></span>
                        <strong><?php echo esc_html(__('Enable Open Graph Generation', 'geo-rank-optimizer')); ?></strong>
                        <?php
                        $georankopt_og_generator = \GeoRankOpt\OpenGraph\GeoIaWpOpenGraphGenerator::get_instance();
                        if ($georankopt_og_generator->has_conflicting_og_plugin()) :
                        ?>
                            <span class="status-badge status-warning">
                                <span class="dashicons dashicons-warning"></span>
                                <?php echo esc_html(__('SEO Plugin detected', 'geo-rank-optimizer')); ?>
                            </span>
                        <?php endif; ?>
                    </label>
                </div>

                <div style="display: flex; gap: 24px; align-items: flex-start; flex-wrap: wrap;">
                    <!-- Coluna esquerda: descrição e tags -->
                    <div class="option-description" style="flex: 1; min-width: 260px; margin: 0;">
                        <p><?php echo esc_html(__('When enabled, the plugin automatically generates Open Graph meta tags for your posts and pages.', 'geo-rank-optimizer')); ?></p>
                        <?php if ($georankopt_og_generator->has_conflicting_og_plugin()) : ?>
                            <p class="small-text warning-text">
                                <span class="dashicons dashicons-info"></span>
                                <?php echo esc_html(__('An SEO plugin has been detected. Disable Open Graph in the SEO plugin to avoid duplicate tags.', 'geo-rank-optimizer')); ?>
                            </p>
                        <?php endif; ?>
                        <p><?php echo esc_html(__('Generated tags:', 'geo-rank-optimizer')); ?></p>
                        <ul class="schema-list">
                            <li><strong>og:title</strong> - <?php echo esc_html(__('Post/page title', 'geo-rank-optimizer')); ?></li>
                            <li><strong>og:description</strong> - <?php echo esc_html(__('Description/summary of the content', 'geo-rank-optimizer')); ?></li>
                            <li><strong>og:image</strong> - <?php echo esc_html(__('Post Featured Image', 'geo-rank-optimizer')); ?></li>
                            <li><strong>og:url</strong> - <?php echo esc_html(__('Post\'s canonical URL', 'geo-rank-optimizer')); ?></li>
                            <li><strong>og:type</strong> - <?php echo esc_html(__('Content type (article/website)', 'geo-rank-optimizer')); ?></li>
                            <li><strong>og:logo</strong> - <?php echo esc_html(__('Site logo/icon', 'geo-rank-optimizer')); ?></li>
                        </ul>
                    </div>

                    <!-- Coluna direita: preview -->
                    <div class="og-preview-section" style="flex: 1; min-width: 260px; margin: 0;">
                        <h4 style="margin-top: 0;"><?php echo esc_html(__('Output example:', 'geo-rank-optimizer')); ?></h4>
                        <div class="og-code-preview">
                            <code>&lt;meta property="og:title" content="<?php echo esc_html(get_bloginfo('name')); ?>" /&gt;</code><br>
                            <code>&lt;meta property="og:description" content="<?php echo esc_html(wp_trim_words(get_bloginfo('description'), 10)); ?>" /&gt;</code><br>
                            <code>&lt;meta property="og:image" content="<?php echo esc_html(get_site_icon_url(512) ?: 'https://example.com/image.jpg'); ?>" /&gt;</code><br>
                            <code>&lt;meta property="og:url" content="<?php echo esc_html(home_url('/')); ?>" /&gt;</code><br>
                            <code>&lt;meta property="og:type" content="article" /&gt;</code><br>
                            <?php if (get_site_icon_url(512)) : ?>
                            <code>&lt;meta property="og:logo" content="<?php echo esc_html(get_site_icon_url(512)); ?>" /&gt;</code>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Seção: Gerenciamento de Dados -->
        <div class="configuracao-section">
            <h3><?php echo esc_html(__('Data Management', 'geo-rank-optimizer')); ?></h3>
            <p class="section-description">
                <?php echo esc_html(__('Manage the analytics data stored by the plugin.', 'geo-rank-optimizer')); ?>
            </p>

            <div class="configuracao-option danger-zone">
                <div class="option-header">
                    <strong><?php echo esc_html(__('Delete All Analyses', 'geo-rank-optimizer')); ?></strong>
                </div>

                <div class="option-description">
                    <p><?php
                    $georankopt_locale = get_locale();
                    $georankopt_desc_texts = [
                        'pt_BR' => 'Esta ação removerá todos os dados de análise dos posts e produtos. Os posts e produtos não serão afetados, apenas os dados de análise do GEO Rank Optimizer serão removidos.',
                        'es_ES' => 'Esta acción eliminará todos los datos de análisis de las entradas y productos. Las entradas y productos no se verán afectados, solo se eliminarán los datos de análisis del GEO Rank Optimizer.',
                        'fr_FR' => 'Cette action supprimera toutes les données d\'analyse des articles et produits. Les articles et produits ne seront pas affectés, seules les données d\'analyse du GEO Rank Optimizer seront supprimées.',
                        'de_DE' => 'Diese Aktion entfernt alle Analysedaten von Beiträgen und Produkten. Die Beiträge und Produkte werden nicht beeinträchtigt, nur die Analysedaten des GEO Rank Optimizers werden entfernt.',
                    ];
                    echo esc_html( $georankopt_desc_texts[ $georankopt_locale ] ?? __('This action will remove all analysis data from posts and products. The posts and products will not be affected, only the GEO Rank Optimizer analysis data will be removed.', 'geo-rank-optimizer') );
                    ?></p>
                    <p class="small-text warning-text">
                        <span class="dashicons dashicons-warning"></span>
                        <?php echo esc_html(__('Warning: This action cannot be undone!', 'geo-rank-optimizer')); ?>
                    </p>
                </div>

                <div class="option-actions">
                    <button type="button" class="button button-danger" id="georankopt-reset-all-analysis">
                        <span class="dashicons dashicons-trash"></span>
                        <?php echo esc_html(__('Delete All Analyses', 'geo-rank-optimizer')); ?>
                    </button>
                    <button type="button" class="button button-danger" id="georankopt-reset-bot-tracker">
                        <span class="dashicons dashicons-trash"></span>
                        <?php
                        $georankopt_btn_texts = [
                            'pt_BR' => 'Apagar AI Bot Tracker',
                            'es_ES' => 'Borrar AI Bot Tracker',
                            'fr_FR' => 'Supprimer AI Bot Tracker',
                            'de_DE' => 'AI Bot Tracker löschen',
                        ];
                        echo esc_html( $georankopt_btn_texts[ $georankopt_locale ] ?? 'Delete AI Bot Tracker' );
                        ?>
                    </button>
                </div>
            </div>
        </div>

        <!-- Botão Salvar Configurações — rodapé, alinhado à direita -->
        <div class="configuracao-actions" style="text-align: right; margin-top: 24px;">
            <button type="submit" class="button button-primary geo-save-config-btn">
                <span class="dashicons dashicons-yes"></span>
                <?php echo esc_html(__('Save Settings', 'geo-rank-optimizer')); ?>
            </button>
        </div>
        </form>
    </div>
</div>

<!-- Styles moved to admin-modern.css for Material Design consistency -->

