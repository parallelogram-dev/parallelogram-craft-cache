<?php

declare(strict_types=1);

namespace parallelogram\cache\test\Craft;

use Craft;
use craft\db\Query;
use craft\db\Table;
use craft\elements\User;
use craft\web\Request;
use craft\web\Response;
use Override;
use parallelogram\cache\controllers\UtilityController;
use parallelogram\cache\craft\Services;
use parallelogram\cache\models\Settings;
use parallelogram\cache\Plugin;
use parallelogram\cache\test\Trait\UsesCraftAppTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Throwable;
use yii\base\Exception;
use yii\base\InvalidValueException;
use yii\web\ForbiddenHttpException;
use yii\web\MethodNotAllowedHttpException;

/**
 * The buttons on Utilities → Cache, as control panel requests without CSRF
 * checks on the simulated posts.
 *
 * @internal
 */
#[CoversClass(UtilityController::class)]
#[Group('integration')]
#[Group('craft')]
final class UtilityControllerTest extends TestCase
{
    use UsesCraftAppTrait;

    private bool $csrfValidation = true;

    /**
     * @return array<string, array{string}>
     */
    public static function provideAdminActions(): array
    {
        return [
            'deploy purge' => ['p-cache/utility/deploy'],
            'sweep'        => ['p-cache/utility/sweep'],
        ];
    }

    /**
     * @throws Throwable
     */
    private static function post(string $route): int
    {
        self::request()->getHeaders()->set('X-Http-Method-Override', value: 'POST');
        $response = Craft::$app->runAction($route);

        return $response instanceof Response ? $response->getStatusCode() : 0;
    }

    private static function queued(string $description): int
    {
        return (int) (new Query())->from(Table::QUEUE)
            ->where(['description' => $description])
            ->count();
    }

    private static function queuedWarms(): int
    {
        return self::queued('Warming cached pages');
    }

    private static function request(): Request
    {
        $request = Craft::$app->getRequest();

        return $request instanceof Request ? $request : static::fail('The suite needs a web request.');
    }

    private static function settings(): Settings
    {
        return Plugin::getInstance()?->getSettings() ?? static::fail('The plugin is installed in the suite.');
    }

    /**
     * @throws Throwable
     */
    #[DataProvider('provideAdminActions')]
    #[Test]
    public function keepsAdminActionsFromOthers(string $route): void
    {
        $this->signInAsEditor();

        $this->expectException(ForbiddenHttpException::class);

        self::post($route);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function leavesTheCurrentBuildAlone(): void
    {
        $settings = self::settings();
        Services::files($settings)->writeMarker(Services::stamp($settings)->value);
        $before = self::queuedWarms();
        $this->signInAsAdmin();

        static::assertSame([302, $before], [self::post('p-cache/utility/deploy'), self::queuedWarms()]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function purgesCloudflareTooWhileEdgeCachingIsOn(): void
    {
        $this->plugin()->setSettings(['edgeCaching' => true]);
        $before = self::queued('Purging pages from Cloudflare');
        $this->signInAsAdmin();

        static::assertSame(
            [302, $before + 1],
            [self::post('p-cache/utility/purge'), self::queued('Purging pages from Cloudflare')],
        );
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function purgesEverything(): void
    {
        $files = Services::files(self::settings());
        $files->write('http/localhost/purge-me/index.html', contents: '<p>cached</p>');
        $this->signInAsAdmin();

        static::assertSame([302, null], [
            self::post('p-cache/utility/purge'),
            $files->read('http/localhost/purge-me/index.html'),
        ]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function purgesPagesFromAnEarlierBuildAndWarmsAgain(): void
    {
        Services::files(self::settings())->writeMarker('an-earlier-build');
        $before = self::queuedWarms();
        $this->signInAsAdmin();

        static::assertSame([302, $before + 1], [self::post('p-cache/utility/deploy'), self::queuedWarms()]);
    }

    /**
     * @throws Throwable
     */
    #[Test]
    public function queuesAWarmForTheChosenSite(): void
    {
        $before = self::queuedWarms();
        $this->signInAsAdmin();
        self::request()->setBodyParams(['siteId' => (string) Craft::$app->getSites()->getPrimarySite()->id]);

        static::assertSame([302, $before + 1], [self::post('p-cache/utility/warm'), self::queuedWarms()]);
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
    #[Test]
    public function runsTheSweep(): void
    {
        $this->signInAsAdmin();

        static::assertSame(302, self::post('p-cache/utility/sweep'));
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
    }

    /**
     * @throws Throwable
     */
    #[Override]
    protected function tearDown(): void
    {
        $request = self::request();
        $request->getHeaders()->remove('X-Http-Method-Override');
        $request->setBodyParams([]);
        $request->setIsCpRequest(false);
        $request->enableCsrfValidation = $this->csrfValidation;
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

    /**
     * Signs in someone who isn't an admin.
     *
     * @throws InvalidValueException
     */
    private function signInAsEditor(): void
    {
        Craft::$app->getUser()->setIdentity(new User(['id' => 999_999, 'admin' => false, 'username' => 'editor']));
    }
}
