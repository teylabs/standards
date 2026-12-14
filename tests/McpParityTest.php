<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\AssertionFailedError;
use Tey\Standards\Checks\McpParity;
use Tey\Standards\Configuration;
use Tey\Standards\Conformance;
use Tey\Standards\Ratchet;

beforeEach(function () {
    $this->base = dirname(__DIR__).'/fixtures/McpRun'.bin2hex(random_bytes(6));
    $this->files = new Filesystem;
    $this->files->copyDirectory(dirname(__DIR__).'/fixtures/Good', $this->base);
    $this->manifest = $this->base.'/docs/mcp-capabilities.json';
});

afterEach(function () {
    // Windows cannot recurse through a directory symlink, so unlink links first or the run folder is left behind.
    foreach (['src/Linked', 'src/UI/Linked.php', 'docs/mcp-capabilities.json'] as $link) {
        if (is_link($this->base.'/'.$link)) {
            is_dir($this->base.'/'.$link) && PHP_OS_FAMILY === 'Windows' ? @rmdir($this->base.'/'.$link) : @unlink($this->base.'/'.$link);
        }
    }

    $this->files->deleteDirectory($this->base);
});

test('MCP declaration findings support exact ratchets and stale entry detection', function () {
    $bad = (new McpParity(dirname(__DIR__).'/fixtures/Bad'))->violations();
    expect(array_column($bad, 'check'))->toBe([
        'capability 1 has a missing or incomplete MCP path',
        'UI inventory entry 1 has missing or unmapped semantic variants',
        // The Bad fixture's mutating routes are declared nowhere in its manifest.
        'mutating route POST /invoices/pay -> FixtureBad\\Domain\\Billing\\Http\\Controllers\\InvoiceController@pay has no MCP capability, uiOnly category or status missing declaration',
        'mutating route POST /invoices (invoices.store) -> FixtureBad\\Domain\\Billing\\Http\\Controllers\\InvoiceController@store has no MCP capability, uiOnly category or status missing declaration',
        'mutating route PUT|PATCH /invoices/{invoice} (invoices.update) -> FixtureBad\\Domain\\Billing\\Http\\Controllers\\InvoiceController@update has no MCP capability, uiOnly category or status missing declaration',
        'mutating route DELETE /invoices/{invoice} (invoices.destroy) -> FixtureBad\\Domain\\Billing\\Http\\Controllers\\InvoiceController@destroy has no MCP capability, uiOnly category or status missing declaration',
        'mutating route POST /invoices/reorder -> FixtureBad\\Domain\\Billing\\Http\\Controllers\\InvoiceController@reorder has no MCP capability, uiOnly category or status missing declaration',
    ]);
    $ratchet = new Ratchet(array_map(fn (array $finding): array => ['rule' => '55', ...$finding, 'reason' => 'Fixture MCP debt', 'date' => '2026-10-24', 'expires' => '2099-12-31'], $bad));
    expect($ratchet->failures('55', $bad))->toBe([])
        ->and($ratchet->failures('55', (new McpParity($this->base))->violations()))->toHaveCount(7);
});

test('MCP declarations reject malformed JSON and preserve JSON value types', function (string $json, string $check) {
    file_put_contents($this->manifest, $json);
    expect(array_column((new McpParity($this->base))->violations(), 'check'))->toBe([$check]);
})->with([
    ['{', 'capability inventory is not readable JSON'],
    ['null', 'capability inventory needs version 1'],
    ['{"version":true}', 'capability inventory needs version 1'],
    ['{"version":1.0}', 'capability inventory needs version 1'],
    ['{"version":1,"inventory":{},"capabilities":{}}', 'non-empty UI inventory and capabilities are required'],
]);

test('MCP references reject absent, hidden, traversal and symlink paths without exposing contents', function () {
    $data = json_decode(file_get_contents($this->manifest));
    symlink($this->base.'/src/UI/Link.php', $this->base.'/src/UI/Linked.php');
    symlink($this->base.'/src/UI', $this->base.'/src/Linked');
    file_put_contents($this->base.'/.env', 'never print this content');
    foreach (['src/Absent.php', 'src/UI/../UI/Link.php', '/src/UI/Link.php', 'src//UI/Link.php', 'src/UI/./Link.php', 'src/UI/Linked.php', 'src/Linked/Link.php', '.env', 'src\\UI\\Link.php'] as $path) {
        $data->capabilities[0]->domain->path = $path;
        file_put_contents($this->manifest, json_encode($data));
        expect(array_column((new McpParity($this->base))->violations(), 'check'))->toBe(['capability 1 needs an existing domain operation or binding reference']);
    }
    unlink($this->manifest);
    symlink($this->base.'/.env', $this->manifest);
    expect(array_column((new McpParity($this->base))->violations(), 'check'))->toBe(['capability inventory is missing or is a symlink']);
});

