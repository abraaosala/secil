# Task List: Secil Marítima - Logística de Passageiros, Navios e Check-in/out (Angola)

> Tasks tracked in this markdown checklist. Each task has acceptance criteria, verification steps, and file references.
> Plan document: `tasks/plan.md`

## Current Status (atualizado em 2026-12-24)

- [x] MCP: `chrome-devtools` adicionado em `.mcp.json` (npx `chrome-devtools-mcp@latest`).
- [x] Fundação/core implementado: Shared Domain, migration de permissions/roles, Portos/Navios/Viagens/Tripulação Mínima/Passageiros (domínio + persistência + admin CRUD + views) e endpoints/UI base de terminal check-in.
- [x] Branch `feat/checkin-bordo-manifesto`: Manifesto de Bordo por viagem — página HTML com polling Alpine (30s), endpoint JSON (`/admin/viagens/{id}/manifesto/dados`) e PDF INAMAR via DomPDF (`/admin/viagens/{id}/manifesto/pdf`), ligado a partir de `/admin/viagens/{id}`. Cobertura: `tests/Feature/ManifestoBordoFeatureTest.php`.
- [x] Validação registrada (handoff): `php vendor/bin/pint` limpo; `php vendor/bin/pest --compact` = 133 passed (304 assertions); `npm run build` ok; smoke HTTP local 200 em páginas-chave/API terminal.
- [x] Validação atual (branch `feat/checkin-bordo-manifesto`): `pint --test` limpo; `pest --compact` = 144 passed (376 assertions); `composer validate --strict` ok; `npm run build -- --bypass-lock` ok; `php console inamar:processar` ok.
- [x] Correção UI (commit `d851c71`): Alpine.js empacotado via Vite (`resources/js/app.js`), `x-cloak` e menu lateral off-canvas CSS (`resources/views/layouts/app.blade.php`, `resources/css/app.css`) — dropdown/menu superior esquerdo fecha em desktop e mobile (hambúrguer, overlay, Escape, link de nav e resize). Validado em Chrome headless (CDP): zero erros de console, estados desktop/mobile corretos.
- [x] Fase 6 (auditabilidade + relatórios assinados INAMAR + alertas): migrations `checkin_auditorias`, `relatorios_bordo`, `alertas_operacionais`; domínio em `app/Domain/Checkin/*`; `CheckinContexto` captura quem/quando/terminal/motivo em check-in/out (terminal, admin, no-show e falhas); `RelatorioBordo` hash SHA256 + assinatura HMAC-SHA256 e estados INAMAR (`pendente/enviado/aceite/rejeitado`); `ProcessarRelatoriosBordoJob` + comando `php console inamar:processar` (registado via `console.dist`, copiado automaticamente pelo composer); painéis `/admin/auditoria`, `/admin/relatorios`, `/admin/alertas`, integrados no manifesto de bordo. Cobertura: `tests/Feature/Fase6CheckinInamarFeatureTest.php`.
- [x] PRs #1–#10 fundidas em `main` (CI 7/7 verde): Fase 6 completa, hardening CSRF + autorização fail-closed (PR #10), upgrades Dependabot (incl. Tailwind v4 com migração `@utility`/`@source inline()` e PHPStan 2.4), fixes de CI (MySQL 8.4 + migrate/seed, `phinx.php` env fallback, baseline PHPStan).
- [x] Segurança adicional: security headers (CSP/HSTS/X-Frame-Options/nosniff/Referrer-Policy/Permissions-Policy) + `audit_logs` com observers em models críticos.
- [x] Fase 8 (8.1 + 8.2) em `feat/fase8-notificacoes-integracoes`: `NotificationService` multi-canal (WhatsApp Z-API/SMS/Email) com drivers em modo simulação por omissão, 6 templates Blade, `SendNotificationJob` (retry 3x/backoff), `notification_logs`, painel `/admin/notificacoes` e comando `php console notifications:processar`; webhook autenticado `POST /webhook/portal-vendas` (HMAC-SHA256/Bearer) com criação de Passageiro→Reserva→Passagem→QR, idempotência por `codigo_reserva`, `webhook_logs` e painel `/admin/webhooks`. Cobertura: `tests/Feature/Fase8NotificationsWebhookFeatureTest.php` (6 testes).
- [ ] Pendências principais: factories/seeders formais de demo (`database/seeds` tem 5 seeders; `database/factories` só `PortoFactory`), Fase 8.3–8.6 (integrações reais com sandbox), Fase 9 performance/a11y/documentação, redução do `phpstan-baseline.neon`, validação browser pós-Tailwind v4.
- [x] Higiene: removidos resíduos de smoke test do DB local (`navios.id=452` Smoke Test Navio + `tripulacao_minima.id=824`; sem viagens/tripulação embarcada ligadas).

## Phase 0: Setup & Foundation

### Task 0.1: Configurar composer.json — dependências core
**Description:** Adicionar pacotes necessários: spatie/laravel-permission, barryvdh/laravel-dompdf, carbonphp/carbon-doctrine-types, intervention/image.

**Status:** ✅ Concluído (nota: DomPDF instalado como `dompdf/dompdf`; provider DomPDF não aplicável no pacote atual).

**Acceptance criteria:**
- [x] `composer.json` atualizado com dependências
- [x] `composer update` roda sem conflitos (dependências instaladas)
- [x] Providers registrados no `bootstrap/app.php` (PermissionServiceProvider registrado)

**Verification:**
- [x] `composer validate` passa (estado atual do projeto)
- [x] `composer pint --test` passa

**Dependencies:** None

**Files likely touched:**
- `composer.json`
- `bootstrap/app.php`

**Estimated scope:** S (1-2 files)

### Task 0.2: Configurar config/app.php — timezone, locale, providers
**Description:** Definir timezone `Africa/Luanda`, locale `pt_AO`, registrar providers de Permission e DomPDF.

**Status:** ✅ Concluído.

**Acceptance criteria:**
- [x] `config/app.php` com timezone `Africa/Luanda`
- [x] `locale` = `pt_AO`
- [x] Providers e aliases configurados (Permission)

**Verification:**
- [ ] `php console tinker` → `Carbon\Carbon::now()->timezoneName` retorna `Africa/Luanda` (não revalidado nesta atualização)

**Dependencies:** Task 0.1

**Files likely touched:**
- `config/app.php`

**Estimated scope:** XS (1 file)

### Task 0.3: Criar Domain/Shared — Value Objects, Enums, BaseEntity, DomainException
**Description:** Criar estrutura base do domínio: Value Objects (ValorAOA, TipoDocumentoAngola, CodigoReserva, ImoNumber), Enums (StatusPassagem, StatusPartida, FuncaoTripulante, TipoDocumentoNavio), BaseEntity, DomainException.

**Status:** ✅ Concluído.

**Acceptance criteria:**
- [x] `app/Domain/Shared/ValueObjects/ValorAOA.php` — int centavos, formatação AOA, operações aritméticas seguras
- [x] `app/Domain/Shared/ValueObjects/TipoDocumentoAngola.php` — BI, PASSAPORTE, NIF, CARTA_CONDUCAO com validação formato
- [x] `app/Domain/Shared/ValueObjects/CodigoReserva.php` — alfanumérico 8 chars, geração única
- [x] `app/Domain/Shared/ValueObjects/ImoNumber.php` — 7 dígitos, validação checksum IMO
- [x] `app/Domain/Shared/Enums/*.php` — backed enums PHP 8.1+
- [x] `app/Domain/Shared/BaseEntity.php` — base para entities (id, created_at, updated_at)
- [x] `app/Domain/Shared/DomainException.php` — exception de domínio

**Verification:**
- [x] Testes unitários Shared presentes/passaram na suíte (133 passed no handoff)
- [x] `composer pint --test` passa

**Dependencies:** Task 0.1, 0.2

**Files likely touched:**
- `app/Domain/Shared/ValueObjects/*.php` (4 files)
- `app/Domain/Shared/Enums/*.php` (4 files)
- `app/Domain/Shared/BaseEntity.php`
- `app/Domain/Shared/DomainException.php`
- `tests/Unit/Domain/Shared/` (testes)

**Estimated scope:** M (3-5 files + testes)

