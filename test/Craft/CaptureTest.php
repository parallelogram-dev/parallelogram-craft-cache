<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Override;
use parallelogram\cache\capture\PlannedPage;
use parallelogram\cache\craft\Capture;
use parallelogram\cache\dynamic\CsrfTokenScan;
use parallelogram\cache\dynamic\PageWarnings;
use parallelogram\cache\index\CachedPage;
use parallelogram\cache\store\Stamp;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageFiles;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageIndex;
use parallelogram\craftkit\testing\InMemoryTagCollector;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\web\Response;

use function count;
use function str_contains;

/**
 * @internal
 */
#[CoversClass(Capture::class)]
#[Group('integration')]
#[Group('craft')]
final class CaptureTest extends TestCase
{
    private InMemoryTagCollector $collector;

    private InMemoryPageFiles $files;

    private InMemoryPageIndex $index;

    /**
     * @var list<string>
     */
    private array $warnings = [];

    /**
     * @return array<string, array{int, string, ?string}>
     */
    public static function provideUncachableResponses(): array
    {
        return [
            'not found' => [404, 'text/html; charset=UTF-8', '<p>Missing</p>'],
            'JSON'      => [200, 'application/json', '{}'],
            'no type'   => [200, '', '<p>Hi</p>'],
            'empty'     => [200, 'text/html', ''],
            'a stream'  => [200, 'text/html', null],
        ];
    }

    private static function response(int $status, string $type, ?string $content): Response
    {
        $response = new Response();
        $response->setStatusCode($status);
        $response->content = $content;

        if ('' !== $type) {
            $response->getHeaders()->set('Content-Type', $type);
        }

        return $response;
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function abandonsAPageWithoutStoringIt(): void
    {
        $capture = $this->capture();
        $capture->begin(new PlannedPage('https/a/NEWS/index.html', 'https://a/NEWS'), siteId: 1);
        $capture->abandon();

        static::assertSame(
            [false, false, [], null, false],
            [
                $capture->isCapturing(),
                $this->collector->isCollecting(),
                $this->files->files,
                $capture->storedTags(),
                $capture->finish(self::response(200, type: 'text/html', content: '<p>Hi</p>')),
            ],
        );
    }

    #[Test]
    public function abandonsNothingWhenNothingWasBegun(): void
    {
        $this->collector->start();
        $this->capture()->abandon();

        static::assertTrue($this->collector->isCollecting());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function doesNothingWhenNothingWasBegun(): void
    {
        $capture = $this->capture();

        static::assertSame(
            [false, false],
            [$capture->isCapturing(), $capture->finish(self::response(200, type: 'text/html', content: '<p>Hi</p>'))],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesAPageWhoseResponseSaysNotToStoreIt(): void
    {
        $capture = $this->capture();
        $capture->begin(new PlannedPage('https/a/form/index.html', 'https://a/form'), siteId: 1);

        $response = self::response(200, type: 'text/html', content: '<p>Hi</p>');
        $response->getHeaders()->set('Cache-Control', value: 'no-cache, no-store, must-revalidate');
        $response->getHeaders()->add('Cache-Control', value: 'post-check=0, pre-check=0');

        static::assertSame(
            [
                false,
                [],
                [
                    "https://a/form wasn't cached: its response says “Cache-Control: no-cache, no-store, must-revalidate, post-check=0, pre-check=0”.",
                ],
            ],
            [$capture->finish($response), $this->files->files, $this->warnings],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesAPageWithARealCsrfTokenAndWarnsAboutIt(): void
    {
        $capture = $this->capture();
        $capture->begin(new PlannedPage('https/a/contact/index.html', 'https://a/contact'), siteId: 1);

        $response = self::response(
            200,
            type: 'text/html',
            content: '<form><input type="hidden" name="CRAFT_CSRF_TOKEN" value="abc123"></form>',
        );
        $stored = $capture->finish($response);

        static::assertSame(
            [false, [], null, null, 1, true],
            [
                $stored,
                $this->files->files,
                $response->getHeaders()->get('X-P-Cache'),
                $capture->storedTags(),
                count($this->warnings),
                str_contains($this->warnings[0] ?? '', 'https://a/contact'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function remembersTheTagsOfThePageItStoredUntilTheNextBegins(): void
    {
        $capture = $this->capture();
        $capture->begin(new PlannedPage('https/a/index.html', 'https://a/'), siteId: 2);
        $this->collector->collect(['element::5']);
        $capture->finish(self::response(200, type: 'text/html', content: '<p>Hi</p>'));
        $stored = $capture->storedTags();
        $capture->begin(new PlannedPage('https/a/b/index.html', 'https://a/b'), siteId: 2);

        static::assertSame([['element::5'], null], [$stored, $capture->storedTags()]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function storesAnHtmlPageWithItsStampAndTags(): void
    {
        $capture = $this->capture();
        $capture->begin(new PlannedPage('https/a/index.html', 'https://a/'), siteId: 2);
        $this->collector->collect(['element::5', 'p::nav:main']);

        $response = self::response(200, type: 'text/html; charset=UTF-8', content: '<p>Hi</p>');
        $stored   = $capture->finish($response);

        static::assertEquals(
            [
                true,
                '<p>Hi</p><!-- Cached by Parallelogram Cache, build 7 -->',
                [new CachedPage('https/a/index.html', 'https://a/', 2)],
                'miss',
            ],
            [
                $stored,
                $this->files->read('https/a/index.html'),
                $this->index->forTags(['p::nav:main']),
                $response->getHeaders()->get('X-P-Cache'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('provideUncachableResponses')]
    #[Test]
    public function storesNothingButStillStopsCollecting(int $status, string $type, ?string $content): void
    {
        $capture = $this->capture();
        $capture->begin(new PlannedPage('https/a/index.html', 'https://a/'), siteId: 1);

        static::assertSame(
            [false, false, []],
            [
                $capture->finish(self::response($status, $type, $content)),
                $this->collector->isCollecting(),
                $this->files->files,
            ],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->collector = new InMemoryTagCollector();
        $this->files     = new InMemoryPageFiles();
        $this->index     = new InMemoryPageIndex();
        $this->warnings  = [];
    }

    private function capture(): Capture
    {
        return new Capture(
            $this->collector,
            $this->files,
            $this->index,
            new Stamp('7'),
            new PageWarnings(new CsrfTokenScan('CRAFT_CSRF_TOKEN'), function (string $message): void {
                $this->warnings[] = $message;
            }),
        );
    }
}
