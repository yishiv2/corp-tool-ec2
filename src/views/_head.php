<!DOCTYPE html>
<html lang="ja">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?>｜社内ツール</title>
<link rel="stylesheet" href="<?= h(asset('style.css')) ?>">
</head>
<body>
<header class="site-header">
  <div class="site-header-inner">
    <a class="brand" href="./">社内ツール</a>
<?php if ((string)($_SERVER['REMOTE_USER'] ?? '') !== '') : ?>
    <span class="who"><?= h((string)$_SERVER['REMOTE_USER']) ?></span>
<?php endif; ?>
  </div>
</header>
<main class="page<?= empty($wide) ? ' page-narrow' : '' ?>">
<?php if (empty($noH1)) : ?>
<h1><?= h($title) ?></h1>
<?php endif; ?>
