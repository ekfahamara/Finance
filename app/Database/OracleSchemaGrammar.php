<?php

namespace App\Database;

use Illuminate\Support\Fluent;
use Yajra\Oci8\Schema\Grammars\OracleGrammar;

/**
 * Oracle mengisi kolom CHAR dengan spasi sampai panjang penuh ('BCA       '),
 * sedangkan MySQL membuang spasi itu saat dibaca. Semua CHAR dibuat sebagai
 * VARCHAR2 supaya nilai yang dibaca aplikasi sama di kedua database.
 */
class OracleSchemaGrammar extends OracleGrammar
{
    protected function typeChar(Fluent $column): string
    {
        return "varchar2({$column->length})";
    }
}
