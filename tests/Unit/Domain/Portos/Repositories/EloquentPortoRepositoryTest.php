<?php

declare(strict_types=1);

use App\Domain\Portos\Repositories\EloquentPortoRepository;
use App\Domain\Portos\Repositories\PortoRepositoryInterface;
use App\Infrastructure\Persistence\Eloquent\Porto;
use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Eloquent\ModelNotFoundException;

uses()->beforeEach(function () {
    // Create test data — usar delete() em vez de truncate() porque
    // a tabela viagens referencia portos por FK (MySQL bloqueia TRUNCATE)
    Porto::query()->delete();
    Manager::statement('ALTER TABLE portos AUTO_INCREMENT = 1');

    Porto::create([
        'codigo_un_locode' => 'AOLAD',
        'nome' => 'Porto de Luanda',
        'cidade' => 'Luanda',
        'provincia' => 'Luanda',
        'latitude' => -8.8383,
        'longitude' => 13.2344,
        'terminal_passageiros' => true,
        'terminal_carga' => true,
        'ativo' => true,
    ]);

    Porto::create([
        'codigo_un_locode' => 'AOLOB',
        'nome' => 'Porto do Lobito',
        'cidade' => 'Lobito',
        'provincia' => 'Benguela',
        'latitude' => -12.3622,
        'longitude' => 13.5350,
        'terminal_passageiros' => true,
        'terminal_carga' => true,
        'ativo' => true,
    ]);

    Porto::create([
        'codigo_un_locode' => 'AOCAB',
        'nome' => 'Porto de Cabinda',
        'cidade' => 'Cabinda',
        'provincia' => 'Cabinda',
        'latitude' => -5.5560,
        'longitude' => 12.1958,
        'terminal_passageiros' => true,
        'terminal_carga' => true,
        'ativo' => false, // Inativo
    ]);

    $this->repository = new EloquentPortoRepository;
});

test('implementa PortoRepositoryInterface', function () {
    expect($this->repository)->toBeInstanceOf(PortoRepositoryInterface::class);
});

test('retorna todos os portos ordenados por nome', function () {
    $portos = $this->repository->all();

    expect($portos)->toHaveCount(3);
    expect($portos->first()->nome)->toBe('Porto de Cabinda');
});

test('retorna apenas portos ativos', function () {
    $portos = $this->repository->allAtivos();

    expect($portos)->toHaveCount(2);
    expect($portos->every(fn ($p) => $p->ativo === true))->toBeTrue();
});

test('encontra porto por ID', function () {
    $porto = $this->repository->findById(1);

    expect($porto)->not->toBeNull();
    expect($porto->codigo_un_locode)->toBe('AOLAD');
});

test('retorna null para ID inexistente', function () {
    $porto = $this->repository->findById(999);

    expect($porto)->toBeNull();
});

test('encontra porto por codigo UN/LOCODE', function () {
    $porto = $this->repository->findByCodigoUnLocode('AOLAD');

    expect($porto)->not->toBeNull();
    expect($porto->nome)->toBe('Porto de Luanda');
});

test('retorna null para codigo UN/LOCODE inexistente', function () {
    $porto = $this->repository->findByCodigoUnLocode('INEXISTENTE');

    expect($porto)->toBeNull();
});

test('findOrFailByCodigoUnLocode lança exception para inexistente', function () {
    $this->repository->findOrFailByCodigoUnLocode('INEXISTENTE');
})->throws(ModelNotFoundException::class);

test('cria novo porto', function () {
    $porto = $this->repository->create([
        'codigo_un_locode' => 'AOTST',
        'nome' => 'Porto Teste',
        'cidade' => 'Teste',
        'provincia' => 'Teste',
        'terminal_passageiros' => true,
        'terminal_carga' => false,
        'ativo' => true,
    ]);

    expect($porto->id)->not->toBeNull();
    expect($porto->codigo_un_locode)->toBe('AOTST');
});

test('atualiza porto existente', function () {
    $result = $this->repository->update(1, ['nome' => 'Porto de Luanda Atualizado']);

    expect($result)->toBeTrue();
    expect($this->repository->findById(1)->nome)->toBe('Porto de Luanda Atualizado');
});

test('retorna false ao atualizar ID inexistente', function () {
    $result = $this->repository->update(999, ['nome' => 'Inexistente']);

    expect($result)->toBeFalse();
});

test('deleta porto existente', function () {
    $criado = $this->repository->create([
        'codigo_un_locode' => 'AODEL',
        'nome' => 'Porto para Eliminacao',
        'cidade' => 'Luanda',
        'provincia' => 'Luanda',
        'latitude' => -8.8383,
        'longitude' => 13.2344,
        'terminal_passageiros' => true,
        'terminal_carga' => false,
        'ativo' => true,
    ]);

    $result = $this->repository->delete($criado->id);

    expect($result)->toBeTrue();
    expect($this->repository->findById($criado->id))->toBeNull();
});

test('retorna false ao deletar ID inexistente', function () {
    $result = $this->repository->delete(999);

    expect($result)->toBeFalse();
});

test('busca portos por termo', function () {
    $resultados = $this->repository->search('Luanda');

    expect($resultados)->toHaveCount(1);
    expect($resultados->first()->nome)->toBe('Porto de Luanda');
});

test('busca por cidade', function () {
    $resultados = $this->repository->search('Lobito');

    expect($resultados)->toHaveCount(1);
    expect($resultados->first()->cidade)->toBe('Lobito');
});

test('busca por codigo UN/LOCODE', function () {
    $resultados = $this->repository->search('AOLAD');

    expect($resultados)->toHaveCount(1);
    expect($resultados->first()->codigo_un_locode)->toBe('AOLAD');
});

test('busca case insensitive', function () {
    $resultados = $this->repository->search('luanda');

    expect($resultados)->toHaveCount(1);
});
