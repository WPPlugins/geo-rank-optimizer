<?php
/**
 * Classe de otimização para IA com sistema de pesos GEO
 *
 * @package GeoIaWp
 * @subpackage Optimizer
 * @author Alex Barbosa
 */

namespace GeoRankOpt\Optimizer;

/**
 * Classe responsável pela análise e otimização de conteúdo para IA
 * Implementa sistema de pesos baseado em importância para GEO
 */
class GeoIaWpAiOptimizer {

    /**
     * Instância única da classe
     *
     * @var GeoIaWpAiOptimizer
     */
    private static $instance = null;

    /**
     * Pesos das categorias para GEO (total = 100)
     *
     * @var array
     */
    private $category_weights = [
        'generative_search' => 25,    // Busca Generativa - Maior peso
        'structure' => 20,            // Estrutura
        'semantic' => 15,             // Semântica
        'readability' => 12,          // Legibilidade
        'context' => 10,              // Contexto
        'authority' => 8,             // Autoridade
        'technical_formatting' => 5,  // Formatação Técnica
        'seo_technical' => 5          // SEO Técnico
    ];

    /**
     * Mapa de chaves de issues para msgids de tradução.
     *
     * @var array
     */
    private $issue_translation_keys = [
        'multiple_h1'              => ['message' => 'Multiple H1 detected',                         'description' => 'Keep only one H1 — multiple H1s break AI topic mapping'],
        'heading_jumps'            => ['message' => 'Heading hierarchy has jumps',                  'description' => 'Found heading levels skipping (e.g., H2 → H4) — keep H1→H2→H3 in sequence so AI can map topic structure'],
        'h2_too_few'               => ['message' => 'Not enough H2 headings for content length',    'description' => 'Long posts need more sections — add H2 headings to break content into scannable parts'],
        'paragraphs_too_long'      => ['message' => 'Paragraphs too long',                          'description' => 'Blocks over 100 words reduce AI extraction — split into shorter units'],
        'sentences_too_long'       => ['message' => 'Sentences too long',                           'description' => 'Sentences over 20 words lower readability scores — aim for 15-20'],
        'add_lists'                => ['message' => 'Add structured lists',                         'description' => 'Bullet and numbered lists are extracted 3x more often by AI engines'],
        'high_keyword_density'     => ['message' => 'High keyword density',                         'description' => 'Above 2% triggers spam filters — vary terms to keep 1-2% density'],
        'meta_description_missing' => ['message' => 'Meta description missing',                     'description' => 'Write 150-160 chars — AI uses this as the primary content summary'],
        'add_internal_links'       => ['message' => 'Add internal links',                           'description' => 'At least 3 internal links signal topical depth to search engines'],
        'quick_answer_too_long'    => ['message' => 'Opening paragraph too long',                    'description' => 'First paragraph over 80 words — AI prefers concise 40-80 word openings'],
        'quick_answer_too_short'   => ['message' => 'Opening paragraph too short',                   'description' => 'First paragraph under 40 words — expand to give AI enough context'],
        'quick_answer_missing'     => ['message' => 'Opening paragraph missing',                     'description' => 'Add a 40-80 word answer at the top — this is the AI extraction window'],
        'low_answer_density'       => ['message' => 'Low answer density',                           'description' => 'Add structured definitions — "[Term] is/means [explanation]" per section'],
        'quick_answer_many_sent'   => ['message' => 'Answer clarity: too many sentences upfront',  'description' => 'Opening has 4+ sentences — reduce to 1-3 for cleaner AI extraction'],
    ];

    /**
     * Mapa de chaves de critérios para msgids de tradução.
     *
     * @var array
     */
    private $criterion_translation_keys = [
        'structure' => [
            'heading_hierarchy'  => ['message' => 'Inappropriate heading hierarchy',      'description' => 'Use 1 H1 and at least 2 H2 — AIs map topics through heading structure',  'impact' => 6],
            'paragraph_density'  => ['message' => 'Paragraphs outside ideal size',        'description' => 'Paragraphs over 100 words lose AI attention — aim for 40-100 words',     'impact' => 4],
            'sentence_length'    => ['message' => 'Sentences too long',                   'description' => 'Sentences over 20 words drop readability — keep between 15-20 words',    'impact' => 3],
            'lists_enumerations' => ['message' => 'Structured lists are missing',         'description' => 'Bullet/numbered lists are extracted 3x more often by AI answer engines', 'impact' => 4],
        ],
        'semantic' => [
            'focus_keyword'       => ['message' => 'Inadequate keyword density',           'description' => 'Keyword absent or above 2% — vary terms and keep density at 1-2%',       'impact' => 5],
            'semantic_variations' => ['message' => 'Low vocabulary richness',              'description' => 'Repetitive vocabulary signals thin content — use synonyms and related terms', 'impact' => 4],
            'named_entities'      => ['message' => 'Few named entities',                  'description' => 'Cite people, places, and organizations — entities boost topical authority', 'impact' => 3],
            'text_cohesion'       => ['message' => 'Low textual cohesion',                'description' => 'Add connectives (therefore, however, moreover) to link ideas between paragraphs', 'impact' => 3],
            'topic_depth'         => ['message' => 'Superficial Topic Coverage',          'description' => 'Sections under 100 words signal shallow coverage — expand key subtopics', 'impact' => 5],
        ],
        'seo_technical' => [
            'meta_title'        => ['message' => 'Inadequate SEO title',                  'description' => 'Title under 50 or over 60 chars — include the keyword within that range', 'impact' => 7],
            'meta_description'  => ['message' => 'Meta description missing or too short', 'description' => 'Write 150-160 chars — AI uses meta description as the content preview',   'impact' => 6],
            'schema_markup'     => ['message' => 'Schema Markup not configured',          'description' => 'Add BlogPosting JSON-LD — structured data doubles AI citation chances',   'impact' => 5],
            'open_graph'        => ['message' => 'Missing Open Graph tags',               'description' => 'Missing OG title, description, or image reduces social and AI visibility', 'impact' => 3],
            'canonical_url'     => ['message' => 'URL not optimized',                     'description' => 'Use a 2-6 word slug with the main keyword — avoid numeric or long URLs',  'impact' => 4],
        ],
        'readability' => [
            'flesch_kincaid'  => ['message' => 'Text difficult to read',                  'description' => 'Long words and sentences reduce AI extractability — simplify the phrasing', 'impact' => 5],
            'active_voice'    => ['message' => 'Excessive passive voice',                 'description' => 'Over 30% passive constructions — rewrite key sentences in active voice',   'impact' => 3],
            'word_repetition' => ['message' => 'Excessive word repetition',               'description' => 'Same word appears too often — use synonyms to signal vocabulary depth',    'impact' => 3],
            'transition_words'=> ['message' => 'Few transition words',                    'description' => 'Add sequence and example markers (first, next, for example, in summary) to guide reader flow',    'impact' => 3],
            'complex_words'   => ['message' => 'Too many long words',                     'description' => 'Over 40% of words exceed 8 characters — replace with shorter alternatives', 'impact' => 3],
        ],
        'context' => [
            'introduction'   => ['message' => 'Weak introduction',                        'description' => 'First paragraph under 50 words — give AI enough context from the start',  'impact' => 4],
            'conclusion'     => ['message' => 'Missing or weak conclusion',               'description' => 'Add a conclusion heading or closing paragraph to signal content closure',  'impact' => 4],
            'internal_links' => ['message' => 'Few internal links',                       'description' => 'Add 3-5 internal links — they signal topical depth to crawlers and AIs',  'impact' => 4],
            'external_links' => ['message' => 'No external links',                        'description' => 'Cite 2-4 external sources with real anchor text — not image-only links',  'impact' => 3],
            'examples'       => ['message' => 'Practical examples are missing',           'description' => 'Add "for example" or "such as" — concrete examples increase citability',  'impact' => 4],
        ],
        'generative_search' => [
            'direct_answer' => ['message' => 'Opening sentence is not a definition',         'description' => 'First sentence must answer the title — "[Topic] is/means [explanation]"', 'impact' => 7],
            'faq_structure' => ['message' => 'No FAQ structure',                          'description' => 'Add H2 questions with direct answers — FAQ feeds People Also Ask directly', 'impact' => 5],
            'definitions'   => ['message' => 'Missing definitions',                       'description' => 'Each section should define its key term — "[Term] is [clear explanation]"', 'impact' => 4],
            'step_by_step'  => ['message' => 'No step-by-step instructions',             'description' => 'Add a numbered list for processes — AIs extract ordered steps as answers', 'impact' => 4],
            'summary'       => ['message' => 'No summary or TL;DR',                      'description' => 'Add a TL;DR heading or summary block — AI extracts these as quick answers', 'impact' => 3],
        ],
        'technical_formatting' => [
            'images'          => ['message' => 'Images without alt text',                 'description' => 'Every image needs descriptive alt text — AIs cannot read images without it', 'impact' => 5],
            'videos'          => ['message' => 'No embedded videos',                      'description' => 'Videos increase dwell time and signal rich content to ranking algorithms',  'impact' => 2],
            'code_formatting' => ['message' => 'Poorly formatted code',                   'description' => 'Wrap code in <pre><code> blocks — unformatted code is ignored by crawlers', 'impact' => 3],
            'tables'          => ['message' => 'Data without tables',                     'description' => 'Tabular data is highly extractable — AIs parse tables as structured facts', 'impact' => 4],
            'blockquotes'     => ['message' => 'No blockquotes',                          'description' => 'Use blockquotes for key claims — they signal high-priority content to AIs', 'impact' => 2],
        ],
        'authority' => [
            'author_info'   => ['message' => 'Incomplete author information',             'description' => 'Add author name and bio over 50 chars — E-E-A-T requires visible expertise', 'impact' => 5],
            'publish_date'  => ['message' => 'Content published over 2 years ago',        'description' => 'Content over 2 years old scores lower — consider a refresh or update',     'impact' => 3],
            'update_date'   => ['message' => 'Weak freshness signals for AI re-crawling',  'description' => 'AI agents (Gemini, ChatGPT, Claude) decide re-crawl from post_modified + dateModified in JSON-LD — keep both recent and structured', 'impact' => 4],
            'sources_cited' => ['message' => 'Uncited sources',                           'description' => 'Cite at least 3 external sources with visible anchor text — not image links', 'impact' => 5],
            'disclaimers'   => ['message' => 'Legal notices missing',                     'description' => 'Add disclaimers for medical, financial, or legal content when applicable',   'impact' => 2],
        ],
    ];


    /**
     * Translation map — uses literal strings so the i18n parser can extract them.
     * Called once and cached.
     *
     * @return array<string, string> English string => translated string
     */
    private static function get_translation_map(): array {
        static $map = null;
        if ( null !== $map ) { return $map; }
        $map = [
            'Above 2% triggers spam filters — vary terms to keep 1-2% density' => __( 'Above 2% triggers spam filters — vary terms to keep 1-2% density', 'geo-rank-optimizer' ),
            'Add "for example" or "such as" — concrete examples increase citability' => __( 'Add "for example" or "such as" — concrete examples increase citability', 'geo-rank-optimizer' ),
            'Add 3-5 internal links — they signal topical depth to crawlers and AIs' => __( 'Add 3-5 internal links — they signal topical depth to crawlers and AIs', 'geo-rank-optimizer' ),
            'Add BlogPosting JSON-LD — structured data doubles AI citation chances' => __( 'Add BlogPosting JSON-LD — structured data doubles AI citation chances', 'geo-rank-optimizer' ),
            'Add H2 questions with direct answers — FAQ feeds People Also Ask directly' => __( 'Add H2 questions with direct answers — FAQ feeds People Also Ask directly', 'geo-rank-optimizer' ),
            'Add a 40-80 word answer at the top — this is the AI extraction window' => __( 'Add a 40-80 word answer at the top — this is the AI extraction window', 'geo-rank-optimizer' ),
            'Add a TL;DR heading or summary block — AI extracts these as quick answers' => __( 'Add a TL;DR heading or summary block — AI extracts these as quick answers', 'geo-rank-optimizer' ),
            'Add a conclusion heading or closing paragraph to signal content closure' => __( 'Add a conclusion heading or closing paragraph to signal content closure', 'geo-rank-optimizer' ),
            'Add a numbered list for processes — AIs extract ordered steps as answers' => __( 'Add a numbered list for processes — AIs extract ordered steps as answers', 'geo-rank-optimizer' ),
            'Add author name and bio over 50 chars — E-E-A-T requires visible expertise' => __( 'Add author name and bio over 50 chars — E-E-A-T requires visible expertise', 'geo-rank-optimizer' ),
            'Add blockquotes for citations or code blocks if the topic is technical' => __( 'Add blockquotes for citations or code blocks if the topic is technical', 'geo-rank-optimizer' ),
            'Add connectives (therefore, however, moreover) to link ideas between paragraphs' => __( 'Add connectives (therefore, however, moreover) to link ideas between paragraphs', 'geo-rank-optimizer' ),
            'Add sequence and example markers (first, next, for example, in summary) to guide reader flow' => __( 'Add sequence and example markers (first, next, for example, in summary) to guide reader flow', 'geo-rank-optimizer' ),
            'Add disclaimers for medical, financial, or legal content when applicable' => __( 'Add disclaimers for medical, financial, or legal content when applicable', 'geo-rank-optimizer' ),
            'Add internal links' => __( 'Add internal links', 'geo-rank-optimizer' ),
            'Add structured definitions — "[Term] is/means [explanation]" per section' => __( 'Add structured definitions — "[Term] is/means [explanation]" per section', 'geo-rank-optimizer' ),
            'Add structured lists' => __( 'Add structured lists', 'geo-rank-optimizer' ),
            'At least 3 internal links signal topical depth to search engines' => __( 'At least 3 internal links signal topical depth to search engines', 'geo-rank-optimizer' ),
            'Blocks over 100 words reduce AI extraction — split into shorter units' => __( 'Blocks over 100 words reduce AI extraction — split into shorter units', 'geo-rank-optimizer' ),
            'Bullet and numbered lists are extracted 3x more often by AI engines' => __( 'Bullet and numbered lists are extracted 3x more often by AI engines', 'geo-rank-optimizer' ),
            'Bullet/numbered lists are extracted 3x more often by AI answer engines' => __( 'Bullet/numbered lists are extracted 3x more often by AI answer engines', 'geo-rank-optimizer' ),
            'Cite 2-4 external sources with real anchor text — not image-only links' => __( 'Cite 2-4 external sources with real anchor text — not image-only links', 'geo-rank-optimizer' ),
            'Cite at least 3 external sources with visible anchor text — not image links' => __( 'Cite at least 3 external sources with visible anchor text — not image links', 'geo-rank-optimizer' ),
            'Cite people, places, and organizations — entities boost topical authority' => __( 'Cite people, places, and organizations — entities boost topical authority', 'geo-rank-optimizer' ),
            'Weak freshness signals for AI re-crawling' => __( 'Weak freshness signals for AI re-crawling', 'geo-rank-optimizer' ),
            'Content over 2 years old scores lower — consider a refresh or update' => __( 'Content over 2 years old scores lower — consider a refresh or update', 'geo-rank-optimizer' ),
            'Content published over 2 years ago' => __( 'Content published over 2 years ago', 'geo-rank-optimizer' ),
            'Data without tables' => __( 'Data without tables', 'geo-rank-optimizer' ),
            'Each section should define its key term — "[Term] is [clear explanation]"' => __( 'Each section should define its key term — "[Term] is [clear explanation]"', 'geo-rank-optimizer' ),
            'Every image needs descriptive alt text — AIs cannot read images without it' => __( 'Every image needs descriptive alt text — AIs cannot read images without it', 'geo-rank-optimizer' ),
            'Excessive passive voice' => __( 'Excessive passive voice', 'geo-rank-optimizer' ),
            'Excessive word repetition' => __( 'Excessive word repetition', 'geo-rank-optimizer' ),
            'Few internal links' => __( 'Few internal links', 'geo-rank-optimizer' ),
            'Few named entities' => __( 'Few named entities', 'geo-rank-optimizer' ),
            'Few transition words' => __( 'Few transition words', 'geo-rank-optimizer' ),
            'First paragraph over 80 words — AI prefers concise 40-80 word openings' => __( 'First paragraph over 80 words — AI prefers concise 40-80 word openings', 'geo-rank-optimizer' ),
            'First paragraph under 40 words — expand to give AI enough context' => __( 'First paragraph under 40 words — expand to give AI enough context', 'geo-rank-optimizer' ),
            'First paragraph under 50 words — give AI enough context from the start' => __( 'First paragraph under 50 words — give AI enough context from the start', 'geo-rank-optimizer' ),
            'First sentence must answer the title — "[Topic] is/means [explanation]"' => __( 'First sentence must answer the title — "[Topic] is/means [explanation]"', 'geo-rank-optimizer' ),
            'High keyword density' => __( 'High keyword density', 'geo-rank-optimizer' ),
            'Images without alt text' => __( 'Images without alt text', 'geo-rank-optimizer' ),
            'Inadequate SEO title' => __( 'Inadequate SEO title', 'geo-rank-optimizer' ),
            'Inadequate keyword density' => __( 'Inadequate keyword density', 'geo-rank-optimizer' ),
            'Inappropriate heading hierarchy' => __( 'Inappropriate heading hierarchy', 'geo-rank-optimizer' ),
            'Incomplete author information' => __( 'Incomplete author information', 'geo-rank-optimizer' ),
            'Keep only one H1 — multiple H1s break AI topic mapping' => __( 'Keep only one H1 — multiple H1s break AI topic mapping', 'geo-rank-optimizer' ),
            'Keyword absent or above 2% — vary terms and keep density at 1-2%' => __( 'Keyword absent or above 2% — vary terms and keep density at 1-2%', 'geo-rank-optimizer' ),
            'Last update over 30 days ago — AIs prefer fresh, recently reviewed content' => __( 'Last update over 30 days ago — AIs prefer fresh, recently reviewed content', 'geo-rank-optimizer' ),
            'AI agents (Gemini, ChatGPT, Claude) decide re-crawl from post_modified + dateModified in JSON-LD — keep both recent and structured' => __( 'AI agents (Gemini, ChatGPT, Claude) decide re-crawl from post_modified + dateModified in JSON-LD — keep both recent and structured', 'geo-rank-optimizer' ),
            'Legal notices missing' => __( 'Legal notices missing', 'geo-rank-optimizer' ),
            'Long words and sentences reduce AI extractability — simplify the phrasing' => __( 'Long words and sentences reduce AI extractability — simplify the phrasing', 'geo-rank-optimizer' ),
            'Low answer density' => __( 'Low answer density', 'geo-rank-optimizer' ),
            'Low textual cohesion' => __( 'Low textual cohesion', 'geo-rank-optimizer' ),
            'Low vocabulary richness' => __( 'Low vocabulary richness', 'geo-rank-optimizer' ),
            'Meta description missing' => __( 'Meta description missing', 'geo-rank-optimizer' ),
            'Meta description missing or too short' => __( 'Meta description missing or too short', 'geo-rank-optimizer' ),
            'Missing OG title, description, or image reduces social and AI visibility' => __( 'Missing OG title, description, or image reduces social and AI visibility', 'geo-rank-optimizer' ),
            'Missing Open Graph tags' => __( 'Missing Open Graph tags', 'geo-rank-optimizer' ),
            'Missing definitions' => __( 'Missing definitions', 'geo-rank-optimizer' ),
            'Missing or weak conclusion' => __( 'Missing or weak conclusion', 'geo-rank-optimizer' ),
            'Multiple H1 detected' => __( 'Multiple H1 detected', 'geo-rank-optimizer' ),
            'No FAQ structure' => __( 'No FAQ structure', 'geo-rank-optimizer' ),
            'No blockquotes' => __( 'No blockquotes', 'geo-rank-optimizer' ),
            'No code blocks or quotes' => __( 'No code blocks or quotes', 'geo-rank-optimizer' ),
            'Opening sentence is not a definition' => __( 'Opening sentence is not a definition', 'geo-rank-optimizer' ),
            'No embedded videos' => __( 'No embedded videos', 'geo-rank-optimizer' ),
            'No external links' => __( 'No external links', 'geo-rank-optimizer' ),
            'No step-by-step instructions' => __( 'No step-by-step instructions', 'geo-rank-optimizer' ),
            'No summary or TL;DR' => __( 'No summary or TL;DR', 'geo-rank-optimizer' ),
            'Opening has 4+ sentences — reduce to 1-3 for cleaner AI extraction' => __( 'Opening has 4+ sentences — reduce to 1-3 for cleaner AI extraction', 'geo-rank-optimizer' ),
            'Over 30% passive constructions — rewrite key sentences in active voice' => __( 'Over 30% passive constructions — rewrite key sentences in active voice', 'geo-rank-optimizer' ),
            'Over 40% of words exceed 8 characters — replace with shorter alternatives' => __( 'Over 40% of words exceed 8 characters — replace with shorter alternatives', 'geo-rank-optimizer' ),
            'Paragraphs outside ideal size' => __( 'Paragraphs outside ideal size', 'geo-rank-optimizer' ),
            'Paragraphs over 100 words lose AI attention — aim for 40-100 words' => __( 'Paragraphs over 100 words lose AI attention — aim for 40-100 words', 'geo-rank-optimizer' ),
            'Paragraphs too long' => __( 'Paragraphs too long', 'geo-rank-optimizer' ),
            'Poorly formatted code' => __( 'Poorly formatted code', 'geo-rank-optimizer' ),
            'Practical examples are missing' => __( 'Practical examples are missing', 'geo-rank-optimizer' ),
            'Opening paragraph missing' => __( 'Opening paragraph missing', 'geo-rank-optimizer' ),
            'Opening paragraph too long' => __( 'Opening paragraph too long', 'geo-rank-optimizer' ),
            'Opening paragraph too short' => __( 'Opening paragraph too short', 'geo-rank-optimizer' ),
            'Answer clarity: too many sentences upfront' => __( 'Answer clarity: too many sentences upfront', 'geo-rank-optimizer' ),
            'Repetitive vocabulary signals thin content — use synonyms and related terms' => __( 'Repetitive vocabulary signals thin content — use synonyms and related terms', 'geo-rank-optimizer' ),
            'Same word appears too often — use synonyms to signal vocabulary depth' => __( 'Same word appears too often — use synonyms to signal vocabulary depth', 'geo-rank-optimizer' ),
            'Schema Markup not configured' => __( 'Schema Markup not configured', 'geo-rank-optimizer' ),
            'Sections under 100 words signal shallow coverage — expand key subtopics' => __( 'Sections under 100 words signal shallow coverage — expand key subtopics', 'geo-rank-optimizer' ),
            'Sentences over 20 words drop readability — keep between 15-20 words' => __( 'Sentences over 20 words drop readability — keep between 15-20 words', 'geo-rank-optimizer' ),
            'Sentences over 20 words lower readability scores — aim for 15-20' => __( 'Sentences over 20 words lower readability scores — aim for 15-20', 'geo-rank-optimizer' ),
            'Sentences too long' => __( 'Sentences too long', 'geo-rank-optimizer' ),
            'Structured lists are missing' => __( 'Structured lists are missing', 'geo-rank-optimizer' ),
            'Superficial Topic Coverage' => __( 'Superficial Topic Coverage', 'geo-rank-optimizer' ),
            'Tabular data is highly extractable — AIs parse tables as structured facts' => __( 'Tabular data is highly extractable — AIs parse tables as structured facts', 'geo-rank-optimizer' ),
            'Text difficult to read' => __( 'Text difficult to read', 'geo-rank-optimizer' ),
            'Title under 50 or over 60 chars — include the keyword within that range' => __( 'Title under 50 or over 60 chars — include the keyword within that range', 'geo-rank-optimizer' ),
            'Too many long words' => __( 'Too many long words', 'geo-rank-optimizer' ),
            'URL not optimized' => __( 'URL not optimized', 'geo-rank-optimizer' ),
            'Uncited sources' => __( 'Uncited sources', 'geo-rank-optimizer' ),
            'Use 1 H1 and at least 2 H2 — AIs map topics through heading structure' => __( 'Use 1 H1 and at least 2 H2 — AIs map topics through heading structure', 'geo-rank-optimizer' ),
            'Use a 2-6 word slug with the main keyword — avoid numeric or long URLs' => __( 'Use a 2-6 word slug with the main keyword — avoid numeric or long URLs', 'geo-rank-optimizer' ),
            'Use blockquotes for key claims — they signal high-priority content to AIs' => __( 'Use blockquotes for key claims — they signal high-priority content to AIs', 'geo-rank-optimizer' ),
            'Videos increase dwell time and signal rich content to ranking algorithms' => __( 'Videos increase dwell time and signal rich content to ranking algorithms', 'geo-rank-optimizer' ),
            'Weak introduction' => __( 'Weak introduction', 'geo-rank-optimizer' ),
            'Wrap code in <pre><code> blocks — unformatted code is ignored by crawlers' => __( 'Wrap code in <pre><code> blocks — unformatted code is ignored by crawlers', 'geo-rank-optimizer' ),
            'Write 150-160 chars — AI uses meta description as the content preview' => __( 'Write 150-160 chars — AI uses meta description as the content preview', 'geo-rank-optimizer' ),
            'Write 150-160 chars — AI uses this as the primary content summary' => __( 'Write 150-160 chars — AI uses this as the primary content summary', 'geo-rank-optimizer' ),
        ];
        return $map;
    }

