<?php

// No InfinityFree o horário de um arquivo enviado por FTP pode ficar mais antigo que o da
// página já compilada, e o Laravel continuava mostrando a versão anterior. Sem o cache,
// as views são compiladas de novo a cada acesso (o site tem só três, pequenas).
return [
    'cache' => false,
];
