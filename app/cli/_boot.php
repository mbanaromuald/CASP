<?php
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('ROOT', dirname(__DIR__, 2));
define('PUB', is_dir(ROOT . '/public') ? ROOT . '/public' : ROOT);
require ROOT . '/app/bootstrap.php';
require_once ROOT . '/app/cli/tasks.php';
foreach (['site', 'api', 'admin_core', 'admin_pages'] as $c) { require_once ROOT . '/app/controllers/' . $c . '.php'; }
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? (parse_url((string)cfg('base_url', 'http://localhost'), PHP_URL_HOST) ?: 'localhost');
$_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
