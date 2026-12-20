# Spec: Secil Marítima — Logística de Passageiros, Navios e Check-in/out (Angola)

## Objective

Construir o **core operacional** da Secil Marítima (Angola) para gerir:
1. **Logística de passageiros** — reservas, check-in/out, bagagem, documentos, necessidades especiais
2. **Gerenciamento de navios** — frota, manutenção, documentos, certificados, posição, capacidade
3. **Check-in / Check-out** — embarque/desembarque de **passageiros** (foco principal) e tripulação mínima

**Contexto:** Angola — moeda **Kwanza (AOA)**, documentos **BI / Passaporte / NIF**, autoridade marítima **INAMAR**, portos **Luanda, Lobito, Cabinda, Soyo, Namibe, Porto Amboim, Kapossoca, Mussulo**.
**Usuários-alvo:** Operações (terminal managers), Balcão check-in, Capitães/Oficiais, Atendimento ao cliente
**Sucesso:** Sistema substitui planilhas/processos manuais atuais; rastreabilidade total de quem está a bordo em cada momento; check-in ágil (QR/biometria); relatório de bordo oficial automático (padrão INAMAR); alertas de no-show e capacidade.

---

## Tech Stack

| Camada | Tecnologia | Versão |
|--------|------------|--------|
| PHP | PHP | ^8.4 |
| Framework | Illuminate Components (soltos) | ^10.x |
| Template | BladeOne (eftec/bladeone) | ^4.9 |
| DB | MySQL | 8.0+ |
| Migrations | Phinx | ^0.13 |
| Frontend | Vite + Tailwind + Alpine | ^8.1 / ^3.4 / ^3.15 |
| Console | Sala Console (Symfony) | ^1.0 |
| Testes | Pest | ^2.0 |
| Lint | Laravel Pint | preset: laravel |

**Arquitetura:** Modular por domínio (DDD-lite) — `app/Domain/{Passageiros,Navios,Viagens,Checkin}` + `app/Infrastructure` + `app/Http/Controllers`.

---

## Commands

```bash
# Desenvolvimento
php console serve                    # PHP -S + Vite watch
npm run dev                          # Vite build --watch (já incluído no serve)

# Banco
php console migrate                  # Roda migrations pendentes
php console migrate:status           # Status
php console rollback                 # Reverte última
php console db:create                # Cria DB secil
php console db:drop                  # Drop DB secil
php console seed:run                 # Roda seeders

# Geração
php console make:migration <nome>    # Cria migration Phinx
php console make:model <Nome>        # Cria Model Eloquent
php console make:controller <Nome>   # Cria Controller
php console make:service <Nome>      # Cria Service
php console make:repository <Nome>   # Cria Repository
php console make:view <nome>         # Cria View Blade

# Qualidade
composer pint                        # Laravel Pint (PSR-12)
composer pint --test                 # Apenas valida
composer pest                        # Roda testes
composer pest --coverage             # Com coverage
```

---

## Project Structure

