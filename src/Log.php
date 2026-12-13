<?php
declare(strict_types=1);

/** アプリのログ（app.log）。1 行 1 件。ファイルの中身・パスワードは出さない */
final class Log
{
    /** @param array<string, scalar|null> $fields */
    public static function app(Config $config, string $event, array $fields = []): void
    {
        $parts = [(new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo')))->format('c'), $event];
        foreach ($fields as $k => $v) {
            $parts[] = $k . '=' . preg_replace('/\s+/u', ' ', (string)$v);
        }
        $line = implode(' ', $parts) . "\n";
        if (file_put_contents($config->logDir . '/app.log', $line, FILE_APPEND | LOCK_EX) === false) {
            // ログに書けないときは PHP のエラーログに回す（握りつぶさない）
            error_log('app.log に書けない: ' . trim($line));
        }
    }

    /** ワーカーの標準エラー（起動側が worker.log に回している）に書く */
    public static function worker(string $message): void
    {
        $line = (new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo')))->format('c') . ' ' . $message . "\n";
        fwrite(STDERR, $line);
    }
}
