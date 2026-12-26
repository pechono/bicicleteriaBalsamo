<?php

namespace App\Services;

use App\Models\NroIngreso;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Aumento por permanencia: % sobre el trabajo de una bici lista que no se retira.
 * Es siempre sobre el precio original (poner 10 y después 15 da 15, no 26,5); 0 lo saca.
 * De acá salen los montos que se muestran, los que se avisan por WhatsApp y los que se cobran.
 */
class Permanencia
{
    /** Días sin cargo que se le informan al cliente. */
    public const DIAS_SIN_CARGO = 7;

    public static function precio($precio, $porcentaje): int
    {
        return (int) round((float) $precio * (1 + (float) $porcentaje / 100));
    }

    public static function porcentaje($nro): float
    {
        return (float) NroIngreso::whereKey($nro)->value('aumento_porcentaje');
    }

    /** Montos de varios ingresos: [nro => ['base', 'porcentaje', 'aumento', 'total']]. */
    public static function montos(iterable $nros, ?float $porcentaje = null): array
    {
        $filas = DB::table('egreso_bicis as e')
            ->join('ingreso_bicis as i', 'i.id', '=', 'e.ingreso_bici_id')
            ->join('nro_ingresos as n', 'n.id', '=', 'i.nro_ingreso')
            ->whereIn('i.nro_ingreso', collect($nros)->unique()->all())
            ->get(['i.nro_ingreso', 'e.cantidad', 'e.precio_final', 'e.descuento', 'n.aumento_porcentaje']);

        return $filas->groupBy('nro_ingreso')->map(function ($lineas) use ($porcentaje) {
            $pct   = $porcentaje ?? (float) $lineas->first()->aumento_porcentaje;
            $sumar = fn ($p) => (int) round($lineas->sum(fn ($l) => $l->cantidad * self::precio($l->precio_final, $p) * (1 - $l->descuento / 100)));
            $base  = $sumar(0);
            $total = $sumar($pct);

            return ['base' => $base, 'porcentaje' => $pct, 'aumento' => $total - $base, 'total' => $total];
        })->all();
    }

    public static function monto($nro): ?array
    {
        return self::montos([$nro])[$nro] ?? null;
    }

    /** Total que quedaría con otro porcentaje (vista previa). */
    public static function montoCon($nro, float $porcentaje): int
    {
        return self::montos([$nro], $porcentaje)[$nro]['total'] ?? 0;
    }

    public static function aplicar(int $nro, float $porcentaje): void
    {
        DB::transaction(function () use ($nro, $porcentaje) {
            $ingreso = NroIngreso::lockForUpdate()->findOrFail($nro);
            if ($ingreso->estado !== 'Terminado') {
                throw ValidationException::withMessages(['aumento' => 'El aumento es para bicis terminadas y sin entregar.']);
            }
            $ingreso->update([
                'aumento_porcentaje' => $porcentaje,
                'aumento_at'         => $porcentaje > 0 ? now() : null,
                'aumento_usuario_id' => $porcentaje > 0 ? auth()->id() : null,
            ]);
        });
    }

    /** Monto actual para el mensaje de WhatsApp. El aumento ya va sumado, sin nombrarlo: es información interna. */
    public static function textoWhatsApp($nro): string
    {
        $m = self::monto($nro);
        if (!$m) {
            return '';
        }
        $pesos = fn ($n) => '$' . number_format($n, 0, ',', '.');
        $sena  = min(Sena::disponible((int) $nro), $m['total']);

        $lineas = [];
        if ($sena > 0) {
            $lineas[] = "Trabajo realizado: {$pesos($m['total'])}";
            $lineas[] = "Seña: -{$pesos($sena)}";
        }
        $lineas[] = "💵 *Total a abonar: {$pesos($m['total'] - $sena)}*";

        return implode("\n", $lineas);
    }

    public static function formato($porcentaje): string
    {
        return rtrim(rtrim(number_format((float) $porcentaje, 2, ',', ''), '0'), ',');
    }
}
