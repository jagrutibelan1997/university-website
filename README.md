# University Theme — Programs Module (`university-theme`)

Custom WordPress classic theme implementing the University Programs directory, React-powered admin metadata editor, collision-free routing, reusable program cards, program detail pages with accessible lead enquiry modal and private WordPress storage, WordPress Interactivity API filtering, and JSONL click-tracking pipeline.

---

## 1. Theme Architecture & Folder Structure

```text
university-theme/
├── .gitignore                        # Ignores node_modules/ and *.log; tracks build/ for out-of-the-box use
├── README.md                         # Architecture, setup, build, security, logs, and testing documentation
├── TASK-UNDERSTANDING.md             # Task 1 analysis, implementation plan, and risk notes
├── package.json                      # @wordpress/scripts build scripts (admin, interactivity, tracking)
├── webpack.interactivity.config.js   # ES module build config for @wordpress/interactivity store
├── style.css                         # Classic theme header metadata
├── functions.php                     # Theme supports, frontend/module asset enqueuing, inc/ requires
├── front-page.php                    # Dynamic Home page (hero, about, featured programs, categories, benefits, CTA)
├── index.php                         # Default fallback template
├── header.php                        # Global site header and navigation
├── footer.php                        # Global site footer
├── 404.php                           # 404 Not Found template with breadcrumbs
├── archive-program.php               # /programmes/ and taxonomy archive with Interactivity API filters
├── taxonomy-program-type.php         # Delegates program-type term archives to archive-program.php
├── single-program.php                # /programmes/{slug}/ detail view, repeater sections, actions, related cards
├── inc/
│   ├── post-types.php                # CPT `program`, taxonomy `program-type`, default terms & activation flush
│   ├── meta-fields.php               # `register_post_meta()`, REST validation, React metabox mount & save handler
│   ├── routing.php                   # Priority rewrite rules, query vars, conditional flush, titles & breadcrumbs
│   ├── template-helpers.php          # `university_render_program_card()`, detail section & related query helpers
│   ├── lead-form.php                 # Private `program_enquiry` CPT, REST/admin-post handlers, admin UI, anti-spam
│   ├── tracking.php                  # `program_track_attr()` helper & `LOCK_EX` JSONL file logger
│   ├── rest-api.php                  # `GET /wp-json/programs/v1/list` & `POST /wp-json/programs/v1/track`
│   └── seeder.php                    # Idempotent seeder for 10 sample programs (5 UG, 5 PG) & Tools admin page
├── template-parts/
│   ├── program-card.php              # Reusable card component (image, title, academic year, duration only)
│   └── modal-lead-form.php           # Accessible Lead Form modal and Thank You confirmation view
├── assets/
│   ├── css/programs.css              # Scoped frontend grid, card, detail page, and modal styles
│   └── js/lead-modal.js              # Accessible vanilla JS modal controller, focus trap, and REST submit
├── src/
│   ├── admin-programs/               # React (@wordpress/element) metabox UI + editor.scss
│   ├── frontend-interactivity/       # @wordpress/interactivity store (`university/programs`)
│   └── frontend-tracking/            # Delegated vanilla JS click tracker (`sendBeacon` + `keepalive` fetch)
└── build/                            # Pre-built JS/CSS + `.asset.php` manifests (tracked in Git)
```

---

## 1A. Classic Theme Architecture Choice

`university-theme` is intentionally built as a **WordPress Classic Theme** (`functions.php`, PHP template hierarchy, `inc/` modules, `template-parts/`, and scoped stylesheets/scripts) rather than an FSE Block Theme:

