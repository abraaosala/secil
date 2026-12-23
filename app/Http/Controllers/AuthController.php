<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Auth\Services\AuthService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthController
{
    public function __construct(
        private readonly AuthService $authService,
    ) {}

    public function showLogin(): Response
    {
        return new Response(view('auth.login'));
    }

    public function login(Request $request): Response
    {
        $email = trim((string) $request->input('email', ''));
        $password = (string) $request->input('password', '');

        if (empty($email) || empty($password)) {
            flash()->error('Email e senha são obrigatórios');

            return back();
        }

        $user = $this->authService->login($email, $password);

        if (! $user) {
            flash()->error('Credenciais inválidas');

            return back();
        }

        session()->regenerate();
        csrf()->regenerate();

        session()->set('user_id', $user->id);
        session()->set('user_name', $user->name);
        session()->set('user_email', $user->email);

        flash()->success('Login realizado com sucesso');

        return redirect(url('/admin'));
    }

    public function logout(): Response
    {
        session()->destroy();

        return redirect(url('/login'));
    }
}
