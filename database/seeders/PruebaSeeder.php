<?php

namespace Database\Seeders;

use App\Models\Articulo;
use App\Models\Bici;
use App\Models\Cliente;
use App\Models\IngresoBici;
use App\Models\NroIngreso;
use App\Models\Stock;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Datos para probar la app a mano. Solo corre en una base llamada "prueba_*".
 * Usuarios: admin@prueba.test, ana@prueba.test y beto@prueba.test (operadores).
 * Clave de los tres: prueba123
 */
class PruebaSeeder extends Seeder
{
    public function run(): void
    {
        if (!str_starts_with(DB::getDatabaseName(), 'prueba_')) {
            throw new \RuntimeException('PruebaSeeder solo corre en una base de prueba (prueba_*).');
        }

        $this->call([EmpresaSeeder::class, TIpoPagoSeeder::class, UnidadSeeder::class, ClienteSeeder::class,
            ProveedorSeeder::class, CategoriaSeeder::class, BicicletaCatalogoSeeder::class]);

        foreach (['admin' => 'Admin', 'ana' => 'Operator', 'beto' => 'Operator'] as $nombre => $tipo) {
            User::create(['name' => $nombre, 'email' => "$nombre@prueba.test", 'password' => Hash::make('prueba123'),
                'user_type' => $tipo, 'is_active' => 1])->forceFill(['email_verified_at' => now()])->save();
        }

        // Sin teléfono, para que no salga ningún WhatsApp durante las pruebas.
        $gomez = Cliente::create(['apellido' => 'Gomez', 'nombre' => 'Lucia', 'telefono' => '', 'activo' => 1]);
        Cliente::create(['apellido' => 'Perez', 'nombre' => 'Martin', 'telefono' => '', 'activo' => 1]);

        // [nombre, precio, stock, categoría] — categoría 1 = mano de obra
        $ids = [];
        foreach ([['Cubierta rodado 29', 10000, 20, 2], ['Cadena 9v', 5000, 20, 2], ['Casco', 30000, 2, 2], ['Service completo', 20000, 999, 1]] as $i => [$n, $p, $s, $c]) {
            $a = Articulo::create(['articulo' => $n, 'codigo' => 'P' . ($i + 1), 'categoria_id' => $c, 'presentacion' => '1', 'unidad_id' => 1,
                'descuento' => 0, 'unidadVenta' => 'Unidad', 'precioI' => $p / 2, 'precioF' => $p, 'caducidad' => 'No', 'detalles' => '-', 'suelto' => 0, 'activo' => 1]);
            Stock::create(['articulo_id' => $a->id, 'proveedor_id' => 1, 'stockMinimo' => 1, 'stock' => $s]);
            $ids[] = $a->id;
        }

        if (!DB::table('mecanicos')->exists()) {
            DB::table('mecanicos')->insert(['nombre' => 'Mecanico de prueba', 'activo' => 1]);
        }
        $bici = Bici::create(['cliente_id' => $gomez->id, 'tipo_id' => DB::table('tipo_bikes')->value('id'),
            'marca_id' => DB::table('marcas')->value('id'), 'color' => 'Rojo', 'detalles' => '']);
        $nro = NroIngreso::create(['detalles' => '-', 'estado' => 'Pendiente']);
        IngresoBici::create(['bici_id' => $bici->id, 'nro_ingreso' => $nro->id, 'articulo_id' => $ids[3]]);
    }
}
