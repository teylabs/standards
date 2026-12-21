<?php

declare(strict_types=1);

namespace Tey\Standards\Enforcement;

use Closure;
use Illuminate\Support\Str;
use InvalidArgumentException;
use JsonException;
use stdClass;
use Tey\Standards\Checks\McpParity;
use Tey\Standards\Checks\McpRoutes;
use Tey\Standards\Configuration;
use Tey\Standards\Patterns\Compiler;
use Tey\Standards\Patterns\Leaf;
use Tey\Standards\Patterns\PatternCatalog;

/**
 * Emits conformant code for a pattern leaf. Units tey/mod generates (model,
 * policy, job, notification) run its make:* command and then get the
 * standards stamp; units with no mod generator (crud, page, action,
 * capability-tool, settings-section, command) come from recipe stubs, which an app or kit
 * can override with standards.make.stubs. Every file carries the leaf's pattern
 * stamp (a crud resource stamps each file with the leaf it implements); existing
 * files are never overwritten.
 */
final class Maker
{
    /** Unit => the tey/mod generator it delegates to. */
    public const DELEGATED = [
        'model' => 'make:model',
        'policy' => 'make:policy',
        'job' => 'make:job',
        'notification' => 'make:notification',
    ];

    /**
     * @param  array{namespace?: string, app?: string, pages?: string, routes?: string, tests?: string, stubs?: ?string}  $paths
     * @param  list<string>  $generators  make:* commands available through tey/mod; empty when it is not installed
     * @param  (Closure(string, array<string, mixed>): int)|null  $run  runs an artisan command
     */
    public function __construct(
        private readonly string $base,
        private readonly PatternCatalog $catalog,
        private readonly array $paths = [],
        private readonly array $generators = [],
        private readonly ?Closure $run = null,
        private readonly ?bool $kit = null,
        private readonly ?bool $media = null,
        private readonly ?HostShape $host = null,
        private readonly bool $dryRun = false,
        private readonly ?bool $rls = null,
    ) {}

    /** What a dry run would write, or what a run wrote: project-relative path => contents. @var array<string, string> */
    private array $overlay = [];

    /** Each file written (or, in a dry run, planned): its path, its kind and whether it was created or modified. @var list<array{path: string, type: string, action: string}> */
    private array $planned = [];

    private ?string $leafId = null;

    /** Names this run moved to the host's placement: a conventional class name, page render name or route-file path => the host's. @var array<string, string> */
    private array $renames = [];

    /** The namespace each placed PHP file declares instead of its conventional one: placed path => [conventional, placed]. @var array<string, array{0: string, 1: string}> */
    private array $namespaces = [];

    /** The leaf the last make stamped (null before one runs). */
    public function leafId(): ?string
    {
        return $this->leafId;
    }

    /**
     * The files the last make() wrote, or planned in a dry run: path, kind (`class`, `test`, `page`, `routes`, `migration`, `config` and so on) and
     * `created` or `modified`.
     *
     * @return list<array{path: string, type: string, action: string}>
     */
    public function planned(): array
    {
        return $this->planned;
    }

    /** The suffix each unit adds to the names it writes, so a name given with it is not doubled. */
    public const SUFFIXES = ['workbench' => ['Workbench'], 'capability-tool' => ['Tool'], 'settings-section' => ['SettingsController', 'Controller', 'Settings'], 'page' => ['Controller', 'Page'], 'webhook' => ['Webhook'], 'api-client' => ['Client'], 'crud' => ['Controller', 'Resource']];

    /** The name without the unit's own suffix (`SlideWorkbench` for a workbench is `Slide`); a name that is only the suffix is kept. */
    public static function base(string $unit, string $name): string
    {
        foreach (self::SUFFIXES[$unit] ?? [] as $suffix) {
            if (strlen($name) > strlen($suffix) && str_ends_with($name, $suffix)) {
                return substr($name, 0, -strlen($suffix));
            }
        }

        return $name;
    }

    /**
     * The tey/kit features a unit's code uses: the workspace-owned recipes need workspaces and access, an MCP tool needs mcp, and the pages and settings
     * sections the kit's core.
     *
     * @param  list<string>  $options
     * @return list<string>
     */
    public static function features(string $unit, string $flavor, array $options): array
    {
        return match (true) {
            $unit === 'crud' => ['core', 'workspaces', 'access', ...(in_array('mcp', $options, true) ? ['mcp'] : [])],
            $unit === 'workbench' => ['core', 'workspaces', 'access'],
            $unit === 'model' && $flavor === 'domain' && in_array('tenant', $options, true) => ['core', 'workspaces'],
            $unit === 'capability-tool' => ['core', 'mcp'],
            in_array($unit, ['page', 'settings-section'], true) => ['core'],
            default => [],
        };
    }

    /** Whether a unit and flavor run tey/mod's generator: model --flavor=domain is standards' own. */
    public static function delegates(string $unit, string $flavor): bool
    {
        return isset(self::DELEGATED[$unit]) && ! ($unit === 'model' && $flavor === 'domain');
    }

    /** model --flavor=domain flags; `enum=<field>:<Enum>` may repeat. */
    public const MODEL_OPTIONS = ['tenant', 'soft-deletes', 'media', 'sortable'];

    /** page flags: `breakout` (the kit.breakout route default); `public=<why>` may also be given. */
    public const PAGE_OPTIONS = ['breakout'];

    /** crud options: the flags that add to the resource. */
    public const CRUD_OPTIONS = ['bulk', 'mcp', 'soft-deletes'];

    /**
     * @param  list<string>  $options  crud only: any of CRUD_OPTIONS
     * @return list<string> the project-relative files written or changed
     */
    public function make(string $unit, string $name, string $flavor, ?string $leafId = null, array $options = []): array
    {
        $written = $this->unit($unit, $name, $flavor, $leafId, $options);

        return [...$written, ...$this->declareRoutes($unit, self::base($unit, $name), $options)];
    }

    /**
     * Declares every mutating route this run wrote in the host's capability manifest (rule 55), merged idempotently: a route already listed anywhere is left
     * alone. A crud --mcp route goes in the `routes` of the manifest's `<table>.write` capability when that capability exists; every other route goes in a
     * entry `generated.<unit>.<name>`: `uiOnly: "webhook"` for a webhook unit, else `status: "missing"`, a recorded gap rule 55 reports until the route gets its MCP tool. A host without a manifest, or with one that is not a JSON object with a capabilities
     * list, is left untouched: rule 55 already reports it.
     *
     * @param  list<string>  $options
     * @return list<string>
     */
    private function declareRoutes(string $unit, string $name, array $options): array
    {
        $manifest = 'docs/mcp-capabilities.json';
        $sources = [];
        foreach ($this->overlay as $path => $contents) {
            if (self::kind($path) === 'routes') {
                $sources[$path] = $contents;
            }
        }
        if ($sources === [] || ! $this->exists($manifest)) {
            return [];
        }
        try {
            $data = json_decode($this->read($manifest), flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return [];
        }
        if (! $data instanceof stdClass || ! is_array($data->capabilities ?? null) || ! array_is_list($data->capabilities)) {
            return [];
        }
        $declared = [];
        foreach ($data->capabilities as $capability) {
            foreach (is_array($capability->routes ?? null) ? $capability->routes : [] as $key) {
                is_string($key) && $declared[] = McpParity::routeKey($key);
            }
        }
        $keys = [];
        foreach ((new McpRoutes($this->base, [], $sources))->routes as $route) {
            if (array_intersect(McpRoutes::keys($route), $declared) === []) {
                $keys[] = $route['name'] ?? explode('|', $route['methods'])[0].' '.$route['uri'];
            }
        }
        $keys = array_values(array_unique($keys));
        if ($keys === []) {
            return [];
        }
        // The write scope the generated tools declare: kebab case, as every generated capability name is.
        $mcp = $unit === 'crud' && in_array('mcp', $options, true) ? $this->crudCapability($name, $options)[0].'.write' : null;
        $placeholder = 'generated.'.$unit.'.'.Str::kebab($name);
        $target = null;
        foreach ($data->capabilities as $capability) {
            if ($capability instanceof stdClass && $mcp !== null && ($capability->id ?? null) === $mcp && ! property_exists($capability, 'uiOnly')) {
                $target = $capability;
                break;
            }
        }
        foreach ($target === null ? $data->capabilities : [] as $capability) {
            if ($capability instanceof stdClass && ($capability->id ?? null) === $placeholder) {
                $target = $capability;
            }
        }
        if ($target === null) {
            // A provider callback is a true rule 55 exception; any other generated write is a gap until its tool ships.
            $target = (object) ['id' => $placeholder, ...($unit === 'webhook' ? ['uiOnly' => 'webhook'] : ['status' => 'missing']), 'routes' => []];
            $data->capabilities[] = $target;
        }
        $target->routes = array_values(array_unique([...(is_array($target->routes ?? null) ? $target->routes : []), ...$keys]));

        return [$this->write($manifest, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION)."\n")];
    }

