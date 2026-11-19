<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use craft\web\Response;
use Override;
use parallelogram\cache\capture\PlannedPage;
use parallelogram\cache\craft\Capture;
use parallelogram\cache\craft\EdgeResponses;
use parallelogram\cache\dynamic\CsrfTokenScan;
use parallelogram\cache\dynamic\PageWarnings;
use parallelogram\cache\edge\EdgePolicy;
use parallelogram\cache\edge\EdgeTags;
use parallelogram\cache\index\PageTagsInterface;
use parallelogram\cache\store\Stamp;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageFiles;
use parallelogram\cache\test\TestAsset\Fake\InMemoryPageIndex;
use parallelogram\craftkit\testing\InMemoryTagCollector;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;

/**
 * @internal
 */
#[CoversClass(EdgeResponses::class)]
#[UsesClass(EdgePolicy::class)]
#[UsesClass(EdgeTags::class)]
#[Group('integration')]
#[Group('craft')]
final class EdgeResponsesTest extends TestCase
{
    private Capture $capture;

    private InMemoryTagCollector $collector;

    private EdgeTags $tags;

    /**
     * @return array{string|null, string|null}
     */
    private static function headers(Response $response): array
    {
        return [$response->getHeaders()->get('Cache-Control'), $response->getHeaders()->get('Cache-Tag')];
    }

    private static function response(string $type): Response
    {
        $response = new Response();
        $response->getHeaders()->set('Content-Type', $type);

        return $response;
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function keepsOtherHtmlPrivate(): void
    {
        $response = self::response('text/html; charset=UTF-8');

        $this->responses()->prepare($response);

        static::assertSame(['private, no-store', null], self::headers($response));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesResponsesThatArentHtmlAlone(): void
    {
        $response = self::response('image/avif');
        $response->getHeaders()->set('Cache-Control', value: 'public, max-age=31536000');

        $this->responses(new PlannedPage('https/a/index.html', 'https://a/'))->prepare($response);

        static::assertSame(['public, max-age=31536000', null], self::headers($response));
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function tagsACachedPagePhpSends(): void
    {
        $response = self::response('text/html; charset=UTF-8');

        $this->responses(new PlannedPage('https/a/index.html', 'https://a/'))->prepare($response);

        static::assertSame(
            ['public, max-age=0, s-maxage=300', "pc-all,pc-site-2,{$this->tags->of('element::9')}"],
            self::headers($response),
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function tagsAPageThatWasJustCached(): void
    {
        $this->capture->begin(new PlannedPage('https/a/index.html', 'https://a/'), siteId: 2);
        $this->collector->collect(['element::5']);
        $response          = self::response('text/html');
        $response->content = '<p>Hi</p>';
        $this->capture->finish($response);

        $this->responses()->prepare($response);

        static::assertSame(
            ['public, max-age=0, s-maxage=300', "pc-all,pc-site-2,{$this->tags->of('element::5')}"],
            self::headers($response),
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->tags      = new EdgeTags('pc');
        $this->collector = new InMemoryTagCollector();
        $this->capture   = new Capture(
            $this->collector,
            new InMemoryPageFiles(),
            new InMemoryPageIndex(),
            new Stamp('7'),
            new PageWarnings(new CsrfTokenScan('CRAFT_CSRF_TOKEN'), static function (string $_message): void {}),
        );
    }

    private function responses(?PlannedPage $served = null): EdgeResponses
    {
        $tags = new class implements PageTagsInterface {
            #[Override]
            public function tagsFor(string $path): array
            {
                return 'https/a/index.html' === $path ? ['element::9'] : [];
            }
        };

        return new EdgeResponses(new EdgePolicy($this->tags, sharedMaxAge: 300), $this->capture, $tags, 2, $served);
    }
}
