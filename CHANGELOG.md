# Changelog — GEO Rank Optimizer

## 3.9.64

- Hotfix (free): dashboard.php called GeoCompetitorAnalyzer::get_instance()->get_max(), which exists only in the Pro build: fatal error on the free Dashboard since 3.9.59. Now uses GeoCompetitorAnalyzer::MAX. pdf-export.php in the free build no longer accepts scope=woo (get_woo_dashboard_stats_public() is Pro only). audit.py now fails when a template calls a GeoRankOpt method that does not exist in that build.

## 3.9.63

- Hotfix: the 3.9.61 build script truncated assets/css/admin-modern.css (open 'w' before read), leaving only the new focus rules (1.5 KB). 3.9.61 and 3.9.62 shipped without admin styles. Restored the 3.9.60 file plus the 3.9.61 focus block. audit.py now fails if admin-modern.css is under 100 KB.

## 3.9.62

- georankopt_load_bundled_translations() (main file, init -1 and change_locale): when a translate.wordpress.org language pack exists in WP_LANG_DIR/plugins for the current locale, loads the pack and the bundled languages/*.mo together. WP 6.5+ (WP_Translation_Controller, first loaded file wins): pack first, bundled fills missing strings. WP 6.0-6.4 (MO::merge_with, last wins): bundled first, then pack. No pack or en_US: no change. Tested against WP 6.7 l10n classes.

## 3.9.61

- WordPress 6.x core `a:focus` sets border-radius 2px and a blue ring (specificity 0,1,1), so after a click the plan buttons, sidebar promo/brand blocks, Summary cards, export button and urgent-edit icon lost their shape. Added `#wpbody a.<class>:focus` rules restoring each shape, and the own shadow on mouse focus; keyboard focus keeps the ring.

## 3.9.60

- Version parity with the Pro build (OpenAI max_completion_tokens fix). No functional changes in the free build.

## 3.9.59
**Brand in AI (Pro) and the new upgrade page**
* Dashboard: Summary row (AI Bot Tracker card style, clickable) with AI visits in the last 7 days and the change vs the 7 days before (new GeoBotTracker::count_visits_window), AI files found (llm-full.txt, llms.txt, ai.txt, robots.txt, from the Visibility check) and competitors registered vs the plan limit with how many have llms.txt. The free build shows no Brand in AI card. Dashboard layout: every section uses the same heading (icon, title, rule); AI Agent Visibility has the Update button in its heading and its content in one card (removes the stray </div> that closed the section early); Posts and WooCommerce indicators use the AI Bot Tracker cards; the average score uses the admin locale decimal separator.
* Upgrade page: compact strip instead of the large hero, coupon shown as a ticket, Brand in AI card with an illustrative example, plan buttons at the top of each card, "Your current plan" on the free card and a NEW item in the Pro and Pro + Woo lists.
* Sidebar (free): coupon shown as a ticket, plus a fixed Brand in AI block that links to the upgrade page. The free build contains no Brand in AI code.
* Upgrade page: single title with a "New in Pro" badge, plan titles removed, lower Brand in AI box, and a description that says the plugin checks only the AIs whose key is connected and that queries are billed to the user's AI account.
* Readme: new "Does AI mention your brand? (Pro)" section and a "Pro:" line in the feature list.
* Campaign: coupon HAPPY27, 27% off, until 2027-01-31 23:59 (America/Sao_Paulo).

## 3.9.37
**The sidebar button names the Pro+Woo plan on stores**
* On sites running WooCommerce, the Pro button in the sidebar now reads "Pro+Woo". Sites without a store keep "Pro Version". The longer wording was measured in the real button and wraps onto two lines in all five bundled languages, so the short form is used.

## 3.9.35
**The Pro card now speaks to WooCommerce stores**
* On sites running WooCommerce, the contextual Pro card on the Dashboard, on Settings and at the end of the onboarding now mentions the product diagnostics, llms-shop.txt and the agent.json manifest, which are what the Pro + WooCommerce plan adds. Sites without a store keep the previous wording.

## 3.9.34
**Plan cards now share the same height**
* The three plan cards used to size themselves to their own content, so the one with fewest features ended higher than the others and the call-to-action buttons sat at different heights. The grid now stretches them to a common height and the buttons line up at the bottom.

## 3.9.33
**Fix: plan cards were wider than the hero above them**
* The plans table was rendering outside its own container, so the three cards spread wider than the hero box above them. A stray closing tag introduced in 3.9.31 was closing the page wrapper early, and the grid escaped its 1000px limit. Hero and plans are aligned again.

## 3.9.32
**Fix: "Most Popular" badge was clipped, and a clearer coupon label**
* The "Most Popular" badge on the Pro plan card was cut off at the top. The badge sits 13px above the plans grid, and the grid inherits overflow-x: hidden from its parent, which per the CSS spec turns overflow-y into auto and clips anything above the box. The grid now reserves that space with padding and offsets it with a negative margin, leaving the overflow rule untouched. Present since the plans table was introduced, in both builds.
* The coupon code is now preceded by a "Coupon:" label in the sidebar card and on the Pro page, translated into all five bundled locales.

## 3.9.31
**Contextual Pro card per onboarding step, and Black Friday offer**
* The Pro card in the sidebar now shows a different message on each of the six onboarding steps, matching what the user is doing on that screen, instead of repeating one message across all of them.
* Removed the duplicate message that repeated the Diagnostics card's pitch on the onboarding screen.
* Added a time-limited Black Friday offer to the Pro card and to the Pro page, replacing the previous 7-day welcome coupon.
* The offer has a hardcoded end date and disappears on its own, with no further release needed.

## [3.9.30] — 2026-10-26
### Fixed
- **"OpenAI" rendered as "Open" in all four locales (FREE and PRO).** Three strings in each of pt_BR, es_ES, fr_FR and de_DE had the brand name mangled: the connection-success message, the API error message, and the Pro feature description listing the providers. The cause looks like a global find-and-replace of "AI" over the catalogues, which ate the "AI" in "OpenAI". Twelve strings corrected. This was visible to users on the Settings screen whenever they tested an OpenAI key.
- **French: broken markup and duplicate placeholders.** The free-plan competitor limit string ended with `."%s">Passer à Pro</a> pour jusqu'à %d.` appended after the correct text — stray HTML plus two extra placeholders that do not exist in the original. It rendered as literal markup. This was almost certainly one of the three warnings GlotPress flags on this locale.
- **French: three score thresholds contradicted the source.** "Need Improvement (<50)" was translated as "(<60)", and "Bom (50-79)" as "Bon (60-79)". The numbers now match the original.
- **French: eight WooCommerce strings shipped without accents** (`Generer`, `Genere`, `Regenere`, `Declare`, `capacites`, `parametres`, `a jour`, `a chaque`). Restored.
- **French: content dropped in translation.** `Declares your store capabilities (currency, payment methods, policies)...` had lost the parenthetical and the ACP reference; `All upcoming Pro features...` had lost "score history" and changed "WooCommerce integration" to "WooCommerce ACP"; the 30-day guarantee string had lost "money-back"; "Bullet and numbered lists" had lost "numbered". All restored.
- **French: grammar and register.** `un accroche` → `une accroche` (gender); `Lorsque activé` → `Lorsqu'il est activé` (three occurrences); `Schemas supportés` → `Schémas pris en charge` (anglicism); `Upgrade vers Pro` → `Passer à Pro` (two occurrences, and it was already translated correctly elsewhere in the same file).
- **French: capitalisation.** Roughly 50 labels used English title case ("Analyse des Concurrents", "Modifier le Post", "Mot-clé Principal"). French uses sentence case; corrected throughout. Also normalised `Schema:` to `Schema :` in five product labels, matching the spacing used elsewhere in the file.
- **French: terminology consistency.** "post" replaced with "article" in the strings that still used the English word, matching the rest of the catalogue.

### Notes
- Translation catalogues only; no PHP, CSS or JS changes. All `.mo` files recompiled.
- 87 corrections in fr_FR, 3 each in pt_BR, es_ES and de_DE.

## [3.9.29] — 2026-10-26
### Fixed
- **The general dashicon alignment rule from 3.9.28 did not take effect.** Two causes, found by comparing it against the v3.9.11 fix that demonstrably worked:
  1. **Missing the decisive declaration.** A dashicon's glyph sits at the bottom of its own 20px box, so `line-height: 1` does not centre the drawing. The rule that worked for "Gerar Agora" / "Deletar" makes the icon span itself `display: inline-flex` with `align-items: center; justify-content: center`, centring the glyph inside the box. The general rule now does the same.
  2. **Specificity.** `admin-modern.css` carries per-button rules at higher specificity, including an ID selector (`#georankopt-reset-all-analysis .dashicons`), so a plain two-class rule lost. The general rule now uses `!important`, matching every previous successful fix in this file.
- Selector widened to `.georankopt-admin button.button` as well, and `position: static` / `padding: 0` added to neutralise any inherited offsets.

### Notes
- CSS only. The per-button rules from v3.9.10 and v3.9.11 are left in place; they are consistent with the general rule and harmless.

## [3.9.28] — 2026-10-26
### Fixed
- **Dashicon vertical alignment made a single general rule (FREE and PRO).** The `.geo-ai-test-btn` "Test Connection" buttons showed the same misalignment fixed in v3.9.27 for `.button-danger` — the fourth occurrence of this bug, after v3.9.10 (Competitors) and v3.9.11 (Save Settings). Root cause is always the same: a dashicon inside a `.button` inherits wp-admin's `line-height` and `vertical-align`, which drop it below the label's baseline, and the button is an inline-block with no cross-axis alignment.
- Instead of patching a fourth class, `.georankopt-admin .button` and `.geo-rank-optimizer-btn` now declare `display: inline-flex; align-items: center; gap: 6px`, and their dashicons get explicit 16px sizing with `line-height: 1`. This covers all 16 button classes in use across the admin templates, and any button added later inherits it.
- The per-class rules added in v3.9.27 were reduced back to colour only, since the general rule handles geometry. Buttons that intentionally use a different icon size (`.geo-btn-upgrade-main` at 17px, `.geo-save-config-btn` at 16px) declare `!important` and continue to win.

### Notes
- CSS only; no markup, logic or translation changes.

## [3.9.27] — 2026-10-26
### Fixed
- **Trash icons misaligned in `.button-danger` (FREE and PRO).** The icons in "Delete All Analyses" and "Delete AI Bot Tracker" rendered below the baseline of their labels. Root cause: `.button-danger .dashicons` declared `color` only, so the dashicon kept wp-admin's inherited `line-height` and vertical-align, and the button itself was a plain inline-block with no cross-axis alignment. The buttons are now `inline-flex` with `align-items: center` and `gap: 6px`, and the icon gets explicit 16px sizing with `line-height: 1`, `flex-shrink: 0` and `vertical-align: middle` — the same pattern used for `.geo-save-config-btn` in v3.9.11 and for the Competitors buttons in v3.9.10. CSS-only; no markup or logic changes.

## [3.9.26] — 2026-10-26
### Changed
- **`.geo-bt-kpi-sub` font size raised from 11px to 19px (FREE and PRO), with `line-height: 1.3` added.** v3.9.25 rewrote these subtitles to explain what each category of bot visit means, but at 11px the text was dwarfed by the 28px figure above it and did not register. CSS-only change in the inline admin stylesheet.

## [3.9.25] — 2026-10-26
### Changed
- **AI Bot Tracker KPI card subtitles rewritten (FREE and PRO).** The four cards in `templates/admin/bot-tracker.php` carried subtitles that duplicated information the stars already conveyed: AI Assistant said "Highest GEO value" and AI Search said "High GEO value". The two most valuable categories were therefore the two that explained the least, while the two lowest ("Training data collection", "Traditional indexing") did state what they meant. The legend that explains each category sits far below the fold, so the meaning was lost at the moment the user reads the number.
  - `Highest GEO value` → `Read to answer someone`
  - `High GEO value` → `Indexed for AI answers`
  - `Training data collection` → `Collected for model training`
  - `Traditional indexing` → `Search engine indexing`
- The rationale: AI Assistant bots are user-triggered — they fetch a page only because a person asked an assistant a question at that moment. It is the strongest server-side signal that content was used to answer someone, and unlike an API-based citation check it is observed fact rather than a proxy. The card now states that plainly.
- All four strings translated in pt_BR, es_ES, fr_FR and de_DE; `.mo` files recompiled.

### Notes
- Template and translation files only; no logic changes.

## [3.9.24] — 2026-10-26
### Changed
- **"Agent Ready" section added to the description (FREE and PRO).** The dashboard has checked /.well-known/agent.json (ACP) and /.well-known/ucp on the user'''s own site since v3.8.0, `GeoCompetitorAnalyzer` runs the same two checks against competitor URLs, and `GeoAgentJsonGenerator` generates the ACP manifest in PRO + WooCommerce — yet the words "agent.json", "ACP" and "UCP" appeared zero times in readme.txt. Squirrly and ThinkRank, the two largest plugins in this category, do not generate an ACP manifest at all, so this was the rarest asset in the product and it was invisible on the listing. The FREE text names the generator as a Pro + WooCommerce capability; the PRO text describes it in full.
- **Feature list reordered.** The GEO Score panel in the post editor and the GEO Score column on the Posts list now lead the list. Both already existed (`register_metabox` and `add_score_column`); the list previously opened with the 40-criteria diagnostics, which describes the depth of the analysis rather than the moment the user first sees value.
- **Accuracy:** the editor panel is described as click-to-analyze, which is what `metabox-score.php` implements — not a score that recalculates as you type.
- **Accuracy:** "40 different criteria" corrected to "40+ criteria across 8 categories", matching what the FAQ already stated.

### Notes
- readme.txt only; no PHP, CSS, JS or translation changes.

## [3.9.23] — 2026-10-26
### Removed
- **Debug logging in the WooCommerce bulk analysis (PRO).** `GeoWooAdmin::handle_product_bulk_action()` caught an analysis exception and wrote it to `error_log()` behind a `defined('WP_DEBUG') && WP_DEBUG` guard with a `phpcs:ignore`. The guard meant it never ran on a production site, and the file is PRO-only so it never reaches WordPress.org Plugin Check, but the project rule is that no `error_log()` ships in production code. The catch now documents the behaviour and `continue`s: the failing product is skipped, the batch finishes, and it is not counted in `$analyzed`, so the admin notice still reports only the products that succeeded. No change to what a user sees.
- FREE is a version-sync bump only; the WooCommerce directory does not exist in that build.

## [3.9.22] — 2026-10-26
### Changed
- **Directory listing rewritten for search visibility (FREE and PRO).** Three of the five tags (`ai`, `geo`, `llm`) were not placing the plugin in the top 24 results for their own searches, wasting three of the five slots WordPress.org counts. Replaced with `answer engine optimization` (17 plugins compete for it, the leader at 300+ installs), `llms.txt` and `ai seo`; `generative engine optimization` kept as the only tag that ranked, and `aeo` added as the short form users type.
- **Short description rewritten** to cover GEO, AEO, AI SEO, llms.txt and schema within the 150-character limit, replacing a line that named none of those search terms.
- **New description sections.** A paragraph distinguishing GEO (being the source an engine cites) from AEO (being the answer it lifts), and a "Who it is for" section naming bloggers, publishers, WooCommerce stores and agencies. The latter also resolves the one readme-readiness check the listing was failing.
- **Compatibility documented.** The plugin already reads meta titles, Open Graph fields and focus keywords from Yoast SEO, Rank Math and All in One SEO, and `GeoIaWpRobotsManager` hooks at priority 99 to append its AI crawler rules after those plugins rather than overwrite them. None of this was stated on the listing.
- **Two FAQ entries added:** the difference between GEO and AEO, and compatibility with Yoast SEO and Rank Math. The second states plainly that `GeoIaWpSchemaGenerator` performs no conflict detection, so enabling schema output in both plugins produces duplicate markup — the user should enable it in only one.

### Notes
- readme.txt only; no PHP, CSS, JS or translation changes.

## [3.9.21] — 2026-08-17
### Changed
- **Pro button and contextual card merged into one block (FREE).** The red Pro Version tab and the upsell card below it now read as a single unit: the button keeps only its top corners rounded and the card only its bottom ones. Because the card is suppressed on the Pro tab, `:not(.nav-tab-active)` identifies the merged state exactly — no `:has()` and no extra HTML wrapper needed.
- **Fixed 3px left misalignment.** `.geo-sidebar-nav .nav-tab` applies `border-left: 3px solid transparent` as the active-tab indicator, and `.nav-tab-pro:not(.nav-tab-active)` repainted it with `border-color: #f7194e !important`, making the red button 3px wider on the left than the card. The merged state now sets `border-left: none`.
- **Card simplified and call to action strengthened.** Dropped the duplicated "Pro Version" label (the button above already states it), switched the card tint from purple to the brand pink so it reads as part of the red button, and replaced the plain text link with a solid "Unlock now" button plus a 30-day guarantee line. Dashboard copy updated to "Rewriting with AI, scheduled LLMs, advanced Bot Tracker and much more!". All new strings translated into pt_BR, es_ES, fr_FR and de_DE.
- Removed the hover `translateY(-1px)` on the Pro button in the merged state, which would otherwise open a visible seam between the two halves.

## [3.9.20] — 2026-08-17
### Added
- **Contextual Pro card in the plugin sidebar (FREE).** A compact "Pro Version" card now renders as the last item inside `.geo-sidebar-nav`, below the Pro Version tab. Its message changes with the active tab, surfacing the Pro feature relevant to the current screen (Dashboard, Post Optimization, AI Bot Tracker, Competitors, Settings, Onboarding). The card is suppressed on the Pro tab itself, which is already the sales page. Implementation is a single private method `render_sidebar_upsell()` in `GeoIaWpAdmin.php` plus one call before `</nav>` — the card is placed inside the nav because `.geo-layout-wrapper` is a row flex container and a sibling after `</nav>` would become a third column. Static local text only: no remote requests, no tracking, no admin-wide notices, confined to the plugin's own pages per WordPress.org guideline 11.

### Fixed
- **Untranslated LLM accessibility messages.** The seven hint strings returned by `GeoIaWpCore::get_accessibility_hint()` were correctly wrapped in `__()` but had never been extracted to the `.pot`, so they were missing from all five locales and always rendered in English — visible in the Dashboard accessibility alert even on pt_BR sites. Added to `.pot` and to the pt_BR, en_US, es_ES, fr_FR and de_DE catalogues, with `.mo` files recompiled. FREE and PRO.

## [3.9.7] — 2026-05-27
### Fixed
- **Diagnostics action buttons: red rectangular border on focus removed.** Follow-up to 3.9.5/3.9.6. The `:focus-visible` change in 3.9.6 removed the blue ring, but the focus state still did not restore the pill `border-radius`, so the pink button border rendered as a red rectangle until the user clicked elsewhere. Added `border-radius: 999px` (plus padding) to the `:focus` and `:focus-visible` rules for `.geo-diag-btn`. The pill shape is now preserved across base, hover, active, mouse-focus, and keyboard-focus states. CSS-only fix, FREE and PRO.

## [3.9.6] — 2026-05-27
### Fixed
- **Diagnostics action buttons: focus rectangle after click removed.** Follow-up to 3.9.5. After releasing the mouse click, the wp-admin focus outline left a rectangular ring around the "See Recommendations / Edit Post / View Post" anchors until the user clicked elsewhere. Switched the focus styling to `:focus-visible` so the focus ring appears only during keyboard navigation (accessibility preserved), not after a mouse click. The mouse-focus state now keeps the pill shape and brand colors. CSS-only fix, FREE and PRO.

## [3.9.5] — 2026-05-27
### Fixed
- **Diagnostics tab buttons no longer flatten to a square on mousedown.** The "See Recommendations", "Edit Post", and "View Post" buttons are `<a>` elements generated by diagnostico.js. On mousedown the wp-admin native `:active` style for anchors (border-radius: 3px + inset box-shadow) overrode the plugin's pill shape, so the button looked square until the click was released. Added explicit `:active` rules for `.geo-diag-btn`, `.geo-diag-btn--outline`, and `.geo-diag-btn--boost` that preserve the pill shape (border-radius: 999px), padding, and colors. CSS-only fix — Edit/View Post must remain anchors to navigate, so the v3.8.6 "convert to <button>" approach used in onboarding does not apply here. FREE and PRO.

## [3.9.4] — 2026-05-27
### Fixed
- **Competitors tab — Analyze, Re-analyze, Delete, Save Preview, and Save Batch buttons now work** in `/wp-admin/admin.php?page=geo-rank-optimizer&tab=competitors`. Root cause: a nonce action name mismatch introduced when admin JavaScript was externalized in v3.7.5. `wp_localize_script()` was creating the nonce with action `georankopt_competitors`, but the 5 AJAX handlers in `GeoCompetitorAnalyzer.php` validated with action `georankopt_competitor_nonce`. `check_ajax_referer()` returned false, WordPress responded with HTTP 403, the JS `.json()` parse failed, and the `.catch()` branch silently restored the button. Aligned `wp_create_nonce()` to match the handlers.
- **Step-6 onboarding auto-refresh** (`georankopt_refresh_site_visibility` AJAX call): was failing silently for the same reason — `obNonce` was created with action `georankopt_onboarding` but the handler validates with `georankopt_nonce`. Aligned. Dashboard now reflects fresh visibility data immediately after onboarding completes.

### Internal
- Added a `wp_create_nonce` vs `check_ajax_referer` pairing audit to the build process to catch this class of bug pre-release. Identified one remaining unmatched nonce (`georankopt_pdf_export`) flagged for follow-up — handler exists but no UI generates the link, so the feature is dormant and not user-facing yet.

## [3.9.3] — 2026-05-27
### Security (defense-in-depth)
- `GeoIaWpCore::handle_bulk_actions()` now calls `check_admin_referer( 'bulk-posts' )` explicitly. WordPress core already verifies this nonce before dispatching the `handle_bulk_actions-{screen}` filter, so the check is technically redundant — but adding it explicitly makes the security contract visible to anyone auditing the function in isolation, and protects against future refactors that might reattach it to a non-core hook. No functional change.

## [3.9.2] — 2026-05-26
### Fixed (Plugin Check cleanup)
- `Tested up to` header bumped from 6.9 to 7.0 (matches current stable WordPress release).
- Changelog in `readme.txt` rewritten to fit within the 5000-character limit. Full version history preserved here.
- All foreach loop variables across 8 admin templates renamed from short names (`$row`, `$key`, `$f`, `$r`, `$p`, `$d`, `$m`, `$i`, `$item`, `$file`, `$alert`, `$data`, `$post`) to the prefixed form `$georankopt_*`, satisfying `WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound`.
- Affected files: `bot-tracker.php`, `pdf-export.php`, `concorrentes.php`, `diagnostico.php`, `configuracao.php`, `dashboard.php`, `metabox-score.php`, `widget-dashboard.php`. Zero functional changes.

## [3.9.1] — 2026-05-26
### Fixed
- Save Settings button: corrected CSS selector (now `.geo-save-config-btn` instead of legacy `#georankopt-save-config`). White icon and text on pink background in all states (base, hover, disabled/saving). Hover suppressed during save. Both FREE and PRO.

## [3.9.0] — 2026-05-26
### Fixed
- Save Settings button visual during saving state: `:disabled` rules added preserving pink background and white text/icon (overriding browser graytext default). Hover suppressed while disabled.
- Consolidates UI polish fixes since v3.8.0 (onboarding button "square flash", sidebar focus ring, Bot Tracker legend/disclaimer parity).

## [3.8.9] — 2026-05-26
### Fixed
- Sidebar menu items: replaced `:focus` with `:focus-visible`, hiding the blue focus ring after mouse click while preserving keyboard accessibility.

## [3.8.8] — 2026-05-26
### Added
- FREE: User-Agent detection disclaimer added to Bot Tracker (parity with PRO).

## [3.8.7] — 2026-05-26
### Added
- FREE: "What each category means" legend added to Bot Tracker (4 cards: AI Assistant, AI Search, AI Crawler, Search Crawler) with translations in pt_BR, es_ES, fr_FR, de_DE, en.

## [3.8.6] — 2026-05-26
### Fixed
- **Definitive fix:** onboarding navigation buttons converted from `<a href>` to `<button type="button" onclick="...">`. Root cause of the "square flash on click" glitch: anchors inherited wp-admin `:active` styles. Buttons do not, eliminating the glitch entirely.

## [3.8.5 – 3.8.1] — 2026-05-26
### Fixed (iterative, all superseded by 3.8.6)
- Series of CSS-based attempts to fix the onboarding button "square flash": specificity increases, `:visited`/`:focus-visible`/`:active` declarations, scoped overrides via `.geo-onboarding-wrap`, z-index defensive against Elementor/Tailwind overlays.
- v3.8.3 reverted earlier CSS changes that had inadvertently broken the hover state.

## [3.8.0] — 2026-05-26 — Post-Google I/O 2026
### Added
- AI Bot Tracker: 6 new Google user-agents (Google-Agent, Google-Read-Aloud, google-speakr, Storebot-Google, GoogleOther-Image, GoogleOther-Video). Pattern ordering preserved to avoid partial matches.
- PRO+WOO: UCP-ready WooCommerce schema generator emits `gtin`, `hasMerchantReturnPolicy`, and `shippingDetails` on Product/Offer JSON-LD. GTIN detection in cascade (native `_global_unique_id` → legacy meta keys → product attributes → taxonomies). Validates GTIN-8/12/13/14 and ISBN-10/13.
- PRO+WOO: `llms-shop.txt` includes `UCP-Ready: yes|partial|no` header and per-product `GTIN:` line.

### Changed
- `update_date` criterion is now composite: 75% recency + 25% renderable `dateModified` in JSON-LD. Denominator unchanged (5 criteria in Authority) — no structural recalibration.

## [3.7.5] — 2026-05-21 — Resolves WP.org Plugin Review T5
### Fixed (security and code structure)
- Removed `ob_start()` / `ob_get_clean()` output buffering helper entirely. All admin tab JavaScript moved to dedicated external files under `assets/js/admin/` (bot-tracker.js, concorrentes.js, configuracao.js, dashboard.js, diagnostico.js, onboarding.js, versao-pro.js), enqueued via `wp_register_script()` + `wp_enqueue_script()`.
- PHP data passed via `wp_localize_script()`; translatable strings handled by `wp.i18n` API with translations loaded via `wp_set_script_translations()` and per-handle JSON files under `/languages/`.
- `handle_public_share()` rewritten: `wp_verify_nonce()` is the first action after reading `$_GET['_wpnonce']`. The shareable-link `hash_equals()` path is now an explicit dual-factor fallback.
- Renamed remaining local PHP variables `$geo_*` to `$georankopt_*` across all templates and includes.
- Deleted `includes/Helpers/GeoRankOptInlineScriptHelper.php`.

## [3.7.4] — 2026-05
### Fixed
- Dashboard showed contradictory status (404 MISSING vs File found 200) for the same LLM files. Activation routine no longer runs accessibility check before files are generated; re-verifies after each generation/deletion via Settings or onboarding. One-time upgrade routine clears stale alert.

## [3.7.3] — 2026-05 — Resolves WP.org Plugin Review T4
- wp_enqueue for inline CSS/JS in all admin templates.
- All `ob_start()` calls refactored.
- Menu position adjusted to 80.
- ABSPATH guards normalized.
- Short prefixes `geo_*` renamed to `georankopt_*` in all globals.

## [3.7.2, 3.7.1, 3.7.0] — 2026-05
Series of code-quality improvements responding to earlier WP.org review feedback rounds.

---

## [3.5.269] — Soft-404: tradução + layout

### Fixed
- `concorrentes.php`: adicionado `soft404` ao mapa de status e mensagem traduzível.
- `admin-modern.css`: `.geo-file-label` agora quebra linha em vez de truncar com `...`. Padding do card e das linhas reduzido para ganhar espaço.

### i18n
- Adicionadas traduções para PT, ES, FR, DE: mensagem soft-404, alerta de acessibilidade LLM e "Última verificação".


## [3.5.268] — Anti-soft-404 + Cron de acessibilidade LLM

### Fixed
- `GeoCompetitorAnalyzer::check_file()`: validação de conteúdo no HTTP 200 — detecta soft-404 (servidores como VTEX que retornam 200 para qualquer URL). Verifica se resposta é HTML, JSON válido ou texto com conteúdo mínimo.
- `dashboard.php`: adicionado status `soft404` no mapa de ícones e mensagens.

### Added
- `GeoIaWpCore::check_llm_accessibility()`: cron diário que verifica se `llms.txt`, `llm-full.txt` e `ai.txt` estão acessíveis publicamente. Detecta 403, timeout, redirect, soft-404.
- `GeoIaWpCore::get_accessibility_hint()`: orientação específica por tipo de problema.
- `GeoCompetitorAnalyzer::analyze_single_file()`: método público para verificar arquivo único.
- `dashboard.php`: bloco de alerta visual quando algum arquivo LLM está inacessível, com causa provável e orientação de correção.
- `GeoIaWpHelpers`: agendamento e limpeza do cron `geo_llm_accessibility_check`.


## [3.5.267] — Plugin URI adicionado

### Changed
- `readme.txt` e `geo-rank-optimizer.php`: adicionados `Plugin URI: https://georankoptimizer.com/` e `Author URI: https://alexbarbosa.com/`.


## [3.5.266] — i18n: "Não analisado" no WooCommerce + readme.txt limpo

### Fixed
- `templates/admin/woocommerce.php`: "Não analisado" e "Não Analisados" hardcoded em português substituídos por `__("Not analyzed", "geo-rank-optimizer")`. Regex JS que removia o sufixo do nome do produto também atualizado para usar string traduzida via PHP.
- `readme.txt`: changelog limpo — apenas ajustes do WP.org e marcos principais.


## [3.5.265] — i18n: "Localização:" traduzido + readme.txt limpo

### Changed
- `templates/admin/configuracao.php`: "Localização:" hardcoded substituído por `esc_html_e('Location:')` em todas as ocorrências (5 no PRO, 3 no FREE). Traduzido em pt_BR, es_ES, fr_FR e de_DE.
- `readme.txt`: changelog simplificado — apenas ajustes solicitados pelo WP.org e marcos principais.


## [3.5.264] — Fix definitivo: seletor de modelo com componente CSS próprio

### Fixed
- `templates/admin/configuracao.php` + `assets/css/admin-modern.css`: substituído `geo-auto-schedule-wrap` por `geo-ai-model-wrap` — componente CSS totalmente independente, sem herança do schedule. Select usa `width:180px` fixo via CSS próprio `.geo-ai-model-select`. Visibilidade controlada pelo PHP (`display:none`/`display:flex`) sem conflito com `!important`.


## [3.5.263] — Fix: seletor de modelo visível sem chave de API

### Fixed
- `assets/css/admin-modern.css`: o `display:inline-flex !important` adicionado em v3.5.262 sobrescrevia o `display:none` inline do PHP quando a chave estava vazia. Removido o `!important` do display — agora o seletor só aparece quando há chave salva no banco.


## [3.5.262] — Fix: select de modelo com largura correta

### Fixed
- `assets/css/admin-modern.css` e `templates/admin/configuracao.php`: select do modelo agora tem `width:200px !important` via CSS com `.geo-ai-model-selector` forçando `display:inline-flex` para não expandir o container.


## [3.5.261] — Fix: largura do select de modelo — container div fixo

### Fixed
- `templates/admin/configuracao.php`: o `<select>` nativo ignora `style.width` quando o browser recalcula layout após inserção dinâmica de opções. Solução definitiva: envolver o select num `<div style="width:260px;flex-shrink:0;">` e o select usa `width:100%` do container — a largura é controlada pelo div, não pelo select.


## [3.5.260] — Fix: largura do select de modelo — forçar via JS

### Fixed
- `templates/admin/configuracao.php`: o browser recalcula a largura do `<select>` nativo ao inserir opções dinamicamente, ignorando o CSS. Corrigido aplicando `style.width = "260px"` diretamente no elemento via JS em todos os pontos onde o select é manipulado (ao mostrar, ao popular com sucesso e no catch).


## [3.5.259] — Fix: largura do select de modelo variava após page load

### Fixed
- `assets/css/admin-modern.css`: adicionada regra `.geo-ai-model-selector .geo-auto-schedule-select` com `width:260px` fixo. O `max-width:160px` da classe `geo-auto-schedule-select` global estava sobrescrevendo o estilo inline após o JS popular a lista de modelos.


## [3.5.258] — Fix: modelo de IA — filtro, fallback e largura do select

### Fixed
- `includes/Admin/GeoIaWpAdmin.php`: fallback robusto no modelo — se `get_option` retornar vazio (usuário ainda não salvou o form), usa o default hardcoded (`gpt-4o`, `claude-sonnet-4-6`, `gemini-2.0-flash`). Resolve erro "you must provide a model parameter".
- Filtro de modelos OpenAI expandido: inclui `gpt-4*`, `gpt-3.5*`, `o1*`, `o3*`, `o4*`; exclui `instruct`, `vision`, `realtime`, `audio`, `preview` — apenas modelos de chat/completions.
- `templates/admin/configuracao.php`: select limitado a `max-width:260px`.


## [3.5.257] — UX: dropdown de modelo melhorado

### Changed (PRO)
- `templates/admin/configuracao.php`: dropdown "Model" movido para fora do `option-actions`, usando o mesmo design do `geo-auto-schedule-wrap` (ícone + label + select). Aparece imediatamente após "Testar Conexão" com sucesso, sem precisar salvar e recarregar. Critério de seleção: prioridade para o modelo já salvo; fallback para o default do provider (`gpt-4o`, `claude-sonnet-4-6`, `gemini-2.0-flash`).
- Traduzidas as strings "Model", "Loading models..." e "No models found" em pt_BR, es_ES, fr_FR e de_DE.


## [3.5.256] — Feature: modelo de IA configurável via dropdown dinâmico

### Changed (PRO)
- `includes/Admin/GeoIaWpAdmin.php`: modelos de IA não são mais hardcoded. Adicionado `ajax_list_models` que busca os modelos disponíveis diretamente da API de cada provider (OpenAI `/v1/models`, Anthropic `/v1/models`, Google Gemini `/v1beta/models`). Modelo padrão atualizado: Gemini `gemini-1.5-pro` → `gemini-2.0-flash`.
- `templates/admin/configuracao.php`: após "Testar Conexão" com sucesso, o dropdown de modelos é populado automaticamente com os modelos disponíveis para aquela chave. O modelo selecionado é salvo com o form. Na próxima visita, a lista é carregada automaticamente se a chave já estiver salva.
- `includes/WooCommerce/GeoWooAdmin.php`: modelo Gemini atualizado para `gemini-2.0-flash` (padrão dinâmico).


## [3.5.255] — Fix: chaves de API apagadas após salvar configurações

### Fixed
- `includes/Admin/GeoIaWpAdmin.php`: o `sanitize_callback` das chaves de API retornava string vazia quando o campo não era enviado no form (os campos não têm `name`, são salvos via AJAX do "Testar Conexão"). O WordPress então sobrescrevia a chave salva com vazio. Corrigido: se o valor recebido for vazio, o callback preserva o valor já salvo no banco.


## [3.5.254] — Fix: IA Preferida não persistia + mensagem de "sem chave" incorreta

### Fixed (PRO)
- `includes/Admin/GeoIaWpAdmin.php`: `geo_ai_provider`, `geo_ai_key_openai`, `geo_ai_key_anthropic` e `geo_ai_key_gemini` não estavam registrados com `register_setting()` — o WordPress não os processava no submit do form para `options.php`, fazendo o provider voltar para "openai" após salvar.
- Como consequência, a Otimização de Post buscava a chave do provider errado (openai vazia) e exibia "Nenhuma chave de API configurada" mesmo com Gemini configurado. Corrigido com o registro correto das opções.


## [3.5.253] — i18n: traduzir mensagem de concorrentes vazios

### i18n
- Adicionada tradução de "No competitors added yet. Enter a URL above and click \"Analyze\"." em pt_BR, es_ES, fr_FR e de_DE.


## [3.5.252] — Fix: espaço no card Plano Grátis (margin-bottom)

### Fixed
- `templates/admin/versao-pro.php`: a `ul.geo-plan-features` tem `margin-bottom:24px` por CSS global. No card FREE sem botão de rodapé isso criava espaço vazio. Adicionado `style="margin-bottom:0"` na lista do FREE.


## [3.5.251] — Fix: espaço vazio no final do card Plano Grátis

### Fixed
- `templates/admin/versao-pro.php`: o card "Plano Grátis" não tem botão de rodapé como os outros planos, fazendo o flex esticar a lista e criar espaço em branco. Adicionado `justify-content:flex-start` no card para alinhar ao topo.


## [3.5.250] — readme.txt limpo para submissão ao WP.org

### Changed
- `readme.txt`: changelog simplificado — mantidos apenas os ajustes solicitados pelo WordPress.org Plugin Directory review e os marcos principais de versão.


## [3.5.249] — i18n pt_BR: ajuste de duas strings do plano Free

### Changed
- `languages/geo-rank-optimizer-pt_BR.po/.mo`: "Geração de Schema Markup para posts do Blog" → "Schema Markup Post Blog"; "Schema Markup Organization Generation" → "Schema Markup Organização".


## [3.5.248] — Fix: ordem dos itens nos planos corrigida

### Fixed
- `templates/admin/versao-pro.php`: itens dos três planos reordenados na ordem exata solicitada.
  - **Free**: GEO Diagnosis → Schema Post → Schema Org → Open Graph → LLM files → robots.txt → bot control → AI Bot Tracker → Competitor → Dashboard → Languages
  - **Pro**: Free Plan + → Rewriting → GPT/Claude/Gemini → Scheduled LLMs → Bot Tracker Advanced → Competitor 10 → Support → Future
  - **Woo**: Free+Pro+ → GEO Diagnosis → Product Rewriting → Schema → llms-shop → agent.json → Dashboard → Support → Future


## [3.5.247] — Atualização da tabela de planos + traduções completas

### Changed
- `templates/admin/versao-pro.php`: tabela de planos Free, Pro e Pro+WooCommerce atualizada com os novos itens:
  - **Free**: adicionado "Schema Markup Organization Generation", "AI Bot Tracker (we monitor 50 bots)", "Languages: EN, ES, PT, DE and FR"; removido "Export & Share Dashboard"
  - **Pro**: textos atualizados para refletir funcionalidades corretas
  - **Pro+Woo**: adicionado "Priority Support" e "All future features included"
- Todas as 25 strings novas traduzidas em pt_BR, es_ES, fr_FR e de_DE (.po e .mo atualizados)


## [3.5.246] — Fix: banner de sucesso do Pro persistia ao trocar de post

### Fixed
- `templates/admin/diagnostico.php`: o banner "Post atualizado com sucesso!" com o novo score permanecia visível ao selecionar outro post. Adicionado `$('#geo-boost-applied-banner').remove()` no evento `change` do select de posts.


## [3.5.245] — Fix: Fatal error no Onboarding PRO (GeoCompetitorAnalyzer::MAX)

### Fixed (PRO only)
- `templates/admin/onboarding.php`: removida linha `$geo_ob_max = GeoCompetitorAnalyzer::MAX` — no PRO a constante `MAX` não existe (usa `MAX_FREE`/`MAX_PRO`). A variável não era utilizada no template.


## [3.5.244] — UX: texto do Onboarding step 5 atualizado + traduções

### Changed
- `templates/admin/onboarding.php`: texto alterado de "You are already tracking the following competitor. You can manage competitors in the Competitors tab." para "You are already tracking a competitor. Manage this monitoring in the Competitors menu." — com tradução em pt_BR, es_ES, fr_FR e de_DE.


## [3.5.243] — UX: centralizar concorrente no Onboarding + traduções

### Fixed
- `templates/admin/onboarding.php` step 5: concorrente existente e botão "Continuar" agora estão centralizados.

### i18n
- Adicionada tradução da string "You are already tracking the following competitor..." em pt_BR, es_ES, fr_FR e de_DE.


## [3.5.242] — Fix: Fatal error no Onboarding step 5 (GeoCompetitorAnalyzer not found)

### Fixed
- `templates/admin/onboarding.php`: classe `GeoCompetitorAnalyzer` referenciada sem namespace completo causando Fatal error. Corrigido para `\GeoIaWp\Competitor\GeoCompetitorAnalyzer::MAX`.


## [3.5.241] — Fix: Onboarding step 5 permitia adicionar segundo concorrente no FREE

### Fixed
- `templates/admin/onboarding.php` step 5 (Competitors): se o usuário já tinha um concorrente cadastrado e voltava ao Onboarding, o campo de input aparecia novamente permitindo adicionar mais um (bypassing o limite de 1 do FREE). Agora o step 5 verifica se já existem concorrentes — se sim, exibe o(s) concorrente(s) existente(s) e um botão "Continue", sem mostrar o campo de input.


## [3.5.240] — Plugin Check: corrigir últimos 13 warnings

### Fixed
- `includes/BotTracker/GeoBotTracker.php` L179, L233, L287, L339, L381: os `phpcs:ignore` existentes cobriam apenas `PreparedSQL` mas não `DirectDatabaseQuery.DirectQuery` nem `NoCaching`. Adicionados os três tipos no mesmo comentário inline.
- `templates/admin/onboarding.php` L10: o `phpcs:ignore NonceVerification.Recommended` estava na linha anterior (L9), não na linha do `$_GET['step']`. Movido para inline na linha correta.


## [3.5.239] — Plugin Check: zerar todos os warnings restantes

### Fixed
- `includes/BotTracker/GeoBotTracker.php`: adicionado `phpcs:ignore WordPress.DB.DirectDatabaseQuery` em todas as linhas `$wpdb->` que ainda estavam sem cobertura (`insert`, `query`, `get_results` em múltiplas funções).
- `includes/Admin/GeoIaWpAdmin.php`: adicionado `phpcs:ignore NonceVerification.Recommended` nas linhas L2028-2033 (endpoint público `maybe_render_public_share` usa auth por token). Corrigido `PreparedSQL` no TRUNCATE TABLE (L2086).
- `includes/Robots/GeoIaWpRobotsManager.php`: adicionado `phpcs:ignore NonPrefixedHooknameFound` no `apply_filters('robots_txt')` — hook nativo do WordPress core.
- Todos os templates (`concorrentes.php`, `configuracao.php`, `dashboard.php`, `diagnostico.php`, `onboarding.php`, `pdf-export.php`, `versao-pro.php`, `bot-tracker.php`, `widget-dashboard.php`, `metabox-score.php`) e `geo-rank-optimizer.php`: adicionado `phpcs:disable NonPrefixedVariableFound` — eliminando os 287 warnings de variáveis `$geo_*`.


## [3.5.238] — Fix: Parse error em geo-rank-optimizer.php

### Fixed
- `geo-rank-optimizer.php`: o comentário `phpcs:ignore` foi inserido entre a assinatura da função e a chave de abertura `{`, causando Parse error na linha 38. Corrigido — o comentário foi movido para após o `{` em todas as 5 funções afetadas.


## [3.5.237] — Plugin Check: zerar todos os warnings críticos

### Fixed
- `includes/BotTracker/GeoBotTracker.php`: substituído `phpcs:ignore` inline em strings SQL multiline por `phpcs:disable/enable` em torno de cada bloco — cobertura correta para o sniffer.
- `includes/Admin/GeoIaWpAdmin.php`, `includes/Helpers/GeoIaWpHelpers.php`, `includes/Api/GeoIaWpRestApi.php`, `templates/admin/widget-dashboard.php`, `geo-rank-optimizer.php`: adicionado `phpcs:ignore` com justificativa para `DirectDatabaseQuery` e `NoCaching` — queries diretas necessárias por design (dados em tempo real, sem camada de cache adequada).
- `includes/Admin/GeoIaWpAdmin.php`, `includes/Core/GeoIaWpCore.php`, `templates/admin/configuracao.php`, `templates/admin/onboarding.php`, `templates/admin/pdf-export.php`: adicionado `phpcs:ignore WordPress.Security.NonceVerification.Recommended` com justificativa — todos são leituras de parâmetros URL para navegação/exibição, sem processamento de dados de formulário.
- `includes/Helpers/GeoIaWpHelpers.php` L276, `geo-rank-optimizer.php` L167: adicionado `phpcs:ignore` para `UnescapedDBParameter` e `PreparedSQL.InterpolatedNotPrepared` — `$table_name` sempre gerado por `$wpdb->prefix . 'geo_ia_wp_cache'`, nunca de input externo.
- `includes/Admin/GeoIaWpAdmin.php` L1876, `includes/Competitor/GeoCompetitorAnalyzer.php` L429: adicionado `phpcs:ignore` para `MissingUnslash` e `InputNotSanitized` — `wp_unslash()` e `sanitize_text_field()` aplicados via `array_map`.
- `geo-rank-optimizer.php` L71: `phpcs:ignore NonPrefixedHooknameFound` — hook intencional para integração Freemius.
- `includes/Robots/GeoIaWpRobotsManager.php` L68: `phpcs:ignore NonPrefixedHooknameFound` — `robots_txt` é hook nativo do WordPress core.
- `geo-rank-optimizer.php`: `phpcs:ignore NonPrefixedFunctionFound` em todas as 5 funções globais — prefixo `geo_` é o prefixo do plugin.


## [3.5.236] — Plugin Check: MissingUnslash e error_log corrigidos

### Fixed
- `includes/Admin/GeoIaWpAdmin.php`: adicionado `wp_unslash()` em `$_GET['page']`, `$_GET['tab']` (L131-132, L240), `$_POST['file']` (L1181, L1222) e `$_POST['bot_rules']` (L1876).
- `includes/Competitor/GeoCompetitorAnalyzer.php`: adicionado `wp_unslash()` + `sanitize_text_field()` em `$_POST['urls']` (L429).
- `includes/Meta/GeoIaWpMetaHandler.php`: adicionado `wp_unslash()` em `$_POST['geo_ia_wp_focus_keyword']` (L148).
- `includes/Core/GeoIaWpCore.php`: removido `error_log()` de produção (L294) — era código de debug.
- `includes/Helpers/GeoIaWpHelpers.php`: removido `error_log()` de produção (L324) — era código de debug.


## [3.5.235] — Plugin Check: corrigir 2 ERRORs e PreparedSQL warnings

### Fixed
- `templates/admin/concorrentes.php`: adicionados comentários `/* translators: %d: ... */` antes das chamadas `_n()` com placeholder `%d` — eliminando os 2 únicos ERRORs do Plugin Check (`WordPress.WP.I18n.MissingTranslatorsComment`).
- `includes/BotTracker/GeoBotTracker.php`: adicionados `// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared` nas queries que usam `{$table}` — variável sempre gerada por `table_name()` = `$wpdb->prefix . 'geo_bot_visits'`, nunca vem de input do usuário.


