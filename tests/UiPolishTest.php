<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Tey\Standards\Checks\UiPolish;
use Tey\Standards\Configuration;
use Tey\Standards\Conformance;
use Tey\Standards\Enforcement\Gate;

/** @param array<string, string> $files project-relative path => contents */
function polishFindings(string $rule, array $files): array
{
    $base = sys_get_temp_dir().'/standards-polish-'.bin2hex(random_bytes(6));
    foreach ($files as $path => $body) {
        is_dir(dirname($base.'/'.$path)) || mkdir(dirname($base.'/'.$path), 0777, true);
        file_put_contents($base.'/'.$path, $body);
    }
    is_dir($base.'/resources/js') || mkdir($base.'/resources/js', 0777, true);
    is_dir($base.'/app') || mkdir($base.'/app', 0777, true);

    try {
        return array_map(fn (array $v): string => $v['target'].':'.($v['line'] ?? '-'),
            (new Conformance(new Configuration(
            base: $base, classRoots: [], sourceRoots: ['app'], uiRoots: [], uiNamespaces: [], hostNamespaces: [],
            controllerRoots: [], routeRoots: [], controllerSuffix: 'Controller', routeDirectory: 'routes',
            viewModelRoots: [], viewModelBases: [], typedViewModel: '', viewModelSuffix: 'ViewModel',
            pageRoots: [], pageScaffolds: [], placements: [], retired: [], discoveryRoots: [],
            developmentNamespaces: [], safeAttributes: [], mediaTrait: '', mediaInterface: '',
            frontendRoots: ['resources/js'],
        )))->violations($rule));
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
}

test('the polish rules are registered and advisory until opted in', function () {
    expect(Gate::ADVISORY)->toContain(...UiPolish::RULES)
        ->and(array_keys(Conformance::TESTS))->toContain(...UiPolish::RULES);
});

test('ui.one-primary flags two filled buttons in one state of a page, not alternatives, dialogs or variants', function () {
    expect(polishFindings(UiPolish::ONE_PRIMARY, [
        'resources/js/pages/A/Page.vue' => "<template>\n<div>\n<Button>Save</Button>\n<Button v-if=\"x\">Send</Button>\n</div>\n</template>\n",
        'resources/js/pages/B/Page.vue' => "<template>\n<div>\n<div v-if=\"a\"><Button>One</Button></div>\n<div v-else><Button>Two</Button></div>\n<Button variant=\"secondary\">Back</Button>\n<Dialog><Button>Confirm</Button></Dialog>\n</div>\n</template>\n",
        'resources/js/components/C.vue' => "<template>\n<div><Button>A</Button><Button>B</Button></div>\n</template>\n",
    ]))->toBe(['resources/js/pages/A/Page.vue:4']);
});

test('ui.row-name-link flags an Open row action in PHP and in a table cell', function () {
    expect(polishFindings(UiPolish::ROW_NAME_LINK, [
        'app/RowQuery.php' => "<?php\n\$a = new Action('Open', \$url, 'get');\n\$b = new Action('Open settings', \$url, 'get');\n",
        'resources/js/pages/X/Page.vue' => "<template>\n<table><tr><td><Link :href=\"r.url\">Open</Link></td></tr></table>\n<Link href=\"/x\">Open</Link>\n</template>\n",
    ]))->toEqualCanonicalizing(['app/RowQuery.php:2', 'resources/js/pages/X/Page.vue:2']);
});

test('ui.quiet-links flags a text link in text-primary, not a button-styled or filled link', function () {
    expect(polishFindings(UiPolish::QUIET_LINKS, [
        'resources/js/pages/X/Page.vue' => "<template>\n<Link href=\"/a\" class=\"text-primary hover:underline\">A</Link>\n<Link href=\"/b\" class=\"text-link hover:underline\">B</Link>\n<Link href=\"/c\" variant=\"primary\" class=\"text-primary\">C</Link>\n<a href=\"/d\" class=\"bg-primary text-primary-foreground\">D</a>\n</template>\n",
    ]))->toBe(['resources/js/pages/X/Page.vue:2']);
});

test('ui.server-labels flags an add action with a non-plus icon and a Submit label, reading each Action call alone', function () {
    expect(polishFindings(UiPolish::SERVER_LABELS, [
        'app/Vm.php' => "<?php\n\$a = new Action('New job', \$u, icon: 'briefcase');\n\$b = ['add' => new Action('Add', \$u, icon: 'plus'), 'x' => new Action('Reorder', \$u, icon: 'arrow-up-down')];\n\$c = new Action('Submit', \$u);\n\$d = new Action('Create job', \$u);\n",
    ]))->toBe(['app/Vm.php:2', 'app/Vm.php:4']);
});

test('ui.module-settings-layout flags module settings pages no resolver maps to the Settings frame', function () {
    $app = [
        'app/Modules/Billing/resources/js/pages/settings/Billing/Page.vue' => "<template><div /></template>\n",
        'resources/js/pages/Workspace/Settings/Layout.vue' => "<template><slot /></template>\n",
        'resources/js/app.ts' => "const sub = name.split('/');\n",
    ];
    expect(polishFindings(UiPolish::MODULE_SETTINGS_LAYOUT, $app))->toBe(['resources/js/app.ts:-'])
        ->and(polishFindings(UiPolish::MODULE_SETTINGS_LAYOUT, [...$app, 'resources/js/lib/layout-resolver.ts' => "const [m, p] = name.split('::'); p.startsWith('settings/');\n"]))->toBe([]);
});
