<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

$jobId = (string)($_GET['job'] ?? '');
try {
    $status = Job::readStatus(Job::dir($CONFIG, $jobId));
} catch (InvalidJobId) {
    Http::view(400, 'message', ['title' => 'エラー', 'message' => 'ジョブの指定が正しくありません']);
} catch (BrokenStatus $e) {
    Log::app($CONFIG, 'broken_status', ['job' => $jobId, 'detail' => $e->getMessage()]);
    Http::view(500, 'message', ['title' => 'エラー', 'message' => 'エラーが起きました。アップロードからやり直してください']);
}
if ($status === null) {
    Http::view(404, 'message', [
        'title' => 'エラー',
        'message' => 'このジョブは見つかりません（次のアップロードか 1 日の経過で消えます）',
    ]);
}
if ($status['status'] !== 'completed') {
    Http::redirect303('status.php?job=' . rawurlencode($jobId));
}
Http::view(200, 'download', ['jobId' => $jobId, 'status' => $status]);
