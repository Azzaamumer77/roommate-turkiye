<?php

namespace App\Domains\Reference;

use App\Domains\Reference\Models\ReferenceModel;
use Collator;
use Illuminate\Database\Eloquent\Builder;

/** Turns reference rows into select options, sorted for the reader's language. */
final class Options
{
    /**
     * @param  Builder<covariant ReferenceModel>  $query
     * @return list<array{id: int, name: string}>
     */
    public function of(Builder $query, bool $alphabetical = true): array
    {
        $options = $query->get()
            ->map(fn (ReferenceModel $row) => ['id' => $row->id, 'name' => $row->label()])
            ->all();

        if ($alphabetical) {
            $collator = new Collator(app()->getLocale());
            usort($options, fn (array $a, array $b) => (int) $collator->compare($a['name'], $b['name']));
        }

        return array_values($options);
    }
}
