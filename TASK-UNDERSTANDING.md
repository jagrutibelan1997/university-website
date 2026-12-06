# Task Understanding — University Programs Module

## 1. Assignment Summary

This assignment requires converting the provided Figma design—covering the Home page, Related Programs screen, Lead Form popup, and Thank You screen—into a responsive WordPress classic theme (`university-theme`) and building a custom Programs module without any third-party or custom plugins.
The core content model introduces a `program` custom post type (`programmes` slug) paired with a hierarchical `program-type` taxonomy (`Undergraduate` and `Postgraduate`) populated with at least 10 sample programs.
Program metadata (`Academic Year`, `Duration`, and a `Content Sections` repeater) will be registered via `register_post_meta()` and edited through a custom-styled React (`@wordpress/element`) admin UI built with `@wordpress/scripts`.
On the frontend, custom rewrite rules must be carefully tested so `/programmes`, `/programmes/undergraduate`, `/programmes/postgraduate`, and `/programmes/{program-slug}` resolve without 404s or `/programmes/` prefix collisions, powering a reusable accessible Program Card, Related Programs view, detail page, Lead Form popup, and Thank You screen.
The `/programmes` listing will support zero-reload filtering via the WordPress Interactivity API (`store()`, `data-wp-*`, `history.pushState`) with full non-JS link fallbacks, loading states, and empty states.
Every interactive element will emit a structured JSON `data-track` payload through a shared PHP helper, captured via vanilla JS event delegation and `navigator.sendBeacon()` / `fetch(..., { keepalive: true })` to a validated custom REST endpoint that writes JSON Lines to a non-public log file.
All work will follow WordPress security and coding standards and progress upward through the required Git flow (`feature/*` → `dev` → `uat` → `main`) with small, logical commits and documented PRs.

---

## 2. Task Breakdown, Time Estimates, and Implementation Order

**Target Time Estimate (8 Hours):** The 8-hour breakdown below is a planning target; core functional requirements (Tasks 2–8) will be prioritized over optional visual polish and bonus features if time becomes tight.

| Order | Task | Scope & Deliverables | Est. Time |
| :--- | :--- | :--- | :--- |
| 1 | **Task 1: Task Understanding & Setup** | Analyze brief, verify environment & Git branches (`main`/`uat`/`dev`/`feature/programs-module`), create `TASK-UNDERSTANDING.md`, record short Task Understanding explanation video (before implementation), and inspect Figma specs/assets. | 0.5 hr |
| 2 | **Task 2: Content Structure** | Register `program` CPT (`programmes` rewrite) and hierarchical `program-type` taxonomy; create `Undergraduate` & `Postgraduate` terms; seed >=10 programs (5 per type) with featured images, titles, and meta. | 0.75 hr |
| 3 | **Task 3: Custom Fields & React Admin UI** | Register meta via `register_post_meta()` (`show_in_rest => true`); set up `@wordpress/scripts` build pipeline; build custom-styled `@wordpress/element` metabox with repeater (add, remove, reorder, collapse/expand, `wp.media`/`MediaUpload`) + nonce/capability save handler. | 1.75 hr |
| 4 | **Task 4: Frontend Routing & Breadcrumbs** | Add collision-free rewrite rules for `/programmes`, `/programmes/undergraduate`, `/programmes/postgraduate`, `/programmes/{program-slug}`; flush rewrites on theme activation (`after_switch_theme`); implement dynamic document titles and breadcrumbs. | 0.75 hr |
| 5 | **Task 5: Reusable Program Card** | Create one reusable template part/helper (`university_render_program_card()`) displaying strictly image, title, academic year, and duration; responsive 3/2/1-column CSS Grid; semantic HTML, alt text, and accessible focus states. | 0.75 hr |
| 6 | **Task 6: Program Detail Page & Lead Modal** | Build `single-program.php` (including Related Programs section) with featured image, title, linked program type, meta, main content, dynamic repeater sections, "Back to programmes" link, "Apply now" link, "Enquire now" button, Lead Form popup, and Thank You screen. | 1.0 hr |
| 7 | **Task 7: Interactivity API Filtering** | Implement `/programmes` filter bar (`All`, `Undergraduate`, `Postgraduate`) using `@wordpress/interactivity` (`data-wp-interactive`, `data-wp-on--click`, `data-wp-bind`, `store()`), `history.pushState`, non-JS link fallbacks, loading/empty states, and REST/state-driven updates. | 1.0 hr |
| 8 | **Task 8: Click Tracking & Log Pipeline** | Implement `program_track_attr()` PHP helper, apply `data-track` across all 7 required UI elements, add delegated vanilla JS tracker (`sendBeacon` / `keepalive` `fetch`), register `POST /wp-json/programs/v1/track` with strict validation and `LOCK_EX` JSONL logging in `wp-content/uploads/logs/`. | 1.0 hr |
| 9 | **Figma Screens (Home, Related Programs, Lead Form, Thank You), QA & PRs** | Align the four Figma screens (Home page, Related Programs, Lead Form popup, Thank You screen), run cross-browser/no-JS/security QA, capture 10+ sample log lines, export DB/WXR, finalize `README.md` & deliverables checklist, and merge PRs (`feature/* -> dev -> uat -> main`). | 0.5 hr |
| | **Target Total** | | **8.0 hrs** |

