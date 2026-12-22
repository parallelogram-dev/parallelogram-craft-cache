<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use Override;
use parallelogram\cache\controllers\PagesController;
use parallelogram\cache\craft\Services;
use parallelogram\cache\test\Trait\StubsRequestsTrait;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * @internal
 */
#[CoversClass(PagesController::class)]
#[Group('integration')]
#[Group('craft')]
final class PagesControllerTest extends TestCase
{
    use StubsRequestsTrait;
    use UsesCraftAppTrait;

    /**
     * @throws Throwable
     */
    #[Test]
    public function isNotFoundWithoutACachedPage(): void
    {
        $this->expectException(NotFoundHttpException::class);

        Craft::$app->runAction('p-cache/pages/serve');
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function sendsTheCachedPageAsHtml(): void
    {
        $settings = $this->plugin()->getSettings();
        $stamp    = Services::stamp($settings);
        Services::files($settings)->write(
            'https/example.test/news/index.html',
            contents: "<p>News</p>{$stamp->mark()}",
        );
        $this->plugin()->handle(self::stubRequest());

        $response = Craft::$app->runAction('p-cache/pages/serve');
        static::assertInstanceOf(Response::class, $response);

        static::assertSame(
            ["<p>News</p>{$stamp->mark()}", 'text/html; charset=UTF-8', 'hit (php)'],
            [
                $response->content,
                $response->getHeaders()->get('Content-Type'),
                $response->getHeaders()->get('X-P-Cache'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $this->setPrimaryBaseUrl('https://example.test/');
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->tearDownCraft();
    }
}
