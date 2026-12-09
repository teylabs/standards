<?php

declare(strict_types=1);

namespace Tey\Standards\Checks;

use Illuminate\Support\Str;
use JsonException;
use PhpParser\Error;
use PhpParser\Node;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use stdClass;

/** Validates declarations only; references are never executed or printed. */
final class McpParity
{
    private const CATEGORIES = ['success', 'authorization', 'validation', 'privacy', 'audit', 'retry', 'stale', 'confirmation', 'uncertain_outcome', 'handoff', 'status', 'no_bypass', 'error', 'recovery'];

    /**
     * The only reasons a mutating route may stay out of MCP. An agent acts as the signed-in user, and which tools it may use is the user's choice
     * (allow, ask or off per tool), so "UI only" is not a developer's call: it is limited to what an agent acting as the user cannot or must not do.
     */
    public const UI_ONLY_CATEGORIES = ['credential', 'public-visitor', 'auth', 'webhook', 'platform', 'person-only'];

    /** MCP-only tool arguments a variant's UI mode never takes; they may appear in either adapter's options. */
    private const PROTOCOL_OPTIONS = ['intent_key', 'confirm_token'];

    /** Auth, framework and broadcasting routes an app may publish into its own route files; Fortify, Sanctum and other package routes live in vendor and are never scanned. */
    public const ROUTE_EXCLUSIONS = [
        'login', 'logout', 'register', 'password.*', 'verification.*', 'two-factor.*', 'user-password.*', 'user-profile-information.*', 'sanctum.*', 'broadcasting.*', 'livewire.*',
        '/login', '/logout', '/register', '/forgot-password', '/reset-password', '/two-factor-challenge', '/email/*', '/user/password', '/user/confirm-password', '/user/confirmed-password-status', '/user/profile-information', '/user/two-factor-*', '/sanctum/*', '/broadcasting/*', '/livewire/*',
    ];

    /** @var list<string> */
    private array $findings = [];

    /** @var list<array{target: string, check: string, line?: int}> */
    private array $routeFindings = [];

    /** @var list<string> */
    private array $locked = [];

    /** @var list<string> ids of capabilities recorded as `status: "missing"` */
    private array $gaps = [];

    /** @var list<array{id: string, operation: mixed, ability: mixed, tool: string, routes: list<string>}> capabilities whose MCP path is a tool */
    private array $tools = [];

    /**
     * @param  list<string>  $routeRoots  route roots scanned for mutating routes, module globs included
     * @param  list<string>  $routeExclusions  Str::is patterns against a route's name or "/uri"
     */
    public function __construct(private readonly string $base, private readonly string $manifest = 'docs/mcp-capabilities.json', private readonly array $routeRoots = ['routes'], private readonly array $routeExclusions = self::ROUTE_EXCLUSIONS) {}

    /** @return list<array{target: string, check: string}> */
    public function violations(): array
    {
        $this->findings = [];
        $this->routeFindings = [];
        $this->locked = [];
        $this->gaps = [];
        $this->tools = [];
        try {
            $lock = $this->readJson('composer.lock');
        } catch (JsonException) {
            $lock = null;
        }
        foreach (['packages', 'packages-dev'] as $key) {
            foreach (is_array($lock->{$key} ?? null) ? $lock->{$key} : [] as $package) {
                if (is_string($package->name ?? null)) {
                    $this->locked[] = $package->name;
                }
            }
        }

        if (! file_exists($this->base.'/'.$this->manifest) && ! is_link($this->base.'/'.$this->manifest) && ! $this->requiresMcp()) {
            // An app with no MCP server and no mutating routes (a static site) has nothing to declare.
            $routes = new McpRoutes($this->base, $this->routeRoots);
            if ($routes->routes === [] && array_filter($routes->errors, fn (array $e): bool => ! str_contains($e['check'], 'no route files')) === []) {
                return [];
            }
        }
        if (! $this->localFile($this->manifest)) {
            $this->findings[] = 'capability inventory is missing or is a symlink';
        } else {
            try {
                $data = $this->readJson($this->manifest);
                if (! $data instanceof stdClass || ($data->version ?? null) !== 1) {
                    $this->findings[] = 'capability inventory needs version 1';
                } elseif (! is_array($data->inventory ?? null) || ! array_is_list($data->inventory) || $data->inventory === [] || ! is_array($data->capabilities ?? null) || ! array_is_list($data->capabilities) || $data->capabilities === []) {
                    $this->findings[] = 'non-empty UI inventory and capabilities are required';
                } else {
                    $this->inventory($data->inventory, $data->capabilities);
                }
            } catch (JsonException) {
                $this->findings[] = 'capability inventory is not readable JSON';
            }
        }

        $count = count($this->gaps);
        $hint = sprintf('rule 55: %d write %s without a tool. Add the MCP tool, or keep the gap baselined (standards:allowlist --baseline --rule=55) until it ships.', $count, $count === 1 ? 'capability' : 'capabilities');
        $gaps = array_map(fn (string $id): array => ['target' => $this->manifest, 'check' => 'capability '.$id.' has no MCP tool (status: missing)', 'hint' => $hint], $this->gaps);

        return [...array_map(fn (string $check): array => ['target' => $this->manifest, 'check' => $check], $this->findings), ...$gaps, ...$this->routeFindings, ...$this->unbound()];
    }

