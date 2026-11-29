<?php

namespace Splicewire\Beam\Workflows\Binding;

use Illuminate\Database\ClassMorphViolationException;
use Illuminate\Database\Eloquent\Model;
use ReflectionClass;
use Splicewire\Beam\Workflows\Type\Contracts\HasSchemaType;
use Splicewire\Beam\Workflows\Type\Contracts\WorkflowManaged;

/** CI check to run after the host has registered its morph maps. */
final class GovernedModelMorphAliasAudit
{
    /**
     * Supply the host's discovered classes, including classes absent from its morph map.
     *
     * @param  iterable<class-string>  $classes
     * @return list<class-string<Model>>
     */
    public static function missingAliases(iterable $classes): array
    {
        $missing = [];

        foreach ($classes as $class) {
            if (! is_subclass_of($class, Model::class)
                || (! is_a($class, WorkflowManaged::class, true) && ! is_a($class, HasSchemaType::class, true))) {
                continue;
            }

            $model = new ReflectionClass($class);
            if (! $model->isInstantiable()) {
                continue;
            }

            try {
                if ($model->newInstance()->getMorphClass() !== $class) {
                    continue;
                }
            } catch (ClassMorphViolationException) {
                // Eloquent throws for a missing alias when the host enforces its morph map.
            }

            $missing[$class] = true;
        }

        return array_keys($missing);
    }
}