```
app/
├── Domain/
│   ├── Passageiros/          # Logística de passageiros (FOCO PRINCIPAL)
│   │   ├── Entities/         # Passageiro, Reserva, Passagem, Bagagem, DocumentoPax, NecessidadeEspecial
│   │   ├── Repositories/     # PassageiroRepository, ReservaRepository, PassagemRepository...
│   │   ├── Services/         # PassageiroService, CheckinPassageiroService, BagagemService
│   │   └── Events/           # PassageiroEmbarcou, PassageiroDesembarcou, NoShowDetectado
│   ├── Navios/               # Gerenciamento de navios
│   │   ├── Entities/         # Navio, DocumentoNavio, Manutencao, Posicao, Cabine, Assento
│   │   ├── Repositories/
│   │   ├── Services/         # NavioService, ManutencaoService, CapacidadeService
│   │   └── Events/           # DocumentoVencendo, ManutencaoAtrasada, CapacidadeExcedida
│   ├── Viagens/              # Viagens/Rotas/Partidas
│   │   ├── Entities/         # Rota, Viagem, Partida, EscalaPorto, Tarifa
│   │   ├── Repositories/
│   │   └── Services/         # ViagemService, TarifaService
│   ├── TripulacaoMinima/     # Tripulação mínima para validação check-in (não RH completo)
│   │   ├── Entities/         # Tripulante, Certificado, Escala
│   │   ├── Repositories/
│   │   └── Services/         # ValidacaoTripulacaoService
│   └── Checkin/              # Check-in/out unificado
│       ├── Entities/         # Checkin (passageiro/tripulante+partida), Checkout, RelatorioBordo
│       ├── Repositories/
│       ├── Services/         # CheckinService, RelatorioBordoService, EmbarqueService
│       └── Events/           # CheckinRealizado, CheckoutRealizado, RelatorioBordoGerado
├── Infrastructure/
│   ├── Persistence/Eloquent/ # Models Eloquent
│   └── Http/Controllers/     # Controllers (Resource + API)
├── Http/Controllers/         # Controllers web (admin/backoffice + terminal check-in)
├── Core/View/BladeFactory.php
└── Helpers/helpers.php

database/
├── migrations/               # Phinx migrations (creation order)
└── seeds/                    # Seeders (dados base: portos Angola, navios, cabines, tarifas AOA)

resources/
├── views/
│   ├── layouts/app.blade.php
│   ├── passageiros/          # CRUD passageiros, reservas, passagens, bagagem
│   ├── navios/               # CRUD navios, cabines, manutenções, documentos
│   ├── viagens/              # Rotas, viagens, partidas, escalas, tarifas
│   ├── checkin/              # Terminal check-in (touch/QR), relatório de bordo
│   └── tripulacao/           # Mínimo: lista tripulação, certificados, escalas
├── js/app.js                 # Alpine + componentes (terminal check-in otimizado)
└── css/app.css               # Tailwind

config/
├── app.php
├── database.php
└── view.php

tests/
├── Unit/                     # Domain services, entities
├── Feature/                  # HTTP controllers, API, terminais check-in
└── Pest.php
```

---

## Code Style

```php
<?php

declare(strict_types=1);

namespace App\Domain\Passageiros\Services;

use App\Domain\Passageiros\Entities\Passageiro;
use App\Domain\Passageiros\Entities\Passagem;
use App\Domain\Passageiros\Repositories\PassagemRepository;
use App\Domain\Passageiros\ValueObjects\TipoDocumentoAngola;
use App\Domain\Viagens\Entities\Partida;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

final readonly class CheckinPassageiroService
{
    public function __construct(
        private PassagemRepository $passagemRepository
    ) {}

    public function realizarCheckin(
        int $passagemId,
        int $partidaId,
        CarbonImmutable $dataHoraCheckin,
        string $metodo, // 'qr', 'manual', 'biometria', 'totem'
        ?array $bagagens = null,
        ?string $observacoes = null
    ): Passageiro {
        $passagem = $this->passagemRepository->findWithPassageiroOrFail($passagemId);
        $this->validarPassagemParaPartida($passagem, $partidaId);
        $this->validarCapacidadeNavio($partidaId);
        $this->validarDocumentosAngola($passagem->passageiro, $partidaId);

        return $passagem->realizarCheckin($partidaId, $dataHoraCheckin, $metodo, $bagagens, $observacoes);
    }

    private function validarPassagemParaPartida(Passagem $passagem, int $partidaId): void
    {
        if ($passagem->partida_id !== $partidaId) {
            throw new DomainException('Passagem não pertence a esta partida');
        }
        if ($passagem->status === 'embarcado') {
            throw new DomainException('Passageiro já fez check-in');
        }
        if ($passagem->status === 'cancelado') {
            throw new DomainException('Passagem cancelada');
        }
    }

    private function validarCapacidadeNavio(int $partidaId): void
    {
        // Verifica se navio ainda tem vagas (passageiros + tripulação)
    }

    private function validarDocumentosAngola(Passageiro $passageiro, int $partidaId): void
    {
        // Valida BI/Passaporte válido, NIF se necessário, visto se rota internacional
    }
}
```

**Convenções:**
- `declare(strict_types=1);` obrigatório
- `readonly` classes para Services/Entities imutáveis
- `final` por padrão
- Type hints em tudo (params, return, props)
- Value Objects para conceitos de domínio (TipoDocumentoAngola, NumeroAssento, CodigoReserva, ImoNumber, ValorAOA)
- Exceptions de domínio (`DomainException`) > retornos silenciosos
- PSR-12 via Laravel Pint (`composer pint --test` antes de commit)
- **Moeda:** `ValorAOA` value object (inteiro em centavos/kwanza) — nunca float para dinheiro
- **Datas:** `CarbonImmutable` com timezone `Africa/Luanda`

