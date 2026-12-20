<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Secil Marítima - Sistema de Gestão de Passageiros e Terminais Marítimos">
    <title>Secil Marítima</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
</head>
<body class="min-h-screen bg-sand-100 flex flex-col">
    <!-- Header -->
    <header class="bg-ocean-900 text-sand-100">
        <nav class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4" aria-label="Navegação principal">
            <div class="flex items-center justify-between">
                <a href="/" class="flex items-center gap-2" aria-label="Secil Marítima - Início">
                    <svg class="w-10 h-10" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                        <rect width="32" height="32" rx="6" fill="currentColor"/>
                        <path d="M8 16L14 22L24 10" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    <span class="text-xl font-semibold">Secil Marítima</span>
                </a>
                <div class="flex items-center gap-4">
                    <a href="{{ url('/admin/passageiros') }}" class="px-4 py-2 text-sm font-medium rounded-lg hover:bg-ocean-700 transition-colors">Admin</a>
                    <a href="{{ url('/terminal') }}" class="px-4 py-2 text-sm font-medium bg-rust-500 hover:bg-rust-600 rounded-lg transition-colors">Terminal</a>
                </div>
            </div>
        </nav>
    </header>

    <!-- Hero -->
    <main class="flex-1 flex items-center justify-center py-16 sm:py-24">
        <div class="max-w-4xl mx-auto px-4 text-center">
            <div class="w-28 h-28 mx-auto mb-8 rounded-full bg-ocean-500/10 flex items-center justify-center">
                <svg class="w-14 h-14 text-ocean-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4" />
                </svg>
            </div>

            <h1 class="text-5xl sm:text-6xl font-semibold text-ocean-900 mb-6 tracking-tight">
                Secil Marítima
            </h1>
            <p class="text-xl sm:text-2xl text-sand-500 mb-10 max-w-2xl mx-auto leading-relaxed">
                Sistema operacional de logística de passageiros para terminais marítimos em Angola.
                Check-in, embarque, bagagens e relatórios INAMAR — tudo em uma plataforma integrada.
            </p>

            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="{{ url('/terminal') }}" class="btn btn-primary btn-lg w-full sm:w-auto">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                    Terminal de Check-in
                </a>
                <a href="{{ url('/admin/passageiros') }}" class="btn btn-secondary btn-lg w-full sm:w-auto">
                    Painel Administrativo
                </a>
            </div>

            <div class="mt-16 grid grid-cols-1 md:grid-cols-3 gap-8 text-left">
                <div class="p-6 bg-sand-100 border border-sand-300 rounded-xl">
                    <div class="w-12 h-12 rounded-lg bg-ocean-500/10 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-ocean-700" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-ocean-900 mb-2">Passageiros</h3>
                    <p class="text-sand-500 text-sm">Cadastro completo com documentos angolanos (BI, Passaporte, NIF), necessidades especiais e histórico.</p>
                </div>
                <div class="p-6 bg-sand-100 border border-sand-300 rounded-xl">
                    <div class="w-12 h-12 rounded-lg bg-rust-500/10 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-rust-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-ocean-900 mb-2">Reservas & Passagens</h3>
                    <p class="text-sand-500 text-sm">Ciclo completo: reserva → confirmação → emissão → check-in → embarque → desembarque. QR codes integrados.</p>
                </div>
                <div class="p-6 bg-sand-100 border border-sand-300 rounded-xl">
                    <div class="w-12 h-12 rounded-lg bg-emerald-500/10 flex items-center justify-center mb-4">
                        <svg class="w-6 h-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-ocean-900 mb-2">Bagagens & INAMAR</h3>
                    <p class="text-sand-500 text-sm">Controle de peso, excesso, taxas e relatórios de embarque conformes com a autoridade marítima angolana.</p>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-ocean-900 text-sand-100/60 py-8">
        <div class="max-w-7xl mx-auto px-4 text-center text-sm">
            <p>Secil Marítima — Sistema de Gestão de Passageiros e Terminais</p>
            <p class="mt-1">Angola · Luanda · Lobito · Cabinda</p>
        </div>
    </footer>

    <script defer src="{{ asset('assets/js/app.js') }}"></script>
</body>
</html>