<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Relatorios\Services\DashboardService;
use Symfony\Component\HttpFoundation\Response;

final class DashboardController
{
    public function __construct(
        private readonly DashboardService $dashboardService = new DashboardService,
    ) {}

    public function index(): Response
    {
        $metricas = $this->dashboardService->metricas();

        return new Response(view('admin.dashboard', [
            'm' => $metricas,
        ]));
    }

    public function data(): Response
    {
        $metricas = $this->dashboardService->metricas();

        return new Response(json_encode([
            'ok' => true,
            'data' => $metricas,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Cache-Control' => 'no-store',
        ]);
    }
}
