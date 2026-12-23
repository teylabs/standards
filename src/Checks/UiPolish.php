<?php

declare(strict_types=1);

namespace Tey\Standards\Checks;

use Tey\Standards\Configuration;
use Tey\Standards\Source;

/**
 * Refactoring UI polish rules that read literal source. All advisory until an app lists them in Configuration::$optionalRules.
 *
 * - ui.one-primary (RUI H8): a page component (`Page.vue`, or a page the PHP renders by name under pageRoots) renders at most one filled button: a `Button` with no `variant` or `variant="primary"`.
 *   Buttons in a dialog, sheet, menu or form are not counted, and buttons in different branches of a v-if / v-else chain are counted apart.
 * - ui.row-name-link: a row action labelled "Open" (a PHP `new Action('Open', …)` / `Action::make('Open')`, or a Link or Button reading "Open" in a
 *   table cell or a DataTable/ScrollList slot): the record's name is the link instead.
 * - ui.quiet-links (RUI T6): a text link (`a`, `Link`, `ModalLink` not styled as a button) carries no `text-primary`; it takes the link, ink or muted tone.
 * - ui.server-labels: a PHP Action descriptor's literal label: Add/New/Create with an explicit icon other than `plus`, and Submit, OK or Save changes (FRM-13).
 * - ui.destructive-confirm: a PHP Action descriptor with `destructive: true` has a confirm description that says whether it can be undone, and a
 *   Vue Button, button or FormCard submit labelled destructive (disable, turn off, regenerate, cancel plan, end, remove, delete, revoke) that acts on
 *   one click sits behind a kit confirm (Dialog, DropdownConfirm) instead
 *   (can, can't, cannot, undo, undone); a missing description counts.
 * - ui.action-label-length: a PHP Action descriptor's literal label is over 24 characters or 4 words, so it may not fit one line at 390 px.
 * - ui.dismiss-placement: in a kit Alert or Banner holding a dismiss (Dismiss, Cancel, Not now, Close) and a filled primary Button, the two
 *   sit in one group with the dismiss directly before the primary.
 * - ui.wording: UI text (Vue template text and text attributes, PHP Action labels) avoids the house word list: "e.g.", "click"/"tap",
 *   "please" and "View all". Filament-only apps are skipped.
 * - ui.menu-icons: a PHP Action descriptor placed in a menu (`menu: true` or `priority: 'overflow'`) resolves to no icon: no `icon`, no `download`, and
 *   neither its `key` nor its label's first word is in the kit's verb map (actionIconName, kit docs/single-actions.md › Menu rows). One iconless row
 *   makes its menu mix icons, so every row is checked. Hand-placed DropdownAction rows take their icon from the action at runtime and are not read.
 * - ui.breadcrumb-labels: a `WorkspaceRoutes::page()` or `PersonalPages::page()` crumb follows the breadcrumb label convention where a grep can tell:
 *   a `.create` route's literal title is `New {type}` (not Create, Add or Create new), an `.edit` route's literal title is not `Edit {thing}` (R5: plain
 *   `Edit`, or the section's own name), and no title is cut on the server (`Str::limit`, `->limit(`, `str_limit`, `mb_substr`, `substr`): the kit's
 *   Breadcrumbs cuts in the middle (R7). The record-crumb form (R2) needs the model, so it stays a written rule.
 * - ui.module-settings-layout: module settings pages (`app/Modules/<Module>/resources/js/pages/settings/**`) exist next to a Settings Layout.vue, yet no
 *   frontend script maps a `<Module>::settings/…` name to it (nothing reads both `::` and `settings/`), so they render outside the settings frame.
 */
final class UiPolish
{
    public const ONE_PRIMARY = 'ui.one-primary';

    public const ROW_NAME_LINK = 'ui.row-name-link';

    public const QUIET_LINKS = 'ui.quiet-links';

    public const SERVER_LABELS = 'ui.server-labels';

    public const MODULE_SETTINGS_LAYOUT = 'ui.module-settings-layout';

    public const DESTRUCTIVE_CONFIRM = 'ui.destructive-confirm';

