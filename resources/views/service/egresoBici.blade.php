<x-app-layout>

    <div class="pt-[1cm]">
        <div class="w-11/12 mx-auto sm:px-6 lg:px-8">
            @include('components.menu-servicio')
        </div>
    </div>

    @if (session('error'))
        <div class="w-11/12 mx-auto sm:px-6 lg:px-8 mt-2">
            <div class="rounded-lg border border-red-300 bg-red-50 text-red-700 px-4 py-3">{{ session('error') }}</div>
        </div>
    @endif

    <div class="mt-2">
        <livewire:service.egreso/>
    </div>
</x-app-layout>
