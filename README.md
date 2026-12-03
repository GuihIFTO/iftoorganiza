# IFTO Organiza

Organizador de tarefas acadêmicas com cadastro, edição, conclusão, exclusão, busca e filtros. Cada estudante entra com a conta institucional do IFTO e vê só as próprias tarefas.

Site publicado em https://iftoorganiza-twmr.onrender.com/.

## Backend em Laravel

Este repositório é uma aplicação **Laravel 13 (PHP 8.4+)**. O backend cuida de:

- **Rotas e controllers**: [`routes/web.php`](routes/web.php), `AuthController` (login e sessão) e `TaskController` (API das tarefas), em [`app/Http/Controllers`](app/Http/Controllers).
- **Banco de dados**: Eloquent (`User` e `Task` em [`app/Models`](app/Models)) com migrations em [`database/migrations`](database/migrations). Em produção usa PostgreSQL, e localmente usa SQLite.
- **Validação**: `TaskRequest` (Form Request) e `TaskResource` (API Resource).
- **Autenticação**: login com Google Workspace (`@ifto.edu.br` e subdomínios, como `@estudante.ifto.edu.br`), validado no servidor por `GoogleIdentity` e pelos middlewares `AuthenticateGoogle` e `EnsureGoogleConfigured`. A sessão fica em cookie HttpOnly.
- **Views**: Blade em [`resources/views`](resources/views) (`login`, `dashboard` e `privacidade`), com CSS e JavaScript em [`public`](public).
- **Testes**: PHPUnit em [`tests/Feature`](tests/Feature) (`LoginTest` e `TaskTest`).

### API

| Método | Rota | O que faz |
| --- | --- | --- |
| GET | `/api/tasks` | Lista as tarefas da conta logada |
| POST | `/api/tasks` | Cria uma tarefa |
| PUT | `/api/tasks/{id}` | Edita uma tarefa |
| DELETE | `/api/tasks/{id}` | Exclui uma tarefa |
| DELETE | `/api/tasks/completed` | Exclui todas as tarefas concluídas |
| POST | `/api/tasks/import` | Importa tarefas que estavam no navegador (versão antiga) |
| POST | `/api/login`, `/api/logout` | Entra e sai da conta |
| GET | `/api/session` | Dados da conta logada |

### Rodando localmente

Com PHP 8.4+ e Composer instalados:

```powershell
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve --port=8765
```

Se o `migrate` perguntar se pode criar o arquivo `database/database.sqlite`, responda que sim. Depois acesse http://localhost:8765. Para rodar os testes: `composer test`. No GitHub, os mesmos testes rodam sozinhos a cada push, pelo workflow [`.github/workflows/tests.yml`](.github/workflows/tests.yml).

## Documentação

- [Levantamento de requisitos](docs/requisitos.md)
- [Manual do usuário](docs/manual-do-usuario.md)

## Publicação

- **Laravel**: roda em um container Docker no Render, definido no [`Dockerfile`](Dockerfile) da raiz. O banco PostgreSQL é informado pela variável `DB_URL`, cadastrada no painel do Render e nunca guardada no Git. As migrations rodam sozinhas na inicialização ([`docker/start.sh`](docker/start.sh)).
- **Endereço público**: o próprio endereço do Render, `iftoorganiza-twmr.onrender.com`. A variável `APP_URL` deve ser igual a ele, porque o Laravel usa esse valor para aceitar login e alterações de tarefas. Esse mesmo endereço precisa estar em **Origens JavaScript autorizadas** do cliente OAuth no Google Cloud.

No plano gratuito do Render o servidor "dorme" quando fica parado, então o primeiro acesso pode mostrar a tela "Iniciando o IFTO Organiza…" por cerca de um minuto.

## Versões antigas

A pasta [`legado/`](legado/) guarda versões anteriores do projeto, sem Laravel, só como histórico. **Nada dela faz parte do backend atual.**

- `server.py`, `index.html`, `app.js`, `styles.css` e `Iniciar.bat`: versão local em Python que salvava tarefas em `tarefas.json`.
- `pages/`: versão que ficava no Cloudflare Pages (já removido), com login Google feito por um Worker (`_worker.js`) e tarefas guardadas no navegador.
- `public/`, `src/` e `wrangler.worker.jsonc`: Python Worker que servia arquivos estáticos.
