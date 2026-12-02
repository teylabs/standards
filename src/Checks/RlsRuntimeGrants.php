<?php

declare(strict_types=1);

namespace Tey\Standards\Checks;

use Tey\Standards\Configuration;

/**
 * An app that serves requests as a separate runtime database role must grant it every table the migrator creates, not only those there when the role
 * was set up ([L] HubCommons, Dec 2: 18 later tables answered "permission denied"). Flagged: config/database.php names a runtime role (DB_RUNTIME_USERNAME
 * or a pgsql_admin connection) while neither tey/kit 0.75.0 or later (composer.lock, else composer.json; it grants after every migrate) nor a migration
 * that grants all tables and all sequences and sets ALTER DEFAULT PRIVILEGES for both is present. Static. Advisory.
 */
final class RlsRuntimeGrants
{
    public const MINIMUM = '0.75.0';

    private const HINT = 'the runtime role must be granted every table and sequence the migrator creates: update tey/kit to 0.75.0 or later, which grants after every migrate, or add a migration that runs GRANT ... ON ALL TABLES and ON ALL SEQUENCES and ALTER DEFAULT PRIVILEGES ... ON TABLES and ON SEQUENCES to the runtime role';

    /** @return list<array{target: string, check: string}> */
    public function violations(Configuration $config): array
    {
        $base = $config->base;
        $database = is_file($base.'/config/database.php') ? (string) file_get_contents($base.'/config/database.php') : '';
        if (preg_match('/DB_RUNTIME_USERNAME|[\'"]pgsql_admin[\'"]\s*=>/', $database) !== 1) {
            return [];
        }
        $kit = $this->kitVersion($base);
        if ($kit !== null && version_compare($kit, self::MINIMUM, '>=')) {
            return [];
        }
        if ($this->grantingMigration($base)) {
            return [];
        }

        return [['target' => 'config/database.php', 'check' => 'serves as a separate runtime role, but '.($kit === null ? 'no tey/kit version is pinned' : 'tey/kit is '.$kit).' and no migration grants it later tables: '.self::HINT]];
    }

    /** The installed tey/kit version (composer.lock), else the lowest the composer.json constraint allows; null when neither names one. */
    private function kitVersion(string $base): ?string
    {
        $lock = is_file($base.'/composer.lock') ? json_decode((string) file_get_contents($base.'/composer.lock'), true) : null;
        foreach ([...(array) ($lock['packages'] ?? []), ...(array) ($lock['packages-dev'] ?? [])] as $package) {
            if (is_array($package) && ($package['name'] ?? null) === 'tey/kit') {
                return preg_match('/^v?(\d+\.\d+\.\d+)/', (string) ($package['version'] ?? ''), $m) === 1 ? $m[1] : null;
            }
        }
        $json = is_file($base.'/composer.json') ? json_decode((string) file_get_contents($base.'/composer.json'), true) : null;
        $constraint = (string) ($json['require']['tey/kit'] ?? $json['require-dev']['tey/kit'] ?? '');
        if (preg_match('/(\d+)\.(\d+)(?:\.(\d+))?/', $constraint, $m) !== 1) {
            return null;
        }

        return $m[1].'.'.$m[2].'.'.($m[3] ?? '0');
    }

    private function grantingMigration(string $base): bool
    {
        foreach (glob($base.'/database/migrations/*.php') ?: [] as $file) {
            $php = strtolower((string) preg_replace('/\s+/', ' ', (string) file_get_contents($file)));
            $all = str_contains($php, 'on all tables in schema') && str_contains($php, 'on all sequences in schema');
            $defaults = preg_match('/alter default privileges[^"\']*grant[^"\']* on tables/', $php) === 1 && preg_match('/alter default privileges[^"\']*grant[^"\']* on sequences/', $php) === 1;
            if ($all && $defaults) {
                return true;
            }
        }

        return false;
    }
}
