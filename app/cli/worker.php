<?php
require __DIR__ . '/_boot.php';
$r = Tasks::worker();
if (in_array('-v', $argv ?? [], true)) { echo json_encode($r) . "\n"; }
