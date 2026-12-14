<?php

namespace App\Models\Concerns;

/**
 * Lets a model list the records that still point to it, so it is not deleted
 * while other modules depend on it.
 *
 * The model declares deletionReferences(): relation method name => label shown to the user.
 */
trait PreventsDeletionWhenReferenced
{
    /**
     * @return array<string, string> relation method name => human readable label
     */
    abstract protected function deletionReferences(): array;

    /**
     * Labels of the relations that still have at least one record.
     *
     * @return array<int, string>
     */
    public function referencingRecordLabels(): array
    {
        $referencingLabels = [];

        foreach ($this->deletionReferences() as $relationName => $label) {
            if ($this->{$relationName}()->exists()) {
                $referencingLabels[] = $label;
            }
        }

        return $referencingLabels;
    }
}
