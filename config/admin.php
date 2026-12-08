<?php

return [
    // Toda conta com e-mail exatamente deste domínio é administradora (professores e
    // servidores). Alunos usam o subdomínio estudante.ifto.edu.br e não entram aqui.
    'domains' => ['ifto.edu.br'],

    // E-mails avulsos de administradores, separados por vírgula. Ficam no .env para
    // não aparecerem no repositório.
    'emails' => env('ADMIN_EMAILS', ''),
];
