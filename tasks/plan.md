# Implementation Plan: Secil Marítima — Logística de Passageiros, Navios e Check-in/out (Angola)

## Overview
Sistema core operacional da Secil Marítima (single-tenant, Angola) para **Passageiros (CORE)**, **Navios**, **Viagens/Partidas**, **Tripulação Mínima (INAMAR)** e **Check-in/out** em terminal.
Stack: **PHP 8.4** + Illuminate components (container/database/validation/routing/etc.) + **BladeOne** + **Phinx** + **Vite/Tailwind/Alpine** + Pest/Pint. MySQL only, timezone `Africa/Luanda`, locale `pt_AO`.

## Status (atualizado em 2026-12-22)

### Concluído (evidência no código/testes)
- **Fase 0 — Fundação (maioria):** dependências Composer configuradas (`spatie/laravel-permission`, `dompdf/dompdf`, `intervention/image`, Pest/Pint), `config/app.php` com timezone/locale/Permission provider, Domain Shared (VOs: `ValorAOA`, `TipoDocumentoAngola`, `CodigoReserva`, `ImoNumber`; Enums: `StatusPassagem`, `StatusPartida`, `FuncaoTripulante`, `TipoDocumentoNavio`; `BaseEntity`, `DomainException`, traits), bootstrap com DI/container/validation (`Request::validate()` + `DatabasePresenceVerifier`) e bindings.
- **Fase 1 — Portos (parcial):** migration `create_portos_table`, model Eloquent `Porto`, repository/interface implementados. **Falta:** seeder/factory dedicado em `database/seeders/` (não encontrado no repo).
- **Fase 2 — Passageiros CORE (implementado):** migrations (passageiros, documentos_pax, reservas, passagens, bagagens, necessidades_especiais), entities/repositories/services/models Eloquent, controllers admin + views Blade (`admin/passageiros/*`), testes unit/feature.
- **Fase 3 — Navios (implementado):** migration, entity/repository/service/model, controller admin + views (`admin/navios/*`), testes feature.
- **Fase 4 — Viagens (implementado):** migration, entity/repository/service/model, controller admin + views (`admin/viagens/*`), transições de estado/capacidade, testes feature.
- **Fase 5 — Tripulação Mínima / INAMAR (implementado):** migrations (requisitos + tripulação embarcada), entity/repository/service/models, controller admin + views (`admin/tripulacao/*`), validação INAMAR, testes feature.
- **Fase 6 — Check-in/out (escopo acordado concluído):** `TerminalController` com endpoints JSON (`/terminal/checkin/buscar`, `/terminal/checkin/{id}`, `/terminal/checkout/{id}`) e UI `resources/views/terminal/checkin.blade.php` (Alpine); Manifesto de Bordo `/admin/viagens/{id}/manifesto` (HTML com polling Alpine 30s), `/dados` (JSON) e `/pdf` (DomPDF); **auditabilidade** (`checkin_auditorias`, `CheckinContexto` quem/quando/terminal/motivo em sucessos/falhas/no-show), **relatórios assinados** (`relatorios_bordo`, hash SHA256 + HMAC, estados INAMAR `pendente/enviado/aceite/rejeitado`, `InamarSubmissionService` com modo simulação), **jobs/alertas** (`ProcessarRelatoriosBordoJob`, `php console inamar:processar`, `alertas_operacionais`) e painéis `/admin/auditoria`, `/admin/relatorios`, `/admin/alertas`. Testes: `ManifestoBordoFeatureTest`, `Fase6CheckinInamarFeatureTest`. **Opcional futuro:** sync offline/PWA e notificações multi-canal.
- **Ferramentas MCP:** `.mcp.json` inclui `sala-boost`, `context7` e `chrome-devtools` (`npx -y chrome-devtools-mcp@latest`).

### Validação registrada
- Handoff anterior: `php vendor/bin/pint` limpo; `php vendor/bin/pest --compact` → **133 passed (304 assertions)**; `npm run build` ok; smoke HTTP local 200 em páginas-chave/API terminal.
- Branch `feat/checkin-bordo-manifesto`: `php vendor/bin/pint --test` limpo; `php vendor/bin/pest --compact` → **144 passed (376 assertions)**; `composer validate --strict` ok; `npm run build -- --bypass-lock` ok; `php console inamar:processar` ok; Chrome headless (CDP) desktop/mobile sem erros de console.

### Observações / dívida conhecida
- `pest.php` na raiz não existe (Pest usa `tests/Pest.php` + `phpunit.xml`); Task 0.5 do plano original está parcialmente desalinhada com o estado real.
- DomPDF está instalado como `dompdf/dompdf` (não `barryvdh/laravel-dompdf` provider).
- `HasUlid` usa UUID v4 (nome legado) — decidir se mantém ou migra para ULID real.
- Seeders Phinx existem em `database/seeds/` (Porto/Navio/Passageiro/RolesAndPermissions/User); `database/seeders/` (Laravel) está vazio. Existe `database/factories/PortoFactory.php`. Falta padronizar bootstrap/demo idempotente completo.
- Testes rodam contra MySQL local `secil` (não `:memory:`); há risco de resíduos de dados smoke.
- Sem CSRF/method-spoofing/authz granular nas rotas admin/terminal (update/delete usam POST por limitação atual).
- Resíduos de smoke test locais identificados foram removidos em 2026-04-20 (`navios.id=452` Smoke Test Navio + `tripulacao_minima.id=824`).

## Architecture Decisions
| Decisão | Rationale |
|---|---|
| DDD-lite modular (`app/Domain/*`) + Eloquent em `app/Infrastructure/Persistence/Eloquent/*` | Isola domínio e facilita testes/evolução |
| VOs/Enums para conceitos críticos | Type safety e validação centralizada |
| Repositórios por interface + DI no `bootstrap/app.php` | Contratos explícitos para services/controllers |
| Phinx migrations additive (`change()`, `version_order: creation`) | Histórico seguro e compatível com MySQL |
| Controllers admin web: `flash()` + `redirect(url(...))` / `back()` | Padrão do framework (sem helper `response()`) |
| Validação via macro `Request::validate()` + `DatabasePresenceVerifier` | Illuminate Validation no setup sem Laravel completo |
| Terminal check-in via endpoints JSON + Alpine | UI touch-friendly integrada ao domínio existente |
| Sem CSRF/method spoofing global (por enquanto) | Rotas sensíveis usam POST; hardening pendente |

## Next Steps (prioridade)
1. **Limpeza/consistência de base:** padronizar seeders formais (portos, roles/perms, admin, dados demo) para bootstrap reproduzível.
2. **Segurança/hardening:** CSRF, autorização por roles/permissions em rotas/controllers, validação de uploads/documentos, revisão de exposição de endpoints terminal.
4. **Fase 7:** dashboard operacional + relatórios gerenciais mínimos.
5. **Fase 8:** integrações reais (notificações, portal vendas, Multicaixa, AIS/INAMAR) conforme credenciais/decisões.
6. **Fase 9:** acessibilidade/performance/documentação + validação browser via Chrome DevTools MCP e smoke final.

## Risks / Open Questions
- DB de testes = MySQL local `secil` (não isolado): precisa política de cleanup/transactional strategy.
- Seeders ausentes dificultam setup reproduzível.
- AuthZ/CSRF incompletos em áreas administrativas/terminal.
- INAMAR/Multicaixa/AIS/WhatsApp dependem de sandbox/credenciais e escopo funcional.
- `tasks/todo.md` deve refletir progresso detalhado por task; este plano é o resumo executivo/técnico.
