<?php

declare(strict_types=1);

uses()->group('feature', 'dashboard');

beforeEach(fn () => fase7BeforeEach());
afterEach(fn () => fase7Cleanup());

it('renders the operational dashboard with KPIs, charts and 60s auto-refresh under 2s', function (): void {
    fase7SeedOperacao();

    $inicio = microtime(true);
    $response = fase7Dispatch('GET', '/admin/dashboard');
    $duracao = microtime(true) - $inicio;
    $html = (string) $response->getContent();

    expect($response->getStatusCode())->toBe(200)
        ->and($duracao)->toBeLessThan(2.0)
        ->and($html)->toContain('A bordo agora')
        ->and($html)->toContain('Certificados a vencer')
        ->and($html)->toContain('Taxa de no-show')
        ->and($html)->toContain('chart.js@4.4.7')
        ->and($html)->toContain('setInterval')
        ->and($html)->toContain('60000')
        ->and($html)->toContain('chartOcupacao7')
        ->and($html)->toContain('dashboardCharts')
        ->and($html)->not->toContain('this.charts[id]');

    $atalho = fase7Dispatch('GET', '/dashboard');
    expect($atalho->getStatusCode())->toBe(200)
        ->and((string) $atalho->getContent())->toContain('Dashboard operacional');
});

it('exposes live dashboard metrics and chart series as JSON', function (): void {
    fase7SeedOperacao();

    $response = fase7Dispatch('GET', '/admin/dashboard/data', [], ['Accept' => 'application/json']);
    $payload = json_decode((string) $response->getContent(), true);

    expect($response->getStatusCode())->toBe(200)
        ->and($response->headers->get('Content-Type'))->toContain('application/json')
        ->and($payload['ok'])->toBeTrue();

    $data = $payload['data'];

    expect($data['a_bordo_agora'])->toBeGreaterThanOrEqual(1)
        ->and($data['certificados']['ate_5'])->toBeGreaterThanOrEqual(1)
        ->and($data['certificados']['ate_15'])->toBeGreaterThanOrEqual(2)
        ->and($data['certificados']['ate_30'])->toBeGreaterThanOrEqual(3)
        ->and($data['certificados']['vencidos'])->toBeGreaterThanOrEqual(1)
        ->and($data['no_show']['total'])->toBeGreaterThanOrEqual(1)
        ->and($data['no_show']['rate'])->toBeGreaterThan(0.0)
        ->and($data['receita']['dia'])->toBeGreaterThanOrEqual(1500000)
        ->and($data['receita']['mes'])->toBeGreaterThanOrEqual($data['receita']['dia'])
        ->and($data['series']['ocupacao_7_dias']['labels'])->toHaveCount(7)
        ->and($data['series']['ocupacao_7_dias']['values'])->toHaveCount(7)
        ->and($data['series']['receita_30_dias']['labels'])->toHaveCount(30)
        ->and($data['series']['receita_30_dias']['values'])->toHaveCount(30)
        ->and($data['series']['no_show_por_rota']['labels'])->toContain('Porto de Luanda → Porto do Lobito');

    $viagem = collect($data['ocupacao_por_viagem'])->firstWhere('codigo', 'F7-VG-001');
    expect($viagem)->not->toBeNull()
        ->and($viagem['capacidade'])->toBe(100)
        ->and($viagem['embarcados'])->toBeGreaterThanOrEqual(1)
        ->and($viagem['percentual'])->toBeGreaterThan(0.0);
});

it('enforces authentication on dashboard and live data endpoint', function (): void {
    $_SESSION = [];

    expect(fase7Dispatch('GET', '/admin/dashboard')->getStatusCode())->toBe(302)
        ->and(fase7Dispatch('GET', '/dashboard')->getStatusCode())->toBe(302)
        ->and(fase7Dispatch('GET', '/admin/dashboard/data')->getStatusCode())->toBe(302);
});