---

## Testing Strategy

| Nível | Framework | Onde | Cobertura alvo |
|-------|-----------|------|----------------|
| Unit | Pest | `tests/Unit/` | 90%+ domain services, value objects, repositories (mockados) |
| Feature | Pest | `tests/Feature/` | 80%+ controllers, API endpoints, terminais check-in, integração DB |
| Browser | DevTools MCP | Manual/CI | Fluxos críticos: check-in passageiro (QR/totem), embarque, relatório de bordo |

**Estrutura testes:**
```php
// tests/Unit/Domain/Passageiros/Services/CheckinPassageiroServiceTest.php
test('checkin valida passagem e capacidade antes de confirmar', function () {
    $passagem = Passagem::factory()->confirmada()->create();
    $service = new CheckinPassageiroService($repo);
    
    $result = $service->realizarCheckin($passagem->id, $partidaId, $dataHora, 'qr');
    
    expect($result->estaEmbarcado())->toBeTrue();
    expect($passagem->fresh()->status)->toBe('embarcado');
});

test('rejeita checkin se passageiro já embarcou', function () {
    $passagem = Passagem::factory()->embarcada()->create();
    
    $service->realizarCheckin(...)
})->throws(DomainException::class, 'Passageiro já fez check-in');

test('rejeita checkin se navio lotado', function () {
    $partida = Partida::factory()->lotada()->create();
    $passagem = Passagem::factory()->confirmada()->partida($partida)->create();
    
    $service->realizarCheckin(...)
})->throws(DomainException::class, 'Capacidade máxima atingida');

test('valida BI angolano no checkin', function () {
    $passageiro = Passageiro::factory()->comBIValido()->create();
    $passagem = Passagem::factory()->confirmada()->passageiro($passageiro)->create();
    
    $service->realizarCheckin($passagem->id, $partidaId, $dataHora, 'qr');
    
    expect($passagem->fresh()->status)->toBe('embarcado');
});

test('rejeita checkin se BI vencido', function () {
    $passageiro = Passageiro::factory()->comBIVencido()->create();
    $passagem = Passagem::factory()->confirmada()->passageiro($passageiro)->create();
    
    $service->realizarCheckin(...)
})->throws(DomainException::class, 'Bilhete de Identidade vencido');
```

**Comando:** `composer pest --parallel --coverage --min=80`

---

## Boundaries

### Always (obrigatório)
- [ ] `composer pint --test` passa antes de commit
- [ ] `composer pest` passa antes de push
- [ ] Migrations **additive only** (`change()` Phinx, nunca `DROP`/`removeColumn` em tabelas com dados)
- [ ] `declare(strict_types=1);` em todo arquivo PHP
- [ ] Models Eloquent em `app/Infrastructure/Persistence/Eloquent/` (não em `Domain`)
- [ ] Repositories implementam interfaces em `Domain/*/Repositories/`
- [ ] `with()` eager loading para evitar N+1
- [ ] Scopes `GlobalScope` para futuro `empresa_id` multi-tenant
- [ ] Validação `exists:table,column,empresa_id,{$id}` anti-IDOR
- [ ] Transações `Capsule::transaction()` para operações compostas
- [ ] **Moeda:** sempre `ValorAOA` (int centavos) — nunca float/double
- [ ] **Timezone:** `Africa/Luanda` em `config/app.php` e `Carbon::setLocale('pt_AO')`

### Ask First (pergunte antes)
- [ ] Alterar schema de tabelas existentes (novas colunas OK, renomear/remover precisa migração de dados)
- [ ] Adicionar dependências Composer/NPM
- [ ] Mudar configuração de CI/CD
- [ ] Criar novos módulos de domínio (avaliar se cabe em existente)

### Never (nunca)
- [ ] Commitar segredos (.env, chaves)
- [ ] Editar `vendor/` ou `node_modules/`
- [ ] Remover testes falhando sem aprovação
- [ ] Usar `DB::table()` facade — usar `Model::query()` ou `$capsule->getDatabaseManager()`
- [ ] Usar `response()` helper — não existe; usar `new Response($html, $code)` + `view()->run()`
- [ ] Colocar assets em `public/assets` (Vite `emptyOutDir:true` apaga)
- [ ] Usar `@livewire`, `@volt` — BladeOne não suporta
- [ ] Usar `float`/`double` para valores monetários (AOA)
- [ ] Hardcodear documentos brasileiros (CPF, RG) — usar `TipoDocumentoAngola`

