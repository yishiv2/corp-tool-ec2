<?php
declare(strict_types=1);

/*
 * 画面だけ確かめる用。Docker も Apache もなしで、PHP の組み込みサーバーで動かす。
 *
 *   php -S localhost:8081 -t public dev/router.php
 *
 * 本番との違い：
 * - Basic 認証はない（ユーザー名は local として表示する）
 * - 裏のワーカーは動かさない。ジョブの画面を開いたときに、受け付けてからの時間を見て
 *   「準備中 → 処理中 → 完了」と進める（結果は入力をそのまま写したもの）
 * - ファイル名に fail が入っていると「失敗」にする（失敗の画面を見る用）
 * - ジョブとログはリポジトリの var/ に置く
 */

define('MOCK_ROOT', dirname(__DIR__));
putenv('CORP_TOOL_CONFIG=' . MOCK_ROOT . '/dev/config.mock.php');
$_SERVER['REMOTE_USER'] = 'local';

require_once MOCK_ROOT . '/src/Config.php';
require_once MOCK_ROOT . '/src/Job.php';

$config = Config::load(getenv('CORP_TOOL_CONFIG'));
foreach ([$config->jobsRoot, $config->logDir] as $d) {
    if (!is_dir($d) && !mkdir($d, 0777, true) && !is_dir($d)) {
        throw new RuntimeException("フォルダを作れない: $d");
    }
}

$jobId = (string)($_GET['job'] ?? '');
if ($jobId !== '' && preg_match(Job::ID_PATTERN, $jobId)) {
    advance(Job::dir($config, $jobId), $config->sleepSec);
}

// false を返すと、組み込みサーバーが public/ のファイルをそのまま出す（.php なら実行する）
return false;

/** 受け付けてからの秒数で、ジョブを 1 段進める */
function advance(string $dir, int $doneAfterSec): void
{
    $status = Job::readStatus($dir);
    if ($status === null || !in_array($status['status'], ['queued', 'processing'], true)) {
        return;
    }
    $age = time() - (new DateTimeImmutable((string)$status['created_at']))->getTimestamp();
    $now = Job::nowJst()->format('c');

    if ($age >= $doneAfterSec) {
        if (str_contains(strtolower((string)$status['original_name']), 'fail')) {
            Job::updateStatus($dir, [
                'status' => 'failed',
                'message' => '（モック）ファイル名に fail が入っているので失敗にしました',
                'finished_at' => $now,
            ]);
            return;
        }
        if (!copy($dir . '/input.csv', $dir . '/output.csv')) {
            throw new RuntimeException("入力を写せない: $dir");
        }
        Job::updateStatus($dir, [
            'status' => 'completed',
            'finished_at' => $now,
            'summary' => ['bytes' => (int)filesize($dir . '/output.csv'), 'sec' => $age],
        ]);
    } elseif ($status['status'] === 'queued' && $age >= 1) {
        Job::updateStatus($dir, ['status' => 'processing', 'started_at' => $now]);
    }
}
