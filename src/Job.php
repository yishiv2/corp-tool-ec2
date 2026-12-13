<?php
declare(strict_types=1);

/** ジョブのフォルダが消されていた（次のアップロードで消された）。ワーカーは静かに終わる */
final class JobDirGone extends RuntimeException
{
}

final class InvalidJobId extends InvalidArgumentException
{
}

/** status.json が壊れている */
final class BrokenStatus extends RuntimeException
{
}

/** ジョブ ID・フォルダ・status.json の読み書き */
final class Job
{
    public const ID_PATTERN = '/\A\d{8}-\d{6}_[A-Za-z0-9_-]{1,40}\z/';

    public static function makeId(string $originalName, DateTimeImmutable $now): string
    {
        $stem = pathinfo($originalName, PATHINFO_FILENAME);
        $stem = preg_replace('/[^A-Za-z0-9_-]/', '', $stem) ?? '';
        $stem = substr($stem, 0, 40);
        if ($stem === '') {
            $stem = 'file';
        }
        return $now->format('Ymd-His') . '_' . $stem;
    }

    /** is_dir は結果を覚えている（stat キャッシュ）。消されたかを知りたいときはこちらを使う */
    public static function dirExists(string $dir): bool
    {
        clearstatcache(true, $dir);
        return is_dir($dir);
    }

    public static function nowJst(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo'));
    }

    /** ID からパスを作るのはここだけ */
    public static function dir(Config $config, string $jobId): string
    {
        if (!preg_match(self::ID_PATTERN, $jobId)) {
            throw new InvalidJobId();
        }
        return $config->jobsRoot . '/' . $jobId;
    }

    /** 受け付けてからの秒数（終わっていれば終わるまで） */
    public static function elapsedSec(array $status): int
    {
        $from = new DateTimeImmutable((string)$status['created_at']);
        $to = isset($status['finished_at']) ? new DateTimeImmutable((string)$status['finished_at']) : self::nowJst();
        return max(0, $to->getTimestamp() - $from->getTimestamp());
    }

    /** @return array<string, mixed> */
    public static function newStatus(string $jobId, string $originalName, string $user): array
    {
        return [
            'job_id' => $jobId,
            'original_name' => $originalName,
            'user' => $user,
            'status' => 'queued',
            'message' => '',
            'created_at' => self::nowJst()->format('c'),
            'started_at' => null,
            'finished_at' => null,
            'summary' => null,
        ];
    }

    /** 一時ファイル（書くたびに別の名前）→ rename。フォルダが無ければ JobDirGone */
    public static function writeStatus(string $dir, array $status): void
    {
        $tmp = $dir . '/status.json.tmp.' . bin2hex(random_bytes(4));
        $json = json_encode($status, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        if (@file_put_contents($tmp, $json) === false) {
            throw Job::dirExists($dir) ? new RuntimeException("status を書けない: $dir") : new JobDirGone();
        }
        if (!@rename($tmp, $dir . '/status.json')) {
            @unlink($tmp);
            throw Job::dirExists($dir) ? new RuntimeException("status を差し替えられない: $dir") : new JobDirGone();
        }
    }

    /**
     * @return array<string, mixed>|null フォルダか status.json が無ければ null
     * @throws BrokenStatus
     */
    public static function readStatus(string $dir): ?array
    {
        $path = $dir . '/status.json';
        clearstatcache(true, $path);
        if (!is_file($path)) {
            return null;
        }
        $raw = @file_get_contents($path);
        if ($raw === false) {
            // 読む直前に消された場合は無かったことにする。それ以外は壊れている
            return is_file($path) ? throw new BrokenStatus("status を読めない: $dir") : null;
        }
        try {
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new BrokenStatus("status が壊れている: $dir", 0, $e);
        }
        if (!is_array($data) || !isset($data['status'])) {
            throw new BrokenStatus("status の形が違う: $dir");
        }
        return $data;
    }

    /** status.json を読み、項目を足して書く。フォルダが消えていたら JobDirGone */
    public static function updateStatus(string $dir, array $changes): void
    {
        $status = self::readStatus($dir);
        if ($status === null) {
            throw new JobDirGone();
        }
        self::writeStatus($dir, array_merge($status, $changes));
    }
}
