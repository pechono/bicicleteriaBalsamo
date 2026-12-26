<?php

namespace App\Services;

use App\Models\CuentaCorriente;
use App\Models\Operacion;
use App\Models\Stock;
use App\Models\TipoVenta;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Único lugar donde la web registra una venta: operación, renglones, stock y
 * medios de pago van en una misma transacción (o se guarda todo, o nada).
 */
class RegistroVenta
{
    /** Total de los renglones, en pesos enteros. */
    public static function total(iterable $items): int
    {
        $total = 0;
        foreach ($items as $i) {
            $total += $i->cantidad * $i->precioF * (1 - ($i->descuento ?? 0) / 100);
        }

        return (int) round($total);
    }

    /**
     * @param iterable $items  renglones con articulo_id, articulo, cantidad, precioI, precioF, descuento
     * @param array|null $segundo  ['tipo_id' => int, 'monto' => int] si se paga con dos medios;
     *                             en cuenta corriente es la entrega que deja el cliente
     * @param callable|null $descuentaStock  fn($item): bool — por defecto descuenta todos
     */
    public static function registrar(
        int $clienteId,
        int $tipoId,
        iterable $items,
        ?array $segundo = null,
        string $detalles = '-',
        ?callable $descuentaStock = null
    ): Operacion {
        $items = collect($items);
        if ($items->isEmpty()) {
            self::error('carrito', 'No hay artículos cargados.');
        }
        foreach ($items as $i) {
            if ($i->cantidad <= 0 || ($i->descuento ?? 0) < 0 || ($i->descuento ?? 0) > 100) {
                self::error('carrito', "Revisá la cantidad y el descuento de «{$i->articulo}».");
            }
        }

        $total    = self::total($items);
        $esCtaCte = TipoVenta::esCuentaCorriente($tipoId);
        self::validarSegundoPago($tipoId, $total, $segundo);
        if ($esCtaCte && ($msg = SaldoCuentaCorriente::excedeLimite($clienteId, $total - ($segundo['monto'] ?? 0)))) {
            self::error('carrito', $msg);
        }

        return DB::transaction(function () use ($clienteId, $tipoId, $items, $segundo, $detalles, $descuentaStock, $total, $esCtaCte) {
            // Cuenta corriente: operación y precios en 0 hasta que se cobra (se cobra a precio actual).
            $operacion = Operacion::create([
                'usuario_id'   => auth()->id(),
                'tipoVenta_id' => $tipoId,
                'cliente_id'   => $clienteId,
                'detalles'     => $detalles,
                'venta'        => $esCtaCte ? 0 : $total,
            ]);

            foreach ($items as $i) {
                Venta::create([
                    'articulo_id' => $i->articulo_id,
                    'cantidad'    => $i->cantidad,
                    'precioI'     => $esCtaCte ? 0 : $i->precioI,
                    'precioF'     => $esCtaCte ? 0 : $i->precioF,
                    // Cuenta corriente: la Mano de Obra (art. 1) conserva el precio acordado; el resto va a precio del día.
                    'precio_pactado' => $esCtaCte ? self::precioPactado($i) : null,
                    'descuento'   => $i->descuento ?? 0,
                    'operacion'   => $operacion->id,
                ]);

                if ($descuentaStock && !$descuentaStock($i)) {
                    continue;
                }
                // La condición va en el mismo UPDATE: dos cajas a la vez no pueden vender la misma unidad.
                $ok = Stock::where('articulo_id', $i->articulo_id)
                    ->where('stock', '>=', $i->cantidad)
                    ->decrement('stock', $i->cantidad);
                if (!$ok) {
                    self::error('carrito', "No alcanza el stock de «{$i->articulo}».");
                }
            }

            if ($segundo && $esCtaCte) {
                // Entrega al momento de la venta: queda abierta y se descuenta cuando se cobra la deuda.
                CuentaCorriente::create([
                    'cliente_id'   => $clienteId,
                    'usuario_id'   => auth()->id(),
                    'operacion_id' => $operacion->id,
                    'entrega'      => $segundo['monto'],
                    'tipoVenta_id' => $segundo['tipo_id'],
                    'deuda'        => 0,
                    'cerrado'      => 0,
                ]);
            } elseif ($segundo) {
                $operacion->pagos()->createMany([
                    ['tipoVenta_id' => $tipoId,             'monto' => $total - $segundo['monto']],
                    ['tipoVenta_id' => $segundo['tipo_id'], 'monto' => $segundo['monto']],
                ]);
            }

            return $operacion;
        });
    }

    /** Precio puesto a mano para el artículo 1 "Mano de Obra", o el del taller con aumento por permanencia; null para el resto. */
    private static function precioPactado($i): ?int
    {
        $manual = $i->precioPactado ?? null;

        return $manual !== null && (!empty($i->conservarPrecio) || \App\Models\Articulo::esManoDeObra($i->articulo_id ?? $i->id ?? 0)) ? (int) $manual : null;
    }

    public static function validarSegundoPago(int $tipoId, int $total, ?array $segundo): void
    {
        if (!$segundo) {
            return;
        }
        if (!TipoVenta::find($segundo['tipo_id'])) {
            self::error('tipo_id2', 'Elegí el segundo medio de pago.');
        }
        if ((int) $segundo['tipo_id'] === $tipoId) {
            self::error('tipo_id2', 'El segundo medio de pago tiene que ser distinto del primero.');
        }
        // Cuenta corriente sí puede ir primero: el segundo medio es la entrega de ese momento.
        if (TipoVenta::esCuentaCorriente($segundo['tipo_id'])) {
            self::error('tipo_id2', 'El segundo medio no puede ser cuenta corriente.');
        }
        if ($segundo['monto'] <= 0 || $segundo['monto'] >= $total) {
            self::error('monto2', 'El importe tiene que ser mayor a 0 y menor al total.');
        }
    }

    private static function error(string $campo, string $mensaje): never
    {
        throw ValidationException::withMessages([$campo => $mensaje]);
    }
}
