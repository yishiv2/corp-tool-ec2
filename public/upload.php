<?php
declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    Http::redirect303('./');
}
$user = (string)($_SERVER['REMOTE_USER'] ?? '');
if (!Http::originOk($CONFIG)) {
    Log::app($CONFIG, 'upload_rejected', ['reason' => 'origin', 'user' => $user]);
    Http::text(403, 'Forbidden');
}
try {
    $rejected = Upload::validate();
    if ($rejected !== null) {
        [$code, $reason, $text] = $rejected;
        Log::app($CONFIG, 'upload_rejected', ['reason' => $reason, 'user' => $user]);
        Http::view($code, 'upload', ['error' => $text]);
    }
    $f = $_FILES['csv'];
    $id = Upload::accept($CONFIG, $f['tmp_name'], (string)$f['name'], $user);
    Log::app($CONFIG, 'upload', ['job' => $id, 'user' => $user, 'bytes' => (int)$f['size']]);
} catch (Throwable $e) {
    Log::app($CONFIG, 'upload_failed', ['reason' => get_class($e), 'detail' => $e->getMessage()]);
    Http::text(500, 'サーバー側で失敗しました');
}
Http::redirect303('status.php?job=' . rawurlencode($id));
