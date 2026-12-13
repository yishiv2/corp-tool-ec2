<?php
$title = 'ステータス';
$noH1 = true;
$labels = ['queued' => '準備しています', 'processing' => '処理しています', 'completed' => '完了しました', 'failed' => '失敗しました'];
$st = (string)$status['status'];
require __DIR__ . '/_head.php';
?>
<div class="card progress" id="progress" data-state="<?= h($st) ?>">
  <div class="spinner" aria-hidden="true"></div>
  <h1 class="progress-title" id="state" role="status"><?= h($labels[$st] ?? $st) ?></h1>
  <p class="progress-file" id="original-name"><?= h((string)($status['original_name'] ?? '')) ?></p>
  <p id="message" class="notice" role="alert"><?= h((string)($status['message'] ?? '')) ?></p>
  <p class="hint" id="progress-hint">終わると自動でダウンロード画面に移ります。この画面を開いたままお待ちください。</p>
  <p id="to-download"<?= $st === 'completed' ? '' : ' hidden' ?>><a class="btn" href="download.php?job=<?= h(rawurlencode($jobId)) ?>">ダウンロード画面へ</a></p>
  <p id="to-upload"<?= $st === 'failed' ? '' : ' hidden' ?>><a href="./">アップロード画面へ</a></p>
</div>
<script src="<?= h(asset('status.js')) ?>" data-job="<?= h($jobId) ?>"></script>
<?php require __DIR__ . '/_foot.php'; ?>
