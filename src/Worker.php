<?php
declare(strict_types=1);

/** ワーカーの起動（FPM 側）と、処理の流れ（CLI 側） */
final class Worker
{
    public static function logPath(Config $config): string
    {
        return $config->logDir . '/worker.log';
    }

    /** 裏で起動する。`&` で裏に回したコマンドの終了コードは常に 0 なので、成否は判定しない */
    public static function start(Config $config, string $jobId): void
    {
        if ($config->workerLaunch === 'none') {
            return;   // 画面だけ確かめるとき。ジョブは dev/router.php が進める
        }
        $log = self::logPath($config);
        $cmd = sprintf(
            'setsid %s -d log_errors=1 -d error_log=%s %s %s >> %s 2>&1 < /dev/null &',
            escapeshellarg($config->phpCli),
            escapeshellarg($log),
            escapeshellarg(APP_ROOT . '/bin/worker.php'),
            escapeshellarg($jobId),
            escapeshellarg($log),
        );
        exec($cmd);
    }

    /** 名前から実体を作るのはここだけ */
    public static function createProcessor(Config $config): Processor
    {
        return match ($config->processor) {
            'sleep' => new SleepProcessor($config->sleepSec),
            default => throw new RuntimeException('知らない processor: ' . $config->processor),
        };
    }

    public static function run(Config $config, string $jobId): void
    {
        $dir = null;
        // job_dir() より前に登録する。致命的なエラーで落ちる直前にも failed を書く
        register_shutdown_function(function () use (&$dir, $config, $jobId) {
            $e = error_get_last();
            if ($dir !== null && $e !== null
                && in_array($e['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_PARSE], true)) {
                self::tryWriteFailed($config, $dir, $jobId, 'サーバー側で失敗しました');
            }
        });
        $dir = Job::dir($config, $jobId);   // 形が違えば例外で終わる（worker.log に残る）
        $deadline = microtime(true) + $config->workerTimeoutSec;
        $checkDeadline = function () use ($deadline, $dir): void {
            if (!Job::dirExists($dir)) {
                throw new JobDirGone();
            }
            if (microtime(true) > $deadline) {
                throw new DeadlineExceeded();
            }
        };

        try {
            Job::updateStatus($dir, ['status' => 'processing', 'started_at' => Job::nowJst()->format('c')]);
            $processor = self::createProcessor($config);
            $summary = $processor->process($dir . '/input.csv', $dir . '/output.csv.tmp', $checkDeadline);
            if (!@rename($dir . '/output.csv.tmp', $dir . '/output.csv')) {
                throw Job::dirExists($dir) ? new RuntimeException('output を差し替えられない') : new JobDirGone();
            }
            Job::updateStatus($dir, [
                'status' => 'completed',
                'finished_at' => Job::nowJst()->format('c'),
                'summary' => $summary,
            ]);
            Log::app($config, 'job_done', ['job' => $jobId] + $summary);
        } catch (JobDirGone) {
            // 前のジョブとして消された。何も書かない（ログには残す）
            Log::worker("job_dir_gone job=$jobId フォルダが消されていた");
        } catch (ProcessorInputError $e) {
            self::tryWriteFailed($config, $dir, $jobId, $e->getMessage());
            Log::app($config, 'job_failed', ['job' => $jobId, 'reason' => 'input']);
        } catch (DeadlineExceeded) {
            self::tryWriteFailed($config, $dir, $jobId, '時間がかかりすぎたので中止しました');
            Log::app($config, 'job_failed', ['job' => $jobId, 'reason' => 'timeout']);
        } catch (Throwable $e) {
            if (!Job::dirExists($dir)) {
                // 消されたフォルダへの書き込みの失敗
                Log::worker("job_dir_gone job=$jobId フォルダが消されていた（" . $e->getMessage() . '）');
                return;
            }
            self::tryWriteFailed($config, $dir, $jobId, 'サーバー側で失敗しました');
            Log::app($config, 'job_failed', [
                'job' => $jobId, 'reason' => get_class($e), 'detail' => $e->getMessage(),
            ]);
        }
    }

    /** フォルダが消えていたら何も書かない（ログには残す）。それ以外の失敗は握りつぶさない */
    private static function tryWriteFailed(Config $config, string $dir, string $jobId, string $message): void
    {
        try {
            Job::updateStatus($dir, [
                'status' => 'failed',
                'message' => $message,
                'finished_at' => Job::nowJst()->format('c'),
            ]);
        } catch (JobDirGone) {
            Log::worker("job_dir_gone job=$jobId failed を書けない（フォルダが消されていた）");
        }
    }
}
