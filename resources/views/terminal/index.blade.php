@extends('layouts.app')

@section('title', 'Terminal Check-in')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="text-center py-12 sm:py-20">
        <div class="w-24 h-24 mx-auto mb-8 rounded-full bg-ocean-500/10 flex items-center justify-center">
            <svg class="w-12 h-12 text-ocean-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4" />
            </svg>
        </div>
        <h1 class="text-4xl font-semibold text-ocean-900 mb-4">Terminal de Check-in</h1>
        <p class="text-lg text-sand-500 mb-8 max-w-xl mx-auto">
            Sistema de embarque e desembarque para passageiros Secil Marítima. 
            Escaneie o QR code da passagem ou digite o código manualmente.
        </p>

        <div class="flex flex-col sm:flex-row gap-4 justify-center">
            <a href="{{ url('/terminal/checkin') }}" class="btn btn-primary btn-lg w-full sm:w-auto">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                Iniciar Check-in
            </a>
            <a href="{{ url('/admin/passagens') }}" class="btn btn-secondary btn-lg w-full sm:w-auto">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 010 4v3a1 1 0 01-1 1H3m10-7a1 1 0 011 1v3a1 1 0 11-2 0v-3a1 1 0 011-1zm-6 3a1 1 0 011-1h2a1 1 0 110 2H10a1 1 0 01-1-1zM3 21h18" />
                </svg>
                Gerenciar Passagens
            </a>
        </div>

        <div class="mt-12 p-6 bg-sand-300/30 rounded-xl border border-sand-300/50">
            <h2 class="text-lg font-semibold text-ocean-900 mb-4">Modo Terminal</h2>
            <p class="text-sm text-sand-500 mb-4">
                Este terminal é otimizado para uso em balcão com leitor de QR code e tela touch.
            </p>
            <ul class="text-sm text-sand-500 space-y-2 text-left max-w-md mx-auto">
                <li class="flex items-center gap-2"><svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg> Check-in com leitor de QR code (câmera/scanner)</li>
                <li class="flex items-center gap-2"><svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg> Digitação manual do código QR</li>
                <li class="flex items-center gap-2"><svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg> Check-out de passageiros embarcados</li>
                <li class="flex items-center gap-2"><svg class="w-5 h-5 text-emerald-600 flex-shrink-0" fill="currentColor" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg> Registro de bagagens e excesso</li>
            </ul>
        </div>
    </div>
</div>
@endsection