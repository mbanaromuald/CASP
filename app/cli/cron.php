<?php
require __DIR__ . '/_boot.php';
$task = $argv[1] ?? '';
switch ($task) {
    case 'snapshots': Tasks::snapshots(); break;
    case 'housekeeping': Tasks::housekeeping(); break;
    case 'digest': Tasks::digest(); break;
    default: fwrite(STDERR, "Usage : php cron.php snapshots|housekeeping|digest\n"); exit(1);
}
echo "OK $task\n";
