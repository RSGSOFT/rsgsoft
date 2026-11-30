<?php

namespace App\Actions\Admin\Catalog\Concerns;

use App\Support\Translations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

trait FillsCatalogRecord
{
    /**
     * Fill only fillable attributes; translatable fields replace all their locales.
     *
     * @param  array<string, mixed>  $data
     */
    protected function fillRecord(Model $record, array $data): Model
    {
        $translatable = method_exists($record, 'getTranslatableAttributes') ? $record->getTranslatableAttributes() : [];

        foreach ($translatable as $key) {
            if (! array_key_exists($key, $data)) {
                continue;
            }

            $values = Arr::pull($data, $key);

            if ($record->isFillable($key) && is_array($values)) {
                Translations::apply($record, $key, $values);
            }
        }

        $record->fill(Arr::only($data, $record->getFillable()));

        return $record;
    }
}