    public const ACTION_LABEL_LENGTH = 'ui.action-label-length';

    public const DISMISS_PLACEMENT = 'ui.dismiss-placement';

    public const BREADCRUMB_LABELS = 'ui.breadcrumb-labels';

    public const MENU_ICONS = 'ui.menu-icons';

    public const WORDING = 'ui.wording';

    /** pattern => fix, matched case-insensitively on whole words */
    private const WORDS = [
        '~\\be\\.g\\.~i' => 'write "for example" or "such as" instead of "e.g."',
        '~\\b(?:click|tap)(?:s|ped|ping|ked|king)?\\b~i' => 'name the action instead of "click" or "tap" (it reads wrong on the other device): "Select", "Choose", "Open"',
        '~\\bplease\\b~i' => 'drop "please": say what to do',
        '~\\bview all\\b~i' => 'name what it shows ("All invoices") instead of "View all"',
    ];

    private const TEXT_ATTRIBUTES = 'label|description|placeholder|title|submit-label|submitLabel|aria-label|help|hint|empty-text|emptyText';

    /** The kit's menu verb map (actionIconName in kit v0.158.0): keys, then the label's first whole word. */
    private const MENU_KEYS = ['edit', 'reopen', 're-open', 'cancel', 'decline', 'merge', 'delete', 'remove', 'download', 'payment', 'revoke', 'void', 'disconnect', 'connect', 'reconnect', 'replace', 'unlink', 'link', 'approve', 'make-active', 'resume', 'pause', 'archive', 'restore', 'send', 'publish', 'pair', 'check', 'test', 'suspend', 'reinstate', 'make-owner', 'transfer-ownership'];

    private const MENU_VERBS = '~^(?:Add|New|Create|Edit|Re-?open|Cancel|Decline|Merge|Delete|Remove|Download|Revoke|Void|Disconnect|Connect|Reconnect|Replace|Unlink|Link|Approve|Make active|Resume|Pause|Archive|Restore|Send|Publish|Pair|Check(?![ -](?:in|out)\\b)|Test|Suspend|Reinstate|Make owner|Transfer ownership)\\b~i';

    public const RULES = [self::BREADCRUMB_LABELS, self::ONE_PRIMARY, self::ROW_NAME_LINK, self::QUIET_LINKS, self::SERVER_LABELS, self::MODULE_SETTINGS_LAYOUT, self::DESTRUCTIVE_CONFIRM, self::ACTION_LABEL_LENGTH, self::DISMISS_PLACEMENT, self::MENU_ICONS, self::WORDING];

    private const ASIDE = ['Dialog', 'DialogContent', 'AlertDialog', 'Sheet', 'Modal', 'Drawer', 'DropdownMenu', 'DropdownMenuContent', 'Popover', 'Form', 'form', 'FormCard', 'EmptyState'];

    private const ROWS = '~^(?:DataTable|ScrollList|ScrollListRow|Workbench|RowActions)$~';

    private ?FrontendSource $pages = null;

    public function __construct(private readonly Configuration $config) {}

