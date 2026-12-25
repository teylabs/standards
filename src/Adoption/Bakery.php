<?php

declare(strict_types=1);

namespace Tey\Standards\Adoption;

/**
 * An app built from the Bakery (butter/bakery) instead of tey/kit. The Bakery is removed after generating, so its bakery.json stamp in the
 * app root (written by every mod:bakery/* run: {"bakery": version, "recipes": {"bakery/<id>": [...]}}) is what marks the app, and this
 * package bundles the Bakery's adoption inventory (resources/adoption/bakery, refreshed each Bakery release).
 */
final class Bakery
{
    public const PACKAGE = 'butter/bakery';

    /** @return array<string, mixed>|null the stamp's `recipes` (recipe id => entries), or null when the app is not Bakery-built */
    public static function recipes(string $base): ?array
    {
        $file = $base.'/bakery.json';
        $stamp = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return is_array($stamp) && is_array($stamp['recipes'] ?? null) ? $stamp['recipes'] : null;
    }

    /**
     * Built from the Bakery instead of tey/kit: a bakery.json stamp and no tey/kit. A kit app that ran Bakery recipes (`--frontend=kit-vue`,
     * or backend-only ones) is still a kit app, so its guideline and fixes name the kit's parts.
     */
    public static function built(string $base): bool
    {
        if (self::recipes($base) === null || is_dir($base.'/vendor/tey/kit')) {
            return false;
        }
        $composer = is_file($base.'/composer.json') ? json_decode((string) file_get_contents($base.'/composer.json'), true) : null;

        return ! isset($composer['require']['tey/kit']) && ! isset($composer['require-dev']['tey/kit']);
    }

    public static function inventory(): string
    {
        return dirname(__DIR__, 2).'/resources/adoption/bakery/surfaces.json';
    }

    /** @return list<string>|null the app paths the Bakery's recipes write (its own parts), or null when the app is not Bakery-built */
    public static function files(string $base): ?array
    {
        if (self::recipes($base) === null) {
            return null;
        }
        $files = [];
        foreach (Inventory::load(self::inventory(), 'bundled')->surfaces as $surface) {
            array_push($files, ...($surface['uses']['files'] ?? []));
        }

        return array_values(array_unique($files));
    }
}