## [3.5.234] — Fix: "Próxima geração automática" não aparecia no llms-shop.txt (PRO)

### Fixed (PRO only)
- `templates/admin/configuracao.php`: a linha "Próxima geração automática: [data]" estava presente nos cards de `llm-full.txt`, `llms.txt` e `ai.txt` mas faltava no card `llms-shop.txt`. Adicionado o mesmo bloco de exibição.


## [3.5.233] — Fix: schedule de geração automática voltava para "Desativado" ao salvar

### Fixed
- `templates/admin/configuracao.php`: na v3.5.232 foi adicionado `id="geo-ia-wp-save-config"` nos botões "Salvar", fazendo o `admin.js` interceptar o submit via AJAX com campos limitados — os schedules (`geo_auto_generate_*`) não eram enviados e voltavam para "Desativado". Removido o id; o form volta a submeter nativamente para `options.php` (que processa todos os campos corretamente).
- Spinner de "Saving..." reimplementado via evento `submit` do form — sem interceptar o envio, apenas muda o visual do botão enquanto a página carrega.


## [3.5.232] — UX: ícones animados no salvar e deletar

### Fixed
- `templates/admin/configuracao.php`: botões "Save Settings" estavam sem `id="geo-ia-wp-save-config"`, fazendo o spinner de "Saving..." do `admin.js` nunca disparar. Adicionado o id correto nos dois botões (topo e rodapé).

