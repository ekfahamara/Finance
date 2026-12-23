<?php

namespace App\Database;

use Yajra\Oci8\Query\Grammars\OracleGrammar;

/**
 * Di Oracle PTDI tabel aplikasi ada di skema DBADMSI (CURRENT_SCHEMA sesi),
 * tetapi beberapa view (VEMPSALPAY dkk.) dibuat di skema akun aplikasi
 * (DBFISP0). Objek yang terdaftar di `object_schemas` diberi nama skemanya
 * di sini, sehingga model dan repository tetap memakai nama polos.
 */
class OracleQueryGrammar extends OracleGrammar
{
    public function wrapTable($table, $prefix = null): string
    {
        if (! $this->isExpression($table)) {
            $schema = $this->connection->getConfig('object_schemas')[strtolower(trim($table))] ?? null;

            if ($schema) {
                return $this->wrap($schema).'.'.parent::wrapTable($table, $prefix);
            }
        }

        return parent::wrapTable($table, $prefix);
    }
}
