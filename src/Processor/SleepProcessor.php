<?php
declare(strict_types=1);

/** 今の仮の処理：sleep_sec 秒待って、入力をそのまま結果に写す */
final class SleepProcessor implements Processor
{
    public function __construct(private int $sleepSec)
    {
    }

    public function process(string $inputPath, string $outputTmpPath, callable $checkDeadline): array
    {
        $start = microtime(true);
        for ($i = 0; $i < $this->sleepSec; $i++) {
            sleep(1);
            $checkDeadline();
        }
        if (!copy($inputPath, $outputTmpPath)) {
            throw new RuntimeException("入力を写せない: $inputPath");
        }
        $bytes = filesize($outputTmpPath);
        if ($bytes === false) {
            throw new RuntimeException("結果の大きさを読めない: $outputTmpPath");
        }
        return ['bytes' => $bytes, 'sec' => round(microtime(true) - $start, 1)];
    }
}
