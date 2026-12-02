<?php

declare(strict_types=1);

use Illuminate\Filesystem\Filesystem;
use PHPUnit\Framework\AssertionFailedError;
use Tey\Standards\Checks\PureTailwind;
use Tey\Standards\Configuration;
use Tey\Standards\Conformance;
use Tey\Standards\Ratchet;

function tailwindConfiguration(string $base, array $allowlist = []): Configuration
{
    return new Configuration(
        base: preg_match('~\A(?:/|[A-Za-z]:[\\\\/])~', $base) === 1 ? $base : dirname(__DIR__).'/fixtures/PureTailwind/'.$base,
        classRoots: ['src' => 'FixtureTailwind'],
        sourceRoots: ['src'],
        uiRoots: ['src/UI'],
        uiNamespaces: ['FixtureTailwind\\UI'],
        hostNamespaces: ['FixtureTailwind'],
        controllerRoots: ['src/Http/Controllers'],
        routeRoots: ['routes'],
        controllerSuffix: 'Controller',
        routeDirectory: 'routes',
        viewModelRoots: ['src/UI'],
        viewModelBases: [],
        typedViewModel: '',
        viewModelSuffix: 'ViewModel',
        pageRoots: ['resources/js/pages'],
        pageScaffolds: [],
        placements: [],
        retired: [],
        discoveryRoots: ['src'],
        developmentNamespaces: ['Pest'],
        safeAttributes: [],
        mediaTrait: 'FixtureTailwind\\MediaBehaviour',
        mediaInterface: 'FixtureTailwind\\MediaContract',
        allowlist: $allowlist,
    );
}

/** @return list<array{target: string, check: string, line?: int}> without hints */
function tailwindFindings(string $case): array
{
    return array_map(fn (array $finding): array => array_diff_key($finding, ['hint' => true]), (new PureTailwind)->violations(tailwindConfiguration($case)));
}

test('[styling.pure-tailwind] a <style> block in a .vue file fails, with its line', function () {
    expect(tailwindFindings('style-block'))->toBe([
        ['target' => 'resources/js/pages/Report.vue', 'check' => 'style block in a .vue file', 'line' => 9],
    ]);
});

test('[styling.pure-tailwind] a static style attribute fails in .vue and Blade templates; a commented-out one does not', function () {
    expect(tailwindFindings('static-style'))->toBe([
        ['target' => 'resources/js/pages/Report.vue', 'check' => 'inline style attribute', 'line' => 3],
        ['target' => 'resources/views/welcome.blade.php', 'check' => 'inline style attribute', 'line' => 3],
    ]);
});

test('[styling.pure-tailwind] a :style binding of custom properties only passes, and so does a Blade style of custom properties', function () {
    expect(tailwindFindings('custom-properties'))->toBe([]);
});

test('[styling.pure-tailwind] a :style binding with a real CSS property, or one it cannot read as custom properties, fails', function () {
    expect(tailwindFindings('real-property'))->toBe([
        ['target' => 'resources/js/pages/Progress.vue', 'check' => ':style binds a CSS property other than a custom property', 'line' => 7],
        ['target' => 'resources/js/pages/Progress.vue', 'check' => ':style binds a CSS property other than a custom property', 'line' => 8],
    ]);
});

test('[styling.pure-tailwind] a conditional :style passes when every branch is custom properties only, {}, undefined or null; one bad or unreadable branch fails', function () {
    $check = ':style binds a CSS property other than a custom property';
    expect(tailwindFindings('conditional-style'))->toBe([
        ['target' => 'resources/js/pages/Avatar.vue', 'check' => $check, 'line' => 12],
        ['target' => 'resources/js/pages/Avatar.vue', 'check' => $check, 'line' => 13],
        ['target' => 'resources/js/pages/Avatar.vue', 'check' => $check, 'line' => 14],
        ['target' => 'resources/js/pages/Avatar.vue', 'check' => $check, 'line' => 15],
        ['target' => 'resources/js/pages/Avatar.vue', 'check' => $check, 'line' => 16],
    ]);
});

