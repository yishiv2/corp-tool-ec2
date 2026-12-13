<?php
$title = 'ステータス';
$labels = ['queued' => '待ち', 'processing' => '処理中', 'completed' => '完了', 'failed' => '失敗'];
$st = (string)$status['status'];
require __DIR__ . '/_head.php';
?>
<table>
<tr><th>ファイル</th><td id="original-name"><?= h((string)($status['original_name'] ?? '')) ?></td></tr>
<tr><th>状態</th><td id="state"><?= h($labels[$st] ?? $st) ?></td></tr>
<tr><th>経過</th><td><span id="elapsed"><?= h((string)$elapsed) ?></span> 秒</td></tr>
</table>
<p id="message" class="<?= $st === 'failed' ? 'error' : '' ?>"><?= h((string)($status['message'] ?? '')) ?></p>
<p id="to-download"<?= $st === 'completed' ? '' : ' hidden' ?>><a href="download.php?job=<?= h(rawurlencode($jobId)) ?>">ダウンロード画面へ</a></p>
<p id="to-upload"<?= $st === 'failed' ? '' : ' hidden' ?>><a href="./">アップロード画面へ</a></p>
<script src="assets/status.js" data-job="<?= h($jobId) ?>"></script>
<?php require __DIR__ . '/_foot.php'; ?>