    /**
     * Translate a string using the literal translation map.
     */
    private static function translate_string( string $text ): string {
        $map = self::get_translation_map();
        return $map[ $text ] ?? $text;
    }

    /**
     * Obter instância única
     *
     * @return GeoIaWpAiOptimizer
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
        // Não há inicialização necessária
    }

    /**
     * Traduzir recomendações salvas no banco para o idioma atual do WordPress.
     *
     * @param array $recommendations
     * @return array
     */
    public function translate_recommendations( $recommendations ) {
        if ( ! is_array( $recommendations ) ) {
            return $recommendations;
        }

        // Mapa: _issue_key → criterion que ela cobre
        // Usado para deduplicar mesmo em dados salvos antes da v1.2.0
        $issue_key_covers = [
            'multiple_h1'              => 'heading_hierarchy',
            'heading_jumps'            => 'heading_hierarchy',
            'h2_too_few'               => 'heading_hierarchy',
            'paragraphs_too_long'      => 'paragraph_density',
            'sentences_too_long'       => 'sentence_length',
            'add_lists'                => 'lists_enumerations',
            'high_keyword_density'     => 'focus_keyword',
            'meta_description_missing' => 'meta_description',
            'add_internal_links'       => 'internal_links',
            'quick_answer_too_long'    => 'quick_answer',
            'quick_answer_too_short'   => 'quick_answer',
            'quick_answer_missing'     => 'quick_answer',
            'low_answer_density'       => 'answer_nugget_density',
            'quick_answer_many_sent'   => 'answer_clarity',
        ];

        // 1ª passagem: descobrir quais critérios já estão cobertos por _issue_key
        $covered_criteria = [];
        foreach ( $recommendations as $severity => $items ) {
            if ( ! is_array( $items ) ) continue;
            foreach ( $items as $item ) {
                if ( isset( $item['_issue_key'], $issue_key_covers[ $item['_issue_key'] ] ) ) {
                    $covered_criteria[ $issue_key_covers[ $item['_issue_key'] ] ] = true;
                }
            }
        }

        // 2ª passagem: traduzir e descartar duplicatas
        $translated = [];
        foreach ( $recommendations as $severity => $items ) {
            $translated[ $severity ] = [];
            if ( ! is_array( $items ) ) {
                continue;
            }
            foreach ( $items as $item ) {
                if ( isset( $item['_issue_key'] ) ) {
                    $key = $item['_issue_key'];
                    if ( isset( $this->issue_translation_keys[ $key ] ) ) {
                        $item['message']     = self::translate_string( $this->issue_translation_keys[ $key ]['message'] );
                        $item['description'] = self::translate_string( $this->issue_translation_keys[ $key ]['description'] );
                    }
                    unset( $item['_issue_key'] );
                } elseif ( isset( $item['_category'], $item['_criterion'] ) ) {
                    $crit = $item['_criterion'];

                    // Descartar se já coberto por uma _issue_key
                    if ( isset( $covered_criteria[ $crit ] ) ) {
                        unset( $item['_category'], $item['_criterion'] );
                        continue;
                    }

                    $cat = $item['_category'];
                    if ( isset( $this->criterion_translation_keys[ $cat ][ $crit ] ) ) {
                        $item['message']     = self::translate_string( $this->criterion_translation_keys[ $cat ][ $crit ]['message'] );
                        $item['description'] = self::translate_string( $this->criterion_translation_keys[ $cat ][ $crit ]['description'] );
                    } else {
                        /* translators: %s: criterion key name */
                        $item['message']     = sprintf( __( 'Improve the %s criterion', 'geo-rank-optimizer' ), $crit );
                        $item['description'] = __( 'Optimize this aspect of the content', 'geo-rank-optimizer' );
                    }
                    unset( $item['_category'], $item['_criterion'] );
                }
                $translated[ $severity ][] = $item;
            }
        }
        return $translated;
    }

    /**
     * Analisar post
     *
     * @param int $post_id
     * @return array|false
     */
    public function analyze_post($post_id) {
        // Garantir que post_id é um inteiro válido
        $post_id = absint($post_id);
        
        if ($post_id <= 0) {
            return false;
        }

        $post = get_post($post_id);

        if (!$post || !is_a($post, 'WP_Post')) {
            return false;
        }

        // Permitir posts e páginas
        if (!in_array($post->post_type, ['post', 'page'], true)) {
            return false;
        }

        $content = $post->post_content ?? '';
        $title = $post->post_title ?? '';
        $excerpt = $post->post_excerpt ?? '';

        // Executar análises por categoria com critérios individuais
        $analysis = [
            'structure' => $this->analyze_structure($content, $title),
            'semantic' => $this->analyze_semantic($content, $title, $post->ID),
            'seo_technical' => $this->analyze_seo($post),
            'readability' => $this->analyze_readability($content),
            'context' => $this->analyze_context($content, $post),
            'generative_search' => $this->analyze_generative_search($content, $title, $excerpt),
            'technical_formatting' => $this->analyze_technical($content),
            'authority' => $this->analyze_authority($post)
        ];

        // ── Multiplicador por comprimento de conteúdo ────────────────────────
        // Posts com menos de 100 palavras recebem penalidade proporcional em
        // todas as categorias que dependem de conteúdo textual.
        // Isso impede que posts vazios/mínimos recebam scores inflados em
        // critérios como Voz Ativa, Quick Answer, Legibilidade etc.
        // Categorias que NÃO dependem do conteúdo (seo_technical, authority)
        // ficam de fora — meta tags e dados de autor existem independentemente.
        $text_content_raw = wp_strip_all_tags( $content );
        $total_word_count = str_word_count( $text_content_raw );
        $content_multiplier = min( 1.0, $total_word_count / 100 );

        $content_dependent_categories = [
            'structure',
            'semantic',
            'readability',
            'context',
            'generative_search',
            'technical_formatting',
        ];

        foreach ( $content_dependent_categories as $cat ) {
            if ( isset( $analysis[ $cat ]['score'] ) ) {
                $analysis[ $cat ]['score'] = (int) round( $analysis[ $cat ]['score'] * $content_multiplier );
            }
            // Also apply to individual criteria scores for display consistency
            if ( isset( $analysis[ $cat ]['criteria'] ) && is_array( $analysis[ $cat ]['criteria'] ) ) {
                foreach ( $analysis[ $cat ]['criteria'] as $key => &$criterion ) {
                    if ( isset( $criterion['score'] ) ) {
                        $criterion['score'] = (int) round( $criterion['score'] * $content_multiplier );
                    }
                }
                unset( $criterion );
            }
        }

        // Calcular score geral ponderado
        $overall_score = $this->calculate_weighted_score($analysis);

        // Extrair scores individuais dos criterios
        $criteria_scores = $this->extract_criteria_scores($analysis);

        // Gerar recomendacoes (salvas com chaves internas para tradução dinâmica)
        $recommendations = $this->generate_recommendations($analysis);

        // Preparar resultado (recomendações já traduzidas para o idioma atual)
        $result = [
            'post_id' => $post_id,
            'overall_score' => $overall_score,
            'analysis' => $analysis,
            'criteria_scores' => $criteria_scores,
            'recommendations' => $this->translate_recommendations($recommendations),
            'timestamp' => current_time('mysql')
        ];

        // Salvar metadados (recomendações ficam com chaves internas para tradução dinâmica futura)
        update_post_meta($post_id, '_georankopt_ai_score', $overall_score);
        update_post_meta($post_id, '_georankopt_ai_analysis', $analysis);
        update_post_meta($post_id, '_georankopt_criteria_scores', $criteria_scores);
        update_post_meta($post_id, '_georankopt_ai_recommendations', $recommendations);
        update_post_meta($post_id, '_georankopt_ai_last_analysis', current_time('mysql'));

        // Limpar cache
        delete_transient('georankopt_post_' . $post_id . '_score');

        return $result;
    }

    /**
     * Calcular score ponderado baseado nos pesos das categorias
     *
     * @param array $analysis
     * @return int
     */
    private function calculate_weighted_score($analysis) {
        $weighted_score = 0;

        foreach ($this->category_weights as $category => $weight) {
            if (isset($analysis[$category]['score'])) {
                // Score da categoria (0-100) * peso da categoria / 100
                $category_contribution = ($analysis[$category]['score'] * $weight) / 100;
                $weighted_score += $category_contribution;
            }
        }

        return round($weighted_score);
    }