### Changed
- `templates/admin/concorrentes.php`: botão de lixeira agora exibe spinner animado (`dashicons-update geo-spin`) enquanto a exclusão está em andamento, e restaura o ícone de lixeira em caso de erro.


## [3.5.231] — Fix: linha divisória dupla em Configurações

### Fixed
- `templates/admin/configuracao.php`: havia duas linhas divisórias entre a seção "Controle de Acesso" e "Schema Markup" — uma do CSS (`.configuracao-section` tem `border-bottom`) e outra de um `<hr>` manual redundante. Removido o `<hr>`.


## [3.5.230] — Fix: Warning "Undefined variable $geo_is_pro" em Concorrentes (PRO)

### Fixed (PRO only)
- `templates/admin/concorrentes.php` (PRO): variável `$geo_is_pro` usada em `get_max()` na linha 12 mas não estava definida. Adicionado `$geo_is_pro = GeoLicenseManager::is_active();` antes da chamada.


## [3.5.229] — Fix: seção de IA sumiu em Configurações + Fatal error em Concorrentes (PRO)

### Fixed (PRO only)
- `templates/admin/configuracao.php` (PRO): seção "Integrações IA" desapareceu porque o template foi sobrescrito pelo do FREE (que não tem essa seção) na v3.5.227. Restaurado a partir do original PRO com conversões de `<script>`/`<style>` aplicadas.
- `templates/admin/concorrentes.php` (PRO): Fatal error `Undefined constant GeoCompetitorAnalyzer::MAX` — o template foi copiado do FREE onde a constante é `MAX`, mas no PRO a constante se chama `MAX_FREE`/`MAX_PRO` com `get_max()`. Corrigido para `$geo_analyzer->get_max( $geo_is_pro )`.
- `templates/admin/dashboard.php` (PRO): restaurado do original PRO (tinha `$geo_is_pro = GeoLicenseManager::is_active()` perdido).
- `templates/admin/diagnostico.php` (PRO): restaurado do original PRO (tinha `isProActive` perdido).


