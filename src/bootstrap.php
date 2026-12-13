<?php
declare(strict_types=1);

// 設定の読み込みと、下のファイルの require（composer・自動読み込みは使わない）
define('APP_ROOT', dirname(__DIR__));

require_once APP_ROOT . '/src/Config.php';

$CONFIG = Config::load();
