<?php

namespace App\Support\Database;

use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Grammars\PostgresGrammar;

/**
 * PostgreSQL grammar that makes `like` comparisons case-insensitive.
 *
 * MySQL and SQLite match `like` case-insensitively; PostgreSQL does not.
 * Rewriting the operator to `ilike` keeps search behaviour identical on every driver.
 */
class CaseInsensitivePostgresGrammar extends PostgresGrammar
{
    /**
     * @param  array<string, mixed>  $where
     */
    protected function whereBasic(Builder $query, $where): string
    {
        if (strtolower((string) $where['operator']) === 'like') {
            $where['operator'] = 'ilike';
        } elseif (strtolower((string) $where['operator']) === 'not like') {
            $where['operator'] = 'not ilike';
        }

        return parent::whereBasic($query, $where);
    }
}
