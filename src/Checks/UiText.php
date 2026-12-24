<?php

declare(strict_types=1);

namespace Tey\Standards\Checks;

use Tey\Standards\Configuration;
use Tey\Standards\Source;

/**
 * The automatic rules of the fleet's UI text decision tree (teylabs/fleet runbooks/ui-text.md, 0f33979), read by ui.wording: the kind of
 * each unit of text comes from the slot it sits in (step 2), then its sentence and word limits (steps 4 and 6) and the wording rules
 * UT-W1, W5, W6, W8 to W14 and W17 to W20. The flags for a person (W2, W3, W4, W7, W15, W16, W21 grade) are not findings.
 *
 * Counting follows the runbook: a word is a run of letters (an apostrophe joins a contraction), numbers don't count, and a URL, an email
 * address, a `code` value and a placeholder ({name}, {{ expr }}, :name) each count as one. A sentence ends at . ! or ? before a space or
 * the end. A plain <p> or other unlisted slot has no kind, so it gets the wording rules but no limits.
 */
final class UiText
{
    /** kind => [sentences, words, label] ; null sentences = no sentence limit */
    public const LIMITS = [
        'action label' => [null, 3, 'a button, link, tab or menu item'],
        'label' => [null, 6, 'a field, toggle, column or heading label'],
        'help line' => [2, 20, 'a help line'],
        'placeholder' => [null, 4, 'a placeholder'],
        'caption' => [2, 25, 'a caption'],
        'empty title' => [null, 6, 'an empty state title'],
        'empty line' => [1, 15, 'an empty state line'],
        'confirm title' => [null, 8, 'a confirm title'],
        'confirm' => [2, 25, 'a confirm body'],
        'error' => [2, 25, 'an error'],
        'field error' => [1, 12, 'an error at a field'],
        'toast' => [null, 5, 'a toast message'],
    ];

    private const LABELS = ['action label', 'label', 'empty title', 'confirm title', 'toast'];

    private const SENTENCES = ['help line', 'caption', 'empty line', 'confirm', 'error', 'field error'];

    /** UT-W1: pattern => swap */
    public const WORDS = [
        '~\bplease\b~i' => 'cut "please"',
        '~\bclick here\b|\bread more\b|\blearn more\b~i' => 'name the page it opens',
        '~\b(?:click|tap)(?:s|ped|ping|ked|king)?\b~i' => 'write "open", "choose" or "select" instead of "click" or "tap"',
        '~\b(?:utili[sz]e|leverage)[sd]?\b~i' => 'write "use"',
        '~\bin order to\b~i' => 'write "to"',
        '~\bvia\b~i' => 'write "through", "with" or "by" instead of "via"',
        '~\be\.g\.~i' => 'write "such as" or "for example" instead of "e.g."',
        '~\bi\.e\.~i' => 'write "that is" instead of "i.e."',
        '~\betc\.~i' => 'name the items or cut "etc."',
        '~\b(?:simply|easily|seamless(?:ly)?)\b~i' => 'cut "simply", "easily" or "seamless"',
        '~\bstand-in\b~i' => 'write "sample" instead of "stand-in"',
        '~\bnot live here\b|\bnothing reaches\b~i' => 'write "X is switched off on this site, so …"',
        '~\bproviders?(?: keys?)?\b~i' => 'name the product, or write "your keys"',
        '~\b(?:view|see) all\b~i' => 'write "All" and the noun ("All cases")',
    ];

    private const RULES = [
        'UT-W8' => ['~\bused to\b|\bnew in\b|\bpreviously\b|\bno longer\b~i', 'cut history or newness'],
        'UT-W9' => ['~\bhere you can\b|\bthis page\b|\b(?:please )?note that\b|\bdon\'?t worry\b|\bpowerful\b|\bstored (?:securely|encrypted)\b~i', 'cut talk about the page, selling or reassurance'],
        'UT-W10' => ['~\bmost likely\b|\bprobably\b|\bperhaps\b~i', 'cut the guess'],
        'UT-W11' => ['~\b(?:shouldn[\'’]t|couldn[\'’]t|wouldn[\'’]t|mustn[\'’]t|mightn[\'’]t|it[\'’]ll|should[\'’]ve|could[\'’]ve)\b~i', 'write it without the contraction'],
        'UT-W12' => ['~\b(?:colou?r(?<!colour)(?:s|ed|ful)?|center(?:s|ed)?|behavior(?:s|al)?|favorite(?:s|d)?|cancel(?:ed|ing)|catalog(?:s)?)\b~i', 'use Canadian spelling (colour, centre, behaviour, favourite, cancelled, catalogue)'],
    ];

