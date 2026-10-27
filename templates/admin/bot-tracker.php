<?php
/**
 * Template: AI Bot Tracker
 *
 * @package GeoIaWp
 * @subpackage Templates
 */

if ( ! defined( 'ABSPATH' ) ) exit;

use GeoRankOpt\BotTracker\GeoBotTracker;

$georankopt_total_visits  = GeoBotTracker::get_total_visits();
$georankopt_by_category   = GeoBotTracker::get_totals_by_category();
$georankopt_by_bot_db     = GeoBotTracker::get_totals_by_bot();
$georankopt_started_at    = GeoBotTracker::get_tracking_started_at();
$georankopt_cat_labels    = GeoBotTracker::get_category_labels();
$georankopt_value     = GeoBotTracker::get_geo_value();
$georankopt_all_bots      = GeoBotTracker::get_known_bots();
$georankopt_max_visits    = $georankopt_by_bot_db ? (int) $georankopt_by_bot_db[0]['total'] : 1;
$georankopt_locale        = get_locale();

$georankopt_cat_descriptions = array(
    'ai_assistant'   => __( 'Accesses URL at a human user\'s request', 'geo-rank-optimizer' ),
    'ai_search'      => __( 'Crawls the web to answer user questions', 'geo-rank-optimizer' ),
    'ai_crawler'     => __( 'Collects data to train AI models', 'geo-rank-optimizer' ),
    'search_crawler' => __( 'Indexes pages for traditional search results', 'geo-rank-optimizer' ),
);

$georankopt_pill_class_map = array(
    'ai_assistant'   => 'geo-bt-pill-assistant',
    'ai_search'      => 'geo-bt-pill-search',
    'ai_crawler'     => 'geo-bt-pill-crawler',
    'search_crawler' => 'geo-bt-pill-se',
);

$georankopt_bar_color_map = array(
    'ai_assistant'   => '#7c3aed',
    'ai_search'      => '#2563eb',
    'ai_crawler'     => '#0f766e',
    'search_crawler' => '#b45309',
);

// Build active + inactive rows
$georankopt_seen_keys     = array();
$georankopt_active_rows   = array();
$georankopt_inactive_rows = array();

foreach ( $georankopt_by_bot_db as $georankopt_row ) {
    $georankopt_seen_keys[]   = $georankopt_row['bot_key'];
    $georankopt_active_rows[] = array(
        'key'      => $georankopt_row['bot_key'],
        'name'     => $georankopt_row['bot_name'],
        'category' => $georankopt_row['category'],
        'company'  => $georankopt_row['company'],
        'visits'   => (int) $georankopt_row['total'],
        'inactive' => false,
    );
}
foreach ( $georankopt_all_bots as $georankopt_key => $georankopt_bot ) {
    if ( ! in_array( $georankopt_key, $georankopt_seen_keys, true ) ) {
        $georankopt_inactive_rows[] = array(
            'key'      => $georankopt_key,
            'name'     => $georankopt_bot['name'],
            'category' => $georankopt_bot['category'],
            'company'  => $georankopt_bot['company'],
            'visits'   => 0,
            'inactive' => true,
        );
    }
}
$georankopt_all_rows = array_merge( $georankopt_active_rows, $georankopt_inactive_rows );
?>

<div class="geo-bt-wrap">

<!-- ── Cabeçalho ── -->
<div class="geo-bt-header">
    <div class="geo-bt-header-row">
        <div>
            <h2><?php esc_html_e( 'AI Bot Tracker', 'geo-rank-optimizer' ); ?></h2>
            <p><?php echo intval( $georankopt_total_visits ) > 0
                /* translators: %s: number of bot visits */
                ? sprintf( esc_html__( '%s bot visits recorded', 'geo-rank-optimizer' ), esc_html( number_format_i18n( $georankopt_total_visits ) ) )
                : esc_html__( 'No bot visits recorded yet', 'geo-rank-optimizer' );
            ?></p>
        </div>
    </div>
    <?php if ( $georankopt_started_at ) : ?>
    <div class="geo-bt-started">
        <span class="dashicons dashicons-clock"></span>
        <span>
            <?php esc_html_e( 'Tracking since', 'geo-rank-optimizer' ); ?>
            <strong><?php echo esc_html( $georankopt_started_at ); ?></strong>
            &mdash;
            <?php esc_html_e( 'visits prior to this date are not recoverable.', 'geo-rank-optimizer' ); ?>
        </span>
    </div>
    <?php endif; ?>
</div>

