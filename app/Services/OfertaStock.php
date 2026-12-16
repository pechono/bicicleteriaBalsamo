<?php

namespace App\Services;

use App\Models\Articulo;
use App\Models\OfertaArticulos;
use App\Models\Ofertas;
use App\Models\Stock;
use Illuminate\Support\Facades\DB;

/**
 * Stock de las ofertas. Una oferta es un artículo propio armado con otros:
 *  - al CREARLA no se toca el stock (queda "planeada");
 *  - al PUBLICARLA se pasan las unidades planeadas desde sus componentes a la oferta;
 *  - al TERMINARLA (o al vencer su fecha) vuelve a los componentes lo que no se vendió.
 * Siempre solo los componentes de ESA oferta.
 */
class OfertaStock
{
    public static function publicar(int $ofertaId): void
    {
        DB::transaction(function () use ($ofertaId) {
            $oferta = Ofertas::lockForUpdate()->findOrFail($ofertaId);
            $art = Articulo::find($oferta->articulo_id);
            if (!$art || $art->activo) {
                return; // ya publicada
            }
            $componentes = OfertaArticulos::where('oferta_id', $ofertaId)->get();
            $cantidad = (float) ($componentes->first()->cantidad ?? 0);
            if ($cantidad <= 0) {
                throw new \RuntimeException('La oferta no tiene unidades planeadas.');
            }

            $stockOferta = Stock::where('articulo_id', $art->id)->lockForUpdate()->first();
            // Ofertas creadas con la versión anterior ya habían descontado los componentes al crearse.
            $yaReservada = $stockOferta && $stockOferta->stock > 0;

            if (!$yaReservada) {
                foreach ($componentes as $c) {
                    $st = Stock::where('articulo_id', $c->articulo)->lockForUpdate()->first();
                    if (!$st || $st->stock < $cantidad) {
                        $nombre = Articulo::whereKey($c->articulo)->value('articulo');
                        throw new \RuntimeException("No hay stock suficiente de {$nombre} para {$cantidad} ofertas.");
                    }
                }
                foreach ($componentes as $c) {
                    Stock::where('articulo_id', $c->articulo)->decrement('stock', $cantidad);
                }
                $stockOferta
                    ? $stockOferta->update(['stock' => $cantidad])
                    : Stock::create(['articulo_id' => $art->id, 'stockMinimo' => 0, 'stock' => $cantidad, 'proveedor_id' => 1]);
            }

            $art->update(['activo' => 1]);
        });
    }

    public static function terminar(int $ofertaId): void
    {
        DB::transaction(function () use ($ofertaId) {
            $oferta = Ofertas::lockForUpdate()->findOrFail($ofertaId);
            $art = Articulo::find($oferta->articulo_id);
            if (!$art) {
                return;
            }
            $stockOferta = Stock::where('articulo_id', $art->id)->lockForUpdate()->first();
            $resto = max(0, (float) ($stockOferta->stock ?? 0));

            if ($resto > 0) {
                foreach (OfertaArticulos::where('oferta_id', $ofertaId)->get() as $c) {
                    Stock::where('articulo_id', $c->articulo)->increment('stock', $resto);
                }
            }
            $stockOferta?->update(['stock' => 0]);
            $art->update(['activo' => 0]);
        });
    }

    /** Termina las ofertas publicadas cuya fecha "Vigente hasta" ya pasó. */
    public static function vencerVencidas(): int
    {
        $ids = Ofertas::join('articulos', 'articulos.id', '=', 'ofertas.articulo_id')
            ->where('articulos.activo', 1)
            ->whereNotNull('ofertas.fecha')
            ->whereDate('ofertas.fecha', '<', today())
            ->pluck('ofertas.id');
        foreach ($ids as $id) {
            self::terminar($id);
        }
        return $ids->count();
    }
}
