<?php

declare(strict_types=1);

namespace Tey\Standards;

use Composer\InstalledVersions;
use InvalidArgumentException;
use LogicException;
use Pest\Arch\Contracts\ArchExpectation;
use Pest\ArchPresets\Laravel;
use Pest\ArchPresets\Php;
use Pest\ArchPresets\Security;
use Pest\TestSuite;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\ParserFactory;
use PHPUnit\Framework\Assert;
use ReflectionClass;

final class Conformance
{
    /** Rules that only warn, whatever optionalRules says: reported, never failing. */
    public const WARN_ONLY = ['ui.dashboard-composition', 'ui.page-purpose', 'ui.surface-on-tinted-ground', 'brand.no-env-colours', 'tenant.queued-declared', 'flags.via-api', 'ui.tag-list', 'media.image-scoped', Checks\StoryfeedSideEffect::RULE];

    public const TESTS = [
        'actions' => '[actions] backend units use configured Action namespaces',
        'toast' => '[toast] outcomes use Toastable feedback',
        'mail' => '[mail] mail uses notifications and the configured composer',
        'providers' => '[providers] bootstrap providers survive a no-dev install',
        'descriptors' => '[descriptors] UI consumes descriptors without authorization checks',
        'js-imports' => '[js-imports] frontend imports name declared packages',
        'ui plus' => '[ui plus] add actions carry a plus icon',
        'ui new-tab' => '[ui new-tab] new-tab actions carry noopener and an external icon',
        'ui back-strip' => '[ui back-strip] a page\'s way back up is the kit\'s breakout strip, not a hand-written back link',
        'ui dropzone' => '[ui dropzone] only the configured dropzone owns file inputs',
        'ui toast' => '[ui toast] notifications use one configured toast path',
        'ui header-actions' => '[ui header-actions] a page header shows at most one primary and three visible actions',
        'styling.pure-tailwind' => '[styling.pure-tailwind] app UI styles with Tailwind classes and @theme tokens, not its own CSS',
        'ui.row-actions-declared' => '[ui.row-actions-declared] a table with row actions declares their shape (rowActions primary or variant), and its primary names a real action key (warn only)',
        'ui.row-action-label' => '[ui.row-action-label] row action labels are short verbs; the record goes in the accessible name and the confirm',
        'ui.kit-shell' => '[ui.kit-shell] signed-in pages use kit\'s Workspace Layout, not an app-owned header, once the shell is adopted',
        'operator' => '[operator] commands that write offer a dry run and a production guard',
        'integrations' => '[integrations] webhooks verify their sender and API calls go through a contract',
        'versioned-writes' => '[versioned-writes] query-builder writes on a versioned model bump its version',
        'tenant-aware' => '[tenant-aware] commands and queued jobs that touch tenant-scoped models run per tenant (spatie/laravel-multitenancy)',
        'flags.via-api' => '[flags.via-api] flags are raised and removed through HasFlags, not spatie\'s tag writers with the flag type (warn only)',
        'ui.tag-list' => '[ui.tag-list] a record\'s flags and tags show through the kit TagList, not a hand-rolled row of Badges (warn only)',
        'tenant.queued-declared' => '[tenant.queued-declared] every queued job, notification, mailable and listener declares TenantAware or NotTenantAware (warn only)',
        'tenant.scoped-exists' => '[tenant.scoped-exists] an exists rule on workspace records is scoped to the current workspace',
        'tenant.workspace-model' => '[tenant.workspace-model] a model on a workspace-keyed table uses BelongsToWorkspace',
        'browser.accessible' => '[browser.accessible] a browser test that visits a page checks it with axe (assertAccessible)',
        'notifications.chat-via-channel' => '[notifications.chat-via-channel] chat messages are Notifications sent through their channel (toSlack), not direct API calls',
        'media.image-scoped' => '[media.image-scoped] custom image transformations and drivers are registered in callAfterResolving(\'image\'), since the image manager is scoped (warn only)',
        'media.image-api' => '[media.image-api] userland image code uses Laravel\'s first-party image API; raw Imagick or GD only reads pixels, with a @raw-image reason',
        'packages.first-party' => '[packages.first-party] a Laravel first-party package (Cashier, Socialite, Wayfinder, laravel/ai, Reverb, Pennant…) is used where it does the job; other cases cite an approved exception',
        'events.feed-side-effect' => '[events.feed-side-effect] business work follows a domain event, not Storyfeed\'s ActivityPublished, ActivityDeleted or BatchClosed, and Actions don\'t publish inline; a feed-presentation listener says @feed-presentation (warn only)',
        'ui.page-purpose' => '[ui.page-purpose] each page ViewModel states @purpose <who>: <main job> (warn only)',
        'ui.page-view-model' => '[ui.page-view-model] every rendered page extends PageViewModel; widgets and partials use ViewModel; $standalone = true opts out',
        'ui.dashboard-composition' => '[ui.dashboard-composition] dashboard widgets: one feed at most, each kind in its column, every widget declares kind() (warn only)',
        'ui.surface-on-tinted-ground' => '[ui.surface-on-tinted-ground] on a tinted page ground, tables and forms sit on a card, not straight on the ground (warn only)',
        'brand.no-env-colours' => '[brand.no-env-colours] brand settings live in a committed config/brand.php, not KIT_BRAND_* env keys (warn only)',
        'destructive-db' => '[destructive-db] a service provider prohibits destructive database commands outside testing',
        'live.broadcast-now' => '[live.broadcast-now] the notice a live prop listens for is ShouldBroadcastNow',
        'vm.typed-pages' => '[vm.typed-pages] a page declares its props as its generated ViewModel type',
        'vm.shaped-arrays' => '[vm.shaped-arrays] a ViewModel prop that returns an array declares its shape',
        'vm.nested-reach' => '[vm.nested-reach] a page hands a structured prop whole to its child and reads none of its fields',
        'rls.ci-role' => '[rls.ci-role] with row-level security, CI and tests connect as a non-superuser, NOBYPASSRLS app role',
        'rls.runtime-grants' => '[rls.runtime-grants] a separate runtime database role is granted every table the migrator creates, not only those there at setup',
        'nightwatch.schedule-sampling' => '[nightwatch.schedule-sampling] a task scheduled every minute or more often has per-task Nightwatch sampling or ignoring',
        'vue.unbound-input' => '[vue.unbound-input] a kit InputSelect, InlineDropdown, InputRichText or InputCalendarDate is bound with v-model or @update:model-value',
        'vue.bare-handler-argument' => '[vue.bare-handler-argument] a native event bound to a bare handler name passes the Event as its first argument',
        'vm.page-size' => '[vm.page-size] a page stays under '.Checks\ViewModelPageSize::LIMIT.' lines; a larger one splits along its component tree into nested ViewModels',
        'ui.action-group' => '[ui.action-group] two or more adjacent action controls sit in a ButtonGroup, ActionBar, Toolbar or FormActions',
        'ui.row-actions' => '[ui.row-actions] table row actions are row descriptors for the DataTable row ActionBar, not controls placed in a cell',
        'ui.page-title-dup' => '[ui.page-title-dup] a section does not repeat the Page title, and the page create action sits in the Page header actions',
        'ui.no-outer-margins' => '[ui.no-outer-margins] a Page\'s children carry no outer margins, and a flush Page holds one full-bleed child',
        'ui.page-grid' => '[ui.page-grid] page-level columns are a PageGrid, not grid-cols and col-span utilities',
        'ui.primitive-pointers' => '[ui.primitive-pointers] hand-rolled versions of kit layout primitives point to the primitive',
        'ui.one-primary' => '[ui.one-primary] a page shows at most one filled (primary) button',
        'ui.row-name-link' => '[ui.row-name-link] a row links its record by name, not through an Open action',
        'ui.quiet-links' => '[ui.quiet-links] text links take the link, ink or muted tone, not text-primary',
        'ui.server-labels' => '[ui.server-labels] server Action labels: add actions keep the plus icon; no Submit, OK or Save changes',
        'ui.module-settings-layout' => '[ui.module-settings-layout] module settings pages render in the settings frame',
        'ui.destructive-confirm' => '[ui.destructive-confirm] a destructive action\'s confirm says whether it can be undone',
        'ui.action-label-length' => '[ui.action-label-length] action labels fit one line on a phone (24 characters, 4 words)',
        'ui.breadcrumb-labels' => '[ui.breadcrumb-labels] breadcrumb titles follow the label convention (New {type}, plain Edit, sent in full)',
        'ui.wording' => '[ui.wording] UI text avoids "e.g.", "click"/"tap", "please" and "View all"',
        'ui.menu-icons' => '[ui.menu-icons] every menu row resolves to an icon (the kit\'s verb map or its own icon), so no menu mixes icon and no-icon rows',
        'ui.dismiss-placement' => '[ui.dismiss-placement] an Alert or Banner\'s dismiss sits directly before its primary action',
        'ui.hand-list' => '[ui.hand-list] a list of rows is the kit\'s List and ListRow, not a divide-y list',
        'ui.hand-card' => '[ui.hand-card] a bordered bg-card panel is the kit\'s Card or Surface',
        'ui.hand-dl' => '[ui.hand-dl] a grid of terms and values is the kit\'s DescriptionList',
        'ui.hand-error' => '[ui.hand-error] a field\'s error shows in the kit\'s Field, FormError or an Alert, not a text-destructive p',
        'ui.connection-card' => '[ui.connection-card] a FormCard that replaces a saved credential or connection sits beside the kit\'s ConnectionCard',
        'ui.raw-controls' => '[ui.raw-controls] pages use the kit\'s Input, Button, Select, Textarea and Field, not raw controls',
        'inertia.pure' => '[inertia.pure] your own UI uses props and visits, not JSON endpoints or fetch/axios/useHttp; allowed surfaces carry a categorised one-line reason',

        '14' => '[rule 14] UI does not build host routes',
        '22' => '[rule 22] UI has no host PHP dependencies',
        '20' => '[rule 20] classes, controllers, pages and typed ViewModels follow configured placement',
        '21' => '[rule 21] controllers and routes are CRUDDY',
        '19' => '[rule 19] media models implement HasMedia and conversions avoid getPath',
        '29' => '[rule 29] no Fortify authentication callback',
        '32' => '[rule 32] capabilities and policies follow configured placement',
        '12' => '[rule 12] live PHP does not reference retired namespaces',
        '51' => '[rule 51] CI triggers conserve minutes without cancelling main',
        'pest-only' => '[pest-only] tests use Pest instead of PHPUnit test classes',
        'pest-browser-only' => '[pest-browser-only] an app\'s browser tests use Pest\'s browser plugin, not a Node suite',
        'no-pixel-pins' => '[no-pixel-pins] tests assert behaviour and relations, not pinned pixel, colour or font values',
        'php-tag' => '[php-tag] PHP files under the test and source roots open with <?php',
        'tia' => '[tia] local test runs require an explicit TIA choice',
        'boost' => '[boost] stack guidance and skills are present',
        'format-lint' => '[format-lint] the frontend is formatted and linted with Vite+ (vp check, sorting Tailwind classes) or, before an app moves, the house Prettier and ESLint config, enforced in CI',
        'guards.declared' => '[guards.declared] guards read declarations on routes and pages, not stored copies or written-out lists',
        '55' => '[rule 55] MCP capability declarations map UI, shared operations and parity tests',
        'no-dev' => '[no-dev boot] discovery roots do not depend on development tooling',
        'preset laravel' => '[preset laravel] stock Laravel conventions',
        'preset security' => '[preset security] no insecure PHP functions',
        'preset php' => '[preset php] no debugging or deprecated PHP functions',
    ];

