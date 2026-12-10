<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Integration\warm;

use parallelogram\cache\warm\ChildOutput;
use parallelogram\cache\warm\ProjectPaths;
use parallelogram\cache\warm\SubprocessRenderer;
use parallelogram\cache\warm\WarmOutcome;
use parallelogram\cache\warm\WarmStatus;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function dirname;
use function hrtime;
use function str_starts_with;
use function sys_get_temp_dir;

use const PHP_BINARY;

/**
 * Runs small stand-in scripts in place of the render script, to check how
 * the renderer starts processes and reads what they print.
 *
 * @internal
 */
#[CoversClass(SubprocessRenderer::class)]
#[UsesClass(ChildOutput::class)]
#[UsesClass(ProjectPaths::class)]
#[UsesClass(WarmOutcome::class)]
#[Group('integration')]
final class SubprocessRendererTest extends TestCase
{
    private const string URL = 'https://example.test/about';

    private static function renderer(string $script, int $timeout = 10, ?string $root = null): SubprocessRenderer
    {
        return new SubprocessRenderer(
            PHP_BINARY,
            dirname(__DIR__, levels: 2) . "/TestAsset/script/{$script}.php",
            new ProjectPaths($root ?? sys_get_temp_dir(), webRoot: '/web', pathParam: 'p'),
            $timeout,
        );
    }

    /**
     * Both pipes stay open together only when the script writes to both, and
     * that is the only case where reading them apart matters: the result
     * marker is looked for in standard output alone, so output arriving on the
     * wrong pipe loses it and turns a cached page into a failure.
     */
    #[Test]
    public function findsTheResultOnStandardOutputWhileStandardErrorAlsoHasSomething(): void
    {
        static::assertEquals(WarmOutcome::cached(self::URL), self::renderer('prints-on-both')->render(self::URL));
    }

    #[Test]
    public function passesTheRootAndTheUrlToTheScript(): void
    {
        $outcome = self::renderer('fails', root: '/tmp')->render(self::URL);

        static::assertSame(
            'The render stopped with exit code 3: Boom: /tmp {"url":"https://example.test/about","root":"/tmp","webRoot":"/web","pathParam":"p"}',
            $outcome->detail,
        );
    }

    #[Test]
    public function readsTheResultTheScriptPrints(): void
    {
        static::assertEquals(WarmOutcome::cached(self::URL), self::renderer('prints-cached')->render(self::URL));
    }

    #[Test]
    public function reportsAProcessThatCantStart(): void
    {
        $outcome = self::renderer('prints-cached', root: '/nonexistent/p-cache-root')->render(self::URL);

        static::assertSame(
            [WarmStatus::Failed, true],
            [
                $outcome->status,
                str_starts_with($outcome->detail, "PHP couldn't be started with “" . PHP_BINARY . '”: '),
            ],
        );
    }

    #[Test]
    public function reportsAUrlThatCantBePassedOn(): void
    {
        $outcome = self::renderer('prints-cached')->render("https://example.test/\xB1");

        static::assertSame([WarmStatus::Failed, 'Malformed UTF-8 characters, possibly incorrectly encoded'], [
            $outcome->status,
            $outcome->detail,
        ]);
    }

    /**
     * The other direction: with no marker, the reason comes from standard
     * error, and the page on standard output is not mistaken for it.
     */
    #[Test]
    public function reportsStandardErrorRatherThanThePageWhenBothArePrinted(): void
    {
        $outcome = self::renderer('fails-on-both', root: '/tmp')->render(self::URL);

        static::assertSame('The render stopped with exit code 3: the real reason', $outcome->detail);
    }

    #[Test]
    public function runsInTheCurrentFolderWithoutAProjectRoot(): void
    {
        static::assertEquals(
            WarmOutcome::cached(self::URL),
            self::renderer('prints-cached', root: '')->render(self::URL),
        );
    }

    #[Test]
    public function stopsARenderThatTakesTooLong(): void
    {
        $started = hrtime(as_number: true);
        $outcome = self::renderer('sleeps', timeout: 1)->render(self::URL);
        $seconds = (hrtime(as_number: true) - $started) / 1_000_000_000;

        static::assertSame(
            [WarmStatus::Failed, 'It took longer than 1 seconds, so it was stopped.', true],
            [$outcome->status, $outcome->detail, $seconds < 4],
        );
    }
}
