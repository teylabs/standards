# Changelog

## v0.42.15

- README and the nightwatch.schedule-sampling check's docs call the fleet server Nighthub, its current name (formerly Fleetbox). Wording only.

## v0.42.14

- The Boost guideline's Bakery or kit wording no longer leaves doubled spaces and a space before the full stop ("use  the app's own Bakery components (…)  . Stamp"). The clause is one inline expression now, so `boost:update` writes "use the app's own Bakery components (…). Stamp" or "use its kit components. Stamp".

## v0.42.13

- The Boost guideline (`resources/boost/guidelines/core.blade.php`) says "the app's own Bakery components (this app is built from the Bakery, not tey/kit)" only for an app built from the Bakery. A kit app that ran Bakery recipes (a `bakery.json`, with tey/kit required, such as kit-vue booking) now gets "its kit components". v0.42.12 fixed the same wording in the index but missed this file.

## v0.42.12

- Rule 20 accepts a ViewModel that extends any configured base: `typedViewModel` or one of `viewModelBases`. An app with its own typed base can list the kit's `Tey\Kit\Features\Core\ViewModels\ViewModel` in `viewModelBases` for the kit-vue pages Bakery recipes write.
- A kit app that ran Bakery recipes (a `bakery.json` stamp, with tey/kit required) is still a kit app. Its Boost guideline and hand-rolled fixes name the kit's parts, not "the app's own Bakery components".

## v0.42.11

- The bundled Bakery inventory is now Bakery v0.97.1 (06f3afd). tey/docket's own `docket-vue` publish in `resources/js/docket/` no longer reads as a hand-rolled Docket run UI. Bakery apps also see six parts added since v0.75.1: form-save, fresh-history, leave-guard, list-row, page-session and session-status.

## v0.42.10

- standards:adoption reads a tey/mod module's backend files at the app-level path they stand for, so a Bakery recipe generated with `--domain` into `app/Modules/<Domain>/…` counts as adopted instead of hand-rolled by its own file names. Module `Requests`, `Controllers`, `Middleware`, `Commands` and `Database/Migrations` map to `app/Http/…`, `app/Console/Commands` and `database/migrations`. On fullstackbutter/butter this clears 21 false hand-rolled Bakery parts.

## v0.42.9 - 2026-12-25

### Fixed

- **`telescope.config` accepts tey/kit's shared production filter** ([L] Teylabs via [L] Starter · kit, Fleet #13026). An app that calls `\Tey\Kit\Telescope\ProductionFilter::register()` (or passes `new ProductionFilter(...)` to `Telescope::filter`) no longer needs the cookbook filter's markers in its provider, which failed `standards:preflight --strict` on kit 0.188.1. It still needs its own redactor inside `Telescope::filter` and a `log_everything` key in `config/telescope.php`.

### Changed

- The pattern catalog's kit snapshot moves to tey/kit v0.188.1 (229 components, including AiKeysSection and ModelSelect), and the development dependency to ^0.188.1.

## v0.42.8 - 2026-12-25

### Changed