    private readonly Source $source;

    private readonly Ratchet $ratchet;

    public function __construct(private readonly Configuration $config)
    {
        if (($missing = self::missingDependencies()) !== null) {
            throw new RuleUnavailable($missing);
        }

        self::assertSupportedPest(InstalledVersions::isInstalled('pestphp/pest') ? InstalledVersions::getPrettyVersion('pestphp/pest') : null);

        $this->source = new Source($config);
        $this->ratchet = new Ratchet($config->allowlist);
        $this->ratchet->assertRules(array_map('strval', array_keys(self::TESTS)));
    }

    /** Why architecture checks cannot run in this process (Pest, pest-plugin-arch or nikic/php-parser not loadable), or null when they can. */
    public static function missingDependencies(): ?string
    {
        if (! class_exists(TestSuite::class) || ! interface_exists(ArchExpectation::class) || ! class_exists(ParserFactory::class)) {
            return 'Architecture checks require pestphp/pest ^4.7 || ^5.0, pestphp/pest-plugin-arch ^4.0 || ^5.0 and nikic/php-parser ^5.0 in require-dev.';
        }

        return null;
    }

    /**
     * The architecture adapter reads reviewed Pest 4 and 5 internals. Other
     * majors may coexist with the deploy preflight, which never loads Pest.
     */
    public static function assertSupportedPest(?string $version): void
    {
        $major = $version === null ? null : (int) ltrim($version, 'v');

        if ($major !== null && (! in_array($major, [4, 5], true) || ($major === 4 && version_compare(ltrim($version, 'v'), '4.7.0', '<')))) {
            throw new LogicException("tey/standards architecture checks support Pest 4 (4.7+) and Pest 5; Pest {$version} is installed. The deploy preflight is unaffected.");
        }
    }