---

## Domain Model (Resumo)

### Passageiros (FOCO PRINCIPAL) — Contexto Angola
| Entidade | Atributos-chave | Regras |
|----------|-----------------|--------|
| `Passageiro` | id, nome_completo, data_nascimento, telefone, email, nacionalidade (default 'AO'), necessidades_especiais | Um passageiro = múltiplos documentos |
| `DocumentoPax` | id, passageiro_id, tipo (BI, passaporte, carta_conducao, NIF), numero, emissao, validade, orgao_emissor, arquivo, verificado | **BI** = principal (válido 10 anos); **Passaporte** = internacional; **NIF** = fiscal; valida validade no check-in |
| `Reserva` | id, codigo_reserva (unique), passageiro_id, partida_id, status (pendente, confirmada, cancelada, no_show), data_reserva, valor_total (ValorAOA), forma_pagamento (multicaixa, transferencia, dinheiro, cartao) | Código alfanumérico 8 chars; expira se não paga em 2h; Multicaixa Express integração futura |
| `Passagem` | id, reserva_id, passageiro_id, partida_id, classe (economica, executiva, vip), assento_camarote, tarifa_id, status (emitida, confirmada, embarcado, desembarcado, cancelado), qr_code, documento_usado_id | QR code único; uma passagem por passageiro/partida; referencia documento usado (BI/Passaporte) |
| `Bagagem` | id, passagem_id, tipo (mao, despachada, especial), peso_kg, dimensoes, etiqueta_rfid, status (registrada, embarcada, entregue, extraviada) | Limite por classe (ex: executiva 30kg, economica 20kg); RFID opcional |
| `NecessidadeEspecial` | id, passageiro_id, tipo (mobilidade_reduzida, visual, auditiva, cognitiva, medica, menor_desacompanhado, gestante, idoso), descricao, assistecia_necessaria | Gera alerta no check-in para equipe de apoio; prioridade assento/camarote acessível |

### Navios
| Entidade | Atributos-chave | Regras |
|----------|-----------------|--------|
| `Navio` | id, nome, imo, indicativo, bandeira (default 'AO'), tipo (ferry, carga_mista, passeio), capacidade_passageiros, capacidade_carga_ton, capacidade_veiculos, status, porto_base_id | IMO único (7 dígitos); status: operacional/manutencao/desativado; bandeira Angola |
| `Cabine` | id, navio_id, numero, categoria (standard, luxo, suite, acessivel_pcd), capacidade, convés, lado (boreste, bombordo), status | Numeração por convés; acessivel_pcd = prioridade PcD/idoso/gestante |
| `Assento` | id, navio_id, area (salao_principal, deck_externo, restaurante, vip_lounge), numero, fileira, posicao (janela, corredor, central), tipo (comum, preferencial_idoso, pcd, gestante) | Mapa de assentos por área; preferenciais marcados |
| `DocumentoNavio` | id, navio_id, tipo (registro_inamar, seguro_pi, classe_bureau, radio_mmsi, seguranca_ism, tripulacao_minima_inamar), numero, emissao, validade, orgao_emissor, arquivo | Alertas 60/30/15 dias; **bloqueia operação se documento INAMAR crítico vencido** |
| `Manutencao` | id, navio_id, tipo (preventiva, corretiva, drydock, docagem), descricao, inicio_previsto, fim_previsto, inicio_real, fim_real, custo_aoa (ValorAOA), estaleiro | Status: planejada/em_andamento/concluida/cancelada |
| `PosicaoNavio` | id, navio_id, latitude, longitude, velocidade_no, rumo_graus, timestamp, fonte (AIS, manual, capitao) | Histórico de posição; última posição = "onde está agora" |

