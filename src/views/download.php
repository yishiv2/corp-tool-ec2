<?php $title = 'ダウンロード'; require __DIR__ . '/_head.php'; ?>
<table>
<tr><th>ファイル</th><td><?= h((string)($status['original_name'] ?? '')) ?></td></tr>
<?php foreach ((array)($status['summary'] ?? []) as $k => $v) : ?>
<tr><th><?= h((string)$k) ?></th><td><?= h(is_scalar($v) ? (string)$v : json_encode($v, JSON_UNESCAPED_UNICODE)) ?></td></tr>
<?php endforeach; ?>
</table>
<p><a class="button" href="file.php?job=<?= h(rawurlencode($jobId)) ?>">結果の CSV をダウンロード</a></p>
<p><a href="./">次のファイルを処理する</a></p>
<?php require __DIR__ . '/_foot.php'; ?>
