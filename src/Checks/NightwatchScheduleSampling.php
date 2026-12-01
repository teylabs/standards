<?php

declare(strict_types=1);

namespace Tey\Standards\Checks;

use Tey\Standards\Configuration;

/**
 * A scheduled task that runs every minute or more often, in an app with laravel/nightwatch, without per-task sampling or ignoring for that task
 * (Jasper, Dec 1). Nightwatch samples scheduled tasks at 1.0, so an every-minute check records every run: Fleetbox's November flood was about
 * 930k events a day from such tasks. Per-task means, in the task's own statement: `->tap(Sample::rate(0.01))` or `Sample::never()`
 * (Laravel\Nightwatch\Console\Sample), or `Nightwatch::ignore(...)`, `Nightwatch::dontSample()` or `Nightwatch::sample(...)` inside it.
 * Static, per `Schedule::`/`$schedule->` statement. Advisory. The global sampling defaults are not judged.
 */
final class NightwatchScheduleSampling
{
    private const FREQUENT = '/->(?:everyMinute|every(?:Second|TwoSeconds|FiveSeconds|TenSeconds|FifteenSeconds|TwentySeconds|ThirtySeconds))\s*\(|->cron\(\s*[\'"]\*\s+\*\s+\*\s+\*\s+\*[\'"]/';

    private const PER_TASK = '/\bSample::(?:rate|never)\s*\(|Nightwatch::(?:ignore|dontSample|sample)\s*\(/';

    /** @return list<array{target: string, check: string}> */
    public function violations(Configuration $config): array
    {
        $composer = json_decode(is_file($config->base.'/composer.json') ? (string) file_get_contents($config->base.'/composer.json') : '', true);
        if (! is_array($composer) || ! isset($composer['require']['laravel/nightwatch']) && ! isset($composer['require-dev']['laravel/nightwatch'])) {
            return [];
        }
        $violations = [];
        foreach (['routes/console.php', 'app/Console/Kernel.php', 'bootstrap/app.php'] as $file) {
            if (! is_file($config->base.'/'.$file)) {
                continue;
            }
            $php = (string) file_get_contents($config->base.'/'.$file);
            preg_match_all('/(?:Schedule::|\$schedule->)(?:command|call|job|exec)\s*\(/', $php, $starts, PREG_OFFSET_CAPTURE);
            foreach ($starts[0] as [, $offset]) {
                $statement = self::statement($php, $offset);
                if (preg_match(self::FREQUENT, $statement) === 1 && preg_match(self::PER_TASK, $statement) !== 1) {
                    $line = substr_count(substr($php, 0, $offset), "\n") + 1;
                    $what = preg_match('/^[\w:$>-]+\(\s*([\'"])([^\'"]+)\1/', $statement, $m) ? $m[2] : 'a closure';
                    $violations[] = ['target' => $file, 'check' => "line {$line}: {$what} runs every minute or more often with no per-task Nightwatch sampling: add ->tap(Sample::rate(0.01)) (Laravel\\Nightwatch\\Console\\Sample), or wrap its body in Nightwatch::ignore()"];
                }
            }
        }

        return $violations;
    }

    /** From $offset to the `;` that ends the statement, skipping strings and nested brackets. */
    private static function statement(string $php, int $offset): string
    {
        $depth = 0;
        $quote = null;
        for ($i = $offset, $n = strlen($php); $i < $n; $i++) {
            $c = $php[$i];
            if ($quote !== null) {
                if ($c === '\\') {
                    $i++;
                } elseif ($c === $quote) {
                    $quote = null;
                }
            } elseif ($c === '\'' || $c === '"') {
                $quote = $c;
            } elseif ($c === '(' || $c === '[' || $c === '{') {
                $depth++;
            } elseif ($c === ')' || $c === ']' || $c === '}') {
                $depth--;
            } elseif ($c === ';' && $depth <= 0) {
                return substr($php, $offset, $i - $offset);
            }
        }

        return substr($php, $offset);
    }
}