    /** @return list<array{target: string, check: string, line?: int}> */
    public function violations(string $rule): array
    {
        $found = match ($rule) {
            self::ONE_PRIMARY => $this->vue(fn (string $path, VueTemplate $template): array => ($this->pages ??= new FrontendSource($this->config))->page($path) ? $this->onePrimary($path, $template) : []),
            self::ROW_NAME_LINK => [...$this->vue($this->rowOpen(...)), ...$this->php('~^Open$~', 'row action "Open": make the record\'s name the row link and drop the Open action')],
            self::QUIET_LINKS => $this->vue($this->quietLinks(...)),
            self::SERVER_LABELS => $this->serverLabels(),
            self::MODULE_SETTINGS_LAYOUT => $this->moduleSettings(),
            self::DESTRUCTIVE_CONFIRM => [...$this->vue($this->unconfirmed(...)), ...$this->php('~~', 'destructive action "%s": its confirm description must say whether it can be undone ("This cannot be undone.")',
                fn (string $rest): bool => preg_match('~\\bdestructive\\s*:\\s*true\\b~', $rest) === 1
                    && preg_match('~[\'"]description[\'"]\\s*=>\\s*([\'"])(?:\\\\.|(?!\\1).)*\\b(?:can|can\'t|cannot|undo|undone)\\b~i', $rest) !== 1)],
            self::ACTION_LABEL_LENGTH => $this->php('~^(?:.{25,}|(?:\\S+\\s+){4}\\S.*)$~s', 'action label "%s" is over 24 characters or 4 words: shorten it to fit one line at 390 px ("Add holidays")'),
            self::BREADCRUMB_LABELS => $this->breadcrumbLabels(),
            self::DISMISS_PLACEMENT => $this->vue($this->dismissPlacement(...)),
            self::WORDING => $this->wording(),
            self::MENU_ICONS => $this->php('~~', 'menu action "%s" has no icon: name a verb the kit maps (kit docs/single-actions.md › Menu rows) or set icon, so the menu does not mix icon and no-icon rows',
                fn (string $rest, string $label): bool => preg_match('~\\bmenu\\s*:\\s*true\\b|\\bpriority\\s*:\\s*[\'"]overflow[\'"]~', $rest) === 1
                    && preg_match('~\\b(?:icon\\s*:\\s*[\'"][^\'"]|download\\s*:\\s*true\\b)~', $rest) !== 1
                    && ! (preg_match('~\\bkey\\s*:\\s*[\'"]([^\'"]+)[\'"]~', $rest, $key) === 1 && in_array(strtolower($key[1]), self::MENU_KEYS, true))
                    && preg_match(self::MENU_VERBS, $label) !== 1),
            default => [],
        };

        return array_values(array_unique($found, SORT_REGULAR));
    }

    /** Labels that destroy or switch off something: one click must not do it without a confirm ([L] Starter, Dec 23). */
    private const DESTRUCTIVE_LABEL = '~^\\s*(?:disable|turn off|regenerate|cancel (?:plan|subscription|membership)|end (?!date\\b)\\w+|remove|delete|revoke)\\b~i';

    /** Kit parts that already confirm, or a dialog whose own button is the confirm. */
    private const CONFIRMS = ['Dialog', 'DialogContent', 'DialogFooter', 'AlertDialog', 'AlertDialogContent', 'ConfirmDialog', 'ConfirmationModal', 'DropdownConfirm', 'DropdownDelete', 'Modal', 'dialog'];

    /** A Button or button (or a FormCard submit) labelled as destructive that acts on one click, outside any kit confirm. */
    private function unconfirmed(string $path, VueTemplate $template): array
    {
        $found = [];
        foreach ($template->descendants() as $node) {
            if ($node->closest([...self::CONFIRMS, ...$this->config->uiConfirmComponents]) !== null || $node->has('confirm') || $node->has(':confirm')) {
                continue;
            }
            $label = match (true) {
                in_array($node->tag, ['Button', 'button'], true) => trim(preg_replace('~\\s+~', ' ', $node->text()) ?? ''),
                $node->tag === 'FormCard' => (string) ($node->attribute('submit-label') ?? $node->attribute('submitLabel') ?? ''),
                default => '',
            };
            // A FormCard whose submit slot holds a confirm (a kit Dialog around its Button) is confirmed.
            if ($node->tag === 'FormCard' && array_filter($node->descendants(), fn (VueTemplate $child): bool => in_array($child->tag, [...self::CONFIRMS, ...$this->config->uiConfirmComponents], true)) !== []) {
                continue;
            }
            $acts = $node->tag === 'FormCard' || $node->has('@click') || $node->has('v-on:click') || $node->attribute('type') === 'submit' || $node->closest(['form', 'Form']) !== null;
            if ($label === '' || ! $acts || preg_match(self::DESTRUCTIVE_LABEL, $label) !== 1) {
                continue;
            }
            $handler = (string) ($node->attribute('@click') ?? $node->attribute('v-on:click') ?? '');
            if (preg_match('~confirm|open|show|ask~i', $handler) === 1) {
                continue;
            }
            $found[] = ['target' => $path, 'check' => "destructive action \"{$label}\" runs on one click: put it behind a confirm (the kit's Dialog or DropdownConfirm, or your own listed in uiConfirmComponents), saying whether it can be undone", 'line' => $node->line];
        }

        return $found;
    }

