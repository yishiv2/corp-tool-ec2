<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

try {
    $dir = Job::dir($CONFIG, (string)($_GET['job'] ?? ''));
    $status = Job::readStatus($dir);
} catch (InvalidJobId) {
    Http::text(400, 'invalid job');
} catch (BrokenStatus $e) {
    Log::app($CONFIG, 'broken_status', ['detail' => $e->getMessage()]);
    Http::text(500, 'broken status');
}
$path = $dir . '/output.csv';
if ($status === null || $status['status'] !== 'completed' || !is_file($path)) {
    Http::text(404, 'not found');
}
// 日本時間。PHP の既定は UTC
$name = 'result_' . (new DateTimeImmutable((string)$status['created_at']))
    ->setTimezone(new DateTimeZone('Asia/Tokyo'))->format('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $name . '"');
header('Content-Length: ' . filesize($path));
header('Cache-Control: no-store');
if (readfile($path) === false) {
    Log::app($CONFIG, 'file_read_failed', ['job' => (string)$status['job_id']]);
}