    public function assert(string $rule): void
    {
        if (in_array($rule, ['ui plus', 'ui new-tab', 'ui back-strip', 'ui dropzone', 'ui toast', 'ui header-actions', 'destructive-db', 'guards.declared', 'format-lint'], true) && ! in_array($rule, $this->config->optionalRules, true)) {
            Assert::markTestSkipped('Optional rule ['.$rule.'] is disabled; enable it in Configuration::optionalRules.');
        }

        $violations = $this->violations($rule);

        if ($rule === '51' && ! $this->config->ciEnforce) {
            Assert::markTestSkipped('Rule 51 is advisory until PREFLIGHT_CI_ENFORCE=true; run `php artisan standards:preflight --ci --only=ci` to see findings ('.count($violations).' findings).');
        }

        // Advisory until an app opts in: static write detection can miss a write or flag a non-write.
        if (in_array($rule, ['operator', 'integrations', 'vm.typed-pages', 'vm.shaped-arrays', 'vm.nested-reach', 'vue.bare-handler-argument', 'vue.unbound-input', 'nightwatch.schedule-sampling', 'rls.ci-role', 'rls.runtime-grants', 'inertia.pure', 'vm.page-size', 'tenant.scoped-exists', 'tenant.workspace-model', 'browser.accessible', 'notifications.chat-via-channel', 'media.image-api', ...Checks\Layout::RULES, ...Checks\UiPolish::ADVISORY_RULES, ...Checks\HandRolled::RULES], true) && ! in_array($rule, $this->config->optionalRules, true)) {
            // An allowlisted advisory that stopped firing is stale, as a findings entry is: fail on it, else skip as advisory.
            $stale = $this->quietStale($rule, $this->ratchet->staleAdvisories($rule, $violations));
            expect($stale)->toBe([], implode("\n", $stale));

            // Lead with the fixed phrase: Pest truncates a skip message to the row's width.
            Assert::markTestSkipped('advisory rule; see standards:check (opt in with Configuration::$optionalRules; '.count($violations).' findings).');
        }

        // Warn only, whatever optionalRules says: the findings are reported, the test never fails on them.
        if (in_array($rule, self::WARN_ONLY, true)) {
            Assert::markTestSkipped('Rule ['.$rule.'] warns only ('.count($violations).' findings).'.implode('', array_map(fn (array $violation): string => "\n".$violation['check'], $violations)));
        }

        // A finding the check marks advisory (a rule that checked nothing) is never a silent pass under Pest either: the test is skipped, saying why.
        $advisory = array_values(array_filter($violations, fn (array $violation): bool => ($violation['advisory'] ?? false) === true));

        // The layout rules mix advisory findings (a heuristic, or a primitive the kit hasn't shipped) with failing ones: only the failing ones ratchet.
        // An allowlist entry for an advisory finding is not stale, and the advisory finding itself never fails.
        if (in_array($rule, Checks\Layout::RULES, true)) {
            $quiet = array_map(fn (array $violation): string => 'violation: '.$violation['target'].' | '.$violation['check'], $advisory);
            $failures = $this->quietStale($rule, array_values(array_diff($this->ratchet->failures($rule, $violations), $quiet)));
            expect($failures)->toBe([], implode("\n", $failures));

            return;
        }

        // Rule 55 counts tool capabilities without an operation or ability as advisory while apps adopt the pattern: only its failing findings ratchet,
        // and a baselined advisory still counts as firing.
        if ($rule === '55') {
            $quiet = array_map(fn (array $violation): string => 'violation: '.$violation['target'].' | '.$violation['check'], $advisory);
            $failures = array_values(array_diff($this->ratchet->failures($rule, $violations), $quiet));
            expect($failures)->toBe([], implode("\n", $failures));

            return;
        }

        if ($advisory !== []) {
            Assert::markTestSkipped(implode("\n", array_map(fn (array $violation): string => $violation['check'].'. '.($violation['hint'] ?? ''), $advisory)));
        }

        $failures = $this->ratchet->failures($rule, $violations);
        expect($failures)->toBe([], implode("\n", $failures));
    }