---

## 3. Proposed Architecture & Folder Structure

### What Goes in the Theme (`university-theme`)
Because the brief prohibits both third-party plugins and custom plugins, all module code will live inside `wp-content/themes/university-theme` as a **classic theme** (`functions.php`, PHP template hierarchy, `inc/` modules, `template-parts/`, and `src/` compiled into `build/` via `@wordpress/scripts`). A classic theme gives direct, predictable control over custom rewrite rules, template routing (`archive-program.php`, `taxonomy-program-type.php`, `single-program.php`), clean PHP escaping, and progressive enhancement with the Interactivity API.

### Planned Folder Structure
```text
university-theme/
├── .gitignore                        # Ignores node_modules/ and *.log; tracks build/ (documented in README)
├── README.md                         # Setup, build, architecture, log path, sample logs, Git & Plan vs Actual
├── TASK-UNDERSTANDING.md             # This planning document
├── package.json                      # @wordpress/scripts & build scripts (dev-only dependencies)
├── style.css                         # Theme header metadata
├── functions.php                     # Theme setup, asset enqueuing, and clean requires from inc/
├── front-page.php                    # Home page matching Figma desktop & responsive design
├── index.php                         # Fallback template
├── header.php                        # Global header, navigation, modal root if global
├── footer.php                        # Global footer & lead form modal / thank-you markup
├── archive-program.php               # /programmes, /programmes/undergraduate, /programmes/postgraduate
├── taxonomy-program-type.php         # Term archive fallback delegating to shared listing view
├── single-program.php                # /programmes/{program-slug} detail view + Related Programs section
├── inc/
│   ├── post-types.php                # CPT `program` & hierarchical taxonomy `program-type`
│   ├── meta-fields.php               # `register_post_meta()`, sanitization, metabox mount & save handler
│   ├── routing.php                   # Rewrite rules, query vars, `after_switch_theme` flush, breadcrumbs
│   ├── rest-api.php                  # Programs query endpoint (if REST-fetched) & `/programs/v1/track` endpoint
│   ├── tracking.php                  # `program_track_attr()` helper, payload sanitizer, JSONL logger (`LOCK_EX`)
│   ├── template-helpers.php          # `university_render_program_card()`, safe data getters, no-JS URLs
│   └── seeder.php                    # Optional CLI/admin-free helper or WP-CLI command for 10 sample programs
├── template-parts/
│   ├── program-card.php              # Single reusable card (image, title, academic year, duration only)
│   ├── program-filter-bar.php        # All / Undergraduate / Postgraduate filter bar with fallback URLs
│   ├── breadcrumbs.php               # Context-aware breadcrumbs with `data-track`
│   └── modal-lead-form.php           # Lead Form popup + Thank You screen/alert markup
├── assets/
│   └── css/                          # Theme frontend layout & component stylesheets (responsive grid, Figma styles)
├── src/
│   ├── admin-programs/
│   │   ├── index.js                  # React (`@wordpress/element`) metabox app for Program Meta & Repeater
│   │   └── editor.scss               # Custom-styled admin UI CSS (cards, states, drag/order controls)
│   ├── frontend-interactivity/
│   │   └── index.js                  # WordPress Interactivity API store (`university/programs`)
│   └── frontend-tracking/
│       └── index.js                  # Delegated vanilla JS click-tracking listener (`sendBeacon` / `keepalive`)
└── build/                            # Compiled JS/CSS + `.asset.php` dependencies generated by `@wordpress/scripts`
```

