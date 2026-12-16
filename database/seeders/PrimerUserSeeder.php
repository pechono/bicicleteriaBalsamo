<?php

namespace Database\Seeders;

use App\Models\TipoUser;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PrimerUserSeeder extends Seeder
{
    public function run()
    {
        $clave = env('ADMIN_PASSWORD') ?: \Illuminate\Support\Str::password(12, symbols: false);
        if (!env('ADMIN_PASSWORD')) {
            $this->command?->warn('Clave del primer administrador (anotala y cambiala al entrar): ' . $clave);
        }

        DB::table('users')->insertOrIgnore([
            'name' => 'Pablo Nicolas',
            'email' => 'balsamo2@hotmail.com', // Cambia el email si lo necesitas
            // La clave ya no está escrita acá: se toma de ADMIN_PASSWORD en el .env,
            // o se genera una al azar y se muestra una sola vez en la consola.
            'password' => Hash::make($clave),
            'user_type' =>'Admin', // Guardar el user_type

            'created_at' => now(),
            'updated_at' => now(),
        ]);
        
        
    }
            
}

