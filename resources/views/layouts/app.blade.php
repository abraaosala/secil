<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Secil Marítima - Sistema de Gestão de Passageiros e Terminais">
    <title>{{ $title ?? 'Secil Marítima' }} - Secil Marítima</title>

    <!-- Tailwind CSS (compiled) -->
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">

    <!-- Alpine.js -->
    <script defer src="{{ asset('assets/js/app.js') }}"></script>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    @stack('head')
</head>
<body class="layout" x-data="{ sidebarOpen: false, sidebarCollapsed: false }">
    <!-- Sidebar Overlay (mobile) -->
    <div
        class="sidebar-overlay"
        :class="{ visible: sidebarOpen }"
        @click="sidebarOpen = false"
        x-show="sidebarOpen"
        x-transition:enter="transition-opacity duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition-opacity duration-200"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        aria-hidden="true"
    ></div>

    <!-- Sidebar -->
    <aside
        class="sidebar flex flex-col"
        :class="{ collapsed: sidebarCollapsed }"
        x-show="!sidebarCollapsed || sidebarOpen"
        x-transition:enter="transition-transform duration-200 ease-out"
        x-transition:enter-start="-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition-transform duration-200 ease-in"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
        role="navigation"
        aria-label="Navegação principal"
    >
        <!-- Logo -->
        <div class="flex items-center justify-between h-16 px-4 border-b border-ocean-700">
            <a href="{{ url('/admin/passageiros') }}" class="flex items-center gap-2" aria-label="Secil Marítima - Início">
                <svg class="w-8 h-8 text-sand-100" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                    <rect width="32" height="32" rx="6" fill="currentColor"/>
                    <path d="M8 16L14 22L24 10" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span class="nav-text font-semibold text-lg">Secil Marítima</span>
            </a>
            <button
                @click="sidebarCollapsed = !sidebarCollapsed"
                class="p-2 rounded-lg text-sand-100/60 hover:text-sand-100 hover:bg-ocean-700 transition-colors min-h-[48px] min-w-[48px]"
                :aria-label="sidebarCollapsed ? 'Expandir menu' : 'Colapsar menu'"
                :aria-expanded="!sidebarCollapsed"
            >
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="sidebarCollapsed ? 'M4 6h16M4 12h16M4 18h16' : 'M6 18L18 6M6 6l12 12'" />
                </svg>
            </button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 py-4 overflow-y-auto" aria-label="Menu principal">
            <ul class="space-y-1" role="list">
                <li>
                    <a href="{{ url('/admin/dashboard') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span class="nav-text">Dashboard</span>
                    </a>
                </li>
                <li class="pt-2 mt-2 border-t border-ocean-700">
                    <a href="{{ url('/admin/passageiros') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <span class="nav-text">Passageiros</span>
                    </a>
                </li>
                <li>
                    <a href="{{ url('/admin/reservas') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                        </svg>
                        <span class="nav-text">Reservas</span>
                    </a>
                </li>
                <li>
                    <a href="{{ url('/admin/passagens') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 110 4v3a1 1 0 01-1 1H3m10-7a1 1 0 011 1v3a1 1 0 11-2 0v-3a1 1 0 011-1zm-6 3a1 1 0 011-1h2a1 1 0 110 2H10a1 1 0 01-1-1zM3 21h18" />
                        </svg>
                        <span class="nav-text">Passagens</span>
                    </a>
                </li>
                <li>
                    <a href="{{ url('/admin/bagagens') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                        </svg>
                        <span class="nav-text">Bagagens</span>
                    </a>
                </li>

                <li class="pt-4 mt-4 border-t border-ocean-700">
                    <a href="{{ url('/admin/navios') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                        </svg>
                        <span class="nav-text">Navios</span>
                    </a>
                </li>
                <li>
                    <a href="{{ url('/admin/viagens') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 3h7v7m0-7L10 14M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        <span class="nav-text">Viagens</span>
                    </a>
                </li>
                <li>
                    <a href="{{ url('/admin/tripulacao/viagens') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                        </svg>
                        <span class="nav-text">Tripulação Mínima</span>
                    </a>
                </li>

                <li class="pt-4 mt-4 border-t border-ocean-700">
                    <a href="{{ url('/terminal') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z" />
                        </svg>
                        <span class="nav-text">Terminal Check-in</span>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Footer -->
        <div class="p-4 border-t border-ocean-700">
            <div class="flex items-center gap-3">
                <div class="w-8 h-8 rounded-full bg-ocean-700 flex items-center justify-center">
                    <svg class="w-5 h-5 text-sand-100" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M24 20.993V24H0v-2.996A14.977 14.977 0 0112.004 15c4.904 0 9.26 2.354 11.996 5.993zM16.002 8.999a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </div>
                <div class="nav-text flex-1 min-w-0">
                    <p class="text-xs text-sand-100 truncate">{{ session()->get("user_name", "Operador") }}</p>
                    <p class="text-[11px] text-sand-100/60 truncate">{{ session()->get("user_email", "operacoes@secil.co.ao") }}</p>
                </div>
                <a href="{{ url('/logout') }}" class="nav-text text-sand-100/70 hover:text-white text-xs" title="Sair">Sair</a>
            </div>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content" :class="{ expanded: sidebarCollapsed }" role="main">
        <!-- Header -->
        <header class="header">
            <div class="flex items-center justify-between h-16 px-4 sm:px-6">
                <div class="flex items-center gap-4">
                    <button
                        @click="sidebarOpen = true"
                        class="lg:hidden p-2 rounded-lg text-ocean-700 hover:bg-sand-300 transition-colors min-h-[48px] min-w-[48px]"
                        aria-label="Abrir menu"
                        aria-expanded="false"
                    >
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <h1 class="text-xl font-semibold text-ocean-900 hidden sm:block">{{ $pageTitle ?? 'Secil Marítima' }}</h1>
                </div>

                <div class="flex items-center gap-3">
                    <!-- Search (global) -->
                    <div class="hidden md:block relative">
                        <input
                            type="search"
                            placeholder="Buscar passageiro, reserva, passagem..."
                            class="search-input w-64 sm:w-80"
                            aria-label="Busca global"
                        >
                    </div>

                    <!-- User menu -->
                    <div class="relative" x-data="{ open: false }">
                        <button
                            @click="open = !open"
                            class="flex items-center gap-2 p-2 rounded-lg hover:bg-sand-300 transition-colors min-h-[48px] min-w-[48px]"
                            aria-label="Menu do usuário"
                            aria-expanded="false"
                            aria-haspopup="true"
                        >
                            <div class="w-8 h-8 rounded-full bg-ocean-700 flex items-center justify-center">
                                <svg class="w-5 h-5 text-sand-100" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M24 20.993V24H0v-2.996A14.977 14.977 0 0112.004 15c4.904 0 9.26 2.354 11.996 5.993zM16.002 8.999a4 4 0 11-8 0 4 4 0 018 0z" />
                                </svg>
                            </div>
                            <span class="hidden sm:block text-sm font-medium text-ocean-900">{{ session()->get("user_name", "Operador") }}</span>
                            <svg class="w-4 h-4 text-ocean-500 hidden sm:block" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div
                            x-show="open"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            @click.outside="open = false"
                            class="absolute right-0 mt-2 w-48 bg-sand-100 border border-sand-300 rounded-lg shadow-lg py-1 z-50"
                            role="menu"
                        >
                            <div class="px-4 py-2 border-b border-sand-300">
                                <p class="text-xs text-sand-500">{{ session()->get("user_email", "operacoes@secil.co.ao") }}</p>
                            </div>
                            <a href="#" class="block px-4 py-2 text-sm text-ocean-700 hover:bg-sand-300" role="menuitem">Perfil</a>
                            <a href="#" class="block px-4 py-2 text-sm text-ocean-700 hover:bg-sand-300" role="menuitem">Configurações</a>
                            <hr class="my-1 border-sand-300">
                            <a href="{{ url('/logout') }}" class="block px-4 py-2 text-sm text-crimson-600 hover:bg-sand-300" role="menuitem">Sair</a>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <!-- Flash Messages -->
        <div id="flash-messages" class="fixed top-4 right-4 z-50 space-y-2" aria-live="polite" aria-atomic="true">
            @if (flash()->has('success'))
                <div class="flash flash-success flex items-center gap-3 px-4 py-3 rounded-lg shadow-lg max-w-md animate-slide-in" role="alert">
                    <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/>
                    </svg>
                    <span>{{ flash()->get('success') }}</span>
                    <button @click="this.parentElement.remove()" class="ml-auto p-1 text-sand-100/80 hover:text-sand-100" aria-label="Fechar">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
                    </button>
                </div>
            @endif
            @if (flash()->has('error'))
                <div class="flash flash-error flex items-center gap-3 px-4 py-3 rounded-lg shadow-lg max-w-md animate-slide-in" role="alert">
                    <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/>
                    </svg>
                    <span>{{ flash()->get('error') }}</span>
                    <button @click="this.parentElement.remove()" class="ml-auto p-1 text-sand-100/80 hover:text-sand-100" aria-label="Fechar">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
                    </button>
                </div>
            @endif
            @if (flash()->has('warning'))
                <div class="flash flash-warning flex items-center gap-3 px-4 py-3 rounded-lg shadow-lg max-w-md animate-slide-in" role="alert">
                    <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
                    </svg>
                    <span>{{ flash()->get('warning') }}</span>
                    <button @click="this.parentElement.remove()" class="ml-auto p-1 text-sand-100/80 hover:text-sand-100" aria-label="Fechar">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
                    </button>
                </div>
            @endif
        </div>

        <!-- Page Content -->
        <div class="p-4 sm:p-6 lg:p-8">
            @yield('content')
        </div>
    </main>

    <!-- Auto-hide flash messages -->
    <script>
        setTimeout(() => {
            document.querySelectorAll('#flash-messages .flash').forEach(el => {
                el.style.opacity = '0';
                el.style.transform = 'translateY(-10px)';
                setTimeout(() => el.remove(), 300);
            });
        }, 5000);
    </script>

    @stack('scripts')
</body>
</html>