<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Unit\warm;

use JsonException;
use parallelogram\cache\warm\ChildOutput;
use parallelogram\cache\warm\WarmOutcome;
use parallelogram\cache\warm\WarmStatus;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function str_repeat;

/**
 * @internal
 */
#[CoversClass(ChildOutput::class)]
#[UsesClass(WarmOutcome::class)]
#[Group('unit')]
final class ChildOutputTest extends TestCase
{
    private const string URL = 'https://example.test/';

    /**
     * @return array<string, array{string, string, int, string}>
     */
    public static function failures(): array
    {
        return [
            'an error on standard error'  => [
                '<html>…</html>',
                "PHP Fatal error:  Boom\n  in x.php",
                255,
                'The render stopped with exit code 255: PHP Fatal error: Boom in x.php',
            ],
            'only standard output'        => [
                'Could not connect',
                '',
                1,
                'The render stopped with exit code 1: Could not connect',
            ],
            'nothing at all'              => ['', '', 0, 'The render stopped with exit code 0.'],
            'a marker that isn\'t JSON'   => [
                ChildOutput::MARKER . "{oops}\n",
                '',
                0,
                'The render stopped with exit code 0: ' . ChildOutput::MARKER . '{oops}',
            ],
            'a marker of the wrong shape' => [
                ChildOutput::MARKER . "{\"status\":\"200\",\"cached\":true}\n",
                '',
                0,
                'The render stopped with exit code 0: ' . ChildOutput::MARKER . '{"status":"200","cached":true}',
            ],
        ];
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function readsACachedPage(): void
    {
        static::assertEquals(
            WarmOutcome::cached(self::URL),
            ChildOutput::outcome(
                self::URL,
                ChildOutput::line(
                    status: 200,
                    cached: true,
                ),
                stderr: '',
                exitCode: 0,
            ),
        );
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function readsAnErrorStatus(): void
    {
        static::assertEquals(
            WarmOutcome::notCached(self::URL, detail: 'It answered with status 404.'),
            ChildOutput::outcome(
                self::URL,
                ChildOutput::line(
                    status: 404,
                    cached: false,
                ),
                stderr: '',
                exitCode: 0,
            ),
        );
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function readsAPageThatIsntCached(): void
    {
        static::assertEquals(
            WarmOutcome::notCached(self::URL, detail: "The page isn't one that's cached."),
            ChildOutput::outcome(
                self::URL,
                ChildOutput::line(
                    status: 200,
                    cached: false,
                ),
                stderr: '',
                exitCode: 0,
            ),
        );
    }

    #[Test]
    #[DataProvider('failures')]
    public function reportsAFailureWithWhatWasPrinted(
        string $stdout,
        string $stderr,
        int $exitCode,
        string $detail,
    ): void {
        static::assertEquals(
            WarmOutcome::failed(self::URL, $detail),
            ChildOutput::outcome(self::URL, $stdout, $stderr, $exitCode),
        );
    }

    #[Test]
    public function shortensALongError(): void
    {
        $outcome = ChildOutput::outcome(self::URL, stdout: '', stderr: str_repeat('x', times: 500), exitCode: 1);

        static::assertSame(
            [WarmStatus::Failed, 'The render stopped with exit code 1: ' . str_repeat('x', times: 300) . '…'],
            [$outcome->status, $outcome->detail],
        );
    }

    /**
     * @throws JsonException
     */
    #[Test]
    public function usesTheLastMarkerAfterAnErrorPage(): void
    {
        $stdout =
            '<html>'
            . ChildOutput::line(
                status: 500,
                cached: false,
            )
            . '</html>    '
            . ChildOutput::line(
                status: 200,
                cached: true,
            );

        static::assertEquals(
            WarmOutcome::cached(self::URL),
            ChildOutput::outcome(self::URL, $stdout, stderr: '', exitCode: 0),
        );
    }
}