### Task 0.4: Criar Domain/Shared/Traits — HasUlid, HasTimestamps, CastsValorAOA
**Description:** Traits reutilizáveis para ULID (em vez de auto-increment), timestamps automáticos, cast Eloquent para ValorAOA.

**Status:** ✅ Concluído (nota: `HasUlid` usa UUID v4; nome legado).

**Acceptance criteria:**
- [x] `HasUlid.php` — gera identificador no `creating` do model (implementação atual: UUID v4)
- [x] `HasTimestamps.php` — define `$timestamps = true`, `$dateFormat`
- [x] `CastsValorAOA.php` — `Illuminate\Contracts\Database\Eloquent\CastsAttributes` para ValorAOA ↔ int (centavos)

**Verification:**
- [x] Cobertura indireta pela suíte (133 passed no handoff)
- [x] `composer pint --test` passa

**Dependencies:** Task 0.3

**Files likely touched:**
- `app/Domain/Shared/Traits/*.php` (3 files)
- `tests/Unit/Domain/Shared/Traits/`

**Estimated scope:** S (1-2 files + testes)

### Task 0.5: Configurar Pest + Pint
**Description:** Configurar Pest (testes paralelos, coverage) e Pint (preset laravel).

**Status:** ⚠️ Parcial.

**Acceptance criteria:**
- [ ] `pest.php` configurado na raiz (não existe; existe `tests/Pest.php`)
- [x] `phpunit.xml` presente
- [x] `pint.json` com preset laravel
- [x] `composer pest` roda suíte (133 passed no handoff)
- [x] `composer pint --test` passa

**Verification:**
- [ ] `composer pest --coverage --min=80` (não revalidado)
- [x] `composer pint --test` passa

**Dependencies:** Task 0.1

**Files likely touched:**
- `pest.php`
- `phpunit.xml` (opcional)
- `pint.json`
- `composer.json` (scripts)

**Estimated scope:** S (1-2 files)

### Task 0.6: Migration base — tabelas spatie/laravel-permission
**Description:** Criar migration Phinx para tabelas de roles/permissions (spatie).

**Status:** ✅ Concluído.

**Acceptance criteria:**
- [x] Migration `database/migrations/20261219014440_create_permissions_tables.php`
- [x] Tabelas: `permissions`, `roles`, `model_has_permissions`, `model_has_roles`, `role_has_permissions`
- [x] `php console migrate` executado no ambiente local (handoff)

**Verification:**
- [ ] `php console migrate:status` mostra migration up (não revalidado nesta atualização) (não revalidado nesta atualização)
- [ ] `mysql -u root -e "USE secil; SHOW TABLES LIKE '%permission%';"` lista 5 tabelas (não revalidado nesta atualização) (não revalidado nesta atualização)

**Dependencies:** Task 0.1

**Files likely touched:**
- `database/migrations/20261219_create_permissions_tables.php`

**Estimated scope:** S (1 file)

## Checkpoint: Foundation
- [x] `composer pint --test` passa (handoff)
- [x] `composer pest` passa (133 passed, 304 assertions no handoff)
- [x] Migrations base rodam sem erro (handoff)
- [x] Value Objects testados unitariamente

---

## Phase 1: Portos (Shared) — Seed Inicial

### Task 1.1: Migration portos
**Description:** Criar tabela `portos` com campos Angola + UN/LOCODE.

**Status:** ✅ Concluído.

**Acceptance criteria:**
- [x] Migration `database/migrations/20261219015713_create_portos_table.php`
- [x] Campos: id, codigo_un_locode (unique), nome, cidade, provincia, latitude, longitude, terminal_passageiros (bool), terminal_carga (bool), ativo (bool), created_at, updated_at
- [x] `php console migrate` executado no ambiente local (handoff)

**Verification:**
- [ ] `php console migrate:status` mostra up (não revalidado nesta atualização) (não revalidado nesta atualização)
- [ ] `mysql -u root -e "USE secil; DESCRIBE portos;"` estrutura correta (não revalidado nesta atualização) (não revalidado nesta atualização)

**Dependencies:** Checkpoint Foundation

**Files likely touched:**
- `database/migrations/20261219_create_portos_table.php`

**Estimated scope:** XS (1 file)

### Task 1.2: Model Porto + Factory + Seeder
**Description:** Model Eloquent, Factory com estados, Seeder com 8 portos Angola.

**Status:** ⚠️ Parcial.

**Acceptance criteria:**
- [x] `app/Infrastructure/Persistence/Eloquent/Porto.php` (model Eloquent)
- [ ] `database/factories/PortoFactory.php` com estados (não encontrado) (não encontrado)
- [ ] `database/seeds/PortoSeeder.php` — seed 8 portos Angola (não encontrado; `database/seeders/` ausente)
- [ ] `php console seed:run` popula (seeder ausente)

**Verification:**
- [ ] `php console seed:run` executa sem erro
- [ ] `mysql -u root -e "USE secil; SELECT codigo_un_locode, nome FROM portos;"` retorna 8 linhas

**Dependencies:** Task 1.1

**Files likely touched:**
- `app/Infrastructure/Persistence/Eloquent/Porto.php`
- `database/factories/PortoFactory.php`
- `database/seeds/PortoSeeder.php`
- `database/seeds/DatabaseSeeder.php` (registrar)

**Estimated scope:** S (2-3 files)

### Task 1.3: Repository Porto + Interface + Testes
**Description:** Repository pattern para Porto.

**Status:** ✅ Concluído.

**Acceptance criteria:**
- [x] `app/Domain/Portos/Repositories/PortoRepositoryInterface.php`
- [x] `app/Domain/Portos/Repositories/EloquentPortoRepository.php`
- [x] Binding no `bootstrap/app.php`
- [x] Testes unitários

**Verification:**
- [x] `composer pest --filter=PortoRepository` passa (handoff/suíte)

**Dependencies:** Task 1.2

**Files likely touched:**
- `app/Domain/Portos/Repositories/*.php`
- `tests/Unit/Domain/Portos/`

**Estimated scope:** S (2-3 files)

## Checkpoint: Portos
- [x] `php console migrate` roda portos (handoff)
- [ ] `php console seed:run` popula portos (seeder ausente)
- [x] Testes passam (handoff)

---

## Phase 2: Passageiros (CORE) — Vertical Slice Completo

> **Status geral:** ✅ Implementado no código (migrations/entities/repos/services/models/controllers/views/testes). Itens abaixo mantidos como checklist histórico; validar no ambiente quando necessário.

### Task 2.1: Migrations Passageiros (6 tabelas)
**Description:** Criar 6 migrations Phinx para passageiros, documentos, reservas, passagens, bagagens, necessidades especiais.

**Acceptance criteria:**
- [ ] `20261220_create_passageiros_table.php`
- [ ] `20261221_create_documentos_pax_table.php`
- [ ] `20261222_create_reservas_table.php`
- [ ] `20261223_create_passagens_table.php`
- [ ] `20261224_create_bagagens_table.php`
- [ ] `20261225_create_necessidades_especiais_table.php`
- [ ] `php console migrate` roda todas sem erro
- [ ] Indexes corretos (unique CPF/BI/passaporte por passageiro, qr_code unique, codigo_reserva unique, passageiro_id+partida_id unique)

**Verification:**
- [ ] `php console migrate:status` mostra 6 up
- [ ] `mysql -u root -e "USE secil; SHOW TABLES LIKE '%passageiro%' OR LIKE '%reserva%' OR LIKE '%passagem%' OR LIKE '%bagagem%' OR LIKE '%necessidade%';"` lista 6 tabelas

**Dependencies:** Checkpoint Portos

**Files likely touched:**
- `database/migrations/2026122*_create_*_table.php` (6 files)

**Estimated scope:** M (6 files)

---

### Task 2.2: Entities + Value Objects Passageiros
**Description:** Entities de domínio + VOs para passageiros.

**Acceptance criteria:**
- [ ] `app/Domain/Passageiros/Entities/Passageiro.php` (extends BaseEntity, usa HasUlid)
- [ ] `app/Domain/Passageiros/Entities/DocumentoPax.php` (VO TipoDocumentoAngola)
- [ ] `app/Domain/Passageiros/Entities/Reserva.php`
- [ ] `app/Domain/Passageiros/Entities/Passagem.php` (VO CodigoReserva, StatusPassagem enum)
- [ ] `app/Domain/Passageiros/Entities/Bagagem.php`
- [ ] `app/Domain/Passageiros/Entities/NecessidadeEspecial.php`
- [ ] Validações: BI formato angolano (9 dígitos + 2 letras), Passaporte, NIF, validade