    /**
     * Drops the stale-entry failures of a layout rule's advisory-by-kind checks (Layout::quiet): an allowlisted advisory that disappears is not a failure.
     *
     * @param  list<string>  $failures
     * @return list<string>
     */
    private function quietStale(string $rule, array $failures): array
    {
        if (! in_array($rule, Checks\Layout::RULES, true)) {
            return $failures;
        }
        $layout = new Checks\Layout($this->config);

        return array_values(array_filter($failures, fn (string $failure): bool => ! (str_starts_with($failure, 'stale exception, delete it: ')
            && $layout->quiet((string) substr($failure, strrpos($failure, ' | ') + 3)))));
    }

    /** @return list<array{target: string, check: string}> */
    public function violations(string $rule): array
    {
        if (in_array($rule, ['ui plus', 'ui new-tab', 'ui back-strip', 'ui dropzone', 'ui toast', 'ui header-actions', 'destructive-db', 'guards.declared', 'format-lint'], true) && ! in_array($rule, $this->config->optionalRules, true)) {
            return [];
        }

        $frontend = match ($rule) {
            'descriptors' => (new Checks\Descriptors)->violations($this->config),
            'js-imports' => (new Checks\JsImports)->violations($this->config),
            'ui plus' => (new Checks\UiPlus)->violations($this->config),
            'ui new-tab' => (new Checks\UiNewTab)->violations($this->config),
            'ui back-strip' => (new Checks\UiBackStrip)->violations($this->config),
            'ui dropzone' => (new Checks\UiDropzone)->violations($this->config),
            'ui toast' => (new Checks\UiToast)->violations($this->config),
            'ui header-actions' => (new Checks\UiHeaderActions)->violations($this->config, $this->source),
            'styling.pure-tailwind' => (new Checks\PureTailwind)->violations($this->config),
            'ui.kit-shell' => (new Checks\KitShell)->violations($this->config),
            'vm.typed-pages' => (new Checks\ViewModelTypedPages)->violations($this->config),
            'vm.shaped-arrays' => (new Checks\ViewModelShapedArrays($this->config, $this->source))->violations(),
            'vm.nested-reach' => (new Checks\ViewModelNestedReach)->violations($this->config),
            'vue.bare-handler-argument' => (new Checks\VueBareHandlerArgument)->violations($this->config),
            'vue.unbound-input' => (new Checks\VueUnboundInput)->violations($this->config),
            'nightwatch.schedule-sampling' => (new Checks\NightwatchScheduleSampling)->violations($this->config),
            'rls.ci-role' => (new Checks\RlsCiRole)->violations($this->config),
            'rls.runtime-grants' => (new Checks\RlsRuntimeGrants)->violations($this->config),
            'inertia.pure' => (new Checks\InertiaPure)->violations($this->config, $this->source),
            'vm.page-size' => (new Checks\ViewModelPageSize)->violations($this->config),
            'ui.action-group', 'ui.row-actions', 'ui.page-title-dup', 'ui.no-outer-margins', 'ui.page-grid', 'ui.primitive-pointers', 'ui.row-action-label', 'ui.row-actions-declared' => (new Checks\Layout($this->config))->violations($rule),
            'ui.one-primary', 'ui.row-name-link', 'ui.quiet-links', 'ui.server-labels', 'ui.module-settings-layout', 'ui.destructive-confirm', 'ui.action-label-length', 'ui.dismiss-placement', 'ui.breadcrumb-labels', 'ui.menu-icons', 'ui.wording' => (new Checks\UiPolish($this->config))->violations($rule),
            'ui.hand-list', 'ui.hand-card', 'ui.hand-dl', 'ui.hand-error', 'ui.raw-controls', 'ui.connection-card' => (new Checks\HandRolled($this->config))->violations($rule),
            default => null,
        };
        if ($frontend !== null) {
            return $frontend;
        }

        if ($rule === '51') {
            return array_map(fn (array $finding): array => ['target' => $finding['workflow'], 'check' => $finding['job'].' | '.$finding['reason']],
                (new CiTriggers($this->config->base, $this->config->ciDefaultBranches, $this->config->ciDistribution, $this->config->ciDrafts, pushToMain: $this->config->ciPushToMain))->findings());
        }

        if (in_array($rule, ['actions', 'toast', 'mail', 'providers', 'operator', 'integrations'], true)) {
            $check = match ($rule) {
                'integrations' => new Checks\Integrations($this->config, $this->source),
                'operator' => new Checks\OperatorCommands($this->config, $this->source),
                'actions' => new Checks\Actions($this->config, $this->source),
                'toast' => new Checks\Toast($this->config, $this->source),
                'mail' => new Checks\Mail($this->config, $this->source),
                'providers' => new Checks\Providers($this->config, $this->source),
            };

            return $check->violations();
        }

        if (in_array($rule, ['pest-only', 'pest-browser-only', 'no-pixel-pins', 'php-tag', 'tia', 'boost', 'format-lint'], true)) {
            return match ($rule) {
                'pest-only' => (new Checks\PestOnly($this->config))->violations(),
                'pest-browser-only' => (new Checks\PestBrowserOnly($this->config))->violations(),
                'no-pixel-pins' => (new Checks\NoPixelPins($this->config))->violations(),
                'php-tag' => (new Checks\PhpTag($this->config))->violations(),
                'tia' => (new Checks\Tia($this->config))->violations(),
                'boost' => (new Checks\Boost($this->config))->violations(),
                'format-lint' => (new Checks\FormatLint($this->config))->violations(),
            };
        }

        if ($rule === 'versioned-writes') {
            return (new Checks\VersionedWrites($this->config, $this->source))->violations();
        }

        if ($rule === 'guards.declared') {
            return (new Checks\GuardsDeclared($this->config, $this->source))->violations();
        }

        // Warn only: every finding is advisory, whatever optionalRules says.
        if ($rule === 'ui.page-purpose') {
            return (new Checks\PagePurpose($this->config, $this->source))->violations();
        }

        if ($rule === 'ui.page-view-model') {
            return (new Checks\UiPageViewModel($this->config, $this->source))->violations();
        }

        if ($rule === 'ui.dashboard-composition') {
            return (new Checks\DashboardComposition($this->config, $this->source))->violations();
        }

        // Warn only: every finding is advisory, whatever optionalRules says.
        if ($rule === 'ui.surface-on-tinted-ground') {
            return (new Checks\SurfaceOnTintedGround($this->config, $this->source))->violations();
        }

        // Warn only: every finding is advisory, whatever optionalRules says.
        if ($rule === 'brand.no-env-colours') {
            return (new Checks\BrandNoEnvColours($this->config))->violations();
        }

        if ($rule === 'notifications.chat-via-channel') {
            return (new Checks\ChatViaChannel($this->config, $this->source))->violations();
        }

        if ($rule === 'media.image-scoped') {
            return Checks\ImageScoped::violations($this->config);
        }

        if ($rule === 'media.image-api') {
            return (new Checks\ImageApi($this->config, $this->source))->violations();
        }

        if ($rule === Checks\StoryfeedSideEffect::RULE) {
            return (new Checks\StoryfeedSideEffect($this->config, $this->source))->violations();
        }

        if ($rule === Checks\FirstParty::RULE) {
            return (new Checks\FirstParty($this->config, $this->source))->violations();
        }

        if ($rule === 'browser.accessible') {
            return (new Checks\BrowserAccessible($this->config))->violations();
        }

        if ($rule === 'tenant.workspace-model') {
            return (new Checks\TenantAware($this->config, $this->source))->unscopedWorkspaceModels();
        }

        if ($rule === 'tenant.scoped-exists') {
            return (new Checks\ScopedExists($this->config, $this->source))->violations();
        }

        if ($rule === 'flags.via-api') {
            return Checks\FlagTags::viaApi($this->config, $this->source);
        }

        if ($rule === 'ui.tag-list') {
            return Checks\FlagTags::tagList($this->config);
        }

        if ($rule === 'tenant.queued-declared') {
            return (new Checks\TenantAware($this->config, $this->source))->undeclaredQueued();
        }

        if ($rule === 'tenant-aware') {
            return (new Checks\TenantAware($this->config, $this->source))->violations();
        }

        if ($rule === 'live.broadcast-now') {
            return (new Checks\LiveBroadcastNow($this->config, $this->source))->violations();
        }

        if ($rule === 'destructive-db') {
            return (new Checks\DestructiveDb($this->config, $this->source))->violations();
        }

        if ($rule === '55') {
            return (new Checks\McpParity($this->config->base, $this->config->mcpManifest, $this->config->routeRoots, $this->config->mcpRouteExclusions))->violations();
        }

        $classes = $this->source->classes();

        return match ($rule) {
            '14' => $this->routes(),
            '22' => $this->dependencies($this->config->uiRoots, $this->config->hostNamespaces, $this->config->uiNamespaces),
            '20' => $this->placement($classes),
            '21' => [...$this->cruddy(), ...(new Checks\ControllerBodies($this->config, $this->source))->violations()],
            '19' => $this->media($classes),
            '29' => $this->fortify(),
            '32' => $this->roles($classes),
            '12' => $this->retired(),
            'no-dev' => $this->dependencies($this->config->discoveryRoots, $this->config->developmentNamespaces, $this->config->safeAttributes, attributesOnly: true),
            'preset laravel', 'preset security', 'preset php' => $this->preset($rule, $classes),
            default => throw new InvalidArgumentException("Unknown conformance rule [{$rule}]."),
        };
    }

