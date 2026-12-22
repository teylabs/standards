<?php

declare(strict_types=1);

namespace Tey\Standards\Enforcement;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;

/** `standards:settings`: each settings page and what the settings rules still find on it. Exit 0 always (a report, not a gate). */
final class SettingsCommand extends Command
{
    public $signature = 'standards:settings {--json : Write the report as JSON} {--behind : List only the pages with findings}';

    public $description = 'List every settings page and which settings rules it falls short of';

    public function handle(Repository $config): int
    {
        $base = $this->laravel->basePath();
        $configuration = CheckReport::configuration($base, (string) $config->get('standards.configuration', 'tests/Arch/configuration.php'));
        $pages = (new SettingsReport($configuration))->pages();
        $total = count($pages);
        $behind = count(array_filter($pages, fn (array $findings): bool => $findings !== []));
        if ($this->option('behind')) {
            $pages = array_filter($pages, fn (array $findings): bool => $findings !== []);
        }

        if ($this->option('json')) {
            $this->line(json_encode(['rules' => SettingsReport::RULES, 'pages' => $pages], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

            return self::SUCCESS;
        }

        foreach ($pages as $page => $findings) {
            $this->line(($findings === [] ? '<fg=green>up to date</>  ' : '<fg=yellow>behind</>      ').$page);
            foreach ($findings as $finding) {
                $this->line('    ['.$finding['rule'].']'.($finding['line'] !== null ? ' line '.$finding['line'] : '').': '.$finding['check']);
            }
        }
        $this->line($total.' settings pages, '.$behind.' behind. Also review by hand: the 390px UI gate on every settings page and modal, and the settings frame (KIT-SettingsFrame).');

        return self::SUCCESS;
    }
}