    /**
     * Analisar estrutura do conteúdo
     *
     * @param string $content
     * @param string $title
     * @return array
     */
    private function analyze_structure($content, $title) {
        $criteria = [];
        $issues = [];

        // 1. Hierarquia de Títulos
        // Valida três aspectos:
        //   (a) Presença e quantidade — H1 único, H2 e H3 presentes em volume razoável
        //   (b) Sequência lógica — sem saltos H1→H3 ou H2→H4 (proibido pular nível)
        //   (c) Escalonamento por tamanho — posts longos exigem mais H2/H3
        $headings_seq = $this->extract_headings_sequence($content);
        $h1_count = $h2_count = $h3_count = 0;
        foreach ($headings_seq as $h) {
            if      ($h === 1) $h1_count++;
            elseif  ($h === 2) $h2_count++;
            elseif  ($h === 3) $h3_count++;
        }

        // Detectar saltos: H1→H3 (sem H2 entre eles), H2→H4 (sem H3), etc.
        // Permite voltar pra cima livremente (H3→H2 é OK, é uma nova seção).
        $jumps = 0;
        $prev_level = 0;
        foreach ($headings_seq as $level) {
            if ($prev_level > 0 && $level > $prev_level + 1) {
                $jumps++;
            }
            $prev_level = $level;
        }

        // Quantidade mínima esperada de H2 escalonada por tamanho do post.
        $word_count = str_word_count(wp_strip_all_tags($content));
        if      ($word_count >= 2000) $expected_h2 = 4;
        elseif  ($word_count >= 1000) $expected_h2 = 3;
        elseif  ($word_count >= 500)  $expected_h2 = 2;
        else                          $expected_h2 = 1;

        $heading_score = 0;

        // (a) H1 único
        if ($h1_count <= 1) {
            $heading_score += 30;
        }

        // (b) H2 presente em volume razoável (proporcional ao tamanho)
        if ($h2_count >= $expected_h2) {
            $heading_score += 30;
        } elseif ($h2_count >= 1) {
            // Ratio parcial entre 0 e 30
            $heading_score += (int) round( ($h2_count / $expected_h2) * 30 );
        }

        // (c) H3 presente — bônus, mas não obrigatório em posts curtos
        if ($h3_count >= 1) {
            $heading_score += 20;
        }

        // (d) Sequência lógica sem saltos
        if (count($headings_seq) > 0 && $jumps === 0) {
            $heading_score += 20;
        } elseif ($jumps === 1) {
            $heading_score += 10;
        }
        // 2+ saltos: 0 pontos para esse subscore.

        $criteria['heading_hierarchy'] = [
            'score' => min($heading_score, 100),
            'details' => [
                'h1'          => $h1_count,
                'h2'          => $h2_count,
                'h3'          => $h3_count,
                'expected_h2' => $expected_h2,
                'jumps'       => $jumps,
            ]
        ];

        if ($h1_count > 1) {
            $issues[] = ['severity' => 'critical', '_issue_key' => 'multiple_h1', 'impact' => 8];
        }
        if ($jumps >= 1) {
            $issues[] = ['severity' => 'important', '_issue_key' => 'heading_jumps', 'impact' => 5];
        }
        if ($h2_count < $expected_h2) {
            $issues[] = ['severity' => 'important', '_issue_key' => 'h2_too_few', 'impact' => 4];
        }

        // 2. Densidade de Parágrafos
        // Mede a média de palavras dos parágrafos do CORPO. O primeiro parágrafo
        // é avaliado separadamente pelo critério "Opening Length" na categoria
        // de Busca Generativa, com regra própria. Excluímos o primeiro daqui
        // para evitar dupla avaliação do mesmo objeto com critérios diferentes.
        $paragraphs = preg_split('/<\/p>/', $content);
        $paragraph_lengths = [];

        foreach ($paragraphs as $idx => $p) {
            if ($idx === 0) {
                continue; // primeiro parágrafo pertence a Opening Length
            }
            $text = wp_strip_all_tags($p);
            $word_count = str_word_count($text);
            if ($word_count > 0) {
                $paragraph_lengths[] = $word_count;
            }
        }

        // Fallback: post com apenas 1 parágrafo — usar esse mesmo para não zerar.
        if (empty($paragraph_lengths) && !empty($paragraphs)) {
            $only_text = wp_strip_all_tags($paragraphs[0]);
            $only_words = str_word_count($only_text);
            if ($only_words > 0) {
                $paragraph_lengths[] = $only_words;
            }
        }

        $avg_paragraph = count($paragraph_lengths) > 0 ? array_sum($paragraph_lengths) / count($paragraph_lengths) : 0;
        $paragraph_score = 0;

        if ($avg_paragraph >= 40 && $avg_paragraph <= 100) {
            $paragraph_score = 100;
        } elseif ($avg_paragraph >= 20 && $avg_paragraph < 40) {
            $paragraph_score = 60;
        } elseif ($avg_paragraph > 0 && $avg_paragraph < 20) {
            // Parágrafos muito curtos (<20 palavras): escala proporcional
            $paragraph_score = (int) round( ($avg_paragraph / 20) * 40 );
        } elseif ($avg_paragraph > 100 && $avg_paragraph <= 150) {
            $paragraph_score = 70;
        } elseif ($avg_paragraph > 150) {
            $paragraph_score = 40;
            $issues[] = ['severity' => 'important', '_issue_key' => 'paragraphs_too_long', 'impact' => 5];
        }

        $criteria['paragraph_density'] = [
            'score' => $paragraph_score,
            'details' => [
                'avg_words'              => round($avg_paragraph, 1),
                'body_paragraphs_counted' => count($paragraph_lengths),
            ]
        ];

        // 3. Comprimento de Sentenças
        $text_content = wp_strip_all_tags($content);
        $sentences = preg_split('/[.!?]+/', $text_content, -1, PREG_SPLIT_NO_EMPTY);
        $sentence_lengths = [];

        foreach ($sentences as $sentence) {
            $word_count = str_word_count(trim($sentence));
            if ($word_count > 0) {
                $sentence_lengths[] = $word_count;
            }
        }

        $avg_sentence = count($sentence_lengths) > 0 ? array_sum($sentence_lengths) / count($sentence_lengths) : 0;
        $sentence_score = 0;

        if ($avg_sentence >= 15 && $avg_sentence <= 20) {
            $sentence_score = 100;
        } elseif ($avg_sentence >= 10 && $avg_sentence < 15) {
            $sentence_score = 80;
        } elseif ($avg_sentence > 20 && $avg_sentence <= 25) {
            $sentence_score = 70;
        } elseif ($avg_sentence > 25) {
            $sentence_score = 40;
            $issues[] = ['severity' => 'suggestion', '_issue_key' => 'sentences_too_long', 'impact' => 2];
        } else {
            // Sentenças muito curtas (<10 palavras): escala proporcional
            $sentence_score = $avg_sentence > 0 ? (int) round( ($avg_sentence / 10) * 40 ) : 0;
        }

        $criteria['sentence_length'] = [
            'score' => $sentence_score,
            'details' => ['avg_words' => round($avg_sentence, 1)]
        ];

        // 4. Listas e Enumerações
        // Contextual: posts sem listas mas com estrutura visual equivalente
        // (muitos headings + parágrafos curtos) não são penalizados com o score mínimo.
        // Usar regex com word-boundary (\b) para evitar falsos positivos em <ulster>,
        // <output>, <ulist class="..."> etc.
        $ul_count = preg_match_all('/<ul\b/i', $content);
        $ol_count = preg_match_all('/<ol\b/i', $content);
        $total_lists = (int) $ul_count + (int) $ol_count;

        // Verificar se o post tem estrutura visual alternativa
        // (≥3 H2 e média de parágrafos ≤80 palavras = conteúdo já segmentado)
        $has_alt_structure = ($h2_count >= 3 && $avg_paragraph <= 80);

        $list_score = 0;
        if ($total_lists >= 3) {
            $list_score = 100;
        } elseif ($total_lists == 2) {
            $list_score = 80;
        } elseif ($total_lists == 1) {
            $list_score = 60;
        } elseif ($has_alt_structure) {
            $list_score = 50; // sem lista mas bem estruturado por headings/parágrafos curtos
        } else {
            $list_score = 20;
            $issues[] = ['severity' => 'suggestion', '_issue_key' => 'add_lists', 'impact' => 3];
        }

        $criteria['lists_enumerations'] = [
            'score' => $list_score,
            'details' => ['ul' => $ul_count, 'ol' => $ol_count, 'has_alt_structure' => $has_alt_structure]
        ];

        // NOTA: o critério `code_blocks` foi removido desta categoria na auditoria
        // de critérios (Lote 6 da Fase 3). Os dois aspectos (citações via <blockquote>
        // e código via <pre>/<code>) já são avaliados separadamente pela categoria
        // Technical Formatting nos critérios `blockquotes` e `code_formatting` —
        // mantê-los aqui também era dupla pontuação do mesmo recurso linguístico.

        // Calcular score da categoria
        $category_score = $this->calculate_category_score($criteria);

        return [
            'score' => $category_score,
            'criteria' => $criteria,
            'issues' => $issues
        ];
    }

    /**
     * Analisar semântica
     *
     * @param string $content
     * @param string $title
     * @return array
     */
    private function analyze_semantic($content, $title, $post_id = 0) {
        $criteria = [];
        $issues = [];
        $text_content = wp_strip_all_tags($content);
        $content_lower = strtolower($text_content);
        $total_words = str_word_count($text_content);

        // 1. Palavra-chave Principal
        // Prioridade: campo proprio do plugin > Yoast > RankMath > palavras do titulo
        // O campo proprio permite ao usuario definir sem depender de plugins de SEO
        $focus_keyword = '';
        if ($post_id > 0) {
            $focus_keyword = get_post_meta($post_id, '_georankopt_focus_keyword', true);
            if (empty($focus_keyword)) {
                $focus_keyword = get_post_meta($post_id, '_yoast_wpseo_focuskw', true);
            }
            if (empty($focus_keyword)) {
                $focus_keyword = get_post_meta($post_id, 'rank_math_focus_keyword', true);
            }
        }

        // Fallback: palavras significativas do titulo (> 3 chars)
        if (empty($focus_keyword)) {
            $title_words = array_values(array_filter(
                explode(' ', strtolower($title)),
                function($word) { return strlen($word) > 3; }
            ));
        } else {
            $title_words = array_values(array_filter(
                explode(' ', strtolower($focus_keyword)),
                function($word) { return strlen($word) > 2; }
            ));
        }

        $keyword_count = 0;
        foreach ($title_words as $word) {
            // Word-boundary regex evita falsos positivos: "geo" não conta dentro de "geographic",
            // "rank" não conta dentro de "ranking", etc.
            $word_escaped = preg_quote($word, '/');
            $keyword_count += preg_match_all('/(?<![\p{L}\p{N}])' . $word_escaped . '(?![\p{L}\p{N}])/u', $content_lower);
        }

        $keyword_density = $total_words > 0 ? ($keyword_count / $total_words) * 100 : 0;
        $keyword_score = 0;

        if ($keyword_density >= 1 && $keyword_density <= 2) {
            $keyword_score = 100;
        } elseif ($keyword_density > 0.5 && $keyword_density < 1) {
            $keyword_score = 70;
        } elseif ($keyword_density > 2 && $keyword_density <= 3) {
            $keyword_score = 70;
        } elseif ($keyword_density > 3) {
            $keyword_score = 40;
            $issues[] = ['severity' => 'important', '_issue_key' => 'high_keyword_density', 'impact' => 6];
        } elseif ($keyword_density > 0) {
            // Densidade muito baixa (< 0.5%) — keyword aparece mas pouco
            $keyword_score = 30;
        } else {
            // Keyword ausente do conteúdo — score baixo (era 30, agora 10).
            // Reflete que o post realmente não trata do tema declarado no título.
            $keyword_score = 10;
        }

        $criteria['focus_keyword'] = [
            'score' => $keyword_score,
            'details' => ['density' => round($keyword_density, 2), 'keyword' => implode(' ', $title_words)]
        ];

        // 2. Riqueza de Vocabulário (diversidade lexical e co-ocorrência)
        // Avalia a riqueza lexical real do texto em torno da keyword principal,
        // de forma agnóstica a idioma e nicho de mercado.
        $lsi_result = $this->analyze_lsi_variations($text_content, $title_words);
        $variation_score = $lsi_result['score'];

        $criteria['semantic_variations'] = [
            'score' => $variation_score,
            'details' => [
                'unique_significant_words' => $lsi_result['unique_words'],
                'lexical_diversity'        => $lsi_result['diversity'],
                'co_occurrence_terms'      => $lsi_result['co_occurrence_count'],
            ]
        ];

        // 3. Entidades Nomeadas
        // Detecta nomes próprios reais no TEXTO LIMPO (não no HTML).
        // Critérios para reduzir falsos positivos:
        // a) Headings (<h1>-<h6>) são EXCLUÍDOS — Title Case em títulos de seção
        //    inflaria contagem (ex: "Como Funciona o Sistema" viraria entidade composta)
        // b) Sequências de 2+ palavras capitalizadas: "Thomas Nygren", "São Paulo"
        // c) Siglas (2-5 letras maiúsculas), ex: IA, EUA, NASA, UNESCO
        // d) Primeira palavra após "." "!" "?" é descartada — capitalização de
        //    início de sentença não indica entidade

        // Extrair apenas conteúdo "narrativo": parágrafos, listas, citações, células de tabela.
        // Headings e atributos são ignorados.
        $entity_text = $content;
        // Remover headings inteiros (tag de abertura, conteúdo e tag de fechamento)
        $entity_text = preg_replace('/<h[1-6]\b[^>]*>.*?<\/h[1-6]>/is', ' ', $entity_text);
        // Agora limpar tags restantes
        $entity_text = wp_strip_all_tags($entity_text);

        // Marcar início de sentença: substituir ".!?" por um marcador que será usado
        // para descartar a próxima palavra capitalizada (que é só convenção gramatical).
        // Token usado como marcador é improvável de aparecer no texto normal.
        $entity_text_marked = preg_replace('/[.!?]\s+/u', ' §SENT§ ', $entity_text);
        // Marcador também no início absoluto do texto.
        $entity_text_marked = '§SENT§ ' . $entity_text_marked;

        // Padrão a: nomes compostos com 2+ palavras capitalizadas, NÃO precedidos por §SENT§
        $compound_entities = [];
        preg_match_all(
            '/(?<!§SENT§ )\b[A-ZÁÉÍÓÚÀÈÌÒÙÂÊÎÔÛÃÕÇ][a-záéíóúàèìòùâêîôûãõç]+(?:\s+[A-ZÁÉÍÓÚÀÈÌÒÙÂÊÎÔÛÃÕÇ][a-záéíóúàèìòùâêîôûãõç]+)+\b/u',
            $entity_text_marked,
            $compound_matches
        );
        if (!empty($compound_matches[0])) {
            $compound_entities = array_unique($compound_matches[0]);
        }

        // Padrão b: siglas (2-5 letras maiúsculas), ex: IA, EUA, NASA, UNESCO
        // Siglas não dependem de posição de sentença — são sempre maiúsculas por definição.
        $acronyms = [];
        preg_match_all('/\b[A-Z]{2,7}\b/', $entity_text, $acronym_matches);
        if (!empty($acronym_matches[0])) {
            $acronyms = array_unique($acronym_matches[0]);
            // Excluir palavras comuns em inglês que são maiúsculas por contexto
            $exclude = ['I', 'OK', 'TV', 'PC', 'US', 'UK'];
            $acronyms = array_diff($acronyms, $exclude);
        }

        $entity_count = count($compound_entities) + count($acronyms);

        // Score: cada entidade real vale 10pts, cap 100
        // Posts com 3-5 entidades reais já mostram conteúdo bem contextualizado
        if ($entity_count >= 10) {
            $entity_score = 100;
        } elseif ($entity_count >= 7) {
            $entity_score = 80;
        } elseif ($entity_count >= 4) {
            $entity_score = 60;
        } elseif ($entity_count >= 2) {
            $entity_score = 40;
        } elseif ($entity_count >= 1) {
            $entity_score = 20;
        } else {
            $entity_score = 0;
        }

        $criteria['named_entities'] = [
            'score' => $entity_score,
            'details' => [
                'compound_names' => count($compound_entities),
                'acronyms'       => count($acronyms),
                'total'          => $entity_count,
            ]
        ];

        // 4. Coesão Textual
        // Ratio: conectivos / parágrafos (não contagem bruta)
        // Multilíngue: PT, EN, DE, FR, ES
        $connectors = [
            // PT
            'portanto', 'assim', 'além disso', 'contudo', 'entretanto', 'porém',
            'no entanto', 'dessa forma', 'por isso', 'consequentemente', 'ademais',
            // EN — ampliado para cobertura equivalente a PT
            'therefore', 'however', 'moreover', 'furthermore', 'consequently',
            'thus', 'nevertheless', 'nonetheless', 'in addition', 'on the other hand',
            'also', 'additionally', 'besides', 'meanwhile', 'whereas', 'accordingly',
            'hence', 'subsequently', 'likewise', 'in contrast',
            // DE
            'daher', 'jedoch', 'außerdem', 'dennoch', 'deshalb', 'allerdings',
            'infolgedessen', 'darüber hinaus', 'hingegen',
            // FR
            'donc', 'cependant', 'de plus', 'néanmoins', 'par conséquent',
            'en outre', 'toutefois', 'ainsi', 'pourtant',
            // ES
            'por lo tanto', 'sin embargo', 'además', 'no obstante', 'por consiguiente',
            'asimismo', 'en cambio', 'así pues', 'en consecuencia',
        ];

        $connector_count = 0;
        foreach ($connectors as $connector) {
            // Word-boundary: evita "thus" dentro de "enthusiasm", "donc" dentro de "doncella" etc.
            // Para conectivos com espaço (ex: "in addition") o boundary funciona normalmente.
            $escaped = preg_quote($connector, '/');
            $connector_count += preg_match_all('/(?<![\p{L}])' . $escaped . '(?![\p{L}])/iu', $content_lower);
        }

        // Ratio por parágrafo (mais estável que contagem bruta)
        $para_count_cohesion = max(1, substr_count($content, '</p>'));
        $cohesion_ratio = $connector_count / $para_count_cohesion;

        if ($cohesion_ratio >= 0.5) {
            $cohesion_score = 100; // ≥1 conectivo a cada 2 parágrafos
        } elseif ($cohesion_ratio >= 0.3) {
            $cohesion_score = 80;
        } elseif ($cohesion_ratio >= 0.15) {
            $cohesion_score = 60;
        } elseif ($cohesion_ratio > 0) {
            $cohesion_score = 40;
        } else {
            $cohesion_score = 0;
        }

        $criteria['text_cohesion'] = [
            'score' => $cohesion_score,
            'details' => ['connectors' => $connector_count, 'ratio_per_para' => round($cohesion_ratio, 2)]
        ];

        // 5. Profundidade Temática
        // Diferente da Hierarquia de Títulos (que conta H1/H2/H3),
        // aqui medimos se cada seção tem SUBSTÂNCIA: média de palavras por seção.
        // Uma seção com H2 mas apenas 1 parágrafo curto indica superficialidade.
        $h2_sections = preg_split('/<h2[^>]*>/i', $content);
        $total_sections = max(1, count($h2_sections) - 1); // -1 porque o primeiro elemento é antes do primeiro H2
        $substantial_sections = 0;
        $section_word_counts = [];

        foreach ($h2_sections as $idx => $section) {
            if ($idx === 0) continue; // conteúdo antes do primeiro H2
            $section_text = wp_strip_all_tags($section);
            $section_words = str_word_count($section_text);
            $section_word_counts[] = $section_words;
            if ($section_words >= 100) { // seção substancial: ≥100 palavras
                $substantial_sections++;
            }
        }

        $avg_section_words = !empty($section_word_counts)
            ? array_sum($section_word_counts) / count($section_word_counts)
            : 0;

        if ($total_sections <= 1) {
            // Post sem seções — avaliar por comprimento total
            $total_words_depth = str_word_count(wp_strip_all_tags($content));
            if ($total_words_depth >= 800)       { $depth_score = 80; }
            elseif ($total_words_depth >= 500)   { $depth_score = 60; }
            elseif ($total_words_depth >= 300)   { $depth_score = 40; }
            elseif ($total_words_depth >= 100)   { $depth_score = 20; }
            else                                  { $depth_score = 0; }
        } else {
            $substantial_ratio = $substantial_sections / $total_sections;
            if ($substantial_ratio >= 0.75)      { $depth_score = 100; }
            elseif ($substantial_ratio >= 0.5)   { $depth_score = 80; }
            elseif ($substantial_ratio >= 0.25)  { $depth_score = 60; }
            else                                  { $depth_score = 30; }
        }

        $criteria['topic_depth'] = [
            'score' => $depth_score,
            'details' => [
                'sections'            => $total_sections,
                'substantial'         => $substantial_sections,
                'avg_words_per_section' => round($avg_section_words),
            ]
        ];

        $category_score = $this->calculate_category_score($criteria);

        return [
            'score' => $category_score,
            'criteria' => $criteria,
            'issues' => $issues
        ];
    }

