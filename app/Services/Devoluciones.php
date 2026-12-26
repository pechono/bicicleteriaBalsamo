<?php

namespace App\Services;

use App\Models\CajaMovimiento;
use App\Models\Devolucion;
use App\Models\Operacion;
use App\Models\Stock;
use App\Models\TipoVenta;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Devolver artículos de una venta (todo = anular).
 * - El stock vuelve.
 * - El renglón baja su cantidad, así listados, estadísticas y saldos quedan bien sin tocar nada más.
 * - Si la venta estaba cobrada, el dinero devuelto sale de la caja de hoy de quien devuelve
 *   (movimiento "devolución"), en el medio elegido.
 * - Si era cuenta corriente sin cobrar, solo baja la deuda.
 */
class Devoluciones
{
    public const MEDIOS = ['efectivo', 'transferencia', 'debito', 'tarjeta'];

    /** Importe cobrado por unidad de un renglón (0 si es cuenta corriente pendiente). */
    public static function precioUnitario(Operacion $op, Venta $v): float
    {
        if ((float) $op->venta == 0.0 && (float) $v->precioF == 0.0) {
            return 0.0;
        }
        return (float) $v->precioF * (1 - ((float) ($v->descuento ?? 0)) / 100);
    }

    /** Medio con que se cobró (el primero, si fueron dos), para proponerlo al devolver. */
    public static function medioSugerido(Operacion $op): string
    {
        $clave = collect($op->desglosePagos())->map(fn ($p) => $p['tipo']?->clave())->first(fn ($c) => in_array($c, self::MEDIOS, true));
        return $clave ?: 'efectivo';
    }

    /**
     * @param array<int,float|int> $cantidades [venta_id => cantidad a devolver]
     * @return float dinero devuelto
     */
    public static function devolver(int $operacionId, array $cantidades, string $motivo, string $medio = 'efectivo'): float
    {
        $cantidades = array_filter(array_map('floatval', $cantidades), fn ($c) => $c > 0);
        if (!$cantidades) {
            throw ValidationException::withMessages(['devolucion' => 'Elegí qué y cuánto devolver.']);
        }
        if (mb_strlen(trim($motivo)) < 3) {
            throw ValidationException::withMessages(['motivoDevolucion' => 'Poné el motivo de la devolución.']);
        }
        if (!in_array($medio, self::MEDIOS, true)) {
            throw ValidationException::withMessages(['medioDevolucion' => 'Elegí con qué medio se devuelve el dinero.']);
        }

        return DB::transaction(function () use ($operacionId, $cantidades, $motivo, $medio) {
            $op = Operacion::with(['tipoVenta', 'pagos.tipoVenta'])->lockForUpdate()->findOrFail($operacionId);
            if ($op->anulada) {
                throw ValidationException::withMessages(['devolucion' => 'Esta venta ya está anulada.']);
            }
            $lineas = Venta::where('operacion', $op->id)->whereIn('id', array_keys($cantidades))->lockForUpdate()->get()->keyBy('id');

            $total = 0.0;
            foreach ($cantidades as $ventaId => $cant) {
                $v = $lineas[$ventaId] ?? null;
                if (!$v) {
                    throw ValidationException::withMessages(['devolucion' => 'Ese artículo no es de esta venta.']);
                }
                if ($cant > (float) $v->cantidad) {
                    throw ValidationException::withMessages(['devolucion' => "No se pueden devolver más de {$v->cantidad} unidades."]);
                }
                $importe = round(self::precioUnitario($op, $v) * $cant, 2);
                $total += $importe;

                $v->update(['cantidad' => (float) $v->cantidad - $cant]);
                Stock::where('articulo_id', $v->articulo_id)->increment('stock', $cant);
                Devolucion::create([
                    'operacion_id' => $op->id,
                    'venta_id'     => $v->id,
                    'articulo_id'  => $v->articulo_id,
                    'cantidad'     => $cant,
                    'importe'      => $importe,
                    'medio'        => $importe > 0 ? $medio : null,
                    'usuario_id'   => auth()->id(),
                    'motivo'       => trim($motivo),
                ]);
            }

            if ($total > 0) {
                CajaMovimiento::create([
                    'usuario_id'   => auth()->id(),
                    'tipo'         => 'devolucion',
                    'medio'        => $medio,
                    'monto'        => $total,
                    'detalle'      => "Venta N° {$op->id}: " . trim($motivo),
                    'operacion_id' => $op->id,
                ]);
            }

            if ((float) Venta::where('operacion', $op->id)->sum('cantidad') <= 0) {
                $op->update(['anulada' => 1]);
            }

            return $total;
        });
    }

    /** Anular = devolver todo lo que queda. */
    public static function anular(int $operacionId, string $motivo, string $medio = 'efectivo'): float
    {
        $todo = Venta::where('operacion', $operacionId)->where('cantidad', '>', 0)->pluck('cantidad', 'id')->all();
        if (!$todo) {
            throw ValidationException::withMessages(['devolucion' => 'No queda nada para devolver en esta venta.']);
        }
        return self::devolver($operacionId, $todo, $motivo, $medio);
    }
}
