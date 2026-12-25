<?php

declare(strict_types=1);

namespace Tey\Standards\Checks;

use Tey\Standards\Adoption\Bakery;
use Tey\Standards\Configuration;

/**
 * Hand-rolled versions of kit components, read from the app's own Vue templates ([L] Hubcommons). All advisory until an app lists them in
 * Configuration::$optionalRules; then a new finding fails against the allowlist baseline.
 *
 * - ui.hand-list: a `ul`, `ol`, `div` or `dl` with `divide-y` holding rows (two or more, or one with `v-for`): List and ListRow.
 * - ui.hand-card: a `div`, `section`, `article` or `aside` that is `rounded`, `border`, `bg-card` and padded: Card or Surface.
 * - ui.hand-dl: a `dl` of `dt`/`dd` pairs laid out as a grid (on the `dl` or its rows): DescriptionList.
 * - ui.hand-error: a `p` in `text-destructive` showing `errors.*` (or `errors[…]`) outside a Field, FormError or Alert: Field shows its own error, FormError shows an error that belongs to no input.
 * - ui.connection-card: a FormCard whose submit says Replace or Update for a saved credential or connection (key, token, secret, password,
 *   credential, connection) in a file that renders no ConnectionCard: the kit's ConnectionCard shows what is saved and owns replacing it.
 * - ui.raw-controls: a raw `input` (but `type="hidden"`), `button`, `select`, `textarea` or `label` in a page (any `pages/` folder, module pages
 *   included): the kit's Input, Button, Select, Textarea or Field; a `button` with `aria-pressed` around an `img` is the kit's ImageChoice.
 */
final class HandRolled
{
    public const LIST = 'ui.hand-list';

    public const CARD = 'ui.hand-card';

    public const DL = 'ui.hand-dl';

    public const ERROR = 'ui.hand-error';

    public const RAW_CONTROLS = 'ui.raw-controls';

    public const CONNECTION = 'ui.connection-card';

    public const RULES = [self::LIST, self::CARD, self::DL, self::ERROR, self::RAW_CONTROLS, self::CONNECTION];

    private const KIT_CONTROL = ['input' => 'Input', 'button' => 'Button', 'select' => 'Select', 'textarea' => 'Textarea', 'label' => 'Field'];

    /** @var list<string>|null the Bakery's generated files when the app carries a bakery.json stamp, else null (a kit app) */
    private readonly ?array $bakery;

    public function __construct(private readonly Configuration $config)
    {
        $this->bakery = Bakery::files($config->base);
    }

    /** The reference the fix names: the Bakery's part in a Bakery-built app (Bakery::built), the kit's otherwise, also in a kit app with recipes. */
    private function part(string $kit, string $bakery): string
    {
        return Bakery::built($this->config->base) ? "the Bakery's {$bakery}" : "the kit's {$kit}";
    }

    /** @return list<array{target: string, check: string, line: int}> */
    public function violations(string $rule): array
    {
        if (! in_array($rule, self::RULES, true)) {
            return [];
        }
        $found = [];
        foreach ((new FrontendSource($this->config))->appFiles() as $path => $source) {
            if (! str_ends_with($path, '.vue') || in_array($path, $this->bakery ?? [], true) || ($template = VueTemplate::parse($source)) === null) {
                continue;
            }
            if ($rule === self::RAW_CONTROLS && ! str_contains('/'.$path, '/pages/')) {
                continue;
            }
            $connectionCard = array_filter($template->descendants(), fn (VueTemplate $n): bool => $n->tag === 'ConnectionCard') !== [];
            foreach ($template->descendants() as $node) {
                $check = match ($rule) {
                    self::LIST => $this->list($node),
                    self::CARD => $this->card($node),
                    self::DL => $this->dl($node),
                    self::ERROR => $this->error($node),
                    self::RAW_CONTROLS => $this->rawControl($node),
                    self::CONNECTION => $connectionCard ? null : $this->connection($node),
                };
                if ($check !== null) {
                    $found[] = ['target' => $path, 'check' => $check, 'line' => $node->line];
                }
            }
        }

        return $found;
    }

    private function list(VueTemplate $node): ?string
    {
        if (! in_array($node->tag, ['ul', 'ol', 'div', 'dl'], true) || ! $node->hasUtility('~^divide-y$~')) {
            return null;
        }
        $rows = array_filter($node->flow(), fn (VueTemplate|string $child): bool => $child instanceof VueTemplate);
        $repeated = array_filter($node->elements(), fn (VueTemplate $child): bool => $child->has('v-for')) !== [];

        return count($rows) >= 2 || $repeated ? "hand-rolled list ({$node->tag} with divide-y rows): use ".$this->part('List and ListRow', 'List') : null;
    }

