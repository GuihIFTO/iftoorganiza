#!/bin/sh
# Inicia o app no Render: cria ou atualiza as tabelas e depois liga o Apache.
set -e

if [ -z "$DB_URL" ]; then
    echo "ERRO: defina a variável DB_URL com o endereço do banco PostgreSQL." >&2
    exit 1
fi

# --force é necessário em produção. Só as migrações pendentes são aplicadas.
php artisan migrate --force --no-interaction

chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground
