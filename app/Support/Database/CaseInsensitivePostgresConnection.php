<?php

namespace App\Support\Database;

use Illuminate\Database\PostgresConnection;

class CaseInsensitivePostgresConnection extends PostgresConnection
{
    protected function getDefaultQueryGrammar(): CaseInsensitivePostgresGrammar
    {
        return new CaseInsensitivePostgresGrammar($this);
    }
}