    /**
     * @param  list<string>  $options
     * @return list<string>
     */
    private function unit(string $unit, string $name, string $flavor, ?string $leafId, array $options): array
    {
        if (! in_array($flavor, Compiler::UNITS[$unit] ?? [], true)) {
            throw new InvalidArgumentException("Unknown unit or flavor {$unit} --flavor={$flavor}. Units: ".implode('; ', array_map(fn (string $u, array $f): string => $u.' ('.implode('|', $f).')', array_keys(Compiler::UNITS), Compiler::UNITS)).'.');
        }

        if (preg_match('/^[A-Z][A-Za-z0-9]*$/D', $name) !== 1) {
            throw new InvalidArgumentException('Name must be StudlyCase, for example Invoices.');
        }
        // A name that already carries the unit's suffix (SlideWorkbench, BillingSettings, ReadPostsTool) is the base name: the suffix is never doubled.
        $name = self::base($unit, $name);

        $leaf = $this->leafId = $leafId ?? $this->leaf($unit, $flavor);

        if ($leafId !== null) {
            $node = $this->catalog->node($leafId);

            if (! $node instanceof Leaf || $node->make !== "standards:make {$unit} --flavor={$flavor}") {
                throw new InvalidArgumentException("Leaf [{$leafId}] is not scaffolded by standards:make {$unit} --flavor={$flavor}.");
            }
        }

        $allowed = match (true) {
            $unit === 'crud' => self::CRUD_OPTIONS,
            $unit === 'command', $unit === 'job' => ['landlord'],
            $unit === 'page' => self::PAGE_OPTIONS,
            $unit === 'model' && $flavor === 'domain' => self::MODEL_OPTIONS,
            default => [],
        };
        $unknown = array_values(array_filter($options, fn (string $option): bool => ! in_array($option, $allowed, true) && ! ($unit === 'model' && $flavor === 'domain' && str_starts_with($option, 'enum=')) && ! ($unit === 'page' && str_starts_with($option, 'public=')) && ! ($unit === 'crud' && str_starts_with($option, 'capability='))));

        if ($unknown !== []) {
            throw new InvalidArgumentException('Unknown option --'.implode(', --', $unknown).' for '.$unit.($unit === 'model' ? ' --flavor='.$flavor : '').'.');
        }

        // Code is only emitted against tey/kit features the host has adopted.
        // A workspace's settings section (made in a module, or for the settings.workspace leaf) runs inside a workspace behind a policy.
        $workspaceSettings = $unit === 'settings-section' && ((string) $this->host?->module !== '' || $leaf === 'settings.workspace');
        // Without --leaf the first leaf sharing the make command is a person's (settings.form): a module's section is stamped as the workspace's.
        if ($workspaceSettings && $leafId === null && $flavor === 'form') {
            $leaf = $this->leafId = 'settings.workspace';
        }
        $needed = $workspaceSettings ? ['core', 'workspaces', 'access'] : self::features($unit, $flavor, $options);
        $missing = $this->host?->missingFeatures($needed) ?? [];
        if ($missing !== []) {
            throw new InvalidArgumentException("{$unit} needs tey/kit's ".implode(' and ', $missing).' feature'.(count($missing) > 1 ? 's' : '').', which this app has not adopted. Add '.(count($missing) > 1 ? 'them' : 'it').' first: php artisan kit:add '.implode(' ', $missing));
        }
        if (! isset(self::DELEGATED[$unit]) || ($unit === 'model' && $flavor === 'domain')) {
            $this->host?->requireModule();
        }

        if ($unit === 'model' && $flavor === 'domain') {
            return $this->emitModel($name, $options, $leaf);
        }

        if (isset(self::DELEGATED[$unit])) {
            $created = $this->delegate(self::DELEGATED[$unit], $name, $leaf);

            return $unit === 'job' ? $this->tenantJob($created, in_array('landlord', $options, true)) : $created;
        }

        if ($workspaceSettings) {
            $this->requireKit('settings-section');

            return $this->workspaceSettings($name, $flavor, $leaf);
        }

        if ($unit === 'crud') {
            $this->requireKit('crud');

            return $this->crud($name, $options);
        }

        if ($unit === 'workbench') {
            $this->requireWorkbench();

            return $this->workbench($name);
        }

        if ($unit === 'webhook') {
            return $this->webhook($name, $leaf);
        }

        if ($unit === 'api-client') {
            return $this->apiClient($name, $flavor, $leaf);
        }
        $app = $this->paths['app'] ?? 'app';
        $pages = $this->paths['pages'] ?? 'resources/js/pages';
        $tests = $this->paths['tests'] ?? 'tests/Feature';
        $slug = strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $name));
        // A person's settings section outside a module; a module's (or a workspace's) is workspaceSettings().
        $settingsSlug = $slug;
        $values = [
            'namespace' => $this->paths['namespace'] ?? 'App',
            'name' => $name,
            'slug' => $slug,
            'title' => ucfirst(str_replace('-', ' ', $slug)),
            'leaf' => $leaf,
            'settings_slug' => $settingsSlug,
            'flavor' => $flavor,
            'action' => $name,
            'test_suffix' => '',
            // Kebab case, as the kit's Registry requires of permission and capability names.
            'capability' => $slug.'.'.($flavor === 'write' ? 'update' : 'read'),
            'scope' => $slug.'.'.($flavor === 'write' ? 'update' : 'read'),
            'capability_group' => $slug,
            'tool_rules' => $flavor === 'write' ? "'id' => ['required', 'integer'], 'intent_key' => ['sometimes', 'string', 'max:120']" : '',
            'rules' => $flavor === 'toggles' ? "'updates' => ['sometimes', 'boolean']" : "'name' => ['required', 'string', 'max:255']",
        ];

        [$files, $route] = match ($unit) {
            'page' => $this->page($flavor, $name, $slug, $app, $pages, $tests, $values, $options),
            'action' => [[
                "{$app}/Actions/{$name}.php" => 'action.stub',
                "{$tests}/Actions/{$name}Test.php" => 'action.test.stub',
            ], null],
            // An operator command on Tey\Standards\Operator (dry run unless --apply, idempotent, refused in production unless forced) and the test that proves it.
            // The class is suffixed Command (Laravel's preset expects it); the artisan name and the table come from the name without it.
            // In a spatie/laravel-multitenancy app the command is tenant-aware by default (Spatie's TenantAware trait: it runs once per tenant);
            // --landlord makes it a landlord-only command, and says so.
            'command' => (function () use ($app, $tests, $flavor, $name, $options): array {
                $base = Str::beforeLast(Str::finish($name, 'Command'), 'Command');
                $values = ['name' => $base.'Command', 'slug' => Str::kebab($base), 'table' => Str::snake($base), 'column' => $flavor === 'maintenance' ? 'created_at' : 'processed_at', ...$this->tenantCommand(in_array('landlord', $options, true))];

                return [[
                    "{$app}/Console/Commands/{$base}Command.php" => ["command/{$flavor}.stub", $values],
                    "{$tests}/Console/{$base}CommandTest.php" => ["command/{$flavor}.test.stub", $values],
                ], null];
            })(),
            // NOTE: a downstream scaffold mirrors `standards:make capability-tool --flavor=write` and has a drift test. Any change to this generator's
            // output shape (its stubs, paths or placeholders) must be announced in the CHANGELOG under Changed.
            'capability-tool' => [[
                "{$app}/Mcp/Tools/{$name}Tool.php" => 'capability-tool.stub',
                "{$tests}/Mcp/{$name}ToolTest.php" => 'capability-tool.test.stub',
            ], null],
            'settings-section' => [[
                "{$app}/Http/Controllers/Settings/{$name}Controller.php" => 'settings.controller.stub',
                "{$app}/Http/Requests/Update{$name}SettingsRequest.php" => 'settings.request.stub',
                "{$app}/Actions/Update{$name}Settings.php" => ['action.stub', ['action' => "Update{$name}Settings"]],
                "{$pages}/settings/{$name}/Page.vue" => "settings.{$flavor}.vue.stub",
                "{$tests}/Settings/{$name}Test.php" => 'settings.test.stub',
            ], self::group("{$values['namespace']}\\Http\\Controllers\\Settings\\{$name}Controller", ["Route::get('/settings/{$settingsSlug}', 'edit')->name('settings.{$settingsSlug}.edit');", "Route::patch('/settings/{$settingsSlug}', 'update')->name('settings.{$settingsSlug}.update');"])],
        };

        $written = $this->emit($files, $values);

        if ($route !== null) {
            $routes = $this->paths['routes'] ?? 'routes/web.php';
            $current = $this->exists($this->placed($routes)) ? $this->read($this->placed($routes)) : "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n";
            $written[] = $this->write($routes, rtrim($current)."\n\n// standards-pattern: {$leaf}\n{$route}\n");
        }

        return $written;
    }

    /**
     * Refuses before writing anything if any target exists, then renders and writes each file.
     *
     * @param  array<string, string|array{0: string, 1: array<string, string>}>  $files
     * @param  array<string, string>  $values
     * @return list<string>
     */
    private function emit(array $files, array $values): array
    {
        $this->plan(array_keys($files));
        foreach ($files as $target => $stub) {
            $path = $this->placed($target);
            if ($this->exists($path)) {
                throw new InvalidArgumentException("{$path} already exists; standards:make never overwrites.");
            }
        }

        $written = [];

        foreach ($files as $target => $stub) {
            [$stub, $overrides] = is_array($stub) ? $stub : [$stub, []];
            $contents = rtrim($this->render($stub, [...$values, ...$overrides]))."\n";
            $contents = str_ends_with($target, 'Test.php') ? $this->covered($this->placed($target), $contents) : $contents;
            // Names that come from the unit's name sort differently per name, so the import block is sorted after rendering (and again once renamed).
            $path = $this->write($target, str_ends_with($target, '.php') ? self::imports($contents) : $contents);
            if (str_ends_with($path, '.php') && $this->renames !== []) {
                $this->overlay[$path] = self::imports($this->overlay[$path]);
                $this->dryRun || file_put_contents($this->base.'/'.$path, $this->overlay[$path]);
            }
            $written[] = $path;
        }

        return $written;
    }

    /** @param  list<string>  $options */
    private function emitModel(string $name, array $options, string $leaf): array
    {
        [$files, $values] = $this->domainModel($name, $options, $leaf);

        return [...$this->emit($files, $values), ...$this->factoryAutoload()];
    }

    /**
     * The generated factory lives in `Database\Factories` (database/factories), where Eloquent looks for it. An app whose composer.json does not map that
     * namespace gets the mapping added (composer.json is then listed as changed; run composer dump-autoload). Any other autoload entry is kept as it is.
     *
     * @return list<string>
     */
    private function factoryAutoload(): array
    {
        // A modular host's factories live in its modules, under the app's own PSR-4 root (tey/mod resolves them).
        if ($this->host?->modular() || ! $this->exists('composer.json')) {
            return [];
        }
        $composer = json_decode($this->read('composer.json'), true);
        if (! is_array($composer) || isset($composer['autoload']['psr-4']['Database\\Factories\\'])) {
            return [];
        }
        $composer['autoload']['psr-4']['Database\\Factories\\'] = 'database/factories/';
        $this->write('composer.json', json_encode($composer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");

        return ['composer.json'];
    }

    /**
     * A domain model and everything that makes it safe to use: the model, its migration (indexes, enum check constraints, a constrained workspace with an
     * explicit on-delete, lock_version), a factory, an enum class per `enum=<field>:<Enum>`, and tests on the app's own database. `tenant` makes it
     * workspace-owned through tey/kit's BelongsToWorkspace and GuardsStaleWrites, with a policy; `soft-deletes`, `media` (spatie/laravel-medialibrary)
     * and `sortable` (a `position`) add to it. crud builds its model through here, so there is one implementation.
     *
     * @param  list<string>  $options
     * @return array{0: array<string, string|array{0: string, 1: array<string, string>}>, 1: array<string, string>}
     */
    private function domainModel(string $name, array $options, string $leaf, bool $withTests = true): array
    {
        $tenant = in_array('tenant', $options, true);
        $soft = in_array('soft-deletes', $options, true);
        $media = in_array('media', $options, true);
        $sortable = in_array('sortable', $options, true);
        if ($tenant) {
            $this->requireKit('model --tenant');
        }
        if ($media && ! ($this->media ?? interface_exists('Spatie\\MediaLibrary\\HasMedia'))) {
            throw new InvalidArgumentException('--media needs spatie/laravel-medialibrary; install it (composer require spatie/laravel-medialibrary) and try again.');
        }
        $enums = [];
        foreach ($options as $option) {
            if (! str_starts_with($option, 'enum=')) {
                continue;
            }
            if (preg_match('/^enum=([a-z][a-z0-9_]*):([A-Z][A-Za-z0-9]*)$/D', $option, $match) !== 1) {
                throw new InvalidArgumentException("--{$option} must be --enum=<field>:<Enum>, for example --enum=status:InvoiceStatus.");
            }
            if (isset($enums[$match[1]]) || in_array($match[1], ['id', 'name', 'workspace_id', 'lock_version', 'position'], true)) {
                throw new InvalidArgumentException("--enum field {$match[1]} is repeated or reserved.");
            }
            $enums[$match[1]] = $match[2];
        }

        $app = $this->paths['app'] ?? 'app';
        $tests = $this->paths['tests'] ?? 'tests/Feature';
        $namespace = $this->paths['namespace'] ?? 'App';
        $plural = Str::plural($name);
        $table = Str::snake($plural);
        $title = ucfirst(str_replace('-', ' ', Str::kebab($name)));
        $titles = ucfirst(str_replace('-', ' ', Str::kebab($plural)));
        $migration = date('Y_m_d_His').'_create_'.$table.'_table.php';

        $imports = ['Illuminate\\Database\\Eloquent\\Factories\\HasFactory', 'Illuminate\\Database\\Eloquent\\Model'];
        $traits = ['HasFactory'];
        $implements = '';
        $guarded = ["'id'", "'lock_version'"];
        $casts = ["'lock_version' => 'integer'"];
        $methods = [];
        $doc = $tenant ? "A {$title}, owned by one workspace: read and written only inside it (BelongsToWorkspace), and edited through updateIfCurrent() so a stale write is refused (GuardsStaleWrites)." : "A {$title}. `lock_version` counts its edits: an edit that sends back an older one must be refused.";
        if ($tenant) {
            array_push($imports, 'Tey\\Kit\\Features\\Workspaces\\Concerns\\BelongsToWorkspace', 'Tey\\Kit\\Features\\Workspaces\\Concerns\\GuardsStaleWrites');
            array_push($traits, 'BelongsToWorkspace', 'GuardsStaleWrites');
            $guarded[] = "'workspace_id'";
            $casts[] = "'workspace_id' => 'integer'";
        }
        if ($soft) {
            $imports[] = 'Illuminate\\Database\\Eloquent\\SoftDeletes';
            $traits[] = 'SoftDeletes';
        }
        if ($media) {
            array_push($imports, 'Spatie\\MediaLibrary\\HasMedia', 'Spatie\\MediaLibrary\\InteractsWithMedia');
            $traits[] = 'InteractsWithMedia';
            $implements = ' implements HasMedia';
            $methods[] = "\n    /** Files on a {$title}: one collection, `attachments`, on the default disk. Serve them only to someone who may view the {$title}. */\n    public function registerMediaCollections(): void\n    {\n        \$this->addMediaCollection('attachments');\n    }\n";
        }
        if ($sortable) {
            $imports[] = 'Illuminate\\Database\\Eloquent\\Builder';
            $casts[] = "'position' => 'integer'";
            $guarded[] = "'position'";
            $methods[] = "\n    protected static function booted(): void\n    {\n        // A new row goes last".($tenant ? ' in its workspace' : '').".\n        self::creating(fn (self \$model) => \$model->position = (int) self::query()->max('position') + 1);\n    }\n\n    /** @param  Builder<self>  \$query */\n    public function scopeOrdered(Builder \$query): void\n    {\n        \$query->orderBy('position')->orderBy('id');\n    }\n";
        }
        $columns = ['            $table->id();'];
        if ($tenant) {
            $columns[] = '            // The owning workspace: a workspace with '.strtolower($titles).' cannot be deleted until they are.';
            $columns[] = '            $table->foreignId(\'workspace_id\')->constrained()->restrictOnDelete();';
        }
        $columns[] = '            $table->string(\'name\');';
        $factory = [];
        $factoryImports = [];
        $enumFiles = [];
        foreach ($enums as $field => $enum) {
            $imports[] = "{$namespace}\\Enums\\{$enum}";
            $casts[] = "'{$field}' => {$enum}::class";
            $columns[] = "            // {$enum}'s values; the database refuses any other (a check constraint on SQLite and PostgreSQL).";
            $columns[] = "            \$table->enum('{$field}', ['draft', 'active', 'archived'])->default('draft');";
            $factoryImports[] = "use {$namespace}\\Enums\\{$enum};";
            $factory[] = "            '{$field}' => {$enum}::Draft,";
            $enumFiles["{$app}/Enums/{$enum}.php"] = ['model/enum.stub', ['enum' => $enum, 'enum_field' => $field]];
        }
        if ($sortable) {
            $columns[] = '            $table->unsignedInteger(\'position\')->default(0);';
        }
        $columns[] = '            $table->unsignedInteger(\'lock_version\')->default(1);';
        $columns[] = '            $table->timestamps();';
        if ($soft) {
            $columns[] = '            $table->softDeletes();';
        }
        $scope = $tenant ? "'workspace_id', " : '';
        $rls = $tenant && ($this->rls ?? class_exists('Tey\\Kit\\Features\\Workspaces\\Rls'));
        if ($tenant) {
            $columns[] = '            // The target of a composite foreign key from a child table, which keeps a child in its parent\'s workspace.';
            $columns[] = '            $table->unique([\'workspace_id\', \'id\']);';
        }
        $columns[] = "            \$table->index([{$scope}'name']);";
        foreach (array_keys($enums) as $field) {
            $columns[] = "            \$table->index([{$scope}'{$field}']);";
        }
        if ($sortable) {
            $columns[] = "            \$table->index([{$scope}'position']);";
        }
        sort($imports);
        // Pint's ordered_traits.
        sort($traits);
        $values = [
            'namespace' => $namespace, 'name' => $name, 'plural' => $plural, 'table' => $table, 'perm' => Str::kebab($plural), 'event' => Str::kebab($plural), 'perm_view' => Str::kebab($plural).'.view', 'perm_create' => Str::kebab($plural).'.create', 'perm_update' => Str::kebab($plural).'.update', 'perm_delete' => Str::kebab($plural).'.delete', 'var' => Str::camel($name), 'slug' => Str::kebab($plural),
            'title' => $title, 'title_lower' => strtolower($title), 'titles' => $titles, 'titles_lower' => strtolower($titles), 'leaf' => $leaf, 'migration' => $migration,
            'model_imports' => implode('', array_map(fn (string $class): string => "use {$class};\n", array_unique($imports))),
            'model_doc' => $doc, 'model_implements' => $implements, 'model_traits' => implode(', ', $traits), 'model_guarded' => implode(', ', $guarded),
            'model_casts' => implode(', ', $casts), 'model_methods' => implode('', $methods),
            'migration_columns' => implode("\n", $columns)."\n",
            // Row-level security for a workspace table, when the kit has it (0.15.0): protect() is a no-op until RLS is on (PostgreSQL only), so the migration is safe everywhere.
            'migration_imports' => $rls ? "use Tey\\Kit\\Features\\Workspaces\\Rls;\n" : '',
            'migration_up' => $rls ? "        // The database's own workspace lock under the app's scoping (tey/kit docs/rls.md); nothing until kit.tenancy.rls.enabled, on PostgreSQL.\n        Rls::protect('{$table}');\n" : '',
            'migration_down' => $rls ? "        Rls::unprotect('{$table}');\n" : '',
            'factory_imports' => implode("\n", $factoryImports).($factoryImports === [] ? '' : "\n"),
            'factory_doc' => $tenant ? ' Create them inside a workspace (TenantBoundary): the model takes the current one.' : '',
            'factory_fields' => implode("\n", $factory).($factory === [] ? '' : "\n"),
        ];
        $enumTests = '';
        foreach ($enums as $field => $enum) {
            $enumTests .= $this->render($tenant ? 'model/test-enum-tenant.stub' : 'model/test-enum.stub', [...$values, 'enum' => $enum, 'enum_field' => $field]);
        }
        $values['enum_tests'] = $enumTests;
        $testImports = ["{$namespace}\\Models\\{$name}", 'Illuminate\\Support\\Facades\\Artisan', ...array_map(fn (string $enum): string => "{$namespace}\\Enums\\{$enum}", array_values($enums))];
        if ($tenant) {
            array_push($testImports, 'Illuminate\\Database\\QueryException', 'Illuminate\\Support\\Facades\\DB', 'Illuminate\\Support\\Facades\\Hash', 'Illuminate\\Support\\Str', 'Tey\\Concierge\\Actions\\EstablishWorkspace', 'Tey\\Kit\\Features\\Workspaces\\Models\\Workspace', 'Tey\\Kit\\Features\\Workspaces\\TenantBoundary');
        } elseif ($enums !== []) {
            array_push($testImports, 'Illuminate\\Database\\QueryException', 'Illuminate\\Support\\Facades\\DB');
        }
        usort($testImports, fn (string $a, string $b): int => strcasecmp(str_replace('\\', ' ', $a), str_replace('\\', ' ', $b)));
        $values['test_imports'] = implode('', array_map(fn (string $class): string => "use {$class};\n", array_unique($testImports)));
        $files = [
            "{$app}/Models/{$name}.php" => 'model/model.stub',
            "database/migrations/{$migration}" => 'model/migration.stub',
            "database/factories/{$name}Factory.php" => 'model/factory.stub',
            ...$enumFiles,
        ];
        if ($tenant) {
            $files["{$app}/Policies/{$name}Policy.php"] = ['crud/policy.stub', ['leaf' => $leaf]];
        }
        if ($withTests) {
            $files["{$tests}/{$plural}/{$name}ModelTest.php"] = $tenant ? 'model/test-tenant.stub' : 'model/test.stub';
        }

        return [$files, $values];
    }

    /** Workspace tenancy is tey/kit's: without it, refuse rather than emit code that cannot load. */
    private function requireKit(string $what): void
    {
        if (! ($this->kit ?? trait_exists('Tey\\Kit\\Features\\Workspaces\\Concerns\\BelongsToWorkspace'))) {
            throw new InvalidArgumentException("{$what} needs tey/kit 0.4.15 or later (its Workspaces feature owns workspace tenancy). Install tey/kit and adopt workspaces, or leave out --tenant for a model with no workspace.");
        }
    }

    private function requireWorkbench(): void
    {
        // The page imports the kit's Workbench from the host's own copy of the kit components: one published before the Workbench would not compile.
        $components = HostShape::kitComponents($this->base);
        if ($components !== null && ! in_array('Workbench', $components, true)) {
            throw new InvalidArgumentException("This app's copy of the kit components (resources/js/components/Kit) predates the Workbench. Update it first: php artisan kit:update plan --lineage=core");
        }
        if (! ($this->kit ?? class_exists('Tey\\Kit\\Features\\Core\\ViewModels\\WorkbenchViewModel'))) {
            throw new InvalidArgumentException('workbench needs tey/kit 0.4.20 or later (its core feature owns the Workbench, and session-ui the layout endpoint). Install or update tey/kit and try again.');
        }
    }

    /**
     * A Workbench page in a workspace (tey/kit's multi-pane editor, docs/workbench.md in the kit): the kit wiring (capability, a view and an update permission,
     * routes, navigation, `stale_write` as 409), a policy, the page and order controllers, the order FormRequest, a principal-first Reorder Action guarded by
     * the version, a stand-in item Query to replace with the app's own model, the typed WorkbenchViewModel, Page.vue with the navigator, stage and inspector
     * regions and one registered inspector, and a feature test on the app's own empty database.
     *
     * @return list<string>
     */
    private function workbench(string $name): array
    {
        $app = $this->paths['app'] ?? 'app';
        $pages = $this->paths['pages'] ?? 'resources/js/pages';
        $tests = $this->paths['tests'] ?? 'tests/Feature';
        $namespace = $this->paths['namespace'] ?? 'App';
        $plural = Str::plural($name);
        $slug = Str::kebab($plural);
        [, $viewModels] = $this->viewModels($app, $namespace);
        $title = ucfirst(str_replace('-', ' ', Str::kebab($name)));
        $titles = ucfirst(str_replace('-', ' ', $slug));
        $values = [
            'namespace' => $namespace, 'name' => $name, 'plural' => $plural, 'slug' => $slug, 'perm' => $slug, 'var' => Str::camel($name),
            'title' => $title, 'title_lower' => strtolower($title), 'titles' => $titles, 'vm_namespace' => $viewModels[1].'\\'.$plural, 'leaf' => 'ui-page.workbench',
        ];
        $files = [
            "{$app}/Providers/{$name}WorkbenchServiceProvider.php" => 'workbench/provider.stub',
            "{$app}/Policies/{$name}WorkbenchPolicy.php" => 'workbench/policy.stub',
            "routes/{$slug}-workbench.php" => 'workbench/routes.stub',
            "{$app}/Http/Controllers/{$name}WorkbenchController.php" => 'workbench/controller.stub',
            "{$app}/Http/Controllers/{$name}WorkbenchOrderController.php" => 'workbench/order-controller.stub',
            "{$app}/Http/Requests/Update{$name}WorkbenchOrderRequest.php" => 'workbench/order-request.stub',
            "{$app}/Actions/Reorder{$name}Workbench.php" => ['workbench/action.stub', ['leaf' => 'data-actions.action']],
            "{$app}/Queries/{$name}WorkbenchItems.php" => 'workbench/query.stub',
            "{$viewModels[0]}/{$plural}/{$name}WorkbenchViewModel.php" => 'workbench/view-model.stub',
            "{$pages}/{$plural}/Workbench/Page.vue" => 'workbench/page.vue.stub',
            "{$pages}/{$plural}/Workbench/Inspectors/{$name}ItemInspector.vue" => 'workbench/inspector.vue.stub',
            "{$tests}/{$plural}/{$name}WorkbenchTest.php" => 'workbench/test.stub',
        ];
        $written = $this->emit($files, $values);
        $written[] = $this->provide("{$namespace}\\Providers\\{$name}WorkbenchServiceProvider", 'ui-page.workbench');

        return $written;
    }

    /**
     * A whole CRUD resource for one record type, owned by a workspace: model and migration, policy, the kit wiring (capability, permissions, routes,
     * navigation), a CRUDDY controller, form requests, one Action per write (principal first, the update guarded by `lock_version`), typed ViewModels,
     * the Index, Form and Show pages, and feature tests. Each file is stamped with the leaf it implements. `bulk` adds selectable rows and a bulk delete,
     * `mcp` a read and a write capability tool, `soft-deletes` soft deletes and a restoration.
     *
     * @param  list<string>  $options
     * @return list<string>
     */
    private function crud(string $name, array $options): array
    {
        $app = $this->paths['app'] ?? 'app';
        $pages = $this->paths['pages'] ?? 'resources/js/pages';
        $tests = $this->paths['tests'] ?? 'tests/Feature';
        $namespace = $this->paths['namespace'] ?? 'App';
        $plural = Str::plural($name);
        $slug = Str::kebab($plural);
        [$perm, $shared] = $this->crudCapability($name, $options);
        $titles = ucfirst(str_replace('-', ' ', $slug));
        [$prefix, $routeName, $nav] = $this->crudPrefix($slug, $perm, $titles, $shared);
        $table = Str::snake($plural);
        $title = ucfirst(str_replace('-', ' ', Str::kebab($name)));
        [$viewModel, $viewModels] = $this->viewModels($app, $namespace);
        // The index, form and show ViewModels are rendered pages (rule ui.page-view-model): on the kit's base they extend its PageViewModel.
        $viewModel = ltrim($viewModel, '\\') === 'Tey\\Kit\\Features\\Core\\ViewModels\\ViewModel' ? 'Tey\\Kit\\Features\\Core\\ViewModels\\PageViewModel' : $viewModel;
        $bulk = in_array('bulk', $options, true);
        $soft = in_array('soft-deletes', $options, true);
        // The model is the domain-model generator's (workspace-owned, stale-write guarded), so crud and model share one implementation.
        [$modelFiles, $modelValues] = $this->domainModel($name, $soft ? ['tenant', 'soft-deletes'] : ['tenant'], 'data-actions.domain-model');
        $modelFiles = array_map(fn (string|array $stub): array => is_array($stub) ? [$stub[0], ['leaf' => 'data-actions.domain-model', ...$stub[1]]] : [$stub, ['leaf' => 'data-actions.domain-model']], $modelFiles);
        $migration = $modelValues['migration'];
        $values = [...$modelValues,
            'namespace' => $namespace, 'name' => $name, 'plural' => $plural, 'slug' => $slug, 'table' => $table, 'perm' => $perm, 'event' => $slug,
            'prefix' => $prefix, 'route' => $routeName, 'nav' => $nav,
            // A module shares one capability: viewing is `<module>.view`, every change `<module>.manage`. A record of its own gets one permission per operation.
            'perm_view' => $perm.'.view', 'perm_create' => $perm.($shared ? '.manage' : '.create'), 'perm_update' => $perm.($shared ? '.manage' : '.update'), 'perm_delete' => $perm.($shared ? '.manage' : '.delete'),
            'var' => Str::camel($name), 'title' => $title, 'title_lower' => strtolower($title), 'titles' => $titles, 'titles_lower' => strtolower($titles),
            'view_model' => ltrim($viewModel, '\\'), 'view_model_base' => class_basename($viewModel), 'vm_namespace' => $viewModels[1].'\\'.$plural, 'migration' => $migration, 'leaf' => 'ui-page.crud-resource',
            'bulk_table' => $bulk ? "            ->bulk(new Action('Delete', WorkspaceUrl::to(\$this->workspace, '{$prefix}/selection'), 'delete', confirm: ['title' => 'Delete the selected ".strtolower($titles)."?', 'description' => 'Every selected ".strtolower($title)." will be deleted.', 'label' => 'Delete'], key: 'delete', destructive: true))\n" : '',
            'extra_routes' => '',
            'bulk_test' => '',
        ];
        $uses = [];
        if ($bulk) {
            $uses[] = "{$namespace}\\Http\\Controllers\\{$name}SelectionController";
            $values['extra_routes'] .= "    // Before `{id}`: the selection is its own resource.\n    Route::controller({$name}SelectionController::class)->prefix('{$prefix}/selection')->group(function (): void {\n        Route::delete('', 'destroy');\n    });\n";
            $values['bulk_test'] = $this->render('crud/bulk-test.stub', $values);
        }
        if ($soft) {
            $uses[] = "{$namespace}\\Http\\Controllers\\{$name}RestorationController";
            $values['extra_routes'] .= "    Route::controller({$name}RestorationController::class)->prefix('{$prefix}/{id}/restoration')->whereNumber('id')->group(function (): void {\n        Route::post('', 'store');\n    });\n";
        }
        $form = ['leaf' => 'ui-page.form'];
        $files = [
            ...$modelFiles,
            ...($shared ? [] : ["{$app}/Providers/{$name}ServiceProvider.php" => 'crud/provider.stub']),
            "routes/{$slug}.php" => 'crud/routes.stub',
            "{$app}/Http/Controllers/{$name}Controller.php" => 'crud/controller.stub',
            "{$app}/Http/Requests/Store{$name}Request.php" => ['crud/store-request.stub', $form],
            "{$app}/Http/Requests/Update{$name}Request.php" => ['crud/update-request.stub', $form],
            "{$app}/Actions/Create{$name}.php" => ['crud/create-action.stub', ['leaf' => 'data-actions.action']],
            "{$app}/Actions/Update{$name}.php" => ['crud/update-action.stub', ['leaf' => 'data-actions.action']],
            "{$app}/Actions/Delete{$name}.php" => ['crud/delete-action.stub', ['leaf' => 'data-actions.action']],
            "{$viewModels[0]}/{$plural}/{$name}IndexViewModel.php" => ['crud/index-view-model.stub', ['leaf' => 'ui-page.index']],
            "{$viewModels[0]}/{$plural}/{$name}FormViewModel.php" => ['crud/form-view-model.stub', $form],
            "{$viewModels[0]}/{$plural}/{$name}ShowViewModel.php" => ['crud/show-view-model.stub', ['leaf' => 'ui-page.show']],
            "{$pages}/{$plural}/Index/Page.vue" => ['crud/index.vue.stub', ['leaf' => $bulk ? 'ui-page.data-table' : 'ui-page.index']],
            "{$pages}/{$plural}/Form/Page.vue" => ['crud/form.vue.stub', $form],
            "{$pages}/{$plural}/Show/Page.vue" => ['crud/show.vue.stub', ['leaf' => 'ui-page.show']],
            "{$tests}/{$plural}/{$name}Test.php" => 'crud/test.stub',
        ];
        if ($bulk) {
            $files["{$app}/Http/Controllers/{$name}SelectionController.php"] = ['crud/selection-controller.stub', ['leaf' => 'ui-page.data-table']];
        }
        if ($soft) {
            $files["{$app}/Http/Controllers/{$name}RestorationController.php"] = 'crud/restoration-controller.stub';
            $files["{$app}/Actions/Restore{$name}.php"] = ['crud/restore-action.stub', ['leaf' => 'data-actions.action']];
        }
        // The kit serves only the tools a provider registers (Registry::tools()), so --mcp registers the three it writes next to the record's routes.
        $values['tools'] = in_array('mcp', $options, true)
            ? '->tools(['.implode(', ', array_map(fn (string $tool): string => "\\{$namespace}\\Mcp\\Tools\\{$tool}Tool::class", ["Read{$plural}", "Write{$name}", "Delete{$name}"])).'])'
            : '';
        if (in_array('mcp', $options, true)) {
            // As the pages do: Read (one or a page), Write (create, or update at its lock_version) and Delete, all through the Actions, with List for the read side.
            $files["{$app}/Actions/List{$plural}.php"] = ['crud/list-action.stub', ['leaf' => 'data-actions.action']];
            $files["{$app}/Mcp/Tools/Read{$plural}Tool.php"] = ['crud/mcp-read-tool.stub', ['leaf' => 'mcp.read']];
            $files["{$app}/Mcp/Tools/Write{$name}Tool.php"] = ['crud/mcp-write-tool.stub', ['leaf' => 'mcp.write']];
            $files["{$app}/Mcp/Tools/Delete{$name}Tool.php"] = ['crud/mcp-delete-tool.stub', ['leaf' => 'mcp.write']];
            foreach (["Read{$plural}" => ['read', 'mcp.read'], "Write{$name}" => ['write', 'mcp.write'], "Delete{$name}" => ['write', 'mcp.write']] as $tool => [$operation, $leaf]) {
                $files["{$tests}/Mcp/{$tool}ToolTest.php"] = ['capability-tool.test.stub', ['name' => $tool, 'capability' => $perm, 'scope' => "{$perm}.{$operation}", 'leaf' => $leaf]];
            }
        }
        $values['route_uses'] = implode('', array_map(fn (string $class): string => "use {$class};\n", $uses));
        // The module provider is checked before anything is written: a record it already lists was made before, so the run changes nothing,
        // and a provider without the markers is refused while the record's files are still unwritten.
        $module = $shared ? $this->moduleProvider($perm, $values) : null;
        if ($shared && $module === null) {
            return [];
        }
        $written = $this->emit($files, $values);

        $written = [...$written, ...($module !== null
            ? $module()
            : [$this->provide("{$namespace}\\Providers\\{$name}ServiceProvider", 'ui-page.crud-resource')])];
        $written = [...$written, ...$this->factoryAutoload()];

        return $written;
    }

    /**
     * A workspace's settings section, in the kit's settings.workspace shape: routes through WorkspaceRoutes (`/@{workspace}/settings/<slug>` and the short
     * form, a page named `workspaces.settings.<slug>` under the settings landing page), a controller that runs each request inside TenantBoundary and asks
     * the policy first, a policy that gates on the capability and entitlement and then a view or manage permission, a principal-first Action that asks the
     * policy again and refuses a stale save, a workspace-owned row (one per workspace), a PageViewModel in the workspace settings layout, the Inertia page,
     * the provider that registers the section on the landing page, and a feature test that signs in and works inside two workspaces. The slug names what
     * the person sets: the section's own name in kebab case (`/settings/booking-rules`), never the module's; the module only decides where the code lives.
     * A module may hold several sections, but a slug already taken (in this module, another or the app) is refused before anything is written.
     *
     * @return list<string>
     */
    private function workspaceSettings(string $name, string $flavor, string $leaf): array
    {
        $app = $this->paths['app'] ?? 'app';
        $pages = $this->paths['pages'] ?? 'resources/js/pages';
        $tests = $this->paths['tests'] ?? 'tests/Feature';
        $namespace = $this->paths['namespace'] ?? 'App';
        $module = (string) $this->host?->module;
        $slug = Str::kebab($name);
        $model = Str::studly($slug).'Settings';
        $routes = "routes/{$slug}-settings.php";
        if ($this->settingsSlugTaken($slug) || $this->exists($this->placed($routes)) || $this->exists($this->placed("{$app}/Providers/{$model}ServiceProvider.php"))) {
            throw new InvalidArgumentException("A settings section is already at /settings/{$slug}; a slug names one section. Add {$name}'s fields to it, or give the new section a name of its own.");
        }
        $table = Str::snake($slug).'_settings';
        $title = ucfirst(str_replace('-', ' ', $slug));
        [, $viewModels] = $this->viewModels($app, $namespace);
        $toggles = $flavor === 'toggles';
        $rls = $this->rls ?? class_exists('Tey\\Kit\\Features\\Workspaces\\Rls');
        $values = [
            'namespace' => $namespace, 'name' => $name, 'model' => $model, 'table' => $table, 'leaf' => $leaf, 'var' => Str::camel($name),
            'settings_slug' => $slug, 'route' => "workspaces.settings.{$slug}", 'section_title' => $title, 'section_title_lower' => strtolower($title),
            'capability' => $slug, 'perm_view' => "{$slug}.view", 'perm_manage' => "{$slug}.manage", 'ability_read' => "{$slug}.read", 'ability_write' => "{$slug}.write",
            'event' => "{$slug}.settings.update", 'vm_namespace' => $viewModels[1],
            'rules' => $toggles ? "'updates' => ['required', 'boolean']" : "'name' => ['nullable', 'string', 'max:255']",
            'model_casts' => $toggles ? "'updates' => 'boolean', " : '',
            'migration_columns' => $toggles ? "            \$table->boolean('updates')->default(false);\n" : "            \$table->string('name')->nullable();\n",
            'migration_imports' => $rls ? "use Tey\\Kit\\Features\\Workspaces\\Rls;\n" : '',
            'migration_up' => $rls ? "        // The database's own workspace lock under the app's scoping (tey/kit docs/rls.md); nothing until kit.tenancy.rls.enabled, on PostgreSQL.\n        Rls::protect('{$table}');\n" : '',
            'migration_down' => $rls ? "        Rls::unprotect('{$table}');\n" : '',
            'save_fields' => $toggles ? "'updates' => (bool) \$attributes['updates']" : "'name' => \$attributes['name'] ?? null",
            'row_fields' => $toggles ? "'updates' => (bool) \$settings->updates, " : "'name' => (string) \$settings->name, ",
            'sample' => $toggles ? "'updates' => true" : "'name' => 'Northwind'",
            'sample_field' => $toggles ? 'updates' : 'name',
            'sample_value' => $toggles ? 'true' : "'Northwind'",
        ];
        $files = [
            "{$app}/Models/{$model}.php" => 'settings-workspace/model.stub',
            'database/migrations/'.date('Y_m_d_His')."_create_{$table}_table.php" => 'settings-workspace/migration.stub',
            "{$app}/Policies/{$model}Policy.php" => 'settings-workspace/policy.stub',
            "{$app}/Providers/{$model}ServiceProvider.php" => 'settings-workspace/provider.stub',
            $routes => 'settings-workspace/routes.stub',
            "{$app}/Http/Controllers/Settings/{$name}Controller.php" => 'settings-workspace/controller.stub',
            "{$app}/Http/Requests/Update{$model}Request.php" => 'settings-workspace/request.stub',
            "{$app}/Actions/Update{$model}.php" => 'settings-workspace/action.stub',
            "{$viewModels[0]}/{$model}ViewModel.php" => 'settings-workspace/view-model.stub',
            "{$pages}/settings/{$name}/Page.vue" => "settings-workspace/{$flavor}.vue.stub",
            "{$tests}/Settings/{$name}Test.php" => 'settings-workspace/test.stub',
        ];

        return [...$this->emit($files, $values), $this->provide("{$namespace}\\Providers\\{$model}ServiceProvider", $leaf)];
    }

    /**
     * The capability a crud record is gated by, and whether it is shared: `capability=<name>` gives the record its own; otherwise a record made
     * `--module=<Module>` shares the module's (`<module>`, kebab case), and any other record has its own, named after it (`<records>`).
     *
     * @param  list<string>  $options
     * @return array{0: string, 1: bool}
     */
    private function crudCapability(string $name, array $options): array
    {
        foreach ($options as $option) {
            if (str_starts_with($option, 'capability=')) {
                $capability = substr($option, strlen('capability='));
                if (preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $capability) !== 1) {
                    throw new InvalidArgumentException("--capability={$capability} must be kebab case (a-z, 0-9 and hyphens), as the kit's Registry requires.");
                }

                return [$capability, false];
            }
        }
        $module = $this->host?->module;

        return $module !== null && $module !== '' ? [Str::kebab($module), true] : [Str::kebab(Str::plural($name)), false];
    }

    /**
     * Where a crud record lives and how it is named and navigated. A module owns the URL prefix `<module>` (kebab case): its records nest under it at
     * `<module>/<records>`, and the record whose plural is the module's name (its main record) sits at the prefix itself. Route names follow the path,
     * dots for slashes (`<module>.<records>.index`, the main record `<module>.index`), so two modules' records of one name never collide and a name is
     * read off its URL. A module record is a page of the module (`modulePage`), under the one navigation link the module provider registers at its
     * prefix; the main record's tab is current on its own routes only, not on its siblings below the prefix. A record outside a module is unchanged:
     * `<records>`, named `<records>.*`, with its own navigation link.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function crudPrefix(string $slug, string $capability, string $titles, bool $shared = true): array
    {
        $module = (string) $this->host?->module;
        if ($module === '') {
            return [$slug, $slug, "navigation('{$capability}.read', '{$titles}', '{$slug}', active: '{$slug}')"];
        }
        $moduleSlug = Str::kebab($module);
        $prefix = $slug === $moduleSlug ? $moduleSlug : "{$moduleSlug}/{$slug}";
        $routeName = str_replace('/', '.', $prefix);
        $active = $slug === $moduleSlug
            ? ', active: ['.implode(', ', array_map(fn (string $page): string => "'route:{$routeName}.{$page}', 'route:short.{$routeName}.{$page}'", ['index', 'create', 'show', 'edit'])).']'
            : '';

        // A record with its own capability has no module provider to hang a module page under: it keeps a link of its own, at its nested prefix.
        if (! $shared) {
            return [$prefix, $routeName, "navigation('{$capability}.read', '{$titles}', '{$prefix}', active: '{$prefix}')"];
        }

        return [$prefix, $routeName, "modulePage('{$moduleSlug}', '{$capability}.read', '{$titles}', '{$prefix}'{$active})"];
    }

    /**
     * The module's provider, which declares its one capability and its two permissions: created on the module's first record, then each record's
     * policy, routes and navigation entry are added between its markers. A record already listed is left as it is, so a re-run changes nothing; a
     * provider of that name the generator did not write (no markers) is refused with the lines to add by hand. Checked before the record's files are
     * written: null when the record is already listed, else the write to run once they are.
     *
     * @param  array<string, string>  $values
     * @return (\Closure(): list<string>)|null
     */
    private function moduleProvider(string $capability, array $values): ?\Closure
    {
        $module = (string) $this->host?->module;
        $namespace = $values['namespace'];
        $app = $this->paths['app'] ?? 'app';
        $target = "{$app}/Providers/{$module}ServiceProvider.php";
        $this->plan([$target]);
        $path = $this->placed($target);
        $stamp = "// standards-record: {$values['slug']}";
        $register = "        {$stamp}\n        \$registry->routes(base_path('routes/{$values['slug']}.php'))->{$values['nav']}{$values['tools']};\n";
        $boot = "        Gate::policy({$values['name']}::class, {$values['name']}Policy::class); {$stamp}\n";
        $classes = ["{$namespace}\\Models\\{$values['name']}", "{$namespace}\\Policies\\{$values['name']}Policy"];
        $current = $this->exists($path)
            ? $this->read($path)
            : rtrim($this->render('crud/module-provider.stub', [...$values, 'leaf' => 'ui-page.crud-resource', 'module' => $module, 'module_title' => strtolower((string) preg_replace('/(?<!^)[A-Z]/', ' $0', $module)), 'module_label' => ucfirst(strtolower((string) preg_replace('/(?<!^)[A-Z]/', ' $0', $module))), 'module_slug' => Str::kebab($module), 'capability' => $capability]))."\n";
        $markers = ['        // standards-module: records (register)', '        // standards-module: records (boot)'];
        if (! str_contains($current, $markers[0]) || ! str_contains($current, $markers[1])) {
            throw new InvalidArgumentException("{$path} exists but was not written by standards:make (it has no standards-module markers). Add the {$values['titles']} record to it by hand: in register(), {$register} and in boot(), {$boot}");
        }
        // A provider written before modules owned a prefix has no module link for a module page to sit under: the record keeps a link of its own, at its nested prefix.
        if (! str_contains($current, '// standards-module: navigation')) {
            $register = str_replace("->{$values['nav']}{$values['tools']};", "->navigation('{$capability}.read', '{$values['titles']}', '{$values['prefix']}', active: '{$values['prefix']}'){$values['tools']};", $register);
        }
        if (str_contains($current, $stamp)) {
            return null;
        }

        return function () use ($target, $current, $markers, $register, $boot, $classes, $namespace, $module): array {
            $updated = str_replace([$markers[0], $markers[1]], [$register.$markers[0], $boot.$markers[1]], $current);
            $file = $this->write($target, self::imports($updated, $classes));
            // As emit() does: the names were placed while writing, so the import block is sorted again.
            if ($this->renames !== []) {
                $this->overlay[$file] = self::imports($this->overlay[$file]);
                $this->dryRun || file_put_contents($this->base.'/'.$file, $this->overlay[$file]);
            }

            return [$file, $this->provide("{$namespace}\\Providers\\{$module}ServiceProvider", 'ui-page.crud-resource')];
        };
    }

    /**
     * The file with its top-level `use` block holding the given classes too, sorted as Pint's ordered_imports wants and followed by one blank line.
     * A file with no block gets one after its opening comment.
     *
     * @param  list<string>  $classes
     */
    private static function imports(string $contents, array $classes = []): string
    {
        if (preg_match('/^((?:use [^;\n]+;\n)+)/m', $contents, $block, PREG_OFFSET_CAPTURE) === 1) {
            [$lines, $at] = $block[1];
        } else {
            $lines = '';
            $at = preg_match('/\A<\?php\n(?:\n?(?:\/\/[^\n]*\n)+)?\n?/', $contents, $head) === 1 ? strlen($head[0]) : 0;
            if ($classes === []) {
                return $contents;
            }
        }
        $imports = array_values(array_unique([...array_filter(explode("\n", $lines)), ...array_map(fn (string $class): string => 'use '.$class.';', $classes)]));
        usort($imports, fn (string $a, string $b): int => strcasecmp(str_replace('\\', ' ', $a), str_replace('\\', ' ', $b)));
        $rest = ltrim(substr($contents, $at + strlen($lines)), "\n");

        return rtrim(substr($contents, 0, $at), "\n").($at > 0 ? "\n\n" : '').implode("\n", $imports)."\n\n".$rest;
    }

    /** Adds a provider to bootstrap/providers.php, stamped; one already listed is left as it is. */
    private function provide(string $class, string $leaf): string
    {
        $providers = 'bootstrap/providers.php';
        $class = ltrim($this->renamed('\\'.$class), '\\');
        $current = $this->exists($providers) ? $this->read($providers) : "<?php\n\nreturn [\n];\n";
        if (str_contains($current, $class.'::class')) {
            return $providers;
        }
        $at = strrpos($current, '];');
        if ($at === false) {
            throw new InvalidArgumentException("{$providers} does not return a list; add \\{$class}::class to it yourself.");
        }
        // A list written with imports gets an import and the short name, as Pint wants; otherwise the full name.
        $imported = preg_match('/^use [^;\n]+;$/m', $current) === 1;
        $entry = "    // standards-pattern: {$leaf}\n    ".($imported ? class_basename($class) : '\\'.$class)."::class,\n";
        $updated = substr($current, 0, $at).$entry.substr($current, $at);
        $this->write($providers, $imported ? self::imports($updated, [$class]) : $updated);

        return $providers;
    }

    /**
     * An inbound webhook from a provider on spatie/laravel-webhook-client: its config entry, signature validator (HMAC over the raw body, constant-time,
     * a timestamp tolerance), profile, queued job with a per-event handler map (idempotent by event id) and an example handler, the route, and the test
     * that proves it. The first webhook also adds what every webhook shares: the stored-call model with its unique event id, the receiving
     * controller (403 on a bad signature), the migration, routes/webhooks.php and the provider that loads it outside the web group under its own rate
     * limit.
     *
     * @return list<string>
     */
    private function webhook(string $name, string $leaf): array
    {
        if (! class_exists('Spatie\\WebhookClient\\WebhookProcessor') && ! is_dir($this->base.'/vendor/spatie/laravel-webhook-client')) {
            throw new InvalidArgumentException('Webhooks are received with spatie/laravel-webhook-client: composer require spatie/laravel-webhook-client, then run this again.');
        }
        $app = $this->paths['app'] ?? 'app';
        $tests = $this->paths['tests'] ?? 'tests/Feature';
        $namespace = $this->paths['namespace'] ?? 'App';
        $slug = Str::kebab($name);
        $values = [
            'namespace' => $namespace, 'name' => $name, 'slug' => $slug, 'slug_snake' => Str::snake($name), 'title' => Str::headline($name), 'leaf' => $leaf,
            'env_prefix' => strtoupper(Str::snake($name)), 'signature_header' => 'X-'.$name.'-Signature', 'timestamp_header' => 'X-'.$name.'-Timestamp',
            'example_event' => $slug.'.updated', 'example_class' => $name.'Updated',
        ];
        // A webhook arrives with no tenant: in a multitenant app its job must not wait for one (the handler finds the tenant from the payload).
        $tenancy = $this->tenancy();
        $values += $tenancy
            ? ['tenant_use' => "use Spatie\\Multitenancy\\Jobs\\NotTenantAware;\n", 'tenant_implements' => ' implements NotTenantAware', 'tenant_note' => "\n *\n * Not tenant-aware: a webhook arrives with no tenant, so a handler that needs one finds it from the payload and runs inside it."]
            : ['tenant_use' => '', 'tenant_implements' => '', 'tenant_note' => ''];
        $config = 'config/webhook-client.php';
        if ($this->exists($config) && preg_match("/'name'\\s*=>\\s*'".preg_quote($slug, '/')."'/", $this->read($config)) === 1) {
            throw new InvalidArgumentException("config/webhook-client.php already has a {$slug} webhook; standards:make never overwrites.");
        }
        $files = [
            "{$app}/Webhooks/{$name}/{$name}SignatureValidator.php" => 'webhook/signature-validator.stub',
            "{$app}/Webhooks/{$name}/{$name}WebhookProfile.php" => 'webhook/profile.stub',
            "{$app}/Webhooks/{$name}/Process{$name}Webhook.php" => 'webhook/job.stub',
            "{$app}/Webhooks/{$name}/Handlers/Handle{$name}Updated.php" => 'webhook/handler.stub',
            "{$tests}/Webhooks/{$name}WebhookTest.php" => 'webhook/test.stub',
        ];
        $shared = [
            "{$app}/Models/WebhookCall.php" => 'webhook/webhook-call.stub',
            "{$app}/Webhooks/ReceiveWebhook.php" => 'webhook/controller.stub',
            "{$app}/Providers/WebhookServiceProvider.php" => 'webhook/provider.stub',
            'routes/webhooks.php' => 'webhook/routes.stub',
        ];
        if (glob($this->base.'/database/migrations/*_add_event_id_to_webhook_calls_table.php') === []) {
            $shared['database/migrations/'.date('Y_m_d_His').'_add_event_id_to_webhook_calls_table.php'] = 'webhook/migration.stub';
        }
        $written = $this->emit($files + array_filter($shared, fn (string $stub, string $target): bool => ! $this->exists($this->placed($target)), ARRAY_FILTER_USE_BOTH), $values);

        $current = $this->exists($config) ? $this->read($config) : $this->render('webhook/config.stub', $values);
        $at = strpos($current, "'configs' => [");
        if ($at === false) {
            throw new InvalidArgumentException("config/webhook-client.php has no 'configs' => [ list; add the {$slug} entry yourself.");
        }
        $at += strlen("'configs' => [");
        $merged = substr($current, 0, $at)."\n".rtrim($this->render('webhook/config-entry.stub', $values), "\n").substr($current, $at);
        $written[] = $this->write('config/webhook-client.php', self::imports($merged, ["{$namespace}\\Models\\WebhookCall", "{$namespace}\\Webhooks\\{$name}\\{$name}SignatureValidator", "{$namespace}\\Webhooks\\{$name}\\{$name}WebhookProfile", "{$namespace}\\Webhooks\\{$name}\\Process{$name}Webhook"]));
        $routes = $this->read($this->placed('routes/webhooks.php'));
        $written[] = $this->write('routes/webhooks.php', rtrim($routes)."\n\n// standards-pattern: {$leaf}\nRoute::post('webhooks/{$slug}', ReceiveWebhook::class)->defaults('webhook', '{$slug}')->name('webhooks.{$slug}');\n");
        $written[] = $this->env(["{$values['env_prefix']}_WEBHOOK_SECRET="], $leaf);
        $written[] = $this->provide("{$namespace}\\Providers\\WebhookServiceProvider", $leaf);

        return array_values(array_unique($written));
    }

    /**
     * A client for another service's API, SDK-first: the contract the app depends on, the real client (the official SDK behind it for `sdk`, Laravel's
     * Http with a timeout, retries and backoff through a macro for `http`), a Fake for tests, its provider, config/services.php keys and .env.example
     * lines, and tests that never reach the service.
     *
     * @return list<string>
     */
    private function apiClient(string $name, string $flavor, string $leaf): array
    {
        $app = $this->paths['app'] ?? 'app';
        $tests = $this->paths['tests'] ?? 'tests/Feature';
        $namespace = $this->paths['namespace'] ?? 'App';
        $slug = Str::snake($name);
        $prefix = strtoupper($slug);
        $impl = ($flavor === 'sdk' ? 'Sdk' : 'Http').$name.'Client';
        $values = [
            'namespace' => $namespace, 'name' => $name, 'slug' => $slug, 'title' => Str::headline($name), 'leaf' => $leaf, 'impl' => $impl, 'macro' => Str::camel($name),
            'sdk_class' => 'Vendor\\'.$name.'\\Client', 'provider_note' => $flavor === 'sdk' ? ', its official SDK' : ', over HTTP through the `'.Str::camel($name).'` macro',
        ];
        $values['provider_uses'] = implode("\n", $flavor === 'sdk'
            ? ["use {$namespace}\\Services\\{$name}\\{$name}Client;", "use {$namespace}\\Services\\{$name}\\{$impl};", 'use Illuminate\\Support\\ServiceProvider;']
            : ["use {$namespace}\\Services\\{$name}\\{$name}Client;", "use {$namespace}\\Services\\{$name}\\{$impl};", 'use Illuminate\\Http\\Client\\ConnectionException;', 'use Illuminate\\Http\\Client\\RequestException;', 'use Illuminate\\Support\\Facades\\Http;', 'use Illuminate\\Support\\ServiceProvider;', 'use Throwable;'])."\n";
        $values['provider_body'] = rtrim($this->render('api-client/provider-'.$flavor.'.part', $values), "\n");
        $files = [
            "{$app}/Services/{$name}/{$name}Client.php" => 'api-client/contract.stub',
            "{$app}/Exceptions/{$name}Exception.php" => 'api-client/exception.stub',
            "{$app}/Services/{$name}/{$impl}.php" => 'api-client/'.$flavor.'-client.stub',
            "{$app}/Services/{$name}/Fake{$name}Client.php" => 'api-client/fake.stub',
            "{$app}/Providers/{$name}ServiceProvider.php" => 'api-client/provider.stub',
            "{$tests}/Services/{$name}ClientTest.php" => 'api-client/test.stub',
        ];
        if ($flavor === 'http') {
            $files["{$tests}/Services/Http{$name}ClientTest.php"] = 'api-client/http.test.stub';
        }
        $written = $this->emit($files, $values);
        $keys = $flavor === 'sdk'
            ? ["'key' => env('{$prefix}_KEY')"]
            : ["'base_url' => env('{$prefix}_BASE_URL')", "'token' => env('{$prefix}_TOKEN')", "'timeout' => (int) env('{$prefix}_TIMEOUT', 10)"];
        $written[] = $this->services($slug, $keys, $leaf);
        $written[] = $this->env($flavor === 'sdk' ? ["{$prefix}_KEY="] : ["{$prefix}_BASE_URL=", "{$prefix}_TOKEN=", "{$prefix}_TIMEOUT=10"], $leaf);
        $written[] = $this->provide("{$namespace}\\Providers\\{$name}ServiceProvider", $leaf);

        return array_values(array_unique($written));
    }

    /** Adds a `services.<slug>` entry to config/services.php (made if missing); an existing entry is refused, never overwritten. @param list<string> $keys */
    private function services(string $slug, array $keys, string $leaf): string
    {
        $current = $this->exists('config/services.php') ? $this->read('config/services.php') : "<?php\n\nreturn [\n];\n";
        if (preg_match("/^\\s*'".preg_quote($slug, '/')."'\\s*=>/m", $current) === 1) {
            throw new InvalidArgumentException("config/services.php already has a {$slug} entry; standards:make never overwrites.");
        }
        $at = strrpos($current, '];');
        if ($at === false) {
            throw new InvalidArgumentException("config/services.php does not return an array; add the {$slug} keys yourself.");
        }
        $entry = "\n    // standards-pattern: {$leaf}\n    '{$slug}' => [\n".implode('', array_map(fn (string $key): string => "        {$key},\n", $keys))."    ],\n";
        $this->write('config/services.php', rtrim(substr($current, 0, $at))."\n".$entry.substr($current, $at));

        return 'config/services.php';
    }

    /** Adds missing keys to .env.example, never a value: the secret goes in each environment. @param list<string> $lines */
    private function env(array $lines, string $leaf): string
    {
        $current = $this->exists('.env.example') ? $this->read('.env.example') : '';
        $missing = array_filter($lines, fn (string $line): bool => preg_match('/^'.preg_quote(strtok($line, '='), '/').'=/m', $current) !== 1);
        if ($missing !== []) {
            $this->write('.env.example', ltrim(rtrim($current)."\n\n# standards-pattern: {$leaf}\n".implode("\n", $missing)."\n", "\n"));
        }

        return '.env.example';
    }

    /**
     * The typed ViewModel base and where ViewModels live, as the app's standards configuration places them (its typed base, its first ViewModel root
     * outside the UI roots and that root's namespace), so generated ViewModels pass rule 20 wherever the app keeps them. standards.make `view_model` and `view_models` override it;
     * without a configuration it is the kit's base in app/ViewModels.
     *
     * @return array{0: string, 1: array{0: string, 1: string}} the base class, and the folder and its namespace
     */
    private function viewModels(string $app, string $namespace): array
    {
        $file = $this->base.'/'.($this->paths['configuration'] ?? 'tests/Arch/configuration.php');
        $config = is_file($file) ? (static fn (string $file): mixed => require $file)($file) : null;
        $config = $config instanceof Configuration ? $config : null;
        $base = ($this->paths['view_model'] ?? null) ?: ((string) $config?->typedViewModel ?: 'Tey\\Kit\\Features\\Core\\ViewModels\\ViewModel');
        // A ViewModel reads the model, which the UI layer may not (rule 22): the first ViewModel root outside the UI roots.
        $roots = array_values(array_filter($config->viewModelRoots ?? [], fn (string $root): bool => array_filter($config->uiRoots ?? [], fn (string $ui): bool => fnmatch($ui, rtrim((string) preg_replace('/\*.*$/', '', $root), '/'))) === []));
        $folder = trim((string) preg_replace('/\*.*$/', '', $this->paths['view_models'] ?? $roots[0] ?? $app.'/ViewModels'), '/');
        $folder = str_contains($folder, '/') ? $folder : $app.'/ViewModels';
        $relative = substr($folder, strlen($app) + 1);

        return [$base, [$folder, $namespace.'\\'.str_replace('/', '\\', $relative)]];
    }

    /**
     * @param  array<string, string>  $values
     * @return array{0: array<string, string|array{0: string, 1: array<string, string>}>, 1: string}
     */
    private function page(string $flavor, string $name, string $slug, string $app, string $pages, string $tests, array &$values, array $options = []): array
    {
        // What the page declares about itself, read by tey/kit's RouteInvariants instead of a stored route table: `public=<why>` adds #[PublicRoute]
        // and a throttle; `breakout` the kit.breakout route default. A form's write declares nothing: its Save action does not authorise, so the
        // host adds a workspace.ability middleware or a real #[AuthorizedBy] operation, and RouteInvariants::guardedWrites() names it until then.
        $public = null;
        foreach ($options as $option) {
            if (str_starts_with($option, 'public=')) {
                $public = trim(substr($option, strlen('public=')));
                if ($public === '') {
                    throw new InvalidArgumentException('--public needs the reason the page is reached without signing in, e.g. --public="A share link: the token is the credential".');
                }
            }
        }
        $values['declaration_use'] = $public === null ? '' : "use Tey\\Kit\\Features\\Core\\Routing\\PublicRoute;\n";
        $values['declaration'] = $public === null ? '' : '#[PublicRoute('.var_export($public, true).")]\n";
        $suffix = ($public === null ? '' : "->middleware('throttle:60,1')").(in_array('breakout', $options, true) ? "->defaults('kit.breakout', true)" : '');
        $route = fn (string $line): string => $suffix === '' ? $line : substr($line, 0, -1).$suffix.';';
        $controller = "{$values['namespace']}\\Http\\Controllers\\{$name}Controller";
        $directory = ucfirst($flavor);
        $files = [
            "{$app}/Http/Controllers/{$name}Controller.php" => "page.{$flavor}.controller.stub",
            "{$pages}/{$name}/{$directory}/Page.vue" => "page.{$flavor}.vue.stub",
            "{$tests}/{$name}/{$directory}PageTest.php" => 'page.test.stub',
        ];

        if ($flavor === 'form') {
            $files["{$app}/Http/Requests/Save{$name}Request.php"] = 'page.form.request.stub';
            $files["{$app}/Actions/Save{$name}.php"] = ['action.stub', ['action' => "Save{$name}"]];
            $values['test_suffix'] = '/create';

            return [$files, self::group($controller, [$route("Route::get('/{$slug}/create', 'create')->name('{$slug}.create');"), $route("Route::post('/{$slug}', 'store')->name('{$slug}.store');")])];
        }

        if ($flavor === 'show') {
            $values['test_suffix'] = '/1';

            return [$files, self::group($controller, [$route("Route::get('/{$slug}/{id}', 'show')->name('{$slug}.show');")])];
        }

        return [$files, self::group($controller, [$route("Route::get('/{$slug}', 'index')->name('{$slug}.index');")])];
    }

    /** @param list<string> $routes */
    private static function group(string $controller, array $routes): string
    {
        return "Route::controller(\\{$controller}::class)->group(function () {\n".implode("\n", array_map(fn (string $route): string => '    '.$route, $routes))."\n});";
    }

    /**
     * Pest applies the app's TestCase only to the folders tests/Pest.php names
     * with ->in(). A generated test outside them binds the TestCase itself, so
     * $this->get() and the container work wherever the test lands.
     */
    private function covered(string $target, string $contents): string
    {
        $pest = is_file($this->base.'/tests/Pest.php') ? (string) file_get_contents($this->base.'/tests/Pest.php') : '';
        $relative = (string) preg_replace('#^tests/#', '', $target);

        if (! str_starts_with($target, 'tests/')) {
            return $contents;
        }

        // Only a chain that binds a test case covers a folder: a trait (`pest()->use(...)`, or `uses()` of a trait) boots nothing.
        foreach ($this->caseChains($pest) as [, $arguments]) {
            preg_match_all('/[\'"]([^\'"]+)[\'"]/', $arguments, $globs);

            foreach ($globs[1] as $glob) {
                $glob = trim($glob, '/');

                if ($glob === '.' || $glob === '' || str_starts_with($relative, $glob.'/') || fnmatch($glob, $relative, FNM_PATHNAME) || fnmatch($glob, dirname($relative), FNM_PATHNAME)) {
                    return $contents;
                }
            }
        }

        $testCase = $this->applicationCase($pest);
        $stamp = '// '.Hook::STAMP;
        $at = strpos($contents, $stamp);

        if ($at === false) {
            return $contents;
        }

        $end = strpos($contents, "\n", $at) + 1;
        // With an import block, the test case joins it (sorted, as Pint's ordered_imports wants) and extend() names it short, after the block.
        if (preg_match('/\A((?:use [^;]+;\n)+)/', ltrim(substr($contents, $end), "\n"), $block) === 1) {
            $offset = $end + strpos(substr($contents, $end), $block[1]);
            $imports = array_values(array_unique([...array_filter(explode("\n", $block[1])), 'use '.$testCase.';']));
            usort($imports, fn (string $a, string $b): int => strcasecmp(str_replace('\\', ' ', $a), str_replace('\\', ' ', $b)));

            return substr($contents, 0, $offset).implode("\n", $imports)."\n\npest()->extend(".class_basename($testCase)."::class);\n".substr($contents, $offset + strlen($block[1]));
        }

        return substr($contents, 0, $end)."\npest()->extend(\\".$testCase."::class);\n".substr($contents, $end);
    }

    /**
     * The extend()/uses() chains in tests/Pest.php that bind a test case: [the class, resolved through the file's imports; the ->in() arguments].
     * `pest()->use()` is never one, and neither is `uses()` of a trait (it adds behaviour and boots no application).
     *
     * @return list<array{0: string, 1: string}>
     */
    private function caseChains(string $pest): array
    {
        $imports = [];
        preg_match_all('/^use\s+\\\\?([\w\\\\]+)(?:\s+as\s+(\w+))?\s*;/m', $pest, $uses, PREG_SET_ORDER);
        foreach ($uses as $use) {
            $alias = ($use[2] ?? '') !== '' ? $use[2] : substr((string) strrchr('\\'.$use[1], '\\'), 1);
            $imports[$alias] = $use[1];
        }
        $chains = [];
        preg_match_all('/(?:extend|uses)\(\s*([\\\\\w]+)::class[^;]*?->in\(([^)]*)\)/s', $pest, $matches, PREG_SET_ORDER);
        foreach ($matches as $match) {
            $name = ltrim($match[1], '\\');
            $first = explode('\\', $name)[0];
            $class = isset($imports[$first]) ? $imports[$first].substr($name, strlen($first)) : $name;
            if (! trait_exists($class)) {
                $chains[] = [$class, $match[2]];
            }
        }

        return $chains;
    }

    /**
     * The application's test case from tests/Pest.php: the extend()/uses()
     * whose ->in() covers general tests (a glob, Feature or Unit), never one
     * scoped to browser tests; else Tests\TestCase. Names resolve through the
     * file's use imports.
     */
    private function applicationCase(string $pest): string
    {
        $candidates = [];

        foreach ($this->caseChains($pest) as $chain) {
            preg_match_all('/[\'"]([^\'"]+)[\'"]/', $chain[1], $folders);
            $folders = $folders[1];

            if ($folders !== [] && array_filter($folders, fn (string $folder): bool => stripos($folder, 'browser') === false) === []) {
                continue;
            }

            if (stripos($chain[0], 'browser') !== false) {
                continue;
            }

            $general = array_filter($folders, fn (string $folder): bool => str_contains($folder, '*') || in_array(trim($folder, '/'), ['.', '', 'Feature', 'Unit'], true));
            $candidates[] = [$general !== [] ? 0 : 1, $chain[0]];
        }

        usort($candidates, fn (array $a, array $b): int => $a[0] <=> $b[0]);

        if ($candidates !== [] && $candidates[0][0] === 0) {
            return $candidates[0][1];
        }

        if (is_file($this->base.'/tests/TestCase.php')) {
            return 'Tests\\TestCase';
        }

        return $candidates[0][1] ?? 'Tests\\TestCase';
    }

    /**
     * Runs the mod generator, then stamps every PHP file it created. The
     * generator's own output decides the paths, so both runs stay
     * deterministic for the same app layout.
     *
     * @return list<string>
     */
    /** Whether the app (not this package) has spatie/laravel-multitenancy: required in its composer.json, or installed in its vendor. */
    private function tenancy(): bool
    {
        $file = $this->base.'/composer.json';
        $composer = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $packages = is_array($composer) ? [...array_keys($composer['require'] ?? []), ...array_keys($composer['require-dev'] ?? [])] : [];

        return in_array('spatie/laravel-multitenancy', $packages, true) || is_dir($this->base.'/vendor/spatie/laravel-multitenancy');
    }

    /** @return array{tenant_use: string, tenant_trait: string, tenant_option: string, tenant_note: string} the command stub's tenancy parts */
    private function tenantCommand(bool $landlord): array
    {
        if (! $this->tenancy()) {
            return ['tenant_use' => '', 'tenant_trait' => '', 'tenant_option' => '', 'tenant_note' => ''];
        }

        if ($landlord) {
            return ['tenant_use' => '', 'tenant_trait' => '', 'tenant_option' => '', 'tenant_note' => "// Landlord-only (made with --landlord): it runs outside any tenant, so it must not touch tenant-scoped models.\n"];
        }

        return [
            'tenant_use' => "use Spatie\\Multitenancy\\Commands\\Concerns\\TenantAware;\n",
            'tenant_trait' => "    use TenantAware;\n\n",
            'tenant_option' => ' {--tenant=* : The tenants to run for (all of them by default)}',
            'tenant_note' => "// Tenant-aware (spatie/laravel-multitenancy): it runs once per tenant; --tenant=<id> picks some.\n",
        ];
    }

    /**
     * A job tey/mod made, made tenant-aware the spatie/laravel-multitenancy way: `implements ShouldQueue, TenantAware`. With --landlord it
     * implements NotTenantAware instead (it never waits for a tenant) and says it is landlord-only. Without the package the job is left as made.
     *
     * @param  list<string>  $created
     * @return list<string>
     */
    private function tenantJob(array $created, bool $landlord): array
    {
        if (! $this->tenancy() || $this->dryRun) {
            return $created;
        }

        foreach ($created as $file) {
            $contents = (string) file_get_contents($this->base.'/'.$file);

            if (! str_ends_with($file, '.php') || preg_match('/\bimplements\s+([^{]*\bShouldQueue\b[^{]*)\{/', $contents) !== 1) {
                continue;
            }

            $interface = $landlord ? 'NotTenantAware' : 'TenantAware';
            $contents = (string) preg_replace('/^use Illuminate\\\\Contracts\\\\Queue\\\\ShouldQueue;$/m', "use Illuminate\\Contracts\\Queue\\ShouldQueue;\nuse Spatie\\Multitenancy\\Jobs\\{$interface};", $contents, 1);
            $contents = (string) preg_replace('/\bimplements(\s+)([^{]*?)\bShouldQueue\b/', 'implements$1$2ShouldQueue, '.$interface, $contents, 1);

            if ($landlord) {
                $contents = (string) preg_replace('/^((?:final |abstract |readonly )*class\s)/m', "// Landlord-only (made with --landlord): it runs outside any tenant, so it must not touch tenant-scoped models.\n$1", $contents, 1);
            }

            file_put_contents($this->base.'/'.$file, $contents);
        }

        return $created;
    }

    private function delegate(string $generator, string $name, string $leaf): array
    {
        if (! in_array($generator, $this->generators, true) || $this->run === null) {
            throw new InvalidArgumentException("This unit delegates to tey/mod's {$generator}; install tey/mod (composer require tey/mod) and try again.");
        }

        // tey/mod places it itself: the module goes through as its --in, and a dry run as its own --dry-run (it prints its plan; nothing is stamped).
        $arguments = ['name' => $name, '--no-interaction' => true] + ($this->host?->module !== null && $this->host->modular() ? ['--in' => $this->host->module] : []);
        if ($this->dryRun) {
            $exit = ($this->run)($generator, $arguments + ['--dry-run' => true]);
            if ($exit !== 0) {
                throw new InvalidArgumentException("{$generator} {$name} --dry-run failed with exit code {$exit}.");
            }

            return [];
        }
        $before = $this->files();
        $exit = ($this->run)($generator, $arguments);

        if ($exit !== 0) {
            throw new InvalidArgumentException("{$generator} {$name} failed with exit code {$exit}.");
        }

        $created = array_values(array_diff($this->files(), $before));
        sort($created);

        foreach ($created as $file) {
            $contents = (string) file_get_contents($this->base.'/'.$file);

            if (str_ends_with($file, '.php') && str_starts_with($contents, '<?php') && ! str_contains($contents, Hook::STAMP)) {
                file_put_contents($this->base.'/'.$file, (string) preg_replace('/^<\?php\R/', "<?php\n\n// ".Hook::STAMP." {$leaf}\n", $contents, 1));
            }
        }

        if ($created === []) {
            throw new InvalidArgumentException("{$generator} {$name} created no files; nothing to stamp.");
        }

        return $created;
    }

    /** @return list<string> project-relative files under the roots generators write to */
    private function files(): array
    {
        $files = [];

        foreach (['app', 'database', 'tests', 'src', 'modules'] as $root) {
            if (! is_dir($this->base.'/'.$root)) {
                continue;
            }

            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->base.'/'.$root, \FilesystemIterator::SKIP_DOTS)) as $file) {
                $files[] = str_replace('\\', '/', substr($file->getPathname(), strlen($this->base) + 1));
            }
        }

        return $files;
    }

    private function leaf(string $unit, string $flavor): string
    {
        // The page leaves moved to crud; a single page still stamps the leaf it implements.
        if ($unit === 'page' && $this->catalog->node('ui-page.'.$flavor) instanceof Leaf) {
            return 'ui-page.'.$flavor;
        }

        // Every operator command flavor implements the one operator-command leaf.
        if ($unit === 'command' && $this->catalog->node('background.command') instanceof Leaf) {
            return 'background.command';
        }

        $make = "standards:make {$unit} --flavor={$flavor}";
        $matches = array_values(array_filter($this->catalog->leaves(), fn (Leaf $leaf): bool => $leaf->make === $make));
        usort($matches, fn (Leaf $a, Leaf $b): int => ($a->status === 'ready' ? 0 : 1) <=> ($b->status === 'ready' ? 0 : 1));

        return $matches[0]->id ?? 'gap';
    }

    /** @param array<string, string> $values */
    private function render(string $stub, array $values): string
    {
        $custom = $this->paths['stubs'] ?? null;
        $path = $custom !== null && is_file($this->base.'/'.$custom.'/'.$stub) ? $this->base.'/'.$custom.'/'.$stub : dirname(__DIR__, 2).'/resources/stubs/'.$stub;
        $contents = (string) file_get_contents($path);

        $values += ['kit_ui' => $this->host->kitUi ?? '@kit/ui'];

        return (string) preg_replace_callback('/\{\{ ([a-z_]+) \}\}/', fn (array $m): string => $values[$m[1]] ?? throw new InvalidArgumentException("Stub {$stub} uses unknown {$m[1]}."), $contents);
    }

    /**
     * Writes a conventionally named file where the host places it, with every name this run moved rewritten; in a dry run it is only recorded. Returns the
     * path written.
     */
    private function write(string $target, string $contents): string
    {
        $path = $this->placed($target);
        $contents = $this->renamed($contents);
        if (isset($this->namespaces[$path])) {
            [$from, $to] = $this->namespaces[$path];
            $contents = (string) preg_replace('/^namespace '.preg_quote($from, '/').';$/m', 'namespace '.$to.';', $contents, 1);
        }
        $this->planned[] = ['path' => $path, 'type' => self::kind($path), 'action' => $this->exists($path) ? 'modified' : 'created'];
        $this->overlay[$path] = $contents;
        if ($this->dryRun) {
            return $path;
        }
        $file = $this->base.'/'.$path;

        if (! is_dir(dirname($file))) {
            mkdir(dirname($file), 0777, true);
        }

        file_put_contents($file, $contents);

        return $path;
    }

    /** Where the host places a conventional path (unchanged without a modular tey/mod layout). */
    private function placed(string $target): string
    {
        return $this->host?->place($target)[0] ?? $target;
    }

    /**
     * Records how a set of conventional targets move in this host, before any is written: each class's name and namespace, each page's render name and
     * each route file's path, so every file of the run (and what it appends to the host's own files) names them as placed.
     *
     * @param  list<string>  $targets
     */
    private function plan(array $targets): void
    {
        if ($this->host === null || ! $this->host->modular()) {
            return;
        }
        $conventional = new HostShape(app: $this->paths['app'] ?? 'app', namespace: $this->paths['namespace'] ?? 'App');
        foreach ($targets as $target) {
            [$path, $render] = $this->host->place($target);
            if ($render !== null && preg_match('#^resources/js/pages/(.+)\.vue$#', $target, $page) === 1) {
                $this->renames["'".$page[1]."'"] = "'".$render."'";
            }
            if (str_starts_with($target, 'routes/') && $path !== $target) {
                $this->renames["'".$target."'"] = "'".$path."'";
            }
            $from = $conventional->namespaceOf($target);
            $to = $this->host->namespaceOf($path);
            if ($from !== null && $to !== null && $from !== $to) {
                $class = basename($target, '.php');
                $this->renames[$from.'\\'.$class] = $to.'\\'.$class;
                $this->namespaces[$path] = [$from, $to];
            }
        }
    }

    /** The contents with every name this run moved replaced, longest first so a name is never rewritten inside a longer one. */
    private function renamed(string $contents): string
    {
        if ($this->renames === []) {
            return $contents;
        }
        $renames = $this->renames;
        uksort($renames, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        foreach ($renames as $from => $to) {
            if (str_starts_with($from, "'")) {
                $contents = str_replace($from, $to, $contents);

                continue;
            }
            // A class name, with or without its leading backslash, and never the start of a longer name.
            $contents = (string) preg_replace_callback('/(?<![A-Za-z0-9_\\\\])(\\\\?)'.preg_quote($from, '/').'(?![A-Za-z0-9_])/', fn (array $match): string => $match[1].$to, $contents);
        }

        return $contents;
    }

    /**
     * Whether any route file of the app (every `routes` directory outside vendor, whatever the module layout) already serves `/settings/<slug>` or names
     * its route, or a `<slug>-settings.php` routes file exists there.
     */
    private function settingsSlugTaken(string $slug): bool
    {
        $pattern = '#[\'"/]settings/'.preg_quote($slug, '#').'[\'"/]|[\'"]settings/'.preg_quote($slug, '#').'[\'"]|settings\.'.preg_quote($slug, '#').'(\.|[\'"])#';
        $skip = ['vendor', 'node_modules', '.git', 'storage', 'bootstrap'];
        $files = new \RecursiveIteratorIterator(new \RecursiveCallbackFilterIterator(
            new \RecursiveDirectoryIterator($this->base, \FilesystemIterator::SKIP_DOTS),
            fn (\SplFileInfo $file): bool => ! ($file->isDir() && in_array($file->getFilename(), $skip, true)),
        ));
        foreach ($files as $file) {
            $path = str_replace('\\', '/', $file->getPathname());
            if ($file->isFile() && str_ends_with($path, '.php') && str_contains($path, '/routes/')
                && ($file->getFilename() === "{$slug}-settings.php" || preg_match($pattern, (string) file_get_contents($path)) === 1)) {
                return true;
            }
        }

        return false;
    }

    private function exists(string $path): bool
    {
        return isset($this->overlay[$path]) || is_file($this->base.'/'.$path);
    }

    private function read(string $path): string
    {
        return $this->overlay[$path] ?? (string) file_get_contents($this->base.'/'.$path);
    }

    /** What a planned path is, for the dry-run listing. */
    private static function kind(string $path): string
    {
        return match (true) {
            str_ends_with($path, '.vue') => 'page',
            str_starts_with($path, 'tests/') => 'test',
            str_contains($path, '/routes/') || str_starts_with($path, 'routes/') => 'routes',
            str_contains($path, 'igrations/') => 'migration',
            str_starts_with($path, 'config/') => 'config',
            $path === 'bootstrap/providers.php' => 'providers',
            in_array($path, ['composer.json', '.env.example'], true) => 'project',
            str_ends_with($path, '.php') => 'class',
            default => 'file',
        };
    }
}