**Verification:**
- [ ] `composer pest --filter=PassageirosEntities` passa
- [ ] `composer pint --test` passa

**Dependencies:** Task 2.1, Task 0.3 (VOs)

**Files likely touched:**
- `app/Domain/Passageiros/Entities/*.php` (6 files)
- `tests/Unit/Domain/Passageiros/Entities/`

**Estimated scope:** M (6 files + testes)

---

### Task 2.3: Repositories + Interfaces Passageiros
**Description:** 6 repositories com interfaces.

**Acceptance criteria:**
- [ ] `PassageiroRepositoryInterface` + `EloquentPassageiroRepository`
- [ ] `DocumentoPaxRepositoryInterface` + `EloquentDocumentoPaxRepository`
- [ ] `ReservaRepositoryInterface` + `EloquentReservaRepository`
- [ ] `PassagemRepositoryInterface` + `EloquentPassagemRepository`
- [ ] `BagagemRepositoryInterface` + `EloquentBagagemRepository`
- [ ] `NecessidadeEspecialRepositoryInterface` + `EloquentNecessidadeEspecialRepository`
- [ ] Binds no container

**Verification:**
- [ ] `composer pest --filter=PassageirosRepository` passa

**Dependencies:** Task 2.2

**Files likely touched:**
- `app/Domain/Passageiros/Repositories/*.php` (12 files)
- `tests/Unit/Domain/Passageiros/Repositories/`

**Estimated scope:** M (12 files + testes)

---

### Task 2.4: Services Passageiros
**Description:** Services de domínio com regras de negócio.

**Acceptance criteria:**
- [ ] `PassageiroService` — CRUD, busca por documento (BI/Passaporte/NIF)
- [ ] `ReservaService` — criar, confirmar (pagamento), cancelar, expirar (job)
- [ ] `PassagemService` — emitir, gerar QR code único, validar documento usado
- [ ] `BagagemService` — registrar, validar limite por classe (executiva 30kg, economica 20kg), etiqueta RFID
- [ ] `CheckinPassageiroService` — **core**: validar passagem + documento válido + capacidade navio + bagagem dentro limite

**Verification:**
- [ ] `composer pest --filter=PassageirosServices` passa
- [ ] Testes cobrem: documento vencido rejeita, capacidade lotada rejeita, bagagem excesso taxa

**Dependencies:** Task 2.3

**Files likely touched:**
- `app/Domain/Passageiros/Services/*.php` (5 files)
- `tests/Unit/Domain/Passageiros/Services/`

**Estimated scope:** M (5 files + testes)

---

### Task 2.5: Models Eloquent + Factories + Seeders Passageiros
**Description:** Models em Infrastructure, Factories com estados, Seeders.

**Acceptance criteria:**
- [ ] Models em `app/Infrastructure/Persistence/Eloquent/Passageiros/` (6 models)
- [ ] Traits: `HasUlid`, `HasTimestamps`, `CastsValorAOA`
- [ ] Factories: `PassageiroFactory` (estados: `comBIValido()`, `comBIVencido()`, `comPassaporteValido()`), `ReservaFactory`, `PassagemFactory` (`confirmada()`, `embarcada()`, `lotada()`), `BagagemFactory`, `NecessidadeEspecialFactory`
- [ ] `PassageiroSeeder` com dados de teste

**Verification:**
- [ ] `php console seed:run --class=PassageiroSeeder` executa
- [ ] `composer pest --filter=PassageirosModels` passa

**Dependencies:** Task 2.1, 2.2

**Files likely touched:**
- `app/Infrastructure/Persistence/Eloquent/Passageiros/*.php` (6 files)
- `database/factories/*Passageiro*.php` (6 files)
- `database/seeds/PassageiroSeeder.php`

**Estimated scope:** M (18 files)

---

### Task 2.6: Controllers Web Admin Passageiros
**Description:** Controllers para backoffice admin.

**Acceptance criteria:**
- [ ] `PassageiroController` (index, create, store, show, edit, update, destroy)
- [ ] `ReservaController` (index, show, confirmar, cancelar)
- [ ] `PassagemController` (index, show, emitir, reimprimirQR)
- [ ] `BagagemController` (store, update, registrarEmbarque)
- [ ] `DocumentoPaxController` (store, update, verificar)
- [ ] `NecessidadeEspecialController` (store, update)
- [ ] Validação `Illuminate\Validation\Validator` em todos store/update
- [ ] Anti-IDOR: `exists:passageiros,id,empresa_id,{$id}` (se multi-empresa)

**Verification:**
- [ ] `composer pest --filter=PassageirosControllers` passa (feature tests)
- [ ] Rotas registradas em `routes/web.php`

**Dependencies:** Task 2.5

**Files likely touched:**
- `app/Http/Controllers/Passageiros/*.php` (6 files)
- `routes/web.php` (rotas passageiros)
- `tests/Feature/Http/Controllers/Passageiros/`

**Estimated scope:** M (6 files + rotas + testes)

---

### Task 2.7: Views Blade Admin Passageiros
**Description:** Interface admin para gestão de passageiros.

**Acceptance criteria:**
- [ ] `resources/views/passageiros/index.blade.php` — tabela + busca Alpine (nome, BI, CPF, status)
- [ ] `resources/views/passageiros/create.blade.php` — form + documentos (BI/Passaporte/NIF) + necessidades especiais
- [ ] `resources/views/passageiros/show.blade.php` — detalhe + passagens + bagagens + documentos
- [ ] `resources/views/passageiros/edit.blade.php`
- [ ] `resources/views/reservas/index.blade.php` + `show.blade.php`
- [ ] `resources/views/passagens/index.blade.php` + `show.blade.php` (QR code visualização/impressão)
- [ ] `resources/views/bagagens/partials/_form.blade.php`
- [ ] Layout `layouts/app.blade.php` com sidebar, flash messages, paginação

**Verification:**
- [ ] `php console serve` → acessar `/passageiros` renderiza sem erro
- [ ] `composer pest --filter=PassageirosViews` (browser tests via DevTools MCP se disponível)

**Dependencies:** Task 2.6

**Files likely touched:**
- `resources/views/passageiros/*.blade.php` (6+ files)
- `resources/views/reservas/*.blade.php`
- `resources/views/passagens/*.blade.php`
- `resources/views/bagagens/*.blade.php`
- `resources/views/layouts/app.blade.php`

**Estimated scope:** M (10+ files)

---

### Task 2.8: Testes Passageiros (Unit + Feature)
**Description:** Testes automatizados para passageiros.

**Acceptance criteria:**
- [ ] Unit: VOs (TipoDocumentoAngola, CodigoReserva, ValorAOA), Services (valida documento, capacidade, bagagem, check-in)
- [ ] Feature: CRUD passageiros, fluxo reserva→passagem→check-in, validações check-in (documento vencido, lotado, bagagem excesso)
- [ ] Coverage ≥ 80% módulo Passageiros

**Verification:**
- [ ] `composer pest --filter=Passageiros --coverage --min=80` passa

**Dependencies:** Task 2.4, 2.6, 2.7

**Files likely touched:**
- `tests/Unit/Domain/Passageiros/`
- `tests/Feature/Http/Controllers/Passageiros/`
- `tests/Feature/Domain/Passageiros/`

**Estimated scope:** L (muitos testes) — pode dividir em sub-tasks se necessário

---

## Checkpoint: Passageiros CORE
- [ ] `php console migrate` roda todas migrations passageiros
- [ ] `composer pest --filter=Passageiros` passa
- [ ] Fluxo manual: criar passageiro → reserva → passagem → check-in funciona no browser

---

## Phase 3: Navios

> **Status geral:** ✅ Implementado no código (migration/entity/repo/service/model/controller/views/testes feature).

### Task 3.1: Migrations Navios (6 tabelas)
**Description:** Tabelas navios, cabines, assentos, documentos navio, manutenções, posições.

