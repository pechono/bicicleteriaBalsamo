<?php

namespace App\Http\Controllers\Api\Mobile;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\CuentaCorriente;
use App\Services\SaldoCuentaCorriente;
use App\Models\Operacion;
use Illuminate\Http\Request;

class ClienteMobileController extends Controller
{
    /**
     * GET /api/mobile/clientes?q=texto
     * Busca clientes minoristas por nombre, apellido o DNI.
     */
    public function buscar(Request $request)
    {
        $q = trim($request->input('q', ''));

        $clientes = Cliente::where('activo', 1)
            ->where(function ($query) use ($q) {
                foreach (array_filter(explode(' ', $q)) as $palabra) {
                    $query->where(fn($sub) =>
                        $sub->where('nombre',   'like', "%{$palabra}%")
                            ->orWhere('apellido', 'like', "%{$palabra}%")
                            ->orWhere('dni',      'like', "%{$palabra}%")
                    );
                }
            })
            ->select('id', 'nombre', 'apellido', 'dni', 'telefono')
            ->orderBy('apellido')
            ->limit(20)
            ->get();

        // Adjuntar saldo de cuenta corriente a cada cliente
        $ids = $clientes->pluck('id');
        // Lo que debe a precio de hoy menos lo entregado (mismo cálculo que la web).
        $saldos = SaldoCuentaCorriente::saldos($ids);

        return response()->json(
            $clientes->map(fn($c) => array_merge($c->toArray(), [
                'saldo' => (int) round((float) ($saldos[$c->id] ?? 0)),
            ]))
        );
    }

    /**
     * GET /api/mobile/clientes/{id}/cuenta
     * Movimientos y saldo de cuenta corriente de un cliente.
     */
    public function cuenta(Request $request, $id)
    {
        $cliente = Cliente::findOrFail($id);

        // Compras sin pagar (a precio de hoy) y entregas abiertas, de la más nueva a la más vieja.
        $compras = SaldoCuentaCorriente::compras($id)->map(fn ($c) => [
            'id'           => null,
            'operacion_id' => $c['operacion_id'],
            'entrega'      => 0,
            'deuda'        => $c['importe'],
            'fecha'        => $c['created_at']?->format('d/m/Y H:i'),
            'tipo'         => 'deuda',
            'orden'        => $c['created_at'],
        ]);
        $entregas = CuentaCorriente::where('cliente_id', $id)
            ->where('cerrado', 0)
            ->select('id', 'operacion_id', 'entrega', 'created_at')
            ->get()
            ->map(fn($m) => [
                'id'          => $m->id,
                'operacion_id'=> $m->operacion_id,
                'entrega'     => (int) $m->entrega,
                'deuda'       => 0,
                'fecha'       => $m->created_at?->format('d/m/Y H:i'),
                'tipo'        => 'pago',
                'orden'       => $m->created_at,
            ]);
        $movimientos = $compras->concat($entregas)->sortByDesc('orden')->take(50)
            ->map(fn ($m) => collect($m)->except('orden')->all())->values();

        $saldo = SaldoCuentaCorriente::saldo($id);

        return response()->json([
            'cliente'      => [
                'id'       => $cliente->id,
                'nombre'   => $cliente->nombre,
                'apellido' => $cliente->apellido,
                'dni'      => $cliente->dni,
                'telefono' => $cliente->telefono,
            ],
            'saldo'        => $saldo,
            'movimientos'  => $movimientos,
        ]);
    }

    /**
     * POST /api/mobile/clientes/{id}/pago
     * Registra un pago a cuenta corriente.
     * SOLO Admin.
     */
    public function registrarPago(Request $request, $id)
    {
        if ($request->user()->user_type !== 'Admin') {
            return response()->json(['message' => 'Sin permisos.'], 403);
        }

        $request->validate([
            'monto'        => 'required|integer|min:1',
            // Opcional: medio con que pagó, para que el cierre de caja lo sume donde corresponde.
            'tipoVenta_id' => 'nullable|integer|exists:tipo_ventas,id',
        ]);
        $medio = $request->integer('tipoVenta_id') ?: null;
        if ($medio && \App\Models\TipoVenta::esCuentaCorriente($medio)) {
            return response()->json(['message' => 'El medio de pago no puede ser cuenta corriente.'], 422);
        }

        Cliente::findOrFail($id);

        CuentaCorriente::create([
            'cliente_id'   => $id,
            'usuario_id'   => $request->user()->id,
            'operacion_id' => 0,
            'entrega'      => $request->monto,
            'tipoVenta_id' => $medio,
            'deuda'        => 0,
            'cerrado'      => 0,
            'cierreCaja'   => 0,
        ]);

        $saldo = SaldoCuentaCorriente::saldo($id);

        return response()->json([
            'message' => 'Pago registrado.',
            'saldo'   => $saldo,
        ]);
    }
}
