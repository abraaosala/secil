<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Repositories;

use App\Domain\Checkin\Entities\AlertaOperacional;
use App\Domain\Shared\Enums\TipoAlertaOperacional;
use App\Infrastructure\Persistence\Eloquent\Checkin\AlertaOperacional as EloquentAlerta;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class EloquentAlertaOperacionalRepository implements AlertaOperacionalRepositoryInterface
{
    public function create(AlertaOperacional $alerta): AlertaOperacional
    {
        $model = EloquentAlerta::create([
            'tipo' => $alerta->tipo->value,
            'severidade' => $alerta->severidade,
            'status' => $alerta->status,
            'viagem_id' => $alerta->viagemId,
            'passagem_id' => $alerta->passagemId,
            'relatorio_id' => $alerta->relatorioId,
            'titulo' => $alerta->titulo,
            'mensagem' => $alerta->mensagem,
            'resolvida_em' => $alerta->resolvidaEm,
            'resolvida_por' => $alerta->resolvidaPor,
        ]);

        return $this->toEntity($model->fresh());
    }

    public function findAberta(
        TipoAlertaOperacional $tipo,
        ?string $viagemId = null,
        ?string $passagemId = null,
        ?string $relatorioId = null,
    ): ?AlertaOperacional {
        $query = EloquentAlerta::query()
            ->where('tipo', $tipo->value)
            ->where('status', 'aberta');

        if ($viagemId !== null) {
            $query->where('viagem_id', $viagemId);
        } else {
            $query->whereNull('viagem_id');
        }

        if ($passagemId !== null) {
            $query->where('passagem_id', $passagemId);
        } else {
            $query->whereNull('passagem_id');
        }

        if ($relatorioId !== null) {
            $query->where('relatorio_id', $relatorioId);
        } else {
            $query->whereNull('relatorio_id');
        }

        $model = $query->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function findById(string $id): ?AlertaOperacional
    {
        $model = EloquentAlerta::query()->with(['viagem', 'relatorio'])->find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function listar(array $filtros = [], int $limite = 200): Collection
    {
        $query = EloquentAlerta::query()
            ->with(['viagem', 'relatorio'])
            ->orderByRaw("CASE status WHEN 'aberta' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->orderByDesc('id');

        if (! empty($filtros['status'])) {
            $query->where('status', $filtros['status']);
        }

        if (! empty($filtros['tipo'])) {
            $query->where('tipo', $filtros['tipo']);
        }

        if (! empty($filtros['viagem_id'])) {
            $query->where('viagem_id', $filtros['viagem_id']);
        }

        return $query->limit($limite)->get()->map(fn ($m) => $this->toEntity($m));
    }

    public function resolver(string $id, string $resolvidaPor): ?AlertaOperacional
    {
        $model = EloquentAlerta::find($id);

        if (! $model) {
            return null;
        }

        $model->update([
            'status' => 'resolvida',
            'resolvida_em' => new CarbonImmutable,
            'resolvida_por' => mb_substr($resolvidaPor, 0, 180),
        ]);

        return $this->toEntity($model->fresh());
    }

    private function toEntity(EloquentAlerta $model): AlertaOperacional
    {
        return new AlertaOperacional(
            id: (string) $model->id,
            tipo: TipoAlertaOperacional::tryFrom((string) $model->tipo) ?? TipoAlertaOperacional::RELATORIO_PENDENTE,
            severidade: (string) $model->severidade,
            status: (string) $model->status,
            viagemId: $model->viagem_id !== null ? (string) $model->viagem_id : null,
            passagemId: $model->passagem_id !== null ? (string) $model->passagem_id : null,
            relatorioId: $model->relatorio_id !== null ? (string) $model->relatorio_id : null,
            titulo: (string) $model->titulo,
            mensagem: $model->mensagem,
            resolvidaEm: $model->resolvida_em ? CarbonImmutable::parse($model->resolvida_em) : null,
            resolvidaPor: $model->resolvida_por,
            createdAt: $model->created_at ? CarbonImmutable::parse($model->created_at) : null,
            updatedAt: $model->updated_at ? CarbonImmutable::parse($model->updated_at) : null,
        );
    }
}
