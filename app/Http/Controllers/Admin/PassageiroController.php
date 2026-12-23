<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domain\Passageiros\Entities\Passageiro;
use App\Domain\Passageiros\Repositories\PassageiroRepositoryInterface;
use App\Domain\Passageiros\Services\PassageiroService;
use App\Domain\Shared\DomainException;
use App\Domain\Shared\ValueObjects\TipoDocumentoAngola;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class PassageiroController
{
    public function __construct(
        private readonly PassageiroService $service,
        private readonly PassageiroRepositoryInterface $repo,
    ) {}

    public function index(Request $request): Response
    {
        $perPage = (int) ($request->query('per_page') ?? 15);
        $search = $request->query('q');

        $passageiros = $search
            ? $this->service->buscar($search, $perPage)
            : $this->service->listar($perPage);

        return new Response(view('admin.passageiros.index', [
            'passageiros' => $passageiros,
            'search' => $search,
        ]));
    }

    public function create(): Response
    {
        return new Response(view('admin.passageiros.create'));
    }

    public function store(Request $request): Response
    {
        $validated = $request->validate([
            'nome_completo' => 'required|string|max:180',
            'data_nascimento' => 'nullable|date|before:today',
            'telefone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:180|unique:passageiros,email',
            'nacionalidade' => 'nullable|string|max:60',
            'necessidades_especiais' => 'nullable|array',
        ]);

        $passageiro = $this->service->criar(
            nomeCompleto: $validated['nome_completo'],
            dataNascimento: isset($validated['data_nascimento'])
                ? CarbonImmutable::parse($validated['data_nascimento'])
                : null,
            telefone: $validated['telefone'] ?? null,
            email: $validated['email'] ?? null,
            nacionalidade: $validated['nacionalidade'] ?? 'Angolana',
            necessidadesEspeciais: $validated['necessidades_especiais'] ?? null,
        );

        flash()->success('Passageiro criado com sucesso');

        return redirect(url('/admin/passageiros/'.$passageiro->id));
    }

    public function show(string $id): Response
    {
        $passageiro = $this->service->encontrar($id);

        if (! $passageiro) {
            abort(404, 'Passageiro não encontrado');
        }

        $documentos = $this->service->listarDocumentos($id);

        return new Response(view('admin.passageiros.show', [
            'passageiro' => $passageiro,
            'documentos' => $documentos,
        ]));
    }

    public function edit(string $id): Response
    {
        $passageiro = $this->service->encontrar($id);

        if (! $passageiro) {
            abort(404, 'Passageiro não encontrado');
        }

        return new Response(view('admin.passageiros.edit', [
            'passageiro' => $passageiro,
        ]));
    }

    public function update(Request $request, string $id): Response
    {
        $passageiro = $this->service->encontrar($id);

        if (! $passageiro) {
            abort(404, 'Passageiro não encontrado');
        }

        $validated = $request->validate([
            'nome_completo' => 'required|string|max:180',
            'data_nascimento' => 'nullable|date|before:today',
            'telefone' => 'nullable|string|max:30',
            'email' => 'nullable|email|max:180|unique:passageiros,email,'.$id,
            'nacionalidade' => 'nullable|string|max:60',
            'necessidades_especiais' => 'nullable|array',
        ]);

        $atualizado = new Passageiro(
            id: $passageiro->id,
            nomeCompleto: $validated['nome_completo'],
            dataNascimento: isset($validated['data_nascimento'])
                ? CarbonImmutable::parse($validated['data_nascimento'])
                : null,
            telefone: $validated['telefone'] ?? null,
            email: $validated['email'] ?? null,
            nacionalidade: $validated['nacionalidade'] ?? 'Angolana',
            necessidadesEspeciaisJson: $validated['necessidades_especiais'] ?? null,
            createdAt: $passageiro->createdAt,
            updatedAt: CarbonImmutable::now(),
        );

        $this->service->atualizar($atualizado);

        flash()->success('Passageiro atualizado com sucesso');

        return redirect(url('/admin/passageiros/'.$id));
    }

    public function destroy(string $id): Response
    {
        $passageiro = $this->service->encontrar($id);

        if (! $passageiro) {
            abort(404, 'Passageiro não encontrado');
        }

        $this->service->deletar($id);

        flash()->success('Passageiro removido com sucesso');

        return redirect(url('/admin/passageiros'));
    }

    public function adicionarDocumento(Request $request, string $id): Response
    {
        $passageiro = $this->service->encontrar($id);

        if (! $passageiro) {
            abort(404, 'Passageiro não encontrado');
        }

        $validated = $request->validate([
            'tipo' => 'required|in:bi,passaporte,nif,carta_conducao,outro',
            'numero' => 'required|string|max:60',
            'data_emissao' => 'nullable|date',
            'data_validade' => 'nullable|date|after_or_equal:data_emissao',
            'orgao_emissor' => 'nullable|string|max:120',
            'arquivo' => 'nullable|file|max:5120|mimes:pdf,jpg,jpeg,png',
        ]);

        $tipo = TipoDocumentoAngola::tryFrom($validated['tipo']) ?? TipoDocumentoAngola::BI;

        $arquivoPath = null;
        if ($request->hasFile('arquivo')) {
            $arquivo = $request->file('arquivo');
            $extensoesPermitidas = [
                'pdf' => 'application/pdf',
                'jpg' => 'image/jpeg',
                'jpeg' => 'image/jpeg',
                'png' => 'image/png',
            ];

            $extensao = strtolower((string) $arquivo->getClientOriginalExtension());
            $mimeReal = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($arquivo->getRealPath() ?: '');

            if (! isset($extensoesPermitidas[$extensao]) || $extensoesPermitidas[$extensao] !== $mimeReal) {
                flash()->error('Tipo de ficheiro não permitido. Envie apenas PDF, JPG ou PNG.');

                return back();
            }

            $idSeguro = preg_replace('/[^0-9A-Za-z_-]/', '', $id) ?: 'desconhecido';
            $diretorio = __DIR__.'/../../../../storage/app/documentos/passageiros/'.$idSeguro;
            if (! is_dir($diretorio) && ! mkdir($diretorio, 0750, true) && ! is_dir($diretorio)) {
                throw new RuntimeException('Não foi possível criar o diretório de documentos.');
            }

            $nomeSeguro = bin2hex(random_bytes(16)).'.'.$extensao;
            $arquivo->move($diretorio, $nomeSeguro);
            $arquivoPath = 'documentos/passageiros/'.$idSeguro.'/'.$nomeSeguro;
        }

        try {
            $this->service->adicionarDocumento(
                passageiroId: $id,
                tipo: $tipo,
                numero: $validated['numero'],
                dataEmissao: isset($validated['data_emissao'])
                    ? CarbonImmutable::parse($validated['data_emissao'])
                    : null,
                dataValidade: isset($validated['data_validade'])
                    ? CarbonImmutable::parse($validated['data_validade'])
                    : null,
                orgaoEmissor: $validated['orgao_emissor'] ?? null,
                arquivoPath: $arquivoPath,
            );

            flash()->success('Documento adicionado com sucesso');

            return redirect(url('/admin/passageiros/'.$id));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }

    public function verificarDocumento(string $passageiroId, string $documentoId): Response
    {
        try {
            $this->service->verificarDocumento($documentoId);

            flash()->success('Documento verificado com sucesso');

            return redirect(url('/admin/passageiros/'.$passageiroId));
        } catch (DomainException $e) {
            flash()->error($e->getMessage());

            return back();
        }
    }
}
