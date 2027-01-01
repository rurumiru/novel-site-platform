<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

final class BookSearch
{
    /** SQLite and PostgreSQL in the C locale only fold ASCII by default. */
    public static function matches(Builder $query, string $search, array $columns): Builder
    {
        $connection = $query->getConnection();
        $driver = $connection->getDriverName();
        if ($driver === 'sqlite') {
            $pdo = $connection->getReadPdo();
            $register = method_exists($pdo, 'createFunction') ? 'createFunction' : 'sqliteCreateFunction';
            $pdo->$register('reader_lower', static fn ($value) => mb_strtolower($value ?? ''), 1);
        }

        $pattern = '%'.strtr(mb_strtolower($search), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';

        return $query->where(function ($q) use ($columns, $driver, $pattern, $connection) {
            foreach ($columns as $column) {
                $field = $connection->getQueryGrammar()->wrap($column);
                $folded = match ($driver) {
                    'pgsql' => "LOWER(translate($field, 'АБВГДЕЁЖЗИЙКЛМНОПРСТУФХЦЧШЩЪЫЬЭЮЯ', 'абвгдеёжзийклмнопрстуфхцчшщъыьэюя'))",
                    'sqlite' => "reader_lower($field)",
                    default => "LOWER($field)",
                };
                $q->orWhereRaw("$folded LIKE ? ESCAPE '!'", [$pattern]);
            }
        });
    }
}