    /** @param callable(string, VueTemplate): list<array> $read */
    private function vue(callable $read): array
    {
        $found = [];
        foreach ((new FrontendSource($this->config))->appFiles() as $path => $source) {
            if (str_ends_with($path, '.vue') && ($template = VueTemplate::parse($source)) !== null) {
                array_push($found, ...$read($path, $template));
            }
        }

        return $found;
    }

    private function onePrimary(string $path, VueTemplate $template): array
    {
        $filled = array_values(array_filter($template->descendants(), fn (VueTemplate $node): bool => $node->tag === 'Button'
            && ! $node->has(':variant') && ! $node->has('v-bind:variant') && in_array($node->attribute('variant') ?? 'primary', ['primary', 'default'], true)
            && ! $node->alternative() && $node->parent?->closest(self::ASIDE) === null));

        // Counted per conditional branch (the nearest ancestor, not the button itself, in a v-if / v-else chain): alternative states of a page never show together; sibling v-ifs can, so they count together.
        $branches = [];
        foreach ($filled as $button) {
            for ($up = $button->parent; $up !== null && ! self::alternatives($up); $up = $up->parent);
            $branches[$up === null ? 0 : spl_object_id($up)][] = $button;
        }
        foreach ($branches as $buttons) {
            if (count($buttons) > 1) {
                return [['target' => $path, 'check' => count($buttons).' filled (primary) buttons on one page: keep one primary, make the rest secondary or ghost', 'line' => $buttons[1]->line]];
            }
        }

        return [];
    }

    /** Whether $node is a branch of a v-if chain: a v-else(-if), or a v-if followed by one. */
    private static function alternatives(VueTemplate $node): bool
    {
        if ($node->alternative()) {
            return true;
        }
        if (preg_match('~(?:^|\\s)v-if(?=[\\s=]|$)~', $node->attributes) !== 1 || $node->parent === null) {
            return false;
        }
        $siblings = $node->parent->elements();
        $next = $siblings[array_search($node, $siblings, true) + 1] ?? null;

        return $next !== null && $next->alternative();
    }

    private function rowOpen(string $path, VueTemplate $template): array
    {
        $found = [];
        foreach ($template->descendants() as $node) {
            if (! in_array($node->tag, ['a', 'Link', 'ModalLink', 'Button', 'button'], true) || trim($node->attribute('label') ?? $node->text()) !== 'Open') {
                continue;
            }
            for ($up = $node->parent; $up !== null; $up = $up->parent) {
                if ($up->tag === 'td' || preg_match(self::ROWS, $up->tag) === 1) {
                    $found[] = ['target' => $path, 'check' => 'row action "Open": make the record\'s name the row link and drop the Open action', 'line' => $node->line];
                    break;
                }
            }
        }

        return $found;
    }

    private function dismissPlacement(string $path, VueTemplate $template): array
    {
        $found = [];
        foreach ($template->descendants() as $box) {
            if (! in_array($box->tag, ['Alert', 'Banner'], true)) {
                continue;
            }
            $buttons = array_filter($box->descendants(), fn (VueTemplate $n): bool => in_array($n->tag, ['Button', 'button'], true));
            $dismiss = $primary = null;
            foreach ($buttons as $button) {
                if (preg_match('~^(?:Dismiss|Cancel|Not now|Close)$~i', trim($button->attribute('label') ?? $button->text())) === 1) {
                    $dismiss ??= $button;
                } elseif (! $button->has(':variant') && in_array($button->attribute('variant') ?? 'primary', ['primary', 'default'], true)) {
                    $primary ??= $button;
                }
            }
            if ($dismiss === null || $primary === null) {
                continue;
            }
            $siblings = $primary->parent?->elements() ?? [];
            $at = array_search($primary, $siblings, true);
            if ($dismiss->parent !== $primary->parent || $at === false || ($siblings[$at - 1] ?? null) !== $dismiss) {
                $found[] = ['target' => $path, 'check' => $box->tag.' with a dismiss and a primary action: put them in one group, dismiss directly before the primary', 'line' => $dismiss->line];
            }
        }

        return $found;
    }

