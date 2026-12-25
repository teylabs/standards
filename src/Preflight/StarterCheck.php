<?php

declare(strict_types=1);

namespace Tey\Standards\Preflight;

use Illuminate\Contracts\Config\Repository;
use InvalidArgumentException;

/**
 * The turn-key starter's defaults (Jasper, Nov 27): queue timeouts, performance defaults and Telescope's setup. Each reads config and the
 * repository statically, fails closed (an unreadable worker command, gate or filter is a failure, not a pass) and names its fix. Advisory
 * level, like every new check group, so a minor bump never turns CI red; parts marked advisory below only warn.
 */
final readonly class StarterCheck implements Check
{
    public const NAMES = ['queue.config', 'perf.defaults', 'telescope.config'];

    /** The reference worker (starter#181). */
    private const WORKER = '`php artisan queue:work --timeout=85 --tries=3 --backoff=10,60,300 --max-jobs=500 --max-time=3600`, with retry_after 180';

    private const CLOUD_FLEX_TIMEOUT = 85;

    private const PAGE_QUERIES = 45;

    private const TELESCOPE_TABLES = ['telescope_entries', 'telescope_entries_tags', 'telescope_monitoring'];

    public function __construct(private string $check, private Repository $config, private string $base) {}

    public function name(): string
    {
        return $this->check;
    }

    public function level(): Level
    {
        return Level::Advisory;
    }

    public function needsSecrets(): bool
    {
        return false;
    }

    public function run(): Result
    {
        if (! $this->requires('tey/kit')) {
            return Result::pass('Not applicable: the app does not require tey/kit (the starter stack).');
        }

        [$fails, $warns, $ok] = match ($this->check) {
            'queue.config' => $this->queueResult(),
            'perf.defaults' => $this->perf(),
            'telescope.config' => $this->telescope(),
            default => throw new InvalidArgumentException('Unknown starter check: '.$this->check),
        };

        if ($fails !== []) {
            return Result::fail(implode(' ', [...$fails, ...$warns]));
        }

        return $warns !== [] ? Result::warn(implode(' ', $warns)) : Result::pass($ok);
    }

    /** @return array{0: list<string>, 1: list<string>, 2: string} */
    private function queueResult(): array
    {
        $fails = $warns = [];
        foreach ($this->queueReport()['checks'] as $check) {
            if ($check['status'] === 'fail') {
                $fails[] = $check['message'];
            } elseif ($check['status'] === 'warn') {
                $warns[] = $check['message'];
            }
        }

        return [$fails, $warns, 'The queue worker, retry_after, job timeouts and failed-job pruning agree.'];
    }

    /**
     * queue.config as data, for callers such as the kit's Settings → Setup queue row: `StarterCheck::queue($config, base_path())->queueReport()`.
     * Each check is {id, status: pass|warn|fail|skipped, message}; ids are stable. It applies whether or not the app requires tey/kit.
     *
     * @return array{connection: string, driver: string, worker: ?array{command: string, timeout: int, tries: ?int}, retry_after: mixed,
     *     cloud: ?array{visibility_timeout: mixed, tier: string}, checks: list<array{id: string, status: string, message: string}>}
     */
    public function queueReport(): array
    {
        $name = (string) $this->config->get('queue.default');
        $connection = (array) $this->config->get('queue.connections.'.$name, []);
        $driver = (string) ($connection['driver'] ?? $name);
        $cloud = $driver === 'cloud' ? ['visibility_timeout' => $this->config->get('preflight.queue.visibility_timeout'), 'tier' => (string) $this->config->get('preflight.queue.cloud_tier', 'flex')] : null;
        $retry = $cloud !== null ? $cloud['visibility_timeout'] : ($connection['retry_after'] ?? 90);
        $jobs = $this->jobs();
        $worker = $driver === 'sync' ? null : $this->worker();
        $checks = [];
        $add = function (string $id, string $status, string $message) use (&$checks): void {
            $checks[] = ['id' => $id, 'status' => $status, 'message' => $message];
        };
        $skip = 'Not applicable to a synchronous queue.';

        if ($driver === 'sync') {
            $inline = array_keys(array_filter($jobs, fn (array $job): bool => ! $job['inline']));
            $this->production() && $inline !== []
                ? $add('queue.sync-production', 'warn', 'QUEUE_CONNECTION=sync in production, but '.count($inline).' ShouldQueue job(s) (such as '.$inline[0].') would run inside the request. Use a real queue, or mark a job meant to run inline with `@runs-inline` in its docblock.')
                : $add('queue.sync-production', 'pass', 'No queued job runs inline in production.');
            foreach (['queue.worker-command', 'queue.retry-after', 'queue.cloud-tier', 'queue.job-timeouts', 'queue.job-tries'] as $id) {
                $add($id, 'skipped', $skip);
            }
        } elseif ($worker === null) {
            $add('queue.worker-command', 'fail', 'No `queue:work` command found (preflight.queue.worker, docs/deploy.md, cloud.yml, .forge/, Procfile or supervisor config), so its timeouts cannot be checked. Commit the worker command, for example '.self::WORKER.'.');
            foreach (['queue.retry-after', 'queue.cloud-tier', 'queue.job-timeouts', 'queue.job-tries'] as $id) {
                $add($id, 'skipped', 'No worker command to compare with.');
            }
        } else {
            ['timeout' => $timeout, 'tries' => $tries] = $worker;
            $add('queue.worker-command', 'pass', 'Worker: '.$worker['command']);
            $what = $cloud !== null ? 'the visibility timeout' : 'retry_after';
            if (! is_numeric($retry)) {
                $add('queue.retry-after', 'skipped', "Unknown: {$what} is not readable (set preflight.queue.visibility_timeout).");
            } elseif ($timeout >= (int) $retry) {
                $add('queue.retry-after', 'fail', "The worker's --timeout={$timeout} is at or above {$what} ({$retry}), so a running job is handed to a second worker. Keep --timeout below it: ".self::WORKER.'.');
            } else {
                $add('queue.retry-after', 'pass', "--timeout={$timeout} is below {$what} ({$retry}).");
            }
            if ($cloud === null) {
                $add('queue.cloud-tier', 'skipped', 'Not a Laravel Cloud queue.');
            } elseif ($cloud['tier'] === 'flex' && $timeout > self::CLOUD_FLEX_TIMEOUT) {
                $add('queue.cloud-tier', 'fail', "The worker's --timeout={$timeout} is above ".self::CLOUD_FLEX_TIMEOUT.' on a Laravel Cloud Flex queue. Use --timeout=85, and move jobs that need longer to a Pro queue.');
            } else {
                $add('queue.cloud-tier', 'pass', "--timeout={$timeout} fits the {$cloud['tier']} tier.");
            }
            $long = $many = [];
            foreach ($jobs as $class => $job) {
                if ($job['timeout'] !== null && $job['timeout'] > $timeout) {
                    $long[] = "{$class}::\$timeout ({$job['timeout']}) is above the worker's --timeout={$timeout}; the worker kills it first. Lower it, or give it its own queue and worker.";
                }
                // Laravel's worker uses a job's own $tries first ($job->maxTries() ?? --tries), so a job's own value is honoured either way.
                if ($tries !== null && $job['tries'] !== null && $job['tries'] !== $tries) {
                    $many[] = "{$class}::\$tries ({$job['tries']})";
                }
            }
            $add('queue.job-timeouts', $long === [] ? 'pass' : 'fail', $long === [] ? 'No job outlasts the worker timeout.' : implode(' ', $long));
            $add('queue.job-tries', 'pass', $many === [] ? "Every job uses the worker's tries." : 'These jobs set their own tries, which the worker uses instead of --tries='.$tries.': '.implode(', ', $many).'.');
        }

        $this->scheduled('queue:prune-failed', 'PruneFailedJobsCommand')
            ? $add('queue.prune-failed', 'pass', 'queue:prune-failed is scheduled.')
            : $add('queue.prune-failed', 'fail', 'queue:prune-failed is not scheduled. Add `Schedule::command(\'queue:prune-failed --hours=168\')->daily();` to routes/console.php.');

        return ['connection' => $name, 'driver' => $driver, 'worker' => $worker, 'retry_after' => $retry, 'cloud' => $cloud, 'checks' => $checks];
    }

    /** The queue.config check, for calling queueReport() outside preflight. */
    public static function queue(Repository $config, string $base): self
    {
        return new self('queue.config', $config, $base);
    }

    /** @return array{0: list<string>, 1: list<string>, 2: string} */
    private function perf(): array
    {
        $fails = $warns = [];
        $php = $this->read(['app/Providers/*.php', 'bootstrap/app.php']);

        if (! preg_match('/Model::(shouldBeStrict|preventLazyLoading)\s*\(/', $php)) {
            $fails[] = 'Lazy loading is not prevented outside production. Add `Model::preventLazyLoading(! $this->app->isProduction());` to AppServiceProvider::boot() (`Model::shouldBeStrict()` also counts, but is optional).';
        }

        if ($this->production()) {
            $store = (string) $this->config->get('cache.default');
            $databaseCache = $this->config->get('cache.stores.'.$store.'.driver') === 'database';
            if ($databaseCache) {
                $message = "Production's cache store ({$store}) is the database, so cache reads, writes and locks are queries. Use Redis or Valkey (Laravel Cloud's KV store) for CACHE_STORE.";
                if ($this->config->get('app.profile', getenv('APP_PROFILE') ?: null) === 'iterating') {
                    $warns[] = $message.' (Advisory on the iterating profile.)';
                } else {
                    $fails[] = $message;
                }
            }
        }

        if ($this->requires('laravel/nightwatch')) {
            if (! filter_var($this->config->get('nightwatch.filtering.ignore_cache_events', $this->config->get('nightwatch.ignore_cache_events')), FILTER_VALIDATE_BOOL)) {
                $fails[] = 'Nightwatch records cache events (nightwatch.filtering.ignore_cache_events is off). Set NIGHTWATCH_IGNORE_CACHE_EVENTS=true, or default it to true in config/nightwatch.php.';
            }
            $filter = preg_match('/Nightwatch::rejectQueries\s*\(([^;]*)/', $php, $f) ? $f[1] : '';
            if (! str_contains($filter, 'cache_locks') || ! preg_match('/\bcache\b(?!_locks)/', $filter)) {
                $fails[] = 'Nightwatch\'s query filter does not drop the cache and cache_locks tables. Add `Nightwatch::rejectQueries(fn ($query) => preg_match(\'/\b(cache|cache_locks)\b/\', $query->sql));` to AppServiceProvider::boot().';
            }
        }

        $unindexed = $this->databaseUnindexedForeignKeys() ?? $this->unindexedForeignKeys();
        if ($unindexed !== []) {
            $fails[] = 'Foreign key column(s) without an index: '.implode(', ', array_slice($unindexed, 0, 10)).(count($unindexed) > 10 ? ', …' : '').'. Add `->index()` (PostgreSQL does not index foreign keys itself).';
        }

        $report = (string) $this->config->get('preflight.perf.query_report', 'storage/app/kit-query-report.json');
        if (is_file($this->base.'/'.$report)) {
            $heavy = [];
            $this->heavyPages(json_decode((string) file_get_contents($this->base.'/'.$report), true), $heavy);
            if ($heavy !== []) {
                $warns[] = 'Pages over '.self::PAGE_QUERIES.' queries in kit:query-report: '.implode(', ', array_slice($heavy, 0, 10)).'. Eager-load or cache what repeats. (Advisory.)';
            }
        }

        return [$fails, $warns, 'Strict models, a non-database production cache, Nightwatch\'s cache filters and foreign key indexes are in place.'];
    }

    /** @return array{0: list<string>, 1: list<string>, 2: string} */
    private function telescope(): array
    {
        if (! $this->requires('laravel/telescope')) {
            return [['laravel/telescope is not installed. Run `composer require laravel/telescope` and `php artisan telescope:install` (the cookbook recipe "Telescope").'], [], ''];
        }

        $fails = [];
        $provider = $this->read(['app/Providers/TelescopeServiceProvider.php']);
        $gate = preg_match('/function\s+gate\s*\([^)]*\)[^{]*\{([\s\S]*?)\n    \}/', $provider, $m) ? $m[1] : '';
        $email = '/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}|->email\b|\[\s*[\'"]email[\'"]\s*\]/';

        if ($gate === '') {
            $fails[] = 'No gate() found in app/Providers/TelescopeServiceProvider.php, so Telescope\'s access cannot be checked. Define viewTelescope there.';
        } else {
            if (preg_match('/=>\s*true\b|return\s+true\s*;/', $gate) || preg_match('/environment\(|isLocal\(|isProduction\(/', $gate) && ! preg_match('/Operators::allows\(|->can\(/', $gate)) {
                $fails[] = 'Telescope\'s gate is open (it returns true, or decides by environment alone).';
            }
            if (preg_match($email, $gate)) {
                $fails[] = 'Telescope\'s gate names email addresses.';
            }
            if (! preg_match('/Operators::allows\(|->can\(/', $gate)) {
                $fails[] = 'Telescope\'s gate does not ask the kit\'s Operators::allows() or a permission through a policy.';
            }
        }
        if (preg_match('/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', $this->read(['config/telescope.php']))) {
            $fails[] = 'config/telescope.php names email addresses.';
        }
        if ($fails !== []) {
            $fails[] = 'Gate by operator role or permission: `Gate::define(\'viewTelescope\', fn ($user): bool => Operators::allows($user));`, with no hard-coded emails.';
        }

        // tey/kit's shared production filter (Tey\\Kit\\Telescope\\ProductionFilter, kit 0.188) is the rule 72 filter: it then stands in for the
        // cookbook markers, and the log_everything key must still exist in the app's config/telescope.php.
        if (preg_match('/\\bProductionFilter::register\\s*\\(|\\bnew\\s+\\\\?(?:Tey\\\\Kit\\\\Telescope\\\\)?ProductionFilter\\b/', $provider) === 1) {
            $markers = ['Telescope::filter('];
            if (! str_contains($this->read(['config/telescope.php']), 'log_everything')) {
                $fails[] = 'config/telescope.php has no log_everything key, which tey/kit\'s ProductionFilter reads. Add `\'log_everything\' => env(\'TELESCOPE_LOG_EVERYTHING\', false),`.';
            }
        } else {
            $markers = ['Telescope::filter(', 'log_everything', 'isReportableException', 'isFailedRequest', 'isFailedJob', 'isScheduledTask', 'isSlowQuery', 'hasMonitoredTag'];
        }
        $missing = array_values(array_filter($markers, fn (string $marker): bool => ! str_contains($provider, $marker)));
        if ($missing !== []) {
            $fails[] = 'Telescope\'s production filter is not the cookbook rule 72 steady-state filter (missing '.implode(', ', $missing).'). Copy the filter from the recipe "Telescope", or call tey/kit\'s ProductionFilter::register().';
        }

        // hideRequestParameters/hideResponseParameters mask only exact top-level paths, so OAuth state and signed-link signatures in URLs,
        // the session snapshot, OAuth token responses and nested passwords are stored as written ([L] Ops, ops#782). The filter must
        // pass every entry through the app's own redactor first (TalkingFeed 0ff96c2: Telescope::filter(fn ($e) => self::keeps(self::redact($e), ...))).
        // The whole filter argument, arrow function or closure with a body (Teylabs before 5dee437), balanced by parentheses.
        if (! preg_match('/Telescope::filter(\((?:[^()]++|(?1))*\))/', $provider, $filter) || ! preg_match('/\bredact\w*\s*\(/i', $filter[1])) {
            $fails[] = 'Telescope stores entries unredacted: its hide* lists cover only exact top-level paths, so secrets reach the database. Pass every entry through a redactor inside Telescope::filter that masks, by name and at any depth: payload and response fields, headers (authorization, cookie, x-api-key and the like) and URL query parameters (code, state, signature, token, key, apikey, X-Amz-Signature and the like), including links URL-encoded in another link and query strings split by &amp;. Decode JSON text bodies that start with { or [ and replace any that fail to decode. Mask every session value, and drop query entries that touch the sessions table or name a credential column (password, remember_token, tokens or secrets), since Telescope writes bound values into the stored SQL. Add the app\'s own bearer-token names too (a review link\'s token parameter, a token-lookup column): they are app-specific, so no default list knows them. Test each kind; the starter\'s TelescopeServiceProvider::redact shows it.';
        }

        if (! preg_match('/telescope:prune[^;]*->daily\w*\(|PruneCommand[^;]*->daily\w*\(/', $this->schedule())) {
            $fails[] = 'telescope:prune is not scheduled daily. Add `Schedule::command(\'telescope:prune --hours=48\')->daily();` to routes/console.php.';
        }

        if ($this->config->get('kit.tenancy.rls.enabled')) {
            $except = (array) $this->config->get('kit.tenancy.rls.except', []);
            $absent = array_values(array_diff(self::TELESCOPE_TABLES, $except));
            if ($absent !== []) {
                $fails[] = 'Row-level security is on, but kit.tenancy.rls.except lacks '.implode(', ', $absent).', so Telescope cannot write its entries. Add them to the list.';
            }
        }

        return [$fails, [], 'Telescope is installed, gated by operator role or permission, filtered as rule 72 says and pruned daily.'];
    }

    /** @return ?array{command: string, timeout: int, tries: ?int} the worker's --timeout (60 when omitted) and --tries (null when omitted: the worker then uses each job's own $tries) */
    private function worker(): ?array
    {
        $configured = $this->config->get('preflight.queue.worker');
        $text = is_string($configured) && $configured !== '' ? $configured : $this->read(['docs/deploy.md', 'cloud.yml', 'cloud.yaml', '.forge/*', 'Procfile', '*supervisor*.conf', 'deploy/*']);
        if (! preg_match('/queue:work[^\n`]*/', $text, $m)) {
            return null;
        }

        return [
            'command' => trim($m[0]),
            'timeout' => preg_match('/--timeout[= ](\d+)/', $m[0], $t) ? (int) $t[1] : 60,
            'tries' => preg_match('/--tries[= ](\d+)/', $m[0], $r) ? (int) $r[1] : null,
        ];
    }

    /** @return array<string, array{timeout: ?int, tries: ?int, inline: bool}> the app's ShouldQueue classes */
    private function jobs(): array
    {
        $jobs = [];
        foreach ($this->files('app') as $file) {
            $php = (string) file_get_contents($file);
            if (! preg_match('/class\s+(\w+)[^{]*implements[^{]*\bShouldQueue\b/', $php, $class)) {
                continue;
            }
            $jobs[$class[1]] = [
                'timeout' => preg_match('/\$timeout\s*=\s*(\d+)/', $php, $t) ? (int) $t[1] : null,
                'tries' => preg_match('/\$tries\s*=\s*(\d+)/', $php, $r) ? (int) $r[1] : null,
                'inline' => str_contains($php, '@runs-inline'),
            ];
        }

        return $jobs;
    }

    /**
     * table.column for each single-column foreign key in the migrated PostgreSQL schema that no index leads with, read from pg_constraint,
     * so later renames and dropped keys count ([L] Ops). Null when there is no migrated PostgreSQL database: the migration text is read instead.
     *
     * @return list<string>|null
     */
    private function databaseUnindexedForeignKeys(): ?array
    {
        try {
            $connection = \Illuminate\Container\Container::getInstance()->make('db')->connection();
            if ($connection->getDriverName() !== 'pgsql' || ! $connection->getSchemaBuilder()->hasTable('migrations')) {
                return null;
            }
            $rows = $connection->select(<<<'SQL'
                select c.conrelid::regclass::text as tbl, a.attname as col
                from pg_constraint c
                join pg_attribute a on a.attrelid = c.conrelid and a.attnum = c.conkey[1]
                join pg_namespace n on n.oid = c.connamespace
                where c.contype = 'f' and array_length(c.conkey, 1) = 1 and n.nspname = current_schema()
                  and not exists (select 1 from pg_index i where i.indrelid = c.conrelid and i.indkey[0] = c.conkey[1])
                order by 1, 2
                SQL);
        } catch (\Throwable) {
            return null;
        }

        return array_map(fn (object $row): string => $row->tbl.'.'.$row->col, $rows);
    }

    /** @return list<string> table.column for each foreign key a migration declares without an index */
    private function unindexedForeignKeys(): array
    {
        // The whole schema: an index declared in a later migration (Schema::table) still covers a column from an earlier one.
        $indexed = $keys = $renames = [];
        foreach ($this->files('database/migrations') as $file) {
            // Schema::rename('kit_tags', 'tags'): keys and indexes on either name belong to the renamed table.
            $source = (string) file_get_contents($file);
            preg_match_all('/Schema::rename\(\s*[\'"](\w+)[\'"]\s*,\s*[\'"](\w+)[\'"]/', $source, $moves, PREG_SET_ORDER);
            // A rename in a loop over a literal map (the kit's tags migration: `foreach (self::RENAMES as $from => $to)` with
            // `Schema::rename($from, $to)`): the map's 'old' => 'new' pairs are renames. Other maps in the file are not.
            preg_match_all('/foreach\s*\(\s*(?:self::(\w+)|(\[[^\]]*\]))\s+as\s+\$(\w+)\s*=>\s*\$(\w+)\s*\)/', $source, $loops, PREG_SET_ORDER);
            foreach ($loops as $loop) {
                if (preg_match('/Schema::rename\(\s*\$'.$loop[3].'\s*,\s*\$'.$loop[4].'\s*\)/', $source) !== 1) {
                    continue;
                }
                $map = $loop[2] ?? '';
                if ($loop[1] !== '' && preg_match('/const\s+'.$loop[1].'\s*=\s*(\[[^\]]*\])/', $source, $const)) {
                    $map = $const[1];
                }
                preg_match_all('/[\'"](\w+)[\'"]\s*=>\s*[\'"](\w+)[\'"]/', $map, $pairs, PREG_SET_ORDER);
                $moves = [...$moves, ...$pairs];
            }
            foreach ($moves as [, $from, $to]) {
                $renames[$from] = $to;
            }
            preg_match_all('/Schema::(?:create|table)\(\s*[\'"](\w+)[\'"]([\s\S]*?)\n\s*\}\);/', (string) file_get_contents($file), $tables, PREG_SET_ORDER);
            foreach ($tables as [, $table, $body]) {
                // An index, unique or primary key whose leading column is this one, as a list or on the column itself.
                preg_match_all('/->(?:index|unique|primary)\(\s*\[?\s*[\'"](\w+)[\'"]/', $body, $idx);
                foreach ($idx[1] as $column) {
                    $indexed[$table][$column] = true;
                }
                foreach (explode(';', $body) as $statement) {
                    $own = preg_match('/->(?:index|unique|primary)\(\s*\)/', $statement) === 1;
                    if (preg_match('/->\w+\(\s*[\'"](\w+)[\'"]/', $statement, $c) && $own) {
                        $indexed[$table][$c[1]] = true;
                    }
                    if (preg_match('/->(?:foreignId|foreign)\(\s*[\'"](\w+)[\'"]/', $statement, $c)) {
                        $keys[$table.'.'.$c[1]] = [$table, $c[1]];
                    }
                }
            }
        }

        $final = function (string $table) use ($renames): string {
            for ($seen = []; isset($renames[$table]) && ! isset($seen[$table]); $table = $renames[$table]) {
                $seen[$table] = true;
            }

            return $table;
        };
        $covered = [];
        foreach ($indexed as $table => $columns) {
            $covered[$final($table)] = [...$covered[$final($table)] ?? [], ...$columns];
        }
        $unindexed = [];
        foreach ($keys as [$table, $column]) {
            if (! isset($covered[$final($table)][$column])) {
                $unindexed[$final($table).'.'.$column] = true;
            }
        }

        return array_keys($unindexed);
    }

    /** @param list<string> $heavy */
    private function heavyPages(mixed $node, array &$heavy): void
    {
        if (! is_array($node)) {
            return;
        }
        if (is_int($node['queries'] ?? null) && $node['queries'] > self::PAGE_QUERIES) {
            $heavy[] = (string) ($node['uri'] ?? $node['route'] ?? $node['page'] ?? $node['url'] ?? '?').' ('.$node['queries'].')';
        }
        foreach ($node as $child) {
            $this->heavyPages($child, $heavy);
        }
    }

    private function scheduled(string ...$needles): bool
    {
        $schedule = $this->schedule();
        foreach ($needles as $needle) {
            if (str_contains($schedule, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function schedule(): string
    {
        return $this->read(['routes/console.php', 'app/Console/Kernel.php', 'bootstrap/app.php']);
    }

    private function requires(string $package): bool
    {
        $composer = json_decode(is_file($this->base.'/composer.json') ? (string) file_get_contents($this->base.'/composer.json') : '', true);

        return is_array($composer) && (isset($composer['require'][$package]) || isset($composer['require-dev'][$package]));
    }

    private function production(): bool
    {
        return $this->config->get('app.env') === 'production';
    }

    /** @param list<string> $patterns */
    private function read(array $patterns): string
    {
        $text = '';
        foreach ($patterns as $pattern) {
            foreach (glob($this->base.'/'.$pattern) ?: [] as $file) {
                $text .= is_file($file) ? (string) file_get_contents($file)."\n" : '';
            }
        }

        return $text;
    }

    /** @return list<string> */
    private function files(string $dir): array
    {
        if (! is_dir($this->base.'/'.$dir)) {
            return [];
        }
        $files = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($this->base.'/'.$dir, \FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
        sort($files);

        return $files;
    }
}
