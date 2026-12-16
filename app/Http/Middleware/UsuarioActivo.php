<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si un administrador desactiva a un usuario, su sesión abierta se corta en el
 * siguiente clic (antes seguía adentro hasta que vencía la sesión).
 */
class UsuarioActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();
        if ($user && !$user->is_active) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->hasHeader('X-Livewire')) {
                abort(403, 'Tu usuario fue desactivado.');
            }
            return redirect()->route('login')->withErrors(['email' => 'Tu usuario fue desactivado. Consultá con el administrador.']);
        }

        return $next($request);
    }
}
