<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Override;
use parallelogram\cache\craft\RenderResult;
use parallelogram\cache\models\Settings;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;

use function fclose;
use function fopen;
use function rewind;
use function stream_get_contents;

use const E_ERROR;
use const E_WARNING;

/**
 * What the render script prints once Craft has answered, checked in this
 * process against the suite's own request.
 *
 * @internal
 */
#[CoversClass(RenderResult::class)]
#[Group('integration')]
#[Group('craft')]
final class RenderResultTest extends TestCase
{
    use UsesCraftAppTrait;

    private const string NOT_CACHED = "\nP-CACHE-RESULT {\"status\":200,\"cached\":false}\n";

    /**
     * @param resource $stream
     */
    private static function read(mixed $stream): string
    {
        rewind($stream);

        return (string) stream_get_contents($stream);
    }

    /**
     * @return array{resource, resource}
     *
     * @throws Throwable
     */
    private static function streams(): array
    {
        $out = fopen('php://memory', mode: 'w+');
        $err = fopen('php://memory', mode: 'w+');
        static::assertNotFalse($out);
        static::assertNotFalse($err);

        return [$out, $err];
    }

    /**
     * @param array{type: int, message: string, file: string, line: int}|null $lastError
     *
     * @return array{string, string} What was printed, and the errors.
     *
     * @throws Throwable
     */
    private static function writeWith(?array $lastError, ?Settings $settings): array
    {
        [$out, $err] = self::streams();

        RenderResult::write($lastError, $out, $err, $settings);

        return [self::read($out), self::read($err)];
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function printsANotCachedResultWithoutThePlugin(): void
    {
        static::assertSame([self::NOT_CACHED, ''], self::writeWith(
            lastError: null,
            settings: null,
        ));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function printsTheResultAfterAWarning(): void
    {
        static::assertSame(
            [self::NOT_CACHED, ''],
            $this->write(['type' => E_WARNING, 'message' => 'Careful', 'file' => 'a.php', 'line' => 3]),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function printsTheResultForTheRequest(): void
    {
        static::assertSame([self::NOT_CACHED, ''], $this->write(lastError: null));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function reportsAFatalErrorInsteadOfAResult(): void
    {
        static::assertSame(
            ['', "Out of memory in a.php:3\n"],
            $this->write(['type' => E_ERROR, 'message' => 'Out of memory', 'file' => 'a.php', 'line' => 3]),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function reportsAResultThatCantBePrinted(): void
    {
        [$out, $err] = self::streams();
        fclose($out);

        RenderResult::write(
            lastError: null,
            out: $out,
            err: $err,
            settings: $this->plugin()->getSettings(),
        );

        static::assertSame("fwrite(): supplied resource is not a valid stream resource\n", self::read($err));
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }

    /**
     * @param array{type: int, message: string, file: string, line: int}|null $lastError
     *
     * @return array{string, string} What was printed, and the errors.
     *
     * @throws Throwable
     */
    private function write(?array $lastError): array
    {
        return self::writeWith($lastError, $this->plugin()->getSettings());
    }
}