    private function breadcrumbLabels(): array
    {
        $found = [];
        foreach ((new Source($this->config))->files([...$this->config->sourceRoots, 'routes']) as $path => $source) {
            if (! str_ends_with($path, '.php') || ! str_contains($source, '::page(')) {
                continue;
            }
            preg_match_all('~\\b(?:WorkspaceRoutes|PersonalPages)::page\\([^;]*~', $source, $calls, PREG_OFFSET_CAPTURE);
            foreach ($calls[0] as [$call, $offset]) {
                $line = substr_count(substr($source, 0, $offset), "\n") + 1;
                if (preg_match('~\\bStr::limit\\(|->limit\\(|\\bstr_limit\\(|\\b(?:mb_)?substr\\(~', $call) === 1) {
                    $found[] = ['target' => $path, 'check' => 'breadcrumb title cut on the server: send the full label, the kit\'s Breadcrumbs cuts it in the middle', 'line' => $line];
                }
                if (preg_match('~([\'"])([\w-]+(?:\\.[\w-]+)+)\\1\\s*,\\s*([\'"])((?:(?!\\3).)*)\\3~', $call, $m) !== 1) {
                    continue;
                }
                [$name, $title] = [$m[2], $m[4]];
                if (str_ends_with($name, '.create') && preg_match('~^(?:Create|Add)\\b~i', $title) === 1) {
                    $found[] = ['target' => $path, 'check' => "create crumb \"{$title}\": label it New {type} (\"New job\")", 'line' => $line];
                } elseif (str_ends_with($name, '.edit') && preg_match('~^Edit\\s+\\S~', $title) === 1) {
                    $found[] = ['target' => $path, 'check' => "edit crumb \"{$title}\": label it plain Edit, under the record crumb", 'line' => $line];
                }
            }
        }

        return $found;
    }

    private function quietLinks(string $path, VueTemplate $template): array
    {
        $found = [];
        foreach ($template->descendants() as $node) {
            if (! in_array($node->tag, ['a', 'Link', 'ModalLink'], true) || $node->has('variant') || $node->has(':variant') || $node->attribute('as') === 'button') {
                continue;
            }
            if ($node->hasUtility('~^bg-~') || ! $node->hasUtility('~^text-primary$~')) {
                continue; // a filled control, or not primary-coloured
            }
            $found[] = ['target' => $path, 'check' => 'text link in text-primary: use the link, ink (text-foreground) or muted tone', 'line' => $node->line];
        }

        return $found;
    }

