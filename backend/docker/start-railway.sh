#!/bin/bash
set -euo pipefail

PORT="${PORT:-8080}"
ROLE="${ROLE:-all}"
cd /var/www/html

# ROLE=all (padrao) faz tudo no mesmo contêiner; ROLE=web so atende requisicoes; ROLE=worker so fila e agendador.
if [ "$ROLE" = "all" ]; then
  PREP_PADRAO=true
else
  PREP_PADRAO=false
fi

# Se so temos DATABASE_URL, derivar DB_* para o Laravel
if [ -n "${DATABASE_URL:-}" ] && [ -z "${DB_HOST:-}" ]; then
  eval "$(php /var/www/html/docker/export-db-env.php)"
fi

# APP_KEY temporario se nao vier do ambiente (evita crash de boot)
if [ -z "${APP_KEY:-}" ]; then
  export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
  echo "APP_KEY nao definido; usando chave temporaria nesta instancia"
fi

mkdir -p storage/framework/{sessions,views,cache} storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache

if [ "${RUN_MIGRATIONS_ON_START:-$PREP_PADRAO}" = "true" ]; then
  php artisan migrate --force --no-interaction
else
  echo "Migrations no start desativadas (ROLE=${ROLE})."
fi

# Com set -e um seed que falhasse derrubaria o boot; o erro e so registrado.
if [ "${SEED_ON_START:-$PREP_PADRAO}" = "true" ]; then
  DEMO_SEEDER_CLASS="${DEMO_SEEDER_CLASS:-Database\\Seeders\\I9PlusDemoSeeder}"
  echo "Executando seed demo (${DEMO_SEEDER_CLASS})..."
  # Em segundo plano: o demo completo leva minutos e o site nao pode esperar por ele.
  ( php artisan db:seed --class="${DEMO_SEEDER_CLASS}" --force --no-interaction && echo "Seed demo concluido." || echo "AVISO: seed demo falhou (ignorado, app segue normalmente)." ) &
else
  echo "Seed demo desativado (ROLE=${ROLE})."
fi

php artisan storage:link --no-interaction || true

if [ "${ENSURE_DEMO_ACCESS_ON_START:-$PREP_PADRAO}" = "true" ]; then
  DEMO_SYNC_ARG=""
  if [ "${DEMO_FORCE_PASSWORD_RESET:-true}" = "true" ]; then
    DEMO_SYNC_ARG="--sync-passwords"
  fi
  if ! php artisan app:ensure-demo-access ${DEMO_SYNC_ARG} --no-interaction; then
    echo "WARN: app:ensure-demo-access falhou, seguindo inicializacao sem bloquear deploy."
  fi
else
  echo "Provisionamento de acessos demo desativado (ROLE=${ROLE})."
fi

if [ "${VERIFY_FRONTEND_ON_START:-$PREP_PADRAO}" = "true" ]; then
  FRONTEND_FIX_ARG=""
  if [ "${AUTO_FIX_FRONTEND_ASSETS:-true}" = "true" ]; then
    FRONTEND_FIX_ARG="--fix"
  fi
  if ! php artisan app:verify-frontend-assets ${FRONTEND_FIX_ARG} --no-interaction; then
    echo "WARN: app:verify-frontend-assets falhou, seguindo inicializacao sem bloquear deploy."
  fi
else
  echo "Validacao de assets visuais desativada (ROLE=${ROLE})."
fi

if [ "$ROLE" = "worker" ]; then
  echo "ROLE=worker: iniciando agendador e fila."
  runuser -u www-data -- php artisan schedule:work >> /var/log/scheduler.log 2>&1 &
  exec runuser -u www-data -- php artisan queue:work --sleep=3 --tries="${QUEUE_WORKER_TRIES:-3}" --max-time="${QUEUE_WORKER_MAX_TIME:-3600}"
fi

if [ "$ROLE" = "all" ]; then
  if [ "${RUN_QUEUE_WORKER_ON_START:-true}" = "true" ]; then
    runuser -u www-data -- php artisan queue:work --sleep=3 --tries="${QUEUE_WORKER_TRIES:-3}" --max-time="${QUEUE_WORKER_MAX_TIME:-3600}" \
      >> /var/log/queue-worker.log 2>&1 &
    echo "Queue worker iniciado com PID $!"
  fi
  if [ "${RUN_SCHEDULER_ON_START:-true}" = "true" ]; then
    runuser -u www-data -- php artisan schedule:work >> /var/log/scheduler.log 2>&1 &
    echo "Scheduler worker iniciado com PID $!"
  fi
fi

# Os comandos acima rodam como root; o FPM precisa conseguir escrever o que eles criaram.
chown -R www-data:www-data storage bootstrap/cache

# Limites vem do ambiente; o FPM exige pelo menos 3 processos para os parametros fixos do pool.
export PHP_FPM_MAX_CHILDREN="${PHP_FPM_MAX_CHILDREN:-20}"
if [ "$PHP_FPM_MAX_CHILDREN" -lt 3 ]; then
  export PHP_FPM_MAX_CHILDREN=3
fi
sed -e "s/__PORT__/${PORT}/g" \
    -e "s/__WORKER_CONNECTIONS__/${NGINX_WORKER_CONNECTIONS:-4096}/g" \
    /etc/nginx/nginx.template.conf > /etc/nginx/nginx.conf

echo "Iniciando nginx (porta ${PORT}) e php-fpm (max ${PHP_FPM_MAX_CHILDREN} processos)."
php-fpm --nodaemonize &
nginx -g 'daemon off;' &
trap 'kill 0' TERM INT

# Se qualquer um dos dois cair, o contêiner sai e a Railway o reinicia.
wait -n
echo "Um dos processos web encerrou; saindo para a Railway reiniciar."
exit 1