- **Direct Rewrite & Template Control:** `/programmes/undergraduate/`, `/programmes/postgraduate/`, and `/programmes/{program-slug}/` share the `/programmes/` URL prefix, so classic PHP templates (`archive-program.php`, `taxonomy-program-type.php`, `single-program.php`, `404.php`) paired with explicit `init` rewrite rules and `pre_get_posts` give predictable, collision-free routing.
- **No-Plugin Constraint:** Because third-party and custom plugins are prohibited, keeping all CPT, taxonomy, metadata, routing, lead-form, and REST tracking logic inside `inc/` keeps the module cleanly self-contained within a single theme.
- **Progressive Enhancement with Interactivity API:** WordPress 7.1.5's native `@wordpress/interactivity` (`wp_enqueue_script_module`, `wp_interactivity_state()`, `wp_interactivity_process_directives()`) works directly inside classic PHP templates, preserving full server-rendered no-JS links alongside zero-reload filtering.

---

## 2. Setup & Build Instructions

### Prerequisites
- WordPress 6.5+ (tested on **WordPress 7.1.5**, PHP **8.2.29**, MySQL **8.4.0**)
- Node.js 20+ & npm (only required if modifying files under `src/`)

### Installation & Activation
1. Place `university-theme` inside `wp-content/themes/university-theme`.
2. Activate **University Theme** in **WP Admin -> Appearance -> Themes** (triggers `after_switch_theme` to register CPTs/taxonomies, create `Undergraduate` and `Postgraduate` terms, and flush rewrite rules).
3. Ensure pretty permalinks are enabled (**Settings -> Permalinks -> Post name**).
4. Seed sample data idempotently via **WP Admin -> Tools -> Seed Programs** or WP-CLI:
   ```bash
   wp university seed-programs
   ```

### Asset Build Commands
Pre-built assets under `build/` are committed so the theme works immediately without a build step. To rebuild after editing `src/`:
```bash
cd wp-content/themes/university-theme
npm install
npm run build
```
Individual build targets:
- `npm run build:admin` — React admin metabox (`src/admin-programs/index.js` -> `build/admin-programs/`)
- `npm run build:interactivity` — Interactivity API ES module (`src/frontend-interactivity/index.js` -> `build/frontend-interactivity/`)
- `npm run build:tracking` — Delegated click tracker (`src/frontend-tracking/index.js` -> `build/frontend-tracking/`)

---

## 3. Implemented Tasks (Tasks 1–9)

1. **Task 1 (Setup & Planning):** Git workflow branches (`main`, `uat`, `dev`, `feature/programs-module`) and `TASK-UNDERSTANDING.md`.
2. **Task 2 (Content Model & Sample Data):** `program` CPT (`programmes` slug), hierarchical `program-type` taxonomy (`Undergraduate`, `Postgraduate`), and idempotent seeder populating 10 programs (5 UG, 5 PG) with featured images and metadata.
3. **Task 3 (Custom Fields & React Admin UI):** `register_post_meta()` (`_program_academic_year`, `_program_duration`, `_program_content_sections` with `show_in_rest => true`, sanitization, and `edit_post` auth callback) plus custom-styled `@wordpress/element` repeater metabox with `wp.media` integration and nonce-protected save handler.
4. **Task 4 (Frontend Routing & Breadcrumbs):** Top-priority rewrite rules preventing `/programmes/{term}` collisions with `/programmes/{slug}`, conditional signature-based rewrite flushing (no per-request flush), dynamic `<title>` filters, accessible breadcrumbs, and proper HTTP `404` handling.
5. **Task 5 (Reusable Program Card):** `university_render_program_card()` + `template-parts/program-card.php` strictly displaying featured image, title, academic year, and duration inside a responsive 3/2/1-column CSS Grid with single-stop keyboard focus.
6. **Task 6 (Program Detail Page, Apply Now & Lead Form Storage):**
   - **Detail View (`single-program.php`):** Displays featured image (with fallback alt text), title, linked Program Type badge(s), academic year, duration, main WordPress content, dynamic `_program_content_sections` (title, description, optional image), Related Programmes grid (reusing `university_render_program_card()`), `Back to Programmes`, `Apply Now`, and `Enquire Now`.
   - **Apply Now Behaviour:** Because the assignment does not define a separate external application system, **Apply Now** opens the existing Lead Form modal on all 10 program detail pages with the current program automatically preselected. When JavaScript is disabled, the link navigates to `?apply=1#university-lead-modal`, which server-renders the modal open with the current program preselected.
   - **Enquiry Storage (Implementation Assumption):** Because the assignment requires a working enquiry form without specifying a storage destination, submitted enquiries are stored using a private, non-public WordPress custom post type (`program_enquiry`) in `inc/lead-form.php` alongside an optional `wp_mail()` notification to `admin_email`.
     - **Where Administrators View Enquiries:** **WP Admin -> Programs -> Enquiries** (`wp-admin/edit.php?post_type=program_enquiry`), displaying **Name**, **Email**, **Phone**, **Programme**, and **Submitted Date**, plus a read-only **Submitted Enquiry Details** metabox on each entry.
     - **Privacy & Access Restrictions:** `public => false`, `publicly_queryable => false`, `exclude_from_search => true`, `show_in_rest => false`, `rewrite => false`, `query_var => false`, and capabilities restricted strictly to `manage_options` (Administrators only; Editors, Subscribers, and unauthenticated users cannot access enquiries via WP Admin, REST API, or frontend URLs).
     - **Security & Anti-Spam:** WordPress nonce verification (`university_program_enquiry`), `X-WP-Nonce` support for logged-in sessions, strict server-side sanitization/validation (`is_email`, 7–15 digit phone check, published `program` ID check), hidden honeypot field (`university_hp_field`), hashed-IP rate limiting (5/min), and 60-second duplicate submission prevention (`wp_hash(email|program_id)` transient). No personal data is placed in URLs (non-JS errors/success use an opaque one-time `enquiry_ref` transient token) or tracking logs.
