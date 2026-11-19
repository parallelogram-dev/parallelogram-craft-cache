<?php

declare(strict_types=1);

namespace parallelogram\cache\warm;

use JsonException;

use function is_array;
use function is_bool;
use function is_int;
use function json_decode;
use function json_encode;
use function preg_match_all;
use function preg_replace;
use function strlen;
use function substr;
use function trim;

use const JSON_THROW_ON_ERROR;

/**
 * Reads what the render script printed: a marker with its result (the last
 * one counts, wherever it is, since an error page may come before it), or
 * nothing useful if Craft failed before it got there.
 *
 * @api
 */
final class ChildOutput
{
    public const string MARKER = 'P-CACHE-RESULT ';

    private const int DETAIL_LENGTH = 300;

    /**
     * The marker line for a result, printed by the render script.
     *
     * @throws JsonException
     */
    public static function line(int $status, bool $cached): string
    {
        return (
            "\n" . self::MARKER . json_encode(['status' => $status, 'cached' => $cached], JSON_THROW_ON_ERROR) . "\n"
        );
    }

    public static function outcome(string $url, string $stdout, string $stderr, int $exitCode): WarmOutcome
    {
        $result = self::result($stdout);

        if (null === $result) {
            $reason = self::excerpt('' === trim($stderr) ? $stdout : $stderr);

            return WarmOutcome::failed(
                $url,
                "The render stopped with exit code {$exitCode}" . ('' === $reason ? '.' : ": {$reason}"),
            );
        }

        [$status, $cached] = $result;

        if ($cached) {
            return WarmOutcome::cached($url);
        }

        return WarmOutcome::notCached(
            $url,
            200 === $status ? "The page isn't one that's cached." : "It answered with status {$status}.",
        );
    }

    private static function excerpt(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/', replacement: ' ', subject: $text));

        return strlen($text) > self::DETAIL_LENGTH
            ? substr($text, offset: 0, length: self::DETAIL_LENGTH) . '…'
            : $text;
    }

    /**
     * @return array{int, bool}|null
     */
    private static function result(string $stdout): ?array
    {
        $matches = [];

        $found = (int) preg_match_all('/' . self::MARKER . '(\{[^\n]*\})/', $stdout, $matches);
        $json  = $matches[1][$found - 1] ?? null;

        if (null === $json) {
            return null;
        }

        try {
            /** @var mixed $data */
            $data = json_decode($json, associative: true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        if (! is_array($data) || ! is_int($data['status'] ?? null) || ! is_bool($data['cached'] ?? null)) {
            return null;
        }

        return [$data['status'], $data['cached']];
    }
}
