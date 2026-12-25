<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;
use Tey\Standards\Enforcement\CheckReport;
use Tey\Standards\Enforcement\Installer;
use Tey\Standards\Enforcement\Maker;
use Tey\Standards\Enforcement\PatternCommand;
use Tey\Standards\Patterns\Branch;
use Tey\Standards\Patterns\Compiler;
use Tey\Standards\Patterns\KitExports;
use Tey\Standards\Patterns\Leaf;
use Tey\Standards\Patterns\Lookup;
use Tey\Standards\Patterns\TreeCatalog;

function patternSources(): string
{
    return dirname(__DIR__).'/resources/patterns';
}

/** Copies the YAML sources to a temporary directory and lets the callback change one branch. */
function mutatedPatterns(string $branch, callable $change): string
{
    $directory = sys_get_temp_dir().'/standards-patterns-'.bin2hex(random_bytes(6));
    mkdir($directory);

    foreach (glob(patternSources().'/*.{yaml,json}', GLOB_BRACE) as $file) {
        copy($file, $directory.'/'.basename($file));
    }

    mkdir($directory.'/features');

    foreach (glob(patternSources().'/features/*.yaml') as $file) {
        copy($file, $directory.'/features/'.basename($file));
    }

    $source = Yaml::parseFile($directory.'/'.$branch.'.yaml');
    file_put_contents($directory.'/'.$branch.'.yaml', Yaml::dump($change($source), 10));

    return $directory;
}

/** @param array{nodes: list<array<string, mixed>>} $source */
function nodeAt(array $source, string $id): int
{
    return (int) array_search($id, array_column($source['nodes'], 'id'), true);
}

/**
 * Stands in for tey/mod's make:* generators in the fixture app: writes what
 * Laravel's stock stubs would, so the delegated path is exercised offline.
 *
 * @param  list<array{0: string, 1: array<string, mixed>}>  $calls
 */
function fakeModGenerator(string $base, array &$calls): Closure
{
    return function (string $command, array $arguments) use ($base, &$calls): int {
        $calls[] = [$command, $arguments];
        $name = $arguments['name'];
        [$path, $body] = match ($command) {
            'make:policy' => ["app/Policies/{$name}.php", "namespace App\\Policies;\n\nfinal class {$name}\n{\n}\n"],
            'make:notification' => ["app/Notifications/{$name}.php", "namespace App\\Notifications;\n\nuse Illuminate\\Notifications\\Messages\\MailMessage;\nuse Illuminate\\Notifications\\Notification;\n\nfinal class {$name} extends Notification\n{\n    public function toMail(object \$notifiable): MailMessage\n    {\n        return (new MailMessage)->line('Hello.');\n    }\n}\n"],
            default => ["app/Support/{$name}.php", "namespace App\\Support;\n\nfinal class {$name}\n{\n}\n"],
        };
        @mkdir(dirname($base.'/'.$path), 0777, true);
        file_put_contents($base.'/'.$path, "<?php\n\n".$body);

        return 0;
    };
}

/** A temporary copy of the fixture app whose classes autoload. */
/** A trait an app's tests/Pest.php applies with uses() or pest()->use(): it boots nothing, so it never stands in for the TestCase. */
trait RecordsStories {}

/**
 * A report's violations without the rule 55 gaps standards:make records for the writes it generates (`status: "missing"` until the tool ships):
 * a scaffold leaves exactly those, and every other finding still counts.
 */
function withoutGeneratedGaps(array $violations): array
{
    return array_values(array_filter($violations, fn (array $violation): bool => ! ($violation['rule'] === '55' && preg_match('/^capability generated\.[a-z0-9.-]+ has no MCP tool \(status: missing\)$/D', $violation['check']) === 1)));
}

function fixtureApp(): string
{
    $base = sys_get_temp_dir().'/standards-app-'.bin2hex(random_bytes(6));
    (new Filesystem)->copyDirectory(dirname(__DIR__).'/fixtures/App', $base);
    // The app's own vendor/autoload.php, as the gate's load probe expects: the package's
    // autoloader (with the real tey/kit), the framework doubles and the app's PSR-4 root.
    mkdir($base.'/vendor');
    file_put_contents($base.'/vendor/autoload.php', '<?php require '.var_export(dirname(__DIR__).'/vendor/autoload.php', true).'; require __DIR__.\'/../tests/Support/framework.php\'; spl_autoload_register(function (string $class): void { $file = dirname(__DIR__).\'/app/\'.str_replace(\'\\\\\', \'/\', substr($class, 4)).\'.php\'; if (str_starts_with($class, \'App\\\\\') && is_file($file)) { require $file; } });');
    require_once $base.'/tests/Support/framework.php';
    spl_autoload_register(function (string $class) use ($base): void {
        $file = $base.'/app/'.str_replace('\\', '/', substr($class, 4)).'.php';

        if (str_starts_with($class, 'App\\') && is_file($file)) {
            require_once $file;
        }
    });

    return $base;
}