    /**
     * Analisar SEO técnico
     *
     * @param \WP_Post $post
     * @return array
     */
    private function analyze_seo($post) {
        $criteria = [];
        $issues = [];
        $content = $post->post_content;

        // 1. Meta Title
        // Cascata de fallbacks para o título SEO efetivo:
        //   1. Yoast SEO (_yoast_wpseo_title)
        //   2. RankMath (rank_math_title)
        //   3. All in One SEO (_aioseo_title)
        //   4. Título nativo do post
        $meta_title = get_post_meta($post->ID, '_yoast_wpseo_title', true);
        if (!$meta_title) {
            $meta_title = get_post_meta($post->ID, 'rank_math_title', true);
        }
        if (!$meta_title) {
            $meta_title = get_post_meta($post->ID, '_aioseo_title', true);
        }
        if (!$meta_title) {
            $meta_title = $post->post_title;
        }

        // mb_strlen para contar CARACTERES (não bytes) — em PT/ES/FR/DE acentos
        // são multi-byte e strlen() inflaria a contagem.
        $title_length = mb_strlen((string) $meta_title, 'UTF-8');
        $title_score = 0;

        if ($title_length >= 50 && $title_length <= 60) {
            $title_score = 100;
        } elseif ($title_length >= 40 && $title_length < 50) {
            $title_score = 80;
        } elseif ($title_length > 60 && $title_length <= 70) {
            $title_score = 70;
        } elseif ($title_length >= 20) {
            $title_score = 50;
        } elseif ($title_length > 0) {
            // Título muito curto (<20 chars): escala proporcional
            $title_score = (int) round( ($title_length / 20) * 30 );
        }

        $criteria['meta_title'] = [
            'score' => $title_score,
            'details' => ['length' => $title_length]
        ];

        // 2. Meta Description (cascata otimizada — plugins primeiro, HTTP loopback como fallback)
        $meta_desc = $this->get_meta_description($post->ID);
        $desc_length = mb_strlen((string) $meta_desc, 'UTF-8');
        $desc_score = 0;

        if ($desc_length >= 150 && $desc_length <= 160) {
            $desc_score = 100;
        } elseif ($desc_length >= 120 && $desc_length < 150) {
            $desc_score = 80;
        } elseif ($desc_length > 160 && $desc_length <= 180) {
            $desc_score = 70;
        } elseif ($desc_length > 0) {
            $desc_score = 50;
        } else {
            $desc_score = 0;
            $issues[] = ['severity' => 'critical', '_issue_key' => 'meta_description_missing', 'impact' => 7];
        }

        $criteria['meta_description'] = [
            'score' => $desc_score,
            'details' => ['length' => $desc_length]
        ];

        // 3. Schema Markup - score baseado nos tipos detectados no conteudo
        // BlogPosting: sempre gerado se habilitado (60pts base)
        // FAQPage: detectado por perguntas nos headings (+20pts)
        // HowTo: detectado por estrutura de tutorial (+20pts)
        $schema_score = $this->calculate_schema_score($post);

        $criteria['schema_markup'] = [
            'score' => $schema_score,
            'details' => [
                'blogposting' => $schema_score > 0,
                'faqpage'     => $schema_score >= 80,
                'howto'       => $schema_score === 100,
            ]
        ];


        // 4. Open Graph - Verificação Robusta com cascata multi-plugin
        $og_enabled = get_option('georankopt_enable_open_graph', 1);
        $og_enabled = (bool) $og_enabled;

        if (!$og_enabled) {
            $criteria['open_graph'] = [
                'score' => 0,
                'details' => ['title' => false, 'description' => false, 'image' => false]
            ];
        } else {
            $og_title = '';
            $og_desc = '';
            $og_image = '';
            // Flags de origem: distinguem dado configurado explicitamente vs fallback
            // automático. Usar flags em vez de comparar strings evita falso negativo
            // quando o autor configura OG com texto idêntico ao título do post.
            $title_explicit = false;
            $desc_explicit  = false;
            $image_explicit = false;

            // 1. GEO Rank Optimizer custom meta
            $og_title = get_post_meta($post->ID, '_geo_optimizer_og_title', true);
            $og_desc  = get_post_meta($post->ID, '_geo_optimizer_og_description', true);
            $og_image = get_post_meta($post->ID, '_geo_optimizer_og_image', true);
            if ($og_title) $title_explicit = true;
            if ($og_desc)  $desc_explicit  = true;
            if ($og_image) $image_explicit = true;

            // 2. Fallback: Yoast SEO
            if (!$og_title) {
                $og_title = get_post_meta($post->ID, '_yoast_wpseo_opengraph-title', true);
                if ($og_title) $title_explicit = true;
            }
            if (!$og_desc) {
                $og_desc = get_post_meta($post->ID, '_yoast_wpseo_opengraph-description', true);
                if ($og_desc) $desc_explicit = true;
            }
            if (!$og_image) {
                $og_image = get_post_meta($post->ID, '_yoast_wpseo_opengraph-image', true);
                if ($og_image) $image_explicit = true;
            }

            // 3. Fallback: RankMath
            if (!$og_title) {
                $og_title = get_post_meta($post->ID, 'rank_math_facebook_title', true);
                if ($og_title) $title_explicit = true;
            }
            if (!$og_desc) {
                $og_desc = get_post_meta($post->ID, 'rank_math_facebook_description', true);
                if ($og_desc) $desc_explicit = true;
            }
            if (!$og_image) {
                $og_image = get_post_meta($post->ID, 'rank_math_facebook_image', true);
                if ($og_image) $image_explicit = true;
            }

            // 4. Fallback: All in One SEO (versão atual)
            if (!$og_title) {
                $og_title = get_post_meta($post->ID, '_aioseo_facebook_title', true);
                if ($og_title) $title_explicit = true;
            }
            if (!$og_desc) {
                $og_desc = get_post_meta($post->ID, '_aioseo_facebook_description', true);
                if ($og_desc) $desc_explicit = true;
            }
            if (!$og_image) {
                $og_image = get_post_meta($post->ID, '_aioseo_facebook_image_url', true);
                if ($og_image) $image_explicit = true;
            }

            // 5. Fallback automático: dados nativos do post (NÃO contam como explícitos)
            if (!$og_title) {
                $og_title = get_the_title($post->ID);
            }

            if (!$og_desc) {
                if ($post->post_excerpt) {
                    $og_desc = wp_trim_words($post->post_excerpt, 30);
                } else if ($post->post_content) {
                    $og_desc = wp_trim_words(wp_strip_all_tags($post->post_content), 30);
                }
            }

            if (!$og_image) {
                if (has_post_thumbnail($post->ID)) {
                    $thumb_id = get_post_thumbnail_id($post->ID);
                    $image_data = wp_get_attachment_image_src($thumb_id, 'full');
                    if ($image_data && isset($image_data[0])) {
                        $og_image = $image_data[0];
                    }
                }
            }

            if (!$og_image) {
                $og_image = get_site_icon_url(512);
            }

            // Score: 50% por elementos presentes (33% cada) + 50% por elementos explícitos.
            // Tudo em fallback automático: ~33%. Tudo configurado explicitamente: 100%.
            $og_elements = 0;
            $og_explicit = 0;
            if ($og_title) {
                $og_elements++;
                if ($title_explicit) $og_explicit++;
            }
            if ($og_desc) {
                $og_elements++;
                if ($desc_explicit) $og_explicit++;
            }
            if ($og_image) {
                $og_elements++;
                if ($image_explicit) $og_explicit++;
            }

            $og_score = (($og_elements / 3) * 50) + (($og_explicit / 3) * 50);

            $criteria['open_graph'] = [
                'score' => (int) round($og_score),
                'details' => [
                    'title' => (bool) $og_title,
                    'description' => (bool) $og_desc,
                    'image' => (bool) $og_image
                ]
            ];
        }
        // 5. Qualidade do Slug (URL)
        // NOTE: este critério é exibido como "URL Slug Quality" — NÃO mede a tag
        // <link rel="canonical"> (que exigiria HTTP request). Apenas avalia a
        // qualidade do slug do post: comprimento, número de palavras, presença
        // de números soltos.
        $slug = $post->post_name;
        $slug_parts = array_filter(explode('-', $slug)); // remove partes vazias
        $slug_word_count = count($slug_parts);
        $slug_length = mb_strlen((string) $slug, 'UTF-8');

        // Penalizar slugs com apenas números (ex: /?p=123)
        $has_only_numbers = is_numeric(str_replace('-', '', $slug));

        if ($has_only_numbers) {
            $canonical_score = 20; // slug numérico — péssimo para SEO
        } elseif ($slug_word_count >= 2 && $slug_word_count <= 6 && $slug_length <= 60) {
            $canonical_score = 100; // ideal: 2-6 palavras, até 60 chars
        } elseif ($slug_word_count == 1 && $slug_length >= 4) {
            $canonical_score = 60;  // slug de uma palavra — aceitável
        } elseif ($slug_word_count > 6 && $slug_word_count <= 10) {
            $canonical_score = 70;  // longo mas ainda legível
        } elseif ($slug_length > 60) {
            $canonical_score = 50;  // muito longo
        } else {
            $canonical_score = 40;
        }

        $criteria['canonical_url'] = [
            'score' => $canonical_score,
            'details' => ['slug' => $slug, 'words' => $slug_word_count, 'length' => $slug_length]
        ];

        $category_score = $this->calculate_category_score($criteria);

        return [
            'score' => $category_score,
            'criteria' => $criteria,
            'issues' => $issues
        ];
    }

    /**
     * Analisar legibilidade
     *
     * @param string $content
     * @return array
     */
    private function analyze_readability($content) {
        $criteria = [];
        $issues = [];
        $text_content = wp_strip_all_tags($content);
        $content_lower = strtolower($text_content);

        // 1. Legibilidade — métricas agnósticas ao idioma
        // A fórmula Flesch foi calibrada para inglês. PT/DE/FR têm palavras mais longas,
        // gerando scores sistematicamente inferiores e injustos.
        // Usamos duas métricas universais:
        //   a) Comprimento médio de sentença (palavras) — ideal: 10-20
        //   b) Comprimento médio de palavra (caracteres) — ideal: 4-7
        $sentences = preg_split('/[.!?]+/', $text_content, -1, PREG_SPLIT_NO_EMPTY);
        $words = str_word_count($text_content);
        $words_array_fl = str_word_count($text_content, 1);
        $sentence_count_fl = max(1, count(array_filter($sentences, function($s) {
            return str_word_count(trim($s)) > 2;
        })));

        $avg_sent_len = $words / $sentence_count_fl;
        $avg_word_len = $words > 0
            ? array_sum(array_map('mb_strlen', $words_array_fl)) / $words
            : 0;

        // Score de sentença: ideal 10-20 palavras/sentença
        if ($avg_sent_len >= 10 && $avg_sent_len <= 20)      { $sent_score = 100; }
        elseif ($avg_sent_len >= 7  && $avg_sent_len < 10)   { $sent_score = 80; }
        elseif ($avg_sent_len > 20  && $avg_sent_len <= 25)  { $sent_score = 70; }
        elseif ($avg_sent_len > 25  && $avg_sent_len <= 30)  { $sent_score = 50; }
        else                                                   { $sent_score = 30; }

        // Score de palavra: ideal 4-7 chars médios por palavra
        if ($avg_word_len >= 4 && $avg_word_len <= 7)         { $word_len_score = 100; }
        elseif ($avg_word_len >= 3 && $avg_word_len < 4)      { $word_len_score = 80; }
        elseif ($avg_word_len > 7  && $avg_word_len <= 9)     { $word_len_score = 70; }
        else                                                   { $word_len_score = 40; }

        $flesch_score = (int) round(($sent_score * 0.6) + ($word_len_score * 0.4));
        $flesch = round($avg_sent_len, 1); // usado no details

        $criteria['flesch_kincaid'] = [
            'score' => $flesch_score,
            'details' => ['flesch' => isset($flesch) ? round($flesch, 1) : 0]
        ];

        // 2. Voz Ativa
        // Detecta construções passivas REAIS: auxiliar + particípio passado.
        // Evita penalizar "foi" e "was" soltos (passado ativo comum).
        // Padrões multilíngue (PT, EN, DE, FR, ES).
        $passive_patterns = [
            // PT: auxiliar + particípio (-ado/-ido/-to/-so)
            '/\b(foi|foram|é|são|será|serão|ser[áa])\s+\w+(ado|ados|ada|adas|ido|idos|ida|idas|to|tos|ta|tas|so|sos|sa|sas)\b/ui',
            // EN: to be + past participle regular (-ed/-en)
            '/\b(is|are|was|were|been|being|will be|has been|have been|had been)\s+\w+(ed|en)\b/ui',
            // EN: to be + past participle IRREGULAR (lista de verbos comuns).
            // Captura passivas que escapavam: "was given", "is taken", "were broken",
            // "have been made", "had been told", etc. Padrão usa lista nominal porque
            // verbos irregulares EN não compartilham um sufixo único.
            '/\b(is|are|was|were|been|being|will be|has been|have been|had been)\s+(given|taken|broken|spoken|driven|written|known|grown|shown|chosen|fallen|forgotten|hidden|stolen|woken|frozen|drawn|thrown|built|bought|brought|caught|cost|cut|done|fed|felt|fought|found|got|gotten|had|heard|held|hit|hurt|kept|laid|led|left|lent|let|lit|lost|made|meant|met|paid|put|read|run|said|seen|sent|set|shut|sold|sent|sat|slept|spent|split|spread|stuck|swept|taught|told|thought|understood|won)\b/ui',
            // DE: werden + Partizip II
            '/\b(wird|werden|wurde|wurden|worden)\s+\w+(t|en)\b/ui',
            // FR: être + participe passé
            '/\b(est|sont|était|étaient|sera|seront)\s+\w+(é|ée|és|ées|i|ie|is|ies|u|ue|us|ues)\b/ui',
            // ES: ser + participio
            '/\b(es|son|fue|fueron|será|serán)\s+\w+(ado|ados|ada|adas|ido|idos|ida|idas)\b/ui',
        ];

        $passive_count = 0;
        foreach ($passive_patterns as $pp) {
            preg_match_all($pp, $text_content, $pm);
            if (!empty($pm[0])) {
                $passive_count += count($pm[0]);
            }
        }

        $sentence_count = count($sentences);
        // Ratio: passivas / sentenças. Aceitável até 20% de sentenças passivas.
        $passive_ratio = $sentence_count > 0 ? ($passive_count / $sentence_count) : 0;

        if ($passive_ratio <= 0.1) {
            $active_score = 100; // excelente: ≤10% passivas
        } elseif ($passive_ratio <= 0.2) {
            $active_score = 80;  // bom: ≤20%
        } elseif ($passive_ratio <= 0.35) {
            $active_score = 60;  // aceitável: ≤35%
        } elseif ($passive_ratio <= 0.5) {
            $active_score = 40;  // alto: ≤50%
        } else {
            $active_score = 20;  // excessivo: >50%
        }

        $criteria['active_voice'] = [
            'score' => $active_score,
            'details' => [
                'passive_constructions' => $passive_count,
                'passive_ratio_pct'     => round($passive_ratio * 100, 1),
            ]
        ];

        // 3. Repetição de Palavras
        // Usa a lista centralizada de stopwords multilíngue (PT/EN/DE/FR/ES)
        // em vez de lista inline PT/EN — elimina distorção em posts DE/FR/ES.
        // IMPORTANTE: str_word_count() do PHP NÃO funciona com acentos UTF-8
        // (quebra "Inteligência" em "Intelig" + "ncia"). Usamos preg_match_all
        // com classes Unicode \p{L}\p{N} para tokenizar corretamente.
        if (preg_match_all('/[\p{L}\p{N}]+/u', $content_lower, $words_matches)) {
            $words_array = $words_matches[0];
        } else {
            $words_array = [];
        }

        $word_freq = array_count_values($words_array);
        arsort($word_freq);

        $stop_words = $this->get_multilingual_stopwords();

        $filtered_freq = array_filter($word_freq, function($count, $word) use ($stop_words) {
            return !in_array($word, $stop_words) && mb_strlen($word) > 3;
        }, ARRAY_FILTER_USE_BOTH);

        $top_words = array_slice($filtered_freq, 0, 5, true);
        $max_repetition = !empty($top_words) ? max($top_words) : 0;
        $total_words = count($words_array);

        $repetition_ratio = $total_words > 0 ? ($max_repetition / $total_words) * 100 : 0;
        // Threshold suavizado: até 2% (boa densidade de keyword principal) não pune.
        // Acima de 2% pune linearmente. Posts SEO-otimizados deixam de receber
        // scores ruins por simplesmente terem boa densidade da keyword central.
        $repetition_excess = max(0, $repetition_ratio - 2);
        $repetition_score = max(0, 100 - ($repetition_excess * 10));

        $criteria['word_repetition'] = [
            'score' => round($repetition_score),
            'details' => ['max_repetition' => $max_repetition, 'ratio' => round($repetition_ratio, 1)]
        ];

        // 4. Palavras de Transição (PT, EN, DE, FR, ES)
        // ESCOPO: marcadores NARRATIVOS — sequenciamento, exemplificação, conclusão.
        // (Conectivos lógico-discursivos como "therefore", "however", "moreover"
        // são responsabilidade do critério `text_cohesion` em Semantic — separação
        // explícita para evitar dupla pontuação do mesmo recurso linguístico.)
        $transitions = [
            // PT — sequência, exemplo, conclusão
            'primeiramente', 'em primeiro lugar', 'em segundo lugar', 'em seguida',
            'depois', 'a seguir', 'logo após', 'por fim', 'finalmente',
            'por exemplo', 'por exemplo,', 'a saber', 'isto é', 'ou seja',
            'em resumo', 'em conclusão', 'concluindo', 'para concluir',
            // EN — sequence, example, conclusion
            'first', 'firstly', 'second', 'secondly', 'third', 'thirdly',
            'next', 'then', 'after that', 'finally', 'last',
            'for example', 'for instance', 'such as', 'namely',
            'in summary', 'in conclusion', 'to conclude', 'to sum up',
            // DE — sequence, example, conclusion
            'erstens', 'zweitens', 'drittens', 'danach', 'anschließend',
            'schließlich', 'zum schluss', 'zum beispiel', 'beispielsweise',
            'zusammenfassend', 'abschließend',
            // FR — sequence, example, conclusion
            'premièrement', 'deuxièmement', 'troisièmement', 'ensuite',
            'puis', 'enfin', 'pour finir', 'finalement',
            'par exemple', 'à savoir', 'autrement dit',
            'en résumé', 'en conclusion', 'pour conclure',
            // ES — sequence, example, conclusion
            'en primer lugar', 'en segundo lugar', 'en tercer lugar',
            'a continuación', 'luego', 'finalmente', 'por último',
            'por ejemplo', 'es decir', 'a saber',
            'en resumen', 'en conclusión', 'para concluir',
        ];

        $transition_count = 0;
        foreach ($transitions as $transition) {
            // Word-boundary: evita "first" dentro de "firstborn", "puis" dentro de
            // "puisque" etc. Para expressões multi-palavra (ex: "for example"),
            // o boundary aplica corretamente nas extremidades.
            $escaped = preg_quote($transition, '/');
            $transition_count += preg_match_all('/(?<![\p{L}])' . $escaped . '(?![\p{L}])/iu', $content_lower);
        }

        $transition_ratio = $sentence_count > 0 ? ($transition_count / $sentence_count) * 100 : 0;
        $transition_score = 0;

        if ($transition_ratio >= 30) {
            $transition_score = 100;
        } elseif ($transition_ratio >= 20) {
            $transition_score = 80;
        } elseif ($transition_ratio >= 10) {
            $transition_score = 60;
        } elseif ($transition_ratio > 0) {
            $transition_score = 40;
        }

        $criteria['transition_words'] = [
            'score' => $transition_score,
            'details' => ['count' => $transition_count, 'ratio' => round($transition_ratio, 1)]
        ];

        // 5. Palavras Longas (ex-Palavras Complexas)
        // Substituição de count_syllables() por comprimento em caracteres:
        //   - count_syllables() é impreciso em DE/FR (vogais mudas, ditongos)
        //   - Comprimento de palavra é agnóstico ao idioma e igualmente eficaz
        //     para identificar palavras que tornam a leitura mais lenta
        //   - Threshold >8 chars: baseado em pesquisas de legibilidade web
        //   - Threshold de penalidade elevado para DE (língua de palavras compostas)
        $complex_count = 0;
        foreach ($words_array as $word) {
            if (mb_strlen($word) > 8) {
                $complex_count++;
            }
        }

        $complex_ratio = $total_words > 0 ? ($complex_count / $total_words) * 100 : 0;
        $complex_score = 0;

        // Thresholds mais tolerantes que antes:
        // línguas como DE têm naturalmente mais palavras longas (composição)
        if ($complex_ratio < 20) {
            $complex_score = 100; // excelente
        } elseif ($complex_ratio < 30) {
            $complex_score = 80;  // bom
        } elseif ($complex_ratio < 40) {
            $complex_score = 60;  // aceitável
        } elseif ($complex_ratio < 50) {
            $complex_score = 40;  // elevado
        } else {
            $complex_score = 20;  // excessivo
        }

        $criteria['complex_words'] = [
            'score' => $complex_score,
            'details' => ['count' => $complex_count, 'ratio' => round($complex_ratio, 1), 'threshold_chars' => 8]
        ];

        $category_score = $this->calculate_category_score($criteria);

        return [
            'score' => $category_score,
            'criteria' => $criteria,
            'issues' => $issues
        ];
    }