**Acceptance criteria:**
- [ ] `20261226_create_navios_table.php`
- [ ] `20261227_create_cabines_table.php`
- [ ] `20261228_create_assentos_table.php`
- [ ] `20261229_create_documentos_navio_table.php`
- [ ] `20261230_create_manutencoes_table.php`
- [ ] `20261231_create_posicoes_navio_table.php`
- [ ] `php console migrate` roda sem erro

**Verification:**
- [ ] `php console migrate:status` mostra 6 up

**Dependencies:** Checkpoint Passageiros

**Files likely touched:**
- `database/migrations/2026122*_create_*_table.php` (6 files)

**Estimated scope:** M (6 files)

---

### Task 3.2: Entities + VOs + Services + Repositories Navios
**Description:** Domínio Navios completo.

**Acceptance criteria:**
- [ ] Entities: `Navio`, `Cabine`, `Assento`, `DocumentoNavio` (VO `TipoDocumentoNavio`: registro_inamar, seguro_pi, classe_bureau, radio_mmsi, seguranca_ism, tripulacao_minima_inamar), `Manutencao`, `PosicaoNavio`
- [ ] Services: `NavioService`, `CapacidadeService` (calcula vagas reais por partida: passageiros + tripulação mínima + carga + veículos), `ManutencaoService`, `DocumentoNavioService` (alertas 60/30/15 dias, bloqueio se crítico vencido)
- [ ] Repositories com interfaces

**Verification:**
- [ ] `composer pest --filter=Navios` passa

**Dependencies:** Task 3.1, Task 1 (Portos)

**Files likely touched:**
- `app/Domain/Navios/Entities/*.php` (6 files)
- `app/Domain/Navios/Services/*.php` (4 files)
- `app/Domain/Navios/Repositories/*.php` (12 files)
- `tests/Unit/Domain/Navios/`

**Estimated scope:** L (22+ files) — dividir se necessário

---

### Task 3.3: Models Eloquent + Factories + Seeders Navios
**Description:** Models, Factories, Seeders (Ferry Tchowa + outros).

**Acceptance criteria:**
- [ ] Models em `app/Infrastructure/Persistence/Eloquent/Navios/`
- [ ] Factories com estados
- [ ] `NavioSeeder` — Ferry Tchowa, outros navios frota Secil

**Verification:**
- [ ] `php console seed:run --class=NavioSeeder` executa

**Dependencies:** Task 3.2

**Files likely touched:**
- `app/Infrastructure/Persistence/Eloquent/Navios/*.php`
- `database/factories/*Navio*.php`
- `database/seeds/NavioSeeder.php`

**Estimated scope:** M

---

### Task 3.4: Controllers + Views Admin Navios
**Description:** Backoffice navios.

**Acceptance criteria:**
- [ ] Controllers: `NavioController`, `CabineController`, `DocumentoNavioController`, `ManutencaoController`, `PosicaoNavioController`
- [ ] Views: ficha navio, mapa cabines/assentos (visual por convés), alertas documentos vencendo
- [ ] Mapa cabines: grid por convés, cor por status (livre, ocupado, manutenção, bloqueado, preferencial)

**Verification:**
- [ ] `php console serve` → `/navios` renderiza mapa cabines
- [ ] `composer pest --filter=NaviosControllers` passa

**Dependencies:** Task 3.3

**Files likely touched:**
- `app/Http/Controllers/Navios/*.php`
- `resources/views/navios/*.blade.php`
- `routes/web.php`

**Estimated scope:** M

---

### Task 3.5: Testes Navios
**Description:** Testes unitários e feature Navios.

**Acceptance criteria:**
- [ ] Unit: CapacidadeService, DocumentoNavioService (alertas, bloqueio)
- [ ] Feature: CRUD navios, mapa cabines, alertas documentos

**Verification:**
- [ ] `composer pest --filter=Navios --coverage --min=80` passa

**Dependencies:** Task 3.4

**Files likely touched:**
- `tests/Unit/Domain/Navios/`
- `tests/Feature/Http/Controllers/Navios/`

**Estimated scope:** M

---

## Checkpoint: Navios
- [ ] Migrations rodam
- [ ] Testes passam
- [ ] Mapa cabines/assentos renderiza no browser

---

## Phase 4: Viagens + Tarifas

> **Status geral:** ⚠️ Parcial. Core de Viagens implementado (CRUD + transições de estado/capacidade + views/testes). Tarifas/slots/horários dedicados conforme plano original ainda não fechados como módulo separado.

### Task 4.1: Migrations Viagens (5 tabelas)
**Description:** Rotas, viagens, partidas, escalas porto, tarifas.

**Acceptance criteria:**
- [ ] `20261232_create_rotas_table.php`
- [ ] `20261233_create_viagens_table.php`
- [ ] `20261234_create_partidas_table.php`
- [ ] `20261235_create_escalas_porto_table.php`
- [ ] `20261236_create_tarifas_table.php`
- [ ] `php console migrate` roda

**Verification:**
- [ ] `php console migrate:status` mostra 5 up

**Dependencies:** Checkpoint Navios, Checkpoint Portos

**Files likely touched:**
- `database/migrations/2026123*_create_*_table.php` (5 files)

**Estimated scope:** M (5 files)

---

### Task 4.2: Entities + Services + Repositories Viagens
**Description:** Domínio Viagens.

**Acceptance criteria:**
- [ ] Entities: `Rota`, `Viagem`, `Partida`, `EscalaPorto`, `Tarifa` (VO ValorAOA)
- [ ] Services: `ViagemService` (programar, atribuir navio/comandante, gerar partidas ida/volta), `TarifaService` (calcular preço por tipo passageiro + classe + sazonalidade dez/jan, jul/ago)
- [ ] Repositories com interfaces

**Verification:**
- [ ] `composer pest --filter=Viagens` passa

**Dependencies:** Task 4.1

**Files likely touched:**
- `app/Domain/Viagens/Entities/*.php` (5 files)
- `app/Domain/Viagens/Services/*.php` (2 files)
- `app/Domain/Viagens/Repositories/*.php` (10 files)
- `tests/Unit/Domain/Viagens/`

**Estimated scope:** L (17+ files) — dividir

---

### Task 4.3: Models + Factories + Seeders Viagens
**Description:** Models, Factories, Seeders (rotas principais, tarifas base).

**Acceptance criteria:**
- [ ] Models em `app/Infrastructure/Persistence/Eloquent/Viagens/`
- [ ] Seed: Luanda↔Cabinda, Luanda↔Soyo, Luanda↔Lobito, Kapossoca↔Mussulo, tarifas por classe/tipo passageiro

**Verification:**
- [ ] `php console seed:run --class=ViagemSeeder` executa

**Dependencies:** Task 4.2

**Files likely touched:**
- `app/Infrastructure/Persistence/Eloquent/Viagens/*.php`
- `database/factories/*Viagem*.php`
- `database/seeds/ViagemSeeder.php`

**Estimated scope:** M

---

### Task 4.4: Controllers + Views Admin Viagens
**Description:** Backoffice viagens.

**Acceptance criteria:**
- [ ] Controllers: `RotaController`, `ViagemController`, `PartidaController`, `TarifaController`, `EscalaPortoController`
- [ ] Views: programação viagens, calendário partidas, tarifas por rota, escalas por partida
- [ ] Calendário visual partidas (Alpine + FullCalendar ou similar leve)

**Verification:**
- [ ] `php console serve` → `/viagens` renderiza calendário
- [ ] `composer pest --filter=ViagensControllers` passa

**Dependencies:** Task 4.3

**Files likely touched:**
- `app/Http/Controllers/Viagens/*.php`
- `resources/views/viagens/*.blade.php`
- `routes/web.php`

**Estimated scope:** M

---

### Task 4.5: Testes Viagens
**Description:** Testes Viagens.

**Acceptance criteria:**
- [ ] Unit: TarifaService (sazonalidade, tipos passageiro), ViagemService (gerar partidas)
- [ ] Feature: CRUD rotas/viagens/partidas, programar viagem com múltiplas partidas

**Verification:**
- [ ] `composer pest --filter=Viagens --coverage --min=80` passa

**Dependencies:** Task 4.4

**Files likely touched:**
- `tests/Unit/Domain/Viagens/`
- `tests/Feature/Http/Controllers/Viagens/`

**Estimated scope:** M

---

## Checkpoint: Viagens
- [ ] Migrations rodam
- [ ] Testes passam
- [ ] Programar viagem com múltiplas partidas funciona no browser

