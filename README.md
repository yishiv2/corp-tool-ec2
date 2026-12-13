# corp-tool-ec2（ローカルで動かす版）

CSV をアップロード → 裏で処理 → ステータス画面（5 秒ごと）→ ダウンロード。素の PHP（composer・フレームワークなし）。
`amazonlinux:2023.12.20261209.0` のコンテナに httpd・php-fpm・PHP CLI を入れて動かす。処理の中身は今は `SleepProcessor`（`sleep_sec` 秒待って入力をそのまま写す）だけ。

## 別の PC で動かす

入れておくもの：Git と Docker（Docker Desktop か Rancher Desktop。Rancher Desktop は設定の Container Engine を **dockerd (moby)** にする）。PHP・Apache は PC に入れなくてよい（コンテナに入っている）。

```
git clone https://github.com/yishiv2/corp-tool-ec2.git
cd corp-tool-ec2
docker compose up --build -d
```

最初はイメージを作るので数分かかる。できたら http://localhost:8081 を開き、`local` / `local` で入る。試すファイルは `samples/` にある。止めるときは `docker compose down`。

- **8081 番がほかで使われている：** `docker-compose.yml` の `8081:80` を `8082:80` などに変え、`docker/config.local.php` の `public_origin` も `http://localhost:8082` に合わせる（合わないとアップロードが Origin の確認ではじかれる）。
- **改行：** `.gitattributes` で LF に固定してあるので、Windows でそのまま clone して動く。
- **コードを書き換えたとき：** `public/`・`src/`・`bin/` は保存すればすぐ反映される。`deploy/`・`docker/Dockerfile`・`docker/entrypoint.sh` を変えたら `docker compose up --build -d` で作り直す。

## 起動・停止

```
docker compose up --build          # 開発用。public/・src/・bin/ をマウント（書き直すとすぐ反映）
docker compose -f docker-compose.yml up --build   # マウントなし（イメージに入ったコードで動く）
docker compose down
```

- http://localhost:8081 ／ Basic 認証 `local` / `local`（entrypoint で作る。ローカル専用）
- 設定は `docker/config.local.php`（`/etc/corp-tool/config.php` にマウント）。変えたら `docker compose restart app`
- コンテナの中でコマンドを動かすときは `-u apache`（root だとロック・ログが root の持ち物になり 500 になる）。例：`docker compose exec -u apache app php -v`
- Git Bash で `docker compose exec app ls /var/app/jobs` のように `/` から始まるパスを渡すと変換される。`sh -c '…'` に包むか `MSYS_NO_PATHCONV=1` を付ける

## 入れたもの

イメージ：`amazonlinux:2023.12.20261209.0`（Amazon Linux 2023.12.20261209）

### 本番の EC2 で入れるパッケージ（`dnf install`）

| パッケージ | 版 |
|---|---|
| httpd | 2.4.71-1.amzn2023.0.1 |
| httpd-tools（htpasswd） | 2.4.71-1.amzn2023.0.1 |
| php8.4-fpm | 8.4.28-1.amzn2023.0.1 |
| php8.4-cli | 8.4.28-1.amzn2023.0.1 |

依存で入る主なもの：httpd-core・httpd-filesystem・mod_http2・php8.4-common（8.4.28 / 2.4.71 と同じ版）、apr 1.7.5、apr-util 1.6.5 ほか。`setsid` は元のイメージの util-linux-core に入っている。

### ローカルだけ（本番には入れない）

| パッケージ | 版 | 用途 |
|---|---|---|
| procps-ng | 3.3.17-1.amzn2023.0.2 | `pkill`・`ps`（§8.2 の確認用） |

## 構成の置き場所

`public/`・`src/`・`bin/` → `/var/www/corp-tool/`、`deploy/corp-tool.conf` → `/etc/httpd/conf.d/`、`deploy/90-corp-tool.ini` → `/etc/php.d/`、ジョブ `/var/app/jobs`、ログ `/var/log/corp-tool/`（`app.log`・`worker.log`）。
`deploy/corp-tool-cleanup.*`（片付けのタイマー）は EC2 だけ。

## 手で確かめる手順

curl の例（Git Bash）：

```
A="-u local:local"; O="-H Origin:http://localhost:8081"
curl -si $A $O -F "csv=@samples/basic.csv" localhost:8081/upload.php     # 303 と Location
curl -s $A "localhost:8081/api/status.php?job=<ID>"
curl -s $A -o out.csv "localhost:8081/file.php?job=<ID>"
```

設定を一時的に変えて確かめる項目は `docker/config.local.php` の値を変え、`docker compose restart app`、終わったら必ず戻す。

### 本人が確かめる（ブラウザ・Excel が要る）

1. `docker compose up --build` のあと http://localhost:8081 を開き、`local` / `local` で入る。
2. `samples/売上_12月.csv` を選んでアップロード。ステータス画面が 5 秒ごとに更新され、約 10 秒で自動でダウンロード画面に移る。日本語のファイル名がステータス画面とダウンロード画面に出る。ボタンで `result_YYYYMMDD_HHMMSS.csv` が落ちる。
3. 開発者ツールの Network で `api/status.php` が約 5 秒おきに 1 本ずつ出ている（`assets/status.js` は `setTimeout` をつないでいる）。
4. 処理中に `docker compose stop app` してステータス画面を開いたままにする → 3 回失敗（約 10〜15 秒）で「サーバーにつながりません」。
5. 結果の CSV を Excel で開く。

## 注意（EC2 で確かめること）

指示書 §10 のとおり。加えて：**LimitRequestBody（10MB）は mod_proxy_fcgi の経由では効かなかった**（下の報告を参照）。本番でも同じ Apache なので、`public/errors/413.html` は出ない。10MB 超でも PHP が `post_max_size` で中身を捨て、アップロード画面が 413 と「ファイルが大きすぎます（上限 1MB）」を返す。