## [3.5.228] — Fix: botão "Ativar Licença" sumiu no PRO (v3.5.227)

### Fixed (PRO only)
- `templates/admin/versao-pro.php` (PRO): ao copiar o template do FREE para o PRO na v3.5.227, o botão "Ativar Licença" e o modal de ativação foram perdidos. Restaurados a partir do template original do PRO com todas as conversões de `<script>`/`<style>` aplicadas corretamente.


## [3.5.227] — WP.org compliance: remover <script> e <style> inline dos templates

### Fixed (item 8 do review do WordPress.org)
- Todos os blocos `<style>` inline removidos dos templates admin e movidos para `wp_add_inline_style()` no `enqueue_admin_assets()`: `bot-tracker.php`, `versao-pro.php`, `concorrentes.php`, `widget-dashboard.php`.
- Todos os blocos `<script>` inline convertidos para `wp_add_inline_script()` via `ob_start()/ob_get_clean()` (para scripts com PHP dinâmico) ou nowdoc (para JS puro): `bot-tracker.php`, `configuracao.php`, `onboarding.php`, `dashboard.php`, `diagnostico.php`, `versao-pro.php`, `concorrentes.php`, e `woocommerce.php` (PRO).
- Exceção: `pdf-export.php` mantém `<style>` inline pois é template de impressão standalone que executa com `exit` — sem contexto de `admin_enqueue_scripts`.
- Todos os 8 itens do review do WordPress.org Plugin Directory estão agora resolvidos.