---

## Phase 5: Tripulação Mínima (INAMAR)

> **Status geral:** ✅ Implementado no escopo mínimo (requisitos + tripulação embarcada + validação INAMAR + admin UI + testes).

### Task 5.1: Migrations Tripulação (4 tabelas)
**Description:** Tripulantes, certificados, tripulação mínima navio, escalas tripulante.

**Acceptance criteria:**
- [ ] `20261237_create_tripulantes_table.php`
- [ ] `20261238_create_certificados_tripulante_table.php`
- [ ] `20261239_create_tripulacao_minima_navio_table.php`
- [ ] `20261240_create_escalas_tripulante_table.php`
- [ ] `php console migrate` roda

**Verification:**
- [ ] `php console migrate:status` mostra 4 up

**Dependencies:** Checkpoint Navios, Checkpoint Viagens

**Files likely touched:**
- `database/migrations/2026123*_create_*_table.php` (4 files)

**Estimated scope:** S (4 files)

---

### Task 5.2: Entities + Services + Repositories Tripulação
**Description:** Domínio Tripulação Mínima.

**Acceptance criteria:**
- [ ] Entities: `Tripulante`, `CertificadoTripulante` (tipos: STCW_95, CERTIFICADO_MEDICO_INAMAR, RADIO_OPERADOR_GMDSS, BASICO_SEGURANCA, AVANCADO_SEGURANCA, PROFICIENCIA_EMBARCACAO), `TripulacaoMinimaNavio`, `EscalaTripulante`
- [ ] Services: `ValidacaoTripulacaoService` (valida tripulação mínima por partida + certificados válidos INAMAR)
- [ ] Repositories com interfaces

**Verification:**
- [ ] `composer pest --filter=Tripulacao` passa

**Dependencies:** Task 5.1

**Files likely touched:**
- `app/Domain/TripulacaoMinima/Entities/*.php` (4 files)
- `app/Domain/TripulacaoMinima/Services/*.php` (1 file)
- `app/Domain/TripulacaoMinima/Repositories/*.php` (8 files)
- `tests/Unit/Domain/TripulacaoMinima/`

**Estimated scope:** M (13+ files)

---

### Task 5.3: Models + Factories + Seeders Tripulação
**Description:** Models, Factories, Seeders (quadro INAMAR Ferry Tchowa).

**Acceptance criteria:**
- [ ] Models em `app/Infrastructure/Persistence/Eloquent/TripulacaoMinima/`
- [ ] `TripulacaoMinimaSeeder` — quadro mínimo Ferry Tchowa (1 Comandante, 1 Imediato, 2 Máquinas, 1 Enfermeiro, 2 Convés, 1 Cozinheiro = 8 mínimo), tipos certificados

**Verification:**
- [ ] `php console seed:run --class=TripulacaoMinimaSeeder` executa

**Dependencies:** Task 5.2

**Files likely touched:**
- `app/Infrastructure/Persistence/Eloquent/TripulacaoMinima/*.php`
- `database/factories/*Tripulante*.php`
- `database/seeds/TripulacaoMinimaSeeder.php`

**Estimated scope:** S

---

### Task 5.4: Controllers + Views Admin Tripulação (mínimo)
**Description:** Backoffice tripulação mínima.

**Acceptance criteria:**
- [ ] Controllers: `TripulanteController`, `CertificadoTripulanteController`, `EscalaTripulanteController`, `TripulacaoMinimaNavioController`
- [ ] Views: lista tripulação, validade certificados (alertas cor), escalas por partida, quadro mínimo por navio

**Verification:**
- [ ] `php console serve` → `/tripulacao` renderiza
- [ ] `composer pest --filter=TripulacaoControllers` passa

**Dependencies:** Task 5.3

**Files likely touched:**
- `app/Http/Controllers/Tripulacao/*.php`
- `resources/views/tripulacao/*.blade.php`
- `routes/web.php`

**Estimated scope:** S

---

### Task 5.5: Testes Tripulação
**Description:** Testes Tripulação Mínima.

**Acceptance criteria:**
- [ ] Unit: ValidacaoTripulacaoService (tripulação completa, certificado vencido bloqueia, conflito escala)
- [ ] Feature: CRUD tripulantes, certificados, escalas

**Verification:**
- [ ] `composer pest --filter=Tripulacao --coverage --min=80` passa

**Dependencies:** Task 5.4

**Files likely touched:**
- `tests/Unit/Domain/TripulacaoMinima/`
- `tests/Feature/Http/Controllers/Tripulacao/`

**Estimated scope:** S

---

## Checkpoint: Tripulação Mínima
- [ ] Migrations rodam
- [ ] Validação tripulação mínima + certificados funciona
- [ ] Testes passam

---

## Phase 6: Check-in/out (CORE OPERACIONAL)

> **Status geral:** ✅ Escopo acordado concluído (2026-12-22): check-in/out auditável, relatório de bordo assinado SHA256 com estados INAMAR, job/alertas operacionais e painéis admin. Opcionais futuros: terminal offline-first/PWA e notificações multi-canal.

### Task 6.1: Migrations Check-in/out, Relatórios e Alertas
**Description:** Consolida registos de auditoria de check-in/out, relatórios de bordo e alertas operacionais.

**Acceptance criteria:**
- [x] `20261222120000_create_checkin_auditorias_table.php`
- [x] `20261222120100_create_relatorios_bordo_table.php`
- [x] `20261222120200_create_alertas_operacionais_table.php`
- [x] `php console migrate` roda (aplicadas no DB local)

**Verification:**
- [x] `php console migrate:status` mostra 3 up
- [x] `php vendor/bin/pest --compact` = 144 passed (376 assertions)

**Dependencies:** Checkpoint Passageiros, Checkpoint Viagens, Checkpoint Tripulação

**Files likely touched:**
- `database/migrations/20261222*_create_*_table.php` (3 files)

**Estimated scope:** S (3 files)

---

### Task 6.2: Entities + Services Check-in (auditabilidade e INAMAR)
**Description:** Domínio Check-in/out com contexto operacional, relatório assinado e alertas.

**Acceptance criteria:**
- [x] Entities: `AuditoriaCheckin`, `RelatorioBordo`, `AlertaOperacional`; VOs `CheckinContexto`; enums `AcaoAuditoria`, `StatusRelatorioBordo`, `TipoAlertaOperacional`
- [x] Services: `AuditoriaCheckinService`, `ManifestoBordoService`, `RelatorioBordoService` (snapshot + hash SHA256 + HMAC + submissão INAMAR), `InamarSubmissionService`, `AlertaOperacionalService`; `CheckinPassageiroService` regista sucessos e falhas com contexto
- [x] Repositories com interfaces + implementações Eloquent + models em `Infrastructure/Persistence/Eloquent/Checkin`
- [x] `ProcessarRelatoriosBordoJob` + `php console inamar:processar` (via `console.dist`)

**Verification:**
- [x] `php vendor/bin/pest --filter=Fase6` passa (8 testes, integridade/assinatura/estados/job/páginas)

**Dependencies:** Task 6.1

**Files likely touched:**
- `app/Domain/Checkin/**`
- `app/Domain/Shared/Enums/{AcaoAuditoria,StatusRelatorioBordo,TipoAlertaOperacional}.php`
- `app/Infrastructure/Persistence/Eloquent/Checkin/*.php`
- `config/inamar.php`, `console.dist`, `app/Console/Commands/ProcessarInamarCommand.php`
- `tests/Feature/Fase6CheckinInamarFeatureTest.php`

**Estimated scope:** M

---

### Task 6.3: Terminal Check-in (Touch/QR/Offline) — CRÍTICO
**Description:** Interface terminal otimizada touch, busca QR/BI/reserva/nome, modo offline-first.

**Acceptance criteria:**
- [ ] Controller: `TerminalCheckinController` (API JSON + View)
- [ ] View: `resources/views/checkin/terminal.blade.php` — interface touch-friendly, botões grandes, busca por QR/BI/código reserva/nome
- [ ] Componente Alpine: `x-data="checkinTerminal()"` com:
  - Busca em tempo real (debounce 300ms)
  - Validação visual (verde/vermelho) passageiro
  - Registro bagagem (peso, tipo)
  - **Offline-first**: Service Worker (`public/sw.js`), IndexedDB (`idb` lib), queue de sync em background
  - Indicador status online/offline
  - Sync automático quando online