- **UT-W14 allows the currency codes CAD, USD and EUR**, matching the UI text runbook (teylabs/fleet f0bf5db; [L] InvoiceButter's currency field placeholder).

## v0.42.7 - 2026-12-24

### Changed

- **Development dependency tey/kit moves to ^0.186.2** (urgent kit release: login key for MySQL collations and a hashed database cache key). Apps are unaffected; this only changes the kit standards tests against.

## v0.42.6 - 2026-12-24

### Changed

- **Development dependency tey/kit moves to ^0.186.0** (urgent kit release: the login limiter enumeration fix and failed-save fixes). Apps are unaffected; this only changes the kit standards tests against.

## v0.42.5 - 2026-12-24

### Fixed

- **`ui.wording` reads a whole `withMessages([...])` array** ([L] Hubvertical #11896). The array ended at the first `])`, so a message such as `'Choose a '.mb_strtolower($subject['noun']).' in this workspace.'` was cut at `$subject['noun'])` and failed UT-W13. The array is now matched by its balanced brackets, skipping quoted text.

## v0.42.4 - 2026-12-24

### Changed

- **UT-W14's allowed abbreviations match the updated UI text runbook**: file types (PNG, JPEG, SVG), file sizes (KB, MB, GB) and ID join PDF, CSV, MCP, SMS, QR, PIN, GST and HST in the default `uiTextAbbreviations`. Apps that added these themselves can drop them.

## v0.42.3 - 2026-12-24

### Fixed

- **`ui.wording` reads a joined PHP string whole** ([L] Hubvertical #11878). `'This meeting is already '.$status.'.'` was read as its first literal only and failed UT-W13; each joined literal now adds its text and each expression counts as one placeholder. An interpolated variable (`{$waiting->file_name}`) is no longer read as a raw field name (UT-W19).
- **Screen-reader-only text (`class="sr-only"`) is never counted**, so a link's "(opens in a new tab)" note doesn't push it past the 3-word limit.

## v0.42.2 - 2026-12-24

### Fixed

- **`standards:allowlist --baseline` refuses a rule name it doesn't know** ([L] Hubvertical #11841). An app still on ^0.39 ran `--rule=ui.wording`, got "Would baseline 0 findings" and passed. An unknown rule now exits 2 and says to check the name or update tey/standards.
- **`ui.wording` leaves MCP code (`app/Mcp`, and any `Mcp/` folder) alone.** Agents read tool and schema descriptions, where an exact format such as "YYYY-MM-DD." matters more than plain words. This was 25 of Hubvertical's 301 findings.

## v0.42.1 - 2026-12-24

### Changed

- **Development dependency tey/kit moves to ^0.185.1** (urgent kit release: the mcp 000607 and finalize 000801 migrations name their indexes within MySQL's 64-character limit). Apps are unaffected; this only changes the kit standards tests against.

## v0.42.0 - 2026-12-24

### Changed

- **`ui.wording` now fails the build for new text** (Jasper, Dec 24: "Yes"). The UI text tree's automatic rules are no longer advisory; reading grade and the other person-only flags stay out of the findings. Existing strings get a baseline: run `php artisan standards:allowlist --baseline --rule=ui.wording --expires=<Y-m-d> --reason="UI text rewrite pending"`, which appends every current finding to the allowlist. A baselined string passes until its text changes; new or edited text must pass. When the app's help-text rewrite lands, delete the `ui.wording` entries; any left that no longer fire are reported stale.
- `ValidationException::withMessages()` text is an Error (2 sentences, 25 words), as the runbook's slot map says, not an error at a field.
- The scaffolded toasts (`standards:make` crud, settings and form pages) drop their full stop ("Room saved"), so generated code passes UT-W13.

## v0.41.0 - 2026-12-24

### Added

- **`ui.wording` checks the fleet's UI text decision tree** (teylabs/fleet `runbooks/ui-text.md`, 0f33979; Jasper, Dec 23). It names each unit of text's kind from its slot (Vue attributes and elements such as `EmptyState body`, `DialogDescription`, a button, a field's `description`; PHP `Action`, `->helperText()`, `Toast::`, `ValidationException::withMessages()`, Filament headings) and checks that kind's sentence and word limits, plus the automatic rules UT-W1 (the full word list), W5, W6, W8 to W14 and W17 to W20. Words are counted as the runbook says: a placeholder, URL or code value is one word and numbers don't count. A plain `<p>` gets the wording rules but no limit. The flags for a person (W2 to W4, W7, W15, W16 and grade level) aren't findings. The new `uiTextAbbreviations` setting holds UT-W14's allowed list (PDF, CSV, MCP, SMS, QR, PIN, GST, HST).
- The rule stays advisory (warn only). An app makes it blocking by listing `ui.wording` in `optionalRules`, with today's strings baselined in its allowlist until its rewrite lands.

## v0.40.0 - 2026-12-23

### Added

- **`ui.wording`, a word-list linter for UI text** (Jasper, Dec 23). It flags "e.g.", "click"/"tap", "please" and "View all" in a Vue template's visible text and text attributes (label, description, placeholder, title, submit-label, aria-label, help, hint, empty-text) and in PHP Action labels, each with its fix. Code, bindings, handlers and `{{ }}` expressions are never read. Filament-only apps are skipped. Advisory until an app opts in. Length stays with `ui.action-label-length`; grade-level and the help-text decision tree come later.

## v0.39.3 - 2026-12-23

### Fixed

- **The `telescope.config` preflight row accepts a closure filter** ([L] Teylabs via Fleet #11679). It recognised only an arrow-function `Telescope::filter` calling a redactor, so a correct `function (...) { ...; $this->redact($entry); return ...; }` filter failed `standards:preflight --strict` and turned app CI red. The row now reads the whole filter argument and passes when it calls a redactor anywhere inside; a redactor defined outside the filter but not called from it still fails.

## v0.39.2 - 2026-12-23

### Fixed

- **Boost renders the tey/standards guideline again** ([L] Teylabs). v0.39.0's Bakery wording put `@endif` straight after a word, so Blade never compiled it and the unclosed `@if` made Boost drop the whole block (including the `standards:preflight` line) from AGENTS.md and CLAUDE.md. A test now lints every shipped guideline.
- **`ui.destructive-confirm` accepts a FormCard whose submit slot holds a confirm**, such as a kit Dialog around its Button ([L] Teylabs, settings Delete account).

## v0.39.1 - 2026-12-23

### Fixed

- **The bundled Bakery inventory moves to Bakery v0.75.1, and its features count.** v0.75.1 declares the starter kit's shadcn primitives and packages in `features.core` and drops one-word class names as hand-rolled signals (a `Document.php` no longer marks `pdf-reports` hand-rolled). The scanner read features only from installed packages, so the Bakery's never applied; a bundled inventory's features now count. On Hubvertical with a stamp, gaps drop from 109 to 1.

## v0.39.0 - 2026-12-23

### Added

- **`standards:adoption` judges a Bakery-built app against the Bakery** (kit and Bakery convergence, Jasper, Dec 23). An app with a `bakery.json` stamp (written by Bakery v0.75.0 and later) reads the Bakery's adoption inventory, which tey/standards now bundles (Bakery v0.75.0, 159 rows), since the app removes the package after generating. Its rows count as installed; a recipe whose files carry the app's own names is adopted when `bakery.json` records it; the Bakery's own generated components are not gaps. A kit app is unchanged.
- **Hand-rolled rules name the right reference.** In a Bakery-built app, `ui.hand-list`, `ui.hand-card`, `ui.hand-dl`, `ui.hand-error`, `ui.raw-controls` and `ui.connection-card` name the Bakery's part (its List, Card, Field or Alert, RadioCards) and skip the Bakery's own generated files.
- **`standards:install` writes kit-free guidance in a Bakery-built app.** AGENTS.md and the Boost guideline tell it to use its own Bakery components instead of the kit's.

### Changed

- The `file-name` adoption signal also reads app PHP, so an inventory can name controllers, actions and data classes. No tey/kit glob matches PHP, so kit reports are unchanged.

## v0.38.7 - 2026-12-23

### Changed

- **`standards:adoption` stops counting development npm packages as gaps** (kit and Bakery convergence, Jasper, Dec 23). A package listed only under `devDependencies` is build-time and never reaches users, so it is no longer a library gap; one also listed under `dependencies` still counts. This was 6 of Teylabs' 10 gaps and 9 of AppraisalBench's 24. The closed lists move to version 5, so reports from earlier versions are not compared like for like.
- **`ui.destructive-confirm` accepts an app's own confirm** ([L] Starter, convergence). A Bakery app confirms with its own dialog, not the kit's. A native `<dialog>` now counts as a confirm, and the new `uiConfirmComponents` setting lists an app's own confirm components (such as `ConfirmSheet`) that count like the kit's Dialog.

## v0.38.6 - 2026-12-23

### Fixed

- **`ui.destructive-confirm` catches one-click destructive buttons** (Jasper, Fleet #11229). It read only PHP Action descriptors, so it missed the starter kit's Disable 2FA and Regenerate recovery codes, Bluecone's Cancel plan, TalkingFeed's End talk and InvoiceButter's Remove logo. A Vue `Button`, `button` or `FormCard` submit labelled disable, turn off, regenerate, cancel plan, end, remove, delete or revoke that acts on click or submit is now flagged unless it sits in a kit Dialog, Modal or DropdownConfirm, or its handler opens a confirm. The rule stays advisory.

## v0.38.5 - 2026-12-22

### Added

- **MDL-08: prefer a modal for create and edit where an inline form would land out of view or make the page jump** (Jasper). An add form on a long list or settings section is the typical case (Hubcommons' settings, Dec 15). It is guidance for review, not a rule: full-page forms and short inline edits stay a judgment call, and no check flags inline forms.

## v0.38.4 - 2026-12-22

### Changed

- **`telescope.config` tells apps to add their own token names to the redactor** ([L] Ops, 2fc30a23). An app's bearer tokens, such as a review link's `token` parameter or a token-lookup column in stored SQL, have app-specific names no default list covers.

## v0.38.3 - 2026-12-22

### Changed

- **`telescope.config` states the redaction rule in general terms** ([L] Bluecone, 01ad2b8a). It now names secret headers (`x-api-key`), API keys and signatures in URLs (`apikey`, `X-Amz-Signature`), and stored SQL: Telescope writes bound values into the query it stores, so query entries on the sessions table or naming a credential column must be dropped. This likely applies to every app running Telescope.

## v0.38.2 - 2026-12-22

### Changed

- **`telescope.config` names two more redaction gaps** ([L] Ops, 2247e79). The redactor must also read query strings split by an HTML-escaped `&amp;`, and replace JSON-looking text that fails to decode (malformed or nested too deep) with a placeholder instead of storing it.

## v0.38.1 - 2026-12-22

### Changed

- **`telescope.config` names two more redaction gaps** ([L] Bluecone). A redactor must also mask a code, state or signature in a link URL-encoded inside another link (`?redirect_uri=`, `?intended=`), and JSON bodies stored as text that start with `[`. The message now points to the starter's `TelescopeServiceProvider::redact` and its tests. The check still verifies only that a redactor runs; the app's tests prove what it covers.

## v0.38.0 - 2026-12-22

### Changed

- **`telescope.config` wants a redactor in `Telescope::filter`** ([L] Ops, ops#782). Telescope's hide lists mask only exact top-level paths, so the recipe as written stored OAuth state and signed-link signatures in URLs, session snapshots, OAuth token responses and nested passwords. The check now fails until every entry passes through the app's redactor first (TalkingFeed 0ff96c2 is the reference: secret-named fields at any depth, secret query parameters in URLs and Location headers, every session value, with a test per kind). The check stays advisory.

## v0.37.7 - 2026-12-22

### Fixed

- **Rule 21 no longer reads a noun that starts with a verb as a verb URI** ([L] Hubvertical). `households/{household}/documents` was flagged because `documents` starts with `do`. A verb must now be the whole last segment or start it before a hyphen (`mark-paid`); `download` is named as a verb so it stays flagged.

## v0.37.6 - 2026-12-22

### Fixed

- **perf.defaults reads unindexed foreign keys from the migrated database** ([L] Ops). On PostgreSQL with migrations run, it reads pg_constraint and pg_index, so a key a later migration renamed or dropped is no longer reported. Without a migrated PostgreSQL database it still parses the migrations.

## v0.37.5 - 2026-12-22

### Fixed

- **`ui.hand-list` reads a divide-y `dl` of rows** ([L] Bluecone). A description list split into rows by dividers is a list of rows, so it now points to List and ListRow; a stacked `dl` without dividers is still allowed.

## v0.37.4 - 2026-12-22

### Changed

- **`standards:settings` also runs `ui.hand-dl`**, so a hand-rolled description list on a settings page (a divide-y `dl`) shows as behind ([L] Bluecone).

## v0.37.3 - 2026-12-22

### Fixed

- **`standards:settings` checks module settings pages** ([L] Bluecone). It listed them but ran the rules only on the configured frontend roots, so in an app with no `frontendRoots` every module page read up to date. It now also scans the app's page roots.
- **`standards:settings --behind` counts every settings page** in its summary, not only the ones it lists.

## v0.37.2 - 2026-12-21

### Fixed

- **`standards:settings` finds module settings pages** ([L] Bluecone). Besides `pages/.../settings/` folders, it follows each `settings/...` route to its controller and the `Inertia::render('Module::Name/Page')` page it renders, so pages registered as kit settings sections in modules are listed (23 in Bluecone).

## v0.37.1 - 2026-12-21

### Fixed

- **`standards:settings` finds settings pages on Windows.** It read paths with backslashes there, so it matched no settings folder and listed nothing.

## v0.37.0 - 2026-12-21

### Added

- **`standards:settings` lists every settings page and what the settings rules find on it** (Jasper, for [L] Bluecone's settings catch-up). It runs the eight ui.* rules settings pages answer to and groups their findings by page, so an app sees which pages are behind. `--behind` lists only those, and `--json` writes it as JSON. It reports and never fails.

## v0.36.4 - 2026-12-21

### Changed

- **"One form card per settings page" is a judgment call, not a rule** (Jasper). FRM-15 and KIT-SettingsFrame keep the medium-width frame and the rest of the settings frame; how many form cards a page holds is left to review.

## v0.36.3 - 2026-12-21

### Fixed

- **`format-lint` reads only the Vite+ `fmt` block.** `sortTailwindcss` or `htmlWhitespaceSensitivity` set elsewhere in vite.config no longer counts (Copilot on the weekly review).
- **The principles catalog cites Bakery v0.47.0**, the release its settings frame rows describe.

## v0.36.2 - 2026-12-21

### Fixed

- **`ui.connection-card` skips a person's own password form** ([L] Starter · kit). A FormCard with current, new or confirm password fields changes a sign-in, not a saved connection credential, so "Update password" there is no longer a finding. A saved service password (an SMTP password) still is.

## v0.36.1 - 2026-12-21

### Changed

- **FRM-15 and KIT-SettingsFrame no longer depend on kit components.** They describe the settings frame Bakery v0.47.0 generates: one frame with a sidebar that folds to a select on phones, a home page, one form card per page, separate Password and Security pages, a Delete account danger card, server breadcrumbs, and the 390px UI gate on every settings page and modal. Kit apps keep using the kit's frame.

## v0.36.0 - 2026-12-20

Hubvertical prep (scaffold readiness scope S1 to S4, Jasper, Dec 20: "land the full plan first").

### Changed

- **The principles catalog is recompiled against tey/kit v0.163.0, tey/concierge v0.17.0 and Bakery v0.42.1.** The kit export snapshot was still tey/kit v0.16.0's; it now lists the 227 components v0.163.0 exports, with a KIT row for each of the 86 new ones (FormError, ImageChoice, ConnectionCard and others).
- **Package map (PKG-02 to PKG-05).** The SaaS foundation adds spatie/laravel-activitylog, spatie/laravel-backup and spatie/laravel-personal-data-export, and keeps spatie/laravel-multitenancy. heroicons, concurrently and lab404/laravel-impersonate leave the map (Concierge's support sessions replace impersonation).
- **Vite+ is the house formatter and linter (HR-02, PKG-05).** `format-lint` accepts an app that depends on vite-plus when a script runs `vp check`, CI runs it, and the `fmt` block in vite.config sorts Tailwind classes (`sortTailwindcss`, off by default in Oxfmt) without moving htmlWhitespaceSensitivity off css. Apps without vite-plus keep the Prettier and ESLint path unchanged.
- **LNK-01 allows Wayfinder for fixed routes.** Links to a record, or gated by a permission, still come from the server.

### Added

- **SAAS-12: a switch-tenant task never sets the RLS session variable.** Only `SET LOCAL` inside a transaction does, so a pooled connection can't carry one workspace's id into the next request or job.

### Fixed

- **The installed kit's exports are read again.** tey/kit moved its `@kit/ui` barrel to `resources/js/components/Kit/index.ts` in v0.50.4, so the kit mismatch warning, `ui.primitive-pointers` and the weekly kit-snapshot workflow read nothing. They now read the new path, and the old one for older kits.

## v0.35.2 - 2026-12-19

### Fixed

Hubvertical prep, from Bluecone's UPSTREAM.md (scaffold readiness audit item 7):

- **`standards:make crud --module=X` links the module to a routed page.** A new module provider's navigation link opened the bare module prefix (`/job`), which is routed only when a record is named after the module. It now opens the first record's list (`job/jobs`) and stays current anywhere under the prefix (`active: 'job'`).
- **Generated crud tests read rows inside their workspace.** They read stored rows outside any workspace with `withoutGlobalScope('workspace')`, which row-level security always answers empty. Every read now runs in the owning workspace through `TenantBoundary`, in the bulk test too.
- **`standards:make crud --mcp` registers its tools.** The Read, Write and Delete tools were written but never passed to the kit's `Registry::tools()`, so the kit never served them. The record's provider (or its line in the module provider) now registers them.

### Changed

- The `ui-page.activity-feed` leaf cites Storyfeed's Composing Feed Entries guide (rev 26) and its rule 22: one named feed per audience with `only()`, and a person's own feed scoped with `involvingDirectly()` (audit item 9).

## v0.35.1 - 2026-12-15

### Changed

- **`ui.menu-icons` follows kit v0.158.0's verb map** ([L] Starter · kit): Suspend, Reinstate, Make owner and Transfer ownership (and their keys) now resolve to an icon. Dev requirement tey/kit ^0.158.0.

## v0.35.0 - 2026-12-15

### Added

- **Advisory rule `ui.menu-icons`** ([J] Settings consistency via [L] Starter · kit, kit v0.157.0). A PHP Action placed in a menu (`menu: true` or `priority: 'overflow'`) that resolves to no icon is flagged: no `icon`, no `download`, and neither its `key` nor its label's first word is in the kit's verb map. One iconless row makes its menu mix icon and no-icon rows. The `ui-page.action-menu` leaf cites the kit's docs/single-actions.md › Menu rows. Hand-placed DropdownAction rows take their icon at runtime and are not read. Advisory until an app lists it in `Configuration::$optionalRules`.

### Changed

- Dev requirement tey/kit ^0.157.0.

## v0.34.8 - 2026-12-14

### Fixed

- **`standards:install` keeps an app's own `standards-*` skills in boost.json** (weekly review). It dropped every `standards-*` name; it now drops only names whose skill is gone, so an app-owned skill such as `standards-house-notes` keeps its entry.
- Docs: the README lists all six hand-rolled rules (adds `ui.connection-card`), and rule 55's category list reads "webhook (…), platform (…) or person-only".

## v0.34.7 - 2026-12-14

### Changed

- **`destructive-db` accepts and recommends a PHPUnit-only guard** ([L] Ops). `runningUnitTests()` reads only APP_ENV, so `php artisan db:wipe --env=testing` passed it. The rule now accepts `! (app()->runningUnitTests() && class_exists(\PHPUnit\Framework\TestCase::class, false))`, which is true only inside a test run (PHPUnit, Pest and their parallel workers load PHPUnit; artisan never does), and its hint recommends that form. The old guard still passes, so no app breaks. A CI step that runs `migrate:fresh` outside PHPUnit sets `database.allow_destructive`.

## v0.34.6 - 2026-12-14

### Changed

- **`ui.raw-controls` suggests the kit's ImageChoice** ([L] Starter · kit, kit v0.150.0). A raw `<button>` with `aria-pressed` (static or bound) around an `<img>` on a page now points to ImageChoice, the kit's image radiogroup, instead of Button.

## v0.34.5 - 2026-12-13

### Changed

- **`ui.hand-error` suggests the kit's FormError** ([L] Starter · kit, kit v0.142.0). The hint now names the kit's Field (an input's error), FormError (an error that belongs to no input) or an Alert, and a `p` inside a FormError is not flagged.

## v0.34.4 - 2026-12-13

### Fixed

- **`ui.destructive-confirm` reads past escaped quotes** ([L] Bluecone). A single-quoted description such as `'everyone\'s Slack link is removed. This cannot be undone.'` was cut at `\'` and flagged; the description literal now skips backslash escapes.

## v0.34.3 - 2026-12-13

### Fixed

- **`vue.unbound-input` passes a named `InputSelect`** ([J] HC UI sweep via [L] Starter · kit). An `InputSelect` with a `name` (or `:name`) keeps its own value and posts it through its hidden input, so a one-way `:model-value` inside a form no longer counts. InlineDropdown, InputRichText and InputCalendarDate still need v-model or `@update:model-value`.

## v0.34.2 - 2026-12-13

### Fixed

- **Page rules read pages not named `Page.vue`** ([L] Ops). `vm.typed-pages`, `vm.nested-reach`, `vm.page-size` and `ui.one-primary` read only `Page.vue`, so pages named `Index.vue`, `Show.vue` or `Form.vue` were never checked and reported clean. A `.vue` under `pageRoots` now counts as a page when the app's PHP renders it by name (`Inertia::render('X/Index')`, `inertia('X/Index')`, `Route::inertia('/x', 'X/Index')`); components nothing renders still don't count.

## v0.34.1 - 2026-12-11

### Fixed

- **`ui.connection-card` reads a bound submit label** ([L] Bluecone). A `:submit-label` expression such as `username ? 'Replace token' : 'Connect'` is checked string by string, and the credential word may come from the card's fields (`<Field label="Client secret">`), so the bare `'Replace'` label counts too. A card about something else, such as a name, still passes.

## v0.34.0 - 2026-12-11

### Added

- **Advisory rule `ui.connection-card`** (Jasper via [L] Bluecone). A FormCard whose submit says Replace or Update for a saved credential or connection (key, token, secret, password, credential, connection), in a file that renders no ConnectionCard, is flagged: the kit's ConnectionCard is the standard. Advisory until an app lists it in `Configuration::$optionalRules`.

## v0.33.1 - 2026-12-11

### Fixed

- **A Blade surface counts only Blade views** ([L] Hubcommons via [L] Starter · kit). A surface whose hand-rolled signal reads only Blade (kit's `form.blade`) no longer counts Vue `<Button>`, `<Input>`, `<Field>` or `<FormCard>` as adoption, so a Vue-only app no longer shows it adopted.

## v0.33.0 - 2026-12-10

### Added

- **`uses.components` reads Blade views** ([L] Starter · kit). A Blade view under `resources/views` that renders kit's no-JS component (`<x-kit::button>`, the kebab-case name of `uses.components`' `Button`) counts as adoption evidence, as a Vue `<Button>` does. A longer name, such as `<x-kit::button-group>`, doesn't count for Button.

## v0.32.0 - 2026-12-10

### Added

- **Advisory rules `ui.hand-list`, `ui.hand-card`, `ui.hand-dl`, `ui.hand-error` and `ui.raw-controls`** ([L] Hubcommons). They flag hand-rolled versions of kit components in an app's own Vue templates:
  - a `divide-y` list of rows (List and ListRow)
  - a rounded, bordered, padded `bg-card` panel (Card or Surface)
  - a `dl` grid of terms and values (DescriptionList)
  - a `text-destructive` `p` showing `errors.*` outside a Field or Alert
  - a raw `input`, `button`, `select`, `textarea` or `label` in a page (hidden inputs allowed)

  The raw-control rule reads every `pages/` folder, module pages included, so it replaces an app's own test that covered only `resources/js/pages`. Like the polish rules, each is advisory until listed in `Configuration::$optionalRules`. To make one fail on new findings only, baseline it first with `standards:allowlist --baseline --rule=<rule>`, then opt in. Kit-owned files are not scanned. Checked in tests/HandRolledTest.php.
## v0.31.6 - 2026-12-10

### Fixed

- **The reusable Standards workflow runs on Node 24 only.** `actions/upload-artifact` moves from v4.6.2 (Node 20) to v7.0.2, pinned by SHA. Checkout and setup-php were already on Node 24.

## v0.31.5 - 2026-12-09

### Added

- **Rule 55 `uiOnly` category `person-only`** ([L] TalkingFeed; Jasper, Dec 9). A destructive or irreversible step a person must take themselves, behind a deliberate confirmation (such as typing a deck's title to replace it from its source), may stay out of MCP. Give a `reason`. The manifest schema accepts it too.

## v0.31.4 - 2026-12-09

### Fixed

- **`ui plus` accepts Lucide's Plus-family icons** ([L] Hubcommons). An add action may carry CalendarPlus, UserPlus, FolderPlus and the like, as a component or an `icon` name, as well as `Plus`. Another icon, such as `Calendar`, still fails.

## v0.31.3 - 2026-12-09

### Fixed

- **Rule 55 ignores laravel/mcp pulled in by dev tools** ([L] Fleetbox, butter.pub). laravel/mcp counts only when `require` lists it or a non-dev locked package depends on it, so laravel/boost in `require-dev` no longer makes a static site look like an MCP server.

## v0.31.2 - 2026-12-09

### Fixed

- **Rule 55 passes an app with no MCP server and no writes** ([L] Fleetbox, butter.pub). When the app has no capability manifest, doesn't require laravel/mcp, and its route files define no mutating routes, there is nothing to declare. A single POST/PUT/PATCH/DELETE route, or laravel/mcp, still requires the manifest.

## v0.31.1 - 2026-12-08

### Fixed

- **The `operator` rule reads Laravel's `#[Signature]` attribute** ([L] TalkingFeed). A command declared with `#[Signature('… {--apply}')]` instead of a `$signature` property is no longer reported as writing without a dry run.

## v0.31.0 - 2026-12-08

### Added

- **`Configuration::$descriptorDomainFields`** ([L] Bluecone). An app lists `can_*` names that are domain data, not permissions (a locate ticket's `can_dig_from` date), and `descriptors` leaves them out of its boolean can-map match. Every other `can_*` is still flagged. Added last in the constructor, so positional callers keep their order.

## v0.30.5 - 2026-12-08

### Fixed

- **Rule 55 sees an operation a tool reaches through a trait** ([L] TalkingFeed). The operation check also reads the traits the tool class uses (and their traits), found under the app's PSR-4 autoload, so a tool that calls its Action from a shared concern no longer reports "does not reference its operation".

## v0.30.4 - 2026-12-08

### Fixed

- **Rule 55 finds a tool whose manifest symbol names a method** ([L] TalkingFeed). An `entrypoint.symbol` of `Class::method` now resolves to the class, so the operation and ability checks see the tool's `ABILITY` and its Action instead of reporting both missing.

## v0.30.3 - 2026-12-08

### Changed

- **Rule 51 `ciPushToMain` accepts a manual-only full suite** ([S] Fleet, [L] Hubcommons, [L] Bluecone; Jasper's standing rule that full suites run in each thread's own environment). A push-to-main app passes when a workflow runs the full suite on `workflow_dispatch`; a nightly `schedule` is no longer required. The orb's `composer test` result in the push note is the gate.

## v0.30.2 - 2026-12-07

### Fixed

- **`vm.nested-reach` false positives on typed module pages** ([L] Hubcommons). It reads only a ViewModel type's top-level fields as props, not the fields of a nested object type. In the template it reads only `{{ }}` and bound attributes, so prose such as "your note. To" no longer counts. A name bound by `v-for` or a slot shadows a prop of the same name.

## v0.30.1 - 2026-12-07

### Fixed

- **Frontend rules skip type files the TypeScript transformer writes** ([L] Bluecone). Any `*.generated.d.ts`, and the `output_file` that `config/typescript-transformer.php` names (`resource_path(...)` or a path relative to the app), are left out of the app-code frontend rules. They restate PHP shapes the PHP-side rules already read, so `descriptors` flagged wire fields such as `can_dig_from` as a "boolean can-map".

## v0.30.0 - 2026-12-07

### Added

- **Advisory rule `tenant.workspace-model`** ([L] Bluecone, from the Dec 7 conformance audit): in an app on tey/kit, a model whose table has `workspace_id` in a migration uses `BelongsToWorkspace` (or another scoping trait or a tenant global scope). It reads `database/migrations` and modules' own `Database/Migrations`, skips pivots, and accepts allowlist entries for models read across workspaces on purpose. Checked on the `data-actions.domain-model` leaf. Advisory: it reports and never fails a run; making it enforced is a separate call. `tenant-aware` and `tenant.scoped-exists` still read only `database/migrations`, so their findings don't change.

## v0.29.4 - 2026-12-07

### Fixed

- **`standards:install` drops the `standards-*` skill names from boost.json** ([L] Bluecone). v0.29.0 removed the generated skills but left their names in boost.json's `skills` list. Other skill names stay.

## v0.29.3 - 2026-12-07

### Fixed

From the Dec 7 weekly review:

- **`Configuration::$ciPushToMain` moves to the end of the constructor**, so code that builds `Configuration` positionally keeps its argument order (v0.26.0 inserted it mid-list).
- **Rule 55 reads the tool class the manifest's `entrypoint.symbol` names**, not the first class in the file.
- **Rule 51's push-to-main option needs `schedule` and `workflow_dispatch` in the same workflow.**
- **`rls.ci-role` sees `'rls' => ['enabled' => true]`** in config/kit.php, not only the `KIT_RLS` env lookup.
- **`ui.module-settings-layout` names the module** (`Billing::settings/…`), not `resources`.

## v0.29.2 - 2026-12-07

### Fixed

- **`tenant.queued-declared` is quiet without spatie/laravel-multitenancy** ([L] Ops). A tey/kit app with no multitenancy package has no TenantAware or NotTenantAware to implement, so the rule no longer fires there.
- **`standards:check` reports warn-only rules as advisories**, not violations, matching the Pest suite (which skips them).

## v0.29.1 - 2026-12-07

### Fixed

- **`data-actions.comments` no longer names private packages** in the text `standards:install` writes into AGENTS.md, which tripped app privacy checks (starter#227).

## v0.29.0 - 2026-12-07

### Changed

- **Agent docs pruned** (Jasper, via the agent docs audit). The Boost guideline shipped into every app's AGENTS.md shrinks to the essentials (pattern lookup before building, `standards:check --changed` before push, preflight before migrate), and restated or stale generated prose is dropped.
- **Apps drop their generated `standards-*` skills on their next `php artisan standards:install`.** Commit the removal.
- **`standards:pattern --recipe` now prints the kit and related lines**, so the recipe output carries what the dropped skills used to restate.

## v0.28.2 - 2026-12-07

### Fixed

- **`queue.job-tries` no longer fails a job whose `$tries` differs from the worker's `--tries`** ([L] Bluecone). Laravel's worker uses the job's own value first (`$job->maxTries() ?? --tries`), so a higher `$tries` is honoured. The check now passes and lists the jobs that set their own tries, so the kit's setup row stops warning on production dashboards.

## v0.28.1 - 2026-12-07 (also tagged v0.27.1)

### Fixed

- **`standards:check` applies allowlist counts** ([L] Hubcommons). Before, only the Pest suite's ratchet failed a repeat past an entry's `count`; `standards:check` (the fast check on push-to-main apps) still reported 0 findings. Each identical finding past the count is now a violation there too.
- **`--baseline` writes `'count' => 1`** for a finding that appears once, so a new baseline never allows unlimited repeats. Existing entries without a count still allow any number.

## v0.28.0 - 2026-12-07

### Added

- **Pattern leaf `data-actions.comments`**, pointing at the Bakery's private `mod:bakery/comments {Name}` recipe (butter/bakery v0.22.0): comments on any workspace record with replies, kit Media attachments, the kit's CommentThread, a feed story and MCP parity tools. Reached from the model question.

## v0.27.0 - 2026-12-07

### Added

- **Allowlist entries can carry a `count`** ([L] Hubcommons). Entries match by rule, file and message, so one entry used to cover any number of identical findings in its file. An entry with `'count' => N` now allows at most N; one more fails the gate as a violation. `standards:allowlist --baseline` writes the count when a file has the same finding more than once. Entries without a count behave as before; re-run the baseline (after deleting those entries) to add counts to existing ones.

## v0.26.1 - 2026-12-07

### Fixed

- **Rule 51 reads `cancel-in-progress` expressions** ([L] Bluecone). Before, only a literal `true` was flagged, so `${{ github.event_name != 'schedule' }}`, which cancels main pushes, passed. An expression now passes only when every `||` branch is narrowed to pull requests or to a ref other than a default branch. Every fleet app's current workflows still pass.

## v0.26.0 - 2026-12-07

### Added

- **Rule 51 option for push-to-main apps** (Jasper, Dec 7 CI diet). With `preflight.ci.push_to_main` / `Configuration::ciPushToMain`, a main push may cancel an older one (`cancel-in-progress: true`) when the concurrency group includes `github.ref` and `github.event_name`, so the newest SHA is always checked and a push never cancels a nightly, dispatched or pull-request run. The repo must run the full suite on `schedule`; otherwise rule 51 reports `push-to-main`. Deploys key off the newest green check. Apps with a dated rule-51 exception for this can drop it.

## v0.25.1 - 2026-12-07

### Fixed

- **`ui.page-title-dup` catches bound titles.** A `SectionHeader` or `PageSection` whose `:title` is the same expression as its Page's `:title` (whitespace aside) is now flagged; before, only literal `title` attributes were compared.

## v0.25.0 - 2026-12-06

### Added

- **Breadcrumb label convention** (Jasper, Dec 6) in `ui-page.page-tabs`: R1 index label, R2 record crumb (`#100441 Rose Apothecary bathroom`, `Request #100123`, `Rose Apothecary`, `Rule`, with fallbacks; a one-per-parent child shows only its type, people and companies no number), R3 children under their parent, R4 `New {type}`, R5 plain `Edit`, R6 settings trail, R7 labels sent in full for the kit's middle truncation.
- **Advisory rule `ui.breadcrumb-labels`**: flags `Create`/`Add` on a `.create` crumb, `Edit {thing}` on an `.edit` crumb, and server-side cutting (`Str::limit`, `->limit(`, `substr`) in a `WorkspaceRoutes::page()` or `PersonalPages::page()` title. Never fails until an app opts in.

### Known issue

- Under Pest 5.4.0 (released Dec 6), `standards:check` reports two `preset laravel` findings the Pest suite does not, so the parity guarantee breaks. CI holds Pest 5 below 5.4 until it's fixed.

## v0.24.0 - 2026-12-06

### Added

- **`inertia.pure` category `offline-sync`** ([L] TalkingFeed, on Jasper's call Dec 6): a client that mirrors server data into local storage (IndexedDB) so a screen keeps working offline, syncing by token in the background. It cannot be a prop because it must outlive the page and the network.

## v0.23.0 - 2026-12-06

### Added

- **Advisory rules `ui.destructive-confirm`, `ui.action-label-length` and `ui.dismiss-placement`** ([L] Bluecone, from Jasper's Dec 6 ask to keep UX choices as rules). A destructive Action's confirm must say whether it can be undone; an Action label over 24 characters or 4 words is flagged so it fits one line at 390 px; an Alert or Banner puts its dismiss directly before its primary action, in one group. Reported by `standards:check`; never fail until an app opts in through `optionalRules`.

## v0.22.0 - 2026-12-03

### Added

- **Pattern leaf `access-tenancy.shared-device`** (draft; HC Lane H). A shared device such as a kitchen tablet is paired once to a workspace and runs with no login. Its cookie lifetime is a workspace setting, up to 400 days, instead of device-pairing's 12 hours. In exchange, instant revoke, a per-request permission re-check against whoever paired it, and last-seen on the device list are required. Reached from the hardening question. Guidance only; no check enforces it.

## v0.21.2 - 2026-12-03

### Fixed

- **`perf.defaults` reads renames done in a loop** ([L] InvoiceButter). The kit's `unprefix_and_protect_tags_tables` migration renames from a `RENAMES` map with `Schema::rename($from, $to)`; a `foreach` over a literal map (a class constant or an inline array) whose body calls `Schema::rename($from, $to)` with the loop's key and value now counts that map's `'old' => 'new'` pairs as renames; other maps in the file are not. v0.21.1 only read literal `Schema::rename('a', 'b')` calls.

## v0.21.1 - 2026-12-03

### Added

- **Advisory rule `rls.runtime-grants`** ([L] HubCommons, Dec 2: a runtime role was never granted 18 tables created after it was set up). An app whose `config/database.php` serves as a separate runtime role needs tey/kit 0.75.0 or later (which grants after every migrate), or a migration that grants all tables and sequences and sets `ALTER DEFAULT PRIVILEGES` for both. Static.

### Fixed

- **`perf.defaults` follows `Schema::rename`** ([L] InvoiceButter). A foreign key created on a table a later migration renames (the kit's `kit_tags` → `tags`, `kit_taggables` → `taggables`, `kit_flag_dismissals` → `flag_dismissals`) now counts an index declared on either name, and an unindexed one is reported under the new name.

## v0.21.0 - 2026-12-02

### Changed

- **Breaking for apps: rule 55 requires an MCP tool for every mutating route, and `uiOnly` takes only a named category** (ruling, Dec 2: agents act as the signed-in user, under the user's own abilities and policies, so keeping a write out of MCP is not the developer's choice). `uiOnly` used to accept any free-text reason, so an app could keep most of its writes out of MCP and stay green. It now accepts only `credential`, `public-visitor`, `auth`, `webhook` or `platform` (README, "MCP capability declarations"), with an optional `reason` note; any other value is a finding naming the capability and the allowed list. A known gap is recorded as `{"id", "status": "missing", "routes"}` and is reported as a finding of its own, with the app's count of write capabilities without a tool in its hint. A route with no entry still fails. The shipped capability schema matches. `standards:make` now declares the routes it generates in a `status: "missing"` entry (a webhook unit's in a `"uiOnly": "webhook"` one) instead of a free-text `uiOnly` placeholder, so a scaffold without `--mcp` leaves a recorded rule 55 gap.

### Added

- **Rule 55 checks the operation behind a tool.** A tool capability may name its `operation` (the class both the controller and the tool call, which authorises the principal) and its `ability` (the tool's `ABILITY` or `#[Capability]`, which the kit's `GatedByCapability` hides it by). When present, rule 55 checks statically that the operation has a source file, that the tool and each listed route's controller method reference it, and that the tool declares the ability. Tool capabilities without them are advisory findings, counted in the hint, and never fail yet.

### Migration

- Replace each `uiOnly` reason: with one of the five categories when it truly is one, with the capability's MCP tool, or with `"status": "missing"` (dropping `uiOnly`) for a write that needs a tool not yet built (member-portal routes included, until a member MCP exists). Generated `uiOnly` placeholders (`generated: confirm or map to an MCP tool`) become `"status": "missing"`, or `"uiOnly": "webhook"` for a generated webhook.
- To keep CI green while the gaps are tracked, baseline them: `php artisan standards:allowlist --baseline --rule=55 --expires=<Y-m-d>`. Each shipped tool makes its entry stale, which fails until removed.
- Apps that vendor `docs/schemas/mcp-capabilities.schema.json` should take the new copy.

## v0.20.0 - 2026-12-02

### Added

- **`styling.pure-tailwind` can be scoped by folder** (ops port, Dec 2). New `Configuration::$styleExemptRoots` lists project-relative folders (globs allowed) whose templates may use inline styles. It defaults to the `pdf`, `pdfs`, `mail`, `mails`, `email` and `emails` folders under `resources/views`, because mPDF and email renderers need inline styles. Apps can add their own, such as `resources/views/filament`, instead of allowlisting file by file. The rule stays enforced; only the scanned folders change, so an allowlist entry for a file in those folders now reads as stale and fails the gate: delete those entries when you upgrade.

## v0.19.1 - 2026-12-02

### Changed

- **`rls.ci-role`'s hint no longer suggests a CI-only fix.** In apps that share the starter's test harness, the harness must migrate and wipe each worker database as the owner, grant the runtime role per worker database, and keep `DB_RUNTIME_*` on it (starter#221).

## v0.19.0 - 2026-12-02

### Added

- **Advisory rule `rls.ci-role`** ([L] Bluecone, Dec 2): in an app with row-level security, flags CI jobs and test bootstraps that connect as the postgres service's superuser or a BYPASSRLS role, which skips every policy. Reported by `standards:check`; never fails until an app opts in.

## v0.18.1 - 2026-12-02

### Changed

- `ui.action-group` accepts a native element with `role="group"` and an accessible name (`aria-label` or `aria-labelledby`, static or bound) as an action group, so an app-owned card that may not import the kit, such as Bakery's item card, can group its favourite and add buttons in plain markup. An unnamed `role="group"` is still flagged.

## v0.18.0 - 2026-12-01

### Added

- **Advisory rule `nightwatch.schedule-sampling`** (Jasper, Dec 1): a task scheduled every minute or more often, in an app with laravel/nightwatch, without per-task Nightwatch sampling (`->tap(Sample::rate(…))`, `Sample::never()`) or `Nightwatch::ignore()`/`dontSample()`/`sample()` for that task. Reported by `standards:check`; never fails until an app opts in. Sampling defaults are unchanged.

## v0.17.0 - 2026-12-01

Advisory UI polish checks

### Added

- **Advisory Refactoring UI polish rules** (`Checks\UiPolish`), reported by `standards:check` and never failing until an app lists them in `Configuration::$optionalRules`:
  - `ui.one-primary` (RUI H8): a `Page.vue` with more than one filled `Button` (no `variant`, or `primary`) in the same state. Buttons in a dialog, sheet, menu, form or empty state, and in different branches of a `v-if`/`v-else` chain, count apart.
  - `ui.row-name-link`: a row action labelled exactly "Open", as a PHP `new Action('Open', …)` / `Action::make('Open')` or a link or button in a table cell or a row component's slot. The record's name is the link instead.
  - `ui.quiet-links` (RUI T6): an `a`, `Link` or `ModalLink` not styled as a button (no `variant`, `as="button"` or `bg-*`) with `text-primary`.
  - `ui.server-labels`: a server `Action` descriptor with a literal label: Add/New/Create with an explicit `icon` other than `plus` (the kit adds plus only when no icon is set), or Submit, OK or Save changes (FRM-13).
  - `ui.module-settings-layout`: module settings pages (`app/Modules/<Module>/resources/js/pages/settings/`) beside a `pages/*/Settings/Layout.vue`, while no frontend script reads both `::` and `settings/`, so the layout callback cannot put `<Module>::settings/…` pages in the settings frame.

## v0.16.1 - 2026-12-01

### Fixed

- **The reusable `standards.yml` and `first-pass.yml` workflows point apt at the Azure mirror before setup-php** on Linux runners. Ubicloud's ubuntu24 image (20261123.1) points apt at archive.ubuntu.com, which its runners can't reach, so setup-php hung at `apt-get update`.

(Also tagged as v0.15.1 by mistake, after v0.16.0 was out; use v0.16.1.)

## v0.16.0 - 2026-12-01

### Changed

- Pattern recipes point at Bakery's renamed ids: `recipe_make` is `mod:bakery/<recipe>` (was `mod:butter/<recipe>`). Apps pick this up on their next standards update; generated code is unchanged.

## v0.15.0 - 2026-11-30

### Added

- **Advisory rule `vue.unbound-input`**: a kit `InputSelect`, `InlineDropdown`, `InputRichText` or `InputCalendarDate` with neither `v-model` nor `@update:model-value` is a finding (hubcommons#114). Reported by `standards:check`; never fails until an app opts in.

## v0.14.4 - 2026-11-29

### Fixed

- **Preflight `queue.config` no longer treats a missing `--tries` as 1.** Without `--tries`, Laravel's worker uses each job's own `$tries`, so `queue.job-tries` only compares a job's `$tries` with an explicit `--tries`. `queueReport()` reports the worker's `tries` as null when it is omitted (talkingfeed#409).

## v0.14.3 - 2026-11-29

### Fixed

- **Preflight `ci.triggers` no longer asks a reusable-workflow call for `timeout-minutes`.** GitHub rejects that key on a `uses:` job; the called workflow sets its own timeout (talkingfeed#409).
- **Preflight `perf.defaults` reads foreign-key indexes across the whole schema.** An index declared in a later migration (`Schema::table(...)->index([...])`) now covers a foreign key created in an earlier one; before, each migration file was read alone (talkingfeed#409).

## v0.14.2 - 2026-11-29

### Changed

- **The scheduler heartbeat is off by default** (Jasper, Nov 29). tey/standards no longer schedules its every-minute `tey-standards:schedule-heartbeat` task unless the app sets `PREFLIGHT_SCHEDULE_HEARTBEAT=true`, so an app with no every-minute task of its own can sleep (scale to zero on Laravel Cloud). Without it, `schedule.running` passes with a note that it did not check the scheduler.

## v0.14.1 - 2026-11-27

### Changed

- **Boost skill `deploying-to-forge`: a second allowed exception, one nginx line** (Jasper, Nov 27): `location ^~ /build/ { add_header Cache-Control "public, max-age=31536000, immutable"; try_files $uri =404; }` in the site's server block, above `location / {`. Safe because Vite's assets are content-hashed. The copy lives at `.forge/nginx-build-cache.conf`, and it is re-applied whenever Forge regenerates the config.

## v0.14.0 - 2026-11-27

### Added

- **`StarterCheck::queue($config, $base)->queueReport()`**: queue.config's checks as structured data (worker command, retry_after or Cloud visibility timeout against `--timeout`, Cloud tier, job timeouts and tries, sync in production, failed-job pruning), each `{id, status, message}` with a stable id, so the kit's Setup page can show them without its own copy of the logic. The preflight check is built on it and reports the same findings.

## v0.13.2 - 2026-11-27

### Fixed

- **Preflight `perf.defaults` reads Nightwatch's real key**, `nightwatch.filtering.ignore_cache_events` (the resolved config, so a config default of `true` passes). v0.13.0 read `nightwatch.ignore_cache_events`, which Nightwatch's config doesn't have, so it failed every app.

## v0.13.1 - 2026-11-27

### Changed

- **Preflight `perf.defaults`: `Model::preventLazyLoading(! isProduction())` is enough.** `shouldBeStrict()` is optional (it breaks unset columns on freshly created models), and the fix text now names `preventLazyLoading`.

## v0.13.0 - 2026-11-27

### Added

- **Preflight `queue.config`, `perf.defaults` and `telescope.config`** for the turn-key starter (Jasper, Nov 27), advisory level, for apps that require tey/kit. Each fails closed and names its fix; README lists what each fails on.
  - `queue.config`: the worker's `--timeout` against retry_after or the Cloud visibility timeout, above 85 on a Cloud Flex queue, job `$timeout`/`$tries` above the worker's, `queue:prune-failed` scheduled, and a warning for sync in production with queued jobs. Reference values from starter#181.
  - `perf.defaults`: strict models outside production, no database cache in production (a warning on the iterating profile), Nightwatch's cache filters, indexed foreign keys, and a warning for pages over 45 queries in kit:query-report.
  - `telescope.config`: installed, gated by operator role or permission with no hard-coded emails, the rule 72 filter, a daily `telescope:prune`, and the `telescope_*` tables in `kit.tenancy.rls.except` when RLS is on.

## v0.12.18 - 2026-11-26

### Changed

- **Boost skill `deploying-to-forge`: no per-deploy PHP-FPM reload** (Jasper, Nov 26; replaces the v0.12.16 and v0.12.17 additions). The deploy-script reload exception and the `process_control_timeout` hand-edit are gone; the script is Forge's default with nothing added. To clear old releases from OPcache, schedule one nightly `sudo -S service php<version>-fpm reload` in Forge's Scheduler, a Forge setting. `migrate --database=` is the only script exception left.

## v0.12.17 - 2026-11-25

### Changed

- **Boost skill `deploying-to-forge`: what checking `process_control_timeout` means** (Jasper, Nov 25). Set `process_control_timeout = 60s` by hand in `/etc/php/<version>/fpm/php-fpm.conf` (Forge has no setting for it), record it in the app's `.forge` notes next to `.forge/deploy.sh`, and re-apply it after a PHP upgrade or reinstall. That one server line is approved with the reload exception; anything else still needs Jasper's go per line.

## v0.12.16 - 2026-11-25

### Changed

- **Boost skill `deploying-to-forge`: a PHP-FPM reload is the second allowed exception** (Jasper, Nov 25). The script's last line may be a plain `sudo -S service $FORGE_PHP_FPM reload`, as Envoyer does, with no `flock` or `/tmp` lock file, once PHP-FPM's `process_control_timeout` is confirmed set so a reload lets running requests finish. The `migrate --database=` exception stays; anything else still needs Jasper's go per line.

## v0.12.15 - 2026-11-25

### Changed

- **Boost skill `deploying-to-forge`: the site user** (house rules rev 30). New Forge sites run under the single `forge` user with no website isolation, unless Jasper says otherwise for that site. An existing site moves to `forge` only by a clean recreate under a per-site plan he approves (house rules rev 31): a new site under `forge`, the database left intact, and the old site stopped, not deleted, until he says so. Never an in-place user change.

## v0.12.14 - 2026-11-25

### Changed

- **Boost skill `deploying-to-forge`: the minimal deploy script** (Jasper, Nov 25). Forge's default zero-downtime script with nothing added: no smoke-test command, PHP-FPM reload or `NODE_OPTIONS`. Health checks (`/up`) and shared paths are Forge settings, not script lines. The one allowed exception is `migrate --database=<connection>` when the app's database user can't run migrations, with the evidence written in the PR and next to the line in `.forge/deploy.sh`.

## v0.12.13 - 2026-11-25

### Added

- **Boost skill `deploying-to-forge`** (`resources/boost/skills/`, picked up by `boost:install` / `boost:update`): Forge's standard setup only (the default zero-downtime deploy script and Forge's own settings); no extra deploy-script lines or server tweaks (nginx, PHP-FPM/OPcache, cron, supervisor) without Jasper's go for that specific line (house rules rev 28). A copy of the deploy script lives in the repo at `.forge/deploy.sh`.

## v0.12.12 - 2026-11-23

### Added

- **Preflight `kit.css` (advisory).** An app that requires tey/kit must import `kit.css` from `resources/css/app.css` (directly or through a local import); the plain and `layer(theme)` forms both count. Without it the kit's elevation, field and shell tokens are missing (storyfeed/website#73). Warn-only.

## v0.12.11 - 2026-11-23

### Changed

- **Leaf `ui-page.activity-feed` names no private package.** Its description, and so the skill and AGENTS.md patterns row `standards:install` writes, now says "the activity-stream service's own events" instead of naming the package and its events, so an app's privacy check passes. The check is renamed `events.feed-side-effect` (was `events.storyfeed-side-effect`); it still warns only, and finds the same code. An app that listed the old id in `Configuration::optionalRules` should use the new one.

## v0.12.10 - 2026-11-23

### Changed

- **Leaf `ui-page.page-tabs` names the kit's opt-in.** Pills mean a nested level, or a top-level module that opts in with `Registry::moduleVariant('<module>', 'secondary')`; its own row is then pills on every page, the dashboard included. Without it, a top-level module's row is underline tabs (Jasper, option B; tey/kit v0.49.3, as its docs/shell.md says).

## v0.12.9 - 2026-11-23

### Fixed

- **Preflight `media.disk` flags a copied media disk again.** Any `s3`-driver media disk that isn't scoped warns, whatever its base is called (`[...$s3, 'root' => 'media']`, `[...$bucket, …]`): the copy is taken when config loads, before Laravel Cloud adds the attached bucket's disk, so on Cloud it has a null bucket. The hint is to scope over `env('MEDIA_DISK')`. v0.12.8 had dropped this.

## v0.12.8 - 2026-11-23

### Fixed

- **Preflight `media.disk` (advisory) no longer assumes `s3`.** Laravel Cloud gives an attached bucket as a disk under the name chosen when attaching it (LARAVEL_CLOUD_DISK_CONFIG), not as `s3`. The check passes a prefixed scoped disk over any base, recommends `['driver' => 'scoped', 'disk' => env('MEDIA_DISK'), 'prefix' => 'media']`, and warns on a scoped disk over a hard-coded `s3`. v0.12.7's "Cloud injects into s3" warning and hint are gone. The path-prefixing and whole-bucket checks stay.

## v0.12.7 - 2026-11-23

### Changed

- **Preflight `media.disk` (advisory) expects a scoped disk over s3.** Laravel Cloud injects an attached bucket into the `s3` disk only, so a `media` disk copied from s3 with a `root` has a null bucket in production. It now passes `['driver' => 'scoped', 'disk' => 's3', 'prefix' => 'media']`, warns on an `s3`-driver media disk other than `s3`, warns on a scoped disk without league/flysystem-path-prefixing required, and still warns on the whole bucket. The leaf `data-actions.media-disk` says the same.

## v0.12.6 - 2026-11-23

### Changed

- **Leaf `ui-page.page-tabs`: a top-level module may opt into pills.** Pills are a nested module's row, or a top-level module whose modulePage sets variant `'secondary'` (Jasper, Nov 23). The kit adds that variant in a 0.49.x release that isn't tagged yet; the leaf will name the version once it is.

## v0.12.5 - 2026-11-22

### Added

- **Preflight `media.disk` (advisory): Media Library writes to a rooted media disk, not the whole bucket.** When the app requires spatie/laravel-medialibrary, it warns when `media-library.disk_name` resolves to an `s3` disk with no `root` (or an unprefixed `scoped` disk over one). The fix is a `media` disk on the same bucket with root `media`, set as `disk_name`, following the recipe "Media in the app's one bucket". It never blocks a deploy; enforcing it is a separate decision (Jasper, Nov 22).
- **Leaf `data-actions.media-disk` (draft)**, which `standards:install` writes only into apps that require spatie/laravel-medialibrary.

## v0.12.4 - 2026-11-22

### Added

- **Rule `events.storyfeed-side-effect` (warn only): Storyfeed is a side effect, not the source.** App code that listens to `Storyfeed\Events\ActivityPublished`, `ActivityDeleted` or `BatchClosed` is reported, and so is an inline Storyfeed publish (`Storyfeed::publish()`, `record()`, or an `activity()` chain ending in `publish()`) in an `Actions/` file, except in console commands, seeders and migrations: a parameter typed with it, `ActivityPublished::class` passed to `listen(...)`, or a key in a subscriber or `$listen` map. Dispatching it is not. A listener that only shapes the feed carries `@feed-presentation <reason>` on its class. Business work follows a domain event, and Storyfeed is one subscriber of it (Jasper, Nov 22). Advisory: it never fails a run. It becomes enforced once Hubcommons' conversion reports zero findings. The wording matches Storyfeed's guidance (its README's "Storyfeed is a side effect" and doctor check `listeners.business`, storyfeed v0.30.5). Leaf `ui-page.activity-feed` runs it.

## v0.12.3 - 2026-11-22

### Fixed

- **`standards:install` leaves out a leaf built on a package the app doesn't require.** A leaf can list `requires` (composer packages). Its AGENTS.md row and skills are written only into an app that requires them all, and a skill an earlier install generated is removed. `ui-page.modal-run` requires `tey/docket`, so apps without Docket no longer get its skill or row (a starter privacy check flagged them).

## v0.12.2 - 2026-11-22

### Changed

- **Three leaves name a Bakery scaffold (butter/bakery v0.7.0).** `settings.form` shows `php artisan mod:butter/settings-page {Name}`, `ui-page.show` shows `mod:butter/detail-page {Name}`, and `settings.workspace` shows `mod:butter/connection-settings {Name}`. Each sits beside the leaf's existing `standards:make` command, as `data-actions.document` shows `mod:butter/pdf-reports`. There's no connection-settings leaf, so `settings.workspace`, a workspace's settings section, is the nearest. Each recipe is pure Tailwind for `--frontend=inertia-vue` or `inertia-react`.

## v0.12.1 - 2026-11-22

### Changed

- **Leaf `ui-page.back-strip`: when a page breaks out.** A page breaks out when it replaces its parent's layout, and keeps its trail when it renders inside it (a tab, a settings section, a record panel). The banded strip skips the module's own crumbs: a module's tab page goes back to the landing above it, and a record goes back to its tab. With `kit.breakout => 'with-trail'` (tey/kit 0.45.0+), the whole trail sits on top and the strip below it, so a deeply nested page can jump to any ancestor (Jasper, Nov 22).
- **Leaf `ui-page.page-tabs`: nested navigation levels.** Tabs, then pills for a nested module's row (`PageTabs variant="secondary"`, never a third row or a filter), then a sidebar for a module whose pages carry a `group`, then a hub landing, then a breakout. On phones each level is a select. This matches tey/kit 0.46.0 (Jasper, Nov 22).

## v0.12.0 - 2026-11-22

### Added

- **Rule `packages.first-party` (enforced): use a Laravel first-party package where one does the job.** It flags a required package that Cashier, Socialite, Wayfinder, laravel/ai, Reverb, Sanctum or Passport, or Pennant replaces. stripe/stripe-php counts only without Cashier. It also flags a hand-written GitHub or Google OAuth token exchange in the source roots. Exceptions come from a short approved list in tey/standards, each with its reason; today that's `stripe-connect`. An app cites one per package in the new `Configuration::$firstPartyExceptions`. Leaf `integrations.billing` runs it.

### Upgrading

- On the bump, apps on Stripe Connect cite the exception: Hubcommons `['stripe/stripe-php' => 'stripe-connect']`, invoicebutter `['spatie/laravel-stripe-webhooks' => 'stripe-connect']`. An app with a known gap allowlists the finding with an `expires` date and its issue in the reason (`standards:check` prints the exact target and check).

## v0.11.111 - 2026-11-18

### Added

- **Leaf `ui-page.select-choice` (draft): choosing InputSelect or a plain Select.** A judgement leaf, with no check: InputSelect is the default, and a plain Select fits only a short fixed list the code owns that always holds a value. The leaf gives the four build-time questions (list from data or can grow, needs search, optional or clearable, a labelled empty choice). The new branch `ui-page.form-kind`, under "Creates or edits a record", leads to it and to `ui-page.form`. Matches tey/kit docs/form-fields.md, "Choosing a select".

## v0.11.110 - 2026-11-18

### Added

- **Rule `media.image-scoped` (warn only): custom image transformations and drivers are registered in a resolving callback.** Laravel binds `image` scoped, so a queue worker builds a new ImageManager for every job. `Image::transformUsing()` or `Image::extend()` called once in `boot()` works on the first job only. Such calls are reported on the facade, and in service providers on `app('image')` and the container's `image`, unless they sit in `callAfterResolving`, `afterResolving` or `resolving`. Leaf `data-actions.media-library` runs it.

## v0.11.109 - 2026-11-18

### Fixed

- **`ui.row-actions-declared` reads Action keys across the class.** A `primary` whose Action is built in a helper method of the same class (a private `actions($row)`) is no longer reported as matching no key. This happened when the table method also held a bulk Action with its own key. `priority: 'primary'` still counts only in the table's own method.

## v0.11.108 - 2026-11-18

### Added

- **Rule `ui.row-actions-declared` (warn only): a table's row actions declare their shape.** A method building a `TableQuery` whose rows carry actions, with no `->rowActions(primary:)` or `->rowActions(variant:)`, no Action with `priority: 'primary'` and no `:row-actions` on its page's DataTable, is reported: RowActions then infers each row's shape, so one column can mix them. A literal `primary` that matches no literal Action `key:` in the method is reported as well. Leaf `ui-page.data-table` runs it.

### Upgrading

- On every table with row actions, name the primary action, `->rowActions(primary: '<action key>')`, and give that Action the same `key:`. When no action is primary, use `->rowActions(variant: 'menu')`. The rule only warns. Not covered: Workbench and ScrollList row menus, and rows or actions built in another class.

## v0.11.107 - 2026-11-18

### Added

- **Rule `flags.via-api` (warn only): flags go through kit's HasFlags.** In an app requiring tey/kit, spatie/laravel-tags' writers (`attachTag`, `attachTags`, `detachTag`, `detachTags`, `syncTagsWithType`, `findOrCreate`) called with the type `flag` are reported. Use `flag()` and `unflag()`, which keep the reason and link and respect a dismissal.
- **Rule `ui.tag-list` (warn only): a record's flags and tags show through kit's TagList.** A kit `<Badge>` repeated with `v-for` (directly, or as the first child of a repeated element) in an app .vue file is reported.
- **Leaf `ui-page.flags-tags`** (Flags and tags on records, for tey/kit 0.39+) runs both rules.

## v0.11.106 - 2026-11-18

### Added

- **Rule `tenant.queued-declared` (warn only): every queued class says whether it runs in its workspace.** In an app with tenancy, a `ShouldQueue` job, notification, mailable or listener in the source roots implements spatie's `TenantAware` or `NotTenantAware` (itself or through a parent in the source), or `config/multitenancy.php` lists it in `tenant_aware_jobs` or `not_tenant_aware_jobs`. An undeclared class follows `queues_are_tenant_aware_by_default`, which tey/kit turns off from v0.38.0, so the choice is made when the class is written. The background-job leaf (`background.job`) runs it. `standards:make job` already writes `TenantAware`, or `NotTenantAware` with `--landlord`.

### Changed

- **`tenant-aware` reads tey/kit's default.** When the app's `config/multitenancy.php` doesn't set `queues_are_tenant_aware_by_default`, the rule takes tey/kit's version from `composer.lock`: v0.38.0 or later means off, so a job that touches tenant-scoped models without `TenantAware` is reported. Otherwise spatie's default (on) still applies.

## v0.11.105 - 2026-11-16

### Fixed

- **`standards:adoption`: a file-name hit yields when the file imports one of the surface's `uses.files`.** A layout wrapper such as `resources/js/layouts/AppLayout.vue` that renders the kit's own `pages/Workspace/Layout.vue` (through `@/` or a relative path, with or without the extension) and only fills its slots read as a hand-rolled `shell.workspace`. The import is now the adoption evidence. Wrappers of `pages/Workspace/Settings/Layout.vue` for `settings.frame` are covered the same way.

## v0.11.104 - 2026-11-15

### Fixed

- **`inertia.pure` no longer flags the app's own `Negotiated` class.** The check already reports every use of `Negotiated` that has no marker, so flagging the class that declares it, a file named `Negotiated.php` with `class Negotiated` in it, said nothing new. That file is no longer scanned, and each caller is still judged by its own `// inertia.pure: <category> <reason>` marker. A file of any other name, or a `Negotiated.php` with no `Negotiated` class in it, is scanned as before. An allowlist entry for the negotiator goes stale; remove it.

## v0.11.103 - 2026-11-15

### Fixed

- **Kit-owned detection finds every page tey/kit scaffolds, after any re-pin.** Kit 0.18+ writes no `.mod-maintenance` records, and only `resources/css/kit.css` was compared with its stub, so a kit page under `resources/js/pages/` was kit-owned only while it still equalled a record left from kit 0.17. When kit 0.22.1 changed the `Auth/ForgotPassword` page, the re-scaffolded copy no longer matched that record, and `ui back-strip` flagged its "Back to sign in" link. A file is now kit-owned while its bytes equal its stub in the installed package, found where kit's own `feature.json` maps it (`vendor/tey/kit/resources/features/<feature>/feature.json` `files`: `resources/js/pages/Auth/ForgotPassword/Page.vue` => `pages/Auth/ForgotPassword/Page.vue.stub`). CRLF versus LF is ignored, as before; an edited copy is the app's code and is checked. This applies to every rule that skips kit-owned files, `ui.action-group` among them: the kit's unedited Login, TwoFactor, VerifyEmail and Invitation pages are no longer scanned.
- **`ui back-strip` leaves back links in guest and auth cards alone.** A guest or auth card has no breakout strip, so a link such as "Back to sign in" there is not flagged: a page under `pages/Auth/` or `pages/Guest/` (where the host's layout callback puts kit's GuestShell), and a file whose template renders, or whose `layout:` option names, a guest or auth layout or card by name (`GuestShell`, `GuestLayout`, `AuthLayout`, `AuthBase`, `AuthCard`, `AuthCardLayout`, `AuthSimpleLayout`, `AuthSplitLayout`, `AuthenticationCard`, or a kebab-case tag such as `<authentication-card>`). The tag must be an element of the template: one spelled inside an attribute value (`data-example="<GuestLayout>"`), a mustache or a comment does not count, and neither does the signed-in `AuthenticatedLayout`. A `layout:` spelled inside a JavaScript regex literal (`const pattern = /layout: GuestLayout/`) is not a layout option either: the frontend script scanner now reads a `/…/` where an operand is expected (after `=`, `(`, `,`, `return` and the like) as one opaque token, and a `/` after a value as division. An allowlist entry for such a link goes stale; remove it.
- **`ui.action-group` counts an `<ActionGroup>` the page does not import.** Controls that are children of an `<ActionGroup>`, `direction="row"` or `direction="column"`, are grouped even where the component is registered globally or auto-imported, as well as where the file imports it from `@kit/ui` or `@/components/Kit`. A same-named component the file imports from anywhere else still does not count. Import-shaped text in a script string, template literal or comment (`const help = "import { ActionGroup } from './legacy'"`) is not an import, so it no longer takes the unimported `<ActionGroup>` away; this holds for every reader of `.vue` imports, `ui.kit-shell` and the FormStatus exemption among them. An allowlist entry for such a run goes stale; remove it.
- **`ui.row-action-label` only reads row actions.** It used to flag every `new Action` / `Action::make` label in an app's PHP. In one app, 11 of its 12 hits were form submits built outside the form, page and header buttons, menu items and navigation links. Now a PHP Action is checked only when it ends up in a row: under the `actions` key of an array with an `id` (a DataTable row), under a `rowActions` key, or among the arguments of an item or row object such as `new WorkbenchItem(…)`, whose actions are its row menu. It is followed through the local variable that collects it (`$actions[] = new Action(…)`), the method or function that returns it (`'actions' => $this->rowActions($order)`, `array_map(self::action(...), …)`, a `match` arm) and the closure that builds the row. A method is followed only to the calls that reach it: on `$this`, `self` or `static` in its own class or one that inherits it, or on its class name, so a same-named method in another class of the file is not a row's. A variable is followed only in its own scope, so a closure's `$actions` is not the page's. An Action in a comment, a string (backtick shell strings included) or a heredoc or nowdoc body is not read, and a comment or string before it, around its key, `id` or label, or among its arguments does not hide it or make it read as a form's submit. A Vue action object is read only in a file whose template renders rows (RowActions, DataTable, ScrollList or Workbench), and not in a script comment, string or regex, nor in a `<script>` that a template comment names; a row component named only in a comment or a script string does not count. A Vue script is masked by a scan, not a JavaScript tokenizer, so it fails open where it can't be sure. That is where it can only guess: a `/` after a word, `)`, `}`, `+` or `-` that could start a regex (`return /['"]/g`), or a template interpolation that holds a literal. It is also where it shows it lost its place: a quoted string read past a line break, or a literal or comment still open at the end of the script. From there the script is also read unmasked. A row action the masked read missed is an advisory finding ending `(read unmasked: the script can't be masked with certainty from line N, so this only warns)`, not skipped. A label in a comment or string past that point warns the same way. A label held in a local variable is read from its assignments (`??=` and `.=` included), so `$verb = 'Post'` or `$label = $paid ? 'Mark unpaid' : 'Mark paid'` is measured as those verbs, not reported as interpolation. A closure that captures the variable with `use` reads the assignments before it in the scope around it, and an arrow fn reads that scope unless its own parameter shadows the variable; an assignment inside another closure is that closure's own. A parameter with no assignment is still a value. A tenant term counts as one word: `"New {$term}"`, `'All '.$terms`, `` `Copy ${terms.singular}` `` and a literal `{term}` placeholder. Interpolated and over-long row action labels still fail, including through a variable (`$label = 'Remove '.$grant->label`).

## v0.11.102 - 2026-11-14

### Fixed

- **`ui plus` no longer flags inline text links.** A text link in a sentence, such as "New here? Create an account" on an auth page, was reported as `add action needs plus icon: Create an account`. The plus icon is now required only on Button-styled add actions: a `Button` or `button`, a `Button` with `as-child` around a link, and a `Link`, `a` or `ModalLink` styled as a button with a `variant` attribute (bound or not) or a `buttonVariants(...)` class. A plain `Link`, `a` or `ModalLink` is not checked. Other configured action tags, such as `DropdownMenuItem`, are checked as before. An allowlist entry for a plain text link goes stale; remove it.

## v0.11.101 - 2026-11-14

### Added

- **Minor: `ui.action-group` accepts tey/kit 0.21's `ActionGroup`.** Adjacent action controls in an `<ActionGroup>` are grouped, with `direction="row"` (the default) or `direction="column"`, and with a class of their own such as `gap-4`. That covers a form's own actions, including the stacked full-width actions of an auth-style card (Login, TwoFactor, VerifyEmail, an invitation). It counts where the file imports `ActionGroup` from `@kit/ui` or `@/components/Kit` (the barrel or a module under it, renamed or not); a same-named component imported from anywhere else is not the kit's and does not count. `ButtonGroup`, `ActionBar`, `HeaderActions`, any `*Toolbar`, `FormActions` and the `Page` and `SectionHeader` `#actions` slots count as before.

### Changed

- **Hand-rolled stacked full-width actions point to `<ActionGroup direction="column">`.** Two or more adjacent action controls outside a group that each carry `w-full` (the auth pages' shape before kit 0.21) are still a finding, now `stacked full-width action controls in <…> are not grouped: put them in <ActionGroup direction="column">, primary first, and drop their w-full`. Other ungrouped runs keep their message. An allowlist entry for such a run under the old message goes stale; re-baseline it, or adopt the column.

## v0.11.100 - 2026-11-14

### Added

- **`inertia.pure` allows two more marker categories, `autosave` and `upload`.** `// inertia.pure: autosave <reason>` marks per-field saves as you type, sent as JSON (fetch or axios) rather than Inertia visits, because a visit would trigger the toast rule on every save. `// inertia.pure: upload <reason>` marks a direct file upload with a progress bar; `upload-signing` still covers presigning only. Both need a non-empty reason, like the other categories, and a marker without one is still a finding. Code that passed before still passes, and markers using the new categories are no longer reported as unknown.

## v0.11.99 - 2026-11-13

### Fixed

- **Kit ownership works after kit 0.18, which removes the `.mod-maintenance` install records.** Without them, `styling.pure-tailwind` flagged the kit's own `resources/css/kit.css` (10 findings in the first app to upgrade). `resources/css/kit.css` is now kit-owned while its bytes equal the core stub in the installed package, `vendor/tey/kit/resources/features/core/css/kit.css.stub`; an edited copy is the app's CSS and is checked. The package's components, `vendor/tey/kit/resources/js/components/Kit/` (aliased as `@/components/Kit`), are never read as app code, even under a configured frontend root. Apps still on kit 0.17 keep the record-based check. Both comparisons ignore CRLF versus LF, so a Windows checkout of an unedited kit file is still the kit's; any other change is an edit.

## v0.11.98 - 2026-11-13

### Fixed

- **The mcp.read and mcp.write summaries are no longer cut off.** Both contained an unquoted `#[Capability]`, which YAML read as a comment, so the summaries ended mid-sentence. They're quoted now, and the STD-mcp.read and STD-mcp.write rows in principles.md carry the full text.
- **principles.json maps FSB's MCP rows to the MCP leaves.** MCP-05 goes to `mcp.read`. MCP-01..04, MCP-06, MCP-08..10, SAAS-06 and CONF-55 go to `mcp.write`, MCP-07 to `mcp.queued`, and HR-06, AGT-01, AGT-02 and CONF-35 to `mcp.agent-docs`.

## v0.11.97 - 2026-11-13

### Fixed

- **principles.json maps FSB's form rows to the form and upload leaves.** 47 rows that had no leaf now have one. FRM-01..21, MDL-05, MDL-06, CTL-03, SET-03 and the form KIT components (Field, FormCard, FormFieldset, FormLink, LockedForm, AddressFieldset, the Input* fields, PasswordInput, PasswordRules, RadioCardGroup, Select, Textarea) go to `ui-page.form`, and KIT-FileInput to `ui-page.upload`. MDL-01..04 and MDL-07 (dialogs and overlays in general) and CTL-06 (one test file per controller) stay unmapped. A `ROW_LEAVES` entry now wins over the STD, KIT and VM rules.

## v0.11.96 - 2026-11-13

### Fixed

- **principles.json maps FSB's pattern rows to their tree leaves.** 21 rows that had no leaf now have one: IDX-01..04 and RUN-06 → `ui-page.index`; TBL-01..06 and LNK-03 → `ui-page.data-table`; BTN-05, BTN-08, LAY-01 and HR-03 → `ui-page.header-actions`; BTN-06, BTN-07 and LAY-04 → `ui-page.action-menu`; BTN-01 and BTN-03 → `ui-page.add-button`. VM-28 → `ui-page.header-actions` and VM-40 → `ui-page.action-menu` (were `ui-page.show`). `Principles::ROW_LEAVES` (new, additive) holds the per-row map. A row mapped to a leaf the tree doesn't have fails the compile, as VM rows already did. Other VM rows keep `ui-page.show`.

## v0.11.95 - 2026-11-12

### Added

- **Principles catalog at `resources/patterns/principles.json`.** It holds 677 checkable principles: recipes, house rules, conformance rules, every decision-tree leaf and every `@kit/ui` component. Each row carries `tree_leaf`, `enforced_by` and `mode` (`enforced`, `advisory` or `review`), derived from the shipped tree and `Conformance::TESTS`, never hand-set. `resources/patterns/principles.md` is the source, and `php bin/standards principles:compile [--check]` writes or checks the JSON. Read it at `vendor/tey/standards/resources/patterns/principles.json`. VM rows map to the form leaf (VM-04), the index leaf (VM-08) or the show leaf (the rest), since the tree has no ViewModel leaf. This release: 204 rows map to a leaf; 41 are enforced, 12 advisory and 624 review. The suite checks that there is one KIT row per export in `kit-exports.json`. `catalog.json` (the decision tree) is unchanged.

## 0.11.94 - 2026-11-12

### Changed

- **Advisory conformance rows say why they skip.** A Pest conformance row for an advisory rule (for example `[media.image-api]`) now skips with "advisory rule; see standards:check (opt in with Configuration::$optionalRules; N findings).", leading with the reason so Pest's truncated row shows it.

## 0.11.93 - 2026-11-11

### Added

- **Advisory rule `media.image-api`.** Userland image code uses Laravel's first-party image API; Media Library keeps spatie/image, and raw Imagick or GD is only for reading pixels. The rule flags a raw `new Imagick`, a GD `imagecreate*()` call and direct use of Intervention's `ImageManager`, except in vendor, in Media Library code (a `MediaLibrary` or `media-library` directory, or a file importing `Spatie\MediaLibrary`), in a custom driver for Laravel's image API (a file implementing `Illuminate\Contracts\Image\Driver` or registering one with `Image::extend()`), and on a line with a `// @raw-image <reason>` comment on it or one of the two lines above (raw Imagick or GD only; the marker never excuses `ImageManager`). Advisory until an app lists it in `Configuration::$optionalRules`. Listed on the `data-actions.media-library` leaf.

### Changed

- **kit-exports.json follows kit v0.16.0** (was v0.9.0; 141 components): it adds `CopyButton`, `InputSwitch`, `PageAside`, `PageGrid`, `PageGridItem`, `PageSection` and `ScriptForm`, so `standards:check` can suggest them. Kit 0.16 swaps the names `ActionCard` (now the plain panel) and `SummaryCard` (now the header-band card); both names stay exported, and no standards pattern or rule describes either card by its look, so nothing else changes. Because the kit now ships `PageSection`, the `ui.primitive-pointers` finding for a hand-rolled page section is no longer marked advisory by kind; the rule itself stays advisory until an app opts in. The snapshot test's fixture is now v0.16.0's barrel.

## 0.11.92 - 2026-11-11

### Fixed

- **First pass counts only files the gate can check.** `standards:first-pass --recompute` no longer flags a committed docs or changelog file as "committed but never gated in the log", and the run log no longer records such files as clean episodes. Both use `Source::gated()`, which derives from the gate's own source patterns (`Source::PHP`, the frontend pattern `FrontendSource` reads, and `Source::CSS` for the stylesheets `PureTailwind` checks) and skips vendor, node_modules and bootstrap/cache. Found in the Hubcommons milestone 7 cross-check (`CHANGELOG.md` and `docs/patterns.md`).

## 0.11.91 - 2026-11-09

### Added

- **Warn-only rule `brand.no-env-colours`.** Brand settings are moving from `KIT_BRAND_*` env keys into a committed `config/brand.php`; env keeps only secrets and per-environment values. The rule warns, naming each key and file, when `.env.example` or any other git-tracked `.env.*` file (never `.env` itself, and never an untracked one) sets a `KIT_BRAND_*` key, and when `config/kit.php` or `config/brand.php` reads one with `env('KIT_BRAND_…')`. The message says: run `php artisan kit:brand:migrate`, commit `config/brand.php`, then delete the env lines. Every finding is advisory and the rule is never enforced, even if listed in `optionalRules`; it becomes an error in the tey/kit 0.16 era. New pattern leaf `ui-page.brand-config` (under Styling or page layout) describes the convention.

## 0.11.90 - 2026-11-08

### Added

- **Rule `ui.page-view-model`: every rendered page extends PageViewModel.** A ViewModel the app passes to `Inertia::render()` or `inertia()` as the props, or returns from a controller action, must extend the kit's `PageViewModel` (directly or through an app base) or set `protected bool $standalone = true` (tey/kit 0.15.30's opt-out for a page drawn without the shell). Widgets and child ViewModels that are never rendered as the page stay on the plain `ViewModel`. Render sites are read from the parsed code, so a mention in a comment or docblock is ignored. Enforced, with the allowlist for a real exception. It closes the gap in `ui.page-purpose`, which only sees `PageViewModel` subclasses. The `ui-page.index`, `ui-page.show` and `ui-page.form` leaves list the rule and its line.

### Changed

- **`standards:make crud` generates its index, form and show ViewModels on the kit's `PageViewModel`** when the app's typed ViewModel base is the kit's plain `ViewModel`, so a generated resource passes `ui.page-view-model`. An app whose typed base is its own class keeps it; that base extends `PageViewModel` for the pages to pass.
- **Settings URLs name what the person sets, not the module.** Pattern leaf `ui-page.module-urls` now says module URL nesting (`<module>/<records>`) applies to module pages, and settings sections are the exception: their slug names what the person sets (`/settings/accounting`, `/settings/appearance`), chosen for the reader, not the internal module's name, and such a URL is kept even when the code lives in a differently named module.
- **`standards:make settings-section <Name> --module=<Module>` takes its slug from the section's name.** It was `/settings/<module>`; it is now `/settings/<name>` (kebab case: the route `workspaces.settings.<name>`, the `<name>` capability and permissions, the `<Name>Settings` model, `routes/<name>-settings.php`). The module only decides where the code lives. A module may hold several differently named sections; a slug already taken, in the same module, another module or the app's own `routes/`, is refused before anything is written. Every `routes` directory outside vendor is scanned, whatever the module layout, for a `<slug>-settings.php` file, a `/settings/<slug>` URL or a `settings.<slug>` route name. A person's section (no module) was already at `/settings/<name>` and is unchanged.

## 0.11.89 - 2026-11-08

### Added

- **Pattern leaf `ui-page.page-tabs`: breadcrumbs and page tabs.**
  - Breadcrumbs always use the shell's bar.
  - A module's sibling pages are PageTabs: register them with `Registry::modulePage`, the server sends them as the page's `layout.navigation`, and `<Page>` draws them.
  - A record's sections are PageTabs too, from the record ViewModel's own navigation. They sit inside the record frame under its header, as AppraisalBench's case pages do.
  - No hand-rolled sub-nav strips, and no new use of the kit's deprecated SubNav strip.

  It is the new third answer of the `ui-page.navigation` branch (beside the shell and `ui-page.module-urls`, whose nesting matches the kit's `Registry::modulePage` prefix warning). It is guidance only and has no check.

## 0.11.88 - 2026-11-08

### Added

- **Warn-only rule `ui.surface-on-tinted-ground`.** Applies only to an app whose theme declares a tinted page ground (`--kit-ground: tinted` in a stylesheet under `resources/css`, tey/kit's declaration). It warns on a raw `<table>`, or a raw `<form>` not wrapping a FormCard, Card, Section or Surface, that is a direct child of `<Page>`, `<PageGrid>` or `<PageGridItem>`, and on a `<DataTable>` there when composer.lock locks a tey/kit older than 0.15.27, the release whose DataTable draws its own card on a tinted ground. Every finding is advisory and the rule is never enforced, even if listed in `optionalRules`. New pattern leaf `ui-page.tinted-ground` (under Styling or page layout) describes the convention.

### Changed

- **`standards:make settings-section --module=<Module>` generates the kit's settings.workspace shape.** It wrote routes into `routes/web.php`, a `Settings/<Name>Controller` with no tenant boundary or policy, and a test with no session. A workspace's settings section (made with `--module`, or with `--leaf=settings.workspace --flavor=form`) now writes a routes file declared through `WorkspaceRoutes::define` and `WorkspaceRoutes::page` (`/@{workspace}/settings/<module>` and the short form, a page named `workspaces.settings.<module>` under the settings landing page, and a `PUT` to save), a controller whose every request runs inside `TenantBoundary` and asks the policy first, a policy that gates on the `<module>` capability and entitlement (a 404 while off) and then `<module>.view` or `<module>.manage`, a principal-first `Update<Module>Settings` Action that asks the policy again, refuses a stale save on `lock_version` and audits `<module>.settings.update`, a one-row-per-workspace `<Module>Settings` model (BelongsToWorkspace, GuardsStaleWrites) and its migration (with `Rls::protect` when the kit has it), a `PageViewModel` in the workspace settings layout whose Save is absent for a viewer who may only read, the Inertia page (`form` or `toggles`), a provider that registers the permissions, routes and the section on the settings landing page (added to `bootstrap/providers.php`), and a feature test that signs in and works inside two workspaces: an owner's save and a stale save refused, the settings kept in their workspace, a non-member refused, a viewer without a save, and a 404 while the capability is off. It needs tey/kit's workspaces and access features and says so when they are missing. The `/settings/<module>` prefix and the one-section-per-module refusal are kept. A module's `form` section is stamped `standards-pattern: settings.workspace`, and the first save of two at once reads the winner's row (`createOrFirst`) rather than failing on the unique `workspace_id`. A person's section (no module, `settings.form` or `settings.toggles`) is unchanged.

## 0.11.87 - 2026-11-08

### Added

- **Pattern leaf `ui-page.module-urls`: a module owns its URL prefix.** A module owns `/@{workspace}/<module>` (kebab case); its records nest under it at `/<module>/<records>`, a record's pages at `/<module>/<records>/{id}/<section>`, and the record named after the module (or its main record) sits at the prefix itself. Occasional setup is a settings section at `/settings/<module>`. Route names follow the path, dots for slashes. Reached from `ui-page.shared` through a new `ui-page.navigation` branch (the signed-in shell, or a module's URLs). Existing apps keep their URLs.
- **Page purpose first, and warn-only rule `ui.page-purpose`.** Step 1 of the page method (`ui-page.own`) is now to state the page purpose before choosing components: who opens it and their main job, as `@purpose <who>: <main job>` on the page ViewModel's class docblock. The rule warns on a concrete `PageViewModel` (or `AdHocViewModel`) subclass with no `@purpose` or a malformed one; abstract bases are skipped. Every finding is advisory and the rule is never enforced, even if listed in `optionalRules`.

### Changed

- **`standards:make crud --module=<Module>` nests the record under the module's prefix.** Routes are at `<module>/<records>` (just `<module>` when the record's plural is the module's name), named `<module>.<records>.*` (the main record `<module>.*`). The selection and restoration routes, every generated redirect and URL, and the feature tests' URLs follow. The module provider registers one navigation link at `<module>` and each record as a `modulePage` at its prefix; the main record's page is current on its own routes only. A record with its own `--capability` in a module nests the same way, with a navigation link of its own at its nested prefix (it has no module provider to sit under). A module provider made before this change has no module link, so a record added to it keeps a navigation link of its own, at its nested prefix. Without `--module` nothing changes, and a re-run on a record already made still changes nothing. MCP tools carry no paths and are unchanged.
- **`standards:make settings-section --module=<Module>` is at `/settings/<module>`** (routes `settings.<module>.edit` and `.update`), whatever the section's class is called. A module has one: a second settings section in the same module is refused before anything is written. Without `--module` it stays at `/settings/<name>`.
- **Pattern leaf `ui-page.layout-rhythm`: row actions on a restricted record.** A record in a restricted state (suspended, archived, cancelled, revoked) offers only its restore action (Reinstate, Restore, Reopen, Reactivate), plus at most one final action such as Delete or Remove when that state allows it. Every other action comes back only after the record is restored. The server enforces this in the policy and the action list; hiding actions in the UI is not enough. Guidance only: no check and no kit change.

## 0.11.86 - 2026-11-08

### Added

- **Warn-only rule `ui.dashboard-composition`.** Warns when a dashboard has more than one `feed` widget, when a widget's `region()` doesn't match its `kind()` (`task` and `feed` in `main`, `status` and `setup` in `aside`), or when a kit `Widget` subclass doesn't declare `kind()`. A non-literal `kind()` or `region()` is reported as "can't verify". Every finding is advisory and the rule is never enforced, even if listed in `optionalRules`.

### Changed

- **Pattern leaf `ui-page.dashboard-widget`: main and aside, and widget kinds.** A widget registers with `region()` main or aside plus its order and never forks the page. Main is for the viewer's primary work (queues, activity), aside for context (you, people, short status). Each widget picks a kind (task, feed, status or setup); task and feed go in main, status and setup in aside with setup last; the dashboard has exactly one feed; each widget declares its empty state. "Things that need you" is one task widget listing every actionable item for the viewer's role, with the "N things need you today" subline. The leaf stays a gap.

## 0.11.85 - 2026-11-08

### Added

- **Pattern leaf `mail-notifications.chat`, and advisory rule `notifications.chat-via-channel`.** Chat apps (Slack now; Teams and Discord to follow) send Notifications through their channel: `toSlack()` with laravel/slack-notification-channel, the tenant's bot token from `routeNotificationForSlack($notification)` (fail closed), and the channel chosen in `via()`. The rule flags direct calls to `chat.postMessage`, `/api/chat.` endpoints or `hooks.slack.com` webhooks outside a Notification channel class or a class tagged `@chat-digest <reason>`, the exception for digests edited in place with `chat.update`. Advisory until an app lists it in `Configuration::$optionalRules`. The tree's root question now reads "mail, SMS, chat or an agent recipient?".

## 0.11.84 - 2026-11-08

### Fixed

- **`ui.row-action-label` false positives.** A ternary whose arms are all string literals (`$on ? 'Switch off' : 'Switch on'`, nested too) is read arm by arm, not as interpolation. A form's submit Action (returned by `submit()`/`save()`, or under a `submit`/`save` key) is not a row action. A TypeScript type literal (`{ label: string; url: string; method: string }`) is not read as a label. Interpolated and over-long row action labels still fail.

## 0.11.83 - 2026-11-07

### Added

- **Advisory rule `browser.accessible`.** A browser test file that calls `visit(` must also call `assertAccessible(` (the starter's axe helper: WCAG 2.2 AA, every impact level, dated exceptions, survey mode) or `assertNoAccessibilityIssues(`. Advisory until an app lists it in `Configuration::$optionalRules`. New catalog leaf `ui-page.accessible-pages`.

### Changed

- **`standards:make crud --module=X` gives the module one capability.** The records in a module share one capability, `x`, with `x.view` and `x.manage` (aliases `x.read` and `x.write`). The policies gate on these, the MCP tools use the `x.read`/`x.write` scopes, and one `{Module}ServiceProvider` declares the capability once and adds each record's policy, routes and navigation between its markers. Each record is stamped, so running the command again changes nothing. An existing provider without the markers is refused, and the error lists the lines to add by hand. Pass `--capability=<kebab>` to give a record its own capability and provider, as before. Audit event names keep the record's name (`plans.create`).

## 0.11.82 - 2026-11-07

### Fixed

- **`standards:make` names capabilities, permissions and scopes in kebab case.** A two-word record (`BillingEntity`) emitted `billing_entities.view`, which the kit's `Registry::permission` refuses, so the app would not boot. The policy, provider, tools, scopes and tests now share one name, `billing-entities`; the database table stays `billing_entities`.
- **Generated tests bind the app's TestCase wherever they land.** A `pest()->use(Trait::class)->in(...)` chain in `tests/Pest.php` was taken as the TestCase covering that folder, so tests generated there failed with "Target class [config] does not exist". Only `extend()`/`uses()` of a test case counts now.

### Changed

- **Generated index and show pages put their actions in the page header.** The crud, `page --flavor=index` and `page --flavor=show` stubs rendered `<Page :title>` and then a `<SectionHeader>` with the same title right above the table or record. That showed the title twice, and put "New" against the DataTable toolbar with no gap. Actions now go in Page's `#actions` slot, written out by name in a ButtonGroup (ui-page.header-actions), and the repeated SectionHeader is gone. The crud show ViewModel's `actions()` now returns a keyed map, `['edit' => ?Action, 'delete' => ?Action]`, instead of a list.

  **Migrating pages generated before this release** (by hand; nothing rewrites them). On an index page:

  ```vue
  <!-- before -->
  import { DataTable, Page, SectionHeader } from '@kit/ui';
  <Page :title="title">
      <SectionHeader :title="title" :actions="create ? [create] : []" />
      <DataTable ... />

  <!-- after -->
  import { ButtonGroup, DataTable, InertiaAction, Page } from '@kit/ui';
  <Page :title="title">
      <template #actions>
          <ButtonGroup v-if="create">
              <InertiaAction :action="create as never" />
          </ButtonGroup>
      </template>
      <DataTable ... />
  ```

  On a show page, change the ViewModel's `actions()` to return `['edit' => ..., 'delete' => ...]`: the same `Action`s, keyed, null when not allowed, and drop `menu: true`. Then replace the SectionHeader, the `perform`/`run` functions and the confirm `Dialog` with:

  ```vue
  <template #actions>
      <ButtonGroup v-if="actions.edit || actions.delete">
          <InertiaAction :action="actions.edit as never" />
          <template #menu>
              <DropdownAction :action="actions.delete as never" />
          </template>
      </ButtonGroup>
  </template>
  ```

  The prop type becomes `actions: { edit: Action | null; delete: Action | null }`. InertiaAction and DropdownAction ask for the delete confirmation themselves. A page with no actions just drops its `<SectionHeader title="..." />`.

- **`standards:make crud --mcp` emits Read, Write and Delete tools over a `List<Plural>` action**, replacing the single `Update<Name>Tool`. Read returns one record by id or up to 50 matching a search, in the show page's shape. Write creates a record (no id) or updates one at its `lock_version`, using the form's rules and the Create/Update Actions. Delete is destructive (the kit confirms it) and goes through the Delete Action.

## 0.11.81 - 2026-11-07

### Added

- **`ui.row-action-label`, an advisory rule: row action labels are short verbs.** It flags an action label that interpolates a value: a PHP descriptor such as `Action::make("Revoke {$x->name}")`, `new Action('Remove '.$grant->label, …)` or `new Action($member->name, …)`, and a Vue action object (a `label` beside `url` and `method`) whose label is a `${…}` template literal, a `+` concatenation or a bare expression. It also flags a literal label over 24 characters or 3 words, which tey/kit's RowActions clamps. The record belongs in the action's `ariaLabel` and its confirm (kit 0.15.10). A form field's `label` is not an action and is left alone. It is one of `Layout::RULES`, so it is advisory until listed in `Configuration::$optionalRules`, then fail-on-new against a baseline (`standards:allowlist --baseline`). On the `ui-page.layout-rhythm` leaf.

## 0.11.80 - 2026-11-07

### Changed

- **Generated tests name PostgreSQL as the test database.** The `standards:make` test stubs (model, tenant model, crud, workbench) now say each test migrates the app's test database, PostgreSQL by default with its own database per parallel worker, instead of SQLite memory. Jasper's ruling, 2026-11-07: new apps test on PostgreSQL in parallel; SQLite only for tiny pure unit tests.

## 0.11.79 - 2026-11-07

### Added

- **First-pass metric (opt-in, `standards.telemetry.first_pass`).** With it on, `standards:check` (and so every hook gate run), `standards:pattern` and `standards:make` append records to `storage/standards/runs.jsonl`. The log is git-ignored and hash-chained, and holds paths, rule ids, counts and content hashes, never code. Each record carries attribution read from the environment (`SOLO_PROCESS_ID`, `SOLO_PROJECT_ID`, `CLAUDE_CODE_SESSION_ID`, and `ANTHROPIC_MODEL` or `CLAUDE_MODEL`), the standards version and a ruleset hash. Logging fails open.
- **`standards:first-pass`** rebuilds file-change episodes from the log and counts only findings on changed lines. It reports the first-pass rate, corrections per episode, the most-tripped rules, and consulted versus not consulted with sample sizes. Filter with `--since=` and `--source=ci|local`, and group with `--by=rule|agent|pattern`. `--recompute <range>` replays the gate per commit in a clean worktree and flags mismatches with the log and chain breaks. `--ci` writes the first pushed commit's per-file findings as an artifact record and a step summary.
- **Reusable workflow `first-pass.yml`** for apps with PRs: it runs on PR open, uploads the `first-pass` artifact (kept 90 days) and never gates.

## 0.11.78 - 2026-11-07

### Added

- **Advisory layout rules** for the kit's page rhythm, each naming the primitive to use: `ui.action-group` (adjacent action controls sit in a ButtonGroup, ActionBar, Toolbar or FormActions), `ui.row-actions` (row actions are row descriptors, not controls in a DataTable cell slot or a hand-rolled table), `ui.page-title-dup` (no section repeats the Page title; the create action sits in `<Page :actions>`), `ui.no-outer-margins` (no outer margins on a Page's children or on the root of a component it renders, and a `flush` Page holds one full-bleed child), `ui.page-grid` (page-level columns are PageGrid and PageGridItem) and `ui.primitive-pointers` (hand-rolled Stack, PageSection, Aside, Banner, NavGrid, CardSection, Pills and DividerSection shapes, advisory until the kit exports the primitive). Stack and BlockStack are read as one primitive. Each rule is advisory until listed in `Configuration::$optionalRules`; baseline existing findings first with `standards:allowlist --baseline` so it fails on new ones only. On the new `ui-page.layout-rhythm` leaf.
- The kit export snapshot names `Stack`. An installed kit that still exports it as `BlockStack` is not reported as missing it.

## 0.11.77 - 2026-11-07

### Added

- **Advisory rule `tenant.scoped-exists`:** an `exists` rule on workspace records is scoped to the current workspace. In a FormRequest or an MCP tool, `Rule::exists(Model::class)`, `new Exists(...)` or `exists:<table>` on a tenant-scoped model or table is flagged unless chained with `->where('workspace_id', ...)` (or a `where` closure), or the string names the key. Unscoped, another workspace's id passes validation and the composite foreign key then answers 500, which reveals that the id exists. Opt in through `Configuration::$optionalRules`. Checked on the `ui-page.form` and `mcp.write` leaves.

## 0.11.76 - 2026-11-07

### Fixed

- **`standards:make crud --mcp` tools gate on the declared capability.** They named `<table>.read` and `<table>.write` as their kit capability, which the generated provider never declares (it declares `<table>`), so the tools were never admitted. They now use `#[Capability('<table>', scope: '<table>.read|write')]`: the capability is the module's feature switch, the scope is the operation.
- **Generated test titles carry no commas**, so a `docs/mcp-capabilities.json` `test_*` symbol can name each one.

## 0.11.75 - 2026-11-07

### Fixed

- **`standards:make crud` and `workbench` providers contribute in `register()`.** They declared their capability in `boot()`, after tey/kit 0.15.0 and earlier had defined its Pennant features, so the capability was never defined and every route behind it was a 404. The policy and gates stay in `boot()`.
- **`standards:make crud` and `model --tenant` migrations call `Rls::protect('<table>')`** after the create, and `Rls::unprotect()` in `down()`, when tey/kit ships `Rls` (0.15.0). It is a no-op until the kit's row-level security is on, on PostgreSQL.

## 0.11.74 - 2026-11-06

### Added

- **Advisory rule `vm.page-size`:** a `Page.vue` over 500 lines should split along its component tree into nested ViewModels.
- **`vm.shaped-arrays` flags a ViewModel prop with no return type** (generated as `unknown`), as well as a bare `array`.

### Changed

- **kit-exports.json follows kit v0.9.0** (was v0.7.53): it adds `FinalizeControl` and `FinalizedBanner`.

## 0.11.73 - 2026-11-06

### Fixed

- **The toasts leaf no longer prescribes `ActionBar`.** Its "save trigger" was a catch-all `ActionBar`, which contradicted ui-page.header-actions ("write the actions out by name"). It's now the named Save action (`InertiaAction` in the header `#actions` slot, or `FormActions`), whose `data-action` the toast's `->from()` anchors to.

## 0.11.72 - 2026-11-06

### Added

- **Advisory rule `inertia.pure`**: your own UI gets its data as props and makes its changes as visits. It flags `response()->json(`, `JsonResponse`, `expectsJson()`, `wantsJson()`, `->ajax()` and `Negotiated` in the app's PHP, and `fetch(`, `axios`, `XMLHttpRequest`, `useHttp` and `sendJson` in its frontend. An allowed surface is exempt by a one-line marker on the line or the line above, `// inertia.pure: <category> <reason>`, with the category one of `webhook`, `third-party`, `mcp`, `public-api`, `binary`, `signed-link`, `upload-signing`, `stream`, `package` or `typeahead`. An unknown category or a missing reason is itself reported. `*WebhookController` classes and files tey/kit owns are exempt. Baseline existing hits with a date: `php artisan standards:allowlist --baseline --rule=inertia.pure --expires=<Y-m-d>`. Advisory, because a grep can't tell a page route from a public API.

## 0.11.71 - 2026-11-06

### Added

- **Advisory preflight check `schedule.running`**: when the app schedules tasks, a scheduler must run them. The package schedules a one-line heartbeat that records each tick in the cache. The check passes on a tick within `PREFLIGHT_SCHEDULE_MAX_SILENCE_MINUTES` (3), and warns when tasks are scheduled but the scheduler is silent. Nothing scheduled passes; `PREFLIGHT_SCHEDULE_EXPECT_SCHEDULER=false` declares an environment with no scheduler and leaves the schedule untouched.

## 0.11.70 - 2026-11-06

### Added

- **Advisory rule `vue.bare-handler-argument`**: a native DOM event (`@click`, `@submit`, `@input`…) bound to a bare handler name, `@click="begin"`, on a native element or a kit `Button`/`Link`, where the handler's first parameter isn't an Event. Vue calls it with the Event, so `begin(url = props.start.url)` receives a PointerEvent as its URL. The fix is to call it: `@click="begin()"`. A custom component's own events carry their emitted payload and aren't judged, and neither is a handler not declared in the file. It's reported by `standards:check` and never fails until an app opts in.

## 0.11.69 - 2026-11-05

### Added

- **Advisory rule `vm.nested-reach`**: a page hands a structured prop whole to its child (`v-bind`) and reads none of its fields. The prop list comes from the page's generated ViewModel type. It's reported by `standards:check` and never fails until an app opts in. `check-ids.json` maps `VM-24` and `VM-27` to it.

## 0.11.68 - 2026-11-05

### Added

- **Two advisory ViewModel rules.** `vm.typed-pages`: a page declares its props as its generated ViewModel type, with no inline, untyped or non-ViewModel type. `vm.shaped-arrays`: a ViewModel prop that returns an array declares a `@return` shape or generic. Both are reported by `standards:check` and never fail until an app opts in through `Configuration::optionalRules`.
- **`resources/patterns/check-ids.json`** maps pattern-catalog ids to the standards rules that check them (`VM-14` → `vm.typed-pages`, `VM-16b` → `vm.shaped-arrays`). A test keeps every mapped rule real.

## 0.11.67 - 2026-11-05

### Added

- **`standards:allowlist --baseline --rule=<id> --expires=<Y-m-d>`** records a newly added rule's existing findings as allowlist entries. Each entry gets a reason (`--reason`, default a dated baseline note), today's date and the expiry. The rule can then fail on new findings only while the old ones burn down. Only the named rules are touched, entries already listed are kept, the file is read back before writing (or nothing is written), and `--dry-run` and `--json` work as with `--stamp-expiry`. A finding fixed later becomes a stale entry, which `standards:check` already asks you to delete, so a baseline only shrinks.

## 0.11.66 - 2026-11-05

### Changed

- **The kit exports snapshot is refreshed to tey/kit v0.7.53** (131 components, from v0.7.38). Kit rows and the `kit-exports` mismatch warning now match current kit releases. The snapshot check (`kit-snapshot.yml`) runs daily instead of weekly, so a kit release that changes the barrel opens the refresh issue the next morning.

## 0.11.65 - 2026-11-05

### Added

- **Rule `format-lint` (optional, opt in per app).** An app with a package.json has `format:check` (Prettier) and `lint:check` (ESLint) scripts, a Prettier config, an ESLint flat config, and CI running both. It checks presence, not the config's contents; tey/starter carries the house config. Named by the `ui-page.styling` leaf.
## 0.11.64 - 2026-11-05

### Changed

- **Actions are written out by name (fleet-wide rule).** The ui-page patterns (show page, header actions, add button, record menu, external sync, workbench) steer to a keyed map of the kit's `Action`, placed by name with `InertiaAction` in a `ButtonGroup` and `DropdownAction` in its `#menu`; a catch-all renderer (`ActionBar`, `Page :actions`, `RowActions`) is no longer the default. DataTable's own row menu is unchanged. `ui header-actions` points a crowded `#actions` slot at a `ButtonGroup #menu`, counts `InertiaAction` as a visible control, and no longer counts the items in a nested `#menu`. The kit exports snapshot is refreshed to tey/kit v0.7.38.

## 0.11.63 - 2026-11-05

### Changed

- **`no-pixel-pins` names the statement, not its line.** A finding's target is now `path#<12-hex hash of the statement>` (the line moves to the hint), so an allowlist entry survives edits elsewhere in the file. Existing `path:line` entries go stale: re-run `standards:check` and copy the new targets into the allowlist.

## 0.11.62 - 2026-11-04

### Changed

- Pattern leaf `ui-page.modal-run` names its parts: tey/docket's `uniqueBy()` (per user by default) and `->shared()`, `Docket::snapshot()` and `<DocketRunDialog :run>`, and tey/kit's `Checklist` and `useModalVisit`.

## 0.11.61 - 2026-11-04

### Added

- Pattern leaf `ui-page.modal-run` (draft), run in a modal: one POST through a kit dialog action whose controller starts or reuses a Docket run and answers with the modal and the run's ticket, with the kit action's pending spinner and double-click guard.

## 0.11.60 - 2026-11-04

### Added

- **Rule `no-pixel-pins`: tests assert behaviour and relations, not pinned pixel, colour or font values** (Jasper, 2026-11-04: "my concern is why these tests get written in the first place"). In an app's `tests/` (PHP and JS/TS), a statement is flagged when it compares a `getComputedStyle` value with a literal size, colour, font weight or font family, or compares an element's measured width or height with a number above 2. Relative checks pass: one box below another, equal widths, a difference within a tolerance, one element's style against another's. Pattern leaf `ui-page.layout-tests`.

### Upgrading

- **An app with pinned layout assertions fails `no-pixel-pins` until each is rewritten or allowlisted.** Run the conformance suite, then add one dated entry per reported statement (`rule: no-pixel-pins`, `target: tests/…:line`) with an expiry. Each entry goes stale once its statement is rewritten.

## 0.11.59 - 2026-11-04

### Added

- **Rule `live.broadcast-now`:** the notice an Inertia live prop listens for (`Inertia::live`, `new LiveProp`, or tey/kit's `LiveProps::on`) is `ShouldBroadcastNow`, because a queued broadcast needs an always-on worker. A notice the rule can't read or find is reported, never passed. The background pattern branch gets a `background.live` leaf.

## 0.11.58 - 2026-11-04

### Added

- **`standards:make page --public="why"` and `--breakout`:** the generated page declares what it is, for tey/kit's `RouteInvariants` (kit 0.7.25 or later). `--public` adds `#[PublicRoute('why')]` and a throttle, and `--breakout` adds the `kit.breakout` route default. A form's write declares nothing: its Save action does not authorise, so the host adds an ability middleware or a real `#[AuthorizedBy]`.
- **Preflight `kit.fonts` (advisory):** it warns at deploy when tey/kit's self-hosted fonts (`kit.fonts_source = self`) aren't published, read from the kit's own probe, and it passes for CDN fonts or published files. This prepares for kit 0.8 making self-hosted fonts the default.

## 0.11.57 - 2026-11-03

### Added

- **`guards.declared` (optional): guards read declarations, not stored copies.** It flags a test that compares the route table or the page set with a stored fixture, and a regex alternation or `in_array()` list of three or more pages that picks pages out for a guard. Comments are ignored. See the README for the fix: declare the property on the route or page and check the declarations.

### Changed

- **Pattern catalog:** "Which shared concern?" now offers "Across the whole app", a new branch holding kit adoption (`ui-page.kit-adoption`, unchanged) and the new `ui-page.declared-guards` leaf.

### Upgrading

- **To opt in,** add `'guards.declared'` to `optionalRules`. Run the conformance suite, then replace each finding with a declaration, or give it a dated ratchet entry (`rule: guards.declared`, the file and line, and the check text) while you do.

## 0.11.56 - 2026-11-03

### Added

- **`ui back-strip` (optional): no hand-written back links.** It flags a navigating action whose whole label is "Back" or "Back to …". A page that leaves its parent's layout declares `breaksOut()` (or the `kit.breakout` route default), and tey/kit 0.7.14+ draws "Back to <parent>" from the trail's parent crumb, in place of the trail.
  - A "Back" button with no href (a wizard step) is not flagged, and neither are kit-owned files.
  - The pattern catalog has a `ui-page.back-strip` leaf.

### Upgrading

- **To opt in,** add `'ui back-strip'` to `optionalRules`. Run the conformance suite, then give each existing back link a dated ratchet entry (`rule: ui back-strip`, the file, and the check text) while its page moves to `breaksOut()`.

## 0.11.55 - 2026-11-02

### Added

- **`pest-browser-only`: an app's browser tests use Pest's browser plugin, not a Node suite** (Jasper, 2026-10-13; the house rule "Pest only, browser tests included"). In an app (`laravel/framework` required), it flags `@playwright/test`, Puppeteer or Cypress in package.json, their root config files, and test scripts under `tests`, `e2e`, `browser`, `playwright` or `cypress` that import a browser driver. The plain `playwright` package stays allowed, since pestphp/pest-plugin-browser needs it. Packages with no Laravel app are skipped. See the README's Test tooling checks.

### Upgrading

- **An app with a Node browser suite fails `pest-browser-only` until it moves to Pest or allowlists the suite.** Run the conformance suite, then add one dated entry per reported violation (`rule`, `target`, `check`, `reason`, `date`, `expires`), for example `{"rule": "pest-browser-only", "target": "package.json", "check": "@playwright/test in devDependencies runs a Node browser suite", "reason": "Node suite moves to Pest with the fast-CI rollout.", "date": "2026-11-02", "expires": "2027-02-01"}`. Each entry goes stale, and fails, once its file or package is gone. New suites get no entry. Four apps in our own fleet need entries today.

## 0.11.54 - 2026-10-30

### Fixed

- **Adoption: a composer package an installed kit feature requires is not a hand-rolled signal.** The `composer` signal's exemption (the row's lineage installed and the installed package itself requires the dependency) read only the package's composer.lock `require`, so tey/kit's own tenancy engine, `spatie/laravel-multitenancy` (required by kit's workspaces feature but only `require-dev` in kit's composer.json), made an app's `workspaces.tenancy` row hand-rolled. An inventory feature may now carry `composer` (`{"features": {"workspaces": {"composer": ["spatie/laravel-multitenancy"]}}}`, from tey/kit's `feature.json` `requires.packages`; kit must emit it), and a package an installed feature of that inventory declares is exempt the same way, with the same note. A package declared only by a feature that is not installed, or with the lineage not installed, still fires. An empty or non-string `composer` list is a schema error (exit 2).

## 0.11.53 - 2026-10-30

### Fixed

- **Adoption: module and app path aliases are the app's own code, not third-party libraries.** Only `.`, `/`, `#`, `@/`, `~/`, the configured `frontendAliases`, kit's aliases and inventory aliases counted as local, so an import through tey/mod's module alias (`@modules/Talk/...`) read as a third-party library and made the importing component a gap. tey/mod's `@modules/` alias, every static key of the app's Vite `resolve.alias` (object or array form, in `vite.config.{ts,js,mts,mjs}`) and every `compilerOptions.paths` key of `tsconfig.json` / `jsconfig.json` (trailing `/*` stripped) now count as local wherever adoption classifies an import as third-party (component gap candidates and the package.json library check). Each alias matches as itself or followed by `/`, so an `@` alias never hides a scoped package. A real third-party import is still a gap.

## 0.11.52 - 2026-10-30

### Fixed

- **Adoption: npm packages and host UI files an installed kit feature brings are kit-owned.** An inventory may carry an optional top-level `features` object (`{"<feature>": {"npm": [...], "hostUi": [...]}}`, from tey/kit's `feature.json` `requires.npm` and `requires.host_ui`; kit must emit it). For each installed feature, its npm packages (names or `@scope/*` globs) are no longer package.json gaps or third-party imports in app components, and its host UI primitives under `resources/js/components/ui` (`button` is `ui/button/**`, `spinner/Spinner.vue` that file) are kit-owned: never app components, gaps, `replaces` evidence or hand-rolled signal hits, so `replaces.components` such as `Dropdown*` or `Menu*` no longer maps kit's `ui/dropdown-menu/*`.
- **Adoption: `vite-plus` is build tooling** (Lists version 4), never a gap.
- **Adoption: `uses.imports` matches through an inventory's declared alias.** An inventory's `package.alias` and `package.npm` are one module when matching `uses.imports`, so `"@acme/widgets:Widget"` counts `import { Widget } from '@acme/widgets-alias'` when that is the declared alias, and a package declaring a kit alias also gets both kit aliases (`@kit/ui` and `@/components/Kit`), as kit's own entries already did.
- **Adoption reads tey/mod module frontends.** The scan read only `resources/js` (or the configured `frontendRoots`), so an app whose UI lives in modules (`app/Modules/<Module>/resources/js/**`) had none of its module `.vue`, `.ts` and `.js` files in any row: a module page importing `@/components/Kit` adopted nothing and a module component hand-rolling a surface went unseen. Every module's frontend root, taken from tey/mod's module layout (`@module/resources/js`, `@module` defaulting to `app/Modules/{module}`, plus the `app-modules/*` and `modules/*` layouts), now joins the frontend roots, and a configured `frontendRoots` glob is expanded. `uses.imports`, `uses.components`, `uses.files`, every frontend hand-rolled signal, gap candidates and the `pages/` test read them; inside a module root a `resources/js/**` path glob matches the module-relative path.
- **Adoption: a surface's `replaces` takes an optional `except` list of path globs.** It uses the `file-name` signal's `except` semantics and matcher: a component whose name matches the surface's `replaces.components` but whose path matches an `except` glob no longer maps to that surface or makes it hand-rolled, and a generic-name candidate excluded that way and mapped nowhere else is not a gap. So an inventory can leave an app's own UI substrate (`resources/js/components/ui/**`) out of the generic-name scan. `npm` and `composer` mapping are unchanged. A non-list, empty or non-string `except` is a schema error (exit 2).
- **Adoption: `uses.components` no longer reads a native HTML element as adoption.** A component matched its lowercase form, so a native `<button>` counted as adopted kit `Button` and hid hand-rolled UI. `uses.components` now matches case-sensitively, PascalCase entries only, in `uses` and in the `file-name` yield to `uses`: the tag itself (`<Button>`), `<Kit.Button>` or `<NS.Button>` for an `import * as NS` of kit, a local name the file's kit import binds to it (`import { Button as KButton } from '@/components/Kit'` makes `<KButton>` count), or the kebab-case form of such a kit-imported name (`<data-table>` after `import { DataTable } from '@kit/ui'`). A lowercase tag without `-` never counts, a kebab-case tag no kit import resolves no longer counts, and a name the file imports from a non-kit module is not kit. Native tags remain hand-rolled evidence through `template-tag` signals, unchanged.

### Added

- **Adoption: apps declare libraries they use on purpose, with reasons.** `Configuration::$declaredLibraries` takes `['library' => <npm package>, 'reason' => <non-empty string>]` entries, as `guestSafeMiddleware` does. A declared library is reported under `declared` with its reason and evidence, is neither a gap nor an exemption, and doesn't fail `--ci` or `--compliance`. An empty reason, a non-string library, a duplicate, or a library a surface `replaces` is refused as a blocking `declared` item and declares nothing: a library the package replaces can't be declared away.

## 0.11.51 - 2026-10-29

### Fixed

- **Adoption: a `file-name` hit yields to `uses` in the same file.** A file whose name matches a `file-name` hand-rolled glob (`chrome/BetaBanner.vue` for `*Banner*`) but which imports from kit's aliases or renders one of the surface's `uses.components`, imports one of `uses.imports`, or (app PHP) references one of `uses.classes` is now adoption evidence for that surface, not hand-rolled. It applies per file and to `file-name` signals only; other signal kinds still win over `uses`. A row with no other hit and a `uses` match reads adopted; other matching files keep it hand-rolled with only those files as evidence. Kit-owned files stay out as before.
- **Adoption: the installed lineage record is the primary evidence for kit-adopted and kit-created tables.** A migration signal on a table that an installed `.mod-maintenance/installed/*.json` record adopts (`artifact.metadata.adopt.tables`, written by tey/kit's Lineages, with `permission` read as spatie/laravel-permission's five tables) or creates in its recorded migrations is adoption evidence, not hand-rolled, with or without a database. `kit_adoptions` still adds tables and never removes one, so an empty local database no longer turns an adopted workspaces table hand-rolled. A `composer` signal skips a package the installed package itself requires (composer.lock, else its vendor composer.json) when the surface's feature lineage is installed. An unreadable or malformed lineage record is treated as absent, for features too, and the row's note names it.
- **Adoption: Blade views behind Livewire full-page routes and `Volt::route` get their route's scope.** A Livewire component without `render()` renders Livewire's conventional view (class name relative to `class_namespace`, each segment kebab-cased, under `view_path`; Livewire 3/4 default `App\Livewire` and drop a trailing `index`, Livewire 2 defaults `App\Http\Livewire`), read from composer.json's major and literal `config/livewire.php` values; a literal `render()` still wins. A literal `Volt::route('<uri>', '<name>')` maps to the first matching file in the folders `Volt::mount()` names. Both now count as rendering a page for `signed-in-pages` and `public-pages`, so a Livewire app with auth-gated screens reads signed-in pages. Unprovable cases read `unknown`: a non-literal `render()`, config value or mount, an ambiguous Livewire major, a class outside the namespace, a `Livewire::component()` alias, or two classes with the same short name.
- **Adoption: the Livewire major falls back to composer.lock.** An app that gets Livewire transitively (`livewire/flux`, `livewire/volt`, the Livewire starter kit) has no `livewire/livewire` constraint in composer.json, so its conventional views read `unknown`. When composer.json names no single major, the major now comes from the `livewire/livewire` version composer.lock locks (`packages` or `packages-dev`; `v3.6.4` reads 3). A composer.json constraint naming exactly one major still wins. No lock, no entry or an unparsable version still reads `unknown`.
- **Adoption: Filament panels count as signed-in pages.** A Filament panel provider (`app/Providers/Filament/*PanelProvider.php`, or a `*PanelProvider::class` listed in `bootstrap/providers.php`) whose panel calls `->login()` or passes a non-empty literal array to `->authMiddleware([...])` (the rule Filament scope already reads) now makes `signed-in-pages` true, even in an app with no routes. A panel with neither, or with a non-literal `authMiddleware()`, does not count, and an open panel is not counted for `public-pages` either. Filament scope now discovers panel providers the same way, so a provider listed only in `bootstrap/providers.php` also scopes its `app/Filament` files.
- **`toast`: the FormStatus exemption resolves a route's controller to its fully qualified class.** `[X::class, 'm']` and `X::class` were already qualified by the route file's `use` imports, aliases and namespace; string actions were not read. Now `'X@m'`, an invokable string and a `Route::controller(C::class)->group()` method get the enclosing groups' literal `namespace` (nested ones joined, a leading `\` or an already-prefixed class left alone), as Laravel's `Router::prependGroupNamespace()` does, and never the file's `use` imports. The class must be declared exactly once under `controllerRoots`, or, when it isn't declared there, exactly once in the file composer's classmap or PSR-4 map gives it. Two controllers with the same short name in different namespaces resolve to the one the route names. A short name nothing imports, a non-literal group namespace, a `namespace()` on the route's own chain, an FQCN declared twice, or any mutating route whose controller can't be qualified keeps the finding.
- **`toast`: resource, `match`, `any`, array-group and controller-group route names no longer block a named-route redirect.** Any unreadable name in the route roots blocks every named-route redirect in the FormStatus exemption. `Route::resource('photos', C::class)` and `apiResource` now register the names, verbs and URIs of Laravel 13's `ResourceRegistrar` (`photos.index|create|store|show|edit|update|destroy`; `apiResource` without `create` and `edit`), honouring literal `->only()`, `->except()`, `->names()`, `->name()`, `->parameters()` and `->parameter()`, nested `photos.comments` and prefixed `admin/photos` names, with the controller as a string action (group namespace applied). A resource `index` or `create` can be a target; `show` and the rest take a parameter or aren't GETs. `Route::match([...])` registers the literal verbs it lists and `Route::any()` all of them; a target may be GET or GET and HEAD. `Route::group(['as' => ..., 'prefix' => ..., 'middleware' => ..., 'namespace' => ..., 'controller' => ...], fn)` arrays are read like their builder forms, so their routes can also be guest. `Route::view()` and `Route::redirect()` names are read, so a duplicate name there is now caught. Still unreadable and still blocking: a non-literal name, `as`, prefix or argument, any other group key, a resource options array, `->shallow()`, `->scoped()` or `->middlewareFor()`, `resources`, `singleton` and `fallback` registrations, `Route::resourceVerbs()` / `resourceParameters()` or a `ResourceRegistrar` reference, and, newly, a macro or any other unknown `Route::` call. Vendor-registered and `$router`-variable routes remain unseen, and a provider's `loadRoutesFrom()` keeps the exemption off.

## 0.11.50 - 2026-10-29

### Added

- **Adoption reads Blade, Livewire and Filament as hand-rolled evidence.** `template-tag` takes an optional `in: ["vue"|"blade", ...]`, defaulting to `["vue"]`, so an existing inventory means what it did; a non-list, empty, duplicated or unknown value is a schema error (exit 2). `in: ["blade"]` reads Blade views under `resources/views` (Livewire and Volt views included), leaving out mail, email and PDF folders, published `vendor/` views, `errors/` and kit-owned files by path. It matches HTML tags and `<x-name>`, `<x-dir.name>` and `<x-dir::name>` components as written, skips `{{-- --}}` comments, `@verbatim`, HTML comments, PHP blocks and echoes, and reads `where`/`except` on static attributes only: `:attr`, an echoed value, `@class`, `@style` and `{{ $attributes }}` match neither. A Blade hit reads `signed-in` or `public` when a route under the signed-in-pages or public-pages reading renders that view (a controller action's `view()`/`View::make`, `Route::view`, a closure, or a Livewire full-page component's `render()`), and `unknown` otherwise; partials and layouts are not followed. `unknown` matches only `scope: any`. Livewire and Filament PHP are read through `class-reference` with `paths`; an `app/Filament/**` hit reads `signed-in` only under a panel provider with `->login()` or a non-empty `->authMiddleware([...])`, else `unknown`. `uses.classes` skips `app/Filament/**`, so Blade and Filament files only ever read hand-rolled. Pattern `ui-page.kit-adoption` says so in a new first step; catalog.json is recompiled.

- **`guestSafeMiddleware`: apps declare middleware that signs no one in, with a reason.** `Configuration::$guestSafeMiddleware` takes `['middleware' => <FQCN or alias string>, 'reason' => <non-empty string>]` entries. The `toast` rule's FormStatus proof treats a declared class like `GuestFormStatus::SAFE_MIDDLEWARE` (in `bootstrap/app.php` and provider group appends, and as `X::class` on a route) and a declared alias like the guest names on a route: `feature:x` matches exactly, `feature:*` matches any parameters. An entry with a missing or empty reason, a non-string middleware, an auth alias (`auth`, `auth.basic`, `auth.session`, `verified`, `password.confirm`, `can`, any parameters, or an alias mapped to an auth class), or a class that is or extends `Illuminate\Auth\Middleware\Authenticate` (read statically), names it in its body, or can't be read, is a `toast` finding and declares nothing.

### Fixed

- **`toast`: a Laravel Fortify guest flow's bound response can flash to a kit `<FormStatus>`.** Fortify registers its routes from `vendor/`, so the FormStatus exemption never found them. An app class bound with the literal `$this->app->singleton|bind|instance(<Contract>::class, <AppClass>::class)` to `Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse` or `PasswordResetResponse` has its `toResponse()` read like an action (`back()` or a literal named-route redirect; `->with()` and top-level `Inertia::flash` keys), and its `->with()` outcome keys pass `flash outcomes through Toastable` when `config/fortify.php` is literal (`prefix`, `middleware`, `guard`, `views`, `paths`) and its `features` list holds `Features::resetPasswords()`, every `fortify.middleware` entry and the app's own setup keep the route guest (`guestSafeMiddleware` included), no app route takes the flow's URI or name, and the landing page, registered by exactly one literal `Fortify::<view>(fn () => Inertia::render('<literal>'))` in an app provider, reads every key through `<FormStatus>`. `back()` lands on the flow's form page; a named redirect may name `login` or `password.request`. With no app view registration and kit's session-ui adopted, kit's own registration in `vendor/tey/kit`'s SessionUiProvider counts when it passes `session('status')` to the page, the response flashes `status` only, and the page renders a bare kit `<FormStatus>` (kit's `Auth/ForgotPassword/Page` does). `EmailVerificationNotificationSentResponse` is sent from behind `auth:<guard>` and is never exempt, nor are failure responses. Its body must be top-level `Inertia::flash` statements and one return, either the redirect or Fortify's own `$request->wantsJson() ? new JsonResponse(...) : <redirect>` (or negated and reversed; the JSON branch is ignored). Anything else, including a non-literal value in those config keys, `expectsJson()`, an `if` form, a `response()->json()` branch or another condition, keeps the finding.
- **Adoption: `uses.classes` skips `app/Livewire/**` too.** kit is Vue-only, so a Livewire class that references a kit class is never adoption evidence, as `app/Filament/**` already was not. Livewire PHP stays app PHP for `class-reference` hand-rolled signals.
- **`toast`: the FormStatus exemption follows a literal named-route redirect.** A guest form that returns `to_route('<name>')`, `redirect()->route('<name>')` or `Redirect::route('<name>')` instead of `back()` passes when the name, as the call's only argument, resolves across the route roots (module routes included, with group `name()`/`as()` prefixes) to exactly one guest GET route with a literal, parameterless URI, whose one literal Inertia page reads every flashed key (`->with()` and top-level `Inertia::flash`) through a kit `<FormStatus>`, as for `back()`. The form's own route is guest-checked as before. A non-literal name, route parameters or any second argument, an unknown or duplicated name, a POST or signed-in target, or any unreadable route name in those files (a non-literal `->name()`, a `Route::group([...])` array, a `resource`, `match` or `any` registration) keeps `redirect must chain ->toast*()`.

## 0.11.49 - 2026-10-29

### Added

- **Adoption signal `class-reference`.** A format-1 inventory may now list `{"kind": "class-reference", "classes": [FQCN, ...], "paths"?: [glob, ...], "min"?: int, "scope"?: "signed-in"|"public"|"any"}` in a fact's `computed.signals` or a surface's `handRolled`. It fires on app PHP that references a listed class at least `min` times in one file: the FQCN written out (`new \Mpdf\Mpdf(...)`, `X::method()`, `X::class`, a type hint), or its `use`-imported short name or alias (`use Barryvdh\DomPDF\Facade\Pdf;` then `Pdf::loadView(...)`). A leading `\` in the inventory is optional, and Laravel facade aliases are not followed. A `use` import with no other reference counts as one reference, as `uses.classes` always counted it. `paths` limits the scan to app PHP files matching at least one glob, read like file-name globs (a glob with `/` is case-insensitive). Kit-owned files and `vendor/` never count. It shares one matcher with `uses.classes`, which now also follows short names and aliases; a file it matched before still matches, with the same evidence line. An unknown key, an empty or non-list `classes`, a non-string or non-FQCN entry, a non-list, empty or non-string `paths`, or an invalid `min` or `scope` is a schema error (exit 2). It replaces the earlier `php-call` idea.
- **`except` on the adoption `file-name` signal.** An optional, non-empty list of globs. A file that an include glob matched is dropped when any `except` glob matches it, with the same glob rules: a glob with `/` matches the path case-insensitively, a basename glob keeps its case. `{"globs": ["*Card.vue"], "except": ["**/Components/AuthenticationCard.vue"]}` skips that one card and still reads every other `*Card.vue`. A non-list, empty or non-string `except` is a schema error (exit 2).

### Fixed

- **`toast`: an array flash no longer slips past `flash outcomes through Toastable`.** `->with([...])` and `Inertia::flash([...])` are now read key by key, as if each key were passed singly: a literal outcome key (`status`, `success`, `message`, `error`, `flash`) is flagged, and literal non-outcome, implicit or integer keys pass. What the rule can't read key by key fails closed when the chain is provably rooted in a redirect or response (`redirect()`, `back()`, `to_route()`, `response()`, `Redirect::*`, `Inertia::*`, or a variable every assignment in the method sets to one of those): a non-literal key, a spread (`[...$data]` or `->with(...$data)`) and a lone non-array argument such as `->with($data)` or `->with(compact(...))`. On such a chain, `->with($key, $value)` with a non-literal `$key` fails closed too; a literal non-outcome key still passes. On a model, a query builder or an unknown variable or method result, such as `Post::query()->with($relations)` or `->with($key, $callback)`, only literal outcome keys are flagged. The FormStatus exemption still applies, to every key in the chain: an array whose keys are all read by a kit FormStatus `:message` on a guest route passes, and one with an unread key is flagged. `session()->flash(...)` and `Session::flash(...)` were already flagged for any key.

- **The FormStatus exemption reads Inertia v3 flash.** A kit `<FormStatus>` now proves a key when its `:message` reads `$page.flash.<key>`, `usePage().flash.<key>`, or `page.flash.<key>` where the script binds `const page = usePage()` (or `let`); `?.` is allowed at every step, and the v2 forms (`flash.<key>`, `$page.props.flash.<key>`, `usePage().props.flash.<key>`, a declared page prop) still pass. `page.value.flash` is not read: Inertia's Vue `usePage()` is reactive, not a ref. kit FormStatus's `flash-key="<key>"` / `flashKey="<key>"` prop, or `:flash-key="'<key>'"`, proves the key too; a bound variable does not. `ui toast` already blanked any kit FormStatus `:message`, so it accepts the v3 paths with no change; a fixture now covers them.
- **`toast`: `Inertia::flash` before a guest `back()` counts as that redirect's flash.** An invokable store controller that ran `Inertia::flash('joined', ...)` and then `return back()` got `must chain ->toast*()` even with a guest page whose FormStatus read the key. The cause was the GET route rule: the page had to be served by the same controller, which an invokable store controller never is. The GET route may now be an action on one class declared exactly once under `controllerRoots`, or `Route::inertia('<uri>', '<literal page>')`. `Inertia::flash('<key>', ...)` and `Inertia::flash(['<key>' => ...])` with literal keys, as top-level statements of the method before the return, now add their keys to the `back()`, so each must be read by a FormStatus; before, a bare `back()` passed with any FormStatus whatever the action flashed. An `Inertia::flash` inside an `if`, loop, `try` or other expression, or with a non-literal key, makes the return unprovable. An outcome key through `Inertia::flash` is still a `flash outcomes through Toastable` finding; a non-outcome literal key never was.

## 0.11.48 - 2026-10-29

### Added

- **README: fixture CI on older PHP or Laravel.** A package that can't `require-dev` tey/standards (PHP < 8.4.1 or Illuminate < 13) runs `bin/standards adoption` from an isolated `tools/standards` Composer project. The README gives the layout, the install and scan commands, and a sample GitHub Actions job (PHP 8.4 on ubuntu-latest, a 10-minute timeout, a Composer cache keyed on `tools/standards/composer.lock`, a loop over the fixtures). The job is `fixtures/CI/adoption-fixtures.yml`, which the suite checks against rule 51 with `bin/standards ci` and against the README byte for byte. The README also says in one line why there is no PHAR yet.

### Changed

- **The kit export snapshot is tey/kit v0.6.11's `@kit/ui` barrel** (kit `974fa4a`), regenerated with `bin/standards kit-exports --refresh`. Adds `FormStatus` and `InputRichText`; nothing removed. `HeaderActions` is not in it, because kit's barrel doesn't export it (Page renders it internally). The snapshot test's fixture is now v0.6.11's barrel. Pattern `ui-page.kit-adoption` lists `FormStatus` and `InputRichText` in its `kit` list, and its layout step now says to pass page header actions to kit Page's `actions` prop (`<Page :actions>`) rather than naming the internal `HeaderActions`. catalog.json is recompiled.
- **Pattern `ui-page.kit-adoption` carries the migration recipe.** `standards:pattern "ui-page.kit-adoption"` now lists the steps in dependency order, shell, then layout, then actions and toast, then forms, then data: the hand-rolled signal each surface reads, the tey/kit feature and components that replace it, and how to verify (the `standards:adoption` row reads adopted with no signals, then `--ci` and `--compliance` pass). It also says what the tool can't see (Blade, Livewire and Filament UI among it) and what to do where kit has no component yet. The leaf stays `draft`: it has no generator.
- **The FormStatus exemption follows the page's component tree.** A guest form's `back()` now also passes when a `.vue` file the page imports, up to three import levels below it, renders `<FormStatus>` imported from `@/components/Kit` (or `Kit/Form`); a kit-owned file counts as the importer, and an import cycle ends the walk. `ui.kit-shell`'s import walker moved to `Checks\VueImports`, which both rules use; ui.kit-shell behaves as before.
- **A named flash shown by FormStatus passes both toast checks.** `back()->with('<key>', ...)` or `->with(['<key>' => ...])` on a provably guest route passes when a `<FormStatus>` in the page tree binds `:message` to `flash.<key>`, `$page.props.flash.<key>`, `usePage().props.flash.<key>` or a page prop declared as `<key>`. The `flash outcomes through Toastable` check accepts `status` and the other outcome keys under the same proof, and `ui toast` no longer counts a kit FormStatus `:message` binding as loose flash text. A key that is set but not read, or a non-literal key, still fails. Fortify's vendor responses were never flagged, so no Fortify exemption was needed.

### Fixed

- **`standards:adoption`: route analyses follow route files a group includes.** A group whose callback `require`s or `include`s another route file, or `->group(base_path('routes/x.php'))` / `->group(__DIR__.'/x.php')`, now applies its middleware and prefix to that file's routes, through chains of includes, with loops cut off. An auth group that requires `routes/app.php` with `Inertia::render` pages makes `signed-in-pages` true, and those routes are no longer `public-pages`; under an `api` group they never count. Only literal paths (`__DIR__.'/…'`, `base_path('…')`, a quoted string) are resolved; a non-literal include is not read and is reported as a warning (a blind spot).
- **`standards:adoption`: non-UI libraries are never UI gaps.** A new `Lists::NON_UI` (`Lists::VERSION` 3) holds axios, ky, ofetch, uuid, nanoid, qs, query-string, crypto-js, js-cookie, pusher-js, laravel-echo, socket.io-client, ziggy-js, @inertiajs/\*, vue, vue-router, pinia, vuex, @vueuse/core, mitt, zod, yup, lodash and lodash-es. Neither the dependency nor a component's import of one makes a gap. Date libraries stay gaps, since a kit surface may cover date display.
- **`standards:adoption`: the component gap key is case-insensitive.** Component gaps are keyed by lower-cased component name, so `BreadCrumbs.vue` and `Breadcrumbs.vue` are one gap entry. It keeps the first-seen path as its subject, and its new `files` field and blocking evidence list every file. A gap allowlist entry still targets that subject.
- **`standards:adoption` and `bin/standards adoption`: a `{kind: rule}` signal that can't run is skipped instead of exiting 2.** When the standards process cannot load Pest, pest-plugin-arch or nikic/php-parser (the `Architecture checks require…` condition, now `Conformance::missingDependencies()` and a typed `Tey\Standards\RuleUnavailable`), the plain report records the signal in the row's new `skipped` list (`[{signal, kind: 'rule', rule, reason}]`, additive to format 1), lets the surface's other signals decide the row, shows a `skipped [n]` marker with a footnote, and exits 0. `--ci` and `--compliance` still exit 2, naming the surface, rule and reason. Any other rule failure still exits 2. Before, kit's fixture CI, which runs `vendor/bin/standards` without Pest, exited 2 on any surface with a `ui.kit-shell` signal.

## 0.11.47 - 2026-10-29

### Fixed

- **`standards:adoption`: a hand-rolled signal wins even when the package or feature isn't installed.** The status order is now n/a, then hand-rolled when a signal fires, then missing when not installed, then adopted and the rest as before. Before, an uninstalled package read every applicable row `missing` and dropped the signal evidence, so a legacy app showed no hand-rolled demand at all.
- **`standards:adoption`: path globs match page-path segments case-insensitively.** A `file-name` glob with a `/` such as `resources/js/pages/Auth/**` now also matches `resources/js/Pages/Auth/Login.vue` (the Jetstream/Breeze layout), and any other segment likewise; basename globs stay case-sensitive.
- **`standards:adoption`: route analyses read module route files.** `signed-in-pages`, `public-pages`, `auth-routes`, `mcp-server`, `settings-routes`, `search-route` and `destructive-routes` now read the configuration's `routeRoots` (as rule 55 does) and the `app/Modules/*/routes`, `app-modules/*/routes` and `modules/*/routes` layouts, not only `routes/*.php`. A modular app's `Route::delete`, settings and search routes were invisible, so the surfaces they gate read n/a.
- **`standards:adoption`: `signed-in-pages` no longer fires on API routes.** It counts only an auth-middleware route statement or group that renders a page (`Inertia::render`, `inertia()`, `view()`, `Route::inertia`/`Route::view`, or an app controller whose class renders one). `routes/api.php`, an `api` middleware group and an `api/` prefix never count. Before, `routes/api.php` with `auth:sanctum` turned on every signed-in surface.
- **`standards:adoption`: Laravel Mix and webpack-era build tooling is not a library gap.** The tooling list (`Lists::VERSION` 2) adds laravel-mix\*, any `*-loader`, webpack\*, @babel/\*, @vue/compiler-sfc, vue-template-compiler, vue-eslint-parser, globals and cross-env, and widens eslint, prettier and postcss to prefixes. A leading `*` in the list is a suffix match.
- **`standards:adoption`: Storybook files are excluded from every signal, fact and gap scan.** `*.stories.*`, anything under `.storybook/`, and a lowercase `stories/` folder outside `pages/` (a component library's story set). A story file had fired `has-page-actions` and a shell signal on its own.
- **`standards:adoption`: two causes of facts that never fired.** A `vue-root` signal's `requires.components` globs now match a kebab-case tag through its PascalCase form (`<primary-button>` matches `*Button`), which `has-page-actions` needs on apps that write kebab-case tags; and app PHP includes `app-modules/`, so a module's `Team` model counts for `workspace-model`. The README lists the Blade, Livewire and Filament blind spot.
- **`tenant-aware` no longer treats tey/kit's `HasWorkspaces` as a tenant scope.** The trait-name pattern matched `HasWorkspaces`, the user model's memberships and team roles, so every User query was reported as tenant work. Kit's non-scoping traits `HasWorkspaces`, `HasWorkspace`, `IsKitWorkspace` and `GuardsStaleWrites` are now excluded by name. Every other tenant- or workspace-named trait detects as before (`BelongsToWorkspace`, kit's scoping trait `Tey\Kit\Features\Workspaces\Concerns\BelongsToWorkspace`; `WorkspaceScoped`, `ScopedToWorkspace`, `BelongsToTenant` and the like), and a model using `HasWorkspaces` with a scoping trait is still scoped.
- **Rule 21 skips `response negotiation` on a vendor-parent override under the same conditions as the name allowance.** A public method whose parent resolves under `vendor/` through composer's `autoload_classmap.php` or `autoload_psr4.php`, where that parent or a vendor ancestor declares the same-named method (`authorize()` on a controller extending Passport's `AuthorizationController`), may branch its response on `wantsJson()`, `expectsJson()`, `ajax()` or `acceptsJson()`. It reuses rule 21's resolver. An app-owned parent, an unresolvable parent or a vendor parent without the method still fails, and every other body check (validation, persistence, multiple operations) still applies to the override.
- **`bin/standards adoption` runs `{kind: rule}` signals on a bare tree.** Without `tests/Arch/configuration.php` a `rule: ui.kit-shell` signal exited 2 because the rule needed a Configuration. It now runs on the same default configuration the CLI already falls back to (`App::bare()`, base set to `--base`, frontend under `resources/js`). A tree that has its own configuration is read as before.

## 0.11.46 - 2026-10-29

### Added

- **`standards:adoption`: `template-tag` signals take optional `where` and `except` attribute filters.** Each maps a static attribute name to a list of literal values; `where` counts a tag only when every named attribute is static with a listed value, `except` drops it when any named static attribute has one. A bound (`:type`, `v-bind:type`) or missing attribute satisfies no `where` and triggers no `except`. Both compose with `min` and `scope`, and a malformed filter fails closed as a schema error. This reads tey/kit's reworked `form.inputs` (`except: {type: [hidden, search, file]}`) and `form.files` (`where: {type: [file]}`) surfaces.
- **`bin/standards adoption --base=<dir> --inventory=<file> [--json]`: the adoption scan without Laravel**, for bare fixture trees. It uses the tree's `tests/Arch/configuration.php` or the default configuration, exits like `standards:adoption` (2 on usage, an unreadable inventory or a schema error), and its JSON rows also carry `surface`, `facts` and `row`, the fields of a package fixture's `expected.json`.
- **The toast rule accepts kit's `<FormStatus>` on a guest form.** A mutation action on a provably guest route (literal routes with only `web`, `guest`, `signed`, `throttle` or `precognitive` middleware) that returns `back()` needs no toast when the same URI's single GET route on the same controller renders one literal Inertia page that imports `FormStatus` from `@/components/Kit` (or `@/components/Kit/Form`) and renders `<FormStatus`. It also needs a parsable `bootstrap/app.php` whose `withMiddleware` adds only allowlisted classes (`HandleInertiaRequests`, kit's `PrepareKitRequest`, `AddLinkHeadersForPreloadedAssets`) to `web`, any group or globally, and app providers that neither wrap nor register routes nor push other middleware to a group. A signed-in route, an unresolvable page, a page without it, or any setup it cannot read still needs the toast. README lists the resolution and its blind spots.

### Fixed

- **File-scanning rules skip Vite build output and git-ignored paths.** `styling.pure-tailwind` scanned an app's gitignored `public/build/` and reported the bundled CSS of its dependencies. One shared helper (`Tey\Standards\Ignored`) now drops `public/build/` and `public/hot` always, and in a git work tree every path `git check-ignore` reports (a tracked file under an ignored pattern is still scanned). Without git it reads the root `.gitignore` statically. It is applied by `Source::files()` (every PHP and frontend rule built on it, such as `php-tag`, Conformance and the UI rules), `styling.pure-tailwind`, `ui.kit-shell`, the MCP route scan, `tenant-aware`'s migration scan, the Cruddy guard and the `standards:adoption` scanner.
- **`styling.pure-tailwind` accepts a conditional `:style` of custom properties.** A ternary, nested ones included, passes when every branch is an object literal with only quoted `'--x'` keys, `{}`, `undefined` or `null` (`color ? { '--avatar-color': color } : undefined`). A non-custom property, a variable or a call in any branch still fails, and `&&`/`||` forms still fail as before.

### Changed

- **The reusable `standards.yml` check name is a documented, tested contract.** Its job id stays `standards` with no `name:` key, so a caller's required check reads `Standards / standards`. README documents it, and a test parsing the workflow fails if the job id changes or the job gains a `name:`.

## 0.11.45 - 2026-10-29

### Added

- Optional rule `ui header-actions` and the `ui-page.header-actions` leaf: a page header shows at most one primary and three visible actions (tey/kit 0.6.9 `priority`). It reads a page ViewModel's literal `actions()` or `pageActions()` and `#actions` slots with more than three controls. Enable it in `optionalRules`.
- **`standards:adoption`: a per-package report of kit (and other package) surfaces, each adopted, hand-rolled, missing, n/a or exempt, plus gaps.** It reads every installed `vendor/*/*/resources/adoption/surfaces.json` and any `--inventory=<path>` (which may only add packages the app doesn't install under `--ci` and `--compliance`; format 1, validated by hand against tey/kit's schema, failing closed with exit 2 on anything unknown), computes each inventory fact from its `computed` block (one of nine route and model analyses, or signals), and reads each surface in this order: n/a from `applies`, missing when its feature isn't installed, hand-rolled when a signal fires (it wins over `uses`; `{kind: rule}` reuses ui.kit-shell's findings), adopted when a `uses` matches in an app-owned file (kit-owned files never count), hand-rolled through a `replaces` mapping, else missing. Gaps list app components outside pages/ that import a third-party library or carry a generic name, and package.json libraries, that no surface `replaces`; the lists are versioned in `src/Adoption/Lists.php`. Exemptions are allowlist entries `adoption.<composer>.<surface-id>` (or `adoption.gap`) with a reason and an expiry. `--ci` fails on any unexempted hand-rolled, missing or gap row (a missing `new` surface only warns in its release), `--compliance` fails on any hand-rolled, missing, exempt or gap row (zero exemptions), and both list every blocking item with its `file:line` evidence, in a stable order. `template-tag` never counts `<input type="hidden">`. `--json` is format 1 (README). Pattern `ui-page.kit-adoption` (draft) carries the recipes.
- **The reusable `standards.yml` workflow takes optional `runs-on` (default `ubuntu-latest`) and `timeout-minutes` (default `15`) inputs.** Both defaults match the previous hard-coded job, so existing callers are unchanged.

### Fixed

- **Rule 21 allows a public controller method that overrides a vendor parent's method of the same name** (for example `authorize()` on a controller extending Passport's `AuthorizationController`). The parent must resolve through `vendor/composer/autoload_classmap.php` or `autoload_psr4.php` to a file under `vendor/`, and it (or a vendor ancestor) must declare that exact method; an unresolved parent, an app-owned parent, a vendor parent without the method or a differing name still fails.
- **The toast rule skips off-site redirects.** `redirect()->away(...)` and `Redirect::away(...)` need no toast when the target is provably another host: an absolute http(s) literal not on the app's `APP_URL` host, a string built from such a literal prefix, or a variable assigned once to one. `Inertia::location(...)` is not a redirect. A relative path, the app's own host, `url()`, `route()`, `config('app.url')` or any value the rule cannot prove external still needs the toast, as do internal `redirect()->route/back/to`.
- **The `security` preset accepts `unserialize()` restricted by a literal `allowed_classes`**: `['allowed_classes' => [Foo::class, ...]]` or `['allowed_classes' => false]`. No options, `true`, a variable options array or `allowed_classes`, a spread, or other keys only still fail, and so does any file with one such call.
- **`tenant-aware` accepts a command scoped to one tenant by an argument or option.** `handle()` resolves it with `findOrFail`, `firstOrFail`, or `find` plus a null check that returns, throws or aborts, then does all its work inside `$tenant->run(fn …)` or `execute(fn …)`. Work outside the callback (any statement but argument reads, the lookup, the check, plain output and the call), an unchecked `find`, a nullsafe `?->run`, or a tenant from anywhere else still fails. Spatie's `TenantAware` trait is still accepted.
- **Rule 51 accepts a job calling the standards reusable workflow.** GitHub rejects `timeout-minutes` on a `uses:` job, so for `teylabs/standards/.github/workflows/standards.yml@<any ref>` the rule now reads `with.timeout-minutes` and `with.runs-on` instead. A missing `with.timeout-minutes` passes on the bounded 15-minute default; zero, negative, fractional or non-numeric values fail. Other `uses:` jobs and normal jobs are judged as before.
- **Rule 51 now validates a job's own `timeout-minutes`**, not just its presence, with the same check as the reusable workflow's `with.timeout-minutes`: it must be a positive whole number, so `0`, negatives, fractions and text fail. A `${{ … }}` expression cannot be checked statically and passes, in either place.

### Upgrading

- A job with `timeout-minutes: 0` or a non-numeric value now fails rule 51.

## 0.11.44 - 2026-10-29

### Fixed

- styling.pure-tailwind no longer reports top-level Tailwind directives such as `@source` (module folders) as at-rules outside @theme.

## 0.11.43 - 2026-10-29

### Fixed

- ui.kit-shell's account-menu signal now matches Menu-prefixed component names such as UserMenuContent. A `User`, `Account` or `Profile` name may carry a PascalCase suffix after `Menu` (`UserMenuContent`, `UserMenuTrigger`, `AccountMenuItems`) or a kebab-case one (`user-menu-content`); `Dropdown`, `Nav` and `Navigation` are unchanged, and names without that prefix (`NavigationMenu`, `MenuButton`) still do not count.

## 0.11.42 - 2026-10-29

### Added

- **Rule `ui.kit-shell`: an app that adopted tey/kit's `shell` feature renders its signed-in pages in kit's Workspace Layout, not its own header.** It is active only when `config/kit.php` lists `shell` (or `session-ui`) in `features`, or, with that key absent or null, an installed `tey/kit:shell` (or `tey/kit:session-ui`) lineage record exists; otherwise it reports nothing. It fails when `app.ts`'s `layout:` option or a persistent `.layout` default in `resolve` returns an app-owned `.vue` layout that does not render kit's `pages/Workspace/Layout.vue` (directly or through app wrappers, three levels deep), and when an app-owned `.vue` file has a `<header>` or `<nav>` holding a sign-out, an account or user menu, or a workspace switcher. Public, guest and focus surfaces (kit's PublicShell and GuestShell, and app files named for them), kit-owned files, page components, page-local sub-navs and files that wrap kit's Layout pass. It is static and conservative: a resolver it cannot read is not flagged, and the README lists what it cannot see. Findings carry `file:line`. Pattern `ui-page.shell` (draft) carries the fix recipes; `standards:pattern "rule ui.kit-shell"` resolves to it.

### Upgrading

- ui.kit-shell is a required rule for apps that adopted kit's shell; signed-in pages on an app-owned layout or header get findings. Move to kit's Workspace Layout or allowlist each with a reason and an expiry.

## 0.11.41 - 2026-10-29

### Added

- **Pattern `ui-page.styling`** (draft) carries the rule's fix recipes; `standards:pattern "rule styling.pure-tailwind"` resolves to it.
- **`standards:pattern "rule <key>"` resolves by rule.** The intent `rule <key>`, which every finding's fallback hint names, now answers with the leaves whose `checks` run that rule, before falling back to keyword search. A test lists the rules with no such leaf yet, so a new rule must ship one.
- **Rule `styling.pure-tailwind`: app UI styles with Tailwind classes and `@theme` tokens, not its own CSS.** It fails on a `<style>` block in a `.vue` file, a `style="..."` attribute in a `.vue` or Blade template, a `:style` binding that sets anything but CSS custom properties, and a `.css` file with selector rules beyond Tailwind's directives (`@import`, `@theme`, `@source`, `@plugin`, `@utility`, `@layer`), `@font-face` and `--token` declarations on `:root` and `.dark`. Kit-owned files (the Kit tree, and unedited files tey/mod records), Filament theme CSS and published views under `resources/views/vendor/` are not scanned. `:style="{ '--x': value }"` is the documented way to bind a server value. A file it cannot read or parse is a finding. Findings carry `file:line`. The rule is required, not opt-in.

### Upgrading

- styling.pure-tailwind is a required rule; on bump, apps with <style> blocks, inline styles or custom CSS classes get findings. Fix them or allowlist each with a reason and an expiry.
- **Apps may see new `styling.pure-tailwind` findings** on their own `.vue`, Blade and `.css` files. Fix them rather than allowlisting: replace `<style>` blocks and `style="..."` with Tailwind classes, move shared values to `@theme` tokens (or `:root`/`.dark` custom properties), use `@utility` for a reusable compound, and bind a dynamic value as a custom property (``:style="{ '--progress': `${p}%` }"`` with `class="w-(--progress)"`). Where styling has to stay for now, add an allowlist entry with `rule: 'styling.pure-tailwind'`, the finding's target and check, a `reason` and an `expires` date.

## 0.11.40 - 2026-10-29

### Fixed

- **No rule scans Laravel's generated `bootstrap/cache/` any more.** Laravel rewrites `bootstrap/cache/services.php` on every boot, and it names every provider, so 0.11.39's `no-dev` parent-guard skip never applied in a booted app: the manifest counted as an unguarded reference. `Source` now leaves out `bootstrap/cache/` for every scan (`no-dev`, its parent-guard check, and the operator rule's `bootstrap` scan). A real reference in `bootstrap/app.php` or `bootstrap/providers.php` still counts.

## 0.11.39 - 2026-10-29

### Fixed

- **`no-dev` accepts an app provider registered only behind `class_exists` of the dev class it extends.** An app's own provider that extends a development package's provider (spatie/typescript-transformer's, say) and uses its classes was reported once per dev reference, even though `bootstrap/providers.php` registers it only under `class_exists(<the parent>::class)`. Such a class's file is now skipped when every reference to the class is a registration in `bootstrap/providers.php`, in the true branch of `class_exists(D::class)`, and D is a development class the file itself extends or references. It fails closed: a registration anywhere else (`config/app.php`, a `register()` call, the class name as a string), a guard on an unrelated or non-development class, the else branch, or no registration at all, and the file is checked as before.

### Upgrading

- Apps can drop the `no-dev` ratchet or allowlist entries for a provider guarded by its dev parent.

## 0.11.38 - 2026-10-29

### Added

- **Rule `tenant-aware` takes an explicit landlord opt-out, `Configuration::$landlordCommands`.** A provisioning command that runs before any tenant exists (creating the first owner, sending an invite) cannot use `TenantAware`, so the rule failed it. Declare it as `landlordCommands: [CreateOwnerCommand::class => 'reason']` and it is no longer required to be `TenantAware`. The rule still fails closed: nothing is skipped implicitly, an empty or blank reason is a finding and leaves the command checked, a class that is not a command in the source roots is a finding, and so is a declared command that also uses `TenantAware`. It is a configuration list rather than an attribute, so it works whether the app requires tey/standards in production or only in development.
- **The package ships `docs/schemas/mcp-capabilities.schema.json`,** the capability declaration schema with the `uiOnly` fix below, for apps that validate their rule 55 manifest with a JSON schema.

### Fixed

- **The MCP capability schema accepts a minimal `uiOnly` entry.** The schema apps vendored required `kind`, `ui`, `domain`, `mcp`, `tests` and `variants` on every capability, so the `uiOnly` entry the README describes (and `standards:make` writes) failed an app's schema test although rule 55 accepted it. Each capability is now one of two shapes: a full capability, or a `uiOnly` entry requiring `id`, a non-empty `uiOnly` reason and a non-empty `routes` list. A `uiOnly` entry with a blank reason or no routes, and a full capability missing a section, still fail.
- **`descriptors`, `ui plus`, `ui dropzone` and `ui toast` no longer scan the kit's own files.** 0.11.36 skipped `resources/js/components/Kit/` for `ui new-tab` only, so `ui dropzone` still flagged the kit's `Form/FileInput.vue`. All five rules now share one ownership check, which also skips a file tey/mod's installed lineage records (`.mod-maintenance/installed/*.json`, or the older `installed.json`) list as generated, such as the kit's `resources/js/pages/Workspace/Settings/Members/Page.vue`, while its contents equal the recorded bytes. An edited generated file, and the same code anywhere else, is still checked.
- **Rule 19 no longer flags a trait that uses `InteractsWithMedia`.** A trait cannot implement `HasMedia`, so "media model must implement HasMedia" fired on it with no possible fix. Traits are skipped; a class that uses the media trait, directly or through such a trait, without `HasMedia` still fails.
- **`no-dev` no longer flags a dev-only provider registered behind `class_exists` for that same class.** `...(class_exists(X::class) ? [X::class] : [])`, a ternary or `if` on `class_exists(X::class)`, and `array_filter([...], class_exists(...))` in `bootstrap/providers.php` are accepted, as the `providers` rule already accepted them, and so is the class's `use` import when every reference to it is guarded. An unguarded reference, a guard on another class or a reference in the else branch still fails.

### Upgrading

- Apps that vendor the capability schema can replace their copy with `vendor/tey/standards/docs/schemas/mcp-capabilities.schema.json`, and drop any workaround that padded `uiOnly` entries with placeholder sections.
- Apps can drop the ratchet or allowlist entries they carry for `ui dropzone`, `ui plus`, `ui toast` or `descriptors` on files under `resources/js/components/Kit/`, and for `descriptors` (or another of those rules) on unedited kit-generated pages that tey/mod records. The entries then go stale.
- Apps can drop the rule 19 entries for traits that use `InteractsWithMedia`, and the `no-dev` entries for providers registered behind `class_exists` of the same class.
- Declare landlord provisioning commands in the trailing `landlordCommands` argument of `Configuration`, each with the reason it runs outside any tenant, and drop the `tenant-aware` allowlist entries that covered them. Keep the allowlist (with an expiry) for cross-tenant admin commands that are debt rather than design.

## 0.11.37 - 2026-10-29

### Added

- **`ui-page.public-legal` has a recipe**: the kit's PublicShell, PublicMeta and Public/Markdown page, as a `draft` leaf with its rules (no generator yet, so not `ready`). It answers "marketing, product or legal (privacy, terms)" and replaces the `gap` it was.

## 0.11.36 - 2026-10-29

### Fixed

- **`ui new-tab` no longer flags the kit's own components or a kit component without rel.** The rule read each tag on its own, so a kit `Button` with `target="_blank"` and no `rel` failed although the Button renders `rel="noopener noreferrer"` itself, and tey/kit's `Table/RowActions.vue` failed on its menu's new-tab link, which the kit labels by the action label rather than an icon. A tag whose component the file imports from the kit (`@/components/Kit`, a path under it, or `@kit/ui`; type-only imports excluded) now satisfies the `noopener` half; the external icon is still required. Files under `resources/js/components/Kit/`, the kit's copy that `kit:update` replaces, are no longer scanned. A plain `<a target="_blank">` or a non-kit `Button` without `rel` still fails.

### Upgrading

- Apps can drop the ratchet or allowlist entry they carry for `ui new-tab` on `resources/js/components/Kit/Table/RowActions.vue`.

## 0.11.35 - 2026-10-29

### Fixed

- **`boost` no longer fails a fresh checkout or CI because generated skills are missing.** Laravel Boost writes skills into gitignored agent directories per checkout, so the rule failed wherever `boost:install` or `boost:update` had not yet run. A required skill absent from every `boostSkillRoots` directory now passes when `boost.json` lists it under `skills`, or when a Composer `post-install-cmd`, `post-update-cmd` or `post-autoload-dump` script runs `boost:update` or `boost:install`. Skill files that are present are still checked, and an absent skill nothing regenerates is still reported, now with a hint to commit it or generate it per checkout.

### Upgrading

- Apps that allowlisted `boost` findings for missing skills can drop those entries once `boost.json` lists the skills or a Composer hook runs `boost:update`; the entries then go stale. The finding text is unchanged, so entries for skills that are still missing keep matching.

## 0.11.34 - 2026-10-29

### Added

- **Catalog leaf `mail-notifications.intake` for inbound email**, ready with the Bakery's `mod:butter/email-intake {Name}` recipe. The mail-notifications branch reaches it through a new answer, "Receive email into the app". Its rules cover a verified provider signature (Svix-style HMAC-SHA256 with a 300-second tolerance), idempotent message ids, queued extraction into a draft a person reviews, no PII in logs, and the webhook's rule 55 declaration.

### Changed

- **`data-actions.document` is ready.** It is built with the Bakery's pdf-reports recipe. Its summary and rules now name the generated policy's 403 test, and sending or attaching the PDF is still marked as not covered.
- **`mcp.agent-docs` is ready, with the Bakery's `mod:butter/agent-docs {Name}` recipe.** It serves a public `/llms.txt` index built from the `agent-docs.features` registry, plus the registry validator and the CI drift check. The leaf no longer claims rule 55, because the capability manifest and parity guard belong to `mcp.write`.
- **A ready catalog leaf needs a `make` or a `recipe_make` command**, so a leaf that only the Bakery generates can be ready. Its `preferred_make` is null when the recipe package is not installed.

## 0.11.33 - 2026-10-29

### Added

- **New opt-in rule `destructive-db` checks that a service provider prohibits destructive database commands outside testing.** A `migrate:fresh --env=testing` with no `.env.testing` silently falls back to `.env` and wipes the local database. Listed in `Configuration::optionalRules`, the rule requires a service provider's `boot()` to call `DB::prohibitDestructiveCommands(...)` with a guard that is true outside testing, such as `! $this->app->runningUnitTests() && ! config('database.allow_destructive')`. A missing call, a bare call or `true` (which blocks `RefreshDatabase` too), a production-only guard and `env()` in the guard are reported. A deliberate local reset uses a one-off `ALLOW_DESTRUCTIVE_DB=1 php artisan migrate:fresh`, read through a config key; the README explains why the flag never goes in `.env`. Off by default, so existing apps see no change.

## 0.11.32 - 2026-10-29

### Fixed

- **Rule 55 no longer passes mutating routes the capability manifest never declares.** It checked only the actions listed in `docs/mcp-capabilities.json`, so a POST, PUT, PATCH or DELETE route with neither an MCP capability nor a UI-only declaration passed silently. It now parses the route files under `routeRoots` (module routes included) and reports every undeclared mutating route against its file and line, with its method, URI, name and controller action. A capability covers routes through a new optional `routes` list (route names or `"METHOD /uri"`), and a capability marked `"uiOnly": "<reason>"` covers routes that stay out of MCP; a `uiOnly` without a reason is reported. Unparseable route files, non-literal URIs and an empty `routeRoots` are reported rather than passed. Auth, framework and broadcasting routes are excluded by the new trailing `Configuration::mcpRouteExclusions` (default `McpParity::ROUTE_EXCLUSIONS`), as are webhook routes with signature middleware; vendor routes are never scanned. An app with no manifest still gets only the missing-manifest finding.

### Changed

- **`standards:make` now writes capability entries to `docs/mcp-capabilities.json`** for every mutating route it generates (crud, workbench, settings-section, webhook, including modular hosts): in the `routes` of an existing `<table>.write` capability for `crud --mcp`, otherwise a `uiOnly` placeholder `generated.<unit>.<name>` with the reason `generated: confirm or map to an MCP tool`. The merge is idempotent, and a host without a manifest is left untouched. A downstream scaffold whose drift test mirrors `standards:make` output will see the manifest change.
- Rule 55 also reports a capability `routes` entry that no route file defines.

### Upgrading

- Apps with a capability manifest will see new rule 55 findings, one per undeclared mutating route. Declare each route in the `routes` of the capability whose MCP tool covers it, or in a capability marked `"uiOnly"` with the reason it stays out of MCP. Extend `mcpRouteExclusions` for app-specific framework routes, or allowlist a finding with a reason and expiry.
- When `standards:make` adds capability entries, it rewrites `docs/mcp-capabilities.json` as pretty-printed JSON with 4-space indents, so an existing manifest in another style may be reformatted. Review the diff, and commit the reformat on its own if you want a clean history.

## 0.11.31 - 2026-10-29

### Changed

- **Kit export snapshot refreshed to tey/kit v0.5.22** (`standards kit-exports --refresh`), adding `ActivityStream`. The snapshot test's fixture is now v0.5.22's barrel (`fixtures/KitExports/index-v0.5.22.ts.stub`) and expects it.

## 0.11.30 - 2026-10-29

### Fixed

- **`standards:allowlist --stamp-expiry` stamps one-line entries** (`['rule' => …, 'date' => '…']` on one line), straight after the date pair. An entry with no literal date to stamp after is now skipped and listed (`skipped` in `--json`) instead of aborting the whole run.
- **`standards:allowlist` without `tests/Arch/configuration.php`** no longer emits a PHP warning while it looks for the allowlist path.

- **An allowlist entry for an advisory goes stale.** Once an `operator` or `integrations` advisory stops firing, its entry is reported stale (`standards:check`) and fails the Pest ratchet, as a findings entry does. While it fires, an allowlisted advisory is acknowledged and no longer repeated.
- **`operator` false positives:** a command the scheduler runs (`Schedule::command(...)`/`$schedule->command(...)`, by class or by name, in the source roots, `routes` or `bootstrap`) is not reported, and ConfirmableTrait's `confirmToProceed()` counts as a production guard.

### Changed

- **`js-imports` hints the parent's range for a transitive package.** An undeclared import of a package that a declared one depends on (`@inertiajs/core` under `@inertiajs/vue3`) gets a hint naming that range, the npm `overrides` alternative and `npm ls <package>`. Two copies of `@inertiajs/core` break vue-tsc.

### Documentation

- **Pre-push and a global `core.hooksPath`:** `standards:install` writes no pre-push hook when `core.hooksPath` is set outside the repository, globally included. It prints the line to add instead; the README says why and how to find the setting.

## 0.11.29 - 2026-10-29

### Fixed

- **`integrations` follows one webhook delegation.** A webhook route whose invokable controller calls an injected handler (`$handler->handleWebhook(...)` on a typed parameter or property) no longer reports "does not go through a signature validator" when that handler's called method verifies (it wraps `(new VerifyWebhookSignature)->handle(`, say) or the handler extends a verifying controller. A subclass of Cashier's `WebhookController` counts as verified, since it inherits the middleware. A delegated handler that doesn't verify is still reported.

### Documentation

- **Helper or feature roots and `preset laravel`** (README, "A modular app's configuration"). An `app/Helpers/*` layout's models, requests and controllers are left out of the stock Laravel preset by adding `App\Helpers` to `presetIgnores` (since 0.11.11). The README gives the trade-off (the whole preset, with placement left to rule 20) and the stale-allowlist cleanup.

## 0.11.28 - 2026-10-29

### Upgrading

- **`standards:preflight --strict` on a Cloud managed queue now fails `queue.failed-store`** until the post-deploy check covers both failed-job stores and `PREFLIGHT_QUEUE_FAILED_STORE_CHECKED=true` is set.

### Added

- **Preflight `queue.failed-store`** (advisory). On a Laravel Cloud managed queue (driver or connection `cloud`, or a committed Cloud config naming a managed queue), failed jobs never reach `failed_jobs`. The check names both stores and their commands (`php artisan queue:failed` and `cloud managed-queue:failed-jobs <env> --json -n`). It exits 1 only under `--strict`, until `PREFLIGHT_QUEUE_FAILED_STORE_CHECKED=true` declares a post-deploy check that reads both. Other queues pass. "Verify after deploy" now says "0 failed jobs" means every store.

### Changed

- **A kit newer than the snapshot is an advisory, not a warning.** When the installed kit's exports are a superset of the snapshot, `standards:check` and `standards:pattern` print `Advisory: the pattern catalog's kit snapshot is older than the installed tey/kit (new: …)`. A kit missing snapshot components still warns.
- **A weekly workflow opens the snapshot refresh.** `.github/workflows/kit-snapshot.yml` compares the latest tey/kit release's barrel with the snapshot and opens (or updates) one issue with the refresh commands.

### Fixed

- **`standards:install --dry-run` dry-runs the whole install.** Without `--extract` the flag was ignored and the install wrote skills, hooks and `tests/Arch/configuration.php`. Now every write goes through one place: a dry run lists each file it would write (`created` or `modified`) and writes nothing, and `--json` prints `{dry_run, installed, files}`.
- **`preset security` leaves seeders and factories out.** `rand()`/`mt_rand()` there make fake data. New `Configuration::$securityExemptRoots` (default `database/seeders`, `database/factories`); app code stays checked.
- **The kit export snapshot is tey/kit v0.5.13's barrel**, which adds `Badge`, `EmojiTray` and `RadioCardGroup`.

## 0.11.27 - 2026-10-28

### Fixed

- **`versioned-writes` skips migrations:** any file under a `migrations` directory (`database/migrations`, a module's `Database/Migrations`, kit migration stubs). A data backfill in a migration, which may predate the version column and runs once outside the stale-guard flow, is no longer reported. The same write in app code still is.

## 0.11.26 - 2026-10-28

### Upgrading

- **New rule `versioned-writes`,** on in apps with a versioned model (a trait named `Versioned`, `HasVersion` or `OptimisticLock`, or `Configuration::$versionedModels`). A query-builder write that skips the version bump now fails the gate. Bump it in the write, write through the model instance, or allowlist it with a reason and an expiry.

### Added

- **Rule `versioned-writes`** (README): a builder `update`/`upsert`/`increment`/`decrement` on a versioned model's query, or on `DB::table('<its table>')`, must set the version column (`DB::raw('version + 1')` or a value). Instance writes, which run the model events, aren't reported.
  - Findings give the file, the line and a fix.
  - New `Configuration::$versionedModels` and `$versionColumn` (default `version`).

## 0.11.25 - 2026-10-28

### Fixed

- **The `descriptors` rule no longer flags Tiptap's `editor.can().undo()`.** `can(`/`cannot(` now counts only as a bare call (`can('x')`, `$can(`) or on an auth-shaped receiver (`user`, `auth`, `$page.props.auth…`, `page.props.auth…`, `permissions`, `gate`, `policy`). A method on any other object (`editor.can()`, `chain.can()`) isn't flagged.

## 0.11.24 - 2026-10-28

### Fixed

- **The `descriptors` rule no longer flags ARIA or domain roles.**
  - The bare comparison `role === …` matched an ARIA role (`el.role === 'textbox'`, `role: 'textbox'` in an editor config) and a domain role (`FeedRole`, `node[role]`, `item.role === 'object'`), giving five false positives in one client app.
  - A role or permission comparison is now flagged only against a known role name (`owner`, `admin`, `member`, `editor`, `viewer` and the like), in either order.
  - The other auth-shaped checks are unchanged, and `cannot(` and `hasAnyRole(`-style helpers are now caught too.

## 0.11.23 - 2026-10-28

The same change was first tagged v0.11.21, out of order after v0.11.22. Composer resolves 0.11.22 over it, so take 0.11.23.

### Changed

- **The kit export snapshot is tey/kit v0.5.4's barrel**, which adds `DescriptionList` and `EmptyState`. The pattern catalog uses them:
  - `ui-page.show` gains a "fields" slot: DescriptionList, the record's fields as a real `dl`, with copy for an id or key;
  - `ui-page.external-sync` gains a "not linked" EmptyState, offering Link;
  - `ui-page.live-console` gains a "no session" EmptyState (compact inside a panel), and both leaves' empty-state rules name it.

## 0.11.22 - 2026-10-28

### Changed

- **The PDF report leaf (`data-actions.document`) has a recipe:** the Bakery's `mod:butter/pdf-reports {Name}`. It's now `draft`, not `gap`.
  - Its rules: render through the Renderer contract (mPDF stays behind it); authorize through a generated policy; stream with `nosniff` and `Content-Disposition`; no PII in logs; the app requires `mpdf/mpdf`.
  - Sending or attaching the PDF is marked as not covered yet.
- **Contributors:** a downstream scaffold mirrors `standards:make capability-tool --flavor=write` and has a drift test. Any change to that generator's output shape is announced here under Changed (noted in `Maker` and the README).

## 0.11.20 - 2026-10-28

### Changed

- **`ui-page.external-sync`:**
  - Credentials stay server-side. A client-side picker (a provider's browser file picker, say) may receive a short-lived, narrowly scoped access token and a restricted, referrer-locked API key, but never a refresh token.
  - Replace uses the kit's typed confirmation (ConfirmDialog `confirmText` / descriptor `confirm.typed`) once it ships.

## 0.11.19 - 2026-10-28

### Fixed

- **Real phrasings find the new build-your-own leaves.** "invite a guest to one resource" planned the manage-records CRUD feature, and "guest presenter" or "guest reviewer" landed on the signed-link guest page; all now rank `access-tenancy.membership.scoped-guest` first.
  - The scoped guest, paired remote, device pairing, stage display, live audience, external sync and live console leaves gain natural synonyms ("phone remote", "projector screen", "audience voting on phones", "import from Google" and the like). Each phrasing has a resolver test.
  - **Specificity rule:** when a leaf matches a longer whole keyword phrase than any feature does, the leaf wins over the feature's plan. A feature's own id or phrase still plans it.

## 0.11.18 - 2026-10-28

### Added

- **Seven build-your-own leaves** in the pattern tree (README: Build-your-own recipes). They are `draft` leaves with rules but no generator, each from patterns one app has, each saying when it graduates:
  - `ui-page.external-sync`;
  - `ui-page.live-console`;
  - `ui-page.stage-display`;
  - `ui-page.audience-live`;
  - `ui-page.remote` with `access-tenancy.device-pairing`;
  - `access-tenancy.membership.scoped-guest`.
  - For example, `standards:pattern "sync with an external source"` resolves to `ui-page.external-sync`, which links `background.job` and `ui-page.external-link`.
- **Leaves can carry `rules`, `related` and `graduate`.** The compiler validates them (`related` must name other leaves), the lookup returns them, and the generated skill lists them.

### Changed

- **Tree paths moved for a few answers:**
  - Workbench and activity stream now sit under a new "A workflow page beyond CRUD" question.
  - The signed-link guest page is reached through "Does a second device act for a signed-in user?".
  - Exhibit and kiosk sit under "A live or in-person experience".
  - Workspace membership is now `access-tenancy.membership.workspace`, under a new "Who is being let in?" question. Its evidence moved with it.
  - Leaf ids are unchanged except for that last one. Stamps aren't checked against leaf ids, so files stamped `access-tenancy.membership` keep passing.

## 0.11.16 - 2026-10-28

### Fixed

- **Rule `tenant-aware` no longer fails open.** A single-database app scoped by a `workspace_id` column (no `UsesTenantConnection`) matched no model with the default `tenantModels`, so the rule reported zero findings while seven commands and jobs needed fixing.
  - **Default detection now also finds** models with a tenant-style trait, a tenant global scope, or a tenant key in `$fillable` or in their table's migration. `Configuration::$tenantKeys` defaults to `workspace_id` and `tenant_id`.
  - **`tenantModels`**, when set, stays the whole answer.
  - **The rule is now on** for apps requiring tey/kit or tey/concierge, as well as spatie/laravel-multitenancy.
  - **An active rule that finds no tenant-scoped model** reports the advisory "tenant-aware checked nothing", and the Pest test is skipped with the same reason, never a silent pass.

- **`--changed` finds the trunk.** It defaulted to `origin/main`, so in an app whose trunk is another branch (`live`) it reported every file and blocked pushes. The default is now the remote's default branch (`refs/remotes/origin/HEAD`), else `origin/main`, else `main`. `STANDARDS_BASE_REF` and `--base` still override, and the ref used is printed on stderr.

### Added

- **`standards:check --strict`:** advisories fail too (exit 1).
- A check's finding can mark itself advisory. The gate lists it under `advisories`, outside the ratchet.
- The README has a section for single-database, column-scoped apps.

## 0.11.17 - 2026-10-28

### Added

- **Preflight `deploy.migrate`:** every deploy must run `php artisan migrate --force`, since packages rely on `MigrationsEnded` and `NoPendingMigrations` firing on each deploy.
  - It reads what the repo commits: `preflight.deploy.script` (`PREFLIGHT_DEPLOY_SCRIPT`), Laravel Cloud's `cloud.yml` or `.cloud/`, Forge or Envoyer scripts, deploy workflows, and composer `deploy` scripts.
  - It passes when the step is there, and fails when a found script lacks it. When nothing is found (a Cloud dashboard deploy), it warns with a hint to commit the deploy commands and declare the path.
  - It's advisory-level, and packages are skipped.

## 0.11.15 - 2026-10-28

### Upgrading

- **New rule `tenant-aware`, on in apps that require spatie/laravel-multitenancy.** A command or queued job that touches tenant-scoped models without Spatie's `TenantAware` (or a tenant-aware queue config) now fails the gate. So do a `NotTenantAware` job that touches them, a tenant-scoped prunable model whose `prunable()` keeps the scope, and `execute(fn () => dispatch(…))`. Fix each one the package's way (README), or declare a deliberate cross-tenant admin command in the allowlist with a reason and an expiry.

### Added

- **Rule `tenant-aware`** (README): spatie/laravel-multitenancy's `TenantAware` command trait and `TenantAware`/`NotTenantAware` job interfaces, read with the app's `queues_are_tenant_aware_by_default`, `tenant_aware_jobs` and `not_tenant_aware_jobs`.
  - It also checks landlord prunes, and the dispatch-in-an-arrow-fn gotcha inside `execute()`.
  - Findings give the file and line, and a fix.
  - `Configuration::$tenantModels` names what makes a model tenant-scoped (default: Spatie's `UsesTenantConnection`).
- **`standards:make command` and `job` emit Spatie's `TenantAware`** in a multitenancy app. `--landlord` opts out: the class says it's landlord-only, and a job implements `NotTenantAware`.
- A check's finding may carry a `line` and its own `hint`. `standards:check` prints `path:line`, and `--json` adds `line`. Allowlist keys are unchanged.

### Fixed

- `standards:make webhook` decided whether the app had spatie/laravel-multitenancy from this package's own environment. It now reads the app's composer.json or vendor.

## 0.11.14 - 2026-10-28

### Upgrading

- **Every allowlist entry needs an `expires` date in the Pest suite too.** The Arch suite now fails an entry without one, as `standards:check` already did (`missing-expiry`), so the two agree. To date legacy entries in one go, run `php artisan standards:allowlist --stamp-expiry=YYYY-MM-DD --dry-run`, review it, then run it without `--dry-run`. It adds `'expires' => '…'` after each undated entry's `date` line and never changes an existing expiry.

### Added

- **`standards:allowlist --stamp-expiry=YYYY-MM-DD`**, with `--file`, `--dry-run` and `--json`.
  - It finds the allowlist that `tests/Arch/configuration.php` requires, and stamps only undated entries.
  - It refuses a date that isn't real or is already past.
  - It reads the file back and refuses unless it holds the same entries, each now dated.

### Fixed

- **`[preset laravel] could not run: Typed property …ObjectDescriptionBase::$path must not be accessed before initialization`** in `standards:check`.
  - A dev package that maps the app's namespace to its own folder (laravel/pint and laravel/cloud-cli map `App\` to theirs) put its classes into the Laravel preset's targets as vendor objects, which Pest describes without a path.
  - When one failed an expectation (`App\Concerns` holding a class, `App\Enums` holding non-enums), there was no path to report and the whole preset errored.
  - Vendor objects inside the app's own class-root namespaces are now left out of the presets; other vendor targets are unchanged.
  - A parity fixture covers it: the gate and Pest agree, with no error.
- **The pattern catalog's tey/kit export snapshot** is refreshed to v0.4.33's `@kit/ui` barrel: `Collapsible`, `PasskeyOffer`, `PasswordRules`, `StageNotice` and `Surface` were missing, so `standards:check` warned on current kits.

## 0.11.13 - 2026-10-28

### Added

- **`standards:install --extract`:** the migration path for an app whose Arch `ConformanceTest` builds its `Configuration` inline (the older pattern), which `standards:check` can't read.
  - It moves the one `new Configuration(...)` into `tests/Arch/configuration.php`, with the file's `use` imports and the top-level variables the expression reads, and rewrites the test to `require` it. The Pest suite and the CLI gate then share one Configuration and report the same findings.
  - It never overwrites. It refuses with the reason, writing nothing, when there are two inline Configurations, when the expression uses `$this` or a variable it can't carry, or when `__DIR__` would change meaning.
  - `--dry-run` and `--json`, as `standards:make` has.

### Changed

- **When the configuration is missing, `standards:check` names the fix:** `standards:install --extract` when an Arch test builds the Configuration inline (naming that test), otherwise `standards:install` to scaffold one. It still fails closed.

## 0.11.12 - 2026-10-28

### Fixed

- **`standards:make` generators fit any host**, not only a laravel app with the whole kit. Reported from a modular host: a tey/mod layout extending `modules`, kit core only. There, `standards:make workbench SlideWorkbench` wrote into the base `app/` folders, named every file `SlideWorkbenchWorkbench*`, imported the unaliased `@kit/ui`, and used kit workspaces the app had not adopted. Across every unit (crud, model, workbench, page, action, capability-tool, settings-section, command, webhook, api-client):
  - **Placement goes through tey/mod** in a layout that places by a dimension, with the new `--module=<Name>` (required there). Class names, namespaces, page render names (`<Module>::<name>`) and route-file paths follow in every generated file. A laravel host gets exactly the files it got before.
  - **A unit's suffix is never doubled.** `SlideWorkbench`, `BillingSettings` and `ReadPostsTool` are base names plus their suffix.
  - **Pages import the kit from `@kit/ui` only where the host aliases it,** else from `@/components/Kit`.
  - **A unit is refused, naming `kit:add …`, when the host has not adopted the tey/kit features its code uses** (workspaces and access for crud and workbench, workspaces for a tenant model, mcp for a capability tool). A workbench is also refused while the host's copy of the kit components predates the Workbench. Nothing is ever emitted against absent classes.
- The page index, page form and settings stubs follow tey/kit 0.4.24's props: `Field` and `Checkbox` take an `id`, `Placeholder` a `description`, and the index lists its rows without the `DataTable` (which takes a TableQuery table).

### Added

- **`standards:make --dry-run` and `--json`:** the files a unit would write (path, kind, created or modified) with nothing written, as JSON with `--json`, matching tey/mod's generators.
- **`Configuration::$presetIgnores`:** namespaces Pest's stock Laravel preset doesn't apply to, such as a modular app's module roots.
- The README documents a modular app's configuration.

## 0.11.11 - 2026-10-28

### Fixed

- **A configured root that doesn't exist no longer crashes a rule.** A controller, ViewModel, page, source or frontend root naming a folder that isn't there yet (a fresh module with no controllers, an app before its first controller) made `Source` throw, so `standards:check` reported the toast, rule 21 and other rules as errors. Every rule now skips the missing root.
  - A full run reports each missing root once as a `configuration` advisory, never as drift; a `--changed` run doesn't mention it.
  - Globs that match nothing aren't counted.
  - Tested with a fixture whose configuration names a missing module controller, ViewModel and page root, and no `app/Http/Controllers`.

## 0.11.10 - 2026-10-28

### Added

- **`php-tag` rule** (`standards:check`, `Conformance::TESTS`): every `*.php` file under the test roots and the source roots must open with `<?php`. Without the tag, PHP treats a test file as plain text: Pest prints it and runs nothing, so a whole spec goes dark without a failure. The rule allows only what PHP allows before the tag, a UTF-8 byte-order mark and then a `#!` line, and names each offending file as an error.
  - Templates aren't checked: `*.blade.php` anywhere, and any `*.php` under a `resources/views` directory. A tey/mod module keeps its views under a source root (`app/Modules/<Module>/resources/views`).
  - The new `testRoots` setting (default `['tests']`) says where test files live. A root that doesn't exist yet is skipped.
  - Existing debt can be ratcheted like any rule.

## 0.11.9 - 2026-10-28

### Upgrading

- Requires tey/kit ^0.4.20 for development: `standards:make workbench` emits code on its `WorkbenchViewModel` and `<Workbench>`. The generator refuses, with a message, when the app's tey/kit is older.

### Added

- **`standards:make workbench <Name>`** scaffolds a tey/kit Workbench page in a workspace, a multi-pane editor for a sequence of items with a live preview. It writes:
  - a provider for the kit wiring (capability, a view and an update permission, routes, navigation, and `stale_write` as 409), and a policy (capability, then entitlement, then permission);
  - the page controller and the order controller, with its FormRequest;
  - a principal-first `Reorder<Name>Workbench` Action that takes an order only at the version it was made against;
  - a stand-in item Query to replace with your own model;
  - a `WorkbenchViewModel`;
  - `Page.vue` with the navigator, stage and inspector regions and one registered inspector;
  - a self-contained feature test: the page and its props, a reorder at the current version, a stale reorder refused with 409 and nothing changed, a viewer who can't reorder, a non-member, and the capability switched off.
- **The `ui-page.workbench` leaf is ready** (it was a gap; evidence: 5 apps × 25 changes, 10 past apps × 40), built on `@kit/ui` Workbench, WorkbenchNavigator, WorkbenchInspector and WorkbenchZoom. The tree's answer now reads "A workbench: edit a sequence of items with a live preview".
- **Feature plan `sequence-editor`**, "Edit a sequence of items with a live preview": the workbench scaffold, the reorder Action and the save toast; with each item a record of its own, the domain model; and with assistant access, `mcp.read` (tey/kit's `WorkbenchReadTool`).

### Changed

- `kit-exports.json` is refreshed from tey/kit's barrel, which now exports the Workbench components. The snapshot counts only PascalCase exports as components, so an all-caps constant the barrel exports (the Workbench's reserved `DOCUMENT` and `FALLBACK` types) isn't taken for one.

## 0.11.8 - 2026-10-27

### Fixed

- **Preflight accepts the Passport keys Passport loads.** The install check refused a `PASSPORT_PRIVATE_KEY` or `PASSPORT_PUBLIC_KEY` written on one line with literal `\n` escapes, though Passport turns those into newlines (`PassportServiceProvider::makeCryptKey`). The check now normalises the config value exactly as Passport does, then asks OpenSSL to read it as league/oauth2-server's `CryptKey` would. It checks both keys. Key files are read as they are.
  - Accepted: real newlines (including Windows `\r\n`) and literal `\n` escapes.
  - Refused: base64 (Passport doesn't decode it; the message says so), garbage, and a PEM OpenSSL can't read.
  - The failure message names the accepted forms.

## 0.11.7 - 2026-10-27

### Upgrading

- Requires tey/kit ^0.4.15 for development: workspace-owned models use its `BelongsToWorkspace` and `GuardsStaleWrites` concerns. Code from `standards:make model --tenant` and `standards:make crud` needs tey/kit 0.4.15 or later in the app. Both refuse, with a message, when it is missing.
- `standards:make model <Name>` now defaults to `--flavor=domain` (below). `--flavor=plain` still runs tey/mod's `make:model` and stamps the result.
- crud resources generated from now on get their model from the domain-model generator, so their tests create and read rows inside a workspace. Existing generated code is unchanged.

### Added

- `standards:make model <Name> [--tenant] [--soft-deletes] [--enum=<field>:<Enum>]... [--media] [--sortable]` emits:
  - the model;
  - its migration: indexes, enum columns the database constrains (a check constraint on SQLite and PostgreSQL), and `lock_version`;
  - a factory, and a backed enum per `--enum`;
  - tests on the app's own database, never skipped: factory validity, and the database's refusal of a value outside each enum.
- With `--tenant`, the model is workspace-owned through tey/kit's `BelongsToWorkspace` and `GuardsStaleWrites`. It gets:
  - a `workspace_id` constrained with `restrictOnDelete`;
  - a unique `(workspace_id, id)` as the target for child tables' composite foreign keys;
  - workspace-first indexes, and a capability-gated policy;
  - tests for cross-workspace isolation (read, save, delete, and `workspace_required` outside a workspace), the workspace foreign key, and the stale-write refusal.
- The other flags:
  - `--media` adds spatie/laravel-medialibrary attachments, and is refused without that package;
  - `--sortable` adds a `position` column, an ordered scope, and puts new rows last.
- An app whose `composer.json` does not map `Database\Factories\` gets the mapping added, and the command says to run `composer dump-autoload`.
- `data-actions.domain-model` is a ready leaf that merges the workspace-model and enum/constraint clusters, with their combined evidence. It is part of the `manage-records` plan.

### Changed

- `standards:make crud` builds its model, migration, factory and policy with the domain-model generator (`--tenant`, plus `--soft-deletes` when asked). Its update action saves through `updateIfCurrent()`, its tests read stored rows past the workspace scope explicitly, and its index trail is rooted at the kit's home crumb.
- Generated files end with exactly one newline, sortable models use `self::` and generated imports are sorted, so the output passes Pint's Laravel preset.

### Removed

- The `data-actions.tenant-model` and `data-actions.constraints` gap leaves. `data-actions.domain-model` replaces both.

## 0.11.6 - 2026-10-27

### Added

- **Inbound webhooks (pattern `integrations.webhook`, ready).** `standards:make webhook <Provider>` writes a spatie/laravel-webhook-client receiver (run `composer require spatie/laravel-webhook-client` first):
  - its `config/webhook-client.php` entry;
  - a signature validator: HMAC-SHA256 over `<timestamp>.<raw body>` compared with `hash_equals`, and a ±300 s timestamp tolerance. A bad signature or an expired timestamp is a 403, nothing is stored, and the body and secret are never logged;
  - a profile that stores any signed event with an id and type;
  - a queued job whose `HANDLERS` map is the event allow-list. An unknown event is stored, not processed. The handler runs in the transaction that marks the call processed, so a failed handler retries with no double effect;
  - an example handler, and a test proving all of the above against the app's test database.
  - The first webhook adds the shared pieces:
    - `App\Models\WebhookCall`, keyed by event id (unique per webhook name), so a duplicate delivery is answered 2xx and processed once;
    - the `ReceiveWebhook` controller (404 for an unknown name, 403 for a bad signature);
    - the migration;
    - `routes/webhooks.php`, loaded by `WebhookServiceProvider` outside the web group (no session, cookies or CSRF) under its own `webhooks` rate limit.
  - With spatie/laravel-multitenancy installed, the job is `NotTenantAware`: a webhook arrives with no tenant.
- **API clients, SDK-first (patterns `integrations.api-client` and `integrations.api-client.http`, ready).** `standards:make api-client <Provider> [--sdk|--http]` writes:
  - the contract the app depends on, and an exception (in `App\Exceptions`) that carries no request data;
  - the real client: the official SDK behind the contract (`--sdk`), or Laravel's Http through a macro with base URL, token, timeout and up to three tries with backoff on a connection error or a 5xx (`--http`, the default);
  - a Fake bound in tests, its provider, `config/services.php` keys and `.env.example` lines;
  - tests on the Fake (`Http::preventStrayRequests()`) and, for `--http`, on faked HTTP. No test reaches the service.
- **Tree:** `integrations.provider` now asks what you need (receive webhooks, or call the API). A new branch asks "Is there an official SDK, and a fake driver for tests?" and leads to the SDK or the HTTP client. Evidence: fleet 4 apps × 15, past 12 apps × 28.
- **Rule `integrations`, advisory** (like `operator`, until listed in `Configuration::optionalRules`):
  - a route whose URI mentions `webhook` must reach a handler that verifies its sender;
  - an `Http::` call belongs in a class that implements a contract (a service provider, which defines macros, is exempt).

### Changed

- Generated PHP files have their import block sorted after rendering, so names taken from the unit's name still pass Pint's `ordered_imports`.
- A provider added to a `bootstrap/providers.php` written with imports is imported and listed by its short name; a plain list keeps the full name.

## 0.11.5 - 2026-10-27

### Fixed

- **`standards:install` no longer infers a ViewModel base the app doesn't have.** In an app with neither tey/kit, nor a `ViewModel.php` in `app/ViewModels`, `app/UI` or `app/Support`, nor spatie/laravel-data, it wrote `typedViewModel: 'App\ViewModels\ViewModel'`, so rule 20 stopped with "could not run: Class … does not exist" and `standards:check` reported drift on any fresh app.
  - It now writes `typedViewModel: ''` and `viewModelBases: []`, and its note says no base was found.
  - Rule 20 treats an empty typed base as none: it finds ViewModels by suffix, checks their roots and suffix, and requires no base.
  - `standards:make crud` still uses tey/kit's ViewModel when the configured base is empty.

## 0.11.4 - 2026-10-27

### Upgrading

- `standards:make command` no longer delegates to tey/mod's `make:command`. It writes an operator command and its test from the package's stubs (flavors `backfill`, the default, `maintenance` and `report`). Use `php artisan make:command` for a plain command.
- `standards:check --json` gains an `advisories` key (schema 1, additive). The text summary adds ", N advisories" when there are any.

### Added

- **Operator commands (pattern `background.command`, now ready):**
  - `Tey\Standards\Operator\Operator::run()` runs a command's work as a dry run unless `--apply`. It's idempotent by contract, so a re-run reports already done, and it's refused in production unless allow-listed (`standards.operator.allow` or `STANDARDS_OPERATOR_ALLOW`) or run with `--force` and the name typed back.
  - Commands are locked to one run at a time, and fail closed without a lock store.
  - A summary table (processed, changed or would change, skipped, failed, by reason) exits 1 on failure and 2 when refused, and never prints record data or exception messages.
  - `Operator::report()` is the read-only form.
  - `standards:make command <Name> [--backfill|--maintenance|--report]` stamps the command and a test that proves the dry run writes nothing, `--apply` is idempotent, and production refuses.
  - Evidence: fleet 6 apps × 11, past 18 apps × 129.
- **Rule `operator`, advisory:** a command that writes must run through `Operator::run`, or have a dry-run option and a production check. The new `Gate::ADVISORY` reports its findings as advisories that never fail `standards:check`, until an app lists `operator` in `Configuration::optionalRules`.

### Changed

- A generated test outside the folders `tests/Pest.php` covers now imports the app's TestCase into its `use` block (sorted) and calls `pest()->extend(TestCase::class)`, so it passes Pint's `fully_qualified_strict_types` and `ordered_imports`. A test without imports keeps the fully qualified form.
- `kit-exports.json` is refreshed from tey/kit 0.4.10, which adds `PageEnd`, `SearchBox` and `StickyBar` to the `@kit/ui` barrel. An app on kit 0.4.10 no longer gets the "installed tey/kit exports differ from the pattern catalog's snapshot" warning from `standards:check`. The development requirement is now tey/kit ^0.4.10.

## 0.11.3 - 2026-10-27

### Upgrading

- Requires tey/kit ^0.4.8 for development (the new `@kit/ui` exports `IndexToolbar` and `BulkBar`, and the server's `TableSelection`). Code generated by `standards:make crud` needs tey/kit 0.4.8 or later in the app.
- `ui-page.index`, `ui-page.form` and `ui-page.show` are now made by `standards:make crud --flavor=resource`. `standards:make page --flavor=index|form|show` still works and still stamps those leaves.

### Added

- `standards:make crud <Record> [--bulk] [--mcp] [--soft-deletes]` emits a complete workspace-owned Inertia CRUD resource on tey/kit:
  - model and migration, with a `lock_version`;
  - a policy that gates on the record's capability (and entitlement) first, as a 404, then on the member's permission;
  - a service provider that registers the policy, capability, permissions, routes and navigation with the kit Registry (and is added to `bootstrap/providers.php`);
  - CRUDDY controllers and `WorkspaceRoutes` routes, form requests, and one Action per write (principal first; an update with a stale `lock_version` is refused with a validation error and the newer record kept);
  - typed ViewModels, placed in the app's first ViewModel root outside its UI roots and extending its configured typed base;
  - Index (DataTable on a TableQuery), Form and Show pages, and server toasts on save;
  - self-contained feature tests that never skip: each migrates the app's test database (SQLite memory by default) and creates its own two workspaces, owners, a viewer and a non-member, and covers owner access, non-member and cross-workspace refusal, viewer read-only, the capability-off 404 and the stale-save refusal.
  - `--bulk` adds selectable rows and a bulk delete whose handler resolves ids with `TableSelection`; `--mcp` adds read and write capability tools; `--soft-deletes` adds soft deletes and a restoration resource.
- `ui-page.data-table` and `ui-page.crud-resource` are ready. `ui-page.index` and `ui-page.data-table` name `IndexToolbar` and `BulkBar`, and `manage-records` starts from `ui-page.crud-resource`.
- `kit-exports.json` is refreshed from tey/kit 0.4.8.

## 0.11.2 - 2026-10-27

### Added

- A `ui-page.toast` leaf (under "A signed-in user of the app") for kit 0.4.6's headless toasts:
  - Toast saves and background results. Errors stay validation or inline. Navigation is never toasted.
  - Styles: pulse with `->from('<action id>')` is the default for saves, anchored is for row actions and inline toggles, fly-out is opt-in, and plain is for background results.
  - Placement is shell-level `kit.toasts.position` with its `auto` resolution order, never set per page.
  - At most one action, never destructive.
  - Components: the shell `Toaster` plus the server `Toast` and `Toastable`.
  - The `manage-records` and `workspace-settings` plans now include it as their save confirmation.
- `kit-exports.json` is refreshed from tey/kit v0.4.6, which adds `Toaster`.

### Changed

- The `toast` rule also accepts a kit headless toast flashed in the method before the redirect: `$this->toast(...)` or `Toast::success|info|warning|error(...)`, outside closures. Chained `->toast*()` still passes, and the check text is unchanged, so allowlist entries keep matching.
- The `page --flavor=form` and `settings-section --flavor=form` stubs use `Toastable`: `$this->toast('Saved.')->from('save')`, then a plain redirect. Generated controllers need tey/kit ^0.4.6. The previous `->toastSuccess()` chain was not a kit API.

## 0.11.1 - 2026-10-27

### Upgrading

- `standards:check` now reports `preset laravel`, `preset security` and `preset php` findings that it silently passed before (see Fixed). If your Pest suite allowlists them already, the same entries cover the gate; otherwise expect new drift that the Pest suite was already reporting.
- The `boost` rule now requires `agents` and `packages` in `boost.json`. Run `php artisan standards:install` to infer whichever is missing, and review them before the next `boost:install` or `boost:update`.
- The default `boostSkills` map now requires `testing-best-practices` for `pestphp/pest` instead of `pest-testing`. Run `php artisan boost:install` (or `boost:update`) to generate it, or override `boostSkills`.

### Fixed

- `standards:check` ran the Pest preset rules as no-ops. Pest only verifies an architecture expectation while a test is running, so outside Pest every preset leaf passed. The gate now stands a test in while it verifies and restores the suite afterwards, and a new parity test runs the same fixture app through the gate and through Pest and expects identical findings.
- `standards:install` honours `core.hooksPath`. It writes the pre-push hook there when the path is inside the repository, and when the path is outside it (a global hooks folder, say) it writes nothing and prints the line to add.
- The `tia` rule accepts a non-empty CI check, `(getenv('CI') === false || getenv('CI') === '')` (or its negation `! (getenv('CI') !== false && getenv('CI') !== '')`), and recommends it, so a set-but-empty `CI=` no longer bypasses the local guard. The older `getenv('CI') === false` is still accepted.
- `standards:install` fills in missing `agents` and `packages` in `boost.json` (agents from the app's agent folders, packages from required packages that ship `resources/boost`) and never changes either once set. Boost 2.10's `boost:update` refuses to run without them, and `boost:install` without `packages` deleted existing project skills.
- The `boost` rule requires `inertia-vue-development` only for `@inertiajs/vue3` 1 and 2 and `tailwindcss-development` only for Tailwind 3 and 4. Boost 2.10.3 ships neither for Inertia 3 or Tailwind 5. A constraint it cannot read still requires the skill.
- Default Boost skills match Boost 2.10.3: it ships `testing-best-practices`, not `pest-testing`. The other defaults were checked against Boost 2.10 (`laravel-best-practices`, `folio-routing`, `wayfinder-development`, `inertia-vue-development` and `tailwindcss-development` ship with Boost) or are shipped by their own packages' `resources/boost/skills` (`fortify-development`, for example).

## 0.11.0 - 2026-10-27

### Upgrading

- `standards:check` needs a `tests/Arch/configuration.php` that returns your `Configuration` (or set `standards.configuration`). It fails closed without one. `standards:install` scaffolds an inferred one and a matching Arch test when it is missing, and never overwrites either.
- Allowlist entries need `expires` (a real `Y-m-d` date) for `standards:check`. Expired entries and entries without one are drift. Pest ratchets still accept entries without `expires`.

### Added

- `standards:check [--changed] [--file=…] [--json]` runs every conformance rule outside Pest, applies the allowlist with expiries, and exits 1 on drift. A class that fails to load is a `load` finding, never a crash. JSON schema 1 carries app, sha, violations, allowlist count and expiries, and pattern gaps.
- A reusable `.github/workflows/standards.yml` workflow to make a required check.
- `standards:install` writes the generated AGENTS.md pattern index, one Boost skill per recipe, path-scoped Claude skills, and merged `.claude/settings.json` hooks. Stop and `git commit` block on drift. New files get an advisory lookup plus a one-time stamp request. Edits get an advisory `--file` check. Every hook is a no-op outside an app that requires tey/standards. It also installs a pre-push hook.
- Pattern lookup in three levels: features (plans composed of unit leaves), the unit decision tree, and kit components per leaf, validated against the kit's `@kit/ui` exports. `Lookup::find(intent|path|answers)` and `recipe(id)` answer with the frozen pattern contract 1 (`docs/pattern-contract.md`), which the hosted recipe MCP builds on. `standards:pattern` is the offline CLI. Every question has a build-your-own exit. Byo and gap leaves return their nearest recipes, conventions and an anonymised demand record, and `standards:check --json` and the drift report count that demand. Leaves carry optional `recipe_make` and count-only `evidence`, and `--gaps` sorts by fleet plus past demand.
- `standards:make` emits stamped, conformant code, with tests that bind the app's TestCase when `tests/Pest.php` doesn't cover their folder. `model`, `policy`, `job`, `command` and `notification` delegate to tey/mod's `make:*` generators and are stamped afterwards. `page`, `capability-tool`, `settings-section` and `action` come from recipe stubs. `bin/standards kit-exports --refresh` regenerates the `@kit/ui` export snapshot, and an installed kit that differs only warns. Every ready leaf is proven in a fixture app.
- `standards report` aggregates several apps' JSON into a drift report with regressions against the previous run.

## 0.10.1 - 2026-10-26

### Fixed

- `install.sessions` reads the resolved `session.driver` and falls back to the environment only when the config has none. On Laravel Cloud it failed every Passport deploy with "SESSION_DRIVER is not set in this environment", even with `SESSION_DRIVER=database` set, because the deploy step doesn't expose the variable to the process. An `array` driver now fails too. (teylabs/standards#4)

## 0.10.0 - 2026-10-26

### Upgrading

- **The non-blocking level is now `advisory`.** JSON results, log context and the table print `"level": "advisory"` where they printed `"warning"`. Update any dashboard or script that matches the old value. `Level::Warning` stays as a deprecated alias of `Level::Advisory`, so custom checks keep working.

### Changed

- A non-interactive `standards:preflight` run (a deploy command, or `--no-interaction`) prints only failed, advisory and emergency-skipped checks, then one summary line. Passing deploys no longer print "warning", which Laravel Cloud flags as "Logs contain warnings". Interactive runs keep the full table. Advisory results print `PREFLIGHT CHECK ADVISORY` on stderr and log at `notice`. (teylabs/standards#3)

## 0.9.0 - 2026-10-26

### Upgrading

- **`install.sessions` blocks deploys.** An app with Passport (or `preflight.sessions.consent` set) must set `SESSION_DRIVER=database` or `redis` in each deployed environment before upgrading, or the deploy preflight fails.

### Added

- Blocking `install.sessions` preflight check: with Passport or a configured MCP consent screen (`preflight.sessions.consent`), a deployed environment fails on a `cookie` session driver or an unset `SESSION_DRIVER`, since OAuth consent outgrows the 4KB cookie. (#345)

## 0.8.1 - 2026-10-24

### Fixed

- Rule 21 no longer counts a descriptor Data class named like an operation (for example a kit `Action` descriptor) as a second operation: suffixes match only longer short names, and classes in a `Data` namespace segment never count (`controllerNonOperationNamespaces`, default `['Data']`). (#302)
- `ui new-tab` accepts configured label components (`uiExternalLabelComponents`), `ui toast` accepts configured renderer files (`uiToastRenderers`), `js-imports` reads static `resolve.alias` keys from `vite.config`, and `providers` skips entries guarded by `class_exists`. Real detection is unchanged. (#302)

## 0.8.0 - 2026-10-24

### Upgrading

- **New architecture rules register automatically.** Apps that loop over `Conformance::TESTS` now run `actions`, `toast`, `mail`, `providers`, `descriptors`, `js-imports`, `pest-only`, `tia`, `boost` and `55`, and rule `21` also checks controller bodies. Run the suite once after upgrading, then fix each finding or baseline it in your allowlist with a dated reason. The `ui plus`, `ui new-tab`, `ui dropzone` and `ui toast` rules stay off unless listed in `Configuration::optionalRules`.

### Added

- Rule 21 checks controller bodies: no inline validation, no helpers beyond response formatting, no direct persistence, one Action or Query per action, and no JSON-versus-redirect forks. Classifiers are configurable. (#271)
- Backend checks: `actions` (no `Operations`-style namespaces; configurable), `toast` (outcomes give Toastable feedback, never session flash keys), `mail` (Notifications only, with an optional composer) and `providers` (`bootstrap/providers.php` lists nothing a no-dev install lacks). (#272, #270)
- Frontend checks: `descriptors` (no role checks or boolean can-maps in pages or responses) and `js-imports` (every bare import is declared), plus the opt-in `ui plus`, `ui new-tab`, `ui dropzone` and `ui toast` conventions. (#274)
- Test tooling checks: `pest-only` (no PHPUnit test classes outside configured bases), `tia` (the local TIA guard in `tests/Pest.php`, with a snippet in the README) and `boost` (Boost's config, guidelines and stack skills). (#273)
- Rule 55 validates `docs/mcp-capabilities.json` schema v1 declarations, with a configurable path and results matching the standalone audit. Rules 63–70 stay manual; the README gives the reason for each. (#275)

## 0.7.0 - 2026-10-20

### Added

- Blocking `install.*` preflight group that proves configured drivers can run: `install.mail` and `install.filesystems` (transport packages and Flysystem adapters, pinning a `resend` mailer without `resend/resend-php` and an `s3` disk without `league/flysystem-aws-s3-v3`), `install.drivers` (redis client, SQS/DynamoDB SDK, memcached), `install.tables` (database-backed session, cache, queue, batch and failed-job tables), `install.extensions` (Composer `ext-*` requirements, image drivers), `install.secrets` (APP_KEY length, Passport PEM keys, placeholder secrets) and `install.vite` (build manifest). Values are never printed; packages that are not apps skip the group.
- Limit rule 54 to deployed applications; `nightwatch.ready` skips packages without warnings using the shared rule-51 distribution detection, including strict deploy/CI coverage. (#172)
- Warning-level `nightwatch.ready` checks the runtime dependency, published config and sampling rates without a token in deploy and CI modes; failures block only with `--strict`. (#172)
- Shared manifest page-scaffold reader and consistent directory/component casing rules for the standalone audit and Arch preset. (#171)

## 0.6.1 - 2026-10-13

### Added

- Shared `drafts: lint|full` across `CiTriggers`, `Configuration::ciDrafts`, app config/env and the package CLI/Composer `extra`, defaulting to `lint`. Public repos may opt out of draft guards, draft-aware concurrency and the `ready_for_review` requirement; every other check, including ready-PR Windows coverage, remains. Read visibility from the GitHub event payload offline: private repos retain lint requirements with `drafts-full-private`, unknown visibility honours full with an advisory, invalid config/env values become requirements and invalid CLI flags exit 2. Parser, entry-point, precedence and production-only smoke tests cover the contract. (#163)

### Changed

- Packages run the CLI in a separate global-tool job (`composer global require tey/standards:^0.6` on PHP 8.4), not as a dev dependency, which breaks package matrices on older PHP or Laravel. The README's Packages section has the job. (#163)


## 0.6.0 - 2026-10-13

### Added

- Laravel-free `vendor/bin/standards ci` for packages, using the shared `CiTriggers` parser. Flags override process environment, then `composer.json` `extra.tey-standards.ci`, then defaults. Human findings/advisories and schema-1 JSON preserve advisory-by-default semantics: exit 1 only for requirement findings with both `--strict` and enforcement on; usage errors exit 2. (#159)
- Process-level CLI contracts, strict package CI dogfooding, and production-only Composer-bin smoke coverage without Pest, PHP-Parser or a loaded Laravel Application. Windows runs the CLI smoke before verifying deployment preflight's missing-PCNTL refusal. Package adoption uses one CI step after dependency installation and keeps settings in Composer `extra`. (#159)

## 0.5.2 - 2026-10-13

### Fixed

- Detect a missing Composer `type` as `library` (package), with configuration taking precedence and the `artisan` fallback used only without `composer.json`. (#158)
- Scope trigger, concurrency, draft-guard and matrix requirements to workflows including `push` or `pull_request`; other-event-only workflows are exempt, while mixed workflows retain their checks and every job still requires `timeout-minutes`. Document release-branch globs such as `*.x` for `ciDefaultBranches` and `preflight.ci.default_branches`. (#158)

## 0.5.1 - 2026-10-13

### Fixed

- Require `github.event.pull_request.draft` in concurrency group expressions for workflows with draft-guarded jobs and for guarded jobs' own groups (`concurrency-draft`), under the shared `PREFLIGHT_CI_ENFORCE` opt-in. Draft-snapshot runs can no longer cancel ready runs when a push is followed by `gh pr ready`. Unguarded workflows and jobs' own groups are exempt; expression whitespace and YAML quoting are supported. Rule 51, the recipe, README and workflows use draft-aware groups. (#151)

## 0.5.0 - 2026-10-13

### Added

- Pest 5 architecture support alongside Pest 4.7+, with the same lazy-result adapter and negative fixtures under both majors. Preserve targeted diagnostic wording so exact ratchet entries survive the upgrade. (#147)
- A dual-major Linux package CI matrix and a Pest 5 temp-app architecture test. Windows runs Pest 5 only to keep the matrix lean. (#147)

### Changed

- Broaden development constraints and suggestions to `pestphp/pest ^4.7 || ^5.0` and `pestphp/pest-plugin-arch ^4.0 || ^5.0`. PHP-Parser remains 5.x; production preflight dependencies and behaviour are unchanged. (#147)

## 0.4.1 - 2026-10-13

### Fixed

- Make rule 51 enforcement opt-in with boolean `preflight.ci.enforce` (`PREFLIGHT_CI_ENFORCE`, default `false`) and `Configuration::ciEnforce`. CI preflight still reports `fail` findings, but strict mode ignores them until enabled; blocking checks are unchanged. Architecture rule 51 skips with an advisory reason and finding count until enabled, then enforces the existing ratchet. Document run, fix or ratchet, then opt in so upgrades do not turn CI red. (#150)

## 0.4.0 - 2026-10-13

### Added

- `Tey\Standards\CiTriggers`, an offline workflow parser returning `workflow`, `job` and category-prefixed `reason`. Requirements cover triggers, concurrency/safe cancellation, draft guards, timeouts, app PR PHP matrices, non-Linux app legs on any event (`os-matrix`) and missing ready-PR package Windows coverage (`windows-gap`). Distribution detection uses config, Composer type, then `artisan`, otherwise advisory Unknown. Repository-wide coverage targets `.github/workflows`. (#134)
- Separate `advisories()` for uncached Composer/npm installs (`cache`), missing macOS and Unknown distribution. Preflight messages and JSON read as suggestions and never fail `--strict`; architecture checks only enforce requirements. Docs explain job consolidation, whole-minute billing, measured net-zero caching and when caching helps. (#134)
- A `[rule 51]` architecture test with exact dated ratchets. `Configuration` accepts `ciDefaultBranches` (default `['main']`) and `ciDistribution` (default `null`). Shared config is `preflight.ci.distribution` (`app` | `package`, env `PREFLIGHT_CI_DISTRIBUTION`); the unreleased package flag is removed without a compatibility alias. (#134)
- Warning-level `ci.triggers` preflight in the `ci` group. It runs with `--ci` only, fails requirements (exit 1 only under `--strict`) and keeps cache/macOS/Unknown advisories non-blocking. No workflows is advisory Unknown. (#134)
- A `skipped` result status for checks that do not apply to the current run; `ci.triggers` reports it in deploy runs. It is not a pass and is distinct from `skipped-in-ci`. (#134)

### Changed

- Require `symfony/yaml` (`^7.0 || ^8.0`) in production dependencies to parse workflow files. (#134)
- The standalone package workflow tests PHP 8.4/8.5 on Ubuntu and Windows on ready PRs and main, with concurrency, explicit PR types, draft guards and timeouts; retains Pest 5 coexistence. (#134)

### Fixed

- Pass `queue.worker` for the resolved `cloud` driver without backlog or network reads. `queue.connection` treats the platform-provided worker as expected, while `expect_worker=false` still warns about the contradiction. Sync, database, Redis and unknown-driver behaviour is unchanged. (#145)
- Load PDO SQLite on Windows and replace the shared command helper's blanket skip with test-only signal doubles. Only real alarm interruption and deployment/no-dev smoke tests skip, with dated reasons; a separate-process test retains the production command's missing-PCNTL guard. (#145)
- Assert native console line endings and close test log handles before deleting temporary directories, fixing Windows newline failures and locked-file cleanup warnings. (#145)
- Normalize source targets and native preset filesystem keys across path separators. Windows skips only PCNTL-dependent deployment-command/no-dev smoke tests, with a dated reason; parser, architecture and direct checks remain exercised. (#134)

## 0.3.0 - 2026-10-13

### Added

- Offline warning-level `brand.favicon` preflight in CI and the `brand` group, with strict failure promotion for missing/empty ICO files, current and historical Laravel default hashes, and missing or data-only icon links. Missing layout sources remain Unknown advisories. (#130)
- `preflight.brand.layouts` root-source overrides and additive `preflight.brand.known_default_hashes`, documented source commits, generated app-owned fixtures, byte-exact default fixtures and production-only smoke coverage. (#130)

### Changed

- Require ICO header `00 00 01 00` and 16×16/32×32 directory entries, a PNG touch icon of exactly 180×180 via `getimagesize` without GD, and a non-empty SVG with an `<svg` root. Asset failures name the file and problem and retain warning-level strict/plain semantics. (#130)
- Audit full skeleton and starter-kit Git histories, adding four historical skeleton ICOs and an intermediate React SVG. Publish all nineteen SHA-256 defaults and reference-only SHA-1 values in the README, with byte-exact fixtures and explicit current-per-kit coverage. Detection uses SHA-256 only. (#130)

## 0.2.0 - 2026-10-13

### Added

- Advisory `queue.worker` backlog checks for database and Redis queues, with a configurable 15-minute age threshold, unknown evidence for unsupported drivers and connection errors, CI skips and bounded reads. No heartbeat or hosting API check is included. (#124)
- Nullable `preflight.queue.expect_worker` (`PREFLIGHT_QUEUE_EXPECT_WORKER`) and `preflight.queue.max_backlog_minutes` (`PREFLIGHT_QUEUE_MAX_BACKLOG_MINUTES`), with queue policy and pre-migrate timing guidance. (#124)

### Changed

- The default queue policy is sync until needed, then the hosting platform's scale-to-zero managed queue (Laravel Cloud managed queues), never an always-on worker. `queue.connection` now passes for sync in production with the worker expectation unset or false, instead of warning. Explicit expectation conflicts warn without blocking, even under `--strict`. Messages and docs point to managed queues or deliberate sync; the checks remain driver-based and public names stay unchanged. (#124)

## 0.1.2 - 2026-10-13

### Added

- Full structured preflight results and an exit-code summary in the application log, on the `standards` channel or the default. The summary includes counts per status, active skips and CI, strict and group selection options.
- Automatic stderr summaries and failed or advisory check lines when stdout is not a TTY, with explicit `--stderr` and `--no-stderr` overrides. JSON stdout is unchanged.
- Post-deploy verification instructions for the application log and hosting command runner, plus logging and stderr coverage in the production-only smoke test.

## 0.1.1 - 2026-10-13

### Fixed

- Installing next to Pest 5 no longer fails. The package dropped its `conflict` on `pestphp/pest` and `pestphp/pest-plugin-arch`, so apps on any Pest major can install it for the deploy preflight. The architecture checks still support Pest 4 (4.7+); with another Pest major they stop with a clear message, and the preflight is unaffected. CI installs the package beside Pest 5 and runs the preflight smoke test.

## 0.1.0 - 2026-10-13

### Added

- Configurable, rule-tagged Pest architecture tests for PHP boundaries, placement, CRUDDY controllers, media models, authentication callbacks, retired namespaces and no-dev discovery roots.
- An exact, dated and reasoned debt ratchet that rejects stale, duplicate and unknown-rule entries. Laravel, security and PHP presets are supported; the strict preset covers only the package's own source.
- `standards:preflight` with blocking and warning levels, secret-aware `--ci`, failure promotion with `--strict`, logged and persisted emergency `--skip` overrides, and machine-readable `--json` output.
- An app-check contract and registry, offline core configuration checks and bounded execution.
- Production installation without Pest or PHP-Parser, PHP 8.4/8.5 CI with no-dev smoke coverage, and Laravel Boost agent guidance.
