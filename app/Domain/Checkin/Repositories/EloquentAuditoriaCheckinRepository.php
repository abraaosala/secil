<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Repositories;

use App\Domain\Checkin\Entities\AuditoriaCheckin;
use App\Domain\Shared\Enums\AcaoAuditoria;
use App\Infrastructure\Persistence\Eloquent\Checkin\AuditoriaCheckin as EloquentAuditoria;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class EloquentAuditoriaCheckinRepository implements AuditoriaCheckinRepositoryInterface
{
    public function create(AuditoriaCheckin $auditoria): AuditoriaCheckin
    {
        $model = EloquentAuditoria::create([
            'passagem_id' => $auditoria->passagemId,
            'viagem_id' => $auditoria->viagemId,
            'acao' => $auditoria->acao->value,
            'origem' => $auditoria->origem,
            'terminal' => $auditoria->terminal,
            'usuario_id' => $auditoria->usuarioId,
            'operador' => $auditoria->operador,
            'status_anterior' => $auditoria->statusAnterior,
            'status_novo' => $auditoria->statusNovo,
            'documento_id' => $auditoria->documentoId,
            'motivo' => $auditoria->motivo,
            'ip' => $auditoria->ip,
            'metadata_json' => $auditoria->metadata !== null
                ? json_encode($auditoria->metadata, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                : null,
            'ocorrido_em' => $auditoria->ocorridoEm ?? new CarbonImmutable,
        ]);

        return $this->toEntity($model->fresh());
    }

    public function findByPassagem(string $passagemId, int $limite = 100): Collection
    {
        return EloquentAuditoria::query()
            ->where('passagem_id', $passagemId)
            ->orderByDesc('ocorrido_em')
            ->orderByDesc('id')
            ->limit($limite)
            ->get()
            ->map(fn ($m) => $this->toEntity($m));
    }

    public function findByViagem(string $viagemId, int $limite = 200): Collection
    {
        return EloquentAuditoria::query()
            ->where('viagem_id', $viagemId)
            ->orderByDesc('ocorrido_em')
            ->orderByDesc('id')
            ->limit($limite)
            ->get()
            ->map(fn ($m) => $this->toEntity($m));
    }

    public function search(array $filtros = [], int $limite = 200): Collection
    {
        $query = EloquentAuditoria::query()
            ->with(['passagem.passageiro', 'viagem'])
            ->orderByDesc('ocorrido_em')
            ->orderByDesc('id');

        if (! empty($filtros['passagem_id'])) {
            $query->where('passagem_id', $filtros['passagem_id']);
        }

        if (! empty($filtros['viagem_id'])) {
            $query->where('viagem_id', $filtros['viagem_id']);
        }

        if (! empty($filtros['acao'])) {
            $query->where('acao', $filtros['acao']);
        }

        if (! empty($filtros['terminal'])) {
            $query->where('terminal', 'like', '%'.$filtros['terminal'].'%');
        }

        if (! empty($filtros['origem'])) {
            $query->where('origem', $filtros['origem']);
        }

        if (! empty($filtros['de'])) {
            $query->whereDate('ocorrido_em', '>=', $filtros['de']);
        }

        if (! empty($filtros['ate'])) {
            $query->whereDate('ocorrido_em', '<=', $filtros['ate']);
        }

        return $query->limit($limite)->get()->map(fn ($m) => $this->toEntity($m));
    }

    private function toEntity(EloquentAuditoria $model): AuditoriaCheckin
    {
        $metadata = null;
        if (is_string($model->metadata_json) && $model->metadata_json !== '') {
            $decoded = json_decode($model->metadata_json, true);
            if (is_array($decoded)) {
                $metadata = $decoded;
            }
        }

        return new AuditoriaCheckin(
            id: (string) $model->id,
            passagemId: (string) $model->passagem_id,
            viagemId: $model->viagem_id !== null ? (string) $model->viagem_id : null,
            acao: AcaoAuditoria::tryFrom((string) $model->acao) ?? AcaoAuditoria::CHECKIN,
            origem: (string) $model->origem,
            terminal: $model->terminal,
            usuarioId: $model->usuario_id !== null ? (string) $model->usuario_id : null,
            operador: $model->operador,
            statusAnterior: $model->status_anterior,
            statusNovo: $model->status_novo,
            documentoId: $model->documento_id !== null ? (string) $model->documento_id : null,
            motivo: $model->motivo,
            ip: $model->ip,
            metadata: $metadata,
            ocorridoEm: $model->ocorrido_em ? CarbonImmutable::parse($model->ocorrido_em) : null,
            createdAt: $model->created_at ? CarbonImmutable::parse($model->created_at) : null,
            updatedAt: $model->updated_at ? CarbonImmutable::parse($model->updated_at) : null,
        );
    }
}