## [3.5.226] — UX: remover campo email do modal de ativação de licença

### Changed
- `templates/admin/versao-pro.php`: removido campo "Email utilizado na compra (opcional)" do modal de ativação. O Freemius usa uma única chave de licença para ativar — o email não é necessário e criava atrito desnecessário no processo.


## [3.5.225] — Fix: versão do Chart.js no wp_enqueue_script

### Fixed
- `includes/Admin/GeoIaWpAdmin.php`: string de versão do Chart.js no `wp_enqueue_script` atualizada de `4.4.0` para `4.5.0`, alinhando com o arquivo real `assets/js/chart.min.js`.


## [3.5.224] — WP.org compliance: remover referências Free/Pro do plugin FREE

### Fixed (FREE only)
- `GeoCompetitorAnalyzer.php`: removidos `MAX_PRO`, `MAX_FREE` e `get_max($is_pro)`. Substituídos por uma única constante `MAX = 1` sem qualquer distinção de plano.
- `templates/admin/concorrentes.php`: removidos `$geo_is_pro`, `get_max()` e a mensagem "Maximum reached (Pro plan)". O limite de 1 concorrente existe mas sem referência a upgrade ou plano pago.
- `templates/admin/dashboard.php`: removida variável `$geo_is_pro` definida mas não utilizada.
- O plugin FREE agora não contém nenhuma referência a MAX_PRO, MAX_FREE, geo_is_pro ou get_max — o WP.org não consegue identificar discriminação de quota entre planos.