- [ ] Manifest PWA (`public/manifest.json`) para instalação no totem
- [ ] Rotas: `/checkin/terminal`, `/checkin/api/*`

**Verification:**
- [ ] `php console serve` → `/checkin/terminal` carrega em < 2s
- [ ] Funciona offline (desconectar rede → fazer check-in → reconectar → sync)
- [ ] `composer pest --filter=TerminalCheckin` passa (feature + browser tests)

**Dependencies:** Task 6.2

**Files likely touched:**
- `app/Http/Controllers/Checkin/TerminalCheckinController.php`
- `resources/views/checkin/terminal.blade.php`
- `resources/js/checkin/terminal.js` (Alpine component)
- `public/sw.js` (Service Worker)
- `public/manifest.json`
- `routes/web.php` + `routes/api.php` (se separar API)

**Estimated scope:** L (múltiplos arquivos, complexidade offline) — dividir em sub-tasks:
  - 6.3a: Terminal online (UI + API)
  - 6.3b: Service Worker + IndexedDB + Background Sync
  - 6.3c: PWA Manifest + Instalação totem

---

### Task 6.4: Relatório de Bordo PDF (INAMAR)
**Description:** Geração PDF oficial INAMAR via DomPDF + template Blade + assinatura hash.

**Progresso (2026-12-22):** PDF operacional de manifesto em `ManifestoBordoController::pdf()` + `resources/views/admin/viagens/manifesto-pdf.blade.php`; tabela `relatorios_bordo`, assinatura SHA256/HMAC persistida, estados INAMAR (`pendente/enviado/aceite/rejeitado`), submissão (`InamarSubmissionService`, simulação sem `INAMAR_API_URL`) e controller/painel em `RelatorioBordoController` + `resources/views/admin/relatorios/*`.

**Acceptance criteria:**
- [ ] Template Blade: `resources/views/checkin/relatorio-bordo.blade.php` — layout oficial INAMAR (cabeçalho Secil, dados partida, manifesto passageiros, tripulação, bagagem, carga, rodapé assinatura)
- [ ] Service: `RelatorioBordoPdfService` — DomPDF + template → PDF stream/download
- [ ] Assinatura digital: hash SHA256(manifesto_json + timestamp + comandante_id) salvo em `relatorios_bordo.assinatura_digital_hash`
- [ ] Controller: `RelatorioBordoController` (show PDF, download, regenerar)
- [ ] Status INAMAR: `pendente`, `enviado`, `aceite`, `rejeitado`

**Verification:**
- [ ] PDF gerado visualmente correto (testar no browser)
- [ ] `composer pest --filter=RelatorioBordoPdf` passa
- [ ] Hash assinatura válido (verificar integridade)

**Dependencies:** Task 6.2

**Files likely touched:**
- `app/Domain/Checkin/Services/RelatorioBordoPdfService.php`
- `resources/views/checkin/relatorio-bordo.blade.php`
- `app/Http/Controllers/Checkin/RelatorioBordoController.php`
- `routes/web.php`

**Estimated scope:** M

---

### Task 6.5: Lista de Bordo Tempo Real
**Description:** Interface tempo real quem está a bordo AGORA.

**Progresso parcial (2026-12-22):** Lista de bordo por viagem implementada em `/admin/viagens/{id}/manifesto` (`ManifestoBordoController::show()/dados()`, `resources/views/admin/viagens/manifesto.blade.php`) com contadores, filtro de estado, tabela de passageiros e tripulação, e auto-refresh Alpine via polling 30s. Pendente: filtros adicionais (navio/classe/porto), export CSV, rota `/checkin/lista-bordo`.

**Acceptance criteria:**
- [ ] Controller: `ListaBordoController` (API + View)
- [ ] View: `resources/views/checkin/lista-bordo.blade.php` — tabela passageiros + tripulação, filtros: partida, navio, classe, porto embarque, status (embarcado/desembarcado)
- [ ] Auto-refresh Alpine (polling 30s ou WebSocket se disponível)
- [ ] Contadores: total passageiros, total tripulantes, total bagagens, peso bagagem
- [ ] Export CSV/PDF

**Verification:**
- [ ] `php console serve` → `/checkin/lista-bordo` atualiza em tempo real
- [ ] `composer pest --filter=ListaBordo` passa

**Dependencies:** Task 6.2

**Files likely touched:**
- `app/Http/Controllers/Checkin/ListaBordoController.php`
- `resources/views/checkin/lista-bordo.blade.php`
- `resources/js/checkin/lista-bordo.js` (Alpine)
- `routes/web.php`

**Estimated scope:** S

---

### Task 6.6: Alertas Operacionais (Jobs + Notificações)
**Description:** Jobs assíncronos para alertas + integração notificações.

**Acceptance criteria:**
- [ ] Jobs: `NoShowDetectionJob` (roda 30min antes cada partida → alerta passageiros confirmados sem check-in), `CapacidadeCriticaJob` (roda 1h antes → alerta se >90%), `TripulacaoMinimaIncompletaJob` (roda 2h antes → valida quadro mínimo), `DocumentoVencidoJob` (diário → alerta docs passageiro/tripulante/navio vencendo 30/15/5 dias)
- [ ] Queue: database driver (Illuminate Queue + Capsule)
- [ ] Workers: `php console queue:work` (comando a criar)
- [ ] Notificações: WhatsApp (Z-API), SMS (Unitel/Movicel), Email — `NotificationService` com drivers

**Verification:**
- [ ] Jobs disparam no horário correto (testar com partidas agendadas)
- [ ] `composer pest --filter=AlertasJobs` passa
- [ ] Notificações enviadas (log/queue)

**Dependencies:** Task 6.2, Task 8.1 (Notificações — pode paralelizar)

**Files likely touched:**
- `app/Domain/Checkin/Jobs/*.php` (4 files)
- `app/Infrastructure/Notifications/NotificationService.php`
- `app/Infrastructure/Notifications/Drivers/*.php` (WhatsApp, SMS, Email)
- `console` command `queue:work`

**Estimated scope:** M

---

### Task 6.7: Testes Check-in (Unit + Feature + Browser)
**Description:** Testes completos Check-in/out.

**Acceptance criteria:**
- [ ] Unit: CheckinService validações, RelatorioBordoService PDF, EmbarqueService orquestração
- [ ] Feature: Check-in passageiro (QR/BI/reserva), Check-in tripulação, Check-out, Relatório PDF
- [ ] Browser (DevTools MCP): Terminal touch/QR, offline sync, lista bordo tempo real, alertas
- [ ] Coverage ≥ 80% módulo Checkin

**Verification:**
- [ ] `composer pest --filter=Checkin --coverage --min=80` passa

**Dependencies:** Task 6.3, 6.4, 6.5, 6.6

**Files likely touched:**
- `tests/Unit/Domain/Checkin/`
- `tests/Feature/Http/Controllers/Checkin/`
- `tests/Browser/Checkin/` (se DevTools MCP)

**Estimated scope:** L — dividir em sub-tasks

---

## Checkpoint: Check-in/out CORE
- [x] Migrations rodam
- [ ] Terminal check-in offline-first/PWA (opcional; online funcional)
- [x] Relatório de bordo PDF INAMAR gera corretamente + relatório assinado/estados INAMAR
- [x] Lista de bordo tempo real atualiza (polling 30s)
- [x] Alertas operacionais disparam e podem ser resolvidos
- [x] Testes passam (144 passed, 376 assertions)

---

## Phase 7: Dashboard & Relatórios Cross-Domain

> **Status geral:** ✅ Implementado (cobertura não medida localmente: sem Xdebug/PCOV).

### Task 7.1: Dashboard Operacional
**Description:** Dashboard principal com KPIs tempo real.

**Acceptance criteria:**
- [x] Controller: `App\Http\Controllers\Admin\DashboardController` (`index()`, `data()`)
- [x] View: `resources/views/admin/dashboard.blade.php` (padrão do backoffice; `/dashboard` e `/admin/dashboard`)
- [x] Cards: passageiros a bordo agora, ocupação por navio/rota (%), certificados vencendo (30/15/5 dias), no-show rate (%), receita dia/semana/mês (AOA)
- [x] Gráficos: Chart.js 4 (ocupação 7 dias, receita 30 dias, no-show por rota)
- [x] Auto-refresh 60s (Alpine + `setInterval`, pausa em aba oculta)

