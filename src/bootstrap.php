<?php
declare(strict_types=1);

// 設定の読み込みと、下のファイルの require（composer・自動読み込みは使わない）
define('APP_ROOT', dirname(__DIR__));

require_once APP_ROOT . '/src/Config.php';
require_once APP_ROOT . '/src/Log.php';
require_once APP_ROOT . '/src/Http.php';
require_once APP_ROOT . '/src/Job.php';
require_once APP_ROOT . '/src/JobStore.php';
require_once APP_ROOT . '/src/Upload.php';
require_once APP_ROOT . '/src/Processor/Processor.php';
require_once APP_ROOT . '/src/Processor/SleepProcessor.php';
require_once APP_ROOT . '/src/Worker.php';

// 作るファイルは 0640、フォルダは 0750 にする（FPM もワーカーも同じ）
umask(0027);

// 環境変数 CORP_TOOL_CONFIG があればその設定ファイルを読む（dev/router.php で画面だけ確かめるとき）
$CONFIG = Config::load(getenv('CORP_TOOL_CONFIG') ?: Config::PATH);
