<?php

declare(strict_types=1);

namespace parallelogram\cache\warm;

use JsonException;
use Override;

use function array_search;
use function fclose;
use function feof;
use function hrtime;
use function is_resource;
use function max;
use function proc_close;
use function proc_open;
use function proc_terminate;
use function restore_error_handler;
use function set_error_handler;
use function stream_get_contents;
use function stream_select;
use function stream_set_blocking;

/**
 * Renders each URL in a fresh PHP process that boots Craft's web application
 * for that one request, the way a visitor's request would, without going
 * through the web server.
 *
 * Craft can only handle a web request properly inside its web application,
 * which a queue worker or console command isn't, and one PHP process can
 * only run one web application. So each page gets its own process, which
 * also keeps one page's state (and memory) away from the next.
 *
 * @api
 */
final readonly class SubprocessRenderer implements PageRendererInterface
{
    /**
     * @param string $php     The PHP command-line binary.
     * @param string $script  The render script.
     * @param int    $timeout Seconds before a render is stopped.
     */
    public function __construct(
        private string $php,
        private string $script,
        private ProjectPaths $paths,
        private int $timeout,
    ) {}

    /**
     * Reads both pipes until the process closes them or the time runs out.
     *
     * @param array<int, resource> $pipes Standard output at 1, standard error at 2.
     *
     * @return array{string, string, bool} stdout, stderr, and whether it finished in time.
     */
    private static function collect(array $pipes, int $timeout): array
    {
        $stdout   = '';
        $stderr   = '';
        $deadline = hrtime(as_number: true) + ($timeout * 1_000_000_000);
        $open     = $pipes;

        foreach ($open as $pipe) {
            stream_set_blocking($pipe, enable: false);
        }

        while ([] !== $open) {
            $left = $deadline - hrtime(as_number: true);

            if ($left <= 0) {
                return [$stdout, $stderr, false];
            }

            $read   = $open;
            $write  = null;
            $except = null;
            stream_select($read, $write, $except, seconds: 0, microseconds: max(1, (int) ($left / 1000)));

            foreach ($read as $pipe) {
                $index = array_search($pipe, $open, strict: true);
                $chunk = (string) stream_get_contents($pipe);

                $stderr .= 2 === $index ? $chunk : '';
                $stdout .= 2 === $index ? '' : $chunk;

                if (feof($pipe)) {
                    unset($open[$index]);
                }
            }
        }

        return [$stdout, $stderr, true];
    }

    #[Override]
    public function render(string $url): WarmOutcome
    {
        try {
            $argument = $this->paths->argument($url);
        } catch (JsonException $exception) {
            return WarmOutcome::failed($url, $exception->getMessage());
        }

        $pipes   = [];
        $warning = '';
        set_error_handler(static function (int $_level, string $message) use (&$warning): bool {
            $warning = $message;

            return true;
        });

        try {
            $process = proc_open(
                [$this->php, $this->script, $this->paths->root, $argument],
                [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
                '' === $this->paths->root ? null : $this->paths->root,
            );
        } finally {
            restore_error_handler();
        }

        if (! is_resource($process)) {
            return WarmOutcome::failed($url, "PHP couldn't be started with “{$this->php}”: {$warning}");
        }

        [$stdout, $stderr, $finished] = self::collect($pipes, $this->timeout);

        if (! $finished) {
            proc_terminate($process);
        }

        foreach ($pipes as $pipe) {
            fclose($pipe);
        }

        $exitCode = proc_close($process);

        return $finished
            ? ChildOutput::outcome($url, $stdout, $stderr, $exitCode)
            : WarmOutcome::failed($url, "It took longer than {$this->timeout} seconds, so it was stopped.");
    }
}