test('[styling.pure-tailwind] kit-owned files are skipped: the Kit tree and an unedited file tey/mod records', function () {
    expect(tailwindFindings('kit-owned'))->toBe([]);
});

test('[styling.pure-tailwind] an edited kit-generated file is checked again', function () {
    expect(tailwindFindings('kit-edited'))->toBe([
        ['target' => 'resources/js/pages/Workspace/Page.vue', 'check' => 'inline style attribute', 'line' => 2],
    ]);
});

test('[styling.pure-tailwind] kit 0.18 (no lineage records): resources/css/kit.css is skipped while it equals vendor/tey/kit\'s core stub, and checked once edited', function () {
    $base = dirname(__DIR__).'/.phpunit.cache/kit-css-'.bin2hex(random_bytes(5));
    $stub = ":root {\n    --z-dialog: 50;\n}\n\n.kit-scroll-none {\n    scrollbar-width: none;\n}\n";
    $files = [
        'vendor/tey/kit/resources/features/core/css/kit.css.stub' => $stub,
        'resources/css/kit.css' => $stub,
        'resources/css/app.css' => $stub,
    ];
    foreach ($files as $path => $contents) {
        is_dir(dirname($base.'/'.$path)) || mkdir(dirname($base.'/'.$path), 0777, true);
        file_put_contents($base.'/'.$path, $contents);
    }
    $targets = fn (): array => array_values(array_unique(array_column((new PureTailwind)->violations(tailwindConfiguration($base)), 'target')));
    try {
        // The same bytes under another name are the app's CSS.
        expect($targets())->toBe(['resources/css/app.css']);

        // One changed byte makes it the app's copy.
        file_put_contents($base.'/resources/css/kit.css', str_replace('50', '51', $stub));
        expect($targets())->toBe(['resources/css/app.css', 'resources/css/kit.css']);

        // Line endings are not an edit: a CRLF checkout of either side still matches, and a changed byte under CRLF is still an edit.
        $crlf = str_replace("\n", "\r\n", $stub);
        file_put_contents($base.'/resources/css/kit.css', $crlf);
        expect($targets())->toBe(['resources/css/app.css']);
        file_put_contents($base.'/vendor/tey/kit/resources/features/core/css/kit.css.stub', $crlf);
        file_put_contents($base.'/resources/css/kit.css', $stub);
        expect($targets())->toBe(['resources/css/app.css']);
        file_put_contents($base.'/resources/css/kit.css', str_replace('50', '51', $crlf));
        expect($targets())->toBe(['resources/css/app.css', 'resources/css/kit.css']);

        // Without the package's stub there is nothing to compare against.
        file_put_contents($base.'/resources/css/kit.css', $stub);
        unlink($base.'/vendor/tey/kit/resources/features/core/css/kit.css.stub');
        expect($targets())->toBe(['resources/css/app.css', 'resources/css/kit.css']);
    } finally {
        (new Filesystem)->deleteDirectory($base);
    }
});

test('[styling.pure-tailwind] @font-face passes', function () {
    expect(tailwindFindings('font-face'))->toBe([]);
});

test('[styling.pure-tailwind] Tailwind directives, @theme, @utility, @layer base rules and :root/.dark tokens pass', function () {
    expect(tailwindFindings('theme'))->toBe([]);
});

test('[styling.pure-tailwind] a top-level @source for a module folder passes, quoted either way, with an @import source(none)', function () {
    expect(tailwindFindings('module-source'))->toBe([]);
});

test('[styling.pure-tailwind] a class rule next to a top-level @source still fails', function () {
    expect(tailwindFindings('module-source-class-rule'))->toBe([
        ['target' => 'resources/css/app.css', 'check' => 'custom CSS rule .card', 'line' => 5],
    ]);
});

