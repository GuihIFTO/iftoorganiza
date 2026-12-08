# IFTO Organiza

Organizador de tarefas acadêmicas. Cada pessoa entra com a conta institucional do IFTO. Administradores criam, editam e excluem tarefas, enviam tarefas para todos e acompanham os usuários; os alunos veem as próprias tarefas e marcam o que concluíram.

Site publicado em https://iftoorganiza.infinityfree.io/.

## Backend em Laravel

Este repositório é uma aplicação **Laravel 13 (PHP 8.4+)**. O backend cuida de:

- **Rotas e controllers**: [`routes/web.php`](routes/web.php), `AuthController` (login e sessão), `TaskController` (API das tarefas) e `AdminController` (painel do administrador), em [`app/Http/Controllers`](app/Http/Controllers).
- **Banco de dados**: Eloquent (`User`, `Task` e `SharedTask` em [`app/Models`](app/Models)) com migrations em [`database/migrations`](database/migrations). Em produção usa MySQL, e localmente usa SQLite.
- **Validação**: `TaskRequest` (Form Request) e `TaskResource` (API Resource).
- **Autenticação**: login com Google Workspace (`@ifto.edu.br` e subdomínios, como `@estudante.ifto.edu.br`), validado no servidor por `GoogleIdentity` e pelos middlewares `AuthenticateGoogle` e `EnsureGoogleConfigured`. A sessão fica em cookie HttpOnly.
- **Administradores**: contas `@ifto.edu.br` (sem subdomínio) e os e-mails listados em `ADMIN_EMAILS` no `.env`. O middleware `EnsureAdmin` confere a permissão em cada pedido.
- **Views**: Blade em [`resources/views`](resources/views) (`login`, `dashboard` e `privacidade`), com CSS e JavaScript em [`public`](public).
- **Testes**: PHPUnit em [`tests/Feature`](tests/Feature) (`LoginTest`, `TaskTest` e `AdminTest`).

### API

| Método | Rota | O que faz |
| --- | --- | --- |
| GET | `/api/tasks` | Lista as tarefas da conta logada |
| POST | `/api/tasks` | Administrador: cria uma tarefa |
| PUT | `/api/tasks/{id}` | Conclui ou reabre; administradores também editam |
| DELETE | `/api/tasks/{id}` | Administrador: exclui uma tarefa |
| DELETE | `/api/tasks/completed` | Administrador: exclui todas as próprias tarefas concluídas |
| POST | `/api/tasks/import` | Importa tarefas que estavam no navegador (versão antiga) |
| POST | `/api/login`, `/api/logout` | Entra e sai da conta |
| GET | `/api/session` | Dados da conta logada |
| GET | `/api/admin/users` | Administrador: lista os usuários e a contagem de tarefas |
| GET | `/api/admin/users/{id}/tasks` | Administrador: tarefas de um usuário |
| DELETE | `/api/admin/users/{id}` | Administrador: exclui um usuário e as tarefas dele |
| GET | `/api/admin/tasks` | Administrador: lista as tarefas enviadas para todos |
| DELETE | `/api/admin/tasks/{id}` | Administrador: remove uma tarefa enviada de todas as listas |
| POST | `/api/admin/tasks` | Administrador: envia uma tarefa para todos |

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

O app roda na hospedagem gratuita **InfinityFree** (PHP 8.4 e MySQL). Como ela não tem terminal nem Composer, o pacote é montado no computador e enviado por FTP, com os arquivos de [`deploy/infinityfree`](deploy/infinityfree):

1. No painel do InfinityFree, criar a hospedagem e um banco MySQL.
2. No phpMyAdmin, importar [`tabelas-mysql.sql`](deploy/infinityfree/tabelas-mysql.sql), que cria as mesmas tabelas das migrations.
3. Montar o pacote, informando os dados do seu painel (precisa de Git, PHP e Composer):

   ```powershell
   .\deploy\infinityfree\montar.ps1 -Url https://seu-site.infinityfree.io -BancoHost sql000.infinityfree.com -Banco if0_000_organiza -Usuario if0_000
   ```

4. Enviar. O script pede a senha da hospedagem:

   ```powershell
   .\deploy\infinityfree\enviar.ps1
   ```

5. Abrir no navegador, em ordem, os endereços `instalar.php` que o `montar.ps1` mostrou. Eles descompactam o app e o instalador se apaga.

A variável `APP_URL` do `.env` deve ser igual ao endereço público, porque o Laravel usa esse valor para aceitar login e alterações de tarefas. Esse mesmo endereço precisa estar em **Origens JavaScript autorizadas** do cliente OAuth no Google Cloud. O `.env`, com as senhas, fica só na pasta `infinityfree/`, que o Git ignora.

A publicação não é automática: depois de um push, é preciso montar e enviar de novo.

## Versões antigas

A pasta [`legado/`](legado/) guarda versões anteriores do projeto, sem Laravel, só como histórico. **Nada dela faz parte do backend atual.**

- `server.py`, `index.html`, `app.js`, `styles.css` e `Iniciar.bat`: versão local em Python que salvava tarefas em `tarefas.json`.
- `pages/`: versão que ficava no Cloudflare Pages (já removido), com login Google feito por um Worker (`_worker.js`) e tarefas guardadas no navegador.
- `public/`, `src/` e `wrangler.worker.jsonc`: Python Worker que servia arquivos estáticos.
