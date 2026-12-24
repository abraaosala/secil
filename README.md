# Secil Marítima — Gestão de Passageiros e Terminais Marítimos

Sistema operacional web para logística de passageiros, navios e check-in/out dos terminais marítimos da Secil Marítima (Angola). Construído sobre o boilerplate [`sala/framework`](https://github.com/salasolucoes/framework): componentes **Illuminate 12** e **Symfony** soltos (sem `laravel/framework`), **BladeOne**, **Phinx**, **MySQL**, **Vite 8 + Tailwind 4 + Alpine 3**.

Inclui gestão de portos, navios, viagens, passageiros, documentos angolanos, reservas, passagens com QR code, bagagens, tripulação mínima INAMAR, manifesto e relatórios de bordo assinados, dashboard, notificações multi-canal e integração por webhook com o Portal de Vendas (`prt.secilmaritima.ao`).

## Requisitos

- **PHP `^8.4`** (extensões `dom`, `mbstring`, `curl`, `json`, `libxml`, `zip`, `pdo_mysql`)
- **Composer 2**
- **MySQL 8.4** — `DB_DATABASE` deve satisfazer `/^[A-Za-z0-9_]+$/` (apenas MySQL)
- **Node.js `^22` + npm** (build de assets)

## Instalação e arranque

```bash
composer install          # cria automaticamente o executável `console` a partir de console.dist
npm ci
cp .env.example .env      # ajustar DB_* (e credenciais das integrações, se aplicável)

php console db:create
php console migrate -n
php console db:seed -s RolesAndPermissionsSeeder -n
php console db:seed -s PortoSeeder -n
php console db:seed -s UserSeeder -n

php console serve         # PHP built-in em http://127.0.0.1:8000 + vite build --watch
```

Por omissão, `UserSeeder` cria o utilizador de desenvolvimento `admin@secil.co.ao` / `admin123`. Para outro host/porta: `php console serve --host=0.0.0.0 --port=8080`.

> `composer.lock` **não está versionado**; as dependências são resolvidas a cada instalação/update. O CI usa `composer update` e basa o cache de Composer em `composer.json`.

## Variáveis de ambiente

Todas as chaves `env()` estão documentadas em [`.env.example`](.env.example) (42 variáveis). Resumo:

| Grupo | Variáveis principais | Notas |
|---|---|---|
| Aplicação | `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL`, `APP_TIMEZONE=Africa/Luanda`, `APP_LOCALE=pt_AO`, `APP_FALLBACK_LOCALE`, `CACHE_DRIVER` | `session_start()` é feito antes do bootstrap em `public/index.php` |
| Base de dados | `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE=secil`, `DB_USERNAME`, `DB_PASSWORD` | Phinx lê `$_ENV` directamente em `phinx.php` |
| INAMAR (Fase 6) | `INAMAR_ASSINATURA_SECRET`, `INAMAR_API_URL`, `INAMAR_API_TOKEN`, `INAMAR_TIMEOUT`, `INAMAR_INTERVALO_ENVIO_MINUTOS`, `INAMAR_LIMITE_RESPOSTA_MINUTOS` | Sem `INAMAR_API_URL`, o envio opera em simulação |
| Notificações (Fase 8.1) | `NOTIFICATION_MODO_SIMULACAO=true`, `NOTIFICATION_CANAL_PADRAO=whatsapp`, `ZAPI_*`, `SMS_*`, `MAIL_*`, `NOTIFICATION_MAX_TENTATIVAS=3`, `NOTIFICATION_BACKOFF_SEGUNDOS=30` | **Modo simulação por omissão**: nada é enviado externamente; tudo fica em `notification_logs` |
| Portal Vendas (Fase 8.2) | `PORTAL_VENDAS_HMAC_SECRET`, `PORTAL_VENDAS_BEARER_TOKEN`, `PORTAL_VENDAS_TIMEOUT` | Segredo de dev partilhado com o portal para HMAC-SHA256 |

## Funcionalidades e rotas principais

| Área | Rotas / Comandos |
|---|---|
| Página inicial e autenticação | `/`, `/login`, `/logout`, `/dashboard` |
| Admin — cadastros | `/admin/passageiros`, `/admin/reservas`, `/admin/passagens`, `/admin/bagagens`, `/admin/navios`, `/admin/viagens`, `/admin/tripulacao/*` |
| Terminal de check-in | `/terminal`, `/terminal/checkin/{qrCode?}`, APIs em `/terminal/*` |
| Manifesto e INAMAR | `/admin/viagens/{id}/manifesto` (HTML, JSON, PDF), `/admin/auditoria`, `/admin/relatorios`, `/admin/alertas`; `php console inamar:processar` |
| Dashboard e relatórios gerenciais | `/admin/dashboard`, `/admin/dashboard/data`, `/admin/relatorios-gerenciais` (export CSV/PDF) |
| Notificações | `/admin/notificacoes` (envio de teste e processamento), `php console notifications:processar` |
| Webhook Portal Vendas | `POST /webhook/portal-vendas`, painel `/admin/webhooks` |
| Segurança | CSRF em formulários, RBAC *fail-closed* (`spatie/laravel-permission`), headers CSP/HSTS, `audit_logs` via observers, rate limiting |

## Webhook do Portal de Vendas

`POST /webhook/portal-vendas` — fora de CSRF e sem sessão, com `security` e `throttle:60,60`.

**Autenticação** (uma das duas):
- `X-Portal-Signature: sha256=<hash_hmac_sha256(corpo_bruto, PORTAL_VENDAS_HMAC_SECRET)>` (preferido)
- `Authorization: Bearer <PORTAL_VENDAS_BEARER_TOKEN>` (alternativo, quando o header de assinatura não está presente)

**Payload** (exemplo):

```json
{
  "evento_id": "evt-001",
  "codigo_reserva": "F8WEB001",
  "partida_id": "12",
  "valor_total_kz": 12500.0,
  "forma_pagamento": "multicaixa",
  "classe": "economica",
  "passageiro": {
    "nome_completo": "Maria Silva",
    "tipo_documento": "bi",
    "numero_documento": "123456789AB123",
    "telefone": "+244923000001",
    "email": "maria@exemplo.ao"
  }
}
```

`partida_id` refere-se ao `id` de uma **viagem** (`viagens`). O processamento cria/reutiliza o passageiro e o documento, cria e confirma a reserva, emite a passagem e o QR code, dispara notificações de confirmação (WhatsApp/Email) e regista tudo em `webhook_logs`.

**Idempotência**: um `codigo_reserva` já existente não duplica a reserva — devolve os dados existentes com `200` e log `duplicado`.

| HTTP | Significado |
|---|---|
| `201` | Reserva/passagem criadas (`success`, `reserva_id`, `passagem_id`, `qr_code`, `log_id`) |
| `200` | Duplicado (idempotência) |
| `400` | JSON inválido |
| `422` | Credenciais ou dados inválidos (`message`, `log_id`) |
| `500` | Erro interno (detalhe em `webhook_logs.erro`) |

Exemplo de chamada (PowerShell):

```powershell
$corpo = '{"evento_id":"evt-001","codigo_reserva":"F8WEB001","partida_id":"12","valor_total_kz":12500,"forma_pagamento":"multicaixa","classe":"economica","passageiro":{"nome_completo":"Maria Silva","tipo_documento":"bi","numero_documento":"123456789AB123","telefone":"+244923000001"}}'
$sig = "sha256=" + ((HMACSHA256([Text.Encoding]::UTF8.GetBytes($corpo), [Text.Encoding]::UTF8.GetBytes("secil-portal-dev-secret-2026")) | ForEach-Object { $_.ToString("x2") }) -join "")
curl -i -X POST http://localhost:8000/webhook/portal-vendas -H "Content-Type: application/json" -H "X-Portal-Signature: $sig" -d $corpo
```

## Comandos CLI

`php console list` lista todos os comandos. Principais:

| Comando | Função |
|---|---|
| `php console serve` | Servidor PHP + watch Vite |
| `php console migrate` / `migrate:status` / `rollback` | Migrações Phinx (`version_order: creation`, prefixo `YYYYMMDDHHMMSS`) |
| `php console db:create` / `db:drop` / `db:export` / `db:seed` | Base de dados e seeders |
| `php console make:controller\|model\|service\|middleware\|repository\|view\|migration\|seed <Nome>` | Geradores de código |
| `php console inamar:processar` | Gera/envia relatórios de bordo pendentes e processa alertas INAMAR |
| `php console notifications:processar` | Envio e retry de notificações pendentes |
| `php console tinker` | REPL para explorar a aplicação e a BD |

## Estrutura do projecto

```text
app/
  Console/Commands/       # Comandos próprios (inamar:processar, notifications:processar)
  Core/                   # Session, Security (CSRF), View\BladeFactory
  Domain/                 # Entities, Repositories, Services, ValueObjects, Jobs, Drivers, Support
  Helpers/helpers.php     # env(), view(), now(), session(), flash(), old(), redirect(), url(), route(), asset(), auth_*()
  Http/                   # Controllers (Admin/Auth/Terminal/Webhook), Middleware, RedirectResponse
  Infrastructure/Persistence/Eloquent/
bootstrap/app.php         # Container manual, bindings, service providers e rotas
config/                   # app, database, view, cache, authorization, inamar, notifications, portal_vendas, security, ...
database/migrations/      # Phinx
database/seeds/           # RolesAndPermissions, Porto, Navio, Passageiro, User
public/index.php          # Entry point HTTP (session_start() antes do bootstrap)
resources/                # views/*.blade.php, css/app.css, js/app.js
routes/web.php            # Todas as rotas
storage/framework/views/  # Cache compilado do BladeOne (*.bladec)
tests/                    # Unit + Feature (Pest)
```

## Testes e qualidade (CI/CD)

Pipeline em [`.github/workflows/ci.yml`](.github/workflows/ci.yml): 5 jobs paralelos + gate obrigatório `ci-success`.

| Job | Comando |
|---|---|
| `lint` | `composer validate --strict && ./vendor/bin/pint --test` |
| `test` | `./vendor/bin/pest --ci` (MySQL 8.4 + migrate/seed; ver `phpunit.xml`) |
| `analyse` | `./vendor/bin/phpstan analyse --level=5` |
| `build` | `npm ci && npm run build` |
| `audit` | `composer audit --format=plain` + `npm audit --audit-level=high` |

Execução local: `php vendor/bin/pint --test`, `php vendor/bin/phpstan analyse --level=5`, `php vendor/bin/pest --compact` (actualmente **176 passed**). `composer audit` reporta 0 advisories PHP.

## Convenções e pontos de atenção

- **BladeOne ≠ Laravel Blade**: sem `@livewire`/`@volt`; `@foreach` com array inline falha no regex do compilador — extractar para `@php $arr = [...] @endphp`. Cache em `storage/framework/views/*.bladec` (limpar se obsoleto).
- **Sem `response()` helper**: usar `new Symfony\Component\HttpFoundation\Response(view(...), $code)` ou `JsonResponse`.
- **Sem `DB::table` facade**: usar `Model::query()` ou `$capsule->getDatabaseManager()`. `now()` retorna `CarbonImmutable`.
- **«Partida» = `Viagem`** (`viagens`): não existe entidade `Partida`.
- **Frontend**: `npm ci` após alterar `package.json`/`package-lock.json`. `vite.config.js` usa `outDir: public/assets` com `emptyOutDir: true` — **nunca** colocar logos/favicons em `public/assets` (usar `public/`; uploads em `storage/`). Tailwind 4 via `@tailwindcss/vite`, sem PostCSS.
- **PHP strict**: `declare(strict_types=1);` em todos os ficheiros, PSR-12 via Laravel Pint (`preset: laravel`).

## Estado do projecto e pendências

Fases 0–7 e Fase 8.1/8.2 implementadas e testadas. Em aberto (ver [`tasks/todo.md`](tasks/todo.md)): Fase 8.3–8.6 (Multicaixa Express, AIS, API INAMAR com credenciais reais), Fase 9 (performance/acessibilidade/documentação) e evolução offline-first/PWA do terminal. As integrações externas funcionam em **modo simulação** até serem configuradas credenciais de sandbox/produção.

## Licença

**Proprietária** — desenvolvido por Abraão Xavier Sungo Sala · [Sala Soluções](https://salasolucoes.com).