test('MCP package references require a locked installed source while tests stay host owned', function () {
    $data = json_decode(file_get_contents($this->manifest));
    $path = 'vendor/acme/agent/src/ReadRecord.php';
    $this->files->ensureDirectoryExists(dirname($this->base.'/'.$path));
    file_put_contents($this->base.'/'.$path, '<?php');
    $data->capabilities[0]->mcp->entrypoint->path = $path;
    file_put_contents($this->manifest, json_encode($data));
    expect((new McpParity($this->base))->violations())->toHaveCount(1);
    file_put_contents($this->base.'/composer.lock', '{"packages-dev":[{"name":"acme/agent"}]}');
    expect((new McpParity($this->base))->violations())->toBe([]);
    $data->capabilities[0]->tests[0]->path = $path;
    file_put_contents($this->manifest, json_encode($data));
    expect(array_column((new McpParity($this->base))->violations(), 'check'))->toContain('capability 1 has an invalid parity test reference');
});

test('MCP protocol arguments need no UI counterpart, while a real option still does', function () {
    $data = json_decode(file_get_contents($this->manifest));
    $data->capabilities[0]->variants[0]->mcp->options->intent_key = 'string, optional';
    $data->capabilities[0]->variants[0]->mcp->options->confirm_token = 'string, optional';
    file_put_contents($this->manifest, json_encode($data));
    expect((new McpParity($this->base))->violations())->toBe([]);

    $data->capabilities[0]->variants[0]->mcp->options->message = 'string, optional';
    file_put_contents($this->manifest, json_encode($data));
    expect(array_column((new McpParity($this->base))->violations(), 'check'))->toContain('capability 1 variant 1 must match normalized options, defaults and ordered effects');
});

test('MCP declarations enforce adapter contracts and inventory completeness', function (Closure $mutate, string $expected) {
    $data = json_decode(file_get_contents($this->manifest));
    $mutate($data);
    file_put_contents($this->manifest, json_encode($data));
    expect(array_column((new McpParity($this->base))->violations(), 'check'))->toContain($expected);
})->with([
    // Each row exercises a different declaration boundary.
    'write coverage' => [function (object $data) {
        $data->capabilities[0]->kind = 'write';
    }, 'capability 1 lacks contract coverage: audit, retry, stale'],
    'external consent' => [function (object $data) {
        $data->capabilities[0]->kind = 'external';
    }, 'capability 1 needs an explicit consequential-action confirmation contract'],
    'human handoff' => [function (object $data) {
        $data->capabilities[0]->mcp->kind = 'protocol';
    }, 'capability 1 needs a human handoff and authoritative readback contract'],
    'malformed adapter' => [function (object $data) {
        $data->capabilities[0]->mcp->kind = [];
    }, 'capability 1 needs an MCP entrypoint, name, kind and explicit scopes'],
    'normalized types' => [function (object $data) {
        $data->capabilities[0]->variants[0]->ui->options->enabled = false;
        $data->capabilities[0]->variants[0]->mcp->options->enabled = 0;
    }, 'capability 1 variant 1 must match normalized options, defaults and ordered effects'],
    'effect order' => [function (object $data) {
        $data->capabilities[0]->variants[0]->ui->effects = ['read', 'audit'];
        $data->capabilities[0]->variants[0]->mcp->effects = ['audit', 'read'];
    }, 'capability 1 variant 1 must match normalized options, defaults and ordered effects'],
    'mode recovery' => [function (object $data) {
        $data->capabilities[0]->variants[0]->tests[0]->covers = ['success'];
    }, 'capability 1 variant 1 lacks contract coverage: error, recovery'],
    'excluded mode' => [function (object $data) {
        $data->capabilities[0]->variants[0]->mcp->status = 'excluded';
    }, 'capability 1 variant 1 has a missing, partial or excluded MCP mode'],
    'missing UI inventory' => [function (object $data) {
        $data->inventory[0]->path = 'tests/Parity.php';
    }, 'a capability UI reference is absent from the reviewed inventory'],
    'unknown mode' => [function (object $data) {
        $data->inventory[0]->variants->{'record.read'} = ['unknown'];
    }, 'UI inventory entry 1 has missing or unmapped semantic variants'],
    'duplicate capability' => [function (object $data) {
        $data->capabilities[] = clone $data->capabilities[0];
    }, 'capability 2 needs a unique stable id'],
    'duplicate variant' => [function (object $data) {
        $data->capabilities[0]->variants[] = clone $data->capabilities[0]->variants[0];
    }, 'capability 1 variant 2 needs a unique stable id'],
]);