**Verification:**
- [x] `php console serve` → `/dashboard` carrega < 2s (~0,8s validado em browser)
- [x] `composer pest --filter=Dashboard` passa

**Dependencies:** Checkpoint Check-in/out

**Files likely touched:**
- `app/Http/Controllers/DashboardController.php`
- `resources/views/dashboard/index.blade.php`
- `resources/js/dashboard.js`
- `routes/web.php`

**Estimated scope:** M

---

### Task 7.2: Relatórios Gerenciais
**Description:** Relatórios exportáveis (CSV/PDF).

**Acceptance criteria:**
- [x] Services: `RelatorioOcupacaoService`, `RelatorioReceitaService`, `RelatorioPontualidadeService`, `RelatorioNoShowService` (+ `FiltrosRelatorio`, `RelatorioExportService`, `DashboardService` em `app/Domain/Relatorios/Services/`)
- [x] Views: `resources/views/admin/relatorios-gerenciais/{index,pdf}.blade.php` com filtros data/rota/navio/forma de pagamento
- [x] Export: CSV UTF-8 BOM (`fputcsv`) + PDF (DomPDF)
- [x] Relatórios: ocupação por rota/navio, receita por período/forma de pagamento, pontualidade (ATA vs ETA), no-show por partida/rota

**Verification:**
- [x] Export CSV/PDF funciona (validado em testes e browser)
- [x] `composer pest --filter=Relatorios` passa

**Dependencies:** Task 7.1

**Files likely touched:**
- `app/Domain/Relatorios/Services/*.php`
- `app/Http/Controllers/RelatoriosController.php`
- `resources/views/relatorios/*.blade.php`
- `routes/web.php`

**Estimated scope:** M

---

### Task 7.3: Testes Dashboard
**Description:** Testes Dashboard + Relatórios.

**Acceptance criteria:**
- [x] Feature: `tests/Feature/DashboardFase7FeatureTest.php`, `tests/Feature/RelatoriosFase7FeatureTest.php` (KPIs, JSON, CSV/PDF, autorização fail-closed)
- [ ] Coverage ≥ 80% (pendente de Xdebug/PCOV no ambiente local)

**Verification:**
- [ ] `composer pest --filter=Dashboard,Relatorios --coverage --min=80` passa (requer Xdebug/PCOV)
- [x] `composer pest --filter=Dashboard` e `composer pest --filter=Relatorios` passam

**Dependencies:** Task 7.2

**Files likely touched:**
- `tests/Feature/Http/Controllers/Dashboard/`
- `tests/Feature/Http/Controllers/Relatorios/`

**Estimated scope:** S

---

## Checkpoint: Dashboard
- [x] Dashboard carrega < 2s
- [x] Relatórios exportam corretamente

---

## Phase 8: Notificações & Integrações

> **Status geral:** ⏳ Parcial — 8.1 e 8.2 concluídos em `feat/fase8-notificacoes-integracoes` (modo simulação/mock); 8.3–8.6 pendentes.

### Task 8.1: Sistema Notificações (WhatsApp, SMS, Email)
**Description:** Serviço unificado notificações multi-canal.

**Acceptance criteria:**
- [x] `NotificationService` com drivers: `WhatsAppDriver` (Z-API Angola), `SmsDriver` (Unitel/Movicel), `EmailDriver` (SMTP)
- [x] Templates Blade: `resources/views/notifications/*.blade.php` (confirmação reserva, lembrete check-in 24h/2h, no-show, atraso, cancelamento, fatura)
- [x] Queue jobs: `SendNotificationJob` (assíncrono, retry 3x, backoff)
- [x] Log notificações enviadas/falhas (tabela `notification_logs`)

**Verification:**
- [x] `php vendor/bin/pest --filter=Fase8` passa
- [x] Envio teste WhatsApp/SMS/Email funciona (modo simulação via painel `/admin/notificacoes` e `php console notifications:processar`)

**Dependencies:** Task 0.1 (dependências), Phase 0-6 (eventos domínio)

**Files likely touched:**
- `app/Domain/Notifications/Services/NotificationService.php`
- `app/Domain/Notifications/Drivers/*.php`
- `app/Domain/Notifications/Jobs/SendNotificationJob.php`
- `resources/views/notifications/*.blade.php`
- `database/migrations/*_create_notification_logs_table.php`

**Estimated scope:** M

---

### Task 8.2: Integração Portal Vendas (`prt.secilmaritima.ao`)
**Description:** Webhook para receber reservas do portal.

**Acceptance criteria:**
- [x] Controller: `PortalVendasWebhookController` (POST `/webhook/portal-vendas`)
- [x] Validação payload (assinatura HMAC ou Bearer token)
- [x] Processa: cria Passageiro (se novo) → Reserva → Passagem → QR code
- [x] Resposta JSON: `{ success: true, reserva_id, passagem_id, qr_code }` ou erro
- [x] Logs webhook (tabela `webhook_logs`) para debug/reprocessamento
- [x] Idempotência (mesmo `codigo_reserva` não duplica)

**Verification:**
- [x] `php vendor/bin/pest --filter=Fase8` passa
- [x] Teste manual: `curl -X POST ...` cria reserva completa (com `X-Portal-Signature`)

**Dependencies:** Task 2 (Passageiros), Task 8.1 (Notificações para confirmação)

**Files likely touched:**
- `app/Http/Controllers/Webhook/PortalVendasWebhookController.php`
- `routes/web.php` (ou `routes/api.php`)
- `database/migrations/*_create_webhook_logs_table.php`

**Estimated scope:** S

---

### Task 8.3: Multicaixa Express (se sandbox)
**Description:** Integração pagamento Multicaixa Express.

**Acceptance criteria:**
- [ ] `MulticaixaExpressService` (payment intent, callback, confirmação)
- [ ] Sandbox configurado (credenciais test)
- [ ] Fluxo: reserva pendente → payment intent → redirect Multicaixa → callback → confirma reserva + emite passagem
- [ ] Mock gateway se sandbox indisponível

**Verification:**
- [ ] `composer pest --filter=Multicaixa` passa (com mock)
- [ ] Fluxo completo testado em staging

**Dependencies:** Task 8.2, Task 2 (ReservaService)

**Files likely touched:**
- `app/Infrastructure/Payments/MulticaixaExpressService.php`
- `app/Http/Controllers/Payments/MulticaixaCallbackController.php`

**Estimated scope:** S (pode adiar se sandbox não disponível)

---

### Task 8.4: AIS/Posição (se API)
**Description:** Integração provedor AIS para posição navios.

**Acceptance criteria:**
- [ ] `AisIntegrationService` (polling MarineTraffic/FleetMon/exactEarth)
- [ ] Job `SyncPosicoesNavioJob` (roda a cada 5-15min)
- [ ] Armazena em `posicoes_navio` com `fonte = 'AIS'`
- [ ] Fallback: entrada manual capitão/rádio

**Verification:**
- [ ] `composer pest --filter=Ais` passa

**Dependencies:** Task 3 (Navios)

**Files likely touched:**
- `app/Infrastructure/Integrations/AisIntegrationService.php`
- `app/Domain/Navios/Jobs/SyncPosicoesNavioJob.php`

**Estimated scope:** S (pode adiar se API não disponível)

---

### Task 8.5: INAMAR API (se disponível)
**Description:** Integração autoridade marítima.

**Acceptance criteria:**
- [ ] `InamarApiService` (envio relatório bordo, consulta validade docs navio)
- [ ] Job `EnviarRelatorioBordoInamarJob` (após geração PDF)
- [ ] Atualiza `relatorios_bordo.status_inamar`

**Verification:**
- [ ] `composer pest --filter=Inamar` passa

**Dependencies:** Task 6.4 (Relatório Bordo)

**Files likely touched:**
- `app/Infrastructure/Integrations/InamarApiService.php`
- `app/Domain/Checkin/Jobs/EnviarRelatorioBordoInamarJob.php`

**Estimated scope:** S (pode adiar se API não disponível)

---

### Task 8.6: Testes Integrações
**Description:** Testes integrações externas.

