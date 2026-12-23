<!DOCTYPE html>
<html lang="pt-AO">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acesso negado · Secil Marítima</title>
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}">
</head>
<body class="bg-sand-100 text-ocean-900 antialiased">
    <main class="min-h-screen flex items-center justify-center px-4 py-12">
        <div class="w-full max-w-md text-center">
            <div class="w-14 h-14 mx-auto mb-5 rounded-xl bg-ocean-800 text-sand-100 flex items-center justify-center text-xl font-semibold">403</div>
            <h1 class="text-2xl font-semibold text-ocean-900">Acesso negado</h1>
            <p class="text-sm text-sand-500 mt-2">{{ $message ?? 'Não tem permissão para aceder a este recurso.' }}</p>
            <div class="mt-6 flex items-center justify-center gap-3">
                <a href="{{ url('/admin/dashboard') }}" class="btn btn-primary">Voltar ao painel</a>
                <form method="POST" action="{{ url('/logout') }}">
                    {!! csrf_field() !!}
                    <button type="submit" class="btn btn-ghost">Terminar sessão</button>
                </form>
            </div>
        </div>
    </main>
</body>
</html>
