<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use Tey\Standards\Checks\HandRolled;
use Tey\Standards\Configuration;
use Tey\Standards\Conformance;
use Tey\Standards\Enforcement\Gate;

/**
 * @param  array<string, string>  $files  project-relative path => contents
 * @param  list<string>  $roots
 */
function handRolledFindings(string $rule, array $files, array $roots = ['resources/js']): array
{
    $base = sys_get_temp_dir().'/standards-hand-rolled-'.bin2hex(random_bytes(6));
    foreach ($files as $path => $body) {
        is_dir(dirname($base.'/'.$path)) || mkdir(dirname($base.'/'.$path), 0777, true);
        file_put_contents($base.'/'.$path, $body);
    }
    is_dir($base.'/app') || mkdir($base.'/app', 0777, true);

    try {
        $found = array_map(fn (array $v): string => $v['target'].':'.$v['line'],
            (new Conformance(new Configuration(
                base: $base, classRoots: [], sourceRoots: ['app'], uiRoots: [], uiNamespaces: [], hostNamespaces: [],
                controllerRoots: [], routeRoots: [], controllerSuffix: 'Controller', routeDirectory: 'routes',
                viewModelRoots: [], viewModelBases: [], typedViewModel: '', viewModelSuffix: 'ViewModel',
                pageRoots: [], pageScaffolds: [], placements: [], retired: [], discoveryRoots: [],
                developmentNamespaces: [], safeAttributes: [], mediaTrait: '', mediaInterface: '',
                frontendRoots: $roots,
            )))->violations($rule));
        sort($found);

        return $found;
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
}

test('the hand-rolled rules are registered and advisory until opted in', function () {
    expect(Gate::ADVISORY)->toContain(...HandRolled::RULES)
        ->and(array_keys(Conformance::TESTS))->toContain(...HandRolled::RULES);
});

test('ui.hand-list flags a divide-y list of rows, not one row, another divider or the kit List', function () {
    expect(handRolledFindings(HandRolled::LIST, [
        'resources/js/pages/Clients.vue' => <<<'VUE'
            <template>
              <ul class="divide-y divide-border">
                <li v-for="client in clients" :key="client.id">{{ client.name }}</li>
              </ul>
              <div class="md:divide-y">
                <div>Ana</div>
                <div>Zed</div>
              </div>
              <div class="divide-y"><p>Only one</p></div>
              <ul class="divide-x"><li>a</li><li>b</li></ul>
              <List><ListRow v-for="c in clients" :key="c.id" :title="c.name" /></List>
            </template>
            VUE,
        'resources/js/components/Rows.vue' => <<<'VUE'
            <template>
              <ol class="divide-y">
                <template v-for="row in rows" :key="row.id"><li>{{ row.name }}</li></template>
              </ol>
            </template>
            VUE,
    ]))->toBe(['resources/js/components/Rows.vue:2', 'resources/js/pages/Clients.vue:2', 'resources/js/pages/Clients.vue:5']);
});

test('ui.hand-card flags a rounded bordered bg-card padded panel, not one missing a part or the kit Card', function () {
    expect(handRolledFindings(HandRolled::CARD, [
        'resources/js/pages/Show.vue' => <<<'VUE'
            <template>
              <div class="rounded-lg border bg-card p-6 shadow-sm">Totals</div>
              <section class="rounded border bg-card px-4 py-3">Notes</section>
              <div class="rounded-lg border bg-card">No padding</div>
              <div class="rounded-lg border-b bg-card p-4">A divider, not a frame</div>
              <div class="rounded-lg border bg-muted p-4">Another ground</div>
              <span class="rounded border bg-card p-1">Inline</span>
              <Card class="p-4">Kit</Card>
            </template>
            VUE,
    ]))->toBe(['resources/js/pages/Show.vue:2', 'resources/js/pages/Show.vue:3']);
});

test('ui.hand-dl flags a dl grid of terms and values, on the dl or its rows, not a stacked dl', function () {
    expect(handRolledFindings(HandRolled::DL, [
        'resources/js/pages/Member.vue' => <<<'VUE'
            <template>
              <dl class="grid grid-cols-2 gap-2">
                <dt>Email</dt><dd>{{ member.email }}</dd>
              </dl>
              <dl class="divide-y">
                <div class="grid grid-cols-3 py-2"><dt>Plan</dt><dd>{{ member.plan }}</dd></div>
              </dl>
              <dl class="space-y-2"><dt>Since</dt><dd>2024</dd></dl>
              <DescriptionList :items="items" />
            </template>
            VUE,
    ]))->toBe(['resources/js/pages/Member.vue:2', 'resources/js/pages/Member.vue:5']);
});

test('ui.hand-error flags a text-destructive p showing errors outside Field, FormError or Alert, not other destructive text', function () {
    expect(handRolledFindings(HandRolled::ERROR, [
        'resources/js/pages/Join.vue' => <<<'VUE'
            <template>
              <input v-model="form.email" />
              <p v-if="form.errors.email" class="mt-1 text-sm text-destructive">{{ form.errors.email }}</p>
              <p class="text-destructive">{{ errors?.name }}</p>
              <p class="text-destructive" v-text="errors['company']" />
              <Field label="Phone" :error="form.errors.phone">
                <p class="text-destructive">{{ form.errors.phone }}</p>
              </Field>
              <Alert tone="danger"><p class="text-destructive">{{ form.errors._form }}</p></Alert>
              <FormError><p class="text-destructive">{{ form.errors.payment }}</p></FormError>
              <p class="text-destructive">This cannot be undone.</p>
              <span class="text-destructive">{{ form.errors.name }}</span>
            </template>
            VUE,
    ]))->toBe(['resources/js/pages/Join.vue:3', 'resources/js/pages/Join.vue:4', 'resources/js/pages/Join.vue:5']);
});

test('ui.raw-controls suggests ImageChoice for a pressed button around an image, static or bound, and Button otherwise', function () {
    $base = sys_get_temp_dir().'/standards-imagechoice-'.bin2hex(random_bytes(4));
    mkdir($base.'/resources/js/pages', 0777, true);
    file_put_contents($base.'/resources/js/pages/Theme.vue', <<<'VUE'
        <template>
          <button aria-pressed="true"><img src="a.png" alt="A" /></button>
          <button :aria-pressed="picked === 'b'"><span><img src="b.png" alt="B" /></span></button>
          <button><img src="c.png" alt="C" /></button>
          <button aria-pressed="false">Bold</button>
        </template>
        VUE);
    try {
        $config = new Configuration(...array_replace(get_object_vars(fixtureConfiguration('Good')), ['base' => $base, 'frontendRoots' => ['resources/js']]));
        $checks = array_column((new Conformance($config))->violations(HandRolled::RAW_CONTROLS), 'check');
        expect(array_map(fn (string $c): bool => str_contains($c, 'ImageChoice'), $checks))->toBe([true, true, false, false]);
    } finally {
        (new Illuminate\Filesystem\Filesystem)->deleteDirectory($base);
    }
});

test('in a Bakery-built app (bakery.json) the fix names the Bakery\'s part, and the Bakery\'s own generated files are not findings', function () {
    $base = sys_get_temp_dir().'/standards-bakery-'.bin2hex(random_bytes(4));
    mkdir($base.'/resources/js/pages', 0777, true);
    mkdir($base.'/resources/js/components/page', 0777, true);
    $card = "<template>\n  <div class=\"rounded-lg border bg-card p-4\">x</div>\n</template>\n";
    file_put_contents($base.'/resources/js/pages/Home.vue', $card);
    file_put_contents($base.'/resources/js/components/page/Card.vue', $card);
    $checks = function () use ($base): array {
        $config = new Configuration(...array_replace(get_object_vars(fixtureConfiguration('Good')), ['base' => $base, 'frontendRoots' => ['resources/js']]));

        return array_map(fn (array $v): string => $v['target'].' '.substr($v['check'], strpos($v['check'], 'use ')), (new Conformance($config))->violations(HandRolled::CARD));
    };
    try {
        expect($checks())->toBe([
            "resources/js/components/page/Card.vue use the kit's Card or Surface",
            "resources/js/pages/Home.vue use the kit's Card or Surface",
        ]);
        file_put_contents($base.'/bakery.json', '{"bakery":"0.75.0","recipes":{}}');
        expect($checks())->toBe(["resources/js/pages/Home.vue use the Bakery's Card"]);
    } finally {
        (new Illuminate\Filesystem\Filesystem)->deleteDirectory($base);
    }
});

test('ui.raw-controls flags raw controls in any pages folder, module pages too, but not a hidden input or a component', function () {
    $page = <<<'VUE'
        <template>
          <form>
            <input type="hidden" name="token" :value="token" />
            <label for="name">Name</label>
            <input id="name" v-model="form.name" />
            <select v-model="form.plan"><option>Basic</option></select>
            <textarea v-model="form.notes" />
            <button type="submit">Save</button>
            <Input v-model="form.email" />
            <Button>Kit</Button>
          </form>
        </template>
        VUE;

    expect(handRolledFindings(HandRolled::RAW_CONTROLS, [
        'resources/js/pages/Contact.vue' => $page,
        'app/Modules/Booking/resources/js/pages/Public/Book.vue' => '<template><button @click="book">Book</button></template>',
        'resources/js/components/RawButton.vue' => '<template><button><slot /></button></template>',
    ], ['resources/js', 'app/Modules']))->toBe([
        'app/Modules/Booking/resources/js/pages/Public/Book.vue:1',
        'resources/js/pages/Contact.vue:4',
        'resources/js/pages/Contact.vue:5',
        'resources/js/pages/Contact.vue:6',
        'resources/js/pages/Contact.vue:7',
        'resources/js/pages/Contact.vue:8',
    ]);
});

test('ui.connection-card flags a FormCard replacing a saved key with no ConnectionCard, and is advisory', function () {
    $card = '<FormCard submit-label="Replace key"><Field label="API key"><Input v-model="form.key" /></Field></FormCard>';
    expect(handRolledFindings('ui.connection-card', ['resources/js/pages/Keys/Page.vue' => "<template>\n  {$card}\n</template>\n"]))->toBe(['resources/js/pages/Keys/Page.vue:2'])
        ->and(handRolledFindings('ui.connection-card', ['resources/js/pages/Keys/Page.vue' => "<template>\n  <FormCard :submit=\"{ label: 'Update connection' }\" />\n</template>\n"]))->toBe(['resources/js/pages/Keys/Page.vue:2'])
        ->and(handRolledFindings('ui.connection-card', ['resources/js/pages/Keys/Page.vue' => "<template>\n  <ConnectionCard />\n  {$card}\n</template>\n"]))->toBe([])
        ->and(handRolledFindings('ui.connection-card', ['resources/js/pages/Profile/Page.vue' => "<template>\n  <FormCard submit-label=\"Update profile\"><Input v-model=\"form.name\" /></FormCard>\n</template>\n"]))->toBe([])
        ->and(handRolledFindings('ui.connection-card', ['resources/js/pages/Account/Password/Page.vue' => "<template>\n  <FormCard submit-label=\"Update password\"><Field label=\"Current password\"><Input v-model=\"form.current_password\" /></Field><Field label=\"New password\"><Input v-model=\"form.password\" /></Field></FormCard>\n</template>\n"]))->toBe([])
        ->and(handRolledFindings('ui.connection-card', ['resources/js/pages/Mail/Page.vue' => "<template>\n  <FormCard submit-label=\"Update password\"><Field label=\"SMTP password\"><Input v-model=\"form.smtp_password\" /></Field></FormCard>\n</template>\n"]))->toBe(['resources/js/pages/Mail/Page.vue:2'])
        ->and(Gate::ADVISORY)->toContain('ui.connection-card');
});

test('ui.connection-card reads every string in a bound submit-label, and finds the credential in the card\'s fields ([L] Bluecone)', function () {
    $slack = "<template>\n  <FormCard :submit-label=\"username ? 'Replace token' : 'Connect'\"><Field label=\"Bot token\"><Input v-model=\"form.token\" /></Field></FormCard>\n</template>\n";
    $telegram = "<template>\n  <FormCard :submit-label=\"clientId ? 'Replace' : 'Save'\"><Field label=\"Client secret\"><Input v-model=\"form.secret\" /></Field></FormCard>\n</template>\n";
    $profile = "<template>\n  <FormCard :submit-label=\"saved ? 'Update' : 'Save'\"><Field label=\"Name\"><Input v-model=\"form.name\" /></Field></FormCard>\n</template>\n";
    expect(handRolledFindings('ui.connection-card', ['resources/js/pages/Slack/Page.vue' => $slack, 'resources/js/pages/Telegram/Page.vue' => $telegram, 'resources/js/pages/Profile/Page.vue' => $profile]))
        ->toBe(['resources/js/pages/Slack/Page.vue:2', 'resources/js/pages/Telegram/Page.vue:2']);
});

test('the settings report lists every settings page with what the settings rules find on it, and nothing else', function () {
    $base = sys_get_temp_dir().'/standards-settings-'.bin2hex(random_bytes(6));
    $files = [
        'resources/js/pages/settings/Profile/Page.vue' => "<template>\n  <List><ListRow>Name</ListRow></List>\n</template>\n",
        'resources/js/pages/settings/Members/Page.vue' => "<template>\n  <ul class=\"divide-y\"><li>a</li><li>b</li></ul>\n</template>\n",
        'resources/js/pages/Jobs/Index/Page.vue' => "<template>\n  <ul class=\"divide-y\"><li>a</li><li>b</li></ul>\n</template>\n",
    ];
    foreach ($files as $path => $body) {
        is_dir(dirname($base.'/'.$path)) || mkdir(dirname($base.'/'.$path), 0777, true);
        file_put_contents($base.'/'.$path, $body);
    }
    mkdir($base.'/app', 0777, true);
    try {
        $pages = (new Tey\Standards\Enforcement\SettingsReport(new Configuration(...array_replace(get_object_vars(fixtureConfiguration('Good')), ['base' => $base, 'frontendRoots' => ['resources/js']]))))->pages();
        expect(array_keys($pages))->toBe(['resources/js/pages/settings/Members/Page.vue', 'resources/js/pages/settings/Profile/Page.vue'])
            ->and(array_column($pages['resources/js/pages/settings/Members/Page.vue'], 'rule'))->toContain('ui.hand-list')
            ->and($pages['resources/js/pages/settings/Profile/Page.vue'])->toBe([]);
    } finally {
        (new Illuminate\Filesystem\Filesystem)->deleteDirectory($base);
    }
});

test('the settings report finds a module page a settings route renders, not only pages in a settings folder ([L] Bluecone)', function () {
    $base = sys_get_temp_dir().'/standards-settings-routed-'.bin2hex(random_bytes(6));
    $files = [
        'app/Modules/Estimating/routes/price-list.php' => "<?php\nRoute::controller(PriceListController::class)->prefix('settings/price-list')->group(fn () => Route::get('/', 'show'));\n",
        'app/Modules/Estimating/Http/Controllers/PriceListController.php' => "<?php\nclass PriceListController { public function show() { return Inertia::render('Estimating::PriceList/Page', []); } }\n",
        'app/Modules/Estimating/Http/Controllers/JobsController.php' => "<?php\nclass JobsController { public function index() { return Inertia::render('Estimating::Jobs/Page', []); } }\n",
        'app/Modules/Estimating/resources/js/pages/PriceList/Page.vue' => "<template>\n  <ul class=\"divide-y\"><li>a</li><li>b</li></ul>\n</template>\n",
        'app/Modules/Estimating/resources/js/pages/Jobs/Page.vue' => "<template>\n  <p>Jobs</p>\n</template>\n",
    ];
    foreach ($files as $path => $body) {
        is_dir(dirname($base.'/'.$path)) || mkdir(dirname($base.'/'.$path), 0777, true);
        file_put_contents($base.'/'.$path, $body);
    }
    try {
        $pages = (new Tey\Standards\Enforcement\SettingsReport(new Configuration(...array_replace(get_object_vars(fixtureConfiguration('Good')), ['base' => $base, 'frontendRoots' => null, 'uiRoots' => [], 'pageRoots' => ['app/Modules/*/resources/js/pages']]))))->pages();
        expect(array_keys($pages))->toBe(['app/Modules/Estimating/resources/js/pages/PriceList/Page.vue'])
            ->and(array_column($pages['app/Modules/Estimating/resources/js/pages/PriceList/Page.vue'], 'rule'))->toContain('ui.hand-list');
    } finally {
        (new Illuminate\Filesystem\Filesystem)->deleteDirectory($base);
    }
});

test('ui.hand-list flags a divide-y dl of rows, not a stacked dl without dividers ([L] Bluecone)', function () {
    $rows = '<div><dt>Wix</dt><dd>a</dd></div><div><dt>WPForms</dt><dd>b</dd></div>';
    expect(handRolledFindings('ui.hand-list', ['resources/js/pages/Form/Page.vue' => "<template>\n  <dl class=\"flex flex-col divide-y\">{$rows}</dl>\n</template>\n"]))->toBe(['resources/js/pages/Form/Page.vue:2'])
        ->and(handRolledFindings('ui.hand-list', ['resources/js/pages/Form/Page.vue' => "<template>\n  <dl class=\"flex flex-col gap-2\">{$rows}</dl>\n</template>\n"]))->toBe([]);
});
