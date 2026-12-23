<?php
require __DIR__ . '/_boot.php';
$f = Backup::create();
echo $f ? "Sauvegarde : $f\n" : "Échec de la sauvegarde\n";
exit($f ? 0 : 1);
