<?php $title = 'CSV をアップロード'; require __DIR__ . '/_head.php'; ?>
<?php if (!empty($error)) : ?>
<p class="error" role="alert"><?= h($error) ?></p>
<?php endif; ?>
<div class="info">
<p>CSV ファイルを選んで送ってください。</p>
<ul>
<li>拡張子は <code>.csv</code>、大きさは 1MB まで</li>
<li>新しくアップロードすると、前のジョブは消えます（処理中でも）</li>
</ul>
</div>
<form method="post" action="upload.php" enctype="multipart/form-data">
<p><input type="file" name="csv" accept=".csv" required></p>
<p><button type="submit">アップロード</button></p>
</form>
<?php require __DIR__ . '/_foot.php'; ?>
