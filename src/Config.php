<?php
declare(strict_types=1);

/**
 * /etc/corp-tool/config.php を読み、検査する。Web（FPM）とワーカー（CLI）の両方が同じファイルを読む。
 */
final class Config
{
    public const PATH = '/etc/corp-tool/config.php';

    /** 知っている処理の名前（名前から実体を作るのは Worker.php の 1 か所だけ） */
    public const PROCESSORS = ['sleep'];

    public function __construct(
        public readonly string $processor,
        public readonly int $sleepSec,
        public readonly int $workerTimeoutSec,
        public readonly string $publicOrigin,
        public readonly string $phpCli,
        public readonly string $jobsRoot,
        public readonly string $logDir,
        /** setsid＝裏でワーカーを起動する（本番）。none＝起動しない（dev/router.php で画面だけ確かめるとき） */
        public readonly string $workerLaunch = 'setsid',
    ) {
    }

    public static function load(string $path = self::PATH): self
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new RuntimeException("設定ファイルを読めない: $path");
        }
        $raw = require $path;
        if (!is_array($raw)) {
            throw new RuntimeException("設定ファイルが配列を返していない: $path");
        }

        $str = static function (string $key) use ($raw): string {
            if (!isset($raw[$key]) || !is_string($raw[$key]) || $raw[$key] === '') {
                throw new RuntimeException("設定 $key は空でない文字列にしてください");
            }
            return $raw[$key];
        };
        $nonNegInt = static function (string $key) use ($raw): int {
            if (!isset($raw[$key]) || !is_int($raw[$key]) || $raw[$key] < 0) {
                throw new RuntimeException("設定 $key は 0 以上の整数にしてください");
            }
            return $raw[$key];
        };

        $processor = $str('processor');
        if (!in_array($processor, self::PROCESSORS, true)) {
            throw new RuntimeException("設定 processor を知らない: $processor");
        }

        // 省略できる。書かなければ本番の動き（setsid）
        $workerLaunch = $raw['worker_launch'] ?? 'setsid';
        if (!in_array($workerLaunch, ['setsid', 'none'], true)) {
            throw new RuntimeException('設定 worker_launch は setsid か none にしてください');
        }

        return new self(
            $processor,
            $nonNegInt('sleep_sec'),
            $nonNegInt('worker_timeout_sec'),
            $str('public_origin'),
            $str('php_cli'),
            rtrim($str('jobs_root'), '/'),
            rtrim($str('log_dir'), '/'),
            $workerLaunch,
        );
    }
}
