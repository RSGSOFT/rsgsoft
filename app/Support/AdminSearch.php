<?php

namespace App\Support;

use App\Enums\Locale;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Case-insensitive "contains" search for admin lists, including JSON translation columns.
 */
class AdminSearch
{
    /**
     * "!" is the LIKE escape character: unlike a backslash it means the same in MySQL and SQLite.
     *
     * @param  Builder<Model>  $query
     * @param  list<string>  $plainColumns  regular string columns, e.g. slug
     * @param  list<string>  $translatableColumns  JSON columns searched in every locale
     */
    public static function apply(Builder $query, string $term, array $plainColumns = [], array $translatableColumns = []): void
    {
        $term = trim($term);

        if ($term === '') {
            return;
        }

        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term);
        $lowerPattern = '%'.mb_strtolower($escaped).'%';
        $exactPattern = '%'.$escaped.'%';
        $grammar = $query->getQuery()->getGrammar();

        $columns = $plainColumns;

        foreach ($translatableColumns as $column) {
            foreach (Locale::values() as $locale) {
                $columns[] = $column.'->'.$locale;
            }
        }

        $query->where(function (Builder $inner) use ($columns, $grammar, $lowerPattern, $exactPattern): void {
            foreach ($columns as $column) {
                $wrapped = $grammar->wrap($column);

                // lower() folds Unicode in MySQL but only ASCII in SQLite, so also match the term as typed.
                $inner->orWhereRaw('lower('.$wrapped.") like ? escape '!'", [$lowerPattern])
                    ->orWhereRaw($wrapped." like ? escape '!'", [$exactPattern]);
            }
        });
    }
}
