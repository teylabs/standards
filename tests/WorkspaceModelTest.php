<?php

declare(strict_types=1);

use Tey\Standards\Conformance;
use Tey\Standards\Enforcement\Gate;

/** Rule `tenant.workspace-model` on a scratch tey/kit app: `comments`, `notes` and a module's `replies` have a workspace_id, `countries` none. */
function workspaceModelFindings(array $files, string $package = 'tey/kit'): array
{
    $base = tenantApp($files);
    file_put_contents($base.'/composer.json', json_encode(['require' => [$package => '*']]));
    mkdir($base.'/database/migrations', 0777, true);
    foreach (['comments' => "\$table->foreignId('workspace_id')->constrained();", 'notes' => "\$table->foreignId('workspace_id');", 'countries' => "\$table->string('code');"] as $table => $column) {
        file_put_contents($base."/database/migrations/2026_01_01_000000_create_{$table}_table.php", "<?php\n\nuse Illuminate\\Support\\Facades\\Schema;\n\nreturn new class {\n    public function up(): void\n    {\n        Schema::create('{$table}', function (\$table) {\n            \$table->id();\n            {$column}\n        });\n    }\n};\n");
    }
    // A module's own migration (under a source root), as in app/Modules/<Module>/Database/Migrations.
    mkdir($base.'/src/Modules/Talk/Database/Migrations', 0777, true);
    file_put_contents($base.'/src/Modules/Talk/Database/Migrations/2026_01_01_000000_create_replies_table.php', "<?php\n\nuse Illuminate\\Support\\Facades\\Schema;\n\nreturn new class {\n    public function up(): void\n    {\n        Schema::create('replies', function (\$table) {\n            \$table->id();\n            \$table->foreignId('workspace_id');\n        });\n    }\n};\n");

    return array_map(fn (array $v): string => $v['target'].':'.$v['line'].' '.$v['check'], (new Conformance(tenantConfiguration($base)))->violations('tenant.workspace-model'));
}

test('tenant.workspace-model flags a model on a workspace-keyed table without BelongsToWorkspace, and passes a scoped one', function () {
    $findings = workspaceModelFindings([
        'Comment.php' => "use Illuminate\\Database\\Eloquent\\Model;\nuse Illuminate\\Database\\Eloquent\\SoftDeletes;\n\nfinal class Comment extends Model\n{\n    use SoftDeletes;\n}\n",
        'Note.php' => "use Illuminate\\Database\\Eloquent\\Model;\nuse Tey\\Kit\\Features\\Workspaces\\Concerns\\BelongsToWorkspace;\nuse Tey\\Kit\\Features\\Workspaces\\Concerns\\GuardsStaleWrites;\n\nfinal class Note extends Model\n{\n    use BelongsToWorkspace, GuardsStaleWrites;\n}\n",
        'Reply.php' => "use Illuminate\\Database\\Eloquent\\Model;\n\nfinal class Reply extends Model {}\n",
        'Country.php' => "use Illuminate\\Database\\Eloquent\\Model;\n\nfinal class Country extends Model {}\n",
        'CommentNote.php' => "use Illuminate\\Database\\Eloquent\\Relations\\Pivot;\n\nfinal class CommentNote extends Pivot\n{\n    protected \$table = 'comments';\n}\n",
    ]);

    expect($findings)->toBe([
        'src/Comment.php:8 FixtureScratch\\Comment has a workspace key (comments) but no BelongsToWorkspace',
        'src/Reply.php:7 FixtureScratch\\Reply has a workspace key (replies) but no BelongsToWorkspace',
    ])
        ->and(Gate::ADVISORY)->toContain('tenant.workspace-model');
});

test('tenant.workspace-model is quiet in an app without tey/kit', function () {
    expect(workspaceModelFindings(['Comment.php' => "use Illuminate\\Database\\Eloquent\\Model;\n\nfinal class Comment extends Model {}\n"], 'spatie/laravel-multitenancy'))->toBe([]);
});
