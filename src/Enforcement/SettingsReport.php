<?php

declare(strict_types=1);

namespace Tey\Standards\Enforcement;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tey\Standards\Configuration;
use Tey\Standards\Conformance;

/**
 * The settings standardization, page by page: every settings page (a .vue file under a `pages/.../settings/` folder, any case) with the
 * findings the settings rules report on it. A page with none is up to date. How many form cards a page holds is a judgment call (Jasper,
 * 2026-12-21), so no rule here counts them.
 */
final readonly class SettingsReport
{
    /** The rules the settings frame answers to (KIT-SettingsFrame, FRM-15 and the ui.* rules settings pages use). */
    public const RULES = [
        'ui.module-settings-layout', 'ui.hand-list', 'ui.raw-controls', 'ui.hand-error', 'ui.destructive-confirm',
        'ui.one-primary', 'ui.connection-card', 'ui.menu-icons',
    ];

    public function __construct(private Configuration $config) {}

    /** @return array<string, list<array{rule: string, line: ?int, check: string}>> settings page => its findings, pages sorted */
    public function pages(): array
    {
        $pages = array_fill_keys($this->settingsPages(), []);
        $conformance = new Conformance($this->config);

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
        $pages = array_keys($found);
        sort($pages);

        return $pages;
    }
}
