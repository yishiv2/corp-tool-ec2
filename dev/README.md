# 画面だけ確かめる（Docker なし・PHP だけ）

見た目と画面の流れを確かめる用のモック。Docker も Apache も要らない。**本番と同じ動きは Docker 版（リポジトリ直下の README）で確かめる。**

## 要るもの

PHP 8.1 以上（確かめたのは 8.4）。追加の拡張は要らない。

- Windows：`winget search PHP` で出てくる PHP を入れるか、https://windows.php.net/download/ の zip を展開して `php.exe` のフォルダを PATH に足す
- Mac：`brew install php`

`php -v` で版が出れば準備できている。

## 動かす

リポジトリのフォルダで：

```
php -S localhost:8081 -t public dev/router.php
```

http://localhost:8081 を開く（パスワードは聞かれない）。止めるときは Ctrl+C。

## 何が起きるか

| | このモック | 本番（Docker・EC2） |
|---|---|---|
| Basic 認証 | なし。ヘッダーには `local` と出す | Apache がかける |
| 裏の処理 | 動かさない。ジョブの画面（5 秒ごとの確認）が来たときに、受け付けてからの時間を見て「準備中 → 処理中 → 完了」と進める | ワーカーが `setsid` で裏で動く |
| 完了までの時間 | `dev/config.mock.php` の `sleep_sec`（10 秒） | 同じ値の設定 |
| 結果のファイル | 入力をそのまま写したもの | 処理の結果（今は同じく写したもの） |
| 失敗の画面 | ファイル名に `fail` を入れる（例：`fail.csv`）と失敗になる | 処理が失敗したとき |
| ジョブ・ログの置き場所 | リポジトリの `var/`（git には入れない） | `/var/app/jobs`・`/var/log/corp-tool` |

## 仕組み

- `dev/router.php`：組み込みサーバーが、リクエストのたびに最初に動かすファイル。設定ファイルの場所を `dev/config.mock.php` に向け（環境変数 `CORP_TOOL_CONFIG`）、`?job=` が付いていればそのジョブを進め、あとは `public/` のファイルにそのまま渡す。
- `dev/config.mock.php`：`worker_launch => 'none'` で裏の処理を起動しない。`public_origin` は開いたホストに合わせる（`127.0.0.1` で開いても通る）。
- 本番のコードで変えたのは 2 つだけ：設定ファイルの場所を `CORP_TOOL_CONFIG` で変えられる（`src/bootstrap.php`）、`worker_launch` が `none` なら起動しない（`src/Config.php`・`src/Worker.php`）。どちらも書かなければ今までどおり。
