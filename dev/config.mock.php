<?php
// 画面だけ確かめる用の設定（dev/router.php が読ませる）。本番・Docker では使わない
return [
    'processor'          => 'sleep',
    // 受け付けてから「完了」になるまでの秒数（dev/router.php が時間を見て進める）
    'sleep_sec'          => 10,
    'worker_timeout_sec' => 600,
    // localhost でも 127.0.0.1 でも通るよう、開いたホストに合わせる（本番は固定の値）
    'public_origin'      => 'http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost:8081'),
    'php_cli'            => 'php',
    'jobs_root'          => dirname(__DIR__) . '/var/jobs',
    'log_dir'            => dirname(__DIR__) . '/var/log',
    // 裏のワーカーを起動しない（setsid は Linux にしかない）
    'worker_launch'      => 'none',
];
