<?php

declare(strict_types=1);

namespace Tey\Standards\Checks;

use Tey\Standards\Configuration;

/**
 * A kit input with neither `v-model` nor `@update:model-value` (hubcommons#114). InlineDropdown, InputRichText and InputCalendarDate are
 * controlled-only, so a one-way `:model-value` loses the user's choice; InputSelect keeps its own value since kit#1331, but a page that never
 * reads it back still drops the choice, unless it has a `name`: then its hidden input posts the choice with the form. Only components imported from the kit are judged. Files tey/kit owns are not scanned. Advisory.
 */
final class VueUnboundInput
{
    public const COMPONENTS = ['InputSelect', 'InlineDropdown', 'InputRichText', 'InputCalendarDate'];

    /** @return list<array{target: string, check: string}> */
    public function violations(Configuration $config): array
    {
        $violations = [];
        foreach ((new FrontendSource($config))->appFiles() as $path => $source) {
            if (! str_ends_with($path, '.vue')) {
                continue;
            }
            $kit = array_values(array_intersect(UiNewTab::kitComponents(FrontendSource::script($path, $source)), self::COMPONENTS));
            if ($kit === []) {
                continue;
            }
            preg_match_all('~<('.implode('|', $kit).')\b((?:"[^"]*"|\'[^\']*\'|[^\'">])*)>~s', FrontendSource::template($source), $tags, PREG_SET_ORDER);
            foreach ($tags as [, $tag, $attributes]) {
                if ($tag === 'InputSelect' && preg_match('~(?:^|\s)(?::|v-bind:)?name\s*=~', $attributes) === 1) {
                    continue;
                }
                if (preg_match('~(?:^|\s)(?:v-model(?:\:model-?[vV]alue)?(?:\.[\w-]+)*|(?:@|v-on:)update:model-?[vV]alue)\s*=~', $attributes) !== 1) {
                    $violations[] = ['target' => $path, 'check' => "<{$tag}> has neither v-model nor @update:model-value, so the user's choice is never read back: bind it with v-model"];
                }
            }
        }

        return array_values(array_unique($violations, SORT_REGULAR));
    }
}
