<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar · Secil Marítima</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body class="bg-sand-100 text-ocean-900 antialiased">
    <div class="min-h-screen flex items-center justify-center px-4 py-12">
        <div class="w-full max-w-md">
            <div class="text-center mb-8">
                <a href="{{ url('/') }}" class="inline-flex items-center gap-3">
                    <span class="w-11 h-11 rounded-xl bg-ocean-800 text-white flex items-center justify-center font-semibold">SM</span>
                    <span class="text-left">
                        <span class="block text-lg font-semibold tracking-tight">Secil Marítima</span>
                        <span class="block text-xs text-sand-500">Acesso ao backoffice</span>
                    </span>
                </a>
            </div>

            <div class="card">
                <div class="card-header">
                    <h1 class="text-xl font-semibold text-ocean-900">Entrar</h1>
                    <p class="text-sm text-sand-500 mt-1">Use as suas credenciais para aceder ao sistema.</p>
                </div>
                <div class="card-body">
                    @if (flash()->has('error'))
                        <div class="alert alert-danger mb-4">{{ flash()->get('error') }}</div>
                    @endif
                    @if (flash()->has('success'))
                        <div class="alert alert-success mb-4">{{ flash()->get('success') }}</div>
                    @endif

                    <form method="POST" action="{{ url('/login') }}" class="space-y-4">
                        {!! csrf_field() !!}
                        <div>
                            <label for="email" class="label">Email</label>
                            <input id="email" name="email" type="email" class="input" value="{{ old('email', '') }}" required autocomplete="email" autofocus>
                        </div>
                        <div>
                            <label for="password" class="label">Senha</label>
                            <input id="password" name="password" type="password" class="input" required autocomplete="current-password">
                        </div>
                        <button type="submit" class="btn btn-primary w-full justify-center">Entrar</button>
                    </form>
                </div>
            </div>

            <p class="mt-6 text-center text-xs text-sand-500">
                Ambiente interno · Secil Marítima
            </p>
        </div>
    </div>
</body>
</html>