7. **Task 7 (WordPress Interactivity API Filtering):** `store('university/programs')` on `/programmes/` (and term archives) powering `All`, `Undergraduate`, and `Postgraduate` filters without full page reloads via `GET /wp-json/programs/v1/list`, `history.pushState()` (preserving WordPress's `wpInteractivityId` state key for reload-free `popstate` Back/Forward navigation), loading/empty states, `aria-live="polite"` status announcements, and real `<a href>` non-JS fallbacks.
8. **Task 8 (Click Tracking & JSONL Logging):** `program_track_attr()` helper applied across all 7 required targets, delegated vanilla JS listener (`navigator.sendBeacon()` + `fetch(..., { keepalive: true })` fallback), validated `POST /wp-json/programs/v1/track` endpoint, and `LOCK_EX` JSONL logging.
9. **Task 9 — Home Page (`front-page.php`):** Dynamic university landing page using the existing theme header/footer (`header.php`, `footer.php`), a Hero section with `Explore Programs` and `Enquire Now` (reusing the Lead Form modal), About section, Featured Programs (dynamically querying balanced Undergraduate & Postgraduate `program` posts without hardcoding IDs/names and reusing `university_render_program_card()`), Study Categories linking to `/programmes/undergraduate/` and `/programmes/postgraduate/`, Why Choose Us highlights, and final CTA banner. *(Figma design was not provided; implemented directly following the assignment requirements and established theme styling.)*

---

## 4. Tracking Endpoint, Log Storage & Security

### Endpoint: `POST /wp-json/programs/v1/track`
- **Permission Callback (`university_track_permission_callback`):** Public visitors (including cached pages) must be trackable, so authentication is not required. Abuse is mitigated at the permission/validation boundary via:
  1. Payload byte limit (`<= 4096` bytes; larger bodies rejected with HTTP `413`).
  2. Hashed-IP transient rate limiting (`120` requests/minute; raw IP is never stored or logged).
  3. Strict JSON object validation, `type === 'click'` check, allow-listed `event` names, sanitized `label` (`<= 120` chars), allow-listed `content_data` keys (`sectionName`, `uiComponent`, `programSlug`, `filter`), query-string stripping on `page_url`, and complete stripping of unknown/PII top-level keys.

### Tracking Payload Example (Client -> Endpoint)
```json
{
  "type": "click",
  "event": "program_card_click",
  "program_card_click": {
    "label": "bsc-computer-science"
  },
  "page_url": "http://university-website.local/programmes/",
  "content_data": {
    "sectionName": "program_listing",
    "uiComponent": "program_card",
    "programSlug": "bsc-computer-science"
  }
}
```

### Log Storage Location, Protection & Filename Interpretation
- **Location:** `university_get_tracking_log_dir()` writes to **`wp-content/uploads/logs/`** (`wp_upload_dir()['basedir'] . '/logs'`), filterable via `university_tracking_log_dir`, `university_tracking_log_file`, and `university_tracking_log_paths` (so deployments can also point the path outside `ABSPATH` if desired).
- **Protection Approach:** `university_ensure_tracking_log_dir()` automatically creates `wp-content/uploads/logs/` along with:
  - `.htaccess` (`Require all denied` / `Deny from all` for Apache)
  - `web.config` (`<deny users="*" />` for IIS)
  - `index.php` (`<?php // Silence is golden.` fallback preventing directory listing)
  - **Nginx Note:** Because Nginx does not evaluate `.htaccess`, add the following server block rule in production/LocalWP Nginx configs to return `403` for `.log` files in `uploads/logs/`:
    ```nginx
    location ~* ^/wp-content/uploads/logs/ {
        deny all;
        return 403;
    }
    ```
- **Selected Filename Interpretation:** The assignment brief references both a fixed `data-track.log` filename and daily log files (`tracking-YYYY-MM-DD.log`). To satisfy both consistently, `university_write_tracking_log()` writes each validated JSONL record using `flock(..., LOCK_EX)` to **`wp-content/uploads/logs/data-track.log`** and mirrors the same line to **`wp-content/uploads/logs/tracking-YYYY-MM-DD.log`** (UTC date).
- **Keep Logs Outside Git:** `wp-content/uploads/` is outside the `university-theme` repository, and `*.log` is ignored in `.gitignore`. Share `wp-content/uploads/logs/data-track.log` separately as an external deliverable alongside the submission package.
- **No PII:** Names, emails, phone numbers, and form submissions are never logged to tracking files.

### Sample Tracking Log Lines (10 Synthetic Non-Personal JSONL Events)
```json
{"timestamp":"2026-12-06T04:40:01+00:00","type":"click","event":"program_filter_click","label":"undergraduate","page_url":"http://university-website.local/programmes/","content_data":{"sectionName":"program_filters","uiComponent":"filter_bar","filter":"undergraduate"}}
{"timestamp":"2026-12-06T04:40:05+00:00","type":"click","event":"program_card_click","label":"bsc-computer-science","page_url":"http://university-website.local/programmes/undergraduate/","content_data":{"sectionName":"program_listing","uiComponent":"program_card","programSlug":"bsc-computer-science"}}
{"timestamp":"2026-12-06T04:40:10+00:00","type":"click","event":"program_type_click","label":"undergraduate","page_url":"http://university-website.local/programmes/bsc-computer-science/","content_data":{"sectionName":"program_detail_header","uiComponent":"program_type_badge","programSlug":"bsc-computer-science"}}
{"timestamp":"2026-12-06T04:40:14+00:00","type":"click","event":"breadcrumb_click","label":"Programmes","page_url":"http://university-website.local/programmes/undergraduate/","content_data":{"sectionName":"breadcrumbs","uiComponent":"breadcrumb_nav"}}
{"timestamp":"2026-12-06T04:40:18+00:00","type":"click","event":"program_filter_click","label":"postgraduate","page_url":"http://university-website.local/programmes/","content_data":{"sectionName":"program_filters","uiComponent":"filter_bar","filter":"postgraduate"}}
{"timestamp":"2026-12-06T04:40:22+00:00","type":"click","event":"program_card_click","label":"msc-data-science-ai","page_url":"http://university-website.local/programmes/postgraduate/","content_data":{"sectionName":"program_listing","uiComponent":"program_card","programSlug":"msc-data-science-ai"}}
{"timestamp":"2026-12-06T04:40:27+00:00","type":"click","event":"apply_now_click","label":"msc-data-science-ai","page_url":"http://university-website.local/programmes/msc-data-science-ai/","content_data":{"sectionName":"program_detail_actions","uiComponent":"apply_now_link","programSlug":"msc-data-science-ai"}}
{"timestamp":"2026-12-06T04:40:32+00:00","type":"click","event":"enquire_now_click","label":"msc-data-science-ai","page_url":"http://university-website.local/programmes/msc-data-science-ai/","content_data":{"sectionName":"program_detail_actions","uiComponent":"enquire_now_button","programSlug":"msc-data-science-ai"}}
{"timestamp":"2026-12-06T04:40:38+00:00","type":"click","event":"back_to_programmes_click","label":"msc-data-science-ai","page_url":"http://university-website.local/programmes/msc-data-science-ai/","content_data":{"sectionName":"program_detail_navigation","uiComponent":"back_link","programSlug":"msc-data-science-ai"}}
{"timestamp":"2026-12-06T04:40:44+00:00","type":"click","event":"program_filter_click","label":"all","page_url":"http://university-website.local/programmes/","content_data":{"sectionName":"program_filters","uiComponent":"filter_bar","filter":"all"}}
```

---

## 5. Testing Results & Verification

- **PHP Syntax & JS Check:** `php -l` passed across all 19 PHP source files (`0` errors); `node --check` passed on `assets/js/lead-modal.js`. *(No files in `src/`, `package.json`, or `webpack.interactivity.config.js` were modified during Task 9; pre-built `build/` assets remain intact. Note: running `npm run build` inside the restricted terminal sandbox hits an `EPERM` read error on `~\.config\postcssrc` during `build:admin` CSS processing.)*
- **Task 9 Home Page (`/`):** Verified HTTP `200` at root URL (`/`), `0` PHP errors, `0` browser console/page errors, `0` failed network requests; verified Hero image loading (`naturalWidth > 0`), balanced dynamic Featured Programmes (`6` cards: 3 Undergraduate + 3 Postgraduate) reusing `university_render_program_card()`, Study Categories (`Undergraduate` 5 Programmes, `Postgraduate` 5 Programmes), Why Choose Us (`4` cards), CTA Banner, header/footer navigation links, `0` horizontal overflow at `1280x800`, `768x1024`, and `375x812`, `Enquire Now` modal opening/validation/Escape close, and `POST /wp-json/programs/v1/track` HTTP `201` logging.
- **Task 6 Detail Pages, Apply Now & Enquiry Storage:** Verified `/programmes/bsc-computer-science/` (`200`) and `/programmes/mba-global-business-leadership/` (`200`), Related Programmes (`3` cards), and `Enquire Now` modal preselecting the active programme. *(Previously verified across all 10 `/programmes/{slug}/` pages, `?apply=1` no-JS fallback, nonce/honeypot/validation/duplicate guards, and `program_enquiry` non-exposure.)*
- **Task 7 Interactivity API & URLs:** Verified zero-reload switching between `All` (`10`), `Undergraduate` (`5`), and `Postgraduate` (`5`), `history.pushState` URL updates (`/programmes/undergraduate/`, `/programmes/postgraduate/`, `/programmes/`), HTTP `200` on archive/term/REST list routes, and HTTP `404` on `/programmes/non-existent-program-404/`.
- **Task 8 Click Tracking & Logs:** Verified `data-track` click dispatch (`POST /wp-json/programs/v1/track` HTTP `201`) across Home, archive filter bar, and program detail pages, appending JSONL lines to `wp-content/uploads/logs/data-track.log`.

---

## 5A. Git Branch Workflow & PR Process

- **Branches:** `main` (production) <- `uat` (staging/UAT) <- `dev` (integration) <- `feature/programs-module` (active implementation branch).
- **Commit Discipline:** Small, logical commits per task (`chore: initialize university theme`, `docs: add task understanding document`, `feat: add programs post type and sample data`, `feat: add program metadata and React admin UI`, `feat: add program routes and breadcrumbs`, `feat: add reusable program card component`, followed by Tasks 6–8).
- **Pull Request Promotion Flow:** Push `feature/programs-module` to `origin`, open and review PR `feature/programs-module -> dev`, verify on integration, then promote via PR `dev -> uat` and `uat -> main`.

---

## 6. Plan vs Actual Summary

| Task | Planned Estimate | Actual Notes |
| :--- | :--- | :--- |
| Task 1: Understanding & Setup | 0.5 hr | Completed `TASK-UNDERSTANDING.md` and Git branch setup. |
| Task 2: Content Structure & Seeder | 0.75 hr | Implemented `program` CPT, `program-type` taxonomy, and idempotent 10-program seeder. |
| Task 3: Custom Fields & React Admin UI | 1.75 hr | Implemented `register_post_meta()` + `@wordpress/element` repeater metabox and validation. |
| Task 4: Frontend Routing & Breadcrumbs | 0.75 hr | Implemented collision-free top-priority rewrite rules, signature flush guard, and breadcrumbs. |
| Task 5: Reusable Program Card | 0.75 hr | Implemented `university_render_program_card()`, strict 4-element card template, and 3/2/1 CSS Grid. |
| Task 6: Detail Page, Apply Now & Lead Form | 1.0 hr | Built detail page, repeater display, accessible modal, Apply Now modal trigger, and private `program_enquiry` storage. |
| Task 7: Interactivity API Filtering | 1.0 hr | Implemented `@wordpress/interactivity` store, `/programs/v1/list` REST rendering, `pushState`/`popstate`, and no-JS fallback. |
| Task 8: Click Tracking & JSONL Log | 1.0 hr | Implemented `program_track_attr()`, delegated JS tracker, validated `/programs/v1/track`, `LOCK_EX` JSONL logs, and `README.md`. |
| Task 9: Home Page (`front-page.php`) | 0.5 hr | Built dynamic Home page with hero, about, balanced featured programmes, study categories, benefits, final CTA, footer navigation, and modal reuse without Figma reference screens. |

---

## 7. Known Limitations, Assumptions & AI Disclosure

- **Figma Reference Assets:** Figma design files were not provided in the workspace, so the Home page (`front-page.php`), detail page, modal, and Thank You confirmation view were styled directly using the established university editorial CSS tokens in `programs.css`.
- **Enquiry Storage Assumption:** Since the assignment did not mandate a specific storage table/CPT, `program_enquiry` (a private non-public CPT visible only to Administrators under **Programs -> Enquiries**) was chosen.
- **Deliverables Prepared Outside Theme Git Repo:**
  - `deliverables/programs-export.wxr.xml` — WordPress WXR export of the 10 sample `program` posts (zero PII / `can_export => false` on `program_enquiry`).
  - `deliverables/AI-PROMPTS.md` — AI tools and representative prompts disclosure.
  - `wp-content/uploads/logs/data-track.log` (and `tracking-YYYY-MM-DD.log`) — External tracking log files (kept outside Git).
- **Pending External Deliverables (Not Created Here):** Task Understanding explanation video and Git PR merges (`feature/programs-module -> dev -> uat -> main`).
- **AI Assistance Disclosure:** Implementation, verification scripts, and documentation were developed with assistance from Google Antigravity (Gemini) and directly verified against the live LocalWP runtime and headless Chrome. See `deliverables/AI-PROMPTS.md` for representative prompts.
