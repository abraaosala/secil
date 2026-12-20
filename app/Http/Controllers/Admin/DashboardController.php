<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Infrastructure\Persistence\Eloquent\Passageiros\Bagagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passageiro;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Passagem;
use App\Infrastructure\Persistence\Eloquent\Passageiros\Reserva;
use Symfony\Component\HttpFoundation\Response;

final class DashboardController
{
    public function index(): Response
    {
        $totalPassageiros = Passageiro::query()->count();
        $reservasPendentes = Reserva::query()->where('status', 'pendente')->count();
        $reservasConfirmadas = Reserva::query()->where('status', 'confirmada')->count();
        $passagensEmitidas = Passagem::query()->where('status', 'emitida')->count();
        $passagensConfirmadas = Passagem::query()->where('status', 'confirmada')->count();
        $embarcadosHoje = Passagem::query()
            ->where('status', 'embarcado')
            ->whereDate('updated_at', date('Y-m-d'))
            ->count();
        $bagagensRegistradas = Bagagem::query()->where('status', 'registrada')->count();
        $bagagensExtraviadas = Bagagem::query()->where('status', 'extraviada')->count();

        $ultimasReservas = Reserva::query()
            ->with('passageiro')
            ->orderByDesc('data_reserva')
            ->limit(6)
            ->get();

        $ultimasPassagens = Passagem::query()
            ->with('passageiro')
            ->orderByDesc('created_at')
            ->limit(6)
            ->get();

        $stats = [
            'passageiros' => $totalPassageiros,
            'reservas_pendentes' => $reservasPendentes,
            'reservas_confirmadas' => $reservasConfirmadas,
            'passagens_emitidas' => $passagensEmitidas,
            'passagens_confirmadas' => $passagensConfirmadas,
            'embarcados_hoje' => $embarcadosHoje,
            'bagagens_registradas' => $bagagensRegistradas,
            'bagagens_extraviadas' => $bagagensExtraviadas,
        ];

        return new Response(view('admin.dashboard', [
            'stats' => $stats,
            'ultimasReservas' => $ultimasReservas,
            'ultimasPassagens' => $ultimasPassagens,
        ]));
    }
}
