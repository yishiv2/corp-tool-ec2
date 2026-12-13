<?php
declare(strict_types=1);

/** 受け付けの検査（ロックの前）と、ジョブの作成（ロックの中） */
final class Upload
{
    public const MAX_BYTES = 1048576;

    /** @return array{0:int,1:string,2:string}|null 断るなら [HTTP の状態, 理由の名前, 利用者向けの文言]。通るなら null */
    public static function validate(): ?array
    {
        $length = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        // post_max_size を超えると、PHP は $_POST と $_FILES を空にしてエラーにしない
        if ($_FILES === [] && $length > self::iniBytes((string)ini_get('post_max_size'))) {
            return [413, 'size', 'ファイルが大きすぎます（上限 1MB）'];
        }
        $f = $_FILES['csv'] ?? null;
        if (!is_array($f) || is_array($f['error'])) {
            return [400, 'nofile', 'ファイルを選んでください'];
        }
        $err = (int)$f['error'];
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE
            || ($err === UPLOAD_ERR_OK && (int)$f['size'] > self::MAX_BYTES)) {
            return [413, 'size', 'ファイルが大きすぎます（上限 1MB）'];
        }
        if ($err === UPLOAD_ERR_NO_FILE || $err === UPLOAD_ERR_PARTIAL) {
            return [400, 'nofile', 'ファイルを選んでください'];
        }
        if ($err !== UPLOAD_ERR_OK) {
            throw new RuntimeException("アップロードのエラー: $err");
        }
        if (strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION)) !== 'csv') {
            return [400, 'extension', 'CSV ファイルを選んでください'];
        }
        return null;
    }

    /** ロックを取り、前のジョブを消し、新しいジョブを作ってワーカーを起動する。ジョブ ID を返す */
    public static function accept(Config $config, string $tmpPath, string $originalName, string $user): string
    {
        $store = new JobStore($config);
        $lock = $store->lock();
        try {
            $current = $store->listJobIds();
            $id = Job::makeId($originalName, Job::nowJst());
            if (in_array($id, $current, true)) {
                // 同じ秒・同じ名前。まだ動いている前のワーカーが新しいフォルダに書かないよう、ID を変える
                sleep(1);
                $id = Job::makeId($originalName, Job::nowJst());
            }
            foreach ($current as $old) {
                $store->removeDir($config->jobsRoot . "/" . $old);
            }
            $dir = Job::dir($config, $id);
            if (!mkdir($dir, 0750)) {
                throw new RuntimeException("ジョブのフォルダを作れない: $dir");
            }
            try {
                if (!move_uploaded_file($tmpPath, $dir . '/input.csv')) {
                    throw new RuntimeException("アップロードのファイルを移せない: $dir");
                }
                Job::writeStatus($dir, Job::newStatus($id, $originalName, $user));
                Worker::start($config, $id);
            } catch (Throwable $e) {
                $store->removeDir($dir);   // 作りかけのフォルダを残さない
                throw $e;
            }
        } finally {
            $store->unlock($lock);
        }
        return $id;
    }

    private static function iniBytes(string $v): int
    {
        $n = (int)$v;
        return match (strtolower(substr(trim($v), -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }
}