test('MCP semantic object key order has no effect but list order and types do', function () {
    $data = json_decode(file_get_contents($this->manifest));
    $data->capabilities[0]->variants[0]->ui->options = (object) ['enabled' => true, 'fields' => ['title', 'date']];
    $data->capabilities[0]->variants[0]->mcp->options = (object) ['fields' => ['title', 'date'], 'enabled' => true];
    file_put_contents($this->manifest, json_encode($data));
    expect((new McpParity($this->base))->violations())->toBe([]);
});

test('MCP route coverage reports undeclared mutating routes and accepts MCP or categorised uiOnly capabilities', function () {
    $this->files->ensureDirectoryExists($this->base.'/app/Modules/Billing/routes');
    file_put_contents($this->base.'/routes/web.php', <<<'PHP'
        <?php

        use App\Http\Controllers\RecordController;
        use Illuminate\Support\Facades\Route;

        Route::post('/records', [RecordController::class, 'store'])->name('records.store');
        Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
            Route::controller(RecordController::class)->group(function () {
                Route::delete('/records/{record}', 'destroy')->name('records.destroy');
            });
        });
        Route::patch('/records/{record}/archive', [RecordController::class, 'archive']);
        Route::resource('notes', RecordController::class)->only(['store', 'update']);
        Route::get('/records', [RecordController::class, 'index'])->name('records.index');
        Route::post('/logout', [RecordController::class, 'logout'])->name('logout');
        Route::post('/user/two-factor-authentication', [RecordController::class, 'enable']);
        Route::post('/webhooks/stripe', [RecordController::class, 'hook'])->middleware(VerifyStripeSignature::class);
        Route::post('/webhooks/unsigned', [RecordController::class, 'hook']);
        PHP);
    file_put_contents($this->base.'/app/Modules/Billing/routes/web.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::put('/invoices/{invoice}', [Invoices::class, 'update'])->name('invoices.update');\n");
    $data = json_decode(file_get_contents($this->manifest));
    $data->capabilities[0]->routes = ['records.store', 'patch /records/{record}/archive'];
    $data->capabilities[] = (object) ['id' => 'notes.ui', 'uiOnly' => 'public-visitor', 'routes' => ['notes.store']];
    file_put_contents($this->manifest, json_encode($data));
    $check = fn (array $roots = ['routes', 'app/Modules/*/routes'], array $exclusions = McpParity::ROUTE_EXCLUSIONS): array => array_map(fn (array $finding): string => $finding['target'].':'.($finding['line'] ?? '-').' '.$finding['check'], (new McpParity($this->base, routeRoots: $roots, routeExclusions: $exclusions))->violations());

    expect($check())->toBe([
        'app/Modules/Billing/routes/web.php:5 mutating route PUT /invoices/{invoice} (invoices.update) -> Invoices@update has no MCP capability, uiOnly category or status missing declaration',
        'routes/web.php:9 mutating route DELETE /admin/records/{record} (admin.records.destroy) -> App\Http\Controllers\RecordController@destroy has no MCP capability, uiOnly category or status missing declaration',
        'routes/web.php:13 mutating route PUT|PATCH /notes/{note} (notes.update) -> App\Http\Controllers\RecordController@update has no MCP capability, uiOnly category or status missing declaration',
        'routes/web.php:18 mutating route POST /webhooks/unsigned -> App\Http\Controllers\RecordController@hook has no MCP capability, uiOnly category or status missing declaration',
    ])
        // Configured exclusions replace the defaults: framework routes are then reported like any other.
        ->and($check(['routes'], ['admin.*', 'notes.*', '/webhooks/*']))->toBe([
            'routes/web.php:15 mutating route POST /logout (logout) -> App\Http\Controllers\RecordController@logout has no MCP capability, uiOnly category or status missing declaration',
            'routes/web.php:16 mutating route POST /user/two-factor-authentication -> App\Http\Controllers\RecordController@enable has no MCP capability, uiOnly category or status missing declaration',
        ]);

    $data->capabilities[1]->uiOnly = ' ';
    file_put_contents($this->manifest, json_encode($data));
    expect(array_column((new McpParity($this->base, routeRoots: ['routes'], routeExclusions: [...McpParity::ROUTE_EXCLUSIONS, 'admin.*', 'notes.update', '/webhooks/*']))->violations(), 'check'))->toBe(['capability 2 (notes.ui) is uiOnly without an allowed category (credential, public-visitor, auth, webhook, platform, person-only): give it an MCP tool or record it as status "missing"']);
});