    private const ACTION_TAGS = ['Button', 'button', 'a', 'Link', 'ModalLink', 'Tab', 'TabsTrigger', 'DropdownMenuItem', 'DropdownAction', 'InertiaAction', 'MenuItem', 'NavLink'];

    private const CONFIRM_TAGS = ['Dialog', 'DialogContent', 'AlertDialog', 'AlertDialogContent', 'ConfirmDialog', 'ConfirmationModal', 'DropdownConfirm', 'DropdownDelete', 'Modal'];

    private const CONTROL_TAGS = ['Field', 'Input', 'Select', 'Textarea', 'Switch', 'Checkbox', 'RadioGroup', 'DateInput', 'MultiSelect', 'Toggle', 'PasswordInput'];

    private const VOID = ['input', 'img', 'br', 'hr', 'meta', 'link', 'source', 'area', 'col', 'wbr'];

    public function __construct(private readonly Configuration $config) {}

    /** Words as the runbook counts them. */
    public static function words(string $text): int
    {
        $text = self::tokens($text);

        return preg_match_all('~\p{L}+(?:[\'’]\p{L}+)*~u', $text);
    }

    /** @return list<string> */
    public static function sentences(string $text): array
    {
        $text = trim(preg_replace('~\s+~u', ' ', $text) ?? '');

        return $text === '' ? [] : array_values(array_filter(array_map('trim', preg_split('~(?<=[.!?])(?:\s+|$)~u', $text) ?: []), fn (string $s): bool => $s !== ''));
    }

    /** URLs, emails, code and placeholders become one neutral word each. */
    private static function tokens(string $text): string
    {
        return preg_replace(['~\{\{.*?\}\}~s', '~`[^`]*`~', '~\bhttps?://\S+|\b[\w.-]+\.(?:com|ca|dev|org|net|io|app)(?:/\S*)?~i', '~[\w.+-]+@[\w-]+\.[\w.]+~', '~\{[^{}\s]+\}|(?<![\w:]):[a-z_]+\b~'], ' x ', $text) ?? $text;
    }

