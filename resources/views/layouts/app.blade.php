<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Secil Marítima - Sistema de Gestão de Passageiros e Terminais">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Secil Marítima' }} - Secil Marítima</title>

    <!-- Tailwind CSS (compiled) -->
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">

    <!-- Alpine.js -->
    <script defer src="{{ asset('assets/js/app.js') }}"></script>

    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

    @stack('head')
</head>
<body
    class="layout"
    x-data="{
        sidebarOpen: false,
        sidebarCollapsed: false,
        toggleSidebar() {
            if (window.innerWidth >= 1024) {
                this.sidebarCollapsed = !this.sidebarCollapsed;
                this.sidebarOpen = false;
            } else {
                this.sidebarOpen = false;
            }
        }
    }"
    @keydown.escape.window="sidebarOpen = false"
    @resize.window="if (window.innerWidth >= 1024) sidebarOpen = false"
>
    <!-- Sidebar Overlay (mobile) -->
    <div
        class="sidebar-overlay"
        :class="{ visible: sidebarOpen }"
        @click="sidebarOpen = false"
        aria-hidden="true"
    ></div>

    <!-- Sidebar -->
    <aside
        class="sidebar flex flex-col"
        :class="{ collapsed: sidebarCollapsed, open: sidebarOpen }"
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
                @click="toggleSidebar()"
                class="p-2 rounded-lg text-sand-100/60 hover:text-sand-100 hover:bg-ocean-700 transition-colors min-h-[48px] min-w-[48px]"
                :aria-label="sidebarCollapsed ? 'Expandir menu' : 'Fechar/Colapsar menu'"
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
                @if (can_permission('dashboard.ver'))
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
                @endif
                @if (can_permission('passageiros.ver'))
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
                @endif
                @if (can_permission('reservas.ver'))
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
                @endif
                @if (can_permission('passagens.ver'))
                <li>
                    <a href="{{ url('/admin/passagens') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 010 4v3a1 1 0 01-1 1H3m10-7a1 1 0 011 1v3a1 1 0 11-2 0v-3a1 1 0 011-1zm-6 3a1 1 0 011-1h2a1 1 0 110 2H10a1 1 0 01-1-1zM3 21h18" />
                        </svg>
                        <span class="nav-text">Passagens</span>
                    </a>
                </li>
                @endif
                @if (can_permission('bagagens.ver'))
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
                @endif

                @if (can_permission('navios.ver'))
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
                @endif
                @if (can_permission('viagens.ver'))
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
                @endif
                @if (can_permission('tripulacao.ver'))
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
                @endif

                @if (can_permission('relatorio_bordo.ver'))
                <li class="pt-4 mt-4 border-t border-ocean-700">
                    <a href="{{ url('/admin/relatorios') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span class="nav-text">Relatórios INAMAR</span>
                    </a>
                </li>
                @endif
                @if (can_permission('relatorio_gerencial.ver'))
                <li>
                    <a href="{{ url('/admin/relatorios-gerenciais') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        <span class="nav-text">Relatórios Gerenciais</span>
                    </a>
                </li>
                @endif
                @if (can_permission('auditoria.ver'))
                <li>
                    <a href="{{ url('/admin/auditoria') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                        </svg>
                        <span class="nav-text">Auditoria</span>
                    </a>
                </li>
                @endif
                @if (can_permission('alertas.ver'))
                <li>
                    <a href="{{ url('/admin/alertas') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                        <span class="nav-text">Alertas Operacionais</span>
                    </a>
                </li>
                @endif
                @if (can_permission('notificacoes.ver'))
                <li>
                    <a href="{{ url('/admin/notificacoes') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                        <span class="nav-text">Notificações</span>
                    </a>
                </li>
                @endif
                @if (can_permission('webhooks.ver'))
                <li>
                    <a href="{{ url('/admin/webhooks') }}"
                       class="nav-link"
                       :class="{ collapsed: sidebarCollapsed }"
                       @click="sidebarOpen = false">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        <span class="nav-text">Webhooks</span>
                    </a>
                </li>
                @endif

                @if (can_permission('terminal.operar'))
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
                @endif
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
                <form method="POST" action="{{ url('/logout') }}" class="nav-text">
                    {!! csrf_field() !!}
                    <button type="submit" class="text-sand-100/70 hover:text-white text-xs" title="Sair">Sair</button>
                </form>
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
                        @click="sidebarOpen = !sidebarOpen"
                        class="lg:hidden p-2 rounded-lg text-ocean-700 hover:bg-sand-300 transition-colors min-h-[48px] min-w-[48px]"
                        aria-label="Abrir ou fechar menu"
                        :aria-expanded="sidebarOpen"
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
                            :aria-expanded="open"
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
                            x-cloak
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            @click.outside="open = false"
                            @keydown.escape.window="open = false"
                            class="absolute right-0 mt-2 w-48 bg-sand-100 border border-sand-300 rounded-lg shadow-lg py-1 z-50"
                            role="menu"
                        >
                            <div class="px-4 py-2 border-b border-sand-300">
                                <p class="text-xs text-sand-500">{{ session()->get("user_email", "operacoes@secil.co.ao") }}</p>
                            </div>
                            <a href="#" class="block px-4 py-2 text-sm text-ocean-700 hover:bg-sand-300" role="menuitem">Perfil</a>
                            <a href="#" class="block px-4 py-2 text-sm text-ocean-700 hover:bg-sand-300" role="menuitem">Configurações</a>
                            <hr class="my-1 border-sand-300">
                            <form method="POST" action="{{ url('/logout') }}">
                                {!! csrf_field() !!}
                                <button type="submit" class="w-full text-left block px-4 py-2 text-sm text-crimson-600 hover:bg-sand-300" role="menuitem">Sair</button>
                            </form>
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