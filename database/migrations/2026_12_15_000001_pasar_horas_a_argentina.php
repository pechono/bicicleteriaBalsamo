<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Hasta ahora la app corría en UTC y guardaba las horas 3 horas adelantadas
 * (una venta de las 22:00 quedaba a las 01:00 del día siguiente). Desde esta
 * versión corre en hora argentina, así que se corrigen las horas ya guardadas
 * para que lo viejo y lo nuevo coincidan. Argentina no tiene horario de verano.
 *
 * ANTES DE CORRER EN PRODUCCIÓN: hacer backup de la base.
 */
return new class extends Migration
{
    private const DESPLAZAMIENTO = 3; // horas

    public function up(): void
    {
        $this->desplazar('-');
    }

    public function down(): void
    {
        $this->desplazar('+');
    }

    private function desplazar(string $signo): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        $columnas = DB::table('information_schema.columns')
            ->where('table_schema', DB::getDatabaseName())
            ->whereIn('data_type', ['timestamp', 'datetime'])
            ->whereNotIn('table_name', ['migrations', 'sessions', 'cache', 'jobs', 'failed_jobs'])
            ->get(['table_name', 'column_name'])
            ->groupBy('table_name');

        foreach ($columnas as $tabla => $cols) {
            // Todas las columnas de la tabla en un solo UPDATE: así MySQL no pisa
            // ninguna con ON UPDATE CURRENT_TIMESTAMP.
            $sets = $cols->map(function ($c) use ($signo) {
                $col = '`' . $c->column_name . '`';
                return "$col = IF($col > '1970-01-02', $col $signo INTERVAL " . self::DESPLAZAMIENTO . " HOUR, $col)";
            })->implode(', ');

            DB::statement("UPDATE `$tabla` SET $sets");
        }
    }
};
