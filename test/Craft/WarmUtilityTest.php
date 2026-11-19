<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\db\Query;
use craft\db\Table;
use craft\elements\User;
use craft\web\Request;
use craft\web\Response;
use craft\web\View;
use Override;
use parallelogram\cache\controllers\UtilityController;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use parallelogram\cache\utilities\WarmUtility;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Exception;
use yii\base\InvalidValueException;
use yii\web\MethodNotAllowedHttpException;

use function str_contains;

/**
 * Utilities → Parallelogram Cache and its button, as control panel requests
 * without CSRF checks on the simulated posts.
 *
 * @internal
 */
#[CoversClass(WarmUtility::class)]
#[CoversClass(UtilityController::class)]
#[Group('integration')]
#[Group('craft')]
final class WarmUtilityTest extends TestCase
{
    use UsesCraftAppTrait;

    private bool $csrfValidation = true;

    private string $templateMode = View::TEMPLATE_MODE_SITE;

    private static function queuedWarms(): int
    {
        return (int) (new Query())->from(Table::QUEUE)
            ->where(['description' => 'Warming cached pages'])
            ->count();
    }

    private static function request(): Request
    {
        $request = Craft::$app->getRequest();

        return $request instanceof Request ? $request : static::fail('The suite needs a web request.');
    }

    private static function view(): View
    {
        $view = Craft::$app->getView();

        return $view instanceof View ? $view : static::fail('The suite needs a web view.');
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function describesTheUtilityAndShowsItsButton(): void
    {
        static::assertSame(
            ['Parallelogram Cache', 'bolt', 'p-cache-warm', true],
            [
                WarmUtility::displayName(),
                WarmUtility::icon(),
                WarmUtility::id(),
                str_contains(WarmUtility::contentHtml(), 'p-cache/utility/warm'),
            ],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function queuesAWarmFromTheButton(): void
    {
        $before = self::queuedWarms();
        $this->signInAsAdmin();
        self::request()->getHeaders()->set('X-Http-Method-Override', value: 'POST');

        $response = Craft::$app->runAction('p-cache/utility/warm');

        static::assertSame([302, $before + 1], [
            $response instanceof Response ? $response->getStatusCode() : 0,
            self::queuedWarms(),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function refusesAButtonThatIsntPosted(): void
    {
        $this->signInAsAdmin();

        $this->expectException(MethodNotAllowedHttpException::class);

        Craft::$app->runAction('p-cache/utility/warm');
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function setUp(): void
    {
        $this->setUpCraft();
        $request                       = self::request();
        $this->csrfValidation          = $request->enableCsrfValidation;
        $request->enableCsrfValidation = false;
        $request->setIsCpRequest(true);
        $this->templateMode = self::view()->getTemplateMode();
        self::view()->setTemplateMode(View::TEMPLATE_MODE_CP);
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $request = self::request();
        $request->getHeaders()->remove('X-Http-Method-Override');
        $request->setIsCpRequest(false);
        $request->enableCsrfValidation = $this->csrfValidation;
        self::view()->setTemplateMode($this->templateMode);
        Craft::$app->getUser()->setIdentity(null);
        $this->tearDownCraft();
    }

    /**
     * @throws Exception
     * @throws InvalidValueException
     */
    private function signInAsAdmin(): void
    {
        $user = User::find()->admin(true)->one();

        Craft::$app->getUser()->setIdentity($user instanceof User ? $user : null);
    }
}
