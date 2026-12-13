<?php $title = 'CSV をアップロード'; $wide = true; $noH1 = true; require __DIR__ . '/_head.php'; ?>
<div class="workspace">
  <section class="guide" aria-labelledby="guide-title">
    <h1 id="guide-title">CSV を処理する</h1>
    <p class="lead">CSV をアップロードすると、裏で処理して、結果を CSV で返します。</p>

    <h2>使い方</h2>
    <ul class="rules">
      <li>拡張子が <span class="key">.csv</span> のファイルを選びます。大きさは <strong>1MB まで</strong></li>
      <li>送ると<strong>ステータス画面</strong>に移ります。終わると自動でダウンロード画面に移ります</li>
      <li>新しくアップロードすると、<strong>前のファイルの処理と結果は消えます</strong>（処理中でも）</li>
    </ul>
    <p class="note">ステータス画面が長く「処理中」のままなら、もう一度アップロードしてください。</p>
  </section>

  <div class="workspace-form">
    <div class="card">
<?php if (!empty($error)) : ?>
      <p class="notice" role="alert"><?= h($error) ?></p>
<?php endif; ?>
      <form method="post" action="upload.php" enctype="multipart/form-data">
        <label class="field-label" for="file">CSV を選ぶ</label>
        <div class="drop-zone" id="drop-zone">
          <p class="drop-text">ここに CSV をドロップ<br><span>または</span></p>
          <input class="file" id="file" type="file" name="csv" accept=".csv,text/csv" required aria-describedby="file-hint">
          <p class="drop-name" id="file-name" aria-live="polite"></p>
        </div>
        <p class="field-hint" id="file-hint">.csv、1MB まで。</p>
        <button class="btn btn-block" type="submit">アップロードして処理する</button>
      </form>
    </div>
  </div>
</div>
<script src="<?= h(asset('upload.js')) ?>"></script>
<?php require __DIR__ . '/_foot.php'; ?>