### Viagens (Rotas Angola)
| Entidade | Atributos-chave | Regras |
|----------|-----------------|--------|
| `Porto` | id, codigo_un_locode (ex: AOLAD, AOCAB, AOSOY), nome, cidade, provincia, latitude, longitude, terminal_passageiros, terminal_carga, ativo | **Portos seed:** Luanda (AOLAD), Lobito (AOLOB), Cabinda (AOCAB), Soyo (AOSOY), Namibe (AONAM), Porto Amboim (AOPAI), Kapossoca, Mussulo |
| `Rota` | id, codigo, nome, porto_origem_id, porto_destino_id, distancia_nm, duracao_estimada_horas, frequencia (diaria, semanal, quinzenal, sazonal), tipo (cabotagem_norte, travessia_mussulo, passeio, carga) | Portos distintos; ida/volta = rotas separadas; ex: Luanda↔Cabinda, Luanda↔Soyo, Kapossoca↔Mussulo |
| `Viagem` | id, rota_id, navio_id, data_partida_prevista, data_chegada_prevista, status, observacoes | Status: programada/em_andamento/concluida/cancelada |
| `Partida` | id, viagem_id, numero_sequencial, data_hora_partida_prevista, data_hora_chegada_prevista, data_hora_partida_real, data_hora_chegada_real, comandante_id, status, observacoes | Uma viagem = múltiplas partidas (idas e voltas) |
| `EscalaPorto` | id, partida_id, porto_id, ordem, eta, etd, ata, atd, operacao (embarque_passageiros, desembarque_passageiros, embarque_carga, desembarque_carga, abastecimento, tripulacao) | Ordem sequencial; ETA/ETD planejado vs ATA/ATD real |
| `Tarifa` | id, rota_id, classe, tipo_passageiro (adulto, crianca_0_2, crianca_3_12, idoso_65, estudante, residente_provincia, pcd, tripulacao_familia), valor_base_aoa (ValorAOA), taxas_portuarias_aoa (ValorAOA), vigencia_inicio, vigencia_fim, ativa | Sazonalidade (alta: dezembro/janeiro, julho/agosto); residente = desconto comprovante morada |

### Tripulação Mínima (para validação check-in / INAMAR)
| Entidade | Atributos-chave | Regras |
|----------|-----------------|--------|
| `Tripulante` | id, nome_completo, bi_numero, funcao (comandante, imediato, chefe_maquinas, oficial_maquinas, enfermeiro, comissario_bordo, marinheiro_conves, marinheiro_maquinas, cozinheiro), status | BI obrigatório; apenas dados necessários para validação embarque INAMAR |
| `CertificadoTripulante` | id, tripulante_id, tipo (STCW_95, certificado_medico_inamar, radio_operador_gmdss, basico_seguranca, avancado_seguranca, proficiencia_embreagem), numero, emissao, validade, orgao_emissor | **INAMAR exige:** STCW válido + médico válido + rádio (conforme função); bloqueia embarque se vencido |
| `TripulacaoMinimaNavio` | id, navio_id, funcao, quantidade_minima, observacoes | Regra INAMAR por tipo/tamanho navio; ex: Ferry Tchowa = 1 Comandante + 1 Imediato + 2 Máquinas + 1 Enfermeiro + 2 Convés + 1 Cozinheiro |
| `EscalaTripulante` | id, tripulante_id, partida_id, funcao, embarque_previsto, desembarque_previsto, embarque_real, desembarque_real | Valida tripulação mínima por partida; não permite conflito de datas |

### Check-in/out
| Entidade | Atributos-chave | Regras |
|----------|-----------------|--------|
| `CheckinPassageiro` | id, passagem_id, partida_id, data_hora_checkin, metodo (qr, manual_bi, biometria, totem, balcao), terminal_id, assento_camarote_atribuido, bagagens_registradas_json, observacoes, atendente_id | Único por passagem; valida capacidade + documentos (BI/Passaporte válido) + bagagem dentro limite |
| `CheckoutPassageiro` | id, checkin_id, data_hora_checkout, porto_desembarque_id, metodo, bagagens_entregues, observacoes, atendente_id | Um checkout por checkin; atualiza passagem.status = 'desembarcado' |
| `CheckinTripulante` | id, tripulante_id, partida_id, funcao, data_hora_checkin, metodo, certificados_validados_json, observacoes, oficial_validacao_id | Valida certificados INAMAR + escala ativa; oficial = comandante/imediato |
| `RelatorioBordo` | id, partida_id, total_passageiros_embarcados, total_tripulantes_embarcados, total_bagagens_peças, total_bagagens_peso_kg, total_carga_ton, manifesto_passageiros_json, manifesto_tripulacao_json, manifesto_carga_json, gerado_em, gerado_por, assinatura_digital_hash, status_inamar (pendente, enviado, aceite, rejeitado) | **Snapshot oficial no momento da partida**; PDF padrão INAMAR; assinatura digital do comandante; envio automático INAMAR se API disponível |

