<?php
// ALB のヘルスチェック用。認証なし。Oracle にはつながない
header('Content-Type: text/plain; charset=UTF-8');
header('Cache-Control: no-store');
echo 'ok';