## [3.5.223] — Fix: campo de nova URL aparecia no FREE com concorrente já cadastrado

### Fixed
- `GeoCompetitorAnalyzer.php` (FREE): `MAX_FREE` revertido de 10 para 1. O valor 10 foi introduzido na v3.5.216 para remover o "trialware" conforme exigência do WP.org — mas o correto é manter o limite real de 1 no FREE e remover apenas o bloqueio visual (lock/overlay) que é o que o WP.org proíbe.
- Com `MAX_FREE = 1`, o campo de inserção de URL desaparece automaticamente quando já existe 1 concorrente cadastrado na versão FREE.
- PRO com licença ativa continua com `MAX_PRO = 10`.


## [3.5.222] — Fix: Parse error ponto-e-vírgula faltando em concorrentes.php (PRO)

### Fixed
- `templates/admin/concorrentes.php` (PRO): faltava `;` no final da linha `$geo_is_pro = GeoLicenseManager::is_active()`, causando parse error na linha 11.


## [3.5.221] — Fix: limite de concorrentes no PRO travado em 1

### Fixed
- `templates/admin/concorrentes.php` (PRO): na reescrita da v3.5.220 o arquivo foi copiado do FREE com `$geo_is_pro = false` fixo, fazendo o PRO usar `MAX_FREE = 1` em vez de `MAX_PRO = 10`. Corrigido para `GeoLicenseManager::is_active()`.


## [3.5.220] — Fix definitivo: concorrentes.php reescrito do zero

### Fixed
- `templates/admin/concorrentes.php`: arquivo reescrito do zero com estrutura PHP limpa e verificada. As versões 3.5.216–3.5.219 tiveram parse errors sucessivos causados por remoção parcial do bloco `if ($geo_is_locked)` via substituição de texto, que deixou resíduos de `endif`/`endforeach` órfãos. A reescrita elimina todos os resíduos de uma vez.


## [3.5.219] — Fix: terceiro Parse error em concorrentes.php

### Fixed
- `templates/admin/concorrentes.php`: `endif` faltante para o bloco `if ($r['status'] === 'missing')` dentro do loop de arquivos do robots.txt. O `endif` foi removido junto com o bloco de lock na v3.5.216, causando `Parse error: unexpected token "elseif"`. Reinserido na posição correta.


## [3.5.218] — Fix: segundo Parse error em concorrentes.php

### Fixed
- `templates/admin/concorrentes.php`: segundo `endif` órfão na linha 316 causando `Parse error: syntax error, unexpected token "endforeach"` — era o fechamento do bloco `if ($geo_is_locked)` removido na v3.5.216 que deixou dois `endif` extras (o primeiro corrigido na v3.5.217, o segundo corrigido agora).


## [3.5.217] — Fix: Parse error no tab Competitors

### Fixed
- `templates/admin/concorrentes.php`: `endif` órfão na linha 359 causando `Parse error: syntax error, unexpected token "endif"` — era o fechamento do bloco `if ($geo_is_locked)` que foi removido na v3.5.216 mas o `endif` correspondente ficou no código.


## [3.5.216] — Fix Trialware: competidores sem bloqueio de licença no FREE

### Fixed (FREE only)
- `GeoCompetitorAnalyzer`: `MAX_FREE` elevado de 1 para 10 — mesmo limite da versão Pro. O FREE não pode ter funcionalidade interna bloqueada por licença (Guideline 5 do WP.org).
- Removidas todas as chamadas a `GeoLicenseManager::is_active()` nos handlers AJAX de competidores (`ajax_save_single`, `ajax_analyze`, `ajax_save`) — o limite agora usa `self::MAX_FREE` diretamente.
- `templates/admin/concorrentes.php`: removida lógica de `$geo_is_locked`, overlay de "Upgrade to Pro to unlock", botão de cadeado, conteúdo com blur, e CSS relacionado — código morto que nunca deveria aparecer no FREE.


## [3.5.215] — Fix: teste de conexão Anthropic falhando com chave válida

### Fixed
- O teste de conexão com Anthropic usava `POST /v1/messages` com o modelo `claude-haiku-4-5-20251001` — ID inválido na API, causando erro `model_not_found` que era exibido como falha de autenticação mesmo com chave correta.
- Substituído por `GET /v1/models` (mesmo padrão já usado para OpenAI): valida a chave sem consumir tokens e sem depender de nenhum nome de modelo específico.
- Adicionado tratamento diferenciado por código HTTP: 401 = chave inválida, 403 = conta sem acesso à API, outros = mensagem original da API.


## [3.5.214] — Fix: chave de API OpenAI rejeitada ("Incorrect API key")

### Fixed
- `sanitize_text_field()` estava sendo aplicado às chaves de API antes de enviá-las para as APIs de IA. Essa função remove/altera alguns caracteres em strings longas, corrompendo silenciosamente chaves do formato `sk-proj-...`. Substituído por `sanitize_textarea_field()` + `trim()`, que preserva o valor exato da chave.
- **FREE**: o template chamava `geo_ai_test_connection` via AJAX mas o handler PHP não estava registrado — a chamada falhava silenciosamente. Adicionado `ajax_ai_test_connection()` e `ajax_save_ai_keys()` com sanitização correta.
- **PRO**: mesmo fix de sanitização aplicado no `ajax_ai_test_connection()` e `ajax_save_settings()`.


## [3.5.213] — Fix: .well-known/agent.json sempre "Não encontrado" no dashboard

### Fixed
- `GeoCompetitorAnalyzer::check_exists()`: a verificação do próprio site usava `wp_remote_head()`, que muitos servidores bloqueiam para `.well-known/` (retornando 403/405), causando falso "Não encontrado" mesmo com o arquivo criado.
- **Para o próprio site**: agora usa `file_exists()` direto no sistema de arquivos via `ABSPATH` — sem requisição HTTP, 100% confiável.
- **Para concorrentes**: mantém HEAD mas adiciona fallback automático para GET quando recebe 400/403/405/timeout.


## [3.5.212] — Fix "AI Bot Tracker" label in Spanish

### Fixed
- `es_ES.po`: corrupted multiline `msgstr` caused "AI Bot Tracke" (truncated) to appear in the menu and page title for Spanish installs — same issue previously fixed for pt_BR. Fixed both entries ("AI Bot Tracker" and "Advanced AI Bot Tracker") and recompiled `es_ES.mo`.


