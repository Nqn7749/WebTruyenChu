<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Small helpers shared by the search / filter / sort forms of the admin and writer lists.
 * Every value comes from the query string, so each helper only accepts a plain string and
 * falls back to "no filter" for anything else (arrays like ?q[]=x never reach the database).
 */
final class ListQuery
{
    public const MAX_TERM_LENGTH = 100;

    /** The search text, trimmed and shortened; empty when absent or not a string. */
    public static function term(Request $request, string $key = 'q'): string
    {
        $value = $request->query($key);

        return is_string($value) ? trim(mb_substr($value, 0, self::MAX_TERM_LENGTH)) : '';
    }

    /**
     * One value out of an allowed list (a select filter), or $default when the request holds
     * anything else. $allowed may be a list of values or a value => label map.
     *
     * @param  array<int|string, mixed>  $allowed
     */
    public static function choice(Request $request, string $key, array $allowed, string $default = ''): string
    {
        $value = $request->query($key);
        $values = array_map('strval', array_is_list($allowed) ? $allowed : array_keys($allowed));

        return is_string($value) && in_array($value, $values, true) ? $value : $default;
    }

    /**
     * Case-insensitive "contains" on any of the columns. The columns are written by the code that
     * calls this (never taken from the request); "%" and "_" in the term are searched literally.
     *
     * @param  array<int, string>  $columns
     */
    public static function whereContains(Builder $query, array $columns, string $term): void
    {
        if ($term === '' || $columns === []) {
            return;
        }

        $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';

        $query->where(function ($group) use ($columns, $like) {
            foreach ($columns as $column) {
                $group->orWhereRaw("{$column} like ? escape '!'", [$like]);
            }
        });
    }

    /**
     * Order by one of the named sorts ($sorts: key => [column, direction]); id breaks ties so
     * pages do not shuffle. An unknown key uses $default.
     *
     * @param  array<string, array{0: string, 1: string}>  $sorts
     */
    public static function applySort(Builder $query, array $sorts, string $key, string $default): void
    {
        [$column, $direction] = $sorts[$key] ?? $sorts[$default];

        $query->orderBy($column, $direction === 'asc' ? 'asc' : 'desc');

        if ($column !== 'id') {
            $query->orderBy('id', 'desc');
        }
    }
}