    /**
     * Every mutating route in the app's route files needs a capability that lists it in `routes`, by name or as "METHOD /uri":
     * one with an MCP path, one marked `uiOnly` with an allowed category, or one recorded as `status: "missing"` (a gap, reported as a finding).
     *
     * @param  array<string, list<string>>  $covered  capability label => declared route keys
     */
    private function routeCoverage(array $covered): void
    {
        $routes = new McpRoutes($this->base, $this->routeRoots);
        $this->routeFindings = $routes->errors;
        $keys = array_merge(...array_values($covered ?: [[]]));
        $known = array_merge(...array_map(McpRoutes::keys(...), $routes->routes ?: [['methods' => '', 'uri' => '', 'name' => null]]));
        foreach ($covered as $label => $declared) {
            foreach (array_diff($declared, $known) as $stale) {
                $this->routeFindings[] = ['target' => $this->manifest, 'check' => $label.' lists route '.$stale.' that no route file defines'];
            }
        }
        $this->operations($routes->routes);
        foreach ($routes->routes as $route) {
            $candidates = McpRoutes::keys($route);
            if (array_intersect($candidates, $keys) !== [] || $this->excluded($route)) {
                continue;
            }
            $this->routeFindings[] = [
                'target' => $route['path'],
                'check' => 'mutating route '.$route['methods'].' '.$route['uri'].($route['name'] === null ? '' : ' ('.$route['name'].')').($route['action'] === null ? '' : ' -> '.$route['action']).' has no MCP capability, uiOnly category or status missing declaration',
                'line' => $route['line'],
            ];
        }
    }

