<?php

declare(strict_types=1);

namespace App\Domain\Checkin\Repositories;

use App\Domain\Checkin\Entities\RelatorioBordo;
use App\Domain\Shared\Enums\StatusRelatorioBordo;
use App\Infrastructure\Persistence\Eloquent\Checkin\RelatorioBordo as EloquentRelatorio;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final class EloquentRelatorioBordoRepository implements RelatorioBordoRepositoryInterface
{
    public function create(RelatorioBordo $relatorio): RelatorioBordo
    {
        $model = EloquentRelatorio::create([
            'viagem_id' => $relatorio->viagemId,
            'codigo' => $relatorio->codigo,
            'versao' => $relatorio->versao,
            'status' => $relatorio->status->value,
            'payload_json' => RelatorioBordo::payloadParaJson($relatorio->payload),
            'hash_sha256' => $relatorio->hashSha256,
            'assinatura_sha256' => $relatorio->assinaturaSha256,
            'gerado_por' => $relatorio->geradoPor,
            'gerado_em' => $relatorio->geradoEm ?? new CarbonImmutable,
            'enviado_em' => $relatorio->enviadoEm,
            'protocolo_inamar' => $relatorio->protocoloInamar,
            'resposta_inamar' => $relatorio->respostaInamar,
            'erro_envio' => $relatorio->erroEnvio,
        ]);

        return $this->toEntity($model->fresh());
    }

    public function update(RelatorioBordo $relatorio): RelatorioBordo
    {
        $model = EloquentRelatorio::findOrFail($relatorio->id);
        $model->update([
            'status' => $relatorio->status->value,
            'enviado_em' => $relatorio->enviadoEm,
            'protocolo_inamar' => $relatorio->protocoloInamar,
            'resposta_inamar' => $relatorio->respostaInamar,
            'erro_envio' => $relatorio->erroEnvio,
        ]);

        return $this->toEntity($model->fresh());
    }

    public function findById(string $id): ?RelatorioBordo
    {
        $model = EloquentRelatorio::query()->with('viagem')->find($id);

        return $model ? $this->toEntity($model) : null;
    }

    public function ultimoPorViagem(string $viagemId): ?RelatorioBordo
    {
        $model = EloquentRelatorio::query()
            ->where('viagem_id', $viagemId)
            ->orderByDesc('versao')
            ->orderByDesc('id')
            ->first();

        return $model ? $this->toEntity($model) : null;
    }

    public function porViagem(string $viagemId): Collection
    {
        return EloquentRelatorio::query()
            ->where('viagem_id', $viagemId)
            ->orderByDesc('versao')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($m) => $this->toEntity($m));
    }

    public function search(array $filtros = [], int $limite = 200): Collection
    {
        $query = EloquentRelatorio::query()
            ->with('viagem')
            ->orderByDesc('gerado_em')
            ->orderByDesc('id');

        if (! empty($filtros['viagem_id'])) {
            $query->where('viagem_id', $filtros['viagem_id']);
        }

        if (! empty($filtros['status'])) {
            $query->where('status', $filtros['status']);
        }

        if (! empty($filtros['codigo'])) {
            $query->where('codigo', 'like', '%'.$filtros['codigo'].'%');
        }

        return $query->limit($limite)->get()->map(fn ($m) => $this->toEntity($m));
    }

    private function toEntity(EloquentRelatorio $model): RelatorioBordo
    {
        $payload = [];
        if (is_string($model->payload_json) && $model->payload_json !== '') {
            $decoded = json_decode($model->payload_json, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }

        return new RelatorioBordo(
            id: (string) $model->id,
            viagemId: (string) $model->viagem_id,
            codigo: (string) $model->codigo,
            versao: (int) $model->versao,
            status: StatusRelatorioBordo::tryFrom((string) $model->status) ?? StatusRelatorioBordo::PENDENTE,
            payload: $payload,
            hashSha256: (string) $model->hash_sha256,
            assinaturaSha256: (string) $model->assinatura_sha256,
            geradoPor: $model->gerado_por,
            geradoEm: $model->gerado_em ? CarbonImmutable::parse($model->gerado_em) : null,
            enviadoEm: $model->enviado_em ? CarbonImmutable::parse($model->enviado_em) : null,
            protocoloInamar: $model->protocolo_inamar,
            respostaInamar: $model->resposta_inamar,
            erroEnvio: $model->erro_envio,
            createdAt: $model->created_at ? CarbonImmutable::parse($model->created_at) : null,
            updatedAt: $model->updated_at ? CarbonImmutable::parse($model->updated_at) : null,
        );
    }
}
