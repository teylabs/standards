<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Tey\Standards\Checks\UiPolish;
use Tey\Standards\Configuration;
use Tey\Standards\Conformance;
use Tey\Standards\Enforcement\Gate;

/** @param array<string, string> $files project-relative path => contents */
function polishFindings(string $rule, array $files, array $confirms = []): array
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
            frontendRoots: ['resources/js'], uiConfirmComponents: $confirms,
        )))->violations($rule));
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
}

test('the polish rules are registered and advisory until opted in', function () {
    expect(Gate::ADVISORY)->toContain(...UiPolish::ADVISORY_RULES)->not->toContain(UiPolish::WORDING)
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

test('ui.destructive-confirm flags a destructive action whose confirm does not say whether it can be undone, reading past escaped quotes', function () {
    expect(polishFindings(UiPolish::DESTRUCTIVE_CONFIRM, [
        'app/Rows.php' => "<?php\n\$a = new Action('Delete', \$u, 'delete', confirm: ['title' => 'Delete?', 'description' => 'It will be removed.'], destructive: true);\n\$b = new Action('Delete', \$u, 'delete', confirm: ['title' => 'Delete?', 'description' => 'This cannot be undone.'], destructive: true);\n\$c = new Action('Archive', \$u, 'post', destructive: true);\n\$d = new Action('Edit', \$u, 'get', confirm: ['description' => 'Sure?']);\n\$e = new Action('Remove', \$u, 'delete', confirm: ['description' => 'everyone\'s Slack link is removed. This cannot be undone.'], destructive: true);\n\$f = new Action('Remove', \$u, 'delete', confirm: ['description' => 'everyone\'s link is removed.'], destructive: true);\n",
    ]))->toBe(['app/Rows.php:2', 'app/Rows.php:4', 'app/Rows.php:7']);
});

test('ui.menu-icons flags a menu action that resolves to no icon, using the kit verb map', function () {
    expect(polishFindings(UiPolish::MENU_ICONS, [
        'app/Rows.php' => "<?php\n\$a = new Action('Share', \$u, 'post', menu: true);\n\$b = new Action('Revoke access', \$u, 'post', menu: true);\n\$c = new Action('Share', \$u, 'post', menu: true, icon: 'send');\n\$d = new Action('Connection settings', \$u, 'get', priority: 'overflow');\n\$e = new Action('Check in guest', \$u, 'post', menu: true);\n\$f = new Action('Check now', \$u, 'post', menu: true);\n\$g = new Action('Pay', \$u, 'post', menu: true, key: 'payment');\n\$h = new Action('Share', \$u, 'post');\n\$i = new Action('Suspend member', \$u, 'post', menu: true);\n\$j = new Action('Hand over', \$u, 'post', menu: true, key: 'transfer-ownership');\n",
    ]))->toBe(['app/Rows.php:2', 'app/Rows.php:5', 'app/Rows.php:6']);
});

test('ui.action-label-length flags labels over 24 characters or 4 words', function () {
    expect(polishFindings(UiPolish::ACTION_LABEL_LENGTH, [
        'app/Rows.php' => "<?php\n\$a = new Action('Add statutory holidays for Ontario', \$u, 'post');\n\$b = new Action('Add holidays', \$u, 'post');\n\$c = Action::make('Send to the team');\n\$d = Action::make('Reconfigureeverythingnowplease');\n",
    ]))->toBe(['app/Rows.php:2', 'app/Rows.php:5']);
});

test('ui.wording flags e.g., click or tap, please and View all in visible text, text attributes and Action labels, never in code', function () {
    $vue = "<template>\n<div v-if=\"count > 1\" @click=\"open\" class=\"tap-target\">\n<p>Use a short name, e.g. Main office.</p>\n<Input placeholder=\"Please enter a name\" :label=\"clickLabel\" />\n<Link>View all</Link>\n<p>{{ tapCount }} saved</p>\n<p>Select a row to open it.</p>\n<Button>Click here</Button>\n</div>\n</template>\n<script setup>\nconst click = () => 'please';\n</script>\n";
    $found = array_values(array_unique(polishFindings(UiPolish::WORDING, [
        'resources/js/pages/A/Page.vue' => $vue,
        'app/Rows.php' => "<?php\n\$a = new Action('View all', \$u, 'get');\n\$b = new Action('All invoices', \$u, 'get');\n",
    ])));
    sort($found);
    expect($found)->toBe(['app/Rows.php:2', 'resources/js/pages/A/Page.vue:3', 'resources/js/pages/A/Page.vue:4', 'resources/js/pages/A/Page.vue:5', 'resources/js/pages/A/Page.vue:8']);
});

test('ui.wording counts words as the UI text tree does: placeholders, URLs and code are one word, numbers none', function () {
    expect(Tey\Standards\Checks\UiText::words('Hi {name}, open ampcode.com/settings and run `php artisan x` 3 times'))->toBe(8)
        ->and(Tey\Standards\Checks\UiText::words("You can't undo this"))->toBe(4)
        ->and(Tey\Standards\Checks\UiText::sentences('One. Two: three! Four'))->toBe(['One.', 'Two: three!', 'Four']);
});

test('ui.wording applies each kind\'s limit from its slot and the tree\'s automatic rules', function () {
    $c = new Tey\Standards\Checks\UiText(new Configuration(...array_replace(get_object_vars(fixtureConfiguration('Good')), [])));
    $ids = fn (string $text, ?string $kind, ?string $title = null): array => array_map(fn (string $p): string => explode(':', $p)[0], $c->check($text, $kind, $title));
    expect($ids('Save follow ups now', 'action label'))->toBe(['limit'])
        ->and($ids('Save follow-ups', 'action label'))->toBe([])
        ->and($ids('Ask about new dishes', 'label'))->toBe([])
        ->and($ids('Photo reading turned on', 'toast'))->toBe([])
        ->and($ids('Photo reading has now been turned on', 'toast'))->toBe(['limit'])
        ->and($ids('Keys are tried in order. If one fails, the next is used.', 'caption'))->toBe([])
        ->and($ids('One. Two. Three.', 'caption'))->toBe(['limit'])
        ->and($ids('One date per line — days she is around.', 'help line'))->toBe(['UT-W5'])
        ->and($ids('Are you sure? This removes it.', 'confirm'))->toBe(['UT-W18'])
        ->and($ids('Error: 422 on member_id.', 'error'))->toBe(['UT-W19'])
        ->and($ids('Follow-ups send a nudge.', 'caption', 'Follow-ups'))->toBe(['UT-W17'])
        ->and($ids('Export a PDF or a CSV of the SLA.', 'caption'))->toBe(['UT-W14'])
        ->and($ids('Upload a PNG or SVG under 2 MB with its access key ID.', 'caption'))->toBe([])
        ->and($ids('CAD', 'placeholder'))->toBe([])
        ->and($ids('You shouldn\'t pick a color that was used previously.', null))->toBe(['UT-W8', 'UT-W11', 'UT-W12'])
        ->and($ids('This is probably a very long sentence that keeps on going with many words until it is well past the limit.', null))->toBe(['UT-W10', 'UT-W6'])
        ->and($ids('Save.', 'action label'))->toBe(['UT-W13'])
        ->and($ids('Sends a reminder', 'help line'))->toBe(['UT-W13'])
        ->and($ids('{{ modal.description }}', 'confirm'))->toBe([])
        ->and($ids('It is waiting as {$waiting->file_name}.', 'error'))->toBe([]);
});

test('ui.wording reads the kind off the Vue slot: an EmptyState line, a Dialog description and a button', function () {
    $long = 'Invoices you send to your clients will all appear in this list once you have sent the first one.';
    $found = polishFindings(UiPolish::WORDING, ['resources/js/pages/A/Page.vue' => "<template>\n<EmptyState title=\"No invoices yet\" body=\"{$long}\" />\n<Button>Send all the invoices now</Button>\n<Field label=\"Name\" description=\"Your full name.\" />\n</template>\n"]);
    expect(array_values(array_unique($found)))->toBe(['resources/js/pages/A/Page.vue:2', 'resources/js/pages/A/Page.vue:3']);
});

test('ui.wording leaves MCP code alone: agents read its descriptions, where an exact format matters', function () {
    expect(polishFindings(UiPolish::WORDING, [
        'app/Mcp/Tools/ListBookings.php' => "<?php\n\$s->string('date')->description('YYYY-MM-DD.');\n",
        'app/Rows.php' => "<?php\n\$a = new Action('View all', \$u, 'get');\n",
    ]))->toBe(['app/Rows.php:2']);
});

test('ui.wording reads a joined PHP string whole, an expression as one placeholder, and skips screen-reader-only text', function () {
    expect(polishFindings(UiPolish::WORDING, [
        'app/Actions/MarkHeld.php' => "<?php\nthrow ValidationException::withMessages(['x' => 'This meeting is already '.\$status.'.']);\n\$t = Toast::success('Saved '.\$this->name(\$a, \$b).' for '.\$team);\n\$e = ValidationException::withMessages(['y' => 'Pick a date '.\$when]);\nthrow ValidationException::withMessages(['z' => 'Choose a '.mb_strtolower(\$subject['noun']).' in this workspace.']);\n",
        'resources/js/pages/A/Page.vue' => "<template>\n<a href=\"x\">Open the PDF <span class=\"sr-only\">(opens in a new tab)</span></a>\n<a href=\"y\">Open every single page now</a>\n</template>\n",
    ]))->toBe(['resources/js/pages/A/Page.vue:3', 'app/Actions/MarkHeld.php:4']);
});

test('ui.wording skips a Filament-only app', function () {
    expect(polishFindings(UiPolish::WORDING, [
        'composer.json' => '{"require":{"filament/filament":"^4.0"}}',
        'resources/js/pages/A/Page.vue' => "<template>\n<p>Please wait</p>\n</template>\n",
    ]))->toBe([]);
});

test('ui.dismiss-placement flags an Alert whose dismiss is not directly before its primary', function () {
    expect(polishFindings(UiPolish::DISMISS_PLACEMENT, [
        'resources/js/pages/A/Page.vue' => "<template>\n<Alert>\n<Button variant=\"ghost\">Dismiss</Button>\n<p>x</p>\n<Button>Add holidays</Button>\n</Alert>\n<Banner>\n<div><Button variant=\"ghost\">Dismiss</Button><Button>Fix</Button></div>\n</Banner>\n<Alert>\n<div><Button>Go</Button><Button variant=\"ghost\">Cancel</Button></div>\n</Alert>\n</template>\n",
    ]))->toBe(['resources/js/pages/A/Page.vue:3', 'resources/js/pages/A/Page.vue:11']);
});

test('ui.breadcrumb-labels flags Create/Add crumbs, Edit-thing crumbs and server-cut titles, not the convention', function () {
    expect(polishFindings(UiPolish::BREADCRUMB_LABELS, [
        'app/routes.php' => "<?php\nWorkspaceRoutes::page(Route::get('new', 'create'), \$full, 'app', 'job.jobs.create', 'Create job', ['app', 'job.jobs.index']);\nWorkspaceRoutes::page(Route::get('new', 'create'), \$full, 'app', 'crew.crews.create', 'New crew', ['app', 'crew.crews.index']);\nWorkspaceRoutes::page(Route::get('{id}/edit', 'edit'), \$full, 'app', 'job.jobs.edit', 'Edit job', ['app', 'job.jobs.show']);\nWorkspaceRoutes::page(Route::get('{id}/edit', 'edit'), \$full, 'app', 'customer.customers.edit', 'Edit', ['app', 'customer.customers.show']);\nWorkspaceRoutes::page(Route::get('', 'edit'), \$full, 'app', 'invoicing.getting-paid.edit', 'Getting paid', ['session-ui', 'workspaces.settings.index']);\nWorkspaceRoutes::page(Route::get('{id}', 'show'), \$full, 'app', 'customer.customers.show', fn (\$r) => Str::limit(\$r->name, 20), ['app', 'customer.customers.index']);\nWorkspaceRoutes::page(Route::get('add', 'create'), \$full, 'app', 'lead.leads.create', 'Add a lead', ['app', 'lead.leads.index']);\n",
    ]))->toBe(['app/routes.php:2', 'app/routes.php:4', 'app/routes.php:7', 'app/routes.php:8']);
});

test('standards:check applies an allowlist count: a repeat past it is a violation', function () {
    $base = sys_get_temp_dir().'/standards-count-'.bin2hex(random_bytes(6));
    mkdir($base.'/app', 0777, true);
    mkdir($base.'/resources/js', 0777, true);
    $label = "\$a = new Action('Add statutory holidays for Ontario', \$u, 'post');\n";
    file_put_contents($base.'/app/Rows.php', "<?php\n".$label.$label);
    $check = 'action label "Add statutory holidays for Ontario" is over 24 characters or 4 words: shorten it to fit one line at 390 px ("Add holidays")';
    $run = fn (int $count): array => array_values(array_filter((new Gate(new Configuration(
        base: $base, classRoots: [], sourceRoots: ['app'], uiRoots: [], uiNamespaces: [], hostNamespaces: [],
        controllerRoots: [], routeRoots: [], controllerSuffix: 'Controller', routeDirectory: 'routes',
        viewModelRoots: [], viewModelBases: [], typedViewModel: '', viewModelSuffix: 'ViewModel',
        pageRoots: [], pageScaffolds: [], placements: [], retired: [], discoveryRoots: [],
        developmentNamespaces: [], safeAttributes: [], mediaTrait: '', mediaInterface: '',
        allowlist: [['rule' => UiPolish::ACTION_LABEL_LENGTH, 'target' => 'app/Rows.php', 'check' => $check, 'reason' => 'x', 'date' => '2026-12-01', 'expires' => '2027-03-01', 'count' => $count]],
        frontendRoots: ['resources/js'], optionalRules: [UiPolish::ACTION_LABEL_LENGTH],
    ), new DateTimeImmutable('2026-12-07')))->run()['violations'], fn (array $v): bool => $v['rule'] === UiPolish::ACTION_LABEL_LENGTH));

    try {
        expect($run(2))->toBe([])
            ->and(array_column($run(1), 'kind'))->toBe(['violation']);
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

test('ui.wording blocks new text without opting in, and a baselined string passes until it changes', function () {
    $base = sys_get_temp_dir().'/standards-wording-'.bin2hex(random_bytes(6));
    mkdir($base.'/app', 0777, true);
    mkdir($base.'/resources/js', 0777, true);
    file_put_contents($base.'/app/Rows.php', "<?php\n\$a = new Action('View all', \$u, 'get');\n");
    $run = fn (array $allowlist): array => array_values(array_filter((new Gate(new Configuration(
        base: $base, classRoots: [], sourceRoots: ['app'], uiRoots: [], uiNamespaces: [], hostNamespaces: [],
        controllerRoots: [], routeRoots: [], controllerSuffix: 'Controller', routeDirectory: 'routes',
        viewModelRoots: [], viewModelBases: [], typedViewModel: '', viewModelSuffix: 'ViewModel',
        pageRoots: [], pageScaffolds: [], placements: [], retired: [], discoveryRoots: [],
        developmentNamespaces: [], safeAttributes: [], mediaTrait: '', mediaInterface: '',
        allowlist: $allowlist, frontendRoots: ['resources/js'],
    ), new DateTimeImmutable('2026-12-24')))->run()['violations'], fn (array $v): bool => $v['rule'] === UiPolish::WORDING));

    try {
        $found = $run([]);
        expect(array_column($found, 'kind'))->toBe(['violation']);
        $entry = ['rule' => UiPolish::WORDING, 'target' => 'app/Rows.php', 'check' => $found[0]['check'], 'reason' => 'baseline', 'date' => '2026-12-24', 'expires' => '2027-03-31'];
        expect($run([$entry]))->toBe([]);
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

test('ui.destructive-confirm flags a destructive one-click button or submit outside a kit confirm, for each reported case', function () {
    $page = fn (string $body): array => ['resources/js/pages/A/Page.vue' => "<template>\n{$body}\n</template>\n"];
    foreach ([
        '<Button @click="disable2fa">Disable 2FA</Button>',
        '<form @submit.prevent="go"><Button type="submit">Regenerate recovery codes</Button></form>',
        '<Button @click="cancelPlan">Cancel plan</Button>',
        '<Button @click="endTalk">End talk</Button>',
        '<button @click="removeLogo">Remove logo</button>',
        '<FormCard submit-label="Revoke token" />',
        '<Button @click="form.delete(url)">Delete</Button>',
        '<Button @click="turnOff">Turn off reminders</Button>',
    ] as $body) {
        expect(polishFindings(UiPolish::DESTRUCTIVE_CONFIRM, $page($body)))->toBe(['resources/js/pages/A/Page.vue:2'], $body);
    }
    foreach ([
        '<Dialog><Button @click="destroy">Delete</Button></Dialog>',
        '<DropdownConfirm label="Remove logo" />',
        '<Button @click="confirmDelete = true">Delete</Button>',
        '<Button @click="close">Cancel</Button>',
        '<Button @click="save">End date</Button>',
        '<Button @click="add">Add holidays</Button>',
        '<Button>Remove</Button>',
        '<dialog ref="confirm"><Button @click="remove">Delete file</Button></dialog>',
        '<FormCard submit-label="Delete account"><template #submit><Dialog variant="danger" @confirm="submit()"><Button>Delete account</Button></Dialog></template></FormCard>',
    ] as $body) {
        expect(polishFindings(UiPolish::DESTRUCTIVE_CONFIRM, $page($body)))->toBe([], $body);
    }

    // A Bakery app's own confirm counts only once the app lists it.
    $sheet = $page('<ConfirmSheet><Button @click="destroy">Delete</Button></ConfirmSheet>');
    expect(polishFindings(UiPolish::DESTRUCTIVE_CONFIRM, $sheet))->toBe(['resources/js/pages/A/Page.vue:2'])
        ->and(polishFindings(UiPolish::DESTRUCTIVE_CONFIRM, $sheet, ['ConfirmSheet']))->toBe([]);
});