    private function card(VueTemplate $node): ?string
    {
        if (! in_array($node->tag, ['div', 'section', 'article', 'aside'], true)) {
            return null;
        }

        return $node->hasUtility('~^rounded(?:-.+)?$~') && $node->hasUtility('~^border$~') && $node->hasUtility('~^bg-card$~') && $node->hasUtility('~^p[xy]?-~')
            ? "hand-rolled card ({$node->tag}, rounded, bordered, bg-card and padded): use ".$this->part('Card or Surface', 'Card')
            : null;
    }

    private function dl(VueTemplate $node): ?string
    {
        if ($node->tag !== 'dl' || array_filter($node->descendants(), fn (VueTemplate $child): bool => $child->tag === 'dt') === []) {
            return null;
        }
        $grid = $node->hasUtility('~^grid$~') || array_filter($node->elements(), fn (VueTemplate $row): bool => $row->hasUtility('~^grid$~')) !== [];

        return $grid ? "hand-rolled description list (a dl grid of terms and values): use ".$this->part('DescriptionList', 'DescriptionList') : null;
    }

    private function error(VueTemplate $node): ?string
    {
        if ($node->tag !== 'p' || ! $node->hasUtility('~^text-destructive$~') || $node->closest(['Field', 'FormError', 'Alert']) !== null) {
            return null;
        }

        return preg_match('~\berrors(?:\??\.|\[)~', $node->attributes.' '.$node->text()) === 1
            ? "hand-rolled field error (a p in text-destructive showing errors): use ".$this->part("Field (which shows its control's error), FormError (for an error that belongs to no input) or an Alert", "Field (which shows its control's error) or Alert")
            : null;
    }

    private function connection(VueTemplate $node): ?string
    {
        if ($node->tag !== 'FormCard') {
            return null;
        }
        // Every label the card can show: a plain submit-label, each quoted string in a bound one (a ternary such as
        // `username ? 'Replace token' : 'Connect'`), or a `submit` descriptor's label.
        $labels = [];
        foreach (['submit-label', 'submitLabel', 'submit'] as $name) {
            if (($plain = $node->attribute($name)) !== null && $name !== 'submit') {
                $labels[] = $plain;
            }
            if (($bound = $node->bound($name)) !== null) {
                preg_match_all('~([\'"`])((?:(?!\1).)*)\1~', $bound, $quoted);
                array_push($labels, ...$quoted[2]);
            }
        }
        $replacing = array_values(array_filter($labels, fn (string $label): bool => preg_match('~^(Replace|Update)\b~', trim($label)) === 1));
        if ($replacing === []) {
            return null;
        }
        // The credential noun may sit in the label or in the card's fields (`<Field label="Client secret">`).
        $context = implode(' ', [...$labels, $node->attributes, $node->text(), ...array_map(fn (VueTemplate $child): string => $child->attributes, $node->descendants())]);

        // A person's own password form (current, new and confirm fields) changes a sign-in, not a saved connection credential.
        $nouns = preg_match('~current[_ ]?password|password[_ ]confirmation|confirm password~i', $context) === 1 ? 'keys?|tokens?|secrets?|credentials?|connections?' : 'keys?|tokens?|secrets?|passwords?|credentials?|connections?';

        return preg_match('~\b(?:'.$nouns.')\b~i', $context) === 1
            ? "FormCard '{$replacing[0]}' replaces a saved credential or connection with no ConnectionCard: show it in ".$this->part('ConnectionCard', 'ConnectionCard')
            : null;
    }

    private function rawControl(VueTemplate $node): ?string
    {
        if (! isset(self::KIT_CONTROL[$node->tag]) || ($node->tag === 'input' && $node->attribute('type') === 'hidden')) {
            return null;
        }
        if ($node->tag === 'button' && ($node->has('aria-pressed') || $node->bound('aria-pressed') !== null)
            && array_filter($node->descendants(), fn (VueTemplate $child): bool => $child->tag === 'img') !== []) {
            return "raw <button> picking an image on a page: use ".$this->part('ImageChoice (an image radiogroup)', 'RadioCards');
        }

        return "raw <{$node->tag}> on a page: use ".$this->part(self::KIT_CONTROL[$node->tag], self::KIT_CONTROL[$node->tag]).($node->tag === 'input' ? ' (a hidden input is fine)' : '');
    }
}
