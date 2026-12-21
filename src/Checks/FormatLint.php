<?php

declare(strict_types=1);

namespace Tey\Standards\Checks;

use Tey\Standards\Configuration;

/**
 * Rule `format-lint` (optional): an app with a package.json formats and lints its frontend with the house config (Jasper 2026-11-05:
 * "the vue markup is ugly to read through"), and CI enforces it. Vite+ (`vp check`, Oxfmt and Oxlint) is the house toolchain since Dec 2026; an app
 * that does not depend on vite-plus keeps the Prettier and ESLint path. It checks presence: the scripts, the config and a CI step. For Vite+ it also
 * wants the `fmt` block to sort Tailwind classes (off by default in Oxfmt) and keep htmlWhitespaceSensitivity at its default, css.
 */
final readonly class FormatLint
{
    private const VITE_PLUS_HINT = 'Run vp migrate, put sortTailwindcss: true in the fmt block of vite.config.ts (leave htmlWhitespaceSensitivity at css), add a "check" script running vp check, and run it in CI.';

    private const HINT = 'Copy the house config from tey/starter (.prettierrc, .prettierignore, eslint.config.js, .editorconfig and the format/lint scripts), build the ignore lists from php artisan kit:list, then run npm run format:check and npm run lint:check in CI.';

    public function __construct(private Configuration $config) {}

    /** @return list<array{target: string, check: string, hint?: string}> */
    public function violations(): array
    {
        $base = $this->config->base;
        if (! is_file($base.'/package.json')) {
            return [];
        }
        $package = json_decode((string) file_get_contents($base.'/package.json'), true);
        $scripts = is_array($package) && is_array($package['scripts'] ?? null) ? $package['scripts'] : [];
        $ci = implode("\n", array_map(fn (string $file): string => (string) file_get_contents($file), glob($base.'/.github/workflows/*.{yml,yaml}', GLOB_BRACE) ?: []));

        if (is_array($package) && (isset($package['devDependencies']['vite-plus']) || isset($package['dependencies']['vite-plus']))) {
            return $this->vitePlus($base, $scripts, $ci);
        }

        $violations = [];
        foreach (['format:check' => 'prettier', 'lint:check' => 'eslint'] as $script => $tool) {
            if (! is_string($scripts[$script] ?? null) || ! str_contains($scripts[$script], $tool)) {
                $violations[] = ['target' => 'package.json', 'check' => "package.json has no \"$script\" script running $tool", 'hint' => self::HINT];
            }
        }
        if (glob($base.'/{.prettierrc,.prettierrc.json,.prettierrc.js,.prettierrc.cjs,.prettierrc.mjs,prettier.config.js,prettier.config.mjs}', GLOB_BRACE) === []) {
            $violations[] = ['target' => '.prettierrc', 'check' => 'no Prettier config', 'hint' => self::HINT];
        }
        if (glob($base.'/eslint.config.{js,mjs,cjs,ts}', GLOB_BRACE) === []) {
            $violations[] = ['target' => 'eslint.config.js', 'check' => 'no ESLint flat config', 'hint' => self::HINT];
        }
        foreach (['format:check', 'lint:check'] as $script) {
            if (preg_match('~npm run '.preg_quote($script, '~').'\b~', $ci) !== 1) {
                $violations[] = ['target' => '.github/workflows', 'check' => "CI does not run npm run $script", 'hint' => self::HINT];
            }
        }

        return $violations;
    }

    /**
     * @param  array<array-key, mixed>  $scripts
     * @return list<array{target: string, check: string, hint: string}>
     */
    private function vitePlus(string $base, array $scripts, string $ci): array
    {
        $violations = [];
        $script = array_key_first(array_filter($scripts, fn (mixed $command): bool => is_string($command) && preg_match('/\bvp check\b/', $command) === 1));
        if ($script === null) {
            $violations[] = ['target' => 'package.json', 'check' => 'package.json has no script running vp check', 'hint' => self::VITE_PLUS_HINT];
        }
        $config = self::fmtBlock(implode("\n", array_map(fn (string $file): string => (string) file_get_contents($file), glob($base.'/vite.config.{ts,mts,js,mjs,cjs,cts}', GLOB_BRACE) ?: [])));
        if (preg_match('/\bsortTailwindcss\s*:\s*(true|\{)/', $config) !== 1) {
            $violations[] = ['target' => 'vite.config.ts', 'check' => 'the Vite+ fmt block does not sort Tailwind classes (sortTailwindcss)', 'hint' => self::VITE_PLUS_HINT];
        }
        if (preg_match('/\bhtmlWhitespaceSensitivity\s*:\s*[\'"](strict|ignore)[\'"]/', $config) === 1) {
            $violations[] = ['target' => 'vite.config.ts', 'check' => 'the Vite+ fmt block sets htmlWhitespaceSensitivity to something other than css', 'hint' => self::VITE_PLUS_HINT];
        }
        if (preg_match('/\bvp check\b/', $ci) !== 1 && ($script === null || preg_match('~(npm|pnpm|bun) run '.preg_quote((string) $script, '~').'\b|\bvp run '.preg_quote((string) $script, '~').'\b~', $ci) !== 1)) {
            $violations[] = ['target' => '.github/workflows', 'check' => 'CI does not run vp check', 'hint' => self::VITE_PLUS_HINT];
        }

        return $violations;
    }

    /** The body of the `fmt: { ... }` object in a vite.config source, braces matched; empty when there is none. */
    private static function fmtBlock(string $source): string
    {
        if (preg_match('/\bfmt\s*:\s*\{/', $source, $match, PREG_OFFSET_CAPTURE) !== 1) {
            return '';
        }
        $start = $match[0][1] + strlen($match[0][0]);
        for ($i = $start, $depth = 1; $i < strlen($source); $i++) {
            $depth += $source[$i] === '{' ? 1 : ($source[$i] === '}' ? -1 : 0);
            if ($depth === 0) {
                return substr($source, $start, $i - $start);
            }
        }

        return substr($source, $start);
    }
}
