<?php

namespace App\Services;

use App\Models\CuentaCorriente;
use App\Models\NroIngreso;
use App\Models\Operacion;
use App\Models\TipoVenta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Seña del taller.
 * - Se guarda como una entrega a cuenta del cliente, con su medio: entra en la caja del día en que se cobra.
 * - Al entregar la bici con una venta cobrada, la parte pagada con la seña queda con el medio interno
 *   "Seña (cobrada antes)", que no vuelve a sumar en la caja. Si la venta es a cuenta corriente,
 *   la seña se descuenta sola de la deuda, como cualquier entrega.
 */
class Sena
{
    public static function cobrar(int $nroIngreso, float $monto, int $tipoVentaId): void
    {
        $tipo = TipoVenta::find($tipoVentaId);
        if (!$tipo || in_array($tipo->clave(), ['cuentaCorriente', 'otro'], true)) {
            throw ValidationException::withMessages(['senaMedio' => 'Elegí con qué medio paga la seña.']);
        }
        if ($monto <= 0) {
            throw ValidationException::withMessages(['senaMonto' => 'Ingresá el importe de la seña.']);
        }

        DB::transaction(function () use ($nroIngreso, $monto, $tipoVentaId) {
            $nro = NroIngreso::lockForUpdate()->findOrFail($nroIngreso);
            if ($nro->sena > 0) {
                throw ValidationException::withMessages(['senaMonto' => 'Este ingreso ya tiene una seña cobrada.']);
            }
            if ($nro->estado === 'Entregado') {
                throw ValidationException::withMessages(['senaMonto' => 'La bici ya fue entregada.']);
            }
            $cc = CuentaCorriente::create([
                'cliente_id'   => self::clienteId($nroIngreso),
                'usuario_id'   => auth()->id(),
                'operacion_id' => 0, // entrega suelta, como las de Pago Cuenta Corriente
                'entrega'      => $monto,
                'tipoVenta_id' => $tipoVentaId,
                'deuda'        => 0,
                'cerrado'      => 0,
                'cierreCaja'   => 0,
            ]);
            $nro->update(['sena' => $monto, 'sena_cc_id' => $cc->id]);
        });
    }

    public static function clienteId(int $nroIngreso): int
    {
        return (int) DB::table('ingreso_bicis')->join('bicis', 'bicis.id', '=', 'ingreso_bicis.bici_id')
            ->where('ingreso_bicis.nro_ingreso', $nroIngreso)->value('bicis.cliente_id');
    }

    /** Seña todavía sin usar (la entrega sigue abierta). */
    public static function disponible(int $nroIngreso): float
    {
        $nro = NroIngreso::find($nroIngreso);
        if (!$nro || $nro->sena <= 0 || !$nro->sena_cc_id) {
            return 0.0;
        }
        $cc = CuentaCorriente::find($nro->sena_cc_id);
        return $cc && !$cc->cerrado ? (float) $cc->entrega : 0.0;
    }

    /** Llamar dentro de la transacción de la entrega, con la operación ya registrada. */
    public static function aplicar(int $nroIngreso, Operacion $op): float
    {
        $nro = NroIngreso::find($nroIngreso);
        $sena = self::disponible($nroIngreso);
        if ($sena <= 0 || TipoVenta::esCuentaCorriente($op->tipoVenta_id)) {
            return 0.0; // en cuenta corriente la seña sigue abierta y se descuenta de la deuda
        }
        $total = (float) $op->venta;
        $usada = min($sena, $total);

        // Repartir los pagos: lo primero que se cubre con la seña es el primer medio.
        $partes = collect($op->load('pagos')->desglosePagos())
            ->map(fn ($p) => ['tipoVenta_id' => $p['tipo']?->id ?? $op->tipoVenta_id, 'monto' => (float) $p['monto']])->all();
        $resto = $usada;
        foreach ($partes as &$p) {
            $quita = min($p['monto'], $resto);
            $p['monto'] -= $quita;
            $resto -= $quita;
        }
        unset($p);
        $partes = array_values(array_filter($partes, fn ($p) => $p['monto'] > 0));
        $partes[] = ['tipoVenta_id' => TipoVenta::sena()->id, 'monto' => $usada];
        $op->pagos()->delete();
        $op->pagos()->createMany($partes);

        $cc = CuentaCorriente::find($nro->sena_cc_id);
        $cc->update(['cerrado' => 1]); // la seña ya se usó
        if ($sena > $usada) {
            // Sobró seña: queda a favor del cliente. Ya entró a la caja el día que se cobró.
            CuentaCorriente::create([
                'cliente_id' => $cc->cliente_id, 'usuario_id' => auth()->id(), 'operacion_id' => $op->id,
                'entrega' => $sena - $usada, 'tipoVenta_id' => $cc->tipoVenta_id, 'deuda' => 0, 'cerrado' => 0, 'cierreCaja' => 1,
            ]);
        }
        return $usada;
    }
}
