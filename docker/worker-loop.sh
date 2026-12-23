#!/bin/sh
# Tâches planifiées de CASP (équivalent du cron) : une exécution par minute, heure UTC.
APP=/var/www/casp
run() { runuser -u www-data -- php "$APP/app/cli/$@" >/dev/null 2>&1 || echo "[casp-worker] échec : $*"; }
echo "[casp-worker] démarré"
while true; do
  M=$(date -u +%-M); H=$(date -u +%-H); D=$(date -u +%u)
  run worker.php
  [ $((M % 5)) -eq 0 ] && run cron.php snapshots
  [ "$H" -eq 3 ] && [ "$M" -eq 0 ] && run backup.php
  [ "$H" -eq 3 ] && [ "$M" -eq 30 ] && run cron.php housekeeping
  [ "$D" -eq 1 ] && [ "$H" -eq 8 ] && [ "$M" -eq 0 ] && run cron.php digest
  sleep $((60 - $(date -u +%-S)))
done