    /** Literal labels of PHP Action descriptors matching $label. */
    private function php(string $label, string $check, ?callable $also = null): array
    {
        $found = [];
        foreach ((new Source($this->config))->files($this->config->sourceRoots) as $path => $source) {
            if (! str_ends_with($path, '.php') || ! str_contains($source, 'Action')) {
                continue;
            }
            preg_match_all('~(?:\bnew\s+\\\\?(?:[\w\\\\]+\\\\)?Action|\bAction::make)\s*\(\s*(?:label\s*:\s*)?([\'"])((?:(?!\1)[^\\\\]|\\\\.)*)\1([^;]*)~', $source, $calls, PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
            foreach ($calls as $call) {
                $text = $call[2][0];
                if (preg_match($label, $text) === 1 && ($also === null || $also(preg_split('~\bnew\s|\bAction::~', $call[3][0])[0], $text))) {
                    $found[] = ['target' => $path, 'check' => str_replace('%s', $text, $check), 'line' => substr_count(substr($source, 0, $call[0][1]), "\n") + 1];
                }
            }
        }

        return $found;
    }

    private function wording(): array
    {
        $composer = is_file($this->config->base.'/composer.json') ? json_decode((string) file_get_contents($this->config->base.'/composer.json'), true) : null;
        $requires = is_array($composer['require'] ?? null) ? $composer['require'] : [];
        if (isset($requires['filament/filament']) && ! isset($requires['inertiajs/inertia-laravel'])) {
            return [];
        }
        $found = [];
        foreach (self::WORDS as $pattern => $fix) {
            array_push($found, ...$this->php($pattern, 'UI text "%s": '.$fix));
        }
        foreach ((new FrontendSource($this->config))->appFiles() as $path => $source) {
            if (! str_ends_with($path, '.vue') || ($start = strpos($source, '<template')) === false) {
                continue;
            }
            $end = strrpos($source, '</template>');
            $template = substr($source, 0, $end === false ? strlen($source) : $end);
            // Tags (with quoted attributes that may hold >) and the text between them; script and style blocks are never text.
            preg_match_all('~<(script|style)\\b.*?</\\1>|<[^>"\']*(?:(?:"[^"]*"|\'[^\']*\')[^>"\']*)*>~s', $template, $tags, PREG_OFFSET_CAPTURE, $start);
            $pieces = [];
            $cursor = $start;
            foreach ($tags[0] as [$tag, $offset]) {
                $pieces[] = [substr($template, $cursor, $offset - $cursor), $cursor];
                if (preg_match_all('~(?<![:@\\w.-])(?:'.self::TEXT_ATTRIBUTES.')="([^"]*)"~', $tag, $attributes, PREG_OFFSET_CAPTURE)) {
                    foreach ($attributes[1] as [$value, $at]) {
                        $pieces[] = [$value, $offset + $at];
                    }
                }
                $cursor = $offset + strlen($tag);
            }
            foreach ($pieces as [$text, $offset]) {
                $text = preg_replace('~\\{\\{.*?\\}\\}~s', ' ', $text) ?? '';
                foreach (self::WORDS as $pattern => $fix) {
                    if (preg_match($pattern, $text, $hit, PREG_OFFSET_CAPTURE) === 1) {
                        $found[] = ['target' => $path, 'check' => 'UI text "'.trim(preg_replace('~\\s+~', ' ', $text) ?? '').'": '.$fix, 'line' => substr_count(substr($source, 0, $offset + $hit[0][1]), "\n") + 1];
                    }
                }
            }
        }

        return $found;
    }

    private function serverLabels(): array
    {
        return [
            ...$this->php('~^(?:Add|New|Create)\b~', 'action "%s" sets an icon other than plus: drop the icon (the kit adds plus) or set icon: \'plus\'',
                fn (string $rest): bool => preg_match('~\bicon\s*:\s*[\'"](?!plus[\'"])~', $rest) === 1),
            ...$this->php('~^(?:Submit|OK|Ok|Save changes)$~', 'action label "%s": say Save on edit and Create <thing> on create (FRM-13)'),
        ];
    }

    private function moduleSettings(): array
    {
        $base = $this->config->base;
        $pages = glob($base.'/app/Modules/*/resources/js/pages/settings', GLOB_ONLYDIR) ?: [];
        $frames = glob($base.'/resources/js/pages/*/Settings/Layout.vue') ?: [];
        if ($pages === [] || $frames === []) {
            return [];
        }
        foreach ((new FrontendSource($this->config))->files() as $path => $source) {
            if (preg_match('~\.(?:ts|js|vue)$~', $path) === 1 && ! str_contains($path, '/pages/') && str_contains($source, '::') && str_contains($source, 'settings/')) {
                return [];
            }
        }
        $modules = array_map(fn (string $dir): string => basename(dirname($dir, 4)), $pages);
        $entry = is_file($base.'/resources/js/app.ts') ? 'resources/js/app.ts' : 'resources/js/app.js';

        return [['target' => $entry, 'check' => 'module settings pages ('.implode(', ', $modules).'::settings/…) are not mapped to '.substr($frames[0], strlen($base) + 1).': the layout callback only matches folder Layout.vue files, so they render outside the settings frame']];
    }
}
