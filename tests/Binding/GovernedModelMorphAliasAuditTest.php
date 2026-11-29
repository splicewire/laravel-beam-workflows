<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Splicewire\Beam\Workflows\Binding\GovernedModelMorphAliasAudit;
use Splicewire\Beam\Workflows\Type\Concerns\WorkflowManaged as WorkflowManagedTrait;
use Splicewire\Beam\Workflows\Type\Contracts\HasSchemaType;
use Splicewire\Beam\Workflows\Type\Contracts\WorkflowManaged;

class AliasAuditWorkflowModel extends Model implements WorkflowManaged
{
    use WorkflowManagedTrait;

    public function workflowType(): string
    {
        return 'alias-audit';
    }
}

class AliasAuditSchemaModel extends Model implements HasSchemaType
{
    public function xStudType(): ?string
    {
        return null;
    }
}

it('reports unaliased concrete models at CI time, without resolving a binding', function () {
    $map = Relation::morphMap();

    try {
        Relation::morphMap(['audit-workflow' => AliasAuditWorkflowModel::class], false);
        expect(GovernedModelMorphAliasAudit::missingAliases([
            Model::class, AliasAuditWorkflowModel::class, AliasAuditSchemaModel::class,
        ]))->toBe([AliasAuditSchemaModel::class]);

        Relation::morphMap(['audit-schema' => AliasAuditSchemaModel::class]);
        expect(GovernedModelMorphAliasAudit::missingAliases([
            AliasAuditWorkflowModel::class, AliasAuditSchemaModel::class,
        ]))->toBe([]);
    } finally {
        Relation::morphMap($map, false);
    }
});

it('requires aliases for governable models shipped by Beam Workflows', function () {
    $src = dirname(__DIR__, 2).'/src';
    $classes = (function () use ($src): iterable {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($src)) as $file) {
            if ($file->isFile() && $file->getExtension() === 'php') {
                $relative = substr($file->getPathname(), strlen($src) + 1, -4);
                $class = 'Splicewire\\Beam\\Workflows\\'.str_replace(DIRECTORY_SEPARATOR, '\\', $relative);
                if (class_exists($class)) {
                    yield $class;
                }
            }
        }
    })();

    expect(GovernedModelMorphAliasAudit::missingAliases($classes))->toBe([]);
});
