<?php
/**
 * Template: Diagnóstico
 *
 * @package GeoIaWp
 * @subpackage Templates
 */

if (!defined('ABSPATH')) {
    exit;
}

// Definir todos os critérios de diagnóstico
$georankopt_criterios = [
    // 1. ANÁLISE ESTRUTURAL DO CONTEÚDO
    'structure' => [
        'title' => __('Content Structural Analysis', 'geo-rank-optimizer'),
        'items' => [
            'heading_hierarchy' => [
                'criterio' => __('Heading Hierarchy', 'geo-rank-optimizer'),
                'descricao' => __('Logical H1→H2→H3 sequence with no skipped levels', 'geo-rank-optimizer'),
                'metrica' => __('One H1, sufficient H2 by post length, no jumps', 'geo-rank-optimizer'),
                'impacto' => __('Clear semantic structure', 'geo-rank-optimizer'),
            ],
            'paragraph_density' => [
                'criterio' => __('Paragraph Density', 'geo-rank-optimizer'),
                'descricao' => __('Average Paragraph Length', 'geo-rank-optimizer'),
                'metrica' => __('40-100 words/paragraph', 'geo-rank-optimizer'),
                'impacto' => __('Readability and comprehension', 'geo-rank-optimizer'),
            ],
            'sentence_length' => [
                'criterio' => __('Sentence Length', 'geo-rank-optimizer'),
                'descricao' => __('Average words per sentence', 'geo-rank-optimizer'),
                'metrica' => __('15-20 ideal words', 'geo-rank-optimizer'),
                'impacto' => __('Clarity and Processing', 'geo-rank-optimizer'),
            ],
            'lists_enumerations' => [
                'criterio' => __('Lists and Enumerations', 'geo-rank-optimizer'),
                'descricao' => __('Presence of structured lists', 'geo-rank-optimizer'),
                'metrica' => __('Number of lists (UL/OL)', 'geo-rank-optimizer'),
                'impacto' => __('Information Extraction', 'geo-rank-optimizer'),
            ],
        ],
    ],
    // 2. ANÁLISE SEMÂNTICA E CONTEXTO
    'semantic' => [
        'title' => __('Semantic and Context Analysis', 'geo-rank-optimizer'),
        'items' => [
            'focus_keyword' => [
                'criterio' => __('Main Keyword', 'geo-rank-optimizer'),
                'descricao' => __('Main keyword density (1-2% ideal, with word-boundary matching)', 'geo-rank-optimizer'),
                'metrica' => __('Density 1-2%', 'geo-rank-optimizer'),
                'impacto' => __('Thematic relevance', 'geo-rank-optimizer'),
            ],
            'semantic_variations' => [
                'criterio' => __('Vocabulary Richness', 'geo-rank-optimizer'),
                'descricao' => __('Lexical diversity and co-occurrence with the main keyword', 'geo-rank-optimizer'),
                'metrica' => __('Vocabulary diversity ratio + significant co-occurring terms', 'geo-rank-optimizer'),
                'impacto' => __('Contextual Comprehension', 'geo-rank-optimizer'),
            ],
            'named_entities' => [
                'criterio' => __('Named Entities', 'geo-rank-optimizer'),
                'descricao' => __('People, places, organizations mentioned', 'geo-rank-optimizer'),
                'metrica' => __('Capitalization-based detection (compound names + acronyms)', 'geo-rank-optimizer'),
                'impacto' => __('Factual Context', 'geo-rank-optimizer'),
            ],
            'text_cohesion' => [
                'criterio' => __('Textual Cohesion', 'geo-rank-optimizer'),
                'descricao' => __('Connectives and transitions between ideas', 'geo-rank-optimizer'),
                'metrica' => __('Connectives per paragraph (≥0.5 ideal)', 'geo-rank-optimizer'),
                'impacto' => __('Logical flow', 'geo-rank-optimizer'),
            ],
            'topic_depth' => [
                'criterio' => __('Topic Depth', 'geo-rank-optimizer'),
                'descricao' => __('Complete Topic Coverage', 'geo-rank-optimizer'),
                'metrica' => __('Average depth per H2 section (≥100 words)', 'geo-rank-optimizer'),
                'impacto' => __('Topic authority', 'geo-rank-optimizer'),
            ],
        ],
    ],
    // 3. SEO TÉCNICO
    'seo_technical' => [
        'title' => __('Technical SEO', 'geo-rank-optimizer'),
        'items' => [
            'meta_title' => [
                'criterio' => __('Meta Title', 'geo-rank-optimizer'),
                'descricao' => __('Title optimized for search', 'geo-rank-optimizer'),
                'metrica' => __('50-60 characters', 'geo-rank-optimizer'),
                'impacto' => __('Proper Indexing', 'geo-rank-optimizer'),
            ],
            'meta_description' => [
                'criterio' => __('Meta Description', 'geo-rank-optimizer'),
                'descricao' => __('Summary description of the content', 'geo-rank-optimizer'),
                'metrica' => __('150-160 characters', 'geo-rank-optimizer'),
                'impacto' => __('CTR and relevance', 'geo-rank-optimizer'),
            ],
            'schema_markup' => [
                'criterio' => __('Schema Markup', 'geo-rank-optimizer'),
                'descricao' => __('JSON-LD Structured Data', 'geo-rank-optimizer'),
                'metrica' => __('BlogPosting (base) + FAQPage and HowTo if detected', 'geo-rank-optimizer'),
                'impacto' => __('Rich snippets', 'geo-rank-optimizer'),
            ],
            'open_graph' => [
                'criterio' => __('Open Graph', 'geo-rank-optimizer'),
                'descricao' => __('Social media tags', 'geo-rank-optimizer'),
                'metrica' => __('og:title, og:description, og:image', 'geo-rank-optimizer'),
                'impacto' => __('Social Sharing', 'geo-rank-optimizer'),
            ],
            'canonical_url' => [
                'criterio' => __('URL Slug Quality', 'geo-rank-optimizer'),
                'descricao' => __('Readable URL slug (words instead of numbers)', 'geo-rank-optimizer'),
                'metrica' => __('2-6 keyword-based words, max 60 chars', 'geo-rank-optimizer'),
                'impacto' => __('AI parsability of the URL', 'geo-rank-optimizer'),
            ],
        ],
    ],
    // 4. LEGIBILIDADE
    'readability' => [
        'title' => __('Readability', 'geo-rank-optimizer'),
        'items' => [
            'flesch_kincaid' => [
                'criterio' => __('Reading Complexity', 'geo-rank-optimizer'),
                'descricao' => __('Sentence and word length complexity', 'geo-rank-optimizer'),
                'metrica' => __('10-20 words/sentence + 4-7 chars/word', 'geo-rank-optimizer'),
                'impacto' => __('Content Accessibility', 'geo-rank-optimizer'),
            ],
            'active_voice' => [
                'criterio' => __('Active Voice', 'geo-rank-optimizer'),
                'descricao' => __('Use of active vs passive voice', 'geo-rank-optimizer'),
                'metrica' => __('80%+ active voice', 'geo-rank-optimizer'),
                'impacto' => __('Clarity and Engagement', 'geo-rank-optimizer'),
            ],
            'word_repetition' => [
                'criterio' => __('Word Repetition', 'geo-rank-optimizer'),
                'descricao' => __('Avoid excessive repetition', 'geo-rank-optimizer'),
                'metrica' => __('Most-frequent significant word: ≤2% of total', 'geo-rank-optimizer'),
                'impacto' => __('Text quality', 'geo-rank-optimizer'),
            ],
            'transition_words' => [
                'criterio' => __('Transition Words', 'geo-rank-optimizer'),
                'descricao' => __('Sequence and example markers', 'geo-rank-optimizer'),
                'metrica' => __('30%+ of sentences', 'geo-rank-optimizer'),
                'impacto' => __('Reading Fluency', 'geo-rank-optimizer'),
            ],
            'complex_words' => [
                'criterio' => __('Complex Words', 'geo-rank-optimizer'),
                'descricao' => __('Use of simple vocabulary', 'geo-rank-optimizer'),
                'metrica' => __('< 20% words over 8 chars (50% in DE due to compound words)', 'geo-rank-optimizer'),
                'impacto' => __('Universal Comprehension', 'geo-rank-optimizer'),
            ],
        ],
    ],
    // 5. CONTEXTO E PROFUNDIDADE
    'context' => [
        'title' => __('Context and Depth', 'geo-rank-optimizer'),
        'items' => [
            'introduction' => [
                'criterio' => __('Clear Introduction', 'geo-rank-optimizer'),
                'descricao' => __('First paragraph contextualizes the topic', 'geo-rank-optimizer'),
                'metrica' => __('Presence of hook and thesis', 'geo-rank-optimizer'),
                'impacto' => __('Initial Engagement', 'geo-rank-optimizer'),
            ],
            'conclusion' => [
                'criterio' => __('Defined Conclusion', 'geo-rank-optimizer'),
                'descricao' => __('Closing with summary or CTA', 'geo-rank-optimizer'),
                'metrica' => __('Presence of synthesis', 'geo-rank-optimizer'),
                'impacto' => __('Information retention', 'geo-rank-optimizer'),
            ],
            'internal_links' => [
                'criterio' => __('Internal Links', 'geo-rank-optimizer'),
                'descricao' => __('References to other site content', 'geo-rank-optimizer'),
                'metrica' => __('3-5 internal links', 'geo-rank-optimizer'),
                'impacto' => __('Navigation and authority', 'geo-rank-optimizer'),
            ],
            'external_links' => [
                'criterio' => __('External Links', 'geo-rank-optimizer'),
                'descricao' => __('References to reliable external sources', 'geo-rank-optimizer'),
                'metrica' => __('2-4 external links', 'geo-rank-optimizer'),
                'impacto' => __('Credibility', 'geo-rank-optimizer'),
            ],
            'examples' => [
                'criterio' => __('Practical Examples', 'geo-rank-optimizer'),
                'descricao' => __('Use cases and demonstrations', 'geo-rank-optimizer'),
                'metrica' => __('Examples per paragraph (≥0.4 ideal)', 'geo-rank-optimizer'),
                'impacto' => __('Applied Comprehension', 'geo-rank-optimizer'),
            ],
        ],
    ],
    // 6. OTIMIZAÇÃO PARA BUSCA GENERATIVA
    'generative_search' => [
        'title' => __('Generative Search Optimization', 'geo-rank-optimizer'),
        'items' => [
            'quick_answer' => [
                'criterio' => __('Opening Length', 'geo-rank-optimizer'),
                'descricao' => __('First paragraph has the ideal extraction window (40-80 words)', 'geo-rank-optimizer'),
                'metrica' => __('40-80 initial words', 'geo-rank-optimizer'),
                'impacto' => __('Citation in ChatGPT/Perplexity', 'geo-rank-optimizer'),
            ],
            'answer_nugget_density' => [
                'criterio' => __('Answer Nugget Density', 'geo-rank-optimizer'),
                'descricao' => __('Density of direct answers in the content', 'geo-rank-optimizer'),
                'metrica' => __('4+ paragraphs with structured definitions', 'geo-rank-optimizer'),
                'impacto' => __('Multiple AI citations', 'geo-rank-optimizer'),
            ],
            'answer_clarity' => [
                'criterio' => __('Answer Clarity', 'geo-rank-optimizer'),
                'descricao' => __('Answers in 1-3 objective sentences', 'geo-rank-optimizer'),
                'metrica' => __('1-3 sentences per answer', 'geo-rank-optimizer'),
                'impacto' => __('Accurate Extraction by AI', 'geo-rank-optimizer'),
            ],
            'direct_answer' => [
                'criterio' => __('Opening Definition Pattern', 'geo-rank-optimizer'),
                'descricao' => __('First sentence uses a definition pattern: "[Topic] is/means..."', 'geo-rank-optimizer'),
                'metrica' => __('Presence of objective answer', 'geo-rank-optimizer'),
                'impacto' => __('Featured snippet', 'geo-rank-optimizer'),
            ],
            'faq_structure' => [
                'criterio' => __('FAQ Structure', 'geo-rank-optimizer'),
                'descricao' => __('Formatted questions and answers', 'geo-rank-optimizer'),
                'metrica' => __('Q&A presence', 'geo-rank-optimizer'),
                'impacto' => __('People Also Ask', 'geo-rank-optimizer'),
            ],
            'definitions' => [
                'criterio' => __('Clear Definitions', 'geo-rank-optimizer'),
                'descricao' => __('Terms defined explicitly', 'geo-rank-optimizer'),
                'metrica' => __('% of H2/H3 sections containing a definition pattern', 'geo-rank-optimizer'),
                'impacto' => __('Knowledge Panel', 'geo-rank-optimizer'),
            ],
            'step_by_step' => [
                'criterio' => __('Step by Step', 'geo-rank-optimizer'),
                'descricao' => __('Numbered instructions', 'geo-rank-optimizer'),
                'metrica' => __('Presence of ordered lists', 'geo-rank-optimizer'),
                'impacto' => __('How-to Snippets', 'geo-rank-optimizer'),
            ],
            'summary' => [
                'criterio' => __('Summary/TL;DR', 'geo-rank-optimizer'),
                'descricao' => __('Content summary', 'geo-rank-optimizer'),
                'metrica' => __('Presence of summary', 'geo-rank-optimizer'),
                'impacto' => __('AI Citation', 'geo-rank-optimizer'),
            ],
        ],
    ],
    // 7. FORMATAÇÃO TÉCNICA
    'technical_formatting' => [
        'title' => __('Technical Formatting', 'geo-rank-optimizer'),
        'items' => [
            'images' => [
                'criterio' => __('Optimized Images', 'geo-rank-optimizer'),
                'descricao' => __('Alt text on all images', 'geo-rank-optimizer'),
                'metrica' => __('100% with alt text', 'geo-rank-optimizer'),
                'impacto' => __('Accessibility and SEO', 'geo-rank-optimizer'),
            ],
            'videos' => [
                'criterio' => __('Embedded Videos', 'geo-rank-optimizer'),
                'descricao' => __('Embedded video presence', 'geo-rank-optimizer'),
                'metrica' => __('iframe/video tag or YouTube/Vimeo URL', 'geo-rank-optimizer'),
                'impacto' => __('Multimedia Engagement', 'geo-rank-optimizer'),
            ],
            'code_formatting' => [
                'criterio' => __('Code Formatting', 'geo-rank-optimizer'),
                'descricao' => __('Code wrapped in <pre>/<code>', 'geo-rank-optimizer'),
                'metrica' => __('Use of <pre>/<code> for code blocks', 'geo-rank-optimizer'),
                'impacto' => __('Technical Readability', 'geo-rank-optimizer'),
            ],
            'tables' => [
                'criterio' => __('Structured Tables', 'geo-rank-optimizer'),
                'descricao' => __('Tabular data with headers', 'geo-rank-optimizer'),
                'metrica' => __('Table with header row (<th>)', 'geo-rank-optimizer'),
                'impacto' => __('Data Extraction', 'geo-rank-optimizer'),
            ],
            'blockquotes' => [
                'criterio' => __('Blockquotes', 'geo-rank-optimizer'),
                'descricao' => __('Quoted citations from sources', 'geo-rank-optimizer'),
                'metrica' => __('≥2 blockquotes for max score', 'geo-rank-optimizer'),
                'impacto' => __('Idea attribution', 'geo-rank-optimizer'),
            ],
        ],
    ],
    // 8. AUTORIDADE E CONFIABILIDADE
    'authority' => [
        'title' => __('Authority and Trustworthiness', 'geo-rank-optimizer'),
        'items' => [
            'author_info' => [
                'criterio' => __('Author Identified', 'geo-rank-optimizer'),
                'descricao' => __('Visible author information', 'geo-rank-optimizer'),
                'metrica' => __('Author bio', 'geo-rank-optimizer'),
                'impacto' => __('E-E-A-T (Experience)', 'geo-rank-optimizer'),
            ],
            'publish_date' => [
                'criterio' => __('Publication Date', 'geo-rank-optimizer'),
                'descricao' => __('Original publication age', 'geo-rank-optimizer'),
                'metrica' => __('Up to 1 year is fresh', 'geo-rank-optimizer'),
                'impacto' => __('Topicality', 'geo-rank-optimizer'),
            ],
            'update_date' => [
                'criterio' => __('Last Update', 'geo-rank-optimizer'),
                'descricao' => __('Days since last edit', 'geo-rank-optimizer'),
                'metrica' => __('≤30 days ideal', 'geo-rank-optimizer'),
                'impacto' => __('Temporal relevance', 'geo-rank-optimizer'),
            ],
            'sources_cited' => [
                'criterio' => __('Cited Sources', 'geo-rank-optimizer'),
                'descricao' => __('References to reliable sources', 'geo-rank-optimizer'),
                'metrica' => __('≥3 sources with anchor text', 'geo-rank-optimizer'),
                'impacto' => __('Reliability', 'geo-rank-optimizer'),
            ],
            'disclaimers' => [
                'criterio' => __('Disclaimers/Warnings', 'geo-rank-optimizer'),
                'descricao' => __('Legal notices when necessary', 'geo-rank-optimizer'),
                'metrica' => __('Appropriate presence', 'geo-rank-optimizer'),
                'impacto' => __('Responsibility', 'geo-rank-optimizer'),
            ],
        ],
    ],
];
?>

