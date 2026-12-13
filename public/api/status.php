<?php
declare(strict_types=1);

require __DIR__ . '/../../src/bootstrap.php';

$jobId = (string)($_GET['job'] ?? '');
try {
    $status = Job::readStatus(Job::dir($CONFIG, $jobId));
} catch (InvalidJobId) {
    Http::json(400, ['error' => 'invalid_job_id']);
} catch (BrokenStatus $e) {
    Log::app($CONFIG, 'broken_status', ['job' => $jobId, 'detail' => $e->getMessage()]);
    Http::json(500, ['error' => 'broken_status']);
}
if ($status === null) {
    Http::json(404, ['error' => 'not_found']);
}
// status.json をそのまま返す。時間で failed に書き換えない
Http::json(200, [
    'status' => $status['status'],
    'message' => $status['message'] ?? '',
    'elapsed_sec' => Job::elapsedSec($status),
    'original_name' => $status['original_name'] ?? '',
    'summary' => $status['summary'] ?? null,
]);
