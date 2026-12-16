<?php

namespace App\Livewire\Traits;

use App\Models\CuentaCorriente;
use App\Models\Operacion;
use App\Models\TipoVenta;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;

/**
 * Cobro de operaciones en cuenta corriente. Una operación está pendiente mientras
 * su venta está en 0; se cobra al precio ACTUAL del artículo, con su descuento.
 * Las entregas previas del cliente (cerrado = 0) se descuentan del cobro.
 */
trait CobraCuentaCorriente
{
    public $IdCliente;
    public $boton = false;
    public $verOperacion = false;
    public $confirmar = false;
    /** Ids de las operaciones elegidas para cobrar. */
    public $seleccion = [];
    /** Medio con que paga lo que falta al cancelar la deuda. */
    public $tipoCobro = '';

    /** Renglones pendientes del cliente, a precio actual. */
    protected function pendientes()
    {
        return Operacion::join('ventas', 'ventas.operacion', '=', 'operacions.id')
            ->join('users', 'users.id', '=', 'operacions.usuario_id')
            ->join('clientes', 'clientes.id', '=', 'operacions.cliente_id')
            ->join('articulos', 'articulos.id', '=', 'ventas.articulo_id')
            ->join('unidads', 'unidads.id', '=', 'articulos.unidad_id')
            ->where('operacions.cliente_id', $this->IdCliente)
            ->where('operacions.venta', 0)
            ->where('ventas.precioF', 0)
            ->select('operacions.id', 'operacions.venta', 'operacions.created_at', 'ventas.id as venta_id',
                'ventas.articulo_id', 'ventas.cantidad', 'ventas.descuento', 'clientes.apellido', 'clientes.nombre',
                'users.name', 'articulos.articulo', 'articulos.precioI',
                DB::raw('COALESCE(ventas.precio_pactado, articulos.precioF) as precioF'), 'articulos.presentacion',
                'articulos.unidadVenta', 'unidads.unidad')
            ->orderByDesc('operacions.id')
            ->get();
    }

    public static function subtotal($linea): float
    {
        return $linea->cantidad * $linea->precioF * (1 - ($linea->descuento ?? 0) / 100);
    }

    protected function importe($lineas): int
    {
        return (int) round($lineas->sum(fn ($l) => self::subtotal($l)));
    }

    protected function entregasAbiertas()
    {
        return CuentaCorriente::where('cliente_id', $this->IdCliente)->where('cerrado', 0);
    }

    /** Datos del cobro para la vista. */
    protected function datosCobro(): array
    {
        $operacions = $this->verOperacion ? $this->pendientes() : collect();
        $total      = $this->importe($operacions->whereIn('id', $this->seleccion));
        $entregado  = $this->verOperacion ? (int) $this->entregasAbiertas()->sum('entrega') : 0;

        return [
            'operacions' => $operacions,
            'total'      => $total,
            'entregado'  => $entregado,
            'aCobrar'    => max(0, $total - $entregado),
        ];
    }

    protected function abrirCobro($clienteId): void
    {
        $this->IdCliente    = $clienteId;
        $this->seleccion    = [];
        $this->boton        = false;
        $this->verOperacion = true;
    }

    public function mostrar()
    {
        $this->boton = true;
    }

    public function estaDentro($op)
    {
        return in_array((int) $op, $this->seleccion);
    }

    public function PonerPrecio($operacion)
    {
        $this->resetErrorBag('seleccion');
        $this->seleccion = array_values(array_unique([...$this->seleccion, (int) $operacion]));
    }

    public function eliminar($operacion)
    {
        $this->seleccion = array_values(array_diff($this->seleccion, [(int) $operacion]));
    }

    public function confirmarCuenta()
    {
        if (!$this->seleccion) {
            $this->addError('seleccion', 'Tocá "Colocar Precio" y elegí qué operaciones se pagan.');
            return;
        }
        $this->confirmar = true;
    }

    public function ConfirmarPago()
    {
        $this->resetErrorBag('tipoCobro');
        // Si entra plata nueva, hay que saber por qué medio (para el cierre de caja).
        $falta = $this->importe($this->pendientes()->whereIn('id', $this->seleccion))
            - (int) $this->entregasAbiertas()->sum('entrega');
        if ($falta > 0 && (!TipoVenta::find($this->tipoCobro) || TipoVenta::esCuentaCorriente($this->tipoCobro))) {
            $this->addError('tipoCobro', 'Elegí con qué medio paga.');
            return;
        }

        DB::transaction(function () {
            // Bloquea las operaciones: dos cajas no pueden cobrar la misma deuda.
            Operacion::whereIn('id', $this->seleccion)->lockForUpdate()->get();
            $lineas = $this->pendientes()->whereIn('id', $this->seleccion);
            if ($lineas->isEmpty()) {
                return;
            }

            // Lo entregado antes ya entró en la caja del día en que se recibió.
            $credito = (int) $this->entregasAbiertas()->lockForUpdate()->get()->sum('entrega');
            $this->entregasAbiertas()->update(['cerrado' => 1]);

            foreach ($lineas->groupBy('id') as $opId => $renglones) {
                $importe  = $this->importe($renglones);
                $cubierto = min($credito, $importe);
                $credito -= $cubierto;

                foreach ($renglones as $r) {
                    Venta::whereKey($r->venta_id)->update(['precioI' => $r->precioI, 'precioF' => $r->precioF]);
                }
                Operacion::whereKey($opId)->update(['venta' => $importe]);

                CuentaCorriente::create([
                    'cliente_id'   => $this->IdCliente,
                    'usuario_id'   => auth()->id(),
                    'operacion_id' => $opId,
                    'entrega'      => $importe - $cubierto, // solo el dinero que entra ahora
                    'tipoVenta_id' => $importe > $cubierto ? (int) $this->tipoCobro : null,
                    'deuda'        => $importe,
                    'cerrado'      => 1,
                ]);
            }

            // Si había entregado de más, el saldo a favor queda abierto y no vuelve a sumar en la caja.
            if ($credito > 0) {
                CuentaCorriente::create([
                    'cliente_id'   => $this->IdCliente,
                    'usuario_id'   => auth()->id(),
                    'operacion_id' => -1, // -1 = saldo a favor que quedó de un pago anterior
                    'entrega'      => $credito,
                    'deuda'        => 0,
                    'cerrado'      => 0,
                    'cierreCaja'   => 1,
                ]);
            }
        });

        $this->cancelar();
    }

    public function cancelar()
    {
        $this->seleccion    = [];
        $this->boton        = false;
        $this->verOperacion = false;
        $this->confirmar    = false;
        $this->tipoCobro    = '';
    }
}