<div class="georankopt-diagnostico">
    <div class="diagnostico-header">
        <h2><?php echo esc_html(__('Post Diagnostics & Optimization', 'geo-rank-optimizer')); ?></h2>
        <p><?php echo esc_html(__('Select a post to view detailed analysis with all AI optimization criteria', 'geo-rank-optimizer')); ?></p>
    </div>

    <div class="diagnostico-container">
        <!-- Filtros e Seletor de Post -->
        <div class="diagnostico-selector">
            <div class="selector-group filter-group">
                <label for="georankopt-status-filter">
                    <?php echo esc_html(__('Filter by Status:', 'geo-rank-optimizer')); ?>
                </label>
                <select id="georankopt-status-filter">
                    <option value=""><?php echo esc_html(__('All posts', 'geo-rank-optimizer')); ?></option>
                    <option value="analyzed-excellent"><?php echo esc_html(__('Analyzed / Excellent (80+)', 'geo-rank-optimizer')); ?></option>
                    <option value="analyzed-good"><?php echo esc_html(__('Analyzed / Good (50-79)', 'geo-rank-optimizer')); ?></option>
                    <option value="analyzed-needs-improvement"><?php echo esc_html(__('Analyzed / Need Improvement (<50)', 'geo-rank-optimizer')); ?></option>
                    <option value="not-analyzed"><?php echo esc_html(__('Not Analyzed', 'geo-rank-optimizer')); ?></option>
                </select>
            </div>

            <div class="selector-group post-group" style="flex:1;">
                <label for="georankopt-post-select">
                    <?php echo esc_html(__('Select Post:', 'geo-rank-optimizer')); ?>
                </label>
                <select id="georankopt-post-select">
                <option value=""><?php echo esc_html(__('Choose a post...', 'geo-rank-optimizer')); ?></option>
                <?php
                $georankopt_posts = get_posts([
                    'post_type' => 'post',
                    'posts_per_page' => -1,
                    'orderby' => 'date',
                    'order' => 'DESC'
                ]);

                foreach ($georankopt_posts as $georankopt_post) {
                    $georankopt_score = get_post_meta($georankopt_post->ID, '_georankopt_ai_score', true);
                    $georankopt_score_int = intval($georankopt_score);
                    $georankopt_score_text = $georankopt_score ? " (Score: {$georankopt_score}/100)" : ' (Not analyzed)';
                    if ( ! $georankopt_score ) {
                        $georankopt_data_status = 'not-analyzed';
                    } elseif ( $georankopt_score_int >= 80 ) {
                        $georankopt_data_status = 'analyzed-excellent';
                    } elseif ( $georankopt_score_int >= 50 ) {
                        $georankopt_data_status = 'analyzed-good';
                    } else {
                        $georankopt_data_status = 'analyzed-needs-improvement';
                    }
                    printf(
                        '<option value="%d" data-status="%s" data-edit="%s" data-url="%s" data-pro-applied="%s">%s%s</option>',
                        intval($georankopt_post->ID),
                        esc_attr($georankopt_data_status),
                        esc_url(get_edit_post_link($georankopt_post->ID, 'raw')),
                        esc_url(get_permalink($georankopt_post->ID)),
                        esc_attr(get_post_meta($georankopt_post->ID, '_georankopt_pro_applied', true)),
                        esc_html($georankopt_post->post_title),
                        esc_html($georankopt_score_text)
                    );
                }
                ?>
                </select>
            </div>
        </div>

        <!-- Análise Detalhada -->
        <div class="diagnostico-analysis" id="georankopt-analysis" style="display: none;">
            <!-- Score Geral -->
            <div class="analysis-section score-section">
                <h3><?php echo esc_html(__('Overall Score', 'geo-rank-optimizer')); ?></h3>
                <div class="score-display">
                    <div class="score-circle">
                        <span class="score-value" id="analysis-score">0</span>
                        <span class="score-max">/100</span>
                    </div>
                    <div class="score-details">
                        <p class="score-status" id="analysis-status"></p>
                        <p class="score-date" id="analysis-date"></p>
                        <p id="geo-pro-applied-badge" style="display:none;"></p>
                    </div>
                </div>
            </div>

            <!-- Tabela de Critérios -->
            <div class="analysis-section criterios-section">
                <h3><?php echo esc_html(__('Diagnostic Criteria for AI Optimization', 'geo-rank-optimizer')); ?></h3>
                
                <?php foreach ($georankopt_criterios as $georankopt_category_key => $georankopt_category) : ?>
                <div class="criterios-category">
                    <h4><?php echo esc_html($georankopt_category['title']); ?></h4>
                    <table class="criterios-table widefat striped">
                        <thead>
                            <tr>
                                <th><?php echo esc_html(__('Criterion', 'geo-rank-optimizer')); ?></th>
                                <th><?php echo esc_html(__('Description', 'geo-rank-optimizer')); ?></th>
                                <th><?php echo esc_html(__('Metric', 'geo-rank-optimizer')); ?></th>
                                <th><?php echo esc_html(__('Impact for AI', 'geo-rank-optimizer')); ?></th>
                                <th class="pontuacao-col"><?php echo esc_html(__('Score', 'geo-rank-optimizer')); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($georankopt_category['items'] as $georankopt_item_key => $georankopt_item) : ?>
                            <tr data-criterio="<?php echo esc_attr($georankopt_category_key . '_' . $georankopt_item_key); ?>">
                                <td class="criterio-nome"><strong><?php echo esc_html($georankopt_item['criterio']); ?></strong></td>
                                <td class="criterio-descricao"><?php echo esc_html($georankopt_item['descricao']); ?></td>
                                <td class="criterio-metrica"><?php echo esc_html($georankopt_item['metrica']); ?></td>
                                <td class="criterio-impacto"><?php echo esc_html($georankopt_item['impacto']); ?></td>
                                <td class="criterio-pontuacao">
                                    <span class="pontuacao-valor" data-key="<?php echo esc_attr($georankopt_category_key . '_' . $georankopt_item_key); ?>">-</span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Recomendações -->
            <div class="analysis-section recommendations-section" id="recomendacoes">
                <div class="recommendations-header">
                    <h3><?php echo esc_html(__('Recommendations', 'geo-rank-optimizer')); ?></h3>
                    <div class="recommendations-filters">
                        <label class="filter-checkbox">
                            <input type="checkbox" id="filter-critical" checked>
                            <span class="filter-label critical">🔴 <?php echo esc_html(__('Reviews', 'geo-rank-optimizer')); ?> (<span id="count-critical">0</span>)</span>
                        </label>
                        <label class="filter-checkbox">
                            <input type="checkbox" id="filter-important" checked>
                            <span class="filter-label important">🟠 <?php echo esc_html(__('Important', 'geo-rank-optimizer')); ?> (<span id="count-important">0</span>)</span>
                        </label>
                        <label class="filter-checkbox">
                            <input type="checkbox" id="filter-suggestion" checked>
                            <span class="filter-label suggestion">🟢 <?php echo esc_html(__('Suggestions', 'geo-rank-optimizer')); ?> (<span id="count-suggestion">0</span>)</span>
                        </label>
                    </div>
                </div>

                <div class="recommendations-grid">
                    <!-- Críticas -->
                    <div class="recommendations-column" id="critical-column">
                        <div class="column-header critical">
                            <span class="column-icon">🔴</span>
                            <span class="column-title"><?php echo esc_html(__('Reviews', 'geo-rank-optimizer')); ?></span>
                            <span class="column-count" id="critical-count">0</span>
                        </div>
                        <ul class="recommendations-list" id="critical-list"></ul>
                    </div>

                    <!-- Importantes -->
                    <div class="recommendations-column" id="important-column">
                        <div class="column-header important">
                            <span class="column-icon">🟠</span>
                            <span class="column-title"><?php echo esc_html(__('Important', 'geo-rank-optimizer')); ?></span>
                            <span class="column-count" id="important-count">0</span>
                        </div>
                        <ul class="recommendations-list" id="important-list"></ul>
                    </div>

                    <!-- Sugestões -->
                    <div class="recommendations-column" id="suggestion-column">
                        <div class="column-header suggestion">
                            <span class="column-icon">🟢</span>
                            <span class="column-title"><?php echo esc_html(__('Suggestions', 'geo-rank-optimizer')); ?></span>
                            <span class="column-count" id="suggestion-count">0</span>
                        </div>
                        <ul class="recommendations-list" id="suggestion-list"></ul>
                    </div>
                </div>
            </div>

            <!-- Ações -->
            <div class="analysis-actions" style="display:none;">
                <button type="button" class="button button-primary georankopt-analyze-btn" id="georankopt-reanalyze" data-post-id="">
                    <span class="dashicons dashicons-update"></span>
                    <?php echo esc_html(__('Analyze Again', 'geo-rank-optimizer')); ?>
                </button>
                <a href="#" id="geo-action-edit-post" class="button button-primary geo-btn-edit-action" target="_blank" rel="noopener">
                    <span class="dashicons dashicons-edit"></span>
                    <?php echo esc_html(__('Edit Post', 'geo-rank-optimizer')); ?>
                </a>
                <a href="#" id="geo-action-view-post" class="button button-primary geo-btn-view-action" target="_blank" rel="noopener">
                    <span class="dashicons dashicons-visibility"></span>
                    <?php echo esc_html(__('View Post', 'geo-rank-optimizer')); ?>
                </a>
            </div>
        </div>

        <!-- Mensagem de Carregamento -->
        <div class="diagnostico-loading" id="georankopt-loading" style="display: none;">
            <div class="geo-loader-ring">
                <div></div><div></div><div></div><div></div>
            </div>
            <p class="geo-loader-text"><?php echo esc_html(__('Loading analysis...', 'geo-rank-optimizer')); ?></p>
        </div>

        <!-- Mensagem de Erro -->
        <div class="diagnostico-error" id="georankopt-error" style="display: none;">
            <p class="error-message"></p>
            <div id="geo-error-analyze-btn-wrap" style="display:none;margin-top:10px;">
                <button type="button" class="geo-diag-btn geo-diag-btn--boost georankopt-analyze-btn" id="geo-error-analyze-btn">
                    <span class="dashicons dashicons-chart-bar"></span>
                    <?php esc_html_e('GEO: Analyze Now', 'geo-rank-optimizer'); ?>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Styles moved to admin-modern.css for Material Design consistency -->