    /**
     * Analisar contexto e profundidade
     *
     * @param string $content
     * @param \WP_Post $post
     * @return array
     */
    private function analyze_context($content, $post) {
        $criteria = [];
        $issues = [];
        $text_content = wp_strip_all_tags($content);
        $content_lower = strtolower($text_content);
        $title = isset($post->post_title) ? (string) $post->post_title : '';

        // 1. Introdução Clara
        // Mede se o primeiro parágrafo CONTEXTUALIZA o título — ou seja, se
        // menciona alguma palavra-chave do título, sinalizando ao leitor (e a
        // IAs) que o post realmente trata do tema prometido.
        // O TAMANHO do primeiro parágrafo é avaliado pelo critério "Opening
        // Length" na categoria de Busca Generativa, com regra própria.
        $paragraphs = preg_split('/<\/p>/', $content);
        $first_paragraph = isset($paragraphs[0]) ? wp_strip_all_tags($paragraphs[0]) : '';
        $first_paragraph_lower = mb_strtolower($first_paragraph, 'UTF-8');

        $title_keywords = $this->extract_title_keywords($title);

        // Detecta primeira sentença (até primeiro . ! ?). Se não houver
        // pontuação, considera o parágrafo todo.
        $first_sentence = $first_paragraph;
        if (preg_match('/^(.+?[.!?])(?:\s|$)/u', $first_paragraph, $m)) {
            $first_sentence = $m[1];
        }
        $first_sentence_lower = mb_strtolower($first_sentence, 'UTF-8');

        $matched_in_first_sentence = false;
        $matched_in_paragraph = false;

        if (!empty($title_keywords) && $first_paragraph !== '') {
            foreach ($title_keywords as $kw) {
                $kw_lower = mb_strtolower($kw, 'UTF-8');
                // \b não funciona bem com acentos — usar (?<![\p{L}\p{N}]) e (?![\p{L}\p{N}])
                $regex = '/(?<![\p{L}\p{N}])' . preg_quote($kw_lower, '/') . '(?![\p{L}\p{N}])/u';
                if (preg_match($regex, $first_sentence_lower)) {
                    $matched_in_first_sentence = true;
                    $matched_in_paragraph = true;
                    break;
                }
                if (!$matched_in_paragraph && preg_match($regex, $first_paragraph_lower)) {
                    $matched_in_paragraph = true;
                }
            }
        }

        // Score:
        //  100 = palavra-chave do título aparece já na primeira sentença
        //   70 = palavra-chave aparece no primeiro parágrafo (mas não na 1ª sentença)
        //   40 = primeiro parágrafo existe mas não menciona o título
        //    0 = não há primeiro parágrafo identificável
        if ($first_paragraph === '') {
            $intro_score = 0;
        } elseif (empty($title_keywords)) {
            // Título genérico (só stopwords) — não punir o autor.
            $intro_score = 70;
        } elseif ($matched_in_first_sentence) {
            $intro_score = 100;
        } elseif ($matched_in_paragraph) {
            $intro_score = 70;
        } else {
            $intro_score = 40;
        }

        $criteria['introduction'] = [
            'score' => $intro_score,
            'details' => [
                'title_keywords'             => $title_keywords,
                'matched_in_first_sentence'  => $matched_in_first_sentence,
                'matched_in_paragraph'       => $matched_in_paragraph,
            ]
        ];

        // 2. Conclusão Definida
        // Tokeniza com regex UTF-8 (str_word_count quebra com acentos)
        $count_words_utf8 = function($txt) {
            return preg_match_all('/[\p{L}\p{N}]+/u', $txt) ?: 0;
        };

        $last_paragraph = '';
        for ($i = count($paragraphs) - 1; $i >= 0; $i--) {
            $text = wp_strip_all_tags($paragraphs[$i]);
            if ($count_words_utf8($text) > 10) {
                $last_paragraph = $text;
                break;
            }
        }

        // Indicadores de conclusão em PT, EN, DE, FR, ES
        $conclusion_indicators = [
            // PT
            'conclusão', 'considerações finais', 'em suma', 'para concluir', 'palavras finais',
            // EN
            'conclusion', 'final thoughts', 'wrapping up', 'to sum up', 'in closing',
            // DE
            'fazit', 'schlussfolgerung', 'abschließend', 'zusammenfassend',
            // FR
            'conclusion', 'en conclusion', 'pour conclure', 'mot de la fin',
            // ES
            'conclusión', 'para concluir', 'reflexiones finales', 'en conclusión',
        ];

        $has_conclusion = false;
        $last_paragraph_lower = mb_strtolower($last_paragraph, 'UTF-8');

        // Verificar no último parágrafo (com word-boundary)
        foreach ($conclusion_indicators as $indicator) {
            $escaped = preg_quote(mb_strtolower($indicator, 'UTF-8'), '/');
            if (preg_match('/(?<![\p{L}])' . $escaped . '(?![\p{L}])/u', $last_paragraph_lower)) {
                $has_conclusion = true;
                break;
            }
        }

        // Verificar também no último heading
        if (!$has_conclusion) {
            preg_match_all('/<h[2-4][^>]*>([^<]+)<\/h[2-4]>/i', $content, $all_headings);
            if (!empty($all_headings[1])) {
                $last_heading = mb_strtolower(end($all_headings[1]), 'UTF-8');
                foreach ($conclusion_indicators as $indicator) {
                    $escaped = preg_quote(mb_strtolower($indicator, 'UTF-8'), '/');
                    if (preg_match('/(?<![\p{L}])' . $escaped . '(?![\p{L}])/u', $last_heading)) {
                        $has_conclusion = true;
                        break;
                    }
                }
            }
        }

        $conclusion_score = $has_conclusion ? 100 : ($count_words_utf8($last_paragraph) >= 30 ? 60 : 0);

        $criteria['conclusion'] = [
            'score' => $conclusion_score,
            'details' => ['has_indicator' => $has_conclusion]
        ];

        // 3. Links Internos & 4. Links Externos
        // Classificação corrigida: compara HOST do link com HOST do site.
        // Resolve dois bugs anteriores:
        //   - "//cdn.example.com" (protocol-relative) era classificado como interno
        //     pela regra "começa com /". Agora é tratado como externo.
        //   - Subdomínios próprios (ex: blog.exemplo.com vs exemplo.com) eram
        //     classificados como externos. Mantemos a comparação simples por host
        //     pleno — se você tem subdomínios separados, eles são tratados como
        //     hosts distintos, comportamento esperado para a maioria dos sites.
        $site_host = wp_parse_url(home_url(), PHP_URL_HOST);
        $internal_links = 0;
        $external_links = 0;
        $links = [[], []];

        preg_match_all('#<a[^>]+href=["\']([^"\']+)["\'][^>]*>#i', $content, $links);

        if (isset($links[1]) && is_array($links[1])) {
            foreach ($links[1] as $link) {
                $link_trimmed = trim($link);
                if ($link_trimmed === '' || $link_trimmed[0] === '#') {
                    continue; // âncoras internas e vazios não contam
                }

                if (strpos($link_trimmed, '//') === 0) {
                    // Protocol-relative: //host/path → comparar host
                    $link_host = wp_parse_url('http:' . $link_trimmed, PHP_URL_HOST);
                    if ($link_host && $link_host === $site_host) {
                        $internal_links++;
                    } else {
                        $external_links++;
                    }
                } elseif (strpos($link_trimmed, '/') === 0) {
                    // Path-relative (/foo/bar): sempre interno
                    $internal_links++;
                } else {
                    $link_host = wp_parse_url($link_trimmed, PHP_URL_HOST);
                    if ($link_host) {
                        if ($link_host === $site_host) {
                            $internal_links++;
                        } else {
                            $external_links++;
                        }
                    } else {
                        // Sem host detectável (ex: "mailto:", "tel:", "javascript:")
                        // — não conta para nenhum dos dois
                        continue;
                    }
                }
            }
        }

        $internal_score = 0;
        if ($internal_links >= 3 && $internal_links <= 5) {
            $internal_score = 100;
        } elseif ($internal_links >= 2) {
            $internal_score = 80;
        } elseif ($internal_links >= 1) {
            $internal_score = 50;
        } else {
            $issues[] = ['severity' => 'suggestion', '_issue_key' => 'add_internal_links', 'impact' => 3];
        }

        $criteria['internal_links'] = [
            'score' => $internal_score,
            'details' => ['count' => $internal_links]
        ];

        // 4. Links Externos
        $external_score = 0;
        if ($external_links >= 2 && $external_links <= 4) {
            $external_score = 100; // ideal: 2-4 links externos
        } elseif ($external_links > 4) {
            $external_score = 70;  // muitos links — aceitavel mas pode diluir autoridade
        } elseif ($external_links >= 1) {
            $external_score = 50;  // poucos links externos
        }

        $criteria['external_links'] = [
            'score' => $external_score,
            'details' => ['count' => $external_links]
        ];

        // 5. Exemplos Práticos (PT, EN, DE, FR, ES)
        // Lista REVISADA: removido 'comme' (FR) — palavra comum demais ("como"/"tal como"
        // em qualquer contexto). Adicionados marcadores específicos de exemplificação.
        // i.e. NÃO incluído — significa "isto é" (definição), não "por exemplo".
        $example_indicators = [
            // PT
            'por exemplo', 'como exemplo', 'exemplificando', 'veja o exemplo',
            'considere o caso', 'imagine que', 'suponha que', 'a título de exemplo',
            // EN
            'for example', 'for instance', 'such as', 'e.g.', 'e.g',
            'take the case of', 'as an example', 'to illustrate', 'consider this',
            // DE
            'zum beispiel', 'beispielsweise', 'als beispiel',
            // FR — sem 'comme' (palavra comum demais)
            'par exemple', 'à titre d\'exemple', 'prenons le cas de',
            'à savoir', 'pour illustrer', 'voici un exemple',
            // ES
            'por ejemplo', 'como ejemplo', 'tal como', 'a modo de ejemplo',
            'pongamos el caso', 'a título de ejemplo',
        ];

        $example_count = 0;
        foreach ($example_indicators as $indicator) {
            // Word-boundary: evita "etwa" dentro de "etwas" (DE), "such" em "much such",
            // "case" em "in this case it" (que pode contar legitimamente, mas só com boundary).
            $escaped = preg_quote(mb_strtolower($indicator, 'UTF-8'), '/');
            $example_count += preg_match_all('/(?<![\p{L}])' . $escaped . '(?![\p{L}])/iu', $content_lower);
        }

        // Ratio por total de parágrafos (mais estável que contagem bruta)
        $para_count_ex = max(1, substr_count($content, '</p>'));
        $example_ratio = $example_count / $para_count_ex;

        if ($example_ratio >= 0.4) {
            $example_score = 100; // ≥1 exemplo a cada 2,5 parágrafos
        } elseif ($example_ratio >= 0.25) {
            $example_score = 80;
        } elseif ($example_ratio >= 0.1) {
            $example_score = 60;
        } elseif ($example_count > 0) {
            $example_score = 40;
        } else {
            $example_score = 0;
        }

        $criteria['examples'] = [
            'score' => $example_score,
            'details' => ['count' => $example_count, 'ratio_per_para' => round($example_ratio, 2)]
        ];

        $category_score = $this->calculate_category_score($criteria);

        return [
            'score' => $category_score,
            'criteria' => $criteria,
            'issues' => $issues
        ];
    }

