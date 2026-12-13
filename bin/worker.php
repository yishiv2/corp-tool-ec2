<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

Worker::run($CONFIG, $argv[1] ?? '');