    /**
     * A tool capability that names its `operation` (the class both the controller and the tool call, which authorises the principal itself) and its `ability`
     * (what the kit's GatedByCapability hides the tool by) is checked statically: each listed route's controller method and the tool reference the operation
     * class, and the tool declares the ability as its `ABILITY` constant or in its #[Capability] attribute.
     *
     * @param  list<array{path: string, line: int, methods: string, uri: string, name: ?string, action: ?string, middleware: list<string>}>  $routes
     */
    private function operations(array $routes): void
    {
        foreach ($this->tools as $tool) {
            $label = 'capability '.$tool['id'];
            $operation = $tool['operation'];
            $ability = $tool['ability'];
            if ($operation === null && $ability === null) {
                continue;
            }
            $class = $this->classNode($tool['tool'], $tool['symbol']);
            if ($operation !== null) {
                $operation = is_string($operation) ? ltrim($operation, '\\') : '';
                if ($operation === '' || $this->classFile($operation) === null) {
                    $this->routeFindings[] = ['target' => $this->manifest, 'check' => $label.' names an operation with no source file under the app\'s PSR-4 autoload'];
                } else {
                    if ($class === null || ! $this->references($class, $operation)) {
                        $this->routeFindings[] = ['target' => $tool['tool'], 'check' => $label.'\'s tool does not reference its operation '.$operation];
                    }
                    foreach ($routes as $route) {
                        if (array_intersect(McpRoutes::keys($route), $tool['routes']) === []) {
                            continue;
                        }
                        [$controller, $method] = $route['action'] === null ? [null, null] : [...explode('@', $route['action'], 2), '__invoke'];
                        $file = $controller === null ? null : $this->classFile($controller);
                        $body = $file === null ? null : $this->classNode($file, $controller)?->getMethod((string) $method);
                        if ($body === null || ! $this->references($body, $operation)) {
                            $this->routeFindings[] = ['target' => $route['path'], 'check' => $label.': route '.$route['methods'].' '.$route['uri'].($route['action'] === null ? '' : ' -> '.$route['action']).' does not reference its operation '.$operation, 'line' => $route['line']];
                        }
                    }
                }
            }
            if ($ability !== null && ($class === null || ! is_string($ability) || ! $this->declaresAbility($class, $ability))) {
                $this->routeFindings[] = ['target' => $tool['tool'], 'check' => $label.'\'s tool does not declare its ability '.(is_string($ability) ? $ability : '').' as ABILITY or in #[Capability]'];
            }
        }
    }

    /**
     * Advisory while apps adopt the operation pattern: one finding per tool capability without an `operation` or an `ability`, with the counts in the hint.
     *
     * @return list<array{target: string, check: string, hint: string, advisory: true}>
     */
    private function unbound(): array
    {
        $noOperation = array_values(array_filter($this->tools, fn (array $tool): bool => $tool['operation'] === null));
        $noAbility = array_values(array_filter($this->tools, fn (array $tool): bool => $tool['ability'] === null));
        $hint = sprintf('rule 55: %d of %d tool capabilities name no operation, %d no ability. Name the operation class the controller and tool both call, and the ability the tool is gated by.', count($noOperation), count($this->tools), count($noAbility));
        $findings = [];
        foreach ($this->tools as $tool) {
            $missing = array_keys(array_filter(['operation' => $tool['operation'] === null, 'ability' => $tool['ability'] === null]));
            if ($missing !== []) {
                $findings[] = ['target' => $this->manifest, 'check' => 'capability '.$tool['id'].' names no '.implode(' or ', $missing), 'hint' => $hint, 'advisory' => true];
            }
        }

        return $findings;
    }

    /** The project-relative file of a class under the app's PSR-4 autoload, or null. */
    private function classFile(string $class): ?string
    {
        try {
            $composer = $this->readJson('composer.json');
        } catch (JsonException) {
            return null;
        }
        foreach ([$composer->autoload ?? null, $composer->{'autoload-dev'} ?? null] as $autoload) {
            foreach (get_object_vars(($autoload ?? null)?->{'psr-4'} ?? new stdClass) as $prefix => $directories) {
                if ($prefix === '' || ! str_starts_with($class, $prefix)) {
                    continue;
                }
                foreach ((array) $directories as $directory) {
                    $path = ltrim(rtrim((string) $directory, '/').'/'.str_replace('\\', '/', substr($class, strlen($prefix))).'.php', './');
                    if ($this->localFile($path)) {
                        return $path;
                    }
                }
            }
        }

        return null;
    }

    /** The class declared in a project file, names resolved: the named one, else the first. */
    private function classNode(string $path, ?string $class = null): ?Node\Stmt\Class_
    {
        if (! $this->localFile($path)) {
            return null;
        }
        try {
            $nodes = (new NodeTraverser(new NameResolver))->traverse((new ParserFactory)->createForNewestSupportedVersion()->parse((string) file_get_contents($this->base.'/'.$path)) ?? []);
        } catch (Error) {
            return null;
        }
        // A manifest symbol may name a method ("Class::method"); the class is the part before "::".
        $class = $class === null ? null : explode('::', $class, 2)[0];
        foreach ((new NodeFinder)->findInstanceOf($nodes, Node\Stmt\Class_::class) as $node) {
            if ($class === null || ($node->namespacedName?->toString() === ltrim($class, '\\')) || $node->name?->toString() === $class) {
                return $node;
            }
        }

        return null;
    }