    /**
     * Analisar otimização para busca generativa (MAIOR PESO)
     *
     * @param string $content
     * @param string $title
     * @param string $excerpt
     * @return array
     */
    private function analyze_generative_search($content, $title, $excerpt) {
        $criteria = [];
        $issues = [];
        $text_content = wp_strip_all_tags($content);
        $content_lower = strtolower($text_content);
        $total_words = str_word_count($text_content);

        // 1. Quick Answer (40-80 palavras no início)
        $paragraphs = preg_split('/<\/p>/', $content);
        $first_paragraph = isset($paragraphs[0]) ? wp_strip_all_tags($paragraphs[0]) : '';
        $first_paragraph_words = str_word_count($first_paragraph);
        
        $quick_answer_score = 0;
        $quick_answer_status = 'missing';
        
        if ($first_paragraph_words >= 40 && $first_paragraph_words <= 80) {
            $quick_answer_score = 100;
            $quick_answer_status = 'optimal';
        } elseif ($first_paragraph_words >= 30 && $first_paragraph_words <= 100) {
            $quick_answer_score = 70;
            $quick_answer_status = 'acceptable';
        } elseif ($first_paragraph_words > 100) {
            $quick_answer_score = 40;
            $quick_answer_status = 'too_long';
            $issues[] = ['severity' => 'important', '_issue_key' => 'quick_answer_too_long', 'impact' => 5];
        } elseif ($first_paragraph_words > 0 && $first_paragraph_words < 30) {
            // Escala proporcional: 1 palavra = ~2%, 15 palavras = ~25%, 29 palavras = ~48%
            $quick_answer_score = (int) round( ($first_paragraph_words / 30) * 50 );
            $quick_answer_status = 'too_short';
            $issues[] = ['severity' => 'suggestion', '_issue_key' => 'quick_answer_too_short', 'impact' => 3];
        } else {
            $issues[] = ['severity' => 'critical', '_issue_key' => 'quick_answer_missing', 'impact' => 8];
        }

        $criteria['quick_answer'] = [
            'score' => $quick_answer_score,
            'details' => [
                'word_count' => $first_paragraph_words,
                'status' => $quick_answer_status,
                'ideal_range' => '40-80 palavras'
            ]
        ];

        // 2. Answer Nugget Density
        // Detecta parágrafos curtos (≤80 palavras) que contêm estruturas reais de definição/resposta.
        // Um "nugget" é um parágrafo autossuficiente que responde algo diretamente.
        // Evita contar "é"/"is" soltos — exige padrão estruturado: "[Termo] [verbo] [explicação longa]"
        $nugget_count = 0;
        $all_paragraphs = preg_split('/<\/p>/i', $content);

        // Padrões de definição estruturada (verbo + conteúdo mínimo de 20 chars após)
        $nugget_patterns = [
            // PT
            '/\w+\s+(é|são|significa|define-se como|consiste em|representa|refere-se a)\s+\w.{20,}/ui',
            // EN
            '/\w+\s+(is|are|means|is defined as|consists of|represents|refers to)\s+\w.{20,}/ui',
            // DE
            '/\w+\s+(ist|sind|bedeutet|bezeichnet|besteht aus|steht für)\s+\w.{20,}/ui',
            // FR
            '/\w+\s+(est|sont|signifie|se définit comme|consiste en|représente)\s+\w.{20,}/ui',
            // ES
            '/\w+\s+(es|son|significa|se define como|consiste en|representa|se refiere a)\s+\w.{20,}/ui',
        ];

        foreach ($all_paragraphs as $para) {
            $para_text = wp_strip_all_tags($para);
            // Tokenização UTF-8 (str_word_count quebra com acentos)
            $para_words = preg_match_all('/[\p{L}\p{N}]+/u', $para_text) ?: 0;
            // Só considera parágrafos curtos a médios (nuggets reais são concisos)
            if ($para_words < 5 || $para_words > 100) continue;
            foreach ($nugget_patterns as $pattern) {
                if (preg_match($pattern, $para_text)) {
                    $nugget_count++;
                    break; // contar o parágrafo uma única vez
                }
            }
        }

        $nugget_score = 0;
        if ($nugget_count >= 4) {
            $nugget_score = 100;
        } elseif ($nugget_count >= 3) {
            $nugget_score = 80;
        } elseif ($nugget_count >= 2) {
            $nugget_score = 60;
        } elseif ($nugget_count >= 1) {
            $nugget_score = 40;
        } else {
            $issues[] = ['severity' => 'suggestion', '_issue_key' => 'low_answer_density', 'impact' => 2];
        }

        $criteria['answer_nugget_density'] = [
            'score' => $nugget_score,
            'details' => [
                'nugget_count'  => $nugget_count,
                'ideal'         => '4+ parágrafos com definição estruturada',
            ]
        ];

        // 3. Clareza da Resposta (1-3 sentenças)
        $sentences = preg_split('/[.!?]+/', $first_paragraph, -1, PREG_SPLIT_NO_EMPTY);
        $sentence_count = count(array_filter($sentences, function($s) { return strlen(trim($s)) > 10; }));
        
        $clarity_score = 0;
        if ($sentence_count >= 1 && $sentence_count <= 3) {
            $clarity_score = 100;
        } elseif ($sentence_count == 4) {
            $clarity_score = 70;
        } elseif ($sentence_count > 4) {
            $clarity_score = 40;
            $issues[] = ['severity' => 'suggestion', '_issue_key' => 'quick_answer_many_sent', 'impact' => 2];
        }

        $criteria['answer_clarity'] = [
            'score' => $clarity_score,
            'details' => [
                'sentence_count' => $sentence_count,
                'ideal_range' => '1-3 sentenças'
            ]
        ];

        // 4. Resposta Direta
        // Verifica se a PRIMEIRA sentença do post contém uma estrutura de definição real:
        // "[termo] [verbo de definição] [explicação substancial]"
        // Exige ≥15 chars após o verbo para evitar "X é Y" trivial
        $paragraphs_da = preg_split('/<\/p>/i', $content);
        $first_paragraph_da = isset($paragraphs_da[0]) ? wp_strip_all_tags($paragraphs_da[0]) : '';
        $first_sentences_da = preg_split('/(?<=[.!?])\s+/', trim($first_paragraph_da), -1, PREG_SPLIT_NO_EMPTY);
        $first_sentence = isset($first_sentences_da[0]) ? trim($first_sentences_da[0]) : '';

        $has_direct_answer = false;
        $direct_patterns = [
            // PT: "[palavra] é/são/significa/... [≥15 chars]"
            '/\b\w+\s+(é|são|significa|define-se|consiste em|representa|refere-se a)\s+.{15,}/ui',
            // EN
            '/\b\w+\s+(is|are|means|is defined as|consists of|represents|refers to)\s+.{15,}/ui',
            // DE
            '/\b\w+\s+(ist|sind|bedeutet|bezeichnet|besteht aus)\s+.{15,}/ui',
            // FR
            '/\b\w+\s+(est|sont|signifie|se définit comme|consiste en)\s+.{15,}/ui',
            // ES
            '/\b\w+\s+(es|son|significa|se define como|consiste en|representa)\s+.{15,}/ui',
        ];

        // Verificar apenas na primeira sentença
        if (strlen($first_sentence) > 20) {
            foreach ($direct_patterns as $dp) {
                if (preg_match($dp, $first_sentence)) {
                    $has_direct_answer = true;
                    break;
                }
            }
        }

        $direct_score = $has_direct_answer ? 100 : 0;

        $criteria['direct_answer'] = [
            'score' => $direct_score,
            'details' => [
                'has_direct_answer' => $has_direct_answer,
                'first_sentence'    => mb_substr($first_sentence, 0, 80),
            ]
        ];

        // 5. Estrutura FAQ - Detecção Inteligente
        $faq_count = $this->detect_faq_questions($content);
        
        $faq_score = 0;
        if ($faq_count >= 5) {
            $faq_score = 100;
        } elseif ($faq_count >= 3) {
            $faq_score = 80;
        } elseif ($faq_count >= 2) {
            $faq_score = 60;
        } elseif ($faq_count >= 1) {
            $faq_score = 40;
        }

        $criteria['faq_structure'] = [
            'score' => $faq_score,
            'details' => ['questions' => $faq_count]
        ];

        // 6. Definições por Seção
        // Mede quantas seções temáticas (H2/H3 + seu conteúdo) contêm pelo menos
        // uma definição estruturada. Diferente do nugget_density (parágrafos isolados),
        // aqui o foco é na cobertura temática: o post define os conceitos de cada seção?
        $section_definition_patterns = [
            '/\b\w+\s+(é|são|significa|define-se como|consiste em|representa)\s+\w.{15,}/ui',
            '/\b\w+\s+(is|are|means|is defined as|consists of|represents)\s+\w.{15,}/ui',
            '/\b\w+\s+(ist|sind|bedeutet|bezeichnet|besteht aus)\s+\w.{15,}/ui',
            '/\b\w+\s+(est|sont|signifie|se définit comme|consiste en)\s+\w.{15,}/ui',
            '/\b\w+\s+(es|son|significa|se define como|consiste en)\s+\w.{15,}/ui',
        ];

        // Dividir conteúdo em seções por H2/H3
        $sections = preg_split('/<h[23][^>]*>/i', $content);
        $total_sections = max(1, count($sections));
        $sections_with_definition = 0;

        foreach ($sections as $section) {
            $section_text = wp_strip_all_tags($section);
            // Tokenização UTF-8 (str_word_count quebra com acentos)
            $section_words = preg_match_all('/[\p{L}\p{N}]+/u', $section_text) ?: 0;
            if ($section_words < 10) continue;
            foreach ($section_definition_patterns as $sp) {
                if (preg_match($sp, $section_text)) {
                    $sections_with_definition++;
                    break;
                }
            }
        }

        $definition_coverage = $total_sections > 0
            ? ($sections_with_definition / $total_sections) * 100
            : 0;

        $definition_score = 0;
        if ($definition_coverage >= 70) {
            $definition_score = 100;
        } elseif ($definition_coverage >= 50) {
            $definition_score = 80;
        } elseif ($definition_coverage >= 30) {
            $definition_score = 60;
        } elseif ($definition_coverage > 0) {
            $definition_score = 40;
        }

        $criteria['definitions'] = [
            'score' => $definition_score,
            'details' => [
                'sections_total'           => $total_sections,
                'sections_with_definition' => $sections_with_definition,
                'coverage_pct'             => round($definition_coverage),
            ]
        ];

        // 7. Passo a Passo
        // Detecção combinada: lista ordenada (<ol>) OU marcadores textuais ("step 1", etc.)
        // Regex \b para evitar "step 1" dentro de "stepwise" ou similar.
        $has_ordered_list = (bool) preg_match('/<ol\b/i', $content);
        $step_patterns = [
            // PT
            'passo 1', 'passo 2', 'etapa 1', 'etapa 2',
            // EN
            'step 1', 'step 2', 'first,', 'second,', 'third,',
            // DE
            'schritt 1', 'schritt 2',
            // FR
            'étape 1', 'étape 2',
            // ES
            'paso 1', 'paso 2',
        ];

        $step_count = 0;
        foreach ($step_patterns as $pattern) {
            // Word-boundary nas extremidades para padrões alfabéticos.
            // Padrões com vírgula final ("first,") já têm boundary natural; ainda assim
            // o regex unificado aplica corretamente.
            $escaped = preg_quote(mb_strtolower($pattern, 'UTF-8'), '/');
            if (preg_match('/(?<![\p{L}])' . $escaped . '/iu', $content_lower)) {
                $step_count++;
            }
        }

        $step_score = 0;
        if ($has_ordered_list || $step_count >= 3) {
            $step_score = 100;
        } elseif ($step_count >= 2) {
            $step_score = 70;
        } elseif ($step_count >= 1) {
            $step_score = 40;
        }

        $criteria['step_by_step'] = [
            'score' => $step_score,
            'details' => ['has_ol' => $has_ordered_list, 'steps' => $step_count]
        ];

        // 8. Resumo/TL;DR
        // Detecta resumo apenas quando a palavra aparece em heading ou em bloco destacado.
        // "Conclusão" é propositalmente excluída — é outra coisa (avaliada em context/conclusion).
        // Palavras-chave em PT, EN, DE, FR, ES.
        $summary_heading_patterns = [
            // PT
            'resumo', 'tl;dr', 'em síntese', 'pontos principais', 'pontos-chave',
            'o que você aprendeu', 'principais conclusões',
            // EN
            'summary', 'tl;dr', 'key takeaways', 'key points', 'bottom line',
            'in a nutshell', 'what you learned', 'recap',
            // DE
            'zusammenfassung', 'fazit', 'kernpunkte', 'das wichtigste',
            // FR
            'résumé', 'en résumé', 'points clés', 'récapitulatif', 'l\'essentiel',
            // ES
            'resumen', 'puntos clave', 'conclusiones clave', 'en resumen', 'lo más importante',
        ];

        $has_summary = false;
        $summary_found_in = '';

        // Critério 1: palavra-chave dentro de um heading <h1>-<h4>
        preg_match_all('/<h[1-4][^>]*>([^<]+)<\/h[1-4]>/i', $content, $heading_matches);
        if (!empty($heading_matches[1])) {
            foreach ($heading_matches[1] as $heading_text) {
                $heading_lower = strtolower(trim($heading_text));
                foreach ($summary_heading_patterns as $pattern) {
                    if (strpos($heading_lower, strtolower($pattern)) !== false) {
                        $has_summary = true;
                        $summary_found_in = 'heading';
                        break 2;
                    }
                }
            }
        }

        // Critério 2: bloco <strong> ou <b> isolado no início de parágrafo com palavra-chave
        // Ex: <p><strong>TL;DR:</strong> ...</p>  ou  <p><b>Resumo:</b> ...</p>
        if (!$has_summary) {
            preg_match_all('/<p[^>]*>\s*<(?:strong|b)[^>]*>([^<]{3,60})<\/(?:strong|b)>/i', $content, $bold_matches);
            if (!empty($bold_matches[1])) {
                foreach ($bold_matches[1] as $bold_text) {
                    $bold_lower = strtolower(trim($bold_text));
                    foreach ($summary_heading_patterns as $pattern) {
                        if (strpos($bold_lower, strtolower($pattern)) !== false) {
                            $has_summary = true;
                            $summary_found_in = 'bold_paragraph';
                            break 2;
                        }
                    }
                }
            }
        }

        // Critério 3: bloco <blockquote> com palavra-chave (padrão comum de TL;DR destacado)
        if (!$has_summary) {
            preg_match_all('/<blockquote[^>]*>(.*?)<\/blockquote>/is', $content, $bq_matches);
            if (!empty($bq_matches[1])) {
                foreach ($bq_matches[1] as $bq_text) {
                    $bq_lower = strtolower(wp_strip_all_tags($bq_text));
                    foreach ($summary_heading_patterns as $pattern) {
                        if (strpos($bq_lower, strtolower($pattern)) !== false) {
                            $has_summary = true;
                            $summary_found_in = 'blockquote';
                            break 2;
                        }
                    }
                }
            }
        }

        $summary_score = 0;
        if ($has_summary) {
            // Bonus se encontrado em heading (estrutura mais clara para IAs)
            $summary_score = ($summary_found_in === 'heading') ? 100 : 80;
        }

        $criteria['summary'] = [
            'score'   => $summary_score,
            'details' => [
                'has_summary'   => $has_summary,
                'found_in'      => $summary_found_in,
            ]
        ];

        $category_score = $this->calculate_category_score($criteria);

        return [
            'score' => $category_score,
            'criteria' => $criteria,
            'issues' => $issues
        ];
    }

    /**
     * Analisar formatação técnica
     *
     * @param string $content
     * @return array
     */
    private function analyze_technical($content) {
        $criteria = [];
        $issues = [];

        // 1. Imagens Otimizadas
        $total_images = 0;
        $images_with_alt = 0;
        
        if (preg_match_all('#<img[^>]+>#i', $content, $images) && isset($images[0])) {
            $total_images = count($images[0]);
            
            foreach ($images[0] as $img) {
                if (preg_match('#alt=["\'][^"\']+["\']#', $img)) {
                    $images_with_alt++;
                }
            }
        }

        // Sem imagens: score baixo — conteúdo sem imagem tem menos chance de citação por IA
        // Com imagens: score proporcional ao ratio com alt text (0-100%)
        if ($total_images === 0) {
            $image_score = 30;
        } elseif ($images_with_alt === $total_images) {
            $image_score = 100;
        } elseif ($images_with_alt > 0) {
            $image_score = (int) round(($images_with_alt / $total_images) * 100);
        } else {
            $image_score = 0; // tem imagens mas nenhuma com alt
        }

        $criteria['images'] = [
            'score' => round($image_score),
            'details' => ['total' => $total_images, 'with_alt' => $images_with_alt]
        ];

        // 2. Vídeos Incorporados
        $video_patterns = ['<iframe', '<video', 'youtube.com', 'vimeo.com', 'youtu.be'];
        $has_video = false;

        foreach ($video_patterns as $pattern) {
            if (stripos($content, $pattern) !== false) {
                $has_video = true;
                break;
            }
        }

        // N/A quando não há vídeo — não penaliza posts sem vídeo
        $criteria['videos'] = [
            'details' => ['has_video' => $has_video]
        ];
        if ($has_video) {
            $criteria['videos']['score'] = 100;
        }

        // 3. Formatação de Código
        // Word-boundary evita falsos positivos em <precondition>, <codebase>, etc.
        $has_pre = (bool) preg_match('/<pre\b/i', $content);
        $has_code = (bool) preg_match('/<code\b/i', $content);

        // N/A quando não há código — só avalia a formatação se houver código no post
        $criteria['code_formatting'] = [
            'details' => ['has_pre' => $has_pre, 'has_code' => $has_code]
        ];
        if ($has_pre && $has_code) {
            $criteria['code_formatting']['score'] = 100;
        } elseif ($has_pre || $has_code) {
            $criteria['code_formatting']['score'] = 70;
        }

        // 4. Tabelas Estruturadas
        // Word-boundary evita falso positivo em <tablecaption>, <thr>, etc.
        $has_table = (bool) preg_match('/<table\b/i', $content);
        $has_th = (bool) preg_match('/<th\b/i', $content);

        // N/A quando não há tabela — não penaliza posts sem dados comparativos
        $criteria['tables'] = [
            'details' => ['has_table' => $has_table, 'has_headers' => $has_th]
        ];
        if ($has_table && $has_th) {
            $criteria['tables']['score'] = 100;
        } elseif ($has_table) {
            $criteria['tables']['score'] = 70;
        }

        // 5. Blockquotes
        // Word-boundary regex (substr_count pegava qualquer "<blockquote" como substring).
        $blockquote_count = preg_match_all('/<blockquote\b/i', $content);

        // N/A quando não há blockquote — não penaliza posts sem citações
        $criteria['blockquotes'] = [
            'details' => ['count' => $blockquote_count]
        ];
        if ($blockquote_count >= 2) {
            $criteria['blockquotes']['score'] = 100;
        } elseif ($blockquote_count >= 1) {
            $criteria['blockquotes']['score'] = 70;
        }

        $category_score = $this->calculate_category_score($criteria);

        return [
            'score' => $category_score,
            'criteria' => $criteria,
            'issues' => $issues
        ];
    }

