# Sala Framework 🚀

Um mini-framework em PHP prático, leve e moderno, construído utilizando os poderosos e flexíveis componentes do Eloquent (Illuminate) e Symfony Console. Esta base funciona como um esqueleto (boilerplate) pronto para o início de qualquer projeto PHP com uma estrutura organizada (MVC/CSR).

## 🧰 Requisitos

- PHP `^8.4` ou superior
- [Composer](https://packagist.org/packages/sala/framework) instalado na máquina
- Node.js `^22` + npm (para build de assets com Vite + Tailwind)

## 📦 Como Instalar

Para iniciar um projeto novo utilizando esta estrutura base, execute no terminal:

```bash
composer create-project sala/framework nome-do-meu-projeto
```

Isso irá clonar todo este espaço de trabalho com os arquivos mínimos e dependências instaladas.

## 🚀 Como Executar

Durante o desenvolvimento, o seu ambiente possibilita rodar o servidor embutido do PHP junto com a observação (watch) e compilação do Front-End com Vite + Tailwind. Exiba a sua aplicação no navegador através do comando:

```bash
php console serve
```

**(Isso liga tanto o seu emulador de PHP no endereço `http://127.0.0.1:8000` quanto, caso encontre um `package.json`, inicia automaticamente a stream do ambiente NPM).**

Você pode especificar uma porta ou host diferente, caso seu ambiente de desenvolvimento exija:

```bash
php console serve --host=0.0.0.0 --port=8080
```

## 🏗 Arquitetura & Comandos Disponíveis

Este ecossistema vem com várias ferramentas incluídas baseadas no utilitário de terminal `php console` (substituto prático para o 'php artisan').

Na raiz do seu projeto recém-criado, você pode verificar todos os comandos disponíveis utilizando:

```bash
php console list
```

Os utilitários principais incluídos são:

* **`make:*`** - Modelos para criar Controllers, Services, Middleware, Repositories, Models de Banco, etc.
* **`db:*`** e **`migrate:*`** - Ferramentas para Criação, Migrações e Seeds do Banco de Dados.

## 🗂 Estrutura de Rotas e Banco de Dados

* Suas **Variáveis de Ambiente** ficam no `.env` (basta renomear o `.env.example` caso não exista ainda).
* Suas **Rotas** vivem limpas e simplificadas dentro de `routes/web.php`.

## 🔐 Segurança & Qualidade (CI/CD)

Pipeline completo no GitHub Actions (`.github/workflows/ci.yml`) com **5 jobs paralelos** + gate obrigatório:

| Job | Comando | Descrição |
|-----|---------|-----------|
| `lint` | `composer validate --strict && pint --test` | PSR-12 + Laravel Pint |
| `test` | `pest --ci` | Testes unitários/feature (Pest + SQLite em memória) |
| `analyse` | `phpstan analyse --level=5` | Análise estática (PHPStan nível 5) |
| `build` | `npm ci && npm run build` | Build produção (Vite + Tailwind + Alpine) |
| `audit` | `composer audit && npm audit` | Auditoria de vulnerabilidades (0 advisories PHP) |

**Gate `ci-success`** — required status check no branch protection. Todas as vulnerabilidades conhecidas resolvidas (`composer audit: 0 advisories`).

### Stack de Segurança Atual (v12.x)
- **Illuminate 12.x** — symfony/http-foundation, http-kernel, mime, routing, psr-http-message-bridge patched
- **Symfony Config 8.1+ / Filesystem 8.1+** — CVE-2026-123824 (XXE) + CVE-2026-135803 (path traversal) corrigidos
- **vlucas/phpdotenv 5.8+** — patched
- **laravel/pint 1.32+** — arbitrary file write fix
- **cakephp/database 5.4.5** — SQLi via Expression objects corrigido (via phinx)
- **masterminds/html5 2.13.0** — parser vulns corrigidas (via dompdf)

## 📦 Ecossistema

> Pacotes externos em [`docs/packages.md`](docs/packages.md) — [`sala/console`](https://github.com/salasolucoes/console) + [`@salasolucoes/mcp`](https://github.com/salasolucoes/mcp).

## 🤝 Contribuindo

Pull requests são sempre bem-vindos! Para grandes mudanças, por favor adicione uma "issue" primeiramente para discutir de que forma seria mais viável efetuar a sua ideia.

## 📝 Licença

**Proprietária**. (Desenvolvido por Abraão Xavier Sungo Sala - [Sala Soluções](https://salasolucoes.com)).