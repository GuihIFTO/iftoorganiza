<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Privacidade | IFTO Organiza</title>
  <link rel="stylesheet" href="/login.css">
</head>
<body>
  <main class="login-card">
    <h1>Política de privacidade</h1>
    <p>O IFTO Organiza é um projeto acadêmico para acompanhar tarefas e prazos de estudo.</p>
    <p>Ao entrar com o Google, o site usa o identificador da sua conta para separar as tarefas, o nome e a foto para exibir seu perfil e o e-mail e domínio para confirmar que a conta pertence ao IFTO. A credencial de login fica em um cookie protegido, que é removido quando você sai ou quando a credencial vence. O app não solicita acesso ao Gmail, Drive ou Agenda.</p>
    <p>O site fica na hospedagem InfinityFree, fora do IFTO. A credencial de login, com os dados da conta citados acima, é enviada a esse servidor para ser conferida enquanto você usa o site. O app não grava essa credencial no banco de dados. O InfinityFree pode usar cookies técnicos de segurança e registrar dados de acesso, como o endereço IP, conforme a política do serviço.</p>
    @if (\App\Services\Turnstile::siteKey())
    <p>A tela de entrada usa o Cloudflare Turnstile para barrar robôs. A Cloudflare recebe dados do navegador e da conexão para fazer essa verificação, conforme a política dela.</p>
    @endif
    <p>O banco de dados do app guarda o identificador da sua conta Google, seu nome, seu e-mail e as suas tarefas (título, disciplina, prazo e situação). Entre os alunos, cada conta acessa somente as próprias tarefas. Esse banco (MySQL) também fica no InfinityFree. Quem administra o app e o banco de dados tem acesso técnico a essas informações.</p>
    <p><strong>Administradores:</strong> as contas com e-mail <code>@ifto.edu.br</code> (professores e servidores) e as contas indicadas pela equipe do projeto podem ver o nome, o e-mail e as tarefas de todos os usuários, excluir contas com as respectivas tarefas, enviar uma tarefa para a lista de todos e removê-la depois.</p>
    <p>Se você usou a versão anterior, as tarefas salvas no navegador são enviadas ao banco de dados no próximo acesso, e uma cópia continua no navegador. Para pedir a exclusão de tarefas, fale com um administrador. Para apagar a cópia do navegador, limpe os dados do site nas configurações dele; isso não apaga o que está no banco de dados. Para pedir a exclusão da sua conta no app, use o contato abaixo.</p>
    <p>Para dúvidas sobre o tratamento de dados, use o e-mail de suporte indicado na tela de consentimento do Google.</p>
    <p><a href="/entrar">Voltar para o IFTO Organiza</a></p>
  </main>
</body>
</html>
