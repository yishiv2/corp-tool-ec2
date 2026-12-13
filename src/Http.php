<?php
declare(strict_types=1);

/** HTML のエスケープ（画面に出す値はすべてこれを通す） */
function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

/** assets/ のファイルの URL。更新時刻を付けて、書き換えたらブラウザが古いものを使わないようにする */
function asset(string $path): string
{
    $mtime = filemtime(__DIR__ . '/../public/assets/' . $path);
    return 'assets/' . $path . ($mtime === false ? '' : '?v=' . $mtime);
}

final class Http
{
    public static function redirect303(string $url): never
    {
        http_response_code(303);
        header('Location: ' . $url);
        exit;
    }

    /** @param array<string, mixed> $data */
    public static function json(int $code, array $data): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        exit;
    }

    public static function text(int $code, string $body): never
    {
        http_response_code($code);
        header('Content-Type: text/plain; charset=UTF-8');
        echo $body;
        exit;
    }

    /** 画面（views/ のひな形）を出す */
    public static function view(int $code, string $name, array $vars = []): never
    {
        http_response_code($code);
        header('Content-Type: text/html; charset=UTF-8');
        header('Cache-Control: no-store');
        extract($vars, EXTR_SKIP);
        require APP_ROOT . '/src/views/' . $name . '.php';
        exit;
    }

    /** ほかのサイトからの送信を断る（CSRF）。Origin は設定の public_origin と一致すること */
    public static function originOk(Config $config): bool
    {
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
        return $origin !== '' && hash_equals($config->publicOrigin, $origin);
    }
}