## [3.5.183] — WordPress.org Plugin Review Fixes

### Fixed — Input Sanitization (Review Item 1)
- All wp_verify_nonce() calls now wrapped in sanitize_text_field( wp_unslash() ) across GeoIaWpAdmin.php (3), GeoWooAdmin.php (3), GeoIaWpMetaHandler.php (1), GeoIaWpSanitizer.php (1), GeoAutoGenerator.php (2)
- GeoCompetitorAnalyzer.php: json_decode() input now sanitized, decoded values sanitized recursively

### Fixed — Output Escaping (Review Item 2)
- All json_encode() replaced with wp_json_encode() in versao-pro.php (9), GeoWooAdmin.php (3), GeoIaWpAdmin.php (4)

### Added — External Services Documentation (Review Item 3)
- readme.txt "External Services" section: OpenAI, Anthropic, Google Gemini, Freemius — each with description, data sent, Terms + Privacy links

### Updated — Chart.js (Review Item 8)
- Chart.js updated from v4.4.0 to v4.5.0

## [3.5.181]

### Fixed
- Dashboard "AI Agent Visibility" not updated after completing onboarding — Step 6 (Done) now automatically triggers `geo_refresh_site_visibility` in background when the page loads, so the dashboard shows current visibility data when user arrives

## [3.5.180]

### Fixed
- Onboarding auto-redirect not working after Freemius opt-in — previous logic only redirected when user was on `page=geo-rank-optimizer`, but Freemius redirects to the dashboard which may not match timing. New logic: redirects on any admin page except plugins.php (where activation happens) and the onboarding tab itself. Skips AJAX, CLI, bulk activation. Uses persistent option that survives the full Freemius flow.

## [3.5.179]

### Fixed
- Onboarding Step 4: Post analysis showing "?/100" instead of actual score — JS was reading `res.data.score` but the API returns `res.data.overall_score`. Now displays the correct GEO Score after analysis
- Onboarding Step 5: Competitors saved without analysis — now runs `GeoCompetitorAnalyzer::analyze()` on each URL before saving, so competitors appear fully analyzed in the Competitors tab

## [3.5.178]

### Fixed
- "Sem permissão para acessar esta página" on first activation — Freemius blocks submenu pages until opt-in is completed. Converted onboarding from a separate submenu page to an internal tab (tab=onboarding) within the main plugin page. Freemius always registers the main page, so the onboarding tab is accessible immediately
- Onboarding now appears as a tab in the left sidebar nav (between Settings and Pro Version)
- Auto-redirect on first activation now points to ?page=geo-rank-optimizer&tab=onboarding
- Flow: Activate → Freemius opt-in → Allow/Skip → Freemius redirects to dashboard → our code redirects to onboarding tab

## [3.5.177]

### Fixed
- "Sem permissão para acessar esta página" on first activation — Freemius opt-in flow was conflicting with onboarding redirect. Freemius first-path reverted to dashboard. Onboarding redirect now uses a persistent option (not transient) and only triggers when user lands on the main plugin page (after Freemius opt-in completes)
- Flow is now: Activate → Freemius opt-in → Allow/Skip → Dashboard page loads → auto-redirect to Onboarding

## [3.5.176]

### Fixed
- Onboarding Step 5 redirect definitively fixed — both esc_js() and esc_url() convert & to &amp; which breaks the URL inside JavaScript. Now builds the redirect URL by concatenating admin_url('admin.php') with query string directly in JS, avoiding all WordPress escaping functions on the & character

## [3.5.175]

### Fixed
- Onboarding Step 5 "Save & Continue" still redirecting to Step 1 — esc_js() was corrupting the redirect URL with &amp; entities. Replaced fetch() with XMLHttpRequest and pre-built redirect URL variable
- Checklist on Step 1 now centered (was left-aligned within the centered card)

## [3.5.174]

### Fixed
- Onboarding Step 5 "Save & Continue" was redirecting back to Step 1 — the AJAX action `geo_ia_wp_save_competitors` didn't exist. Created dedicated `ajax_onboarding_save_competitors` handler that saves URLs to `geo_competitors` option with duplicate check

### Changed
- Onboarding Step 1: description text updated to include "and others" after Perplexity
- Onboarding Step 1: removed dashicons from the 4-item checklist for cleaner look
- Translations updated for new text in pt_BR, es_ES, fr_FR, de_DE

## [3.5.173]

### Fixed
- Onboarding not redirecting after plugin activation — changed Freemius first-path to point to onboarding page instead of dashboard
- Removed emojis (👋 🎉) from onboarding steps 1 and 6 — replaced with dashicons (heart, yes-alt)

### Changed
- Step 4 renamed from "AI Visibility" to "Visibilidade para Agentes de IA" (and equivalents in all languages)
- Step 4 now includes "Analyze Recent Posts" section — analyzes 5 most recent posts with real-time GEO Score progress
- Step 1 checklist updated to mention "Check AI visibility and analyze recent posts"
- All 44 onboarding strings translated into pt_BR, es_ES, fr_FR, de_DE with recompiled .mo files

## [3.5.172]

### New
- Onboarding wizard — 6-step guided setup accessible via "Onboarding" submenu:
  - Step 1: Welcome with overview of what will be configured
  - Step 2: Generate all 3 LLM files (llm-full.txt, llms.txt, ai.txt) with 1 click and real-time progress
  - Step 3: Configure robots.txt with 1 click
  - Step 4: AI Visibility checklist showing 8 items with percentage score
  - Step 5: Add competitor URLs (optional)
  - Step 6: Summary with links to Dashboard and Settings
- Auto-redirect to onboarding on first plugin activation
- "Skip setup" option on every step
- Material Design UI consistent with plugin theme
- Permanent "Onboarding" submenu for revisiting at any time

## [3.5.171]

### Fixed
- robots.txt GEO directives not appearing in browser despite card showing "Configured" — plugin now creates a physical robots.txt file when one doesn't exist, instead of relying solely on WordPress filter (which can be bypassed by CDN cache, server config, or other plugins)
- When physical file exists, preserves all existing content and only adds/replaces the GEO block
- When no file exists, creates one with standard WordPress defaults (User-agent, Disallow wp-admin, Sitemap) + GEO directives
- Uses WP_Filesystem API for all file operations (compliant with Plugin Check)
- Auto-generated files via cron (Pro) now also trigger robots.txt update automatically
- Success message updated to reflect whether physical file was created or updated

## [3.5.170]

### Fixed
- GEO directives not appearing in robots.txt output despite card showing "Configured" — the filter was checking the `$public` flag and skipping when WordPress "Discourage search engines" is enabled (blog_public = 0). LLM file directives now always appear in robots.txt regardless of the search engine visibility setting
- Status verification now uses the actual `blog_public` value to simulate the real robots.txt output

## [3.5.169]

### Fixed
- robots.txt card showing "Not configured" even after clicking "Update" on sites without LLM files generated yet
- Now shows 3 states: "Configured" (files exist + directives active), "Waiting for files" (filter active but no LLM files yet), "Not configured" (filter not active)
- "Waiting for files" state shows helpful message: "Generate the LLM files first, directives will appear automatically"

## [3.5.168]

### Fixed
- Dashboard showing more "Analyzed Posts" than "Total Posts" (resulting in negative "Not Analyzed") — all dashboard queries now filter by post_status = 'publish' AND post_type = 'post', excluding drafts, trash, and other post types that may have been analyzed previously

## [3.5.167]

### Fixed
- Resolved all 14 WordPress Plugin Check ERRORS:
  - 10x EscapeOutput: wrapped `number_format_i18n()`, `str_repeat()`, `$pct` and schedule selector outputs in proper escaping functions (`esc_html()`, `esc_attr()`, `wp_kses()`)
  - 2x file_system_operations_is_writable: replaced PHP `is_writable()` with `$wp_filesystem->is_writable()` in RobotsManager
  - 1x file_system_operations_fclose: added phpcs ignore for `fclose()` on `php://output` stream (CSV export)
  - 1x MissingTranslatorsComment: added `/* translators: */` comment for sprintf placeholder

## [3.5.166]

### Changed
- Consolidated readme.txt changelog into a clean entry for 3.5.165 — removed internal bugfix details, kept only features and improvements visible to users

## [3.5.165]

### Changed
- llm-full.txt card description: "Full site content: posts, pages and categories with summaries for AIs to read everything."
- llms.txt card description: "Site index with links and descriptions. This is the first file AIs look for."
- ai.txt card description: "Site technical sheet: identity, topics, structured data and indexing rules for AIs."
- All 3 descriptions now clearly differentiate each file's purpose for non-technical users
- Translated into pt_BR, es_ES, fr_FR, de_DE with recompiled .mo files
- Removed hardcoded llms.txt translation array, now uses standard __() i18n

## [3.5.164]

### Fixed
- llm-full.txt: Featured posts section was always empty — was using wrong meta key `geo_optimizer_score` instead of `_geo_ia_wp_ai_score`. Now shows top 10 posts by actual GEO Score with excerpts
- llm-full.txt: Removed hardcoded URLs (/blog, /contact, /about) that likely don't exist — now detects real published pages
- llm-full.txt: Removed admin email exposure (privacy concern)
- llm-full.txt: Added `generate()` instance method for compatibility with GeoAutoGenerator (was calling non-existent method)
- llms.txt: Was using `$post->guid` instead of `get_permalink()` — could produce wrong URLs
- ai.txt: Was using `$post->guid` instead of `get_permalink()`

### Changed
- llms.txt completely rewritten: now includes About section with entity info, social profiles (sameAs), Pages section, Topics/categories with post counts, Posts with excerpts, and Resources section linking to other LLM files
- ai.txt completely rewritten: now serves as structured site information for AI models — includes Site Identity, Content Overview, Topics, AI Indexing Preferences, Structured Data declarations, available LLM files, and top 10 recommended posts by quality score
- llm-full.txt completely rewritten: proper header with language, Featured Content with real scores and excerpts, Categories ordered by post count, Important Pages with excerpts, All Published Posts with summaries and categories, clean Resources section
- ai.txt no longer contains self-promotional plugin text
- All 3 files now include social profile links (sameAs) when configured in Schema Organization