<!-- ── KPI Cards ── -->
<div class="geo-bt-grid">
<?php
$georankopt_kpi_items = array(
    'ai_assistant'   => array( 'color' => '#7c3aed', 'sub' => __( 'Read to answer someone', 'geo-rank-optimizer' ) ),
    'ai_search'      => array( 'color' => '#2563eb', 'sub' => __( 'Indexed for AI answers', 'geo-rank-optimizer' ) ),
    'ai_crawler'     => array( 'color' => '#0f766e', 'sub' => __( 'Collected for model training', 'geo-rank-optimizer' ) ),
    'search_crawler' => array( 'color' => '#b45309', 'sub' => __( 'Search engine indexing', 'geo-rank-optimizer' ) ),
);
foreach ( $georankopt_kpi_items as $georankopt_cat => $georankopt_meta ) :
    $georankopt_stars = $georankopt_value[ $georankopt_cat ] ?? 1;
?>
<div class="geo-bt-kpi-card">
    <p class="geo-bt-kpi-label">
        <span class="geo-bt-dot" style="background:<?php echo esc_attr( $georankopt_meta['color'] ); ?>"></span>
        <?php echo esc_html( $georankopt_cat_labels[ $georankopt_cat ] ); ?>
    </p>
    <p class="geo-bt-kpi-value"><?php echo esc_html( number_format_i18n( $georankopt_by_category[ $georankopt_cat ] ?? 0 ) ); ?></p>
    <div class="geo-bt-stars"><?php echo esc_html( str_repeat( '★', $georankopt_stars ) ); ?></div>
    <p class="geo-bt-kpi-sub"><?php echo esc_html( $georankopt_meta['sub'] ); ?></p>
</div>
<?php endforeach; ?>
</div>
<!-- ── Gráfico de tendência (Pro) ── -->

<!-- ── Tabela principal ── -->
<div class="geo-bt-table-card">
    <div class="geo-bt-toolbar">
        <h3 style="font-size:20px;font-weight:500;font-family:'Roboto',sans-serif;"><?php esc_html_e( 'Visits per bot', 'geo-rank-optimizer' ); ?></h3>
        <div class="geo-bt-toolbar-right">
            <span class="geo-bt-row-count" id="geo-bt-row-count"></span>
            <label class="geo-bt-toggle-label">
                <span class="geo-bt-toggle">
                    <input type="checkbox" id="geo-bt-toggle-inactive">
                    <div class="geo-bt-toggle-track"></div>
                    <div class="geo-bt-toggle-thumb"></div>
                </span>
                <?php esc_html_e( 'Show bots with no visits', 'geo-rank-optimizer' ); ?>
            </label>
        </div>
    </div>
    <table class="geo-bt-table">
        <thead>
            <tr>
                <th><?php esc_html_e( 'Bot', 'geo-rank-optimizer' ); ?></th>
                <th>
                    <div class="geo-bt-col-label">
                        <?php esc_html_e( 'Category', 'geo-rank-optimizer' ); ?>
                        <span class="geo-bt-info">i
                            <span class="geo-bt-tip">
                                <strong>AI Assistant</strong> — <?php echo esc_html( $georankopt_cat_descriptions['ai_assistant'] ); ?><br>
                                <strong>AI Search</strong> — <?php echo esc_html( $georankopt_cat_descriptions['ai_search'] ); ?><br>
                                <strong>AI Crawler</strong> — <?php echo esc_html( $georankopt_cat_descriptions['ai_crawler'] ); ?><br>
                                <strong>Search Crawler</strong> — <?php echo esc_html( $georankopt_cat_descriptions['search_crawler'] ); ?>
                            </span>
                        </span>
                    </div>
                </th>
                <th>
                    <div class="geo-bt-col-label">
                        <?php esc_html_e( 'GEO Value', 'geo-rank-optimizer' ); ?>
                        <span class="geo-bt-info">i
                            <span class="geo-bt-tip">
                                ★★★ <?php esc_html_e( 'Highest — user asked the assistant to access', 'geo-rank-optimizer' ); ?><br>
                                ★★ <?php esc_html_e( 'High — AI crawling to answer questions', 'geo-rank-optimizer' ); ?><br>
                                ★ <?php esc_html_e( 'Medium — training data or traditional indexing', 'geo-rank-optimizer' ); ?>
                            </span>
                        </span>
                    </div>
                </th>
                <th><?php esc_html_e( 'Visits', 'geo-rank-optimizer' ); ?></th>
            </tr>
        </thead>
        <tbody id="geo-bt-tbody">
            <?php foreach ( $georankopt_all_rows as $georankopt_row ) :
                $georankopt_cat      = $georankopt_row['category'];
                $georankopt_visits   = $georankopt_row['visits'];
                $georankopt_stars    = $georankopt_value[ $georankopt_cat ] ?? 1;
                $georankopt_pct      = $georankopt_max_visits > 0 ? round( ( $georankopt_visits / $georankopt_max_visits ) * 100, 1 ) : 0;
                $georankopt_pill_cls = $georankopt_pill_class_map[ $georankopt_cat ] ?? '';
                $georankopt_bar_col  = $georankopt_bar_color_map[ $georankopt_cat ] ?? '#9ca3af';
            ?>
            <tr class="<?php echo esc_attr( $georankopt_row['inactive'] ? 'geo-bt-inactive' : '' ); ?>" data-inactive="<?php echo esc_attr( $georankopt_row['inactive'] ? '1' : '0' ); ?>">
                <td>
                    <div class="geo-bt-name"><?php echo esc_html( $georankopt_row['name'] ); ?></div>
                    <div class="geo-bt-company"><?php echo esc_html( $georankopt_row['company'] ); ?></div>
                </td>
                <td><span class="geo-bt-pill <?php echo esc_attr( $georankopt_pill_cls ); ?>"><?php echo esc_html( $georankopt_cat_labels[ $georankopt_cat ] ?? $georankopt_cat ); ?></span></td>
                <td><span class="geo-bt-stars"><?php echo esc_html( str_repeat( '★', $georankopt_stars ) ); ?></span></td>
                <td>
                    <?php if ( $georankopt_visits > 0 ) : ?>
                    <div class="geo-bt-bar-cell">
                        <div class="geo-bt-bar-track"><div class="geo-bt-bar-fill" style="width:<?php echo esc_attr( $georankopt_pct ); ?>%;background:<?php echo esc_attr( $georankopt_bar_col ); ?>;"></div></div>
                        <span class="geo-bt-bar-num"><?php echo esc_html( number_format_i18n( $georankopt_visits ) ); ?></span>
                    </div>
                    <?php else : ?>
                    <span class="geo-bt-zero">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<!-- ── Disclaimer ── -->