    /** @param list<string> $roots
     * @param  list<string>  $banned
     * @param  list<string>  $allowed
     * @return list<array{target: string, check: string}>
     */
    private function dependencies(array $roots, array $banned, array $allowed = [], bool $attributesOnly = false): array
    {
        $violations = [];
        $gated = $attributesOnly ? $this->devGated($banned) : [];

        foreach ($this->source->files($roots) as $path => $text) {
            if (isset($gated[$path])) {
                continue;
            }
            $names = (new NodeFinder)->findInstanceOf($this->source->nodes($path), Node\Name::class);
            // no-dev: a reference that only runs when its class exists is safe, and so is the import of a class every use of which is guarded.
            $unguarded = [];
            $used = [];
            foreach ($attributesOnly ? $names : [] as $name) {
                if (! $name->getAttribute('parent') instanceof Node\UseItem) {
                    $used[$name->toString()] = true;
                    if (! Checks\Providers::guarded($name)) {
                        $unguarded[$name->toString()] = true;
                    }
                }
            }

            foreach ($names as $name) {
                $dependency = $name->toString();
                $parent = $name->getAttribute('parent');
                $permitted = $attributesOnly
                    ? (in_array($dependency, $allowed, true) && ($parent instanceof Node\Attribute || $parent instanceof Node\UseItem))
                        || ($parent instanceof Node\UseItem ? isset($used[$dependency]) && ! isset($unguarded[$dependency]) : Checks\Providers::guarded($name))
                    : Source::within($dependency, $allowed);

                if (Source::within($dependency, $banned) && ! $permitted) {
                    $violations[] = ['target' => $path, 'check' => 'depends on '.$dependency];
                }
            }
        }

        return array_values(array_unique($violations, SORT_REGULAR));
    }