test('MCP route coverage fails closed when routes cannot be enumerated and keeps the missing-manifest finding alone', function () {
    file_put_contents($this->base.'/routes/web.php', "<?php\n\nRoute::post(\$uri, fn () => null);\n");
    expect(array_map(fn (array $finding): string => $finding['target'].':'.($finding['line'] ?? '-').' '.$finding['check'], (new McpParity($this->base))->violations()))
        ->toBe(['routes/web.php:3 mutating routes could not be enumerated: Route::post has a non-literal URI'])
        ->and(array_column((new McpParity($this->base, routeRoots: ['absent']))->violations(), 'check'))->toBe(['mutating routes could not be enumerated: no route files under the configured routeRoots']);
    file_put_contents($this->base.'/routes/web.php', '<?php Route::post(');
    expect(array_column((new McpParity($this->base))->violations(), 'check'))->toBe(['mutating routes could not be enumerated: the route file does not parse']);
    unlink($this->manifest);
    expect(array_column((new McpParity($this->base))->violations(), 'check'))->toBe(['capability inventory is missing or is a symlink']);
});

test('MCP route coverage reports a listed route that no route file defines', function () {
    file_put_contents($this->base.'/routes/web.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::post('/records', [Records::class, 'store'])->name('records.store');\n");
    $data = json_decode(file_get_contents($this->manifest));
    $data->capabilities[0]->routes = ['records.store', 'records.gone', 'DELETE /records/{record}'];
    $data->capabilities[] = (object) ['id' => 'old.ui', 'uiOnly' => 'auth', 'routes' => ['post records']];
    file_put_contents($this->manifest, json_encode($data));
    expect((new McpParity($this->base))->violations())->toBe([
        ['target' => 'docs/mcp-capabilities.json', 'check' => 'capability 1 lists route records.gone that no route file defines'],
        ['target' => 'docs/mcp-capabilities.json', 'check' => 'capability 1 lists route DELETE /records/{record} that no route file defines'],
    ]);
});

test('rule 55 accepts uiOnly only with an allowed category, counts status missing gaps, and still fails an undeclared route', function () {
    file_put_contents($this->base.'/routes/web.php', <<<'PHP'
        <?php

        use Illuminate\Support\Facades\Route;

        Route::post('/records', [Records::class, 'store'])->name('records.store');
        Route::post('/keys', [Keys::class, 'store'])->name('keys.store');
        Route::post('/book', [Booking::class, 'store'])->name('book.store');
        Route::delete('/sessions/{session}', [Sessions::class, 'destroy'])->name('sessions.destroy');
        Route::post('/hooks/provider', [Hooks::class, 'store'])->name('hooks.provider');
        Route::post('/exports', [Exports::class, 'store'])->name('exports.store');
        Route::post('/imports', [Imports::class, 'store'])->name('imports.store');
        Route::post('/admin/workspaces', [Workspaces::class, 'store'])->name('admin.workspaces.store');
        PHP);
    $data = json_decode(file_get_contents($this->manifest));
    $data->capabilities[0]->routes = ['records.store'];
    $data->capabilities[] = (object) ['id' => 'keys.ui', 'uiOnly' => 'credential', 'reason' => 'Pasting an API key', 'routes' => ['keys.store']];
    $data->capabilities[] = (object) ['id' => 'book.ui', 'uiOnly' => 'public-visitor', 'routes' => ['book.store']];
    $data->capabilities[] = (object) ['id' => 'sessions.ui', 'uiOnly' => 'auth', 'routes' => ['sessions.destroy']];
    $data->capabilities[] = (object) ['id' => 'hooks.ui', 'uiOnly' => 'webhook', 'routes' => ['hooks.provider']];
    $data->capabilities[] = (object) ['id' => 'workspaces.admin', 'uiOnly' => 'platform', 'routes' => ['admin.workspaces.store']];
    expect(McpParity::UI_ONLY_CATEGORIES)->toContain('person-only')->not->toContain('confirmation');
    $data->capabilities[] = (object) ['id' => 'exports.write', 'status' => 'missing', 'routes' => ['exports.store']];
    file_put_contents($this->manifest, json_encode($data));
    $run = fn (): array => (new McpParity($this->base))->violations();

    // Every allowed category passes; the recorded gap is a finding of its own, with the count in its hint; the route with no entry fails.
    expect($run())->toBe([
        ['target' => 'docs/mcp-capabilities.json', 'check' => 'capability exports.write has no MCP tool (status: missing)', 'hint' => 'rule 55: 1 write capability without a tool. Add the MCP tool, or keep the gap baselined (standards:allowlist --baseline --rule=55) until it ships.'],
        ['target' => 'routes/web.php', 'check' => 'mutating route POST /imports (imports.store) -> Imports@store has no MCP capability, uiOnly category or status missing declaration', 'line' => 11],
    ]);

    $data->capabilities[] = (object) ['id' => 'imports.write', 'status' => 'missing', 'routes' => ['imports.store']];
    file_put_contents($this->manifest, json_encode($data));
    expect(array_column($run(), 'check'))->toBe(['capability exports.write has no MCP tool (status: missing)', 'capability imports.write has no MCP tool (status: missing)'])
        ->and(array_unique(array_column($run(), 'hint')))->toBe(['rule 55: 2 write capabilities without a tool. Add the MCP tool, or keep the gap baselined (standards:allowlist --baseline --rule=55) until it ships.']);

    $allowed = 'is uiOnly without an allowed category (credential, public-visitor, auth, webhook, platform, person-only): give it an MCP tool or record it as status "missing"';
    foreach (['Bulk editing is easier in the UI', 'early-access', 'later', 'Credential', ' ', true] as $reason) {
        $data->capabilities[1]->uiOnly = $reason;
        file_put_contents($this->manifest, json_encode($data));
        expect(array_column($run(), 'check'))->toContain('capability 2 (keys.ui) '.$allowed);
    }
    $data->capabilities[1]->uiOnly = 'credential';
    $data->capabilities[6]->status = 'later';
    $data->capabilities[2]->reason = ' ';
    file_put_contents($this->manifest, json_encode($data));
    expect(array_column($run(), 'check'))->toBe([
        'capability 3 (book.ui) has a blank reason',
        'capability 7 (exports.write) may only carry status "missing", and not together with uiOnly',
        'capability imports.write has no MCP tool (status: missing)',
    ]);
});

test('rule 55 checks a tool capability\'s operation and ability statically, and counts the capabilities without them as advisory', function () {
    $this->files->ensureDirectoryExists($this->base.'/app/Operations');
    $this->files->ensureDirectoryExists($this->base.'/app/Mcp/Tools');
    $this->files->ensureDirectoryExists($this->base.'/app/Http/Controllers');
    $composer = json_decode(file_get_contents($this->base.'/composer.json'));
    $composer->autoload = (object) ['psr-4' => (object) ['App\\' => 'app/']];
    file_put_contents($this->base.'/composer.json', json_encode($composer));
    file_put_contents($this->base.'/app/Operations/SaveRecord.php', "<?php\n\nnamespace App\\Operations;\n\nfinal class SaveRecord {}\n");
    $tool = "<?php\n\nnamespace App\\Mcp\\Tools;\n\nuse App\\Operations\\SaveRecord;\n\nfinal class SaveRecordTool\n{\n    public const ABILITY = 'records.update';\n\n    public function handle(SaveRecord \$save): void {}\n}\n";
    file_put_contents($this->base.'/app/Mcp/Tools/SaveRecordTool.php', $tool);
    $controller = "<?php\n\nnamespace App\\Http\\Controllers;\n\nuse App\\Operations\\SaveRecord;\n\nfinal class RecordController\n{\n    public function store(): void { app(SaveRecord::class); }\n\n    public function update(): void {}\n}\n";
    file_put_contents($this->base.'/app/Http/Controllers/RecordController.php', $controller);
    file_put_contents($this->base.'/routes/web.php', "<?php\n\nuse App\\Http\\Controllers\\RecordController;\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::post('/records', [RecordController::class, 'store'])->name('records.store');\nRoute::put('/records/{record}', [RecordController::class, 'update'])->name('records.update');\n");
    $data = json_decode(file_get_contents($this->manifest));
    $data->capabilities[0]->mcp->kind = 'tool';
    $data->capabilities[0]->mcp->entrypoint = (object) ['path' => 'app/Mcp/Tools/SaveRecordTool.php', 'symbol' => 'SaveRecordTool'];
    $data->capabilities[0]->routes = ['records.store'];
    $data->capabilities[] = (object) ['id' => 'records.update', 'status' => 'missing', 'routes' => ['records.update']];
    $write = function () use ($data): void {
        file_put_contents($this->manifest, json_encode($data));
    };
    $run = fn (): array => array_map(fn (array $finding): string => (($finding['advisory'] ?? false) ? 'advisory ' : '').$finding['target'].' '.$finding['check'], (new McpParity($this->base))->violations());
    $write();

    // Neither field yet: one advisory finding, never a failure, with the counts in its hint.
    $advisory = array_values(array_filter((new McpParity($this->base))->violations(), fn (array $finding): bool => $finding['advisory'] ?? false));
    expect($run())->toBe(['docs/mcp-capabilities.json capability records.update has no MCP tool (status: missing)', 'advisory docs/mcp-capabilities.json capability record.read names no operation or ability'])
        ->and($advisory[0]['hint'])->toStartWith('rule 55: 1 of 1 tool capabilities name no operation, 1 no ability.');

    // Under Pest the advisory never skips the rule: the failing gap still fails, and with it gone the advisory alone passes.
    $conformance = fn (): Conformance => new Conformance(new Configuration(...[...get_object_vars(fixtureConfiguration('Good')), 'base' => $this->base]));
    expect(fn () => $conformance()->assert('55'))->toThrow(AssertionFailedError::class, 'capability records.update has no MCP tool (status: missing)');
    $data->capabilities[1] = (object) ['id' => 'records.update', 'uiOnly' => 'auth', 'routes' => ['records.update']];
    $write();
    $conformance()->assert('55');
    $data->capabilities[1] = (object) ['id' => 'records.update', 'status' => 'missing', 'routes' => ['records.update']];
    $write();

    // Both named and both referenced: only the recorded gap remains.
    $data->capabilities[0]->operation = 'App\\Operations\\SaveRecord';
    $data->capabilities[0]->ability = 'records.update';
    $write();
    expect($run())->toBe(['docs/mcp-capabilities.json capability records.update has no MCP tool (status: missing)']);
    // A symbol naming the method ("Class::method", as TalkingFeed's manifest does) finds the same class.
    $data->capabilities[0]->mcp->entrypoint->symbol = 'SaveRecordTool::handle';
    $write();
    expect($run())->toBe(['docs/mcp-capabilities.json capability records.update has no MCP tool (status: missing)']);
    $data->capabilities[0]->mcp->entrypoint->symbol = 'SaveRecordTool';

    // A tool that reaches its operation only through a trait it uses (a trait of a trait here) references it; one that doesn't still fails.
    $this->files->ensureDirectoryExists($this->base.'/app/Mcp/Concerns');
    file_put_contents($this->base.'/app/Mcp/Concerns/SavesRecords.php', "<?php\n\nnamespace App\\Mcp\\Concerns;\n\ntrait SavesRecords\n{\n    use SavesInner;\n}\n");
    file_put_contents($this->base.'/app/Mcp/Concerns/SavesInner.php', "<?php\n\nnamespace App\\Mcp\\Concerns;\n\nuse App\\Operations\\SaveRecord;\n\ntrait SavesInner\n{\n    public function save(): void { app(SaveRecord::class); }\n}\n");
    $viaTrait = "<?php\n\nnamespace App\\Mcp\\Tools;\n\nuse App\\Mcp\\Concerns\\SavesRecords;\n\nfinal class SaveRecordTool\n{\n    use SavesRecords;\n\n    public const ABILITY = 'records.update';\n}\n";
    file_put_contents($this->base.'/app/Mcp/Tools/SaveRecordTool.php', $viaTrait);
    expect($run())->toBe(['docs/mcp-capabilities.json capability records.update has no MCP tool (status: missing)']);
    file_put_contents($this->base.'/app/Mcp/Concerns/SavesInner.php', "<?php\n\nnamespace App\\Mcp\\Concerns;\n\ntrait SavesInner\n{\n}\n");
    expect($run())->toContain('app/Mcp/Tools/SaveRecordTool.php capability record.read\'s tool does not reference its operation App\\Operations\\SaveRecord');
    file_put_contents($this->base.'/app/Mcp/Tools/SaveRecordTool.php', $tool);

    // The #[Capability] attribute declares the ability as well as the ABILITY constant does.
    file_put_contents($this->base.'/app/Mcp/Tools/SaveRecordTool.php', str_replace(["public const ABILITY = 'records.update';", 'final class'], ['', "#[\\Tey\\Kit\\Features\\Mcp\\Capability('records', scope: 'records.update')]\nfinal class"], $tool));
    expect($run())->toBe(['docs/mcp-capabilities.json capability records.update has no MCP tool (status: missing)']);

    // A wrong ability, a tool and a controller method that skip the operation, and an operation with no source file each fail.
    file_put_contents($this->base.'/app/Mcp/Tools/SaveRecordTool.php', str_replace(['SaveRecord $save', 'records.update'], ['object $save', 'records.view'], $tool));
    $data->capabilities[0]->routes = ['records.store', 'records.update'];
    $data->capabilities[1]->routes = ['records.store'];
    $write();
    expect($run())->toBe([
        'docs/mcp-capabilities.json capability records.update has no MCP tool (status: missing)',
        'app/Mcp/Tools/SaveRecordTool.php capability record.read\'s tool does not reference its operation App\\Operations\\SaveRecord',
        'routes/web.php capability record.read: route PUT /records/{record} -> App\\Http\\Controllers\\RecordController@update does not reference its operation App\\Operations\\SaveRecord',
        'app/Mcp/Tools/SaveRecordTool.php capability record.read\'s tool does not declare its ability records.update as ABILITY or in #[Capability]',
    ]);
    $data->capabilities[0]->operation = 'App\\Operations\\Gone';
    $write();
    expect($run())->toContain('docs/mcp-capabilities.json capability record.read names an operation with no source file under the app\'s PSR-4 autoload');
});

test('rule 55 passes an app with no MCP server and no mutating routes, and still fails one with a write or laravel/mcp', function () {
    $base = sys_get_temp_dir().'/standards-static-'.bin2hex(random_bytes(6));
    mkdir($base.'/routes', 0777, true);
    file_put_contents($base.'/composer.json', json_encode(['require' => ['laravel/framework' => '^13.0']]));
    file_put_contents($base.'/routes/web.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::get('/', fn () => view('home'));\nRoute::view('/about', 'about');\n");
    $checks = fn (): array => array_column((new McpParity($base))->violations(), 'check');

    try {
        expect($checks())->toBe([]);

        file_put_contents($base.'/routes/web.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::get('/', fn () => view('home'));\nRoute::post('/contact', fn () => back());\n");
        expect($checks())->toContain('capability inventory is missing or is a symlink');

        file_put_contents($base.'/routes/web.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Route;\n\nRoute::get('/', fn () => view('home'));\n");
        file_put_contents($base.'/composer.json', json_encode(['require' => ['laravel/mcp' => '^1.0']]));
        expect($checks())->toContain('capability inventory is missing or is a symlink');

        // laravel/boost in require-dev is the only route to laravel/mcp: dev tooling, not an MCP server.
        file_put_contents($base.'/composer.json', json_encode(['require' => ['laravel/framework' => '^13.0'], 'require-dev' => ['laravel/boost' => '^2.0']]));
        file_put_contents($base.'/composer.lock', json_encode(['packages' => [['name' => 'laravel/framework']], 'packages-dev' => [['name' => 'laravel/boost', 'require' => ['laravel/mcp' => '^1.0']], ['name' => 'laravel/mcp']]]));
        expect($checks())->toBe([]);

        // A production package that depends on laravel/mcp counts.
        file_put_contents($base.'/composer.lock', json_encode(['packages' => [['name' => 'acme/agent', 'require' => ['laravel/mcp' => '^1.0']], ['name' => 'laravel/mcp']], 'packages-dev' => []]));
        expect($checks())->toContain('capability inventory is missing or is a symlink');
    } finally {
        (new Illuminate\Filesystem\Filesystem)->deleteDirectory($base);
    }
});