<div class="geo-bt-disclaimer">
    <svg width="13" height="13" viewBox="0 0 16 16" fill="none" style="flex-shrink:0;margin-top:1px"><circle cx="8" cy="8" r="7.25" stroke="currentColor" stroke-width="1.5"/><path d="M8 7v4M8 5.5v.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>
    <?php esc_html_e( 'Detection based on User-Agent (self-reported by the bot). Estimated accuracy: 60–100% depending on cache configuration. Bots with no visits are recognized but have not yet crawled this site.', 'geo-rank-optimizer' ); ?>
</div>

<!-- ── Legenda ── -->
<div class="geo-legend-section">
    <h4 class="geo-legend-title">
        <span class="dashicons dashicons-info-outline"></span>
        <?php esc_html_e( 'What each category means', 'geo-rank-optimizer' ); ?>
    </h4>
    <div class="geo-legend-grid">
        <?php
        $georankopt_legend_items = array(
            array(
                'icon_style' => 'background:#ede9fe;color:#5b21b6;',
                'icon_text'  => '★★★',
                'name'       => 'AI Assistant',
                'texts'      => array(
                    'pt_BR' => 'O bot acessou esta URL porque um usuário humano pediu ao assistente de IA para acessá-la. É o sinal de maior valor GEO: significa que seu conteúdo foi citado ou recomendado diretamente por uma IA em resposta a uma pergunta real. Exemplos: ChatGPT-User, Claude-User, Perplexity-User.',
                    'es_ES' => 'El bot accedió a esta URL porque un usuario humano le pidió al asistente de IA que lo hiciera. Es la señal de mayor valor GEO. Ejemplos: ChatGPT-User, Claude-User, Perplexity-User.',
                    'fr_FR' => 'Le bot a accédé à cette URL car un utilisateur humain a demandé à l\'assistant IA de le faire. C\'est le signal de plus haute valeur GEO. Exemples : ChatGPT-User, Claude-User, Perplexity-User.',
                    'de_DE' => 'Der Bot hat diese URL aufgerufen, weil ein Nutzer den KI-Assistenten darum gebeten hat. Das ist das wertvollste GEO-Signal. Beispiele: ChatGPT-User, Claude-User, Perplexity-User.',
                    'en'    => 'The bot accessed this URL because a human user asked the AI assistant to do so. This is the highest GEO value signal. Examples: ChatGPT-User, Claude-User, Perplexity-User.',
                ),
            ),
            array(
                'icon_style' => 'background:#dbeafe;color:#1e40af;',
                'icon_text'  => '★★',
                'name'       => 'AI Search',
                'texts'      => array(
                    'pt_BR' => 'O bot rastreia a web em tempo real para encontrar conteúdo e responder perguntas dos usuários. Alto valor GEO: se este bot visita seu site, seu conteúdo está sendo considerado como fonte de resposta para buscas com IA. Exemplos: PerplexityBot, OAI-SearchBot, Applebot.',
                    'es_ES' => 'El bot rastrea la web en tiempo real para responder preguntas. Alto valor GEO. Ejemplos: PerplexityBot, OAI-SearchBot, Applebot.',
                    'fr_FR' => 'Le bot explore le web pour répondre aux questions. Haute valeur GEO. Exemples : PerplexityBot, OAI-SearchBot, Applebot.',
                    'de_DE' => 'Der Bot durchsucht das Web, um Nutzerfragen zu beantworten. Hoher GEO-Wert. Beispiele: PerplexityBot, OAI-SearchBot, Applebot.',
                    'en'    => 'The bot crawls the web in real time to answer user questions. High GEO value. Examples: PerplexityBot, OAI-SearchBot, Applebot.',
                ),
            ),
            array(
                'icon_style' => 'background:#d1fae5;color:#065f46;',
                'icon_text'  => '★',
                'name'       => 'AI Crawler',
                'texts'      => array(
                    'pt_BR' => 'O bot coleta dados para treinar ou atualizar modelos de IA. Valor GEO médio: a visita não garante citação imediata, mas seu conteúdo pode influenciar o comportamento futuro do modelo. Exemplos: GPTBot, ClaudeBot, Bytespider.',
                    'es_ES' => 'El bot recopila datos para entrenar modelos de IA. Valor GEO medio. Ejemplos: GPTBot, ClaudeBot, Bytespider.',
                    'fr_FR' => 'Le bot collecte des données pour entraîner des modèles d\'IA. Valeur GEO moyenne. Exemples : GPTBot, ClaudeBot, Bytespider.',
                    'de_DE' => 'Der Bot sammelt Daten zum Training von KI-Modellen. Mittlerer GEO-Wert. Beispiele: GPTBot, ClaudeBot, Bytespider.',
                    'en'    => 'The bot collects data to train AI models. Medium GEO value. Examples: GPTBot, ClaudeBot, Bytespider.',
                ),
            ),
            array(
                'icon_style' => 'background:#fef3c7;color:#78350f;',
                'icon_text'  => '★',
                'name'       => 'Search Crawler',
                'texts'      => array(
                    'pt_BR' => 'O bot indexa páginas para resultados de busca tradicionais (Google, Bing, etc.). Importante para SEO convencional, mas não representa diretamente visibilidade em IAs generativas. Exemplos: Googlebot, Bingbot, DuckDuckBot.',
                    'es_ES' => 'El bot indexa páginas para búsqueda tradicional. Importante para SEO convencional. Ejemplos: Googlebot, Bingbot, DuckDuckBot.',
                    'fr_FR' => 'Le bot indexe les pages pour la recherche traditionnelle. Exemples : Googlebot, Bingbot, DuckDuckBot.',
                    'de_DE' => 'Der Bot indexiert Seiten für die traditionelle Suche. Beispiele: Googlebot, Bingbot, DuckDuckBot.',
                    'en'    => 'The bot indexes pages for traditional search results. Examples: Googlebot, Bingbot, DuckDuckBot.',
                ),
            ),
        );
        foreach ( $georankopt_legend_items as $georankopt_item ) :
            $georankopt_text = isset( $georankopt_item['texts'][ $georankopt_locale ] ) ? $georankopt_item['texts'][ $georankopt_locale ] : $georankopt_item['texts']['en'];
        ?>
        <div class="geo-legend-item">
            <span class="geo-legend-icon" style="font-size:10px;font-weight:700;<?php echo esc_attr( $georankopt_item['icon_style'] ); ?>"><?php echo esc_html( $georankopt_item['icon_text'] ); ?></span>
            <div>
                <strong><?php echo esc_html( $georankopt_item['name'] ); ?></strong>
                <p><?php echo esc_html( $georankopt_text ); ?></p>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

</div><!-- .geo-bt-wrap -->

<!-- ── Toggle script (Free + Pro) ── -->