    /**
     * Analisar autoridade e confiabilidade
     *
     * @param \WP_Post $post
     * @return array
     */
    private function analyze_authority($post) {
        $criteria = [];
        $issues = [];
        $content = $post->post_content;

        // 1. Autor Identificado
        $author_id = $post->post_author;
        $author_name = get_the_author_meta('display_name', $author_id);
        $author_bio = get_the_author_meta('description', $author_id);

        $author_score = 0;
        if (!empty($author_name)) {
            $author_score += 50;
        }
        if (!empty($author_bio) && mb_strlen($author_bio, 'UTF-8') > 50) {
            $author_score += 50;
        } elseif (!empty($author_bio)) {
            $author_score += 25;
        }

        $criteria['author_info'] = [
            'score' => $author_score,
            'details' => ['has_name' => !empty($author_name), 'has_bio' => !empty($author_bio)]
        ];

        // 2. Data de Publicação — verifica antiguidade do conteúdo original
        // (distinta de Última Atualização, que mede edições recentes)
        $publish_date = $post->post_date;
        $days_since_publish = !empty($publish_date)
            ? (time() - strtotime($publish_date)) / (60 * 60 * 24)
            : 9999;

        // Posts novos são neutros (100%); conteúdo muito antigo sem atualização perde pontos
        // Este critério combina com update_date para penalizar apenas conteúdo antigo E não atualizado
        if ($days_since_publish <= 365) {
            $publish_score = 100; // menos de 1 ano — fresco
        } elseif ($days_since_publish <= 730) {
            $publish_score = 80;  // 1-2 anos
        } elseif ($days_since_publish <= 1460) {
            $publish_score = 60;  // 2-4 anos
        } else {
            $publish_score = 40;  // mais de 4 anos
        }

        $criteria['publish_date'] = [
            'score' => $publish_score,
            'details' => ['date' => $publish_date, 'days_since_publish' => round($days_since_publish)]
        ];

        // 3. Última Atualização — composto (Release A, pós-Google I/O 2026)
        //
        // AI agents (Gemini, ChatGPT, Claude com web access) decidem re-crawl
        // olhando: (a) data de modificação do post e (b) sinal de dateModified
        // estruturado no JSON-LD. Sem o JSON-LD, o agente fica cego ao sinal
        // mais barato de freshness.
        //
        // Composição:
        //   75% — recência de post_modified (lógica original mantida)
        //   25% — presença de dateModified renderizável no schema JSON-LD
        //         (= schema habilitado + conteúdo suficiente para o BlogPosting
        //          ser gerado, pois é nessas condições que GeoIaWpSchemaGenerator
        //          inclui o post_modified_gmt como dateModified)

        $modified_date = $post->post_modified;
        $days_since_update = (time() - strtotime($modified_date)) / (60 * 60 * 24);

        // ── Sinal 1: recência (75%) ──
        $recency_score = 0;
        if ($days_since_update <= 30) {
            $recency_score = 100;
        } elseif ($days_since_update <= 90) {
            $recency_score = 80;
        } elseif ($days_since_update <= 180) {
            $recency_score = 60;
        } elseif ($days_since_update <= 365) {
            $recency_score = 40;
        } else {
            $recency_score = 20;
        }

        // ── Sinal 2: dateModified renderizável no schema (25%) ──
        // Espelha as condições de GeoIaWpSchemaGenerator: schema ativo +
        // conteúdo com ao menos 50 palavras (threshold do calculate_schema_score).
        $schema_enabled = (bool) get_option('georankopt_enable_schema_markup', 1);
        $word_count_for_schema = str_word_count(wp_strip_all_tags($post->post_content));
        $datemodified_renderable = ($schema_enabled && $word_count_for_schema >= 50);
        $datemodified_score = $datemodified_renderable ? 100 : 0;

        // Score final ponderado — denominador continua sendo 1 critério na
        // categoria authority (5 critérios), portanto não há recalibração
        // estrutural de scores.
        $update_score = (int) round(($recency_score * 0.75) + ($datemodified_score * 0.25));

        $criteria['update_date'] = [
            'score' => $update_score,
            'details' => [
                'days_since'              => round($days_since_update),
                'recency_score'           => $recency_score,
                'datemodified_renderable' => $datemodified_renderable,
            ]
        ];

        // 4. Fontes Citadas
        // Conta apenas links externos com texto âncora real — exclui links de imagem pura
        // (banners, logos, afiliados com <img> dentro do <a> sem texto visível)
        $source_count = 0;
        if (preg_match_all('#<a[^>]+href=["\']https?://[^"\']+["\'][^>]*>(.*?)</a>#is', $content, $source_matches) && isset($source_matches[1])) {
            foreach ($source_matches[1] as $anchor_content) {
                $anchor_text = trim(wp_strip_all_tags($anchor_content));
                // Conta como fonte apenas se tiver texto âncora real (≥3 chars, não só ícone)
                if (mb_strlen($anchor_text, 'UTF-8') >= 3) {
                    $source_count++;
                }
            }
        }

        $source_score = 0;
        if ($source_count >= 3) {
            $source_score = 100;
        } elseif ($source_count >= 2) {
            $source_score = 80;
        } elseif ($source_count >= 1) {
            $source_score = 50;
        }

        $criteria['sources_cited'] = [
            'score' => $source_score,
            'details' => ['count' => $source_count]
        ];

        // 5. Disclaimers/Avisos
        // Lista revisada: termos específicos que minimizam falsos positivos.
        // Antes: 'note:' batia em "footnote", "annotate"; 'aviso' batia em "avisozinho".
        // Agora: termos compostos ou com pontuação reduzem ruído drasticamente.
        $disclaimer_patterns = [
            // PT
            'disclaimer', 'aviso legal', 'nota importante', 'atenção:', 'observação importante',
            'isenção de responsabilidade',
            // EN
            'legal notice', 'important note', 'please note:', 'warning:',
            // (mantemos 'disclaimer' acima — termo único universal e específico o suficiente)
            // DE
            'haftungsausschluss', 'wichtiger hinweis', 'achtung:',
            // FR
            'avertissement', 'note importante', 'mention légale',
            // ES
            'aviso legal', 'nota importante', 'advertencia:',
        ];

        $has_disclaimer = false;
        $content_lower = strtolower($content);

        foreach ($disclaimer_patterns as $pattern) {
            // Word-boundary nas extremidades alfabéticas (palavras com `:` ou espaço
            // já têm boundary natural, mas o regex unificado aplica corretamente em ambos).
            $escaped = preg_quote(mb_strtolower($pattern, 'UTF-8'), '/');
            if (preg_match('/(?<![\p{L}])' . $escaped . '(?![\p{L}])/u', $content_lower)) {
                $has_disclaimer = true;
                break;
            }
        }

        // Disclaimer presente = bônus; ausente = base baixa
        // A maioria dos posts não precisa de disclaimer, mas dar 70% inflava o score
        $disclaimer_score = $has_disclaimer ? 100 : 30;

        $criteria['disclaimers'] = [
            'score' => $disclaimer_score,
            'details' => ['has_disclaimer' => $has_disclaimer]
        ];

        $category_score = $this->calculate_category_score($criteria);

        return [
            'score' => $category_score,
            'criteria' => $criteria,
            'issues' => $issues
        ];
    }

    /**
     * Calcular score da categoria baseado nos critérios
     *
     * @param array $criteria
     * @return int
     */
    private function calculate_category_score($criteria) {
        $total = 0;
        $count = 0;

        foreach ($criteria as $criterion) {
            if (isset($criterion['score'])) {
                $total += $criterion['score'];
                $count++;
            }
        }

        return $count > 0 ? round($total / $count) : 0;
    }

    /**
     * Gerar recomendações baseadas na análise.
     * As recomendações são armazenadas com chaves internas para permitir
     * tradução dinâmica no momento da exibição via translate_recommendations().
     *
     * @param array $analysis
     * @return array
     */
    private function generate_recommendations($analysis) {
        $recommendations = [
            'critical' => [],
            'important' => [],
            'suggestion' => []
        ];

        // Mapa estático: _issue_key → criterion_key que ela cobre
        // Garante que nunca apareça a mesma recomendação por dois caminhos diferentes
        $issue_key_covers = [
            'multiple_h1'              => 'heading_hierarchy',
            'heading_jumps'            => 'heading_hierarchy',
            'h2_too_few'               => 'heading_hierarchy',
            'paragraphs_too_long'      => 'paragraph_density',
            'sentences_too_long'       => 'sentence_length',
            'add_lists'                => 'lists_enumerations',
            'high_keyword_density'     => 'focus_keyword',
            'meta_description_missing' => 'meta_description',
            'add_internal_links'       => 'internal_links',
            'quick_answer_too_long'    => 'quick_answer',
            'quick_answer_too_short'   => 'quick_answer',
            'quick_answer_missing'     => 'quick_answer',
            'low_answer_density'       => 'answer_nugget_density',
            'quick_answer_many_sent'   => 'answer_clarity',
        ];

        // 1ª passagem: coletar issues explícitas e registrar critérios já cobertos
        $covered_criteria = [];
        foreach ($analysis as $category => $data) {
            if (isset($data['issues'])) {
                foreach ($data['issues'] as $issue) {
                    $severity = $issue['severity'] ?? 'suggestion';
                    $recommendations[$severity][] = $issue;
                    // Marcar o critério coberto por esta issue
                    if (isset($issue['_issue_key'], $issue_key_covers[$issue['_issue_key']])) {
                        $covered_criteria[$issue_key_covers[$issue['_issue_key']]] = true;
                    }
                }
            }
        }

        // 2ª passagem: score baixo — só para critérios não cobertos por issue explícita
        foreach ($analysis as $category => $data) {
            if (isset($data['criteria'])) {
                foreach ($data['criteria'] as $criterion_key => $criterion) {
                    if (isset($covered_criteria[$criterion_key])) {
                        continue; // já tem issue explícita — pular
                    }
                    if (isset($criterion['score']) && $criterion['score'] < 50) {
                        $impact = isset($this->criterion_translation_keys[$category][$criterion_key]['impact'])
                            ? $this->criterion_translation_keys[$category][$criterion_key]['impact']
                            : 3;
                        $recommendations['important'][] = [
                            '_category'  => $category,
                            '_criterion' => $criterion_key,
                            'severity'   => 'important',
                            'impact'     => $impact,
                        ];
                    }
                }
            }
        }

        return $recommendations;
    }

    /**
     * Obter dados completos de recomendação
     *
     * @param string $category
     * @param string $criterion
     * @param int $score
     * @return array
     */
    private function get_recommendation_data($category, $criterion, $score) {
        // Usa criterion_translation_keys como fonte única de verdade
        if ( isset( $this->criterion_translation_keys[ $category ][ $criterion ] ) ) {
            $entry = $this->criterion_translation_keys[ $category ][ $criterion ];
            return [
                'message'     => self::translate_string( $entry['message'] ),
                'description' => self::translate_string( $entry['description'] ),
                'impact'      => $entry['impact'] ?? 3,
            ];
        }

        return [
            // translators: %s is the name of the criterion to improve.
            'message'     => sprintf( __( 'Improve the %s criterion', 'geo-rank-optimizer' ), $criterion ),
            'description' => __( 'Optimize this aspect of the content', 'geo-rank-optimizer' ),
            'impact'      => 3,
        ];
    }


    /**
     * Obter mensagem de recomendação (legado)
     *
     * @param string $category
     * @param string $criterion
     * @param int $score
     * @return string
     */
    private function get_recommendation_message($category, $criterion, $score) {
        $messages = [
            'structure' => [
                'heading_hierarchy' => __('Improve title hierarchy (H1, H2, H3)', 'geo-rank-optimizer'),
                'paragraph_density' => __('Adjust paragraph size (40-100 words)', 'geo-rank-optimizer'),
                'sentence_length' => __('Reduce sentence length (15-20 words)', 'geo-rank-optimizer'),
                'lists_enumerations' => __('Add structured lists to the content', 'geo-rank-optimizer'),
            ],
            'semantic' => [
                'focus_keyword' => __('Optimize keyword density (1-2%)', 'geo-rank-optimizer'),
                'semantic_variations' => __('Enrich the vocabulary used in the content', 'geo-rank-optimizer'),
                'named_entities' => __('Mention relevant named entities', 'geo-rank-optimizer'),
                'text_cohesion' => __('Add more connectives and transitions', 'geo-rank-optimizer'),
                'topic_depth' => __('Deepen the topic coverage', 'geo-rank-optimizer'),
            ],
            'seo_technical' => [
                'meta_title' => __('Optimize the title (50-60 characters)', 'geo-rank-optimizer'),
                'meta_description' => __('Add meta description (150-160 characters)', 'geo-rank-optimizer'),
                'schema_markup' => __('Configure Schema Markup (JSON-LD)', 'geo-rank-optimizer'),
                'open_graph' => __('Configure Open Graph tags', 'geo-rank-optimizer'),
                'canonical_url' => __('Optimize the URL slug', 'geo-rank-optimizer'),
            ],
            'readability' => [
                'flesch_kincaid' => __('Simplify the text for better readability', 'geo-rank-optimizer'),
                'active_voice' => __('Use more active voice in sentences', 'geo-rank-optimizer'),
                'word_repetition' => __('Vary the vocabulary to avoid repetition', 'geo-rank-optimizer'),
                'transition_words' => __('Add more transition words', 'geo-rank-optimizer'),
                'complex_words' => __('Replace complex words with simple ones', 'geo-rank-optimizer'),
            ],
            'context' => [
                'introduction' => __('Improve the content introduction', 'geo-rank-optimizer'),
                'conclusion' => __('Add a clear conclusion', 'geo-rank-optimizer'),
                'internal_links' => __('Add internal links (3-5 recommended)', 'geo-rank-optimizer'),
                'external_links' => __('Add links to external sources', 'geo-rank-optimizer'),
                'examples' => __('Include practical examples', 'geo-rank-optimizer'),
            ],
            'generative_search' => [
                'direct_answer' => __('Begin the first sentence with a definition pattern: "[Topic] is/means [explanation]" so AIs can extract your answer as a featured snippet', 'geo-rank-optimizer'),
                'faq_structure' => __('Add frequently asked questions (FAQ)', 'geo-rank-optimizer'),
                'definitions' => __('Include clear definitions of the terms', 'geo-rank-optimizer'),
                'step_by_step' => __('Add step-by-step instructions', 'geo-rank-optimizer'),
                'summary' => __('Include a summary or TL;DR', 'geo-rank-optimizer'),
            ],
            'technical_formatting' => [
                'images' => __('Add alt text to all images', 'geo-rank-optimizer'),
                'videos' => __('Consider embedding relevant videos', 'geo-rank-optimizer'),
                'code_formatting' => __('Format code blocks correctly', 'geo-rank-optimizer'),
                'tables' => __('Use tables for structured data', 'geo-rank-optimizer'),
                'blockquotes' => __('Use blockquotes for citations', 'geo-rank-optimizer'),
            ],
            'authority' => [
                'author_info' => __('Complete the author information', 'geo-rank-optimizer'),
                'publish_date' => __('Check the publication date', 'geo-rank-optimizer'),
                'update_date' => __('Keep content fresh and ensure JSON-LD dateModified is rendered', 'geo-rank-optimizer'),
                'sources_cited' => __('Cite reliable sources', 'geo-rank-optimizer'),
                'disclaimers' => __('Add warnings when necessary', 'geo-rank-optimizer'),
            ],
        ];

        // translators: %s is the name of the criterion to improve.
        return $messages[$category][$criterion] ?? sprintf(__('Improve the %s criterion', 'geo-rank-optimizer'), $criterion);
    }

    /**
     * Contar sílabas em um texto (aproximação para português)
     *
     * @param string $text
     * @return int
     */
    private function count_syllables($text) {
        $text = strtolower($text);
        $vowels = 'aeiouáéíóúàèìòùâêîôûãõ';
        $count = 0;
        $prev_was_vowel = false;

        for ($i = 0; $i < mb_strlen($text); $i++) {
            $char = mb_substr($text, $i, 1);
            $is_vowel = mb_strpos($vowels, $char) !== false;

            if ($is_vowel && !$prev_was_vowel) {
                $count++;
            }

            $prev_was_vowel = $is_vowel;
        }

        return max(1, $count);
    }

    /**
     * Analisar variações semânticas LSI (Latent Semantic Indexing).
     *
     * Avalia a riqueza lexical real do texto de forma agnóstica a idioma e nicho:
     * 1. Diversidade lexical: razão entre palavras únicas e total de palavras
     * 2. Co-ocorrência: termos significativos que aparecem nos mesmos parágrafos
     *    que a keyword principal (indicam campo semântico real)
     * 3. Score combinado, normalizado em 0-100
     *
     * @param string $text_content Texto sem HTML
     * @param array  $keyword_words Palavras da keyword-foco
     * @return array score, unique_words, diversity, co_occurrence_count
     */

    /**
     * Retorna lista centralizada de stopwords multilíngue (PT, EN, DE, FR, ES).
     * Usada em analyze_lsi_variations, word_repetition e outros critérios.
     *
     * @return array
     */
    private function get_multilingual_stopwords() {
        return [
            // PT
            'a','ao','aos','as','com','da','das','de','do','dos','e','em','era',
            'essa','esse','eu','isso','mas','na','nas','no','nos','o','os',
            'ou','para','pela','pelo','pelos','por','que','se','ser','sua',
            'suas','tem','também','um','uma','umas','uns','você','como',
            'são','foi','ele','ela','eles','elas','isto','mais','já','pode',
            'não','ter','seu','seus','todo','toda','todos','aqui','assim',
            'bem','cada','entre','esse','estes','foram','há','isso','já',
            'lhe','me','mesmo','meu','minha','muito','nem','nós','num',
            'numa','pela','pelos','pelas','pouco','quem','será','será',
            // EN
            'a','an','the','and','or','but','in','on','at','to','for',
            'of','with','is','was','are','were','be','been','has','have',
            'had','do','does','did','will','would','can','could','should',
            'may','might','that','this','these','those','it','its','from',
            'as','by','not','also','which','when','where','who','how',
            'all','any','both','each','few','more','most','other','some',
            'such','than','too','very','just','about','into','through',
            // DE
            'der','die','das','ein','eine','und','oder','aber','in','auf',
            'an','zu','von','mit','ist','war','sind','werden','hat','haben',
            'bei','auch','nicht','als','wenn','durch','sich','des','dem','den',
            'ihm','ihr','sein','wir','sie','er','es','man','nach','vor',
            'noch','schon','dann','hier','so','wie','aus','um','bis',
            // FR
            'le','la','les','un','une','des','et','ou','mais','dans','sur',
            'à','de','du','en','par','est','sont','été','avoir','avec',
            'que','qui','ne','pas','plus','aussi','ce','se','au','aux',
            'même','tout','cette','ces','mon','ton','son','nos','vos','leur',
            'lui','nous','vous','ils','elles','je','tu','on','si','car',
            // ES
            'el','la','los','las','un','una','y','o','pero','en','sobre',
            'a','de','del','con','es','son','fue','ser','por','para',
            'que','no','también','este','esta','su','sus','lo','al','se',
            'mi','tu','nos','vos','les','hay','muy','más','menos','todo',
            'como','cuando','donde','quien','cual','sin','sobre','entre',
        ];
    }

