<div>
    @if ($user)
        <div x-data="{ abierto: false }" x-on:click.outside="abierto = false" x-on:keydown.escape.window="abierto = false" class="relative">
            <button type="button" x-on:click="abierto = !abierto" title="Mi usuario"
                    class="flex items-center gap-2 bg-brand-50 border border-brand-200 rounded-full pl-1 pr-3 py-1">
                <span class="h-7 w-7 rounded-full bg-brand-600 text-white text-xs font-bold flex items-center justify-center shrink-0">
                    {{ strtoupper(mb_substr($user->name, 0, 1)) }}
                </span>
                <span class="hidden md:block text-sm font-medium text-brand-800 truncate max-w-[160px]">{{ $user->name }}</span>
                <svg class="w-3 h-3 text-brand-800" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div x-show="abierto" x-cloak x-transition
                 class="absolute right-0 mt-2 w-56 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-lg py-1 z-50">
                <div class="px-4 py-2 text-xs text-gray-500 border-b border-gray-100 dark:border-gray-700">
                    {{ $user->name }} · {{ $user->isAdmin() ? 'Administrador' : 'Operador' }}
                </div>
                <a href="{{ route('profile.show') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Mi perfil y clave</a>
                <a href="{{ route('cierre.cierreCaja') }}" class="block px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-100 dark:hover:bg-gray-700">Cierre de caja</a>
                {{-- Cerrar sesión NO cierra la caja: lo cobrado sigue a nombre del usuario hasta que haga el cierre. --}}
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-4 py-2 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-gray-700">Cerrar sesión</button>
                </form>
            </div>
        </div>
    @else
        <span class="text-sm text-gray-400">Sin usuario</span>
    @endif
</div>