    /**
     * The findings for one unit of text.
     *
     * @return list<string> "UT-xx: fix" lines
     */
    public function check(string $text, ?string $kind, ?string $title = null): array
    {
        $plain = trim(preg_replace('~\s+~u', ' ', $text) ?? '');
        if (self::words($plain) === 0 || preg_match('~\p{L}~u', preg_replace('~\{\{.*?\}\}~s', '', $plain) ?? '') !== 1) {
            return [];
        }
        $scan = self::tokens($plain);
        $found = [];
        foreach (self::WORDS as $pattern => $fix) {
            if (preg_match($pattern, $scan) === 1) {
                $found[] = "UT-W1: {$fix}";
            }
        }
        foreach (self::RULES as $id => [$pattern, $fix]) {
            if (preg_match($pattern, $scan) === 1) {
                $found[] = "{$id}: {$fix}";
            }
        }
        $allowed = $this->config->uiTextAbbreviations;
        preg_match_all('~\b[A-Z]{2,}s?\b~', $scan, $caps);
        $abbreviations = array_values(array_unique(array_filter($caps[0], fn (string $a): bool => ! in_array(rtrim($a, 's'), $allowed, true) && ! in_array($a, $allowed, true))));
        if ($abbreviations !== []) {
            $found[] = 'UT-W14: spell out '.implode(', ', $abbreviations).' (allowed: '.implode(', ', $allowed).')';
        }

        $isLabel = $kind !== null && in_array($kind, self::LABELS, true);
        if (! $isLabel) {
            foreach (self::sentences($plain) as $sentence) {
                if (($n = self::words($sentence)) > 20) {
                    $found[] = "UT-W6: a sentence has {$n} words; keep each to 20";
                    break;
                }
            }
            if (preg_match('~\p{L}\s*[—–]\s*\p{L}|\p{L}\s+-\s+\p{L}|;~u', $scan) === 1 || preg_match_all('~\(([^)]*)\)~', $scan, $brackets) && array_filter($brackets[1], fn (string $b): bool => self::words($b) >= 4) !== []) {
                $found[] = 'UT-W5: one idea per sentence (no dash between words, semicolon or bracketed clause of 4 words or more)';
            }
        }

        if ($kind !== null) {
            [$maxSentences, $maxWords, $what] = self::LIMITS[$kind];
            $words = self::words($plain);
            $count = count(self::sentences($plain));
            if ($words > $maxWords || ($maxSentences !== null && $count > $maxSentences)) {
                $found[] = "limit: {$what} is ".($maxSentences === null ? '' : "{$maxSentences} ".($maxSentences === 1 ? 'sentence' : 'sentences').' and ')."{$maxWords} words; this has ".($maxSentences === null ? '' : "{$count} and ")."{$words}".(! in_array($kind, self::SENTENCES, true) ? '' : '. Trim the lower-ranked sentence: its brackets, then examples after the first, then its last joined clause, then the sentence');
            }
            if ($isLabel && $kind !== 'confirm title' && preg_match('~[.!?:]$~', $plain) === 1 && ! str_ends_with($plain, '...')) {
                $found[] = 'UT-W13: no end punctuation on '.$what;
            }
            if ($kind === 'confirm title' && preg_match('~\.$~', $plain) === 1) {
                $found[] = 'UT-W13: no full stop on a confirm title';
            }
            if ($isLabel && preg_match_all('~(?<=\s)\p{Lu}\p{Ll}+~u', $scan) >= 2) {
                $found[] = 'UT-W13: sentence case for '.$what;
            }
            if (in_array($kind, self::SENTENCES, true) && preg_match('~[.!?][)"”’]?$~u', $plain) !== 1) {
                $found[] = 'UT-W13: end the sentence with a full stop';
            }
            if (in_array($kind, ['confirm', 'confirm title'], true) && preg_match('~\bare you sure\b~i', $scan) === 1) {
                $found[] = 'UT-W18: don\'t ask "Are you sure?"; name what is lost';
            }
            if (in_array($kind, ['error', 'field error'], true) && (preg_match('~\b[45]\d\d\b|\b[a-z]+_[a-z_]+\b|\berror:|\boops\b~i', preg_replace('~\{?\$[\w>-]+\}?~', ' x ', $scan) ?? $scan) === 1 || preg_match('~^something went wrong[.!]?$~i', $plain) === 1)) {
                $found[] = 'UT-W19: no status code, raw field name, "Error:", "Oops" or bare "Something went wrong"';
            }
            if ($title !== null && in_array($kind, ['caption', 'help line'], true) && trim($title) !== '' && mb_stripos($plain, trim($title)) !== false) {
                $found[] = 'UT-W17: it repeats its title "'.trim($title).'"';
            }
        }

        return $found;
    }

    /** @return list<array{target: string, check: string, line: int}> */
    public function violations(): array
    {
        $found = [];
        foreach ((new FrontendSource($this->config))->appFiles() as $path => $source) {
            if (str_ends_with($path, '.vue')) {
                array_push($found, ...$this->vue($path, $source));
            }
        }
        foreach ((new Source($this->config))->files($this->config->sourceRoots) as $path => $source) {
            // MCP tool and schema descriptions are read by agents, where an exact format ("YYYY-MM-DD.") matters more than plain words.
            if (str_ends_with($path, '.php') && ! preg_match('~(^|/)Mcp/~', $path)) {
                array_push($found, ...$this->php($path, $source));
            }
        }

        return $found;
    }

    /** @return list<array{target: string, check: string, line: int}> */
    private function report(string $path, string $source, int $offset, string $text, ?string $kind, ?string $title = null, array $extra = []): array
    {
        $found = [];
        $short = trim(preg_replace('~\s+~u', ' ', $text) ?? '');
        $short = mb_strlen($short) > 60 ? mb_substr($short, 0, 57).'…' : $short;
        foreach ([...$extra, ...$this->check($text, $kind, $title)] as $problem) {
            $found[] = ['target' => $path, 'check' => ($kind ?? 'text').' "'.$short.'": '.$problem, 'line' => substr_count(substr($source, 0, $offset), "\n") + 1];
        }

        return $found;
    }

