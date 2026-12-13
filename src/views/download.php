<?php $title = 'ダウンロード'; require __DIR__ . '/_head.php'; ?>
<div class="card">
  <dl class="facts">
    <dt>ファイル</dt><dd><?= h((string)($status['original_name'] ?? '')) ?></dd>
    <dt>状態</dt><dd><span class="state" data-state="completed">完了</span></dd>
<?php foreach ((array)($status['summary'] ?? []) as $k => $v) : ?>
    <dt><?= h((string)$k) ?></dt><dd><?= h(is_scalar($v) ? (string)$v : (string)json_encode($v, JSON_UNESCAPED_UNICODE)) ?></dd>
<?php endforeach; ?>
  </dl>
  <a class="btn btn-block" href="file.php?job=<?= h(rawurlencode($jobId)) ?>">結果の CSV をダウンロード</a>
  <p class="links"><a href="./">次のファイルを処理する</a></p>
</div>
<?php require __DIR__ . '/_foot.php'; ?>