    /**
     * no-dev: the files of app classes that only ever load on a dev install. Such a class (a provider extending a dev package's provider, say) is
     * registered only in bootstrap/providers.php, and only under `class_exists(D::class)` for a development class D that its own file extends or
     * references. Fail closed: any other reference to the class, in a source or discovery root, bootstrap/, config/ or routes/ (config/app.php
     * providers, a register() call, a string), and it is checked as usual.
     *
     * @param  list<string>  $banned
     * @return array<string, true> path => true
     */
    private function devGated(array $banned): array
    {
        $roots = array_values(array_unique(array_filter([...$this->config->sourceRoots, ...$this->config->discoveryRoots, 'bootstrap', 'config', 'routes'],
            fn (string $root): bool => (glob($this->config->base.'/'.$root, GLOB_ONLYDIR) ?: []) !== [])));
        $files = $this->source->files($roots);
        $declared = [];
        foreach ($files as $path => $text) {
            foreach ((new NodeFinder)->findInstanceOf($this->source->nodes($path), Node\Stmt\Class_::class) as $class) {
                if (isset($class->namespacedName)) {
                    $declared[$class->namespacedName->toString()] = $path;
                }
            }
        }
        $references = fn (string $path): array => array_map(fn (Node\Name $name): string => $name->toString(), (new NodeFinder)->findInstanceOf($this->source->nodes($path), Node\Name::class));

        $guarded = [];
        $refused = [];
        foreach ($files as $path => $text) {
            foreach ((new NodeFinder)->find($this->source->nodes($path), fn (Node $node): bool => $node instanceof Node\Name || $node instanceof Node\Scalar\String_) as $node) {
                $class = $node instanceof Node\Name ? $node->toString() : ltrim($node->value, '\\');
                if (! isset($declared[$class]) || $declared[$class] === $path || $node->getAttribute('parent') instanceof Node\UseItem) {
                    continue;
                }
                $dev = array_filter(Checks\Providers::guardsAround($node), fn (string $guard): bool => Source::within($guard, $banned) && in_array($guard, $references($declared[$class]), true));
                if ($path === 'bootstrap/providers.php' && $node instanceof Node\Name && $dev !== []) {
                    $guarded[$class] = true;
                } else {
                    $refused[$class] = true;
                }
            }
        }

        $gated = [];
        foreach (array_keys(array_diff_key($guarded, $refused)) as $class) {
            $gated[$declared[$class]] = true;
        }

        return $gated;
    }

    /** @return list<array{target: string, check: string}> */
    private function routes(): array
    {
        $violations = [];

        foreach ($this->source->files($this->config->uiRoots) as $path => $text) {
            foreach ((new NodeFinder)->find($this->source->nodes($path), fn (Node $node): bool => $node instanceof Node\Expr\FuncCall || $node instanceof Node\Expr\StaticCall) as $call) {
                $route = $call instanceof Node\Expr\FuncCall
                    ? $call->name instanceof Node\Name && in_array($call->name->toString(), ['route', 'to_route'], true)
                    : $call instanceof Node\Expr\StaticCall && $call->class instanceof Node\Name && $call->class->toString() === 'Illuminate\\Support\\Facades\\Route';

                if ($route) {
                    $violations[] = ['target' => $path, 'check' => 'builds a host route'];
                }
            }
        }

        return array_values(array_unique($violations, SORT_REGULAR));
    }

