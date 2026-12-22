<?php

declare(strict_types=1);

namespace Tey\Standards\Enforcement;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tey\Standards\Configuration;
use Tey\Standards\Conformance;

/**
 * The settings standardization, page by page: every settings page (a .vue file under a `pages/.../settings/` folder, any case, or a page a
 * controller on a `settings/...` route renders) with the
 * findings the settings rules report on it. A page with none is up to date. How many form cards a page holds is a judgment call (Jasper,
 * 2026-12-21), so no rule here counts them.
 */
final readonly class SettingsReport
{
    /** The rules the settings frame answers to (KIT-SettingsFrame, FRM-15 and the ui.* rules settings pages use). */
    public const RULES = [
        'ui.module-settings-layout', 'ui.hand-list', 'ui.hand-dl', 'ui.raw-controls', 'ui.hand-error', 'ui.destructive-confirm',
        'ui.one-primary', 'ui.connection-card', 'ui.menu-icons',
    ];

    public function __construct(private Configuration $config) {}

    /** @return array<string, list<array{rule: string, line: ?int, check: string}>> settings page => its findings, pages sorted */
    public function pages(): array
    {
        $pages = array_fill_keys($this->settingsPages(), []);
        // The rules read only the configured frontend roots; an app with module pages outside them (Bluecone sets no frontendRoots)
        // would get every settings page reported clean, so the report also scans the app's page roots.
        $roots = $this->config->frontendRoots ?? array_values(array_filter(['resources/js', ...$this->config->uiRoots], fn (string $root): bool => (glob($this->config->base.'/'.$root, GLOB_ONLYDIR) ?: []) !== []));
        $roots = array_values(array_unique([...$roots, ...$this->config->pageRoots]));
        $conformance = new Conformance(new Configuration(...array_replace(get_object_vars($this->config), ['frontendRoots' => $roots])));

        foreach (self::RULES as $rule) {
            foreach ($conformance->violations($rule) as $violation) {
                $target = (string) ($violation['target'] ?? '');
                foreach (array_keys($pages) as $page) {
                    // ui.module-settings-layout reports the frontend entry; it covers every module settings page.
                    $module = preg_match('~(?:^|/)Modules/([^/]+)/~', $page, $match) === 1 ? $match[1] : null;
                    if ($target === $page || ($rule === 'ui.module-settings-layout' && $module !== null && str_contains((string) ($violation['check'] ?? ''), $module.'::settings'))) {
                        $pages[$page][] = ['rule' => $rule, 'line' => isset($violation['line']) ? (int) $violation['line'] : null, 'check' => (string) ($violation['check'] ?? '')];
                    }
                }
            }
        }

        return $pages;
    }

    /** @return list<string> */
    private function settingsPages(): array
    {
        $base = rtrim(str_replace('\\', '/', $this->config->base), '/');
        $roots = array_unique([...($this->config->frontendRoots ?? []), 'resources/js', 'app/Modules']);
        $found = [];

        foreach ($roots as $root) {
            foreach (glob($base.'/'.$root, GLOB_ONLYDIR) ?: [] as $directory) {
                foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)) as $file) {
                    // Windows paths use backslashes; pages are reported with forward slashes, as the rules report their targets.
                    $path = substr(str_replace('\\', '/', $file->getPathname()), strlen($base) + 1);
                    if ($file->getExtension() === 'vue' && ! str_contains($path, 'node_modules/') && preg_match('~/pages/(?:[^/]+/)*settings/~i', '/'.$path) === 1) {
                        $found[$path] = true;
                    }
                }
            }
        }
        foreach ($this->routedPages($base) as $path) {
            $found[$path] = true;
        }
        $pages = array_keys($found);
        sort($pages);

        return $pages;
    }

    /**
     * Pages a settings route renders, wherever they live: kit apps register settings sections whose routes sit under `settings/...`
     * (Bluecone's `app/Modules/<Module>/routes/*.php`), and their controllers render `Module::Name/Page` from module pages folders.
     *
     * @return list<string>
     */
    private function routedPages(string $base): array
    {
        $php = [];
        foreach (['app', 'routes', 'modules'] as $root) {
            if (is_dir($base.'/'.$root)) {
                foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($base.'/'.$root, FilesystemIterator::SKIP_DOTS)) as $file) {
                    if ($file->getExtension() === 'php') {
                        $php[str_replace('\\', '/', $file->getPathname())] = (string) file_get_contents($file->getPathname());
                    }
                }
            }
        }
        // Controllers a settings route names: a Route::controller(X::class) group prefixed settings/..., or [X::class, ...] on a settings/ line.
        $controllers = [];
        foreach ($php as $source) {
            preg_match_all('~Route::controller\(\s*\\\\?([\w\\\\]+)::class\s*\)\s*->\s*prefix\(\s*[\'"]/?(?:[^\'"]*/)?settings[/\'"]~', $source, $groups);
            preg_match_all('~[\'"]/?(?:[^\'"\n]*/)?settings/[^\'"\n]*[\'"][^\n]*?\[\s*\\\\?([\w\\\\]+)::class~', $source, $lines);
            foreach ([...($groups[1] ?? []), ...($lines[1] ?? [])] as $class) {
                $controllers[substr((string) strrchr('\\'.$class, '\\'), 1)] = true;
            }
        }
        $pages = [];
        foreach ($php as $path => $source) {
            if (! isset($controllers[basename($path, '.php')])) {
                continue;
            }
            preg_match_all('~Inertia::render\(\s*[\'"](?:([A-Za-z0-9_]+)::)?([A-Za-z0-9_/.-]+)[\'"]~', $source, $renders, PREG_SET_ORDER);
            foreach ($renders as [, $module, $page]) {
                $candidates = $module !== '' ? ["app/Modules/{$module}/resources/js/pages/{$page}.vue", "modules/{$module}/resources/js/pages/{$page}.vue"] : ["resources/js/pages/{$page}.vue", "resources/js/Pages/{$page}.vue"];
                foreach ($candidates as $candidate) {
                    if (is_file($base.'/'.$candidate)) {
                        $pages[] = $candidate;
                    }
                }
            }
        }

        return $pages;
    }
}
