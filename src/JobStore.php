<?php
declare(strict_types=1);

/** ジョブの一覧・前のジョブを消す・ロック */
final class JobStore
{
    public function __construct(private Config $config)
    {
    }

    /** @return resource */
    public function lock()
    {
        $fp = @fopen($this->config->jobsRoot . '/.lock', 'c');
        if ($fp === false) {
            throw new RuntimeException('ロックのファイルを開けない');
        }
        if (!flock($fp, LOCK_EX)) {
            fclose($fp);
            throw new RuntimeException('ロックを取れない');
        }
        return $fp;
    }

    /** @param resource $fp */
    public function unlock($fp): void
    {
        flock($fp, LOCK_UN);
        fclose($fp);
    }

    /** @return list<string> jobs_root の下のフォルダ名（.lock など . で始まるものは除く） */
    public function listJobIds(): array
    {
        $names = scandir($this->config->jobsRoot);
        if ($names === false) {
            throw new RuntimeException('jobs_root を読めない');
        }
        $ids = [];
        foreach ($names as $n) {
            if ($n[0] !== '.' && is_dir($this->config->jobsRoot . '/' . $n)) {
                $ids[] = $n;
            }
        }
        return $ids;
    }

    public function removeDir(string $dir): void
    {
        // 動いている前のワーカーが消している最中に新しいファイルを作ることがあるので、数回やり直す
        for ($try = 0; $try < 3; $try++) {
            foreach (scandir($dir) ?: [] as $n) {
                if ($n === '.' || $n === '..') {
                    continue;
                }
                $p = $dir . '/' . $n;
                if (is_dir($p) && !is_link($p)) {
                    $this->removeDir($p);
                } elseif (!@unlink($p) && file_exists($p)) {
                    throw new RuntimeException("消せない: $p");
                }
            }
            if (@rmdir($dir)) {
                return;
            }
        }
        throw new RuntimeException("フォルダを消せない: $dir");
    }
}