---

## Success Criteria (Critérios de Aceite)

### Módulo Passageiros (PRIORIDADE MÁXIMA)
- [ ] CRUD completo: Passageiro, DocumentoPax (BI/Passaporte/NIF), Reserva, Passagem, Bagagem, NecessidadeEspecial
- [ ] **Reserva online**: integração com portal `prt.secilmaritima.ao` (webhook/API JSON) → cria Reserva + Passagem + QR code
- [ ] **Pagamento**: Multicaixa Express, transferência bancária (BFA, BAI, BIC), dinheiro no balcão, cartão; confirmação automática
- [ ] **Check-in terminal**: interface touch/QR para balcão e totem self-service; busca por QR, **BI**, código reserva, nome
- [ ] **Validações check-in**: passagem válida + partida correta + **BI/Passaporte válido** + capacidade navio + bagagem dentro limite por classe
- [ ] **Atribuição assento/camarote**: automática (livre) ou manual (balcão); **prioridade PcD/idoso/gestante/criança** (assento preferencial, cabine acessível)
- [ ] **Bagagem**: registro peso/dimensões, etiqueta RFID (opcional), tracking embarque/desembarque; excesso = taxa AOA
- [ ] **Necessidades especiais**: alerta visual no check-in; relatório para equipe de apoio no terminal; embarque prioritário
- [ ] **No-show detection**: alerta 30min antes partida se passageiro confirmado não fez check-in; libera vaga para standby
- [ ] **Relatórios**: manifesto passageiros (PDF INAMAR), ocupação por classe, no-show rate, receita por rota (AOA), passageiros por porto

### Módulo Navios
- [ ] CRUD completo: Navio, Cabine, Assento, DocumentoNavio (INAMAR), Manutenção, Posição
- [ ] **Mapa de cabines/assentos**: visual por convés/área; status (livre, ocupado, manutenção, bloqueado, preferencial)
- [ ] **Capacidade dinâmica**: calcula vagas reais por partida (passageiros + tripulação mínima INAMAR + carga + veículos)
- [ ] Alertas automáticos: **documentos INAMAR vencendo**, manutenções atrasadas, capacidade crítica (>90%)
- [ ] Ficha do navio: documentos INAMAR, manutenções, posição atual, mapa cabines/assentos, tripulação mínima
- [ ] Relatório: disponibilidade da frota, custos manutenção (AOA), validade documentos INAMAR, taxa ocupação por rota

### Módulo Viagens
- [ ] CRUD: Porto (seed Angola), Rota, Viagem, Partida, EscalaPorto, Tarifa (AOA)
- [ ] **Programação**: criar viagem com múltiplas partidas (ida/volta); atribuição navio + comandante
- [ ] **Tarifas AOA**: sazonais (alta: dez/jan, jul/ago), por classe, por tipo passageiro (residente, estudante, idoso, PcD, criança); promoções com vigência
- [ ] Controle real vs planejado (ATA/ATD vs ETA/ETD) por escala; relatório pontualidade
- [ ] Relatório: pontualidade, ocupação por partida/rota, receita (AOA), no-show, carga transportada (ton)

### Módulo Check-in/out (CORE OPERACIONAL)
- [ ] **Terminal check-in (touch/QR)**: interface otimizada para balcão e totem self-service; modo offline-first (sync posterior)
- [ ] **Check-in passageiro**: QR code / **BI** / código reserva / busca nome; validações completas (documento, capacidade, bagagem)
- [ ] **Check-out passageiro**: registro saída por porto; bagagem entregue; atualiza status; relatório desembarque
- [ ] **Check-in tripulação (mínimo INAMAR)**: valida certificados STCW/médico/rádio + escala; lista embarque oficial para relatório de bordo
- [ ] **Relatório de Bordo (oficial INAMAR)**: snapshot no momento da partida (passageiros + tripulação + bagagem + carga + veículos); **PDF padrão INAMAR**; assinatura digital do comandante; envio automático se API INAMAR
- [ ] **Lista de bordo em tempo real**: quem está a bordo AGORA (filtro por partida/navio/classe/porto embarque)
- [ ] **Alertas operacionais**: no-show 30min antes, capacidade 90%, **tripulação mínima INAMAR incompleta**, documento passageiro/tripulante vencido, excesso bagagem

---

## Open Questions (Contexto Angola)

