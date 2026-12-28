<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
date_default_timezone_set('Asia/Jakarta');

require ROOT . '/app/helpers.php';
require ROOT . '/app/Database.php';

load_env(ROOT . '/.env');

error_reporting(E_ALL);
ini_set('display_errors', env('APP_DEBUG') === 'true' ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/storage/logs/app.log');
