<?php
// ローカル用の設定。/etc/corp-tool/config.php にマウントする。本番では本番の値のファイルを置く
return [
    'processor'          => 'sleep',
    'sleep_sec'          => 10,
    'worker_timeout_sec' => 600,
    'public_origin'      => 'http://localhost:8081',
    'php_cli'            => '/usr/bin/php',
    'jobs_root'          => '/var/app/jobs',
    'log_dir'            => '/var/log/corp-tool',
];