    /** @param array<class-string, string> $classes
     * @return list<array{target: string, check: string}>
     */
    private function placement(array $classes): array
    {
        $violations = [];

        foreach ($classes as $class => $path) {
            $reflection = new ReflectionClass($class);
            $expected = [];

            foreach ($this->config->classRoots as $root => $namespace) {
                if (Source::within($class, [$namespace])) {
                    $expected[] = $root.'/'.str_replace('\\', '/', substr($class, strlen($namespace) + 1)).'.php';
                }
            }

            if (! in_array($path, $expected, true)) {
                $violations[] = ['target' => $path, 'check' => 'class does not match configured PSR-4 placement'];
            }

            if (str_ends_with($class, $this->config->controllerSuffix) && ! $this->source->inside($path, $this->config->controllerRoots)) {
                $violations[] = ['target' => $class, 'check' => 'controller outside configured Http controllers'];
            }

            $typed = $this->config->typedViewModel;
            // The typed base and the compatibility bases (viewModelBases, such as the kit's ViewModel that kit-vue pages need) all count.
            $bases = array_values(array_unique(array_filter([$typed, ...$this->config->viewModelBases])));
            $extends = array_filter($bases, fn (string $base): bool => (class_exists($base) || interface_exists($base)) && $reflection->isSubclassOf($base)) !== [];
            $viewModel = str_ends_with($class, $this->config->viewModelSuffix) || $extends;

            if (! $viewModel || in_array($class, $this->config->viewModelBases, true)) {
                continue;
            }

            if (! $this->source->inside($path, $this->config->viewModelRoots)) {
                $violations[] = ['target' => $class, 'check' => 'ViewModel outside configured roots'];
            }

            foreach (Native::failures(expect($class)->toHaveSuffix($this->config->viewModelSuffix), $class) as $failure) {
                $violations[] = ['target' => $class, 'check' => 'ViewModel needs configured suffix'];
            }

            // Pest's toExtend, as before, against each configured base: the class passes when it extends any of them.
            if ($typed !== '' && array_filter($bases, fn (string $base): bool => Native::failures(expect($class)->toExtend($base), $class) === []) === []) {
                $violations[] = ['target' => $class, 'check' => 'ViewModel must extend typed base'];
            }
        }

        foreach ($this->source->files($this->config->pageRoots, '*.vue') as $path => $text) {
            if (! PageConventions::validPath($path, $this->config->pageScaffolds)) {
                $violations[] = ['target' => $path, 'check' => 'page path must use PascalCase except configured scaffolds'];
            }
        }

        return $violations;
    }

    /** @return list<array{target: string, check: string}> */
    private function cruddy(): array
    {
        $report = (new CruddyGuard(
            $this->config->base, $this->config->controllerRoots, $this->config->routeRoots,
            searchRoots: array_keys($this->config->classRoots), controllerSuffix: $this->config->controllerSuffix,
            routeDirectory: $this->config->routeDirectory,
        ))->run();

        if (! $report['verified']) {
            throw new InvalidArgumentException('CRUDDY roots reach no controllers or routes: not verified.');
        }

        return array_values(array_map(fn (array $violation): array => ['target' => $violation['file'], 'check' => $violation['kind'].' | '.$violation['subject']], $report['violations']));
    }

    /** @param array<class-string, string> $classes
     * @return list<array{target: string, check: string}>
     */
    private function media(array $classes): array
    {
        $violations = [];

        foreach ($classes as $class => $path) {
            // A trait cannot implement an interface; the classes that use it are checked through their expanded trait list below.
            if ((new ReflectionClass($class))->isTrait()) {
                continue;
            }

            $traits = [];

            for ($reflection = new ReflectionClass($class); $reflection !== false; $reflection = $reflection->getParentClass()) {
                $traits = [...$traits, ...$reflection->getTraitNames()];
            }

            for ($index = 0; $index < count($traits); $index++) {
                $traits = array_values(array_unique([...$traits, ...(new ReflectionClass($traits[$index]))->getTraitNames()]));
            }

            if (in_array($this->config->mediaTrait, $traits, true)) {
                foreach (Native::failures(expect($class)->toImplement($this->config->mediaInterface), $class) as $failure) {
                    $violations[] = ['target' => $class, 'check' => 'media model must implement HasMedia'];
                }
            }
        }

        foreach ($this->source->files($this->config->sourceRoots) as $path => $text) {
            foreach ((new NodeFinder)->find($this->source->nodes($path), fn (Node $node): bool => $node instanceof Node\Expr\MethodCall || $node instanceof Node\Expr\NullsafeMethodCall) as $call) {
                if (($call instanceof Node\Expr\MethodCall || $call instanceof Node\Expr\NullsafeMethodCall)
                    && $call->name instanceof Node\Identifier && strtolower($call->name->toString()) === 'getpath') {
                    $violations[] = ['target' => $path, 'check' => 'getPath call: measure conversions through the disk'];
                }
            }
        }

        return array_values(array_unique($violations, SORT_REGULAR));
    }

