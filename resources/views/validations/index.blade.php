<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Preguntas Pendientes de Revisión
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            {{-- Notificaciones Flash 
            {{ 'INDEX' }}
            {{ $pendingQuestions }}--}}
            @if(session('status')) <div class="mb-6 bg-green-100 border-l-4 border-green-500 text-green-700 p-4">{{ session('status') }}</div> @endif
<<<<<<< HEAD
            
            {{-- Aquí cargamos nuestro nuevo componente dinámico de Livewire --}}
            @livewire('validator-dashboard',['pendingQuestions' => $pendingQuestions])
            
=======
             @php
                // Aseguramos que $pendingQuestions existe y es iterable
                $pending = $pendingQuestions ?? collect();
            @endphp
            {{-- Aquí cargamos nuestro nuevo componente dinámico de Livewire -- }}--}}
            @livewire('validator-dashboard',['pendingQuestions' => $pending]) 
            
>>>>>>> 647a49696ef8ec457cffba5375b56eab4c460a75
        </div>
    </div>
</x-app-layout>