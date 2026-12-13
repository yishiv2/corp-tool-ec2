<?php
declare(strict_types=1);

/** 利用者に見せる入力の誤り。メッセージをそのまま画面に出す */
final class ProcessorInputError extends RuntimeException
{
}

/** ワーカーの上限（worker_timeout_sec）を超えた */
final class DeadlineExceeded extends RuntimeException
{
}

interface Processor
{
    /**
     * $inputPath を読み、結果を $outputTmpPath に書く。
     * 長い処理は、区切りごとに $checkDeadline() を呼ぶ（上限を超えていれば例外が飛ぶ）。
     * 戻り値は status.json の summary に入れる配列。
     * 利用者に見せる入力の誤りは ProcessorInputError（メッセージをそのまま画面に出す）。
     * それ以外の例外は「サーバー側で失敗しました」になる。
     */
    public function process(string $inputPath, string $outputTmpPath, callable $checkDeadline): array;
}