---

## 4. Technical Approach

### (a) Custom Post Type (`program`) & Taxonomy (`program-type`)
- Register `program` via `register_post_type()` with `public => true`, `show_in_rest => true`, `has_archive => 'programmes'`, `rewrite => [ 'slug' => 'programmes', 'with_front' => false ]`, and supports for `title`, `editor`, `thumbnail`, and `custom-fields`.
- Register hierarchical taxonomy `program-type` bound to `program` with `show_in_rest => true` and `rewrite => [ 'slug' => 'programmes', 'with_front' => false, 'hierarchical' => false ]`.
- Seed `Undergraduate` (`undergraduate`) and `Postgraduate` (`postgraduate`) terms and >=10 sample programs (5 per term) with featured images, titles, descriptions, and meta values.

### (b) Custom Meta Fields & React Admin UI
- Register three post meta keys on `program` using `register_post_meta()` with `show_in_rest => true`, `single => true`, explicit `type` / `schema`, `sanitize_callback`, and `auth_callback` (`current_user_can('edit_post', $post_id)`):
  - `_program_academic_year` (`string`)
  - `_program_duration` (`string`)
  - `_program_content_sections` (`array` of `{ title, description, image_id, image_url }` objects)
- Register a dedicated metabox container on the `program` edit screen (using `add_meta_box()`) that renders a mount node plus a `wp_nonce_field()` token, and mount a `@wordpress/element` React application compiled with `@wordpress/scripts`.
- Style the UI entirely with custom CSS (clean card layout, focus/hover/disabled states, empty repeater state—no default WordPress table/form styling).
- Implement full repeater controls: **Add Section**, **Remove Section**, **Reorder** (Up/Down buttons + optional drag-and-drop), **Collapse/Expand** per row, and **Media Library** integration via `wp.media` for optional section images.
- Sync React state to a hidden JSON input inside the metabox form (and/or REST updates) and validate/sanitize every field server-side on `save_post_program` after verifying `DOING_AUTOSAVE`, `wp_verify_nonce()`, and `current_user_can('edit_post', $post_id)`.

### (c) Frontend Routing & Reusable Templates
- Because taxonomy URLs (`/programmes/undergraduate`, `/programmes/postgraduate`) and individual program URLs (`/programmes/{program-slug}`) share the exact same `/programmes/` prefix, custom rewrite rules must be ordered and tested carefully so WordPress does not treat a taxonomy term as a single `program` post slug and return a 404.
- Register explicit rewrite rules on `init` (with `top` priority) matching `program-type` term slugs before CPT single-program rules, flush rewrite rules on theme activation (`after_switch_theme`), and test all four routes (`/programmes`, `/programmes/undergraduate`, `/programmes/postgraduate`, and `/programmes/{program-slug}`) directly.
- On `/programmes`, query programs grouped and ordered by `program-type` (Undergraduate / Postgraduate headings); on term routes, filter to the requested term. Update `<title>` via `document_title_parts` and render context-aware breadcrumbs.
- Build a single reusable `template-parts/program-card.php` wrapped in a shortcode-free helper (`university_render_program_card( $post_id )`) displaying only featured image, title, academic year, and duration inside a responsive 3 / 2 / 1-column CSS grid (reused on the Home page, archive, and Related Programs section).
- Build `single-program.php` to show featured image, title, linked program type, academic year, duration, main content, dynamic repeater sections, Related Programs screen/section, "Back to programmes" link, "Apply now" link, and "Enquire now" button opening the Figma Lead Form popup and transitioning to the Thank You screen.

### (d) Interactivity API Usage
- Enqueue a module script using WordPress's native `@wordpress/interactivity` (`wp_enqueue_script_module` / Interactivity API `store('university/programs', ...)`), with zero jQuery.
- Add `data-wp-interactive="university/programs"` to the `/programmes` archive container and filter bar (`All`, `Undergraduate`, `Postgraduate`).
- Each filter control is a real `<a href="...">` pointing to `/programmes`, `/programmes/undergraduate`, or `/programmes/postgraduate` so filtering works cleanly without JavaScript.
- With JS enabled, `data-wp-on--click="actions.filterPrograms"` prevents default navigation, toggles `state.isLoading`, fetches matching program cards from a lightweight REST endpoint (`/wp-json/programs/v1/list?type=...` — or switches pre-rendered/JSON state cleanly), updates `state.activeFilter` and `data-wp-bind--aria-pressed` / `data-wp-bind--hidden`, displays an empty state if 0 items return, and calls `history.pushState()` (with a `popstate` listener for browser Back/Forward).