    /** @return list<array{target: string, check: string}> */
    private function fortify(): array
    {
        $violations = [];

        foreach ($this->source->files($this->config->sourceRoots) as $path => $text) {
            foreach ((new NodeFinder)->findInstanceOf($this->source->nodes($path), Node\Expr\StaticCall::class) as $call) {
                if ($call->class instanceof Node\Name && $call->class->toString() === 'Laravel\\Fortify\\Fortify'
                    && $call->name instanceof Node\Identifier && strtolower($call->name->toString()) === 'authenticateusing') {
                    $violations[] = ['target' => $path, 'check' => 'Fortify::authenticateUsing is forbidden'];
                }
            }
        }

        return array_values(array_unique($violations, SORT_REGULAR));
    }

    /** @param array<string, string> $classes
     * @return list<array{target: string, check: string}>
     */
    private function roles(array $classes): array
    {
        $violations = [];

        foreach ($classes as $class => $path) {
            foreach ($this->config->placements as $suffix => $roots) {
                if (str_ends_with($class, $suffix) && ! $this->source->inside($path, $roots)) {
                    $violations[] = ['target' => $class, 'check' => $suffix.' outside configured placement'];
                }
            }
        }

        return $violations;
    }

    /** @return list<array{target: string, check: string}> */
    private function retired(): array
    {
        $violations = [];

        foreach ($this->config->retired as $namespace => $ownRoots) {
            foreach ($this->dependencies($this->config->sourceRoots, [$namespace]) as $violation) {
                if (! $this->source->inside($violation['target'], $ownRoots)) {
                    $violations[] = $violation;
                }
            }
        }

        return $violations;
    }

    /** @param array<string, string> $classes
     * @return list<array{target: string, check: string}>
     */
    private function preset(string $rule, array $classes): array
    {
        $type = match ($rule) {
            'preset laravel' => Laravel::class,
            'preset security' => Security::class,
            'preset php' => Php::class,
            default => throw new InvalidArgumentException("Unknown conformance preset [{$rule}]."),
        };
        $paths = [];

        foreach ($classes as $class => $path) {
            // Seeders and factories make fake data with rand()/mt_rand(), which is normal there: leave them out of the security preset only.
            if ($rule === 'preset security' && $this->source->inside($path, $this->config->securityExemptRoots)) {
                continue;
            }

            $paths[realpath($this->config->base.'/'.$path) ?: $this->config->base.'/'.$path] = $class;
        }

        // A modular app's module code is not stock Laravel: its namespaces in presetIgnores are left out of the Laravel preset only.
        $failures = Native::preset($type, array_values($this->config->classRoots), $paths, $rule === 'preset laravel' ? $this->config->presetIgnores : []);

        if ($rule !== 'preset security') {
            return $failures;
        }

        // unserialize() with a literal allowed_classes list (or false) cannot instantiate an arbitrary class: drop that finding when every use in the file is that shape.
        return array_values(array_filter($failures, fn (array $failure): bool => ! (str_contains($failure['check'], "'unserialize'")
            && isset($classes[$failure['target']]) && $this->restrictedUnserialize($classes[$failure['target']]))));
    }

    /**
     * Whether the file calls unserialize() at least once and only ever as unserialize($data, ['allowed_classes' => false | [Foo::class, ...]]).
     * Fails closed: no options, `true`, a variable options array or allowed_classes, a spread, other keys only, a duplicate allowed_classes key,
     * a first-class callable, or the name as a string (a callable such as array_map('unserialize', ...)) all keep the finding.
     */
    private function restrictedUnserialize(string $path): bool
    {
        $nodes = $this->source->nodes($path);
        $finder = new NodeFinder;
        $calls = $finder->find($nodes, fn (Node $node): bool => $node instanceof Node\Expr\FuncCall && $node->name instanceof Node\Name && strtolower($node->name->getLast()) === 'unserialize');

        if ($calls === [] || $finder->findFirst($nodes, fn (Node $node): bool => $node instanceof Node\Scalar\String_ && strtolower(ltrim($node->value, '\\')) === 'unserialize') !== null) {
            return false;
        }

        foreach ($calls as $call) {
            if (! $call instanceof Node\Expr\FuncCall || $call->isFirstClassCallable() || count($call->getArgs()) !== 2) {
                return false;
            }

            [$data, $options] = $call->getArgs();

            if ($data->unpack || $options->unpack || $data->name !== null || ($options->name !== null && $options->name->toString() !== 'options') || ! $options->value instanceof Node\Expr\Array_) {
                return false;
            }

            $allowed = array_values(array_filter($options->value->items, fn (?Node\ArrayItem $item): bool => $item !== null && $item->key instanceof Node\Scalar\String_ && $item->key->value === 'allowed_classes'));
            $keyed = array_filter($options->value->items, fn (?Node\ArrayItem $item): bool => $item === null || $item->unpack || ! $item->key instanceof Node\Scalar\String_);

            if (count($allowed) !== 1 || $keyed !== [] || $allowed[0]->byRef) {
                return false;
            }

            $value = $allowed[0]->value;
            $false = $value instanceof Node\Expr\ConstFetch && $value->name->toLowerString() === 'false';
            $list = $value instanceof Node\Expr\Array_ && array_filter($value->items, fn (?Node\ArrayItem $item): bool => $item === null || $item->unpack || $item->byRef || $item->key !== null
                || ! $item->value instanceof Node\Expr\ClassConstFetch || ! $item->value->class instanceof Node\Name || ! $item->value->name instanceof Node\Identifier
                || $item->value->name->toLowerString() !== 'class') === [];

            if (! $false && ! $list) {
                return false;
            }
        }

        return true;
    }
}
