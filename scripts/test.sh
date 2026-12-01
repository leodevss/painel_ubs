#!/usr/bin/env bash
# Roda os testes com segurança: limpa o cache de configuração (senão os testes
# usariam o banco de produção), testa e recria o cache para a produção.
set -e
cd "$(dirname "$0")/.."
sudo -u www-data php artisan config:clear -q
status=0
./vendor/bin/pest "$@" || status=$?
sudo -u www-data php artisan optimize -q
exit $status