test('[styling.pure-tailwind] every Tailwind directive passes at the top level, in any argument form', function (string $css) {
    expect(PureTailwind::css($css))->toBe([])
        ->and(PureTailwind::css($css."\n.card { padding: 1rem; }\n"))->toBe([
            ['check' => 'custom CSS rule .card', 'line' => substr_count($css, "\n") + 2, 'hint' => PureTailwind::css(".card { padding: 1rem; }")[0]['hint']],
        ]);
})->with([
    '@source single-quoted' => ["@source '../../app/UI/resources/js';"],
    '@source double-quoted' => ['@source "../vendor/x";'],
    '@source unquoted' => ['@source ../vendor/x;'],
    '@source without semicolon' => ["@source '../../app/UI/resources/js'"],
    '@source glob with braces and /*' => ["@source '../../app/**/*.{js,vue}';"],
    '@source unquoted glob with braces' => ['@source ../app/**/*.{js,vue}'],
    '@source not' => ["@source not '../legacy';"],
    '@source inline' => ['@source inline("underline");'],
    '@import' => ["@import 'tailwindcss';"],
    '@import double-quoted, no semicolon' => ['@import "tailwindcss"'],
    '@import source(none)' => ["@import 'tailwindcss' source(none);"],
    '@import source(path) theme(static)' => ["@import 'tailwindcss' source('../src') theme(static);"],
    '@import url()' => ["@import url('tw-animate-css');"],
    '@plugin' => ["@plugin '@tailwindcss/typography';"],
    '@plugin with options' => ["@plugin 'daisyui' {\n    themes: light --default;\n}"],
    '@custom-variant' => ['@custom-variant dark (&:where(.dark, .dark *));'],
    '@custom-variant block' => ["@custom-variant hocus {\n    &:hover, &:focus { @slot; }\n}"],
    '@config' => ["@config '../../tailwind.config.js';"],
    '@reference' => ['@reference "../app.css";'],
    '@utility' => ["@utility content-auto {\n    content-visibility: auto;\n}"],
    '@layer statement' => ['@layer theme, base, components, utilities;'],
    '@layer base' => ["@layer base {\n    body { margin: 0; }\n}"],
    '@tailwind' => ['@tailwind utilities;'],
    '@charset' => ['@charset "UTF-8";'],
    '@theme' => ["@theme {\n    --color-brand: red;\n}"],
    '@theme inline' => ["@theme inline {\n    --color-brand: var(--brand);\n}"],
]);

test('[styling.pure-tailwind] a CSS class rule fails, as do non-token declarations on :root, class rules in @layer and loose at-rules', function () {
    expect(tailwindFindings('class-rule'))->toBe([
        ['target' => 'resources/css/app.css', 'check' => 'declaration other than a custom property on :root or .dark', 'line' => 5],
        ['target' => 'resources/css/app.css', 'check' => 'custom CSS rule .btn-primary', 'line' => 8],
        ['target' => 'resources/css/app.css', 'check' => 'custom CSS rule .card', 'line' => 13],
        ['target' => 'resources/css/app.css', 'check' => 'at-rule @keyframes outside @theme', 'line' => 16],
    ]);
});

test('[styling.pure-tailwind] Filament theme CSS passes', function () {
    expect(tailwindFindings('filament'))->toBe([])
        ->and(PureTailwind::isFilamentTheme('resources/css/panel.css', "@import '../../vendor/filament/filament/resources/css/theme.css';\n.x { color: red; }"))->toBeTrue()
        ->and(PureTailwind::isFilamentTheme('resources/css/app.css', ".x { color: red; }"))->toBeFalse();
});

test('[styling.pure-tailwind] styleExemptRoots skips PDF and mail views by default, and an app can set its own folders (globs allowed)', function () {
    $finding = fn (string $target): array => ['target' => $target, 'check' => 'inline style attribute', 'line' => 2];
    expect(tailwindFindings('exempt-roots'))->toBe([
        $finding('resources/views/filament/widget.blade.php'),
        $finding('resources/views/pages/home.blade.php'),
    ]);

    $config = new Configuration(...[...get_object_vars(tailwindConfiguration('exempt-roots')), 'styleExemptRoots' => ['resources/views/filament/', 'resources/views/p*']]);
    expect(array_map(fn (array $f): string => $f['target'], (new PureTailwind)->violations($config)))->toBe(['resources/views/mail/welcome.blade.php']);
});

test('[styling.pure-tailwind] fails closed: a file it cannot parse is a finding, not a pass', function () {
    expect(array_map(fn (array $finding): array => [$finding['target'], $finding['check']], tailwindFindings('unparsable')))->toBe([
        ['resources/css/app.css', 'could not parse the file'],
        ['resources/js/pages/Broken.vue', 'could not parse the file'],
    ]);
});

test('[styling.pure-tailwind] fails closed: a file it cannot read is a finding, not a pass', function () {
    $base = sys_get_temp_dir().'/pure-tailwind-'.bin2hex(random_bytes(6));
    mkdir($base.'/resources/css', 0777, true);
    file_put_contents($base.'/resources/css/app.css', ".x { color: red; }\n");
    chmod($base.'/resources/css/app.css', 0000);

    try {
        if (is_readable($base.'/resources/css/app.css')) {
            $this->markTestSkipped('Running as a user that reads mode-0000 files (root); unreadable files cannot be simulated.');
        }
        expect(tailwindFindings($base))->toBe([['target' => 'resources/css/app.css', 'check' => 'could not read the file']]);
    } finally {
        chmod($base.'/resources/css/app.css', 0644);
        (new Filesystem)->deleteDirectory($base);
    }
});

test('[styling.pure-tailwind] an allowlist entry needs a reason and an expiry; a complete one permits exactly its finding', function () {
    $entry = ['rule' => PureTailwind::RULE, 'target' => 'resources/js/pages/Report.vue', 'check' => 'style block in a .vue file', 'date' => '2026-10-29'];

    expect(fn () => new Ratchet([$entry]))->toThrow(InvalidArgumentException::class, 'non-empty [reason]')
        ->and(fn () => new Ratchet([[...$entry, 'reason' => ' ', 'expires' => '2099-12-31']]))->toThrow(InvalidArgumentException::class, 'non-empty [reason]')
        ->and(fn () => (new Conformance(tailwindConfiguration('style-block', [[...$entry, 'reason' => 'legacy print view']])))->assert(PureTailwind::RULE))
        ->toThrow(AssertionFailedError::class, 'exception has no expiry');

    (new Conformance(tailwindConfiguration('style-block', [[...$entry, 'reason' => 'legacy print view', 'expires' => '2099-12-31']])))->assert(PureTailwind::RULE);
    expect(fn () => (new Conformance(tailwindConfiguration('static-style', [[...$entry, 'reason' => 'legacy print view', 'expires' => '2099-12-31']])))->assert(PureTailwind::RULE))
        ->toThrow(AssertionFailedError::class, 'violation: resources/js/pages/Report.vue | inline style attribute');
});

test('[styling.pure-tailwind] the rule is registered as a required conformance rule', function () {
    expect(Conformance::TESTS)->toHaveKey(PureTailwind::RULE)
        ->and(Tey\Standards\Enforcement\Gate::OPTIONAL)->not->toContain(PureTailwind::RULE);
});

test('[styling.pure-tailwind] the package generators emit no styling the rule rejects', function () {
    $stubs = dirname(__DIR__).'/resources/stubs';
    $checked = 0;

    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($stubs, FilesystemIterator::SKIP_DOTS)) as $file) {
        $name = $file->getFilename();
        $source = (string) file_get_contents($file->getPathname());
        $findings = match (true) {
            str_contains($name, '.vue') => PureTailwind::vue($source),
            str_contains($name, '.blade') => PureTailwind::blade($source),
            str_contains($name, '.css') => PureTailwind::css($source),
            default => null,
        };
        if ($findings !== null) {
            $checked++;
            expect($findings)->toBe([], $file->getPathname());
        }
    }

    expect($checked)->toBeGreaterThan(0);
});
