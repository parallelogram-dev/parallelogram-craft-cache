<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use Override;
use parallelogram\cache\craft\DynamicServices;
use parallelogram\cache\craft\HtmlResponse;
use parallelogram\cache\craft\PageScript;
use parallelogram\cache\dynamic\DynamicMarkup;
use parallelogram\cache\test\Trait\StubsRequestsTrait;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\web\Response;

/**
 * @internal
 */
#[CoversClass(PageScript::class)]
#[CoversClass(HtmlResponse::class)]
#[UsesClass(DynamicMarkup::class)]
#[UsesClass(DynamicServices::class)]
#[Group('integration')]
#[Group('craft')]
final class PageScriptTest extends TestCase
{
    use StubsRequestsTrait;
    use UsesCraftAppTrait;

    private const string PAGE = '<html><body><form><craft-csrf-input></craft-csrf-input></form></body></html>';

    /**
     * @return array<string, array{int, string, ?string}>
     */
    public static function provideOtherResponses(): array
    {
        return [
            'not found' => [404, 'text/html', self::PAGE],
            'JSON'      => [200, 'application/json', '{"a":"</body>"}'],
            'no type'   => [200, '', self::PAGE],
            'empty'     => [200, 'text/html', ''],
            'a stream'  => [200, 'text/html', null],
        ];
    }

    private static function response(
        int $status = 200,
        string $type = 'text/html',
        ?string $content = self::PAGE,
    ): Response {
        $response = new Response();
        $response->setStatusCode($status);
        $response->content = $content;

        if ('' !== $type) {
            $response->getHeaders()->set('Content-Type', $type);
        }

        return $response;
    }

    private static function withScript(): string
    {
        return (new DynamicMarkup('/p-cache/dynamic'))->withScript(self::PAGE);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsTheScriptToAnHtmlPage(): void
    {
        $response = self::response(type: 'text/html; charset=UTF-8');
        (new PageScript(new DynamicMarkup('/p-cache/dynamic')))->add($response);

        static::assertSame(self::withScript(), $response->content);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function addsTheScriptToASitePageOnceItsPrepared(): void
    {
        PageScript::listen(self::stubRequest());

        static::assertStringContainsString('w.pCacheDynamic=1', $this->prepared());
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesActionAndControlPanelRequestsAlone(): void
    {
        PageScript::listen(self::stubRequest(facts: ['flags' => ['action' => true]]));
        PageScript::listen(self::stubRequest(facts: ['flags' => ['site' => false]]));

        static::assertSame(self::PAGE, $this->prepared());
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('provideOtherResponses')]
    #[Test]
    public function leavesOtherResponsesAlone(int $status, string $type, ?string $content): void
    {
        $response = self::response($status, $type, $content);
        (new PageScript(new DynamicMarkup('/p-cache/dynamic')))->add($response);

        static::assertSame($content, $response->content);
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

    private function prepared(): string
    {
        $response = Craft::$app->getResponse();
        static::assertInstanceOf(Response::class, $response);
        $response->getHeaders()->set('Content-Type', value: 'text/html');
        $response->content = self::PAGE;
        $response->trigger(Response::EVENT_AFTER_PREPARE);

        return (string) $response->content;
    }
}