    /** Whether the app requires or locks laravel/mcp. */
    private function requiresMcp(): bool
    {
        try {
            $composer = $this->readJson('composer.json');
        } catch (JsonException) {
            $composer = null;
        }
        // Only production use counts: laravel/boost in require-dev pulls laravel/mcp into the lock without the app serving MCP.
        if (array_key_exists('laravel/mcp', get_object_vars($composer->require ?? new stdClass))) {
            return true;
        }
        try {
            $lock = $this->readJson('composer.lock');
        } catch (JsonException) {
            return false;
        }
        foreach (is_array($lock->packages ?? null) ? $lock->packages : [] as $package) {
            if (array_key_exists('laravel/mcp', get_object_vars($package->require ?? new stdClass))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the node names $class, directly or through a trait it uses (resolved under the app's PSR-4 autoload, traits of traits included).
     *
     * @param  array<string, true>  $seen
     */
    private function references(Node $node, string $class, array $seen = []): bool
    {
        if ((new NodeFinder)->findFirst([$node], fn (Node $name): bool => $name instanceof Node\Name && ltrim($name->toString(), '\\') === $class) !== null) {
            return true;
        }
        if (! $node instanceof Node\Stmt\ClassLike) {
            return false;
        }
        foreach ($node->getTraitUses() as $use) {
            foreach ($use->traits as $trait) {
                $name = ltrim($trait->toString(), '\\');
                $file = isset($seen[$name]) ? null : $this->classFile($name);
                $seen[$name] = true;
                $traitNode = $file === null ? null : $this->traitNode($file, $name);
                if ($traitNode !== null && $this->references($traitNode, $class, $seen)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function traitNode(string $path, string $trait): ?Node\Stmt\Trait_
    {
        try {
            $nodes = (new NodeTraverser(new NameResolver))->traverse((new ParserFactory)->createForNewestSupportedVersion()->parse((string) file_get_contents($this->base.'/'.$path)) ?? []);
        } catch (Error) {
            return null;
        }
        foreach ((new NodeFinder)->findInstanceOf($nodes, Node\Stmt\Trait_::class) as $node) {
            if ($node->namespacedName?->toString() === $trait) {
                return $node;
            }
        }

        return null;
    }

    private function declaresAbility(Node\Stmt\Class_ $class, string $ability): bool
    {
        foreach ($class->getConstants() as $constants) {
            foreach ($constants->consts as $constant) {
                if ($constant->name->toString() === 'ABILITY' && $constant->value instanceof Node\Scalar\String_ && $constant->value->value === $ability) {
                    return true;
                }
            }
        }
        foreach ($class->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                if (in_array($attribute->name->getLast(), ['Capability'], true)) {
                    foreach ($attribute->args as $argument) {
                        if ($argument->value instanceof Node\Scalar\String_ && $argument->value->value === $ability) {
                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }

    /** @param array{name: ?string, uri: string, middleware: list<string>} $route */
    private function excluded(array $route): bool
    {
        if (stripos($route['uri'], 'webhook') !== false && preg_grep('/signature|signed|verif/i', $route['middleware']) !== []) {
            return true;
        }

        return Str::is($this->routeExclusions, $route['uri']) || ($route['name'] !== null && Str::is($this->routeExclusions, $route['name']));
    }

    /** @param list<mixed> $inventory
     * @param  list<mixed>  $capabilities
     */
    private function inventory(array $inventory, array $capabilities): void
    {
        $ids = $uiPaths = $variantIds = $routeKeys = [];
        foreach ($capabilities as $number => $capability) {
            $label = 'capability '.($number + 1);
            if (! $capability instanceof stdClass) {
                $this->findings[] = $label.' must be an object';

                continue;
            }
            $name = $capability->id ?? null;
            if (! $this->identifier($name) || in_array($name, $ids, true)) {
                $this->findings[] = $label.' needs a unique stable id';

                continue;
            }
            $ids[] = $name;
            if (property_exists($capability, 'routes') && ! $this->strings($capability->routes)) {
                $this->findings[] = $label.' needs routes as a non-empty list of route names or "METHOD /uri"';
            } elseif (property_exists($capability, 'routes')) {
                $routeKeys[$label] = array_map(self::routeKey(...), $capability->routes);
            }
            if (property_exists($capability, 'status')) {
                if ($capability->status !== 'missing' || property_exists($capability, 'uiOnly')) {
                    $this->findings[] = $label.' ('.$name.') may only carry status "missing", and not together with uiOnly';
                } else {
                    $this->gaps[] = $name;
                }
                if (! property_exists($capability, 'routes')) {
                    $this->findings[] = $label.' ('.$name.') is status missing but lists no routes';
                }

                continue;
            }
            if (property_exists($capability, 'uiOnly')) {
                if (! in_array($capability->uiOnly, self::UI_ONLY_CATEGORIES, true)) {
                    $this->findings[] = $label.' ('.$name.') is uiOnly without an allowed category ('.implode(', ', self::UI_ONLY_CATEGORIES).'): give it an MCP tool or record it as status "missing"';
                }
                if (property_exists($capability, 'reason') && ! $this->text($capability->reason)) {
                    $this->findings[] = $label.' ('.$name.') has a blank reason';
                }
                if (! property_exists($capability, 'routes')) {
                    $this->findings[] = $label.' ('.$name.') is uiOnly but lists no routes';
                }

                continue;
            }
            $kind = $capability->kind ?? null;
            if (! in_array($kind, ['read', 'write', 'external'], true)) {
                $this->findings[] = $label.' needs read, write or external kind';
            }
            $ui = $capability->ui ?? null;
            if (! is_array($ui) || $ui === [] || count(array_filter($ui, $this->reference(...))) !== count($ui)) {
                $this->findings[] = $label.' needs existing UI source references';
            } else {
                $uiPaths[$name] = array_column($ui, 'path');
            }
            if (! $this->reference($capability->domain ?? null)) {
                $this->findings[] = $label.' needs an existing domain operation or binding reference';
            }
            $mcp = $capability->mcp ?? null;
            if (! $mcp instanceof stdClass || ($mcp->status ?? null) !== 'implemented') {
                $this->findings[] = $label.' has a missing or incomplete MCP path';

                continue;
            }
            if (! in_array($mcp->kind ?? null, ['tool', 'resource', 'protocol'], true) || ! $this->text($mcp->name ?? null) || ! $this->reference($mcp->entrypoint ?? null) || ! $this->strings($mcp->scopes ?? null)) {
                $this->findings[] = $label.' needs an MCP entrypoint, name, kind and explicit scopes';
            }
            if (($mcp->kind ?? null) === 'tool' && $this->reference($mcp->entrypoint ?? null)) {
                $this->tools[] = ['id' => $name, 'operation' => $capability->operation ?? null, 'ability' => $capability->ability ?? null, 'tool' => $mcp->entrypoint->path, 'symbol' => $mcp->entrypoint->symbol, 'routes' => $routeKeys[$label] ?? []];
            }
            $required = ['success', 'authorization', 'validation', 'privacy'];
            if (in_array($kind, ['write', 'external'], true)) {
                $required = [...$required, 'audit', 'retry', 'stale'];
            }
            if ($kind === 'external') {
                $required = [...$required, 'confirmation', 'uncertain_outcome'];
                if (! $this->text($mcp->confirmation ?? null)) {
                    $this->findings[] = $label.' needs an explicit consequential-action confirmation contract';
                }
            }
            if (($mcp->kind ?? null) === 'protocol') {
                $required = [...$required, 'handoff', 'status', 'no_bypass'];
                if (! $this->text($mcp->handoff ?? null)) {
                    $this->findings[] = $label.' needs a human handoff and authoritative readback contract';
                }
            }
            $this->tests($capability->tests ?? null, $label, $required);
            $variantIds[$name] = [];
            if (! is_array($capability->variants ?? null) || $capability->variants === []) {
                $this->findings[] = $label.' needs semantic UI/MCP variants, including a single default mode';

                continue;
            }
            foreach ($capability->variants as $index => $variant) {
                $variantLabel = $label.' variant '.($index + 1);
                if (! $variant instanceof stdClass) {
                    $this->findings[] = $variantLabel.' must be an object';

                    continue;
                }
                $identifier = $variant->id ?? null;
                if (! $this->identifier($identifier) || in_array($identifier, $variantIds[$name], true)) {
                    $this->findings[] = $variantLabel.' needs a unique stable id';

                    continue;
                }
                $variantIds[$name][] = $identifier;
                $uiContract = $this->contract($variant->ui ?? null);
                $mcpContract = $this->contract($variant->mcp ?? null);
                if (! ($variant->mcp ?? null) instanceof stdClass || ($variant->mcp->status ?? null) !== 'implemented') {
                    $this->findings[] = $variantLabel.' has a missing, partial or excluded MCP mode';
                }
                if ($uiContract === null || $mcpContract === null || $uiContract !== $mcpContract) {
                    $this->findings[] = $variantLabel.' must match normalized options, defaults and ordered effects';
                }
                $this->tests($variant->tests ?? null, $variantLabel, [...['success', 'error', 'recovery'], ...array_intersect($required, ['confirmation', 'uncertain_outcome', 'handoff', 'status', 'no_bypass'])]);
            }
        }
        $declared = $declaredModes = [];
        foreach ($inventory as $number => $entry) {
            $label = 'UI inventory entry '.($number + 1);
            if (! $entry instanceof stdClass || ! $this->sourcePath($entry->path ?? null) || ! $this->strings($entry->capabilities ?? null)) {
                $this->findings[] = $label.' needs an existing source path and capability ids';

                continue;
            }
            $path = $entry->path;
            if (isset($declared[$path])) {
                $this->findings[] = $label.' contains a duplicate path or capability id';
            }
            $declared[$path] = $entry->capabilities;
            $modes = $entry->variants ?? null;
            if (! $modes instanceof stdClass || ! $this->sameSet(array_keys(get_object_vars($modes)), $declared[$path])) {
                $this->findings[] = $label.' must enumerate variants for every UI capability';
                $modes = new stdClass;
            }
            foreach ($entry->capabilities as $name) {
                if (! in_array($name, $ids, true) || ! in_array($path, $uiPaths[$name] ?? [], true)) {
                    $this->findings[] = $label.' has an unmapped capability';
                }
                if (! $this->strings($modes->{$name} ?? null) || array_diff($modes->{$name}, $variantIds[$name] ?? []) !== []) {
                    $this->findings[] = $label.' has missing or unmapped semantic variants';
                } else {
                    $declaredModes[$name] = [...($declaredModes[$name] ?? []), ...$modes->{$name}];
                }
            }
        }
        foreach ($variantIds as $name => $variants) {
            if (! $this->sameSet($variants, $declaredModes[$name] ?? [])) {
                $this->findings[] = 'semantic variants are absent from the reviewed UI inventory';
            }
        }
        foreach ($uiPaths as $name => $paths) {
            foreach ($paths as $path) {
                if (! in_array($name, $declared[$path] ?? [], true)) {
                    $this->findings[] = 'a capability UI reference is absent from the reviewed inventory';
                    break;
                }
            }
        }
        $this->routeCoverage($routeKeys);
    }

    /** A capability's `routes` entry normalised as rule 55 matches it: a route name as written, "METHOD /uri" with the method upper-cased and one leading slash. */
    public static function routeKey(string $key): string
    {
        return preg_match('/^([A-Za-z]+)\s+(\S+)$/D', $key, $m) === 1 ? strtoupper($m[1]).' /'.trim($m[2], '/') : $key;
    }

    /** @param list<string> $required */
    private function tests(mixed $tests, string $label, array $required): void
    {
        $covered = [];
        if (! is_array($tests) || $tests === []) {
            $this->findings[] = $label.' needs parity contract test references';
        } else {
            foreach ($tests as $test) {
                if (! $test instanceof stdClass || ! $this->sourcePath($test->path ?? null, test: true) || ! $this->text($test->name ?? null) || ! $this->strings($test->covers ?? null) || array_diff($test->covers, self::CATEGORIES) !== []) {
                    $this->findings[] = $label.' has an invalid parity test reference';
                } else {
                    $covered = [...$covered, ...$test->covers];
                }
            }
        }
        $missing = array_diff($required, $covered);
        sort($missing);
        if ($missing !== []) {
            $this->findings[] = $label.' lacks contract coverage: '.implode(', ', $missing);
        }
    }

    private function reference(mixed $value): bool
    {
        return $value instanceof stdClass && $this->sourcePath($value->path ?? null) && $this->text($value->symbol ?? null);
    }

    private function sourcePath(mixed $value, bool $test = false): bool
    {
        if (! is_string($value) || ! $this->localFile($value)) {
            return false;
        }
        $parts = explode('/', $value);
        $extension = pathinfo($value, PATHINFO_EXTENSION);
        if ($parts[0] === 'vendor') {
            if ($test || count($parts) < 5 || ! in_array($parts[3], ['src', 'resources', 'routes', 'config'], true) || ! in_array($parts[1].'/'.$parts[2], $this->locked, true)) {
                return false;
            }
        } elseif (! in_array($parts[0], ['app', 'src', 'routes', 'resources', 'tests', 'config'], true)) {
            return false;
        }

        return (! $test || ($parts[0] === 'tests' && in_array($extension, ['php', 'py', 'js', 'ts'], true))) && in_array($extension, ['php', 'vue', 'ts', 'js', 'py', 'json'], true);
    }

    private function localFile(string $path): bool
    {
        if (str_contains($path, '\\') || str_contains($path, "\0")) {
            return false;
        }
        $candidate = rtrim($this->base, '/');
        foreach (explode('/', $path) as $part) {
            if ($part === '' || str_starts_with($part, '.')) {
                return false;
            }
            $candidate .= '/'.$part;
            if (is_link($candidate)) {
                return false;
            }
        }

        return is_file($candidate) && is_readable($candidate);
    }

    private function readJson(string $path): mixed
    {
        if (! $this->localFile($path)) {
            return null;
        }

        return json_decode((string) file_get_contents($this->base.'/'.$path), flags: JSON_THROW_ON_ERROR);
    }

    private function text(mixed $value): bool
    {
        return is_string($value) && trim($value) !== '';
    }

    private function identifier(mixed $value): bool
    {
        return $this->text($value) && preg_match('/^[a-z][a-z0-9_.-]*$/D', $value) === 1;
    }

    /** @phpstan-assert-if-true non-empty-list<non-empty-string> $value */
    private function strings(mixed $value): bool
    {
        return is_array($value) && array_is_list($value) && $value !== [] && count(array_filter($value, $this->text(...))) === count($value) && count(array_unique($value)) === count($value);
    }

    /** @param list<string> $left
     * @param  list<string>  $right
     */
    private function sameSet(array $left, array $right): bool
    {
        return array_diff($left, $right) === [] && array_diff($right, $left) === [];
    }

    private function contract(mixed $value): ?string
    {
        if (! $value instanceof stdClass || ! ($value->options ?? null) instanceof stdClass || ! ($value->defaults ?? null) instanceof stdClass || ! $this->strings($value->effects ?? null)) {
            return null;
        }

        // The MCP protocol's own arguments (a replay key, a confirmation token) have no UI counterpart, so they are left out of the comparison.
        $options = (object) array_diff_key((array) $value->options, array_flip(self::PROTOCOL_OPTIONS));

        return json_encode($this->canonical((object) ['options' => $options, 'defaults' => $value->defaults, 'effects' => $value->effects]), JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
    }

    private function canonical(mixed $value): mixed
    {
        if ($value instanceof stdClass) {
            $fields = get_object_vars($value);
            ksort($fields);

            return (object) array_map($this->canonical(...), $fields);
        }

        return is_array($value) ? array_map($this->canonical(...), $value) : $value;
    }
}
