<?php

declare(strict_types=1);

namespace Tey\Standards\Checks;

use Symfony\Component\Yaml\Yaml;
use Tey\Standards\Configuration;
use Throwable;

/**
 * In an app with PostgreSQL row-level security, CI and tests connect as a superuser or BYPASSRLS role, so the policies are never exercised
 * ([L] Bluecone, Dec 2). Flagged: a workflow job with a postgres service whose test connection (DB_RUNTIME_USERNAME, else DB_USERNAME) is the
 * service's POSTGRES_USER, which the image makes a superuser, unless the job creates a runtime role (kit:rls:role, CREATE ROLE … NOBYPASSRLS);
 * a test bootstrap that sets DB_RUNTIME_USERNAME from DB_USERNAME; and a role granted BYPASSRLS in CI or test files. Static. Advisory.
 */
final class RlsCiRole
{
    private const HINT = 'tests should serve requests as a non-superuser, NOBYPASSRLS app role that matches production. This usually needs the test harness reworked, not only CI: migrate and wipe each worker database as the owner (pgsql_admin), grant the runtime role on each worker database before migrating, and keep DB_RUNTIME_* pointing at that role instead of the test login (starter#221)';

    /** @return list<array{target: string, check: string}> */
    public function violations(Configuration $config): array
    {
        $base = $config->base;
        if (! $this->hasRls($base)) {
            return [];
        }
        $violations = [];
        foreach (glob($base.'/.github/workflows/*.y*ml') ?: [] as $file) {
            $path = substr($file, strlen($base) + 1);
            $text = (string) file_get_contents($file);
            try {
                $workflow = Yaml::parse($text);
            } catch (Throwable) {
                continue;
            }
            foreach ((array) ($workflow['jobs'] ?? []) as $name => $job) {
                $service = is_array($job) ? ($job['services']['postgres'] ?? null) : null;
                if (! is_array($service)) {
                    continue;
                }
                $super = (string) ($service['env']['POSTGRES_USER'] ?? 'postgres');
                $env = [...(array) ($workflow['env'] ?? []), ...(array) ($job['env'] ?? [])];
                $user = (string) ($env['DB_RUNTIME_USERNAME'] ?? $env['DB_USERNAME'] ?? 'postgres');
                $steps = json_encode($job['steps'] ?? []) ?: '';
                $makesRole = preg_match('/kit:rls:role|CREATE ROLE[^\n]*NOBYPASSRLS|SET ROLE/i', $steps) === 1;
                if ($user === $super && ! $makesRole && preg_match('/pest|phpunit|artisan test/', $steps) === 1) {
                    $violations[] = ['target' => $path, 'check' => "job {$name}: tests connect as {$user}, the postgres service's superuser (POSTGRES_USER), which bypasses RLS: ".self::HINT];
                }
            }
            if (preg_match('/(?<!NO)BYPASSRLS/', $text) === 1) {
                $violations[] = ['target' => $path, 'check' => 'grants BYPASSRLS to a CI role: '.self::HINT];
            }
        }
        foreach (['tests/environment.php', 'tests/Pest.php', 'tests/TestCase.php'] as $file) {
            $php = is_file($base.'/'.$file) ? (string) file_get_contents($base.'/'.$file) : '';
            if (preg_match('/[\'"]DB_RUNTIME_USERNAME[\'"]\s*=>\s*(?:\(string\)\s*)?getenv\(\s*[\'"]DB_USERNAME/', $php) === 1) {
                $violations[] = ['target' => $file, 'check' => 'sets DB_RUNTIME_USERNAME to DB_USERNAME, so tests serve as the login that owns the tables (a superuser in CI) and RLS never applies: '.self::HINT];
            }
        }

        return $violations;
    }

    private function hasRls(string $base): bool
    {
        $kit = is_file($base.'/config/kit.php') ? (string) file_get_contents($base.'/config/kit.php') : '';
        // On by default (env('KIT_RLS', true) or the pgsql default), or switched on in CI, tests or the env examples.
        if (preg_match("/'enabled'\s*=>[^\n]*KIT_RLS'\s*,\s*(?:true|env\('DB_CONNECTION'\))/", $kit) === 1 || preg_match("/'rls'\s*=>\s*\[[^\]]*'enabled'\s*=>\s*true\b/", $kit) === 1) {
            return true;
        }
        foreach ([...(glob($base.'/.github/workflows/*.y*ml') ?: []), ...(glob($base.'/.env*.example') ?: []), $base.'/phpunit.xml', $base.'/tests/environment.php'] as $file) {
            if (is_file($file) && preg_match('/KIT_RLS[\'"]?\s*(?:[:=]|=>|"\s*value=)\s*[\'"]?true/i', (string) file_get_contents($file)) === 1) {
                return true;
            }
        }
        if (! is_dir($base.'/database')) {
            return false;
        }
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base.'/database', \FilesystemIterator::SKIP_DOTS)) as $f) {
            if ($f->getExtension() === 'php' && preg_match('/ROW LEVEL SECURITY|CREATE POLICY/i', (string) file_get_contents($f->getPathname()))) {
                return true;
            }
        }

        return false;
    }
}