### (e) Data / Click Tracking & Server Log File
- Create one PHP helper `program_track_attr( $event, $label, $section, $component )` in `inc/tracking.php` that constructs the exact schema array (`type => 'click'`, `event`, `$event => [ 'label' => $label ]`, `content_data => [ 'sectionName' => $section, 'uiComponent' => $component ]`) and returns `data-track="' . esc_attr( wp_json_encode( $payload ) ) . '"`.
- Apply `program_track_attr()` consistently across all 7 required targets: program card links, filter bar items, breadcrumb links, detail page program-type link, "Back to programmes" link, "Apply now" link, and "Enquire now" button.
- Attach a single delegated `click` listener on `document` in vanilla JS (`src/frontend-tracking/index.js`) that finds `event.target.closest('[data-track]')`, safely parses JSON in `try/catch` (silently ignoring invalid JSON), and dispatches via `navigator.sendBeacon()` with a `fetch(..., { keepalive: true })` fallback—working automatically for dynamically rendered Interactivity API cards without re-binding and never blocking navigation.
- Register `POST /wp-json/programs/v1/track` with an explicit `permission_callback` (documented in `README.md`, protected via strict payload schema validation, body size cap, unknown-key stripping, sanitized slug/string checks, and transient rate limiting without storing raw IP addresses).
- Append one JSON Lines (`JSONL`) record per event (`timestamp`, `page_url`, sanitized `payload`) using `fopen`/`flock($fp, LOCK_EX)` into a non-public `wp-content/uploads/logs/` directory protected by `.htaccess` deny rules and an `index.php` stub, with the target path filterable via `apply_filters()`.

---

## 5. Assumptions, Questions, Risks, and Fallback Priorities

### Assumptions
1. **Classic Theme Choice:** `university-theme` is already initialized as a classic theme (`functions.php`, `index.php`, `style.css`), so all templates and Interactivity API integration will use classic PHP templates + WP 7.x Script Modules / `@wordpress/scripts` rather than converting to an FSE block theme.
2. **Metabox + `register_post_meta()` Hybrid:** Since Task 3 specifies both `register_post_meta(..., ['show_in_rest' => true])` *and* a nonce- and capability-protected save flow inside a custom React metabox, the React metabox will store/sync values via a hidden input verified on `save_post_program` while also exposing the sanitized meta in the REST API.
3. **Log Filename Ambiguity & Selected Default:** The brief contains two conflicting log filename instructions on Page 7—*"Use daily log files (e.g. tracking-2026-10-01.log)"* and *"Log file should be inside the 'uploads/logs/' with name data-track.log"*. **Selected default:** `wp-content/uploads/logs/data-track.log` (matching the explicit path and filename rule). **Alternative approach:** daily rotated files (e.g., `tracking-YYYY-MM-DD.log` or `data-track-YYYY-MM-DD.log`), kept easily switchable via `apply_filters()` on the log path.
4. **Four Figma Screens:** All four Figma deliverables (**Home page**, **Related Programs** screen, **Lead Form popup**, and **Thank You screen**) will be implemented in the theme, with the "Enquire now" button on the Program Detail page opening the Lead Form popup and transitioning to the Thank You screen on submission.

**[Figma design was not provided. The Home page was created directly in the existing theme based on the assignment requirements and the established website design.]**
5. **Tracking Endpoint `permission_callback`:** Because unauthenticated public visitors must be tracked (including on cached pages), `POST /wp-json/programs/v1/track` will use `__return_true` paired with strict payload validation, max payload byte cap, optional nonce verification, and hashed-IP transient rate limiting rather than restricting to logged-in users.

### Questions to Confirm
1. **Log File Naming:** Should the server keep the selected default `wp-content/uploads/logs/data-track.log`, or switch to the alternative daily log approach (`tracking-YYYY-MM-DD.log`)? *(Default if unanswered: `wp-content/uploads/logs/data-track.log`, with daily naming supported via `apply_filters()`.)*
2. **Figma Access / Assets:** Can you share the Figma URL or exported design tokens/images for all four screens (Home page, Related Programs, Lead Form popup, Thank You screen) if not already stored locally? *(Default if unanswered: use clean university editorial styling matching the component structure until assets are provided.)*
3. **Apply Now Destination:** Should the "Apply now" link on the detail page point to a dedicated enquiry anchor, a placeholder route, or a configurable meta/customizer URL? *(Default if unanswered: configurable URL with a clean `#apply` or `/programmes` fallback without hardcoding post IDs.)*
4. **Repository `build/` Tracking:** `.gitignore` currently notes that `build/` is intentionally tracked so the theme works out of the box. Please confirm keeping `build/` committed and documenting it in `README.md`. *(Default if unanswered: keep `build/` tracked and document in `README.md`.)*

