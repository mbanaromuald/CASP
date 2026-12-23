#!/bin/sh
set -e
APP=/var/www/casp
mkdir -p "$APP/storage/logs" "$APP/storage/backups" "$APP/storage/queue" "$APP/storage/docs" "$APP/config" "$APP/public/cache" "$APP/public/uploads"
if [ "$(id -u)" = "0" ]; then chown -R www-data:www-data "$APP/storage" "$APP/config" "$APP/public/cache" "$APP/public/uploads"; fi
case "${CASP_ROLE:-web}" in
  web)
    if [ ! -f "$APP/storage/install.lock" ]; then
      runuser -u www-data -- php "$APP/tools/docker_install.php" || { echo "[casp] Installation impossible, voir les messages ci-dessus."; exit 1; }
    fi
    ;;
  worker)
    until [ -f "$APP/storage/install.lock" ]; do echo "[casp-worker] en attente de l'installation…"; sleep 3; done
    ;;
esac
exec "$@"