**Acceptance criteria:**
- [ ] Feature: Webhook portal vendas processa reserva, Multicaixa mock, AIS mock, INAMAR mock
- [ ] Contract tests (Pact ou similar) se APIs externas

**Verification:**
- [ ] `composer pest --filter=Integracoes` passa

**Dependencies:** Task 8.1-8.5

**Files likely touched:**
- `tests/Feature/Integrations/`

**Estimated scope:** S

---

## Checkpoint: Integrações
- [ ] Webhook portal vendas processa reserva
- [ ] Notificações WhatsApp/SMS/Email disparam
- [ ] Testes passam

---

## Phase 9: Polish & Hardening

> **Status geral:** ⏳ Pendente (hardening de segurança/CSRF/authz é prioridade).

### Task 9.1: Segurança & Hardening
**Description:** Rate limiting, anti-IDOR, sanitização, logs auditoria.

**Acceptance criteria:**
- [ ] Rate limiting: `throttle:30,1` em rotas check-in terminal, `throttle:10,1` em webhook
- [ ] Anti-IDOR: `exists:table,column,empresa_id,{$id}` em todos controllers (se multi-empresa) ou validação ownership
- [ ] Sanitização uploads: valida MIME, tamanho, extensão; armazena fora `public/`
- [ ] Logs auditoria: tabela `audit_logs` (user_id, action, model, model_id, old_values, new_values, ip, user_agent) — observers em models críticos
- [ ] Headers segurança: CSP, HSTS, X-Frame-Options via middleware

**Verification:**
- [ ] `composer pest --filter=Security` passa
- [ ] `npm audit` passa
- [ ] Penetration test básico (OWASP ZAP ou similar)

**Dependencies:** Todos phases anteriores

**Files likely touched:**
- `app/Http/Middleware/*.php`
- `app/Observers/AuditObserver.php`
- `database/migrations/*_create_audit_logs_table.php`
- `config/cors.php`, `config/security.php` (se criar)

**Estimated scope:** M

---

### Task 9.2: Performance
**Description:** Otimizações DB, eager loading, cache.

**Acceptance criteria:**
- [ ] Índices DB: `EXPLAIN` queries críticas (check-in busca, lista bordo, dashboard) → adicionar índices compostos
- [ ] Eager loading `with()` em todas relações (N+1 eliminado)
- [ ] Cache config/view: `php console config:cache` equivalente (criar comando)
- [ ] Query otimizadas: `RelatorioBordoService` usa chunk para muitos passageiros
- [ ] Vite production build: `npm run build` → `public/assets` otimizado

**Verification:**
- [ ] `php console serve` → `/checkin/terminal` TTFB < 500ms
- [ ] `composer pest --filter=Performance` (benchmarks)
- [ ] `npm run build` gera assets minificados

**Dependencies:** Phase 0-8

**Files likely touched:**
- `database/migrations/*_add_indexes.php` (novas migrations)
- `app/Console/Commands/CacheConfig.php` (novo comando)
- `vite.config.js` (production config)
- Controllers/Services (adicionar `with()`)

**Estimated scope:** M

---

### Task 9.3: Acessibilidade (WCAG 2.1 AA)
**Description:** Terminal check-in e relatórios acessíveis.

**Acceptance criteria:**
- [ ] Terminal check-in: contraste ≥ 4.5:1, foco visível (outline), labels ARIA em inputs, navegação teclado (Tab/Enter), screen reader friendly (live regions para status)
- [ ] Relatórios: estrutura semântica (headings, tables com scope, alt text em imagens)
- [ ] Cores: não depender só de cor para informação (ícones + texto)
- [ ] Teste: axe-core ou Lighthouse accessibility ≥ 90

**Verification:**
- [ ] `composer pest --filter=Accessibility` (browser tests com axe)
- [ ] Lighthouse accessibility score ≥ 90 em `/checkin/terminal` e `/checkin/lista-bordo`

**Dependencies:** Task 6.3, 6.5, 7.1

**Files likely touched:**
- `resources/views/checkin/terminal.blade.php`
- `resources/views/checkin/lista-bordo.blade.php`
- `resources/views/dashboard/index.blade.php`
- `resources/css/app.css` (contraste, focus styles)

**Estimated scope:** S

---

### Task 9.4: Documentação
**Description:** Docs técnicas e deployment.

**Acceptance criteria:**
- [ ] `README.md` atualizado (setup, comandos, arquitetura)
- [ ] `docs/architecture.md` (decisões, diagramas Mermaid: domínio, infra, fluxo check-in)
- [ ] `docs/api.md` (endpoints webhook portal vendas, API terminal check-in, webhooks notificações)
- [ ] `docs/deployment.md` (prod: Ubuntu 22.04, PHP-FPM, Nginx, SSL Let's Encrypt, systemd services para queue workers, scheduler, backup DB, monitoramento)
- [ ] `docs/operations.md` (rotinas: deploy, rollback, backup/restore, logs, scaling)

**Verification:**
- [ ] Docs renderizam no GitHub/GitLab
- [ ] Novo dev consegue setup seguindo README

**Dependencies:** Todos

**Files likely touched:**
- `README.md`
- `docs/architecture.md`
- `docs/api.md`
- `docs/deployment.md`
- `docs/operations.md`

**Estimated scope:** M

---

### Task 9.5: Testes Finais + Build + Smoke Test
**Description:** Validação final completa.

**Acceptance criteria:**
- [ ] `composer pint --test` passa (zero erros)
- [ ] `composer pest --coverage --min=80` passa (coverage global ≥ 80%)
- [ ] `npm run build` (Vite production) — assets em `public/assets` minificados, hashes
- [ ] Smoke test fluxo completo manual:
  1. Criar passageiro (BI válido)
  2. Fazer reserva (Luanda→Cabinda, classe executiva)
  3. Pagar (mock Multicaixa) → confirma reserva
  4. Emitir passagem + QR
  5. Check-in terminal (QR) → passageiro embarcado
  6. Check-in tripulação (valida certificados)
  7. Gerar relatório de bordo PDF INAMAR
  8. Check-out passageiro (Cabinda)
  9. Verificar dashboard: ocupação, receita, no-show
  10. Exportar relatório ocupação CSV

**Verification:**
- [ ] Todos comandos acima passam
- [ ] Smoke test documentando evidências (screenshots/logs)

**Dependencies:** Todos phases

**Files likely touched:**
- Nenhum novo (validação existente)

**Estimated scope:** M (tempo de execução)

---

---

## Task Summary by Phase

| Phase | Tasks | Estimated Total |
|-------|-------|-----------------|
| 0: Foundation | 6 | ~20 files |
| 1: Portos | 3 | ~8 files |
| 2: Passageiros (CORE) | 8 | ~60+ files |
| 3: Navios | 5 | ~50+ files |
| 4: Viagens | 5 | ~40+ files |
| 5: Tripulação Mínima | 5 | ~30+ files |
| 6: Check-in/out (CORE) | 7 | ~50+ files |
| 7: Dashboard | 3 | ~20 files |
| 8: Integrações | 6 | ~25 files |
| 9: Polish | 5 | ~20 files |
| **Total** | **53 tasks** | **~320+ files** |

---

## Next Actions
1. **Validar UI/fluxos no browser** após a migração Tailwind v4 (sidebar colapsada, `status-*`/`badge-*` dinâmicos, terminal touch, manifesto/PDF).
2. **Fase 7 — Dashboard & Relatórios Gerenciais** (KPIs tempo real, export CSV/PDF de ocupação/receita/pontualidade/no-show).
3. **Criar factories/seeders formais de demo** (`database/factories`, `database/seeds`) para Portos/Roles/Admin/Passageiros/Navios/Viagens.
4. **Fase 9 — Performance, Acessibilidade e Documentação**: índices/EXPLAIN, axe-core/Lighthouse ≥ 90, `README.md` + `docs/{architecture,api,deployment,operations}.md` (com exceções em `.gitignore`), redução progressiva do `phpstan-baseline.neon`.
5. **Fase 8 — Notificações & Integrações** (WhatsApp/SMS/Email, portal vendas, Multicaixa, AIS/INAMAR) mediante credenciais.
6. **Atualizar este TODO/plan.md** continuamente após cada entrega.

---
*Última atualização: 2026-12-24*
*Baseado em: tasks/plan.md (spec Secil Marítima)*