    private function analyze_lsi_variations($text_content, $keyword_words) {
        // Usa lista centralizada de stopwords multilíngue
        $stopwords = $this->get_multilingual_stopwords();

        // Tokenizar: apenas palavras com 4+ caracteres
        $all_words = [];
        preg_match_all('/\b[\p{L}]{4,}\b/u', strtolower($text_content), $matches);
        if (!empty($matches[0])) {
            $all_words = array_filter($matches[0], function($w) use ($stopwords) {
                return !in_array($w, $stopwords);
            });
        }

        $total_significant = count($all_words);
        $unique_words      = count(array_unique($all_words));

        // 1. Diversidade lexical: razão unique/total (ideal: > 0.4 para textos ricos)
        $diversity = $total_significant > 0
            ? round($unique_words / $total_significant, 3)
            : 0;

        // Score de diversidade (0-50 pontos)
        // Cap de diversidade por volume — textos muito curtos tem diversidade artificialmente alta
        if ($total_significant < 50)       { $ds_cap = 10; }
        elseif ($total_significant < 150)  { $ds_cap = 25; }
        elseif ($total_significant < 300)  { $ds_cap = 35; }
        else                               { $ds_cap = 50; }

        if ($diversity >= 0.55) {
            $diversity_score = 50;
        } elseif ($diversity >= 0.45) {
            $diversity_score = 40;
        } elseif ($diversity >= 0.35) {
            $diversity_score = 30;
        } elseif ($diversity >= 0.25) {
            $diversity_score = 20;
        } else {
            $diversity_score = 10;
        }
        $diversity_score = min($diversity_score, $ds_cap);

        // 2. Co-ocorrência: termos significativos nos mesmos parágrafos da keyword
        // Indica que o texto aborda o campo semântico completo do tema
        $co_occurrence_count = 0;
        if (!empty($keyword_words)) {
            $paragraphs = preg_split('/[\n\r]{2,}|<\/p>/i', $text_content);
            $keyword_paragraphs = [];

            foreach ($paragraphs as $para) {
                $para_lower = strtolower($para);
                foreach ($keyword_words as $kw) {
                    if (strlen($kw) > 2 && strpos($para_lower, $kw) !== false) {
                        $keyword_paragraphs[] = $para_lower;
                        break;
                    }
                }
            }

            if (!empty($keyword_paragraphs)) {
                $co_words = [];
                foreach ($keyword_paragraphs as $para) {
                    preg_match_all('/\b[\p{L}]{4,}\b/u', $para, $pm);
                    if (!empty($pm[0])) {
                        foreach ($pm[0] as $w) {
                            if (!in_array($w, $stopwords) && !in_array($w, $keyword_words)) {
                                $co_words[] = $w;
                            }
                        }
                    }
                }
                $co_occurrence_count = count(array_unique($co_words));
            }
        }

        // Score de co-ocorrência (0-50 pontos)
        if ($co_occurrence_count >= 40) {
            $co_score = 50;
        } elseif ($co_occurrence_count >= 25) {
            $co_score = 40;
        } elseif ($co_occurrence_count >= 15) {
            $co_score = 30;
        } elseif ($co_occurrence_count >= 8) {
            $co_score = 20;
        } elseif ($co_occurrence_count >= 3) {
            $co_score = 10;
        } else {
            $co_score = 0;
        }

        $score = min(100, $diversity_score + $co_score);

        return [
            'score'              => $score,
            'unique_words'       => $unique_words,
            'diversity'          => $diversity,
            'co_occurrence_count'=> $co_occurrence_count,
        ];
    }

    /**
     * Contar subtópicos
     *
     * @param string $content
     * @return int
     */
    /**
     * Extrai a sequência de níveis de heading do conteúdo, na ordem em que aparecem.
     *
     * Retorna um array de inteiros representando os níveis (1 = H1, 2 = H2, etc.).
     * Usado pelo critério `heading_hierarchy` para detectar saltos (ex: H2 → H4
     * sem H3 entre eles).
     *
     * @param string $content
     * @return array<int> Sequência de níveis de heading (1-6).
     */
    private function extract_headings_sequence($content) {
        if (!preg_match_all('/<h([1-6])\b[^>]*>/i', $content, $matches, PREG_SET_ORDER)) {
            return [];
        }
        $sequence = [];
        foreach ($matches as $m) {
            $sequence[] = (int) $m[1];
        }
        return $sequence;
    }

    /**
     * Extrai palavras-chave significativas do título de um post.
     *
     * Estratégia: tokenizar pelo whitespace e por separadores comuns, normalizar
     * para minúsculas (preservando acentos) e descartar stopwords (PT/EN/ES/FR/DE)
     * e palavras com menos de 4 caracteres.
     *
     * @param string $title Título cru do post.
     * @return array Lista de palavras-chave em minúsculas, sem duplicatas.
     */
    private function extract_title_keywords($title) {
        $title = (string) $title;
        if ($title === '') {
            return [];
        }
        // Decode HTML entities (&amp; → &), tirar tags se houver.
        $title = wp_strip_all_tags($title);
        $title = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $title_lower = mb_strtolower($title, 'UTF-8');

        // Tokenizar: qualquer sequência de letras/dígitos é um token.
        // \p{L}=letras Unicode (cobre acentos), \p{N}=dígitos.
        if (!preg_match_all('/[\p{L}\p{N}]+/u', $title_lower, $matches)) {
            return [];
        }
        $tokens = $matches[0];

        // Stopwords nos 5 idiomas suportados (lista pragmática, não exaustiva).
        static $stopwords = null;
        if ($stopwords === null) {
            $stopwords = array_flip([
                // PT
                'para', 'pelo', 'pela', 'pelos', 'pelas', 'sobre', 'como', 'quando',
                'onde', 'porque', 'porquê', 'qual', 'quais', 'esse', 'essa', 'esses',
                'essas', 'isto', 'isso', 'aquilo', 'este', 'esta', 'estes', 'estas',
                'aquele', 'aquela', 'aqueles', 'aquelas', 'mais', 'menos', 'muito',
                'pouco', 'então', 'também', 'apenas', 'somente', 'tudo', 'nada',
                'algo', 'alguém', 'ninguém', 'cada', 'todo', 'toda', 'todos', 'todas',
                'pode', 'podem', 'deve', 'devem', 'fazer', 'feito', 'feita', 'sendo',
                'estar', 'estão', 'estava', 'foram', 'fosse', 'seria', 'serão',
                // EN
                'about', 'after', 'again', 'against', 'because', 'before', 'being',
                'below', 'between', 'both', 'doing', 'down', 'during', 'each',
                'from', 'further', 'have', 'having', 'here', 'into', 'just',
                'more', 'most', 'only', 'other', 'over', 'same', 'should', 'some',
                'such', 'than', 'that', 'them', 'then', 'there', 'these', 'they',
                'this', 'those', 'through', 'under', 'until', 'very', 'were',
                'what', 'when', 'where', 'which', 'while', 'with', 'would', 'your',
                'will', 'whilst', 'yourself', 'yours',
                // ES
                'pero', 'porque', 'cuando', 'donde', 'cómo', 'cuál', 'cuáles', 'esto',
                'esta', 'este', 'estos', 'estas', 'eso', 'ese', 'esa', 'esos',
                'esas', 'aquel', 'aquella', 'aquellos', 'aquellas', 'todo', 'toda',
                'todos', 'todas', 'sobre', 'desde', 'hasta', 'entre', 'durante',
                'mediante', 'según', 'sino', 'aunque', 'mientras', 'también',
                'tanto', 'tampoco', 'siempre', 'nunca', 'jamás', 'antes',
                'después', 'luego', 'entonces', 'mismo', 'misma', 'mismos',
                'mismas', 'otro', 'otra', 'otros', 'otras', 'cada', 'algún',
                'alguna', 'algunos', 'algunas', 'mucho', 'mucha', 'muchos',
                'muchas', 'poco', 'poca', 'pocos', 'pocas',
                // FR
                'avec', 'sans', 'dans', 'pour', 'mais', 'donc', 'cela', 'cette',
                'cettes', 'celui', 'celle', 'ceux', 'celles', 'sont', 'être',
                'avoir', 'fait', 'faire', 'faisant', 'comme', 'aussi', 'alors',
                'puis', 'enfin', 'depuis', 'jusqu', 'jusque', 'pendant', 'durant',
                'avant', 'après', 'entre', 'parmi', 'malgré', 'selon', 'leur',
                'leurs', 'votre', 'vos', 'notre', 'nos', 'mon', 'ton', 'son',
                'ses', 'mes', 'tes', 'plus', 'moins', 'très', 'beaucoup',
                'autre', 'autres', 'même', 'mêmes', 'tout', 'tous', 'toute',
                'toutes', 'aucun', 'aucune', 'quel', 'quels', 'quelle', 'quelles',
                'quoi', 'dont',
                // DE
                'aber', 'oder', 'auch', 'noch', 'nach', 'nur', 'sehr', 'schon',
                'doch', 'denn', 'dann', 'damit', 'dass', 'wenn', 'weil', 'obwohl',
                'während', 'bevor', 'nachdem', 'sobald', 'solange', 'falls',
                'durch', 'gegen', 'ohne', 'statt', 'trotz', 'wegen', 'außer',
                'zwischen', 'unter', 'über', 'neben', 'hinter', 'vor', 'auf',
                'von', 'für', 'mit', 'bei', 'aus', 'seit', 'einer', 'eine',
                'einen', 'einem', 'eines', 'der', 'die', 'das', 'den', 'dem',
                'des', 'dieser', 'diese', 'dieses', 'diesen', 'jeder', 'jede',
                'jedes', 'jeden', 'mein', 'dein', 'sein', 'ihr', 'unser', 'euer',
                'wenn', 'wäre', 'sind', 'haben', 'hatte', 'wird', 'werden',
                'kann', 'können', 'soll', 'sollen', 'muss', 'müssen', 'darf',
                'dürfen', 'mehr', 'wenig', 'viele', 'andere', 'anderen',
            ]);
        }

        $keywords = [];
        $seen = [];
        foreach ($tokens as $tok) {
            if (mb_strlen($tok, 'UTF-8') < 4) {
                continue;
            }
            if (isset($stopwords[$tok])) {
                continue;
            }
            if (isset($seen[$tok])) {
                continue;
            }
            $seen[$tok] = true;
            $keywords[] = $tok;
        }
        return $keywords;
    }

    /**
     * Contar subtópicos (H2 + H3)
     *
     * @param string $content
     * @return int
     */
    private function count_subtopics($content) {
        $h2_count = substr_count(strtolower($content), '<h2');
        $h3_count = substr_count(strtolower($content), '<h3');

        return $h2_count + $h3_count;
    }

    /**
     * Detectar perguntas de FAQ de forma inteligente
     *
     * @param string $content
     * @return int
     */
    private function detect_faq_questions($content) {
        $faq_count = 0;

        // Padrão 1: <h2>Pergunta?</h2>
        if (preg_match_all('#<h2[^>]*>([^<]*\?[^<]*)<\/h2>#i', $content, $matches) && isset($matches[0])) {
            $faq_count += count($matches[0]);
        }

        // Padrão 2: <h3>Pergunta?</h3>
        if (preg_match_all('#<h3[^>]*>([^<]*\?[^<]*)<\/h3>#i', $content, $matches) && isset($matches[0])) {
            $faq_count += count($matches[0]);
        }

        // Padrão 3: <strong>Pergunta?</strong> ou <b>Pergunta?</b>
        if (preg_match_all('#<(?:strong|b)[^>]*>([^<]*\?[^<]*)<\/(?:strong|b)>#i', $content, $matches) && isset($matches[0])) {
            $faq_count += count($matches[0]);
        }

        // Padrão 4: <p><strong>Pergunta?</strong></p>
        if (preg_match_all('#<p[^>]*>\s*<(?:strong|b)[^>]*>([^<]*\?[^<]*)<\/(?:strong|b)>#i', $content, $matches) && isset($matches[0])) {
            $faq_count = max($faq_count, count($matches[0]));
        }

        // Padrão 5: Blocos de FAQ do WordPress
        if (preg_match_all('#wp:faq#i', $content, $matches) && isset($matches[0])) {
            $faq_count += count($matches[0]);
        }

        // Padrão 6: <details><summary>Pergunta?</summary>...</details> (HTML5 accordion)
        // Padrão moderno usado por temas/page-builders sem dependência de JS.
        if (preg_match_all('#<details[^>]*>\s*<summary[^>]*>[^<]*\?[^<]*</summary>#i', $content, $matches) && isset($matches[0])) {
            $faq_count += count($matches[0]);
        }

        return $faq_count;
    }

    /**
     * Obter meta description do post
     * Busca em múltiplas fontes sem usar wp_head() para evitar conflitos
     *
     * @param int $post_id
     * @return string
     */
    private function get_meta_description($post_id) {
        // Cascata otimizada — plugins primeiro (rápido), HTTP loopback como último recurso.
        // Antes da v3.7, fazia HTTP request primeiro (5s timeout), bloqueando a análise
        // em batch de muitos posts e falhando em hosts que bloqueiam loopback DNS.

        // 1. Yoast SEO
        $meta_desc = get_post_meta($post_id, '_yoast_wpseo_metadesc', true);
        if ($meta_desc) {
            return $meta_desc;
        }

        // 2. RankMath
        $meta_desc = get_post_meta($post_id, 'rank_math_description', true);
        if ($meta_desc) {
            return $meta_desc;
        }

        // 3. All in One SEO (versões nova e antiga)
        $meta_desc = get_post_meta($post_id, '_aioseo_description', true);
        if ($meta_desc) {
            return $meta_desc;
        }
        $meta_desc = get_post_meta($post_id, '_aioseop_description', true);
        if ($meta_desc) {
            return $meta_desc;
        }

        // 4. The SEO Framework
        $meta_desc = get_post_meta($post_id, '_genesis_description', true);
        if ($meta_desc) {
            return $meta_desc;
        }

        // 5. Último recurso: HTTP loopback request (timeout reduzido para 2s).
        // Captura plugins de SEO menos comuns que injetam meta direto no <head>
        // sem usar meta keys padrão. Pode falhar em hosts que bloqueiam loopback —
        // nesse caso, o critério retorna vazio e gera o issue 'meta_description_missing'.
        $post_url = get_permalink($post_id);
        if ($post_url) {
            $response = wp_remote_get($post_url, [
                'timeout'     => 2,
                'redirection' => 1,
            ]);

            if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
                $html = wp_remote_retrieve_body($response);

                // Buscar <meta name="description" content="...">
                if (preg_match('/<meta[^>]+name=["\']description["\'][^>]+content=["\']([^"\']*)["\']/', $html, $matches)) {
                    return trim($matches[1]);
                }
                if (preg_match('/<meta[^>]+content=["\']([^"\']*)["\'][^>]+name=["\']description["\']/', $html, $matches)) {
                    return trim($matches[1]);
                }

                // Buscar <meta property="og:description" content="...">
                if (preg_match('/<meta[^>]+property=["\']og:description["\'][^>]+content=["\']([^"\']*)["\']/', $html, $matches)) {
                    return trim($matches[1]);
                }
                if (preg_match('/<meta[^>]+content=["\']([^"\']*)["\'][^>]+property=["\']og:description["\']/', $html, $matches)) {
                    return trim($matches[1]);
                }
            }
        }

        return '';
    }

    /**
     * Verificar se o post tem Schema Markup
     * Busca em múltiplas fontes: metas do plugin, conteúdo renderizado, Yoast
     *
     * @param \WP_Post $post
     * @return bool
     */
    /**
     * Calcular score do Schema Markup baseado nos tipos detectados no conteudo.
     * BlogPosting e sempre gerado se habilitado: 60pts base.
     * FAQPage detectado no conteudo: +20pts.
     * HowTo detectado no conteudo: +20pts.
     *
     * @param WP_Post $post
     * @return int Score de 0 a 100
     */
    private function calculate_schema_score($post) {
        // Schema desativado = 0
        $schema_enabled = get_option('georankopt_enable_schema_markup', 1);
        if ( ! (bool) $schema_enabled ) {
            return 0;
        }

        // Conteudo insuficiente = 0
        if ( empty( $post->post_content ) ) {
            return 0;
        }
        $word_count = str_word_count( wp_strip_all_tags( $post->post_content ) );
        // Threshold reduzido de 100 para 50: notícias rápidas, alertas e posts curtos
        // legítimos não devem ser zerados.
        if ( $word_count < 50 ) {
            return 0;
        }

        // BlogPosting: sempre presente se conteudo suficiente (60 pontos base)
        $score = 60;

        // FAQPage: detectar três variantes de FAQ no markup
        // a) Heading (H2-H4) terminado com "?"
        // b) <strong>...?</strong> (FAQ inline)
        // c) <details><summary>...?</summary>...</details> (HTML5 nativo accordion)
        $has_faq = false;
        if ( preg_match('#<h[2-4][^>]*>[^<]*\?[^<]*</h[2-4]>#i', $post->post_content) ) {
            $has_faq = true;
        } elseif ( preg_match('#<strong>[^<]*\?[^<]*</strong>#i', $post->post_content) ) {
            $has_faq = true;
        } elseif ( preg_match('#<details[^>]*>\s*<summary[^>]*>[^<]*\?[^<]*</summary>#i', $post->post_content) ) {
            $has_faq = true;
        }
        if ( $has_faq ) {
            $score += 20;
        }

        // HowTo: headings numerados (3+) OU palavra-chave tutorial em heading (+20 pontos)
        // Usa criterios rigorosos para evitar falso positivo com listas numeradas genericas
        $howto_headings = preg_match_all(
            '#<h[2-4][^>]*>\s*(?:\d+[.)\-:]|passo\s+\d+|etapa\s+\d+|step\s+\d+|schritt\s+\d+|étape\s+\d+|paso\s+\d+)[^<]*</h[2-4]>#i',
            $post->post_content,
            $howto_m
        );
        if ( $howto_headings >= 3 ) {
            $score += 20;
        } else if ( $howto_headings >= 1 ) {
            // Confirmar com palavra-chave de tutorial nos headings
            preg_match_all('#<h[1-3][^>]*>([^<]+)</h[1-3]>#i', $post->post_content, $hm);
            $headings_text = strtolower( implode( ' ', $hm[1] ?? [] ) );
            $tutorial_kw = [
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
            foreach ( $tutorial_kw as $kw ) {
                if ( strpos( $headings_text, $kw ) !== false ) {
                    $score += 20;
                    break;
                }
            }
        }

        return min( $score, 100 );
    }

    /**
     * Extrair scores individuais dos criterios para exibicao no frontend
     *
     * @param array $analysis
     * @return array
     */
    private function extract_criteria_scores($analysis) {
        $criteria_scores = [];

        // Iterar por cada categoria
        foreach ($analysis as $category_key => $category_data) {
            if (isset($category_data['criteria']) && is_array($category_data['criteria'])) {
                // Iterar por cada criterio da categoria
                foreach ($category_data['criteria'] as $criteria_key => $criteria_data) {
                    if (isset($criteria_data['score'])) {
                        // Criar chave unica para o criterio
                        $key = $category_key . '_' . $criteria_key;
                        // Armazenar o score como percentual
                        $criteria_scores[$key] = intval($criteria_data['score']);
                    }
                }
            }
        }

        return $criteria_scores;
    }
}