1. **Autenticação/Autorização:** Já existe `user` table. Usar roles/permissions (spatie/laravel-permission compatível com Illuminate) ou ACL simples customizada? Roles: admin, operacoes, balcao_checkin, capitao, apoio_terminal, financeiro.
2. **Multi-empresa:** Secil Marítima é uma empresa só ou o sistema servirá filiais/parceiras (ex: outras navieras angolanas)? (Afeta `GlobalScope` `empresa_id`)
3. **Integração portal vendas:** O portal `prt.secilmaritima.ao` envia dados via API/webhook (JSON) ou importação manual (CSV)? Formato do payload? Autenticação?
4. **Pagamento Multicaixa Express:** Já têm integração ou usar gateway (EMIS, PayPay Africa)? Sandbox disponível?
5. **INAMAR API:** Existe API oficial INAMAR para envio de relatório de bordo / consulta documentos navio? Ou apenas PDF/email?
6. **AIS/Posição:** Integração tempo real com provedor AIS (MarineTraffic, FleetMon, exactEarth) ou apenas entrada manual pelo capitão/rádio?
7. **Offline/Embarcado:** Terminais (Kapossoca, Mussulo, Soyo) e capitães precisam fazer check-in offline (sem internet) e sincronizar depois? Estratégia: Service Worker + IndexedDB + background sync?
8. **Documentos/Arquivos:** Storage local (`storage/app/`) ou S3/MinIO (Wasabi, AWS, Azure)? Tamanho médio PDFs BI/Passaporte/passagens? Backup?
9. **Notificações:** Email, **WhatsApp (Z-API Angola, Twilio, WhatsApp Business API)**, SMS (Unitel, Movicel), push? Para quais eventos (confirmação reserva AOA, lembrete check-in 24h/2h, no-show, atraso partida, cancelamento, fatura)?
10. **Hardware terminal:** Totem self-service usa Raspberry Pi 4/5 / Android tablet / PC industrial + leitor QR / leitor BI (MRZ/OCR) / biometria? Resolução tela? Impressora térmica para comprovante?
11. **Bagagem RFID:** Já usam etiquetas RFID ou é implementação nova? Leitores de esteira nos portos (Luanda, Lobito, Cabinda)?
12. **Tripulação INAMAR:** Tabela `TripulacaoMinimaNavio` por navio/tipo — já têm o quadro de tripulação mínima aprovado INAMAR por navio (Ferry Tchowa, outros)?

---

## Build Order (Dependency Graph)

```
1. Core/Shared              → ValueObjects (ValorAOA, TipoDocumentoAngola, CodigoReserva, ImoNumber), Enums, BaseEntity, DomainException
2. Passageiros (CORE)       → Passageiro, DocumentoPax, Reserva, Passagem, Bagagem, NecessidadeEspecial
3. Portos (shared)          → Porto (seed: Luanda, Lobito, Cabinda, Soyo, Namibe, Porto Amboim, Kapossoca, Mussulo)
4. Navios                   → Navio, Cabine, Assento, DocumentoNavio (tipos INAMAR), Manutencao, PosicaoNavio
5. Viagens                  → Rota, Viagem, Partida, EscalaPorto, Tarifa (AOA, tipos passageiro Angola)
6. Tripulação Mínima        → Tripulante, CertificadoTripulante (tipos INAMAR), TripulacaoMinimaNavio, EscalaTripulante
7. Check-in/out             → CheckinPassageiro, CheckoutPassageiro, CheckinTripulante, RelatorioBordo (PDF INAMAR)
8. Dashboard/Relatórios     → Agregações cross-domain (ocupação AOA, no-show, receita, pontualidade, manifesto INAMAR)
9. Notificações/Alertas     → Jobs/Listeners para eventos (WhatsApp Angola, SMS Unitel/Movicel, Email)
10. Integrações             → API portal vendas, Multicaixa Express, INAMAR (se API), AIS, Hardware terminal
```

---

## Próximos Passos (após aprovação da spec)

1. **Phase 2: Plan** — Gerar `tasks/plan.md` com implementação técnica detalhada
2. **Phase 3: Tasks** — Quebrar em tasks atômicas (`tasks/todo.md`)
3. **Phase 4: Implement** — Começar por `Core/Shared` + `Passageiros` (base para Check-in)

---

**Status:** Aguardando revisão e aprovação humana. Comente ou aprove para avançar ao **Plan**.