test('the shipped catalog.json is the compiled YAML', function () {
    $compiled = json_encode(Compiler::compile(patternSources()), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";

    expect(file_get_contents(patternSources().'/catalog.json'))->toBe($compiled, 'Run php bin/standards patterns:compile.');
});

test('catalog prose carries no attributions or decision dates', function () {
    // Leaf text is generated into every app's skills; who decided a rule and when belongs in git history.
    $found = [];
    foreach ([...glob(patternSources().'/*.yaml'), ...glob(patternSources().'/features/*.yaml')] as $file) {
        foreach (file($file) as $number => $line) {
            if (preg_match('/\((Jasper|Owner)\b|\b20\d\d-\d\d-\d\d\b|\b(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec) \d{1,2}\b/', $line) === 1) {
                $found[] = basename($file).':'.($number + 1);
            }
        }
    }

    expect($found)->toBe([]);
});

test('the tree starts at "What are you building?" with the eight branches', function () {
    $root = TreeCatalog::shipped()->root();

    expect($root->question)->toBe('What are you building?')
        ->and(array_column($root->options, 'next'))->toBe([...Compiler::BRANCHES, 'byo'])
        ->and($root->options[array_key_last($root->options)]['answer'])->toBe('None of these');
});

test('every next resolves, branches below the root have 2–5 options and every node is reachable exactly once', function () {
    $catalog = TreeCatalog::shipped();
    $reached = [];
    $walk = function (string $id) use (&$walk, &$reached, $catalog): void {
        expect($reached)->not->toHaveKey($id);
        $reached[$id] = true;
        $node = $catalog->node($id);
        expect($node)->not->toBeNull();

        // The root lists the eight agreed top-level branches; the 2–5 rule applies below it.
        if ($node instanceof Branch && $id !== 'root') {
            expect(count($node->options))->toBeGreaterThanOrEqual(2)->toBeLessThanOrEqual(5);

        }

        if ($node instanceof Branch) {
            foreach ($node->options as $option) {
                $walk($option['next']);
            }
        }
    };
    $walk('root');
    $json = json_decode(file_get_contents(patternSources().'/catalog.json'), true);

    expect(array_keys($reached))->toEqualCanonicalizing(array_keys($json['nodes']));
});

test('every branch has leaves, and ui-page, mcp and settings are populated with ready ones', function () {
    $catalog = TreeCatalog::shipped();

    foreach (Compiler::BRANCHES as $branch) {
        $leaves = array_filter($catalog->leaves(), fn (Leaf $leaf): bool => str_starts_with($leaf->id, $branch.'.'));
        $ready = array_filter($leaves, fn (Leaf $leaf): bool => $leaf->status === 'ready');

        expect($leaves)->not->toBeEmpty();
        if (in_array($branch, ['ui-page', 'mcp', 'settings'], true)) {
            expect(count($ready))->toBeGreaterThanOrEqual(2);
        }
    }
});

test('the compiler rejects an unresolved next', function () {
    $directory = mutatedPatterns('mcp', function (array $source): array {
        $source['nodes'][nodeAt($source, 'mcp.tool')]['options'][0]['next'] = 'mcp.missing';

        return $source;
    });

    expect(fn () => Compiler::compile($directory))->toThrow(InvalidArgumentException::class, 'points to missing node mcp.missing');
});

test('the compiler rejects an orphan', function () {
    $directory = mutatedPatterns('mcp', function (array $source): array {
        $source['nodes'][] = ['id' => 'mcp.orphan', 'recipe' => 'x', 'summary' => 'x', 'kit' => [], 'checks' => [], 'paths' => [], 'keywords' => [], 'status' => 'gap'];

        return $source;
    });

    expect(fn () => Compiler::compile($directory))->toThrow(InvalidArgumentException::class, 'Orphaned pattern nodes: mcp.orphan');
});

test('the compiler rejects a cycle', function () {
    $directory = mutatedPatterns('ui-page', function (array $source): array {
        $source['nodes'][nodeAt($source, 'ui-page.list')]['options'][0]['next'] = 'ui-page';

        return $source;
    });

    expect(fn () => Compiler::compile($directory))->toThrow(InvalidArgumentException::class, 'cycle through ui-page');
});

test('the compiler rejects a ready leaf without make, an unknown generator and an unknown check', function (string $field, mixed $value, string $message) {
    $directory = mutatedPatterns('settings', function (array $source) use ($field, $value): array {
        $at = nodeAt($source, 'settings.form');

        if ($value === null) {
            // A ready leaf with no command at all: settings.form also carries the Bakery's recipe_make.
            unset($source['nodes'][$at][$field], $source['nodes'][$at]['recipe_make']);
        } else {
            $source['nodes'][$at][$field] = $value;
        }

        return $source;
    });

    expect(fn () => Compiler::compile($directory))->toThrow(InvalidArgumentException::class, $message);
})->with([
    'missing make' => ['make', null, 'Ready leaf settings.form needs a make or recipe_make command'],
    'unknown unit' => ['make', 'standards:make widget --flavor=form', 'known unit and flavor'],
    'unknown check' => ['checks', ['nope'], 'unknown check [nope]'],
    'bad status' => ['status', 'done', 'status must be ready, draft, gap or byo'],
]);

test('answers walk from the root question to a leaf with its make command, contract 1', function () {
    $lookup = new Lookup(TreeCatalog::shipped());

    expect($lookup->find(['answers' => []]))->toMatchArray(['contract' => 1, 'type' => 'question', 'id' => 'root', 'question' => 'What are you building?', 'path' => []]);
    expect($lookup->find(['answers' => ['4', '2']]))->toMatchArray(['type' => 'question', 'id' => 'settings.section']);
    expect($lookup->find(['answers' => ['4', '2', 'settings.person', 'On/off preferences']]))
        ->toMatchArray(['contract' => 1, 'type' => 'leaf', 'id' => 'settings.toggles', 'make' => 'standards:make settings-section --flavor=toggles', 'demand' => null, 'conventions' => null])
        ->and($lookup->find(['answers' => ['4', '2', '1', '2']])['path'])->toBe(['A settings screen', 'A per-tenant or per-person setting', "The signed-in person's own", 'On/off preferences']);
    expect($lookup->find(['answers' => ['4', 'nonsense']]))->toMatchArray(['contract' => 1, 'type' => 'error']);
    expect($lookup->recipe('nope'))->toMatchArray(['contract' => 1, 'type' => 'error']);
});

test('an intent matches a feature plan first, then unit leaves; a path matches unit leaves', function () {
    $lookup = new Lookup(TreeCatalog::shipped());

    $plan = $lookup->find(['intent' => 'manage records for invoices with bulk actions']);
    expect($plan)->toMatchArray(['contract' => 1, 'type' => 'plan'])
        ->and($plan['feature']['id'])->toBe('manage-records')
        ->and(array_column($plan['units'], 'role'))->toContain('list', 'write', 'bulk actions')
        ->and(array_column($plan['questions'], 'id'))->toBe(['bulk', 'mcp', 'notify']);

    $unit = $lookup->find(['intent' => 'a dropzone upload']);
    expect($unit['type'] === 'leaf' ? [$unit['id']] : array_column($unit['candidates'], 'id'))->toContain('ui-page.upload');
    expect($lookup->find(['intent' => 'ui-page.upload']))->toMatchArray(['type' => 'leaf', 'id' => 'ui-page.upload']);

    $byPath = $lookup->find(['path' => 'resources/js/pages/settings/Alerts/Page.vue']);
    expect($byPath['type'])->toBe('question')
        ->and(array_column($byPath['candidates'], 'id'))->toBe(['settings.form', 'settings.toggles', 'settings.workspace'])
        ->and($byPath['id'])->toBe('settings.person');

    expect($lookup->find(['intent' => 'quantum flux capacitor'])['id'])->toBe('root');
});

test('every feature plan lists its units with recipes, and units without one carry their nearest recipes', function () {
    $lookup = new Lookup(TreeCatalog::shipped());
    $features = TreeCatalog::shipped()->features();

    expect(count($features))->toBeGreaterThanOrEqual(5)->toBeLessThanOrEqual(8);

    foreach ($features as $feature) {
        $plan = $lookup->plan($feature);
        expect($plan['units'])->not->toBeEmpty();

        foreach ($plan['units'] as $unit) {
            expect($unit)->toHaveKeys(['leaf', 'recipe', 'make', 'role']);

            if (in_array($unit['status'], ['gap', 'byo'], true)) {
                expect($unit['siblings'])->not->toBeEmpty()->and($unit['message'])->not->toBeNull();
            }
        }
    }

    expect($lookup->find(['intent' => 'document-send'])['feature']['id'])->toBe('document-send');
});

test('the feature validator rejects unknown units and conditions', function (string $file, Closure $change, string $message) {
    $directory = mutatedPatterns('mcp', fn (array $source): array => $source);
    $feature = Yaml::parseFile($directory.'/features/'.$file);
    file_put_contents($directory.'/features/'.$file, Yaml::dump($change($feature), 10));

    expect(fn () => Compiler::compile($directory))->toThrow(InvalidArgumentException::class, $message);
})->with([
    'branch, not a leaf' => ['manage-records.yaml', fn (array $f): array => [...$f, 'composition' => [['unit_leaf_id' => 'ui-page.list', 'role' => 'list']]], 'not a unit leaf'],
    'unknown leaf' => ['manage-records.yaml', fn (array $f): array => [...$f, 'composition' => [['unit_leaf_id' => 'ui-page.nope', 'role' => 'list']]], 'not a unit leaf'],
    'unknown condition' => ['manage-records.yaml', fn (array $f): array => [...$f, 'composition' => [['unit_leaf_id' => 'ui-page.index', 'role' => 'list', 'when' => 'colour=red']]], 'must name one of its questions'],
    'empty composition' => ['manage-records.yaml', fn (array $f): array => [...$f, 'composition' => []], 'non-empty composition'],
]);

test('every branch reaches a build-your-own exit, and byo leaves return siblings, conventions, a note and a demand record', function () {
    $directory = mutatedPatterns('mcp', function (array $source): array {
        $at = nodeAt($source, 'mcp.tool');
        $source['nodes'][$at]['options'] = array_values(array_filter($source['nodes'][$at]['options'], fn (array $o): bool => $o['next'] !== 'mcp.tool.byo'));
        $source['nodes'] = array_values(array_filter($source['nodes'], fn (array $n): bool => $n['id'] !== 'mcp.tool.byo'));

        return $source;
    });
    expect(fn () => Compiler::compile($directory))->toThrow(InvalidArgumentException::class, 'Branch mcp.tool has no reachable build-your-own');

    $lookup = new Lookup(TreeCatalog::shipped(), now: new DateTimeImmutable('2026-10-27T12:00:00Z'));
    $byo = $lookup->find(['answers' => ['3', '1', 'None of these']]);

    expect($byo)->toMatchArray(['type' => 'leaf', 'id' => 'mcp.tool.byo', 'status' => 'byo'])
        ->and($byo['siblings'])->toContain('mcp.read')
        ->and($byo['conventions']['rules'])->toContain('55', 'actions')
        ->and($byo['message'])->toStartWith('No recipe fits. Proceed')
        ->and($byo['demand'])->toBe([
            'answers' => ['A tool an AI assistant calls over MCP', 'A tool over an app operation', 'None of these'],
            'criteria' => ['assistant', 'mcp', 'operation', 'tool'],
            'unit_type' => 'mcp',
            'ts' => '2026-10-27T12:00:00Z',
        ]);

    expect($lookup->find(['answers' => ['None of these']]))->toMatchArray(['id' => 'byo', 'status' => 'byo']);
});

test('gap leaves name the nearest sibling', function () {
    $lookup = new Lookup(TreeCatalog::shipped());
    $gaps = $lookup->gaps();

    expect(array_column($gaps, 'id'))->toContain('mcp.queued', 'settings.house');

    foreach ($gaps as $gap) {
        expect($gap['message'])->toMatch('/^No recipe yet\. Build to the nearest sibling [a-z.-]+ and flag it\.$/');
    }

    expect($lookup->recipe('mcp.queued')['message'])->toBe('No recipe yet. Build to the nearest sibling mcp.read and flag it.')
        ->and($lookup->recipe('mcp.queued')['demand']['unit_type'])->toBe('mcp');
});

test('every ready leaf\'s make command emits code that passes standards:check in a fixture app', function (string $id) {
    $catalog = TreeCatalog::shipped();
    $leaf = $catalog->node($id);
    assert($leaf instanceof Leaf);
    preg_match('/^standards:make ([a-z-]+) --flavor=([a-z-]+)$/', (string) $leaf->make, $make);
    $base = fixtureApp();

    try {
        $calls = [];
        $files = (new Maker($base, $catalog, generators: array_values(Maker::DELEGATED), run: fakeModGenerator($base, $calls)))
            ->make($make[1], 'Ledger'.ucfirst(str_replace(['.', '-'], '', $id)), $make[2]);
        expect(array_column($calls, 0))->toBe(Maker::delegates($make[1], $make[2]) ? [Maker::DELEGATED[$make[1]]] : []);
        $report = CheckReport::build($base, 'tests/Arch/configuration.php', null, 'full', new DateTimeImmutable('2026-10-27'), $catalog);

        expect($files)->not->toBeEmpty()
            ->and(withoutGeneratedGaps($report['violations']))->toBe([])
            ->and($report['exit_code'])->toBe(withoutGeneratedGaps($report['violations']) === $report['violations'] ? 0 : 1);

        // composer.json is only ever an added autoload mapping (Database\\Factories), and JSON holds no stamp; the capability manifest only ever gains
        // a placeholder declaring the routes the unit wrote: uiOnly webhook for a webhook, else a status missing gap.
        if (in_array('docs/mcp-capabilities.json', $files, true)) {
            $placeholder = collect(json_decode(file_get_contents($base.'/docs/mcp-capabilities.json'))->capabilities)->first(fn (object $capability): bool => str_starts_with($capability->id, 'generated.'));
            expect($placeholder->id)->toStartWith('generated.'.$make[1].'.')->and($placeholder->routes)->not->toBeEmpty()
                ->and((array) $placeholder)->toHaveKey(...($make[1] === 'webhook' ? ['uiOnly', 'webhook'] : ['status', 'missing']));
        }
        foreach (array_diff($files, ['composer.json', 'docs/mcp-capabilities.json']) as $file) {
            expect(file_get_contents($base.'/'.$file))->toContain('standards-pattern: ');
        }
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
})->with(fn (): array => array_values(array_map(fn (Leaf $leaf): string => $leaf->id, array_filter(TreeCatalog::shipped()->leaves(), fn (Leaf $leaf): bool => $leaf->status === 'ready' && $leaf->make !== null))));

test('the fixture app alone passes, and a hand-rolled violation fails the same check', function () {
    $base = fixtureApp();

    try {
        expect(withoutGeneratedGaps(CheckReport::build($base, 'tests/Arch/configuration.php', null, 'full', new DateTimeImmutable('2026-10-27'), TreeCatalog::shipped())['violations']))->toBe([]);

        file_put_contents($base.'/resources/js/pages/Broken.vue', "<script setup>\nimport x from 'left-pad';\n</script>\n");
        $report = CheckReport::build($base, 'tests/Arch/configuration.php', null, 'full', new DateTimeImmutable('2026-10-27'), TreeCatalog::shipped());

        expect(array_column($report['violations'], 'rule'))->toContain('js-imports')
            ->and($report['exit_code'])->toBe(1);
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

test('make refuses to overwrite and rejects unknown units', function () {
    $base = fixtureApp();

    try {
        $maker = new Maker($base, TreeCatalog::shipped());
        $maker->make('action', 'Archive', 'plain');

        expect(fn () => $maker->make('action', 'Archive', 'plain'))->toThrow(InvalidArgumentException::class, 'never overwrites')
            ->and(fn () => $maker->make('widget', 'Archive', 'plain'))->toThrow(InvalidArgumentException::class, 'Unknown unit');
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

test('recipe_make is optional, validated, and preferred only when the recipe package is installed', function () {
    $catalog = TreeCatalog::shipped();
    $leaf = $catalog->node('mcp.write');

    expect($leaf)->toBeInstanceOf(Leaf::class)
        ->and($leaf->recipe)->toBe('mcp-parity')
        ->and($leaf->make)->toBe('standards:make capability-tool --flavor=write')
        ->and($leaf->recipeMake)->toBe('mod:bakery/mcp-parity {Name}');

    expect((new Lookup($catalog))->recipe('mcp.write'))
        ->toMatchArray(['preferred_make' => 'standards:make capability-tool --flavor=write <Name>', 'preferred_make_source' => 'tey/standards']);
    expect((new Lookup($catalog, recipes: true))->recipe('mcp.write'))
        ->toMatchArray(['preferred_make' => 'mod:bakery/mcp-parity <Name>', 'preferred_make_source' => 'butter/bakery']);
    expect((new Lookup($catalog, recipes: true))->recipe('mcp.read')['preferred_make_source'])->toBe('tey/standards');
    expect($catalog->node('data-actions.document'))->toMatchObject(['recipe' => 'pdf-reports', 'recipeMake' => 'mod:bakery/pdf-reports {Name}', 'status' => 'ready']);

    $directory = mutatedPatterns('settings', function (array $source): array {
        $source['nodes'][nodeAt($source, 'settings.form')]['recipe_make'] = 'butter mcp-parity';

        return $source;
    });
    expect(fn () => Compiler::compile($directory))->toThrow(InvalidArgumentException::class, 'recipe_make must look like');

    $directory = mutatedPatterns('settings', function (array $source): array {
        $source['nodes'][nodeAt($source, 'settings.workspace')]['recipe_make'] = 'mod:bakery/workspace-settings {Name}';

        return $source;
    });
    expect(Compiler::compile($directory)['nodes']['settings.workspace']['recipe_make'])->toBe('mod:bakery/workspace-settings {Name}');
});

test('gap leaves carry count-only evidence and --gaps sorts them by apps × count', function () {
    $gaps = (new Lookup(TreeCatalog::shipped()))->gaps();
    $weights = array_map(fn (array $gap): int => TreeCatalog::shipped()->node($gap['id'])->weight(), $gaps);
    $gaps = array_map(fn (array $gap, int $weight): array => [...$gap, 'weight' => $weight], $gaps, $weights);
    $sorted = $weights;
    rsort($sorted);

    expect($weights)->toBe($sorted)
        ->and(array_column($gaps, 'id'))->not->toContain('ui-page.crud-resource', 'ui-page.data-table')
        ->and($gaps[0]['weight'])->toBe(max($weights))
        ->and(end($gaps)['weight'])->toBe(0);
    expect(TreeCatalog::shipped()->node('ui-page.crud-resource')->weight())->toBe(7 * 15 + 33 * 312);

    $imports = array_values(array_filter($gaps, fn (array $gap): bool => ($gap['evidence']['apps'] ?? 1) === 0));
    expect($imports[0]['id'])->toBe('data-actions.file-import');

    foreach (TreeCatalog::shipped()->leaves() as $leaf) {
        if ($leaf->evidence !== null) {
            expect(array_slice(array_keys($leaf->evidence), 0, 3))->toBe(['apps', 'count', 'prs'])
                ->and(array_filter($leaf->evidence, 'is_int'))->toBe($leaf->evidence);
        }
    }

    $directory = mutatedPatterns('settings', function (array $source): array {
        $source['nodes'][nodeAt($source, 'settings.house')]['evidence'] = ['apps' => ['a client app'], 'count' => 1, 'prs' => 1];

        return $source;
    });
    expect(fn () => Compiler::compile($directory))->toThrow(InvalidArgumentException::class, 'all non-negative counts');
});

test('public pattern sources name no client apps and cite no change references', function () {
    foreach ([...glob(patternSources().'/*.yaml'), patternSources().'/catalog.json'] as $file) {
        expect(file_get_contents($file))->not->toMatch('/#\d{1,5}\b|cookbook/i');
    }
});

test('components name only what the kit exports, and recipe() returns them', function () {
    $exports = json_decode(file_get_contents(patternSources().'/kit-exports.json'), true)['components'];
    $recipe = (new Lookup(TreeCatalog::shipped()))->recipe('ui-page.index');

    expect(array_column($recipe['components'], 'kit_component'))->toContain('DataTable', 'IndexToolbar', 'RowActions')
        ->and(array_keys($recipe['components'][0]))->toBe(['name', 'kit_component', 'use', 'props_hint']);

    // The stubs import the kit's components from the host's alias (`{{ kit_ui }}`: `@kit/ui` where the host has it, else `@/components/Kit`).
    foreach ([...glob(dirname(__DIR__).'/resources/stubs/*.vue.stub'), ...glob(dirname(__DIR__).'/resources/stubs/*/*.vue.stub')] as $stub) {
        expect(file_get_contents($stub))->not->toContain("from '@kit/ui'");
        preg_match_all("/import \{([^}]*)\} from '\{\{ kit_ui \}\}'/", file_get_contents($stub), $imports);

        // Components only: the snapshot lists PascalCase exports, so a composable (useWorkbench) is not checked here.
        foreach (array_filter(array_map('trim', explode(',', implode(',', $imports[1]))), fn (string $name): bool => preg_match('/^[A-Z]/', $name) === 1) as $name) {
            expect($exports)->toContain($name);
        }
    }

    $directory = mutatedPatterns('ui-page', function (array $source): array {
        $source['nodes'][nodeAt($source, 'ui-page.index')]['components'][] = ['name' => 'board', 'kit_component' => 'KanbanBoard', 'use' => 'x', 'props_hint' => 'x'];

        return $source;
    });
    expect(fn () => Compiler::compile($directory))->toThrow(InvalidArgumentException::class, 'component [KanbanBoard] is not exported by the kit');
});

test('mod-generated units delegate to tey/mod and get stamped; stub units never delegate; no mod means a clear error', function () {
    $base = fixtureApp();

    try {
        $calls = [];
        $maker = new Maker($base, TreeCatalog::shipped(), generators: ['make:policy', 'make:notification'], run: fakeModGenerator($base, $calls));

        expect($maker->make('policy', 'InvoicePolicy', 'plain'))->toBe(['app/Policies/InvoicePolicy.php'])
            ->and(file_get_contents($base.'/app/Policies/InvoicePolicy.php'))->toStartWith("<?php\n\n// standards-pattern: access-tenancy.capability\n");
        expect($calls)->toBe([['make:policy', ['name' => 'InvoicePolicy', '--no-interaction' => true]]]);

        $maker->make('action', 'ArchiveInvoice', 'plain');
        expect($calls)->toHaveCount(1);

        expect(fn () => (new Maker($base, TreeCatalog::shipped()))->make('policy', 'OtherPolicy', 'plain'))
            ->toThrow(InvalidArgumentException::class, "delegates to tey/mod's make:policy");
        expect(fn () => (new Maker($base, TreeCatalog::shipped(), generators: ['make:job'], run: fn (): int => 0))->make('job', 'Quiet', 'plain'))
            ->toThrow(InvalidArgumentException::class, 'created no files');
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

test('the kit export snapshot refreshes from a kit checkout and an installed kit that differs only warns', function () {
    $kit = sys_get_temp_dir().'/standards-kit-'.bin2hex(random_bytes(6));
    $barrel = "export { default as Button } from './Button.vue';\nexport { default as DataTable, helper } from './DataTable.vue';\nexport { Sheet, SheetContent } from './Sheet';\nexport { useThing } from './x';\nexport { DOCUMENT, FALLBACK, type WorkbenchItem } from './Workbench/workbench';\nexport { default as Zebra } from './Zebra.vue';\n";

    try {
        mkdir(dirname($kit.'/'.KitExports::BARREL), 0777, true);
        file_put_contents($kit.'/'.KitExports::BARREL, $barrel);
        file_put_contents($kit.'/CHANGELOG.md', "# Changelog\n\n## v9.1.0\n");

        expect(KitExports::parse($barrel))->toBe(['Button', 'DataTable', 'Sheet', 'SheetContent', 'Zebra']);
        expect(KitExports::refresh($kit, $kit.'/snapshot.json'))->toContain('5 components')
            ->and(json_decode(file_get_contents($kit.'/snapshot.json'), true)['source'])->toEndWith('v9.1.0');

        expect(KitExports::mismatch($kit))->toBeNull();
        mkdir(dirname($kit.'/vendor/tey/kit/'.KitExports::BARREL), 0777, true);
        file_put_contents($kit.'/vendor/tey/kit/'.KitExports::BARREL, $barrel);
        expect(KitExports::mismatch($kit))->toContain('missing: ActionBar')->toContain('not in the snapshot: Zebra')->not->toContain('DataTable,')
            ->and(KitExports::lag($kit))->toBeNull('a kit that lacks components warns, not advises');

        // A kit that only adds components (a superset of the snapshot) is an advisory, not drift.
        $superset = implode("\n", array_map(fn (string $name): string => "export { default as {$name} } from './{$name}.vue';", [...KitExports::snapshot(), 'Zebra']));
        file_put_contents($kit.'/vendor/tey/kit/'.KitExports::BARREL, $superset);
        expect(KitExports::mismatch($kit))->toBeNull()
            ->and(KitExports::lag($kit))->toContain('older than the installed tey/kit (new: Zebra)');

        $same = implode("\n", array_map(fn (string $name): string => "export { default as {$name} } from './{$name}.vue';", KitExports::snapshot()));
        file_put_contents($kit.'/vendor/tey/kit/'.KitExports::BARREL, $same);
        expect(KitExports::mismatch($kit))->toBeNull()->and(KitExports::lag($kit))->toBeNull();
        expect(KitExports::snapshot())->toBe(json_decode(file_get_contents(patternSources().'/kit-exports.json'), true)['components']);
    } finally {
        (new Filesystem)->deleteDirectory($kit);
    }
});

test('a class that fatals on load is a [load] finding with exit 1, not a crash, and the other rules still run', function () {
    $base = fixtureApp();

    try {
        (new Maker($base, TreeCatalog::shipped()))->make('capability-tool', 'ArchiveWidget', 'write');
        $tool = $base.'/app/Mcp/Tools/ArchiveWidgetTool.php';
        // The starter's crash: a CapabilityTool that does not implement the kit's abstract rules().
        file_put_contents($tool, preg_replace('/    \/\*\* @return array<string, mixed> the accepted.*?\n    }\n\n/s', '', file_get_contents($tool)));
        expect(file_get_contents($tool))->not->toContain('function rules');
        mkdir($base.'/app/Broken');
        file_put_contents($base.'/app/Broken/Orphan.php', "<?php\n\nnamespace App\\Broken;\n\nfinal class Orphan extends \\Missing\\ParentClass {}\n");

        $report = CheckReport::build($base, 'tests/Arch/configuration.php', null, 'full', new DateTimeImmutable('2026-10-27'), TreeCatalog::shipped());
        $load = array_values(array_filter($report['violations'], fn (array $v): bool => $v['rule'] === 'load'));

        expect($report['exit_code'])->toBe(1)
            ->and(array_column($load, 'target'))->toEqualCanonicalizing(['app/Mcp/Tools/ArchiveWidgetTool.php', 'app/Broken/Orphan.php'])
            ->and($load[0]['kind'])->toBe('error')
            ->and(implode("\n", array_column($load, 'check')))->toContain('abstract method')->toContain('Missing\ParentClass')->not->toContain($base)
            ->and(array_filter($report['violations'], fn (array $v): bool => $v['rule'] !== 'load'))->toBe([]);

        $scoped = CheckReport::build($base, 'tests/Arch/configuration.php', ['app/Broken/Orphan.php'], 'changed', new DateTimeImmutable('2026-10-27'), TreeCatalog::shipped());
        expect(array_column($scoped['violations'], 'target'))->toBe(['app/Broken/Orphan.php']);
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

test('generated tests bind the app TestCase themselves when tests/Pest.php does not cover their folder', function (string $pest, bool $bound) {
    $base = fixtureApp();

    try {
        // Keep the fixture's TIA guard; only the coverage line varies.
        file_put_contents($base.'/tests/Pest.php', str_replace("pest()->extend(TestCase::class)->in('Feature');", '', file_get_contents($base.'/tests/Pest.php')).substr($pest, 5));
        $files = (new Maker($base, TreeCatalog::shipped()))->make('page', 'Widgets', 'index');
        $test = file_get_contents($base.'/'.collect($files)->first(fn (string $file): bool => str_ends_with($file, 'Test.php')));

        $bound
            ? expect($test)->toContain("// standards-pattern: ui-page.index\n\npest()->extend(\\Tests\\TestCase::class);\n")
            : expect($test)->not->toContain('pest()->extend');
        expect(file_get_contents($base.'/resources/js/pages/Widgets/Index/Page.vue'))->not->toContain('SectionHeader');
        expect(withoutGeneratedGaps(CheckReport::build($base, 'tests/Arch/configuration.php', null, 'full', new DateTimeImmutable('2026-10-27'), TreeCatalog::shipped())['violations']))->toBe([]);
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
})->with([
    'flat files and named groups only' => ["<?php\n\npest()->extend(TestCase::class)->in('*Test.php', 'Cases');\n", true],
    'no Pest.php ->in() at all' => ["<?php\n", true],
    'Feature covered' => ["<?php\n\nuses(Tests\\TestCase::class)->in('Feature');\n", false],
    'a glob over Feature' => ["<?php\n\npest()->extend(Tests\\TestCase::class)->in('Feature/*');\n", false],
    'Feature given only a trait, which boots nothing' => ["<?php\n\npest()->use(RecordsStories::class)->in('Feature');\n", true],
    'Feature given only a trait through uses()' => ["<?php\n\nuses(RecordsStories::class)->in('Feature');\n", true],
]);

test('several leaves sharing a make command are told apart by --leaf', function () {
    $base = fixtureApp();

    try {
        expect((new Lookup(TreeCatalog::shipped()))->recipe('settings.workspace')['preferred_make'])->toBe('standards:make settings-section --flavor=form <Name> --leaf=settings.workspace')
            ->and((new Lookup(TreeCatalog::shipped()))->recipe('ui-page.form')['preferred_make'])->toEndWith('--leaf=ui-page.form');
        (new Maker($base, TreeCatalog::shipped()))->make('settings-section', 'Team', 'form', 'settings.workspace');
        expect(file_get_contents($base.'/app/Http/Controllers/Settings/TeamController.php'))->toContain('standards-pattern: settings.workspace');
        expect(fn () => (new Maker($base, TreeCatalog::shipped()))->make('settings-section', 'Other', 'form', 'mcp.read'))->toThrow(InvalidArgumentException::class, 'is not scaffolded by');
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

test('every leaf whose make command has a proven generator is ready', function () {
    foreach (TreeCatalog::shipped()->leaves() as $leaf) {
        if ($leaf->make !== null) {
            expect($leaf->status)->toBe('ready', $leaf->id.' has a generator but is '.$leaf->status);
        }
    }

    expect(TreeCatalog::shipped()->node('settings.workspace')->status)->toBe('ready')
        ->and(TreeCatalog::shipped()->node('data-actions.action')->status)->toBe('ready');
});

test('a generated test binds the application test case, never a browser case, resolved through Pest.php imports', function (string $pest, string $expected) {
    $base = fixtureApp();

    try {
        file_put_contents($base.'/tests/Pest.php', $pest);
        (new Maker($base, TreeCatalog::shipped()))->make('page', 'Widgets', 'index');

        expect(file_get_contents($base.'/tests/Feature/Widgets/IndexPageTest.php'))->toContain("pest()->extend(\\{$expected}::class);");
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
})->with([
    'browser first, named groups, then a glob (the starter shape)' => [<<<'PEST'
        <?php

        use Tests\Browser\BrowserCase;
        use Tests\Cases\AppCase;

        pest()->extend(BrowserCase::class)->in('Browser');
        pest()->extend(AppCase::class)->in('Cases', 'Concierge');
        pest()->extend(AppCase::class)->in('*Test.php');
        PEST, 'Tests\Cases\AppCase'],
    'aliased import' => ["<?php\n\nuse Acme\\Testing\\Base as Base;\n\nuses(Base::class)->in('Unit');\n", 'Acme\Testing\Base'],
    'only a browser case: fall back to Tests\TestCase' => ["<?php\n\npest()->extend(BrowserCase::class)->in('Browser');\n", 'Tests\TestCase'],
]);

test('the toast leaf carries the kit 0.4.6 toast contract and joins the save-bearing feature plans', function () {
    $lookup = new Lookup(TreeCatalog::shipped());
    $leaf = $lookup->recipe('ui-page.toast');

    expect($leaf)->toMatchArray(['type' => 'leaf', 'id' => 'ui-page.toast', 'status' => 'ready'])
        ->and($leaf['kit'])->toBe(['@kit/ui Toaster', 'Tey\\Kit\\Features\\Core\\Toast', 'Tey\\Kit\\Features\\Core\\Concerns\\Toastable'])
        ->and($leaf['summary'])->toContain('never a toast alone', 'navigation is never toasted', "->from('<action id>')", 'anchored for table row actions', 'fly-out only by choice', 'plain for background results',
            'kit.toasts.position', 'never per page', 'auto, top-center, top-right, bottom-right, bottom-center', 'otherwise bottom-right', 'At most one action', 'never destructive');

    $unit = $lookup->find(['intent' => 'toast after saving']);
    expect($unit['type'] === 'leaf' ? [$unit['id']] : array_column($unit['candidates'], 'id'))->toContain('ui-page.toast');

    foreach (['manage-records', 'workspace-settings'] as $feature) {
        expect(array_column($lookup->find(['intent' => $feature])['units'], 'leaf'))->toContain('ui-page.toast');
    }
});

test('make crud emits a whole resource, its flags add to it, and the result passes standards:check', function () {
    $base = fixtureApp();

    try {
        $files = (new Maker($base, TreeCatalog::shipped(), rls: true))->make('crud', 'Invoice', 'resource', null, ['bulk', 'mcp', 'soft-deletes']);
        $migration = (string) collect($files)->first(fn (string $file): bool => str_starts_with($file, 'database/migrations/'));

        expect($files)->toContain(
            'app/Models/Invoice.php', 'app/Policies/InvoicePolicy.php', 'app/Providers/InvoiceServiceProvider.php', 'routes/invoices.php',
            'app/Http/Controllers/InvoiceController.php', 'app/Http/Controllers/InvoiceSelectionController.php', 'app/Http/Controllers/InvoiceRestorationController.php',
            'app/Actions/CreateInvoice.php', 'app/Actions/UpdateInvoice.php', 'app/Actions/DeleteInvoice.php', 'app/Actions/RestoreInvoice.php',
            'app/ViewModels/Invoices/InvoiceIndexViewModel.php', 'resources/js/pages/Invoices/Index/Page.vue', 'resources/js/pages/Invoices/Form/Page.vue',
            'resources/js/pages/Invoices/Show/Page.vue', 'tests/Feature/Invoices/InvoiceTest.php', 'app/Mcp/Tools/ReadInvoicesTool.php', 'app/Mcp/Tools/WriteInvoiceTool.php', 'app/Mcp/Tools/DeleteInvoiceTool.php', 'app/Actions/ListInvoices.php',
            'bootstrap/providers.php',
        );
        expect(file_get_contents($base.'/app/ViewModels/Invoices/InvoiceIndexViewModel.php'))->toContain('standards-pattern: ui-page.index')->toContain('extends ViewModel')->toContain("->bulk(new Action('Delete'")
            ->and(file_get_contents($base.'/app/Actions/UpdateInvoice.php'))->toContain('->updateIfCurrent(')
            ->and(file_get_contents($base.'/app/Models/Invoice.php'))->toContain('use BelongsToWorkspace, GuardsStaleWrites, HasFactory, SoftDeletes;')->toContain('standards-pattern: data-actions.domain-model')
            ->and(file_get_contents($base.'/routes/invoices.php'))->toContain("use App\\Http\\Controllers\\InvoiceSelectionController;\n")->toContain("prefix('invoices/selection')")
            ->and(file_get_contents($base.'/app/Mcp/Tools/WriteInvoiceTool.php'))->toContain("#[Capability('invoices', scope: 'invoices.write')]")->toContain('app(UpdateInvoice::class)')->toContain('app(CreateInvoice::class)')
            ->and(file_get_contents($base.'/app/Mcp/Tools/DeleteInvoiceTool.php'))->toContain("#[Capability('invoices', destructive: true, scope: 'invoices.write')]")->toContain('app(DeleteInvoice::class)')
            ->and(file_get_contents($base.'/app/Mcp/Tools/ReadInvoicesTool.php'))->toContain("#[Capability('invoices', scope: 'invoices.read')]")
            // The tools' capability is the one the generated provider declares (InvoicePolicy::CAPABILITY), not an undeclared `.write`.
            ->and(file_get_contents($base.'/app/Policies/InvoicePolicy.php'))->toContain("public const CAPABILITY = 'invoices';")
            ->and(file_get_contents($base.'/bootstrap/providers.php'))->toContain("    // standards-pattern: ui-page.crud-resource\n    \\App\\Providers\\InvoiceServiceProvider::class,\n];")
            ->and(file_get_contents($base.'/tests/Feature/Invoices/InvoiceTest.php'))->toContain('deletes a selection only when every row is in the workspace')
            ->not->toContain('markTestSkipped')->not->toContain('->skip(')->not->toContain('fixture.php');
        // A workspace table is protected by the kit's row-level security (a no-op until it is on), and unprotected before it is dropped.
        $up = file_get_contents($base.'/'.$migration);
        expect($up)->toContain("use Tey\\Kit\\Features\\Workspaces\\Rls;\n")
            ->and(strpos($up, "Rls::protect('invoices');"))->toBeGreaterThan(strpos($up, "Schema::create('invoices'"))
            ->and(strpos($up, "Rls::unprotect('invoices');"))->toBeLessThan(strpos($up, "Schema::dropIfExists('invoices');"))->toBeGreaterThan(strpos($up, 'function down'));
        // The capability is contributed in register(): the kit defines capabilities while it boots, before an app provider's boot() runs. The policy stays in boot().
        $provider = file_get_contents($base.'/app/Providers/InvoiceServiceProvider.php');
        preg_match('/function register\(\): void\n    \{\n(.*?)\n    \}/s', $provider, $register);
        preg_match('/function boot\(\): void\n    \{\n(.*?)\n    \}/s', $provider, $boot);
        expect($register[1] ?? '')->toContain('$this->app->make(Registry::class)->capabilities([InvoicePolicy::CAPABILITY])')->toContain("->routes(base_path('routes/invoices.php'))")
            ->and($boot[1] ?? '')->toContain('Gate::policy(Invoice::class, InvoicePolicy::class);')->not->toContain('Registry');
        expect(withoutGeneratedGaps(CheckReport::build($base, 'tests/Arch/configuration.php', null, 'full', new DateTimeImmutable('2026-10-27'), TreeCatalog::shipped())['violations']))->toBe([]);

        // The page header carries the actions (ui-page.header-actions): no SectionHeader repeats the title above the table or the record.
        expect(file_get_contents($base.'/resources/js/pages/Invoices/Index/Page.vue'))->toContain('<template #actions>')->toContain('<InertiaAction :action="create as never" />')->not->toContain('SectionHeader')
            ->and(file_get_contents($base.'/resources/js/pages/Invoices/Show/Page.vue'))->toContain('<InertiaAction :action="actions.edit as never" />')->toContain('<DropdownAction :action="actions.delete as never" />')->not->toContain('SectionHeader')
            ->and(file_get_contents($base.'/app/ViewModels/Invoices/InvoiceShowViewModel.php'))->toContain("'edit' => \$gate->allows('update'")->toContain("'delete' => \$gate->allows('delete'");
        // Test titles carry no comma, so a docs/mcp-capabilities.json `test_*` symbol can name each one.
        foreach (array_filter($files, fn (string $file): bool => str_starts_with($file, 'tests/')) as $test) {
            preg_match_all("/^it\\('([^']*)'/m", file_get_contents($base.'/'.$test), $titles);
            expect($titles[1])->not->toBeEmpty()->and(array_filter($titles[1], fn (string $title): bool => str_contains($title, ',')))->toBe([], $test);
        }

        $plain = (new Maker($base, TreeCatalog::shipped(), rls: false))->make('crud', 'Ledger', 'resource');
        expect(file_get_contents($base.'/'.collect($plain)->first(fn (string $file): bool => str_starts_with($file, 'database/migrations/'))))->not->toContain('Rls', 'a kit without Rls gets no call to it');
        expect($plain)->not->toContain('app/Http/Controllers/LedgerSelectionController.php')
            ->and(file_get_contents($base.'/app/Models/Ledger.php'))->not->toContain('SoftDeletes')
            ->and(file_get_contents($base.'/app/ViewModels/Ledgers/LedgerIndexViewModel.php'))->not->toContain('->bulk(')
            ->and(file_get_contents($base.'/bootstrap/providers.php'))->toContain('InvoiceServiceProvider::class')->toContain('LedgerServiceProvider::class');

        expect(fn () => (new Maker($base, TreeCatalog::shipped()))->make('crud', 'Invoice', 'resource'))->toThrow(InvalidArgumentException::class, 'never overwrites')
            ->and(fn () => (new Maker($base, TreeCatalog::shipped()))->make('crud', 'Other', 'resource', null, ['archive']))->toThrow(InvalidArgumentException::class, 'Unknown option --archive')
            ->and(fn () => (new Maker($base, TreeCatalog::shipped()))->make('page', 'Other', 'index', null, ['bulk']))->toThrow(InvalidArgumentException::class, 'Unknown option --bulk');
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

test('make crud names a two-word record in kebab case everywhere the kit reads a name, emits Read, Write and Delete tools, and its tests bind the TestCase outside the folders Pest.php extends', function () {
    $base = fixtureApp();

    try {
        // As a starter app sets it up: the TestCase extends only top-level tests, and a use() of a trait (which boots nothing) covers Feature/Modules.
        $pest = str_replace("pest()->extend(TestCase::class)->in('Feature');", "pest()->use(RecordsStories::class)->in('Feature');\npest()->extend(TestCase::class)->in(...array_values(glob(__DIR__.'/*Test.php')));", file_get_contents($base.'/tests/Pest.php'));
        file_put_contents($base.'/tests/Pest.php', $pest);
        $files = (new Maker($base, TreeCatalog::shipped()))->make('crud', 'BillingEntity', 'resource', null, ['mcp']);

        expect($files)->toContain('app/Mcp/Tools/ReadBillingEntitiesTool.php', 'app/Mcp/Tools/WriteBillingEntityTool.php', 'app/Mcp/Tools/DeleteBillingEntityTool.php', 'app/Actions/ListBillingEntities.php',
            'tests/Feature/Mcp/ReadBillingEntitiesToolTest.php', 'tests/Feature/Mcp/WriteBillingEntityToolTest.php', 'tests/Feature/Mcp/DeleteBillingEntityToolTest.php')
            ->not->toContain('app/Mcp/Tools/UpdateBillingEntityTool.php');
        expect(file_get_contents($base.'/app/Policies/BillingEntityPolicy.php'))->toContain("public const CAPABILITY = 'billing-entities';")
            ->and(file_get_contents($base.'/app/Providers/BillingEntityServiceProvider.php'))->toContain("->permission('billing-entities.view'")->toContain("['billing-entities.read']")->toContain("->abilities(['billing-entities.read' => BillingEntityPolicy::CAPABILITY])")
            ->toContain('->tools([\\App\\Mcp\\Tools\\ReadBillingEntitiesTool::class, \\App\\Mcp\\Tools\\WriteBillingEntityTool::class, \\App\\Mcp\\Tools\\DeleteBillingEntityTool::class])')
            ->and(file_get_contents($base.'/app/Mcp/Tools/ReadBillingEntitiesTool.php'))->toContain("#[Capability('billing-entities', scope: 'billing-entities.read')]")->toContain("public const ABILITY = 'billing-entities.read';")
            ->and(file_get_contents($base.'/app/Mcp/Tools/WriteBillingEntityTool.php'))->toContain("#[Capability('billing-entities', scope: 'billing-entities.write')]")
            ->and(file_get_contents($base.'/tests/Feature/Mcp/DeleteBillingEntityToolTest.php'))->toContain("->toBe('billing-entities')")->toContain("->toBe('billing-entities.write')");
        // Every permission, ability and scope name passes the kit's Registry::permission pattern; the snake name is the table's alone.
        $written = implode("\n", array_map(fn (string $file): string => file_get_contents($base.'/'.$file), $files));
        preg_match_all("/'(billing[-_]entities\\.[a-z.]+)'/", $written, $names);
        expect(array_unique($names[1]))->not->toBeEmpty()->each->toMatch('/\A[a-z0-9]+(?:[.-][a-z0-9]+)+\z/')
            ->and($written)->not->toContain("Capability('billing_entities'")->not->toContain("CAPABILITY = 'billing_entities'");
        // Pest.php's use() binds no TestCase, so each generated test under Feature binds it itself.
        foreach (array_filter($files, fn (string $file): bool => str_starts_with($file, 'tests/')) as $test) {
            expect(file_get_contents($base.'/'.$test))->toContain('pest()->extend(TestCase::class);')->toContain("use Tests\\TestCase;\n");
        }
        expect(withoutGeneratedGaps(CheckReport::build($base, 'tests/Arch/configuration.php', null, 'full', new DateTimeImmutable('2026-10-27'), TreeCatalog::shipped())['violations']))->toBe([]);
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

test('make workbench emits a Workbench page with its wiring, reorder guard, inspector and test, and passes standards:check', function () {
    $base = fixtureApp();

    try {
        $files = (new Maker($base, TreeCatalog::shipped(), kit: true))->make('workbench', 'Deck', 'page');

        expect($files)->toBe([
            'app/Providers/DeckWorkbenchServiceProvider.php', 'app/Policies/DeckWorkbenchPolicy.php', 'routes/decks-workbench.php',
            'app/Http/Controllers/DeckWorkbenchController.php', 'app/Http/Controllers/DeckWorkbenchOrderController.php', 'app/Http/Requests/UpdateDeckWorkbenchOrderRequest.php',
            'app/Actions/ReorderDeckWorkbench.php', 'app/Queries/DeckWorkbenchItems.php', 'app/ViewModels/Decks/DeckWorkbenchViewModel.php',
            'resources/js/pages/Decks/Workbench/Page.vue', 'resources/js/pages/Decks/Workbench/Inspectors/DeckItemInspector.vue', 'tests/Feature/Decks/DeckWorkbenchTest.php',
            'bootstrap/providers.php', 'docs/mcp-capabilities.json',
        ]);
        $manifest = json_decode(file_get_contents($base.'/docs/mcp-capabilities.json'));
        expect(end($manifest->capabilities))->toEqual((object) ['id' => 'generated.workbench.deck', 'status' => 'missing', 'routes' => ['PUT /decks/workbench/order']]);
        foreach (array_slice($files, 0, -2) as $file) {
            expect(file_get_contents($base.'/'.$file))->toContain('standards-pattern: '.($file === 'app/Actions/ReorderDeckWorkbench.php' ? 'data-actions.action' : 'ui-page.workbench'));
        }
        expect(file_get_contents($base.'/app/ViewModels/Decks/DeckWorkbenchViewModel.php'))->toContain('final class DeckWorkbenchViewModel extends WorkbenchViewModel')
            ->toContain("return 'decks';")->toContain("new WorkbenchInspector('item', 'Deck')")->toContain("new Action('Reorder'")
            ->and(file_get_contents($base.'/resources/js/pages/Decks/Workbench/Page.vue'))->toContain("import { Workbench, useWorkbench } from '@kit/ui';")->toContain("wb.defineInspector('item', DeckItemInspector);")
                ->toContain('<Workbench :workbench-key="workbenchKey"')->toContain(':layout="workbenchLayout"')->toContain('<template #stage>')
            ->and(file_get_contents($base.'/app/Actions/ReorderDeckWorkbench.php'))->toContain('public function handle(Principal $principal, int $workspace, array $order, int $version): int')->toContain("throw new RuntimeException('stale_write');")
            ->and(file_get_contents($base.'/app/Providers/DeckWorkbenchServiceProvider.php'))->toContain("public function register(): void\n    {\n        \$this->app->make(Registry::class)->capabilities([DeckWorkbenchPolicy::CAPABILITY])")->toContain("->errors(['stale_write' => 409])")->toContain("->routes(base_path('routes/decks-workbench.php'))")
            ->and(file_get_contents($base.'/routes/decks-workbench.php'))->toContain("Route::put('order', 'update');")->toContain("WorkspaceRoutes::page(Route::get('', 'show')")
            ->and(file_get_contents($base.'/bootstrap/providers.php'))->toContain("    // standards-pattern: ui-page.workbench\n    \\App\\Providers\\DeckWorkbenchServiceProvider::class,\n];")
            ->and(file_get_contents($base.'/tests/Feature/Decks/DeckWorkbenchTest.php'))->toContain('refuses a stale one that changes nothing')->toContain("assertJsonPath('error', 'stale_write')")
                ->toContain('lets a viewer open the workbench but not rearrange it')->not->toContain('markTestSkipped')->not->toContain('->skip(')->not->toContain('fixture.php');
        expect(withoutGeneratedGaps(CheckReport::build($base, 'tests/Arch/configuration.php', null, 'full', new DateTimeImmutable('2026-10-28'), TreeCatalog::shipped())['violations']))->toBe([]);

        expect(fn () => (new Maker($base, TreeCatalog::shipped(), kit: true))->make('workbench', 'Deck', 'page'))->toThrow(InvalidArgumentException::class, 'never overwrites')
            ->and(fn () => (new Maker($base, TreeCatalog::shipped(), kit: false))->make('workbench', 'Slide', 'page'))->toThrow(InvalidArgumentException::class, 'workbench needs tey/kit 0.4.20')
            ->and(fn () => (new Maker($base, TreeCatalog::shipped(), kit: true))->make('workbench', 'Slide', 'page', null, ['bulk']))->toThrow(InvalidArgumentException::class, 'Unknown option --bulk')
            ->and(fn () => (new Maker($base, TreeCatalog::shipped(), kit: true))->make('workbench', 'Slide', 'editor'))->toThrow(InvalidArgumentException::class, 'Unknown unit or flavor');
        expect(is_file($base.'/app/Queries/SlideWorkbenchItems.php'))->toBeFalse();
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

test('make model emits a domain model with its migration, factory, enums and tests, and passes standards:check', function () {
    $base = fixtureApp();

    try {
        $files = (new Maker($base, TreeCatalog::shipped()))->make('model', 'Invoice', 'domain', null, ['tenant', 'soft-deletes', 'sortable', 'media', 'enum=status:InvoiceStatus', 'enum=kind:InvoiceKind']);
        $migration = (string) collect($files)->first(fn (string $file): bool => str_starts_with($file, 'database/migrations/'));

        expect($files)->toContain('app/Models/Invoice.php', 'database/factories/InvoiceFactory.php', 'app/Enums/InvoiceStatus.php', 'app/Enums/InvoiceKind.php', 'app/Policies/InvoicePolicy.php', 'tests/Feature/Invoices/InvoiceModelTest.php')
            ->and($migration)->toEndWith('_create_invoices_table.php')
            ->and($files)->toContain('composer.json')
            ->and(json_decode(file_get_contents($base.'/composer.json'), true)['autoload']['psr-4']['Database\\Factories\\'] ?? null)->toBe('database/factories/');
        expect(file_get_contents($base.'/app/Models/Invoice.php'))->toContain('standards-pattern: data-actions.domain-model')
            ->toContain('use BelongsToWorkspace, GuardsStaleWrites, HasFactory, InteractsWithMedia, SoftDeletes;')->not->toContain('use HasFactory, BelongsToWorkspace')
            ->toContain("'status' => InvoiceStatus::class")->toContain('implements HasMedia')->toContain('function scopeOrdered')
            ->toContain("protected \$guarded = ['id', 'lock_version', 'workspace_id', 'position'];");
        expect(file_get_contents($base.'/'.$migration))->not->toContain('Rls', 'without the kit installed there is no Rls to call')->toContain("\$table->foreignId('workspace_id')->constrained()->restrictOnDelete();")
            ->toContain("\$table->enum('status', ['draft', 'active', 'archived'])->default('draft');")->toContain("\$table->unique(['workspace_id', 'id']);")
            ->toContain("\$table->index(['workspace_id', 'status']);")->toContain("\$table->unsignedInteger('lock_version')->default(1);")->toContain('$table->softDeletes();');
        expect(file_get_contents($base.'/tests/Feature/Invoices/InvoiceModelTest.php'))->toContain('keeps invoices inside their workspace')->toContain('refuses a stale write to invoices')
            ->toContain('lets the database refuse a status outside InvoiceStatus')->toContain('lets the database refuse a kind outside InvoiceKind')->not->toContain('->skip(')->not->toContain('markTestSkipped');
        expect(withoutGeneratedGaps(CheckReport::build($base, 'tests/Arch/configuration.php', null, 'full', new DateTimeImmutable('2026-10-27'), TreeCatalog::shipped())['violations']))->toBe([]);

        // Without --tenant there is no workspace, no kit concern and no policy; the plain test proves the factory and the enum constraint.
        $plain = (new Maker($base, TreeCatalog::shipped()))->make('model', 'Tag', 'domain', null, ['enum=state:TagState']);
        expect($plain)->not->toContain('app/Policies/TagPolicy.php')
            ->and(file_get_contents($base.'/app/Models/Tag.php'))->not->toContain('BelongsToWorkspace')->toContain('use HasFactory;')
            ->and(file_get_contents($base.'/tests/Feature/Tags/TagModelTest.php'))->toContain('lets the database refuse a state outside TagState')->not->toContain('workspace');

        expect(fn () => (new Maker($base, TreeCatalog::shipped(), kit: false))->make('model', 'Order', 'domain', null, ['tenant']))->toThrow(InvalidArgumentException::class, 'model --tenant needs tey/kit')
            ->and(fn () => (new Maker($base, TreeCatalog::shipped(), kit: false))->make('crud', 'Order', 'resource'))->toThrow(InvalidArgumentException::class, 'crud needs tey/kit')
            ->and(fn () => (new Maker($base, TreeCatalog::shipped(), media: false))->make('model', 'Order', 'domain', null, ['media']))->toThrow(InvalidArgumentException::class, '--media needs spatie/laravel-medialibrary')
            ->and(fn () => (new Maker($base, TreeCatalog::shipped()))->make('model', 'Order', 'domain', null, ['enum=Status']))->toThrow(InvalidArgumentException::class, 'must be --enum=<field>:<Enum>')
            ->and(fn () => (new Maker($base, TreeCatalog::shipped()))->make('model', 'Order', 'domain', null, ['enum=name:Named']))->toThrow(InvalidArgumentException::class, 'repeated or reserved')
            ->and(fn () => (new Maker($base, TreeCatalog::shipped()))->make('model', 'Order', 'domain', null, ['bulk']))->toThrow(InvalidArgumentException::class, 'Unknown option --bulk for model --flavor=domain')
            ->and(fn () => (new Maker($base, TreeCatalog::shipped()))->make('model', 'Invoice', 'domain'))->toThrow(InvalidArgumentException::class, 'never overwrites');
        expect(is_file($base.'/app/Models/Order.php'))->toBeFalse();
        expect(Maker::delegates('model', 'plain'))->toBeTrue()->and(Maker::delegates('model', 'domain'))->toBeFalse();
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

test('the kit export snapshot is tey/kit v0.188.1\'s @kit/ui barrel: an app on that kit gets no mismatch warning', function () {
    // The barrel as tey/kit v0.188.1 ships it (fixtures/KitExports), installed in a synthetic app at today's path.
    $app = sys_get_temp_dir().'/standards-kit-exports-'.bin2hex(random_bytes(6));
    mkdir(dirname($app.'/vendor/tey/kit/'.KitExports::BARREL), 0777, true);
    copy(dirname(__DIR__).'/fixtures/KitExports/index-v0.188.1.ts', $app.'/vendor/tey/kit/'.KitExports::BARREL);

    try {
        expect(KitExports::snapshot())->toContain('FormError')->toContain('ImageChoice')->toContain('ConnectionCard')->toContain('StageNotice')->toContain('PageSection')->toContain('AiKeysSection')->toContain('ModelSelect')
            ->and(KitExports::mismatch($app))->toBeNull();

        // A kit from before v0.50.4 keeps its barrel at the old path; it is still read, so what it lacks is reported.
        unlink($app.'/vendor/tey/kit/'.KitExports::BARREL);
        mkdir(dirname($app.'/vendor/tey/kit/'.KitExports::LEGACY_BARREL), 0777, true);
        copy(dirname(__DIR__).'/fixtures/KitExports/index-v0.16.0.ts.stub', $app.'/vendor/tey/kit/'.KitExports::LEGACY_BARREL);
        expect(KitExports::mismatch($app))->toContain('missing: ')->toContain('FormError');
    } finally {
        (new Illuminate\Filesystem\Filesystem)->deleteDirectory($app);
    }
});

test('build-your-own leaves composed of existing patterns resolve by intent, and carry their conventions, related leaves and graduation', function (string $intent, string $leaf, array $related, string $rule, string $graduate) {
    $lookup = new Lookup(TreeCatalog::shipped());
    $found = $lookup->find(['intent' => $intent]);
    $first = $found['type'] === 'leaf' ? $found['id'] : ($found['candidates'][0]['id'] ?? null);

    expect($first)->toBe($leaf, json_encode($found['candidates'] ?? $found));

    $recipe = $lookup->recipe($leaf);

    expect($recipe['status'])->toBe('draft')
        ->and($recipe['make'])->toBeNull()
        ->and(array_column($recipe['related'], 'id'))->toBe($related)
        ->and(implode("\n", $recipe['conventions']['rules']))->toContain($rule)
        ->and($recipe['graduate'])->toBe($graduate)
        ->and($recipe['conventions']['notes'])->toBe([$graduate]);
})->with([
    'external sync' => ['sync with an external source', 'ui-page.external-sync', ['background.job', 'ui-page.external-link'], 'Replace needs a typed confirmation', 'Graduate to a kit recipe when a second app needs it.'],
    'live console' => ['run a live session', 'ui-page.live-console', ['ui-page.workbench', 'ui-page.stage-display'], 'One realtime writer per session', 'Graduate to a kit LiveConsole layout when a second app needs it.'],
    'stage display' => ['projector stage display', 'ui-page.stage-display', ['ui-page.kiosk', 'ui-page.live-console'], 'stale frames are refused', 'Graduate to a kit recipe when a second app needs it.'],
    'live audience' => ['guests vote on their phone', 'ui-page.audience-live', ['ui-page.stage-display', 'ui-page.live-console'], 'a per-session token, never an account', 'Graduate to a kit recipe when a second app needs it.'],
    'paired remote' => ['pair a phone remote', 'ui-page.remote', ['access-tenancy.device-pairing', 'ui-page.signed-guest'], 'Commands are ephemeral', 'Graduate to standards:make pairing when a second app needs it.'],
    'scoped guest' => ['invite someone to one record', 'access-tenancy.membership.scoped-guest', ['access-tenancy.membership.workspace', 'access-tenancy.capability'], 'NEVER appear as transfer, admin or role-picker targets', 'To become a Concierge feature (invitation scope, teylabs/concierge issue 133).'],
]);

test('device pairing holds the pairing rules, and the signed-guest, workbench and kiosk leaves link back to their new neighbours', function () {
    $lookup = new Lookup(TreeCatalog::shipped());
    $pairing = $lookup->recipe('access-tenancy.device-pairing');

    expect(implode("\n", $pairing['conventions']['rules']))->toContain('temporarySignedRoute (at most 2 minutes)')->toContain('rotating the secret ends every pairing')->toContain('pairedAt only')
        ->and(array_column($pairing['related'], 'id'))->toBe(['ui-page.remote', 'ui-page.signed-guest', 'access-tenancy.signed-link'])
        ->and(array_column($lookup->recipe('ui-page.signed-guest')['related'], 'id'))->toBe(['ui-page.remote', 'access-tenancy.device-pairing'])
        ->and(array_column($lookup->recipe('ui-page.workbench')['related'], 'id'))->toBe(['ui-page.live-console'])
        ->and(array_column($lookup->recipe('ui-page.kiosk')['related'], 'id'))->toBe(['ui-page.stage-display']);

    // The tree reaches each by its question.
    expect($lookup->find(['answers' => ['A page people open in the browser', 'Someone arriving by a signed link, or a paired second device', 'Yes, a paired device acts for a signed-in user']])['id'])->toBe('ui-page.remote')
        ->and($lookup->find(['answers' => ['A page people open in the browser', 'A signed-in user of the app', 'Several CRUD screens at once, or a bespoke workflow', 'A workflow page beyond CRUD (a workbench, a live console, a synced source, an activity stream)', 'Connect an outside source and sync it on demand']])['id'])->toBe('ui-page.external-sync')
        ->and($lookup->find(['answers' => ['Who can see or do something', 'No, a signed-in user', 'Workspace membership', 'Someone invited to act on one record, with no other access']])['id'])->toBe('access-tenancy.membership.scoped-guest');
});

test('a draft leaf\'s conventions, kit and related leaves reach standards:pattern', function () {
    $text = PatternCommand::text((new Lookup(TreeCatalog::shipped()))->recipe('ui-page.external-sync'));

    expect($text)->toContain("conventions: rules The page's actions are server action descriptors")
        ->toContain('related: background.job, ui-page.external-link');
});

test('related must name other leaves, and rules a list of strings', function () {
    $unknown = mutatedPatterns('ui-page', function (array $source): array {
        $source['nodes'][nodeAt($source, 'ui-page.external-sync')]['related'][] = 'ui-page.nowhere';

        return $source;
    });
    expect(fn () => Compiler::compile($unknown))->toThrow(InvalidArgumentException::class, 'relates to ui-page.nowhere, which is not another leaf');

    $branch = mutatedPatterns('ui-page', function (array $source): array {
        $source['nodes'][nodeAt($source, 'ui-page.external-sync')]['related'] = ['ui-page.workflow'];

        return $source;
    });
    expect(fn () => Compiler::compile($branch))->toThrow(InvalidArgumentException::class, 'relates to ui-page.workflow, which is not another leaf');

    $rules = mutatedPatterns('ui-page', function (array $source): array {
        $source['nodes'][nodeAt($source, 'ui-page.external-sync')]['rules'] = ['ok', ''];

        return $source;
    });
    expect(fn () => Compiler::compile($rules))->toThrow(InvalidArgumentException::class, 'rules must be a list of non-empty strings');
});

test('real phrasings rank the right build-your-own leaf first', function (string $intent, string $leaf) {
    $found = (new Lookup(TreeCatalog::shipped()))->find(['intent' => $intent]);
    $first = match ($found['type']) {
        'leaf' => $found['id'],
        'plan' => 'plan:'.$found['feature']['id'],
        default => $found['candidates'][0]['id'] ?? 'question:'.$found['id'],
    };

    expect($first)->toBe($leaf);
})->with([
    // A client app's phrasings that missed: a scoped guest is one record, not a CRUD plan or a signed-link page.
    ['invite a guest to one resource', 'access-tenancy.membership.scoped-guest'],
    ['invite a guest to one record', 'access-tenancy.membership.scoped-guest'],
    ['scoped guest', 'access-tenancy.membership.scoped-guest'],
    ['let someone into one record', 'access-tenancy.membership.scoped-guest'],
    ['guest presenter', 'access-tenancy.membership.scoped-guest'],
    ['guest reviewer', 'access-tenancy.membership.scoped-guest'],
    ['share one record with an outsider', 'access-tenancy.membership.scoped-guest'],
    ['phone remote', 'ui-page.remote'],
    ['control slides from my phone', 'ui-page.remote'],
    ['use my phone as a remote', 'ui-page.remote'],
    ['remote control pairing link', 'access-tenancy.device-pairing'],
    ['second device acts for me', 'access-tenancy.device-pairing'],
    ['pair a kitchen tablet', 'access-tenancy.shared-device'],
    ['comments on a job', 'data-actions.comments'],
    ['pairing link expires', 'access-tenancy.device-pairing'],
    ['projector screen', 'ui-page.stage-display'],
    ['tv display for the room', 'ui-page.stage-display'],
    ['big screen output', 'ui-page.stage-display'],
    ['audience voting on phones', 'ui-page.audience-live'],
    ['live poll from the audience', 'ui-page.audience-live'],
    ['guests react from their phones', 'ui-page.audience-live'],
    ['import from google', 'ui-page.external-sync'],
    ['sync from a service', 'ui-page.external-sync'],
    ['connect an external account and sync', 'ui-page.external-sync'],
    ['run a live session', 'ui-page.live-console'],
    ['presenter console', 'ui-page.live-console'],
    ['live show control room', 'ui-page.live-console'],
    // A feature's own phrase still plans the feature.
    ['manage records', 'plan:manage-records'],
]);

test('the PDF report leaf prefers the Bakery recipe and carries its rules, with sending marked not covered', function () {
    $pdf = (new Lookup(TreeCatalog::shipped(), recipes: true))->recipe('data-actions.document');
    $rules = implode("\n", $pdf['conventions']['rules']);

    expect($pdf)->toMatchArray(['status' => 'ready', 'preferred_make' => 'mod:bakery/pdf-reports <Name>', 'preferred_make_source' => 'butter/bakery'])
        ->and($rules)->toContain('Render through the Renderer contract; the mPDF implementation stays behind it.')
        ->toContain('Authorize through a generated policy, with its 403 test.')
        ->toContain('nosniff')->toContain('Content-Disposition')
        ->toContain('No PII in logs.')
        ->toContain('The app requires mpdf/mpdf.')
        ->toContain('Not covered yet: sending or attaching the PDF');
});

test('make declares the routes it writes in the capability manifest: an existing crud --mcp capability, else a status missing placeholder, merged idempotently', function () {
    $base = fixtureApp();

    try {
        $path = $base.'/docs/mcp-capabilities.json';
        $manifest = json_decode(file_get_contents($path));
        $manifest->capabilities[] = (object) ['id' => 'invoices.write', 'routes' => ['records.archive']];
        file_put_contents($path, json_encode($manifest));
        (new Maker($base, TreeCatalog::shipped()))->make('crud', 'Invoice', 'resource', null, ['mcp']);
        $capabilities = collect(json_decode(file_get_contents($path))->capabilities)->keyBy('id');
        expect($capabilities['invoices.write']->routes)->toBe(['records.archive', 'POST /invoices', 'PUT /invoices/{id}', 'DELETE /invoices/{id}'])
            ->and($capabilities->has('generated.crud.invoice'))->toBeFalse();
        // A two-word record's routes join its kebab-case write scope, the one its tools declare, not a placeholder.
        $manifest = json_decode(file_get_contents($path));
        $manifest->capabilities[] = (object) ['id' => 'billing-entities.write', 'routes' => []];
        file_put_contents($path, json_encode($manifest));
        (new Maker($base, TreeCatalog::shipped()))->make('crud', 'BillingEntity', 'resource', null, ['mcp']);
        $capabilities = collect(json_decode(file_get_contents($path))->capabilities)->keyBy('id');
        expect($capabilities['billing-entities.write']->routes)->toBe(['POST /billing-entities', 'PUT /billing-entities/{id}', 'DELETE /billing-entities/{id}'])
            ->and($capabilities->has('generated.crud.billing-entity'))->toBeFalse();

        // Both sections append to routes/web.php: the second run sees the first's route already declared and adds only its own.
        (new Maker($base, TreeCatalog::shipped()))->make('settings-section', 'Alerts', 'form');
        (new Maker($base, TreeCatalog::shipped()))->make('settings-section', 'Billing', 'form');
        $capabilities = collect(json_decode(file_get_contents($path))->capabilities)->keyBy('id');
        expect($capabilities['generated.settings-section.alerts'])->toEqual((object) ['id' => 'generated.settings-section.alerts', 'status' => 'missing', 'routes' => ['settings.alerts.update']])
            ->and($capabilities['generated.settings-section.billing']->routes)->toBe(['settings.billing.update'])
            ->and($capabilities['invoices.write']->routes)->toHaveCount(4);

        unlink($path);
        expect((new Maker($base, TreeCatalog::shipped()))->make('settings-section', 'Usage', 'form'))->not->toContain('docs/mcp-capabilities.json')
            ->and(file_exists($path))->toBeFalse();
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

test('a ready leaf may carry only a Bakery recipe_make, and the new recipe leaves are reachable', function () {
    $catalog = TreeCatalog::shipped();
    $lookup = new Lookup($catalog, recipes: true);

    expect($catalog->node('mcp.agent-docs'))->toMatchObject(['status' => 'ready', 'make' => null, 'recipeMake' => 'mod:bakery/agent-docs {Name}'])
        ->and($catalog->node('mail-notifications.intake'))->toMatchObject(['status' => 'ready', 'make' => null, 'recipeMake' => 'mod:bakery/email-intake {Name}'])
        ->and($catalog->parentOf('mail-notifications.intake')->id)->toBe('mail-notifications');
    expect($lookup->recipe('mail-notifications.intake'))->toMatchArray(['preferred_make' => 'mod:bakery/email-intake <Name>', 'preferred_make_source' => 'butter/bakery'])
        ->and(implode("\n", $lookup->recipe('mail-notifications.intake')['conventions']['rules']))->toContain('hash_equals')->toContain('insertOrIgnore')->toContain('ShouldQueue')->toContain('never log');
    expect((new Lookup($catalog))->recipe('mcp.agent-docs'))->toMatchArray(['preferred_make' => null, 'preferred_make_source' => null]);

    $directory = mutatedPatterns('settings', function (array $source): array {
        $at = nodeAt($source, 'settings.form');
        unset($source['nodes'][$at]['make']);
        $source['nodes'][$at]['recipe_make'] = 'mod:bakery/settings {Name}';

        return $source;
    });
    expect(fn () => Compiler::compile($directory))->not->toThrow(InvalidArgumentException::class);
});

test('`standards:pattern "rule <key>"`, as a finding hint names it, resolves to a leaf that runs the rule; rules without one are a known, shrinking list', function () {
    $lookup = new Lookup(TreeCatalog::shipped());
    $uncovered = [];

    foreach (array_keys(Tey\Standards\Conformance::TESTS) as $rule) {
        $rule = (string) $rule;
        $found = $lookup->find(['intent' => 'rule '.$rule]);
        $ids = $found['type'] === 'leaf' ? [$found['id']] : array_column($found['candidates'] ?? [], 'id');
        $leaves = array_map(fn (string $id) => TreeCatalog::shipped()->node($id), $ids);

        if ($leaves === [] || array_filter($leaves, fn ($leaf): bool => ! in_array($rule, $leaf->checks, true)) !== []) {
            $uncovered[] = $rule;
        }
    }

    // Rules that predate this test and have no catalog entry yet. Do not add to it: give a new rule a leaf whose `checks` name it.
    expect($uncovered)->toEqualCanonicalizing(['providers', 'destructive-db', '14', '22', '29', '12', '51', 'boost', 'no-dev', 'pest-only', 'pest-browser-only', 'php-tag', 'tia', 'ui toast', 'versioned-writes', 'preset laravel', 'preset security', 'preset php'])
        ->and($lookup->find(['intent' => 'rule styling.pure-tailwind']))->toMatchArray(['type' => 'leaf', 'id' => 'ui-page.styling'])
        ->and($lookup->find(['intent' => 'rule ui.kit-shell']))->toMatchArray(['type' => 'leaf', 'id' => 'ui-page.shell']);
});

test('make page declares what the page is: --public adds #[PublicRoute] with its reason and a throttle, --breakout the kit.breakout default', function () {
    $base = fixtureApp();

    try {
        $maker = fn () => new Maker($base, TreeCatalog::shipped());
        $files = $maker()->make('page', 'Shares', 'show', null, ['public=A share link: the token is the credential', 'breakout']);
        $controller = file_get_contents($base.'/'.collect($files)->first(fn (string $file): bool => str_ends_with($file, 'SharesController.php')));
        $routes = implode("\n", array_map(fn (string $file): string => (string) @file_get_contents($base.'/'.$file), array_filter($files, fn (string $file): bool => str_starts_with($file, 'routes/'))));

        expect($controller)->toContain("use Tey\\Kit\\Features\\Core\\Routing\\PublicRoute;\n", "#[PublicRoute('A share link: the token is the credential')]\nfinal class SharesController")
            ->and($routes)->toContain("->name('shares.show')->middleware('throttle:60,1')->defaults('kit.breakout', true);");

        $plain = file_get_contents($base.'/'.collect($maker()->make('page', 'Plain', 'form'))->first(fn (string $file): bool => str_ends_with($file, 'PlainController.php')));
        expect($plain)->not->toContain('PublicRoute', 'AuthorizedBy', '{{')
            ->and(fn () => $maker()->make('page', 'Blank', 'index', null, ['public=  ']))->toThrow(InvalidArgumentException::class, '--public needs the reason');
        expect(withoutGeneratedGaps(CheckReport::build($base, 'tests/Arch/configuration.php', null, 'full', new DateTimeImmutable('2026-10-27'), TreeCatalog::shipped())['violations']))->toBe([]);
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

test('make crud on the kit\'s own ViewModel base generates its pages on PageViewModel', function () {
    $base = fixtureApp();
    $config = $base.'/tests/Arch/configuration.php';
    file_put_contents($config, str_replace("'App\\\\UI\\\\ViewModel'", "'Tey\\\\Kit\\\\Features\\\\Core\\\\ViewModels\\\\ViewModel'", (string) file_get_contents($config)));

    try {
        $calls = [];
        $files = (new Maker($base, TreeCatalog::shipped(), generators: array_values(Maker::DELEGATED), run: fakeModGenerator($base, $calls)))->make('crud', 'Ledger', 'resource');
        $pages = array_values(array_filter($files, fn (string $file): bool => preg_match('~(Index|Form|Show)ViewModel\.php$~', $file) === 1));

        expect($pages)->toHaveCount(3);
        foreach ($pages as $page) {
            expect(file_get_contents($base.'/'.$page))->toContain('use Tey\\Kit\\Features\\Core\\ViewModels\\PageViewModel;')->toContain('extends PageViewModel');
        }
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

it('says settings sections are named for what the person sets, not the module', function (): void {
    $leaf = collect(json_decode((string) file_get_contents(dirname(__DIR__).'/resources/patterns/catalog.json'), true, flags: JSON_THROW_ON_ERROR)['nodes'] ?? [])->firstWhere('id', 'ui-page.module-urls');
    $text = $leaf['summary'].' '.implode(' ', $leaf['rules']);

    expect($text)->toContain('Settings sections are the exception')->toContain('names what the person sets')->toContain('`/settings/accounting`')
        ->not->toContain('`/settings/<module>`');
});