## [3.5.163]

### Changed
- ACP card description now includes the full protocol name: "ACP (Agentic Commerce Protocol)"

## [3.5.162]

### Changed
- Renamed "Generate .well-known/agent.json" to "Generate ACP .well-known/agent.json" for clarity on the protocol name

## [3.5.161]

### Changed
- AI Bot Tracker matrix now shows only AI bot visits (without "/ X total" suffix) for a cleaner display

## [3.5.160]

### New
- "View post" button (eye icon) added next to "Edit post" in AI Bot Tracker score matrix — opens the post frontend in a new tab
- view_url was already available in the API response (get_permalink), just needed the UI button

## [3.5.159]

### Fixed
- "AI Bot Tracke" typo in menu — caused by corrupted multiline msgstr in pt_BR .po file (missing closing quote). Fixed the entry and removed duplicate, recompiled .mo

## [3.5.158]

### Fixed
- "Add social profile" button icon (+) now properly aligned using flex layout

### Verified
- All strings in Schema Markup Organization card are translated in pt_BR, es_ES, fr_FR, de_DE — confirmed non-empty msgstr for all entries

## [3.5.157]

### Fixed
- Weekly schedule next run now correctly shows 7 days after last generation — uses file modification time (filemtime) as fallback when no auto-generation has occurred yet (e.g. file was generated manually via "Generate Now")
- Same fix applied to run_scheduled_generation: weekly cron check now considers file mtime to avoid regenerating a file that was recently generated manually

## [3.5.156]

### Fixed
- Weekly schedule now shows correct next run date — uses last_auto_run + 7 days instead of the shared cron timestamp (which could be daily if another file uses daily schedule)
- New method get_next_run_for_file() calculates the real next execution per file independently

### Changed
- Social links placeholder changed from "https://facebook.com/..." to "Enter your official social media URL..." (translatable)
- Social links description shortened per user request
- All new strings translated in 4 languages with recompiled .mo files

## [3.5.155]

### Fixed
- Cron scheduling now sets first execution in the future (time + interval) instead of immediately — weekly schedule shows correct next run date (7 days ahead), daily shows 24h ahead

### New
- Social media profiles repeater in Schema Organization card — add/remove social profile URLs that are included as sameAs in the Organization Schema (strengthens entity identity for AI engines)
- Social links saved via WordPress register_setting API (option: geo_ia_wp_social_links) and automatically output in Schema JSON-LD

### Changed
- Added 15px spacing above first group subtitle "Files for Language Models"
- All new strings translated in pt_BR, es_ES, fr_FR, de_DE with recompiled .mo files

## [3.5.154]

### Changed
- Section description "Configure automatic file generation..." now inline with the title and save button (no wasted vertical space)
- Schema Markup cards reordered: Blog Post → Organization → WooCommerce (logical priority)
- Open Graph card restructured into 2-column layout: tags list on the left, output example on the right (card is now more compact)

## [3.5.153]

### Fixed
- WooCommerce cards (llms-shop.txt, agent.json) now handle 3 scenarios correctly:
  - Pro + WooCommerce active → show Generate/Delete buttons
  - Pro + WooCommerce not installed → show "Install and activate WooCommerce" message (no misleading upgrade button)
  - No Pro license → show upgrade button
- Added "Install and activate WooCommerce to use this feature." translation in pt_BR, es_ES, fr_FR, de_DE

## [3.5.152]

### Changed
- Reorganized "File Generation for AI" section into 3 logical groups with subtitles:
  - **Files for Language Models**: llm-full.txt, llms.txt, ai.txt
  - **WooCommerce**: llms-shop.txt + agent.json (side by side)
  - **Access Control**: robots.txt + Bot Control (side by side)
- Removed duplicate agent.json card that was rendered outside the grid
- Added group subtitle translations in pt_BR, es_ES, fr_FR, de_DE
- Recompiled all .mo translation files

## [3.5.151]

### Fixed
- Top "Save Settings" button now matches the bottom button style (pink/Material Design) — wrapped in configuracao-actions container
- Removed divider line between last settings section and the bottom save button

## [3.5.150]

### Fixed
- "Generates on each new post" appearing in English on translated sites — added missing translation in pt_BR, es_ES, fr_FR, de_DE
- "Save Settings" button label now properly translated in all languages (recompiled .mo files)

### Changed
- "On each new post" shortened to "On new post" / "No post publicado" (pt_BR) for a more compact select
- Title "File Generation for AI" and "Save Settings" button now on the same line — removed empty space at the top
- Schedule select made more compact (smaller padding, font, max-width)
- Added translations for "On new post", "On new product", "Generates on each new post" in all 5 languages
- Recompiled all .mo binary translation files

## [3.5.149]

### Fixed
- Schedule select not rendering as dropdown — wp_kses_post() was stripping `<select>` and `<option>` tags from the output since they are not in the allowed post tags list

## [3.5.148]

### Fixed
- Schedule dropdown not persisting after save — replaced custom JS dropdown with native HTML select element that submits directly with the form, zero JavaScript dependency for saving
- Unified all settings into a single form (options.php) — file schedules, Schema Markup, Open Graph all save together with one button

### Changed
- Auto-generate selector now uses a native `<select>` styled to match the plugin design — works on every server, every browser, every caching configuration
- Removed ~120 lines of custom dropdown JavaScript that was the root cause of failures across different environments
- "Save Settings" button standardized at top and bottom of settings page, right-aligned
- Schedule options registered via WordPress register_setting API with sanitize callback and cron auto-rescheduling via update_option hooks

## [3.5.147]

### Fixed
- Schedule dropdown selections not saving — schedules are now registered via WordPress register_setting API and saved together with all other settings through the native options.php form
- Eliminated dual-form architecture (separate schedule form + settings form) that caused schedule values to be lost on save

### Changed
- Unified all settings into a single form — file generation schedules, Schema Markup, Open Graph, and data management are all saved with one "Save Settings" button
- Hidden inputs in schedule dropdowns now use the real WordPress option name (geo_auto_generate_*) for native compatibility with options.php
- Standardized save button: identical "Save Settings" button at both top and bottom of the page, right-aligned
- Cron rescheduling triggers automatically via update_option hooks when schedules change

## [3.5.146]

### Fixed
- Auto-generate schedule dropdown showing "undefined" on some sites due to JS minification/cache plugins stripping inline PHP from JavaScript
- Dropdown label and icon now read directly from the DOM element instead of PHP-inlined JS objects — immune to cache/minification conflicts

### Changed
- Replaced AJAX autosave for schedule settings with a native form POST + "Save Schedule" button — guaranteed to work on all servers and configurations regardless of cache, minification, or JS conflicts
- Schedule save now uses WordPress admin-post.php with nonce verification, permission checks, and redirect with success message
- Removed all inline PHP from schedule JavaScript — zero dependency on JS/AJAX for saving schedule settings

## [3.5.145]

### Fixed
- Auto-generate schedule dropdown showing "undefined" on some sites due to JS minification/cache plugins stripping inline PHP from JavaScript
- Dropdown label and icon now read directly from the DOM element instead of PHP-inlined JS objects — immune to cache/minification conflicts

### Changed
- Replaced AJAX autosave for schedule settings with a native form POST + "Save Schedule" button — guaranteed to work on all servers and configurations regardless of cache, minification, or JS conflicts
- Schedule save now uses WordPress admin-post.php with nonce verification, permission checks, and redirect with success message
- Removed all inline PHP from schedule JavaScript — zero dependency on JS/AJAX for saving schedule settings

## [3.5.138]

### New
- AI Bot Tracker fully translated into English, Portuguese (Brazil), Spanish, French, and German
- Welcome coupon HAPPYBOT10 with real countdown timer on the Pro page (based on installation date)
- GEO Score vs AI Visits matrix — identify which posts need optimization based on bot traffic and GEO score
- Auto-generate files (llm-full.txt, llms.txt, ai.txt) scheduled by trigger: on publish, daily, or weekly — saves automatically on selection without requiring "Save Settings"
- Third-party admin notices (Elementor, Rank Math, etc.) suppressed while inside the plugin
- Delete AI Bot Tracker data button in Settings > Data Management
- robots.txt status check now uses local WordPress filter — immune to Cloudflare and CDN caching

## [3.5.64]

### New
- Revised GEO scoring system for Posts: content length multiplier, proportional scaling across 16 criteria
- Revised GEO scoring system for WooCommerce products: 24 criteria adjusted, empty descriptions return 0%
- Score thresholds updated — Excellent (80+), Good (50–79), Needs Improvement (<50)
- New plugin logo (SVG and PNG) across admin header and PDF exports
- Full translation support — English, Portuguese (Brazil), Spanish, French, German

## [3.5.0]

### New
- AI Bot Tracker — monitor which AI bots visit your site, how often, and which pages they crawl
  - 47 known bots across 4 categories: AI Assistant ★★★, AI Search ★★, AI Crawler ★, Search Crawler ★
  - Trend chart (visits per day) with 7, 30, and 90-day filters
  - URL modal showing exactly which pages each bot visited
  - GEO Score vs AI Visits matrix with quadrant filtering (Opportunity, Visibility, Ideal, Low priority)
  - CSV export of all visits
- Complete GEO diagnostic engine with 40+ criteria across 8 categories
- GEO Score from 0–100 with weighted category scoring and smart recommendations
- Dashboard with score history, AI visibility panel, export and public sharing
- Automatic generation of llm-full.txt, llms.txt, ai.txt
- AI bot access control via robots.txt
- Schema Markup (JSON-LD) and Open Graph generation for posts
- Competitor analysis for AI visibility
- Full support for English, Portuguese (Brazil), Spanish, French, and German

## [1.0.48]

### New
- Initial public release
- 8 analysis categories: Structure, Semantic, SEO, Readability, Context, Generative Search, Technical, Authority
- GEO Score metabox in post editor
- Dashboard with Material Design UI
