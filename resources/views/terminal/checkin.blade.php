@extends('layouts.app')

@section('title', 'Check-in Terminal')

@section('content')
<div class="max-w-4xl mx-auto">
    <div class="mb-6">
        <a href="{{ url('/terminal') }}" class="btn btn-ghost btn-sm mb-4 inline-flex">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            Voltar ao Terminal
        </a>
    </div>

    <div x-data="checkinTerminal()" class="space-y-6">
        <!-- Search Section -->
        <div class="card">
            <div class="card-header">
                <h2 class="text-lg font-semibold">Buscar Passagem</h2>
            </div>
            <div class="card-body">
                <div class="space-y-4">
                    <!-- QR Code Scanner (camera) -->
                    <div>
                        <label class="label">Escanear QR Code</label>
                        <div class="relative">
                            <video id="qr-video" class="w-full max-w-xs h-auto rounded-lg bg-sand-300" playsinline></video>
                            <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                                <svg class="w-48 h-48 text-ocean-500/30" viewBox="0 0 100 100" fill="none" aria-hidden="true">
                                    <rect x="10" y="10" width="25" height="25" stroke="currentColor" stroke-width="4" rx="4"/>
                                    <rect x="65" y="10" width="25" height="25" stroke="currentColor" stroke-width="4" rx="4"/>
                                    <rect x="10" y="65" width="25" height="25" stroke="currentColor" stroke-width="4" rx="4"/>
                                    <rect x="65" y="65" width="25" height="25" stroke="currentColor" stroke-width="4" rx="4"/>
                                </svg>
                            </div>
                        </div>
                        <div class="flex gap-2 mt-3">
                            <button type="button" @click="startScanner()" :disabled="scanning" class="btn btn-primary">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7z" /></svg>
                                <span x-text="scanning ? 'Parar Scanner' : 'Iniciar Scanner'"></span>
                            </button>
                            <button type="button" @click="stopScanner()" :disabled="!scanning" class="btn btn-secondary" x-show="scanning">Parar</button>
                        </div>
                        <p class="text-xs text-sand-500 mt-1">Permita acesso à câmera quando solicitado</p>
                    </div>

                    <div class="relative">
                        <div class="absolute inset-0 flex items-center">
                            <div class="w-full border-t border-sand-300"></div>
                        </div>
                        <div class="relative flex justify-center text-sm">
                            <span class="px-4 bg-sand-100 text-sand-500">OU</span>
                        </div>
                    </div>

                    <!-- Manual Search -->
                    <div>
                        <label for="qr-search" class="label">Código QR / Código da Reserva / CPF / BI</label>
                        <div class="flex gap-2">
                            <input
                                type="text"
                                id="qr-search"
                                x-model="searchQuery"
                                @keydown.enter="searchPassage()"
                                placeholder="Digite o código da passagem..."
                                class="terminal-search flex-1 font-mono text-lg"
                                autofocus
                                aria-label="Buscar passagem"
                            >
                            <button type="button" @click="searchPassage()" :disabled="searching" class="btn btn-primary btn-lg whitespace-nowrap">
                                <template x-if="!searching">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                                    <span>Buscar</span>
                                </template>
                                <template x-if="searching">
                                    <svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                </template>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Passenger Found / Check-in Form -->
        <template x-if="passagem">
            <!-- Check-in Summary Card -->
            <div class="card" x-show="!checkinComplete" x-transition>
                <div class="card-header bg-emerald-500/10 border-emerald-500/20">
                    <h2 class="text-lg font-semibold text-emerald-700 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
                        Passageiro Encontrado - Pronto para Check-in
                    </h2>
                </div>
                <div class="card-body">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <p class="text-xs font-medium text-sand-500 uppercase tracking-wider">QR Code</p>
                            <p class="font-mono text-lg text-ocean-900 break-all" x-text="passagem.qrCode"></p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-sand-500 uppercase tracking-wider">Classe</p>
                            <p class="text-lg text-ocean-900" x-text="passagem.classe"></p>
                        </div>
                        <div class="sm:col-span-2">
                            <p class="text-xs font-medium text-sand-500 uppercase tracking-wider">Passageiro</p>
                            <p class="text-xl font-semibold text-ocean-900" x-text="passagem.passageiro.nome_completo"></p>
                        </div>
                        <div class="sm:col-span-2">
                            <p class="text-xs font-medium text-sand-500 uppercase tracking-wider">Documento</p>
                            <p class="text-lg text-ocean-900 font-mono" x-text="passagem.documento_usado"></p>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-sand-500 uppercase tracking-wider">Status Atual</p>
                            <span :class="'status-' + passagem.status" x-text="passagem.status"></span>
                        </div>
                        <div>
                            <p class="text-xs font-medium text-sand-500 uppercase tracking-wider">Assento</p>
                            <p class="text-lg text-ocean-900" x-text="passagem.assento_camarote || '-'"></p>
                        </div>
                    </div>

                    <!-- Bagagens Section -->
                    <div class="mt-6 pt-6 border-t border-sand-300">
                        <h3 class="text-sm font-medium text-ocean-900 mb-3">Bagagens</h3>
                        <div x-show="passagem.bagagens && passagem.bagagens.length > 0" x-transition>
                            <div class="space-y-2" x-for="bag in passagem.bagagens" :key="bag.id">
                                <div class="flex items-center justify-between p-3 bg-sand-300/30 rounded-lg">
                                    <div class="flex items-center gap-3">
                                        <span class="text-sm font-medium" x-text="bag.tipo"></span>
                                        <span class="text-sm font-mono" x-text="bag.peso_kg + ' kg'"></span>
                                        <span :class="'status-' + bag.status" class="badge" x-text="bag.status"></span>
                                    </div>
                                    <span class="text-xs text-sand-500" x-text="bag.etiqueta_rfid || 'Sem RFID'"></span>
                                </div>
                            </div>
                            <div class="mt-3 p-3 bg-amber-500/10 border border-amber-500/20 rounded-lg">
                                <p class="text-sm text-amber-800">
                                    <svg class="w-4 h-4 inline mr-1" fill="currentColor" viewBox="0 0 24 24"><path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/></svg>
                                    Verifique peso e etiquetas antes de confirmar o check-in.
                                </p>
                            </div>
                        </div>
                        <div x-show="!passagem.bagagens || passagem.bagagens.length === 0" class="text-center py-4 text-sand-500">
                            Nenhuma bagagem registrada
                        </div>
                    </div>

                    <!-- Action Buttons -->
                    <div class="mt-6 flex flex-col sm:flex-row gap-3">
                        <form @submit.prevent="doCheckin()">
                            <input type="hidden" name="documento_id" :value="passagem.documento_usado_id">
                            <button type="submit" :disabled="checkingIn" class="btn btn-success btn-lg flex-1">
                                <template x-if="!checkingIn">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                                    Confirmar Check-in
                                </template>
                                <template x-if="checkingIn">
                                    <svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                </template>
                            </button>
                        </form>
                        <button type="button" @click="clearSearch()" class="btn btn-secondary btn-lg">Limpar</button>
                    </div>
                </div>
            </div>

            <!-- Check-in Success -->
            <div class="card" x-show="checkinComplete" x-transition class="animate-fade-in">
                <div class="card-header bg-emerald-500/10 border-emerald-500/20">
                    <h2 class="text-lg font-semibold text-emerald-700 flex items-center gap-2">
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
                        Check-in Realizado com Sucesso
                    </h2>
                </div>
                <div class="card-body text-center py-8">
                    <div class="w-20 h-20 mx-auto mb-4 rounded-full bg-emerald-500 flex items-center justify-center">
                        <svg class="w-10 h-10 text-sand-100" fill="currentColor" viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg>
                    </div>
                    <h3 class="text-2xl font-semibold text-ocean-900 mb-2" x-text="passagem.passageiro.nome_completo"></h3>
                    <p class="text-lg text-sand-500 mb-6">Bem-vindo a bordo!</p>
                    <div class="inline-flex items-center gap-2 px-4 py-2 bg-sand-300/50 rounded-lg text-sm">
                        <span class="text-sand-500">Assento:</span>
                        <span class="font-mono font-semibold text-ocean-900" x-text="passagem.assento_camarote || '—'"></span>
                    </div>
                    <div class="mt-4">
                        <button type="button" @click="clearSearch()" class="btn btn-primary btn-lg">
                            Próximo Passageiro
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <!-- Passenger Not Found -->
        <div class="card" x-show="searched && !passagem && !error" x-transition>
            <div class="card-body text-center py-12">
                <svg class="mx-auto h-16 w-16 text-sand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <h3 class="mt-4 text-lg font-medium text-ocean-900">Passagem não encontrada</h3>
                <p class="mt-2 text-sm text-sand-500">Verifique o código e tente novamente.</p>
                <button type="button" @click="clearSearch()" class="mt-4 btn btn-primary">Tentar Novamente</button>
            </div>
        </div>

        <!-- Error Message -->
        <div class="card" x-show="error" x-transition class="border-crimson-500/20 bg-crimson-500/5">
            <div class="card-body">
                <div class="flex items-start gap-3">
                    <svg class="w-5 h-5 text-crimson-600 flex-shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
                    <div>
                        <h3 class="text-crimson-800 font-medium">Erro no Check-in</h3>
                        <p class="text-crimson-700 mt-1" x-text="error"></p>
                    </div>
                </div>
                <button type="button" @click="clearSearch()" class="mt-4 btn btn-secondary">Tentar Novamente</button>
            </div>
        </div>

        <!-- Empty State -->
        <div class="card" x-show="!searched && !passagem" x-transition>
            <div class="card-body text-center py-16">
                <svg class="mx-auto h-16 w-16 text-sand-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
                <h3 class="mt-4 text-lg font-medium text-ocean-900">Aguardando Leitura</h3>
                <p class="mt-2 text-sm text-sand-500">Escanear QR code ou digite o código da passagem</p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function checkinTerminal() {
    return {
        scanning: false,
        searching: false,
        searched: false,
        checkinComplete: false,
        checkinError: null,
        searchQuery: '',
        passagem: null,
        error: null,
        stream: null,
        qrScanner: null,

        async startScanner() {
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'environment' }
                });
                const video = document.getElementById('qr-video');
                video.srcObject = this.stream;
                await video.play();
                this.scanning = true;

                // Initialize QR scanner
                if (typeof Html5Qrcode !== 'undefined') {
                    this.qrScanner = new Html5Qrcode('qr-video');
                    await this.qrScanner.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 250, height: 250 } },
                        (qrCodeMessage) => this.onQrCodeScanned(qrCodeMessage),
                        (error) => {} // Ignore scan errors
                    );
                }
            } catch (err) {
                console.error('Scanner error:', err);
                this.error = 'Não foi possível acessar a câmera. Use a busca manual.';
                this.scanning = false;
            }
        },

        async stopScanner() {
            if (this.qrScanner) {
                try {
                    await this.qrScanner.stop();
                } catch (e) {}
                this.qrScanner = null;
            }
            if (this.stream) {
                this.stream.getTracks().forEach(track => track.stop());
                this.stream = null;
            }
            this.scanning = false;
            const video = document.getElementById('qr-video');
            if (video) video.srcObject = null;
        },

        onQrCodeScanned(qrCodeMessage) {
            this.searchQuery = qrCodeMessage;
            this.stopScanner();
            this.searchPassage();
        },

        async searchPassage() {
            if (!this.searchQuery.trim()) return;
            this.searching = true;
            this.searched = true;
            this.error = null;
            this.passagem = null;
            this.checkinComplete = false;

            try {
                const response = await fetch('/terminal/checkin/buscar', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({ q: this.searchQuery })
                });
                const data = await response.json();

                if (data.passagem) {
                    this.passagem = data.passagem;
                    this.checkinComplete = false;
                } else {
                    this.error = 'Passagem não encontrada ou não válida para check-in';
                }
            } catch (err) {
                console.error('Search error:', err);
                this.error = 'Erro ao buscar passagem';
            } finally {
                this.searching = false;
            }
        },

        async doCheckin() {
            if (!this.passagem) return;
            this.checkingIn = true;
            this.error = null;

            try {
                const response = await fetch(`/terminal/checkin/${this.passagem.id}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                    },
                    body: JSON.stringify({
                        documento_id: this.passagem.documento_usado_id
                    })
                });

                const data = await response.json();

                if (response.ok && data.success) {
                    this.checkinComplete = true;
                    this.passagem = data.passagem;
                } else {
                    this.error = data.message || 'Erro ao realizar check-in';
                }
            } catch (err) {
                console.error('Checkin error:', err);
                this.error = 'Erro ao realizar check-in';
            } finally {
                this.checkingIn = false;
            }
        },

        clearSearch() {
            this.stopScanner();
            this.searchQuery = '';
            this.searched = false;
            this.passagem = null;
            this.checkinComplete = false;
            this.error = null;
            this.searching = false;
            this.checkingIn = false;
        }
    }
}
</script>
@endpush

@push('head')
<script src="https://cdn.jsdelivr.net/npm/html5-qrcode@2.3.8/minified/html5-qrcode.min.js"></script>
@endpush