### Risks & Fallback Priorities (Target: 8 Hours — Core Functionality First)
If the 8-hour target becomes tight, core functional requirements (CPT/taxonomy, React admin UI, collision-free routing, reusable card, Interactivity API filter, and click-tracking log pipeline) take strict priority over optional visual polish and bonus features:

| Risk | Impact | Mitigation / Fallback Priority |
| :--- | :--- | :--- |
| **Figma pixel-perfection & responsive polish** | High time sink across Home page, Related Programs, Lead Form popup, and Thank You screen | Build semantic, responsive CSS Grid/Flexbox tokens first; prioritize core functional modules (Tasks 2–8) before fine-tuning decorative polish; cut optional animations and non-critical styling flourishes first. |
| **Rewrite collisions on `/programmes/` shared prefix** | 404s or taxonomy URLs parsed as single program slugs | Register explicit `program-type` term rewrite rules before CPT single-program rules and test `/programmes`, `/programmes/undergraduate`, `/programmes/postgraduate`, and `/programmes/{program-slug}` immediately in Task 4 before moving to Task 5. |
| **Interactivity API + REST API bonus complexity** | Delays on Task 7 dynamic rendering | Implement client-side Interactivity API state filtering first using pre-rendered/hydrated JSON state; upgrade to REST fetch (`/programs/v1/list`) once core filtering + `pushState` + no-JS fallback pass. |
| **React Repeater drag-and-drop edge cases** | Time lost debugging DnD libraries (and bundle bloat) | Implement reliable accessible Move Up / Move Down reorder buttons first (explicitly allowed: *"drag or up/down"*), then enhance with HTML5 drag-and-drop only if time remains. |
| **Bonus items (JSON-LD, WP-CLI seeder, unit tests, 30-day WP-Cron cleanup, transient caching)** | Scope creep within 8-hour limit | Defer all Bonus items until Tasks 1–8, Figma screens, README, DB/WXR export, and Git PR workflow are 100% verified. |

---

## 6. Plan vs Actual Progress Log

> To be updated at the end of implementation and summarized in `README.md`.

| Task | Planned Estimate | Actual Time | Variance / Notes & Changes Made |
| :--- | :--- | :--- | :--- |
| Task 1: Task Understanding | 0.5 hr | *TBD* | |
| Task 2: Content Structure (CPT, Taxonomy, 10+ Programs) | 0.75 hr | *TBD* | |
| Task 3: Custom Fields & React Admin UI | 1.75 hr | *TBD* | |
| Task 4: Frontend Routing & Breadcrumbs | 0.75 hr | *TBD* | |
| Task 5: Reusable Program Card | 0.75 hr | *TBD* | |
| Task 6: Program Detail Page & Lead Modal | 1.0 hr | *TBD* | |
| Task 7: Interactivity API Filtering | 1.0 hr | *TBD* | |
| Task 8: Click Tracking & JSONL Log | 1.0 hr | *TBD* | |
| Figma Alignment, QA, Exports & PRs | 0.5 hr | *TBD* | |
| **Target Total** | **8.0 hrs** | *TBD* | |

### Final Deliverables Checklist
- [ ] Short Task Understanding explanation video (before implementation) & `TASK-UNDERSTANDING.md`
- [ ] Theme source code (`university-theme`, including `src/` and `build/`)
- [ ] DB export or WXR export of the 10+ sample programs
- [ ] `README.md` covering setup, build steps, folder structure, tracking log path, decisions made, Git workflow note, and Plan vs Actual summary
- [ ] 10+ sample tracking log lines in `README.md` + external log file (`data-track.log`, not committed to Git)
- [ ] Public Git repository link (`main`, `uat`, `dev`, `feature/*`) with merged PRs (`feature/* -> dev -> uat -> main`)
- [ ] Figma / page preview link (if applicable) and AI prompts disclosure document (including tool name)
