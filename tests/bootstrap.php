<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

$_ENV['APP_ENV'] = $_ENV['APP_ENV'] ?? 'testing';
$_ENV['APP_DEBUG'] = $_ENV['APP_DEBUG'] ?? 'true';
$_ENV['API_KEY'] = $_ENV['API_KEY'] ?? 'test-api-key';
$_ENV['DB_DRIVER'] = $_ENV['DB_DRIVER'] ?? 'sqlite';
$_ENV['DB_DSN'] = $_ENV['DB_DSN'] ?? 'sqlite::memory:';