    private function vue(string $path, string $source): array
    {
        if (($start = strpos($source, '<template')) === false) {
            return [];
        }
        $end = strrpos($source, '</template>');
        $template = substr($source, 0, $end === false ? strlen($source) : $end);
        preg_match_all('~<(script|style)\b.*?</\1>|<!--.*?-->|<[^>"\']*(?:(?:"[^"]*"|\'[^\']*\')[^>"\']*)*>~s', $template, $tags, PREG_OFFSET_CAPTURE, $start);

        $found = [];
        /** @var list<array{tag: string, kind: ?string, offset: int, text: string}> $stack */
        $stack = [];
        $cursor = $start;
        $text = function (string $segment, int $offset) use (&$stack, &$found, $path, $source): void {
            // Screen-reader-only text ("(opens in a new tab)") is for accessibility: never counted or checked.
            if (array_filter($stack, fn (array $entry): bool => $entry['hidden'] ?? false) !== []) {
                return;
            }
            if (trim(preg_replace('~\{\{.*?\}\}~s', '', $segment) ?? '') === '') {
                // A mustache alone is a placeholder: it still joins a labelled element's text.
                foreach ($stack as $i => $entry) {
                    if ($entry['kind'] !== null) {
                        $stack[$i]['text'] .= $segment;
                    }
                }

                return;
            }
            foreach (array_reverse(array_keys($stack)) as $i) {
                if ($stack[$i]['kind'] !== null) {
                    $stack[$i]['text'] .= $segment;

                    return;
                }
            }
            array_push($found, ...$this->report($path, $source, $offset + strlen($segment) - strlen(ltrim($segment)), $segment, null));
        };
        foreach ($tags[0] as [$tag, $offset]) {
            $text(substr($template, $cursor, $offset - $cursor), $cursor);
            $cursor = $offset + strlen($tag);
            if (str_starts_with($tag, '<!--') || preg_match('~^<(script|style)\b~', $tag) === 1) {
                continue;
            }
            if (preg_match('~^</\s*([\w.-]+)~', $tag, $close) === 1) {
                for ($i = count($stack) - 1; $i >= 0; $i--) {
                    if ($stack[$i]['tag'] === $close[1]) {
                        foreach (array_reverse(array_slice($stack, $i)) as $entry) {
                            if ($entry['kind'] !== null) {
                                array_push($found, ...$this->report($path, $source, $entry['offset'], $entry['text'], $entry['kind']));
                            }
                        }
                        $stack = array_slice($stack, 0, $i);
                        break;
                    }
                }

                continue;
            }
            if (preg_match('~^<\s*([\w.-]+)~', $tag, $open) !== 1) {
                continue;
            }
            $name = $open[1];
            preg_match_all('~(?<![:@\w.#-])([\w-]+)="([^"]*)"~', $tag, $attributes, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            $static = [];
            foreach ($attributes as $attribute) {
                $static[$attribute[1][0]] = [$attribute[2][0], $offset + $attribute[2][1]];
            }
            $title = $static['title'][0] ?? null;
            foreach ($static as $attribute => [$value, $at]) {
                if (($kind = self::attributeKind($name, $attribute, $static)) !== null) {
                    array_push($found, ...$this->report($path, $source, $at, $value, $kind, $attribute === 'title' ? null : $title));
                }
            }
            if (! str_ends_with($tag, '/>') && ! in_array(strtolower($name), self::VOID, true)) {
                $stack[] = ['tag' => $name, 'kind' => self::elementKind($name), 'offset' => $offset, 'text' => '', 'hidden' => preg_match('~\\bsr-only\\b~', $static['class'][0] ?? '') === 1];
            }
        }

        return $found;
    }

    /** @param array<string, array{string, int}> $static */
    private static function attributeKind(string $tag, string $attribute, array $static): ?string
    {
        $confirm = in_array($tag, self::CONFIRM_TAGS, true);

        return match ($attribute) {
            'label', 'aria-label' => in_array($tag, self::ACTION_TAGS, true) ? 'action label' : 'label',
            'submit-label', 'submitLabel', 'confirm-label', 'confirmLabel' => 'action label',
            'title' => $confirm ? 'confirm title' : ($tag === 'EmptyState' ? 'empty title' : 'label'),
            'description' => $confirm ? 'confirm' : ($tag === 'EmptyState' ? 'empty line' : (in_array($tag, self::CONTROL_TAGS, true) ? 'help line' : 'caption')),
            'body' => $tag === 'EmptyState' ? 'empty line' : null,
            'empty', 'empty-text', 'emptyText' => 'empty title',
            'help', 'hint' => 'help line',
            'placeholder' => 'placeholder',
            'error' => 'field error',
            'subtitle', 'lede', 'intro' => 'caption',
            default => null,
        };
    }

    private static function elementKind(string $tag): ?string
    {
        return match (true) {
            in_array($tag, self::ACTION_TAGS, true) => 'action label',
            in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'CardTitle', 'th', 'TableHead', 'label', 'Label'], true) => 'label',
            in_array($tag, ['DialogTitle', 'AlertDialogTitle'], true) => 'confirm title',
            in_array($tag, ['DialogDescription', 'AlertDialogDescription'], true) => 'confirm',
            default => null,
        };
    }

    /**
     * A literal joined with `.` reads whole: each other literal joins as text and each expression ($status, a call) as one placeholder,
     * up to the `,`, `)`, `]` or `;` that ends the argument.
     */
    private static function joined(string $source, int $after, string $text): string
    {
        $string = '~\\G\\s*\\.\\s*([\'"])((?:(?!\\1)[^\\\\\\\\]|\\\\\\\\.)*)\\1~';
        $expression = '~\\G\\s*\\.\\s*(?:[^\'",;()\\[\\].]|(\\((?:[^()]++|(?1))*\\))|\\[[^\\]]*\\]|->|::)+~';
        while (true) {
            if (preg_match($string, $source, $m, 0, $after) === 1) {
                $text .= stripslashes($m[2]);
            } elseif (preg_match($expression, $source, $m, 0, $after) === 1 && trim(substr($m[0], strpos($m[0], '.') + 1)) !== '') {
                $text .= ' {x} ';
            } else {
                return $text;
            }
            $after += strlen($m[0]);
        }
    }

    private function php(string $path, string $source): array
    {
        $string = '([\'"])((?:(?!\1)[^\\\\]|\\\\.)*)\1';
        $slots = [
            '~(?:\bnew\s+\\\\?(?:[\w\\\\]+\\\\)?Action|\bAction::make)\s*\(\s*(?:label\s*:\s*)?'.$string.'~' => 'action label',
            '~->label\(\s*'.$string.'~' => 'label',
            '~->(?:helperText|hint)\(\s*'.$string.'~' => 'help line',
            '~->placeholder\(\s*'.$string.'~' => 'placeholder',
            '~->description\(\s*'.$string.'~' => 'caption',
            '~->emptyStateHeading\(\s*'.$string.'~' => 'empty title',
            '~->emptyStateDescription\(\s*'.$string.'~' => 'empty line',
            '~->modalHeading\(\s*'.$string.'~' => 'confirm title',
            '~->modalDescription\(\s*'.$string.'~' => 'confirm',
            '~\bconfirm\s*:\s*'.$string.'~' => 'confirm',
            '~\bToast::\w+\(\s*'.$string.'~' => 'toast',
            '~->toast\(\s*'.$string.'~' => 'toast',
        ];
        $found = [];
        foreach ($slots as $pattern => $kind) {
            preg_match_all($pattern, $source, $calls, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($calls as $call) {
                array_push($found, ...$this->report($path, $source, $call[0][1], self::joined($source, $call[0][1] + strlen($call[0][0]), stripslashes($call[2][0])), $kind));
            }
        }
        // The array balanced by its brackets, skipping quoted text, so a `$subject['noun']` inside it doesn't end it early.
        preg_match_all('~ValidationException::withMessages\(\s*\[((?:[^\[\]\'"]++|\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*"|(\[(?:[^\[\]\'"]++|\'(?:[^\'\\\\]|\\\\.)*\'|"(?:[^"\\\\]|\\\\.)*"|(?2))*\]))*)\]~s', $source, $blocks, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($blocks as $block) {
            preg_match_all('~=>\s*\[?\s*'.$string.'~', $block[1][0], $messages, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($messages as $message) {
                array_push($found, ...$this->report($path, $source, $block[1][1] + $message[0][1], self::joined($block[1][0], $message[0][1] + strlen($message[0][0]), stripslashes($message[2][0])), 'error'));
            }
        }
        preg_match_all('~Toast::\w+\([^;]*?->action\(\s*([\'"])(delete|remove|discard|revoke)\b~i', $source, $actions, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
        foreach ($actions as $action) {
            $found[] = ['target' => $path, 'check' => 'toast action "'.$action[2][0].'": UT-W20: a toast\'s action never starts with a destructive verb', 'line' => substr_count(substr($source, 0, $action[0][1]), "\n") + 1];
        }

        return $found;
    }
}
